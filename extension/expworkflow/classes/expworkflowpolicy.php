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
}
