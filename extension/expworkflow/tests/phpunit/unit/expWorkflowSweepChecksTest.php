<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';

/** The sweep's checks step: lost fact checks are caught, the watermark rotates, a failing check gives up. D:add-workflow-object-state-trigger/7 */
class expWorkflowSweepChecksTest extends TestCase
{
    const NOW = 1800000000;

    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    private $watermark;
    private $nextObject = 100;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->watermark = new class { public $id = 0; public function get() { return $this->id; } public function set( $id ) { $this->id = (int) $id; } };
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'rights', 'name' => 'Rights', 'start' => 'rights_check',
            'stages' => array( array( 'id' => 'rights_check', 'kind' => 'waiting' ), array( 'id' => 'ready', 'kind' => 'waiting' ), array( 'id' => 'plain', 'kind' => 'waiting' ) ),
            'transitions' => array( array( 'id' => 'cleared', 'from' => 'rights_check', 'to' => 'ready', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ),
                                    array( 'id' => 'go', 'from' => 'ready', 'to' => 'plain', 'by' => 'person' ) ) ) );
    }

    private function instance( string $uuid, string $stage = 'rights_check', int $definitionId = 3 ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = $uuid;
        $i->definitionId = $definitionId;
        // A running rival for the same object and version would be cancelled by the repository.
        $i->objectId = ++$this->nextObject;
        $i->version = 1;
        $i->stage = $stage;
        $i->entered = self::NOW - 1000;
        $i->modified = 1000;
        return $this->repo->insert( $i );
    }

    private function handler( array &$calls, $result = null ): object
    {
        return new class( $calls, $result ) {
            private $calls; private $result;
            public function __construct( array &$calls, $result ) { $this->calls = &$calls; $this->result = $result; }
            public function execute( array $payload )
            {
                $this->calls[] = $payload;
                return $this->result ?? expQueueResult::done( array( 'fired' => true ) );
            }
        };
    }

    private function sweep( $handler, int $limit = 200, int $max = 5 ): expWorkflowSweep
    {
        $def = $this->definition();
        $sweep = new expWorkflowSweep( $this->repo, new expWorkflowArrayQueue(), new class { public function execute( array $p ) { return null; } },
            new class { public function execute( array $p ) { return null; } },
            static function () use ( $def ) { return $def; }, static function () { return null; }, static function () { return 0; },
            14, $limit, 300, static function () { return self::NOW; } );
        return $sweep->setMaxAttempts( $max )->setChecks( $handler, $this->watermark );
    }

    private function notes( expWorkflowInstance $i ): array
    {
        return array_map( static function ( $e ) { return $e->note; }, $this->repo->history( $i->id ) );
    }

    /** Scenario: Lost job. */
    public function testOnlyInstancesInAStageWithFactTransitionsAreChecked(): void
    {
        $a = $this->instance( 'a' );
        $this->instance( 'b', 'ready' );
        $calls = array();
        $counts = $this->sweep( $this->handler( $calls ) )->run();
        self::assertSame( array( array( 'instance' => 'a', 'stage' => 'rights_check', 'entered' => (int) $a->entered ) ), $calls );
        self::assertSame( 1, $counts['checked'] );
    }

    public function testTheWatermarkRotatesAndWrapsAtTheEnd(): void
    {
        $a = $this->instance( 'a' );
        $b = $this->instance( 'b' );
        $c = $this->instance( 'c' );
        $calls = array();
        $handler = $this->handler( $calls, expQueueResult::done( array(), 'nothing holds' ) );
        $this->sweep( $handler, 2 )->run();
        self::assertSame( array( 'a', 'b' ), array_column( $calls, 'instance' ) );
        self::assertSame( (int) $b->id, $this->watermark->id );
        $calls = array();
        $this->sweep( $handler, 2 )->run();
        self::assertSame( array( 'c' ), array_column( $calls, 'instance' ) );
        self::assertSame( 0, $this->watermark->id, 'wrapped to the start' );
        $calls = array();
        $this->sweep( $handler, 2 )->run();
        self::assertSame( array( 'a', 'b' ), array_column( $calls, 'instance' ) );
    }

    public function testTheStepUsesTheBudgetThatIsLeft(): void
    {
        $this->instance( 'a' );
        $calls = array();
        // Budget 1 is used up by the timer step first: no checks.
        $row = $this->repo->addTimer( $this->repo->loadByUuid( 'a' )->id, 'escalate', 'pending', self::NOW - 1000 );
        $timers = new class { public function execute( array $p ) { return expQueueResult::done( array( 'fired' => 'x' ) ); } };
        $def = $this->definition();
        $sweep = new expWorkflowSweep( $this->repo, new expWorkflowArrayQueue(), $timers, $timers,
            static function () use ( $def ) { return $def; }, static function () { return null; }, static function () { return 0; },
            14, 1, 300, static function () { return self::NOW; } );
        $sweep->setChecks( $this->handler( $calls ), $this->watermark );
        $counts = $sweep->run();
        self::assertSame( 1, $counts['timers'] );
        self::assertSame( array(), $calls );
        self::assertSame( 0, $counts['checked'] );
    }

    public function testWithoutFactTransitionsNothingIsChecked(): void
    {
        $this->instance( 'a', 'ready' );
        $calls = array();
        $this->watermark->id = 9;
        $this->sweep( $this->handler( $calls ) )->run();
        self::assertSame( array(), $calls );
        self::assertSame( 0, $this->watermark->id );
    }

    /** Scenario: Lost job — a failing check gives up with its own key. */
    public function testACheckThatKeepsFailingGivesUpForThatStageEntry(): void
    {
        $a = $this->instance( 'a' );
        $calls = array();
        $handler = $this->handler( $calls, expQueueResult::retry( 'database gone' ) );
        for ( $run = 0; $run < 5; $run++ )
            $this->sweep( $handler, 200, 2 )->run();
        self::assertCount( 2, $calls );
        self::assertSame( array( 'sweep_failed check:rights_check retryable', 'sweep_failed check:rights_check retryable', 'sweep_gave_up check:rights_check' ), $this->notes( $a ) );
    }

    public function testAFailureOfAnEarlierEntryDoesNotCountForALaterOne(): void
    {
        $a = $this->instance( 'a' );
        $old = new expWorkflowHistoryEntry();
        $old->instanceId = $a->id;
        $old->fromStage = $old->toStage = 'rights_check';
        $old->firedBy = 'system';
        $old->userId = 14;
        $old->note = 'sweep_failed check:rights_check retryable';
        $old->created = self::NOW - 5000;
        $this->repo->appendHistory( $old );
        $calls = array();
        $this->sweep( $this->handler( $calls, expQueueResult::retry( 'x' ) ), 200, 2 )->run();
        self::assertNotContains( 'sweep_gave_up check:rights_check', $this->notes( $a ), 'one failure of this entry is below the limit' );
    }

    public function testTheTabWordsTheCheckNotes(): void
    {
        $method = new ReflectionMethod( 'expWorkflowContentTab', 'noteText' );
        self::assertNotSame( 'sweep_gave_up check:rights_check', $method->invoke( null, 'sweep_gave_up check:rights_check' ) );
        self::assertNotSame( 'sweep_failed check:rights_check retryable', $method->invoke( null, 'sweep_failed check:rights_check retryable' ) );
    }
}
