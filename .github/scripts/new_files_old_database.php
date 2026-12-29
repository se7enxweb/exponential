<?php
/**
 * Pages of an installed site whose database lacks the tables of the languages beyond the 62nd, as a site has it that
 * gets the new files a moment before the upgrade step has run. The site must answer at the address given. The same pages
 * are drawn before the tables are removed, so that a failure afterward comes from the missing tables.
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

$failed = 0;
$check = function ( $what, $ok, $detail = '' ) use ( &$failed ) {
    echo $ok ? '  PASS  ' : '  FAIL  ', $what, $ok ? '' : " $detail", "\n";
    $failed += $ok ? 0 : 1;
};

$curl = null;
$page = function ( $path, $post = null ) use ( &$curl, $url ) {
    curl_setopt( $curl, CURLOPT_URL, $url . $path );
    if ( $post === null )
        curl_setopt( $curl, CURLOPT_HTTPGET, true );
    else
        curl_setopt( $curl, CURLOPT_POSTFIELDS, http_build_query( $post ) );
    $body = (string)curl_exec( $curl );
    $status = (int)curl_getinfo( $curl, CURLINFO_RESPONSE_CODE );
    $title = preg_match( '#<title>(.*?)</title>#s', $body, $match ) ? trim( $match[1] ) : 'no title';
    return array( $status, $body, "(status $status, " . strlen( $body ) . " bytes, \"$title\" at " . curl_getinfo( $curl, CURLINFO_EFFECTIVE_URL ) . ')' );
};

// the code of an authenticator app (RFC 6238); each is accepted once, so every sign-in waits for a new one
$secret = '';
$usedStep = 0;
$code = function () use ( &$secret, &$usedStep ) {
    while ( intdiv( time(), 30 ) <= $usedStep )
        sleep( 1 );
    $usedStep = intdiv( time(), 30 );
    $bits = '';
    foreach ( str_split( $secret ) as $letter )
        $bits .= str_pad( decbin( (int)strpos( 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $letter ) ), 5, '0', STR_PAD_LEFT );
    $key = '';
    foreach ( str_split( substr( $bits, 0, 8 * intdiv( strlen( $bits ), 8 ) ), 8 ) as $byte )
        $key .= chr( (int)bindec( $byte ) );
    $hash = hash_hmac( 'sha1', pack( 'J', $usedStep ), $key, true );
    $number = unpack( 'N', substr( $hash, ord( $hash[19] ) & 15, 4 ) );
    return str_pad( (string)( ( $number[1] & 0x7fffffff ) % 1000000 ), 6, '0', STR_PAD_LEFT );
};

// a session of its own; a new site asks the administrator to set up the second step first, and later for its code
$signIn = function () use ( &$curl, &$secret, $page, $code, $login, $password ) {
    $curl = curl_init();
    curl_setopt_array( $curl, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 300 ) );
    list( , $body ) = $page( '/admin/user/login', array( 'Login' => $login, 'Password' => $password, 'LoginButton' => 'Log in' ) );
    if ( preg_match( '#<input[^>]*name="Secret"[^>]*value="([^"]+)"#', $body, $match ) )
    {
        $secret = strtoupper( (string)preg_replace( '/[\s=]+/', '', $match[1] ) );
        $page( '/admin/user2fa/setup', array( 'Method' => 'totp', 'Secret' => $match[1], 'Code' => $code(), 'SetupButton' => '1' ) );
    }
    elseif ( strpos( $body, 'name="VerifyButton"' ) !== false && $secret !== '' )
        $page( '/admin/user2fa/verify', array( 'Code' => $code(), 'VerifyButton' => '1' ) );
};

// the pages that have to be there with the tables and without them; $missing: the tables, '' when all are there
$pages = function ( $when, $missing ) use ( $page, $check, $signIn ) {
    $signIn();
    foreach ( array( 'the front page' => '/', 'a page of the site' => '/content/view/full/2' ) as $what => $path )
    {
        list( $status, $body, $detail ) = $page( $path );
        $check( "$when: $what ($path) is drawn", $status === 200 && strpos( $body, '</html>' ) !== false, $detail );
    }
    list( $status, $body, $detail ) = $page( '/admin/content/view/full/2' );
    $check( "$when: a page of the administration is drawn, signed in", $status === 200 && strpos( $body, 'name="Password"' ) === false && strpos( $body, 'user/logout' ) !== false && strpos( $body, '</html>' ) !== false, $detail );
    list( $status, $body, $detail ) = $page( '/admin/content/translations' );
    $check( "$when: the languages page is drawn", $status === 200 && strpos( $body, 'id="language-extra"' ) !== false && strpos( $body, '</html>' ) !== false, $detail );
    if ( $missing === '' )
        $check( "$when: it names no missing table", strpos( $body, 'missing in the database' ) === false, $detail );
    else
        $check( "$when: it says that the tables are missing", strpos( $body, "missing in the database: $missing" ) !== false, $detail );
};

// before this process opens the database: an embedded one lets one process write
$pages( 'with the tables', '' );
if ( $failed )
{
    echo "The pages fail with the tables already; nothing was removed.\n";
    exit( 1 );
}

require_once 'autoload.php';
$script = eZScript::instance( array( 'description' => 'Pages without the new tables', 'use-session' => false, 'use-modules' => false, 'use-extensions' => true ) );
$script->startup();
$script->initialize();

$db = eZDB::instance();
$tables = ( new expUpgradeStepExtraLanguageTables() )->tables();
foreach ( $tables as $table )
{
    $there = expKernelTableSchema::exists( $table, $db, true );
    $db->query( "DROP TABLE $table" );
    $check( "$table was there and is removed", $there === true && expKernelTableSchema::exists( $table, $db, true ) === false );
}
$db->close(); // the pages need it now
passthru( escapeshellarg( PHP_BINARY ) . ' bin/php/ezcache.php --clear-all --allow-root-user', $exit );
$check( 'the caches are cleared', $exit === 0 );

$logs = array( 'var/log/error.log', 'var/log/php-server.log' );
$sizes = array();
clearstatcache();
foreach ( $logs as $log )
    $sizes[$log] = is_file( $log ) ? filesize( $log ) : 0;

$pages( 'without the tables', implode( ', ', $tables ) );

$errors = array();
foreach ( $logs as $log )
    if ( is_file( $log ) )
        $errors = array_merge( $errors, preg_grep( '/\b(' . implode( '|', $tables ) . ')\b|Fatal error|Uncaught/', explode( "\n", (string)file_get_contents( $log, false, null, $sizes[$log] ) ) ) );
$check( 'no log names one of the tables, and nothing ended with an error', $errors === array(), "\n" . implode( "\n", array_slice( $errors, 0, 20 ) ) );

$script->shutdown( $failed ? 1 : 0 );
