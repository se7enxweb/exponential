<?php
/**
 * File containing the expTestRunDatabase class.
 *
 * A process of a test run opens no database the run did not hand over. tests/bootstrap.php sets the environment
 * variable EXP_TEST_RUN; every process a test starts inherits it, also a command of bin/php that reads the settings of
 * the installation. The kernel asks reason() and its siblings before it opens a connection. Without EXP_TEST_RUN, as on
 * every site, they return null at once.
 *
 * With it a connection is allowed when both hold:
 *
 *  - the server was handed over by the run: host and port, or the socket, are in EXP_TEST_RUN_SERVERS. A database named
 *    "test" on the server of a site is still on the server of a site;
 *  - the database has a test name (isTestName()), or is no site's database (none selected, or the server's own such as
 *    "postgres" and "master"), or is one of EXP_TEST_RUN_NAMES. That list does not count on a server the settings of
 *    the installation name, nor on the local default server of a machine with an installed site.
 *
 * A database that is a file is allowed in var/tmp of the installation, unless its settings name that file. In
 * var/datatable, the directory external connections read files from, it needs a test name; elsewhere in the installation
 * it is refused. Outside it has to be in the system's directory for temporary files or have a test name. Links are followed first. What cannot be read is refused.
 * The database file of a test installation is allowed as a server is: the run hands over that very file
 * (EXP_TEST_RUN_FILES) and the file itself has a test name. A file without one stays refused, handed over or not.
 *
 * The settings of the installation are read from its files (siteDatabases()), so what a test sets for itself does not
 * change them. Settings that a program computes, or an include outside settings/ and extension/, are not seen.
 *
 * Every way to a second server is refused as well: hostaddr and service of PostgreSQL, a failover partner of SQL Server,
 * a data source name of ODBC, and the variables with which a client library replaces the named host (CLIENT_VARIABLES).
 *
 * The variables are read from the environment of the process, never from a request: getenv() is called with local_only,
 * so what a web server or FastCGI passes along is not seen.
 *
 * The class needs no other class and no autoloader: the cluster gateways use it without the kernel.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 * @since 6.0.15
 */

class expTestRunDatabase
{
    /** Set in every process of a test run */
    const VARIABLE = 'EXP_TEST_RUN';

    /** The servers the run hands over, separated by spaces: host:port, or unix: and the rawurlencoded path of a socket */
    const SERVERS = 'EXP_TEST_RUN_SERVERS';

    /** Databases of the run without a test name, separated by spaces */
    const NAMES = 'EXP_TEST_RUN_NAMES';

    /** The database files the run hands over, separated by spaces: rawurlencoded absolute paths */
    const FILES = 'EXP_TEST_RUN_FILES';

    /** Databases of a server that hold no site */
    const SERVER_DATABASES = array( 'postgres', 'template1', 'master', 'tempdb', 'information_schema', 'admin' );

    /** kind of server => port when none is given */
    const PORTS = array( 'mysql' => 3306, 'postgresql' => 5432, 'mongodb' => 27017, 'oracle' => 1521, 'sqlserver' => 1433,
                         'firebird' => 3050, 'db2' => 50000 );

    /** kind of server => words in the names of the engines that speak its protocol, the first match counts */
    const KINDS = array(
        'postgresql' => array( 'postgres', 'pgsql', 'cockroach', 'crdb', 'yugabyte', 'spanner', 'pgadapter', 'neon', 'supabase', 'alloy',
                               'timescale', 'tigerdata', 'citus', 'questdb', 'materialize', 'risingwave', 'crate' ),
        'mysql' => array( 'mysql', 'tidb', 'vitess', 'planetscale', 'singlestore', 'memsql', 'xpand', 'aurora', 'percona', 'pxc', 'xtradb', 'dolt',
                          'oceanbase', 'starrocks', 'doris', 'manticore' ),
        'mongodb' => array( 'mongodb', 'ferret', 'documentdb', 'docdb', 'cosmos' ),
        'oracle' => array( 'oracle' ), 'sqlserver' => array( 'sqlserver', 'mssql', 'sqlsrv' ), 'firebird' => array( 'firebird' ), 'db2' => array( 'db2' ),
    );

    /** Keywords of connection strings, without spaces and underscores, that lead to a server besides the named one or instead of it */
    const SECOND_SERVER = array( 'hostaddr', 'service', 'servicefile', 'failoverpartner', 'dsn', 'filedsn', 'datasource', 'address', 'addr', 'networkaddress' );

