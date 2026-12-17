<?php
/**
 * File containing the eZDefaultConfirmOrderHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZDefaultConfirmOrderHandler ezdefaultconfirmorderhandler.php
  \brief The class eZDefaultConfirmOrderHandler does

*/

class eZDefaultConfirmOrderHandler
{
    function execute( $params = array() )
    {
        $ini = eZINI::instance();
        $sendOrderEmail = $ini->variable( 'ShopSettings', 'SendOrderEmail' );
        if ( $sendOrderEmail == 'enabled' )
        {
            $this->sendOrderEmail( $params );
        }
    }

    function sendOrderEmail( $params )
    {
        $ini = eZINI::instance();
        if ( isset( $params['order'] ) and
             isset( $params['email'] ) )
        {
            $order = $params['order'];
            $email = $params['email'];

            $tpl = eZTemplate::factory();
            $tpl->setVariable( 'order', $order );
            $templateResult = $tpl->fetch( 'design:shop/orderemail.tpl' );

            $subject = $tpl->variable( 'subject' );

            $mail = new eZMail();

            $emailSender = $ini->variable( 'MailSettings', 'EmailSender' );
            if ( !$emailSender )
                $emailSender = $ini->variable( "MailSettings", "AdminEmail" );

            if ( $tpl->hasVariable( 'content_type' ) )
                $mail->setContentType( $tpl->variable( 'content_type' ) );

            $mail->setReceiver( $email );
            $mail->setSender( $emailSender );
            $mail->setSubject( $subject );
            expMailTemplateBody::apply( $mail, $tpl, $templateResult );
            // shop encryption of the order's siteaccess: encrypted for a receiver with a key, else the notice
            if ( class_exists( 'expEncryptionShop' ) )
                expEncryptionShop::protectMail( $mail, $order, (string)$templateResult,
                                                $tpl->hasVariable( 'content_type' ) && stripos( (string)$tpl->variable( 'content_type' ), 'html' ) !== false ? 'text/html' : 'text/plain' );
            $mail->setCategory( 'orders' );
            $mailResult = eZMailTransport::send( $mail );

            $email = $ini->variable( 'MailSettings', 'AdminEmail' );

            $mail = new eZMail();

            if ( $tpl->hasVariable( 'content_type' ) )
                $mail->setContentType( $tpl->variable( 'content_type' ) );

            $mail->setReceiver( $email );
            $mail->setSender( $emailSender );
            $mail->setSubject( $subject );
            expMailTemplateBody::apply( $mail, $tpl, $templateResult );
            // shop encryption of the order's siteaccess: encrypted for a receiver with a key, else the notice
            if ( class_exists( 'expEncryptionShop' ) )
                expEncryptionShop::protectMail( $mail, $order, (string)$templateResult,
                                                $tpl->hasVariable( 'content_type' ) && stripos( (string)$tpl->variable( 'content_type' ), 'html' ) !== false ? 'text/html' : 'text/plain' );
            $mail->setCategory( 'orders' );
            $mailResult = eZMailTransport::send( $mail );
        }
    }
}

?>
