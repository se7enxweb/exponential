<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Decision table of the change gate (delete, move, hide, removelocation), kernel-free, pure arrays.
 * The event type starts the bound workflow on outcome `start` and calls decide() again.
 * `published` approves, `closed` refuses: unlike the publish gate, which accepts from `closed`. D:add-workflow-content-change-gates/2
 */
class expWorkflowChangeGateDecision
{
    const OUTCOME_ACCEPT = 'accept';
    const OUTCOME_START = 'start';
    const OUTCOME_DEFER = 'defer';
    const OUTCOME_CANCEL = 'cancel';

    const OUTCOMES = array( self::OUTCOME_ACCEPT, self::OUTCOME_START, self::OUTCOME_DEFER, self::OUTCOME_CANCEL );

    /**
     * @param array $situation per affected object: operation, instance (null|stage, status, processId),
     *        stageKind, bound (an enabled rule with a published workflow matches), otherRunning (another instance of
     *        this operation runs for the object), nodeHidden (hide only: the node is hidden now, so the request
     *        reveals), preconditionsHold (D7, checked when the stage is published), cancelledProcess
     * @return array outcome (one of OUTCOMES) and note (history note, '' if none)
     */
    public static function decide( array $situation ): array
    {
        $instance = $situation['instance'] ?? null;
        $kind = (string)( $situation['stageKind'] ?? '' );

        if ( !empty( $situation['cancelledProcess'] ) )
            return self::result( self::OUTCOME_CANCEL );

        // Revealing is never held. D:add-workflow-content-change-gates/4
        if ( ( $situation['operation'] ?? '' ) === 'hide' && !empty( $situation['nodeHidden'] ) )
            return self::result( self::OUTCOME_ACCEPT );

        if ( $instance === null )
        {
            if ( empty( $situation['bound'] ) )
                return self::result( self::OUTCOME_ACCEPT );
            if ( !empty( $situation['otherRunning'] ) )
                return self::result( self::OUTCOME_CANCEL, 'already_held' );
            return self::result( self::OUTCOME_START );
        }

        $status = (string)( $instance['status'] ?? '' );
        if ( $status === 'cancelled' )
            return self::result( self::OUTCOME_CANCEL );

        if ( $kind === 'closed' )
            return self::result( self::OUTCOME_CANCEL );

        if ( $kind === 'published' )
        {
            // The held operation must still make sense one cron interval later. D:add-workflow-content-change-gates/7
            return !empty( $situation['preconditionsHold'] )
                ? self::result( self::OUTCOME_ACCEPT )
                : self::result( self::OUTCOME_CANCEL, 'no_longer_applies' );
        }

        if ( $status === 'running' && in_array( $kind, array( 'draft', 'waiting', 'job' ), true ) )
            return self::result( self::OUTCOME_DEFER );

        return self::result( self::OUTCOME_CANCEL, 'unexpected_situation' );
    }

    /**
     * One request naming several objects: any cancel cancels it, else any defer defers, else accept.
     * D:add-workflow-content-change-gates/6
     *
     * @param string[] $outcomes final outcomes (accept, defer, cancel), one per object
     * @throws InvalidArgumentException for start or an unknown outcome, which the event must resolve first
     */
    public static function combine( array $outcomes ): string
    {
        $combined = self::OUTCOME_ACCEPT;
        foreach ( $outcomes as $outcome )
        {
            if ( !in_array( $outcome, array( self::OUTCOME_ACCEPT, self::OUTCOME_DEFER, self::OUTCOME_CANCEL ), true ) )
                throw new InvalidArgumentException( "Outcome '" . (string)( is_scalar( $outcome ) ? $outcome : gettype( $outcome ) ) . "' is not final" );
            if ( $outcome === self::OUTCOME_CANCEL )
                $combined = self::OUTCOME_CANCEL;
            elseif ( $outcome === self::OUTCOME_DEFER && $combined !== self::OUTCOME_CANCEL )
                $combined = self::OUTCOME_DEFER;
        }
        return $combined;
    }

    /**
     * Kernel result of a final outcome, as a name the event type maps to eZWorkflowType::STATUS_*.
     *
     * @return string accepted, deferred or cancelled
     * @throws InvalidArgumentException for start, which the event must resolve first
     */
    public static function statusName( string $outcome ): string
    {
        switch ( $outcome )
        {
            case self::OUTCOME_ACCEPT:
                return 'accepted';
            case self::OUTCOME_DEFER:
                return 'deferred';
            case self::OUTCOME_CANCEL:
                return 'cancelled';
        }
        throw new InvalidArgumentException( "Outcome '$outcome' is not final" );
    }

    private static function result( string $outcome, string $note = '' ): array
    {
        return array( 'outcome' => $outcome, 'note' => $note );
    }
}
