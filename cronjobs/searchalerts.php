<?php
/**
 * @description Alerts for saved searches (the set search of the API): runs each due alert as its user and notifies the user of new hits, at most AlertNotificationsPerDay a day
 * @link doc/eng-us/headless/search.md
 *
 * File containing the searchalerts.php cronjob
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

// The code is in kernel/private/classes/cronjobs/searchalerts.php; this file is the entry point.
return \Exponential\Cronjob\Kernel\Searchalerts::main( __FILE__, get_defined_vars() );
