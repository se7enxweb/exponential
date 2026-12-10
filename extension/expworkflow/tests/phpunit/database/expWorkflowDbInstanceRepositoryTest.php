<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowDbInstanceRepository against a throwaway database: same cases as the array repository, plus D13.
 * D:add-workflow-runtime/1, D:add-workflow-runtime/3, D:add-workflow-runtime/13
 *
 * @group database
 */
class expWorkflowDbInstanceRepositoryTest extends expWorkflowDatabaseTestCase
{
    /** @var expWorkflowDbInstanceRepository */
    private $repo;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZDB::instance()->query( 'DELETE FROM expwf_instance' );
        eZDB::instance()->query( 'DELETE FROM expwf_history' );
        eZDB::instance()->query( 'DELETE FROM expwf_mail_link' );
        eZDB::instance()->query( 'DELETE FROM expwf_callback' );
        $this->repo = new expWorkflowDbInstanceRepository( eZDB::instance() );
    }

    private function instance( $stage = 'draft' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->objectId = 7;
        $i->version = 2;
        $i->stage = $stage;
        $i->modified = 1000;
        $i->entered = 1000;
        $i->created = 1000;
        return $i;
    }

    /** D:add-workflow-translation-join/5 */
    public function testChildrenOfSelectsByParentAndEntry(): void
    {
        $parent = $this->repo->insert( $this->instance( 'translations' ) );
        $make = function ( $version, $language, $entered, $parentId ) {
            $i = $this->instance();
            $i->version = $version;
            $i->language = $language;
            $i->parentId = $parentId;
            $i->parentEntered = $entered;
            return $this->repo->insert( $i );
        };
        $a = $make( 3, 'eng-GB', 1000, $parent->id );
        $b = $make( 4, 'fre-FR', 1000, $parent->id );
        $make( 5, 'eng-GB', 500, $parent->id );
        $make( 6, 'eng-GB', 1000, $parent->id + 100 );
        $ids = array_map( static function ( $c ) { return $c->id; }, $this->repo->childrenOf( $parent->id, 1000 ) );
        self::assertSame( array( $a->id, $b->id ), $ids );
        self::assertSame( array(), $this->repo->childrenOf( $parent->id, 42 ) );
    }

    public function testInsertLoadAndLookups(): void
    {
        $stored = $this->repo->insert( $this->instance() );
        self::assertGreaterThan( 0, $stored->id );
        self::assertSame( 'draft', $this->repo->load( $stored->id )->stage );
        self::assertSame( $stored->id, $this->repo->loadByUuid( $stored->uuid )->id );
        self::assertSame( $stored->id, $this->repo->runningForVersion( 7, 2 )->id );
        self::assertNull( $this->repo->runningForVersion( 7, 3 ) );
        self::assertNull( $this->repo->newestFinishedForVersion( 7, 2 ) );
        self::assertNull( $this->repo->load( 999999 ) );
    }

    /** D:add-workflow-translation-join/3 */
    public function testInsertCarriesTheParentLink(): void
    {
        $i = $this->instance();
        $i->parentId = 7;
        $i->parentEntered = 1000;
        $stored = $this->repo->insert( $i );
        $loaded = $this->repo->load( $stored->id );
        self::assertSame( array( 7, 1000 ), array( $loaded->parentId, $loaded->parentEntered ) );
    }

    public function testOperationColumnsAndLookups(): void
    {
        $i = $this->instance();
        $i->operation = 'move';
        $i->operationArgs = array( 'node_id' => 55, 'new_parent_node_id' => 61 );
        $stored = $this->repo->insert( $i );
        $loaded = $this->repo->load( $stored->id );
        self::assertSame( 'move', $loaded->operation );
        self::assertSame( array( 'node_id' => 55, 'new_parent_node_id' => 61 ), $loaded->operationArgs );
        self::assertNull( $this->repo->runningForVersion( 7, 2 ) );
        self::assertSame( $stored->id, $this->repo->runningForOperation( 7, 'move' )->id );
        self::assertNull( $this->repo->runningForOperation( 7, 'delete' ) );
        $publish = $this->repo->insert( $this->instance() );
        self::assertSame( 'running', $this->repo->load( $stored->id )->status );
        self::assertSame( $publish->id, $this->repo->runningForVersion( 7, 2 )->id );
        self::assertSame( 'publish', $this->repo->load( $publish->id )->operation );
    }

    public function testNewestFinishedIgnoresRunningAndCancelled(): void
    {
        $a = $this->repo->insert( $this->instance() );
        self::assertTrue( $this->repo->setStatus( $a, 'finished' ) );
        $b = $this->repo->insert( $this->instance() );
        self::assertTrue( $this->repo->setStatus( $b, 'finished' ) );
        $c = $this->repo->insert( $this->instance() );
        self::assertTrue( $this->repo->setStatus( $c, 'cancelled' ) );
        $d = $this->repo->insert( $this->instance() );
        self::assertSame( $b->id, $this->repo->newestFinishedForVersion( 7, 2 )->id );
        self::assertSame( $d->id, $this->repo->runningForVersion( 7, 2 )->id );
    }

    public function testCompareAndSetWinsOnceByToken(): void
    {
        $seenA = $this->repo->insert( $this->instance() );
        $seenB = $this->repo->load( $seenA->id );
        self::assertTrue( $this->repo->compareAndSet( $seenA, 'review', str_repeat( 'a', 32 ), 5000 ) );
        self::assertSame( 'review', $seenA->stage );
        self::assertSame( 5000, $seenA->modified );
        self::assertSame( str_repeat( 'a', 32 ), $this->repo->load( $seenA->id )->fireToken );
        self::assertFalse( $this->repo->compareAndSet( $seenB, 'review', str_repeat( 'b', 32 ), 5000 ) );
        self::assertSame( 'draft', $seenB->stage );
        self::assertSame( 1000, $seenB->modified );
        self::assertSame( str_repeat( 'a', 32 ), $this->repo->load( $seenA->id )->fireToken );
    }

    public function testCompareAndSetClearsDriftAndRunningForObjectFindsNewest(): void
    {
        $a = $this->repo->insert( $this->instance() );
        $a->driftState = 'review';
        $this->repo->save( $a );
        $seen = $this->repo->runningForObject( 7 );
        self::assertSame( 'review', $seen->driftState );
        self::assertTrue( $this->repo->compareAndSet( $seen, 'review', str_repeat( 'c', 32 ), 2000 ) );
        self::assertSame( '', $seen->driftState );
        self::assertSame( '', $this->repo->load( $a->id )->driftState );
        self::assertNull( $this->repo->runningForObject( 99 ) );
    }

    public function testCompareAndSetLosesOnChangedStage(): void
    {
        $seen = $this->repo->insert( $this->instance() );
        $other = $this->repo->load( $seen->id );
        self::assertTrue( $this->repo->compareAndSet( $other, 'review', str_repeat( 'a', 32 ), 5000 ) );
        self::assertFalse( $this->repo->compareAndSet( $seen, 'published', str_repeat( 'b', 32 ), 6000 ) );
        self::assertSame( 'review', $this->repo->load( $seen->id )->stage );
    }

    public function testCompareAndSetLosesOnChangedModified(): void
    {
        $seen = $this->repo->insert( $this->instance() );
        eZDB::instance()->query( 'UPDATE expwf_instance SET modified = 2000 WHERE id = ' . $seen->id );
        self::assertFalse( $this->repo->compareAndSet( $seen, 'review', str_repeat( 'a', 32 ), 5000 ) );
        self::assertSame( 'draft', $this->repo->load( $seen->id )->stage );
    }

    public function testModifiedStrictlyGrowsWithinOneSecond(): void
    {
        $i = $this->repo->insert( $this->instance() );
        self::assertTrue( $this->repo->compareAndSet( $i, 'review', str_repeat( 'a', 32 ), 500 ) );
        self::assertSame( 1001, $i->modified );
        self::assertSame( 1001, $this->repo->load( $i->id )->modified );
    }

    public function testFinalMoveIsAtomicAndStatusNeverResurrects(): void
    {
        $i = $this->repo->insert( $this->instance() );
        self::assertTrue( $this->repo->compareAndSet( $i, 'published', str_repeat( 'a', 32 ), 5000, 'finished' ) );
        self::assertSame( 'finished', $this->repo->load( $i->id )->status );
        $stale = $this->repo->load( $i->id );
        self::assertFalse( $this->repo->compareAndSet( $stale, 'draft', str_repeat( 'b', 32 ), 6000 ) );
        self::assertFalse( $this->repo->setStatus( $stale, 'cancelled' ) );
        self::assertSame( 'finished', $this->repo->load( $i->id )->status );
    }

    public function testSetStatusBumpsModifiedAndSaveKeepsStageColumns(): void
    {
        $i = $this->repo->insert( $this->instance() );
        $i->processId = 11;
        $i->waitJob = 'job-1';
        $i->driftState = 'drift';
        $i->stage = 'ignored';
        $i->status = 'finished';
        $this->repo->save( $i );
        $row = $this->repo->load( $i->id );
        self::assertSame( 11, $row->processId );
        self::assertSame( 'job-1', $row->waitJob );
        self::assertSame( 'drift', $row->driftState );
        self::assertSame( 'draft', $row->stage );
        self::assertSame( 'running', $row->status );
        self::assertFalse( $this->repo->setStatus( $row, 'running' ) );
        self::assertTrue( $this->repo->setStatus( $row, 'cancelled' ) );
        self::assertGreaterThan( 1000, $this->repo->load( $i->id )->modified );
        self::assertSame( 'cancelled', $this->repo->load( $i->id )->status );
    }

    public function testHistoryKeepsOrderPerInstance(): void
    {
        $a = $this->repo->insert( $this->instance() );
        $b = $this->repo->insert( $this->instance() );
        foreach ( array( array( $a, 'one' ), array( $b, 'x' ), array( $a, 'two' ), array( $a, 'three' ) ) as $pair )
        {
            $e = new expWorkflowHistoryEntry();
            $e->instanceId = $pair[0]->id;
            $e->transition = $pair[1];
            $e->note = "it's";
            $e->created = 1;
            self::assertGreaterThan( 0, $this->repo->appendHistory( $e )->id );
        }
        $names = array();
        foreach ( $this->repo->history( $a->id ) as $e )
            $names[] = $e->transition;
        self::assertSame( array( 'one', 'two', 'three' ), $names );
    }

    public function testInsertCancelsSecondRunningInstanceOfAVersion(): void
    {
        $a = $this->repo->insert( $this->instance() );
        $b = $this->repo->insert( $this->instance() );
        self::assertSame( 'running', $a->status );
        self::assertSame( 'cancelled', $b->status );
        self::assertSame( 'cancelled', $this->repo->load( $b->id )->status );
        self::assertSame( $a->id, $this->repo->runningForVersion( 7, 2 )->id );
    }

    public function testTwoConnectionsInsertingRunningInstancesLeaveOneRunning(): void
    {
        $first = eZDB::instance();
        $second = eZDB::instance( false, array(
            'database' => $first->DB, 'server' => $first->Server, 'port' => $first->Port, 'user' => $first->User,
            'password' => $first->Password, 'socket' => $first->SocketPath, 'charset' => $first->Charset,
        ), true );
        if ( !$second || !$second->isConnected() || $second === $first )
            self::markTestSkipped( 'No second connection possible on this harness' );
        $repoB = new expWorkflowDbInstanceRepository( $second );
        $a = $this->repo->insert( $this->instance() );
        $b = $repoB->insert( $this->instance() );
        $statuses = array( $this->repo->load( $a->id )->status, $this->repo->load( $b->id )->status );
        sort( $statuses );
        self::assertSame( array( 'cancelled', 'running' ), $statuses );
        self::assertSame( $a->id, $this->repo->runningForVersion( 7, 2 )->id );
    }

    public function testEndedForObjectListsBothOutcomesNewestFirstWithinTheLimit(): void
    {
        $db = eZDB::instance();
        $ids = array();
        foreach ( array( 'finished' => 2000, 'cancelled' => 3000, 'running' => 4000 ) as $status => $modified )
        {
            $i = $this->instance();
            $i->version = count( $ids ) + 1;
            $ids[$status] = $this->repo->insert( $i )->id;
            $db->query( "UPDATE expwf_instance SET status = '" . $status . "', modified = " . $modified . ' WHERE id = ' . (int) $ids[$status] );
        }
        $other = $this->instance();
        $other->objectId = 8;
        $otherId = $this->repo->insert( $other )->id;
        $db->query( "UPDATE expwf_instance SET status = 'finished' WHERE id = " . (int) $otherId );
        $ended = $this->repo->endedForObject( 7, 10 );
        self::assertSame( array( $ids['cancelled'], $ids['finished'] ), array_map( static function ( $i ) { return $i->id; }, $ended ) );
        self::assertCount( 1, $this->repo->endedForObject( 7, 1 ) );
        self::assertSame( array(), $this->repo->endedForObject( 7, 0 ) );
    }

    /** D:fix-workflow-runtime-robustness/7 */
    public function testSaveFieldsWritesOnlyTheNamedColumns(): void
    {
        $i = $this->repo->insert( $this->instance() );
        $stale = $this->repo->load( $i->id );
        $other = $this->repo->load( $i->id );
        $other->processId = 77;
        $this->repo->saveFields( $other, array( 'processId' ) );
        $stale->votesReset = 1234;
        $this->repo->saveFields( $stale, array( 'votesReset' ) );
        $stored = $this->repo->load( $i->id );
        self::assertSame( 77, $stored->processId );
        self::assertSame( 1234, $stored->votesReset );
    }

    /** D:fix-workflow-runtime-robustness/8, /10 */
    public function testClearWaitJobAndEditVersionAreCompareAndSet(): void
    {
        $i = $this->repo->insert( $this->instance() );
        $i->waitJob = 'job-a';
        $i->editVersion = 4;
        $this->repo->saveFields( $i, array( 'waitJob', 'editVersion' ) );
        self::assertFalse( $this->repo->clearWaitJob( $i->id, 'job-b' ) );
        self::assertFalse( $this->repo->clearEditVersion( $i->id, 5 ) );
        self::assertSame( 'job-a', $this->repo->load( $i->id )->waitJob );
        self::assertTrue( $this->repo->clearWaitJob( $i->id, 'job-a' ) );
        self::assertTrue( $this->repo->clearEditVersion( $i->id, 4 ) );
        $stored = $this->repo->load( $i->id );
        self::assertSame( array( '', 0 ), array( $stored->waitJob, $stored->editVersion ) );
    }

    /** D:fix-workflow-runtime-robustness/12: the lock statement runs inside a transaction. */
    public function testLockInstanceRunsInATransaction(): void
    {
        $i = $this->repo->insert( $this->instance() );
        $this->repo->transaction( function () use ( $i ) {
            $this->repo->lockInstance( $i->id );
        } );
        self::assertSame( 'running', $this->repo->load( $i->id )->status );
    }

    /** Scenario: Two publishes of one version. A start waits for the named lock of its version. D:fix-workflow-runtime-robustness/11 */
    public function testInsertWaitsForTheStartLockOfItsVersion(): void
    {
        $first = eZDB::instance();
        if ( expWorkflowSchema::engineOf( $first ) !== 'mysql' )
            self::markTestSkipped( 'The named start lock exists on MySQL only' );
        $second = eZDB::instance( false, array(
            'database' => $first->DB, 'server' => $first->Server, 'port' => $first->Port, 'user' => $first->User,
            'password' => $first->Password, 'socket' => $first->SocketPath, 'charset' => $first->Charset,
        ), true );
        if ( !$second || !$second->isConnected() || $second === $first )
            self::markTestSkipped( 'No second connection possible on this harness' );
        $name = expWorkflowDbInstanceRepository::startLockName( 7, 2 );
        $held = $second->arrayQuery( "SELECT GET_LOCK( '" . $name . "', 0 ) AS l" );
        self::assertSame( 1, (int) $held[0]['l'] );
        try
        {
            $this->repo->startLockTimeout = 1;
            try
            {
                $this->repo->insert( $this->instance() );
                self::fail( 'the insert waits for the lock and gives up' );
            }
            catch ( RuntimeException $e )
            {
                self::assertStringContainsString( 'start lock', $e->getMessage() );
            }
            self::assertNull( $this->repo->runningForVersion( 7, 2 ) );
        }
        finally
        {
            $second->arrayQuery( "SELECT RELEASE_LOCK( '" . $name . "' )" );
        }
        self::assertSame( 'running', $this->repo->insert( $this->instance() )->status );
    }

    /** Scenario: Second link of the same mail. One claim per (instance, entered, user). D:add-workflow-mail-approval-links/9 */
    public function testMailLinkIsClaimedOnce(): void
    {
        self::assertTrue( $this->repo->claimMailLink( 11, 1000, 9, 'approve', 2000, 55 ) );
        self::assertFalse( $this->repo->claimMailLink( 11, 1000, 9, 'send_back', 2001 ) );
        self::assertTrue( $this->repo->claimMailLink( 11, 1000, 10, 'approve', 2000 ) );
        self::assertTrue( $this->repo->claimMailLink( 11, 1001, 9, 'approve', 2000 ) );
        self::assertTrue( $this->repo->claimMailLink( 12, 1000, 9, 'approve', 2000 ) );
        $rows = eZDB::instance()->arrayQuery( 'SELECT transition, history_id, created FROM expwf_mail_link WHERE instance_id = 11 AND entered = 1000 AND user_id = 9' );
        self::assertSame( array( 'approve', 55, 2000 ), array( $rows[0]['transition'], (int) $rows[0]['history_id'], (int) $rows[0]['created'] ) );
    }

    /** A refused claim inside the engine's transaction leaves that transaction usable; a rollback frees the claim. */
    public function testMailLinkClaimInsideATransaction(): void
    {
        $i = $this->repo->insert( $this->instance() );
        $this->repo->claimMailLink( $i->id, 1000, 9, 'approve', 2000 );
        $refused = $this->repo->transaction( function () use ( $i ) {
            $claimed = $this->repo->claimMailLink( $i->id, 1000, 9, 'approve', 2001 );
            $current = $this->repo->load( $i->id );
            $current->driftState = 'x';
            $this->repo->saveFields( $current, array( 'driftState' ) );
            return !$claimed;
        } );
        self::assertTrue( $refused );
        self::assertSame( 'x', $this->repo->load( $i->id )->driftState, 'the transaction committed' );
        try
        {
            $this->repo->transaction( function () use ( $i ) {
                self::assertTrue( $this->repo->claimMailLink( $i->id, 1000, 10, 'approve', 2002 ) );
                throw new RuntimeException( 'move failed' );
            } );
            self::fail( 'expected the exception' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'move failed', $e->getMessage() );
        }
        self::assertTrue( $this->repo->claimMailLink( $i->id, 1000, 10, 'approve', 2003 ), 'the rollback freed the claim' );
    }

    /** Scenario: Same request again. One claim per (instance, transition, entered). D:add-workflow-inbound-callbacks/7 */
    public function testCallbackIsClaimedOnce(): void
    {
        self::assertTrue( $this->repo->claimCallback( 11, 'delivered', 1000, 'req-0001', 2000 ) );
        self::assertFalse( $this->repo->claimCallback( 11, 'delivered', 1000, 'req-0002', 2001 ) );
        self::assertTrue( $this->repo->claimCallback( 11, 'progress', 1000, 'req-0001', 2000 ) );
        self::assertTrue( $this->repo->claimCallback( 11, 'delivered', 1001, 'req-0001', 2000 ) );
        self::assertTrue( $this->repo->claimCallback( 12, 'delivered', 1000, 'req-0001', 2000 ) );
        $rows = eZDB::instance()->arrayQuery( "SELECT request_id, created FROM expwf_callback WHERE instance_id = 11 AND transition = 'delivered' AND entered = 1000" );
        self::assertCount( 1, $rows );
        self::assertSame( array( 'req-0001', 2000 ), array( $rows[0]['request_id'], (int) $rows[0]['created'] ) );
    }

    /** A refused claim inside a transaction leaves it usable; a rollback leaves no row. D:add-workflow-inbound-callbacks/7 */
    public function testCallbackClaimInsideATransaction(): void
    {
        $i = $this->repo->insert( $this->instance() );
        $this->repo->claimCallback( $i->id, 'delivered', 1000, 'req-0001', 2000 );
        $refused = $this->repo->transaction( function () use ( $i ) {
            $claimed = $this->repo->claimCallback( $i->id, 'delivered', 1000, 'req-0002', 2001 );
            $current = $this->repo->load( $i->id );
            $current->driftState = 'x';
            $this->repo->saveFields( $current, array( 'driftState' ) );
            return !$claimed;
        } );
        self::assertTrue( $refused );
        self::assertSame( 'x', $this->repo->load( $i->id )->driftState, 'the transaction committed' );
        try
        {
            $this->repo->transaction( function () use ( $i ) {
                self::assertTrue( $this->repo->claimCallback( $i->id, 'progress', 1000, 'req-0003', 2002 ) );
                throw new RuntimeException( 'move failed' );
            } );
            self::fail( 'expected the exception' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'move failed', $e->getMessage() );
        }
        $rows = eZDB::instance()->arrayQuery( 'SELECT id FROM expwf_callback WHERE instance_id = ' . (int) $i->id . " AND transition = 'progress'" );
        self::assertSame( array(), (array) $rows, 'the rollback left no row' );
        self::assertTrue( $this->repo->claimCallback( $i->id, 'progress', 1000, 'req-0004', 2003 ) );
    }
}
