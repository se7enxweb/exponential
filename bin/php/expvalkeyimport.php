#!/usr/bin/env php
<?php
/**
 * File containing the expvalkeyimport.php script: the exp:valkey:import command.
 *
 * Imports the keys of a Valkey database into the site's database or a data table connection; see
 * doc/eng-us/features/6.0/key-value-imports.md.
 *
 * @alias exp:valkey:import
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expvalkeyimport.php; this file is the entry point.
\Exponential\Command\Kernel\Expvalkeyimport::main( __FILE__ );
