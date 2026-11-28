<?php
/**
 * @description Bring the access logs of every node that serves the installation to the node that counts the page views
 * @alias exp:viewcount:collect
 *
 * File containing the exp:viewcount:collect command.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

/**
 * The view counter in a cluster: copies each node's access logs (expViewCountCollector) for exp:viewcount:update.
 * Guide: doc/eng-us/guides/view-count-statistics.md
 */
class Expviewcountcollect extends \Exponential\Runnable\Command
{
    /** Exit code of a usage error. */
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array(
            'description' => "Bring the access logs of every node that serves the installation to the node that counts them\n" .
                             "Each node's web server writes its own log. On the node PrimaryCommand names, this takes over the\n" .
                             "count state of the node that counted before and copies every node's logs (logfile.ini\n" .
                             "[ViewCountSettings] Nodes[], [AccessLogFileSettings] StorageDir/LogFileName and LogFiles[]) to\n" .
                             "MirrorDir/<node>/<path>; exp:viewcount:update then counts each copy from where it stopped.\n" .
                             "\n" .
                             "./console exp:viewcount:collect                              copy the logs (on the counting node only)\n" .
                             "./console exp:viewcount:collect --dry-run                    what it would copy, nothing written\n" .
                             "./console exp:viewcount:collect --all-siteaccesses           the logs of every siteaccess, not the administrations\n" .
                             "./console exp:viewcount:collect --force                      here, whatever PrimaryCommand says\n" .
                             "./console exp:viewcount:collect --allow-root-user            as root (logs only root may read); the copies\n" .
                             "                                                             go to the owner of the var folder\n" .
                             "\n" .
                             "Exit code: 0 fine (also: not the counting node), 1 an error (no log could be copied, PrimaryCommand\n" .
                             "gave no answer), 2 usage error.",
            'use-session' => false,
            'use-modules' => false,
            'use-extensions' => true,
        ) );
        $options = $this->startup( '[dry-run][all-siteaccesses][siteaccess-list:][force][format:]', '', array(
            'dry-run' => 'Report what would be copied, copy nothing',
            'all-siteaccesses' => 'The logs of every siteaccess of AvailableSiteAccessList, except the administrations',
            'siteaccess-list' => 'The logs of these siteaccesses, comma separated (default: logfile.ini [ViewCountSettings] SiteAccessList[], else the siteaccess of -s)',
            'force' => 'Collect here, whatever PrimaryCommand says',
            'format' => 'text (default) or json',
        ) );
        $format = isset( $options['format'] ) && $options['format'] ? (string)$options['format'] : 'text';
        if ( !in_array( $format, array( 'text', 'json' ), true ) )
            $this->usage( "--format must be text or json, not $format" );
        $list = null;
        if ( isset( $options['siteaccess-list'] ) && $options['siteaccess-list'] )
        {
            $list = array();
            foreach ( explode( ',', (string)$options['siteaccess-list'] ) as $name )
                if ( trim( $name ) !== '' )
                    $list[] = trim( $name );
            if ( !$list )
                $this->usage( '--siteaccess-list names no siteaccess' );
        }
        if ( $list !== null && !empty( $options['all-siteaccesses'] ) )
            $this->usage( '--siteaccess-list and --all-siteaccesses exclude each other' );

        $config = \expViewCountConfiguration::fromINI( $list, !empty( $options['all-siteaccesses'] ) );
        $quiet = $this->isQuiet() || $format === 'json';
        $collector = new \expViewCountCollector( $config, array(
            'dry_run' => !empty( $options['dry-run'] ),
            'force' => !empty( $options['force'] ),
            'progress' => $quiet ? null : function ( $message ) { $this->output( $message ); },
        ) );
        $report = $collector->run();
        if ( $format === 'json' )
            $this->cli()->output( json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        else
        {
            foreach ( \expViewCountCollector::lines( $report ) as $line )
            {
                if ( strpos( $line, 'Error: ' ) === 0 )
                    $this->error( $line );
                else
                    $this->output( $line );
            }
        }
        $this->shutdown( (int)$report['exit_code'] );
    }

    /**
     * A usage error: the message and exit 2.
     *
     * @param string $message
     */
    protected function usage( $message )
    {
        $this->error( 'Error: ' . $message );
        $this->shutdown( self::EXIT_USAGE );
    }
}

}
