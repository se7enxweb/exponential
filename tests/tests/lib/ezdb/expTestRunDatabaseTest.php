<?php
/**
 * expTestRunDatabase: which databases a process of a test run may open. Every server here is made up and none is
 * contacted.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expTestRunDatabaseTest extends PHPUnit\Framework\TestCase
{
    /** How every refusal begins; expAccessImportLiveTest tells a refusal from a missing reader by this text */
    const REFUSAL = expTestRunDatabase::VARIABLE . ' is set';

    private $saved = array();
    private $directory;

    protected function setUp(): void
    {
        foreach ( expTestChildEnvironment::TEST_RUN as $name )
            $this->saved[$name] = getenv( $name );
        $this->directory = sys_get_temp_dir() . '/exp-test-run-' . getmypid() . '-' . bin2hex( random_bytes( 4 ) );
        mkdir( "$this->directory/settings/override", 0700, true );
        mkdir( "$this->directory/var/tmp", 0700, true );
        mkdir( "$this->directory/var/storage/sqlite3", 0700, true );
        $this->startRun( '127.0.0.1:33999 localhost:33999 db.example:5432 unix:%2Frun%2Ftest.sock', 'exponential' );
    }

    protected function tearDown(): void
    {
        foreach ( $this->saved as $name => $value )
            putenv( $value === false ? $name : "$name=$value" );
        $files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->directory, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
        foreach ( $files as $file )
            $file->isDir() && !$file->isLink() ? rmdir( $file->getPathname() ) : unlink( $file->getPathname() );
        rmdir( $this->directory );
    }

    /** The variables of a run that started in the made-up installation */
    private function startRun( $servers, $names = '', array $files = array() )
    {
        putenv( expTestRunDatabase::VARIABLE . '=' . $this->directory );
        putenv( expTestRunDatabase::SERVERS . '=' . $servers );
        putenv( expTestRunDatabase::NAMES . '=' . $names );
        putenv( expTestRunDatabase::FILES . '=' . implode( ' ', array_map( 'rawurlencode', $files ) ) );
    }

    /** The settings of the made-up installation; a directory of its own, as they are read once */
    private function settings( $file, $text )
    {
        file_put_contents( "$this->directory/settings/override/$file.append.php", "<?php /* #?ini charset=\"utf-8\"?\n\n$text\n*/ ?>\n" );
    }

    public function testASiteIsNotChecked()
    {
        putenv( expTestRunDatabase::VARIABLE );
        $this->assertNull( expTestRunDatabase::reason( 'mysqli', array( 'server' => 'localhost', 'database' => 'site' ) ) );
        $this->assertNull( expTestRunDatabase::serverReason( 'mysql', 'localhost', '', '', 'site' ) );
        $this->assertNull( expTestRunDatabase::uriReason( 'mongodb', 'nonsense', 'site' ) );
        $this->assertNull( expTestRunDatabase::oracleReason( 'nonsense', 'site' ) );
        $this->assertNull( expTestRunDatabase::dsnReason( 'nonsense' ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', dirname( __DIR__, 4 ) . '/var/storage/sqlite3/site.db' ) );
    }

    public static function servers(): array
    {
        return array(
            'handed over, test name' => array( true, 'mysqli', '127.0.0.1', 33999, '', 'exp_test_12_ab' ),
            'persistent' => array( true, 'mysqli', 'p:127.0.0.1', 33999, '', 'testdb' ),
            'no database selected' => array( true, 'mysqli', '127.0.0.1', '33999', '', null ),
            'a name of the list' => array( true, 'mysqli', '127.0.0.1', 33999, '', 'exponential' ),
            'another name' => array( false, 'mysqli', '127.0.0.1', 33999, '', 'site' ),
            'contest is no test' => array( false, 'mysqli', '127.0.0.1', 33999, '', 'contest' ),
            'another port' => array( false, 'mysqli', '127.0.0.1', 3306, '', 'test' ),
            'the default port' => array( false, 'mysqli', '127.0.0.1', '', '', 'test' ),
            'the default socket' => array( false, 'mysqli', 'localhost', '', '', 'test' ),
            'no host' => array( false, 'mysqli', '', '', '', 'test' ),
            'localhost ignores the port' => array( false, 'mysqli', 'localhost', 33999, '', 'test' ),
            'the socket handed over' => array( true, 'mysqli', 'localhost', '', '/run/test.sock', 'test' ),
            'another socket' => array( false, 'mysqli', 'localhost', '', '/run/live.sock', 'test' ),
            'a socket does not count with a host' => array( false, 'mysqli', 'live.example', '', '/run/test.sock', 'test' ),
            'PostgreSQL default port' => array( true, 'postgresql', 'db.example', '', '', 'test' ),
            'PostgreSQL own database' => array( true, 'pgsql', 'db.example', 5432, '', 'postgres' ),
            'PostgreSQL other port' => array( false, 'postgresql', 'db.example', 5433, '', 'test' ),
            'PostgreSQL socket directory' => array( false, 'postgresql', '/run/postgresql', '', '', 'test' ),
            'a server without a known port' => array( false, 'surrealdb', '127.0.0.1', '', '', 'test' ),
            'a list of hosts' => array( false, 'postgresql', 'db.example,live.example', 5432, '', 'test' ),
        );
    }

    #[PHPUnit\Framework\Attributes\DataProvider('servers')]
    public function testServers( $allowed, $engine, $host, $port, $socket, $database )
    {
        $reason = expTestRunDatabase::reason( $engine, array( 'server' => $host, 'port' => $port, 'socket' => $socket, 'database' => $database, 'user' => 'siteuser' ) );
        $allowed ? $this->assertNull( $reason ) : $this->assertStringStartsWith( self::REFUSAL, (string)$reason );
    }

    public static function strings(): array
    {
        return array(
            array( true, 'uriReason', array( 'mongodb', 'mongodb://siteuser:se@cret@127.0.0.1:33999/x', 'exp_test_1' ) ),
            array( false, 'uriReason', array( 'mongodb', 'mongodb://siteuser:se@cret@127.0.0.1:33999,live.example:27017/x', 'exp_test_1' ) ),
            array( false, 'uriReason', array( 'mongodb', 'mongodb://127.0.0.1/x', 'exp_test_1' ) ),
            array( false, 'uriReason', array( 'mongodb', 'mongodb://127.0.0.1:33999/site', 'site' ) ),
            array( true, 'oracleReason', array( '//127.0.0.1:33999/FREEPDB1', 'dfstest' ) ),
            array( false, 'oracleReason', array( '127.0.0.1:33999/FREEPDB1', 'siteuser' ) ),
            array( false, 'oracleReason', array( '127.0.0.1:1521/TEST', 'dfstest' ) ),
            array( false, 'oracleReason', array( 'TNSALIAS', 'dfstest' ) ),
            array( true, 'dsnReason', array( 'mysql:host=127.0.0.1;port=33999;dbname=test' ) ),
            array( false, 'dsnReason', array( 'mysql:host=127.0.0.1;dbname=test' ) ),
            array( true, 'dsnReason', array( 'mysql:unix_socket=/run/test.sock;dbname=test' ) ),
            array( true, 'dsnReason', array( 'pgsql:host=db.example port=5432 dbname=test' ) ),
            array( false, 'dsnReason', array( 'pgsql:host=live.example;dbname=test' ) ),
            array( true, 'dsnReason', array( 'sqlsrv:Server=127.0.0.1,33999;Database=exp_test' ) ),
            array( true, 'dsnReason', array( 'odbc:Driver={ODBC Driver 18 for SQL Server};Server=127.0.0.1,33999;Database=exp_sqlserver_test' ) ),
            array( true, 'dsnReason', array( 'odbc:Driver={PostgreSQL Unicode};Server=db.example;Port=5432;Database=test' ) ),
            array( false, 'dsnReason', array( 'odbc:DSN=site' ) ),
            // a second server beside the one handed over
            array( false, 'dsnReason', array( 'pgsql:host=db.example;hostaddr=10.0.0.1;dbname=test' ) ),
            array( false, 'dsnReason', array( 'pgsql:host=db.example port=5432 dbname=test hostaddr = 10.0.0.1' ) ),
            array( false, 'dsnReason', array( 'pgsql:service=site;host=db.example;dbname=test' ) ),
            array( false, 'dsnReason', array( 'pgsql:host=db.example;host=live.example;host=db.example;dbname=test' ) ),
            array( false, 'dsnReason', array( 'sqlsrv:Server=127.0.0.1,33999;Failover_Partner=live.example;Database=exp_test' ) ),
            array( false, 'dsnReason', array( 'odbc:Driver={ODBC Driver 18 for SQL Server};Server=127.0.0.1,33999;Failover Partner={live.example};Database=exp_test' ) ),
            array( false, 'dsnReason', array( 'odbc:DSN=site;Server=127.0.0.1,33999;Database=exp_test' ) ),
            array( false, 'dsnReason', array( 'odbc:Driver={ODBC Driver 18 for SQL Server};Server=live.example;Server=127.0.0.1,33999;Database=exp_test' ) ),
            array( false, 'uriReason', array( 'postgresql', 'postgresql://db.example:5432/test?hostaddr=10.0.0.1', 'test' ) ),
            array( false, 'uriReason', array( 'postgresql', 'postgresql://db.example:5432/test?host=live.example', 'test' ) ),
            array( true, 'uriReason', array( 'postgresql', 'postgresql://db.example:5432/test?sslmode=require', 'test' ) ),
            array( false, 'serverReason', array( 'postgresql', 'db.example', 5432, '', "test' hostaddr='10.0.0.1" ) ),
            array( false, 'serverReason', array( 'sqlserver', '127.0.0.1', 33999, '', 'test;Failover_Partner=live.example' ) ),
            array( false, 'dsnReason', array( 'odbc:Driver={PostgreSQL Unicode};Server=db.example;Port=5432;Database=site' ) ),
            array( true, 'dsnReason', array( 'sqlite::memory:' ) ),
            array( false, 'dsnReason', array( 'uri:file:///srv/dsn' ) ),
        );
    }

    #[PHPUnit\Framework\Attributes\DataProvider('strings')]
    public function testConnectionStrings( $allowed, $method, $arguments )
    {
        $reason = call_user_func_array( array( 'expTestRunDatabase', $method ), $arguments );
        $allowed ? $this->assertNull( $reason ) : $this->assertStringStartsWith( self::REFUSAL, (string)$reason );
        $this->assertStringNotContainsString( 'cret', (string)$reason );
        $this->assertStringNotContainsString( 'siteuser', (string)$reason );
    }

    /** libpq and FreeTDS read these themselves; they win over the host the run handed over */
    public function testVariablesOfTheClientLibraries()
    {
        $postgresql = array( array( 'serverReason', array( 'postgresql', 'db.example', 5432, '', 'test' ) ), array( 'dsnReason', array( 'pgsql:host=db.example;port=5432;dbname=test' ) ),
                             array( 'dsnReason', array( 'odbc:Driver={PostgreSQL Unicode};Server=db.example;Port=5432;Database=test' ) ),
                             array( 'uriReason', array( 'postgresql', 'postgresql://db.example:5432/test', 'test' ) ) );
        $sqlserver = array( array( 'serverReason', array( 'sqlserver', '127.0.0.1', 33999, '', 'test' ) ), array( 'dsnReason', array( 'dblib:host=127.0.0.1:33999;dbname=test' ) ) );
        foreach ( array( 'PGHOSTADDR' => $postgresql, 'PGSERVICE' => $postgresql, 'TDSHOST' => $sqlserver, 'TDSPORT' => $sqlserver ) as $variable => $connections )
        {
            foreach ( $connections as $connection )
            {
                list( $method, $arguments ) = $connection;
                $before = getenv( $variable );
                putenv( $variable );
                $without = call_user_func_array( array( 'expTestRunDatabase', $method ), $arguments );
                putenv( "$variable=elsewhere" );
                $with = call_user_func_array( array( 'expTestRunDatabase', $method ), $arguments );
                putenv( $before === false ? $variable : "$variable=$before" );
                $this->assertNull( $without, "$method without $variable" );
                $this->assertStringContainsString( $variable, (string)$with, $method );
                $this->assertStringNotContainsString( 'elsewhere', (string)$with );
            }
        }
        $before = getenv( 'PGPORT' );
        putenv( 'PGPORT=5433' );
        $other = expTestRunDatabase::serverReason( 'postgresql', 'db.example', '', '', 'test' );
        $given = expTestRunDatabase::serverReason( 'postgresql', 'db.example', 5432, '', 'test' );
        putenv( $before === false ? 'PGPORT' : "PGPORT=$before" );
        $this->assertStringContainsString( 'db.example:5433', (string)$other );
        $this->assertNull( $given );
    }

    public function testFiles()
    {
        $root = $this->directory;
        $own = dirname( __DIR__, 4 );
        $this->settings( 'site.ini', "[DatabaseSettings]\nDatabase=$root/var/tmp/live.db" );
        touch( "$root/var/tmp/live.db" );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', ':memory:' ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$root/var/tmp/new/one.db" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$own/var/tmp/one.db" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$own/var/datatable/test-one.sqlite" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', sys_get_temp_dir() . '/one.db' ) );
        $refused = array( "$own/var/datatable/one.sqlite", "$root/var/storage/sqlite3/test.db", "$own/var/storage/sqlite3/exp_test.db", "$own/exp_test.db", "$root/var/tmp/../storage/sqlite3/test.db",
                          "$root/var/tmp/live.db", '/srv/site/live.db', '', "a\0b", 'file:/srv/exp_test.db' );
        if ( @symlink( "$root/var/storage/sqlite3", "$root/var/tmp/link" ) )
        {
            $refused[] = "$root/var/tmp/link/test.db";
            symlink( "$root/var/tmp/live.db", "$root/var/tmp/other.db" );
            $refused[] = "$root/var/tmp/other.db";
            // Windows makes no link to a file that is not there: its target goes afterwards
            touch( "$root/nowhere.db" );
            symlink( "$root/nowhere.db", "$root/var/tmp/dangling.db" );
            unlink( "$root/nowhere.db" );
            $refused[] = "$root/var/tmp/dangling.db";
        }
        foreach ( $refused as $file )
            $this->assertStringStartsWith( self::REFUSAL, (string)expTestRunDatabase::fileReason( 'sqlite', $file ), $file );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', '/srv/tests/exp_test.db' ), 'a test name outside' );
    }

    /** The database file of an installation made for tests: its settings name it, and the run hands it over */
    public function testAFileTheRunHandsOver()
    {
        $directory = "$this->directory/var/storage/sqlite3";
        $this->settings( 'site.ini', "[DatabaseSettings]\nDatabase=exp_test.db" );
        $this->settings( 'file.ini', "[eZDFSClusteringSettings]\nDBName=$directory/dfs test.db" );
        foreach ( array( 'exp_test.db', 'dfs test.db', 'other_test.db' ) as $name )
            touch( "$directory/$name" );
        $this->assertRefused( "$directory/exp_test.db", 'not handed over' );

        $this->startRun( '', '', array( "$directory/exp_test.db", "$directory/dfs test.db" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$directory/exp_test.db" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$directory/dfs test.db" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$directory/../sqlite3/./exp_test.db" ) );
        $this->assertRefused( "$directory/other_test.db", 'another file next to it' );

        $before = getcwd();
        chdir( $directory );
        try
        {
            $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', 'exp_test.db' ), 'a relative path' );
            $this->assertRefused( 'other_test.db', 'a relative path to another file' );
        }
        finally
        {
            chdir( $before );
        }
        $this->startRun( '', '', array( "$directory/../../storage/sqlite3/exp_test.db" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$directory/exp_test.db" ), 'handed over with ..' );
    }

    /** The test name is the one of the file, and a file of a site without one stays refused */
    public function testAHandedOverFileWithoutATestNameStaysRefused()
    {
        $directory = "$this->directory/var/storage/sqlite3/exp_test";
        mkdir( $directory );
        $this->settings( 'site.ini', "[DatabaseSettings]\nDatabase=$directory/site.db" );
        touch( "$directory/site.db" );
        touch( "$directory/contest.db" );
        $files = array( "$directory/site.db", "$directory/contest.db" );
        $this->startRun( '', '', $files );
        foreach ( $files as $file )
            $this->assertRefused( $file, $file );
        // the directory itself hands over nothing in it
        touch( "$directory/one_test.db" );
        $this->startRun( '', '', array( $directory ) );
        $this->assertRefused( "$directory/one_test.db", 'a file below' );

        if ( !@symlink( "$directory/site.db", "$directory/link_test.db" ) )
            $this->markTestSkipped( 'this system makes no symbolic links here' );
        $this->startRun( '', '', array( "$directory/link_test.db" ) );
        $this->assertRefused( "$directory/link_test.db", 'a link with a test name to the file of the site' );
        $this->assertRefused( "$directory/site.db", 'the file behind the link' );
        // a link to a handed over file with a test name is that file
        symlink( "$directory/one_test.db", "$directory/link.db" );
        $this->startRun( '', '', array( "$directory/one_test.db" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$directory/link.db" ) );
        $this->startRun( '', '', array( "$directory/link.db" ) );
        $this->assertNull( expTestRunDatabase::fileReason( 'sqlite', "$directory/one_test.db" ) );
    }

    public function testTheRunHandsOverTheFilesItNames()
    {
        $this->assertSame( array(), expTestDatabaseGuard::files( array( 'EXP_TEST_SQLSERVER_PASSWORD_FILE' => '/run/secret_test', 'EXP_TEST_DB_FILE' => ' ' ) ) );
        $this->assertSame( array( '%2Fsrv%2Fmy%20site%2Fexp_test.db', rawurlencode( getcwd() . '/var/dfs_test.db' ) ), expTestDatabaseGuard::files( array(
            'EXP_TEST_DB_FILE' => '/srv/my site/exp_test.db', 'EXP_TEST_DFS_FILE' => 'var/dfs_test.db' ) ) );
        $this->assertSame( array( rawurlencode( 'C:\\site\\exp_test.db' ) ), expTestDatabaseGuard::files( array( 'EXP_TEST_DB_FILE' => 'C:\\site\\exp_test.db' ) ) );
    }

    /** A child of the run keeps its files, in whatever directory it starts */
    public function testTheFilesReachTheChildrenOfTheRun()
    {
        putenv( expTestRunDatabase::FILES );
        putenv( 'EXP_TEST_DB_FILE=var/exp_test.db' );
        $before = getcwd();
        try
        {
            chdir( $this->directory );
            $expected = rawurlencode( getcwd() . '/var/exp_test.db' );
            expTestDatabaseGuard::mark();
            $this->assertSame( $expected, getenv( expTestRunDatabase::FILES ) );
            chdir( "$this->directory/settings" );
            expTestDatabaseGuard::mark();
            $this->assertSame( $expected, getenv( expTestRunDatabase::FILES ) );
        }
        finally
        {
            chdir( $before );
            putenv( 'EXP_TEST_DB_FILE' );
        }
    }

    private function assertRefused( $file, $message )
    {
        $this->assertStringStartsWith( self::REFUSAL, (string)expTestRunDatabase::fileReason( 'sqlite', $file ), $message );
    }

    public function testTheListOfNamesDoesNotCountOnTheServerOfASite()
    {
        $this->settings( 'site.ini', "[DatabaseSettings]\nServer=localhost\nPort=33999\nDatabase=exponential\nPassword=x" );
        $this->settings( 'file.ini', "[eZDFSClusteringSettings]\nDBHost=db.example\nDBPort=5432\nDBName=cluster" );
        $this->startRun( '127.0.0.1:33999 db.example:5432 127.0.0.1:3306 other.example:3306', 'exponential' );
        foreach ( array( array( 'mysql', '127.0.0.1', 33999 ), array( 'postgresql', 'db.example', 5432 ), array( 'mysql', '127.0.0.1', 3306 ) ) as $server )
        {
            list( $engine, $host, $port ) = $server;
            $this->assertNotNull( expTestRunDatabase::serverReason( $engine, $host, $port, '', 'exponential' ), "$host:$port" );
            $this->assertNull( expTestRunDatabase::serverReason( $engine, $host, $port, '', 'exp_test_1' ), "$host:$port" );
        }
        $this->assertNull( expTestRunDatabase::serverReason( 'mysql', 'other.example', 3306, '', 'exponential' ) );
    }

    public function testTheRunHandsOverWhatItNames()
    {
        $this->assertSame( array(), expTestDatabaseGuard::servers( array( 'phpunit' ), array( 'EXP_TEST_DB_USER' => 'u', 'EXP_TEST_SITEACCESS' => 'site', 'EXP_TEST_DB_PORT' => '3306' ) ) );
        $this->assertSame( array( '127.0.0.1:3306' ), expTestDatabaseGuard::servers( array( 'x', '--dsn', 'mysql://root@127.0.0.1/testdb' ), array() ) );
        $this->assertSame( array( '127.0.0.1:5432' ), expTestDatabaseGuard::servers( array( 'x', '--dsn=postgresql://postgres@127.0.0.1/testdb' ), array() ) );
        $this->assertSame( array( 'unix:%2Frun%2Ft.sock' ), expTestDatabaseGuard::servers( array(), array( 'EXP_TEST_DB_SOCKET' => '/run/t.sock' ) ) );
        foreach ( array( 'mysql://root@unix(/run/t.sock)/testdb', 'mysql://root@localhost/testdb?socket=/run/t.sock' ) as $dsn )
            $this->assertSame( array( 'unix:%2Frun%2Ft.sock' ), expTestDatabaseGuard::servers( array(), array( 'EXP_LANGUAGE_TEST_DSN' => $dsn ) ), $dsn );
        $this->assertSame( array( '127.0.0.1:3306', 'db.example:26257', '127.0.0.1:4000' ), expTestDatabaseGuard::servers( array(), array(
            'EXP_TEST_DB_HOST' => '127.0.0.1', 'EXP_TEST_PGWIRE_COCKROACHDB_HOST' => 'db.example', 'EXP_TEST_TIDB_HOST' => '127.0.0.1', 'EXP_TEST_PUBLIC_HOST' => 'www.example' ) ) );
        $this->assertSame( array( '127.0.0.1:27018', '127.0.0.1:1521', '127.0.0.1:8080' ), expTestDatabaseGuard::servers( array(), array(
            'EXP_TEST_MONGO_URI' => 'mongodb://127.0.0.1:27018', 'EXP_TEST_DFS_ORACLE_CONNECT' => '127.0.0.1:1521/FREEPDB1', 'EXP_TEST_LIBSQL_URL' => 'http://127.0.0.1:8080' ) ) );
        $this->assertSame( array( '127.0.0.1:1433', '127.0.0.1:3306' ), expTestDatabaseGuard::servers( array(), array(
            'EXP_TEST_ODBC_SQLSERVER' => 'Server=127.0.0.1,1433;Database=master', 'EXP_TEST_ODBC_MYSQL' => 'Server=127.0.0.1;Port=3306;Database=odbctest',
            'EXP_TEST_ODBC_MYSQL_USER' => 'root', 'EXP_TEST_ODBC_LAYER' => 'both' ) ) );
    }

    /**
     * Every file of the kernel that opens a database connection asks expTestRunDatabase, or is listed with the reason.
     */
    public function testEveryConnectionOfTheKernelIsChecked()
    {
        $without = array(
            // reached through eZDB::instance() only, which asks
            'lib/ezdb/classes/expdb2pdotransport.php', 'lib/ezdb/classes/expfirebirdpdotransport.php', 'lib/ezdb/classes/exphanaodbctransport.php',
            'lib/ezdb/classes/expsqlserverpdotransport.php', 'lib/ezdb/classes/expsqlserversqlsrvtransport.php',
            'lib/ezdb/classes/expmysqlwiredb.php', 'lib/ezdb/classes/expodbcnativeconnection.php',
            // SQLite in memory
            'lib/ezdb/classes/expcouchdbdb.php',
            // saved dumps, never the database of a site
            'kernel/classes/migration/expmigrationdiff.php', 'kernel/classes/upgrade/expupgradecaption.php', 'kernel/setup/steps/ezstep_installer.php',
        );
        $root = dirname( __DIR__, 4 );
        $pattern = '/\bmysqli_(real_)?connect\s*\(|\bnew\s+mysqli\b|\bpg_p?connect\s*\(|\bnew\s+\\\\?PDO\s*\(|\bnew\s+\\\\?SQLite3\s*\(|\boci_(new_|p)?connect\s*\(|\bsqlsrv_connect\s*\(|\bodbc_p?connect\s*\(|\bnew\s+\\\\?MongoDB\\\\(Client|Driver\\\\Manager)\b|\bezcDbFactory::create\s*\(/';
        $found = array();
        foreach ( array( 'lib', 'kernel', 'update', 'bin', 'cronjobs' ) as $directory )
        {
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$directory", FilesystemIterator::SKIP_DOTS ) ) as $file )
            {
                if ( $file->getExtension() !== 'php' )
                    continue;
                $source = (string)file_get_contents( $file->getPathname() );
                if ( !preg_match( $pattern, $source ) )
                    continue;
                $code = '';
                foreach ( token_get_all( $source ) as $token )
                    if ( !is_array( $token ) || !in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML ), true ) )
                        $code .= is_array( $token ) ? $token[1] : $token;
                if ( preg_match( $pattern, $code ) && strpos( $code, 'expTestRunDatabase::' ) === false )
                    $found[] = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
            }
        }
        $this->assertSame( array(), array_values( array_diff( $found, $without ) ), 'ask expTestRunDatabase before the connection is opened' );
        $this->assertSame( array(), array_values( array_diff( $without, $found ) ), 'no longer opens one: take it off the list' );
    }
}
