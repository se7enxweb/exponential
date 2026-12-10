<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Queues one expai request; the port keeps expWorkflowExpAiDraftAction free of expai. D:add-workflow-integrations/5
 */
interface expWorkflowExpAiRequestPort
{
    /**
     * @param string $alias
     * @param array $request expai request (system, messages, max_tokens)
     * @param array $options expAiQueue::request() options
     * @return string uuid of the expai job
     */
    public function request( $alias, array $request, array $options );
}
