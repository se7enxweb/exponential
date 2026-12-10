<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The data of the Workflow tab of the content view: the running instances of an object's versions, newest version
 * first, and the user's draft versions without an instance. rows() works on plain arrays and an injected
 * repository; forObject() reads the kernel and calls it. D:add-workflow-admin-ui/7
 */
class expWorkflowContentTab
{
    /** Status of a draft version (eZContentObjectVersion::STATUS_DRAFT). */
    const DRAFT = 0;

    /** Status of a version waiting to be published (eZContentObjectVersion::STATUS_PENDING). */
    const PENDING = 2;

    /** @return bool the version status is draft or pending, so its author may still withdraw it. D:fix-workflow-security-hardening/4 */
    public static function isUnpublished( $status )
    {
        return in_array( (int) $status, array( self::DRAFT, self::PENDING ), true );
    }

    /** @var expWorkflowInstanceRepository */
    protected $repository;

    /** @var expWorkflowEngine */
    protected $engine;

    /** @var callable callable( definitionId ): array( 'identifier', 'version', 'definition' ) or null */
    protected $definitionById;

    /** @var callable callable( identifier ): array( 'id', 'definition' ) of the published version, or null */
    protected $lookup;

    /** @var callable callable(): expWorkflowBinding[] */
    protected $rules;

    /** @var callable|null callable( expWorkflowInstance, userId ): bool the user may edit the version under review; D:add-workflow-review-options/6 */
    protected $reviewerEdit;

    /** @var int how many ended instances the tab lists */
    protected $endedLimit;

    /** @var callable|null callable( int nodeId ): string, names the nodes of a held change; D:add-workflow-content-change-gates/9 */
    protected $nodeName;

    /** @var callable|null callable( group, state ): array( groupName, stateName ) in the reader's language; D:add-workflow-object-state-trigger/10 */
    protected $stateName;

    /** @var callable|null callable( int[] groupIds, int limit ): array id => name of the users of the groups; D:fix-workflow-browser-findings/6 */
    protected $groupMembers;

    /** @var callable|null callable( int objectId, int version ): array, the version facts of expWorkflowContentFacts::versionFacts(); D:add-workflow-condition-transitions/7 */
    protected $versionFacts;

    /** @var callable|null callable( string class, string attribute ): string, the attribute name in the reader's language; D:add-workflow-condition-transitions/7 */
    protected $attributeName;

    /** @var int most reviewer candidates the tab lists by name; above it the tab offers the id field */
    protected $candidateLimit;

    public function __construct( expWorkflowInstanceRepository $repository, expWorkflowEngine $engine, callable $definitionById, callable $lookup, callable $rules, ?callable $reviewerEdit = null, $endedLimit = 10, ?callable $nodeName = null, ?callable $stateName = null, ?callable $groupMembers = null, $candidateLimit = 50, ?callable $versionFacts = null, ?callable $attributeName = null )
    {
        $this->versionFacts = $versionFacts;
        $this->attributeName = $attributeName;
        $this->groupMembers = $groupMembers;
        $this->candidateLimit = (int) $candidateLimit;
        $this->stateName = $stateName;
        $this->nodeName = $nodeName;
        $this->endedLimit = (int) $endedLimit;
        $this->reviewerEdit = $reviewerEdit;
        $this->repository = $repository;
        $this->engine = $engine;
        $this->definitionById = $definitionById;
        $this->lookup = $lookup;
        $this->rules = $rules;
    }

