<?php
/**
 * eZPostgreSQLDB against a real server that ends the session ([DatabaseSettings] ReconnectOnLoss): the server's
 * idle_session_timeout (PostgreSQL 14+), set for the test's own session only, ends the connection.
 *
 *  RLL-01 - the next statement outside a transaction runs on a new session; the one after on the same
 *  RLL-02 - the request start check opens it again before any statement; on a healthy connection it asks nothing
 *  RLL-03 - inside a transaction the statement fails (nothing repeated); after the rollback the check heals it
 *  RLL-04 - ReconnectOnLoss=disabled: the statement fails as before
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

/** A driver with a connection of its own (pg_connect() would hand back the test run's connection of the same string) */
class eZPostgreSQLDBReconnectLiveDriver extends eZPostgreSQLDB
{
    protected $ForceNewConnection = true;
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZPostgreSQLDBReconnectOnLossLiveTest extends ezpDatabaseTestCase
{
    /** @var eZPostgreSQLDBReconnectLiveDriver */
    private $db;

    protected function setUp(): void
    {
        if ( ezpTestRunner::dsn()->dbsyntax !== 'postgresql' )
            self::markTestSkipped( 'Not running PostgreSQL, skipping' );
        parent::setUp();
        $this->db = new eZPostgreSQLDBReconnectLiveDriver( ezpDatabaseHelper::connectionParameters( ezpTestRunner::dsn() ) );
        $version = $this->db->databaseServerVersion();
        if ( (int)$version['values'][0] < 14 )
            self::markTestSkipped( 'idle_session_timeout needs PostgreSQL 14 or later' );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
    }

    protected function tearDown(): void
    {
        if ( $this->db === null )
            return;   // skipped before the set-up
        if ( $this->db )
            $this->db->close();
        $this->db = null;
        parent::tearDown();
    }

    private function pid()
    {
        $rows = $this->db->arrayQuery( 'SELECT pg_backend_pid() AS pid' );
        return (int)$rows[0]['pid'];
    }

    /** the server ends this session after a second of idleness */
    private function idleOut()
    {
        $this->db->query( "SET idle_session_timeout = '1s'" );
        $pid = $this->pid();
        sleep( 2 );
        return $pid;
    }

    public function testStatementAfterTheServerEndedTheSessionRunsOnANewOne()
    {
        $old = $this->idleOut();
        $new = $this->pid();
        $this->assertNotSame( $old, $new );
        $this->assertSame( 1, $this->db->Reconnects );
        $this->assertSame( $new, $this->pid(), 'the next statement on the same session' );
    }

    public function testRequestStartCheckOpensItAgainBeforeAnyStatement()
    {
        $this->assertTrue( $this->db->ensureConnectionAlive() );
        $this->assertSame( 0, $this->db->Reconnects, 'a healthy connection asks nothing' );

        $old = $this->idleOut();
        $this->assertTrue( $this->db->ensureConnectionAlive() );
        $this->assertSame( 1, $this->db->Reconnects );
        $this->assertNotSame( $old, $this->pid() );
        $this->assertSame( 1, $this->db->Reconnects, 'the statement after the check needed nothing more' );
    }

    public function testInsideATransactionNothingIsRepeated()
    {
        $pid = $this->pid();
        $this->db->begin();
        $other = pg_connect( eZPostgreSQLDB::connectString( $this->db->Server, $this->db->Port, $this->db->DB, $this->db->User, $this->db->Password ), PGSQL_CONNECT_FORCE_NEW );
        pg_query( $other, 'SELECT pg_terminate_backend( ' . $pid . ' )' );
        pg_close( $other );
        usleep( 200000 );
        try
        {
            $this->db->arrayQuery( 'SELECT 1 AS one' );
            $this->fail( 'the statement inside the transaction must fail' );
        }
        catch ( eZDBException $e )
        {
        }
        $this->assertSame( 0, $this->db->Reconnects );
        $this->db->TransactionCounter = 0;
        $this->assertTrue( $this->db->ensureConnectionAlive() );
        $this->assertNotSame( $pid, $this->pid() );
    }

    public function testDisabledLeavesTheFailure()
    {
        $this->db->ReconnectOnLoss = false;
        $this->idleOut();
        $this->expectException( eZDBException::class );
        $this->db->arrayQuery( 'SELECT 1 AS one' );
    }
}
