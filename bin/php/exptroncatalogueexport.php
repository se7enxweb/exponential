#!/usr/bin/env php
<?php
/**
 * File containing the exptroncatalogueexport.php script: the exp:tron:catalogue:export command.
 *
 * The tool catalogue of tron; see doc/eng-us/headless/tron-tools.md.
 *
 * @alias exp:tron:catalogue:export
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/exptroncatalogueexport.php; this file is the entry point.
\Exponential\Command\Kernel\Exptroncatalogueexport::main( __FILE__ );
