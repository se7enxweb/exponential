<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

// This file holds shared functions for the ezsetup files


if ( !function_exists( 'eZSetupCriticalTests' ) ) {
/*!
 \return an array with tests that need to be run
         and succeed for the setup to continue.
*/
function eZSetupCriticalTests()
{
    $ini = eZINI::instance();
    return $ini->variableArray( 'SetupSettings', 'CriticalTests' );
}
}

if ( !function_exists( 'eZSetupOptionalTests' ) ) {
/*!
 \return an array with tests that when run will give information on finetuning.
*/
function eZSetupOptionalTests()
{
    $ini = eZINI::instance();
    return $ini->variableArray( 'SetupSettings', 'OptionalTests' );
}
}

if ( !function_exists( 'eZSetupDatabaseMap' ) ) {
function eZSetupDatabaseMap()
{
    return array( 'mysqli' => array( 'type' => 'mysqli',
                                     'driver' => 'ezmysqli',
                                     'name' => 'MariaDB / MySQL Improved',
                                     'required_version' => '4.1.1',
                                     'has_demo_data' => true,
                                     'supports_unicode' => true ),
                  'pgsql' => array( 'type' => 'pgsql',
                                    'driver' => 'ezpostgresql',
                                    'name' => 'PostgreSQL',
                                    'required_version' => '8.0',
                                    'has_demo_data' => false,
                                    'supports_unicode' => true ),
                  'sqlite3' => array( 'type' => 'sqlite3',
                                      'driver' => 'sqlite3',
                                      'name' => 'SQLite',
                                      'required_version' => '3.0.1',
                                      'has_demo_data' => true,
                                      'supports_unicode' => true ),
                  'mongodb' => array( 'type' => 'mongodb',
                                      'driver' => 'mongodb',
                                      'name' => 'MongoDB',
                                      'required_version' => '4.0',
                                      'has_demo_data' => false,
                                      'supports_unicode' => true ),
                  // databases that speak the MongoDB wire protocol: the MongoDB driver with the database's profile
                  // (expMongoWireProfile); the wizard treats them as MongoDB ('family') and lists them after it when
                  // PHP has mongodb ('php_extension')
                  'ferretdb' => array( 'type' => 'ferretdb',
                                       'driver' => 'ferretdb',
                                       'family' => 'mongodb', 'php_extension' => 'mongodb',
                                       'name' => 'FerretDB',
                                       'required_version' => '2.0',
                                       'has_demo_data' => false,
                                       'supports_unicode' => true ),
                  'documentdb' => array( 'type' => 'documentdb',
                                         'driver' => 'documentdb',
                                         'family' => 'mongodb', 'php_extension' => 'mongodb',
                                         'name' => 'Amazon DocumentDB',
                                         'required_version' => '5.0',
                                         'has_demo_data' => false,
                                         'supports_unicode' => true ),
                  'cosmosdb' => array( 'type' => 'cosmosdb',
                                       'driver' => 'cosmosdb',
                                       'family' => 'mongodb', 'php_extension' => 'mongodb',
                                       'name' => 'Azure Cosmos DB for MongoDB',
                                       'required_version' => '4.2',
                                       'has_demo_data' => false,
                                       'supports_unicode' => true ),
                  'cosmosdbvcore' => array( 'type' => 'cosmosdbvcore',
                                            'driver' => 'cosmosdbvcore',
                                            'family' => 'mongodb', 'php_extension' => 'mongodb',
                                            'name' => 'Azure Cosmos DB for MongoDB vCore',
                                            'required_version' => '5.0',
                                            'has_demo_data' => false,
                                            'supports_unicode' => true ),
                  // expSQLServerDB in the kernel: sqlsrv, pdo_sqlsrv, PDO_ODBC or pdo_dblib
                  'sqlserver' => array( 'type' => 'sqlserver',
                                        'driver' => 'sqlserver',
                                        'name' => 'Microsoft SQL Server',
                                        'required_version' => '14.0',
                                        'has_demo_data' => false,
                                        'supports_unicode' => true ),
                  // databases that speak the MySQL protocol: the MySQL driver with
                  // the database's profile (expMySQLWireDB); the wizard treats them
                  // as MySQL ('family'), the site gets the type as its driver, and
                  // the database page lists them after MySQL when PHP has mysqli
                  // ('php_extension')
                  'tidb' => array( 'type' => 'tidb',
                                   'driver' => 'tidb',
                                   'family' => 'mysqli', 'php_extension' => 'mysqli',
                                   'name' => 'TiDB',
                                   'required_version' => '5.7.25',
                                   'has_demo_data' => true,
                                   'supports_unicode' => true ),
                  'vitess' => array( 'type' => 'vitess',
                                     'driver' => 'vitess',
                                     'family' => 'mysqli', 'php_extension' => 'mysqli',
                                     'name' => 'Vitess / PlanetScale',
                                     'required_version' => '5.7.0',
                                     'has_demo_data' => true,
                                     'supports_unicode' => true ),
                  'singlestore' => array( 'type' => 'singlestore',
                                          'driver' => 'singlestore',
                                          'family' => 'mysqli', 'php_extension' => 'mysqli',
                                          'name' => 'SingleStore',
                                          'required_version' => '5.7.0',
                                          'has_demo_data' => true,
                                          'supports_unicode' => true ),
                  'xpand' => array( 'type' => 'xpand',
                                    'driver' => 'xpand',
                                    'family' => 'mysqli', 'php_extension' => 'mysqli',
                                    'name' => 'MariaDB Xpand',
                                    'required_version' => '5.0.45',
                                    'has_demo_data' => true,
                                    'supports_unicode' => true ),
                  'aurora' => array( 'type' => 'aurora',
                                     'driver' => 'aurora',
                                     'family' => 'mysqli', 'php_extension' => 'mysqli',
                                     'name' => 'Amazon Aurora MySQL',
                                     'required_version' => '8.0.0',
                                     'has_demo_data' => true,
                                     'supports_unicode' => true ),
                  'percona' => array( 'type' => 'percona',
                                  'driver' => 'percona',
                                  'family' => 'mysqli', 'php_extension' => 'mysqli',
                                  'name' => 'Percona Server',
                                  'required_version' => '8.0.0',
                                  'has_demo_data' => true,
                                  'supports_unicode' => true ),
                  'pxc' => array( 'type' => 'pxc',
                                  'driver' => 'pxc',
                                  'family' => 'mysqli', 'php_extension' => 'mysqli',
                                  'name' => 'Percona XtraDB Cluster',
                                  'required_version' => '8.0.0',
                                  'has_demo_data' => true,
                                  'supports_unicode' => true ),
                  'dolt' => array( 'type' => 'dolt',
                                  'driver' => 'dolt',
                                  'family' => 'mysqli', 'php_extension' => 'mysqli',
                                  'name' => 'Dolt',
                                  'required_version' => '8.0.0',
                                  'has_demo_data' => true,
                                  'supports_unicode' => true ),
                  'oceanbase' => array( 'type' => 'oceanbase',
                                  'driver' => 'oceanbase',
                                  'family' => 'mysqli', 'php_extension' => 'mysqli',
                                  'name' => 'OceanBase (MySQL mode)',
                                  'required_version' => '5.7.25',
                                  'has_demo_data' => true,
                                  'supports_unicode' => true ),
                  // expFirebirdDB in the kernel: pdo_firebird of PHP 8.4 or later, Firebird 4 or 5
                  'firebird' => array( 'type' => 'firebird',
                                       'driver' => 'firebird',
                                       'name' => 'Firebird',
                                       'required_version' => '4.0',
                                       'has_demo_data' => false,
                                       'supports_unicode' => true ),
                  // expDb2DB in the kernel: pdo_ibm, Db2 for LUW 11.5 or 12.1
                  'db2' => array( 'type' => 'db2',
                                  'driver' => 'db2',
                                  'name' => 'IBM Db2',
                                  'required_version' => '11.5',
                                  'has_demo_data' => false,
                                  'supports_unicode' => true ),
                  // expInformixDB in the kernel: pdo_ibm over DRDA, Informix 14.10 or 15
                  'informix' => array( 'type' => 'informix',
                                       'driver' => 'informix',
                                       'name' => 'IBM Informix',
                                       'required_version' => '14.10',
                                       'has_demo_data' => false,
                                       'supports_unicode' => true ),
                  // expHANADB in the kernel: SAP HANA 2.0 SPS 05 or later, or HANA Cloud, over SAP's HANA ODBC
                  // driver through PHP's odbc extension or PDO_ODBC; the database is a schema of the tenant. The
                  // wizard offers it with odbc or pdo_odbc when the driver is registered (expHANADB::isAvailable())
                  'hana' => array( 'type' => 'hana',
                                   'driver' => 'hana',
                                   'name' => 'SAP HANA',
                                   'required_version' => '2.00.050',
                                   'has_demo_data' => false,
                                   'supports_unicode' => true ),
                  // expASEDB in the kernel: SAP ASE 15.7 or 16.0 through FreeTDS (pdo_dblib) or ODBC; not tested
                  // against a server
                  'ase' => array( 'type' => 'ase',
                                  'driver' => 'ase',
                                  'name' => 'SAP ASE (Sybase)',
                                  'required_version' => '15.7',
                                  'has_demo_data' => false,
                                  'supports_unicode' => true ),
                  // expDuckDBDB in the kernel: one DuckDB file, through PHP's FFI extension and libduckdb
                  'duckdb' => array( 'type' => 'duckdb',
                                     'driver' => 'duckdb',
                                     'name' => 'DuckDB',
                                     'required_version' => '1.5',
                                     'has_demo_data' => false,
                                     'supports_unicode' => true ),
                  // expLibSQLDB in the kernel: the SQLite driver over a libSQL server's HTTP API (curl or allow_url_fopen);
                  // required_version: the SQLite the server is built on (sqlite_version()), or PHP's in the embedded file
                  // mode: SQLite's own floor (3.33, UPDATE ... FROM)
                  'libsql' => array( 'type' => 'libsql',
                                     'driver' => 'libsql',
                                     'name' => 'libSQL server (sqld)',
                                     'required_version' => '3.33',
                                     'has_demo_data' => false,
                                     'supports_unicode' => true ),
                  // expTursoDB: the same in Turso's cloud (HTTPS, a database token); listed after libSQL ('php_extension')
                  'turso' => array( 'type' => 'turso',
                                    'driver' => 'turso', 'php_extension' => 'libsql',
                                    'name' => 'Turso',
                                    'required_version' => '3.33',
                                    'has_demo_data' => false,
                                    'supports_unicode' => true ),
                  // expRqliteDB: the SQLite driver over an rqlite cluster's HTTP API (curl); no interactive transactions
                  'rqlite' => array( 'type' => 'rqlite',
                                     'driver' => 'rqlite', 'php_extension' => 'libsql',
                                     'name' => 'rqlite',
                                     'required_version' => '3.33',
                                     'has_demo_data' => false,
                                     'supports_unicode' => true ),
                  // expD1DB: Cloudflare D1 over Cloudflare's REST API (an API token); no interactive transactions
                  'd1' => array( 'type' => 'd1',
                                 'driver' => 'd1', 'php_extension' => 'libsql',
                                 'name' => 'Cloudflare D1',
                                 'required_version' => '3.33',
                                 'has_demo_data' => false,
                                 'supports_unicode' => true ),
                  // expMonetDBDB in the kernel: a MonetDB server, over MAPI in plain PHP (no extension: the wizard lists
                  // it last whenever PHP may open a socket, eZStepDatabaseChoice::typesWithoutExtension())
                  'monetdb' => array( 'type' => 'monetdb',
                                      'driver' => 'monetdb',
                                      'name' => 'MonetDB',
                                      'required_version' => '11.49',
                                      'has_demo_data' => false,
                                      'supports_unicode' => true ),
                  // the driver lives in an extension, activated for the
                  // installation by eZSetupActivateDatabaseExtension()
                  'oci8' => array( 'type' => 'oci8',
                                   'driver' => 'ezoracle',
                                   'extension' => 'ezoracle',
                                   'name' => 'Oracle',
                                   'required_version' => '19.0',
                                   'has_demo_data' => false,
                                   'supports_unicode' => true )
                   ) + eZSetupPostgreSQLWireDatabaseMap() + eZSetupODBCDatabaseMap();
}
}

