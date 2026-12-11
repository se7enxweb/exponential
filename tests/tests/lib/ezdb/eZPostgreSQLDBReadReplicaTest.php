<?php
/**
 * eZPostgreSQLDB's read replica ([DatabaseSettings] UseSlaveServer): which statements may run there, which requests
 * may use it, the pin to the primary after a write, and the per-request reset (also in a persistent worker).
 *
 * No PostgreSQL server is needed: the driver is created without connecting; every case here decides before a
 * connection would be opened.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezdb
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
class eZPostgreSQLDBReadReplicaTest extends PHPUnit\Framework\TestCase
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

    private function driver( $useReplica = true )
    {
        $class = new ReflectionClass( 'eZPostgreSQLDB' );
        $db = $class->newInstanceWithoutConstructor();
        $db->DBConnection = false;
        $db->IsConnected = false;
        $db->UseSlaveServer = $useReplica;
        $db->SlaveServer = '127.0.0.1';
        $db->SlavePort = 5413;
        $db->TransactionCounter = 0;
        return $db;
    }

    private function call( $db, $method, array $args )
    {
        $m = new ReflectionMethod( 'eZPostgreSQLDB', $method );
        if ( PHP_VERSION_ID < 80100 )
            $m->setAccessible( true );
        return $m->invokeArgs( $db, $args );
    }

    public static function readableStatements()
    {
        return array(
            array( 'SELECT * FROM ezcontentobject WHERE id = 1' ),
            array( "  select id\nfrom ezcontentobject_tree" ),
            array( '(SELECT 1) UNION (SELECT 2)' ),
            array( 'SELECT count(*) AS count FROM ezuser WHERE login = \'editor\'' ),
            array( 'SELECT id FROM ezurl WHERE id = 1;' ),
            array( "\n\t select id from ezurl ;  \n" ),
        );
    }

    public static function primaryStatements()
    {
        return array(
            array( 'INSERT INTO ezurl (url) VALUES (\'x\')' ),
            array( 'UPDATE ezcontentobject SET modified = 1' ),
            array( 'DELETE FROM ezsession' ),
            array( 'BEGIN WORK' ),
            array( 'COMMIT WORK' ),
            array( 'LOCK TABLE ezcontentobject' ),
            array( 'SET search_path TO public' ),
            array( 'WITH d AS (DELETE FROM ezpending_actions RETURNING *) SELECT * FROM d' ),
            array( "SELECT currval( 'ezcontentobject_s' )" ),
            array( "SELECT nextval('ezurl_s')" ),
            array( "SELECT setval('ezurl_s', max(id)) FROM ezurl" ),
            array( 'SELECT * FROM ezcontentobject WHERE id = 1 FOR UPDATE' ),
            array( 'SELECT * FROM ezcontentobject WHERE id = 1 for share' ),
            array( 'SELECT * INTO ezbackup FROM ezcontentobject' ),
            array( 'SELECT pg_advisory_lock(42)' ),
            array( 'SELECT pg_try_advisory_xact_lock(42)' ),
            array( 'SELECT txid_current()' ),
            // the writes of a page view, also written in lower case, indented or after a comment
            array( 'UPDATE ezuservisit SET current_visit_timestamp=-ABS(current_visit_timestamp) WHERE user_id=10' ),
            array( "INSERT INTO eznotificationevent (status, event_type_string) VALUES(0, 'ezcurrencyupdate')" ),
            array( "INSERT INTO expaudit_event (id, channel) VALUES ('a', 'audit')" ),
            array( "  insert into ezuservisit (user_id) values (10)" ),
            array( "\n\tupdate ezuservisit set login_count = 1" ),
            array( '/* audit */ SELECT 1' ),
            array( '-- note' . "\n" . 'SELECT 1' ),
            array( 'MERGE INTO ezurl u USING ezurl s ON u.id = s.id WHEN MATCHED THEN DELETE' ),
            array( 'CREATE TABLE ezx ( id int )' ),
            array( 'ALTER TABLE ezurl ADD COLUMN x int' ),
            array( 'DROP TABLE ezx' ),
            array( 'TRUNCATE ezsession' ),
            array( 'EXPLAIN ANALYZE DELETE FROM ezsession' ),
            // a batch that starts with a SELECT
            array( 'SELECT 1; UPDATE ezuservisit SET login_count = 1' ),
            array( "select id from ezurl;\ndelete from ezurl" ),
            array( 'INSERT INTO ezdfsfile_cache (name_hash) VALUES ($1) ON CONFLICT (name_hash) DO NOTHING' ),
            array( 'WITH v AS (SELECT 1) UPDATE ezurl SET modified = 1' ),
            array( 'SELECT * FROM ezcontentobject WHERE id = 1 FOR NO KEY UPDATE' ),
            array( "SELECT lastval()" ),
            array( 'SELECTED' ),
            array( '' ),
        );
    }

    /** @dataProvider readableStatements */
    #[\PHPUnit\Framework\Attributes\DataProvider('readableStatements')]
    public function testPlainSelectsMayRunOnTheReplica( $sql )
    {
        $this->assertTrue( eZPostgreSQLDB::isReplicaReadable( $sql ) );
    }

    /** @dataProvider primaryStatements */
    #[\PHPUnit\Framework\Attributes\DataProvider('primaryStatements')]
    public function testWritesLocksAndSequencesStayOnThePrimary( $sql )
    {
        $this->assertFalse( eZPostgreSQLDB::isReplicaReadable( $sql ) );
    }

    public function testOnlyAnonymousGetAndHeadWebRequestsMayReadTheReplica()
    {
        $this->assertTrue( eZPostgreSQLDB::requestMayReadReplica( array( 'REQUEST_METHOD' => 'GET' ), array(), true ) );
        $this->assertTrue( eZPostgreSQLDB::requestMayReadReplica( array( 'REQUEST_METHOD' => 'head' ), array(), true ) );
        $this->assertFalse( eZPostgreSQLDB::requestMayReadReplica( array( 'REQUEST_METHOD' => 'POST' ), array(), true ) );
        $this->assertFalse( eZPostgreSQLDB::requestMayReadReplica( array(), array(), true ) );
        // a signed-in editor reads the primary
        $this->assertFalse( eZPostgreSQLDB::requestMayReadReplica( array( 'REQUEST_METHOD' => 'GET' ), array( 'is_logged_in' => 'true' ), true ) );
        // cronjobs and scripts read the primary
        $this->assertFalse( eZPostgreSQLDB::requestMayReadReplica( array( 'REQUEST_METHOD' => 'GET' ), array(), false ) );
    }

    public function testAWritePinsTheRestOfTheRequestToThePrimary()
    {
        $db = $this->driver();
        $this->call( $db, 'notePrimaryStatement', array( 'SELECT 1' ) );
        $this->assertFalse( $db->ReplicaPinned, 'a SELECT on the primary does not pin' );
        $this->call( $db, 'notePrimaryStatement', array( 'UPDATE ezcontentobject SET modified = 1' ) );
        $this->assertTrue( $db->ReplicaPinned );
        $this->assertFalse( $this->call( $db, 'replicaConnectionFor', array( 'SELECT 1', false ) ) );
    }

    /** @dataProvider primaryStatements */
    #[\PHPUnit\Framework\Attributes\DataProvider('primaryStatements')]
    public function testEveryPrimaryStatementIsRoutedToThePrimaryAndPinsTheRequest( $sql )
    {
        $db = $this->driver();
        $this->assertFalse( $this->call( $db, 'replicaConnectionFor', array( $sql, false ) ), 'no replica for: ' . $sql );
        $this->assertNull( $db->ReplicaState, 'a write never opens or asks the replica' );
        $this->call( $db, 'notePrimaryStatement', array( $sql ) );
        $this->assertTrue( $db->ReplicaPinned, 'reads after it stay on the primary: ' . $sql );
        $this->assertFalse( $this->call( $db, 'replicaConnectionFor', array( 'SELECT 1', false ) ) );
    }

    public function testATransactionBegunOnThePrimaryKeepsItsReadsThere()
    {
        $db = $this->driver();
        $this->call( $db, 'notePrimaryStatement', array( 'BEGIN WORK' ) );
        $this->assertTrue( $db->ReplicaPinned );
        $db->ReplicaPinned = false;
        $db->TransactionCounter = 2;
        $this->assertFalse( $this->call( $db, 'replicaConnectionFor', array( 'SELECT id FROM ezurl', false ) ) );
        $this->assertNull( $db->ReplicaState );
    }

    public function testNothingIsPinnedWithoutAReplica()
    {
        $db = $this->driver( false );
        $this->call( $db, 'notePrimaryStatement', array( 'BEGIN WORK' ) );
        $this->assertFalse( $db->ReplicaPinned );
        $this->assertFalse( $this->call( $db, 'replicaConnectionFor', array( 'SELECT 1', false ) ) );
        $this->assertNull( $db->ReplicaState, 'no decision is made when the replica is off' );
    }

    public function testTransactionsAndExplicitPrimaryReadsSkipTheReplica()
    {
        $db = $this->driver();
        $db->TransactionCounter = 1;
        $this->assertFalse( $this->call( $db, 'replicaConnectionFor', array( 'SELECT 1', false ) ) );
        $db->TransactionCounter = 0;
        $this->assertFalse( $this->call( $db, 'replicaConnectionFor', array( 'SELECT 1', eZDBInterface::SERVER_MASTER ) ) );
        $this->assertNull( $db->ReplicaState );
    }

    public function testACommandLineProcessDecidesOnceForThePrimary()
    {
        if ( PHP_SAPI !== 'cli' || defined( 'QBIX_WEBSERVER' ) || class_exists( 'Q_WebServer', false ) )
            $this->markTestSkipped( 'Needs a plain command line process' );
        $db = $this->driver();
        $this->assertFalse( $this->call( $db, 'replicaConnectionFor', array( 'SELECT 1', false ) ) );
        $this->assertSame( 'off', $db->ReplicaState );
        $this->assertFalse( $db->ReplicaConnection, 'no connection was opened' );
    }

    public function testTheRequestResetForgetsTheDecisionAndThePin()
    {
        $db = $this->driver();
        $db->ReplicaState = 'off';
        $db->ReplicaPinned = true;
        $GLOBALS['eZDBGlobalInstance'] = $db;
        eZPostgreSQLDB::resetRequest();
        $this->assertNull( $db->ReplicaState );
        $this->assertFalse( $db->ReplicaPinned );
    }

    public function testTheResetHookIsRegistered()
    {
        $this->assertSame( array( 'eZDBInterface', 'resetReplicaRequest' ), expKernelServiceScope::DEFAULT_RESET_HOOKS['dbreplica'] );
    }

    /**
     * SlaveServerCatchUp on PostgreSQL: a standby is read only once it has replayed the primary's WAL position of the
     * start of the request. The statement it is asked, and what its answer means.
     */
    public function testTheCatchUpAsksTheStandbyForThePrimarysWalPosition()
    {
        $this->assertTrue( eZPostgreSQLDB::isWalPosition( '0/3000148' ) );
        $this->assertTrue( eZPostgreSQLDB::isWalPosition( '6B/3F82D278' ) );
        $this->assertFalse( eZPostgreSQLDB::isWalPosition( '' ) );
        $this->assertFalse( eZPostgreSQLDB::isWalPosition( "0/1' OR 1=1 --" ) );
        $this->assertFalse( eZPostgreSQLDB::isWalPosition( '0-3000148' ) );
        $this->assertSame( "SELECT pg_last_wal_replay_lsn() >= '6B/3F82D278'::pg_lsn", eZPostgreSQLDB::catchUpStatement( '6B/3F82D278' ) );
        $this->assertNull( eZPostgreSQLDB::catchUpStatement( "x'; DROP TABLE ezuser; --" ) );
        $this->assertTrue( eZPostgreSQLDB::catchUpVerdict( 't' ) );
        $this->assertTrue( eZPostgreSQLDB::catchUpVerdict( true ) );
        $this->assertFalse( eZPostgreSQLDB::catchUpVerdict( 'f' ) );
        $this->assertFalse( eZPostgreSQLDB::catchUpVerdict( null ), 'a primary answers NULL: never taken for a caught-up standby' );
    }

    public function testWithoutAWriteConnectionThereIsNoPositionToWaitFor()
    {
        $db = $this->driver();
        $this->assertSame( '', $this->call( $db, 'primaryWalPosition', array() ) );
        $this->assertTrue( $this->call( $db, 'replicaCatchUpSupported', array() ) );
    }
}
