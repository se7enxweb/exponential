<?php
/**
 * @description Alerts for saved searches (the set search of the API): runs each due alert as its user and notifies the user of new hits, at most AlertNotificationsPerDay a day
 *
 * The code of cronjobs/searchalerts.php.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Cronjob\Kernel
{

class Searchalerts extends \Exponential\Runnable\CronjobPart
{
    /**
     * The due alerts of expSearchAlert: each saved search runs as its user (that user's read rights and classes), and
     * new hits become a user notification of the type search.saved_matched. Nothing runs while rest.ini
     * [SearchApiSettings] SavedSearchAlerts is disabled (the default).
     */
    public function run( array $scope )
    {
        $cli = isset( $scope['cli'] ) ? $scope['cli'] : \eZCLI::instance();
        $r = \expSearchAlert::runDue();
        if ( $r['skipped'] !== '' )
        {
            $cli->output( 'Skipped: ' . $r['skipped'] );
            return true;
        }
        $cli->output( sprintf( 'Saved search alerts: %d checked, %d notified, %d over the daily rate, %d waiting, %d gone',
                               $r['checked'], count( $r['notified'] ), count( $r['rateLimited'] ), $r['waiting'], count( $r['gone'] ) ) );
        return true;
    }
}

}
