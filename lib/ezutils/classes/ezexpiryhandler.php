<?php
/**
 * File containing the eZExpiryHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/**
 * Keeps track of expiry keys and their timestamps
 * @class eZExpiryHandler ezexpiryhandler.php
 */
class eZExpiryHandler
{
    /**
     * How often a write reads the file (and asks for the lock) before it gives up, and the pause between two tries
     * in microseconds (it grows with each try: 10, 20, 30 ... ms).
     */
    const READ_TRIES = 5;
    const READ_PAUSE = 10000;

    public function __construct()
    {
        $this->Timestamps = array();
        $this->IsModified = false;

        $this->CacheFile = eZClusterFileHandler::instance( self::filePath() );
        $this->restore();
    }

    /**
     * The expiry.php of the current site: in its cache directory, or in site.ini [FileSettings] ExpiryDir when that
     * is set, inside VarDir or as an absolute path.
     *
     * The timestamps in it decide whether the image aliases and caches kept elsewhere are still valid. A cache
     * directory on a file system that is emptied at a restart (memory) lost them with it; ExpiryDir keeps them
     * where the storage is.
     *
     * @return string
     */
    static function filePath()
    {
        $ini = eZINI::instance();
        $expiryDir = $ini->hasVariable( 'FileSettings', 'ExpiryDir' ) ? trim( (string)$ini->variable( 'FileSettings', 'ExpiryDir' ) ) : '';
        if ( $expiryDir === '' )
        {
            return eZSys::cacheDirectory() . '/' . 'expiry.php';
        }
        if ( eZDir::isAbsolutePath( $expiryDir ) )
        {
            return eZDir::path( array( $expiryDir, 'expiry.php' ) );
        }
        return eZDir::path( array( eZSys::varDirectory(), $expiryDir, 'expiry.php' ) );
    }

    /**
     * Load the expiry timestamps from cache
     *
     * @return void
     */
    function restore()
    {
        $Timestamps = $this->CacheFile->processFile( array( $this, 'fetchData' ) );
        if ( $Timestamps === false )
        {
            $errMsg = 'Fatal error - could not restore expiry.php file.';
            eZDebug::writeError( $errMsg, __METHOD__ );
            eZFatalUserError::raise( $errMsg );
        }

        $this->Timestamps = $Timestamps;
        $this->IsModified = false;
    }

    /**
     * Reads the expiry file and returns its $Timestamps array.
     *
     * The file is parsed as text instead of being included, so a copy kept by an opcode cache is never used and the
     * value read is the one on disk. A file in the format written by store() is parsed directly; any other content
     * is included as PHP. A missing, empty, damaged or non-array file gives an empty array and an error in the log.
     *
     * @param string $path
     * @return array
     */
    static function fetchData( $path )
    {
        $content = @file_get_contents( $path );
        if ( $content === false )
        {
            eZDebug::writeError( "The expiry file $path cannot be read", __METHOD__ );
            return array();
        }
        if ( trim( $content ) === '' )
        {
            eZDebug::writeError( "The expiry file $path is empty (" . strlen( $content ) . " bytes)", __METHOD__ );
            return array();
        }

        $parsed = self::parseWrittenFormat( $content );
        if ( $parsed !== null )
        {
            return $parsed;
        }

        $Timestamps = null;
        try
        {
            include( $path );
        }
        catch ( \Throwable $e )
        {
            $Timestamps = null;
        }
        if ( !is_array( $Timestamps ) )
        {
            eZDebug::writeError( "The expiry file $path is damaged (" . strlen( $content ) . " bytes)", __METHOD__ );
            return array();
        }
        return $Timestamps;
    }

    /**
     * Parses exactly what store() writes: a $Timestamps array of integer or quoted string keys with int or float
     * values. Anything else gives null.
     *
     * @param string $content
     * @return array|null
     */
    private static function parseWrittenFormat( $content )
    {
        $number = '-?(?:\d+\.\d+|\d+)(?:E[+-]?\d+)?';
        $key = "(?:'(?:[^'\\\\]|\\\\.)*'|-?\d+)";
        $pattern = '/\A<\?php\s+\$Timestamps\s*=\s*array\s*\(\s*((?:' . $key . '\s*=>\s*' . $number . '\s*,\s*)*)\)\s*;\s*(?:\?>\s*)?\z/';
        if ( !preg_match( $pattern, $content, $match ) )
        {
            return null;
        }

        $result = array();
        $entry = '/(' . $key . ')\s*=>\s*(' . $number . ')\s*,/';
        preg_match_all( $entry, $match[1], $entries, PREG_SET_ORDER );
        foreach ( $entries as $e )
        {
            $name = $e[1];
            if ( $name[0] === "'" )
            {
                $name = strtr( substr( $name, 1, -1 ), array( "\\\\" => "\\", "\\'" => "'" ) );
            }
            else
            {
                $name = (int)$name;
            }
            $value = $e[2];
            $result[$name] = ( strpbrk( $value, '.E' ) !== false ) ? (float)$value : (int)$value;
        }
        return $result;
    }

