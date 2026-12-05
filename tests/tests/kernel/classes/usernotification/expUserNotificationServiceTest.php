<?php
/**
 * File containing the expUserNotificationServiceTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationServiceTestType', false ) )
{
    class expUserNotificationServiceTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Title"; }
        function text( $n, $view ) { return "Text"; }
        function url( $n, $view ) { return null; }
        function outwardText( array $event ) { return "Event"; }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationServiceTest extends ezpDatabaseTestCase
{
    /** @var int */
    private $now;
    /** @var expUserNotificationService */
    private $service;

    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.thing', 'test.other' ),
            'Types' => array( 'test.thing' => array( 'Class' => 'expUserNotificationServiceTestType' ),
                              'test.other' => array( 'Class' => 'expUserNotificationServiceTestType' ) ) ) );
        $this->now = 1700000000;
        $test = $this;
        $this->service = new expUserNotificationService( function () use ( $test ) { return $test->tick(); } );
        expUserNotificationService::setInstanceForTest( $this->service );
    }

    protected function tearDown(): void
    {
        expUserNotificationService::resetInstance();
        expUserNotificationTypeRegistry::reset();
        parent::tearDown();
    }

    /** Each call of the clock is one second later. */
    public function tick()
    {
        return $this->now++;
    }

    private function notify( $user, $type = 'test.thing', array $options = array() )
    {
        return expUserNotificationService::notify( $type, array( $user ), array( 'n' => 1 ), $options + array( 'actorId' => 0, 'source' => 'test' ) );
    }

    public function testNewNotificationIsUnread()
    {
        $before = expUserNotificationService::pendingCount( 701 );
        $result = $this->notify( 701 );
        $this->assertCount( 1, $result->storedIds() );
        $this->assertSame( 0, $result->queued() );
        $this->assertFalse( $result->isEmpty() );
        $this->assertSame( $before + 1, expUserNotificationService::pendingCount( 701 ) );

        $row = expUserNotificationService::get( 701, $result->storedIds()[0] );
        $this->assertSame( 1, (int)$row->attribute( 'is_pending' ) );
        $this->assertSame( 1, (int)$row->attribute( 'listed' ) );
        $this->assertSame( 0, (int)$row->attribute( 'read_at' ) );
        $this->assertSame( 0, (int)$row->attribute( 'browser_pending' ) );
        $this->assertSame( array( 'n' => 1 ), $row->dataArray() );
        $this->assertGreaterThan( 0, (int)$row->attribute( 'created' ) );
    }

    public function testAnotherUsersNotificationIsRefused()
    {
        $id = $this->notify( 702 )->storedIds()[0];
        $this->assertNull( expUserNotificationService::get( 703, $id ) );
        $this->assertFalse( expUserNotificationService::markRead( 703, $id ) );
        $this->assertFalse( expUserNotificationService::markUnread( 703, $id ) );
        $this->assertFalse( expUserNotificationService::delete( 703, $id ) );
        $row = expUserNotificationService::get( 702, $id );
        $this->assertNotNull( $row );
        $this->assertSame( 1, (int)$row->attribute( 'is_pending' ) );
        $this->assertSame( 0, expUserNotificationService::markAllRead( 703 ) );
        $this->assertSame( 1, expUserNotificationService::pendingCount( 702 ) );
    }

    public function testRetriedJobStoresOncePerEventKey()
    {
        $first = $this->notify( 704, 'test.thing', array( 'eventKey' => 'run:1' ) );
        $second = $this->notify( 704, 'test.thing', array( 'eventKey' => 'run:1' ) );
        $third = $this->notify( 704, 'test.thing', array( 'eventKey' => 'run:2' ) );
        $this->assertCount( 1, $first->storedIds() );
        $this->assertSame( array(), $second->storedIds() );
        $this->assertSame( 'duplicate', $second->skipped()[0]['reason'] );
        $this->assertCount( 1, $third->storedIds() );
        $this->assertSame( 2, expUserNotificationService::count( 704 ) );
    }

    public function testActorIsExcludedUnlessAsked()
    {
        $result = expUserNotificationService::notify( 'test.thing', array( 705, 706 ), array(), array( 'actorId' => 705 ) );
        $this->assertCount( 1, $result->storedIds() );
        $this->assertSame( 'actor', $result->skipped()[0]['reason'] );
        $this->assertSame( 0, expUserNotificationService::count( 705 ) );
        $this->assertSame( 1, expUserNotificationService::count( 706 ) );

        $result = expUserNotificationService::notify( 'test.thing', array( 705, 706 ), array(), array( 'actorId' => 705, 'notifyActor' => true ) );
        $this->assertCount( 2, $result->storedIds() );
        $this->assertSame( 1, expUserNotificationService::count( 705 ) );
    }

    public function testMarkAllReadAndWithTypeFilter()
    {
        for ( $i = 0; $i < 3; $i++ )
            $this->notify( 707, 'test.thing' );
        for ( $i = 0; $i < 2; $i++ )
            $this->notify( 707, 'test.other' );
        $this->assertSame( 5, expUserNotificationService::pendingCount( 707 ) );
        $this->assertSame( 2, expUserNotificationService::markAllRead( 707, array( 'type' => 'test.other' ) ) );
        $this->assertSame( 3, expUserNotificationService::pendingCount( 707 ) );
        $this->assertSame( 3, expUserNotificationService::markAllRead( 707 ) );
        $this->assertSame( 0, expUserNotificationService::pendingCount( 707 ) );
        $this->assertSame( 0, expUserNotificationService::markAllRead( 707 ) );
        $this->assertSame( 5, expUserNotificationService::count( 707 ) );
    }

    public function testMarkUnreadAgain()
    {
        $id = $this->notify( 708 )->storedIds()[0];
        $this->assertTrue( expUserNotificationService::markRead( 708, $id ) );
        $row = expUserNotificationService::get( 708, $id );
        $this->assertSame( 0, (int)$row->attribute( 'is_pending' ) );
        $this->assertGreaterThan( 0, (int)$row->attribute( 'read_at' ) );
        $this->assertSame( 0, expUserNotificationService::pendingCount( 708 ) );
        $this->assertFalse( expUserNotificationService::markRead( 708, $id ), 'already read: nothing changed' );

        $this->assertTrue( expUserNotificationService::markUnread( 708, $id ) );
        $row = expUserNotificationService::get( 708, $id );
        $this->assertSame( 1, (int)$row->attribute( 'is_pending' ) );
        $this->assertSame( 0, (int)$row->attribute( 'read_at' ) );
        $this->assertSame( 1, expUserNotificationService::pendingCount( 708 ) );
    }

    public function testOnlyUnreadOfOneType()
    {
        $ids = array();
        for ( $i = 0; $i < 4; $i++ )
            $ids[] = $this->notify( 709, 'test.thing' )->storedIds()[0];
        $other = $this->notify( 709, 'test.other' )->storedIds()[0];
        expUserNotificationService::markRead( 709, $ids[1] );
        $this->notify( 710, 'test.thing' );

        $filter = array( 'type' => 'test.thing', 'state' => 'unread' );
        $found = expUserNotificationService::find( 709, $filter, 0, 10 );
        $got = array_map( function ( $r ) { return (int)$r->attribute( 'id' ); }, $found );
        $this->assertSame( array( $ids[3], $ids[2], $ids[0] ), $got );
        $this->assertSame( 3, expUserNotificationService::count( 709, $filter ) );

        $page = expUserNotificationService::find( 709, $filter, 1, 1 );
        $this->assertCount( 1, $page );
        $this->assertSame( $ids[2], (int)$page[0]->attribute( 'id' ) );

        $read = expUserNotificationService::find( 709, array( 'state' => 'read' ) );
        $this->assertCount( 1, $read );
        $this->assertSame( 5, expUserNotificationService::count( 709, array( 'state' => 'all' ) ) );
        $this->assertSame( 1, expUserNotificationService::count( 709, array( 'type' => 'test.other' ) ) );
        $this->assertSame( 5, count( expUserNotificationService::find( 709 ) ) );
        $this->assertSame( 5, expUserNotificationService::count( 709, array( 'source' => 'test' ) ) );
        $this->assertSame( 0, expUserNotificationService::count( 709, array( 'source' => 'nothing' ) ) );

        $created = (int)expUserNotificationService::get( 709, $ids[1] )->attribute( 'created' );
        $this->assertSame( 2, expUserNotificationService::count( 709, array( 'from' => $created, 'to' => $created + 1 ) ) );
        $this->assertSame( 1, expUserNotificationService::count( 709, array( 'from' => $created, 'to' => $created ) ) );
        $this->assertSame( 0, expUserNotificationService::count( 709, array( 'from' => $created + 1000 ) ) );
        $this->assertNotSame( 0, $other );
    }

    public function testUnknownTypeIsRefusedWithoutException()
    {
        $result = expUserNotificationService::notify( 'nobody.knows', array( 711 ) );
        $this->assertTrue( $result->isEmpty() );
        $this->assertSame( 'unknown_type', $result->skipped()[0]['reason'] );
        $this->assertSame( 0, expUserNotificationService::count( 711 ) );
    }

    public function testGarbageRecipientsAreSwallowed()
    {
        $result = expUserNotificationService::notify( 'test.thing', array( 'x', -3, 0, null, array(), 712, '712' ), array(), array( 'actorId' => 0 ) );
        $this->assertCount( 1, $result->storedIds() );
        $this->assertSame( 1, expUserNotificationService::count( 712 ) );
        $invalid = array_filter( $result->skipped(), function ( $s ) { return $s['reason'] === 'invalid_recipient'; } );
        $this->assertCount( 5, $invalid );
    }

    public function testDeleteRemovesRowAndDeliveries()
    {
        $id = $this->notify( 713 )->storedIds()[0];
        $delivery = new expUserNotificationDelivery( array( 'notification_id' => $id, 'channel' => 'email', 'state' => 'pending', 'created' => 1, 'modified' => 1 ) );
        $delivery->store();
        $keep = $this->notify( 713 )->storedIds()[0];
        $this->assertTrue( expUserNotificationService::delete( 713, $id ) );
        $this->assertNull( expUserNotificationService::get( 713, $id ) );
        $this->assertSame( array(), expUserNotificationDelivery::fetchListForNotification( $id ) );
        $this->assertNotNull( expUserNotificationService::get( 713, $keep ) );
        $this->assertFalse( expUserNotificationService::delete( 713, $id ) );
    }

    public function testOwnerFilterOnCountAndFind()
    {
        $this->notify( 714 );
        $this->notify( 715 );
        $this->notify( 715 );
        $this->assertSame( 1, expUserNotificationService::count( 714 ) );
        $this->assertSame( 2, expUserNotificationService::count( 715 ) );
        $this->assertSame( 0, expUserNotificationService::count( 716 ) );
        foreach ( expUserNotificationService::find( 715 ) as $row )
            $this->assertSame( 715, (int)$row->attribute( 'owner_id' ) );
    }

    public function testUnlistedRowsAreNotShown()
    {
        $id = $this->notify( 717 )->storedIds()[0];
        $row = expUserNotification::fetch( $id );
        $row->setAttribute( 'listed', 0 );
        $row->store();
        $this->assertSame( 0, expUserNotificationService::count( 717 ) );
        $this->assertSame( 0, expUserNotificationService::pendingCount( 717 ) );
    }

    public function testForeignDeleteLeavesDeliveries()
    {
        $id = $this->notify( 720 )->storedIds()[0];
        $delivery = new expUserNotificationDelivery( array( 'notification_id' => $id, 'channel' => 'email', 'state' => 'pending', 'created' => 1, 'modified' => 1 ) );
        $delivery->store();
        $this->assertFalse( expUserNotificationService::delete( 721, $id ) );
        $this->assertCount( 1, expUserNotificationDelivery::fetchListForNotification( $id ) );
        $this->assertTrue( expUserNotificationService::delete( 720, $id ) );
        $this->assertSame( array(), expUserNotificationDelivery::fetchListForNotification( $id ) );
    }

    public function testMarkAllReadLeavesOtherOwnersAlone()
    {
        $this->notify( 722 );
        $this->notify( 723 );
        $this->assertSame( 1, expUserNotificationService::markAllRead( 722 ) );
        $this->assertSame( 1, expUserNotificationService::pendingCount( 723 ) );
    }

    public function testMarkAllReadWithSourceFilter()
    {
        $this->notify( 724, 'test.thing', array( 'source' => 'alpha' ) );
        $this->notify( 724, 'test.thing', array( 'source' => 'beta' ) );
        $this->assertSame( 1, expUserNotificationService::markAllRead( 724, array( 'source' => 'alpha' ) ) );
        $this->assertSame( 1, expUserNotificationService::pendingCount( 724 ) );
        $this->assertSame( 1, expUserNotificationService::count( 724, array( 'source' => 'beta', 'state' => 'unread' ) ) );
    }

    public function testSameEventKeyForOtherOwnerOrTypeIsStored()
    {
        $this->assertCount( 1, $this->notify( 725, 'test.thing', array( 'eventKey' => 'k' ) )->storedIds() );
        $this->assertCount( 1, $this->notify( 726, 'test.thing', array( 'eventKey' => 'k' ) )->storedIds() );
        $this->assertCount( 1, $this->notify( 725, 'test.other', array( 'eventKey' => 'k' ) )->storedIds() );
        $this->assertSame( 2, expUserNotificationService::count( 725 ) );
    }

    public function testDefaultActorIsTheCurrentUserAndExcluded()
    {
        $current = (int)eZUser::currentUserID();
        $this->assertGreaterThan( 0, $current );
        $result = expUserNotificationService::notify( 'test.thing', array( $current, 727 ) );
        $this->assertCount( 1, $result->storedIds() );
        $this->assertSame( 0, expUserNotificationService::count( $current ) );
        $this->assertSame( 1, expUserNotificationService::count( 727 ) );
    }

    public function testLongEventKeyDedupesAndLongReferenceIsStored()
    {
        $key = str_repeat( 'k', 200 );
        $reference = str_repeat( 'r', 300 );
        $first = $this->notify( 728, 'test.thing', array( 'eventKey' => $key, 'reference' => $reference, 'source' => str_repeat( 's', 80 ) ) );
        $second = $this->notify( 728, 'test.thing', array( 'eventKey' => $key, 'reference' => $reference ) );
        $this->assertCount( 1, $first->storedIds() );
        $this->assertSame( 'duplicate', $second->skipped()[0]['reason'] );
        $row = expUserNotificationService::get( 728, $first->storedIds()[0] );
        $this->assertSame( 100, strlen( $row->attribute( 'reference' ) ) );
        $this->assertSame( 50, strlen( $row->attribute( 'source' ) ) );
        $this->assertSame( md5( $key ), $row->attribute( 'event_key' ) );
    }

    public function testMarkReadChangesOnlyReadState()
    {
        $id = $this->notify( 729, 'test.thing', array( 'eventKey' => 'z', 'reference' => 'ref' ) )->storedIds()[0];
        expUserNotificationService::markRead( 729, $id );
        $row = expUserNotificationService::get( 729, $id );
        $this->assertSame( 'z', $row->attribute( 'event_key' ) );
        $this->assertSame( 'ref', $row->attribute( 'reference' ) );
        $this->assertSame( array( 'n' => 1 ), $row->dataArray() );
    }
}