if ( !function_exists( 'eZSetupODBCDatabaseMap' ) ) {
/**
 * The databases a site can be installed into over ODBC (DatabaseImplementation=odbc, site.ini [ODBCSettings]): one
 * type per dialect, whose 'family' is the database's own type, so every step that treats that database in its own
 * way treats it the same over ODBC. SQL Server and Db2 run on their own drivers with PDO_ODBC as the layer, PostgreSQL
 * and MariaDB/MySQL on expODBCDB (expODBCDB::resolve()). 'odbc_dialect' is [ODBCSettings] Dialect.
 *
 * @return array
 */
function eZSetupODBCDatabaseMap()
{
    $entry = function ( $type, $family, $dialect, $name, $version ) {
        return array( 'type' => $type, 'driver' => 'odbc', 'family' => $family, 'odbc_dialect' => $dialect,
                      'name' => $name, 'required_version' => $version, 'has_demo_data' => false, 'supports_unicode' => true );
    };
    return array( 'odbc_sqlserver' => $entry( 'odbc_sqlserver', 'sqlserver', 'sqlserver', 'Microsoft SQL Server (ODBC)', '14.0' ),
                  'odbc_pgsql' => $entry( 'odbc_pgsql', 'pgsql', 'postgresql', 'PostgreSQL (ODBC)', '10.0' ),
                  'odbc_mysql' => $entry( 'odbc_mysql', 'mysqli', 'mysql', 'MariaDB / MySQL (ODBC)', '5.7.0' ),
                  'odbc_db2' => $entry( 'odbc_db2', 'db2', 'db2', 'IBM Db2 (ODBC)', '11.5' ) );
}
}

