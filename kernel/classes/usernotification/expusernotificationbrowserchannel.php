<?php
/**
 * File containing the expUserNotificationBrowserChannel class.
 *
 * The browser channel flags the stored notification of each recipient for a one-time notice on the next admin page
 * (taken by expUserNotificationService::takeBrowserNotices()). Without the system channel the row is stored unlisted.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

class expUserNotificationBrowserChannel implements ChannelInterface
{
    /** @return array available and reason */
    public static function availability()
    {
        return array( 'available' => true, 'reason' => '' );
    }

    public function notify( Notification $notification, RecipientInterface $recipient, ?string $transportName = null ): void
    {
        if ( $notification instanceof expUserNotificationMessage && $notification->service() !== null )
            $notification->service()->markBrowserForMessage( $notification, in_array( 'system', $notification->getChannels( $recipient ), true ) );
    }

    public function supports( Notification $notification, RecipientInterface $recipient ): bool
    {
        return $notification instanceof expUserNotificationMessage;
    }
}
