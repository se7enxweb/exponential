<?php
/**
 * File containing the expGraphQLPublicKey class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The owner of the public read keys of the GraphQL API (exp:graphql:public-key; doc/eng-us/guides/api-keys.md).
 *
 * A public read key needs an owner whose roles give content/read and apikey/create with the Scope limitation
 * graphql:read, and nothing that writes. A fresh installation has no such user, and granting apikey/create to the
 * anonymous role would reach every visitor. This class makes one, once, and finds it again:
 *
 *  - the role "GraphQL public reader": content/read as the anonymous user of the siteaccesses reads it (the same
 *    policies with the same limitations: whoever has the key reads no more than a visitor who is not signed in),
 *    and apikey/create with the Scope limitation graphql:read. No user/login: the owner cannot sign in on any
 *    siteaccess;
 *  - the user group "GraphQL public readers" below the user root node (remote id GROUP_REMOTE_ID), hidden, with the
 *    role assigned;
 *  - the user graphql-public (remote id USER_REMOTE_ID) in that group, enabled (a disabled owner ends every key of
 *    it), with a random password that is never shown or kept.
 *
 * What exists is reused and not changed; a role that differs from what the command would make is reported, not
 * rewritten (an administrator may have narrowed it on purpose).
 */
class expGraphQLPublicKey
{
    const ROLE_NAME = 'GraphQL public reader';
    const GROUP_NAME = 'GraphQL public readers';
    const GROUP_REMOTE_ID = 'exp_graphql_public_readers';
    const USER_LOGIN = 'graphql-public';
    const USER_REMOTE_ID = 'exp_graphql_public_reader';
    const USER_EMAIL = 'graphql-public@example.invalid';

    /** The name of a key made without --name. */
    const DEFAULT_KEY_NAME = 'GraphQL public key';

    /** The limitations an assignment adds to the policies of its role, and the limitation a policy names instead. */
    const ASSIGNMENT_LIMITATIONS = array( 'User_Section' => 'Section', 'User_Subtree' => 'Subtree' );

    // ------------------------------------------------------------------------------------------------------------
    // What the role reads
    // ------------------------------------------------------------------------------------------------------------

    /**
     * The content/read policies that mirror an access result of eZUser::hasAccessTo( 'content', 'read' ): one
     * limitation set per policy (an empty set: no limitation). The limitation an assignment adds (User_Section,
     * User_Subtree) becomes the limitation of the same name on the policy; a section both on the policy and on the
     * assignment becomes the sections both allow.
     *
     * @param array $access
     * @return array[] limitation sets (identifier => string[] values), in a stable order
     * @throws InvalidArgumentException the access reads nothing, or cannot be written as policies of one role
     */
    public static function readPoliciesOf( array $access )
    {
        $word = isset( $access['accessWord'] ) ? (string)$access['accessWord'] : 'no';
        if ( $word === 'yes' )
            return array( array() );
        if ( $word !== 'limited' || empty( $access['policies'] ) )
            throw new InvalidArgumentException( 'the anonymous user reads no content: a public key would read more than any visitor' );
        $out = array();
        foreach ( (array)$access['policies'] as $limitations )
        {
            $set = array();
            foreach ( (array)$limitations as $identifier => $values )
            {
                $identifier = (string)$identifier;
                if ( $identifier === '*' )
                    continue;
                $values = array_map( 'strval', (array)$values );
                if ( isset( self::ASSIGNMENT_LIMITATIONS[$identifier] ) )
                    $identifier = self::ASSIGNMENT_LIMITATIONS[$identifier];
                if ( isset( $set[$identifier] ) )
                {
                    if ( $identifier !== 'Section' )
                        throw new InvalidArgumentException( "the anonymous user reads by a role assigned with a $identifier limitation to a policy "
                                                            . "that has one too: that cannot be written as one policy; give the role its policies by hand" );
                    $values = array_values( array_intersect( $set[$identifier], $values ) );
                    if ( !$values )
                        continue 2; // a policy and an assignment that allow no section in common read nothing
                }
                $set[$identifier] = $values;
            }
            $out[] = self::normalise( $set );
        }
        if ( !$out )
            throw new InvalidArgumentException( 'the anonymous user reads no content: a public key would read more than any visitor' );
        return self::sortSets( $out );
    }