if ( !function_exists( 'eZSetupODBCType' ) ) {
/**
 * The wizard type of an ODBC dialect (sqlserver, postgresql, mysql, db2 and their other names), or null for a
 * dialect a site cannot be installed on.
 *
 * @param string $dialect
 * @return string|null
 */
function eZSetupODBCType( $dialect )
{
    $dialect = expODBCDB::normalizeDialect( $dialect );
    foreach ( eZSetupODBCDatabaseMap() as $type => $entry )
        if ( $entry['odbc_dialect'] === $dialect )
            return $type;
    return null;
}
}

if ( !function_exists( 'eZSetupODBCParameters' ) ) {
/**
 * The 'odbc' parameters of eZDB::instance() for the wizard's database_info: its [ODBCSettings] (database_info['odbc'])
 * with the dialect of its type; an empty array for a database that is not reached over ODBC.
 *
 * @param array $databaseInfo PersistenceList['database_info']
 * @return array
 */
function eZSetupODBCParameters( array $databaseInfo )
{
    $map = eZSetupODBCDatabaseMap();
    $type = isset( $databaseInfo['type'] ) ? (string)$databaseInfo['type'] : '';
    if ( !isset( $map[$type] ) )
        return array();
    $options = isset( $databaseInfo['odbc'] ) && is_array( $databaseInfo['odbc'] ) ? $databaseInfo['odbc'] : array();
    $options['Dialect'] = $map[$type]['odbc_dialect'];
    return $options;
}
}

