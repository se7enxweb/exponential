<?php
/**
 * File containing the expUserNotificationLogChannel class.
 *
 * The log channel writes one line per event to usernotification.log: the type, the source and reference and the
 * number of recipients, no names and no addresses.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

class expUserNotificationLogChannel implements ChannelInterface
{
    const LOG_FILE = 'usernotification.log';

    /** @var callable|null receives the line; replaces the log file */
    protected static $writer = null;

    /** @return array available and reason */
    public static function availability()
    {
        return array( 'available' => true, 'reason' => '' );
    }

    public static function setWriterForTest( $writer )
    {
        self::$writer = $writer;
    }

    public function notify( Notification $notification, RecipientInterface $recipient, ?string $transportName = null ): void
    {
        if ( !$notification instanceof expUserNotificationMessage )
            return;
        $clean = function ( $value ) { return substr( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string)$value ), 0, 100 ); };
        $line = 'notification ' . $clean( $notification->type() )
               . ' source=' . $clean( $notification->source() )
               . ' reference=' . $clean( $notification->reference() )
               . ' ' . count( $notification->recipients() ) . ' recipients';
        try
        {
            if ( self::$writer !== null )
                call_user_func( self::$writer, $line );
            elseif ( class_exists( 'eZLog' ) )
                eZLog::write( $line, self::LOG_FILE );
        }
        catch ( Throwable $e )
        {
            // A log line is never worth failing the other channels.
        }
    }

    public function supports( Notification $notification, RecipientInterface $recipient ): bool
    {
        return $notification instanceof expUserNotificationMessage;
    }
}
