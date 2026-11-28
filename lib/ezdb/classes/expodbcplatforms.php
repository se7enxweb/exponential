<?php
/**
 * File containing the expODBCPlatforms class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The platforms the generic ODBC driver (expODBCDB) reaches through their vendors' ODBC drivers for data table
 * connections and imports: Snowflake, Google BigQuery, Databricks, Teradata, Progress OpenEdge, Claris FileMaker
 * Server, Exasol and Actian Ingres, and the Java databases H2, HyperSQL (HSQLDB) and Apache Derby. Each is a
 * dialect of the driver (Dialect=snowflake ...) with a profile here: the connection string's keywords, the quotes, the paging, the catalogue (tables and columns), the column types of a
 * new table, the escaping of text, the new id and the portable helpers (upsert, group concat, unix time).
 *
 * None of them is a site database: warehouses lack the transactional workload a site needs. They serve the data
 * table layer (read, query, make and fill tables) and exp:odbc:import (their tables into the site's database or
 * another connection).
 *
 * All pure: nothing here opens a connection.
 *
 * @since 6.0.15
 * @package lib
 */
class expODBCPlatforms
{
    /**
     * The profiles.
     *
     *   label        the platform's name
     *   port         the usual port (0: none, or set in the DSN)
     *   driver       array( linux, windows ): the ODBC driver's name as the vendor's installer registers it
     *   keys         the connection string's keywords for server, port, database ('' : not used); hostport: server
     *                and port as host:port in the server keyword
     *   defaults     keyword=value pairs the connection string gets unless ConnectionString sets them
     *   quote        " or `
     *   fold         upper: unquoted names are stored upper case (names are quoted folded, read back lower case)
     *   escape       double (quotes doubled) or backslash (backslash escapes, as Spark, BigQuery, Snowflake read)
     *   paging       limit (LIMIT n OFFSET m), fetch (OFFSET m ROWS FETCH NEXT n ROWS ONLY), fetch_first
     *                (OFFSET m FETCH FIRST n ROWS ONLY), top (TOP n; the offset is dropped in PHP)
     *   no_limit     what LIMIT takes for "no limit" with an offset (limit paging)
     *   version      the statement that reads the server's version ('' : none)
     *   tables       statements that list the tables, tried in turn ({database} the database setting); the
     *                driver's SQLTables when none works
     *   columns      statement of a table's columns: name, type, nullable, def ({table}, {database})
     *   last_id      the statement of the id the last INSERT of the session gave ('' : none)
     *   transactions whether the platform has transactions over ODBC
     *   types        the column types of a new table by the .dba type
     *   identity     the column of a counted key ('' : none, an INT that the writer fills)
     *   primary      key: a PRIMARY KEY clause; not_enforced: PRIMARY KEY (...) NOT ENFORCED; none
     *   indexes      whether CREATE INDEX exists
     *   index_syntax standard or filemaker (CREATE INDEX ON table.column)
     *   column_defaults whether CREATE TABLE takes DEFAULT (Databricks only with a Delta table feature, FileMaker never)
 *   merge        whether MERGE exists (the upsert)
     *   group_concat the aggregate (listagg, string_agg, collect_list, group_concat) or ''
     *   unix         array( to seconds, from seconds ) with {e}, or ''
     *   now          the current time stamp
     */
    const PROFILES = array(
        'snowflake' => array(
            'label' => 'Snowflake', 'port' => 443,
            'driver' => array( 'SnowflakeDSIIDriver', 'SnowflakeDSIIDriver' ),
            'keys' => array( 'server' => 'Server', 'port' => 'Port', 'database' => 'Database' ),
            'defaults' => array(),
            'quote' => '"', 'fold' => 'upper', 'escape' => 'backslash',
            'paging' => 'limit', 'no_limit' => 'NULL',
            'version' => 'SELECT CURRENT_VERSION()',
            'tables' => array( "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = CURRENT_SCHEMA() AND table_type = 'BASE TABLE' ORDER BY table_name" ),
            'columns' => "SELECT column_name AS name, CASE WHEN data_type = 'NUMBER' THEN 'NUMBER(' || numeric_precision || ',' || numeric_scale || ')' WHEN data_type = 'TEXT' THEN 'VARCHAR(' || character_maximum_length || ')' ELSE data_type END AS type, is_nullable AS nullable, column_default AS def FROM information_schema.columns WHERE table_schema = CURRENT_SCHEMA() AND table_name = '{table}' ORDER BY ordinal_position",
            'last_id' => '', 'transactions' => true,
            'types' => array( 'int' => 'NUMBER(10,0)', 'bigint' => 'NUMBER(19,0)', 'double' => 'FLOAT', 'decimal' => 'NUMBER({p},{s})',
                              'char' => 'CHAR({n})', 'varchar' => 'VARCHAR({n})', 'text' => 'VARCHAR' ),
            'identity' => 'NUMBER(19,0) AUTOINCREMENT', 'primary' => 'key', 'indexes' => false, 'index_syntax' => 'standard',
            'column_defaults' => true, 'merge' => true, 'group_concat' => 'listagg',
            'unix' => array( 'DATE_PART(EPOCH_SECOND, {e})', 'TO_TIMESTAMP_NTZ({e})' ), 'now' => 'CURRENT_TIMESTAMP()',
        ),
        'bigquery' => array(
            'label' => 'Google BigQuery', 'port' => 443,
            'driver' => array( 'Simba ODBC Driver for Google BigQuery', 'Simba ODBC Driver for Google BigQuery' ),
            // the project is the Catalog, the dataset the Database setting
            'keys' => array( 'server' => 'Catalog', 'port' => '', 'database' => 'DefaultDataset' ),
            'defaults' => array( 'SQLDialect' => '1' ),
            'quote' => '`', 'fold' => '', 'escape' => 'backslash',
            'paging' => 'limit', 'no_limit' => '9223372036854775807',
            'version' => '',
            'tables' => array( "SELECT table_name AS name FROM `{database}`.INFORMATION_SCHEMA.TABLES WHERE table_type = 'BASE TABLE' ORDER BY table_name" ),
            'columns' => "SELECT column_name AS name, data_type AS type, is_nullable AS nullable, column_default AS def FROM `{database}`.INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{table}' ORDER BY ordinal_position",
            'last_id' => '', 'transactions' => false,
            'types' => array( 'int' => 'INT64', 'bigint' => 'INT64', 'double' => 'FLOAT64', 'decimal' => 'NUMERIC({p},{s})',
                              'char' => 'STRING', 'varchar' => 'STRING', 'text' => 'STRING' ),
            'identity' => '', 'primary' => 'not_enforced', 'indexes' => false, 'index_syntax' => 'standard',
            'column_defaults' => true, 'merge' => true, 'group_concat' => 'string_agg',
            'unix' => array( 'UNIX_SECONDS(TIMESTAMP({e}))', 'TIMESTAMP_SECONDS({e})' ), 'now' => 'CURRENT_TIMESTAMP()',
        ),
        'databricks' => array(
            'label' => 'Databricks', 'port' => 443,
            'driver' => array( 'Simba Spark ODBC Driver', 'Simba Spark ODBC Driver' ),
            // the workspace host, the SQL warehouse's HTTP path in ConnectionString (HTTPPath=/sql/1.0/warehouses/...);
            // the database is the schema (catalog.schema with Unity Catalog: Catalog= in ConnectionString)
            'keys' => array( 'server' => 'Host', 'port' => 'Port', 'database' => 'Schema' ),
            'defaults' => array( 'SSL' => '1', 'ThriftTransport' => '2', 'AuthMech' => '3', 'SparkServerType' => '3' ),
            'quote' => '`', 'fold' => '', 'escape' => 'backslash',
            'paging' => 'limit', 'no_limit' => 'ALL',
            'version' => 'SELECT version()',
            'tables' => array( "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = current_schema() AND table_type <> 'VIEW' ORDER BY table_name",
                               'SHOW TABLES' ),
            'columns' => "SELECT column_name AS name, data_type AS type, is_nullable AS nullable, column_default AS def FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = '{table}' ORDER BY ordinal_position",
            'last_id' => '', 'transactions' => false,
            'types' => array( 'int' => 'INT', 'bigint' => 'BIGINT', 'double' => 'DOUBLE', 'decimal' => 'DECIMAL({p},{s})',
                              'char' => 'STRING', 'varchar' => 'STRING', 'text' => 'STRING' ),
            'identity' => 'BIGINT GENERATED BY DEFAULT AS IDENTITY', 'primary' => 'none', 'indexes' => false, 'index_syntax' => 'standard',
            'column_defaults' => false, 'merge' => true, 'group_concat' => 'collect_list',
            'unix' => array( 'unix_timestamp({e})', 'timestamp_seconds({e})' ), 'now' => 'current_timestamp()',
        ),
        'teradata' => array(
            'label' => 'Teradata Vantage', 'port' => 1025,
            'driver' => array( 'Teradata Database ODBC Driver 20.00', 'Teradata Database ODBC Driver 20.00' ),
            'keys' => array( 'server' => 'DBCName', 'port' => 'TDMSTPortNumber', 'database' => 'Database' ),
            'defaults' => array( 'CharacterSet' => 'UTF8', 'SessionMode' => 'ANSI' ),
            'quote' => '"', 'fold' => '', 'escape' => 'double',
            'paging' => 'top', 'no_limit' => '',
            'version' => "SELECT InfoData FROM DBC.DBCInfoV WHERE InfoKey = 'VERSION'",
            'tables' => array( "SELECT TRIM(TableName) AS name FROM DBC.TablesV WHERE DatabaseName = DATABASE AND TableKind IN ('T', 'O') ORDER BY 1" ),
            'columns' => "SELECT TRIM(ColumnName) AS name, TRIM(ColumnType) AS type, Nullable AS nullable, DefaultValue AS def FROM DBC.ColumnsV WHERE DatabaseName = DATABASE AND TableName = '{table}' ORDER BY ColumnId",
            'last_id' => '', 'transactions' => true,
            'types' => array( 'int' => 'INTEGER', 'bigint' => 'BIGINT', 'double' => 'FLOAT', 'decimal' => 'DECIMAL({p},{s})',
                              'char' => 'CHAR({n}) CHARACTER SET UNICODE', 'varchar' => 'VARCHAR({n}) CHARACTER SET UNICODE',
                              'text' => 'VARCHAR(32000) CHARACTER SET UNICODE' ),
            'identity' => 'BIGINT GENERATED BY DEFAULT AS IDENTITY (START WITH 1 INCREMENT BY 1 NO CYCLE)', 'primary' => 'key',
            'indexes' => true, 'index_syntax' => 'standard',
            'column_defaults' => true, 'merge' => true, 'group_concat' => '',
            'unix' => '', 'now' => 'CURRENT_TIMESTAMP(0)',
        ),
        'openedge' => array(
            'label' => 'Progress OpenEdge', 'port' => 20931,
            'driver' => array( 'Progress OpenEdge 12.8 Driver', 'Progress OpenEdge 12.8 Driver' ),
            'keys' => array( 'server' => 'HostName', 'port' => 'PortNumber', 'database' => 'DatabaseName' ),
            'defaults' => array( 'DefaultSchema' => 'PUB' ),
            'quote' => '"', 'fold' => '', 'escape' => 'double',
            'paging' => 'fetch', 'no_limit' => '',
            'version' => '',
            'tables' => array( "SELECT TBL AS name FROM SYSPROGRESS.SYSTABLES WHERE TBLTYPE = 'T' AND OWNER = 'PUB' ORDER BY TBL" ),
            'columns' => "SELECT COL AS name, COLTYPE AS type, NULLFLAG AS nullable, DFLT_VALUE AS def FROM SYSPROGRESS.SYSCOLUMNS WHERE OWNER = 'PUB' AND TBL = '{table}' ORDER BY ID",
            'last_id' => '', 'transactions' => true,
            'types' => array( 'int' => 'INTEGER', 'bigint' => 'BIGINT', 'double' => 'DOUBLE PRECISION', 'decimal' => 'DECIMAL({p},{s})',
                              'char' => 'CHAR({n})', 'varchar' => 'VARCHAR({n})', 'text' => 'VARCHAR(31995)' ),
            'identity' => '', 'primary' => 'key', 'indexes' => true, 'index_syntax' => 'standard',
            'column_defaults' => true, 'merge' => false, 'group_concat' => '',
            'unix' => '', 'now' => 'SYSTIMESTAMP',
        ),
        'filemaker' => array(
            'label' => 'Claris FileMaker Server', 'port' => 2399,
            'driver' => array( 'FileMaker ODBC', 'FileMaker ODBC' ),
            'keys' => array( 'server' => 'Server', 'port' => 'Port', 'database' => 'Database' ),
            'defaults' => array(),
            'quote' => '"', 'fold' => '', 'escape' => 'double',
            'paging' => 'fetch', 'no_limit' => '',
            'version' => '',
            'tables' => array( 'SELECT TableName AS name FROM FileMaker_BaseTables ORDER BY TableName',
                               'SELECT TableName AS name FROM FileMaker_Tables ORDER BY TableName' ),
            'columns' => "SELECT FieldName AS name, FieldType AS type FROM FileMaker_Fields WHERE TableName = '{table}'",
            'last_id' => '', 'transactions' => false,
            'types' => array( 'int' => 'INT', 'bigint' => 'NUMERIC', 'double' => 'NUMERIC', 'decimal' => 'DECIMAL',
                              'char' => 'VARCHAR({n})', 'varchar' => 'VARCHAR({n})', 'text' => 'VARCHAR' ),
            'identity' => '', 'primary' => 'key', 'indexes' => true, 'index_syntax' => 'filemaker',
            'column_defaults' => false, 'merge' => false, 'group_concat' => '',
            'unix' => '', 'now' => 'CURRENT_TIMESTAMP',
        ),
        'exasol' => array(
            'label' => 'Exasol', 'port' => 8563,
            'driver' => array( 'EXAODBC', 'EXASolution Driver' ),
            'keys' => array( 'server' => 'EXAHOST', 'port' => '', 'database' => 'EXASCHEMA', 'hostport' => true ),
            // no ENCODING: Exasol's ODBC driver 25.2 takes UTF-8 and calls ENCODING=UTF-8 a syntax error of the connection string
            'defaults' => array(),
            'quote' => '"', 'fold' => 'upper', 'escape' => 'double',
            'paging' => 'limit', 'no_limit' => '9223372036854775807',
            'version' => "SELECT PARAM_VALUE FROM EXA_METADATA WHERE PARAM_NAME = 'databaseProductVersion'",
            'tables' => array( 'SELECT TABLE_NAME AS name FROM EXA_ALL_TABLES WHERE TABLE_SCHEMA = CURRENT_SCHEMA ORDER BY TABLE_NAME' ),
            'columns' => "SELECT COLUMN_NAME AS name, COLUMN_TYPE AS type, CASE WHEN COLUMN_IS_NULLABLE THEN 'YES' ELSE 'NO' END AS nullable, COLUMN_DEFAULT AS def FROM EXA_ALL_COLUMNS WHERE COLUMN_SCHEMA = CURRENT_SCHEMA AND COLUMN_TABLE = '{table}' ORDER BY COLUMN_ORDINAL_POSITION",
            'last_id' => '', 'transactions' => true,
            'types' => array( 'int' => 'DECIMAL(10,0)', 'bigint' => 'DECIMAL(19,0)', 'double' => 'DOUBLE', 'decimal' => 'DECIMAL({p},{s})',
                              'char' => 'CHAR({n}) UTF8', 'varchar' => 'VARCHAR({n}) UTF8', 'text' => 'VARCHAR(2000000) UTF8' ),
            'identity' => 'DECIMAL(18,0) IDENTITY', 'primary' => 'key', 'indexes' => false, 'index_syntax' => 'standard',
            'column_defaults' => true, 'merge' => true, 'group_concat' => 'group_concat',
            'unix' => array( 'POSIX_TIME({e})', 'FROM_POSIX_TIME({e})' ), 'now' => 'CURRENT_TIMESTAMP',
        ),
        'ingres' => array(
            'label' => 'Actian Ingres', 'port' => 0,
            'driver' => array( 'Ingres', 'Ingres' ),
            // the vnode or @host,tcp_ip,II (the installation code) in Server; the port is the installation's
            'keys' => array( 'server' => 'Server', 'port' => '', 'database' => 'Database' ),
            'defaults' => array(),
            'quote' => '"', 'fold' => '', 'escape' => 'double',
            'paging' => 'fetch_first', 'no_limit' => '',
            'version' => "SELECT dbmsinfo('_version')",
            'tables' => array( "SELECT TRIM(table_name) AS name FROM iitables WHERE table_type = 'T' AND system_use = 'U' AND table_owner = dbmsinfo('username') ORDER BY 1" ),
            'columns' => "SELECT TRIM(column_name) AS name, TRIM(column_datatype) AS type, column_nulls AS nullable, column_default_val AS def FROM iicolumns WHERE table_name = '{table}' AND table_owner = dbmsinfo('username') ORDER BY column_sequence",
            'last_id' => 'SELECT LAST_IDENTITY()', 'transactions' => true,
            'types' => array( 'int' => 'INTEGER', 'bigint' => 'BIGINT', 'double' => 'FLOAT8', 'decimal' => 'DECIMAL({p},{s})',
                              'char' => 'NCHAR({n})', 'varchar' => 'NVARCHAR({n})', 'text' => 'LONG NVARCHAR' ),
            'identity' => 'BIGINT GENERATED BY DEFAULT AS IDENTITY', 'primary' => 'key', 'indexes' => true, 'index_syntax' => 'standard',
            'column_defaults' => true, 'merge' => true, 'group_concat' => '',
            'unix' => '', 'now' => 'CURRENT_TIMESTAMP',
        ),
        // The Java databases. None has an ODBC driver of its own: H2 and HyperSQL answer the PostgreSQL wire protocol
        // (H2's server with -pg, HyperSQL's server on its own port), so PostgreSQL's ODBC driver (psqlODBC) reaches
        // them; Apache Derby's network server speaks DRDA, which IBM's Db2 ODBC and CLI driver speaks. A commercial
        // ODBC-JDBC bridge (Easysoft, OpenLink) reaches all three through their JDBC drivers: Driver= in the
        // connection's options. Data tables and imports, not site databases.
        'h2' => array(
            'label' => 'H2 Database', 'port' => 5435,
            'driver' => array( 'PostgreSQL Unicode', 'PostgreSQL Unicode(x64)' ),
            'keys' => array( 'server' => 'Server', 'port' => 'Port', 'database' => 'Database' ),
            // H2's PostgreSQL server knows no server-side prepare of psqlODBC's kind
            'defaults' => array( 'UseServerSidePrepare' => '0', 'BoolsAsChar' => '0' ),
            'quote' => '"', 'fold' => 'upper', 'escape' => 'double',
            'paging' => 'fetch', 'no_limit' => '',
            'version' => 'SELECT H2VERSION()',
            'tables' => array( "SELECT TABLE_NAME AS name FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = CURRENT_SCHEMA AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME" ),
            'columns' => "SELECT COLUMN_NAME AS name, CASE WHEN CHARACTER_MAXIMUM_LENGTH IS NOT NULL AND DATA_TYPE LIKE '%CHAR%' THEN DATA_TYPE || '(' || CHARACTER_MAXIMUM_LENGTH || ')' ELSE DATA_TYPE END AS type, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS def FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = CURRENT_SCHEMA AND TABLE_NAME = '{table}' ORDER BY ORDINAL_POSITION",
            'last_id' => '', 'transactions' => true,
            'types' => array( 'int' => 'INTEGER', 'bigint' => 'BIGINT', 'double' => 'DOUBLE PRECISION', 'decimal' => 'DECIMAL({p},{s})',
                              'char' => 'CHAR({n})', 'varchar' => 'VARCHAR({n})', 'text' => 'CHARACTER LARGE OBJECT' ),
            'identity' => 'BIGINT GENERATED BY DEFAULT AS IDENTITY', 'primary' => 'key', 'indexes' => true, 'index_syntax' => 'standard',
            'column_defaults' => true, 'merge' => true, 'group_concat' => 'listagg',
            'unix' => array( 'CAST(EXTRACT(EPOCH FROM {e}) AS BIGINT)', "DATEADD(SECOND, {e}, TIMESTAMP '1970-01-01 00:00:00')" ), 'now' => 'LOCALTIMESTAMP',
        ),
        'hsqldb' => array(
            'label' => 'HyperSQL (HSQLDB)', 'port' => 9001,
            'driver' => array( 'PostgreSQL Unicode', 'PostgreSQL Unicode(x64)' ),
            'keys' => array( 'server' => 'Server', 'port' => 'Port', 'database' => 'Database' ),
            'defaults' => array( 'UseServerSidePrepare' => '0' ),
            'quote' => '"', 'fold' => 'upper', 'escape' => 'double',
            'paging' => 'fetch', 'no_limit' => '',
            'version' => 'VALUES (DATABASE_VERSION())',
            'tables' => array( "SELECT TABLE_NAME AS name FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = CURRENT_SCHEMA AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME" ),
            'columns' => "SELECT COLUMN_NAME AS name, CASE WHEN CHARACTER_MAXIMUM_LENGTH IS NOT NULL AND DATA_TYPE LIKE '%CHAR%' THEN DATA_TYPE || '(' || CHARACTER_MAXIMUM_LENGTH || ')' ELSE DATA_TYPE END AS type, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS def FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = CURRENT_SCHEMA AND TABLE_NAME = '{table}' ORDER BY ORDINAL_POSITION",
            'last_id' => 'CALL IDENTITY()', 'transactions' => true,
            'types' => array( 'int' => 'INTEGER', 'bigint' => 'BIGINT', 'double' => 'DOUBLE', 'decimal' => 'DECIMAL({p},{s})',
                              'char' => 'CHAR({n})', 'varchar' => 'VARCHAR({n})', 'text' => 'VARCHAR(16777216)' ),
            'identity' => 'BIGINT GENERATED BY DEFAULT AS IDENTITY', 'primary' => 'key', 'indexes' => true, 'index_syntax' => 'standard',
            // HyperSQL's MERGE takes no SELECT without FROM as its source
            'column_defaults' => true, 'merge' => false, 'group_concat' => 'group_concat',
            'unix' => array( 'UNIX_TIMESTAMP({e})', 'TIMESTAMP({e})' ), 'now' => 'LOCALTIMESTAMP',
        ),
        'derby' => array(
            'label' => 'Apache Derby', 'port' => 1527,
            'driver' => array( 'IBM DB2 ODBC DRIVER', 'IBM DB2 ODBC DRIVER' ),
            'keys' => array( 'server' => 'Hostname', 'port' => 'Port', 'database' => 'Database' ),
            'defaults' => array( 'Protocol' => 'TCPIP' ),
            'quote' => '"', 'fold' => 'upper', 'escape' => 'double',
            'paging' => 'fetch', 'no_limit' => '',
            'version' => "VALUES SYSCS_UTIL.SYSCS_GET_DATABASE_PROPERTY('DataDictionaryVersion')",
            'tables' => array( "SELECT t.TABLENAME AS name FROM SYS.SYSTABLES t JOIN SYS.SYSSCHEMAS s ON s.SCHEMAID = t.SCHEMAID WHERE t.TABLETYPE = 'T' AND s.SCHEMANAME = CURRENT SCHEMA ORDER BY 1" ),
            'columns' => "SELECT c.COLUMNNAME AS name, CAST(c.COLUMNDATATYPE AS VARCHAR(128)) AS type, 'YES' AS nullable, CAST(c.COLUMNDEFAULT AS VARCHAR(1000)) AS def FROM SYS.SYSCOLUMNS c JOIN SYS.SYSTABLES t ON t.TABLEID = c.REFERENCEID JOIN SYS.SYSSCHEMAS s ON s.SCHEMAID = t.SCHEMAID WHERE s.SCHEMANAME = CURRENT SCHEMA AND t.TABLENAME = '{table}' ORDER BY c.COLUMNNUMBER",
            'last_id' => 'VALUES IDENTITY_VAL_LOCAL()', 'transactions' => true,
            'types' => array( 'int' => 'INTEGER', 'bigint' => 'BIGINT', 'double' => 'DOUBLE', 'decimal' => 'DECIMAL({p},{s})',
                              'char' => 'CHAR({n})', 'varchar' => 'VARCHAR({n})', 'text' => 'VARCHAR(32672)' ),
            'identity' => 'BIGINT GENERATED BY DEFAULT AS IDENTITY', 'primary' => 'key', 'indexes' => true, 'index_syntax' => 'standard',
            // Derby's MERGE takes a table or view as its source only
            'column_defaults' => true, 'merge' => false, 'group_concat' => '',
            'unix' => '', 'now' => 'CURRENT_TIMESTAMP',
        ),
    );

