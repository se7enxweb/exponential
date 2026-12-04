#!/usr/bin/env php
<?php
/**
 * File containing the expapiopenapiexport.php script: the exp:api:openapi:export command.
 *
 * The contract of the headless APIs; see doc/eng-us/headless/rest-and-openapi.md.
 *
 * @alias exp:api:openapi:export
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expapiopenapiexport.php; this file is the entry point.
\Exponential\Command\Kernel\Expapiopenapiexport::main( __FILE__ );
