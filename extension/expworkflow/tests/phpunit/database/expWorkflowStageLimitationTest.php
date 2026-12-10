<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The policy limitation "Workflow stage" against the throwaway database: the access check, the fetch condition and
 * the function list entry agree for the same set of objects.
 *
 * @group database
 */
class expWorkflowStageLimitationTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    /** @var expWorkflowDbInstanceRepository */
    private $repo;
    /** @var int[] definition identifier => id */
    private $definitions = array();
    /** @var eZContentObject[] name => object */
    private $objects = array();
    /** @var eZContentObject */
    private $parent;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_reviewer', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
        $this->repo = new expWorkflowDbInstanceRepository( eZDB::instance() );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );

        $this->definitions = array( 'wf_a' => $this->definition( 'wf_a' ), 'wf_b' => $this->definition( 'wf_b' ) );
        $this->parent = $this->folder( 'Parent' );
        $parentNode = (int) $this->parent->attribute( 'main_node_id' );
        $this->objects = array(
            'a_draft' => $this->folder( 'A draft', $parentNode ),
            'b_draft' => $this->folder( 'B draft', $parentNode ),
            'a_review' => $this->folder( 'A review', $parentNode ),
            'plain' => $this->folder( 'Plain', $parentNode ),
        );
        $this->instance( 'wf_a', 'draft', $this->objects['a_draft'] );
        $this->instance( 'wf_b', 'draft', $this->objects['b_draft'] );
        $this->instance( 'wf_a', 'review', $this->objects['a_review'] );
    }

    private function folder( string $name, int $parentNode = 2 ): eZContentObject
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => $parentNode, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => $name . ' ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        return $object;
    }

    private function definition( string $identifier ): int
    {
        $definition = new expWorkflowDefinition( array( 'identifier' => $identifier, 'name' => $identifier, 'start' => 'draft', 'stages' => array(
            array( 'id' => 'draft', 'name' => 'Draft' ), array( 'id' => 'review', 'name' => 'Review' ) ) ) );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('" . $identifier
            . "', 1, 'published', '" . $identifier . "', '" . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        return (int) $db->lastSerialID( 'expwf_definition', 'id' );
    }

    private function instance( string $identifier, string $stage, eZContentObject $object ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->definitionId = $this->definitions[$identifier];
        $i->objectId = (int) $object->attribute( 'id' );
        $i->version = (int) $object->attribute( 'current_version' );
        $i->stage = $stage;
        $i->modified = $i->entered = $i->created = 1000;
        return $this->repo->insert( $i );
    }

    /** @return int user id of a new user whose only role may edit content, limited as given (null: unlimited) */
    private function user( ?array $stages ): int
    {
        $login = 'expwf-stage-' . bin2hex( random_bytes( 3 ) );
        $object = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user', 'parent_node_id' => 12, 'creator_id' => self::ADMIN,
            'attributes' => array( 'first_name' => 'Stage test', 'last_name' => $login,
                'user_account' => $login . '|' . $login . '@example.invalid|'
                    . eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|'
                    . eZUser::passwordHashTypeName( eZUser::hashType() ) ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $userId = (int) $object->attribute( 'id' );
        $role = eZRole::create( 'expwf stage ' . $login );
        $role->store();
        $role->appendPolicy( 'content', 'edit', $stages === null ? array() : array( 'WorkflowStage' => $stages ) );
        $role->assignToUser( $userId );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userId );
        eZContentObject::clearCache();
        return $userId;
    }

    /** @return string[] names of the objects the user may edit, by the access check */
    private function editableByCheck( int $userId ): array
    {
        $out = array();
        foreach ( $this->objects as $name => $object )
        {
            if ( $object->editAccess( null, false, $userId ) === true )
                $out[] = $name;
        }
        sort( $out );
        return $out;
    }

    /** @return string[] names of the children of the parent folder that a fetch limited by the user's edit policies lists */
    private function editableByFetch( int $userId ): array
    {
        $user = eZUser::fetch( $userId );
        eZUser::setCurrentlyLoggedInUser( $user, $userId, eZUser::NO_SESSION_REGENERATE );
        $access = $user->hasAccessTo( 'content', 'edit' );
        $limitation = $access['accessWord'] === 'limited' ? $access['policies'] : array();
        $nodes = eZContentObjectTreeNode::subTreeByNodeID( array( 'Limitation' => $limitation, 'Depth' => 1 ),
            (int) $this->parent->attribute( 'main_node_id' ) );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );
        $byId = array();
        foreach ( $this->objects as $name => $object )
            $byId[(int) $object->attribute( 'id' )] = $name;
        $out = array();
        foreach ( $nodes as $node )
            $out[] = $byId[(int) $node->attribute( 'contentobject_id' )] ?? 'other';
        sort( $out );
        return $out;
    }

    /** Scenario: Cross-workflow role */
    public function testCrossWorkflowRoleEditsTheChosenStagesOfBothWorkflows(): void
    {
        $user = $this->user( array( 'wf_a/draft', 'wf_b/draft' ) );
        self::assertSame( array( 'a_draft', 'b_draft' ), $this->editableByCheck( $user ) );
    }

    /** Scenario: Content without an instance */
    public function testContentWithoutAnInstanceIsNotAllowedByTheLimitedPolicy(): void
    {
        $user = $this->user( array( 'wf_a/draft' ) );
        self::assertNotContains( 'plain', $this->editableByCheck( $user ) );
        self::assertSame( array( 'a_draft' ), $this->editableByCheck( $user ) );
    }

    /** Scenario: Stage removed */
    public function testAStageThePublishedDefinitionLacksMatchesNothing(): void
    {
        $user = $this->user( array( 'wf_a/gone' ) );
        self::assertSame( array(), $this->editableByCheck( $user ) );
        self::assertSame( array(), $this->editableByFetch( $user ) );
    }

    /** An instance still runs on version 1 of a definition whose published version 2 dropped its stage */
    public function testAStageDroppedByANewerVersionMatchesNothingForInstancesOnTheOldVersion(): void
    {
        $db = eZDB::instance();
        $v2 = new expWorkflowDefinition( array( 'identifier' => 'wf_a', 'name' => 'wf_a', 'start' => 'draft', 'stages' => array(
            array( 'id' => 'draft', 'name' => 'Draft' ) ) ) );
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('wf_a', 2, 'published', 'wf_a', '"
            . $db->escapeString( $v2->toJson() ) . "', 14, 2000, 2000)" );
        $db->query( "UPDATE expwf_definition SET status = 'archived' WHERE identifier = 'wf_a' AND def_version = 1" );
        $user = $this->user( array( 'wf_a/review' ) );
        self::assertSame( array(), $this->editableByCheck( $user ), 'a_review runs on v1, which had the stage' );
        self::assertSame( array(), $this->editableByFetch( $user ) );
        $kept = $this->user( array( 'wf_a/draft' ) );
        self::assertSame( array( 'a_draft' ), $this->editableByCheck( $kept ) );
        self::assertSame( array( 'a_draft' ), $this->editableByFetch( $kept ) );
    }

    /** The editable-list fetch gets the same condition: the check and the fetch agree */
    public function testTheEditableListAppliesTheLimitation(): void
    {
        $limited = $this->user( array( 'wf_a/draft', 'wf_b/draft' ) );
        self::assertSame( array( 'a_draft', 'b_draft' ), $this->editableByFetch( $limited ) );
        self::assertSame( $this->editableByCheck( $limited ), $this->editableByFetch( $limited ) );

        $unlimited = $this->user( null );
        self::assertSame( array( 'a_draft', 'a_review', 'b_draft', 'plain' ), $this->editableByFetch( $unlimited ) );
        self::assertSame( $this->editableByCheck( $unlimited ), $this->editableByFetch( $unlimited ) );
    }

    public function testTheRoleEditorOffersTheLimitationWithTheStagesOfThePublishedDefinitions(): void
    {
        $list = eZModule::exists( 'content' )->attribute( 'available_functions' );
        foreach ( array( 'edit', 'publish' ) as $function )
        {
            self::assertArrayHasKey( 'WorkflowStage', $list[$function], $function );
            self::assertSame( 'expWorkflowPolicy', $list[$function]['WorkflowStage']['class'] );
        }
        self::assertArrayNotHasKey( 'WorkflowStage', $list['read'] );
        $ids = array_column( ( new expWorkflowPolicy() )->stages(), 'id' );
        sort( $ids );
        self::assertSame( array( 'wf_a/draft', 'wf_a/review', 'wf_b/draft', 'wf_b/review' ), $ids );
    }
}
