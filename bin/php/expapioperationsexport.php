#!/usr/bin/env php
<?php
/**
 * File containing the expapioperationsexport.php script: the exp:api:operations:export command.
 *
 * The reference OpenAPI document of the feature sets; see doc/eng-us/headless/feature-sets.md.
 *
 * @alias exp:api:operations:export
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expapioperationsexport.php; this file is the entry point.
\Exponential\Command\Kernel\Expapioperationsexport::main( __FILE__ );
