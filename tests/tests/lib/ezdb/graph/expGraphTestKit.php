<?php
/**
 * What the graph driver tests share: a store in memory (expGraphMemoryStore), a driver over it (expGraphMemoryDB),
 * the live targets from the environment and the scenarios every store must pass (expGraphScenarios).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/../couch/expCouchTestKit.php';

/**
 * A graph store in memory: rows by database and id, the operations of expGraphDocumentStore and a small graph of
 * nodes and edges for the reader.
 */
class expGraphMemoryStore extends expGraphDocumentStore
{
    /** @var array db => id => document */
    public $dbs = array();

    /** @var array db => array( name => array( kind, rows ) ) the graph as it is */
    public $native = array();

    /** @var array[] the operations asked: array( name, db ) */
    public $log = array();

    public function product()
    {
        return 'Memory';
    }

    public function serverVersion()
    {
        return '1.0';
    }

    public function listDatabases()
    {
        return array_keys( $this->dbs );
    }

    public function databaseExists( $db )
    {
        return isset( $this->dbs[$db] );
    }

    public function createDatabase( $db )
    {
        $this->dbs[$db] = isset( $this->dbs[$db] ) ? $this->dbs[$db] : array();
        return true;
    }

    public function dropDatabase( $db )
    {
        unset( $this->dbs[$db] );
        return true;
    }

    public function select( $db, $table, array $conditions, $start, $end, $skip, $limit )
    {
        $this->log[] = array( 'select', $db, $table, $conditions );
        $docs = isset( $this->dbs[$db] ) ? $this->dbs[$db] : array();
        ksort( $docs, SORT_STRING );
        $out = array();
        foreach ( $docs as $id => $doc )
        {
            if ( $table !== null && ( !isset( $doc['exp_table'] ) || $doc['exp_table'] !== $table ) )
                continue;
            if ( $start !== null && strcmp( $id, $start ) < 0 || $end !== null && strcmp( $id, $end ) > 0 )
                continue;
            foreach ( $conditions as $c )
                if ( !array_key_exists( $c[0], $doc ) || $doc[$c[0]] != $c[1] )
                    continue 2;
            $out[] = $doc;
        }
        return array_slice( $out, $skip, $limit );
    }

    public function byIds( $db, array $ids )
    {
        $this->log[] = array( 'byIds', $db, $ids );
        $found = array();
        foreach ( $ids as $id )
            if ( isset( $this->dbs[$db][$id] ) )
                $found[$id] = $this->dbs[$db][$id];
        return $found;
    }

    public function write( $db, array $ops )
    {
        $this->log[] = array( 'write', $db, count( $ops ) );
        $answers = array();
        foreach ( $ops as $k => $op )
        {
            $current = isset( $this->dbs[$db][$op['id']] ) ? $this->dbs[$db][$op['id']] : null;
            if ( $op['op'] === 'create' ? $current !== null : ( $current === null || $current['_rev'] !== $op['rev'] ) )
            {
                $answers[$k] = array( 'error' => 'conflict', 'reason' => 'Document update conflict.' );
                continue;
            }
            if ( $op['op'] === 'delete' )
                unset( $this->dbs[$db][$op['id']] );
            else
                $this->dbs[$db][$op['id']] = array( '_id' => $op['id'], '_rev' => $op['newrev'] ) + self::unflatten( self::flatten( $op['doc'] ) );
            $answers[$k] = array( 'ok' => true, 'rev' => $op['op'] === 'delete' ? $op['rev'] : $op['newrev'] );
        }
        return $answers;
    }

    /** The graph as it is: the one given, else the driver's rows as nodes labelled by their table */
    protected function graph( $db )
    {
        if ( isset( $this->native[$db] ) )
            return $this->native[$db];
        $graph = array();
        $docs = isset( $this->dbs[$db] ) ? $this->dbs[$db] : array();
        ksort( $docs, SORT_STRING );
        foreach ( $docs as $id => $doc )
        {
            if ( in_array( $doc['exp_table'], array( 'exp_couchdb_schema', 'exp_couchdb_sequence' ), true ) )
                continue;
            $graph[$doc['exp_table']]['kind'] = 'node';
            $graph[$doc['exp_table']]['rows'][] = array( 'id' => $id, 'from' => null, 'to' => null, 'props' => $doc );
        }
        return $graph;
    }

