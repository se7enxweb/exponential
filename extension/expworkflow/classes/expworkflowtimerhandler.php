<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Job type `expworkflow.timer`: fires the timer transition of a due `fire` row, or sends the reminder of a `remind` row.
 * D:add-workflow-jobs-and-timers/5
 */
class expWorkflowTimerHandler extends expQueueHandlerBase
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

    /** Without arguments everything comes from the database and the ini; tests pass fakes. */
    public function __construct( ?expWorkflowInstanceRepository $repository = null, ?expWorkflowQueue $queue = null,
                                 ?expWorkflowEngine $engine = null, ?callable $definitionOf = null, $systemUserId = null )
    {
        $this->repository = $repository;
        $this->queue = $queue;
        $this->engine = $engine;
        $this->definitionOf = $definitionOf;
        $this->systemUserId = $systemUserId;
    }

    public function run( expQueueJob $job, expQueueContext $context )
    {
        return $this->execute( $job->payloadArray() );
    }

    public function describe( expQueueJob $job )
    {
        return 'Workflow timer';
    }

    /**
     * @param array $payload instance (uuid), timer (row id)
     * @return expQueueResult
     */
    public function execute( array $payload )
    {
        $uuid = isset( $payload['instance'] ) && is_scalar( $payload['instance'] ) ? (string) $payload['instance'] : '';
        $rowId = isset( $payload['timer'] ) && is_numeric( $payload['timer'] ) ? (int) $payload['timer'] : 0;
        try
        {
            $repository = $this->repository ?? new expWorkflowDbInstanceRepository();
            $row = $repository->timerRow( $rowId );
            if ( $row === null || $row['state'] !== 'pending' )
                return expQueueResult::done( array(), 'timer not pending' );
            $instance = $repository->loadByUuid( $uuid );
            if ( $instance === null )
            {
                $repository->setTimerState( $rowId, 'cancelled' );
                return expQueueResult::fail( "instance $uuid not found", 'not_found' );
            }
            if ( (int) $row['instance_id'] !== (int) $instance->id )
                return expQueueResult::fail( "timer $rowId does not belong to instance $uuid", 'mismatch' );

            $definition = $this->definitionOf !== null ? call_user_func( $this->definitionOf, $instance ) : $this->loadDefinition( $instance );
            if ( $definition === null )
            {
                // An ended row left pending would be fired by every sweep. D:add-workflow-jobs-and-timers/9
                $repository->setTimerState( $rowId, 'cancelled' );
                return expQueueResult::fail( "definition of instance $uuid not found", 'not_found' );
            }
            $transition = null;
            foreach ( $definition->transitions() as $t )
            {
                if ( ( $t['id'] ?? null ) === $row['transition'] )
                    $transition = $t;
            }
            if ( $transition === null )
            {
                // An ended row left pending would be fired by every sweep. D:add-workflow-jobs-and-timers/9
                $repository->setTimerState( $rowId, 'cancelled' );
                return expQueueResult::fail( "transition {$row['transition']} not in the definition", 'no_transition' );
            }
            // The row belongs to a stage left meanwhile (or a finished instance): nothing to do.
            if ( !$instance->isRunning() || ( $transition['from'] ?? null ) !== $instance->stage )
            {
                $repository->setTimerState( $rowId, 'cancelled' );
                return expQueueResult::done( array(), 'instance moved on' );
            }

            $userId = $this->systemUserId ?? (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );
            if ( $row['kind'] === 'remind' )
            {
                $planner = new expWorkflowTimerPlanner( $this->queue ?? new expWorkflowExpQueue(), $userId, null, null, null );
                $fireDue = $repository->fireTimerDue( $instance->id, (string) $row['transition'] );
                $planner->runReminder( $instance, $transition, $fireDue ?? (int) $row['due'], $rowId );
                $repository->setTimerState( $rowId, 'fired' );
                return expQueueResult::done( array( 'reminded' => $row['transition'] ) );
            }

            $engine = $this->engine ?? new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
            // A concurrent change (vote, reviewer edit, migration) is no reason to drop the timer: reload and fire again.
            // D:fix-workflow-runtime-robustness/1
            for ( $attempt = 0; $attempt < 3; $attempt++ )
            {
                // The fire and the row's end commit together. D:add-workflow-jobs-and-timers/5
                $result = $repository->transaction( function () use ( $engine, $repository, $instance, $definition, $row, $rowId, $userId )
                {
                    // Instance row first, timer rows after it, as fire() and cancel() lock them. D:fix-workflow-runtime-robustness/12
                    $repository->lockInstance( $instance->id );
                    // Leaving the stage cancels the jobs of its pending rows, and this one is running. D:add-workflow-jobs-and-timers/5
                    $repository->detachTimerJob( $rowId );
                    $result = $engine->fire( $instance, $definition, (string) $row['transition'], 'timer', array( 'userId' => $userId, 'comment' => '' ) );
                    if ( !$result->ok && $result->reason === 'stale' )
                        $repository->setTimerJob( $rowId, (string) $row['job_uuid'] );
                    else
                        // A refused fire ends the row too, or the sweep finds it lost every minute. D:add-workflow-jobs-and-timers/9
                        $repository->setTimerState( $rowId, $result->ok ? 'fired' : 'cancelled' );
                    return $result;
                } );
                if ( $result->ok || $result->reason !== 'stale' )
                    break;
                $instance = $repository->loadByUuid( $uuid );
                if ( $instance === null )
                    return expQueueResult::retry( "instance $uuid not found after a concurrent change" );
            }
            if ( !$result->ok && $result->reason === 'stale' )
                return expQueueResult::retry( 'the instance kept changing', 0, 'stale' );
            if ( !$result->ok )
                return expQueueResult::done( array( 'refused' => $result->reason ), 'instance moved on' );
            $this->notifyExpired( $instance, $transition, $definition, $rowId );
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
        return expQueueResult::done( array( 'fired' => $row['transition'] ) );
    }

    /** The assignees of the stage the timer left hear of it. Never throws. D:add-notification-channels/14 */
    protected function notifyExpired( expWorkflowInstance $instance, array $transition, expWorkflowDefinition $definition, $rowId )
    {
        try
        {
            $notifications = expWorkflowNotifications::instance();
            if ( !$notifications->available() )
                return;
            $left = $definition->stage( (string) ( $transition['from'] ?? '' ) );
            if ( !is_array( $left ) )
                return;
            $users = expWorkflowRecipients::resolve( $instance, $left, array( 'assignees' ) )['users'];
            $notifications->timerExpired( $instance, $users, $rowId );
        }
        catch ( Throwable $e )
        {
            // a notification never changes the queue result
        }
    }

    protected function loadDefinition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }
}
