<?php
/**
 * eZPostgreSQLDB and a connection the server ended ([DatabaseSettings] ReconnectOnLoss), without a server:
 *
 *  RL-01 - a lost connection outside a transaction (libpq's "server closed the connection unexpectedly", the
 *          idle-session timeout's 57P05, an administrator's 57P01): opened again and the statement sent once more
 *  RL-02 - inside a transaction nothing is repeated and no connection is opened
 *  RL-03 - an error of the statement itself (on a healthy connection) is never repeated
 *  RL-04 - ReconnectOnLoss=disabled leaves the failure as before
 *  RL-05 - a reconnect that fails leaves the driver unconnected; the next request start tries again; close() does not
 *  RL-06 - the request start check: nothing is asked while the connection is healthy; a goodbye of the server on the
 *          idle socket leads to pg_ping() (a reset counts as a new session); no answer: a new connection
 *  RL-07 - the reset hook 'dbconnection' checks the current database, never throws, and does nothing without one
 *  RL-08 - one list of lost-connection errors for PostgreSQL and the databases of its protocol
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** eZPostgreSQLDB with the server replaced: connect() and sendAgain() answer from scripts, the socket from flags */
class eZPostgreSQLDBReconnectTestDouble extends eZPostgreSQLDB
{
    /** @var array results of sendAgain() (false: fails) */
    public $script = array();
    /** @var array results of connect() */
    public $connectScript = array();
    public $sent = 0;
    public $connects = 0;
    public $sessionsStarted = 0;
    public $alive = true;
    public $serverSent = false;
    /** @var string|bool what pingConnection() answers */
    public $ping = 'same';
    public $pings = 0;

    public static function make()
    {
        $db = ( new ReflectionClass( __CLASS__ ) )->newInstanceWithoutConstructor();
        $db->TransactionCounter = 0;
        $db->IsConnected = true;
        $db->DBConnection = 'old connection';
        return $db;
    }

    protected function connect()
    {
        $this->connects++;
        return $this->connectScript ? array_shift( $this->connectScript ) : 'new connection';
    }

    protected function sendAgain( $sql )
    {
        $this->sent++;
        return array_shift( $this->script );
    }

    protected function connectionAlive()
    {
        return $this->alive;
    }

    protected function serverSentWhileIdle()
    {
        return $this->serverSent;
    }

    protected function pingConnection()
    {
        $this->pings++;
        return $this->ping;
    }

    protected function setErrorVerbosity()
    {
    }

    protected function connectionOpenedAgain()
    {
        $this->sessionsStarted++;
    }

    public function retry( $sql, $state, $message )
    {
        $this->ErrorNumber = $state;
        $this->ErrorMessage = $message;
        return $this->retryFailedQuery( $sql, false );
    }

    public function lost()
    {
        return $this->LostConnection;
    }
}

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
class eZPostgreSQLDBReconnectOnLossTest extends PHPUnit\Framework\TestCase
{
    private $globalInstance;

    protected function setUp(): void
    {
        $this->globalInstance = isset( $GLOBALS['eZDBGlobalInstance'] ) ? $GLOBALS['eZDBGlobalInstance'] : null;
    }

