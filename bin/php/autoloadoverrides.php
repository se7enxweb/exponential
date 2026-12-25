#!/usr/bin/env php
<?php
/**
 * File containing the autoloadoverrides.php script.
 *
 * Lists and checks the class overrides the autoload scan found in the active extensions, and explains which
 * autoloader answers for a class.
 *
 * @alias exp:autoload:overrides
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/autoloadoverrides.php; this file is the entry point.
\Exponential\Command\Kernel\Autoloadoverrides::main( __FILE__ );
