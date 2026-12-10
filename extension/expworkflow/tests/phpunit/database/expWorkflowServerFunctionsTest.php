<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expworkflow::validate|save|publish|duplicate|archive|move|fire|start: save as version 3, unreachable stage, a user without
 * expworkflow/design, a GET, duplicate without bindings, move with a refused instance, fire (approve, stale, no right), start.
 *
 * @group database
 */
class expWorkflowServerFunctionsTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    private $server;
    private $post;
    private $request;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_binding', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
        expWorkflowStateSync::resetCache();
        $this->post = $_POST;
        $this->request = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->loginAs( self::ADMIN );
    }

    protected function tearDown(): void
    {
        $_POST = $this->post;
        if ( $this->request === null )
            unset( $_SERVER['REQUEST_METHOD'] );
        else
            $_SERVER['REQUEST_METHOD'] = $this->request;
        parent::tearDown();
    }

    private function loginAs( $userId ): void
    {
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId, eZUser::NO_SESSION_REGENERATE );
    }

    private function json( $identifier = 'srv_news', $orphan = false ): string
    {
        $stages = array(
            array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
            array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published' ),
        );
        if ( $orphan )
            $stages[] = array( 'id' => 'lost', 'name' => 'Lost', 'kind' => 'waiting' );
        return json_encode( array(
            'identifier' => $identifier, 'name' => 'News', 'start' => 'draft', 'stages' => $stages,
            'transitions' => array( array( 'id' => 'go', 'from' => 'draft', 'to' => 'live', 'by' => 'person', 'submit' => true ) ),
        ) );
    }

    private function call( $function, array $post )
    {
        $_POST = $post;
        return call_user_func( array( 'expWorkflowServerFunctions', $function ), array() );
    }

    private function versionStatus( $identifier, $version )
    {
        $row = ( new expWorkflowDefinitionStore() )->fetch( $identifier, $version );
        return $row ? $row['status'] : null;
    }

    /** Scenario: Save as version 3 (v3 draft, v2 still published) */
    public function testSaveAsVersionThreeKeepsVersionTwoPublished(): void
    {
        foreach ( array( 1, 2 ) as $n )
        {
            $answer = $this->call( 'save', array( 'definition' => $this->json() ) );
            self::assertTrue( $answer['ok'], json_encode( $answer ) );
            self::assertSame( $n, $answer['version'] );
        }
        self::assertTrue( $this->call( 'publish', array( 'identifier' => 'srv_news', 'version' => 2 ) )['ok'] );
        $answer = $this->call( 'save', array( 'definition' => $this->json() ) );
        self::assertSame( 3, $answer['version'] );
        self::assertSame( 'draft', $this->versionStatus( 'srv_news', 3 ) );
        self::assertSame( 'published', $this->versionStatus( 'srv_news', 2 ) );
    }

    /** Scenario: Unreachable stage */
    public function testUnreachableStageIsFoundAndPublishRefused(): void
    {
        $answer = $this->call( 'save', array( 'definition' => $this->json( 'srv_news', true ) ) );
        self::assertTrue( $answer['ok'], 'saved as a draft despite the finding' );
        $at = array_filter( $answer['findings'], static function ( $f ) { return $f['target_type'] === 'stage' && $f['target_id'] === 'lost'; } );
        self::assertNotSame( array(), $at );
        self::assertNotSame( '', reset( $at )['text'] );
        $published = $this->call( 'publish', array( 'identifier' => 'srv_news', 'version' => $answer['version'] ) );
        self::assertFalse( $published['ok'] );
        self::assertNotSame( array(), $published['findings'] );
        self::assertSame( 'draft', $this->versionStatus( 'srv_news', $answer['version'] ) );
    }

    public function testValidateDoesNotStore(): void
    {
        $answer = $this->call( 'validate', array( 'definition' => $this->json( 'srv_news', true ) ) );
        self::assertFalse( $answer['ok'] );
        self::assertNull( $this->versionStatus( 'srv_news', 1 ) );
    }

    public function testUserWithoutDesignPolicyIsRefused(): void
    {
        $anonymousId = (int) eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' );
        $this->loginAs( $anonymousId );
        $answer = $this->call( 'save', array( 'definition' => $this->json() ) );
        self::assertFalse( $answer['ok'] );
        self::assertNotSame( '', $answer['error'] );
        self::assertNull( $this->versionStatus( 'srv_news', 1 ) );
    }

    public function testGetRequestIsRefused(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $answer = $this->call( 'save', array( 'definition' => $this->json() ) );
        self::assertFalse( $answer['ok'] );
        self::assertNotSame( '', $answer['error'] );
        self::assertNull( $this->versionStatus( 'srv_news', 1 ) );
    }

    public function testDuplicateMakesDraftOneWithoutBindings(): void
    {
        $this->call( 'save', array( 'definition' => $this->json() ) );
        $this->call( 'publish', array( 'identifier' => 'srv_news', 'version' => 1 ) );
        $db = eZDB::instance();
        ( new expWorkflowBindingStore( $db ) )->add( new expWorkflowBinding( array( 'definition' => 'srv_news', 'class' => 'folder' ) ) );
        $answer = $this->call( 'duplicate', array( 'identifier' => 'srv_news', 'new_identifier' => 'srv_copy' ) );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( 1, $answer['version'] );
        self::assertSame( 'draft', $this->versionStatus( 'srv_copy', 1 ) );
        $rows = $db->arrayQuery( "SELECT id FROM expwf_binding WHERE wf_identifier = 'srv_copy'" );
        self::assertSame( array(), $rows );
        self::assertFalse( $this->call( 'duplicate', array( 'identifier' => 'srv_news', 'new_identifier' => 'srv_copy' ) )['ok'] );
    }

    public function testDeleteDraftRemovesADraftAndRefusesWithoutDesignPolicy(): void
    {
        $this->call( 'save', array( 'definition' => $this->json() ) );
        $this->call( 'publish', array( 'identifier' => 'srv_news', 'version' => 1 ) );
        $this->call( 'save', array( 'definition' => $this->json() ) );
        $_SERVER['REQUEST_METHOD'] = 'GET';
        self::assertFalse( $this->call( 'deleteDraft', array( 'identifier' => 'srv_news', 'version' => 2 ) )['ok'], 'GET' );
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->loginAs( (int) eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ) );
        $refused = $this->call( 'deleteDraft', array( 'identifier' => 'srv_news', 'version' => 2 ) );
        self::assertFalse( $refused['ok'] );
        self::assertNotSame( '', $refused['error'] );
        self::assertSame( 'draft', $this->versionStatus( 'srv_news', 2 ), 'nothing deleted without the policy' );
        $this->loginAs( self::ADMIN );
        self::assertFalse( $this->call( 'deleteDraft', array( 'identifier' => 'srv_news', 'version' => 1 ) )['ok'], 'published stays' );
        $done = $this->call( 'deleteDraft', array( 'identifier' => 'srv_news', 'version' => 2 ) );
        self::assertTrue( $done['ok'], json_encode( $done ) );
        self::assertNull( $this->versionStatus( 'srv_news', 2 ) );
        self::assertSame( 'published', $this->versionStatus( 'srv_news', 1 ) );
    }

    public function testArchiveArchivesThePublishedVersion(): void
    {
        $this->call( 'save', array( 'definition' => $this->json() ) );
        $this->call( 'publish', array( 'identifier' => 'srv_news', 'version' => 1 ) );
        self::assertTrue( $this->call( 'archive', array( 'identifier' => 'srv_news' ) )['ok'] );
        self::assertSame( 'archived', $this->versionStatus( 'srv_news', 1 ) );
    }

    /** An instance in a stage that version 2 no longer has is refused with its stage. */
    public function testMoveReportsARefusedInstance(): void
    {
        $this->call( 'save', array( 'definition' => $this->json( 'srv_news', true ) ) );   // v1 has stage "lost"
        $this->call( 'save', array( 'definition' => $this->json() ) );                     // v2 has not
        $this->call( 'publish', array( 'identifier' => 'srv_news', 'version' => 2 ) );
        $db = eZDB::instance();
        $row = ( new expWorkflowDefinitionStore() )->fetch( 'srv_news', 1 );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Move ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . uniqid();
        $i->definitionId = (int) $row['id'];
        $i->objectId = (int) $object->attribute( 'id' );
        $i->version = (int) $object->attribute( 'current_version' );
        $i->stage = 'lost';
        $i->modified = $i->entered = $i->created = 1000;
        ( new expWorkflowDbInstanceRepository( $db ) )->insert( $i );

        $answer = $this->call( 'move', array( 'identifier' => 'srv_news', 'to' => 2 ) );
        self::assertFalse( $answer['ok'] );
        self::assertCount( 1, $answer['refused'] );
        self::assertSame( 'lost', $answer['refused'][0]['stage'] );
    }

    /** A binding is added, shown by the list model's source, tie-warned and refused for a class without the timer attribute. */
    public function testBindingSaveToggleDeleteAndTie(): void
    {
        $this->call( 'save', array( 'definition' => $this->json() ) );
        $this->call( 'publish', array( 'identifier' => 'srv_news', 'version' => 1 ) );
        $first = $this->call( 'bindingSave', array( 'definition' => 'srv_news', 'class' => 'folder' ) );
        self::assertTrue( $first['ok'], json_encode( $first ) );
        $rules = ( new expWorkflowBindingStore() )->listRules();
        self::assertCount( 1, $rules );
        self::assertSame( 'folder', $rules[0]->class );
        $second = $this->call( 'bindingSave', array( 'definition' => 'srv_news', 'class' => 'folder' ) );
        self::assertTrue( $second['ok'] );
        self::assertSame( 'binding_tie', $second['findings'][0]['key'] );
        self::assertTrue( $this->call( 'bindingToggle', array( 'id' => $second['id'], 'enabled' => '0' ) )['ok'] );
        self::assertTrue( $this->call( 'bindingDelete', array( 'id' => $second['id'] ) )['ok'] );
        self::assertCount( 1, ( new expWorkflowBindingStore() )->listRules() );
    }

    public function testBindingFunctionsRefuseAGet(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $answer = $this->call( 'bindingSave', array( 'definition' => 'srv_news', 'class' => 'folder' ) );
        self::assertFalse( $answer['ok'] );
        self::assertSame( array(), ( new expWorkflowBindingStore() )->listRules() );
    }

    /** D:add-workflow-outward-action-safeguards/7 */
    public function testTestRunRefusedWithoutDesignPolicy(): void
    {
        $this->loginAs( (int) eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ) );
        $answer = $this->call( 'testRun', array( 'definition' => $this->json(), 'object' => '2', 'path' => '["go"]' ) );
        self::assertFalse( $answer['ok'] );
        self::assertNotSame( '', $answer['error'] );
        self::assertArrayNotHasKey( 'result', $answer );
    }

    public function testTestRunRefusesAGet(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $answer = $this->call( 'testRun', array( 'definition' => $this->json(), 'object' => '2', 'path' => '["go"]' ) );
        self::assertFalse( $answer['ok'] );
        self::assertArrayNotHasKey( 'result', $answer );
    }

    public function testTestRunWithAValidPathReturnsTheSteps(): void
    {
        $answer = $this->call( 'testRun', array( 'definition' => $this->json(), 'object' => '2', 'path' => '["go"]' ) );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( 'live', $answer['result']['stage'] );
        self::assertSame( 'go', $answer['result']['steps'][0]['transition'] );
        self::assertNull( $this->versionStatus( 'srv_news', 1 ) );
        $unknown = $this->call( 'testRun', array( 'definition' => $this->json(), 'object' => '99999999', 'path' => '[]' ) );
        self::assertFalse( $unknown['ok'] );
    }

    /** Publishes a one-step review workflow bound to folders and puts a folder in stage "review". @return array object, instance */
    private function runningInstance(): array
    {
        $json = json_encode( array(
            'identifier' => 'srv_rev', 'name' => 'Review', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'comment' => 'required' ),
            ),
        ) );
        self::assertTrue( $this->call( 'save', array( 'definition' => $json ) )['ok'] );
        self::assertTrue( $this->call( 'publish', array( 'identifier' => 'srv_rev', 'version' => 1 ) )['ok'] );
        self::assertTrue( $this->call( 'bindingSave', array( 'definition' => 'srv_rev', 'class' => 'folder' ) )['ok'] );
        return $this->submittedFolder();
    }

    /** A new folder whose workflow (bound by runningInstance()) the admin started and submitted. @return array object, instance */
    private function submittedFolder(): array
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Fire ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        // a workflow starts on a draft of the user's own (spec content-tab), not on the published version
        $draft = $object->createNewVersion();
        $started = $this->call( 'start', array( 'object' => $object->attribute( 'id' ), 'version' => $draft->attribute( 'version' ) ) );
        self::assertTrue( $started['ok'], json_encode( $started ) );
        self::assertSame( 'draft', $started['stage'] );
        $fired = $this->call( 'fire', array( 'instance' => $started['instance'], 'transition' => 'submit', 'stage' => 'draft' ) );
        self::assertTrue( $fired['ok'], json_encode( $fired ) );
        return array( $object, $started['instance'] );
    }

    private function stageOf( $uuid )
    {
        $instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
        return $instance ? $instance->stage : null;
    }

    /** Scenario: Reviewer approves (the instance moves, the history entry has the comment) */
    public function testReviewerApproves(): void
    {
        list( , $uuid ) = $this->runningInstance();
        $answer = $this->call( 'fire', array( 'instance' => $uuid, 'transition' => 'approve', 'comment' => 'Fine', 'stage' => 'review' ) );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( 'live', $this->stageOf( $uuid ) );
        $instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
        $notes = array_map( static function ( $e ) { return $e->note; }, ( new expWorkflowDbInstanceRepository() )->history( $instance->id ) );
        self::assertContains( 'Fine', $notes );
    }

    public function testStaleFireIsAnsweredWithAnError(): void
    {
        list( , $uuid ) = $this->runningInstance();
        self::assertTrue( $this->call( 'fire', array( 'instance' => $uuid, 'transition' => 'approve', 'comment' => 'a', 'stage' => 'review' ) )['ok'] );
        $answer = $this->call( 'fire', array( 'instance' => $uuid, 'transition' => 'approve', 'comment' => 'b', 'stage' => 'review' ) );
        self::assertFalse( $answer['ok'] );
        self::assertNotSame( '', $answer['error'] );
        self::assertSame( 'live', $this->stageOf( $uuid ) );
    }

    public function testUserWithoutTheTransitionRightIsRefused(): void
    {
        list( , $uuid ) = $this->runningInstance();
        $this->loginAs( (int) eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ) );
        $answer = $this->call( 'fire', array( 'instance' => $uuid, 'transition' => 'approve', 'comment' => 'x', 'stage' => 'review' ) );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'review', $this->stageOf( $uuid ) );
    }

    public function testStartIsRefusedWithoutTheStartPolicy(): void
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Start ' . uniqid() ) ) );
        $this->loginAs( (int) eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ) );
        $answer = $this->call( 'start', array( 'object' => $object->attribute( 'id' ) ) );
        self::assertFalse( $answer['ok'] );
        // runningForObject() answers one instance or null
        self::assertNull( ( new expWorkflowDbInstanceRepository() )->runningForObject( (int) $object->attribute( 'id' ) ) );
    }

    /** Scenario: Administrator cancels (the instance ends cancelled with the comment, the version is a draft again) */
    public function testAdministratorCancels(): void
    {
        list( $object, $uuid ) = $this->runningInstance();
        $admin = eZUser::fetch( self::ADMIN );
        self::assertContains( $uuid, array_column( expWorkflowContentTab::forObject( $object, $admin )['instances'], 'uuid' ) );
        $answer = $this->call( 'cancel', array( 'instance' => $uuid, 'comment' => ' obsolete ' ) );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        $repository = new expWorkflowDbInstanceRepository();
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'cancelled', $instance->status );
        self::assertNotContains( $uuid, array_column( expWorkflowContentTab::forObject( $object, $admin )['instances'], 'uuid' ),
                                 'the tab no longer lists the instance as running' );
        $history = $repository->history( $instance->id );
        $last = end( $history );
        self::assertSame( array( 'cancel', 'obsolete', self::ADMIN ), array( $last->kind, $last->note, (int) $last->userId ) );
        $version = eZContentObjectVersion::fetchVersion( $instance->version, (int) $object->attribute( 'id' ) );
        self::assertSame( eZContentObjectVersion::STATUS_DRAFT, (int) $version->attribute( 'status' ) );
        $again = $this->call( 'cancel', array( 'instance' => $uuid, 'comment' => '' ) );
        self::assertFalse( $again['ok'] );
        self::assertNotSame( '', $again['error'] );
    }

    /**
     * Runs $work as a new registered user whose only role has $policies; user and role are removed afterwards so the
     * other tests of this class see the clean rights.
     *
     * @param array $policies array( array( module, function[, limitations] ), ... )
     */
    private function asTemporaryUser( array $policies, callable $work ): void
    {
        $login = 'expwf-cancel-' . bin2hex( random_bytes( 3 ) );
        $userObject = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user', 'parent_node_id' => 12, 'creator_id' => self::ADMIN,
            'attributes' => array( 'first_name' => 'Cancel test', 'last_name' => $login,
                'user_account' => $login . '|' . $login . '@example.invalid|'
                    . eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|'
                    . eZUser::passwordHashTypeName( eZUser::hashType() ) ) ) );
        self::assertInstanceOf( eZContentObject::class, $userObject );
        $userId = (int) $userObject->attribute( 'id' );
        $role = eZRole::create( 'expwf cancel test ' . $login );
        $role->store();
        foreach ( $policies as $policy )
            $role->appendPolicy( $policy[0], $policy[1], $policy[2] ?? array() );
        $role->assignToUser( $userId );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userId );
        eZContentObject::clearCache();
        try
        {
            $this->loginAs( $userId );
            $user = eZUser::fetch( $userId );
            self::assertTrue( $user->isRegistered() );
            $work( $user );
        }
        finally
        {
            $this->loginAs( self::ADMIN );
            eZRole::removeRole( $role->attribute( 'id' ) );
            eZRole::expireCache();
            eZContentObjectOperations::remove( $userId );
            eZUser::purgeUserCacheByUserId( $userId );
        }
    }

    private static function accessWord( eZUser $user, $function ): string
    {
        $access = $user->hasAccessTo( 'expworkflow', $function );
        return (string) ( $access['accessWord'] ?? 'no' );
    }

    /** Scenario: Editor without the design permission (no cancel offered, a forged cancel request is refused; design alone does not cancel) */
    public function testCancelIsRefusedWithoutTheCancelPolicyAndForAGet(): void
    {
        list( $object, $uuid ) = $this->runningInstance();
        self::assertTrue( expWorkflowContentTab::forObject( $object, eZUser::fetch( self::ADMIN ) )['instances'][0]['canCancel'] );
        $this->asTemporaryUser( array( array( 'expworkflow', 'transition' ) ), function ( eZUser $editor ) use ( $object, $uuid ) {
            self::assertNotSame( 'no', self::accessWord( $editor, 'transition' ), 'the editor may fire transitions' );
            self::assertSame( 'no', self::accessWord( $editor, 'cancel' ), 'the editor lacks the cancel permission' );
            self::assertFalse( expWorkflowContentTab::forObject( $object, $editor )['instances'][0]['canCancel'], 'no cancel offered' );
            $refused = $this->call( 'cancel', array( 'instance' => $uuid, 'comment' => 'x' ) );
            self::assertFalse( $refused['ok'] );
            self::assertSame( ezpI18n::tr( 'extension/expworkflow/error', 'You may not cancel this workflow.' ), $refused['error'] );
        } );
        // Design alone does not cancel. D:fix-workflow-security-hardening/4
        $this->asTemporaryUser( array( array( 'expworkflow', 'design' ) ), function ( eZUser $designer ) use ( $uuid ) {
            self::assertFalse( $this->call( 'cancel', array( 'instance' => $uuid, 'comment' => 'x' ) )['ok'] );
        } );
        $_SERVER['REQUEST_METHOD'] = 'GET';
        self::assertFalse( $this->call( 'cancel', array( 'instance' => $uuid ) )['ok'] );
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
        self::assertSame( 'running', $instance->status );
        self::assertSame( 'review', $instance->stage );
    }

    /** Read access comes first: an object the user may not read answers "not found". */
    public function testCancelIsRefusedForContentTheUserMayNotRead(): void
    {
        list( $object, $uuid ) = $this->runningInstance();
        $section = new eZSection( array( 'name' => 'expwf hidden ' . uniqid(), 'identifier' => 'expwf_hidden_' . bin2hex( random_bytes( 3 ) ),
                                         'navigation_part_identifier' => 'ezcontentnavigationpart' ) );
        $section->store();
        eZContentObjectTreeNode::assignSectionToSubTree( (int) $object->attribute( 'main_node_id' ), (int) $section->attribute( 'id' ) );
        eZContentObject::clearCache();
        $this->asTemporaryUser( array( array( 'expworkflow', 'cancel' ) ), function ( eZUser $designer ) use ( $object, $uuid ) {
            self::assertNotSame( 'no', self::accessWord( $designer, 'cancel' ) );
            self::assertFalse( eZContentObject::fetch( (int) $object->attribute( 'id' ) )->canRead(), 'the object is outside the user\'s read access' );
            $refused = $this->call( 'cancel', array( 'instance' => $uuid, 'comment' => 'x' ) );
            self::assertFalse( $refused['ok'] );
            self::assertSame( ezpI18n::tr( 'extension/expworkflow/error', 'The workflow instance was not found.' ), $refused['error'] );
        } );
        self::assertSame( 'running', ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid )->status );
    }

    /**
     * Scenario: Transition permission without read access (answered like an unknown instance, nothing written). The
     * same user fires on content of a section it may read.
     */
    public function testFireIsRefusedForContentTheUserMayNotRead(): void
    {
        list( $object, $uuid ) = $this->runningInstance();
        list( $readable, $readableUuid ) = $this->submittedFolder();
        $readableSection = (int) $readable->attribute( 'section_id' );
        $repository = new expWorkflowDbInstanceRepository();
        $historyBefore = count( $repository->history( $repository->loadByUuid( $uuid )->id ) );
        $section = new eZSection( array( 'name' => 'expwf hidden ' . uniqid(), 'identifier' => 'expwf_hidden_' . bin2hex( random_bytes( 3 ) ),
                                         'navigation_part_identifier' => 'ezcontentnavigationpart' ) );
        $section->store();
        self::assertNotSame( $readableSection, (int) $section->attribute( 'id' ) );
        eZContentObjectTreeNode::assignSectionToSubTree( (int) $object->attribute( 'main_node_id' ), (int) $section->attribute( 'id' ) );
        eZContentObject::clearCache();
        $policies = array( array( 'expworkflow', 'transition' ), array( 'content', 'read', array( 'Section' => array( $readableSection ) ) ) );
        $this->asTemporaryUser( $policies, function ( eZUser $editor ) use ( $object, $uuid, $readable, $readableUuid ) {
            self::assertNotSame( 'no', self::accessWord( $editor, 'transition' ), 'the editor may fire transitions' );
            self::assertTrue( eZContentObject::fetch( (int) $readable->attribute( 'id' ) )->canRead(), 'the control object is readable' );
            self::assertFalse( eZContentObject::fetch( (int) $object->attribute( 'id' ) )->canRead(), 'the object is outside the user\'s read access' );

            $fired = $this->call( 'fire', array( 'instance' => $readableUuid, 'transition' => 'approve', 'comment' => 'x', 'stage' => 'review' ) );
            self::assertTrue( $fired['ok'], json_encode( $fired ) );

            $refused = $this->call( 'fire', array( 'instance' => $uuid, 'transition' => 'approve', 'comment' => 'x', 'stage' => 'review' ) );
            $unknown = $this->call( 'fire', array( 'instance' => 'unknown-' . bin2hex( random_bytes( 8 ) ), 'transition' => 'approve', 'comment' => 'x', 'stage' => 'review' ) );
            self::assertSame( array( 'ok' => false, 'findings' => array(),
                                     'error' => ezpI18n::tr( 'extension/expworkflow/error', 'The workflow instance was not found.' ) ), $refused );
            self::assertSame( $unknown, $refused, 'unreadable answers exactly like unknown' );
        } );
        self::assertSame( 'live', $this->stageOf( $readableUuid ) );
        $instance = $repository->loadByUuid( $uuid );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( 'running', $instance->status );
        self::assertCount( $historyBefore, $repository->history( $instance->id ), 'no history entry was written' );
    }

    public function testFireRefusesAGet(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        self::assertFalse( $this->call( 'fire', array( 'instance' => 'x', 'transition' => 'approve' ) )['ok'] );
        self::assertFalse( $this->call( 'start', array( 'object' => 1 ) )['ok'] );
    }
}
