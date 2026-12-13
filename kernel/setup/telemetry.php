<?php
/**
 * Entry point of kernel/setup/telemetry.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/*
 Setup > Telemetry: what the installation reports to install.exponential.earth (expSetupTelemetry), the last report
 sent, and the switch ([SetupSettings] Telemetry in settings/override/site.ini.append.php).
*/

// The code is in kernel/private/classes/views/setup/telemetry.php; this file is the entry point.
return \Exponential\View\Kernel\Setup\Telemetry::main( __FILE__, get_defined_vars() );
