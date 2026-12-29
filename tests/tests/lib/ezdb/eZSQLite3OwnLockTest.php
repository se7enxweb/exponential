<?php
/**
 * Looking at the database files never costs an open connection its lock.
 *
 * SQLite's locks are POSIX locks: closing any handle of the file drops all locks of the process. Another process that
 * closes the database then deletes the write-ahead log this one still uses, and this one reads "database disk image is
 * malformed" (seen at the end of an installation, after the migrations ran in processes of their own).
 *
 *  SOL-01  after availableDatabases(), checkSQLiteDatabaseFile() and dumpEngine(), while three other processes write one
 *          after the other: the log stays, every read is right, and a write is kept
 *  SOL-02  ... and the same with a connection of PDO, as the cluster's SQLite backend has one
 *  SOL-03  isDatabaseFile(): databases in use and at rest, through a link, empty files, other files
 *
 * Database: SQLite files in var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class eZSQLite3OwnLockTest extends PHPUnit\Framework\TestCase
{
    /** A process that writes one transaction, closes, and prints whether the write-ahead log is still there */
    const WRITER = <<<'PHP'
<?php
$db = new SQLite3( $argv[1] );
$db->busyTimeout( 30000 );
$round = (int)$argv[2];
$ok = $db->exec( "BEGIN IMMEDIATE;
    DELETE FROM link WHERE object % 5 < 4 AND object < 60000;
    INSERT INTO other SELECT object, hex( randomblob( 200 ) ) FROM link WHERE object < 60000;
    INSERT INTO link SELECT object + 100000 * $round, state FROM link WHERE object < 60000;
    COMMIT" );
$db->close();
clearstatcache();
echo $ok ? 'written' : 'failed', ', log ', file_exists( $argv[1] . '-wal' ) ? 'kept' : 'deleted';
PHP;

    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $this->dir = realpath( dirname( __DIR__, 4 ) ) . '/var/tmp/sqlite-own-lock-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir, 0775, true );
        file_put_contents( $this->dir . '/writer.php', self::WRITER );
    }

    protected function tearDown(): void
    {
        if ( $this->dir === null )
            return;
        foreach ( (array)glob( $this->dir . '/*' ) as $file )
            unlink( $file );
        rmdir( $this->dir );
    }

    /** A database with 60000 links, closed */
    private function database()
    {
        $file = $this->dir . '/site.db';
        $db = new SQLite3( $file );
        $db->querySingle( 'PRAGMA journal_mode = wal' );
        $db->exec( 'CREATE TABLE state (id INTEGER PRIMARY KEY, grp INTEGER);
            CREATE TABLE link (object INTEGER, state INTEGER, PRIMARY KEY (object, state));
            CREATE TABLE other (object INTEGER, text TEXT);
            INSERT INTO state VALUES (1, 1), (2, 1), (3, 2);
            INSERT INTO link WITH RECURSIVE n(i) AS (SELECT 0 UNION ALL SELECT i + 1 FROM n WHERE i < 59999) SELECT i, i % 3 + 1 FROM n' );
        $db->close();
        return $file;
    }

    /** What the setup and the migrations do with database files */
    private function lookAtTheFiles( $file )
    {
        $this->assertSame( array( 'site.db' ), eZSQLite3DB::availableDatabasesIn( $this->dir ) );
        $this->assertSame( 'sqlite', expMigrationDiff::dumpEngine( $file ) );
        $step = new class() extends eZStepInstaller {
            public function __construct() {}
            public function hasKickstartData() { return true; }
        };
        $this->assertFalse( $step->checkSQLiteDatabaseFile( $file )['error_code'] );
    }

    private function threeProcessesWrite( $file )
    {
        $results = array();
        foreach ( array( 1, 2, 3 ) as $round )
            $results[] = trim( (string)shell_exec( implode( ' ', array_map( 'escapeshellarg', array( PHP_BINARY, $this->dir . '/writer.php', $file, $round ) ) ) ) );
        return $results;
    }

    /** @param callable $count function( int $object ): int, the number of links of an object */
    private function assertReadsAreRight( callable $count )
    {
        for ( $i = 0; $i < 400; $i++ )
        {
            $object = $i * 149;
            $this->assertSame( $object % 5 < 4 ? 0 : 1, $count( $object ), "object $object" );
        }
    }

    private function assertKept( $file )
    {
        $db = new SQLite3( $file );
        $this->assertSame( 'ok', $db->querySingle( 'PRAGMA integrity_check' ) );
        $this->assertSame( 1, $db->querySingle( 'SELECT COUNT(*) FROM state WHERE id = 9' ), 'the write of this process' );
        $this->assertSame( 36000, $db->querySingle( 'SELECT COUNT(*) FROM other' ), 'the writes of the other processes' );
        $db->close();
    }

    public function testTheConnectionOfTheSiteKeepsItsLock()
    {
        $file = $this->database();
        $db = new eZSQLite3DB( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => $file,
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        $this->assertTrue( $db->isConnected() );
        $db->arrayQuery( 'SELECT state FROM link WHERE object = 7' );

        $this->lookAtTheFiles( $file );

        $this->assertSame( array_fill( 0, 3, 'written, log kept' ), $this->threeProcessesWrite( $file ) );
        $this->assertReadsAreRight( function ( $object ) use ( $db ) {
            $rows = $db->arrayQuery( "SELECT state.grp FROM link, state WHERE state.id = link.state AND link.object = $object" );
            $this->assertIsArray( $rows, (string)$db->errorMessage() );
            return count( $rows );
        } );
        $this->assertNotFalse( $db->query( 'INSERT INTO state VALUES (9, 9)' ), (string)$db->errorMessage() );
        $db->close();
        $this->assertKept( $file );
    }

    public function testAConnectionOfPDOKeepsItsLock()
    {
        if ( !extension_loaded( 'pdo_sqlite' ) )
            $this->markTestSkipped( 'pdo_sqlite is not loaded' );
        $file = $this->database();
        $db = new PDO( 'sqlite:' . $file, null, null, array( PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 30 ) );
        $db->query( 'SELECT state FROM link WHERE object = 7' )->fetchAll();

        $this->lookAtTheFiles( $file );

        $this->assertSame( array_fill( 0, 3, 'written, log kept' ), $this->threeProcessesWrite( $file ) );
        $this->assertReadsAreRight( function ( $object ) use ( $db ) {
            return count( $db->query( "SELECT state.grp FROM link, state WHERE state.id = link.state AND link.object = $object" )->fetchAll() );
        } );
        $db->exec( 'INSERT INTO state VALUES (9, 9)' );
        $db = null;
        $this->assertKept( $file );
    }

    public function testIsDatabaseFile()
    {
        $file = $this->database();
        $this->assertFileDoesNotExist( $file . '-wal' );
        $this->assertTrue( eZSQLite3DB::isDatabaseFile( $file ), 'at rest' );

        symlink( $file, $this->dir . '/link.db' );
        $db = new SQLite3( $file );
        $db->querySingle( 'SELECT COUNT(*) FROM state' );
        $this->assertFileExists( $file . '-wal' );
        $this->assertTrue( eZSQLite3DB::isDatabaseFile( $file ), 'in use' );
        $this->assertTrue( eZSQLite3DB::isDatabaseFile( $this->dir . '/link.db' ), 'in use, through a link' );
        $db->close();

        file_put_contents( $this->dir . '/dump.db', 'PRAGMA foreign_keys=OFF;' );
        touch( $this->dir . '/empty.db' );
        $this->assertFalse( eZSQLite3DB::isDatabaseFile( $this->dir . '/dump.db' ) );
        $this->assertFalse( eZSQLite3DB::isDatabaseFile( $this->dir . '/empty.db' ) );
        $this->assertFalse( eZSQLite3DB::isDatabaseFile( $this->dir . '/none.db' ) );
        $this->assertFalse( eZSQLite3DB::isDatabaseFile( $this->dir ) );
        $this->assertSame( array( 'empty.db', 'link.db', 'site.db' ), eZSQLite3DB::availableDatabasesIn( $this->dir ) );
    }
}
