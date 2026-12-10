<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The kernel-free parts of the state trigger listener. D:add-workflow-object-state-trigger/3, /5 */
class expWorkflowStateTriggerListenerLogicTest extends TestCase
{
    private function rule( $state, $enabled = true ): expWorkflowBinding
    {
        return new expWorkflowBinding( array( 'id' => 1, 'definition' => 'legal', 'start_state' => $state, 'enabled' => $enabled ? 1 : 0 ) );
    }

    public function testEnqueueBuildsPayloadAndKey(): void
    {
        $queue = new expWorkflowArrayQueue();
        expWorkflowStateTriggerListener::enqueue( $queue, 7, array( 12 => 'rights/cleared', 3 => 'topic/law' ), 5, 1000 );
        $job = reset( $queue->jobs );
        self::assertSame( 'expworkflow.check', $job['type'] );
        self::assertSame( array( 'object' => 7, 'states' => array( 'rights/cleared', 'topic/law' ), 'user' => 5 ), $job['payload'] );
        self::assertSame( 'expwf:state:7:3,12:1000', $job['options']['idempotency_key'] );
    }

    public function testRelevantWithRunningInstance(): void
    {
        self::assertTrue( expWorkflowStateTriggerListener::relevant( array( 'a/b' ), array(), true ) );
    }

    public function testRelevantOnlyForAnEnabledStateRuleOfTheState(): void
    {
        self::assertTrue( expWorkflowStateTriggerListener::relevant( array( 'rights/cleared' ), array( $this->rule( 'rights/cleared' ) ), false ) );
        self::assertFalse( expWorkflowStateTriggerListener::relevant( array( 'rights/cleared' ), array( $this->rule( 'rights/cleared', false ) ), false ) );
        self::assertFalse( expWorkflowStateTriggerListener::relevant( array( 'rights/cleared' ), array( $this->rule( 'rights/other' ), $this->rule( '' ) ), false ) );
    }
}
