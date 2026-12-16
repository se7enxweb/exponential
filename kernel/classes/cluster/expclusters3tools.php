<?php
/**
 * File containing the expClusterS3Tools class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The work of exp:cluster:s3:check and exp:cluster:s3:migrate, apart from the terminal: the configuration and access
 * check of the S3 DFS backend, the orphan report (objects without a metadata row) and the copy of an existing DFS
 * share into the bucket. Each step reports to a callback ($report( $status, $text ), status PASS, FAIL, WARN, INFO,
 * SKIP), so the commands and the tests share one code path. Guide: doc/eng-us/features/6.0/dfs-s3-backend.md.
 * Redmine #16915.
 *
 * @since 6.0.15
 * @package kernel
 */
class expClusterS3Tools
{
    /** Key folder below the prefix for the check's test objects */
    const CHECK_FOLDER = '.exp-check';

    /** Metadata rows per page while migrating */
    const PAGE = 500;

    /** @var expDFSFileHandlerS3Backend */
    protected $backend;

    /** @var callable */
    protected $report;

    /**
     * @param expDFSFileHandlerS3Backend $backend
     * @param callable|null $report function( $status, $text )
     */
    public function __construct( expDFSFileHandlerS3Backend $backend, $report = null )
    {
        $this->backend = $backend;
        $this->report = $report ?: function ( $status, $text ) {};
    }

    /**
     * Checks the settings without a request; the problems in plain words.
     *
     * @param array $settings of expDFSFileHandlerS3Backend::settings()
     * @return string[]
     */
    public static function settingsProblems( array $settings )
    {
        return expDFSFileHandlerS3Backend::settingsProblems( $settings );
    }

    /**
     * The access check: the bucket exists and a test object can be written, read, listed and deleted. Removes its
     * test object in every case.
     *
     * @return bool every step passed
     */
    public function checkAccess()
    {
        $client = $this->backend->client();
        $settings = $this->backend->getSettings();
        $bucket = $this->backend->bucket();
        try
        {
            $client->headBucket( array( 'Bucket' => $bucket ) );
            $this->say( 'PASS', "The bucket '$bucket' exists and can be reached (region {$settings['Region']})." );
        }
        catch ( Exception $e )
        {
            $code = expDFSFileHandlerS3Backend::errorCode( $e );
            $status = expDFSFileHandlerS3Backend::statusCode( $e );
            if ( $code === 'NoSuchBucket' || $status === 404 )
                $this->say( 'FAIL', "The bucket '$bucket' does not exist in region {$settings['Region']}." );
            elseif ( $status === 403 )
                $this->say( 'FAIL', "Access to the bucket '$bucket' is denied (region {$settings['Region']}): the credentials or the bucket policy do not allow it." );
            else
                $this->say( 'FAIL', "The bucket '$bucket' cannot be reached (region {$settings['Region']}): " . ( $code ?: get_class( $e ) ) . '.' );
            return false;
        }

        $path = self::CHECK_FOLDER . '/' . date( 'Ymd-His' ) . '-' . bin2hex( random_bytes( 4 ) ) . '.txt';
        $content = "Exponential S3 check\0" . random_bytes( 32 );
        $ok = true;
        if ( $this->backend->createFileOnDFS( $path, $content ) )
            $this->say( 'PASS', "Wrote the test object " . $this->backend->key( $path ) . '.' );
        else
            return $this->fail( 'Cannot write a test object; see the error log for the S3 error code.' );

        if ( $this->backend->getContents( $path ) === $content )
            $this->say( 'PASS', 'Read the test object back, byte for byte.' );
        else
            $ok = $this->fail( 'The test object read back differs or cannot be read.' );

        $size = $this->backend->getDfsFileSize( $path );
        if ( $size === strlen( $content ) )
            $this->say( 'PASS', 'The size of the test object is right.' );
        else
            $ok = $this->fail( 'The size of the test object is wrong: ' . var_export( $size, true ) . '.' );

        $listed = false;
        foreach ( $this->backend->getFilesList( self::CHECK_FOLDER ) as $listedPath )
        {
            if ( $listedPath === $path )
            {
                $listed = true;
                break;
            }
        }
        if ( $listed )
            $this->say( 'PASS', 'Listed the test object.' );
        else
            $ok = $this->fail( 'The test object is not listed.' );

        if ( $this->backend->delete( $path ) && !$this->backend->existsOnDFS( $path ) )
            $this->say( 'PASS', 'Deleted the test object.' );
        else
            $ok = $this->fail( 'Cannot delete the test object ' . $this->backend->key( $path ) . '.' );
        return $ok;
    }

