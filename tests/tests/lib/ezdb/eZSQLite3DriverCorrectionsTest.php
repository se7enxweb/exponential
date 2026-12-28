<?php
/**
 * The SQLite driver: a read that fails part way, a busy encrypted database, removeDatabase() and journal_mode.
 *
 *  SDC-01  arrayQuery(): a read that fails after its first rows is a failure, not a shorter result
 *  SDC-02  ... and is a failure of the transaction it runs in
 *  SDC-03  an encrypted database that is locked while it is opened is "busy" (5), not "a wrong key" (26)
 *  SDC-04  removeDatabase() leaves foreign_keys as it was
 *  SDC-05  SQLitePragmas[]=journal_mode=... does not take the file out of WAL mode, not even for a moment
 *  SDC-06  a new lock file has the read and write rights of the database file, whatever the umask, and its owner when
 *          root makes it, and never more than EZP_FILE_MODE_MAX; one that is there stays as it is; a link to nothing
 *          is not followed
 *  SDC-07  a lock file that cannot be opened is said once, and the save works
 *
 * Database: SQLite files in var/tmp. SDC-03 answers PRAGMA cipher_version itself, as SQLCipher would.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZSQLite3CorrectionsTestDriver extends eZSQLite3DB
{
    public function tryKey( $connection )
    {
        return $this->applyEncryptionKey( $connection );
    }

    /** @var string[] the lock files lockFileRefused() was called for */
    public $refused = array();

    protected function lockFileRefused( $lock )
    {
        $this->refused[] = basename( $lock );
    }

    public function pragmasAgain()
    {
        $this->applyPragmas();
    }
}

/** A connection that says it is SQLCipher */
class eZSQLite3CorrectionsTestCipher extends SQLite3
{
    #[\ReturnTypeWillChange]
    public function querySingle( $query, $entireRow = false )
    {
        return $query === 'PRAGMA cipher_version' ? '4.6.1 community' : parent::querySingle( $query, $entireRow );
    }
}

