<?php
/**
 * The SSH key driver of expEncryption: the age format to ssh-ed25519 and ssh-rsa keys and SSH signatures, in PHP, and
 * against the real tools where they are installed (age, ssh-keygen, openssl; each check skipped without its tool).
 * Key files the tools need are written below var/tmp/ of this checkout and removed afterwards. No database.
 *
 *  SH-01 - A key made: ssh-ed25519 public line, an OpenSSH private key ssh-keygen reads back (the same public key), the
 *          fingerprint ssh-keygen -l shows, id ssh-<16 hex>
 *  SH-02 - An envelope through expEncryption: a round trip, another context or key refused, a changed byte refused
 *  SH-03 - Interop with age: age -d decrypts a payload without a header; a file age made with -r <ssh-ed25519 line>
 *          decrypts through the driver; several chunks (over 64 KiB)
 *  SH-04 - ssh-rsa: a value encrypted to a user's RSA key, decrypted by age with the RSA private key
 *  SH-05 - SSH signatures: verified by the driver and by ssh-keygen -Y verify; a signature of ssh-keygen -Y sign
 *          verifies through the driver; a changed text does not
 *  SH-06 - importPublicKey() takes ssh-ed25519 and ssh-rsa lines and refuses anything else
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionSSHDriverTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    /** @var expEncryptionSSHDriver */
    private $driver;

    protected function setUp(): void
    {
        if ( !function_exists( 'sodium_crypto_sign_ed25519_pk_to_curve25519' ) )
            $this->markTestSkipped( 'The sodium extension is not loaded' );
        $this->driver = new expEncryptionSSHDriver();
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/ssh-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0700, true );
        expEncryption::$settingsForTest = array();
    }

    protected function tearDown(): void
    {
        expEncryption::$settingsForTest = null;
        foreach ( (array)glob( $this->dir . '/*' ) as $file )
            @unlink( $file );
        @rmdir( $this->dir );
    }

    private function tool( $name )
    {
        if ( DIRECTORY_SEPARATOR === '\\' && getenv( 'EXP_TEST_ENCRYPTION_TOOLS' ) !== '1' )
            $this->markTestSkipped( "The interop with $name is checked on Linux (EXP_TEST_ENCRYPTION_TOOLS=1 runs it on Windows)" );
        $path = expEncryptionProcess::onPath( $name );
        if ( $path === '' )
            $this->markTestSkipped( "$name is not installed" );
        return $path;
    }

    private function file( $name, $content )
    {
        file_put_contents( $this->dir . '/' . $name, $content );
        chmod( $this->dir . '/' . $name, 0600 );
        // Windows: OpenSSH takes a private key only when no other account may read the file
        if ( DIRECTORY_SEPARATOR === '\\' && getenv( 'EXP_TEST_ENCRYPTION_TOOLS' ) === '1' )
        {
            $icacls = getenv( 'SystemRoot' ) . '\\System32\\icacls.exe';
            $done = expEncryptionProcess::run( array( $icacls, str_replace( '/', '\\', $this->dir . '/' . $name ), '/inheritance:r', '/grant:r', getenv( 'USERNAME' ) . ':F' ) );
            $this->assertSame( 0, $done['code'], $done['stdout'] . $done['stderr'] );
        }
        return $this->dir . '/' . $name;
    }

    /** SH-01 */
    public function testKey()
    {
        $key = $this->driver->generateKey( array( 'label' => 'site key' ) );
        $this->assertMatchesRegularExpression( '/^ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAI[A-Za-z0-9+\/]+=* site-key$/', $key->publicKey );
        $this->assertMatchesRegularExpression( '/^ssh-[0-9a-f]{16}$/', $key->id );
        $this->assertStringStartsWith( '-----BEGIN OPENSSH PRIVATE KEY-----', $key->secret() );
        $parsed = expEncryptionSSHDriver::parsePrivateKey( $key->secret() );
        $this->assertSame( 64, strlen( $parsed['secret'] ) );
        $keygen = $this->tool( 'ssh-keygen' );
        $private = $this->file( 'id', $key->secret() );
        $out = expEncryptionProcess::run( array( $keygen, '-y', '-f', $private ) );
        $this->assertSame( 0, $out['code'], $out['stderr'] );
        $this->assertSame( implode( ' ', array_slice( explode( ' ', $key->publicKey ), 0, 2 ) ), implode( ' ', array_slice( explode( ' ', trim( $out['stdout'] ) ), 0, 2 ) ) );
        $finger = expEncryptionProcess::run( array( $keygen, '-l', '-f', $this->file( 'id.pub', $key->publicKey . "\n" ) ) );
        $this->assertStringContainsString( $key->fingerprint, $finger['stdout'] );
    }

    /** SH-02 */
    public function testEnvelope()
    {
        $key = $this->driver->generateKey( array() );
        $other = $this->driver->generateKey( array() );
        $service = new expEncryption( new expEncryptionDriverRegistry( array( 'ssh' => $this->driver ) ), expEncryptionKeyStore::memory( array( $key, $other ) ) );
        $stored = $service->encrypt( 'SSH Wert äöü', array( 'key' => $key, 'context' => 'cca:5' ) );
        $this->assertStringStartsWith( '$expenc$1$ssh$age-ssh-ed25519$' . $key->id . '$cca:5$$', $stored );
        $fresh = function () use ( $service ) { return new expEncryption( $service->registry(), $service->keyStore() ); };
        $this->assertSame( 'SSH Wert äöü', $fresh()->decrypt( $stored, array( 'context' => 'cca:5' ) ) );
        $this->assertNull( $fresh()->decrypt( $stored, array( 'context' => 'cca:6' ) ) );
        $this->assertNull( $fresh()->decrypt( $stored, array( 'key' => $other ) ) );
        $envelope = expEncryptionEnvelope::parse( $stored );
        $envelope->payload[strlen( $envelope->payload ) - 3] = chr( ord( $envelope->payload[strlen( $envelope->payload ) - 3] ) ^ 1 );
        $this->assertNull( $fresh()->decrypt( $envelope->toString() ) );
    }

    /** SH-03 */
    public function testInteropWithAge()
    {
        $age = $this->tool( 'age' );
        $key = $this->driver->generateKey( array() );
        $identity = $this->file( 'identity', $key->secret() );
        $big = str_repeat( 'age interop ', 7000 ) . 'end';
        foreach ( array( 'short', '', $big ) as $text )
        {
            $file = $this->driver->encrypt( $text, $key, 'age-ssh-ed25519', '' );
            $this->assertStringStartsWith( "age-encryption.org/v1\n-> ssh-ed25519 ", $file );
            $out = expEncryptionProcess::run( array( $age, '-d', '-i', $identity ), $file );
            $this->assertSame( 0, $out['code'], $out['stderr'] );
            $this->assertSame( $text, $out['stdout'] );
        }
        $made = expEncryptionProcess::run( array( $age, '-r', trim( $key->publicKey ) ), $big );
        $this->assertSame( 0, $made['code'], $made['stderr'] );
        $this->assertSame( $big, $this->driver->decrypt( $made['stdout'], $key, 'age-ssh-ed25519', '' ) );
    }

    /** SH-04 */
    public function testRsaRecipient()
    {
        $age = $this->tool( 'age' );
        $keygen = $this->tool( 'ssh-keygen' );
        $this->tool( 'openssl' );
        $private = $this->dir . '/rsa';
        $made = expEncryptionProcess::run( array( $keygen, '-q', '-t', 'rsa', '-b', '3072', '-N', '', '-C', 'user', '-f', $private ) );
        $this->assertSame( 0, $made['code'], $made['stderr'] );
        $user = $this->driver->importPublicKey( (string)file_get_contents( $private . '.pub' ), 'user:14' );
        $this->assertSame( 'age-ssh-rsa', $user->algorithm );
        $file = $this->driver->encrypt( 'to an RSA key', $user, 'age-ssh-rsa', '' );
        $this->assertStringContainsString( "\n-> ssh-rsa ", $file );
        $out = expEncryptionProcess::run( array( $age, '-d', '-i', $private ), $file );
        $this->assertSame( 0, $out['code'], $out['stderr'] );
        $this->assertSame( 'to an RSA key', $out['stdout'] );
    }

    /** SH-05 */
    public function testSignatures()
    {
        $keygen = $this->tool( 'ssh-keygen' );
        $key = $this->driver->generateKey( array() );
        $signature = $this->driver->sign( 'signed text', $key, 'sshsig-ed25519' );
        $this->assertStringStartsWith( '-----BEGIN SSH SIGNATURE-----', $signature );
        $this->assertTrue( $this->driver->verify( 'signed text', $signature, $key, 'sshsig-ed25519' ) );
        $this->assertFalse( $this->driver->verify( 'signed texT', $signature, $key, 'sshsig-ed25519' ) );
        $signers = $this->file( 'allowed', 'site@example ' . $key->publicKey . "\n" );
        $sigFile = $this->file( 'sig', $signature );
        $out = expEncryptionProcess::run( array( $keygen, '-Y', 'verify', '-f', $signers, '-I', 'site@example', '-n', 'exponential', '-s', $sigFile ), 'signed text' );
        $this->assertSame( 0, $out['code'], $out['stderr'] . $out['stdout'] );
        $identity = $this->file( 'id', $key->secret() );
        $theirs = expEncryptionProcess::run( array( $keygen, '-Y', 'sign', '-f', $identity, '-n', 'exponential' ), 'made by ssh-keygen' );
        $this->assertSame( 0, $theirs['code'], $theirs['stderr'] );
        $this->assertTrue( $this->driver->verify( 'made by ssh-keygen', $theirs['stdout'], $key, 'sshsig-ed25519' ) );
    }

    /** SH-06 */
    public function testImport()
    {
        $key = $this->driver->generateKey( array() );
        $public = $this->driver->importPublicKey( $key->publicKey, 'user:3' );
        $this->assertSame( array( 'public', 'user:3', $key->fingerprint, $key->id ), array( $public->kind, $public->owner, $public->fingerprint, $public->id ) );
        $this->expectException( RuntimeException::class );
        $this->driver->importPublicKey( 'ssh-dss AAAAB3NzaC1kc3MAAACB x' );
    }
}

?>
