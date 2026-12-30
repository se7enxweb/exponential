<?php
/**
 * File containing the expTestDatabaseGuard class.
 *
 * A test run opens no database server it was not given. The kernel's default connection (settings/site.ini) is MySQL on
 * localhost, root without a password: a test that forgets to set its own connection, or code that runs after the test
 * took it away (a shutdown handler), would reach the server of the machine the tests run on.
 *
 * tests/bootstrap.php calls apply(): unless the run names a server, the local MySQL socket every connection to
 * "localhost" uses is a path that does not exist, so the default connection fails at once as on a machine without a
 * server. A run names a server with
 *
 *   tests/runtests.php --dsn <server>          the database jobs
 *   EXP_TEST_DB_HOST, _PORT, _SOCKET, _USER    the server of the throwaway databases (ezpThrowawayDatabase)
 *   EXP_TEST_SITEACCESS                        the siteaccess of the live tests (ezpLiveInstallation)
 *
 * The database file of an installation made for tests (SQLite) is handed over with EXP_TEST_DB_FILE, the one of its
 * cluster (eZDFS) with EXP_TEST_DFS_FILE. The file needs a test name.
 *
 * apply() also marks the process and every process it starts as part of a test run (EXP_TEST_RUN) and lists the servers
 * the run hands over (EXP_TEST_RUN_SERVERS). The kernel refuses every other server and the database files of the
 * installation: expTestRunDatabase. Handed over are the server of --dsn and the ones the variables of the live tests
 * name with host or socket (servers()). A user or a siteaccess alone names none.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 2 ) . '/lib/ezdb/classes/exptestrundatabase.php';

class expTestDatabaseGuard
{
    /** The socket that does not exist; the name shows in the error of a refused connection */
    const NO_SOCKET = '/nonexistent/this-test-run-names-no-database-server.sock';

    /** The environment variables that name a server for the default connection */
    const VARIABLES = array( 'EXP_TEST_DB_HOST', 'EXP_TEST_DB_PORT', 'EXP_TEST_DB_SOCKET', 'EXP_TEST_DB_USER', 'EXP_TEST_SITEACCESS' );

    /** The environment variables that name a database file */
    const FILE_VARIABLES = array( 'EXP_TEST_DB_FILE', 'EXP_TEST_DFS_FILE' );

    /** Ports of the servers the live tests name with a host only: <name> in EXP_TEST_<name>_HOST => port */
    const PORTS = array(
        'DB' => 3306, 'MYSQL' => 3306, 'PGSQL' => 5432, 'SQLSERVER' => 1433, 'HANA' => 39041, 'FIREBIRD' => 3050, 'DB2' => 50000, 'INFORMIX' => 9089,
        'CLICKHOUSE' => 8123, 'MONETDB' => 50000, 'CASSANDRA' => 9042, 'SCYLLADB' => 9042, 'COUCHBASE' => 8093, 'COUCHDB' => 5984,
        'NEO4J' => 7474, 'ARANGODB' => 8529, 'SURREALDB' => 8000, 'NEPTUNE' => 8182,
        'TIDB' => 4000, 'STARROCKS' => 9030, 'DORIS' => 9030, 'MANTICORE' => 9306, 'VITESS' => 3306, 'SINGLESTORE' => 3306, 'XPAND' => 3306,
        'AURORA' => 3306, 'PERCONA' => 3306, 'PXC' => 3306, 'DOLT' => 3306, 'OCEANBASE' => 2881,
        'PGWIRE_COCKROACHDB' => 26257, 'PGWIRE_YUGABYTEDB' => 5433, 'PGWIRE_QUESTDB' => 8812, 'PGWIRE_MATERIALIZE' => 6875, 'PGWIRE_RISINGWAVE' => 4566,
    );

    /**
     * Databases of the live jobs without a test name. They count only together with a server that was handed over, and
     * not on a server of the installation (expTestRunDatabase): live sites use some of these names. A new test
     * database gets a test name, not an entry here.
     */
    const NAMES = array(
        'exp', 'EXP', 'EXPLIVE', 'explive', 'exponential', 'exp_live', 'exp_live_dt', 'exponential.exp_live', 'exponential.exp_live_dt',
        'EXP_CI', 'EXP_LIVE_TEST', 'exp_mongowire', 'odbctest', 'default', 'Manticore', 'qdb', 'materialize', 'dev', 'doc',
    );

    /**
     * The servers the run hands over: --dsn and the variables of the live tests.
     *
     * @param string[] $arguments the command line
     * @param array $environment name => value
     * @return string[] as in EXP_TEST_RUN_SERVERS
     */
    public static function servers( array $arguments, array $environment )
    {
        $servers = array();
        $arguments = array_values( $arguments );
        foreach ( $arguments as $i => $argument )
        {
            if ( $argument === '--dsn' && isset( $arguments[$i + 1] ) )
                $servers = array_merge( $servers, expTestRunDatabase::addressesOfUri( $arguments[$i + 1] ) );
            elseif ( strncmp( (string)$argument, '--dsn=', 6 ) === 0 )
                $servers = array_merge( $servers, expTestRunDatabase::addressesOfUri( substr( $argument, 6 ) ) );
        }
        foreach ( $environment as $name => $value )
        {
            $value = trim( (string)$value );
            if ( $value === '' || !preg_match( '/^EXP_(TEST|LANGUAGE_TEST|MONGOWIRE)_/', $name ) )
                continue;
            if ( preg_match( '/_(DSN|URI|URL)$/D', $name ) || $name === 'EXP_TEST_IMPORT_MYSQL' )
                $servers = array_merge( $servers, expTestRunDatabase::addressesOfUri( $value ) );
            elseif ( preg_match( '/_CONNECT$/D', $name ) )
                $servers = array_merge( $servers, expTestRunDatabase::addressesOfUri( 'oracle://' . ltrim( $value, '/' ) ) );
            elseif ( preg_match( '/_SOCKET$/D', $name ) )
                $servers[] = 'unix:' . rawurlencode( $value );
            elseif ( preg_match( '/^EXP_TEST_(.+)_HOST$/D', $name, $m ) )
                $servers[] = $value[0] === '/' ? 'unix:' . rawurlencode( rtrim( $value, '/' ) )
                                               : expTestRunDatabase::address( $value, self::port( $m[1], $environment ) );
            elseif ( preg_match( '/^EXP_TEST_ODBC_(?!LAYER$)/', $name ) && strpos( $value, '=' ) !== false && !preg_match( '/_(USER|PASSWORD|DRIVER)$/D', $name ) )
                $servers[] = expTestRunDatabase::addressOfKeywords( expTestRunDatabase::keywords( $value ),
                                                                    array( 'SQLSERVER' => 'sqlserver', 'POSTGRESQL' => 'postgresql', 'MYSQL' => 'mysql' )[substr( $name, 14 )] ?? '' );
        }
        return array_values( array_unique( array_filter( $servers ) ) );
    }

    /**
     * The port of EXP_TEST_<name>_HOST: EXP_TEST_<name>_PORT, else the one its test kit takes.
     *
     * @param string $name
     * @param array $environment
     * @return int|string '' when it is not known
     */
    private static function port( $name, array $environment )
    {
        if ( isset( $environment["EXP_TEST_{$name}_PORT"] ) && trim( (string)$environment["EXP_TEST_{$name}_PORT"] ) !== '' )
            return $environment["EXP_TEST_{$name}_PORT"];
        if ( isset( self::PORTS[$name] ) )
            return self::PORTS[$name];
        return strncmp( $name, 'PGWIRE_', 7 ) === 0 ? 5432 : '';
    }

    /**
     * The database files the run hands over (FILE_VARIABLES), as absolute paths: a child may run in another directory.
     *
     * @param array $environment name => value
     * @return string[] as in EXP_TEST_RUN_FILES
     */
    public static function files( array $environment )
    {
        $files = array();
        foreach ( self::FILE_VARIABLES as $name )
        {
            $file = isset( $environment[$name] ) ? trim( (string)$environment[$name] ) : '';
            if ( $file === '' )
                continue;
            if ( !preg_match( '#^(/|\\\\|[A-Za-z]:[\\\\/])#', $file ) )
                $file = getcwd() . '/' . $file;
            $files[] = rawurlencode( $file );
        }
        return array_values( array_unique( $files ) );
    }

    /**
     * Marks this process and the ones it starts as part of a test run. A child of a run keeps what it was handed.
     */
    public static function mark()
    {
        $servers = array_merge( preg_split( '/\s+/', (string)getenv( expTestRunDatabase::SERVERS ), -1, PREG_SPLIT_NO_EMPTY ),
                                self::servers( isset( $_SERVER['argv'] ) ? (array)$_SERVER['argv'] : array(), getenv() ) );
        $files = preg_split( '/\s+/', (string)getenv( expTestRunDatabase::FILES ), -1, PREG_SPLIT_NO_EMPTY );
        // a child keeps the files of its run: its directory may be another one
        if ( count( $files ) === 0 )
            $files = self::files( getenv() );
        if ( (string)getenv( expTestRunDatabase::VARIABLE ) === '' )
            putenv( expTestRunDatabase::VARIABLE . '=' . dirname( __DIR__, 2 ) );
        putenv( expTestRunDatabase::SERVERS . '=' . implode( ' ', array_unique( $servers ) ) );
        putenv( expTestRunDatabase::NAMES . '=' . implode( ' ', self::NAMES ) );
        putenv( expTestRunDatabase::FILES . '=' . implode( ' ', $files ) );
    }

    /**
     * Whether the run names a database server.
     *
     * @param string[] $arguments the command line
     * @param array $environment name => value
     * @return bool
     */
    public static function isServerNamed( array $arguments, array $environment )
    {
        foreach ( $arguments as $argument )
            if ( $argument === '--dsn' || strncmp( (string)$argument, '--dsn=', 6 ) === 0 )
                return true;
        foreach ( self::VARIABLES as $name )
            if ( isset( $environment[$name] ) && trim( (string)$environment[$name] ) !== '' )
                return true;
        return false;
    }

    /**
     * Marks the run (mark()) and refuses the default connection for this process unless the run names a server.
     *
     * @return bool whether it is refused
     */
    public static function apply()
    {
        self::mark();
        if ( self::isServerNamed( isset( $_SERVER['argv'] ) ? (array)$_SERVER['argv'] : array(), getenv() ) )
            return false;
        if ( extension_loaded( 'mysqli' ) )
            ini_set( 'mysqli.default_socket', self::NO_SOCKET );
        return true;
    }
}
