<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Listener of content/cache/version (a version was stored): queues one check of the instance running on that version,
 * so a condition transition fires when the author completes the article. It never fires an instance itself and never
 * throws into the kernel's store. The gate's rebase path uses enqueueCheck() as well.
 * D:add-workflow-condition-transitions/5
 */
class expWorkflowConditionSaveListener
{
    /**
     * Event listener of content/cache/version.
     *
     * @param int $objectID
     * @param int $versionNo
     * @param expWorkflowQueue|null $queue tests pass a fake
     * @param expWorkflowInstanceRepository|null $repository
     * @param callable|null $definitionOf expWorkflowInstance => expWorkflowDefinition|null
     */
    public static function onVersionStored( $objectID, $versionNo = 0, ?expWorkflowQueue $queue = null,
                                            ?expWorkflowInstanceRepository $repository = null, ?callable $definitionOf = null )
    {
        try
        {
            $repository = $repository ?? new expWorkflowDbInstanceRepository();
            $instance = $repository->runningForVersion( (int) $objectID, (int) $versionNo );
            if ( $instance === null )
                return;
            $key = 'expwf:save:' . (int) $instance->id . ':' . (int) $versionNo . ':' . time();
            self::enqueueCheck( $instance, $key, $queue, $definitionOf );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'Condition save listener failed: ' . $e->getMessage(), __METHOD__ );
        }
    }

    /**
     * Queues a check of the instance in its current stage, when that stage has a condition transition. Nothing happens
     * without expqueue: the sweep still checks. Never throws.
     *
     * @return string|null uuid of the job
     */
    public static function enqueueCheck( expWorkflowInstance $instance, $idempotencyKey, ?expWorkflowQueue $queue = null, ?callable $definitionOf = null )
    {
        try
        {
            $definition = $definitionOf !== null ? call_user_func( $definitionOf, $instance ) : self::loadDefinition( $instance );
            if ( !$definition instanceof expWorkflowDefinition || !self::hasConditionTransition( $definition, (string) $instance->stage ) )
                return null;
            $queue = $queue ?? new expWorkflowExpQueue();
            if ( !$queue->available() )
            {
                // The validator reports queue_missing; the sweep still evaluates the stage. D:add-workflow-condition-transitions/5
                eZDebug::writeWarning( "expworkflow: expqueue is not available, no check for instance {$instance->uuid}", __METHOD__ );
                return null;
            }
            return $queue->enqueue( 'expworkflow.check', self::payload( $instance ),
                array( 'idempotency_key' => (string) $idempotencyKey,
                       'user_id' => (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' ) ) );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'Condition check not queued: ' . $e->getMessage(), __METHOD__ );
            return null;
        }
    }

    /** Kernel-free: the check handler requires stage and entered to match the instance. */
    public static function payload( expWorkflowInstance $instance )
    {
        return array( 'instance' => $instance->uuid, 'stage' => (string) $instance->stage, 'entered' => (int) $instance->entered );
    }

    /** Kernel-free: a transition leaving the stage is a condition transition. */
    public static function hasConditionTransition( expWorkflowDefinition $definition, $stageId )
    {
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['from'] ?? null ) === $stageId && ( $transition['by'] ?? null ) === 'condition' )
                return true;
        }
        return false;
    }

    protected static function loadDefinition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }
}
