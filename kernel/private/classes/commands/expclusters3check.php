<?php
/**
 * @description Check the S3 DFS backend: settings, bucket access (write, read, list, delete a test object), orphans
 * @alias exp:cluster:s3:check
 *
 * File containing the exp:cluster:s3:check command (bin/php/expclusters3check.php); guide:
 * doc/eng-us/features/6.0/dfs-s3-backend.md. Redmine #16915.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expclusters3check extends \Exponential\Runnable\Command
{
    public function run()
    {
        $this->script( array( 'description' => "Checks the S3 DFS backend before and after switching to it\n" .
                                               "Reads file.ini [eZDFSS3Settings] of the siteaccess, checks the settings, then writes,\n" .
                                               "reads, lists and deletes a test object below <Prefix>.exp-check/. Changes no stored file.\n" .
                                               "--orphans lists the objects below the prefix that the cluster metadata does not know\n" .
                                               "(left by an interrupted rename); --orphans --delete-orphans deletes exactly those.\n" .
                                               "\n" .
                                               "./console exp:cluster:s3:check --siteaccess=<siteaccess>\n" .
                                               "./console exp:cluster:s3:check --orphans\n" .
                                               "\n" .
                                               "Exit code: 0 every check passed; 1 a check failed; 2 wrong settings or options.",
                              'use-session' => false,
                              'use-modules' => false,
                              'use-extensions' => true ) );
        $options = $this->startup( '[orphans][delete-orphans][limit:]', '', array(
            'orphans' => 'List objects below the prefix without a metadata row (reads the whole prefix)',
            'delete-orphans' => 'With --orphans: delete the listed objects',
            'limit' => 'With --orphans: stop after this many orphans (--limit=1000)',
        ) );
        $cli = $this->cli();
        $siteAccess = $this->script()->usedSiteAccess();
        $cli->output( 'Siteaccess: ' . ( $siteAccess ?: '(default)' ) );

        $settings = \expDFSFileHandlerS3Backend::settings();
        $problems = \expClusterS3Tools::settingsProblems( $settings );
        if ( $problems )
        {
            foreach ( $problems as $problem )
                $cli->error( 'FAIL ' . $problem );
            $this->shutdown( 2 );
            return;
        }
        $cli->output( 'PASS The settings are complete (bucket ' . $settings['Bucket'] . ', region ' . $settings['Region']
                      . ( $settings['Endpoint'] !== '' ? ', endpoint ' . $settings['Endpoint'] : '' )
                      . ( $settings['Prefix'] !== '' ? ', prefix ' . $settings['Prefix'] : '' ) . ').' );
        $current = \eZINI::instance( 'file.ini' )->variable( 'eZDFSClusteringSettings', 'DFSBackend' );
        if ( $current !== 'expDFSFileHandlerS3Backend' )
            $cli->output( "INFO DFSBackend is $current; the check runs against the S3 settings before the switch." );

        try
        {
            $backend = \expDFSFileHandlerS3Backend::build();
        }
        catch ( \Exception $e )
        {
            $cli->error( 'FAIL ' . $e->getMessage() );
            $this->shutdown( 2 );
            return;
        }
        $report = function ( $status, $text ) use ( $cli ) {
            if ( $status === 'FAIL' )
                $cli->error( "FAIL $text" );
            else
                $cli->output( "$status $text" );
        };
        $tools = new \expClusterS3Tools( $backend, $report );
        $ok = $tools->checkAccess();

        if ( $ok && !empty( $options['orphans'] ) )
        {
            try
            {
                $metadata = \expClusterS3Tools::metadataBackend();
            }
            catch ( \Exception $e )
            {
                $cli->error( 'FAIL ' . $e->getMessage() );
                $this->shutdown( 2 );
                return;
            }
            $limit = isset( $options['limit'] ) && ctype_digit( (string)$options['limit'] ) ? (int)$options['limit'] : 0;
            $orphans = $tools->orphans( \expClusterS3Tools::knownCallback( $metadata ), $limit );
            foreach ( $orphans as $path )
                $cli->output( "ORPHAN $path" );
            $cli->output( 'INFO ' . count( $orphans ) . ' orphan(s) below the prefix.' );
            if ( $orphans && !empty( $options['delete-orphans'] ) )
            {
                if ( $tools->deleteOrphans( $orphans ) )
                    $cli->output( 'PASS Deleted ' . count( $orphans ) . ' orphan(s).' );
                else
                {
                    $report( 'FAIL', 'Some orphans could not be deleted; see the error log.' );
                    $ok = false;
                }
            }
        }
        elseif ( !empty( $options['delete-orphans'] ) )
        {
            $cli->error( 'FAIL --delete-orphans needs --orphans.' );
            $this->shutdown( 2 );
            return;
        }
        $cli->output( $ok ? 'PASS every check passed' : 'FAIL a check failed' );
        $this->shutdown( $ok ? 0 : 1 );
    }
}
}
