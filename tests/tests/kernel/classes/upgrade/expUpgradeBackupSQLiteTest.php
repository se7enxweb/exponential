<?php
/**
 * The backup of a SQLite database before an upgrade (expUpgradeBackup).
 *
 *  UBS-01  VACUUM INTO works: a whole copy, no message
 *  UBS-02  VACUUM INTO fails and leaves a part of the file: the copy is made with SQLite's backup function and holds
 *          the transactions that are only in the -wal file yet
 *  UBS-03  neither works: a failure with its reasons, and no file that looks like a backup
 *  UBS-04  a file that is there already is never overwritten
 *
 * Database: SQLite files in var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expUpgradeBackupSQLiteTestBackup extends expUpgradeBackup
{
    public static function run( $db, $target, array &$result )
    {
        return self::sqlite( $db, $target, $result );
    }
}

/** A driver whose VACUUM INTO fails as it does on a full disk */
class expUpgradeBackupSQLiteTestDriver extends eZSQLite3DB
{
    /** @var bool */
    public $DiskIsFull = false;

    function query( $sql, $server = false )
    {
        if ( $this->DiskIsFull && preg_match( "/^VACUUM INTO '(.*)'$/", $sql, $m ) )
        {
            file_put_contents( $m[1], 'SQLite format 3' );
            $this->ErrorMessage = 'database or disk is full';
            return false;
        }
        return parent::query( $sql, $server );
    }
}

class expUpgradeBackupSQLiteTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $this->dir = realpath( dirname( __DIR__, 5 ) ) . '/var/tmp/sqlite-backup-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir . '/backup', 0775, true );
    }

    protected function tearDown(): void
    {
        if ( $this->dir === null )
            return;
        foreach ( array( '/backup', '' ) as $sub )
        {
            foreach ( (array)glob( $this->dir . $sub . '/*' ) as $file )
                unlink( $file );
            rmdir( $this->dir . $sub );
        }
    }

    /** A connected driver with a row that is in the -wal file only */
    private function connect()
    {
        $db = new expUpgradeBackupSQLiteTestDriver( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => $this->dir . '/site.db',
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        $this->assertTrue( $db->isConnected() );
        $db->query( 'CREATE TABLE t ( id INTEGER PRIMARY KEY, name TEXT )' );
        $db->DBConnection->querySingle( 'PRAGMA wal_checkpoint(TRUNCATE)' );
        $db->query( "INSERT INTO t ( name ) VALUES ( 'only in the log' )" );
        $this->assertGreaterThan( 0, filesize( $this->dir . '/site.db-wal' ) );
        return $db;
    }

    private function namesInBackup()
    {
        $copy = new SQLite3( $this->dir . '/backup/database.sqlite' );
        $names = $copy->querySingle( 'SELECT group_concat( name ) FROM t' );
        $copy->close();
        return $names;
    }

    /** UBS-01 */
    public function testVacuumInto()
    {
        $db = $this->connect();
        $result = array( 'files' => array(), 'messages' => array() );
        $this->assertTrue( expUpgradeBackupSQLiteTestBackup::run( $db, $this->dir . '/backup', $result ) );
        $this->assertSame( array( 'files' => array( 'database.sqlite' ), 'messages' => array() ), $result );
        $this->assertSame( 'only in the log', $this->namesInBackup() );
        $db->close();
    }

    /** UBS-02 */
    public function testAFailedVacuumIsReplacedByAWholeCopy()
    {
        $db = $this->connect();
        $db->DiskIsFull = true;
        $result = array( 'files' => array(), 'messages' => array() );
        $this->assertTrue( expUpgradeBackupSQLiteTestBackup::run( $db, $this->dir . '/backup', $result ) );
        $this->assertSame( array( 'database.sqlite' ), $result['files'] );
        $this->assertCount( 1, $result['messages'] );
        $this->assertStringContainsString( 'database or disk is full', $result['messages'][0] );
        $this->assertSame( 'only in the log', $this->namesInBackup() );
        $db->close();
    }

    /** UBS-03 */
    public function testAFailureLeavesNoFile()
    {
        $db = $this->connect();
        $db->DiskIsFull = true;
        $db->DB = $this->dir . '/not-there.db';
        $result = array( 'files' => array(), 'messages' => array() );
        $this->assertFalse( expUpgradeBackupSQLiteTestBackup::run( $db, $this->dir . '/backup', $result ) );
        $this->assertSame( array(), $result['files'] );
        $this->assertStringContainsString( 'database or disk is full', $result['messages'][0] );
        $this->assertFileDoesNotExist( $this->dir . '/backup/database.sqlite' );
        $db->close();
    }

    /** UBS-04 */
    public function testAnExistingFileStays()
    {
        $db = $this->connect();
        file_put_contents( $this->dir . '/backup/database.sqlite', 'an older backup' );
        $result = array( 'files' => array(), 'messages' => array() );
        $this->assertFalse( expUpgradeBackupSQLiteTestBackup::run( $db, $this->dir . '/backup', $result ) );
        $this->assertSame( 'an older backup', file_get_contents( $this->dir . '/backup/database.sqlite' ) );
        $db->close();
    }
}
