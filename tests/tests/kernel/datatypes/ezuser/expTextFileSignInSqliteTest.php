<?php
/**
 * Signing in through a text file on SQLite in process: a SQLite file under var/tmp with the kernel schema of
 * kernel/sql/sqlite/schema.sql and the clean data, removed afterwards. No server and no installation's database.
 *
 *  TS-1, TS-2 as in expTextFileSignInEngineChecks
 *  TS-3 when the accounts cannot be read, neither handler signs anybody in or makes an account
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expTextFileSignInEngineChecks.php';

/** SQLite that does not answer the question for the stored accounts when told so */
class expTextFileSignInSqliteDB extends eZSQLite3DB
{
    /** @var bool */
    public $unread = false;

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        if ( $this->unread && strpos( $sql, 'password_hash' ) !== false )
            return false;
        return parent::arrayQuery( $sql, $params, $server );
    }
}

class expTextFileSignInSqliteTest extends PHPUnit\Framework\TestCase
{
    use expTextFileSignInEngineChecks;

    /** @var expTextFileSignInSqliteDB|null */
    private $db;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->db = new expTextFileSignInSqliteDB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->runnerDir() . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->runnerBegin( $this->db );
        // the shipped SQLite schema: it keys classes and object attributes on (id, version) as the .dba does
        foreach ( array( 'schema.sql', 'cleandata.sql' ) as $sql )
            $this->assertNotFalse( $this->db->insertFile( self::runnerRoot() . '/kernel/sql/sqlite', $sql, false ), "kernel/sql/sqlite/$sql loads" );
        $this->signInBegin();
    }

    protected function tearDown(): void
    {
        if ( $this->db )
        {
            $this->db->unread = false;
            $this->signInEnd();
            $this->db->close();
        }
        $this->runnerEnd();
    }

    /** TS-3 */
    public function testNobodySignsInWhenTheAccountsCannotBeRead()
    {
        $accounts = (int)eZPersistentObject::count( eZUser::definition() );
        foreach ( array( 'textfile', 'LDAP' ) as $handler )
        {
            $class = eZUserLoginHandler::instance( $handler );
            foreach ( array( array( 'admin', 'ts-local' ), array( 'ts-file', 'ts-pass' ) ) as $typed )
            {
                $this->db->unread = true;
                $this->assertFalse( $class->loginUser( $typed[0], $typed[1], eZUser::AUTHENTICATE_LOGIN ), "$handler $typed[0]" );
                $this->db->unread = false;
            }
        }
        $this->assertSame( $accounts, (int)eZPersistentObject::count( eZUser::definition() ) );
    }
}
