<?php
/**
 * @description Copy the files of the cluster metadata from the DFS share (NFS or local) into the S3 bucket; resumable
 * @alias exp:cluster:s3:migrate
 *
 * File containing the exp:cluster:s3:migrate command (bin/php/expclusters3migrate.php); guide:
 * doc/eng-us/features/6.0/dfs-s3-backend.md. Redmine #16915.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expclusters3migrate extends \Exponential\Runnable\Command
{
    public function run()
    {
        $this->script( array( 'description' => "Copies the cluster's files into the S3 bucket of file.ini [eZDFSS3Settings]\n" .
                                               "Walks the file names of the cluster metadata (file.ini [eZDFSClusteringSettings] DBBackend)\n" .
                                               "and uploads each file from the share given with --from-mount (the current MountPointPath\n" .
                                               "by default). A file already in the bucket with the same size is skipped, so a stopped run\n" .
                                               "is resumed by starting it again. The share is only read: switching DFSBackend back is the\n" .
                                               "rollback.\n" .
                                               "\n" .
                                               "./console exp:cluster:s3:migrate --siteaccess=<siteaccess> --dry-run\n" .
                                               "./console exp:cluster:s3:migrate --from-mount=/mnt/nfs --path=var/site/storage\n" .
                                               "\n" .
                                               "Exit code: 0 every file is in the bucket; 1 a file failed or is missing on the share; 2 wrong settings.",
                              'use-session' => false,
                              'use-modules' => false,
                              'use-extensions' => true ) );
        $options = $this->startup( '[from-mount:][path:][dry-run]', '', array(
            'from-mount' => 'The share to copy from (--from-mount=/mnt/nfs); default: file.ini MountPointPath',
            'path' => 'Only names starting with this path (--path=var/site/storage)',
            'dry-run' => 'List what would be copied; write nothing',
        ) );
        $cli = $this->cli();
        $siteAccess = $this->script()->usedSiteAccess();
        $cli->output( 'Siteaccess: ' . ( $siteAccess ?: '(default)' ) );

        $mount = isset( $options['from-mount'] ) && $options['from-mount'] !== ''
            ? (string)$options['from-mount']
            : (string)\eZINI::instance( 'file.ini' )->variable( 'eZDFSClusteringSettings', 'MountPointPath' );
        if ( $mount === '' || !is_dir( $mount ) )
        {
            $cli->error( "FAIL The share '$mount' is not a directory; give it with --from-mount=<path>." );
            $this->shutdown( 2 );
            return;
        }
        try
        {
            $backend = \expDFSFileHandlerS3Backend::build();
            $metadata = \expClusterS3Tools::metadataBackend();
        }
        catch ( \Exception $e )
        {
            $cli->error( 'FAIL ' . $e->getMessage() );
            $this->shutdown( 2 );
            return;
        }
        $dryRun = !empty( $options['dry-run'] );
        $quiet = $this->isQuiet();
        $tools = new \expClusterS3Tools( $backend, function ( $status, $text ) use ( $cli, $quiet ) {
            if ( $status === 'FAIL' )
                $cli->error( "FAIL $text" );
            elseif ( !$quiet )
                $cli->output( "$status $text" );
        } );
        $path = isset( $options['path'] ) && $options['path'] !== '' ? (string)$options['path'] : false;
        $start = microtime( true );
        $counts = $tools->migrate( $mount, \expClusterS3Tools::pageCallback( $metadata, $path ), $dryRun );
        $cli->output( sprintf( '%s %d file(s): %d %s, %d already in the bucket, %d failed, %d missing on the share (%.1f s)',
                               $dryRun ? 'Dry run,' : 'Done,', $counts['total'], $counts['copied'], $dryRun ? 'to copy' : 'copied',
                               $counts['skipped'], $counts['failed'], $counts['missing'], microtime( true ) - $start ) );
        $this->shutdown( $counts['failed'] + $counts['missing'] > 0 ? 1 : 0 );
    }
}
}
