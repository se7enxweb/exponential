<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenario: Reviewer edits the content under review. The kernel copy of the pending version: creator is the reviewer,
 * status draft, edit_version stored; a user outside the assignees, a stage without reviewers_may_edit and a user without
 * content/edit are refused. D:add-workflow-review-options/6
 *
 * @group database
 */
class expWorkflowReviewerEditTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    /** @var eZContentObject */
    private $object;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_reviewer', 'expwf_binding', 'expwf_definition' ) as $table )
        {
            if ( eZDB::instance()->arrayQuery( "SHOW TABLES LIKE '" . $table . "'" ) )
                eZDB::instance()->query( 'DELETE FROM ' . $table );
        }
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );
        $class = eZContentClass::fetchByIdentifier( 'folder' );
        self::assertNotNull( $class, 'cleandata holds the folder class' );
        $this->object = eZContentObject::createWithNodeAssignment( eZContentObjectTreeNode::fetch( 2 ), (int) $class->attribute( 'id' ), 'eng-GB' );
        $this->object->setAttribute( 'section_id', 1 );
        $this->object->store();
        $version = $this->object->currentVersion();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->store();
    }

    private function logic(): expWorkflowReviewerEdit
    {
        return expWorkflowKernelReviewerEdit::logic();
    }

    private function definitionId( bool $mayEdit, ?string $edit = null, array $assignees = array( self::ADMIN ) ): int
    {
        $review = array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person' );
        if ( $mayEdit )
            $review['reviewers_may_edit'] = true;
        $reviewStage = array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting', 'assignee' => array( 'users' => $assignees ) );
        if ( $edit !== null )
            $reviewStage['edit'] = $edit;
        $store = new expWorkflowDefinitionStore();
        $store->save( expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'rev_edit', 'name' => 'Edit', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                $reviewStage,
                array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ),
            ),
            'transitions' => array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ), $review ),
        ) ) ) );
        return (int) $store->fetch( 'rev_edit', 1 )['id'];
    }

    private function instance( bool $mayEdit = true, ?string $edit = null, array $assignees = array( self::ADMIN ) ): void
    {
        $db = eZDB::instance();
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, stage, status, entered ) VALUES ( \'rev-1\', '
            . $this->definitionId( $mayEdit, $edit, $assignees ) . ', ' . (int) $this->object->attribute( 'id' ) . ', ' . (int) $this->object->attribute( 'current_version' )
            . ', \'review\', \'running\', ' . time() . ' )' );
    }

    public function testReviewerGetsADraftCopyCreatedByThem(): void
    {
        $this->instance();
        $answer = $this->logic()->start( 'rev-1', self::ADMIN, $this->object->canEdit() );
        self::assertTrue( $answer['ok'], $answer['error'] );
        $copy = $this->object->version( $answer['version'] );
        self::assertNotFalse( $copy );
        self::assertSame( eZContentObjectVersion::STATUS_DRAFT, (int) $copy->attribute( 'status' ) );
        self::assertSame( self::ADMIN, (int) $copy->attribute( 'creator_id' ) );
        self::assertSame( (int) $answer['version'], ( new expWorkflowDbInstanceRepository() )->loadByUuid( 'rev-1' )->editVersion );
    }

    public function testUserOutsideTheAssigneesIsRefused(): void
    {
        $this->instance();
        $answer = $this->logic()->start( 'rev-1', 10, true );
        self::assertSame( 'not_allowed', $answer['error'] );
        self::assertSame( 0, ( new expWorkflowDbInstanceRepository() )->loadByUuid( 'rev-1' )->editVersion );
    }

    /**
     * Scenario: Reviewer corrects through the copy. The stage lets only its assignees edit and its leaving transition
     * allows reviewer edits: an assignee still gets the copy, a user outside the assignees is still refused, and the
     * edit access check admits the assignee on the copy and refuses everyone else.
     */
    public function testReviewerEditStillWorksWhenOnlyAssigneesMayEdit(): void
    {
        $this->instance( true, 'assignees' );
        $answer = $this->logic()->start( 'rev-1', self::ADMIN, $this->object->canEdit() );
        self::assertTrue( $answer['ok'], $answer['error'] );
        $copy = $this->object->version( $answer['version'] );
        self::assertNotFalse( $copy );
        self::assertSame( (int) $answer['version'], ( new expWorkflowDbInstanceRepository() )->loadByUuid( 'rev-1' )->editVersion );
        self::assertTrue( $this->object->editAccess( $copy, false, self::ADMIN ), 'the assignee edits the copy' );
        self::assertSame( 'not_allowed', $this->logic()->start( 'rev-1', 10, true )['error'] );
    }

    /** A user who has the edit right but is not an assignee is refused on the copy by the lock. */
    public function testReviewerCopyIsClosedToANonAssigneeUnderAssignees(): void
    {
        // The only assignee is another user, so the administrator is the one outside the assignees.
        $this->instance( true, 'assignees', array( 10 ) );
        $answer = $this->logic()->start( 'rev-1', 10, true );
        self::assertTrue( $answer['ok'], $answer['error'] );
        $copy = $this->object->version( $answer['version'] );
        self::assertNotFalse( $copy );
        self::assertFalse( $this->object->editAccess( $copy, false, self::ADMIN ) === true );
        self::assertSame( 'not_allowed', $this->logic()->start( 'rev-1', self::ADMIN, true )['error'] );
    }

    /** A definition whose stage forbids editing but allows reviewer edits is refused before it can run. */
    public function testNobodyEditWithReviewerEditsIsRefusedByTheValidator(): void
    {
        $data = array(
            'identifier' => 'rev_edit', 'name' => 'Edit', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting', 'edit' => 'nobody', 'assignee' => array( 'users' => array( self::ADMIN ) ) ),
                array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person', 'reviewers_may_edit' => true ),
            ),
        );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $data ), new expWorkflowArrayEnvironment( array( 'roles' => array( 4 ) ) ) );
        $keys = array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
        self::assertContains( 'transition:approve:edit_conflicts_reviewer_edit', $keys );
    }

    public function testStageWithoutReviewersMayEditIsRefused(): void
    {
        $this->instance( false );
        self::assertSame( 'not_allowed', $this->logic()->start( 'rev-1', self::ADMIN, true )['error'] );
    }

    public function testUserWithoutTheEditRightIsRefused(): void
    {
        $this->instance();
        // The view passes $object->canEdit() of the current user; false is what a user without content/edit gets.
        self::assertSame( 'cannot_edit', $this->logic()->start( 'rev-1', self::ADMIN, false )['error'] );
        self::assertSame( 0, ( new expWorkflowDbInstanceRepository() )->loadByUuid( 'rev-1' )->editVersion );
    }

    /**
     * Scenario: Reviewer corrects a typo. Measured 01.12.2026 on a throwaway database (exp_test account): the assertions below hold
     * (the old pending version archived, its process cancelled).
     */
    public function testReviewerCopySentForPublishingRebasesAndArchivesTheOldVersion(): void
    {
        $this->instance();
        $repository = new expWorkflowDbInstanceRepository();
        $answer = $this->logic()->start( 'rev-1', self::ADMIN, true );
        self::assertTrue( $answer['ok'], $answer['error'] );
        $oldNo = (int) $this->object->attribute( 'current_version' );
        $process = eZWorkflowProcess::create( uniqid( 'gate', true ), array( 'workflow_id' => 0, 'object_id' => (int) $this->object->attribute( 'id' ), 'version' => $answer['version'] ) );
        $process->store();
        ( new expWorkflowGateType() )->execute( $process, null );
        $instance = $repository->loadByUuid( 'rev-1' );
        self::assertSame( (int) $answer['version'], $instance->version );
        self::assertSame( 0, $instance->editVersion );

        $old = eZWorkflowProcess::create( uniqid( 'gate', true ), array( 'workflow_id' => 0, 'object_id' => (int) $this->object->attribute( 'id' ), 'version' => $oldNo ) );
        $old->store();
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, ( new expWorkflowGateType() )->execute( $old, null ) );
        self::assertSame( eZContentObjectVersion::STATUS_ARCHIVED, (int) $this->object->version( $oldNo )->attribute( 'status' ) );
        self::assertNull( $repository->runningForVersion( (int) $this->object->attribute( 'id' ), $oldNo ) );
    }

    /**
     * Scenario: end to end. Author's version pending, the reviewer edits through the copy, both reviewers vote, the gate
     * re-run lets the reviewer's version publish. Measured 01.12.2026 on a throwaway database (exp_test account): the assertions below hold
     * (reviewer's version published, author's version archived and still readable). D:add-workflow-review-options/6
     */
    public function testEndToEndReviewerEditThenQuorumPublishesTheReviewersVersion(): void
    {
        $repository = new expWorkflowDbInstanceRepository();
        $store = new expWorkflowDefinitionStore();
        $definitionObject = expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'rev_e2e', 'name' => 'E2E', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting', 'assignee' => array( 'users' => array( self::ADMIN, 10 ) ) ),
                array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person',
                    'quorum' => array( 'min' => 2 ), 'reviewers_may_edit' => true ),
            ),
        ) ) );
        $store->save( $definitionObject );
        // the instance row is written by hand, not by start(), which would make the state group
        expWorkflowStateSync::ensure( $definitionObject );
        $definition = $store->fetch( 'rev_e2e', 1 );
        $db = eZDB::instance();
        $objectId = (int) $this->object->attribute( 'id' );
        $oldNo = (int) $this->object->attribute( 'current_version' );
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, stage, status, entered ) VALUES ( \'rev-1\', '
            . (int) $definition['id'] . ', ' . $objectId . ', ' . $oldNo . ', \'review\', \'running\', ' . time() . ' )' );

        // The reviewer's copy, sent for publishing: the gate rebases the instance onto it.
        $answer = $this->logic()->start( 'rev-1', self::ADMIN, true );
        self::assertTrue( $answer['ok'], $answer['error'] );
        $newNo = (int) $answer['version'];
        $process = eZWorkflowProcess::create( uniqid( 'gate', true ), array( 'workflow_id' => 0, 'object_id' => $objectId, 'version' => $newNo ) );
        $process->store();
        ( new expWorkflowGateType() )->execute( $process, null );
        self::assertSame( $newNo, $repository->loadByUuid( 'rev-1' )->version );

        // Both reviewers vote; the second vote moves the instance.
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $first = $engine->fire( $repository->loadByUuid( 'rev-1' ), $definitionObject, 'approve', 'person', array(
            'userId' => self::ADMIN, 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array() ) );
        self::assertSame( 'voted', $first->outcome );
        $second = $engine->fire( $repository->loadByUuid( 'rev-1' ), $definitionObject, 'approve', 'person', array(
            'userId' => 10, 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array() ) );
        self::assertSame( 'fired', $second->outcome );
        self::assertSame( 'done', $repository->loadByUuid( 'rev-1' )->stage );

        // The old version's deferred process is superseded and archives the author's version (D6 row 2).
        $oldProcess = eZWorkflowProcess::create( uniqid( 'gate', true ), array( 'workflow_id' => 0, 'object_id' => $objectId, 'version' => $oldNo ) );
        $oldProcess->store();
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, ( new expWorkflowGateType() )->execute( $oldProcess, null ) );

        // The cron re-run accepts the reviewer's version, which then publishes.
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, ( new expWorkflowGateType() )->execute( $process, null ) );
        $copy = $this->object->version( $newNo );
        $copy->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $copy->sync();
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectId, 'version' => $newNo ) );
        eZContentObject::clearCache( array( $objectId ) );
        $object = eZContentObject::fetch( $objectId );

        self::assertSame( $newNo, (int) $object->attribute( 'current_version' ) );
        self::assertSame( eZContentObjectVersion::STATUS_PUBLISHED, (int) $object->version( $newNo )->attribute( 'status' ) );
        $author = $object->version( $oldNo );
        self::assertNotFalse( $author, 'the author\'s version stays readable' );
        self::assertSame( eZContentObjectVersion::STATUS_ARCHIVED, (int) $author->attribute( 'status' ) );
        $numbers = array();
        foreach ( $object->versions() as $v )
            $numbers[] = (int) $v->attribute( 'version' );
        self::assertContains( $oldNo, $numbers );
        self::assertContains( $newNo, $numbers );
    }
    /** A pending copy (a publish under way) keeps blocking; a missing or archived one is gone. D:fix-workflow-runtime-robustness/8a */
    public function testOnlyAMissingOrArchivedCopyIsGone(): void
    {
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14 );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => 14,
            'attributes' => array( 'name' => 'Copy ' . uniqid() ) ) );
        $copy = $object->createNewVersion();
        $id = (int) $object->attribute( 'id' );
        $no = (int) $copy->attribute( 'version' );
        self::assertFalse( expWorkflowKernelReviewerEdit::copyGone( $id, $no ), 'draft' );
        foreach ( array( eZContentObjectVersion::STATUS_PENDING => false, eZContentObjectVersion::STATUS_ARCHIVED => true ) as $status => $gone )
        {
            $copy->setAttribute( 'status', $status );
            $copy->sync();
            self::assertSame( $gone, expWorkflowKernelReviewerEdit::copyGone( $id, $no ), (string) $status );
        }
        self::assertTrue( expWorkflowKernelReviewerEdit::copyGone( $id, $no + 50 ), 'missing' );
    }
}
