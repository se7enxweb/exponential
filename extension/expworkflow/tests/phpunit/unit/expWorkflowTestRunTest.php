<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowtesthideaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestjobaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestmailoutwardaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestchanneloutwardaction.php';

/** Hide fixture whose run() must never be called by a test run. */
class expWorkflowTestRunSpyHideAction extends expWorkflowTestHideAction
{
    public static $runs = 0;
    public function run( expWorkflowInstance $instance, array $params ) { self::$runs++; }
}

class expWorkflowTestRunTest extends TestCase
{
    private $queue;

    protected function setUp(): void
    {
        expWorkflowTestRunSpyHideAction::$runs = 0;
        expWorkflowTestMailOutwardAction::$deliveries = array();
        expWorkflowTestChannelOutwardAction::$deliveries = array();
    }

    private function runner(): expWorkflowTestRun
    {
        $this->queue = new expWorkflowArrayQueue();
        $registry = new expWorkflowActionRegistry( array( 'hide', 'mail', 'channel', 'job' ), array(
            'hide' => 'expWorkflowTestRunSpyHideAction', 'mail' => 'expWorkflowTestMailOutwardAction',
            'channel' => 'expWorkflowTestChannelOutwardAction', 'job' => 'expWorkflowTestJobAction' ) );
        return new expWorkflowTestRun( $registry, $this->queue, null, static function () { return 1000; } );
    }

    private function tester(): eZUser
    {
        return new eZUser( array( 'contentobject_id' => 7 ) );
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'wf', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft' ),
                array( 'id' => 'series', 'on_enter' => array( array( 'action' => 'mail', 'users' => array( 3, 4 ) ) ) ),
                array( 'id' => 'expiry', 'on_enter' => array( array( 'action' => 'hide' ) ) ),
                array( 'id' => 'posted', 'on_enter' => array( array( 'action' => 'channel', 'channels' => array( 'a', 'b' ) ) ) ),
                array( 'id' => 'working', 'on_enter' => array( array( 'action' => 'job' ) ) ),
                array( 'id' => 'ok' ), array( 'id' => 'bad' ),
            ),
            'transitions' => array(
                array( 'id' => 'start_series', 'from' => 'draft', 'to' => 'series', 'by' => 'person' ),
                array( 'id' => 'expire', 'from' => 'draft', 'to' => 'expiry', 'by' => 'person' ),
                array( 'id' => 'post', 'from' => 'draft', 'to' => 'posted', 'by' => 'person' ),
                array( 'id' => 'work', 'from' => 'draft', 'to' => 'working', 'by' => 'person' ),
                array( 'id' => 'finished', 'from' => 'working', 'to' => 'ok', 'by' => 'job', 'on' => 'done' ),
                array( 'id' => 'broke', 'from' => 'working', 'to' => 'bad', 'by' => 'job', 'on' => 'failed' ),
                array( 'id' => 'later', 'from' => 'ok', 'to' => 'bad', 'by' => 'timer', 'at' => array( 'after' => 'PT1H' ) ),
            ),
        ) );
    }

    public function testExpiryStageListsHideWithoutRunningIt(): void
    {
        $r = $this->runner()->run( $this->definition(), 5, array( 'expire' ), $this->tester() );
        $a = $r['steps'][0]['actions'][0];
        self::assertSame( 'hide', $a['action'] );
        self::assertSame( 'recorded, not executed', $a['result'] );
        self::assertSame( 0, expWorkflowTestRunSpyHideAction::$runs );
        self::assertSame( array(), $this->queue->jobs );
    }

    public function testSeriesStartEnqueuesOneTestMailToTester(): void
    {
        $r = $this->runner()->run( $this->definition(), 5, array( 'start_series' ), $this->tester() );
        self::assertCount( 1, $this->queue->jobs );
        $job = array_values( $this->queue->jobs )[0];
        self::assertSame( 'expworkflow.action', $job['type'] );
        self::assertSame( 'test', $job['payload']['mode'] );
        self::assertSame( array( 'user:7' ), $job['payload']['recipients'] );
        self::assertSame( '[TEST] ', $job['payload']['params']['_test_mark'] );
        self::assertSame( array( 'user:7' ), $r['steps'][0]['actions'][0]['recipients'] );
        self::assertSame( array(), expWorkflowTestMailOutwardAction::$deliveries );
    }

    public function testChannelPostReturnsPreviewAndNeverDelivers(): void
    {
        $r = $this->runner()->run( $this->definition(), 5, array( 'post' ), $this->tester() );
        $a = $r['steps'][0]['actions'][0];
        self::assertSame( array( 'channel:a' => array( 'channel' => 'a' ), 'channel:b' => array( 'channel' => 'b' ) ), $a['previews'] );
        self::assertSame( array(), expWorkflowTestChannelOutwardAction::$deliveries );
        self::assertSame( array(), $this->queue->jobs );
    }

    public function testResultDoesNotDependOnTheSwitch(): void
    {
        $strip = static function ( array $r ) { array_walk_recursive( $r, static function ( &$v, $k ) { if ( $k === 'job' ) $v = ''; } ); return $r; };
        $ini = eZINI::instance( 'expworkflow.ini' );
        $before = $ini->hasVariable( 'Outward', 'Delivery' ) ? $ini->variable( 'Outward', 'Delivery' ) : 'disabled';
        $results = array();
        try
        {
            foreach ( array( 'enabled', 'disabled' ) as $value )
            {
                $ini->setVariable( 'Outward', 'Delivery', $value );
                $results[] = $strip( $this->runner()->run( $this->definition(), 5, array( 'start_series' ), $this->tester() ) );
                self::assertCount( 1, $this->queue->jobs );
            }
        }
        finally
        {
            $ini->setVariable( 'Outward', 'Delivery', $before );
        }
        self::assertSame( $results[0], $results[1] );
    }

    public function testJobTransitionsTakeOutcomeFromPath(): void
    {
        $done = $this->runner()->run( $this->definition(), 5, array( 'work', 'done' ), $this->tester() );
        self::assertSame( 'ok', $done['stage'] );
        self::assertSame( 'finished', $done['steps'][1]['transition'] );
        $failed = $this->runner()->run( $this->definition(), 5, array( 'work', 'failed' ), $this->tester() );
        self::assertSame( 'bad', $failed['stage'] );
    }

    public function testTimerListedWithDueAndFiredOnlyWhenNamed(): void
    {
        $r = $this->runner()->run( $this->definition(), 5, array( 'work', 'done' ), $this->tester() );
        self::assertSame( array( array( 'transition' => 'later', 'due' => 1000 + 3600 ) ), $r['steps'][1]['timers'] );
        self::assertSame( 'ok', $r['stage'] );
        $r = $this->runner()->run( $this->definition(), 5, array( 'work', 'done', 'later' ), $this->tester() );
        self::assertSame( 'bad', $r['stage'] );
    }

    public function testUnknownElementStopsWithError(): void
    {
        $r = $this->runner()->run( $this->definition(), 5, array( 'nope' ), $this->tester() );
        self::assertSame( 'unknown_transition', $r['error'] );
        self::assertSame( 'draft', $r['stage'] );
    }
}
