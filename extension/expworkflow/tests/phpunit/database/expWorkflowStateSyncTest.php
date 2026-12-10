<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowStateSync against the throwaway database. D:add-workflow-runtime/4
 *
 * @group database
 */
class expWorkflowStateSyncTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        expWorkflowStateSync::resetCache();
    }

    private function definition( array $extra = array() )
    {
        return new expWorkflowDefinition( $extra + array(
            'identifier' => 'expwf_sync', 'name' => 'Sync', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft' ), array( 'id' => 'done', 'name' => 'Done' ) ),
        ) );
    }

    private function ids( $group )
    {
        $ids = array();
        foreach ( eZContentObjectStateGroup::fetchByIdentifier( $group )->states() as $state )
            $ids[] = $state->attribute( 'identifier' );
        sort( $ids );
        return $ids;
    }

    public function testNewGroupGetsOneStatePerStage(): void
    {
        $result = expWorkflowStateSync::ensure( $this->definition() );
        self::assertTrue( $result['created_group'] );
        self::assertSame( array( 'done', 'draft' ), $this->ids( 'wf_expwf_sync' ) );
    }

    public function testSecondEnsureCreatesNothing(): void
    {
        expWorkflowStateSync::ensure( $this->definition() );
        expWorkflowStateSync::resetCache();
        $result = expWorkflowStateSync::ensure( $this->definition() );
        self::assertFalse( $result['created_group'] );
        self::assertSame( array(), $result['created_states'] );
    }

    public function testExistingGroupIsReused(): void
    {
        expWorkflowStateSync::ensure( $this->definition() );
        expWorkflowStateSync::resetCache();
        $before = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcobj_state_group' );
        $result = expWorkflowStateSync::ensure( $this->definition( array( 'identifier' => 'other', 'state_group' => 'wf_expwf_sync' ) ) );
        $after = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcobj_state_group' );
        self::assertSame( $before[0]['c'], $after[0]['c'] );
        self::assertFalse( $result['created_group'] );
        self::assertSame( array(), $result['created_states'] );
    }

    public function testMissingStateIsAddedToNamedGroup(): void
    {
        expWorkflowStateSync::ensure( $this->definition() );
        expWorkflowStateSync::resetCache();
        $extra = $this->definition( array( 'state_group' => 'wf_expwf_sync', 'stages' => array(
            array( 'id' => 'draft', 'name' => 'Draft' ), array( 'id' => 'done', 'name' => 'Done' ), array( 'id' => 'extra', 'name' => 'Extra' ) ) ) );
        $result = expWorkflowStateSync::ensure( $extra );
        self::assertSame( array( 'extra' ), $result['created_states'] );
        self::assertSame( array( 'done', 'draft', 'extra' ), $this->ids( 'wf_expwf_sync' ) );
    }

    public function testKernelGroupIsRefused(): void
    {
        $this->expectException( expWorkflowStateSyncException::class );
        $this->expectExceptionMessage( 'ez_lock' );
        expWorkflowStateSync::ensure( $this->definition( array( 'state_group' => 'ez_lock' ) ) );
    }

    public function testChangedGroupIsNotServedFromCache(): void
    {
        expWorkflowStateSync::ensure( $this->definition( array( 'state_group' => 'expwf_a' ) ) );
        expWorkflowStateSync::ensure( $this->definition( array( 'state_group' => 'expwf_b' ) ) );
        self::assertInstanceOf( eZContentObjectStateGroup::class, eZContentObjectStateGroup::fetchByIdentifier( 'expwf_b' ) );
    }

    private function folder()
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => 14,
            'attributes' => array( 'name' => 'State sync ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        return $object;
    }

    private function stateOf( $objectId, $group )
    {
        eZContentObject::clearCache( array( (int) $objectId ) );
        $object = eZContentObject::fetch( (int) $objectId );
        $ids = $object->attribute( 'state_id_array' );
        foreach ( eZContentObjectStateGroup::fetchByIdentifier( $group )->states() as $state )
        {
            if ( in_array( (int) $state->attribute( 'id' ), array_map( 'intval', $ids ), true ) )
                return $state->attribute( 'identifier' );
        }
        return null;
    }

    /** Scenario: Entering review (fired by a user without state/assign) */
    public function testSetStateWorksForAUserWithoutStateAssign(): void
    {
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $object = $this->folder();
        $anonymous = eZUser::fetch( (int) eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ) );
        $before = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( $anonymous, $anonymous->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        try {
        $access = $anonymous->hasAccessTo( 'state', 'assign' );
        self::assertSame( 'no', $access['accessWord'], 'the test needs a user without state/assign' );
        expWorkflowStateSync::setState( $object->attribute( 'id' ), $definition, 'done' );
        self::assertSame( 'done', $this->stateOf( $object->attribute( 'id' ), 'wf_expwf_sync' ) );
        } finally {
            eZUser::setCurrentlyLoggedInUser( $before, $before->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
    }

    /** Scenario: Timer at night (no user logged in), and the previous user is current again */
    public function testPreviousUserIsRestored(): void
    {
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $object = $this->folder();
        $before = eZUser::currentUser();
        expWorkflowStateSync::setState( $object->attribute( 'id' ), $definition, 'done' );
        self::assertSame( $before->attribute( 'contentobject_id' ), eZUser::currentUser()->attribute( 'contentobject_id' ) );
    }

    public function testPreviousUserIsRestoredWhenTheAssignmentThrows(): void
    {
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $before = eZUser::currentUser();
        try
        {
            // A missing object makes updateObjectState() fail after the switch to the system user.
            expWorkflowStateSync::setState( 0, $definition, 'done' );
            self::fail( 'setState() on a missing object did not throw' );
        }
        catch ( Throwable $e )
        {
            self::assertNotInstanceOf( PHPUnit\Framework\AssertionFailedError::class, $e );
        }
        self::assertSame( $before->attribute( 'contentobject_id' ), eZUser::currentUser()->attribute( 'contentobject_id' ) );
    }

    public function testMissingSystemUserIsNamed(): void
    {
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $ini = eZINI::instance( 'expworkflow.ini' );
        $old = $ini->variable( 'Runtime', 'SystemUserID' );
        $ini->setVariable( 'Runtime', 'SystemUserID', '99999999' );
        try
        {
            $this->expectException( expWorkflowStateSyncException::class );
            $this->expectExceptionMessage( '99999999' );
            expWorkflowStateSync::setState( 1, $definition, 'done' );
        }
        finally
        {
            $ini->setVariable( 'Runtime', 'SystemUserID', $old );
        }
    }
}