    public function nativeTables( $db )
    {
        $tables = array();
        foreach ( $this->graph( $db ) as $name => $t )
            $tables[] = array( 'name' => $name, 'kind' => $t['kind'] );
        return $tables;
    }

    public function nativeRows( $db, array $table, $skip, $limit )
    {
        $graph = $this->graph( $db );
        return array_slice( $graph[$table['name']]['rows'], $skip, $limit );
    }
}

/**
 * A graph driver over the store in memory (the store is handed in by the test).
 */
class expGraphMemoryDB extends expGraphDB
{
    const ENGINE = 'neo4j';
    const SETTINGS_GROUP = 'Neo4jSettings';
    const DEFAULT_PORT = 7474;
    const DEFAULT_TLS_PORT = 7473;

    /** @var expGraphMemoryStore the store of the next driver */
    public static $next;

    protected static function createStore( expGraphHttp $http, array $settings )
    {
        return self::$next;
    }
}

class expGraphTestKit
{
    /**
     * The live target of an engine from the environment (EXP_TEST_NEO4J_HOST, _PORT, _USER, _PASSWORD, _DATABASE;
     * EXP_TEST_ARANGODB_...; EXP_TEST_SURREALDB_... and _NAMESPACE; EXP_TEST_NEPTUNE_...), or null.
     *
     * @param string $engine
     * @return array|null
     */
    public static function live( $engine )
    {
        $prefix = 'EXP_TEST_' . strtoupper( $engine ) . '_';
        $host = getenv( $prefix . 'HOST' );
        if ( !$host )
            return null;
        $defaults = array( 'neo4j' => array( 7474, 'neo4j' ), 'arangodb' => array( 8529, 'exp_test' ), 'surrealdb' => array( 8000, 'exp_test' ), 'neptune' => array( 8182, 'exp_test' ) );
        return array( 'server' => $host, 'port' => (int)( getenv( $prefix . 'PORT' ) ?: $defaults[$engine][0] ), 'user' => (string)getenv( $prefix . 'USER' ),
                      'password' => (string)getenv( $prefix . 'PASSWORD' ), 'database' => (string)( getenv( $prefix . 'DATABASE' ) ?: $defaults[$engine][1] ),
                      'namespace' => (string)( getenv( $prefix . 'NAMESPACE' ) ?: 'exp_test' ) );
    }
}

/**
 * The scenarios of a graph driver over any store: what the CouchDB driver's tests ask of the CouchDB stand-in.
 */
trait expGraphScenarios
{
    /** A connected driver of a fresh, empty database */
    abstract protected function freshDB();

    /** The row of an id as the store keeps it (null: none) */
    abstract protected function storedRow( $db, $id );

