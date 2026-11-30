<?php
/**
 * File containing the ezjscCacheManager class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 */

class ezjscCacheManager
{
    /** The directories of the packed files below the cache item's path */
    const DIRECTORIES = array( 'javascript', 'stylesheets' );

    /** ezjscore.ini [Packer] ClearGracePeriod when it is not set: one day */
    const DEFAULT_GRACE_PERIOD = 86400;

    /**
     * Expires the ezjscore public cache folder (cache id ezjscore-packer).
     *
     * Only packed files older than ezjscore.ini [Packer] ClearGracePeriod are deleted: a page cached shortly
     * before the clear -- on this server, or on another node of a cluster that shares the storage -- still
     * finds the files it names. 0 deletes every packed file, as before.
     *
     * @param array $cacheItem
     * @return bool false when a packed file or directory that was to go could not be removed
     *              (eZCache::clearItem() reports the clear as failed)
     */
    public static function clearCache( array $cacheItem )
    {
        $path = eZSys::cacheDirectory() . '/' . $cacheItem['path'];
        $fileHandler = eZClusterFileHandler::instance();
        $grace = self::gracePeriod();
        if ( $grace > 0 )
        {
            $cutoff = time() - $grace;
            if ( $fileHandler instanceof eZFSFileHandler )
            {
                $result = self::clearLocalOlderThan( $path, self::DIRECTORIES, $cutoff );
                foreach ( $result['failed'] as $file )
                    eZDebug::writeError( "Packed file not cleared: $file", __METHOD__ );
                return !$result['failed'];
            }
            if ( self::clearClusteredOlderThan( $fileHandler, $path, self::DIRECTORIES, $cutoff ) !== false )
                return true;
            // a handler that cannot list its files: every file goes, as without a grace period
            eZDebug::writeWarning( get_class( $fileHandler ) . ' cannot list files, so the packed files were cleared without the grace period', __METHOD__ );
        }

        // On the local file system renamed aside first, like the kernel's caches;
        // site.ini [FileSettings] RenameBeforeDelete=disabled deletes as before
        if ( $fileHandler instanceof eZFSFileHandler && eZCacheTrash::isEnabled() )
        {
            $success = true;
            foreach ( self::DIRECTORIES as $dir )
            {
                if ( is_dir( $path . '/' . $dir ) && eZCache::removeDirectory( $path . '/' . $dir ) === false )
                    $success = false;
            }
            return $success;
        }
        $fileHandler->fileDeleteByDirList( self::DIRECTORIES, $path, '' );
        return true;
    }

    /**
     * ezjscore.ini [Packer] ClearGracePeriod: seconds, 0 or more; the default when it is not set or not a number.
     *
     * @return int
     */
    public static function gracePeriod()
    {
        $ini = eZINI::instance( 'ezjscore.ini' );
        if ( !$ini->hasVariable( 'Packer', 'ClearGracePeriod' ) )
            return self::DEFAULT_GRACE_PERIOD;
        $value = trim( (string)$ini->variable( 'Packer', 'ClearGracePeriod' ) );
        if ( $value === '' || !is_numeric( $value ) )
            return self::DEFAULT_GRACE_PERIOD;
        return max( 0, (int)$value );
    }

    /**
     * Deletes the files below $path/<dir> (each of $dirList) last modified before $cutoff, on the local file system.
     *
     * @param string $path
     * @param array $dirList
     * @param int $cutoff a timestamp: files modified at it or later are kept
     * @return array removed, kept (counts), failed (the paths of old files that could not be deleted)
     */
    public static function clearLocalOlderThan( $path, array $dirList, $cutoff )
    {
        $result = array( 'removed' => 0, 'kept' => 0, 'failed' => array() );
        foreach ( $dirList as $dir )
        {
            $dirPath = rtrim( $path, '/' ) . '/' . $dir;
            if ( !is_dir( $dirPath ) )
                continue;
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator( $dirPath, FilesystemIterator::SKIP_DOTS ),
                RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD );
            foreach ( $files as $file )
            {
                if ( !$file->isFile() )
                    continue;
                if ( (int)$file->getMTime() >= $cutoff )
                {
                    $result['kept']++;
                    continue;
                }
                if ( @unlink( $file->getPathname() ) || !file_exists( $file->getPathname() ) )
                    $result['removed']++;
                else
                    $result['failed'][] = $file->getPathname();
            }
        }
        return $result;
    }

    /**
     * Deletes the files below $path/<dir> (each of $dirList) last modified before $cutoff, through a cluster
     * file handler (DFS): the files are listed by path, each one's time is read from its metadata, and only the
     * old ones are deleted, for every node at once.
     *
     * @param eZClusterFileHandlerInterface $fileHandler
     * @param string $path
     * @param array $dirList
     * @param int $cutoff a timestamp: files modified at it or later are kept
     * @param callable|null $open returns the handler of one file (default eZClusterFileHandler::instance())
     * @return array|false removed, kept (counts); false when the handler cannot list files
     */
    public static function clearClusteredOlderThan( $fileHandler, $path, array $dirList, $cutoff, $open = null )
    {
        if ( $open === null )
        {
            $open = function ( $name ) {
                return eZClusterFileHandler::instance( $name );
            };
        }
        $result = array( 'removed' => 0, 'kept' => 0 );
        foreach ( $dirList as $dir )
        {
            $prefix = rtrim( $path, '/' ) . '/' . $dir . '/';
            $names = $fileHandler->getFileList( false, false, false, $prefix );
            if ( !is_array( $names ) )
                return false;
            foreach ( array_unique( $names ) as $name )
            {
                $name = (string)$name;
                // the path filter is a prefix match (LIKE 'prefix%', where _ matches any character): only what
                // really is below the directory
                if ( strpos( $name, $prefix ) !== 0 )
                    continue;
                $mtime = (int)call_user_func( $open, $name )->mtime();
                // an mtime of 0 or below is a file the cluster has already deleted (expired)
                if ( $mtime <= 0 )
                    continue;
                if ( $mtime >= $cutoff )
                {
                    $result['kept']++;
                    continue;
                }
                $fileHandler->fileDelete( $name );
                $result['removed']++;
            }
        }
        return $result;
    }
}
