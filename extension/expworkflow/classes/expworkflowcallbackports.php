<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * What expWorkflowCallbackService needs from the kernel, so the checks of an inbound callback stay kernel-free and
 * testable. The clock is the `$now` the caller passes to handle(). D:add-workflow-inbound-callbacks/6
 */
interface expWorkflowCallbackPorts
{
    /** @return bool `[Callback] Enabled` is `enabled` */
    public function enabled();

    /** @return string|null the token key (D3), null when unavailable */
    public function tokenKey();

    /** @return int `[Callback] ClockSkew` in seconds */
    public function clockSkew();

    /** @return int `[Callback] MaxBodyBytes` */
    public function maxBodyBytes();

    /** Counts the request of the client address; false when it is over `[Callback] MaxRequestsPerMinute`. */
    public function allowAddress( $address );

    /** @return bool the instance is at `[Callback] MaxFailuresPerInstance` failures in the window; counts nothing */
    public function instanceFailuresExceeded( $uuid );

    /** Counts one refused attempt for a well-formed instance uuid. */
    public function recordInstanceFailure( $uuid );

    /** @return expWorkflowInstance|null */
    public function instance( $uuid );

    /** @return expWorkflowDefinition|null the definition version the instance runs on */
    public function definition( expWorkflowInstance $instance );

    /** @return expWorkflowHook|null the hook with this name, enabled or not */
    public function hook( $name );

    /** @return string|null the secret of a secret reference, null when unresolvable */
    public function secret( $ref );

    /** @return expWorkflowFireResult expWorkflowEngine::fire() with `by` callback */
    public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, array $options );

    /** One line of the callback log; never the token, the signature, the body or the note. D:add-workflow-inbound-callbacks/9 */
    public function log( $status, $reason, $address, $instanceUuid );
}
