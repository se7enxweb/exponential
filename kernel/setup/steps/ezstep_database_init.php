<?php
/**
 * File containing the eZStepDatabaseInit class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZStepDatabaseInit ezstep_database_init.php
  \brief The class eZStepDatabaseInit does

*/

class eZStepDatabaseInit extends eZStepInstaller
{
    /**
     * Constructor
     *
     * @param eZTemplate $tpl
     * @param eZHTTPTool $http
     * @param eZINI $ini
     * @param array $persistenceList
     */
    public function __construct( $tpl, $http, $ini, &$persistenceList )
    {
        parent::__construct( $tpl, $http, $ini, $persistenceList, 'database_init', 'Database init' );
    }

    function processPostData()
    {
        $databaseMap = eZSetupDatabaseMap();
        // Get database parameters from input form.
        if ( $this->Http->hasPostVariable( 'eZSetupDatabaseServer' ) )
            $this->PersistenceList['database_info']['server'] = $this->Http->postVariable( 'eZSetupDatabaseServer' );
        if ( $this->Http->hasPostVariable( 'eZSetupDatabasePort' ) )
            $this->PersistenceList['database_info']['port'] = $this->Http->postVariable( 'eZSetupDatabasePort' );
        if ( $this->Http->hasPostVariable( 'eZSetupDatabaseName' ) )
            $this->PersistenceList['database_info']['dbname'] = $this->Http->postVariable( 'eZSetupDatabaseName' );
        if ( $this->Http->hasPostVariable( 'eZSetupDatabaseUser' ) )
            $this->PersistenceList['database_info']['user'] = $this->Http->postVariable( 'eZSetupDatabaseUser' );
        if ( $this->Http->hasPostVariable( 'eZSetupDatabaseSocket' ) )
            $this->PersistenceList['database_info']['socket'] = $this->Http->postVariable( 'eZSetupDatabaseSocket' );
        if ( !isset( $this->PersistenceList['database_info']['socket'] ) )
            $this->PersistenceList['database_info']['socket'] = false;
        if ( !isset( $this->PersistenceList['database_info']['database'] ) )
            $this->PersistenceList['database_info']['database'] = false;
        // SQLite's form has no server, port, user or password: every later
        // step reads them, so they are kept as empty values, not left out
        foreach ( array( 'server', 'port', 'user', 'password', 'dbname' ) as $key )
        {
            if ( !isset( $this->PersistenceList['database_info'][$key] ) )
                $this->PersistenceList['database_info'][$key] = '';
        }
        if ( $this->PersistenceList['database_info']['type'] == 'sqlite3' )
        {
            // A file, not a server: nothing of a server's is used or written
            // to the settings, whatever a form (or an earlier MySQL choice) left
            $this->resetSQLiteServerFields();
            $this->PersistenceList['database_info']['dbname'] = trim( $this->PersistenceList['database_info']['dbname'] );
            if ( $this->PersistenceList['database_info']['dbname'] === '' )
                $this->PersistenceList['database_info']['dbname'] = eZStepInstaller::SQLITE_DEFAULT_FILE_NAME;
        }
        if ( $this->PersistenceList['database_info']['type'] == 'duckdb' )
        {
            // DuckDB too: one file in var/storage/duckdb, opened through FFI, no server
            $this->resetSQLiteServerFields();
            $this->PersistenceList['database_info']['dbname'] = trim( $this->PersistenceList['database_info']['dbname'] );
            if ( $this->PersistenceList['database_info']['dbname'] === '' )
                $this->PersistenceList['database_info']['dbname'] = self::DUCKDB_DEFAULT_FILE_NAME;
        }

        $this->Error = 0;
        $dbStatus = false;

        // libSQL and Turso: the page's own fields (the server or the embedded file, TLS, the CA file, the auth token),
        // checked before the connection test below
        if ( in_array( $this->PersistenceList['database_info']['type'], array( 'libsql', 'turso', 'rqlite', 'd1' ), true )
             && $this->Http->hasPostVariable( 'eZSetupLibSQLPage' ) )
        {
            if ( !$this->readLibSQLFields() )
            {
                $this->Error = eZStepInstaller::DB_ERROR_LIBSQL_SETTINGS;
                eZLog::write( "eZStepDatabaseInit: libSQL settings refused (" . $this->PersistenceList['database_info']['libsql_problem'] . ")", 'setup.log' );
                return false;
            }
        }
        // Get password
        $password = $this->PersistenceList['database_info']['password'];

        if ( $this->Http->hasPostVariable( 'eZSetupDatabasePassword' ) )
        {
            $password = $this->Http->postVariable( 'eZSetupDatabasePassword' );
            $this->PersistenceList['database_info']['password'] = $password;
        }

        $databaseChoice = false;

        // Check database connection
        $databaseInfo = $this->PersistenceList['database_info'];
        $databaseInfo['info'] = $databaseMap[$databaseInfo['type']];
        if ( isset( $this->PersistenceList['regional_info'] ) )
        {
            $regionalInfo = $this->PersistenceList['regional_info'];
        }
        else
        {
            $regionalInfo = '';
        }

        $this->PersistenceList['database_info']['password'] = $password;

        $result = $this->checkDatabaseRequirements( false );

        $this->PersistenceList['database_info']['version'] = $result['db_version'];
        if ( isset( $result['db_required_version'] ) )
            $this->PersistenceList['database_info']['required_version'] = $result['db_required_version'];
        if ( !$result['status'] )
        {
            $this->Error = $result['error_code'];
            $dbInfo = $this->PersistenceList['database_info'];
            $dbLog = "eZStepDatabaseInit: connection check failed (error code {$result['error_code']}) for server '{$dbInfo['server']}', user '{$dbInfo['user']}', db '{$dbInfo['dbname']}' (type '{$dbInfo['type']}')";
            eZLog::write( $dbLog, 'setup.log' );
            return false;
        }

        $db = $result['db_instance'];
        $this->PersistenceList['database_info']['use_unicode'] = $result['use_unicode'];

        // A standalone MongoDB server has no transactions: the next page says so, the setup goes on
        $this->PersistenceList['database_info']['no_transactions'] = false;
        if ( method_exists( $db, 'transactionSupport' ) )
        {
            $support = $db->transactionSupport();
            $this->PersistenceList['database_info']['no_transactions'] = $support['reason'] === 'standalone';
            if ( $support['reason'] === 'standalone' )
                eZLog::write( 'eZStepDatabaseInit: this MongoDB server is standalone and has no transactions; a replica set, one of a '
                    . 'single member is enough, protects against half saved content', 'setup.log' );
        }

        // SQLite: the file named here is the site's database. It exists now
        // (opening it created it), and whether it holds tables already is
        // asked on the Site details page, with the choices MySQL gets there.
        if ( $databaseInfo['type'] == 'sqlite3' )
        {
            $this->PersistenceList['database_info_available'] = array( $this->PersistenceList['database_info']['dbname'] );
            return true;
        }

        // For MySQL/MariaDB, if the user explicitly provided a database name, we do
        // not need to enumerate available databases (which requires the global SHOW
        // DATABASES privilege and may access the 'mysql' system database). We can
        // simply use the named database directly.
        // PostgreSQL the same: the connection above went to the named database.
        // Oracle the same: Database is the connect string of the schema to use
        // SQL Server and Firebird the same: the login is tested against the named database
        // DuckDB the same: the database is the file named
        // Db2 and Informix the same: the login is tested against the named database
        // libSQL and Turso the same: the server holds the one database the name stands for
        // SAP HANA the same: the database is the schema (made when it does not exist); SAP ASE as SQL Server
        if ( ( in_array( eZSetupDatabaseFamily( $databaseInfo['type'] ), array( 'mysql', 'mysqli', 'pgsql', 'oci8', 'sqlserver', 'firebird', 'duckdb', 'db2', 'informix', 'libsql', 'turso', 'rqlite', 'd1', 'hana', 'ase', 'monetdb' ) ) || eZSetupIsMySQLFamily( $databaseInfo['type'] ) ) &&
             !empty( $databaseInfo['dbname'] ) )
        {
            $this->PersistenceList['database_info_available'] = array( $databaseInfo['dbname'] );
            return true;
        }

        try
        {
            $availDatabases = $db->availableDatabases();
        }
        catch ( Exception $e )
        {
            $dbInfo = $this->PersistenceList['database_info'];
            eZLog::write( "eZStepDatabaseInit: availableDatabases() failed for server '{$dbInfo['server']}', user '{$dbInfo['user']}', db '{$dbInfo['dbname']}' (type '{$dbInfo['type']}') exception: " . get_class( $e ) . ' - ' . $e->getMessage(), 'setup.log' );
            $availDatabases = null;
        }

        if ( $availDatabases === false ) // not possible to determine if username and password is correct here
        {
            return true;
        }
        else if ( is_countable( $availDatabases ) && count( $availDatabases ) > 0 ) // login succeeded, and at least one database available
        {
            $this->PersistenceList['database_info_available'] = $availDatabases;
            return true;
        }
        else if ( $availDatabases === null && $db->isConnected() === true )
        {
            // availableDatabases() failed (e.g. SHOW DATABASES denied) but we are still
            // connected. If we have an explicit database name, use that; otherwise there
            // is genuinely no database available.
            if ( !empty( $databaseInfo['dbname'] ) )
            {
                $this->PersistenceList['database_info_available'] = array( $databaseInfo['dbname'] );
                return true;
            }
            $this->Error = eZStepInstaller::DB_ERROR_NO_DATABASES;
            return false;
        }

        $this->Error = eZStepInstaller::DB_ERROR_CONNECTION_FAILED;

        return false;
    }

