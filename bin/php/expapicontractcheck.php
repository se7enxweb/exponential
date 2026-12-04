#!/usr/bin/env php
<?php
/**
 * File containing the expapicontractcheck.php script: the exp:api:contract:check command.
 *
 * The contract of the headless APIs; see doc/eng-us/headless/rest-and-openapi.md.
 *
 * @alias exp:api:contract:check
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expapicontractcheck.php; this file is the entry point.
\Exponential\Command\Kernel\Expapicontractcheck::main( __FILE__ );
