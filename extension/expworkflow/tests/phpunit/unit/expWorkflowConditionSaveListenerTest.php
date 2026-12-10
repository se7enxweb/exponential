<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The kernel-free parts of the save listener: which stages count, the payload, the queue-less no-op and the exits.
 * D:add-workflow-condition-transitions/5
 */
class expWorkflowConditionSaveListenerTest extends \PHPUnit\Framework\TestCase
{
    private function definition(): expWorkflowDefinition
    {
        return expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'c', 'name' => 'C', 'start' => 'a',
            'stages' => array( array( 'id' => 'a', 'kind' => 'waiting' ), array( 'id' => 'b', 'kind' => 'waiting' ), array( 'id' => 'c', 'kind' => 'closed' ) ),
            'transitions' => array(
                array( 'id' => 't1', 'from' => 'a', 'to' => 'b', 'by' => 'condition', 'when' => array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'x' ) ) ) ),
                array( 'id' => 't2', 'from' => 'b', 'to' => 'c', 'by' => 'person' ),
            ),
        ) ) );
    }

    private function instance( $stage ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->id = 7;
        $i->uuid = 'u-7';
        $i->stage = $stage;
        $i->entered = 1234;
        return $i;
    }

    public function testOnlyAConditionTransitionOfTheStageCounts(): void
    {
        self::assertTrue( expWorkflowConditionSaveListener::hasConditionTransition( $this->definition(), 'a' ) );
        self::assertFalse( expWorkflowConditionSaveListener::hasConditionTransition( $this->definition(), 'b' ), 'a person transition is no condition' );
        self::assertFalse( expWorkflowConditionSaveListener::hasConditionTransition( $this->definition(), 'c' ) );
    }

    public function testPayloadNamesTheCurrentStageAndEntry(): void
    {
        self::assertSame( array( 'instance' => 'u-7', 'stage' => 'a', 'entered' => 1234 ),
            expWorkflowConditionSaveListener::payload( $this->instance( 'a' ) ) );
    }

    public function testEnqueueCheckQueuesOnlyForAStageWithACondition(): void
    {
        $queue = new expWorkflowArrayQueue();
        $definitionOf = function () { return $this->definition(); };
        self::assertNull( expWorkflowConditionSaveListener::enqueueCheck( $this->instance( 'b' ), 'k1', $queue, $definitionOf ) );
        self::assertSame( array(), $queue->jobs );
    }

    public function testWithoutExpqueueNothingIsQueued(): void
    {
        $queue = new expWorkflowArrayQueue();
        $queue->available = false;
        self::assertNull( expWorkflowConditionSaveListener::enqueueCheck( $this->instance( 'a' ), 'k1', $queue, function () { return $this->definition(); } ) );
        self::assertSame( array(), $queue->jobs );
    }

    public function testNoRunningInstanceIsACheapExit(): void
    {
        $queue = new expWorkflowArrayQueue();
        expWorkflowConditionSaveListener::onVersionStored( 5, 2, $queue, new expWorkflowArrayInstanceRepository(), function () { return $this->definition(); } );
        self::assertSame( array(), $queue->jobs );
    }

    public function testListenerNeverThrows(): void
    {
        $queue = new expWorkflowArrayQueue();
        $repo = new expWorkflowArrayInstanceRepository();
        $i = $this->instance( 'a' );
        $i->objectId = 5;
        $i->version = 2;
        $i->status = 'running';
        $repo->insert( $i );
        expWorkflowConditionSaveListener::onVersionStored( 5, 2, $queue, $repo, function () { throw new RuntimeException( 'boom' ); } );
        self::assertSame( array(), $queue->jobs );
    }
}