    /** kind of server => variables its client library reads itself and that win over the host of the connection */
    const CLIENT_VARIABLES = array( 'postgresql' => array( 'PGHOSTADDR', 'PGSERVICE' ), 'sqlserver' => array( 'TDSHOST', 'TDSPORT' ) );

    /** Engines of [DatabaseSettings] ImplementationAlias that open a file */
    const FILE_ENGINES = array( 'sqlite', 'sqlite3', 'ezsqlite', 'ezsqlite3', 'duckdb', 'msaccess', 'access' );

    /** Engines without a connection */
    const NO_ENGINES = array( '', 'null', 'eznull', 'none' );

    /**
     * Whether this process belongs to a test run.
     *
     * @return bool
     */
    public static function isActive()
    {
        $value = getenv( self::VARIABLE, true );
        return $value !== false && $value !== '';
    }

    /**
     * Why the connection of eZDB::instance() is refused.
     *
     * @param string $engine [DatabaseSettings] DatabaseImplementation
     * @param array $parameters the parameters of the driver: server, port, socket, database, user
     * @return string|null null when it may be opened
     */
    public static function reason( $engine, array $parameters )
    {
        if ( !self::isActive() )
            return null;
        $engine = strtolower( trim( (string)$engine ) );
        $parameters += array( 'server' => '', 'port' => '', 'socket' => '', 'database' => '', 'user' => '' );
        if ( in_array( $engine, self::NO_ENGINES, true ) )
            return null;
        // expODBCDB asks itself: only it knows the connection string
        if ( $engine === 'odbc' )
            return null;
        if ( in_array( $engine, self::FILE_ENGINES, true ) )
        {
            $file = (string)$parameters['database'];
            if ( strpos( $engine, 'sqlite' ) !== false && class_exists( 'eZSQLite3DB' ) )
                $file = eZSQLite3DB::filePath( $file );
            return self::fileReason( $engine, $file );
        }
        if ( isset( $parameters['pdo_dsn'] ) && (string)$parameters['pdo_dsn'] !== '' )
            return self::dsnReason( $parameters['pdo_dsn'], $parameters['user'] );
        if ( strpos( $engine, 'oracle' ) !== false )
            return self::oracleReason( $parameters['database'], $parameters['user'] );
        if ( strpos( (string)$parameters['server'], '://' ) !== false )
            return self::uriReason( $engine, $parameters['server'], $parameters['database'] );
        if ( isset( $parameters['libsql']['URL'] ) && (string)$parameters['libsql']['URL'] !== '' )
            return self::uriReason( $engine, $parameters['libsql']['URL'], $parameters['database'] );
        return self::serverReason( $engine, $parameters['server'], $parameters['port'], $parameters['socket'], $parameters['database'] );
    }

    /**
     * Why a connection to a server is refused.
     *
     * @param string $engine for the message, and for the port when none is given
     * @param string $host
     * @param int|string|false|null $port
     * @param string|false|null $socket the path of a Unix socket
     * @param string|false|null $database
     * @return string|null null when it may be opened
     */
    public static function serverReason( $engine, $host, $port, $socket, $database )
    {
        if ( !self::isActive() )
            return null;
        $kind = self::kind( $engine );
        $second = self::clientVariable( $kind );
        if ( $second !== '' )
            return self::refusal( $engine, $database, "the environment variable $second names another server" );
        $host = trim( (string)$host );
        $socket = trim( (string)$socket );
        // libpq takes this port when none is given
        if ( $kind === 'postgresql' && in_array( trim( (string)$port ), array( '', '0' ), true ) )
            $port = getenv( 'PGPORT', true );
        if ( $kind === 'mysql' )
        {
            // eZMySQLiDB's prefix of a persistent connection
            if ( strncasecmp( $host, 'p:', 2 ) === 0 )
                $host = substr( $host, 2 );
            // with these hosts the client takes the socket, its default one when none is given, and no port
            if ( $host === '' || strtolower( $host ) === 'localhost' )
            {
                if ( $socket !== '' )
                    return self::verdict( $engine, 'unix:' . rawurlencode( $socket ), $socket, $database );
                return self::verdict( $engine, self::address( 'localhost', '', $kind ), 'the default connection of this machine', $database );
            }
        }
        elseif ( $host !== '' && $host[0] === '/' )
        {
            // PostgreSQL: the directory of the socket
            return self::verdict( $engine, 'unix:' . rawurlencode( rtrim( $host, '/' ) ), $host, $database );
        }
        if ( $host === '' )
            return self::refusal( $engine, $database, 'no server named' );
        $address = self::address( $host, $port, $kind );
        return self::verdict( $engine, $address, $address !== null ? $address : 'a server that cannot be read, or without a port', $database );
    }

