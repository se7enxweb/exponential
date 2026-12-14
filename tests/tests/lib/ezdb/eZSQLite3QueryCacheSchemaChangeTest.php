<?php
/**
 * The SQL query cache against a real database (the SQLite driver, a database in memory): a change to the schema
 * makes every result stale, and the catalogue is never answered from the cache
 * (lib/ezdb/classes/ezdbquerycache.php, lib/ezdb/classes/ezsqlite3db.php).
 *
 *  QCS-01 - A view over a table answers the new columns after an ALTER TABLE of the table (the view's own name is
 *           never written: before, only the altered table went stale and the view answered its old rows)
 *  QCS-02 - The catalogue (main.sqlite_master, temp.sqlite_master) is read again after a CREATE TABLE
 *  QCS-03 - An ordinary SELECT is still answered from the cache after a DELETE of another table; a CREATE INDEX makes it stale
 *
 * No installation database: an SQLite database in memory; the cache state lives under var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group lib
 * @group ezdb
 * @group querycache
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('querycache')]
class eZSQLite3QueryCacheSchemaChangeTest extends PHPUnit\Framework\TestCase
{
    private $dir;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->dir = dirname( __DIR__, 4 ) . '/var/tmp/querycache-sqlite-test-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir, 0770, true );
        eZDBQueryCache::setStateDir( $this->dir );
        eZDBQueryCache::resetRequest();
        eZDBQueryCache::setSettings( array( 'mode' => 'request', 'maxAge' => 300, 'maxRows' => 5000, 'exclude' => array() ) );
        eZDBQueryCache::clearAll();
    }

    protected function tearDown(): void
    {
        if ( $this->dir === null )
            return;
        eZDBQueryCache::resetRequest();
        eZDBQueryCache::setStateDir( null );
        eZDBQueryCache::setLocalDir( null );
        eZDBQueryCache::setSettings( null );
        $this->removeDir( $this->dir );
    }

    private function removeDir( $dir )
    {
        foreach ( array_merge( glob( $dir . '/*' ), glob( $dir . '/.[!.]*' ) ) as $f )
            is_dir( $f ) ? $this->removeDir( $f ) : unlink( $f );
        rmdir( $dir );
    }

    private function db()
    {
        $db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => ':memory:',
                                      'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false,
                                      'slave_user' => '', 'slave_password' => '', 'slave_database' => '', 'socket' => false,
                                      'charset' => 'utf-8', 'is_internal_charset' => false, 'builtin_encoding' => false,
                                      'connect_retries' => 1, 'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->assertTrue( $db->isConnected(), 'an SQLite database in memory' );
        $db->query( 'CREATE TABLE exp_qc_t ( id INTEGER PRIMARY KEY, name TEXT )' );
        $db->query( "INSERT INTO exp_qc_t ( name ) VALUES ( 'a' )" );
        $db->query( 'CREATE TABLE exp_qc_other ( id INTEGER PRIMARY KEY )' );
        $db->query( 'CREATE VIEW exp_qc_v AS SELECT * FROM exp_qc_t' );
        return $db;
    }

    /** Writes and entries carry microtime(): keep them from sharing one. */
    private function query( $db, $sql )
    {
        usleep( 5 );
        $db->query( $sql );
        usleep( 5 );
    }

    /** QCS-01 */
    public function testAViewAnswersTheNewColumnsAfterAnAlterTable()
    {
        $db = $this->db();
        $sql = 'SELECT * FROM exp_qc_v';
        $this->assertSame( array( array( 'id' => 1, 'name' => 'a' ) ), $db->arrayQuery( $sql ) );
        $hits = eZDBQueryCache::$stats['hits'];
        $db->arrayQuery( $sql );
        $this->assertSame( $hits + 1, eZDBQueryCache::$stats['hits'], 'the view is cached' );

        $this->query( $db, "ALTER TABLE exp_qc_t ADD COLUMN extra TEXT DEFAULT 'x'" );
        $this->assertSame( array( array( 'id' => 1, 'name' => 'a', 'extra' => 'x' ) ), $db->arrayQuery( $sql ),
                           'the view is read again after the ALTER TABLE of its table' );
    }

    /** QCS-02 */
    public function testTheCatalogueIsReadAgainAfterACreateTable()
    {
        $db = $this->db();
        $sql = "SELECT name FROM main.sqlite_master WHERE type = 'table' AND name LIKE 'exp_qc_%' ORDER BY name";
        $this->assertSame( array( 'exp_qc_other', 'exp_qc_t' ), array_column( $db->arrayQuery( $sql ), 'name' ) );
        $this->query( $db, 'CREATE TABLE exp_qc_new ( id INTEGER )' );
        $this->assertSame( array( 'exp_qc_new', 'exp_qc_other', 'exp_qc_t' ), array_column( $db->arrayQuery( $sql ), 'name' ) );
        $this->assertNull( eZDBQueryCache::lookup( $db, $sql, array(), $hit ) );
        $this->assertNull( $hit, 'the catalogue is never answered from the cache' );
    }

    /** QCS-03 */
    public function testAnOrdinarySelectIsStillCached()
    {
        $db = $this->db();
        $sql = 'SELECT name FROM exp_qc_t';
        $db->arrayQuery( $sql );
        $this->query( $db, 'DELETE FROM exp_qc_other' );
        $hits = eZDBQueryCache::$stats['hits'];
        $this->assertSame( array( array( 'name' => 'a' ) ), $db->arrayQuery( $sql ) );
        $this->assertSame( $hits + 1, eZDBQueryCache::$stats['hits'], 'a write to another table leaves it current' );
        $this->query( $db, 'CREATE INDEX exp_qc_other_i ON exp_qc_other ( id )' );
        $db->arrayQuery( $sql );
        $this->assertSame( $hits + 1, eZDBQueryCache::$stats['hits'], 'a change to the schema makes it stale' );
    }
}
