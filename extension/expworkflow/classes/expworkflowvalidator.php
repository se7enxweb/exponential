<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Validates a workflow definition against an environment and returns every finding in one pass.
 * Pure: no database, no kernel. D:add-workflow-definitions/1
 */
class expWorkflowValidator
{
    // \z, not $: $ also matches before a final newline. D:fix-workflow-security-hardening/5
    const ID_PATTERN = '/^[a-z][a-z0-9_]{0,29}\z/';

    /** Every message key a finding can carry; each needs a text in translations/. */
    const MESSAGE_KEYS = array(
        'share_notes_invalid',
        'invalid_identifier',
        'invalid_stage_id',
        'duplicate_stage_id',
        'invalid_transition_id',
        'duplicate_transition_id',
        'unknown_kind',
        'start_missing',
        'start_unset',
        'start_kind',
        'orphan_stage',
        'stage_description_invalid',
        'no_published_reachable',
        'unknown_from_stage',
        'unknown_to_stage',
        'to_unset',
        'unknown_trigger',
        'submit_not_from_draft',
        'duplicate_submit',
        'unknown_role',
        'invalid_comment_mode',
        'waiting_dead_end',
        'review_option_not_person',
        'review_option_not_from_waiting',
        'invalid_quorum',
        'invalid_veto',
        'invalid_reviewers_may_edit',
        'invalid_author_selects',
        'unknown_group',
        'multiple_job_actions',
        'invalid_job_on',
        'job_without_job_action',
        'missing_job_path',
        'invalid_timer_at',
        'invalid_fallback',
        'invalid_duration',
        'invalid_remind',
        'callback_hook_missing',
        'callback_unknown_hook',
        'callback_invalid_expiry',
        'callback_person_options',
        'join_no_languages',
        'join_unknown_language',
        'join_duplicate',
        'join_person_options',
        'unknown_action',
        'timer_attribute_missing',
        'timer_attribute_type',
        'queue_missing',
        'automatic_cycle',
        'submit_target_draft',
        'state_trigger_missing',
        'unknown_state_group',
        'unknown_state',
        'state_trigger_own_group',
        'invalid_edit',
        'edit_assignees_empty',
        'edit_conflicts_reviewer_edit',
        'condition_missing',
        'condition_too_many',
        'condition_unknown_test',
        'condition_test_invalid',
        'condition_attribute_missing',
        'condition_attribute_type',
        'condition_unknown_class',
    );

    /** Keys the built-in actions return from validate(); texts live in the same translation context. D:add-workflow-jobs-and-timers/1 */
    const ACTION_MESSAGE_KEYS = array(
        'action_param_missing',
        'notify_no_recipient',
        'notify_unknown_recipient',
        'notify_unknown_on',
        'notify_on_needs_waiting_stage',
        'approval_mail_not_waiting',
        'approval_mail_unknown_transition',
        'approval_mail_nothing_to_link',
        'webhook_unknown_hook',
        'expai_not_active',
        'expai_no_prompt',
        'expai_no_target',
        'newsletter_unavailable',
        'newsletter_list_missing',
        'newsletter_source_invalid',
        'newsletter_template_missing',
        'newsletter_segment_missing',
        'newsletter_delay_invalid',
        'params_unknown',
    );

    const STAGE_KINDS = array( 'draft', 'waiting', 'published', 'closed' );

    /**
     * @param expWorkflowDefinition  $definition
     * @param expWorkflowEnvironment $environment
     * @return expWorkflowFinding[]
     */
    public function validate( expWorkflowDefinition $definition, expWorkflowEnvironment $environment )
    {
        $findings = array();
        $this->checkIdentifiers( $definition, $findings );
        $this->checkShareNotes( $definition, $findings );
        $this->checkStageKinds( $definition, $findings );
        $this->checkStageDescriptions( $definition, $findings );
        $this->checkStart( $definition, $findings );
        $this->checkReachability( $definition, $findings );
        $this->checkTransitions( $definition, $environment, $findings );
        $this->checkWaitingDeadEnds( $definition, $findings );
        $this->checkReviewOptions( $definition, $environment, $findings );
        $this->checkStageEdit( $definition, $findings );
        $this->checkJobs( $definition, $findings, $environment );
        $this->checkTimers( $definition, $findings );
        $this->checkCallbacks( $definition, $environment, $findings );
        $this->checkJoins( $definition, $environment, $findings );
        $this->checkTimerAttributes( $definition, $environment, $findings );
        $this->checkConditionAttributes( $definition, $environment, $findings );
        $this->checkActionsAndAssignees( $definition, $environment, $findings );
        $this->checkAutomaticCycles( $definition, $findings );
        return $findings;
    }

