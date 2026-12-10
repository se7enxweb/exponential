<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Kernel-free rules of the stage task. D:add-workflow-runtime/9
 */
use PHPUnit\Framework\TestCase;

class expWorkflowTaskLogicTest extends TestCase
{
    private function definition()
    {
        return new expWorkflowDefinition( array(
            'identifier' => 't', 'name' => 'T', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'review', 'kind' => 'waiting' ),
                               array( 'id' => 'done', 'kind' => 'published' ) ),
            'transitions' => array(),
        ) );
    }

    public function testAssigneesAreNormalised(): void
    {
        $a = expWorkflowTaskLogic::assignees( array( 'assignee' => array( 'users' => array( '5', 5, 0, 'x' ), 'groups' => 12 ) ) );
        self::assertSame( array( 'users' => array( 5 ), 'groups' => array( 12 ) ), $a );
        self::assertFalse( expWorkflowTaskLogic::hasTask( array( 'id' => 'x' ) ) );
        self::assertFalse( expWorkflowTaskLogic::hasTask( array( 'assignee' => array() ) ) );
        self::assertTrue( expWorkflowTaskLogic::hasTask( array( 'assignee' => array( 'groups' => array( 3 ) ) ) ) );
    }

    public function testOutcomeByTargetKind(): void
    {
        self::assertSame( 'approved', expWorkflowTaskLogic::outcome( $this->definition(), 'done' ) );
        self::assertSame( 'denied', expWorkflowTaskLogic::outcome( $this->definition(), 'draft' ) );
    }

    public function testInboxState(): void
    {
        self::assertSame( 'waiting', expWorkflowTaskLogic::inboxState( '', 'review', 'review' ) );
        self::assertSame( 'approved', expWorkflowTaskLogic::inboxState( 'approved', 'review', 'done' ) );
        self::assertSame( 'denied', expWorkflowTaskLogic::inboxState( 'denied', 'review', 'draft' ) );
        self::assertSame( 'approved', expWorkflowTaskLogic::inboxState( '', 'review', 'done' ) );
        // a cancelled instance's item is nobody's task any more, even though the stage did not change
        self::assertSame( 'closed', expWorkflowTaskLogic::inboxState( 'cancelled', 'review', 'review' ) );
    }

    public function testChosenReviewersReplaceAssigneeGroups(): void
    {
        $expand = function ( array $groups ) { return $groups ? array( 14, 15 ) : array(); };
        $assignees = array( 'users' => array( 7 ), 'groups' => array( 12 ) );
        self::assertSame( array( 7, 14, 15 ), expWorkflowTaskLogic::approversFor( $assignees, array(), $expand ) );
        self::assertSame( array( 20, 21 ), expWorkflowTaskLogic::approversFor( $assignees, array( '20', 21, 20, 0, 'x' ), $expand ) );
    }
    public function testTitleAppendsTheOperationTextAndStaysCompatible(): void
    {
        self::assertSame( "Page \xE2\x80\x93 Review", expWorkflowTaskLogic::title( 'Page', 'Review' ) );
        self::assertSame( "Page \xE2\x80\x93 Review \xE2\x80\x93 Hiding waits for approval", expWorkflowTaskLogic::title( 'Page', 'Review', 'Hiding waits for approval' ) );
    }

    public function testOperationTextPerOperation(): void
    {
        $name = static function ( $id ) { return array( 12 => 'Press', 5 => 'Archive' )[$id] ?? ''; };
        self::assertSame( '', expWorkflowTaskLogic::operationText( 'publish', array(), $name ) );
        self::assertSame( 'Deletion (to trash) waits for approval', expWorkflowTaskLogic::operationText( 'delete', array( 'move_to_trash' => 1 ), $name ) );
        self::assertSame( 'Deletion waits for approval', expWorkflowTaskLogic::operationText( 'delete', array( 'move_to_trash' => 0 ), $name ) );
        self::assertSame( 'Move to Press waits for approval', expWorkflowTaskLogic::operationText( 'move', array( 'new_parent_node_id' => 12 ), $name ) );
        self::assertSame( 'Move to #99 waits for approval', expWorkflowTaskLogic::operationText( 'move', array( 'new_parent_node_id' => 99 ), $name ) );
        self::assertSame( 'Hiding waits for approval', expWorkflowTaskLogic::operationText( 'hide', array(), $name ) );
        self::assertSame( 'Removal of the location Archive waits for approval', expWorkflowTaskLogic::operationText( 'removelocation', array( 'node_list' => array( 5 ) ), $name ) );
        self::assertSame( 'Account approval', expWorkflowTaskLogic::operationText( 'register', array( 'user_id' => 3 ), $name ) );
    }

    /** The inbox title of a registration task names the content, the stage and the operation. D:add-workflow-registration-approval/6 */
    public function testTheTitleOfARegistrationTaskCarriesTheOperationText(): void
    {
        $text = expWorkflowTaskLogic::operationText( 'register', array() );
        self::assertSame( "Applicant \xE2\x80\x93 Review \xE2\x80\x93 Account approval", expWorkflowTaskLogic::title( 'Applicant', 'Review', $text ) );
    }

}
