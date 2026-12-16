<?php
/**
 * @description Remove direct uploads to the bucket that no form took within a day
 *
 * File containing the directuploadcleanup.php cronjob (expDirectUpload, Redmine #16915)
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

// The code is in kernel/private/classes/cronjobs/directuploadcleanup.php; this file is the entry point.
return \Exponential\Cronjob\Kernel\DirectUploadCleanup::main( __FILE__, get_defined_vars() );
