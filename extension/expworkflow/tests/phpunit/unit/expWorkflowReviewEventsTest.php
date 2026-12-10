<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** Stage effects whose events go through the real planner onto the queue fake. */
class expWorkflowReviewEventsEffects extends expWorkflowRecordingStageEffects
{
    public $queue;
    public $registry;

    public function __construct()
    {
        $this->queue = new expWorkflowArrayQueue();
        $this->registry = new expWorkflowActionRegistry( array( 'notify' ), array( 'notify' => 'expWorkflowNotifyAction' ) );
    }

    public function runActions( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, array $context = array() )
    {
        parent::runActions( $instance, $definition, $stage, $context );
        ( new expWorkflowActionPlanner( $this->queue, $this->registry, 1 ) )->enqueue( $instance, $stage, $context );
    }

    public function raiseEvent( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, $event, array $context )
    {
        parent::raiseEvent( $instance, $definition, $stage, $event, $context );
        ( new expWorkflowActionPlanner( $this->queue, $this->registry, 1 ) )->enqueueEvent( $instance, $stage, $event, $context );
    }
}

class expWorkflowReviewEventsTest extends TestCase
{
    private $repo;
    private $effects;
    private $engine;
    private $def;
    private $nextObject = 6;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->effects = new expWorkflowReviewEventsEffects();
        $this->engine = new expWorkflowEngine( $this->repo, $this->effects );
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'waiting', 'on_enter' => array(
                    array( 'action' => 'notify', 'to' => array( 'assignees' ), 'on' => array( 'enter' ) ),
                    array( 'action' => 'notify', 'to' => array( 'author' ), 'on' => array( 'vote' ) ),
                    array( 'action' => 'notify', 'to' => array( 'author' ), 'on' => array( 'comment' ) ),
                    array( 'action' => 'notify', 'to' => array( 'owner' ), 'on' => array( 'transition' ) ),
                ) ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'quorum' => array( 'min' => 2 ) ),
            ),
        ) );
    }

    private function instance( $stage = 'review' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->objectId = ++$this->nextObject;
        $i->version = 1;
        $i->stage = $stage;
        $i->modified = 1000;
        $i->entered = 1000;
        return $this->repo->insert( $i );
    }

    private function opts( $user, $now, array $extra = array() ): array
    {
        return $extra + array( 'userId' => $user, 'access' => array( 'accessWord' => 'yes' ), 'facts' => array( 'workflow' => 'news' ),
            'userRoleIds' => array(), 'now' => $now );
    }

    /** @return array[] payloads of the queued jobs */
    private function jobs(): array
    {
        return array_values( array_map( static function ( $j ) { return $j['payload']; }, $this->effects->queue->jobs ) );
    }

    public function testVoteEnqueuesOnlyVoteNotifyWithEventData(): void
    {
        $i = $this->instance();
        $r = $this->engine->fire( $i, $this->def, 'approve', 'person', $this->opts( 5, 2000, array( 'comment' => 'ok' ) ) );
        $this->assertSame( 'voted', $r->outcome );
        $jobs = $this->jobs();
        $this->assertCount( 1, $jobs );
        $p = $jobs[0]['params'];
        $this->assertSame( array( 'notify', 'vote', array( 'author' ), 5, 'approve', 1, 2, 'ok' ),
            array( $jobs[0]['action'], $p['event'], $p['to'], $p['user'], $p['transition'], $p['votes'], $p['needed'], $p['comment'] ) );
        $key = array_values( $this->effects->queue->jobs )[0]['options']['idempotency_key'];
        $this->assertMatchesRegularExpression( '/^expwf:' . preg_quote( $i->uuid, '/' ) . ':\d+:1$/', $key );
    }

    public function testCommentEnqueuesOnlyCommentNotify(): void
    {
        $i = $this->instance();
        $r = $this->engine->comment( $i, $this->def, 6, ' looks fine ', $this->opts( 6, 2000, array( 'participants' => array( 6 ) ) ) );
        $this->assertTrue( $r->ok );
        $jobs = $this->jobs();
        $this->assertCount( 1, $jobs );
        $p = $jobs[0]['params'];
        $this->assertSame( array( 'comment', 6, 'looks fine' ), array( $p['event'], $p['user'], $p['comment'] ) );
        $this->assertSame( array( 'author' ), $p['to'] );
        $h = $this->repo->history( $i->id );
        $last = end( $h );
        $this->assertSame( array( 'comment', 'review', 'review', '', 'looks fine' ), array( $last->kind, $last->fromStage, $last->toStage, $last->transition, $last->note ) );
    }

    public function testEmptyCommentIsRefused(): void
    {
        $i = $this->instance();
        foreach ( array( '', "  \n " ) as $text )
        {
            $r = $this->engine->comment( $i, $this->def, 6, $text, $this->opts( 6, 2000, array( 'participants' => array( 6 ) ) ) );
            $this->assertFalse( $r->ok );
            $this->assertSame( 'comment_empty', $r->reason );
        }
        $this->assertSame( array(), $this->jobs() );
    }

    public function testCommentNeedsWaitingStageAndParticipant(): void
    {
        $r = $this->engine->comment( $this->instance( 'draft' ), $this->def, 6, 'x', $this->opts( 6, 2000, array( 'participants' => array( 6 ) ) ) );
        $this->assertSame( 'wrong_stage', $r->reason );
        $r = $this->engine->comment( $this->instance(), $this->def, 6, 'x', $this->opts( 6, 2000, array( 'participants' => array( 9 ) ) ) );
        $this->assertSame( 'permission', $r->reason );
    }

    public function testRepeatedEventWithTheSameHistoryEntryEnqueuesOnce(): void
    {
        $i = $this->instance();
        $this->engine->comment( $i, $this->def, 6, 'x', $this->opts( 6, 2000, array( 'participants' => array( 6 ) ) ) );
        $h = $this->repo->history( $i->id );
        $entry = end( $h );
        $context = array( 'historyId' => (int) $entry->id, 'userId' => 6, 'comment' => 'x' );
        ( new expWorkflowActionPlanner( $this->effects->queue, $this->effects->registry, 1 ) )
            ->enqueueEvent( $i, $this->def->stage( 'review' ), 'comment', $context );
        $this->assertCount( 1, $this->jobs() );
    }

    public function testEntryPlansOnlyEnterNotifies(): void
    {
        $i = $this->instance( 'draft' );
        $this->engine->fire( $i, $this->def, 'submit', 'person', $this->opts( 4, 1500 ) );
        $jobs = $this->jobs();
        $this->assertCount( 1, $jobs );
        $this->assertSame( array( 'assignees' ), $jobs[0]['params']['to'] );
    }

    public function testLeavingTheStageRaisesTransitionEvent(): void
    {
        $i = $this->instance();
        $this->engine->fire( $i, $this->def, 'approve', 'person', $this->opts( 5, 2000 ) );
        $this->engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person', $this->opts( 6, 2001 ) );
        $events = array();
        foreach ( $this->jobs() as $j )
            $events[] = $j['params']['event'];
        $this->assertSame( array( 'vote', 'vote', 'transition' ), $events );
    }

    public function testPlannerSkipsTransitionNotifyWithoutTransitionAndKeepsDefaultOnEnter(): void
    {
        $planner = new expWorkflowActionPlanner( $this->effects->queue, $this->effects->registry, 1 );
        $i = $this->instance();
        $stage = array( 'id' => 'review', 'on_enter' => array( array( 'action' => 'notify', 'to' => array( 'author' ) ) ) );
        $transition = array( 'actions' => array(
            array( 'action' => 'notify', 'to' => array( 'author' ), 'on' => array( 'vote' ) ),
            array( 'action' => 'notify', 'to' => array( 'owner' ) ) ) );
        $plan = $planner->plan( $i, $stage, array( 'transition' => $transition, 'historyId' => 3 ) );
        $this->assertSame( array( array( 'owner' ), array( 'author' ) ), array_map( static function ( $p ) { return $p['params']['to']; }, $plan ) );
    }

    public function testEventKeysAndStageInData(): void
    {
        $planner = new expWorkflowActionPlanner( $this->effects->queue, $this->effects->registry, 1 );
        $i = $this->instance();
        $stage = $this->def->stage( 'review' );
        $from = $planner->planEvent( $i, $stage, 'transition', array( 'historyId' => 4, 'userId' => 5, 'transition' => 'approve' ) );
        $this->assertSame( 'expwf:' . $i->uuid . ':4:from3', $from[0]['key'] );
        $this->assertSame( 'review', $from[0]['params']['stage'] );
        $enter = $planner->plan( $i, array( 'id' => 'x', 'on_enter' => array( 1 => 1, array( 'action' => 'notify', 'to' => array( 'author' ) ) ) ), array( 'historyId' => 4 ) );
        $this->assertNotSame( $from[0]['key'], $enter[0]['key'] );
        $vote = $planner->planEvent( $i, $stage, 'vote', array( 'historyId' => 4, 'userId' => 5 ) );
        $this->assertSame( 'review', $vote[0]['params']['stage'] );
    }

    public function testCommentErrorMapping(): void
    {
        $repo = $this->repo;
        $def = $this->def;
        $actions = new expWorkflowRuntimeActions( $this->engine, $repo, static function () use ( $def ) { return $def; }, static function ( $k ) { return 'T:' . $k; } );
        $i = $this->instance();
        $this->assertSame( 'T:The comment is empty.', $actions->comment( $i->uuid, 'review', ' ', 6, array( 6 ) )['error'] );
        $this->assertSame( 'T:You may not comment here.', $actions->comment( $i->uuid, 'review', 'x', 6, array( 9 ) )['error'] );
        $this->assertSame( 'T:' . expWorkflowRuntimeActions::errorKey( 'stale' ), $actions->comment( $i->uuid, 'draft', 'x', 6, array( 6 ) )['error'] );
        $this->assertTrue( $actions->comment( $i->uuid, 'review', 'x', 6, array( 6 ) )['ok'] );
    }
}
