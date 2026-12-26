#!/usr/bin/env php
<?php
/**
 * File containing the expcustomtagscan.php script: the exp:customtag:scan command.
 *
 * The custom tags stored content uses; see doc/eng-us/guides/custom-tags-developer.md.
 *
 * @alias exp:customtag:scan
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expcustomtagscan.php; this file is the entry point.
\Exponential\Command\Kernel\Expcustomtagscan::main( __FILE__ );
