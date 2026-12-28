<?php
/**
 * What a relation list removes together with its items (RL-1 to RL-5 of expRelationListRemovalChecks), on SQLite in
 * process: a SQLite file under var/tmp with the kernel schema and the clean data, removed afterwards.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expRelationListRemovalChecks.php';

class expRelationListRemovalSqliteTest extends PHPUnit\Framework\TestCase
{
    use expRelationListRemovalChecks;

    /** @var eZSQLite3DB|null */
    private $db;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->runnerDir() . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->runnerBegin( $this->db );
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, self::runnerRoot() . '/share/db_schema.dba', $messages ),
                           'the kernel schema: ' . implode( '; ', $messages ) );
        $this->assertNotFalse( $this->db->insertFile( self::runnerRoot() . '/kernel/sql/sqlite', 'cleandata.sql', false ), 'kernel/sql/sqlite/cleandata.sql loads' );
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
