<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The task item per stage against the throwaway database (skipped without the exp_test account, like its
 * siblings). Uses the group "Administrator users" (12) of the clean data, whose member is the admin (14).
 * D:add-workflow-runtime/9
 *
 * @group database
 */
class expWorkflowCollaborationHandlerTest extends expWorkflowDatabaseTestCase
{
    const GROUP = 12;
    const MEMBER = 14;
    const AUTHOR = 10;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        // the tests of this class share one database: a second reviewItem() would insert expwf_collab v1 again
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
        eZCollaborationItemHandler::instantiate( 'expworkflow' );
    }

    private function definition( $withTransitions = false )
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_collab', 'name' => 'Collab', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'In review', 'kind' => 'waiting', 'assignee' => array( 'groups' => array( self::GROUP ) ) ),
                array( 'id' => 'done', 'kind' => 'published' ),
            ),
            'transitions' => $withTransitions ? array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person' ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'comment' => 'required' ),
            ) : array(),
        ) );
    }

    private function instance( $stage )
    {
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, language_code, stage, status, created, modified, entered ) VALUES ( '"
            . md5( uniqid( '', true ) ) . "', 1, 1, 1, 'eng-GB', '" . $stage . "', 'running', 1, 1, 1 )" );
        $instance = new expWorkflowInstance();
        $instance->id = (int) $db->lastSerialID( 'expwf_instance', 'id' );
        $instance->objectId = 1;
        $instance->version = 1;
        $instance->stage = $stage;
        return $instance;
    }

    private function participants( $item )
    {
        $out = array();
        foreach ( eZCollaborationItemParticipantLink::fetchParticipantList( array( 'item_id' => $item->attribute( 'id' ) ) ) as $link )
            $out[(int) $link->ParticipantID] = (int) $link->ParticipantRole;
        return $out;
    }

    public function testReviewTaskHasAuthorAndGroupMembersAndNotification(): void
    {
        $definition = $this->definition();
        $instance = $this->instance( 'review' );
        $item = expWorkflowCollaborationHandler::createTask( $instance, $definition->stage( 'review' ), self::AUTHOR );
        self::assertNotNull( $item );
        $participants = $this->participants( $item );
        self::assertSame( eZCollaborationItemParticipantLink::ROLE_AUTHOR, $participants[self::AUTHOR] );
        self::assertSame( eZCollaborationItemParticipantLink::ROLE_APPROVER, $participants[self::MEMBER] );
        $events = eZDB::instance()->arrayQuery( "SELECT id FROM eznotificationevent WHERE event_type_string = 'ezcollaboration' AND data_int1 = " . (int) $item->attribute( 'id' ) );
        self::assertNotEmpty( $events );
        self::assertSame( 'waiting', expCollaborationInbox::stateOf( $item ) );
    }

    /** Author picks only himself: the group member who is not chosen is no participant. D:add-workflow-review-options/5 */
    public function testChosenReviewersReplaceTheAssigneeGroup(): void
    {
        $item = expWorkflowCollaborationHandler::createTask( $this->instance( 'review' ), $this->definition()->stage( 'review' ), self::AUTHOR, array( self::AUTHOR ) );
        self::assertNotNull( $item );
        $participants = $this->participants( $item );
        self::assertSame( array( self::AUTHOR ), array_keys( $participants ) );
        self::assertArrayNotHasKey( self::MEMBER, $participants );
    }

    /** An author who is also a chosen reviewer is listed as approver, and the item stays listed after it closes. */
    public function testApproverRoleWinsForAnAuthorWhoIsAlsoAReviewer(): void
    {
        $definition = $this->definition();
        $item = expWorkflowCollaborationHandler::createTask( $this->instance( 'review' ), $definition->stage( 'review' ), self::AUTHOR, array( self::AUTHOR, self::MEMBER ) );
        self::assertNotNull( $item );
        $participants = $this->participants( $item );
        self::assertSame( eZCollaborationItemParticipantLink::ROLE_APPROVER, $participants[self::AUTHOR] );
        self::assertSame( eZCollaborationItemParticipantLink::ROLE_APPROVER, $participants[self::MEMBER] );
        self::assertCount( 2, $participants );
        expWorkflowCollaborationHandler::closeTask( $item->attribute( 'id' ), expWorkflowTaskLogic::outcome( $definition, 'done' ) );
        $after = $this->participants( eZCollaborationItem::fetch( $item->attribute( 'id' ) ) );
        self::assertSame( eZCollaborationItemParticipantLink::ROLE_APPROVER, $after[self::AUTHOR] );
        $linked = eZDB::instance()->arrayQuery( 'SELECT collaboration_id FROM ezcollab_item_group_link WHERE collaboration_id = '
            . (int) $item->attribute( 'id' ) . ' AND user_id = ' . self::AUTHOR );
        self::assertNotEmpty( $linked );
    }

    /** The inbox counts of the viewer: an author in the assignee group waits for themselves, an author only for others. D:fix-workflow-browser-findings/3 */
    private function countsOf( $userId ): array
    {
        $old = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId );
        try
        {
            $result = expCollaborationInbox::fetch( array( 'status' => 'all', 'limit' => 50 ) );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
        }
        return $result['counts'];
    }

    public function testAuthorWhoIsAnAssigneeIsCountedWaitingForMe(): void
    {
        $definition = $this->definition();
        $item = expWorkflowCollaborationHandler::createTask( $this->instance( 'review' ), $definition->stage( 'review' ), self::MEMBER );
        self::assertNotNull( $item );
        // the author is the creator and, as a group member, an approver
        self::assertSame( self::MEMBER, (int) $item->attribute( 'creator_id' ) );
        $handler = eZCollaborationItemHandler::instantiate( 'expworkflow' );
        self::assertTrue( $handler->inboxIsApprover( $item, self::MEMBER ) );
        self::assertFalse( $handler->inboxIsApprover( $item, 1 ), 'a non-participant is no approver' );
        $counts = $this->countsOf( self::MEMBER );
        self::assertSame( 1, (int) $counts['waiting_for_me'] );
        self::assertSame( 0, (int) $counts['waiting_for_others'] );
    }

    public function testAuthorWhoIsNotAnAssigneeIsCountedWaitingForOthers(): void
    {
        $definition = $this->definition();
        $item = expWorkflowCollaborationHandler::createTask( $this->instance( 'review' ), $definition->stage( 'review' ), self::AUTHOR );
        self::assertNotNull( $item );
        $handler = eZCollaborationItemHandler::instantiate( 'expworkflow' );
        self::assertFalse( $handler->inboxIsApprover( $item, self::AUTHOR ) );
        self::assertTrue( $handler->inboxIsApprover( $item, self::MEMBER ) );
        $counts = $this->countsOf( self::AUTHOR );
        self::assertSame( 0, (int) $counts['waiting_for_me'] );
        self::assertSame( 1, (int) $counts['waiting_for_others'] );
    }

    public function testNotifyItemIsNobodysDecision(): void
    {
        $item = expWorkflowCollaborationHandler::createTask( $this->instance( 'review' ), $this->definition()->stage( 'review' ), self::MEMBER );
        $item->setAttribute( 'data_text2', expWorkflowNotifyAction::TYPE );
        self::assertFalse( eZCollaborationItemHandler::instantiate( 'expworkflow' )->inboxIsApprover( $item, self::MEMBER ) );
    }

    public function testStateAfterApprovalAndSendBack(): void
    {
        $definition = $this->definition();
        foreach ( array( 'done' => 'approved', 'draft' => 'denied' ) as $target => $state )
        {
            $instance = $this->instance( 'review' );
            $item = expWorkflowCollaborationHandler::createTask( $instance, $definition->stage( 'review' ), self::AUTHOR );
            eZDB::instance()->query( "UPDATE expwf_instance SET stage = '" . $target . "' WHERE id = " . $instance->id );
            expWorkflowCollaborationHandler::closeTask( $item->attribute( 'id' ), expWorkflowTaskLogic::outcome( $definition, $target ) );
            $item = eZCollaborationItem::fetch( $item->attribute( 'id' ) );
            self::assertSame( $state, expCollaborationInbox::stateOf( $item ) );
            self::assertSame( eZCollaborationItem::STATUS_INACTIVE, (int) $item->attribute( 'status' ) );
        }
    }

    public function testStageWithoutAssigneeCreatesNothing(): void
    {
        self::assertNull( expWorkflowCollaborationHandler::createTask( $this->instance( 'draft' ), array( 'id' => 'draft' ), self::AUTHOR ) );
    }

    /** A user, a reviewer's Fire and the author's forged Fire against a review item. */
    private function reviewItem( array $reviewers = array() )
    {
        $db = eZDB::instance();
        $def = $this->definition( true );
        // the instance row is written by hand, not by start(), which would make the state group
        expWorkflowStateSync::ensure( $def );
        $db->query( "INSERT INTO expwf_definition ( identifier, name, status, def_version, body, created, modified ) VALUES ( 'expwf_collab', 'Collab', 'published', 1, '"
            . $db->escapeString( json_encode( $def->toArray() ) ) . "', 1, 1 )" );
        // read before the instance row: MySQL answers the last insert of the connection, whatever the table
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );
        $instance = $this->instance( 'review' );
        $db->query( 'UPDATE expwf_instance SET definition_id = ' . $definitionId . ' WHERE id = ' . $instance->id );
        return array( $instance, expWorkflowCollaborationHandler::createTask( $instance, $def->stage( 'review' ), self::AUTHOR, $reviewers ) );
    }

    private function postFire( $item, $transition, $userId )
    {
        $http = eZHTTPTool::instance();
        $http->setPostVariable( 'CollaborationAction_Fire', '1' );
        $http->setPostVariable( 'Collaboration_TransitionID', $transition );
        $http->setPostVariable( 'Collaboration_Comment', 'ok' );
        $old = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId );
        try
        {
            $module = new eZModule( 'collaboration', 'collaboration/action', 'collaboration' );
            eZCollaborationItemHandler::instantiate( 'expworkflow' )->handleCustomAction( $module, $item );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
        }
    }

    public function testAuthorSeesNoApprovalAndForgedFireIsRefused(): void
    {
        list( $instance, $item ) = $this->reviewItem();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::AUTHOR ), self::AUTHOR );
        self::assertSame( array(), eZCollaborationItemHandler::instantiate( 'expworkflow' )->content( $item )['transitions'] );
        $this->postFire( $item, 'approve', self::AUTHOR );
        $row = eZDB::instance()->arrayQuery( 'SELECT stage FROM expwf_instance WHERE id = ' . $instance->id );
        self::assertSame( 'review', $row[0]['stage'] );
    }

    public function testReviewerFireMovesTheInstance(): void
    {
        list( $instance, $item ) = $this->reviewItem();
        $this->postFire( $item, 'approve', self::MEMBER );
        $row = eZDB::instance()->arrayQuery( 'SELECT stage FROM expwf_instance WHERE id = ' . $instance->id );
        self::assertSame( 'done', $row[0]['stage'] );
    }

    /**
     * A new registered user with one role per entry of $roles (each a list of array( module, function )); removed
     * afterwards together with its roles. @return array user id, role ids
     */
    private function temporaryUser( array $roles ): array
    {
        $old = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::MEMBER ), self::MEMBER );
        $login = 'expwf-collab-' . bin2hex( random_bytes( 3 ) );
        $userObject = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user', 'parent_node_id' => 12, 'creator_id' => self::MEMBER,
            'attributes' => array( 'first_name' => 'Collab test', 'last_name' => $login,
                'user_account' => $login . '|' . $login . '@example.invalid|'
                    . eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|'
                    . eZUser::passwordHashTypeName( eZUser::hashType() ) ) ) );
        eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
        self::assertInstanceOf( eZContentObject::class, $userObject );
        $userId = (int) $userObject->attribute( 'id' );
        $roleIds = array();
        foreach ( $roles as $policies )
        {
            $role = eZRole::create( 'expwf collab test ' . $login . ' ' . count( $roleIds ) );
            $role->store();
            foreach ( $policies as $policy )
                $role->appendPolicy( $policy[0], $policy[1] );
            $role->assignToUser( $userId );
            $roleIds[] = (int) $role->attribute( 'id' );
        }
        $this->refreshRights( $userId );
        return array( $userId, $roleIds );
    }

    private function refreshRights( $userId ): void
    {
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userId );
        eZContentObject::clearCache();
    }

    private function removeTemporaryUser( $userId, array $roleIds ): void
    {
        foreach ( $roleIds as $roleId )
            if ( eZRole::fetch( $roleId ) )
                eZRole::removeRole( $roleId );
        eZContentObjectOperations::remove( $userId );
        $this->refreshRights( $userId );
    }

    private function postComment( $item, $userId )
    {
        $http = eZHTTPTool::instance();
        $http->setPostVariable( 'CollaborationAction_Comment', '1' );
        $http->setPostVariable( 'Collaboration_Comment', 'a remark' );
        $old = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId );
        try
        {
            $module = new eZModule( 'collaboration', 'collaboration/action', 'collaboration', false );
            eZCollaborationItemHandler::instantiate( 'expworkflow' )->handleCustomAction( $module, $item );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
            unset( $_POST['CollaborationAction_Comment'], $_POST['Collaboration_Comment'] );
        }
    }

    /** Scenario: Inbox task after read access was withdrawn (Fire and Comment are refused, the instance stays). */
    public function testFireAndCommentAreRefusedAfterReadAccessWasWithdrawn(): void
    {
        list( $userId, $roleIds ) = $this->temporaryUser( array( array( array( 'expworkflow', 'transition' ) ), array( array( 'content', 'read' ) ) ) );
        try
        {
            list( $instance, $item ) = $this->reviewItem( array( $userId ) );
            self::assertNotNull( $item );
            // object 1 lies in the section the clean data lets every member read; the task's content gets a section of its own
            $old = eZUser::currentUser();
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::MEMBER ), self::MEMBER );
            $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::MEMBER,
                                                                         'attributes' => array( 'name' => 'Collab ' . uniqid() ) ) );
            eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
            self::assertInstanceOf( eZContentObject::class, $object );
            $section = new eZSection( array( 'name' => 'expwf hidden ' . uniqid(), 'identifier' => 'expwf_hidden_' . bin2hex( random_bytes( 3 ) ),
                                             'navigation_part_identifier' => 'ezcontentnavigationpart' ) );
            $section->store();
            eZContentObjectTreeNode::assignSectionToSubTree( (int) $object->attribute( 'main_node_id' ), (int) $section->attribute( 'id' ) );
            $instance->objectId = (int) $object->attribute( 'id' );
            eZDB::instance()->query( 'UPDATE expwf_instance SET object_id = ' . $instance->objectId . ' WHERE id = ' . $instance->id );
            // createTask() only links the item; participants() and canFire() read the stored choice
            ( new expWorkflowDbInstanceRepository() )->saveReviewers( $instance->id, 'review', array( $userId ) );
            $this->refreshRights( $userId );
            $handler = eZCollaborationItemHandler::instantiate( 'expworkflow' );
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId );
            try
            {
                self::assertTrue( eZContentObject::fetch( (int) $instance->objectId )->canRead(), 'the reviewer may read the content at first' );
                self::assertNotSame( array(), $handler->content( $item )['transitions'], 'the task offered transitions' );
            }
            finally
            {
                eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
            }
            $db = eZDB::instance();
            $history = 'SELECT kind FROM expwf_history WHERE instance_id = ' . $instance->id;
            $this->postComment( $item, $userId );
            self::assertSame( array( array( 'kind' => 'comment' ) ), $db->arrayQuery( $history ), 'the reviewer could comment while allowed to read' );

            eZRole::removeRole( $roleIds[1] );
            $this->refreshRights( $userId );
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId );
            try
            {
                self::assertFalse( eZContentObject::fetch( (int) $instance->objectId )->canRead(), 'read access is withdrawn' );
            }
            finally
            {
                eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
            }
            // the notice ("not available") is not kept under the CLI (expCollaborationGroupManager::setNotice()); what counts is that nothing moved
            $this->postComment( $item, $userId );
            self::assertCount( 1, $db->arrayQuery( $history ), 'Comment wrote no history entry' );
            $this->postFire( $item, 'approve', $userId );
            self::assertCount( 1, $db->arrayQuery( $history ), 'Fire wrote no history entry' );
            self::assertSame( 'review', $db->arrayQuery( 'SELECT stage FROM expwf_instance WHERE id = ' . $instance->id )[0]['stage'] );
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId );
            try
            {
                self::assertSame( array(), $handler->content( eZCollaborationItem::fetch( $item->attribute( 'id' ) ) )['transitions'], 'the task offers nothing' );
            }
            finally
            {
                eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
            }
        }
        finally
        {
            unset( $_POST['CollaborationAction_Fire'], $_POST['Collaboration_TransitionID'], $_POST['Collaboration_Comment'] );
            $this->removeTemporaryUser( $userId, $roleIds );
        }
    }

    public function testTitleAndContentUseStageAndWorkflowNames(): void
    {
        list( $instance, $item ) = $this->reviewItem();
        $handler = eZCollaborationItemHandler::instantiate( 'expworkflow' );
        self::assertStringEndsWith( " \xE2\x80\x93 In review", $handler->title( $item ) );
        $content = $handler->content( $item );
        self::assertSame( 'In review', $content['stage_name'] );
        self::assertSame( 'Collab', $content['workflow_name'] );
    }

    public function testTitleFallsBackToTheStageIdWithoutADefinition(): void
    {
        list( $instance, $item ) = $this->reviewItem();
        eZDB::instance()->query( 'UPDATE expwf_instance SET definition_id = 0 WHERE id = ' . $instance->id );
        $handler = eZCollaborationItemHandler::instantiate( 'expworkflow' );
        self::assertStringEndsWith( " \xE2\x80\x93 review", $handler->title( $item ) );
        self::assertSame( '', $handler->content( $item )['workflow_name'] );
    }

    public function testAnUnreadableDefinitionBodyFallsBackToTheStageId(): void
    {
        list( $instance, $item ) = $this->reviewItem();
        eZDB::instance()->query( "UPDATE expwf_definition SET body = 'not json'" );
        $handler = eZCollaborationItemHandler::instantiate( 'expworkflow' );
        self::assertStringEndsWith( " \xE2\x80\x93 review", $handler->title( $item ) );
        $content = $handler->content( $item );
        self::assertSame( 'review', $content['stage_name'] );
        self::assertSame( '', $content['workflow_name'] );
        self::assertSame( array(), $content['transitions'] );
    }

    public function testNamesAreReadOncePerItemObject(): void
    {
        list( $instance, $item ) = $this->reviewItem();
        $handler = eZCollaborationItemHandler::instantiate( 'expworkflow' );
        self::assertStringEndsWith( " \xE2\x80\x93 In review", $handler->title( $item ) );
        $db = eZDB::instance();
        $body = str_replace( 'In review', 'Renamed', $db->arrayQuery( 'SELECT body FROM expwf_definition' )[0]['body'] );
        $db->query( "UPDATE expwf_definition SET body = '" . $db->escapeString( $body ) . "'" );
        self::assertSame( 'In review', $handler->content( $item )['stage_name'], 'the same item object reads the names once' );
        $fresh = eZCollaborationItem::fetch( $item->attribute( 'id' ) );
        self::assertStringEndsWith( " \xE2\x80\x93 Renamed", $handler->title( $fresh ) );
    }
}
