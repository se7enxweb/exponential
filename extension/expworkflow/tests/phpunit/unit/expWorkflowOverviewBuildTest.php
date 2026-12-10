<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowOverview::buildDefinitions() on plain arrays: never-runs flag and resolver warnings.
 */
class expWorkflowOverviewBuildTest extends \PHPUnit\Framework\TestCase
{
    public function testNeverRunsAndDisabledRule(): void
    {
        $versions = array(
            array( 'identifier' => 'a', 'def_version' => 1, 'status' => 'published', 'name' => 'A' ),
            array( 'identifier' => 'b', 'def_version' => 1, 'status' => 'published', 'name' => 'B' ),
            array( 'identifier' => 'c', 'def_version' => 1, 'status' => 'draft', 'name' => 'C' ),
        );
        $rules = array(
            new expWorkflowBinding( array( 'id' => 1, 'definition' => 'a', 'class' => 'article' ) ),
            new expWorkflowBinding( array( 'id' => 2, 'definition' => 'b', 'class' => 'article', 'enabled' => false ) ),
        );
        $r = expWorkflowOverview::buildDefinitions( $versions, $rules );

        self::assertFalse( $r['definitions'][0]['never_runs'] );
        self::assertTrue( $r['definitions'][1]['never_runs'] );
        self::assertFalse( $r['definitions'][2]['never_runs'] );
        self::assertSame( 'definition_never_runs', $r['warnings'][0]['key'] );
        self::assertCount( 1, $r['warnings'] );
    }

    public function testRulesReachTheTemplateAsArraysWithClassSubtreeAndEnabled(): void
    {
        // The template engine reads array keys, not object properties: objects showed no class and "(disabled)".
        $versions = array( array( 'identifier' => 'a', 'def_version' => 1, 'status' => 'published', 'name' => 'A' ) );
        $rules = array( new expWorkflowBinding( array( 'id' => 1, 'definition' => 'a', 'class' => 'article', 'subtree' => '/1/2/61/' ) ),
                        new expWorkflowBinding( array( 'id' => 2, 'definition' => 'a', 'class' => 'folder', 'enabled' => false ) ) );
        $rows = expWorkflowOverview::buildDefinitions( $versions, $rules )['definitions'][0]['rules'];
        self::assertIsArray( $rows[0] );
        self::assertSame( array( 'article', '/1/2/61/', true ), array( $rows[0]['class'], $rows[0]['subtree'], $rows[0]['enabled'] ) );
        self::assertSame( array( 'folder', false ), array( $rows[1]['class'], $rows[1]['enabled'] ) );
    }

    public function testTieAndUnpublishedRule(): void
    {
        $versions = array( array( 'identifier' => 'a', 'def_version' => 1, 'status' => 'published', 'name' => 'A' ) );
        $rules = array(
            new expWorkflowBinding( array( 'id' => 1, 'definition' => 'a', 'class' => 'article' ) ),
            new expWorkflowBinding( array( 'id' => 2, 'definition' => 'a', 'class' => 'article' ) ),
            new expWorkflowBinding( array( 'id' => 3, 'definition' => 'gone', 'class' => 'page' ) ),
        );
        $keys = array_column( expWorkflowOverview::buildDefinitions( $versions, $rules )['warnings'], 'key' );
        sort( $keys );
        self::assertSame( array( 'binding_tie', 'binding_unpublished_definition' ), $keys );
    }

    private function instance( $id, $def, $stage, $entered, $wait = '', $drift = '' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->id = $id;
        $i->uuid = 'u' . $id;
        $i->definitionId = $def;
        $i->stage = $stage;
        $i->entered = $entered;
        $i->waitJob = $wait;
        $i->driftState = $drift;
        return $i;
    }

