#!/usr/bin/env php
<?php
/**
 * File containing the expsurrealdbimport.php script: the exp:surrealdb:import command.
 *
 * Imports the tables and relation tables of a SurrealDB database into the site's database or a data table connection; see
 * doc/eng-us/features/6.0/graph-databases.md.
 *
 * @alias exp:surrealdb:import
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expsurrealdbimport.php; this file is the entry point.
\Exponential\Command\Kernel\Expsurrealdbimport::main( __FILE__ );
