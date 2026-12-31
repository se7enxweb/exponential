<?php
/**
 * The PostgreSQL DFS cluster backend without a database: SQLSTATE mapping and the retry of _protect(), the DSN,
 * LIKE and wildcard building, name trunks, the method for method parity with the MySQLi backend, the schema file,
 * the gateway selection and the earlier class name. The parts that need a server are in
 * expDFSPostgresqlBackendIntegrationTest.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expDFSFileHandlerPostgresqlBackendTest extends ezpTestCase
{
    /** @return string the root of the installation */
    private static function root()
    {
        return dirname( __DIR__, 6 );
    }

    public function testRetryableSqlStates()
    {
        foreach ( array( '40P01', '55P03', '40001' ) as $state )
            $this->assertTrue( expDFSFileHandlerPostgresqlBackend::isRetryableSqlState( $state ), $state );
        // MySQL's numbers, a unique violation, a missing table and nothing are not
        foreach ( array( '1205', '1213', '23505', '42P01', '', null ) as $state )
            $this->assertFalse( expDFSFileHandlerPostgresqlBackend::isRetryableSqlState( $state ), var_export( $state, true ) );
    }

    public function testSqlStateOfAnException()
    {
        $e = new PDOException( 'deadlock detected' );
        $e->errorInfo = array( '40P01', 7, 'deadlock detected' );
        $this->assertSame( '40P01', expDFSFileHandlerPostgresqlBackend::sqlStateOf( $e ) );
        $this->assertSame( '', expDFSFileHandlerPostgresqlBackend::sqlStateOf( new RuntimeException( 'x', 5 ) ) );
    }

    public function testConnectionLost()
    {
        $lost = function ( $state, $message )
        {
            $e = new PDOException( $message );
            $e->errorInfo = array( $state, 7, $message );
            return $e;
        };
        $this->assertTrue( expDFSFileHandlerPostgresqlBackend::isConnectionLost( $lost( 'HY000', 'SQLSTATE[HY000]: General error: 7 no connection to the server' ) ) );
        $this->assertTrue( expDFSFileHandlerPostgresqlBackend::isConnectionLost( $lost( 'HY000', 'SQLSTATE[HY000]: General error: 7 server closed the connection unexpectedly' ) ) );
        $this->assertTrue( expDFSFileHandlerPostgresqlBackend::isConnectionLost( $lost( '08006', 'connection failure' ) ) );
        $this->assertTrue( expDFSFileHandlerPostgresqlBackend::isConnectionLost( $lost( '57P01', 'terminating connection due to administrator command' ) ) );
        // a deadlock, a missing table, a syntax error and anything but a PDOException are not
        $this->assertFalse( expDFSFileHandlerPostgresqlBackend::isConnectionLost( $lost( '40P01', 'deadlock detected' ) ) );
        $this->assertFalse( expDFSFileHandlerPostgresqlBackend::isConnectionLost( $lost( '42P01', 'relation "ezdfsfile" does not exist' ) ) );
        $this->assertFalse( expDFSFileHandlerPostgresqlBackend::isConnectionLost( $lost( '42601', 'syntax error' ) ) );
        $this->assertFalse( expDFSFileHandlerPostgresqlBackend::isConnectionLost( new RuntimeException( 'no connection to the server' ) ) );
    }

    /**
     * A statement on a connection the server ended (a persistent worker kept it) opens it again and runs once more;
     * inside a transaction it fails as before; a connection that cannot be opened again is tried once, and once more after a pause.
     */
    public function testALostConnectionIsOpenedAgain()
    {
        if ( !in_array( 'sqlite', PDO::getAvailableDrivers(), true ) )
            $this->markTestSkipped( 'pdo_sqlite stands in for the server' );

        $probe = new expDFSPostgresqlLostConnectionProbe( 1 );
        $this->assertInstanceOf( 'PDOStatement', $probe->select( 'SELECT name FROM ezdfsfile_cache' ) );
        $this->assertSame( 1, $probe->connects );
        $this->assertSame( array( 'SELECT name FROM ezdfsfile_cache' ), $probe->ranOnTheNewConnection() );
        $this->assertNull( $probe->lastSqlState() );

        // in a transaction: no second try, the transaction fails (and _protect() runs it again)
        $probe = new expDFSPostgresqlLostConnectionProbe( 1 );
        $probe->inTransaction();
        $this->assertFalse( $probe->select( 'SELECT 1' ) );
        $this->assertSame( 0, $probe->connects );
        $this->assertSame( 'HY000', $probe->lastSqlState() );

        // the server is away: one try to open it again, then every statement fails at once
        $probe = new expDFSPostgresqlLostConnectionProbe( 1, false );
        $this->assertFalse( $probe->select( 'SELECT 1' ) );
        $this->assertFalse( $probe->select( 'SELECT 2' ) );
        $this->assertSame( 1, $probe->connects );
        $this->assertSame( '08003', $probe->lastSqlState() );

        // it is back: tried again after the pause, not before
        $probe->reconnects = true;
        $probe->secondsPass( 25 );
        $this->assertFalse( $probe->select( 'SELECT 3' ) );
        $this->assertSame( 1, $probe->connects );
        $probe->secondsPass( 5 );
        $this->assertInstanceOf( 'PDOStatement', $probe->select( 'SELECT name FROM ezdfsfile_cache' ) );
        $this->assertSame( 2, $probe->connects );

        // a BEGIN on the lost connection: opened again, and the transaction counted once
        $probe = new expDFSPostgresqlLostConnectionProbe( 0 );
        $probe->loseConnection();
        $probe->begin();
        $this->assertSame( 1, $probe->connects );
        $this->assertSame( 1, $probe->transactions() );
    }

    public function testDsn()
    {
        $this->assertSame( 'pgsql:host=db.example;port=5433;dbname=cluster;connect_timeout=10',
            expDFSFileHandlerPostgresqlBackend::buildDsn( array( 'host' => 'db.example', 'port' => '5433', 'socket' => '', 'dbname' => 'cluster', 'connect_timeout' => 10 ) ) );
        // an empty port is PostgreSQL's, a socket directory replaces the host, ; cannot inject a parameter
        $this->assertSame( 'pgsql:host=/run/postgresql;port=5432;dbname=clusterx',
            expDFSFileHandlerPostgresqlBackend::buildDsn( array( 'host' => 'localhost', 'port' => null, 'socket' => '/run/postgresql', 'dbname' => 'cluster;x' ) ) );
        // DBODBCDriver: PDO_ODBC with psqlODBC, for a site on PostgreSQL over ODBC
        $this->assertSame( 'odbc:Driver={PostgreSQL Unicode};Server=db.example;Port=5433;Database=cluster',
            expDFSFileHandlerPostgresqlBackend::buildDsn( array( 'host' => 'db.example', 'port' => '5433', 'socket' => '', 'dbname' => 'cluster;', 'connect_timeout' => 10,
                                                                 'odbc_driver' => 'PostgreSQL Unicode' ) ) );
        $this->assertArrayNotHasKey( PDO::ATTR_EMULATE_PREPARES, expDFSFileHandlerPostgresqlBackend::connectionOptions( false, true ) );
        $this->assertTrue( expDFSFileHandlerPostgresqlBackend::connectionOptions( true )[PDO::ATTR_EMULATE_PREPARES] );
        $this->assertTrue( expDFSFileHandlerPostgresqlBackend::connectionOptions( true )[PDO::ATTR_PERSISTENT] );
        require_once dirname( __DIR__, 6 ) . '/kernel/clustering/gateway.php';
        require_once dirname( __DIR__, 6 ) . '/kernel/clustering/dfspostgresql.php';
        $this->assertSame( 'pgsql:host=h;port=5432;dbname=d;connect_timeout=10', expDfsPostgresqlClusterGateway::dsn( 'h', null, 'd' ) );
        $this->assertSame( 'odbc:Driver={PostgreSQL Unicode(x64)};Server=h;Port=6432;Database=d', expDfsPostgresqlClusterGateway::dsn( 'h', 6432, 'd', 'PostgreSQL Unicode(x64)' ) );
    }

    public function testClientEncoding()
    {
        $this->assertSame( 'UTF8', expDFSFileHandlerPostgresqlBackend::clientEncoding( 'utf-8' ) );
        $this->assertSame( 'UTF8', expDFSFileHandlerPostgresqlBackend::clientEncoding( 'UTF8' ) );
        $this->assertSame( 'UTF8', expDFSFileHandlerPostgresqlBackend::clientEncoding( '' ) );
        // nothing but letters, digits and _ reaches the SET statement
        $this->assertSame( 'LATIN1DROP', expDFSFileHandlerPostgresqlBackend::clientEncoding( "latin1'; DROP" ) );
    }

    public function testLikePatterns()
    {
        $this->assertSame( 'var/site/cache/a\\_b%', expDFSFileHandlerPostgresqlBackend::likePattern( 'var/site/cache/a_b%' ) );
        $this->assertSame( 'var/100\\%\\_x%', expDFSFileHandlerPostgresqlBackend::likePrefix( 'var/100%_x' ) );
    }

    public function testWildcardToRegex()
    {
        $this->assertSame( '^var/(a|b)\\.txt$', expDFSFileHandlerPostgresqlBackend::wildcardToRegex( 'var/{a,b}.txt' ) );
        $this->assertSame( '^var/.\\..*$', expDFSFileHandlerPostgresqlBackend::wildcardToRegex( 'var/?.*' ) );
        // a comma outside braces and other specials are literals; an unclosed brace is closed
        $this->assertSame( '^a,b\\+\\(\\)\\}$', expDFSFileHandlerPostgresqlBackend::wildcardToRegex( 'a,b+()}' ) );
        $this->assertSame( '^(x|y)$', expDFSFileHandlerPostgresqlBackend::wildcardToRegex( '{x,y' ) );
    }

    public function testNameTrunkOfViewCache()
    {
        $this->assertSame( 'var/site/cache/content/site/1/2-',
            expDFSFileHandlerPostgresqlBackend::nameTrunk( 'var/site/cache/content/site/1/2-abcdef.cache', 'viewcache' ) );
        $this->assertSame( 'var/storage/a.png', expDFSFileHandlerPostgresqlBackend::nameTrunk( 'var/storage/a.png', 'image' ) );
    }

    /**
     * Every public method of the MySQLi backend exists in the PostgreSQL backend, with as many parameters and the
     * same number of required ones: eZDFSFileHandler can use either.
     */
    public function testMethodParityWithTheMySQLiBackend()
    {
        $mysql = new ReflectionClass( 'eZDFSFileHandlerMySQLiBackend' );
        $pgsql = new ReflectionClass( 'expDFSFileHandlerPostgresqlBackend' );
        foreach ( $mysql->getMethods( ReflectionMethod::IS_PUBLIC ) as $method )
        {
            $name = $method->getName();
            $this->assertTrue( $pgsql->hasMethod( $name ), "missing $name" );
            $other = $pgsql->getMethod( $name );
            $this->assertTrue( $other->isPublic(), "$name is not public" );
            $this->assertGreaterThanOrEqual( $method->getNumberOfParameters(), $other->getNumberOfParameters(), $name );
            $this->assertSame( $method->getNumberOfRequiredParameters(), $other->getNumberOfRequiredParameters(), $name );
        }
        foreach ( array( 'eZClusterEventNotifier', 'expDFSFileHandlerDBBackendInterface' ) as $interface )
        {
            $this->assertTrue( $pgsql->implementsInterface( $interface ), "PostgreSQL: $interface" );
            $this->assertTrue( $mysql->implementsInterface( $interface ), "MySQLi: $interface" );
        }
    }

    public function testNoPgFunctionsAndNoMysqlErrorNumbers()
    {
        // the code only: the comments name the MySQL numbers on purpose
        $source = '';
        foreach ( token_get_all( file_get_contents( self::root() . '/kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php' ) ) as $token )
        {
            if ( !is_array( $token ) || !in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) )
                $source .= is_array( $token ) ? $token[1] : $token;
        }
        $this->assertDoesNotMatchRegularExpression( '/\bpg_[a-z_]+\s*\(/', $source );
        $this->assertDoesNotMatchRegularExpression( '/\b(1205|1213|1062)\b/', $source );
        $this->assertStringContainsString( 'ON CONFLICT (name_hash) DO UPDATE', $source );
        $this->assertStringContainsString( 'FOR UPDATE SKIP LOCKED', $source );
        $this->assertStringContainsString( 'lock_timeout', $source );
    }

    /**
     * _protect() runs the callback again after a deadlock, and gives up after DBExecuteRetries tries.
     */
    public function testProtectRetriesADeadlock()
    {
        $probe = new expDFSPostgresqlProtectProbe( 3 );
        $this->assertSame( 'done', $probe->run( 1 ) );
        $this->assertSame( 2, $probe->calls );
        $this->assertSame( 1, $probe->rollbacks );
        $this->assertSame( 1, $probe->commits );

        $probe = new expDFSPostgresqlProtectProbe( 3 );
        $this->assertFalse( $probe->run( 10 ) );
        $this->assertSame( 3, $probe->calls );
        $this->assertSame( 0, $probe->commits );
    }

    public function testCacheSynchronousCommitSetting()
    {
        $this->assertSame( 'local', expDFSFileHandlerPostgresqlBackend::cacheSynchronousCommit( null ) );
        $this->assertSame( 'local', expDFSFileHandlerPostgresqlBackend::cacheSynchronousCommit( '' ) );
        $this->assertSame( 'off', expDFSFileHandlerPostgresqlBackend::cacheSynchronousCommit( ' OFF ' ) );
        $this->assertSame( 'remote_write', expDFSFileHandlerPostgresqlBackend::cacheSynchronousCommit( 'remote_write' ) );
        $this->assertSame( 'on', expDFSFileHandlerPostgresqlBackend::cacheSynchronousCommit( 'on' ) );
        $this->assertSame( '', expDFSFileHandlerPostgresqlBackend::cacheSynchronousCommit( 'inherit' ) );
        // anything else is the default: nothing but a known level reaches the SET statement
        $this->assertSame( 'local', expDFSFileHandlerPostgresqlBackend::cacheSynchronousCommit( "off; DROP TABLE ezdfsfile" ) );
    }

    /**
     * A cache write outside a transaction gets a transaction of its own that commits with synchronous_commit =
     * local; a storage write runs on its own as before.
     */
    public function testCacheWriteOutsideATransactionCommitsLocally()
    {
        $probe = $this->commitProbe();
        $this->assertNotFalse( $probe->write( 'ezdfsfile_cache', "INSERT INTO ezdfsfile_cache VALUES (1)" ) );
        $this->assertSame( array( 'SET LOCAL synchronous_commit = local', 'INSERT INTO ezdfsfile_cache VALUES (1)' ), $probe->statements );
        $this->assertSame( array( 'begin', 'commit' ), $probe->connection );

        $probe = $this->commitProbe();
        $this->assertNotFalse( $probe->write( 'ezdfsfile', "INSERT INTO ezdfsfile VALUES (1)" ) );
        $this->assertSame( array( 'INSERT INTO ezdfsfile VALUES (1)' ), $probe->statements );
        $this->assertSame( array(), $probe->connection );
    }

    /**
     * A transaction that writes the storage table commits with the server's setting, whichever table it wrote
     * first; the SET is made once per transaction.
     */
    public function testATransactionThatWritesStorageStaysSynchronous()
    {
        $probe = $this->commitProbe();
        $probe->setLocalCommitSupported( true );
        $probe->inTransaction( function ( $probe ) {
            $probe->write( 'ezdfsfile_cache', 'C1' );
            $probe->write( 'ezdfsfile_cache', 'C2' );
            $probe->write( 'ezdfsfile', 'S1' );
            $probe->write( 'ezdfsfile_cache', 'C3' );
        } );
        $this->assertSame( array( 'SET LOCAL synchronous_commit = local', 'C1', 'C2', 'SET LOCAL synchronous_commit TO DEFAULT', 'S1', 'C3' ),
                           $probe->statements );
        $this->assertSame( array( 'begin', 'commit' ), $probe->connection );

        $probe = $this->commitProbe();
        $probe->setLocalCommitSupported( true );
        $probe->inTransaction( function ( $probe ) {
            $probe->write( 'ezdfsfile', 'S1' );
            $probe->write( 'ezdfsfile_cache', 'C1' );
        } );
        $this->assertSame( array( 'S1', 'C1' ), $probe->statements );

        // the next transaction starts afresh
        $probe->statements = array();
        $probe->inTransaction( function ( $probe ) {
            $probe->write( 'ezdfsfile_cache', 'C2' );
        } );
        $this->assertSame( array( 'SET LOCAL synchronous_commit = local', 'C2' ), $probe->statements );
    }

    /**
     * inherit, and a cache table that is the storage table, leave the commit alone.
     */
    public function testInheritAndOneTableLeaveTheCommitAlone()
    {
        $probe = $this->commitProbe( '' );
        $probe->setLocalCommitSupported( true );
        $probe->write( 'ezdfsfile_cache', 'C1' );
        $probe->inTransaction( function ( $probe ) {
            $probe->write( 'ezdfsfile_cache', 'C2' );
        } );
        $this->assertSame( array( 'C1', 'C2' ), $probe->statements );
        $this->assertSame( array( 'begin', 'commit' ), $probe->connection );

        $probe = $this->commitProbe( 'local', 'ezdfsfile' );
        $probe->write( 'ezdfsfile', 'S1' );
        $this->assertSame( array( 'S1' ), $probe->statements );
        $this->assertSame( array(), $probe->connection );
    }

    /**
     * Inside a transaction of the caller nothing is relaxed until a cache write of the connection found that the
     * server takes the SET (a refused statement would abort the caller's transaction).
     */
    public function testNoSetInsideATransactionUntilTheServerIsKnown()
    {
        $probe = $this->commitProbe();
        $probe->inTransaction( function ( $probe ) {
            $probe->write( 'ezdfsfile_cache', 'C1' );
        } );
        $probe->write( 'ezdfsfile_cache', 'C2' );
        $probe->inTransaction( function ( $probe ) {
            $probe->write( 'ezdfsfile_cache', 'C3' );
        } );
        $this->assertSame( array( 'C1', 'SET LOCAL synchronous_commit = local', 'C2', 'SET LOCAL synchronous_commit = local', 'C3' ),
                           $probe->statements );
    }

    /**
     * A server that refuses SET LOCAL synchronous_commit (CockroachDB, Spanner's PGAdapter): the write runs on its
     * own, and the connection does not ask again.
     */
    public function testAServerThatRefusesTheSetGetsPlainWrites()
    {
        $probe = $this->commitProbe();
        $probe->failOn = 'SET LOCAL synchronous_commit = local';
        $this->assertNotFalse( $probe->write( 'ezdfsfile_cache', 'C1' ) );
        $this->assertNotFalse( $probe->write( 'ezdfsfile_cache', 'C2' ) );
        $probe->inTransaction( function ( $probe ) {
            $probe->write( 'ezdfsfile_cache', 'C3' );
        } );
        $this->assertSame( array( 'SET LOCAL synchronous_commit = local', 'C1', 'C2', 'C3' ), $probe->statements );
        $this->assertSame( array( 'begin', 'rollback', 'begin', 'commit' ), $probe->connection );
    }

    /**
     * A failed cache write rolls its own transaction back and keeps the SQLSTATE for the caller (the cache
     * generation answers 'ko' on a lock timeout).
     */
    public function testAFailedCacheWriteRollsBackAndKeepsItsSqlState()
    {
        $probe = $this->commitProbe();
        $probe->failOn = 'C1';
        $this->assertFalse( $probe->write( 'ezdfsfile_cache', 'C1' ) );
        $this->assertSame( array( 'begin', 'rollback' ), $probe->connection );
        $this->assertSame( '55P03', $probe->lastSqlState() );
    }

    /**
     * @param string $level DBCacheSynchronousCommit as read by cacheSynchronousCommit()
     * @param string $cacheTable
     * @return expDFSPostgresqlCacheCommitProbe
     */
    private function commitProbe( $level = 'local', $cacheTable = 'ezdfsfile_cache' )
    {
        $probe = new expDFSPostgresqlCacheCommitProbe( $level, $cacheTable );
        $db = $this->createStub( PDO::class );
        $db->method( 'beginTransaction' )->willReturnCallback( function () use ( $probe ) {
            $probe->connection[] = 'begin';
            return true;
        } );
        $db->method( 'commit' )->willReturnCallback( function () use ( $probe ) {
            $probe->connection[] = 'commit';
            return true;
        } );
        $db->method( 'rollBack' )->willReturnCallback( function () use ( $probe ) {
            $probe->connection[] = 'rollback';
            return true;
        } );
        $db->method( 'inTransaction' )->willReturn( true );
        $probe->db = $db;
        $probe->statement = $this->createStub( PDOStatement::class );
        return $probe;
    }

    public function testSchemaFiles()
    {
        $schema = file_get_contents( self::root() . '/kernel/sql/postgresql/cluster_dfs_schema.sql' );
        foreach ( array( 'ezdfsfile', 'ezdfsfile_cache' ) as $table )
            $this->assertMatchesRegularExpression( "/CREATE TABLE $table \\(/", $schema );
        $this->assertSame( 4, preg_match_all( '/^\s+(size|mtime) bigint NOT NULL/m', $schema ) );
        $this->assertStringContainsString( 'text_pattern_ops', $schema );
        $this->assertDoesNotMatchRegularExpression( '/\binteger\b/', $schema );
        $upgrade = file_get_contents( self::root() . '/kernel/sql/postgresql/cluster_dfs_schema_upgrade.sql' );
        $this->assertStringContainsString( 'ALTER COLUMN mtime TYPE bigint', $upgrade );
    }

    public function testGatewaySelection()
    {
        $root = self::root();
        // index_cluster.php loads kernel/clustering/<CLUSTER_STORAGE_BACKEND>.php
        $this->assertStringContainsString( '"kernel/clustering/" . CLUSTER_STORAGE_BACKEND . ".php"', file_get_contents( "$root/index_cluster.php" ) );
        $gateway = file_get_contents( "$root/kernel/clustering/dfspostgresql.php" );
        $this->assertStringContainsString( 'class expDfsPostgresqlClusterGateway extends ezpClusterGateway', $gateway );
        $this->assertStringContainsString( 'protected $port = 5432;', $gateway );
        $this->assertStringContainsString( "setGatewayClass( 'expDfsPostgresqlClusterGateway' )", $gateway );
        $this->assertDoesNotMatchRegularExpression( '/\bpg_[a-z_]+\s*\(/', $gateway );
        $this->assertStringContainsString( "dfspostgresql.php", file_get_contents( "$root/kernel/clustering/dfspostgres.php" ) );
    }

    /**
     * The gateway's connection is persistent exactly when config.cluster.php defines CLUSTER_PERSISTENT_CONNECTION
     * true (index_cluster.php defaults it to false), and errors stay exceptions either way.
     */
    public function testGatewayPersistentConnection()
    {
        $root = self::root();
        if ( !class_exists( 'ezpClusterGateway', false ) )
            require_once "$root/kernel/clustering/gateway.php";
        require_once "$root/kernel/clustering/dfspostgresql.php";

        foreach ( array( false, true ) as $persistent )
        {
            $options = expDfsPostgresqlClusterGateway::connectionOptions( $persistent );
            $this->assertSame( $persistent, $options[PDO::ATTR_PERSISTENT] );
            $this->assertSame( PDO::ERRMODE_EXCEPTION, $options[PDO::ATTR_ERRMODE] );
            $this->assertTrue( $options[PDO::ATTR_STRINGIFY_FETCHES] );
        }
        $this->assertFalse( expDfsPostgresqlClusterGateway::connectionOptions( null )[PDO::ATTR_PERSISTENT] );

        $gateway = file_get_contents( "$root/kernel/clustering/dfspostgresql.php" );
        $this->assertStringContainsString( "self::connectionOptions( defined( 'CLUSTER_PERSISTENT_CONNECTION' ) && constant( 'CLUSTER_PERSISTENT_CONNECTION' ) )", $gateway );
        $this->assertStringContainsString( "define( 'CLUSTER_PERSISTENT_CONNECTION', false )", file_get_contents( "$root/index_cluster.php" ) );
    }

    /**
     * The earlier name maps to the kernel class in the kernel autoload (an installed ezpostgresqlcluster extension
     * still comes first, as extension classes do).
     */
    public function testEarlierClassName()
    {
        $classes = require self::root() . '/autoload/ezp_kernel.php';
        $this->assertSame( 'kernel/private/classes/clusterfilehandlers/dfsbackends/ezdfsfilehandlerpostgresqlbackend.php', $classes['eZDFSFileHandlerPostgresqlBackend'] );
        $this->assertSame( 'kernel/private/classes/clusterfilehandlers/dfsbackends/postgresql.php', $classes['expDFSFileHandlerPostgresqlBackend'] );
        $this->assertStringContainsString( 'class eZDFSFileHandlerPostgresqlBackend extends expDFSFileHandlerPostgresqlBackend',
            file_get_contents( self::root() . '/' . $classes['eZDFSFileHandlerPostgresqlBackend'] ) );
    }
}

