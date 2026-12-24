<?php
/**
 * File containing the expCacheStoreGuard class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Decides whether what a request generated may be kept in a cache, and what is shown instead of output rendered from
 * a failing database.
 *
 * A page rendered while the database fails (expDegradedRender: a statement that timed out, a lost connection) may
 * miss parts: a fetch that failed returns an empty list and the template goes on, so a menu block renders without
 * its items. Kept in the cache, that output would be served for the whole lifetime of the entry (a day for a
 * cache-block with expiry=86400) after the database is healthy again. The cache code therefore asks:
 *
 * - allowStore(): whether the data may be stored. Not while the request is degraded (site.ini
 *   [DegradedRenderSettings] StoreOnDatabaseError=disabled, the default), and not for a cache-block whose output is
 *   empty or only whitespace when RefuseEmptyCacheBlock=enabled. A warning names the cache file and the reason.
 *   Asked by the cluster file handlers' storeCache() (eZFSFileHandler, eZDFSFileHandler, and through them the
 *   cache-block, the content view cache and every other processCache() user) and by the shared view cache.
 * - staleCopy(): stale-if-error. When the request is degraded and the previous copy of the entry is still on disk,
 *   expired at most StaleIfError seconds ago (86400 by default, 0 turns it off), that copy is shown instead of the
 *   output just rendered. It stays in the cache as it was: the next healthy request generates and stores a new one.
 *
 * @since 6.0.15
 * @package kernel
 */
class expCacheStoreGuard
{
    /** The default of [DegradedRenderSettings] StaleIfError, in seconds. */
    const DEFAULT_STALE_IF_ERROR = 86400;

    /** @var array|null settings set by the tests (name => value), null: site.ini */
    protected static $settings = null;

    /** @var array cache path => true: the paths a warning was written for in this request */
    protected static $warned = array();

    /**
     * Whether $data generated for the cache file $path may be stored.
     *
     * @param string $path the cache file
     * @param string|false $scope the scope of the data ('template-block', 'viewcache', ...)
     * @param mixed $data what would be stored (the binary data, or the content)
     * @return bool
     */
    public static function allowStore( $path, $scope, $data )
    {
        if ( self::degraded() && !self::flag( 'StoreOnDatabaseError', false ) )
        {
            self::warn( $path, 'it was rendered while the database failed the request (' . expDegradedRender::summary() . ')' );
            return false;
        }
        if ( $scope === 'template-block' && self::flag( 'RefuseEmptyCacheBlock', false ) && self::isBlank( $data ) )
        {
            self::warn( $path, 'the cache-block rendered nothing but whitespace ([DegradedRenderSettings] RefuseEmptyCacheBlock)' );
            return false;
        }
        return true;
    }

    /**
     * Whether the current request renders from a failing database.
     *
     * @return bool
     */
    public static function degraded()
    {
        return class_exists( 'expDegradedRender' ) && expDegradedRender::isDegraded();
    }

    /**
     * Whether the output of a cache-block is empty or only whitespace. A block kept with its {cache_until()}
     * expiry (expCacheUntil::wrapBlock()) is judged by its text.
     *
     * @param mixed $data
     * @return bool
     */
    public static function isBlank( $data )
    {
        if ( $data === null || $data === false )
            return true;
        if ( !is_string( $data ) )
            return false;
        if ( class_exists( 'expCacheUntil' ) && strncmp( $data, expCacheUntil::BLOCK_MARK, strlen( expCacheUntil::BLOCK_MARK ) ) === 0 )
        {
            $end = strpos( $data, "\0", strlen( expCacheUntil::BLOCK_MARK ) );
            $data = $end === false ? '' : substr( $data, $end + 1 );
        }
        return trim( $data ) === '';
    }

    /**
     * The seconds an expired copy may still be shown while the database fails ([DegradedRenderSettings]
     * StaleIfError); 0 when it never is.
     *
     * @return int
     */
    public static function staleIfErrorTime()
    {
        $value = self::setting( 'StaleIfError', self::DEFAULT_STALE_IF_ERROR );
        return is_numeric( $value ) ? max( 0, (int)$value ) : self::DEFAULT_STALE_IF_ERROR;
    }

