<?php
/**
 * eZPostgreSQLDB against a real server: one statement per query() and arrayQuery().
 *
 *  SSL-01 - a text of two statements is refused (SQLSTATE 42601) and the second one never runs: a stacked UPDATE
 *           after a SELECT changes nothing
 *  SSL-02 - single statements run as before: a trailing ";", ";" inside a string, a dollar-quoted function body,
 *           a transaction, SET, LOCK, "$1" inside a string
 *  SSL-03 - a single statement with a placeholder outside a string (PREPARE ... $1) still runs
 *  SSL-04 - queryScript() runs a script of several statements
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

/** A driver with a connection of its own (pg_connect() would hand back the test run's connection of the same string) */
class eZPostgreSQLDBSingleStatementLiveDriver extends eZPostgreSQLDB
{
    protected $ForceNewConnection = true;
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZPostgreSQLDBSingleStatementLiveTest extends ezpDatabaseTestCase
{
    /** @var eZPostgreSQLDBSingleStatementLiveDriver */
    private $db;

    protected function setUp(): void
    {
        if ( ezpTestRunner::dsn()->dbsyntax !== 'postgresql' )
            self::markTestSkipped( 'Not running PostgreSQL, skipping' );
        parent::setUp();
        $this->db = new eZPostgreSQLDBSingleStatementLiveDriver( ezpDatabaseHelper::connectionParameters( ezpTestRunner::dsn() ) );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        $this->db->query( 'CREATE TEMPORARY TABLE exp_single_statement_test ( id int, v int )' );
        $this->db->query( 'INSERT INTO exp_single_statement_test ( id, v ) VALUES ( 1, 1 )' );
    }

    protected function tearDown(): void
    {
        if ( $this->db === null )
            return;   // skipped before the set-up
        $this->db->close();
        $this->db = null;
        parent::tearDown();
    }

    private function value()
    {
        $rows = $this->db->arrayQuery( 'SELECT v FROM exp_single_statement_test WHERE id = 1' );
        return (int)$rows[0]['v'];
    }

    public static function stackedStatements()
    {
        return array(
            'select then update' => array( 'SELECT v FROM exp_single_statement_test ORDER BY id; UPDATE exp_single_statement_test SET v = 2 --' ),
            'order by injection' => array( 'SELECT v FROM exp_single_statement_test ORDER BY id; UPDATE exp_single_statement_test SET v = 2; SELECT 1 --' ),
            'with a placeholder' => array( 'SELECT v FROM exp_single_statement_test; UPDATE exp_single_statement_test SET v = 2 WHERE $1 IS NULL' ),
        );
    }

    /**
     * SSL-01
     * @dataProvider stackedStatements
     */
    #[PHPUnit\Framework\Attributes\DataProvider( 'stackedStatements' )]
    public function testAStackedStatementIsRefused( $sql )
    {
        foreach ( array( 'query', 'arrayQuery' ) as $method )
        {
            try
            {
                $this->db->$method( $sql );
                $this->fail( "$method ran a text of several statements" );
            }
            catch ( eZDBException $e )
            {
                $this->assertSame( '42601', (string)$this->db->ErrorNumber, $e->getMessage() );
            }
            $this->assertSame( 1, $this->value(), 'the second statement never ran' );
        }
    }

    /** SSL-02 */
    public function testSingleStatementsRunAsBefore()
    {
        $this->assertSame( array( array( 'one' => '1' ) ), $this->db->arrayQuery( 'SELECT 1 AS one;' ) );
        $this->assertSame( array( array( 'text' => 'a;b' ) ), $this->db->arrayQuery( "SELECT 'a;b' AS text" ) );
        $this->assertSame( array( array( 'text' => '$1' ) ), $this->db->arrayQuery( "SELECT '\$1' AS text" ) );
        $this->db->query( 'CREATE FUNCTION pg_temp.exp_single_statement_f() RETURNS int AS $$ BEGIN RETURN 7; END; $$ LANGUAGE plpgsql' );
        $this->assertSame( array( array( 'f' => '7' ) ), $this->db->arrayQuery( 'SELECT pg_temp.exp_single_statement_f() AS f' ) );
        $this->db->begin();
        $this->db->query( 'LOCK TABLE exp_single_statement_test' );
        $this->db->query( "SET LOCAL statement_timeout = '5s'" );
        $this->db->query( 'UPDATE exp_single_statement_test SET v = 3 WHERE id = 1' );
        $this->db->commit();
        $this->assertSame( 3, $this->value() );
        $this->assertSame( array( array( 'v' => '3' ) ), $this->db->arrayQuery( 'SELECT v FROM exp_single_statement_test', array( 'limit' => 1, 'offset' => 0 ) ) );
    }

    /** SSL-03 */
    public function testAPlaceholderOutsideAStringStillRuns()
    {
        $this->db->query( 'PREPARE exp_single_statement_p( int ) AS SELECT $1 + 1 AS n' );
        $this->assertSame( array( array( 'n' => '42' ) ), $this->db->arrayQuery( 'EXECUTE exp_single_statement_p( 41 )' ) );
        $this->db->query( 'DEALLOCATE exp_single_statement_p' );
    }

    /** SSL-04 */
    public function testQueryScriptRunsSeveralStatements()
    {
        $this->assertTrue( $this->db->queryScript( 'UPDATE exp_single_statement_test SET v = 5 WHERE id = 1; INSERT INTO exp_single_statement_test ( id, v ) VALUES ( 2, 6 );' ) );
        $this->assertSame( 5, $this->value() );
        $this->assertSame( array( array( 'n' => '2' ) ), $this->db->arrayQuery( 'SELECT count(*) AS n FROM exp_single_statement_test' ) );
    }
}
