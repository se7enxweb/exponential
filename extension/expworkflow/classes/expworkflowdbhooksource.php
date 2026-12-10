<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The hook source backed by expwf_hook. D:add-workflow-integrations/4
 */
class expWorkflowDbHookSource implements expWorkflowHookSource
{
    public function fetchByName( $name )
    {
        return expWorkflowHook::fetchByName( $name );
    }

    public function fetchById( $id )
    {
        return expWorkflowHook::fetchById( $id );
    }

    /** @return string[] names of all hooks, enabled or not */
    public function names()
    {
        return array_map( static function ( $hook ) { return $hook->name; }, expWorkflowHook::fetchAll() );
    }

    public function enabledMatching( $identifier, $transition, $stage )
    {
        return expWorkflowHook::enabledMatching( $identifier, $transition, $stage );
    }

    public function enabledMatchingSiteEvent( string $event, string $scope ): array
    {
        return expWorkflowHook::enabledMatchingSiteEvent( $event, $scope );
    }
}