    /**
     * @param int $objectId
     * @param array[] $versions rows version, status, creator (user id) of the object's versions
     * @param array $facts class, section, paths, language of the object
     * @param array $user userId, access (expworkflow/transition), startAccess (expworkflow/start), userRoleIds,
     *                    canViewJobs (expqueue/view), cancelAccess (expworkflow/cancel)
     * @return array instances (newest version first: uuid, version, stage, stageName, workflow, workflowName,
     *               defVersion, editLine (sentence naming the stage's edit rule, empty for anyone), round (language, state, stageName per expected language; null without join), parent (version, stageName; null), transitions, history, timers, waitJob, jobUrl, waitsFor (kind state: group, state, groupName, stateName, text; kind condition: transition, text), definition, reviewerEdit, reviewerChoice,
     *               canCancel: expworkflow/cancel or the author of the unpublished version), drafts (version, canStart),
     *               ended (finished and cancelled instances, the one that ended last first: uuid, version, workflow, workflowName, stage, stageName,
     *               outcome (finished|cancelled), ended, history)
     */
    public function rows( $objectId, array $versions, array $facts, array $user )
    {
        usort( $versions, static function ( $a, $b ) { return (int) $b['version'] <=> (int) $a['version']; } );
        $timers = null;
        $instances = array();
        $drafts = array();
        foreach ( $versions as $v )
        {
            $version = (int) $v['version'];
            $instance = $this->repository->runningForVersion( (int) $objectId, $version );
            if ( !$instance )
            {
                if ( (int) $v['status'] === self::DRAFT && (int) $v['creator'] === (int) ( $user['userId'] ?? 0 ) )
                    $drafts[] = array( 'version' => $version, 'canStart' => $this->canStart( $objectId, $version, $facts, $user ),
                                       'reviewerChoice' => $this->draftReviewerChoice( $facts ) );
                continue;
            }
            $found = call_user_func( $this->definitionById, $instance->definitionId );
            if ( !$found )
                continue;
            if ( $timers === null )
                $timers = $this->repository->pendingTimers();
            $instances[] = $this->instanceRow( $instance, $found, $timers, $facts, $user, $v );
        }
        // Held changes (delete, move, hide, removelocation) belong to no version of their own. D:add-workflow-content-change-gates/9
        foreach ( array_diff( expWorkflowBinding::OPERATIONS, array( expWorkflowBinding::DEFAULT_OPERATION ) ) as $operation )
        {
            $instance = $this->repository->runningForOperation( (int) $objectId, $operation );
            $found = $instance ? call_user_func( $this->definitionById, $instance->definitionId ) : null;
            if ( !$found )
                continue;
            if ( $timers === null )
                $timers = $this->repository->pendingTimers();
            $instances[] = $this->instanceRow( $instance, $found, $timers, $facts, $user, array( 'version' => (int) $instance->version, 'status' => -1, 'creator' => 0 ) );
        }
        return array( 'instances' => $instances, 'drafts' => $drafts, 'ended' => $this->endedRows( (int) $objectId ) );
    }

    /** @return array[] the ended instances of the object, see rows() */
    protected function endedRows( $objectId )
    {
        $ended = array();
        foreach ( $this->repository->endedForObject( $objectId, $this->endedLimit ) as $instance )
        {
            $found = call_user_func( $this->definitionById, $instance->definitionId );
            if ( !$found )
                continue;
            $definition = $found['definition'];
            $ended[] = array( 'uuid' => $instance->uuid, 'version' => (int) $instance->version,
                              'workflow' => (string) $found['identifier'], 'workflowName' => $definition->name(),
                              'stage' => (string) $instance->stage, 'stageName' => self::stageLabel( $definition, (string) $instance->stage ),
                              'outcome' => $instance->status, 'ended' => (int) $instance->modified,
                              'history' => $this->historyRows( $instance, $definition ) );
        }
        return $ended;
    }

    /** @return array|null min, max of the choice the bound workflow's submit asks of the author, or null */
    protected function draftReviewerChoice( array $facts )
    {
        $rule = ( new expWorkflowBindingResolver() )->resolve( (array) call_user_func( $this->rules ), $facts, function ( $identifier ) {
            return call_user_func( $this->lookup, $identifier ) !== null;
        } );
        $found = $rule === null ? null : call_user_func( $this->lookup, $rule->definition );
        return $found ? $this->reviewerChoice( $found['definition'], (string) $found['definition']->start(), 0 ) : null;
    }

    /** @return array|null min, max and chosen user ids for the stage the submit of $stageId enters. D:add-workflow-review-options/5 */
    protected function reviewerChoice( expWorkflowDefinition $definition, $stageId, $instanceId )
    {
        $submit = expWorkflowGateDecision::submitTransition( $definition, $stageId );
        $selects = $submit ? ( new expWorkflowReviewOptions( $definition ) )->authorSelects( (string) $submit['to'] ) : null;
        if ( $selects === null )
            return null;
        return array( 'min' => (int) ( $selects['min'] ?? 1 ), 'max' => isset( $selects['max'] ) ? (int) $selects['max'] : 0,
                      'chosen' => $instanceId > 0 ? $this->repository->reviewers( $instanceId, (string) $submit['to'] ) : array(),
                      'candidates' => $this->reviewerCandidates( (array) ( $selects['from_groups'] ?? array() ) ) );
    }

    /** @return array[]|null id, name of the group members sorted by name; null without the callable or above the limit. D:fix-workflow-browser-findings/6 */
    protected function reviewerCandidates( array $groupIds )
    {
        if ( $this->groupMembers === null || !$groupIds )
            return null;
        $members = call_user_func( $this->groupMembers, $groupIds, $this->candidateLimit );
        if ( !is_array( $members ) || count( $members ) > $this->candidateLimit )
            return null;
        $candidates = array();
        foreach ( $members as $id => $name )
            $candidates[] = array( 'id' => (int) $id, 'name' => (string) $name );
        usort( $candidates, static function ( $a, $b ) { return strnatcasecmp( $a['name'], $b['name'] ) ?: $a['id'] <=> $b['id']; } );
        return $candidates;
    }

