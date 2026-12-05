<?php
/**
 * The migration run of an installation under a PHP without a php.ini (the static PHP 8.5 of the installer: 128 MB,
 * a fixed extension list). No server; the SQLite check uses a file under var/tmp, removed afterwards.
 *
 *  SP-1 expMigrationProcess::phpError(): the error PHP stopped with is found in the output of a run that printed no
 *       report, also before the kernel's "did not finish its request" notice and its colour codes; '' without one
 *  SP-2 expMigrationProcess::missingExtension(): an undefined function or a missing class of a known extension names
 *       the extension; anything else names none
 *  SP-3 expMigrationInstall::message(): a run without a report gives that error, never only "exit 255"
 *  SP-4 the SQLite marker of a caption reads a table a page at a time: a table of more rows than a page gives the
 *       digest of every row (the same as reading the table at once), a change in its last row changes it, and the
 *       memory it takes does not grow with the table
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expMigrationStaticPhpTest extends PHPUnit\Framework\TestCase
{
    /** What the static PHP 8.5 printed when the caption of the installer's run ran out of memory (paths shortened). */
    const FATAL_OUTPUT = "With great power comes great responsibility.\nYou have 10 seconds to break the script (press Ctrl-C).\n\n"
                       . "Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 20480 bytes) in /x/lib/ezdb/classes/ezsqlite3db.php on line 962\n"
                       . "Stack trace:\n#0 /x/lib/ezdb/classes/ezsqlite3db.php(962): SQLite3Result->fetchArray(1)\n#1 {main}\n\n"
                       . "\x1b[1;38mFatal error\x1b[0;39m: Exponential did not finish its request\n"
                       . "\x1b[0;39mThe execution of Exponential was abruptly ended, the debug output is present below.\x1b[0;39m\n";

    /** @var string|null */
    private $dir;

    protected function tearDown(): void
    {
        if ( $this->dir !== null && is_dir( $this->dir ) )
        {
            foreach ( glob( $this->dir . '/*' ) as $file )
                unlink( $file );
            rmdir( $this->dir );
        }
    }

    /** SP-1 */
    public function testPhpError()
    {
        $this->assertSame( 'Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 20480 bytes) in /x/lib/ezdb/classes/ezsqlite3db.php on line 962',
                           expMigrationProcess::phpError( self::FATAL_OUTPUT ) );
        $this->assertSame( 'Parse error: syntax error, unexpected token "}" in /x/a.php on line 3',
                           expMigrationProcess::phpError( "PHP Parse error: syntax error, unexpected token \"}\" in /x/a.php on line 3\n" ) );
        $this->assertSame( "Fatal error: Uncaught RuntimeException: no table in /x/b.php:4",
                           expMigrationProcess::phpError( "a\nFatal error: Uncaught RuntimeException: no table in /x/b.php:4\nStack trace:\n" ) );
        // the kernel's notice alone is no error to report
        $this->assertSame( '', expMigrationProcess::phpError( "\x1b[1;38mFatal error\x1b[0;39m: Exponential did not finish its request\n" ) );
        $this->assertSame( '', expMigrationProcess::phpError( "just some output\nexit\n" ) );
    }

    /** SP-2 */
    public function testMissingExtension()
    {
        $this->assertSame( 'intl', expMigrationProcess::missingExtension( 'Fatal error: Uncaught Error: Class "Collator" not found in /x/c.php:2' ) );
        $this->assertSame( 'sqlite3', expMigrationProcess::missingExtension( 'Fatal error: Uncaught Error: Class "SQLite3" not found in /x/c.php:2' ) );
        $this->assertSame( 'mbstring', expMigrationProcess::missingExtension( 'Fatal error: Uncaught Error: Call to undefined function mb_strtolower() in /x/c.php:2' ) );
        $this->assertSame( 'sodium', expMigrationProcess::missingExtension( 'Fatal error: Uncaught Error: Call to undefined function sodium_crypto_box() in /x:1' ) );
        $this->assertSame( '', expMigrationProcess::missingExtension( 'Fatal error: Uncaught Error: Class "expNoSuchClass" not found in /x/c.php:2' ) );
        $this->assertSame( '', expMigrationProcess::missingExtension( 'Fatal error: Allowed memory size of 134217728 bytes exhausted' ) );
        $this->assertSame( 'Fatal error: Uncaught Error: Call to undefined function posix_getpwuid() in /x:1 (the PHP extension posix is missing)',
                           expMigrationProcess::phpError( "Fatal error: Uncaught Error: Call to undefined function posix_getpwuid() in /x:1\n" ) );
    }

    /** SP-3 */
    public function testInstallMessageGivesTheError()
    {
        $this->assertSame( 'the migration run printed no report (exit 255): Fatal error: Allowed memory size of 134217728 bytes exhausted '
                           . '(tried to allocate 20480 bytes) in /x/lib/ezdb/classes/ezsqlite3db.php on line 962',
                           expMigrationInstall::message( 255, null, self::FATAL_OUTPUT ) );
        // no PHP error in the output: its last lines, as before
        $this->assertSame( 'the migration run printed no report (exit 3): b | c | d', expMigrationInstall::message( 3, null, "a\nb\nc\nd\n" ) );
    }

    /** SP-4 */
    public function testSqliteMarkerReadsATablePageByPage()
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/migration-static-php-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0775, true );
        $file = $this->dir . '/marker.sqlite';
        $rows = 3 * expMigrationCaption::SQLITE_MARKER_PAGE_ROWS + 7;
        $raw = new SQLite3( $file );
        $raw->exec( 'CREATE TABLE ezsearch_object_word_link (id INTEGER PRIMARY KEY, word_id INTEGER, placement INTEGER, identifier TEXT)' );
        $raw->exec( 'CREATE TABLE ezsession (session_key TEXT, data TEXT)' );
        $raw->exec( 'BEGIN' );
        for ( $i = 1; $i <= $rows; $i++ )
            $raw->exec( "INSERT INTO ezsearch_object_word_link VALUES ($i, " . ( $i * 7 ) . ", $i, 'w$i')" );
        $raw->exec( "INSERT INTO ezsession VALUES ('k', 'ignored')" );
        $raw->exec( 'COMMIT' );

        // the digest the marker gave when it read every table at once
        $expected = hash_init( 'sha256' );
        hash_update( $expected, "\n#ezsearch_object_word_link\n" );
        $all = $raw->query( 'SELECT * FROM "ezsearch_object_word_link"' );
        while ( $r = $all->fetchArray( SQLITE3_ASSOC ) )
            hash_update( $expected, serialize( array_values( $r ) ) );
        $expected = 'sqlite:' . hash_final( $expected );

        $db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $file,
                                      'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                      'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                      'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                      'use_persistent_connection' => false, 'show_errors' => false ) );
        try
        {
            $caption = new expMigrationCaption( new expMigrationContext( $db, false, array( 'root' => $this->dir, 'run-id' => '20261204-120000-abcdef' ) ),
                                                array( 'trees' => array() ) );
            $marker = new ReflectionMethod( $caption, 'databaseMarker' );
            if ( PHP_VERSION_ID < 80100 )
                $marker->setAccessible( true );

            if ( function_exists( 'memory_reset_peak_usage' ) )
                memory_reset_peak_usage();
            $before = memory_get_usage();
            $first = $marker->invoke( $caption );
            $this->assertSame( $expected, $first, 'every row of every table not ignored, in the order of a full read' );
            if ( function_exists( 'memory_reset_peak_usage' ) )
                $this->assertLessThan( 4 * 1048576, memory_get_peak_usage() - $before, 'a page at a time, not the whole table' );

            $raw->exec( "UPDATE ezsearch_object_word_link SET identifier = 'changed' WHERE id = $rows" );
            $this->assertNotSame( $first, $marker->invoke( $caption ), 'the last row of the last page counts' );
            $raw->exec( "UPDATE ezsession SET data = 'still ignored'" );
            $raw->exec( "UPDATE ezsearch_object_word_link SET identifier = 'w$rows' WHERE id = $rows" );
            $this->assertSame( $first, $marker->invoke( $caption ), 'an ignored table does not count' );
        }
        finally
        {
            $db->close();
            $raw->close();
        }
    }
}
