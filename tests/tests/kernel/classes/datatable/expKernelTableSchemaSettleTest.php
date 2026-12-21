<?php
/**
 * A check after a schema change waits for the change to show: behind a read/write split (ProxySQL sending SELECTs to
 * a replica, pro.kracker.org on its second serving node, 2026-12-20) the catalogue is read from a replica that applies
 * the CREATE TABLE a moment later, and the upgrade step failed with "could not create" for a table the writer had
 * created. expKernelTableSchema::settle() reads again with a growing pause until the check passes or the time is
 * up; existsSettled() does it for a table. No database: a connection stand-in answers the catalogue query.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expKernelTableSchemaSettleTestReplica
{
    /** @var int the catalogue answers without the table this many times, then with it */
    public $staleReads;
    public $reads = 0;
    public $errorHandling = 1;

    public function __construct( $staleReads )
    {
        $this->staleReads = $staleReads;
    }

    public function databaseName()
    {
        return 'mysqli';
    }

    public function setErrorHandling( $mode )
    {
        $this->errorHandling = $mode;
    }

    public function arrayQuery( $sql, $params = array() )
    {
        $this->reads++;
        $rows = array( array( 'name' => 'ezcontentobject' ) );
        if ( $this->reads > $this->staleReads )
            $rows[] = array( 'name' => 'ezprest_token_rotated' );
        return $rows;
    }
}

class expKernelTableSchemaSettleTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expKernelTableSchema::reset();
    }

    public function testATableTheReplicaShowsAMomentLaterCounts()
    {
        $db = new expKernelTableSchemaSettleTestReplica( 2 );
        $this->assertFalse( expKernelTableSchema::exists( 'ezprest_token_rotated', $db, true ), 'the first read is stale' );
        $db->reads = 0;
        $this->assertTrue( expKernelTableSchema::existsSettled( 'ezprest_token_rotated', $db, 5 ) );
        $this->assertSame( 3, $db->reads, 'read again until it showed' );
    }

    public function testATableThatNeverShowsFailsWhenTheTimeIsUp()
    {
        $db = new expKernelTableSchemaSettleTestReplica( PHP_INT_MAX );
        $start = microtime( true );
        $this->assertFalse( expKernelTableSchema::existsSettled( 'ezprest_token_rotated', $db, 0.4 ) );
        $took = microtime( true ) - $start;
        $this->assertGreaterThanOrEqual( 0.35, $took );
        $this->assertLessThan( 2.0, $took );
        $this->assertGreaterThan( 1, $db->reads );
    }

    public function testNoTimeChecksOnce()
    {
        $calls = 0;
        $this->assertFalse( expKernelTableSchema::settle( function () use ( &$calls ) {
            $calls++;
            return false;
        }, 0 ) );
        $this->assertSame( 1, $calls );
    }

    public function testACheckThatPassesAtOnceDoesNotWait()
    {
        $start = microtime( true );
        $this->assertTrue( expKernelTableSchema::settle( function () {
            return true;
        }, 10 ) );
        $this->assertLessThan( 0.05, microtime( true ) - $start );
    }
}
