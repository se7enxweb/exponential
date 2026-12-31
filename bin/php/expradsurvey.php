#!/usr/bin/env php
<?php
/**
 * File containing the expradsurvey.php script: the exp:rad:survey command.
 *
 * See doc/eng-us/bc/6.0/rad-extension-surface.md.
 *
 * @alias exp:rad:survey
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expradsurvey.php; this file is the entry point.
\Exponential\Command\Kernel\Expradsurvey::main( __FILE__ );
