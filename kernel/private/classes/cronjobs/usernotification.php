<?php
/**
 * @description User notifications: sends pending deliveries of this siteaccess, retries them, and cleans up once a day
 *
 * The code of cronjobs/usernotification.php, in [CronjobPart-frequent] of cronjob.ini. Pending rows of
 * expusernotif_delivery are sent by the siteaccess that queued them: its links and settings are the ones the
 * messages need. Rows of other siteaccesses are left alone and counted.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Cronjob\Kernel
{

class Usernotification extends \Exponential\Runnable\CronjobPart
{
    const DEFAULT_BATCH_SIZE = 100;
    const DEFAULT_READ_DAYS = 90;
    const DEFAULT_ALL_DAYS = 365;
    const DEFAULT_DELIVERY_DAYS = 30;

    /**
     * Sends up to [Delivery] BatchSize pending rows of the current siteaccess, oldest first: e-mail rows are sent
     * again, outward rows (chat, SMS, push) are posted. A row that failed [Delivery] MaxAttempts times becomes
     * failed. Once a day the retention cleanup runs ([Retention] ReadDays, AllDays, DeliveryDays; 0 keeps for good).
     *
     * $scope may carry for tests: cli, siteaccess, settings (BatchSize, MaxAttempts, ReadDays, AllDays,
     * DeliveryDays) and stampFile.
     */
    public function run( array $scope )
    {
        $cli = isset( $scope['cli'] ) ? $scope['cli'] : \eZCLI::instance();
        if ( !\expMailPreferencesService::tableExists( 'expusernotif_delivery' ) )
        {
            $cli->output( 'Skipped: the user notification tables are not installed (database update)' );
            return true;
        }
        if ( !\expUserNotificationChannelRegistry::notifierInstalled() )
        {
            $cli->output( 'Skipped: symfony/notifier is not installed, so no delivery can be sent (composer require symfony/notifier)' );
            return true;
        }
        $siteAccess = isset( $scope['siteaccess'] ) ? (string)$scope['siteaccess']
                    : ( isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '' );
        $batch = $this->setting( $scope, 'BatchSize', 'Delivery', self::DEFAULT_BATCH_SIZE, true );
        $max = $this->setting( $scope, 'MaxAttempts', 'Delivery', \expUserNotificationOutward::DEFAULT_MAX_ATTEMPTS, true );

        $counts = array( 'sent' => 0, 'pending' => 0, 'failed' => 0, 'skipped' => 0 );
        try
        {
            \expUserNotificationOutward::releaseStale( 900 );
            $rows = (array)\eZPersistentObject::fetchObjectList( \expUserNotificationDelivery::definition(), null,
                                                                 array( 'state' => 'pending', 'siteaccess' => $siteAccess ),
                                                                 array( 'id' => 'asc' ),
                                                                 array( 'offset' => 0, 'limit' => $batch ), true );
            $email = $this->emailChannel();
            foreach ( $rows as $row )
            {
                try
                {
                    $state = $row->attribute( 'channel' ) === 'email' ? $email->retry( $row, $max )
                                                                      : \expUserNotificationOutward::send( $row, $max );
                    if ( isset( $counts[$state] ) )
                        $counts[$state]++;
                }
                catch ( \Throwable $e )
                {
                    // One row must not stop the others; the class only, a message may carry an address.
                    \eZDebug::writeWarning( 'User notification delivery failed: ' . get_class( $e ), __CLASS__ );
                }
            }
        }
        catch ( \Throwable $e )
        {
            \eZDebug::writeWarning( 'User notification delivery run failed: ' . get_class( $e ), __CLASS__ );
        }

        $others = 0;
        try
        {
            $r = \eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM expusernotif_delivery WHERE state = 'pending' AND siteaccess <> '"
                                                . \eZDB::instance()->escapeString( $siteAccess ) . "'" );
            $others = isset( $r[0]['n'] ) ? (int)$r[0]['n'] : 0;
        }
        catch ( \Throwable $e )
        {
            \eZDebug::writeWarning( 'Counting pending rows failed: ' . get_class( $e ), __CLASS__ );
        }
        $cli->output( sprintf( 'User notifications (siteaccess "%s"): %d sent, %d pending again, %d failed, %d skipped; %d pending rows of other siteaccesses left alone',
                               $siteAccess, $counts['sent'], $counts['pending'], $counts['failed'], $counts['skipped'], $others ) );

        $this->cleanupOncePerDay( $scope, $cli );
        return true;
    }

    /** @return \expUserNotificationEmailChannel the channel that sends the e-mail rows again */
    protected function emailChannel()
    {
        return new \expUserNotificationEmailChannel();
    }

    protected function cleanupOncePerDay( array $scope, $cli )
    {
        try
        {
            $stamp = isset( $scope['stampFile'] ) ? (string)$scope['stampFile']
                   : \eZSys::rootDir() . '/' . \eZSys::varDirectory() . '/usernotification/cleanup.stamp';
            $last = is_file( $stamp ) ? (int)trim( (string)file_get_contents( $stamp ) ) : 0;
            if ( time() - $last < 86400 )
                return;
            $r = \expUserNotificationService::cleanup( $this->setting( $scope, 'ReadDays', 'Retention', self::DEFAULT_READ_DAYS, false ),
                                                       $this->setting( $scope, 'AllDays', 'Retention', self::DEFAULT_ALL_DAYS, false ),
                                                       false,
                                                       $this->setting( $scope, 'DeliveryDays', 'Retention', self::DEFAULT_DELIVERY_DAYS, false ) );
            if ( !empty( $r['error'] ) )
            {
                $cli->output( 'User notifications retention: cleanup failed, it is tried again on the next run' );
                return;
            }
            \eZDir::mkdir( dirname( $stamp ), false, true );
            file_put_contents( $stamp, (string)time() );
            $cli->output( sprintf( 'User notifications retention: %d notifications, %d delivery rows removed', $r['notifications'], $r['deliveries'] ) );
        }
        catch ( \Throwable $e )
        {
            \eZDebug::writeWarning( 'User notification cleanup failed: ' . get_class( $e ), __CLASS__ );
        }
    }

    /**
     * @param bool $positive an unset or not positive value falls back to the default (0 is a real value otherwise)
     * @return int
     */
    protected function setting( array $scope, $name, $block, $default, $positive )
    {
        if ( isset( $scope['settings'] ) && array_key_exists( $name, $scope['settings'] ) )
            $value = (int)$scope['settings'][$name];
        else
        {
            $ini = \eZINI::instance( 'usernotification.ini' );
            if ( !$ini->hasVariable( $block, $name ) )
                return $default;
            $value = (int)$ini->variable( $block, $name );
        }
        return $positive && $value <= 0 ? $default : max( 0, $value );
    }
}

}
