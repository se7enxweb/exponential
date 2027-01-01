<?php
/**
 * File containing the expPlatformChanges class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Notices that an Exponential Platform using the same database has changed content, and expires the caches that show it
 * (site.ini [ContentSettings] SharedWithPlatform, disabled by default: then no query and no file access).
 *
 * The Platform writes a new random text into the row exp-platform-changes of ezsite_data after every change. A text
 * other than the last one seen means "something changed"; nothing else is read into it. Nothing is written to the
 * database here.
 *
 * The row is read at most once in INTERVAL seconds per server, var directory and database: a small file beside
 * expiry.php holds the time of the next look and a checksum of the last text. The time is in the file and not the
 * file's own: only its owner may set that, and web servers of two users can share a var directory. The class keeps no
 * state about a request, so every request of a persistent worker (Velocity) looks at the file again.
 *
 * @package kernel
 */
class expPlatformChanges
{
    /** The row of ezsite_data the Platform writes */
    const NAME = 'exp-platform-changes';

    /** Seconds between two looks at the row */
    const INTERVAL = 2;

    /** Seconds until the next look after an error */
    const RETRY = 10;

    /** @var bool an unwritable file was logged by this process (once, or the log fills up) */
    private static $logged = false;

    /** @return bool */
    public static function enabled()
    {
        $ini = eZINI::instance();
        return $ini->hasVariable( 'ContentSettings', 'SharedWithPlatform' )
               && $ini->variable( 'ContentSettings', 'SharedWithPlatform' ) === 'enabled';
    }

    /**
     * Expires the caches when the Platform has changed something since the last look. Called at the start of a request,
     * before a cache is used, and by the cronjob part platformchanges. Never throws: an error is logged, the page is
     * shown, and the next look is RETRY seconds later.
     *
     * @param string $reader '' for the pages; another reader (the cronjob part) remembers the last text for itself,
     *        or it would miss what a page has noticed before
     * @param callable|null $after runs after the caches were expired and before the text is remembered: when it is
     *        interrupted, everything is done again
     * @return bool whether the caches were expired
     */
    public static function check( $reader = '', $after = null )
    {
        if ( !self::enabled() )
            return false;
        $file = self::filePath( $reader );
        $seen = self::parse( @file_get_contents( $file ) );
        if ( !self::isDue( $seen, microtime( true ) ) )
            return false;

        $handle = self::open( $file );
        if ( $handle === false )
        {
            // expiry.php is in the same directory: nothing could be expired either
            if ( !self::$logged )
                eZDebug::writeError( "$file cannot be written: changes made in the Platform are not noticed", __METHOD__ );
            self::$logged = true;
            return false;
        }
        // Another process is looking: go on. A file system without locks is used without one
        $busy = 0;
        if ( !flock( $handle, LOCK_EX | LOCK_NB, $busy ) && $busy )
        {
            fclose( $handle );
            return false;
        }

        $expired = false;
        try
        {
            $seen = self::parse( stream_get_contents( $handle ) );
            if ( self::isDue( $seen, microtime( true ) ) )
            {
                $next = self::RETRY;
                $checksum = $seen['checksum'];
                try
                {
                    $value = self::value();
                    if ( $value === false )
                        eZDebug::writeError( 'The row ' . self::NAME . ' of ezsite_data cannot be read', __METHOD__ );
                    else
                    {
                        if ( md5( $value ) !== $checksum )
                        {
                            self::expire();
                            $expired = true;
                            if ( $after !== null )
                                call_user_func( $after );
                            // only now: what was interrupted before is done again, never missed
                            $checksum = md5( $value );
                        }
                        $next = self::INTERVAL;
                    }
                }
                catch ( Throwable $e )
                {
                    eZDebug::writeError( 'Changes made in the Platform: ' . $e->getMessage(), __METHOD__ );
                }
                // one write of always the same length: a process reading without the lock never finds half of it
                rewind( $handle );
                fwrite( $handle, sprintf( "%015.3F %s\n", microtime( true ) + $next, $checksum ) );
                fflush( $handle );
            }
        }
        finally
        {
            flock( $handle, LOCK_UN );
            fclose( $handle );
        }
        return $expired;
    }

    /**
     * The file of a reader: beside expiry.php, one for each database, because siteaccesses with one var directory can
     * use different databases.
     *
     * @param string $reader
     * @return string
     */
    public static function filePath( $reader = '' )
    {
        $ini = eZINI::instance();
        $database = array();
        foreach ( array( 'DatabaseImplementation', 'Server', 'Port', 'Socket', 'Database' ) as $name )
            $database[] = $ini->hasVariable( 'DatabaseSettings', $name ) ? (string)$ini->variable( 'DatabaseSettings', $name ) : '';
        return dirname( eZExpiryHandler::filePath() ) . '/platform-changes-' . substr( md5( implode( "\0", $database ) ), 0, 12 )
               . ( $reader === '' ? '' : '-' . $reader ) . '.txt';
    }