if ( !function_exists( 'eZSetupODBCOptions' ) ) {
/**
 * The [ODBCSettings] of a site installed over ODBC, from kickstart.ini's [database_init] (Driver or ODBCDriver,
 * DataSourceName, ConnectionString, Layer) and the dialect of the wizard type; empty values left out.
 *
 * @param string $type a type of eZSetupODBCDatabaseMap()
 * @param array $data
 * @return array
 */
function eZSetupODBCOptions( $type, array $data )
{
    $map = eZSetupODBCDatabaseMap();
    if ( !isset( $map[$type] ) )
        return array();
    $options = array( 'Dialect' => $map[$type]['odbc_dialect'] );
    $keys = array( 'Driver' => array( 'ODBCDriver', 'Driver' ), 'DataSourceName' => array( 'DataSourceName', 'DSN' ),
                   'ConnectionString' => array( 'ConnectionString' ), 'Layer' => array( 'ODBCLayer', 'Layer' ) );
    foreach ( $keys as $setting => $names )
        foreach ( $names as $name )
            if ( isset( $data[$name] ) && trim( (string)$data[$name] ) !== '' )
            {
                $options[$setting] = trim( (string)$data[$name] );
                break;
            }
    return $options;
}
}

if ( !function_exists( 'eZSetupPostgreSQLWireDatabaseMap' ) ) {
/**
 * The databases of the PostgreSQL wire protocol a site can be installed into (expPostgreSQLWireDB): PHP's pgsql
 * extension, and the PostgreSQL schema with the changes of each database's profile. Their 'family' is pgsql: every
 * step that treats PostgreSQL in its own way treats them the same (eZSetupDatabaseFamily()). Spanner is not listed:
 * it holds data-table connections and imports, not a site.
 *
 * @return array
 */
function eZSetupPostgreSQLWireDatabaseMap()
{
    $entry = function ( $type, $name, $version ) {
        return array( 'type' => $type, 'driver' => $type, 'family' => 'pgsql', 'php_extension' => 'pgsql',
                      'name' => $name, 'required_version' => $version, 'has_demo_data' => false, 'supports_unicode' => true );
    };
    // required_version: what version() says (YugabyteDB: the PostgreSQL it is built on, 11.2 for 2.20)
    return array( 'cockroachdb' => $entry( 'cockroachdb', 'CockroachDB', '23.2' ),
                  'yugabytedb' => $entry( 'yugabytedb', 'YugabyteDB', '11.2' ),
                  'neon' => $entry( 'neon', 'Neon (PostgreSQL)', '14.0' ),
                  'supabase' => $entry( 'supabase', 'Supabase (PostgreSQL)', '14.0' ),
                  'aurorapostgresql' => $entry( 'aurorapostgresql', 'Amazon Aurora PostgreSQL', '13.0' ),
                  // PostgreSQL with an extension of its own (version() says PostgreSQL)
                  'alloydb' => $entry( 'alloydb', 'AlloyDB Omni (PostgreSQL)', '14.0' ),
                  'timescaledb' => $entry( 'timescaledb', 'TimescaleDB (PostgreSQL)', '13.0' ),
                  'citus' => $entry( 'citus', 'Citus / Azure Cosmos DB for PostgreSQL', '13.0' ) );
}
}