    public function testRunningSection(): void
    {
        $now = 100000;
        $versions = array( array( 'id' => 1, 'identifier' => 'a' ), array( 'id' => 2, 'identifier' => 'b' ) );
        $instances = array(
            $this->instance( 1, 1, 'draft', $now - 10 ),
            $this->instance( 2, 1, 'draft', $now - 10, '', 'stale' ),
            $this->instance( 3, 2, 'ai', $now - 7200, 'job-old' ),
            $this->instance( 4, 2, 'ai', $now - 60, 'job-new' ),
        );
        $timers = array(
            array( 'instance_id' => 1, 'transition' => 'go', 'due' => $now - 5, 'state' => 'pending', 'kind' => 'fire' ),
            array( 'instance_id' => 2, 'transition' => 'later', 'due' => $now + 5, 'state' => 'pending', 'kind' => 'fire' ),
        );
        $r = expWorkflowOverview::buildRunning( $versions, $instances, $timers, array( 'expworkflow.watch' => 2 ), $now, 3600 );

        self::assertSame( array(
            array( 'identifier' => 'a', 'stage' => 'draft', 'count' => 2 ),
            array( 'identifier' => 'b', 'stage' => 'ai', 'count' => 2 ),
        ), $r['stages'] );
        self::assertCount( 1, $r['overdue_timers'] );
        self::assertSame( 'go', $r['overdue_timers'][0]['transition'] );
        self::assertSame( 5, $r['overdue_timers'][0]['late'] );
        self::assertCount( 1, $r['long_waiting'] );
        self::assertSame( 3, $r['long_waiting'][0]['instance_id'] );
        self::assertCount( 1, $r['drift'] );
        self::assertSame( 'stale', $r['drift'][0]['drift_state'] );
        self::assertSame( array( 'expworkflow.action' => 0, 'expworkflow.watch' => 2, 'expworkflow.timer' => 0 ), $r['dead'] );
    }

    public function testWithoutQueueDeadLettersAreNullNotZero(): void
    {
        $r = expWorkflowOverview::buildRunning( array(), array(), array(), null, 1000, 3600 );
        self::assertNull( $r['dead'] );
    }

    public function testFailingHooksListsEnabledHooksWithFailedLatestDelivery(): void
    {
        $hooks = array(
            new expWorkflowHook( array( 'id' => 1, 'name' => 'bad', 'enabled' => true ) ),
            new expWorkflowHook( array( 'id' => 2, 'name' => 'good', 'enabled' => true ) ),
            new expWorkflowHook( array( 'id' => 3, 'name' => 'off', 'enabled' => false ) ),
            new expWorkflowHook( array( 'id' => 4, 'name' => 'never', 'enabled' => true ) ),
        );
        $latest = array(
            1 => new expWorkflowDelivery( array( 'hook_id' => 1, 'status_code' => 500, 'attempt' => 3, 'created' => 10 ) ),
            2 => new expWorkflowDelivery( array( 'hook_id' => 2, 'status_code' => 204 ) ),
            3 => new expWorkflowDelivery( array( 'hook_id' => 3, 'status_code' => 0 ) ),
        );
        $r = expWorkflowOverview::buildFailingHooks( $hooks, $latest, 2 );
        $this->assertCount( 1, $r['hooks'] );
        $this->assertSame( 'bad', $r['hooks'][0]['name'] );
        $this->assertSame( 500, $r['hooks'][0]['status_code'] );
        $this->assertSame( 2, $r['dead'] );
        $this->assertSame( 0, expWorkflowOverview::buildFailingHooks( array(), array(), -1 )['dead'] );
    }

    public function testHeldBackAttemptsAreNotFailingHooks(): void
    {
        $hooks = array( new expWorkflowHook( array( 'id' => 1, 'name' => 'off', 'enabled' => 1 ) ),
                        new expWorkflowHook( array( 'id' => 2, 'name' => 'held', 'enabled' => 1 ) ),
                        new expWorkflowHook( array( 'id' => 3, 'name' => 'real', 'enabled' => 1 ) ) );
        $latest = array(
            1 => new expWorkflowDelivery( array( 'hook_id' => 1, 'status_code' => 0, 'outcome' => 'off' ) ),
            2 => new expWorkflowDelivery( array( 'hook_id' => 2, 'status_code' => 0, 'outcome' => 'suppressed' ) ),
            3 => new expWorkflowDelivery( array( 'hook_id' => 3, 'status_code' => 500, 'outcome' => 'failed' ) ),
        );
        $r = expWorkflowOverview::buildFailingHooks( $hooks, $latest, 0 );
        $this->assertCount( 1, $r['hooks'] );
        $this->assertSame( 'real', $r['hooks'][0]['name'] );
        $this->assertSame( 500, $r['hooks'][0]['status_code'] );
    }

