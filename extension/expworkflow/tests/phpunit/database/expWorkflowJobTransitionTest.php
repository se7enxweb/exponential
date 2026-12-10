<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * A job stage through real expqueue on the throwaway database: entering "AI draft" enqueues the action job and the
 * watcher, an in-process expQueueWorker runs them, and the watcher fires "done" or "failed". Skipped without the
 * exp_test account, like its siblings. D:add-workflow-jobs-and-timers/4
 *
 * @group database
 */
class expWorkflowJobTransitionTest extends expWorkflowDatabaseTestCase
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
        require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestjobaction.php';
        require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestfailjobaction.php';
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();

        $this->registry = new expWorkflowActionRegistry( array( 'test_job', 'test_job_fail' ),
            array( 'test_job' => 'expWorkflowTestJobAction', 'test_job_fail' => 'expWorkflowTestFailJobAction' ) );
        // Test actions are registered here only; the watcher uses its default repository, engine and ini. D:add-workflow-jobs-and-timers/10
        expQueue::setHandler( 'expworkflow.action', new expWorkflowActionHandler( null, $this->registry ) );
        expQueue::setHandler( 'expworkflow.watch', new expWorkflowWatchHandler() );
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.action', null );
        expQueue::setHandler( 'expworkflow.watch', null );
        parent::tearDown();
    }

    private function definition( $action ): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_jobtr', 'name' => 'Job transition', 'start' => 'start',
            'stages' => array(
                array( 'id' => 'start', 'kind' => 'draft' ),
                array( 'id' => 'ai_draft', 'kind' => 'waiting', 'on_enter' => array( array( 'action' => $action ) ) ),
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'write_manually', 'kind' => 'draft' ),
            ),
            'transitions' => array(
                array( 'id' => 'request_draft', 'from' => 'start', 'to' => 'ai_draft', 'by' => 'person' ),
                array( 'id' => 'draft_ready', 'from' => 'ai_draft', 'to' => 'draft', 'by' => 'job', 'on' => 'done' ),
                array( 'id' => 'draft_failed', 'from' => 'ai_draft', 'to' => 'write_manually', 'by' => 'job', 'on' => 'failed' ),
            ),
        ) );
    }

    /** Instance in "AI draft" with its action job and watcher queued. */
    private function enterAiDraft( $action ): array
    {
        $definition = $this->definition( $action );
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_jobtr', 1, 'published', 'Job transition', '"
            . $db->escapeString( $definition->toJson() ) . "', " . self::SYSTEM_USER . ', 1000, 1000)' );
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Job transition ' . uniqid() ) ) );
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
        self::assertTrue( $instance->isRunning() );

        // The registry is injected: the ini of a test run lists no test actions.
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( null, $this->registry ) );
        $result = $engine->fire( $instance, $definition, 'request_draft', 'system', array( 'userId' => self::SYSTEM_USER ) );
        self::assertTrue( $result->ok, $result->reason );
        self::assertSame( 'ai_draft', $instance->stage );
        self::assertNotSame( '', $instance->waitJob, 'the stage waits for its action job' );
        return array( $repository, $instance->uuid, $instance->waitJob );
    }

    /** Runs jobs one by one (the action first by priority, then the watcher) until the instance leaves $from. */
    private function work( expWorkflowDbInstanceRepository $repository, $uuid, $from ): void
    {
        for ( $i = 0; $i < 6; $i++ )
        {
            $worker = new expQueueWorker( array( 'once' => true ) );
            $worker->run();
            if ( $repository->loadByUuid( $uuid )->stage !== $from )
                return;
        }
    }

    public function testDraftWritten(): void
    {
        list( $repository, $uuid, $jobUuid ) = $this->enterAiDraft( 'test_job' );
        $this->work( $repository, $uuid, 'ai_draft' );

        self::assertSame( 'done', ( new expWorkflowExpQueue() )->state( $jobUuid ) );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'draft', $instance->stage );
        $history = $repository->history( $instance->id );
        $last = end( $history );
        self::assertSame( 'draft_ready', $last->transition );
        self::assertSame( 'job', $last->firedBy );
        self::assertSame( $jobUuid, $last->jobUuid );
    }

    public function testDraftFailed(): void
    {
        list( $repository, $uuid, $jobUuid ) = $this->enterAiDraft( 'test_job_fail' );
        $this->work( $repository, $uuid, 'ai_draft' );

        self::assertSame( 'dead', ( new expWorkflowExpQueue() )->state( $jobUuid ) );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'write_manually', $instance->stage );
        $history = $repository->history( $instance->id );
        $last = end( $history );
        self::assertSame( 'draft_failed', $last->transition );
        self::assertSame( 'job', $last->firedBy );
        self::assertSame( $jobUuid, $last->jobUuid );
    }
}
