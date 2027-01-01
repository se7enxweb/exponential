<?php
/**
 * Loads two DuckDB libraries in one PHP process, as a site and its data connection can do.
 *
 *     php .github/scripts/duckdb_two_libraries.php <first library> <second library> <used|refused>
 *
 * used: both connections answer. refused: the second one fails with a message that names both libraries. PHP must not
 * crash, neither here nor at its end: the exit code is 0 only then.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
chdir( dirname( __DIR__, 2 ) );
require 'autoload.php';

list( , $first, $second, $expected ) = $argv;
$connect = static function ( $library )
{
    $db = new expDuckDBDB( array( 'database' => ':memory:', 'duckdb' => array( 'Library' => $library ) ) );
    $rows = $db->isConnected() ? $db->arrayQuery( 'SELECT version() AS version' ) : array();
    return isset( $rows[0]['version'] ) ? $rows[0]['version'] : null;
};

$version = $connect( $first );
if ( !$version )
{
    echo "$first does not answer\n";
    exit( 1 );
}
new expDuckDBFFI( $first );
try
{
    new expDuckDBFFI( $second );
    $result = $connect( $second ) === $version ? 'used' : 'no answer';
}
catch ( RuntimeException $e )
{
    echo $e->getMessage(), "\n";
    $named = strpos( $e->getMessage(), $second ) !== false && strpos( $e->getMessage(), realpath( $first ) ) !== false;
    $result = $named && $connect( $first ) === $version ? 'refused' : 'another error';
}
echo "$first ($version), then $second: $result, expected: $expected\n";
exit( $result === $expected ? 0 : 1 );