    /**
     * The objects below the prefix that the metadata does not know.
     *
     * @param callable $known function( $path ): bool, whether the metadata has a row for $path
     * @param int $limit stop after this many orphans (0: no limit)
     * @return string[] DFS paths
     */
    public function orphans( $known, $limit = 0 )
    {
        $orphans = array();
        foreach ( $this->backend->getFilesList( '' ) as $path )
        {
            if ( strpos( $path, self::CHECK_FOLDER . '/' ) === 0 )
                continue;
            if ( call_user_func( $known, $path ) )
                continue;
            $orphans[] = $path;
            if ( $limit > 0 && count( $orphans ) >= $limit )
                break;
        }
        return $orphans;
    }

    /**
     * Deletes the listed orphans.
     *
     * @param string[] $paths
     * @return bool
     */
    public function deleteOrphans( array $paths )
    {
        if ( !$paths )
            return true;
        return $this->backend->delete( $paths );
    }

    /**
     * Copies the files the metadata lists from a mount point (the old NFS share or local directory) into the bucket.
     * A file already in the bucket with the same size is skipped, so an interrupted run is resumed by running it
     * again. A file missing on the mount is reported and counted as failed.
     *
     * @param string $mount the share, the old MountPointPath
     * @param callable $page function( $offset, $limit ): string[]|false, a page of the metadata's file names
     * @param bool $dryRun only report what would be copied
     * @return array counts: copied, skipped, failed, missing, total
     */
    public function migrate( $mount, $page, $dryRun = false )
    {
        $mount = rtrim( $mount, '/' );
        $counts = array( 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'missing' => 0, 'total' => 0 );
        $offset = 0;
        do
        {
            $names = call_user_func( $page, $offset, self::PAGE );
            if ( !is_array( $names ) )
                $names = array();
            foreach ( $names as $name )
            {
                $counts['total']++;
                $source = $mount . '/' . ltrim( $name, '/' );
                clearstatcache( true, $source );
                if ( !is_file( $source ) )
                {
                    $counts['missing']++;
                    $this->say( 'FAIL', "missing on the mount: $name" );
                    continue;
                }
                $size = filesize( $source );
                $existing = $this->backend->getDfsFileSize( $name );
                if ( $existing !== false && (int)$existing === (int)$size )
                {
                    $counts['skipped']++;
                    continue;
                }
                if ( $dryRun )
                {
                    $counts['copied']++;
                    $this->say( 'INFO', "would copy: $name ($size bytes)" );
                    continue;
                }
                if ( $this->backend->copyToDFS( $source, $name ) )
                {
                    $counts['copied']++;
                    $this->say( 'PASS', "copied: $name" );
                }
                else
                {
                    $counts['failed']++;
                    $this->say( 'FAIL', "cannot copy: $name" );
                }
            }
            $offset += self::PAGE;
        }
        while ( count( $names ) >= self::PAGE );
        return $counts;
    }

    /**
     * The metadata backend of file.ini [eZDFSClusteringSettings] DBBackend, connected.
     *
     * @return object
     * @throws RuntimeException when the installation is not a DFS cluster
     */
    public static function metadataBackend()
    {
        $ini = eZINI::instance( 'file.ini' );
        $handler = $ini->variable( 'ClusteringSettings', 'FileHandler' );
        // behind the dispatching handler (caches in a cache store) the stored files are the DFS's
        if ( strcasecmp( $handler, 'expDispatchClusterFileHandler' ) === 0 && $ini->hasVariable( 'DispatchClusteringSettings', 'StorageHandler' ) )
            $handler = $ini->variable( 'DispatchClusteringSettings', 'StorageHandler' );
        if ( strcasecmp( $handler, 'eZDFSFileHandler' ) !== 0 )
            throw new RuntimeException( "file.ini [ClusteringSettings] FileHandler is $handler; the metadata is kept by eZDFSFileHandler only." );
        $class = $ini->variable( 'eZDFSClusteringSettings', 'DBBackend' );
        if ( !class_exists( $class ) )
            throw new RuntimeException( "The metadata backend $class does not exist; were the autoloads generated?" );
        $backend = new $class();
        $backend->_connect();
        return $backend;
    }

    /**
     * A function that says whether the metadata knows a path (a row, expired or not).
     *
     * @param object $metadata of metadataBackend()
     * @return callable
     */
    public static function knownCallback( $metadata )
    {
        return function ( $path ) use ( $metadata ) {
            return (bool)$metadata->_exists( $path, false, false, false );
        };
    }

    /**
     * A function that pages through the metadata's file names.
     *
     * @param object $metadata of metadataBackend()
     * @param string|false $path only names starting with it
     * @return callable
     */
    public static function pageCallback( $metadata, $path = false )
    {
        return function ( $offset, $limit ) use ( $metadata, $path ) {
            return $metadata->_getFileList( false, false, array( $offset, $limit ), $path );
        };
    }

    protected function say( $status, $text )
    {
        call_user_func( $this->report, $status, $text );
    }

    protected function fail( $text )
    {
        $this->say( 'FAIL', $text );
        return false;
    }
}