    /**
     * Why a connection string (mongodb://, http://, libsql:// ...) is refused. Every host of it has to be handed over.
     *
     * @param string $engine
     * @param string $uri
     * @param string|false|null $database
     * @return string|null null when it may be opened
     */
    public static function uriReason( $engine, $uri, $database )
    {
        if ( !self::isActive() )
            return null;
        $scheme = (string)parse_url( trim( (string)$uri ), PHP_URL_SCHEME );
        $second = self::clientVariable( self::kind( $scheme !== '' ? $scheme : $engine ) );
        if ( $second !== '' )
            return self::refusal( $engine, $database, "the environment variable $second names another server" );
        $addresses = self::addressesOfUri( $uri, self::kind( $engine ) );
        if ( count( $addresses ) === 0 )
            return self::refusal( $engine, $database, 'a server that cannot be read' );
        // options of the string: ?host= and ?hostaddr= of PostgreSQL
        if ( preg_match_all( '/[?&]([^=&]+)=/', (string)$uri, $options ) )
            foreach ( $options[1] as $name )
                if ( self::isSecondServer( rawurldecode( $name ) ) || strtolower( rawurldecode( $name ) ) === 'host' )
                    return self::refusal( $engine, $database, 'a second server in the connection string' );
        foreach ( $addresses as $address )
        {
            $reason = self::verdict( $engine, $address, $address, $database );
            if ( $reason !== null )
                return $reason;
        }
        return null;
    }

    /**
     * Why an Oracle connect string is refused: host:port/service only, a TNS alias or descriptor cannot be read here.
     * The service is the server's; a site is the schema of its user, so the user has the test name.
     *
     * @param string $connect
     * @param string $user
     * @return string|null null when it may be opened
     */
    public static function oracleReason( $connect, $user )
    {
        if ( !self::isActive() )
            return null;
        if ( !preg_match( '#^(?://)?([A-Za-z0-9._-]+|\[[0-9A-Fa-f:]+\])(?::(\d+))?/([A-Za-z0-9._\$\#-]+)$#D', trim( (string)$connect ), $m ) )
            return self::refusal( 'oracle', '', 'a server that cannot be read' );
        $address = self::address( $m[1], $m[2], 'oracle' );
        if ( !self::isHandedOver( $address ) )
            return self::refusal( 'oracle', $m[3], $address );
        // not in the message: the name is that of an account
        return self::isAllowedName( $user, $address ) && (string)$user !== '' ? null : self::refusal( 'oracle', $m[3], $address . ', a user without a test name' );
    }

