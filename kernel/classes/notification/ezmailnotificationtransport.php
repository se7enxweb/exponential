<?php
/**
 * File containing the eZMailNotificationTransport class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZMailNotificationTransport ezmailnotificationtransport.php
  \brief The class eZMailNotificationTransport does

*/

class eZMailNotificationTransport extends eZNotificationTransport
{
    /** @var callable|null called with ( addressList, subject, body, parameters, sent ) for every message; sent is absent when the message is only reported (suppressed) */
    private static $observer = null;

    /** @var bool when true the observer is the whole transport: nothing is handed to the mail transport */
    private static $suppress = false;

    /**
     * Watches the messages the notification system sends (the status page counts them, a dry run lists them).
     *
     * @param callable|null $observer null stops watching
     * @param bool $suppress true: the messages are only reported, none is sent
     */
    static function observe( $observer, $suppress = false )
    {
        self::$observer = $observer;
        self::$suppress = $observer !== null && $suppress;
    }

    function send( $addressList, $subject, $body, $transportData = null, $parameters = array() )
    {
        $ini = eZINI::instance();
        $mail = new eZMail();
        $addressList = $this->prepareAddressString( $addressList, $mail );

        if ( is_string( $addressList ) && $addressList !== '' )
            $addressList = array( $addressList ); // a single address was a string, which foreach cannot walk

        if ( !$addressList )
        {
            eZDebug::writeError( 'Error with receiver', __METHOD__ );
            return false;
        }

        $notificationINI = eZINI::instance( 'notification.ini' );
        $emailSender = $notificationINI->variable( 'MailSettings', 'EmailSender' );
        if ( !$emailSender )
            $emailSender = $ini->variable( 'MailSettings', 'EmailSender' );
        if ( !$emailSender )
            $emailSender = $ini->variable( "MailSettings", "AdminEmail" );

        if ( self::$observer !== null && self::$suppress )
        {
            call_user_func( self::$observer, $addressList, $subject, $body, $parameters );
            return true;
        }

        if ( self::recipientHeader( $notificationINI ) === 'to' )
        {
            // one mail per recipient, addressed To that recipient alone: no recipient sees another
            $mailResult = true;
            foreach ( $addressList as $addressItem )
            {
                $single = new eZMail();
                $single->extractEmail( $addressItem, $email, $name );
                $single->setReceiver( $email, $name );
                $own = $parameters;
                // a Message-ID names one message: each recipient's copy gets its own (References and In-Reply-To
                // still thread it)
                if ( isset( $own['message_id'] ) && count( $addressList ) > 1 )
                    $own['message_id'] = self::recipientMessageID( $own['message_id'], $email );
                $this->compose( $single, $emailSender, $subject, $body, $own, $notificationINI );
                $mailResult = (bool)eZMailTransport::send( $single ) && $mailResult;
            }
        }
        else
        {
            // one mail, every recipient in Bcc (the default)
            foreach ( $addressList as $addressItem )
            {
                $mail->extractEmail( $addressItem, $email, $name );
                $mail->addBcc( $email, $name );
            }
            $this->compose( $mail, $emailSender, $subject, $body, $parameters, $notificationINI );
            $mailResult = eZMailTransport::send( $mail );
        }
        if ( self::$observer !== null )
        {
            // told after the transport has answered: the fifth argument is whether it took the message
            call_user_func( self::$observer, $addressList, $subject, $body, $parameters, (bool)$mailResult );
        }
        return $mailResult;
    }

