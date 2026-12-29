<?php
/**
 * File containing the expDispatchClusterFileHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A cluster file handler that sends cache paths to one handler and every other path to another, so caches can live
 * in a cache store (Valkey) while stored files (images, uploads, image aliases) stay on the file storage (the DFS
 * cluster, for example on S3). Generic: any two handlers that implement eZClusterFileHandlerInterface.
 *
 *   file.ini
 *   [ClusteringSettings]
 *   FileHandler=expDispatchClusterFileHandler
 *   [DispatchClusteringSettings]
 *   CacheHandler=sevenxValkeyClusterFileHandler
 *   StorageHandler=eZDFSFileHandler
 *
 * A path is a cache path when it lies below the cache directory of the current siteaccess (eZSys::cacheDirectory()),
 * below the cache directory of any siteaccess (var/<site>/cache/) or below var/cache/, except the public caches
 * browsers fetch by URL (PublicCacheDirectories: packed JavaScript and CSS, text-to-image), which stay with the
 * storage handler and its applyServerUri(). Instance methods forward by the instance's path; the methods that take
 * paths forward by their arguments; a copy or move across the boundary reads on one side and writes on the other.
 * Without the setting nothing changes. Redmine #16915 (add-valkey-cache-serverless, D4).
 *
 * @since 6.0.15
 * @package kernel
 */
class expDispatchClusterFileHandler implements eZClusterFileHandlerInterface
{
    /** @var string|false the path of this instance (false for the instance without a path), as the other handlers */
    public $filePath;

    /** @var eZClusterFileHandlerInterface|null the handler of the instance's path */
    protected $handler = null;

    /** @var array|null class => instance without a path, per side */
    protected static $globals = array();

    /** @var array|null the settings, read once per request */
    protected static $settings = null;

    /**
     * @param string|false $filePath
     */
    public function __construct( $filePath = false )
    {
        $this->filePath = $filePath;
        if ( $filePath !== false )
            $this->handler = self::handlerFor( $filePath, $filePath );
    }

    /**
     * The settings of file.ini [DispatchClusteringSettings].
     *
     * @return array cache, storage (class names), public (path fragments)
     */
    public static function settings()
    {
        if ( self::$settings === null )
        {
            $ini = eZINI::instance( 'file.ini' );
            $get = function ( $name, $default ) use ( $ini ) {
                return $ini->hasVariable( 'DispatchClusteringSettings', $name ) ? $ini->variable( 'DispatchClusteringSettings', $name ) : $default;
            };
            $public = $get( 'PublicCacheDirectories', array( 'public', 'texttoimage' ) );
            self::$settings = array(
                'cache' => trim( (string)$get( 'CacheHandler', 'eZFSFileHandler' ) ),
                'storage' => trim( (string)$get( 'StorageHandler', 'eZFSFileHandler' ) ),
                'public' => array_values( array_filter( array_map( 'trim', (array)$public ), 'strlen' ) ),
            );
            foreach ( array( 'cache', 'storage' ) as $side )
            {
                if ( self::$settings[$side] === '' || self::$settings[$side] === __CLASS__ )
                    throw new RuntimeException( "file.ini [DispatchClusteringSettings] " . ucfirst( $side ) . "Handler must name another cluster file handler" );
            }
        }
        return self::$settings;
    }

    /** Forgets the settings and the handlers without a path (tests, a Velocity worker between requests) */
    public static function reset()
    {
        self::$settings = null;
        self::$globals = array();
    }

    /**
     * Whether a path is a cache path (see the class comment).
     *
     * @param string $path
     * @param string|null $cacheDirectory the current siteaccess' cache directory; eZSys::cacheDirectory() by default
     * @param string[]|null $public the public cache folders; the setting by default
     * @return bool
     */
    public static function isCachePath( $path, $cacheDirectory = null, $public = null )
    {
        $path = self::normalize( $path );
        if ( $path === '' )
            return false;
        $cacheDirectory = self::normalize( $cacheDirectory === null ? eZSys::cacheDirectory() : $cacheDirectory );
        $public = $public === null ? self::settings()['public'] : $public;

        $below = null;
        if ( $cacheDirectory !== '' && strpos( $path . '/', $cacheDirectory . '/' ) === 0 )
            $below = (string)substr( $path, strlen( $cacheDirectory ) + 1 );
        elseif ( preg_match( '#^var/(?:[^/]+/)?cache/(.*)$#', $path, $match ) )
            $below = $match[1];
        if ( $below === null )
            return false;
        foreach ( $public as $folder )
        {
            $folder = trim( $folder, '/' );
            if ( $below === $folder || strpos( $below, $folder . '/' ) === 0 )
                return false;
        }
        return true;
    }

