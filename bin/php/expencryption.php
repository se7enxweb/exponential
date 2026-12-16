#!/usr/bin/env php
<?php
/**
 * File containing the expencryption.php script.
 *
 * The kernel's encryption system: status, self-test, keys, encrypt and decrypt (stdin to stdout), encrypting the existing values of an attribute.
 *
 * @alias exp:encryption:status
 * @alias exp:encryption:selftest
 * @alias exp:encryption:keys:list
 * @alias exp:encryption:keys:generate
 * @alias exp:encryption:keys:import
 * @alias exp:encryption:keys:export
 * @alias exp:encryption:keys:rotate
 * @alias exp:encryption:keys:recover
 * @alias exp:encryption:encrypt
 * @alias exp:encryption:decrypt
 * @alias exp:encryption:reencrypt
 * @alias exp:encryption:shop:reencrypt
 * @alias exp:encryption:shop:anonymize
 * @alias exp:encryption:shop:export
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expencryption.php; this file is the entry point.
\Exponential\Command\Kernel\Expencryption::main( __FILE__ );
