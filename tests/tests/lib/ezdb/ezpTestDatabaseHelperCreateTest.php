<?php
/**
 * ezpTestDatabaseHelper::create() on the server of --dsn: a database that is not there is made, one that is there is
 * emptied.
 *
 * Run: php tests/runtests.php --dsn mysql://root@127.0.0.1/testdb --db-per-test --group database <this file>
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class ezpTestDatabaseHelperCreateTest extends PHPUnit\Framework\TestCase
{
    public function testAMissingDatabaseIsMadeAndAnExistingOneIsEmptied()
    {
        if ( !ezpTestRunner::dbPerTest() )
            self::markTestSkipped( 'No database server: start tests/runtests.php with --dsn and --db-per-test' );

        $dsn = ezpTestRunner::dsn();
        $parts = $dsn->parts;
        $parts['database'] = 'exp_test_create_' . getmypid();
        $dsn->parts = $parts;
        $server = ezpDatabaseHelper::dbAsRootInstance( ezpTestDatabaseHelper::serverDsn( $dsn ) );
        $this->assertTrue( $server->isConnected(), 'connected to the server without the database' );
        $this->assertFalse( ezpTestDatabaseHelper::exists( $server, $dsn->database ), 'the database is not there yet' );
        try
        {
            $db = ezpTestDatabaseHelper::create( $dsn );
            $this->assertSame( $dsn->database, $db->DB );
            $this->assertSame( $db, eZDB::instance(), 'the kernel works with it' );
            $this->assertTrue( ezpTestDatabaseHelper::exists( $server, $dsn->database ), 'the database is made' );
            $db->query( 'CREATE TABLE ezsite_data ( name varchar(60) )' );
            $this->assertContains( 'ezsite_data', $db->relationList( eZDBInterface::RELATION_TABLE ) );
            $db->close();

            $db = ezpTestDatabaseHelper::create( $dsn );
            $this->assertSame( $dsn->database, $db->DB );
            $this->assertSame( array(), $db->relationList( eZDBInterface::RELATION_TABLE ), 'the existing database is emptied' );
            $db->close();
        }
        finally
        {
            $server->removeDatabase( $dsn->database );
            $left = ezpTestDatabaseHelper::exists( $server, $dsn->database );
            $server->close();
        }
        $this->assertFalse( $left, 'the database is removed' );
    }
}
