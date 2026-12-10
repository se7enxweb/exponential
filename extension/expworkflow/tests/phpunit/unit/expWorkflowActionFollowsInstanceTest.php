<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestnotifyaction.php';

/** Queued actions carry stage and entry time and are skipped once the instance moved on. D:fix-workflow-runtime-robustness/5 */
class expWorkflowActionFollowsInstanceTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowArrayQueue */
    private $queue;
    /** @var expWorkflowActionRegistry */
    private $registry;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->queue = new expWorkflowArrayQueue();
        $this->registry = new expWorkflowActionRegistry( array( 'notify' ), array( 'notify' => 'expWorkflowTestNotifyAction' ) );
        expWorkflowTestNotifyAction::$runs = array();
    }

    private function instance( $stage = 'review', $entered = 1000 ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u1';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = $stage;
        $i->modified = $entered;
        $i->entered = $entered;
        return $this->repo->insert( $i );
    }

    private function enqueued( expWorkflowInstance $i ): array
    {
        $planner = new expWorkflowActionPlanner( $this->queue, $this->registry, 14 );
        $planner->enqueue( $i, array( 'id' => $i->stage, 'on_enter' => array( array( 'action' => 'notify', 'to' => 'owner' ) ) ),
            array( 'historyId' => 3, 'by' => 'person', 'userId' => 5 ) );
        $jobs = array_values( $this->queue->jobs );
        return end( $jobs )['payload'];
    }

    private function runJob( array $payload )
    {
        return ( new expWorkflowActionHandler( $this->repo, $this->registry ) )->execute( $payload );
    }

    public function testThePayloadNamesStageAndEntryTime(): void
    {
        $payload = $this->enqueued( $this->instance() );
        self::assertSame( array( 'review', 1000 ), array( $payload['stage'], $payload['entered'] ) );
    }

    public function testEventAndReminderJobsNameTheStageToo(): void
    {
        $i = $this->instance();
        ( new expWorkflowActionPlanner( $this->queue, $this->registry, 14 ) )->enqueueEvent( $i,
            array( 'id' => 'review', 'on_enter' => array( array( 'action' => 'notify', 'to' => 'owner', 'on' => array( 'vote' ) ) ) ), 'vote',
            array( 'historyId' => 4, 'userId' => 5 ) );
        ( new expWorkflowTimerPlanner( $this->queue, 14, null, null, null ) )->runReminder( $i,
            array( 'id' => 'escalate', 'remind' => array( 'to' => 'owner' ) ), 5000, 9 );
        foreach ( $this->queue->jobs as $job )
            self::assertSame( array( 'review', 1000 ), array( $job['payload']['stage'], $job['payload']['entered'] ) );
    }

    public function testAnActionOfTheCurrentStageRuns(): void
    {
        $payload = $this->enqueued( $this->instance() );
        $this->runJob( $payload );
        self::assertCount( 1, expWorkflowTestNotifyAction::$runs );
    }

    /** Scenario: Cancelled before the worker runs. */
    public function testAnActionOfACancelledInstanceIsSkipped(): void
    {
        $i = $this->instance();
        $payload = $this->enqueued( $i );
        self::assertTrue( $this->repo->setStatus( $this->repo->load( $i->id ), 'cancelled' ) );
        $result = $this->runJob( $payload );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( 'instance moved on', $result->message );
        self::assertSame( array(), expWorkflowTestNotifyAction::$runs );
    }

    public function testAnActionOfAStageLeftOrEnteredAgainIsSkipped(): void
    {
        $i = $this->instance();
        $payload = $this->enqueued( $i );
        $current = $this->repo->load( $i->id );
        self::assertTrue( $this->repo->compareAndSet( $current, 'review', str_repeat( 'a', 32 ), 2000 ) );
        $this->runJob( $payload );
        self::assertSame( array(), expWorkflowTestNotifyAction::$runs );
    }

    /** Scenario: Final stage. */
    public function testAnActionOfTheStageThatFinishedTheWorkflowRuns(): void
    {
        $i = $this->instance( 'live' );
        $payload = $this->enqueued( $i );
        self::assertTrue( $this->repo->setStatus( $this->repo->load( $i->id ), 'finished' ) );
        $this->runJob( $payload );
        self::assertCount( 1, expWorkflowTestNotifyAction::$runs );
    }

    public function testAPayloadFromBeforeTheRuleRunsAsBefore(): void
    {
        $i = $this->instance();
        $payload = $this->enqueued( $i );
        unset( $payload['stage'], $payload['entered'] );
        self::assertTrue( $this->repo->setStatus( $this->repo->load( $i->id ), 'cancelled' ) );
        $this->runJob( $payload );
        self::assertCount( 1, expWorkflowTestNotifyAction::$runs );
    }
}
