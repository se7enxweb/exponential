<?php
/**
 * File containing the expMemberEzjscoreCall class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The ezjscore/call policy of the role Member: limited to the server functions the front end of a site calls for a
 * signed-in member, never unlimited.
 *
 * ezjscore/call is in PolicyOmitList[]: a server function group without Functions[] in ezjscore.ini answers anyone.
 * A group with Functions[] asks for ezjscore/call with a FunctionList limitation that names it, and an unlimited
 * ezjscore/call policy passes every such check. The site packages gave Member exactly that, so every member, and
 * on a site with open registration every visitor who registers, passed the check of every gated group
 * (ezjsctemplate, ezajaxuploader, sqliimport, expai, expworkflow ...), which were meant for editors and
 * administrators.
 *
 * The role named Member gets ezjscore/call with FUNCTION_LIST instead: the star rating (ezstarrating_rate,
 * ezstarrating_user_has_rated) and the "load more" lists of explayouts (loadMore), the gated functions a site's
 * front end calls. Groups without Functions[] (ezjsc, ezautosave, usernotification ...) keep working, as they never
 * asked for the policy. Only an ezjscore/call policy of the role Member with no limitation at all is replaced; a
 * limited one, ezjscore/* or * / *, and every other role (Administrator, Editor, Anonymous, a site's own roles) are
 * left as they are.
 *
 * A new installation is checked after its site package's roles (ensure(), from the setup wizard and the kickstarter);
 * an installation that exists gets the change from the upgrade step 6.0.15-member-ezjscore-call-function-list.
 * plan() works on plain arrays, so it is tested without a database.
 *
 * @since 6.0.15
 * @package kernel
 */
class expMemberEzjscoreCall
{
    /** The role the site packages give the accounts below Members */
    const ROLE_NAME = 'Member';

    /** The ezjscore.ini [ezjscServer] FunctionList[] entries a member needs on the front end */
    const FUNCTION_LIST = array( 'ezstarrating_rate', 'ezstarrating_user_has_rated', 'loadMore' );

    /**
     * The role's policies as plain arrays.
     *
     * @param eZRole $role
     * @return array each: id, module, function, limitations (identifier => string[] values)
     */
    public static function policiesOf( $role )
    {
        $policies = array();
        foreach ( $role->policyList() as $policy )
        {
            $limitations = array();
            foreach ( $policy->limitationList( false ) as $limitation )
            {
                $values = array();
                foreach ( $limitation->attribute( 'values' ) as $value )
                    $values[] = (string)$value->attribute( 'value' );
                $limitations[(string)$limitation->attribute( 'identifier' )] = $values;
            }
            $policies[] = array( 'id' => (int)$policy->attribute( 'id' ),
                                 'module' => (string)$policy->attribute( 'module_name' ),
                                 'function' => (string)$policy->attribute( 'function_name' ),
                                 'limitations' => $limitations );
        }
        return $policies;
    }

    /**
     * What has to change: the unlimited ezjscore/call policies to remove, and whether the limited one has to be added
     * (not when a policy limited to FunctionList alone already names every entry of FUNCTION_LIST).
     *
     * @param array $policies as policiesOf() gives them
     * @return array remove (policy ids), add (bool); both empty/false when nothing is to change
     */
    public static function plan( array $policies )
    {
        $remove = array();
        $limited = false;
        foreach ( $policies as $policy )
        {
            if ( $policy['module'] !== 'ezjscore' || $policy['function'] !== 'call' )
                continue;
            if ( !$policy['limitations'] )
            {
                $remove[] = (int)$policy['id'];
                continue;
            }
            if ( array_keys( $policy['limitations'] ) === array( 'FunctionList' )
                 && !array_diff( self::FUNCTION_LIST, $policy['limitations']['FunctionList'] ) )
                $limited = true;
        }
        return array( 'remove' => $remove, 'add' => $remove && !$limited );
    }

    /**
     * The plan as lines, for a dry run and a log.
     *
     * @param array $plan
     * @return string[]
     */
    public static function describe( array $plan )
    {
        if ( !$plan['remove'] )
            return array();
        $lines = array();
        if ( $plan['add'] )
            $lines[] = 'add ezjscore/call with FunctionList ' . implode( ', ', self::FUNCTION_LIST ) . ' to ' . self::ROLE_NAME;
        foreach ( $plan['remove'] as $id )
            $lines[] = 'remove the unlimited ezjscore/call policy ' . $id . ' of ' . self::ROLE_NAME;
        return $lines;
    }

    /**
     * Makes the change in one transaction and expires the role and user caches.
     *
     * @param eZRole $role
     * @param array $plan
     * @return string[] what was done
     */
    public static function apply( $role, array $plan )
    {
        if ( !$plan['remove'] )
            return array();
        $db = eZDB::instance();
        $db->begin();
        if ( $plan['add'] )
            $role->appendPolicy( 'ezjscore', 'call', array( 'FunctionList' => self::FUNCTION_LIST ) );
        foreach ( $plan['remove'] as $id )
        {
            $policy = eZPolicy::fetch( $id );
            if ( is_object( $policy ) && (int)$policy->attribute( 'role_id' ) === (int)$role->attribute( 'id' ) )
                $policy->removeThis();
        }
        $db->commit();
        eZRole::expireCache();
        eZUser::cleanupCache();
        $done = self::describe( $plan );
        eZDebug::writeNotice( implode( '; ', $done ), __METHOD__ );
        return $done;
    }

    /**
     * The setup step's guarantee: the role Member of a new installation has no unlimited ezjscore/call, whatever the
     * site package gave it.
     *
     * @return string what happened, for the setup log
     */
    public static function ensure()
    {
        $role = eZRole::fetchByName( self::ROLE_NAME );
        if ( !is_object( $role ) )
            return 'no role ' . self::ROLE_NAME . ', ezjscore/call not checked';
        $done = self::apply( $role, self::plan( self::policiesOf( $role ) ) );
        return $done ? implode( '; ', $done ) : 'the role ' . self::ROLE_NAME . ' has no unlimited ezjscore/call';
    }
}
