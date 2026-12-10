<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Computes the due time of each timer transition leaving a stage and enqueues its `expworkflow.timer` job; no kernel,
 * no database. The kernel effects pass the callables for the attribute value and the expwf_timer row.
 * D:add-workflow-jobs-and-timers/5
 */
class expWorkflowTimerPlanner
{
    const TIMER_TYPE = 'expworkflow.timer';

    /** @var expWorkflowQueue */
    protected $queue;

    /** @var int */
    protected $systemUserId;

    /** @var callable function ( expWorkflowInstance $instance, string $attribute ) : mixed, null when the attribute is missing */
    protected $attributeValue;

    /** @var callable function ( expWorkflowInstance $instance, string $transition, int $due, string $kind ) : int row id */
    protected $insertRow;

    /** @var callable function ( int $rowId, string $jobUuid ) */
    protected $storeJob;

    public function __construct( expWorkflowQueue $queue, $systemUserId, $attributeValue, $insertRow, $storeJob )
    {
        $this->queue = $queue;
        $this->systemUserId = (int) $systemUserId;
        $this->attributeValue = $attributeValue;
        $this->insertRow = $insertRow;
        $this->storeJob = $storeJob;
    }

    /**
     * Due time of one timer transition, null when it schedules nothing. A missing attribute, an empty value and a
     * value that is no positive integer all behave as the fallback: `now` is the entry time, `never` (default) nothing.
     *
     * @return int|null
     */
    public function due( expWorkflowInstance $instance, array $transition )
    {
        $at = isset( $transition['at'] ) && is_array( $transition['at'] ) ? $transition['at'] : array();
        $entered = (int) $instance->entered;
        if ( isset( $at['after'] ) && is_string( $at['after'] ) )
        {
            try
            {
                $due = ( new DateTimeImmutable( '@' . $entered ) )->add( new DateInterval( $at['after'] ) );
            }
            catch ( Exception $e )
            {
                return null;
            }
            return $due->getTimestamp();
        }
        if ( !isset( $at['attribute'] ) || !is_string( $at['attribute'] ) )
            return null;
        $value = call_user_func( $this->attributeValue, $instance, $at['attribute'] );
        if ( is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) )
        {
            if ( (int) $value > 0 )
                return (int) $value;
        }
        return ( $at['fallback'] ?? 'never' ) === 'now' ? $entered : null;
    }

    /**
     * One pending row and one job per timer transition leaving the stage. The job is ready at the due time (a due in
     * the past is ready at once) and keyed by the row id, so a second entry into the stage gets new rows and jobs.
     * D:add-workflow-jobs-and-timers/5
     *
     * @param array[] $transitions the definition's transitions
     * @return int[] ids of the rows written
     */
    public function schedule( expWorkflowInstance $instance, array $transitions, $stageId )
    {
        $rows = array();
        foreach ( $transitions as $transition )
        {
            if ( ( $transition['from'] ?? null ) !== $stageId || ( $transition['by'] ?? null ) !== 'timer' || !isset( $transition['id'] ) )
                continue;
            $due = $this->due( $instance, $transition );
            if ( $due === null )
                continue;
            $rowId = (int) call_user_func( $this->insertRow, $instance, (string) $transition['id'], $due, 'fire' );
            $uuid = $this->queue->enqueue( self::TIMER_TYPE,
                array( 'instance' => $instance->uuid, 'timer' => $rowId ),
                array( 'idempotency_key' => 'expwf:timer:' . $rowId, 'not_before' => $due, 'user_id' => $this->systemUserId ) );
            call_user_func( $this->storeJob, $rowId, $uuid );
            $rows[] = $rowId;
            $remind = $this->reminderDue( $instance, $transition, $due );
            if ( $remind === null )
                continue;
            $rowId = (int) call_user_func( $this->insertRow, $instance, (string) $transition['id'], $remind, 'remind' );
            $uuid = $this->queue->enqueue( self::TIMER_TYPE,
                array( 'instance' => $instance->uuid, 'timer' => $rowId ),
                array( 'idempotency_key' => 'expwf:timer:' . $rowId, 'not_before' => $remind, 'user_id' => $this->systemUserId ) );
            call_user_func( $this->storeJob, $rowId, $uuid );
            $rows[] = $rowId;
        }
        return $rows;
    }

    /**
     * Due of the reminder row: fire due minus `before`; a past result is due now (the entry time, when scheduling
     * runs), so it is sent once rather than never. D:add-workflow-jobs-and-timers/6
     *
     * @return int|null null without a `remind` or a usable `before`
     */
    public function reminderDue( expWorkflowInstance $instance, array $transition, $fireDue )
    {
        if ( !isset( $transition['remind']['before'] ) || !is_string( $transition['remind']['before'] ) )
            return null;
        try
        {
            $due = ( new DateTimeImmutable( '@' . (int) $fireDue ) )->sub( new DateInterval( $transition['remind']['before'] ) );
        }
        catch ( Exception $e )
        {
            return null;
        }
        return max( $due->getTimestamp(), (int) $instance->entered );
    }

    /**
     * Runs a due reminder row: enqueues the `notify` action job (no registry lookup here, so a missing class fails in
     * the action job, not in the timer). D:add-workflow-jobs-and-timers/6
     *
     * @param int $fireDue the fire row's due time of the same transition
     * @return string job uuid
     */
    public function runReminder( expWorkflowInstance $instance, array $transition, $fireDue, $rowId )
    {
        $params = array( 'to' => (string) ( $transition['remind']['to'] ?? '' ), 'on' => 'remind',
                         'transition' => (string) ( $transition['id'] ?? '' ), 'due' => (int) $fireDue );
        return $this->queue->enqueue( expWorkflowActionPlanner::ACTION_TYPE,
            array( 'instance' => $instance->uuid, 'action' => 'notify', 'params' => $params ) + expWorkflowActionPlanner::origin( $instance ),
            array( 'idempotency_key' => 'expwf:remind:' . (int) $rowId, 'user_id' => $this->systemUserId ) );
    }
}
