<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * An action a workflow transition or stage may run. D:add-workflow-jobs-and-timers/1
 */
interface expWorkflowAction
{
    /**
     * @param array $params Action parameters from the definition.
     * @param array $definition The whole definition.
     * @return string|null A finding message key, or null when the parameters are valid.
     */
    public function validate( array $params, array $definition );

    /**
     * @param expWorkflowInstance $instance
     * @param array $params
     */
    public function run( expWorkflowInstance $instance, array $params );

    /**
     * @return bool True when the stage waits for the action's result. Every action runs in a worker (D2).
     */
    public function isJob();

    /**
     * @return bool True when the action sends to someone outside the system; it must then implement
     *              expWorkflowOutwardAction. D:add-workflow-outward-action-safeguards/1
     */
    public function isOutward();

    /**
     * @return string
     */
    public function label();
}
