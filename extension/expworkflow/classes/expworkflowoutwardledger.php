<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The outward ledger: one row per instance, action reference and recipient. claim() before delivering,
 * markDelivered() or markFailed() after. expWorkflowDbOutwardLedger uses the database,
 * expWorkflowArrayOutwardLedger memory for unit tests. D:add-workflow-outward-action-safeguards/4
 */
interface expWorkflowOutwardLedger
{
    const DELIVER = 'deliver';
    const SKIP = 'skip';
    const UNKNOWN = 'unknown';

    const STATE_CLAIMED = 'claimed';
    const STATE_DELIVERED = 'delivered';
    const STATE_FAILED = 'failed';
    const STATE_UNKNOWN = 'unknown';

    /** Longest stored detail, in bytes. */
    const DETAIL_LIMIT = 2048;

    /**
     * Claims the row, or applies the rules to the row that exists.
     * @return string DELIVER (the caller owns the row now), SKIP (done or another job's), or UNKNOWN (the same job
     *                died after claiming and the action is not repeat-safe; the row is marked unknown)
     */
    public function claim( $instanceId, $actionRef, $recipient, $jobUuid, $repeatSafe );

    /** @return void */
    public function markDelivered( $instanceId, $actionRef, $recipient, $detail = '' );

    /** @return void */
    public function markFailed( $instanceId, $actionRef, $recipient, $detail = '' );

    /** @return array|null state, job_uuid, detail, recipient_hash of the row */
    public function row( $instanceId, $actionRef, $recipient );
}
