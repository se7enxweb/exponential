<?php
/**
 * Signed-in reads from the read replica ([DatabaseSettings] SignedInReadsReplica, SignedInPrimaryStickySeconds) and
 * the status of MariaDB's named replication connections (SlaveServerConnectionName, SHOW ALL REPLICAS STATUS).
 *
 *  SR-01 - The routing matrix: anonymous or signed in, GET, HEAD or POST, web or command line, the setting, the
 *          catch-up, the session (loaded or not) and the sticky window
 *  SR-02 - Which statements keep a session on the primary: writes to content, not the bookkeeping of a page view
 *  SR-03 - A signed-in GET reads a current replica, waits while its session is not loaded, reads the primary within
 *          the sticky window, without a GTID position, without the catch-up, and never for a POST, a transaction or
 *          SERVER_MASTER
 *  SR-04 - A write of a signed-in session marks the session once; bookkeeping, anonymous requests and a disabled
 *          setting do not; the reset forgets the mark
 *  SR-05 - The status of named connections: by name, every connection without a name, a missing name, no rows, no
 *          privilege
 *  SR-06 - MariaDB without a default connection is asked SHOW ALL REPLICAS STATUS (SHOW ALL SLAVES STATUS before
 *          10.5.1); a stopped named connection, or one that lags, keeps the request on the primary
 *
 * No database server is needed: the drivers are created without connecting and their replica answers are given.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezdb
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
class eZDBSignedInReplicaReadTest extends PHPUnit\Framework\TestCase
{
    private $globalInstance;
    private $server;
    private $cookies;

    protected function setUp(): void
    {
        $this->globalInstance = isset( $GLOBALS['eZDBGlobalInstance'] ) ? $GLOBALS['eZDBGlobalInstance'] : null;
        $this->server = $_SERVER;
        $this->cookies = $_COOKIE;
        if ( !class_exists( 'mysqli' ) )
            $this->markTestSkipped( 'The mysqli extension is not loaded' );
    }

    protected function tearDown(): void
    {
        if ( $this->globalInstance === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $this->globalInstance;
        $_SERVER = $this->server;
        $_COOKIE = $this->cookies;
    }

    /**
     * A MySQL/MariaDB driver whose replica and session answers are given; records what it was asked.
     *
     * @param array|false $status the SHOW REPLICA STATUS row (array() for none)
     * @param array[]|false $all the SHOW ALL REPLICAS STATUS rows
     */
    private function driver( $status = null, $all = array(), $position = '0-1-42', $caughtUp = '0' )
    {
        $db = new class( array() ) extends eZMySQLiDB
        {
            public $answers = array();
            public $asked = array();
            public $connects = 0;
            public $session = array( true, 0 );
            public $marked = array();
            public function __construct( $parameters ) {}
            protected function connectReplica() { $this->connects++; return new stdClass(); }
            protected function primaryGtidPosition() { $this->asked[] = 'position'; return $this->answers['position']; }
            protected function isMariaDB() { return $this->answers['mariadb']; }
            protected function replicaSessionState() { return $this->session; }
            protected function replicaMarkSession( $until )
            {
                if ( !$this->session[0] )
                    return false;
                $this->marked[] = $until;
                return true;
            }
            protected function replicaRawRow( $sql, &$errno, $mode = MYSQLI_ASSOC )
            {
                $this->asked[] = $sql;
                $errno = 0;
                if ( stripos( $sql, 'SHOW ' ) === 0 )
                {
                    $errno = $this->answers['statusErrno'];
                    return $this->answers['status'];
                }
                return array( $this->answers['caughtUp'] );
            }
            protected function replicaRawRows( $sql, &$errno )
            {
                $this->asked[] = $sql;
                $errno = 0;
                if ( stripos( $sql, 'SHOW ALL REPLICAS' ) === 0 && $this->answers['allErrno'] )
                {
                    $errno = $this->answers['allErrno'];
                    return false;
                }
                return $this->answers['all'];
            }
            public function route( $sql = 'SELECT 1', $server = false )
            {
                return $this->replicaConnectionFor( $sql, $server );
            }
            public function primary( $sql )
            {
                $this->notePrimaryStatement( $sql );
            }
        };
        $db->DBConnection = false;
        $db->IsConnected = false;
        $db->UseSlaveServer = true;
        $db->SlaveServer = '127.0.0.1';
        $db->SlavePort = 3308;
        $db->TransactionCounter = 0;
        $db->ReplicaSettings = array( 'SlaveServerStatusCheck' => 'enabled', 'SlaveServerMaxLag' => 0,
                                      'SlaveServerCatchUp' => 'enabled', 'SlaveServerCatchUpWait' => 100,
                                      'SlaveServerConnectionName' => '',
                                      'SignedInReadsReplica' => 'enabled', 'SignedInPrimaryStickySeconds' => 10 );
        $db->answers = array( 'status' => $status === null ? self::running( 0 ) : $status, 'statusErrno' => 0,
                              'all' => $all, 'allErrno' => 0, 'position' => $position, 'caughtUp' => $caughtUp,
                              'mariadb' => true );
        return $db;
    }

    private function webRequest( $method, $signedIn )
    {
        $_SERVER['QBIX_WORKER'] = '1';
        $_SERVER['REQUEST_METHOD'] = $method;
        $_COOKIE = $signedIn ? array( 'is_logged_in' => 'true' ) : array();
    }

    private static function running( $lag, $io = 'Yes', $sql = 'Yes', $name = null )
    {
        $row = array( 'Slave_IO_Running' => $io, 'Slave_SQL_Running' => $sql, 'Seconds_Behind_Master' => $lag );
        return $name === null ? $row : array( 'Connection_name' => $name ) + $row;
    }

    private static function route( $method, $signedIn, $web = true, $setting = true, $catchUp = true, $session = true, $until = 0 )
    {
        return eZMySQLiDB::replicaRoute( array( 'REQUEST_METHOD' => $method ), $signedIn ? array( 'is_logged_in' => 'true' ) : array(),
                                         $web, $setting, $catchUp, $session, $until, 1000 );
    }

    /** SR-01 */
    public function testTheRoutingMatrix()
    {
        // anonymous: the rule of requestMayReadReplica(), whatever the new setting says
        foreach ( array( true, false ) as $setting )
        {
            $this->assertSame( 'anonymous', self::route( 'GET', false, true, $setting ) );
            $this->assertSame( 'anonymous', self::route( 'HEAD', false, true, $setting ) );
            $this->assertSame( 'primary', self::route( 'POST', false, true, $setting ) );
            $this->assertSame( 'primary', self::route( 'GET', false, false, $setting ), 'command line' );
        }
        // signed in, the setting on, the catch-up on, the session loaded, no sticky window
        $this->assertSame( 'signed-in', self::route( 'GET', true ) );
        $this->assertSame( 'signed-in', self::route( 'head', true ) );
        $this->assertSame( 'primary', self::route( 'POST', true ), 'never a POST' );
        $this->assertSame( 'primary', self::route( 'PUT', true ) );
        $this->assertSame( 'primary', self::route( 'DELETE', true ) );
        $this->assertSame( 'primary', self::route( '', true ) );
        $this->assertSame( 'primary', self::route( 'GET', true, false ), 'never a command line process' );
        $this->assertSame( 'primary', self::route( 'GET', true, true, false ), 'the setting off' );
        $this->assertSame( 'primary', self::route( 'GET', true, true, true, false ), 'the catch-up off' );
        $this->assertSame( 'primary', self::route( 'GET', true, true, false, false ) );
        $this->assertSame( 'wait', self::route( 'GET', true, true, true, true, false ), 'the session is not loaded yet' );
        $this->assertSame( 'primary', self::route( 'POST', true, true, true, true, false ), 'a POST never waits' );
        // the sticky window: until 1001 > now 1000 reads the primary; at or after it the replica
        $this->assertSame( 'primary', self::route( 'GET', true, true, true, true, true, 1001 ) );
        $this->assertSame( 'primary', self::route( 'HEAD', true, true, true, true, true, 5000 ) );
        $this->assertSame( 'signed-in', self::route( 'GET', true, true, true, true, true, 1000 ) );
        $this->assertSame( 'signed-in', self::route( 'GET', true, true, true, true, true, 999 ) );
        $this->assertSame( 'primary', self::route( 'POST', true, true, true, true, true, 999 ) );
    }

    public static function sessionVisibleWrites()
    {
        return array(
            array( "INSERT INTO ezcontentobject_version (id) VALUES (1)", true ),
            array( "insert ignore into ezurl (url) values ('x')", true ),
            array( "UPDATE ezcontentobject SET modified = 1", true ),
            array( "UPDATE `ezcontentobject_tree` SET is_hidden = 0", true ),
            array( "DELETE FROM ezcontentobject_link WHERE id = 1", true ),
            array( "REPLACE INTO ezpreferences VALUES (1)", true ),
            array( "TRUNCATE TABLE ezurl", true ),
            array( "ALTER TABLE ezurl ADD COLUMN x int", true ),
            array( "DROP TABLE ezx", true ),
            array( "CREATE TABLE ezx ( id int )", true ),
            array( "DELETE a FROM ezurl a JOIN ezurl b ON a.id = b.id", true ),
            array( "UPDATE xa_ezpedia.ezcontentobject SET modified = 1", true ),
            // the bookkeeping of a page view
            array( "UPDATE ezsession SET expiration_time = 1 WHERE session_key = 'k'", false ),
            array( "REPLACE INTO ezsession (session_key) VALUES ('k')", false ),
            array( "DELETE FROM ezsession WHERE expiration_time < 1", false ),
            array( "UPDATE ezuservisit SET current_visit_timestamp = 1 WHERE user_id = 10", false ),
            array( "  insert into ezuservisit (user_id) values (10)", false ),
            array( "INSERT INTO eznotificationevent (status) VALUES (0)", false ),
            array( "INSERT INTO expaudit_event (id) VALUES ('a')", false ),
            array( "CREATE TEMPORARY TABLE ezsearch_tmp_0 ( contentobject_id int )", false ),
            array( "INSERT INTO ezsearch_tmp_0 SELECT 1", false ),
            // not writes
            array( "SELECT 1", false ),
            array( "SET NAMES utf8mb4", false ),
            array( "BEGIN WORK", false ),
            array( "COMMIT", false ),
            array( "LOCK TABLES ezcontentobject WRITE", false ),
            array( "SHOW TABLES", false ),
        );
    }

    /**
     * SR-02
     * @dataProvider sessionVisibleWrites
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('sessionVisibleWrites')]
    public function testWhichStatementsKeepASessionOnThePrimary( $sql, $expected )
    {
        $this->assertSame( $expected, eZDBInterface::isSessionVisibleWrite( $sql ), $sql );
    }

    /** SR-03 */
    public function testASignedInGetReadsTheReplicaOnlyWhenItIsSafe()
    {
        $this->webRequest( 'GET', true );

        $db = $this->driver();
        $this->assertNotFalse( $db->route(), 'a current replica is read' );
        $this->assertSame( 'on', $db->ReplicaState );
        $this->assertSame( 'position', $db->asked[0], 'the primary is asked first' );
        $this->assertSame( "SELECT MASTER_GTID_WAIT('0-1-42', 0.100)", end( $db->asked ), 'every request waits for the catch-up' );

        $db = $this->driver();
        $db->session = array( false, 0 );
        $this->assertFalse( $db->route(), 'the session read itself runs on the primary' );
        $this->assertNull( $db->ReplicaState, 'nothing is decided before the session is loaded' );
        $this->assertSame( 0, $db->connects );
        $db->session = array( true, 0 );
        $this->assertNotFalse( $db->route(), 'decided at the first read after it' );

        $db = $this->driver();
        $db->session = array( true, time() + 5 );
        $this->assertFalse( $db->route(), 'within the sticky window' );
        $this->assertSame( 'off', $db->ReplicaState );
        $this->assertSame( 0, $db->connects );

        $db = $this->driver();
        $db->session = array( true, time() - 1 );
        $this->assertNotFalse( $db->route(), 'after the sticky window' );

        $db = $this->driver( null, array(), '' );
        $this->assertFalse( $db->route(), 'no GTID position to wait for' );
        $this->assertSame( 0, $db->connects );

        $db = $this->driver( null, array(), '0-1-42', '-1' );
        $this->assertFalse( $db->route(), 'not caught up within the wait' );

        $db = $this->driver();
        $db->ReplicaSettings['SlaveServerCatchUp'] = 'disabled';
        $this->assertFalse( $db->route(), 'the catch-up off' );
        $this->assertNotContains( 'position', $db->asked );

        $db = $this->driver();
        $db->ReplicaSettings['SignedInReadsReplica'] = 'disabled';
        $this->assertFalse( $db->route(), 'the setting off' );

        $db = $this->driver();
        $db->TransactionCounter = 1;
        $this->assertFalse( $db->route(), 'a transaction' );
        $db->TransactionCounter = 0;
        $this->assertFalse( $db->route( 'SELECT 1', eZDBInterface::SERVER_MASTER ), 'code that asks for the primary' );
        $this->assertNotFalse( $db->route(), 'the next plain read' );

        $this->webRequest( 'POST', true );
        $db = $this->driver();
        $this->assertFalse( $db->route(), 'a POST' );
        $this->assertSame( 0, $db->connects );

        $this->webRequest( 'GET', false );
        $db = $this->driver();
        $db->session = array( false, 0 );
        $this->assertNotFalse( $db->route(), 'anonymous requests do not wait for a session' );
    }

    /** SR-04 */
    public function testAWriteOfASignedInSessionMarksItOnce()
    {
        $this->webRequest( 'POST', true );
        $db = $this->driver();
        $db->primary( "UPDATE ezsession SET data = 'x'" );
        $this->assertSame( array(), $db->marked, 'bookkeeping' );
        $this->assertTrue( $db->ReplicaPinned );
        $db->primary( 'UPDATE ezcontentobject SET modified = 1' );
        $db->primary( 'INSERT INTO ezcontentobject_version (id) VALUES (1)' );
        $this->assertCount( 1, $db->marked, 'once per request' );
        $this->assertGreaterThanOrEqual( time() + 9, $db->marked[0] );
        $this->assertLessThanOrEqual( time() + 10, $db->marked[0] );

        $db->resetReplicaState();
        $db->primary( 'UPDATE ezcontentobject SET modified = 2' );
        $this->assertCount( 2, $db->marked, 'the next request marks again' );

        $db = $this->driver();
        $db->session = array( false, 0 );
        $db->primary( 'UPDATE ezcontentobject SET modified = 1' );
        $this->assertSame( array(), $db->marked );
        $db->session = array( true, 0 );
        $db->primary( 'UPDATE ezcontentobject SET modified = 1' );
        $this->assertCount( 1, $db->marked, 'tried again once the session is loaded' );

        $db = $this->driver();
        $db->ReplicaSettings['SignedInPrimaryStickySeconds'] = 0;
        $db->primary( 'UPDATE ezcontentobject SET modified = 1' );
        $this->assertSame( array(), $db->marked, 'no sticky window' );

        $db = $this->driver();
        $db->ReplicaSettings['SignedInReadsReplica'] = 'disabled';
        $db->primary( 'UPDATE ezcontentobject SET modified = 1' );
        $this->assertSame( array(), $db->marked, 'the setting off' );

        $this->webRequest( 'POST', false );
        $db = $this->driver();
        $db->primary( 'UPDATE ezcontentobject SET modified = 1' );
        $this->assertSame( array(), $db->marked, 'anonymous' );
    }

    /** SR-05 */
    public function testTheStatusOfNamedConnections()
    {
        $rows = array( self::running( 0, 'Yes', 'Yes', 'ccds_primary' ), self::running( 3, 'Yes', 'Yes', 'archive' ) );

        list( $usable, $reason, $isReplica ) = eZMySQLiDB::replicaConnectionsVerdict( $rows, 'ccds_primary', 0 );
        $this->assertTrue( $usable );
        $this->assertTrue( $isReplica );
        $this->assertStringContainsString( "connection 'ccds_primary'", $reason );

        list( $usable, , $isReplica ) = eZMySQLiDB::replicaConnectionsVerdict( $rows, 'CCDS_PRIMARY', 0 );
        $this->assertTrue( $usable, 'names compare without case' );

        list( $usable, $reason ) = eZMySQLiDB::replicaConnectionsVerdict( $rows, 'archive', 0 );
        $this->assertFalse( $usable );
        $this->assertStringContainsString( '3 s behind', $reason );

        list( $usable, $reason ) = eZMySQLiDB::replicaConnectionsVerdict( $rows, '', 0 );
        $this->assertFalse( $usable, 'without a name every connection must be readable' );
        $this->assertStringContainsString( "'archive'", $reason );

        list( $usable ) = eZMySQLiDB::replicaConnectionsVerdict( $rows, '', 5 );
        $this->assertTrue( $usable );

        list( $usable, $reason, $isReplica ) = eZMySQLiDB::replicaConnectionsVerdict( $rows, 'missing', 0 );
        $this->assertFalse( $usable );
        $this->assertTrue( $isReplica );
        $this->assertStringContainsString( "'ccds_primary', 'archive'", $reason, 'the names found are reported' );

        list( $usable, $reason ) = eZMySQLiDB::replicaConnectionsVerdict( array( self::running( 0, 'No', 'Yes', 'ccds_primary' ) ), '', 0 );
        $this->assertFalse( $usable );
        $this->assertStringContainsString( 'IO No', $reason );

        list( $usable, $reason ) = eZMySQLiDB::replicaConnectionsVerdict( array( self::running( null, 'Yes', 'Yes', 'ccds_primary' ) ), '', 0 );
        $this->assertFalse( $usable, 'a NULL lag' );

        $mysql = array( 'Channel_Name' => 'ch1', 'Replica_IO_Running' => 'Yes', 'Replica_SQL_Running' => 'Yes', 'Seconds_Behind_Source' => 0 );
        list( $usable ) = eZMySQLiDB::replicaConnectionsVerdict( array( $mysql ), 'ch1', 0 );
        $this->assertTrue( $usable, 'a MySQL channel' );

        $this->assertSame( array( true, 'not a replica', false ), eZMySQLiDB::replicaConnectionsVerdict( array(), '', 0 ) );
        list( $usable, $reason, $isReplica ) = eZMySQLiDB::replicaConnectionsVerdict( false, '', 0 );
        $this->assertFalse( $usable );
        $this->assertFalse( $isReplica );
        $this->assertStringContainsString( 'REPLICA MONITOR', $reason, 'the missing privilege is named' );
    }

    /** SR-06 */
    public function testMariaDBWithoutADefaultConnectionIsAskedForTheNamedOnes()
    {
        $this->webRequest( 'GET', false );

        $db = $this->driver( array(), array( self::running( 0, 'Yes', 'Yes', 'ccds_primary' ) ) );
        $this->assertNotFalse( $db->route() );
        $this->assertSame( array( 'position', 'SHOW REPLICA STATUS', 'SHOW ALL REPLICAS STATUS', "SELECT MASTER_GTID_WAIT('0-1-42', 0.100)" ),
                           $db->asked, 'the catch-up still runs: it is a replica' );

        $db = $this->driver( array(), array( self::running( 0, 'Yes', 'No', 'ccds_primary' ) ) );
        $this->assertFalse( $db->route(), 'a stopped named connection' );

        $db = $this->driver( array(), array( self::running( 4, 'Yes', 'Yes', 'ccds_primary' ) ) );
        $this->assertFalse( $db->route(), 'a named connection that lags' );

        $db = $this->driver( array(), array( self::running( 0, 'Yes', 'Yes', 'ccds_primary' ) ) );
        $db->ReplicaSettings['SlaveServerConnectionName'] = 'ccds_primary';
        $this->assertNotFalse( $db->route() );
        $this->assertNotContains( 'SHOW REPLICA STATUS', $db->asked, 'a name goes straight to the named connections' );

        $db = $this->driver( array(), array( self::running( 0, 'Yes', 'Yes', 'ccds_primary' ) ) );
        $db->answers['allErrno'] = 1064;
        $db->route();
        $this->assertContains( 'SHOW ALL SLAVES STATUS', $db->asked, 'MariaDB before 10.5.1' );

        $db = $this->driver( array(), false );
        $db->answers['allErrno'] = 1227;
        $this->assertFalse( $db->route(), 'no privilege: the primary' );
        $this->assertSame( 1, $db->connects, 'the connection is kept: no privilege is an answer' );
        $this->assertNotFalse( $db->ReplicaConnection );

        $db = $this->driver( array(), array() );
        $this->assertNotFalse( $db->route(), 'no connection at all: not a replica' );
        $this->assertNotContains( "SELECT MASTER_GTID_WAIT('0-1-42', 0.100)", $db->asked );

        $db = $this->driver( array(), array() );
        $db->answers['mariadb'] = false;
        $this->assertNotFalse( $db->route() );
        $this->assertSame( array( 'position', 'SHOW REPLICA STATUS' ), $db->asked, 'MySQL without a name: one statement, as before' );
    }
}
