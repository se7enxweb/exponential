<?php
/**
 * Exponential Velocity with the cluster file handler on a real PostgreSQL server that goes away and comes back.
 *
 * A server of its own is started, the warm-up opens the connection of the DFS backend as the render of a page does,
 * and the kernel's own warm-up script then ends it. Checked: no process of Velocity holds a connection to the database
 * before the first request, two workers never share one, and every worker answers again after the database was stopped
 * and started, without a restart of Velocity.
 *
 * Needs PostgreSQL's programs (initdb, pg_ctl; found in PATH and in /usr/lib/postgresql/<version>/bin, or named by
 * EXP_TEST_PG_BIN), pdo_pgsql, pcntl, Linux's /proc, an account other than root (PostgreSQL refuses it), and Velocity
 * in vendor/ or named by EXP_TEST_VELOCITY. Skipped without them. Everything lives in a directory of the system's
 * temporary folder, and nothing listens on another address than 127.0.0.1.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group cluster-live
 */

#[\PHPUnit\Framework\Attributes\Group('cluster-live')]
class expVelocityWorkerDatabaseOutageTest extends ezpTestCase
{
    const WORKERS = 2;
    const DATABASE = 'exp_test_outage';
    const FILE = 'var/site/storage/images/outage.png';

    /** @var string */
    private $dir;

    /** @var string the directory of initdb and pg_ctl */
    private $programs;

    /** @var int */
    private $databasePort;

    /** @var int */
    private $webPort;

    /** @var resource|null */
    private $velocity = null;

    /** @return string the root of the installation */
    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $server = getenv( 'EXP_TEST_VELOCITY' ) ?: self::root() . '/vendor/se7enxweb/exponential-velocity/sbin/qbixserver.php';
        $this->programs = self::programs();
        foreach ( array( 'initdb and pg_ctl' => $this->programs !== null, 'pdo_pgsql' => extension_loaded( 'pdo_pgsql' ),
                         'pcntl and posix' => function_exists( 'pcntl_fork' ) && function_exists( 'posix_geteuid' ),
                         '/proc' => is_readable( '/proc/net/tcp' ), 'Velocity' => is_file( $server ),
                         'an account other than root' => !function_exists( 'posix_geteuid' ) || posix_geteuid() !== 0 ) as $what => $there )
        {
            if ( !$there )
                $this->markTestSkipped( "$what is not available" );
        }

        $this->dir = sys_get_temp_dir() . '/exp-outage-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0700 );
        mkdir( "$this->dir/web" );
        mkdir( "$this->dir/mount" );
        $this->databasePort = self::freePort();
        $this->webPort = self::freePort();