    /**
     * Why a PDO data source name or an ODBC connection string is refused.
     *
     * @param string $dsn with its prefix: mysql:, pgsql:, sqlite:, sqlsrv:, dblib:, oci:, firebird:, ibm:, odbc:
     * @param string|null $user
     * @return string|null null when it may be opened
     */
    public static function dsnReason( $dsn, $user = '' )
    {
        if ( !self::isActive() )
            return null;
        $dsn = trim( (string)$dsn );
        $colon = strpos( $dsn, ':' );
        $driver = $colon === false ? '' : strtolower( substr( $dsn, 0, $colon ) );
        $rest = $colon === false ? '' : substr( $dsn, $colon + 1 );
        // pdo_pgsql separates with a space as well
        if ( $driver === 'pgsql' )
            $rest = preg_replace( '/\s+(?=[a-z_]+\s*=)/i', ';', $rest );
        $values = self::keywords( $rest );
        if ( strncmp( $driver, 'sqlite', 6 ) !== 0 && self::hasSecondServer( $rest ) )
            return self::refusal( $driver, '', 'a second server in the connection string' );
        $get = function ( array $names ) use ( $values )
        {
            foreach ( $names as $name )
                if ( isset( $values[$name] ) && $values[$name] !== '' )
                    return $values[$name];
            return '';
        };
        switch ( $driver )
        {
            case 'sqlite':
            case 'sqlite2':
                return self::fileReason( 'sqlite', $rest );
            case 'mysql':
                return self::serverReason( 'mysql', $get( array( 'host' ) ), $get( array( 'port' ) ), $get( array( 'unix_socket' ) ), $get( array( 'dbname' ) ) );
            case 'pgsql':
                return self::serverReason( 'postgresql', isset( $values['host'] ) ? $values['host'] : '', isset( $values['port'] ) ? $values['port'] : '', '',
                                           isset( $values['dbname'] ) ? $values['dbname'] : '' );
            case 'oci':
                return self::oracleReason( $get( array( 'dbname' ) ), $user );
            case 'firebird':
                if ( preg_match( '#^([A-Za-z0-9._-]+)(?:/(\d+))?:(.+)$#D', $get( array( 'dbname' ) ), $m ) )
                    return self::serverReason( 'firebird', $m[1], $m[2], '', $m[3] );
                return self::refusal( 'firebird', '', 'a server that cannot be read' );
            case 'odbc':
            case 'sqlsrv':
            case 'dblib':
            case 'ibm':
            case 'informix':
                return self::keywordsReason( $driver, $values );
        }
        return self::refusal( 'PDO', '', 'a server that cannot be read' );
    }

    /**
     * Why the connection keywords of ODBC and SQL Server are refused.
     *
     * @param string $driver
     * @param array $values keyword in lower case => value
     * @return string|null
     */
    private static function keywordsReason( $driver, array $values )
    {
        $odbcDriver = strtolower( isset( $values['driver'] ) ? $values['driver'] : '' );
        $database = '';
        foreach ( array( 'database', 'dbname', 'db', 'schema' ) as $name )
            if ( $database === '' && isset( $values[$name] ) )
                $database = $values[$name];
        // a file: the ODBC drivers of SQLite and Access
        if ( isset( $values['dbq'] ) )
            return self::fileReason( 'odbc', $values['dbq'] );
        if ( strpos( $odbcDriver, 'sqlite' ) !== false )
            return self::fileReason( 'odbc', $database );
        // psqlodbc uses libpq, FreeTDS reads its own variables
        $kind = $driver === 'sqlsrv' || $driver === 'dblib' || preg_match( '/sql server|freetds|tds/', $odbcDriver ) ? 'sqlserver' : ( preg_match( '/postgres|psql/', $odbcDriver ) ? 'postgresql' : '' );
        $second = self::clientVariable( $kind );
        if ( $second !== '' )
            return self::refusal( $driver, $database, "the environment variable $second names another server" );
        $address = self::addressOfKeywords( $values, $driver === 'sqlsrv' || $driver === 'dblib' || strpos( $odbcDriver, 'sql server' ) !== false ? 'sqlserver' : '' );
        // DSN=name and the like: the server is in a file of the machine
        if ( $address === null )
            return self::refusal( $driver, $database, 'a server that cannot be read' );
        return self::verdict( $driver, $address, $address, $database );
    }

    /**
     * Why a database file is refused.
     *
     * @param string $engine
     * @param string $file ':memory:' or a path, relative to the current directory
     * @return string|null null when it may be opened
     */
    public static function fileReason( $engine, $file )
    {
        if ( !self::isActive() )
            return null;
        $file = (string)$file;
        if ( $file === ':memory:' )
            return null;
        $path = self::realPath( $file );
        if ( $path === null )
            return self::refusal( $engine, '', 'a file that cannot be read' );
        // the name of the file the links lead to, not of a directory above it
        $hasTestName = self::isTestName( pathinfo( $path, PATHINFO_FILENAME ) );
        if ( $hasTestName )
            foreach ( self::words( self::FILES ) as $handedOver )
                if ( $path === self::realPath( rawurldecode( $handedOver ) ) )
                    return null;
        foreach ( self::siteDatabases() as $site )
            foreach ( $site['files'] as $named )
                if ( $path === self::realPath( $named ) )
                    return self::refusal( $engine, basename( $path ), 'the file the settings of the installation name' );
        foreach ( self::installations() as $root )
            if ( self::isInside( $path, $root ) )
                return self::isInside( $path, "$root/var/tmp" )
                       || ( self::isInside( $path, "$root/var/datatable" ) && $hasTestName ) ? null
                     : self::refusal( $engine, basename( $path ), 'a file of the installation outside var/tmp' );
        $temporary = self::realPath( sys_get_temp_dir() );
        if ( ( $temporary !== null && self::isInside( $path, $temporary ) ) || $hasTestName )
            return null;
        return self::refusal( $engine, basename( $path ), 'a file outside the directory for temporary files, without a test name' );
    }

