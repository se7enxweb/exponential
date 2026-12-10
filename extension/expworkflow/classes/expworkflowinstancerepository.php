<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Storage port of the engine: instances and their history. expWorkflowDbInstanceRepository talks to the database,
 * expWorkflowArrayInstanceRepository keeps everything in memory for unit tests. D:add-workflow-runtime/1
 */
interface expWorkflowInstanceRepository
{
    /**
     * Runs $work in one transaction on engines that have one: commit on return, rollback and rethrow on any Throwable.
     * The in-memory repository only calls it. D:add-workflow-runtime/3
     * @return mixed what $work returns
     */
    public function transaction( callable $work );

    /**
     * Writes drift_state alone, so a stale view of the other columns cannot overwrite them. D:add-workflow-runtime/8
     * @return void
     */
    public function saveDriftState( expWorkflowInstance $instance );

    /** @return expWorkflowInstance|null */
    public function load( $id );

    /** @return expWorkflowInstance|null */
    public function loadByUuid( $uuid );

    /** @return expWorkflowInstance|null the running instance of this version of the object */
    public function runningForVersion( $objectId, $version );

    /** @return expWorkflowInstance|null the lowest-id running instance of this operation on the object (change gates) */
    public function runningForOperation( $objectId, $operation );

    /**
     * @param int[] $definitionIds
     * @return expWorkflowInstance[] running instances pinned to one of these definitions, by id. D:add-workflow-runtime/10
     */
    public function runningForDefinitions( array $definitionIds );

    /** @return expWorkflowInstance|null the running instance of the object whose stage was entered last. D:add-workflow-runtime/8 */
    public function runningForObject( $objectId );

    /** @return expWorkflowInstance[] every running instance of the object, by id (one per version). D:add-workflow-object-state-trigger/3 */
    public function allRunningForObject( $objectId );

    /**
     * @return expWorkflowInstance[] the children linked to this parent round (parent_id and parent_entered), by id, any
     *                               status. D:add-workflow-translation-join/5
     */
    public function childrenOf( $parentId, $parentEntered );

    /**
     * @return expWorkflowInstance[] running instances with at least one finished child of their current entry, by id, at
     *                               most $limit; the sweep checks the round. D:add-workflow-translation-join/5
     */
    public function joinCandidates( $limit );

    /** @return expWorkflowInstance|null the running instance whose reviewer edit copy (edit_version) is this version. D:add-workflow-review-options/6 */
    public function runningForEditVersion( $objectId, $version );

    /** @return bool a reviewer's edit took the place of this version (history note `reviewer_edit v<version>→`). D:add-workflow-review-options/6 */
    public function supersededVersion( $objectId, $version );

    /** @return expWorkflowInstance|null the instance of the version with status finished and the highest id */
    public function newestFinishedForVersion( $objectId, $version );

    /**
     * Instances of the object that ended (status `finished` or `cancelled`), the one that ended last first (modified,
     * then id, both descending); at most $limit.
     * @param int $objectId
     * @param int $limit
     * @return expWorkflowInstance[]
     */
    public function endedForObject( $objectId, $limit );

    /**
     * Stores a new instance and returns it with its id. D13: when it is a running instance and another running
     * instance of the same version exists with a lower id, the new row is stored as `cancelled`; the caller reads
     * `status` of the result and refuses the start when it is not `running`. D:add-workflow-runtime/13
     * @return expWorkflowInstance
     */
    public function insert( expWorkflowInstance $instance );

    /**
     * Moves a running instance to $toStage when it still is in the stage with the modified time $instance holds, and
     * only one writer of several to the same target wins (the fire token). modified becomes max( now, seen + 1 ).
     * A win also clears drift_state (D:add-workflow-runtime/8). On a win $instance is refreshed (stage, entered, modified, fire_token, drift_state); on a loss it is left as it was.
     * D:add-workflow-runtime/3
     *
     * @param string $token random 32-character token of this fire
     * @param string $newStatus status written in the same step ('' keeps it), so a move into a final stage is atomic
     * @param int|null $now the time to use, null for time()
     * @param bool $keepEntered true keeps `entered` and drift_state (a re-pin, not a stage change). D:add-workflow-runtime/10
     * @return bool true when this call made the move
     */
    public function compareAndSet( expWorkflowInstance $instance, $toStage, $token, $now = null, $newStatus = '', $keepEntered = false );

    /**
     * Ends a running instance (`finished` or `cancelled`) when it still has the modified time $instance holds;
     * modified is bumped like in compareAndSet. A finished or cancelled instance never becomes running again.
     * @return bool false when the instance changed meanwhile or is not running
     */
    public function setStatus( expWorkflowInstance $instance, $status );

    /**
     * Writes the columns outside the stage machine (process_id, collab_id, wait_job, drift_state, definition_id,
     * obj_version, language_code) from $instance. Stage, status, modified and fire_token are not touched, so a
     * stale view of the stage stays detectable.
     * @return void
     */
    public function save( expWorkflowInstance $instance );

    /**
     * Writes only the named fields of $instance (keys of expWorkflowInstance::SAVED_FIELDS), so a stale copy of the
     * other columns is not written back. D:fix-workflow-runtime-robustness/7
     * @param string[] $fields
     * @throws InvalidArgumentException for any other name (the stage machine columns go through compareAndSet())
     * @return void
     */
    public function saveFields( expWorkflowInstance $instance, array $fields );

