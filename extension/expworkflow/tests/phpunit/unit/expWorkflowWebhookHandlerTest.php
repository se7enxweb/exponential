<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Webhook delivery without kernel or network. D:add-workflow-webhooks-and-importers/9
 */
use PHPUnit\Framework\TestCase;

class expWorkflowWebhookHandlerTest extends TestCase
{
    const SECRET = 'topsecret-value-0123456789abcdefghij';

    /** @var array */
    private $requests = array();
    /** @var expWorkflowDelivery[] */
    private $rows = array();
    /** @var string[] */
    private $logs = array();

    protected function setUp(): void
    {
        $this->logs = array();
        $this->requests = array();
        $this->rows = array();
    }

    private function hook( bool $enabled = true, string $tpl = '', string $ref = 'main' ): expWorkflowHook
    {
        return new expWorkflowHook( array( 'id' => 4, 'name' => 'h', 'url' => 'https://hooks.example/in', 'secret_ref' => $ref,
            'enabled' => $enabled, 'payload_tpl' => $tpl, 'events' => array( array( 'definition' => '*' ) ) ) );
    }

    private function source( ?expWorkflowHook $hook ): expWorkflowHookSource
    {
        return new class( $hook ) implements expWorkflowHookSource {
            private ?expWorkflowHook $hook;
            public function __construct( ?expWorkflowHook $hook ) { $this->hook = $hook; }
            public function fetchByName( $name ) { return $this->hook; }
            public function fetchById( $id ) { return $this->hook; }
            public function enabledMatching( $identifier, $transition, $stage ) { return array(); }
            public function enabledMatchingSiteEvent( string $event, string $scope ): array { return array(); }
        };
    }

    /** @param array $answer array( status, body, error ) */
    private function handler( ?expWorkflowHook $hook, array $answer = array( 200, 'ok', '' ), ?callable $callbackSource = null, ?callable $callbackSettings = null ): expWorkflowWebhookHandler
    {
        $transport = function ( $url, $body, $headers, $timeout, $address ) use ( $answer )
        {
            $this->requests[] = array( 'url' => $url, 'body' => $body, 'headers' => $headers );
            return $answer;
        };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        $callbackSettings = $callbackSettings ?? static function () { return array( 'enabled' => false ); };
        $logs = &$this->logs;
        return new class( $this->source( $hook ), $sender, new expWorkflowWebhookSecret( array( 'main' => self::SECRET ) ),
            function ( expWorkflowDelivery $d ) { $this->rows[] = $d; }, static function () { return 5000; },
            static function ( $uuid ) { return 9; },
            new expWorkflowOutwardGate( new expWorkflowArrayOutwardLedger(), static function () { return true; } ),
            $callbackSource, $callbackSettings, $logs ) extends expWorkflowWebhookHandler
        {
            private $sink;
            public function __construct( $h, $s, $sec, $st, $c, $i, $g, $src, $set, array &$sink )
            { $this->sink = &$sink;
                parent::__construct( $h, $s, $sec, $st, $c, $i, $g, $src, $set );
            }
            protected function log( string $message, string $level = 'error' ): void
            {
                $this->sink[] = $level . ': ' . $message;
            }
        };
    }

    private function snapshot(): array
    {
        return array( 'instance' => 'inst-1', 'definition' => 'news', 'transition' => 'approve', 'to' => 'published' );
    }

    private function go( expWorkflowWebhookHandler $handler, array $payload = array(), int $attempt = 1 ): expQueueResult
    {
        $job = new expQueueJob();
        $job->setAttribute( 'uuid', 'job-uuid-1' );
        $job->setAttribute( 'attempts', $attempt );
        $job->setAttribute( 'payload', json_encode( $payload + array( 'instance' => 'inst-1', 'history' => 3, 'hook' => 4, 'snapshot' => $this->snapshot() ) ) );
        $context = new class( $job ) extends expQueueContext
        {
            private expQueueJob $j;
            public function __construct( expQueueJob $j ) { $this->j = $j; }
            public function job() { return $this->j; }
            public function attempt() { return (int) $this->j->attribute( 'attempts' ); }
        };
        return $handler->run( $job, $context );
    }

    private function headers(): array
    {
        $out = array();
        foreach ( $this->requests[0]['headers'] as $line )
        {
            list( $k, $v ) = explode( ': ', $line, 2 );
            $out[$k] = $v;
        }
        return $out;
    }