    /** @return string the path without "./", backslashes, leading and duplicate slashes */
    protected static function normalize( $path )
    {
        $path = str_replace( '\\', '/', (string)$path );
        $path = preg_replace( '#/{2,}#', '/', $path );
        while ( strpos( $path, './' ) === 0 )
            $path = substr( $path, 2 );
        return trim( $path, '/' );
    }

    /** @return string the class of the side of $path */
    public static function classFor( $path )
    {
        $settings = self::settings();
        return self::isCachePath( $path ) ? $settings['cache'] : $settings['storage'];
    }

    /**
     * A handler of the side of $path: one for $filePath, or the side's handler without a path.
     *
     * @param string $path decides the side
     * @param string|false $filePath the path the handler is made for
     * @return eZClusterFileHandlerInterface
     */
    protected static function handlerFor( $path, $filePath = false )
    {
        $class = self::classFor( $path );
        if ( $filePath !== false )
            return new $class( $filePath );
        return self::sideHandler( $class );
    }

    /** @return eZClusterFileHandlerInterface the handler of a class without a path */
    protected static function sideHandler( $class )
    {
        if ( !isset( self::$globals[$class] ) )
            self::$globals[$class] = new $class();
        return self::$globals[$class];
    }

    /** @return eZClusterFileHandlerInterface[] the two handlers without a path (one when both sides use the same class) */
    protected static function bothSides()
    {
        $settings = self::settings();
        $handlers = array( $settings['storage'] => self::sideHandler( $settings['storage'] ) );
        if ( $settings['cache'] !== $settings['storage'] )
            $handlers[$settings['cache']] = self::sideHandler( $settings['cache'] );
        return $handlers;
    }

    /**
     * Closes the connections of both sides: every handler that has a disconnect() (the database of eZDFSFileHandler).
     * The next use of a side makes a new handler, which connects again. A side that fails does not keep the other
     * one open; its error is passed on at the end.
     *
     * @throws Throwable
     */
    public function disconnect()
    {
        $failure = null;
        foreach ( self::handlerClasses() as $class )
        {
            // answered here: __call() needs an instance with a path
            if ( !method_exists( $class, 'disconnect' ) )
                continue;
            try
            {
                self::sideHandler( $class )->disconnect();
            }
            catch ( Throwable $e )
            {
                if ( $failure === null )
                    $failure = $e;
            }
        }
        self::$globals = array();
        if ( $failure !== null )
            throw $failure;
    }

    /** @return string[] the classes of the two sides (one when both sides use the same class) */
    public static function handlerClasses()
    {
        $settings = self::settings();
        return array_values( array_unique( array( $settings['storage'], $settings['cache'] ) ) );
    }

    /** @return eZClusterFileHandlerInterface the instance's handler; an instance without a path has none */
    protected function own()
    {
        if ( $this->handler === null )
            throw new RuntimeException( __CLASS__ . ': this method needs an instance made with a file path' );
        return $this->handler;
    }

    /** @return eZClusterFileHandlerInterface the handler the dispatcher chose for the instance's path */
    public function innerHandler()
    {
        return $this->handler;
    }

    // ---- methods that take a path ----

    public function fileStore( $filePath, $scope = false, $delete = false, $datatype = false )
    {
        return self::handlerFor( $filePath )->fileStore( $filePath, $scope, $delete, $datatype );
    }

    public function fileStoreContents( $filePath, $contents, $scope = false, $datatype = false )
    {
        return self::handlerFor( $filePath )->fileStoreContents( $filePath, $contents, $scope, $datatype );
    }

    public function fileFetch( $filePath )
    {
        return self::handlerFor( $filePath )->fileFetch( $filePath );
    }

    public function fileFetchContents( $filePath )
    {
        return self::handlerFor( $filePath )->fileFetchContents( $filePath );
    }

    /**
     * A wildcard below the cache side goes to the cache handler, one below the storage side to the storage handler; a
     * wildcard that can match both (its fixed part is above both, e.g. "var/*") goes to both.
     */
    public function fileDeleteByWildcard( $wildcard )
    {
        foreach ( self::handlersForPattern( $wildcard ) as $handler )
            $handler->fileDeleteByWildcard( $wildcard );
    }

