<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Permission decision for firing a transition and starting a workflow (kernel-free, pure arrays).
 * Takes the result of eZUser::hasAccessTo(); the same function decides what is offered and what is
 * accepted on fire. D:add-workflow-runtime/6
 */
class expWorkflowPermission
{
    /**
     * @param array $access hasAccessTo( 'expworkflow', 'transition' ) result
     * @param array $facts workflow, transition (id), class, section, paths (node path strings); userId and reviewers
     *                     (user ids chosen for the stage; empty or missing means no restriction, D:add-workflow-review-options/5)
     * @param array $transition the transition definition; 'roles' is a list of role ids
     * @param array $userRoleIds role ids of the user
     */
    public static function canFire( array $access, array $facts, array $transition, array $userRoleIds ): bool
    {
        $facts['key'] = ( $facts['workflow'] ?? '' ) . '/' . ( $facts['transition'] ?? '' );
        if ( !self::accessAllows( $access, $facts, true ) )
            return false;

        // Chosen reviewers only, on top of the access check. D:add-workflow-review-options/5
        $reviewers = array_map( 'intval', (array) ( $facts['reviewers'] ?? array() ) );
        if ( count( $reviewers ) > 0 && !in_array( (int) ( $facts['userId'] ?? 0 ), $reviewers, true ) )
            return false;

        $roles = $transition['roles'] ?? array();
        if ( !is_array( $roles ) || count( $roles ) === 0 )
            return true;
        return count( array_intersect( array_map( 'strval', $userRoleIds ), array_map( 'strval', $roles ) ) ) > 0;
    }

    /**
     * @param array $access hasAccessTo( 'expworkflow', 'start' ) result
     * @param array $facts workflow, class, section, paths
     */
    public static function canStart( array $access, array $facts ): bool
    {
        return self::accessAllows( $access, $facts, false );
    }

    /**
     * Policy expworkflow/cancel, or the author of the instance's version while it is unpublished; design alone does
     * not cancel. Object read access is checked by the caller. D:fix-workflow-security-hardening/4
     *
     * @param array $access hasAccessTo( 'expworkflow', 'cancel' ) result
     * @param array $facts workflow, class, section, paths
     * @param int $versionCreatorId creator_id of the instance's version
     */
    public static function canCancel( array $access, array $facts, int $userId, int $versionCreatorId, bool $versionPublished ): bool
    {
        if ( self::accessAllows( $access, $facts, false ) )
            return true;
        return $userId > 0 && $userId === $versionCreatorId && !$versionPublished;
    }

    private static function accessAllows( array $access, array $facts, bool $withTransition ): bool
    {
        switch ( $access['accessWord'] ?? '' )
        {
            case 'yes':
                return true;
            case 'limited':
                foreach ( (array) ( $access['policies'] ?? array() ) as $policy )
                {
                    if ( is_array( $policy ) && self::policyMatches( $policy, $facts, $withTransition ) )
                        return true;
                }
                return false;
            default:
                return false;
        }
    }

    private static function policyMatches( array $policy, array $facts, bool $withTransition ): bool
    {
        // User_Section / User_Subtree: the kernel adds them when the role assignment itself is limited.
        $scalars = array(
            'Workflow' => $facts['workflow'] ?? '',
            'Class' => $facts['class'] ?? '',
            'Section' => $facts['section'] ?? '',
            'User_Section' => $facts['section'] ?? '',
        );
        if ( $withTransition )
            $scalars['Transition'] = $facts['key'] ?? '';
        foreach ( $scalars as $name => $value )
        {
            if ( isset( $policy[$name] ) && !in_array( (string) $value, array_map( 'strval', (array) $policy[$name] ), true ) )
                return false;
        }
        foreach ( array( 'Subtree', 'User_Subtree' ) as $name )
        {
            if ( !isset( $policy[$name] ) )
                continue;
            $hit = false;
            foreach ( (array) ( $facts['paths'] ?? array() ) as $path )
            {
                foreach ( (array) $policy[$name] as $prefix )
                {
                    if ( $prefix !== '' && strpos( (string) $path, (string) $prefix ) === 0 )
                        $hit = true;
                }
            }
            if ( !$hit )
                return false;
        }
        return true;
    }
}
