<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowGateDecisionTest extends TestCase
{
    private function decide( array $over = array() ): array
    {
        return expWorkflowGateDecision::decide( $over + array( 'instance' => null, 'stageKind' => '',
            'hasSubmit' => true, 'bound' => false, 'processId' => 7, 'cancelledProcess' => false ) );
    }

    private function running( string $kind, array $over = array() ): array
    {
        return $over + array( 'instance' => array( 'stage' => 's', 'status' => 'running', 'processId' => 3 ),
            'stageKind' => $kind );
    }

    public function testCancelledProcessWinsOverEverything(): void
    {
        $r = $this->decide( $this->running( 'published', array( 'cancelledProcess' => true ) ) );
        $this->assertSame( 'cancel_to_draft', $r['outcome'] );
        $this->assertSame( '', $r['note'] );
    }

    /** Scenario: Publish of an old draft */
    public function testALockedStageCancelsToDraftWhateverTheOtherKeysSay(): void
    {
        $expected = array( 'outcome' => 'cancel_to_draft', 'note' => 'edit_locked:legal' );
        $this->assertSame( $expected, $this->decide( array( 'editLocked' => 'legal' ) ) );
        $this->assertSame( $expected, $this->decide( array( 'editLocked' => 'legal', 'bound' => true ) ) );
        $this->assertSame( $expected, $this->decide( $this->running( 'published', array( 'editLocked' => 'legal' ) ) ) );
        $this->assertSame( $expected, $this->decide( $this->running( 'waiting', array( 'editLocked' => 'legal' ) ) ) );
        $this->assertSame( $expected, $this->decide( $this->running( 'draft', array( 'editLocked' => 'legal', 'rebaseOf' => true ) ) ) );
    }

    public function testACancelledProcessKeepsItsEmptyNoteOverTheLock(): void
    {
        $r = $this->decide( $this->running( 'draft', array( 'editLocked' => 'legal', 'cancelledProcess' => true ) ) );
        $this->assertSame( array( 'outcome' => 'cancel_to_draft', 'note' => '' ), $r );
    }

    public function testAnEmptyLockChangesNothing(): void
    {
        $this->assertSame( 'accept', $this->decide( array( 'editLocked' => '' ) )['outcome'] );
        $this->assertSame( 'start', $this->decide( array( 'editLocked' => '', 'bound' => true ) )['outcome'] );
        $this->assertSame( 'defer', $this->decide( $this->running( 'waiting', array( 'editLocked' => '' ) ) )['outcome'] );
    }

    public function testUnboundClassIsAccepted(): void
    {
        $this->assertSame( array( 'outcome' => 'accept', 'note' => '' ), $this->decide() );
    }

    public function testBoundWithoutInstanceStarts(): void
    {
        $this->assertSame( 'start', $this->decide( array( 'bound' => true ) )['outcome'] );
    }

    public function testPublishedAndClosedAreAcceptedRunningOrFinished(): void
    {
        foreach ( array( 'published', 'closed' ) as $kind )
        {
            $this->assertSame( 'accept', $this->decide( $this->running( $kind ) )['outcome'] );
            $fin = array( 'instance' => array( 'stage' => 's', 'status' => 'finished', 'processId' => 3 ),
                'stageKind' => $kind );
            $this->assertSame( 'accept', $this->decide( $fin )['outcome'] );
        }
    }

    public function testDraftWithoutSubmitCancelsWithNote(): void
    {
        $r = $this->decide( $this->running( 'draft', array( 'hasSubmit' => false ) ) );
        $this->assertSame( array( 'outcome' => 'cancel_to_draft', 'note' => 'submit_not_available' ), $r );
    }

    /** Scenario: Start stage moved on by a job. D:fix-workflow-designer-followups/2 */
    public function testDraftLeftByAJobOrTimerCancelsWithAutomaticNote(): void
    {
        $r = $this->decide( $this->running( 'draft', array( 'hasSubmit' => false, 'movedOnAutomatically' => true ) ) );
        $this->assertSame( array( 'outcome' => 'cancel_to_draft', 'note' => 'awaits_automatic_step' ), $r );
    }

    public function testDraftWithSubmitIgnoresAutomaticTransitions(): void
    {
        $r = $this->decide( $this->running( 'draft', array( 'hasSubmit' => true, 'movedOnAutomatically' => true ) ) );
        $this->assertSame( 'submit', $r['outcome'] );
        $this->assertSame( '', $r['note'] );
    }

    public function testMovedOnAutomaticallyFindsJobAndTimerTransitionsOfTheStage(): void
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'n', 'start' => 'ai',
            'stages' => array( array( 'id' => 'ai', 'kind' => 'draft' ), array( 'id' => 'wait', 'kind' => 'draft' ),
                               array( 'id' => 'manual', 'kind' => 'draft' ), array( 'id' => 'review', 'kind' => 'review' ) ),
            'transitions' => array(
                array( 'id' => 'ok', 'from' => 'ai', 'to' => 'manual', 'by' => 'job', 'on' => 'done' ),
                array( 'id' => 'later', 'from' => 'wait', 'to' => 'manual', 'by' => 'timer' ),
                array( 'id' => 'send', 'from' => 'manual', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'auto', 'from' => 'review', 'to' => 'manual', 'by' => 'job', 'on' => 'failed' ),
                array( 'id' => 'fact', 'from' => 'review', 'to' => 'manual', 'by' => 'state', 'state' => 'ready' ),
            ),
        ) );
        self::assertTrue( expWorkflowGateDecision::movedOnAutomatically( $def, 'review' ) );
        self::assertTrue( expWorkflowGateDecision::movedOnAutomatically( $def, 'ai' ) );
        self::assertTrue( expWorkflowGateDecision::movedOnAutomatically( $def, 'wait' ) );
        self::assertFalse( expWorkflowGateDecision::movedOnAutomatically( $def, 'manual' ) );
        self::assertFalse( expWorkflowGateDecision::movedOnAutomatically( $def, 'nowhere' ) );
    }

    /** Scenario: Draft stage left by a state. D:add-workflow-object-state-trigger/8 */
    public function testDraftLeftByAStateIsAnAutomaticStep(): void
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'n', 'start' => 'a',
            'stages' => array( array( 'id' => 'a', 'kind' => 'draft' ), array( 'id' => 'b', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 't', 'from' => 'a', 'to' => 'b', 'by' => 'state', 'state' => 'ready' ) ),
        ) );
        self::assertTrue( expWorkflowGateDecision::movedOnAutomatically( $def, 'a' ) );
        self::assertFalse( expWorkflowGateDecision::movedOnAutomatically( $def, 'b' ) );
    }

    /** D:add-workflow-condition-transitions/6 */
    public function testDraftLeftOnlyByAConditionIsAnAutomaticStep(): void
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'n', 'start' => 'a',
            'stages' => array( array( 'id' => 'a', 'kind' => 'draft' ), array( 'id' => 'b', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 't', 'from' => 'a', 'to' => 'b', 'by' => 'condition', 'when' => array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title' ) ) ) ) ),
        ) );
        self::assertTrue( expWorkflowGateDecision::movedOnAutomatically( $def, 'a' ) );
    }

    public function testDraftSubmits(): void
    {
        $this->assertSame( 'submit', $this->decide( $this->running( 'draft' ) )['outcome'] );
    }

    /** Scenario: Too few chosen (gate side): the submit is not made, the note says why. */
    public function testDraftWithTooFewReviewersCancelsWithNote(): void
    {
        $r = $this->decide( $this->running( 'draft', array( 'reviewersMissing' => true ) ) );
        $this->assertSame( array( 'outcome' => 'cancel_to_draft', 'note' => 'reviewers_missing' ), $r );
    }

    public function testDraftWithoutSubmitKeepsItsOwnNoteOverMissingReviewers(): void
    {
        $r = $this->decide( $this->running( 'draft', array( 'hasSubmit' => false, 'reviewersMissing' => true ) ) );
        $this->assertSame( 'submit_not_available', $r['note'] );
    }

    public function testReviewersMissingDoesNotTouchOtherKinds(): void
    {
        $this->assertSame( 'defer', $this->decide( $this->running( 'waiting', array( 'reviewersMissing' => true ) ) )['outcome'] );
    }

    public function testSentBackSameProcessCancelsToDraft(): void
    {
        $r = $this->decide( $this->running( 'draft', array( 'processId' => 3 ) ) );
        $this->assertSame( array( 'outcome' => 'cancel_to_draft', 'note' => '' ), $r );
    }

    public function testProcessIdZeroNeverMatches(): void
    {
        $s = $this->running( 'draft', array( 'processId' => 0 ) );
        $s['instance']['processId'] = 0;
        $this->assertSame( 'submit', $this->decide( $s )['outcome'] );
    }

    public function testInReviewDefers(): void
    {
        $this->assertSame( 'defer', $this->decide( $this->running( 'waiting' ) )['outcome'] );
    }

    public function testRunningJobDefers(): void
    {
        $this->assertSame( 'defer', $this->decide( $this->running( 'job' ) )['outcome'] );
    }

    public function testFallbacks(): void
    {
        $fin = array( 'instance' => array( 'stage' => 's', 'status' => 'finished', 'processId' => 3 ),
            'stageKind' => 'draft' );
        $this->assertSame( array( 'outcome' => 'cancel_to_draft', 'note' => 'unexpected_situation' ),
            $this->decide( $fin ) );
        $this->assertSame( 'unexpected_situation', $this->decide( $this->running( 'weird' ) )['note'] );
    }

    public function testOutcomesListIsComplete(): void
    {
        $this->assertSame( array( 'accept', 'defer', 'cancel_to_draft', 'start', 'submit', 'rebase', 'cancel_superseded' ),
            expWorkflowGateDecision::OUTCOMES );
    }

    public function testStatusNameMapsFinalOutcomesOnly(): void
    {
        self::assertSame( 'accepted', expWorkflowGateDecision::statusName( 'accept' ) );
        self::assertSame( 'deferred', expWorkflowGateDecision::statusName( 'defer' ) );
        self::assertSame( 'cancelled', expWorkflowGateDecision::statusName( 'cancel_to_draft' ) );
        $this->expectException( InvalidArgumentException::class );
        expWorkflowGateDecision::statusName( 'start' );
    }

    public function testSubmitTransitionIsFoundByFlagNotById(): void
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'n', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'review', 'kind' => 'review' ) ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'send', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
            ),
        ) );
        self::assertSame( 'send', expWorkflowGateDecision::submitTransition( $def, 'draft' )['id'] );
        self::assertNull( expWorkflowGateDecision::submitTransition( $def, 'review' ) );
    }

    public function testEditCopyOfARunningInstanceRebases(): void
    {
        $r = $this->decide( array( 'rebaseOf' => true, 'bound' => true ) );
        $this->assertSame( 'rebase', $r['outcome'] );
        $this->expectException( InvalidArgumentException::class );
        expWorkflowGateDecision::statusName( 'rebase' );
    }

    public function testSupersededVersionCancelsAndIsNotStartedAgain(): void
    {
        $r = $this->decide( array( 'superseded' => true, 'bound' => true ) );
        $this->assertSame( 'cancel_superseded', $r['outcome'] );
        $this->assertSame( 'cancelled', expWorkflowGateDecision::statusName( 'cancel_superseded' ) );
    }

    public function testRebaseAndSupersededAreIgnoredWhenTheVersionHasItsOwnInstance(): void
    {
        $this->assertSame( 'defer', $this->decide( $this->running( 'waiting', array( 'rebaseOf' => true, 'superseded' => true ) ) )['outcome'] );
    }
}