    /**
     * Stores the current timestamps values to cache.
     *
     * The write runs under an exclusive lock on a lock file next to expiry.php: the file is read again, the values
     * of this process are merged into it (larger wins) and written back while no other writer can do the same, so
     * concurrent writers do not lose each other's keys.
     */
    function store()
    {
        if ( !$this->IsModified )
        {
            return;
        }

        $modifiedTimestamps = $this->Timestamps;
        self::withLock( function() use ( $modifiedTimestamps )
        {
            $this->mergeAndWrite( $modifiedTimestamps );
        }, $this->CacheFile->name() );
    }

    /**
     * Reads the file again, applies the given timestamps where they are larger than the stored ones and writes the
     * result. Must run under the write lock.
     *
     * @param array $pending Timestamps set in this process
     * @param array|callable $forced Timestamps that replace the stored ones whatever their value, or a function
     *        that gets the stored timestamps and returns them (increment())
     */
    private function mergeAndWrite( array $pending, $forced = array() )
    {
        $this->Timestamps = $this->readForWrite();
        $this->IsModified = false;
        if ( is_callable( $forced ) )
        {
            $forced = call_user_func( $forced, $this->Timestamps );
        }

        foreach ( $pending as $name => $value )
        {
            if ( $value > self::getTimestamp( $name, 0 ) )
            {
                $this->setTimestamp( $name, $value );
            }
        }
        foreach ( $forced as $name => $value )
        {
            $this->setTimestamp( $name, $value );
        }

        if ( $this->IsModified )
        {
            $this->CacheFile->storeContents( "<?php\n\$Timestamps = " . var_export( $this->Timestamps, true ) . ";\n?>", 'expirycache', false, true );
            $path = realpath( $this->CacheFile->name() );
            if ( $path !== false && function_exists( 'opcache_invalidate' ) )
            {
                // Code that still includes the file must not be served an older copy.
                @opcache_invalidate( $path, true );
            }
            $this->IsModified = false;
        }
    }

    /**
     * Reads the stored timestamps for a write under the lock.
     *
     * Everything the writer does not set itself comes from this read, so a read that fails must not count as "no
     * keys": the file written from it would drop the keys of every other writer. A file that exists but reads as
     * missing, empty or damaged is read again, with a short pause, up to READ_TRIES times (a busy file system can
     * answer a read late or not at all; parallel writers on a CI runner lost each other's keys this way). Only then
     * does it count as empty, as before: a file that stays damaged is written anew rather than blocking every writer.
     *
     * @return array
     */
    private function readForWrite()
    {
        $stored = null;
        for ( $try = 1; $try <= self::READ_TRIES; ++$try )
        {
            clearstatcache();
            $stored = $this->CacheFile->processFile( array( 'eZExpiryHandler', 'fetchDataForWrite' ) );
            if ( is_array( $stored ) )
            {
                return $stored;
            }
            if ( $stored === null && !file_exists( $this->CacheFile->name() ) )
            {
                // no file yet (the first write) or a cluster handler that keeps no local copy: nothing to merge
                return array();
            }
            usleep( self::READ_PAUSE * $try );
        }
        eZDebug::writeError( "The expiry file " . $this->CacheFile->name() . " could not be read after " . self::READ_TRIES .
                             " tries; it is written anew from the stamps of this process", __METHOD__ );
        return array();
    }

    /**
     * fetchData() for a write: the same array, but false instead of an empty array when the file cannot be read or
     * is empty or damaged, so that readForWrite() reads it again.
     *
     * @param string $path
     * @return array|false
     */
    static function fetchDataForWrite( $path )
    {
        $content = @file_get_contents( $path );
        if ( $content === false || trim( $content ) === '' )
        {
            return false;
        }
        $parsed = self::parseWrittenFormat( $content );
        // a file in another format (written by hand or by an old version) is read as fetchData() reads it
        return $parsed !== null ? $parsed : self::fetchData( $path );
    }

