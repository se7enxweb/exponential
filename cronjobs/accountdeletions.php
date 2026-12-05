<?php
/**
 * @description Account deletion requests (the set account of the API): carries out those whose cooling-off period is over, through "Deactivate and move" or the removal of the administration
 * @link doc/eng-us/headless/accounts.md
 *
 * File containing the accountdeletions.php cronjob
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

// The code is in kernel/private/classes/cronjobs/accountdeletions.php; this file is the entry point.
return \Exponential\Cronjob\Kernel\Accountdeletions::main( __FILE__, get_defined_vars() );
