#!/usr/bin/env php
<?php
/**
 * File containing the expcustomtagparity.php script: the exp:customtag:parity command.
 *
 * The Exponential Platform custom tag library tooling; see doc/eng-us/guides/custom-tags-platform-library.md.
 *
 * @alias exp:customtag:parity
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expcustomtagparity.php; this file is the entry point.
\Exponential\Command\Kernel\Expcustomtagparity::main( __FILE__ );
