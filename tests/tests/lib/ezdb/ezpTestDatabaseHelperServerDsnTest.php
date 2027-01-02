<?php
/**
 * ezpTestDatabaseHelper::serverDsn(): the server of a DSN without the database, which may not exist yet.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class ezpTestDatabaseHelperServerDsnTest extends PHPUnit\Framework\TestCase
{
    public function testTheServerIsNamedWithoutTheDatabase()
    {
        foreach ( array( 'mysql' => null, 'percona' => null, 'postgresql' => 'postgres' ) as $type => $database )
        {
            $dsn = new ezpDsn( "$type://someone@127.0.0.1:4000/testdb" );
            $server = ezpTestDatabaseHelper::serverDsn( $dsn );
            $this->assertSame( $database, $server->database, $type );
            $this->assertSame( array( '127.0.0.1', '4000', 'someone', $type ), array( $server->host, (string)$server->port, $server->user, $server->phptype ) );
            $this->assertSame( 'testdb', $dsn->database, 'the DSN of the run stays as it is' );
        }
    }
}
