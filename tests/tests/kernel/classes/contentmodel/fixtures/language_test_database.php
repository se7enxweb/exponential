<?php
/**
 * The database of the tests of the languages without a bit: SQLite in memory, or with EXP_LANGUAGE_TEST_DSN a server, so
 * that the same tests run on every engine:
 *
 *   mysql://user:password@host:port/name, postgresql://..., oracle://user:password@host:port/service, mongodb://host:port/name
 *
 * mysql and postgresql: ?socket=<file, or the directory of PostgreSQL's> at the end asks a server without a network port.
 *
 * Everything in that database is removed. Its name (Oracle: its user) must have "test" as a word, or the tests refuse it.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
final class expLanguageTestDatabase
{
    const DRIVERS = array( 'mysql' => 'eZMySQLiDB', 'postgresql' => 'eZPostgreSQLDB', 'oracle' => 'eZOracleDB', 'mongodb' => 'expLanguageTestMongoDB' );

    /** @return array|null the parts of EXP_LANGUAGE_TEST_DSN; null: SQLite in memory */
    public static function server()
    {
        $dsn = trim( (string)getenv( 'EXP_LANGUAGE_TEST_DSN' ) );
        if ( $dsn === '' )
            return null;
        $parts = parse_url( $dsn );
        if ( !isset( $parts['scheme'], $parts['host'], $parts['path'], self::DRIVERS[$parts['scheme']] ) )
            throw new RuntimeException( 'EXP_LANGUAGE_TEST_DSN is not <engine>://<user>:<password>@<host>:<port>/<name>' );
        parse_str( $parts['query'] ?? '', $more );
        $parts['socket'] = (string)( $more['socket'] ?? '' );
        $parts['name'] = trim( $parts['path'], '/' );
        $owned = $parts['scheme'] === 'oracle' ? $parts['user'] ?? '' : $parts['name'];
        if ( !preg_match( '/(^|_)test(_|$)/iD', $owned ) )
            throw new RuntimeException( "'$owned' is not the name of a test database; everything in it would be removed" );
        return $parts;
    }

    /** @return string the class of the driver */
    public static function driver()
    {
        $server = self::server();
        return $server ? self::DRIVERS[$server['scheme']] : 'eZSQLite3DB';
    }

    /** @return string|null why these tests cannot run here */
    public static function missing()
    {
        $extension = array( 'mysql' => 'mysqli', 'postgresql' => 'pgsql', 'oracle' => 'oci8', 'mongodb' => 'mongodb' )[self::server()['scheme'] ?? ''] ?? 'sqlite3';
        return extension_loaded( $extension ) ? null : "The PHP extension $extension is not loaded";
    }

    /**
     * The database with all tables of the kernel, empty.
     *
     * @param string $class of the connection, a child of expLanguageTestDriver
     * @return eZDBInterface
     */
    public static function create( $class )
    {
        // nobody signed in: without its row the anonymous user has no number, which PostgreSQL refuses as ''
        $GLOBALS['eZUserGlobalInstance_'] = new eZUser( array( 'contentobject_id' => eZUser::anonymousId(), 'login' => 'anonymous' ) );
        $server = self::server();
        if ( !$server )
        {
            $db = new $class( self::parameters( array( 'database' => ':memory:' ) ) );
            foreach ( explode( ";\n", (string)file_get_contents( dirname( __DIR__, 6 ) . '/kernel/sql/sqlite/schema.sql' ) ) as $sql )
                if ( preg_match( '/^\s*CREATE /im', $sql ) )
                    $db->query( $sql );
            return $db;
        }
        $oracle = $server['scheme'] === 'oracle';
        if ( $oracle )
            ezpExtensionHelper::load( 'ezoracle' ); // its settings: the schema handler and the names of columns
        $db = new $class( self::parameters( array( 'server' => $oracle ? '' : ( $server['scheme'] === 'postgresql' && $server['socket'] !== '' ? $server['socket'] : $server['host'] ),
                                                   'socket' => $server['scheme'] === 'mysql' && $server['socket'] !== '' ? $server['socket'] : false, 'port' => $server['port'] ?? '',
                                                   'user' => rawurldecode( $server['user'] ?? '' ), 'password' => rawurldecode( $server['pass'] ?? '' ),
                                                   'database' => $oracle ? $server['host'] . ':' . ( $server['port'] ?? 1521 ) . '/' . $server['name'] : $server['name'] ) ) );
        if ( !$db->isConnected() )
            throw new RuntimeException( 'The database of EXP_LANGUAGE_TEST_DSN cannot be reached' );
        if ( $server['scheme'] === 'mongodb' )
            $db->makeEmpty();
        else
            self::emptyTables( $db, $server['scheme'] );
        expKernelTableSchema::reset();
        $db->log = array();
        return $db;
    }

    /**
     * A database without tables: another one in memory, or the one of the server after its tables are removed.
     *
     * @param string $class
     * @param eZDBInterface $db the connection to the server
     * @return eZDBInterface
     */
    public static function withoutTables( $class, $db )
    {
        $server = self::server();
        if ( !$server )
            return new $class( self::parameters( array( 'database' => ':memory:' ) ) );
        if ( $server['scheme'] === 'mongodb' )
            $db->getClient()->dropDatabase( $server['name'] );
        else
            foreach ( array( eZDBInterface::RELATION_TABLE => 'TABLE', eZDBInterface::RELATION_SEQUENCE => 'SEQUENCE' ) as $type => $name )
                foreach ( $db->supportedRelationTypes() !== array() && in_array( $type, $db->supportedRelationTypes(), true ) ? $db->relationList( $type ) : array() as $relation )
                    $db->query( "DROP $name $relation" );
        return $db;
    }

    /** Makes the tables that are missing, removes all rows and starts the numbers at 1 again */
    private static function emptyTables( $db, $engine )
    {
        if ( $engine === 'postgresql' )
            $db->query( 'CREATE EXTENSION IF NOT EXISTS pgcrypto' ); // digest(), which md5() of the driver uses
        $kernel = eZDbSchema::read( dirname( __DIR__, 6 ) . '/share/db_schema.dba', true );
        $there = array_map( 'strtolower', $db->relationList() );
        $tables = array_diff( array_keys( $kernel['schema'] ), array( '_info' ) );
        $missing = array_flip( array_diff( $tables, $there ) );
        foreach ( array_diff( $there, $tables ) as $other ) // of a test that makes its own
            $db->query( "DROP TABLE $other" );
        if ( $missing )
        {
            $part = array( '_info' => $kernel['schema']['_info'] ?? array() ) + array_intersect_key( $kernel['schema'], $missing );
            $schema = eZDbSchema::instance( array( 'instance' => $db, 'type' => $db->databaseName(), 'schema' => $part ) );
            if ( !$schema || !$schema->insertSchema( array( 'schema' => true, 'data' => false ) ) )
                throw new RuntimeException( 'The tables could not be made: ' . $db->errorMessage() );
        }
        if ( $engine === 'postgresql' )
        {
            $db->query( 'TRUNCATE TABLE ' . implode( ', ', array_diff( $tables, array_keys( $missing ) ) ?: $tables ) );
            foreach ( $db->arrayQuery( "SELECT sequence_name AS name FROM information_schema.sequences WHERE sequence_schema = 'public'" ) as $row )
                $db->query( 'ALTER SEQUENCE ' . $row['name'] . ' RESTART' );
            return;
        }
        foreach ( array_diff( $tables, array_keys( $missing ) ) as $table )
            if ( $db->arrayQuery( "SELECT COUNT(*) AS amount FROM $table" )[0]['amount'] > 0 )
                $db->query( "TRUNCATE TABLE $table" );
        if ( $engine === 'oracle' )
            foreach ( $db->arrayQuery( "SELECT sequence_name AS name FROM user_sequences WHERE sequence_name NOT LIKE 'ISEQ%'" ) as $row )
                $db->query( 'ALTER SEQUENCE ' . $row['name'] . ' RESTART START WITH 1' );
    }

    private static function parameters( array $own )
    {
        return $own + array( 'server' => '', 'port' => '', 'user' => '', 'password' => '',
                             'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
                             'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
                             'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled', 'show_errors' => false );
    }
}

