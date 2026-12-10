<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The kernel-free rules of the collaboration item per stage: who is assigned, which outcome a leaving stage
 * gets, which inbox state the item shows. D:add-workflow-runtime/9
 */
class expWorkflowTaskLogic
{
    const OUTCOME_APPROVED = 'approved';
    const OUTCOME_DENIED = 'denied';
    /** The instance was cancelled; the item shows as closed. */
    const OUTCOME_CANCELLED = 'cancelled';
    const STATE_CLOSED = 'closed';
    const STATE_WAITING = 'waiting';

    /** @return array{users: int[], groups: int[]} unique positive ids of the stage's `assignee` */
    public static function assignees( array $stage )
    {
        $out = array( 'users' => array(), 'groups' => array() );
        $assignee = $stage['assignee'] ?? null;
        if ( !is_array( $assignee ) )
            return $out;
        foreach ( array( 'users', 'groups' ) as $key )
        {
            $list = $assignee[$key] ?? array();
            foreach ( is_array( $list ) ? $list : array( $list ) as $id )
            {
                if ( is_numeric( $id ) && (int) $id > 0 && !in_array( (int) $id, $out[$key], true ) )
                    $out[$key][] = (int) $id;
            }
        }
        return $out;
    }

    /**
     * The approvers of the item: chosen reviewers replace the assignee for this instance (groups not expanded),
     * else the assignee users plus the expanded groups. D:add-workflow-review-options/5
     *
     * @param callable $expand group ids to user ids
     * @return int[]
     */
    public static function approversFor( array $assignees, array $reviewers, $expand )
    {
        $chosen = array();
        foreach ( $reviewers as $id )
        {
            if ( is_numeric( $id ) && (int) $id > 0 && !in_array( (int) $id, $chosen, true ) )
                $chosen[] = (int) $id;
        }
        if ( $chosen )
            return $chosen;
        return array_values( array_unique( array_merge( $assignees['users'], call_user_func( $expand, $assignees['groups'] ) ) ) );
    }

    /** @return bool a stage gets a task only with at least one assignee user or group */
    public static function hasTask( array $stage )
    {
        $a = self::assignees( $stage );
        return $a['users'] || $a['groups'];
    }

    /** `denied` when the target stage is of kind draft (send-back), else `approved`. */
    public static function outcome( expWorkflowDefinition $definition, $targetStageId )
    {
        $stage = $definition->stage( $targetStageId );
        return is_array( $stage ) && ( $stage['kind'] ?? '' ) === 'draft' ? self::OUTCOME_DENIED : self::OUTCOME_APPROVED;
    }

    /**
     * @param string $outcome data_text1 of the item
     * @param string $itemStage the stage the item was made for
     * @param string $currentStage the instance's stage now
     * @return string waiting, approved, denied or closed
     */
    public static function inboxState( $outcome, $itemStage, $currentStage )
    {
        if ( $outcome === self::OUTCOME_CANCELLED )
            return self::STATE_CLOSED;
        if ( $outcome === self::OUTCOME_APPROVED || $outcome === self::OUTCOME_DENIED )
            return $outcome;
        // An item whose stage was left without an outcome (closed by hand) is no longer waiting for anyone.
        return $itemStage === $currentStage ? self::STATE_WAITING : self::OUTCOME_APPROVED;
    }

    /**
     * The title of a task in the inbox: the content name and the name of the stage, separated by an en dash.
     * An empty part is left out together with its separator.
     */
    public static function title( $contentName, $stageName, $operationText = '' )
    {
        $parts = array_filter( array( trim( (string) $contentName ), trim( (string) $stageName ), trim( (string) $operationText ) ), 'strlen' );
        return implode( " \xE2\x80\x93 ", $parts );
    }

    /**
     * What a change gate holds, as a sentence; empty for publishing. D:add-workflow-content-change-gates/9
     *
     * @param string $operation publish, delete, move, hide, removelocation or register
     * @param array $args operationArgs of the instance
     * @param callable|null $nodeName callable( int nodeId ): string, the name of a node; null or '' leaves the id out
     */
    public static function operationText( $operation, array $args, $nodeName = null )
    {
        $name = static function ( $id ) use ( $nodeName )
        {
            $id = (int) $id;
            $n = $id > 0 && $nodeName !== null ? trim( (string) call_user_func( $nodeName, $id ) ) : '';
            return $n !== '' ? $n : '#' . $id;
        };
        switch ( (string) $operation )
        {
            case 'delete':
                return ( $args['move_to_trash'] ?? 1 ) ? ezpI18n::tr( 'extension/expworkflow', 'Deletion (to trash) waits for approval' )
                                                       : ezpI18n::tr( 'extension/expworkflow', 'Deletion waits for approval' );
            case 'move':
                return ezpI18n::tr( 'extension/expworkflow', 'Move to %parent waits for approval', null, array( '%parent' => $name( $args['new_parent_node_id'] ?? 0 ) ) );
            case 'hide':
                return ezpI18n::tr( 'extension/expworkflow', 'Hiding waits for approval' );
            case 'removelocation':
                $list = (array) ( $args['node_list'] ?? array() );
                return ezpI18n::tr( 'extension/expworkflow', 'Removal of the location %location waits for approval', null, array( '%location' => $name( reset( $list ) ) ) );
            case 'register':
                // D:add-workflow-registration-approval/6
                return ezpI18n::tr( 'extension/expworkflow', 'Account approval' );
        }
        return '';
    }
}
