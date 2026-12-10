<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** D:add-workflow-object-state-trigger/3 */
class expWorkflowFactTransitionsTest extends TestCase
{
    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array( 'identifier' => 'facts', 'name' => 'Facts', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'check', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'check', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'person', 'from' => 'check', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'first', 'from' => 'check', 'to' => 'live', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ),
                array( 'id' => 'second', 'from' => 'check', 'to' => 'draft', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'denied' ) ),
                array( 'id' => 'other', 'from' => 'draft', 'to' => 'live', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ),
            ) ) );
    }

    public function testFactKinds(): void
    {
        self::assertTrue( expWorkflowFactTransitions::isFactKind( 'state' ) );
        self::assertTrue( expWorkflowFactTransitions::isFactKind( 'condition' ) );
        foreach ( array( 'person', 'job', 'timer', '', null, 1, array() ) as $by )
            self::assertFalse( expWorkflowFactTransitions::isFactKind( $by ) );
        self::assertSame( array( 'state', 'condition' ), expWorkflowFactTransitions::kinds() );
    }

    public function testFirstHoldingReturnsTheFirstHoldingTransitionInDefinitionOrder(): void
    {
        $t = expWorkflowFactTransitions::firstHolding( $this->definition(), 'check', static function () { return true; } );
        self::assertSame( 'first', $t['id'] );
        $t = expWorkflowFactTransitions::firstHolding( $this->definition(), 'check', static function ( array $t ) { return $t['state']['state'] === 'denied'; } );
        self::assertSame( 'second', $t['id'] );
    }

    public function testFirstHoldingIgnoresOtherStagesAndOtherTriggers(): void
    {
        $asked = array();
        $t = expWorkflowFactTransitions::firstHolding( $this->definition(), 'check', static function ( array $t ) use ( &$asked ) { $asked[] = $t['id']; return false; } );
        self::assertNull( $t );
        self::assertSame( array( 'first', 'second' ), $asked );
        self::assertNull( expWorkflowFactTransitions::firstHolding( $this->definition(), 'nowhere', static function () { return true; } ) );
    }
}
