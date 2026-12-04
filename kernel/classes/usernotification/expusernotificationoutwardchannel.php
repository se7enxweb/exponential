<?php
/**
 * File containing the expUserNotificationOutwardChannel class.
 *
 * The chat, sms and push channels as the event sees them: they post nothing while the event is handled, they queue
 * one delivery row per event through expUserNotificationOutward, which sends it later with Notifier's chat, SMS or
 * push channel.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

class expUserNotificationOutwardChannel implements ChannelInterface
{
    /** @var string chat, sms or push */
    protected $name;

    /** @param string $name the channel name the registry knows it by */
    public function __construct( $name = 'chat' )
    {
        $this->name = (string)$name;
    }

    /** @return array available and reason, see expUserNotificationOutward::availability() */
    public static function availability( $name = 'chat' )
    {
        return expUserNotificationOutward::availability( $name );
    }

    /** @return bool whether the channel sends out of the site */
    public static function isOutward()
    {
        return true;
    }

    public function notify( Notification $notification, RecipientInterface $recipient, ?string $transportName = null ): void
    {
        if ( $notification instanceof expUserNotificationMessage )
            expUserNotificationOutward::queue( $notification, $this->name );
    }

    public function supports( Notification $notification, RecipientInterface $recipient ): bool
    {
        return $notification instanceof expUserNotificationMessage;
    }
}
