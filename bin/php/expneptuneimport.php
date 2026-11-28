#!/usr/bin/env php
<?php
/**
 * File containing the expneptuneimport.php script: the exp:neptune:import command.
 *
 * Imports the node labels and relationship types of a Amazon Neptune database into the site's database or a data table connection; see
 * doc/eng-us/features/6.0/graph-databases.md.
 *
 * @alias exp:neptune:import
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expneptuneimport.php; this file is the entry point.
\Exponential\Command\Kernel\Expneptuneimport::main( __FILE__ );
