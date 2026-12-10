<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

$expqueueClasses = dirname( __DIR__, 4 ) . '/expqueue/classes/';
foreach ( array( 'expqueuehandler', 'expqueuehandlerbase', 'expqueueresult', 'expqueueexception', 'expqueuepermanentexception',
                 'expqueueretryableexception', 'expqueuecancelledexception' ) as $file )
    require_once $expqueueClasses . $file . '.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestnotifyaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestmailoutwardaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestchanneloutwardaction.php';

/** Mail fixture whose deliver() throws for recipient user:2. */
class expWorkflowTestThrowingMailAction extends expWorkflowTestMailOutwardAction
{
    public static $throw = 'RuntimeException';
    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        if ( $recipient === 'user:2' )
        {
            $c = self::$throw;
            throw new $c( 'smtp down' );
        }
        return parent::deliver( $instance, $params, $recipient, $mode );
    }
}

/** Mail fixture whose deliver() reports a failed result. */
class expWorkflowTestRefusingMailAction extends expWorkflowTestMailOutwardAction
{
    public static $retryable = false;
    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        return expWorkflowDeliveryResult::failed( 'refused', self::$retryable );
    }
}

/** user:2 throws an unknown error, user:3 a retryable one. */
class expWorkflowTestMixedMailAction extends expWorkflowTestMailOutwardAction
{
    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        if ( $recipient === 'user:2' )
            throw new RuntimeException( 'connection lost' );
        throw new expQueueRetryableException( 'later', 10, 'fast' );
    }
}

/** user:1 asks for a short wait, user:2 for a longer one with another class. */
class expWorkflowTestRetryMailAction extends expWorkflowTestMailOutwardAction
{
    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        if ( $recipient === 'user:1' )
            throw new expQueueRetryableException( 'later', 300, 'slow' );
        throw new expQueueRetryableException( 'soon', 30, 'fast' );
    }
}

/** Throws what its param `throw` names. */
class expWorkflowTestThrowingAction implements expWorkflowAction
{
    public function validate( array $params, array $definition ) { return null; }
    public function isJob() { return false; }
    public function isOutward() { return false; }
    public function label() { return 'Throws'; }
    public function run( expWorkflowInstance $instance, array $params )
    {
        switch ( $params['throw'] ?? '' )
        {
            case 'permanent': throw new expQueuePermanentException( 'nope', 'validation' );
            case 'defer': return expQueueResult::defer( 60 );
            case 'cancelled': throw new expQueueCancelledException( 'stop' );
            case 'detail': throw new expWorkflowTestDetailException( 'not configured', 'unknown applier x' );
            default: throw new RuntimeException( 'boom' );
        }
    }
}

/** As expAiException: a message for the editor and a detail for the log. */
class expWorkflowTestDetailException extends RuntimeException
{
    private $detail;
    public function __construct( $message, $detail ) { parent::__construct( $message ); $this->detail = $detail; }
    public function detail() { return $this->detail; }
}

class expWorkflowActionHandlerTest extends TestCase
{
    public function testRetryMessageCarriesTheExceptionDetail(): void
    {
        $result = $this->handler()->execute( array( 'instance' => 'u1', 'action' => 'throws', 'params' => array( 'throw' => 'detail' ) ) );
        self::assertSame( expQueueResult::RETRY, $result->outcome );
        self::assertSame( 'not configured (unknown applier x)', $result->message );
    }

    private function handler(): expWorkflowActionHandler
    {
        $repository = new expWorkflowArrayInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = 'u1';
        $repository->insert( $instance );
        $registry = new expWorkflowActionRegistry( array( 'notify', 'throws', 'nocls' ), array(
            'notify' => 'expWorkflowTestNotifyAction', 'throws' => 'expWorkflowTestThrowingAction' ) );
        return new expWorkflowActionHandler( $repository, $registry );
    }

    public function testRunsTheActionWithItsParams(): void
    {
        expWorkflowTestNotifyAction::$runs = array();
        $result = $this->handler()->execute( array( 'instance' => 'u1', 'action' => 'notify', 'params' => array( 'to' => 'owner' ) ) );
        self::assertSame( expQueueResult::DONE, $result->outcome );
        self::assertSame( array( array( 'to' => 'owner' ) ), expWorkflowTestNotifyAction::$runs );
    }

