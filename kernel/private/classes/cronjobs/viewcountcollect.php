<?php
/**
 * The code of cronjobs/viewcountcollect.php. The file cronjobs/viewcountcollect.php is one call to it.
 * Guide: doc/eng-us/guides/view-count-statistics.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Cronjob\Kernel
{

/**
 * The cronjob part view_count_collect: ./console exp:viewcount:collect without options. On the node that counts
 * (logfile.ini [ViewCountSettings] PrimaryCommand) it copies every node's access logs for the part view_count_update,
 * which runs after it.
 */
class Viewcountcollect extends \Exponential\Runnable\CronjobPart
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        set_time_limit( 0 );
        $cli->output( "Collect the access logs of every node..." );
        $report = ( new \expViewCountCollector( \expViewCountConfiguration::fromINI() ) )->run();
        foreach ( \expViewCountCollector::lines( $report ) as $line )
        {
            if ( strpos( $line, 'Error: ' ) === 0 )
                $cli->error( $line );
            elseif ( strpos( $line, 'Warning: ' ) === 0 )
                $cli->warning( $line );
            else
                $cli->output( $line );
        }
        return $report;
    }
}

}
