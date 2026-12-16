#!/usr/bin/env php
<?php
/**
 * File containing the expclusters3check.php script: the exp:cluster:s3:check command.
 *
 * See doc/eng-us/features/6.0/dfs-s3-backend.md.
 *
 * @alias exp:cluster:s3:check
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expclusters3check.php; this file is the entry point.
\Exponential\Command\Kernel\Expclusters3check::main( __FILE__ );
