<?php
/**
 * The directupload module: presigned addresses for uploads that go from the browser straight to the bucket of the S3
 * DFS backend (expDirectUpload, Redmine #16915). Policy directupload/presign: Administrator has it; give it to the
 * editors' roles, and to Anonymous only when front-end forms take files. Limit it with a request shield budget, e.g.
 * "limit EXP-UPLOADS 30/hour at /directupload/presign".
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$Module = array( 'name' => 'Direct uploads',
                 'variable_params' => false );

$ViewList = array();

$ViewList['presign'] = array(
    'script' => 'presign.php',
    'functions' => array( 'presign' ),
    'params' => array() );

$FunctionList = array();
// Ask for a presigned upload address
$FunctionList['presign'] = array();

?>
