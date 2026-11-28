<?php
/**
 * The scenarios of expGraphScenarios against a live server of one graph engine (expGraphTestKit::live(); the test
 * skips without EXP_TEST_<ENGINE>_HOST). Every test starts from an empty database: dropped and made again, or on Neo4j
 * Community, whose one database is neo4j, emptied of the driver's rows.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/expGraphTestKit.php';

abstract class expGraphLiveCase extends PHPUnit\Framework\TestCase
{
    use expGraphScenarios;

    private $saved;

    /** The engine: neo4j, arangodb or surrealdb */
    abstract protected function engine();

    /** The driver class of the engine */
    abstract protected function driverClass();

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The graph drivers need the sqlite3 extension' );
        if ( expGraphTestKit::live( $this->engine() ) === null )
            $this->markTestSkipped( 'No ' . $this->engine() . ' server: set EXP_TEST_' . strtoupper( $this->engine() ) . '_HOST (and _PORT, _USER, _PASSWORD)' );
        $this->saved = expCouchTestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        if ( $this->saved !== null )
            expCouchTestKit::restoreDebug( $this->saved );
        $this->saved = null;
    }

    protected function freshDB()
    {
        $live = expGraphTestKit::live( $this->engine() );
        $class = $this->driverClass();
        $parameters = expCouchTestKit::parameters( array( 'server' => $live['server'], 'port' => $live['port'], 'user' => $live['user'],
                                                          'password' => $live['password'], 'database' => $live['database'] ) );
        if ( $this->engine() === 'surrealdb' )
            $parameters['surrealdb'] = array( 'Namespace' => $live['namespace'] );
        // the driver refuses a database that does not exist: the first connection names none
        $db = new $class( array( 'database' => '' ) + $parameters );
        $store = $db->store();
        $store->dropDatabase( $live['database'] );
        $store->createDatabase( $live['database'] );
        $this->assertNotFalse( $store->serverVersion(), (string)$store->LastError );
        return new $class( $parameters );
    }

    protected function storedRow( $db, $id )
    {
        $rows = $db->store()->byIds( $db->DB, array( $id ) );
        return is_array( $rows ) && isset( $rows[$id] ) ? $rows[$id] : null;
    }
}