    public function testReturnedQueueResultPassesThroughUnchanged(): void
    {
        $repository = new expWorkflowArrayInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = 'u1';
        $repository->insert( $instance );
        $registry = new expWorkflowActionRegistry( array( 'throws' ), array( 'throws' => 'expWorkflowTestThrowingAction' ) );
        $handler = new expWorkflowActionHandler( $repository, $registry );
        $result = $handler->execute( array( 'instance' => 'u1', 'action' => 'throws', 'params' => array( 'throw' => 'defer' ) ) );
        self::assertSame( expQueueResult::DEFER, $result->outcome );
        self::assertSame( 60, (int) $result->seconds );
    }

    public function testNameWithoutClassFails(): void
    {
        $result = $this->handler()->execute( array( 'instance' => 'u1', 'action' => 'nocls', 'params' => array() ) );
        self::assertSame( expQueueResult::FAIL, $result->outcome );
        self::assertSame( 'action nocls has no class', $result->message );
    }

    public function testMissingInstanceFails(): void
    {
        $result = $this->handler()->execute( array( 'instance' => 'gone', 'action' => 'notify', 'params' => array() ) );
        self::assertSame( expQueueResult::FAIL, $result->outcome );
    }

    public function testPermanentExceptionFails(): void
    {
        $result = $this->handler()->execute( array( 'instance' => 'u1', 'action' => 'throws', 'params' => array( 'throw' => 'permanent' ) ) );
        self::assertSame( expQueueResult::FAIL, $result->outcome );
        self::assertSame( 'validation', $result->errorClass );
    }

    public function testOtherExceptionRetries(): void
    {
        $result = $this->handler()->execute( array( 'instance' => 'u1', 'action' => 'throws', 'params' => array( 'throw' => 'other' ) ) );
        self::assertSame( expQueueResult::RETRY, $result->outcome );
        self::assertSame( 'boom', $result->message );
    }

    public function testCancellationPropagates(): void
    {
        $this->expectException( expQueueCancelledException::class );
        $this->handler()->execute( array( 'instance' => 'u1', 'action' => 'throws', 'params' => array( 'throw' => 'cancelled' ) ) );
    }

    private $repo;
    private $ledger;

    private function outward( bool $on = true ): expWorkflowActionHandler
    {
        expWorkflowTestMailOutwardAction::$deliveries = array();
        expWorkflowTestChannelOutwardAction::$deliveries = array();
        expWorkflowTestChannelOutwardAction::$refuse = array();
        $this->repo = new expWorkflowArrayInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = 'u1';
        $this->repo->insert( $instance );
        $this->ledger = new expWorkflowArrayOutwardLedger();
        $registry = new expWorkflowActionRegistry( array( 'mail', 'channel', 'boom' ), array(
            'mail' => 'expWorkflowTestMailOutwardAction', 'boom' => 'expWorkflowTestThrowingMailAction', 'channel' => 'expWorkflowTestChannelOutwardAction' ) );
        return new expWorkflowActionHandler( $this->repo, $registry, $this->ledger,
            new expWorkflowOutwardGate( $this->ledger, function () use ( $on ) { return $on; } ) );
    }

    private function notes(): array
    {
        $id = $this->repo->loadByUuid( 'u1' )->id;
        return array_map( function ( $e ) { return $e->kind . ':' . $e->note; }, $this->repo->history( $id ) );
    }

