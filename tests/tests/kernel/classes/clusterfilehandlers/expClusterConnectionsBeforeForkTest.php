<?php
/**
 * The connections of the cluster file handlers before a process forks: the Velocity warm-up closes them in the parent
 * (also behind expDispatchClusterFileHandler), so that every worker opens its own, and names a handler it cannot close
 * in the server's log. The storage handler here keeps a socket to a server of the test in a static property, as
 * eZDFSFileHandler keeps its database. No database.
 *
 *   php vendor/bin/phpunit tests/tests/kernel/classes/clusterfilehandlers/expClusterConnectionsBeforeForkTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\Command\Kernel\VelocityWarmup;

class expForkTestStorageHandler extends eZFSFileHandler
{
    public static $address;
    public static $backend = null;
    public static $fail = false;

    public function __construct( $filePath = false )
    {
        parent::__construct( $filePath );
        if ( self::$backend === null )
            self::$backend = (object)array( 'db' => stream_socket_client( 'tcp://' . self::$address, $no, $text, 5 ) );
    }

    public function disconnect()
    {
        fclose( self::$backend->db );
        self::$backend = null;
        if ( self::$fail )
            throw new RuntimeException( 'closing failed' );
    }
}

/** Another connection, to see that both sides are closed */
class expForkTestCacheHandler extends eZFSFileHandler
{
    public static $address;
    public static $client = null;

    public function __construct( $filePath = false )
    {
        parent::__construct( $filePath );
        if ( self::$client === null )
            self::$client = stream_socket_client( 'tcp://' . self::$address, $no, $text, 5 );
    }

    public function disconnect()
    {
        fclose( self::$client );
        self::$client = null;
    }
}

/** Keeps a connection and has no way to close it */
class expForkTestKeepingHandler extends eZFSFileHandler
{
    public static $client = null;
}

/** Keeps cache server connections in every way a class can */
class expForkTestCacheServerClient
{
    public static $direct = null;
    public static $list = array();
    public static $instance = null;
    public $client;
}

