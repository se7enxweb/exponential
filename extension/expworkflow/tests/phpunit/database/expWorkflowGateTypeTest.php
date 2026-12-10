<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowGateType against the throwaway database: the event is executed directly with a stored workflow
 * process, as the publish operation and the cron part run it. D:add-workflow-runtime/2
 *
 * The last three tests take the real path instead: the gate installed on content/publish/before by
 * expWorkflowGateInstaller, a draft sent through eZOperationHandler::execute( 'content', 'publish', ... ) (kernel
 * process and operation mementos exist, the version is pending), then the kernel's workflow cron part.
 *
 * Measured for 6.3 (what the cron re-run does with a deferred process after the gate event was removed from its
 * workflow), 01.12.2026 on a throwaway database. It depends on how the event is removed:
 * - in the workflow admin (workflow/edit, Remove, Store): Store calls eZWorkflow::cleanupWorkFlowProcess(), which
 *   deletes every process of the workflow whose event is gone. The cron never sees it; the version stays pending
 *   (not published, not draft), the mementos stay as orphans, the expworkflow instance stays running in review.
 * - by deleting the event row any other way: the cron run finds no event and no next event, ends the process as
 *   DONE and resumes the publish operation: the waiting version is published without review; process row and
 *   mementos are removed; the expworkflow instance stays running in review.
 * No path errors or cancels the version to a draft.
 *
 * What the kernel returns to the author for a cancelled publish (task 3.3, for 3.4): the gate returns
 * STATUS_WORKFLOW_CANCELLED after setting the version back to draft (measured 01.12.2026 on a throwaway database by
 * testPublishWithoutReviewersLeavesDraftWithNote: version draft, history note reviewers_missing); content/edit then
 * renders content/publish_cancelled.tpl ("The draft was not published", "Continue editing the draft", a way back) instead of the bare
 * "Content publish cancelled" line, seen in the browser on 29.11.2026.
 *
 * @group database
 */
class expWorkflowGateTypeTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_definition', 'expwf_binding' ) as $table )
            eZDB::instance()->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_gate', 'name' => 'Gate', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'review', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                // the gate fires only a transition marked submit (spec definition, "Submit transition")
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
            ),
        ) );
    }

    /** Publishes the definition and binds it to class $class (null: no binding). */
    private function install( $class )
    {
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_gate', 1, 'published', 'Gate', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        if ( $class !== null )
        {
            $store = new expWorkflowBindingStore();
            $store->add( new expWorkflowBinding( array( 'definition' => 'expwf_gate', 'class' => $class ) ) );
        }
    }

    /** @return array object, draft version */
    private function draft( $class )
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => $class, 'creator_id' => 14,
            'attributes' => array( 'name' => 'Gate ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $version = $object->createNewVersion();
        return array( $object, $version );
    }

    private function process( eZContentObject $object, $version, $key = null )
    {
        $parameters = array( 'workflow_id' => 0, 'object_id' => (int) $object->attribute( 'id' ), 'version' => (int) $version->attribute( 'version' ) );
        $process = eZWorkflowProcess::create( $key ?: uniqid( 'gate', true ), $parameters );
        $process->store();
        return $process;
    }

    private function instance( eZContentObject $object, $version )
    {
        return ( new expWorkflowDbInstanceRepository() )->runningForVersion( (int) $object->attribute( 'id' ), (int) $version->attribute( 'version' ) );
    }

    private function runProcess( $process )
    {
        return ( new expWorkflowGateType() )->execute( $process, null );
    }

    /** Scenario: Unbound class */
    public function testUnboundClassIsAccepted(): void
    {
        $this->install( 'article' );
        list( $object, $version ) = $this->draft( 'folder' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->runProcess( $this->process( $object, $version ) ) );
        self::assertNull( $this->instance( $object, $version ) );
    }

    /** Scenario: Send for publishing starts the workflow; Scenario: In review (version pending) */
    public function testSendForPublishingStartsSubmitsAndDefers(): void
    {
        $this->install( 'folder' );
        list( $object, $version ) = $this->draft( 'folder' );
        $process = $this->process( $object, $version );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->runProcess( $process ) );
        $instance = $this->instance( $object, $version );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( (int) $process->attribute( 'id' ), $instance->processId );
        self::assertGreaterThan( 0, (int) $process->attribute( 'user_id' ) );
    }

    /** Scenario: Approved and live: the deferred process, run again, is accepted. */
    public function testApprovedInstanceAcceptsOnRerun(): void
    {
        $this->install( 'folder' );
        list( $object, $version ) = $this->draft( 'folder' );
        $process = $this->process( $object, $version );
        $this->runProcess( $process );
        $instance = $this->instance( $object, $version );
        $engine = new expWorkflowEngine( new expWorkflowDbInstanceRepository(), new expWorkflowKernelStageEffects() );
        $fired = $engine->fire( $instance, $this->definition(), 'approve', 'person', array( 'gate' => true, 'userId' => 14 ) );
        self::assertTrue( $fired->ok, $fired->reason );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->runProcess( $process ) );
    }

    /** Scenario: Sent back: version draft, process cancelled. */
    public function testSentBackCancelsToDraft(): void
    {
        $this->install( 'folder' );
        list( $object, $version ) = $this->draft( 'folder' );
        $process = $this->process( $object, $version );
        $this->runProcess( $process );
        $instance = $this->instance( $object, $version );
        $engine = new expWorkflowEngine( new expWorkflowDbInstanceRepository(), new expWorkflowKernelStageEffects() );
        self::assertTrue( $engine->fire( $instance, $this->definition(), 'send_back', 'person', array( 'gate' => true, 'userId' => 14 ) )->ok );
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->sync();

        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->runProcess( $process ) );
        $fresh = eZContentObjectVersion::fetchVersion( (int) $version->attribute( 'version' ), (int) $object->attribute( 'id' ) );
        self::assertSame( eZContentObjectVersion::STATUS_DRAFT, (int) $fresh->attribute( 'status' ) );
    }

    private function reviewerDefinition(): expWorkflowDefinition
    {
        $a = $this->definition()->toArray();
        // review options sit on a transition leaving the waiting stage (approve), not on the submit
        $a['transitions'][1]['author_selects'] = array( 'from_groups' => array( 12 ), 'min' => 2, 'max' => 3 );
        return new expWorkflowDefinition( $a );
    }

    private function installReviewers( $class )
    {
        $this->install( $class );
        $definition = $this->reviewerDefinition();
        $db = eZDB::instance();
        $db->query( "UPDATE expwf_definition SET body = '" . $db->escapeString( $definition->toJson() ) . "' WHERE identifier = 'expwf_gate'" );
    }

    /** Scenario: Too few chosen (publish side): no reviewers, so the version stays a draft and the history says reviewers_missing. */
    public function testPublishWithoutReviewersLeavesDraftWithNote(): void
    {
        $this->installReviewers( 'folder' );
        list( $object, $version ) = $this->draft( 'folder' );
        $process = $this->process( $object, $version );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->runProcess( $process ) );
        $instance = $this->instance( $object, $version );
        self::assertSame( 'draft', $instance->stage );
        self::assertSame( eZContentObjectVersion::STATUS_DRAFT, (int) $object->version( (int) $version->attribute( 'version' ) )->attribute( 'status' ) );
        $notes = array_map( static function ( $h ) { return $h->note; }, ( new expWorkflowDbInstanceRepository() )->history( $instance->id ) );
        self::assertContains( 'reviewers_missing', $notes );
    }

    /** Scenario: Author picks two: with two reviewers stored for the review stage the publish defers in review. */
    public function testPublishAfterChoosingTwoDefersInReview(): void
    {
        $this->installReviewers( 'folder' );
        list( $object, $version ) = $this->draft( 'folder' );
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $actions = new expWorkflowRuntimeActions( $engine, $repository, function ( $i ) { return $this->reviewerDefinition(); }, function ( $k ) { return $k; } );
        $store = new expWorkflowDefinitionStore();
        $lookup = function ( $identifier ) use ( $store ) {
            $row = $store->fetch( $identifier );
            return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
        };
        $facts = array( 'class' => 'folder', 'paths' => array(), 'section' => 1, 'language' => 'eng-GB',
                        'objectId' => (int) $object->attribute( 'id' ), 'version' => (int) $version->attribute( 'version' ) );
        $answer = $actions->chooseReviewers( ( new expWorkflowBindingStore() )->listRules(), $facts, $lookup, 14, array( 20, 21 ),
            function ( array $groups ) { return array( 20, 21, 22 ); } );
        self::assertTrue( $answer['ok'], $answer['error'] );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->runProcess( $this->process( $object, $version ) ) );
        $instance = $this->instance( $object, $version );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( array( 20, 21 ), $repository->reviewers( $instance->id, 'review' ) );
    }

    /**
     * The real publish path up to the deferral: the gate installed on content/publish/before by the installer, a
     * draft sent through the publish operation, so the kernel's process and operation mementos exist.
     *
     * @return array object id, version number, workflow id, gate event id, the deferred process
     */
    private function gatedPublish()
    {
        $db = eZDB::instance();
        foreach ( array( 'ezworkflow_event', 'ezworkflow', 'eztrigger', 'ezworkflow_process', 'ezoperation_memento' ) as $table )
            $db->query( "DELETE FROM $table" );
        $this->install( 'folder' );
        // the draft first: with the gate already on the trigger its first publication would be gated too
        list( $object, $version ) = $this->draft( 'folder' );
        self::assertSame( 'create', expWorkflowGateInstaller::install() );
        $trigger = eZTrigger::fetchList( array( 'module' => 'content', 'function' => 'publish', 'connectType' => 'b' ) );
        $workflowId = (int) $trigger[0]->attribute( 'workflow_id' );
        $events = eZWorkflowEvent::fetchFilteredList( array( 'workflow_id' => $workflowId, 'version' => 0 ) );
        self::assertCount( 1, $events );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14 );
        $objectId = (int) $object->attribute( 'id' );
        $versionNo = (int) $version->attribute( 'version' );
        $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectId, 'version' => $versionNo ) );
        self::assertSame( eZModuleOperationInfo::STATUS_HALTED, $result['status'] ?? null );

        $processes = eZWorkflowProcess::fetchForStatus( eZWorkflow::STATUS_DEFERRED_TO_CRON );
        self::assertCount( 1, $processes );
        $before = $this->rollbackState( $objectId, $versionNo, $processes[0] );
        self::assertSame( array( 'version_status' => eZContentObjectVersion::STATUS_PENDING, 'current_version' => $versionNo - 1,
            'process_rows' => 1, 'memento_rows' => $before['memento_rows'], 'instance' => 'review/running' ), $before );
        self::assertGreaterThan( 0, $before['memento_rows'] );
        return array( $objectId, $versionNo, $workflowId, (int) $events[0]->attribute( 'id' ), $processes[0] );
    }

    /** What the rollback leaves: version, object, kernel process and mementos, expworkflow instance. */
    private function rollbackState( $objectId, $versionNo, eZWorkflowProcess $process )
    {
        eZContentObject::clearCache( array( $objectId ) );
        $db = eZDB::instance();
        $count = function ( $sql ) use ( $db ) { $rows = $db->arrayQuery( $sql ); return (int) $rows[0]['n']; };
        $repository = new expWorkflowDbInstanceRepository();
        $instance = $repository->runningForVersion( $objectId, $versionNo ) ?: $repository->newestFinishedForVersion( $objectId, $versionNo );
        return array(
            'version_status' => (int) eZContentObjectVersion::fetchVersion( $versionNo, $objectId )->attribute( 'status' ),
            'current_version' => (int) eZContentObject::fetch( $objectId )->attribute( 'current_version' ),
            'process_rows' => $count( 'SELECT COUNT(*) AS n FROM ezworkflow_process WHERE id = ' . (int) $process->attribute( 'id' ) ),
            'memento_rows' => $count( "SELECT COUNT(*) AS n FROM ezoperation_memento WHERE memento_key = '" . $db->escapeString( (string) $process->attribute( 'memento_key' ) ) . "'" ),
            'instance' => $instance ? $instance->stage . '/' . $instance->status : null,
        );
    }

    /** The kernel's workflow cron part, run as runcronjobs.php runs it. */
    private function runWorkflowCron()
    {
        $cli = eZCLI::instance();
        $quiet = $cli->isQuiet();
        $cli->setIsQuiet( true );
        try
        {
            \Exponential\Cronjob\Kernel\Workflow::main( eZSys::rootDir() . '/cronjobs/workflow.php', array( 'cli' => $cli, 'isQuiet' => true ) );
        }
        finally
        {
            $cli->setIsQuiet( $quiet );
        }
    }

    /** Scenario: Approved and live, through the real path: publish operation, approve, the kernel's workflow cron run. */
    public function testApprovedVersionIsPublishedByTheWorkflowCron(): void
    {
        list( $objectId, $versionNo, $workflowId, $gateId, $process ) = $this->gatedPublish();
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $fired = $engine->fire( $repository->runningForVersion( $objectId, $versionNo ), $this->definition(), 'approve', 'person', array( 'gate' => true, 'userId' => 14 ) );
        self::assertTrue( $fired->ok, $fired->reason );

        $this->runWorkflowCron();

        self::assertSame( array( 'version_status' => eZContentObjectVersion::STATUS_PUBLISHED, 'current_version' => $versionNo,
            'process_rows' => 0, 'memento_rows' => 0, 'instance' => 'live/finished' ),
            $this->rollbackState( $objectId, $versionNo, $process ) );
    }

    /**
     * Rollback step 2 done in the kernel's workflow admin (workflow/edit, select the gate, Remove, Store): the Store
     * branch of kernel/private/classes/views/workflow/edit.php replayed on the stored rows, including its
     * cleanupWorkFlowProcess(). Then the cron run.
     *
     * Measured 01.12.2026 on a throwaway database: Store deletes the deferred ezworkflow_process row (its event is
     * gone), so the cron run never sees it. The version stays pending (status 5) and is not published, the object
     * keeps its previous current_version, the operation mementos stay as orphans, and the expworkflow instance stays
     * running in review with a process_id that no longer exists.
     */
    public function testRemovingTheGateInTheWorkflowAdminLeavesTheVersionPending(): void
    {
        list( $objectId, $versionNo, $workflowId, $gateId, $process ) = $this->gatedPublish();
        $mementos = $this->rollbackState( $objectId, $versionNo, $process )['memento_rows'];

        $workflow = eZWorkflow::fetch( $workflowId );
        $keep = array();
        foreach ( $workflow->fetchEvents() as $event )
        {
            if ( (int) $event->attribute( 'id' ) !== $gateId )
                $keep[] = $event;
        }
        $db = eZDB::instance();
        $db->begin();
        eZWorkflow::removeEvents( false, $workflowId, 0 );
        $workflow->setVersion( 0, $keep );
        $workflow->adjustEventPlacements( $keep );
        $workflow->storeDefined( $keep );
        $workflow->cleanupWorkFlowProcess();
        $db->commit();

        $this->runWorkflowCron();

        self::assertSame( array( 'version_status' => eZContentObjectVersion::STATUS_PENDING, 'current_version' => $versionNo - 1,
            'process_rows' => 0, 'memento_rows' => $mementos, 'instance' => 'review/running' ),
            $this->rollbackState( $objectId, $versionNo, $process ) );
    }

    /**
     * Rollback step 2 done by deleting only the gate's ezworkflow_event row (SQL, a script, anything but the Store of
     * workflow/edit). Then the cron run.
     *
     * Measured 01.12.2026 on a throwaway database: the cron run finds the deferred process, eZWorkflowProcess::run()
     * gets no event for its event_id, finds no next event and ends the workflow as DONE; the cron part then restores
     * the operation memento and resumes the publish operation. The version is published WITHOUT review (status 1,
     * current_version is the waiting version), process row and mementos are removed, and the expworkflow instance
     * stays running in review.
     */
    public function testDeletingTheGateEventRowPublishesTheWaitingVersionWithoutReview(): void
    {
        list( $objectId, $versionNo, $workflowId, $gateId, $process ) = $this->gatedPublish();

        eZWorkflowEvent::fetch( $gateId )->remove();

        $this->runWorkflowCron();

        self::assertSame( array( 'version_status' => eZContentObjectVersion::STATUS_PUBLISHED, 'current_version' => $versionNo,
            'process_rows' => 0, 'memento_rows' => 0, 'instance' => 'review/running' ),
            $this->rollbackState( $objectId, $versionNo, $process ) );
    }

    /** Scenario: Cancelled while the publish waits (the process link was lost). D:fix-workflow-runtime-robustness/7 */
    public function testCancelledWhileThePublishWaitsEndsTheProcessWithoutARestart(): void
    {
        $this->install( 'folder' );
        list( $object, $version ) = $this->draft( 'folder' );
        $process = $this->process( $object, $version );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->runProcess( $process ) );
        $instance = $this->instance( $object, $version );
        eZDB::instance()->query( 'UPDATE expwf_instance SET process_id = 0 WHERE id = ' . (int) $instance->id );
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        self::assertTrue( $engine->cancel( $repository->load( $instance->id ), $this->definition(), 14, 'stop' )->ok );

        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->runProcess( $process ) );
        self::assertNull( $this->instance( $object, $version ) );
        $fresh = eZContentObjectVersion::fetchVersion( (int) $version->attribute( 'version' ), (int) $object->attribute( 'id' ) );
        self::assertSame( eZContentObjectVersion::STATUS_DRAFT, (int) $fresh->attribute( 'status' ) );
    }

    /** Scenario: Sending the draft again after a cancel. D:fix-workflow-runtime-robustness/7 */
    public function testSendingTheDraftAgainAfterACancelStartsANewWorkflow(): void
    {
        $this->install( 'folder' );
        list( $object, $version ) = $this->draft( 'folder' );
        $this->runProcess( $this->process( $object, $version ) );
        $instance = $this->instance( $object, $version );
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        self::assertTrue( $engine->cancel( $repository->load( $instance->id ), $this->definition(), 14, 'stop' )->ok );
        // The cancel happened before the author sends the draft again.
        eZDB::instance()->query( 'UPDATE expwf_instance SET modified = ' . ( time() - 60 ) . ' WHERE id = ' . (int) $instance->id );

        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->runProcess( $this->process( $object, $version ) ) );
        $again = $this->instance( $object, $version );
        self::assertNotNull( $again );
        self::assertNotSame( $instance->id, $again->id );
    }

    /** Scenario: Action not configured any more. D:fix-workflow-runtime-robustness/13 */
    public function testAnEngineErrorKeepsTheVersionADraft(): void
    {
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_gate', 'name' => 'Gate', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft', 'on_enter' => array( array( 'action' => 'no_such_action' ) ) ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'live', 'by' => 'person', 'submit' => true ) ),
        ) );
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_gate', 1, 'published', 'Gate', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'expwf_gate', 'class' => 'folder' ) ) );
        list( $object, $version ) = $this->draft( 'folder' );

        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->runProcess( $this->process( $object, $version ) ) );
        self::assertNull( $this->instance( $object, $version ) );
        $fresh = eZContentObjectVersion::fetchVersion( (int) $version->attribute( 'version' ), (int) $object->attribute( 'id' ) );
        self::assertSame( eZContentObjectVersion::STATUS_DRAFT, (int) $fresh->attribute( 'status' ) );
    }
}
