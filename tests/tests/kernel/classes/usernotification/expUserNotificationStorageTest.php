<?php
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * File containing the expUserNotificationStorageTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationStorageTest extends ezpDatabaseTestCase
{
    private function store( $ownerID, $data = array() )
    {
        $row = new expUserNotification( array( 'owner_id' => $ownerID,
                                               'type' => 'workflow.task_assigned',
                                               'source' => 'expworkflow',
                                               'reference' => 'instance:42',
                                               'event_key' => 'k1',
                                               'contentobject_id' => 7,
                                               'listed' => 1,
                                               'is_pending' => 1,
                                               'created' => 1700000000,
                                               'data' => json_encode( $data, JSON_UNESCAPED_UNICODE ) ) );
        $row->store();
        return $row;
    }

    public function testNotificationRoundTrip()
    {
        $row = $this->store( 501 );
        $id = (int)$row->attribute( 'id' );
        $this->assertGreaterThan( 0, $id );

        $back = expUserNotification::fetch( $id );
        $this->assertInstanceOf( 'expUserNotification', $back );
        $this->assertSame( 501, (int)$back->attribute( 'owner_id' ) );
        $this->assertSame( 'workflow.task_assigned', $back->attribute( 'type' ) );
        $this->assertSame( 'instance:42', $back->attribute( 'reference' ) );
        $this->assertSame( 7, (int)$back->attribute( 'contentobject_id' ) );
        $this->assertSame( 1, (int)$back->attribute( 'is_pending' ) );
        $this->assertSame( 0, (int)$back->attribute( 'read_at' ) );
        $this->assertSame( 0, (int)$back->attribute( 'browser_pending' ) );
        $this->assertNull( expUserNotification::fetch( $id + 100000 ) );
    }

    public function testDataRoundTripKeepsUnicodeAndNesting()
    {
        $data = array( 'ids' => array( 1, 2, 3 ), 'label' => "Gr\u{00FC}\u{00DF}e \u{4E2D}\u{6587} \u{1F600}",
                       'nested' => array( 'stage' => array( 'from' => 4, 'to' => 5 ) ) );
        $row = $this->store( 502, $data );
        $back = expUserNotification::fetch( $row->attribute( 'id' ) );
        $this->assertSame( $data, $back->dataArray() );
    }

    public function testEmptyDataDecodesToEmptyArray()
    {
        $row = $this->store( 503 );
        $row->setAttribute( 'data', '' );
        $row->store();
        $this->assertSame( array(), expUserNotification::fetch( $row->attribute( 'id' ) )->dataArray() );
    }

    public function testDeliveryRoundTrip()
    {
        $notification = $this->store( 504 );
        $payload = array( 'text' => "Neue Aufgabe \u{00E4}", 'refs' => array( 'a' => array( 1 ) ) );
        $delivery = new expUserNotificationDelivery( array( 'notification_id' => $notification->attribute( 'id' ),
                                                            'channel' => 'chat',
                                                            'transport' => 'slack',
                                                            'type' => 'workflow.task_assigned',
                                                            'source' => 'expworkflow',
                                                            'reference' => 'instance:42',
                                                            'siteaccess' => 'lernapp_admin',
                                                            'payload' => json_encode( $payload, JSON_UNESCAPED_UNICODE ),
                                                            'state' => 'pending',
                                                            'created' => 1700000000,
                                                            'modified' => 1700000000 ) );
        $delivery->store();
        $back = expUserNotificationDelivery::fetch( $delivery->attribute( 'id' ) );
        $this->assertInstanceOf( 'expUserNotificationDelivery', $back );
        $this->assertSame( 'chat', $back->attribute( 'channel' ) );
        $this->assertSame( 'pending', $back->attribute( 'state' ) );
        $this->assertSame( '', $back->attribute( 'reason' ) );
        $this->assertSame( 0, (int)$back->attribute( 'attempts' ) );
        $this->assertSame( $payload, $back->payloadArray() );

        $list = expUserNotificationDelivery::fetchListForNotification( $notification->attribute( 'id' ) );
        $this->assertCount( 1, $list );
    }

    public function testNotificationBelongsToOneOwner()
    {
        $a1 = $this->store( 601 );
        $a2 = $this->store( 601 );
        $b1 = $this->store( 602 );

        $ids = array_map( function ( $r ) { return (int)$r->attribute( 'id' ); }, expUserNotification::fetchListForOwner( 601 ) );
        $this->assertSame( array( (int)$a1->attribute( 'id' ), (int)$a2->attribute( 'id' ) ), $ids );
        $this->assertNotContains( (int)$b1->attribute( 'id' ), $ids );

        $other = expUserNotification::fetchListForOwner( 602 );
        $this->assertCount( 1, $other );
        $this->assertSame( 602, (int)$other[0]->attribute( 'owner_id' ) );
        $this->assertSame( array(), expUserNotification::fetchListForOwner( 999 ) );
    }
}
