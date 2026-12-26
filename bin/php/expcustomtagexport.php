#!/usr/bin/env php
<?php
/**
 * File containing the expcustomtagexport.php script: the exp:customtag:export command.
 *
 * The Exponential Platform custom tag library tooling; see doc/eng-us/guides/custom-tags-platform-library.md.
 *
 * @alias exp:customtag:export
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expcustomtagexport.php; this file is the entry point.
\Exponential\Command\Kernel\Expcustomtagexport::main( __FILE__ );
