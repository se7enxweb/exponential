<?php
/**
 * The imports of the key-value and document stores against live servers (each skips without its server; see
 * expKeyValueTestKit::live()). Every test writes its own data into the store, imports it with the import engine of
 * expAccessImport into a SQLite file through expPDODB and reads the rows back.
 *
 *  KL-01 - Redis: hashes typed, a JSON string's fields, a set, keys without a segment; 2,000 keys over several SCAN
 *          steps arrive complete; a password (AUTH) and a logical database (SELECT)
 *  KL-02 - Valkey: the same reader, the version named Valkey
 *  KL-03 - Riak KV: two buckets named, JSON and text objects
 *  KL-04 - RethinkDB: the handshake with SCRAM-SHA-256, a table with its own primary key, a time, 1,500 documents read
 *          as a cursor of several batches
 *  KL-05 - RavenDB: a database made fresh, a collection of 1,100 documents read page by page, doc_id the document id
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 2 ) . '/datatable/expDataTableTestLoader.php';
require_once dirname( __DIR__ ) . '/expKeyValueTestKit.php';
require_once expDataTableTestLoader::root() . '/kernel/classes/msaccess/expaccessimport.php';
expKeyValueTestKit::load();

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('keyvalue')]
#[\PHPUnit\Framework\Attributes\Group('keyvalue-live')]
class expKeyValueImportLiveTest extends PHPUnit\Framework\TestCase
{
    private $saved = array();

    /** @var string[] */
    private $files = array();

    protected function setUp(): void
    {
        foreach ( array( 'eZDebugGlobalInstance', 'eZDebugEnabled' ) as $key )
            $this->saved[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
        $GLOBALS['eZDebugGlobalInstance'] = new eZDebug();
        $GLOBALS['eZDebugEnabled'] = false;
    }

    protected function tearDown(): void
    {
        foreach ( $this->files as $file )
            if ( is_file( $file ) )
                unlink( $file );
        expKernelTableSchema::reset();
        foreach ( $this->saved as $key => $value )
        {
            if ( $value === null )
                unset( $GLOBALS[$key] );
            else
                $GLOBALS[$key] = $value[0];
        }
    }

    private function target()
    {
        $file = sys_get_temp_dir() . '/exp-kv-live-' . getmypid() . '-' . count( $this->files ) . '.sqlite';
        $this->files[] = $file;
        return new expPDODB( array( 'pdo_dsn' => 'sqlite:' . $file ) );
    }

    private function server( $name )
    {
        $server = expKeyValueTestKit::live( $name );
        if ( $server === null )
            $this->markTestSkipped( "No $name server (EXP_TEST_{$name}_HOST)" );
        return $server;
    }

    private function redisCase( $name, $product )
    {
        $s = $this->server( $name );
        $client = new expRedisClient( $s['host'], $s['port'], $s['user'], $s['password'], 3 );
        $client->command( 'FLUSHDB' );
        $client->command( 'HSET', 'user:1', 'name', 'Ann', 'age', '37', 'city', 'Zürich' );
        $client->command( 'HSET', 'user:2', 'name', 'Bo', 'age', '41' );
        $client->command( 'SET', 'session:abc', '{"user":1,"cart":[1,2],"paid":true}' );
        $client->command( 'SADD', 'tags:hot', 'b', 'a' );
        $client->command( 'SET', 'counter', '17' );
        $batch = array();
        for ( $i = 1; $i <= 2000; $i++ )
            $batch[] = array( 'HSET', sprintf( 'item:%05d', $i ), 'n', (string)$i, 'label', "Item $i" );
        foreach ( array_chunk( $batch, 500 ) as $chunk )
            $client->pipeline( $chunk );
        $reader = new expRedisReader( $client, '*', ':', 1, 500, $product );
        $this->assertStringStartsWith( $product === 'valkey' ? 'Valkey' : 'Redis', $reader->format() );
        $this->assertSame( array( 'keys', 'item', 'session', 'tags', 'user' ), $reader->tables() );
        $target = $this->target();
        $result = expAccessImport::run( $reader, $target, array( 'prefix' => 'kv_' ) );
        $this->assertTrue( $result['ok'], json_encode( $result ) );
        $this->assertSame( array( 2000, 2000 ), array( $result['tables']['item']['read'], $result['tables']['item']['written'] ) );
        $this->assertSame( 2000, (int)$target->arrayQuery( 'SELECT COUNT(DISTINCT doc_id) AS n FROM kv_item' )[0]['n'] );
        $users = $target->arrayQuery( 'SELECT doc_id, name, age, city FROM kv_user ORDER BY doc_id' );
        $this->assertSame( array( 'user:1', 'Ann', 37, 'Zürich' ), array( $users[0]['doc_id'], $users[0]['name'], (int)$users[0]['age'], $users[0]['city'] ) );
        $session = $target->arrayQuery( 'SELECT cart, paid FROM kv_session' )[0];
        $this->assertSame( array( '[1,2]', 1 ), array( $session['cart'], (int)$session['paid'] ) );
        // value is a reserved word of the import engine (expAccessImport::RESERVED): the column is value_
        $this->assertSame( '["a","b"]', $target->arrayQuery( 'SELECT value_ FROM kv_tags' )[0]['value_'] );
        $client->command( 'FLUSHDB' );
    }

    /** KL-01 */
    public function testRedis()
    {
        $this->redisCase( 'REDIS', 'redis' );
    }

    /** KL-02 */
    public function testValkey()
    {
        $this->redisCase( 'VALKEY', 'valkey' );
    }

    /** KL-03 */
    public function testRiak()
    {
        $s = $this->server( 'RIAK' );
        $http = new expKeyValueHttp( $s['host'], $s['port'], expRiakReader::PORT );
        $put = function ( $bucket, $key, $body, $type = 'application/json' ) use ( $http ) {
            list( $status, $raw ) = $http->raw( 'PUT', '/types/default/buckets/' . $bucket . '/keys/' . $key, $body, array( 'Content-Type: ' . $type ) );
            $this->assertContains( $status, array( 200, 204 ), $raw );
        };
        $put( 'exp_users', 'u1', '{"name":"Ann","age":37}' );
        $put( 'exp_users', 'u2', '{"name":"Bo","age":41,"tags":["x"]}' );
        $put( 'exp_notes', 'n1', 'hello', 'text/plain' );
        $reader = new expRiakReader( $http, 'default', array( 'exp_users', 'exp_notes' ) );
        $this->assertStringStartsWith( 'Riak KV', $reader->format() );
        $target = $this->target();
        $result = expAccessImport::run( $reader, $target, array() );
        $this->assertTrue( $result['ok'], json_encode( $result ) );
        $rows = $target->arrayQuery( 'SELECT doc_id, name, age, tags FROM exp_users ORDER BY doc_id' );
        $this->assertSame( array( 'u1', 'Ann', 37, null ), array( $rows[0]['doc_id'], $rows[0]['name'], (int)$rows[0]['age'], $rows[0]['tags'] ) );
        $this->assertSame( '["x"]', $rows[1]['tags'] );
        // value is a reserved word of the import engine (expAccessImport::RESERVED): the column is value_
        $this->assertSame( 'hello', $target->arrayQuery( 'SELECT value_ FROM exp_notes' )[0]['value_'] );
    }

    /** KL-04 */
    public function testRethinkDB()
    {
        $s = $this->server( 'RETHINKDB' );
        $client = new expRethinkDBClient( $s['host'], $s['port'], $s['user'] !== '' ? $s['user'] : 'admin', $s['password'] );
        $db = array( expRethinkDBClient::TERM_DB, array( 'exp_live' ) );
        if ( in_array( 'exp_live', $client->run( array( expRethinkDBClient::TERM_DB_LIST, array() ) ), true ) )
            $client->run( array( 58, array( 'exp_live' ) ) );
        $client->run( array( 57, array( 'exp_live' ) ) );
        $client->run( array( 60, array( $db, 'products' ), array( 'primary_key' => 'sku' ) ) );
        $docs = array();
        for ( $i = 1; $i <= 1500; $i++ )
            $docs[] = array( 'sku' => sprintf( 'p%05d', $i ), 'name' => "Product $i", 'price' => $i / 4, 'stock' => $i,
                             'at' => array( 101, array( 1700000000 + $i ) ), 'dims' => array( 'w' => 1, 'h' => 2 ) );
        foreach ( array_chunk( $docs, 500 ) as $chunk )
            $client->run( array( 56, array( array( expRethinkDBClient::TERM_TABLE, array( $db, 'products' ) ), array( expRethinkDBClient::TERM_MAKE_ARRAY, $chunk ) ) ) );
        $reader = new expRethinkDBReader( $client, 'exp_live' );
        $this->assertStringStartsWith( 'RethinkDB', $reader->format() );
        $this->assertSame( array( 'products' ), $reader->tables() );
        $this->assertSame( array( 'sku' ), $reader->table( 'products' )['primary'] );
        $target = $this->target();
        $result = expAccessImport::run( $reader, $target, array( 'prefix' => 'rt_' ) );
        $this->assertTrue( $result['ok'], json_encode( $result ) );
        $this->assertSame( array( 1500, 1500 ), array( $result['tables']['products']['read'], $result['tables']['products']['written'] ) );
        $row = $target->arrayQuery( "SELECT sku, name, price, stock, at, dims FROM rt_products WHERE sku = 'p00002'" )[0];
        $this->assertSame( array( 'Product 2', 0.5, 2, gmdate( 'Y-m-d H:i:s', 1700000002 ), '{"h":2,"w":1}' ),
                           array( $row['name'], (float)$row['price'], (int)$row['stock'], $row['at'], self::sortedJson( $row['dims'] ) ) );
        $client->run( array( 58, array( 'exp_live' ) ) );
    }

    private static function sortedJson( $json )
    {
        $value = json_decode( (string)$json, true );
        ksort( $value );
        return json_encode( $value );
    }

    /** KL-05 */
    public function testRavenDB()
    {
        $s = $this->server( 'RAVENDB' );
        $http = new expKeyValueHttp( $s['url'] !== '' ? $s['url'] : $s['host'], $s['port'], expRavenDBReader::PORT );
        $name = 'ExpLive' . getmypid();
        list( $status, $answer ) = $http->json( 'PUT', '/admin/databases?name=' . $name . '&replicationFactor=1', array( 'DatabaseName' => $name, 'Settings' => (object)array(), 'Disabled' => false ) );
        $this->assertContains( $status, array( 200, 201 ), json_encode( $answer ) );
        try
        {
            $commands = array();
            for ( $i = 1; $i <= 1100; $i++ )
                $commands[] = array( 'Type' => 'PUT', 'Id' => "orders/$i-A", 'ChangeVector' => null,
                                     'Document' => array( 'Company' => 'companies/' . ( $i % 7 ), 'Freight' => $i / 4, 'Lines' => array( array( 'Product' => "p$i" ) ),
                                                          '@metadata' => array( '@collection' => 'Orders' ) ) );
            foreach ( array_chunk( $commands, 500 ) as $chunk )
            {
                list( $status, $answer ) = $http->json( 'POST', '/databases/' . $name . '/bulk_docs', array( 'Commands' => $chunk ) );
                $this->assertContains( $status, array( 200, 201 ), json_encode( $answer ) );
            }
            $reader = new expRavenDBReader( $http, $name );
            $this->assertStringStartsWith( 'RavenDB', $reader->format() );
            $this->assertSame( array( 'orders' ), $reader->tables() );
            $target = $this->target();
            $result = expAccessImport::run( $reader, $target, array( 'prefix' => 'rv_' ) );
            $this->assertTrue( $result['ok'], json_encode( $result ) );
            $this->assertSame( array( 1100, 1100 ), array( $result['tables']['orders']['read'], $result['tables']['orders']['written'] ) );
            // the import engine writes the column names in lower case (Company becomes company)
            $row = $target->arrayQuery( "SELECT doc_id, company, freight, lines FROM rv_orders WHERE doc_id = 'orders/8-A'" )[0];
            $this->assertSame( array( 'companies/1', 2.0, '[{"Product":"p8"}]' ), array( $row['company'], (float)$row['freight'], $row['lines'] ) );
        }
        finally
        {
            $http->json( 'DELETE', '/admin/databases', array( 'DatabaseNames' => array( $name ), 'HardDelete' => true ) );
        }
    }
}
?>
