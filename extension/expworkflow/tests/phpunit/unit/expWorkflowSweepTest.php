<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowSweepTest extends TestCase
{
    const NOW = 1800000000;

    private $repo;
    private $queue;
    private $instance;
    /** @var array[] payloads the spy handlers got */
    private $timerCalls = array();
    private $watchCalls = array();
    /** @var int|null newer published version */
    private $newer = null;
    /** @var array version => date value */
    private $dates = array();

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->queue = new expWorkflowArrayQueue();
        $this->timerCalls = $this->watchCalls = array();
        $this->newer = null;
        $this->dates = array();
        $i = new expWorkflowInstance();
        $i->uuid = 'u1';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'published';
        $i->entered = self::NOW - 100000;
        $i->modified = 1000;
        $this->instance = $this->repo->insert( $i );
    }

    private function spy( array &$calls ): object
    {
        return new class( $calls )
        {
            private $calls;
            public function __construct( array &$calls ) { $this->calls = &$calls; }
            public function execute( array $payload ) { $this->calls[] = $payload; return expQueueResult::done( array( 'fired' => 'x' ) ); }
        };
    }

    private function sweep( int $limit = 200 ): expWorkflowSweep
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'published',
            'stages' => array( array( 'id' => 'published', 'kind' => 'waiting' ), array( 'id' => 'expired', 'kind' => 'final' ) ),
            'transitions' => array( array( 'id' => 'expire', 'from' => 'published', 'to' => 'expired', 'by' => 'timer',
                                           'at' => array( 'attribute' => 'expiry' ) ) ) ) );
        return new expWorkflowSweep( $this->repo, $this->queue, $this->spy( $this->timerCalls ), $this->spy( $this->watchCalls ),
            static function () use ( $def ) { return $def; },
            function () { return $this->newer; },
            function ( $i, $version, $attribute ) { return $this->dates[$version] ?? 0; },
            14, $limit, 300, static function () { return self::NOW; } );
    }

    private function timer( int $due, ?string $jobState, string $kind = 'fire' ): int
    {
        $row = $this->repo->addTimer( $this->instance->id, 'expire', 'pending', $due, $kind );
        if ( $jobState !== null )
        {
            $uuid = $this->queue->enqueue( 'expworkflow.timer', array( 'timer' => $row ) );
            $this->queue->setState( $uuid, $jobState );
            $this->repo->setTimerJob( $row, $uuid );
        }
        return $row;
    }

    public function testOverdueTimerWithMissingJobIsFired(): void
    {
        $row = $this->timer( self::NOW - 1000, null );
        $counts = $this->sweep()->run();
        self::assertSame( array( array( 'instance' => 'u1', 'timer' => $row ) ), $this->timerCalls );
        self::assertSame( 1, $counts['timers'] );
    }

    public function testOverdueTimerWithFinalJobIsFired(): void
    {
        $this->timer( self::NOW - 1000, 'dead' );
        $this->sweep()->run();
        self::assertCount( 1, $this->timerCalls );
    }

    public function testOverdueTimerWithQueuedJobIsLeftAlone(): void
    {
        $this->timer( self::NOW - 1000, 'queued' );
        $this->timer( self::NOW - 1000, 'retry' );
        $this->sweep()->run();
        self::assertSame( array(), $this->timerCalls );
    }

    public function testTimerWithinGraceIsLeftAlone(): void
    {
        $this->timer( self::NOW - 100, null );
        $this->sweep()->run();
        self::assertSame( array(), $this->timerCalls );
    }

    public function testLostWatcherIsHandledOnce(): void
    {
        $job = $this->queue->enqueue( 'expworkflow.action' );
        $this->queue->setState( $job, 'done' );
        $this->instance->waitJob = $job;
        $this->repo->save( $this->instance );
        $sweep = $this->sweep();
        $sweep->run();
        self::assertSame( array( array( 'instance' => 'u1', 'job' => $job ) ), $this->watchCalls );
        // The watcher logic clears wait_job when it moves the instance on.
        $this->instance->waitJob = '';
        $this->repo->save( $this->instance );
        $sweep->run();
        self::assertCount( 1, $this->watchCalls );
    }

    public function testWaitingForRunningJobIsLeftAlone(): void
    {
        $job = $this->queue->enqueue( 'expworkflow.action' );
        $this->instance->waitJob = $job;
        $this->repo->save( $this->instance );
        $this->sweep()->run();
        self::assertSame( array(), $this->watchCalls );
    }

    public function testExpiryDateMovedByAWeek(): void
    {
        $old = self::NOW + 86400;
        $new = $old + 7 * 86400;
        $row = $this->timer( $old, 'queued' );
        $this->dates = array( 1 => $old, 2 => $new );
        $this->newer = 2;
        $counts = $this->sweep()->run();
        self::assertSame( 1, $counts['recomputed'] );
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
        self::assertSame( 'cancelled', $this->queue->state( $this->repo->timerRow( $row )['job_uuid'] ) );
        $fresh = $this->repo->timerRow( 2 );
        self::assertSame( array( 'pending', $new, 'fire' ), array( $fresh['state'], $fresh['due'], $fresh['kind'] ) );
        $job = $this->queue->jobs[$fresh['job_uuid']];
        self::assertSame( $new, $job['options']['not_before'] );
        self::assertSame( array( 'instance' => 'u1', 'timer' => 2 ), $job['payload'] );
        // A second run finds the new row up to date.
        self::assertSame( 0, $this->sweep()->run()['recomputed'] );
    }

    public function testUnchangedDateAndNoNewerVersionKeepTheRow(): void
    {
        $due = self::NOW + 86400;
        $row = $this->timer( $due, 'queued' );
        $this->dates = array( 1 => $due, 2 => $due );
        $this->newer = 2;
        self::assertSame( 0, $this->sweep()->run()['recomputed'] );
        $this->newer = null;
        $this->dates[2] = $due + 5;
        self::assertSame( 0, $this->sweep()->run()['recomputed'] );
        self::assertSame( 'pending', $this->repo->timerRow( $row )['state'] );
    }

    public function testClearedDateCancelsWithoutNewRow(): void
    {
        $row = $this->timer( self::NOW + 86400, 'queued' );
        $this->dates = array( 2 => 0 );
        $this->newer = 2;
        $this->sweep()->run();
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
        self::assertSame( array(), $this->repo->pendingTimers() );
    }

    public function testLimitIsRespected(): void
    {
        for ( $n = 0; $n < 5; $n++ )
            $this->timer( self::NOW - 1000, null );
        $counts = $this->sweep( 3 )->run();
        self::assertCount( 3, $this->timerCalls );
        self::assertSame( 3, $counts['timers'] );
    }

    public function testRefusedHandlerResultIsNotCountedAndKeepsTheLimit(): void
    {
        $this->timer( self::NOW - 1000, null );
        $this->timer( self::NOW - 1000, null );
        $refusing = new class
        {
            public $n = 0;
            public function execute( array $payload ) { $this->n++; return expQueueResult::done( array(), 'instance moved on' ); }
        };
        $def = null;
        $sweep = new expWorkflowSweep( $this->repo, $this->queue, $refusing, $this->spy( $this->watchCalls ),
            static function () { return null; }, function () { return null; }, function () { return 0; },
            14, 1, 300, static function () { return self::NOW; } );
        $counts = $sweep->run();
        self::assertSame( 2, $refusing->n );
        self::assertSame( 0, $counts['timers'] );
    }

    public function testRowOfMissingInstanceIsCancelled(): void
    {
        $row = $this->repo->addTimer( 999, 'expire', 'pending', self::NOW - 1000 );
        $this->sweep()->run();
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
        self::assertSame( array(), $this->timerCalls );
    }

    public function testMovedDateWinsOverOverdueFireOnTheOldDate(): void
    {
        $row = $this->timer( self::NOW - 1000, null );
        $this->dates = array( 2 => self::NOW + 86400 );
        $this->newer = 2;
        $counts = $this->sweep()->run();
        self::assertSame( array(), $this->timerCalls );
        self::assertSame( 1, $counts['recomputed'] );
        self::assertSame( 'cancelled', $this->repo->timerRow( $row )['state'] );
    }

    public function testFreshStageEntryWithoutJobIsLeftToThePlanner(): void
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u2';
        $i->objectId = 8;
        $i->version = 1;
        $i->stage = 'published';
        $i->entered = self::NOW - 10;
        $fresh = $this->repo->insert( $i );
        $this->repo->addTimer( $fresh->id, 'expire', 'pending', self::NOW - 1000 );
        $this->sweep()->run();
        self::assertSame( array(), $this->timerCalls );
    }

    private function translations( array $rows, array $unbound = array() ): object
    {
        return new class( $rows, $unbound )
        {
            public $rows;
            public $unbound;
            public $mark = 0;
            public $published = array();
            public function __construct( $rows, $unbound ) { $this->rows = $rows; $this->unbound = $unbound; }
            public function rows( $afterId, $limit )
            {
                $out = array();
                foreach ( $this->rows as $r )
                {
                    if ( $r['id'] > $afterId && count( $out ) < $limit )
                        $out[] = $r;
                }
                return $out;
            }
            public function watermark() { return $this->mark; }
            public function setWatermark( $id ) { $this->mark = $id; }
            public function eligible( array $row ) { return !in_array( $row['id'], $this->unbound, true ); }
            public $failOn = null;
            public function publish( array $row ) { if ( $row['id'] === $this->failOn ) return false; $this->published[] = $row['id']; return true; }
        };
    }

    private function sweepWith( object $translations, int $limit = 200 ): expWorkflowSweep
    {
        return new expWorkflowSweep( $this->repo, $this->queue, $this->spy( $this->timerCalls ), $this->spy( $this->watchCalls ),
            static function () { return null; }, function () { return null; }, function () { return 0; },
            14, $limit, 300, static function () { return self::NOW; }, $translations );
    }

    public function testTranslationDraftWithBindingIsPublishedOnce(): void
    {
        $t = $this->translations( array( array( 'id' => 5, 'object_id' => 7, 'version' => 2, 'language' => 'ger-DE' ) ) );
        $counts = $this->sweepWith( $t )->run();
        $this->sweepWith( $t )->run();
        self::assertSame( array( 5 ), $t->published );
        self::assertSame( 1, $counts['translations'] );
        self::assertSame( 5, $t->mark );
    }

    public function testTranslationDraftWithoutBindingIsLeftAndWatermarkMoves(): void
    {
        $t = $this->translations( array( array( 'id' => 5 ), array( 'id' => 6 ) ), array( 5 ) );
        $counts = $this->sweepWith( $t )->run();
        self::assertSame( array( 6 ), $t->published );
        self::assertSame( 1, $counts['translations'] );
        self::assertSame( 6, $t->mark );
    }

    public function testTranslationLimitIsRespectedAndWatermarkStopsThere(): void
    {
        $t = $this->translations( array( array( 'id' => 1 ), array( 'id' => 2 ), array( 'id' => 3 ) ) );
        $counts = $this->sweepWith( $t, 2 )->run();
        self::assertSame( array( 1, 2 ), $t->published );
        self::assertSame( 2, $counts['translations'] );
        self::assertSame( 2, $t->mark );
        $this->sweepWith( $t, 2 )->run();
        self::assertSame( array( 1, 2, 3 ), $t->published );
    }

    public function testFailedPublishKeepsTheWatermarkBeforeTheRow(): void
    {
        $t = $this->translations( array( array( 'id' => 1 ), array( 'id' => 2 ), array( 'id' => 3 ) ) );
        $t->failOn = 2;
        $counts = $this->sweepWith( $t )->run();
        self::assertSame( array( 1 ), $t->published );
        self::assertSame( 1, $counts['translations'] );
        self::assertSame( 1, $t->mark );
    }

    public function testWithoutTranslationPortTheStepIsSkipped(): void
    {
        self::assertSame( 0, $this->sweep()->run()['translations'] );
    }

    private function deliveries( array $created ): object
    {
        return new class( $created )
        {
            public $rows;
            public function __construct( $rows ) { $this->rows = $rows; }
            public function prune( $olderThan, $limit )
            {
                $n = 0;
                foreach ( $this->rows as $k => $c )
                {
                    if ( $c < $olderThan && $n < $limit )
                    {
                        unset( $this->rows[$k] );
                        $n++;
                    }
                }
                return $n;
            }
        };
    }

    private function sweepDeliveries( object $deliveries, int $limit = 200, int $days = 30 ): expWorkflowSweep
    {
        return new expWorkflowSweep( $this->repo, $this->queue, $this->spy( $this->timerCalls ), $this->spy( $this->watchCalls ),
            static function () { return null; }, function () { return null; }, function () { return 0; },
            14, $limit, 300, static function () { return self::NOW; }, null, $deliveries, $days );
    }

    public function testDeliveryRowsOlderThanKeepDaysAreRemovedNewerKept(): void
    {
        $d = $this->deliveries( array( 'old' => self::NOW - 31 * 86400, 'edge' => self::NOW - 29 * 86400, 'new' => self::NOW - 60 ) );
        $counts = $this->sweepDeliveries( $d )->run();
        self::assertSame( 1, $counts['deliveries'] );
        self::assertSame( array( 'edge', 'new' ), array_keys( $d->rows ) );
    }

    public function testDeliveryPruneRespectsTheLimit(): void
    {
        $d = $this->deliveries( array( 1, 2, 3, 4, 5 ) );
        self::assertSame( 2, $this->sweepDeliveries( $d, 2 )->run()['deliveries'] );
        self::assertCount( 3, $d->rows );
    }

    public function testWithoutDeliveryPortNothingIsPruned(): void
    {
        self::assertSame( 0, $this->sweep()->run()['deliveries'] );
    }

    /** Rows of expwf_mail_link older than 31 days (the longest link lifetime plus a day) go. D:add-workflow-mail-approval-links/11 */
    public function testMailLinkRowsOlderThan31DaysAreRemoved(): void
    {
        $links = $this->deliveries( array( 'old' => self::NOW - 32 * 86400, 'edge' => self::NOW - 30 * 86400, 'new' => self::NOW - 60 ) );
        $counts = $this->sweep( 2 )->setMailLinks( $links )->run();
        self::assertSame( 1, $counts['mail_links'] );
        self::assertSame( array( 'edge', 'new' ), array_keys( $links->rows ) );
        self::assertSame( 31, expWorkflowSweep::MAIL_LINK_KEEP_DAYS );
        $many = $this->deliveries( array( 1, 2, 3 ) );
        self::assertSame( 2, $this->sweep( 2 )->setMailLinks( $many )->run()['mail_links'], 'within the limit' );
    }

    public function testWithoutMailLinkPortNothingIsPruned(): void
    {
        self::assertSame( 0, $this->sweep()->run()['mail_links'] );
    }

    /** Rows of expwf_callback older than 94 days (the longest real-date expiry, 93 days, plus a day) go. D:add-workflow-inbound-callbacks/8 */
    public function testCallbackRowsOlderThan94DaysAreRemoved(): void
    {
        $rows = $this->deliveries( array( 'old' => self::NOW - 95 * 86400, 'edge' => self::NOW - 93 * 86400, 'new' => self::NOW - 60 ) );
        $counts = $this->sweep( 2 )->setCallbackRows( $rows )->run();
        self::assertSame( 1, $counts['callbacks'] );
        self::assertSame( array( 'edge', 'new' ), array_keys( $rows->rows ) );
        self::assertSame( 94, expWorkflowSweep::CALLBACK_KEEP_DAYS );
    }

    /** The failure counters of unknown uuids leave on their own budget: files older than two windows. D:add-workflow-inbound-callbacks/6 */
    public function testFailureCountersArePrunedOnTheirOwnBudget(): void
    {
        $port = new class { public $args; public function prune( $olderThan, $limit ) { $this->args = array( $olderThan, $limit ); return 3; } };
        $counts = $this->sweep( 7 )->setFailureCounters( $port )->run();
        self::assertSame( 3, $counts['failure_counters'] );
        self::assertSame( array( self::NOW - 1800, 7 ), $port->args );
    }

    /** Cron and the in-request prune use the same idle time: two failure windows. D:add-workflow-inbound-callbacks/6 */
    public function testCronIdleTimeIsTwoFailureWindows(): void
    {
        self::assertSame( 2 * expWorkflowKernelCallbackPorts::FAILURE_WINDOW, expWorkflowSweep::FAILURE_COUNTER_IDLE );
    }

    public function testWithoutFailureCounterPortNothingIsPruned(): void
    {
        self::assertSame( 0, $this->sweep()->run()['failure_counters'] );
    }

    public function testWithoutCallbackPortNothingIsPruned(): void
    {
        self::assertSame( 0, $this->sweep()->run()['callbacks'] );
    }

    private function publisher( array $candidates, array $failing = array() ): object
    {
        return new class( $candidates, $failing )
        {
            public $published = array();
            public $asked = array();
            private $candidates;
            private $failing;
            public function __construct( array $candidates, array $failing ) { $this->candidates = $candidates; $this->failing = $failing; }
            public function candidates( $limit ) { $this->asked[] = $limit; return array_slice( $this->candidates, 0, $limit ); }
            public function publish( $instance )
            {
                if ( in_array( $instance->uuid, $this->failing, true ) )
                    return false;
                $this->published[] = $instance->uuid;
                return true;
            }
        };
    }

    private function candidate( string $uuid ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = $uuid;
        return $i;
    }

    public function testInstanceInPublishedStageWithoutProcessIsPublished(): void
    {
        $p = $this->publisher( array( $this->candidate( 'a' ), $this->candidate( 'b' ) ) );
        $counts = $this->sweep()->setPublisher( $p )->run();
        self::assertSame( array( 'a', 'b' ), $p->published );
        self::assertSame( 2, $counts['published'] );
    }

    public function testFailedPublishIsNotCountedButUsesTheBudget(): void
    {
        $p = $this->publisher( array( $this->candidate( 'a' ), $this->candidate( 'b' ), $this->candidate( 'c' ) ), array( 'a' ) );
        $counts = $this->sweep( 2 )->setPublisher( $p )->run();
        self::assertSame( array( 'b' ), $p->published );
        self::assertSame( 1, $counts['published'] );
        self::assertSame( array( 2 ), $p->asked );
    }

    public function testWithoutPublisherNothingIsPublished(): void
    {
        self::assertSame( 0, $this->sweep()->run()['published'] );
    }

    public function testPublishedStageIsRecognisedByKindOnly(): void
    {
        $def = new expWorkflowDefinition( array( 'identifier' => 'n', 'name' => 'N', 'start' => 'd',
            'stages' => array( array( 'id' => 'd', 'kind' => 'draft' ), array( 'id' => 'live', 'kind' => 'published' ), array( 'id' => 'x', 'kind' => 'closed' ) ),
            'transitions' => array() ) );
        self::assertTrue( expWorkflowStagePublisher::isPublishedStage( $def, 'live' ) );
        self::assertFalse( expWorkflowStagePublisher::isPublishedStage( $def, 'x' ) );
        self::assertFalse( expWorkflowStagePublisher::isPublishedStage( $def, 'd' ) );
        self::assertFalse( expWorkflowStagePublisher::isPublishedStage( null, 'live' ) );
    }

    private function accountEnabler( array $candidates, array $results = array() ): object
    {
        return new class( $candidates, $results )
        {
            public $enabled = array();
            public $asked = array();
            public $order;
            private $candidates;
            private $results;
            public function __construct( array $candidates, array $results ) { $this->candidates = $candidates; $this->results = $results; }
            public function candidates( $limit ) { $this->asked[] = $limit; return array_slice( $this->candidates, 0, $limit ); }
            public function enable( $instance )
            {
                $this->enabled[] = $instance->uuid;
                if ( $this->order !== null )
                    $this->order[] = 'enable';
                return $this->results[$instance->uuid] ?? 'enabled';
            }
        };
    }

    /** D:add-workflow-registration-approval/4 */
    public function testAccountEnablerCountsOnlyEnabledAccountsAndEveryCandidateUsesBudget(): void
    {
        $e = $this->accountEnabler( array( $this->candidate( 'a' ), $this->candidate( 'b' ), $this->candidate( 'c' ) ),
            array( 'a' => 'awaits_confirmation', 'b' => 'skipped' ) );
        $counts = $this->sweep( 2 )->setAccountEnabler( $e )->run();
        self::assertSame( array( 'a', 'b' ), $e->enabled );
        self::assertSame( 0, $counts['accounts'] );
        self::assertSame( array( 2 ), $e->asked );

        $e = $this->accountEnabler( array( $this->candidate( 'a' ), $this->candidate( 'b' ) ) );
        self::assertSame( 2, $this->sweep()->setAccountEnabler( $e )->run()['accounts'] );
    }

    public function testAccountEnablerRunsAfterThePublisher(): void
    {
        $log = new ArrayObject();
        $publisher = new class( $log ) {
            private $log;
            public function __construct( $log ) { $this->log = $log; }
            public function candidates( $limit ) { $i = new expWorkflowInstance(); $i->uuid = 'p'; return array( $i ); }
            public function publish( $instance ) { $this->log[] = 'publish'; return true; }
        };
        $enabler = new class( $log ) {
            private $log;
            public function __construct( $log ) { $this->log = $log; }
            public function candidates( $limit ) { $i = new expWorkflowInstance(); $i->uuid = 'a'; return array( $i ); }
            public function enable( $instance ) { $this->log[] = 'enable'; return 'enabled'; }
        };
        $counts = $this->sweep()->setAccountEnabler( $enabler )->setPublisher( $publisher )->run();
        self::assertSame( array( 'publish', 'enable' ), $log->getArrayCopy() );
        self::assertSame( 1, $counts['published'] );
        self::assertSame( 1, $counts['accounts'] );
    }

    public function testWithoutAccountEnablerNoAccountIsEnabled(): void
    {
        self::assertSame( 0, $this->sweep()->run()['accounts'] );
    }

    private function throwingEnabler( bool $throwInCandidates, array $candidates ): object
    {
        return new class( $throwInCandidates, $candidates )
        {
            public $enabled = array();
            private $throwInCandidates;
            private $candidates;
            public function __construct( $t, array $c ) { $this->throwInCandidates = $t; $this->candidates = $c; }
            public function candidates( $limit ) { if ( $this->throwInCandidates ) throw new RuntimeException( 'broken row' ); return $this->candidates; }
            public function enable( $instance )
            {
                $this->enabled[] = $instance->uuid;
                if ( $instance->uuid === 'bad' )
                    throw new RuntimeException( 'kernel failed' );
                return 'enabled';
            }
        };
    }

    /** D:add-workflow-registration-approval/4 */
    public function testExceptionInEnableDoesNotStopTheOtherAccountsAndIsNoted(): void
    {
        $bad = $this->repo->insert( $this->candidate( 'bad' ) );
        $e = $this->throwingEnabler( false, array( $bad, $this->candidate( 'good' ) ) );
        $counts = $this->sweep()->setAccountEnabler( $e )->run();
        self::assertSame( array( 'bad', 'good' ), $e->enabled );
        self::assertSame( 1, $counts['accounts'] );
        $notes = array_map( static function ( $h ) { return $h->note; }, $this->repo->history( $bad->id ) );
        self::assertSame( array( 'sweep_failed account:' . $bad->id . ' RuntimeException' ), $notes );
    }

    public function testAccountThatKeepsFailingGivesUpAfterMaxAttempts(): void
    {
        $bad = $this->repo->insert( $this->candidate( 'bad' ) );
        $e = $this->throwingEnabler( false, array( $bad ) );
        $sweep = $this->sweep()->setAccountEnabler( $e )->setMaxAttempts( 2 );
        $sweep->run();
        $sweep->run();
        $notes = array_map( static function ( $h ) { return $h->note; }, $this->repo->history( $bad->id ) );
        self::assertContains( 'sweep_gave_up account:' . $bad->id, $notes );
    }

    public function testExceptionInCandidatesDoesNotStopTheRun(): void
    {
        $e = $this->throwingEnabler( true, array() );
        self::assertSame( 0, $this->sweep()->setAccountEnabler( $e )->run()['accounts'] );
    }

    /** Scenario: Missed check. D:add-workflow-translation-join/5 */
    private function joinSweep( array &$calls, bool $fires = true ): expWorkflowSweep
    {
        $handler = new class( $calls, $fires )
        {
            private $calls;
            private bool $fires;
            public function __construct( array &$calls, bool $fires ) { $this->fires = $fires; $this->calls = &$calls; }
            public function execute( array $payload )
            {
                $this->calls[] = $payload;
                return $this->fires ? expQueueResult::done( array( 'fired' => 'join' ) ) : expQueueResult::done( array(), 'round not complete' );
            }
        };
        return $this->sweep()->setJoinHandler( $handler );
    }

    private function child( string $status, int $parentId, int $parentEntered ): expWorkflowInstance
    {
        $c = new expWorkflowInstance();
        $c->uuid = 'c' . $status . $parentId . $parentEntered . count( $this->repo->childrenOf( $parentId, $parentEntered ) );
        $c->objectId = 7;
        $c->version = 2;
        $c->language = 'eng-GB';
        $c->stage = 'x';
        $c->status = $status;
        $c->parentId = $parentId;
        $c->parentEntered = $parentEntered;
        return $this->repo->insert( $c );
    }

    public function testJoinStepOffersAParentWithAFinishedChildOfItsEntry(): void
    {
        $this->child( 'finished', $this->instance->id, (int) $this->instance->entered );
        $calls = array();
        $counts = $this->joinSweep( $calls )->run();
        self::assertSame( array( array( 'parent' => (int) $this->instance->id, 'entered' => (int) $this->instance->entered ) ), $calls );
        self::assertSame( 1, $counts['joined'] );
    }

    public function testJoinStepIgnoresRunningChildrenAndOldEntries(): void
    {
        $this->child( 'running', $this->instance->id, (int) $this->instance->entered );
        $this->child( 'finished', $this->instance->id, (int) $this->instance->entered - 5 );
        $calls = array();
        $counts = $this->joinSweep( $calls )->run();
        self::assertSame( array(), $calls );
        self::assertSame( 0, $counts['joined'] );
    }

    public function testJoinStepCountsOnlyAFireAndSpendsNoBudgetOtherwise(): void
    {
        $this->child( 'finished', $this->instance->id, (int) $this->instance->entered );
        $calls = array();
        $counts = $this->joinSweep( $calls, false )->run();
        self::assertCount( 1, $calls );
        self::assertSame( 0, $counts['joined'] );
    }

    public function testWithoutJoinPortTheStepIsSkipped(): void
    {
        $this->child( 'finished', $this->instance->id, (int) $this->instance->entered );
        self::assertSame( 0, $this->sweep()->run()['joined'] );
    }
}
