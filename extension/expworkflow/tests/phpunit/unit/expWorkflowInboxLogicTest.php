<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowInboxLogicTest extends TestCase
{
    private function transitions()
    {
        return array( array( 'id' => 'approve', 'name' => 'Approve' ), array( 'id' => 'send_back', 'comment' => 'required' ),
                      array( 'id' => 'note', 'comment' => 'optional' ), array( 'id' => '' ) );
    }

    public function testOffersCommentModes(): void
    {
        $o = expWorkflowInboxLogic::offered( $this->transitions(), 'review', 'review' );
        $this->assertSame( array( 'approve', 'send_back', 'note' ), array_column( $o, 'id' ) );
        $this->assertSame( array( 'none', 'required', 'optional' ), array_column( $o, 'comment' ) );
        $this->assertSame( 'send_back', $o[1]['label'] );
    }

    public function testNothingForAStageLeft(): void
    {
        $this->assertSame( array(), expWorkflowInboxLogic::offered( $this->transitions(), 'review', 'done' ) );
        $this->assertSame( array(), expWorkflowInboxLogic::offered( $this->transitions(), '', '' ) );
    }

    public function testAuthorHasNothingToFire(): void
    {
        $this->assertSame( array(), expWorkflowInboxLogic::offered( array(), 'review', 'review' ) );
        $r = expWorkflowInboxLogic::accept( 'approve', 'x', array() );
        $this->assertFalse( $r['ok'] );
        $this->assertSame( expWorkflowInboxLogic::REASON_NOT_OFFERED, $r['reason'] );
    }

    public function testAcceptOnlyOffered(): void
    {
        $o = expWorkflowInboxLogic::offered( $this->transitions(), 'review', 'review' );
        $this->assertSame( expWorkflowInboxLogic::REASON_NO_TRANSITION, expWorkflowInboxLogic::accept( ' ', 'c', $o )['reason'] );
        $this->assertSame( expWorkflowInboxLogic::REASON_NOT_OFFERED, expWorkflowInboxLogic::accept( 'publish', 'c', $o )['reason'] );
        $r = expWorkflowInboxLogic::accept( 'send_back', '  why ', $o );
        $this->assertTrue( $r['ok'] );
        $this->assertSame( 'why', $r['comment'] );
        $this->assertSame( '', expWorkflowInboxLogic::accept( 'approve', 'dropped', $o )['comment'] );
    }

    public function testLabelPrefersNameThenLabelThenId(): void
    {
        self::assertSame( 'N', expWorkflowInboxLogic::label( array( 'name' => 'N', 'label' => 'L' ), 'x' ) );
        self::assertSame( 'L', expWorkflowInboxLogic::label( array( 'label' => 'L' ), 'x' ) );
        self::assertSame( 'x', expWorkflowInboxLogic::label( array(), 'x' ) );
    }

    public function testTitleJoinsContentAndStageNameWithAnEnDash(): void
    {
        $this->assertSame( "Workflow test article \xE2\x80\x93 In review", expWorkflowTaskLogic::title( 'Workflow test article', 'In review' ) );
    }

    public function testTitleLeavesOutAnEmptyPart(): void
    {
        $this->assertSame( 'In review', expWorkflowTaskLogic::title( '', 'In review' ) );
        $this->assertSame( 'Article', expWorkflowTaskLogic::title( ' Article ', '' ) );
        $this->assertSame( '', expWorkflowTaskLogic::title( '', '' ) );
    }
}
