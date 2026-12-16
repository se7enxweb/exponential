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

    /** Forgets the settings read (start of a request, tests). */
    public static function reset()
    {
        self::$settings = array();
    }
}

?>
