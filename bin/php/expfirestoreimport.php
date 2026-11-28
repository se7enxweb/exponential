#!/usr/bin/env php
<?php
/**
 * File containing the expfirestoreimport.php script: the exp:firestore:import command.
 *
 * Imports the collections of a Google Cloud Firestore database into the site's database or a data table connection; see
 * doc/eng-us/features/6.0/cloud-nosql-import.md.
 *
 * @alias exp:firestore:import
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expfirestoreimport.php; this file is the entry point.
\Exponential\Command\Kernel\Expfirestoreimport::main( __FILE__ );
