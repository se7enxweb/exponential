<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';

class expWorkflowWatchHandlerTest extends TestCase
{
    private $repo;
    private $queue;
    private $fx;
    private $instance;
    private $job;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->queue = new expWorkflowArrayQueue();
        $this->fx = new expWorkflowRecordingStageEffects();
        $this->job = $this->queue->enqueue( 'expworkflow.action', array() );
        $i = new expWorkflowInstance();
        $i->uuid = 'u1';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'scan';
        $i->waitJob = $this->job;
        $i->modified = 1000;
        $i->entered = 1000;
        $this->instance = $this->repo->insert( $i );
    }

    private function handler(): expWorkflowWatchHandler
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'scan',
            'stages' => array( array( 'id' => 'scan', 'kind' => 'waiting' ), array( 'id' => 'review', 'kind' => 'review' ),
                               array( 'id' => 'draft', 'kind' => 'draft' ) ),
            'transitions' => array(
                array( 'id' => 'scan_ok', 'from' => 'scan', 'to' => 'review', 'by' => 'job', 'on' => 'done' ),
                array( 'id' => 'scan_bad', 'from' => 'scan', 'to' => 'draft', 'by' => 'job', 'on' => 'failed' ),
            ) ) );
        return new expWorkflowWatchHandler( $this->repo, $this->queue, new expWorkflowEngine( $this->repo, $this->fx ),
            static function () use ( $def ) { return $def; }, 14, 45 );
    }

    private function payload( ?string $job = null ): array
    {
        return array( 'instance' => 'u1', 'job' => $job ?? $this->job );
    }

    public function testDraftWrittenFiresDone(): void
    {
        $this->queue->setState( $this->job, 'done' );
        $result = $this->handler()->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'review', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testDeadJobFiresFailed(): void
    {
        $this->queue->setState( $this->job, 'dead' );
        $this->handler()->execute( $this->payload() );
        self::assertSame( 'draft', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testCancelledJobFiresFailed(): void
    {
        $this->queue->cancel( $this->job );
        $result = $this->handler()->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'draft', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testRunningJobDefersByWatchInterval(): void
    {
        $this->queue->setState( $this->job, 'running' );
        $result = $this->handler()->execute( $this->payload() );
        self::assertSame( expQueueResult::DEFER, $result->outcome );
        self::assertSame( 45, $result->seconds );
        self::assertSame( 'scan', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testMissingJobFiresFailed(): void
    {
        $this->instance->waitJob = 'gone-job';
        $this->repo->save( $this->instance );
        $this->handler()->execute( $this->payload( 'gone-job' ) );
        self::assertSame( 'draft', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testFollowedJobDoneFiresDone(): void
    {
        $next = $this->queue->enqueue( 'expai.request', array() );
        $this->queue->setState( $this->job, 'done' );
        $this->queue->setResult( $this->job, array( 'follow' => $next ) );
        $this->queue->setState( $next, 'done' );
        $this->handler()->execute( $this->payload() );
        self::assertSame( 'review', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testFollowedJobDeadFiresFailed(): void
    {
        $next = $this->queue->enqueue( 'expai.request', array() );
        $this->queue->setState( $this->job, 'done' );
        $this->queue->setResult( $this->job, array( 'follow' => $next ) );
        $this->queue->setState( $next, 'dead' );
        $this->handler()->execute( $this->payload() );
        self::assertSame( 'draft', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testSixthHopFiresFailed(): void
    {
        $uuids = array( $this->job );
        for ( $i = 0; $i < 6; $i++ )
            $uuids[] = $this->queue->enqueue( 'expai.request', array() );
        // job -> 1 -> 2 -> 3 -> 4 -> 5 -> 6: the sixth hop is refused although job 6 is done
        for ( $i = 0; $i < 6; $i++ )
        {
            $this->queue->setState( $uuids[$i], 'done' );
            $this->queue->setResult( $uuids[$i], array( 'follow' => $uuids[$i + 1] ) );
        }
        $this->queue->setState( $uuids[6], 'done' );
        $this->handler()->execute( $this->payload() );
        self::assertSame( 'draft', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testFifthHopStillFollows(): void
    {
        $uuids = array( $this->job );
        for ( $i = 0; $i < 5; $i++ )
            $uuids[] = $this->queue->enqueue( 'expai.request', array() );
        for ( $i = 0; $i < 5; $i++ )
        {
            $this->queue->setState( $uuids[$i], 'done' );
            $this->queue->setResult( $uuids[$i], array( 'follow' => $uuids[$i + 1] ) );
        }
        $this->queue->setState( $uuids[5], 'done' );
        $this->handler()->execute( $this->payload() );
        self::assertSame( 'review', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testInstanceMovedOnEndsDoneWithoutFire(): void
    {
        $this->queue->setState( $this->job, 'done' );
        $this->instance->waitJob = '';
        $this->repo->save( $this->instance );
        $result = $this->handler()->execute( $this->payload() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'instance moved on', $result->message );
        self::assertSame( 'scan', $this->repo->loadByUuid( 'u1' )->stage );
    }

    public function testMissingDefinitionClearsTheWait(): void
    {
        $this->queue->setState( $this->job, 'done' );
        $handler = new expWorkflowWatchHandler( $this->repo, $this->queue, null, static function () { return null; }, 14, 45 );
        self::assertSame( expQueueResult::FAIL, $handler->execute( $this->payload() )->outcome );
        self::assertSame( '', $this->repo->loadByUuid( 'u1' )->waitJob );
        self::assertSame( array(), $this->repo->waitingInstances() );
    }

    public function testClearWaitKeepsAWaitForAnotherJob(): void
    {
        $this->queue->setState( $this->job, 'done' );
        $other = $this->queue->enqueue( 'expworkflow.action', array() );
        $handler = new class( $this->repo, $this->queue, null, static function () { return null; }, 14, 45 ) extends expWorkflowWatchHandler
        {
            public function clear( $repository, $uuid, $job ) { $this->clearWait( $repository, $uuid, $job ); }
        };
        $handler->clear( $this->repo, 'u1', $other );
        self::assertSame( $this->job, $this->repo->loadByUuid( 'u1' )->waitJob );
        $handler->clear( $this->repo, 'u1', $this->job );
        self::assertSame( '', $this->repo->loadByUuid( 'u1' )->waitJob );
    }
}
