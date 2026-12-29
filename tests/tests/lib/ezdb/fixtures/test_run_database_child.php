<?php
/**
 * A command of an installation whose settings name a live database: opens eZDB::instance() and prints what came of it.
 * argv: engine, host, port, database. For expTestRunDatabaseChildTest.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
chdir( dirname( __DIR__, 5 ) );
require 'autoload.php';
error_reporting( E_ALL & ~E_DEPRECATED );
$ini = eZINI::instance();
foreach ( array( 'DatabaseImplementation' => $argv[1], 'Server' => $argv[2], 'Port' => $argv[3], 'Database' => $argv[4], 'User' => 'siteuser',
                 'Password' => 'site-secret', 'Socket' => 'disabled', 'ConnectRetries' => '0' ) as $name => $value )
    $ini->setVariable( 'DatabaseSettings', $name, $value );
try
{
    $db = eZDB::instance();
    echo $db->isConnected() ? 'CONNECTED' : 'NOT CONNECTED';
}
catch ( Throwable $e )
{
    echo get_class( $e ), ': ', $e->getMessage();
}
