<?php
/**
 * File containing the expKernelTableSchema class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Tables of a .dba schema on any engine: whether a table exists (asked of the engine's own catalogue, never inferred
 * from a query result: MongoDB answers an empty list for a collection that does not exist, MySQL raises), its columns
 * as the engine reports them, and creating the missing ones through the engine's schema handler (MySQL/MariaDB,
 * PostgreSQL, SQLite, SQL Server, DuckDB, Oracle with ezoracle, MongoDB).
 *
 *   expKernelTableSchema::has( 'exppasskey' );                            // the same, for a function that needs its table
 *   expKernelTableSchema::exists( 'exp_secret' );                         // true, false, null (cannot tell)
 *   expKernelTableSchema::install( array( 'exp_secret', 'exp_data_connection' ), null, null, $messages );
 *
 * The data table layer creates its kernel tables with it from the administration (no command needed), and a data
 * table's schema is installed on a named connection the same way (expDataTableSchema).
 *
 * @since 6.0.15
 * @package kernel
 */
class expKernelTableSchema
{
    /** @var array "<db key>:<table>" => bool|null */
    protected static $known = array();

    /** @var array "<db key>:<table>" => array( WeakReference to the connection, bool|null, request ), has() */
    protected static $asked = array();

    /**
     * Seconds a check after a schema change waits for the change to show: behind a read/write split (ProxySQL sending
     * SELECTs to a replica, as on a second serving node) the catalogue is read from a replica that applies the DDL a
     * moment later. 0 checks once.
     * @var float
     */
    public static $settleSeconds = 10.0;

    /**
     * The engine of a connection: mysql, postgresql, sqlite, oracle, mongodb, or the driver's own name (pdo_sqlsrv).
     *
     * @param eZDBInterface|null $db
     * @return string
     */
    public static function type( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $type = strtolower( (string)$db->databaseName() );
        if ( strpos( $type, 'mongo' ) === 0 )
            return 'mongodb';
        if ( $type === 'mysqli' )
            return 'mysql';
        if ( strpos( $type, 'pdo_' ) === 0 && method_exists( $db, 'sqlDialect' ) )
        {
            $dialect = $db->sqlDialect();
            return $dialect === 'generic' ? $type : $dialect;
        }
        return $type;
    }

    /**
     * The tables of a .dba file (share/db_schema.dba when none is given).
     *
     * @param string|null $file
     * @return array name => definition
     */
    public static function read( $file = null )
    {
        $file = $file ?: 'share/db_schema.dba';
        if ( !eZDir::isAbsolutePath( $file ) )
            $file = rtrim( eZSys::rootDir(), '/' ) . '/' . $file;
        if ( !is_readable( $file ) )
            return array();
        $schema = eZDbSchema::read( $file, true );
        if ( isset( $schema['schema'] ) )
            $schema = $schema['schema'];
        unset( $schema['_info'] );
        return is_array( $schema ) ? $schema : array();
    }

    /**
     * Whether a table exists (asked once per connection, table and process unless $fresh).
     *
     * @param string $table
     * @param eZDBInterface|null $db
     * @param bool $fresh
     * @return bool|null null when it cannot be told
     */
    public static function exists( $table, $db = null, $fresh = false )
    {
        $db = $db ?: eZDB::instance();
        $table = (string)$table;
        if ( !preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,127}$/', $table ) )
            return false;
        $key = spl_object_id( $db ) . ':' . $table;
        if ( !$fresh && array_key_exists( $key, self::$known ) )
            return self::$known[$key];
        $names = self::tables( $db );
        if ( $names === null )
            return self::$known[$key] = null;
        $lower = array_map( 'strtolower', $names );
        return self::$known[$key] = in_array( strtolower( $table ), $lower, true );
    }