    function init()
    {
        if ( $this->hasKickstartData() )
        {
            $data = $this->kickstartData();

            // Fill in database info in persistence list
            // This is needed for db requirement check
            $this->PersistenceList['database_info']['server'] = isset( $data['Server'] ) ? $data['Server'] : '';
            $this->PersistenceList['database_info']['port'] = isset( $data['Port'] ) ? $data['Port'] : '';
            $this->PersistenceList['database_info']['dbname'] = $data['Database'];
            $this->PersistenceList['database_info']['user'] = isset( $data['User'] ) ? $data['User'] : '';
            $this->PersistenceList['database_info']['password'] = isset( $data['Password'] ) ? $data['Password'] : '';
            $this->PersistenceList['database_info']['socket'] = isset( $data['Socket'] ) ? $data['Socket'] : '';
            $this->PersistenceList['database_info']['database'] = $data['Database'];
            // A MySQL-wire database: TLS ([MySQLWireSettings] of the site; kickstart.ini SSL, SSLCA)
            if ( isset( $this->PersistenceList['database_info']['type'] ) && eZSetupIsMySQLFamily( $this->PersistenceList['database_info']['type'] )
                 && !in_array( $this->PersistenceList['database_info']['type'], array( 'mysql', 'mysqli' ), true ) )
            {
                $options = array();
                foreach ( array( 'SSL', 'SSLCA' ) as $key )
                    if ( isset( $data[$key] ) && trim( (string)$data[$key] ) !== '' )
                        $options[$key] = trim( (string)$data[$key] );
                $this->PersistenceList['database_info']['mysqlwire'] = $options;
            }
            // SQL Server: the connection's encryption ([SQLServerSettings] of the site); over ODBC its layer too
            if ( isset( $this->PersistenceList['database_info']['type'] ) && eZSetupDatabaseFamily( $this->PersistenceList['database_info']['type'] ) == 'sqlserver' )
            {
                $options = array();
                foreach ( array( 'Encrypt', 'TrustServerCertificate' ) as $key )
                    if ( isset( $data[$key] ) && trim( (string)$data[$key] ) !== '' )
                        $options[$key] = trim( (string)$data[$key] );
                if ( $this->PersistenceList['database_info']['type'] != 'sqlserver' )
                    $options['Layer'] = 'pdo_odbc';
                $this->PersistenceList['database_info']['sqlserver'] = $options;
            }
            // A database over ODBC: [ODBCSettings] of the site (Dialect, Driver, DataSourceName, ConnectionString, Layer)
            if ( isset( $this->PersistenceList['database_info']['type'] ) && eZSetupODBCOptions( $this->PersistenceList['database_info']['type'], $data ) )
            {
                $odbc = eZSetupODBCOptions( $this->PersistenceList['database_info']['type'], $data );
                $this->PersistenceList['database_info']['odbc'] = $odbc;
                if ( isset( $odbc['Driver'] ) && isset( $this->PersistenceList['database_info']['sqlserver'] ) )
                    $this->PersistenceList['database_info']['sqlserver']['ODBCDriver'] = $odbc['Driver'];
            }
            // The databases of the PostgreSQL wire protocol: TLS and the pooler ([PostgreSQLWireSettings] of the site)
            if ( isset( $this->PersistenceList['database_info']['type'] ) && eZSetupDatabaseFamily( $this->PersistenceList['database_info']['type'] ) == 'pgsql'
                 && $this->PersistenceList['database_info']['type'] != 'pgsql' )
            {
                $options = array();
                foreach ( array( 'SSLMode', 'SSLRootCert', 'Pooler', 'Endpoint' ) as $key )
                    if ( isset( $data[$key] ) && trim( (string)$data[$key] ) !== '' )
                        $options[$key] = trim( (string)$data[$key] );
                $this->PersistenceList['database_info']['postgresql_wire'] = $options;
            }
            // libSQL and Turso: the server's URL and TLS ([LibSQLSettings] of the site); the token is the Password
            if ( isset( $this->PersistenceList['database_info']['type'] ) && in_array( $this->PersistenceList['database_info']['type'], array( 'libsql', 'turso', 'rqlite', 'd1' ), true ) )
            {
                $options = array();
                foreach ( array( 'URL', 'TLS', 'Mode', 'CAFile' ) as $key )
                    if ( isset( $data[$key] ) && trim( (string)$data[$key] ) !== '' )
                        $options[$key] = trim( (string)$data[$key] );
                $this->PersistenceList['database_info']['libsql'] = $options;
            }

            $result = $this->checkDatabaseRequirements( false );

            $this->PersistenceList['database_info']['version'] = $result['db_version'];
            if ( isset( $result['db_required_version'] ) )
            {
                $this->PersistenceList['database_info']['required_version'] = $result['db_required_version'];
            }
            if ( !$result['status'] )
            {
                $this->Error = $result['error_code'];
                $dbInfo = $this->PersistenceList['database_info'];
                $dbLog = "eZStepDatabaseInit (kickstart): connection check failed (error code {$result['error_code']}) for server '{$dbInfo['server']}', user '{$dbInfo['user']}', db '{$dbInfo['dbname']}' (type '{$dbInfo['type']}')";
                eZLog::write( $dbLog, 'setup.log' );
                return false;
            }

            $this->PersistenceList['database_info']['use_unicode'] = $result['use_unicode'];

            return $this->kickstartContinueNextStep();
        }

        // If using windows installer, set standard values, and continue
/*        if ( eZSetupTestInstaller() == 'windows' )
        {
            $this->PersistenceList['database_info']['server'] = 'localhost';
            $this->PersistenceList['database_info']['user'] = 'root';
            $this->PersistenceList['database_info']['password'] = '';
            return true;
        }*/

        $config = eZINI::instance( 'setup.ini' );
        // setup.ini [DatabaseSettings] Default<Setting>, or Default<Setting>_<type>
        // for the chosen system (PostgreSQL: user postgres, port 5432, not root)
        $type = isset( $this->PersistenceList['database_info']['type'] ) ? $this->PersistenceList['database_info']['type'] : '';
        foreach ( array( 'server' => 'DefaultServer', 'port' => 'DefaultPort', 'dbname' => 'DefaultName',
                         'user' => 'DefaultUser', 'password' => 'DefaultPassword' ) as $key => $setting )
        {
            if ( isset( $this->PersistenceList['database_info'][$key] ) and
                 $this->PersistenceList['database_info'][$key] )
                continue;
            $this->PersistenceList['database_info'][$key] = $config->hasVariable( 'DatabaseSettings', $setting . '_' . $type )
                ? $config->variable( 'DatabaseSettings', $setting . '_' . $type )
                : $config->variable( 'DatabaseSettings', $setting );
        }
        if ( !isset( $this->PersistenceList['database_info']['socket'] ) )
            $this->PersistenceList['database_info']['socket'] = '';

        if ( $this->PersistenceList['database_info']['type'] == 'sqlite3' )
        {
            // The server defaults above (localhost, root) are not SQLite's; the
            // file name is kept when one was given (the page shown again after
            // an error), except the server database's default name
            $this->resetSQLiteServerFields();
            $dbName = trim( (string)$this->PersistenceList['database_info']['dbname'] );
            if ( $dbName === '' or $dbName == $config->variable( 'DatabaseSettings', 'DefaultName' ) )
                $this->PersistenceList['database_info']['dbname'] = eZStepInstaller::SQLITE_DEFAULT_FILE_NAME;
        }

        if ( $this->Http->postVariable( 'eZSetup_current_step' ) == 'SiteDetails' ) // Failed to connect to tables in database
        {
            $this->Error = eZStepInstaller::DB_ERROR_CONNECTION_FAILED;
        }

        return false; // Always show database initialization
    }

