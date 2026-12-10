<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Test fake of expWorkflowContentFacts. D:add-workflow-object-state-trigger/3
 */
class expWorkflowArrayContentFacts implements expWorkflowContentFacts
{
    /** @var array object id => string[] */
    protected $states;

    /** @var array object id => version => facts */
    protected $versionFacts = array();

    public function __construct( array $states = array() )
    {
        $this->states = $states;
    }

    public function setStates( $objectId, array $states )
    {
        $this->states[(int) $objectId] = array_values( $states );
    }

    public function objectStates( $objectId )
    {
        return $this->states[(int) $objectId] ?? array();
    }

    public function setVersionFacts( $objectId, $version, array $facts )
    {
        $this->versionFacts[(int) $objectId][(int) $version] = $facts;
    }

    public function versionFacts( $objectId, $version )
    {
        return $this->versionFacts[(int) $objectId][(int) $version] ?? array( 'attributes' => array(), 'related' => array() );
    }
}