    /** Other names of the platforms */
    const ALIASES = array( 'snowflakecomputing' => 'snowflake', 'google_bigquery' => 'bigquery', 'gbq' => 'bigquery',
                           'spark' => 'databricks', 'databrickssql' => 'databricks', 'vantage' => 'teradata', 'progress' => 'openedge',
                           'fms' => 'filemaker', 'claris' => 'filemaker', 'exasolution' => 'exasol', 'actian' => 'ingres', 'actianx' => 'ingres',
                           'h2database' => 'h2', 'hypersql' => 'hsqldb', 'hsql' => 'hsqldb', 'javadb' => 'derby', 'apachederby' => 'derby' );

    /** @return string[] the platforms' names */
    public static function names()
    {
        return array_keys( self::PROFILES );
    }

    /**
     * @param string $name
     * @return bool whether the name (or an alias) is a platform here
     */
    public static function has( $name )
    {
        return isset( self::PROFILES[self::normalize( $name )] );
    }

    /**
     * A platform's name, from an alias too; lower case.
     *
     * @param string $name
     * @return string
     */
    public static function normalize( $name )
    {
        $name = strtolower( trim( (string)$name ) );
        return isset( self::ALIASES[$name] ) ? self::ALIASES[$name] : $name;
    }

    /**
     * A platform's profile.
     *
     * @param string $name
     * @return array
     * @throws InvalidArgumentException for a name that is no platform
     */
    public static function profile( $name )
    {
        $name = self::normalize( $name );
        if ( !isset( self::PROFILES[$name] ) )
            throw new InvalidArgumentException( "'$name' is no ODBC platform (" . implode( ', ', self::names() ) . ')' );
        return self::PROFILES[$name] + array( 'name' => $name );
    }

