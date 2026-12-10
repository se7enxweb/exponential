<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Job type `expworkflow.watch`: waits for the action job of a stage and fires its `done` or `failed` transition.
 * D:add-workflow-jobs-and-timers/4
 */
class expWorkflowWatchHandler extends expQueueHandlerBase
{
    /** @var expWorkflowInstanceRepository|null */
    protected $repository;

    /** @var expWorkflowQueue|null */
    protected $queue;

    /** @var expWorkflowEngine|null */
    protected $engine;

    /** @var callable|null expWorkflowInstance => expWorkflowDefinition|null */
    protected $definitionOf;

    /** @var int|null */
    protected $systemUserId;

    /** @var int|null */
    protected $interval;

    /** Without arguments everything comes from the database and the ini; tests pass fakes. */
    public function __construct( ?expWorkflowInstanceRepository $repository = null, ?expWorkflowQueue $queue = null,
                                 ?expWorkflowEngine $engine = null, ?callable $definitionOf = null,
                                 $systemUserId = null, $interval = null )
    {
        $this->repository = $repository;
        $this->queue = $queue;
        $this->engine = $engine;
        $this->definitionOf = $definitionOf;
        $this->systemUserId = $systemUserId;
        $this->interval = $interval;
    }

    public function run( expQueueJob $job, expQueueContext $context )
    {
        return $this->execute( $job->payloadArray() );
    }

    public function describe( expQueueJob $job )
    {
        return 'Workflow watcher';
    }

    /**
     * @param array $payload instance (uuid), job (uuid)
     * @return expQueueResult
     */
    public function execute( array $payload )
    {
        $uuid = isset( $payload['instance'] ) && is_scalar( $payload['instance'] ) ? (string) $payload['instance'] : '';
        $jobUuid = isset( $payload['job'] ) && is_scalar( $payload['job'] ) ? (string) $payload['job'] : '';
        try
        {
            $repository = $this->repository ?? new expWorkflowDbInstanceRepository();
            $instance = $repository->loadByUuid( $uuid );
            if ( $instance === null )
                return expQueueResult::fail( "instance $uuid not found", 'not_found' );

            // Leaving the stage clears wait_job; the watcher is not cancelled. D:add-workflow-jobs-and-timers/4a
            if ( $instance->waitJob !== $jobUuid )
                return expQueueResult::done( array(), 'instance moved on' );

            $queue = $this->queue ?? new expWorkflowExpQueue();
            // A done job whose result has `follow` is replaced by that job, at most 5 hops; the source passed to
            // fire() stays wait_job. D:add-workflow-integrations/5
            $watched = $jobUuid;
            $hops = 0;
            while ( true )
            {
                $state = $queue->state( $watched );
                if ( $state !== 'done' )
                    break;
                $follow = $queue->result( $watched )['follow'] ?? null;
                if ( !is_string( $follow ) || $follow === '' )
                    break;
                if ( ++$hops > 5 )
                {
                    $state = 'dead';
                    break;
                }
                $watched = $follow;
            }
            // A purged job cannot report success. D:add-workflow-jobs-and-timers/4
            if ( $state === null )
                $on = 'failed';
            elseif ( !in_array( $state, array( 'done', 'dead', 'cancelled' ), true ) )
                return expQueueResult::defer( $this->interval ?? $this->watchInterval() );
            else
                $on = $state === 'done' ? 'done' : 'failed';

            $definition = $this->definitionOf !== null ? call_user_func( $this->definitionOf, $instance ) : $this->loadDefinition( $instance );
            if ( $definition === null )
            {
                $this->clearWait( $repository, $uuid, $jobUuid );
                return expQueueResult::fail( "definition of instance $uuid not found", 'not_found' );
            }
            $transition = null;
            foreach ( $definition->transitions() as $t )
            {
                if ( ( $t['by'] ?? null ) === 'job' && ( $t['from'] ?? null ) === $instance->stage && ( $t['on'] ?? null ) === $on )
                    $transition = $t;
            }
            if ( $transition === null )
            {
                // The instance stays in its stage, but the sweep must not hand the same job over every minute. D:add-workflow-jobs-and-timers/9
                $this->clearWait( $repository, $uuid, $jobUuid );
                return expQueueResult::fail( "stage {$instance->stage} has no job transition on $on", 'no_transition' );
            }

            $engine = $this->engine ?? new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
            $userId = $this->systemUserId ?? (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );
            // A concurrent change is no reason to drop the result: reload and fire again. D:fix-workflow-runtime-robustness/1
            for ( $attempt = 0; $attempt < 3; $attempt++ )
            {
                $result = $engine->fire( $instance, $definition, (string) $transition['id'], 'job',
                    array( 'userId' => $userId, 'comment' => '', 'jobUuid' => $jobUuid ) );
                if ( $result->ok || $result->reason !== 'stale' )
                    break;
                $instance = $repository->loadByUuid( $uuid );
                if ( $instance === null || $instance->waitJob !== $jobUuid )
                    return expQueueResult::done( array(), 'instance moved on' );
            }
            if ( !$result->ok && $result->reason === 'stale' )
                return expQueueResult::retry( 'the instance kept changing', 0, 'stale' );
            // Any other refusal means the instance is no longer waiting for this job ("Old job result").
            if ( !$result->ok )
            {
                $this->clearWait( $repository, $uuid, $jobUuid );
                return expQueueResult::done( array( 'refused' => $result->reason ), 'instance moved on' );
            }
        }
        catch ( expQueueCancelledException $e )
        {
            throw $e;
        }
        catch ( expQueuePermanentException $e )
        {
            return expQueueResult::fail( $e->getMessage(), $e->errorClass );
        }
        catch ( expQueueRetryableException $e )
        {
            return expQueueResult::retry( $e->getMessage(), $e->retryAfter, $e->errorClass !== '' ? $e->errorClass : 'retryable' );
        }
        catch ( Throwable $e )
        {
            return expQueueResult::retry( $e->getMessage() );
        }
        return expQueueResult::done( array( 'fired' => $on ) );
    }

    /** Forgets the job when the instance still waits for it; a refused or impossible result is final. */
    protected function clearWait( expWorkflowInstanceRepository $repository, $uuid, $jobUuid )
    {
        $fresh = $repository->loadByUuid( $uuid );
        // Compare-and-set on the job: no stale copy of the other columns is written. D:fix-workflow-runtime-robustness/7
        if ( $fresh !== null )
            $repository->clearWaitJob( $fresh->id, $jobUuid );
    }

    protected function watchInterval()
    {
        $seconds = (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'WatchInterval' );
        return $seconds > 0 ? $seconds : 30;
    }

    protected function loadDefinition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }
}
