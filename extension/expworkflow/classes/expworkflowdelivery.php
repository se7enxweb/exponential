<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * One delivery attempt of a webhook (row of expwf_delivery): the status code (0 for a transport error), the attempt
 * number and the masked first bytes of the answer. One row per attempt.
 * D:add-workflow-webhooks-and-importers/9
 */
class expWorkflowDelivery
{
    use expWorkflowTemplateAccess;

    /** @var int */
    public $id;
    /** @var int */
    public $hookId;
    /** @var int */
    public $instanceId;
    /** @var string */
    public $jobUuid;
    /** @var int */
    public $statusCode;
    /** @var int */
    public $attempt;
    /** @var string */
    public $responseExcerpt;
    /** @var int */
    public $created;
    /** @var string sent, failed, off or suppressed D:add-workflow-outward-action-safeguards/8 */
    public $outcome;
    /** @var string site event name, '' for a transition delivery D:add-newsletter-subscriber-webhooks/5 */
    public $event;

    /**
     * @param array $values Keys of the columns: id, hook_id, instance_id, job_uuid, status_code, attempt, response_excerpt, created, outcome (default sent), event (default '').
     */
    public function __construct( array $values )
    {
        $this->id = (int) ( $values['id'] ?? 0 );
        $this->hookId = (int) ( $values['hook_id'] ?? 0 );
        $this->instanceId = (int) ( $values['instance_id'] ?? 0 );
        $this->jobUuid = (string) ( $values['job_uuid'] ?? '' );
        $this->statusCode = (int) ( $values['status_code'] ?? 0 );
        $this->attempt = (int) ( $values['attempt'] ?? 0 );
        $this->responseExcerpt = (string) ( $values['response_excerpt'] ?? '' );
        $this->created = (int) ( $values['created'] ?? 0 );
        $this->outcome = (string) ( $values['outcome'] ?? 'sent' );
        $this->event = (string) ( $values['event'] ?? '' );
    }

    /** @return bool the receiver answered 2xx */
    public function succeeded()
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    /** @return array The values as column => value, without the id. */
    public function row()
    {
        return array(
            'hook_id' => $this->hookId, 'instance_id' => $this->instanceId, 'job_uuid' => $this->jobUuid,
            'status_code' => $this->statusCode, 'attempt' => $this->attempt,
            'response_excerpt' => $this->responseExcerpt, 'created' => $this->created,
            'outcome' => $this->outcome, 'event' => $this->event,
        );
    }

    /** Inserts the attempt and sets the id. */
    public function store( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $row = $this->row();
        $db->query( 'INSERT INTO expwf_delivery (' . implode( ', ', array_keys( $row ) ) . ") VALUES ("
            . (int) $row['hook_id'] . ', ' . (int) $row['instance_id'] . ", '" . $db->escapeString( $row['job_uuid'] ) . "', "
            . (int) $row['status_code'] . ', ' . (int) $row['attempt'] . ", '" . $db->escapeString( $row['response_excerpt'] ) . "', "
            . (int) $row['created'] . ", '" . $db->escapeString( $row['outcome'] ) . "', '" . $db->escapeString( $row['event'] ) . "')" );
        $this->id = (int) $db->lastSerialID( 'expwf_delivery', 'id' );
    }

    /**
     * @return expWorkflowDelivery[] The attempts of one hook, newest first.
     */
    public static function fetchByHook( $hookId, $limit = 50, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $out = array();
        foreach ( $db->arrayQuery( 'SELECT * FROM expwf_delivery WHERE hook_id = ' . (int) $hookId . ' ORDER BY id DESC', array( 'limit' => (int) $limit ) ) as $row )
            $out[] = new self( $row );
        return $out;
    }

    /**
     * Deletes up to $limit attempts created before $olderThan, oldest first.
     * D:add-workflow-webhooks-and-importers/9
     *
     * @return int Rows deleted.
     */
    public static function prune( $olderThan, $limit, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $ids = array();
        foreach ( $db->arrayQuery( 'SELECT id FROM expwf_delivery WHERE created < ' . (int) $olderThan . ' ORDER BY id ASC', array( 'limit' => max( 1, (int) $limit ) ) ) as $row )
            $ids[] = (int) $row['id'];
        if ( $ids === array() )
            return 0;
        $db->query( 'DELETE FROM expwf_delivery WHERE id IN (' . implode( ', ', $ids ) . ')' );
        return count( $ids );
    }
}
