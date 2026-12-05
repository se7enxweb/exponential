<?php
/**
 * @description Account deletion requests (the set account of the API): carries out those whose cooling-off period is over, through "Deactivate and move" or the removal of the administration
 *
 * The code of cronjobs/accountdeletions.php.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Cronjob\Kernel
{

class Accountdeletions extends \Exponential\Runnable\CronjobPart
{
    /**
     * The due requests of expAccountDeletion, as the user of [UserSettings] UserCreatorID (expUserManager::actAs()),
     * so the refusals of the administration apply: rest.ini [AccountApiSettings] SelfDeletion=deactivate moves the
     * account into the group for deactivated accounts (expUserDeactivation), remove removes it for good
     * (expUserManager::delete()). Nothing runs while SelfDeletion is disabled (the default).
     */
    public function run( array $scope )
    {
        $cli = isset( $scope['cli'] ) ? $scope['cli'] : \eZCLI::instance();
        if ( \expAccountDeletion::mode() === 'disabled' )
        {
            $cli->output( 'Skipped: rest.ini [AccountApiSettings] SelfDeletion is disabled' );
            return true;
        }
        $actor = \expUserManager::actAs();
        if ( !$actor['user'] )
        {
            $cli->output( 'Skipped: ' . $actor['error'] );
            return true;
        }
        $r = \expAccountDeletion::runDue();
        if ( $r['skipped'] !== '' )
        {
            $cli->output( 'Skipped: ' . $r['skipped'] );
            return true;
        }
        $cli->output( sprintf( 'Account deletion requests: %d carried out, %d refused, %d failed, %d waiting',
                               count( $r['done'] ), count( $r['refused'] ), count( $r['failed'] ), $r['waiting'] ) );
        foreach ( $r['refused'] + $r['failed'] as $id => $reason )
            $cli->output( "  account $id: $reason" );
        return true;
    }
}

}
