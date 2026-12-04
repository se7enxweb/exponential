<?php
/**
 * File containing the expUserNotificationCleanupTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationCleanupTestType', false ) )
{
    class expUserNotificationCleanupTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Title"; }
        function text( $n, $view ) { return "Text"; }
        function url( $n, $view ) { return null; }
        function outwardText( array $event ) { return "Event"; }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationCleanupTest extends ezpDatabaseTestCase
{
    const DAY = 86400;

    /** @var int */
    private $now;
    /** @var expUserNotificationService */
    private $service;

    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.thing' ),
            'Types' => array( 'test.thing' => array( 'Class' => 'expUserNotificationCleanupTestType' ) ) ) );
        $this->now = 1800000000;
        $test = $this;
        $this->service = new expUserNotificationService( function () use ( $test ) { return $test->now; } );
        expUserNotificationService::setInstanceForTest( $this->service );
        $db = eZDB::instance();
        $db->query( 'DELETE FROM expusernotif_delivery' );
        $db->query( 'DELETE FROM expusernotif' );
    }

    protected function tearDown(): void
    {
        expUserNotificationService::resetInstance();
        expUserNotificationTypeRegistry::reset();
        parent::tearDown();
    }

    /** Stores a notification created $ageDays days ago; returns its id. */
    private function add( $user, $ageDays, $read )
    {
        $at = $this->now;
        $this->now = $at - $ageDays * self::DAY;
        $id = expUserNotificationService::notify( 'test.thing', array( $user ), array(), array( 'actorId' => 0, 'source' => 'test' ) )->storedIds()[0];
        $this->now = $at;
        if ( $read )
            eZDB::instance()->query( 'UPDATE expusernotif SET is_pending = 0, read_at = ' . $this->now . ' WHERE id = ' . (int)$id );
        return (int)$id;
    }

    private function delivery( $id, $state, $ageDays )
    {
        $created = $this->now - $ageDays * self::DAY;
        $delivery = new expUserNotificationDelivery( array( 'notification_id' => $id, 'channel' => 'email', 'state' => $state, 'created' => $created, 'modified' => $created ) );
        $delivery->store();
    }

    private function exists( $id )
    {
        return count( eZDB::instance()->arrayQuery( 'SELECT id FROM expusernotif WHERE id = ' . (int)$id ) ) === 1;
    }

    private function deliveryCount( $id )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS cnt FROM expusernotif_delivery WHERE notification_id = ' . (int)$id );
        return (int)$rows[0]['cnt'];
    }

    public function testReadOlderThanReadDaysIsDeletedUnreadStays()
    {
        $oldRead = $this->add( 801, 100, true );
        $oldUnread = $this->add( 801, 100, false );
        $newRead = $this->add( 801, 10, true );
        $result = expUserNotificationService::cleanup( 90, 0 );
        $this->assertSame( 1, $result['notifications'] );
        $this->assertFalse( $this->exists( $oldRead ) );
        $this->assertTrue( $this->exists( $oldUnread ) );
        $this->assertTrue( $this->exists( $newRead ) );
    }

    public function testAnythingOlderThanAllDaysIsDeletedEvenUnread()
    {
        $veryOldUnread = $this->add( 802, 400, false );
        $oldUnread = $this->add( 802, 200, false );
        $newUnread = $this->add( 802, 1, false );
        $result = expUserNotificationService::cleanup( 0, 365 );
        $this->assertSame( 1, $result['notifications'] );
        $this->assertFalse( $this->exists( $veryOldUnread ) );
        $this->assertTrue( $this->exists( $oldUnread ) );
        $this->assertTrue( $this->exists( $newUnread ) );
    }

    public function testDeliveryRowsOfDeletedNotificationsAreGone()
    {
        $old = $this->add( 803, 400, false );
        $kept = $this->add( 803, 1, false );
        $this->delivery( $old, 'pending', 1 );
        $this->delivery( $old, 'sent', 1 );
        $this->delivery( $kept, 'pending', 1 );
        $result = expUserNotificationService::cleanup( 90, 365 );
        $this->assertSame( 1, $result['notifications'] );
        $this->assertSame( 2, $result['deliveries'] );
        $this->assertSame( 0, $this->deliveryCount( $old ) );
        $this->assertSame( 1, $this->deliveryCount( $kept ) );
    }

    public function testOldFinishedDeliveryRowsAreDeletedButPendingStays()
    {
        $id = $this->add( 804, 1, false );
        $this->delivery( $id, 'sent', 40 );
        $this->delivery( $id, 'skipped', 40 );
        $this->delivery( $id, 'failed', 40 );
        $this->delivery( $id, 'pending', 40 );
        $this->delivery( $id, 'sent', 5 );
        $result = expUserNotificationService::cleanup( 90, 365 );
        $this->assertSame( 0, $result['notifications'] );
        $this->assertSame( 3, $result['deliveries'] );
        $this->assertSame( 2, $this->deliveryCount( $id ) );
        $this->assertTrue( $this->exists( $id ) );
    }

    public function testZeroKeepsForGood()
    {
        $oldRead = $this->add( 805, 1000, true );
        $oldUnread = $this->add( 805, 1000, false );
        $this->delivery( $oldRead, 'sent', 1000 );
        $result = expUserNotificationService::cleanup( 0, 0, false, 0 );
        $this->assertSame( array( 'notifications' => 0, 'deliveries' => 0 ), $result );
        $this->assertTrue( $this->exists( $oldRead ) );
        $this->assertTrue( $this->exists( $oldUnread ) );
        $this->assertSame( 1, $this->deliveryCount( $oldRead ) );
    }

    public function testDryRunDeletesNothingAndReportsTheCounts()
    {
        $oldRead = $this->add( 806, 100, true );
        $kept = $this->add( 806, 1, false );
        $this->delivery( $oldRead, 'sent', 100 );
        $this->delivery( $kept, 'failed', 50 );
        $dry = expUserNotificationService::cleanup( 90, 365, true );
        $this->assertSame( array( 'notifications' => 1, 'deliveries' => 2 ), $dry );
        $this->assertTrue( $this->exists( $oldRead ) );
        $this->assertSame( 1, $this->deliveryCount( $oldRead ) );
        $this->assertSame( 1, $this->deliveryCount( $kept ) );

        $real = expUserNotificationService::cleanup( 90, 365 );
        $this->assertSame( $dry, $real );
        $this->assertFalse( $this->exists( $oldRead ) );
        $this->assertSame( 0, $this->deliveryCount( $kept ) );
    }
}
