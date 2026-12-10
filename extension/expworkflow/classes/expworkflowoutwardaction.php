<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * An action that sends to recipients outside the system. Recipient keys are stable (user:42, hook:7, channel:x, list:3).
 * D:add-workflow-outward-action-safeguards/1
 */
interface expWorkflowOutwardAction
{
    /**
     * @return string[] Recipient keys the action would send to now.
     */
    public function recipients( expWorkflowInstance $instance, array $params );

    /**
     * @param string $recipient A key from recipients().
     * @return expWorkflowDeliveryResult
     */
    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode );

    /**
     * @param string $recipient A key from recipients().
     * @return array What deliver() would send, for display.
     */
    public function preview( expWorkflowInstance $instance, array $params, $recipient );

    /**
     * @return bool
     */
    public function sendsMail();

    /**
     * @return bool True when sending the same thing twice does no harm.
     */
    public function repeatSafe();
}
