<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Job type `expworkflow.action`: runs one workflow action in a worker. D:add-workflow-jobs-and-timers/2
 */
class expWorkflowActionHandler extends expQueueHandlerBase
{
    /** @var expWorkflowInstanceRepository|null */
    protected $repository;

    /** @var expWorkflowActionRegistry|null */
    protected $registry;

    /** @var expWorkflowOutwardLedger|null */
    protected $ledger;

    /** @var expWorkflowOutwardGate|null */
    protected $gate;

    /** Without arguments the repository is the database one and the registry comes from the ini; tests pass fakes. */
    public function __construct( ?expWorkflowInstanceRepository $repository = null, ?expWorkflowActionRegistry $registry = null,
                                 ?expWorkflowOutwardLedger $ledger = null, ?expWorkflowOutwardGate $gate = null )
    {
        $this->ledger = $ledger;
        $this->gate = $gate;
        $this->repository = $repository;
        $this->registry = $registry;
    }

    public function run( expQueueJob $job, expQueueContext $context )
    {
        return $this->execute( $job->payloadArray(), (int) $job->attribute( 'id' ),
            array( 'uuid' => (string) $job->attribute( 'uuid' ), 'user' => (int) $job->attribute( 'user_id' ) ) );
    }

    public function describe( expQueueJob $job )
    {
        $payload = $job->payloadArray();
        return 'Workflow action ' . ( isset( $payload['action'] ) && is_scalar( $payload['action'] ) ? $payload['action'] : '?' );
    }

    /**
     * @param array $payload instance (uuid), action (name), params
     * @param int $jobId passed to the action as params `_job` (idempotency of notify). D:add-workflow-integrations/2
     * @param array $jobInfo uuid, user of the job: params `_job_uuid`, `_user` (expai.draft). D:add-workflow-integrations/5
     * @return expQueueResult
     */
    public function execute( array $payload, $jobId = 0, array $jobInfo = array() )
    {
        $name = isset( $payload['action'] ) && is_scalar( $payload['action'] ) ? (string) $payload['action'] : '';
        $uuid = isset( $payload['instance'] ) && is_scalar( $payload['instance'] ) ? (string) $payload['instance'] : '';
        $params = isset( $payload['params'] ) && is_array( $payload['params'] ) ? $payload['params'] : array();
        try
        {
            $registry = $this->registry ?? expWorkflowActionRegistry::fromIni();
            $action = $registry->get( $name );
            if ( $action === null )
                return expQueueResult::fail( "action $name has no class", 'no_class' );
            $repository = $this->repository ?? new expWorkflowDbInstanceRepository();
            $instance = $repository->loadByUuid( $uuid );
            // A test run never stores its instance: the job carries the values. D:add-workflow-outward-action-safeguards/7
            if ( $instance === null && ( $payload['mode'] ?? '' ) === 'test' && isset( $payload['test_instance'] ) && is_array( $payload['test_instance'] ) )
            {
                $instance = new expWorkflowInstance();
                // Only these values: no id, history or stored state can be injected through a payload.
                foreach ( array( 'objectId', 'stage', 'entered' ) as $key )
                {
                    if ( isset( $payload['test_instance'][$key] ) && is_scalar( $payload['test_instance'][$key] ) )
                        $instance->$key = $key === 'stage' ? (string) $payload['test_instance'][$key] : (int) $payload['test_instance'][$key];
                }
                $instance->uuid = $uuid;
                $jobInfo['test_instance'] = true;
            }
            if ( $instance === null )
                return expQueueResult::fail( "instance $uuid not found", 'not_found' );
            if ( empty( $jobInfo['test_instance'] ) && self::movedOn( $instance, $payload ) )
                return expQueueResult::done( array( 'action' => $name, 'skipped' => true ), 'instance moved on' );
            if ( $jobId > 0 )
                $params['_job'] = (int) $jobId;
            if ( !empty( $jobInfo['uuid'] ) )
                $params['_job_uuid'] = (string) $jobInfo['uuid'];
            if ( !empty( $jobInfo['user'] ) )
                $params['_user'] = (int) $jobInfo['user'];
            if ( $action->isOutward() && $action instanceof expWorkflowOutwardAction )
                return $this->deliverAll( $action, $instance, $repository, $name, $payload, $params, $jobInfo );
            $outcome = $action->run( $instance, $params );
        }
        catch ( expQueueCancelledException $e )
        {
            throw $e;
        }
        catch ( expQueuePermanentException $e )
        {
            return expQueueResult::fail( self::message( $e ), $e->errorClass );
        }
        catch ( expQueueRetryableException $e )
        {
            return expQueueResult::retry( self::message( $e ), $e->retryAfter, $e->errorClass !== '' ? $e->errorClass : 'retryable' );
        }
        catch ( Throwable $e )
        {
            // An unclassified failure is retried: expqueue's MaxAttempts ends it in the dead letters. D:add-workflow-jobs-and-timers/2
            return expQueueResult::retry( self::message( $e ) );
        }
        // A returned queue result (defer, retry, done with data) goes to the queue unchanged. D:add-workflow-integrations/7
        if ( $outcome instanceof expQueueResult )
            return $outcome;
        // A returned `follow` (uuid of another job) is the result the watcher follows. D:add-workflow-integrations/5
        $data = array( 'action' => $name );
        if ( is_array( $outcome ?? null ) && isset( $outcome['follow'] ) && is_string( $outcome['follow'] ) )
            $data['follow'] = $outcome['follow'];
        return expQueueResult::done( $data );
    }

