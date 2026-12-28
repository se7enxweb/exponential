<?php
/**
 * The SQLite driver's lock files and the end of its transactions.
 *
 *  SLC-01  lockFilePath() in a lock directory: one name for a file, however its path is written (absolute, relative,
 *          through a linked directory, through a link to the file); the name of a plain absolute path is unchanged
 *  SLC-02  ... and next to the database, where a link to the file uses the lock of the file
 *  SLC-03  a COMMIT that fails: an exception (never "true"), nothing stored, the write lock given back, and the next
 *          transaction works
 *  SLC-04  a forked child never releases the writer lock of its parent
 *  SLC-05  a lock file that cannot be locked at all is no queue: the transaction starts at once
 *  SLC-06  a SELECT still being read on the same connection: the transaction fails at once, with that reason
 *  SLC-07  isInTransactionOn(): only while the transaction is open, only for its own file
 *
 * Database: SQLite files in var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** The driver with its lock made visible, and a lock file of the test's choice */
class eZSQLite3LocksTestDriver extends eZSQLite3DB
{
    /** @var resource|null */
    public $GateOfTest = null;

    protected function writerGate()
    {
        return $this->GateOfTest !== null ? $this->GateOfTest : parent::writerGate();
    }

    public function releaseGate()
    {
        $this->releaseWriterGate();
    }
}