        self::command( array( "$this->programs/initdb", '-D', "$this->dir/data", '-U', 'postgres', '-A', 'trust', '-N', '-E', 'UTF8', '--locale=C' ) );
        $this->database( 'start' );
        $this->pdo( 'postgres' )->exec( 'CREATE DATABASE ' . self::DATABASE );
        $pdo = $this->pdo();
        $pdo->exec( file_get_contents( self::root() . '/kernel/sql/postgresql/cluster_dfs_schema.sql' ) );
        $pdo->prepare( 'INSERT INTO ezdfsfile ( name, name_trunk, name_hash, datatype, scope, size, mtime ) VALUES ( ?, ?, ?, ?, ?, 1, ? )' )
            ->execute( array( self::FILE, self::FILE, md5( self::FILE ), 'image/png', 'image', time() ) );
        $pdo = null;
        $this->startVelocity( $server );
    }

    protected function tearDown(): void
    {
        if ( is_resource( $this->velocity ) )
        {
            proc_terminate( $this->velocity, SIGTERM );
            if ( !self::until( function () { return !proc_get_status( $this->velocity )['running']; }, 15 ) )
                proc_terminate( $this->velocity, SIGKILL );
            proc_close( $this->velocity );
        }
        if ( $this->dir !== null && is_dir( $this->dir ) )
        {
            if ( is_file( "$this->dir/data/postmaster.pid" ) )
                $this->database( 'stop' );
            $files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
            foreach ( $files as $file )
                $file->isDir() && !$file->isLink() ? rmdir( $file->getPathname() ) : unlink( $file->getPathname() );
            rmdir( $this->dir );
        }
        parent::tearDown();
    }

    public function testNoConnectionIsSharedAndWorkersAnswerAgainAfterAnOutage()
    {
        $this->assertSame( 'expDispatchClusterFileHandler found', (string)@file_get_contents( "$this->dir/warm" ),
                           'the warm-up did not open the connection it has to close: ' . $this->log() );
        $holding = array();
        foreach ( self::processes( proc_get_status( $this->velocity )['pid'] ) as $pid )
        {
            if ( $this->connectionsOf( $pid ) > 0 )
                $holding[] = $pid;
        }
        // collected, so the second half is judged too when this fails
        $failures = array();
        if ( $holding )
            $failures[] = count( $holding ) . ' process(es) of Velocity hold a connection to the database before the first request';

        $sessions = array();
        $before = $this->askEveryWorker();
        foreach ( $before as $pid => $answer )
        {
            $this->assertSame( 'found', $answer['file'], "worker $pid: " . json_encode( $answer ) . $this->log() );
            $sessions[] = $answer['session'];
        }
        if ( count( array_unique( $sessions ) ) !== self::WORKERS )
            $failures[] = 'the workers share a database session';

        $this->database( 'stop' );
        // more than once: a worker whose attempt to connect again failed must not keep that for the next requests
        foreach ( array( 'first', 'second' ) as $round )
        {
            foreach ( $this->askEveryWorker() as $pid => $answer )
            {
                $this->assertNotSame( 'found', $answer['file'], "worker $pid cannot know this without the database" );
                $this->assertArrayHasKey( $pid, $before, "a worker was replaced during the outage ($round request): " . $this->log() );
            }
        }

        $this->database( 'start' );
        foreach ( array( 'first', 'second' ) as $round )
        {
            foreach ( $this->askEveryWorker() as $pid => $answer )
            {
                if ( !isset( $before[$pid] ) )
                    $failures[] = "a worker was replaced after the outage ($round request)";
                if ( $answer['file'] !== 'found' )
                    $failures[] = "a worker does not answer again after the outage ($round request): " . $answer['file'];
            }
        }
        $this->assertSame( array(), $failures, $this->log() );
    }

    private function startVelocity( $server )
    {
        $root = var_export( self::root(), true );
        // What the render of a page does: the DFS backend connects. Then the kernel's own warm-up, without a page (the
        // site behind it would need an installation), which has to close what is open.
        file_put_contents( "$this->dir/warmup.php", "<?php
chdir( $root );
require_once $root . '/autoload.php';
\$handler = eZClusterFileHandler::instance( " . var_export( self::FILE, true ) . " );
file_put_contents( " . var_export( "$this->dir/warm", true ) . ", get_class( \$handler ) . ( \$handler->exists() ? ' found' : ' not found' ) );
eZClusterFileHandler::instance()->fileExists( " . var_export( self::FILE, true ) . " );
require $root . '/bin/php/velocity-warmup.php';
" );
        file_put_contents( "$this->dir/web/ask.php", "<?php
chdir( $root );
require_once $root . '/autoload.php';
header( 'Content-Type: application/json' );
\$answer = array( 'pid' => getmypid(), 'file' => 'error', 'session' => null );
try
{
    \$answer['file'] = eZClusterFileHandler::instance( " . var_export( self::FILE, true ) . " )->exists() ? 'found' : 'not found';
    \$backend = new ReflectionProperty( 'eZDFSFileHandler', 'dbbackend' );
    if ( PHP_VERSION_ID < 80100 )
        \$backend->setAccessible( true );
    \$answer['session'] = (int)\$backend->getValue()->db->query( 'SELECT pg_backend_pid()' )->fetchColumn();
}
catch ( Throwable \$e )
{
    if ( \$answer['file'] !== 'found' )
        \$answer['file'] = get_class( \$e );
}
usleep( 150000 ); // long enough for the other worker to get the next request
echo json_encode( \$answer );
" );
        file_put_contents( "$this->dir/velocity.json", json_encode( array( 'Q' => array( 'webserver' => array( 'warmup' => "$this->dir/warmup.php" ) ) ) ) );
        // a process of a test run opens only a server the run hands over (expTestRunDatabase): the one started here
        $environment = array( 'VELOCITY_WARMUP_URLS' => ',', 'EXP_TEST_RUN_SERVERS' => "127.0.0.1:$this->databasePort" );
        foreach ( array(
            'ClusteringSettings__FileHandler' => 'expDispatchClusterFileHandler',
            'DispatchClusteringSettings__StorageHandler' => 'eZDFSFileHandler',
            'DispatchClusteringSettings__CacheHandler' => 'eZFSFileHandler',
            'eZDFSClusteringSettings__DBBackend' => 'eZDFSFileHandlerPostgresqlBackend',
            'eZDFSClusteringSettings__MountPointPath' => "$this->dir/mount",
            'eZDFSClusteringSettings__DBHost' => '127.0.0.1',
            'eZDFSClusteringSettings__DBPort' => (string)$this->databasePort,
            'eZDFSClusteringSettings__DBName' => self::DATABASE,
            'eZDFSClusteringSettings__DBUser' => 'postgres',
            'eZDFSClusteringSettings__DBPassword' => 'none',
            'eZDFSClusteringSettings__DBConnectRetries' => '1',
        ) as $name => $value )
            $environment["EXP_INI__file__$name"] = $value;

        $this->velocity = proc_open(
            array( PHP_BINARY, $server, "--config=$this->dir/velocity.json", "--root=$this->dir/web", '--host=127.0.0.1',
                   "--port=$this->webPort", '--workers=' . self::WORKERS, "--pid=$this->dir/velocity.pid" ),
            array( array( 'file', '/dev/null', 'r' ), array( 'file', "$this->dir/velocity.log", 'a' ), array( 'file', "$this->dir/velocity.log", 'a' ) ),
            $pipes, "$this->dir/web", $environment + getenv() );
        // it listens first, then warms up, then starts the workers
        $this->assertTrue( self::until( function () {
            $socket = @stream_socket_client( "tcp://127.0.0.1:$this->webPort", $number, $message, 1 );
            return is_resource( $socket ) && fclose( $socket ) && is_file( "$this->dir/warm" )
                && count( self::processes( proc_get_status( $this->velocity )['pid'] ) ) > self::WORKERS;
        }, 60 ), 'Velocity does not start its workers: ' . $this->log() );
    }

    /**
     * Asks until each worker answered once.
     *
     * @return array[] the first answer of each worker, by process id
     */
    private function askEveryWorker()
    {
        $answers = array();
        self::until( function () use ( &$answers ) {
            $sockets = array();
            for ( $i = 0; $i < self::WORKERS; ++$i )
            {
                $sockets[$i] = stream_socket_client( "tcp://127.0.0.1:$this->webPort", $number, $message, 5 );
                stream_set_timeout( $sockets[$i], 30 );
                fwrite( $sockets[$i], "GET /ask.php HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n" );
            }
            foreach ( $sockets as $socket )
            {
                $response = (string)stream_get_contents( $socket );
                fclose( $socket );
                $answer = preg_match( '/\{.*\}/s', $response, $match ) ? json_decode( $match[0], true ) : null;
                $this->assertIsArray( $answer, substr( $response, 0, 600 ) . $this->log() );
                $answers += array( $answer['pid'] => $answer );
            }
            return count( $answers ) >= self::WORKERS;
        }, 60 );
        $this->assertCount( self::WORKERS, $answers, 'not every worker answered' . $this->log() );
        return $answers;
    }

    /** Starts or stops the database server, and waits for it */
    private function database( $action )
    {
        self::command( array( "$this->programs/pg_ctl", '-D', "$this->dir/data", '-w', '-t', '60', '-l', "$this->dir/postgresql.log", '-m', 'immediate',
                              '-o', "-p $this->databasePort -c listen_addresses=127.0.0.1 -c unix_socket_directories='' -c fsync=off", $action ) );
        if ( $action === 'start' )
            $this->assertTrue( self::until( function () {
                try { return (bool)$this->pdo( 'postgres' ); } catch ( PDOException $e ) { return false; }
            }, 30 ), 'PostgreSQL does not answer: ' . @file_get_contents( "$this->dir/postgresql.log" ) );
    }

    /** @return PDO */
    private function pdo( $database = self::DATABASE )
    {
        return new PDO( "pgsql:host=127.0.0.1;port=$this->databasePort;dbname=$database", 'postgres', '', array( PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION ) );
    }

    /** @return int how many open connections to the database a process holds */
    private function connectionsOf( $pid )
    {
        $inodes = array();
        foreach ( array_slice( file( '/proc/net/tcp' ), 1 ) as $line )
        {
            $columns = preg_split( '/\s+/', trim( $line ) );
            if ( hexdec( substr( strrchr( $columns[2], ':' ), 1 ) ) === $this->databasePort )
                $inodes["socket:[$columns[9]]"] = true;
        }
        $held = 0;
        foreach ( glob( "/proc/$pid/fd/*" ) ?: array() as $descriptor )
            $held += isset( $inodes[(string)@readlink( $descriptor )] ) ? 1 : 0;
        return $held;
    }

    /** @return int[] a process and everything it started */
    private static function processes( $pid )
    {
        $children = array();
        foreach ( glob( '/proc/[0-9]*/stat' ) ?: array() as $file )
        {
            $stat = (string)@file_get_contents( $file );
            $rest = explode( ' ', trim( substr( $stat, (int)strrpos( $stat, ')' ) + 1 ) ) );
            if ( isset( $rest[1] ) )
                $children[(int)$rest[1]][] = (int)$stat;
        }
        $all = array( $pid );
        for ( $i = 0; $i < count( $all ); ++$i )
            $all = array_merge( $all, isset( $children[$all[$i]] ) ? $children[$all[$i]] : array() );
        return $all;
    }

    /** @return string|null the directory of PostgreSQL's server programs, the newest version first */
    private static function programs()
    {
        $directories = array_merge( array( (string)getenv( 'EXP_TEST_PG_BIN' ) ), explode( PATH_SEPARATOR, (string)getenv( 'PATH' ) ) );
        $versions = glob( '/usr/lib/postgresql/*/bin' ) ?: array();
        natsort( $versions );
        foreach ( array_merge( $directories, array_reverse( $versions ) ) as $directory )
        {
            if ( $directory !== '' && is_executable( "$directory/initdb" ) && is_executable( "$directory/pg_ctl" ) )
                return $directory;
        }
        return null;
    }

    private static function command( array $command )
    {
        $log = tempnam( sys_get_temp_dir(), 'exp-outage-' );
        $process = proc_open( $command, array( array( 'file', '/dev/null', 'r' ), array( 'file', $log, 'w' ), array( 'file', $log, 'a' ) ), $pipes );
        $status = proc_close( $process );
        $output = file_get_contents( $log );
        unlink( $log );
        self::assertSame( 0, $status, basename( $command[0] ) . ': ' . $output );
    }

    private static function freePort()
    {
        $socket = stream_socket_server( 'tcp://127.0.0.1:0' );
        $port = (int)substr( strrchr( stream_socket_get_name( $socket, false ), ':' ), 1 );
        fclose( $socket );
        return $port;
    }

    /** @return bool whether $condition became true within $seconds */
    private static function until( $condition, $seconds )
    {
        for ( $end = microtime( true ) + $seconds; microtime( true ) < $end; usleep( 50000 ) )
        {
            if ( $condition() )
                return true;
        }
        return false;
    }

    private function log()
    {
        return "\n--- Velocity ---\n" . substr( (string)@file_get_contents( "$this->dir/velocity.log" ), -3000 );
    }
}