class expClusterConnectionsBeforeForkTest extends ezpTestCase
{
    private $server;
    private $log;
    private $previousLog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->server = stream_socket_server( 'tcp://127.0.0.1:0' );
        expForkTestStorageHandler::$address = expForkTestCacheHandler::$address = stream_socket_get_name( $this->server, false );
        $this->log = tempnam( sys_get_temp_dir(), 'exp-fork-' );
        $this->previousLog = ini_set( 'error_log', $this->log );
        $this->handlers( 'expForkTestStorageHandler', 'expForkTestCacheHandler' );
    }

    protected function tearDown(): void
    {
        ini_set( 'error_log', (string)$this->previousLog );
        unlink( $this->log );
        expForkTestStorageHandler::$backend = expForkTestCacheHandler::$client = expForkTestKeepingHandler::$client = null;
        expForkTestStorageHandler::$fail = false;
        ezpINIHelper::restoreINISettings();
        expDispatchClusterFileHandler::reset();
        eZClusterFileHandler::resetHandler();
        parent::tearDown();
    }

    private function handlers( $storage, $cache, $handler = 'expDispatchClusterFileHandler' )
    {
        ezpINIHelper::setINISetting( 'file.ini', 'ClusteringSettings', 'FileHandler', $handler );
        ezpINIHelper::setINISetting( 'file.ini', 'DispatchClusteringSettings', 'StorageHandler', $storage );
        ezpINIHelper::setINISetting( 'file.ini', 'DispatchClusteringSettings', 'CacheHandler', $cache );
        expDispatchClusterFileHandler::reset();
        eZClusterFileHandler::resetHandler();
    }

    /** The backend and its handler keep what they read in statics: neither another test's database nor this one stays */
    private function forgetTheSQLiteDatabase()
    {
        foreach ( array( array( 'expDFSFileHandlerSQLiteBackend', 'dbparams' ), array( 'eZDFSFileHandler', 'dbbackend' ) ) as $static )
        {
            $property = new ReflectionProperty( $static[0], $static[1] );
            if ( PHP_VERSION_ID < 80100 )
                $property->setAccessible( true );
            $property->setValue( null, null );
        }
    }

    /** What a page does: a stored file and a cache file */
    private function render()
    {
        eZClusterFileHandler::instance()->fileExists( 'var/site/storage/images/a.png' );
        eZClusterFileHandler::instance()->fileExists( eZSys::cacheDirectory() . '/content/a.cache' );
    }

    public function testTheWarmUpClosesBothSidesOfTheDispatcher()
    {
        $this->render();
        $storage = expForkTestStorageHandler::$backend->db;
        $cache = expForkTestCacheHandler::$client;
        $this->assertTrue( is_resource( $storage ) && is_resource( $cache ) );
        $this->assertSame( array( 'expForkTestStorageHandler', 'expForkTestCacheHandler' ), eZClusterFileHandler::openConnections() );

        VelocityWarmup::closeClusterConnections();

        $this->assertFalse( is_resource( $storage ), 'the storage side is still connected in the parent' );
        $this->assertFalse( is_resource( $cache ), 'the cache side is still connected in the parent' );
        $this->assertSame( array(), VelocityWarmup::reportOpenClusterConnections() );
        $this->assertSame( '', file_get_contents( $this->log ) );
    }

    public function testTheHandlersConnectAgainAfterwards()
    {
        $this->render();
        VelocityWarmup::closeClusterConnections();
        $this->render();
        $this->assertTrue( is_resource( expForkTestStorageHandler::$backend->db ) );
        $this->assertTrue( is_resource( expForkTestCacheHandler::$client ) );
    }

    public function testTwoForkedWorkersDoNotShareAConnection()
    {
        if ( !function_exists( 'pcntl_fork' ) || !function_exists( 'posix_kill' ) )
            $this->markTestSkipped( 'needs pcntl and posix' );

        $this->render();
        $parent = stream_socket_get_name( expForkTestStorageHandler::$backend->db, false );
        VelocityWarmup::closeClusterConnections();

        $names = array();
        $children = array();
        for ( $i = 0; $i < 2; $i++ )
        {
            $pair = stream_socket_pair( STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0 );
            $pid = pcntl_fork();
            if ( $pid === 0 )
            {
                $answer = 'inherited';
                if ( expForkTestStorageHandler::$backend === null && expForkTestCacheHandler::$client === null )
                {
                    $this->render();
                    $answer = stream_socket_get_name( expForkTestStorageHandler::$backend->db, false ) . ' '
                            . stream_socket_get_name( expForkTestCacheHandler::$client, false );
                }
                fwrite( $pair[1], $answer . "\n" );
                sleep( 30 ); // keeps its connections until the parent has both answers
                posix_kill( getmypid(), SIGKILL );
            }
            $children[$pid] = $pair;
        }
        foreach ( $children as $pair )
        {
            stream_set_timeout( $pair[0], 20 );
            $names = array_merge( $names, explode( ' ', trim( (string)fgets( $pair[0] ) ) ) );
        }
        foreach ( array_keys( $children ) as $pid )
        {
            posix_kill( $pid, SIGKILL );
            pcntl_waitpid( $pid, $status );
        }

        $this->assertCount( 4, $names, implode( ' ', $names ) );
        $this->assertCount( 4, array_unique( $names ), 'two workers share a connection: ' . implode( ' ', $names ) );
        $this->assertNotContains( $parent, $names );
    }

    public function testAHandlerThatCannotBeClosedIsNamedInTheLog()
    {
        $this->handlers( 'expForkTestKeepingHandler', 'expForkTestCacheHandler' );
        $this->render();
        expForkTestKeepingHandler::$client = stream_socket_client( 'tcp://' . expForkTestCacheHandler::$address );

        VelocityWarmup::closeClusterConnections();

        $this->assertSame( array( 'expForkTestKeepingHandler' ), VelocityWarmup::reportOpenClusterConnections() );
        $this->assertStringContainsString( 'expForkTestKeepingHandler still holds a connection', file_get_contents( $this->log ) );
        $this->assertNull( expForkTestCacheHandler::$client );
    }

    public function testAFailureOnOneSideStillClosesTheOtherAndIsLogged()
    {
        $this->render();
        expForkTestStorageHandler::$fail = true;

        VelocityWarmup::closeClusterConnections();

        $this->assertNull( expForkTestCacheHandler::$client );
        $this->assertStringContainsString( 'closing failed', file_get_contents( $this->log ) );
    }

    public function testAHandlerWithoutTheDispatcherIsClosedAsBefore()
    {
        $this->handlers( 'expForkTestStorageHandler', 'expForkTestCacheHandler', 'expForkTestStorageHandler' );
        $this->render();
        $this->assertSame( array( 'expForkTestStorageHandler' ), eZClusterFileHandler::openConnections() );
        eZClusterFileHandler::preFork();
        $this->assertSame( array(), eZClusterFileHandler::openConnections() );
    }

    public function testFileHandlersWithoutAConnectionAreNotReported()
    {
        $this->handlers( 'eZFSFileHandler', 'eZFSFileHandler' );
        $this->render();
        VelocityWarmup::closeClusterConnections();
        $this->assertSame( array(), VelocityWarmup::reportOpenClusterConnections() );
        $this->assertSame( '', file_get_contents( $this->log ) );
    }

    public function testTheDatabaseOfTheDfsHandlerIsClosedBehindTheDispatcher()
    {
        if ( !extension_loaded( 'pdo_sqlite' ) )
            $this->markTestSkipped( 'needs pdo_sqlite' );
        $dir = sys_get_temp_dir() . '/exp-fork-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $dir );
        touch( "$dir/cluster.db" );
        foreach ( array( 'DBBackend' => 'expDFSFileHandlerSQLiteBackend', 'DBName' => "$dir/cluster.db", 'MountPointPath' => $dir ) as $name => $value )
            ezpINIHelper::setINISetting( 'file.ini', 'eZDFSClusteringSettings', $name, $value );
        $this->handlers( 'eZDFSFileHandler', 'eZFSFileHandler' );
        $this->forgetTheSQLiteDatabase();
        try
        {
            new eZDFSFileHandler( 'var/site/storage/images/a.png' );
            $this->assertSame( array( 'eZDFSFileHandler' ), eZClusterFileHandler::openConnections() );
            VelocityWarmup::closeClusterConnections();
            $this->assertSame( array(), VelocityWarmup::reportOpenClusterConnections() );
        }
        finally
        {
            $this->forgetTheSQLiteDatabase();
            array_map( 'unlink', glob( "$dir/*" ) );
            rmdir( $dir );
        }
    }

    public function testCacheServerConnectionsAreTakenOutOfEveryStatic()
    {
        if ( !extension_loaded( 'redis' ) )
            $this->markTestSkipped( 'needs redis' );
        list( $host, $port ) = explode( ':', expForkTestCacheHandler::$address );
        $connect = function () use ( $host, $port ) {
            $redis = new Redis();
            $redis->connect( $host, (int)$port, 5 );
            return $redis;
        };
        expForkTestCacheServerClient::$direct = $direct = $connect();
        expForkTestCacheServerClient::$list = array( 'write' => $listed = $connect(), 'name' => 'kept' );
        expForkTestCacheServerClient::$instance = new expForkTestCacheServerClient();
        expForkTestCacheServerClient::$instance->client = $inner = $connect();

        VelocityWarmup::closeCacheServerConnections();

        $this->assertFalse( $direct->isConnected() || $listed->isConnected() || $inner->isConnected() );
        $this->assertNull( expForkTestCacheServerClient::$direct );
        $this->assertSame( array( 'name' => 'kept' ), expForkTestCacheServerClient::$list );
        $this->assertNull( expForkTestCacheServerClient::$instance );
    }
}
