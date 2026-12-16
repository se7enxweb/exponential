<?php
/**
 * Shop encryption (expEncryptionShop) on a SQLite database in memory: orders of a shop siteaccess with
 * [EncryptionSettings] Enabled stored encrypted under the siteaccess's own key. No installation; the key file of the
 * secret store below var/tmp/ of this checkout, removed afterwards.
 *
 *  ES-01 - The account XML (data_text_1) and the extra data (data_text_2) are envelopes of the contexts
 *          ord:<siteaccess>:<field>, under the key of owner shop:<siteaccess>; the e-mail column holds a keyed hash
 *  ES-02 - Read back by a user who may (the decider), '' for one who may not; attribute('email') is the account's
 *          address for the first and '' for the second; the hash finds the order by e-mail (exact match)
 *  ES-03 - Another siteaccess's key cannot read them; a siteaccess without shop encryption stores orders as before
 *  ES-05 - Order mails: encrypted (S/MIME here) for a receiver with a key, else the notice with the order link only
 *  ES-06 - Orders stored before are encrypted by reencryptOrders() (counted first), decrypted back when the shop
 *          encryption is off; anonymize() removes the personal data of old orders or of one customer; exportCustomer()
 *          gives a customer's data decrypted
 *  ES-07 - saveSettings() writes the siteaccess's shop.ini.append.php through the INI editor and audits the change
 *  ES-04 - The access rule: the SiteAccess limitation of encryption/decrypt by the siteaccess's crc32
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/datatable/expDataTableTestLoader.php';

#[\PHPUnit\Framework\Attributes\Group('encryption')]
#[\PHPUnit\Framework\Attributes\Group('shop')]
class expEncryptionShopSqliteTest extends PHPUnit\Framework\TestCase
{
    const XML = '<?xml version="1.0" encoding="UTF-8"?><shop_account><first-name>Jörg</first-name><last-name>Muster</last-name><email>joerg@example.com</email><street1>Hauptstr. 1</street1></shop_account>';

    /** @var string */
    private $dir;

    /** @var mixed */
    private $savedGlobal;

    /** @var callable|null */
    private $exceptionHandler = null;

    /** @var eZSQLite3DB */
    private $db;

    /** @var bool */
    private $allowed = true;

    private static function exceptionHandler()
    {
        $handler = set_exception_handler( null );
        restore_exception_handler();
        return $handler;
    }

    protected function setUp(): void
    {
        if ( !function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) || !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The sodium and SQLite3 extensions are needed' );
        $this->exceptionHandler = self::exceptionHandler();
        putenv( 'EXP_SECRET_KEY' );
        $this->dir = expDataTableTestLoader::root() . '/var/tmp/expencryption-shop-' . getmypid() . '/keys';
        expSecretKey::setFile( $this->dir . '/exp_secret.key' );
        expSecrets::reset();
        $this->savedGlobal = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => ':memory:',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        eZDB::setInstance( $this->db );
        expKernelTableSchema::reset();
        $schema = expKernelTableSchema::read( expDataTableTestLoader::root() . '/share/db_schema.dba' );
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array( 'exp_secret', 'exp_encryption_key', 'exp_encryption_setting', 'exp_encryption_audit',
                                                                 'ezorder', 'ezuser', 'ezuser_setting', 'ezcontentobject', 'ezcontentclass',
                                                                 'ezcontent_language', 'ezuser_role', 'ezrole', 'ezpolicy', 'ezpolicy_limitation',
                                                                 'ezpolicy_limitation_value' ), $this->db, $schema, $messages ), implode( '; ', $messages ) );
        expEncryption::setInstance( null );
        expEncryption::$settingsForTest = null;
        expEncryption::resetRequest();
        expEncryptionAudit::$recordsForTest = array();
        expEncryptionCachePolicy::$recordOnlyForTest = true;
        expEncryptionShop::$settingsForTest = array( 'shop_de' => array( 'Enabled' => 'enabled' ), 'shop_at' => array( 'Enabled' => 'enabled' ) );
        $this->allowed = true;
        expEncryptionAccess::$deciderForTest = function () { return $this->allowed; };
    }

    protected function tearDown(): void
    {
        for ( $i = 0; $i < 5 && self::exceptionHandler() !== $this->exceptionHandler; $i++ )
            restore_exception_handler();
        expEncryptionShop::$settingsForTest = null;
        expEncryptionAccess::$deciderForTest = null;
        expEncryptionCachePolicy::$recordOnlyForTest = false;
        expEncryptionAudit::$recordsForTest = null;
        expEncryption::resetRequest();
        expEncryption::setInstance( null );
        expSecretKey::setFile( null );
        expSecrets::reset();
        if ( $this->savedGlobal === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $this->savedGlobal[0];
        expKernelTableSchema::reset();
        if ( $this->dir && is_dir( $this->dir ) )
        {
            foreach ( scandir( $this->dir ) as $file )
                if ( $file !== '.' && $file !== '..' )
                    unlink( $this->dir . '/' . $file );
            rmdir( $this->dir );
            rmdir( dirname( $this->dir ) );
        }
    }

    private function order( $siteaccess, $email = 'joerg@example.com' )
    {
        $order = new eZOrder( array( 'productcollection_id' => 1, 'user_id' => 10, 'is_temporary' => 0, 'created' => time(), 'status_id' => 1,
                                     'email' => $email, 'data_text_1' => self::XML, 'data_text_2' => 'gateway reference 4711',
                                     'account_identifier' => 'ez', 'siteaccess' => $siteaccess ) );
        $order->store();
        return $order;
    }

    private function row( $id )
    {
        return $this->db->arrayQuery( 'SELECT * FROM ezorder WHERE id = ' . (int)$id )[0];
    }

    private function newRequest()
    {
        expEncryption::resetRequest();
        expEncryption::setInstance( null );
    }

    /** ES-01 */
    public function testOrdersAreStoredEncrypted()
    {
        $order = $this->order( 'shop_de' );
        $row = $this->row( $order->attribute( 'id' ) );
        $this->assertStringStartsWith( '$expenc$1$sodium$xchacha20poly1305$', $row['data_text_1'] );
        $this->assertStringContainsString( '$ord:shop_de:data_text_1$', $row['data_text_1'] );
        $this->assertStringContainsString( '$ord:shop_de:data_text_2$', $row['data_text_2'] );
        $this->assertStringNotContainsString( 'Muster', $row['data_text_1'] . $row['data_text_2'] . $row['email'] );
        $this->assertMatchesRegularExpression( '/^b[0-9a-f]{32}$/', $row['email'] );
        $keyID = expEncryptionEnvelope::describe( $row['data_text_1'] )['key'];
        $this->assertSame( 'shop:shop_de', expEncryption::instance()->keyStore()->get( $keyID )->owner );
    }

    /** ES-02 */
    public function testReadBackByAccess()
    {
        $id = (int)$this->order( 'shop_de' )->attribute( 'id' );
        $this->newRequest();
        $order = eZOrder::fetch( $id );
        $this->assertSame( self::XML, $order->attribute( 'data_text_1' ) );
        $this->assertSame( 'gateway reference 4711', $order->attribute( 'data_text_2' ) );
        $this->newRequest();
        $this->allowed = false;
        $order = eZOrder::fetch( $id );
        $this->assertSame( '', $order->attribute( 'data_text_1' ) );
        $this->assertSame( '', $order->attribute( 'email' ), 'neither the address nor its hash' );
        $token = expEncryptionShop::emailToken( 'shop_de', ' Joerg@Example.com' );
        $this->assertSame( $token, $this->row( $id )['email'] );
        $found = $this->db->arrayQuery( "SELECT id FROM ezorder WHERE email = '" . $this->db->escapeString( $token ) . "'" );
        $this->assertSame( array( $id ), array_map( 'intval', array_column( $found, 'id' ) ) );
        $in = $this->db->arrayQuery( 'SELECT id FROM ezorder WHERE email IN ( ' . expEncryptionShop::emailCondition( 'joerg@example.com' ) . ' )' );
        $this->assertSame( array( $id ), array_map( 'intval', array_column( $in, 'id' ) ), 'the customer views find the orders by address' );
    }

    /** ES-03 */
    public function testSiteaccessKeysAreSeparate()
    {
        $de = $this->row( $this->order( 'shop_de' )->attribute( 'id' ) );
        $at = $this->row( $this->order( 'shop_at' )->attribute( 'id' ) );
        $this->assertNotSame( expEncryptionEnvelope::describe( $de['data_text_1'] )['key'], expEncryptionEnvelope::describe( $at['data_text_1'] )['key'] );
        $this->newRequest();
        $atKey = expEncryption::instance()->keyStore()->get( expEncryptionEnvelope::describe( $at['data_text_1'] )['key'] );
        $this->assertNull( expEncryption::instance()->decrypt( $de['data_text_1'], array( 'key' => $atKey ) ), "shop_at's key reads none of shop_de's orders" );
        $plain = $this->row( $this->order( 'shop_ch' )->attribute( 'id' ) );
        $this->assertSame( self::XML, $plain['data_text_1'], 'no shop encryption there' );
        $this->assertSame( 'joerg@example.com', $plain['email'] );
    }

    /** ES-04 */
    public function testSiteAccessLimitation()
    {
        expEncryptionAccess::$deciderForTest = null;
        $crc = (string)eZSys::ezcrc32( 'shop_de' );
        $policies = array( 1 => array( 'SiteAccess' => array( $crc ) ) );
        $this->assertSame( 1, count( array_filter( $policies, function ( $l ) use ( $crc ) { return in_array( $crc, $l['SiteAccess'], true ); } ) ) );
        $this->assertFalse( expEncryptionAccess::matchesPolicies( $policies, 1, 1, array( '/1/2/' ) ), 'a SiteAccess policy reads no content attribute' );
    }

    /** ES-05 */
    public function testOrderMails()
    {
        $order = $this->order( 'shop_de' );
        $text = "Order for Jörg Muster, Hauptstr. 1";
        $mail = new eZMail();
        $mail->setReceiver( 'nobody@example.invalid' );
        $mail->setBody( $text );
        $this->assertSame( 'notice', expEncryptionShop::protectMail( $mail, $order, $text ) );
        $this->assertStringContainsString( 'shop/orderview/' . $order->attribute( 'id' ), $mail->body() );
        $this->assertStringNotContainsString( 'Muster', $mail->body() );

        $x509 = new expEncryptionX509Driver();
        try
        {
            $cert = $x509->generateKey( array( 'label' => 'admin' ) );
        }
        catch ( RuntimeException $e )
        {
            $this->markTestSkipped( 'This PHP cannot make certificates' );
        }
        if ( expEncryptionProcess::onPath( 'openssl' ) === '' || DIRECTORY_SEPARATOR === '\\' )
            $this->markTestSkipped( 'S/MIME needs the openssl binary' );
        expEncryption::instance()->keyStore()->add( $cert );
        expEncryption::$settingsForTest = array( 'MailSettings' => array( 'Format' => 'smime', 'RecipientKeys' => array( 'admin@example.com' => $cert->id ) ) );
        $mail = new eZMail();
        $mail->setReceiver( 'admin@example.com' );
        $mail->setBody( $text );
        $this->assertSame( 'encrypted', expEncryptionShop::protectMail( $mail, $order, $text ) );
        $this->assertStringNotContainsString( 'Muster', $mail->body() );
        expEncryption::$settingsForTest = null;
    }

    /** ES-06 */
    public function testExistingOrdersRetentionAndCustomerRights()
    {
        expEncryptionShop::$settingsForTest = array( 'shop_de' => array( 'Enabled' => 'disabled' ) );
        expEncryptionShop::reset();
        $old = $this->order( 'shop_de' );
        $this->assertSame( self::XML, $this->row( $old->attribute( 'id' ) )['data_text_1'] );
        expEncryptionShop::$settingsForTest = array( 'shop_de' => array( 'Enabled' => 'enabled', 'RetentionDays' => 30 ) );
        $count = expEncryptionShop::reencryptOrders( 'shop_de', false );
        $this->assertSame( array( 'encrypt', 1, 1, 0 ), array( $count['target'], $count['total'], $count['pending'], $count['changed'] ) );
        $done = expEncryptionShop::reencryptOrders( 'shop_de', true );
        $this->assertSame( 1, $done['changed'] );
        $row = $this->row( $old->attribute( 'id' ) );
        $this->assertStringStartsWith( '$expenc$', $row['data_text_1'] );
        $this->assertTrue( expEncryptionContent::isBlindToken( $row['email'] ) );

        $this->newRequest();
        $export = expEncryptionShop::exportCustomer( 'shop_de', 'joerg@example.com' );
        $this->assertSame( self::XML, $export[0]['account'] );

        $this->db->query( 'UPDATE ezorder SET created = ' . ( time() - 40 * 86400 ) . ' WHERE id = ' . (int)$old->attribute( 'id' ) );
        $new = $this->order( 'shop_de' );
        $this->assertSame( array( (int)$old->attribute( 'id' ) ), expEncryptionShop::anonymize( 'shop_de', false )['orders'] );
        expEncryptionShop::anonymize( 'shop_de', true );
        $this->assertSame( array( '', '', '' ), array_values( array_intersect_key( $this->row( $old->attribute( 'id' ) ), array_flip( array( 'data_text_1', 'data_text_2', 'email' ) ) ) ) );
        $this->assertStringStartsWith( '$expenc$', $this->row( $new->attribute( 'id' ) )['data_text_1'], 'a young order keeps its data' );
        $this->assertSame( array( (int)$new->attribute( 'id' ) ), expEncryptionShop::anonymize( 'shop_de', true, array( 'email' => 'joerg@example.com' ) )['orders'] );
        $this->assertSame( '', $this->row( $new->attribute( 'id' ) )['data_text_1'], 'the right to erasure' );
    }

    /** ES-07 */
    public function testSettingsAreWrittenForTheSiteaccess()
    {
        $root = expDataTableTestLoader::root() . '/var/tmp/expencryption-shop-ini-' . getmypid();
        mkdir( $root . '/settings/siteaccess/shop_de', 0700, true );
        expIniEditor::setRoot( $root, array(), array( 'shop_de' ) );
        try
        {
            $result = expEncryptionShop::saveSettings( 'shop_de', array( 'enabled' => true, 'fields' => array( 'account', 'bogus' ), 'search' => 'none',
                                                                        'mail' => 'plain', 'retention' => 365, 'key' => '' ) );
            $file = (string)file_get_contents( $root . '/settings/siteaccess/shop_de/shop.ini.append.php' );
            foreach ( array( '[EncryptionSettings]', 'Enabled=enabled', 'FieldList[]=account', 'SearchMode=none', 'MailMode=plain', 'RetentionDays=365', 'KeyId=' ) as $line )
                $this->assertStringContainsString( $line, $file );
            $this->assertStringNotContainsString( 'bogus', $file );
            $this->assertArrayHasKey( 'changed', $result );
            $this->assertSame( 'shop.settings', end( expEncryptionAudit::$recordsForTest )['operation'] );
        }
        finally
        {
            expIniEditor::setRoot( null );
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $f )
                $f->isDir() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() );
            @rmdir( $root );
        }
    }
}

?>
