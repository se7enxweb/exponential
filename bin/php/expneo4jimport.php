#!/usr/bin/env php
<?php
/**
 * File containing the expneo4jimport.php script: the exp:neo4j:import command.
 *
 * Imports the node labels and relationship types of a Neo4j database into the site's database or a data table connection; see
 * doc/eng-us/features/6.0/graph-databases.md.
 *
 * @alias exp:neo4j:import
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expneo4jimport.php; this file is the entry point.
\Exponential\Command\Kernel\Expneo4jimport::main( __FILE__ );
