<?php
/**
 * Encryption in the browser: design/standard/javascript/exp_encryption.js with the vendored libsodium.js and
 * OpenPGP.js, run by node in a context that looks like a browser page (skipped without node), and the server side that
 * takes its envelopes (expEncryptionContent::acceptsBrowserEnvelope(), browserKey()). Files below var/tmp/ of this
 * checkout, removed afterwards. No database.
 *
 *  EB-01 - A sealed box made in the browser decrypts with the site's key pair through expEncryption, bound to its
 *          context; the vendored files are the published packages (README.txt lists their integrity)
 *  EB-02 - An OpenPGP message made in the browser with OpenPGP.js decrypts through the OpenPGP driver (gpg)
 *  EB-03 - The operator exp_encryption_browser_key gives driver, key id and base64url public key of the site's key pair
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionBrowserTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        if ( expEncryptionProcess::onPath( 'node' ) === '' )
            $this->markTestSkipped( 'node is not installed' );
        if ( !function_exists( 'sodium_crypto_box_seal' ) )
            $this->markTestSkipped( 'The sodium extension is not loaded' );
        $this->dir = self::root() . '/var/tmp/browser-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0700, true );
        expEncryption::$settingsForTest = array();
    }

    protected function tearDown(): void
    {
        expEncryption::setInstance( null );
        expEncryption::$settingsForTest = null;
        if ( $this->dir && is_dir( $this->dir ) )
        {
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $file )
                $file->isDir() ? @rmdir( $file->getPathname() ) : @unlink( $file->getPathname() );
            @rmdir( $this->dir );
        }
    }

    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    private function inBrowser( $driver, $keyID, $publicKey, $context, $value )
    {
        file_put_contents( $this->dir . '/key', $publicKey );
        file_put_contents( $this->dir . '/value', $value );
        $result = expEncryptionProcess::run( array( expEncryptionProcess::onPath( 'node' ), __DIR__ . '/js/encrypt_in_browser_scripts.js', self::root(),
                                                    $driver, $keyID, $this->dir . '/key', $context, $this->dir . '/value' ), '', array(), null, 120 );
        $this->assertSame( 0, $result['code'], $result['stderr'] );
        return $result['stdout'];
    }

    /** EB-01 */
    public function testSealedBoxFromTheBrowser()
    {
        $sodium = new expEncryptionSodiumDriver();
        $pair = $sodium->generateKey( array( 'kind' => 'box' ) );
        $service = new expEncryption( new expEncryptionDriverRegistry( array( 'sodium' => $sodium ) ), expEncryptionKeyStore::memory( array( $pair ) ) );
        $envelope = $this->inBrowser( 'sodium', $pair->id, expEncryptionEnvelope::base64UrlEncode( $pair->publicKey ), 'ica:7', 'Grüße, 0151 2345' );
        $this->assertStringStartsWith( '$expenc$1$sodium$sealedbox-x25519$' . $pair->id . '$ica:7$$', $envelope );
        $this->assertSame( 'Grüße, 0151 2345', $service->decrypt( $envelope, array( 'context' => 'ica:7' ) ) );
        $this->assertNull( ( new expEncryption( $service->registry(), $service->keyStore() ) )->decrypt( $envelope, array( 'context' => 'ica:8' ) ) );
        $readme = (string)file_get_contents( self::root() . '/design/standard/javascript/lib/encryption/README.txt' );
        foreach ( array( 'libsodium.js', 'libsodium-wrappers.js', 'openpgp.min.js' ) as $file )
        {
            $this->assertFileExists( self::root() . '/design/standard/javascript/lib/encryption/' . $file );
            $this->assertStringContainsString( $file, $readme );
        }
    }

    /** EB-02 */
    public function testOpenPGPFromTheBrowser()
    {
        $pgp = new expEncryptionOpenPGPDriver( $this->dir . '/gnupg' );
        if ( !$pgp->availability()['available'] || ( DIRECTORY_SEPARATOR === '\\' && getenv( 'EXP_TEST_ENCRYPTION_TOOLS' ) !== '1' ) )
            $this->markTestSkipped( 'GnuPG is not installed here' );
        try
        {
            $key = $pgp->generateKey( array( 'uid' => 'Browser test <browser@example.com>' ) );
            $service = new expEncryption( new expEncryptionDriverRegistry( array( 'openpgp' => $pgp ) ), expEncryptionKeyStore::memory( array( $key ) ) );
            $envelope = $this->inBrowser( 'openpgp', $key->id, $key->publicKey, 'cca:3', 'from OpenPGP.js' );
            $this->assertStringStartsWith( '$expenc$1$openpgp$openpgp$' . $key->id . '$cca:3$$', $envelope );
            $this->assertSame( 'from OpenPGP.js', $service->decrypt( $envelope, array( 'context' => 'cca:3' ) ) );
        }
        finally
        {
            $pgp->stopAgent();
        }
    }

    /** EB-03 */
    public function testBrowserKeyOperator()
    {
        $sodium = new expEncryptionSodiumDriver();
        $pair = $sodium->generateKey( array( 'kind' => 'box' ) );
        expEncryption::setInstance( new expEncryption( new expEncryptionDriverRegistry( array( 'sodium' => $sodium ) ), expEncryptionKeyStore::memory( array( $pair ) ) ) );
        $key = expEncryptionOperators::apply( 'exp_encryption_browser_key', null, array() );
        $this->assertSame( array( 'driver' => 'sodium', 'key' => $pair->id, 'algorithm' => 'sealedbox-x25519',
                                  'public_key' => expEncryptionEnvelope::base64UrlEncode( $pair->publicKey ) ), $key );
    }
}

?>
