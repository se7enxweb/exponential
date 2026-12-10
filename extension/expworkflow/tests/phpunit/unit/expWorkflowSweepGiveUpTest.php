<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';

/** The sweep records failed attempts and gives up after SweepMaxAttempts. D:fix-workflow-runtime-robustness/10 */
class expWorkflowSweepGiveUpTest extends TestCase
{
    const NOW = 1800000000;

    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowArrayQueue */
    private $queue;
    /** @var expWorkflowInstance */
    private $instance;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->queue = new expWorkflowArrayQueue();
        $i = new expWorkflowInstance();
        $i->uuid = 'u1';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'review';
        $i->entered = self::NOW - 100000;
        $i->modified = 1000;
        $this->instance = $this->repo->insert( $i );
    }

    private function failing(): object
    {
        return new class
        {
            public $n = 0;
            public function execute( array $payload ) { $this->n++; return expQueueResult::retry( 'database gone' ); }
        };
    }

    private function sweep( $timers, $watchers, $max ): expWorkflowSweep
    {
        $sweep = new expWorkflowSweep( $this->repo, $this->queue, $timers, $watchers,
            static function () { return null; }, static function () { return null; }, static function () { return 0; },
            14, 200, 300, static function () { return self::NOW; } );
        return $sweep->setMaxAttempts( $max );
    }

    private function notes(): array
    {
        return array_map( static function ( $e ) { return $e->note; }, $this->repo->history( $this->instance->id ) );
    }

    /** Scenario: Timer keeps failing. */
    public function testATimerThatKeepsFailingIsGivenUpAfterTheLimit(): void
    {
        $row = $this->repo->addTimer( $this->instance->id, 'escalate', 'pending', self::NOW - 1000 );
        $timers = $this->failing();
        for ( $run = 0; $run < 6; $run++ )
            $this->sweep( $timers, $this->failing(), 5 )->run();
        self::assertSame( 5, $timers->n );
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
        $notes = $this->notes();
        self::assertCount( 6, $notes );
        self::assertSame( 'sweep_failed timer:' . $row . ' retryable', $notes[0] );
        self::assertSame( 'sweep_gave_up timer:' . $row, $notes[5] );
    }

    public function testZeroKeepsTrying(): void
    {
        $row = $this->repo->addTimer( $this->instance->id, 'escalate', 'pending', self::NOW - 1000 );
        $timers = $this->failing();
        for ( $run = 0; $run < 7; $run++ )
            $this->sweep( $timers, $this->failing(), 0 )->run();
        self::assertSame( 7, $timers->n );
        self::assertSame( 'pending', $this->repo->timerRow( $row )['state'] );
    }

    public function testAWatcherThatKeepsFailingGivesUpTheWait(): void
    {
        $job = $this->queue->enqueue( 'expworkflow.action', array() );
        $this->queue->setState( $job, 'dead' );
        $this->instance->waitJob = $job;
        $this->repo->saveFields( $this->instance, array( 'waitJob' ) );
        $watchers = $this->failing();
        for ( $run = 0; $run < 4; $run++ )
            $this->sweep( $this->failing(), $watchers, 2 )->run();
        self::assertSame( 2, $watchers->n );
        self::assertSame( '', $this->repo->load( $this->instance->id )->waitJob );
        $notes = $this->notes();
        self::assertSame( 'sweep_gave_up job:' . $job, end( $notes ) );
    }

    public function testTheContentTabWordsTheNotes(): void
    {
        $method = new ReflectionMethod( 'expWorkflowContentTab', 'noteText' );
        self::assertStringContainsString( 'retryable', $method->invoke( null, 'sweep_failed timer:12 retryable' ) );
        self::assertNotSame( 'sweep_gave_up timer:12', $method->invoke( null, 'sweep_gave_up timer:12' ) );
        self::assertNotSame( 'gate_error', $method->invoke( null, 'gate_error' ) );
    }

    /** A comment that looks like a sweep note does not count. D:fix-workflow-runtime-robustness/10a */
    public function testACommentThatLooksLikeASweepNoteDoesNotCount(): void
    {
        $row = $this->repo->addTimer( $this->instance->id, 'escalate', 'pending', self::NOW - 1000 );
        foreach ( array( 'comment', 'fire' ) as $kind )
        {
            $c = new expWorkflowHistoryEntry();
            $c->instanceId = $this->instance->id;
            $c->firedBy = 'person';
            $c->userId = 5;
            $c->kind = $kind;
            $c->note = 'sweep_failed timer:' . $row . ' x';
            $this->repo->appendHistory( $c );
        }
        $this->sweep( $this->failing(), $this->failing(), 2 )->run();
        self::assertSame( 'pending', $this->repo->timerRow( $row )['state'] );
    }

    /** The history keeps the error class only, never the message. D:fix-workflow-runtime-robustness/10b */
    public function testTheNoteCarriesTheErrorClassNotTheMessage(): void
    {
        $row = $this->repo->addTimer( $this->instance->id, 'escalate', 'pending', self::NOW - 1000 );
        $this->sweep( $this->failing(), $this->failing(), 5 )->run();
        $notes = $this->notes();
        self::assertSame( array( 'sweep_failed timer:' . $row . ' retryable' ), $notes );
    }
}
