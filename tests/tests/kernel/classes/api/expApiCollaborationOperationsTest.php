<?php
/**
 * The set collaboration (expApiCollaborationOperations, doc/eng-us/headless/collaboration.md) without a database: the
 * set is valid, registered, internal and off, every operation names its problems; only collaboration/* sees it and
 * never a public request; the shapes of an item, a participant (id and name only, never an address) and a message;
 * the refusals of the group manager as problems; the pages call the shared functions (expCollaborationActions).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiCollaborationTestUser extends eZUser
{
    public $grants;
    public $anonymous;

    public function __construct( array $grants, $anonymous = false )
    {
        parent::__construct( array( 'contentobject_id' => $anonymous ? 10 : 14 ) );
        $this->grants = $grants;
        $this->anonymous = $anonymous;
    }

    public function hasAccessTo( $module, $function = false )
    {
        $key = $module . '/' . $function;
        return array( 'accessWord' => isset( $this->grants[$key] ) ? $this->grants[$key] : 'no' );
    }

    public function isAnonymous()
    {
        return $this->anonymous;
    }

    public function isRegistered()
    {
        return !$this->anonymous;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiCollaborationOperationsTest extends PHPUnit\Framework\TestCase
{
    const IDS = array( 'collaboration.groups', 'collaboration.groups.create', 'collaboration.groups.delete', 'collaboration.groups.rename', 'collaboration.item',
                       'collaboration.items', 'collaboration.items.markRead', 'collaboration.items.move', 'collaboration.messages.add' );

    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiCollaborationOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        $ids = array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'collaboration.' ) === 0; } ) );
        sort( $ids );
        return $ids;
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( self::IDS, self::ids( $catalogue ) );
        $this->assertContains( 'expApiCollaborationOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'collaboration', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        foreach ( $catalogue->operations() as $id => $operation )
        {
            if ( strpos( $id, 'collaboration.' ) !== 0 )
                continue;
            $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
            $this->assertTrue( $operation['internal'], $id );
            $this->assertSame( array( 'collaboration', '*' ), $operation['policy'], $id );
        }
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'collaborationMessagesAdd', $document['paths']['/collaboration/items/{id}/messages']['post']['operationId'] );
        $this->assertSame( 'collaborationGroupsDelete', $document['paths']['/collaboration/groups/{id}']['delete']['operationId'] );
    }

    public function testOnlyCollaborationUsersAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiCollaborationTestUser( array(), true ), true ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiCollaborationTestUser( array( 'content/read' => 'yes' ) ), false ) ) );
        $editor = new expApiCollaborationTestUser( array( 'collaboration/*' => 'yes' ) );
        $this->assertSame( self::IDS, self::ids( $catalogue->visibleTo( $editor, false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $editor, true ) ), 'a public read key never' );
    }

    public function testShapes()
    {
        $catalogue = self::catalogue();
        $schema = function ( $name ) use ( $catalogue ) { return $catalogue->resolvable( array( '$ref' => '#/components/schemas/' . $name ) ); };
        $row = array( 'id' => '5', 'type' => 'ezapprove', 'type_name' => 'Approval', 'state' => 'waiting', 'title' => 'News', 'object_id' => '61', 'version' => '3',
                      'author_id' => '15', 'author_name' => 'Ann Author', 'is_creator' => false, 'is_approver' => true, 'is_unread' => true,
                      'unread_messages' => '2', 'message_count' => '4', 'group_id' => '7', 'group_title' => 'Inbox', 'created' => 1767225600, 'modified' => 1767225660,
                      'item' => new stdClass(), 'url' => 'collaboration/item/full/5', 'last_message' => array( 'text' => 'x' ) );
        $item = expApiCollaborationOperations::itemShape( $row );
        $this->assertSame( array( 'id', 'type', 'typeName', 'state', 'title', 'objectId', 'version', 'authorId', 'authorName', 'isCreator', 'isApprover', 'unread',
                                  'unreadMessages', 'messageCount', 'groupId', 'groupTitle', 'created', 'modified' ), array_keys( $item ) );
        $this->assertSame( '2026-01-01T00:00:00Z', $item['created'] );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $item, $schema( 'CollaborationItem' ) ) );

        $me = expApiCollaborationOperations::participantShape( 14, 1, 4, 'Administrator User', 14 );
        $this->assertSame( array( 'id' => 14, 'type' => 'user', 'role' => 'approver', 'name' => 'Administrator User', 'isMe' => true ), $me );
        $group = expApiCollaborationOperations::participantShape( 13, 2, 4, 'Editors', 14 );
        $this->assertSame( array( 'group', false ), array( $group['type'], $group['isMe'] ) );
        $this->assertSame( array( 'custom', 'custom', null ), array_values( array_intersect_key( expApiCollaborationOperations::participantShape( 9, 1024, 1024, null, 14 ),
                                                                                                 array( 'type' => 0, 'role' => 0, 'name' => 0 ) ) ) );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $me, $schema( 'CollaborationParticipant' ) ) );
        $properties = ( new expApiCollaborationOperations() )->schemas()['CollaborationParticipant']['properties'];
        foreach ( array( 'email', 'login', 'address' ) as $never )
            $this->assertArrayNotHasKey( $never, $properties, 'a participant is named by id and name only' );

        $theirs = expApiCollaborationOperations::messageShape( 3, 15, 'Ann Author', 'Please look', 1767225700, 14, 1767225600 );
        $this->assertSame( array( true, false ), array( $theirs['unread'], $theirs['isMine'] ) );
        $mine = expApiCollaborationOperations::messageShape( 4, 14, 'Administrator User', 'Done', 1767225800, 14, 0 );
        $this->assertSame( array( false, true ), array( $mine['unread'], $mine['isMine'] ), 'one\'s own message is never unread' );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $theirs, $schema( 'CollaborationMessage' ) ) );
    }

    public function testGroupRefusalsAsProblems()
    {
        $cases = array( 'empty_title' => 422, 'parent_not_found' => 404, 'group_not_found' => 404, 'duplicate_title' => 409, 'too_deep' => 409,
                        'too_many_groups' => 409, 'main_group' => 409 );
        foreach ( $cases as $code => $status )
        {
            $problem = expApiCollaborationOperations::groupProblem( array( 'ok' => false, 'text' => 'x', 'code' => $code ) );
            $this->assertSame( array( $status, $code ), array( $problem->status, $problem->problemCode ), $code );
        }
        $problem = expApiCollaborationOperations::groupProblem( array( 'ok' => false, 'text' => 'x', 'code' => 'item_not_found' ) );
        $this->assertSame( array( 404, 'not_found' ), array( $problem->status, $problem->problemCode ), 'an item answers as the item operations do' );
    }

    public function testThePagesAndTheApiRunTheSameCode()
    {
        $root = __DIR__ . '/../../../../../';
        $item = file_get_contents( $root . 'kernel/private/classes/views/collaboration/item.php' );
        $this->assertStringContainsString( 'expCollaborationActions::canOpen(', $item );
        $this->assertStringContainsString( 'expCollaborationActions::markRead(', $item );
        $approve = file_get_contents( $root . 'kernel/classes/collaborationhandlers/ezapprove/ezapprovecollaborationhandler.php' );
        $this->assertStringContainsString( 'expCollaborationActions::messageRefusal(', $approve );
        $this->assertStringContainsString( 'expCollaborationActions::addMessage(', $approve );
        $this->assertStringNotContainsString( 'eZCollaborationSimpleMessage::create(', $approve );
        foreach ( array( 'kernel/classes/api/sets/expapicollaborationoperations.php', 'kernel/classes/api/sets/expapieditorialoperations.php' ) as $file )
        {
            $api = file_get_contents( $root . $file );
            $this->assertStringContainsString( 'expCollaborationActions::messageRefusal(', $api, $file );
            $this->assertStringContainsString( 'expCollaborationActions::addMessage(', $api, $file );
        }
        $view = file_get_contents( $root . 'kernel/private/classes/views/collaboration/group.php' );
        foreach ( array( 'expCollaborationGroupManager::create(', 'expCollaborationGroupManager::rename(', 'expCollaborationGroupManager::delete(' ) as $call )
            $this->assertStringContainsString( $call, $view );
    }

    public function testAMessageIsRefusedAsThePageRefusesIt()
    {
        $item = new eZCollaborationItem( array( 'type_identifier' => 'ezapprove', 'data_int3' => eZApproveCollaborationHandler::STATUS_WAITING ) );
        $this->assertNull( expCollaborationActions::messageRefusal( $item, 'Looks good' ) );
        $this->assertSame( 'empty', expCollaborationActions::messageRefusal( $item, "  \n" ) );
        $this->assertSame( 'too_long', expCollaborationActions::messageRefusal( $item, str_repeat( 'a', expCollaborationActions::MAX_MESSAGE_LENGTH + 1 ), true ) );
        $this->assertNull( expCollaborationActions::messageRefusal( $item, str_repeat( 'a', expCollaborationActions::MAX_MESSAGE_LENGTH + 1 ) ), 'the page has no length limit' );
        $decided = new eZCollaborationItem( array( 'type_identifier' => 'ezapprove', 'data_int3' => eZApproveCollaborationHandler::STATUS_ACCEPTED ) );
        $this->assertSame( 'closed', expCollaborationActions::messageRefusal( $decided, 'Too late' ), 'closed before empty, as the page' );
        $this->assertSame( 'closed', expCollaborationActions::messageRefusal( $decided, '' ) );
        $this->assertSame( eZApproveCollaborationHandler::MESSAGE_TYPE_APPROVE, expCollaborationActions::messageType( $item ) );
    }

    /**
     * collaboration.message.added is for one recipient: each participant but the author (group members too), never a
     * webhook, and the event carries ids only.
     */
    public function testANewMessageIsAnEventForTheParticipantsButTheAuthor()
    {
        $provider = new expApiCollaborationOperations();
        $this->assertInstanceOf( 'expApiOperationEventProvider', $provider );
        $definition = $provider->eventKinds()[expApiCollaborationOperations::MESSAGE_ADDED];
        $this->assertTrue( $definition['recipient'] );
        $this->assertSame( '', expGraphQLEventKinds::problem( expApiCollaborationOperations::MESSAGE_ADDED, $definition ) );
        $this->assertSame( array( 'itemId', 'itemType', 'messageId' ), array_keys( $definition['fields'] ), 'ids only, never the text' );

        $members = function ( $groupId, $max ) { return $groupId === 12 ? array( 14, 41, 42 ) : array(); };
        $participants = array( array( 'type' => 1, 'id' => 14 ), array( 'type' => 1, 'id' => 40 ), array( 'type' => 2, 'id' => 12 ), array( 'type' => 1, 'id' => 40 ) );
        $this->assertSame( array( 40, 41, 42 ), expApiCollaborationOperations::messageRecipients( $participants, 14, $members ),
                           'users and group members once each, not the author' );
        $this->assertSame( array( 14, 41, 42 ), expApiCollaborationOperations::messageRecipients( array( array( 'type' => 2, 'id' => 12 ) ), 40, $members ) );
        $this->assertSame( array(), expApiCollaborationOperations::messageRecipients( array( array( 'type' => 1, 'id' => 14 ) ), 14, $members ), 'the author alone hears nothing' );
        $many = array();
        for ( $i = 100; $i < 400; $i++ )
            $many[] = array( 'type' => 1, 'id' => $i );
        $this->assertCount( expApiCollaborationOperations::RECIPIENT_MAX, expApiCollaborationOperations::messageRecipients( $many, 14, $members ) );

        // never to a webhook: an event of the kind with its recipient is one an end point is never sent
        $event = array( 'event' => expApiCollaborationOperations::MESSAGE_ADDED, 'recipientId' => 40, 'data' => array( 'itemId' => 7, 'itemType' => 'ezapprove', 'messageId' => 9 ) );
        $this->assertTrue( expGraphQLWebhooks::forOneRecipient( $event ) );
        $this->assertArrayNotHasKey( 'recipientId', expGraphQLEvents::publicFields( $event ) );
        $registered = array( 'recipient' => true, 'object' => false, 'policy' => array( 'collaboration', '*' ) );
        $yes = function () { return array( 'accessWord' => 'yes' ); };
        $readable = function () { return true; };
        $this->assertTrue( expGraphQLSubscriptions::packageEventReadable( $registered, $event, $yes, $readable, 40 ), 'the participant hears it' );
        $this->assertFalse( expGraphQLSubscriptions::packageEventReadable( $registered, $event, $yes, $readable, 14 ), 'the author does not' );
        // every path of a message goes through addMessage(), which notes it
        $actions = file_get_contents( __DIR__ . '/../../../../../kernel/classes/expcollaborationactions.php' );
        $this->assertStringContainsString( 'expApiCollaborationOperations::noteMessageAdded(', $actions );
    }

    /**
     * A group participant before the user: eZUser::groups() answers ids, and an item an approver group takes part in
     * opened for the user only by their own participation (it threw "attribute() on int" before).
     */
    public function testAGroupParticipantDoesNotBreakTheParticipantCheck()
    {
        $link = function ( $participant ) {
            return new class( $participant ) extends eZCollaborationItemParticipantLink {
                private $p;
                public function __construct( $p ) { $this->p = $p; }
                public function participant() { return $this->p; }
            };
        };
        $group = new eZContentObject( array( 'id' => 12 ) );
        $user = new class( array( 'contentobject_id' => 40 ) ) extends eZUser {
            public $groupIds = array( 11 );
            public function groups( $asObject = false ) { return $this->groupIds; }
        };
        $participantUser = new eZUser( array( 'contentobject_id' => 40 ) );
        $item = new class( array( 'id' => 7 ) ) extends eZCollaborationItem {
            public $links = array();
            public function participantList( $offset = false, $limit = 10 ) { return $this->links; }
        };
        $item->links = array( $link( $group ), $link( $participantUser ) );
        $this->assertTrue( $item->userIsParticipant( $user ), 'the user is a participant after a group they are not in' );
        $user->groupIds = array( 12 );
        $item->links = array( $link( $group ) );
        $this->assertTrue( $item->userIsParticipant( $user ), 'a member of the participant group' );
        $user->groupIds = array( 11 );
        $this->assertFalse( $item->userIsParticipant( $user ) );
    }
}

?>
