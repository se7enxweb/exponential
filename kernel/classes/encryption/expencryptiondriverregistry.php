<?php
/**
 * File containing the expEncryptionDriverRegistry class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The drivers of expEncryption, from encryption.ini:
 *
 *   [DriverSettings]
 *   DriverList[]=sodium
 *   DriverClass[sodium]=expEncryptionSodiumDriver
 *
 * An extension adds its own driver in its settings/encryption.ini.append.php with the same two lines (its class
 * implements expEncryptionDriver and is in its autoload). A driver whose class is missing or does not implement the
 * interface is reported by problems(), never fatal.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionDriverRegistry
{
    /** @var expEncryptionDriver[] name => driver */
    protected $drivers = array();

    /** @var string[] name => why it could not be loaded */
    protected $problems = array();

    /**
     * @param array|null $classes name => class; null reads encryption.ini
     */
    public function __construct( ?array $classes = null )
    {
        if ( $classes === null )
            $classes = self::configuredClasses();
        foreach ( $classes as $name => $class )
        {
            if ( !is_string( $name ) || !expEncryptionEnvelope::validField( 'driver', $name ) )
            {
                $this->problems[(string)$name] = 'the name is not valid ([a-z0-9_], at most 32)';
                continue;
            }
            if ( $class instanceof expEncryptionDriver )
            {
                $this->drivers[$name] = $class;
                continue;
            }
            if ( !is_string( $class ) || !class_exists( $class ) )
            {
                $this->problems[$name] = "the class '" . ( is_string( $class ) ? $class : gettype( $class ) ) . "' does not exist";
                continue;
            }
            $driver = new $class();
            if ( !$driver instanceof expEncryptionDriver )
            {
                $this->problems[$name] = "the class '$class' does not implement expEncryptionDriver";
                continue;
            }
            if ( $driver->name() !== $name )
            {
                $this->problems[$name] = "the class '$class' calls itself '" . $driver->name() . "'";
                continue;
            }
            $this->drivers[$name] = $driver;
        }
    }

    /** @return array name => class of encryption.ini */
    public static function configuredClasses()
    {
        $classes = array( expEncryptionSodiumDriver::NAME => 'expEncryptionSodiumDriver' );
        try
        {
            $ini = eZINI::instance( 'encryption.ini' );
            if ( $ini->hasVariable( 'DriverSettings', 'DriverList' ) )
            {
                $map = $ini->hasVariable( 'DriverSettings', 'DriverClass' ) ? (array)$ini->variable( 'DriverSettings', 'DriverClass' ) : array();
                $classes = array();
                foreach ( (array)$ini->variable( 'DriverSettings', 'DriverList' ) as $name )
                {
                    $name = trim( (string)$name );
                    if ( $name !== '' )
                        $classes[$name] = isset( $map[$name] ) ? (string)$map[$name] : '';
                }
            }
        }
        catch ( Throwable $e )
        {
        }
        return $classes;
    }

    /**
     * @param string $name
     * @return expEncryptionDriver|null
     */
    public function get( $name )
    {
        return isset( $this->drivers[$name] ) ? $this->drivers[$name] : null;
    }

    /** @return expEncryptionDriver[] */
    public function all()
    {
        return $this->drivers;
    }

    /** @return string[] name => problem */
    public function problems()
    {
        return $this->problems;
    }

    /**
     * Each driver's availability, for the status page and exp:encryption:status.
     *
     * @return array name => availability() + label, capabilities
     */
    public function report()
    {
        $report = array();
        foreach ( $this->drivers as $name => $driver )
        {
            try
            {
                $availability = $driver->availability();
            }
            catch ( Throwable $e )
            {
                $availability = array( 'available' => false, 'native' => false, 'binary' => '', 'version' => '', 'reason' => $e->getMessage() );
            }
            $report[$name] = $availability + array( 'label' => $driver->label(), 'capabilities' => $driver->capabilities() );
        }
        foreach ( $this->problems as $name => $problem )
            $report[$name] = array( 'available' => false, 'native' => false, 'binary' => '', 'version' => '', 'reason' => $problem,
                                    'label' => $name, 'capabilities' => array() );
        return $report;
    }
}

?>