    /**
     * Whether a database name says that it is one for tests: "test", "tests", "testdb", "exptest" or "dfstest" as one
     * of its words (exp_test_12, language_test, /data/exp_test.fdb), not contest, latest_shop or testimonials.
     *
     * @param string $name
     * @return bool
     */
    public static function isTestName( $name )
    {
        return is_string( $name ) && preg_match( '/(^|[^a-z0-9])(exp|dfs)?test(s|db)?([^a-z0-9]|$)/iD', $name ) === 1;
    }

    /**
     * The addresses of a connection string, as they are in EXP_TEST_RUN_SERVERS.
     *
     * @param string $uri
     * @param string $kind for the port when none is given; '' takes it from the scheme
     * @return string[] empty when it cannot be read
     */
    public static function addressesOfUri( $uri, $kind = '' )
    {
        // the account is dropped at the last @ before the path: a password may hold one
        if ( !preg_match( '#^([a-z][a-z0-9+.-]*)://((?:[^/?\#]*@)?unix\([^)]+\)|[^/?\#]*)[^?]*(?:\?(.*))?$#isD', trim( (string)$uri ), $m ) )
            return array();
        // the DSNs of the tests name the socket as an option
        if ( isset( $m[3] ) && preg_match( '/(?:^|&)(?:unix_)?socket=([^&]+)/', $m[3], $option ) )
            return array( 'unix:' . rawurlencode( rawurldecode( $option[1] ) ) );
        $scheme = strtolower( $m[1] );
        $at = strrpos( $m[2], '@' );
        $hosts = $at === false ? $m[2] : substr( $m[2], $at + 1 );
        if ( strpos( $scheme, 'mongodb' ) === 0 )
            $kind = 'mongodb';
        elseif ( $kind === '' )
            $kind = self::kind( $scheme );
        $addresses = array();
        foreach ( explode( ',', $hosts ) as $host )
        {
            if ( preg_match( '/^unix\((.+)\)$/D', $host, $socket ) )
                $address = 'unix:' . rawurlencode( $socket[1] );
            elseif ( stripos( $host, '%2f' ) === 0 )
                $address = 'unix:' . rawurlencode( rawurldecode( $host ) );
            elseif ( preg_match( '/^(\[[0-9a-f:]+\]|[^:]+)(?::(\d+))?$/iD', $host, $parts ) )
            {
                $port = isset( $parts[2] ) ? $parts[2] : '';
                if ( $port === '' && ( $scheme === 'https' || $scheme === 'http' || $scheme === 'libsql' ) )
                    $port = $scheme === 'http' ? 80 : 443;
                $address = self::address( $parts[1], $port, $kind );
            }
            else
                $address = null;
            if ( $address === null )
                return array();
            $addresses[] = $address;
        }
        return $addresses;
    }

    /**
     * host:port of the keywords of a connection string (Server=127.0.0.1,1433;Database=...).
     *
     * @param array $values keyword in lower case => value
     * @param string $kind for the port when none is given
     * @return string|null null when it cannot be read
     */
    public static function addressOfKeywords( array $values, $kind = '' )
    {
        $server = '';
        foreach ( array( 'server', 'host', 'hostname', 'servernode', 'exahost' ) as $name )
            if ( $server === '' && isset( $values[$name] ) )
                $server = $values[$name];
        $server = preg_replace( '/^tcp:/i', '', $server );
        $port = isset( $values['port'] ) ? $values['port'] : '';
        // one instance of SQL Server on this machine, by its name: Microsoft's (localdb)\Name
        if ( preg_match( '/^\(localdb\)\\\\[A-Za-z0-9_-]+$/iD', $server ) )
            return strtolower( $server );
        if ( preg_match( '/^([A-Za-z0-9._-]+)[,:](\d+)$/D', $server, $m ) )
            list( , $server, $port ) = $m;
        return self::address( $server, $port, $kind );
    }

