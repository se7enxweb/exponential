<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Handling an inbound callback: the order of checks and their answers. D:add-workflow-inbound-callbacks/6, /9
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowcallbackfakeports.php';

class expWorkflowCallbackServiceTest extends TestCase
{
    const ADDRESS = '198.51.100.23';
    const UUID = 'u-0001';
    const SECRET = 'hook-secret-0123456789abcdef012345';
    const NOW = 2000;

    /** @var expWorkflowCallbackFakePorts */
    private $ports;
    /** @var expWorkflowCallbackService */
    private $service;
    /** @var expWorkflowInstance */
    private $instance;

    protected function setUp(): void
    {
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'agency', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'delivered', 'from' => 'agency', 'to' => 'live', 'by' => 'callback', 'hook' => 'agency', 'expires' => 'P7D' ),
                array( 'id' => 'withdraw', 'from' => 'agency', 'to' => 'draft', 'by' => 'person' ),
                array( 'id' => 'other', 'from' => 'draft', 'to' => 'agency', 'by' => 'callback', 'hook' => 'agency' ),
            ),
        ) );
        $this->ports = new expWorkflowCallbackFakePorts( $definition );
        $this->ports->hooks['agency'] = new expWorkflowHook( array( 'id' => 1, 'name' => 'agency', 'url' => 'https://example.invalid/h', 'secret_ref' => 'agency', 'enabled' => true ) );
        $this->ports->secrets['agency'] = self::SECRET;
        $this->service = new expWorkflowCallbackService( $this->ports );
        $i = new expWorkflowInstance();
        $i->uuid = self::UUID;
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'agency';
        $i->modified = 1000;
        $i->entered = 1000;
        $this->instance = $this->ports->repo->insert( $i );
    }

    private function body( array $extra = array() ): string
    {
        $expires = expWorkflowCallbackOffer::expiresAt( 1000, 'P7D' );
        return json_encode( $extra + array( 'transition' => 'delivered',
            'token' => expWorkflowCallbackToken::make( $this->ports->key, self::UUID, 'delivered', 1000, $expires ), 'expires_at' => $expires ) );
    }

    private function headers( string $body, array $extra = array(), string $secret = self::SECRET, int $ts = self::NOW ): array
    {
        return $extra + array( 'X-Expworkflow-Timestamp' => (string) $ts,
            'X-Expworkflow-Signature' => 'sha256=' . hash_hmac( 'sha256', $ts . '.' . $body, $secret ) );
    }

    private function send( ?string $body = null, ?array $headers = null, string $method = 'POST', string $uuid = self::UUID, string $address = self::ADDRESS ): array
    {
        $body = $body ?? $this->body();
        return $this->service->handle( $method, $address, $headers ?? $this->headers( $body ), $body, $uuid, self::NOW );
    }

    private function stage(): string
    {
        return $this->ports->repo->load( $this->instance->id )->stage;
    }

    private function assertRefused( array $a, int $status, string $error, string $reason ): void
    {
        self::assertSame( $status, $a['status'] );
        self::assertSame( '{"error":"' . $error . '"}', $a['body'] );
        self::assertSame( $reason, $a['reason'] );
        self::assertSame( 'agency', $this->stage() );
    }

    // Scenario: Agency delivers (service part)
    public function testValidCallbackFiresAndAnswers(): void
    {
        $body = $this->body( array( 'note' => "Print files\x07 uploaded\nthanks" ) );
        $a = $this->send( $body, $this->headers( $body, array( 'x-expworkflow-request-id' => 'req-0001' ) ) );
        self::assertSame( 200, $a['status'] );
        self::assertSame( '{"result":"fired","instance":"u-0001","stage":"live"}', $a['body'] );
        self::assertSame( '', $a['reason'] );
        self::assertSame( 'live', $this->stage() );
        self::assertSame( array( 'callbackEntered' => 1000, 'requestId' => 'req-0001', 'comment' => "Print files uploaded\nthanks",
            'hook' => 'agency', 'now' => self::NOW ), $this->ports->fired[0] );
        $h = $this->ports->repo->history( $this->instance->id )[0];
        self::assertSame( array( 'callback', 0, "Print files uploaded\nthanks", 'req-0001' ), array( $h->firedBy, (int) $h->userId, $h->note, $h->jobUuid ) );
        self::assertSame( array(), $this->ports->log, 'accepted requests are not logged here' );
    }

    // Scenario: Same request again
    public function testSameRequestAgainIsRefused(): void
    {
        $body = $this->body();
        self::assertSame( 200, $this->send( $body )['status'] );
        $a = $this->send( $body );
        // The instance left the waiting stage (and finished): refused, and it does not move again.
        self::assertContains( $a['status'], array( 401, 409 ) );
        self::assertContains( $a['body'], array( '{"error":"invalid_request"}', '{"error":"not_valid"}' ) );
        self::assertSame( 'live', $this->stage() );
        self::assertCount( 1, $this->ports->repo->history( $this->instance->id ) );
    }

    public function testStaleClaimIsMappedToUsed(): void
    {
        // Another request claimed the row between our checks and the fire.
        $this->ports->repo->claimCallback( $this->instance->id, 'delivered', 1000, 'other-req', 1500 );
        $this->assertRefused( $this->send(), 409, 'not_valid', 'used' );
        self::assertSame( 1, $this->ports->failures[self::UUID] );
    }

    // Scenario: Wrong signature
    public function testWrongSignatureAnswersLikeAnUnknownInstance(): void
    {
        $body = $this->body();
        $wrong = $this->service->handle( 'POST', self::ADDRESS, $this->headers( $body, array(), 'another-secret' ), $body, self::UUID, self::NOW );
        $unknown = $this->service->handle( 'POST', self::ADDRESS, $this->headers( $body ), $body, 'u-9999', self::NOW );
        $this->assertRefused( $wrong, 401, 'invalid_request', 'signature' );
        self::assertSame( $wrong['status'], $unknown['status'] );
        self::assertSame( $wrong['body'], $unknown['body'] );
        self::assertSame( 'instance', $unknown['reason'] );
        self::assertNotContains( 'fire', $this->ports->calls );
    }

    public function testEveryStepFourFailureGivesTheSameBytes(): void
    {
        $this->ports->hooks['off'] = new expWorkflowHook( array( 'id' => 2, 'name' => 'off', 'url' => 'https://example.invalid/o', 'secret_ref' => 'agency', 'enabled' => false ) );
        $body = $this->body();
        $good = $this->headers( $body );
        $answers = array(
            $this->send( $body, $good, 'GET' ),
            $this->send( str_repeat( 'x', 20000 ) ),
            $this->send( '[1,2]' ),
            $this->send( $body, $good, 'POST', 'bad uuid!' ),
            $this->send( $body, $good, 'POST', 'u-9999' ),
            $this->send( $this->body( array( 'transition' => 'withdraw' ) ) ),
            $this->send( $this->body( array( 'transition' => 'nope' ) ) ),
            $this->send( $body, $this->headers( $body, array(), self::SECRET, self::NOW - 1000 ) ),
            $this->send( $body, array() ),
            $this->send( $body, $this->headers( $body, array(), 'wrong' ) ),
        );
        foreach ( $answers as $a )
        {
            self::assertSame( 401, $a['status'] );
            self::assertSame( '{"error":"invalid_request"}', $a['body'] );
        }
    }

    public function testReasonOfEachStepFourFailure(): void
    {
        $body = $this->body();
        $good = $this->headers( $body );
        self::assertSame( 'method', $this->send( $body, $good, 'GET' )['reason'] );
        self::assertSame( 'body', $this->send( str_repeat( 'x', 20000 ) )['reason'] );
        self::assertSame( 'body', $this->send( 'not json' )['reason'] );
        self::assertSame( 'body', $this->send( '[1,2]' )['reason'] );
        self::assertSame( 'instance', $this->send( $body, $good, 'POST', 'bad uuid!' )['reason'] );
        self::assertSame( 'instance', $this->send( $body, $good, 'POST', 'u-9999' )['reason'] );
        self::assertSame( 'instance', $this->send( $this->body( array( 'transition' => 'withdraw' ) ) )['reason'], 'not a callback transition' );
        self::assertSame( 'skew', $this->send( $body, $this->headers( $body, array(), self::SECRET, self::NOW + 301 ) )['reason'] );
        self::assertSame( 'skew', $this->send( $body, array() )['reason'] );
        self::assertSame( 'signature', $this->send( $body, $this->headers( $body, array(), 'wrong' ) )['reason'] );
        self::assertSame( 'signature', $this->send( $body, $this->headers( $body, array( 'X-Expworkflow-Signature' => 'sha256=00' ) ) )['reason'] );
        self::assertSame( 'agency', $this->stage() );
    }

    public function testHookMissingDisabledOrSecretProblemsAreRefusedAlike(): void
    {
        $body = $this->body();
        $h = $this->headers( $body );
        $this->ports->secrets = array();
        self::assertSame( 'instance', $this->send( $body, $h )['reason'], 'secret unresolvable' );
        $this->ports->secrets['agency'] = $this->ports->key;
        self::assertSame( 'instance', $this->send( $body, $this->headers( $body, array(), $this->ports->key ) )['reason'], 'secret equals the token key' );
        $this->ports->secrets['agency'] = self::SECRET;
        $this->ports->hooks['agency']->enabled = false;
        self::assertSame( 'instance', $this->send( $body, $h )['reason'], 'hook disabled' );
        unset( $this->ports->hooks['agency'] );
        self::assertSame( 'instance', $this->send( $body, $h )['reason'], 'hook missing' );
    }

    public function testInstanceNotRunningIsRefusedAsUnknown(): void
    {
        self::assertTrue( $this->ports->repo->setStatus( $this->ports->repo->load( $this->instance->id ), 'cancelled' ) );
        $this->assertRefusedAny( $this->send(), 401, 'invalid_request', 'instance' );
        self::assertNotContains( 'fire', $this->ports->calls );
    }

    private function assertRefusedAny( array $a, int $status, string $error, string $reason ): void
    {
        self::assertSame( $status, $a['status'] );
        self::assertSame( '{"error":"' . $error . '"}', $a['body'] );
        self::assertSame( $reason, $a['reason'] );
    }

    // Scenario: Stage moved on
    public function testStageMovedOnIsNotValid(): void
    {
        $r = $this->ports->engine->fire( $this->ports->repo->load( $this->instance->id ), $this->ports->definition, 'withdraw', 'system', array( 'now' => 1500 ) );
        self::assertTrue( $r->ok, $r->reason );
        $a = $this->send();
        self::assertSame( 409, $a['status'] );
        self::assertSame( '{"error":"not_valid"}', $a['body'] );
        self::assertSame( 'stage_left', $a['reason'] );
        self::assertSame( 'draft', $this->ports->repo->load( $this->instance->id )->stage );
    }

    public function testTransitionNotLeavingTheCurrentStage(): void
    {
        $body = $this->body( array( 'transition' => 'other', 'token' => expWorkflowCallbackToken::make( $this->ports->key, self::UUID, 'other', 1000, 99999 ), 'expires_at' => 99999 ) );
        $this->assertRefused( $this->send( $body ), 409, 'not_valid', 'stage_left' );
    }

    public function testReenteredStageEndsTheToken(): void
    {
        // The same stage entered again later: a token minted for entered 1000 does not fit entered 1500.
        $i = new expWorkflowInstance();
        $i->uuid = 'u-0002';
        $i->objectId = 8;
        $i->version = 1;
        $i->stage = 'agency';
        $i->modified = 1500;
        $i->entered = 1500;
        $this->ports->repo->insert( $i );
        $expires = 99999;
        $body = json_encode( array( 'transition' => 'delivered', 'expires_at' => $expires,
            'token' => expWorkflowCallbackToken::make( $this->ports->key, 'u-0002', 'delivered', 1000, $expires ) ) );
        $a = $this->send( $body, null, 'POST', 'u-0002' );
        self::assertSame( array( 409, 'token' ), array( $a['status'], $a['reason'] ) );
        self::assertSame( 'agency', $this->ports->repo->loadByUuid( 'u-0002' )->stage );
    }

    // Scenario: Expired token
    public function testExpiredTokenIsRefused(): void
    {
        $expires = 1500;
        $body = json_encode( array( 'transition' => 'delivered', 'expires_at' => $expires,
            'token' => expWorkflowCallbackToken::make( $this->ports->key, self::UUID, 'delivered', 1000, $expires ) ) );
        $this->assertRefused( $this->send( $body ), 409, 'not_valid', 'expired' );
    }

    public function testWrongTokenOrExpiresAtIsRefused(): void
    {
        $this->assertRefused( $this->send( $this->body( array( 'token' => str_repeat( 'a', 43 ) ) ) ), 409, 'not_valid', 'token' );
        $this->assertRefused( $this->send( $this->body( array( 'expires_at' => 99999999 ) ) ), 409, 'not_valid', 'token' );
        $this->assertRefused( $this->send( $this->body( array( 'expires_at' => 'soon' ) ) ), 409, 'not_valid', 'token' );
        $this->assertRefused( $this->send( $this->body( array( 'token' => array( 'x' ) ) ) ), 409, 'not_valid', 'token' );
    }

    public function testStringExpiresAtIsCastToInt(): void
    {
        $expires = (string) expWorkflowCallbackOffer::expiresAt( 1000, 'P7D' );
        self::assertSame( 200, $this->send( $this->body( array( 'expires_at' => $expires ) ) )['status'] );
    }

    // Scenario: Switched off
    public function testSwitchedOffAnswersNotFoundBeforeAnythingElse(): void
    {
        $body = $this->body();
        $this->ports->enabled = false;
        $a = $this->send( $body );
        $this->assertRefused( $a, 404, 'not_found', 'disabled' );
        self::assertSame( array(), $this->ports->calls, 'no limiter, no lookup' );
        $this->ports->enabled = true;
        $this->ports->key = null;
        $this->assertRefused( $this->send( $body ), 404, 'not_found', 'disabled' );
        $this->ports->key = 'short';
        $this->assertRefused( $this->send( $body ), 404, 'not_found', 'disabled' );
    }

    // Scenario: Flood from one address
    public function testFloodFromOneAddressIsTooMany(): void
    {
        $this->ports->addressLimit = 2;
        $this->send( 'not json' );
        $this->send( 'not json' );
        $lookups = count( array_keys( $this->ports->calls, 'instance' ) );
        $a = $this->send();
        $this->assertRefused( $a, 429, 'too_many', 'rate_address' );
        self::assertCount( $lookups, array_keys( $this->ports->calls, 'instance' ), 'the instance is not touched' );
        self::assertNotContains( 'fire', $this->ports->calls );
    }

    public function testFailuresPerInstanceAreCountedAndLimited(): void
    {
        $this->ports->failureLimit = 3;
        for ( $n = 0; $n < 3; $n++ )
            self::assertSame( 'signature', $this->send( null, $this->headers( $this->body(), array(), 'wrong' ) )['reason'] );
        self::assertSame( 3, $this->ports->failures[self::UUID] );
        // even a valid request is refused now, before anything is verified
        $a = $this->send();
        $this->assertRefused( $a, 429, 'too_many', 'rate_instance' );
        self::assertSame( 3, $this->ports->failures[self::UUID], 'a rate refusal counts no failure' );
    }

    public function testFailuresOfMalformedUuidsAreNotCounted(): void
    {
        $this->send( null, null, 'POST', 'bad uuid!' );
        $this->send( null, null, 'POST', '' );
        self::assertSame( array(), $this->ports->failures );
    }

    public function testStepFiveRefusalsCountAsFailures(): void
    {
        $this->send( $this->body( array( 'token' => str_repeat( 'a', 43 ) ) ) );
        self::assertSame( 1, $this->ports->failures[self::UUID] );
    }

    // Scenario: Log after a refusal
    public function testLogLineCarriesReasonAddressAndUuidOnly(): void
    {
        $note = 'secret-note-text';
        $body = $this->body( array( 'note' => $note ) );
        $headers = $this->headers( $body, array(), 'wrong' );
        $this->service->handle( 'POST', self::ADDRESS, $headers, $body, self::UUID, self::NOW );
        self::assertSame( array( array( 401, 'signature', self::ADDRESS, self::UUID ) ), $this->ports->log );
        $line = json_encode( $this->ports->log );
        $data = json_decode( $body, true );
        foreach ( array( $data['token'], $headers['X-Expworkflow-Signature'], $body, $note ) as $secret )
            self::assertStringNotContainsString( (string) $secret, $line );
    }

    public function testMalformedUuidIsNotLogged(): void
    {
        $this->send( null, null, 'POST', "bad\nuuid" );
        self::assertSame( '', $this->ports->log[0][3] );
    }

    public function testEveryRefusalIsLogged(): void
    {
        $this->send( null, null, 'GET' );
        $this->send( null, null, 'POST', 'u-9999' );
        $this->ports->enabled = false;
        $this->send();
        self::assertSame( array( 'method', 'instance', 'disabled' ), array_column( $this->ports->log, 1 ) );
    }

    public function testBrokenLogDoesNotChangeTheAnswer(): void
    {
        $this->ports->throwInLog = true;
        $this->assertRefused( $this->send( null, array() ), 401, 'invalid_request', 'skew' );
    }

    /** A fault while counting (or pruning counters) must not turn the uniform refusal into a 500. D:add-workflow-inbound-callbacks/6 */
    public function testBrokenFailureCounterDoesNotChangeTheAnswer(): void
    {
        $this->ports->throwInRecord = true;
        $this->assertRefused( $this->send( null, array() ), 401, 'invalid_request', 'skew' );
        self::assertSame( array( 'skew' ), array_column( $this->ports->log, 1 ), 'the refusal is still logged' );
        $this->assertRefused( $this->send( $this->body( array( 'token' => 'wrong' ) ) ), 409, 'not_valid', 'token' );
    }

    public function testReasonsAreTheFixedList(): void
    {
        self::assertSame( array( 'disabled', 'rate_address', 'rate_instance', 'method', 'body', 'instance', 'signature', 'skew', 'token', 'expired', 'stage_left', 'used' ),
            expWorkflowCallbackService::REASONS );
        // every reason the service returns is on the list
        $this->ports->addressLimit = 1000;
        $seen = array();
        $body = $this->body();
        foreach ( array( $this->send( $body, null, 'GET' ), $this->send( 'x' ), $this->send( $body, array() ), $this->send( $this->body( array( 'token' => 'x' ) ) ) ) as $a )
            $seen[] = $a['reason'];
        self::assertSame( array(), array_diff( $seen, expWorkflowCallbackService::REASONS ) );
    }

    public function testGetIsRefusedLikeAnyOtherFailure(): void
    {
        $body = $this->body();
        $a = $this->send( $body, null, 'GET' );
        $this->assertRefused( $a, 401, 'invalid_request', 'method' );
        self::assertNotContains( 'fire', $this->ports->calls );
    }

    public function testBodyOverTheLimitIsRefused(): void
    {
        $this->ports->maxBody = 50;
        $this->assertRefused( $this->send(), 401, 'invalid_request', 'body' );
    }

    public function testNoteIsCutAndCleaned(): void
    {
        self::assertSame( str_repeat( 'a', 1000 ), expWorkflowCallbackService::cleanNote( str_repeat( 'a', 1500 ) ) );
        self::assertSame( str_repeat( 'ä', 1000 ), expWorkflowCallbackService::cleanNote( str_repeat( 'ä', 1001 ) ) );
        self::assertSame( "a\nb", expWorkflowCallbackService::cleanNote( "a\x00\x1b\r\n\x7fb" ) );
        // C1 controls and bidi/direction marks could reorder or hide text in the history. D:add-workflow-inbound-callbacks/5
        self::assertSame( 'abcdefgh', expWorkflowCallbackService::cleanNote(
            "a\u{0080}b\u{009F}c\u{200E}d\u{200F}e\u{202A}\u{202E}f\u{2066}\u{2069}g\u{0085}h" ) );
        self::assertSame( 'äöü – ok', expWorkflowCallbackService::cleanNote( 'äöü – ok' ) );
        self::assertSame( '', expWorkflowCallbackService::cleanNote( array( 'x' ) ) );
        self::assertSame( '', expWorkflowCallbackService::cleanNote( 12 ) );
    }

    public function testRequestIdFromTheHeaderOrGenerated(): void
    {
        $body = $this->body();
        $this->send( $body, $this->headers( $body, array( 'X-EXPWORKFLOW-REQUEST-ID' => 'abc-123' ) ) );
        self::assertSame( 'abc-123', $this->ports->fired[0]['requestId'] );
    }

    public function testBadRequestIdIsReplacedByAUuidOfAtMost36Characters(): void
    {
        $body = $this->body();
        $this->send( $body, $this->headers( $body, array( 'x-expworkflow-request-id' => str_repeat( 'a', 40 ) ) ) );
        $id = $this->ports->fired[0]['requestId'];
        self::assertSame( 1, preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $id ) );
        self::assertLessThanOrEqual( 36, strlen( $id ) );
    }

    public function testNoRequestIdHeaderGetsAGeneratedOne(): void
    {
        $this->send();
        self::assertSame( 36, strlen( $this->ports->fired[0]['requestId'] ) );
    }

    public function testHeaderNamesAreCaseInsensitive(): void
    {
        $body = $this->body();
        $h = array( 'x-expworkflow-timestamp' => (string) self::NOW,
            'X-EXPWORKFLOW-SIGNATURE' => 'sha256=' . hash_hmac( 'sha256', self::NOW . '.' . $body, self::SECRET ) );
        self::assertSame( 200, $this->send( $body, $h )['status'] );
    }
}
