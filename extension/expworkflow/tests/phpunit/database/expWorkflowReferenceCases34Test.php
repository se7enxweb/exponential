<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Reference cases 3 (AI draft, success and failure) and 4 (approved, published at a date, expired at a date with a
 * reminder) end to end on the throwaway database with the real actions (notify, hide, expai.draft). Case 3 stands in for the provider
 * only: the expai request is a queue job of a test handler that feeds a canned answer to the real applier, whose kernel
 * write is stubbed. The clock is moved by setting the due times
 * (and the attribute dates) into the past; an in-process expQueueWorker runs the jobs. Skipped without the exp_test
 * account, like its siblings. D:add-workflow-jobs-and-timers/4
 *
 * @group database
 */
class expWorkflowReferenceCases34Test extends expWorkflowDatabaseTestCase
{
    const SYSTEM_USER = 14;

    /** @var expWorkflowActionRegistry */
    private $registry;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_timer', 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();

        $this->registry = expWorkflowActionRegistry::fromIni();
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( null, $this->registry ) );
        expQueue::setHandler( 'expworkflow.action', new expWorkflowActionHandler( null, $this->registry ) );
        expQueue::setHandler( 'expworkflow.watch', new expWorkflowWatchHandler() );
        expQueue::setHandler( 'expworkflow.timer', new expWorkflowTimerHandler( $repository, null, $engine, null, self::SYSTEM_USER ) );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
    }

    protected function tearDown(): void
    {
        foreach ( array( 'expworkflow.action', 'expworkflow.watch', 'expworkflow.timer', 'expworkflow.test_expai' ) as $type )
            expQueue::setHandler( $type, null );
        parent::tearDown();
    }

    private function install( expWorkflowDefinition $definition, $identifier, $name ): int
    {
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('$identifier', 1, 'published', '$name', '"
            . $db->escapeString( $definition->toJson() ) . "', " . self::SYSTEM_USER . ', 1000, 1000)' );
        return (int) $db->lastSerialID( 'expwf_definition', 'id' );
    }

    private function instanceAt( $definitionId, eZContentObject $object, $stage ): expWorkflowInstance
    {
        $instance = new expWorkflowInstance();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        $instance->definitionId = $definitionId;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = $stage;
        $instance->entered = $instance->created = $instance->modified = time();
        return ( new expWorkflowDbInstanceRepository() )->insert( $instance );
    }

    /**
     * Runs jobs one by one until $done() is true; the number of passes is capped. Deferred watches are made due at
     * once: a watch that ran before the job it waits for defers by [Runtime] WatchInterval (30 s), past the last pass.
     * Timer jobs keep their time, the clock of case 4 is moved through the timer rows.
     */
    private function work( callable $done ): void
    {
        for ( $i = 0; $i < 10 && !$done(); $i++ )
        {
            eZDB::instance()->query( "UPDATE expqueue_job SET run_after = 0 WHERE state = 'retry' AND type = 'expworkflow.watch'" );
            $worker = new expQueueWorker( array( 'once' => true ) );
            $worker->run();
        }
    }

    // ---- Case 3: AI draft ----

    /**
     * The real expai.draft action, its request port replaced: the "expai job" is a queue job of a test handler that
     * answers with $answer through the real applier (kernel write stubbed), or with an empty answer for the failure.
     */
    private function useRealDraftAction( $answer ): void
    {
        if ( !class_exists( 'expAiQueue' ) || !interface_exists( 'expAiRequestApplier' ) )
            self::markTestSkipped( 'expai not installed' );
        $port = new class implements expWorkflowExpAiRequestPort {
            public $answer = '';
            public function request( $alias, array $request, array $options )
            {
                $job = expQueue::enqueue( 'expworkflow.test_expai', array( 'answer' => $this->answer, 'params' => $options['apply_params'] ), array( 'priority' => 100 ) );
                return (string) $job->attribute( 'uuid' );
            }
        };
        $port->answer = $answer;
        expQueue::setHandler( 'expworkflow.test_expai', new class implements expQueueHandler {
            public function run( expQueueJob $job, expQueueContext $context )
            {
                $payload = $job->payloadArray();
                $applier = new class extends expWorkflowExpAiDraftApplier {
                    protected function isDraft( $objectId, $version ) { return true; }
                    protected function write( $objectId, $language, $target, $html, array $options )
                    {
                        return array( 'version' => (int) $options['reuse_version'], 'written' => array( $target ), 'errors' => array(), 'skipped' => array() );
                    }
                };
                try
                {
                    return expQueueResult::done( $applier->apply( $job, array( 'text' => $payload['answer'] ), $payload['params'], $context ) );
                }
                catch ( expQueuePermanentException $e )
                {
                    return expQueueResult::fail( $e->getMessage(), $e->errorClass );
                }
            }
        } );
        $this->registry = new class( $this->registry, new expWorkflowExpAiDraftAction( $port ) ) extends expWorkflowActionRegistry {
            private expWorkflowActionRegistry $inner;
            private expWorkflowAction $draft;
            public function __construct( expWorkflowActionRegistry $inner, expWorkflowAction $draft )
            {
                $this->inner = $inner;
                $this->draft = $draft;
                parent::__construct( $inner->names(), array() );
            }
            public function hasClass( $name ) { return $name === 'expai.draft' || $this->inner->hasClass( $name ); }
            public function get( $name ) { return $name === 'expai.draft' ? $this->draft : $this->inner->get( $name ); }
        };
        expQueue::setHandler( 'expworkflow.action', new expWorkflowActionHandler( null, $this->registry ) );
    }

    /** @return array [ repository, instance uuid, action job uuid ] */
    private function runCase3( $answer ): array
    {
        $this->useRealDraftAction( $answer );
        $action = 'expai.draft';
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_case3', 'name' => 'Case 3', 'start' => 'start',
            'stages' => array(
                array( 'id' => 'start', 'kind' => 'draft' ),
                // an action's parameters stand beside `action` in the entry (expWorkflowActionPlanner::plan())
                array( 'id' => 'ai_draft', 'kind' => 'waiting', 'on_enter' => array( array( 'action' => $action,
                    'prompt' => 'Write about bees', 'target_attribute' => 'description' ) ) ),
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'write_manually', 'kind' => 'draft' ),
            ),
            'transitions' => array(
                array( 'id' => 'request_draft', 'from' => 'start', 'to' => 'ai_draft', 'by' => 'person' ),
                array( 'id' => 'draft_ready', 'from' => 'ai_draft', 'to' => 'draft', 'by' => 'job', 'on' => 'done' ),
                array( 'id' => 'draft_failed', 'from' => 'ai_draft', 'to' => 'write_manually', 'by' => 'job', 'on' => 'failed' ),
            ),
        ) );
        $definitionId = $this->install( $definition, 'expwf_case3', 'Case 3' );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Case 3 ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $repository = new expWorkflowDbInstanceRepository();
        $instance = $this->instanceAt( $definitionId, $object, 'start' );

        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( null, $this->registry ) );
        $result = $engine->fire( $instance, $definition, 'request_draft', 'system', array( 'userId' => self::SYSTEM_USER ) );
        self::assertTrue( $result->ok, $result->reason );
        self::assertSame( 'ai_draft', $instance->stage );
        self::assertNotSame( '', $instance->waitJob );

        $uuid = $instance->uuid;
        $this->work( function () use ( $repository, $uuid ) { return $repository->loadByUuid( $uuid )->stage !== 'ai_draft'; } );
        return array( $repository, $uuid, $instance->waitJob );
    }

    public function testAiDraftSuccess(): void
    {
        list( $repository, $uuid, $jobUuid ) = $this->runCase3( 'Bees make honey.' );
        self::assertSame( 'done', ( new expWorkflowExpQueue() )->state( $jobUuid ) );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'draft', $instance->stage );
        $history = $repository->history( $instance->id );
        $last = end( $history );
        self::assertSame( 'draft_ready', $last->transition );
        // The source passed to fire() stays the action job; the followed expai job is the one that ended.
        self::assertSame( $jobUuid, $last->jobUuid );
    }

    public function testAiDraftFailure(): void
    {
        list( $repository, $uuid, $jobUuid ) = $this->runCase3( '' );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'write_manually', $instance->stage );
        $history = $repository->history( $instance->id );
        $last = end( $history );
        self::assertSame( 'draft_failed', $last->transition );
        self::assertSame( $jobUuid, $last->jobUuid );
        $rows = eZDB::instance()->arrayQuery( "SELECT state FROM expqueue_job WHERE type = 'expworkflow.test_expai'" );
        self::assertSame( 'dead', $rows[0]['state'] );
    }

    // ---- Case 4: publish at a date, expire at a date, reminder ----

    private function datesDefinition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_case4', 'name' => 'Case 4', 'start' => 'review',
            'stages' => array(
                array( 'id' => 'review', 'kind' => 'waiting' ),
                array( 'id' => 'approved', 'kind' => 'waiting' ),
                array( 'id' => 'published', 'kind' => 'published' ),
                array( 'id' => 'expired', 'kind' => 'closed', 'on_enter' => array( array( 'action' => 'hide' ) ) ),
            ),
            'transitions' => array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'approved', 'by' => 'person' ),
                array( 'id' => 'publish', 'from' => 'approved', 'to' => 'published', 'by' => 'timer',
                       'at' => array( 'attribute' => 'publish_at', 'fallback' => 'never' ) ),
                array( 'id' => 'expire', 'from' => 'published', 'to' => 'expired', 'by' => 'timer',
                       'at' => array( 'attribute' => 'expiry_at', 'fallback' => 'never' ),
                       'remind' => array( 'before' => 'P2D', 'to' => 'owner' ) ),
            ),
        ) );
    }

    /** A class with two datetime attributes; returns the class attribute ids by identifier. */
    private function createDatesClass( $identifier ): array
    {
        $class = eZContentClass::create( self::SYSTEM_USER, array( 'identifier' => $identifier, 'name' => $identifier,
            'contentobject_name' => '<name>', 'is_container' => 0, 'version' => 0 ) );
        $class->store();
        $ids = array();
        foreach ( array( 'name' => 'ezstring', 'publish_at' => 'ezdatetime', 'expiry_at' => 'ezdatetime' ) as $attributeIdentifier => $datatype )
        {
            $attribute = eZContentClassAttribute::create( $class->attribute( 'id' ), $datatype,
                array( 'identifier' => $attributeIdentifier, 'name' => $attributeIdentifier, 'version' => 0 ) );
            $attribute->store();
            $ids[$attributeIdentifier] = (int) $attribute->attribute( 'id' );
        }
        return $ids;
    }

    private function setDate( eZContentObject $object, $classAttributeId, $timestamp ): void
    {
        eZDB::instance()->query( 'UPDATE ezcontentobject_attribute SET data_int = ' . (int) $timestamp
            . ' WHERE contentobject_id = ' . (int) $object->attribute( 'id' ) . ' AND contentclassattribute_id = ' . (int) $classAttributeId );
        eZContentObject::clearCache( array( (int) $object->attribute( 'id' ) ) );
    }

    /** Moves the clock: the pending rows of the kind (and their jobs) become due a minute ago. */
    private function moveClock( expWorkflowInstance $instance, $kind ): void
    {
        $db = eZDB::instance();
        $past = time() - 60;
        $rows = $db->arrayQuery( 'SELECT id, job_uuid FROM expwf_timer WHERE instance_id = ' . (int) $instance->id
            . " AND state = 'pending' AND kind = '$kind'" );
        self::assertNotEmpty( $rows, "a pending $kind row" );
        foreach ( $rows as $row )
        {
            $db->query( 'UPDATE expwf_timer SET due = ' . $past . ' WHERE id = ' . (int) $row['id'] );
            $db->query( 'UPDATE expqueue_job SET run_after = ' . $past . ", state = 'ready', ready_since = " . time()
                . " WHERE uuid = '" . $db->escapeString( $row['job_uuid'] ) . "' AND state = 'queued'" );
        }
    }

    /** @return array[] expwf_timer rows of the instance, by id */
    private function timers( expWorkflowInstance $instance ): array
    {
        return eZDB::instance()->arrayQuery( 'SELECT * FROM expwf_timer WHERE instance_id = ' . (int) $instance->id . ' ORDER BY id' );
    }

    public function testApprovedPublishedAtDateExpiredAtDateWithReminder(): void
    {
        $identifier = 'expwf_dates_' . substr( md5( uniqid( '', true ) ), 0, 8 );
        $attributeIds = $this->createDatesClass( $identifier );
        $definition = $this->datesDefinition();
        $definitionId = $this->install( $definition, 'expwf_case4', 'Case 4' );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => $identifier, 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Case 4 ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );

        $now = time();
        $this->setDate( $object, $attributeIds['publish_at'], $now + 86400 );
        $this->setDate( $object, $attributeIds['expiry_at'], $now + 3 * 86400 );

        $repository = new expWorkflowDbInstanceRepository();
        $instance = $this->instanceAt( $definitionId, $object, 'review' );
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( null, $this->registry ) );
        $options = array( 'userId' => self::SYSTEM_USER );

        // 1. Approved: one pending publish row, due at the attribute date.
        $result = $engine->fire( $instance, $definition, 'approve', 'system', $options );
        self::assertTrue( $result->ok, $result->reason );
        self::assertSame( 'approved', $instance->stage );
        $rows = $this->timers( $instance );
        self::assertCount( 1, $rows );
        self::assertSame( 'publish', $rows[0]['transition'] );
        self::assertSame( $now + 86400, (int) $rows[0]['due'] );

        // 2. The publish date passes: the timer job fires, the stage is published, expire and its reminder are scheduled.
        $this->setDate( $object, $attributeIds['publish_at'], $now - 60 );
        $this->moveClock( $instance, 'fire' );
        $uuid = $instance->uuid;
        $this->work( function () use ( $repository, $uuid ) { return $repository->loadByUuid( $uuid )->stage === 'published'; } );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'published', $instance->stage );
        $byTransition = array();
        foreach ( $this->timers( $instance ) as $row )
            $byTransition[$row['transition'] . ':' . $row['kind'] . ':' . $row['state']] = (int) $row['due'];
        self::assertArrayHasKey( 'publish:fire:fired', $byTransition );
        self::assertArrayHasKey( 'expire:fire:pending', $byTransition );
        self::assertArrayHasKey( 'expire:remind:pending', $byTransition );
        self::assertSame( 2 * 86400, $byTransition['expire:fire:pending'] - $byTransition['expire:remind:pending'], 'the reminder is two days before' );

        // 3. Two days before expiry: the reminder row fires and the notify action runs; the stage stays.
        $this->moveClock( $instance, 'remind' );
        $items = function () use ( $instance )
        {
            return eZDB::instance()->arrayQuery( "SELECT id, status FROM ezcollab_item WHERE type_identifier = 'expworkflow' AND data_text2 = 'notify' AND data_int3 = " . (int) $instance->id );
        };
        $reminderJob = function ()
        {
            $rows = eZDB::instance()->arrayQuery( "SELECT state FROM expqueue_job WHERE type = 'expworkflow.action' AND payload LIKE '%\"notify\"%'" );
            return $rows && $rows[0]['state'] === 'done';
        };
        $this->work( $reminderJob );
        self::assertTrue( $reminderJob(), 'the reminder job ended done' );
        $rows = $items();
        self::assertCount( 1, $rows );
        self::assertSame( eZCollaborationItem::STATUS_INACTIVE, (int) $rows[0]['status'] );
        $links = eZDB::instance()->arrayQuery( 'SELECT participant_id FROM ezcollab_item_participant_link WHERE collaboration_id = ' . (int) $rows[0]['id'] );
        self::assertContains( self::SYSTEM_USER, array_map( 'intval', array_column( $links, 'participant_id' ) ), 'the owner is a participant' );
        self::assertSame( 'published', $repository->loadByUuid( $uuid )->stage );

        // 4. The expiry date passes: the stage is expired and the hide action job ends done.
        $this->setDate( $object, $attributeIds['expiry_at'], $now - 60 );
        $this->moveClock( $instance, 'fire' );
        $hideDone = function ()
        {
            $rows = eZDB::instance()->arrayQuery( "SELECT state FROM expqueue_job WHERE type = 'expworkflow.action' AND payload LIKE '%\"hide\"%'" );
            return $rows && $rows[0]['state'] === 'done';
        };
        $this->work( $hideDone );
        self::assertTrue( $hideDone(), 'the hide job ran' );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'expired', $instance->stage );
        $hidden = array();
        foreach ( eZContentObjectTreeNode::fetchByContentObjectID( (int) $object->attribute( 'id' ) ) as $node )
            $hidden[] = (bool) $node->attribute( 'is_hidden' );
        self::assertNotEmpty( $hidden );
        self::assertNotContains( false, $hidden, 'the hide action hid every node' );
        self::assertInstanceOf( eZContentObject::class, eZContentObject::fetch( (int) $object->attribute( 'id' ) ), 'the object is kept' );

        $path = array();
        foreach ( $repository->history( $instance->id ) as $entry )
            $path[] = $entry->fromStage . '>' . $entry->toStage . ':' . $entry->transition . ':' . $entry->firedBy;
        self::assertSame( array( 'review>approved:approve:system', 'approved>published:publish:timer',
                                 'published>expired:expire:timer' ), $path );
    }
}
