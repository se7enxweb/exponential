#!/usr/bin/env php
<?php
/**
 * File containing the expoauthkeys.php script: the exp:oauth:keys command.
 *
 * The signing keys of OpenID Connect; see doc/eng-us/headless/openid-connect.md.
 *
 * @alias exp:oauth:keys
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expoauthkeys.php; this file is the entry point.
\Exponential\Command\Kernel\Expoauthkeys::main( __FILE__ );