    /**
     * The vendor driver's usual name.
     *
     * @param string $name
     * @param bool $windows
     * @return string
     */
    public static function defaultDriver( $name, $windows = false )
    {
        $profile = self::profile( $name );
        return $profile['driver'][$windows ? 1 : 0];
    }

    /**
     * The connection string's parts after the driver (pure): server, port, database in the platform's keywords, the
     * platform's defaults unless $extra sets them, then $extra.
     *
     * @param string $name
     * @param string $server
     * @param int $port
     * @param string $database
     * @param string $extra keyword=value pairs, ; separated
     * @param callable $value quotes a value for the connection string
     * @return string[]
     */
    public static function connectionParts( $name, $server, $port, $database, $extra, callable $value )
    {
        $profile = self::profile( $name );
        $keys = $profile['keys'];
        $parts = array();
        $server = trim( (string)$server );
        $port = (int)$port > 0 ? (int)$port : 0;
        // what ConnectionString sets wins: its keyword is not written twice
        $given = array();
        foreach ( explode( ';', (string)$extra ) as $pair )
        {
            $pair = explode( '=', $pair, 2 );
            if ( trim( $pair[0] ) !== '' )
                $given[strtolower( trim( $pair[0] ) )] = true;
        }
        $free = function ( $key ) use ( $given ) { return $key !== '' && !isset( $given[strtolower( $key )] ); };
        if ( $server !== '' && $free( $keys['server'] ) )
        {
            if ( !empty( $keys['hostport'] ) && $port && strpos( $server, ':' ) === false )
                $server .= ':' . $port;
            $parts[] = $keys['server'] . '=' . call_user_func( $value, $server );
        }
        if ( $port && $free( $keys['port'] ) && empty( $keys['hostport'] ) )
            $parts[] = $keys['port'] . '=' . $port;
        if ( (string)$database !== '' && $free( $keys['database'] ) )
            $parts[] = $keys['database'] . '=' . call_user_func( $value, (string)$database );
        foreach ( $profile['defaults'] as $key => $default )
            if ( !isset( $given[strtolower( $key )] ) )
                $parts[] = $key . '=' . $default;
        $extra = trim( (string)$extra, " ;\t\r\n" );
        if ( $extra !== '' )
            $parts[] = $extra;
        return $parts;
    }

