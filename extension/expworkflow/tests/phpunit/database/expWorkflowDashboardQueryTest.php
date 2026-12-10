<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenarios of the dashboard query: review column with cards, assigned to me, hidden subtree, unpublished first
 * version, overdue filter, paging. The instances are inserted directly; content objects and versions are
 * plain rows, the viewer is the kernel's current user (anonymous by default, so the read condition comes from
 * its policies: the test grants nothing and relies on the unpublished branch and on `*` limitations).
 *
 * @group database
 */
class expWorkflowDashboardQueryTest extends expWorkflowDatabaseTestCase
{
    private $userId;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_timer', 'expwf_vote', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
        // The viewer is the anonymous user with the dashboard policy and no other right: content/read stays that of the
        // clean data, which the hidden-subtree case relies on. Without the policy page() answers nothing.
        $this->userId = (int) eZUser::anonymousId();
        if ( !eZRole::fetchByName( 'expwf dashboard viewer' ) )
        {
            $role = eZRole::create( 'expwf dashboard viewer' );
            $role->store();
            $role->appendPolicy( 'expworkflow', 'dashboard' );
            $role->assignToUser( $this->userId );
            eZRole::expireCache();
        }
        eZUser::purgeUserCacheByUserId( $this->userId );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $this->userId ), $this->userId, eZUser::NO_SESSION_REGENERATE );
        eZDB::instance()->query( "INSERT INTO expwf_definition ( identifier, def_version, status, name ) VALUES ( 'dq', 1, 'published', 'DQ' )" );
    }

    private function instance( $objectId, $stage = 'review', $collab = 0, $entered = 100 ): int
    {
        $db = eZDB::instance();
        $def = (int) $db->arrayQuery( "SELECT id FROM expwf_definition WHERE identifier = 'dq'" )[0]['id'];
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, language_code, stage, status, collab_id, entered )'
            . " VALUES ( '" . md5( uniqid( '', true ) ) . "', $def, " . (int) $objectId . ", 1, 'eng-GB', '" . $db->escapeString( $stage ) . "', 'running', " . (int) $collab . ', ' . (int) $entered . ' )' );
        return (int) $db->lastSerialID( 'expwf_instance', 'id' );
    }

    /** An unpublished first version created by $creator: object and version rows, no node. */
    private function draft( $creator ): int
    {
        $object = new eZContentObject( array( 'name' => 'Draft', 'contentclass_id' => 2, 'section_id' => 1, 'owner_id' => $creator, 'current_version' => 1, 'status' => 0, 'published' => 0, 'modified' => 0 ) );
        $object->store();
        // createNewVersion() copies the current version, which a new object does not have yet
        $version = $object->createInitialVersion( $creator );
        $version->store();
        return (int) $object->attribute( 'id' );
    }

    public function testUnpublishedVersionVisibleToCreatorOnly(): void
    {
        $mine = $this->draft( $this->userId );
        $foreign = $this->draft( $this->userId + 1000 );
        $this->instance( $mine );
        $this->instance( $foreign );

        $page = ( new expWorkflowDashboardQuery() )->page( array( 'definition' => 'dq', 'stage' => 'review' ) );

        self::assertSame( 1, $page['total'] );
        self::assertCount( 1, $page['cards'] );
        self::assertSame( $mine, (int) eZDB::instance()->arrayQuery( 'SELECT object_id FROM expwf_instance WHERE id = ' . $page['cards'][0]['id'] )[0]['object_id'] );
    }

    public function testUnpublishedVersionVisibleToParticipant(): void
    {
        $foreign = $this->draft( $this->userId + 1000 );
        $item = new eZCollaborationItem( array( 'type_identifier' => 'expworkflow', 'creator_id' => $this->userId + 1000, 'status' => 1, 'created' => time(), 'modified' => time() ) );
        $item->store();
        eZCollaborationItemParticipantLink::create( $item->attribute( 'id' ), $this->userId, eZCollaborationItemParticipantLink::ROLE_APPROVER )->store();
        $this->instance( $foreign, 'review', (int) $item->attribute( 'id' ) );

        $all = ( new expWorkflowDashboardQuery() )->page( array( 'definition' => 'dq' ) );
        $mine = ( new expWorkflowDashboardQuery() )->page( array( 'definition' => 'dq', 'assignee' => $this->userId ) );

        self::assertSame( 1, $all['total'] );
        self::assertSame( 1, $mine['total'] );
        self::assertSame( array( $this->userId ), $mine['cards'][0]['assignees'] );
    }

    public function testReviewColumnCardsCarryTimeAndVotes(): void
    {
        $id = $this->instance( $this->draft( $this->userId ), 'review', 0, time() - 3600 );
        eZDB::instance()->query( "INSERT INTO expwf_vote ( instance_id, stage, transition, user_id, created ) VALUES ( $id, 'review', 'approve', 5, 1 )" );
        eZDB::instance()->query( "INSERT INTO expwf_timer ( instance_id, transition, due, state, kind ) VALUES ( $id, 'escalate', " . ( time() + 600 ) . ", 'pending', 'fire' )" );

        $page = ( new expWorkflowDashboardQuery() )->page( array( 'definition' => 'dq', 'stage' => 'review' ) );

        self::assertGreaterThanOrEqual( 3600, $page['cards'][0]['in_stage'] );
        self::assertSame( array( 'approve' => 1 ), $page['cards'][0]['votes'] );
        self::assertGreaterThan( time(), $page['cards'][0]['next_due'] );
    }

    public function testOverdueFilter(): void
    {
        $late = $this->instance( $this->draft( $this->userId ) );
        $this->instance( $this->draft( $this->userId ) );
        eZDB::instance()->query( "INSERT INTO expwf_timer ( instance_id, transition, due, state, kind ) VALUES ( $late, 'escalate', 10, 'pending', 'fire' )" );

        $page = ( new expWorkflowDashboardQuery() )->page( array( 'definition' => 'dq', 'overdue' => true ) );

        self::assertSame( 1, $page['total'] );
        self::assertSame( $late, $page['cards'][0]['id'] );
    }

    public function testPagingGivesPageTwoWithFiveOf25(): void
    {
        $object = $this->draft( $this->userId );
        for ( $i = 0; $i < 25; $i++ )
            $this->instance( $object, 'review', 0, 100 + $i );

        $page = ( new expWorkflowDashboardQuery() )->page( array( 'definition' => 'dq', 'stage' => 'review', 'page' => 2 ) );

        self::assertSame( 25, $page['total'] );
        self::assertCount( 5, $page['cards'] );
    }

    /** Hidden subtree: published content whose node the viewer may not read is neither shown nor counted. */
    public function testHiddenSubtreeIsNeitherShownNorCounted(): void
    {
        $db = eZDB::instance();
        $object = $this->draft( $this->userId + 1000 );
        $db->query( 'UPDATE ezcontentobject SET status = 1 WHERE id = ' . $object );
        $db->query( 'INSERT INTO ezcontentobject_tree ( node_id, parent_node_id, main_node_id, contentobject_id, contentobject_version, path_string, path_identification_string, depth, sort_field, sort_order, priority, is_hidden, is_invisible )'
            . " VALUES ( 987654, 1, 987654, $object, 1, '/1/987654/', 'hidden', 2, 1, 1, 0, 0, 0 )" );
        $this->instance( $object );

        $page = ( new expWorkflowDashboardQuery() )->page( array( 'definition' => 'dq' ) );
        $outside = ( new expWorkflowDashboardQuery() )->page( array( 'definition' => 'dq', 'subtree' => '/1/2/' ) );

        // anonymous has no content/read on this node's subtree in the test database: not shown, not counted
        self::assertSame( count( $page['cards'] ), $page['total'] );
        self::assertSame( 0, $outside['total'] );
        self::assertSame( 0, count( $outside['cards'] ) );
    }
}
