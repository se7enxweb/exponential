<?php
/**
 * The checks of the relation list on the database that RELATION_LIST_DB names: sqlite (default), mysql or postgresql.
 * Every test gets the schema and the data of a new installation, written the way the setup wizard writes them.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expRelationListRemovalChecks.php';

class expRelationListServersTest extends PHPUnit\Framework\TestCase
{
    use expRelationListRemovalChecks;

    /** @var eZDBInterface|null */
    private $db;

    protected function setUp(): void
    {
        $engine = getenv( 'RELATION_LIST_DB' ) ?: 'sqlite';
        $servers = array( 'sqlite' => array( 'eZSQLite3DB', '', '', $this->runnerDir() . '/kernel.sqlite' ),
                          'mysql' => array( 'eZMySQLiDB', '127.0.0.1', 'root', 'testdb' ),
                          'postgresql' => array( 'eZPostgreSQLDB', '127.0.0.1', 'postgres', 'testdb' ) );
        $this->assertArrayHasKey( $engine, $servers );
        list( $class, $server, $user, $database ) = $servers[$engine];
        $this->db = new $class( array( 'server' => $server, 'port' => false, 'user' => $user, 'password' => '', 'database' => $database,
                                       'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                       'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                       'is_internal_charset' => false, 'builtin_encoding' => true, 'connect_retries' => 1,
                                       'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->assertTrue( (bool)$this->db->isConnected(), "connected to $engine" );
        $this->assertSame( $engine, $this->db->databaseName() );
        $this->runnerBegin( $this->db );
        if ( $engine !== 'sqlite' )
            eZDBTool::cleanup( $this->db );

        $schema = array_merge( eZDbSchema::read( self::runnerRoot() . '/share/db_schema.dba', true ),
                               eZDbSchema::read( self::runnerRoot() . '/share/db_data.dba', true ) );
        $schema['type'] = $engine;
        $schema['instance'] = $this->db;
        $params = array( 'schema' => true, 'data' => true );
        if ( $engine === 'mysql' )
            $params['table_type'] = 'innodb';
        $this->assertTrue( (bool)eZDbSchema::instance( $schema )->insertSchema( $params ), 'schema and data: ' . $this->db->errorMessage() );
        $this->relationBegin();
    }

    protected function tearDown(): void
    {
        $this->relationEnd();
        if ( $this->db )
            $this->db->close();
        $this->db = null;
    }

    /** RL-1 */
    public function testPublishedContentStays()
    {
        $this->checkPublishedContentStays();
    }

    /** RL-2 */
    public function testTrashedContentIsRestored()
    {
        $this->checkTrashedContentIsRestored();
    }

    /** RL-3 */
    public function testUnfinishedDraftGoes()
    {
        $this->checkUnfinishedDraftGoes();
    }

    /** RL-4 */
    public function testSharedDraftStays()
    {
        $this->checkSharedDraftStays();
    }

    /** RL-5 */
    public function testModifiedItemWithoutVersion()
    {
        $this->checkModifiedItemWithoutVersion();
    }
}
