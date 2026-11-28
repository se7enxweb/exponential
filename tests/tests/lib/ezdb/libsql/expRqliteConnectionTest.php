<?php
/**
 * The rqlite and Cloudflare D1 transports (lib/ezdb/classes/exprqliteconnection.php, expd1connection.php) and drivers
 * (exprqlitedb.php, expd1db.php), without a server: the pure functions, and the requests on stand-ins that answer as
 * rqlite's /db/request and D1's /raw do, worked out on an in-memory SQLite database.
 *
 *  RQ-01 - transactionControl(): BEGIN, COMMIT/END, ROLLBACK, ROLLBACK TO, SAVEPOINT, RELEASE, other statements
 *  RQ-02 - decodeJsonValue(): integers, big integers as strings, floats, text, BLOBs (base64 and byte arrays), null
 *  RQ-03 - errorCode(): constraint 19, locked 5, readonly 8, other 1
 *  RQ-04 - exec(), query(), querySingle(), changes(), lastInsertRowID() over the stand-in rqlite
 *  RQ-05 - Transaction statements are state only: nothing is sent, inTransaction() follows, a ROLLBACK is counted
 *  RQ-06 - A statement error and a refused login (basic auth, code 23)
 *  RQ-07 - expRqliteDB on the stand-in: a table, a row, arrayQuery(), a transaction; databaseName() is sqlite
 *  RQ-08 - expD1Connection: the database URL, rows and meta of /raw, an API error
 *  RQ-09 - the profiles rqlite and d1: ports, TLS, token rules, no embedded mode
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expLibSQLTestKit.php';
foreach ( array( 'lib/ezdb/classes/exprqliteconnection.php', 'lib/ezdb/classes/expd1connection.php',
                 'lib/ezdb/classes/exprqlitedb.php', 'lib/ezdb/classes/expd1db.php' ) as $file )
    require_once dirname( __DIR__, 5 ) . '/' . $file;

/** A stand-in rqlite node: /db/request and /db/execute answered from an in-memory SQLite database */
class expRqliteFakeConnection extends expRqliteConnection
{
    /** @var SQLite3 */
    public $Memory;
    /** @var array the requests: array( method, url, body ) */
    public $Sent = array();
    /** @var int|null an HTTP status to answer instead */
    public $Status = null;

    public function __construct( $user = '', $password = '' )
    {
        parent::__construct( 'http://127.0.0.1:4001', $password, 5.0, $user );
        $this->Memory = new SQLite3( ':memory:' );
    }

    protected function send( $method, $url, $body )
    {
        $this->Requests++;
        $this->Sent[] = array( $method, $url, $body );
        if ( $this->Status !== null )
            return array( 'status' => $this->Status, 'body' => 'unauthorized', 'error' => '' );
        $results = array();
        foreach ( (array)json_decode( (string)$body, true ) as $sql )
            $results[] = self::answer( $this->Memory, $sql );
        return array( 'status' => 200, 'body' => json_encode( array( 'results' => $results ) ), 'error' => '' );
    }

    /** One statement as rqlite answers it */
    public static function answer( SQLite3 $memory, $sql )
    {
        $statement = @$memory->prepare( $sql );
        if ( !$statement )
            return array( 'error' => $memory->lastErrorMsg() );
        $result = @$statement->execute();
        if ( !$result )
            return array( 'error' => $memory->lastErrorMsg() );
        if ( $result->numColumns() === 0 )
            return array( 'last_insert_id' => $memory->lastInsertRowID(), 'rows_affected' => $memory->changes() );
        $columns = array();
        $types = array();
        for ( $i = 0; $i < $result->numColumns(); $i++ )
        {
            $columns[] = $result->columnName( $i );
            $types[] = '';
        }
        $values = array();
        while ( ( $row = $result->fetchArray( SQLITE3_NUM ) ) !== false )
        {
            foreach ( $row as $i => $value )
            {
                if ( is_string( $value ) && !mb_check_encoding( $value, 'UTF-8' ) )
                {
                    $row[$i] = base64_encode( $value );
                    $types[$i] = 'blob';
                }
            }
            $values[] = $row;
        }
        return array( 'columns' => $columns, 'types' => $types, 'values' => $values );
    }
}

