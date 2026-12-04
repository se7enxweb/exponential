<?php
/**
 * File containing the expUserNotificationViewsTest class.
 *
 * The usernotification module run through eZModule: open marks the owner's notification read and redirects, a user
 * without usernotification/use is refused, the action view refuses a request without the form token, a foreign id is
 * not found; the fetch functions give the shared rows, filtered by source, and nothing without the policy.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationViewsTestType', false ) )
{
    class expUserNotificationViewsTestType extends expUserNotificationBaseType
    {
        function label() { return 'Views test'; }
        function title( $n, $view ) { return 'Task ' . ( $n->dataArray()['task'] ?? 0 ) . ' waiting'; }
        function text( $n, $view ) { return 'A task is waiting.'; }
        function url( $n, $view ) { return '/task/view/' . ( $n->dataArray()['task'] ?? 0 ); }
        function outwardText( array $event ) { return 'Event'; }
    }

    class expUserNotificationViewsTestExternalType extends expUserNotificationViewsTestType
    {
        function url( $n, $view ) { return 'https://example.com/elsewhere'; }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationViewsTest extends ezpDatabaseTestCase
{
    const ADMIN = 14;
    const OTHER = 880412;

    private $server;
    private $post;
    private $tokenEnabled;
    private $useExceptions;

    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.views', 'test.external' ),
            'Types' => array( 'test.views' => array( 'Class' => 'expUserNotificationViewsTestType' ),
                              'test.external' => array( 'Class' => 'expUserNotificationViewsTestExternalType' ) ) ) );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
        eZDB::instance()->query( 'DELETE FROM expusernotif' );
        eZDB::instance()->query( 'DELETE FROM expusernotif_delivery' );

        $this->server = $_SERVER;
        $this->post = $_POST;
        $this->useExceptions = eZModule::$useExceptions;
        eZModule::$useExceptions = true;
        $this->tokenEnabled = class_exists( 'ezxFormToken' ) ? ezxFormToken::isEnabled() : null;
        if ( class_exists( 'ezxFormToken' ) )
        {
            ezxFormToken::setIsEnabled( true );
            ezxFormToken::reset();
        }
        eZSession::start();
        $this->login( self::ADMIN );
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_POST = $this->post;
        eZModule::$useExceptions = $this->useExceptions;
        if ( $this->tokenEnabled !== null )
        {
            ezxFormToken::setIsEnabled( $this->tokenEnabled );
            ezxFormToken::reset();
        }
        expUserNotificationService::resetInstance();
        expUserNotificationTypeRegistry::reset();
        $this->login( self::ADMIN );
        parent::tearDown();
    }

    private function login( $userId )
    {
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userId ), $userId, eZUser::NO_SESSION_REGENERATE );
    }

    private function store( $owner, $task, array $extra = array() )
    {
        $row = new expUserNotification( $extra + array( 'owner_id' => $owner,
                                                        'type' => 'test.views',
                                                        'source' => 'alpha',
                                                        'reference' => 'r' . $task,
                                                        'event_key' => 'k' . $task,
                                                        'contentobject_id' => 0,
                                                        'listed' => 1,
                                                        'is_pending' => 1,
                                                        'created' => 1700000000 + $task,
                                                        'data' => json_encode( array( 'task' => $task ) ) ) );
        $row->store();
        return (int)$row->attribute( 'id' );
    }

    private function isPending( $id )
    {
        return (int)expUserNotification::fetch( $id )->attribute( 'is_pending' ) === 1;
    }

    private function module()
    {
        $module = eZModule::exists( 'usernotification' );
        $this->assertInstanceOf( 'eZModule', $module, 'the usernotification module exists' );
        return $module;
    }

    private function post( array $fields )
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = $fields;
    }

    private function token()
    {
        return array( 'ezxform_token' => ezxFormToken::getToken() );
    }

    public function testModuleIsListedAndDeclaresThePolicy()
    {
        $this->assertContains( 'usernotification', eZINI::instance( 'module.ini' )->variable( 'ModuleSettings', 'ModuleList' ) );
        $module = $this->module();
        $this->assertSame( array( 'use' ), array_keys( $module->attribute( 'available_functions' ) ) );
        foreach ( array( 'list', 'open', 'action' ) as $view )
        {
            $views = $module->attribute( 'views' );
            $this->assertArrayHasKey( $view, $views );
            $this->assertSame( array( 'use' ), $views[$view]['functions'] );
            $this->assertSame( 'ezmynavigationpart', $views[$view]['default_navigation_part'] );
        }
    }

    /** Scenario: Open an entry (server part) */
    public function testOpenMarksReadAndRedirectsToTheTypeUrl()
    {
        $id = $this->store( self::ADMIN, 7 );
        $module = $this->module();
        $module->run( 'open', array( $id ) );
        $this->assertSame( eZModule::STATUS_REDIRECT, $module->exitStatus() );
        $this->assertSame( '/task/view/7', $module->redirectURI() );
        $this->assertFalse( $this->isPending( $id ) );
    }

    public function testOpenWithoutALocalUrlRedirectsToTheList()
    {
        $id = $this->store( self::ADMIN, 8, array( 'type' => 'test.external' ) );
        $module = $this->module();
        $module->run( 'open', array( $id ) );
        $this->assertSame( eZModule::STATUS_REDIRECT, $module->exitStatus() );
        $this->assertSame( '/usernotification/list', $module->redirectURI() );
        $this->assertFalse( $this->isPending( $id ) );
    }

    /** Scenario: Deleted content is shown as such (row part): no link, the list instead */
    public function testOpenOfDeletedContentRedirectsToTheList()
    {
        $id = $this->store( self::ADMIN, 9, array( 'contentobject_id' => 999999901 ) );
        $module = $this->module();
        $module->run( 'open', array( $id ) );
        $this->assertSame( '/usernotification/list', $module->redirectURI() );
    }

    public function testOpenOfAForeignOrUnknownIdIsNotFound()
    {
        $foreign = $this->store( self::OTHER, 5 );
        foreach ( array( $foreign, $foreign + 100000, 'abc' ) as $id )
        {
            try
            {
                $this->module()->run( 'open', array( $id ) );
                $this->fail( "open/$id must answer not found" );
            }
            catch ( ezpContentNotFoundException $e )
            {
                $this->addToAssertionCount( 1 );
            }
        }
        $this->assertTrue( $this->isPending( $foreign ), 'the foreign notification stays unread' );
    }

    /** Scenario: No permission (views part) */
    public function testViewsRefuseAUserWithoutThePolicy()
    {
        $id = $this->store( eZUser::anonymousId(), 3 );
        $this->login( eZUser::anonymousId() );
        $this->assertFalse( expUserNotificationFeed::mayUse() );
        $module = $this->module();
        $params = array();
        $this->assertFalse( eZUser::currentUser()->hasAccessToView( $module, 'open', $params ) );

        $this->post( array( 'Action' => 'delete', 'ID' => $id ) + $this->token() );
        foreach ( array( 'open' => array( $id ), 'action' => array(), 'list' => array() ) as $view => $args )
        {
            try
            {
                $this->module()->run( $view, $args );
                $this->fail( "$view must be refused" );
            }
            catch ( ezpAccessDenied $e )
            {
                $this->addToAssertionCount( 1 );
            }
        }
        $this->assertTrue( $this->isPending( $id ), 'nothing changed' );
        $this->assertInstanceOf( 'expUserNotification', expUserNotification::fetch( $id ), 'nothing deleted' );
    }

    /** Scenario: Changing request without form token */
    public function testActionWithoutOrWithAWrongTokenIsRefused()
    {
        $id = $this->store( self::ADMIN, 4 );
        foreach ( array( array(), array( 'ezxform_token' => 'wrong' ) ) as $token )
        {
            $this->post( array( 'Action' => 'delete', 'ID' => $id ) + $token );
            try
            {
                $this->module()->run( 'action', array() );
                $this->fail( 'a request without a valid token must be refused' );
            }
            catch ( ezpAccessDenied $e )
            {
                $this->addToAssertionCount( 1 );
            }
            $this->assertInstanceOf( 'expUserNotification', expUserNotification::fetch( $id ), 'nothing deleted' );
        }
    }

    public function testActionsWithTheTokenChangeOnlyOwnRowsAndRedirectWithTheFilters()
    {
        $a = $this->store( self::ADMIN, 1 );
        $b = $this->store( self::ADMIN, 2 );
        $foreign = $this->store( self::OTHER, 3 );
        $filters = array( 'type' => 'test.views', 'state' => 'unread', 'from' => '2023-01-01', 'to' => 'nonsense', 'offset' => '25' );

        $this->post( array( 'Action' => 'read', 'ID' => $a ) + $filters + $this->token() );
        $module = $this->module();
        $module->run( 'action', array() );
        $this->assertSame( eZModule::STATUS_REDIRECT, $module->exitStatus() );
        $this->assertSame( '/usernotification/list/(type)/test.views/(state)/unread/(from)/2023-01-01/(offset)/25', $module->redirectURI() );
        $this->assertFalse( $this->isPending( $a ) );

        $this->post( array( 'Action' => 'unread', 'ID' => $a ) + $this->token() );
        $module = $this->module();
        $module->run( 'action', array() );
        $this->assertSame( '/usernotification/list', $module->redirectURI() );
        $this->assertTrue( $this->isPending( $a ) );

        $this->post( array( 'Action' => 'delete', 'ID' => $foreign ) + $this->token() );
        $this->module()->run( 'action', array() );
        $this->assertInstanceOf( 'expUserNotification', expUserNotification::fetch( $foreign ), 'a foreign row is not deleted' );

        $this->post( array( 'Action' => 'readall' ) + $this->token() );
        $this->module()->run( 'action', array() );
        $this->assertFalse( $this->isPending( $a ) );
        $this->assertFalse( $this->isPending( $b ) );
        $this->assertTrue( $this->isPending( $foreign ), 'readall leaves other owners alone' );

        $this->post( array( 'Action' => 'delete', 'ID' => $b ) + $this->token() );
        $this->module()->run( 'action', array() );
        $this->assertNull( expUserNotification::fetch( $b ) );
    }

    public function testActionByGetChangesNothing()
    {
        $id = $this->store( self::ADMIN, 6 );
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_POST = array( 'Action' => 'delete', 'ID' => $id ) + $this->token();
        $module = $this->module();
        $module->run( 'action', array() );
        $this->assertSame( '/usernotification/list', $module->redirectURI() );
        $this->assertInstanceOf( 'expUserNotification', expUserNotification::fetch( $id ) );
    }

    /** Scenario: A source's dashboard shows its own notifications */
    public function testFetchGivesTheRowsOfOneSourceNewestFirst()
    {
        $old = $this->store( self::ADMIN, 1 );
        $new = $this->store( self::ADMIN, 2 );
        $this->store( self::ADMIN, 3, array( 'source' => 'beta' ) );
        $this->store( self::OTHER, 4 );

        $rows = eZFunctionHandler::execute( 'usernotification', 'notices', array( 'source' => 'alpha', 'state' => 'unread' ) );
        $this->assertSame( array( $new, $old ), array_column( $rows, 'id' ) );
        $this->assertSame( array( 'id', 'type', 'source', 'reference', 'created', 'read', 'title', 'text', 'url', 'label' ), array_keys( $rows[0] ) );
        $this->assertSame( array( 'id' => $new, 'type' => 'test.views', 'source' => 'alpha', 'reference' => 'r2',
                                  'created' => 1700000002, 'read' => false, 'title' => 'Task 2 waiting',
                                  'text' => 'A task is waiting.', 'url' => '/task/view/2', 'label' => 'Views test' ), $rows[0] );

        $this->assertSame( 3, eZFunctionHandler::execute( 'usernotification', 'unread_count', array() ) );
        $limited = eZFunctionHandler::execute( 'usernotification', 'notices', array( 'limit' => 1 ) );
        $this->assertCount( 1, $limited );
    }

    /** Scenario: Deleted content is shown as such (row part) */
    public function testRowOfDeletedContentHasNoLinkAndSaysSo()
    {
        $this->store( self::ADMIN, 9, array( 'contentobject_id' => 999999901 ) );
        $rows = expUserNotificationFeed::rows( self::ADMIN );
        $this->assertCount( 1, $rows );
        $this->assertSame( '', $rows[0]['url'] );
        $this->assertStringContainsString( ezpI18n::tr( 'kernel/usernotification', 'The content no longer exists.' ), $rows[0]['text'] );
    }

    /** Scenario: No permission (fetch part) */
    public function testFetchIsEmptyWithoutThePolicy()
    {
        $this->store( eZUser::anonymousId(), 1 );
        $this->login( eZUser::anonymousId() );
        $this->assertSame( array(), eZFunctionHandler::execute( 'usernotification', 'notices', array() ) );
        $this->assertSame( 0, eZFunctionHandler::execute( 'usernotification', 'unread_count', array() ) );
    }
}
