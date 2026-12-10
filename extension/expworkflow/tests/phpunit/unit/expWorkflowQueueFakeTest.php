<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowQueueFakeTest extends TestCase
{
    public function testEnqueueReturnsAUuid(): void
    {
        $q = new expWorkflowArrayQueue();
        $uuid = $q->enqueue( 'expworkflow.action', array( 'a' => 1 ) );
        self::assertMatchesRegularExpression( '/^[0-9a-f-]{36}$/', $uuid );
        self::assertSame( 'queued', $q->state( $uuid ) );
        self::assertSame( array( 'a' => 1 ), $q->jobs[$uuid]['payload'] );
    }

    public function testTakenKeyReturnsTheFirstUuid(): void
    {
        $q = new expWorkflowArrayQueue();
        $first = $q->enqueue( 't', array(), array( 'idempotency_key' => 'k' ) );
        self::assertSame( $first, $q->enqueue( 't', array( 'x' => 1 ), array( 'idempotency_key' => 'k' ) ) );
        self::assertNotSame( $first, $q->enqueue( 'other', array(), array( 'idempotency_key' => 'k' ) ) );
        self::assertNotSame( $first, $q->enqueue( 't', array(), array( 'idempotency_key' => 'k2' ) ) );
        self::assertCount( 3, $q->jobs );
    }

    public function testStateOfAnUnknownJobIsNull(): void
    {
        self::assertNull( ( new expWorkflowArrayQueue() )->state( 'nope' ) );
    }

    public function testCancelEndsAWaitingJobButNotAFinishedOne(): void
    {
        $q = new expWorkflowArrayQueue();
        $a = $q->enqueue( 't' );
        $b = $q->enqueue( 't' );
        $q->setState( $b, 'done' );
        $q->cancel( $a );
        $q->cancel( $b );
        $q->cancel( 'unknown' );
        self::assertSame( 'cancelled', $q->state( $a ) );
        self::assertSame( 'done', $q->state( $b ) );
    }

    public function testAvailableFollowsTheSwitch(): void
    {
        $q = new expWorkflowArrayQueue();
        self::assertTrue( $q->available() );
        $q->available = false;
        self::assertFalse( $q->available() );
    }

    public function testDeadCountCountsOnlyDeadJobsOfTheType(): void
    {
        $q = new expWorkflowArrayQueue();
        $a = $q->enqueue( 'expworkflow.action' );
        $b = $q->enqueue( 'expworkflow.action' );
        $c = $q->enqueue( 'expworkflow.watch' );
        $q->setState( $a, 'dead' );
        $q->setState( $c, 'dead' );
        self::assertSame( 1, $q->deadCount( 'expworkflow.action' ) );
        self::assertSame( 1, $q->deadCount( 'expworkflow.watch' ) );
        self::assertSame( 0, $q->deadCount( 'expworkflow.timer' ) );
        $q->setState( $b, 'dead' );
        self::assertSame( 2, $q->deadCount( 'expworkflow.action' ) );
    }
}
