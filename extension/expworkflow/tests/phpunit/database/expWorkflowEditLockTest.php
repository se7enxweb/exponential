<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The listener of content/edit/access against the throwaway database: the stage edit rule narrows what the kernel
 * and the roles allow, and never widens it.
 *
 * @group database
 */
class expWorkflowEditLockTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    /** @var expWorkflowDbInstanceRepository */
    private $repo;
    /** @var eZContentObject */
    private $object;
    /** @var int user group object id */
    private $group;
    /** @var int a member of the group with the edit right */
    private $member;
    /** @var int a member of the group whose role lacks content/edit */
    private $memberWithoutRight;
    /** @var int a user with the edit right outside the group */
    private $outsider;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_reviewer', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
        $this->repo = new expWorkflowDbInstanceRepository( eZDB::instance() );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );

        $group = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user_group', 'parent_node_id' => 5, 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Lock group ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $group );
        $this->group = (int) $group->attribute( 'id' );
        $groupNode = (int) $group->attribute( 'main_node_id' );
        $this->member = $this->user( $groupNode, true );
        $this->memberWithoutRight = $this->user( $groupNode, false );
        $this->outsider = $this->user( 12, true );

        $this->object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Lock ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $this->object );
    }

    private function user( int $parentNode, bool $mayEdit ): int
    {
        $login = 'expwf-lock-' . bin2hex( random_bytes( 3 ) );
        $object = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user', 'parent_node_id' => $parentNode, 'creator_id' => self::ADMIN,
            'attributes' => array( 'first_name' => 'Lock test', 'last_name' => $login,
                'user_account' => $login . '|' . $login . '@example.invalid|'
                    . eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|'
                    . eZUser::passwordHashTypeName( eZUser::hashType() ) ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $userId = (int) $object->attribute( 'id' );
        $role = eZRole::create( 'expwf lock ' . $login );
        $role->store();
        $role->appendPolicy( 'content', $mayEdit ? 'edit' : 'read' );
        $role->assignToUser( $userId );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userId );
        eZContentObject::clearCache();
        return $userId;
    }

    /** @return expWorkflowInstance running in the stage of a definition with the given edit rule */
    private function instance( string $edit, ?int $version = null ): expWorkflowInstance
    {
        $stage = array( 'id' => 'locked', 'name' => 'Locked', 'edit' => $edit, 'assignee' => array( 'groups' => array( $this->group ) ) );
        $definition = new expWorkflowDefinition( array( 'identifier' => 'expwf_lock', 'name' => 'Lock', 'start' => 'locked', 'stages' => array( $stage ) ) );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_lock', 1, 'published', 'Lock', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );
        $i->objectId = (int) $this->object->attribute( 'id' );
        $i->version = $version ?? (int) $this->object->attribute( 'current_version' );
        $i->stage = 'locked';
        $i->modified = $i->entered = $i->created = 1000;
        return $this->repo->insert( $i );
    }

    private function mayEdit( int $userId, $version = null ): bool
    {
        return $this->object->editAccess( $version, false, $userId ) === true;
    }

    /** Scenario: Nobody edits in legal check */
    public function testNobodyRefusesAUserWhoCouldEditWithoutTheInstance(): void
    {
        self::assertTrue( $this->mayEdit( $this->outsider ), 'the kernel allows the editor before the instance exists' );
        $this->instance( 'nobody' );
        self::assertFalse( $this->mayEdit( $this->outsider ) );
        self::assertFalse( $this->mayEdit( self::ADMIN ) );
    }

    /** Scenario: Only assignees edit in review */
    public function testAssigneesAdmitTheGroupMembersOnly(): void
    {
        $this->instance( 'assignees' );
        self::assertTrue( $this->mayEdit( $this->member ) );
        self::assertFalse( $this->mayEdit( $this->outsider ), 'an editor outside the group is refused' );
    }

    /** Scenario: Roles still count */
    public function testAnAssigneeWithoutTheEditRightStaysRefused(): void
    {
        $this->instance( 'assignees' );
        self::assertFalse( $this->mayEdit( $this->memberWithoutRight ) );
    }

    /** Scenario: No instance, Default unchanged */
    public function testWithoutAnInstanceOrWithAnyoneNothingChanges(): void
    {
        self::assertTrue( $this->mayEdit( $this->outsider ) );
        self::assertFalse( $this->mayEdit( $this->memberWithoutRight ) );
        $this->instance( 'anyone' );
        self::assertTrue( $this->mayEdit( $this->outsider ) );
        self::assertFalse( $this->mayEdit( $this->memberWithoutRight ) );
    }

    /** Scenario: Direct address. The edit view asks editAccess() with the version, the draft creation without. */
    public function testTheEditViewCallsAreRefusedForAVersionAndForANewDraft(): void
    {
        $this->instance( 'nobody' );
        $version = $this->object->currentVersion();
        self::assertFalse( $this->mayEdit( $this->outsider, $version ) );
        self::assertFalse( $this->mayEdit( $this->outsider, null ) );
    }

    public function testAuthorRuleReadsTheCreatorOfTheVersion(): void
    {
        $this->instance( 'author' );
        self::assertTrue( $this->mayEdit( self::ADMIN ), 'the creator of the followed version' );
        self::assertFalse( $this->mayEdit( $this->outsider ) );
    }

    /** Scenario: Reviewer corrects through the copy (the lock part): the copy of the pending version opens for an assignee */
    public function testTheReviewerCopyOpensForAnAssigneeUnderAssignees(): void
    {
        $instance = $this->instance( 'assignees' );
        $copy = $this->object->createNewVersion( (int) $this->object->attribute( 'current_version' ), true, 'eng-GB' );
        self::assertNotFalse( $copy );
        $instance->editVersion = (int) $copy->attribute( 'version' );
        $this->repo->saveFields( $instance, array( 'editVersion' ) );
        self::assertTrue( $this->mayEdit( $this->member, $copy ) );
        self::assertFalse( $this->mayEdit( $this->outsider, $copy ) );
    }

    public function testAFinishedInstanceNoLongerLocks(): void
    {
        $instance = $this->instance( 'nobody' );
        self::assertFalse( $this->mayEdit( $this->outsider ) );
        self::assertTrue( $this->repo->setStatus( $instance, 'finished' ) );
        self::assertTrue( $this->mayEdit( $this->outsider ) );
    }

    private function draftVersion(): int
    {
        $version = $this->object->createNewVersion( false, true, 'eng-GB' );
        self::assertNotFalse( $version );
        return (int) $version->attribute( 'version' );
    }

    private function gateProcess( int $version, int $userId ): eZWorkflowProcess
    {
        $process = eZWorkflowProcess::create( uniqid( 'lock', true ), array( 'workflow_id' => 0,
            'object_id' => (int) $this->object->attribute( 'id' ), 'version' => $version ) );
        $process->setAttribute( 'user_id', $userId );
        $process->store();
        return $process;
    }

    private function publish( eZWorkflowProcess $process ): int
    {
        return ( new expWorkflowGateType() )->execute( $process, null );
    }

    private function versionStatus( int $version ): int
    {
        eZContentObject::clearCache();
        return (int) eZContentObjectVersion::fetchVersion( $version, (int) $this->object->attribute( 'id' ) )->attribute( 'status' );
    }

    /** @return string[] */
    private function notes( expWorkflowInstance $instance ): array
    {
        return array_map( static function ( $h ) { return $h->note; }, $this->repo->history( $instance->id ) );
    }

    /** Scenario: Publish of an old draft */
    public function testPublishOfAnOldDraftIsRefusedAndNotedOnTheLockingInstance(): void
    {
        $old = $this->draftVersion();
        $instance = $this->instance( 'nobody', $this->draftVersion() );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->publish( $this->gateProcess( $old, $this->outsider ) ) );
        self::assertSame( eZContentObjectVersion::STATUS_DRAFT, $this->versionStatus( $old ) );
        self::assertSame( array( 'edit_locked:locked' ), $this->notes( $instance ) );
        $entry = $this->repo->history( $instance->id )[0];
        self::assertSame( 'system', $entry->firedBy );
        self::assertSame( $this->outsider, (int) $entry->userId );
    }

    public function testAnAllowedUserPublishesTheOldDraft(): void
    {
        $old = $this->draftVersion();
        $instance = $this->instance( 'assignees', $this->draftVersion() );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->publish( $this->gateProcess( $old, $this->member ) ) );
        self::assertSame( array(), $this->notes( $instance ) );
    }

    /** The approved publish, run by the cron part as the workflow system user, is never refused. */
    public function testThePublishOfTheSystemUserIsNotRefused(): void
    {
        $old = $this->draftVersion();
        $instance = $this->instance( 'nobody', $this->draftVersion() );
        $system = (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );
        self::assertGreaterThan( 0, $system );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->publish( $this->gateProcess( $old, $system ) ) );
        self::assertSame( array(), $this->notes( $instance ) );
    }

    public function testTheInstancesOwnEditVersionIsNotRefusedByTheLock(): void
    {
        $followed = $this->draftVersion();
        $copy = $this->draftVersion();
        $instance = $this->instance( 'nobody', $followed );
        $instance->editVersion = $copy;
        $this->repo->saveFields( $instance, array( 'editVersion' ) );
        $this->publish( $this->gateProcess( $copy, $this->outsider ) );
        $objectId = (int) $this->object->attribute( 'id' );
        $lock = expWorkflowKernelEditLock::lock();
        self::assertNotNull( $lock->restrictedBy( $objectId, $this->outsider, 0 ), 'the stage does exclude the user' );
        self::assertNull( $lock->restrictedBy( $objectId, $this->outsider, $copy ), 'but not for the instance\'s own edit_version' );
        self::assertSame( array(), array_filter( $this->notes( $instance ), static function ( $n ) { return strpos( $n, 'edit_locked:' ) === 0; } ) );
    }

    private function submitDefinition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_lock_submit', 'name' => 'Lock submit', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'waiting', 'edit' => 'nobody' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
            ),
        ) );
    }

    /** The submit of a draft into a nobody stage, and the cron re-run of that deferred process, are not refused. */
    public function testSubmitIntoANobodyStageAndTheCronRerunAreNotRefused(): void
    {
        eZDB::instance()->query( 'DELETE FROM expwf_binding' );
        $definition = $this->submitDefinition();
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_lock_submit', 1, 'published', 'Lock submit', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'expwf_lock_submit', 'class' => 'folder' ) ) );

        $version = $this->draftVersion();
        $process = $this->gateProcess( $version, $this->outsider );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->publish( $process ) );
        $instance = $this->repo->runningForVersion( (int) $this->object->attribute( 'id' ), $version );
        self::assertNotNull( $instance );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->publish( $process ), 'the cron re-run' );
        self::assertNotContains( 'edit_locked:review', $this->notes( $instance ) );
    }

    /**
     * Ten edit checks of content without an instance cost one indexed query each on the expwf_ tables and nothing
     * else; nothing is cached between the checks, so the first is as dear as the tenth (the per-check counts below pin that).
     * eZDB offers no reliable query counter (NumQueries only moves with debug output on), so the queries are counted
     * through a proxy around the database handle that the repository under the filter uses.
     *
     * Measured on 05.12.2026 (MySQL, throwaway database): 1,1,1,1,1,1,1,1,1,1 queries for the ten checks, ten in total,
     * all against expwf_instance; zero extra after the first.
     */
    public function testTenChecksWithoutAnInstanceMakeTenQueries(): void
    {
        $counter = new class( eZDB::instance() ) {
            public $queries = array();
            private $db;
            public function __construct( $db ) { $this->db = $db; }
            public function __call( $name, $args )
            {
                if ( in_array( $name, array( 'query', 'arrayQuery', 'bindingType', 'bindVariable' ), true ) && isset( $args[0] ) && is_string( $args[0] ) )
                    $this->queries[] = $args[0];
                return call_user_func_array( array( $this->db, $name ), $args );
            }
        };
        $lock = new expWorkflowEditLock( new expWorkflowDbInstanceRepository( $counter ),
            function () { return null; }, function () { return 0; }, function () { return array(); } );
        $objectId = (int) $this->object->attribute( 'id' );

        $perCheck = array();
        for ( $n = 0; $n < 10; $n++ )
        {
            $before = count( $counter->queries );
            self::assertNull( $lock->restrictedBy( $objectId, $this->outsider ) );
            $perCheck[] = count( $counter->queries ) - $before;
        }
        self::assertLessThanOrEqual( 10, count( $counter->queries ) );
        self::assertSame( array_fill( 0, 10, 1 ), $perCheck, 'one query per check, none extra after the first' );
        foreach ( $counter->queries as $sql )
            self::assertStringContainsString( 'expwf_instance', $sql );
    }
}