    function display()
    {
        $databaseMap = eZSetupDatabaseMap();

        $dbError = 0;
        $dbNotEmpty = 0;
        if ( $this->Error )
        {
            $dbError = $this->databaseErrorInfo( array( 'error_code' => $this->Error,
                                                        'database_info' => $this->PersistenceList['database_info'] ) );
        }

        $databaseInfo = $this->PersistenceList['database_info'];
        $databaseInfo['info'] = $databaseMap[$databaseInfo['type']];
        $databaseInfo['table']['is_empty'] = $this->DBEmpty;
        if ( isset( $this->PersistenceList['regional_info'] ) )
        {
            $regionalInfo = $this->PersistenceList['regional_info'];
        }
        else
        {
            $regionalInfo = '';
        }

        $this->Tpl->setVariable( 'db_error', $dbError );
        $this->Tpl->setVariable( 'database_info', $databaseInfo );
        $this->Tpl->setVariable( 'regional_info', $regionalInfo );
        $this->Tpl->setVariable( 'db_not_empty', $dbNotEmpty );
        $this->Tpl->setVariable( 'database_directory', $databaseInfo['type'] == 'duckdb' ? expDuckDBDB::STORAGE_DIRECTORY : eZSQLite3DB::STORAGE_DIRECTORY );
        // libSQL and Turso: the page's own fields, never the token itself (only whether one is kept)
        if ( in_array( $databaseInfo['type'], array( 'libsql', 'turso', 'rqlite', 'd1' ), true ) )
        {
            $setupIni = eZINI::instance( 'setup.ini' );
            $libsql = isset( $databaseInfo['libsql'] ) && is_array( $databaseInfo['libsql'] ) ? $databaseInfo['libsql'] : array();
            $defaultMode = $setupIni->hasVariable( 'DatabaseSettings', 'DefaultMode_libsql' ) ? $setupIni->variable( 'DatabaseSettings', 'DefaultMode_libsql' ) : 'remote';
            $defaultFile = $setupIni->hasVariable( 'DatabaseSettings', 'DefaultFile_libsql' ) ? $setupIni->variable( 'DatabaseSettings', 'DefaultFile_libsql' ) : self::LIBSQL_DEFAULT_FILE_NAME;
            $mode = in_array( $databaseInfo['type'], array( 'turso', 'rqlite', 'd1' ), true ) ? 'remote' : ( isset( $libsql['Mode'] ) ? $libsql['Mode'] : $defaultMode );
            $this->Tpl->setVariable( 'libsql', array(
                'mode' => $mode === 'file' ? 'file' : 'remote',
                'url' => isset( $libsql['URL'] ) ? $libsql['URL'] : '',
                'tls' => $databaseInfo['type'] === 'turso' || ( isset( $libsql['TLS'] ) ? $libsql['TLS'] === 'enabled' : (string)$databaseInfo['port'] === '443' ),
                'cafile' => isset( $libsql['CAFile'] ) ? $libsql['CAFile'] : '',
                'file' => $mode === 'file' && (string)$databaseInfo['dbname'] !== '' ? $databaseInfo['dbname'] : $defaultFile,
                'token_kept' => !empty( $databaseInfo['libsql_token_sealed'] ),
                'turso' => $databaseInfo['type'] === 'turso' ) );
        }

        $result = array();
        // Display template
        $result['content'] = $this->Tpl->fetch( 'design:setup/init/database_init.tpl' );
        $result['path'] = array( array( 'text' => ezpI18n::tr( 'design/standard/setup/init',
                                                          'Database initialization' ),
                                        'url' => false ) );
        return $result;
    }