    protected function tearDown(): void
    {
        if ( $this->globalInstance === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $this->globalInstance;
    }

    public static function lostConnections()
    {
        return array(
            'idle session ended, libpq' => array( 1, "server closed the connection unexpectedly\n\tThis probably means the server terminated abnormally\n\tbefore or while processing the request." ),
            'idle session timeout' => array( '57P05', 'FATAL:  terminating connection due to idle-session timeout' ),
            'administrator command' => array( '57P01', 'FATAL:  terminating connection due to administrator command' ),
            'connection failure' => array( '08006', 'connection failure' ),
            'no connection' => array( 1, 'no connection to the server' ),
        );
    }

    /** @dataProvider lostConnections */
    #[\PHPUnit\Framework\Attributes\DataProvider('lostConnections')]
    public function testLostConnectionIsOpenedAgainAndTheStatementSentOnce( $state, $message )
    {
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->alive = false;
        $db->script = array( 'result', 'second' );
        $this->assertSame( 'result', $db->retry( 'SELECT 1', $state, $message ) );
        $this->assertSame( 1, $db->connects );
        $this->assertSame( 1, $db->sent, 'sent once more, not twice' );
        $this->assertSame( 'new connection', $db->DBConnection );
        $this->assertTrue( $db->isConnected() );
        $this->assertSame( 1, $db->Reconnects );
        $this->assertSame( 1, $db->sessionsStarted );
    }

    public function testNothingIsRepeatedInsideATransaction()
    {
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->TransactionCounter = 1;
        $db->alive = false;
        $db->script = array( 'result' );
        $this->assertFalse( $db->retry( 'UPDATE t SET a = 1', 1, 'server closed the connection unexpectedly' ) );
        $this->assertFalse( $db->retry( 'UPDATE t SET a = 1', '57P05', 'FATAL:  terminating connection due to idle-session timeout' ) );
        $this->assertSame( 0, $db->sent );
        $this->assertSame( 0, $db->connects );
        $this->assertSame( 'old connection', $db->DBConnection );
    }

    public function testAnErrorOfTheStatementIsNeverRepeated()
    {
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->script = array( 'result' );
        $this->assertFalse( $db->retry( 'SELECT * FROM missing', '42P01', 'ERROR:  relation "missing" does not exist' ) );
        $this->assertFalse( $db->retry( 'INSERT INTO t VALUES (1)', '23505', 'ERROR:  duplicate key value violates unique constraint' ) );
        $this->assertSame( 0, $db->sent );
        $this->assertSame( 0, $db->connects );
    }

    public function testReconnectOnLossDisabledLeavesTheFailure()
    {
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->ReconnectOnLoss = false;
        $db->alive = false;
        $db->script = array( 'result' );
        $this->assertFalse( $db->retry( 'SELECT 1', '57P05', 'FATAL:  terminating connection due to idle-session timeout' ) );
        $this->assertSame( 0, $db->connects );
        $db->serverSent = true;
        $this->assertTrue( $db->ensureConnectionAlive(), 'nothing is checked: the connection is there' );
        $this->assertSame( 0, $db->pings );
    }

    public function testReconnectOnLossIsEnabledByDefault()
    {
        $this->assertTrue( eZPostgreSQLDBReconnectTestDouble::make()->ReconnectOnLoss );
    }

    public function testAFailedReconnectIsTriedAgainAtTheNextRequestStart()
    {
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->alive = false;
        $db->connectScript = array( false );
        $db->script = array( 'result' );
        $this->assertFalse( $db->retry( 'SELECT 1', 1, 'server closed the connection unexpectedly' ) );
        $this->assertFalse( $db->isConnected() );
        $this->assertFalse( $db->DBConnection );
        $this->assertTrue( $db->lost() );
        $this->assertSame( 0, $db->sent );

        $this->assertTrue( $db->ensureConnectionAlive() );
        $this->assertSame( 2, $db->connects );
        $this->assertSame( 'new connection', $db->DBConnection );
        $this->assertTrue( $db->isConnected() );
        $this->assertFalse( $db->lost() );
    }

    public function testAClosedConnectionIsNotOpenedAtTheRequestStart()
    {
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->DBConnection = false;
        $db->close();
        $this->assertFalse( $db->ensureConnectionAlive() );
        $this->assertSame( 0, $db->connects );
    }

    public function testHealthyConnectionAsksNothingAtTheRequestStart()
    {
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        for ( $i = 0; $i < 3; $i++ )
            $this->assertTrue( $db->ensureConnectionAlive() );
        $this->assertSame( 0, $db->pings );
        $this->assertSame( 0, $db->connects );
        $this->assertSame( 0, $db->Reconnects );
    }

    public function testServerGoodbyeOnTheIdleSocketIsCaughtAtTheRequestStart()
    {
        // pg_ping() reset the session
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->serverSent = true;
        $db->ping = 'reset';
        $this->assertTrue( $db->ensureConnectionAlive() );
        $this->assertSame( 1, $db->pings );
        $this->assertSame( 0, $db->connects );
        $this->assertSame( 1, $db->Reconnects );
        $this->assertSame( 1, $db->sessionsStarted, 'a new session is set up again' );

        // something else arrived (a notification): the same session answers
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->serverSent = true;
        $this->assertTrue( $db->ensureConnectionAlive() );
        $this->assertSame( 0, $db->Reconnects );
        $this->assertSame( 0, $db->sessionsStarted );

        // no answer: a new connection
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->alive = false;
        $db->ping = false;
        $this->assertTrue( $db->ensureConnectionAlive() );
        $this->assertSame( 1, $db->connects );
        $this->assertSame( 'new connection', $db->DBConnection );
        $this->assertSame( 1, $db->Reconnects );
    }

    public function testNoCheckInsideAnOpenTransaction()
    {
        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->TransactionCounter = 1;
        $db->alive = false;
        $db->ping = false;
        $this->assertTrue( $db->ensureConnectionAlive() );
        $this->assertSame( 0, $db->pings );
        $this->assertSame( 0, $db->connects );
    }

    public function testResetHook()
    {
        $this->assertSame( array( 'eZDBInterface', 'checkConnectionRequest' ), expKernelServiceScope::DEFAULT_RESET_HOOKS['dbconnection'] );

        unset( $GLOBALS['eZDBGlobalInstance'] );
        eZDBInterface::checkConnectionRequest();   // nothing to check, nothing thrown

        $db = eZPostgreSQLDBReconnectTestDouble::make();
        $db->alive = false;
        $db->ping = false;
        $GLOBALS['eZDBGlobalInstance'] = $db;
        eZDBInterface::checkConnectionRequest();
        $this->assertSame( 1, $db->connects );
        $this->assertSame( 'new connection', $db->DBConnection );

        $db->alive = false;
        $db->connectScript = array( false );
        eZDBInterface::checkConnectionRequest();   // the connection cannot be made: no exception
        $this->assertFalse( $db->isConnected() );
    }

    public function testOneListOfLostConnectionErrors()
    {
        $this->assertSame( eZPostgreSQLDB::RECONNECT_SQLSTATES, expPostgreSQLWireProfile::RECONNECT_SQLSTATES );
        $this->assertContains( '57P05', eZPostgreSQLDB::RECONNECT_SQLSTATES );
        $this->assertTrue( eZPostgreSQLDB::isConnectionLost( '57P05' ) );
        $this->assertTrue( eZPostgreSQLDB::isConnectionLost( 1, 'server closed the connection unexpectedly' ) );
        $this->assertTrue( eZPostgreSQLDB::isConnectionLost( 1, 'FATAL:  terminating connection due to idle-session timeout' ) );
        $this->assertTrue( expPostgreSQLWireProfile::isConnectionLost( '57P05' ) );
        $this->assertFalse( eZPostgreSQLDB::isConnectionLost( '42P01', 'ERROR:  relation "x" does not exist' ) );
        $this->assertFalse( eZPostgreSQLDB::isConnectionLost( '25P03', 'FATAL:  terminating connection due to idle-in-transaction timeout' ),
                            'inside a transaction: never repeated, whatever the reason' );
    }
}
