<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** Findings automatic_cycle and submit_target_draft. D:fix-workflow-runtime-robustness/6 */
class expWorkflowValidatorLoopsTest extends TestCase
{
    private function validate( array $stages, array $transitions ): array
    {
        $data = array( 'identifier' => 'loops', 'name' => 'Loops', 'start' => 'draft',
            'stages' => array_merge( array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'live', 'kind' => 'published' ) ), $stages ),
            'transitions' => array_merge( array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'translate', 'by' => 'person', 'submit' => true ) ), $transitions ) );
        $env = new expWorkflowArrayEnvironment( array( 'actions' => array( 'translate', 'check' ), 'jobActions' => array( 'translate', 'check' ), 'stateGroups' => array( 'rights' => array( 'cleared' ) ) ) );
        return ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $data ), $env );
    }

    private function keys( array $findings ): array
    {
        return array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
    }

    private function jobStages(): array
    {
        return array(
            array( 'id' => 'translate', 'kind' => 'waiting', 'on_enter' => array( array( 'action' => 'translate' ) ) ),
            array( 'id' => 'check', 'kind' => 'waiting', 'on_enter' => array( array( 'action' => 'check' ) ) ),
        );
    }

    /** Scenario: Two jobs that call each other. */
    public function testTwoJobsThatCallEachOtherAreALoop(): void
    {
        $findings = $this->validate( $this->jobStages(), array(
            array( 'id' => 't_done', 'from' => 'translate', 'to' => 'check', 'by' => 'job', 'on' => 'done' ),
            array( 'id' => 't_failed', 'from' => 'translate', 'to' => 'draft', 'by' => 'job', 'on' => 'failed' ),
            array( 'id' => 'c_done', 'from' => 'check', 'to' => 'live', 'by' => 'job', 'on' => 'done' ),
            array( 'id' => 'c_failed', 'from' => 'check', 'to' => 'translate', 'by' => 'job', 'on' => 'failed' ),
        ) );
        self::assertSame( array( 'stage:translate:automatic_cycle' ), $this->keys( $findings ) );
        self::assertSame( array( 'translate', 'check' ), $findings[0]->params['stages'] );
    }

    public function testATimerOnADateAttributeCanCloseALoop(): void
    {
        $findings = $this->validate( $this->jobStages(), array(
            array( 'id' => 't_done', 'from' => 'translate', 'to' => 'check', 'by' => 'job', 'on' => 'done' ),
            array( 'id' => 't_failed', 'from' => 'translate', 'to' => 'draft', 'by' => 'job', 'on' => 'failed' ),
            array( 'id' => 'c_done', 'from' => 'check', 'to' => 'live', 'by' => 'job', 'on' => 'done' ),
            array( 'id' => 'c_failed', 'from' => 'check', 'to' => 'draft', 'by' => 'job', 'on' => 'failed' ),
            array( 'id' => 'again', 'from' => 'check', 'to' => 'translate', 'by' => 'timer', 'at' => array( 'attribute' => 'expiry' ) ),
            array( 'id' => 'quick', 'from' => 'check', 'to' => 'check', 'by' => 'timer', 'at' => array( 'after' => 'PT0S' ) ),
        ) );
        self::assertSame( array( 'stage:translate:automatic_cycle' ), $this->keys( $findings ) );
    }

    /** Scenario: Recurring reminder. */
    public function testARecurringReminderAndALoopThroughAPersonAreNoLoop(): void
    {
        $findings = $this->validate( $this->jobStages(), array(
            array( 'id' => 't_done', 'from' => 'translate', 'to' => 'check', 'by' => 'job', 'on' => 'done' ),
            array( 'id' => 't_failed', 'from' => 'translate', 'to' => 'draft', 'by' => 'job', 'on' => 'failed' ),
            array( 'id' => 'c_done', 'from' => 'check', 'to' => 'live', 'by' => 'job', 'on' => 'done' ),
            array( 'id' => 'c_failed', 'from' => 'check', 'to' => 'draft', 'by' => 'job', 'on' => 'failed' ),
            array( 'id' => 'remind', 'from' => 'check', 'to' => 'check', 'by' => 'timer', 'at' => array( 'after' => 'P3D' ) ),
            array( 'id' => 'redo', 'from' => 'check', 'to' => 'translate', 'by' => 'person' ),
        ) );
        self::assertSame( array(), $this->keys( $findings ) );
    }

    /** Scenario: Two stages waiting for the same state. */
    public function testTwoStagesWaitingForTheSameStateAreALoop(): void
    {
        $state = array( 'group' => 'rights', 'state' => 'cleared' );
        $stages = array( array( 'id' => 'translate', 'kind' => 'waiting' ), array( 'id' => 'check', 'kind' => 'waiting' ) );
        $findings = $this->validate( $stages, array(
            array( 'id' => 't_state', 'from' => 'translate', 'to' => 'check', 'by' => 'state', 'state' => $state ),
            array( 'id' => 'c_state', 'from' => 'check', 'to' => 'translate', 'by' => 'state', 'state' => $state ),
            array( 'id' => 't_out', 'from' => 'translate', 'to' => 'live', 'by' => 'person' ),
        ) );
        self::assertSame( array( 'stage:translate:automatic_cycle' ), $this->keys( $findings ) );
        self::assertSame( array( 'translate', 'check' ), $findings[0]->params['stages'] );
    }

    /** D:add-workflow-condition-transitions/4 */
    public function testTwoStagesLeftByAConditionAreALoop(): void
    {
        $when = array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title' ) ) );
        $stages = array( array( 'id' => 'translate', 'kind' => 'waiting' ), array( 'id' => 'check', 'kind' => 'waiting' ) );
        $findings = $this->validate( $stages, array(
            array( 'id' => 't_cond', 'from' => 'translate', 'to' => 'check', 'by' => 'condition', 'when' => $when ),
            array( 'id' => 'c_cond', 'from' => 'check', 'to' => 'translate', 'by' => 'condition', 'when' => $when ),
            array( 'id' => 't_out', 'from' => 'translate', 'to' => 'live', 'by' => 'person' ),
        ) );
        self::assertSame( array( 'stage:translate:automatic_cycle' ), $this->keys( $findings ) );
    }

    /** Scenario: Submit into another draft stage. */
    public function testASubmitIntoADraftStageIsReported(): void
    {
        $data = array( 'identifier' => 'loops', 'name' => 'Loops', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'rework', 'kind' => 'draft' ),
                               array( 'id' => 'live', 'kind' => 'published' ) ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'rework', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'finish', 'from' => 'rework', 'to' => 'live', 'by' => 'person', 'submit' => true ),
            ) );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $data ), new expWorkflowArrayEnvironment() );
        self::assertSame( array( 'transition:submit:submit_target_draft' ), $this->keys( $findings ) );
        self::assertSame( array( 'stage' => 'rework' ), $findings[0]->params );
    }
}
