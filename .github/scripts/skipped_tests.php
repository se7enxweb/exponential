<?php
/**
 * Fails a CI job in which more tests are skipped than are known. A skipped test is green, so a test that no longer runs
 * anywhere is not seen otherwise.
 *
 * The known numbers are in .github/skipped-tests/<job>.txt, one line per reason: "211 an installed site". The reasons
 * are the keys of $groups, and the text a test gives with its skip decides which one counts. A skipped class counts as
 * one. More than the known number of a reason fails and lists the skipped tests of it, fewer prints a hint.
 *
 * Usage: php .github/scripts/skipped_tests.php .github/skipped-tests/<job>.txt <log of --log-events-text> [<log> ...]
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

// reason => pattern of the text of the skip; the first match counts
$groups = array(
    'an installed site' => '/installed site|live installation|installation database|throwaway (copy of an )?installation|admin siteaccess|^needs a database: |^No database: |installation data|copy of an SQLite database with content|^The installation has no /i',
    'an extension or a program' => '/not (both )?installed|not loaded|is not available|not usable|APCu|AWS SDK|development tools|not linked against|does not require|^needs Git |there is no pdo_|no xsh/i',
    'a server or a service' => '/^No .*(server|servers|node|emulator|Local|target|platform|tests|files?|test against)\b|EXP_[A-Z0-9_<>]+|-compatible store|opt-in|replica set|standalone|configured for the tests|names a database server|does not answer|^This run /i',
    'another system or user' => '/Windows|Unix|POSIX|Linux|\broot\b|pcntl|locale|Elsewhere|symbolic links|git checkout|journald|Oracle driver/i',
    'other' => '//',
);

$arguments = array_slice( $argv, 1 );
$knownFile = (string)array_shift( $arguments );
if ( !is_file( $knownFile ) || count( $arguments ) === 0 )
{
    fwrite( STDERR, "Usage: php .github/scripts/skipped_tests.php .github/skipped-tests/<job>.txt <event log> [<event log> ...]\n" );
    exit( 2 );
}

$known = array_fill_keys( array_keys( $groups ), 0 );
foreach ( file( $knownFile, FILE_IGNORE_NEW_LINES ) as $number => $line )
{
    $line = trim( $line );
    if ( $line === '' || $line[0] === '#' )
        continue;
    if ( !preg_match( '/^(\d+)\s+(.+)$/', $line, $match ) || !isset( $known[$match[2]] ) )
    {
        fwrite( STDERR, "$knownFile, line " . ( $number + 1 ) . ': a number and one of these reasons: ' . implode( ', ', array_keys( $groups ) ) . "\n" );
        exit( 2 );
    }
    $known[$match[2]] = (int)$match[1];
}

$skipped = array_fill_keys( array_keys( $groups ), array() );
$add = function ( $test, $text ) use ( $groups, &$skipped )
{
    foreach ( $groups as $group => $pattern )
        if ( preg_match( $pattern, $text ) )
            break;
    $skipped[$group][] = $test . ': ' . substr( $text, 0, 160 );
};
foreach ( $arguments as $log )
{
    // a line at a time, and only its start: PHPUnit 10 writes every assertion with its values, gigabytes in all
    $file = is_readable( $log ) ? fopen( $log, 'rb' ) : false;
    $ended = false;
    $test = null;
    $newLine = true;
    while ( $file && ( $line = fgets( $file, 4096 ) ) !== false )
    {
        $start = $newLine;
        $newLine = substr( $line, -1 ) === "\n";
        if ( !$start )
            continue;
        if ( $test !== null )
        {
            // the line after a skipped test is its reason
            $add( $test, trim( $line ) );
            $test = null;
        }
        elseif ( preg_match( '/^Test Skipped \((.+)\)\r?$/', $line, $match ) )
            $test = $match[1];
        elseif ( preg_match( '/^Test Suite Skipped \(([^,]+), (.+)$/', $line, $match ) )
            // a skipped class has its reason in the same line
            $add( $match[1], rtrim( $match[2], ")\r" ) );
        elseif ( strpos( $line, 'Test Runner Finished' ) === 0 )
            $ended = true;
    }
    if ( $file )
        fclose( $file );
    // without the end of the run the number says nothing
    if ( !$ended )
    {
        echo '::error::', basename( $log ), " is missing or has no end: the skipped tests cannot be counted\n";
        exit( 1 );
    }
}

$failed = false;
echo basename( $knownFile, '.txt' ), ": skipped tests (known)\n";
foreach ( $skipped as $group => $tests )
{
    printf( "%6d (%d) %s\n", count( $tests ), $known[$group], $group );
    if ( count( $tests ) <= $known[$group] )
        continue;
    $failed = true;
    echo implode( "\n", $tests ), "\n";
    echo '::error::', count( $tests ), ' tests are skipped for the reason "', $group, '", ', $known[$group], " are known. The list is above. Let the new ones run, or raise the number in $knownFile and say why.\n";
}
foreach ( $skipped as $group => $tests )
    if ( count( $tests ) < $known[$group] )
        echo '::notice::Only ', count( $tests ), ' tests are skipped for the reason "', $group, '", ', $known[$group], " are known: lower the number in $knownFile\n";
exit( $failed ? 1 : 0 );
