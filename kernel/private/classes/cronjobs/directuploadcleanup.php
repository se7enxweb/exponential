<?php
/**
 * The code of cronjobs/directuploadcleanup.php: staging objects of direct uploads (expDirectUpload) older than one day
 * are removed from the bucket. Nothing while direct uploads are off. Redmine #16915.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Cronjob\Kernel
{

class DirectUploadCleanup extends \Exponential\Runnable\CronjobPart
{
    public function run( array $scope )
    {
        $cli = isset( $scope['cli'] ) ? $scope['cli'] : \eZCLI::instance();
        if ( !\expDirectUpload::enabled() )
            return;
        $cli->output( 'Abandoned direct uploads removed: ' . \expDirectUpload::cleanup( 86400 ) );
    }
}

}
