<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowReviewOptionsTest extends TestCase
{
    private function options( array $transitions ): expWorkflowReviewOptions
    {
        return new expWorkflowReviewOptions( new expWorkflowDefinition( array( 'transitions' => $transitions ) ) );
    }

    public function testFirstAuthorSelectsWins(): void
    {
        $o = $this->options( array(
            array( 'id' => 'a', 'from' => 'review', 'to' => 'x' ),
            array( 'id' => 'b', 'from' => 'review', 'to' => 'y', 'author_selects' => array( 'min' => 2, 'max' => 3, 'from_groups' => array( 'ed' ) ) ),
            array( 'id' => 'c', 'from' => 'review', 'to' => 'z', 'author_selects' => array( 'min' => 1, 'max' => 1, 'from_groups' => array( 'ed' ) ) ),
        ) );
        $this->assertSame( 2, $o->authorSelects( 'review' )['min'] );
        $this->assertNull( $o->authorSelects( 'other' ) );
    }

    public function testReviewersMayEditOnAnyTransition(): void
    {
        $o = $this->options( array(
            array( 'id' => 'a', 'from' => 'review', 'to' => 'x' ),
            array( 'id' => 'b', 'from' => 'review', 'to' => 'y', 'reviewers_may_edit' => true ),
            array( 'id' => 'c', 'from' => 'draft', 'to' => 'y', 'reviewers_may_edit' => false ),
        ) );
        $this->assertTrue( $o->reviewersMayEdit( 'review' ) );
        $this->assertFalse( $o->reviewersMayEdit( 'draft' ) );
    }

    public function testVetoWithQuorumNeedsOneVote(): void
    {
        $o = $this->options( array() );
        $quorum = array( 'quorum' => array( 'min' => 2 ) );
        $this->assertSame( 2, $o->votesNeeded( $quorum ) );
        $this->assertTrue( $o->isVoteTransition( $quorum ) );
        $veto = $quorum + array( 'veto' => true );
        $this->assertSame( 1, $o->votesNeeded( $veto ) );
        $this->assertFalse( $o->isVoteTransition( $veto ) );
        $this->assertSame( 1, $o->votesNeeded( array() ) );
        $this->assertSame( 1, $o->votesNeeded( array( 'quorum' => array( 'min' => 1 ) ) ) );
    }
}
