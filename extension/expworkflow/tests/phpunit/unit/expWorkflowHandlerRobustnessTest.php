<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';

/**
 * Timer and watcher under a concurrent change of the instance, and the lock order of the timer transaction.
 * D:fix-workflow-runtime-robustness/1, /12
 */
class expWorkflowHandlerRobustnessTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowArrayQueue */
    private $queue;
    /** @var expWorkflowDefinition */
    private $def;

    protected function setUp(): void
    {
        // Every move loses its compare-and-set while $losses > 0, as when a vote commits first and bumps modified.
        $this->repo = new class extends expWorkflowArrayInstanceRepository {
            public $losses = 0;
            public $log = array();
            public function compareAndSet( expWorkflowInstance $instance, $toStage, $token, $now = null, $newStatus = '', $keepEntered = false )
            {
                $this->log[] = 'compareAndSet';
                if ( !$keepEntered && $this->losses > 0 )
                {
                    $this->losses--;
                    $this->instances[$instance->id]->modified++;
                    return false;
                }
                return parent::compareAndSet( $instance, $toStage, $token, $now, $newStatus, $keepEntered );
            }
            public function lockInstance( $instanceId )
            {
                $this->log[] = 'lockInstance';
                parent::lockInstance( $instanceId );
            }
            public function detachTimerJob( $rowId )
            {
                $this->log[] = 'detachTimerJob';
                parent::detachTimerJob( $rowId );
            }
        };
        $this->queue = new expWorkflowArrayQueue();
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'review',
            'stages' => array( array( 'id' => 'review', 'kind' => 'waiting' ), array( 'id' => 'escalated', 'kind' => 'waiting' ),
                               array( 'id' => 'scan', 'kind' => 'waiting' ), array( 'id' => 'draft', 'kind' => 'draft' ) ),
            'transitions' => array(
                array( 'id' => 'escalate', 'from' => 'review', 'to' => 'escalated', 'by' => 'timer', 'at' => array( 'after' => 'P3D' ) ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
                array( 'id' => 'scan_ok', 'from' => 'scan', 'to' => 'review', 'by' => 'job', 'on' => 'done' ),
                array( 'id' => 'scan_bad', 'from' => 'scan', 'to' => 'draft', 'by' => 'job', 'on' => 'failed' ),
            ) ) );
    }

    private function instance( $stage, $waitJob = '' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u1';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = $stage;
        $i->waitJob = $waitJob;
        $i->modified = 1000;
        $i->entered = 1000;
        return $this->repo->insert( $i );
    }

    private function timerHandler(): expWorkflowTimerHandler
    {
        $def = $this->def;
        return new expWorkflowTimerHandler( $this->repo, $this->queue, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function () use ( $def ) { return $def; }, 14 );
    }

    private function watchHandler(): expWorkflowWatchHandler
    {
        $def = $this->def;
        return new expWorkflowWatchHandler( $this->repo, $this->queue, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function () use ( $def ) { return $def; }, 14, 45 );
    }

    /** Scenario: Vote and timer at the same moment. */
    public function testATimerThatLosesToAConcurrentChangeTriesAgain(): void
    {
        $i = $this->instance( 'review' );
        $row = $this->repo->addTimer( $i->id, 'escalate', 'pending', 5000 );
        $this->repo->setTimerJob( $row, 'timer-job' );
        $this->repo->losses = 1;
        $result = $this->timerHandler()->execute( array( 'instance' => 'u1', 'timer' => $row ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'escalated', $this->repo->load( $i->id )->stage );
        self::assertSame( 'fired', $this->repo->timerRow( $row )['state'] );
    }

    public function testATimerThatKeepsLosingIsRetriedByTheQueueWithItsRowUntouched(): void
    {
        $i = $this->instance( 'review' );
        $row = $this->repo->addTimer( $i->id, 'escalate', 'pending', 5000 );
        $this->repo->setTimerJob( $row, 'timer-job' );
        $this->repo->losses = 10;
        $result = $this->timerHandler()->execute( array( 'instance' => 'u1', 'timer' => $row ) );
        self::assertSame( expQueueResult::RETRY, $result->outcome );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
        self::assertSame( 'pending', $this->repo->timerRow( $row )['state'] );
        self::assertSame( 'timer-job', $this->repo->timerRow( $row )['job_uuid'] );
    }

    /** Scenario: Timer of a stage already left. */
    public function testATimerOfAStageLeftEndsWithoutFiring(): void
    {
        $i = $this->instance( 'review' );
        $row = $this->repo->addTimer( $i->id, 'escalate', 'pending', 5000 );
        $engine = new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() );
        self::assertTrue( $engine->fire( $this->repo->load( $i->id ), $this->def, 'approve', 'person',
            array( 'userId' => 5, 'access' => array( 'accessWord' => 'yes' ), 'facts' => array(), 'userRoleIds' => array() ) )->ok );
        $result = $this->timerHandler()->execute( array( 'instance' => 'u1', 'timer' => $row ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'draft', $this->repo->load( $i->id )->stage );
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
    }

    public function testTheTimerTransactionLocksTheInstanceBeforeItsTimerRow(): void
    {
        $i = $this->instance( 'review' );
        $row = $this->repo->addTimer( $i->id, 'escalate', 'pending', 5000 );
        $this->timerHandler()->execute( array( 'instance' => 'u1', 'timer' => $row ) );
        $order = array_values( array_intersect( $this->repo->log, array( 'lockInstance', 'detachTimerJob' ) ) );
        self::assertSame( array( 'lockInstance', 'detachTimerJob' ), array_slice( $order, 0, 2 ) );
    }

    public function testAWatcherThatLosesToAConcurrentChangeTriesAgain(): void
    {
        $job = $this->queue->enqueue( 'expworkflow.action', array() );
        $this->queue->setState( $job, 'done' );
        $i = $this->instance( 'scan', $job );
        $this->repo->losses = 2;
        $result = $this->watchHandler()->execute( array( 'instance' => 'u1', 'job' => $job ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'review', $this->repo->load( $i->id )->stage );
    }

    public function testAWatcherThatKeepsLosingKeepsTheWait(): void
    {
        $job = $this->queue->enqueue( 'expworkflow.action', array() );
        $this->queue->setState( $job, 'done' );
        $i = $this->instance( 'scan', $job );
        $this->repo->losses = 10;
        $result = $this->watchHandler()->execute( array( 'instance' => 'u1', 'job' => $job ) );
        self::assertSame( expQueueResult::RETRY, $result->outcome );
        self::assertSame( $job, $this->repo->load( $i->id )->waitJob );
        self::assertSame( 'scan', $this->repo->load( $i->id )->stage );
    }
}
