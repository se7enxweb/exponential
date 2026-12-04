<?php
/**
 * File containing the expUserNotificationNotifierApi class.
 *
 * The Symfony Notifier API the user notification service may use: the classes and interfaces with the methods,
 * all present with the same signature in Notifier 5.4, 6.4, 7.4 and 8.x (checked against their sources). composer.json
 * admits all four ("^5.4 || ^6.4 || ^7.4 || ^8.0"), so the kernel keeps installing on every PHP it supports: PHP 7.4
 * to 8.0 resolve 5.4, PHP 8.1 resolves 6.4, PHP 8.2 and 8.3 resolve 7.4, newer PHP 8.x. A symbol used only in a newer
 * line would be a fatal error on the older ones. expUserNotificationNotifierApiTest fails when the code names a
 * Notifier class that is not listed here. Extend the list only after comparing the new symbol in every version.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

final class expUserNotificationNotifierApi
{
    /** @var array fully qualified name => methods that may be called, implemented or overridden */
    const SYMBOLS = array(
        'Symfony\Component\Notifier\Notifier' => array( '__construct', 'send' ),
        'Symfony\Component\Notifier\Notification\Notification' => array( '__construct', 'getSubject', 'getContent', 'channels', 'getChannels' ),
        'Symfony\Component\Notifier\Notification\ChatNotificationInterface' => array( 'asChatMessage' ),
        'Symfony\Component\Notifier\Notification\SmsNotificationInterface' => array( 'asSmsMessage' ),
        'Symfony\Component\Notifier\Notification\PushNotificationInterface' => array( 'asPushMessage' ),
        'Symfony\Component\Notifier\Channel\ChannelInterface' => array( 'notify', 'supports' ),
        'Symfony\Component\Notifier\Channel\ChatChannel' => array( '__construct', 'notify', 'supports' ),
        'Symfony\Component\Notifier\Channel\SmsChannel' => array( '__construct', 'notify', 'supports' ),
        'Symfony\Component\Notifier\Channel\PushChannel' => array( '__construct', 'notify', 'supports' ),
        'Symfony\Component\Notifier\Message\ChatMessage' => array( '__construct' ),
        'Symfony\Component\Notifier\Message\SmsMessage' => array( '__construct' ),
        'Symfony\Component\Notifier\Message\PushMessage' => array( '__construct' ),
        'Symfony\Component\Notifier\Recipient\RecipientInterface' => array(),
        'Symfony\Component\Notifier\Recipient\NoRecipient' => array(),
        'Symfony\Component\Notifier\Recipient\Recipient' => array( '__construct' ),
        'Symfony\Component\Notifier\Transport' => array( 'fromDsn' ),
        'Symfony\Component\Notifier\Transport\TransportInterface' => array( 'send', 'supports' ),
        'Symfony\Component\Notifier\Exception\UnsupportedSchemeException' => array(),
        'Symfony\Component\Notifier\Exception\TransportExceptionInterface' => array(),
    );

    /**
     * @param string $fqcn class or interface name without a leading backslash
     * @return bool whether the code may use it
     */
    public static function allowed( $fqcn )
    {
        return isset( self::SYMBOLS[ltrim( (string)$fqcn, '\\' )] );
    }
}
