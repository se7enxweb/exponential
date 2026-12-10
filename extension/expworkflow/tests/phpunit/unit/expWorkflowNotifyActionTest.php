<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowNotifyActionTest extends TestCase
{
    public function testNotifyWithoutRecipientIsAFinding(): void
    {
        $action = new expWorkflowNotifyAction();
        self::assertSame( 'notify_no_recipient', $action->validate( array(), array() ) );
        self::assertSame( 'notify_no_recipient', $action->validate( array( 'to' => array() ), array() ) );
        self::assertSame( 'notify_no_recipient', $action->validate( array( 'to' => 'author' ), array() ) );
    }

    public function testUnknownTokenIsAFinding(): void
    {
        $action = new expWorkflowNotifyAction();
        self::assertSame( 'notify_unknown_recipient', $action->validate( array( 'to' => array( 'author', 'boss' ) ), array() ) );
        self::assertSame( 'notify_unknown_recipient', $action->validate( array( 'to' => array( 'user:0' ) ), array() ) );
    }

    public function testValidTokensPass(): void
    {
        $action = new expWorkflowNotifyAction();
        self::assertNull( $action->validate( array( 'to' => array( 'author', 'owner', 'assignees', 'user:14', 'group:12' ) ), array() ) );
    }

    public function testOnRemindIsAcceptedAndOtherValuesRefused(): void
    {
        $action = new expWorkflowNotifyAction();
        self::assertNull( $action->validate( array( 'to' => array( 'owner' ), 'on' => 'remind' ), array() ) );
        self::assertSame( 'notify_unknown_on', $action->validate( array( 'to' => array( 'owner' ), 'on' => 'vote' ), array() ) );
    }

    public function testOnListValidation(): void
    {
        $action = new expWorkflowNotifyAction();
        $to = array( 'owner' );
        self::assertNull( $action->validate( array( 'to' => $to, 'on' => array( 'enter', 'comment', 'vote', 'transition' ) ), array() ) );
        self::assertSame( 'notify_unknown_on', $action->validate( array( 'to' => $to, 'on' => array( 'enter', 'bogus' ) ), array() ) );
        self::assertSame( 'notify_unknown_on', $action->validate( array( 'to' => $to, 'on' => array( 'remind' ) ), array() ) );
        self::assertSame( 'notify_unknown_on', $action->validate( array( 'to' => $to, 'on' => array() ), array() ) );
        self::assertSame( 'notify_unknown_on', $action->validate( array( 'to' => $to, 'on' => 5 ), array() ) );
        self::assertSame( 'notify_unknown_on', $action->validate( array( 'to' => $to, 'on' => array( array( 'vote' ) ) ), array() ) );
        self::assertSame( 'notify_unknown_on', $action->validate( array( 'to' => $to, 'on' => null ), array() ) );
    }

    public function testCommentAndVoteNeedAWaitingStageOnEnter(): void
    {
        $action = new expWorkflowNotifyAction();
        $params = array( 'to' => array( 'owner' ), 'on' => array( 'enter', 'vote', 'comment' ) );
        $waiting = array( 'place' => 'on_enter', 'stage_kind' => 'waiting' );
        self::assertNull( $action->validateAt( $params, array(), $waiting ) );
        self::assertSame( 'notify_on_needs_waiting_stage', $action->validateAt( $params, array(), array( 'place' => 'on_enter', 'stage_kind' => 'draft' ) ) );
        self::assertSame( 'notify_on_needs_waiting_stage', $action->validateAt( $params, array(), array( 'place' => 'transition' ) ) );
        self::assertSame( 'notify_on_needs_waiting_stage', $action->validateAt( array( 'to' => array( 'owner' ), 'on' => array( 'comment' ) ), array(), array( 'place' => 'on_enter', 'stage_kind' => 'published' ) ) );
        self::assertNull( $action->validateAt( array( 'to' => array( 'owner' ), 'on' => array( 'enter', 'transition' ) ), array(), array( 'place' => 'on_enter', 'stage_kind' => 'draft' ) ) );
        self::assertSame( 'notify_unknown_on', $action->validateAt( array( 'to' => array( 'owner' ), 'on' => array( 'x' ) ), array(), $waiting ) );
    }

    public function testDefaultsPerPlace(): void
    {
        self::assertSame( array( 'enter' ), expWorkflowNotifyAction::eventsOf( array(), 'on_enter' ) );
        self::assertSame( array( 'transition' ), expWorkflowNotifyAction::eventsOf( array(), 'transition' ) );
        self::assertSame( array( 'vote', 'comment' ), expWorkflowNotifyAction::eventsOf( array( 'on' => array( 'vote', 'comment' ) ), 'on_enter' ) );
        self::assertSame( array( 'remind' ), expWorkflowNotifyAction::eventsOf( array( 'on' => 'remind' ), 'on_enter' ) );
    }

    public function testActionIsNotAJob(): void
    {
        self::assertFalse( ( new expWorkflowNotifyAction() )->isJob() );
    }

    public function testRegisteredInIni(): void
    {
        $ini = file_get_contents( dirname( __DIR__, 3 ) . '/settings/expworkflow.ini.append.php' );
        self::assertMatchesRegularExpression( '/\[Action_notify\]\s*\nClass=expWorkflowNotifyAction/', $ini );
    }
}
