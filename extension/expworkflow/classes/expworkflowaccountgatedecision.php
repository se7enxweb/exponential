<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Decision table of the account gate (user/register and user/activation), kernel-free, pure arrays.
 * The event type starts the bound workflow on outcome `start` and calls decide() again.
 * D:add-workflow-registration-approval/3
 */
class expWorkflowAccountGateDecision
{
    const TRIGGER_REGISTER = 'register';
    const TRIGGER_ACTIVATION = 'activation';

    const OUTCOME_ACCEPT = 'accept';
    const OUTCOME_START = 'start';
    const OUTCOME_DISABLE_AND_ACCEPT = 'disable_and_accept';
    const OUTCOME_REFUSE = 'refuse';

    const OUTCOMES = array(
        self::OUTCOME_ACCEPT, self::OUTCOME_START, self::OUTCOME_DISABLE_AND_ACCEPT, self::OUTCOME_REFUSE
    );

    /**
     * @param array $situation trigger (register|activation), enable (bool, activation only), bound (a registration
     *        rule matches), instance (null or status running|finished|cancelled and stageKind of the newest
     *        instance of `register` for the user), accountEnabled (bool)
     * @return array outcome (one of OUTCOMES) and note ('', awaits_approval, registration_refused, unexpected_situation)
     */
    public static function decide( array $situation ): array
    {
        $trigger = (string)( $situation['trigger'] ?? '' );
        $instance = $situation['instance'] ?? null;

        if ( $trigger !== self::TRIGGER_REGISTER && $trigger !== self::TRIGGER_ACTIVATION )
            return self::result( self::OUTCOME_REFUSE, 'unexpected_situation' );

        // Disabling is never refused. D:add-workflow-registration-approval/3
        if ( $trigger === self::TRIGGER_ACTIVATION && empty( $situation['enable'] ) )
            return self::result( self::OUTCOME_ACCEPT );

        // A refused registration stays refused even if a rule still matches: no second instance. D:add-workflow-registration-approval/3
        if ( is_array( $instance ) && ( $instance['status'] ?? '' ) === 'cancelled' )
            return self::result( self::OUTCOME_REFUSE, 'registration_refused' );

        if ( !is_array( $instance ) )
            return self::result( !empty( $situation['bound'] ) ? self::OUTCOME_START : self::OUTCOME_ACCEPT );

        if ( $trigger === self::TRIGGER_REGISTER )
        {
            return self::result( !empty( $situation['accountEnabled'] )
                ? self::OUTCOME_DISABLE_AND_ACCEPT : self::OUTCOME_ACCEPT );
        }

        switch ( (string)( $instance['stageKind'] ?? '' ) )
        {
            case 'published':
                return self::result( self::OUTCOME_ACCEPT );
            case 'closed':
                return self::result( self::OUTCOME_REFUSE, 'registration_refused' );
            case 'draft':
            case 'waiting':
            case 'job':
                return self::result( self::OUTCOME_REFUSE, 'awaits_approval' );
        }
        // Unknown kind never accepts. D:add-workflow-registration-approval/3
        return self::result( self::OUTCOME_REFUSE, 'unexpected_situation' );
    }

    /** @return string accepted for accept/disable_and_accept, cancelled for refuse */
    public static function statusName( string $outcome ): string
    {
        switch ( $outcome )
        {
            case self::OUTCOME_ACCEPT:
            case self::OUTCOME_DISABLE_AND_ACCEPT:
                return 'accepted';
            case self::OUTCOME_REFUSE:
                return 'cancelled';
        }
        throw new InvalidArgumentException( "No workflow status for outcome '$outcome'" );
    }

    private static function result( string $outcome, string $note = '' ): array
    {
        return array( 'outcome' => $outcome, 'note' => $note );
    }
}