/**
 * The transaction handling of the PostgreSQL backend without a connection: a callback that hits a deadlock on its
 * first $failures runs.
 */
class expDFSPostgresqlProtectProbe extends expDFSFileHandlerPostgresqlBackend
{
    public $calls = 0;
    public $commits = 0;
    public $rollbacks = 0;
    private $failures = 0;

    public function __construct( $maxTries )
    {
        self::$dbparams = array( 'max_execute_tries' => $maxTries, 'sql_output' => false, 'cache_generation_timeout' => 60 );
    }

    public function run( $failures )
    {
        $this->failures = $failures;
        return $this->_protect( array( $this, 'work' ), 'probe' );
    }

    public function work()
    {
        ++$this->calls;
        if ( $this->calls <= $this->failures )
        {
            $e = new PDOException( 'deadlock detected' );
            $e->errorInfo = array( '40P01', 7, 'deadlock detected' );
            $this->recordError( $e );
            return false;
        }
        return 'done';
    }

    protected function _begin( $fname = false )
    {
        $this->transactionCount++;
    }

    protected function _commit( $fname = false )
    {
        $this->transactionCount--;
        ++$this->commits;
        return true;
    }

    protected function _rollback( $fname = false )
    {
        $this->transactionCount--;
        ++$this->rollbacks;
    }