    /** A database with the table item (id counted up, name, qty, cat) */
    protected function withItems()
    {
        $db = $this->freshDB();
        $handler = new expCouchDBSchema( array( 'instance' => $db ) );
        $definition = array( 'fields' => array( 'id' => array( 'type' => 'auto_increment', 'default' => false ), 'name' => array( 'type' => 'varchar', 'length' => 50, 'not_null' => '1', 'default' => '' ),
                                                'qty' => array( 'type' => 'int', 'not_null' => '1', 'default' => 0 ), 'cat' => array( 'type' => 'int', 'default' => 1 ),
                                                'note' => array( 'type' => 'longtext', 'default' => null ) ),
                             'indexes' => array( 'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'id' ) ), 'item_name' => array( 'type' => 'non-unique', 'fields' => array( 'name' ) ) ) );
        foreach ( $handler->generateTableSQLList( 'item', $definition, array(), false ) as $sql )
            $this->assertTrue( $db->query( $sql ), $db->errorMessage() );
        $this->assertTrue( $db->query( "INSERT INTO item (name, qty) VALUES ('apple', 3), ('pear', 5), ('it''s ⟩ `x`', 1)" ), $db->errorMessage() );
        return $db;
    }

    public function testCreateInsertSelect()
    {
        $db = $this->withItems();
        $this->assertSame( array( 'item' ), $db->relationList() );
        $this->assertNotNull( $this->storedRow( $db, 'item:2' ) );
        $this->assertSame( 3, $db->lastSerialID( 'item', 'id' ) );
        $this->assertFalse( $db->query( "INSERT INTO item (id, name) VALUES (2, 'dup')" ) );
        $this->assertSame( 1062, $db->errorNumber() );
        $this->assertTrue( $db->query( "INSERT OR IGNORE INTO item (id, name) VALUES (2, 'dup')" ) );
        $this->assertSame( array( array( 'id' => 2, 'name' => 'pear', 'qty' => 5 ) ), $db->arrayQuery( "SELECT id, name, qty FROM item WHERE name = 'pear' AND qty > 1" ) );
        $this->assertSame( array( array( 'name' => 'pear' ) ), $db->arrayQuery( "SELECT name FROM item WHERE id = '2'" ) );
        $this->assertSame( array( array( 'name' => "it's ⟩ `x`" ) ), $db->arrayQuery( 'SELECT name FROM item WHERE id = 3' ) );
        $this->assertSame( array(), $db->arrayQuery( 'SELECT name FROM item WHERE id = 99' ) );
        $this->assertSame( array( array( 'n' => 3, 's' => 9 ) ), $db->arrayQuery( 'SELECT COUNT(*) AS n, SUM(qty) AS s FROM item' ) );
        $this->assertSame( array( 1 => 'pear' ), $db->arrayQuery( 'SELECT name FROM item ORDER BY id DESC', array( 'column' => 0, 'offset' => 1, 'limit' => 1 ) ) );
        $this->assertTrue( $db->query( 'CREATE TABLE cat (id int, label varchar(20), PRIMARY KEY (id))' ) );
        $this->assertTrue( $db->query( "INSERT INTO cat (id, label) VALUES (1, 'fruit')" ) );
        $this->assertSame( array( array( 'name' => 'apple', 'label' => 'fruit' ) ),
                           $db->arrayQuery( "SELECT i.name, c.label FROM item i JOIN cat c ON c.id = i.cat WHERE i.name = 'apple'" ) );
        // a value of JSON text and a NULL come back as they went in
        $this->assertTrue( $db->query( "UPDATE item SET note = '{\"a\":[1,2]}' WHERE id = 1" ) );
        $this->assertSame( array( array( 'note' => '{"a":[1,2]}' ) ), $db->arrayQuery( 'SELECT note FROM item WHERE id = 1' ) );
        $this->assertSame( array( array( 'note' => null ) ), $db->arrayQuery( 'SELECT note FROM item WHERE id = 2' ) );
        $this->assertSame( array( 'cat', 'item' ), $db->relationList() );
    }

    public function testUpdateDeleteRollback()
    {
        $db = $this->withItems();
        $this->assertTrue( $db->query( "UPDATE item SET qty = qty + 10 WHERE id = '2'" ) );
        $this->assertSame( array( array( 'qty' => 15 ) ), $db->arrayQuery( 'SELECT qty FROM item WHERE id = 2' ) );
        $this->assertTrue( $db->query( 'UPDATE item SET id = 20 WHERE id = 2' ) );
        $this->assertNotNull( $this->storedRow( $db, 'item:20' ) );
        $this->assertNull( $this->storedRow( $db, 'item:2' ) );
        $this->assertTrue( $db->query( 'DELETE FROM item WHERE qty < 2' ) );
        $this->assertSame( array( 'apple', 'pear' ), $db->arrayQuery( 'SELECT name FROM item ORDER BY name', array( 'column' => 'name' ) ) );
        $db->begin();
        $this->assertTrue( $db->query( "INSERT INTO item (name, qty) VALUES ('tx', 1)" ) );
        $this->assertTrue( $db->query( "UPDATE item SET name = 'changed' WHERE id = 1" ) );
        $this->assertTrue( $db->query( 'DELETE FROM item WHERE id = 20' ) );
        $db->rollback();
        $this->assertSame( array( array( 'id' => 1, 'name' => 'apple' ), array( 'id' => 20, 'name' => 'pear' ) ), $db->arrayQuery( 'SELECT id, name FROM item ORDER BY id' ) );
        $this->assertTrue( $db->query( $db->sqlUpsert( 'item', array( 'id' => 1, 'name' => 'apple', 'qty' => 99 ), array( 'id' ) ) ), $db->errorMessage() );
        $this->assertSame( array( array( 'qty' => 99 ) ), $db->arrayQuery( 'SELECT qty FROM item WHERE id = 1' ) );
    }

    public function testConflict()
    {
        $db = $this->withItems();
        $store = $db->store();
        // someone else changes item 1 after this connection read it: the revision no longer matches
        $doc = $this->storedRow( $db, 'item:1' );
        $ops = array( array( 'op' => 'update', 'id' => 'item:1', 'table' => 'item', 'rev' => $doc['_rev'], 'newrev' => expGraphDocumentStore::nextRevision( $doc['_rev'], array() ),
                             'doc' => array( 'exp_table' => 'item', 'id' => 1, 'name' => 'apple', 'qty' => 42, 'cat' => 1 ) ) );
        $answers = $store->write( $db->DB, $ops );
        $this->assertTrue( $answers[0]['ok'] );
        $again = $store->write( $db->DB, $ops );
        $this->assertSame( 'conflict', $again[0]['error'] );
        $create = $store->write( $db->DB, array( array( 'op' => 'create', 'id' => 'item:1', 'table' => 'item', 'rev' => null, 'newrev' => '1-x', 'doc' => array( 'exp_table' => 'item' ) ) ) );
        $this->assertSame( 'conflict', $create[0]['error'] );
        $this->assertSame( array( array( 'qty' => 42 ) ), $db->arrayQuery( 'SELECT qty FROM item WHERE id = 1' ) );
    }

    public function testAlterTruncateDrop()
    {
        $db = $this->withItems();
        $this->assertTrue( $db->query( "ALTER TABLE item ADD COLUMN extra varchar(20) DEFAULT 'n'" ), $db->errorMessage() );
        $this->assertSame( array( array( 'extra' => 'n' ) ), $db->arrayQuery( 'SELECT extra FROM item WHERE id = 1' ) );
        $this->assertTrue( $db->query( 'ALTER TABLE item DROP COLUMN extra' ) );
        $this->assertTrue( $db->query( 'TRUNCATE TABLE item' ) );
        $this->assertSame( array( array( 'n' => 0 ) ), $db->arrayQuery( 'SELECT COUNT(*) AS n FROM item' ) );
        $this->assertTrue( $db->query( 'DROP TABLE item' ) );
        $this->assertSame( array(), $db->relationList() );
        $this->assertFalse( $db->query( "INSERT INTO item (name) VALUES ('x')" ) );
    }

    public function testReaderOfDriverTables()
    {
        $db = $this->withItems();
        $reader = new expGraphReader( $db->store(), $db->DB, $db->databaseName() );
        $this->assertContains( 'item', $reader->tables() );
        $table = $reader->table( 'item' );
        $this->assertSame( array( 'id' ), $table['primary'] );
        $rows = array();
        $reader->rows( 'item', function ( $row ) use ( &$rows ) { $rows[$row['id']] = $row; } );
        ksort( $rows );
        $this->assertSame( array( 1, 2, 3 ), array_keys( $rows ) );
        $this->assertSame( 'pear', $rows[2]['name'] );
    }
}