    /**
     * A name in the platform's quotes, folded to upper case where the platform stores unquoted names so (a dotted name
     * part by part).
     *
     * @param string $name
     * @param string $identifier
     * @return string
     */
    public static function quoteName( $name, $identifier )
    {
        $profile = self::profile( $name );
        $q = $profile['quote'];
        $out = array();
        foreach ( explode( '.', (string)$identifier ) as $part )
        {
            if ( $part === '' || strpos( $part, "\0" ) !== false )
                throw new InvalidArgumentException( 'An empty name or a name with a NUL byte is no identifier' );
            if ( $profile['fold'] === 'upper' && preg_match( '/^[a-z_][a-z0-9_$]*$/', $part ) )
                $part = strtoupper( $part );
            $out[] = $q . str_replace( $q, $q . $q, $part ) . $q;
        }
        return implode( '.', $out );
    }

    /**
     * A name as the catalogue stores it (upper case on the folding platforms), for a WHERE on the catalogue.
     *
     * @param string $name
     * @param string $identifier
     * @return string
     */
    public static function catalogueName( $name, $identifier )
    {
        $profile = self::profile( $name );
        return $profile['fold'] === 'upper' && preg_match( '/^[a-z_][a-z0-9_$]*$/', (string)$identifier ) ? strtoupper( (string)$identifier ) : (string)$identifier;
    }

