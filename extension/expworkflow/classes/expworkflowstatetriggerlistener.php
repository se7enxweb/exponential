<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Listener of content/state/assign: queues one object check job, which starts the workflows bound to the new states
 * and moves on the instances waiting for them. It never fires an instance itself, because the engine's own state
 * assignment re-enters this listener inside the instance transaction. The drift listener stays as it is.
 * D:add-workflow-object-state-trigger/3, /5
 */
class expWorkflowStateTriggerListener
{
    /**
     * Event listener: never throws into the kernel's updateObjectState().
     *
     * @param int $objectID
     * @param int[] $stateIDs states newly assigned
     * @param expWorkflowQueue|null $queue tests pass a fake
     */
    public static function onStateAssign( $objectID, $stateIDs = array(), ?expWorkflowQueue $queue = null )
    {
        try
        {
            if ( !is_array( $stateIDs ) || !$stateIDs )
                return;
            $states = array();
            foreach ( array_values( $stateIDs ) as $stateID )
            {
                $state = eZContentObjectState::fetchById( (int) $stateID );
                $group = $state instanceof eZContentObjectState ? eZContentObjectStateGroup::fetchById( (int) $state->attribute( 'group_id' ) ) : null;
                if ( $group instanceof eZContentObjectStateGroup )
                    $states[(int) $stateID] = $group->attribute( 'identifier' ) . '/' . $state->attribute( 'identifier' );
            }
            if ( !$states )
                return;
            $repository = new expWorkflowDbInstanceRepository();
            // Early exit: without a rule for these states or a running instance no job is worth queuing. D:add-workflow-object-state-trigger/5a
            if ( !self::relevant( $states, ( new expWorkflowBindingStore() )->listRules(), $repository->runningForObject( (int) $objectID ) !== null ) )
                return;
            $queue = $queue ?? new expWorkflowExpQueue();
            if ( !$queue->available() )
            {
                // The sweep still covers transitions; starts are lost. D:add-workflow-object-state-trigger/5
                eZDebug::writeWarning( 'expworkflow: expqueue is not available, state assignment of object ' . (int) $objectID . ' not checked', __METHOD__ );
                return;
            }
            self::enqueue( $queue, (int) $objectID, $states, (int) eZUser::currentUserID() );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'State trigger failed: ' . $e->getMessage(), __METHOD__ );
        }
    }

    /**
     * Kernel-free: does the assignment concern a workflow at all? A job per assignment on every object would be noise.
     *
     * @param string[] $states 'group/state' of the new states
     * @param expWorkflowBinding[] $rules
     * @param bool $hasRunning the object has a running instance
     */
    public static function relevant( array $states, array $rules, $hasRunning )
    {
        if ( $hasRunning )
            return true;
        foreach ( $rules as $rule )
        {
            if ( $rule->enabled && $rule->isStateRule() && in_array( $rule->startState, $states, true ) )
                return true;
        }
        return false;
    }

    /**
     * @param array $states state id => 'group/state', in the order assigned
     * @return string uuid of the job
     */
    public static function enqueue( expWorkflowQueue $queue, $objectId, array $states, $userId, $now = null )
    {
        $ids = array_keys( $states );
        sort( $ids );
        // The time is part of the key: a repeated assignment in a later second must not be swallowed by the queue's
        // idempotency window. D:add-workflow-object-state-trigger/3
        return $queue->enqueue( 'expworkflow.check',
            array( 'object' => (int) $objectId, 'states' => array_values( $states ), 'user' => (int) $userId ),
            array( 'idempotency_key' => 'expwf:state:' . (int) $objectId . ':' . implode( ',', $ids ) . ':' . ( $now === null ? time() : (int) $now ),
                   'user_id' => (int) $userId ) );
    }
}
