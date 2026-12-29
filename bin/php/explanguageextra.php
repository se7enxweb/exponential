#!/usr/bin/env php
<?php
/**
 * File containing the explanguageextra.php script.
 *
 * Switch content languages beyond the 62nd on or off, and show what stands against it; without an argument it only shows the state.
 *
 * @alias exp:language:extra
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/explanguageextra.php; this file is the entry point.
\Exponential\Command\Kernel\Explanguageextra::main( __FILE__ );
