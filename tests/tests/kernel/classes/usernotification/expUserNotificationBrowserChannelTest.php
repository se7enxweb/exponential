<?php
/**
 * File containing the expUserNotificationBrowserChannelTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationBrowserChannelTestType', false ) )
{
    class expUserNotificationBrowserChannelTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Task " . ( $n->dataArray()['task'] ?? 0 ) . " waiting"; }
        function text( $n, $view ) { return "A task is waiting."; }
        function url( $n, $view ) { return '/task/view/' . ( $n->dataArray()['task'] ?? 0 ); }
        function outwardText( array $event ) { return "Event"; }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationBrowserChannelTest extends ezpDatabaseTestCase
{
    const USER_ID = 880011;
    const OTHER_ID = 880012;

    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.browser' ),
            'Types' => array( 'test.browser' => array( 'Class' => 'expUserNotificationBrowserChannelTestType' ) ) ) );
        expUserNotificationService::setInstanceForTest( new expUserNotificationService() );
        eZDB::instance()->query( 'DELETE FROM expusernotif' );
        eZDB::instance()->query( 'DELETE FROM expusernotif_delivery' );
    }

    protected function tearDown(): void
    {
        expUserNotificationSubscriptions::setSettingsForTest( null );
        expUserNotificationService::resetInstance();
        expUserNotificationTypeRegistry::reset();
        parent::tearDown();
    }

    private function notify( $task, $users = null, $eventKey = '' )
    {
        return expUserNotificationService::notify( 'test.browser', $users ?? array( self::USER_ID ), array( 'task' => $task ),
                                                   array( 'actorId' => 0, 'source' => 'test', 'reference' => 'r' . $task, 'eventKey' => $eventKey ) );
    }

    private function rows( $userId )
    {
        return expUserNotification::fetchListForOwner( $userId );
    }

    public function testChannelIsRegistered()
    {
        $this->assertContains( 'browser', expUserNotificationChannelRegistry::names() );
        $this->assertTrue( expUserNotificationChannelRegistry::availability( 'browser' )['available'] );
    }

    public function testNoticeIsShownOnceAcrossTwoPageLoads()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;browser' ) );
        $this->notify( 7 );
        $first = expUserNotificationService::takeBrowserNotices( self::USER_ID );
        $this->assertSame( array( array( 'text' => 'Task 7 waiting', 'url' => '/task/view/7' ) ), $first );
        $this->assertSame( array(), expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
        // the notification itself stays in the list, unread
        $rows = $this->rows( self::USER_ID );
        $this->assertCount( 1, $rows );
        $this->assertSame( 1, (int)$rows[0]->attribute( 'listed' ) );
        $this->assertSame( 1, (int)$rows[0]->attribute( 'is_pending' ) );
        $this->assertSame( 0, (int)$rows[0]->attribute( 'browser_pending' ) );
    }

    public function testBrowserOnlyStoresAnUnlistedRow()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'browser' ) );
        $this->notify( 8 );
        $this->assertSame( 0, expUserNotificationService::count( self::USER_ID ) );
        $this->assertSame( 0, expUserNotificationService::pendingCount( self::USER_ID ) );
        $this->assertSame( array(), expUserNotificationService::find( self::USER_ID ) );
        $this->assertCount( 1, $this->rows( self::USER_ID ) );
        $this->assertSame( 1, count( expUserNotificationService::takeBrowserNotices( self::USER_ID ) ) );
        $this->assertSame( array(), expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
    }

    public function testBrowserListedBeforeSystemStillFlagsTheStoredRow()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'browser;system' ) );
        $this->notify( 9 );
        $this->assertCount( 1, $this->rows( self::USER_ID ) );
        $this->assertSame( 1, expUserNotificationService::count( self::USER_ID ) );
        $this->assertCount( 1, expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
    }

    public function testNoticesAreLimitedAndTheRestFollows()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'browser' ) );
        for ( $i = 1; $i <= 5; $i++ )
            $this->notify( $i );
        $first = expUserNotificationService::takeBrowserNotices( self::USER_ID );
        $this->assertCount( 3, $first );
        $this->assertSame( 'Task 1 waiting', $first[0]['text'] );
        $second = expUserNotificationService::takeBrowserNotices( self::USER_ID );
        $this->assertSame( array( 'Task 4 waiting', 'Task 5 waiting' ), array_column( $second, 'text' ) );
        $this->assertSame( array(), expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
    }

    public function testNoticesBelongToTheirRecipientOnly()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;browser' ) );
        $this->notify( 3, array( self::USER_ID, self::OTHER_ID ) );
        $this->assertCount( 1, expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
        $this->assertCount( 1, expUserNotificationService::takeBrowserNotices( self::OTHER_ID ) );
    }

    public function testDuplicateEventKeyIsNotAnnouncedTwice()
    {
        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'system;browser' ) );
        $this->notify( 4, null, 'ev-1' );
        $this->assertCount( 1, expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
        $this->notify( 4, null, 'ev-1' );
        $this->assertSame( array(), expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
        $this->assertCount( 1, $this->rows( self::USER_ID ) );

        expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'browser' ) );
        $this->notify( 5, null, 'ev-2' );
        $this->notify( 5, null, 'ev-2' );
        $this->assertCount( 1, expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
    }

    public function testUnknownTypeShowsTheFallbackTitleAndOtherOwnersAreUntouched()
    {
        $db = eZDB::instance();
        foreach ( array( self::USER_ID, self::OTHER_ID ) as $owner )
            $db->query( "INSERT INTO expusernotif ( owner_id, type, source, reference, event_key, contentobject_id, listed, is_pending, browser_pending, created, read_at, data ) VALUES ( "
                        . $owner . ", 'gone.type', 's', 'r', '', 0, 0, 0, 1, 1, 1, '{}' )" );
        $notices = expUserNotificationService::takeBrowserNotices( self::USER_ID );
        $this->assertSame( array( ezpI18n::tr( 'kernel/usernotification', 'Unknown notification' ) ), array_column( $notices, 'text' ) );
        $rows = $db->arrayQuery( 'SELECT browser_pending FROM expusernotif WHERE owner_id = ' . self::OTHER_ID );
        $this->assertSame( 1, (int)$rows[0]['browser_pending'] );
    }

    public function testNoticeLimitComesFromTheIni()
    {
        $ini = eZINI::instance( 'usernotification.ini' );
        $had = $ini->hasVariable( 'Bell', 'NoticeLimit' ) ? $ini->variable( 'Bell', 'NoticeLimit' ) : null;
        try
        {
            expUserNotificationSubscriptions::setSettingsForTest( array( '*' => 'browser' ) );
            $this->notify( 1 );
            $this->notify( 2 );
            $ini->setVariable( 'Bell', 'NoticeLimit', '0' );
            $this->assertSame( array(), expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
            $ini->setVariable( 'Bell', 'NoticeLimit', '1' );
            $this->assertCount( 1, expUserNotificationService::takeBrowserNotices( self::USER_ID ) );
        }
        finally
        {
            $ini->setVariable( 'Bell', 'NoticeLimit', $had === null ? '3' : $had );
        }
    }
}
