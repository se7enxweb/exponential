<?php
/**
 * File containing the expUserNotificationChannelRegistry class.
 *
 * The channels a subscription may name, by name, and the Notifier built over them. A channel class may declare a
 * static availability( $name ) answering array( 'available' => bool, 'reason' => string ); without it the channel is
 * available. A channel class that sends out of the site declares a static isOutward() returning true. Channels are
 * constructed with their name. A name that is not registered is unknown.
 *
 * symfony/notifier is optional (composer.json suggest). Without it no channel is available and nothing is delivered;
 * notifierInstalled() is the one check, and it runs before any channel class is loaded, because every channel
 * implements a Notifier interface.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Symfony\Component\Notifier\Notifier;

class expUserNotificationChannelRegistry
{
    /** @var array channel name => class implementing the Notifier channel interface */
    const CHANNELS = array( 'system' => 'expUserNotificationSystemChannel',
                            'email' => 'expUserNotificationEmailChannel',
                            'log' => 'expUserNotificationLogChannel',
                            'browser' => 'expUserNotificationBrowserChannel',
                            'chat' => 'expUserNotificationOutwardChannel',
                            'sms' => 'expUserNotificationOutwardChannel',
                            'push' => 'expUserNotificationOutwardChannel' );

    /** @var array|null replaces CHANNELS */
    protected static $channels = null;

    /** @var bool|null replaces the check of notifierInstalled() in tests */
    protected static $notifierInstalled = null;

    /** @return bool whether symfony/notifier is installed, so that the channels and the Notifier can be loaded */
    public static function notifierInstalled()
    {
        if ( self::$notifierInstalled !== null )
            return self::$notifierInstalled;
        return interface_exists( 'Symfony\\Component\\Notifier\\Channel\\ChannelInterface' )
            && class_exists( 'Symfony\\Component\\Notifier\\Notifier' );
    }

    /** @param bool|null $installed what notifierInstalled() answers; null restores the real check */
    public static function setNotifierInstalledForTest( $installed )
    {
        self::$notifierInstalled = $installed === null ? null : (bool)$installed;
    }

    /** @return string[] the registered channel names */
    public static function names()
    {
        return array_keys( self::map() );
    }

    /**
     * @param string $name
     * @return array available (bool) and reason ("unknown", "notifier missing", "class missing" or the channel's own)
     */
    public static function availability( $name )
    {
        $map = self::map();
        if ( !is_string( $name ) || !isset( $map[$name] ) )
            return array( 'available' => false, 'reason' => 'unknown' );
        if ( !self::notifierInstalled() )
            return array( 'available' => false, 'reason' => 'notifier missing' );
        $class = $map[$name];
        if ( !class_exists( $class ) )
            return array( 'available' => false, 'reason' => 'class missing' );
        if ( !method_exists( $class, 'availability' ) )
            return array( 'available' => true, 'reason' => '' );
        $answer = call_user_func( array( $class, 'availability' ), $name );
        return array( 'available' => !empty( $answer['available'] ),
                      'reason' => isset( $answer['reason'] ) ? (string)$answer['reason'] : '' );
    }

    /**
     * @param string $name
     * @return bool whether the channel sends out of the site
     */
    public static function isOutward( $name )
    {
        $map = self::map();
        if ( !is_string( $name ) || !isset( $map[$name] ) || !self::notifierInstalled() || !class_exists( $map[$name] )
             || !method_exists( $map[$name], 'isOutward' ) )
            return false;
        return call_user_func( array( $map[$name], 'isOutward' ) ) === true;
    }

    /**
     * Builds a Notifier over the named channels only; the channels are passed explicitly, so Notifier's own
     * importance based policy is never used.
     *
     * @param string[] $names available channel names
     * @return Notifier
     */
    public static function notifier( array $names )
    {
        if ( !self::notifierInstalled() )
            throw new RuntimeException( 'symfony/notifier is not installed' );
        $map = self::map();
        $channels = array();
        foreach ( $names as $name )
        {
            if ( isset( $map[$name] ) && self::availability( $name )['available'] )
            {
                $class = $map[$name];
                $channels[$name] = new $class( $name );
            }
        }
        return new Notifier( $channels );
    }

    /** @param array|null $channels channel name => class, replacing the built in ones; null restores them */
    public static function setChannelsForTest( $channels )
    {
        self::$channels = $channels;
    }

    protected static function map()
    {
        return self::$channels !== null ? self::$channels : self::CHANNELS;
    }
}
