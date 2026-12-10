<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Fan-out of an outward job action over three fixture channels, through real expqueue jobs run in-process and the
 * watcher: all refusing ends the job dead and fires "failed" (on_enter) or leaves a transition fired; one refusing
 * of three ends "done". The gate switch is injected, the ledger is the database one. Skipped without the exp_test
 * account, like its siblings. D:add-workflow-outward-action-safeguards/5
 *
 * @group database
 */
class expWorkflowOutwardFanOutTest extends expWorkflowDatabaseTestCase
{
    const SYSTEM_USER = 14;

    /** @var expWorkflowActionRegistry */
    private $registry;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        // Loaded here, not at file level: the interface exists only with the kernel up.
        require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestchanneloutwardaction.php';
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job', 'expwf_outward' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();

        expWorkflowTestChannelOutwardAction::$deliveries = array();
        expWorkflowTestChannelOutwardAction::$refuse = array();
        $this->registry = new expWorkflowActionRegistry( array( 'channel' ), array( 'channel' => 'expWorkflowTestChannelOutwardAction' ) );
        $ledger = new expWorkflowDbOutwardLedger( $db );
        $gate = new expWorkflowOutwardGate( $ledger, function () { return true; } );
        // Test actions are registered here only; the watcher uses its default repository, engine and ini. D:add-workflow-jobs-and-timers/10
        expQueue::setHandler( 'expworkflow.action', new expWorkflowActionHandler( null, $this->registry, $ledger, $gate ) );
        expQueue::setHandler( 'expworkflow.watch', new expWorkflowWatchHandler() );
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.action', null );
        expQueue::setHandler( 'expworkflow.watch', null );
        parent::tearDown();
    }

    private function definition( $onEnter ): expWorkflowDefinition
    {
        $action = array( 'action' => 'channel', 'channels' => array( 'a', 'b', 'c' ) );
        $transition = array( 'id' => 'request_post', 'from' => 'start', 'to' => 'posting', 'by' => 'person' );
        $stage = array( 'id' => 'posting', 'kind' => 'waiting' );
        if ( $onEnter )
            $stage['on_enter'] = array( $action );
        else
            $transition['actions'] = array( $action );
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_fanout', 'name' => 'Fan-out', 'start' => 'start',
            'stages' => array(
                array( 'id' => 'start', 'kind' => 'draft' ),
                $stage,
                array( 'id' => 'posted', 'kind' => 'draft' ),
                array( 'id' => 'not_posted', 'kind' => 'draft' ),
            ),
            // The watcher of the entered stage fires that stage's job transitions whatever owns the action (jobs-and-timers D4):
            // the transition variant therefore has none, and the instance stays where the transition put it. D5
            'transitions' => array_merge( array( $transition ), $onEnter ? array(
                array( 'id' => 'post_done', 'from' => 'posting', 'to' => 'posted', 'by' => 'job', 'on' => 'done' ),
                array( 'id' => 'post_failed', 'from' => 'posting', 'to' => 'not_posted', 'by' => 'job', 'on' => 'failed' ),
            ) : array() ),
        ) );
    }

    /** Fires "request_post" on a fresh instance; returns the repository and the instance uuid. */
    private function fire( $onEnter ): array
    {
        $definition = $this->definition( $onEnter );
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_fanout', 1, 'published', 'Fan-out', '"
            . $db->escapeString( $definition->toJson() ) . "', " . self::SYSTEM_USER . ', 1000, 1000)' );
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Fan-out ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );

        $repository = new expWorkflowDbInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        $instance->definitionId = $definitionId;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'start';
        $instance->entered = $instance->created = $instance->modified = time();
        $instance = $repository->insert( $instance );

        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( null, $this->registry ) );
        $result = $engine->fire( $instance, $definition, 'request_post', 'system', array( 'userId' => self::SYSTEM_USER ) );
        self::assertTrue( $result->ok, $result->reason );
        self::assertSame( 'posting', $instance->stage );
        return array( $repository, $instance->uuid );
    }

    /** Runs jobs one by one; retries are made due at once, so the attempts run back to back until the queue is empty or $stop. */
    private function work( expWorkflowDbInstanceRepository $repository, $uuid, $stop = null ): void
    {
        for ( $i = 0; $i < 20; $i++ )
        {
            eZDB::instance()->query( "UPDATE expqueue_job SET run_after = 0 WHERE state = 'retry'" );
            ( new expQueueWorker( array( 'once' => true ) ) )->run();
            if ( $stop !== null && $repository->loadByUuid( $uuid )->stage !== $stop )
                return;
            $open = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM expqueue_job WHERE state NOT IN ( 'done', 'dead', 'cancelled' )" );
            if ( (int) $open[0]['n'] === 0 )
                return;
        }
    }

    private function actionJobState(): string
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT state FROM expqueue_job WHERE type = 'expworkflow.action'" );
        self::assertCount( 1, $rows );
        return $rows[0]['state'];
    }

    private function lastTransition( expWorkflowDbInstanceRepository $repository, $uuid ): string
    {
        $history = $repository->history( $repository->loadByUuid( $uuid )->id );
        return end( $history )->transition;
    }

    public function testOneDestinationFailsFiresDone(): void
    {
        expWorkflowTestChannelOutwardAction::$refuse = array( 'b' );
        list( $repository, $uuid ) = $this->fire( true );
        $this->work( $repository, $uuid, 'posting' );

        self::assertSame( 'done', $this->actionJobState() );
        self::assertSame( 'posted', $repository->loadByUuid( $uuid )->stage );
        self::assertSame( 'post_done', $this->lastTransition( $repository, $uuid ) );
        self::assertCount( 3, expWorkflowTestChannelOutwardAction::$deliveries );
        $kinds = array_map( function ( $e ) { return $e->kind; }, $repository->history( $repository->loadByUuid( $uuid )->id ) );
        self::assertContains( 'delivery', $kinds, 'the refusing channel is recorded' );
    }

    public function testEveryDestinationFailsFiresFailedAfterTheLastAttempt(): void
    {
        expWorkflowTestChannelOutwardAction::$refuse = array( 'a', 'b', 'c' );
        list( $repository, $uuid ) = $this->fire( true );
        $this->work( $repository, $uuid, 'posting' );

        self::assertSame( 'dead', $this->actionJobState() );
        self::assertSame( 'not_posted', $repository->loadByUuid( $uuid )->stage );
        self::assertSame( 'post_failed', $this->lastTransition( $repository, $uuid ) );
    }

    public function testEveryDestinationFailsOnATransitionLeavesItFired(): void
    {
        expWorkflowTestChannelOutwardAction::$refuse = array( 'a', 'b', 'c' );
        list( $repository, $uuid ) = $this->fire( false );
        $this->work( $repository, $uuid );

        self::assertSame( 'dead', $this->actionJobState() );
        $instance = $repository->loadByUuid( $uuid );
        self::assertNotSame( 'start', $instance->stage, 'the transition stays fired' );
        $transitions = array_map( function ( $e ) { return $e->transition; }, $repository->history( $instance->id ) );
        self::assertContains( 'request_post', $transitions );
        self::assertNotContains( 'post_failed', $transitions, 'a transition action never fires the stage failed transition (D5)' );
    }
}
