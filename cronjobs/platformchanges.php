<?php
/**
 * @description Expire the caches and clear static pages, Velocity and proxies after a change made in an Exponential Platform on the same database
 * @link doc/eng-us/guides/caches.md
 *
 * Platform changes cronjob part ([CronjobPart-platformchanges], also in the frequent group)
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

// The code is in kernel/private/classes/cronjobs/platformchanges.php; this file is the entry point.
return \Exponential\Cronjob\Kernel\Platformchanges::main( __FILE__, get_defined_vars() );
