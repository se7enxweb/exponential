<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Webhook delivery through the real queue on the throwaway database: a receiver that is down is retried by
 * expQueueWorker until it answers, or until the dead letters. Skipped without the exp_test account.
 * D:add-workflow-webhooks-and-importers/9
 *
 * @group database
 */
class expWorkflowWebhookDeliveryTest extends expWorkflowDatabaseTestCase
{
    const HOOK_ID = 4;

    /** @var int[] status codes the fake receiver answers, in order; the last one repeats */
    private $answers = array();
    /** @var int */
    private $calls = 0;
    /** @var expWorkflowHttpSender */
    private $sender;
    /** @var expWorkflowHookSource */
    private $source;
    /** @var string[] request bodies the fake receiver got */
    private $bodies = array();
    /** @var string */
    private $deliveryBefore = 'disabled';

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_delivery', 'expqueue_job' ) as $table )
            $db->query( "DELETE FROM $table" );
        $this->calls = 0;
        $this->bodies = array();
        // The gate is off by default; this test is about retries, so the delivery switch is on. D:add-workflow-outward-action-safeguards/3
        $ini = eZINI::instance( 'expworkflow.ini' );
        $this->deliveryBefore = $ini->hasVariable( 'Outward', 'Delivery' ) ? $ini->variable( 'Outward', 'Delivery' ) : 'disabled';
        $ini->setVariable( 'Outward', 'Delivery', 'enabled' );

        $hook = new expWorkflowHook( array( 'id' => self::HOOK_ID, 'name' => 'h', 'url' => 'https://hooks.example/in', 'secret_ref' => 'main',
            'enabled' => true, 'payload_tpl' => '', 'events' => array( array( 'definition' => '*' ) ) ) );
        $source = new class( $hook ) implements expWorkflowHookSource {
            private expWorkflowHook $hook;
            public function __construct( expWorkflowHook $hook ) { $this->hook = $hook; }
            public function fetchByName( $name ) { return $this->hook; }
            public function fetchById( $id ) { return $this->hook; }
            public function enabledMatching( $identifier, $transition, $stage ) { return array(); }
            public function enabledMatchingSiteEvent( string $event, string $scope ): array { return array(); }
        };
        // The transport is the only fake: no network, but real store, real queue, real backoff.
        $transport = function ( $url, $body, $headers, $timeout, $address )
        {
            $this->bodies[] = $body;
            $status = $this->answers[min( $this->calls, count( $this->answers ) - 1 )];
            $this->calls++;
            return array( $status, $status === 200 ? 'ok' : 'unavailable', '' );
        };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        $this->sender = $sender;
        $this->source = $source;
        expQueue::setHandler( 'expworkflow.webhook', new expWorkflowWebhookHandler( $source, $sender,
            new expWorkflowWebhookSecret( array( 'main' => 'topsecret-value' ) ), null, null, static function ( $uuid ) { return 9; } ) );
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.webhook', null );
        eZINI::instance( 'expworkflow.ini' )->setVariable( 'Outward', 'Delivery', $this->deliveryBefore );
        parent::tearDown();
    }

    private function enqueue(): expQueueJob
    {
        return expQueue::enqueue( 'expworkflow.webhook', array( 'instance' => 'inst-1', 'history' => 3, 'hook' => self::HOOK_ID,
            'snapshot' => array( 'instance' => 'inst-1', 'definition' => 'news', 'transition' => 'approve', 'to' => 'published' ) ),
            array( 'user_id' => 14 ) );
    }

    /** Runs one job; a retry first becomes due (run_after is the column behind expQueue's not_before option). */
    private function runOnce(): void
    {
        eZDB::instance()->query( "UPDATE expqueue_job SET run_after = 1 WHERE state = 'retry'" );
        ( new expQueueWorker( array( 'once' => true ) ) )->run();
    }

    private function deliveries(): array
    {
        return eZDB::instance()->arrayQuery( 'SELECT attempt, status_code FROM expwf_delivery ORDER BY attempt' );
    }

    public function testReceiverDownThenUp(): void
    {
        $this->answers = array( 503, 503, 503, 200 );
        $job = $this->enqueue();
        for ( $i = 0; $i < 4; $i++ )
            $this->runOnce();

        $rows = $this->deliveries();
        self::assertCount( 4, $rows );
        self::assertSame( array( 1, 2, 3, 4 ), array_map( 'intval', array_column( $rows, 'attempt' ) ) );
        self::assertSame( array( 503, 503, 503, 200 ), array_map( 'intval', array_column( $rows, 'status_code' ) ) );
        self::assertSame( 'done', expQueueJob::fetchByUUID( $job->attribute( 'uuid' ) )->attribute( 'state' ) );
    }

    public function testReceiverStaysDownEndsInDeadLetters(): void
    {
        $this->answers = array( 503 );
        $job = $this->enqueue();
        $max = (int) $job->attribute( 'max_attempts' );
        self::assertSame( 6, $max, '[JobType_expworkflow.webhook] MaxAttempts' );
        for ( $i = 0; $i < $max; $i++ )
            $this->runOnce();

        self::assertCount( $max, $this->deliveries() );
        self::assertSame( 'dead', expQueueJob::fetchByUUID( $job->attribute( 'uuid' ) )->attribute( 'state' ) );
        // Nothing left to run: a seventh worker pass delivers nothing.
        $this->runOnce();
        self::assertCount( $max, $this->deliveries() );
    }

    public function testStageWithCallbackTransitionCarriesTokenOnlyInTheRequest(): void
    {
        $key = 'callback-key-0123456789abcdef0123456789';
        $source = static function ( $uuid )
        {
            $i = new expWorkflowInstance();
            $i->uuid = $uuid;
            $i->stage = 'published';
            $i->entered = 1000;
            $d = new expWorkflowDefinition( array( 'identifier' => 'news', 'transitions' => array(
                array( 'id' => 'delivered', 'from' => 'published', 'to' => 'done', 'by' => 'callback', 'hook' => 'h' ) ) ) );
            return array( 'instance' => $i, 'definition' => $d );
        };
        expQueue::setHandler( 'expworkflow.webhook', new expWorkflowWebhookHandler( $this->source, $this->sender,
            new expWorkflowWebhookSecret( array( 'main' => 'topsecret-value' ) ), null, null, static function ( $uuid ) { return 9; }, null,
            $source, static function () use ( $key ) { return array( 'enabled' => true, 'key' => $key, 'baseUrl' => 'https://admin.example' ); } ) );
        $this->answers = array( 200 );
        $job = $this->enqueue();
        $this->runOnce();

        self::assertCount( 1, $this->bodies, json_encode( eZDB::instance()->arrayQuery( 'SELECT state, last_error, attempts FROM expqueue_job' ) ) );
        $offer = json_decode( $this->bodies[0], true )['callbacks'][0];
        self::assertSame( 'delivered', $offer['transition'] );
        self::assertSame( 43, strlen( $offer['token'] ) );
        $rows = eZDB::instance()->arrayQuery( "SELECT * FROM expqueue_job WHERE uuid = '" . eZDB::instance()->escapeString( $job->attribute( 'uuid' ) ) . "'" );
        self::assertStringNotContainsString( $offer['token'], json_encode( $rows ) );
        self::assertStringNotContainsString( 'callbacks', json_encode( $rows ) );
    }
}
