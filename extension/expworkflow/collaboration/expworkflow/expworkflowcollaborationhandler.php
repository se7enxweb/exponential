<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The collaboration item of a stage with assignees. data_int1 object id, data_int2 version, data_int3 instance id,
 * data_text1 outcome (approved/denied/cancelled, empty while open), data_text2 the stage the item was made for.
 * Registered by settings/collaboration.ini.append.php. D:add-workflow-runtime/9
 */
class expWorkflowCollaborationHandler extends eZCollaborationItemHandler
{
    const MESSAGE_TYPE_COMMENT = 1;

    /** @var WeakMap|null names() per item object: the line and full views ask for them more than once per request */
    protected $names = null;

    public function __construct()
    {
        parent::__construct(
            'expworkflow',
            ezpI18n::tr( 'extension/expworkflow', 'Workflow task' ),
            array( 'use-messages' => true,
                   'notification-types' => true,
                   'notification-collection-handling' => eZCollaborationItemHandler::NOTIFICATION_COLLECTION_PER_PARTICIPATION_ROLE ) );
    }

    /**
     * Names of the item for display: workflow, stage (falls back to the stage id) and content (falls back to #<id>).
     *
     * @return array{workflow: string, stage: string, content: string, operation: string}
     */
    protected function names( $collaborationItem )
    {
        // Keyed by the object, not the item id: the handler outlives the item (instantiate() caches it).
        $this->names = $this->names ?? new WeakMap();
        if ( isset( $this->names[$collaborationItem] ) )
            return $this->names[$collaborationItem];
        $stageId = (string) $collaborationItem->attribute( 'data_text2' );
        $names = array( 'workflow' => '', 'stage' => $stageId, 'content' => '', 'operation' => '' );
        $instance = ( new expWorkflowDbInstanceRepository() )->load( (int) $collaborationItem->attribute( 'data_int3' ) );
        if ( $instance )
        {
            // The held change, so the inbox says what is waiting. D:add-workflow-content-change-gates/9
            $names['operation'] = expWorkflowTaskLogic::operationText( $instance->operation, $instance->operationArgs, array( 'expWorkflowContentTab', 'nodeName' ) );
            $definition = self::definitionOf( $instance );
            if ( $definition )
            {
                $names['workflow'] = $definition->name();
                $stage = $definition->stage( $stageId );
                if ( is_array( $stage ) && isset( $stage['name'] ) && trim( (string) $stage['name'] ) !== '' )
                    $names['stage'] = (string) $stage['name'];
            }
        }
        $objectId = (int) $collaborationItem->attribute( 'data_int1' );
        $version = eZContentObjectVersion::fetchVersion( (int) $collaborationItem->attribute( 'data_int2' ), $objectId );
        $names['content'] = $version && trim( (string) $version->attribute( 'name' ) ) !== '' ? (string) $version->attribute( 'name' ) : '#' . $objectId;
        return $this->names[$collaborationItem] = $names;
    }

    /** @return expWorkflowDefinition|null the instance's definition version; null when it is gone or its body is unreadable */
    protected static function definitionOf( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        try
        {
            return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        }
        catch ( InvalidArgumentException $e )
        {
            return null; // the inbox shows the stage id instead of failing the page
        }
    }

    function title( $collaborationItem )
    {
        $names = $this->names( $collaborationItem );
        $title = expWorkflowTaskLogic::title( $names['content'], $names['stage'], $names['operation'] );
        return $title !== '' ? $title : ezpI18n::tr( 'extension/expworkflow', 'Workflow task' );
    }

    function content( $collaborationItem )
    {
        // The modified value the page is built from; the Fire form sends it back as seenModified. D:add-workflow-review-options/2
        $instance = ( new expWorkflowDbInstanceRepository() )->load( (int) $collaborationItem->attribute( 'data_int3' ) );
        $names = $this->names( $collaborationItem );
        return array( 'modified' => $instance ? (int) $instance->modified : 0,
                      'workflow_name' => $names['workflow'],
                      'stage_name' => $names['stage'],
                      'content_object_id' => (int) $collaborationItem->attribute( 'data_int1' ),
                      'content_object_version' => (int) $collaborationItem->attribute( 'data_int2' ),
                      'instance_id' => (int) $collaborationItem->attribute( 'data_int3' ),
                      'outcome' => (string) $collaborationItem->attribute( 'data_text1' ),
                      'stage' => (string) $collaborationItem->attribute( 'data_text2' ),
                      'instance_uuid' => $instance ? $instance->uuid : '',
                      'reviewer_edit' => $instance && $instance->isRunning() && (string) $instance->stage === (string) $collaborationItem->attribute( 'data_text2' )
                          && expWorkflowKernelReviewerEdit::offered( expWorkflowKernelReviewerEdit::logic(), $instance, (int) eZUser::currentUser()->attribute( 'contentobject_id' ) ),
                      // The comment form is for a task that still waits: not a notify message, not a left stage. D:fix-workflow-browser-findings/4
                      'can_comment' => $instance && (string) $collaborationItem->attribute( 'data_text1' ) === ''
                          && (string) $collaborationItem->attribute( 'data_text2' ) !== expWorkflowNotifyAction::TYPE
                          && (string) $collaborationItem->attribute( 'data_text2' ) === (string) $instance->stage,
                      'transitions' => (string) $collaborationItem->attribute( 'data_text1' ) === '' ? $this->offeredFor( $collaborationItem ) : array() );
    }

