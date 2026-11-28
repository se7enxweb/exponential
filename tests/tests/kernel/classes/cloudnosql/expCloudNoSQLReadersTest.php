<?php
/**
 * The readers of the cloud document database imports (Amazon DynamoDB, Google Firestore and Datastore, Azure Cosmos
 * DB), without a server: every request answered by a stand-in.
 *
 *  CN-01 - AWS Signature Version 4: the AWS test suite's get-vanilla request
 *  CN-02 - DynamoDB: attribute values, ListTables and Scan page by page, the key attributes as the primary key
 *  CN-03 - Firestore: values, collections, documents page by page, doc_id the document's id
 *  CN-04 - Datastore: kinds without Datastore's own, entities page by page by cursor, doc_id the name or id
 *  CN-05 - Cosmos DB: the master key signature of Microsoft's example; containers, the partition key in the primary
 *          key, the system fields left out, the read feed page by page by continuation
 *  CN-06 - Google: a service account key signs a JWT the public key verifies; a plain value is a token; none: emulator
 *  CN-07 - the sources: an emulator URL in --server, the default servers, the engines as import sources only
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

foreach ( array( 'kernel/classes/msaccess/expaccessreader.php', 'kernel/classes/couch/expcouchbasereader.php', 'kernel/classes/couch/expcouchdbreader.php',
                 'kernel/classes/cloudnosql/expcloudnosqlhttp.php', 'kernel/classes/cloudnosql/expcloudnosqlreader.php',
                 'kernel/classes/cloudnosql/expdynamodbreader.php', 'kernel/classes/cloudnosql/expgoogleauth.php',
                 'kernel/classes/cloudnosql/expfirestorereader.php', 'kernel/classes/cloudnosql/expdatastorereader.php',
                 'kernel/classes/cloudnosql/expcosmosdbreader.php', 'kernel/classes/cloudnosql/expcloudnosqlsources.php' ) as $file )
    require_once dirname( __DIR__, 5 ) . '/' . $file;

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('cloudnosql')]
class expCloudNoSQLReadersTest extends PHPUnit\Framework\TestCase
{
    /** The requests a stand-in saw */
    private $seen = array();

    /** A client whose requests $answer answers */
    private function http( callable $answer )
    {
        return new expCloudNoSQLHttp( array( 'transport' => function ( $method, $url, array $headers, $body ) use ( $answer ) {
            $this->seen[] = array( $method, $url, $headers, $body );
            return $answer( $method, $url, $headers, $body === null ? null : json_decode( $body, true ) );
        } ) );
    }

    private static function header( array $headers, $name )
    {
        foreach ( $headers as $line )
            if ( stripos( $line, $name . ':' ) === 0 )
                return trim( substr( $line, strlen( $name ) + 1 ) );
        return null;
    }

    /** CN-01 */
    public function testSignatureVersion4()
    {
        $authorization = expDynamoDBReader::sign( 'GET', '/', '', array( 'host' => 'example.amazonaws.com', 'x-amz-date' => '20150830T123600Z' ), '',
                                                  'service', 'us-east-1', 'AKIDEXAMPLE', 'wJalrXUtnFEMI/K7MDENG+bPxRfiCYEXAMPLEKEY' );
        $this->assertSame( 'AWS4-HMAC-SHA256 Credential=AKIDEXAMPLE/20150830/us-east-1/service/aws4_request, SignedHeaders=host;x-amz-date, '
                           . 'Signature=5fa00fa31553b73ebf1942676e86291e8372ff2a2260956d9b8aae1d763fbf31', $authorization );
    }

    /** CN-02 */
    public function testDynamoDB()
    {
        $this->assertSame( array( 'n' => 5, 'big' => '1234567890123456789012', 'f' => 1.5, 's' => 'x', 'b' => true, 'z' => null,
                                  'm' => array( 'k' => array( 1, 'two' ) ), 'ss' => array( 'a', 'b' ), 'ns' => array( 1, 2.5 ) ),
                           expDynamoDBReader::unmarshalItem( array( 'n' => array( 'N' => '5' ), 'big' => array( 'N' => '1234567890123456789012' ), 'f' => array( 'N' => '1.5' ),
                                                                    's' => array( 'S' => 'x' ), 'b' => array( 'BOOL' => true ), 'z' => array( 'NULL' => true ),
                                                                    'm' => array( 'M' => array( 'k' => array( 'L' => array( array( 'N' => '1' ), array( 'S' => 'two' ) ) ) ) ),
                                                                    'ss' => array( 'SS' => array( 'a', 'b' ) ), 'ns' => array( 'NS' => array( '1', '2.5' ) ) ) ) );
        $items = array();
        for ( $i = 1; $i <= 1500; $i++ )
            $items[] = array( 'shop' => array( 'S' => 'main' ), 'n' => array( 'N' => (string)$i ), 'total' => array( 'N' => $i . '.25' ), 'tags' => array( 'SS' => array( 't' ) ) );
        $http = $this->http( function ( $method, $url, $headers, $body ) use ( $items ) {
            $target = self::header( $headers, 'x-amz-target' );
            if ( $target === 'DynamoDB_20120810.ListTables' )
                return isset( $body['ExclusiveStartTableName'] ) ? array( 200, array( 'TableNames' => array( 'Orders' ) ) )
                                                                 : array( 200, array( 'TableNames' => array( 'Accounts' ), 'LastEvaluatedTableName' => 'Accounts' ) );
            if ( $target === 'DynamoDB_20120810.DescribeTable' )
                return array( 200, array( 'Table' => array( 'KeySchema' => array( array( 'AttributeName' => 'n', 'KeyType' => 'RANGE' ), array( 'AttributeName' => 'shop', 'KeyType' => 'HASH' ) ) ) ) );
            if ( $target === 'DynamoDB_20120810.Scan' )
            {
                $from = isset( $body['ExclusiveStartKey'] ) ? (int)$body['ExclusiveStartKey']['n']['N'] : 0;
                $page = array_slice( $items, $from, $body['Limit'] );
                $answer = array( 'Items' => $page );
                if ( $from + count( $page ) < count( $items ) )
                    $answer['LastEvaluatedKey'] = array( 'shop' => array( 'S' => 'main' ), 'n' => array( 'N' => (string)( $from + count( $page ) ) ) );
                return array( 200, $answer );
            }
            return array( 400, array( '__type' => 'com.amazonaws.dynamodb.v20120810#UnknownOperationException' ) );
        } );
        $reader = new expDynamoDBReader( $http, 'http://localhost:8000', 'us-east-1', 'local', 'local-secret', '', 10 );
        $reader->clock = function () { return 1764300000; };
        $this->assertSame( array( 'accounts', 'orders' ), $reader->tables() );
        $d = $reader->table( 'orders' );
        $this->assertSame( array( 'shop', 'n' ), $d['primary'] );
        $this->assertSame( array( 'shop', 'n', 'total', 'tags' ), array_keys( $d['fields'] ) );
        $this->assertSame( array( 'text', 'integer', 'double', 'memo' ), array_column( $d['fields'], 'type' ) );
        $this->assertTrue( $d['fields']['n']['not_null'] );
        $rows = array();
        $this->assertSame( 1500, $reader->rows( 'orders', function ( $row ) use ( &$rows ) { $rows[] = $row; } ) );
        $this->assertSame( array( 'shop' => 'main', 'n' => 1500, 'total' => 1500.25, 'tags' => '["t"]' ), $rows[1499] );
        $last = end( $this->seen );
        $this->assertSame( 'http://localhost:8000/', $last[1] );
        $this->assertStringStartsWith( 'AWS4-HMAC-SHA256 Credential=local/20251128/us-east-1/dynamodb/aws4_request, SignedHeaders=content-type;host;x-amz-date;x-amz-target, Signature=',
                                       self::header( $last[2], 'authorization' ) );
        $this->assertNull( self::header( $last[2], 'host' ), 'curl sends the host itself' );

        $failing = new expDynamoDBReader( $this->http( function () { return array( 400, array( '__type' => 'com.amazonaws.dynamodb.v20120810#UnrecognizedClientException', 'message' => 'The security token included in the request is invalid.' ) ); } ),
                                          'https://dynamodb.eu-central-1.amazonaws.com', 'eu-central-1', 'AKIA', 'wrong' );
        try
        {
            $failing->tables();
            $this->fail( 'no error' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'UnrecognizedClientException: The security token included in the request is invalid. (HTTP 400)', $e->getMessage() );
            $this->assertStringNotContainsString( 'wrong', $e->getMessage() );
        }
    }

    /** CN-03 */
    public function testFirestore()
    {
        $this->assertSame( array( 'p', '(default)' ), expFirestoreReader::split( 'p' ) );
        $this->assertSame( array( 'p', 'db2' ), expFirestoreReader::split( 'p/db2' ) );
        $docs = array();
        for ( $i = 1; $i <= 1200; $i++ )
            $docs[] = array( 'name' => "projects/demo/databases/(default)/documents/users/u$i",
                             'fields' => array( 'name' => array( 'stringValue' => "User $i" ), 'age' => array( 'integerValue' => (string)( 20 + $i % 50 ) ),
                                                'joined' => array( 'timestampValue' => '2026-01-02T03:04:05.123Z' ), 'admin' => array( 'booleanValue' => $i === 1 ),
                                                'address' => array( 'mapValue' => array( 'fields' => array( 'city' => array( 'stringValue' => 'Bern' ) ) ) ),
                                                'roles' => array( 'arrayValue' => array( 'values' => array( array( 'stringValue' => 'a' ) ) ) ) ) );
        $http = $this->http( function ( $method, $url, $headers, $body ) use ( $docs ) {
            $this->assertSame( 'Bearer owner', self::header( $headers, 'Authorization' ), 'the emulator\'s admin token without credentials' );
            if ( $method === 'POST' && substr( $url, -18 ) === ':listCollectionIds' )
                return array( 200, array( 'collectionIds' => array( 'users', 'audit-log' ) ) );
            if ( preg_match( '#/documents/users\?pageSize=(\d+)(?:&pageToken=(\d+))?$#', $url, $m ) )
            {
                $from = isset( $m[2] ) ? (int)$m[2] : 0;
                $page = array( 'documents' => array_slice( $docs, $from, (int)$m[1] ) );
                if ( $from + (int)$m[1] < count( $docs ) )
                    $page['nextPageToken'] = (string)( $from + (int)$m[1] );
                return array( 200, $page );
            }
            return array( 404, array( 'error' => array( 'code' => 404, 'message' => 'not found: ' . $url ) ) );
        } );
        $reader = new expFirestoreReader( $http, 'http://localhost:8080', 'demo', '', new expGoogleAuth( $http, '' ), 20 );
        $this->assertSame( array( 'audit_log', 'users' ), $reader->tables() );
        $this->assertSame( 'firestore://localhost:8080/demo/(default)', $reader->file() );
        $d = $reader->table( 'users' );
        $this->assertSame( array( 'doc_id' ), $d['primary'] );
        $this->assertSame( array( 'doc_id', 'name', 'age', 'joined', 'admin', 'address', 'roles' ), array_keys( $d['fields'] ) );
        $rows = array();
        $this->assertSame( 1200, $reader->rows( 'users', function ( $row ) use ( &$rows ) { $rows[] = $row; } ) );
        $this->assertSame( array( 'doc_id' => 'u1', 'name' => 'User 1', 'age' => 21, 'joined' => '2026-01-02 03:04:05', 'admin' => 1,
                                  'address' => '{"city":"Bern"}', 'roles' => '["a"]' ), $rows[0] );
        $this->assertSame( 'u1200', $rows[1199]['doc_id'] );
    }

    /** CN-04 */
    public function testDatastore()
    {
        $this->assertSame( array( 'p', 'shop' ), expDatastoreReader::split( 'p/shop' ) );
        $entities = array();
        for ( $i = 1; $i <= 1001; $i++ )
            $entities[] = array( 'entity' => array( 'key' => array( 'path' => array( array( 'kind' => 'Order', $i % 2 ? 'id' : 'name' => $i % 2 ? (string)$i : "o$i" ) ) ),
                                                    'properties' => array( 'total' => array( 'doubleValue' => 2.5 ), 'customer' => array( 'keyValue' => array( 'path' => array( array( 'kind' => 'Customer', 'name' => 'c1' ) ) ) ),
                                                                           'line' => array( 'entityValue' => array( 'properties' => array( 'sku' => array( 'stringValue' => 'X' ) ) ) ) ) ) );
        $http = $this->http( function ( $method, $url, $headers, $body ) use ( $entities ) {
            $this->assertSame( 'Authorization: Bearer ya29.token', $headers[2] );
            $this->assertSame( 'http://localhost:8081/v1/projects/demo:runQuery', $url );
            $this->assertSame( array( 'projectId' => 'demo', 'namespaceId' => 'shop' ), $body['partitionId'] );
            $kind = $body['query']['kind'][0]['name'];
            if ( $kind === '__kind__' )
                return array( 200, array( 'batch' => array( 'moreResults' => 'NO_MORE_RESULTS', 'entityResults' => array(
                    array( 'entity' => array( 'key' => array( 'path' => array( array( 'kind' => '__kind__', 'name' => 'Order' ) ) ) ) ),
                    array( 'entity' => array( 'key' => array( 'path' => array( array( 'kind' => '__kind__', 'name' => '__Stat_Total__' ) ) ) ) ) ) ) ) );
            $from = isset( $body['query']['startCursor'] ) ? (int)$body['query']['startCursor'] : 0;
            $page = array_slice( $entities, $from, $body['query']['limit'] );
            $done = $from + count( $page ) >= count( $entities );
            return array( 200, array( 'batch' => array( 'entityResults' => $page, 'endCursor' => (string)( $from + count( $page ) ),
                                                        'moreResults' => $done ? 'NO_MORE_RESULTS' : 'MORE_RESULTS_AFTER_LIMIT' ) ) );
        } );
        $reader = new expDatastoreReader( $http, 'http://localhost:8081', 'demo', 'shop', new expGoogleAuth( $http, 'ya29.token' ), 5 );
        $this->assertSame( array( 'order' ), $reader->tables() );
        $rows = array();
        $this->assertSame( 1001, $reader->rows( 'order', function ( $row ) use ( &$rows ) { $rows[] = $row; } ) );
        $this->assertSame( array( 'doc_id' => '1', 'total' => 2.5, 'customer' => 'Customer:c1', 'line' => '{"sku":"X"}' ), $rows[0] );
        $this->assertSame( 'o1000', $rows[999]['doc_id'] );
    }

    /** CN-05 */
    public function testCosmosDB()
    {
        // Microsoft's example of the REST API's documentation (Access control on Cosmos DB resources)
        $this->assertSame( 'type=master&ver=1.0&sig=c09PEVJrgp2uQRkr934kFbTqhByc7TVr3OHyqlu+c+c=',
                           rawurldecode( expCosmosDBReader::authorization( 'GET', 'dbs', 'dbs/ToDoList', 'Thu, 27 Apr 2017 00:51:12 GMT',
                                                                           'dsZQi3KtZmCv1ljt3VNWNm7sQUF1y5rJfC6kv5JiwvW0EndXdDku/dkKBp8/ufDToSxLzR4y+O/0H/t4bQtVNw==' ) ) );
        $docs = array();
        for ( $i = 1; $i <= 1100; $i++ )
            $docs[] = array( 'id' => "d$i", 'region' => $i % 2 ? 'eu' : 'us', 'qty' => $i, '_rid' => 'x', '_self' => 'y', '_etag' => 'z', '_ts' => 1, '_attachments' => 'a' );
        $http = $this->http( function ( $method, $url, $headers, $body ) use ( $docs ) {
            $this->assertNotNull( self::header( $headers, 'x-ms-date' ) );
            $this->assertStringStartsWith( 'type%3Dmaster%26ver%3D1.0%26sig%3D', self::header( $headers, 'authorization' ) );
            if ( $url === 'https://localhost:8081/dbs/shop/colls' )
                return array( 200, array( 'DocumentCollections' => array( array( 'id' => 'orders', 'partitionKey' => array( 'paths' => array( '/region' ) ) ),
                                                                         array( 'id' => 'plain', 'partitionKey' => array( 'paths' => array( '/id' ) ) ) ) ) );
            if ( $url === 'https://localhost:8081/dbs/shop/colls/orders/docs' )
            {
                $from = (int)self::header( $headers, 'x-ms-continuation' );
                $size = (int)self::header( $headers, 'x-ms-max-item-count' );
                $page = array_slice( $docs, $from, $size );
                return array( 200, array( 'Documents' => $page ), $from + count( $page ) < count( $docs ) ? array( 'x-ms-continuation' => (string)( $from + count( $page ) ) ) : array() );
            }
            return array( 404, array( 'code' => 'NotFound', 'message' => 'no ' . $url ) );
        } );
        $reader = new expCosmosDBReader( $http, 'https://localhost:8081', 'shop', 'C2y6yDjf5/R+ob0N8A7Cgv30VRDJIWEHLM+4QDU5DE2nQ9nDuVTqobD4b8mGGyPMbIZnqyMsEcaGQy67XIw/Jw==', 50 );
        $this->assertSame( array( 'orders', 'plain' ), $reader->tables() );
        $d = $reader->table( 'orders' );
        $this->assertSame( array( 'region', 'doc_id' ), $d['primary'] );
        $this->assertSame( array( 'region', 'doc_id', 'qty' ), array_keys( $d['fields'] ) );
        $rows = array();
        $this->assertSame( 1100, $reader->rows( 'orders', function ( $row ) use ( &$rows ) { $rows[] = $row; } ) );
        $this->assertSame( array( 'region' => 'us', 'doc_id' => 'd1100', 'qty' => 1100 ), $rows[1099] );
        $this->expectException( RuntimeException::class );
        new expCosmosDBReader( $http, 'https://localhost:8081', 'shop', 'not base64 !' );
    }

    /** CN-06 */
    public function testGoogleAuth()
    {
        if ( !function_exists( 'openssl_pkey_new' ) )
            $this->markTestSkipped( 'openssl' );
        $key = openssl_pkey_new( array( 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA ) );
        openssl_pkey_export( $key, $pem );
        $public = openssl_pkey_get_details( $key )['key'];
        $account = json_encode( array( 'type' => 'service_account', 'client_email' => 'reader@demo.iam.gserviceaccount.com', 'private_key' => $pem, 'token_uri' => 'https://oauth2.example/token' ) );
        $asked = 0;
        $http = $this->http( function ( $method, $url, $headers, $body ) use ( &$asked ) {
            $asked++;
            return array( 200, array( 'access_token' => 'tok' . $asked, 'expires_in' => 3600 ) );
        } );
        $auth = new expGoogleAuth( $http, $account );
        $auth->clock = function () { return 1764300000; };
        $this->assertSame( 'Authorization: Bearer tok1', $auth->header() );
        $this->assertSame( 'Authorization: Bearer tok1', $auth->header(), 'kept until it expires' );
        $this->assertSame( 1, $asked );
        $request = $this->seen[0];
        $this->assertSame( 'https://oauth2.example/token', $request[1] );
        parse_str( $request[3], $form );
        $this->assertSame( 'urn:ietf:params:oauth:grant-type:jwt-bearer', $form['grant_type'] );
        list( $h, $c, $s ) = explode( '.', $form['assertion'] );
        $claims = json_decode( base64_decode( strtr( $c, '-_', '+/' ) ), true );
        $this->assertSame( array( 'reader@demo.iam.gserviceaccount.com', expGoogleAuth::SCOPE, 'https://oauth2.example/token', 1764303600 ),
                           array( $claims['iss'], $claims['scope'], $claims['aud'], $claims['exp'] ) );
        $this->assertSame( 1, openssl_verify( "$h.$c", base64_decode( strtr( $s, '-_', '+/' ) ), $public, OPENSSL_ALGO_SHA256 ) );
        $this->assertNull( ( new expGoogleAuth( $http, '' ) )->header() );
        $this->assertFalse( ( new expGoogleAuth( $http, '' ) )->hasCredentials() );
        $this->expectException( RuntimeException::class );
        new expGoogleAuth( $http, '{"type":"authorized_user"}' );
    }

    /** CN-07 */
    public function testSources()
    {
        $c = expCloudNoSQLSources::descriptor( 'dynamodb', array( 'server' => 'http://localhost:8000', 'database' => 'us-east-1', 'user' => 'local', 'secret' => 'env:X' ) );
        $this->assertSame( array( 'localhost', 8000, 'disabled' ), array( $c['server'], $c['port'], $c['options']['tls'] ) );
        $c = expCloudNoSQLSources::descriptor( 'cosmosdb', array( 'server' => 'localhost:8081', 'database' => 'shop', 'verify-tls' => 'disabled' ) );
        $this->assertSame( array( 'localhost', 8081, 'disabled' ), array( $c['server'], $c['port'], $c['options']['verify_tls'] ) );
        $this->assertSame( 'dynamodb.eu-central-1.amazonaws.com', expCloudNoSQLSources::defaultServer( 'dynamodb', 'eu-central-1' ) );
        $this->assertSame( 'firestore.googleapis.com', expCloudNoSQLSources::defaultServer( 'firestore', 'p' ) );
        $this->assertSame( '', expCloudNoSQLSources::defaultServer( 'cosmosdb', 'shop' ) );
        $this->assertSame( 'https://dynamodb.eu-central-1.amazonaws.com', expCloudNoSQLHttp::base( 'dynamodb.eu-central-1.amazonaws.com', 0, true ) );
        $this->assertSame( 'http://localhost:8080', expCloudNoSQLHttp::base( 'localhost', 8080, false ) );
        $reader = expCloudNoSQLSources::reader( array( 'engine' => 'firestore', 'database' => 'demo/second', 'server' => 'localhost', 'port' => 8080, 'options' => array( 'tls' => 'disabled' ) ),
                                                10, '', array( 'transport' => function () { return array( 200, array() ); } ) );
        $this->assertSame( 'firestore://localhost:8080/demo/second', $reader->file() );
        $reader = expCloudNoSQLSources::reader( array( 'engine' => 'dynamodb', 'database' => 'eu-west-1', 'user' => 'AKIA' ),
                                                10, 'secret-value', array( 'transport' => function () { return array( 200, array() ); } ) );
        $this->assertSame( 'dynamodb://dynamodb.eu-west-1.amazonaws.com/eu-west-1', $reader->file() );
        $types = expDataConnections::engineTypes();
        foreach ( array( 'dynamodb', 'firestore', 'datastore', 'cosmosdb' ) as $engine )
        {
            $this->assertTrue( expCloudNoSQLSources::isSource( $engine ) );
            $this->assertNotEmpty( $types[$engine]['source'] );
        }
        $this->assertFalse( expCloudNoSQLSources::isSource( 'couchdb' ) );
        try
        {
            expCloudNoSQLSources::reader( array( 'engine' => 'dynamodb', 'database' => 'eu-west-1' ), 10, '', array( 'transport' => function () { return array( 200, array() ); } ) );
            $this->fail( 'no error' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'access key id', $e->getMessage() );
        }
    }
}
