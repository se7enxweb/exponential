<?php
/**
 * The graph drivers (expGraphDB) over a store in memory (expGraphMemoryStore), without a server:
 *
 *  GR-01 - CREATE TABLE, INSERT (ids from the counter, a duplicate key is 1062), SELECT with = conditions, by key,
 *          joins, aggregates, JSON text and NULL
 *  GR-02 - UPDATE, a changed key, DELETE, rollback, the upsert of the helpers
 *  GR-03 - A write with a revision that is no longer the row's is a conflict; a new row whose id exists too
 *  GR-04 - ALTER TABLE ADD / DROP COLUMN, TRUNCATE, DROP TABLE
 *  GR-05 - The import reader of the tables the driver made (their definitions)
 *  GR-06 - The CouchDB API of the store: welcome, databases, _find with $and, _all_docs by range and keys, one
 *          document, _bulk_docs answers
 *  GR-07 - The import reader of a graph as it is: node and edge tables, inferred columns, rel_ for a taken name
 *  GR-08 - The pure parts: conditions(), flatten()/unflatten(), SurrealQL literals and statements, ArangoDB keys,
 *          the engines of the data table connections
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expGraphTestKit.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('graph')]
class expGraphDBTest extends PHPUnit\Framework\TestCase
{
    use expGraphScenarios;

    private $saved;

    /** @var expGraphMemoryStore */
    private $store;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The graph drivers need the sqlite3 extension' );
        $this->saved = expCouchTestKit::quietDebug();
        $this->store = new expGraphMemoryStore( new expGraphHttp( '127.0.0.1', 0, 7474, 7473, '', '' ) );
        $this->store->dbs['shop'] = array();
    }

    protected function tearDown(): void
    {
        expCouchTestKit::restoreDebug( $this->saved );
    }

    protected function freshDB()
    {
        expGraphMemoryDB::$next = $this->store;
        return new expGraphMemoryDB( expCouchTestKit::parameters( array( 'database' => 'shop' ) ) );
    }

    protected function storedRow( $db, $id )
    {
        return isset( $this->store->dbs['shop'][$id] ) ? $this->store->dbs['shop'][$id] : null;
    }

    /** GR-01: the = conditions only reach the store */
    public function testPushdown()
    {
        $db = $this->withItems();
        $this->store->log = array();
        $db->arrayQuery( "SELECT id FROM item WHERE name = 'pear' AND qty > 1" );
        $selects = array_values( array_filter( $this->store->log, function ( $l ) { return $l[0] === 'select'; } ) );
        $this->assertSame( array( 'select', 'shop', 'item', array( array( 'name', 'pear' ) ) ), $selects[0] );
        $this->assertSame( array( 'neo4j', 'sqlite', 'Memory' ), array( $db->databaseName(), $db->sqlHelperDialect(), $db->databaseServerVersion()['name'] ) );
    }

    /** GR-06 */
    public function testCouchAPI()
    {
        $s = $this->store;
        $this->assertSame( 200, $s( 'GET', '/' )[0] );
        $this->assertSame( array( 200, array( 'shop' ) ), $s( 'GET', '/_all_dbs' ) );
        $this->assertSame( 404, $s( 'GET', '/none' )[0] );
        $this->assertSame( 201, $s( 'PUT', '/made' )[0] );
        $this->assertSame( 412, $s( 'PUT', '/made' )[0] );
        list( $status, $answers ) = $s( 'POST', '/shop/_bulk_docs', array( 'docs' => array( array( '_id' => 't:1', 'exp_table' => 't', 'a' => 1, 'j' => array( 'x' => 1 ) ),
                                                                                             array( '_id' => 't:2', 'exp_table' => 't', 'a' => 2 ) ) ) );
        $this->assertSame( 201, $status );
        $this->assertTrue( $answers[0]['ok'] );
        $rev = $answers[0]['rev'];
        $this->assertStringStartsWith( '1-', $rev );
        list( , $found ) = $s( 'POST', '/shop/_find', array( 'selector' => array( 'exp_table' => 't', '$and' => array( array( 'a' => 1 ) ) ), 'limit' => 10 ) );
        $this->assertSame( array( 'x' => 1 ), $found['docs'][0]['j'] );
        list( , $found ) = $s( 'POST', '/shop/_find', array( 'selector' => array( 'exp_table' => 't', 'a' => array( '$gt' => 1 ) ), 'limit' => 10 ) );
        $this->assertSame( array( 't:2' ), array_column( $found['docs'], '_id' ) );
        list( , $range ) = $s( 'GET', '/shop/_all_docs?include_docs=true&limit=1&skip=1&startkey=' . rawurlencode( '"t:"' ) . '&endkey=' . rawurlencode( json_encode( "t:\u{fff0}" ) ) );
        $this->assertSame( array( 't:2' ), array_column( $range['rows'], 'id' ) );
        list( , $keys ) = $s( 'POST', '/shop/_all_docs', array( 'keys' => array( 't:1', 't:9' ) ) );
        $this->assertSame( array( 'rev' => $rev ), $keys['rows'][0]['value'] );
        $this->assertSame( 'not_found', $keys['rows'][1]['error'] );
        $this->assertSame( 409, $s( 'PUT', '/shop/t%3A1', array( 'exp_table' => 't', 'a' => 5 ) )[0] );
        list( $status, $put ) = $s( 'PUT', '/shop/t%3A1', array( '_rev' => $rev, 'exp_table' => 't', 'a' => 5 ) );
        $this->assertSame( 201, $status );
        $this->assertStringStartsWith( '2-', $put['rev'] );
        $this->assertSame( 5, $s( 'GET', '/shop/t%3A1' )[1]['a'] );
        $this->assertSame( 200, $s( 'DELETE', '/shop/t%3A1?rev=' . rawurlencode( $put['rev'] ) )[0] );
        $this->assertSame( 404, $s( 'GET', '/shop/t%3A1' )[0] );
    }

    /** GR-07 */
    public function testReaderOfAGraph()
    {
        $this->store->native['shop'] = array(
            'Person' => array( 'kind' => 'node', 'rows' => array( array( 'id' => 'n1', 'from' => null, 'to' => null, 'props' => array( 'name' => 'Ada', 'born' => 1815, 'tags' => array( 'math' ) ) ),
                                                                 array( 'id' => 'n2', 'from' => null, 'to' => null, 'props' => array( 'name' => 'Alan', 'born' => 1912, 'height' => 1.75 ) ) ) ),
            'KNOWS' => array( 'kind' => 'edge', 'rows' => array( array( 'id' => 'r1', 'from' => 'n1', 'to' => 'n2', 'props' => array( 'since' => 1936 ) ) ) ),
            'person' => array( 'kind' => 'edge', 'rows' => array() ),
        );
        $reader = new expGraphReader( $this->store, 'shop', 'neo4j' );
        $this->assertSame( array( 'person', 'knows', 'rel_person' ), $reader->tables() );
        $person = $reader->table( 'person' );
        $this->assertSame( array( 'doc_id', 'name', 'born', 'tags', 'height' ), array_keys( $person['fields'] ) );
        $this->assertSame( array( 'text', 'integer', 'memo', 'double' ), array( $person['fields']['name']['type'], $person['fields']['born']['type'], $person['fields']['tags']['type'], $person['fields']['height']['type'] ) );
        $knows = $reader->table( 'knows' );
        $this->assertSame( array( 'doc_id', 'from_id', 'to_id', 'since' ), array_keys( $knows['fields'] ) );
        $rows = array();
        $reader->rows( 'knows', function ( $row ) use ( &$rows ) { $rows[] = $row; } );
        $this->assertSame( array( array( 'doc_id' => 'r1', 'from_id' => 'n1', 'to_id' => 'n2', 'since' => 1936 ) ), $rows );
        $rows = array();
        $reader->rows( 'person', function ( $row ) use ( &$rows ) { $rows[] = $row; } );
        $this->assertSame( '["math"]', $rows[0]['tags'] );
        $this->assertNull( $rows[0]['height'] );
        $this->assertSame( 'Memory 1.0', $reader->format() );
        $this->assertSame( 'neo4j://127.0.0.1:7474/shop', $reader->file() );
    }

    /** GR-08 */
    public function testPureParts()
    {
        $this->assertSame( array( 't', array( array( 'a', 1 ), array( 'a', 2 ) ), true ),
                           expGraphDocumentStore::conditions( array( 'exp_table' => 't', '$and' => array( array( 'a' => 1 ), array( 'a' => 2 ) ) ) ) );
        $this->assertSame( array( 't', array(), false ), expGraphDocumentStore::conditions( array( 'exp_table' => 't', 'a' => array( '$gt' => 1 ) ) ) );
        $flat = expGraphDocumentStore::flatten( array( 'a' => 1, 'n' => null, 'j' => array( 'x' => array( 1, 2 ) ) ) );
        $this->assertSame( array( 'a' => 1, 'j' => '{"x":[1,2]}', '_json' => array( 'j' ) ), $flat );
        $this->assertSame( array( 'a' => 1, 'j' => array( 'x' => array( 1, 2 ) ) ), expGraphDocumentStore::unflatten( $flat ) );
        $this->assertSame( 'item', expGraphDocumentStore::tableOfId( 'item:a:b' ) );
        $this->assertSame( '{ "a": 1, "b": [1.5, "x\"y"], "c": NULL, "d": true }', expSurrealDBStore::literal( array( 'a' => 1, 'b' => array( 1.5, 'x"y' ), 'c' => null, 'd' => true ) ) );
        $this->assertSame( '`it``em`:⟨a\⟩b⟩', str_replace( '\\`', '``', expSurrealDBStore::thing( 'it`em', 'a⟩b' ) ) );
        $this->assertSame( 'UPDATE `item`:⟨1⟩ CONTENT { "exp_id": "item:1", "exp_rev": "2-x", "exp_col_id": 1, "name": "a" } WHERE exp_rev = "1-y" RETURN exp_id',
                           expSurrealDBStore::writeStatement( array( 'op' => 'update', 'id' => 'item:1', 'table' => 'item', 'rev' => '1-y', 'newrev' => '2-x', 'doc' => array( 'id' => 1, 'name' => 'a' ) ) ) );
        $this->assertSame( 'DELETE `item`:⟨1⟩ WHERE exp_rev = "1-y" RETURN BEFORE',
                           expSurrealDBStore::writeStatement( array( 'op' => 'delete', 'id' => 'item:1', 'table' => 'item', 'rev' => '1-y', 'newrev' => null, 'doc' => array() ) ) );
        $this->assertSame( '15', expArangoDBStore::keyOf( 'item:15' ) );
        $this->assertSame( 'h' . sha1( 'item:a b' ), expArangoDBStore::keyOf( 'item:a b' ) );
        $this->assertSame( 'https://g1:7473', expGraphHttp::baseOf( 'g1', 0, 7474, 7473, true ) );
        $this->assertSame( 'http://g1:9', expGraphHttp::baseOf( 'http://g1:9,g2', 0, 7474, 7473, true ) );
        $this->assertSame( '`a``b`', expCypherStore::quote( 'a`b' ) );
    }
}
