<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The kernel-free rules of the Fire action in the inbox item: which transitions the item offers and which
 * posted Fire is taken. The engine still checks permission on fire; this only keeps a forged or stale request
 * from reaching it. D:add-workflow-runtime/9
 */
class expWorkflowInboxLogic
{
    const REASON_STALE = 'stale_item';
    const REASON_NOT_OFFERED = 'not_offered';
    const REASON_NO_TRANSITION = 'no_transition';

    /**
     * @param array[] $transitions availableTransitions() of the viewing user
     * @param string $itemStage the stage the item was made for
     * @param string $instanceStage the stage the instance is in now
     * @return array[] id, comment (none|optional|required), label, and votes/needed/ownVote for a vote transition; empty for an item of a stage left already
     */
    public static function offered( array $transitions, $itemStage, $instanceStage )
    {
        $out = array();
        if ( (string) $itemStage === '' || (string) $itemStage !== (string) $instanceStage )
            return $out;
        foreach ( $transitions as $t )
        {
            $id = (string) ( $t['id'] ?? '' );
            if ( $id === '' )
                continue;
            $mode = (string) ( $t['comment'] ?? 'none' );
            $row = array( 'id' => $id,
                          'comment' => in_array( $mode, array( 'optional', 'required' ), true ) ? $mode : 'none',
                          'label' => self::label( $t, $id ) );
            if ( isset( $t['needed'] ) )
                $row += array( 'votes' => (int) ( $t['votes'] ?? 0 ), 'needed' => (int) $t['needed'], 'ownVote' => !empty( $t['ownVote'] ) );
            $out[] = $row;
        }
        return $out;
    }

    /** The transition's `name`, then `label`, then its id. */
    public static function label( array $transition, $id )
    {
        foreach ( array( 'name', 'label' ) as $key )
        {
            if ( isset( $transition[$key] ) && is_string( $transition[$key] ) && $transition[$key] !== '' )
                return $transition[$key];
        }
        return (string) $id;
    }

    /**
     * @param string $transitionId posted TransitionID
     * @param string $comment posted Comment
     * @param array[] $offered result of offered()
     * @return array ok, transition, comment, reason
     */
    public static function accept( $transitionId, $comment, array $offered )
    {
        $transitionId = trim( (string) $transitionId );
        if ( $transitionId === '' )
            return array( 'ok' => false, 'transition' => '', 'comment' => '', 'reason' => self::REASON_NO_TRANSITION );
        foreach ( $offered as $o )
        {
            if ( $o['id'] === $transitionId )
                return array( 'ok' => true, 'transition' => $transitionId, 'comment' => $o['comment'] === 'none' ? '' : trim( (string) $comment ), 'reason' => '' );
        }
        return array( 'ok' => false, 'transition' => $transitionId, 'comment' => '', 'reason' => self::REASON_NOT_OFFERED );
    }
}
