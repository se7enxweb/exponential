<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * State assignments through the real listener, expqueue and worker on the throwaway database: a state rule starts its
 * workflow, a state transition moves a waiting instance. Skipped without the exp_test account, like its siblings.
 * D:add-workflow-object-state-trigger/3, /5, /6
 *
 * @group database
 */
class expWorkflowStateTriggerTest extends expWorkflowDatabaseTestCase
{
    const USER = 14;

    /** @var expWorkflowDbInstanceRepository */
    private $repo;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        expQueue::setHandler( 'expworkflow.check', new expWorkflowCheckHandler() );
        $this->repo = new expWorkflowDbInstanceRepository();

        // The state group the editors set by hand.
        expWorkflowStateSync::ensure( new expWorkflowDefinition( array(
            'identifier' => 'expwf_rights', 'name' => 'Rights', 'start' => 'pending', 'state_group' => 'rights',
            'stages' => array( array( 'id' => 'pending' ), array( 'id' => 'cleared' ) ) ) ) );
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.check', null );
        parent::tearDown();
    }

    private function publish( expWorkflowDefinition $definition ): int
    {
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( 'INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES (\''
            . $definition->identifier() . "', 1, 'published', 'Test', '" . $db->escapeString( $definition->toJson() ) . "', " . self::USER . ', 1000, 1000)' );
        return (int) $db->lastSerialID( 'expwf_definition', 'id' );
    }

    /** "Publication check": starts by state, has no state transition of its own. */
    private function legal(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_legal', 'name' => 'Publication check', 'start' => 'review',
            'stages' => array( array( 'id' => 'review', 'kind' => 'waiting' ), array( 'id' => 'cleared', 'kind' => 'waiting' ) ),
            'transitions' => array( array( 'id' => 'clear', 'from' => 'review', 'to' => 'cleared', 'by' => 'person' ) ),
        ) );
    }

    /** Waits in "wait" for rights/cleared. */
    private function waiting(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_wait', 'name' => 'Rights check', 'start' => 'wait',
            'stages' => array( array( 'id' => 'wait', 'kind' => 'waiting' ), array( 'id' => 'ok', 'kind' => 'waiting' ) ),
            'transitions' => array( array( 'id' => 'cleared', 'from' => 'wait', 'to' => 'ok', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ) ),
        ) );
    }

    private function stateRule(): void
    {
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'expwf_legal', 'class' => 'folder', 'start_state' => 'rights/cleared' ) ) );
    }

    private function object(): eZContentObject
    {
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::USER ), self::USER );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::USER,
            'attributes' => array( 'name' => 'State trigger ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        return $object;
    }

    private function running( $definitionId, $objectId, $version, $stage ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = bin2hex( random_bytes( 16 ) );
        $i->definitionId = $definitionId;
        $i->objectId = $objectId;
        $i->version = $version;
        $i->stage = $stage;
        $i->entered = $i->created = $i->modified = time() - 10;
        return $this->repo->insert( $i );
    }

    private function assign( $objectId, $group, $state ): void
    {
        $stateObject = eZContentObjectStateGroup::fetchByIdentifier( $group )->stateByIdentifier( $state );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::USER ), self::USER, eZUser::NO_SESSION_REGENERATE );
        eZContentOperationCollection::updateObjectState( $objectId, array( (int) $stateObject->attribute( 'id' ) ) );
    }

    private function work(): void
    {
        for ( $i = 0; $i < 6; $i++ )
            ( new expQueueWorker( array( 'once' => true ) ) )->run();
    }

    private function jobCount(): int
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM expqueue_job WHERE type = 'expworkflow.check'" );
        return (int) $rows[0]['n'];
    }

    /** Scenario: Legal team clears rights; History of a state start */
    public function testStateStartsTheBoundWorkflowAndIsRecorded(): void
    {
        $this->publish( $this->legal() );
        $this->stateRule();
        $object = $this->object();
        $id = (int) $object->attribute( 'id' );

        $this->assign( $id, 'rights', 'cleared' );
        self::assertNull( $this->repo->runningForObject( $id ), 'the start happens in a worker, not in the request' );
        $this->work();

        $instance = $this->repo->runningForObject( $id );
        self::assertNotNull( $instance );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( (int) $object->attribute( 'current_version' ), (int) $instance->version );
        $history = $this->repo->history( $instance->id );
        self::assertSame( 'state', $history[0]->firedBy );
        self::assertSame( 'state_start:rights/cleared', $history[0]->note );
        self::assertSame( self::USER, (int) $history[0]->userId );
    }

    /**
     * Runs $work as a new user whose only role may assign states and read content, not start workflows. The owner decided:
     * starting by state does not ask the expworkflow/start policy.
     */
    private function asEditor( callable $work ): void
    {
        $login = 'expwf-state-' . bin2hex( random_bytes( 3 ) );
        $userObject = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user', 'parent_node_id' => 12, 'creator_id' => self::USER,
            'attributes' => array( 'first_name' => 'State test', 'last_name' => $login,
                'user_account' => $login . '|' . $login . '@example.invalid|'
                    . eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|'
                    . eZUser::passwordHashTypeName( eZUser::hashType() ) ) ) );
        self::assertInstanceOf( eZContentObject::class, $userObject );
        $userId = (int) $userObject->attribute( 'id' );
        $role = eZRole::create( 'expwf state test ' . $login );
        $role->store();
        $role->appendPolicy( 'state', 'assign', array() );
        $role->appendPolicy( 'content', 'read', array() );
        $role->assignToUser( $userId );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userId );
        eZContentObject::clearCache();
        try
        {
            $work( $userId );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::USER ), self::USER, eZUser::NO_SESSION_REGENERATE );
            eZRole::removeRole( $role->attribute( 'id' ) );
            eZRole::expireCache();
            eZContentObjectOperations::remove( $userId );
            eZUser::purgeUserCacheByUserId( $userId );
        }
    }

    /** Scenario: Legal team clears rights, as an editor who may assign states but not start workflows; History of a state start */
    public function testStartDoesNotAskTheStartPolicy(): void
    {
        $this->publish( $this->legal() );
        $this->stateRule();
        $id = (int) $this->object()->attribute( 'id' );
        $this->asEditor( function ( $editorId ) use ( $id )
        {
            self::assertNotSame( self::USER, $editorId );
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $editorId ), $editorId, eZUser::NO_SESSION_REGENERATE );
            $state = eZContentObjectStateGroup::fetchByIdentifier( 'rights' )->stateByIdentifier( 'cleared' );
            eZContentOperationCollection::updateObjectState( $id, array( (int) $state->attribute( 'id' ) ) );
            $this->work();
            $instance = $this->repo->runningForObject( $id );
            self::assertNotNull( $instance );
            $history = $this->repo->history( $instance->id );
            self::assertSame( $editorId, (int) $history[0]->userId );
            self::assertNotSame( self::USER, (int) $history[0]->userId );
        } );
    }

    /** Stale assignment or late retry: the object no longer holds the state at worker time. */
    public function testStaleStateStartsNothing(): void
    {
        $this->publish( $this->legal() );
        $this->stateRule();
        $id = (int) $this->object()->attribute( 'id' );
        $this->assign( $id, 'rights', 'cleared' );
        $this->assign( $id, 'rights', 'pending' ); // before the worker runs
        $this->work();
        self::assertNull( $this->repo->runningForObject( $id ) );
    }

    /** A rule naming a state of the workflow's own stage group never starts it. */
    public function testOwnStageGroupRuleNeverStarts(): void
    {
        $this->publish( $this->legal() );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'expwf_legal', 'class' => 'folder', 'start_state' => 'wf_expwf_legal/cleared' ) ) );
        $id = (int) $this->object()->attribute( 'id' );
        $this->assign( $id, 'wf_expwf_legal', 'cleared' );
        $this->work();
        self::assertNull( $this->repo->runningForObject( $id ) );
    }

    /** An archived object gets no workflow. */
    public function testArchivedObjectStartsNothing(): void
    {
        $this->publish( $this->legal() );
        $this->stateRule();
        $id = (int) $this->object()->attribute( 'id' );
        $this->assign( $id, 'rights', 'cleared' );
        eZDB::instance()->query( 'UPDATE ezcontentobject SET status = ' . eZContentObject::STATUS_ARCHIVED . ' WHERE id = ' . $id );
        eZContentObject::clearCache();
        $this->work();
        self::assertNull( $this->repo->runningForObject( $id ) );
    }

    /** Without expqueue the listener writes a warning and queues nothing. */
    public function testListenerWithoutQueueQueuesNothing(): void
    {
        $this->publish( $this->legal() );
        $this->stateRule();
        $id = (int) $this->object()->attribute( 'id' );
        $state = eZContentObjectStateGroup::fetchByIdentifier( 'rights' )->stateByIdentifier( 'cleared' );
        $queue = new expWorkflowArrayQueue();
        $queue->available = false;
        expWorkflowStateTriggerListener::onStateAssign( $id, array( (int) $state->attribute( 'id' ) ), $queue );
        self::assertSame( array(), $queue->jobs );
        self::assertSame( 0, $this->jobCount() );
    }

    /** Scenario: Already running */
    public function testNoSecondInstanceWhileOneRuns(): void
    {
        $this->publish( $this->legal() );
        $this->stateRule();
        $id = (int) $this->object()->attribute( 'id' );
        $this->assign( $id, 'rights', 'cleared' );
        $this->work();
        $this->assign( $id, 'rights', 'pending' );
        $this->assign( $id, 'rights', 'cleared' );
        $this->work();
        self::assertCount( 1, $this->repo->allRunningForObject( $id ) );
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS n FROM expwf_instance WHERE object_id = ' . $id );
        self::assertSame( 1, (int) $rows[0]['n'] );
    }

    /** Scenario: State already held */
    public function testAssigningAHeldStateQueuesNothing(): void
    {
        $this->publish( $this->legal() );
        $this->stateRule();
        $id = (int) $this->object()->attribute( 'id' );
        $this->assign( $id, 'rights', 'cleared' );
        $before = $this->jobCount();
        self::assertGreaterThan( 0, $before );
        $this->assign( $id, 'rights', 'cleared' );
        self::assertSame( $before, $this->jobCount() );
    }

    /** An assignment no rule and no running instance cares about queues no job. */
    public function testIrrelevantAssignmentQueuesNothing(): void
    {
        $id = (int) $this->object()->attribute( 'id' );
        $this->assign( $id, 'rights', 'cleared' );
        self::assertSame( 0, $this->jobCount() );
    }

    /** Scenario: State set while waiting; Several running versions */
    public function testEveryWaitingInstanceOfTheObjectMovesOn(): void
    {
        $definitionId = $this->publish( $this->waiting() );
        $id = (int) $this->object()->attribute( 'id' );
        $first = $this->running( $definitionId, $id, 1, 'wait' );
        $second = $this->running( $definitionId, $id, 2, 'wait' );

        $this->assign( $id, 'rights', 'cleared' );
        $this->work();

        foreach ( array( $first, $second ) as $instance )
        {
            self::assertSame( 'ok', $this->repo->load( $instance->id )->stage );
            $history = $this->repo->history( $instance->id );
            self::assertSame( 'state', end( $history )->firedBy );
        }
    }

    /** Scenario: Stage state set by hand */
    public function testOwnStageGroupNeverStartsOrFires(): void
    {
        $legalId = $this->publish( $this->legal() );
        $this->stateRule();
        $id = (int) $this->object()->attribute( 'id' );
        $instance = $this->running( $legalId, $id, 1, 'review' );
        expWorkflowStateSync::setState( $id, $this->legal(), 'review' );

        $this->assign( $id, 'wf_expwf_legal', 'cleared' );
        $this->work();

        $fresh = $this->repo->load( $instance->id );
        self::assertSame( 'review', $fresh->stage );
        self::assertSame( 'cleared', $fresh->driftState );
        self::assertCount( 1, $this->repo->allRunningForObject( $id ) );
    }
}