    public function testOneDestinationFails(): void
    {
        $h = $this->outward();
        expWorkflowTestChannelOutwardAction::$refuse = array( 'b' );
        $r = $h->execute( array( 'instance' => 'u1', 'action' => 'channel', 'ref' => 's:0:channel',
            'params' => array( 'channels' => array( 'a', 'b', 'c' ) ) ), 1, array( 'uuid' => 'j1' ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertCount( 3, expWorkflowTestChannelOutwardAction::$deliveries );
        self::assertSame( array( 'delivery:failed: channel refused' ), $this->notes() );
    }

    public function testEveryDestinationFailsRetries(): void
    {
        $h = $this->outward();
        expWorkflowTestChannelOutwardAction::$refuse = array( 'a', 'b' );
        $r = $h->execute( array( 'instance' => 'u1', 'action' => 'channel', 'ref' => 's:0:channel',
            'params' => array( 'channels' => array( 'a', 'b' ) ) ), 1, array( 'uuid' => 'j1' ) );
        self::assertSame( expQueueResult::RETRY, $r->outcome );
        self::assertCount( 2, $this->notes() );
    }

    public function testRetriedJobDeliversOnlyTheRemaining(): void
    {
        $h = $this->outward();
        $users = range( 1, 200 );
        foreach ( range( 1, 120 ) as $id )
        {
            $this->ledger->claim( 1, 's:0:mail', 'user:' . $id, 'j1', false );
            $this->ledger->markDelivered( 1, 's:0:mail', 'user:' . $id );
        }
        $this->repo->loadByUuid( 'u1' )->id = 1;
        $r = $h->execute( array( 'instance' => 'u1', 'action' => 'mail', 'ref' => 's:0:mail', 'params' => array( 'users' => $users ) ), 1, array( 'uuid' => 'j1' ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertCount( 80, expWorkflowTestMailOutwardAction::$deliveries );
        self::assertSame( 'user:121', expWorkflowTestMailOutwardAction::$deliveries[0][0] );
    }

    public function testEmptyRecipientListIsDone(): void
    {
        $h = $this->outward();
        $r = $h->execute( array( 'instance' => 'u1', 'action' => 'mail', 'ref' => 's:0:mail', 'params' => array() ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertSame( array( 'delivery:no recipients' ), $this->notes() );
    }

    public function testSwitchOffRecordsAndSucceeds(): void
    {
        $h = $this->outward( false );
        $r = $h->execute( array( 'instance' => 'u1', 'action' => 'mail', 'ref' => 's:0:mail', 'params' => array( 'users' => array( 1 ) ) ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertSame( array(), expWorkflowTestMailOutwardAction::$deliveries );
        self::assertSame( array( 'delivery:not delivered (outward delivery off)' ), $this->notes() );
    }

    public function testTestModeDoesNotDeliverLive(): void
    {
        $h = $this->outward();
        $r = $h->execute( array( 'instance' => 'u1', 'action' => 'mail', 'ref' => 's:0:mail', 'mode' => 'test', 'params' => array( 'users' => array( 1 ) ) ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertSame( array(), expWorkflowTestMailOutwardAction::$deliveries );
    }

    private function testPayload( array $over = array() ): array
    {
        return $over + array( 'instance' => 'gone', 'action' => 'mail', 'ref' => 's:0:mail', 'mode' => 'test', 'recipients' => array( 'user:7' ),
            'test_instance' => array( 'objectId' => 5, 'stage' => 's', 'id' => 99 ), 'params' => array( 'users' => array( 1, 2 ) ) );
    }

    public function testTestJobDeliversToTesterOnlyWithSwitchOffAndTouchesNothing(): void
    {
        $h = $this->outward( false );
        $r = $h->execute( $this->testPayload(), 1, array( 'uuid' => 'j', 'user' => 7 ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertSame( array( array( 'user:7', 'test' ) ), expWorkflowTestMailOutwardAction::$deliveries );
        self::assertSame( array(), $this->notes() );
        self::assertNull( $this->repo->loadByUuid( 'gone' ) );
        self::assertNull( $this->ledger->row( 0, 's:0:mail', 'user:7' ) );
    }

    public function testTestJobHydratesOnlyWhitelistedValues(): void
    {
        $h = $this->outward();
        $h->execute( $this->testPayload( array( 'test_instance' => array( 'objectId' => 5, 'stage' => 's', 'id' => 99, 'uuid' => 'x' ) ) ), 1, array( 'uuid' => 'j', 'user' => 7 ) );
        self::assertNull( $this->repo->loadByUuid( 'x' ) );
        self::assertSame( array(), $this->repo->history( 99 ) );
    }

    public function testTestJobDeliveryFailureFails(): void
    {
        $this->outward();
        $registry = new expWorkflowActionRegistry( array( 'mail' ), array( 'mail' => 'expWorkflowTestRefusingMailAction' ) );
        $h = new expWorkflowActionHandler( $this->repo, $registry, $this->ledger );
        $r = $h->execute( $this->testPayload(), 1, array( 'uuid' => 'j', 'user' => 7 ) );
        self::assertSame( expQueueResult::FAIL, $r->outcome );
        self::assertSame( 'test_delivery', $r->errorClass );
    }

    public function testTestJobWithForeignRecipientOrNoJobUserIsNotDeliveredByTestBranch(): void
    {
        $h = $this->outward();
        $h->execute( $this->testPayload( array( 'recipients' => array( 'user:8' ) ) ), 1, array( 'uuid' => 'j', 'user' => 7 ) );
        $h->execute( $this->testPayload(), 1, array( 'uuid' => 'j' ) );
        self::assertSame( array(), expWorkflowTestMailOutwardAction::$deliveries );
    }

    public function testTestModeWithoutRecipientsGoesThroughGate(): void
    {
        $spy = new class( $this->ledger = new expWorkflowArrayOutwardLedger() ) extends expWorkflowOutwardGate
        {
            public $calls = 0;
            public function decide( $instanceId, $actionRef, $recipient, array $context = array() )
            {
                $this->calls++;
                return parent::decide( $instanceId, $actionRef, $recipient, $context );
            }
        };
        $this->repo = new expWorkflowArrayInstanceRepository();
        $i = new expWorkflowInstance();
        $i->uuid = 'u1';
        $this->repo->insert( $i );
        $registry = new expWorkflowActionRegistry( array( 'mail' ), array( 'mail' => 'expWorkflowTestMailOutwardAction' ) );
        $h = new expWorkflowActionHandler( $this->repo, $registry, $this->ledger, $spy );
        $h->execute( array( 'instance' => 'u1', 'action' => 'mail', 'ref' => 's:0:mail', 'mode' => 'test', 'params' => array( 'users' => array( 1 ) ) ), 1, array( 'uuid' => 'j', 'user' => 1 ) );
        self::assertSame( 1, $spy->calls );
    }

    public function testLiveJobWithTestInstanceAndUnknownUuidIsNotFound(): void
    {
        $h = $this->outward();
        $r = $h->execute( $this->testPayload( array( 'mode' => 'live' ) ), 1, array( 'uuid' => 'j', 'user' => 7 ) );
        self::assertSame( expQueueResult::FAIL, $r->outcome );
        self::assertSame( 'not_found', $r->errorClass );
    }

    public function testPayloadOfTestRunIsDeliveredToTester(): void
    {
        $queue = new expWorkflowArrayQueue();
        $registry = new expWorkflowActionRegistry( array( 'mail' ), array( 'mail' => 'expWorkflowTestMailOutwardAction' ) );
        $def = new expWorkflowDefinition( array( 'start' => 'a', 'stages' => array( array( 'id' => 'a' ),
            array( 'id' => 'b', 'on_enter' => array( array( 'action' => 'mail', 'users' => array( 3, 4 ) ) ) ) ),
            'transitions' => array( array( 'id' => 't', 'from' => 'a', 'to' => 'b', 'by' => 'person' ) ) ) );
        ( new expWorkflowTestRun( $registry, $queue ) )->run( $def, 5, array( 't' ), new eZUser( array( 'contentobject_id' => 7 ) ) );
        $job = array_values( $queue->jobs )[0];
        self::assertSame( '[TEST] ', $job['payload']['params']['_test_mark'] );
        $this->outward( false );
        $h = new expWorkflowActionHandler( new expWorkflowArrayInstanceRepository(), $registry, new expWorkflowArrayOutwardLedger() );
        $r = $h->execute( $job['payload'], 1, array( 'uuid' => 'j', 'user' => (int) $job['options']['user_id'] ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertSame( array( array( 'user:7', 'test' ) ), expWorkflowTestMailOutwardAction::$deliveries );
        self::assertSame( '[TEST] ', expWorkflowTestMailOutwardAction::$lastParams['_test_mark'] );
    }

    public function testSuppressedIsRecorded(): void
    {
        $h = $this->outward();
        $h->execute( array( 'instance' => 'u1', 'action' => 'mail', 'ref' => 's:0:mail', 'suppressed' => 'bulk', 'params' => array( 'users' => array( 1 ) ) ) );
        self::assertSame( array( 'delivery:suppressed by bulk' ), $this->notes() );
    }

    private function run1( expWorkflowActionHandler $h, string $action, array $params, array $extra = array(), string $job = 'j1' ): expQueueResult
    {
        return $h->execute( array( 'instance' => 'u1', 'action' => $action, 'ref' => 's:0:' . $action, 'params' => $params ) + $extra, 1, array( 'uuid' => $job ) );
    }

    public function testClaimedRowOfSameJobWithMailIsUnknownAndNotRepeated(): void
    {
        $h = $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        $this->ledger->claim( 1, 's:0:mail', 'user:1', 'j1', false );
        $r = $this->run1( $h, 'mail', array( 'users' => array( 1 ) ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertSame( array(), expWorkflowTestMailOutwardAction::$deliveries );
        self::assertSame( array( 'delivery:unknown outcome, not repeated' ), $this->notes() );
        self::assertSame( 'unknown', $this->ledger->row( 1, 's:0:mail', 'user:1' )['state'] );
    }

    public function testAllRecipientsUnknownEndsDone(): void
    {
        $h = $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        foreach ( array( 1, 2 ) as $u )
            $this->ledger->claim( 1, 's:0:mail', 'user:' . $u, 'j1', false );
        $r = $this->run1( $h, 'mail', array( 'users' => array( 1, 2 ) ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertCount( 2, $this->notes() );
    }

    public function testFailedRowOfSameJobDeliversOnRetry(): void
    {
        $h = $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        $this->ledger->claim( 1, 's:0:mail', 'user:1', 'j1', false );
        $this->ledger->markFailed( 1, 's:0:mail', 'user:1', 'x' );
        $r = $this->run1( $h, 'mail', array( 'users' => array( 1 ) ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertCount( 1, expWorkflowTestMailOutwardAction::$deliveries );
        self::assertSame( 'delivered', $this->ledger->row( 1, 's:0:mail', 'user:1' )['state'] );
    }

    public function testRepeatSafeClaimedRowOfSameJobDeliversAgain(): void
    {
        $h = $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        $this->ledger->claim( 1, 's:0:channel', 'channel:a', 'j1', true );
        $r = $this->run1( $h, 'channel', array( 'channels' => array( 'a' ) ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertCount( 1, expWorkflowTestChannelOutwardAction::$deliveries );
        self::assertSame( 'delivered', $this->ledger->row( 1, 's:0:channel', 'channel:a' )['state'] );
    }

    public function testLedgerStatesAfterRun(): void
    {
        $h = $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        expWorkflowTestChannelOutwardAction::$refuse = array( 'b' );
        $this->run1( $h, 'channel', array( 'channels' => array( 'a', 'b' ) ) );
        self::assertSame( 'delivered', $this->ledger->row( 1, 's:0:channel', 'channel:a' )['state'] );
        self::assertSame( 'failed', $this->ledger->row( 1, 's:0:channel', 'channel:b' )['state'] );
    }

    public function testTestModeLeavesLedgerEmpty(): void
    {
        $h = $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        $this->run1( $h, 'mail', array( 'users' => array( 1 ) ), array( 'mode' => 'test' ) );
        self::assertNull( $this->ledger->row( 1, 's:0:mail', 'user:1' ) );
    }

    public function testThrowingDeliverIsUnknownForNonRepeatSafeAndOthersContinue(): void
    {
        $h = $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        expWorkflowTestThrowingMailAction::$throw = 'RuntimeException';
        $r = $this->run1( $h, 'boom', array( 'users' => array( 1, 2, 3 ) ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        // Not repeat-safe: a throw inside deliver() is an unknown outcome, the row stays claimed. D:add-workflow-newsletter-send-action/7
        self::assertSame( 'claimed', $this->ledger->row( 1, 's:0:boom', 'user:2' )['state'] );
        self::assertSame( 'delivered', $this->ledger->row( 1, 's:0:boom', 'user:1' )['state'] );
        self::assertSame( 'delivered', $this->ledger->row( 1, 's:0:boom', 'user:3' )['state'] );
        self::assertSame( array( 'delivery:unknown outcome, not repeated: smtp down' ), $this->notes() );
    }

    private function refusing( bool $retryable ): expWorkflowActionHandler
    {
        $this->outward();
        expWorkflowTestRefusingMailAction::$retryable = $retryable;
        $registry = new expWorkflowActionRegistry( array( 'mail' ), array( 'mail' => 'expWorkflowTestRefusingMailAction' ) );
        return new expWorkflowActionHandler( $this->repo, $registry, $this->ledger, new expWorkflowOutwardGate( $this->ledger, function () { return true; } ) );
    }

    public function testFailedResultOfNonRepeatSafeActionEndsTheJob(): void
    {
        $h = $this->refusing( false );
        $this->repo->loadByUuid( 'u1' )->id = 1;
        $r = $this->run1( $h, 'mail', array( 'users' => array( 1 ) ) );
        self::assertSame( expQueueResult::DONE, $r->outcome );
        self::assertSame( 'failed', $this->ledger->row( 1, 's:0:mail', 'user:1' )['state'] );
    }

    public function testRetryableFailedResultOfNonRepeatSafeActionRetriesTheJob(): void
    {
        // Nothing was sent (a mail transport that is down): the job tries again, as before the D7 rule.
        $h = $this->refusing( true );
        $this->repo->loadByUuid( 'u1' )->id = 1;
        $r = $this->run1( $h, 'mail', array( 'users' => array( 1 ) ) );
        self::assertSame( expQueueResult::RETRY, $r->outcome );
        self::assertSame( 'failed', $this->ledger->row( 1, 's:0:mail', 'user:1' )['state'] );
    }

    public function testUnknownOutcomeOfOneRecipientDoesNotHideARetryableFailureOfAnother(): void
    {
        $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        // user:2 ends unknown (a plain exception), user:3 fails retryably.
        $registry = new expWorkflowActionRegistry( array( 'boom' ), array( 'boom' => 'expWorkflowTestMixedMailAction' ) );
        $h = new expWorkflowActionHandler( $this->repo, $registry, $this->ledger, new expWorkflowOutwardGate( $this->ledger, function () { return true; } ) );
        $r = $this->run1( $h, 'boom', array( 'users' => array( 2, 3 ) ) );
        self::assertSame( expQueueResult::RETRY, $r->outcome );
        self::assertSame( 'claimed', $this->ledger->row( 1, 's:0:boom', 'user:2' )['state'] );
        self::assertSame( 'failed', $this->ledger->row( 1, 's:0:boom', 'user:3' )['state'] );
    }

    public function testRetryClassBelongsToTheLongestWait(): void
    {
        $this->outward();
        $this->repo->loadByUuid( 'u1' )->id = 1;
        $registry = new expWorkflowActionRegistry( array( 'boom' ), array( 'boom' => 'expWorkflowTestRetryMailAction' ) );
        $h = new expWorkflowActionHandler( $this->repo, $registry, $this->ledger, new expWorkflowOutwardGate( $this->ledger, function () { return true; } ) );
        $r = $this->run1( $h, 'boom', array( 'users' => array( 1, 2 ) ) );
        self::assertSame( expQueueResult::RETRY, $r->outcome );
        self::assertSame( 300, (int) $r->seconds );
        self::assertSame( 'slow', $r->errorClass );
    }

    public function testCancellationFromDeliverPropagates(): void
    {
        $h = $this->outward();
        expWorkflowTestThrowingMailAction::$throw = 'expQueueCancelledException';
        $this->expectException( expQueueCancelledException::class );
        $this->run1( $h, 'boom', array( 'users' => array( 2 ) ) );
    }

    public function testMissingRefFailsPermanently(): void
    {
        $h = $this->outward();
        $r = $h->execute( array( 'instance' => 'u1', 'action' => 'mail', 'params' => array( 'users' => array( 1 ) ) ), 1, array( 'uuid' => 'j1' ) );
        self::assertSame( expQueueResult::FAIL, $r->outcome );
        self::assertSame( 'no_ref', $r->errorClass );
        self::assertSame( array(), expWorkflowTestMailOutwardAction::$deliveries );
    }
}
