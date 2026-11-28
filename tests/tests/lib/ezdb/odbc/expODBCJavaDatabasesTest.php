<?php
/**
 * The Java databases among the ODBC platforms (H2, HyperSQL, Apache Derby), without a database:
 *
 *  OJ-01 - names and aliases; the bridges: psqlODBC for H2 and HyperSQL, IBM's Db2 ODBC driver for Derby
 *  OJ-02 - connectionString(): psqlODBC's keywords with UseServerSidePrepare=0, Db2 CLI's Hostname/Port/Protocol
 *  OJ-03 - names folded upper case, quotes doubled, paging as OFFSET/FETCH
 *  OJ-04 - helpers: MERGE on H2, none on HyperSQL and Derby; group concat (LISTAGG, GROUP_CONCAT, none); unix time
 *  OJ-05 - CREATE TABLE: identity columns, keys, the text type of each
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expODBCTestKit.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('odbc')]
class expODBCJavaDatabasesTest extends PHPUnit\Framework\TestCase
{
    private $saved;

    protected function setUp(): void
    {
        $this->saved = expODBCTestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        expODBCTestKit::restoreDebug( $this->saved );
    }

    public function testNamesAndDrivers()
    {
        foreach ( array( 'h2', 'hsqldb', 'derby' ) as $platform )
        {
            $this->assertContains( $platform, expODBCDB::ODBC_DIALECTS );
            $this->assertSame( $platform, expODBCTestKit::unconnected( $platform )->platform() );
        }
        $this->assertSame( 'hsqldb', expODBCPlatforms::normalize( 'HyperSQL' ) );
        $this->assertSame( 'derby', expODBCPlatforms::normalize( 'javadb' ) );
        $this->assertSame( 'h2', expODBCPlatforms::normalize( 'h2database' ) );
        $this->assertSame( 'PostgreSQL Unicode', expODBCDB::defaultDriver( 'h2', false ) );
        $this->assertSame( 'PostgreSQL Unicode', expODBCDB::defaultDriver( 'hsqldb', false ) );
        $this->assertSame( 'IBM DB2 ODBC DRIVER', expODBCDB::defaultDriver( 'derby', false ) );
    }

    public function testConnectionStrings()
    {
        $this->assertSame( 'Driver={PostgreSQL Unicode};Server=h2.example;Port=5435;Database=crm;UseServerSidePrepare=0;BoolsAsChar=0',
                           expODBCDB::connectionString( 'h2', array(), 'h2.example', 5435, 'crm' ) );
        $this->assertSame( 'Driver={IBM DB2 ODBC DRIVER};Hostname=derby.example;Port=1527;Database=crm;Protocol=TCPIP',
                           expODBCDB::connectionString( 'derby', array(), 'derby.example', 1527, 'crm' ) );
        $this->assertStringContainsString( 'Port=9001', expODBCDB::connectionString( 'hsqldb', array(), 'hsql.example', 9001, 'crm' ) );
    }

    public function testQuotingAndPaging()
    {
        foreach ( array( 'h2', 'hsqldb', 'derby' ) as $platform )
        {
            $this->assertSame( '"ORDERS"', expODBCPlatforms::quoteName( $platform, 'orders' ) );
            $this->assertSame( "it''s", expODBCPlatforms::escape( $platform, "it's" ) );
            $this->assertSame( "SELECT 1\nOFFSET 20 ROWS FETCH NEXT 10 ROWS ONLY", expODBCPlatforms::limit( $platform, 'SELECT 1', 10, 20 ) );
        }
    }

    public function testHelpers()
    {
        $literal = function ( $v ) { return is_int( $v ) ? (string)$v : "'" . str_replace( "'", "''", (string)$v ) . "'"; };
        $this->assertStringStartsWith( 'MERGE INTO "T" AS t USING (SELECT 1 AS "ID"', expODBCPlatforms::upsert( 'h2', $literal, 't', array( 'id' => 1, 'name' => 'a' ), array( 'id' ) ) );
        $this->assertSame( "LISTAGG(name, ',')", expODBCPlatforms::groupConcat( 'h2', $literal, 'name' ) );
        $this->assertSame( "GROUP_CONCAT(name SEPARATOR ',')", expODBCPlatforms::groupConcat( 'hsqldb', $literal, 'name' ) );
        $this->assertSame( 'UNIX_TIMESTAMP(LOCALTIMESTAMP)', expODBCPlatforms::unixTimestamp( 'hsqldb' ) );
        $this->assertSame( "DATEADD(SECOND, 5, TIMESTAMP '1970-01-01 00:00:00')", expODBCPlatforms::fromUnixTimestamp( 'h2', '5' ) );
        foreach ( array( 'hsqldb', 'derby' ) as $platform )
        {
            try
            {
                expODBCPlatforms::upsert( $platform, $literal, 't', array( 'id' => 1 ), array( 'id' ) );
                $this->fail( "$platform: no exception" );
            }
            catch ( expDBUnsupportedException $e )
            {
                $this->assertStringContainsString( 'upsert', $e->getMessage() );
            }
        }
        $this->expectException( expDBUnsupportedException::class );
        expODBCPlatforms::groupConcat( 'derby', $literal, 'name' );
    }

    public function testCreateTable()
    {
        $definition = array( 'fields' => array( 'id' => array( 'type' => 'auto_increment' ), 'body' => array( 'type' => 'longtext' ) ),
                             'indexes' => array( 'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'id' ) ) ) );
        $derby = implode( "\n", expODBCPlatforms::createTable( 'derby', 'notes', $definition ) );
        $this->assertStringContainsString( 'BIGINT GENERATED BY DEFAULT AS IDENTITY', $derby );
        $this->assertStringContainsString( 'VARCHAR(32672)', $derby );
        $this->assertStringContainsString( 'PRIMARY KEY', $derby );
        $this->assertStringContainsString( 'CHARACTER LARGE OBJECT', implode( "\n", expODBCPlatforms::createTable( 'h2', 'notes', $definition ) ) );
        $this->assertStringContainsString( 'VARCHAR(16777216)', implode( "\n", expODBCPlatforms::createTable( 'hsqldb', 'notes', $definition ) ) );
    }
}