    public function testOutwardListsOnlyDefinitionsWithOutwardActionsAndSwitch(): void
    {
        $hook = array( 'id' => 'live', 'on_enter' => array( array( 'action' => 'webhook' ), array( 'action' => 'hide' ) ) );
        $published = array(
            array( 'identifier' => 'a', 'name' => 'A', 'definition' => array(
                'stages' => array( array( 'id' => 'draft' ), $hook ),
                'transitions' => array( array( 'id' => 'go', 'actions' => array( array( 'action' => 'webhook' ) ) ) ) ) ),
            array( 'identifier' => 'b', 'name' => 'B', 'definition' => array(
                'stages' => array( array( 'id' => 'live', 'on_enter' => array( array( 'action' => 'hide' ) ) ) ) ) ),
        );
        $r = expWorkflowOverview::buildOutward( false, $published, array( 'webhook' ) );

        self::assertSame( 'disabled', $r['switch'] );
        self::assertCount( 1, $r['definitions'] );
        self::assertSame( 'a', $r['definitions'][0]['identifier'] );
        self::assertSame( array( array( 'type' => 'stage', 'id' => 'live', 'actions' => array( 'webhook' ) ),
                                 array( 'type' => 'transition', 'id' => 'go', 'actions' => array( 'webhook' ) ) ),
                          $r['definitions'][0]['places'] );
        self::assertSame( 'enabled', expWorkflowOverview::buildOutward( true, array(), array() )['switch'] );
    }
    /** The overview shows names, not identifiers, and a figure per running-work list. */
    public function testLabelRunningAddsNamesAndTotals(): void
    {
        $running = array(
            'stages' => array( array( 'identifier' => 'news', 'stage' => 'review', 'count' => 2 ),
                               array( 'identifier' => 'gone', 'stage' => 'x', 'count' => 1 ) ),
            'overdue_timers' => array( array( 'instance_id' => 1, 'uuid' => 'u', 'identifier' => 'news', 'transition' => 'expire', 'due' => 5, 'late' => 90, 'kind' => 'transition' ) ),
            'long_waiting' => array(),
            'dead' => array( 'expworkflow.action' => 1, 'expworkflow.watch' => 0, 'expworkflow.timer' => 2 ),
            'drift' => array(),
        );
        $labels = array( 'news' => array( 'name' => 'News article', 'stages' => array( 'review' => 'In review' ),
                                          'transitions' => array( 'expire' => 'Expire' ) ) );
        $r = expWorkflowOverview::labelRunning( $running, $labels );
        self::assertSame( array( 'News article', 'In review' ), array( $r['stages'][0]['name'], $r['stages'][0]['stage_name'] ) );
        // Unknown workflow or stage: the identifier stands in.
        self::assertSame( array( 'gone', 'x' ), array( $r['stages'][1]['name'], $r['stages'][1]['stage_name'] ) );
        self::assertSame( array( 'News article', 'Expire' ), array( $r['overdue_timers'][0]['name'], $r['overdue_timers'][0]['transition_name'] ) );
        self::assertSame( array( 'running' => 3, 'overdue' => 1, 'long_waiting' => 0, 'dead' => 3, 'drift' => 0 ), $r['totals'] );
        $none = expWorkflowOverview::labelRunning( array_merge( $running, array( 'dead' => null ) ), array() );
        self::assertNull( $none['totals']['dead'] );
    }

    /** Scenario: callbacks offered but not ready. D:add-workflow-inbound-callbacks/10 */
    public function testAPublishedCallbackDefinitionWarnsWhileCallbacksAreNotReady(): void
    {
        $versions = array( array( 'identifier' => 'a', 'def_version' => 1, 'status' => 'published', 'name' => 'A' ) );
        $rules = array( new expWorkflowBinding( array( 'id' => 1, 'definition' => 'a', 'class' => 'article' ) ) );
        $off = expWorkflowOverview::buildDefinitions( $versions, $rules, null, array( 'a' ), false );
        self::assertSame( array( 'callback_not_ready' ), array_column( $off['warnings'], 'key' ) );
        self::assertSame( array( 'definition' => 'a' ), $off['warnings'][0]['params'] );
        $ready = expWorkflowOverview::buildDefinitions( $versions, $rules, null, array( 'a' ), true );
        self::assertSame( array(), $ready['warnings'] );
        $none = expWorkflowOverview::buildDefinitions( $versions, $rules, null, array(), false );
        self::assertSame( array(), $none['warnings'], 'no callback transition, nothing to warn about' );
    }
}