    /**
     * Text ready for single quotes.
     *
     * @param string $name
     * @param string|null $text
     * @return string
     */
    public static function escape( $name, $text )
    {
        $profile = self::profile( $name );
        $text = str_replace( "\0", '', (string)$text );
        if ( $profile['escape'] === 'backslash' )
            return strtr( $text, array( '\\' => '\\\\', "'" => "\\'", "\n" => '\\n', "\r" => '\\r' ) );
        return str_replace( "'", "''", $text );
    }

    /**
     * A SELECT of one page; null when no rows are asked for. On the top platforms the statement asks for TOP
     * offset+limit and the caller drops the first $offset rows (dropsOffset()).
     *
     * @param string $name
     * @param string $sql
     * @param int|false|null $limit
     * @param int $offset
     * @return string|null
     */
    public static function limit( $name, $sql, $limit, $offset = 0 )
    {
        $profile = self::profile( $name );
        list( $limit, $offset ) = expDBSQLHelpers::normalizeLimit( $limit, $offset );
        $sql = rtrim( (string)$sql, " \t\r\n;" );
        if ( $limit === 0 )
            return null;
        if ( $limit === false && $offset === 0 )
            return $sql;
        switch ( $profile['paging'] )
        {
            case 'top':
                if ( $limit === false )
                    return $sql;
                $top = $limit + $offset;
                return preg_replace( '/^(\s*SELECT\s+(?:DISTINCT\s+)?)/i', '${1}TOP ' . $top . ' ', $sql, 1 );
            case 'fetch':
                return $sql . "\nOFFSET $offset ROWS" . ( $limit !== false ? " FETCH NEXT $limit ROWS ONLY" : '' );
            case 'fetch_first':
                return $sql . ( $offset ? "\nOFFSET $offset" : '' ) . ( $limit !== false ? "\nFETCH FIRST $limit ROWS ONLY" : '' );
        }
        return $sql . "\nLIMIT " . ( $limit === false ? $profile['no_limit'] : $limit ) . ( $offset ? " OFFSET $offset" : '' );
    }

