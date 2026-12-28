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
 *  ES-08 - Crypto-shredding: an order's data key destroyed, its data cannot be read any more, another order's can;
 *          anonymize() shreds before it empties the fields
 *  ES-09 - Item option texts with FieldList item_options: stored encrypted, read for whom may read the order
 *  ES-10 - A generated order file (an invoice PDF) stored encrypted at rest under the order's data key, read back by
 *          whom may read the order, null for others, unreadable after crypto-shredding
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

    /** @var array|null the signed-in user before the test ([ value ]), null: none */
    private $savedUser;

    /** @var array|null eZOrder's kept answer of hasSiteaccessColumn() before the test ([ value ]) */
    private $savedColumn;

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
        // a user signed in by a test before belongs to another database: code acting as the current user (the visit
        // of eZUser) would write to tables this database does not have, inside a transaction. Start as the anonymous
        // user, as a request without a login does
        $this->savedUser = array_key_exists( 'eZUserGlobalInstance_', $GLOBALS ) ? array( $GLOBALS['eZUserGlobalInstance_'] ) : null;
        unset( $GLOBALS['eZUserGlobalInstance_'] );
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
                                                                 'ezorder', 'ezproductcollection_item', 'ezproductcollection_item_opt', 'ezuser', 'ezuser_setting', 'ezuservisit', 'ezbasket', 'ezcontentobject', 'ezcontentclass',
                                                                 'ezcontent_language', 'ezuser_role', 'ezrole', 'ezpolicy', 'ezpolicy_limitation',
                                                                 'ezpolicy_limitation_value' ), $this->db, $schema, $messages ), implode( '; ', $messages ) );
        // a test before may have asked a database without the column: eZOrder keeps that answer
        $this->savedColumn = array( ( new ReflectionProperty( 'eZOrder', 'siteaccessColumn' ) )->getValue() );
        $this->assertTrue( eZOrder::hasSiteaccessColumn( true ) );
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
        if ( $this->savedUser === null )
            unset( $GLOBALS['eZUserGlobalInstance_'] );
        else
            $GLOBALS['eZUserGlobalInstance_'] = $this->savedUser[0];
        if ( $this->savedColumn !== null )
            ( new ReflectionProperty( 'eZOrder', 'siteaccessColumn' ) )->setValue( null, $this->savedColumn[0] );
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
        $key = expEncryption::instance()->keyStore()->get( $keyID );
        $this->assertSame( 'order:shop_de', $key->owner, 'a data key of its own' );
        $this->assertStringStartsWith( 'wrapped:$expenc$1$sodium$xchacha20poly1305$', expSecrets::get( $key->secretName ), 'wrapped by the shop key' );
        $wrapper = expEncryptionEnvelope::describe( substr( expSecrets::get( $key->secretName ), 8 ) )['key'];
        $this->assertSame( 'shop:shop_de', expEncryption::instance()->keyStore()->get( $wrapper )->owner );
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
        if ( expEncryptionProcess::onPath( 'openssl' ) === '' || ( DIRECTORY_SEPARATOR === '\\' && getenv( 'EXP_TEST_ENCRYPTION_TOOLS' ) !== '1' ) )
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

    /** ES-08 */
    public function testCryptoShredding()
    {
        $a = $this->order( 'shop_de' );
        $b = $this->order( 'shop_de' );
        $rowA = $this->row( $a->attribute( 'id' ) );
        $this->assertNotSame( expEncryptionEnvelope::describe( $rowA['data_text_1'] )['key'],
                              expEncryptionEnvelope::describe( $this->row( $b->attribute( 'id' ) )['data_text_1'] )['key'], 'one data key per order' );
        $this->newRequest();
        $this->assertSame( 1, expEncryptionShop::shredOrder( eZOrder::fetch( (int)$a->attribute( 'id' ) ) ) );
        $this->newRequest();
        $this->assertSame( '', eZOrder::fetch( (int)$a->attribute( 'id' ) )->attribute( 'data_text_1' ), 'shredded' );
        $this->assertSame( self::XML, eZOrder::fetch( (int)$b->attribute( 'id' ) )->attribute( 'data_text_1' ), 'the other order is untouched' );
        $this->assertSame( $rowA['data_text_1'], $this->row( $a->attribute( 'id' ) )['data_text_1'], 'the ciphertext is still there, unreadable' );
        $this->assertContains( 'key.shred', array_column( (array)expEncryptionAudit::$recordsForTest, 'operation' ), 'audited' );
    }

    /** ES-09 */
    public function testItemOptionTexts()
    {
        expEncryptionShop::$settingsForTest = array( 'shop_de' => array( 'Enabled' => 'enabled', 'FieldList' => array( 'account', 'item_options' ) ) );
        expEncryptionShop::$currentSiteaccessForTest = 'shop_de';
        try
        {
            $this->db->query( 'INSERT INTO ezproductcollection_item ( id, productcollection_id, contentobject_id, item_count, price, is_vat_inc, vat_value, discount, name ) VALUES ( 70, 1, 5, 1, 10, 1, 19, 0, \'Ring\' )' );
            $option = eZProductCollectionItemOption::create( 70, 1, 'Engraving', 'Für Anna, 4711', 0, 5 );
            $option->store();
            $row = $this->db->arrayQuery( 'SELECT name, value FROM ezproductcollection_item_opt WHERE id = ' . (int)$option->attribute( 'id' ) )[0];
            $this->assertStringContainsString( '$ord:shop_de:opt$', $row['value'] );
            $this->assertStringNotContainsString( 'Anna', $row['value'] . $row['name'] );
            $this->order( 'shop_de' );
            $this->newRequest();
            $read = eZProductCollectionItemOption::fetchList( 70 )[0];
            $this->assertSame( 'Für Anna, 4711', $read->attribute( 'value' ) );
            $this->allowed = false;
            $this->newRequest();
            $this->assertSame( '', eZProductCollectionItemOption::fetchList( 70 )[0]->attribute( 'value' ) );
        }
        finally
        {
            expEncryptionShop::$currentSiteaccessForTest = null;
        }
    }

    /** ES-10 */
    public function testOrderFilesAtRest()
    {
        $order = $this->order( 'shop_de' );
        $pdf = "%PDF-1.7\n" . str_repeat( 'Rechnung Jörg Muster ', 50 );
        $path = expEncryptionShop::storeOrderFile( $order, 'invoice.pdf', $pdf );
        try
        {
            $this->assertStringEndsWith( '/encrypted-orders/' . $order->attribute( 'id' ) . '/invoice.pdf.enc', $path );
            $stored = (string)eZClusterFileHandler::instance( $path )->fetchContents();
            $this->assertStringStartsWith( '$expenc$1$sodium$xchacha20poly1305$order-', $stored );
            $this->assertStringNotContainsString( 'Muster', $stored );
            $this->newRequest();
            $this->assertSame( $pdf, expEncryptionShop::readOrderFile( eZOrder::fetch( (int)$order->attribute( 'id' ) ), 'invoice.pdf' ) );
            $this->allowed = false;
            $this->newRequest();
            $this->assertNull( expEncryptionShop::readOrderFile( eZOrder::fetch( (int)$order->attribute( 'id' ) ), 'invoice.pdf' ) );
            $this->allowed = true;
            expEncryptionShop::shredOrder( eZOrder::fetch( (int)$order->attribute( 'id' ) ) );
            $this->newRequest();
            $this->assertNull( expEncryptionShop::readOrderFile( eZOrder::fetch( (int)$order->attribute( 'id' ) ), 'invoice.pdf' ), 'shredded' );
        }
        finally
        {
            eZClusterFileHandler::instance( $path )->delete();
        }
    }
}

?>
