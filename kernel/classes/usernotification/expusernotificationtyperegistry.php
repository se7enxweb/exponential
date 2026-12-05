<?php
/**
 * File containing the expUserNotificationTypeRegistry class.
 *
 * Reads the notification types from usernotification.ini once per request: [Types] List[] names the identifiers, and
 * [Type_<identifier>] Class= (and MailCategory=) describes each. An identifier that does not follow the naming
 * convention, or a class that does not exist or does not implement expUserNotificationType, is logged and ignored; an
 * unregistered type is answered by expUserNotificationUnknownType. Nothing here names a type.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationTypeRegistry
{
    const IDENTIFIER_PATTERN = '/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$/D';
    const MAX_IDENTIFIER_LENGTH = 100;
    const DEFAULT_MAIL_CATEGORY = 'system';

    /** @var array|null identifier => array( 'class' => string, 'mailCategory' => string ) */
    protected static $types = null;
    protected static $instances = array();
    protected static $settings = null;

    public static function isValidIdentifier( $identifier )
    {
        return is_string( $identifier )
            && strlen( $identifier ) <= self::MAX_IDENTIFIER_LENGTH
            && preg_match( self::IDENTIFIER_PATTERN, $identifier ) === 1;
    }

    /** @return bool whether the identifier is registered with a usable class */
    public static function has( $identifier )
    {
        $types = self::load();
        return is_string( $identifier ) && isset( $types[$identifier] );
    }

    /** @return string[] the registered identifiers in the order of the list */
    public static function identifiers()
    {
        return array_keys( self::load() );
    }

    /** @return array identifier => translated label of every registered type */
    public static function labels()
    {
        $labels = array();
        foreach ( self::identifiers() as $identifier )
            $labels[$identifier] = self::call( $identifier, 'label' );
        return $labels;
    }

    /** @return expUserNotificationType the type, or the unknown type for an unregistered or broken one */
    public static function get( $identifier )
    {
        $types = self::load();
        if ( !is_string( $identifier ) || !isset( $types[$identifier] ) )
            return self::unknown();
        if ( !isset( self::$instances[$identifier] ) )
        {
            $class = $types[$identifier]['class'];
            try
            {
                self::$instances[$identifier] = new $class();
            }
            catch ( Throwable $e )
            {
                self::log( "Notification type '$identifier' could not be created: " . get_class( $e ) );
                return self::unknown();
            }
        }
        return self::$instances[$identifier];
    }

    /**
     * Calls a method of a type without ever letting its failure out: a throwing type is logged and answered by the
     * unknown type (null for url()).
     *
     * @param string $identifier
     * @param string $method label, title, text, url, outwardText, mailSubject or mailText
     * @param array $arguments the arguments of the method
     * @return mixed
     */
    public static function call( $identifier, $method, array $arguments = array() )
    {
        try
        {
            return call_user_func_array( array( self::get( $identifier ), $method ), $arguments );
        }
        catch ( Throwable $e )
        {
            self::log( "Notification type '" . (string)$identifier . "' failed in $method(): " . get_class( $e ) );
        }
        if ( $method === 'url' )
            return null;
        try
        {
            return call_user_func_array( array( self::unknown(), $method ), $arguments );
        }
        catch ( Throwable $e )
        {
            return '';
        }
    }

    /** @return string the mail category of the type's e-mails */
    public static function mailCategory( $identifier )
    {
        $types = self::load();
        return is_string( $identifier ) && isset( $types[$identifier] )
            ? $types[$identifier]['mailCategory'] : self::DEFAULT_MAIL_CATEGORY;
    }

    /** Forgets what was read, for tests and after a settings change. */
    public static function reset()
    {
        self::$types = null;
        self::$instances = array();
        self::$settings = null;
    }

    /**
     * Replaces the INI as the source.
     *
     * @param array $settings array( 'List' => string[], 'Types' => array( identifier => array( 'Class' => ..., 'MailCategory' => ... ) ) )
     */
    public static function setSettingsForTest( array $settings )
    {
        self::reset();
        self::$settings = $settings;
    }

    protected static function unknown()
    {
        if ( !isset( self::$instances[''] ) )
            self::$instances[''] = new expUserNotificationUnknownType();
        return self::$instances[''];
    }

    protected static function load()
    {
        if ( self::$types !== null )
            return self::$types;

        $settings = self::$settings !== null ? self::$settings : self::iniSettings();
        self::$types = array();
        foreach ( (array)( isset( $settings['List'] ) ? $settings['List'] : array() ) as $identifier )
        {
            if ( $identifier === '' || isset( self::$types[$identifier] ) )
                continue;
            if ( !self::isValidIdentifier( $identifier ) )
            {
                self::log( "Notification type identifier '" . substr( (string)$identifier, 0, 120 ) . "' is refused: it must look like source.event in lower case" );
                continue;
            }
            $type = isset( $settings['Types'][$identifier] ) ? $settings['Types'][$identifier] : array();
            $class = isset( $type['Class'] ) ? $type['Class'] : '';
            if ( !is_string( $class ) || $class === '' || !class_exists( $class )
                 || !in_array( 'expUserNotificationType', class_implements( $class ), true ) )
            {
                self::log( "Notification type '$identifier' is ignored: its class does not exist or does not implement expUserNotificationType" );
                continue;
            }
            $category = isset( $type['MailCategory'] ) && $type['MailCategory'] !== '' ? $type['MailCategory'] : self::DEFAULT_MAIL_CATEGORY;
            self::$types[$identifier] = array( 'class' => $class, 'mailCategory' => $category );
        }
        return self::$types;
    }

    protected static function iniSettings()
    {
        $ini = eZINI::instance( 'usernotification.ini' );
        $settings = array( 'List' => $ini->hasVariable( 'Types', 'List' ) ? (array)$ini->variable( 'Types', 'List' ) : array(),
                           'Types' => array() );
        foreach ( $settings['List'] as $identifier )
        {
            $group = 'Type_' . $identifier;
            if ( $ini->hasGroup( $group ) )
                $settings['Types'][$identifier] = (array)$ini->group( $group );
        }
        return $settings;
    }

    protected static function log( $message )
    {
        if ( class_exists( 'eZDebug', false ) )
            eZDebug::writeWarning( $message, __CLASS__ );
    }
}