if ( !function_exists( 'eZSetupDatabaseFamily' ) ) {
/**
 * The family of a database type of eZSetupDatabaseMap(): pgsql for PostgreSQL and the databases of its wire
 * protocol, the type itself for every other.
 *
 * @param string $type
 * @return string
 */
function eZSetupDatabaseFamily( $type )
{
    $map = eZSetupDatabaseMap();
    return isset( $map[$type]['family'] ) ? $map[$type]['family'] : (string)$type;
}
}

if ( !function_exists( 'eZSetupIsMySQLFamily' ) ) {
/**
 * True for a database type of the wizard that is MySQL or speaks its protocol
 * (TiDB, Vitess, SingleStore, Xpand, Aurora MySQL, Percona Server, Percona XtraDB Cluster, Dolt,
 * OceanBase: the 'family' of their entry
 * in eZSetupDatabaseMap()), and is set up as MySQL is.
 *
 * @param string $type
 * @return bool
 */
function eZSetupIsMySQLFamily( $type )
{
    if ( in_array( $type, array( 'mysql', 'mysqli' ), true ) )
        return true;
    $map = eZSetupDatabaseMap();
    return isset( $map[$type]['family'] ) && $map[$type]['family'] === 'mysqli';
}
}

if ( !function_exists( 'eZSetupActivateDatabaseExtension' ) ) {
/**
 * Loads the settings of the extension that carries the database driver of
 * $databaseInfo (an entry of eZSetupDatabaseMap() with an 'extension' key,
 * Oracle's ezoracle), so the wizard and the kickstarter can connect and
 * create the schema before the extension is active in settings/override.
 * CreateSites then writes it into ActiveExtensions of the new site.
 *
 * @param array $databaseInfo
 * @return bool false when the extension is not installed
 */
function eZSetupActivateDatabaseExtension( $databaseInfo )
{
    if ( !is_array( $databaseInfo ) || empty( $databaseInfo['extension'] ) )
        return true;

    static $activated = array();
    $extension = $databaseInfo['extension'];
    if ( isset( $activated[$extension] ) )
        return true;

    $settingsDir = eZExtension::baseDirectory() . '/' . $extension . '/settings';
    if ( !is_dir( $settingsDir ) )
    {
        eZDebug::writeError( "The $extension extension, which the database driver " . $databaseInfo['driver'] . " needs, is not installed", __FUNCTION__ );
        return false;
    }

    $ini = eZINI::instance();
    if ( !in_array( $extension, $ini->variable( 'ExtensionSettings', 'ActiveExtensions' ) ) )
    {
        // global: INI files read from now on (dbschema.ini ...) see the settings too
        $ini->prependOverrideDir( $settingsDir, true, 'extension:' . $extension, 'extension' );
        $ini->load();
        foreach ( array( 'dbschema.ini', 'file.ini' ) as $iniFile )
        {
            if ( eZINI::isLoaded( $iniFile ) )
                eZINI::resetInstance( $iniFile );
        }
    }
    $activated[$extension] = true;
    return true;
}
}

