<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * A reviewer's edit of the content under review: the checks of D6 and the bookkeeping on the instance. The kernel parts
 * (copying the pending version, the edit right, group members) are injected, so the rules run on arrays.
 * D:add-workflow-review-options/6
 */
class expWorkflowReviewerEdit
{
    /** @var expWorkflowInstanceRepository */
    protected $repository;

    /** @var callable callable( expWorkflowInstance ): expWorkflowDefinition or null */
    protected $definitionOf;

    /** @var callable callable( int[] groupIds ): int[] userIds */
    protected $members;

    /** @var callable callable( objectId, pendingVersion, userId ): int number of the new draft, 0 when it cannot be made */
    protected $copyVersion;

    /** @var callable callable( objectId, version, userId ): bool the version is a draft the user created */
    protected $ownDraft;

    /** @var callable|null callable( objectId, version ): bool the copy is gone (no such version, or archived) */
    protected $copyGone;

    /** @param callable|null $copyGone without it a recorded copy always blocks (as before). D:fix-workflow-runtime-robustness/8a */
    public function __construct( expWorkflowInstanceRepository $repository, callable $definitionOf, callable $members, callable $copyVersion, callable $ownDraft,
                                 ?callable $copyGone = null )
    {
        $this->copyGone = $copyGone;
        $this->repository = $repository;
        $this->definitionOf = $definitionOf;
        $this->members = $members;
        $this->copyVersion = $copyVersion;
        $this->ownDraft = $ownDraft;
    }

    /**
     * @param string $uuid instance
     * @param int $userId the reviewer
     * @param bool $canEdit $object->canEdit() for the user
     * @return array ok, version (the draft to edit), error (a key: unknown, not_running, not_allowed, cannot_edit, edit_open, copy_failed)
     */
    public function start( $uuid, $userId, $canEdit )
    {
        $instance = $this->repository->loadByUuid( (string) $uuid );
        if ( !$instance )
            return $this->refuse( 'unknown' );
        if ( !$instance->isRunning() || $instance->version <= 0 )
            return $this->refuse( 'not_running' );
        if ( !$this->mayEdit( $instance, (int) $userId ) )
            return $this->refuse( 'not_allowed' );
        if ( !$canEdit )
            return $this->refuse( 'cannot_edit' );
        if ( $instance->editVersion > 0 )
        {
            // The same reviewer comes back to a copy that is still open; anybody else must wait for it.
            if ( call_user_func( $this->ownDraft, $instance->objectId, $instance->editVersion, (int) $userId ) )
                return array( 'ok' => true, 'version' => (int) $instance->editVersion, 'error' => '' );
            // Only a copy that is gone (deleted, archived) blocks nobody; a pending one is being published. D:fix-workflow-runtime-robustness/8a
            if ( $this->copyGone === null || !call_user_func( $this->copyGone, $instance->objectId, $instance->editVersion )
                || !$this->repository->clearEditVersion( $instance->id, $instance->editVersion ) )
                return $this->refuse( 'edit_open' );
            $instance = $this->repository->load( $instance->id );
            if ( !$instance || !$instance->isRunning() || $instance->editVersion > 0 )
                return $this->refuse( 'edit_open' );
        }
        // Claims the instance before copying: of two concurrent starts only one wins the compare-and-set, the other
        // is told a copy is open. D:add-workflow-review-options/6
        if ( !$this->repository->compareAndSet( $instance, (string) $instance->stage, bin2hex( random_bytes( 16 ) ), time(), '', true ) )
            return $this->refuse( 'edit_open' );
        $new = (int) call_user_func( $this->copyVersion, $instance->objectId, $instance->version, (int) $userId );
        if ( $new <= 0 )
            return $this->refuse( 'copy_failed' );
        $instance->editVersion = $new;
        $this->repository->saveFields( $instance, array( 'editVersion' ) ); // D:fix-workflow-runtime-robustness/7
        return array( 'ok' => true, 'version' => $new, 'error' => '' );
    }

    /**
     * The gate row "rebase": the instance follows the reviewer's copy, every vote is cleared and the history says so.
     * @param int $newVersion the copy that is being sent for publishing
     * @param int $userId the reviewer
     * @param int|null $now
     * @return int the version the instance followed until now, 0 when the instance changed meanwhile
     */
    public static function rebase( expWorkflowInstanceRepository $repository, expWorkflowInstance $instance, $newVersion, $userId, $now = null )
    {
        $now = $now === null ? time() : (int) $now;
        $old = (int) $instance->version;
        $done = $repository->transaction( static function () use ( $repository, $instance, $newVersion, $userId, $now, $old )
        {
            // modified moves first, then votesReset takes its value: a page rendered before the rebase carries an older
            // modified and its vote is refused as outdated, a fresh page can vote. D4
            if ( !$repository->compareAndSet( $instance, (string) $instance->stage, bin2hex( random_bytes( 16 ) ), $now, '', true ) )
                return false;
            $instance->version = (int) $newVersion;
            $instance->editVersion = 0;
            $instance->votesReset = (int) $instance->modified;
            $repository->saveFields( $instance, array( 'version', 'editVersion', 'votesReset' ) ); // D:fix-workflow-runtime-robustness/7
            $repository->deleteVotes( $instance->id, (string) $instance->stage );
            $entry = new expWorkflowHistoryEntry();
            $entry->instanceId = $instance->id;
            $entry->fromStage = $instance->stage;
            $entry->toStage = $instance->stage;
            $entry->firedBy = 'person';
            $entry->userId = (int) $userId;
            $entry->kind = 'rebase';
            $entry->note = 'reviewer_edit v' . $old . '→v' . (int) $newVersion;
            $entry->created = $now;
            $repository->appendHistory( $entry );
            return true;
        } );
        if ( !$done )
            return 0;
        return $old;
    }

    /**
     * Whether the Workflow tab and the inbox offer the edit: the stage allows it and the user is an approver of it.
     * The edit right and a copy already open are checked by start().
     * @return bool
     */
    public function mayEdit( expWorkflowInstance $instance, $userId )
    {
        $definition = call_user_func( $this->definitionOf, $instance );
        $stage = $definition ? $definition->stage( $instance->stage ) : null;
        if ( !$stage || !( new expWorkflowReviewOptions( $definition ) )->reviewersMayEdit( (string) $instance->stage ) )
            return false;
        $approvers = expWorkflowTaskLogic::approversFor( expWorkflowTaskLogic::assignees( $stage ), $this->repository->reviewers( $instance->id, (string) $instance->stage ),
            $this->members );
        return in_array( (int) $userId, $approvers, true );
    }

    protected function refuse( $error )
    {
        return array( 'ok' => false, 'version' => 0, 'error' => $error );
    }
}
