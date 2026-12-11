<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowHideAction / expWorkflowUnhideAction against the throwaway database. D:add-workflow-integrations/3
 *
 * @group database
 */
class expWorkflowHideActionTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    private $events = array();

    private function instance()
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Expiring page' ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $instance = new expWorkflowInstance();
        $instance->id = 9002;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'expired';
        return $instance;
    }

    private function hiddenStates( $objectId )
    {
        $states = array();
        foreach ( eZContentObjectTreeNode::fetchByContentObjectID( (int) $objectId ) as $node )
            $states[] = (bool) $node->attribute( 'is_hidden' );
        return $states;
    }

    private function listen()
    {
        $this->events = array();
        ezpEvent::getInstance()->attach( 'content/cache', function ( $nodeIds, $objectIds ) {
            $this->events[] = array( $nodeIds, $objectIds );
        } );
    }

    /** Scenario: Expired content kept. */
    public function testHideKeepsObjectAndIsIdempotent(): void
    {
        $instance = $this->instance();
        $this->listen();
        $action = new expWorkflowHideAction();
        $action->run( $instance, array() );
        $states = $this->hiddenStates( $instance->objectId );
        self::assertNotEmpty( $states );
        self::assertNotContains( false, $states );
        $object = eZContentObject::fetch( $instance->objectId );
        self::assertInstanceOf( eZContentObject::class, $object );
        self::assertNotEmpty( $object->versions() );
        self::assertNotEmpty( $this->events );
        // the hide operation and the cache manager both notify; one of them names the object (the first may be the
        // cache manager's, for the parent's nodes)
        $objectIds = array();
        foreach ( $this->events as $event )
            $objectIds = array_merge( $objectIds, array_map( 'intval', (array) $event[1] ) );
        self::assertContains( $instance->objectId, $objectIds );

        $count = count( $this->events );
        $action->run( $instance, array() ); // the retried job: no unhide
        self::assertNotContains( false, $this->hiddenStates( $instance->objectId ) );
        self::assertCount( $count, $this->events );
    }

    public function testUnhideMakesLocationsVisible(): void
    {
        $instance = $this->instance();
        ( new expWorkflowHideAction() )->run( $instance, array() );
        $this->listen();
        $action = new expWorkflowUnhideAction();
        $action->run( $instance, array() );
        self::assertNotContains( true, $this->hiddenStates( $instance->objectId ) );
        self::assertNotEmpty( $this->events );
        $count = count( $this->events );
        $action->run( $instance, array() );
        self::assertCount( $count, $this->events );
    }

    /**
     * Scenario: Expiry, with the real classes (no fixture): a due `expire` timer moves the instance to "Expired" and
     * the real `hide` action hides the article. D:add-workflow-integrations/3
     */
    public function testDueExpireTimerHidesWithRealAction(): void
    {
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        $db = eZDB::instance();
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_timer', 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();

        $registry = new expWorkflowActionRegistry( array( 'hide' ), array( 'hide' => 'expWorkflowHideAction' ) );
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( null, $registry ) );
        expQueue::setHandler( 'expworkflow.action', new expWorkflowActionHandler( null, $registry ) );
        expQueue::setHandler( 'expworkflow.watch', new expWorkflowWatchHandler() );
        expQueue::setHandler( 'expworkflow.timer', new expWorkflowTimerHandler( $repository, null, $engine, null, self::ADMIN ) );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN );
        try
        {
            $identifier = 'expwf_hide_' . substr( md5( uniqid( '', true ) ), 0, 8 );
            $class = eZContentClass::create( self::ADMIN, array( 'identifier' => $identifier, 'name' => $identifier,
                'contentobject_name' => '<name>', 'is_container' => 0, 'version' => 0 ) );
            $class->store();
            $attributeIds = array();
            foreach ( array( 'name' => 'ezstring', 'expiry_at' => 'ezdatetime' ) as $attributeIdentifier => $datatype )
            {
                $attribute = eZContentClassAttribute::create( $class->attribute( 'id' ), $datatype,
                    array( 'identifier' => $attributeIdentifier, 'name' => $attributeIdentifier, 'version' => 0 ) );
                $attribute->store();
                $attributeIds[$attributeIdentifier] = (int) $attribute->attribute( 'id' );
            }
            $definition = new expWorkflowDefinition( array(
                'identifier' => 'expwf_hide', 'name' => 'Expiry', 'start' => 'draft',
                'stages' => array(
                    array( 'id' => 'draft', 'kind' => 'draft' ),
                    array( 'id' => 'published', 'kind' => 'published' ),
                    array( 'id' => 'expired', 'kind' => 'closed', 'on_enter' => array( array( 'action' => 'hide' ) ) ),
                ),
                'transitions' => array(
                    array( 'id' => 'go', 'from' => 'draft', 'to' => 'published', 'by' => 'person' ),
                    array( 'id' => 'expire', 'from' => 'published', 'to' => 'expired', 'by' => 'timer',
                           'at' => array( 'attribute' => 'expiry_at', 'fallback' => 'never' ) ),
                ),
            ) );
            expWorkflowStateSync::ensure( $definition );
            $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_hide', 1, 'published', 'Expiry', '"
                . $db->escapeString( $definition->toJson() ) . "', " . self::ADMIN . ', 1000, 1000)' );
            $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );

            $object = eZContentFunctions::createAndPublishObject( array(
                'parent_node_id' => 2, 'class_identifier' => $identifier, 'creator_id' => self::ADMIN,
                'attributes' => array( 'name' => 'Expiring ' . uniqid() ) ) );
            self::assertInstanceOf( eZContentObject::class, $object );
            $db->query( 'UPDATE ezcontentobject_attribute SET data_int = ' . ( time() + 86400 )
                . ' WHERE contentobject_id = ' . (int) $object->attribute( 'id' )
                . ' AND contentclassattribute_id = ' . $attributeIds['expiry_at'] );
            eZContentObject::clearCache( array( (int) $object->attribute( 'id' ) ) );

            $instance = new expWorkflowInstance();
            $instance->uuid = bin2hex( random_bytes( 16 ) );
            $instance->definitionId = $definitionId;
            $instance->objectId = (int) $object->attribute( 'id' );
            $instance->version = (int) $object->attribute( 'current_version' );
            $instance->stage = 'draft';
            $instance->entered = $instance->created = $instance->modified = time();
            $instance = $repository->insert( $instance );
            $result = $engine->fire( $instance, $definition, 'go', 'system', array( 'userId' => self::ADMIN ) );
            self::assertTrue( $result->ok, $result->reason );
            self::assertNotContains( true, $this->hiddenStates( $instance->objectId ) );

            // The expiry date passes: the timer row and its job become due.
            $past = time() - 60;
            $db->query( 'UPDATE ezcontentobject_attribute SET data_int = ' . $past
                . ' WHERE contentobject_id = ' . $instance->objectId
                . ' AND contentclassattribute_id = ' . $attributeIds['expiry_at'] );
            eZContentObject::clearCache( array( $instance->objectId ) );
            $rows = $db->arrayQuery( 'SELECT id, job_uuid FROM expwf_timer WHERE instance_id = ' . (int) $instance->id
                . " AND state = 'pending' AND kind = 'fire'" );
            self::assertNotEmpty( $rows );
            foreach ( $rows as $row )
            {
                $db->query( 'UPDATE expwf_timer SET due = ' . $past . ' WHERE id = ' . (int) $row['id'] );
                $db->query( 'UPDATE expqueue_job SET run_after = ' . $past . ", state = 'ready', ready_since = " . time()
                    . " WHERE uuid = '" . $db->escapeString( $row['job_uuid'] ) . "' AND state = 'queued'" );
            }
            $uuid = $instance->uuid;
            $hidden = function () use ( $instance ) { return !in_array( false, $this->hiddenStates( $instance->objectId ), true ); };
            for ( $i = 0; $i < 10 && !$hidden(); $i++ )
            {
                $worker = new expQueueWorker( array( 'once' => true ) );
                $worker->run();
            }
            self::assertSame( 'expired', $repository->loadByUuid( $uuid )->stage );
            self::assertTrue( $hidden(), 'the real hide action hid every location' );
            self::assertInstanceOf( eZContentObject::class, eZContentObject::fetch( $instance->objectId ) );
        }
        finally
        {
            foreach ( array( 'expworkflow.action', 'expworkflow.watch', 'expworkflow.timer' ) as $type )
                expQueue::setHandler( $type, null );
        }
    }
}
