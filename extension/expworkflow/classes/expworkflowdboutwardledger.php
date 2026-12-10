<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Database ledger (expwf_outward). Behaves like expWorkflowArrayOutwardLedger.
 * D:add-workflow-outward-action-safeguards/4
 */
class expWorkflowDbOutwardLedger implements expWorkflowOutwardLedger
{
    /** @var eZDBInterface */
    protected $db;

    public function __construct( $db = null )
    {
        $this->db = $db ?: eZDB::instance();
    }

    public function claim( $instanceId, $actionRef, $recipient, $jobUuid, $repeatSafe )
    {
        if ( $this->insert( $instanceId, $actionRef, $recipient, $jobUuid ) )
            return self::DELIVER;
        // A duplicate key: someone claimed it. Read the row and apply the rules.
        $row = $this->row( $instanceId, $actionRef, $recipient );
        if ( $row === null )
            throw new RuntimeException( 'Outward ledger insert failed without a row: ' . $actionRef );
        $decision = expWorkflowOutwardRule::decide( $row['state'], $row['job_uuid'], $jobUuid, $repeatSafe );
        if ( $decision === self::DELIVER )
            $this->setState( $instanceId, $actionRef, $recipient, self::STATE_CLAIMED, null );
        elseif ( $decision === self::UNKNOWN )
            $this->setState( $instanceId, $actionRef, $recipient, self::STATE_UNKNOWN, null );
        return $decision;
    }

    public function markDelivered( $instanceId, $actionRef, $recipient, $detail = '' )
    {
        $this->setState( $instanceId, $actionRef, $recipient, self::STATE_DELIVERED, $detail );
    }

    public function markFailed( $instanceId, $actionRef, $recipient, $detail = '' )
    {
        $this->setState( $instanceId, $actionRef, $recipient, self::STATE_FAILED, $detail );
    }

    public function row( $instanceId, $actionRef, $recipient )
    {
        $rows = $this->db->arrayQuery( 'SELECT state, job_uuid, detail, recipient_hash FROM expwf_outward WHERE '
            . $this->where( $instanceId, $actionRef, $recipient ) );
        return $rows ? $rows[0] : null;
    }

    /** @return bool true when this call inserted the row, false on a duplicate key */
    protected function insert( $instanceId, $actionRef, $recipient, $jobUuid )
    {
        $now = time();
        $sql = 'INSERT INTO expwf_outward ( instance_id, action_ref, recipient, recipient_hash, state, job_uuid, detail, created, modified ) VALUES ( '
            . (int) $instanceId . ", '" . $this->db->escapeString( $actionRef ) . "', '" . $this->db->escapeString( $recipient ) . "', '"
            . expWorkflowOutwardRule::hash( $recipient ) . "', '" . self::STATE_CLAIMED . "', '" . $this->db->escapeString( $jobUuid )
            . "', '', $now, $now )";
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            $this->db->query( $sql );
            return true;
        }
        catch ( eZDBException $e )
        {
            // Only a duplicate key means taken: any other failure must not read as "someone else has it".
            if ( $this->row( $instanceId, $actionRef, $recipient ) === null )
                throw $e;
            return false;
        }
        finally
        {
            $this->db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
        }
    }

    /** $detail null keeps the stored detail. */
    protected function setState( $instanceId, $actionRef, $recipient, $state, $detail )
    {
        $set = "state = '" . $state . "', modified = " . time();
        if ( $detail !== null )
            $set .= ", detail = '" . $this->db->escapeString( expWorkflowOutwardRule::detail( $detail ) ) . "'";
        $this->db->query( "UPDATE expwf_outward SET $set WHERE " . $this->where( $instanceId, $actionRef, $recipient ) );
    }

    protected function where( $instanceId, $actionRef, $recipient )
    {
        return 'instance_id = ' . (int) $instanceId . " AND action_ref = '" . $this->db->escapeString( $actionRef )
            . "' AND recipient_hash = '" . expWorkflowOutwardRule::hash( $recipient ) . "'";
    }
}