if ( !function_exists( 'eZSetupFetchPersistenceList' ) ) {
function eZSetupFetchPersistenceList()
{
    $persistenceList = array();
    $http = eZHTTPTool::instance();
    $postVariables = $http->attribute( 'post' );

    foreach ( $postVariables as $name => $value )
    {
        if ( preg_match( '/^P_([a-zA-Z0-9_]+)-([a-zA-Z0-9_]+)$/', $name, $matches ) )
        {
            $persistenceGroup = $matches[1];
            $persistenceName = $matches[2];
            $persistenceList[$persistenceGroup][$persistenceName] = $value;
        }
    }

    return $persistenceList;
}
}

if ( !function_exists( 'eZSetupSetPersistencePostVariable' ) ) {
function eZSetupSetPersistencePostVariable( $var, $value )
{
    $http = eZHTTPTool::instance();
    if ( is_array( $value ) )
    {
        foreach ( $value as $valueKey => $valueItem )
        {
            $http->setPostVariable( 'P_' . $var . '-' . $valueKey, $valueItem );
        }
    }
    else
    {
        $http->setPostVariable( 'P_' . $var . '-0', $value );
    }
}
}

if ( !function_exists( 'eZSetupMergePersistenceList' ) ) {
function eZSetupMergePersistenceList( &$persistenceList, $persistenceDataList )
{
    foreach ( $persistenceDataList as $persistenceData )
    {
        $persistenceName = $persistenceData[0];
        $persistenceValues = $persistenceData[1];
        if ( !isset( $persistenceList[$persistenceName] ) )
        {
            $values =& $persistenceList[$persistenceName];
            foreach ( $persistenceValues as $persistenceValueName => $persistenceValueData )
            {
                $values[$persistenceValueName] = $persistenceValueData['value'];
            }
        }
        else
        {
            $oldValues =& $persistenceList[$persistenceName];
            foreach ( $persistenceValues as $persistenceValueName => $persistenceValueData )
            {
                if ( !isset( $oldValues[$persistenceValueName] ) )
                {
                    $oldValues[$persistenceValueName] = $persistenceValueData['value'];
                }
                else if ( is_array( $persistenceValueData['value'] ) and
                          isset( $persistenceValueData['merge'] ) and
                          $persistenceValueData['merge'] )
                {
                     $merged = array_merge( $oldValues[$persistenceValueName], $persistenceValueData['value'] );
                     if ( isset( $persistenceValueData['unique'] ) and
                          $persistenceValueData['unique'] )
                          $merged = array_unique( $merged );
                     $oldValues[$persistenceValueName] = $merged;
                }
                else
                {
                    $oldValues[$persistenceValueName] = $persistenceValueData['value'];
                }
            }
        }
    }
}
}

