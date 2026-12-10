<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Showing and deciding a mail link: the order of checks and their answers. D:add-workflow-mail-approval-links/6, /8
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowmaillinkfakeports.php';

class expWorkflowMailLinkServiceTest extends TestCase
{
    const ADDRESS = '198.51.100.23';

    /** @var expWorkflowMailLinkFakePorts */
    private $ports;
    /** @var expWorkflowMailLinkService */
    private $service;
    /** @var expWorkflowInstance */
    private $instance;

    private static function definition( bool $quorum = false ): expWorkflowDefinition
    {
        $approve = array( 'id' => 'approve', 'name' => 'Approve', 'from' => 'review', 'to' => 'live', 'by' => 'person', 'roles' => array( 4 ) );
        if ( $quorum )
            $approve['quorum'] = array( 'min' => 2 );
        return new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News review', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Legal review', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
                $approve,
                array( 'id' => 'send_back', 'name' => 'Send back', 'from' => 'review', 'to' => 'draft', 'by' => 'person',
                       'roles' => array( 4 ), 'comment' => 'required' ),
            ),
        ) );
    }

    private function boot( bool $quorum = false ): void
    {
        $this->ports = new expWorkflowMailLinkFakePorts( self::definition( $quorum ) );
        $this->service = new expWorkflowMailLinkService( $this->ports );
        $i = new expWorkflowInstance();
        $i->uuid = 'u-0001';
        $i->objectId = 7;
        $i->version = 1;
        $i->stage = 'review';
        $i->modified = 1000;
        $i->entered = 1000;
        $this->instance = $this->ports->repo->insert( $i );
    }

    protected function setUp(): void
    {
        $this->boot();
    }

    private function token( array $claims = array() ): string
    {
        return expWorkflowMailLinkToken::make( $this->ports->key, $claims + array( 'i' => 'u-0001', 'e' => 1000, 'u' => 9, 't' => 'approve', 'x' => 5000 ) );
    }

    private function stage(): string
    {
        return $this->ports->repo->load( $this->instance->id )->stage;
    }

    private function assertNoEngine(): void
    {
        self::assertNotContains( 'fire', $this->ports->methods() );
        self::assertNotContains( 'available', $this->ports->methods() );
    }

    private function assertAnswer( array $answer, int $status, string $outcome, string $message ): void
    {
        self::assertSame( $status, $answer['status'] );
        self::assertSame( $outcome, $answer['outcome'] );
        self::assertSame( $message, $answer['message'] );
    }

    // Scenario: Mail scanner follows the link
    public function testShowRendersTheConfirmationAndChangesNothing(): void
    {
        $token = $this->token();
        foreach ( array( 1, 2, 3 ) as $n )
        {
            $answer = $this->service->show( $token, self::ADDRESS );
            $this->assertAnswer( $answer, 200, 'confirm', '' );
            self::assertSame( '', $answer['error'] );
            self::assertSame( array( 'content' => 'Annual report', 'stage' => 'Legal review', 'workflow' => 'News review',
                'transition' => 'Approve', 'transitionId' => 'approve', 'user' => 'Ann Approver', 'commentRequired' => false,
                'votes' => 0, 'needed' => 0 ), $answer['page'] );
        }
        $this->assertNoEngine();
        self::assertNotContains( 'asUser', $this->ports->methods() );
        self::assertSame( 'review', $this->stage() );
        self::assertSame( array(), $this->ports->repo->history( $this->instance->id ) );
        self::assertFalse( $this->ports->repo->mailLinkUsed( $this->instance->id, 1000, 9 ) );
        self::assertSame( array(), $this->ports->log );
        // the link still works for the approver
        $this->assertAnswer( $this->service->decide( $token, self::ADDRESS, '' ), 200, 'fired', 'mail_link_fired' );
    }

    public function testShowCarriesTheVoteStateOfAQuorumTransition(): void
    {
        $this->boot( true );
        $this->ports->repo->saveVote( $this->instance->id, 'review', 'approve', 12, '', 1500 );
        $answer = $this->service->show( $this->token(), self::ADDRESS );
        self::assertSame( 1, $answer['page']['votes'] );
        self::assertSame( 2, $answer['page']['needed'] );
        $this->assertNoEngine();
    }

    // Scenario: Comment required
    public function testCommentRequiredAsksForTheCommentAndFiresNothing(): void
    {
        $token = $this->token( array( 't' => 'send_back' ) );
        self::assertTrue( $this->service->show( $token, self::ADDRESS )['page']['commentRequired'] );
        $answer = $this->service->decide( $token, self::ADDRESS, "  \n" );
        $this->assertAnswer( $answer, 200, 'confirm', '' );
        self::assertSame( expWorkflowRuntimeActions::errorKey( 'comment_required' ), $answer['error'] );
        self::assertSame( 'Send back', $answer['page']['transition'] );
        self::assertNotContains( 'fire', $this->ports->methods() );
        self::assertSame( 'review', $this->stage() );
        self::assertFalse( $this->ports->repo->mailLinkUsed( $this->instance->id, 1000, 9 ) );
        // with the comment it goes through
        $this->assertAnswer( $this->service->decide( $token, self::ADDRESS, 'Fix the figures' ), 200, 'fired', 'mail_link_fired' );
        self::assertSame( 'draft', $this->stage() );
    }

    // Scenario: Approve from the mail
    public function testApproveFromTheMailFiresAsTheApprover(): void
    {
        $answer = $this->service->decide( $this->token(), self::ADDRESS, 'Fine by legal' );
        $this->assertAnswer( $answer, 200, 'fired', 'mail_link_fired' );
        self::assertSame( 'live', $this->stage() );
        $history = $this->ports->repo->history( $this->instance->id );
        self::assertCount( 1, $history );
        self::assertSame( array( 'mail', 9, 'Fine by legal' ), array( $history[0]->firedBy, $history[0]->userId, $history[0]->note ) );
        self::assertTrue( $this->ports->repo->mailLinkUsed( $this->instance->id, 1000, 9 ) );
        // everything that depends on the user ran as the user of the link
        foreach ( $this->ports->calls as $call )
        {
            if ( in_array( $call[0], array( 'canRead', 'personOptions', 'available', 'fire' ), true ) )
                self::assertSame( 9, $call[1], $call[0] );
        }
        self::assertSame( 0, $this->ports->current );
        self::assertSame( array(), $this->ports->log );
    }

    // Scenario: One vote of a quorum (the page says how many are in)
    public function testOneVoteOfAQuorumSaysHowManyVotesAreIn(): void
    {
        $this->boot( true );
        $answer = $this->service->decide( $this->token(), self::ADDRESS, '' );
        $this->assertAnswer( $answer, 200, 'voted', 'mail_link_voted' );
        self::assertSame( array( '%votes' => 1, '%needed' => 2 ), $answer['args'] );
        self::assertSame( 'review', $this->stage() );
    }

    // Scenario: Rights removed meanwhile
    public function testRightsRemovedMeanwhileFireNothing(): void
    {
        $this->ports->roles[9] = array();
        $answer = $this->service->decide( $this->token(), self::ADDRESS, 'ok' );
        $this->assertAnswer( $answer, 403, 'refused', 'mail_link_refused' );
        self::assertSame( expWorkflowRuntimeActions::errorKey( 'permission' ), $answer['error'] );
        self::assertNotContains( 'fire', $this->ports->methods() );
        self::assertSame( 'review', $this->stage() );
        self::assertSame( array( array( 'refused:permission', 'u-0001', 9 ) ), $this->ports->log );
    }

    public function testRightsCountBeforeTheCommentRule(): void
    {
        $this->ports->roles[9] = array();
        $answer = $this->service->decide( $this->token( array( 't' => 'send_back' ) ), self::ADDRESS, '' );
        self::assertSame( expWorkflowRuntimeActions::errorKey( 'permission' ), $answer['error'] );
    }

    public function testReadAccessRemovedMeanwhileFiresNothing(): void
    {
        $this->ports->readable[9] = false;
        $answer = $this->service->decide( $this->token(), self::ADDRESS, 'ok' );
        $this->assertAnswer( $answer, 403, 'refused', 'mail_link_refused' );
        self::assertSame( expWorkflowRuntimeActions::errorKey( 'permission' ), $answer['error'] );
        $this->assertNoEngine();
        self::assertSame( array( array( 'refused:permission', 'u-0001', 9 ) ), $this->ports->log );
    }

    /** @return array[] engine reason, status, message, log reason */
    public static function engineRefusals(): array
    {
        return array(
            'outdated' => array( 'outdated', 409, 'mail_link_refused', 'refused:outdated' ),
            'already_voted' => array( 'already_voted', 409, 'mail_link_refused', 'refused:already_voted' ),
            'stale' => array( 'stale', 409, 'mail_link_refused', 'refused:stale' ),
            'permission' => array( 'permission', 403, 'mail_link_refused', 'refused:permission' ),
            'already_used' => array( 'already_used', 410, 'mail_link_used', 'refused:already_used' ),
            'source' => array( 'source', 410, 'mail_link_decided', 'refused:source' ),
            'not_running' => array( 'not_running', 410, 'mail_link_decided', 'refused:not_running' ),
            'wrong_stage' => array( 'wrong_stage', 410, 'mail_link_decided', 'refused:wrong_stage' ),
            'unknown_transition' => array( 'unknown_transition', 409, 'mail_link_refused', 'refused:unknown_transition' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'engineRefusals' )]
    public function testARefusalOfTheEngineMapsToTheTabText( string $reason, int $status, string $message, string $log ): void
    {
        $this->ports->fireReason = $reason;
        $answer = $this->service->decide( $this->token(), self::ADDRESS, 'ok' );
        $this->assertAnswer( $answer, $status, 'refused', $message );
        self::assertSame( expWorkflowRuntimeActions::errorKey( $reason ), $answer['error'] );
        self::assertSame( array( array( $log, 'u-0001', 9 ) ), $this->ports->log );
    }

    // Scenario: Stage moved on (D8 row 4)
    public function testStageMovedOnIsAlreadyDecided(): void
    {
        $token = $this->token();
        $this->ports->engine->fire( $this->instance, $this->ports->definition, 'send_back', 'person',
            array( 'userId' => 12, 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => array( 4 ), 'comment' => 'No', 'now' => 1500 ) );
        self::assertSame( 'draft', $this->stage() );
        foreach ( array( $this->service->show( $token, self::ADDRESS ), $this->service->decide( $token, self::ADDRESS, 'ok' ) ) as $answer )
        {
            $this->assertAnswer( $answer, 410, 'refused', 'mail_link_decided' );
            self::assertNull( $answer['page'] );
        }
        $this->assertNoEngine();
        self::assertSame( array( array( 'decided', 'u-0001', 9 ), array( 'decided', 'u-0001', 9 ) ), $this->ports->log );
    }

    public function testStageEnteredAgainIsAlreadyDecided(): void
    {
        $answer = $this->service->show( $this->token( array( 'e' => 999 ) ), self::ADDRESS );
        $this->assertAnswer( $answer, 410, 'refused', 'mail_link_decided' );
    }

    public function testInstanceMissingOrEndedIsAlreadyDecided(): void
    {
        $this->assertAnswer( $this->service->show( $this->token( array( 'i' => 'u-gone' ) ), self::ADDRESS ), 410, 'refused', 'mail_link_decided' );
        $this->ports->repo->setStatus( $this->instance, 'cancelled' );
        $this->assertAnswer( $this->service->decide( $this->token(), self::ADDRESS, '' ), 410, 'refused', 'mail_link_decided' );
        $this->assertNoEngine();
    }

    // Scenario: Expired link (D8 row 3)
    public function testExpiredLinkPointsToTheTab(): void
    {
        $token = $this->token( array( 'x' => 1999 ) );
        foreach ( array( $this->service->show( $token, self::ADDRESS ), $this->service->decide( $token, self::ADDRESS, 'ok' ) ) as $answer )
            $this->assertAnswer( $answer, 410, 'refused', 'mail_link_expired' );
        $this->assertNoEngine();
        self::assertNotContains( 'instance', $this->ports->methods() );
        self::assertSame( 'review', $this->stage() );
    }

    // Scenario: Log after a refusal
    public function testLogAfterARefusalHasTheReasonAndNoLink(): void
    {
        $token = $this->token( array( 'x' => 1999 ) );
        $this->service->show( $token, self::ADDRESS );
        self::assertSame( array( array( 'expired', 'u-0001', 9 ) ), $this->ports->log );
        $this->assertLogClean( array( $token ) );
    }

    // Scenario: Tampered link (D8 row 2)
    public function testTamperedAndMalformedLinksGetTheSameAnswer(): void
    {
        $valid = $this->token();
        list( $claimsPart, $signature ) = explode( '.', $valid );
        $claims = json_decode( base64_decode( strtr( $claimsPart, '-_', '+/' ) ), true );
        $claims['t'] = 'send_back';
        $tampered = rtrim( strtr( base64_encode( json_encode( $claims ) ), '+/', '-_' ), '=' ) . '.' . $signature;
        $otherKey = expWorkflowMailLinkToken::make( str_repeat( 'z', 32 ), array( 'i' => 'u-0001', 'e' => 1000, 'u' => 9, 't' => 'approve', 'x' => 5000 ) );
        $tokens = array( 'tampered' => $tampered, 'malformed' => 'not-a-token', 'empty' => '', 'too long' => str_repeat( 'a', 600 ) . '.' . $signature,
                         'other key' => $otherKey, 'no dot' => $claimsPart );
        $answers = array();
        foreach ( $tokens as $name => $token )
        {
            $answers[$name . ' show'] = $this->service->show( $token, self::ADDRESS );
            $answers[$name . ' decide'] = $this->service->decide( $token, self::ADDRESS, 'ok' );
        }
        $this->ports->key = null;
        $answers['key unavailable'] = $this->service->show( $valid, self::ADDRESS );
        foreach ( $answers as $name => $answer )
        {
            self::assertSame( reset( $answers ), $answer, $name );
            $this->assertAnswer( $answer, 404, 'refused', 'mail_link_invalid' );
        }
        $this->assertNoEngine();
        self::assertNotContains( 'instance', $this->ports->methods() );
        foreach ( $this->ports->log as $line )
            self::assertSame( array( 'invalid', '', 0 ), $line );
        $this->assertLogClean( array_merge( array_values( $tokens ), array( $valid, $claimsPart, $signature ) ) );
    }

    public function testKeyUnavailableRefusesTheDecisionLikeAnyInvalidLink(): void
    {
        $token = $this->token();
        $invalid = $this->service->decide( 'not-a-token', self::ADDRESS, 'ok' );
        $this->ports->key = null;
        self::assertSame( $invalid, $this->service->decide( $token, self::ADDRESS, 'ok' ) );
        $this->assertNoEngine();
        self::assertSame( 'review', $this->stage() );
        self::assertSame( array( array( 'invalid', '', 0 ), array( 'invalid', '', 0 ) ), $this->ports->log );
    }

    /** @return array[] the port that throws, verified claims in the log */
    public static function failingPorts(): array
    {
        return array(
            'rate limiter' => array( 'allowRequest', false ),
            'repository' => array( 'instance', true ),
            'read access' => array( 'canRead', true ),
            'engine' => array( 'fire', true ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'failingPorts' )]
    public function testAFailureIsAGenericRefusalAndTheUserIsRestored( string $method, bool $verified ): void
    {
        $token = $this->token();
        $this->ports->throwIn = $method;
        $this->ports->throwMessage = 'failed for ' . $token . ' from ' . self::ADDRESS;
        $answer = $this->service->decide( $token, self::ADDRESS, 'ok' );
        $this->assertAnswer( $answer, 500, 'refused', 'mail_link_error' );
        self::assertSame( '', $answer['error'] );
        self::assertNull( $answer['page'] );
        self::assertSame( 0, $this->ports->current, 'the user before is back' );
        self::assertSame( 'review', $this->stage() );
        self::assertSame( array( $verified ? array( 'error', 'u-0001', 9 ) : array( 'error', '', 0 ) ), $this->ports->log );
        $this->assertLogClean( array( $token ) );
    }

    public function testAUserGoneWhenSwitchingGetsTheInvalidAnswer(): void
    {
        $invalid = $this->service->decide( 'not-a-token', self::ADDRESS, 'ok' );
        $this->ports->userGoneInAsUser = true;
        self::assertSame( $invalid, $this->service->decide( $this->token(), self::ADDRESS, 'ok' ) );
        $this->assertNoEngine();
        self::assertSame( 'review', $this->stage() );
        self::assertSame( array( array( 'invalid', '', 0 ), array( 'user', 'u-0001', 9 ) ), $this->ports->log );
    }

    public function testAFailureWhileShowingIsAGenericRefusal(): void
    {
        $this->ports->throwIn = 'contentName';
        $answer = $this->service->show( $this->token(), self::ADDRESS );
        $this->assertAnswer( $answer, 500, 'refused', 'mail_link_error' );
        self::assertSame( array( array( 'error', 'u-0001', 9 ) ), $this->ports->log );
        $this->assertNoEngine();
    }

    // D8 row 5
    public function testUserMissingOrDisabledGetsTheInvalidAnswer(): void
    {
        $invalid = $this->service->show( 'not-a-token', self::ADDRESS );
        $this->ports->users[9]['enabled'] = false;
        self::assertSame( $invalid, $this->service->show( $this->token(), self::ADDRESS ) );
        unset( $this->ports->users[9] );
        self::assertSame( $invalid, $this->service->decide( $this->token(), self::ADDRESS, 'ok' ) );
        $this->assertNoEngine();
        self::assertSame( array( array( 'invalid', '', 0 ), array( 'user', 'u-0001', 9 ), array( 'user', 'u-0001', 9 ) ), $this->ports->log );
    }

    // Scenario: Second link of the same mail (D8 row 6)
    public function testALinkDecisionOfThisEntryRefusesEveryLink(): void
    {
        $this->assertAnswer( $this->service->decide( $this->token(), self::ADDRESS, 'ok' ), 200, 'fired', 'mail_link_fired' );
        $this->boot();
        $this->ports->repo->claimMailLink( $this->instance->id, 1000, 9, 'approve', 1500 );
        $token = $this->token( array( 't' => 'send_back' ) );
        foreach ( array( $this->service->show( $token, self::ADDRESS ), $this->service->decide( $token, self::ADDRESS, 'No' ) ) as $answer )
            $this->assertAnswer( $answer, 410, 'refused', 'mail_link_used' );
        $this->assertNoEngine();
        self::assertSame( 'review', $this->stage() );
        self::assertSame( array( array( 'used', 'u-0001', 9 ), array( 'used', 'u-0001', 9 ) ), $this->ports->log );
    }

    // Scenario: Many attempts (D8 row 1)
    public function testManyAttemptsAreRefusedAsTooMany(): void
    {
        $this->ports->limit = 3;
        $token = $this->token();
        for ( $n = 0; $n < 3; $n++ )
            $this->assertAnswer( $this->service->show( $token, self::ADDRESS ), 200, 'confirm', '' );
        $calls = count( $this->ports->calls );
        foreach ( array( $this->service->show( $token, self::ADDRESS ), $this->service->decide( $token, self::ADDRESS, 'ok' ) ) as $answer )
        {
            $this->assertAnswer( $answer, 429, 'refused', 'mail_link_rate' );
            self::assertNull( $answer['page'] );
        }
        // nothing but the limiter was asked
        self::assertSame( array( 'allowRequest', 'allowRequest' ), array_slice( $this->ports->methods(), $calls ) );
        self::assertSame( array( array( 'rate', '', 0 ), array( 'rate', '', 0 ) ), $this->ports->log );
        $this->assertLogClean( array( $token ) );
        // another address is counted on its own
        $this->assertAnswer( $this->service->show( $token, '203.0.113.9' ), 200, 'confirm', '' );
    }

    public function testTheLogNeverHoldsTheTokenOrTheAddress(): void
    {
        $tokens = array( $this->token( array( 'x' => 1 ) ), $this->token( array( 'e' => 5 ) ), 'broken.' . $this->token(), $this->token( array( 'u' => 77 ) ) );
        foreach ( $tokens as $token )
        {
            $this->service->show( $token, self::ADDRESS );
            $this->service->decide( $token, self::ADDRESS, 'ok' );
        }
        $this->ports->roles[9] = array();
        $tokens[] = $this->token();
        $this->service->decide( $this->token(), self::ADDRESS, 'ok' );
        self::assertCount( 9, $this->ports->log );
        $this->assertLogClean( $tokens );
    }

    public function testTheRateLimitSettingNeverMeansNoLimit(): void
    {
        foreach ( array( null, '', 'abc', '0', 0, -5, '-5', '1.5', array( 3 ) ) as $value )
            self::assertSame( 20, expWorkflowKernelMailLinkPorts::maxRequests( $value ), var_export( $value, true ) );
        self::assertSame( 5, expWorkflowKernelMailLinkPorts::maxRequests( ' 5 ' ) );
        self::assertSame( 40, expWorkflowKernelMailLinkPorts::maxRequests( 40 ) );
    }

    private function assertLogClean( array $tokens ): void
    {
        $text = json_encode( $this->ports->log );
        foreach ( $tokens as $token )
        {
            if ( $token !== '' )
                self::assertStringNotContainsString( $token, $text );
        }
        self::assertStringNotContainsString( self::ADDRESS, $text );
        foreach ( $this->ports->log as $line )
            self::assertMatchesRegularExpression( '/^(rate|invalid|expired|decided|user|used|error|refused:[a-z_]+)$/', $line[0] );
    }
}
