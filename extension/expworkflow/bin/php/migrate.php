#!/usr/bin/env php
<?php
/**
 * ./console ext:expworkflow:migrate — Move running instances to a newer definition version; --dry-run
 * The code is in classes/expworkflowcommand.php; run with --help for the options.
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 * @description Move running instances to a newer definition version; --dry-run
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expWorkflowCommand::main( 'migrate' );
