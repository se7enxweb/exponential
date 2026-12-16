#!/usr/bin/env php
<?php
/**
 * File containing the expbuild.php script: the exp:build command.
 *
 * See doc/eng-us/features/6.0/readonly-runtime.md.
 *
 * @alias exp:build
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expbuild.php; this file is the entry point.
\Exponential\Command\Kernel\Expbuild::main( __FILE__ );