    public function fileDeleteByDirList( $dirList, $commonPath, $commonSuffix )
    {
        $sides = array();
        foreach ( (array)$dirList as $dir )
            $sides[self::classFor( $commonPath . '/' . $dir . '/x' )][] = $dir;
        foreach ( $sides as $class => $dirs )
            self::sideHandler( $class )->fileDeleteByDirList( $dirs, $commonPath, $commonSuffix );
    }

    public function fileDelete( $path, $fnamePart = false )
    {
        foreach ( self::handlersForPattern( $path, true ) as $handler )
            $handler->fileDelete( $path, $fnamePart );
    }

    public function fileDeleteLocal( $path )
    {
        return self::handlerFor( $path )->fileDeleteLocal( $path );
    }

    public function fileExists( $path )
    {
        return self::handlerFor( $path )->fileExists( $path );
    }

    public function fileCopy( $srcPath, $dstPath )
    {
        $src = self::classFor( $srcPath );
        $dst = self::classFor( $dstPath );
        if ( $src === $dst )
            return self::sideHandler( $src )->fileCopy( $srcPath, $dstPath );
        $contents = self::sideHandler( $src )->fileFetchContents( $srcPath );
        if ( $contents === false || $contents === null )
            return false;
        return self::sideHandler( $dst )->fileStoreContents( $dstPath, $contents );
    }

    public function fileLinkCopy( $srcPath, $dstPath, $symLink )
    {
        $src = self::classFor( $srcPath );
        if ( $src === self::classFor( $dstPath ) )
            return self::sideHandler( $src )->fileLinkCopy( $srcPath, $dstPath, $symLink );
        return $this->fileCopy( $srcPath, $dstPath );
    }

    public function fileMove( $srcPath, $dstPath )
    {
        $src = self::classFor( $srcPath );
        if ( $src === self::classFor( $dstPath ) )
            return self::sideHandler( $src )->fileMove( $srcPath, $dstPath );
        $result = $this->fileCopy( $srcPath, $dstPath );
        if ( $result !== false )
            self::sideHandler( $src )->fileDelete( $srcPath );
        return $result;
    }

    /**
     * The handlers a pattern (a wildcard, or a path prefix with $prefix) can reach.
     *
     * @return eZClusterFileHandlerInterface[]
     */
    protected static function handlersForPattern( $pattern, $prefix = false )
    {
        $path = self::normalize( $pattern );
        $cut = strcspn( $path, '*?[{' );
        if ( $cut === strlen( $path ) && !$prefix )
            return array( self::handlerFor( $path ) );
        // only the folders of the fixed part decide
        $dir = $cut === strlen( $path ) ? $path : substr( $path, 0, (int)strrpos( substr( $path, 0, $cut ), '/' ) );
        if ( self::isCachePath( $dir . '/x' ) )
            return array( self::sideHandler( self::settings()['cache'] ) );
        if ( self::reachesCache( $dir ) )
            return array_values( self::bothSides() );
        return array( self::sideHandler( self::settings()['storage'] ) );
    }

    /** @return bool whether a folder is above (or is) a cache directory */
    protected static function reachesCache( $dir )
    {
        $dir = self::normalize( $dir );
        if ( $dir === '' || $dir === 'var' || preg_match( '#^var/[^/]+$#', $dir ) )
            return true;
        $cacheDirectory = self::normalize( eZSys::cacheDirectory() );
        return $cacheDirectory !== '' && strpos( $cacheDirectory . '/', $dir . '/' ) === 0;
    }

    public function getFileList( $scopes = false, $excludeScopes = false )
    {
        $list = array();
        foreach ( self::bothSides() as $handler )
        {
            $files = $handler->getFileList( $scopes, $excludeScopes );
            if ( is_array( $files ) )
                $list = array_merge( $list, $files );
        }
        return $list ?: false;
    }

    public function purge( $printCallback = false, $microsleep = false, $max = false, $expiry = false )
    {
        if ( $this->handler !== null )
            return $this->handler->purge( $printCallback, $microsleep, $max, $expiry );
        foreach ( self::bothSides() as $handler )
            $handler->purge( $printCallback, $microsleep, $max, $expiry );
    }

    public function applyServerUri( $filePath )
    {
        return self::handlerFor( $filePath )->applyServerUri( $filePath );
    }

