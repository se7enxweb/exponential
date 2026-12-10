<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';

require_once dirname( __DIR__ ) . '/fixtures/expworkflowtesthideaction.php';

class expWorkflowTimerHandlerTest extends TestCase
{
    private $repo;
    private $queue;
    private $fx;
    private $instance;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->queue = new expWorkflowArrayQueue();
        $this->fx = new expWorkflowRecordingStageEffects();
        $i = new expWorkflowInstance();
        $i->uuid = 'u1';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'published';
        $i->modified = 1000;
        $i->entered = 1000;
        $this->instance = $this->repo->insert( $i );
    }

    private function handler(): expWorkflowTimerHandler
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'published',
            'stages' => array( array( 'id' => 'published', 'kind' => 'waiting' ), array( 'id' => 'expired', 'kind' => 'final', 'on_enter' => array( array( 'action' => 'hide' ) ) ) ),
            'transitions' => array(
                array( 'id' => 'expire', 'from' => 'published', 'to' => 'expired', 'by' => 'timer',
                       'at' => array( 'attribute' => 'expiry' ), 'remind' => array( 'before' => 'P2D', 'to' => 'owner' ) ),
            ) ) );
        $planner = new expWorkflowActionPlanner( $this->queue,
            new expWorkflowActionRegistry( array( 'hide' ), array( 'hide' => 'expWorkflowTestHideAction' ) ), 14, static function () {} );
        $fx = new class( $planner ) extends expWorkflowRecordingStageEffects
        {
            private $planner;
            public function __construct( $planner ) { $this->planner = $planner; }
            public function runActions( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, array $context = array() )
            {
                parent::runActions( $instance, $definition, $stage, $context );
                $this->planner->enqueue( $instance, $stage, $context );
            }
        };
        return new expWorkflowTimerHandler( $this->repo, $this->queue, new expWorkflowEngine( $this->repo, $fx ),
            static function () use ( $def ) { return $def; }, 14 );
    }

    private function payload( int $row ): array
    {
        return array( 'instance' => 'u1', 'timer' => $row );
    }

    public function testExpiryFiresAndEndsTheRow(): void
    {
        $row = $this->repo->addTimer( $this->instance->id, 'expire', 'pending', 5000 );
        $result = $this->handler()->execute( $this->payload( $row ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'expired', $this->repo->loadByUuid( 'u1' )->stage );
        self::assertSame( 'fired', $this->repo->timerRow( $row )['state'] );
        self::assertSame( '', $this->repo->timerRow( $row )['job_uuid'] );
        $history = $this->repo->history( $this->instance->id );
        self::assertSame( 'timer', end( $history )->firedBy );
        $jobs = array_values( $this->queue->jobs );
        self::assertCount( 1, $jobs );
        self::assertSame( 'hide', $jobs[0]['payload']['action'] );
        self::assertSame( 14, $jobs[0]['options']['user_id'] );
    }

    public function testCancelledRowDoesNothing(): void
    {
        $row = $this->repo->addTimer( $this->instance->id, 'expire', 'cancelled', 5000 );
        $this->handler()->execute( $this->payload( $row ) );
        self::assertSame( 'published', $this->repo->loadByUuid( 'u1' )->stage );
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
    }

    public function testMissingRowDoesNothing(): void
    {
        $result = $this->handler()->execute( $this->payload( 99 ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'published', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testInstanceInAnotherStageDoesNothing(): void
    {
        $row = $this->repo->addTimer( $this->instance->id, 'expire', 'pending', 5000 );
        $handler = $this->handler();
        $this->repo->compareAndSet( $this->repo->loadByUuid( 'u1' ), 'expired', str_repeat( 'c', 32 ), 4000 );
        $result = $handler->execute( $this->payload( $row ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
        self::assertSame( 'expired', $this->repo->loadByUuid( 'u1' )->stage );
        // A second run (the sweep) finds nothing to do.
        self::assertSame( 'timer not pending', $handler->execute( $this->payload( $row ) )->message );
    }

    public function testMissingDefinitionCancelsTheRowSoTheSweepSkipsIt(): void
    {
        $row = $this->repo->addTimer( $this->instance->id, 'expire', 'pending', 5000 );
        $handler = new expWorkflowTimerHandler( $this->repo, $this->queue, null, static function () { return null; }, 14 );
        self::assertSame( expQueueResult::FAIL, $handler->execute( $this->payload( $row ) )->outcome );
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
        self::assertSame( array(), $this->repo->pendingTimers( 9000 ) );
        self::assertSame( 'timer not pending', $handler->execute( $this->payload( $row ) )->message );
    }

    public function testReminderEnqueuesNotifyAndKeepsTheStage(): void
    {
        $this->repo->addTimer( $this->instance->id, 'expire', 'pending', 5000 );
        $row = $this->repo->addTimer( $this->instance->id, 'expire', 'pending', 5000 - 172800, 'remind' );
        $this->handler()->execute( $this->payload( $row ) );
        self::assertSame( 'published', $this->repo->loadByUuid( 'u1' )->stage );
        self::assertSame( 'fired', $this->repo->timerRow( $row )['state'] );
        $jobs = array_values( $this->queue->jobs );
        self::assertCount( 1, $jobs );
        self::assertSame( 'notify', $jobs[0]['payload']['action'] );
        self::assertSame( array( 'to' => 'owner', 'on' => 'remind', 'transition' => 'expire', 'due' => 5000 ), $jobs[0]['payload']['params'] );
    }
}