    protected function canStart( $objectId, $version, array $facts, array $user )
    {
        $startUser = array( 'access' => (array) ( $user['startAccess'] ?? array() ) );
        return $this->engine->canStart( (array) call_user_func( $this->rules ), $facts + array( 'objectId' => (int) $objectId, 'version' => (int) $version ),
            $this->lookup, $startUser );
    }

    /** Name of the content object of a user; empty without the kernel or for no user. */
    protected static function userName( $userId )
    {
        $object = $userId > 0 && class_exists( 'eZContentObject', false ) ? eZContentObject::fetch( $userId ) : null;
        return $object ? (string) $object->attribute( 'name' ) : '';
    }

    /** Stage name of the definition, the identifier when it has none or the stage is gone. */
    protected static function stageLabel( expWorkflowDefinition $definition, $id )
    {
        $stage = $id === '' ? null : $definition->stage( $id );
        return ( $stage['name'] ?? '' ) !== '' ? (string) $stage['name'] : $id;
    }

    protected static function transitionLabel( expWorkflowDefinition $definition, $id )
    {
        if ( $id === '' )
            return '';
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['id'] ?? null ) === $id )
                return ( $t['name'] ?? '' ) !== '' ? (string) $t['name'] : $id;
        }
        return $id;
    }

    /** @return string the hook of a callback transition of the definition, '' when there is none */
    protected static function callbackHook( expWorkflowDefinition $definition, $transitionId )
    {
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['id'] ?? null ) === $transitionId && ( $t['by'] ?? null ) === 'callback' )
                return is_string( $t['hook'] ?? null ) ? $t['hook'] : '';
        }
        return '';
    }

    /**
     * What a running instance waits for from outside: the callback transitions of its stage, with hook, label and the
     * time the signed request is accepted until; never a token. D:add-workflow-inbound-callbacks/10
     * @return array[] transition, transitionName, hook, expiresAt
     */
    protected static function callbackRows( expWorkflowInstance $instance, expWorkflowDefinition $definition )
    {
        $rows = array();
        foreach ( $instance->isRunning() ? $definition->transitions() : array() as $t )
        {
            if ( ( $t['from'] ?? null ) !== $instance->stage || ( $t['by'] ?? null ) !== 'callback' )
                continue;
            $expiresAt = expWorkflowCallbackOffer::expiresAt( (int) $instance->entered, $t['expires'] ?? expWorkflowCallbackOffer::DEFAULT_EXPIRES );
            if ( $expiresAt === null )
                continue;
            $rows[] = array( 'transition' => (string) $t['id'], 'transitionName' => self::transitionLabel( $definition, (string) $t['id'] ),
                             'hook' => is_string( $t['hook'] ?? null ) ? $t['hook'] : '', 'expiresAt' => $expiresAt );
        }
        return $rows;
    }

    /** Who fired: the person's name, else a word for the system, a job or a timer. */
    protected static function firedByText( $firedBy, $userName, $hook = '' )
    {
        // The hook comes from the transition of the pinned definition, "?" when that is gone. D:add-workflow-inbound-callbacks/10
        if ( $firedBy === 'callback' )
            return ezpI18n::tr( 'extension/expworkflow/editor', 'External system "%hook"', null, array( '%hook' => $hook !== '' ? $hook : '?' ) );
        if ( $firedBy === 'person' && $userName !== '' )
            return $userName;
        // A decision from a mail link names who it was taken for. D:add-workflow-mail-approval-links/9
        if ( $firedBy === 'mail' )
            return $userName !== '' ? ezpI18n::tr( 'extension/expworkflow/editor', '%user (via mail link)', null, array( '%user' => $userName ) )
                : ezpI18n::tr( 'extension/expworkflow/editor', 'Mail link' );
        switch ( $firedBy )
        {
            case 'system': return ezpI18n::tr( 'extension/expworkflow/editor', 'System' );
            case 'job': return ezpI18n::tr( 'extension/expworkflow/editor', 'Job' );
            case 'timer': return ezpI18n::tr( 'extension/expworkflow/editor', 'Timer' );
            case 'state': return ezpI18n::tr( 'extension/expworkflow/editor', 'Object state' );
            case 'condition': return ezpI18n::tr( 'extension/expworkflow/editor', 'Condition' );
            case 'join': return ezpI18n::tr( 'extension/expworkflow/editor', 'all translations finished' );
            case 'person': return ezpI18n::tr( 'extension/expworkflow/editor', 'Person' );
        }
        return $userName !== '' ? $userName : $firedBy;
    }

    /** A known note code of the runtime as a sentence; other notes (comments, reviewer edits) as they are. */
    protected static function noteText( $note )
    {
        switch ( $note )
        {
            case 'submit_not_available':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Not published: no transition of this stage sends the version on (Submit for approval).' );
            case 'awaits_automatic_step':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Saved, not published yet: an automatic step (job, timer, object state or condition) moves this stage on; the version is published when the workflow reaches its published stage.' );
            case 'reviewers_missing':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Not published: the next stage needs more reviewers than are chosen.' );
            case 'unexpected_situation':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Not published: the workflow was in a state the publish gate did not expect.' );
            case 'gate_error':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Not published: the publish gate stopped on an error; the version stays a draft. See the error log.' );
            // Notes of the change gate (delete, move, hide, removelocation). D:add-workflow-content-change-gates/4
            case 'already_held':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Another request for the same change was refused: this one is already waiting for approval.' );
            case 'no_longer_applies':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Not carried out: the change no longer applied when it was approved.' );
            case 'request_refused':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Dropped: another object of the same request was refused, so none of it is carried out.' );
            // Notes of the account gate (registration approval). D:add-workflow-registration-approval/3
            case 'awaits_approval':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Not enabled yet: the registration waits for approval; the account stays disabled until the workflow approves it.' );
            case 'registration_refused':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Refused: the registration was not approved, so the account stays disabled.' );
            // Notes of the account enabler of the cron part. D:add-workflow-registration-approval/4
            case 'account_enabled':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Enabled: the registration was approved, so the account is enabled and its registration is finished.' );
            case 'awaits_confirmation':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Approved, but the applicant has not confirmed the e-mail address yet: the account is enabled when the confirmation link is clicked.' );
            case 'account_enabled_elsewhere':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Enabled outside the cron part (confirmation link or administrator): the cron part leaves this account alone from now on, also when it is disabled later.' );
            case 'account_enabled_pending_finish':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Enabled, but the registration is not finished yet: the next cron run finishes it.' );
            case 'account_disabled_before_finish':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Disabled again before the registration was finished: the cron part does not finish it and leaves this account alone.' );
            // The stored delivery notes of expWorkflowActionHandler stay English; the tab words them. D:fix-workflow-editor-usability/11
            case 'not delivered (outward delivery off)':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Not sent: outward delivery is switched off.' );
        }
        // Sweep notes carry the timer or job and the message. D:fix-workflow-runtime-robustness/10
        if ( preg_match( '/^sweep_failed (timer|job|check):\S+ ?(.*)\z/s', $note, $m ) )
            return ezpI18n::tr( 'extension/expworkflow/editor', 'The cron sweep could not complete a timer or job step (%class); the error log has the details.', null, array( '%class' => $m[2] ) );
        if ( preg_match( '/^sweep_failed account:\S+ ?(.*)\z/s', $note, $m ) )
            return ezpI18n::tr( 'extension/expworkflow/editor', 'The cron part could not enable the approved account (%class); the error log has the details. The next run tries again.', null, array( '%class' => $m[1] ) );
        if ( preg_match( '/^sweep_gave_up account:\S+\z/', $note ) )
            return ezpI18n::tr( 'extension/expworkflow/editor', 'The cron part gave up enabling the approved account after repeated failures; the account stays disabled until an administrator enables it.' );
        if ( preg_match( '/^sweep_gave_up (timer|job|check):\S+\z/', $note ) )
            return ezpI18n::tr( 'extension/expworkflow/editor', 'The cron sweep gave up on a timer or job step after repeated failures; the instance waits in its stage.' );
        if ( preg_match( '/^edit_locked:([a-z][a-z0-9_]{0,29})\z/', (string) $note, $m ) )
            return ezpI18n::tr( 'extension/expworkflow/editor', 'Not published: the stage "%stage" does not allow this user to edit or publish the content.', null, array( '%stage' => $m[1] ) );
        if ( strpos( (string) $note, 'suppressed by ' ) === 0 )
            return ezpI18n::tr( 'extension/expworkflow/editor', 'Not sent: suppressed (%reason).', null, array( '%reason' => substr( (string) $note, 14 ) ) );
        return $note;
    }

    /** @return string[] group name, state name; the identifiers when no resolver is set or it knows neither. D:add-workflow-object-state-trigger/10 */
    protected function stateNames( $group, $state )
    {
        $names = $this->stateName === null ? null : call_user_func( $this->stateName, (string) $group, (string) $state );
        return array( (string) ( $names[0] ?? '' ) !== '' ? (string) $names[0] : (string) $group,
                      (string) ( $names[1] ?? '' ) !== '' ? (string) $names[1] : (string) $state );
    }

    /** @return string the state as "Group: State" */
    protected function stateLabel( $group, $state )
    {
        $names = $this->stateNames( $group, $state );
        return $names[0] . ': ' . $names[1];
    }

    /** The note `state_start:<group>/<state>` of a state start as a sentence; other notes as they are. */
    protected function stateStartText( $note )
    {
        $parsed = strpos( (string) $note, 'state_start:' ) === 0 ? expWorkflowBinding::parseStartState( substr( (string) $note, 12 ) ) : null;
        if ( $parsed === null )
            return (string) $note;
        return ezpI18n::tr( 'extension/expworkflow/editor', 'Started because the state %state was assigned.', null, array( '%state' => $this->stateLabel( $parsed['group'], $parsed['state'] ) ) );
    }

    /** @return array[] the history of the instance as the tab shows it */
    protected function historyRows( expWorkflowInstance $instance, expWorkflowDefinition $definition )
    {
        $history = array();
        foreach ( $this->repository->history( $instance->id ) as $h )
        {
            $userName = self::userName( (int) $h->userId );
            $history[] = array( 'from' => $h->fromStage, 'to' => $h->toStage, 'transition' => $h->transition, 'by' => $h->firedBy,
                                'userId' => (int) $h->userId, 'kind' => (string) $h->kind, 'userName' => $userName, 'note' => $h->note, 'created' => (int) $h->created,
                                // What the tab shows: names instead of identifiers, a known note code as a sentence.
                                'fromName' => self::stageLabel( $definition, (string) $h->fromStage ),
                                'toName' => self::stageLabel( $definition, (string) $h->toStage ),
                                'transitionName' => self::transitionLabel( $definition, (string) $h->transition ),
                                'byText' => self::firedByText( (string) $h->firedBy, $userName, (string) $h->firedBy === 'callback' ? self::callbackHook( $definition, (string) $h->transition ) : '' ),
                                // Codes are worded for system entries only, so a comment cannot pose as one. D:fix-workflow-runtime-robustness/10a
                                'noteText' => (string) $h->firedBy === 'system' ? self::noteText( (string) $h->note )
                                    // Written by the state start, never by a person. D:add-workflow-object-state-trigger/10
                                    : ( (string) $h->firedBy === 'state' ? $this->stateStartText( $h->note ) : (string) $h->note ) );
        }
        return $history;
    }

    /**
     * What the stage's condition transitions still miss: one row per unmet test, as a sentence. The facts are read once
     * per instance and only for a running instance with such a transition; a failing reader leaves no rows.
     * D:add-workflow-condition-transitions/7
     * @return array[] rows kind (condition), transition, text
     */
    protected function conditionWaits( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $facts )
    {
        if ( $this->versionFacts === null || !$instance->isRunning() )
            return array();
        $rows = array();
        $read = null;
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['from'] ?? null ) !== $instance->stage || ( $t['by'] ?? null ) !== 'condition' )
                continue;
            try
            {
                $read = $read ?? (array) call_user_func( $this->versionFacts, (int) $instance->objectId, (int) $instance->version );
                $unmet = expWorkflowCondition::unmet( $t['when'] ?? null, $read );
            }
            catch ( Throwable $e )
            {
                return array();
            }
            foreach ( $unmet as $test )
                $rows[] = array( 'kind' => 'condition', 'transition' => (string) ( $t['id'] ?? '' ), 'text' => $this->unmetText( $test, (string) ( $facts['class'] ?? '' ) ) );
        }
        return $rows;
    }

    /** @return string an unmet test as a sentence */
    protected function unmetText( array $test, $class )
    {
        if ( $test['test'] === 'related' )
        {
            return ( $test['class'] ?? '' ) !== ''
                ? ezpI18n::tr( 'extension/expworkflow/editor', 'No related object of class %class', null, array( '%class' => (string) $test['class'] ) )
                : ezpI18n::tr( 'extension/expworkflow/editor', 'No related object' );
        }
        $attribute = (string) $test['attribute'];
        $name = $attribute;
        if ( $this->attributeName !== null )
        {
            try
            {
                $found = (string) call_user_func( $this->attributeName, (string) $class, $attribute );
                $name = $found !== '' ? $found : $attribute;
            }
            catch ( Throwable $e )
            {
                // The identifier stays.
            }
        }
        $params = array( '%attribute' => $name );
        switch ( $test['test'] )
        {
            case 'filled': return ezpI18n::tr( 'extension/expworkflow/editor', '%attribute: empty', null, $params );
            case 'alt_text': return ezpI18n::tr( 'extension/expworkflow/editor', '%attribute: alternative text missing', null, $params );
        }
        return ezpI18n::tr( 'extension/expworkflow/editor', '%attribute: no related object', null, $params );
    }

    /**
     * The translation round of a running instance whose stage has a join: one entry per expected language, null without a join.
     * Finished wins over running, cancelled children are ignored. D:add-workflow-translation-join/8
     *
     * @return array[]|null language, state (none|running|finished), stageName
     */
    protected function roundRows( expWorkflowInstance $instance, expWorkflowDefinition $definition )
    {
        $languages = $instance->isRunning() ? expWorkflowJoin::expectedLanguages( $definition, (string) $instance->stage ) : array();
        if ( !$languages )
            return null;
        $best = array();
        foreach ( $this->repository->childrenOf( $instance->id, $instance->entered ) as $child )
        {
            if ( $child->status === 'finished' )
                $best[$child->language] = array( 'state' => 'finished', 'stageName' => '' );
            elseif ( $child->isRunning() && ( $best[$child->language]['state'] ?? '' ) !== 'finished' )
            {
                $found = call_user_func( $this->definitionById, $child->definitionId );
                $best[$child->language] = array( 'state' => 'running',
                    'stageName' => $found ? self::stageLabel( $found['definition'], (string) $child->stage ) : (string) $child->stage );
            }
        }
        $rows = array();
        foreach ( $languages as $language )
            $rows[] = array( 'language' => $language ) + ( $best[$language] ?? array( 'state' => 'none', 'stageName' => '' ) );
        return $rows;
    }

    /** @return array|null version and stageName of the source round a translation instance belongs to; null once the source is no longer running. D:add-workflow-translation-join/8 */
    protected function parentRow( expWorkflowInstance $instance )
    {
        if ( (int) $instance->parentId <= 0 )
            return null;
        $parent = $this->repository->load( (int) $instance->parentId );
        if ( !$parent || !$parent->isRunning() )
            return null; // a left or ended source has no stage to name
        $found = call_user_func( $this->definitionById, $parent->definitionId );
        return array( 'version' => (int) $parent->version,
                      'stageName' => $found ? self::stageLabel( $found['definition'], (string) $parent->stage ) : (string) $parent->stage );
    }

    /** The sentence naming the edit rule of a stage; empty when anyone may edit. */
    protected static function editLine( array $stage )
    {
        switch ( expWorkflowEditLockRule::ruleOf( $stage ) )
        {
            case 'nobody':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Editing is locked in this stage.' );
            case 'author':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Only the author may edit in this stage.' );
            case 'assignees':
                return ezpI18n::tr( 'extension/expworkflow/editor', 'Only the stage\'s assignees may edit in this stage.' );
        }
        return '';
    }

    /** @param array $version version, status, creator of the instance's version */
    protected function instanceRow( expWorkflowInstance $instance, array $found, array $timers, array $facts, array $user, array $version )
    {
        $definition = $found['definition'];
        $stage = $definition->stage( $instance->stage );
        $transitions = array();
        $engineUser = array( 'access' => (array) ( $user['access'] ?? array() ), 'userRoleIds' => (array) ( $user['userRoleIds'] ?? array() ), 'facts' => $facts,
                             'userId' => (int) ( $user['userId'] ?? 0 ) );
        foreach ( $this->engine->availableTransitions( $instance, $definition, $engineUser ) as $t )
        {
            $row = array( 'id' => (string) $t['id'], 'name' => (string) ( ( $t['name'] ?? '' ) !== '' ? $t['name'] : $t['id'] ), 'comment' => (string) ( $t['comment'] ?? 'none' ),
                          'votes' => 0, 'needed' => 0, 'ownVote' => false );
            if ( isset( $t['needed'] ) )
                $row = array( 'votes' => (int) $t['votes'], 'needed' => (int) $t['needed'], 'ownVote' => (bool) $t['ownVote'] ) + $row;
            $transitions[] = $row;
        }

        $history = $this->historyRows( $instance, $definition );

        // What the stage waits for: the object states that move it on. D:add-workflow-object-state-trigger/10
        $waitsFor = array();
        foreach ( $instance->isRunning() ? $definition->transitions() : array() as $t )
        {
            if ( ( $t['from'] ?? null ) !== $instance->stage || ( $t['by'] ?? null ) !== 'state' )
                continue;
            $group = (string) ( $t['state']['group'] ?? '' );
            $state = (string) ( $t['state']['state'] ?? '' );
            $names = $this->stateNames( $group, $state );
            $waitsFor[] = array( 'kind' => 'state', 'group' => $group, 'state' => $state, 'groupName' => $names[0], 'stateName' => $names[1], 'text' => $this->stateLabel( $group, $state ) );
        }

        foreach ( $this->conditionWaits( $instance, $definition, $facts ) as $wait )
            $waitsFor[] = $wait;

        $own = array();
        foreach ( $timers as $row )
        {
            if ( (int) $row['instance_id'] === (int) $instance->id )
                $own[] = array( 'transition' => (string) $row['transition'], 'due' => (int) $row['due'], 'kind' => (string) $row['kind'],
                                'transitionName' => self::transitionLabel( $definition, (string) $row['transition'] ),
                                // only a reminder is marked; a plain timer fires its transition
                                'kindText' => (string) $row['kind'] === 'remind' ? ezpI18n::tr( 'extension/expworkflow/editor', 'Reminder' ) : '' );
        }

        // The job link only for users with expqueue/view, or the tab would show them a page they cannot open.
        $jobUrl = ( $instance->waitJob !== '' && !empty( $user['canViewJobs'] ) ) ? 'expqueue/job/' . $instance->waitJob : '';

        return array(
            'uuid' => $instance->uuid, 'version' => (int) $instance->version, 'stage' => $instance->stage, 'modified' => (int) $instance->modified,
            // What a change gate holds ('' for publishing). D:add-workflow-content-change-gates/9
            'operation' => (string) $instance->operation,
            'operationText' => expWorkflowTaskLogic::operationText( $instance->operation, (array) $instance->operationArgs, $this->nodeName ),
            'stageDescription' => isset( $stage['description'] ) && is_string( $stage['description'] ) ? $stage['description'] : '',
            'stageName' => (string) ( ( $stage['name'] ?? '' ) !== '' ? $stage['name'] : $instance->stage ),
            'editLine' => self::editLine( (array) $stage ),
            'workflow' => (string) $found['identifier'], 'workflowName' => $definition->name(), 'defVersion' => (int) $found['version'],
            'transitions' => $transitions, 'history' => $history, 'timers' => $own, 'waitsFor' => $waitsFor,
            'callbacks' => self::callbackRows( $instance, $definition ),
            'waitJob' => $instance->waitJob, 'jobUrl' => $jobUrl, 'definition' => $definition->toArray(),
            'round' => $this->roundRows( $instance, $definition ), 'parent' => $this->parentRow( $instance ),
            'canComment' => ( $stage['kind'] ?? null ) === 'waiting' && ( $user['userId'] ?? 0 ) > 0 && $instance->isRunning()
                && in_array( (int) $user['userId'], array_map( 'intval', (array) ( $user['commentIds'][$instance->id] ?? array() ) ), true ),
            'reviewerEdit' => $this->reviewerEdit !== null && $instance->operation === 'publish' && ( $user['userId'] ?? 0 ) > 0 && call_user_func( $this->reviewerEdit, $instance, (int) $user['userId'] ),
            'reviewerChoice' => ( $instance->version > 0 && $instance->operation === 'publish' && ( $user['userId'] ?? 0 ) > 0 ) ? $this->reviewerChoice( $definition, (string) $instance->stage, $instance->id ) : null,
            // Per row: the policy's limitations and the authorship depend on the instance. D:fix-workflow-security-hardening/4
            'canCancel' => expWorkflowPermission::canCancel( (array) ( $user['cancelAccess'] ?? array() ), $facts + array( 'workflow' => (string) $found['identifier'] ),
                (int) ( $user['userId'] ?? 0 ), (int) ( $version['creator'] ?? 0 ), !self::isUnpublished( $version['status'] ?? -1 ) ),
        );
    }

    /**
     * @param eZContentObject $object
     * @param eZUser $user
     * @return array see rows()
     */
    public static function forObject( $object, $user )
    {
        $db = eZDB::instance();
        $repository = new expWorkflowDbInstanceRepository();
        $store = new expWorkflowDefinitionStore();
        $definitionById = static function ( $id ) use ( $db )
        {
            $r = $db->arrayQuery( 'SELECT identifier, def_version, body FROM expwf_definition WHERE id = ' . (int) $id );
            return $r ? array( 'identifier' => $r[0]['identifier'], 'version' => (int) $r[0]['def_version'], 'definition' => expWorkflowDefinition::fromJson( $r[0]['body'] ) ) : null;
        };
        $lookup = static function ( $identifier ) use ( $store )
        {
            $row = $store->fetch( $identifier );
            return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
        };
        $rules = static function () { return ( new expWorkflowBindingStore() )->listRules(); };

        $paths = array();
        foreach ( $object->assignedNodes() as $node )
            $paths[] = $node->attribute( 'path_string' );
        $facts = array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ),
                        'paths' => $paths, 'language' => (string) $object->attribute( 'initial_language_code' ) );
        $versions = array();
        foreach ( $object->versions() as $version )
            $versions[] = array( 'version' => (int) $version->attribute( 'version' ), 'status' => (int) $version->attribute( 'status' ),
                                 'creator' => (int) $version->attribute( 'creator_id' ) );
        $queue = $user->hasAccessTo( 'expqueue', 'view' );
        $userFacts = array( 'userId' => (int) $user->attribute( 'contentobject_id' ), 'access' => $user->hasAccessTo( 'expworkflow', 'transition' ),
                            'startAccess' => $user->hasAccessTo( 'expworkflow', 'start' ), 'userRoleIds' => $user->roleIDList(),
                            'canViewJobs' => isset( $queue['accessWord'] ) && $queue['accessWord'] !== 'no',
                            'cancelAccess' => $user->hasAccessTo( 'expworkflow', 'cancel' ) );

        // Author, assignees and chosen reviewers of each waiting instance may comment. D:add-workflow-review-options/7
        $userFacts['commentIds'] = array();
        foreach ( $versions as $v )
        {
            $running = $repository->runningForVersion( (int) $object->attribute( 'id' ), $v['version'] );
            $found = $running ? $definitionById( $running->definitionId ) : null;
            $stage = $found ? $found['definition']->stage( (string) $running->stage ) : null;
            if ( $stage && ( $stage['kind'] ?? null ) === 'waiting' )
                $userFacts['commentIds'][$running->id] = expWorkflowRecipients::participants( $running, $stage, $repository->reviewers( $running->id, (string) $running->stage ) );
        }

        $logic = expWorkflowKernelReviewerEdit::logic();
        $tab = new self( $repository, new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() ), $definitionById, $lookup, $rules,
            static function ( expWorkflowInstance $instance, $userId ) use ( $logic ) { return expWorkflowKernelReviewerEdit::offered( $logic, $instance, $userId ); },
            max( 0, (int) eZINI::instance( 'expworkflow.ini' )->variable( 'ContentTab', 'EndedInstanceLimit' ) ), array( __CLASS__, 'nodeName' ), array( __CLASS__, 'kernelStateName' ),
            static function ( array $groupIds, $limit )
            {
                $ids = array_values( array_unique( expWorkflowCollaborationHandler::expandGroups( $groupIds ) ) );
                if ( count( $ids ) > $limit )
                    return $ids; // over the limit: the tab drops the list without fetching names
                $names = array();
                foreach ( $ids as $id )
                    $names[$id] = self::userName( $id );
                return $names;
            }, max( 0, (int) eZINI::instance( 'expworkflow.ini' )->variable( 'ContentTab', 'ReviewerCandidateLimit' ) ),
            array( new expWorkflowKernelContentFacts(), 'versionFacts' ), array( __CLASS__, 'kernelAttributeName' ) );
        return $tab->rows( (int) $object->attribute( 'id' ), $versions, $facts, $userFacts );
    }

    /** @return string[] group name, state name from the kernel state objects, the identifiers when one is gone. D:add-workflow-object-state-trigger/10 */
    public static function kernelStateName( $group, $state )
    {
        $names = array( (string) $group, (string) $state );
        try
        {
            $kernelGroup = class_exists( 'eZContentObjectStateGroup', false ) ? eZContentObjectStateGroup::fetchByIdentifier( (string) $group ) : null;
            if ( !$kernelGroup )
                return $names;
            $translation = $kernelGroup->attribute( 'current_translation' );
            $names[0] = $translation ? (string) $translation->attribute( 'name' ) : $names[0];
            $kernelState = $kernelGroup->stateByIdentifier( (string) $state );
            $stateTranslation = $kernelState ? $kernelState->attribute( 'current_translation' ) : null;
            $names[1] = $stateTranslation ? (string) $stateTranslation->attribute( 'name' ) : $names[1];
        }
        catch ( Throwable $e )
        {
            // The identifiers stay.
        }
        return $names;
    }

    /** @return string name of the class attribute in the reader's language, the identifier when it is gone. D:add-workflow-condition-transitions/7 */
    public static function kernelAttributeName( $class, $attribute )
    {
        $kernelClass = class_exists( 'eZContentClass', false ) ? eZContentClass::fetchByIdentifier( (string) $class ) : null;
        $kernelAttribute = $kernelClass ? $kernelClass->fetchAttributeByIdentifier( (string) $attribute ) : null;
        $name = $kernelAttribute ? (string) $kernelAttribute->attribute( 'name' ) : '';
        return $name !== '' ? $name : (string) $attribute;
    }

    /** @return string the name of a node, empty when it is gone */
    public static function nodeName( $nodeId )
    {
        $node = class_exists( 'eZContentObjectTreeNode', false ) ? eZContentObjectTreeNode::fetch( (int) $nodeId ) : null;
        // Only a readable node is named; otherwise the caller falls back to #<id>.
        return ( $node && $node->canRead() ) ? (string) $node->attribute( 'name' ) : '';
    }

    /** Template fetch function: fetch( 'expworkflow', 'content_tab', hash( 'object_id', … ) ) for the current user. */
    public static function fetchContentTab( $objectId )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        $user = eZUser::currentUser();
        // Same gate as the header template: no instances or history for users without a workflow policy.
        $may = static function ( $function ) use ( $user )
        {
            $a = $user->hasAccessTo( 'expworkflow', $function );
            return isset( $a['accessWord'] ) && $a['accessWord'] !== 'no';
        };
        if ( !$object || !$object->canRead() || !( $may( 'transition' ) || $may( 'start' ) ) )
            return array( 'result' => array( 'instances' => array(), 'drafts' => array(), 'ended' => array() ) );
        return array( 'result' => self::forObject( $object, $user ) );
    }
}
