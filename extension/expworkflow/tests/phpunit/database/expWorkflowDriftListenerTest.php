<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowDriftListener against the throwaway database. D:add-workflow-runtime/8
 *
 * @group database
 */
class expWorkflowDriftListenerTest extends expWorkflowDatabaseTestCase
{
    /** @var expWorkflowDbInstanceRepository */
    private $repo;
    /** @var expWorkflowDefinition */
    private $definition;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZDB::instance()->query( 'DELETE FROM expwf_instance' );
        eZDB::instance()->query( 'DELETE FROM expwf_history' );
        eZDB::instance()->query( 'DELETE FROM expwf_definition' );
        expWorkflowStateSync::resetCache();
        $this->repo = new expWorkflowDbInstanceRepository( eZDB::instance() );
        $this->definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_drift', 'name' => 'Drift', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft' ), array( 'id' => 'review', 'name' => 'Review' ) ),
        ) );
        expWorkflowStateSync::ensure( $this->definition );
    }

    /** @return array array( object id, expWorkflowInstance running in stage draft ) */
    private function runningObject()
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => 14,
            'attributes' => array( 'name' => 'Drift ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_drift', 1, 'published', 'Drift', '"
            . $db->escapeString( $this->definition->toJson() ) . "', 14, 1000, 1000)" );
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );

        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->definitionId = $definitionId;
        $i->objectId = (int) $object->attribute( 'id' );
        $i->version = (int) $object->attribute( 'current_version' );
        $i->stage = 'draft';
        $i->modified = 1000;
        $i->entered = 1000;
        $i->created = 1000;
        $i = $this->repo->insert( $i );
        // The engine's own assignment of the stage it has just entered.
        expWorkflowStateSync::setState( $i->objectId, $this->definition, 'draft' );
        return array( $i->objectId, $this->repo->load( $i->id ) );
    }

    private function assignAs( $userId, $objectId, $stateIdentifier )
    {
        $state = eZContentObjectStateGroup::fetchByIdentifier( 'wf_expwf_drift' )->stateByIdentifier( $stateIdentifier );
        $before = eZUser::currentUser();
        $user = eZUser::fetch( $userId );
        eZUser::setCurrentlyLoggedInUser( $user, $userId, eZUser::NO_SESSION_REGENERATE );
        try
        {
            eZContentOperationCollection::updateObjectState( $objectId, array( (int) $state->attribute( 'id' ) ) );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $before, $before->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
    }

    /** Scenario: Administrator sets a state by hand */
    public function testAdministratorSetStateIsDrift(): void
    {
        list( $objectId, $instance ) = $this->runningObject();
        $this->assignAs( 14, $objectId, 'review' );
        $stored = $this->repo->load( $instance->id );
        self::assertSame( 'draft', $stored->stage );
        self::assertSame( 'review', $stored->driftState );
        $history = $this->repo->history( $instance->id );
        self::assertCount( 1, $history );
        self::assertSame( 'system', $history[0]->firedBy );
        self::assertSame( '', $history[0]->transition );
        self::assertSame( 'draft', $history[0]->fromStage );
        self::assertSame( 'draft', $history[0]->toStage );
        self::assertSame( 'drift:review', $history[0]->note );
        self::assertSame( 14, $history[0]->userId );
    }

    /** Scenario: The engine's own assignment is not drift */
    public function testEnginesOwnAssignmentIsNoDrift(): void
    {
        list( $objectId, $instance ) = $this->runningObject();
        self::assertSame( '', $this->repo->load( $instance->id )->driftState );
        self::assertSame( array(), $this->repo->history( $instance->id ) );
        // A transition: the stage moves first, then the engine assigns exactly that stage.
        $seen = $this->repo->load( $instance->id );
        self::assertTrue( $this->repo->compareAndSet( $seen, 'review', str_repeat( 'a', 32 ), 2000 ) );
        expWorkflowStateSync::setState( $objectId, $this->definition, 'review' );
        $stored = $this->repo->load( $instance->id );
        self::assertSame( 'review', $stored->stage );
        self::assertSame( '', $stored->driftState );
        self::assertSame( array(), $this->repo->history( $instance->id ) );
    }

    /** Scenario: drift_state is cleared on the next stage entry */
    public function testNextStageEntryClearsDrift(): void
    {
        list( $objectId, $instance ) = $this->runningObject();
        $this->assignAs( 14, $objectId, 'review' );
        $seen = $this->repo->load( $instance->id );
        self::assertSame( 'review', $seen->driftState );
        self::assertTrue( $this->repo->compareAndSet( $seen, 'review', str_repeat( 'b', 32 ), 2000 ) );
        self::assertSame( '', $this->repo->load( $instance->id )->driftState );
    }
}
