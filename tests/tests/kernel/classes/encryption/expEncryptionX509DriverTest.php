<?php
/**
 * The X.509 driver of expEncryption with PHP's openssl extension, and its signatures against the openssl binary (that
 * check skipped without it; its files below var/tmp/ of this checkout, removed afterwards). No database.
 *
 *  XC-01 - An EC P-256 key: a self-signed certificate (PEM) the openssl binary reads, its SHA-256 fingerprint, id
 *          x509-<16 hex>; an envelope round trip; another context, a changed byte or another key refused
 *  XC-02 - An RSA-3072 key: the envelope carries x509-rsa-aes256gcm and round trips
 *  XC-03 - Signatures: verified by the driver and by openssl dgst -sha256 -verify; a changed text does not verify
 *  XC-04 - A certificate imported as somebody's public key encrypts to them; only their private key decrypts
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionX509DriverTest extends PHPUnit\Framework\TestCase
{
    /** @var expEncryptionX509Driver */
    private $driver;

    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        $this->driver = new expEncryptionX509Driver();
        if ( !$this->driver->availability()['available'] )
            $this->markTestSkipped( $this->driver->availability()['reason'] );
        expEncryption::$settingsForTest = array();
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/x509-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        // openssl_csr_new() needs an openssl.cnf, which a PHP on Windows may lack ([X509Settings] OpenSSLConfig)
        try
        {
            $this->driver->generateKey( array() );
        }
        catch ( RuntimeException $e )
        {
            $this->markTestSkipped( 'This PHP cannot make certificates: ' . $e->getMessage() );
        }
    }

    protected function tearDown(): void
    {
        expEncryption::$settingsForTest = null;
        foreach ( (array)glob( $this->dir . '/*' ) as $file )
            @unlink( $file );
        @rmdir( $this->dir );
    }

    private function service( array $keys )
    {
        return new expEncryption( new expEncryptionDriverRegistry( array( 'x509' => $this->driver ) ), expEncryptionKeyStore::memory( $keys ) );
    }

    /** XC-01 */
    public function testEcKey()
    {
        $key = $this->driver->generateKey( array( 'label' => 'Site certificate' ) );
        $other = $this->driver->generateKey( array() );
        $this->assertSame( 'x509-ecdh-aes256gcm', $key->algorithm );
        $this->assertStringStartsWith( '-----BEGIN CERTIFICATE-----', $key->publicKey );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{64}$/', $key->fingerprint );
        $this->assertSame( 'x509-' . substr( $key->fingerprint, 0, 16 ), $key->id );
        $this->assertSame( 'prime256v1', openssl_pkey_get_details( openssl_pkey_get_public( $key->publicKey ) )['ec']['curve_name'] );
        $service = $this->service( array( $key, $other ) );
        $stored = $service->encrypt( 'Zertifikat äöü', array( 'key' => $key, 'context' => 'cca:2' ) );
        $this->assertStringStartsWith( '$expenc$1$x509$x509-ecdh-aes256gcm$' . $key->id . '$cca:2$$', $stored );
        $fresh = function () use ( $service ) { return new expEncryption( $service->registry(), $service->keyStore() ); };
        $this->assertSame( 'Zertifikat äöü', $fresh()->decrypt( $stored, array( 'context' => 'cca:2' ) ) );
        $this->assertNull( $fresh()->decrypt( $stored, array( 'context' => 'cca:3' ) ) );
        $this->assertNull( $fresh()->decrypt( $stored, array( 'key' => $other ) ) );
        $envelope = expEncryptionEnvelope::parse( $stored );
        $envelope->payload[strlen( $envelope->payload ) - 1] = chr( ord( substr( $envelope->payload, -1 ) ) ^ 1 );
        $this->assertNull( $fresh()->decrypt( $envelope->toString() ) );
    }

    /** XC-02 */
    public function testRsaKey()
    {
        expEncryption::$settingsForTest = array( 'X509Settings' => array( 'KeyType' => 'rsa' ) );
        $key = $this->driver->generateKey( array() );
        $this->assertSame( 'x509-rsa-aes256gcm', $key->algorithm );
        $this->assertSame( 3072, openssl_pkey_get_details( openssl_pkey_get_public( $key->publicKey ) )['bits'] );
        $service = $this->service( array( $key ) );
        $stored = $service->encrypt( 'RSA', array( 'key' => $key ) );
        $this->assertSame( 'x509-rsa-aes256gcm', expEncryptionEnvelope::describe( $stored )['algorithm'] );
        $this->assertSame( 'RSA', ( new expEncryption( $service->registry(), $service->keyStore() ) )->decrypt( $stored ) );
    }

    /** XC-03 */
    public function testSignatures()
    {
        $key = $this->driver->generateKey( array() );
        $signature = $this->driver->sign( 'signed', $key, 'x509-sha256' );
        $this->assertTrue( $this->driver->verify( 'signed', $signature, $key, 'x509-sha256' ) );
        $this->assertFalse( $this->driver->verify( 'Signed', $signature, $key, 'x509-sha256' ) );
        $openssl = expEncryptionProcess::onPath( 'openssl' );
        if ( $openssl === '' || ( DIRECTORY_SEPARATOR === '\\' && getenv( 'EXP_TEST_ENCRYPTION_TOOLS' ) !== '1' ) )
            $this->markTestSkipped( 'The check with the openssl binary runs on Linux (EXP_TEST_ENCRYPTION_TOOLS=1 runs it on Windows)' );
        mkdir( $this->dir, 0700, true );
        file_put_contents( $this->dir . '/cert.pem', $key->publicKey );
        file_put_contents( $this->dir . '/sig', $signature );
        $pub = expEncryptionProcess::run( array( $openssl, 'x509', '-in', $this->dir . '/cert.pem', '-pubkey', '-noout' ) );
        file_put_contents( $this->dir . '/pub.pem', $pub['stdout'] );
        $out = expEncryptionProcess::run( array( $openssl, 'dgst', '-sha256', '-verify', $this->dir . '/pub.pem', '-signature', $this->dir . '/sig' ), 'signed' );
        $this->assertSame( 0, $out['code'], $out['stderr'] );
        $this->assertStringContainsString( 'Verified OK', $out['stdout'] );
        $fingerprint = expEncryptionProcess::run( array( $openssl, 'x509', '-in', $this->dir . '/cert.pem', '-noout', '-fingerprint', '-sha256' ) );
        $this->assertStringContainsString( strtoupper( implode( ':', str_split( $key->fingerprint, 2 ) ) ), $fingerprint['stdout'] );
    }

    /** XC-04 */
    public function testImportedCertificate()
    {
        $theirs = $this->driver->generateKey( array( 'owner' => 'user:9', 'label' => 'A user' ) );
        $public = $this->driver->importPublicKey( $theirs->publicKey, 'user:9' );
        $this->assertSame( array( 'public', 'user:9', $theirs->fingerprint, 'A user' ), array( $public->kind, $public->owner, $public->fingerprint, $public->label ) );
        $payload = $this->driver->encrypt( 'for the user', $public, $public->algorithm, 'h' );
        $this->assertNull( $this->driver->decrypt( $payload, $public, $public->algorithm, 'h' ) );
        $this->assertSame( 'for the user', $this->driver->decrypt( $payload, $theirs, $theirs->algorithm, 'h' ) );
        $this->expectException( RuntimeException::class );
        $this->driver->importPublicKey( 'not a certificate' );
    }
}

?>