    public static function isFileExpired( $fname, $mtime, $expiry, $curtime, $ttl )
    {
        $class = self::classFor( $fname );
        return $class::isFileExpired( $fname, $mtime, $expiry, $curtime, $ttl );
    }

    public function requiresClusterizing()
    {
        $settings = self::settings();
        $class = $settings['storage'];
        return self::sideHandler( $class )->requiresClusterizing();
    }

    public function requiresPurge()
    {
        if ( $this->handler !== null )
            return $this->handler->requiresPurge();
        foreach ( self::bothSides() as $handler )
        {
            if ( $handler->requiresPurge() )
                return true;
        }
        return false;
    }

    public function hasStaleCacheSupport()
    {
        if ( $this->handler !== null )
            return $this->handler->hasStaleCacheSupport();
        return self::sideHandler( self::settings()['cache'] )->hasStaleCacheSupport();
    }

    // ---- methods of an instance with a path ----

    public function storeContents( $contents, $scope = false, $datatype = false, $storeLocally = false )
    {
        return $this->own()->storeContents( $contents, $scope, $datatype, $storeLocally );
    }

    public function processCache( $retrieveCallback, $generateCallback = null, $ttl = null, $expiry = null, $extraData = null )
    {
        return $this->own()->processCache( $retrieveCallback, $generateCallback, $ttl, $expiry, $extraData );
    }

    public function isExpired( $expiry, $curtime, $ttl )
    {
        return $this->own()->isExpired( $expiry, $curtime, $ttl );
    }

    public function isLocalFileExpired( $expiry, $curtime, $ttl )
    {
        return $this->own()->isLocalFileExpired( $expiry, $curtime, $ttl );
    }

    public function isDBFileExpired( $expiry, $curtime, $ttl )
    {
        return $this->own()->isDBFileExpired( $expiry, $curtime, $ttl );
    }

    public function processFile( $callback, $expiry = false, $extraData = null )
    {
        return $this->own()->processFile( $callback, $expiry, $extraData );
    }

    public function fetchUnique()
    {
        return $this->own()->fetchUnique();
    }

    function fetch( $noLocalCache = false )
    {
        return $this->own()->fetch( $noLocalCache );
    }

    public function fetchContents()
    {
        return $this->own()->fetchContents();
    }

    public function loadMetaData( $force = false )
    {
        return $this->own()->loadMetaData( $force );
    }

    public function stat()
    {
        return $this->own()->stat();
    }

    public function size()
    {
        return $this->own()->size();
    }

    public function mtime()
    {
        return $this->own()->mtime();
    }

    public function dataType()
    {
        return $this->own()->dataType();
    }

    public function name()
    {
        return $this->handler !== null ? $this->handler->name() : $this->filePath;
    }

    public function delete()
    {
        return $this->own()->delete();
    }

    public function deleteLocal()
    {
        return $this->own()->deleteLocal();
    }

    public function exists()
    {
        return $this->own()->exists();
    }

    public function passthrough()
    {
        return $this->own()->passthrough();
    }

    /** A move across the boundary copies the contents to the other side and deletes the original */
    public function move( $dstPath )
    {
        $handler = $this->own();
        if ( get_class( $handler ) === self::classFor( $dstPath ) )
            return $handler->move( $dstPath );
        $result = $this->fileMove( $this->filePath, $dstPath );
        $this->filePath = $dstPath;
        $this->handler = self::handlerFor( $dstPath, $dstPath );
        return $result;
    }

    public function storeCache( $fileData )
    {
        return $this->own()->storeCache( $fileData );
    }

    public function startCacheGeneration()
    {
        return $this->own()->startCacheGeneration();
    }

    public function endCacheGeneration( $rename = true )
    {
        return $this->own()->endCacheGeneration( $rename );
    }

    public function abortCacheGeneration()
    {
        return $this->own()->abortCacheGeneration();
    }

    public function checkCacheGenerationTimeout()
    {
        return $this->own()->checkCacheGenerationTimeout();
    }

    /** Other public methods of the inner handler (e.g. a handler's own extras) */
    public function __call( $method, $arguments )
    {
        return call_user_func_array( array( $this->own(), $method ), $arguments );
    }

    /** Properties some callers read off the handler (filePath, metaData) */
    public function __get( $name )
    {
        if ( $this->handler !== null )
            return $this->handler->$name;
        return null;
    }

    public function __isset( $name )
    {
        return $this->handler !== null && isset( $this->handler->$name );
    }
}
