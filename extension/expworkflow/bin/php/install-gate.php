#!/usr/bin/env php
<?php
/**
 * ./console ext:expworkflow:install-gate — Put the publish gate event into the content/publish/before workflow, or with --operations the change gate into the delete, move, hide or removelocation workflow (idempotent); --check
 * The code is in classes/expworkflowcommand.php; run with --help for the options.
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 * @description Put the publish gate event into the content/publish/before workflow, or with --operations the change gate into the delete, move, hide or removelocation workflow (idempotent); --check
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expWorkflowCommand::main( 'install-gate' );