    /**
     * The anonymous user of a siteaccess: site.ini [UserSettings] AnonymousUserID as that siteaccess sets it.
     *
     * @param string $siteAccess
     * @return int
     */
    public static function anonymousUserID( $siteAccess )
    {
        $id = class_exists( 'expIniEditor' ) ? expIniEditor::effectiveValue( 'site.ini', 'UserSettings', 'AnonymousUserID', (string)$siteAccess ) : null;
        if ( !is_numeric( $id ) || (int)$id <= 0 )
            $id = eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' );
        return (int)$id;
    }

    /**
     * The content/read policies of the role: what the anonymous users of the siteaccesses read.
     *
     * @param string[] $siteAccesses
     * @param callable|null $anonymousOf function( $siteAccess ) returning the user id (default: anonymousUserID())
     * @return array[] limitation sets
     * @throws InvalidArgumentException no siteaccess, an anonymous user that does not exist or reads nothing, or two
     *         siteaccesses whose anonymous users read different content
     */
    public static function readPolicies( array $siteAccesses, $anonymousOf = null )
    {
        if ( !$siteAccesses )
            throw new InvalidArgumentException( 'a public key names at least one siteaccess' );
        $anonymousOf = $anonymousOf ?: array( __CLASS__, 'anonymousUserID' );
        $result = null;
        $first = null;
        foreach ( $siteAccesses as $siteAccess )
        {
            $id = (int)call_user_func( $anonymousOf, $siteAccess );
            $user = $id > 0 ? eZUser::fetch( $id ) : null;
            if ( !$user instanceof eZUser )
                throw new InvalidArgumentException( "the anonymous user of the siteaccess $siteAccess (site.ini [UserSettings] AnonymousUserID=$id) does not exist" );
            $sets = self::readPoliciesOf( $user->hasAccessTo( 'content', 'read' ) );
            if ( $result === null )
            {
                $result = $sets;
                $first = $siteAccess;
            }
            else if ( $sets !== $result )
                throw new InvalidArgumentException( "the anonymous users of the siteaccesses $first and $siteAccess read different content: make the key for one of them" );
        }
        return $result;
    }

    /**
     * Every policy the role has to have: the content/read policies and apikey/create with Scope graphql:read.
     *
     * @param array[] $readPolicies of readPolicies()
     * @return array[] module, function, limitations
     */
    public static function rolePolicies( array $readPolicies )
    {
        $out = array();
        foreach ( $readPolicies as $set )
            $out[] = array( 'module' => 'content', 'function' => 'read', 'limitations' => self::normalise( $set ) );
        $out[] = array( 'module' => 'apikey', 'function' => 'create', 'limitations' => array( 'Scope' => array( expApiKey::PUBLIC_SCOPE ) ) );
        return self::sortPolicies( $out );
    }

    // ------------------------------------------------------------------------------------------------------------
    // What exists
    // ------------------------------------------------------------------------------------------------------------

    /**
     * The role, the group and the user as they are now.
     *
     * @return array role (eZRole|null), group (eZContentObject|null), user (eZUser|null), assigned (the role is assigned
     *               to the group), problem ('' or why what exists cannot be used)
     */
    public static function state()
    {
        $role = eZRole::fetchByName( self::ROLE_NAME );
        $group = eZContentObject::fetchByRemoteID( self::GROUP_REMOTE_ID );
        $user = eZUser::fetchByName( self::USER_LOGIN );
        $state = array( 'role' => $role instanceof eZRole ? $role : null, 'group' => $group instanceof eZContentObject ? $group : null,
                        'user' => $user instanceof eZUser ? $user : null, 'assigned' => false, 'problem' => '' );
        if ( $state['role'] && $state['group'] )
        {
            foreach ( (array)$state['role']->fetchUserID() as $row )
            {
                if ( (int)$row['contentobject_id'] === (int)$state['group']->attribute( 'id' ) )
                    $state['assigned'] = true;
            }
        }
        if ( $state['user'] )
        {
            $object = $state['user']->contentObject();
            $parents = array();
            if ( $object instanceof eZContentObject )
            {
                foreach ( (array)$object->assignedNodes() as $node )
                    $parents[] = (int)$node->attribute( 'parent_node_id' );
            }
            $groupNode = $state['group'] ? (int)$state['group']->attribute( 'main_node_id' ) : 0;
            if ( !$object instanceof eZContentObject || (string)$object->attribute( 'remote_id' ) !== self::USER_REMOTE_ID
                 || !$groupNode || !in_array( $groupNode, $parents, true ) )
                $state['problem'] = 'a user with the login ' . self::USER_LOGIN . ' exists and was not made by this command (not in the group '
                                    . self::GROUP_NAME . '): rename it, or give a public key an owner by hand (exp:graphql:keys --create --public)';
        }
        return $state;
    }