    /**
     * The sender, subject, body and headers of a notification mail, its recipients set already.
     *
     * @param eZMail $mail
     * @param string $emailSender
     * @param string $subject
     * @param string $body
     * @param array $parameters
     * @param eZINI $notificationINI
     */
    private function compose( eZMail $mail, $emailSender, $subject, $body, array $parameters, $notificationINI )
    {
        $mail->setSender( $emailSender );
        $mail->setSubject( $subject );
        if ( !isset( $parameters['content_type'] ) && self::htmlLayout( $notificationINI ) )
        {
            // the notification templates write text (it is stored, and the digests join it): the mail gets that text
            // as its text part and the same text in design:mail/layout.tpl as its HTML part, with the first address
            // on a line of its own (the item) as the button
            expMailTemplateBody::fromText( $mail, $body, array(
                'title' => $subject,
                'button' => ezpI18n::tr( 'design/standard/mail', 'Open the page' ) ) );
        }
        else if ( self::alternativeText( $parameters ) !== '' )
        {
            // an HTML notification with its plain-text version (body_text, set by the template): both parts
            expMailTemplateBody::setAlternative( $mail, self::alternativeText( $parameters ) . "\n", $body );
            unset( $parameters['content_type'] );
        }
        else
            $mail->setBody( $body );
        if ( isset( $parameters['message_id'] ) )
            $mail->addExtraHeader( 'Message-ID', $parameters['message_id'] );
        if ( isset( $parameters['references'] ) )
            $mail->addExtraHeader( 'References', $parameters['references'] );
        if ( isset( $parameters['reply_to'] ) )
            $mail->addExtraHeader( 'In-Reply-To', $parameters['reply_to'] );
        if ( isset( $parameters['from'] ) )
            $mail->setSenderText( $parameters['from'] );
        if ( isset( $parameters['content_type'] ) )
            $mail->setContentType( $parameters['content_type'] );
        // the category of the e-mail preferences (content, collaboration): the mail gate sends it only to the
        // people who switched it on
        if ( isset( $parameters['mail_category'] ) && method_exists( $mail, 'setCategory' ) )
            $mail->setCategory( $parameters['mail_category'] );
    }

    /**
     * The plain-text version of an HTML notification: parameters body_text, when content_type is an HTML type and
     * multipart mails can be made; '' otherwise (the mail is sent as one part, as before).
     *
     * @param array $parameters
     * @return string
     */
    public static function alternativeText( array $parameters )
    {
        if ( !isset( $parameters['content_type'], $parameters['body_text'] ) || !class_exists( 'expMailTemplateBody' ) )
            return '';
        if ( stripos( (string)$parameters['content_type'], 'html' ) === false )
            return '';
        return trim( (string)$parameters['body_text'] );
    }

    /**
     * The Message-ID of one recipient's copy: the shared one with a tag of the address in its local part.
     *
     * @param string $messageID <local@domain>
     * @param string $email
     * @return string
     */
    public static function recipientMessageID( $messageID, $email )
    {
        $tag = substr( md5( strtolower( (string)$email ) ), 0, 12 );
        if ( preg_match( '/^<([^@>]+)@([^>]+)>$/', trim( (string)$messageID ), $m ) )
            return '<' . $m[1] . '.' . $tag . '@' . $m[2] . '>';
        return trim( (string)$messageID ) . '.' . $tag;
    }

    /**
     * notification.ini [MailSettings] RecipientHeader: bcc (the default: one mail, every recipient in Bcc) or to (one
     * mail per recipient, in its To header). Anything else counts as bcc.
     *
     * @param eZINI $notificationINI
     * @return string bcc | to
     */
    public static function recipientHeader( $notificationINI )
    {
        if ( !$notificationINI->hasVariable( 'MailSettings', 'RecipientHeader' ) )
            return 'bcc';
        return strtolower( trim( (string)$notificationINI->variable( 'MailSettings', 'RecipientHeader' ) ) ) === 'to' ? 'to' : 'bcc';
    }


    function prepareAddressString( $addressList, $mail )
    {
        if ( is_array( $addressList ) )
        {
            $validatedAddressList = array();
            foreach ( $addressList as $address )
            {
                if ( $mail->validate( $address ) )
                {
                    $validatedAddressList[] = $address;
                }
            }
//             $addressString = '';
//             if ( count( $validatedAddressList ) > 0 )
//             {
//                 $addressString = implode( ',', $validatedAddressList );
//                 return $addressString;
//             }
            return $validatedAddressList;
        }
        else if ( strlen( $addressList ) > 0 )
        {
            if ( $mail->validate( $addressList ) )
            {
                return $addressList;
            }
        }
        return false;
    }

    /**
     * notification.ini [MailSettings] HTMLLayout (default enabled): a text notification is also sent as HTML in the
     * mail layout.
     *
     * @param eZINI $notificationINI
     * @return bool
     */
    protected static function htmlLayout( $notificationINI )
    {
        if ( !class_exists( 'expMailTemplateBody' ) )
            return false;
        return !$notificationINI->hasVariable( 'MailSettings', 'HTMLLayout' ) ||
               $notificationINI->variable( 'MailSettings', 'HTMLLayout' ) !== 'disabled';
    }
}

?>
