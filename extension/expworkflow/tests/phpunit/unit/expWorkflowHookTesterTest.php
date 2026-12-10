<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The webhook test button without kernel or network. D:add-workflow-webhooks-and-importers/8
 */
use PHPUnit\Framework\TestCase;

class expWorkflowHookTesterTest extends TestCase
{
    const SECRET = 'topsecret-value';

    private $requests = array();
    private $rows = array();

    protected function setUp(): void
    {
        $this->requests = array();
        $this->rows = array();
    }

    private function hook( string $ref = 'main' ): expWorkflowHook
    {
        return new expWorkflowHook( array( 'id' => 4, 'name' => 'h', 'url' => 'https://hooks.example/in', 'secret_ref' => $ref,
            'enabled' => true, 'payload_tpl' => '', 'events' => array( array( 'definition' => '*' ) ) ) );
    }

    private function tester( array $answer ): expWorkflowHookTester
    {
        $transport = function ( $url, $body, $headers, $timeout, $address ) use ( $answer )
        {
            $this->requests[] = array( 'body' => $body, 'headers' => $headers );
            return $answer;
        };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        return new expWorkflowHookTester( $sender, new expWorkflowWebhookSecret( array( 'main' => self::SECRET ) ),
            function ( expWorkflowDelivery $d ) { $this->rows[] = $d; }, static function () { return 5000; } );
    }

    public function testSendsSamplePayloadSignedAndStoresOneRow(): void
    {
        $result = $this->tester( array( 202, 'accepted', '' ) )->test( $this->hook() );
        self::assertSame( 202, $result['status_code'] );
        self::assertSame( 'accepted', $result['excerpt'] );
        self::assertCount( 1, $this->requests );
        $payload = json_decode( $this->requests[0]['body'], true );
        self::assertSame( 'test', $payload['fired_by'] );
        self::assertSame( 'test', $payload['instance'] );
        self::assertContains( 'X-Expworkflow-Signature: sha256=' . hash_hmac( 'sha256', $this->requests[0]['body'], self::SECRET ),
            $this->requests[0]['headers'] );
        self::assertCount( 1, $this->rows );
        self::assertSame( array( 4, 0, '', 202, 1, 5000 ), array( $this->rows[0]->hookId, $this->rows[0]->instanceId,
            $this->rows[0]->jobUuid, $this->rows[0]->statusCode, $this->rows[0]->attempt, $this->rows[0]->created ) );
    }

    public function testSecretIsMaskedAndExcerptCut(): void
    {
        $result = $this->tester( array( 200, 'echo ' . self::SECRET . str_repeat( 'x', 5000 ), '' ) )->test( $this->hook() );
        self::assertStringNotContainsString( self::SECRET, $result['excerpt'] );
        self::assertLessThanOrEqual( expWorkflowHttpSender::EXCERPT_BYTES, strlen( $result['excerpt'] ) );
        self::assertSame( $result['excerpt'], $this->rows[0]->responseExcerpt );
    }

    public function testTransportErrorGivesStatusZero(): void
    {
        $result = $this->tester( array( 0, '', 'connection refused' ) )->test( $this->hook() );
        self::assertSame( 0, $result['status_code'] );
        self::assertStringContainsString( 'connection refused', $result['excerpt'] );
        self::assertSame( 0, $this->rows[0]->statusCode );
    }

    public function testMissingSecretSendsNothing(): void
    {
        $result = $this->tester( array( 200, 'ok', '' ) )->test( $this->hook( 'nope' ) );
        self::assertSame( 0, $result['status_code'] );
        self::assertStringContainsString( 'does not resolve', $result['excerpt'] );
        self::assertSame( array(), $this->requests );
        self::assertSame( array(), $this->rows );
    }

    public function testSiteEventHookSendsEventSampleAndStoresEvent(): void
    {
        $registry = new expWorkflowSiteEvents( array( 'List' => array( 'crm.subscribed' ),
            'blocks' => array( 'crm.subscribed' => array( 'Sample' => '{"list":{"id":7},"version":9}' ) ) ) );
        $hook = new expWorkflowHook( array( 'id' => 4, 'name' => 'h', 'url' => 'https://hooks.example/in', 'secret_ref' => 'main',
            'enabled' => true, 'payload_tpl' => '', 'events' => array( array( 'event' => 'crm.subscribed' ), array( 'event' => 'crm.other' ) ) ) );
        $transport = function ( $url, $body, $headers ) { $this->requests[] = array( 'body' => $body, 'headers' => $headers ); return array( 202, 'ok', '' ); };
        $sender = new expWorkflowHttpSender( false, array(), 10, static function () { return array( '93.184.216.34' ); }, $transport );
        $tester = new expWorkflowHookTester( $sender, new expWorkflowWebhookSecret( array( 'main' => self::SECRET ) ),
            function ( expWorkflowDelivery $d ) { $this->rows[] = $d; }, static function () { return 5000; }, $registry );

        $tester->test( $hook );

        $payload = json_decode( $this->requests[0]['body'], true );
        self::assertSame( 'crm.subscribed', $payload['event'] );
        self::assertTrue( $payload['test'] );
        self::assertSame( 1, $payload['version'] );
        self::assertSame( array( 'id' => 7 ), $payload['list'] );
        self::assertContains( 'X-Expworkflow-Event: crm.subscribed', $this->requests[0]['headers'] );
        self::assertArrayNotHasKey( 'fired_by', $payload );
        self::assertSame( 'crm.subscribed', $this->rows[0]->event );
    }

    public function testTransitionHookKeepsTransitionBehaviourAndNoEvent(): void
    {
        $this->tester( array( 202, 'ok', '' ) )->test( $this->hook() );
        self::assertSame( '', $this->rows[0]->event );
        self::assertArrayNotHasKey( 'test', json_decode( $this->requests[0]['body'], true ) );
    }
}
