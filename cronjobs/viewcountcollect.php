<?php
/**
 * @description Bring the access logs of every node that serves the installation to the node that counts the page views
 *
 * File containing the viewcountcollect.php cronjob
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

// The code is in kernel/private/classes/cronjobs/viewcountcollect.php; this file is the entry point.
return \Exponential\Cronjob\Kernel\Viewcountcollect::main( __FILE__, get_defined_vars() );
