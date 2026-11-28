<?php
/**
 * The cloud document database imports against their emulators (each test skips without its own):
 *
 *  CNL-01 - DynamoDB Local (EXP_TEST_DYNAMODB_URL, e.g. http://127.0.0.1:8000): a table made and filled through the
 *           API with the reader's own signing, 1,200 items read over several Scan pages, imported into SQLite with
 *           the key attribute as the primary key and the attribute types kept
 *  CNL-02 - The Azure Cosmos DB emulator, API for NoSQL (EXP_TEST_COSMOSDB_URL, e.g. http://127.0.0.1:8081; the
 *           emulator's well-known key unless EXP_TEST_COSMOSDB_KEY): a database, a container with a partition key and
 *           250 documents, read by the feed page by page, the system fields left out
 *  CNL-03 - The Firestore emulator (EXP_TEST_FIRESTORE_URL): 130 documents read page by page; without credentials the
 *           reader sends the emulator's admin token, which listing the collections needs
 *  CNL-04 - The Datastore emulator (EXP_TEST_DATASTORE_URL, EXP_TEST_DATASTORE_PROJECT): 120 entities of a namespace
 *           read by cursor; the kind Order is the table order
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

foreach ( array( 'kernel/classes/msaccess/expaccessreader.php', 'kernel/classes/couch/expcouchbasereader.php', 'kernel/classes/couch/expcouchdbreader.php',
                 'kernel/classes/cloudnosql/expcloudnosqlhttp.php', 'kernel/classes/cloudnosql/expcloudnosqlreader.php',
                 'kernel/classes/cloudnosql/expdynamodbreader.php', 'kernel/classes/cloudnosql/expcosmosdbreader.php',
                 'kernel/classes/cloudnosql/expgoogleauth.php', 'kernel/classes/cloudnosql/expfirestorereader.php',
                 'kernel/classes/cloudnosql/expdatastorereader.php' ) as $file )
    require_once dirname( __DIR__, 6 ) . '/' . $file;

/** The DynamoDB reader with its signed API call open to the test, to make and fill a table */
class expDynamoDBLiveReader extends expDynamoDBReader
{
    public function api( $operation, array $request )
    {
        return $this->call( $operation, $request, $operation );
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('cloudnosql')]
#[\PHPUnit\Framework\Attributes\Group('cloudnosql-live')]
class expCloudNoSQLImportLiveTest extends PHPUnit\Framework\TestCase
{
    /** The key of the Cosmos DB emulator, published by Microsoft */
    const COSMOS_EMULATOR_KEY = 'C2y6yDjf5/R+ob0N8A7Cgv30VRDJIWEHLM+4QDU5DE2nQ9nDuVTqobD4b8mGGyPMbIZnqyMsEcaGQy67XIw/Jw==';

    private $files = array();

    /** @var expCloudNoSQLHttp|null one client (one connection) for the test's own requests */
    private $client;

    private function client()
    {
        if ( $this->client === null )
            $this->client = new expCloudNoSQLHttp();
        return $this->client;
    }

    protected function tearDown(): void
    {
        $this->client = null;
        foreach ( $this->files as $file )
            if ( is_file( $file ) )
                unlink( $file );
        $this->files = array();
    }

    private function target()
    {
        $file = sys_get_temp_dir() . '/exp-cloudnosql-live-' . getmypid() . '-' . count( $this->files ) . '.sqlite';
        $this->files[] = $file;
        return new expPDODB( array( 'pdo_dsn' => 'sqlite:' . $file ) );
    }

    /** CNL-01 */
    public function testDynamoDBLocal()
    {
        $url = (string)getenv( 'EXP_TEST_DYNAMODB_URL' );
        if ( $url === '' )
            $this->markTestSkipped( 'No DynamoDB Local (EXP_TEST_DYNAMODB_URL)' );
        $reader = new expDynamoDBLiveReader( new expCloudNoSQLHttp(), $url, 'us-east-1', 'explive', 'explive' );
        $table = 'exp_live_orders_' . getmypid();
        $reader->api( 'CreateTable', array( 'TableName' => $table, 'BillingMode' => 'PAY_PER_REQUEST',
                                            'AttributeDefinitions' => array( array( 'AttributeName' => 'order_id', 'AttributeType' => 'S' ) ),
                                            'KeySchema' => array( array( 'AttributeName' => 'order_id', 'KeyType' => 'HASH' ) ) ) );
        try
        {
            $items = array();
            for ( $i = 1; $i <= 1200; $i++ )
                $items[] = array( 'PutRequest' => array( 'Item' => array(
                    'order_id' => array( 'S' => sprintf( 'o%04d', $i ) ), 'qty' => array( 'N' => (string)$i ),
                    'price' => array( 'N' => (string)( $i / 4 ) ), 'paid' => array( 'BOOL' => $i % 2 === 0 ),
                    'tags' => array( 'SS' => array( 'b', 'a' ) ), 'note' => array( 'S' => str_repeat( 'x', 200 ) . " Grüße $i" ) ) ) );
            foreach ( array_chunk( $items, 25 ) as $chunk )
                $reader->api( 'BatchWriteItem', array( 'RequestItems' => array( $table => $chunk ) ) );

            $this->assertContains( $table, $reader->tables() );
            $definition = $reader->table( $table );
            $this->assertSame( array( 'order_id' ), $definition['primary'] );
            $target = $this->target();
            $result = expAccessImport::run( $reader, $target, array( 'prefix' => 'dy_', 'tables' => array( $table ) ) );
            $this->assertTrue( $result['ok'], json_encode( $result ) );
            $this->assertSame( array( 1200, 1200 ), array( $result['tables'][$table]['read'], $result['tables'][$table]['written'] ) );
            $row = $target->arrayQuery( "SELECT order_id, qty, price, paid, note FROM dy_$table WHERE order_id = 'o0008'" )[0];
            $this->assertSame( array( 'o0008', 8, 2.0, 1 ), array( $row['order_id'], (int)$row['qty'], (float)$row['price'], (int)$row['paid'] ) );
            $this->assertStringEndsWith( 'Grüße 8', $row['note'] );
        }
        finally
        {
            $reader->api( 'DeleteTable', array( 'TableName' => $table ) );
        }
    }

