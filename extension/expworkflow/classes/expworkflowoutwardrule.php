<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The rules for an existing ledger row, shared by both ledgers so they cannot drift apart.
 * D:add-workflow-outward-action-safeguards/4
 */
class expWorkflowOutwardRule
{
    /** @return string the row's recipient hash */
    public static function hash( $recipient )
    {
        return sha1( (string) $recipient );
    }

    /** @return string detail cut to the stored limit */
    public static function detail( $detail )
    {
        // Cut on a character boundary: a split UTF-8 sequence fails the insert on utf8mb4. D:add-workflow-outward-action-safeguards/4
        return mb_strcut( (string) $detail, 0, expWorkflowOutwardLedger::DETAIL_LIMIT, 'UTF-8' );
    }

    /**
     * @param string $state state of the existing row
     * @param string $rowJob job_uuid of the existing row
     * @return string expWorkflowOutwardLedger::DELIVER, SKIP or UNKNOWN
     */
    public static function decide( $state, $rowJob, $jobUuid, $repeatSafe )
    {
        if ( $rowJob !== (string) $jobUuid )
            return expWorkflowOutwardLedger::SKIP;
        if ( $state === expWorkflowOutwardLedger::STATE_FAILED )
            return expWorkflowOutwardLedger::DELIVER;
        if ( $state === expWorkflowOutwardLedger::STATE_CLAIMED )
            return $repeatSafe ? expWorkflowOutwardLedger::DELIVER : expWorkflowOutwardLedger::UNKNOWN;
        return expWorkflowOutwardLedger::SKIP;
    }
}
