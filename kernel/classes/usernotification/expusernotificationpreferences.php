<?php
/**
 * File containing the expUserNotificationPreferences class.
 *
 * The channels a user has switched off, per notification type. The site decides where a type goes
 * (usernotification.ini [Subscriptions], expUserNotificationSubscriptions); a user can only switch off channels of
 * that list for their own account, never add one. The system channel (the list in the administration, the bell, the
 * API's notifications.list) cannot be switched off: the other channels refer to the notification it stores.
 *
 * Kept as one user preference (eZPreferences, name usernotification_channels_off): a JSON map type => switched off
 * channel names. A type or channel the site no longer has is ignored when read and dropped at the next change.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationPreferences
{
    /** The eZPreferences name */
    const PREFERENCE = 'usernotification_channels_off';

    /** Channels a user cannot switch off */
    const REQUIRED = array( 'system' );

    /** @var callable|null tests: function( int $userId ): array type => channels off, instead of eZPreferences */
    public static $reader = null;

    /** @var callable|null tests: function( int $userId, array $map ): bool, instead of eZPreferences */
    public static $writer = null;

    /**
     * @param int $userId
     * @return array type => string[] the channels the user switched off
     */
    public static function off( $userId )
    {
        if ( self::$reader !== null )
            return self::clean( (array)call_user_func( self::$reader, (int)$userId ) );
        $user = eZUser::fetch( (int)$userId );
        if ( !$user instanceof eZUser || $user->isAnonymous() )
            return array();
        $value = eZPreferences::value( self::PREFERENCE, $user );
        $map = is_string( $value ) && $value !== '' ? json_decode( $value, true ) : array();
        return self::clean( is_array( $map ) ? $map : array() );
    }

    /**
     * @param array $map raw
     * @return array type => unique lower case channel names, as strings (pure)
     */
    public static function clean( array $map )
    {
        $clean = array();
        foreach ( $map as $type => $channels )
        {
            if ( !is_string( $type ) || !is_array( $channels ) )
                continue;
            $names = array();
            foreach ( $channels as $channel )
                if ( is_string( $channel ) && preg_match( '/^[a-z][a-z0-9_]{0,49}$/', $channel ) && !in_array( $channel, $names, true ) )
                    $names[] = $channel;
            if ( $names )
                $clean[$type] = $names;
        }
        return $clean;
    }

    /**
     * The channels of $channels a user gets a notification of $type on (pure).
     *
     * @param string[] $channels where the site sends the type
     * @param array $off the user's off() map
     * @param string $type
     * @return string[] in the order given
     */
    public static function effective( array $channels, array $off, $type )
    {
        $without = isset( $off[$type] ) ? $off[$type] : array();
        return array_values( array_filter( $channels, function ( $channel ) use ( $without ) {
            return in_array( $channel, self::REQUIRED, true ) || !in_array( $channel, $without, true );
        } ) );
    }

    /**
     * Whether any of $channels can be switched off (pure): when none can, nobody's preferences need to be read.
     *
     * @param string[] $channels
     * @return bool
     */
    public static function anyOptional( array $channels )
    {
        return (bool)array_diff( $channels, self::REQUIRED );
    }

    /**
     * Why a user cannot switch $channel of $type on or off (pure), or null.
     *
     * @param string $type
     * @param string $channel
     * @param bool $knownType the type is registered
     * @param string[] $typeChannels where the site sends the type
     * @return string|null unknown_type, not_a_channel (the site does not send the type there), required_channel
     */
    public static function refusal( $type, $channel, $knownType, array $typeChannels )
    {
        if ( !$knownType )
            return 'unknown_type';
        if ( !in_array( $channel, $typeChannels, true ) )
            return 'not_a_channel';
        if ( in_array( $channel, self::REQUIRED, true ) )
            return 'required_channel';
        return null;
    }

    /**
     * Switches a channel of a type on or off for a user's own account.
     *
     * @param int $userId
     * @param string $type
     * @param string $channel
     * @param bool $enabled
     * @return string|null null when stored, else the refusal (refusal(), or not_stored)
     */
    public static function set( $userId, $type, $channel, $enabled )
    {
        $type = (string)$type;
        $channel = strtolower( (string)$channel );
        $refusal = self::refusal( $type, $channel, expUserNotificationTypeRegistry::has( $type ), expUserNotificationSubscriptions::names( $type ) );
        if ( $refusal !== null )
            return $refusal;
        $map = self::off( $userId );
        // only types the site still has are kept
        foreach ( array_keys( $map ) as $known )
            if ( !expUserNotificationTypeRegistry::has( $known ) )
                unset( $map[$known] );
        $current = isset( $map[$type] ) ? $map[$type] : array();
        $current = $enabled ? array_values( array_diff( $current, array( $channel ) ) ) : array_values( array_unique( array_merge( $current, array( $channel ) ) ) );
        if ( $current )
            $map[$type] = $current;
        else
            unset( $map[$type] );
        if ( self::$writer !== null )
            return call_user_func( self::$writer, (int)$userId, $map ) ? null : 'not_stored';
        return eZPreferences::setValue( self::PREFERENCE, json_encode( (object)$map, JSON_UNESCAPED_SLASHES ), (int)$userId ) ? null : 'not_stored';
    }

    /**
     * The switches a posted form changes (pure): for every channel of $overview a user may switch, on when $posted has
     * it, off when not. Types and channels that are not in $overview are ignored, so a form can only switch what the
     * page showed; required channels are never in the answer. With $shown, only the switches the form carried count
     * (a channel the site added after the page was drawn keeps its state).
     *
     * @param array[] $overview overview() of the user
     * @param array $posted type => array( channel => anything ) of the checked boxes
     * @param array|null $shown type => array( channel => anything ) of the switches on the form, null for all
     * @return array[] type, channel, enabled: only where the posted state differs from the stored one
     */
    public static function changes( array $overview, array $posted, $shown = null )
    {
        $changes = array();
        foreach ( $overview as $item )
        {
            $on = isset( $posted[$item['type']] ) && is_array( $posted[$item['type']] ) ? $posted[$item['type']] : array();
            foreach ( $item['channels'] as $channel )
            {
                if ( $channel['required'] )
                    continue;
                if ( is_array( $shown ) && !( isset( $shown[$item['type']] ) && is_array( $shown[$item['type']] ) && isset( $shown[$item['type']][$channel['channel']] ) ) )
                    continue;
                $wanted = isset( $on[$channel['channel']] );
                if ( $wanted !== (bool)$channel['enabled'] )
                    $changes[] = array( 'type' => $item['type'], 'channel' => $channel['channel'], 'enabled' => $wanted );
            }
        }
        return $changes;
    }

    /**
     * Every type with the channels the site sends it to and whether each is on for the user.
     *
     * @param int $userId
     * @return array[] type, label, channels: array( channel, enabled, required, available )
     */
    public static function overview( $userId )
    {
        $off = self::off( $userId );
        $items = array();
        foreach ( expUserNotificationTypeRegistry::labels() as $type => $label )
        {
            $channels = array();
            foreach ( expUserNotificationSubscriptions::names( $type ) as $channel )
            {
                $availability = expUserNotificationChannelRegistry::availability( $channel );
                $required = in_array( $channel, self::REQUIRED, true );
                $channels[] = array( 'channel' => (string)$channel, 'enabled' => $required || !in_array( $channel, isset( $off[$type] ) ? $off[$type] : array(), true ),
                                     'required' => $required, 'available' => (bool)$availability['available'] );
            }
            $items[] = array( 'type' => (string)$type, 'label' => (string)$label, 'channels' => $channels );
        }
        return $items;
    }
}

?>