    /**
     * The keywords of a connection string.
     *
     * @param string $string Name=value;Name={value}
     * @return array name in lower case => value
     */
    public static function keywords( $string )
    {
        $values = array();
        if ( preg_match_all( '/\s*([^=;]+?)\s*=\s*(?:\{((?:[^}]|\}\})*)\}|([^;]*))\s*(?:;|$)/', (string)$string, $matches, PREG_SET_ORDER ) )
            foreach ( $matches as $m )
                $values[strtolower( $m[1] )] = isset( $m[3] ) ? trim( $m[3] ) : str_replace( '}}', '}', $m[2] );
        return $values;
    }

    /**
     * Whether a connection string names a second server: a keyword of SECOND_SERVER, or a keyword of the server twice. Which
     * of two counts differs between the drivers.
     *
     * @param string $string
     * @return bool
     */
    private static function hasSecondServer( $string )
    {
        $names = array();
        if ( preg_match_all( '/\s*([^=;]+?)\s*=\s*(?:\{(?:[^}]|\}\})*\}|[^;]*)\s*(?:;|$)/', (string)$string, $matches ) )
            $names = array_map( 'strtolower', $matches[1] );
        // Service is the port of an Informix server
        $informix = preg_match( '/driver\s*=[^;]*informix/i', (string)$string ) === 1;
        foreach ( $names as $name )
            if ( self::isSecondServer( $name ) && !( $informix && $name === 'service' ) )
                return true;
        foreach ( array_count_values( $names ) as $name => $count )
            if ( $count > 1 && in_array( $name, array( 'server', 'host', 'hostname', 'servernode', 'exahost', 'port', 'unix_socket', 'database', 'dbname' ), true ) )
                return true;
        return false;
    }

    private static function isSecondServer( $keyword )
    {
        return in_array( preg_replace( '/[\s_]+/', '', strtolower( (string)$keyword ) ), self::SECOND_SERVER, true );
    }

    /**
     * The variable of the environment that sends the client library to a server besides the named one.
     *
     * @param string $kind
     * @return string its name, '' when none is set
     */
    private static function clientVariable( $kind )
    {
        if ( isset( self::CLIENT_VARIABLES[$kind] ) )
            foreach ( self::CLIENT_VARIABLES[$kind] as $name )
                if ( (string)getenv( $name, true ) !== '' )
                    return $name;
        return '';
    }