    /**
     * @param string $name
     * @return bool whether the first $offset rows of a page are dropped in PHP (TOP paging)
     */
    public static function dropsOffset( $name )
    {
        return self::profile( $name )['paging'] === 'top';
    }

    /**
     * The upsert of one row: MERGE where the platform has it.
     *
     * @param string $name
     * @param callable $literal
     * @param string $table
     * @param array $row
     * @param string[] $keyColumns
     * @param string[]|null $updateColumns
     * @return string
     * @throws expDBUnsupportedException without MERGE
     */
    public static function upsert( $name, callable $literal, $table, array $row, array $keyColumns, $updateColumns = null )
    {
        $profile = self::profile( $name );
        if ( !$row || !$keyColumns )
            throw new InvalidArgumentException( 'An upsert needs at least one column and one key column' );
        foreach ( $keyColumns as $key )
            if ( !array_key_exists( $key, $row ) )
                throw new InvalidArgumentException( "The key column '$key' has no value" );
        if ( !$profile['merge'] )
            throw new expDBUnsupportedException( $profile['name'], 'upsert', 'run an UPDATE and, when it changed no row, an INSERT' );
        if ( $updateColumns === null )
            $updateColumns = array_values( array_diff( array_keys( $row ), $keyColumns ) );
        $q = function ( $identifier ) use ( $name ) { return expODBCPlatforms::quoteName( $name, $identifier ); };
        $source = array();
        foreach ( $row as $column => $value )
            $source[] = $literal( $value ) . ' AS ' . $q( $column );
        $on = array();
        foreach ( $keyColumns as $key )
            $on[] = 't.' . $q( $key ) . ' = s.' . $q( $key );
        $sql = 'MERGE INTO ' . $q( $table ) . ' AS t USING (SELECT ' . implode( ', ', $source ) . ') AS s ON (' . implode( ' AND ', $on ) . ')';
        if ( $updateColumns )
        {
            $set = array();
            foreach ( $updateColumns as $column )
                $set[] = $q( $column ) . ' = s.' . $q( $column );
            $sql .= ' WHEN MATCHED THEN UPDATE SET ' . implode( ', ', $set );
        }
        $values = array();
        foreach ( array_keys( $row ) as $column )
            $values[] = 's.' . $q( $column );
        return $sql . ' WHEN NOT MATCHED THEN INSERT (' . implode( ', ', array_map( $q, array_keys( $row ) ) ) . ') VALUES (' . implode( ', ', $values ) . ')';
    }

