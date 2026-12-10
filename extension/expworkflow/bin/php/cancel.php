#!/usr/bin/env php
<?php
/**
 * ./console ext:expworkflow:cancel — Cancel a running workflow instance: cancel <uuid> [--comment=...]
 * The code is in classes/expworkflowcommand.php; run with --help for the options.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @description Cancel a running workflow instance
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expWorkflowCommand::main( 'cancel' );
