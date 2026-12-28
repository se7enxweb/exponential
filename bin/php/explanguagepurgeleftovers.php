#!/usr/bin/env php
<?php
/**
 * File containing the explanguagepurgeleftovers.php script.
 *
 * Remove what removed content languages left behind (drafts and old versions, names, URL aliases, states, tags), so that their places are free for other languages; a dry run unless --apply.
 *
 * @alias exp:language:purge-leftovers
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/explanguagepurgeleftovers.php; this file is the entry point.
\Exponential\Command\Kernel\Explanguagepurgeleftovers::main( __FILE__ );
