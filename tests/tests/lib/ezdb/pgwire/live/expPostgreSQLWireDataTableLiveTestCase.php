<?php
/**
 * The live checks of a database of the PostgreSQL wire protocol that holds data tables, not a site (QuestDB,
 * Materialize, RisingWave, CrateDB): no sequences, so a new row's id is the maximum plus one (serialIDNeedsValue());
 * no locks; transactions only where the profile has them; keys, indexes and DELETE only where the profile has them.
 *
 *  DL-01 - the driver knows the database from version()
 *  DL-02 - the schema handler makes the test table and its rows; new rows get the next id
 *  DL-03 - LIMIT and OFFSET, the SQL helpers that work everywhere
 *  DL-04 - begin(), commit(), lock() and unlock() do not fail where there are no transactions or locks
 *  DL-05 - a data table connection: the schema of the data tables, a persistent class storing, reading, updating and
 *          (where DELETE exists) removing rows
 *  DL-06 - temporary tables exactly where the profile has them
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expPostgreSQLWireLiveTestCase.php';

abstract class expPostgreSQLWireDataTableLiveTestCase extends expPostgreSQLWireLiveTestCase
{
    /**
     * Reads after writes: CrateDB answers a query from a refreshed table only (a primary key lookup at once).
     */
    protected function settle()
    {
        if ( static::PROFILE === 'cratedb' )
            $this->db->query( 'REFRESH TABLE ' . $this->table );
    }

    protected function tearDown(): void
    {
        if ( $this->db && $this->db->isConnected() )
        {
            $this->db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
            foreach ( (array)$this->db->relationList() as $relation )
                if ( strpos( (string)$relation, $this->table ) === 0 )
                    @$this->db->query( 'DROP TABLE ' . $relation );
            $this->db->close();
        }
        $this->db = null;
    }

    public function testSchemaDataAndNewIds()
    {
        $this->createTable();
        $this->settle();
        $rows = $this->db->arrayQuery( "SELECT id, name, body FROM {$this->table} ORDER BY name" );
        $this->assertCount( 2, $rows );
        $this->assertSame( "it's", $rows[0]['name'] );
        $this->assertSame( 'b\\c', $rows[0]['body'], 'a backslash is a character' );

        $this->assertTrue( $this->db->serialIDNeedsValue( $this->table, 'id' ), 'no sequences: the insert names the id' );
        $id = $this->db->nextSerialID( $this->table, 'id' );
        $this->assertSame( 3, $id, 'the maximum plus one' );
        $this->assertNotFalse( $this->db->query( "INSERT INTO {$this->table} ( id, name, flag ) VALUES ( $id, 'three', 3 )" ) );
        $this->assertSame( 3, $this->db->lastSerialID( $this->table, 'id' ) );
        $this->assertSame( 4, $this->db->nextSerialID( $this->table, 'id' ), 'never an id handed out before' );
        $this->settle();
        $row = $this->db->arrayQuery( "SELECT name FROM {$this->table} WHERE id = 3" );
        $this->assertSame( 'three', $row[0]['name'] );

        $this->assertNotFalse( $this->db->query( "UPDATE {$this->table} SET flag = 33 WHERE id = 3" ) );
        $this->settle();
        $row = $this->db->arrayQuery( "SELECT flag FROM {$this->table} WHERE id = 3" );
        $this->assertSame( '33', (string)$row[0]['flag'] );
        $this->assertContains( $this->table, array_map( 'strtolower', (array)$this->db->relationList() ), 'the table is listed' );
    }

    public function testHelpers()
    {
        $this->createTable();
        $t = $this->table;
        $this->db->query( "INSERT INTO $t ( id, name, flag ) VALUES ( 7, 'seven', 7 )" );
        $this->settle();
        $limited = $this->db->arrayQuery( $this->db->sqlLimit( "SELECT name FROM $t ORDER BY id", false, 1 ) );
        $this->assertSame( array( "it's", 'seven' ), array_column( $limited, 'name' ) );
        $limited = $this->db->arrayQuery( "SELECT name FROM $t ORDER BY id", array( 'limit' => 1, 'offset' => 2 ) );
        $this->assertSame( array( 2 => 'seven' ), array_map( function ( $row ) { return $row['name']; }, $limited ), 'the rows keep their offset' );
        $count = $this->db->arrayQuery( "SELECT count(*) AS n FROM $t WHERE flag > 0" );
        $this->assertSame( '2', (string)$count[0]['n'] );
    }

    public function testTransactions()
    {
        $this->createTable();
        $profile = $this->db->wireProfile();
        $this->db->begin();
        $this->db->query( "UPDATE {$this->table} SET flag = 42 WHERE id = 1" );
        $this->db->commit();
        $this->assertSame( 0, (int)$this->db->transactionCounter() );
        $this->settle();
        $rows = $this->db->arrayQuery( "SELECT flag FROM {$this->table} WHERE id = 1" );
        $this->assertSame( '42', (string)$rows[0]['flag'], $profile['transactions'] ? 'committed' : 'written at once, without a transaction' );
    }

    public function testLock()
    {
        $this->createTable();
        $this->assertSame( expPostgreSQLWireProfile::LOCK_NONE, expPostgreSQLWireProfile::lockMethod( $this->db->wireProfile() ) );
        $this->db->lock( $this->table );
        $this->db->unlock();
        $this->assertSame( 0, (int)$this->db->transactionCounter() );
    }

    public function testDataTableConnection()
    {
        $p = static::parameters();
        $profile = expPostgreSQLWireProfile::get( static::PROFILE );
        expDataConnections::setConnections( array( 'pgwiretest' => array( 'identifier' => 'pgwiretest', 'engine' => static::PROFILE, 'server' => $p['server'],
                                                                         'port' => $p['port'], 'database' => $p['database'], 'user' => $p['user'],
                                                                         // a server with a password: the secret is the variable of the test
                                                                         'secret' => $p['password'] !== '' ? 'env:EXP_TEST_PGWIRE_' . strtoupper( static::PROFILE ) . '_PASSWORD' : '' ) ) );
        $saved = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null;
        eZDB::setInstance( $this->db );
        try
        {
            $engines = expDataConnections::engines();
            $this->assertTrue( $engines[static::PROFILE]['available'], (string)$engines[static::PROFILE]['why'] );
            $this->assertSame( 'ez', $engines[static::PROFILE]['via'] );
            $db = expDataConnections::db( 'pgwiretest' );
            $this->assertInstanceOf( static::DRIVER, $db );

            expPostgreSQLWireLiveNote::$table = $this->table;
            $result = expDataTableSchema::apply( array( $this->table => $this->tableDefinition() ), $db );
            $this->assertTrue( $result['ok'], json_encode( $result['tables'] ) );
            $note = new expPostgreSQLWireLiveNote( array( 'name' => "it's one", 'flag' => 1, 'body' => 'a\\b' ) );
            $note->store();
            $this->assertSame( 1, (int)$note->attribute( 'id' ), 'store() gave the first row id 1' );
            $second = new expPostgreSQLWireLiveNote( array( 'name' => 'two', 'flag' => 2, 'body' => '' ) );
            $second->store();
            $this->assertSame( 2, (int)$second->attribute( 'id' ) );
            if ( static::PROFILE === 'cratedb' )
                $db->query( 'REFRESH TABLE ' . $this->table );
            $rows = eZPersistentObject::fetchObjectList( expPostgreSQLWireLiveNote::definition(), null, null, array( 'flag' => 'asc' ), null, false );
            $this->assertSame( array( "it's one", 'two' ), array_column( $rows, 'name' ) );
            $this->assertSame( 'a\\b', $rows[0]['body'] );
            $found = eZPersistentObject::fetchObject( expPostgreSQLWireLiveNote::definition(), null, array( 'id' => 2 ) );
            $this->assertSame( 'two', $found->attribute( 'name' ) );
            $found->setAttribute( 'flag', 7 );
            $found->store();
            if ( static::PROFILE === 'cratedb' )
                $db->query( 'REFRESH TABLE ' . $this->table );
            $this->assertSame( 7, (int)eZPersistentObject::fetchObject( expPostgreSQLWireLiveNote::definition(), null, array( 'id' => 2 ) )->attribute( 'flag' ) );
            $this->assertSame( 2, (int)eZPersistentObject::count( expPostgreSQLWireLiveNote::definition() ) );
            if ( $profile['delete'] )
            {
                eZPersistentObject::removeObject( expPostgreSQLWireLiveNote::definition(), array( 'id' => 1 ) );
                if ( static::PROFILE === 'cratedb' )
                    $db->query( 'REFRESH TABLE ' . $this->table );
                $this->assertSame( 1, (int)eZPersistentObject::count( expPostgreSQLWireLiveNote::definition() ) );
            }
        }
        finally
        {
            expDataConnections::closeAll();
            expDataConnections::setConnections( null );
            if ( $saved === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                $GLOBALS['eZDBGlobalInstance'] = $saved[0];
        }
    }
}