    /**
     * Instance, definition and the viewing user as availableTransitions() takes them; null when the instance is gone
     * or the viewing user may not read its content ($denied is then true). D:add-workflow-runtime/9
     */
    protected function firingContext( $collaborationItem, &$denied = false )
    {
        $denied = false;
        $repository = new expWorkflowDbInstanceRepository();
        $instance = $repository->load( (int) $collaborationItem->attribute( 'data_int3' ) );
        if ( !$instance )
            return null;
        $definition = self::definitionOf( $instance );
        if ( !$definition )
            return null;
        $user = eZUser::currentUser();
        $object = eZContentObject::fetch( (int) $instance->objectId );
        // Being an assignee does not cover reading the content. D:fix-workflow-security-hardening/3
        if ( !$object || !$object->canRead() )
        {
            $denied = true;
            return null;
        }
        $paths = array();
        foreach ( $object->assignedNodes() as $node )
            $paths[] = $node->attribute( 'path_string' );
        $facts = array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ), 'paths' => $paths );
        return array( 'repository' => $repository, 'instance' => $instance, 'definition' => $definition,
                      'user' => array( 'access' => $user->hasAccessTo( 'expworkflow', 'transition' ), 'userRoleIds' => $user->roleIDList(), 'facts' => $facts,
                                       'userId' => (int) $user->attribute( 'contentobject_id' ) ) );
    }

    /** @return array[] the transitions the item offers the viewing user, see expWorkflowInboxLogic::offered() */
    protected function offeredFor( $collaborationItem )
    {
        $context = $this->firingContext( $collaborationItem );
        if ( !$context )
            return array();
        $engine = new expWorkflowEngine( $context['repository'], new expWorkflowKernelStageEffects() );
        return expWorkflowInboxLogic::offered( $engine->availableTransitions( $context['instance'], $context['definition'], $context['user'] ),
            (string) $collaborationItem->attribute( 'data_text2' ), $context['instance']->stage );
    }

    function notificationParticipantTemplate( $participantRole )
    {
        if ( $participantRole == eZCollaborationItemParticipantLink::ROLE_APPROVER )
            return 'approve.tpl';
        if ( $participantRole == eZCollaborationItemParticipantLink::ROLE_AUTHOR )
            return 'author.tpl';
        return false;
    }

    function readItem( $collaborationItem, $viewMode = false )
    {
        $collaborationItem->setLastRead();
    }

    function messageCount( $collaborationItem )
    {
        return eZCollaborationItemMessageLink::fetchItemCount( array( 'item_id' => $collaborationItem->attribute( 'id' ) ) );
    }

    function unreadMessageCount( $collaborationItem )
    {
        $status = $collaborationItem->attribute( 'user_status' );
        $lastRead = $status ? $status->attribute( 'last_read' ) : 0;
        return eZCollaborationItemMessageLink::fetchItemCount( array( 'item_id' => $collaborationItem->attribute( 'id' ),
                                                                      'conditions' => array( 'modified' => array( '>', $lastRead ) ) ) );
    }

    /** Waiting while the instance is still in the item's stage, else the outcome. See expCollaborationInbox::stateOf(). */
    function inboxState( $collaborationItem )
    {
        if ( (string) $collaborationItem->attribute( 'data_text2' ) === expWorkflowNotifyAction::TYPE )
            return 'closed'; // a notify message is nobody's task. D:add-workflow-integrations/2
        $current = '';
        $rows = eZDB::instance()->arrayQuery( 'SELECT stage FROM expwf_instance WHERE id = ' . (int) $collaborationItem->attribute( 'data_int3' ) );
        if ( is_array( $rows ) && $rows )
            $current = (string) $rows[0]['stage'];
        return expWorkflowTaskLogic::inboxState( (string) $collaborationItem->attribute( 'data_text1' ),
            (string) $collaborationItem->attribute( 'data_text2' ), $current );
    }

    /**
     * Whether the viewer decides on the item: the approver link role, not the creator rule of the kernel inbox, so an
     * author who is also in the assignee group counts as waiting for them. A notify item has no decision.
     * D:fix-workflow-browser-findings/3
     */
    function inboxIsApprover( $collaborationItem, $userID )
    {
        if ( (string) $collaborationItem->attribute( 'data_text2' ) === expWorkflowNotifyAction::TYPE )
            return false;
        $link = eZCollaborationItemParticipantLink::fetch( (int) $collaborationItem->attribute( 'id' ), (int) $userID );
        return $link && (int) $link->ParticipantRole === eZCollaborationItemParticipantLink::ROLE_APPROVER;
    }

    /** Users of the groups: every user object below the group's nodes, as eZApproveType does. */
    public static function expandGroups( array $groupIds )
    {
        $users = array();
        $classIds = eZUser::contentClassIDs();
        foreach ( $groupIds as $groupId )
        {
            $group = eZContentObject::fetch( (int) $groupId );
            if ( !$group )
                continue;
            foreach ( $group->attribute( 'assigned_nodes' ) as $node )
            {
                $nodes = $node->subTree( array( 'ClassFilterType' => 'include', 'ClassFilterArray' => $classIds, 'Limitation' => array() ) );
                foreach ( $nodes as $userNode )
                    $users[] = (int) $userNode->attribute( 'contentobject_id' );
            }
        }
        return $users;
    }

    /**
     * Creates the item of an instance entering the stage: author (role author) and the assignee users plus the
     * expanded groups (role approver), notification event. An author who is also an assignee is
     * listed as approver.
     *
     * @param int[] $reviewers chosen reviewers; when given they are the approvers instead of the assignee groups
     * @return eZCollaborationItem|null null when the stage has no assignee
     */
    public static function createTask( expWorkflowInstance $instance, array $stage, $authorId, array $reviewers = array() )
    {
        // Chosen reviewers replace the assignee for this instance. D:add-workflow-review-options/5
        $approvers = expWorkflowTaskLogic::approversFor( expWorkflowTaskLogic::assignees( $stage ), $reviewers, array( __CLASS__, 'expandGroups' ) );
        if ( !$approvers )
            return null;
        $authorId = (int) $authorId;
        $item = eZCollaborationItem::create( 'expworkflow', $authorId );
        $item->setAttribute( 'data_int1', (int) $instance->objectId );
        $item->setAttribute( 'data_int2', (int) $instance->version );
        $item->setAttribute( 'data_int3', (int) $instance->id );
        $item->setAttribute( 'data_text1', '' );
        $item->setAttribute( 'data_text2', isset( $stage['id'] ) ? (string) $stage['id'] : '' );
        $item->store();
        $itemId = $item->attribute( 'id' );
        // Approvers first: an author who is also an assignee gets the approver link (one link per participant) and
        // inboxIsApprover() counts them as waiting for themselves; the author still sees the item.
        $roles = array( array( $approvers, eZCollaborationItemParticipantLink::ROLE_APPROVER ),
                        array( $authorId ? array( $authorId ) : array(), eZCollaborationItemParticipantLink::ROLE_AUTHOR ) );
        $seen = array();
        foreach ( $roles as $entry )
        {
            foreach ( $entry[0] as $participantId )
            {
                if ( isset( $seen[$participantId] ) )
                    continue; // one link per participant: the first role wins
                $seen[$participantId] = true;
                eZCollaborationItemParticipantLink::create( $itemId, $participantId, $entry[1], eZCollaborationItemParticipantLink::TYPE_USER )->store();
                $groupId = eZCollaborationProfile::instance( $participantId )->attribute( 'main_group' );
                eZCollaborationItemGroupLink::addItem( $groupId, $itemId, $participantId );
            }
        }
        $item->createNotificationEvent();
        return $item;
    }

    /** Closes the item with the outcome: inactive for every participant. */
    public static function closeTask( $itemId, $outcome )
    {
        $item = eZCollaborationItem::fetch( (int) $itemId );
        if ( !$item )
            return false;
        $item->setAttribute( 'data_text1', (string) $outcome );
        $item->setAttribute( 'status', eZCollaborationItem::STATUS_INACTIVE );
        $item->setAttribute( 'modified', time() );
        $item->setIsActive( false );
        $item->sync();
        return true;
    }

    /**
     * The custom action Comment (Collaboration_Comment): a comment without a transition, for the participants of the item.
     * D:add-workflow-review-options/7
     */
    protected function comment( $module, $collaborationItem, array $redirect )
    {
        $context = $this->firingContext( $collaborationItem, $denied );
        if ( $denied )
        {
            expCollaborationGroupManager::setNotice( 'warning', ezpI18n::tr( 'extension/expworkflow', 'This action is not available for you on this task.' ) );
            return $module->redirectToView( 'item', $redirect );
        }
        $http = eZHTTPTool::instance();
        $stage = $context ? $context['definition']->stage( (string) $context['instance']->stage ) : null;
        $result = null;
        if ( $stage && (string) $collaborationItem->attribute( 'data_text1' ) === '' && (string) $collaborationItem->attribute( 'data_text2' ) === (string) $context['instance']->stage )
        {
            $engine = new expWorkflowEngine( $context['repository'], new expWorkflowKernelStageEffects() );
            $result = $engine->comment( $context['instance'], $context['definition'], $context['user']['userId'],
                $http->hasPostVariable( 'Collaboration_Comment' ) ? (string) $http->postVariable( 'Collaboration_Comment' ) : '',
                array( 'participants' => expWorkflowRecipients::participants( $context['instance'], $stage,
                    $context['repository']->reviewers( $context['instance']->id, (string) $context['instance']->stage ) ) ) );
        }
        if ( $result && $result->ok )
            expCollaborationGroupManager::setNotice( 'success', ezpI18n::tr( 'extension/expworkflow', 'The comment was added.' ) );
        else
            expCollaborationGroupManager::setNotice( 'warning', $result && $result->reason === 'comment_empty'
                ? ezpI18n::tr( 'extension/expworkflow', 'The comment is empty.' )
                : ezpI18n::tr( 'extension/expworkflow', 'The comment could not be added.' ) );
        return $module->redirectToView( 'item', $redirect );
    }

    /**
     * The custom action Fire (Collaboration_TransitionID, Collaboration_Comment): the same engine call as the
     * Workflow tab, so permission and comment rules are the engine's. D:add-workflow-runtime/9
     */
    function handleCustomAction( $module, $collaborationItem )
    {
        $redirect = array( 'full', $collaborationItem->attribute( 'id' ) );
        if ( $this->isCustomAction( 'Comment' ) )
            return $this->comment( $module, $collaborationItem, $redirect );
        if ( !$this->isCustomAction( 'Fire' ) )
            return $module->redirectToView( 'item', $redirect );

        $context = $this->firingContext( $collaborationItem );
        $offered = $context && (string) $collaborationItem->attribute( 'data_text1' ) === '' ? $this->offeredFor( $collaborationItem ) : array();
        $http = eZHTTPTool::instance();
        $taken = expWorkflowInboxLogic::accept( $http->hasPostVariable( 'Collaboration_TransitionID' ) ? $http->postVariable( 'Collaboration_TransitionID' ) : '',
            $http->hasPostVariable( 'Collaboration_Comment' ) ? $http->postVariable( 'Collaboration_Comment' ) : '', $offered );
        if ( !$taken['ok'] )
        {
            expCollaborationGroupManager::setNotice( 'warning', ezpI18n::tr( 'extension/expworkflow', 'This action is not available for you on this task.' ) );
            return $module->redirectToView( 'item', $redirect );
        }

        $engine = new expWorkflowEngine( $context['repository'], new expWorkflowKernelStageEffects() );
        $result = $engine->fire( $context['instance'], $context['definition'], $taken['transition'], 'person',
            array( 'userId' => (int) eZUser::currentUserID(), 'comment' => $taken['comment'],
                   // The modified value the page showed, so a vote on a stale page is refused. D:add-workflow-review-options/2
                   'seenModified' => $http->hasPostVariable( 'Collaboration_SeenModified' ) ? (int) $http->postVariable( 'Collaboration_SeenModified' ) : 0,
                   'access' => $context['user']['access'], 'userRoleIds' => $context['user']['userRoleIds'], 'facts' => $context['user']['facts'] ) );
        if ( $result->ok )
            expCollaborationGroupManager::setNotice( 'success', ezpI18n::tr( 'extension/expworkflow', 'The transition was fired.' ) );
        elseif ( $result->reason === 'comment_required' )
            expCollaborationGroupManager::setNotice( 'warning', ezpI18n::tr( 'extension/expworkflow', 'This transition needs a comment.' ) );
        elseif ( $result->reason === 'already_voted' )
            expCollaborationGroupManager::setNotice( 'warning', ezpI18n::tr( 'extension/expworkflow/error', expWorkflowRuntimeActions::errorKey( $result->reason ) ) );
        else
            expCollaborationGroupManager::setNotice( 'warning', ezpI18n::tr( 'extension/expworkflow', 'The transition could not be fired.' ) );
        return $module->redirectToView( 'item', $redirect );
    }
}
