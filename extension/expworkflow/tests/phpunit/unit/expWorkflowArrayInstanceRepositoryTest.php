<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowArrayInstanceRepositoryTest extends TestCase
{
    private function instance( $stage = 'draft' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->objectId = 7;
        $i->version = 2;
        $i->stage = $stage;
        $i->modified = 1000;
        $i->entered = 1000;
        return $i;
    }

    public function testInsertLoadAndLookups(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $stored = $repo->insert( $this->instance() );
        self::assertGreaterThan( 0, $stored->id );
        self::assertSame( 'draft', $repo->load( $stored->id )->stage );
        self::assertSame( $stored->id, $repo->loadByUuid( $stored->uuid )->id );
        self::assertSame( $stored->id, $repo->runningForVersion( 7, 2 )->id );
        self::assertNull( $repo->runningForVersion( 7, 3 ) );
        self::assertNull( $repo->newestFinishedForVersion( 7, 2 ) );
    }

    /** D:add-workflow-translation-join/3 */
    public function testParentLinkRoundTrip(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $i = $this->instance();
        $i->parentId = 7;
        $i->parentEntered = 1000;
        $stored = $repo->insert( $i );
        $loaded = $repo->load( $stored->id );
        self::assertSame( array( 7, 1000 ), array( $loaded->parentId, $loaded->parentEntered ) );
        $loaded->parentId = 9;
        $loaded->parentEntered = 2000;
        $repo->saveFields( $loaded, array( 'parentId' ) );
        $again = $repo->load( $stored->id );
        self::assertSame( array( 9, 1000 ), array( $again->parentId, $again->parentEntered ) );
    }

    /** D:add-workflow-translation-join/3 */
    public function testFromRowWithoutParentColumns(): void
    {
        $row = $this->instance()->toRow();
        unset( $row['parent_id'], $row['parent_entered'] );
        $row['id'] = 1;
        $i = expWorkflowInstance::fromRow( $row );
        self::assertSame( array( 0, 0 ), array( $i->parentId, $i->parentEntered ) );
    }

    public function testRunningForVersionIgnoresOtherOperations(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $i = $this->instance();
        $i->operation = 'delete';
        $stored = $repo->insert( $i );
        self::assertNull( $repo->runningForVersion( 7, 2 ) );
        self::assertSame( $stored->id, $repo->runningForOperation( 7, 'delete' )->id );
        self::assertNull( $repo->runningForOperation( 7, 'move' ) );
        $publish = $repo->insert( $this->instance() );
        self::assertSame( $publish->id, $repo->runningForVersion( 7, 2 )->id );
        self::assertSame( 'running', $repo->load( $stored->id )->status );
    }

    public function testOperationArgsRoundTrip(): void
    {
        $i = $this->instance();
        $i->id = 3;
        $i->operation = 'move';
        $i->operationArgs = array( 'node_id' => 55 );
        $row = $i->toRow();
        self::assertSame( 'move', $row['operation'] );
        self::assertSame( '{"node_id":55}', $row['operation_args'] );
        $base = array( 'id' => 3, 'uuid' => 'u', 'definition_id' => 1, 'object_id' => 7, 'obj_version' => 2, 'language_code' => '',
            'stage' => 'draft', 'status' => 'running', 'process_id' => 0, 'collab_id' => 0, 'wait_job' => '', 'fire_token' => '',
            'drift_state' => '', 'entered' => 0, 'created' => 0, 'modified' => 0 );
        $read = expWorkflowInstance::fromRow( $base + array( 'operation' => 'move', 'operation_args' => '{"node_id":55}' ) );
        self::assertSame( array( 'node_id' => 55 ), $read->operationArgs );
        self::assertSame( 'move', $read->operation );
        foreach ( array( 'not json', '', null, '"text"', '5' ) as $bad )
            self::assertSame( array(), expWorkflowInstance::fromRow( $base + array( 'operation_args' => $bad ) )->operationArgs );
        foreach ( array( null, '' ) as $none )
            self::assertSame( 'publish', expWorkflowInstance::fromRow( $base + array( 'operation' => $none ) )->operation );
        self::assertSame( 'publish', expWorkflowInstance::fromRow( $base )->operation );
        self::assertSame( '', $this->instance()->toRow()['operation_args'] );
    }

    public function testNewestFinishedIgnoresRunningAndCancelled(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $a = $repo->insert( $this->instance() );
        self::assertTrue( $repo->setStatus( $a, 'finished' ) );
        $b = $repo->insert( $this->instance() );
        self::assertTrue( $repo->setStatus( $b, 'finished' ) );
        $c = $repo->insert( $this->instance() );
        self::assertTrue( $repo->setStatus( $c, 'cancelled' ) );
        $d = $repo->insert( $this->instance() );
        self::assertSame( $b->id, $repo->newestFinishedForVersion( 7, 2 )->id );
        self::assertSame( $d->id, $repo->runningForVersion( 7, 2 )->id );
    }

    public function testCompareAndSetWinsOnce(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $seenA = $repo->insert( $this->instance() );
        $seenB = $repo->load( $seenA->id );
        self::assertTrue( $repo->compareAndSet( $seenA, 'review', str_repeat( 'a', 32 ), 5000 ) );
        self::assertSame( 'review', $seenA->stage );
        self::assertSame( 5000, $seenA->modified );
        self::assertSame( str_repeat( 'a', 32 ), $repo->load( $seenA->id )->fireToken );
        // the second writer saw the old row and goes to the same target stage: it loses
        self::assertFalse( $repo->compareAndSet( $seenB, 'review', str_repeat( 'b', 32 ), 5000 ) );
        self::assertSame( 'draft', $seenB->stage );
        self::assertSame( str_repeat( 'a', 32 ), $repo->load( $seenA->id )->fireToken );
    }

    public function testCompareAndSetLosesOnChangedStage(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $seen = $repo->insert( $this->instance() );
        $stale = $repo->load( $seen->id );
        $stale->stage = 'review'; // what the caller believes
        self::assertFalse( $repo->compareAndSet( $stale, 'published', 't', 5000 ) );
        self::assertSame( 'draft', $repo->load( $seen->id )->stage );
    }

    public function testCompareAndSetLosesOnChangedModified(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $seen = $repo->insert( $this->instance() );
        $a = $repo->load( $seen->id );
        $b = $repo->load( $seen->id );
        self::assertTrue( $repo->compareAndSet( $a, 'review', 't1', 5000 ) );
        self::assertTrue( $repo->compareAndSet( $a, 'draft', 't2', 5000 ) ); // A -> B -> A in one second
        $b->stage = 'draft';
        // the stage is draft again but modified has moved on: the old view loses
        self::assertFalse( $repo->compareAndSet( $b, 'review', 't3', 5000 ) );
    }

    public function testModifiedStrictlyGrowsWithinOneSecond(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $i = $repo->insert( $this->instance() );
        $repo->compareAndSet( $i, 'review', 't1', 1000 );
        self::assertSame( 1001, $i->modified );
        $repo->compareAndSet( $i, 'draft', 't2', 1000 );
        self::assertSame( 1002, $i->modified );
    }

    public function testCompareAndSetLosesOnFinishedInstance(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $i = $repo->insert( $this->instance() );
        $view = $repo->load( $i->id );
        $repo->setStatus( $i, 'cancelled' );
        self::assertFalse( $repo->compareAndSet( $view, 'review', 't', 5000 ) );
    }

    public function testHistoryKeepsOrderPerInstance(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        foreach ( array( array( 1, 'submit' ), array( 2, 'x' ), array( 1, 'approve' ) ) as $row )
        {
            $e = new expWorkflowHistoryEntry();
            $e->instanceId = $row[0];
            $e->transition = $row[1];
            $repo->appendHistory( $e );
        }
        $list = $repo->history( 1 );
        self::assertSame( array( 'submit', 'approve' ), array_map( fn( $e ) => $e->transition, $list ) );
        self::assertSame( array(), $repo->history( 9 ) );
    }

    public function testInsertCancelsSecondRunningInstanceOfAVersion(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $first = $repo->insert( $this->instance() );
        $second = $repo->insert( $this->instance() );
        self::assertSame( 'running', $first->status );
        self::assertSame( 'cancelled', $second->status );
        self::assertSame( $first->id, $repo->runningForVersion( 7, 2 )->id );
    }

    public function testLostCompareAndSetChangesNothing(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $a = $repo->insert( $this->instance() );
        $b = $repo->load( $a->id );
        $repo->compareAndSet( $a, 'review', str_repeat( 'a', 32 ), 5000 );
        self::assertFalse( $repo->compareAndSet( $b, 'review', str_repeat( 'b', 32 ), 9000 ) );
        self::assertSame( array( 1000, 1000, '' ), array( $b->modified, $b->entered, $b->fireToken ) );
        $stored = $repo->load( $a->id );
        self::assertSame( array( 5000, 5000, str_repeat( 'a', 32 ) ), array( $stored->modified, $stored->entered, $stored->fireToken ) );
        self::assertFalse( $repo->compareAndSet( $this->instance(), 'x', 't', 1 ) ); // unknown id 0
    }

    public function testFinalMoveIsAtomicAndStatusNeverResurrects(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $i = $repo->insert( $this->instance() );
        $view = $repo->load( $i->id );
        self::assertTrue( $repo->compareAndSet( $i, 'published', 't', 5000, 'finished' ) );
        self::assertSame( 'finished', $repo->load( $i->id )->status );
        self::assertFalse( $repo->setStatus( $view, 'cancelled' ) );
        self::assertFalse( $repo->setStatus( $i, 'running' ) );
        self::assertSame( 'finished', $repo->load( $i->id )->status );
    }

    public function testSetStatusBumpsModifiedAndSaveKeepsStageColumns(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $i = $repo->insert( $this->instance() );
        $stale = $repo->load( $i->id );
        $i->processId = 42;
        $i->waitJob = 'job';
        $i->stage = 'ignored';
        $repo->save( $i );
        $stored = $repo->load( $i->id );
        self::assertSame( array( 42, 'job', 'draft', 1000 ), array( $stored->processId, $stored->waitJob, $stored->stage, $stored->modified ) );
        self::assertTrue( $repo->setStatus( $stale, 'cancelled' ) );
        self::assertGreaterThan( 1000, $repo->load( $i->id )->modified );
    }

    public function testStoredRowDoesNotAliasCallerObject(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $i = $repo->insert( $this->instance() );
        $i->stage = 'tampered';
        $repo->load( $i->id )->stage = 'tampered';
        self::assertSame( 'draft', $repo->load( $i->id )->stage );
        $other = $this->instance();
        $other->objectId = 8;
        $repo->insert( $other );
        self::assertNull( $repo->runningForVersion( 9, 2 ) );
        self::assertSame( expWorkflowInstance::fromRow( array_merge( array( 'id' => 3 ), $i->toRow() ) )->uuid, $i->uuid );
    }

    private function ended( string $status, int $modified, int $objectId = 7 ): expWorkflowInstance
    {
        $i = $this->instance();
        $i->objectId = $objectId;
        $i->status = $status;
        $i->modified = $modified;
        return $i;
    }

    public function testEndedForObjectListsBothOutcomesNewestFirstWithinTheLimit(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $first = $repo->insert( $this->ended( 'finished', 2000 ) );
        $second = $repo->insert( $this->ended( 'cancelled', 3000 ) );
        $third = $repo->insert( $this->ended( 'finished', 3000 ) );
        $running = $repo->insert( $this->instance() );
        $repo->insert( $this->ended( 'finished', 5000, 8 ) );
        $ended = $repo->endedForObject( 7, 10 );
        self::assertSame( array( $third->id, $second->id, $first->id ), array_map( static function ( $i ) { return $i->id; }, $ended ), 'equal modified: higher id first' );
        self::assertSame( array( 'finished', 'cancelled', 'finished' ), array_map( static function ( $i ) { return $i->status; }, $ended ) );
        self::assertNotContains( $running->id, array_map( static function ( $i ) { return $i->id; }, $ended ) );
        self::assertCount( 2, $repo->endedForObject( 7, 2 ) );
        self::assertSame( array(), $repo->endedForObject( 7, 0 ) );
        self::assertSame( array(), $repo->endedForObject( 99, 10 ) );
    }
}
