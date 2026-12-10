<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * expWorkflowChangeGateType against the throwaway database: the event is executed directly with a stored workflow
 * process, as the kernel and the cron part run it. D:add-workflow-content-change-gates/4
 *
 * @group database
 */
class expWorkflowChangeGateTypeTest extends expWorkflowDatabaseTestCase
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
            'identifier' => 'expwf_change', 'name' => 'Change', 'start' => 'review',
            'stages' => array(
                array( 'id' => 'review', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
                array( 'id' => 'rejected', 'kind' => 'closed' ),
            ),
            'transitions' => array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'reject', 'from' => 'review', 'to' => 'rejected', 'by' => 'person' ),
            ),
        ) );
    }

    /** Publishes the definition and binds it to folders for $operation, optionally below $subtree. */
    private function install( $operation, $subtree = '' )
    {
        $definition = $this->definition();
        $db = eZDB::instance();
        if ( !( new expWorkflowDefinitionStore() )->fetch( 'expwf_change' ) )
        {
            expWorkflowStateSync::ensure( $definition );
            $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_change', 1, 'published', 'Change', '"
                . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        }
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array(
            'definition' => 'expwf_change', 'class' => 'folder', 'operation' => $operation, 'subtree' => $subtree ) ) );
    }

    private function folder( $parentNodeId = 2 ): eZContentObject
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => $parentNodeId, 'class_identifier' => 'folder', 'creator_id' => 14,
            'attributes' => array( 'name' => 'Change ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        return $object;
    }

    private function nodeId( eZContentObject $object ): int
    {
        return (int) $object->attribute( 'main_node_id' );
    }

    private function node( eZContentObject $object ): eZContentObjectTreeNode
    {
        return eZContentObjectTreeNode::fetch( $this->nodeId( $object ) );
    }

    private function process( $function, array $parameters )
    {
        $parameters += array( 'module_name' => 'content', 'module_function' => $function, 'user_id' => 14 );
        $process = eZWorkflowProcess::create( uniqid( 'change', true ), $parameters );
        $process->store();
        return $process;
    }

    private function deleteProcess( array $objects )
    {
        return $this->process( 'delete', array( 'node_id_list' => array_map( array( $this, 'nodeId' ), $objects ), 'move_to_trash' => 1 ) );
    }

    private function gate( $process )
    {
        return ( new expWorkflowChangeGateType() )->execute( $process, null );
    }

    /** @return expWorkflowInstance[] */
    private function instances( $operation )
    {
        $out = array();
        foreach ( eZDB::instance()->arrayQuery( "SELECT * FROM expwf_instance WHERE operation = '" . $operation . "' ORDER BY id ASC" ) as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    private function fire( expWorkflowInstance $instance, $transition )
    {
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $fired = $engine->fire( $repository->load( $instance->id ), $this->definition(), $transition, 'person', array( 'gate' => true, 'userId' => 14 ) );
        self::assertTrue( $fired->ok, $fired->reason );
    }

    /** @return string[] */
    private function notes( expWorkflowInstance $instance )
    {
        return array_map( static function ( $h ) { return $h->note; }, ( new expWorkflowDbInstanceRepository() )->history( $instance->id ) );
    }

    /** Scenario: Unbound content */
    public function testUnboundContentIsAccepted(): void
    {
        $this->install( 'move' );
        $object = $this->folder();
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $this->deleteProcess( array( $object ) ) ) );
        self::assertSame( array(), $this->instances( 'delete' ) );
    }

    /** Scenario: Delete held */
    public function testDeleteIsHeldAndDeferred(): void
    {
        $this->install( 'delete' );
        $object = $this->folder();
        $process = $this->deleteProcess( array( $object ) );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->gate( $process ) );
        $instances = $this->instances( 'delete' );
        self::assertCount( 1, $instances );
        self::assertSame( 'review', $instances[0]->stage );
        self::assertSame( (int) $process->attribute( 'id' ), $instances[0]->processId );
        self::assertSame( (int) $object->attribute( 'id' ), $instances[0]->objectId );
        self::assertSame( array( 'node_id_list' => array( $this->nodeId( $object ) ), 'move_to_trash' => 1 ), $instances[0]->operationArgs );
        self::assertInstanceOf( eZContentObjectTreeNode::class, $this->node( $object ) );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->gate( $process ), 'the cron re-run keeps waiting' );
        self::assertCount( 1, $this->instances( 'delete' ) );
    }

    /** Scenario: Approved deletion */
    public function testApprovedDeletionIsAcceptedOnRerun(): void
    {
        $this->install( 'delete' );
        $object = $this->folder();
        $process = $this->deleteProcess( array( $object ) );
        $this->gate( $process );
        $this->fire( $this->instances( 'delete' )[0], 'approve' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $process ) );
    }

    /** Scenario: Approved deletion — cron resumes it as the requester, or the kernel skips the node */
    public function testApprovedRerunActsAsRequesterNotAnonymous(): void
    {
        $this->install( 'delete' );
        $object = $this->folder();
        $process = $this->deleteProcess( array( $object ) );
        $this->gate( $process );
        $requester = (int) $process->attribute( 'user_id' );
        $this->fire( $this->instances( 'delete' )[0], 'approve' );
        $anonymous = (int) eZUser::anonymousId();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $anonymous ), $anonymous );
        try
        {
            self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $process ) );
            self::assertSame( $requester, (int) eZUser::currentUser()->id() );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $requester ), $requester );
        }
    }

    /** Scenario: Deletion refused (the published version stays published) */
    public function testRefusedDeletionIsCancelled(): void
    {
        $this->install( 'delete' );
        $object = $this->folder();
        $process = $this->deleteProcess( array( $object ) );
        $this->gate( $process );
        $this->fire( $this->instances( 'delete' )[0], 'reject' );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $process ) );
        self::assertInstanceOf( eZContentObjectTreeNode::class, $this->node( $object ) );
        self::assertSame( eZContentObject::STATUS_PUBLISHED, (int) eZContentObject::fetch( (int) $object->attribute( 'id' ) )->attribute( 'status' ) );
    }

    /** Scenario: Holder cancels */
    public function testCancelledInstanceCancelsTheProcessAndKeepsTheContentPublished(): void
    {
        $this->install( 'delete' );
        $object = $this->folder();
        $process = $this->deleteProcess( array( $object ) );
        $this->gate( $process );
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        self::assertTrue( $engine->cancel( $repository->load( $this->instances( 'delete' )[0]->id ), $this->definition(), 14, 'stop' )->ok );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $process ) );
        self::assertSame( eZContentObject::STATUS_PUBLISHED, (int) eZContentObject::fetch( (int) $object->attribute( 'id' ) )->attribute( 'status' ) );
    }

    /** Scenario: Second delete */
    public function testSecondDeleteIsRefusedAndNotedOnTheFirstInstance(): void
    {
        $this->install( 'delete' );
        $object = $this->folder();
        $this->gate( $this->deleteProcess( array( $object ) ) );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $this->deleteProcess( array( $object ) ) ) );
        $instances = $this->instances( 'delete' );
        self::assertCount( 1, $instances );
        self::assertContains( 'already_held', $this->notes( $instances[0] ) );
        self::assertTrue( ( new expWorkflowDbInstanceRepository() )->load( $instances[0]->id )->isRunning() );
    }

    /** Scenario: Two of three bound */
    public function testTwoOfThreeBoundObjectsNeedBothApprovals(): void
    {
        $press = $this->folder();
        $this->install( 'delete', $this->node( $press )->attribute( 'path_string' ) );
        $a = $this->folder( $this->nodeId( $press ) );
        $b = $this->folder( $this->nodeId( $press ) );
        $c = $this->folder();
        $process = $this->deleteProcess( array( $a, $b, $c ) );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->gate( $process ) );
        $instances = $this->instances( 'delete' );
        self::assertCount( 2, $instances );
        foreach ( $instances as $instance )
            self::assertSame( (int) $process->attribute( 'id' ), $instance->processId );

        $this->fire( $instances[0], 'approve' );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->gate( $process ), 'one approval is not enough' );
        $this->fire( $instances[1], 'approve' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $process ) );
    }

    /** Scenario: Two of three bound (one refused: the request is dropped, the sibling instance with request_refused) */
    public function testOneRefusalDropsTheWholeRequest(): void
    {
        $press = $this->folder();
        $this->install( 'delete', $this->node( $press )->attribute( 'path_string' ) );
        $a = $this->folder( $this->nodeId( $press ) );
        $b = $this->folder( $this->nodeId( $press ) );
        $process = $this->deleteProcess( array( $a, $b ) );
        $this->gate( $process );
        $instances = $this->instances( 'delete' );
        $this->fire( $instances[0], 'reject' );

        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $process ) );
        $sibling = ( new expWorkflowDbInstanceRepository() )->load( $instances[1]->id );
        self::assertSame( 'cancelled', $sibling->status );
        self::assertContains( 'request_refused', $this->notes( $sibling ) );
    }

    /** A second request on one of several objects refuses the whole request without starting the others. */
    public function testAHeldObjectRefusesTheWholeRequestBeforeStartingTheOthers(): void
    {
        $this->install( 'delete' );
        $a = $this->folder();
        $b = $this->folder();
        $this->gate( $this->deleteProcess( array( $a ) ) );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $this->deleteProcess( array( $a, $b ) ) ) );
        self::assertCount( 1, $this->instances( 'delete' ) );
    }

    /** Scenario: Move into a protected subtree */
    public function testMoveIntoAProtectedSubtreeIsHeld(): void
    {
        $press = $this->folder();
        $other = $this->folder();
        $this->install( 'move', $this->node( $press )->attribute( 'path_string' ) );
        $object = $this->folder();
        $into = $this->process( 'move', array( 'node_id' => $this->nodeId( $object ), 'object_id' => (int) $object->attribute( 'id' ),
            'new_parent_node_id' => $this->nodeId( $press ) ) );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->gate( $into ) );
        $instances = $this->instances( 'move' );
        self::assertCount( 1, $instances );
        self::assertSame( array( 'node_id' => $this->nodeId( $object ), 'new_parent_node_id' => $this->nodeId( $press ) ), $instances[0]->operationArgs );

        $elsewhere = $this->folder();
        $away = $this->process( 'move', array( 'node_id' => $this->nodeId( $elsewhere ), 'object_id' => (int) $elsewhere->attribute( 'id' ),
            'new_parent_node_id' => $this->nodeId( $other ) ) );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $away ) );
    }

    /** Scenario: Target parent gone */
    public function testApprovedMoveWithoutItsParentIsDropped(): void
    {
        $parent = $this->folder();
        $this->install( 'move' );
        $object = $this->folder();
        $process = $this->process( 'move', array( 'node_id' => $this->nodeId( $object ), 'object_id' => (int) $object->attribute( 'id' ),
            'new_parent_node_id' => $this->nodeId( $parent ) ) );
        $this->gate( $process );
        $this->fire( $this->instances( 'move' )[0], 'approve' );
        eZDB::instance()->query( 'DELETE FROM ezcontentobject_tree WHERE node_id = ' . $this->nodeId( $parent ) );

        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $process ) );
        self::assertContains( 'no_longer_applies', $this->notes( $this->instances( 'move' )[0] ) );
    }

    private function hideProcess( eZContentObject $object )
    {
        return $this->process( 'hide', array( 'node_id' => $this->nodeId( $object ) ) );
    }

    private function setHidden( eZContentObject $object, $hidden )
    {
        eZDB::instance()->query( 'UPDATE ezcontentobject_tree SET is_hidden = ' . ( $hidden ? 1 : 0 ) . ' WHERE node_id = ' . $this->nodeId( $object ) );
    }

    /** Scenario: Unhide with a hide rule */
    public function testRevealingIsAcceptedAtOnce(): void
    {
        $this->install( 'hide' );
        $object = $this->folder();
        $this->setHidden( $object, true );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $this->hideProcess( $object ) ) );
        self::assertSame( array(), $this->instances( 'hide' ) );
    }

    /** Hiding is held, and an approved hide runs. */
    public function testHideIsHeldThenAccepted(): void
    {
        $this->install( 'hide' );
        $object = $this->folder();
        $process = $this->hideProcess( $object );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->gate( $process ) );
        $this->fire( $this->instances( 'hide' )[0], 'approve' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $process ) );
    }

    /** Scenario: Node already hidden */
    public function testApprovedHideOfAnAlreadyHiddenNodeIsDropped(): void
    {
        $this->install( 'hide' );
        $object = $this->folder();
        $process = $this->hideProcess( $object );
        $this->gate( $process );
        $this->fire( $this->instances( 'hide' )[0], 'approve' );
        $this->setHidden( $object, true );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $process ) );
        self::assertContains( 'no_longer_applies', $this->notes( $this->instances( 'hide' )[0] ) );
    }

    /** removelocation names its nodes in node_list. */
    public function testRemoveLocationIsHeldAndAccepted(): void
    {
        $this->install( 'removelocation' );
        $object = $this->folder();
        $process = $this->process( 'removelocation', array( 'node_list' => array( $this->nodeId( $object ) ) ) );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->gate( $process ) );
        $instances = $this->instances( 'removelocation' );
        self::assertSame( array( 'node_list' => array( $this->nodeId( $object ) ) ), $instances[0]->operationArgs );
        $this->fire( $instances[0], 'approve' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $process ) );
    }

    /** The rules of one operation do not hold another. */
    public function testRuleOfAnotherOperationDoesNotHold(): void
    {
        $this->install( 'delete' );
        $object = $this->folder();
        $process = $this->process( 'hide', array( 'node_id' => $this->nodeId( $object ) ) );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $process ) );
    }

    /** A node whose object exists only outside the siteaccess languages is gated as well. D:add-workflow-content-change-gates/5 */
    public function testAnObjectOutsideTheSiteLanguagesIsHeldAndItsApprovalRuns(): void
    {
        $this->install( 'delete' );
        eZContentLanguage::addLanguage( 'fre-FR', 'French' );
        eZContentLanguage::expireCache();
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => 14, 'language' => 'fre-FR',
            'attributes' => array( 'name' => 'Hors langue ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        // The site shows eng-GB only, and the object is not always available.
        eZDB::instance()->query( 'UPDATE ezcontentobject SET language_mask = ( language_mask & ~1 ) WHERE id = ' . (int) $object->attribute( 'id' ) );
        $ini = eZINI::instance();
        $shown = $ini->variable( 'RegionalSettings', 'ShowUntranslatedObjects' );
        $ini->setVariable( 'RegionalSettings', 'ShowUntranslatedObjects', 'disabled' );
        eZContentLanguage::setPrioritizedLanguages( array( 'eng-GB' ) );
        try
        {
            self::assertNull( eZContentObjectTreeNode::fetch( $this->nodeId( $object ) ), 'the fixture lies outside the site languages' );
            $process = $this->deleteProcess( array( $object ) );
            self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->gate( $process ) );
            $instances = $this->instances( 'delete' );
            self::assertCount( 1, $instances );
            $this->fire( $instances[0], 'approve' );
            self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->gate( $process ) );
        }
        finally
        {
            eZContentLanguage::clearPrioritizedLanguages();
            $ini->setVariable( 'RegionalSettings', 'ShowUntranslatedObjects', $shown );
        }
    }

    /** A named node that cannot be read is refused at the first run, not skipped. D:add-workflow-content-change-gates/7 */
    public function testAnUnresolvableNodeIsRefusedOnTheFirstRun(): void
    {
        $this->install( 'delete' );
        $process = $this->process( 'delete', array( 'node_id_list' => array( 99999999 ), 'move_to_trash' => 1 ) );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $process ) );
        self::assertSame( array(), $this->instances( 'delete' ) );
    }

    /** An error inside the event ends the process cancelled instead of aborting the cron loop. */
    public function testAnErrorCancelsTheProcess(): void
    {
        $this->install( 'delete' );
        $object = $this->folder();
        $process = $this->deleteProcess( array( $object ) );
        $this->gate( $process );
        eZDB::instance()->query( "UPDATE expwf_definition SET body = 'not json'" );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $process ) );
    }
}
