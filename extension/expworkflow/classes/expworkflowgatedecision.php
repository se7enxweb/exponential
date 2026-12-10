<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Publish gate decision (kernel-free, pure arrays). The gate loops: for start/submit it performs
 * the action and calls decide() again on the new state. D:add-workflow-runtime/2
 */
class expWorkflowGateDecision
{
    const OUTCOME_ACCEPT = 'accept';
    const OUTCOME_DEFER = 'defer';
    const OUTCOME_CANCEL_TO_DRAFT = 'cancel_to_draft';
    const OUTCOME_START = 'start';
    const OUTCOME_SUBMIT = 'submit';
    const OUTCOME_REBASE = 'rebase';
    const OUTCOME_CANCEL_SUPERSEDED = 'cancel_superseded';

    const OUTCOMES = array(
        self::OUTCOME_ACCEPT, self::OUTCOME_DEFER, self::OUTCOME_CANCEL_TO_DRAFT,
        self::OUTCOME_START, self::OUTCOME_SUBMIT, self::OUTCOME_REBASE, self::OUTCOME_CANCEL_SUPERSEDED
    );

    /** @return array|null the person transition flagged `submit: true` that leaves the stage, whatever its id */
    public static function submitTransition( expWorkflowDefinition $definition, $stageId )
    {
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['submit'] ?? false ) === true && ( $t['from'] ?? null ) === $stageId && ( $t['by'] ?? null ) === 'person' )
                return $t;
        }
        return null;
    }

    /** @return bool a job, timer or fact transition (state, condition) leaves the stage. D:add-workflow-object-state-trigger/8 */
    public static function movedOnAutomatically( expWorkflowDefinition $definition, $stageId ): bool
    {
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['from'] ?? null ) === $stageId && ( in_array( $t['by'] ?? null, array( 'job', 'timer' ), true ) || expWorkflowFactTransitions::isFactKind( $t['by'] ?? null ) ) )
                return true;
        }
        return false;
    }

    /**
     * @param array $situation instance (null|stage,status,processId), stageKind, hasSubmit, movedOnAutomatically
     *        (a job, timer or fact transition leaves the stage), bound,
     *        processId, cancelledProcess, reviewersMissing (the submit's target stage lets the author choose and too few are stored),
     *        rebaseOf (the version is the edit copy of a running instance), superseded (a reviewer's edit took the place of this version),
     *        editLocked (id of the stage of a running instance of the object that excludes the publishing user, '' if none)
     * @return array outcome (one of OUTCOMES) and note (history note, '' if none)
     */
    public static function decide( array $situation ): array
    {
        $instance = $situation['instance'] ?? null;
        $kind = (string)( $situation['stageKind'] ?? '' );
        $processId = (int)( $situation['processId'] ?? 0 );

        if ( !empty( $situation['cancelledProcess'] ) )
            return self::result( self::OUTCOME_CANCEL_TO_DRAFT );

        // A stage of the object's running instance does not let this user edit or publish: the version stays a draft.
        if ( (string)( $situation['editLocked'] ?? '' ) !== '' )
            return self::result( self::OUTCOME_CANCEL_TO_DRAFT, 'edit_locked:' . $situation['editLocked'] );

        if ( $instance === null )
        {
            // A reviewer's edit copy takes the place of the pending version; the old version's process ends.
            // D:add-workflow-review-options/6
            if ( !empty( $situation['rebaseOf'] ) )
                return self::result( self::OUTCOME_REBASE );
            if ( !empty( $situation['superseded'] ) )
                return self::result( self::OUTCOME_CANCEL_SUPERSEDED );
        }
        if ( $instance === null )
            return self::result( !empty( $situation['bound'] ) ? self::OUTCOME_START : self::OUTCOME_ACCEPT );

        if ( $kind === 'published' || $kind === 'closed' )
            return self::result( self::OUTCOME_ACCEPT );

        $running = ( $instance['status'] ?? '' ) === 'running';
        if ( $running && $kind === 'draft' )
        {
            // Same outcome; the note only says it waits for an automatic step. D:fix-workflow-designer-followups/2
            if ( empty( $situation['hasSubmit'] ) )
                return self::result( self::OUTCOME_CANCEL_TO_DRAFT, !empty( $situation['movedOnAutomatically'] ) ? 'awaits_automatic_step' : 'submit_not_available' );
            // Same process again: cron re-run after a send-back.
            if ( $processId !== 0 && (int)( $instance['processId'] ?? 0 ) === $processId )
                return self::result( self::OUTCOME_CANCEL_TO_DRAFT );
            // The submit would enter a stage whose author must choose reviewers, and fewer are stored than `min`.
            // D:add-workflow-review-options/5
            if ( !empty( $situation['reviewersMissing'] ) )
                return self::result( self::OUTCOME_CANCEL_TO_DRAFT, 'reviewers_missing' );
            return self::result( self::OUTCOME_SUBMIT );
        }
        if ( $running && ( $kind === 'waiting' || $kind === 'job' ) )
            return self::result( self::OUTCOME_DEFER );

        // Finished instance in a non-final kind, or unknown kind: fail safe to draft.
        return self::result( self::OUTCOME_CANCEL_TO_DRAFT, 'unexpected_situation' );
    }

    /**
     * Kernel result of a final outcome, as a name the event type maps to eZWorkflowType::STATUS_*.
     *
     * @return string accepted, deferred or cancelled
     * @throws InvalidArgumentException for start, submit and rebase, which the gate must resolve first
     */
    public static function statusName( string $outcome ): string
    {
        switch ( $outcome )
        {
            case self::OUTCOME_ACCEPT:
                return 'accepted';
            case self::OUTCOME_DEFER:
                return 'deferred';
            case self::OUTCOME_CANCEL_TO_DRAFT:
            case self::OUTCOME_CANCEL_SUPERSEDED:
                return 'cancelled';
        }
        throw new InvalidArgumentException( "Outcome '$outcome' is not final" );
    }

    private static function result( string $outcome, string $note = '' ): array
    {
        return array( 'outcome' => $outcome, 'note' => $note );
    }
}