    /**
     * Expires every cache that shows content, its classes, languages, states, addresses or permissions. Only expiry
     * times and generations are set; two small files without a usable expiry, the list of languages and the index of the
     * URL wildcards, are removed.
     */
    public static function expire()
    {
        // first, or a new page would be built from old rows
        if ( eZDBQueryCache::enabled() )
            eZDBQueryCache::clearAll( false );
        eZContentLanguage::expireCache();
        eZURLWildcard::expireCache();
        eZContentClass::expireCache();

        // a page or user record that is being built from old data now is not stored
        eZExpiryHandler::increment( 'content-view-cache-sequence' );
        eZExpiryHandler::increment( 'user-info-cache-sequence' );
        // one second ahead: also what was stored within this second is expired
        $time = time() + 1;
        $handler = eZExpiryHandler::instance();
        foreach ( array( 'content-view-cache', 'template-block-cache', 'global-template-block-cache', 'content-tree-menu',
                         'class-identifier-cache', 'sort-key-cache', 'user-info-cache', 'state-limitations' ) as $key )
            $handler->setTimestamp( $key, $time );
        $handler->store();

        ezpHttpCacheListener::purgeAll();
        expGraphQLResponseCache::expireIfAvailable();
    }

    /**
     * Clears what answers in front of Exponential: proxies and page caches of extensions, Velocity's response cache and
     * the static pages. For the cronjob part, after expire().
     *
     * @return string[] what was done
     */
    public static function clearFront()
    {
        ezpEvent::getInstance()->notify( 'content/cache/all' );
        eZCache::notifyCacheItemCleared( 'content' );
        $done = array();
        $velocity = expCacheManager::velocityCacheStatus();
        if ( $velocity['ok'] && is_dir( $velocity['data']['dir'] ) )
        {
            $result = expCacheManager::clearVelocityCache();
            $done[] = $result['message'];
        }
        if ( eZINI::instance()->variable( 'ContentSettings', 'StaticCache' ) === 'enabled' )
        {
            $result = expCacheManager::clearStaticCache();
            $done[] = $result['message'];
        }
        return $done;
    }

    /**
     * The text of the row, '' without a row. Read past the SQL query cache, on the connection that reads the content.
     *
     * @return string|false false when it cannot be read
     */
    private static function value()
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT value FROM ezsite_data WHERE name = '" . self::NAME . "'", array( 'query_cache' => false ) );
        if ( !is_array( $rows ) )
            return false;
        return isset( $rows[0]['value'] ) ? (string)$rows[0]['value'] : '';
    }

    /** @return array next (time of the next look) and checksum; a missing or damaged file is due, with nothing seen */
    private static function parse( $content )
    {
        if ( !is_string( $content ) || !preg_match( '/\A(\d{11}\.\d{3}) ([0-9a-f]{32}|-{32})\n\z/', $content, $match ) )
            return array( 'next' => 0.0, 'checksum' => str_repeat( '-', 32 ) );
        return array( 'next' => (float)$match[1], 'checksum' => $match[2] );
    }

    /** A time more than a minute ahead is from a clock that was set back since */
    private static function isDue( array $seen, $now )
    {
        return $seen['next'] <= $now || $seen['next'] > $now + 60;
    }

    /**
     * Opens the file for reading and writing, made when it is missing. One of another user that cannot be written is
     * replaced, when the directory allows it.
     *
     * @param string $file
     * @return resource|false
     */
    private static function open( $file )
    {
        $existed = is_file( $file );
        $handle = @fopen( $file, 'c+' );
        if ( $handle === false )
        {
            if ( !is_dir( dirname( $file ) ) )
                eZDir::mkdir( dirname( $file ), false, true );
            $new = $file . '.' . getmypid() . '.tmp';
            if ( @file_put_contents( $new, (string)@file_get_contents( $file ) ) === false )
                return false;
            if ( !@rename( $new, $file ) )
            {
                @unlink( $new );
                return false;
            }
            $existed = false;
            $handle = @fopen( $file, 'c+' );
        }
        if ( $handle !== false && !$existed )
        {
            @chmod( $file, eZFile::fileMode( octdec( eZINI::instance()->variable( 'FileSettings', 'StorageFilePermissions' ) ) ) );
            // made by root: given to the user the directory belongs to
            $owner = function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 ? @stat( dirname( $file ) ) : false;
            if ( $owner && $owner['uid'] !== 0 )
            {
                @chown( $file, $owner['uid'] );
                @chgrp( $file, $owner['gid'] );
            }
        }
        return $handle;
    }
}
?>
