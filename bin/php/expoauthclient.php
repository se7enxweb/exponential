#!/usr/bin/env php
<?php
/**
 * File containing the expoauthclient.php script: the exp:oauth:client command.
 *
 * The OAuth clients of the installation; see doc/eng-us/headless/oauth-for-apps.md.
 *
 * @alias exp:oauth:client
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expoauthclient.php; this file is the entry point.
\Exponential\Command\Kernel\Expoauthclient::main( __FILE__ );
