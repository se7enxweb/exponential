<?php
/**
 * Which table a function needs, and whether it is there (expKernelTableSchema::has()).
 *
 *  FT-1 to FT-6 on SQLite in the process (expFunctionTablesChecks)
 *  FT-7 - Every engine is asked in its own catalog, for the one table, with one query
 *  FT-8 - An engine without a known catalog: a SELECT without rows; refused, or inside a transaction: it cannot be told
 *  FT-9 - "Yes" is kept for the process; "no" for the request: a worker sees a table that an upgrade creates later
 *  FT-10 - Another connection is asked for itself; a name that is no table name is never sent
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expFunctionTablesChecks.php';

class expFunctionTablesTestConnection
{
    public $engine;
    public $answer;
    public $queries = array();
    public $transactions = 0;

    /** @param array[]|false $answer the rows of every query, false: it is refused */
    public function __construct( $engine, $answer )
    {
        $this->engine = $engine;
        $this->answer = $answer;
    }

    public function databaseName()
    {
        return $this->engine;
    }

    public function setErrorHandling( $mode )
    {
    }

    public function transactionCounter()
    {
        return $this->transactions;
    }

    public function relationList( $type = 0 )
    {
        return array();
    }

    public function arrayQuery( $sql, $params = array() )
    {
        $this->queries[] = $sql;
        return $this->answer;
    }
}

class expFunctionTablesTest extends PHPUnit\Framework\TestCase
{
    use expFunctionTablesChecks;

    private $time;

    public static function setUpBeforeClass(): void
    {
        // The kernel registers its handlers on first use: outside a test, so that the first one does not leave them behind
        eZExecution::registerShutdownHandler();
    }

    protected function setUp(): void
    {
        $this->time = $_SERVER['REQUEST_TIME_FLOAT'] ?? null;
        expKernelTableSchema::reset();
    }

    protected function tearDown(): void
    {
        $_SERVER['REQUEST_TIME_FLOAT'] = $this->time;
        expKernelTableSchema::reset();
    }

    public function testFunctionTablesOnSqlite()
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => ':memory:',
                                      'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                      'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                      'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                      'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->checkFunctionTables( $db );
        $db->close();
    }

    public static function engines()
    {
        return array(
            'SQLite' => array( 'sqlite', "FROM sqlite_master WHERE type = 'table' AND name = 'expapikey'" ),
            'MySQL' => array( 'mysqli', "table_schema = DATABASE() AND table_name = 'expapikey'" ),
            'PostgreSQL' => array( 'postgresql', "FROM pg_class WHERE relkind = 'r' AND relname = 'expapikey'" ),
            'Oracle' => array( 'oracle', "FROM user_tables WHERE table_name = 'EXPAPIKEY'" ),
            'SQL Server' => array( 'sqlserver', "FROM sys.tables WHERE object_id = OBJECT_ID( 'expapikey' )" ),
            'DuckDB' => array( 'duckdb', "database_name = current_database() AND table_name = 'expapikey'" ),
        );
    }

    /** FT-7 */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testEveryEngineIsAskedInItsOwnCatalog( $engine, $condition )
    {
        $db = new expFunctionTablesTestConnection( $engine, array( array( 'name' => 'expapikey' ) ) );
        $this->assertTrue( expKernelTableSchema::has( 'expapikey', $db ) );
        $this->assertCount( 1, $db->queries );
        $this->assertStringContainsString( $condition, $db->queries[0] );
        $db = new expFunctionTablesTestConnection( $engine, array() );
        $this->assertFalse( expKernelTableSchema::has( 'expapikey', $db ) );
        $this->assertCount( 1, $db->queries, 'a clear no needs no second question' );
    }

    /** FT-8 */
    public function testAnUnknownEngineGetsASelectWithoutRows()
    {
        $db = new expFunctionTablesTestConnection( 'somethingnew', array() );
        $this->assertTrue( expKernelTableSchema::has( 'expapikey', $db ) );
        $this->assertSame( 'SELECT * FROM expapikey WHERE 1 = 0', end( $db->queries ) );

        $refused = new expFunctionTablesTestConnection( 'somethingnew', false );
        $this->assertNull( expKernelTableSchema::has( 'expapikey', $refused ), 'refused: it cannot be told, which is not "no"' );

        $busy = new expFunctionTablesTestConnection( 'somethingnew', array() );
        $busy->transactions = 1;
        $this->assertNull( expKernelTableSchema::has( 'expapikey', $busy ) );
        $this->assertNotContains( 'SELECT * FROM expapikey WHERE 1 = 0', $busy->queries, 'a refused statement can end a transaction' );
    }

    /** FT-9 */
    public function testAWorkerSeesATableThatIsMadeLater()
    {
        $_SERVER['REQUEST_TIME_FLOAT'] = 1000.25;
        $db = new expFunctionTablesTestConnection( 'sqlserver', array() );
        $this->assertFalse( expKernelTableSchema::has( 'expapikey', $db ) );
        $this->assertFalse( expKernelTableSchema::has( 'expapikey', $db ) );
        $this->assertCount( 1, $db->queries, 'asked once in a request' );
        $db->answer = array( array( 'name' => 'expapikey' ) );
        $this->assertTrue( expKernelTableSchema::has( 'expapikey', $db, true ), 'asked again on demand' );

        expKernelTableSchema::reset();
        $db->answer = array();
        $this->assertFalse( expKernelTableSchema::has( 'expapikey', $db ) );
        $db->answer = array( array( 'name' => 'expapikey' ) );
        $_SERVER['REQUEST_TIME_FLOAT'] = 1001.5;
        $this->assertTrue( expKernelTableSchema::has( 'expapikey', $db ), 'the next request of the same worker' );
        $asked = count( $db->queries );
        foreach ( array( 1002.5, 1003.5 ) as $request )
        {
            $_SERVER['REQUEST_TIME_FLOAT'] = $request;
            $this->assertTrue( expKernelTableSchema::has( 'expapikey', $db ) );
        }
        $this->assertCount( $asked, $db->queries, 'a yes costs no query in later requests' );
    }

    /** FT-10 */
    public function testEveryConnectionForItself()
    {
        $with = new expFunctionTablesTestConnection( 'duckdb', array( array( 'name' => 'expapikey' ) ) );
        $without = new expFunctionTablesTestConnection( 'duckdb', array() );
        $this->assertTrue( expKernelTableSchema::has( 'expapikey', $with ) );
        $this->assertFalse( expKernelTableSchema::has( 'expapikey', $without ) );
        $this->assertFalse( expKernelTableSchema::has( "expapikey' OR 1 = 1", $with ) );
        $this->assertCount( 1, $with->queries );
    }
}