    /**
     * Stale-if-error: the previous copy of the cache file of $handler, read by $retrieveCallback, when the request is
     * degraded and the copy expired at most staleIfErrorTime() seconds ago (by its $ttl or by the $expiry timestamp
     * of a cache clear); null otherwise (healthy request, no copy, too old, or the callback refuses it).
     *
     * Only the local file is read: while the database fails, the cluster's metadata cannot be trusted either.
     *
     * @param eZClusterFileHandlerInterface $handler
     * @param callable|null $retrieveCallback as for processCache(): ( path, mtime[, extraData] )
     * @param int|null $ttl the entry's lifetime in seconds, null or negative: none
     * @param int|null $expiry the global expiry timestamp, null or negative: none
     * @param mixed $extraData
     * @return mixed|null
     */
    public static function staleCopy( $handler, $retrieveCallback, $ttl = null, $expiry = null, $extraData = null )
    {
        if ( $retrieveCallback === null || $retrieveCallback === false || !self::degraded() )
            return null;
        $window = self::staleIfErrorTime();
        if ( $window <= 0 || !is_object( $handler ) || !method_exists( $handler, 'name' ) )
            return null;
        $path = $handler->name();
        if ( !is_string( $path ) || $path === '' )
            return null;
        clearstatcache( true, $path );
        $mtime = is_file( $path ) ? @filemtime( $path ) : false;
        if ( !self::usableStaleTime( $mtime, $ttl, $expiry, $window, time() ) )
            return null;

        $args = array( $path, $mtime );
        if ( $extraData !== null )
            $args[] = $extraData;
        try
        {
            $data = call_user_func_array( $retrieveCallback, $args );
        }
        catch ( Throwable $e )
        {
            return null;
        }
        if ( $data === null || $data === false || $data instanceof eZClusterFileFailure )
            return null;
        eZDebug::writeWarning( "Shown the copy of $path from " . date( 'c', $mtime ) . ' instead of the output rendered while the database failed (' .
                               expDegradedRender::summary() . ')', __METHOD__ );
        return $data;
    }

    /**
     * Whether a copy stored at $mtime expired at most $window seconds before $now.
     *
     * @param int|false $mtime
     * @param int|null $ttl
     * @param int|null $expiry
     * @param int $window
     * @param int $now
     * @return bool
     */
    public static function usableStaleTime( $mtime, $ttl, $expiry, $window, $now )
    {
        // no file, or one the FS handler marked expired (eZFSFileHandler::EXPIRY_TIMESTAMP) or the DFS handler deleted
        if ( !is_int( $mtime ) || $mtime <= 0 )
            return false;
        if ( class_exists( 'eZFSFileHandler' ) && $mtime == eZFSFileHandler::EXPIRY_TIMESTAMP )
            return false;
        if ( $ttl !== null && $ttl >= 0 && $mtime + $ttl + $window < $now )
            return false;
        if ( $expiry !== null && $expiry >= 0 && $mtime < $expiry - $window )
            return false;
        return true;
    }

    /**
     * Settings for the tests: name => value, null to read site.ini again. Also forgets the warnings written.
     *
     * @param array|null $settings
     */
    public static function setSettings( $settings )
    {
        self::$settings = $settings;
        self::$warned = array();
    }

    /**
     * Forgets the database errors and the warnings of the request before (reset hook 'degradedrender').
     */
    public static function resetRequest()
    {
        self::$warned = array();
        if ( class_exists( 'expDegradedRender' ) )
            expDegradedRender::reset();
    }

    protected static function warn( $path, $why )
    {
        if ( isset( self::$warned[$path] ) )
            return;
        self::$warned[$path] = true;
        eZDebug::writeWarning( "Not stored in the cache: $path, because $why", __CLASS__ );
    }

    protected static function flag( $name, $default )
    {
        $value = self::setting( $name, null );
        if ( $value === null )
            return $default;
        return $value === true || $value === 'enabled' || $value === 'true' || $value === '1';
    }

    protected static function setting( $name, $default )
    {
        if ( self::$settings !== null )
            return array_key_exists( $name, self::$settings ) ? self::$settings[$name] : $default;
        try
        {
            $ini = eZINI::instance();
            if ( $ini->hasVariable( 'DegradedRenderSettings', $name ) )
                return $ini->variable( 'DegradedRenderSettings', $name );
        }
        catch ( Throwable $e )
        {
        }
        return $default;
    }
}
