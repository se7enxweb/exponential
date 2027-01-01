<?php
/**
 * expPlatformChanges on SQLite in process: a SQLite file under var/tmp with the kernel schema, removed afterwards. The
 * checks PC-1 to PC-3 of expPlatformChangesEngineChecks, and:
 *
 *  PC-4 switched off: no query and no file
 *  PC-5 many requests within two seconds: one query; the same in one process, as in a persistent worker, where every
 *       request looks again
 *  PC-6 another process is looking: go on without a query
 *  PC-7 the row cannot be read: nothing expires, the next look is in ten seconds
 *  PC-8 a damaged file and a clock that was set back: looked at again; a file that cannot be written: no query
 *  PC-9 one file for each database
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expPlatformChangesEngineChecks.php';

/** Counts the statements that read the row, and fails them on request */
class expPlatformChangesSqliteTestDB extends eZSQLite3DB
{
    public $looks = 0;
    public $fails = false;

    public function arrayQuery( $sql, $params = array(), $server = false )
    {
        if ( strpos( $sql, 'exp-platform-changes' ) !== false )
        {
            $this->looks++;
            if ( $this->fails )
                return false;
        }
        return parent::arrayQuery( $sql, $params, $server );
    }
}

class expPlatformChangesSqliteTest extends PHPUnit\Framework\TestCase
{
    use expPlatformChangesEngineChecks;

    /** @var expPlatformChangesSqliteTestDB|null */
    private $db;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->db = new expPlatformChangesSqliteTestDB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->runnerDir() . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->changesBegin( $this->db, function () {
            foreach ( array( 'schema.sql', 'cleandata.sql' ) as $sql )
                $this->assertNotFalse( $this->db->insertFile( self::runnerRoot() . '/kernel/sql/sqlite', $sql, false ), "kernel/sql/sqlite/$sql loads" );
        } );
    }

    protected function tearDown(): void
    {
        if ( $this->db )
        {
            $this->changesEnd();
            $this->db->close();
        }
    }

    /** PC-4 */
    public function testSwitchedOff()
    {
        $this->assertMatchesRegularExpression( '/^SharedWithPlatform=disabled$/m', file_get_contents( self::runnerRoot() . '/settings/site.ini' ) );
        eZINI::instance()->setVariable( 'ContentSettings', 'SharedWithPlatform', 'disabled' );
        $this->platformChanges();
        $this->assertFalse( expPlatformChanges::check() );
        $this->assertFalse( expPlatformChanges::check( 'cron' ) );
        $this->assertSame( 0, $this->db->looks );
        $this->assertSame( array(), glob( dirname( expPlatformChanges::filePath() ) . '/platform-changes-*' ) );
    }

    /** PC-5 */
    public function testOneQueryInTwoSecondsAndEveryRequestLooks()
    {
        expPlatformChanges::check();
        for ( $i = 0; $i < 20; $i++ )
            $this->assertFalse( expPlatformChanges::check() );
        $this->assertSame( 1, $this->db->looks );
        // the next requests of the same process: nothing in it remembers that it has looked
        for ( $i = 2; $i < 5; $i++ )
        {
            $this->platformChanges();
            $this->timePasses();
            $this->assertTrue( expPlatformChanges::check() );
            $this->assertSame( $i, $this->db->looks );
        }
    }

    /** PC-6 */
    public function testAnotherProcessIsLooking()
    {
        expPlatformChanges::check();
        $this->platformChanges();
        $this->timePasses();
        $other = fopen( expPlatformChanges::filePath(), 'r' );
        $this->assertTrue( flock( $other, LOCK_EX ) );
        $start = microtime( true );
        $this->assertFalse( expPlatformChanges::check() );
        $this->assertLessThan( 1, microtime( true ) - $start );
        $this->assertSame( 1, $this->db->looks );
        fclose( $other );
        $this->assertTrue( expPlatformChanges::check() );
    }

    /** PC-7 */
    public function testTheRowCannotBeRead()
    {
        expPlatformChanges::check();
        $this->platformChanges();
        $before = eZExpiryHandler::currentValues( self::$keys );
        $this->db->fails = true;
        $this->timePasses();
        $this->assertFalse( expPlatformChanges::check() );
        $this->assertSame( $before, eZExpiryHandler::currentValues( self::$keys ) );
        $this->assertEqualsWithDelta( 10, $this->nextLook(), 1 );
        $this->db->fails = false;
        $this->timePasses();
        $this->assertTrue( expPlatformChanges::check(), 'noticed later, not missed' );
    }

    /** PC-8 */
    public function testTheFile()
    {
        $file = expPlatformChanges::filePath();
        expPlatformChanges::check();
        file_put_contents( $file, 'damaged' );
        $this->assertTrue( expPlatformChanges::check() );
        $this->assertSame( 49, filesize( $file ) );

        $this->platformChanges();
        file_put_contents( $file, preg_replace( '/^\d{11}/', (string)sprintf( '%011d', time() + 3600 ), file_get_contents( $file ) ) );
        $this->assertTrue( expPlatformChanges::check(), 'the clock was set back' );

        // of another user: replaced, as the directory can be written. Not on Windows, where chmod() sets the read-only
        // attribute instead, and a file with it cannot be replaced
        if ( DIRECTORY_SEPARATOR === '/' )
        {
            chmod( $file, 0444 );
            $this->platformChanges();
            $this->timePassesReadOnly( $file );
            $this->assertTrue( expPlatformChanges::check() );
            $this->assertEqualsWithDelta( 2, $this->nextLook(), 1 );
        }

        unlink( $file );
        mkdir( $file );
        $looks = $this->db->looks;
        $this->assertFalse( expPlatformChanges::check() );
        $this->assertSame( $looks, $this->db->looks );
        rmdir( $file );
    }

    private function timePassesReadOnly( $file )
    {
        chmod( $file, 0644 );
        $this->timePasses();
        chmod( $file, 0444 );
    }

    /** PC-9 */
    public function testOneFileForEachDatabase()
    {
        $ini = eZINI::instance();
        $database = $ini->variable( 'DatabaseSettings', 'Database' );
        $file = expPlatformChanges::filePath();
        $ini->setVariable( 'DatabaseSettings', 'Database', 'another' );
        $another = expPlatformChanges::filePath();
        $ini->setVariable( 'DatabaseSettings', 'Database', $database );
        $this->assertNotSame( $file, $another );
        $this->assertSame( dirname( eZExpiryHandler::filePath() ), dirname( $another ) );
        $this->assertNotSame( $file, expPlatformChanges::filePath( 'cron' ) );
    }
}
