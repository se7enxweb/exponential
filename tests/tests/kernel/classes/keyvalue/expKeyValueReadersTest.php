<?php
/**
 * The readers of the key-value and document imports (expRedisReader, expRiakReader, expRethinkDBReader,
 * expRavenDBReader), without a server:
 *
 *  KV-01 - tableName(), document(): table names of groups; JSON objects, plain values and binary data as documents
 *  KV-02 - Redis protocol: commands encoded, addresses of every server form, INFO and field lists read
 *  KV-03 - Redis keys: a table per first segment (or --depth segments), keys without one in keys; hashes typed,
 *          JSON strings and JSON documents as fields, lists, sets and sorted sets as value
 *  KV-04 - Redis: a pattern narrows the keys; a table's rows are only its own keys; the version of Valkey
 *  KV-05 - Riak: buckets, sorted keys, JSON and text objects, siblings read as the first, --buckets
 *  KV-06 - RethinkDB: SCRAM-SHA-256 against RFC 7677's example; tables, the primary key as key column, times and
 *          binary data converted, a cursor of several batches
 *  KV-07 - RavenDB: collections (@hilo left out), documents page by page, @metadata.@id as doc_id
 *  KV-08 - The import engine: a Redis source into a SQLite file, every row with its typed columns
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expKeyValueTestKit.php';
expKeyValueTestKit::load();

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('keyvalue')]
class expKeyValueReadersTest extends PHPUnit\Framework\TestCase
{
    /** KV-01 */
    public function testNamesAndDocuments()
    {
        $this->assertSame( 'keys', expKeyValueReader::tableName( '' ) );
        $this->assertSame( 'shop_order', expKeyValueReader::tableName( 'shop:order' ) );
        $this->assertSame( 't_42', expKeyValueReader::tableName( '42' ) );
        $this->assertSame( 'empty', expRavenDBReader::tableName( '@empty' ) );
        $this->assertSame( array( 'a' => 1 ), expKeyValueReader::document( '{"a":1}' ) );
        $this->assertSame( array( 'value' => '[1,2]' ), expKeyValueReader::document( '[1,2]' ) );
        $this->assertSame( array( 'value' => 'plain' ), expKeyValueReader::document( 'plain' ) );
        $this->assertSame( array( 'value' => array( 1, 2 ) ), expKeyValueReader::document( array( 1, 2 ) ) );
        $this->assertSame( array( 'value' => base64_encode( "\xff\xfe" ) ), expKeyValueReader::document( "\xff\xfe" ) );
        $this->assertSame( array( 'value' => '{"a":1}' ), expKeyValueReader::document( '{"a":1}', false ) );
    }

    /** KV-02 */
    public function testRedisProtocol()
    {
        $this->assertSame( "*3\r\n\$3\r\nSET\r\n\$1\r\nk\r\n\$2\r\nvv\r\n", expRedisClient::encode( array( 'SET', 'k', 'vv' ) ) );
        $this->assertSame( 'tcp://127.0.0.1:6379', expRedisClient::address( '' ) );
        $this->assertSame( 'tcp://cache1:6380', expRedisClient::address( 'cache1', 6380 ) );
        $this->assertSame( 'tcp://cache1:7000', expRedisClient::address( 'cache1:7000', 6380 ) );
        $this->assertSame( 'tls://cache1:6379', expRedisClient::address( 'rediss://user@cache1' ) );
        $this->assertSame( 'tls://cache1:6379', expRedisClient::address( 'cache1', 0, true ) );
        $this->assertSame( 'tcp://cache1:6390', expRedisClient::address( 'valkey://cache1:6390/2' ) );
        $this->assertSame( 'unix:///run/valkey.sock', expRedisClient::address( '/run/valkey.sock' ) );
        $this->assertSame( 'tcp://[::1]:6379', expRedisClient::address( '::1' ) );
        $this->assertSame( 'tcp://[::1]:7000', expRedisClient::address( '[::1]:7000' ) );
        $this->assertSame( array( 'a' => '1', 'b' => '2' ), expRedisClient::pairs( array( 'a', '1', 'b', '2' ) ) );
        $info = expRedisClient::info( "# Server\r\nredis_version:7.4.1\r\nos:Linux\r\n" );
        $this->assertSame( '7.4.1', $info['redis_version'] );
        $this->assertSame( 'shop:order', expRedisReader::groupOfKey( 'shop:order:17', ':', 2 ) );
        $this->assertSame( '', expRedisReader::groupOfKey( 'counter' ) );
        $this->assertSame( 'a\\*b', expRedisReader::globEscape( 'a*b' ) );
        $this->assertSame( 42, expRedisReader::scalar( '42' ) );
        $this->assertSame( '007', expRedisReader::scalar( '007' ) );
        $this->assertSame( 1.5, expRedisReader::scalar( '1.5' ) );
    }

    private function redis()
    {
        $fake = new expRedisFake();
        $fake->keys = array(
            'user:2' => array( 'hash', array( 'name' => 'Bo', 'age' => '41', 'score' => '9.5' ) ),
            'user:1' => array( 'hash', array( 'name' => 'Ann', 'age' => '37', 'note' => "it's" ) ),
            'session:abc' => array( 'string', '{"user":1,"cart":[1,2]}' ),
            'session:def' => array( 'string', 'expired' ),
            'counter' => array( 'string', '17' ),
            'tags:hot' => array( 'set', array( 'b', 'a' ) ),
            'board:week' => array( 'zset', array( 'ann' => '10', 'bo' => '7.5' ) ),
            'queue:jobs' => array( 'list', array( 'j1', 'j2' ) ),
            'doc:1' => array( 'ReJSON-RL', array( 'title' => 'Hello', 'pages' => 3 ) ),
        );
        return array( $fake, new expRedisClient( 'h', 0, '', '', 2, array( 'transport' => $fake ) ) );
    }

    /** KV-03 */
    public function testRedisTables()
    {
        list( $fake, $client ) = $this->redis();
        $reader = new expRedisReader( $client );
        $this->assertSame( 'redis://h:6379/2', $reader->file() );
        $this->assertSame( array( 'keys', 'board', 'doc', 'queue', 'session', 'tags', 'user' ), $reader->tables() );
        $user = $reader->table( 'user' );
        $this->assertSame( array( 'doc_id' => 'text', 'name' => 'text', 'age' => 'integer', 'score' => 'double', 'note' => 'text' ),
                           array_map( function ( $f ) { return $f['type']; }, $user['fields'] ) );
        $this->assertSame( array( 'doc_id' ), $user['primary'] );
        $rows = array();
        $this->assertSame( 2, $reader->rows( 'user', function ( $row ) use ( &$rows ) { $rows[$row['doc_id']] = $row; } ) );
        ksort( $rows );
        $this->assertSame( array( 'doc_id' => 'user:1', 'name' => 'Ann', 'age' => 37, 'score' => null, 'note' => "it's" ), $rows['user:1'] );
        $session = array();
        $reader->rows( 'session', function ( $row ) use ( &$session ) { $session[$row['doc_id']] = $row; } );
        $this->assertSame( array( 'doc_id', 'user', 'cart', 'value' ), array_keys( $reader->table( 'session' )['fields'] ) );
        $this->assertSame( '[1,2]', $session['session:abc']['cart'] );
        $this->assertSame( 'expired', $session['session:def']['value'] );
        $one = function ( $table ) use ( $reader ) { $r = null; $reader->rows( $table, function ( $row ) use ( &$r ) { $r = $row; } ); return $r; };
        $this->assertSame( '["a","b"]', $one( 'tags' )['value'] );
        $this->assertSame( '{"ann":10,"bo":7.5}', $one( 'board' )['value'] );
        $this->assertSame( '["j1","j2"]', $one( 'queue' )['value'] );
        $this->assertSame( array( 'doc_id' => 'doc:1', 'title' => 'Hello', 'pages' => 3 ), $one( 'doc' ) );
        $this->assertSame( array( 'doc_id' => 'counter', 'value' => 17 ), array( 'doc_id' => $one( 'keys' )['doc_id'], 'value' => (int)$one( 'keys' )['value'] ) );
        // never KEYS
        $this->assertSame( array(), array_filter( $fake->log, function ( $c ) { return strtoupper( $c[0] ) === 'KEYS'; } ) );
    }

    /** KV-04 */
    public function testRedisPatternAndProduct()
    {
        list( , $client ) = $this->redis();
        $reader = new expRedisReader( $client, 'user:*', ':', 1, 500, 'valkey' );
        $this->assertSame( array( 'user' ), $reader->tables() );
        $this->assertSame( 'valkey', $reader->name() );
        $this->assertSame( 'Valkey 8.0.1', $reader->format() );
        $this->assertStringStartsWith( 'valkey://', $reader->file() );
        $flat = new expRedisReader( $client, '*', '' );
        $this->assertSame( array( 'keys' ), $flat->tables() );
        $this->assertSame( 9, $flat->rows( 'keys', function () {} ) );
        $sample = new expRedisReader( $client, '*', ':', 1, 1 );
        $this->assertCount( 1 + 3, $sample->table( 'user' )['fields'] );
    }

    private function riak( array $objects, &$log = null )
    {
        $transport = function ( $method, $path, $body, $headers ) use ( $objects, &$log ) {
            $log[] = $path;
            if ( $path === '/ping' )
                return array( 200, 'OK', 'text/plain' );
            if ( $path === '/stats' )
                return array( 200, '{"riak_kv_version":"riak_kv-3.0.16"}', 'application/json' );
            if ( $path === '/types/default/buckets?buckets=true' )
                return array( 200, json_encode( array( 'buckets' => array_keys( $objects ) ) ), 'application/json' );
            if ( preg_match( '#^/types/default/buckets/([^/]+)/keys\?keys=true$#', $path, $m ) )
                return array( 200, json_encode( array( 'keys' => array_reverse( array_keys( $objects[rawurldecode( $m[1] )] ) ) ) ), 'application/json' );
            if ( preg_match( '#^/types/default/buckets/([^/]+)/keys/([^?]+)(\?vtag=(.+))?$#', $path, $m ) )
            {
                $o = $objects[rawurldecode( $m[1] )][rawurldecode( $m[2] )];
                if ( isset( $o['siblings'] ) )
                    return empty( $m[4] ) ? array( 300, "Siblings:\n" . implode( "\n", array_keys( $o['siblings'] ) ) . "\n", 'text/plain' )
                                          : array( 200, $o['siblings'][$m[4]], 'application/json' );
                return array( 200, $o[1], $o[0] );
            }
            return array( 404, 'not found', 'text/plain' );
        };
        return new expKeyValueHttp( 'riak1', 0, expRiakReader::PORT, '', '', array( 'transport' => $transport ) );
    }

    /** KV-05 */
    public function testRiak()
    {
        $log = array();
        $http = $this->riak( array(
            'users' => array( 'u1' => array( 'application/json', '{"name":"Ann","age":37}' ), 'u2' => array( 'siblings' => array( 'v1' => '{"name":"Bo"}', 'v2' => '{"name":"B."}' ) ) ),
            'notes' => array( 'n1' => array( 'text/plain', 'hello' ) ),
        ), $log );
        $this->assertSame( 'http://riak1:8098', $http->url() );
        $reader = new expRiakReader( $http );
        $this->assertSame( 'Riak KV 3.0.16', $reader->format() );
        $this->assertSame( array( 'notes', 'users' ), $reader->tables() );
        $rows = array();
        $reader->rows( 'users', function ( $row ) use ( &$rows ) { $rows[] = $row; } );
        $this->assertSame( array( array( 'doc_id' => 'u1', 'name' => 'Ann', 'age' => 37 ), array( 'doc_id' => 'u2', 'name' => 'Bo', 'age' => null ) ), $rows );
        $notes = array();
        $reader->rows( 'notes', function ( $row ) use ( &$notes ) { $notes[] = $row; } );
        $this->assertSame( array( array( 'doc_id' => 'n1', 'value' => 'hello' ) ), $notes );
        $named = new expRiakReader( $http, 'default', array( 'users' ) );
        $log = array();
        $this->assertSame( array( 'users' ), $named->tables() );
        $this->assertNotContains( '/types/default/buckets?buckets=true', $log );
        $this->assertSame( array( 'value' => base64_encode( "\x00\xff" ) ), expRiakReader::decode( "\x00\xff", 'application/octet-stream' ) );
    }

    /** KV-06 */
    public function testRethinkDB()
    {
        // RFC 7677, section 3
        list( $final, $signature ) = expRethinkDBClient::scram( 'pencil', 'n=user,r=rOprNGfwEbeRWgbNEkqO',
                                                                'r=rOprNGfwEbeRWgbNEkqO%hvYDpWUa2RaTCAfuxFIlj)hNlF$k0,s=W22ZaJ0SNY7soEsUEjb6gQ==,i=4096' );
        $this->assertSame( 'c=biws,r=rOprNGfwEbeRWgbNEkqO%hvYDpWUa2RaTCAfuxFIlj)hNlF$k0,p=dHzbZapWIk4jUhN+Ute9ytag9zjfMHgsqmmiz7AndVQ=', $final );
        $this->assertSame( '6rriTRBi23WpRR/wtup+mMhUZUn/dB5nLTJRsjl95G4=', $signature );
        $this->assertSame( 'a=3Db=2Cc', expRethinkDBClient::saslName( 'a=b,c' ) );

        $docs = array( array( 'sku' => 'a1', 'name' => 'Lamp', 'at' => array( '$reql_type$' => 'TIME', 'epoch_time' => 1700000000.5, 'timezone' => '+00:00' ) ),
                       array( 'sku' => 'b2', 'name' => 'Desk', 'img' => array( '$reql_type$' => 'BINARY', 'data' => 'AAE=' ) ) );
        $transport = function ( array $term ) use ( $docs ) {
            switch ( $term[0] )
            {
                case expRethinkDBClient::TERM_DB_LIST: return array( array( 't' => 1, 'r' => array( array( 'rethinkdb', 'shop' ) ) ) );
                case expRethinkDBClient::TERM_TABLE_LIST: return array( array( 't' => 1, 'r' => array( array( 'products' ) ) ) );
                case expRethinkDBClient::TERM_INFO: return array( array( 't' => 1, 'r' => array( array( 'primary_key' => 'sku', 'type' => 'TABLE' ) ) ) );
                case expRethinkDBClient::TERM_LIMIT: return array( array( 't' => 2, 'r' => array_slice( $docs, 0, $term[1][1] ) ) );
                case expRethinkDBClient::TERM_TABLE: return array( array( 't' => 3, 'r' => array( $docs[0] ) ), array( 't' => 2, 'r' => array( $docs[1] ) ) );
            }
            return array( array( 't' => 18, 'r' => array( 'unknown term' ) ) );
        };
        $client = new expRethinkDBClient( 'rethink1', 0, 'admin', '', array( 'transport' => $transport ) );
        $reader = new expRethinkDBReader( $client, 'shop' );
        $this->assertSame( 'rethinkdb://rethink1:28015/shop', $reader->file() );
        $this->assertSame( array( 'products' ), $reader->tables() );
        $this->assertSame( array( 'sku', 'name', 'at', 'img' ), array_keys( $reader->table( 'products' )['fields'] ) );
        $rows = array();
        $this->assertSame( 2, $reader->rows( 'products', function ( $row ) use ( &$rows ) { $rows[] = $row; } ) );
        $this->assertSame( array( 'sku' => 'a1', 'name' => 'Lamp', 'at' => '2023-11-14 22:13:20', 'img' => null ), $rows[0] );
        $this->assertSame( 'AAE=', $rows[1]['img'] );
        try
        {
            new expRethinkDBReader( $client, 'nope' );
            $this->fail( 'a missing database' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'no database nope', $e->getMessage() );
        }
    }

    /** KV-07 */
    public function testRavenDB()
    {
        $orders = array();
        for ( $i = 1; $i <= 1500; $i++ )
            $orders[] = array( 'Company' => 'companies/' . ( $i % 7 ), 'Freight' => $i / 4, 'Lines' => array( array( 'Product' => 'p' . $i ) ),
                               '@metadata' => array( '@id' => sprintf( 'orders/%d-A', $i ), '@collection' => 'Orders' ) );
        $requests = array();
        $transport = function ( $method, $path, $body ) use ( $orders, &$requests ) {
            $requests[] = $path;
            if ( $path === '/databases/Shop/collections/stats' )
                return array( 200, json_encode( array( 'Collections' => array( 'Orders' => 1500, '@hilo' => 1 ) ) ) );
            if ( preg_match( '#^/databases/Shop/collections/docs\?name=Orders&start=(\d+)&pageSize=(\d+)$#', $path, $m ) )
                return array( 200, json_encode( array( 'Results' => array_slice( $orders, (int)$m[1], (int)$m[2] ) ) ) );
            if ( $path === '/build/version' )
                return array( 200, '{"ProductVersion":"6.2","FullVersion":"6.2.3"}' );
            return array( 404, '{"Message":"no route"}' );
        };
        $http = new expKeyValueHttp( 'https://raven1', 0, expRavenDBReader::PORT, '', '', array( 'transport' => $transport ) );
        $this->assertSame( 'https://raven1:8080', $http->url() );
        $reader = new expRavenDBReader( $http, 'Shop', 10 );
        $this->assertSame( 'RavenDB 6.2.3', $reader->format() );
        $this->assertSame( array( 'orders' ), $reader->tables() );
        $this->assertSame( array( 'doc_id' => 'text', 'Company' => 'text', 'Freight' => 'double', 'Lines' => 'memo' ),
                           array_map( function ( $f ) { return $f['type']; }, $reader->table( 'orders' )['fields'] ) );
        $ids = array();
        $this->assertSame( 1500, $reader->rows( 'orders', function ( $row ) use ( &$ids ) { $ids[] = $row['doc_id']; } ) );
        $this->assertSame( array( 'orders/1-A', 'orders/1500-A' ), array( $ids[0], end( $ids ) ) );
        $this->assertCount( 1500, array_unique( $ids ) );
        try
        {
            new expRavenDBReader( $http, 'Nope' );
            $this->fail( 'a missing database' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'HTTP 404: no route', $e->getMessage() );
        }
    }

    /** KV-08 */
    public function testImportIntoSQLite()
    {
        require_once dirname( __DIR__ ) . '/datatable/expDataTableTestLoader.php';
        require_once expDataTableTestLoader::root() . '/kernel/classes/msaccess/expaccessimport.php';
        if ( !in_array( 'sqlite', PDO::getAvailableDrivers(), true ) )
            $this->markTestSkipped( 'pdo_sqlite is not loaded' );
        $saved = array( isset( $GLOBALS['eZDebugGlobalInstance'] ) ? $GLOBALS['eZDebugGlobalInstance'] : null, isset( $GLOBALS['eZDebugEnabled'] ) ? $GLOBALS['eZDebugEnabled'] : null );
        $GLOBALS['eZDebugGlobalInstance'] = new eZDebug();
        $GLOBALS['eZDebugEnabled'] = false;
        $file = sys_get_temp_dir() . '/exp-kv-import-' . getmypid() . '.sqlite';
        try
        {
            list( , $client ) = $this->redis();
            $reader = new expRedisReader( $client );
            $target = new expPDODB( array( 'pdo_dsn' => 'sqlite:' . $file ) );
            $result = expAccessImport::run( $reader, $target, array( 'prefix' => 'kv_', 'tables' => array( 'user', 'session' ) ) );
            $this->assertTrue( $result['ok'], json_encode( $result ) );
            $rows = $target->arrayQuery( 'SELECT doc_id, name, age FROM kv_user ORDER BY doc_id' );
            $this->assertSame( array( 'user:1', 'user:2' ), array_column( $rows, 'doc_id' ) );
            $this->assertSame( array( 37, 41 ), array_map( 'intval', array_column( $rows, 'age' ) ) );
            $this->assertSame( 2, (int)$target->arrayQuery( 'SELECT COUNT(*) AS n FROM kv_session' )[0]['n'] );
        }
        finally
        {
            if ( is_file( $file ) )
                unlink( $file );
            if ( class_exists( 'expKernelTableSchema', false ) )
                expKernelTableSchema::reset();
            $GLOBALS['eZDebugGlobalInstance'] = $saved[0];
            $GLOBALS['eZDebugEnabled'] = $saved[1];
        }
    }
}
?>
