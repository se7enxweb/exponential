<?php
/**
 * File containing the expDataConnections class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The named database connections of the installation (doc/eng-us/features/6.0/data-tables.md, "Connections"):
 *
 *   site          the installation's own database (always there)
 *   <identifier>  a connection made in the administration (a row of exp_data_connection), or one an extension
 *                 declares in datatable.ini [Connection_<identifier>] (read-only in the administration)
 *
 * Engines: SQLite (a file in one of [ConnectionSettings] SQLiteDirectories), MySQL/MariaDB, PostgreSQL, Oracle (the
 * ezoracle handler when active, else PDO oci), Microsoft SQL Server (PDO sqlsrv, dblib or odbc), MongoDB, any database
 * through ODBC (expODBCDB; the SQL dialect in the options), MS Access through ODBC (expMSAccessDB; the file in one of
 * the SQLiteDirectories), Apache Cassandra and ScyllaDB (expCassandraDB, expScyllaDB; Database is the keyspace),
 * Couchbase (expCouchbaseDB; Database is bucket.scope) and Apache CouchDB (expCouchDBDB; Database is the CouchDB
 * database), the graph databases Neo4j, Amazon Neptune, ArangoDB and SurrealDB (expGraphDB), and as import sources
 * only Amazon DynamoDB, Google Firestore and Datastore and Azure Cosmos DB (expCloudNoSQLSources) and the key-value
 * stores; a server may be remote. The password is the name of a secret of the kernel's secret store (expSecrets).
 *
 *   $db = expDataConnections::db( 'archive' );          // an eZDBInterface of its own, one per connection and request
 *   $result = expDataConnections::test( 'archive' );    // ok, engine, version, tables, ms, error (secrets masked)
 *   $db = expDataConnections::dbFor( MyRow::definition() ); // the connection a persistent class declares
 *
 * Every connection is its own eZDB instance (eZDB::instance( ..., true ) for the engines the kernel has a driver for,
 * expPDODB for the others), opened on first use in a request and closed when the next request begins: a Velocity
 * worker never keeps a socket from one request to the next, nor one opened by its parent before the fork.
 *
 * A persistent class names its connection in its definition() ('connection' => 'archive'), or the settings do
 * (datatable.ini [ClassSettings] Connection[<class>]=archive); eZPersistentObject then reads and writes it there.
 *
 * @since 6.0.15
 * @package kernel
 */
class expDataConnections
{
    /** The installation's own database */
    const SITE = 'site';

    /** An identifier: lower case letters, digits and _, starting with a letter */
    const IDENTIFIER_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/';

    /** @var array identifier => eZDBInterface opened in this request */
    protected static $open = array();

    /** @var string the request the open connections belong to */
    protected static $requestKey = '';

    /** @var array|null class name => identifier, from the settings */
    protected static $classMap = null;

    /** @var array|null tests: identifier => descriptor instead of the settings and the table */
    protected static $override = null;

