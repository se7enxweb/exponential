<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Resolves recipient tokens (`author`, `owner`, `assignees`, `user:<id>`, `group:<id>`) into user ids.
 * parse() is kernel-free; resolve() reads the kernel. D:add-workflow-integrations/2
 */
class expWorkflowRecipients
{
    /** @return bool the token is one of the five recipient forms (a user/group id must be a positive integer) */
    public static function isKnownToken( $token )
    {
        return is_string( $token ) && self::classify( trim( $token ) ) !== null;
    }

    /**
     * @param array $tokens list of tokens; non-strings and unrecognised strings are reported as unknown
     * @return array{author: bool, owner: bool, assignees: bool, users: int[], groups: int[], unknown: array}
     */
    public static function parse( array $tokens )
    {
        $out = array( 'author' => false, 'owner' => false, 'assignees' => false, 'users' => array(), 'groups' => array(), 'unknown' => array() );
        foreach ( $tokens as $token )
        {
            $kind = is_string( $token ) ? self::classify( trim( $token ) ) : null;
            if ( $kind === null )
            {
                $out['unknown'][] = $token;
                continue;
            }
            if ( is_array( $kind ) )
            {
                $key = $kind[0] === 'user' ? 'users' : 'groups';
                if ( !in_array( $kind[1], $out[$key], true ) )
                    $out[$key][] = $kind[1];
            }
            else
                $out[$kind] = true;
        }
        return $out;
    }

    /** @return string|array|null 'author'/'owner'/'assignees', array( 'user'|'group', id ), or null */
    protected static function classify( $token )
    {
        if ( in_array( $token, array( 'author', 'owner', 'assignees' ), true ) )
            return $token;
        if ( preg_match( '/^(user|group):([1-9][0-9]*)\z/', $token, $m ) )
            return array( $m[1], (int) $m[2] );
        return null;
    }

    /**
     * Who may comment on a review: the author, the stage's assignees and the reviewers the author chose.
     * D:add-workflow-review-options/7
     * @param int[] $reviewers chosen reviewers
     * @return int[]
     */
    public static function participants( expWorkflowInstance $instance, array $stage, array $reviewers )
    {
        return array_values( array_unique( array_merge( self::resolve( $instance, $stage, array( 'author', 'assignees' ) )['users'], array_map( 'intval', $reviewers ) ) ) );
    }

    /**
     * @param expWorkflowInstance $instance
     * @param array $stage the current stage definition (its `assignee`)
     * @param array $tokens the `to` list
     * @return array{users: int[], unknown: array} each user once; groups expanded to the users below them
     */
    public static function resolve( expWorkflowInstance $instance, array $stage, array $tokens )
    {
        $parsed = self::parse( $tokens );
        $users = $parsed['users'];
        $groups = $parsed['groups'];
        $object = ( $parsed['author'] || $parsed['owner'] ) ? eZContentObject::fetch( (int) $instance->objectId ) : false;
        if ( $parsed['author'] && $object )
        {
            $version = $object->version( (int) $instance->version );
            if ( $version )
                $users[] = (int) $version->attribute( 'creator_id' );
        }
        if ( $parsed['owner'] && $object )
            $users[] = (int) $object->attribute( 'owner_id' );
        if ( $parsed['assignees'] )
        {
            $assignees = expWorkflowTaskLogic::assignees( $stage );
            $users = array_merge( $users, $assignees['users'] );
            $groups = array_merge( $groups, $assignees['groups'] );
        }
        if ( $groups )
        {
            eZCollaborationItemHandler::instantiate( 'expworkflow' ); // loads expWorkflowCollaborationHandler
            $users = array_merge( $users, expWorkflowCollaborationHandler::expandGroups( array_values( array_unique( $groups ) ) ) );
        }
        $users = array_values( array_unique( array_filter( array_map( 'intval', $users ), static function ( $id ) { return $id > 0 && ( !class_exists( 'eZUser', false ) || eZUser::fetch( $id ) ); } ) ) );
        return array( 'users' => $users, 'unknown' => $parsed['unknown'] );
    }
}
