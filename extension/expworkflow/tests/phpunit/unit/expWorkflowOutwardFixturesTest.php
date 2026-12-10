<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestmailoutwardaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestchanneloutwardaction.php';

class expWorkflowOutwardFixturesTest extends TestCase
{
    protected function setUp(): void
    {
        expWorkflowTestMailOutwardAction::$deliveries = array();
        expWorkflowTestChannelOutwardAction::$deliveries = array();
        expWorkflowTestChannelOutwardAction::$refuse = array();
    }

    public function testModeValues(): void
    {
        self::assertSame( 'live', expWorkflowDeliveryMode::live()->value() );
        self::assertSame( 'test', expWorkflowDeliveryMode::test()->value() );
        self::assertTrue( expWorkflowDeliveryMode::live()->isLive() );
        self::assertTrue( expWorkflowDeliveryMode::test()->isTest() );
        self::assertFalse( expWorkflowDeliveryMode::test()->isLive() );
    }

    public function testResultOutcomes(): void
    {
        $ok = expWorkflowDeliveryResult::delivered();
        self::assertTrue( $ok->isDelivered() );
        self::assertSame( '', $ok->message() );
        $bad = expWorkflowDeliveryResult::failed( 'nope' );
        self::assertFalse( $bad->isDelivered() );
        self::assertSame( 'nope', $bad->message() );
    }

    public function testMailActionLiveAndTest(): void
    {
        $action = new expWorkflowTestMailOutwardAction();
        $instance = new expWorkflowInstance();
        self::assertSame( array( 'user:4', 'user:9' ), $action->recipients( $instance, array( 'users' => array( 4, 9 ) ) ) );
        self::assertTrue( $action->sendsMail() );
        self::assertFalse( $action->repeatSafe() );
        self::assertTrue( $action->deliver( $instance, array(), 'user:4', expWorkflowDeliveryMode::live() )->isDelivered() );
        $action->deliver( $instance, array(), 'user:9', expWorkflowDeliveryMode::test() );
        self::assertSame( array( array( 'user:4', 'live' ), array( 'user:9', 'test' ) ), expWorkflowTestMailOutwardAction::$deliveries );
        self::assertSame( 'user:4', $action->preview( $instance, array(), 'user:4' )['to'] );
    }

    public function testChannelActionRefusal(): void
    {
        $action = new expWorkflowTestChannelOutwardAction();
        $instance = new expWorkflowInstance();
        self::assertSame( array( 'channel:a', 'channel:b' ), $action->recipients( $instance, array( 'channels' => array( 'a', 'b' ) ) ) );
        self::assertTrue( $action->repeatSafe() );
        self::assertFalse( $action->sendsMail() );
        expWorkflowTestChannelOutwardAction::$refuse = array( 'b' );
        self::assertTrue( $action->deliver( $instance, array(), 'channel:a', expWorkflowDeliveryMode::test() )->isDelivered() );
        $result = $action->deliver( $instance, array(), 'channel:b', expWorkflowDeliveryMode::live() );
        self::assertFalse( $result->isDelivered() );
        self::assertSame( 'channel refused', $result->message() );
        self::assertSame( 'test', expWorkflowTestChannelOutwardAction::$deliveries[0][1] );
    }
}