    /**
     * Runs $fn while holding an exclusive lock on "<file>.lock", so that writers of the expiry file go one after
     * the other. The lock is waited for as long as it takes (a blocking flock(): writers hold it for a few
     * milliseconds and the system releases it when its process ends, so the wait always ends); a wait over five
     * seconds is logged. A writer never writes without the lock while another holds it: the old five second
     * fallback did, and a slow writer then lost the keys of the one before it. Only when the lock file cannot be
     * opened or the file system refuses locks does $fn run unlocked, with a warning.
     * Locks must not be nested within one process.
     *
     * @param callable $fn
     * @param string|null $filePath The expiry file, defaults to filePath()
     * @return mixed The result of $fn
     */
    private static function withLock( $fn, $filePath = null )
    {
        if ( $filePath === null )
        {
            $filePath = self::filePath();
        }
        $directory = dirname( $filePath );
        if ( !is_dir( $directory ) )
        {
            eZDir::mkdir( $directory, false, true );
        }

        $lockPath = $filePath . '.lock';
        $existed = file_exists( $lockPath );
        $handle = @fopen( $lockPath, 'c' );
        if ( $handle === false )
        {
            // A lock file created by another user and only readable still locks.
            $handle = @fopen( $lockPath, 'r' );
        }
        if ( $handle === false )
        {
            eZDebug::writeWarning( "The lock file $lockPath cannot be opened, writing the expiry file without a lock", __METHOD__ );
            return call_user_func( $fn );
        }
        if ( !$existed )
        {
            $permissions = eZINI::instance()->variable( 'FileSettings', 'StorageFilePermissions' );
            @chmod( $lockPath, eZFile::fileMode( octdec( $permissions ) ) );
        }

        $start = microtime( true );
        // flock() answers false when a signal interrupts the wait (EINTR): that is no refusal, the wait goes on
        for ( $try = 1; !( $locked = flock( $handle, LOCK_EX ) ) && $try < self::READ_TRIES; ++$try )
        {
            usleep( self::READ_PAUSE );
        }
        $waited = microtime( true ) - $start;
        if ( !$locked )
        {
            eZDebug::writeWarning( "The file system refused the lock $lockPath, writing the expiry file without it", __METHOD__ );
        }
        elseif ( $waited > 5 )
        {
            eZDebug::writeWarning( sprintf( "Waited %.1f seconds for the lock %s", $waited, $lockPath ), __METHOD__ );
        }

        try
        {
            return call_user_func( $fn );
        }
        finally
        {
            if ( $locked )
            {
                flock( $handle, LOCK_UN );
            }
            fclose( $handle );
        }
    }

    /**
     * Adds one to a counter and writes it to disk before returning, together with the timestamps this process has
     * set but not stored yet. The current value is read from the file under the write lock, so parallel processes
     * never produce the same value twice.
     *
     * @param string $name Counter key
     * @return int The new value
     */
    static function increment( $name )
    {
        $handler = self::instance();
        $pending = $handler->Timestamps;
        return self::withLock( function() use ( $handler, $pending, $name )
        {
            $value = 0;
            $handler->mergeAndWrite( is_array( $pending ) ? $pending : array(), function( array $stored ) use ( $name, &$value )
            {
                $value = ( isset( $stored[$name] ) ? (int)$stored[$name] : 0 ) + 1;
                return array( $name => $value );
            } );
            return $value;
        }, $handler->CacheFile->name() );
    }

    /**
     * Returns the values of the given keys as they are on disk now, not as this request read them. The shared
     * instance is neither created nor changed.
     *
     * @param array $names Expiry keys
     * @return array Key => value, null for a key that is not stored
     */
    static function currentValues( array $names )
    {
        $stored = eZClusterFileHandler::instance( self::filePath() )->processFile( array( 'eZExpiryHandler', 'fetchData' ) );
        if ( !is_array( $stored ) )
        {
            $stored = array();
        }
        $values = array();
        foreach ( $names as $name )
        {
            $values[$name] = isset( $stored[$name] ) ? $stored[$name] : null;
        }
        return $values;
    }