    public function testSignatureAndHeaders(): void
    {
        $result = $this->go( $this->handler( $this->hook() ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        $req = $this->requests[0];
        $h = $this->headers();
        self::assertSame( 'sha256=' . hash_hmac( 'sha256', $req['body'], self::SECRET ), $h['X-Expworkflow-Signature'] );
        self::assertSame( 'application/json', $h['Content-Type'] );
        self::assertSame( 'Exponential-expworkflow', $h['User-Agent'] );
        self::assertSame( 'job-uuid-1', $h['X-Expworkflow-Delivery'] );
        self::assertSame( 'news/approve', $h['X-Expworkflow-Event'] );
        self::assertSame( 'job-uuid-1', json_decode( $req['body'], true )['delivery'] );
    }

    public function testTemplateBody(): void
    {
        $this->go( $this->handler( $this->hook( true, '{"t":{{transition}},"d":{{delivery}}}' ) ) );
        self::assertSame( '{"t":"approve","d":"job-uuid-1"}', $this->requests[0]['body'] );
        self::assertSame( 'sha256=' . hash_hmac( 'sha256', $this->requests[0]['body'], self::SECRET ), $this->headers()['X-Expworkflow-Signature'] );
    }

    public function testStatusMapping(): void
    {
        self::assertSame( expQueueResult::DONE, $this->go( $this->handler( $this->hook(), array( 204, '', '' ) ) )->outcome );
        self::assertSame( expQueueResult::RETRY, $this->go( $this->handler( $this->hook(), array( 503, 'busy', '' ) ) )->outcome );
        self::assertSame( expQueueResult::RETRY, $this->go( $this->handler( $this->hook(), array( 404, 'no', '' ) ) )->outcome );
        self::assertSame( array( 204, 503, 404 ), array_map( static function ( $d ) { return $d->statusCode; }, $this->rows ) );
    }

    public function testTransportErrorRetriesWithStatusZero(): void
    {
        $result = $this->go( $this->handler( $this->hook(), array( 0, '', 'connection timed out' ) ) );
        self::assertSame( expQueueResult::RETRY, $result->outcome );
        self::assertCount( 1, $this->rows );
        self::assertSame( 0, $this->rows[0]->statusCode );
        self::assertSame( 'connection timed out', $this->rows[0]->responseExcerpt );
    }

    public function testMissingSecretFailsPermanently(): void
    {
        $result = $this->go( $this->handler( $this->hook( true, '', 'nope' ) ) );
        self::assertSame( expQueueResult::FAIL, $result->outcome );
        self::assertSame( array(), $this->requests );
        self::assertStringNotContainsString( self::SECRET, $result->message );
    }

    public function testMissingSnapshotFailsPermanently(): void
    {
        $job = new expQueueJob();
        $job->setAttribute( 'uuid', 'j' );
        $job->setAttribute( 'payload', json_encode( array( 'instance' => 'i', 'hook' => 4 ) ) );
        $context = new class( $job ) extends expQueueContext
        {
            private expQueueJob $j;
            public function __construct( expQueueJob $j ) { $this->j = $j; }
            public function attempt() { return 1; }
        };
        $result = $this->handler( $this->hook() )->run( $job, $context );
        self::assertSame( expQueueResult::FAIL, $result->outcome );
        self::assertStringContainsString( 'snapshot', $result->message );
        self::assertSame( array(), $this->requests );
    }

    public function testDisabledAndDeletedHookAreDoneWithoutRequest(): void
    {
        $disabled = $this->go( $this->handler( $this->hook( false ) ) );
        $deleted = $this->go( $this->handler( null ) );
        self::assertSame( expQueueResult::DONE, $disabled->outcome );
        self::assertSame( expQueueResult::DONE, $deleted->outcome );
        self::assertNotSame( '', $disabled->message );
        self::assertNotSame( '', $deleted->message );
        self::assertSame( array(), $this->requests );
        self::assertSame( array(), $this->rows );
    }

    public function testOneRowPerAttemptWithMaskedExcerpt(): void
    {
        $answer = array( 500, 'echo ' . self::SECRET . ' back', '' );
        $this->go( $this->handler( $this->hook(), $answer ), array(), 1 );
        $this->go( $this->handler( $this->hook(), $answer ), array(), 2 );
        self::assertCount( 2, $this->rows );
        self::assertSame( array( 1, 2 ), array( $this->rows[0]->attempt, $this->rows[1]->attempt ) );
        self::assertSame( 'job-uuid-1', $this->rows[1]->jobUuid );
        self::assertSame( 4, $this->rows[0]->hookId );
        self::assertSame( 9, $this->rows[0]->instanceId );
        self::assertSame( 5000, $this->rows[0]->created );
        self::assertStringNotContainsString( self::SECRET, $this->rows[0]->responseExcerpt );
        self::assertSame( 'echo ' . expWorkflowWebhookSecret::MASK . ' back', $this->rows[0]->responseExcerpt );
    }

    private function gated( bool $on, ?expWorkflowOutwardLedger $ledger = null ): expWorkflowWebhookHandler
    {
        $hook = $this->hook();
        $gate = new expWorkflowOutwardGate( $ledger ?? new expWorkflowArrayOutwardLedger(), static function () use ( $on ) { return $on; } );
        return new expWorkflowWebhookHandler( $this->source( $hook ), new expWorkflowHttpSender( false, array(), 10,
            static function () { return array( '93.184.216.34' ); }, function () { $this->requests[] = 'sent'; return array( 200, 'ok', '' ); } ),
            new expWorkflowWebhookSecret( array( 'main' => self::SECRET ) ), function ( expWorkflowDelivery $d ) { $this->rows[] = $d; },
            static function () { return 5000; }, static function ( $uuid ) { return 9; }, $gate );
    }

    public function testSubscribedHookWhileOffWritesOneOffRowWithoutRequest(): void
    {
        $result = $this->go( $this->gated( false ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array(), $this->requests );
        self::assertCount( 1, $this->rows );
        self::assertSame( 'off', $this->rows[0]->outcome );
        self::assertSame( array( 4, 9, 1, 'outward delivery off' ),
            array( $this->rows[0]->hookId, $this->rows[0]->instanceId, $this->rows[0]->attempt, $this->rows[0]->responseExcerpt ) );
        self::assertSame( 0, $this->rows[0]->statusCode );
    }

    public function testSuppressedDeliveryWritesSuppressedRowWithoutRequest(): void
    {
        $result = $this->go( $this->gated( true ), array( 'suppressed' => 'import' ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array(), $this->requests );
        self::assertCount( 1, $this->rows );
        self::assertSame( 'suppressed', $this->rows[0]->outcome );
        self::assertSame( 'suppressed by import', $this->rows[0]->responseExcerpt );
    }

    private function siteEvent( array $extra = array() ): array
    {
        return $extra + array( 'site_event' => 'newsletter.confirmed', 'scope' => '12',
            'snapshot' => array( 'event' => 'newsletter.confirmed', 'list' => 12 ) );
    }

    public function testSiteEventSendsSignedRequestWithEventHeaderAndSnapshotBody(): void
    {
        $result = $this->go( $this->handler( $this->hook() ), $this->siteEvent() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertCount( 1, $this->requests );
        $headers = $this->headers();
        self::assertSame( 'newsletter.confirmed', $headers['X-Expworkflow-Event'] );
        self::assertSame( 'sha256=' . hash_hmac( 'sha256', $this->requests[0]['body'], self::SECRET ), $headers['X-Expworkflow-Signature'] );
        $body = json_decode( $this->requests[0]['body'], true );
        self::assertSame( array( 'event' => 'newsletter.confirmed', 'list' => 12, 'delivery' => 'job-uuid-1' ), $body );
        self::assertSame( 'job-uuid-1', $headers['X-Expworkflow-Delivery'] );
    }

    public function testSiteEventRowCarriesEventAndInstanceZero(): void
    {
        $this->go( $this->handler( $this->hook() ), $this->siteEvent() );
        self::assertCount( 1, $this->rows );
        self::assertSame( 'newsletter.confirmed', $this->rows[0]->event );
        self::assertSame( 0, $this->rows[0]->instanceId );
        self::assertSame( 'sent', $this->rows[0]->outcome );
    }

    public function testSiteEventIgnoresTemplateOfTheHook(): void
    {
        $this->go( $this->handler( $this->hook( true, '{"x":{{to}}}' ) ), $this->siteEvent() );
        self::assertArrayHasKey( 'list', json_decode( $this->requests[0]['body'], true ) );
    }

    public function testSiteEventRetryKeepsTheDeliveryId(): void
    {
        $answer = array( 503, 'down', '' );
        $this->go( $this->handler( $this->hook(), $answer ), $this->siteEvent(), 1 );
        $this->go( $this->handler( $this->hook(), $answer ), $this->siteEvent(), 2 );
        self::assertCount( 2, $this->requests );
        self::assertSame( $this->headers()['X-Expworkflow-Delivery'], json_decode( $this->requests[1]['body'], true )['delivery'] );
        self::assertSame( 'job-uuid-1', json_decode( $this->requests[0]['body'], true )['delivery'] );
        self::assertSame( 'job-uuid-1', json_decode( $this->requests[1]['body'], true )['delivery'] );
        self::assertSame( array( 'newsletter.confirmed', 'newsletter.confirmed' ), array( $this->rows[0]->event, $this->rows[1]->event ) );
        self::assertSame( array( 'failed', 'failed' ), array( $this->rows[0]->outcome, $this->rows[1]->outcome ) );
    }

    public function testSiteEventWhileOffWritesOffRowWithEvent(): void
    {
        $this->go( $this->gated( false ), $this->siteEvent() );
        self::assertSame( array(), $this->requests );
        self::assertCount( 1, $this->rows );
        self::assertSame( 'off', $this->rows[0]->outcome );
        self::assertSame( 'newsletter.confirmed', $this->rows[0]->event );
        self::assertSame( 0, $this->rows[0]->instanceId );
    }

    public function testSuppressedSiteEventWritesSuppressedRowWithEvent(): void
    {
        $this->go( $this->gated( true ), $this->siteEvent( array( 'suppressed' => 'import' ) ) );
        self::assertSame( array(), $this->requests );
        self::assertSame( 'suppressed', $this->rows[0]->outcome );
        self::assertSame( 'newsletter.confirmed', $this->rows[0]->event );
    }

    /** @return array[] */
    public static function badSiteEventNames(): array
    {
        return array( 'newline' => array( "newsletter.confirmed\n" ), 'header injection' => array( "a.b\r\nX-Evil: 1" ),
            '101 chars' => array( 'a.' . str_repeat( 'b', 99 ) ), 'array' => array( array( 'newsletter.confirmed' ) ),
            'no dot' => array( 'confirmed' ), 'empty' => array( '' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'badSiteEventNames' )]
    public function testInvalidSiteEventNameFailsPermanentlyWithoutSending( $name ): void
    {
        $result = $this->go( $this->handler( $this->hook() ), $this->siteEvent( array( 'site_event' => $name ) ) );
        self::assertSame( expQueueResult::FAIL, $result->outcome );
        self::assertSame( array(), $this->requests );
        self::assertSame( array(), $this->rows );
        self::assertCount( 1, $this->logs );
    }

    public function testSiteEventOf100CharsIsAccepted(): void
    {
        $name = 'a.' . str_repeat( 'b', 98 );
        self::assertSame( 100, strlen( $name ) );
        $this->go( $this->handler( $this->hook() ), $this->siteEvent( array( 'site_event' => $name ) ) );
        self::assertSame( $name, $this->rows[0]->event );
    }

    public function testSiteEventBodyHasNoCallbacksAndIgnoresStrayInstance(): void
    {
        $loaded = static function ( $uuid )
        {
            $i = new expWorkflowInstance();
            $i->uuid = $uuid;
            $i->stage = 'published';
            $i->entered = 1000;
            $d = new expWorkflowDefinition( array( 'identifier' => 'news', 'transitions' => array(
                array( 'id' => 'delivered', 'from' => 'published', 'to' => 'done', 'by' => 'callback', 'hook' => 'h' ) ) ) );
            return array( 'instance' => $i, 'definition' => $d );
        };
        $settings = static function () { return array( 'enabled' => true, 'key' => 'callback-key-0123456789abcdef0123456789', 'baseUrl' => 'https://admin.example' ); };
        $payload = $this->siteEvent( array( 'instance' => 'inst-1' ) );
        $payload['snapshot'] += array( 'instance' => 'inst-1', 'to' => 'published' );
        $this->go( $this->handler( $this->hook(), array( 200, 'ok', '' ), $loaded, $settings ), $payload );
        self::assertCount( 1, $this->requests );
        self::assertArrayNotHasKey( 'callbacks', json_decode( $this->requests[0]['body'], true ) );
        self::assertSame( 0, $this->rows[0]->instanceId );
    }

    public function testSiteEventWithoutSnapshotFailsPermanently(): void
    {
        $result = $this->go( $this->handler( $this->hook() ), array( 'site_event' => 'newsletter.confirmed', 'snapshot' => 'x' ) );
        self::assertSame( expQueueResult::FAIL, $result->outcome );
    }

    public function testTransitionDeliveryKeepsEmptyEvent(): void
    {
        $this->go( $this->handler( $this->hook() ) );
        self::assertSame( '', $this->rows[0]->event );
    }

    public function testSiteEventDeliveryRowStoresEvent(): void
    {
        $row = ( new expWorkflowDelivery( array( 'event' => 'newsletter.bounced' ) ) )->row();
        self::assertSame( 'newsletter.bounced', $row['event'] );
        self::assertSame( '', ( new expWorkflowDelivery( array() ) )->row()['event'] );
    }

    public function testSuppressionWinsOverSwitchOff(): void
    {
        $this->go( $this->gated( false ), array( 'suppressed' => 'import' ) );
        self::assertSame( 'suppressed', $this->rows[0]->outcome );
    }

    public function testDeliveredRowOfAnotherJobSkipsWithoutRowOrRequest(): void
    {
        $ledger = new expWorkflowArrayOutwardLedger();
        $ledger->claim( 9, 'hook:4', 'hook:4', 'other-job', true );
        $ledger->markDelivered( 9, 'hook:4', 'hook:4' );
        $result = $this->go( $this->gated( true, $ledger ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array(), $this->requests );
        self::assertSame( array(), $this->rows );
    }

    public function testSwitchOnSendsAndMarksSent(): void
    {
        $this->go( $this->gated( true ) );
        self::assertSame( 'sent', $this->rows[0]->outcome );
    }

    public function testNon2xxIsFailed(): void
    {
        $this->go( $this->handler( $this->hook(), array( 500, 'x', '' ) ) );
        self::assertSame( 'failed', $this->rows[0]->outcome );
    }

    const KEY = 'callback-key-0123456789abcdef0123456789';

    private function callbackHandler( array $settings, string $stage = 'published', ?expWorkflowHook $hook = null ): expWorkflowWebhookHandler
    {
        $source = function ( $uuid ) use ( $stage )
        {
            $i = new expWorkflowInstance();
            $i->uuid = $uuid;
            $i->stage = $stage;
            $i->entered = 1000;
            $d = new expWorkflowDefinition( array( 'identifier' => 'news', 'transitions' => array(
                array( 'id' => 'delivered', 'from' => 'published', 'to' => 'done', 'by' => 'callback', 'hook' => 'h' ),
                array( 'id' => 'restored', 'from' => 'archived', 'to' => 'done', 'by' => 'callback', 'hook' => 'h' ) ) ) );
            return array( 'instance' => $i, 'definition' => $d );
        };
        return $this->handler( $hook ?? $this->hook(), array( 200, 'ok', '' ), $source, static function () use ( $settings ) { return $settings; } );
    }

    private function sentBody(): array
    {
        return json_decode( $this->requests[0]['body'], true );
    }

    public function testCallbacksBlockIsSent(): void
    {
        $handler = $this->callbackHandler( array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => 'https://admin.example' ) );
        $this->go( $handler );
        $cb = $this->sentBody()['callbacks'];
        self::assertSame( 'delivered', $cb[0]['transition'] );
        self::assertSame( 'https://admin.example/expworkflow/callback/inst-1', $cb[0]['url'] );
        self::assertSame( expWorkflowCallbackToken::make( self::KEY, 'inst-1', 'delivered', 1000, $cb[0]['expires_at'] ), $cb[0]['token'] );
        self::assertSame( 1000 + 7 * 86400, $cb[0]['expires_at'] );
    }

    public function testRetryCarriesTheSameToken(): void
    {
        $handler = $this->callbackHandler( array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => 'https://admin.example' ) );
        $this->go( $handler, array(), 1 );
        $this->go( $handler, array(), 2 );
        self::assertSame( json_decode( $this->requests[0]['body'], true )['callbacks'], json_decode( $this->requests[1]['body'], true )['callbacks'] );
    }

    public function testCallbacksTemplatePlaceholder(): void
    {
        $handler = $this->callbackHandler( array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => 'https://admin.example' ), 'published', $this->hook( true, '{"cb":{{callbacks}}}' ) );
        $this->go( $handler );
        self::assertSame( array( 'delivered' ), array_column( $this->sentBody()['cb'], 'transition' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'noBlockCases' )]
    public function testBlockLeftOut( array $settings, string $stage ): void
    {
        $handler = $this->callbackHandler( $settings, $stage );
        $this->go( $handler );
        self::assertCount( 1, $this->requests );
        self::assertArrayNotHasKey( 'callbacks', $this->sentBody() );
    }

    public static function noBlockCases(): array
    {
        return array(
            'no key' => array( array( 'enabled' => true, 'key' => null, 'baseUrl' => 'https://a.example' ), 'published' ),
            'empty base url' => array( array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => '' ), 'published' ),
            'key equals hook secret' => array( array( 'enabled' => true, 'key' => self::SECRET, 'baseUrl' => 'https://a.example' ), 'published' ),
            'callbacks disabled' => array( array( 'enabled' => false, 'key' => self::KEY, 'baseUrl' => 'https://a.example' ), 'published' ),
            'instance left the stage' => array( array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => 'https://a.example' ), 'archived' ),
        );
    }

    public function testKeyEqualsHookSecretLogsAndOmitsBlock(): void
    {
        $this->go( $this->callbackHandler( array( 'enabled' => true, 'key' => self::SECRET, 'baseUrl' => 'https://a.example' ) ) );
        self::assertArrayNotHasKey( 'callbacks', $this->sentBody() );
        self::assertContains( 'error: token key equals the secret of hook h', $this->logs );
    }

    public function testEnabledWithoutKeyOrSourceAnswerLogsWarning(): void
    {
        $this->go( $this->callbackHandler( array( 'enabled' => true, 'key' => null, 'baseUrl' => 'https://a.example' ) ) );
        self::assertSame( array( 'warning: callbacks not offered to hook h: the token key does not resolve' ), $this->logs );

        $this->logs = array();
        $handler = $this->handler( $this->hook(), array( 200, 'ok', '' ), static function () { return null; },
            static function () { return array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => 'https://a.example' ); } );
        $this->go( $handler );
        self::assertSame( array( 'warning: callbacks not offered to hook h: the instance or its definition could not be loaded' ), $this->logs );

        $this->logs = array();
        $handler = $this->handler( $this->hook(), array( 200, 'ok', '' ), static function () { throw new RuntimeException( 'db down' ); },
            static function () { return array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => 'https://a.example' ); } );
        $this->go( $handler );
        self::assertCount( 1, $this->logs );
        self::assertStringStartsWith( 'warning: callbacks not offered to hook h', $this->logs[0] );
    }

    public function testEmptyBaseUrlLogsWarning(): void
    {
        $this->go( $this->callbackHandler( array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => '' ) ) );
        self::assertSame( array( 'warning: callbacks not offered to hook h: [Callback] BaseURL is empty' ), $this->logs );
    }