if ( !function_exists( 'eZSetupLanguageList' ) ) {
function eZSetupLanguageList( &$languageList, &$defaultLanguage, &$defaultExtraLanguages )
{
    $locales = eZLocale::localeList( true );
    $languageList = array();
    $httpMap   = array();
    $httpMapShort = array();
    // This alias array must be filled in with known names.
    // The key is the value from the locale INI file (HTTP group)
    // and the value is the HTTP alias.
    // The Norwegian locales say nb-NO and nn-NO (BCP 47); a browser asking for
    // the macrolanguage "no" still means Bokmål.
    $httpAliases = array( 'nb-no' => 'no',
                          'no-bokmaal' => 'nb',
                          'no-nynorsk' => 'nn',
                          'ru-ru' => 'ru' );

    foreach ( array_keys( $locales ) as $localeKey )
    {
        $locale =& $locales[$localeKey];
        if ( !$locale->attribute( 'country_variation' ) )
        {
            $languageList[] = $locale;
            $httpLocale = strtolower( $locale->httpLocaleCode() );
            $httpMap[$httpLocale] = $locale;
        }
    }

    // bubble sort language based on language name. bubble bad, but only about 8-9 elements
    for ( $i =0; $i < count( $languageList ); $i++ )
        for ( $n = 0; $n < count( $languageList ) - 1; $n++ )
        {
            if ( strcmp( $languageList[$n]->attribute( 'language_name' ), $languageList[$n+1]->attribute( 'language_name' ) ) > 0 )
            {
                $tmpElement = $languageList[$n];
                $languageList[$n] = $languageList[$n+1];
                $languageList[$n+1] = $tmpElement;
            }
        }

    // A bare language ("de", "en") names no country, and several locales can
    // share it: the one whose country matches the language (de -> ger-DE,
    // fr -> fre-FR, pl -> pol-PL) wins, and for English the language the
    // bundled data is in. The short map above kept only the last locale seen,
    // under its full code, so "de" and "en" matched nothing at all.
    $httpMapShort = array();
    $dataLanguage = eZSetupBundledDataLanguage();
    foreach ( $languageList as $locale )
    {
        $httpLocale = strtolower( $locale->httpLocaleCode() );
        $parts = explode( '-', $httpLocale );
        $short = $parts[0];
        $rank = 2;
        if ( $locale->localeCode() == $dataLanguage )
            $rank = 0;
        else if ( isset( $parts[1] ) && $parts[1] == $short )
            $rank = 1;
        $keys = array( $short );
        if ( isset( $httpAliases[$httpLocale] ) )
            $keys[] = $httpAliases[$httpLocale];
        foreach ( $keys as $key )
        {
            if ( !isset( $httpMapShort[$key] ) || $rank < $httpMapShort[$key][0] )
                $httpMapShort[$key] = array( $rank, $locale );
        }
    }

    $defaultLanguage = false;
    $defaultExtraLanguages = array();
    foreach ( eZSetupParseAcceptLanguage( isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '' ) as $acceptLanguageCode )
    {
        $languageCode = false;
        list( $acceptLanguageShort ) = explode( '-', $acceptLanguageCode );
        if ( isset( $httpMap[$acceptLanguageCode] ) )
            $languageCode = $httpMap[$acceptLanguageCode]->localeCode();
        else if ( isset( $httpMapShort[$acceptLanguageCode] ) )
            $languageCode = $httpMapShort[$acceptLanguageCode][1]->localeCode();
        // de-AT, en-IE: no locale of their own, the language still counts
        else if ( isset( $httpMapShort[$acceptLanguageShort] ) )
            $languageCode = $httpMapShort[$acceptLanguageShort][1]->localeCode();
        if ( !$languageCode )
            continue;
        if ( $defaultLanguage === false )
            $defaultLanguage = $languageCode;
        else
            $defaultExtraLanguages[] = $languageCode;
    }
    if ( $defaultLanguage === false )
    {
        // The language the bundled base data (share/db_data.dba) and the
        // default site package are written in: with eng-GB, a browser that
        // sent no Accept-Language got a site whose objects had no attributes
        // in its primary language, and the package installer aborted
        $defaultLanguage = $dataLanguage;
    }
    $defaultExtraLanguages = array_values( array_unique( array_diff( $defaultExtraLanguages, array( $defaultLanguage ) ) ) );
}
}

if ( !function_exists( 'eZSetupBundledDataLanguage' ) ) {
/*!
 The language the bundled base data (share/db_data.dba) and the default site
 packages are written in: eZStepInstaller::CLEAN_DATA_LANGUAGE where the
 installer defines it, else eng-US.
*/
function eZSetupBundledDataLanguage()
{
    if ( class_exists( 'eZStepInstaller' ) && defined( 'eZStepInstaller::CLEAN_DATA_LANGUAGE' ) )
        return constant( 'eZStepInstaller::CLEAN_DATA_LANGUAGE' );
    return 'eng-US';
}
}

