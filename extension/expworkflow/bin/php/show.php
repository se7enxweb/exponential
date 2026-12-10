#!/usr/bin/env php
<?php
/**
 * ./console ext:expworkflow:show — Show the instances of an object, running and ended (stage, status and history)
 * The code is in classes/expworkflowcommand.php; run with --help for the options.
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 * @description Show the instances of an object, running and ended (stage, status and history)
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expWorkflowCommand::main( 'show' );