class eZSQLite3LocksAndCommitTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    /** @var string */
    private $cwd;

    protected function setUp(): void
    {
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $this->cwd = getcwd();
        $this->dir = realpath( dirname( __DIR__, 4 ) ) . '/var/tmp/sqlite-locks-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir . '/data', 0775, true );
        mkdir( $this->dir . '/locks', 0775, true );
    }

    protected function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        if ( $this->dir === null )
            return;
        chdir( $this->cwd );
        foreach ( array( '/data', '/locks', '' ) as $sub )
        {
            foreach ( (array)glob( $this->dir . $sub . '/*' ) as $file )
            {
                if ( is_link( $file ) || is_file( $file ) )
                    unlink( $file );
            }
            rmdir( $this->dir . $sub );
        }
    }

    private function connect()
    {
        $db = new eZSQLite3LocksTestDriver( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => $this->dir . '/data/site.db',
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        $this->assertTrue( $db->isConnected() );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        return $db;
    }

    /** Whether another process could take the writer lock now */
    private function gateIsFree()
    {
        $handle = fopen( $this->dir . '/data/site.db.writer-lock', 'c' );
        $free = flock( $handle, LOCK_EX | LOCK_NB );
        if ( $free )
            flock( $handle, LOCK_UN );
        fclose( $handle );
        return $free;
    }

    /** SLC-01 */
    public function testALockDirectoryHasOneNameForOneFile()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteLockDirectory', $this->dir . '/locks' );
        $file = $this->dir . '/data/site.db';
        // the rule in words of its own: on Windows "/" and lower case, elsewhere the path as it is
        $windows = DIRECTORY_SEPARATOR === '\\';
        $key = $windows ? strtolower( str_replace( '\\', '/', $file ) ) : $file;
        // before the file is there, and after
        foreach ( array( false, true ) as $made )
        {
            if ( $made )
            {
                touch( $file );
                symlink( $file, $this->dir . '/other-name.db' );
            }
            else
                symlink( $this->dir . '/data', $this->dir . '/linked' );
            $name = $this->dir . '/locks/site.db-' . substr( md5( $key ), 0, 8 ) . '.writer-lock';
            $this->assertSame( $name, eZSQLite3DB::lockFilePath( $file, 'writer-lock' ), 'a plain absolute path has the name it had' );
            $this->assertSame( $name, eZSQLite3DB::lockFilePath( $this->dir . '/linked/site.db', 'writer-lock' ) );
            $this->assertSame( $name, eZSQLite3DB::lockFilePath( $this->dir . '/data/../data/site.db', 'writer-lock' ) );
            if ( $windows )
            {
                $this->assertSame( $name, eZSQLite3DB::lockFilePath( str_replace( '/', '\\', $file ), 'writer-lock' ), 'backslashes only' );
                $this->assertSame( $name, eZSQLite3DB::lockFilePath( str_replace( '\\', '/', $file ), 'writer-lock' ), 'slashes only' );
                $this->assertSame( $name, eZSQLite3DB::lockFilePath( lcfirst( $file ), 'writer-lock' ), 'the drive in lower case' );
                $this->assertSame( $name, eZSQLite3DB::lockFilePath( strtoupper( dirname( $file ) ) . '/site.db', 'writer-lock' ), 'directories in upper case' );
            }
            chdir( $this->dir );
            $this->assertSame( $name, eZSQLite3DB::lockFilePath( 'data/site.db', 'writer-lock' ) );
            chdir( $this->cwd );
        }
        $this->assertSame( $name, eZSQLite3DB::lockFilePath( $this->dir . '/other-name.db', 'writer-lock' ) );
        $this->assertNotSame( $name, eZSQLite3DB::lockFilePath( $this->dir . '/data/second.db', 'writer-lock' ) );
        // Windows removes a link to a directory as a directory
        $windows ? rmdir( $this->dir . '/linked' ) : unlink( $this->dir . '/linked' );
    }

    /** SLC-01 */
    public function testTheKeyOfAPathOnWindowsAndElsewhere()
    {
        foreach ( array( 'D:\\Sites\\Data\\site.db', 'd:\\sites\\data\\site.db', 'D:/Sites/Data/site.db', 'D:\\Sites/Data\\SITE.DB' ) as $path )
            $this->assertSame( 'd:/sites/data/site.db', eZSQLite3DB::lockKey( $path, true ) );
        $this->assertNotSame( eZSQLite3DB::lockKey( 'D:\\a\\site.db', true ), eZSQLite3DB::lockKey( 'E:\\a\\site.db', true ) );
        $this->assertSame( '/srv/Data/a\\b.db', eZSQLite3DB::lockKey( '/srv/Data/a\\b.db', false ), 'elsewhere both are part of the name' );
    }

    /** SLC-02 */
    public function testALinkToTheFileUsesTheLockOfTheFile()
    {
        $file = $this->dir . '/data/site.db';
        touch( $file );
        symlink( $file, $this->dir . '/link.db' );
        $name = ( DIRECTORY_SEPARATOR === '\\' ? str_replace( '\\', '/', $file ) : $file ) . '.writer-queue';
        $this->assertSame( $name, eZSQLite3DB::lockFilePath( $file, 'writer-queue' ) );
        $this->assertSame( $name, eZSQLite3DB::lockFilePath( $this->dir . '/link.db', 'writer-queue' ) );
        $this->assertSame( 'var/storage/sqlite3/none.db.writer-lock', eZSQLite3DB::lockFilePath( 'var/storage/sqlite3/none.db', 'writer-lock' ) );
    }

    /** SLC-03 */
    public function testAFailedCommitIsReportedAndRolledBack()
    {
        $db = $this->connect();
        $db->query( 'CREATE TABLE parent ( id INTEGER PRIMARY KEY )' );
        $db->query( 'CREATE TABLE child ( id INTEGER PRIMARY KEY, parent_id INTEGER REFERENCES parent ( id ) DEFERRABLE INITIALLY DEFERRED )' );
        $db->query( 'PRAGMA foreign_keys = ON' );
        $db->begin();
        $db->begin();
        $this->assertTrue( $db->query( 'INSERT INTO child VALUES ( 1, 99 )' ), 'a deferred key is checked at COMMIT' );
        $this->assertTrue( $db->commit(), 'the inner commit only counts' );
        $this->assertFalse( $this->gateIsFree() );
        try
        {
            $db->commit();
            $this->fail( 'a COMMIT that SQLite refused was reported as done' );
        }
        catch ( eZDBException $e )
        {
            $this->assertStringStartsWith( 'the transaction could not be committed: ', $e->getMessage() );
            $this->assertStringContainsString( 'FOREIGN KEY', $e->getMessage() );
            $this->assertStringEndsWith( '; the transaction was rolled back', $e->getMessage() );
            $this->assertSame( 19, (int)$e->getCode() );
        }
        $this->assertSame( 0, $db->transactionCounter() );
        $this->assertTrue( $this->gateIsFree(), 'the writer lock is given back' );
        $other = new SQLite3( $this->dir . '/data/site.db' );
        $this->assertTrue( $other->exec( 'INSERT INTO parent VALUES ( 1 )' ), 'another connection can write' );
        $other->close();

        // the next transaction is a whole one
        $db->begin();
        $db->query( 'INSERT INTO child VALUES ( 2, 1 )' );
        $this->assertTrue( $db->commit() );
        $this->assertSame( array( array( 'id' => 2 ) ), $db->arrayQuery( 'SELECT id FROM child' ) );
        $db->close();
    }

    /** SLC-04 */
    public function testAForkedChildKeepsItsParentsLock()
    {
        if ( !function_exists( 'pcntl_fork' ) || !function_exists( 'posix_kill' ) )
            $this->markTestSkipped( 'pcntl and posix are needed' );
        $db = $this->connect();
        $db->query( 'CREATE TABLE t ( id INTEGER PRIMARY KEY )' );
        $db->begin();
        $this->assertFalse( $this->gateIsFree() );
        $pid = pcntl_fork();
        $this->assertNotSame( -1, $pid, 'fork failed' );
        if ( $pid === 0 )
        {
            // what close() and the destructor of the child's copy do with the lock
            $db->releaseGate();
            posix_kill( getmypid(), SIGKILL );
        }
        pcntl_waitpid( $pid, $status );
        $this->assertFalse( $this->gateIsFree(), 'the child released the writer lock of its parent' );
        $db->query( 'INSERT INTO t VALUES ( 1 )' );
        $this->assertTrue( $db->commit() );
        $this->assertTrue( $this->gateIsFree() );
        $db->close();
    }

    /** SLC-05 */
    public function testALockFileThatCannotBeLockedIsNoQueue()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteCLITransactionWait', '2' );
        $db = $this->connect();
        $db->query( 'CREATE TABLE t ( id INTEGER PRIMARY KEY )' );
        // flock() refuses a stream without a file, as NFS refuses an exclusive lock on a file open for reading
        $db->GateOfTest = fopen( 'php://memory', 'r+' );
        $start = microtime( true );
        $db->begin();
        $db->query( 'INSERT INTO t VALUES ( 1 )' );
        $this->assertTrue( $db->commit() );
        $this->assertLessThan( 1, microtime( true ) - $start );
        $this->assertSame( array( array( 'id' => 1 ) ), $db->arrayQuery( 'SELECT id FROM t' ) );
        $db->close();
    }

    /** SLC-06 */
    public function testAnOpenSelectOfTheSameConnectionFailsAtOnce()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'DatabaseSettings', 'SQLiteCLITransactionWait', '3' );
        $db = $this->connect();
        $db->query( 'CREATE TABLE t ( id INTEGER PRIMARY KEY )' );
        $db->query( 'INSERT INTO t VALUES ( 1 ), ( 2 ), ( 3 )' );
        $open = $db->DBConnection->query( 'SELECT id FROM t' );
        $open->fetchArray();
        $other = new SQLite3( $this->dir . '/data/site.db' );
        $this->assertTrue( $other->exec( 'INSERT INTO t VALUES ( 4 )' ) );
        $other->close();
        $start = microtime( true );
        try
        {
            $db->begin();
            $this->fail( 'the transaction started on an old state' );
        }
        catch ( eZDBException $e )
        {
            $this->assertSame( eZSQLite3DB::STALE_SNAPSHOT, $e->getMessage() );
        }
        $this->assertLessThan( 1, microtime( true ) - $start, 'waiting cannot end it' );
        $this->assertTrue( $this->gateIsFree() );
        $open->finalize();
        $db->begin();
        $this->assertTrue( $db->commit() );
        $db->close();
    }

    /** SLC-07 */
    public function testIsInTransactionOn()
    {
        $db = $this->connect();
        $file = $this->dir . '/data/site.db';
        $this->assertFalse( $db->isInTransactionOn( $file ) );
        $db->begin();
        $this->assertTrue( $db->isInTransactionOn( $file ) );
        $this->assertTrue( $db->isInTransactionOn( $this->dir . '/locks/../data/site.db' ) );
        $this->assertFalse( $db->isInTransactionOn( $this->dir . '/data/other.db' ) );
        $this->assertFalse( $db->isInTransactionOn( ':memory:' ) );
        $db->rollback();
        $this->assertFalse( $db->isInTransactionOn( $file ) );
        $db->close();
    }
}
