#!/usr/bin/env php
<?php
/**
 * File containing the expgraphqlpublickey.php script: the exp:graphql:public-key command.
 *
 * The GraphQL API of the kernel; see doc/eng-us/guides/api-keys.md.
 *
 * @alias exp:graphql:public-key
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expgraphqlpublickey.php; this file is the entry point.
\Exponential\Command\Kernel\Expgraphqlpublickey::main( __FILE__ );
