#!/usr/bin/env php
<?php
/**
 * File containing the expcustomtagstrings.php script: the exp:customtag:strings command.
 *
 * The strings of the library custom tags; see doc/eng-us/reference/custom-tag-definition.md.
 *
 * @alias exp:customtag:strings
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expcustomtagstrings.php; this file is the entry point.
\Exponential\Command\Kernel\Expcustomtagstrings::main( __FILE__ );
