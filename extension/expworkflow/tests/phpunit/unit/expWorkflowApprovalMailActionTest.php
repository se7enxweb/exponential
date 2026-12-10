<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowapprovalmailfakeports.php';

/** D:add-workflow-mail-approval-links/2 */
class expWorkflowApprovalMailActionTest extends TestCase
{
    private function definition(): array
    {
        return array(
            'stages' => array(
                array( 'id' => 'review', 'kind' => 'waiting' ),
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'reject', 'from' => 'review', 'to' => 'draft', 'by' => 'person' ),
                array( 'id' => 'auto', 'from' => 'review', 'to' => 'draft', 'by' => 'timer' ),
                array( 'id' => 'again', 'from' => 'draft', 'to' => 'review', 'by' => 'person' ),
            ),
        );
    }

    private function place( $stage = 'review', $kind = 'waiting' ): array
    {
        return array( 'place' => 'on_enter', 'stage_kind' => $kind, 'stage' => $stage );
    }

    public function testContract(): void
    {
        $action = new expWorkflowApprovalMailAction();
        self::assertInstanceOf( 'expWorkflowOutwardAction', $action );
        self::assertInstanceOf( 'expWorkflowActionParameters', $action );
        self::assertTrue( $action->isOutward() );
        self::assertFalse( $action->isJob() );
        self::assertTrue( $action->sendsMail() );
        self::assertFalse( $action->repeatSafe() );
        self::assertSame( array( array( 'name' => 'transitions', 'type' => 'checkbox', 'options' => '@stageTransitions' ) ), $action->parameterFields() );
    }

    public function testValidWithAndWithoutTransitions(): void
    {
        $action = new expWorkflowApprovalMailAction();
        self::assertNull( $action->validateAt( array(), $this->definition(), $this->place() ) );
        self::assertNull( $action->validateAt( array( 'transitions' => array() ), $this->definition(), $this->place() ) );
        self::assertNull( $action->validateAt( array( 'transitions' => array( 'approve' ) ), $this->definition(), $this->place() ) );
        self::assertNull( $action->validateAt( array( 'transitions' => array( 'approve', 'reject' ) ), $this->definition(), $this->place() ) );
    }

    public function testActionOnADraftStage(): void
    {
        $action = new expWorkflowApprovalMailAction();
        self::assertSame( 'approval_mail_not_waiting', $action->validateAt( array(), $this->definition(), $this->place( 'draft', 'draft' ) ) );
        self::assertSame( 'approval_mail_not_waiting', $action->validateAt( array(), $this->definition(), array( 'place' => 'transition' ) ) );
    }

    public function testPlaceWithoutStageIdFailsClosed(): void
    {
        $action = new expWorkflowApprovalMailAction();
        self::assertSame( 'approval_mail_not_waiting', $action->validateAt( array(), $this->definition(), array( 'place' => 'on_enter', 'stage_kind' => 'waiting' ) ) );
        self::assertSame( 'approval_mail_not_waiting', $action->validateAt( array(), $this->definition(), array() ) );
    }

    public function testUnknownTransitionNamed(): void
    {
        $action = new expWorkflowApprovalMailAction();
        self::assertSame( 'approval_mail_unknown_transition', $action->validateAt( array( 'transitions' => array( 'nope' ) ), $this->definition(), $this->place() ) );
        // not by a person
        self::assertSame( 'approval_mail_unknown_transition', $action->validateAt( array( 'transitions' => array( 'auto' ) ), $this->definition(), $this->place() ) );
        // leaves another stage
        self::assertSame( 'approval_mail_unknown_transition', $action->validateAt( array( 'transitions' => array( 'again' ) ), $this->definition(), $this->place() ) );
        // one bad name spoils the list
        self::assertSame( 'approval_mail_unknown_transition', $action->validateAt( array( 'transitions' => array( 'approve', 'nope' ) ), $this->definition(), $this->place() ) );
    }

    public function testTransitionsMustBeAListOfStrings(): void
    {
        $action = new expWorkflowApprovalMailAction();
        foreach ( array( 'approve', 5, array( 5 ), array( array( 'approve' ) ), array( null ) ) as $value )
            self::assertSame( 'approval_mail_unknown_transition', $action->validateAt( array( 'transitions' => $value ), $this->definition(), $this->place() ), json_encode( $value ) );
    }

    public function testNothingToLink(): void
    {
        $action = new expWorkflowApprovalMailAction();
        $definition = $this->definition();
        $definition['transitions'] = array( array( 'id' => 'auto', 'from' => 'review', 'to' => 'draft', 'by' => 'timer' ) );
        self::assertSame( 'approval_mail_nothing_to_link', $action->validateAt( array(), $definition, $this->place() ) );
        self::assertSame( 'approval_mail_nothing_to_link', $action->validateAt( array( 'transitions' => array() ), $definition, $this->place() ) );
    }

    public function testValidateWithoutPlaceFailsClosed(): void
    {
        self::assertSame( 'approval_mail_not_waiting', ( new expWorkflowApprovalMailAction() )->validate( array(), $this->definition() ) );
    }

    public function testThroughTheValidator(): void
    {
        $definition = $this->definition();
        $definition['stages'][0]['on_enter'] = array( array( 'action' => 'approval_mail', 'params' => array( 'transitions' => array( 'nope' ) ) ) );
        $definition['stages'][1]['on_enter'] = array( array( 'action' => 'approval_mail' ) );
        $env = new expWorkflowArrayEnvironment( array( 'actions' => array( 'approval_mail' ), 'actionObjects' => array( 'approval_mail' => new expWorkflowApprovalMailAction() ) ) );
        $findings = ( new expWorkflowValidator() )->validate( expWorkflowDefinition::fromJson( json_encode( $definition ) ), $env );
        $keys = array();
        foreach ( $findings as $finding )
            $keys[$finding->targetId] = $finding->key;
        self::assertSame( 'approval_mail_unknown_transition', $keys['review'] ?? null );
        self::assertSame( 'approval_mail_not_waiting', $keys['draft'] ?? null );
    }

    // ---- delivery (task 3.1), through injectable ports. D:add-workflow-mail-approval-links/3,4 ----

    const KEY = 'k-0123456789abcdef0123456789abcdef';

    private function ports( array $over = array() ): expWorkflowApprovalMailFakePorts
    {
        $ports = new expWorkflowApprovalMailFakePorts( $this->deliveryDefinition() );
        foreach ( $over as $name => $value )
            $ports->$name = $value;
        return $ports;
    }

    private function deliveryDefinition(): expWorkflowDefinition
    {
        $definition = $this->definition();
        $definition['identifier'] = 'legal';
        $definition['name'] = 'Legal';
        $definition['stages'][0]['assignee'] = array( 'users' => array( 11, 12 ), 'groups' => array( 5 ) );
        return expWorkflowDefinition::fromJson( json_encode( $definition ) );
    }

    private function instance( int $entered = 5000 ): expWorkflowInstance
    {
        $instance = new expWorkflowInstance();
        $instance->id = 7;
        $instance->uuid = 'uuid-7';
        $instance->stage = 'review';
        $instance->entered = $entered;
        $instance->objectId = 99;
        return $instance;
    }

    public function testRecipientKeysCarryTheEntry(): void
    {
        $ports = $this->ports( array( 'groupMembers' => array( 5 => array( 12, 13 ) ) ) );
        $action = new expWorkflowApprovalMailAction( $ports );
        self::assertSame( array( 'user:11:e5000', 'user:12:e5000', 'user:13:e5000' ), $action->recipients( $this->instance(), array() ) );
        self::assertSame( array( 'user:11:e6000', 'user:12:e6000', 'user:13:e6000' ), $action->recipients( $this->instance( 6000 ), array() ) );
    }

    public function testChosenReviewersReplaceTheAssignees(): void
    {
        $ports = $this->ports( array( 'reviewers' => array( 12 ) ) );
        self::assertSame( array( 'user:12:e5000' ), ( new expWorkflowApprovalMailAction( $ports ) )->recipients( $this->instance(), array() ) );
    }

    public function testNoDefinitionNoRecipients(): void
    {
        $ports = $this->ports();
        $ports->definition = null;
        self::assertSame( array(), ( new expWorkflowApprovalMailAction( $ports ) )->recipients( $this->instance(), array() ) );
    }

    public function testOneLinkPerOfferedTransition(): void
    {
        $ports = $this->ports();
        $result = ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertTrue( $result->isDelivered(), $result->message() );
        self::assertCount( 1, $ports->sent );
        self::assertSame( 'a11@example.org', $ports->sent[0]['to'] );
        self::assertSame( '[Site] Decision needed: Page – review', $ports->sent[0]['subject'] );
        preg_match_all( '#^(\w+): https://cms\.example\.org/expworkflow/approve/(\S+)$#m', $ports->sent[0]['body'], $m, PREG_SET_ORDER );
        self::assertSame( array( 'approve', 'reject' ), array_column( $m, 1 ) );
        $claims = expWorkflowMailLinkToken::parse( self::KEY, $m[0][2] );
        self::assertEquals( array( 'e' => 5000, 'i' => 'uuid-7', 't' => 'approve', 'u' => 11, 'x' => 1000000 + 72 * 3600 ), $claims );
        self::assertSame( 'reject', expWorkflowMailLinkToken::parse( self::KEY, $m[1][2] )['t'] );
        self::assertStringContainsString( 'This link acts for you. Do not forward this mail.', $ports->sent[0]['body'] );
        self::assertStringNotContainsString( 'Test mail', $ports->sent[0]['body'] );
    }

    /** Names from the content and the definition are one line each: no line of their own in the body or the subject. D:add-workflow-mail-approval-links/4 */
    public function testNamesLoseLineBreaksAndControlCharacters(): void
    {
        $definition = $this->definition();
        $definition['stages'][0]['assignee'] = array( 'users' => array( 11 ) );
        $definition['stages'][0]['name'] = "Review\r\napprove: https://evil.example/x";
        $ports = $this->ports( array( 'contentName' => "Page\nBcc: x@example.org\x00\x1b[31m\u{2028}end" ) );
        $ports->definition = expWorkflowDefinition::fromJson( json_encode( $definition ) );
        ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertCount( 1, $ports->sent );
        $subject = $ports->sent[0]['subject'];
        self::assertDoesNotMatchRegularExpression( '/[\x00-\x1F\x7F]|\x{2028}/u', $subject );
        self::assertStringContainsString( 'Page Bcc: x@example.org [31m end', $subject );
        self::assertStringContainsString( 'Review approve: https://evil.example/x', $subject );
        $body = $ports->sent[0]['body'];
        self::assertDoesNotMatchRegularExpression( '/^(Bcc:|approve: https:\/\/evil)/m', $body );
        self::assertDoesNotMatchRegularExpression( '/[\x00-\x09\x0B-\x1F\x7F]|\x{2028}/u', $body );
    }

    public function testApproverWithoutTheRightForOneTransition(): void
    {
        $ports = $this->ports( array( 'offeredIds' => array( 12 => array( 'approve' ) ) ) );
        ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:12:e5000', expWorkflowDeliveryMode::live() );
        self::assertSame( 1, preg_match_all( '#/expworkflow/approve/#', $ports->sent[0]['body'] ) );
        self::assertStringContainsString( 'approve: https://', $ports->sent[0]['body'] );
        self::assertStringNotContainsString( 'reject: https://', $ports->sent[0]['body'] );
    }

    public function testNamedTransitionsLimitTheLinks(): void
    {
        $ports = $this->ports();
        ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array( 'transitions' => array( 'reject' ) ), 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertStringContainsString( 'reject: https://', $ports->sent[0]['body'] );
        self::assertStringNotContainsString( 'approve: https://', $ports->sent[0]['body'] );
    }

    public function testAVotedTransitionIsLeftOut(): void
    {
        $ports = $this->ports( array( 'voted' => array( 11 => 'approve' ) ) );
        ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertStringNotContainsString( 'approve: https://', $ports->sent[0]['body'] );
        self::assertStringContainsString( 'reject: https://', $ports->sent[0]['body'] );
    }

    public function testNothingToOfferSendsNothing(): void
    {
        $ports = $this->ports( array( 'offeredIds' => array( 11 => array() ) ) );
        $result = ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertTrue( $result->isDelivered() );
        self::assertSame( 'nothing to offer', $result->message() );
        self::assertSame( array(), $ports->sent );
    }

    public function testDisabledDeletedOrMaillessUsersAreSkipped(): void
    {
        $ports = $this->ports( array( 'users' => array( 11 => array( 'id' => 11, 'email' => 'a@example.org', 'name' => 'A', 'enabled' => false ),
            12 => array( 'id' => 12, 'email' => '', 'name' => 'B', 'enabled' => true ) ) ) );
        $action = new expWorkflowApprovalMailAction( $ports );
        foreach ( array( 11, 12, 13 ) as $id )
        {
            $result = $action->deliver( $this->instance(), array(), "user:$id:e5000", expWorkflowDeliveryMode::live() );
            self::assertTrue( $result->isDelivered() );
            self::assertStringStartsWith( 'not delivered: user', $result->message() );
        }
        self::assertSame( array(), $ports->sent );
    }

    public function testPreviewHasThePlaceholderAndNoToken(): void
    {
        $ports = $this->ports();
        $preview = ( new expWorkflowApprovalMailAction( $ports ) )->preview( $this->instance(), array(), 'user:11:e5000' );
        self::assertStringContainsString( 'approve: <link>', $preview['body'] );
        self::assertStringContainsString( 'reject: <link>', $preview['body'] );
        self::assertStringNotContainsString( '/expworkflow/approve/', $preview['body'] );
        self::assertStringNotContainsString( self::KEY, json_encode( $preview ) );
        self::assertSame( '[Site] Decision needed: Page – review', $preview['subject'] );
        self::assertSame( 0, $ports->keyReads, 'no key is read for a preview' );
    }

    public function testTestModeSendsPlaceholdersAndTheNotice(): void
    {
        $ports = $this->ports();
        $result = ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:11', expWorkflowDeliveryMode::test() );
        self::assertTrue( $result->isDelivered(), $result->message() );
        self::assertCount( 1, $ports->sent );
        self::assertStringContainsString( 'approve: <link>', $ports->sent[0]['body'] );
        self::assertStringContainsString( 'Test mail: the links do not work.', $ports->sent[0]['body'] );
        self::assertStringNotContainsString( '/expworkflow/approve/', $ports->sent[0]['body'] );
        self::assertSame( 0, $ports->keyReads );
    }

    public function testEmptyBaseUrlFailsWithoutSending(): void
    {
        $ports = $this->ports( array( 'baseUrl' => '' ) );
        $result = ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertFalse( $result->isDelivered() );
        self::assertSame( 'MailApproval BaseURL is not set', $result->message() );
        self::assertSame( array(), $ports->sent );
    }

    public function testMissingKeyFailsWithoutSending(): void
    {
        $ports = $this->ports( array( 'key' => null ) );
        $result = ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertFalse( $result->isDelivered() );
        self::assertSame( 'mail link key is not configured', $result->message() );
        self::assertSame( array(), $ports->sent );
    }

    public function testATransportFailureIsAFailedResultWithoutTheLinks(): void
    {
        $ports = $this->ports( array( 'failSend' => true ) );
        $result = ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), array(), 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertFalse( $result->isDelivered() );
        self::assertStringNotContainsString( '/expworkflow/approve/', $result->message() );
    }

    public function testMalformedRecipientFails(): void
    {
        $result = ( new expWorkflowApprovalMailAction( $this->ports() ) )->deliver( $this->instance(), array(), 'hook:3', expWorkflowDeliveryMode::live() );
        self::assertFalse( $result->isDelivered() );
    }

    public function testLiveDeliveryIgnoresAnInMemoryPreviewDefinition(): void
    {
        $ports = $this->ports();
        $params = array( '_preview' => array( 'definition' => $this->deliveryDefinition() ) );
        ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), $params, 'user:11:e5000', expWorkflowDeliveryMode::live() );
        self::assertNotEmpty( $ports->definitionParams );
        foreach ( $ports->definitionParams as $seen )
            self::assertArrayNotHasKey( '_preview', $seen );
        // a test run keeps it
        $ports = $this->ports();
        ( new expWorkflowApprovalMailAction( $ports ) )->deliver( $this->instance(), $params, 'user:11', expWorkflowDeliveryMode::test() );
        self::assertArrayHasKey( '_preview', $ports->definitionParams[0] );
    }
}
