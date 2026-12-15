<?php
/**
 * A multipart body prepared as text (expMailTemplateBody, the mail gate restoring a body) in the message the SMTP
 * transport sends: ezcMailSmtpTransport::send() writes eZMail::$Mail->generate().
 *
 *  MP-01 - setContentType( 'multipart/alternative', ..., $boundary ) and the raw body: the message says
 *          "Content-Type: multipart/alternative; boundary="exp-alt-..."" (it said text/alternative without the
 *          boundary) and carries both parts and the closing boundary as given
 *  MP-02 - the body set first and the content type after it: the same message
 *  MP-03 - the headers of the sendmail and file transports (eZMail::headerText()) are as before
 *  MP-04 - text/plain and text/html mails stay single ezcMailText parts with their charset
 *  MP-05 - a multipart mail set back to text/plain is a single text part again
 *  MP-06 - multipart/* without a boundary keeps the old behaviour; a boundary with a line break or quote cannot end
 *          the header
 *
 * DB-less; nothing is sent. Fake addresses use the .invalid domain.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

class eZMailMultipartSmtpTest extends PHPUnit\Framework\TestCase
{
    const BOUNDARY = 'exp-alt-0123456789abcdef01234567';

    private static function rawBody( $boundary = self::BOUNDARY )
    {
        return "This is a message in MIME format: a plain-text part and an HTML part.\n\n"
             . "--$boundary\n"
             . "Content-Type: text/plain; charset=utf-8\n"
             . "Content-Transfer-Encoding: 8bit\n\n"
             . "The page changed.\n\n"
             . "--$boundary\n"
             . "Content-Type: text/html; charset=utf-8\n"
             . "Content-Transfer-Encoding: 8bit\n\n"
             . "<p>The page <b>changed</b>.</p>\n\n"
             . "--$boundary--\n";
    }

    private static function mail()
    {
        $mail = new eZMail();
        $mail->setSender( 'site@mail.example.invalid' );
        $mail->setReceiver( 'reader@example.invalid' );
        $mail->setSubject( 'Multipart test' );
        return $mail;
    }

    /** The message the SMTP transport sends, split into headers and body. */
    private static function smtpMessage( eZMail $mail )
    {
        $message = $mail->Mail->generate();
        $split = strpos( $message, "\r\n\r\n" );
        return array( substr( $message, 0, $split ), substr( $message, $split + 4 ) );
    }

    private function assertMultipartAlternative( eZMail $mail )
    {
        $this->assertInstanceOf( 'expMailMultipartBody', $mail->Mail->body );
        list( $headers, $body ) = self::smtpMessage( $mail );
        $this->assertStringContainsString( "\r\nContent-Type: multipart/alternative; boundary=\"" . self::BOUNDARY . "\"\r\n", "\r\n" . $headers . "\r\n" );
        $this->assertStringNotContainsString( 'text/alternative', $headers );
        $this->assertSame( 1, preg_match_all( '/^Content-Type:/mi', $headers ), 'one Content-Type header' );
        $this->assertMatchesRegularExpression( '/^Content-Transfer-Encoding: 8bit\r?$/mi', $headers );
        $this->assertStringContainsString( "--" . self::BOUNDARY . "\r\nContent-Type: text/plain; charset=utf-8\r\n", $body );
        $this->assertStringContainsString( "The page changed.", $body );
        $this->assertStringContainsString( "--" . self::BOUNDARY . "\r\nContent-Type: text/html; charset=utf-8\r\n", $body );
        $this->assertStringContainsString( "<p>The page <b>changed</b>.</p>", $body );
        $this->assertStringContainsString( "--" . self::BOUNDARY . "--", $body );
        $this->assertSame( str_replace( "\n", "\r\n", self::rawBody() ), $body, 'the prepared body unchanged' );
    }

    /** MP-01 */
    public function testContentTypeThenBody()
    {
        $mail = self::mail();
        $mail->setContentType( 'multipart/alternative', false, '8bit', false, self::BOUNDARY );
        $mail->setBody( self::rawBody() );
        $this->assertMultipartAlternative( $mail );
    }

    /** MP-02 */
    public function testBodyThenContentType()
    {
        $mail = self::mail();
        $mail->setBody( self::rawBody() );
        $mail->setContentType( 'multipart/alternative', false, '8bit', false, self::BOUNDARY );
        $this->assertMultipartAlternative( $mail );
        // the mail gate puts the saved raw body back after each recipient
        $mail->setBody( self::rawBody() );
        $this->assertMultipartAlternative( $mail );
    }

    /** MP-03 */
    public function testSendmailHeadersAsBefore()
    {
        $mail = self::mail();
        $mail->setContentType( 'multipart/alternative', false, '8bit', false, self::BOUNDARY );
        $mail->setBody( self::rawBody() );
        $this->assertStringContainsString( 'Content-Type: multipart/alternative; charset=utf-8; boundary="' . self::BOUNDARY . '"',
                                           $mail->headerText() );
        $this->assertSame( self::rawBody(), str_replace( eZMail::lineSeparator(), "\n", $mail->body( false ) ) );
    }

    /** MP-04 */
    public function testSinglePartMailsUnchanged()
    {
        foreach ( array( 'text/plain' => 'plain', 'text/html' => 'html' ) as $type => $subType )
        {
            $mail = self::mail();
            $mail->setContentType( $type );
            $mail->setBody( 'Hello' );
            $this->assertSame( 'ezcMailText', get_class( $mail->Mail->body ) );
            $this->assertSame( $subType, $mail->Mail->body->subType );
            list( $headers, $body ) = self::smtpMessage( $mail );
            $this->assertMatchesRegularExpression( '/^Content-Type: ' . preg_quote( $type, '/' ) . '; charset=\S+\r?$/mi', $headers );
            $this->assertStringNotContainsString( 'boundary', $headers );
            $this->assertSame( 'Hello', $body );
        }
    }

    /** MP-05 */
    public function testBackToTextPlain()
    {
        $mail = self::mail();
        $mail->setContentType( 'multipart/alternative', false, '8bit', false, self::BOUNDARY );
        $mail->setBody( 'Only text' );
        $mail->setContentType( 'text/plain' );
        $this->assertSame( 'ezcMailText', get_class( $mail->Mail->body ) );
        $this->assertSame( 'plain', $mail->Mail->body->subType );
        $this->assertSame( 'Only text', $mail->Mail->body->text );
    }

    /** MP-06 */
    public function testBoundaryRequiredAndCleaned()
    {
        $mail = self::mail();
        $mail->setContentType( 'multipart/mixed' );
        $mail->setBody( 'x' );
        $this->assertSame( 'ezcMailText', get_class( $mail->Mail->body ), 'no boundary: as before' );

        $mail = self::mail();
        $mail->setContentType( 'multipart/mixed', false, false, false, "abc\"\r\nBcc: someone@example.invalid" );
        $mail->setBody( 'x' );
        list( $headers, ) = self::smtpMessage( $mail );
        $this->assertStringContainsString( 'Content-Type: multipart/mixed; boundary="abcBcc: someoneexample.invalid"', $headers );
        $this->assertDoesNotMatchRegularExpression( '/^Bcc:/mi', $headers );
    }
}

?>
