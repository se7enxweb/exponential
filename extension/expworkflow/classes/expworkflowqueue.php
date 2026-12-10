<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The queue as the workflow sees it. The engine effects, the handlers and the sweep use only this port, so they test
 * without a database. D:add-workflow-jobs-and-timers/7
 */
interface expWorkflowQueue
{
    /**
     * @param string $type job type
     * @param array $payload
     * @param array $options as expQueue::enqueue(), e.g. idempotency_key, not_before, depends_on
     * @return string the job uuid; a taken idempotency key returns the uuid of the first job
     */
    public function enqueue( $type, array $payload = array(), array $options = array() );

    /** @return string|null the job state (queued, ready, running, retry, held, done, dead, cancelled), null when unknown */
    public function state( $uuid );

    /** @return array the result of a finished job, empty when there is none or the job is unknown. D:add-workflow-integrations/5 */
    public function result( $uuid );

    /** Cancels a job that has not ended; a job that ended or is unknown is left alone. */
    public function cancel( $uuid );

    /** @return int number of jobs of this type in state dead (dead letters). D:add-workflow-admin-ui/8 */
    public function deadCount( $type );

    /** @return bool whether jobs can be enqueued at all (expqueue present and installed). D:add-workflow-jobs-and-timers/8 */
    public function available();
}