    /**
     * Reads the libSQL / Turso fields of the database page into database_info: libsql (Mode, URL, TLS, CAFile, as
     * exp:install writes [LibSQLSettings]), the file name of the embedded mode (dbname), and the auth token, sealed
     * (expSetupSecret) into libsql_token_sealed. The token is never kept in clear text in the answers, which go back to
     * the browser in hidden fields: an empty token field keeps the one given before. False with libsql_problem (url,
     * server, port, cafile, token, sealing, sqlite3) when a value is not valid.
     *
     * @return bool
     */
    function readLibSQLFields()
    {
        $info =& $this->PersistenceList['database_info'];
        $post = function ( $name ) {
            return $this->Http->hasPostVariable( $name ) ? trim( (string)$this->Http->postVariable( $name ) ) : '';
        };
        $turso = $info['type'] === 'turso';
        $mode = !in_array( $info['type'], array( 'turso', 'rqlite', 'd1' ), true ) && $post( 'eZSetupLibSQLMode' ) === 'file' ? 'file' : 'remote';
        $settings = array( 'Mode' => $mode );
        $info['libsql_problem'] = '';
        unset( $info['connect_error'] );
        // the token never stays in the answers in clear text
        $info['password'] = '';
        $problem = '';
        if ( $mode === 'file' )
        {
            if ( !class_exists( 'SQLite3' ) )
                $problem = 'sqlite3';
            $file = $post( 'eZSetupLibSQLFile' );
            $this->resetSQLiteServerFields();
            $info['dbname'] = $file !== '' ? $file : self::LIBSQL_DEFAULT_FILE_NAME;
            $info['database'] = $info['dbname'];
            unset( $info['libsql_token_sealed'] );
        }
        else
        {
            $url = $post( 'eZSetupLibSQLURL' );
            $server = trim( (string)$info['server'] );
            $port = trim( (string)$info['port'] );
            if ( $url !== '' )
            {
                if ( !preg_match( '#^(https?|libsql|wss?)://[A-Za-z0-9.\-\[\]:]+(:\d{1,5})?/?$#i', $url ) )
                    $problem = 'url';
                $settings['URL'] = $url;
            }
            elseif ( $server === '' || !preg_match( '/^[A-Za-z0-9.:_\[\]-]{1,253}$/', $server ) )
                $problem = 'server';
            if ( $problem === '' && $port !== '' && ( !ctype_digit( $port ) || (int)$port < 1 || (int)$port > 65535 ) )
                $problem = 'port';
            $settings['TLS'] = $turso || $post( 'eZSetupLibSQLTLS' ) === '1' ? 'enabled' : 'disabled';
            $ca = $post( 'eZSetupLibSQLCAFile' );
            if ( $ca !== '' )
            {
                if ( $problem === '' && ( $ca[0] !== '/' || !is_file( $ca ) || !is_readable( $ca ) ) )
                    $problem = 'cafile';
                $settings['CAFile'] = $ca;
            }
            $token = $this->Http->hasPostVariable( 'eZSetupLibSQLToken' ) ? (string)$this->Http->postVariable( 'eZSetupLibSQLToken' ) : '';
            if ( trim( $token ) !== '' )
            {
                $sealed = expSetupSecret::seal( trim( $token ), eZStepInstaller::LIBSQL_TOKEN_PURPOSE );
                if ( $sealed === null )
                    $problem = $problem !== '' ? $problem : 'sealing';
                else
                    $info['libsql_token_sealed'] = $sealed;
            }
            if ( $problem === '' && $turso && empty( $info['libsql_token_sealed'] ) )
                $problem = 'token';
            $name = trim( (string)$info['dbname'] );
            $info['dbname'] = $name !== '' ? $name : 'exponential';
            $info['database'] = $info['dbname'];
            $info['user'] = '';
            $info['socket'] = '';
        }
        $info['libsql'] = $settings;
        $info['libsql_problem'] = $problem;
        return $problem === '';
    }

    /** The file of libSQL's embedded mode when none is named (setup.ini [DatabaseSettings] DefaultFile_libsql) */
    const LIBSQL_DEFAULT_FILE_NAME = 'exponential-libsql.db';
    /** The file of a DuckDB site when none is named (install.php and setup.ini [DatabaseSettings] DefaultName_duckdb) */
    const DUCKDB_DEFAULT_FILE_NAME = 'exponential.duckdb';

    public $Error = 0;
    public $DBEmpty = true;
}

?>