    protected function retryPause( $try )
    {
    }
}

/**
 * The commit level of cache writes without a connection: _query() records the statements, the connection mock
 * records BEGIN, COMMIT and ROLLBACK.
 */
class expDFSPostgresqlCacheCommitProbe extends expDFSFileHandlerPostgresqlBackend
{
    public $statements = array();
    public $connection = array();
    public $statement;
    public $failOn = null;

    public function __construct( $level, $cacheTable )
    {
        self::$dbparams = array( 'max_execute_tries' => 1, 'sql_output' => false, 'cache_generation_timeout' => 60,
                                 'cache_synchronous_commit' => $level );
        $this->metaDataTable = 'ezdfsfile';
        $this->metaDataTableCache = $cacheTable;
    }

    public function write( $table, $query )
    {
        return $this->_write( $table, $query, 'probe' );
    }

    public function setLocalCommitSupported( $supported )
    {
        $this->localCommitSupported = $supported;
    }

    public function inTransaction( callable $work )
    {
        $this->_begin( 'probe' );
        $work( $this );
        return $this->_commit( 'probe' );
    }

    protected function _query( $query, $fname = false, $reportError = true, array $params = array() )
    {
        $this->statements[] = $query;
        if ( $query === $this->failOn )
        {
            $e = new PDOException( 'lock timeout' );
            $e->errorInfo = array( '55P03', 7, 'canceling statement due to lock timeout' );
            $this->recordError( $e );
            return false;
        }
        return $this->statement;
    }
}

