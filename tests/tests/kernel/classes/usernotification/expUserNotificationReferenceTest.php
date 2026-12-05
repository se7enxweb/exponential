<?php
/**
 * File containing the expUserNotificationReferenceTest class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

if ( !class_exists( 'expUserNotificationReferenceTestType', false ) )
{
    class expUserNotificationReferenceTestType extends expUserNotificationBaseType
    {
        function label() { return "Test"; }
        function title( $n, $view ) { return "Title"; }
        function text( $n, $view ) { return "Text"; }
        function url( $n, $view ) { return null; }
        function outwardText( array $event ) { return "Event"; }
    }
}

if ( !class_exists( 'expUserNotificationReferenceTestService', false ) )
{
    class expUserNotificationReferenceTestService extends expUserNotificationService
    {
        public $logged = array();

        protected function log( $method, $source, $problem )
        {
            $this->logged[] = $method;
        }
    }
}

#[\PHPUnit\Framework\Attributes\Group('database')]
class expUserNotificationReferenceTest extends ezpDatabaseTestCase
{
    /** @var expUserNotificationReferenceTestService */
    private $service;

    protected function setUp(): void
    {
        parent::setUp();
        expUserNotificationTypeRegistry::setSettingsForTest( array(
            'List' => array( 'test.thing', 'test.other' ),
            'Types' => array( 'test.thing' => array( 'Class' => 'expUserNotificationReferenceTestType' ),
                              'test.other' => array( 'Class' => 'expUserNotificationReferenceTestType' ) ) ) );
        $this->service = new expUserNotificationReferenceTestService( function () { return 1800000000; } );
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

    private function add( $user, $reference, $source = 'test', $type = 'test.thing', $eventKey = '' )
    {
        $options = array( 'actorId' => 0, 'source' => $source, 'reference' => $reference );
        if ( $eventKey !== '' )
            $options['eventKey'] = $eventKey;
        $ids = expUserNotificationService::notify( $type, array( $user ), array(), $options )->storedIds();
        return $ids ? (int)$ids[0] : 0;
    }

    private function rows( $where )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS cnt FROM expusernotif WHERE ' . $where );
        return (int)$rows[0]['cnt'];
    }

    private function delivery( $id )
    {
        $delivery = new expUserNotificationDelivery( array( 'notification_id' => $id, 'channel' => 'email', 'state' => 'pending', 'created' => 1, 'modified' => 1 ) );
        $delivery->store();
    }

    private function deliveryRows()
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS cnt FROM expusernotif_delivery' );
        return (int)$rows[0]['cnt'];
    }

    public function testMarkReadForReferenceChangesOnlyTheNamedUserAndReference()
    {
        $this->add( 901, 'a' );
        $this->add( 901, 'a' );
        $this->add( 901, 'b' );
        $this->add( 902, 'a' );
        $this->add( 901, 'a', 'other' );
        $this->assertSame( 2, expUserNotificationService::markReadForReference( 901, 'test', 'a' ) );
        $this->assertSame( 0, $this->rows( "owner_id = 901 AND source = 'test' AND reference = 'a' AND is_pending = 1" ) );
        $this->assertSame( 1, $this->rows( "owner_id = 901 AND reference = 'b' AND is_pending = 1" ) );
        $this->assertSame( 1, $this->rows( 'owner_id = 902 AND is_pending = 1' ) );
        $this->assertSame( 1, $this->rows( "owner_id = 901 AND source = 'other' AND is_pending = 1" ) );
        $this->assertSame( 0, expUserNotificationService::markReadForReference( 901, 'test', 'a' ) );
        $this->assertSame( 0, expUserNotificationService::markReadForReference( 901, '', 'a' ) );
    }

    public function testRemoveForReferenceRemovesAllOwnersAndDeliveryRows()
    {
        $a1 = $this->add( 911, 'a' );
        $a2 = $this->add( 912, 'a' );
        $b = $this->add( 911, 'b' );
        $this->delivery( $a1 );
        $this->delivery( $a2 );
        $this->delivery( $b );
        $this->assertSame( 2, expUserNotificationService::removeForReference( 'test', 'a' ) );
        $this->assertSame( 0, $this->rows( "reference = 'a'" ) );
        $this->assertSame( 1, $this->rows( "reference = 'b'" ) );
        $this->assertSame( 1, $this->deliveryRows() );
        $this->assertSame( 0, expUserNotificationService::removeForReference( 'test', 'a' ) );
    }

    public function testEmptySourceOrReferenceRemovesNothing()
    {
        $this->add( 921, 'a' );
        $this->assertSame( 0, expUserNotificationService::removeForReference( '', 'a' ) );
        $this->assertSame( 0, expUserNotificationService::removeForReference( 'test', '' ) );
        $this->assertSame( 1, $this->rows( '1 = 1' ) );
    }

    public function testRetriedJobWithSameEventKeyStoresOnce()
    {
        $first = $this->add( 931, 'run:7', 'sqliimport', 'test.thing', 'run:7' );
        $second = $this->add( 931, 'run:7', 'sqliimport', 'test.thing', 'run:7' );
        $this->assertGreaterThan( 0, $first );
        $this->assertSame( 0, $second );
        $this->assertSame( 1, $this->rows( "source = 'sqliimport' AND reference = 'run:7'" ) );
    }

    public function testFilteredMarkAllReadAndSourceFilter()
    {
        $this->add( 941, 'a', 'one' );
        $this->add( 941, 'b', 'one' );
        $this->add( 941, 'c', 'two' );
        $this->assertSame( 2, expUserNotificationService::count( 941, array( 'source' => 'one' ) ) );
        $this->assertCount( 1, expUserNotificationService::find( 941, array( 'source' => 'two' ) ) );
        $this->assertSame( 2, expUserNotificationService::markAllRead( 941, array( 'source' => 'one' ) ) );
        $this->assertSame( 1, expUserNotificationService::pendingCount( 941 ) );
        $this->assertSame( 1, expUserNotificationService::markAllRead( 941 ) );
    }

    public function testMissingTablesReadEmptyAndWritesLogInsteadOfThrowing()
    {
        $id = $this->add( 951, 'a' );
        $db = eZDB::instance();
        $db->query( 'RENAME TABLE expusernotif TO expusernotif_hidden, expusernotif_delivery TO expusernotif_delivery_hidden' );
        try
        {
            $service = $this->service;
            $this->assertSame( array(), $service->findFor( 951 ) );
            $this->assertSame( 0, $service->countFor( 951 ) );
            $this->assertSame( 0, $service->pendingCountFor( 951 ) );
            $this->assertNull( $service->getFor( 951, $id ) );
            $this->assertSame( 0, $service->markReadForReferenceFor( 951, 'test', 'a' ) );
            $this->assertSame( 0, $service->removeForReferenceFor( 'test', 'a' ) );
            $this->assertSame( 0, $service->markAllReadFor( 951 ) );
            $this->assertFalse( $service->deleteFor( 951, $id ) );
            $result = $service->notifyUsers( 'test.thing', array( 951 ), array(), array( 'actorId' => 0, 'source' => 'test' ) );
            $this->assertSame( array(), $result->storedIds() );
            $this->assertContains( 'markReadForReference', $service->logged );
            $this->assertContains( 'removeForReference', $service->logged );
        }
        finally
        {
            $db->query( 'RENAME TABLE expusernotif_hidden TO expusernotif, expusernotif_delivery_hidden TO expusernotif_delivery' );
        }
    }
}