    /** @param expWorkflowFinding[] $findings D:add-workflow-webhooks-and-importers/7 */
    protected function checkShareNotes( expWorkflowDefinition $definition, array &$findings )
    {
        $data = $definition->toArray();
        if ( array_key_exists( 'share_notes', $data ) && !is_bool( $data['share_notes'] ) )
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_DEFINITION, '', 'share_notes_invalid', array() );
    }

    /** @param expWorkflowFinding[] $findings */
    protected function checkIdentifiers( expWorkflowDefinition $definition, array &$findings )
    {
        if ( !preg_match( self::ID_PATTERN, $definition->identifier() ) )
        {
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_DEFINITION, '', 'invalid_identifier', array( 'identifier' => $definition->identifier(), 'pattern' => self::ID_PATTERN ) );
        }
        $seen = array();
        foreach ( $definition->stages() as $stage )
        {
            $id = isset( $stage['id'] ) && is_scalar( $stage['id'] ) ? (string) $stage['id'] : '';
            if ( !preg_match( self::ID_PATTERN, $id ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'invalid_stage_id', array( 'id' => $id, 'pattern' => self::ID_PATTERN ) );
            }
            elseif ( isset( $seen[$id] ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'duplicate_stage_id', array( 'id' => $id ) );
            }
            $seen[$id] = true;
        }
        $seen = array();
        foreach ( $definition->transitions() as $transition )
        {
            $id = isset( $transition['id'] ) && is_scalar( $transition['id'] ) ? (string) $transition['id'] : '';
            if ( !preg_match( self::ID_PATTERN, $id ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_transition_id', array( 'id' => $id, 'pattern' => self::ID_PATTERN ) );
            }
            elseif ( isset( $seen[$id] ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'duplicate_transition_id', array( 'id' => $id ) );
            }
            $seen[$id] = true;
        }
    }

    /** @param expWorkflowFinding[] $findings */
    protected function checkStageKinds( expWorkflowDefinition $definition, array &$findings )
    {
        foreach ( $definition->stages() as $stage )
        {
            $kind = isset( $stage['kind'] ) && is_scalar( $stage['kind'] ) ? (string) $stage['kind'] : '';
            if ( !in_array( $kind, self::STAGE_KINDS, true ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $this->stageId( $stage ), 'unknown_kind', array( 'kind' => $kind, 'allowed' => self::STAGE_KINDS ) );
            }
        }
    }

    /**
     * A stage may carry a plain-text description of at most 200 characters; anything else is a finding at the stage.
     * @param expWorkflowFinding[] $findings
     */
    protected function checkStageDescriptions( expWorkflowDefinition $definition, array &$findings )
    {
        foreach ( $definition->stages() as $stage )
        {
            if ( !array_key_exists( 'description', $stage ) )
                continue;
            if ( !is_string( $stage['description'] ) || mb_strlen( $stage['description'] ) > 200 )
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $this->stageId( $stage ), 'stage_description_invalid', array( 'id' => $this->stageId( $stage ) ) );
        }
    }

    /** @param expWorkflowFinding[] $findings */
    protected function checkStart( expWorkflowDefinition $definition, array &$findings )
    {
        $start = $definition->start();
        $stage = $definition->stage( $start );
        if ( $stage === null )
        {
            // An empty start names no stage at all; "start stage "" does not exist" would read as a broken message.
            $findings[] = $start === ''
                ? new expWorkflowFinding( expWorkflowFinding::TARGET_DEFINITION, '', 'start_unset' )
                : new expWorkflowFinding( expWorkflowFinding::TARGET_DEFINITION, '', 'start_missing', array( 'start' => $start ) );
        }
        elseif ( in_array( $stage['kind'] ?? null, array( 'published', 'closed' ), true ) )
        {
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $start, 'start_kind', array( 'kind' => $stage['kind'] ) );
        }
    }

    /**
     * Skipped when start names no stage: start_missing is the finding then, and every stage would be an orphan.
     * Transitions with a missing endpoint add no edge; the endpoint check reports them.
     * @param expWorkflowFinding[] $findings
     */
    protected function checkReachability( expWorkflowDefinition $definition, array &$findings )
    {
        $start = $definition->start();
        if ( $definition->stage( $start ) === null )
        {
            return;
        }
        $edges = array();
        foreach ( $definition->transitions() as $transition )
        {
            if ( isset( $transition['from'], $transition['to'] ) && is_string( $transition['from'] ) && is_string( $transition['to'] ) )
            {
                $edges[$transition['from']][] = $transition['to'];
            }
        }
        $reached = array( $start => true );
        $queue = array( $start );
        while ( $queue )
        {
            $current = array_shift( $queue );
            foreach ( $edges[$current] ?? array() as $next )
            {
                if ( !isset( $reached[$next] ) )
                {
                    $reached[$next] = true;
                    $queue[] = $next;
                }
            }
        }
        $publishedReached = false;
        foreach ( $definition->stages() as $stage )
        {
            $id = $this->stageId( $stage );
            if ( isset( $reached[$id] ) )
            {
                $publishedReached = $publishedReached || ( $stage['kind'] ?? null ) === 'published';
            }
            else
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'orphan_stage', array( 'id' => $id ) );
            }
        }
        if ( !$publishedReached )
        {
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_DEFINITION, '', 'no_published_reachable' );
        }
    }

    /**
     * Endpoints, trigger, submit and person-only checks, in document order. Malformed values are findings, never errors.
     * D:add-workflow-definitions/2
     * @param expWorkflowFinding[] $findings
     */
    protected function checkTransitions( expWorkflowDefinition $definition, expWorkflowEnvironment $environment, array &$findings )
    {
        $submitFrom = array();
        foreach ( $definition->transitions() as $transition )
        {
            $id = isset( $transition['id'] ) && is_scalar( $transition['id'] ) ? (string) $transition['id'] : '';
            $from = isset( $transition['from'] ) && is_string( $transition['from'] ) ? $definition->stage( $transition['from'] ) : null;
            $to = isset( $transition['to'] ) && is_string( $transition['to'] ) ? $definition->stage( $transition['to'] ) : null;
            if ( $from === null )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'unknown_from_stage', array( 'stage' => $this->scalarString( $transition['from'] ?? null ) ) );
            }
            if ( $to === null )
            {
                // A transition drawn in the editor but not yet connected has an empty `to`: say so, not "stage "" does not exist".
                $findings[] = ( $transition['to'] ?? '' ) === ''
                    ? new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'to_unset' )
                    : new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'unknown_to_stage', array( 'stage' => $this->scalarString( $transition['to'] ?? null ) ) );
            }
            $by = $transition['by'] ?? null;
            if ( !is_string( $by ) || !( in_array( $by, array( 'person', 'job', 'timer', 'callback', 'join' ), true ) || expWorkflowFactTransitions::isFactKind( $by ) ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'unknown_trigger', array( 'by' => $this->scalarString( $by ) ) );
            }
            if ( $by === 'state' )
            {
                $this->checkStateTrigger( $definition, $transition, $id, $environment, $findings );
            }
            // Structure only here; attribute and class checks need the environment. D:add-workflow-condition-transitions/6
            if ( $by === 'condition' )
            {
                foreach ( expWorkflowCondition::findings( $transition['when'] ?? null ) as $f )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, $f['key'], $f['params'] );
                }
            }
            if ( ( $transition['submit'] ?? false ) === true && $from !== null )
            {
                if ( ( $from['kind'] ?? null ) !== 'draft' )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'submit_not_from_draft', array( 'stage' => $this->stageId( $from ) ) );
                }
                // The gate would submit into a draft stage and find a submit there again. D:fix-workflow-runtime-robustness/6
                elseif ( $to !== null && ( $to['kind'] ?? null ) === 'draft' )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'submit_target_draft', array( 'stage' => $this->stageId( $to ) ) );
                }
                elseif ( isset( $submitFrom[$this->stageId( $from )] ) )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'duplicate_submit', array( 'stage' => $this->stageId( $from ) ) );
                }
                else
                {
                    $submitFrom[$this->stageId( $from )] = true;
                }
            }
            if ( $by === 'person' )
            {
                $roles = isset( $transition['roles'] ) && is_array( $transition['roles'] ) ? $transition['roles'] : array();
                foreach ( $roles as $role )
                {
                    if ( !is_scalar( $role ) || !$environment->roleExists( $role ) )
                    {
                        $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'unknown_role', array( 'role' => $this->scalarString( $role ) ) );
                    }
                }
                if ( array_key_exists( 'comment', $transition ) && !in_array( $transition['comment'], array( 'none', 'optional', 'required' ), true ) )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_comment_mode', array( 'comment' => $this->scalarString( $transition['comment'] ), 'allowed' => array( 'none', 'optional', 'required' ) ) );
                }
            }
        }
    }

    /**
     * A `state` transition names an existing group and state, and not the workflow's own stage group. D:add-workflow-object-state-trigger/9
     * @param expWorkflowFinding[] $findings
     */
    protected function checkStateTrigger( expWorkflowDefinition $definition, array $transition, $id, expWorkflowEnvironment $environment, array &$findings )
    {
        $state = $transition['state'] ?? null;
        $group = is_array( $state ) && isset( $state['group'] ) && is_string( $state['group'] ) ? $state['group'] : '';
        $name = is_array( $state ) && isset( $state['state'] ) && is_string( $state['state'] ) ? $state['state'] : '';
        if ( $group === '' || $name === '' )
        {
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'state_trigger_missing' );
        }
        elseif ( $group === expWorkflowStateSync::groupIdentifier( $definition ) )
        {
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'state_trigger_own_group', array( 'group' => $group ) );
        }
        elseif ( !$environment->stateExists( $group ) )
        {
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'unknown_state_group', array( 'group' => $group ) );
        }
        elseif ( !$environment->stateExists( $group, $name ) )
        {
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'unknown_state', array( 'group' => $group, 'state' => $name ) );
        }
    }

    /** @param expWorkflowFinding[] $findings */
    protected function checkWaitingDeadEnds( expWorkflowDefinition $definition, array &$findings )
    {
        $leaving = array();
        foreach ( $definition->transitions() as $transition )
        {
            if ( isset( $transition['from'] ) && is_string( $transition['from'] ) )
            {
                $leaving[$transition['from']] = true;
            }
        }
        foreach ( $definition->stages() as $stage )
        {
            $id = $this->stageId( $stage );
            if ( ( $stage['kind'] ?? null ) === 'waiting' && !isset( $leaving[$id] ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'waiting_dead_end', array( 'id' => $id ) );
            }
        }
    }

    /**
     * The `edit` rule of a stage: a known value, and one that does not leave nobody who could edit.
     * @param expWorkflowFinding[] $findings
     */
    protected function checkStageEdit( expWorkflowDefinition $definition, array &$findings )
    {
        $options = new expWorkflowReviewOptions( $definition );
        foreach ( $definition->stages() as $stage )
        {
            if ( !array_key_exists( 'edit', $stage ) )
            {
                continue;
            }
            $id = $this->stageId( $stage );
            $edit = $stage['edit'];
            if ( !is_string( $edit ) || !in_array( $edit, expWorkflowEditLockRule::VALUES, true ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'invalid_edit',
                    array( 'value' => $this->scalarString( $edit ), 'allowed' => expWorkflowEditLockRule::VALUES ) );
                continue;
            }
            if ( $edit === 'assignees' && !expWorkflowTaskLogic::hasTask( $stage ) && $options->authorSelects( $id ) === null )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'edit_assignees_empty' );
            }
            if ( $edit === 'author' || $edit === 'nobody' )
            {
                foreach ( $definition->transitions() as $transition )
                {
                    if ( ( $transition['from'] ?? null ) === $id && ( $transition['reviewers_may_edit'] ?? null ) === true )
                    {
                        $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $this->transitionId( $transition ),
                            'edit_conflicts_reviewer_edit', array( 'stage' => $id, 'edit' => $edit ) );
                    }
                }
            }
        }
    }

    /**
     * quorum, veto, author_selects and reviewers_may_edit: only on person transitions leaving a waiting stage, and well-formed.
     * @param expWorkflowFinding[] $findings
     */
    protected function checkReviewOptions( expWorkflowDefinition $definition, expWorkflowEnvironment $environment, array &$findings )
    {
        foreach ( $definition->transitions() as $transition )
        {
            $present = array();
            foreach ( array( 'quorum', 'veto', 'author_selects', 'reviewers_may_edit' ) as $option )
            {
                if ( array_key_exists( $option, $transition ) )
                {
                    $present[] = $option;
                }
            }
            if ( !$present )
            {
                continue;
            }
            $id = $this->transitionId( $transition );
            if ( ( $transition['by'] ?? null ) !== 'person' )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'review_option_not_person', array( 'options' => $present ) );
                continue;
            }
            $from = is_string( $transition['from'] ?? null ) ? $definition->stage( $transition['from'] ) : null;
            if ( $from !== null && ( $from['kind'] ?? null ) !== 'waiting' )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'review_option_not_from_waiting', array( 'options' => $present, 'stage' => $this->stageId( $from ) ) );
                continue;
            }
            if ( array_key_exists( 'quorum', $transition ) )
            {
                $q = $transition['quorum'];
                if ( !is_array( $q ) || !isset( $q['min'] ) || !is_int( $q['min'] ) || $q['min'] < 1 )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_quorum', array() );
                }
            }
            foreach ( array( 'veto', 'reviewers_may_edit' ) as $flag )
            {
                if ( array_key_exists( $flag, $transition ) && !is_bool( $transition[$flag] ) )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_' . $flag, array() );
                }
            }
            if ( array_key_exists( 'author_selects', $transition ) )
            {
                $this->checkAuthorSelects( $transition['author_selects'], $id, $environment, $findings );
            }
        }
    }

    /** @param expWorkflowFinding[] $findings */
    protected function checkAuthorSelects( $a, $id, expWorkflowEnvironment $environment, array &$findings )
    {
        $valid = is_array( $a ) && isset( $a['from_groups'] ) && is_array( $a['from_groups'] ) && $a['from_groups']
            && isset( $a['min'], $a['max'] ) && is_int( $a['min'] ) && is_int( $a['max'] ) && $a['min'] >= 1 && $a['min'] <= $a['max'];
        if ( !$valid )
        {
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_author_selects', array() );
            return;
        }
        foreach ( $a['from_groups'] as $group )
        {
            if ( !is_scalar( $group ) || !$environment->userGroupExists( $group ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'unknown_group', array( 'group' => $this->scalarString( $group ) ) );
            }
        }
    }

    /**
     * A job transition needs on = done|failed and a source stage with exactly one job action; a stage with a job
     * action needs both outcomes. Unknown action names are not judged here (they are not job actions).
     * @param expWorkflowFinding[] $findings
     */
    protected function checkJobs( expWorkflowDefinition $definition, array &$findings, expWorkflowEnvironment $environment )
    {
        $jobCount = array();
        foreach ( $definition->stages() as $stage )
        {
            $n = 0;
            foreach ( is_array( $stage['on_enter'] ?? null ) ? $stage['on_enter'] : array() as $action )
            {
                if ( is_array( $action ) && is_string( $action['action'] ?? null ) && $environment->isJobAction( $action['action'] ) )
                {
                    $n++;
                }
            }
            $id = $this->stageId( $stage );
            $jobCount[$id] = $n;
            if ( $n > 1 )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'multiple_job_actions', array( 'count' => $n ) );
            }
        }
        $outcomes = array();
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['by'] ?? null ) !== 'job' )
            {
                continue;
            }
            $id = $this->transitionId( $transition );
            $on = $transition['on'] ?? null;
            if ( $on !== 'done' && $on !== 'failed' )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_job_on', array( 'on' => $this->scalarString( $on ), 'allowed' => array( 'done', 'failed' ) ) );
            }
            $from = is_string( $transition['from'] ?? null ) ? $transition['from'] : '';
            if ( $definition->stage( $from ) !== null && ( $jobCount[$from] ?? 0 ) === 0 )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'job_without_job_action', array( 'stage' => $from ) );
            }
            if ( $on === 'done' || $on === 'failed' )
            {
                $outcomes[$from][$on] = true;
            }
        }
        foreach ( $definition->stages() as $stage )
        {
            $id = $this->stageId( $stage );
            if ( ( $jobCount[$id] ?? 0 ) >= 1 )
            {
                $missing = array_values( array_diff( array( 'done', 'failed' ), array_keys( $outcomes[$id] ?? array() ) ) );
                if ( $missing )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'missing_job_path', array( 'missing' => $missing ) );
                }
            }
        }
    }

    /**
     * Timer transitions: at is { attribute [, fallback] } xor { after }, remind is { before, to }.
     * Attribute existence on bound classes is checked in checkTimerAttributes().
     * @param expWorkflowFinding[] $findings
     */
    protected function checkTimers( expWorkflowDefinition $definition, array &$findings )
    {
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['by'] ?? null ) !== 'timer' )
            {
                continue;
            }
            $id = $this->transitionId( $transition );
            $at = $transition['at'] ?? null;
            $hasAttribute = is_array( $at ) && array_key_exists( 'attribute', $at );
            $hasAfter = is_array( $at ) && array_key_exists( 'after', $at );
            if ( !is_array( $at ) || $hasAttribute === $hasAfter )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_timer_at', array() );
            }
            elseif ( $hasAttribute )
            {
                if ( !is_string( $at['attribute'] ) || !preg_match( self::ID_PATTERN, $at['attribute'] ) )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_timer_at', array() );
                }
                if ( array_key_exists( 'fallback', $at ) && !in_array( $at['fallback'], array( 'now', 'never' ), true ) )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_fallback', array( 'fallback' => $this->scalarString( $at['fallback'] ), 'allowed' => array( 'now', 'never' ) ) );
                }
            }
            elseif ( !$this->isDuration( $at['after'] ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_duration', array( 'after' => $this->scalarString( $at['after'] ) ) );
            }
            if ( array_key_exists( 'remind', $transition ) )
            {
                $r = $transition['remind'];
                if ( !is_array( $r ) || !$this->isDuration( $r['before'] ?? null ) || !is_string( $r['to'] ?? null ) || !expWorkflowRecipients::isKnownToken( $r['to'] ) )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'invalid_remind', array() );
                }
            }
        }
    }

    /**
     * `callback` transitions: a known hook, an expiry of at most 90 days, no person options.
     * D:add-workflow-inbound-callbacks/1
     * @param expWorkflowFinding[] $findings
     */
    protected function checkCallbacks( expWorkflowDefinition $definition, expWorkflowEnvironment $environment, array &$findings )
    {
        $hooks = null;
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['by'] ?? null ) !== 'callback' )
            {
                continue;
            }
            $id = $this->transitionId( $transition );
            $hook = $transition['hook'] ?? null;
            if ( !is_string( $hook ) || $hook === '' )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'callback_hook_missing', array() );
            }
            else
            {
                $hooks = $hooks ?? $environment->hookNames();
                if ( !in_array( $hook, $hooks, true ) )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'callback_unknown_hook', array( 'hook' => $hook ) );
                }
            }
            $expires = array_key_exists( 'expires', $transition ) ? $transition['expires'] : 'P7D';
            if ( !$this->isCallbackExpiry( $expires ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'callback_invalid_expiry', array( 'expires' => $this->scalarString( $expires ) ) );
            }
            if ( array_key_exists( 'roles', $transition ) || array_key_exists( 'comment', $transition ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'callback_person_options', array() );
            }
        }
    }

    /**
     * `join` transitions: languages that are content languages, one join per stage, no person options.
     * Fired by the engine when the translations are done, not by the queue (not in needsQueue()/immediate edges).
     * D:add-workflow-translation-join/2
     * @param expWorkflowFinding[] $findings
     */
    protected function checkJoins( expWorkflowDefinition $definition, expWorkflowEnvironment $environment, array &$findings )
    {
        $known = null;
        $seen = array();
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['by'] ?? null ) !== 'join' )
            {
                continue;
            }
            $id = $this->transitionId( $transition );
            $languages = $transition['languages'] ?? null;
            $valid = is_array( $languages ) && $languages !== array();
            foreach ( $valid ? $languages : array() as $language )
            {
                $valid = $valid && is_string( $language ) && $language !== '';
            }
            if ( !$valid )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'join_no_languages', array() );
            }
            else
            {
                $known = $known ?? $environment->contentLanguages();
                foreach ( $languages as $language )
                {
                    if ( !in_array( $language, $known, true ) )
                    {
                        $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'join_unknown_language', array( 'language' => $language ) );
                    }
                }
            }
            $from = $this->scalarString( $transition['from'] ?? null );
            if ( isset( $seen[$from] ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'join_duplicate', array( 'stage' => $from ) );
            }
            $seen[$from] = true;
            if ( array_key_exists( 'roles', $transition ) || array_key_exists( 'comment', $transition ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'join_person_options', array() );
            }
        }
    }

    /** A duration like timer `after`, longer than zero and at most 90 days. D:add-workflow-inbound-callbacks/1 */
    protected function isCallbackExpiry( $value )
    {
        if ( !$this->isDuration( $value ) )
        {
            return false;
        }
        try
        {
            $seconds = ( new DateTimeImmutable( '@0' ) )->add( new DateInterval( $value ) )->getTimestamp();
        }
        catch ( Exception $e )
        {
            return false;
        }
        return $seconds > 0 && $seconds <= 90 * 86400;
    }

    /**
     * The timer attribute findings of one definition against one class: the check for a rule that is added or
     * enabled, run against the published version. D:add-workflow-definitions/7
     *
     * @return expWorkflowFinding[]
     */
    public function validateTimerAttributesForClass( expWorkflowDefinition $definition, $class, expWorkflowEnvironment $environment )
    {
        $findings = array();
        $this->checkTimerAttributes( $definition, $environment, $findings, array( (string) $class ) );
        return $findings;
    }

    /**
     * A timer on an attribute needs that attribute, as a date or datetime, on every class bound to the identifier
     * by an enabled rule; '*' rules are not checked (they come back from the environment left out). D:add-workflow-definitions/7
     * @param expWorkflowFinding[] $findings
     * @param string[]|null        $classes  Check only these classes (a rule being added or enabled); null for all bound classes.
     */
    protected function checkTimerAttributes( expWorkflowDefinition $definition, expWorkflowEnvironment $environment, array &$findings, ?array $classes = null )
    {
        foreach ( $definition->transitions() as $transition )
        {
            $at = $transition['at'] ?? null;
            if ( ( $transition['by'] ?? null ) !== 'timer' || !is_array( $at ) || !isset( $at['attribute'] ) || !is_string( $at['attribute'] ) )
            {
                continue;
            }
            $classes = $classes ?? $environment->boundClasses( $definition->identifier() );
            foreach ( $classes as $class )
            {
                $datatype = $environment->attributeDatatype( $class, $at['attribute'] );
                if ( $datatype === null )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $this->transitionId( $transition ), 'timer_attribute_missing', array( 'class' => $class, 'attribute' => $at['attribute'] ) );
                }
                elseif ( !in_array( $datatype, array( 'ezdate', 'ezdatetime' ), true ) )
                {
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $this->transitionId( $transition ), 'timer_attribute_type', array( 'class' => $class, 'attribute' => $at['attribute'], 'datatype' => $datatype ) );
                }
            }
        }
    }

    /**
     * The condition attribute findings of one definition against one class, for a rule that is added or enabled.
     * A '*' rule checks nothing. D:add-workflow-condition-transitions/6
     *
     * @return expWorkflowFinding[]
     */
    public function validateConditionAttributesForClass( expWorkflowDefinition $definition, $class, expWorkflowEnvironment $environment )
    {
        $findings = array();
        if ( (string) $class !== expWorkflowBinding::ANY_CLASS )
            $this->checkConditionAttributes( $definition, $environment, $findings, array( (string) $class ) );
        return $findings;
    }

    /**
     * Tested attributes must exist on every bound class (and fit alt_text/relation); a `related` class must exist.
     * Conditions with structure findings are skipped. D:add-workflow-condition-transitions/6
     * @param expWorkflowFinding[] $findings
     * @param string[]|null        $classes  Check only these classes; null for all bound classes.
     */
    protected function checkConditionAttributes( expWorkflowDefinition $definition, expWorkflowEnvironment $environment, array &$findings, ?array $classes = null )
    {
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['by'] ?? null ) !== 'condition' )
                continue;
            $tests = expWorkflowCondition::tests( $transition['when'] ?? null );
            if ( !$tests )
                continue;
            $id = $this->transitionId( $transition );
            $bound = $classes ?? $environment->boundClasses( $definition->identifier() );
            $unknown = array();
            foreach ( $tests as $test )
            {
                if ( $test['test'] === 'related' && isset( $test['class'] ) && is_string( $test['class'] ) && $test['class'] !== '' && !isset( $unknown[$test['class']] ) && !$environment->classExists( $test['class'] ) )
                {
                    $unknown[$test['class']] = true;
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'condition_unknown_class', array( 'class' => $test['class'] ) );
                }
                if ( !isset( $test['attribute'] ) )
                    continue;
                foreach ( $bound as $class )
                {
                    $datatype = $environment->attributeDatatype( $class, $test['attribute'] );
                    if ( $datatype === null )
                        $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'condition_attribute_missing', array( 'class' => $class, 'attribute' => $test['attribute'] ) );
                    elseif ( isset( expWorkflowCondition::DATATYPES[$test['test']] ) && !in_array( $datatype, expWorkflowCondition::DATATYPES[$test['test']], true ) )
                        $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_TRANSITION, $id, 'condition_attribute_type', array( 'test' => $test['test'], 'attribute' => $test['attribute'], 'class' => $class, 'datatype' => $datatype ) );
                }
            }
        }
    }

    /**
     * Action names in stage on_enter and transition actions must be configured; assignee groups must exist.
     * @param expWorkflowFinding[] $findings
     */
    protected function checkActionsAndAssignees( expWorkflowDefinition $definition, expWorkflowEnvironment $environment, array &$findings )
    {
        foreach ( $definition->stages() as $stage )
        {
            $id = $this->stageId( $stage );
            $this->checkActionList( $stage['on_enter'] ?? null, expWorkflowFinding::TARGET_STAGE, $id, $environment, $definition, $findings, array( 'place' => 'on_enter', 'stage_kind' => $stage['kind'] ?? null, 'stage' => $id ) );
            $this->checkQueue( $stage['on_enter'] ?? null, false, expWorkflowFinding::TARGET_STAGE, $id, $environment, $findings );
            $assignee = $stage['assignee'] ?? null;
            if ( is_array( $assignee ) && array_key_exists( 'groups', $assignee ) )
            {
                $groups = is_array( $assignee['groups'] ) ? $assignee['groups'] : array( $assignee['groups'] );
                foreach ( $groups as $group )
                {
                    if ( !is_scalar( $group ) || !$environment->userGroupExists( $group ) )
                    {
                        $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'unknown_group', array( 'group' => $this->scalarString( $group ) ) );
                    }
                }
            }
        }
        foreach ( $definition->transitions() as $transition )
        {
            $tid = $this->transitionId( $transition );
            $this->checkActionList( $transition['actions'] ?? null, expWorkflowFinding::TARGET_TRANSITION, $tid, $environment, $definition, $findings, array( 'place' => 'transition' ) );
            $this->checkQueue( $transition['actions'] ?? null, $this->needsQueue( $transition['by'] ?? null ), expWorkflowFinding::TARGET_TRANSITION, $tid, $environment, $findings );
        }
    }

    /**
     * Unknown names are findings; known ones run their own validate() and the finding lands at the same target.
     * D:add-workflow-jobs-and-timers/1
     * @param array|null $place `place`, `stage_kind` and (on_enter) `stage`, handed to actions that check where they sit. D:add-workflow-review-options/7
     * @param expWorkflowFinding[] $findings
     */
    protected function checkActionList( $list, $targetType, $targetId, expWorkflowEnvironment $environment, expWorkflowDefinition $definition, array &$findings, $place = null )
    {
        if ( !is_array( $list ) )
        {
            return;
        }
        $known = $environment->actionNames();
        foreach ( $list as $entry )
        {
            $name = is_array( $entry ) && isset( $entry['action'] ) && is_scalar( $entry['action'] ) ? (string) $entry['action'] : '';
            if ( !in_array( $name, $known, true ) )
            {
                $findings[] = new expWorkflowFinding( $targetType, $targetId, 'unknown_action', array( 'action' => $name ) );
                continue;
            }
            $params = expWorkflowActionPlanner::entryParams( $entry );
            $key = $environment->validateAction( $name, $params, $definition->toArray(), $place );
            if ( $key !== null )
            {
                $findings[] = new expWorkflowFinding( $targetType, $targetId, $key, array( 'action' => $name ) );
            }
        }
    }

    /**
     * One queue_missing per target that needs the queue: it has actions, or it is a job/timer transition.
     * D:add-workflow-jobs-and-timers/8
     * @param expWorkflowFinding[] $findings
     */
    protected function checkQueue( $list, $needsQueue, $targetType, $targetId, expWorkflowEnvironment $environment, array &$findings )
    {
        if ( ( $needsQueue || ( is_array( $list ) && $list !== array() ) ) && !$environment->queueAvailable() )
        {
            $findings[] = new expWorkflowFinding( $targetType, $targetId, 'queue_missing' );
        }
    }

    /**
     * A loop that only jobs, facts (object state) and timers due at once (date attribute, zero `after`) move along can run for ever; a timer
     * with a positive `after` paces its loop and is left out. One finding per loop, at its first stage in document
     * order. D:fix-workflow-runtime-robustness/6
     * @param expWorkflowFinding[] $findings
     */
    protected function checkAutomaticCycles( expWorkflowDefinition $definition, array &$findings )
    {
        $edges = array();
        foreach ( $definition->transitions() as $t )
        {
            if ( !isset( $t['from'], $t['to'] ) || !is_string( $t['from'] ) || !is_string( $t['to'] ) )
                continue;
            $by = $t['by'] ?? null;
            $immediate = $by === 'job' || expWorkflowFactTransitions::isFactKind( $by ) || ( $by === 'timer' && !$this->pacedTimer( $t ) );
            if ( $immediate && $definition->stage( $t['from'] ) !== null && $definition->stage( $t['to'] ) !== null )
                $edges[$t['from']][$t['to']] = true;
        }
        $reach = array();
        foreach ( array_keys( $edges ) as $start )
        {
            $seen = array();
            $queue = array_keys( $edges[$start] );
            while ( $queue )
            {
                $next = array_shift( $queue );
                if ( isset( $seen[$next] ) )
                    continue;
                $seen[$next] = true;
                foreach ( array_keys( $edges[$next] ?? array() ) as $n )
                    $queue[] = $n;
            }
            $reach[$start] = $seen;
        }
        $done = array();
        foreach ( $definition->stages() as $stage )
        {
            $id = $this->stageId( $stage );
            if ( isset( $done[$id] ) || !isset( $reach[$id][$id] ) )
                continue;
            $loop = array();
            foreach ( $definition->stages() as $other )
            {
                $o = $this->stageId( $other );
                if ( $o === $id || ( isset( $reach[$id][$o] ) && isset( $reach[$o][$id] ) ) )
                {
                    $loop[] = $o;
                    $done[$o] = true;
                }
            }
            $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, $id, 'automatic_cycle', array( 'stages' => $loop ) );
        }
    }

    /** @return bool job, timer and fact transitions are run by the queue. D:add-workflow-object-state-trigger/8 */
    protected function needsQueue( $by )
    {
        return $by === 'job' || $by === 'timer' || expWorkflowFactTransitions::isFactKind( $by );
    }

    /** @return bool a timer whose `after` is a positive duration */
    protected function pacedTimer( array $transition )
    {
        $after = $transition['at']['after'] ?? null;
        if ( !$this->isDuration( $after ) )
            return false;
        try
        {
            return ( new DateTimeImmutable( '@0' ) )->add( new DateInterval( $after ) )->getTimestamp() > 0;
        }
        catch ( Exception $e )
        {
            return false;
        }
    }

    protected function isDuration( $value )
    {
        return is_string( $value ) && preg_match( '/^P(?=\d|T\d)(\d+Y)?(\d+M)?(\d+W)?(\d+D)?(T(?=\d)(\d+H)?(\d+M)?(\d+S)?)?\z/', $value ) === 1;
    }

    protected function transitionId( array $transition )
    {
        return isset( $transition['id'] ) && is_scalar( $transition['id'] ) ? (string) $transition['id'] : '';
    }

    protected function scalarString( $value )
    {
        return is_scalar( $value ) ? (string) $value : '';
    }

    protected function stageId( array $stage )
    {
        return isset( $stage['id'] ) && is_scalar( $stage['id'] ) ? (string) $stage['id'] : '';
    }
}