    /**
     * The instance was cancelled, or left (or re-entered) the stage the job was queued for; a payload without stage and
     * entry time (queued before the rule) never counts as moved on. D:fix-workflow-runtime-robustness/5
     *
     * @return bool
     */
    public static function movedOn( expWorkflowInstance $instance, array $payload )
    {
        if ( !isset( $payload['stage'], $payload['entered'] ) || !is_scalar( $payload['stage'] ) || !is_numeric( $payload['entered'] ) )
            return false;
        return $instance->status === 'cancelled' || (string) $instance->stage !== (string) $payload['stage']
            || (int) $instance->entered !== (int) $payload['entered'];
    }

    /**
     * An outward action runs per recipient through the gate and the ledger; the job ends by the fan-out rules.
     * D:add-workflow-outward-action-safeguards/5
     */
    protected function deliverAll( expWorkflowOutwardAction $action, expWorkflowInstance $instance,
                                   expWorkflowInstanceRepository $repository, $name, array $payload, array $params, array $jobInfo )
    {
        $ledger = $this->ledger ?? new expWorkflowDbOutwardLedger();
        $gate = $this->gate ?? new expWorkflowOutwardGate( $ledger );
        $ref = isset( $payload['ref'] ) && is_scalar( $payload['ref'] ) ? (string) $payload['ref'] : '';
        // Without a ref the ledger rows would be keyed by the action name and collide across places. D:add-workflow-outward-action-safeguards/4
        if ( $ref === '' )
            return expQueueResult::fail( "outward action $name has no ref", 'no_ref' );
        $jobUuid = (string) ( $jobInfo['uuid'] ?? '' );
        $mode = ( $payload['mode'] ?? '' ) === 'test' ? expWorkflowDeliveryMode::test() : expWorkflowDeliveryMode::live();
        $context = array( 'mode' => $mode, 'suppressed' => (string) ( $payload['suppressed'] ?? '' ), 'jobUuid' => $jobUuid );
        // A test job names its recipients (the tester): no gate, no ledger, no history. D:add-workflow-outward-action-safeguards/7
        // Only for an in-memory test instance and the job user as the sole recipient; anything else takes the gated path.
        $own = 'user:' . (int) ( $jobInfo['user'] ?? 0 );
        if ( $mode->isTest() && !empty( $jobInfo['test_instance'] ) && (int) ( $jobInfo['user'] ?? 0 ) > 0
            && !empty( $payload['recipients'] ) && is_array( $payload['recipients'] ) && array_unique( $payload['recipients'] ) === array( $own ) )
        {
            foreach ( $payload['recipients'] as $recipient )
            {
                $result = $action->deliver( $instance, $params, (string) $recipient, $mode );
                if ( !$result->isDelivered() )
                    return expQueueResult::fail( $result->message(), 'test_delivery' );
            }
            return expQueueResult::done( array( 'action' => $name ) );
        }
        $recipients = $action->recipients( $instance, $params );
        if ( !$recipients )
        {
            $this->note( $repository, $instance, $ref, $jobUuid, 'no recipients' );
            return expQueueResult::done( array( 'action' => $name ) );
        }
        $failed = 0;
        $ended = 0;
        $retryAfter = 0;
        $retryClass = 'retryable';
        // Non-repeat-safe: an unknown outcome is never repeated, a failed result does not retry the job. D:add-workflow-newsletter-send-action/7
        $repeatSafe = (bool) $action->repeatSafe();
        foreach ( $recipients as $recipient )
        {
            $delivering = false;
            try
            {
                $answer = $gate->decide( $instance->id, $ref, $recipient, $context );
                if ( $answer === expWorkflowOutwardGate::SKIP )
                    continue;
                if ( $answer === expWorkflowOutwardGate::OFF )
                    $this->note( $repository, $instance, $ref, $jobUuid, 'not delivered (outward delivery off)' );
                elseif ( strpos( $answer, expWorkflowOutwardGate::SUPPRESSED ) === 0 )
                    $this->note( $repository, $instance, $ref, $jobUuid, 'suppressed by ' . substr( $answer, strlen( expWorkflowOutwardGate::SUPPRESSED ) ) );
                elseif ( $answer === expWorkflowOutwardGate::DELIVER )
                {
                    $claim = $ledger->claim( $instance->id, $ref, $recipient, $jobUuid, $repeatSafe );
                    if ( $claim === expWorkflowOutwardLedger::UNKNOWN )
                        $this->note( $repository, $instance, $ref, $jobUuid, 'unknown outcome, not repeated' );
                    elseif ( $claim === expWorkflowOutwardLedger::DELIVER )
                    {
                        $delivering = true;
                        $result = $action->deliver( $instance, $params, $recipient, $mode );
                        if ( $result->isDelivered() )
                        {
                            // Sent already: a ledger error must not turn it into failed (a repeat would send twice). The row stays claimed.
                            try
                            {
                                $ledger->markDelivered( $instance->id, $ref, $recipient, $result->message() );
                            }
                            catch ( Throwable $e )
                            {
                                $this->safeNote( $repository, $instance, $ref, $jobUuid, 'delivered, ledger not updated: ' . $e->getMessage() );
                            }
                        }
                        else
                        {
                            $ledger->markFailed( $instance->id, $ref, $recipient, $result->message() );
                            // Nothing was sent: a retryable failure retries the job, any other ends it for a non-repeat-safe action.
                            if ( $repeatSafe || $result->isRetryable() )
                                $failed++;
                            else
                                $ended++;
                            // Counted above, so a history error must not run the catch below and count it twice.
                            $this->safeNote( $repository, $instance, $ref, $jobUuid, 'failed: ' . $result->message() );
                        }
                    }
                }
                // TEST answers are returned to the caller only (D8): nothing is recorded.
            }
            catch ( expQueueCancelledException $e )
            {
                throw $e;
            }
            catch ( Throwable $e )
            {
                $retryable = $e instanceof expQueueRetryableException;
                // Thrown inside deliver(): perhaps sent. The row stays claimed, so a retry of this job answers unknown.
                if ( $delivering && !$repeatSafe && !$retryable && !( $e instanceof expQueuePermanentException ) )
                {
                    $ended++;
                    $this->safeNote( $repository, $instance, $ref, $jobUuid, 'unknown outcome, not repeated: ' . $e->getMessage() );
                    continue;
                }
                // A retryable error says nothing was sent: retried, never sooner than its Retry-After.
                if ( $retryable )
                {
                    // The class belongs to the exception that sets the longest wait.
                    if ( (int) $e->retryAfter >= $retryAfter )
                    {
                        $retryAfter = (int) $e->retryAfter;
                        $retryClass = $e->errorClass !== '' ? $e->errorClass : 'retryable';
                    }
                }
                if ( $repeatSafe || $retryable || !$delivering )
                    $failed++;
                else
                    $ended++;
                // Neither bookkeeping step may end the loop: the remaining recipients still get their turn.
                try
                {
                    $ledger->markFailed( $instance->id, $ref, $recipient, $e->getMessage() );
                }
                catch ( Throwable $ignored )
                {
                }
                $this->safeNote( $repository, $instance, $ref, $jobUuid, 'failed: ' . $e->getMessage() );
            }
        }
        if ( $failed > 0 && $failed === count( $recipients ) - $ended )
            return expQueueResult::retry( 'every recipient failed', $retryAfter, $retryClass );
        return expQueueResult::done( array( 'action' => $name ) );
    }

