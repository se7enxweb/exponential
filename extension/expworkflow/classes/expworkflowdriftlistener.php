<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Notices a state assigned by hand that is not the stage of the object's running instance. D:add-workflow-runtime/8
 *
 * It records the drift (drift_state and a history entry) and never moves the stage. Registered in site.ini
 * [Event] Listeners[] for content/state/assign.
 */
class expWorkflowDriftListener
{
    /**
     * Event listener: never throws into the kernel's updateObjectState().
     *
     * @param int $objectID
     * @param int[] $stateIDs states newly assigned
     */
    public static function onStateAssign( $objectID, $stateIDs = array() )
    {
        try
        {
            if ( !is_array( $stateIDs ) || !$stateIDs )
                return;
            $repository = new expWorkflowDbInstanceRepository();
            $instance = $repository->runningForObject( (int) $objectID ); // cheap exit for objects without a workflow
            if ( !$instance )
                return;
            $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
            if ( !$rows )
                return;
            $definition = expWorkflowDefinition::fromJson( $rows[0]['body'] );
            foreach ( $stateIDs as $stateID )
            {
                $state = eZContentObjectState::fetchById( (int) $stateID );
                if ( !$state instanceof eZContentObjectState )
                    continue;
                $group = eZContentObjectStateGroup::fetchById( (int) $state->attribute( 'group_id' ) );
                if ( !$group instanceof eZContentObjectStateGroup )
                    continue;
                if ( self::record( $repository, $instance, $definition, (string) $group->attribute( 'identifier' ),
                    (string) $state->attribute( 'identifier' ), (int) eZUser::currentUserID() ) )
                    break;
            }
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'Drift check failed: ' . $e->getMessage(), __METHOD__ );
        }
    }

    /**
     * Kernel-free decision. A state of the definition's group other than the current stage is drift.
     *
     * @param expWorkflowInstance|null $instance the running instance of the object
     * @return bool true when drift was recorded
     */
    public static function record( expWorkflowInstanceRepository $repository, $instance, expWorkflowDefinition $definition,
        $groupIdentifier, $stateIdentifier, $userId, $now = null )
    {
        if ( !$instance instanceof expWorkflowInstance || $instance->status !== 'running' )
            return false;
        if ( $groupIdentifier !== expWorkflowStateSync::groupIdentifier( $definition ) )
            return false;
        // The engine assigns exactly the current stage. D:add-workflow-runtime/8
        if ( $stateIdentifier === '' || $stateIdentifier === $instance->stage )
            return false;

        $instance->driftState = substr( $stateIdentifier, 0, 45 );
        $repository->saveDriftState( $instance );

        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $instance->id;
        $entry->fromStage = $instance->stage;
        $entry->toStage = $instance->stage;
        $entry->transition = '';
        $entry->firedBy = 'system';
        $entry->userId = (int) $userId;
        $entry->note = 'drift:' . $stateIdentifier;
        $entry->created = $now === null ? time() : (int) $now;
        $repository->appendHistory( $entry );
        return true;
    }
}
