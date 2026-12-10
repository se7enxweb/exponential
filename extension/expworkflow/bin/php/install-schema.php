#!/usr/bin/env php
<?php
/**
 * ./console ext:expworkflow:install-schema — Create or upgrade the tables of expworkflow (idempotent); --check, --print=<engine>, --write-files
 * The code is in classes/expworkflowcommand.php; run with --help for the options.
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 * @description Create or upgrade the tables of expworkflow (idempotent); --check, --print=<engine>, --write-files
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expWorkflowCommand::main( 'install-schema' );