/** A connection that records each statement once, and lets one with the text $fails fail */
trait expLanguageTestLog
{
    public $log = array();
    public $fails = '';
    /** a statement with this text ends with a TypeError, as from a fault in the code */
    public $breaks = '';
    private $asked = false;

    function query( $sql, $server = false )
    {
        // the drivers of the servers send a SELECT of arrayQuery() with query()
        if ( $this->asked )
            return parent::query( $sql, $server );
        $this->log[] = $sql;
        return $this->refused( $sql ) ? false : parent::query( $this->withFailure( $sql, 'DELETE FROM no_such_table' ), $server );
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->log[] = $sql;
        if ( $this->refused( $sql ) )
            return false;
        $asked = $this->asked;
        $this->asked = true;
        try
        {
            return parent::arrayQuery( $this->withFailure( $sql, 'SELECT * FROM no_such_table' ), $params, $server );
        }
        finally
        {
            $this->asked = $asked;
        }
    }

    private function withFailure( $sql, $failing )
    {
        return $this->fails !== '' && strpos( $sql, $this->fails ) !== false ? $failing : $sql;
    }

    /** MongoDB knows no missing table; its driver says a failure by its return value and its message */
    protected function failsWithFalse()
    {
        return $this->databaseName() === 'mongo';
    }

    protected function refused( $sql )
    {
        if ( $this->breaks !== '' && strpos( $sql, $this->breaks ) !== false )
            throw new TypeError( 'broken by the test' );
        if ( $this->fails === '' || strpos( $sql, $this->fails ) === false || !$this->failsWithFalse() )
            return false;
        $this->ErrorMessage = 'refused by the test';
        return true;
    }
}

if ( expLanguageTestDatabase::driver() === 'expLanguageTestMongoDB' )
    require_once __DIR__ . '/language_test_mongodb.php';
if ( !class_exists( 'expLanguageTestDriver', false ) )
    class_alias( expLanguageTestDatabase::driver(), 'expLanguageTestDriver' );