    /**
     * The values of a group joined into one text.
     *
     * @throws expDBUnsupportedException where the platform has no such aggregate
     */
    public static function groupConcat( $name, callable $literal, $expression, $separator = ',', $orderBy = null )
    {
        $profile = self::profile( $name );
        $sep = $literal( (string)$separator );
        switch ( $profile['group_concat'] )
        {
            case 'listagg':
                return "LISTAGG($expression, $sep)" . ( $orderBy ? " WITHIN GROUP (ORDER BY $orderBy)" : '' );
            case 'string_agg':
                return "STRING_AGG(CAST($expression AS STRING), $sep" . ( $orderBy ? " ORDER BY $orderBy" : '' ) . ')';
            case 'collect_list':
                // Spark keeps no order in collect_list: sorted by value when an order is asked for
                return $orderBy ? "array_join(array_sort(collect_list($expression)), $sep)" : "array_join(collect_list($expression), $sep)";
            case 'group_concat':
                return "GROUP_CONCAT($expression" . ( $orderBy ? " ORDER BY $orderBy" : '' ) . " SEPARATOR $sep)";
        }
        throw new expDBUnsupportedException( $profile['name'], 'group concat', 'join the values in PHP' );
    }

    /**
     * Seconds since 1970 of now or of an expression.
     *
     * @throws expDBUnsupportedException
     */
    public static function unixTimestamp( $name, $expression = null )
    {
        $profile = self::profile( $name );
        if ( !$profile['unix'] )
            throw new expDBUnsupportedException( $profile['name'], 'unix time stamp', 'compute it in PHP' );
        return str_replace( '{e}', $expression === null ? $profile['now'] : (string)$expression, $profile['unix'][0] );
    }

    /**
     * A time stamp of seconds since 1970.
     *
     * @throws expDBUnsupportedException
     */
    public static function fromUnixTimestamp( $name, $expression )
    {
        $profile = self::profile( $name );
        if ( !$profile['unix'] )
            throw new expDBUnsupportedException( $profile['name'], 'time stamp from unix seconds', 'compute it in PHP' );
        return str_replace( '{e}', (string)$expression, $profile['unix'][1] );
    }

    /**
     * A column's type for a .dba field.
     *
     * @param string $name
     * @param array $field
     * @return string
     */
    public static function columnType( $name, array $field )
    {
        $profile = self::profile( $name );
        $types = $profile['types'];
        $type = strtolower( isset( $field['type'] ) ? (string)$field['type'] : 'varchar' );
        $length = isset( $field['length'] ) ? (int)$field['length'] : 0;
        switch ( $type )
        {
            case 'auto_increment':
                return $profile['identity'] !== '' ? $profile['identity'] : $types['bigint'];
            case 'int':
            case 'integer':
            case 'smallint':
            case 'tinyint':
                return $types['int'];
            case 'bigint':
                return $types['bigint'];
            case 'float':
            case 'double':
            case 'real':
                return $types['double'];
            case 'decimal':
            case 'numeric':
                $precision = $length > 0 && $length <= 38 ? $length : 19;
                $scale = isset( $field['scale'] ) ? max( 0, min( $precision, (int)$field['scale'] ) ) : ( $precision >= 4 ? 2 : 0 );
                return str_replace( array( '{p}', '{s}' ), array( $precision, $scale ), $types['decimal'] );
            case 'char':
                return str_replace( '{n}', max( 1, $length ?: 1 ), $types['char'] );
            case 'varchar':
                return str_replace( '{n}', max( 1, $length ?: 255 ), $types['varchar'] );
        }
        // text, longtext, mediumtext, blobs
        return $types['text'];
    }

    /**
     * The statements that make a table of a .dba definition (pure).
     *
     * @param string $name the platform
     * @param string $table
     * @param array $definition fields, indexes
     * @return string[]
     */
    public static function createTable( $name, $table, array $definition )
    {
        $profile = self::profile( $name );
        $q = function ( $identifier ) use ( $name ) { return expODBCPlatforms::quoteName( $name, $identifier ); };
        $primary = isset( $definition['indexes']['PRIMARY']['fields'] ) ? (array)$definition['indexes']['PRIMARY']['fields'] : array();
        $columns = array();
        foreach ( isset( $definition['fields'] ) ? $definition['fields'] : array() as $column => $field )
        {
            $type = self::columnType( $name, $field );
            $auto = isset( $field['type'] ) && $field['type'] === 'auto_increment';
            $notNull = $auto || in_array( $column, $primary, true ) || ( isset( $field['not_null'] ) && (string)$field['not_null'] === '1' );
            $default = '';
            if ( !$auto && array_key_exists( 'default', $field ) && $field['default'] !== false && $field['default'] !== null && $profile['column_defaults'] )
            {
                $value = $field['default'];
                $numeric = in_array( strtolower( (string)$field['type'] ), array( 'int', 'integer', 'bigint', 'float', 'double', 'decimal' ), true );
                $default = $numeric && is_numeric( $value ) ? ' DEFAULT ' . ( 0 + $value ) : ( $numeric ? '' : " DEFAULT '" . self::escape( $name, (string)$value ) . "'" );
            }
            // DEFAULT before NOT NULL (Teradata's order; the others take either); an identity is NOT NULL itself
            $identity = strpos( $type, 'IDENTITY' ) !== false || strpos( $type, 'AUTOINCREMENT' ) !== false;
            $columns[] = '  ' . $q( $column ) . ' ' . $type . $default . ( $notNull && !$identity ? ' NOT NULL' : '' );
        }
        if ( $primary && $profile['primary'] !== 'none' )
            $columns[] = '  PRIMARY KEY (' . implode( ', ', array_map( $q, $primary ) ) . ')' . ( $profile['primary'] === 'not_enforced' ? ' NOT ENFORCED' : '' );
        $statements = array( 'CREATE TABLE ' . $q( $table ) . " (\n" . implode( ",\n", $columns ) . "\n)" );
        if ( $profile['indexes'] )
        {
            foreach ( isset( $definition['indexes'] ) ? $definition['indexes'] : array() as $index => $spec )
            {
                if ( $index === 'PRIMARY' || empty( $spec['fields'] ) )
                    continue;
                $unique = isset( $spec['type'] ) && $spec['type'] === 'unique' ? 'UNIQUE ' : '';
                if ( $profile['index_syntax'] === 'filemaker' )
                {
                    foreach ( (array)$spec['fields'] as $field )
                        $statements[] = 'CREATE INDEX ON ' . $q( $table ) . '.' . $q( $field );
                    continue;
                }
                $fields = implode( ', ', array_map( $q, array_map( function ( $f ) { return is_array( $f ) ? $f['name'] : $f; }, (array)$spec['fields'] ) ) );
                $statements[] = 'CREATE ' . $unique . 'INDEX ' . $q( $index ) . ' ON ' . $q( $table ) . ' (' . $fields . ')';
            }
        }
        return $statements;
    }

