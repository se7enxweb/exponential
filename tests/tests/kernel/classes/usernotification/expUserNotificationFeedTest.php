<?php
/**
 * File containing the expUserNotificationFeedTest class.
 *
 * The header feed of the bell (ezjscore usernotification::notices): exactly count, label, items and notices; the latest
 * unread of the current user only, newest first, the limit clamped to 1...20 (default 8); each entry links to the open
 * view, never to the content; the one-time notices come once; without usernotification/use the feed is empty.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationFeedTestType', false ) )
{
    class expUserNotificationFeedTestType extends expUserNotificationBaseType
    {
        function label() { return 'Feed test'; }
        function title( $n, $view ) { return 'Task ' . ( $n->dataArray()['task'] ?? 0 ) . ' waiting'; }
        function text( $n, $view ) { return 'A task is waiting.'; }
        function url( $n, $view ) { return '/content/view/full/' . ( $n->dataArray()['task'] ?? 0 ); }
        function outwardText( array $event ) { return 'Event'; }
    }
}

if ( !class_exists( 'expUserNotificationFeedTestPlainType', false ) )
{
    /** A type whose title is its label, as the workflow types: the entry carries the text instead. */
    class expUserNotificationFeedTestPlainType extends expUserNotificationBaseType
    {
        function label() { return 'Plain test'; }
        function title( $n, $view ) { return 'Plain test'; }
        function text( $n, $view ) { return 'Task ' . ( $n->dataArray()['task'] ?? 0 ) . ' waits on "Home".'; }
        function url( $n, $view ) { return ''; }
        function outwardText( array $event ) { return 'Event'; }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationFeedTest extends ezpDatabaseTestCase
{
    const ADMIN = 14;
    const OTHER = 880413;

    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.feed', 'test.plain' ),
            'Types' => array( 'test.feed' => array( 'Class' => 'expUserNotificationFeedTestType' ),
                              'test.plain' => array( 'Class' => 'expUserNotificationFeedTestPlainType' ) ) ) );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
        eZDB::instance()->query( 'DELETE FROM expusernotif' );
        eZDB::instance()->query( 'DELETE FROM expusernotif_delivery' );
        $this->login( self::ADMIN );
    }

    protected function tearDown(): void
    {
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
                                                        'type' => 'test.feed',
                                                        'source' => 'alpha',
                                                        'reference' => 'r' . $task,
                                                        'event_key' => 'k' . $task,
                                                        'contentobject_id' => 0,
                                                        'listed' => 1,
                                                        'is_pending' => 1,
                                                        'browser_pending' => 0,
                                                        'created' => 1700000000 + $task,
                                                        'data' => json_encode( array( 'task' => $task ) ) ) );
        $row->store();
        return (int)$row->attribute( 'id' );
    }

    private static function openURL( $id )
    {
        $url = '/usernotification/open/' . $id;
        eZURI::transformURI( $url );
        return $url;
    }

    public function testServerFunctionIsRegistered()
    {
        $ini = eZINI::instance( 'ezjscore.ini' );
        $this->assertSame( 'expUserNotificationServerFunctions', $ini->variable( 'ezjscServer_usernotification', 'Class' ) );
        $this->assertContains( 'usernotification', $ini->variable( 'ezjscServer', 'FunctionList' ) );
        $this->assertTrue( is_subclass_of( 'expUserNotificationServerFunctions', 'ezjscServerFunctions' ) );
    }

    /** Scenario: Three unread (feed part) */
    public function testFeedShapeIsExactlyCountLabelItemsAndNotices()
    {
        $first = $this->store( self::ADMIN, 1 );
        $this->store( self::ADMIN, 2 );
        $third = $this->store( self::ADMIN, 3 );
        $this->store( self::ADMIN, 4, array( 'is_pending' => 0 ) );
        $this->store( self::OTHER, 5 );

        $feed = expUserNotificationServerFunctions::notices( array() );
        $this->assertSame( array( 'count', 'label', 'items', 'notices' ), array_keys( $feed ) );
        $this->assertSame( 3, $feed['count'] );
        $this->assertSame( ezpI18n::tr( 'kernel/usernotification', 'Notifications: %count new', null, array( '%count' => 3 ) ), $feed['label'] );
        $this->assertCount( 3, $feed['items'] );
        $this->assertSame( array(), $feed['notices'] );
        $this->assertSame( array( 'text' => 'Task 3 waiting',
                                  'url' => self::openURL( $third ),
                                  'meta' => 'Feed test · ' . eZLocale::instance()->formatShortDate( 1700000003 ) ),
                           $feed['items'][0] );
        $this->assertSame( self::openURL( $first ), $feed['items'][2]['url'], 'newest first' );
        foreach ( $feed['items'] as $item )
            $this->assertSame( array( 'text', 'url', 'meta' ), array_keys( $item ) );
    }

    /** A title that only repeats the type gives way to the text, so the entry does not say the type twice */
    public function testTitleEqualToTheTypeIsReplacedByTheText()
    {
        $this->store( self::ADMIN, 7, array( 'type' => 'test.plain' ) );
        $feed = expUserNotificationServerFunctions::notices( array() );
        $this->assertSame( 'Task 7 waits on "Home".', $feed['items'][0]['text'] );
        $this->assertSame( 'Plain test · ' . eZLocale::instance()->formatShortDate( 1700000007 ), $feed['items'][0]['meta'] );
    }

    public function testNoUnreadGivesThePlainLabel()
    {
        $this->store( self::ADMIN, 1, array( 'is_pending' => 0 ) );
        $feed = expUserNotificationServerFunctions::notices( array() );
        $this->assertSame( 0, $feed['count'] );
        $this->assertSame( ezpI18n::tr( 'kernel/usernotification', 'Notifications' ), $feed['label'] );
        $this->assertSame( array(), $feed['items'] );
    }

    public function testLimitIsClampedToOneToTwentyWithEightAsDefault()
    {
        for ( $task = 1; $task <= 25; $task++ )
            $this->store( self::ADMIN, $task );
        $cases = array( array( array(), 8 ), array( array( '3' ), 3 ), array( array( '0' ), 1 ), array( array( '-4' ), 1 ),
                        array( array( '50' ), 20 ), array( array( 'abc' ), 8 ), array( array( array( 2 ) ), 8 ) );
        foreach ( $cases as $case )
        {
            list( $args, $expected ) = $case;
            $feed = expUserNotificationServerFunctions::notices( $args );
            $this->assertCount( $expected, $feed['items'], var_export( $args, true ) );
            $this->assertSame( 25, $feed['count'], 'the count is never limited' );
            $this->assertSame( 'Task 25 waiting', $feed['items'][0]['text'] );
        }
    }

    /** Scenario: Notice shown once (feed part) */
    public function testNoticesAreReturnedOnce()
    {
        $this->store( self::ADMIN, 1, array( 'browser_pending' => 1 ) );
        $this->store( self::ADMIN, 2, array( 'browser_pending' => 1, 'contentobject_id' => 999999902 ) );
        $this->store( self::OTHER, 3, array( 'browser_pending' => 1 ) );

        $feed = expUserNotificationServerFunctions::notices( array() );
        $this->assertCount( 2, $feed['notices'] );
        $this->assertSame( 'Task 1 waiting', $feed['notices'][0]['text'] );
        foreach ( $feed['notices'] as $notice )
            $this->assertSame( array( 'text', 'url' ), array_keys( $notice ) );

        $again = expUserNotificationServerFunctions::notices( array() );
        $this->assertSame( array(), $again['notices'] );
        $rows = eZDB::instance()->arrayQuery( 'SELECT browser_pending FROM expusernotif WHERE owner_id = ' . self::OTHER );
        $this->assertSame( 1, (int)$rows[0]['browser_pending'], 'another user\'s notice stays' );
    }

    /** Scenario: Deleted content is shown as such (feed part) */
    public function testEntryOfDeletedContentHasNoContentLink()
    {
        $id = $this->store( self::ADMIN, 9, array( 'contentobject_id' => 999999901, 'browser_pending' => 1 ) );
        $feed = expUserNotificationServerFunctions::notices( array() );
        $this->assertSame( self::openURL( $id ), $feed['items'][0]['url'] );
        $this->assertStringNotContainsString( '/content/view/full/', json_encode( $feed ) );
        $this->assertSame( 'Task 9 waiting ' . ezpI18n::tr( 'kernel/usernotification', 'The content no longer exists.' ), $feed['items'][0]['text'] );
        $this->assertSame( '', $feed['notices'][0]['url'] );
    }

    /** Scenario: No permission (feed part) */
    public function testFeedIsEmptyWithoutThePolicyAndTakesNoNotices()
    {
        $anonymous = eZUser::anonymousId();
        $this->store( $anonymous, 1, array( 'browser_pending' => 1 ) );
        $this->login( $anonymous );
        $this->assertSame( array( 'count' => 0, 'label' => ezpI18n::tr( 'kernel/usernotification', 'Notifications' ), 'items' => array(), 'notices' => array() ),
                           expUserNotificationServerFunctions::notices( array( '20' ) ) );
        $rows = eZDB::instance()->arrayQuery( 'SELECT browser_pending FROM expusernotif WHERE owner_id = ' . (int)$anonymous );
        $this->assertSame( 1, (int)$rows[0]['browser_pending'], 'the notice is not taken' );
    }

    public function testFeedIsNeverCachedByThePacker()
    {
        $this->assertSame( -1, expUserNotificationServerFunctions::getCacheTime( 'notices' ) );
    }
}
