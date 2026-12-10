<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenario: Definition without binding. A published definition no enabled rule binds is reported as never
 * running; two rules only the id tells apart give a tie warning.
 *
 * @group database
 */
class expWorkflowOverviewTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_timer', 'expwf_binding', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
    }

    private function publish( $identifier ): void
    {
        $store = new expWorkflowDefinitionStore();
        $store->save( expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => $identifier, 'name' => 'Overview ' . $identifier, 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published' ),
            ),
            'transitions' => array( array( 'id' => 'go', 'from' => 'draft', 'to' => 'live', 'by' => 'person', 'submit' => true ) ),
        ) ) ) );
        $store->publish( $identifier, 1 );
    }

    private function keys( array $warnings ): array
    {
        return array_map( static function ( $w ) { return $w['key'] . ':' . $w['target_id']; }, $warnings );
    }

    public function testDefinitionWithoutBindingNeverRuns(): void
    {
        $this->publish( 'ov_translation' );
        $this->publish( 'ov_news' );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'ov_news', 'class' => 'article' ) ) );

        $result = ( new expWorkflowOverview() )->definitions();

        $byId = array();
        foreach ( $result['definitions'] as $row )
            $byId[$row['identifier']] = $row;
        self::assertTrue( $byId['ov_translation']['never_runs'] );
        self::assertFalse( $byId['ov_news']['never_runs'] );
        self::assertCount( 1, $byId['ov_news']['rules'] );
        self::assertSame( array( 'definition_never_runs:ov_translation' ), $this->keys( $result['warnings'] ) );
    }

    public function testTieBetweenTwoRulesGivesWarning(): void
    {
        $this->publish( 'ov_tie' );
        $bindings = new expWorkflowBindingStore();
        $bindings->add( new expWorkflowBinding( array( 'definition' => 'ov_tie', 'class' => 'article' ) ) );
        $bindings->add( new expWorkflowBinding( array( 'definition' => 'ov_tie', 'class' => 'article' ) ) );

        $result = ( new expWorkflowOverview() )->definitions();

        $found = array_filter( $result['warnings'], static function ( $w ) { return $w['key'] === 'binding_tie'; } );
        self::assertCount( 1, $found );
        self::assertFalse( $result['definitions'][0]['never_runs'] );
    }

    public function testKernelListsTriggersAndGateWarning(): void
    {
        $result = ( new expWorkflowOverview() )->kernel();

        self::assertArrayHasKey( 'triggers', $result );
        self::assertArrayHasKey( 'warnings', $result );
        foreach ( $result['triggers'] as $row )
            foreach ( $row['events'] as $event )
                self::assertArrayHasKey( 'mark', $event );
    }

    public function testRunningListsOverdueTimerWaitingWatcherAndDrift(): void
    {
        $this->publish( 'ov_run' );
        $defId = (int) eZDB::instance()->arrayQuery( "SELECT id FROM expwf_definition WHERE identifier = 'ov_run'" )[0]['id'];
        $repo = new expWorkflowDbInstanceRepository();
        $now = time();
        $make = static function ( $uuid, $object, $entered, $wait, $drift ) use ( $repo, $defId ) {
            $i = new expWorkflowInstance();
            $i->uuid = $uuid;
            $i->definitionId = $defId;
            $i->objectId = $object;
            $i->version = 1;
            $i->stage = 'draft';
            $i->waitJob = $wait;
            $i->driftState = $drift;
            $i->entered = $entered;
            $i->created = $entered;
            $i->modified = $entered;
            return $repo->insert( $i );
        };
        $timed = $make( 'ov-run-1', 9001, $now - 10, '', '' );
        $make( 'ov-run-2', 9002, $now - 7200, 'job-old', '' );
        $make( 'ov-run-3', 9003, $now - 30, 'job-new', '' );
        $make( 'ov-run-4', 9004, $now - 10, '', 'stale' );
        $repo->insertTimer( $timed->id, 'go', $now - 60, 'fire' );

        $result = ( new expWorkflowOverview( null, null, $repo, new expWorkflowArrayQueue() ) )->running( $now );

        // running() adds names and totals for the overview page (labelRunning()). D:fix-workflow-designer-followups/4
        self::assertCount( 1, $result['stages'] );
        self::assertSame( array( 'identifier' => 'ov_run', 'stage' => 'draft', 'count' => 4 ),
                          array_intersect_key( $result['stages'][0], array_flip( array( 'identifier', 'stage', 'count' ) ) ) );
        self::assertSame( 'Draft', $result['stages'][0]['stage_name'] );
        self::assertSame( 4, $result['totals']['running'] );
        self::assertSame( 1, $result['totals']['overdue'] );
        self::assertCount( 1, $result['overdue_timers'] );
        self::assertSame( 'go', $result['overdue_timers'][0]['transition'] );
        self::assertSame( array( 'ov-run-2' ), array_column( $result['long_waiting'], 'uuid' ) );
        self::assertSame( array( 'ov-run-4' ), array_column( $result['drift'], 'uuid' ) );
        self::assertSame( 0, $result['dead']['expworkflow.action'] );
    }

    public function testOutwardListsOnlyTheDefinitionWithAWebhookAction(): void
    {
        $this->publish( 'ov_plain' );
        // The throwaway site has no expworkflow.ini action list: validation and the registry get the webhook explicitly.
        $store = new expWorkflowDefinitionStore( null, new expWorkflowArrayEnvironment( array( 'actions' => array( 'webhook' ) ) ) );
        $store->save( expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'ov_hook', 'name' => 'Overview ov_hook', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published', 'on_enter' => array( array( 'action' => 'webhook', 'hook' => 1 ) ) ),
            ),
            'transitions' => array( array( 'id' => 'go', 'from' => 'draft', 'to' => 'live', 'by' => 'person', 'submit' => true ) ),
        ) ) ) );
        $store->publish( 'ov_hook', 1 );

        $registry = new expWorkflowActionRegistry( array( 'webhook' ), array( 'webhook' => 'expWorkflowWebhookAction' ) );
        $result = ( new expWorkflowOverview() )->outward( $registry );

        self::assertSame( 'disabled', $result['switch'] );
        self::assertSame( array( 'ov_hook' ), array_column( $result['definitions'], 'identifier' ) );
        self::assertSame( array( array( 'type' => 'stage', 'id' => 'live', 'actions' => array( 'webhook' ) ) ), $result['definitions'][0]['places'] );
    }

    /** Scenario: Failing webhooks. An enabled hook whose latest delivery failed is listed; an older failure followed by a success is not. */
    public function testFailingWebhooksListsOnlyTheHookWhoseLastDeliveryFailed(): void
    {
        $db = eZDB::instance();
        foreach ( array( 'expwf_delivery', 'expwf_hook' ) as $table )
            $db->query( 'DELETE FROM ' . $table );
        $db->query( "INSERT INTO expwf_hook ( id, name, url, enabled, events, created, modified ) VALUES ( 11, 'ov_failing', 'https://example.test/a', 1, '[]', 1, 1 ), ( 12, 'ov_recovered', 'https://example.test/b', 1, '[]', 1, 1 ), ( 13, 'ov_off', 'https://example.test/c', 0, '[]', 1, 1 )" );
        $db->query( "INSERT INTO expwf_delivery ( hook_id, attempt, created, status_code, outcome ) VALUES ( 11, 1, 100, 200, 'sent' ), ( 11, 3, 200, 503, 'failed' ), ( 12, 1, 100, 500, 'failed' ), ( 12, 2, 200, 204, 'sent' ), ( 13, 1, 100, 500, 'failed' )" );

        $result = ( new expWorkflowOverview( null, null, null, new expWorkflowArrayQueue() ) )->failingHooks();

        self::assertSame( array( array( 'id' => 11, 'name' => 'ov_failing', 'status_code' => 503, 'attempt' => 3, 'created' => 200 ) ), $result['hooks'] );
        self::assertSame( 0, $result['dead'] );
    }
}