    public function testNoTokenIsStoredOrReturned(): void
    {
        $settings = array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => 'https://admin.example' );
        $probe = $this->callbackHandler( $settings );
        $this->go( $probe );
        $token = $this->sentBody()['callbacks'][0]['token'];
        $this->requests = array();

        // 5xx receiver echoing the request body
        $echo = $this->echoHandler( $settings, 500, null );
        $result = $this->go( $echo );
        self::assertSame( expQueueResult::RETRY, $result->outcome );
        self::assertStringContainsString( 'callbacks', $this->requests[0]['body'] );
        self::assertNotSame( '', $this->rows[0]->responseExcerpt );
        self::assertStringNotContainsString( $token, $this->rows[0]->responseExcerpt );
        self::assertStringNotContainsString( $token, $result->message );

        // transport error carrying the token
        $this->rows = array();
        $err = $this->echoHandler( $settings, 0, $token );
        $result = $this->go( $err );
        self::assertStringNotContainsString( $token, $result->message );
        self::assertStringNotContainsString( $token, $this->rows[0]->responseExcerpt );
    }

    private function echoHandler( array $settings, int $status, ?string $errorToken ): expWorkflowWebhookHandler
    {
        $transport = function ( $url, $body, $headers, $timeout, $address ) use ( $status, $errorToken )
        {
            $this->requests[] = array( 'url' => $url, 'body' => $body, 'headers' => $headers );
            return $errorToken !== null ? array( 0, '', 'failed sending ' . $errorToken ) : array( $status, $body, '' );
        };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        $source = function ( $uuid )
        {
            $i = new expWorkflowInstance();
            $i->uuid = $uuid;
            $i->stage = 'published';
            $i->entered = 1000;
            $d = new expWorkflowDefinition( array( 'identifier' => 'news', 'transitions' => array(
                array( 'id' => 'delivered', 'from' => 'published', 'to' => 'done', 'by' => 'callback', 'hook' => 'h' ) ) ) );
            return array( 'instance' => $i, 'definition' => $d );
        };
        return new expWorkflowWebhookHandler( $this->source( $this->hook() ), $sender, new expWorkflowWebhookSecret( array( 'main' => self::SECRET ) ),
            function ( expWorkflowDelivery $d ) { $this->rows[] = $d; }, static function () { return 5000; }, static function ( $u ) { return 9; },
            new expWorkflowOutwardGate( new expWorkflowArrayOutwardLedger(), static function () { return true; } ),
            $source, static function () use ( $settings ) { return $settings; } );
    }

    /**
     * The sender cuts the answer at EXCERPT_BYTES: a token echoed across the cut leaves only its head, which the
     * full-token replace does not see. D:add-workflow-inbound-callbacks/2
     */
    public function testTokenCutByTheExcerptLimitIsMasked(): void
    {
        $token = expWorkflowCallbackToken::make( self::KEY, 'inst-1', 'delivered', 1000, 1000 + 7 * 86400 );
        $head = substr( $token, 0, 30 );
        $tail = substr( $token, -20 );
        $answer = $tail . str_repeat( 'x', expWorkflowHttpSender::EXCERPT_BYTES - 30 - 20 ) . $head . substr( $token, 30 );
        $transport = function ( $url, $body, $headers, $timeout, $address ) use ( $answer )
        {
            $this->requests[] = array( 'url' => $url, 'body' => $body, 'headers' => $headers );
            return array( 500, $answer, '' );
        };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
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
        $settings = array( 'enabled' => true, 'key' => self::KEY, 'baseUrl' => 'https://admin.example' );
        $handler = new expWorkflowWebhookHandler( $this->source( $this->hook() ), $sender, new expWorkflowWebhookSecret( array( 'main' => self::SECRET ) ),
            function ( expWorkflowDelivery $d ) { $this->rows[] = $d; }, static function () { return 5000; }, static function ( $u ) { return 9; },
            new expWorkflowOutwardGate( new expWorkflowArrayOutwardLedger(), static function () { return true; } ),
            $source, static function () use ( $settings ) { return $settings; } );
        $this->go( $handler );
        self::assertSame( $token, $this->sentBody()['callbacks'][0]['token'] );
        $excerpt = $this->rows[0]->responseExcerpt;
        self::assertStringNotContainsString( $head, $excerpt, 'head of the token at the cut' );
        self::assertStringNotContainsString( $tail, $excerpt, 'tail of the token at the start' );
        self::assertStringEndsWith( expWorkflowWebhookSecret::MASK, $excerpt );
        self::assertStringStartsWith( expWorkflowWebhookSecret::MASK . 'xxx', $excerpt );
        self::assertLessThanOrEqual( expWorkflowHttpSender::EXCERPT_BYTES, strlen( $excerpt ) );
    }

    public function testDeliveryOffComputesNoToken(): void
    {
        $handler = new expWorkflowWebhookHandler( $this->source( $this->hook() ), null, new expWorkflowWebhookSecret( array( 'main' => self::SECRET ) ),
            function ( expWorkflowDelivery $d ) { $this->rows[] = $d; }, static function () { return 5000; }, static function ( $u ) { return 9; },
            new expWorkflowOutwardGate( new expWorkflowArrayOutwardLedger(), static function () { return false; } ),
            static function () { self::fail( 'instance read although nothing is sent' ); },
            static function () { self::fail( 'settings read although nothing is sent' ); } );
        $result = $this->go( $handler );
        self::assertSame( array(), $this->requests );
        self::assertSame( 'off', $this->rows[0]->outcome );
        self::assertNotNull( $result );
    }
}
