<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowSiteEventsTest extends TestCase
{
    public function testReadsRegisteredEvents(): void
    {
        $events = new expWorkflowSiteEvents( array(
            'List' => array( 'newsletter.subscribed' ),
            'blocks' => array( 'newsletter.subscribed' => array(
                'Label' => 'Newsletter: subscribed', 'Scope' => 'list', 'Sample' => '{"list":{"id":1}}' ) ),
        ) );

        $registered = $events->registered();
        $this->assertSame( array( 'label' => 'Newsletter: subscribed', 'scope' => 'list', 'sample' => array( 'list' => array( 'id' => 1 ) ) ),
            $registered['newsletter.subscribed'] );
        $this->assertTrue( $events->isRegistered( 'newsletter.subscribed' ) );
        $this->assertFalse( $events->isRegistered( 'newsletter.other' ) );
    }

    public function testInvalidNamesAreSkipped(): void
    {
        $events = new expWorkflowSiteEvents( array(
            'List' => array( 'subscribed', 'Newsletter.x', "newsletter.confirmed\n", 'a..b', 'ok.name_1' ),
        ) );

        $this->assertSame( array( 'ok.name_1' ), array_keys( $events->registered() ) );
        $this->assertFalse( $events->isRegistered( "newsletter.confirmed\n" ) );
    }

    public function testMissingBlockFallsBackToName(): void
    {
        $events = new expWorkflowSiteEvents( array( 'List' => array( 'newsletter.bounced' ) ) );

        $this->assertSame( array( 'label' => 'newsletter.bounced', 'scope' => '', 'sample' => array() ),
            $events->registered()['newsletter.bounced'] );
    }

    public function testEmptyLabelFallsBackToName(): void
    {
        $events = new expWorkflowSiteEvents( array(
            'List' => array( 'a.b' ), 'blocks' => array( 'a.b' => array( 'Label' => '' ) ) ) );

        $this->assertSame( 'a.b', $events->registered()['a.b']['label'] );
    }

    public function testInvalidSampleJsonGivesEmptySample(): void
    {
        $events = new expWorkflowSiteEvents( array(
            'List' => array( 'a.b', 'a.c' ),
            'blocks' => array( 'a.b' => array( 'Sample' => '{broken' ), 'a.c' => array( 'Sample' => '"text"' ) ) ) );

        $this->assertSame( array(), $events->registered()['a.b']['sample'] );
        $this->assertSame( array(), $events->registered()['a.c']['sample'] );
    }

    public function testDuplicateNamesAreListedOnce(): void
    {
        $events = new expWorkflowSiteEvents( array( 'List' => array( 'a.b', 'a.b' ) ) );

        $this->assertSame( array( 'a.b' ), array_keys( $events->registered() ) );
    }

    public function testEmptyRegistryRegistersNothing(): void
    {
        $this->assertSame( array(), ( new expWorkflowSiteEvents( array() ) )->registered() );
    }

    /** @return array{expWorkflowSiteEvents, expWorkflowArrayQueue, array} */
    private function reporter( array $hooks, ?expWorkflowQueue $queue = null ): array
    {
        $queue = $queue ?? new expWorkflowArrayQueue();
        $source = new class( $hooks ) implements expWorkflowHookSource {
            private array $hooks;
            public function __construct( array $hooks ) { $this->hooks = $hooks; }
            public function fetchByName( $name ) { return null; }
            public function fetchById( $id ) { return null; }
            public function enabledMatching( $identifier, $transition, $stage ) { return array(); }
            public function enabledMatchingSiteEvent( string $event, string $scope ): array
            {
                return array_values( array_filter( $this->hooks, fn( $h ) => $h->enabled && $h->matchesSiteEvent( $event, $scope ) ) );
            }
        };
        $log = new ArrayObject();
        $events = new expWorkflowSiteEvents( array( 'List' => array( 'newsletter.confirmed' ) ), $queue, $source,
            static function ( $message ) use ( $log ) { $log[] = $message; } );
        return array( $events, $queue, $log );
    }

    private function hook( int $id, string $host, array $events = array( array( 'event' => 'newsletter.confirmed' ) ) ): expWorkflowHook
    {
        return new expWorkflowHook( array( 'id' => $id, 'name' => 'h' . $id, 'url' => 'https://' . $host . '/in', 'events' => $events ) );
    }

    public function testReportQueuesOneJobPerMatchingHook(): void
    {
        list( $events, $queue ) = $this->reporter( array( $this->hook( 3, 'Crm.Example' ), $this->hook( 5, 'other.example' ),
            $this->hook( 6, 'x.example', array( array( 'event' => 'newsletter.confirmed', 'scope' => '9' ) ) ) ) );

        $events->report( 'newsletter.confirmed', '4', array( 'list' => array( 'id' => 4 ) ), '12:2:100' );

        $jobs = array_values( $queue->jobs );
        $this->assertCount( 2, $jobs );
        $this->assertSame( 'expworkflow.webhook', $jobs[0]['type'] );
        $this->assertSame( array( 'site_event' => 'newsletter.confirmed', 'scope' => '4', 'hook' => 3,
            'snapshot' => array( 'list' => array( 'id' => 4 ), 'event' => 'newsletter.confirmed' ) ), $jobs[0]['payload'] );
        $this->assertSame( array( 'idempotency_key' => 'expwf-site:newsletter.confirmed:12:2:100:hook:3', 'resource' => 'webhook:crm.example' ),
            $jobs[0]['options'] );
        $this->assertSame( 5, $jobs[1]['payload']['hook'] );
    }

    public function testReportedTwiceWithTheSameKeyQueuesOnce(): void
    {
        list( $events, $queue ) = $this->reporter( array( $this->hook( 3, 'crm.example' ) ) );

        $events->report( 'newsletter.confirmed', '4', array(), 'k1' );
        $events->report( 'newsletter.confirmed', '4', array(), 'k1' );
        $this->assertCount( 1, $queue->jobs );

        $events->report( 'newsletter.confirmed', '4', array(), 'k2' );
        $this->assertCount( 2, $queue->jobs );
    }

    public function testNoMatchingHookQueuesNothing(): void
    {
        list( $events, $queue, $log ) = $this->reporter( array( $this->hook( 3, 'crm.example', array( array( 'event' => 'newsletter.bounced' ) ) ) ) );

        $events->report( 'newsletter.confirmed', '4', array(), 'k' );

        $this->assertSame( array(), $queue->jobs );
        $this->assertCount( 0, $log );
    }

    public function testUnknownEventIsLoggedAndNotQueued(): void
    {
        list( $events, $queue, $log ) = $this->reporter( array( $this->hook( 3, 'crm.example', array( array( 'event' => 'a.b' ) ) ) ) );

        $events->report( 'a.b', '', array(), 'k' );

        $this->assertSame( array(), $queue->jobs );
        $this->assertCount( 1, $log );
        $this->assertStringContainsString( 'a.b', $log[0] );
    }

    public function testBulkReasonIsCarriedAsSuppressed(): void
    {
        list( $events, $queue ) = $this->reporter( array( $this->hook( 3, 'crm.example' ) ) );

        expWorkflowBulk::during( 'import', function () use ( $events ) { $events->report( 'newsletter.confirmed', '4', array(), 'k' ); } );
        $events->report( 'newsletter.confirmed', '4', array(), 'k2' );

        $jobs = array_values( $queue->jobs );
        $this->assertSame( 'import', $jobs[0]['payload']['suppressed'] );
        $this->assertArrayNotHasKey( 'suppressed', $jobs[1]['payload'] );
    }

    public function testQueueFailureIsLoggedAndNotThrown(): void
    {
        $queue = new class extends expWorkflowArrayQueue {
            public function enqueue( $type, array $payload = array(), array $options = array() )
            {
                throw new RuntimeException( 'queue down' );
            }
        };
        list( $events, , $log ) = $this->reporter( array( $this->hook( 3, 'crm.example' ) ), $queue );

        $events->report( 'newsletter.confirmed', '4', array(), 'k' );

        $this->assertCount( 1, $log );
        $this->assertStringContainsString( 'newsletter.confirmed', $log[0] );
        $this->assertStringContainsString( 'queue down', $log[0] );
    }
}

