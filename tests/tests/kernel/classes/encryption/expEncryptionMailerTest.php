<?php
/**
 * Encrypted mail (expEncryptionMailer): PGP/MIME and S/MIME messages read back by the real gpg and openssl (each
 * check skipped without its tool), the eZMail headers of both, and the keys of receivers. Key files the tools need are
 * below var/tmp/ of this checkout and removed afterwards; no mail is sent, no database is opened.
 *
 *  EM-01 - PGP/MIME: multipart/encrypted; protocol="application/pgp-encrypted", the version part and the OpenPGP
 *          message, which gpg decrypts to the MIME entity of the text (base64 UTF-8)
 *  EM-02 - S/MIME: application/pkcs7-mime; smime-type="enveloped-data", base64, which openssl cms -decrypt reads back
 *  EM-03 - keysFor(): a receiver's key from [MailSettings] RecipientKeys of the format's driver, null for a receiver
 *          without; protectIfPossible() leaves the mail alone when one receiver has no key
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionMailerTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private static $dir;

    /** @var expEncryptionOpenPGPDriver */
    private static $pgp;

    public static function setUpBeforeClass(): void
    {
        self::$dir = dirname( __DIR__, 5 ) . '/var/tmp/mail-' . getmypid();
        self::$pgp = new expEncryptionOpenPGPDriver( self::$dir . '/gnupg' );
    }

    public static function tearDownAfterClass(): void
    {
        self::$pgp->stopAgent();
        if ( is_dir( self::$dir ) )
        {
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( self::$dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $file )
                $file->isDir() ? @rmdir( $file->getPathname() ) : @unlink( $file->getPathname() );
            @rmdir( self::$dir );
        }
    }

    /** @var callable|null */
    private $exceptionHandler = null;

    private static function exceptionHandler()
    {
        $handler = set_exception_handler( null );
        restore_exception_handler();
        return $handler;
    }

    protected function setUp(): void
    {
        if ( DIRECTORY_SEPARATOR === '\\' && getenv( 'EXP_TEST_ENCRYPTION_TOOLS' ) !== '1' && $this->name() !== 'testKeysFor' )
            $this->markTestSkipped( 'The mail checks with gpg and openssl run on Linux (EXP_TEST_ENCRYPTION_TOOLS=1 runs them on Windows)' );
        $this->exceptionHandler = self::exceptionHandler();
        expEncryption::$settingsForTest = array();
        expEncryptionAudit::$recordsForTest = array();
    }

    protected function tearDown(): void
    {
        // the audit asks for the current user, whose first lookup may install the kernel's exception handler
        for ( $i = 0; $i < 5 && self::exceptionHandler() !== $this->exceptionHandler; $i++ )
            restore_exception_handler();
        expEncryption::setInstance( null );
        expEncryption::$settingsForTest = null;
        expEncryptionAudit::$recordsForTest = null;
    }

    private function service( array $keys )
    {
        expEncryption::setInstance( new expEncryption( new expEncryptionDriverRegistry( array( 'openpgp' => self::$pgp, 'x509' => new expEncryptionX509Driver() ) ),
                                                       expEncryptionKeyStore::memory( $keys ) ) );
    }

    /** EM-01 */
    public function testPgpMime()
    {
        if ( !self::$pgp->availability()['available'] )
            $this->markTestSkipped( 'GnuPG is not installed' );
        $key = self::$pgp->generateKey( array( 'uid' => 'Receiver <receiver@example.com>' ) );
        $this->service( array( $key ) );
        $mail = new eZMail();
        $mail->setReceiver( 'receiver@example.com' );
        $mail->setSubject( 'Form' );
        expEncryptionMailer::protect( $mail, "Name: Jörg\nPhone: 0151 2345\n", 'text/plain', 'pgpmime', array( $key ) );
        $headers = implode( "\n", array_map( function ( $h ) { return $h['name'] . ': ' . ( is_array( $h['content'] ) ? implode( '; ', $h['content'] ) : $h['content'] ); },
                                             $mail->headers() ) );
        $this->assertMatchesRegularExpression( '/Content-Type: multipart\/encrypted;.*boundary="exp-pgp-[0-9a-f]{24}".*protocol="application\/pgp-encrypted"/', $headers );
        // the line ends of the platform (eZMail::lineSeparator()): "\r\n" on Windows
        $body = str_replace( "\r\n", "\n", $mail->body() );
        $this->assertStringContainsString( "Content-Type: application/pgp-encrypted\n", $body );
        $this->assertStringContainsString( "Version: 1\n", $body );
        $this->assertStringNotContainsString( '0151 2345', $body );
        $this->assertSame( 1, preg_match( '/-----BEGIN PGP MESSAGE-----.*?-----END PGP MESSAGE-----/s', $body, $m ) );
        $secret = json_decode( $key->secret(), true );
        $out = expEncryptionProcess::run( array( expEncryptionProcess::onPath( 'gpg', true ), '--batch', '--homedir', self::$pgp->home(), '--pinentry-mode', 'loopback',
                                                 '--passphrase=' . $secret['passphrase'], '--decrypt' ), $m[0] );
        $this->assertSame( 0, $out['code'], $out['stderr'] );
        $this->assertStringStartsWith( "Content-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n", $out['stdout'] );
        $this->assertSame( "Name: Jörg\r\nPhone: 0151 2345\r\n", base64_decode( preg_replace( '/\s+/', '', explode( "\r\n\r\n", $out['stdout'], 2 )[1] ) ) );
        $this->assertSame( 'mail.encrypt', end( expEncryptionAudit::$recordsForTest )['operation'] );
        // what the SMTP transport sends
        $smtp = $mail->Mail->generate();
        $this->assertMatchesRegularExpression( '/Content-Type: multipart\/encrypted; boundary="exp-pgp-[0-9a-f]{24}";\s+protocol="application\/pgp-encrypted"/', $smtp, 'a folded header line' );
        $this->assertStringContainsString( '-----BEGIN PGP MESSAGE-----', $smtp );
    }

    /** EM-02 */
    public function testSmime()
    {
        $openssl = expEncryptionProcess::onPath( 'openssl' );
        if ( $openssl === '' )
            $this->markTestSkipped( 'openssl is not installed' );
        $x509 = new expEncryptionX509Driver();
        $key = $x509->generateKey( array( 'label' => 'receiver@example.com' ) );
        $this->service( array( $key ) );
        $mail = new eZMail();
        $mail->setReceiver( 'receiver@example.com' );
        expEncryptionMailer::protect( $mail, 'S/MIME Text äöü', 'text/plain', 'smime', array( $key ) );
        $headers = $mail->headers();
        $type = '';
        foreach ( $headers as $h )
            if ( $h['name'] === 'Content-Type' )
                $type = implode( '; ', (array)$h['content'] );
        $this->assertSame( 'application/pkcs7-mime; smime-type="enveloped-data"; name="smime.p7m"', $type );
        $body = $mail->body();
        $this->assertMatchesRegularExpression( '/^[A-Za-z0-9+\/=\s]+$/', $body );
        $smtp = $mail->Mail->generate();
        $this->assertMatchesRegularExpression( '/Content-Type: application\/pkcs7-mime; smime-type="enveloped-data";\s+name="smime.p7m"/', $smtp );
        $this->assertStringContainsString( 'Content-Transfer-Encoding: base64', $smtp );
        @mkdir( self::$dir, 0700, true );
        file_put_contents( self::$dir . '/key.pem', $key->secret() );
        file_put_contents( self::$dir . '/cert.pem', $key->publicKey );
        $smime = "MIME-Version: 1.0\nContent-Type: application/pkcs7-mime; smime-type=enveloped-data; name=\"smime.p7m\"\n"
               . "Content-Transfer-Encoding: base64\nContent-Disposition: attachment; filename=\"smime.p7m\"\n\n" . $body;
        $out = expEncryptionProcess::run( array( $openssl, 'cms', '-decrypt', '-inkey', self::$dir . '/key.pem', '-recip', self::$dir . '/cert.pem' ), $smime );
        $this->assertSame( 0, $out['code'], $out['stderr'] );
        $this->assertStringStartsWith( 'Content-Type: text/plain; charset=utf-8', $out['stdout'] );
        // on Windows openssl writes text: "\r\n" comes out as "\r\r\n"
        $this->assertSame( 'S/MIME Text äöü', base64_decode( preg_replace( '/\s+/', '', preg_split( '/\r*\n\r*\n/', $out['stdout'], 2 )[1] ) ) );
    }

    /** EM-03 */
    public function testKeysFor()
    {
        $x509 = new expEncryptionX509Driver();
        $key = $x509->generateKey( array() );
        $this->service( array( $key ) );
        expEncryption::$settingsForTest = array( 'MailSettings' => array( 'RecipientKeys' => array( 'a@example.com' => $key->id ) ) );
        $keys = expEncryptionMailer::keysFor( array( 'A@Example.com', 'nobody@example.invalid' ), 'smime' );
        $this->assertSame( $key, $keys['a@example.com'] );
        $this->assertNull( $keys['nobody@example.invalid'] );
        $this->assertNull( expEncryptionMailer::keysFor( array( 'a@example.com' ), 'pgpmime' )['a@example.com'], 'not a key of that format' );
        expEncryption::$settingsForTest['MailSettings']['Format'] = 'smime';
        $mail = new eZMail();
        $mail->setReceiver( 'a@example.com' );
        $mail->addCc( 'nobody@example.invalid' );
        $mail->setBody( 'the notice' );
        $this->assertFalse( expEncryptionMailer::protectIfPossible( $mail, function () { return 'values'; } ) );
        $this->assertSame( 'the notice', $mail->body() );
    }
}

?>