/**
 * The PostgreSQL backend on a connection that is lost after $lost statements; pdo_sqlite stands in for the server.
 */
class expDFSPostgresqlLostConnectionProbe extends expDFSFileHandlerPostgresqlBackend
{
    public $connects = 0;
    public $reconnects;

    /** As if the last failed attempt to connect were $seconds longer ago */
    public function secondsPass( $seconds )
    {
        $this->reconnectFailed -= $seconds;
    }

    public function __construct( $lost, $reconnects = true )
    {
        self::$dbparams = array( 'max_execute_tries' => 3, 'sql_output' => false, 'cache_generation_timeout' => 60 );
        $this->db = new expDFSPostgresqlLosingPdo( $lost );
        $this->reconnects = $reconnects;
    }

    public function _connect()
    {
        ++$this->connects;
        $this->db = null;
        if ( !$this->reconnects )
            throw new eZClusterHandlerDBNoConnectionException( 'pgsql:host=probe', 'probe', '', 'Connection refused' );
        $this->db = new expDFSPostgresqlLosingPdo( 0 );
        $this->transactionCount = 0;
        $this->transactionFailed = false;
    }

    public function select( $sql )
    {
        return $this->_query( $sql, 'probe', false );
    }

    public function inTransaction()
    {
        $this->transactionCount = 1;
    }

    public function loseConnection()
    {
        $this->db = null;
    }

    public function begin()
    {
        $this->_begin( 'probe' );
    }

    public function transactions()
    {
        return $this->transactionCount;
    }

    public function lastSqlState()
    {
        return $this->lastError === null ? null : $this->lastError[0];
    }

    public function ranOnTheNewConnection()
    {
        return $this->db->ran;
    }
}

/**
 * A connection whose first $lost statements fail as libpq fails them on a connection the server ended.
 */
class expDFSPostgresqlLosingPdo extends PDO
{
    public $ran = array();
    private $lost;

    public function __construct( $lost )
    {
        parent::__construct( 'sqlite::memory:' );
        $this->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
        $this->lost = $lost;
    }

    #[\ReturnTypeWillChange]
    public function query( $query, $fetchMode = null, ...$fetchModeArgs )
    {
        if ( $this->lost > 0 )
        {
            --$this->lost;
            $e = new PDOException( 'SQLSTATE[HY000]: General error: 7 no connection to the server' );
            $e->errorInfo = array( 'HY000', 7, 'no connection to the server' );
            throw $e;
        }
        $this->ran[] = $query;
        return parent::query( 'SELECT 1' );
    }
}
