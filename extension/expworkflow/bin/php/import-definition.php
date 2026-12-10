#!/usr/bin/env php
<?php
/**
 * ./console ext:expworkflow:import-definition — Store a workflow definition JSON file as a draft; --publish
 * The code is in classes/expworkflowcommand.php; run with --help for the options.
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 * @description Store a workflow definition JSON file as a draft; --publish
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expWorkflowCommand::main( 'import-definition' );
