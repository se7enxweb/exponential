<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * What the kernel says about an object, as the fact transitions ask for it. D:add-workflow-object-state-trigger/3
 */
interface expWorkflowContentFacts
{
    /**
     * @param int $objectId
     * @return string[] The object's content states as `group/state`, read fresh on each call.
     */
    public function objectStates( $objectId );

    /**
     * What the version's attributes and relations hold, for the condition tests; built once per evaluation.
     * D:add-workflow-condition-transitions/3
     * @param int $objectId
     * @param int $version
     * @return array array( 'attributes' => array( identifier => array( 'datatype', 'filled', 'alt_text', 'relations' ) ),
     *               'related' => string[] class identifiers of the objects the version relates to )
     */
    public function versionFacts( $objectId, $version );
}
