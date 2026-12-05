<?php
/**
 * File containing the expUserNotificationSystemChannel class.
 *
 * The system channel stores the notification for each recipient, which makes it appear in the bell and the list.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

class expUserNotificationSystemChannel implements ChannelInterface
{
    /** @return array available and reason */
    public static function availability()
    {
        return array( 'available' => true, 'reason' => '' );
    }

    public function notify( Notification $notification, RecipientInterface $recipient, ?string $transportName = null ): void
    {
        if ( $notification instanceof expUserNotificationMessage && $notification->service() !== null )
            $notification->service()->storeForMessage( $notification );
    }

    public function supports( Notification $notification, RecipientInterface $recipient ): bool
    {
        return $notification instanceof expUserNotificationMessage;
    }
}
