<?php
/**
 * notification.ini [MailSettings] RecipientHeader: who sees whom in a notification mail.
 *
 *  RH-01 - bcc (the default, and anything that is not "to"): one mail, every recipient in Bcc, no To
 *  RH-02 - to: one mail per recipient with that recipient alone in To and no Bcc; the same subject and body in each
 *  RH-03 - to: each copy gets its own Message-ID (the shared one with a tag of the address), References kept
 *  RH-04 - to: the transport answers false when one of the copies was not taken
 *  RH-05 - an HTML notification with body_text is multipart/alternative (text part and HTML part), with either header
 *  RH-06 - without body_text, or with a type that is not HTML, the mail stays one part as before
 *
 * DB-less: the mails go to a transport that keeps them; nothing is sent. Fake addresses use the .invalid domain.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

/** Keeps the mails it is given; refuses the addresses in $refuse */
class eZMailNotificationTransportRecipientHeaderTestTransport extends eZMailTransport
{
    public static $sent = array();
    public static $refuse = array();

    function sendMail( eZMail $mail )
    {
        static::$sent[] = $mail;
        foreach ( $mail->receiverElements() as $to )
            if ( in_array( $to['email'], static::$refuse, true ) )
                return false;
        return true;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZMailNotificationTransportRecipientHeaderTest extends PHPUnit\Framework\TestCase
{
    const A = 'rh-a@example.invalid';
    const B = 'rh-b@example.invalid';

    private $saved = array();
    private $handler;

    protected function setUp(): void
    {
        $ini = eZINI::instance();
        foreach ( array( 'Transport', 'TransportAlias' ) as $name )
            $this->saved['site'][$name] = $ini->hasVariable( 'MailSettings', $name ) ? $ini->variable( 'MailSettings', $name ) : null;
        $notification = eZINI::instance( 'notification.ini' );
        foreach ( array( 'RecipientHeader', 'HTMLLayout' ) as $name )
            $this->saved['notification'][$name] = $notification->hasVariable( 'MailSettings', $name ) ? $notification->variable( 'MailSettings', $name ) : null;
        $ini->setVariable( 'MailSettings', 'Transport', 'rhrecord' );
        $ini->setVariable( 'MailSettings', 'TransportAlias', array( 'rhrecord' => 'eZMailNotificationTransportRecipientHeaderTestTransport' ) );
        // the text body as it is: the layout is ML-12's subject
        $notification->setVariable( 'MailSettings', 'HTMLLayout', 'disabled' );
        eZMailNotificationTransportRecipientHeaderTestTransport::$sent = array();
        eZMailNotificationTransportRecipientHeaderTestTransport::$refuse = array();
        $this->handler = set_exception_handler( null );
        restore_exception_handler();
        if ( class_exists( 'expMailGate' ) )
            expMailGate::setLogFileForTest( eZSys::rootDir() . '/var/tmp/rh-mailgate-' . getmypid() . '.jsonl' );
    }

    protected function tearDown(): void
    {
        foreach ( array( 'site' => eZINI::instance(), 'notification' => eZINI::instance( 'notification.ini' ) ) as $key => $ini )
        {
            foreach ( $this->saved[$key] as $name => $value )
            {
                if ( $value === null )
                    $ini->removeSetting( 'MailSettings', $name );
                else
                    $ini->setVariable( 'MailSettings', $name, $value );
            }
        }
        if ( class_exists( 'expMailGate' ) )
        {
            expMailGate::setLogFileForTest( null );
            $log = eZSys::rootDir() . '/var/tmp/rh-mailgate-' . getmypid() . '.jsonl';
            if ( is_file( $log ) )
                unlink( $log );
        }
        $current = set_exception_handler( null );
        restore_exception_handler();
        if ( $current !== $this->handler )
            restore_exception_handler();
    }

    private function send( $header, array $parameters = array() )
    {
        $notification = eZINI::instance( 'notification.ini' );
        if ( $header === null )
            $notification->removeSetting( 'MailSettings', 'RecipientHeader' );
        else
            $notification->setVariable( 'MailSettings', 'RecipientHeader', $header );
        $transport = new eZMailNotificationTransport();
        return $transport->send( array( self::A, self::B ), 'Item published', "A new item.\n", null, $parameters );
    }

    private static function emails( array $elements )
    {
        return array_map( function ( $e ) { return $e['email']; }, $elements );
    }

    /** RH-01 */
    public function testBccIsTheDefault()
    {
        foreach ( array( null, 'bcc', 'BCC', 'cc', '' ) as $header )
        {
            eZMailNotificationTransportRecipientHeaderTestTransport::$sent = array();
            $this->assertTrue( (bool)$this->send( $header ), var_export( $header, true ) );
            $sent = eZMailNotificationTransportRecipientHeaderTestTransport::$sent;
            $this->assertCount( 1, $sent, var_export( $header, true ) );
            $this->assertSame( array( self::A, self::B ), self::emails( $sent[0]->bccElements() ) );
            $this->assertSame( array(), self::emails( $sent[0]->receiverElements() ) );
        }
        $this->assertSame( 'bcc', eZMailNotificationTransport::recipientHeader( eZINI::instance( 'notification.ini' ) ) );
    }

    /** RH-02 */
    public function testToSendsOneMailPerRecipient()
    {
        $this->assertTrue( (bool)$this->send( 'to' ) );
        $sent = eZMailNotificationTransportRecipientHeaderTestTransport::$sent;
        $this->assertCount( 2, $sent );
        foreach ( array( self::A, self::B ) as $i => $address )
        {
            $this->assertSame( array( $address ), self::emails( $sent[$i]->receiverElements() ), 'that recipient alone' );
            $this->assertSame( array(), self::emails( $sent[$i]->bccElements() ) );
            $this->assertSame( 'Item published', $sent[$i]->subject() );
            $this->assertStringContainsString( 'A new item.', $sent[$i]->body() );
        }
    }

    /** RH-03 */
    public function testToGivesEachCopyItsOwnMessageID()
    {
        $this->send( ' To ', array( 'message_id' => '<notify.42@example.invalid>', 'references' => '<node.2@example.invalid>' ) );
        $sent = eZMailNotificationTransportRecipientHeaderTestTransport::$sent;
        $this->assertCount( 2, $sent );
        $ids = array();
        foreach ( $sent as $mail )
        {
            $headers = array();
            foreach ( $mail->extraHeaders() as $h )
                $headers[$h['name']] = $h['content'];
            $this->assertMatchesRegularExpression( '/^<notify\.42\.[0-9a-f]{12}@example\.invalid>$/', $headers['Message-ID'] );
            $this->assertSame( '<node.2@example.invalid>', $headers['References'] );
            $ids[] = $headers['Message-ID'];
        }
        $this->assertNotSame( $ids[0], $ids[1] );
        $this->assertSame( '<a.b.' . substr( md5( 'x@y.invalid' ), 0, 12 ) . '@z>', eZMailNotificationTransport::recipientMessageID( '<a.b@z>', 'X@y.invalid' ) );
    }

    /** RH-04 */
    public function testToFailsWhenOneCopyIsNotTaken()
    {
        eZMailNotificationTransportRecipientHeaderTestTransport::$refuse = array( self::A );
        $this->assertFalse( (bool)$this->send( 'to' ) );
        $this->assertCount( 2, eZMailNotificationTransportRecipientHeaderTestTransport::$sent, 'the others are still sent' );
    }
    /** RH-05 */
    public function testHtmlWithBodyTextIsMultipartAlternative()
    {
        foreach ( array( 'bcc', 'to' ) as $header )
        {
            eZMailNotificationTransportRecipientHeaderTestTransport::$sent = array();
            $this->assertTrue( (bool)$this->send( $header, array( 'content_type' => 'text/html; charset=utf-8',
                                                                  'body_text' => "  A new item, as text.\n" ) ), $header );
            $this->assertNotEmpty( eZMailNotificationTransportRecipientHeaderTestTransport::$sent, $header );
            foreach ( eZMailNotificationTransportRecipientHeaderTestTransport::$sent as $mail )
            {
                $this->assertSame( array( 'text' => "A new item, as text.\n", 'html' => "A new item.\n" ), $mail->AlternativeParts, $header );
                $this->assertStringContainsString( 'multipart/alternative', $mail->contentType(), $header );
            }
        }
    }

    /** RH-06 */
    public function testWithoutBodyTextTheMailStaysOnePart()
    {
        foreach ( array( array( 'content_type' => 'text/html' ),
                         array( 'content_type' => 'text/plain', 'body_text' => 'text' ),
                         array( 'content_type' => 'text/html', 'body_text' => "  \n" ) ) as $parameters )
        {
            eZMailNotificationTransportRecipientHeaderTestTransport::$sent = array();
            $this->assertTrue( (bool)$this->send( 'bcc', $parameters ) );
            $this->assertNull( eZMailNotificationTransportRecipientHeaderTestTransport::$sent[0]->AlternativeParts, var_export( $parameters, true ) );
        }
        $this->assertSame( '', eZMailNotificationTransport::alternativeText( array( 'body_text' => 'text' ) ) );
    }
}
