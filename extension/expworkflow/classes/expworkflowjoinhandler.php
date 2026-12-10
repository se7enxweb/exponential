<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Job type `expworkflow.join`: fires the join transition of a waiting source once every language of its round is
 * finished. D:add-workflow-translation-join/5
 */
class expWorkflowJoinHandler extends expQueueHandlerBase
{
    /** @var expWorkflowInstanceRepository|null */
    protected $repository;

    /** @var expWorkflowEngine|null */
    protected $engine;

    /** @var callable|null expWorkflowInstance => expWorkflowDefinition|null */
    protected $definitionOf;

    /** Without arguments everything comes from the database; tests pass fakes. */
    public function __construct( ?expWorkflowInstanceRepository $repository = null, ?expWorkflowEngine $engine = null, ?callable $definitionOf = null )
    {
        $this->repository = $repository;
        $this->engine = $engine;
        $this->definitionOf = $definitionOf;
    }

    public function run( expQueueJob $job, expQueueContext $context )
    {
        return $this->execute( $job->payloadArray() );
    }

    public function describe( expQueueJob $job )
    {
        return 'Workflow translation join';
    }

    /**
     * @param array $payload parent (instance id), entered (the parent's `entered` the round belongs to)
     * @return expQueueResult
     */
    public function execute( array $payload )
    {
        $parentId = isset( $payload['parent'] ) && is_numeric( $payload['parent'] ) ? (int) $payload['parent'] : 0;
        $entered = isset( $payload['entered'] ) && is_numeric( $payload['entered'] ) ? (int) $payload['entered'] : 0;
        try
        {
            $repository = $this->repository ?? new expWorkflowDbInstanceRepository();
            $parent = $parentId > 0 ? $repository->load( $parentId ) : null;
            // A parent that ended or moved on (by a person, a timer) closes the round. D:add-workflow-translation-join/5
            if ( $parent === null || !$parent->isRunning() || (int) $parent->entered !== $entered )
                return expQueueResult::done( array(), 'round ended' );

            $engine = $this->engine ?? new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
            // A concurrent change is no reason to drop the check: reload and fire again. D:add-workflow-translation-join/5
            for ( $attempt = 0; $attempt < 3; $attempt++ )
            {
                $definition = $this->definitionOf !== null ? call_user_func( $this->definitionOf, $parent ) : $this->loadDefinition( $parent );
                if ( $definition === null )
                    return expQueueResult::fail( "definition of instance $parentId not found", 'not_found' );
                $transitionId = null;
                foreach ( $definition->transitions() as $t )
                {
                    if ( ( $t['by'] ?? null ) === 'join' && ( $t['from'] ?? null ) === $parent->stage && isset( $t['id'] ) )
                        $transitionId = (string) $t['id'];
                }
                if ( $transitionId === null )
                    return expQueueResult::done( array(), 'round ended' );

                $result = $repository->transaction( function () use ( $engine, $repository, $parent, $definition, $transitionId, $entered )
                {
                    $repository->lockInstance( $parent->id );
                    return $engine->fire( $parent, $definition, $transitionId, 'join', array( 'joinEntered' => $entered ) );
                } );
                if ( $result->ok || $result->reason !== 'stale' )
                    break;
                $parent = $repository->load( $parentId );
                if ( $parent === null || !$parent->isRunning() || (int) $parent->entered !== $entered )
                    return expQueueResult::done( array(), 'round ended' );
            }
            if ( !$result->ok && $result->reason === 'stale' )
                return expQueueResult::retry( 'the instance kept changing', 0, 'stale' );
            if ( !$result->ok )
                return expQueueResult::done( array( 'refused' => $result->reason ), 'round not complete' );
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
        return expQueueResult::done( array( 'fired' => $transitionId ) );
    }

    protected function loadDefinition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }
}
