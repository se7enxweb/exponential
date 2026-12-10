<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The engine: fires transitions over the repository and stage-effects ports, without the kernel.
 * Order: checks, compare-and-set (a loss is refused as stale: no history, no effects), history, effects.
 * D:add-workflow-runtime/1
 */
class expWorkflowEngine
{
    /** @var expWorkflowInstanceRepository */
    protected $repository;

    /** @var expWorkflowStageEffects */
    protected $effects;

    public function __construct( expWorkflowInstanceRepository $repository, expWorkflowStageEffects $effects )
    {
        $this->repository = $repository;
        $this->effects = $effects;
    }

    /**
     * @param string $by person, timer, job, callback, join, system or migration; must be the transition's own trigger, except
     *                   system and migration, which may fire any transition
     * @param array $options userId, comment, jobUuid, access, facts, userRoleIds (the last three for person), now,
     *                       gate (skips permission and comment checks; the publish gate only),
     *                       reviewers + groupMembers (the author's choice for the stage entered, and a callable( group ids ): user ids;
     *                       D:add-workflow-review-options/5). Without `reviewers` the min check is skipped; the gate row enforces it.
     *                       via `mail` + linkEntered (the `entered` the link was minted for): a decision from a mail link,
     *                       checked as a person, recorded as `mail`, claimed once per stage entry and user
     *                       (reasons `source`, `already_used`). D:add-workflow-mail-approval-links/9
     *                       callback: callbackEntered (the `entered` of the token), requestId, comment (the caller's note),
     *                       hook; claimed once per transition and stage entry (reasons `source`, `stale`).
     *                       D:add-workflow-inbound-callbacks/7
     * @return expWorkflowFireResult
     */
    public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, $by, array $options = array() )
    {
        $transition = null;
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['id'] ?? null ) === $transitionId )
                $transition = $t;
        }
        if ( $transition === null )
            return $this->refuse( 'unknown_transition', $instance );
        if ( !$instance->isRunning() )
            return $this->refuse( 'not_running', $instance );
        if ( ( $transition['from'] ?? null ) !== $instance->stage )
            return $this->refuse( 'wrong_stage', $instance );

        $isNote = in_array( $by, array( 'system', 'migration' ), true );
        $comment = (string) ( $options['comment'] ?? '' );
        $jobUuid = (string) ( $options['jobUuid'] ?? '' );
        if ( !$isNote && $by !== ( $transition['by'] ?? null ) )
            return $this->refuse( 'source', $instance );
        // A mail link acts for a person of the stage entry it was minted for, never as the gate. D:add-workflow-mail-approval-links/9
        $via = (string) ( $options['via'] ?? '' );
        if ( $via !== '' && ( $via !== 'mail' || $by !== 'person' || !empty( $options['gate'] )
            || !isset( $options['linkEntered'] ) || (int) $options['linkEntered'] !== (int) $instance->entered
            || (int) ( $options['userId'] ?? 0 ) <= 0 ) )
            return $this->refuse( 'source', $instance );
        $viaMail = $via === 'mail';
        // A callback token acts only for the stage entry it was minted for. D:add-workflow-inbound-callbacks/7
        $isCallback = $by === 'callback';
        if ( $isCallback && ( !isset( $options['callbackEntered'] ) || (int) $options['callbackEntered'] !== (int) $instance->entered ) )
            return $this->refuse( 'source', $instance );
        if ( $isCallback )
        {
            // History and actions: no user, the request id in job_uuid. D:add-workflow-inbound-callbacks/7
            $jobUuid = (string) ( $options['requestId'] ?? '' );
            $options['userId'] = 0;
        }

        if ( $by === 'person' && !empty( $options['gate'] ) )
        {
            // The publish gate fires submit as the author: the kernel already allowed publishing, and a required
            // comment cannot be given from the publish button. D:add-workflow-runtime/2b
        }
        elseif ( $by === 'person' )
        {
            // Workflow and transition come from what is fired, not from the caller. D:add-workflow-runtime/6
            $facts = array( 'workflow' => $definition->identifier(), 'transition' => $transitionId,
                'userId' => (int) ( $options['userId'] ?? 0 ), 'reviewers' => $this->repository->reviewers( $instance->id, (string) $instance->stage ) )
                + (array) ( $options['facts'] ?? array() );
            if ( !expWorkflowPermission::canFire( (array) ( $options['access'] ?? array() ), $facts, $transition, (array) ( $options['userRoleIds'] ?? array() ) ) )
                return $this->refuse( 'permission', $instance );
            if ( ( $transition['comment'] ?? 'none' ) === 'required' && trim( $comment ) === '' )
                return $this->refuse( 'comment_required', $instance );
        }
        elseif ( $by === 'job' )
        {
            if ( $jobUuid === '' || $instance->waitJob !== $jobUuid )
                return $this->refuse( 'source', $instance );
        }
        elseif ( $by === 'timer' )
        {
            if ( !$this->repository->pendingTimer( $instance->id, $transitionId ) )
                return $this->refuse( 'source', $instance );
        }
        elseif ( $by === 'join' )
        {
            // Only the round the caller saw, and only when every language has a finished child. D:add-workflow-translation-join/5
            if ( !isset( $options['joinEntered'] ) || (int) $options['joinEntered'] !== (int) $instance->entered
                || !expWorkflowJoin::complete( expWorkflowJoin::expectedLanguages( $definition, (string) $instance->stage ),
                    $this->repository->childrenOf( $instance->id, $instance->entered ) ) )
                return $this->refuse( 'source', $instance );
        }
        // A fact transition (state, condition) needs no further source check: the caller saw the fact. D:add-workflow-object-state-trigger/8

        // The author's choice is checked before anything is written; it is stored with the move below. D:add-workflow-review-options/5
        $chosen = null;
        if ( $by === 'person' && array_key_exists( 'reviewers', $options ) )
        {
            $selects = ( new expWorkflowReviewOptions( $definition ) )->authorSelects( (string) $transition['to'] );
            if ( $selects !== null )
            {
                $chosen = $this->checkReviewers( $selects, (array) $options['reviewers'], $options['groupMembers'] ?? null );
                if ( is_string( $chosen ) )
                    return $this->refuse( $chosen, $instance );
            }
        }

        // A page rendered before this review round (re-entry, rebase) fires nothing. D:fix-workflow-runtime-robustness/4
        if ( $by === 'person' && empty( $options['gate'] ) && (int) ( $options['seenModified'] ?? 0 ) > 0
            && (int) $instance->votesReset > (int) $options['seenModified'] )
            return $this->refuse( 'outdated', $instance );
        // No vote for a transition that cannot move. D:fix-workflow-runtime-robustness/3
        if ( $definition->stage( (string) ( $transition['to'] ?? '' ) ) === null )
            return $this->refuse( 'unknown_transition', $instance );

        // A quorum transition records a vote first and moves only with the last one. D:add-workflow-review-options/2
        $votes = 0;
        $needed = 0;
        $claimed = false;
        if ( $by === 'person' && empty( $options['gate'] ) && ( new expWorkflowReviewOptions( $definition ) )->isVoteTransition( $transition ) )
        {
            $needed = ( new expWorkflowReviewOptions( $definition ) )->votesNeeded( $transition );
            $voted = $this->vote( $instance, $definition, $transition, $needed, $options, $comment, $claimed );
            if ( $voted instanceof expWorkflowFireResult )
                return $voted;
            $votes = $voted;
        }

        $from = $instance->stage;
        $to = (string) $transition['to'];
        $fromStage = $definition->stage( $from ) ?: array( 'id' => $from );
        $toStage = $definition->stage( $to );
        if ( $toStage === null )
            return $this->refuse( 'unknown_transition', $instance );

        // The gate cannot ask for a comment; the history says it was skipped. D:add-workflow-runtime/2b
        $skippedComment = $by === 'person' && !empty( $options['gate'] )
            && ( $transition['comment'] ?? 'none' ) === 'required' && trim( $comment ) === '';
        $final = $this->isFinal( $definition, $instance, $toStage );
        $now = isset( $options['now'] ) ? (int) $options['now'] : time();
        // Compare-and-set, history and effects commit together or not at all. D:add-workflow-runtime/3
        // A rollback undoes the rows, not this object: keep the state to put back.
        $before = clone $instance;
        // Thrown to roll the move back when the link was used before. D:add-workflow-mail-approval-links/9
        $used = new LogicException( 'already_used' );
        // Thrown to roll the move back when the callback was claimed before. D:add-workflow-inbound-callbacks/7
        $callbackUsed = new LogicException( 'stale' );
        $entered = (int) $instance->entered;
        try
        {
            return $this->repository->transaction( function () use ( $instance, $definition, $transitionId, $by, $options, $from, $to, $fromStage, $toStage, $final, $now, $comment, $jobUuid, $skippedComment, $transition, $votes, $needed, $chosen, $viaMail, $claimed, $used, $entered, $isCallback, $callbackUsed )
        {
            $token = bin2hex( random_bytes( 16 ) );
            if ( !$this->repository->compareAndSet( $instance, $to, $token, $now, $final ? 'finished' : '' ) )
                return $this->refuse( 'stale', $instance );
            // Covers a self-loop re-entered in the same second, which the compare-and-set lets through. D:add-workflow-inbound-callbacks/7
            if ( $isCallback && !$this->repository->claimCallback( $instance->id, $transitionId, $entered, $jobUuid, $now ) )
                throw $callbackUsed;
            // Rows of an earlier round never restrict a new one, like votes on entry. D:add-workflow-review-options/4
            // The gate submits without a list: the choice stored by chooseReviewers() must survive that move.
            $keepStored = $chosen === null && !empty( $options['gate'] )
                && ( new expWorkflowReviewOptions( $definition ) )->authorSelects( (string) $to ) !== null;
            if ( !$keepStored )
                $this->repository->saveReviewers( $instance->id, $to, $chosen ?? array() );

            $entry = new expWorkflowHistoryEntry();
            $entry->instanceId = $instance->id;
            $entry->fromStage = $from;
            $entry->toStage = $to;
            $entry->transition = $transitionId;
            $entry->firedBy = $viaMail ? 'mail' : $by;
            $entry->userId = (int) ( $options['userId'] ?? 0 );
            $entry->note = $comment;
            if ( $skippedComment )
                $entry->note = 'gate:comment_skipped';
            $entry->jobUuid = $jobUuid;
            $entry->created = $now;
            $this->repository->appendHistory( $entry );
            // A vote from the link already claimed it; a repeat that completes a stuck quorum claims here, so a link
            // used for the vote cannot also complete it. D:add-workflow-mail-approval-links/9
            if ( $viaMail && !$claimed
                && !$this->repository->claimMailLink( $instance->id, $entered, $entry->userId, $transitionId, $now, (int) $entry->id ) )
                throw $used;
            // The stage left hears of it too. D:add-workflow-review-options/7
            $this->effects->raiseEvent( $instance, $definition, $fromStage, 'transition',
                array( 'historyId' => (int) $entry->id, 'userId' => $entry->userId, 'transition' => $transitionId, 'comment' => $comment ) );

            $this->effects->closeTask( $instance, $definition, $fromStage );
            $this->effects->cancelTimers( $instance, $definition, $fromStage );

            // Entering a stage ends drift from the previous one. D:add-workflow-runtime/8
            // A reviewer copy opened in the stage left is not followed into the next one. D:add-workflow-review-options/6
            if ( $instance->driftState !== '' || $instance->editVersion > 0 )
            {
                $instance->driftState = '';
                $instance->editVersion = 0;
                $this->repository->saveFields( $instance, array( 'driftState', 'editVersion' ) ); // D:fix-workflow-runtime-robustness/7
            }
            $this->enterStage( $instance, $definition, $toStage, array( 'transition' => $transition, 'historyId' => (int) $entry->id,
                'userId' => (int) ( $options['userId'] ?? 0 ), 'by' => $by ) );
            // A finished child tells its waiting parent; nothing for an instance without one. D:add-workflow-translation-join/5
            if ( $final && (int) $instance->parentId > 0 )
                $this->effects->childFinished( $instance );
            $result = new expWorkflowFireResult( true, '', $instance );
            $result->outcome = 'fired';
            $result->votes = $votes;
            $result->needed = $needed;
            return $result;
            } );
        }
        catch ( Throwable $e )
        {
            foreach ( get_object_vars( $before ) as $name => $value )
                $instance->$name = $value;
            if ( $e === $used )
                return $this->refuse( 'already_used', $instance );
            if ( $e === $callbackUsed )
                return $this->refuse( 'stale', $instance );
            throw $e;
        }
    }

    /**
     * A comment on a review in a waiting stage, without a transition: history entry kind=comment, then the comment event.
     * Who may comment is the caller's to decide and passed as `participants` (user ids; author, assignees, chosen reviewers).
     * D:add-workflow-review-options/7
     *
     * @param array $options participants (required), now
     * @return expWorkflowFireResult reason: not_running, wrong_stage, permission, comment_empty
     */
    public function comment( expWorkflowInstance $instance, expWorkflowDefinition $definition, $userId, $text, array $options = array() )
    {
        $text = trim( (string) $text );
        $stage = $definition->stage( (string) $instance->stage );
        if ( !$instance->isRunning() )
            return $this->refuse( 'not_running', $instance );
        if ( $stage === null || ( $stage['kind'] ?? null ) !== 'waiting' )
            return $this->refuse( 'wrong_stage', $instance );
        if ( (int) $userId <= 0 || !in_array( (int) $userId, array_map( 'intval', (array) ( $options['participants'] ?? array() ) ), true ) )
            return $this->refuse( 'permission', $instance );
        if ( $text === '' )
            return $this->refuse( 'comment_empty', $instance );
        $now = isset( $options['now'] ) ? (int) $options['now'] : time();
        try
        {
        $wrong = $this->repository->transaction( function () use ( $instance, $definition, $stage, $userId, $text, $now )
        {
            // The stage may have moved since the caller loaded the instance. D:add-workflow-review-options/7
            $current = $this->repository->load( $instance->id );
            if ( !$current || !$current->isRunning() || (string) $current->stage !== (string) $instance->stage )
                return true;
            $entry = new expWorkflowHistoryEntry();
            $entry->instanceId = $instance->id;
            $entry->fromStage = (string) $instance->stage;
            $entry->toStage = (string) $instance->stage;
            $entry->transition = '';
            $entry->firedBy = 'person';
            $entry->userId = (int) $userId;
            $entry->note = $text;
            $entry->created = $now;
            $entry->kind = 'comment';
            $this->repository->appendHistory( $entry );
            $this->effects->raiseEvent( $instance, $definition, $stage, 'comment',
                array( 'historyId' => (int) $entry->id, 'userId' => (int) $userId, 'comment' => $text ) );
            return false;
        } );
        }
        catch ( RuntimeException $e )
        {
            // The transaction is rolled back, the comment is not recorded. D:add-workflow-review-options/7
            return $this->refuse( 'queue_unavailable', $instance );
        }
        if ( $wrong )
            return $this->refuse( 'wrong_stage', $instance );
        $result = new expWorkflowFireResult( true, '', $instance );
        $result->outcome = 'commented';
        return $result;
    }

    /**
     * Ends a running instance as `cancelled` where it stands: compare-and-set with a fire token, a history entry of kind
     * cancel, then the stage's timers, the queued wait job, the collaboration item (outcome cancelled) and a pending
     * version back to draft. Who may cancel is the caller's to decide. A deferred publish process of the version is
     * ended by the publish gate on its next run.
     *
     * @param expWorkflowDefinition $definition the definition version the instance is pinned to (its definitionId);
     *                                         its transitions decide which timers belong to the stage
     * @param string $comment stored as the note of the history entry
     * @param array $options now
     * @return expWorkflowFireResult outcome cancelled; reason not_running (already finished or cancelled), changed
     *                               (the instance moved since $instance was loaded)
     */
    public function cancel( expWorkflowInstance $instance, expWorkflowDefinition $definition, $userId, $comment, array $options = array() )
    {
        if ( !$instance->isRunning() )
            return $this->refuse( 'not_running', $instance );
        $now = isset( $options['now'] ) ? (int) $options['now'] : time();
        $stage = $definition->stage( (string) $instance->stage ) ?: array( 'id' => (string) $instance->stage );
        // A rollback undoes the rows, not this object: keep the state to put back.
        $before = clone $instance;
        try
        {
            return $this->repository->transaction( function () use ( $instance, $definition, $stage, $userId, $comment, $now )
            {
                // cancelTimers() clears the wait job on the instance.
                $waitJob = (string) $instance->waitJob;
                // The same stage with keepEntered: only the status changes. The token decides between two cancels of
                // one stale object in the same second, which a bare status update would both let through.
                if ( !$this->repository->compareAndSet( $instance, (string) $instance->stage, bin2hex( random_bytes( 16 ) ), $now, 'cancelled', true ) )
                {
                    $current = $this->repository->load( $instance->id );
                    return $this->refuse( $current && !$current->isRunning() ? 'not_running' : 'changed', $instance );
                }
                $entry = new expWorkflowHistoryEntry();
                $entry->instanceId = $instance->id;
                $entry->fromStage = (string) $instance->stage;
                $entry->toStage = (string) $instance->stage;
                $entry->transition = '';
                $entry->firedBy = 'person';
                $entry->userId = (int) $userId;
                $entry->note = (string) $comment;
                $entry->created = $now;
                $entry->kind = 'cancel';
                $this->repository->appendHistory( $entry );

                $this->effects->cancelTimers( $instance, $definition, $stage );
                if ( $waitJob !== '' )
                    $this->effects->cancelJob( $instance, $waitJob );
                $this->effects->closeTask( $instance, $definition, $stage );
                // A change instance's version is published and stays so. D:add-workflow-content-change-gates/3
                if ( $instance->operation === 'publish' )
                    $this->effects->versionToDraft( $instance );
                $result = new expWorkflowFireResult( true, '', $instance );
                $result->outcome = 'cancelled';
                return $result;
            } );
        }
        catch ( Throwable $e )
        {
            foreach ( get_object_vars( $before ) as $name => $value )
                $instance->$name = $value;
            throw $e;
        }
    }

    /**
     * Starts the workflow on a content version: binding through the resolver, permission, insert, and the start stage
     * entered with its effects. The version is not sent for publishing.
     *
     * @param expWorkflowBinding[] $rules
     * @param array $facts class, paths, section, language (see expWorkflowBindingResolver::matches()); class and
     *                     section etc. also feed the permission
     * @param callable $definitions callable( identifier ): array( 'id' => definition row id, 'definition' =>
     *                              expWorkflowDefinition ) of the published version, or null
     * @param array $options objectId, version, language, userId, access, now, definitionById (callable( definition row id ):
     *                       expWorkflowDefinition|null; links a translation to the waiting source, D:add-workflow-translation-join/4)
     * @return expWorkflowFireResult reason: no_binding, permission, already_running
     */
    public function start( array $rules, array $facts, callable $definitions, array $options = array() )
    {
        $instance = new expWorkflowInstance();
        $instance->objectId = (int) ( $options['objectId'] ?? 0 );
        $instance->version = (int) ( $options['version'] ?? 0 );
        $instance->language = (string) ( $options['language'] ?? '' );
        $instance->operation = (string) ( $options['operation'] ?? 'publish' ) ?: 'publish';
        $instance->operationArgs = (array) ( $options['operationArgs'] ?? array() );
        $facts['operation'] = $instance->operation;

        $resolved = $this->resolveDefinition( $rules, $facts, $definitions );
        if ( $resolved === null )
            return $this->refuse( 'no_binding', $instance );
        $definition = $resolved['definition'];
        if ( !expWorkflowPermission::canStart( (array) ( $options['access'] ?? array() ), array( 'workflow' => $definition->identifier() ) + $facts ) )
            return $this->refuse( 'permission', $instance );
        $running = $instance->operation === 'publish' ? $this->repository->runningForVersion( $instance->objectId, $instance->version )
            : $this->repository->runningForOperation( $instance->objectId, $instance->operation );
        if ( $running )
            return $this->refuse( 'already_running', $instance );

        $startStage = $definition->stage( $definition->start() );
        if ( $startStage === null )
            return $this->refuse( 'no_binding', $instance );

        $now = isset( $options['now'] ) ? (int) $options['now'] : time();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        // Linked before insert(), so the row is written once; without the option nothing is linked. D:add-workflow-translation-join/4
        if ( $instance->operation === 'publish' && $instance->language !== '' && isset( $options['definitionById'] ) )
        {
            $parent = expWorkflowJoin::parentFor( $this->repository->allRunningForObject( $instance->objectId ),
                $options['definitionById'], $instance->language, $instance->version );
            if ( $parent )
            {
                $instance->parentId = $parent->id;
                $instance->parentEntered = $parent->entered;
            }
        }
        $instance->definitionId = (int) $resolved['id']; // pinned for the life of the instance. D:add-workflow-runtime/10
        $instance->stage = $startStage['id'];
        $instance->status = 'running';
        $instance->entered = $now;
        $instance->created = $now;
        $instance->modified = $now;
        // State group and states exist before the first write, or setState() would throw after the insert. D:add-workflow-runtime/4
        $this->effects->prepare( $definition );
        // Insert and race check run outside the transaction: the row must be committed for a rival to see it, and the
        // lowest id wins. D:add-workflow-runtime/13
        $instance = $this->repository->insert( $instance );
        // A row that lost the insert race is stored cancelled; no effects ran.
        if ( !$instance->isRunning() )
            return $this->refuse( 'already_running', $instance );

        try
        {
            $this->repository->transaction( function () use ( $instance, $definition, $startStage )
            {
                $this->enterStage( $instance, $definition, $startStage,
                    array( 'transition' => null, 'historyId' => 0, 'userId' => 0, 'by' => 'start' ) );
            } );
        }
        catch ( Throwable $e )
        {
            // The insert is already committed: compensate instead of rolling back, so no running row is left behind.
            try { $this->repository->setStatus( $instance, 'cancelled' ); }
            catch ( Throwable $ignored ) { /* the effect failure below is the one to report */ }
            throw $e;
        }
        return new expWorkflowFireResult( true, '', $instance );
    }

    /**
     * Whether "Start workflow" is offered: the same checks start() makes, without writing.
     *
     * @param array $facts as for start(), plus objectId and version
     * @param array $user access
     * @return bool
     */
    public function canStart( array $rules, array $facts, callable $definitions, array $user = array() )
    {
        $resolved = $this->resolveDefinition( $rules, $facts, $definitions );
        if ( $resolved === null )
            return false;
        if ( !expWorkflowPermission::canStart( (array) ( $user['access'] ?? array() ), array( 'workflow' => $resolved['definition']->identifier() ) + $facts ) )
            return false;
        $operation = (string) ( $facts['operation'] ?? 'publish' );
        return $operation === 'publish'
            ? !$this->repository->runningForVersion( (int) ( $facts['objectId'] ?? 0 ), (int) ( $facts['version'] ?? 0 ) )
            : !$this->repository->runningForOperation( (int) ( $facts['objectId'] ?? 0 ), $operation );
    }

    /**
     * The person transitions the user may fire now, with the same check fire() makes. D:add-workflow-runtime/6
     *
     * @param array $user access, userId, userRoleIds, facts (class, section, paths), userId (for the own vote)
     * @return array[] transition definitions; a vote transition (quorum, no veto) also carries `votes` (distinct votes now),
     *                 `needed` (the quorum) and `ownVote` (the user's vote in this stage is for it). D:add-workflow-review-options/2
     */
    public function availableTransitions( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $user = array() )
    {
        $out = array();
        if ( !$instance->isRunning() )
            return $out;
        $options = new expWorkflowReviewOptions( $definition );
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['from'] ?? null ) !== $instance->stage || ( $t['by'] ?? null ) !== 'person' )
                continue;
            $facts = array( 'workflow' => $definition->identifier(), 'transition' => $t['id'] ?? '', 'userId' => (int) ( $user['userId'] ?? 0 ),
                'reviewers' => $this->repository->reviewers( $instance->id, (string) $instance->stage ) ) + (array) ( $user['facts'] ?? array() );
            if ( !expWorkflowPermission::canFire( (array) ( $user['access'] ?? array() ), $facts, $t, (array) ( $user['userRoleIds'] ?? array() ) ) )
                continue;
            if ( $options->isVoteTransition( $t ) )
            {
                $t['votes'] = $this->repository->countVotes( $instance->id, (string) $instance->stage, (string) $t['id'] );
                $t['needed'] = $options->votesNeeded( $t );
                $t['ownVote'] = (int) ( $user['userId'] ?? 0 ) > 0
                    && $this->repository->voteOf( $instance->id, (string) $instance->stage, (int) $user['userId'] ) === (string) $t['id'];
            }
            $out[] = $t;
        }
        return $out;
    }

    /** @return array|null id and definition of the bound, published definition */
    protected function resolveDefinition( array $rules, array $facts, callable $definitions )
    {
        $cache = array();
        $lookup = static function ( $identifier ) use ( $definitions, &$cache ) {
            if ( !array_key_exists( $identifier, $cache ) )
                $cache[$identifier] = $definitions( $identifier );
            return $cache[$identifier];
        };
        $rule = ( new expWorkflowBindingResolver() )->resolve( $rules, $facts, static function ( $identifier ) use ( $lookup ) {
            return $lookup( $identifier ) !== null;
        } );
        return $rule === null ? null : $lookup( $rule->definition );
    }

    /**
     * Records the user's vote on the current row of the instance, not on the possibly stale object the caller holds.
     * Refused as outdated when the user's page predates a re-entry (votes_reset above the seen modified) or the stage moved.
     * On the vote that reaches $needed, $instance takes the current row and the caller goes on to fire.
     * D:add-workflow-review-options/2
     *
     * With `via` mail the vote claims the link in its transaction and sets $claimed. D:add-workflow-mail-approval-links/9
     *
     * @return expWorkflowFireResult|int a result (voted or a refusal), or the vote count when the transition is to fire
     */
    protected function vote( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $transition, $needed, array $options, $comment, &$claimed = false )
    {
        $viaMail = ( $options['via'] ?? '' ) === 'mail';
        $linkEntered = (int) ( $options['linkEntered'] ?? 0 );
        $used = new LogicException( 'already_used' );
        // 0 or missing means the caller does not know what the page showed: the instance as loaded now.
        $seen = (int) ( $options['seenModified'] ?? 0 ) > 0 ? (int) $options['seenModified'] : (int) $instance->modified;
        $userId = (int) ( $options['userId'] ?? 0 );
        $now = isset( $options['now'] ) ? (int) $options['now'] : time();
        $stage = (string) $instance->stage;
        $transitionId = (string) $transition['id'];
        // Up to three tries when only modified moved: a concurrent vote is no reason to refuse. D:add-workflow-review-options/2
        for ( $attempt = 0; $attempt < 3; $attempt++ )
        {
            $current = $this->repository->load( $instance->id );
            if ( !$current || !$current->isRunning() || $current->stage !== $stage || (int) $current->votesReset > $seen )
                return $this->refuse( 'outdated', $instance );
            if ( $viaMail && (int) $current->entered !== $linkEntered )
                return $this->refuse( 'source', $instance );
            // A second vote for the same transition would change nothing; it is refused, not recorded in the history.
            // A vote for another transition of the stage replaces the earlier one.
            if ( $userId > 0 && $this->repository->voteOf( $current->id, $stage, $userId ) === $transitionId )
            {
                // The quorum was reached but the move did not complete: the repeat completes it. D:fix-workflow-runtime-robustness/3
                $count = $this->repository->countVotes( $current->id, $stage, $transitionId );
                if ( $count < $needed )
                    return $this->refuse( 'already_voted', $instance );
                foreach ( get_object_vars( $current ) as $name => $value )
                    $instance->$name = $value;
                return $count;
            }
            $claimFailure = null;
            try
            {
            $moved = $this->repository->transaction( function () use ( $current, $definition, $stage, $transitionId, $userId, $comment, $now, $needed, $viaMail, $linkEntered, $used, &$claimFailure )
            {
                if ( !$this->repository->compareAndSet( $current, $stage, bin2hex( random_bytes( 16 ) ), $now, '', true ) )
                    return false;
                $this->repository->saveVote( $current->id, $stage, $transitionId, $userId, $comment, $now );
                $entry = new expWorkflowHistoryEntry();
                $entry->instanceId = $current->id;
                $entry->fromStage = $stage;
                $entry->toStage = $stage;
                $entry->transition = $transitionId;
                $entry->firedBy = $viaMail ? 'mail' : 'person';
                $entry->userId = $userId;
                $entry->note = $comment;
                $entry->created = $now;
                $entry->kind = 'vote';
                $this->repository->appendHistory( $entry );
                // One decision per link: a failed claim rolls the vote back. D:add-workflow-mail-approval-links/9
                try
                {
                    $claimedNow = !$viaMail || $this->repository->claimMailLink( $current->id, $linkEntered, $userId, $transitionId, $now, (int) $entry->id );
                }
                catch ( Throwable $e )
                {
                    $claimFailure = $e;
                    throw $e;
                }
                if ( !$claimedNow )
                    throw $used;
                $this->effects->raiseEvent( $current, $definition, $definition->stage( $stage ) ?: array( 'id' => $stage ), 'vote',
                    array( 'historyId' => (int) $entry->id, 'userId' => $userId, 'transition' => $transitionId, 'comment' => $comment,
                           'votes' => $this->repository->countVotes( $current->id, $stage, $transitionId ), 'needed' => $needed ) );
                return true;
            } );
            }
            catch ( LogicException $e )
            {
                if ( $e !== $used )
                    throw $e;
                return $this->refuse( 'already_used', $instance );
            }
            catch ( RuntimeException $e )
            {
                // A failing claim is a storage failure, not the queue's. D:add-workflow-mail-approval-links/9
                if ( $e === $claimFailure )
                    throw $e;
                // The transaction is rolled back, the vote is not recorded. D:add-workflow-review-options/7
                return $this->refuse( 'queue_unavailable', $instance );
            }
            if ( !$moved )
                continue;
            $claimed = $viaMail;
            $count = $this->repository->countVotes( $current->id, $stage, $transitionId );
            foreach ( get_object_vars( $current ) as $name => $value )
                $instance->$name = $value;
            if ( $count >= $needed )
                return $count;
            $result = new expWorkflowFireResult( true, '', $instance );
            $result->outcome = 'voted';
            $result->votes = $count;
            $result->needed = $needed;
            return $result;
        }
        return $this->refuse( 'outdated', $instance );
    }

    /**
     * @param array $selects author_selects: from_groups, min, max
     * @param array $reviewers user ids the author chose
     * @param callable|null $groupMembers callable( group ids ): user ids
     * @return int[]|string the distinct chosen ids, or the refusal reason. D:add-workflow-review-options/5
     */
    public function checkReviewers( array $selects, array $reviewers, $groupMembers )
    {
        $ids = array_values( array_unique( array_map( 'intval', $reviewers ) ) );
        $members = is_callable( $groupMembers ) ? array_map( 'intval', (array) call_user_func( $groupMembers, (array) ( $selects['from_groups'] ?? array() ) ) ) : array();
        if ( count( array_diff( $ids, $members ) ) > 0 )
            return 'reviewer_not_allowed';
        if ( count( $ids ) < (int) ( $selects['min'] ?? 1 ) )
            return 'reviewers_too_few';
        if ( isset( $selects['max'] ) && count( $ids ) > (int) $selects['max'] )
            return 'reviewers_too_many';
        return $ids;
    }

    /** Entering a stage: state, task, timers, entry check, actions, in this order. */
    protected function enterStage( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, array $context = array() )
    {
        // Entering a stage starts its review with no votes. D:add-workflow-review-options/4
        $instance->votesReset = (int) $instance->modified;
        $this->repository->saveFields( $instance, array( 'votesReset' ) ); // D:fix-workflow-runtime-robustness/7
        $this->repository->deleteVotes( $instance->id, (string) ( $stage['id'] ?? '' ) );
        $this->effects->setState( $instance, $definition, $stage );
        $this->effects->openTask( $instance, $definition, $stage );
        $this->effects->scheduleTimers( $instance, $definition, $stage );
        $this->effects->scheduleChecks( $instance, $definition, $stage ); // D:add-workflow-object-state-trigger/4
        $this->effects->runActions( $instance, $definition, $stage, $context );
    }

    /** Finish: a stage without outgoing transitions, or a closed stage after a published one. */
    protected function isFinal( expWorkflowDefinition $definition, expWorkflowInstance $instance, array $toStage )
    {
        $id = $toStage['id'] ?? '';
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['from'] ?? null ) === $id )
                $hasOutgoing = true;
        }
        if ( empty( $hasOutgoing ) )
            return true;
        if ( ( $toStage['kind'] ?? null ) !== 'closed' )
            return false;
        $stages = array( $instance->stage );
        foreach ( $this->repository->history( $instance->id ) as $e )
            $stages[] = $e->toStage;
        foreach ( $stages as $s )
        {
            $st = $definition->stage( $s );
            if ( $st !== null && ( $st['kind'] ?? null ) === 'published' )
                return true;
        }
        return false;
    }

    protected function refuse( $reason, expWorkflowInstance $instance )
    {
        return new expWorkflowFireResult( false, $reason, $instance );
    }
}
