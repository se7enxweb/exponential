<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The triggers that fire on a fact about the object (not on a person, job or timer), asked in one place by engine,
 * validator, gate and sweep. Pure: the caller decides what holds. D:add-workflow-object-state-trigger/3
 */
class expWorkflowFactTransitions
{
    /** Fact kind => transition key that carries its parameters; the only place saying which triggers are automatic. D:add-workflow-condition-transitions/4 */
    const KINDS = array(
        'state' => 'state',
        'condition' => 'when',
    );

    /** @return string[] */
    public static function kinds()
    {
        return array_keys( self::KINDS );
    }

    /** @param mixed $by */
    public static function isFactKind( $by )
    {
        return is_string( $by ) && isset( self::KINDS[$by] );
    }

    /**
     * @param callable $holds Called with the transition array; true when its fact holds.
     * @return array|null First transition in definition order leaving the stage whose fact holds.
     */
    public static function firstHolding( expWorkflowDefinition $definition, $stageId, $holds )
    {
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['from'] ?? null ) === $stageId && self::isFactKind( $transition['by'] ?? null ) && $holds( $transition ) )
                return $transition;
        }
        return null;
    }
}
