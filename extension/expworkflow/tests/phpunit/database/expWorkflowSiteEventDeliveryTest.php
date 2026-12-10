<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * A reported site event through the real queue and store: the delivery row carries the event name, and a table
 * without the column gets it. Skipped without the exp_test account. D:add-newsletter-subscriber-webhooks/5
 *
 * @group database
 */
class expWorkflowSiteEventDeliveryTest extends expWorkflowDatabaseTestCase
{
    const HOOK_ID = 4;

    /** @var string[] */
    private $bodies = array();
    /** @var string[][] */
    private $headers = array();
    /** @var string */
    private $deliveryBefore = 'disabled';
    /** @var expWorkflowHookSource */
    private $source;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        $db = eZDB::instance();
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_delivery', 'expqueue_job' ) as $table )
            $db->query( "DELETE FROM $table" );
        $this->bodies = array();
        $this->headers = array();
        $ini = eZINI::instance( 'expworkflow.ini' );
        $this->deliveryBefore = $ini->hasVariable( 'Outward', 'Delivery' ) ? $ini->variable( 'Outward', 'Delivery' ) : 'disabled';
        $ini->setVariable( 'Outward', 'Delivery', 'enabled' );

        $hook = new expWorkflowHook( array( 'id' => self::HOOK_ID, 'name' => 'h', 'url' => 'https://hooks.example/in', 'secret_ref' => 'main',
            'enabled' => true, 'payload_tpl' => '', 'events' => array( array( 'event' => 'newsletter.confirmed' ) ) ) );
        $this->source = new class( $hook ) implements expWorkflowHookSource {
            private expWorkflowHook $hook;
            public function __construct( expWorkflowHook $hook ) { $this->hook = $hook; }
            public function fetchByName( $name ) { return $this->hook; }
            public function fetchById( $id ) { return $this->hook; }
            public function enabledMatching( $identifier, $transition, $stage ) { return array(); }
            public function enabledMatchingSiteEvent( string $event, string $scope ): array { return array( $this->hook ); }
        };
        $transport = function ( $url, $body, $headers, $timeout, $address )
        {
            $this->bodies[] = $body;
            $this->headers[] = $headers;
            return array( 200, 'ok', '' );
        };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        expQueue::setHandler( 'expworkflow.webhook', new expWorkflowWebhookHandler( $this->source, $sender,
            new expWorkflowWebhookSecret( array( 'main' => 'topsecret-value' ) ) ) );
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.webhook', null );
        eZINI::instance( 'expworkflow.ini' )->setVariable( 'Outward', 'Delivery', $this->deliveryBefore );
        parent::tearDown();
    }

    private function report( string $key ): void
    {
        $events = new expWorkflowSiteEvents(
            array( 'List' => array( 'newsletter.confirmed' ), 'blocks' => array( 'newsletter.confirmed' => array( 'Label' => 'Confirmed', 'Scope' => 'list' ) ) ),
            new expWorkflowExpQueue(), $this->source );
        $events->report( 'newsletter.confirmed', '12', array( 'list' => 12 ), $key );
    }

    private function runOnce(): void
    {
        ( new expQueueWorker( array( 'once' => true ) ) )->run();
    }

    public function testReportedEventIsDeliveredAndLoggedWithItsName(): void
    {
        $this->report( 'sub-1' );
        $this->runOnce();

        self::assertCount( 1, $this->bodies );
        self::assertContains( 'X-Expworkflow-Event: newsletter.confirmed', $this->headers[0] );
        $body = json_decode( $this->bodies[0], true );
        self::assertSame( 12, $body['list'] );
        self::assertSame( 'newsletter.confirmed', $body['event'] );

        $rows = eZDB::instance()->arrayQuery( 'SELECT hook_id, instance_id, status_code, outcome, event FROM expwf_delivery' );
        self::assertCount( 1, $rows );
        self::assertSame( array( self::HOOK_ID, 0, 200, 'sent', 'newsletter.confirmed' ),
            array( (int) $rows[0]['hook_id'], (int) $rows[0]['instance_id'], (int) $rows[0]['status_code'], $rows[0]['outcome'], $rows[0]['event'] ) );
        self::assertSame( 'newsletter.confirmed', expWorkflowDelivery::fetchByHook( self::HOOK_ID )[0]->event );
    }

    public function testSwitchOffLogsAnOffRowWithTheEvent(): void
    {
        eZINI::instance( 'expworkflow.ini' )->setVariable( 'Outward', 'Delivery', 'disabled' );
        $this->report( 'sub-2' );
        $this->runOnce();

        self::assertSame( array(), $this->bodies );
        $rows = eZDB::instance()->arrayQuery( 'SELECT outcome, event FROM expwf_delivery' );
        self::assertSame( array( array( 'outcome' => 'off', 'event' => 'newsletter.confirmed' ) ),
            array_map( static function ( $r ) { return array( 'outcome' => $r['outcome'], 'event' => $r['event'] ); }, $rows ) );
    }

    public function testSchemaOfATableWithoutTheColumnAddsIt(): void
    {
        $db = eZDB::instance();
        if ( expWorkflowSchema::engineOf( $db ) !== 'mysql' )
            self::markTestSkipped( 'the throwaway database is not MySQL' );
        $db->query( 'ALTER TABLE expwf_delivery DROP COLUMN event' );
        self::assertContains( 'expwf_delivery.event', expWorkflowSchema::missingColumns( $db ) );

        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertNotContains( 'expwf_delivery.event', expWorkflowSchema::missingColumns( $db ) );
        // idempotent
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
    }
}