    /**
     * What ensure() would do: one line per part, and the differences of a role that exists.
     *
     * @param array[] $readPolicies
     * @param array|null $state of state()
     * @return array steps (string[]: "make ..." or "reuse ..."), warnings (string[]), problem (string)
     */
    public static function plan( array $readPolicies, $state = null )
    {
        $state = $state ?: self::state();
        $steps = array();
        $warnings = array();
        if ( $state['role'] )
        {
            $steps[] = 'reuse the role "' . self::ROLE_NAME . '" (' . (int)$state['role']->attribute( 'id' ) . ')';
            if ( self::policiesOfRole( $state['role'] ) !== self::rolePolicies( $readPolicies ) )
                $warnings[] = 'the role "' . self::ROLE_NAME . '" has other policies than content/read as the anonymous user reads and '
                              . 'apikey/create with Scope ' . expApiKey::PUBLIC_SCOPE . '; it is left as it is';
        }
        else
            $steps[] = 'make the role "' . self::ROLE_NAME . '": ' . self::describe( self::rolePolicies( $readPolicies ) );
        $steps[] = $state['group'] ? 'reuse the user group "' . $state['group']->attribute( 'name' ) . '" (' . (int)$state['group']->attribute( 'id' ) . ')'
                                   : 'make the user group "' . self::GROUP_NAME . '" below the user root node, hidden';
        if ( !$state['assigned'] )
            $steps[] = 'assign the role to the group';
        $steps[] = $state['user'] ? 'reuse the user ' . self::USER_LOGIN . ' (' . (int)$state['user']->attribute( 'contentobject_id' ) . ')'
                                  : 'make the user ' . self::USER_LOGIN . ' in the group, with a random password nobody is shown';
        return array( 'steps' => $steps, 'warnings' => $warnings, 'problem' => (string)$state['problem'] );
    }

    /**
     * Makes what is missing of the role, the group, the assignment and the user, and returns the user.
     *
     * @param array[] $readPolicies
     * @return array user (eZUser), made (string[]: what was made)
     * @throws RuntimeException what exists cannot be used, or a part could not be made
     */
    public static function ensure( array $readPolicies )
    {
        $state = self::state();
        if ( $state['problem'] !== '' )
            throw new RuntimeException( $state['problem'] );
        $made = array();
        $role = $state['role'];
        if ( !$role )
        {
            $role = self::makeRole( $readPolicies );
            $made[] = 'the role "' . self::ROLE_NAME . '" (' . (int)$role->attribute( 'id' ) . ')';
        }
        $group = $state['group'];
        if ( !$group )
        {
            $group = self::makeGroup();
            $made[] = 'the user group "' . self::GROUP_NAME . '" (' . (int)$group->attribute( 'id' ) . ')';
        }
        if ( !$state['assigned'] )
        {
            $role->assignToUser( (int)$group->attribute( 'id' ) );
            $made[] = 'the assignment of the role to the group';
        }
        $user = $state['user'];
        if ( !$user )
        {
            $user = self::makeUser( $group );
            $made[] = 'the user ' . self::USER_LOGIN . ' (' . (int)$user->attribute( 'contentobject_id' ) . ')';
        }
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( (int)$user->attribute( 'contentobject_id' ) );
        // the user as it is now: the access it had before the assignment is remembered on the object
        $user = eZUser::fetch( (int)$user->attribute( 'contentobject_id' ) );
        return array( 'user' => $user, 'made' => $made );
    }

