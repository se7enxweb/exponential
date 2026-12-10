<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowfakenewsletterport.php';

/** The registry builds actions without arguments: this one takes the fake port and fixed seams. */
class expWorkflowTestNewsletterSendAction extends expWorkflowNewsletterSendAction
{
    /** @var expWorkflowFakeNewsletterPort|null */
    public static $fakePort;

    public function __construct()
    {
        parent::__construct( self::$fakePort, function () { return true; }, function () { return 1000; },
            function () { return 'Breaking news, stage Live'; }, function () { return 14; } );
    }
}

/**
 * newsletter.send through expWorkflowActionHandler::execute(), the gate and the ledger. D:add-workflow-newsletter-send-action/6, /7
 */
class expWorkflowNewsletterSendHandlerTest extends TestCase
{
    const REF = 's:live:0:newsletter.send';

    /** @var expWorkflowFakeNewsletterPort */
    protected $port;
    /** @var expWorkflowArrayInstanceRepository */
    protected $repo;
    /** @var expWorkflowArrayOutwardLedger */
    protected $ledger;
    /** @var int */
    protected $instanceId;

    protected function setUp(): void
    {
        $this->port = new expWorkflowFakeNewsletterPort();
        expWorkflowTestNewsletterSendAction::$fakePort = $this->port;
        $this->repo = new expWorkflowArrayInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = 'u1';
        $instance->objectId = 55;
        $instance->version = 3;
        $instance->stage = 'live';
        $this->repo->insert( $instance );
        $this->instanceId = $instance->id;
        $this->ledger = new expWorkflowArrayOutwardLedger();
    }

    protected function tearDown(): void
    {
        expWorkflowTestNewsletterSendAction::$fakePort = null;
    }

    protected function handler( bool $on = true ): expWorkflowActionHandler
    {
        $registry = new expWorkflowActionRegistry( array( 'newsletter.send' ), array( 'newsletter.send' => 'expWorkflowTestNewsletterSendAction' ) );
        return new expWorkflowActionHandler( $this->repo, $registry, $this->ledger,
            new expWorkflowOutwardGate( $this->ledger, function () use ( $on ) { return $on; } ) );
    }

    protected function run1( expWorkflowActionHandler $handler, array $extra = array(), string $job = 'j1' ): expQueueResult
    {
        return $handler->execute( $extra + array( 'instance' => 'u1', 'action' => 'newsletter.send', 'ref' => self::REF,
            'params' => array( 'list' => 5, 'source' => 'template', 'template' => 21, 'add_content' => array( 'yes' ) ) ),
            7, array( 'uuid' => $job, 'user' => 9 ) );
    }

    protected function calls( string $method ): array
    {
        return array_values( array_filter( $this->port->calls, function ( $c ) use ( $method ) { return $c[0] === $method; } ) );
    }

    protected function notes(): array
    {
        return array_map( function ( $e ) { return $e->note; }, $this->repo->history( $this->instanceId ) );
    }

    protected function state(): ?string
    {
        $row = $this->ledger->row( $this->instanceId, self::REF, 'list:5' );
        return $row === null ? null : $row['state'];
    }

