<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowChangeGateDecisionTest extends TestCase
{
    private function decide( array $over = array() ): array
    {
        return expWorkflowChangeGateDecision::decide( $over + array( 'operation' => 'delete', 'instance' => null,
            'stageKind' => '', 'bound' => false, 'otherRunning' => false, 'nodeHidden' => false,
            'preconditionsHold' => true, 'cancelledProcess' => false ) );
    }

    private function with( string $kind, string $status = 'running', array $over = array() ): array
    {
        return $over + array( 'instance' => array( 'stage' => 's', 'status' => $status, 'processId' => 3 ),
            'stageKind' => $kind );
    }

    /** Scenario: Unbound content. */
    public function testUnboundIsAccepted(): void
    {
        $this->assertSame( array( 'outcome' => 'accept', 'note' => '' ), $this->decide() );
    }

    public function testCancelledProcessWinsOverEverything(): void
    {
        $this->assertSame( array( 'outcome' => 'cancel', 'note' => '' ),
            $this->decide( $this->with( 'published', 'running', array( 'cancelledProcess' => true ) ) ) );
    }

    /** Scenario: Unhide with a hide rule. */
    public function testRevealIsAcceptedEvenWhenBound(): void
    {
        $this->assertSame( 'accept', $this->decide( array( 'operation' => 'hide', 'nodeHidden' => true, 'bound' => true ) )['outcome'] );
    }

    public function testHiddenNodeOnlyMattersForHide(): void
    {
        $this->assertSame( 'start', $this->decide( array( 'operation' => 'move', 'nodeHidden' => true, 'bound' => true ) )['outcome'] );
    }

    public function testBoundWithoutInstanceStarts(): void
    {
        $this->assertSame( array( 'outcome' => 'start', 'note' => '' ), $this->decide( array( 'bound' => true ) ) );
    }

    /** Scenario: Second delete. */
    public function testBoundWithOtherRunningInstanceIsRefused(): void
    {
        $this->assertSame( array( 'outcome' => 'cancel', 'note' => 'already_held' ),
            $this->decide( array( 'bound' => true, 'otherRunning' => true ) ) );
    }

    public function testOtherRunningDoesNotMatterWithoutRule(): void
    {
        $this->assertSame( 'accept', $this->decide( array( 'otherRunning' => true ) )['outcome'] );
    }

    public function testRunningOpenStagesDefer(): void
    {
        foreach ( array( 'draft', 'waiting', 'job' ) as $kind )
            $this->assertSame( array( 'outcome' => 'defer', 'note' => '' ), $this->decide( $this->with( $kind ) ), $kind );
    }

    /** Scenario: Approved deletion. */
    public function testPublishedWithPreconditionsAccepts(): void
    {
        foreach ( array( 'running', 'finished' ) as $status )
            $this->assertSame( array( 'outcome' => 'accept', 'note' => '' ), $this->decide( $this->with( 'published', $status ) ), $status );
    }

    /** Scenarios: Node already hidden, Target parent gone. */
    public function testPublishedWithFailedPreconditionCancelsWithNote(): void
    {
        $r = $this->decide( $this->with( 'published', 'running', array( 'preconditionsHold' => false ) ) );
        $this->assertSame( array( 'outcome' => 'cancel', 'note' => 'no_longer_applies' ), $r );
    }

    /** Scenario: Deletion refused. */
    public function testClosedCancels(): void
    {
        foreach ( array( 'running', 'finished' ) as $status )
            $this->assertSame( array( 'outcome' => 'cancel', 'note' => '' ), $this->decide( $this->with( 'closed', $status ) ), $status );
    }

    /** Scenario: Holder cancels. */
    public function testCancelledInstanceCancelsWhateverTheKind(): void
    {
        foreach ( array( 'draft', 'waiting', 'published', 'closed' ) as $kind )
            $this->assertSame( 'cancel', $this->decide( $this->with( $kind, 'cancelled' ) )['outcome'], $kind );
    }

    public function testUnknownKindOrFinishedOpenStageCancelsWithNote(): void
    {
        $this->assertSame( array( 'outcome' => 'cancel', 'note' => 'unexpected_situation' ), $this->decide( $this->with( 'odd' ) ) );
        $this->assertSame( array( 'outcome' => 'cancel', 'note' => 'unexpected_situation' ), $this->decide( $this->with( 'waiting', 'finished' ) ) );
    }

    /** One definition bound to publish and delete: closed reads differently (D2). */
    public function testClosedAcceptsPublishButRefusesDelete(): void
    {
        $this->assertSame( 'accept', expWorkflowGateDecision::decide( array(
            'instance' => array( 'stage' => 's', 'status' => 'running', 'processId' => 3 ), 'stageKind' => 'closed' ) )['outcome'] );
        $this->assertSame( 'cancel', $this->decide( $this->with( 'closed' ) )['outcome'] );
    }

    /** Scenario: Two of three bound. */
    public function testCombineAnyCancelWins(): void
    {
        $this->assertSame( 'cancel', expWorkflowChangeGateDecision::combine( array( 'accept', 'defer', 'cancel' ) ) );
        $this->assertSame( 'cancel', expWorkflowChangeGateDecision::combine( array( 'cancel', 'defer' ) ) );
    }

    public function testCombineAnyDeferBeatsAccept(): void
    {
        $this->assertSame( 'defer', expWorkflowChangeGateDecision::combine( array( 'accept', 'defer', 'accept' ) ) );
    }

    public function testCombineAllAcceptAndEmpty(): void
    {
        $this->assertSame( 'accept', expWorkflowChangeGateDecision::combine( array( 'accept', 'accept' ) ) );
        $this->assertSame( 'accept', expWorkflowChangeGateDecision::combine( array() ) );
    }

    public function testCombineRefusesStart(): void
    {
        $this->expectException( InvalidArgumentException::class );
        expWorkflowChangeGateDecision::combine( array( 'accept', 'start' ) );
    }

    public function testStatusNames(): void
    {
        $this->assertSame( 'accepted', expWorkflowChangeGateDecision::statusName( 'accept' ) );
        $this->assertSame( 'deferred', expWorkflowChangeGateDecision::statusName( 'defer' ) );
        $this->assertSame( 'cancelled', expWorkflowChangeGateDecision::statusName( 'cancel' ) );
        $this->expectException( InvalidArgumentException::class );
        expWorkflowChangeGateDecision::statusName( 'start' );
    }
}
