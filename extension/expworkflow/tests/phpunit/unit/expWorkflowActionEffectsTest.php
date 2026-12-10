<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestnotifyaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtesthideaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestjobaction.php';

class expWorkflowActionEffectsTest extends TestCase
{
    /** @var expWorkflowArrayQueue */
    private $queue;
    /** @var array */
    private $persisted = array();
    /** @var expWorkflowActionPlanner */
    private $planner;

    protected function setUp(): void
    {
        $this->queue = new expWorkflowArrayQueue();
        $registry = new expWorkflowActionRegistry( array( 'notify', 'translate', 'draft' ), array(
            'notify' => 'expWorkflowTestNotifyAction', 'translate' => 'expWorkflowTestNotifyAction', 'draft' => 'expWorkflowTestJobAction' ) );
        $this->planner = new expWorkflowActionPlanner( $this->queue, $registry, 14, function ( $i ) { $this->persisted[] = $i->waitJob; } );
    }

    private function instance(): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->id = 5;
        $i->uuid = 'u1';
        return $i;
    }

    private function ctx( $historyId, array $transition = array( 'actions' => array( array( 'action' => 'notify', 'to' => 'x' ) ) ) ): array
    {
        return array( 'transition' => $transition, 'historyId' => $historyId, 'userId' => 9, 'by' => 'person' );
    }

    public function testNotifyThenTranslateKeepsOrder(): void
    {
        $stage = array( 'id' => 's', 'on_enter' => array( array( 'action' => 'translate', 'lang' => 'fr' ) ) );
        $this->planner->enqueue( $this->instance(), $stage, $this->ctx( 3 ) );
        $jobs = array_values( $this->queue->jobs );
        self::assertCount( 2, $jobs );
        self::assertSame( array( 'notify', 'translate' ), array( $jobs[0]['payload']['action'], $jobs[1]['payload']['action'] ) );
        self::assertSame( array( 'expwf:u1:3:0', 'expwf:u1:3:1' ), array( $jobs[0]['options']['idempotency_key'], $jobs[1]['options']['idempotency_key'] ) );
        self::assertSame( array( 'to' => 'x', '_history' => 3 ), $jobs[0]['payload']['params'] );
        self::assertSame( 9, $jobs[0]['options']['user_id'] );
        self::assertGreaterThan( $jobs[1]['options']['priority'], $jobs[0]['options']['priority'] );
        self::assertSame( 'expworkflow.action', $jobs[0]['type'] );
    }

    public function testParamsUnderParamsReachTheJobFlat(): void
    {
        $plan = $this->planner->plan( $this->instance(), array( 'id' => 's' ), $this->ctx( 3, array( 'id' => 't',
            'actions' => array( array( 'action' => 'notify', 'params' => array( 'to' => array( 'author' ) ) ) ) ) ) );
        self::assertSame( array( 'to' => array( 'author' ) ), $plan[0]['params'] );
    }

    public function testEntryParamsMergesFlatAndNestedNestedWins(): void
    {
        self::assertSame( array( 'to' => array( 'a' ) ), expWorkflowActionPlanner::entryParams( array( 'action' => 'notify', 'to' => array( 'a' ) ) ) );
        self::assertSame( array( 'to' => array( 'b' ), 'on' => array( 'vote' ) ),
            expWorkflowActionPlanner::entryParams( array( 'action' => 'notify', 'to' => array( 'a' ), 'on' => array( 'vote' ), 'params' => array( 'to' => array( 'b' ) ) ) ) );
        self::assertSame( array( 'params' => 'x' ), expWorkflowActionPlanner::entryParams( array( 'action' => 'hide', 'params' => 'x' ) ) );
    }

    public function testSystemUserForNonPerson(): void
    {
        $ctx = $this->ctx( 3 );
        $ctx['by'] = 'timer';
        $this->planner->enqueue( $this->instance(), array( 'id' => 's' ), $ctx );
        self::assertSame( 14, array_values( $this->queue->jobs )[0]['options']['user_id'] );
    }

    public function testDoubleClickEnqueuesOnce(): void
    {
        $this->planner->enqueue( $this->instance(), array( 'id' => 's' ), $this->ctx( 3 ) );
        $this->planner->enqueue( $this->instance(), array( 'id' => 's' ), $this->ctx( 3 ) );
        self::assertCount( 1, $this->queue->jobs );
    }

    public function testSecondEntryIntoSameStageEnqueuesAgain(): void
    {
        $this->planner->enqueue( $this->instance(), array( 'id' => 's' ), $this->ctx( 3 ) );
        $this->planner->enqueue( $this->instance(), array( 'id' => 's' ), $this->ctx( 8 ) );
        self::assertCount( 2, $this->queue->jobs );
    }

    public function testJobActionSetsWaitJobAndEnqueuesWatcherWithoutDependsOn(): void
    {
        $instance = $this->instance();
        $this->planner->enqueue( $instance, array( 'id' => 's', 'on_enter' => array( array( 'action' => 'draft' ) ) ), $this->ctx( 4, array() ) );
        $jobs = array_values( $this->queue->jobs );
        self::assertCount( 2, $jobs );
        self::assertSame( $jobs[0]['uuid'], $instance->waitJob );
        self::assertSame( array( $jobs[0]['uuid'] ), $this->persisted );
        self::assertSame( 'expworkflow.watch', $jobs[1]['type'] );
        self::assertSame( array( 'instance' => 'u1', 'job' => $jobs[0]['uuid'] ), $jobs[1]['payload'] );
        self::assertArrayNotHasKey( 'depends_on', $jobs[1]['options'] );
        self::assertSame( 'expwf:watch:' . $jobs[0]['uuid'], $jobs[1]['options']['idempotency_key'] );
    }

    public function testNoActionsNeverTouchesQueue(): void
    {
        $this->queue->available = false;
        $this->planner->enqueue( $this->instance(), array( 'id' => 's' ), $this->ctx( 3, array() ) );
        self::assertCount( 0, $this->queue->jobs );
    }

    public function testActionsWithoutQueueThrow(): void
    {
        $this->queue->available = false;
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'expqueue is not available' );
        $this->planner->enqueue( $this->instance(), array( 'id' => 's' ), $this->ctx( 3 ) );
    }

    public function testEngineContextOnFireAndStart(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $fx = new expWorkflowRecordingStageEffects();
        $engine = new expWorkflowEngine( $repo, $fx );
        $def = new expWorkflowDefinition( array( 'identifier' => 'n', 'name' => 'N', 'start' => 'a',
            'stages' => array( array( 'id' => 'a', 'kind' => 'draft' ), array( 'id' => 'b', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'go', 'from' => 'a', 'to' => 'b', 'by' => 'person' ) ) ) );
        $i = new expWorkflowInstance();
        $i->uuid = 'u9';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'a';
        $i->modified = 1000;
        $i->entered = 1000;
        $i = $repo->insert( $i );
        $r = $engine->fire( $i, $def, 'go', 'person', array( 'userId' => 12, 'access' => array( 'accessWord' => 'yes' ),
            'facts' => array( 'workflow' => 'n' ), 'now' => 2000 ) );
        self::assertTrue( $r->ok );
        $c = $fx->contexts[0];
        self::assertSame( 'go', $c['transition']['id'] );
        self::assertGreaterThan( 0, $c['historyId'] );
        self::assertSame( 12, $c['userId'] );
        self::assertSame( 'person', $c['by'] );
    }

    public function testStartContext(): void
    {
        $fx = new expWorkflowRecordingStageEffects();
        $engine = new expWorkflowEngine( new expWorkflowArrayInstanceRepository(), $fx );
        $def = new expWorkflowDefinition( array( 'identifier' => 'n', 'name' => 'N', 'start' => 'a',
            'stages' => array( array( 'id' => 'a', 'kind' => 'draft' ) ), 'transitions' => array() ) );
        $rules = array( new expWorkflowBinding( array( 'id' => 1, 'definition' => 'n', 'class' => 'article' ) ) );
        $r = $engine->start( $rules, array( 'class' => 'article', 'paths' => array( '/1/2/' ), 'section' => 1, 'language' => 'ger-DE' ),
            function ( $id ) use ( $def ) { return $id === 'n' ? array( 'id' => 1, 'definition' => $def ) : null; },
            array( 'objectId' => 7, 'version' => 1, 'language' => 'ger-DE', 'userId' => 9, 'access' => array( 'accessWord' => 'yes' ), 'now' => 2000 ) );
        self::assertTrue( $r->ok );
        self::assertSame( array( 'transition' => null, 'historyId' => 0, 'userId' => 0, 'by' => 'start' ), $fx->contexts[0] );
    }

    public function testOutwardJobInsideBulkScopeCarriesSuppressed(): void
    {
        $registry = new expWorkflowActionRegistry( array( 'channel', 'notify' ), array(
            'channel' => 'expWorkflowTestChannelOutwardAction', 'notify' => 'expWorkflowTestNotifyAction' ) );
        $planner = new expWorkflowActionPlanner( $this->queue, $registry, 14 );
        $stage = array( 'id' => 's', 'on_enter' => array( array( 'action' => 'channel', 'channels' => array( 'a' ) ), array( 'action' => 'notify', 'to' => 'x' ) ) );
        expWorkflowBulk::during( 'import', function () use ( $planner, $stage ) {
            $planner->enqueue( $this->instance(), $stage, array( 'transition' => array(), 'historyId' => 3, 'by' => 'timer' ) );
        } );
        $jobs = array_values( $this->queue->jobs );
        self::assertSame( 'import', $jobs[0]['payload']['suppressed'] );
        self::assertArrayNotHasKey( 'suppressed', $jobs[1]['payload'] );
        $this->queue->jobs = array();
        $planner->enqueue( $this->instance(), $stage, array( 'transition' => array(), 'historyId' => 4, 'by' => 'timer' ) );
        self::assertArrayNotHasKey( 'suppressed', array_values( $this->queue->jobs )[0]['payload'] );
    }
}
