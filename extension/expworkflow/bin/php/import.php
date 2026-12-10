#!/usr/bin/env php
<?php
/**
 * ./console ext:expworkflow:import — Import workflow settings of a kernel or third-party extension as drafts; --from, --dry-run
 * The code is in classes/expworkflowcommand.php; run with --help for the options.
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 * @description Import workflow settings of a kernel or third-party extension as drafts; --from, --dry-run
 */

$root = dirname( __DIR__, 4 );
chdir( $root );
require_once $root . '/autoload.php';
expWorkflowCommand::main( 'import' );
