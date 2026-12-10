<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * In-memory ledger for unit tests. Behaves like expWorkflowDbOutwardLedger. D:add-workflow-outward-action-safeguards/4
 */
class expWorkflowArrayOutwardLedger implements expWorkflowOutwardLedger
{
    /** @var array key => row */
    protected $rows = array();

    public function claim( $instanceId, $actionRef, $recipient, $jobUuid, $repeatSafe )
    {
        $key = $this->key( $instanceId, $actionRef, $recipient );
        if ( !isset( $this->rows[$key] ) )
        {
            $this->rows[$key] = array( 'state' => self::STATE_CLAIMED, 'job_uuid' => (string) $jobUuid, 'detail' => '',
                                       'recipient_hash' => expWorkflowOutwardRule::hash( $recipient ) );
            return self::DELIVER;
        }
        $row = $this->rows[$key];
        $decision = expWorkflowOutwardRule::decide( $row['state'], $row['job_uuid'], $jobUuid, $repeatSafe );
        if ( $decision === self::DELIVER )
            $this->rows[$key]['state'] = self::STATE_CLAIMED;
        elseif ( $decision === self::UNKNOWN )
            $this->rows[$key]['state'] = self::STATE_UNKNOWN;
        return $decision;
    }

    public function markDelivered( $instanceId, $actionRef, $recipient, $detail = '' )
    {
        $this->finish( $instanceId, $actionRef, $recipient, self::STATE_DELIVERED, $detail );
    }

    public function markFailed( $instanceId, $actionRef, $recipient, $detail = '' )
    {
        $this->finish( $instanceId, $actionRef, $recipient, self::STATE_FAILED, $detail );
    }

    public function row( $instanceId, $actionRef, $recipient )
    {
        $key = $this->key( $instanceId, $actionRef, $recipient );
        return isset( $this->rows[$key] ) ? $this->rows[$key] : null;
    }

    protected function finish( $instanceId, $actionRef, $recipient, $state, $detail )
    {
        $key = $this->key( $instanceId, $actionRef, $recipient );
        if ( !isset( $this->rows[$key] ) )
            throw new RuntimeException( 'No ledger row to finish: ' . $actionRef );
        $this->rows[$key]['state'] = $state;
        $this->rows[$key]['detail'] = expWorkflowOutwardRule::detail( $detail );
    }

    protected function key( $instanceId, $actionRef, $recipient )
    {
        return (int) $instanceId . '|' . $actionRef . '|' . expWorkflowOutwardRule::hash( $recipient );
    }
}