if ( !function_exists( 'eZSetupParseAcceptLanguage' ) ) {
/*!
 \return the language ranges of an Accept-Language header, lower case, most
         preferred first (by q value, then by position); "*" and q=0 dropped.
*/
function eZSetupParseAcceptLanguage( $header )
{
    $ranges = array();
    $position = 0;
    foreach ( explode( ',', (string)$header ) as $item )
    {
        $parts = explode( ';', $item );
        $code = strtolower( trim( $parts[0] ) );
        if ( $code === '' || $code === '*' || !preg_match( '/^[a-z]{1,8}(-[a-z0-9]{1,8})*$/', $code ) )
            continue;
        $q = 1.0;
        for ( $i = 1; $i < count( $parts ); ++$i )
        {
            if ( preg_match( '/^\s*q\s*=\s*([0-9.]+)\s*$/i', $parts[$i], $m ) )
                $q = (float)$m[1];
        }
        if ( $q <= 0 )
            continue;
        $ranges[] = array( $q, $position++, $code );
    }
    usort( $ranges, function( $a, $b )
    {
        if ( $a[0] != $b[0] )
            return $a[0] < $b[0] ? 1 : -1;
        return $a[1] - $b[1];
    } );
    $codes = array();
    foreach ( $ranges as $range )
        $codes[] = $range[2];
    return $codes;
}
}

if ( !function_exists( 'eZSetupValidateLanguageChoice' ) ) {
/*!
 Checks a primary language and a list of additional languages against the
 languages the wizard offers (the locales in share/locale without a variation).

 \return an array: 'errors' (a list of messages, empty when the choice is
         valid), 'primary_language', 'extra_languages' (without the primary,
         duplicates removed, in the order given) and 'languages' (the primary
         first, then the additional ones)
*/
function eZSetupValidateLanguageChoice( $primaryLanguage, $extraLanguages )
{
    $languageList = false;
    $defaultLanguage = false;
    $defaultExtraLanguages = false;
    eZSetupLanguageList( $languageList, $defaultLanguage, $defaultExtraLanguages );
    $offered = array();
    foreach ( $languageList as $locale )
        $offered[] = $locale->localeCode();

    $errors = array();
    $primaryLanguage = is_string( $primaryLanguage ) ? trim( $primaryLanguage ) : '';
    if ( $primaryLanguage === '' )
    {
        $errors[] = ezpI18n::tr( 'design/standard/setup/init', 'Choose a primary language.' );
    }
    else if ( !in_array( $primaryLanguage, $offered, true ) )
    {
        $errors[] = ezpI18n::tr( 'design/standard/setup/init', 'The primary language %1 is not a language this installation has a locale for (share/locale).', null, array( $primaryLanguage ) );
    }

    $extras = array();
    foreach ( (array)$extraLanguages as $extraLanguage )
    {
        if ( !is_string( $extraLanguage ) || trim( $extraLanguage ) === '' )
            continue;
        $extraLanguage = trim( $extraLanguage );
        if ( !in_array( $extraLanguage, $offered, true ) )
        {
            $errors[] = ezpI18n::tr( 'design/standard/setup/init', 'The additional language %1 is not a language this installation has a locale for (share/locale).', null, array( $extraLanguage ) );
            continue;
        }
        if ( $extraLanguage === $primaryLanguage )
        {
            $errors[] = ezpI18n::tr( 'design/standard/setup/init', '%1 is the primary language and cannot also be an additional language. Uncheck it, or choose another primary language.', null, array( $extraLanguage ) );
            continue;
        }
        if ( !in_array( $extraLanguage, $extras, true ) )
            $extras[] = $extraLanguage;
    }

    return array( 'errors' => $errors,
                  'primary_language' => $primaryLanguage,
                  'extra_languages' => $extras,
                  'languages' => $primaryLanguage === '' ? $extras : array_merge( array( $primaryLanguage ), $extras ) );
}
}








?>
