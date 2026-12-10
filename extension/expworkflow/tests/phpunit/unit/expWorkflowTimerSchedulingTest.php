<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowTimerSchedulingTest extends TestCase
{
    const ENTERED = 1800000000;

    /** @var expWorkflowArrayQueue */
    private $queue;
    /** @var array id => row */
    private $rows = array();
    /** @var array attribute => value */
    private $attributes = array();

    protected function setUp(): void
    {
        $this->queue = new expWorkflowArrayQueue();
        $this->rows = array();
        $this->attributes = array();
    }

    private function planner(): expWorkflowTimerPlanner
    {
        return new expWorkflowTimerPlanner( $this->queue, 14,
            function ( $i, $attribute ) { return $this->attributes[$attribute] ?? null; },
            function ( $i, $transition, $due, $kind ) {
                $id = count( $this->rows ) + 1;
                $this->rows[$id] = array( 'transition' => $transition, 'due' => $due, 'kind' => $kind, 'job' => '' );
                return $id;
            },
            function ( $id, $uuid ) { $this->rows[$id]['job'] = $uuid; } );
    }

    private function instance(): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->id = 5;
        $i->uuid = 'u1';
        $i->entered = self::ENTERED;
        return $i;
    }

    private function timer( array $at, $id = 'go_live' ): array
    {
        return array( array( 'id' => $id, 'from' => 'approved', 'to' => 'live', 'by' => 'timer', 'at' => $at ),
                      array( 'id' => 'p', 'from' => 'approved', 'to' => 'x', 'by' => 'person' ),
                      array( 'id' => 'other', 'from' => 'elsewhere', 'to' => 'x', 'by' => 'timer', 'at' => array( 'after' => 'P1D' ) ) );
    }

    public function testPublishDateSet(): void
    {
        $this->attributes['publish_date'] = 1805000000;
        $ids = $this->planner()->schedule( $this->instance(), $this->timer( array( 'attribute' => 'publish_date' ) ), 'approved' );
        self::assertSame( array( 1 ), $ids );
        self::assertSame( array( 'transition' => 'go_live', 'due' => 1805000000, 'kind' => 'fire', 'job' => '00000000-0000-4000-8000-000000000001' ), $this->rows[1] );
        $job = reset( $this->queue->jobs );
        self::assertSame( 'expworkflow.timer', $job['type'] );
        self::assertSame( array( 'instance' => 'u1', 'timer' => 1 ), $job['payload'] );
        self::assertSame( 1805000000, $job['options']['not_before'] );
        self::assertSame( 'expwf:timer:1', $job['options']['idempotency_key'] );
        self::assertSame( 14, $job['options']['user_id'] );
    }

    public function testEmptyDateWithFallbackNowIsDueAtEntry(): void
    {
        $this->attributes['publish_date'] = 0;
        $this->planner()->schedule( $this->instance(), $this->timer( array( 'attribute' => 'publish_date', 'fallback' => 'now' ) ), 'approved' );
        self::assertSame( self::ENTERED, $this->rows[1]['due'] );
        self::assertSame( self::ENTERED, reset( $this->queue->jobs )['options']['not_before'] );
    }

    public function testFallbackNeverSchedulesNothing(): void
    {
        $this->attributes['publish_date'] = 0;
        foreach ( array( array( 'attribute' => 'publish_date' ), array( 'attribute' => 'publish_date', 'fallback' => 'never' ) ) as $at )
            self::assertSame( array(), $this->planner()->schedule( $this->instance(), $this->timer( $at ), 'approved' ) );
        self::assertSame( array(), $this->rows );
        self::assertSame( array(), $this->queue->jobs );
    }

    public function testAfterCountsFromEntryTime(): void
    {
        $this->planner()->schedule( $this->instance(), $this->timer( array( 'after' => 'P7D' ) ), 'approved' );
        self::assertSame( self::ENTERED + 7 * 86400, $this->rows[1]['due'] );
    }

    public function testMissingAttributeBehavesAsFallback(): void
    {
        $now = array( 'attribute' => 'gone', 'fallback' => 'now' );
        $this->planner()->schedule( $this->instance(), $this->timer( $now ), 'approved' );
        self::assertSame( self::ENTERED, $this->rows[1]['due'] );
        self::assertCount( 1, $this->queue->jobs );
        $this->planner()->schedule( $this->instance(), $this->timer( array( 'attribute' => 'gone' ) ), 'approved' );
        self::assertCount( 1, $this->rows );
    }

    public function testInvalidAttributeValueIsEmpty(): void
    {
        foreach ( array( 'soon', -5, '12x', array( 1 ) ) as $bad )
        {
            $this->attributes['d'] = $bad;
            self::assertNull( $this->planner()->due( $this->instance(), array( 'at' => array( 'attribute' => 'd' ) ) ) );
            self::assertSame( self::ENTERED, $this->planner()->due( $this->instance(), array( 'at' => array( 'attribute' => 'd', 'fallback' => 'now' ) ) ) );
        }
    }

    public function testSecondEntryGetsNewRowAndJob(): void
    {
        $planner = $this->planner();
        $planner->schedule( $this->instance(), $this->timer( array( 'after' => 'PT1H' ) ), 'approved' );
        $planner->schedule( $this->instance(), $this->timer( array( 'after' => 'PT1H' ) ), 'approved' );
        self::assertCount( 2, $this->rows );
        self::assertCount( 2, $this->queue->jobs );
    }

    private function withRemind( array $transitions, $before ): array
    {
        $transitions[0]['remind'] = array( 'before' => $before, 'to' => 'owner' );
        return $transitions;
    }

    public function testTwoDaysBeforeExpiry(): void
    {
        $this->attributes['expires'] = 1805000000;
        $transitions = $this->withRemind( $this->timer( array( 'attribute' => 'expires' ) ), 'P2D' );
        $planner = $this->planner();
        self::assertSame( array( 1, 2 ), $planner->schedule( $this->instance(), $transitions, 'approved' ) );
        self::assertSame( 'remind', $this->rows[2]['kind'] );
        self::assertSame( 1805000000 - 2 * 86400, $this->rows[2]['due'] );
        $jobs = array_values( $this->queue->jobs );
        self::assertSame( 'expwf:timer:2', $jobs[1]['options']['idempotency_key'] );
        self::assertSame( 1805000000 - 2 * 86400, $jobs[1]['options']['not_before'] );

        $planner->runReminder( $this->instance(), $transitions[0], 1805000000, 2 );
        $job = end( $this->queue->jobs );
        self::assertSame( 'expworkflow.action', $job['type'] );
        self::assertSame( 'notify', $job['payload']['action'] );
        self::assertSame( array( 'to' => 'owner', 'on' => 'remind', 'transition' => 'go_live', 'due' => 1805000000 ), $job['payload']['params'] );
        self::assertSame( 14, $job['options']['user_id'] );
        self::assertSame( 'expwf:remind:2', $job['options']['idempotency_key'] );
    }

    public function testPastReminderDueBecomesNow(): void
    {
        $this->attributes['expires'] = self::ENTERED + 86400;
        $this->planner()->schedule( $this->instance(), $this->withRemind( $this->timer( array( 'attribute' => 'expires' ) ), 'P2D' ), 'approved' );
        self::assertSame( self::ENTERED, $this->rows[2]['due'] );
    }

    public function testNoFireDueMeansNoReminder(): void
    {
        $this->planner()->schedule( $this->instance(), $this->withRemind( $this->timer( array( 'attribute' => 'expires' ) ), 'P2D' ), 'approved' );
        self::assertSame( array(), $this->rows );
    }
}
