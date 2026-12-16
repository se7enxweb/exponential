<?php
/**
 * File containing the expEncryptionShop class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Shop encryption of the encryption system: the personal data of orders stored encrypted, per shop siteaccess, off by
 * default. Each shop siteaccess has a key of its own (owner shop:<siteaccess>), so one site's key reads none of
 * another's orders.
 *
 *   shop.ini of the siteaccess:
 *   [EncryptionSettings]
 *   Enabled=enabled
 *   FieldList[]=account          ezorder.data_text_1 (the account XML: name, e-mail, addresses, phone, company, VAT id)
 *   FieldList[]=account_extra    ezorder.data_text_2 (the account handler's extra data)
 *   SearchMode=blind             ezorder.email keeps a keyed hash of the e-mail (exact match, grouping); none: ''
 *
 * eZOrder implements expPersistentStoreHooks: right before an order row is written its fields become envelopes of the
 * context ord:<siteaccess>:<field> under the siteaccess key; eZOrder::attribute() decrypts them for code that may
 * (expEncryptionShop::canDecryptOrder(): the customer of the order, or shop/administrate together with
 * encryption/decrypt for the siteaccess), else gives ''. The payment gateways and the order mails get the order
 * before it is written (checkout), and the account handlers read through attribute(), so they work unchanged.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionShop
{
    const FIELDS = array( 'account' => 'data_text_1', 'account_extra' => 'data_text_2' );

    /** @var array|null siteaccess => settings, for tests */
    public static $settingsForTest = null;

    /** @var array siteaccess => settings, read in this request */
    protected static $settings = array();

    /**
     * The shop encryption settings of a siteaccess.
     *
     * @param string $siteaccess
     * @return array enabled (bool), fields (column names), search (blind, none), key (a key id or '')
     */
    public static function settings( $siteaccess )
    {
        $siteaccess = (string)$siteaccess;
        if ( self::$settingsForTest !== null )
            return self::normalize( isset( self::$settingsForTest[$siteaccess] ) ? self::$settingsForTest[$siteaccess] : array() );
        if ( !isset( self::$settings[$siteaccess] ) )
        {
            $values = array();
            try
            {
                $ini = $siteaccess !== '' && class_exists( 'eZSiteAccess' ) ? eZSiteAccess::getIni( $siteaccess, 'shop.ini' ) : eZINI::instance( 'shop.ini' );
                if ( $ini instanceof eZINI && $ini->hasGroup( 'EncryptionSettings' ) )
                    $values = $ini->group( 'EncryptionSettings' );
            }
            catch ( Throwable $e )
            {
            }
            self::$settings[$siteaccess] = self::normalize( $values );
        }
        return self::$settings[$siteaccess];
    }

    /**
     * @param array $values the group of shop.ini
     * @return array
     */
    public static function normalize( array $values )
    {
        $fields = array();
        foreach ( isset( $values['FieldList'] ) ? (array)$values['FieldList'] : array_keys( self::FIELDS ) as $name )
        {
            if ( isset( self::FIELDS[$name] ) )
                $fields[] = self::FIELDS[$name];
        }
        return array( 'enabled' => isset( $values['Enabled'] ) && $values['Enabled'] === 'enabled',
                      'mail' => isset( $values['MailMode'] ) && $values['MailMode'] === 'plain' ? 'plain' : 'notice',
                      'retention' => isset( $values['RetentionDays'] ) ? max( 0, (int)$values['RetentionDays'] ) : 0,
                      'fields' => $fields,
                      'search' => isset( $values['SearchMode'] ) && $values['SearchMode'] === 'none' ? 'none' : 'blind',
                      'key' => isset( $values['KeyId'] ) ? trim( (string)$values['KeyId'] ) : '' );
    }

    /**
     * The context of an order field of a siteaccess.
     *
     * @param string $siteaccess
     * @param string $field
     * @return string
     */
    public static function context( $siteaccess, $field )
    {
        $siteaccess = preg_replace( '/[^A-Za-z0-9_.-]/', '_', (string)$siteaccess );
        return mb_substr( 'ord:' . $siteaccess . ':' . $field, 0, 64 );
    }

    /**
     * The key of a shop siteaccess: the one its settings name, else its own sodium key (owner shop:<siteaccess>), made
     * on first use.
     *
     * @param string $siteaccess
     * @return expEncryptionKey
     */
    public static function key( $siteaccess )
    {
        $encryption = expEncryption::instance();
        $settings = self::settings( $siteaccess );
        if ( $settings['key'] !== '' )
        {
            $key = $encryption->keyStore()->get( $settings['key'] );
            if ( $key === null )
                throw new RuntimeException( "expEncryptionShop: the key '{$settings['key']}' of the siteaccess '$siteaccess' is not here" );
            return $key;
        }
        $owner = 'shop:' . preg_replace( '/[^A-Za-z0-9_.-]/', '_', (string)$siteaccess );
        $key = $encryption->keyStore()->active( expEncryptionSodiumDriver::NAME, expEncryptionKey::KIND_SECRET, $owner );
        if ( $key === null )
            $key = $encryption->generateKey( expEncryptionSodiumDriver::NAME, expEncryptionKey::KIND_SECRET,
                                             array( 'owner' => $owner, 'label' => "Shop key of $siteaccess", 'automatic' => true ) );
        return $key;
    }

    /**
     * eZPersistentObject::storeObject() is about to write an order: its personal fields become envelopes when the
     * order's siteaccess encrypts orders, and the e-mail column the blind index of the address.
     *
     * @param eZOrder $order
     */
    public static function beforeStore( eZOrder $order )
    {
        $siteaccess = self::siteaccessOf( $order );
        $settings = self::settings( $siteaccess );
        if ( !$settings['enabled'] || !expEncryption::enabled() )
            return;
        $encryption = expEncryption::instance();
        $key = null;
        foreach ( $settings['fields'] as $field )
        {
            $raw = $order->rawAttribute( $field );
            if ( !is_string( $raw ) || $raw === '' || expEncryptionEnvelope::looksLike( $raw ) )
                continue;
            $key = $key ?: self::key( $siteaccess );
            $order->setAttribute( $field, $encryption->encrypt( $raw, array( 'key' => $key, 'context' => self::context( $siteaccess, $field ) ) ) );
        }
        $email = $order->rawAttribute( 'email' );
        if ( is_string( $email ) && $email !== '' && !expEncryptionContent::isBlindToken( $email ) )
            $order->setAttribute( 'email', $settings['search'] === 'blind' ? self::emailToken( $siteaccess, $email ) : '' );
    }

    /**
     * The blind index of an e-mail address of a siteaccess's orders (exact match, the customer list's grouping).
     *
     * @param string $siteaccess
     * @param string $email
     * @return string
     */
    public static function emailToken( $siteaccess, $email )
    {
        return expEncryption::instance()->blindIndex( $email, self::context( $siteaccess, 'email' ) );
    }

    /**
     * The values of ezorder.email an e-mail address has: the address, and its keyed hash for every siteaccess of the
     * site that encrypts orders, as a list for SQL IN ( ... ), escaped.
     *
     * @param string $email
     * @return string
     */
    public static function emailCondition( $email )
    {
        $db = eZDB::instance();
        $values = array( "'" . $db->escapeString( (string)$email ) . "'" );
        if ( trim( (string)$email ) !== '' )
        {
            foreach ( self::siteaccesses() as $siteaccess )
            {
                $settings = self::settings( $siteaccess );
                if ( $settings['enabled'] && $settings['search'] === 'blind' )
                {
                    try
                    {
                        $values[] = "'" . $db->escapeString( self::emailToken( $siteaccess, $email ) ) . "'";
                    }
                    catch ( Throwable $e )
                    {
                    }
                }
            }
        }
        return implode( ', ', array_unique( $values ) );
    }

    /** @return string[] the siteaccesses of the site (site.ini AvailableSiteAccessList; the test settings in tests) */
    public static function siteaccesses()
    {
        if ( self::$settingsForTest !== null )
            return array_keys( self::$settingsForTest );
        try
        {
            return array_values( array_unique( (array)eZINI::instance()->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' ) ) );
        }
        catch ( Throwable $e )
        {
            return array();
        }
    }

    /**
     * eZOrder::attribute() met a stored envelope: the value for code that may decrypt the order, else ''.
     *
     * @param eZOrder $order
     * @param string $field
     * @param string $stored
     * @return string
     */
    public static function readField( eZOrder $order, $field, $stored )
    {
        $siteaccess = self::siteaccessOf( $order );
        $context = self::context( $siteaccess, $field );
        $encryption = expEncryption::instance();
        if ( !$encryption->isOwn( $stored ) && !self::canDecryptOrder( $order ) )
        {
            expEncryptionAudit::noteDecrypt( $context, (int)$order->attribute( 'id' ), true );
            return '';
        }
        $again = $encryption->cached( $stored ) !== null || $encryption->isOwn( $stored );
        $plain = $encryption->decrypt( $stored, array( 'context' => $context ) );
        if ( $plain === null )
            return '';
        if ( !$again && !expEncryptionAccess::isSystem() )
        {
            expEncryptionAudit::noteDecrypt( $context, (int)$order->attribute( 'id' ) );
            expEncryptionCachePolicy::decryptedShown( 'never' );
        }
        return $plain;
    }

    /**
     * Whether the current user may see the decrypted data of an order: the customer who placed it, or a user with
     * shop/administrate and encryption/decrypt for the order's siteaccess (limitation SiteAccess), or trusted kernel
     * work.
     *
     * @param eZOrder $order
     * @return bool
     */
    public static function canDecryptOrder( eZOrder $order )
    {
        if ( expEncryptionAccess::isSystem() )
            return true;
        if ( expEncryptionAccess::$deciderForTest !== null )
        {
            $decider = expEncryptionAccess::$deciderForTest;
            return (bool)$decider( -(int)$order->attribute( 'id' ) );
        }
        $user = eZUser::currentUser();
        if ( !$user instanceof eZUser )
            return false;
        if ( $user->isRegistered() && (int)$order->attribute( 'user_id' ) === (int)$user->id() )
            return true;
        $shop = $user->hasAccessTo( 'shop', 'administrate' );
        if ( $shop['accessWord'] === 'no' )
            return false;
        $access = $user->hasAccessTo( 'encryption', 'decrypt' );
        if ( $access['accessWord'] === 'yes' )
            return true;
        if ( $access['accessWord'] !== 'limited' )
            return false;
        $crc = (string)eZSys::ezcrc32( self::siteaccessOf( $order ) );
        foreach ( (array)$access['policies'] as $limitations )
        {
            if ( isset( $limitations['SiteAccess'] ) && in_array( $crc, array_map( 'strval', (array)$limitations['SiteAccess'] ), true )
                 && count( array_diff( array_keys( (array)$limitations ), array( 'SiteAccess' ) ) ) === 0 )
                return true;
        }
        return false;
    }

    /**
     * The siteaccess an order belongs to: its own (ezorder.siteaccess), else the current one.
     *
     * @param eZOrder $order
     * @return string
     */
    public static function siteaccessOf( eZOrder $order )
    {
        $siteaccess = $order->hasAttribute( 'siteaccess' ) ? (string)$order->rawAttribute( 'siteaccess' ) : '';
        if ( $siteaccess === '' && isset( $GLOBALS['eZCurrentAccess']['name'] ) )
            $siteaccess = (string)$GLOBALS['eZCurrentAccess']['name'];
        return $siteaccess;
    }

    /**
     * An order mail (confirmation, status) of a siteaccess that encrypts orders: encrypted (PGP/MIME or S/MIME) when
     * the receiver has a key, else [EncryptionSettings] MailMode decides: notice (default: the order number and a link
     * to read it after signing in, without the personal data), plain (as rendered).
     *
     * @param eZMail $mail the mail as rendered
     * @param eZOrder $order
     * @param string $text the rendered text
     * @param string $type text/plain or text/html
     * @return string encrypted, notice, plain
     */
    public static function protectMail( eZMail $mail, eZOrder $order, $text, $type = 'text/plain' )
    {
        $siteaccess = self::siteaccessOf( $order );
        $settings = self::settings( $siteaccess );
        if ( !$settings['enabled'] )
            return 'plain';
        if ( expEncryptionMailer::protectIfPossible( $mail, function () use ( $text ) { return $text; }, $type ) )
            return 'encrypted';
        if ( $settings['mail'] === 'plain' )
            return 'plain';
        $url = 'shop/orderview/' . (int)$order->attribute( 'id' );
        try
        {
            eZURI::transformURI( $url, false, 'full' );
        }
        catch ( Throwable $e )
        {
        }
        $notice = 'Your order %number was received. Its details are kept encrypted; read them after signing in: %url';
        $params = array( '%number' => (string)$order->attribute( 'order_nr' ), '%url' => $url );
        $notice = class_exists( 'ezpI18n' ) ? ezpI18n::tr( 'kernel/encryption', $notice, null, $params ) : strtr( $notice, $params );
        $mail->setContentType( 'text/plain' );
        $mail->setBody( $notice . "\n" );
        expEncryptionAudit::record( 'mail.notice', array( 'context' => self::context( $siteaccess, 'mail' ), 'object' => (int)$order->attribute( 'id' ) ) );
        return 'notice';
    }

    /**
     * Brings the stored orders of a siteaccess in line with its shop encryption: encrypted when it is on (also values
     * of another key than the siteaccess's after a rotation), decrypted back when it is off. Batches; a run that stopped
     * is run again.
     *
     * @param string $siteaccess
     * @param bool $apply false: count only
     * @param int $batch
     * @return array target, total, pending, changed, current, failed
     */
    public static function reencryptOrders( $siteaccess, $apply, $batch = 200 )
    {
        if ( !eZOrder::hasSiteaccessColumn() )
            throw new RuntimeException( 'expEncryptionShop: ezorder has no siteaccess column yet (./console exp:upgrade --apply)' );
        $settings = self::settings( $siteaccess );
        $report = array( 'siteaccess' => (string)$siteaccess, 'target' => $settings['enabled'] ? 'encrypt' : 'decrypt', 'apply' => (bool)$apply,
                         'total' => 0, 'pending' => 0, 'changed' => 0, 'current' => 0, 'failed' => 0 );
        $conditions = array( 'siteaccess' => (string)$siteaccess );
        $report['total'] = (int)eZPersistentObject::count( eZOrder::definition(), $conditions );
        $keyID = $settings['enabled'] ? self::key( $siteaccess )->id : null;
        for ( $offset = 0; $offset < $report['total']; $offset += max( 1, (int)$batch ) )
        {
            $orders = eZPersistentObject::fetchObjectList( eZOrder::definition(), null, $conditions, array( 'id' => 'asc' ),
                                                           array( 'offset' => $offset, 'limit' => max( 1, (int)$batch ) ) );
            foreach ( is_array( $orders ) ? $orders : array() as $order )
            {
                $pending = false;
                foreach ( array( 'data_text_1', 'data_text_2' ) as $field )
                {
                    $raw = (string)$order->rawAttribute( $field );
                    if ( $raw === '' )
                        continue;
                    $isEnvelope = expEncryptionEnvelope::looksLike( $raw );
                    if ( $settings['enabled'] ? ( !$isEnvelope && in_array( $field, $settings['fields'], true ) ) || ( $isEnvelope && ( expEncryptionEnvelope::describe( $raw )['key'] ?? '' ) !== $keyID ) : $isEnvelope )
                        $pending = true;
                }
                if ( !$pending )
                {
                    $report['current']++;
                    continue;
                }
                $report['pending']++;
                if ( !$apply )
                    continue;
                $ok = expEncryptionAccess::asSystem( function () use ( $order, $siteaccess ) {
                    foreach ( array( 'data_text_1', 'data_text_2' ) as $field )
                    {
                        $raw = (string)$order->rawAttribute( $field );
                        if ( !expEncryptionEnvelope::looksLike( $raw ) )
                            continue;
                        $plain = expEncryption::instance()->decrypt( $raw, array( 'context' => self::context( $siteaccess, $field ) ) );
                        if ( $plain === null )
                            return false;
                        $order->setAttribute( $field, $plain );
                    }
                    $order->store();
                    return true;
                } );
                $report[$ok ? 'changed' : 'failed']++;
            }
        }
        expEncryptionAudit::record( 'shop.reencrypt', array( 'result' => $report['failed'] ? 'failed' : 'ok', 'context' => self::context( $siteaccess, '*' ),
                                                             'count' => $report['changed'], 'details' => array( 'target' => $report['target'], 'apply' => (bool)$apply ) ) );
        return $report;
    }

    /**
     * Removes the personal data of orders: of a siteaccess older than its [EncryptionSettings] RetentionDays (the
     * retention policy), or of one customer (the right to erasure). The order, its items and totals stay for the
     * accounts; the account data, the extra data and the e-mail column are emptied.
     *
     * @param string $siteaccess
     * @param bool $apply
     * @param array $customer email or user_id, for one customer's orders; empty: by age
     * @return array orders (the ids), apply
     */
    public static function anonymize( $siteaccess, $apply, array $customer = array() )
    {
        if ( !eZOrder::hasSiteaccessColumn() )
            throw new RuntimeException( 'expEncryptionShop: ezorder has no siteaccess column yet (./console exp:upgrade --apply)' );
        $settings = self::settings( $siteaccess );
        $ids = array();
        if ( $customer )
        {
            $db = eZDB::instance();
            $where = array( "siteaccess = '" . $db->escapeString( (string)$siteaccess ) . "'" );
            if ( isset( $customer['user_id'] ) )
                $where[] = 'user_id = ' . (int)$customer['user_id'];
            if ( isset( $customer['email'] ) )
                $where[] = 'email IN ( ' . self::emailCondition( (string)$customer['email'] ) . ' )';
            foreach ( (array)$db->arrayQuery( 'SELECT id FROM ezorder WHERE ' . implode( ' AND ', $where ) ) as $row )
                $ids[] = (int)$row['id'];
        }
        else
        {
            if ( $settings['retention'] <= 0 )
                return array( 'orders' => array(), 'apply' => (bool)$apply );
            $before = time() - $settings['retention'] * 86400;
            $rows = eZPersistentObject::fetchObjectList( eZOrder::definition(), array( 'id', 'created' ), array( 'siteaccess' => (string)$siteaccess ), null, null, false );
            foreach ( is_array( $rows ) ? $rows : array() as $row )
                if ( (int)$row['created'] < $before )
                    $ids[] = (int)$row['id'];
        }
        sort( $ids );
        if ( $apply )
        {
            foreach ( $ids as $id )
            {
                $order = eZOrder::fetch( $id );
                if ( !$order instanceof eZOrder )
                    continue;
                $order->setAttribute( 'data_text_1', '' );
                $order->setAttribute( 'data_text_2', '' );
                $order->setAttribute( 'email', '' );
                $order->store();
            }
        }
        expEncryptionAudit::record( 'shop.anonymize', array( 'context' => self::context( $siteaccess, '*' ), 'count' => count( $ids ),
                                                             'details' => array( 'apply' => (bool)$apply, 'reason' => $customer ? 'customer' : 'retention' ) ) );
        return array( 'orders' => $ids, 'apply' => (bool)$apply );
    }

    /**
     * The personal data of one customer's orders, decrypted (the right of access), as an array for JSON. Audited.
     *
     * @param string $siteaccess
     * @param string $email
     * @return array[] id, order_nr, created, account (the account XML), extra
     */
    public static function exportCustomer( $siteaccess, $email )
    {
        if ( !eZOrder::hasSiteaccessColumn() )
            throw new RuntimeException( 'expEncryptionShop: ezorder has no siteaccess column yet (./console exp:upgrade --apply)' );
        $db = eZDB::instance();
        $rows = (array)$db->arrayQuery( "SELECT id FROM ezorder WHERE siteaccess = '" . $db->escapeString( (string)$siteaccess ) . "' AND email IN ( "
                                        . self::emailCondition( (string)$email ) . ' ) ORDER BY id' );
        $out = array();
        expEncryptionAccess::asSystem( function () use ( $rows, &$out ) {
            foreach ( $rows as $row )
            {
                $order = eZOrder::fetch( (int)$row['id'] );
                if ( $order instanceof eZOrder )
                    $out[] = array( 'id' => (int)$order->attribute( 'id' ), 'order_nr' => (int)$order->attribute( 'order_nr' ),
                                    'created' => (int)$order->attribute( 'created' ), 'account' => (string)$order->attribute( 'data_text_1' ),
                                    'extra' => (string)$order->attribute( 'data_text_2' ) );
            }
        } );
        expEncryptionAudit::record( 'shop.export', array( 'context' => self::context( $siteaccess, '*' ), 'count' => count( $out ) ) );
        return $out;
    }

    /**
     * Writes the shop encryption settings of a siteaccess into its shop.ini.append.php (settings/siteaccess/<name>/),
     * through the kernel's INI editor (a backup of the file first).
     *
     * @param string $siteaccess
     * @param array $settings enabled (bool), fields (names of FIELDS), search, mail, retention, key
     * @return array before, after (normalized), changed (bool)
     */
    public static function saveSettings( $siteaccess, array $settings )
    {
        $before = self::settings( $siteaccess );
        $editor = new expIniEditor( expIniEditor::scope( 'siteaccess:' . $siteaccess ), 'shop.ini' );
        $block = 'EncryptionSettings';
        $editor->set( $block, 'Enabled', !empty( $settings['enabled'] ) ? 'enabled' : 'disabled' );
        $editor->clearArray( $block, 'FieldList' );
        foreach ( (array)( $settings['fields'] ?? array() ) as $name )
        {
            if ( isset( self::FIELDS[$name] ) )
                $editor->add( $block, 'FieldList', $name );
        }
        $editor->set( $block, 'SearchMode', ( $settings['search'] ?? 'blind' ) === 'none' ? 'none' : 'blind' );
        $editor->set( $block, 'MailMode', ( $settings['mail'] ?? 'notice' ) === 'plain' ? 'plain' : 'notice' );
        $editor->set( $block, 'RetentionDays', (string)max( 0, (int)( $settings['retention'] ?? 0 ) ) );
        $key = trim( (string)( $settings['key'] ?? '' ) );
        $editor->set( $block, 'KeyId', expEncryptionEnvelope::validField( 'key', $key ) ? $key : '' );
        $editor->save();
        unset( self::$settings[(string)$siteaccess] );
        eZINI::resetAllInstances( false );
        $after = self::settings( $siteaccess );
        expEncryptionAudit::record( 'shop.settings', array( 'context' => self::context( $siteaccess, '*' ),
                                                            'details' => array( 'before' => json_encode( $before ), 'after' => json_encode( $after ) ) ) );
        return array( 'before' => $before, 'after' => $after, 'changed' => $before != $after );
    }

    /**
     * Rewrites the orders of a siteaccess after its shop encryption was switched: in the background with expqueue
     * (job encryption.reencrypt with payload shop), else at once up to [PerformanceSettings] SyncLimit orders; more wait
     * for ./console exp:encryption:shop:reencrypt.
     *
     * @param string $siteaccess
     * @return array queued (bool), report (when run at once), pending (when left for the command)
     */
    public static function schedule( $siteaccess )
    {
        if ( class_exists( 'expQueue' ) && class_exists( 'expQueueConfig' ) && class_exists( 'expEncryptionReencryptQueueHandler' ) )
        {
            try
            {
                if ( expQueue::installed() && expQueueConfig::instance()->jobType( expEncryptionReencrypt::JOB_TYPE ) !== null )
                {
                    expQueue::enqueue( expEncryptionReencrypt::JOB_TYPE, array( 'shop' => (string)$siteaccess ),
                                       array( 'idempotency_key' => 'encryption-shop:' . $siteaccess . ':' . time(), 'resource' => 'encryption:shop:' . $siteaccess ) );
                    return array( 'queued' => true, 'report' => null );
                }
            }
            catch ( Throwable $e )
            {
                eZDebug::writeWarning( 'The order rewrite could not be queued, it runs at once: ' . $e->getMessage(), __METHOD__ );
            }
        }
        $count = (int)eZPersistentObject::count( eZOrder::definition(), array( 'siteaccess' => (string)$siteaccess ) );
        if ( $count > max( 0, (int)expEncryption::setting( 'PerformanceSettings', 'SyncLimit', 1000 ) ) )
            return array( 'queued' => false, 'report' => null, 'pending' => $count );
        return array( 'queued' => false, 'report' => self::reencryptOrders( $siteaccess, true ) );
    }

    /** Forgets the settings read (start of a request, tests). */
    public static function reset()
    {
        self::$settings = array();
    }
}

?>
