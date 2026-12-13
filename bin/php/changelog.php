#!/usr/bin/env php
<?php
/**
 * File containing the changelog.php script.
 *
 * The changelog fragments of pull requests (doc/changelogs/<series>/unreleased/*.md): "list" shows them in the order
 * they fold, "fold" appends them to the release's changelog (the file of the highest version) and removes them. The
 * Manifest workflow runs "fold" on main after every merge.
 *
 * @alias exp:changelog
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/changelog.php; this file is the entry point.
\Exponential\Command\Kernel\Changelog::main( __FILE__ );