    /**
     * Why the user cannot own a public key for these siteaccesses ('' when it can): the scope its policies allow
     * (expApiKey::scopesForUser()), and expApiKey::publicProblem().
     *
     * @param eZUser $owner
     * @param string[] $siteAccesses
     * @return string
     */
    public static function ownerProblem( eZUser $owner, array $siteAccesses )
    {
        if ( !in_array( expApiKey::PUBLIC_SCOPE, expApiKey::scopesForUser( $owner ), true ) )
            return 'the user ' . $owner->attribute( 'login' ) . ' may not have a key with ' . expApiKey::PUBLIC_SCOPE
                   . ' (content/read, and apikey/create with the Scope limitation ' . expApiKey::PUBLIC_SCOPE . ')';
        return expApiKey::publicProblem( array( expApiKey::PUBLIC_SCOPE ), $siteAccesses, $owner );
    }

    /**
     * The active public key of the user for exactly these siteaccesses, if there is one.
     *
     * @param eZUser $owner
     * @param string[] $siteAccesses
     * @return expApiKey|null
     */
    public static function existingKey( eZUser $owner, array $siteAccesses )
    {
        $wanted = array_values( array_unique( $siteAccesses ) );
        sort( $wanted );
        foreach ( expApiKey::fetchListForUser( (int)$owner->attribute( 'contentobject_id' ) ) as $key )
        {
            $has = $key->siteAccessList();
            sort( $has );
            if ( $key->isPublic() && $key->isActive() && $has === $wanted )
                return $key;
        }
        return null;
    }

    /**
     * The public read keys of the installation, of any owner (expGraphQLSetup::keys() that are public).
     *
     * @param int $limit
     * @return array[]
     */
    public static function publicKeys( $limit = 1000 )
    {
        return array_values( array_filter( expGraphQLSetup::keys( $limit ), function ( $key ) { return !empty( $key['public'] ); } ) );
    }

    // ------------------------------------------------------------------------------------------------------------
    // Making the parts
    // ------------------------------------------------------------------------------------------------------------