    /**
     * Every engine a connection can use, and what it takes.
     *
     * @return array key => array( label, kind (relational, document, widecolumn, keyvalue, graph), ez (the site.ini alias), pdo (drivers), port, file,
     *               class: the driver class of an engine reached through ODBC (PDO_ODBC or PHP's odbc extension), and
     *               source: the import command or reader of an engine that is an import source only (never opened as a database) )
     */
    public static function engineTypes()
    {
        return array(
            'sqlite' => array( 'label' => 'SQLite', 'kind' => 'relational', 'ez' => 'sqlite3', 'pdo' => array( 'sqlite' ), 'port' => 0, 'file' => true ),
            'mysql' => array( 'label' => 'MySQL / MariaDB', 'kind' => 'relational', 'ez' => 'ezmysqli', 'pdo' => array( 'mysql' ), 'port' => 3306, 'file' => false ),
            'postgresql' => array( 'label' => 'PostgreSQL', 'kind' => 'relational', 'ez' => 'ezpostgresql', 'pdo' => array( 'pgsql' ), 'port' => 5432, 'file' => false ),
            'oracle' => array( 'label' => 'Oracle', 'kind' => 'relational', 'ez' => 'ezoracle', 'pdo' => array( 'oci' ), 'port' => 1521, 'file' => false ),
            'sqlserver' => array( 'label' => 'Microsoft SQL Server', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'sqlsrv', 'dblib', 'odbc' ), 'port' => 1433, 'file' => false ),
            'mongodb' => array( 'label' => 'MongoDB', 'kind' => 'document', 'ez' => 'mongodb', 'pdo' => array(), 'port' => 27017, 'file' => false ),
            'odbc' => array( 'label' => 'ODBC (any driver)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 0, 'file' => false, 'class' => 'expODBCDB' ),
            'msaccess' => array( 'label' => 'Microsoft Access (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 0, 'file' => true, 'class' => 'expMSAccessDB' ),
            'firebird' => array( 'label' => 'Firebird', 'kind' => 'relational', 'ez' => 'firebird', 'pdo' => array( 'firebird' ), 'port' => 3050, 'file' => false ),
            // expDuckDBDB: one DuckDB file, through PHP's FFI extension and libduckdb
            'duckdb' => array( 'label' => 'DuckDB', 'kind' => 'relational', 'ez' => 'duckdb', 'pdo' => array(), 'port' => 0, 'file' => true ),
            // the databases of the PostgreSQL wire protocol (expPostgreSQLWireDB), through PHP's pgsql extension
            'cockroachdb' => array( 'label' => 'CockroachDB', 'kind' => 'relational', 'ez' => 'cockroachdb', 'pdo' => array( 'pgsql' ), 'port' => 26257, 'file' => false ),
            'yugabytedb' => array( 'label' => 'YugabyteDB', 'kind' => 'relational', 'ez' => 'yugabytedb', 'pdo' => array( 'pgsql' ), 'port' => 5433, 'file' => false ),
            'spanner' => array( 'label' => 'Google Cloud Spanner (PostgreSQL, PGAdapter)', 'kind' => 'relational', 'ez' => 'spanner', 'pdo' => array(), 'port' => 5432, 'file' => false ),
            'neon' => array( 'label' => 'Neon (PostgreSQL)', 'kind' => 'relational', 'ez' => 'neon', 'pdo' => array( 'pgsql' ), 'port' => 5432, 'file' => false ),
            'supabase' => array( 'label' => 'Supabase (PostgreSQL)', 'kind' => 'relational', 'ez' => 'supabase', 'pdo' => array( 'pgsql' ), 'port' => 5432, 'file' => false ),
            'aurorapostgresql' => array( 'label' => 'Amazon Aurora PostgreSQL', 'kind' => 'relational', 'ez' => 'aurorapostgresql', 'pdo' => array( 'pgsql' ), 'port' => 5432, 'file' => false ),
            'alloydb' => array( 'label' => 'AlloyDB (Omni or Google Cloud)', 'kind' => 'relational', 'ez' => 'alloydb', 'pdo' => array( 'pgsql' ), 'port' => 5432, 'file' => false ),
            'timescaledb' => array( 'label' => 'TimescaleDB', 'kind' => 'relational', 'ez' => 'timescaledb', 'pdo' => array( 'pgsql' ), 'port' => 5432, 'file' => false ),
            'citus' => array( 'label' => 'Citus / Azure Cosmos DB for PostgreSQL', 'kind' => 'relational', 'ez' => 'citus', 'pdo' => array( 'pgsql' ), 'port' => 5432, 'file' => false ),
            // analytical and streaming databases of the protocol: no sequences, so a new row names its id
            'questdb' => array( 'label' => 'QuestDB (no keys, no DELETE)', 'kind' => 'relational', 'ez' => 'questdb', 'pdo' => array(), 'port' => 8812, 'file' => false ),
            'materialize' => array( 'label' => 'Materialize (no keys)', 'kind' => 'relational', 'ez' => 'materialize', 'pdo' => array(), 'port' => 6875, 'file' => false ),
            'risingwave' => array( 'label' => 'RisingWave (no transactions)', 'kind' => 'relational', 'ez' => 'risingwave', 'pdo' => array(), 'port' => 4566, 'file' => false ),
            'cratedb' => array( 'label' => 'CrateDB (no transactions)', 'kind' => 'relational', 'ez' => 'cratedb', 'pdo' => array(), 'port' => 5432, 'file' => false ),
            // expDb2DB and expInformixDB: pdo_ibm (Informix through its DRDA listener)
            'db2' => array( 'label' => 'IBM Db2', 'kind' => 'relational', 'ez' => 'db2', 'pdo' => array( 'ibm' ), 'port' => 50000, 'file' => false ),
            'informix' => array( 'label' => 'IBM Informix (DRDA)', 'kind' => 'relational', 'ez' => 'informix', 'pdo' => array( 'ibm' ), 'port' => 9089, 'file' => false ),
            // wide-column databases that speak CQL (expCassandraDB, expScyllaDB), through the library mroosz/php-cassandra
            'cassandra' => array( 'label' => 'Apache Cassandra', 'kind' => 'widecolumn', 'ez' => 'cassandra', 'pdo' => array(), 'port' => 9042, 'file' => false ),
            'scylladb' => array( 'label' => 'ScyllaDB', 'kind' => 'widecolumn', 'ez' => 'scylladb', 'pdo' => array(), 'port' => 9042, 'file' => false ),
            // expLibSQLDB and expTursoDB: SQLite over a libSQL server's HTTP API (curl or allow_url_fopen); options url, tls
            'libsql' => array( 'label' => 'libSQL server (sqld)', 'kind' => 'relational', 'ez' => 'libsql', 'pdo' => array(), 'port' => 8080, 'file' => false ),
            'turso' => array( 'label' => 'Turso (libSQL)', 'kind' => 'relational', 'ez' => 'turso', 'pdo' => array(), 'port' => 443, 'file' => false ),
            // document databases over HTTP (PHP's curl extension): Couchbase's Query service (SQL++), CouchDB's API
            'couchbase' => array( 'label' => 'Couchbase', 'kind' => 'document', 'ez' => 'couchbase', 'pdo' => array(), 'port' => 8093, 'file' => false ),
            'couchdb' => array( 'label' => 'Apache CouchDB', 'kind' => 'document', 'ez' => 'couchdb', 'pdo' => array(), 'port' => 5984, 'file' => false ),
            // graph and multi-model databases over HTTP (PHP's curl extension), the SQL answered as the CouchDB driver answers
            // it (expGraphDB): Neo4j (Cypher), Amazon Neptune (openCypher), ArangoDB (AQL), SurrealDB (SurrealQL)
            'neo4j' => array( 'label' => 'Neo4j', 'kind' => 'graph', 'ez' => 'neo4j', 'pdo' => array(), 'port' => 7474, 'file' => false ),
            'neptune' => array( 'label' => 'Amazon Neptune (openCypher)', 'kind' => 'graph', 'ez' => 'neptune', 'pdo' => array(), 'port' => 8182, 'file' => false ),
            'arangodb' => array( 'label' => 'ArangoDB', 'kind' => 'graph', 'ez' => 'arangodb', 'pdo' => array(), 'port' => 8529, 'file' => false ),
            'surrealdb' => array( 'label' => 'SurrealDB', 'kind' => 'graph', 'ez' => 'surrealdb', 'pdo' => array(), 'port' => 8000, 'file' => false ),
            // the columnar databases: MonetDB over its own protocol (expMonetDBMapi), ClickHouse over HTTP (expClickHouseHttp)
            'monetdb' => array( 'label' => 'MonetDB', 'kind' => 'relational', 'ez' => 'monetdb', 'pdo' => array(), 'port' => 50000, 'file' => false ),
            'clickhouse' => array( 'label' => 'ClickHouse (no transactions, no enforced keys)', 'kind' => 'relational', 'ez' => 'clickhouse', 'pdo' => array(), 'port' => 8123, 'file' => false ),
            // expHANADB: SAP HANA through SAP's HANA ODBC driver (PHP's odbc extension or PDO_ODBC); the database is a schema
            'hana' => array( 'label' => 'SAP HANA', 'kind' => 'relational', 'ez' => 'hana', 'pdo' => array(), 'port' => 39041, 'file' => false ),
            // expASEDB: SAP ASE through FreeTDS (pdo_dblib) or ODBC (PDO_ODBC); not tested against a server
            'ase' => array( 'label' => 'SAP ASE (Sybase)', 'kind' => 'relational', 'ez' => 'ase', 'pdo' => array(), 'port' => 5000, 'file' => false ),
            // the platforms reached through their vendors' ODBC drivers (expODBCDB with the dialect of expODBCPlatforms):
            // data tables and exp:odbc:import, not site databases
            'snowflake' => array( 'label' => 'Snowflake (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 443, 'file' => false, 'class' => 'expODBCDB', 'odbc_dialect' => 'snowflake' ),
            'bigquery' => array( 'label' => 'Google BigQuery (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 0, 'file' => false, 'class' => 'expODBCDB', 'odbc_dialect' => 'bigquery' ),
            'databricks' => array( 'label' => 'Databricks (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 443, 'file' => false, 'class' => 'expODBCDB', 'odbc_dialect' => 'databricks' ),
            'teradata' => array( 'label' => 'Teradata Vantage (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 1025, 'file' => false, 'class' => 'expODBCDB', 'odbc_dialect' => 'teradata' ),
            'openedge' => array( 'label' => 'Progress OpenEdge (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 20931, 'file' => false, 'class' => 'expODBCDB', 'odbc_dialect' => 'openedge' ),
            'filemaker' => array( 'label' => 'Claris FileMaker Server (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 2399, 'file' => false, 'class' => 'expODBCDB', 'odbc_dialect' => 'filemaker' ),
            'exasol' => array( 'label' => 'Exasol (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 8563, 'file' => false, 'class' => 'expODBCDB', 'odbc_dialect' => 'exasol' ),
            'ingres' => array( 'label' => 'Actian Ingres (ODBC)', 'kind' => 'relational', 'ez' => '', 'pdo' => array( 'odbc' ), 'port' => 0, 'file' => false, 'class' => 'expODBCDB', 'odbc_dialect' => 'ingres' ),
            // import sources, never a database of data tables: key-value and document stores read by their exp:<engine>:import
            // command (expKeyValueReader); a connection of these engines names the store for --source=<identifier>
            'redis' => array( 'label' => 'Redis (import source)', 'kind' => 'keyvalue', 'ez' => '', 'pdo' => array(), 'port' => 6379, 'file' => false, 'source' => 'exp:redis:import' ),
            'valkey' => array( 'label' => 'Valkey (import source)', 'kind' => 'keyvalue', 'ez' => '', 'pdo' => array(), 'port' => 6379, 'file' => false, 'source' => 'exp:valkey:import' ),
            'riak' => array( 'label' => 'Riak KV (import source)', 'kind' => 'keyvalue', 'ez' => '', 'pdo' => array(), 'port' => 8098, 'file' => false, 'source' => 'exp:riak:import' ),
            'rethinkdb' => array( 'label' => 'RethinkDB (import source)', 'kind' => 'document', 'ez' => '', 'pdo' => array(), 'port' => 28015, 'file' => false, 'source' => 'exp:rethinkdb:import' ),
            'ravendb' => array( 'label' => 'RavenDB (import source)', 'kind' => 'document', 'ez' => '', 'pdo' => array(), 'port' => 8080, 'file' => false, 'source' => 'exp:ravendb:import' ),
            // the cloud document databases over their HTTP APIs (PHP's curl extension): import sources only, read by
            // their import commands (expCloudNoSQLSources); they open no database
            'dynamodb' => array( 'label' => 'Amazon DynamoDB (import source)', 'kind' => 'document', 'ez' => '', 'pdo' => array(), 'port' => 443, 'file' => false, 'source' => 'expDynamoDBReader' ),
            'firestore' => array( 'label' => 'Google Cloud Firestore (import source)', 'kind' => 'document', 'ez' => '', 'pdo' => array(), 'port' => 443, 'file' => false, 'source' => 'expFirestoreReader' ),
            'datastore' => array( 'label' => 'Google Cloud Datastore (import source)', 'kind' => 'document', 'ez' => '', 'pdo' => array(), 'port' => 443, 'file' => false, 'source' => 'expDatastoreReader' ),
            'cosmosdb' => array( 'label' => 'Azure Cosmos DB for NoSQL (import source)', 'kind' => 'document', 'ez' => '', 'pdo' => array(), 'port' => 443, 'file' => false, 'source' => 'expCosmosDBReader' ),
        );
    }

    /**
     * The engines with what this installation can do about each: available, via (ez, pdo), the driver, why not.
     *
     * @return array key => the entry of engineTypes() plus enabled, available, via, handler, pdo_driver, why
     */
    public static function engines()
    {
        $aliases = array();
        $enabled = array_keys( self::engineTypes() );
        try
        {
            $aliases = (array)eZINI::instance( 'site.ini' )->variable( 'DatabaseSettings', 'ImplementationAlias' );
            $ini = eZINI::instance( 'datatable.ini' );
            if ( $ini->hasVariable( 'ConnectionSettings', 'Engines' ) )
                $enabled = array_values( array_filter( array_map( 'strval', (array)$ini->variable( 'ConnectionSettings', 'Engines' ) ), 'strlen' ) );
        }
        catch ( Throwable $e )
        {
        }
        $pdo = class_exists( 'PDO' ) ? PDO::getAvailableDrivers() : array();
        $engines = array();
        foreach ( self::engineTypes() as $key => $type )
        {
            $handler = $type['ez'] !== '' && isset( $aliases[$type['ez']] ) ? (string)$aliases[$type['ez']] : '';
            $viaEZ = $handler !== '' && class_exists( $handler ) && self::extensionLoaded( $key );
            $pdoDriver = '';
            foreach ( $type['pdo'] as $driver )
            {
                if ( in_array( $driver, $pdo, true ) )
                {
                    $pdoDriver = $driver;
                    break;
                }
            }
            // an ODBC engine also opens through PHP's odbc extension
            $viaClass = !empty( $type['class'] ) && ( $pdoDriver !== '' || ( class_exists( 'expODBCNativeConnection' ) && expODBCNativeConnection::available() ) );
            $why = '';
            // an import source: PHP's curl extension is all it takes
            $viaSource = !empty( $type['source'] ) && extension_loaded( 'curl' );
            if ( !in_array( $key, $enabled, true ) )
                $why = 'switched off in datatable.ini [ConnectionSettings] Engines[]';
            elseif ( !empty( $type['source'] ) )
                // a key-value store names its import command (exp:redis:import ...) and is never opened; a cloud
                // document database names its reader, which curl is all it takes for
                $why = strncmp( (string)$type['source'], 'exp:', 4 ) === 0
                    ? 'an import source, read by ' . $type['source'] . '; not a database for data tables'
                    : ( $viaSource ? '' : 'no driver on this server (curl)' );
            elseif ( !empty( $type['class'] ) && !$viaClass )
                $why = 'no driver on this server (pdo_odbc or the odbc extension)';
            elseif ( !$viaEZ && $pdoDriver === '' && empty( $type['class'] ) )
                $why = $type['pdo'] ? 'no driver on this server (' . implode( ', ', array_merge( $type['ez'] !== '' ? array( $type['ez'] . ' handler' ) : array(), array_map( function ( $d ) { return 'pdo_' . $d; }, $type['pdo'] ) ) ) . ')'
                                    : 'no driver on this server (' . $type['ez'] . ')';
            $engines[$key] = $type + array(
                'enabled' => in_array( $key, $enabled, true ),
                'available' => $why === '',
                'via' => !empty( $type['source'] ) ? ( $viaSource ? 'http' : '' ) : ( !empty( $type['class'] ) ? ( $viaClass ? 'odbc' : '' ) : ( $viaEZ ? 'ez' : ( $pdoDriver !== '' ? 'pdo' : '' ) ) ),
                'handler' => !empty( $type['source'] ) ? ( $viaSource ? $type['source'] : '' ) : ( !empty( $type['class'] ) ? ( $viaClass ? $type['class'] : '' ) : ( $viaEZ ? $handler : ( $pdoDriver !== '' ? 'expPDODB' : '' ) ) ),
                'pdo_driver' => $pdoDriver,
                'why' => $why,
                // not run against a server of its own here: the managed PostgreSQL services. Exasol is not listed: CI opens
                // it as a data table connection (expODBCPlatformsLiveTest); Databricks is, CI runs only its dialect on Spark
                'untested' => in_array( $key, array( 'sqlserver', 'neon', 'supabase', 'aurorapostgresql', 'turso', 'ase',
                                                     'snowflake', 'bigquery', 'databricks', 'teradata', 'openedge', 'filemaker', 'ingres',
                                                     'dynamodb', 'firestore', 'datastore', 'cosmosdb', 'neptune' ), true ),
            );
        }
        return $engines;
    }

    /**
     * Every connection, identifier => descriptor: the site's own database first, then the declared ones, then the
     * ones made in the administration (a row cannot take a declared identifier).
     *
     * @return array
     */
    public static function all()
    {
        if ( self::$override !== null )
            return array( self::SITE => self::siteDescriptor() ) + self::$override;
        $all = array( self::SITE => self::siteDescriptor() );
        foreach ( self::declared() as $id => $connection )
            $all[$id] = $connection;
        if ( self::installed() )
        {
            foreach ( expDataConnection::fetchList() as $row )
            {
                $connection = $row->toDescriptor();
                if ( !isset( $all[$connection['identifier']] ) )
                    $all[$connection['identifier']] = $connection;
            }
        }
        return $all;
    }

    /**
     * One connection, or null.
     *
     * @param string $identifier
     * @return array|null
     */
    public static function get( $identifier )
    {
        $identifier = (string)$identifier;
        if ( $identifier === '' || $identifier === self::SITE )
            return self::siteDescriptor();
        $all = self::all();
        return isset( $all[$identifier] ) ? $all[$identifier] : null;
    }

    /**
     * The connections declared in datatable.ini [Connection_<identifier>].
     *
     * @param eZINI|null $ini
     * @return array identifier => descriptor
     */
    public static function declared( $ini = null )
    {
        $declared = array();
        try
        {
            $ini = $ini instanceof eZINI ? $ini : eZINI::instance( 'datatable.ini' );
            foreach ( $ini->groups() as $group => $values )
            {
                if ( strncmp( $group, 'Connection_', 11 ) !== 0 || !is_array( $values ) )
                    continue;
                $id = substr( $group, 11 );
                if ( !preg_match( self::IDENTIFIER_PATTERN, $id ) || $id === self::SITE )
                    continue;
                $get = function ( $name, $default = '' ) use ( $values ) { return isset( $values[$name] ) ? $values[$name] : $default; };
                $options = array();
                foreach ( array( 'Charset' => 'charset', 'Socket' => 'socket', 'DSN' => 'dsn', 'Dialect' => 'dialect', 'Driver' => 'driver',
                                 'ODBCDriver' => 'odbc_driver', 'ODBCDataSourceName' => 'odbc_dsn', 'ConnectionString' => 'connection_string', 'Layer' => 'layer', 'Consistency' => 'consistency',
                                 'SSL' => 'ssl', 'SSLCA' => 'ssl_ca', 'SSLCert' => 'ssl_cert', 'SSLKey' => 'ssl_key', 'TLS' => 'tls', 'VerifyTLS' => 'verify_tls',
                                 'ScanConsistency' => 'scan_consistency' ) as $key => $option )
                    if ( isset( $values[$key] ) && trim( (string)$values[$key] ) !== '' )
                        $options[$option] = trim( (string)$values[$key] );
                $declared[$id] = self::normalize( array(
                    'identifier' => $id, 'name' => $get( 'Name', $id ), 'engine' => $get( 'Engine' ), 'server' => $get( 'Server' ),
                    'port' => $get( 'Port', 0 ), 'database' => $get( 'Database' ), 'user' => $get( 'User' ), 'secret' => $get( 'Secret' ),
                    'options' => $options, 'description' => $get( 'Description' ),
                    'read_only' => in_array( strtolower( trim( (string)$get( 'ReadOnly', 'false' ) ) ), array( 'true', 'enabled', '1', 'yes' ), true ),
                    'origin' => 'settings' ) );
            }
        }
        catch ( Throwable $e )
        {
        }
        return $declared;
    }

    /**
     * A connection with every key, typed and trimmed (pure).
     *
     * @param array $c
     * @return array identifier, name, engine, server, port, database, user, secret, options, description, read_only,
     *               origin (site, settings, admin), id
     */
    public static function normalize( array $c )
    {
        $text = function ( $key, $max = 255 ) use ( $c ) {
            return isset( $c[$key] ) && is_scalar( $c[$key] ) ? mb_substr( trim( (string)$c[$key] ), 0, $max ) : '';
        };
        $options = isset( $c['options'] ) && is_array( $c['options'] ) ? $c['options'] : array();
        $clean = array();
        foreach ( array( 'charset', 'socket', 'dsn', 'dialect', 'driver', 'odbc_driver', 'odbc_dsn', 'connection_string', 'layer',
                         'profile', 'ssl', 'ssl_ca', 'ssl_cert', 'ssl_key', 'sslmode', 'pooler', 'consistency', 'url', 'tls', 'scan_consistency', 'schema', 'secure', 'verify_tls' ) as $key )
            if ( isset( $options[$key] ) && is_scalar( $options[$key] ) && trim( (string)$options[$key] ) !== '' )
                $clean[$key] = mb_substr( trim( (string)$options[$key] ), 0, 1000 );
        $engine = strtolower( $text( 'engine', 32 ) );
        if ( $engine === 'mariadb' || $engine === 'mysqli' )
            $engine = 'mysql';
        // a database that speaks the MySQL protocol (TiDB, Vitess / PlanetScale, SingleStore, Xpand, Aurora): the
        // engine mysql with the database's profile, opened by its driver (expMySQLWireDB)
        if ( class_exists( 'expMySQLWireProfile' ) && !in_array( $engine, array( 'mysql', 'mariadb' ), true )
             && in_array( expMySQLWireProfile::normalizeName( $engine ), expMySQLWireProfile::names(), true ) )
        {
            $clean['profile'] = expMySQLWireProfile::normalizeName( $engine );
            $engine = 'mysql';
        }
        if ( isset( $clean['profile'] ) && ( !class_exists( 'expMySQLWireProfile' )
             || !in_array( expMySQLWireProfile::normalizeName( $clean['profile'] ), expMySQLWireProfile::names(), true ) ) )
            unset( $clean['profile'] );
        elseif ( isset( $clean['profile'] ) )
            $clean['profile'] = expMySQLWireProfile::normalizeName( $clean['profile'] );
        if ( $engine === 'pgsql' )
            $engine = 'postgresql';
        if ( $engine === 'mongo' )
            $engine = 'mongodb';
        if ( $engine === 'mssql' )
            $engine = 'sqlserver';
        if ( $engine === 'access' )
            $engine = 'msaccess';
        if ( $engine === 'fb' || $engine === 'interbase' )
            $engine = 'firebird';
        if ( $engine === 'scylla' )
            $engine = 'scylladb';
        if ( $engine === 'saphana' || $engine === 'hdb' )
            $engine = 'hana';
        if ( $engine === 'sybase' || $engine === 'sapase' )
            $engine = 'ase';
        $wire = expPostgreSQLWireProfile::get( $engine );
        if ( $wire && $wire['name'] !== 'postgresql' )
            $engine = $wire['name'];
        if ( $engine === 'ibm_db2' )
            $engine = 'db2';
        if ( $engine === 'ifx' )
            $engine = 'informix';
        return array(
            'identifier' => strtolower( $text( 'identifier', 64 ) ),
            'name' => $text( 'name' ),
            'engine' => $engine,
            'server' => $text( 'server' ),
            'port' => isset( $c['port'] ) && is_numeric( $c['port'] ) ? max( 0, min( 65535, (int)$c['port'] ) ) : 0,
            'database' => $text( 'database' ),
            'user' => $text( 'user' ),
            'secret' => $text( 'secret', 128 ),
            'options' => $clean,
            'description' => $text( 'description' ),
            'read_only' => !empty( $c['read_only'] ),
            'origin' => isset( $c['origin'] ) && in_array( $c['origin'], array( 'site', 'settings', 'admin' ), true ) ? $c['origin'] : 'admin',
            'id' => isset( $c['id'] ) ? (int)$c['id'] : 0,
            'modified' => isset( $c['modified'] ) ? (int)$c['modified'] : 0,
        );
    }

    /**
     * What is wrong with a connection, as messages (empty when it can be saved).
     *
     * @param array $c a descriptor (normalize())
     * @param bool $new a connection that does not exist yet (its identifier must be free)
     * @return string[]
     */
    public static function problems( array $c, $new = true )
    {
        $c = self::normalize( $c );
        $problems = array();
        if ( !preg_match( self::IDENTIFIER_PATTERN, $c['identifier'] ) )
            $problems[] = 'The identifier must start with a letter and hold only lower case letters, digits and _ (at most 64).';
        elseif ( $c['identifier'] === self::SITE )
            $problems[] = 'The identifier "site" is the installation\'s own database.';
        elseif ( $new && self::$override === null && self::get( $c['identifier'] ) !== null )
            $problems[] = 'A connection with this identifier exists already.';
        $types = self::engineTypes();
        if ( !isset( $types[$c['engine']] ) )
            $problems[] = 'Choose an engine.';
        elseif ( $types[$c['engine']]['file'] )
        {
            if ( $c['database'] === '' )
                $problems[] = 'Give the database file.';
            elseif ( self::sqlitePath( $c['database'], self::filePattern( $c['engine'] ) ) === null )
                $problems[] = 'The database file must end in ' . ( $c['engine'] === 'duckdb' ? '.duckdb, .ddb or .db' : '.db, .sqlite or .sqlite3' ) . ' and be in one of the directories of datatable.ini [ConnectionSettings] SQLiteDirectories[] (' . implode( ', ', self::sqliteDirectories() ) . ').';
        }
        else
        {
            if ( $c['server'] === '' && empty( $c['options']['dsn'] ) && empty( $c['options']['socket'] ) )
                $problems[] = 'Give the server.';
            elseif ( $c['server'] !== '' && !self::hostAllowed( $c['server'] ) )
                $problems[] = 'The server is not in datatable.ini [ConnectionSettings] AllowedHosts[].';
            if ( $c['server'] !== '' && !preg_match( '/^[A-Za-z0-9.:_\[\]-]{1,253}$/', $c['server'] ) )
                $problems[] = 'The server must be a host name or an address.';
            if ( $c['database'] === '' && $c['engine'] !== 'oracle' )
                $problems[] = 'Give the database.';
        }
        // libSQL and Turso: a URL in place of the server must name an allowed host, over http, https or libsql
        if ( isset( $c['options']['url'] ) )
        {
            $urlHost = (string)parse_url( (string)$c['options']['url'], PHP_URL_HOST );
            if ( !in_array( $c['engine'], array( 'libsql', 'turso' ), true ) )
                $problems[] = 'The option url is for libsql and turso.';
            elseif ( !preg_match( '#^(https?|libsql|wss?)://#i', (string)$c['options']['url'] ) || $urlHost === '' )
                $problems[] = 'The url must be http://, https:// or libsql:// with a host.';
            elseif ( !self::hostAllowed( trim( $urlHost, '[]' ) ) )
                $problems[] = 'The host of the url is not in datatable.ini [ConnectionSettings] AllowedHosts[].';
        }
        if ( $c['secret'] !== '' && !expSecrets::validName( $c['secret'] ) )
            $problems[] = 'The password must be the name of a secret (Setup > Secrets) or env:VARIABLE.';
        if ( isset( $c['options']['dsn'] ) && preg_match( '/(password|pwd)\s*=/i', $c['options']['dsn'] ) )
            $problems[] = 'The DSN must not hold a password: name a secret instead.';
        return $problems;
    }

    /**
     * Saves a connection made in the administration (a new one, or a change of an existing row).
     *
     * @param array $input a descriptor
     * @param int $id the row to change (0 for a new one)
     * @param string[] $problems
     * @return expDataConnection|null
     */
    public static function save( array $input, $id = 0, &$problems = array() )
    {
        $c = self::normalize( $input + array( 'origin' => 'admin' ) );
        $row = $id ? expDataConnection::fetchObject( expDataConnection::definition(), null, array( 'id' => (int)$id ) ) : null;
        if ( $row instanceof expDataConnection )
            $c['identifier'] = (string)$row->attribute( 'identifier' );
        $problems = self::problems( $c, !$row instanceof expDataConnection );
        if ( isset( self::declared()[$c['identifier']] ) )
            $problems[] = 'This connection is declared in datatable.ini and cannot be changed here.';
        if ( $problems )
            return null;
        $now = time();
        $userID = (int)eZUser::currentUserID();
        if ( !$row instanceof expDataConnection )
            $row = new expDataConnection( array( 'identifier' => $c['identifier'], 'created' => $now, 'creator_id' => $userID ) );
        foreach ( array( 'name' => 'name', 'engine' => 'engine', 'server' => 'server', 'port' => 'port', 'database_name' => 'database',
                         'user_name' => 'user', 'secret' => 'secret', 'description' => 'description' ) as $column => $key )
            $row->setAttribute( $column, $c[$key] );
        $row->setAttribute( 'name', $c['name'] !== '' ? $c['name'] : $c['identifier'] );
        $row->setAttribute( 'options', json_encode( $c['options'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        $row->setAttribute( 'read_only', $c['read_only'] ? 1 : 0 );
        $row->setAttribute( 'modified', $now );
        $row->setAttribute( 'modifier_id', $userID );
        $row->store();
        self::forget( $c['identifier'] );
        return $row;
    }

    /**
     * Removes a connection made in the administration.
     *
     * @param string $identifier
     * @return bool
     */
    public static function remove( $identifier )
    {
        if ( !self::installed() )
            return false;
        $row = expDataConnection::fetchByIdentifier( (string)$identifier );
        if ( !$row instanceof expDataConnection )
            return false;
        $row->remove();
        self::forget( (string)$identifier );
        return true;
    }

    /**
     * The database of a connection, opened once per request.
     *
     * @param string $identifier '' or site for the installation's own database
     * @return eZDBInterface
     * @throws RuntimeException when there is no such connection or it cannot be opened (secrets masked)
     */
    public static function db( $identifier )
    {
        $identifier = (string)$identifier;
        if ( $identifier === '' || $identifier === self::SITE )
            return eZDB::instance();
        self::checkRequest();
        if ( isset( self::$open[$identifier] ) )
            return self::$open[$identifier];
        $connection = self::get( $identifier );
        if ( $connection === null )
            throw new RuntimeException( "There is no data table connection '$identifier'." );
        return self::$open[$identifier] = self::open( $connection );
    }

    /**
     * The connection a persistent class's definition names ('' for the site's database).
     *
     * @param array $definition
     * @return string
     */
    public static function connectionOf( array $definition )
    {
        if ( isset( $definition['connection'] ) && is_string( $definition['connection'] ) && $definition['connection'] !== '' )
            return $definition['connection'] === self::SITE ? '' : $definition['connection'];
        if ( !isset( $definition['class_name'] ) )
            return '';
        $map = self::classMap();
        $class = (string)$definition['class_name'];
        return isset( $map[$class] ) ? $map[$class] : '';
    }

    /**
     * Whether the settings give a class a connection ([ClassSettings] Connection[<class>]).
     *
     * @param string $class
     * @return bool
     */
    public static function classHasConnection( $class )
    {
        $map = self::$classMap !== null ? self::$classMap : self::classMap();
        return isset( $map[$class] ) && $map[$class] !== '';
    }

    /**
     * The database a persistent class reads and writes: its connection, or the site's.
     *
     * @param array $definition
     * @return eZDBInterface
     */
    public static function dbFor( array $definition )
    {
        $identifier = self::connectionOf( $definition );
        return $identifier === '' ? eZDB::instance() : self::db( $identifier );
    }

    /**
     * Opens a connection (a new instance each time; db() keeps one per request).
     *
     * @param array $connection a descriptor
     * @param string|null $password the password itself (a test before saving), instead of the secret
     * @return eZDBInterface
     * @throws RuntimeException
     */
    public static function open( array $connection, $password = null )
    {
        $c = self::normalize( $connection );
        $plan = self::plan( $c, $password );
        $masked = function ( $text ) use ( $c, $password ) {
            return expSecrets::mask( (string)$text, $c['secret'] !== '' ? array( $c['secret'] ) : array(), $password !== null ? array( $password ) : array() );
        };
        if ( $plan['error'] !== '' )
            throw new RuntimeException( $masked( $plan['error'] ) );
        $timeout = self::connectTimeout();
        $socketTimeout = ini_get( 'default_socket_timeout' );
        @ini_set( 'default_socket_timeout', (string)$timeout );
        try
        {
            if ( $plan['via'] === 'odbc' )
            {
                $class = $plan['implementation'];
                $db = new $class( $plan['parameters'] );
            }
            elseif ( $plan['via'] === 'pdo' )
                $db = new expPDODB( $plan['parameters'] );
            else
                $db = eZDB::instance( $plan['implementation'], $plan['parameters'], true );
        }
        catch ( Throwable $e )
        {
            @ini_set( 'default_socket_timeout', (string)$socketTimeout );
            throw new RuntimeException( $masked( $c['identifier'] . ': ' . $e->getMessage() ) );
        }
        @ini_set( 'default_socket_timeout', (string)$socketTimeout );
        if ( !$db instanceof eZDBInterface || !$db->isConnected() )
        {
            $error = $db instanceof eZDBInterface ? (string)$db->errorMessage() : '';
            throw new RuntimeException( $masked( $c['identifier'] . ': the connection could not be opened' . ( $error !== '' ? ': ' . $error : '' ) ) );
        }
        return $db;
    }

    /**
     * How a connection is opened (pure apart from the secret): the driver, the eZDB parameters.
     *
     * @param array $c a descriptor
     * @param string|null $password
     * @return array via (ez, pdo), implementation, parameters, error
     */
    public static function plan( array $c, $password = null )
    {
        $c = self::normalize( $c );
        $engines = self::engines();
        $plan = array( 'via' => '', 'implementation' => '', 'parameters' => array(), 'error' => '' );
        if ( !isset( $engines[$c['engine']] ) )
        {
            $plan['error'] = "unknown engine '{$c['engine']}'";
            return $plan;
        }
        $engine = $engines[$c['engine']];
        if ( !$engine['available'] )
        {
            $plan['error'] = $engine['label'] . ': ' . $engine['why'];
            return $plan;
        }
        if ( !empty( $engine['source'] ) )
        {
            $plan['via'] = 'http';
            $plan['implementation'] = $engine['source'];
            $plan['error'] = $engine['label'] . ' is read by an import, not opened as a database: ./console '
                           . expCloudNoSQLSources::engines()[$c['engine']]['command'] . ' --source=' . $c['identifier'];
            return $plan;
        }
        if ( $password === null && $c['secret'] !== '' )
        {
            $password = expSecrets::get( $c['secret'] );
            if ( $password === null )
            {
                $plan['error'] = "the secret '{$c['secret']}' is not set (Setup > Secrets)";
                return $plan;
            }
        }
        $password = (string)$password;
        $port = $c['port'] ?: $engine['port'];
        $database = $c['database'];
        if ( $engine['file'] )
        {
            $database = self::sqlitePath( $c['database'], self::filePattern( $c['engine'] ) );
            if ( $database === null )
            {
                $plan['error'] = 'the database file is not in an allowed directory';
                return $plan;
            }
        }
        $parameters = array( 'use_defaults' => false, 'server' => $c['server'], 'port' => $port ?: false, 'user' => $c['user'],
                             'password' => $password, 'database' => $database, 'show_errors' => false, 'connect_retries' => 0,
                             'use_persistent_connection' => false, 'use_slave_server' => false,
                             'charset' => isset( $c['options']['charset'] ) ? $c['options']['charset'] : 'utf-8' );
        if ( isset( $c['options']['socket'] ) )
            $parameters['socket'] = $c['options']['socket'];
        if ( $engine['via'] === 'odbc' )
        {
            $plan['via'] = 'odbc';
            $plan['implementation'] = $engine['handler'];
            $odbc = array();
            foreach ( array( 'dialect' => 'Dialect', 'odbc_driver' => 'Driver', 'odbc_dsn' => 'DataSourceName', 'connection_string' => 'ConnectionString', 'layer' => 'Layer' ) as $option => $setting )
                if ( isset( $c['options'][$option] ) )
                    $odbc[$setting] = $c['options'][$option];
            // a platform's engine (snowflake ...) is its dialect
            if ( !empty( $engine['odbc_dialect'] ) )
                $odbc['Dialect'] = $engine['odbc_dialect'];
            $parameters[$c['engine'] === 'msaccess' ? 'msaccess' : 'odbc'] = $odbc;
        }
        elseif ( $engine['via'] === 'ez' )
        {
            $plan['via'] = 'ez';
            $plan['implementation'] = $engine['ez'];
            if ( $c['engine'] === 'mongodb' )
                $parameters['charset'] = 'utf-8';
            // SAP HANA and SAP ASE: the driver's settings of the connection's options
            $own = array( 'hana' => array( 'odbc_driver' => 'Driver', 'layer' => 'Layer', 'tenant' => 'TenantDatabase', 'encrypt' => 'Encrypt',
                                           'connection_string' => 'ConnectionString' ),
                          'ase' => array( 'odbc_driver' => 'ODBCDriver', 'layer' => 'Layer' ) );
            if ( isset( $own[$c['engine']] ) )
            {
                $settings = array();
                foreach ( $own[$c['engine']] as $option => $setting )
                    if ( isset( $c['options'][$option] ) )
                        $settings[$setting] = $c['options'][$option];
                $parameters[$c['engine']] = $settings;
            }
            // TiDB, Vitess, SingleStore, Xpand, Aurora: the driver of the profile, with its TLS
            if ( $c['engine'] === 'mysql' && !empty( $c['options']['profile'] ) && class_exists( 'expMySQLWireProfile' )
                 && !in_array( $c['options']['profile'], array( 'mysql', 'mariadb' ), true ) )
            {
                $facts = expMySQLWireProfile::get( $c['options']['profile'] );
                $plan['implementation'] = $facts['implementation'];
                $wire = array( 'Profile' => $facts['name'] );
                if ( !empty( $c['options']['ssl'] ) )
                    $wire['SSL'] = $c['options']['ssl'];
                if ( !empty( $c['options']['ssl_ca'] ) )
                    $wire['SSLCA'] = $c['options']['ssl_ca'];
                $parameters['mysqlwire'] = $wire;
            }
            // the databases of the PostgreSQL wire protocol: TLS and the pooler ([PostgreSQLWireSettings])
            $pgWire = array();
            foreach ( array( 'sslmode' => 'SSLMode', 'pooler' => 'Pooler' ) as $option => $setting )
                if ( isset( $c['options'][$option] ) )
                    $pgWire[$setting] = $c['options'][$option];
            if ( $pgWire )
                $parameters['postgresql_wire'] = $pgWire;
            // Cassandra and ScyllaDB: TLS, its CA and the consistency ([CassandraSettings])
            if ( in_array( $c['engine'], array( 'cassandra', 'scylladb' ), true ) )
            {
                $cassandra = array();
                if ( !empty( $c['options']['ssl'] ) )
                    $cassandra['TLS'] = in_array( strtolower( $c['options']['ssl'] ), array( '1', 'true', 'enabled', 'yes', 'on', 'required' ), true ) ? 'enabled' : 'disabled';
                if ( !empty( $c['options']['ssl_ca'] ) )
                    $cassandra['TLSCAFile'] = $c['options']['ssl_ca'];
                if ( !empty( $c['options']['consistency'] ) )
                    $cassandra['Consistency'] = strtoupper( $c['options']['consistency'] );
                if ( $cassandra )
                    $parameters['cassandra'] = $cassandra;
            }
            // libSQL and Turso: the server's URL and TLS ([LibSQLSettings]); the password is the auth token
            $libsql = array();
            foreach ( array( 'url' => 'URL', 'tls' => 'TLS' ) as $option => $setting )
                if ( isset( $c['options'][$option] ) )
                    $libsql[$setting] = $c['options'][$option];
            if ( $libsql )
                $parameters['libsql'] = $libsql;
            // Couchbase and CouchDB: TLS and its CA, Couchbase's scan consistency ([CouchbaseSettings], [CouchDBSettings])
            if ( in_array( $c['engine'], array( 'couchbase', 'couchdb' ), true ) )
            {
                $couch = array();
                if ( !empty( $c['options']['ssl'] ) )
                    $couch['TLS'] = in_array( strtolower( $c['options']['ssl'] ), array( '1', 'true', 'enabled', 'yes', 'on', 'required' ), true ) ? 'enabled' : 'disabled';
                if ( !empty( $c['options']['ssl_ca'] ) )
                    $couch['TLSCAFile'] = $c['options']['ssl_ca'];
                if ( $c['engine'] === 'couchbase' && !empty( $c['options']['scan_consistency'] )
                     && in_array( $c['options']['scan_consistency'], array( 'request_plus', 'not_bounded', 'auto' ), true ) )
                    $couch['ScanConsistency'] = $c['options']['scan_consistency'];
                if ( $couch )
                    $parameters[$c['engine']] = $couch;
            }
            // the graph databases: TLS and its CA ([Neo4jSettings] ...), SurrealDB's namespace
            if ( in_array( $c['engine'], array( 'neo4j', 'neptune', 'arangodb', 'surrealdb' ), true ) )
            {
                $graph = array();
                if ( !empty( $c['options']['ssl'] ) )
                    $graph['TLS'] = in_array( strtolower( $c['options']['ssl'] ), array( '1', 'true', 'enabled', 'yes', 'on', 'required' ), true ) ? 'enabled' : 'disabled';
                if ( !empty( $c['options']['ssl_ca'] ) )
                    $graph['TLSCAFile'] = $c['options']['ssl_ca'];
                if ( $c['engine'] === 'surrealdb' && !empty( $c['options']['namespace'] ) )
                    $graph['Namespace'] = $c['options']['namespace'];
                if ( $graph )
                    $parameters[$c['engine']] = $graph;
            }
            // MonetDB: the schema of the tables ([MonetDBSettings] Schema)
            if ( $c['engine'] === 'monetdb' && isset( $c['options']['schema'] ) )
                $parameters['monetdb'] = array( 'Schema' => $c['options']['schema'] );
            // ClickHouse: HTTPS and the certificate check ([ClickHouseSettings])
            if ( $c['engine'] === 'clickhouse' )
            {
                $clickhouse = array();
                if ( isset( $c['options']['secure'] ) )
                    $clickhouse['Secure'] = $c['options']['secure'];
                if ( isset( $c['options']['verify_tls'] ) )
                    $clickhouse['VerifyTLS'] = $c['options']['verify_tls'];
                $parameters['clickhouse'] = $clickhouse;
            }
        }
        else
        {
            $driver = isset( $c['options']['driver'] ) && in_array( $c['options']['driver'], $engine['pdo'], true ) && in_array( $c['options']['driver'], PDO::getAvailableDrivers(), true )
                    ? $c['options']['driver'] : $engine['pdo_driver'];
            $plan['via'] = 'pdo';
            $parameters['pdo_driver'] = $driver;
            $parameters['pdo_dsn'] = isset( $c['options']['dsn'] ) ? $c['options']['dsn'] : self::dsn( $c['engine'], $driver, $c['server'], $port, $database, $c['options'] );
            $parameters['pdo_dialect'] = isset( $c['options']['dialect'] ) ? $c['options']['dialect'] : ( $c['engine'] === 'sqlserver' ? 'sqlserver' : ( $c['engine'] === 'oracle' ? 'oracle' : '' ) );
            $parameters['pdo_options'] = array( PDO::ATTR_TIMEOUT => self::connectTimeout() );
        }
        $plan['parameters'] = $parameters;
        return $plan;
    }

    /**
     * The PDO data source name of a connection (pure).
     *
     * @param string $engine
     * @param string $driver
     * @param string $server
     * @param int $port
     * @param string $database
     * @param array $options
     * @return string
     */
    public static function dsn( $engine, $driver, $server, $port, $database, array $options = array() )
    {
        $server = (string)$server;
        $port = (int)$port;
        switch ( $driver )
        {
            case 'sqlite':
                return 'sqlite:' . $database;
            case 'mysql':
                return 'mysql:host=' . $server . ( $port ? ';port=' . $port : '' ) . ';dbname=' . $database . ';charset=utf8mb4';
            case 'pgsql':
                return 'pgsql:host=' . $server . ( $port ? ';port=' . $port : '' ) . ';dbname=' . $database;
            case 'oci':
                return 'oci:dbname=//' . $server . ( $port ? ':' . $port : '' ) . '/' . $database . ';charset=AL32UTF8';
            case 'sqlsrv':
                return 'sqlsrv:Server=' . $server . ( $port ? ',' . $port : '' ) . ';Database=' . $database;
            case 'dblib':
                return 'dblib:host=' . $server . ( $port ? ':' . $port : '' ) . ';dbname=' . $database . ';charset=UTF-8';
            case 'odbc':
                $odbcDriver = isset( $options['odbc_driver'] ) ? $options['odbc_driver'] : 'ODBC Driver 18 for SQL Server';
                return 'odbc:Driver={' . $odbcDriver . '};Server=' . $server . ( $port ? ',' . $port : '' ) . ';Database=' . $database;
        }
        return '';
    }

    /**
     * Tries a connection: opens it, asks the server's version and its tables, and closes it.
     *
     * @param string|array $connection an identifier or a descriptor
     * @param string|null $password the password itself, for a test before saving
     * @return array ok, engine, via, version, tables (count or null), ms, error
     */
    public static function test( $connection, $password = null )
    {
        $c = is_array( $connection ) ? self::normalize( $connection ) : self::get( (string)$connection );
        $result = array( 'ok' => false, 'engine' => '', 'via' => '', 'version' => '', 'tables' => null, 'ms' => 0, 'error' => '' );
        if ( $c === null )
        {
            $result['error'] = 'There is no such connection.';
            return $result;
        }
        $result['engine'] = $c['engine'];
        $started = microtime( true );
        // an import source: its collections are listed instead
        if ( class_exists( 'expCloudNoSQLSources' ) && expCloudNoSQLSources::isSource( $c['engine'] ) )
        {
            $result = array_merge( $result, array( 'via' => 'http' ), expCloudNoSQLSources::test( $c, $password ) );
            $result['ms'] = (int)round( ( microtime( true ) - $started ) * 1000 );
            return $result;
        }
        if ( $c['origin'] === 'site' )
        {
            $db = eZDB::instance();
            $result['via'] = 'ez';
        }
        else
        {
            $plan = self::plan( $c, $password );
            $result['via'] = $plan['via'];
            // a server that does not answer fails within the timeout, not the driver's minute
            if ( $plan['error'] === '' && $c['server'] !== '' && empty( $c['options']['dsn'] ) && $plan['via'] !== 'odbc' && !self::reachable( $c['server'], $plan['parameters']['port'] ?: self::engineTypes()[$c['engine']]['port'] ) )
            {
                $result['error'] = 'The server ' . $c['server'] . ' does not answer on port ' . ( $plan['parameters']['port'] ?: self::engineTypes()[$c['engine']]['port'] ) . ' within ' . self::connectTimeout() . ' s.';
                $result['ms'] = (int)round( ( microtime( true ) - $started ) * 1000 );
                return $result;
            }
            try
            {
                $db = self::open( $c, $password );
            }
            catch ( Throwable $e )
            {
                $result['error'] = $e->getMessage();
                $result['ms'] = (int)round( ( microtime( true ) - $started ) * 1000 );
                return $result;
            }
        }
        try
        {
            $result['version'] = self::serverVersion( $db );
            $tables = expKernelTableSchema::tables( $db );
            $result['tables'] = $tables === null ? null : count( $tables );
            // a server that answers but refuses to list its tables (no rights, no authentication) is not usable
            $result['ok'] = $tables !== null;
            if ( $tables === null )
                $result['error'] = 'Connected, but the server does not list its tables to this user (rights or authentication).';
        }
        catch ( Throwable $e )
        {
            $result['error'] = expSecrets::mask( $e->getMessage(), $c['secret'] !== '' ? array( $c['secret'] ) : array(), $password !== null ? array( $password ) : array() );
        }
        if ( $c['origin'] !== 'site' )
        {
            try
            {
                $db->close();
            }
            catch ( Throwable $e )
            {
            }
        }
        $result['ms'] = (int)round( ( microtime( true ) - $started ) * 1000 );
        return $result;
    }

    /**
     * The file names a file engine's connection may name (pure).
     *
     * @param string $engine sqlite, msaccess or duckdb
     * @return string a pattern for sqlitePath()
     */
    public static function filePattern( $engine )
    {
        if ( $engine === 'msaccess' )
            return '/\.(accdb|mdb)$/i';
        if ( $engine === 'duckdb' )
            return '/\.(duckdb|ddb|db)$/i';
        return '/\.(db|sqlite|sqlite3)$/i';
    }

    /**
     * The absolute path of a SQLite (or, with its pattern, MS Access) connection's file, or null when it is not allowed:
     * the file must be in one of the SQLiteDirectories and its name must match the pattern.
     *
     * @param string $file relative to the installation, or absolute
     * @param string $pattern the file names allowed
     * @return string|null
     */
    public static function sqlitePath( $file, $pattern = '/\.(db|sqlite|sqlite3)$/i' )
    {
        $file = trim( (string)$file );
        if ( $file === '' || strpos( $file, "\0" ) !== false || !preg_match( $pattern, $file ) )
            return null;
        $root = rtrim( eZSys::rootDir(), '/' );
        $path = eZDir::isAbsolutePath( $file ) ? $file : $root . '/' . $file;
        $allowedDirs = array();
        foreach ( self::sqliteDirectories() as $allowed )
        {
            $allowedReal = self::realDirectory( eZDir::isAbsolutePath( $allowed ) ? $allowed : $root . '/' . $allowed, true );
            if ( $allowedReal !== null )
                $allowedDirs[] = $allowedReal;
        }
        $dir = self::realDirectory( dirname( $path ) );
        if ( $dir === null )
            return null;
        foreach ( $allowedDirs as $allowedReal )
        {
            if ( $dir === $allowedReal || eZDir::isInside( $dir, $allowedReal ) )
                return $dir . '/' . basename( $path );
        }
        return null;
    }

    /** @return string[] the directories a SQLite file may be in, as set */
    public static function sqliteDirectories()
    {
        try
        {
            $ini = eZINI::instance( 'datatable.ini' );
            if ( $ini->hasVariable( 'ConnectionSettings', 'SQLiteDirectories' ) )
                return array_values( array_filter( array_map( function ( $d ) { return rtrim( trim( (string)$d ), '/' ); },
                                                              (array)$ini->variable( 'ConnectionSettings', 'SQLiteDirectories' ) ), 'strlen' ) );
        }
        catch ( Throwable $e )
        {
        }
        return array( 'var/datatable' );
    }

    /**
     * Whether a server may be reached ([ConnectionSettings] AllowedHosts[]; any when the list is empty).
     *
     * @param string $host
     * @return bool
     */
    public static function hostAllowed( $host )
    {
        $allowed = array();
        try
        {
            $ini = eZINI::instance( 'datatable.ini' );
            if ( $ini->hasVariable( 'ConnectionSettings', 'AllowedHosts' ) )
                $allowed = array_values( array_filter( array_map( 'trim', (array)$ini->variable( 'ConnectionSettings', 'AllowedHosts' ) ), 'strlen' ) );
        }
        catch ( Throwable $e )
        {
        }
        if ( !$allowed || in_array( '*', $allowed, true ) )
            return true;
        return in_array( strtolower( (string)$host ), array_map( 'strtolower', $allowed ), true );
    }

    /**
     * Whether the table exp_data_connection exists on the site's database.
     *
     * @param bool $fresh
     * @return bool
     */
    public static function installed( $fresh = false )
    {
        try
        {
            return expKernelTableSchema::exists( expDataConnection::TABLE, null, $fresh ) === true;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * Creates the kernel tables of the data tables (exp_data_connection) and of the secret store when missing.
     *
     * @param string[] $messages
     * @return bool
     */
    public static function install( &$messages = array() )
    {
        $ok = expKernelTableSchema::install( array( expDataConnection::TABLE, 'exp_secret' ), null, null, $messages );
        expKernelTableSchema::reset();
        return $ok;
    }

    /**
     * Closes the connections opened in this request (the next request opens its own).
     */
    public static function closeAll()
    {
        foreach ( self::$open as $db )
        {
            try
            {
                $db->close();
            }
            catch ( Throwable $e )
            {
            }
        }
        self::$open = array();
    }

    /**
     * Tests: connections instead of the settings and the table (null for the real ones), and forgets the class map.
     *
     * @param array|null $connections identifier => descriptor
     */
    public static function setConnections( $connections )
    {
        self::closeAll();
        self::$classMap = null;
        if ( $connections === null )
        {
            self::$override = null;
            return;
        }
        self::$override = array();
        foreach ( $connections as $id => $connection )
            self::$override[(string)$id] = self::normalize( array( 'identifier' => $id ) + $connection );
    }

    /**
     * Tests: the class map ([ClassSettings] Connection[]) instead of the settings.
     *
     * @param array|null $map class => identifier
     */
    public static function setClassMap( $map )
    {
        self::$classMap = $map;
    }

    /** @return array the site's own database as a descriptor */
    public static function siteDescriptor()
    {
        $engine = 'mysql';
        $database = '';
        try
        {
            $ini = eZINI::instance( 'site.ini' );
            $impl = strtolower( (string)$ini->variable( 'DatabaseSettings', 'DatabaseImplementation' ) );
            $engine = strpos( $impl, 'duckdb' ) !== false ? 'duckdb' : ( strpos( $impl, 'turso' ) !== false ? 'turso' : ( strpos( $impl, 'libsql' ) !== false || $impl === 'sqld' ? 'libsql'
                    : ( strpos( $impl, 'sqlite' ) !== false ? 'sqlite' : ( strpos( $impl, 'postgres' ) !== false ? 'postgresql'
                    : ( strpos( $impl, 'oracle' ) !== false ? 'oracle' : ( strpos( $impl, 'mongo' ) !== false ? 'mongodb' : 'mysql' ) ) ) ) ) );
            if ( strpos( $impl, 'monetdb' ) !== false )
                $engine = 'monetdb';
            $database = (string)$ini->variable( 'DatabaseSettings', 'Database' );
        }
        catch ( Throwable $e )
        {
        }
        return array( 'identifier' => self::SITE, 'name' => 'This installation\'s database', 'engine' => $engine, 'server' => '',
                      'port' => 0, 'database' => $database, 'user' => '', 'secret' => '', 'options' => array(), 'description' => '',
                      'read_only' => false, 'origin' => 'site', 'id' => 0, 'modified' => 0 );
    }

    /** @return int seconds */
    public static function connectTimeout()
    {
        try
        {
            $ini = eZINI::instance( 'datatable.ini' );
            if ( $ini->hasVariable( 'ConnectionSettings', 'ConnectTimeout' ) && is_numeric( $ini->variable( 'ConnectionSettings', 'ConnectTimeout' ) ) )
                return max( 1, min( 60, (int)$ini->variable( 'ConnectionSettings', 'ConnectTimeout' ) ) );
        }
        catch ( Throwable $e )
        {
        }
        return 5;
    }

    /**
     * @param eZDBInterface $db
     * @return string
     */
    public static function serverVersion( $db )
    {
        try
        {
            $version = $db->databaseServerVersion();
            if ( is_array( $version ) )
                return (string)( isset( $version['string'] ) ? $version['string'] : implode( '.', array_filter( $version, 'is_scalar' ) ) );
            return (string)$version;
        }
        catch ( Throwable $e )
        {
            return '';
        }
    }

    /**
     * Forgets an open connection (after a change of it).
     *
     * @param string $identifier
     */
    protected static function forget( $identifier )
    {
        if ( isset( self::$open[$identifier] ) )
        {
            try
            {
                self::$open[$identifier]->close();
            }
            catch ( Throwable $e )
            {
            }
            unset( self::$open[$identifier] );
        }
    }

    /** A new request (Velocity keeps the process): the connections of the last one are closed. */
    protected static function checkRequest()
    {
        $key = getmypid() . ':' . ( isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string)$_SERVER['REQUEST_TIME_FLOAT'] : '' )
             . ':' . ( isset( $GLOBALS['eZDBGlobalInstance'] ) && is_object( $GLOBALS['eZDBGlobalInstance'] ) ? spl_object_id( $GLOBALS['eZDBGlobalInstance'] ) : 0 );
        if ( $key !== self::$requestKey )
        {
            if ( self::$requestKey !== '' )
                self::closeAll();
            self::$requestKey = $key;
        }
    }

    /** @return array class => identifier */
    protected static function classMap()
    {
        if ( self::$classMap !== null )
            return self::$classMap;
        $map = array();
        try
        {
            $ini = eZINI::instance( 'datatable.ini' );
            if ( $ini->hasVariable( 'ClassSettings', 'Connection' ) )
                foreach ( (array)$ini->variable( 'ClassSettings', 'Connection' ) as $class => $identifier )
                    if ( is_string( $class ) && $class !== '' && is_string( $identifier ) && trim( $identifier ) !== '' )
                        $map[$class] = trim( $identifier ) === self::SITE ? '' : trim( $identifier );
        }
        catch ( Throwable $e )
        {
        }
        return self::$classMap = $map;
    }

    /**
     * @param string $host
     * @param int $port
     * @return bool
     */
    protected static function reachable( $host, $port )
    {
        $host = trim( (string)$host, '[]' );
        if ( $host === 'localhost' || $host === '' || !(int)$port )
            return true;
        $socket = @fsockopen( strpos( $host, ':' ) !== false ? '[' . $host . ']' : $host, (int)$port, $errno, $errstr, self::connectTimeout() );
        if ( !$socket )
            return false;
        fclose( $socket );
        return true;
    }

    /**
     * @param string $engine
     * @return bool whether the PHP extension of the kernel's handler is loaded
     */
    protected static function extensionLoaded( $engine )
    {
        switch ( $engine )
        {
            case 'sqlite':
                return extension_loaded( 'sqlite3' );
            case 'mysql':
                return extension_loaded( 'mysqli' );
            case 'postgresql':
            case 'cockroachdb':
            case 'yugabytedb':
            case 'spanner':
            case 'neon':
            case 'supabase':
            case 'aurorapostgresql':
            case 'alloydb':
            case 'timescaledb':
            case 'citus':
            case 'questdb':
            case 'materialize':
            case 'risingwave':
            case 'cratedb':
                return extension_loaded( 'pgsql' );
            case 'duckdb':
                return class_exists( 'expDuckDBFFI' ) && expDuckDBFFI::ffiUsable();
            // plain PHP: MAPI over a socket, HTTP through curl or PHP's own stream
            case 'monetdb':
                return class_exists( 'expMonetDBMapi' ) && function_exists( 'stream_socket_client' );
            case 'clickhouse':
                return class_exists( 'expClickHouseHttp' ) && ( function_exists( 'curl_init' ) || ini_get( 'allow_url_fopen' ) );
            case 'oracle':
                return extension_loaded( 'oci8' );
            case 'mongodb':
                return extension_loaded( 'mongodb' ) && class_exists( 'MongoDB\\Client' );
            case 'firebird':
                return class_exists( 'expFirebirdTransport' ) && expFirebirdTransport::availableLayer() !== null;
            case 'libsql':
            case 'turso':
                return function_exists( 'curl_init' ) || filter_var( ini_get( 'allow_url_fopen' ), FILTER_VALIDATE_BOOLEAN );
            case 'db2':
            case 'informix':
                return class_exists( 'expDb2Transport' ) && expDb2Transport::availableLayer() !== null;
            case 'cassandra':
            case 'scylladb':
                return class_exists( 'expCassandraTransport' ) && expCassandraTransport::availableLayer() !== null;
            case 'couchbase':
                return extension_loaded( 'curl' );
            case 'couchdb':
            case 'neo4j':
            case 'neptune':
            case 'arangodb':
            case 'surrealdb':
                // the SQL is answered on an in-memory SQLite copy
                return extension_loaded( 'curl' ) && extension_loaded( 'sqlite3' );
            case 'hana':
                return class_exists( 'expHANATransport' ) && expHANATransport::availableLayer() !== null;
            case 'ase':
                return class_exists( 'expASEPDOTransport' ) && expASEPDOTransport::chooseASELayer( 'auto' ) !== null;
        }
        return false;
    }

    /**
     * The real path of a directory, made when $create and it is missing.
     *
     * @param string $dir
     * @param bool $create
     * @return string|null
     */
    protected static function realDirectory( $dir, $create = false )
    {
        if ( !is_dir( $dir ) && $create )
            @mkdir( $dir, eZDir::dirMode( 0775 ), true );
        $real = realpath( $dir );
        return $real === false ? null : rtrim( $real, '/' );
    }
}
?>
