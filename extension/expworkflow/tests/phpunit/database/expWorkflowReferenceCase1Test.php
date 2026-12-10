<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Reference case 1 end to end on the throwaway database: draft, review, a send-back, review again, approved,
 * published. Skipped without the exp_test account, like its siblings. D:add-workflow-runtime/12
 *
 * The commands start and fire need eZScript and cannot run in-process. The test drives what they drive: the gate
 * type starts and submits (as publishing does), the inbox handler fires send_back and approve (as the admin inbox
 * does), and the last step calls expWorkflowEngine::fire() with the user's access exactly as cmdFire() does.
 *
 * @group database
 */
class expWorkflowReferenceCase1Test extends expWorkflowDatabaseTestCase
{
    const GROUP = 12;
    const AUTHOR = 10;
    const REVIEWER = 14;

    protected function setUp(): void
    {
        parent::setUp();
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        eZCollaborationItemHandler::instantiate( 'expworkflow' );
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_case1', 'name' => 'Case 1', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'waiting', 'assignee' => array( 'groups' => array( self::GROUP ) ) ),
                array( 'id' => 'approved', 'kind' => 'waiting' ),
                array( 'id' => 'published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'comment' => 'required' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'approved', 'by' => 'person' ),
                array( 'id' => 'publish', 'from' => 'approved', 'to' => 'published', 'by' => 'person' ),
            ),
        ) );
    }

    private function install(): void
    {
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_case1', 1, 'published', 'Case 1', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'expwf_case1', 'class' => 'folder' ) ) );
    }

    private function actAs( $userId ): void
    {
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId );
    }

    /** One publish attempt: a workflow process for the version, run by the gate as the publish operation does. */
    private function publishAttempt( eZContentObject $object, $versionNo )
    {
        $process = eZWorkflowProcess::create( uniqid( 'case1', true ), array( 'workflow_id' => 0, 'object_id' => (int) $object->attribute( 'id' ), 'version' => $versionNo ) );
        $process->store();
        return array( $process, ( new expWorkflowGateType() )->execute( $process, null ) );
    }

    private function instance( eZContentObject $object, $versionNo )
    {
        $repository = new expWorkflowDbInstanceRepository();
        $id = (int) $object->attribute( 'id' );
        return $repository->runningForVersion( $id, $versionNo ) ?: $repository->newestFinishedForVersion( $id, $versionNo );
    }

    /** The inbox Fire action of the reviewer, as the collaboration view posts it. */
    private function inboxFire( expWorkflowInstance $instance, $transition, $comment ): void
    {
        $http = eZHTTPTool::instance();
        $http->setPostVariable( 'CollaborationAction_Fire', '1' );
        $http->setPostVariable( 'Collaboration_TransitionID', $transition );
        $http->setPostVariable( 'Collaboration_Comment', $comment );
        $this->actAs( self::REVIEWER );
        $item = eZCollaborationItem::fetch( (int) $instance->collabId );
        self::assertNotNull( $item, 'the review stage has an inbox item' );
        $module = new eZModule( 'collaboration', 'collaboration/action', 'collaboration' );
        eZCollaborationItemHandler::instantiate( 'expworkflow' )->handleCustomAction( $module, $item );
    }

    private function stateOf( $objectId )
    {
        eZContentObject::clearCache( array( (int) $objectId ) );
        $ids = array_map( 'intval', eZContentObject::fetch( (int) $objectId )->attribute( 'state_id_array' ) );
        foreach ( eZContentObjectStateGroup::fetchByIdentifier( 'wf_expwf_case1' )->states() as $state )
        {
            if ( in_array( (int) $state->attribute( 'id' ), $ids, true ) )
                return $state->attribute( 'identifier' );
        }
        return null;
    }

    public function testDraftReviewSendBackReviewApprovedPublished(): void
    {
        $this->install();
        $this->actAs( self::AUTHOR );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::REVIEWER,
            'attributes' => array( 'name' => 'Case 1 ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $objectId = (int) $object->attribute( 'id' );
        $version = $object->createNewVersion();
        $versionNo = (int) $version->attribute( 'version' );

        // 1. The author sends for publishing: the gate starts the workflow (draft) and submits it (review).
        list( $first, $status ) = $this->publishAttempt( $object, $versionNo );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $status );
        $instance = $this->instance( $object, $versionNo );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( 'review', $this->stateOf( $objectId ) );

        // 2. The reviewer sends it back from the inbox; the cron re-run of the process cancels to draft.
        $this->inboxFire( $instance, 'send_back', 'please revise' );
        $instance = $this->instance( $object, $versionNo );
        self::assertSame( 'draft', $instance->stage );
        self::assertSame( 'draft', $this->stateOf( $objectId ) );
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->sync();
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, ( new expWorkflowGateType() )->execute( $first, null ) );

        // 3. The author publishes again (a new process): submitted once more.
        $this->actAs( self::AUTHOR );
        list( $second, $status ) = $this->publishAttempt( $object, $versionNo );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $status );
        $instance = $this->instance( $object, $versionNo );
        self::assertSame( 'review', $instance->stage );

        // 4. The reviewer approves from the inbox; the process still waits.
        $this->inboxFire( $instance, 'approve', 'fine' );
        $instance = $this->instance( $object, $versionNo );
        self::assertSame( 'approved', $instance->stage );
        self::assertSame( 'approved', $this->stateOf( $objectId ) );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, ( new expWorkflowGateType() )->execute( $second, null ) );

        // 5. publish, fired as cmdFire() does; the cron re-run then accepts and the version goes live.
        $this->actAs( self::REVIEWER );
        $user = eZUser::currentUser();
        $engine = new expWorkflowEngine( new expWorkflowDbInstanceRepository(), new expWorkflowKernelStageEffects() );
        $fired = $engine->fire( $instance, $this->definition(), 'publish', 'person', array(
            'userId' => self::REVIEWER, 'access' => $user->hasAccessTo( 'expworkflow', 'transition' ),
            'userRoleIds' => $user->roleIDList(), 'facts' => array( 'class' => 'folder' ) ) );
        self::assertTrue( $fired->ok, $fired->reason );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, ( new expWorkflowGateType() )->execute( $second, null ) );
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->sync();
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectId, 'version' => $versionNo ) );

        eZContentObject::clearCache( array( $objectId ) );
        self::assertSame( $versionNo, (int) eZContentObject::fetch( $objectId )->attribute( 'current_version' ) );
        $instance = $this->instance( $object, $versionNo );
        self::assertSame( 'finished', $instance->status );
        self::assertSame( 'published', $instance->stage );
        self::assertSame( 'published', $this->stateOf( $objectId ) );

        $path = array();
        foreach ( ( new expWorkflowDbInstanceRepository() )->history( $instance->id ) as $entry )
            $path[] = $entry->fromStage . '>' . $entry->toStage . ':' . $entry->transition;
        self::assertSame( array( 'draft>review:submit', 'review>draft:send_back', 'draft>review:submit',
                                 'review>approved:approve', 'approved>published:publish' ), $path );
    }
}
