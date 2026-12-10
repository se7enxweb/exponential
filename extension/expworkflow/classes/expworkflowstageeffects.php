<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Effects of leaving and entering a stage outside the instance row. fire() calls closeTask() and cancelTimers() for
 * the old stage, then setState(), openTask(), scheduleTimers(), scheduleChecks() and runActions() for the new one, in this order.
 * cancel() calls cancelTimers(), cancelJob() (with a wait job), closeTask() and versionToDraft() for the current stage.
 * D:add-workflow-runtime/1
 */
interface expWorkflowStageEffects
{
    /**
     * Before the first write of a start or a migration: whatever the definition needs outside the instance row (the
     * state group and its states). May throw; nothing has been written then. D:add-workflow-runtime/4
     */
    public function prepare( expWorkflowDefinition $definition );

    /** @param array $stage the stage array of the definition */
    public function setState( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage );

    public function openTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage );

    public function closeTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage );

    public function cancelTimers( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage );

    public function scheduleTimers( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage );

    /**
     * After scheduleTimers() on entering a stage: queues the entry check when the stage has a fact transition, so a
     * fact that already holds fires without a further change. D:add-workflow-object-state-trigger/4
     */
    public function scheduleChecks( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage );

    /**
     * @param array $context transition (array|null, the fired transition definition), historyId (int, 0 on start()),
     *                       userId (int, the user who fired, 0 if none), by (person, timer, job, system, migration;
     *                       'start' on start()). D:add-workflow-jobs-and-timers/3
     */
    public function runActions( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, array $context = array() );

    /**
     * After a vote or a comment is recorded, or a transition leaves the stage: enqueues the stage's `notify` actions that
     * listen to the event. D:add-workflow-review-options/7
     *
     * @param array $stage the stage the event happened in
     * @param string $event vote, comment or transition
     * @param array $context historyId, userId, transition, votes, needed, comment
     */
    public function raiseEvent( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, $event, array $context );

    /**
     * On cancel: cancels the queue job the instance waits for while it has not started; a running, finished or
     * unknown job is left alone (a job transition of a cancelled instance is refused anyway).
     *
     * @param string $uuid the instance's wait job, taken before cancelTimers() clears it
     */
    public function cancelJob( expWorkflowInstance $instance, $uuid );

    /**
     * After a fire made a child of a translation round `finished`, inside the same transaction: tells the waiting
     * parent. Called only for instances with a parent. D:add-workflow-translation-join/5
     */
    public function childFinished( expWorkflowInstance $child );

    /** On cancel: sets the instance's content version back to draft when it is pending; any other status is left. */
    public function versionToDraft( expWorkflowInstance $instance );
}
