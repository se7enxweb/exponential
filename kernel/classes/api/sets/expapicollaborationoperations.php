<?php
/**
 * The set collaboration (doc/eng-us/headless/collaboration.md): the requester's collaboration groups, the items in
 * them with state and read state, one item with its participants and messages, and what the collaboration pages do
 * with them: groups created, renamed and deleted, an item filed in a group, a message added, an item marked read.
 *
 *   GET    /api/content/v1/collaboration/groups                 collaborationGroups
 *   POST   /api/content/v1/collaboration/groups                 collaborationGroupsCreate
 *   PATCH  /api/content/v1/collaboration/groups/{id}            collaborationGroupsRename
 *   DELETE /api/content/v1/collaboration/groups/{id}            collaborationGroupsDelete
 *   GET    /api/content/v1/collaboration/items                  collaborationItems
 *   GET    /api/content/v1/collaboration/items/{id}             collaborationItem
 *   POST   /api/content/v1/collaboration/items/{id}/group       collaborationItemsMove
 *   POST   /api/content/v1/collaboration/items/{id}/read        collaborationItemsMarkRead
 *   POST   /api/content/v1/collaboration/items/{id}/messages    collaborationMessagesAdd
 *
 * The rules are the pages' own, through the same functions: the policy collaboration/* (the module's views have no
 * function of their own, so the module policy is what opens them), the groups of the requester only
 * (expCollaborationGroupManager), an item only for whoever may open it (expCollaborationActions::canOpen(): its
 * participants, and whoever the filter collaboration/item/access lets in), a message only as the approval page takes
 * one (expCollaborationActions::messageRefusal()), read as opening the item marks it (markRead()). Participants and
 * message authors are named by user (or user group) id and name only; never an e-mail address or another field of
 * their account. The set editorial keeps its inbox and approval decisions; this set is the rest of the module.
 *
 * The event collaboration.message.added is for one recipient: when a message is added to an item (here, through
 * editorial.approval.comment or on the approval page: all through expCollaborationActions::addMessage()), each
 * participant but the author hears it (a group participant: its enabled members, at most RECIPIENT_MAX), over the
 * GraphQL subscription stream or events.feed, never a webhook. It carries the item id, its type and the message id;
 * the text comes from collaborationItem, which checks that the user may still open the item.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiCollaborationOperations implements expApiOperationEventProvider
{
    /** A message was added to an item: for each participant but the author, never a webhook */
    const MESSAGE_ADDED = 'collaboration.message.added';

    /** The most recipients of one message (participants and the members of participant groups) */
    const RECIPIENT_MAX = 200;

    /** eZCollaborationItemParticipantLink::TYPE_* => the contract's name */
    const PARTICIPANT_TYPES = array( 1 => 'user', 2 => 'group' );

    /** eZCollaborationItemParticipantLink::ROLE_* => the contract's name */
    const PARTICIPANT_ROLES = array( 1 => 'standard', 2 => 'observer', 3 => 'owner', 4 => 'approver', 5 => 'author' );

    /** The problems of an item */
    const ITEM_PROBLEMS = array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) );

    public function set()
    {
        return 'collaboration';
    }

    public function description()
    {
        return 'The requester\'s collaboration groups and items with participants and messages: file, read, comment.';
    }

    public function version()
    {
        return '1';
    }

    public function eventKinds()
    {
        return array( self::MESSAGE_ADDED => array( 'description' => 'A message was added to a collaboration item the recipient takes part in (only that user hears it; never the author).',
                                                    'recipient' => true, 'policy' => array( 'collaboration', '*' ),
                                                    'fields' => array( 'itemId' => 'int', 'itemType' => 'string', 'messageId' => 'int' ) ) );
    }

    /**
     * The users who hear a new message (pure): the user participants and the members of the group participants, each
     * once, never the author, at most RECIPIENT_MAX.
     *
     * @param array[] $participants array( type => 1 user | 2 group, id => user or group object id )
     * @param int $authorId
     * @param callable $groupMembers function( int $groupId, int $max ): int[] the enabled users of a group
     * @return int[]
     */
    public static function messageRecipients( array $participants, $authorId, $groupMembers )
    {
        $users = array();
        foreach ( $participants as $p )
        {
            if ( count( $users ) >= self::RECIPIENT_MAX )
                break;
            if ( (int)$p['type'] === 1 )
                $users[(int)$p['id']] = true;
            else if ( (int)$p['type'] === 2 )
                foreach ( (array)call_user_func( $groupMembers, (int)$p['id'], self::RECIPIENT_MAX ) as $member )
                    $users[(int)$member] = true;
        }
        unset( $users[(int)$authorId], $users[0] );
        return array_slice( array_keys( $users ), 0, self::RECIPIENT_MAX );
    }

    /**
     * expCollaborationActions::addMessage() stored a message: the event collaboration.message.added for each
     * participant but the author, where the set is served and somebody listens. Never throws.
     *
     * @param eZCollaborationItem $item
     * @param eZCollaborationSimpleMessage $message
     * @param int $authorId
     * @return int how many recipients it was noted for
     */
    public static function noteMessageAdded( $item, $message, $authorId )
    {
        try
        {
            if ( !class_exists( 'expGraphQLEventListener' ) || !class_exists( 'expGraphQLEventKinds' ) || !expGraphQLEventListener::active() )
                return 0;
            if ( expGraphQLEventKinds::forSiteAccess()->definition( self::MESSAGE_ADDED ) === null )
                return 0;
            $participants = array();
            // as objects: a list fetched as arrays leaves arrays in the per-participant cache that later code reads as objects
            foreach ( (array)eZCollaborationItemParticipantLink::fetchParticipantList( array( 'item_id' => (int)$item->attribute( 'id' ) ) ) as $link )
                $participants[] = array( 'type' => (int)$link->attribute( 'participant_type' ), 'id' => (int)$link->attribute( 'participant_id' ) );
            $fields = array( 'itemId' => (int)$item->attribute( 'id' ), 'itemType' => (string)$item->attribute( 'type_identifier' ),
                             'messageId' => (int)$message->attribute( 'id' ) );
            $noted = 0;
            foreach ( self::messageRecipients( $participants, $authorId, array( __CLASS__, 'groupMembers' ) ) as $userId )
                if ( expGraphQLEventListener::packageEvent( self::MESSAGE_ADDED, $fields, 0, array(), $userId ) )
                    $noted++;
            return $noted;
        }
        catch ( Throwable $e )
        {
            return 0;
        }
    }

    /**
     * The enabled users at or below a user group (nested groups included), at most $max.
     *
     * @param int $groupId the group's object id
     * @param int $max
     * @return int[]
     */
    public static function groupMembers( $groupId, $max )
    {
        $group = eZContentObject::fetch( (int)$groupId );
        $node = $group instanceof eZContentObject ? $group->attribute( 'main_node' ) : null;
        if ( !$node instanceof eZContentObjectTreeNode )
            return array();
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT DISTINCT t.contentobject_id FROM ezcontentobject_tree t, ezuser u, ezuser_setting s
                                  WHERE t.contentobject_id = u.contentobject_id AND s.user_id = u.contentobject_id AND s.is_enabled = 1
                                  AND t.path_string LIKE '" . $db->escapeString( (string)$node->attribute( 'path_string' ) ) . "%'",
                                 array( 'limit' => max( 1, (int)$max ) ) );
        return array_map( 'intval', array_column( (array)$rows, 'contentobject_id' ) );
    }

    public function isAvailable()
    {
        return class_exists( 'eZCollaborationItem' ) && class_exists( 'expCollaborationInbox' ) && class_exists( 'expCollaborationActions' )
               && class_exists( 'expCollaborationGroupManager' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $bool = array( 'type' => 'boolean' );
        $string = array( 'type' => 'string' );
        $iso = array( 'type' => 'string', 'description' => 'ISO 8601.' );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $object = function ( array $properties ) { return array( 'type' => 'object', 'required' => array_keys( $properties ), 'properties' => $properties ); };
        $item = array( 'id' => $int, 'type' => $string, 'typeName' => $string,
                       'state' => array( 'type' => 'string', 'enum' => array( 'waiting', 'approved', 'denied', 'open', 'closed' ) ),
                       'title' => $string, 'objectId' => $int, 'version' => $int, 'authorId' => $int,
                       'authorName' => array( 'type' => 'string', 'description' => 'The name of the user who started the item.' ),
                       'isCreator' => $bool, 'isApprover' => $bool,
                       'unread' => array( 'type' => 'boolean', 'description' => 'Not opened since it changed, or messages of others not read.' ),
                       'unreadMessages' => $int, 'messageCount' => $int,
                       'groupId' => array( 'type' => 'integer', 'description' => 'The requester\'s group the item is filed in (0: none).' ),
                       'groupTitle' => $string, 'created' => $iso, 'modified' => $iso );
        $group = array( 'id' => $int, 'parentId' => array( 'type' => 'integer', 'description' => '0: a group at the top.' ), 'title' => $string,
                        'depth' => $int, 'isMain' => array( 'type' => 'boolean', 'description' => 'The main group: where new items land; never renamed or deleted.' ),
                        'items' => $int, 'unreadItems' => $int );
        return array(
            'CollaborationGroup' => $object( $group ),
            'CollaborationGroups' => $object( array( 'mainGroupId' => $int, 'items' => array( 'type' => 'array', 'items' => $ref( 'CollaborationGroup' ) ) ) ),
            'CollaborationGroupDeleted' => $object( array( 'id' => $int, 'mainGroupId' => array( 'type' => 'integer', 'description' => 'The items of the group and its subgroups are here now.' ) ) ),
            'CollaborationItem' => $object( $item ),
            'CollaborationItems' => $object( array( 'items' => array( 'type' => 'array', 'items' => $ref( 'CollaborationItem' ) ), 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                    'unreadItems' => array( 'type' => 'integer', 'description' => 'Every unread item of the requester, whatever the filters.' ) ) ),
            'CollaborationParticipant' => $object( array(
                'id' => array( 'type' => 'integer', 'description' => 'The user id, or the user group\'s object id.' ),
                'type' => array( 'type' => 'string', 'enum' => array( 'user', 'group', 'custom' ) ),
                'role' => array( 'type' => 'string', 'enum' => array( 'standard', 'observer', 'owner', 'approver', 'author', 'custom' ) ),
                'name' => array( 'type' => array( 'string', 'null' ), 'description' => 'The user\'s or group\'s name; null when it is gone.' ),
                'isMe' => $bool ) ),
            'CollaborationMessage' => $object( array( 'id' => $int, 'authorId' => $int,
                                                      'authorName' => array( 'type' => array( 'string', 'null' ), 'description' => 'null when the author is gone.' ),
                                                      'text' => $string, 'created' => $iso, 'isMine' => $bool,
                                                      'unread' => array( 'type' => 'boolean', 'description' => 'Written by someone else after the requester last read the item.' ) ) ),
            'CollaborationItemDetail' => array( 'type' => 'object', 'required' => array_merge( array_keys( $item ), array( 'isParticipant', 'participants', 'messages', 'messageTotal', 'messageOffset' ) ),
                                                'properties' => $item + array(
                                                    'isParticipant' => array( 'type' => 'boolean', 'description' => 'false: a filter of collaboration/item/access let the requester in.' ),
                                                    'participants' => array( 'type' => 'array', 'items' => $ref( 'CollaborationParticipant' ) ),
                                                    'messages' => array( 'type' => 'array', 'items' => $ref( 'CollaborationMessage' ), 'description' => 'Oldest first.' ),
                                                    'messageTotal' => $int, 'messageOffset' => $int ) ),
        );
    }

    public function operations()
    {
        $id = array( 'type' => 'integer', 'minimum' => 1 );
        $title = array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 255 );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $object = function ( array $properties, array $required ) {
            return array( 'type' => 'object', 'additionalProperties' => false, 'required' => $required, 'properties' => $properties );
        };
        $common = array( 'policy' => array( 'collaboration', '*' ), 'internal' => true );
        return array(
            array( 'id' => 'collaboration.groups', 'http' => array( 'GET', '/groups' ), 'summary' => 'The requester\'s collaboration groups, with their item and unread counts.',
                   'input' => $object( array(), array() ), 'output' => $ref( 'CollaborationGroups' ),
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'groups' ) ) + $common,
            array( 'id' => 'collaboration.groups.create', 'kind' => 'mutation', 'http' => array( 'POST', '/groups' ), 'summary' => 'Creates a group of the requester, as the collaboration page does.',
                   'input' => $object( array( 'title' => $title, 'parentId' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => '0: at the top.' ) ), array( 'title' ) ),
                   'output' => $ref( 'CollaborationGroup' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'parent_not_found' ), 409 => array( 'duplicate_title', 'too_deep', 'too_many_groups' ), 422 => array( 'empty_title' ) ),
                   'handler' => array( __CLASS__, 'createGroup' ) ) + $common,
            array( 'id' => 'collaboration.groups.rename', 'kind' => 'mutation', 'http' => array( 'PATCH', '/groups/{id}' ), 'summary' => 'Renames a group of the requester; never the main group.',
                   'input' => $object( array( 'id' => $id, 'title' => $title ), array( 'id', 'title' ) ), 'output' => $ref( 'CollaborationGroup' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'group_not_found' ), 409 => array( 'main_group' ), 422 => array( 'empty_title' ) ),
                   'handler' => array( __CLASS__, 'renameGroup' ) ) + $common,
            array( 'id' => 'collaboration.groups.delete', 'kind' => 'mutation', 'http' => array( 'DELETE', '/groups/{id}' ),
                   'summary' => 'Deletes a group of the requester and its subgroups; their items go to the main group, never away.',
                   'input' => $object( array( 'id' => $id ), array( 'id' ) ), 'output' => $ref( 'CollaborationGroupDeleted' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'group_not_found' ), 409 => array( 'main_group' ) ),
                   'handler' => array( __CLASS__, 'deleteGroup' ) ) + $common,
            array( 'id' => 'collaboration.items', 'http' => array( 'GET', '/items' ), 'summary' => 'The requester\'s collaboration items by group, state, role, type and read state, newest first.',
                   'input' => $object( array( 'groupId' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => '0: every group.' ),
                                              'status' => array( 'type' => 'string', 'enum' => array( 'all', 'waiting', 'approved', 'denied', 'open', 'closed' ), 'default' => 'all' ),
                                              'role' => array( 'type' => 'string', 'enum' => array( 'all', 'approver', 'author' ), 'default' => 'all' ),
                                              'type' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]{1,40}$', 'description' => 'A collaboration type (ezapprove ...).' ),
                                              'read' => array( 'type' => 'string', 'enum' => array( 'all', 'unread', 'read' ), 'default' => 'all' ),
                                              'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 ),
                                              'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ), array() ),
                   'output' => $ref( 'CollaborationItems' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'group_not_found' ) ), 'handler' => array( __CLASS__, 'items' ) ) + $common,
            array( 'id' => 'collaboration.item', 'http' => array( 'GET', '/items/{id}' ),
                   'summary' => 'One item with its participants and messages (by user id and name only). Reading it does not mark it read.',
                   'input' => $object( array( 'id' => $id, 'messageLimit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 50 ),
                                              'messageOffset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ), array( 'id' ) ),
                   'output' => $ref( 'CollaborationItemDetail' ), 'problems' => self::ITEM_PROBLEMS, 'handler' => array( __CLASS__, 'item' ) ) + $common,
            array( 'id' => 'collaboration.items.move', 'kind' => 'mutation', 'http' => array( 'POST', '/items/{id}/group' ),
                   'summary' => 'Files an item the requester takes part in into one of the requester\'s groups.',
                   'input' => $object( array( 'id' => $id, 'groupId' => $id ), array( 'id', 'groupId' ) ), 'output' => $ref( 'CollaborationItem' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'group_not_found', 'not_found' ) ), 'handler' => array( __CLASS__, 'move' ) ) + $common,
            array( 'id' => 'collaboration.items.markRead', 'kind' => 'mutation', 'http' => array( 'POST', '/items/{id}/read' ),
                   'summary' => 'Marks an item and its messages read for the requester, as opening it on the collaboration page does.',
                   'input' => $object( array( 'id' => $id ), array( 'id' ) ), 'output' => $ref( 'CollaborationItem' ),
                   'problems' => self::ITEM_PROBLEMS + array( 409 => array( 'no_handler' ) ), 'handler' => array( __CLASS__, 'markRead' ) ) + $common,
            array( 'id' => 'collaboration.messages.add', 'kind' => 'mutation', 'http' => array( 'POST', '/items/{id}/messages' ),
                   'summary' => 'Adds a message to an item, as the comment of the approval page does: only while the item is open or waiting.',
                   'input' => $object( array( 'id' => $id, 'text' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => expCollaborationActions::MAX_MESSAGE_LENGTH ) ), array( 'id', 'text' ) ),
                   'output' => $ref( 'CollaborationMessage' ),
                   'problems' => self::ITEM_PROBLEMS + array( 409 => array( 'closed', 'no_messages' ), 422 => array( 'empty', 'too_long' ) ),
                   'handler' => array( __CLASS__, 'addMessage' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ shapes (pure)

    protected static function iso( $time )
    {
        return gmdate( 'Y-m-d\TH:i:s\Z', (int)$time );
    }

    /**
     * An inbox row (expCollaborationInbox::fetchRow()/fetch()) as the contract shows it (pure).
     *
     * @param array $row
     * @return array a CollaborationItem
     */
    public static function itemShape( array $row )
    {
        return array( 'id' => (int)$row['id'], 'type' => (string)$row['type'], 'typeName' => (string)$row['type_name'], 'state' => (string)$row['state'],
                      'title' => (string)$row['title'], 'objectId' => (int)$row['object_id'], 'version' => (int)$row['version'],
                      'authorId' => (int)$row['author_id'], 'authorName' => (string)$row['author_name'],
                      'isCreator' => (bool)$row['is_creator'], 'isApprover' => (bool)$row['is_approver'], 'unread' => (bool)$row['is_unread'],
                      'unreadMessages' => (int)$row['unread_messages'], 'messageCount' => (int)$row['message_count'],
                      'groupId' => (int)$row['group_id'], 'groupTitle' => (string)$row['group_title'],
                      'created' => self::iso( $row['created'] ), 'modified' => self::iso( $row['modified'] ) );
    }

    /**
     * A participant link as the contract shows it (pure): id, type, role, the name given and whether it is the
     * requester. Nothing else of the account.
     *
     * @param int $id
     * @param int $type eZCollaborationItemParticipantLink::TYPE_*
     * @param int $role eZCollaborationItemParticipantLink::ROLE_*
     * @param string|null $name
     * @param int $userId the requester
     * @return array a CollaborationParticipant
     */
    public static function participantShape( $id, $type, $role, $name, $userId )
    {
        return array( 'id' => (int)$id, 'type' => isset( self::PARTICIPANT_TYPES[(int)$type] ) ? self::PARTICIPANT_TYPES[(int)$type] : 'custom',
                      'role' => isset( self::PARTICIPANT_ROLES[(int)$role] ) ? self::PARTICIPANT_ROLES[(int)$role] : 'custom',
                      'name' => $name === null ? null : (string)$name, 'isMe' => (int)$type === 1 && (int)$id === (int)$userId );
    }

    /**
     * A message as the contract shows it (pure).
     *
     * @param int $id the message link's id
     * @param int $authorId
     * @param string|null $authorName
     * @param string $text
     * @param int $created
     * @param int $userId the requester
     * @param int $lastRead the requester's last read time of the item
     * @return array a CollaborationMessage
     */
    public static function messageShape( $id, $authorId, $authorName, $text, $created, $userId, $lastRead )
    {
        $mine = (int)$authorId === (int)$userId;
        return array( 'id' => (int)$id, 'authorId' => (int)$authorId, 'authorName' => $authorName === null ? null : (string)$authorName,
                      'text' => (string)$text, 'created' => self::iso( $created ), 'isMine' => $mine, 'unread' => !$mine && (int)$created > (int)$lastRead );
    }

    /**
     * A refusal of expCollaborationGroupManager as a problem (pure mapping).
     *
     * @param array $result array( ok, text, code )
     * @return expApiProblem
     */
    public static function groupProblem( array $result )
    {
        $code = isset( $result['code'] ) ? (string)$result['code'] : '';
        $status = array( 'empty_title' => 422, 'parent_not_found' => 404, 'group_not_found' => 404, 'item_not_found' => 404,
                         'duplicate_title' => 409, 'too_deep' => 409, 'too_many_groups' => 409, 'main_group' => 409 );
        if ( $code === 'item_not_found' )
            return new expApiProblem( 404, 'There is no collaboration item of yours with this id.' );
        return new expApiProblem( isset( $status[$code] ) ? $status[$code] : 422, (string)$result['text'], $code !== '' ? $code : null );
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @return array id => array( id, parentId, title, depth ) of the requester's groups, ordered by path
     */
    protected static function groupRows( $userId )
    {
        $rows = array();
        foreach ( (array)eZPersistentObject::fetchObjectList( eZCollaborationGroup::definition(), null, array( 'user_id' => (int)$userId ),
                                                             array( 'path_string' => 'asc' ), null, false ) as $r )
            $rows[(int)$r['id']] = array( 'id' => (int)$r['id'], 'parentId' => (int)$r['parent_group_id'], 'title' => (string)$r['title'], 'depth' => (int)$r['depth'] );
        return $rows;
    }

    /**
     * @return array the CollaborationGroup of one of the requester's groups; 404 otherwise
     */
    protected static function groupShape( $groupId, $userId )
    {
        $rows = self::groupRows( $userId );
        if ( !isset( $rows[(int)$groupId] ) )
            throw new expApiProblem( 404, 'There is no collaboration group ' . (int)$groupId . ' of yours.', 'group_not_found' );
        $inbox = expCollaborationInbox::fetch( array( 'limit' => 1 ) );
        $counts = isset( $inbox['group_counts'][(int)$groupId] ) ? $inbox['group_counts'][(int)$groupId] : array( 'items' => 0, 'unread' => 0 );
        return $rows[(int)$groupId] + array( 'isMain' => (int)$groupId === (int)$inbox['main_group_id'], 'items' => (int)$counts['items'], 'unreadItems' => (int)$counts['unread'] );
    }

    /**
     * @return eZCollaborationItem an item the requester may open (canOpen()); 404 when there is none, 403 when a filter
     *         keeps a participant out
     */
    protected static function openable( $itemId, expApiOperationCall $call, &$isParticipant = false )
    {
        $item = eZCollaborationItem::fetch( (int)$itemId );
        if ( !$item instanceof eZCollaborationItem )
            throw new expApiProblem( 404, 'There is no collaboration item ' . (int)$itemId . ' of yours.' );
        if ( !expCollaborationActions::canOpen( $item, $call->user, $isParticipant ) )
        {
            // somebody else's item answers as one that does not exist; a participant a filter keeps out is told so
            if ( $isParticipant )
                throw new expApiProblem( 403, 'You may not open this collaboration item.' );
            throw new expApiProblem( 404, 'There is no collaboration item ' . (int)$itemId . ' of yours.' );
        }
        return $item;
    }

    protected static function row( eZCollaborationItem $item )
    {
        $row = expCollaborationInbox::fetchRow( (int)$item->attribute( 'id' ), true );
        if ( !is_array( $row ) )
            throw new expApiProblem( 404, 'There is no collaboration item ' . (int)$item->attribute( 'id' ) . ' of yours.' );
        return $row;
    }

    /**
     * @return string|null the name of a user or user group object, null when it is gone
     */
    protected static function nameOf( $objectId )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        return $object instanceof eZContentObject ? (string)$object->attribute( 'name' ) : null;
    }

    // ------------------------------------------------------------------ handlers

    public static function groups( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $inbox = expCollaborationInbox::fetch( array( 'limit' => 1 ) );
        $items = array();
        foreach ( self::groupRows( $userId ) as $groupId => $row )
        {
            $counts = isset( $inbox['group_counts'][$groupId] ) ? $inbox['group_counts'][$groupId] : array( 'items' => 0, 'unread' => 0 );
            $items[] = $row + array( 'isMain' => $groupId === (int)$inbox['main_group_id'], 'items' => (int)$counts['items'], 'unreadItems' => (int)$counts['unread'] );
        }
        return array( 'mainGroupId' => (int)$inbox['main_group_id'], 'items' => $items );
    }

    public static function createGroup( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $result = expCollaborationGroupManager::create( $userId, (string)$input['title'], isset( $input['parentId'] ) ? (int)$input['parentId'] : 0 );
        if ( !$result['ok'] )
            throw self::groupProblem( $result );
        return self::groupShape( $result['group_id'], $userId );
    }

    public static function renameGroup( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $result = expCollaborationGroupManager::rename( $userId, (int)$input['id'], (string)$input['title'] );
        if ( !$result['ok'] )
            throw self::groupProblem( $result );
        return self::groupShape( (int)$input['id'], $userId );
    }

    public static function deleteGroup( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $result = expCollaborationGroupManager::delete( $userId, (int)$input['id'] );
        if ( !$result['ok'] )
            throw self::groupProblem( $result );
        return array( 'id' => (int)$input['id'], 'mainGroupId' => (int)eZCollaborationProfile::instance( $userId )->attribute( 'main_group' ) );
    }

    public static function items( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $groupId = isset( $input['groupId'] ) ? (int)$input['groupId'] : 0;
        if ( $groupId > 0 && !isset( self::groupRows( $userId )[$groupId] ) )
            throw new expApiProblem( 404, 'There is no collaboration group ' . $groupId . ' of yours.', 'group_not_found' );
        $result = expCollaborationInbox::fetch( array( 'status' => isset( $input['status'] ) ? $input['status'] : 'all', 'role' => isset( $input['role'] ) ? $input['role'] : 'all',
                                                       'type' => isset( $input['type'] ) ? $input['type'] : 'all', 'group_id' => $groupId,
                                                       'read' => isset( $input['read'] ) ? $input['read'] : 'all',
                                                       'offset' => isset( $input['offset'] ) ? (int)$input['offset'] : 0, 'limit' => isset( $input['limit'] ) ? (int)$input['limit'] : 20 ) );
        return array( 'items' => array_map( array( __CLASS__, 'itemShape' ), $result['items'] ), 'total' => (int)$result['total'], 'offset' => (int)$result['offset'],
                      'limit' => (int)$result['limit'],
                      // unread as the rows say it (not opened since it changed, or unread messages of others), every group
                      'unreadItems' => (int)array_sum( array_column( $result['group_counts'], 'unread' ) ) );
    }

    public static function item( array $input, expApiOperationCall $call )
    {
        $isParticipant = false;
        $item = self::openable( $input['id'], $call, $isParticipant );
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $answer = self::itemShape( self::row( $item ) ) + array( 'isParticipant' => (bool)$isParticipant, 'participants' => array(), 'messages' => array(),
                                                                 'messageTotal' => 0, 'messageOffset' => isset( $input['messageOffset'] ) ? (int)$input['messageOffset'] : 0 );
        foreach ( (array)eZCollaborationItemParticipantLink::fetchParticipantList( array( 'item_id' => (int)$item->attribute( 'id' ) ) ) as $link )
        {
            $answer['participants'][] = self::participantShape( $link->attribute( 'participant_id' ), $link->attribute( 'participant_type' ), $link->attribute( 'participant_role' ),
                                                                (int)$link->attribute( 'participant_type' ) === 1024 ? null : self::nameOf( $link->attribute( 'participant_id' ) ), $userId );
        }
        if ( $item->attribute( 'use_messages' ) )
        {
            $status = $item->attribute( 'user_status' );
            $lastRead = $status ? (int)$status->attribute( 'last_read' ) : 0;
            $conditions = array( 'collaboration_id' => (int)$item->attribute( 'id' ) );
            $answer['messageTotal'] = (int)eZPersistentObject::count( eZCollaborationItemMessageLink::definition(), $conditions );
            $links = eZPersistentObject::fetchObjectList( eZCollaborationItemMessageLink::definition(), null, $conditions, array( 'created' => 'asc', 'id' => 'asc' ),
                                                          array( 'offset' => $answer['messageOffset'], 'limit' => isset( $input['messageLimit'] ) ? (int)$input['messageLimit'] : 50 ) );
            $names = array();
            foreach ( (array)$links as $link )
            {
                $authorId = (int)$link->attribute( 'participant_id' );
                if ( !array_key_exists( $authorId, $names ) )
                    $names[$authorId] = self::nameOf( $authorId );
                $message = $link->attribute( 'simple_message' );
                $answer['messages'][] = self::messageShape( $link->attribute( 'id' ), $authorId, $names[$authorId],
                                                            $message ? (string)$message->attribute( 'data_text1' ) : '', $link->attribute( 'created' ), $userId, $lastRead );
            }
        }
        return $answer;
    }

    public static function move( array $input, expApiOperationCall $call )
    {
        $item = self::openable( $input['id'], $call );
        $result = expCollaborationGroupManager::moveItem( (int)$call->user->attribute( 'contentobject_id' ), (int)$item->attribute( 'id' ), (int)$input['groupId'] );
        if ( !$result['ok'] )
            throw self::groupProblem( $result );
        return self::itemShape( self::row( $item ) );
    }

    public static function markRead( array $input, expApiOperationCall $call )
    {
        $item = self::openable( $input['id'], $call );
        if ( !expCollaborationActions::markRead( $item ) )
            throw new expApiProblem( 409, 'The type of this item has no handler: it cannot be read.', 'no_handler' );
        return self::itemShape( self::row( eZCollaborationItem::fetch( (int)$item->attribute( 'id' ) ) ) );
    }

    public static function addMessage( array $input, expApiOperationCall $call )
    {
        $item = self::openable( $input['id'], $call );
        $text = (string)$input['text'];
        $refusal = expCollaborationActions::messageRefusal( $item, $text, true );
        $details = array( 'closed' => array( 409, 'This item is closed: messages can no longer be added.' ),
                          'no_messages' => array( 409, 'Items of this type keep no messages.' ),
                          'empty' => array( 422, 'The message is empty.' ),
                          'too_long' => array( 422, 'The message is longer than ' . expCollaborationActions::MAX_MESSAGE_LENGTH . ' characters.' ) );
        if ( $refusal !== null )
            throw new expApiProblem( $details[$refusal][0], $details[$refusal][1], $refusal );
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $db = eZDB::instance();
        $db->begin();
        $message = expCollaborationActions::addMessage( $item, $text, $userId );
        $db->commit();
        $link = eZPersistentObject::fetchObjectList( eZCollaborationItemMessageLink::definition(), null,
                                                     array( 'collaboration_id' => (int)$item->attribute( 'id' ), 'message_id' => (int)$message->attribute( 'id' ) ),
                                                     null, array( 'offset' => 0, 'limit' => 1 ) );
        $linkId = $link ? (int)$link[0]->attribute( 'id' ) : 0;
        return self::messageShape( $linkId, $userId, self::nameOf( $userId ), $text, $message->attribute( 'created' ), $userId, PHP_INT_MAX );
    }
}

?>
