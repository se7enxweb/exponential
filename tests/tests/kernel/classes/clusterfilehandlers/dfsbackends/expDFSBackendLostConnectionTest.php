<?php
/**
 * The DFS cluster backends for MySQL, SQL Server and Oracle on a connection the server ended: opened again, and the
 * statement run once more, but never a part of a transaction, whose earlier work is lost with the connection.
 *
 * SQL Server and Oracle run without a server (the probes below stand in for it). MySQL runs against a real one, whose
 * connections the test ends with KILL: EXP_TEST_MYCLUSTER_DSN=mysql://<user>[:<password>]@<host>[:<port>], skipped
 * without it. PostgreSQL has its own test (expDFSFileHandlerPostgresqlBackendTest::testALostConnectionIsOpenedAgain).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expDFSBackendLostConnectionTest extends ezpTestCase
{
    /** @return array[] the probe classes of the engines that need no server */
    public static function engines()
    {
        return array( 'SQL Server' => array( 'expDFSSQLServerLostConnectionProbe' ), 'Oracle' => array( 'expDFSOracleLostConnectionProbe' ) );
    }

    public function testWhichErrorsMeanALostConnection()
    {
        foreach ( array( 2006, '2013', 2055, 4031, 1053, 1927 ) as $errno )
            $this->assertTrue( expDFSMySQLiLostConnectionProbe::lost( $errno ), "MySQL $errno" );
        foreach ( array( 0, '', null, 1062, 1146, 1205, 1213 ) as $errno )
            $this->assertFalse( expDFSMySQLiLostConnectionProbe::lost( $errno ), 'MySQL ' . var_export( $errno, true ) );

        foreach ( array( 28, '3113', 3114, 3135, 1012, 2396, 12571 ) as $code )
            $this->assertTrue( expDFSFileHandlerOracleBackend::isConnectionLost( $code ), "ORA-$code" );
        foreach ( array( 0, '', null, 1, 54, 60, 942, 8177, 30006 ) as $code )
            $this->assertFalse( expDFSFileHandlerOracleBackend::isConnectionLost( $code ), 'ORA-' . var_export( $code, true ) );

        $this->assertTrue( expDFSFileHandlerSQLServerBackend::isConnectionLost( array( 'number' => 10054, 'state' => '08S01', 'message' => 'x' ) ) );
        $this->assertTrue( expDFSFileHandlerSQLServerBackend::isConnectionLost( array( 'number' => null, 'state' => '08S01', 'message' => 'x' ) ) );
        foreach ( array( array( 'number' => 1205, 'state' => '40001', 'message' => 'x' ), array( 'number' => 208, 'state' => '42S02', 'message' => 'x' ), false, null ) as $error )
            $this->assertFalse( expDFSFileHandlerSQLServerBackend::isConnectionLost( $error ), var_export( $error, true ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testAStatementRunsOnceMoreOnANewConnection( $class )
    {
        $probe = new $class( 1 );
        $this->assertNotFalse( $probe->ask( 'SELECT 1' ) );
        $this->assertSame( 1, $probe->connects );
        $this->assertSame( array( 'SELECT 1' ), $probe->ran() );
        $this->assertNull( $probe->error(), 'the failure of the first try is not left behind' );

        // the server is away: one try to open the connection again, then every statement fails at once
        $probe = new $class( 1, false );
        $this->assertFalse( $probe->ask( 'SELECT 1' ) );
        $this->assertFalse( $probe->ask( 'SELECT 2' ) );
        $this->assertSame( 1, $probe->connects );

        // it is back: tried again after the pause, not before
        $probe->reconnects = true;
        $probe->secondsPass( 25 );
        $this->assertFalse( $probe->ask( 'SELECT 3' ) );
        $this->assertSame( 1, $probe->connects );
        $probe->secondsPass( 5 );
        $this->assertNotFalse( $probe->ask( 'SELECT 4' ) );
        $this->assertSame( 2, $probe->connects );
        $this->assertSame( array( 'SELECT 4' ), $probe->ran() );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testATransactionThatDidNothingYetStartsOnANewConnection( $class )
    {
        $probe = new $class( 1 );
        $this->assertTrue( $probe->transaction( array( 'UPDATE a', 'UPDATE b' ) ) );
        $this->assertSame( 1, $probe->connects );
        $this->assertSame( array( 'UPDATE a', 'UPDATE b' ), $probe->ran() );
        $this->assertSame( 0, $probe->transactions() );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testATransactionCutInTheMiddleFailsAndTheNextOneWorks( $class )
    {
        $probe = new $class( 0 );
        $this->assertNotTrue( $probe->transaction( array( 'UPDATE a', '--lose', 'UPDATE b' ) ) );
        $this->assertSame( 0, $probe->connects, 'UPDATE b must not run alone on a new connection' );
        $this->assertSame( array( 'UPDATE a' ), $probe->ran() );
        $this->assertSame( 0, $probe->transactions() );

        $this->assertTrue( $probe->transaction( array( 'UPDATE a', 'UPDATE b' ) ) );
        $this->assertSame( 1, $probe->connects );
        $this->assertSame( array( 'UPDATE a', 'UPDATE b' ), $probe->ran() );
    }

    /** @group cluster-live */
    #[\PHPUnit\Framework\Attributes\Group('cluster-live')]
    public function testMySQL()
    {
        $dsn = trim( (string)getenv( 'EXP_TEST_MYCLUSTER_DSN' ) );
        if ( $dsn === '' || !extension_loaded( 'mysqli' ) )
            $this->markTestSkipped( 'needs mysqli and EXP_TEST_MYCLUSTER_DSN (mysql://user[:password]@host[:port])' );
        $url = parse_url( $dsn );
        $server = array( $url['host'], isset( $url['user'] ) ? rawurldecode( $url['user'] ) : 'root', isset( $url['pass'] ) ? rawurldecode( $url['pass'] ) : '',
                         isset( $url['port'] ) ? (int)$url['port'] : 3306 );
        $admin = mysqli_connect( $server[0], $server[1], $server[2], '', $server[3] );
        $database = 'exp_test_lost_' . getmypid() . '_' . bin2hex( random_bytes( 3 ) );
        mysqli_query( $admin, "CREATE DATABASE $database" );
        try
        {
            mysqli_query( $admin, "CREATE TABLE $database.t ( n INT PRIMARY KEY ) ENGINE=InnoDB" );
            $rows = function () use ( $admin, $database )
            {
                return array_map( 'intval', array_column( mysqli_fetch_all( mysqli_query( $admin, "SELECT n FROM $database.t ORDER BY n" ), MYSQLI_ASSOC ), 'n' ) );
            };
            $probe = new expDFSMySQLiLostConnectionProbe( $server, $database );

            // outside a transaction: the statement runs on a new connection
            $probe->killedBy( $admin );
            $this->assertNotFalse( $probe->ask( 'INSERT INTO t VALUES ( 1 )' ) );
            $this->assertSame( array( 1 ), $rows() );
            $this->assertSame( 1, $probe->connects );

            // a transaction on a lost connection: BEGIN opens it again
            $probe->killedBy( $admin );
            $this->assertTrue( $probe->transaction( array( 'INSERT INTO t VALUES ( 2 )', 'INSERT INTO t VALUES ( 3 )' ) ) );
            $this->assertSame( array( 1, 2, 3 ), $rows() );
            $this->assertSame( 2, $probe->connects );

            // cut in the middle: nothing of it stays, and it does not succeed
            $this->assertNotTrue( $probe->transaction( array( 'INSERT INTO t VALUES ( 4 )', $admin, 'INSERT INTO t VALUES ( 5 )' ) ) );
            $this->assertSame( array( 1, 2, 3 ), $rows() );
            $this->assertSame( 0, $probe->transactions() );

            // cut before COMMIT: a COMMIT on a new connection would say yes to a transaction that is gone
            $this->assertNotTrue( $probe->transaction( array( 'INSERT INTO t VALUES ( 6 )', $admin ) ) );
            $this->assertSame( array( 1, 2, 3 ), $rows() );
            $this->assertSame( 0, $probe->transactions() );

            // and the handler works again afterwards
            $this->assertTrue( $probe->transaction( array( 'INSERT INTO t VALUES ( 7 )' ) ) );
            $this->assertSame( array( 1, 2, 3, 7 ), $rows() );

            // the server is away: one try to open the connection again, then every statement fails at once
            $before = $probe->connects;
            $probe->away = true;
            $probe->killedBy( $admin );
            $this->assertFalse( $probe->ask( 'SELECT 1' ) );
            $this->assertFalse( $probe->ask( 'SELECT 1' ) );
            $this->assertSame( $before + 1, $probe->connects );

            // it is back: tried again after the pause, not before
            $probe->away = false;
            $probe->secondsPass( 25 );
            $this->assertFalse( $probe->ask( 'SELECT 1' ) );
            $this->assertSame( $before + 1, $probe->connects );
            $probe->secondsPass( 5 );
            $this->assertNotFalse( $probe->ask( 'SELECT 1' ) );
            $this->assertSame( $before + 2, $probe->connects );
        }
        finally
        {
            mysqli_query( $admin, "DROP DATABASE $database" );
            mysqli_close( $admin );
        }
    }
}

/** What the probes have in common: statements and transactions through the protected methods of the backend */
trait expDFSLostConnectionProbe
{
    /** @var int connections opened after the first */
    public $connects = 0;

    public function ask( $sql )
    {
        return $this->_query( $sql, 'probe', false );
    }

    /** As if the last failed attempt to connect were $seconds longer ago */
    public function secondsPass( $seconds )
    {
        $this->reconnectFailed -= $seconds;
    }

    public function transactions()
    {
        return $this->transactionCount;
    }

    /** @return bool|mixed what _protect() returns, false for an exception */
    public function transaction( array $steps )
    {
        try
        {
            return $this->_protect( array( $this, 'steps' ), 'probe', $steps );
        }
        catch ( Exception $e )
        {
            return false;
        }
    }

    public function steps( array $steps )
    {
        foreach ( $steps as $step )
        {
            if ( $step instanceof mysqli )
                $this->killedBy( $step );
            elseif ( $step === '--lose' )
                $this->lose();
            elseif ( $this->_query( $step, 'probe' ) === false )
                return false;
        }
        return true;
    }
}

class expDFSMySQLiLostConnectionProbe extends eZDFSFileHandlerMySQLiBackend
{
    /** isConnectionLost() is not public: every public method of this backend has to exist in the others too */
    public static function lost( $errno )
    {
        return self::isConnectionLost( $errno );
    }

    use expDFSLostConnectionProbe;

    public $away = false;
    private $server;
    private $database;

    public function __construct( array $server, $database )
    {
        self::$dbparams = array( 'max_execute_tries' => 3, 'sql_output' => false, 'cache_generation_timeout' => 60 );
        $this->server = $server;
        $this->database = $database;
        $this->open();
    }

    private function open()
    {
        $this->db = mysqli_connect( $this->server[0], $this->server[1], $this->server[2], $this->database, $this->server[3] );
    }

    public function _connect()
    {
        ++$this->connects;
        if ( $this->away )
            throw new eZClusterHandlerDBNoConnectionException( 'probe', 'probe', '', 'Connection refused' );
        $this->open();
    }

    public function killedBy( mysqli $admin )
    {
        $id = (int)mysqli_thread_id( $this->db );
        mysqli_query( $admin, "KILL $id" );
        for ( $i = 0; $i < 100 && mysqli_num_rows( mysqli_query( $admin, "SELECT 1 FROM information_schema.processlist WHERE id = $id" ) ); ++$i )
            usleep( 20000 );
    }
}

class expDFSSQLServerLostConnectionProbe extends expDFSFileHandlerSQLServerBackend
{
    use expDFSLostConnectionProbe;

    public $reconnects;

    public function __construct( $lost, $reconnects = true )
    {
        self::$dbparams = array( 'max_execute_tries' => 3, 'sql_output' => false, 'cache_generation_timeout' => 60 );
        $this->db = new expDFSLosingTransport( $lost );
        $this->reconnects = $reconnects;
    }

    public function _connect()
    {
        ++$this->connects;
        $this->db = null;
        if ( !$this->reconnects )
            throw new eZClusterHandlerDBNoConnectionException( 'probe', 'probe', '', 'Connection refused' );
        $this->db = new expDFSLosingTransport( 0 );
        $this->transactionCount = 0;
        $this->transactionFailed = false;
        $this->lastError = null;
    }

    public function lose()
    {
        $this->db->lost = PHP_INT_MAX;
    }

    public function ran()
    {
        return array_values( array_filter( $this->db->ran, function ( $sql ) { return strpos( $sql, 'TRANSACTION' ) === false; } ) );
    }

    public function error()
    {
        return $this->lastError;
    }
}

/** A SQL Server connection whose first $lost statements fail as the driver fails them on a connection that is gone */
class expDFSLosingTransport extends expSQLServerTransport
{
    public $ran = array();
    public $lost;

    public function __construct( $lost )
    {
        $this->lost = $lost;
    }

    public function run( $sql, array $params = array() )
    {
        if ( $this->lost > 0 )
        {
            --$this->lost;
            $this->setError( 10054, '08S01', 'TCP Provider: Error code 0x2746' );
            return false;
        }
        $this->ran[] = $sql;
        return array( 'sets' => array( array( array( 'n' => '1' ) ) ), 'affected' => 1 );
    }

    public function name()
    {
        return 'probe';
    }

    public function open( array $config )
    {
        return true;
    }

    public function close()
    {
    }

    public function isOpen()
    {
        return true;
    }

    public function clientVersion()
    {
        return '';
    }
}

class expDFSOracleLostConnectionProbe extends expDFSFileHandlerOracleBackend
{
    use expDFSLostConnectionProbe;

    private $lost;
    public $reconnects;
    private $ran = array();

    public function __construct( $lost, $reconnects = true )
    {
        self::$dbparams = array( 'max_execute_tries' => 3, 'sql_output' => false, 'cache_generation_timeout' => 60 );
        $this->db = true;
        $this->lost = $lost;
        $this->reconnects = $reconnects;
    }

    public function _connect()
    {
        ++$this->connects;
        $this->db = null;
        if ( !$this->reconnects )
            throw new eZClusterHandlerDBNoConnectionException( 'probe', 'probe', '', 'ORA-12541' );
        $this->db = true;
        $this->lost = 0;
        $this->ran = array();
        $this->transactionCount = 0;
        $this->transactionFailed = false;
        $this->lastError = null;
    }

    protected function execute( $query, array $params )
    {
        if ( !$this->db )
            return array( false, false, 0 );
        if ( $this->lost > 0 )
        {
            --$this->lost;
            return array( false, array( 'code' => 3113, 'message' => 'ORA-03113: end-of-file on communication channel' ), 0 );
        }
        $this->ran[] = $query;
        return array( new stdClass(), false, 1 );
    }

    protected function _commit( $fname = false )
    {
        // oci_commit() needs the extension: what the backend decides before it is what counts here
        if ( $this->transactionCount === 1 && !$this->transactionFailed )
        {
            $this->transactionCount = 0;
            return true;
        }
        return parent::_commit( $fname );
    }

    protected function _rollback( $fname = false )
    {
        $this->transactionCount = max( 0, $this->transactionCount - 1 );
        $this->transactionFailed = false;
    }

    public function lose()
    {
        $this->lost = PHP_INT_MAX;
    }

    public function ran()
    {
        return $this->ran;
    }

    public function error()
    {
        return $this->lastError;
    }
}
