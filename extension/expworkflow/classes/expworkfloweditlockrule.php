<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Who may edit content while a workflow instance sits in a stage. Kernel-free; it only decides, it never grants
 * what the kernel or a role refused.
 */
class expWorkflowEditLockRule
{
    const VALUES = array( 'anyone', 'author', 'assignees', 'nobody' );

    /**
     * The valid `edit` value of a stage; `anyone` when the key is absent or not one of VALUES.
     * @param array $stage
     * @return string
     */
    public static function ruleOf( array $stage )
    {
        $value = $stage['edit'] ?? null;
        return is_string( $value ) && in_array( $value, self::VALUES, true ) ? $value : 'anyone';
    }

    /**
     * Whether the user may edit while the instance sits in this stage. Missing facts read as "no match".
     * @param array $stage
     * @param array $facts userId (int), authorId (int, 0 unknown), approvers (int[], read for `assignees` only)
     * @return bool
     */
    public static function allows( array $stage, array $facts ): bool
    {
        $userId = (int) ( $facts['userId'] ?? 0 );
        switch ( self::ruleOf( $stage ) )
        {
            case 'author':
                // An unknown author (0) refuses everybody.
                return $userId > 0 && $userId === (int) ( $facts['authorId'] ?? 0 );
            case 'assignees':
                $approvers = $facts['approvers'] ?? array();
                if ( !is_array( $approvers ) )
                    return false;
                foreach ( $approvers as $id )
                {
                    // Only whole numbers count; a malformed entry must not admit anybody.
                    if ( ( is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ) && (int) $id === $userId )
                        return $userId > 0;
                }
                return false;
            case 'nobody':
                return false;
            default:
                return true;
        }
    }

    /**
     * The people the `assignees` rule admits: the chosen reviewers if any, else the stage assignees with groups expanded.
     * @param array $stage
     * @param array $reviewers
     * @param callable $expand group ids => user ids
     * @return int[]
     */
    public static function approverSet( array $stage, array $reviewers, callable $expand ): array
    {
        return expWorkflowTaskLogic::approversFor( expWorkflowTaskLogic::assignees( $stage ), $reviewers, $expand );
    }
}
