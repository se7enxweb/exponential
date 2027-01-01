<?php
/**
 * The cronjob part platformchanges (cronjobs/platformchanges.php, also in the frequent group): when an Exponential
 * Platform using the same database has changed content (site.ini [ContentSettings] SharedWithPlatform), expires the
 * caches as a page request does, and clears what answers without asking Exponential: static pages, Velocity's
 * response cache and the proxies. Nothing while the setting is off or nothing has changed.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Cronjob\Kernel
{

class Platformchanges extends \Exponential\Runnable\CronjobPart
{
    public function run( array $scope )
    {
        $cli = isset( $scope['cli'] ) ? $scope['cli'] : \eZCLI::instance();
        $done = array();
        $expired = \expPlatformChanges::check( 'cron', function () use ( &$done ) {
            // the other servers look at the row every INTERVAL seconds: a proxy cleared before they have would fetch an old page again
            sleep( \expPlatformChanges::INTERVAL + 1 );
            $done = \expPlatformChanges::clearFront();
        } );
        if ( $expired && empty( $scope['isQuiet'] ) )
        {
            $cli->output( 'The Platform has changed content: the caches were expired' );
            foreach ( $done as $message )
                $cli->output( '  ' . $message );
        }
        return $expired ? 1 : 0;
    }
}

}
?>
