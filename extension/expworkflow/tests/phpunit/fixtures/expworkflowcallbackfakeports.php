<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Recording ports for expWorkflowCallbackService: a real engine on an array repository, hooks and secrets as arrays.
 * D:add-workflow-inbound-callbacks/6
 */
class expWorkflowCallbackFakePorts implements expWorkflowCallbackPorts
{
    /** @var expWorkflowArrayInstanceRepository */
    public $repo;
    /** @var expWorkflowEngine */
    public $engine;
    /** @var expWorkflowDefinition */
    public $definition;
    public $enabled = true;
    public $key = 'k-0123456789abcdef0123456789abcdef';
    public $skew = 300;
    public $maxBody = 16384;
    public $addressLimit = 100;
    public $failureLimit = 10;
    public $hits = array();
    public $failures = array();
    /** @var array name => expWorkflowHook */
    public $hooks = array();
    /** @var array ref => secret */
    public $secrets = array();
    /** @var array[] fire options seen */
    public $fired = array();
    /** @var array[] status, reason, address, uuid */
    public $log = array();
    public $calls = array();
    public $throwInLog = false;
    public $throwInRecord = false;

    public function __construct( expWorkflowDefinition $definition )
    {
        $this->definition = $definition;
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->engine = new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() );
    }

    public function enabled() { return $this->enabled; }
    public function tokenKey() { return $this->key; }
    public function clockSkew() { return $this->skew; }
    public function maxBodyBytes() { return $this->maxBody; }

    public function allowAddress( $address )
    {
        $this->calls[] = 'allowAddress';
        $this->hits[$address] = ( $this->hits[$address] ?? 0 ) + 1;
        return $this->hits[$address] <= $this->addressLimit;
    }

    public function instanceFailuresExceeded( $uuid )
    {
        $this->calls[] = 'instanceFailuresExceeded';
        return ( $this->failures[$uuid] ?? 0 ) >= $this->failureLimit;
    }

    public function recordInstanceFailure( $uuid )
    {
        if ( $this->throwInRecord )
            throw new UnexpectedValueException( 'counter directory vanished' );
        $this->failures[$uuid] = ( $this->failures[$uuid] ?? 0 ) + 1;
    }

    public function instance( $uuid )
    {
        $this->calls[] = 'instance';
        return $this->repo->loadByUuid( $uuid );
    }

    public function definition( expWorkflowInstance $instance ) { return $this->definition; }
    public function hook( $name ) { return $this->hooks[$name] ?? null; }
    public function secret( $ref ) { return $this->secrets[$ref] ?? null; }

    public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, array $options )
    {
        $this->calls[] = 'fire';
        $this->fired[] = $options;
        return $this->engine->fire( $instance, $definition, $transitionId, 'callback', $options );
    }

    public function log( $status, $reason, $address, $instanceUuid )
    {
        if ( $this->throwInLog )
            throw new RuntimeException( 'log broken' );
        $this->log[] = array( $status, $reason, $address, $instanceUuid );
    }
}