class eZSQLite3DriverCorrectionsTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $this->dir = realpath( dirname( __DIR__, 4 ) ) . '/var/tmp/sqlite-corrections-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir, 0775, true );
    }

    protected function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        if ( $this->dir === null )
            return;
        foreach ( (array)glob( $this->dir . '/*' ) as $file )
            unlink( $file );
        rmdir( $this->dir );
    }

    private function connect()
    {
        $db = new eZSQLite3CorrectionsTestDriver( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => $this->dir . '/site.db',
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        $this->assertTrue( $db->isConnected() );
        return $db;
    }

    /** SDC-06 */
    public function testANewLockFileHasTheRightsOfTheDatabase()
    {
        if ( DIRECTORY_SEPARATOR === '\\' || PHP_ZTS )
            $this->markTestSkipped( 'Rights and a umask of its own: not on Windows and not with threads' );
        $file = $this->dir . '/site.db';
        $umask = umask( 077 );
        try
        {
            foreach ( array( array( 0664, 0077, 0664 ), array( 0600, 0000, 0600 ), array( 0775, 0022, 0664 ) ) as $case )
            {
                foreach ( (array)glob( $this->dir . '/*' ) as $old )
                    unlink( $old );
                touch( $file );
                chmod( $file, $case[0] );
                $root = function_exists( 'posix_geteuid' ) && posix_geteuid() === 0;
                if ( $root )
                {
                    chgrp( $file, 65534 );
                    chown( $file, 65534 );
                }
                umask( $case[1] );
                $db = $this->connect();
                $db->query( 'CREATE TABLE t ( x INTEGER )' );
                $db->close();
                $this->assertSame( $case[1], umask(), 'the umask is given back' );
                clearstatcache();
                foreach ( array( 'writer-lock', 'writer-queue' ) as $suffix )
                {
                    $this->assertSame( decoct( $case[2] ), decoct( fileperms( "$file.$suffix" ) & 0777 ), $suffix );
                    $this->assertSame( array( fileowner( $file ), filegroup( $file ) ), array( fileowner( "$file.$suffix" ), filegroup( "$file.$suffix" ) ), $suffix );
                }
            }
        }
        finally
        {
            umask( $umask );
        }
    }

    /** SDC-06 */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState( false )]
    public function testANewLockFileKeepsToTheLimitForFiles()
    {
        if ( DIRECTORY_SEPARATOR === '\\' || PHP_ZTS )
            $this->markTestSkipped( 'Rights and a umask of its own: not on Windows and not with threads' );
        if ( defined( 'EZP_FILE_MODE_MAX' ) || defined( 'EZP_DIR_MODE_MAX' ) )
            $this->markTestSkipped( 'config.php of this installation sets the limits' );
        define( 'EZP_FILE_MODE_MAX', 0640 );
        $file = $this->dir . '/site.db';
        touch( $file );
        chmod( $file, 0666 );
        $db = $this->connect();
        $this->assertTrue( $db->query( 'CREATE TABLE t ( x INTEGER )' ) );
        $db->close();
        clearstatcache();
        foreach ( array( 'writer-lock', 'writer-queue' ) as $suffix )
            $this->assertSame( '640', decoct( fileperms( "$file.$suffix" ) & 0777 ), $suffix );
    }

    /** SDC-06 */
    public function testALockFileThatIsThereStaysAsItIs()
    {
        if ( DIRECTORY_SEPARATOR === '\\' )
            $this->markTestSkipped( 'Rights: not on Windows' );
        $file = $this->dir . '/site.db';
        touch( $file );
        chmod( $file, 0664 );
        touch( $file . '.writer-lock' );
        chmod( $file . '.writer-lock', 0640 );
        symlink( $this->dir . '/planted', $file . '.writer-queue' );
        $before = stat( $file . '.writer-lock' );
        $db = $this->connect();
        $this->assertTrue( $db->query( 'CREATE TABLE t ( x INTEGER )' ) );
        $db->close();
        clearstatcache();
        $after = stat( $file . '.writer-lock' );
        $this->assertSame( array( $before['mode'], $before['uid'], $before['gid'], $before['ino'] ), array( $after['mode'], $after['uid'], $after['gid'], $after['ino'] ) );
        $this->assertTrue( is_link( $file . '.writer-queue' ) );
        $this->assertFileDoesNotExist( $this->dir . '/planted', 'a link to nothing is not followed' );
        unlink( $file . '.writer-queue' );
    }

    /** SDC-07 */
    public function testALockFileThatCannotBeOpenedIsSaid()
    {
        if ( DIRECTORY_SEPARATOR === '\\' || !function_exists( 'posix_geteuid' ) || posix_geteuid() === 0 )
            $this->markTestSkipped( 'Needs a user whom rights can stop' );
        $file = $this->dir . '/site.db';
        touch( $file . '.writer-lock' );
        chmod( $file . '.writer-lock', 0 );
        $db = $this->connect();
        $this->assertTrue( $db->query( 'CREATE TABLE t ( x INTEGER )' ) );
        $this->assertTrue( $db->query( 'INSERT INTO t VALUES ( 1 )' ), 'the save works' );
        $db->close();
        $this->assertSame( array( 'site.db.writer-lock' ), $db->refused );
    }

    /** A table whose second row makes abs( x ) overflow */
    private function overflowTable( $db )
    {
        $db->query( 'CREATE TABLE t ( id INTEGER PRIMARY KEY, x INTEGER )' );
        $db->query( 'INSERT INTO t ( x ) VALUES ( 7 ), ( ' . PHP_INT_MIN . ' ), ( 8 )' );
    }

    /** SDC-01 */
    public function testAReadThatFailsPartWayIsAFailure()
    {
        $db = $this->connect();
        $this->overflowTable( $db );
        $this->assertFalse( $db->arrayQuery( 'SELECT abs( x ) AS a FROM t ORDER BY id' ) );
        $this->assertStringContainsString( 'integer overflow', $db->errorMessage() );
        // reads that end as they should, before and after
        $this->assertSame( array( array( 'a' => 7 ), array( 'a' => 8 ) ), $db->arrayQuery( 'SELECT abs( x ) AS a FROM t WHERE id <> 2 ORDER BY id' ) );
        $this->assertSame( array(), $db->arrayQuery( 'SELECT id FROM t WHERE id > 99' ) );
        $this->assertCount( 1, $db->arrayQuery( 'SELECT id FROM t ORDER BY id', array( 'limit' => 1 ) ) );
        $db->close();
    }

    /** SDC-02 */
    public function testAReadThatFailsPartWayFailsItsTransaction()
    {
        $db = $this->connect();
        $this->overflowTable( $db );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        $db->begin();
        $db->query( 'INSERT INTO t ( x ) VALUES ( 9 )' );
        try
        {
            $db->arrayQuery( 'SELECT abs( x ) AS a FROM t ORDER BY id' );
            $this->fail( 'the shortened result was returned' );
        }
        catch ( eZDBException $e )
        {
            $this->assertStringContainsString( 'integer overflow', $e->getMessage() );
        }
        $this->assertSame( array( array( 'n' => 3 ) ), $db->arrayQuery( 'SELECT count(*) AS n FROM t' ) );
        $db->close();
    }

    /** SDC-03 */
    public function testABusyEncryptedDatabaseIsNotAWrongKey()
    {
        $db = $this->connect();
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteEncryptionKey', 'a passphrase' );
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteCLIBusyTimeout', '200' );
        $file = $this->dir . '/other.db';
        $holder = new SQLite3( $file );
        $holder->exec( 'CREATE TABLE t ( id INTEGER )' );
        $holder->exec( 'BEGIN EXCLUSIVE' );

        $connection = new eZSQLite3CorrectionsTestCipher( $file );
        $this->assertFalse( $db->tryKey( $connection ) );
        $this->assertStringStartsWith( 'database is busy: ', $db->errorMessage() );
        $this->assertSame( 5, (int)$db->errorNumber() );
        $connection->close();

        $holder->exec( 'COMMIT' );
        $connection = new eZSQLite3CorrectionsTestCipher( $file );
        $this->assertTrue( $db->tryKey( $connection ) );
        $connection->close();
        $holder->close();

        // a file that cannot be read with the key keeps its message
        file_put_contents( $this->dir . '/unreadable.db', str_repeat( 'not a database. ', 512 ) );
        $connection = new eZSQLite3CorrectionsTestCipher( $this->dir . '/unreadable.db' );
        $this->assertFalse( $db->tryKey( $connection ) );
        $this->assertStringContainsString( 'a wrong key', $db->errorMessage() );
        $this->assertSame( 26, (int)$db->errorNumber() );
        $connection->close();
        $db->close();
    }

    /** SDC-04 */
    public function testRemoveDatabaseKeepsTheForeignKeySetting()
    {
        $db = $this->connect();
        foreach ( array( 0, 1 ) as $value )
        {
            $db->DBConnection->exec( "PRAGMA foreign_keys = $value" );
            $db->query( 'CREATE TABLE t ( id INTEGER PRIMARY KEY )' );
            $this->assertTrue( $db->removeDatabase( 'site.db' ) );
            $this->assertSame( array(), $db->arrayQuery( "SELECT name FROM sqlite_master" ) );
            $this->assertSame( $value, (int)$db->DBConnection->querySingle( 'PRAGMA foreign_keys' ) );
        }
        $db->close();
    }

    /** SDC-05 */
    public function testAJournalModeSettingDoesNotLeaveWal()
    {
        $this->connect()->close();
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLitePragmas', array( 'journal_mode=delete', 'cache_size=-1024' ) );
        $db = $this->connect();
        $db->pragmasAgain();
        $this->assertSame( 'wal', $db->DBConnection->querySingle( 'PRAGMA journal_mode' ) );
        $this->assertSame( -1024, (int)$db->DBConnection->querySingle( 'PRAGMA cache_size' ) );
        $db->close();
    }
}
