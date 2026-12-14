<?php
/**
 * File containing the expUserNotificationEmailChannel class.
 *
 * The email channel sends one mail per recipient to the address of the recipient's account, through
 * eZMailTransport::send(), so the mail gate applies the mail preferences, the footer and the unsubscribe headers.
 * Each recipient leaves a row in expusernotif_delivery: sent, skipped (preference, disabled account, no address,
 * reserved domain) or pending when the transport failed, for the cron part to send again. A pending row without a
 * stored notification keeps the event data (JSON), the event key and the content object id in its payload, because
 * the mail is rendered from them again; the address is never stored. The data is what the system channel would store
 * for the same recipient. A pending row that has neither a stored notification nor such data is skipped as no_data.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

class expUserNotificationEmailChannel implements ChannelInterface
{
    /** @var string[] used when [Channel_email] SkipDomains[] is absent */
    const DEFAULT_SKIP_DOMAINS = array( '.invalid', '.test', '.example', '.localhost', '@localhost' );

    /** @var string[]|null replaces the INI */
    protected static $skipDomains = null;

    /** @return array available and reason */
    public static function availability()
    {
        return array( 'available' => true, 'reason' => '' );
    }

    /** @param string[]|null $domains replaces [Channel_email] SkipDomains[]; null restores it */
    public static function setSkipDomainsForTest( $domains )
    {
        self::$skipDomains = $domains;
    }

    /**
     * @param string $address
     * @return bool whether the address is on a reserved test domain: an entry ".test" matches a host ending in it,
     *              an entry "@localhost" that host exactly
     */
    public static function isReservedAddress( $address )
    {
        $at = strrpos( (string)$address, '@' );
        $host = strtolower( $at === false ? (string)$address : substr( (string)$address, $at + 1 ) );
        foreach ( self::skipDomains() as $entry )
        {
            $entry = strtolower( trim( (string)$entry ) );
            if ( $entry === '' )
                continue;
            if ( $entry[0] === '@' )
            {
                if ( $host === substr( $entry, 1 ) )
                    return true;
            }
            elseif ( $entry[0] === '.' )
            {
                if ( substr( $host, -strlen( $entry ) ) === $entry )
                    return true;
            }
            elseif ( $host === $entry )
                return true;
        }
        return false;
    }

    public function notify( Notification $notification, RecipientInterface $recipient, ?string $transportName = null ): void
    {
        if ( !$notification instanceof expUserNotificationMessage )
            return;
        foreach ( $notification->recipients() as $userId )
        {
            try
            {
                $this->deliver( $notification, (int)$userId );
            }
            catch ( Throwable $e )
            {
                // Never the address, and never a reason to fail the other channels or recipients.
                if ( class_exists( 'eZDebug', false ) )
                    eZDebug::writeWarning( 'E-mail notification failed: ' . get_class( $e ), __CLASS__ );
                try
                {
                    $this->record( $notification, (int)$userId, 'failed', 'error' );
                }
                catch ( Throwable $ignored )
                {
                    // The failure is logged above; a second failure must not stop the other recipients.
                }
            }
        }
    }

    public function supports( Notification $notification, RecipientInterface $recipient ): bool
    {
        return $notification instanceof expUserNotificationMessage;
    }

    protected function deliver( expUserNotificationMessage $message, $userId )
    {
        $result = $message->result();
        // The system channel found this event stored already: it was announced before.
        if ( $result !== null )
        {
            foreach ( $result->skipped() as $skip )
            {
                if ( $skip['userId'] === $userId && $skip['reason'] === 'duplicate' )
                    return;
            }
        }
        $decision = $this->decide( $message, $userId );
        return $this->record( $message, $userId, $decision[0], $decision[1], $decision[0] === 'skipped' ? 0 : 1 );
    }

    /**
     * Sends the mail of one recipient.
     *
     * @return array state (sent, skipped, failed or pending) and reason
     */
    protected function decide( expUserNotificationMessage $message, $userId )
    {
        $user = eZUser::fetch( $userId );
        if ( !$user instanceof eZUser || !$user->isEnabled( false ) )
            return array( 'skipped', 'disabled' );
        $address = trim( (string)$user->attribute( 'email' ) );
        if ( $address === '' )
            return array( 'skipped', 'no_address' );
        // Before the validity check: "user@localhost" is no valid address, but it is a reserved one.
        if ( self::isReservedAddress( $address ) )
            return array( 'skipped', 'reserved_domain' );
        if ( !eZMail::validate( $address ) )
            return array( 'skipped', 'no_address' );

        $mail = $this->buildMail( $message, $userId, $address );
        // Without a reset, a send that never reaches the gate would show the decision for the previous recipient.
        expMailGate::resetLastResult();
        $ok = eZMailTransport::send( $mail );
        $gate = expMailGate::lastResult();
        if ( is_array( $gate ) && $gate['decision'] === 'blocked' )
        {
            if ( in_array( 'no_sender', (array)$gate['blocked'], true ) )
                return array( 'failed', 'no_sender' );
            return array( 'skipped', 'preference' );
        }
        return $ok ? array( 'sent', '' ) : array( 'pending', 'transport' );
    }

    /**
     * Sends a pending e-mail delivery row again (the cron part). The row is claimed first, so two runs never send
     * the same mail; it is stored as sent, skipped (the reasons of deliver()), failed (no sender, or $maxAttempts
     * attempts used up) or, when the transport failed again, pending with one more attempt. Never throws.
     *
     * @param expUserNotificationDelivery $row
     * @param int|null $maxAttempts default [Delivery] MaxAttempts
     * @return string the new state, '' when the row was no pending e-mail row or another process claimed it
     */
    public function retry( expUserNotificationDelivery $row, $maxAttempts = null )
    {
        if ( $row->attribute( 'channel' ) !== 'email' || $row->attribute( 'state' ) !== 'pending' )
            return '';
        try
        {
            if ( !expUserNotificationOutward::claim( $row ) )
                return '';
        }
        catch ( Throwable $e )
        {
            return '';
        }
        $max = $maxAttempts !== null ? (int)$maxAttempts : expUserNotificationOutward::maxAttempts();
        $state = 'pending';
        $reason = 'error';
        try
        {
            $payload = $row->payloadArray();
            $userId = isset( $payload['userId'] ) ? (int)$payload['userId'] : 0;
            $result = new expUserNotificationResult();
            if ( (int)$row->attribute( 'notification_id' ) > 0 )
                $result->addStored( (int)$row->attribute( 'notification_id' ), $userId );
            $json = isset( $payload['data'] ) && is_string( $payload['data'] ) ? $payload['data'] : '';
            $data = $json !== '' ? json_decode( $json, true ) : null;
            $stored = (int)$row->attribute( 'notification_id' ) > 0 && expUserNotification::fetch( (int)$row->attribute( 'notification_id' ) ) instanceof expUserNotification;
            $message = new expUserNotificationMessage( (string)$row->attribute( 'type' ), array( $userId ), is_array( $data ) ? $data : array(),
                                                       array( 'source' => (string)$row->attribute( 'source' ),
                                                              'reference' => (string)$row->attribute( 'reference' ),
                                                              'eventKey' => isset( $payload['eventKey'] ) ? (string)$payload['eventKey'] : '',
                                                              'contentObjectId' => isset( $payload['contentObjectId'] ) ? (int)$payload['contentObjectId'] : 0,
                                                              'json' => is_array( $data ) ? $json : '{}',
                                                              'result' => $result ), array( 'email' ) );
            if ( $userId <= 0 )
                list( $state, $reason ) = array( 'skipped', 'disabled' );
            elseif ( !$stored && !is_array( $data ) )
                list( $state, $reason ) = array( 'skipped', 'no_data' );
            else
                list( $state, $reason ) = $this->decide( $message, $userId );
        }
        catch ( Throwable $e )
        {
            // The class only: a message may carry the address.
            if ( class_exists( 'eZDebug', false ) )
                eZDebug::writeWarning( 'E-mail notification retry failed: ' . get_class( $e ), __CLASS__ );
        }
        try
        {
            if ( $state !== 'skipped' )
                $row->setAttribute( 'attempts', (int)$row->attribute( 'attempts' ) + 1 );
            if ( $state === 'pending' && (int)$row->attribute( 'attempts' ) >= $max )
                $state = 'failed';
            return expUserNotificationOutward::finish( $row, $state, $reason );
        }
        catch ( Throwable $e )
        {
            return '';
        }
    }

    protected function buildMail( expUserNotificationMessage $message, $userId, $address )
    {
        $type = $message->type();
        $row = $this->notificationFor( $message, $userId );
        $view = new expUserNotificationView( $userId );
        $subject = (string)expUserNotificationTypeRegistry::call( $type, 'mailSubject', array( $row, $view ) );
        $text = (string)expUserNotificationTypeRegistry::call( $type, 'mailText', array( $row, $view ) );
        // Same rule as the feed row: a gone or hidden object gets no link, and only a path of this site is one.
        $objectId = (int)$row->attribute( 'contentobject_id' );
        $state = $view->state( $objectId );
        $link = $state === expUserNotificationView::STATE_GONE || $state === expUserNotificationView::STATE_HIDDEN
              ? '' : expUserNotificationFeed::localURL( expUserNotificationTypeRegistry::call( $type, 'url', array( $row, $view ) ) );
        if ( $link !== '' )
            $text = rtrim( $text ) . "\n\n" . $this->absoluteUrl( $link ) . "\n";

        $mail = new eZMail();
        $mail->setCategory( expUserNotificationTypeRegistry::mailCategory( $type ) );
        $mail->setReceiver( $address );
        $ini = eZINI::instance();
        $sender = trim( (string)$ini->variable( 'MailSettings', 'EmailSender' ) );
        if ( $sender === '' )
            $sender = trim( (string)$ini->variable( 'MailSettings', 'AdminEmail' ) );
        if ( $sender !== '' )
            $mail->setSender( $sender );
        $mail->setSubject( $subject );
        expMailTemplateBody::fromText( $mail, $text, array( 'title' => $subject,
                                                            'button' => ezpI18n::tr( 'kernel/usernotification', 'Open' ) ) );
        return $mail;
    }

    /** @return expUserNotification the stored row of the recipient, else one that is not stored */
    protected function notificationFor( expUserNotificationMessage $message, $userId )
    {
        $id = $message->result() !== null ? $message->result()->storedIdFor( $userId ) : 0;
        $row = $id > 0 ? expUserNotification::fetch( $id ) : null;
        if ( $row instanceof expUserNotification )
            return $row;
        return new expUserNotification( array( 'owner_id' => $userId,
                                               'type' => $message->type(),
                                               'source' => $message->source(),
                                               'reference' => $message->reference(),
                                               'event_key' => $message->eventKey(),
                                               'contentobject_id' => $message->contentObjectId(),
                                               'listed' => 1,
                                               'is_pending' => 1,
                                               'browser_pending' => 0,
                                               'created' => time(),
                                               'read_at' => 0,
                                               'data' => $message->json() ) );
    }

    protected function absoluteUrl( $path )
    {
        return self::mailURL( $path );
    }

    /**
     * The address of a link in a notification mail: a path of this site after the configured site address
     * (expMailToken::baseURL(): mailpreferences.ini [LinkSettings] BaseURL, else the SiteURL of the default
     * siteaccess, https:// when it names no scheme); a full address as it is. Plain text for both parts of the mail:
     * never HTML-escaped ("&", not "&amp;", which the text part printed), and never the host of the current request,
     * which a cronjob does not have (it gave http:// and the host name of the server).
     *
     * @param string $path
     * @return string
     */
    public static function mailURL( $path )
    {
        $path = (string)$path;
        if ( preg_match( '#^https?://#i', $path ) )
            return $path;
        return expMailToken::baseURL() . '/' . ltrim( $path, '/' );
    }

    protected function record( expUserNotificationMessage $message, $userId, $state, $reason, $attempts = 0 )
    {
        $now = time();
        $siteAccess = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '';
        $storedId = $message->result() !== null ? $message->result()->storedIdFor( $userId ) : 0;
        $payload = array( 'userId' => $userId );
        if ( $state === 'pending' && $storedId <= 0 )
        {
            $payload['data'] = $message->json();
            $payload['eventKey'] = $message->eventKey();
            $payload['contentObjectId'] = $message->contentObjectId();
        }
        $row = new expUserNotificationDelivery( array(
            'notification_id' => $storedId,
            'channel' => 'email',
            'transport' => '',
            'type' => $message->type(),
            'source' => $message->source(),
            'reference' => $message->reference(),
            'siteaccess' => $siteAccess,
            'payload' => json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            'state' => $state,
            'reason' => $reason,
            'attempts' => $attempts,
            'created' => $now,
            'modified' => $now ) );
        $row->store();
    }

    protected static function skipDomains()
    {
        if ( self::$skipDomains !== null )
            return self::$skipDomains;
        $ini = eZINI::instance( 'usernotification.ini' );
        if ( $ini->hasVariable( 'Channel_email', 'SkipDomains' ) )
            return (array)$ini->variable( 'Channel_email', 'SkipDomains' );
        return self::DEFAULT_SKIP_DOMAINS;
    }
}