    public function testLiveRunSendsOnceAndMarksTheLedger(): void
    {
        $result = $this->run1( $this->handler() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        $sends = $this->calls( 'send' );
        self::assertCount( 1, $sends );
        self::assertSame( 5, $sends[0][1][0]['list'] );
        self::assertSame( 55, $sends[0][1][0]['content_object'] );
        self::assertSame( 9, $sends[0][1][0]['user'] );
        self::assertSame( 'delivered', $this->state() );
        self::assertSame( 'send 11 of edition 21', $this->ledger->row( $this->instanceId, self::REF, 'list:5' )['detail'] );
        self::assertSame( array(), $this->notes() );
    }

    public function testSwitchOffMakesNoCopyAndNoSendAndSaysWhy(): void
    {
        $result = $this->run1( $this->handler( false ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array(), $this->port->calls );
        self::assertNull( $this->state() );
        self::assertSame( array( 'not delivered (outward delivery off)' ), $this->notes() );
    }

    public function testRetriedJobAfterTheSendSendsNoSecondTime(): void
    {
        $handler = $this->handler();
        $this->run1( $handler );
        $result = $this->run1( $handler );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertCount( 1, $this->calls( 'send' ) );
        self::assertSame( 'delivered', $this->state() );
    }

    public function testAnotherJobForTheSameInstanceAndListSendsNoSecondTime(): void
    {
        $handler = $this->handler();
        $this->run1( $handler );
        $this->run1( $handler, array(), 'j2' );
        self::assertCount( 1, $this->calls( 'send' ) );
    }

    public function testCrashAfterTheClaimIsUnknownAndNotRepeated(): void
    {
        $this->ledger->claim( $this->instanceId, self::REF, 'list:5', 'j1', false );
        $result = $this->run1( $this->handler() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array(), $this->calls( 'send' ) );
        self::assertSame( 'unknown', $this->state() );
        self::assertSame( array( 'unknown outcome, not repeated' ), $this->notes() );
    }

    public function testImportSuppressesTheSendAndSaysWhy(): void
    {
        $result = $this->run1( $this->handler(), array( 'suppressed' => 'import' ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array(), $this->port->calls );
        self::assertNull( $this->state() );
        self::assertSame( array( 'suppressed by import' ), $this->notes() );
    }

    public function testTestJobSendsOnlyTheTestMailToTheTester(): void
    {
        $handler = $this->handler( false );
        $result = $handler->execute( array( 'instance' => 'test-1', 'action' => 'newsletter.send', 'ref' => self::REF, 'mode' => 'test',
            'recipients' => array( 'user:9' ), 'test_instance' => array( 'objectId' => 55, 'stage' => 'live' ),
            'params' => array( 'list' => 5, 'source' => 'template', 'template' => 21 ) ), 7, array( 'uuid' => 'jt', 'user' => 9 ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array( array( 'testMail', array( 21, 9 ) ) ), $this->port->calls );
        self::assertNull( $this->ledger->row( 0, self::REF, 'user:9' ) );
        self::assertNull( $this->ledger->row( 0, self::REF, 'list:5' ) );
        self::assertNull( $this->repo->loadByUuid( 'test-1' ) );
        self::assertSame( array(), $this->notes() );
    }

    public function testUnexpectedErrorFromThePortIsUnknownAndNeverRepeated(): void
    {
        // The port may have mailed the list before it threw.
        $this->port->throwOnSend = new RuntimeException( 'connection lost' );
        $handler = $this->handler();
        $first = $this->run1( $handler );
        self::assertSame( expQueueResult::DONE, $first->outcome );
        self::assertCount( 1, $this->calls( 'send' ) );
        self::assertSame( 'claimed', $this->state() );
        self::assertSame( array( 'unknown outcome, not repeated: connection lost' ), $this->notes() );

        $this->port->throwOnSend = null;
        $second = $this->run1( $handler );
        self::assertSame( expQueueResult::DONE, $second->outcome );
        self::assertCount( 1, $this->calls( 'send' ) );
        self::assertSame( 'unknown', $this->state() );
        self::assertSame( 'unknown outcome, not repeated', $this->notes()[1] );
    }

    public function testPermanentPortErrorFailsWithoutRetry(): void
    {
        $this->port->throwOnSend = new expQueuePermanentException( 'the list has no subscribers', 'newsletter_empty' );
        $result = $this->run1( $this->handler() );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertCount( 1, $this->calls( 'send' ) );
        self::assertSame( 'failed', $this->state() );
        self::assertSame( array( 'failed: the list has no subscribers' ), $this->notes() );
    }

    public function testRetryableErrorRetriesWithItsRetryAfterAndSendsOnceLater(): void
    {
        $this->port->throwOnSend = new expQueueRetryableException( 'the version is not published yet', 120, 'version_unpublished' );
        $handler = $this->handler();
        $first = $this->run1( $handler );
        self::assertSame( expQueueResult::RETRY, $first->outcome );
        self::assertSame( 120, (int) $first->seconds );
        self::assertSame( 'version_unpublished', $first->errorClass );
        self::assertSame( 'failed', $this->state() );

        $this->port->throwOnSend = null;
        $second = $this->run1( $handler );
        self::assertSame( expQueueResult::DONE, $second->outcome );
        self::assertCount( 2, $this->calls( 'send' ) );
        self::assertSame( 'delivered', $this->state() );
        $this->run1( $handler );
        self::assertCount( 2, $this->calls( 'send' ) );
    }
}
