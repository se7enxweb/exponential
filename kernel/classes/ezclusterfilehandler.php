<?php
/**
 * File containing the eZClusterFileHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */
class eZClusterFileHandler
{
    /**
     * Returns the configured instance of an eZClusterFileHandlerInterface
     * See ClusteringSettings.FileHandler in file.ini
     *
     * @param string|bool $filename
     *        Optional filename the handler should be initialized with
     *
     * @return eZClusterFileHandlerInterface
     */
    static function instance( $filename = false )
    {
        // once per request (eZExecution's handlers belong to one request; a Velocity worker serves many)
        if ( self::$isShutdownFunctionRegistered !== eZExecution::requestKey() )
        {
            eZExecution::addCleanupHandler( array( __CLASS__, 'cleanupGeneratingFiles' ) );
            self::$isShutdownFunctionRegistered = eZExecution::requestKey();
        }

        if( $filename !== false )
        {
            $optionArray = array( 'iniFile'      => 'file.ini',
                                  'iniSection'   => 'ClusteringSettings',
                                  'iniVariable'  => 'FileHandler',
                                  'handlerParams'=> array( $filename ) );

            $options = new ezpExtensionOptions( $optionArray );

            $handler = eZExtension::getHandlerClass( $options );

            return $handler;
        }
        else
        {
            // return Filehandler from GLOBALS based on ini setting.
            if ( self::$globalHandler === null )
            {
                $optionArray = array( 'iniFile'      => 'file.ini',
                                      'iniSection'   => 'ClusteringSettings',
                                      'iniVariable'  => 'FileHandler' );

                $options = new ezpExtensionOptions( $optionArray );

                $handler = eZExtension::getHandlerClass( $options );

                self::$globalHandler = $handler;
            }
            else
                $handler = self::$globalHandler;

            return $handler;
        }
    }

    /**
      * Resets the handler so that a new one can be loaded
      */
    public static function resetHandler()
    {
        self::cleanupGeneratingFiles();
        self::$globalHandler = null;
    }

    /**
     * Cluster shutdown handler. Terminates generation for unterminated files.
     * This situation doesn't happen by default, but may with custom code that doesn't follow recommendations.
     */
    static function cleanupGeneratingFiles()
    {
        if ( count( self::$generatingFiles ) === 0 )
        {
            return false;
        }
        else
        {
            eZDebug::writeWarning( "Execution was stopped while one or more files were generating. This should not happen.", __METHOD__ );
            foreach( self::$generatingFiles as $generatingFile )
            {
                $generatingFile->abortCacheGeneration();
                self::removeGeneratingFile( $generatingFile );
            }
            return true;
        }
    }

    /**
     * Goes trough the directory path and removes empty directories, starting at
     * the leaf and deleting down until a non empty directory is reached.
     * If the path is not a directory, nothing will happen.
     *
     * @param string $path
     */
    public static function cleanupEmptyDirectories( $path )
    {
        $dirpath = eZDir::dirpath( $path );

        eZDebugSetting::writeDebug( 'kernel-clustering', "eZClusterFileHandler::cleanupEmptyDirectories( '{$dirpath}' )" );

        if ( is_dir( $dirpath ) )
        {
            eZDir::cleanupEmptyDirectories( $dirpath );
        }
    }

    /**
     * Adds a file to the generating list
     *
     * @param eZDFSFileHandler|eZDFSFileHandler $file
     *        Cluster file handler instance
     *        Note that this method expect a version of the handler where the filePath is the REAL one, not the .generating
     */
    public static function addGeneratingFile( $file )
    {
        if ( !( $file instanceof eZDFSFileHandler ) )
            return false; // @todo Exception

        self::$generatingFiles[$file->filePath] = $file;
    }

    /**
     * Removes a file from the generating list
     * @param eZDFSFileHandler $file
     *        Cluster file handler instance
     *        Note that this method expect a version of the handler where the filePath is the REAL one, not the .generating
     *
     * @todo Clustering: apply the eZClusterFileHandlerInterface to all cluster handlers
     */
    public static function removeGeneratingFile( $file )
    {
        if ( !( $file instanceof eZDFSFileHandler ) )
            return false; // @todo Exception

        if ( isset( self::$generatingFiles[$file->filePath] ) )
            unset( self::$generatingFiles[$file->filePath] );
    }

    /**
     * Performs required operations before forking a process
     *
     * - disconnects cluster handlers that keep a connection (a database based handler, or the dispatcher in front
     *   of one)
     */
    public static function preFork()
    {
        $clusterHandler = self::instance();

        if ( method_exists( $clusterHandler, 'disconnect' ) )
        {
            // destroy the current handler so that it reconnects when instanciated again, also after a failure
            self::$globalHandler = null;
            $clusterHandler->disconnect();
        }
    }

    /**
     * The classes of the configured cluster handlers that still hold an open connection in a static property, directly
     * or in an object kept there (the database backend of eZDFSFileHandler). Empty after preFork(), unless a handler
     * keeps a connection and has no way to close it: a forked process would share it.
     *
     * @return string[]
     */
    public static function openConnections()
    {
        $handler = eZINI::instance( 'file.ini' )->variable( 'ClusteringSettings', 'FileHandler' );
        $classes = array( $handler );
        if ( is_a( $handler, 'expDispatchClusterFileHandler', true ) )
            $classes = array_merge( $classes, $handler::handlerClasses() );

        $open = array();
        foreach ( $classes as $class )
        {
            if ( !class_exists( $class ) )
                continue;
            foreach ( ( new ReflectionClass( $class ) )->getProperties( ReflectionProperty::IS_STATIC ) as $property )
            {
                if ( PHP_VERSION_ID < 80100 )
                    $property->setAccessible( true );
                if ( !$property->isInitialized() )
                    continue;
                $value = $property->getValue();
                $held = is_object( $value ) && !self::isConnection( $value ) ? (array)$value : array( $value );
                if ( array_filter( $held, array( __CLASS__, 'isConnection' ) ) )
                {
                    $open[] = $class;
                    break;
                }
            }
        }
        return $open;
    }

    /**
     * @param mixed $value
     * @return bool whether a value is a connection to a database or a cache server (a closed resource is none)
     */
    private static function isConnection( $value )
    {
        if ( is_resource( $value ) )
            return in_array( get_resource_type( $value ), array( 'stream', 'pgsql link', 'pgsql link persistent', 'oci8 connection', 'oci8 persistent connection', 'SQL Server Connection' ), true );
        if ( $value instanceof Redis )
            return $value->isConnected();
        foreach ( array( 'PDO', 'mysqli', 'PgSql\\Connection', 'RedisCluster', 'Memcached', 'MongoDB\\Client', 'MongoDB\\Database', 'MongoDB\\Driver\\Manager' ) as $class )
        {
            if ( $value instanceof $class )
                return true;
        }
        return false;
    }

    /**
     * Global list of currently generating files. Used by handlers that support stalecache.
     * @var array(filename => eZClusterFileHandlerInterface)
     */
    private static $generatingFiles = array();

    /**
     * Shutdown registration check variable
     * @var bool
     */
    /** @var string|false eZExecution::requestKey() of the request the cleanup handler is registered for */
    private static $isShutdownFunctionRegistered = false;

    /**
     * Global, generic (e.g. not linked to a file) cluster handler, used for caching
     * @var eZClusterFileHandlerInterface
     */
    public static $globalHandler;
}

?>