    /**
     * @param array[] $readPolicies
     * @return eZRole
     */
    protected static function makeRole( array $readPolicies )
    {
        $role = eZRole::create( self::ROLE_NAME );
        $role->store();
        foreach ( self::rolePolicies( $readPolicies ) as $policy )
            $role->appendPolicy( $policy['module'], $policy['function'], $policy['limitations'] );
        $role = eZRole::fetch( (int)$role->attribute( 'id' ) );
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'access.role.create', array( 'object' => expAuditHook::role( $role ),
                                                             'after' => array( 'name' => self::ROLE_NAME, 'policies' => expAuditHook::policies( $role ),
                                                                               'by' => 'console' ) ) );
        return $role;
    }

    /**
     * @return eZContentObject the group, published below the user root node and hidden
     */
    protected static function makeGroup()
    {
        $parentID = (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'UserRootNode' );
        $parent = $parentID > 0 ? eZContentObjectTreeNode::fetch( $parentID ) : null;
        $class = eZContentClass::fetch( (int)eZINI::instance()->variable( 'UserSettings', 'UserGroupClassID' ) );
        if ( !$parent instanceof eZContentObjectTreeNode || !$class instanceof eZContentClass )
            throw new RuntimeException( 'no user root node (content.ini [NodeSettings] UserRootNode) or user group class (site.ini [UserSettings] UserGroupClassID)' );
        $attributes = self::attributesOf( $class, array( 'name' => self::GROUP_NAME,
                                                         'description' => 'The owner of the public read keys of the GraphQL API (exp:graphql:public-key). No sign in.' ) );
        $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => (int)$parent->attribute( 'node_id' ),
                                                                     'class_identifier' => $class->attribute( 'identifier' ),
                                                                     'creator_id' => (int)eZUser::currentUserID(),
                                                                     'remote_id' => self::GROUP_REMOTE_ID,
                                                                     'attributes' => $attributes ) );
        $node = $object instanceof eZContentObject ? $object->mainNode() : null;
        if ( !$node instanceof eZContentObjectTreeNode )
            throw new RuntimeException( 'the user group ' . self::GROUP_NAME . ' could not be made' );
        eZContentObjectTreeNode::hideSubTree( $node );
        eZContentObject::clearCache();
        return eZContentObject::fetch( (int)$object->attribute( 'id' ) );
    }

    /**
     * @param eZContentObject $group
     * @return eZUser enabled, with a random password that is not kept
     */
    protected static function makeUser( eZContentObject $group )
    {
        $class = eZContentClass::fetch( (int)eZINI::instance()->variable( 'UserSettings', 'UserClassID' ) );
        if ( !$class instanceof eZContentClass )
            throw new RuntimeException( 'no user class (site.ini [UserSettings] UserClassID)' );
        $password = expApiKey::randomString( 40, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789' );
        $hashType = eZUser::hashType();
        $account = self::USER_LOGIN . '|' . self::USER_EMAIL . '|' . eZUser::createHash( self::USER_LOGIN, $password, eZUser::site(), $hashType )
                   . '|' . eZUser::passwordHashTypeName( $hashType ) . '|1';
        $password = null;
        $attributes = self::attributesOf( $class, array( 'first_name' => 'GraphQL', 'last_name' => 'public reader', 'user_account' => $account ) );
        if ( !isset( $attributes['user_account'] ) )
            throw new RuntimeException( 'the user class has no attribute user_account' );
        $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => (int)$group->attribute( 'main_node_id' ),
                                                                     'class_identifier' => $class->attribute( 'identifier' ),
                                                                     'creator_id' => (int)eZUser::currentUserID(),
                                                                     'remote_id' => self::USER_REMOTE_ID,
                                                                     'attributes' => $attributes ) );
        $user = $object instanceof eZContentObject ? eZUser::fetch( (int)$object->attribute( 'id' ) ) : null;
        if ( !$user instanceof eZUser )
            throw new RuntimeException( 'the user ' . self::USER_LOGIN . ' could not be made' );
        return $user;
    }

    /**
     * @param eZContentClass $class
     * @param array $wanted identifier => value
     * @return array the values of the attributes the class has
     */
    protected static function attributesOf( eZContentClass $class, array $wanted )
    {
        $out = array();
        foreach ( $class->fetchAttributes() as $attribute )
        {
            $identifier = (string)$attribute->attribute( 'identifier' );
            if ( isset( $wanted[$identifier] ) )
                $out[$identifier] = $wanted[$identifier];
        }
        return $out;
    }

    // ------------------------------------------------------------------------------------------------------------
    // Comparing policies
    // ------------------------------------------------------------------------------------------------------------

    /**
     * @param eZRole $role
     * @return array[] its policies as rolePolicies() writes them
     */
    public static function policiesOfRole( eZRole $role )
    {
        $out = array();
        foreach ( (array)$role->policyList() as $policy )
        {
            $limitations = array();
            foreach ( (array)$policy->limitationList() as $limitation )
                $limitations[(string)$limitation->attribute( 'identifier' )] = array_map( 'strval', (array)$limitation->attribute( 'values_as_array' ) );
            $out[] = array( 'module' => (string)$policy->attribute( 'module_name' ), 'function' => (string)$policy->attribute( 'function_name' ),
                            'limitations' => self::normalise( $limitations ) );
        }
        return self::sortPolicies( $out );
    }

    /**
     * @param array[] $policies
     * @return string content/read (Section 1,6), apikey/create (Scope graphql:read)
     */
    public static function describe( array $policies )
    {
        $parts = array();
        foreach ( $policies as $policy )
        {
            $limits = array();
            foreach ( $policy['limitations'] as $identifier => $values )
                $limits[] = $identifier . ' ' . implode( ',', $values );
            $parts[] = $policy['module'] . '/' . $policy['function'] . ( $limits ? ' (' . implode( '; ', $limits ) . ')' : '' );
        }
        return implode( ', ', $parts );
    }

    private static function normalise( array $set )
    {
        foreach ( $set as $identifier => $values )
        {
            $values = array_values( array_unique( array_map( 'strval', (array)$values ) ) );
            sort( $values, SORT_STRING );
            $set[$identifier] = $values;
        }
        ksort( $set, SORT_STRING );
        return $set;
    }

    private static function sortSets( array $sets )
    {
        $keyed = array();
        foreach ( $sets as $set )
            $keyed[json_encode( $set )] = $set;
        ksort( $keyed, SORT_STRING );
        return array_values( $keyed );
    }

    private static function sortPolicies( array $policies )
    {
        $keyed = array();
        foreach ( $policies as $policy )
            $keyed[json_encode( $policy )] = $policy;
        ksort( $keyed, SORT_STRING );
        return array_values( $keyed );
    }
}

?>
