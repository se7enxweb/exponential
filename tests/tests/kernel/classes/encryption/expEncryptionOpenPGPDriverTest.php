<?php
/**
 * The OpenPGP driver of expEncryption against the real GnuPG (skipped without gpg 2.1+), in a home directory of its
 * own below var/tmp/ of this checkout, removed afterwards (its gpg-agent stopped). No database.
 *
 *  PG-01 - A key made: Ed25519 primary with a Curve25519 subkey, id openpgp-<last 16 of the fingerprint>, the public
 *          part armored, the secret part JSON of the passphrase, the armored secret key and gpg-agent's two key files
 *          (all protected)
 *  PG-02 - An envelope through expEncryption: a round trip; another context, a changed header or a missing secret do
 *          not decrypt
 *  PG-03 - Interop: a payload without a header is a plain OpenPGP message that gpg itself decrypts; a message gpg made
 *          for the key decrypts through the driver
 *  PG-04 - Signatures: the driver's signature verifies with the driver and with gpg; a changed text does not
 *  PG-05 - A node without the key in its keyring (a second home directory) takes it from the secret part (the
 *          agent's key files, no OpenPGP import) and decrypts; a user's public key imported from its armored text
 *          encrypts to that user
 *  PG-06 - Nothing is written to disk but the keyring: the home directory holds no plain text after the operations
 *  PG-07 - An empty text, a short and a long one without a header come back whole
 *  PG-08 - An output of gpg that is shorter than gpg says, or empty without gpg saying so, is not a decrypted text; an
 *          armored block without its last line is not whole
 *  PG-10 - A wrong passphrase: the reason is gpg's own message, the same as without the status lines of gpg, and nothing
 *          of these lines is in it
 *  PG-09 - Windows: the listing of a key is never empty, although gpg writes it after its exit status now and then
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionOpenPGPDriverTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private static $base;

    /** @var expEncryptionOpenPGPDriver */
    private static $driver;

    /** @var expEncryptionKey */
    private static $key;

    /** @var expEncryptionOpenPGPDriver[] */
    private static $drivers = array();

    public static function setUpBeforeClass(): void
    {
        self::$base = dirname( __DIR__, 5 ) . '/var/tmp/pgp-' . getmypid();
        self::$driver = self::driver( 'a' );
        if ( !self::$driver->availability()['available'] || ( DIRECTORY_SEPARATOR === '\\' && getenv( 'EXP_TEST_ENCRYPTION_TOOLS' ) !== '1' ) )
            return;
        self::$key = self::$driver->generateKey( array( 'label' => 'Test key', 'uid' => 'Exponential test <test@example.com>' ) );
    }

    private static function driver( $name )
    {
        $driver = new expEncryptionOpenPGPDriver( self::$base . '/' . $name );
        // No passphrase cache in the agent of a test node: every use of a secret key unlocks it with the stored
        // passphrase, as a node that has never seen the key does. A key whose parts are protected differently fails
        // on the first node too, not only now and then on the second.
        @file_put_contents( $driver->home() . '/gpg-agent.conf', "default-cache-ttl 0\nmax-cache-ttl 0\n" );
        self::$drivers[] = $driver;
        return $driver;
    }

    public static function tearDownAfterClass(): void
    {
        foreach ( self::$drivers as $driver )
            $driver->stopAgent();
        self::removeTree( self::$base );
    }

    private static function removeTree( $dir )
    {
        if ( !is_dir( $dir ) )
            return;
        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $file )
            $file->isDir() && !$file->isLink() ? @rmdir( $file->getPathname() ) : @unlink( $file->getPathname() );
        @rmdir( $dir );
    }

    protected function setUp(): void
    {
        if ( DIRECTORY_SEPARATOR === '\\' && getenv( 'EXP_TEST_ENCRYPTION_TOOLS' ) !== '1' )
            $this->markTestSkipped( 'The interop with gpg is checked on Linux (EXP_TEST_ENCRYPTION_TOOLS=1 runs it on Windows with Gpg4win)' );
        if ( !self::$driver->availability()['available'] )
            $this->markTestSkipped( 'GnuPG 2.1 or later is not installed: ' . self::$driver->availability()['reason'] );
        expEncryption::$settingsForTest = array();
        expEncryptionAudit::$recordsForTest = array();
    }

    protected function tearDown(): void
    {
        expEncryption::$settingsForTest = null;
        expEncryptionAudit::$recordsForTest = null;
    }

    private function gpgCli( $home, array $args, $stdin = '' )
    {
        return expEncryptionProcess::run( array_merge( array( expEncryptionProcess::onPath( 'gpg', true ), '--batch', '--no-tty', '--homedir', $home ), $args ), $stdin );
    }

    /** PG-01 */
    public function testKey()
    {
        $key = self::$key;
        $this->assertMatchesRegularExpression( '/^openpgp-[0-9a-f]{16}$/', $key->id );
        $this->assertSame( strtolower( substr( $key->fingerprint, -16 ) ), substr( $key->id, 8 ) );
        $this->assertStringStartsWith( '-----BEGIN PGP PUBLIC KEY BLOCK-----', $key->publicKey );
        $secret = json_decode( $key->secret(), true );
        $this->assertSame( array( 'passphrase', 'secret_key', 'agent_keys' ), array_keys( $secret ) );
        $this->assertStringStartsWith( '-----BEGIN PGP PRIVATE KEY BLOCK-----', $secret['secret_key'] );
        $this->assertCount( 2, $secret['agent_keys'], 'the primary key and the subkey' );
        foreach ( $secret['agent_keys'] as $grip => $file )
        {
            $this->assertMatchesRegularExpression( '/^[0-9A-F]{40}$/', $grip );
            $this->assertStringContainsString( '(protected-private-key', (string)base64_decode( $file, true ), 'never a key file in the clear' );
        }
        $listed = $this->gpgCli( self::$driver->home(), array( '--with-colons', '--list-keys', $key->fingerprint ) );
        $this->assertSame( 0, $listed['code'], $listed['stderr'] );
        $this->assertMatchesRegularExpression( '/^pub:[^:]*:255:22:/m', $listed['stdout'], 'Ed25519 primary: ' . $listed['stderr'] );
        $this->assertMatchesRegularExpression( '/^sub:[^:]*:255:18:.*:e:/m', $listed['stdout'], 'Curve25519 encryption subkey' );
    }

    /** PG-02 */
    public function testEnvelopeRoundTrip()
    {
        $service = new expEncryption( new expEncryptionDriverRegistry( array( 'openpgp' => self::$driver ) ), expEncryptionKeyStore::memory( array( self::$key ) ) );
        $stored = $service->encrypt( 'OpenPGP Wert äöü', array( 'key' => self::$key, 'context' => 'cca:9' ) );
        $this->assertStringStartsWith( '$expenc$1$openpgp$openpgp$' . self::$key->id . '$cca:9$$', $stored );
        $fresh = new expEncryption( $service->registry(), $service->keyStore() );
        $this->assertSame( 'OpenPGP Wert äöü', $fresh->decrypt( $stored, array( 'context' => 'cca:9' ) ), self::$driver->lastError() );
        $fresh = new expEncryption( $service->registry(), $service->keyStore() );
        $this->assertNull( $fresh->decrypt( $stored, array( 'context' => 'cca:10' ) ) );
        $this->assertNull( $fresh->decrypt( str_replace( '$cca:9$', '$cca:10$', $stored ) ) );
        $public = new expEncryptionKey( array( 'id' => self::$key->id, 'driver' => 'openpgp', 'kind' => 'public', 'fingerprint' => self::$key->fingerprint,
                                               'public_key' => self::$key->publicKey ) );
        $this->assertNull( ( new expEncryption( $service->registry(), expEncryptionKeyStore::memory( array( $public ) ) ) )->decrypt( $stored ),
                           'the public part does not decrypt' );
    }

    /** PG-03 */
    public function testInteropWithGpg()
    {
        $message = self::$driver->encrypt( "for any OpenPGP program\n", self::$key, 'openpgp', '' );
        $secret = json_decode( self::$key->secret(), true );
        $out = $this->gpgCli( self::$driver->home(), array( '--pinentry-mode', 'loopback', '--passphrase=' . $secret['passphrase'], '--decrypt' ), $message );
        $this->assertSame( 0, $out['code'], $out['stderr'] );
        $this->assertSame( "for any OpenPGP program\n", $out['stdout'] );
        $made = $this->gpgCli( self::$driver->home(), array( '--trust-model', 'always', '--recipient', self::$key->fingerprint, '--encrypt' ), 'made by gpg' );
        $this->assertSame( 0, $made['code'], $made['stderr'] );
        $this->assertSame( 'made by gpg', self::$driver->decrypt( $made['stdout'], self::$key, 'openpgp', '' ), self::$driver->lastError() );
    }

    /** PG-04 */
    public function testSignatures()
    {
        $signature = self::$driver->sign( 'signed text', self::$key, 'openpgp' );
        $this->assertTrue( self::$driver->verify( 'signed text', $signature, self::$key, 'openpgp' ) );
        $this->assertFalse( self::$driver->verify( 'signed texT', $signature, self::$key, 'openpgp' ) );
        $service = new expEncryption( new expEncryptionDriverRegistry( array( 'openpgp' => self::$driver ) ), expEncryptionKeyStore::memory( array( self::$key ) ) );
        $text = $service->sign( 'document', array( 'key' => self::$key ) );
        $this->assertStringStartsWith( '$expsig$1$openpgp$openpgp$' . self::$key->id . '$', $text );
        $this->assertTrue( $service->verify( 'document', $text ) );
    }

    /** PG-05 */
    public function testAnotherNodeAndAUsersKey()
    {
        $node = self::driver( 'b' );
        $copy = new expEncryptionKey( array( 'id' => self::$key->id, 'driver' => 'openpgp', 'kind' => 'box', 'algorithm' => 'openpgp',
                                             'fingerprint' => self::$key->fingerprint, 'public_key' => self::$key->publicKey ) );
        $copy->setSecret( self::$key->secret() );
        $payload = self::$driver->encrypt( 'cluster', self::$key, 'openpgp', 'h' );
        $this->assertSame( 'cluster', $node->decrypt( $payload, $copy, 'openpgp', 'h' ), 'taken from the secret part: ' . $node->lastError() );
        $this->assertSame( 'cluster', $node->decrypt( $payload, $copy, 'openpgp', 'h' ), 'again, with the key in its keyring: ' . $node->lastError() );
        $expected = array_keys( json_decode( self::$key->secret(), true )['agent_keys'] );
        $written = array_map( function ( $file ) { return basename( $file, '.key' ); }, glob( $node->home() . '/private-keys-v1.d/*.key' ) );
        sort( $expected );
        sort( $written );
        $this->assertSame( $expected, $written, 'the agent\'s files of the secret part, nothing converted' );

        $user = self::driver( 'user' );
        $userKey = $user->generateKey( array( 'uid' => 'A user <user@example.com>', 'owner' => 'user:14' ) );
        $imported = self::$driver->importPublicKey( $userKey->publicKey, 'user:14' );
        $this->assertSame( 'public', $imported->kind );
        $this->assertSame( $userKey->fingerprint, $imported->fingerprint );
        $this->assertNull( $imported->secret() );
        $sealed = self::$driver->encrypt( 'only the user reads this', $imported, 'openpgp', '' );
        $this->assertSame( 'only the user reads this', $user->decrypt( $sealed, $userKey, 'openpgp', '' ), $user->lastError() );
        $this->assertNull( self::$driver->decrypt( $sealed, self::$key, 'openpgp', '' ), 'the site cannot' );
        $this->expectException( RuntimeException::class );
        self::$driver->importPublicKey( 'not a key' );
    }

    /** PG-06 */
    public function testTextsWithoutAHeader()
    {
        foreach ( array( '', 'x', str_repeat( "line\r\n", 20 ), str_repeat( '0123456789', 7000 ) ) as $plain )
        {
            $payload = self::$driver->encrypt( $plain, self::$key, expEncryptionOpenPGPDriver::ALGORITHM, '' );
            $this->assertSame( $plain, self::$driver->decrypt( $payload, self::$key, expEncryptionOpenPGPDriver::ALGORITHM, '' ),
                               strlen( $plain ) . ' bytes: ' . self::$driver->lastError() );
        }
    }

    public function testAnIncompleteOutputIsNotAResult()
    {
        $check = new class( self::$base . '/a' ) extends expEncryptionOpenPGPDriver
        {
            public static function plain( $stdout, $status )
            {
                return self::isWholePlainText( array( 'code' => 0, 'stdout' => $stdout, 'stderr' => $status ) );
            }

            public static function armor( $text )
            {
                return self::isWholeArmor( $text, 'MESSAGE' );
            }
        };
        $binary = "[GNUPG:] PLAINTEXT 62 1798545763 \n";
        $this->assertTrue( $check::plain( '', $binary . "[GNUPG:] PLAINTEXT_LENGTH 0\n" ) );
        $this->assertTrue( $check::plain( 'abc', $binary . "[GNUPG:] PLAINTEXT_LENGTH 3\n" ) );
        $this->assertFalse( $check::plain( '', $binary . "[GNUPG:] PLAINTEXT_LENGTH 3\n" ) );
        $this->assertFalse( $check::plain( 'ab', $binary . "[GNUPG:] PLAINTEXT_LENGTH 3\n" ) );
        $this->assertTrue( $check::plain( 'abc', $binary ), 'a message in parts has no length' );
        $this->assertFalse( $check::plain( '', $binary ) );
        $text = "[GNUPG:] PLAINTEXT 74 1798545763 \n[GNUPG:] PLAINTEXT_LENGTH 4\n";
        $this->assertTrue( $check::plain( "ab\n", $text ), 'text mode: other line ends than counted' );
        $this->assertFalse( $check::plain( '', $text ) );
        $this->assertTrue( $check::armor( "-----BEGIN PGP MESSAGE-----\n\nabc\n-----END PGP MESSAGE-----\n" ) );
        $this->assertFalse( $check::armor( "-----BEGIN PGP MESSAGE-----\n\nabc\n" ) );
        $this->assertFalse( $check::armor( '' ) );
    }

    public function testAWrongPassphraseGivesOnlyTheMessageOfGpg()
    {
        $driver = new class( self::$base . '/a' ) extends expEncryptionOpenPGPDriver
        {
            /** @var bool */
            public $status = true;

            /** @var string */
            public $stderr = '';

            protected function gpgWithPassphrase( array $arguments, $stdin, $passphrase )
            {
                if ( !$this->status )
                    $arguments = array_values( array_diff( $arguments, array( '--status-fd', '2' ) ) );
                $result = parent::gpgWithPassphrase( $arguments, $stdin, $passphrase );
                $this->stderr = $result['stderr'];
                return $result;
            }
        };
        $payload = self::$driver->encrypt( 'a text', self::$key, expEncryptionOpenPGPDriver::ALGORITHM, '' );
        $key = clone self::$key;
        $key->setSecret( json_encode( array( 'passphrase' => 'not the passphrase' ) + json_decode( self::$key->secret(), true ) ) );
        $reasons = array();
        foreach ( array( false, true ) as $status )
        {
            $driver->status = $status;
            $this->assertNull( $driver->decrypt( $payload, $key, expEncryptionOpenPGPDriver::ALGORITHM, '' ) );
            $this->assertSame( $status, strpos( $driver->stderr, '[GNUPG:]' ) !== false );
            $reasons[] = $driver->lastError();
        }
        $this->assertSame( $reasons[0], $reasons[1] );
        $this->assertStringContainsString( 'gpg: ', $reasons[1] );
        $this->assertStringNotContainsString( '[GNUPG:]', $reasons[1] );
        preg_match_all( '/^\[GNUPG:\] (.*)$/m', $driver->stderr, $m );
        foreach ( $m[1] as $line )
            $this->assertStringNotContainsString( trim( $line ), $reasons[1] );
    }

    public function testAListingIsNeverEmpty()
    {
        if ( DIRECTORY_SEPARATOR !== '\\' )
            $this->markTestSkipped( 'Elsewhere the end of a pipe is seen' );
        $command = array( expEncryptionProcess::onPath( 'gpg', true ), '--batch', '--no-tty', '--homedir', self::$driver->home(),
                          '--with-colons', '--list-keys', self::$key->fingerprint );
        for ( $i = 0; $i < 40; $i++ )
        {
            $listed = expEncryptionProcess::run( $command );
            $this->assertSame( 0, $listed['code'], $listed['stderr'] );
            $this->assertStringContainsString( self::$key->fingerprint, $listed['stdout'], "listing $i" );
        }
    }

    public function testNoPlainTextOnDisk()
    {
        $marker = 'PLAINTEXT-MARKER-' . bin2hex( random_bytes( 6 ) );
        $payload = self::$driver->encrypt( $marker, self::$key, 'openpgp', 'h' );
        $this->assertSame( $marker, self::$driver->decrypt( $payload, self::$key, 'openpgp', 'h' ), self::$driver->lastError() );
        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( self::$base, FilesystemIterator::SKIP_DOTS ) ) as $file )
        {
            if ( $file->isFile() && $file->getSize() < 10000000 )
                $this->assertStringNotContainsString( $marker, (string)@file_get_contents( $file->getPathname() ), $file->getPathname() );
        }
    }
}

?>
