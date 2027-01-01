<?php
/**
 * The state groups of the system on SQLite in process: a SQLite file under var/tmp with the kernel schema of
 * kernel/sql/sqlite/schema.sql and the clean data, removed afterwards. No server and no installation's database.
 * The checks SG-1 to SG-10 of eZSystemStateGroupEngineChecks.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/eZSystemStateGroupEngineChecks.php';

class eZSystemStateGroupSqliteTest extends PHPUnit\Framework\TestCase
{
    use eZSystemStateGroupEngineChecks;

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
        // the shipped SQLite schema: it keys classes and object attributes on (id, version) as the .dba does
        foreach ( array( 'schema.sql', 'cleandata.sql' ) as $sql )
            $this->assertNotFalse( $this->db->insertFile( self::runnerRoot() . '/kernel/sql/sqlite', $sql, false ), "kernel/sql/sqlite/$sql loads" );
        $this->fillGroups();
    }

    protected function tearDown(): void
    {
        $this->forget();
        if ( $this->db )
            $this->db->close();
        $this->runnerEnd();
    }
}
