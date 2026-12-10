<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The tab's runtime actions (fire, start, cancel) as functions of their arguments: the engine decides permission, comment
 * and stale checks, this class maps its refusal to an answer array( ok, findings, error ). No request, no kernel.
 * D:add-workflow-admin-ui/6
 */
class expWorkflowRuntimeActions
{
    /** @var expWorkflowEngine */
    protected $engine;

    /** @var expWorkflowInstanceRepository */
    protected $repository;

    /** @var callable callable( expWorkflowInstance ): expWorkflowDefinition|null */
    protected $definitionOf;

    /** @var callable callable( key ): string translated error text */
    protected $translate;

    public function __construct( expWorkflowEngine $engine, expWorkflowInstanceRepository $repository, callable $definitionOf, callable $translate )
    {
        $this->engine = $engine;
        $this->repository = $repository;
        $this->definitionOf = $definitionOf;
        $this->translate = $translate;
    }

    protected function failure( string $key ): array
    {
        return array( 'ok' => false, 'findings' => array(), 'error' => call_user_func( $this->translate, $key ) );
    }

    /** The error key of an engine refusal. */
    public static function errorKey( string $reason ): string
    {
        switch ( $reason )
        {
            case 'permission':
                return 'You may not fire this transition.';
            case 'comment_required':
                return 'This transition needs a comment.';
            case 'comment_empty':
                return 'The comment is empty.';
            case 'stale':
            case 'outdated':
            case 'wrong_stage':
            case 'not_running':
            case 'changed':
                return 'The workflow has moved on; reload the tab.';
            case 'already_voted':
                return 'You have already voted for this transition.';
            case 'already_used':
                return 'This link has already been used.';
            case 'queue_unavailable':
                return 'The notification queue is not available; nothing was recorded.';
            case 'reviewers_too_few':
                return 'Choose more reviewers.';
            case 'reviewers_too_many':
                return 'Choose fewer reviewers.';
            case 'reviewer_not_allowed':
                return 'Only members of the reviewer groups may be chosen.';
            case 'no_binding':
                return 'No workflow is bound to this content.';
            case 'already_running':
                return 'A workflow is already running for this version.';
            default:
                return 'The transition could not be fired.';
        }
    }

    /**
     * @param string $uuid the instance
     * @param string $stage the stage the tab showed; another stage now is stale
     * @param int $seenModified the instance `modified` the tab showed (0: unknown, a vote then counts as seen now)
     * @param array $user userId, access, userRoleIds, facts of expWorkflowEngine::fire()
     */
    public function fire( string $uuid, string $transitionId, string $comment, string $stage, array $user, int $seenModified = 0 ): array
    {
        $instance = $uuid === '' ? null : $this->repository->loadByUuid( $uuid );
        if ( !$instance )
            return $this->failure( 'The workflow instance was not found.' );
        $definition = call_user_func( $this->definitionOf, $instance );
        if ( !$definition )
            return $this->failure( 'The workflow instance was not found.' );
        if ( $stage !== '' && $stage !== $instance->stage )
            return $this->failure( self::errorKey( 'stale' ) );
        $result = $this->engine->fire( $instance, $definition, $transitionId, 'person', $user + array( 'comment' => $comment ) + ( $seenModified > 0 ? array( 'seenModified' => $seenModified ) : array() ) );
        if ( !$result->ok )
            return $this->failure( self::errorKey( $result->reason ) );
        return array( 'ok' => true, 'findings' => array(), 'error' => '', 'instance' => $uuid, 'stage' => $result->instance->stage );
    }

    /**
     * The tab's comment on a review. $participants (author, assignees, chosen reviewers) decide who may; the engine checks it.
     * D:add-workflow-review-options/7
     *
     * @param int[] $participants user ids
     */
    public function comment( string $uuid, string $stage, string $text, int $userId, array $participants ): array
    {
        $instance = $uuid === '' ? null : $this->repository->loadByUuid( $uuid );
        $definition = $instance ? call_user_func( $this->definitionOf, $instance ) : null;
        if ( !$instance || !$definition )
            return $this->failure( 'The workflow instance was not found.' );
        if ( $stage !== '' && $stage !== $instance->stage )
            return $this->failure( self::errorKey( 'stale' ) );
        $result = $this->engine->comment( $instance, $definition, $userId, $text, array( 'participants' => $participants ) );
        if ( !$result->ok )
            return $this->failure( $result->reason === 'permission' ? 'You may not comment here.' : self::errorKey( $result->reason ) );
        return array( 'ok' => true, 'findings' => array(), 'error' => '', 'instance' => $uuid, 'stage' => $instance->stage );
    }

