<?php
/**
 * Mail headers (subject and sender name) are encoded from the charset of the mail content and decode back to the
 * text that was set:
 *   - UTF-8 site, subject "Grüße": the encoded word is =?UTF-8?B?R3LDvMOfZQ==?=
 *   - content and site gbk: a Chinese subject decodes without a replacement character
 *   - content windows-1250 on a windows-1250 site, a charset mbstring does not know: subject and sender name with
 *     č and ř, a plain ASCII subject, empty values and a long subject folded into several encoded words
 *   - content utf-8 on a windows-1250 site: č and ř survive as UTF-8 encoded words
 *
 * The mail goes through eZFileTransport into a temporary FileTransportDirectory under var/tmp, no mail leaves the
 * machine. The headers are unfolded and decoded with iconv_mime_decode(), a decoder independent of the mail code.
 * The internal charset, mbstring's internal encoding, the eZTextCodec globals and the mail settings are restored in
 * tearDown().
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezutils
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezutils')]
class eZMailHeaderCharsetTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $written = array();
    private $savedMailSettings = array();
    private $savedEncoding;
    private $savedInternalCharset;
    private $savedGlobals;

    protected function setUp(): void
    {
        if ( !function_exists( 'iconv_mime_decode' ) )
            $this->markTestSkipped( 'ext-iconv is not available' );

        $this->written = array();
        $this->dir = eZSys::rootDir() . '/var/tmp/ezmailheadercharset_' . uniqid( '', true );
        mkdir( $this->dir, 0700, true );
        if ( class_exists( 'expMailGate' ) )
            expMailGate::setLogFileForTest( $this->dir . '/mailgate.jsonl' );

        $ini = eZINI::instance();
        foreach ( array( 'FileTransportDirectory', 'OutputCharset' ) as $name )
            $this->savedMailSettings[$name] = $ini->hasVariable( 'MailSettings', $name ) ? $ini->variable( 'MailSettings', $name ) : null;
        $ini->setVariable( 'MailSettings', 'FileTransportDirectory', $this->dir . '/mail' );

        $this->savedEncoding = mb_internal_encoding();
        $this->savedInternalCharset = eZTextCodec::internalCharset();
        $this->savedGlobals = array();
        foreach ( $GLOBALS as $key => $value )
        {
            if ( strpos( $key, 'eZTextCodec' ) === 0 )
                $this->savedGlobals[$key] = $value;
        }
    }

    protected function tearDown(): void
    {
        if ( $this->dir === null )
            return;

        eZTextCodec::updateSettings( array( 'internal-charset' => $this->savedInternalCharset, 'http-charset' => '', 'mbstring-extension' => true ) );
        mb_internal_encoding( $this->savedEncoding );
        foreach ( array_keys( $GLOBALS ) as $key )
        {
            if ( strpos( $key, 'eZTextCodec' ) === 0 && !array_key_exists( $key, $this->savedGlobals ) )
                unset( $GLOBALS[$key] );
        }
        foreach ( $this->savedGlobals as $key => $value )
            $GLOBALS[$key] = $value;

        $ini = eZINI::instance();
        foreach ( $this->savedMailSettings as $name => $value )
        {
            if ( $value === null )
                $ini->removeSetting( 'MailSettings', $name );
            else
                $ini->setVariable( 'MailSettings', $name, $value );
        }
        if ( class_exists( 'expMailGate' ) )
            expMailGate::setLogFileForTest( null );
        $this->removeDir( $this->dir );
    }

    private function useSiteCharset( $charset )
    {
        eZTextCodec::updateSettings( array( 'internal-charset' => $charset, 'http-charset' => '', 'mbstring-extension' => true ) );
    }

    /**
     * Text given as UTF-8 in this file, in the internal charset of the site.
     */
    private function internal( $utf8 )
    {
        $internal = eZTextCodec::internalCharset();
        if ( $internal === 'utf-8' )
            return $utf8;
        // gbk has no code page of its own, mbstring converts it
        if ( $internal === 'gbk' )
            return mb_convert_encoding( $utf8, 'GBK', 'UTF-8' );
        return eZTextCodec::instance( 'utf-8', $internal )->convertString( $utf8 );
    }

    private function mail( $contentCharset, $subjectUtf8, $nameUtf8 )
    {
        $mail = new eZMail();
        $mail->setContentType( 'text/plain', $contentCharset );
        $mail->setSender( 'sender@example.com', $this->internal( $nameUtf8 ) );
        $mail->setReceiver( 'receiver@example.com' );
        $mail->setSubject( $this->internal( $subjectUtf8 ) );
        $mail->setBody( 'Body' );
        return $mail;
    }

    /**
     * The header named $name of the file the transport wrote, unfolded and decoded to UTF-8.
     */
    private function writtenHeader( eZMail $mail, $name )
    {
        $hash = spl_object_id( $mail );
        if ( !isset( $this->written[$hash] ) )
        {
            $this->assertTrue( (bool)( new eZFileTransport() )->sendMail( $mail ) );
            $files = glob( $this->dir . '/mail/*.mail' );
            $this->assertCount( 1, $files );
            $this->written[$hash] = file_get_contents( $files[0] );
            unlink( $files[0] );
        }
        $text = $this->written[$hash];
        $headers = substr( $text, 0, strpos( $text, "\r\n\r\n" ) === false ? strlen( $text ) : strpos( $text, "\r\n\r\n" ) );
        $unfolded = preg_replace( "/\r\n[ \t]+/", ' ', $headers );
        foreach ( explode( "\r\n", $unfolded ) as $line )
        {
            if ( stripos( $line, $name . ':' ) === 0 )
                return $this->decode( trim( substr( $line, strlen( $name ) + 1 ) ) );
        }
        $this->fail( "Header $name not found in: $headers" );
    }

    private function decode( $value )
    {
        $decoded = iconv_mime_decode( preg_replace( "/\r?\n[ \t]+/", ' ', $value ), 0, 'UTF-8' );
        $this->assertIsString( $decoded );
        return $decoded;
    }

    public function testUtf8SiteEncodesSubjectAsUtf8Words()
    {
        $this->useSiteCharset( 'utf-8' );
        $mail = $this->mail( 'utf-8', 'Grüße', 'Grüße' );

        $this->assertSame( '=?UTF-8?B?R3LDvMOfZQ==?=', $mail->subject() );
        $this->assertSame( 'Grüße', $this->decode( $mail->subject() ) );
        $this->assertSame( 'Grüße', $this->writtenHeader( $mail, 'Subject' ) );
        $this->assertStringContainsString( 'Grüße', $this->writtenHeader( $mail, 'From' ) );
    }

    public function testGbkContentOnGbkSiteDecodesWithoutReplacement()
    {
        $this->useSiteCharset( 'gbk' );
        $mail = $this->mail( 'gbk', '你好，世界', '张三' );

        $subject = $this->decode( $mail->subject() );
        $this->assertSame( '你好，世界', $subject );
        $this->assertStringNotContainsString( '?', $subject );
        $this->assertSame( '你好，世界', $this->writtenHeader( $mail, 'Subject' ) );
        $this->assertStringContainsString( '张三', $this->writtenHeader( $mail, 'From' ) );
    }

    public function testWindows1250ContentOnWindows1250Site()
    {
        $this->useSiteCharset( 'windows-1250' );
        $mail = $this->mail( 'windows-1250', 'Příliš žluťoučký kůň č ř', 'Čeněk Řehoř' );

        $subject = $mail->subject();
        $this->assertStringContainsString( '=?windows-1250?B?', $subject );
        $this->assertSame( 'Příliš žluťoučký kůň č ř', $this->decode( $subject ) );
        $this->assertSame( 'Příliš žluťoučký kůň č ř', $this->writtenHeader( $mail, 'Subject' ) );
        $this->assertStringContainsString( 'Čeněk Řehoř', $this->writtenHeader( $mail, 'From' ) );
    }

    public function testWindows1250ContentWithPlainAsciiSubject()
    {
        $this->useSiteCharset( 'windows-1250' );
        $mail = $this->mail( 'windows-1250', 'Plain subject', 'Plain Sender' );

        $this->assertSame( 'Plain subject', $this->decode( $mail->subject() ) );
        $this->assertSame( 'Plain subject', $this->writtenHeader( $mail, 'Subject' ) );
        $this->assertStringContainsString( 'Plain Sender', $this->writtenHeader( $mail, 'From' ) );
    }

    public function testWindows1250ContentWithEmptyValues()
    {
        $this->useSiteCharset( 'windows-1250' );
        $mail = $this->mail( 'windows-1250', '', '' );

        $this->assertSame( '', $this->decode( (string)$mail->subject() ) );
        $this->assertSame( '', $this->writtenHeader( $mail, 'Subject' ) );
        $this->assertStringContainsString( 'sender@example.com', $this->writtenHeader( $mail, 'From' ) );
    }

    public function testWindows1250ContentWithLongSubjectInSeveralWords()
    {
        $this->useSiteCharset( 'windows-1250' );
        $long = str_repeat( 'Příliš žluťoučký kůň úpěl ďábelské ódy. ', 4 ) . 'č ř';
        $mail = $this->mail( 'windows-1250', $long, 'Čeněk Řehoř' );

        $subject = $mail->subject();
        $this->assertGreaterThan( 1, preg_match_all( '/=\?windows-1250\?B\?/i', $subject ) );
        $this->assertSame( $long, $this->decode( $subject ) );
        $this->assertSame( $long, $this->writtenHeader( $mail, 'Subject' ) );
    }

    public function testUtf8ContentOnWindows1250SiteKeepsTheCharacters()
    {
        $this->useSiteCharset( 'windows-1250' );
        $mail = $this->mail( 'utf-8', 'č ř', 'Čeněk Řehoř' );

        $subject = $mail->subject();
        $this->assertStringContainsString( '=?UTF-8?B?', $subject );
        $this->assertSame( 'č ř', $this->decode( $subject ) );
        $this->assertSame( 'č ř', $this->writtenHeader( $mail, 'Subject' ) );
        $this->assertStringNotContainsString( '?', $this->decode( $subject ) );
    }

    public function testWindows1250ContentOnUtf8Site()
    {
        $this->useSiteCharset( 'utf-8' );
        $mail = $this->mail( 'windows-1250', 'Příliš č ř', 'Čeněk Řehoř' );

        $subject = $mail->subject();
        $this->assertStringContainsString( '=?windows-1250?B?', $subject );
        $this->assertSame( 'Příliš č ř', $this->decode( $subject ) );
        $this->assertSame( 'Příliš č ř', $this->writtenHeader( $mail, 'Subject' ) );
    }

    public function testMbstringInternalEncodingIsRestoredAfterTheFallback()
    {
        $this->useSiteCharset( 'windows-1250' );
        $mail = $this->mail( 'utf-8', 'č ř', 'Čeněk Řehoř' );
        $previous = mb_internal_encoding();
        mb_internal_encoding( 'ISO-8859-1' );
        try
        {
            $mail->subject();
            $this->assertSame( 'ISO-8859-1', mb_internal_encoding() );
        }
        finally
        {
            mb_internal_encoding( $previous );
        }
    }

    private function removeDir( $dir )
    {
        if ( !is_dir( $dir ) )
            return;
        foreach ( scandir( $dir ) as $entry )
        {
            if ( $entry === '.' || $entry === '..' )
                continue;
            $path = $dir . '/' . $entry;
            if ( is_dir( $path ) )
                $this->removeDir( $path );
            else
                unlink( $path );
        }
        rmdir( $dir );
    }
}