    /**
     * Whether one table exists, for the functions that are off without their table. Asks for this table alone.
     *
     * "Yes" is kept for the process. "No" and "cannot be told" are kept for the request only: a persistent worker sees
     * a table that an upgrade creates later.
     *
     * @param string $table
     * @param eZDBInterface|null $db
     * @param bool $fresh ask the database again
     * @return bool|null null when it cannot be told
     */
    public static function has( $table, $db = null, $fresh = false )
    {
        $db = $db ?: eZDB::instance();
        $table = (string)$table;
        if ( !preg_match( '/^[a-z_][a-z0-9_]{0,127}$/', $table ) )
            return false;
        $key = spl_object_id( $db ) . ':' . $table;
        $request = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string)$_SERVER['REQUEST_TIME_FLOAT'] : '';
        if ( !$fresh && isset( self::$asked[$key] ) )
        {
            list( $connection, $answer, $when ) = self::$asked[$key];
            // the id of a closed connection is given to a new one
            if ( $connection->get() === $db && ( $answer === true || $when === $request ) )
                return $answer;
        }
        $answer = self::ask( $table, $db );
        self::$asked[$key] = array( WeakReference::create( $db ), $answer, $request );
        return $answer;
    }

    /**
     * Asks the engine's catalogue for one table; an engine without a known catalogue gets a SELECT that returns no rows.
     *
     * @param string $table checked by has()
     * @param eZDBInterface $db
     * @return bool|null
     */
    protected static function ask( $table, $db )
    {
        $type = self::type( $db );
        $documents = in_array( $type, array( 'mongodb', 'couchbase', 'couchdb', 'neo4j', 'neptune', 'arangodb', 'surrealdb' ), true );
        switch ( $type )
        {
            case 'sqlite':
                $sql = "SELECT name FROM sqlite_master WHERE type = 'table' AND name = '$table'";
                break;
            case 'mysql':
                $sql = "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$table'";
                break;
            case 'postgresql':
                if ( $db instanceof expPostgreSQLWireDB && $db->wireProfile()['catalog'] === 'information_schema' )
                    $sql = null;
                else
                    $sql = "SELECT relname AS name FROM pg_class WHERE relkind = 'r' AND relname = '$table'";
                break;
            case 'oracle':
                $sql = "SELECT table_name AS name FROM user_tables WHERE table_name = '" . strtoupper( $table ) . "'";
                break;
            case 'sqlserver':
                // OBJECT_ID() finds the name as a statement would: in the user's schema, then in dbo
                $sql = "SELECT name FROM sys.tables WHERE object_id = OBJECT_ID( '$table' )";
                break;
            case 'duckdb':
                $sql = "SELECT table_name AS name FROM duckdb_tables() WHERE schema_name = 'main' AND NOT temporary AND database_name = current_database() AND table_name = '$table'";
                break;
            default:
                $sql = null;
        }
        if ( $sql !== null )
        {
            $rows = self::tryArrayQuery( $db, $sql );
            if ( $rows !== null )
                return count( $rows ) > 0;
        }
        else
        {
            try
            {
                $names = self::tables( $db );
            }
            catch ( Throwable $e )
            {
                $names = null;
            }
            // an empty list can also mean that an unknown driver has none to give
            if ( $names || ( $names !== null && $documents ) )
                return in_array( $table, array_map( 'strtolower', $names ), true );
        }
        // a document database answers for a collection that is not there, too; inside a transaction a refused statement
        // can end it
        if ( $documents || $db->transactionCounter() > 0 )
            return null;
        return self::tryArrayQuery( $db, "SELECT * FROM $table WHERE 1 = 0" ) === null ? null : true;
    }

    /**
     * Every table (collection) of a connection, from the engine's catalogue.
     *
     * @param eZDBInterface|null $db
     * @return string[]|null null when the catalogue cannot be read
     */
    public static function tables( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $type = self::type( $db );
        $sql = null;
        switch ( $type )
        {
            case 'sqlite':
                $sql = "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'";
                break;
            case 'mysql':
                $sql = "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE()";
                break;
            case 'duckdb':
                $sql = "SELECT table_name AS name FROM duckdb_tables() WHERE schema_name = 'main' AND NOT temporary";
                break;
            case 'monetdb':
                $sql = "SELECT name FROM sys.tables WHERE schema_id = (SELECT id FROM sys.schemas WHERE name = CURRENT_SCHEMA) AND NOT system AND type = 0";
                break;
            case 'clickhouse':
                $sql = "SELECT name FROM system.tables WHERE database = currentDatabase() AND NOT is_temporary AND engine NOT LIKE '%View'";
                break;
            case 'postgresql':
                $sql = "SELECT tablename AS name FROM pg_tables WHERE schemaname = current_schema()";
                // Spanner (PGAdapter), QuestDB and CrateDB: their information_schema lists the tables (CrateDB's in doc)
                if ( $db instanceof expPostgreSQLWireDB && $db->wireProfile()['catalog'] === 'information_schema' )
                    $sql = "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = '" . $db->wireProfile()['table_schema'] . "' AND table_type = 'BASE TABLE'";
                break;
            case 'oracle':
                $sql = "SELECT table_name AS name FROM user_tables";
                break;
            case 'sqlserver':
                $sql = "SELECT table_name AS name FROM information_schema.tables WHERE table_type = 'BASE TABLE'";
                break;
            case 'couchbase':
            case 'couchdb':
            case 'neo4j':
            case 'neptune':
            case 'arangodb':
            case 'surrealdb':
                // every collection of the scope (Couchbase) or table the driver keeps (CouchDB), not only ez* and exp*
                $list = $db->relationList( eZDBInterface::RELATION_TABLE );
                return is_array( $list ) ? array_values( array_map( 'strval', $list ) ) : null;
            case 'mongodb':
                if ( !method_exists( $db, 'listCollectionNames' ) )
                    return null;
                try
                {
                    return array_values( array_map( 'strval', (array)$db->listCollectionNames() ) );
                }
                catch ( Throwable $e )
                {
                    return null;
                }
            default:
                if ( method_exists( $db, 'eZTableList' ) )
                {
                    try
                    {
                        $list = $db->eZTableList();
                        return is_array( $list ) ? array_values( array_map( 'strval', array_keys( $list ) ) ) : null;
                    }
                    catch ( Throwable $e )
                    {
                        return null;
                    }
                }
                return null;
        }
        $rows = self::tryArrayQuery( $db, $sql );
        if ( $rows === null )
            return null;
        $names = array();
        foreach ( $rows as $row )
        {
            $row = array_change_key_case( (array)$row, CASE_LOWER );
            if ( isset( $row['name'] ) )
                $names[] = (string)$row['name'];
        }
        return $names;
    }

    /**
     * Calls $check until it returns true or $seconds (default $settleSeconds) have passed, waiting 0.1 s, then twice
     * as long each time, at most 1 s. Whether it returned true in time.
     *
     * @param callable $check
     * @param float|null $seconds
     * @return bool
     */
    public static function settle( callable $check, $seconds = null )
    {
        $seconds = $seconds === null ? (float)self::$settleSeconds : (float)$seconds;
        $until = microtime( true ) + max( 0.0, $seconds );
        $wait = 0.1;
        while ( true )
        {
            if ( $check() )
                return true;
            $left = $until - microtime( true );
            if ( $left <= 0 )
                return false;
            usleep( (int)( min( $wait, $left ) * 1000000 ) );
            $wait = min( 1.0, $wait * 2 );
        }
    }

    /**
     * Whether a table exists, read again until it shows or $seconds have passed (after a CREATE TABLE).
     *
     * @param string $table
     * @param eZDBInterface|null $db
     * @param float|null $seconds
     * @return bool
     */
    public static function existsSettled( $table, $db = null, $seconds = null )
    {
        return self::settle( function () use ( $table, $db ) {
            return self::exists( $table, $db, true ) === true;
        }, $seconds );
    }

    /**
     * Forgets what has() found for one table.
     *
     * @param string $table
     */
    public static function forget( $table )
    {
        foreach ( array_keys( self::$asked ) as $key )
            if ( substr( $key, strpos( $key, ':' ) + 1 ) === $table )
                unset( self::$asked[$key] );
    }

    /** Forgets what exists() and has() found (tests, after install()). */
    public static function reset()
    {
        self::$known = array();
        self::$asked = array();
    }

    /**
     * Creates the tables of a schema that are missing on a connection.
     *
     * @param string[] $tables the tables to create (all of the schema when empty)
     * @param eZDBInterface|null $db
     * @param array|string|null $schema the schema (name => definition) or a .dba file (share/db_schema.dba when null)
     * @param string[] $messages what was done
     * @return bool whether every table exists afterwards
     */
    public static function install( array $tables, $db = null, $schema = null, &$messages = array() )
    {
        $db = $db ?: eZDB::instance();
        if ( !is_array( $schema ) )
            $schema = self::read( $schema );
        if ( !$tables )
            $tables = array_keys( $schema );
        $missing = array();
        foreach ( $tables as $table )
        {
            if ( !isset( $schema[$table] ) )
            {
                $messages[] = "the schema has no table $table";
                return false;
            }
            $exists = self::exists( $table, $db, true );
            if ( $exists === true )
            {
                $messages[] = "the table $table exists already";
                continue;
            }
            if ( $exists === null )
            {
                $messages[] = "cannot tell whether the table $table exists on this database";
                return false;
            }
            $missing[$table] = $schema[$table];
        }
        if ( !$missing )
            return true;
        $handler = self::handler( $db, $missing );
        if ( !$handler )
        {
            $messages[] = 'no schema handler for ' . self::type( $db );
            return false;
        }
        $type = self::type( $db );
        $before = expAuditIndexSchema::errorHandling( $db );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            $ok = $handler->insertSchema( array( 'schema' => true, 'data' => false, 'table_type' => $type === 'mysql' ? 'innodb' : '' ) );
        }
        catch ( Throwable $e )
        {
            $ok = false;
            $messages[] = $e->getMessage();
        }
        $db->setErrorHandling( $before );
        $all = true;
        foreach ( array_keys( $missing ) as $table )
        {
            // read again until it shows: behind a read/write split the catalogue comes from a replica that applies the
            // CREATE TABLE a moment later (pro.kracker.org on web, 2026-12-20: "could not create" for a table the
            // writer had created). A failed CREATE needs no wait.
            $now = $ok !== false ? self::existsSettled( $table, $db ) : self::exists( $table, $db, true ) === true;
            $messages[] = $now ? "created $table" : "could not create $table" . ( $ok === false && !isset( $e ) ? ' (the schema handler reported a failure: ' . self::lastError( $db ) . ')' : '' );
            $all = $all && $now;
        }
        return $ok !== false && $all;
    }

    /**
     * The connection's last error, for a message ('' when it has none or cannot say).
     *
     * @param eZDBInterface $db
     * @return string
     */
    protected static function lastError( $db )
    {
        try
        {
            $text = method_exists( $db, 'errorMessage' ) ? trim( (string)$db->errorMessage() ) : '';
            $number = method_exists( $db, 'errorNumber' ) ? (int)$db->errorNumber() : 0;
        }
        catch ( Throwable $x )
        {
            return '';
        }
        return $text === '' ? ( $number ? "error $number" : 'no error text' ) : ( $number ? "$number: $text" : $text );
    }

    /**
     * The SQL that install() would run for the given tables, for a preview (empty for MongoDB, which has none).
     *
     * @param array $schema name => definition
     * @param string $type mysql, postgresql, sqlite, oracle
     * @return string
     */
    public static function sql( array $schema, $type )
    {
        $handler = eZDbSchema::instance( array( 'type' => $type === 'mongodb' ? 'mongo' : $type, 'instance' => self::nullDB(), 'schema' => $schema ) );
        if ( !$handler )
            return '';
        $options = array( 'schema' => true, 'data' => false, 'allow_multi_insert' => false, 'diff_friendly' => false,
                          'table_type' => $type === 'mysql' ? 'innodb' : '' );
        try
        {
            $handler->transformSchema( $schema, true );
            return (string)$handler->generateSchemaFile( $schema, $options );
        }
        catch ( Throwable $e )
        {
            return '';
        }
    }

    /**
     * A database that connects to nothing, for writing SQL without a connection (the schema handlers want an instance).
     *
     * @return eZNullDB
     */
    public static function nullDB()
    {
        return new eZNullDB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => '',
                                    'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                    'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                    'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 0,
                                    'use_persistent_connection' => false, 'show_errors' => false ) );
    }

    /**
     * The schema handler of a connection.
     *
     * @param eZDBInterface $db
     * @param array $schema
     * @return eZDbSchemaInterface|false
     */
    public static function handler( $db, array $schema )
    {
        $type = self::type( $db );
        // no schema: the handler reads the database's own (schema() reads it only while its schema is false)
        return eZDbSchema::instance( array( 'type' => $type === 'mongodb' ? $db->databaseName() : $type, 'instance' => $db, 'schema' => $schema ? $schema : false ) );
    }

    /**
     * A query that returns null instead of failing or raising.
     *
     * @param eZDBInterface $db
     * @param string $sql
     * @return array|null
     */
    public static function tryArrayQuery( $db, $sql )
    {
        return expAuditIndexSchema::tryArrayQuery( $db, $sql );
    }
}
?>