    /** Empties wait_job when it still names $jobUuid. @return bool whether it did. D:fix-workflow-runtime-robustness/10 */
    public function clearWaitJob( $instanceId, $jobUuid );

    /** Sets edit_version to 0 when it still is $version. @return bool whether it did. D:fix-workflow-runtime-robustness/8 */
    public function clearEditVersion( $instanceId, $version );

    /**
     * Locks the instance row until the end of the current transaction where the engine can (MySQL: FOR UPDATE), so a
     * writer takes the instance row before timer rows. D:fix-workflow-runtime-robustness/12
     * @return void
     */
    public function lockInstance( $instanceId );

    /**
     * Appends a history entry and returns it with its id.
     * @return expWorkflowHistoryEntry
     */
    public function appendHistory( expWorkflowHistoryEntry $entry );

    /** @return expWorkflowHistoryEntry[] in the order they were appended */
    public function history( $instanceId );

    /**
     * True when a pending timer row (state `pending`) of the instance fires this transition; timers of a stage left
     * are cancelled, so a pending one belongs to the current stage. D:add-workflow-runtime/2b
     * @return bool
     */
    public function pendingTimer( $instanceId, $transition );

    /**
     * One expwf_timer row: id, instance_id, transition, due, job_uuid, state, kind; null when it does not exist.
     * D:add-workflow-jobs-and-timers/5
     * @return array|null
     */
    public function timerRow( $rowId );

    /** Sets the state of a timer row (`fired`, `cancelled`). D:add-workflow-jobs-and-timers/5 */
    public function setTimerState( $rowId, $state );

    /**
     * Due time of the newest `fire` row of the transition, whatever its state; null without one. A reminder reports it
     * as `due`. D:add-workflow-jobs-and-timers/6
     * @return int|null
     */
    public function fireTimerDue( $instanceId, $transition );

    /**
     * Empties job_uuid of a timer row, so leaving the stage does not cancel the job that is firing it.
     * D:add-workflow-jobs-and-timers/5
     */
    public function detachTimerJob( $rowId );

    /**
     * Pending timer rows of every kind, by id; with $dueBefore only those with due below it. The sweep lists, the
     * caller limits what it handles. D:add-workflow-jobs-and-timers/9
     * @param int|null $dueBefore
     * @return array[] expwf_timer rows
     */
    public function pendingTimers( $dueBefore = null );

    /** @return expWorkflowInstance[] running instances with a wait_job, by id. D:add-workflow-jobs-and-timers/9 */
    public function waitingInstances();

    /** @return int[] distinct definition ids of the running instances. D:add-workflow-object-state-trigger/7 */
    public function runningDefinitionIds();

    /**
     * Running instances in the given stages of the given definitions, by id, only ids above $afterId.
     * D:add-workflow-object-state-trigger/7
     * @param array $stagesByDefinition definition id => stage ids
     * @return expWorkflowInstance[]
     */
    public function runningInStages( array $stagesByDefinition, $afterId, $limit );

    /** Stores a pending timer row without a job. @return int row id. D:add-workflow-jobs-and-timers/9 */
    public function insertTimer( $instanceId, $transition, $due, $kind );

    /** Stores the job uuid of a timer row. D:add-workflow-jobs-and-timers/9 */
    public function setTimerJob( $rowId, $jobUuid );

    /**
     * Records the user's vote for (instance, stage): inserts it, or moves an earlier vote of the user in that stage
     * to this transition (one vote per user and stage). D:add-workflow-review-options/2
     * @return void
     */
    public function saveVote( $instanceId, $stage, $transition, $userId, $note, $created );

    /** @return int distinct users whose vote in this stage is for this transition. D:add-workflow-review-options/2 */
    public function countVotes( $instanceId, $stage, $transition );

    /** @return string the transition the user's vote in this stage is for, '' when they have not voted. D:add-workflow-review-options/2 */
    public function voteOf( $instanceId, $stage, $userId );

    /** Deletes every vote of the stage. D:add-workflow-review-options/4 */
    public function deleteVotes( $instanceId, $stage );

    /** Replaces the reviewers chosen for (instance, stage) by these user ids. D:add-workflow-review-options/5 */
    public function saveReviewers( $instanceId, $stage, array $userIds );

    /** @return int[] user ids chosen for (instance, stage), in the order stored. D:add-workflow-review-options/5 */
    public function reviewers( $instanceId, $stage );

    /**
     * Claims the mail link of (instance, stage entry, user) once: inserts a row into `expwf_mail_link`, decided by its
     * unique index, never by a read before the insert. Called inside the engine's transaction, so a rollback frees it.
     * `history_id` is the entry the decision wrote (the vote, or the move when no vote came first); 0 when unknown.
     * D:add-workflow-mail-approval-links/9
     * @return bool true when this call inserted the row, false when the link was claimed before
     */
    public function claimMailLink( $instanceId, $entered, $userId, $transition, $now, $historyId = 0 );

    /**
     * Claims the callback of (instance, transition, stage entry) once: inserts a row into `expwf_callback`, decided by
     * its unique index, never by a read first. Called inside the engine's transaction, so a rollback frees it.
     * D:add-workflow-inbound-callbacks/7
     * @return bool true when this call inserted the row, false when it was claimed before
     */
    public function claimCallback( $instanceId, $transition, $entered, $requestId, $now );
}