    /**
     * host:port in the form of EXP_TEST_RUN_SERVERS.
     *
     * @param string $host
     * @param int|string|false|null $port
     * @param string $kind a key of PORTS, for the port when none is given
     * @return string|null null when the host is none or the port is not known
     */
    public static function address( $host, $port, $kind = '' )
    {
        $host = strtolower( trim( (string)$host ) );
        $port = trim( (string)$port );
        if ( ( $port === '' || $port === '0' ) && isset( self::PORTS[$kind] ) )
            $port = (string)self::PORTS[$kind];
        if ( strpos( $host, ':' ) !== false && filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) )
            $host = "[$host]";
        if ( !preg_match( '/^([a-z0-9]([a-z0-9._-]*[a-z0-9])?|\[[0-9a-f:]+\])$/D', $host ) || !preg_match( '/^[1-9]\d{0,4}$/D', $port ) )
            return null;
        return "$host:$port";
    }

    /**
     * The kind of server behind an engine, '' when it has a port of its own that is not known here.
     *
     * @param string $engine
     * @return string a key of PORTS or ''
     */
    private static function kind( $engine )
    {
        $engine = strtolower( (string)$engine );
        // YugabyteDB's other name, a part of "mysql"
        if ( $engine === 'ysql' )
            return 'postgresql';
        foreach ( self::KINDS as $kind => $words )
            foreach ( $words as $word )
                if ( strpos( $engine, $word ) !== false )
                    return $kind;
        return '';
    }

    /**
     * @param string $engine
     * @param string|null $address as in EXP_TEST_RUN_SERVERS
     * @param string $where for the message
     * @param string|false|null $database
     * @return string|null
     */
    private static function verdict( $engine, $address, $where, $database )
    {
        if ( !self::isHandedOver( $address ) )
            return self::refusal( $engine, $database, $where );
        // a quote or a semicolon ends the name in a connection string, and a second server can follow
        if ( preg_match( '/[\'"=;{}]/', (string)$database ) || ( strpos( (string)$database, '\\' ) !== false && self::kind( $engine ) !== 'firebird' ) )
            return self::refusal( $engine, $database, "$where, a database name with characters of a connection string" );
        return self::isAllowedName( $database, $address ) ? null : self::refusal( $engine, $database, "$where, a database without a test name" );
    }

    private static function isHandedOver( $address )
    {
        return $address !== null && in_array( $address, self::words( self::SERVERS ), true );
    }

    private static function isAllowedName( $database, $address )
    {
        $database = trim( (string)$database );
        return $database === '' || self::isTestName( $database ) || in_array( strtolower( $database ), self::SERVER_DATABASES, true )
            || ( in_array( $database, self::words( self::NAMES ), true ) && !self::isServerOfASite( $address ) );
    }

    /**
     * Whether a server may hold a site of this machine: the settings of the installation name it, or it is the local
     * default MySQL server and the installation is set up.
     *
     * @param string $address as in EXP_TEST_RUN_SERVERS
     * @return bool
     */
    private static function isServerOfASite( $address )
    {
        $sites = self::siteDatabases();
        if ( count( $sites ) === 0 )
            return false;
        $address = self::sameHost( $address );
        $default = (string)ini_get( 'mysqli.default_socket' );
        if ( $address === 'localhost:3306' || ( $default !== '' && $address === 'unix:' . rawurlencode( $default ) ) )
            return true;
        foreach ( $sites as $site )
            if ( in_array( $address, array_map( array( __CLASS__, 'sameHost' ), $site['servers'] ), true ) )
                return true;
        return false;
    }

    /** The three names of this machine as one, to compare servers */
    private static function sameHost( $address )
    {
        return preg_replace( '/^(127\.0\.0\.1|\[::1\]):/', 'localhost:', (string)$address );
    }

    /**
     * The databases the settings of the installation name, read from the files: [DatabaseSettings] of site.ini and
     * [eZDFSClusteringSettings] of file.ini in settings/override, settings/siteaccess and the extensions. The defaults
     * of settings/site.ini are no installed site.
     *
     * @return array[] one per file: servers (string[], as in EXP_TEST_RUN_SERVERS) and files (string[], absolute paths)
     */
    private static function siteDatabases()
    {
        static $found = array();
        $roots = self::installations();
        $key = implode( "\n", $roots );
        if ( isset( $found[$key] ) )
            return $found[$key];
        $found[$key] = array();
        foreach ( $roots as $root )
            foreach ( array( 'settings/override', 'settings/siteaccess/*', 'extension/*/settings', 'extension/*/settings/override', 'extension/*/settings/siteaccess/*' ) as $directory )
                foreach ( array( 'site' => 'DatabaseSettings', 'file' => 'eZDFSClusteringSettings' ) as $ini => $group )
                    foreach ( array( '.ini', '.ini.append', '.ini.append.php', '.ini.php' ) as $suffix )
                        foreach ( glob( "$root/$directory/$ini$suffix" ) ?: array() as $file )
                        {
                            $site = self::siteDatabase( (string)@file_get_contents( $file ), $group, $root );
                            if ( $site !== null )
                                $found[$key][] = $site;
                        }
        return $found[$key];
    }

    /**
     * @param string $text of a settings file
     * @param string $group
     * @param string $root of the installation
     * @return array|null null when the file names no database and no server
     */
    private static function siteDatabase( $text, $group, $root )
    {
        $values = array();
        $current = '';
        foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line )
        {
            if ( preg_match( '/^\s*\[([^\]]+)\]\s*$/', $line, $m ) )
                $current = $m[1];
            elseif ( $current === $group && preg_match( '/^\s*(?:DB)?(Database|Name|Server|Host|Port|Socket)\s*=\s*(.*?)\s*$/', $line, $m ) )
                $values[$m[1]] = $m[2];
        }
        $get = function ( $one, $other ) use ( $values )
        {
            $value = isset( $values[$one] ) ? $values[$one] : ( isset( $values[$other] ) ? $values[$other] : '' );
            return $value === 'disabled' ? '' : $value;
        };
        $database = $get( 'Database', 'Name' );
        $host = $get( 'Server', 'Host' );
        $port = $get( 'Port', '' );
        $socket = $get( 'Socket', '' );
        if ( $database === '' && $host === '' && $socket === '' )
            return null;
        $servers = $socket !== '' ? array( 'unix:' . rawurlencode( $socket ) ) : array();
        if ( strpos( $host, '://' ) !== false )
            $servers = array_merge( $servers, self::addressesOfUri( $host ) );
        elseif ( $host !== '' && $host[0] === '/' )
            $servers[] = 'unix:' . rawurlencode( rtrim( $host, '/' ) );
        elseif ( $port !== '' )
            $servers[] = self::address( $host !== '' ? $host : 'localhost', $port );
        else
            // the engine may be set in another file: every default port of that host
            foreach ( array_keys( self::PORTS ) as $kind )
                $servers[] = self::address( $host !== '' ? $host : 'localhost', '', $kind );
        $files = array();
        if ( $database !== '' && $database !== ':memory:' )
            $files = $database[0] === '/' || preg_match( '#^[A-Za-z]:[\\\\/]#', $database ) ? array( $database )
                   : array( "$root/var/storage/sqlite3/$database", "$root/$database" );
        return array( 'servers' => array_values( array_filter( $servers ) ), 'files' => $files );
    }

    /**
     * @param string $variable
     * @return string[]
     */
    private static function words( $variable )
    {
        return preg_split( '/\s+/', (string)getenv( $variable, true ), -1, PREG_SPLIT_NO_EMPTY );
    }

    /**
     * The message of a refused connection: variable, engine, database and server, no account.
     */
    private static function refusal( $engine, $database, $where )
    {
        $engine = preg_replace( '/[^A-Za-z0-9_-]/', '', (string)$engine );
        // what looks like an account in front of a name stays out
        $database = preg_replace( '/^.*@/s', '', trim( (string)$database ) );
        $database = preg_match( '/^[A-Za-z0-9_.:\/\\\\ -]{1,200}$/D', $database ) ? "'$database'" : ( $database === '' ? '(none named)' : '(name not shown)' );
        return self::VARIABLE . " is set: this process belongs to a test run, and the $engine database $database ($where) was not handed over by the run. "
             . 'No connection was opened. Name a database server for tests with --dsn (tests/runtests.php) or EXP_TEST_DB_HOST and EXP_TEST_DB_PORT, '
             . 'or EXP_TEST_DB_SOCKET, or the variable of the engine, or a database file with EXP_TEST_DB_FILE; the database needs a test name.';
    }

    /**
     * The installations whose files no test opens: the one this code belongs to and the one the test run started in.
     *
     * @return string[]
     */
    private static function installations()
    {
        $roots = array( self::realPath( dirname( __DIR__, 3 ) ) );
        $run = (string)getenv( self::VARIABLE, true );
        if ( $run !== '' && is_dir( $run ) )
            $roots[] = self::realPath( $run );
        return array_values( array_unique( array_filter( $roots ) ) );
    }

    /**
     * The path with every link followed; the file itself does not have to exist.
     *
     * @param string $path
     * @return string|null null when it cannot be told: a NUL byte, a URI, a link to nothing, a directory that cannot be read
     */
    private static function realPath( $path )
    {
        if ( $path === '' || strpos( $path, "\0" ) !== false || preg_match( '#^[a-z][a-z0-9+.-]+:(?!\\\\)#i', $path ) )
            return null;
        $real = realpath( $path );
        // on Windows the target of a link comes back as it was written: short names and further links in it stay
        for ( $pass = 0; $real !== false && $pass < 40; ++$pass )
        {
            $next = realpath( $real );
            if ( $next === $real )
                return self::slashes( $real );
            $real = $next;
        }
        if ( $pass > 0 )
            return null;
        if ( is_link( $path ) || in_array( basename( $path ), array( '', '.', '..' ), true ) )
            return null;
        $parent = dirname( $path );
        if ( $parent === $path )
            return null;
        $parent = self::realPath( $parent );
        return $parent === null ? null : rtrim( $parent, '/' ) . '/' . basename( $path );
    }

    private static function slashes( $path )
    {
        return DIRECTORY_SEPARATOR === '\\' ? strtolower( str_replace( '\\', '/', $path ) ) : $path;
    }

    private static function isInside( $path, $directory )
    {
        return $path === $directory || strncmp( $path, rtrim( $directory, '/' ) . '/', strlen( rtrim( $directory, '/' ) ) + 1 ) === 0;
    }
}
