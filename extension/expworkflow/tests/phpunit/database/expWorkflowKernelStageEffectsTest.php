<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowKernelStageEffects against the throwaway database. D:add-workflow-runtime/1
 *
 * @group database
 */
class expWorkflowKernelStageEffectsTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZDB::instance()->query( 'DELETE FROM expwf_timer' );
    }

    private function definition()
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_fx', 'name' => 'Fx', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft' ), array( 'id' => 'review' ), array( 'id' => 'done' ) ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'done' ),
            ),
        ) );
    }

    private function instance( $id )
    {
        $instance = new expWorkflowInstance();
        $instance->id = $id;
        return $instance;
    }

    private function timer( $instanceId, $transition, $jobUuid = '' )
    {
        $db = eZDB::instance();
        $db->query( 'INSERT INTO expwf_timer ( instance_id, transition, due, job_uuid, state ) VALUES ( ' . (int) $instanceId . ", '"
            . $db->escapeString( $transition ) . "', 1, '" . $db->escapeString( $jobUuid ) . "', 'pending' )" );
    }

    private function states()
    {
        $out = array();
        foreach ( eZDB::instance()->arrayQuery( 'SELECT instance_id, transition, state FROM expwf_timer ORDER BY id' ) as $row )
            $out[] = $row['instance_id'] . ':' . $row['transition'] . ':' . $row['state'];
        return $out;
    }

    public function testLeavingTransitionIds(): void
    {
        self::assertSame( array( 'submit' ), expWorkflowKernelStageEffects::leavingTransitionIds( $this->definition(), 'draft' ) );
        self::assertSame( array(), expWorkflowKernelStageEffects::leavingTransitionIds( $this->definition(), 'done' ) );
    }

    public function testPendingTimerOfOldStageIsCancelledOthersUntouched(): void
    {
        $this->timer( 7, 'submit' );
        $this->timer( 7, 'approve' );
        $this->timer( 8, 'submit' );
        $effects = new expWorkflowKernelStageEffects();
        $effects->cancelTimers( $this->instance( 7 ), $this->definition(), array( 'id' => 'draft' ) );
        self::assertSame( array( '7:submit:cancelled', '7:approve:pending', '8:submit:pending' ), $this->states() );
    }

    public function testJobUuidDoesNotFailWithoutQueueOrWithUnknownJob(): void
    {
        $this->timer( 7, 'submit', 'no-such-job' );
        $this->timer( 7, 'submit', '' );
        $effects = new expWorkflowKernelStageEffects();
        $effects->cancelTimers( $this->instance( 7 ), $this->definition(), array( 'id' => 'draft' ) );
        self::assertSame( array( '7:submit:cancelled', '7:submit:cancelled' ), $this->states() );
    }

    public function testNoTimersAndNoOpsAreSilent(): void
    {
        $effects = new expWorkflowKernelStageEffects();
        $effects->cancelTimers( $this->instance( 7 ), $this->definition(), array( 'id' => 'draft' ) );
        $effects->openTask( $this->instance( 7 ), $this->definition(), array( 'id' => 'draft' ) );
        $effects->closeTask( $this->instance( 7 ), $this->definition(), array( 'id' => 'draft' ) );
        $effects->scheduleTimers( $this->instance( 7 ), $this->definition(), array( 'id' => 'draft' ) );
        $effects->runActions( $this->instance( 7 ), $this->definition(), array( 'id' => 'draft' ) );
        self::assertSame( array(), $this->states() );
    }

    /** Scenario: State already set on entry. */
    public function testScheduleChecksQueuesOnlyForStagesWithFactTransitions(): void
    {
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_fx2', 'name' => 'Fx2', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft' ), array( 'id' => 'check' ), array( 'id' => 'done' ) ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'check', 'by' => 'person' ),
                array( 'id' => 'cleared', 'from' => 'check', 'to' => 'done', 'by' => 'state', 'state' => 'rights/cleared' ),
            ),
        ) );
        $queue = new expWorkflowArrayQueue();
        $effects = new expWorkflowKernelStageEffects( $queue );
        $instance = $this->instance( 7 );
        $instance->uuid = 'u-7';
        $instance->entered = 1234;
        $effects->scheduleChecks( $instance, $definition, array( 'id' => 'draft' ) );
        self::assertSame( array(), $queue->jobs );
        $effects->scheduleChecks( $instance, $definition, array( 'id' => 'check' ) );
        $effects->scheduleChecks( $instance, $definition, array( 'id' => 'check' ) );
        self::assertCount( 1, $queue->jobs );
        $job = reset( $queue->jobs );
        self::assertSame( 'expworkflow.check', $job['type'] );
        self::assertSame( array( 'instance' => 'u-7', 'stage' => 'check', 'entered' => 1234 ), $job['payload'] );
        self::assertSame( 'expwf:check:u-7:check:1234', $job['options']['idempotency_key'] );
        $instance->entered = 2000; // entering the stage again
        $effects->scheduleChecks( $instance, $definition, array( 'id' => 'check' ) );
        self::assertCount( 2, $queue->jobs );
    }

    public function testScheduleChecksWithoutQueueWritesNothing(): void
    {
        $queue = new expWorkflowArrayQueue();
        $queue->available = false;
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_fx3', 'name' => 'Fx3', 'start' => 'a',
            'stages' => array( array( 'id' => 'a' ), array( 'id' => 'b' ) ),
            'transitions' => array( array( 'id' => 't', 'from' => 'a', 'to' => 'b', 'by' => 'state', 'state' => 'g/s' ) ),
        ) );
        ( new expWorkflowKernelStageEffects( $queue ) )->scheduleChecks( $this->instance( 7 ), $definition, array( 'id' => 'a' ) );
        self::assertSame( array(), $queue->jobs );
    }

    public function testSetStateDelegatesToStateSync(): void
    {
        $instance = $this->instance( 7 );
        $instance->objectId = 999999;
        $this->expectException( expWorkflowStateSyncException::class );
        ( new expWorkflowKernelStageEffects() )->setState( $instance, $this->definition(), array( 'id' => 'draft' ) );
    }
}
