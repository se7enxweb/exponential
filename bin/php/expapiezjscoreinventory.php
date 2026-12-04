#!/usr/bin/env php
<?php
/**
 * File containing the expapiezjscoreinventory.php script: the exp:api:ezjscore:inventory command.
 *
 * The ezjscore server functions classified for the services bridge; see doc/eng-us/headless/services-bridge.md.
 *
 * @alias exp:api:ezjscore:inventory
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expapiezjscoreinventory.php; this file is the entry point.
\Exponential\Command\Kernel\Expapiezjscoreinventory::main( __FILE__ );
