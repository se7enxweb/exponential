<?php
/**
 * Router of PHP's built-in web server: says whether the kernel takes the request for a process of a test run.
 * For expTestRunDatabaseChildTest.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
require dirname( __DIR__, 5 ) . '/lib/ezdb/classes/exptestrundatabase.php';
$sent = array();
foreach ( $_SERVER as $name => $value )
    if ( stripos( $name, 'EXP_TEST_RUN' ) !== false )
        $sent[] = $name;
header( 'Content-Type: application/json' );
echo json_encode( array( 'active' => expTestRunDatabase::isActive(), 'sent' => $sent,
                         'reason' => expTestRunDatabase::serverReason( 'mysql', 'db.example', 3306, '', 'site' ) ) );