/** A stand-in D1 database: /raw answered from an in-memory SQLite database */
class expD1FakeConnection extends expD1Connection
{
    public $Memory;
    public $Sent = array();

    public function __construct()
    {
        parent::__construct( expD1Connection::databaseUrl( 'acc', 'db-1' ), 'token', 5.0 );
        $this->Memory = new SQLite3( ':memory:' );
    }

    protected function send( $method, $url, $body )
    {
        $this->Requests++;
        $this->Sent[] = array( $method, $url, $body );
        $request = json_decode( (string)$body, true );
        $answer = expRqliteFakeConnection::answer( $this->Memory, $request['sql'] );
        if ( isset( $answer['error'] ) )
            return array( 'status' => 400, 'body' => json_encode( array( 'success' => false, 'errors' => array( array( 'code' => 7500, 'message' => $answer['error'] ) ), 'result' => array() ) ), 'error' => '' );
        $results = isset( $answer['columns'] ) ? array( 'columns' => $answer['columns'], 'rows' => $answer['values'] ) : array( 'columns' => array(), 'rows' => array() );
        $meta = array( 'changes' => isset( $answer['rows_affected'] ) ? $answer['rows_affected'] : 0,
                       'last_row_id' => isset( $answer['last_insert_id'] ) ? $answer['last_insert_id'] : 0 );
        return array( 'status' => 200, 'body' => json_encode( array( 'success' => true, 'errors' => array(),
                                                                     'result' => array( array( 'results' => $results, 'meta' => $meta, 'success' => true ) ) ) ), 'error' => '' );
    }
}

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('libsql')]
class expRqliteConnectionTest extends PHPUnit\Framework\TestCase
{
    protected $Debug = array();

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The stand-in servers need PHP\'s sqlite3 extension' );
        $this->Debug = expLibSQLTestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        expLibSQLTestKit::restoreDebug( $this->Debug );
    }

    /** RQ-01 */
    public function testTransactionControl()
    {
        $this->assertSame( 'begin', expRqliteConnection::transactionControl( 'BEGIN IMMEDIATE' ) );
        $this->assertSame( 'begin', expRqliteConnection::transactionControl( "  -- c\n begin" ) );
        $this->assertSame( 'commit', expRqliteConnection::transactionControl( 'COMMIT' ) );
        $this->assertSame( 'commit', expRqliteConnection::transactionControl( 'end transaction' ) );
        $this->assertSame( 'rollback', expRqliteConnection::transactionControl( 'ROLLBACK' ) );
        $this->assertSame( 'rollback_to', expRqliteConnection::transactionControl( 'ROLLBACK TO sp1' ) );
        $this->assertSame( 'savepoint', expRqliteConnection::transactionControl( 'SAVEPOINT sp1' ) );
        $this->assertSame( 'release', expRqliteConnection::transactionControl( 'RELEASE sp1' ) );
        $this->assertNull( expRqliteConnection::transactionControl( 'SELECT 1' ) );
        $this->assertNull( expRqliteConnection::transactionControl( "INSERT INTO t VALUES ('BEGIN')" ) );
    }

    /** RQ-02 */
    public function testDecodeJsonValue()
    {
        $this->assertSame( 42, expRqliteConnection::decodeJsonValue( 42, 'integer' ) );
        $this->assertSame( 42, expRqliteConnection::decodeJsonValue( 42.0, 'INTEGER' ) );
        $this->assertSame( '99999999999999999999', expRqliteConnection::decodeJsonValue( '99999999999999999999', 'integer' ) );
        $this->assertSame( 1.5, expRqliteConnection::decodeJsonValue( 1.5, 'real' ) );
        $this->assertSame( 'text', expRqliteConnection::decodeJsonValue( 'text', 'text' ) );
        $this->assertSame( "\x00\xff", expRqliteConnection::decodeJsonValue( base64_encode( "\x00\xff" ), 'blob' ) );
        $this->assertSame( "\x00\xff", expRqliteConnection::decodeJsonValue( array( 0, 255 ), 'blob' ) );
        $this->assertNull( expRqliteConnection::decodeJsonValue( null, 'text' ) );
    }

    /** RQ-03 */
    public function testErrorCode()
    {
        $this->assertSame( 19, expRqliteConnection::errorCode( 'UNIQUE constraint failed: t.id' ) );
        $this->assertSame( 5, expRqliteConnection::errorCode( 'database is locked' ) );
        $this->assertSame( 8, expRqliteConnection::errorCode( 'attempt to write a readonly database' ) );
        $this->assertSame( 1, expRqliteConnection::errorCode( 'no such table: x' ) );
    }

    /** RQ-04 */
    public function testStatements()
    {
        $c = new expRqliteFakeConnection();
        $this->assertTrue( $c->exec( 'CREATE TABLE t ( id INTEGER PRIMARY KEY, name TEXT, v REAL )' ) );
        $this->assertTrue( $c->exec( "INSERT INTO t ( name, v ) VALUES ( 'a', 1.5 )" ) );
        $this->assertSame( 1, $c->lastInsertRowID() );
        $this->assertTrue( $c->exec( "INSERT INTO t ( name, v ) VALUES ( 'b', 2 )" ) );
        $this->assertSame( 2, $c->lastInsertRowID() );
        $this->assertTrue( $c->exec( "UPDATE t SET v = v + 1" ) );
        $this->assertSame( 2, $c->changes() );
        $this->assertSame( 2, $c->querySingle( 'SELECT count(*) FROM t' ) );
        $this->assertSame( array( 'id' => 1, 'name' => 'a', 'v' => 2.5 ), $c->querySingle( 'SELECT * FROM t ORDER BY id', true ) );
        $result = $c->query( 'SELECT name FROM t ORDER BY id' );
        $this->assertSame( array( 'name' => 'a' ), $result->fetchArray( SQLITE3_ASSOC ) );
        $this->assertStringContainsString( '/db/request?level=weak', $c->Sent[0][1] );
        $this->assertSame( array( 'CREATE TABLE t ( id INTEGER PRIMARY KEY, name TEXT, v REAL )' ), json_decode( $c->Sent[0][2], true ) );
    }

    /** RQ-05 */
    public function testTransactionsAreStateOnly()
    {
        $c = new expRqliteFakeConnection();
        $c->exec( 'CREATE TABLE t ( id INTEGER PRIMARY KEY )' );
        $sent = count( $c->Sent );
        $this->assertTrue( $c->exec( 'BEGIN IMMEDIATE' ) );
        $this->assertTrue( $c->inTransaction() );
        $this->assertCount( $sent, $c->Sent );
        $c->exec( 'INSERT INTO t DEFAULT VALUES' );
        $this->assertTrue( $c->exec( 'ROLLBACK' ) );
        $this->assertFalse( $c->inTransaction() );
        $this->assertSame( 1, $c->LostRollbacks );
        $this->assertSame( 1, $c->querySingle( 'SELECT count(*) FROM t' ), 'rqlite cannot undo: the row stays' );
        $c->exec( 'BEGIN' );
        $this->assertTrue( $c->exec( 'COMMIT' ) );
        $this->assertFalse( $c->inTransaction() );
    }

    /** RQ-06 */
    public function testErrors()
    {
        $c = new expRqliteFakeConnection();
        $this->assertFalse( $c->exec( 'SELECT * FROM missing' ) );
        $this->assertSame( 1, $c->lastErrorCode() );
        $this->assertStringContainsString( 'no such table', $c->lastErrorMsg() );
        $c->exec( 'CREATE TABLE u ( id INTEGER PRIMARY KEY )' );
        $c->exec( 'INSERT INTO u VALUES ( 1 )' );
        $this->assertFalse( $c->exec( 'INSERT INTO u VALUES ( 1 )' ) );
        $this->assertSame( 19, $c->lastErrorCode() );

        $auth = new expRqliteFakeConnection( 'bob', 'secret' );
        $auth->Status = 401;
        $this->assertFalse( $auth->exec( 'SELECT 1' ) );
        $this->assertSame( 23, $auth->lastErrorCode() );
    }

    /** RQ-07 */
    public function testDriver()
    {
        $c = new expRqliteFakeConnection();
        $db = new expRqliteDB( expLibSQLTestKit::parameters( array( 'port' => '4001', 'libsql_connection' => $c ) ) );
        $this->assertTrue( $db->isConnected() );
        $this->assertSame( 'sqlite', $db->databaseName() );
        $db->query( 'CREATE TABLE ezx ( id INTEGER PRIMARY KEY, name TEXT )' );
        $db->begin();
        $db->query( "INSERT INTO ezx ( name ) VALUES ( 'one' )" );
        $this->assertSame( 1, (int)$db->lastSerialID( 'ezx', 'id' ) );
        $db->commit();
        $rows = $db->arrayQuery( 'SELECT id, name FROM ezx' );
        $this->assertSame( 'one', $rows[0]['name'] );
        $this->assertSame( array( 'exponential' ), $db->availableDatabases() );
    }

    /** RQ-08 */
    public function testD1()
    {
        $this->assertSame( 'https://api.cloudflare.com/client/v4/accounts/abc/d1/database/0000-1111',
                           expD1Connection::databaseUrl( 'abc', '0000-1111' ) );
        $c = new expD1FakeConnection();
        $this->assertTrue( $c->exec( 'CREATE TABLE t ( id INTEGER PRIMARY KEY, name TEXT )' ) );
        $this->assertTrue( $c->exec( "INSERT INTO t ( name ) VALUES ( 'x' )" ) );
        $this->assertSame( 1, $c->lastInsertRowID() );
        $this->assertSame( 'x', $c->querySingle( 'SELECT name FROM t' ) );
        $this->assertSame( 'https://api.cloudflare.com/client/v4/accounts/acc/d1/database/db-1/raw', $c->Sent[0][1] );
        $this->assertFalse( $c->exec( 'SELECT * FROM missing' ) );
        $this->assertStringContainsString( 'no such table', $c->lastErrorMsg() );
        $this->assertTrue( $c->exec( 'BEGIN' ) );
        $this->assertTrue( $c->inTransaction() );

        $db = new expD1DB( expLibSQLTestKit::parameters( array( 'server' => 'acc', 'database' => 'db-1', 'password' => 'token',
                                                                'libsql_connection' => new expD1FakeConnection() ) ) );
        $this->assertTrue( $db->isConnected() );
        $this->assertSame( 'sqlite', $db->databaseName() );
    }

    /** RQ-09 */
    public function testProfiles()
    {
        $rqlite = expLibSQLProfile::apply( expLibSQLProfile::get( 'rqlite' ), array() );
        $this->assertSame( 'http://10.0.0.5:4001', expLibSQLProfile::url( $rqlite, '10.0.0.5', '' ) );
        $this->assertFalse( $rqlite['token_required'] );
        $this->assertFalse( expLibSQLProfile::embedded( expLibSQLProfile::apply( expLibSQLProfile::get( 'rqlite' ), array( 'Mode' => 'file' ) ) ) );
        $d1 = expLibSQLProfile::get( 'd1' );
        $this->assertTrue( $d1['token_required'] );
        $this->assertTrue( $d1['tls'] );
        putenv( 'CLOUDFLARE_API_TOKEN=cf-token' );
        $this->assertSame( 'cf-token', expLibSQLProfile::token( expLibSQLProfile::apply( $d1, array() ), '' ) );
        putenv( 'CLOUDFLARE_API_TOKEN' );
    }
}
