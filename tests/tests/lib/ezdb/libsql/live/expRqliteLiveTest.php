<?php
/**
 * The rqlite driver against an rqlite cluster. Skipped without EXP_TEST_RQLITE_URL (http://127.0.0.1:4001, any node);
 * EXP_TEST_RQLITE_USER and EXP_TEST_RQLITE_PASSWORD for a cluster with users. The tests empty the cluster's database.
 *
 *  RL-01 - Connect: the server's SQLite and rqlite's version, databaseName() sqlite
 *  RL-02 - The kernel's SQLite schema through eZSQLiteSchema: share/db_schema.dba and db_data.dba inserted, read back
 *  RL-03 - Values: integers to 64 bits, floats, UTF-8 text, binary, NULL, a quote, a long text
 *  RL-04 - Transactions are state only: commit keeps the rows, a rollback cannot take them back (rqlite has none)
 *  RL-05 - Serial ids, a two-column key, errors (UNIQUE 19, no such table)
 *  RL-06 - MOD() rewritten to %, BIT_OR() and BIT_AND() rewritten, md5() of a literal in PHP
 *  RL-07 - Temporary tables as tables of their own; the portable helpers (LIMIT/OFFSET, upsert, GROUP_CONCAT)
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/expLibSQLTestKit.php';
foreach ( array( 'lib/ezdb/classes/exprqliteconnection.php', 'lib/ezdb/classes/exprqlitedb.php' ) as $file )
    require_once dirname( __DIR__, 6 ) . '/' . $file;

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('libsql')]
#[\PHPUnit\Framework\Attributes\Group('libsql-live')]
class expRqliteLiveTest extends PHPUnit\Framework\TestCase
{
    private $saved;
    private $open = array();

    protected function setUp(): void
    {
        if ( (string)getenv( 'EXP_TEST_RQLITE_URL' ) === '' )
            $this->markTestSkipped( 'No rqlite node to test against: set EXP_TEST_RQLITE_URL (e.g. http://127.0.0.1:4001)' );
        $this->saved = expLibSQLTestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        foreach ( $this->open as $db )
            $db->close();
        $this->open = array();
        if ( $this->saved !== null )
            expLibSQLTestKit::restoreDebug( $this->saved );
    }

    private function db( $empty = true )
    {
        $db = new expRqliteDB( expLibSQLTestKit::parameters( array(
            'port' => '4001', 'user' => (string)getenv( 'EXP_TEST_RQLITE_USER' ), 'password' => (string)getenv( 'EXP_TEST_RQLITE_PASSWORD' ),
            'libsql' => array( 'URL' => (string)getenv( 'EXP_TEST_RQLITE_URL' ), 'ConnectAttempts' => 2 ) ) ) );
        $this->open[] = $db;
        if ( $empty )
            $db->removeDatabase( 'exponential' );
        return $db;
    }

    private static function root()
    {
        return dirname( __DIR__, 6 );
    }

    /** RL-01 */
    public function testConnect()
    {
        $db = $this->db( false );
        $this->assertTrue( $db->isConnected() );
        $this->assertSame( 'sqlite', $db->databaseName() );
        $this->assertTrue( version_compare( $db->databaseServerVersion()['string'], '3.33', '>=' ) );
        $this->assertStringStartsWith( 'rqlite ', $db->serverProduct() );
    }

    /** RL-02 */
    public function testKernelSchema()
    {
        $db = $this->db();
        $both = array_merge( eZDbSchema::read( self::root() . '/share/db_schema.dba', true ),
                             eZDbSchema::read( self::root() . '/share/db_data.dba', true ) );
        $handler = new eZSQLiteSchema( $both + array( 'instance' => $db, 'type' => 'sqlite' ) );
        $started = microtime( true );
        $this->assertTrue( $handler->insertSchema( array( 'schema' => true, 'data' => true ) ), (string)$db->errorMessage() );
        fwrite( STDERR, sprintf( "\nRL-02: kernel schema and data in %.1f s\n", microtime( true ) - $started ) );
        $this->assertGreaterThan( 0, (int)$db->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcontentobject_tree' )[0]['c'] );
        $schema = eZDbSchema::read( self::root() . '/share/db_schema.dba' );
        $back = ( new eZSQLiteSchema( array( 'instance' => $db ) ) )->schema( array( 'format' => 'generic' ) );
        foreach ( $schema as $table => $definition )
        {
            if ( $table !== '_info' )
                $this->assertArrayHasKey( $table, $back, "table $table" );
        }
    }

    /** RL-03 */
    public function testValues()
    {
        $db = $this->db();
        $db->query( 'CREATE TABLE ezv ( id INTEGER PRIMARY KEY, i INTEGER, f REAL, t TEXT, b BLOB )' );
        $long = str_repeat( 'äöü ', 50000 );
        $db->query( "INSERT INTO ezv ( i, f, t, b ) VALUES ( 9223372036854775807, 1.25, '" . $db->escapeString( "it's ✓ 漢字" ) . "', x'00ff10' )" );
        $db->query( "INSERT INTO ezv ( i, f, t, b ) VALUES ( -9223372036854775808, NULL, '" . $db->escapeString( $long ) . "', NULL )" );
        $rows = $db->arrayQuery( 'SELECT i, f, t, b FROM ezv ORDER BY id' );
        $this->assertSame( PHP_INT_MAX, $rows[0]['i'] );
        $this->assertSame( 1.25, $rows[0]['f'] );
        $this->assertSame( "it's ✓ 漢字", $rows[0]['t'] );
        $this->assertSame( "\x00\xff\x10", $rows[0]['b'] );
        $this->assertSame( PHP_INT_MIN, $rows[1]['i'] );
        $this->assertNull( $rows[1]['f'] );
        $this->assertSame( $long, $rows[1]['t'] );
        $this->assertNull( $rows[1]['b'] );
    }

    /** RL-04 */
    public function testTransactionsAreStateOnly()
    {
        $db = $this->db();
        $db->query( 'CREATE TABLE ezt ( id INTEGER PRIMARY KEY, name TEXT UNIQUE )' );
        $db->begin();
        $db->query( "INSERT INTO ezt ( name ) VALUES ( 'a' )" );
        $db->begin();
        $db->query( "INSERT INTO ezt ( name ) VALUES ( 'b' )" );
        $db->commit();
        $db->commit();
        $db->begin();
        $db->query( "INSERT INTO ezt ( name ) VALUES ( 'c' )" );
        $db->rollback();
        $this->assertSame( array( 'a', 'b', 'c' ), $db->arrayQuery( 'SELECT name FROM ezt ORDER BY id', array( 'column' => 'name' ) ),
                           'rqlite has no interactive transactions: the rolled back row stays' );
        $this->assertSame( 0, $db->transactionCounter() );
        $started = microtime( true );
        $db->begin();
        for ( $i = 0; $i < 100; $i++ )
            $db->query( "INSERT INTO ezt ( name ) VALUES ( 'n$i' )" );
        $db->commit();
        fwrite( STDERR, sprintf( "\nRL-04: 100 inserts: %.2f ms each\n", ( microtime( true ) - $started ) * 10 ) );
        $this->assertSame( array( 103 ), $db->arrayQuery( 'SELECT COUNT(*) AS c FROM ezt', array( 'column' => 'c' ) ) );
    }

    /** RL-05 */
    public function testSerialIdsAndErrors()
    {
        $db = $this->db();
        $db->query( 'CREATE TABLE ezt ( id INTEGER PRIMARY KEY, name TEXT )' );
        $db->query( "INSERT INTO ezt ( name ) VALUES ( 'a' )" );
        $db->query( "INSERT INTO ezt ( name ) VALUES ( 'b' )" );
        $this->assertSame( 2, (int)$db->lastSerialID( 'ezt', 'id' ) );
        $db->query( 'CREATE TABLE ezv ( id INTEGER, version INTEGER NOT NULL, PRIMARY KEY ( id, version ) )' );
        $db->query( 'INSERT INTO ezv ( id, version ) VALUES ( 40, 1 )' );
        $db->query( 'INSERT INTO ezv ( version ) VALUES ( 1 )' );
        $this->assertSame( 41, (int)$db->lastSerialID( 'ezv', 'id' ) );
        $this->assertFalse( $db->query( "INSERT INTO ezt ( id, name ) VALUES ( 1, 'x' )" ) );
        $this->assertSame( 19, $db->errorNumber() );
        $this->assertStringContainsString( 'UNIQUE constraint failed', $db->errorMessage() );
        $this->assertFalse( $db->arrayQuery( 'SELECT * FROM ez_missing' ) );
        $this->assertStringContainsString( 'no such table: ez_missing', $db->errorMessage() );
    }

    /** RL-06 */
    public function testFunctions()
    {
        $db = $this->db();
        $db->query( 'CREATE TABLE ezm ( g INT, mask INT, name TEXT )' );
        foreach ( array( array( 1, 5, 'a' ), array( 1, 6, 'b' ), array( 2, 7, 'c' ), array( 2, 3, "it's" ) ) as $row )
            $db->query( "INSERT INTO ezm VALUES ( {$row[0]}, {$row[1]}, '" . $db->escapeString( $row[2] ) . "' )" );
        $this->assertSame( array( array( 'g' => 1, 'o' => 7, 'a' => 4 ), array( 'g' => 2, 'o' => 7, 'a' => 3 ) ),
                           $db->arrayQuery( 'SELECT g, BIT_OR( mask ) AS o, BIT_AND( mask ) AS a FROM ezm GROUP BY g ORDER BY g' ) );
        $this->assertEquals( 1, $db->arrayQuery( 'SELECT MOD( 7, 3 ) AS m' )[0]['m'] );
        $this->assertSame( array( 'b' ), $db->arrayQuery( 'SELECT name FROM ezm WHERE MOD( mask, 2 ) = 0', array( 'column' => 'name' ) ) );
        $this->assertSame( md5( "it's" ), trim( trim( $db->md5( "'it''s'" ) ), "'" ) );
    }

    /** RL-07 */
    public function testTempTablesAndHelpers()
    {
        $db = $this->db();
        $name = $db->generateUniqueTempTableName( 'ezrqtmp_%' );
        $db->createTempTable( "CREATE TEMPORARY TABLE $name ( id INT )" );
        $db->query( "INSERT INTO $name VALUES ( 1 )" );
        $this->assertSame( array( 1 ), $db->arrayQuery( "SELECT id FROM $name", array( 'column' => 'id' ) ) );
        $db->dropTempTable( "DROP TABLE $name" );
        $db->query( 'CREATE TABLE ezh ( id INTEGER PRIMARY KEY, name TEXT )' );
        foreach ( array( 'a', 'b', 'c' ) as $n )
            $db->query( "INSERT INTO ezh ( name ) VALUES ( '$n' )" );
        $this->assertSame( array( 'b' ), array_values( $db->arrayQuery( 'SELECT name FROM ezh ORDER BY id', array( 'column' => 'name', 'limit' => 1, 'offset' => 1 ) ) ) );
        $this->assertSame( 'a,b,c', $db->arrayQuery( 'SELECT ' . $db->sqlGroupConcat( 'name', ',' ) . ' AS g FROM ( SELECT name FROM ezh ORDER BY id )' )[0]['g'] );
    }
}