    /** A request to the Cosmos DB emulator with master key authorization */
    private function cosmos( $url, $key, $verb, $type, $link, $path, $body = null, array $extra = array() )
    {
        $date = gmdate( 'D, d M Y H:i:s \G\M\T' );
        $headers = array_merge( array( 'Accept: application/json', 'Content-Type: application/json', 'x-ms-date: ' . $date, 'x-ms-version: 2018-12-31',
                                       'authorization: ' . expCosmosDBReader::authorization( $verb, $type, $link, $date, $key ) ), $extra );
        return $this->client()->request( $verb, rtrim( $url, '/' ) . $path, $headers, $body === null ? null : json_encode( $body ) );
    }

    /** CNL-02 */
    public function testCosmosDBEmulator()
    {
        $url = (string)getenv( 'EXP_TEST_COSMOSDB_URL' );
        if ( $url === '' )
            $this->markTestSkipped( 'No Cosmos DB emulator (EXP_TEST_COSMOSDB_URL)' );
        $key = (string)getenv( 'EXP_TEST_COSMOSDB_KEY' ) ?: self::COSMOS_EMULATOR_KEY;
        $db = 'explive' . getmypid();
        list( $status, $answer ) = $this->cosmos( $url, $key, 'POST', 'dbs', '', '/dbs', array( 'id' => $db ) );
        $this->assertContains( $status, array( 200, 201 ), json_encode( $answer ) );
        try
        {
            list( $status, $answer ) = $this->cosmos( $url, $key, 'POST', 'colls', "dbs/$db", "/dbs/$db/colls",
                                                      array( 'id' => 'orders', 'partitionKey' => array( 'paths' => array( '/customer' ), 'kind' => 'Hash' ) ) );
            $this->assertContains( $status, array( 200, 201 ), json_encode( $answer ) );
            for ( $i = 1; $i <= 250; $i++ )
            {
                $customer = 'c' . ( $i % 5 );
                list( $status, $answer ) = $this->cosmos( $url, $key, 'POST', 'docs', "dbs/$db/colls/orders", "/dbs/$db/colls/orders/docs",
                                                          array( 'id' => "order-$i", 'customer' => $customer, 'total' => $i * 1.5, 'lines' => array( array( 'sku' => "s$i" ) ) ),
                                                          array( 'x-ms-documentdb-partitionkey: ' . json_encode( array( $customer ) ) ) );
                $this->assertContains( $status, array( 200, 201 ), json_encode( $answer ) );
            }
            $reader = new expCosmosDBReader( new expCloudNoSQLHttp(), $url, $db, $key );
            $this->assertSame( array( 'orders' ), $reader->tables() );
            $definition = $reader->table( 'orders' );
            $this->assertArrayNotHasKey( '_rid', $definition['fields'] );
            $target = $this->target();
            $result = expAccessImport::run( $reader, $target, array( 'prefix' => 'cz_' ) );
            $this->assertTrue( $result['ok'], json_encode( $result ) );
            $this->assertSame( array( 250, 250 ), array( $result['tables']['orders']['read'], $result['tables']['orders']['written'] ) );
            $row = $target->arrayQuery( "SELECT customer, total, lines FROM cz_orders WHERE doc_id = 'order-8'" )[0];
            $this->assertSame( array( 'c3', 12.0, '[{"sku":"s8"}]' ), array( $row['customer'], (float)$row['total'], $row['lines'] ) );
        }
        finally
        {
            $this->cosmos( $url, $key, 'DELETE', 'dbs', "dbs/$db", "/dbs/$db" );
        }
    }

