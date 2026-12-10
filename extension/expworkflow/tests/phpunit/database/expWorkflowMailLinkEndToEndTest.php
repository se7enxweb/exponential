<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The page of a mail approval link with the kernel's users, rights, session, templates and form token check: a link
 * minted for a test user renders on GET and writes nothing; the POST fires as that user with `fired_by` `mail` and moves
 * the instance (the state sync runs); a second POST is refused; a signed-in session in the same browser stays that of
 * its own user, is never started again and gets no new id; ezformtoken does not refuse the POST.
 * D:add-workflow-mail-approval-links/6, /7, /8, /9
 *
 * @group database
 */
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
class expWorkflowMailLinkEndToEndTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;
    const KEY = 'test-key-0123456789abcdef0123456789abcdef';
    const ADDRESS = '192.0.2.10';

    /** @var int[] */
    private $roleIds = array();
    /** @var array */
    private $saved = array();

    protected function setUp(): void
    {
        parent::setUp();
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expwf_mail_link' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        $this->saved = array( 'server' => $_SERVER, 'post' => $_POST, 'basics' => $GLOBALS['eZSiteBasics'] ?? null,
                              'user' => eZUser::currentUser(),
                              'formToken' => class_exists( 'ezxFormToken' ) ? ezxFormToken::isEnabled() : null );
        if ( class_exists( 'ezxFormToken' ) )
        {
            ezxFormToken::setIsEnabled( true );
            ezxFormToken::reset();
        }
        $_POST = array();
    }

    protected function tearDown(): void
    {
        if ( eZSession::hasStarted() )
            eZSession::stop();
        $_SERVER = $this->saved['server'];
        $_POST = $this->saved['post'];
        $GLOBALS['eZSiteBasics'] = $this->saved['basics'];
        if ( $this->saved['formToken'] !== null )
        {
            ezxFormToken::setIsEnabled( $this->saved['formToken'] );
            ezxFormToken::reset();
        }
        $user = $this->saved['user'];
        eZUser::setCurrentlyLoggedInUser( $user, (int) $user->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        foreach ( $this->roleIds as $roleId )
        {
            $role = eZRole::fetch( $roleId );
            if ( $role )
                $role->removeThis();
        }
        parent::tearDown();
    }

    /** A user with the right to fire transitions and read content. */
    private function approver(): int
    {
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );
        $login = 'expwf-link-' . bin2hex( random_bytes( 3 ) );
        $object = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user', 'parent_node_id' => 12, 'creator_id' => self::ADMIN,
            'attributes' => array( 'first_name' => 'Link', 'last_name' => $login,
                'user_account' => $login . '|' . $login . '@example.invalid|'
                    . eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|'
                    . eZUser::passwordHashTypeName( eZUser::hashType() ) ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $userId = (int) $object->attribute( 'id' );
        $role = eZRole::create( 'expwf link test ' . $login );
        $role->store();
        $role->appendPolicy( 'expworkflow', 'transition', array() );
        $role->appendPolicy( 'content', 'read', array() );
        $role->assignToUser( $userId );
        $this->roleIds[] = (int) $role->attribute( 'id' );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userId );
        eZContentObject::clearCache();
        return $userId;
    }

    /** @return array instance uuid, object id, approver id */
    private function waitingInstance(): array
    {
        $approver = $this->approver();
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_link', 'name' => 'Link approval', 'start' => 'start',
            'stages' => array(
                array( 'id' => 'start', 'name' => 'Start', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Legal review', 'kind' => 'waiting', 'assignee' => array( 'users' => array( $approver ) ) ),
                array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'request', 'from' => 'start', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'name' => 'Approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'reject', 'name' => 'Send back', 'from' => 'review', 'to' => 'start', 'by' => 'person' ),
            ),
        ) );
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_link', 1, 'published', 'Link approval', '"
            . $db->escapeString( $definition->toJson() ) . "', " . self::ADMIN . ', 1000, 1000)' );
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Link approval ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $repository = new expWorkflowDbInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        $instance->definitionId = $definitionId;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'start';
        $instance->entered = $instance->created = $instance->modified = 1000;
        $repository->insert( $instance );
        $result = ( new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() ) )->fire( $repository->loadByUuid( $instance->uuid ),
            $definition, 'request', 'system', array( 'userId' => self::ADMIN, 'now' => 2000 ) );
        self::assertTrue( $result->ok, $result->reason );
        // The page starts as the anonymous visitor of a mail client.
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( eZUser::anonymousId() ), eZUser::anonymousId(), eZUser::NO_SESSION_REGENERATE );
        return array( $instance->uuid, (int) $object->attribute( 'id' ), $approver );
    }

    private function link( string $uuid, int $userId, string $transition = 'approve' ): string
    {
        return expWorkflowMailLinkToken::make( self::KEY, array( 'i' => $uuid, 'e' => 2000, 'u' => $userId, 't' => $transition, 'x' => time() + 3600 ) );
    }

    private function page(): expWorkflowMailLinkPage
    {
        return new expWorkflowMailLinkPage( new class extends expWorkflowKernelMailLinkPorts
        {
            public function linkKey() { return expWorkflowMailLinkEndToEndTest::KEY; }
            public function allowRequest( $address ) { return true; }
        } );
    }

    private function post( string $token, string $comment = '' ): array
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = array( 'ConfirmButton' => '1', 'Comment' => $comment );
        return $this->page()->respond( 'POST', $token, self::ADDRESS, $_POST );
    }

    /** @return int[] rows of the tables a decision writes, and the instance's modified */
    private function written( string $uuid ): array
    {
        $db = eZDB::instance();
        $count = function ( $table ) use ( $db ) { $rows = $db->arrayQuery( "SELECT COUNT(*) AS n FROM $table" ); return (int) $rows[0]['n']; };
        $instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
        return array( $count( 'expwf_history' ), $count( 'expwf_mail_link' ), (int) $instance->modified, (string) $instance->stage );
    }

    private function stateOf( int $objectId ): ?string
    {
        eZContentObject::clearCache( array( $objectId ) );
        $ids = array_map( 'intval', eZContentObject::fetch( $objectId )->attribute( 'state_id_array' ) );
        foreach ( eZContentObjectStateGroup::fetchByIdentifier( 'wf_expwf_link' )->states() as $state )
        {
            if ( in_array( (int) $state->attribute( 'id' ), $ids, true ) )
                return (string) $state->attribute( 'identifier' );
        }
        return null;
    }

    private static function assertPageHeaders( array $answer ): void
    {
        self::assertSame( 'no-store', $answer['headers']['Cache-Control'] );
        self::assertSame( 'no-referrer', $answer['headers']['Referrer-Policy'] );
        self::assertSame( 'noindex', $answer['headers']['X-Robots-Tag'] );
        self::assertArrayNotHasKey( 'Set-Cookie', $answer['headers'] );
        self::assertFalse( eZSession::hasStarted(), 'the page starts no session' );
        foreach ( headers_list() as $header )
            self::assertStringStartsNotWith( 'set-cookie', strtolower( $header ) );
    }

    /** GET shows the confirmation and writes nothing. */
    public function testGetRendersTheConfirmationAndWritesNothing(): void
    {
        list( $uuid, , $approver ) = $this->waitingInstance();
        $token = $this->link( $uuid, $approver );
        $before = $this->written( $uuid );
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $answer = $this->page()->respond( 'GET', $token, self::ADDRESS, array() );
        self::assertSame( 200, $answer['status'] );
        self::assertPageHeaders( $answer );
        self::assertSame( $before, $this->written( $uuid ), 'GET writes nothing' );
        $name = (string) eZContentObject::fetch( $approver )->attribute( 'name' );
        self::assertStringContainsString( htmlspecialchars( $name ), $answer['body'] );
        self::assertStringContainsString( 'Legal review', $answer['body'] );
        self::assertStringContainsString( 'Approve', $answer['body'] );
        self::assertStringContainsString( 'name="ConfirmButton"', $answer['body'] );
        self::assertStringContainsString( 'action="' . htmlspecialchars( $this->actionOf( $token ) ) . '"', $answer['body'] );
        self::assertStringNotContainsString( 'ezxform_token', $answer['body'], 'no form token without a signed-in session' );
        self::assertStringNotContainsString( '<script', $answer['body'] );
        self::assertStringContainsString( 'expworkflow.css', $answer['body'] );

        // A wrong signature: the same answer as every invalid token.
        $bad = $this->page()->respond( 'GET', $token . 'x', self::ADDRESS, array() );
        self::assertSame( 404, $bad['status'] );
        self::assertPageHeaders( $bad );
    }

    private function actionOf( string $token ): string
    {
        $url = '/expworkflow/approve/' . $token;
        eZURI::transformURI( $url, false, null, false );
        return $url;
    }

    /** Scenario: Approve from the mail; Scenario: History after a mail decision. */
    public function testPostFiresAsTheLinkUserOnceAndTheHistorySaysViaMailLink(): void
    {
        list( $uuid, $objectId, $approver ) = $this->waitingInstance();
        $token = $this->link( $uuid, $approver );
        self::assertSame( 'review', $this->stateOf( $objectId ) );

        // Without a signed-in session ezformtoken lets the POST through.
        if ( class_exists( 'ezxFormToken' ) )
        {
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = array( 'ConfirmButton' => '1' );
            self::assertNull( ezxFormToken::input( new eZURI( '/expworkflow/approve/' . $token ) ) );
        }

        $globals = static function () { return array_values( array_filter( array_keys( $GLOBALS ), static function ( $k ) { return is_string( $k ) && strpos( $k, 'eZUserGlobalInstance_' ) === 0; } ) ); };
        $before = $globals();
        $answer = $this->post( $token, 'Fine by legal' );
        self::assertSame( $before, $globals(), 'the user globals of the switches, also the state sync\'s system user, are put back' );
        self::assertSame( 200, $answer['status'], strip_tags( $answer['body'] ) );
        self::assertPageHeaders( $answer );
        self::assertStringContainsString( htmlspecialchars( ezpI18n::tr( 'extension/expworkflow', 'mail_link_fired' ) ), $answer['body'] );
        self::assertSame( eZUser::anonymousId(), (int) eZUser::currentUser()->attribute( 'contentobject_id' ), 'the visitor is anonymous again' );

        $instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
        self::assertSame( 'live', $instance->stage );
        self::assertSame( 'live', $this->stateOf( $objectId ), 'the state sync ran inside the switch' );
        $history = ( new expWorkflowDbInstanceRepository() )->history( $instance->id );
        $last = end( $history );
        self::assertSame( array( 'approve', 'mail', $approver, 'Fine by legal' ), array( $last->transition, $last->firedBy, (int) $last->userId, $last->note ) );
        $rows = eZDB::instance()->arrayQuery( 'SELECT user_id, entered, transition FROM expwf_mail_link WHERE instance_id = ' . (int) $instance->id );
        self::assertSame( array( array( 'user_id' => $approver, 'entered' => 2000, 'transition' => 'approve' ) ),
            array_map( function ( $r ) { return array( 'user_id' => (int) $r['user_id'], 'entered' => (int) $r['entered'], 'transition' => $r['transition'] ); }, $rows ) );

        // The Workflow tab's word for the step.
        $tab = new class( new expWorkflowDbInstanceRepository(), new expWorkflowEngine( new expWorkflowDbInstanceRepository(), new expWorkflowKernelStageEffects() ),
            static function () { return null; }, static function () { return null; }, static function () { return array(); } ) extends expWorkflowContentTab
        {
            public static function by( $firedBy, $userId ) { return self::firedByText( $firedBy, self::userName( $userId ) ); }
        };
        $name = (string) eZContentObject::fetch( $approver )->attribute( 'name' );
        self::assertSame( ezpI18n::tr( 'extension/expworkflow/editor', '%user (via mail link)', null, array( '%user' => $name ) ), $tab::by( 'mail', $approver ) );

        // A second POST of the same link, and the other link of the same mail, are refused.
        $before = $this->written( $uuid );
        $again = $this->post( $token );
        self::assertSame( 410, $again['status'] );
        self::assertPageHeaders( $again );
        $other = $this->post( $this->link( $uuid, $approver, 'reject' ) );
        self::assertSame( 410, $other['status'] );
        self::assertSame( $before, $this->written( $uuid ), 'nothing fired again' );
    }

    /** A signed-in session in the same browser: never used, never changed, not started again; ezformtoken lets the POST through. */
    public function testASignedInSessionStaysThatOfItsUser(): void
    {
        if ( !class_exists( 'ezxFormToken' ) )
            self::markTestSkipped( 'ezformtoken is not active' );
        list( $uuid, $objectId, $approver ) = $this->waitingInstance();
        $token = $this->link( $uuid, $approver );

        $GLOBALS['eZSiteBasics']['session-required'] = true;
        eZSession::start();
        self::assertTrue( eZSession::hasStarted() );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );
        $sessionId = session_id();
        self::assertNotSame( '', $sessionId );

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $shown = $this->page()->respond( 'GET', $token, self::ADDRESS, array() );
        self::assertSame( 200, $shown['status'] );
        self::assertPageHeaders( $shown );
        // The visitor's own form token, so the kernel's check lets the POST of this browser through.
        self::assertSame( 1, preg_match( '/name="ezxform_token" value="([^"]+)"/', $shown['body'], $m ) );
        self::assertSame( ezxFormToken::getToken(), $m[1] );

        // The POST request: the kernel starts the session from the cookie and checks the form token first.
        $GLOBALS['eZSiteBasics']['session-required'] = true;
        eZSession::start();
        self::assertSame( $sessionId, session_id() );
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = array( 'ConfirmButton' => '1', 'Comment' => '', 'ezxform_token' => $m[1] );
        self::assertNull( ezxFormToken::input( new eZURI( '/expworkflow/approve/' . $token ) ) );
        $_POST['ezxform_token'] = 'wrong';
        try
        {
            ezxFormToken::input( new eZURI( '/expworkflow/approve/' . $token ) );
            self::fail( 'a wrong form token of a signed-in session is refused' );
        }
        catch ( Exception $e )
        {
        }
        $_POST['ezxform_token'] = $m[1];

        $answer = $this->page()->respond( 'POST', $token, self::ADDRESS, $_POST );
        self::assertSame( 200, $answer['status'], strip_tags( $answer['body'] ) );
        self::assertPageHeaders( $answer );
        self::assertSame( 'live', $this->stateOf( $objectId ) );
        $history = ( new expWorkflowDbInstanceRepository() )->history( ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid )->id );
        self::assertSame( array( 'mail', $approver ), array( end( $history )->firedBy, (int) end( $history )->userId ) );

        // In this request the signed-in user is still the current one, and the stored session is unchanged.
        self::assertSame( self::ADMIN, (int) eZUser::currentUser()->attribute( 'contentobject_id' ) );
        self::assertSame( $sessionId, session_id(), 'no new session id' );
        $GLOBALS['eZSiteBasics']['session-required'] = true;
        eZSession::start();
        self::assertSame( self::ADMIN, (int) eZSession::get( 'eZUserLoggedInID' ) );
    }
}