    protected function safeNote( expWorkflowInstanceRepository $repository, expWorkflowInstance $instance, $ref, $jobUuid, $note )
    {
        try
        {
            $this->note( $repository, $instance, $ref, $jobUuid, $note );
        }
        catch ( Throwable $ignored )
        {
        }
    }

    protected function note( expWorkflowInstanceRepository $repository, expWorkflowInstance $instance, $ref, $jobUuid, $note )
    {
        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $instance->id;
        $entry->kind = 'delivery';
        $entry->firedBy = 'system';
        $entry->transition = $ref;
        $entry->toStage = $instance->stage;
        $entry->fromStage = $instance->stage;
        $entry->note = $note;
        $entry->jobUuid = $jobUuid;
        $entry->created = time();
        $repository->appendHistory( $entry );
    }

    /**
     * The message for the job's last error and event log, with the detail an exception keeps for the log (as
     * expAiException::detail(): no key, request or answer), which the editor-facing message leaves out.
     *
     * @return string
     */
    public static function message( Throwable $e )
    {
        $message = $e->getMessage();
        $detail = method_exists( $e, 'detail' ) ? trim( (string) $e->detail() ) : '';
        return $detail !== '' && strpos( $message, $detail ) === false ? $message . ' (' . $detail . ')' : $message;
    }
}