    /**
     * Whether any of the given values differs from what is on disk now. A file that was removed since the values
     * were read counts as a change.
     *
     * @param array $before Key => value as returned by currentValues()
     * @return bool
     */
    static function changedSince( array $before )
    {
        return self::currentValues( array_keys( $before ) ) !== $before;
    }

    /**
     * Sets the expiry timestamp for a key
     *
     * @param string $name Expiry key
     * @param int    $value Expiry timestamp value
     */
    function setTimestamp( $name, $value )
    {
        $this->Timestamps[$name] = $value;
        $this->IsModified = true;
    }

    /**
     * Checks if an expiry timestamp exist
     *
     * @param string $name Expiry key name
     *
     * @return bool true if the timestamp exists, false otherwise
     */
    function hasTimestamp( $name )
    {
        return isset( $this->Timestamps[$name] );
    }

    /**
     * Returns the expiry timestamp for a key
     *
     * @param string $name Expiry key
     *
     * @return int|false The timestamp if it exists, false otherwise
     */
    function timestamp( $name )
    {
        if ( !isset( $this->Timestamps[$name] ) )
        {
            eZDebug::writeError( "Unknown expiry timestamp called '$name'", __METHOD__ );
            return false;
        }
        return $this->Timestamps[$name];
    }

    /**
     * Returns the expiry timestamp for a key, or a default value if it isn't set
     *
     * @param string $name Expiry key name
     * @param int $default Default value that will be returned if the key isn't set
     *
     * @return mixed The expiry timestamp, or $default
     */
    static function getTimestamp( $name, $default = false )
    {
        $handler = eZExpiryHandler::instance();
        if ( !isset( $handler->Timestamps[$name] ) )
        {
            return $default;
        }
        return $handler->Timestamps[$name];
    }

    /**
     * Returns a shared instance of the eZExpiryHandler class
     *
     * @return eZExpiryHandler
     */
    static function instance()
    {
        if ( !isset( $GLOBALS['eZExpiryHandlerInstance'] ) ||
             !( $GLOBALS['eZExpiryHandlerInstance'] instanceof eZExpiryHandler ) )
        {
            $GLOBALS['eZExpiryHandlerInstance'] = new eZExpiryHandler();
        }

        return $GLOBALS['eZExpiryHandlerInstance'];
    }

    /**
     * Checks if a shared instance of eZExpiryHandler exists
     *
     * @return bool true if an instance exists, false otherwise
     */
    static function hasInstance()
    {
        return isset( $GLOBALS['eZExpiryHandlerInstance'] ) && $GLOBALS['eZExpiryHandlerInstance'] instanceof eZExpiryHandler;
    }

    /**
     * Stores and drops the shared instance when it reads another expiry file than the one of the current site
     * (filePath(): its cache directory or ExpiryDir), so that the next instance() reads the right one.
     *
     * The instance can be created before the siteaccess is known, with the expiry.php of the default VarDir. A
     * siteaccess with a VarDir of its own (multi-site hosting) has its own expiry.php; without the reset, clearing a
     * cache of one site wrote the shared file and expired the caches of every site. Timestamps set before the reset
     * are stored into the file they were set for.
     *
     * @return bool true if the instance was dropped
     */
    static function resetForCurrentCacheDirectory()
    {
        if ( !self::hasInstance() )
        {
            return false;
        }
        $instance = $GLOBALS['eZExpiryHandlerInstance'];
        if ( $instance->CacheFile->name() === self::filePath() )
        {
            return false;
        }
        $instance->store();
        unset( $GLOBALS['eZExpiryHandlerInstance'] );
        return true;
    }

    /**
     * Called at the end of execution and will store the data if it is modified.
     */
    static function shutdown()
    {
        if ( eZExpiryHandler::hasInstance() )
        {
            eZExpiryHandler::instance()->store();
        }
    }

    /**
     * Registers the shutdown function.
     * @see eZExpiryHandler::shutdown()
     * @deprecated See EZP-22749
     */
    public static function registerShutdownFunction(){
        eZDebug::writeStrict( __METHOD__ . " is deprecated. See EZP-22749.", __METHOD__ . " is deprecated" );
    }

    /**
     * Holds the expiry timestamps array
     * @var array
     */
    public $Timestamps;

    /**
     * Wether data has been modified or not
     * @var bool
     */
    public $IsModified;

    public $CacheFile;
    
}

?>
