<?php
/**
 * File containing the expUserNotificationSubscriptions class.
 *
 * Resolves the channels a notification type goes to in the current siteaccess from usernotification.ini
 * [Subscriptions]: Channels[<type>], else Channels[*]; a value is a list separated by semicolons. A channel that is
 * unknown or not available is skipped and logged.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationSubscriptions
{
    /** @var array|null replaces the INI */
    protected static $settings = null;

    /**
     * @param string $type
     * @return string[] the channel names the subscription names, as written (not checked)
     */
    public static function names( $type )
    {
        $channels = self::channelSettings();
        $type = (string)$type;
        if ( isset( $channels[$type] ) && $type !== '*' )
            $value = $channels[$type];
        elseif ( isset( $channels['*'] ) )
            $value = $channels['*'];
        else
            $value = '';
        $names = array();
        foreach ( explode( ';', is_array( $value ) ? implode( ';', $value ) : (string)$value ) as $name )
        {
            $name = strtolower( trim( $name ) );
            if ( $name !== '' && !in_array( $name, $names, true ) )
                $names[] = $name;
        }
        return $names;
    }

    /**
     * @param string $type
     * @param bool $log whether skipped channels are logged
     * @return array channels (names to deliver to) and skipped (name => reason)
     */
    public static function resolve( $type, $log = true )
    {
        $resolved = array( 'channels' => array(), 'skipped' => array() );
        foreach ( self::names( $type ) as $name )
        {
            $availability = expUserNotificationChannelRegistry::availability( $name );
            if ( $availability['available'] )
            {
                $resolved['channels'][] = $name;
                continue;
            }
            $resolved['skipped'][$name] = $availability['reason'] !== '' ? $availability['reason'] : 'not available';
            if ( $log && class_exists( 'eZDebug', false ) )
                eZDebug::writeWarning( "Notification type '" . substr( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string)$type ), 0, 120 ) . "': channel '"
                                       . substr( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', $name ), 0, 60 ) . "' skipped, " . $resolved['skipped'][$name], __CLASS__ );
        }
        return $resolved;
    }

    /** @param array|null $channels the [Subscriptions] Channels array (type or * => value), replacing the INI */
    public static function setSettingsForTest( $channels )
    {
        self::$settings = $channels;
    }

    protected static function channelSettings()
    {
        if ( self::$settings !== null )
            return self::$settings;
        $ini = eZINI::instance( 'usernotification.ini' );
        return $ini->hasVariable( 'Subscriptions', 'Channels' ) ? (array)$ini->variable( 'Subscriptions', 'Channels' ) : array();
    }
}
