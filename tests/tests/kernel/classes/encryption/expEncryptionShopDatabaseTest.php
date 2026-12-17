<?php
/**
 * Shop encryption on a seeded test shop: the database of the run (tests/runtests.php --dsn, the database legs of CI) or
 * a throwaway database with the kernel schema and the clean data; never a site's database, never a live shop. Skipped
 * without one. Orders of two shop siteaccesses are seeded and read back through eZOrder.
 *
 *  ESD-01 - Seeded orders of an encrypting siteaccess are envelopes in ezorder under per-order keys; the other
 *           siteaccess's orders stay plain; the customer views find them by e-mail; erasure shreds and empties them
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionShopDatabaseTest extends ezpDatabaseTestCase
{
    /** @var string */
    private $keyDir;

    protected function setUp(): void
    {
        if ( !function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) )
            $this->markTestSkipped( 'The sodium extension is not loaded' );
        parent::setUp();
        if ( !eZOrder::hasSiteaccessColumn( true ) )
            $this->markTestSkipped( 'ezorder has no siteaccess column in this schema' );
        putenv( 'EXP_SECRET_KEY' );
        $this->keyDir = dirname( __DIR__, 5 ) . '/var/tmp/expencryption-shopdb-' . getmypid();
        expSecretKey::setFile( $this->keyDir . '/exp_secret.key' );
        expSecrets::reset();
        expKernelTableSchema::reset();
        expEncryption::setInstance( null );
        expEncryption::resetRequest();
        expEncryptionCachePolicy::$recordOnlyForTest = true;
        expEncryptionAccess::$deciderForTest = function () { return true; };
        expEncryptionShop::$settingsForTest = array( 'shop_secure' => array( 'Enabled' => 'enabled' ), 'shop_plain' => array() );
    }

    protected function tearDown(): void
    {
        expEncryptionShop::$settingsForTest = null;
        expEncryptionAccess::$deciderForTest = null;
        expEncryptionCachePolicy::$recordOnlyForTest = false;
        expEncryption::resetRequest();
        expEncryption::setInstance( null );
        expSecretKey::setFile( null );
        expSecrets::reset();
        foreach ( (array)glob( $this->keyDir . '/{,.}[!.]*', GLOB_BRACE ) as $file )
            @unlink( $file );
        @rmdir( $this->keyDir );
        parent::tearDown();
    }

    private function seed( $siteaccess, $email, $name )
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><shop_account><first-name>' . $name . '</first-name><email>' . $email . '</email></shop_account>';
        $order = new eZOrder( array( 'productcollection_id' => 0, 'user_id' => 10, 'is_temporary' => 0, 'created' => time(), 'status_id' => 1,
                                     'email' => $email, 'data_text_1' => $xml, 'data_text_2' => '', 'account_identifier' => 'ez',
                                     'siteaccess' => $siteaccess ) );
        $order->store();
        return (int)$order->attribute( 'id' );
    }

    /** ESD-01 */
    public function testSeededShop()
    {
        $secure = array( $this->seed( 'shop_secure', 'anna@example.com', 'Anna' ), $this->seed( 'shop_secure', 'ben@example.com', 'Ben' ) );
        $plain = $this->seed( 'shop_plain', 'anna@example.com', 'Anna' );
        $db = eZDB::instance();
        foreach ( $secure as $id )
        {
            $row = $db->arrayQuery( 'SELECT data_text_1, email FROM ezorder WHERE id = ' . $id )[0];
            $this->assertStringStartsWith( '$expenc$1$sodium$xchacha20poly1305$order-', $row['data_text_1'] );
            $this->assertMatchesRegularExpression( '/^b[0-9a-f]{32}$/', $row['email'] );
        }
        $this->assertStringContainsString( '<first-name>Anna</first-name>', $db->arrayQuery( 'SELECT data_text_1 FROM ezorder WHERE id = ' . $plain )[0]['data_text_1'] );
        $found = $db->arrayQuery( 'SELECT id FROM ezorder WHERE email IN ( ' . expEncryptionShop::emailCondition( 'anna@example.com' ) . ' ) ORDER BY id' );
        $this->assertSame( array( $secure[0], $plain ), array_map( 'intval', array_column( $found, 'id' ) ) );
        expEncryption::resetRequest();
        expEncryption::setInstance( null );
        $this->assertStringContainsString( 'Ben', eZOrder::fetch( $secure[1] )->attribute( 'data_text_1' ) );
        $erased = expEncryptionShop::anonymize( 'shop_secure', true, array( 'email' => 'anna@example.com' ) );
        $this->assertSame( array( $secure[0] ), $erased['orders'] );
        $this->assertSame( '', (string)$db->arrayQuery( 'SELECT data_text_1 FROM ezorder WHERE id = ' . $secure[0] )[0]['data_text_1'] );
    }
}

?>
