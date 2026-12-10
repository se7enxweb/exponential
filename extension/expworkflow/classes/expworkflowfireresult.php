<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Outcome of expWorkflowEngine::fire(), comment() and cancel(). reason is '' on success, else one of stale, outdated, permission, comment_required,
 * source, unknown_transition, not_running, wrong_stage, reviewers_too_few, reviewers_too_many, reviewer_not_allowed, queue_unavailable (vote/comment),
 * changed (cancel: another actor moved the instance first). D:add-workflow-runtime/3
 */
class expWorkflowFireResult
{
    public $ok = false;
    public $reason = '';
    /** fired, voted (a quorum vote recorded, the instance stays), commented or cancelled; '' on a refusal. D:add-workflow-review-options/2 */
    public $outcome = '';
    /** votes counted for the transition and the votes it needs, set when outcome is voted or fired by votes */
    public $votes = 0;
    public $needed = 0;
    /** @var expWorkflowInstance|null the instance as it is after the call (refreshed on success) */
    public $instance;

    public function __construct( $ok, $reason, expWorkflowInstance $instance )
    {
        $this->ok = (bool) $ok;
        $this->reason = (string) $reason;
        $this->instance = $instance;
    }
}
