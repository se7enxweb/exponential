#!/usr/bin/env php
<?php
/**
 * ./console ext:expworkflow:fire — Fire a person transition of an instance as a user
 * The code is in classes/expworkflowcommand.php; run with --help for the options.
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 * @description Fire a person transition of an instance as a user
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expWorkflowCommand::main( 'fire' );
