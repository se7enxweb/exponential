<?php
/**
 * Pages of an installed site whose database lacks the tables of the languages beyond the 62nd, as a site has it that
 * gets the new files a moment before the upgrade step has run. The site must answer at the address given.
 *
 * Only for a throwaway site of CI: it removes the five tables.
 *
 * Usage: php .github/scripts/new_files_old_database.php http://127.0.0.1:8080 admin <password>
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

if ( getenv( 'CI' ) === false )
{
    fwrite( STDERR, "Only for CI: this removes tables.\n" );
    exit( 2 );
}
list( , $url, $login, $password ) = $argv;

require_once 'autoload.php';
$script = eZScript::instance( array( 'description' => 'Pages without the new tables', 'use-session' => false, 'use-modules' => false, 'use-extensions' => true ) );
$script->startup();
$script->initialize();

$failed = 0;
$check = function ( $what, $ok, $detail = '' ) use ( &$failed ) {
    echo $ok ? '  PASS  ' : '  FAIL  ', $what, $ok ? '' : " $detail", "\n";
    $failed += $ok ? 0 : 1;
};

$db = eZDB::instance();
$tables = ( new expUpgradeStepExtraLanguageTables() )->tables();
foreach ( $tables as $table )
{
    $there = expKernelTableSchema::exists( $table, $db, true );
    $db->query( "DROP TABLE $table" );
    $check( "$table was there and is removed", $there === true && expKernelTableSchema::exists( $table, $db, true ) === false );
}
$db->close(); // an embedded database lets one process write
passthru( escapeshellarg( PHP_BINARY ) . ' bin/php/ezcache.php --clear-all --allow-root-user', $code );
$check( 'the caches are cleared', $code === 0 );

$logs = array( 'var/log/error.log', 'var/log/php-server.log' );
$sizes = array();
foreach ( $logs as $log )
    $sizes[$log] = is_file( $log ) ? filesize( $log ) : 0;

$cookies = tempnam( sys_get_temp_dir(), 'cookies' );
$curl = curl_init();
curl_setopt_array( $curl, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => $cookies, CURLOPT_COOKIEJAR => $cookies, CURLOPT_TIMEOUT => 300 ) );
$page = function ( $path, $post = null ) use ( $curl, $url ) {
    curl_setopt( $curl, CURLOPT_URL, $url . $path );
    if ( $post === null )
        curl_setopt( $curl, CURLOPT_HTTPGET, true );
    else
        curl_setopt( $curl, CURLOPT_POSTFIELDS, http_build_query( $post ) );
    $body = (string)curl_exec( $curl );
    return array( (int)curl_getinfo( $curl, CURLINFO_RESPONSE_CODE ), $body );
};

foreach ( array( 'the front page' => '/', 'a page of the site' => '/content/view/full/2' ) as $what => $path )
{
    list( $code, $body ) = $page( $path );
    $check( "$what ($path) is drawn", $code === 200 && strpos( $body, '</html>' ) !== false, "(status $code, " . strlen( $body ) . ' bytes)' );
}
$page( '/admin/user/login', array( 'Login' => $login, 'Password' => $password, 'LoginButton' => 'Log in' ) );
list( $code, $body ) = $page( '/admin/content/view/full/2' );
$check( 'a page of the administration is drawn, signed in', $code === 200 && strpos( $body, 'name="Password"' ) === false && strpos( $body, '</html>' ) !== false, "(status $code)" );
list( $code, $body ) = $page( '/admin/content/translations' );
$check( 'the languages page is drawn', $code === 200 && strpos( $body, 'id="language-extra"' ) !== false && strpos( $body, '</html>' ) !== false, "(status $code, " . strlen( $body ) . ' bytes)' );
$check( 'it says that the tables are missing', strpos( $body, 'missing in the database: ' . implode( ', ', $tables ) ) !== false );

$errors = array();
foreach ( $logs as $log )
    if ( is_file( $log ) )
        $errors = array_merge( $errors, preg_grep( '/\b(' . implode( '|', $tables ) . ')\b|Fatal error|Uncaught/', explode( "\n", (string)file_get_contents( $log, false, null, $sizes[$log] ) ) ) );
$check( 'no log names one of the tables, and nothing ended with an error', $errors === array(), "\n" . implode( "\n", array_slice( $errors, 0, 20 ) ) );

$script->shutdown( $failed ? 1 : 0 );
