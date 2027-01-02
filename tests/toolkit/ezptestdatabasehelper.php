<?php
/**
 * File containing the ezpTestDatabaseHelper class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

/**
 * Helper class to deal with common tasks related to the test database.
 */
class ezpTestDatabaseHelper
{
    public static $schemaFile = 'share/db_schema.dba';
    public static $dataFile = 'share/db_data.dba';

    /**
     * Creates a new test database
     *
     * @param ezpDsn $dsn
     * @param array $sqlFiles array( array( string => string ) )
     * @param bool $removeExisting
     * @return mixed
     */
    public static function create( ezpDsn $dsn )
    {
        // create() empties an existing database (for Oracle: the schema of the account); only a test database
        $name = $dsn->parts['phptype'] === 'oracle' ? $dsn->user : $dsn->database;
        if ( !self::isSetUpDatabaseName( $name ) )
            throw new RuntimeException( "refusing to set up the database '" . $name . "' for tests: \"test\" is not a word of its name" );

        //oracle unit test doesn't support creating database, just use database string
        if ( $dsn->parts['phptype'] === 'oracle' )
        {
            // every relation of the account, not only the ez* ones eZDBTool::cleanup() removes: the exp_* tables
            // (exp_migration ...) would keep the rows of an earlier test
            $db = ezpDatabaseHelper::useDatabase( $dsn );
            self::clean( $db );
            return $db;
        }

        $db = self::connect( $dsn );
        if ( $db !== null )
        {
            eZDB::setInstance( $db );
            self::clean( $db );
            return $db;
        }

        // the server does not have the database yet: it is made through a connection that does not name it
        $error = '';
        $dbRoot = self::connect( self::serverDsn( $dsn ), $error );
        if ( $dbRoot === null )
        {
            echo $error . PHP_EOL;
            eZExecution::cleanExit();
        }
        $dbRoot->createDatabase( $dsn->database );
        $dbRoot->close();

        $db = self::connect( $dsn, $error );
        if ( $db === null )
            throw new RuntimeException( "the test database '" . $dsn->database . "' could not be made: " . $error );
        eZDB::setInstance( $db );
        return $db;
    }

    /**
     * The server of a DSN without its database, which may not exist yet. PostgreSQL takes the name of the user for a
     * database that is not named, so there it is the server's own, "postgres".
     *
     * @param ezpDsn $dsn stays as it is
     * @return ezpDsn
     */
    public static function serverDsn( ezpDsn $dsn )
    {
        // ezpDsn gives its parts away as a copy: changed there, the DSN would still name the database
        $parts = $dsn->parts;
        $parts['database'] = in_array( $dsn->phptype, array( 'postgresql', 'pgsql' ), true ) ? 'postgres' : null;
        $server = clone $dsn;
        $server->parts = $parts;
        return $server;
    }

    /**
     * A new connection, null when the server does not answer or does not have the database.
     *
     * @param ezpDsn $dsn
     * @param string $error set to the message of the server
     * @return eZDBInterface|null
     */
    private static function connect( ezpDsn $dsn, &$error = '' )
    {
        try
        {
            $db = ezpDatabaseHelper::dbAsRootInstance( $dsn );
        }
        catch ( Exception $e )
        {
            $error = $e->getMessage();
            return null;
        }
        if ( $db->IsConnected )
            return $db;
        $error = (string)$db->ErrorMessage;
        return null;
    }

    /**
     * Whether create() and clean() may empty the database $name: a plain identifier with "test", "tests" or
     * "testdb" (optionally numbered) as one of its "_"-separated words, as the database jobs of CI name theirs
     * (testdb) and as the throwaway databases are named (exp_test_<pid>_<random>). A substring is not enough: "test"
     * is part of latest, contest or pkgtest, words the databases of real installations carry.
     *
     * @param mixed $name
     * @return bool
     */
    public static function isSetUpDatabaseName( $name )
    {
        return is_string( $name ) && preg_match( '/^[A-Za-z0-9_]{1,64}$/D', $name ) === 1
            && preg_match( '/(^|_)test(s|db)?[0-9]*(_|$)/iD', $name ) === 1;
    }

    /**
     * Removes everything inside a database
     *
     * @param eZDBInterface $db
     * @return void
     */
    public static function clean( eZDBInterface $db )
    {
        // removes every table; only in a test database (on Oracle the account's schema: its database is a connect string)
        $name = $db->databaseName() === 'oracle' ? $db->User : $db->DB;
        if ( !self::isSetUpDatabaseName( $name ) )
            throw new RuntimeException( "refusing to empty the database '" . $name . "': \"test\" is not a word of its name" );

        $supportedRelationTypes = $db->supportedRelationTypes();
        foreach( $supportedRelationTypes as $type )
        {
            $relations = $db->relationList( $type );
            foreach( $relations as $relation )
            {
                $db->removeRelation( $relation, $type );
            }
        }
    }

    /**
     * Checks if a database exists or not
     *
     * @param eZDBInterface $db
     * @param string $database
     */
    public static function exists( eZDBInterface $db, $database )
    {
        $databases = $db->availableDatabases();
        return ( is_array( $databases ) and in_array( $database, $databases ) );
    }

    /**
     * Inserts one or more sql files into the test database
     *
     * @param eZDBInterface $db
     * @param array $sqlFiles array( array( string => string ) )
     * @return bool
     */
    public static function insertSqlData( eZDBInterface $db, $sqlFiles )
    {
        if ( !is_array( $sqlFiles ) or count( $sqlFiles ) <= 0 )
            return false;

        foreach( $sqlFiles as $sqlFile )
        {
            if ( is_array( $sqlFile ) )
            {
                $success = $db->insertFile( $sqlFile[0], $sqlFile[1] );
            }
            else
            {
                $success = $db->insertFile( dirname( $sqlFile ), basename( $sqlFile ), false );
            }

            if ( !$success )
            {
                eZDebug::writeWarning( "Failed inserting SQL file $sqlFile[0] ... $sqlFile[1]", __METHOD__ );
            }
        }

        return true;
    }

    /**
     * Inserts the default eZ Publish schema and clean data
     *
     * @param eZDBInterface $db
     * @return bool
     */
    public static function insertDefaultData( eZDBInterface $db )
    {
        return self::insertData( $db, self::$schemaFile, self::$dataFile );
    }

    /**
     * Inserts the eZ Publish schema and optional clean data
     *
     * @param eZDBInterface $db
     * @param string $schemaFile Path to schema file (share/db_schema.dba)
     * @param string|null $dataFile Optional path to data file (share/db_data.dba)
     * @return bool
     */
    public static function insertData( eZDBInterface $db, $schemaFile, $dataFile = null )
    {
        $schemaArray = eZDbSchema::read( $schemaFile, true );
        $dataArray = $dataFile !== null ? eZDbSchema::read( $dataFile, true ) : array();
        $schemaArray = array_merge( $schemaArray, $dataArray );

        $dbSchema = eZDbSchema::instance( $schemaArray );
        if ( $db instanceof eZMySQLiDB )
        {
            $success = $dbSchema->insertSchema( array( 'schema' => true, 'data' => true, 'table_type' => 'innodb' ) );
        }
        else
        {
            $success = $dbSchema->insertSchema( array( 'schema' => true, 'data' => true ) );
        }

        return $success;
    }
}

?>