    /**
     * The statement that adds a column.
     *
     * @param string $name
     * @param string $table
     * @param string $column
     * @param array $field
     * @return string
     */
    public static function addColumn( $name, $table, $column, array $field )
    {
        $field['not_null'] = '0';
        $word = in_array( self::normalize( $name ), array( 'databricks', 'bigquery', 'exasol', 'snowflake', 'filemaker' ), true ) ? ' ADD COLUMN ' : ' ADD ';
        if ( self::normalize( $name ) === 'databricks' )
            return 'ALTER TABLE ' . self::quoteName( $name, $table ) . ' ADD COLUMNS (' . self::quoteName( $name, $column ) . ' ' . self::columnType( $name, $field ) . ')';
        return 'ALTER TABLE ' . self::quoteName( $name, $table ) . $word . self::quoteName( $name, $column ) . ' ' . self::columnType( $name, $field );
    }

    /**
     * A catalogue statement with its placeholders filled ({table}, {database}); null when it needs a database and
     * none is set.
     *
     * @param string $name
     * @param string $sql
     * @param string $table
     * @param string $database
     * @return string|null
     */
    public static function catalogueStatement( $name, $sql, $table = '', $database = '' )
    {
        if ( strpos( $sql, '{database}' ) !== false )
        {
            if ( trim( (string)$database ) === '' || !preg_match( '/^[A-Za-z0-9_.\-]+$/', (string)$database ) )
                return null;
            $sql = str_replace( '{database}', (string)$database, $sql );
        }
        return str_replace( '{table}', self::escape( $name, self::catalogueName( $name, $table ) ), $sql );
    }

    /**
     * The reader's type (expAccessImport's vocabulary) of a type name the platform's catalogue or ODBC reports.
     *
     * @param string $typeName
     * @param int $scale
     * @return string counter, integer, bigint, double, decimal, datetime, boolean, text, memo, binary
     */
    public static function readerType( $typeName, $scale = 0 )
    {
        $type = strtoupper( trim( (string)$typeName ) );
        $base = preg_replace( '/[\s(].*$/', '', $type );
        if ( strpos( $type, 'IDENTITY' ) !== false || strpos( $type, 'AUTOINCREMENT' ) !== false )
            return 'counter';
        switch ( $base )
        {
            case 'INT':
            case 'INTEGER':
            case 'INT4':
            case 'SMALLINT':
            case 'INT2':
            case 'TINYINT':
            case 'BYTEINT':
            case 'I1':
            case 'I2':
            case 'I':
            case 'SHORT':
            case 'LONG':
                return 'integer';
            case 'BIGINT':
            case 'INT64':
            case 'INT8':
            case 'I8':
                return 'bigint';
            case 'FLOAT':
            case 'FLOAT4':
            case 'FLOAT8':
            case 'FLOAT64':
            case 'DOUBLE':
            case 'REAL':
            case 'F':
                return 'double';
            case 'NUMBER':
            case 'NUMERIC':
            case 'DECIMAL':
            case 'BIGNUMERIC':
            case 'DEC':
            case 'D':
            case 'N':
                return (int)$scale === 0 && preg_match( '/\(\s*(\d+)\s*(?:,\s*0\s*)?\)/', $type, $m ) && (int)$m[1] <= 18 ? ( (int)$m[1] <= 9 ? 'integer' : 'bigint' ) : 'decimal';
            case 'BOOLEAN':
            case 'BOOL':
            case 'BIT':
            case 'LOGICAL':
                return 'boolean';
            case 'DATE':
            case 'TIME':
            case 'DATETIME':
            case 'TIMESTAMP':
            case 'TIMESTAMP_NTZ':
            case 'TIMESTAMP_LTZ':
            case 'TIMESTAMP_TZ':
            case 'DA':
            case 'TS':
            case 'AT':
            case 'INGRESDATE':
            case 'ANSIDATE':
                return 'datetime';
            case 'CHAR':
            case 'CHARACTER':
            case 'VARCHAR':
            case 'NCHAR':
            case 'NVARCHAR':
            case 'CV':
            case 'CF':
            case 'WCHAR':
            case 'WVARCHAR':
                return 'text';
            case 'BINARY':
            case 'VARBINARY':
            case 'BYTES':
            case 'BLOB':
            case 'BYTE':
            case 'BO':
            case 'BF':
            case 'BV':
            case 'LONGVARBINARY':
            case 'CONTAINER':
                return 'binary';
        }
        return 'memo';
    }
}
?>