    /** A JSON request to an emulator without credentials */
    private function plain( $verb, $url, $body = null )
    {
        return $this->client()->request( $verb, $url, array( 'Content-Type: application/json', 'Accept: application/json' ),
                                                     $body === null ? null : json_encode( $body, JSON_UNESCAPED_SLASHES ) );
    }

    /** CNL-03 - the Firestore emulator (EXP_TEST_FIRESTORE_URL, e.g. http://127.0.0.1:8080): 130 documents over pages */
    public function testFirestoreEmulator()
    {
        $url = rtrim( (string)getenv( 'EXP_TEST_FIRESTORE_URL' ), '/' );
        if ( $url === '' )
            $this->markTestSkipped( 'No Firestore emulator (EXP_TEST_FIRESTORE_URL)' );
        $project = 'exp-live-' . getmypid();
        $base = "$url/v1/projects/$project/databases/(default)/documents";
        for ( $i = 1; $i <= 130; $i++ )
        {
            list( $status, $answer ) = $this->plain( 'POST', "$base/orders?documentId=order-$i", array( 'fields' => array(
                'customer' => array( 'stringValue' => 'c' . ( $i % 5 ) ), 'total' => array( 'doubleValue' => $i * 1.5 ),
                'qty' => array( 'integerValue' => (string)$i ), 'paid' => array( 'booleanValue' => $i % 2 === 0 ) ) ) );
            $this->assertSame( 200, $status, "$base/orders " . json_encode( $answer ) );
        }
        try
        {
            $http = new expCloudNoSQLHttp();
            $reader = new expFirestoreReader( $http, $url, $project, '', new expGoogleAuth( $http, '' ), 20 );
            $this->assertSame( array( 'orders' ), $reader->tables() );
            $target = $this->target();
            $result = expAccessImport::run( $reader, $target, array( 'prefix' => 'fs_' ) );
            $this->assertTrue( $result['ok'], json_encode( $result ) );
            $this->assertSame( array( 130, 130 ), array( $result['tables']['orders']['read'], $result['tables']['orders']['written'] ) );
            $row = $target->arrayQuery( "SELECT customer, total, qty, paid FROM fs_orders WHERE doc_id = 'order-8'" )[0];
            $this->assertSame( array( 'c3', 12.0, 8, 1 ), array( $row['customer'], (float)$row['total'], (int)$row['qty'], (int)$row['paid'] ) );
        }
        finally
        {
            $this->plain( 'DELETE', "$url/emulator/v1/projects/$project/databases/(default)/documents" );
        }
    }

    /** CNL-04 - the Datastore emulator (EXP_TEST_DATASTORE_URL and EXP_TEST_DATASTORE_PROJECT): 120 entities by cursor */
    public function testDatastoreEmulator()
    {
        $url = rtrim( (string)getenv( 'EXP_TEST_DATASTORE_URL' ), '/' );
        if ( $url === '' )
            $this->markTestSkipped( 'No Datastore emulator (EXP_TEST_DATASTORE_URL)' );
        $project = (string)getenv( 'EXP_TEST_DATASTORE_PROJECT' ) ?: 'exp-live';
        $namespace = 'live' . getmypid();
        $mutations = array();
        for ( $i = 1; $i <= 120; $i++ )
            $mutations[] = array( 'upsert' => array(
                'key' => array( 'partitionId' => array( 'projectId' => $project, 'namespaceId' => $namespace ), 'path' => array( array( 'kind' => 'Order', 'name' => "order-$i" ) ) ),
                'properties' => array( 'customer' => array( 'stringValue' => 'c' . ( $i % 5 ) ), 'total' => array( 'doubleValue' => $i * 1.5 ),
                                       'qty' => array( 'integerValue' => (string)$i ) ) ) );
        list( $status, $answer ) = $this->plain( 'POST', "$url/v1/projects/$project:commit", array( 'mode' => 'NON_TRANSACTIONAL', 'mutations' => $mutations ) );
        $this->assertSame( 200, $status, "$url " . json_encode( $answer ) );
        $http = new expCloudNoSQLHttp();
        $reader = new expDatastoreReader( $http, $url, $project, $namespace, new expGoogleAuth( $http, '' ), 20 );
        $this->assertSame( array( 'order' ), $reader->tables(), 'a kind is a table of a lower-case name' );
        $target = $this->target();
        $result = expAccessImport::run( $reader, $target, array( 'prefix' => 'ds_' ) );
        $this->assertTrue( $result['ok'], json_encode( $result ) );
        $this->assertSame( array( 120, 120 ), array( $result['tables']['order']['read'], $result['tables']['order']['written'] ) );
        $row = $target->arrayQuery( "SELECT customer, total, qty FROM ds_order WHERE doc_id = 'order-8'" )[0];
        $this->assertSame( array( 'c3', 12.0, 8 ), array( $row['customer'], (float)$row['total'], (int)$row['qty'] ) );
    }
}