    /**
     * Cancels a running instance. The caller has checked the design permission; the engine ends the instance by
     * compare-and-set, so a second cancel or a cancel after the instance ended is refused.
     */
    public function cancel( string $uuid, int $userId, string $comment ): array
    {
        $instance = $uuid === '' ? null : $this->repository->loadByUuid( $uuid );
        $definition = $instance ? call_user_func( $this->definitionOf, $instance ) : null;
        if ( !$instance || !$definition )
            return $this->failure( 'The workflow instance was not found.' );
        $result = $this->engine->cancel( $instance, $definition, $userId, $comment );
        if ( !$result->ok )
            return $this->failure( self::errorKey( $result->reason ) );
        return array( 'ok' => true, 'findings' => array(), 'error' => '', 'instance' => $uuid, 'stage' => $instance->stage, 'status' => $instance->status );
    }

    /** @return callable definition row id => expWorkflowDefinition|null, through definitionOf. D:add-workflow-translation-join/4 */
    protected function definitionById(): callable
    {
        return function ( $id )
        {
            $probe = new expWorkflowInstance();
            $probe->definitionId = (int) $id;
            return call_user_func( $this->definitionOf, $probe );
        };
    }

    /**
     * @param expWorkflowBinding[] $rules
     * @param array $facts class, paths, section, language, objectId, version
     * @param array $user access, userId
     */
    public function start( array $rules, array $facts, callable $lookup, array $user ): array
    {
        if ( !$this->engine->canStart( $rules, $facts, $lookup, $user ) )
            return $this->failure( 'You may not start a workflow here.' );
        $result = $this->engine->start( $rules, $facts, $lookup, array(
            'objectId' => (int) ( $facts['objectId'] ?? 0 ), 'version' => (int) ( $facts['version'] ?? 0 ),
            'language' => (string) ( $facts['language'] ?? '' ), 'userId' => (int) ( $user['userId'] ?? 0 ),
            'access' => (array) ( $user['access'] ?? array() ), 'definitionById' => $this->definitionById() ) );
        if ( !$result->ok )
            return $this->failure( self::errorKey( $result->reason ) );
        return array( 'ok' => true, 'findings' => array(), 'error' => '', 'instance' => $result->instance->uuid, 'stage' => $result->instance->stage );
    }

    /**
     * "Choose reviewers" on a draft: starts the instance when none runs (for the author, without the start policy: the caller
     * has checked that the user created the draft), then stores the choice for the stage the submit enters.
     * D:add-workflow-review-options/5
     *
     * @param array $facts class, paths, section, language, objectId, version
     * @param int[] $reviewers user ids
     * @param callable $groupMembers callable( group ids ): user ids
     */
    public function chooseReviewers( array $rules, array $facts, callable $lookup, int $userId, array $reviewers, callable $groupMembers ): array
    {
        $objectId = (int) ( $facts['objectId'] ?? 0 );
        $version = (int) ( $facts['version'] ?? 0 );
        $instance = $this->repository->runningForVersion( $objectId, $version );
        if ( !$instance )
        {
            $started = $this->engine->start( $rules, $facts, $lookup, array( 'objectId' => $objectId, 'version' => $version,
                'language' => (string) ( $facts['language'] ?? '' ), 'userId' => $userId, 'access' => array( 'accessWord' => 'yes' ),
                'definitionById' => $this->definitionById() ) );
            if ( !$started->ok )
                return $this->failure( self::errorKey( $started->reason ) );
            $instance = $started->instance;
        }
        $definition = call_user_func( $this->definitionOf, $instance );
        $submit = $definition ? expWorkflowGateDecision::submitTransition( $definition, (string) $instance->stage ) : null;
        $selects = $submit ? ( new expWorkflowReviewOptions( $definition ) )->authorSelects( (string) $submit['to'] ) : null;
        if ( $selects === null )
            return $this->failure( 'You may not choose reviewers here.' );
        $ids = $this->engine->checkReviewers( $selects, $reviewers, $groupMembers );
        if ( is_string( $ids ) )
            return $this->failure( self::errorKey( $ids ) );
        $this->repository->saveReviewers( $instance->id, (string) $submit['to'], $ids );
        return array( 'ok' => true, 'findings' => array(), 'error' => '', 'instance' => $instance->uuid, 'stage' => $instance->stage );
    }
}
