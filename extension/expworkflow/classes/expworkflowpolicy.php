<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Value lists the role editor offers for the Workflow and Transition limitations of the module expworkflow
 * (the kernel instantiates the class with an empty array). D:add-workflow-runtime/6
 */
class expWorkflowPolicy
{
    public function __construct( $parameters = array() )
    {
    }

    /** @return array[] id/name pairs, one per workflow identifier */
    public function workflows()
    {
        return self::workflowValues( ( new expWorkflowDefinitionStore() )->listVersions() );
    }

    /** @return array[] id/name pairs, id is `<identifier>/<transition id>`, of the published definitions */
    public function transitions()
    {
        $store = new expWorkflowDefinitionStore();
        $bodies = array();
        foreach ( self::workflowValues( $store->listVersions() ) as $workflow )
        {
            $row = $store->fetch( $workflow['id'] );
            if ( $row )
                $bodies[$workflow['id']] = (string) $row['body'];
        }
        return self::transitionValues( $bodies );
    }

    /** @return array[] id/name pairs, id is `<identifier>/<stage id>`, of the published definitions */
    public function stages()
    {
        $store = new expWorkflowDefinitionStore();
        $bodies = array();
        foreach ( self::workflowValues( $store->listVersions() ) as $workflow )
        {
            $row = $store->fetch( $workflow['id'] );
            if ( $row )
                $bodies[$workflow['id']] = (string) $row['body'];
        }
        return self::stageValues( $bodies );
    }

    /** @param array[] $rows listVersions() rows */
    public static function workflowValues( array $rows ): array
    {
        $out = array();
        foreach ( $rows as $row )
        {
            $id = (string) $row['identifier'];
            if ( !isset( $out[$id] ) )
                $out[$id] = array( 'id' => $id, 'name' => (string) $row['name'] . ' (' . $id . ')' );
        }
        return array_values( $out );
    }

    /** @param string[] $bodies definition JSON by identifier */
    public static function transitionValues( array $bodies ): array
    {
        $out = array();
        foreach ( $bodies as $identifier => $json )
        {
            try
            {
                $definition = expWorkflowDefinition::fromJson( $json );
            }
            catch ( \Throwable $e )
            {
                continue;
            }
            foreach ( $definition->transitions() as $transition )
            {
                if ( !isset( $transition['id'] ) )
                    continue;
                $label = expWorkflowInboxLogic::label( $transition, $transition['id'] );
                $out[] = array( 'id' => $identifier . '/' . $transition['id'], 'name' => $identifier . ': ' . $label );
            }
        }
        return $out;
    }

    /** @param string[] $bodies definition JSON by identifier */
    public static function stageValues( array $bodies ): array
    {
        $out = array();
        foreach ( $bodies as $identifier => $json )
        {
            try
            {
                $definition = expWorkflowDefinition::fromJson( $json );
            }
            catch ( \Throwable $e )
            {
                continue;
            }
            foreach ( $definition->stages() as $stage )
            {
                if ( !isset( $stage['id'] ) || !is_string( $stage['id'] ) || $stage['id'] === '' )
                    continue;
                $name = isset( $stage['name'] ) && is_string( $stage['name'] ) && $stage['name'] !== '' ? $stage['name'] : $stage['id'];
                $out[] = array( 'id' => $identifier . '/' . $stage['id'], 'name' => $identifier . ': ' . $name );
            }
        }
        return $out;
    }
}
