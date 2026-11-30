<?php
/**
 * File containing the eZRole class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*! \defgroup eZRole Role based permission system */

/*!
  \class eZRole ezrole.php
  \ingroup eZRole
  \brief A container for policies in the permission system

  It consists merely of a name() and has a DB id() and a version() number.
  The actual permissions are stored in policies and policy values
  which can be fetched with the method policyList().

  To fetch permission access array you can use accessArrayByUserID() and accessArray().

  There are multiple ways to fetch a role,
  directly from an id() with fetch(), by a role name() with fetchByName(),
  by a given user with fetchByUser() or the whole list with fetchList() and fetchByOffset().

  Creating roles is done with create(), after which new policies can be added
  using appendPolicy().

  Remove roles with remove() and its policies with removePolicies().

*/
class eZRole extends eZPersistentObject
{
    public function __construct( $row = array() )
    {
        parent::__construct( $row );
        $this->PolicyArray = 0;
        $this->LimitIdentifier = false;
        $this->LimitValue = false;
        if ( isset( $row['limit_identifier'] ) )
            $this->LimitIdentifier = $row['limit_identifier'];
        if ( isset( $row['limit_value'] ) )
            $this->LimitValue = $row['limit_value'];
        if ( isset( $row['user_role_id'] ) )
            $this->UserRoleID = $row['user_role_id'];
    }

    static function definition()
    {
        static $definition = array( "fields" => array( "id" => array( 'name' => 'ID',
                                                        'datatype' => 'integer',
                                                        'default' => 0,
                                                        'required' => true ),
                                         "version" => array( 'name' => "Version",
                                                             'datatype' => 'integer',
                                                             'default' => 0,
                                                             'required' => true ),
                                         "name" => array( 'name' => "Name",
                                                          'datatype' => 'string',
                                                          'default' => '',
                                                          'required' => true ),
                                         "is_new" => array( 'name' => "IsNew",
                                                            'datatype' => 'integer',
                                                            'default' => '0',
                                                            'required' => false ) ),
                      "function_attributes" => array( "policies" => "policyList",
                                                      'limit_identifier' => 'limitIdentifier',
                                                      'limit_value' => 'limitValue',
                                                      'user_role_id' => 'userRoleID' ),
                      "keys" => array( "id" ),
                      "increment_key" => "id",
                      "sort" => array( "id" => "asc" ),
                      "class_name" => "eZRole",
                      "name" => "ezrole" );
        return $definition;
    }

    /*!
     Returns the limit identifier if it is set.
     \note This will only be available when fetching roles for a specific user
     \sa limitValue
    */
    function limitIdentifier()
    {
        return $this->LimitIdentifier;
    }

    /*!
     Returns the limit value if it is set.
     \note This will only be available when fetching roles for a specific user
     \sa limitIdentifier
    */
    function limitValue()
    {
        return $this->LimitValue;
    }

    /*!
     Returns the user role ID if it is set.
    \note This will only be available when fetching roles for a specific user
    \sa userRoleID
    */
    function userRoleID()
    {
        return $this->UserRoleID;
    }

    /*!
     Copies this role, stores it and returns it.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function copy()
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {

            $newRole = eZRole::createNew();
            $this->copyPolicies( $newRole->attribute( 'id' ) );
            $newRole->setAttribute( 'name', ezpI18n::tr( 'kernel/role/edit', 'Copy of %rolename', null,
                                                    array( '%rolename' => $this->attribute( 'name' ) ) ) );
            $newRole->store();
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        // Audit (doc/eng-us/bc/6.0/audit.md, access.role.copy)
        if ( class_exists( 'expAuditHook' ) )
        {
            $role = $this;
            expAuditHook::emit( 'access.role.copy', function () use ( $role, $newRole ) {
                return array( 'object' => expAuditHook::role( $role ), 'target' => expAuditHook::role( $newRole ),
                              'after' => array( 'name' => (string)$newRole->attribute( 'name' ) ) );
            } );
        }
        return $newRole;
    }

    /*!
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function createTemporaryVersion()
    {
        $db = eZDB::instance();

        // MongoDB: eZPersistentObject::fetchObject uses fetchObjectList which may fail to match
        // the integer version field, causing this method to be called on every page load and
        // duplicating policies. Use a direct aggregate query instead to detect an existing draft.
        if ( $db->databaseName() === 'mongo' )
        {
            $originalID = (int) $this->attribute( 'id' );
            $existingDrafts = $db->aggregate( 'ezrole', [
                [ '$match' => [ 'version' => $originalID ] ],
                [ '$sort'  => [ 'id' => 1 ] ],
                [ '$limit' => 1 ],
            ] );
            if ( !empty( $existingDrafts ) )
            {
                return new eZRole( $existingDrafts[0] );
            }
        }

        $db->begin();
        try
        {

            $newRole = eZRole::createNew();
            $this->copyPolicies( $newRole->attribute( 'id' ) );
            $newRole->setAttribute( 'name', $this->attribute( 'name' ) );
            $newRole->setAttribute( 'version', $this->attribute( 'id' ) );
            $newRole->store();

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        return $newRole;
    }

    /*!
     \static
     Creates a new role with the name 'New role', stores it and returns it.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function createNew()
    {
        $role = new eZRole( array( 'name' => ezpI18n::tr( 'kernel/role/edit', 'New role' ),
                                   'is_new' => 1 ) );
        $role->store();
        return $role;
    }

    /*!
     \static
     Creates a new role with the name \a $roleName and version \a $version and returns it.
     \note The role is not stored.
    */
    static function create( $roleName, $version = 0 )
    {
        $row = array( 'id' => null,
                      'name' => $roleName,
                      'version' => 0 );
        $role = new eZRole( $row );
        return $role;
    }

    /*!
     Appends a new policy to the current role and returns it.
     \note The policy and it's limitation values will be stored to the database before returning.
     \param $module Which module to give access to or \c true to give access to all modules.
     \param $function Which function to give access to or \c true to give access to all functions.
     \param $limitations An associative array with limitations and their values, use an empty array for no limitations.

     \code
     // Access to content/read
     $policy1 = $role->appendPolicy( 'content', 'read' );
     // Access to content/read in section 1
     $policy2 = $role->appendPolicy( 'content', 'read', array( 'Section' => 1 ) );
     // Access to content/read for class 2 and 5
     $policy3 = $role->appendPolicy( 'content', 'read', array( 'Class' => array( 2, 5 ) ) );
     \endcode

     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function appendPolicy( $module, $function, $limitations = array() )
    {
        $policy = eZPolicy::create( $this->ID, $module, $function );
        // MongoDB: null default for original_id gets excluded from the stored document,
        // making policyList()'s {original_id:0} query miss these policies. Always set 0.
        $policy->setAttribute( 'original_id', 0 );

        $db = eZDB::instance();
        $db->begin();
        try
        {
            $policy->store();
            if ( count( $limitations ) > 0 )
            {
                foreach ( $limitations as $limitationIdentifier => $limitationValues )
                {
                    if ( !is_array( $limitationValues ) )
                        $limitationValues = array( $limitationValues );
                    $policy->appendLimitation( $limitationIdentifier, $limitationValues );
                }
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        if ( isset( $this->Policies ) )
        {
            $this->Policies[] = $policy;
        }
        // Audit (doc/eng-us/bc/6.0/audit.md, access.policy.add): a policy added to a role in use (not to the temporary
        // version role/edit works on: that edit is recorded as access.role.change)
        if ( class_exists( 'expAuditHook' ) && (int)$this->attribute( 'version' ) === 0 )
        {
            $role = $this;
            expAuditHook::emit( 'access.policy.add', function () use ( $role, $policy ) {
                return array( 'object' => array( 'type' => 'policy', 'id' => (int)$policy->attribute( 'id' ) ),
                              'target' => expAuditHook::role( $role ), 'after' => expAuditHook::policy( $policy ) );
            } );
        }
        return $policy;
    }

    /*!
     Copies all policies for this role and assigns them to the role identified by ID \a $roleID.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function copyPolicies( $roleID )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {
            foreach ( $this->attribute( 'policies' ) as $policy )
            {
                $policy->copy( $roleID );
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /*!
     Checks for the existence of the policy object(s) by specified \a $moduleName and/or \a $functionName.
     Removes all policies for module \a $moduleName if \a $functionName is \c false.
     \param $moduleName Module name
     \param $functionName function name. Default is \c false.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function hasPolicy( $moduleName, $functionName = false )
    {
        $hasPolicy = false;
        $policyList = $this->policyList();
        if ( is_array( $policyList ) && count( $policyList ) > 0 )
        {
            $db = eZDB::instance();
            $db->begin();
            try
            {
                foreach( $policyList as $key => $policy )
                {
                    if ( is_object( $policy ) )
                    {
                        if ( $policy->attribute( 'module_name' ) == $moduleName )
                        {
                            if ( ( $functionName === false ) || ( $policy->attribute( 'function_name' ) == $functionName ) )
                            {
                                $hasPolicy = true;
                            }
                        }
                    }
                }
            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();
        }
        return $hasPolicy;
    }

    /*!
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
     */
    function revertFromTemporaryVersion()
    {
        $temporaryVersion = eZRole::fetch( 0, $this->attribute( 'id' ) );
        if ( $temporaryVersion === null )
            return 0;
        // the policies replaced by the edited ones: role/edit records the change as a whole (access.role.change)
        $role = $this;
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::muted( 'access.policy.remove', function () use ( $role ) { $role->removePolicies(); } );
        else
            $this->removePolicies();
        $this->setAttribute( 'name', $temporaryVersion->attribute( 'name') );
        $this->setAttribute( 'is_new', 0 );

        $db = eZDB::instance();
        $db->begin();
        try
        {
            $this->store();

            $query = "UPDATE  ezpolicy
                  SET role_id = " . $this->attribute( 'id' ) . "
                  WHERE role_id = " . $temporaryVersion->attribute( 'id' );
            if ( $db->databaseName() === 'mongo' )
            {
                $db->mongoUpdateMany( 'ezpolicy',
                    [ 'role_id' => (int)$temporaryVersion->attribute( 'id' ) ],
                    [ '$set' => [ 'role_id' => (int)$this->attribute( 'id' ) ] ]
                );
            }
            else
            {
                $db->query( $query );
            }
            $temporaryVersion->removePolicies( false );
            $temporaryVersion->remove();
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        // Expire role cache
        eZExpiryHandler::increment( 'user-info-cache-sequence' );
        $handler = eZExpiryHandler::instance();
        $handler->setTimestamp( 'user-info-cache', time() );
        $handler->setTimestamp( 'user-class-cache', time() );
        $handler->store();
        // The GraphQL answers kept per rights, and the rights the GraphQL early answer knows of credentials
        if ( class_exists( 'expGraphQLResponseCache' ) )
        {
            expGraphQLResponseCache::expireIfAvailable();
            expGraphQLResponseCache::forgetCredentialsIfAvailable();
        }
    }

    /*!
     \static
     Removes all temporary roles and roles without policies from the database.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function removeTemporary()
    {
        $temporaryRoles = eZRole::fetchList( true );

        $db = eZDB::instance();
        $db->begin();
        try
        {
            foreach ( $temporaryRoles as $role )
            {
                $role->removeThis();
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /*!
     \static
     \sa removeThis
    */
    static function removeRole( $roleID )
    {
        if ( !isset( $roleID ) )
        {
            return 0;
        }
        return eZRole::fetch( $roleID )->removeThis();
    }

    /*!
     Removes the role, it's policies and any assignments to users/groups.
     \param $roleID If this is \c false then the function is not static and the ID is fetched from \c $this.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function removeThis()
    {
        // Audit (doc/eng-us/bc/6.0/audit.md, access.role.remove): a role in use (not a temporary editing version), with
        // its policies and assignments; its policies are part of it, not removals of their own
        $auditData = null;
        if ( class_exists( 'expAuditHook' ) && (int)$this->attribute( 'version' ) === 0 && expAuditHook::on( 'access.role.remove' ) )
        {
            $assignments = array();
            foreach ( $this->auditAssignmentRows() as $row )
                $assignments[] = array( 'user' => (int)$row['user_id'], 'limitation' => $row['limit_identifier'] !== '' ? $row['limit_identifier'] . ':' . $row['limit_value'] : null );
            $auditData = array( 'object' => expAuditHook::role( $this ),
                                'before' => array( 'name' => (string)$this->attribute( 'name' ), 'policies' => expAuditHook::policies( $this ),
                                                   'assignments' => $assignments ) );
        }
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $policies = $this->attribute( 'policies' );
            $roleID = (int)$this->attribute( 'id' );
            $removePolicies = function () use ( $policies, $roleID ) {
                foreach ( $policies as $policy )
                {
                    $policy->removeThis();
                }
                // policyList() has only the policies in use (original_id 0). The copies role/policyedit makes to edit a
                // policy (original_id set) belong to the role too and were left behind without it.
                $left = eZPersistentObject::fetchObjectList( eZPolicy::definition(), null, array( 'role_id' => $roleID ),
                                                             null, null, true );
                foreach ( is_array( $left ) ? $left : array() as $policy )
                {
                    $policy->removeThis();
                }
            };
            if ( class_exists( 'expAuditHook' ) )
                expAuditHook::muted( 'access.policy.remove', $removePolicies );
            else
                $removePolicies();
            if ( $db->databaseName() === 'mongo' )
            {
                $db->deleteWhere( 'ezrole',      [ 'id'      => (int)$this->attribute( 'id' ) ] );
                $db->deleteWhere( 'ezuser_role', [ 'role_id' => (int)$this->attribute( 'id' ) ] );
            }
            else
            {
                $db->query( "DELETE FROM ezrole WHERE id='" . $db->escapeString( $this->attribute( 'id' ) ) . "'" );
                $db->query( "DELETE FROM ezuser_role WHERE role_id = '" . $db->escapeString( $this->attribute( 'id' ) ) . "'" );
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        if ( $auditData !== null )
            expAuditHook::emit( 'access.role.remove', $auditData );
    }

    /*!
     Removes the policy object list from this role.
     \param $fromDB If \c true then the policies are removed from database.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function removePolicies( $fromDB = true )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {
            if ( $fromDB )
            {
                foreach ( $this->attribute( 'policies' ) as $policy )
                {
                    $policy->removeThis();
                }
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        unset( $this->Policies );
    }

    /*!
     Removes the policy object(s) by specified \a $moduleName and/or \a $functionName.
     Removes all policies for module \a $moduleName if \a $functionName is \c false.
     \param $moduleName Module name
     \param $functionName function name. Default is \c false.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function removePolicy( $moduleName, $functionName = false )
    {
        $policyList = $this->policyList();
        if ( is_array( $policyList ) && count( $policyList ) > 0 )
        {
            $db = eZDB::instance();
            $db->begin();
            try
            {

                foreach( $policyList as $key => $policy )
                {
                    if ( is_object( $policy ) )
                    {
                        if ( $policy->attribute( 'module_name' ) == $moduleName )
                        {
                            if ( ( $functionName === false ) || ( $policy->attribute( 'function_name' ) == $functionName ) )
                            {
                                $policy->removeThis();
                                unset( $this->Policies[$key] );
                            }
                        }
                    }
                }

            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();
        }
    }

    /*!
     \static
     Cleans up policies and role assignments related to node when this node is removed
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function cleanupByNode( $node )
    {
        // Clean up role assignments with limitations related to this object
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $pathString = $node->attribute( 'path_string' );
            $nodeID = $node->attribute( 'node_id' );
            // what was removed: only then has anyone's access changed (accessChangedByCleanup())
            $assignmentsRemoved = 0;
            if ( $db->databaseName() === 'mongo' )
            {
                // Delete ezuser_role assignments whose limit_value starts with $pathString (Subtree scope)
                $db->deleteWhere( 'ezuser_role', [
                    'limit_identifier' => 'Subtree',
                    'limit_value'      => [ '$regex' => '^' . preg_quote( $pathString ) ],
                ] );
                // the driver does not say how many went: counted as a change, as before
                $assignmentsRemoved = 1;
            }
            else
            {
                $rows = $db->arrayQuery( "SELECT COUNT(*) AS row_count FROM ezuser_role
                         WHERE limit_value LIKE '$pathString%' AND limit_identifier='Subtree'" );
                $assignmentsRemoved = is_array( $rows ) && isset( $rows[0]['row_count'] ) ? (int)$rows[0]['row_count'] : 1;
                if ( $assignmentsRemoved > 0 )
                    $db->query( "DELETE FROM ezuser_role
                         WHERE limit_value LIKE '$pathString%' AND limit_identifier='Subtree'" );
            }
                            // Clean up subtree limitations related to this object


            $limitationsToFix = eZPolicyLimitation::findByType( 'SubTree', $node->attribute( 'path_string' ), true, true );

            foreach( $limitationsToFix as $limitation )
            {
                $values = $limitation->attribute( 'values' );
                $valueCount = count( $values );
                if ( $valueCount > 0 )
                {
                    foreach ( $values as $value )
                    {
                        if ( strpos( $value->attribute( 'value' ), $node->attribute( 'path_string' ) ) === 0 )
                        {
                            $value->remove();
                            $valueCount--;
                        }
                    }
                }
                if( $valueCount == 0 )
                {
                    $policy = eZPolicy::fetch( $limitation->attribute( 'policy_id' ) );
                    if ( is_object ( $policy ) )
                    {
                        $policy->removeThis();
                    }
                }
            }

            $limitationsToFixNode = eZPolicyLimitation::findByType( 'Node', $node->attribute( 'node_id' ) );

            foreach( $limitationsToFixNode as $limitation )
            {
                $values = $limitation->attribute( 'values' );
                $valueCount = count( $values );
                if ( $valueCount > 0 )
                {
                    foreach ( $values as $value )
                    {
                        if ( $value->attribute( 'value' ) == $node->attribute( 'node_id' ) )
                        {
                            $value->remove();
                            $valueCount--;
                        }
                    }
                }
                if( $valueCount == 0 )
                {
                    $policy = eZPolicy::fetch( $limitation->attribute( 'policy_id' ) );
                    if ( is_object ( $policy ) )
                    {
                        $policy->removeThis();
                    }
                }
            }

            // Every user's access, and with it every page of the page cache, is expired only when a role assignment or
            // a policy limitation pointed at the node. Before, removing any node (a comment, a trashed article, a user)
            // expired them all, and the page cache started again from nothing.
            if ( self::accessChangedByCleanup( $assignmentsRemoved, count( $limitationsToFix ), count( $limitationsToFixNode ) ) )
                eZRole::expireCache();

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

    }

    /**
     * Whether removing a node changed anyone's access (pure): a role assignment limited to its subtree went, or a
     * policy limitation named its subtree or the node itself.
     *
     * @param int $assignmentsRemoved subtree-limited role assignments removed
     * @param int $subtreeLimitations policy subtree limitations that named the node's subtree
     * @param int $nodeLimitations policy node limitations that named the node
     * @return bool
     */
    public static function accessChangedByCleanup( $assignmentsRemoved, $subtreeLimitations, $nodeLimitations )
    {
        return (int)$assignmentsRemoved > 0 || (int)$subtreeLimitations > 0 || (int)$nodeLimitations > 0;
    }

    /**
     * Returns the roles matching the given users' eZContentObject ID array
     *
     * @param array $idArray Array of eZContentObject IDs, either groups + user id or user id's only
     *                       If only user id's, then remember to set $recursive to true
     * @param bool $recursive
     *        If true, roles will be looked up for all nodes of the id's and it's parents
     *
     * @return array(eZRole)
     */
    static function fetchByUser( $idArray, $recursive = false )
    {
        if ( count( $idArray ) < 1 )
        {
            return array();
        }

        $db = eZDB::instance();
       
        // if ( $db->databaseName == 'mysql' )
        // {
            if ( !$recursive )
            {
                $groupINSQL = $db->generateSQLINStatement( $idArray, 'ezuser_role.contentobject_id', false, false, 'int' );
                $query = "SELECT DISTINCT ezrole.id,
                                        ezrole.name,
                                        ezuser_role.limit_identifier,
                                        ezuser_role.limit_value,
                                        ezuser_role.id as user_role_id
                        FROM ezrole,
                            ezuser_role
                        WHERE $groupINSQL AND
                                ezuser_role.role_id = ezrole.id";
            }
            else
            {
                $userNodeIDArray = array();
                foreach( $idArray as $id )
                {
                    $nodeDefinition = eZContentObjectTreeNode::fetchByContentObjectID( $id );
                    foreach ( $nodeDefinition as $nodeDefinitionElement )
                    {
                        $userNodeIDArray = array_merge( $nodeDefinitionElement->attribute( 'path_array' ), $userNodeIDArray );
                    }
                }

                if ( count( $userNodeIDArray ) < 1 )
                {
                    return array();
                }

                $roleTreeINSQL = $db->generateSQLINStatement( $userNodeIDArray, 'role_tree.node_id', false, false, 'int' );
                $query = "SELECT DISTINCT ezrole.id,
                                        ezrole.name,
                                        ezuser_role.limit_identifier,
                                        ezuser_role.limit_value,
                                        ezuser_role.id as user_role_id
                        FROM ezrole,
                            ezuser_role,
                            ezcontentobject_tree role_tree
                        WHERE ezuser_role.contentobject_id = role_tree.contentobject_id AND
                                ezuser_role.role_id = ezrole.id AND
                                $roleTreeINSQL";
            }

            if ( $db->databaseName() == 'mongo' )
            {
                if ( !$recursive )
                {
                    // Direct assignment: roles assigned directly to user contentobject_ids
                    $pipeline = [
                        [ '$lookup' => [
                            'from'         => 'ezuser_role',
                            'localField'   => 'id',
                            'foreignField' => 'role_id',
                            'as'           => 'role'
                        ] ],
                        [ '$unwind' => '$role' ],
                        [ '$match' => [
                            'role.contentobject_id' => [ '$in' => array_values( array_map( 'intval', $idArray ) ) ]
                        ] ],
                        [ '$project' => [
                            '_id'              => 0,
                            'id'               => 1,
                            'name'             => 1,
                            'limit_identifier' => '$role.limit_identifier',
                            'limit_value'      => '$role.limit_value',
                            'user_role_id'     => '$role.id',
                        ] ],
                    ];
                    $roleArray = $db->aggregate( 'ezrole', $pipeline );
                }
                else
                {
                    // Recursive (group) assignment: walk each user's tree path to find
                    // which ancestor groups have roles assigned.
                    // 1. Get all nodes for users in $idArray (path_string is "/1/5/13/15/")
                    $userNodes = $db->aggregate( 'ezcontentobject_tree', [
                        [ '$match'   => [ 'contentobject_id' => [ '$in' => array_values( array_map( 'intval', $idArray ) ) ] ] ],
                        [ '$project' => [ '_id' => 0, 'path_string' => 1 ] ],
                    ] );
                    $userNodeIDArray = [];
                    foreach ( $userNodes as $un )
                    {
                        // path_string like "/1/5/13/15/" → [1, 5, 13, 15]
                        $parts = array_filter( explode( '/', $un['path_string'] ) );
                        foreach ( $parts as $nid )
                            $userNodeIDArray[] = (int)$nid;
                    }
                    $userNodeIDArray = array_values( array_unique( $userNodeIDArray ) );

                    if ( empty( $userNodeIDArray ) )
                    {
                        return [];
                    }

                    // 2. Find contentobject_ids of those tree nodes
                    $treeRows = $db->aggregate( 'ezcontentobject_tree', [
                        [ '$match'   => [ 'node_id' => [ '$in' => $userNodeIDArray ] ] ],
                        [ '$project' => [ '_id' => 0, 'contentobject_id' => 1 ] ],
                    ] );
                    $groupCOIDs = array_values( array_unique( array_map( fn($treeRow) => (int)$treeRow['contentobject_id'], $treeRows ) ) );

                    if ( empty( $groupCOIDs ) )
                    {
                        return [];
                    }

                    // 3. Get roles assigned to those group contentobject_ids
                    $pipeline = [
                        [ '$lookup' => [
                            'from'         => 'ezuser_role',
                            'localField'   => 'id',
                            'foreignField' => 'role_id',
                            'as'           => 'role'
                        ] ],
                        [ '$unwind' => '$role' ],
                        [ '$match' => [
                            'role.contentobject_id' => [ '$in' => $groupCOIDs ]
                        ] ],
                        // one row per assignment, as the SQL's DISTINCT over the assignment id gives: grouping by
                        // the role kept only the first of a role given twice with different limitations (the
                        // Editor role on two subtrees lost one of them)
                        [ '$project' => [
                            '_id'              => 0,
                            'id'               => 1,
                            'name'             => 1,
                            'limit_identifier' => '$role.limit_identifier',
                            'limit_value'      => '$role.limit_value',
                            'user_role_id'     => '$role.id',
                        ] ],
                    ];
                    $roleArray = $db->aggregate( 'ezrole', $pipeline );
                }
            }
            else
            {
                $roleArray = $db->arrayQuery( $query );
                if ( !is_array( $roleArray ) )
                {
                    self::noteAccessReadFailure( 'roles of', implode( ',', array_map( 'intval', (array)$idArray ) ) );
                    $roleArray = array();
                }
            }

        $roles = array();
        foreach ( $roleArray as $roleRow )
        {
            $role = new eZRole( $roleRow );
            $roles[] = $role;
        }
///var_dump($roles);
        return $roles;
    }

    /*!
      Expires all roles, policies and limitations cache.
    */
    static function expireCache()
    {
        $http = eZHTTPTool::instance();

        $http->removeSessionVariable( 'CanInstantiateClassList' );
        $http->removeSessionVariable( 'ClassesCachedForUser' );

        // Expire user (role) cache
        eZUser::cleanupCache();
    }

    /**
     * Return access array by passing in list of groups user belongs to and his user id
     *
     * @param array $idArray Array of eZContentObject IDs, either groups + user id or user id's only
     *                       If only user id's, then remember to set $recursive to true
     * @param bool $recursive See {@link eZRole::fetchByUser()}
     * @return array Hash with complete access limitation description
     */
    static function accessArrayByUserID( $idArray, $recursive = false )
    {
        $failuresBefore = self::$accessReadFailures;
        self::$accessBuildDepth++;
        try
        {
            $accessArray = self::buildAccessArrayByUserID( $idArray, $recursive );
        }
        finally
        {
            self::$accessBuildDepth--;
        }
        $failed = self::$accessReadFailures - $failuresBefore;
        if ( $failed > 0 )
        {
            // Once per build, with what failed first: the array denies what could not be read, and eZUser does not
            // keep it in the user cache, so the next request builds it again
            eZDebug::writeError( "$failed reads of roles, policies, limitations or values failed while the access array of "
                                 . implode( ',', array_map( 'intval', (array)$idArray ) ) . ' was built (first: '
                                 . self::$lastAccessReadFailure . '). What could not be read is denied; the array is not cached.',
                                 __METHOD__ );
        }
        return $accessArray;
    }

    /**
     * Reads of roles, policies, limitations and values for an access array that failed, counted since the process
     * started. eZUser compares the count before and after building a user's cache and does not store a cache built
     * with a failed read. A read that fails denies: a role gets no policies, a policy is left out.
     *
     * @var int
     */
    public static $accessReadFailures = 0;

    /** @var string what the last failed read was ("limitations of policy 12") */
    public static $lastAccessReadFailure = '';

    /** @var int how many accessArrayByUserID() calls are running (a failure inside one is logged once, by it) */
    protected static $accessBuildDepth = 0;

    /**
     * Counts a read for the access array that failed (the database answered with an error) and logs it, unless an
     * access array is being built: accessArrayByUserID() then logs all of them once.
     *
     * @param string $what
     * @param int|string $id
     */
    public static function noteAccessReadFailure( $what, $id )
    {
        self::$accessReadFailures++;
        self::$lastAccessReadFailure = $what . ' ' . $id;
        if ( self::$accessBuildDepth === 0 )
        {
            eZDebug::writeError( "Reading the $what $id failed; it grants nothing.", __METHOD__ );
        }
    }

    /**
     * The access array of accessArrayByUserID(), built.
     */
    protected static function buildAccessArrayByUserID( $idArray, $recursive )
    {
        $roles = eZRole::fetchByUser( $idArray, $recursive );
        $userLimitation = false;

        $accessArray = array();
        $prefetched = self::prefetchAccessRows( $roles );
        $stateBefore = $prefetched !== null ? self::swapPrefetchState( $prefetched ) : null;
        try
        {
            // Merged in one call: merging role by role copied the growing array for every role, which for a user
            // with hundreds of assignments cost more than building the parts. The result is the same.
            $parts = array();
            foreach ( array_keys ( $roles )  as $roleKey )
            {
                $parts[] = $roles[$roleKey]->accessArray();
                if ( $roles[$roleKey]->attribute( 'limit_identifier' ) )
                {
                    $userLimitation = true;
                }
            }
            if ( $parts )
            {
                $accessArray = array_merge_recursive( ...$parts );
            }
        }
        finally
        {
            // Dropped also on failure: a persistent worker (Velocity) must not answer a later request from them
            if ( $prefetched !== null )
            {
                self::swapPrefetchState( $stateBefore );
            }
        }

        if ( $userLimitation )
        {
            foreach( $accessArray as $moduleKey => $functionList )
            {
                foreach( $functionList as $functionKey => $policyList )
                {
                    foreach( $policyList as $policyKey => $limitationList )
                    {
                        if ( is_array( $limitationList ) )
                        {
                            foreach( $limitationList as $limitationKey => $limitKeyArray )
                            {
                                if ( is_array( $limitKeyArray ) )
                                {
                                    $accessArray[$moduleKey][$functionKey][$policyKey][$limitationKey] = array_unique( $limitKeyArray );
                                }
                            }
                        }
                    }
                }
            }
        }
        return $accessArray;
    }

    /**
     * Rows of ezpolicy by role id, loaded ahead by accessArrayByUserID() while it builds an access array; null when
     * policyList() asks the database itself. Every role that was loaded ahead has an entry, also without policies; a
     * role without one asks the database as before.
     *
     * @var array|null
     */
    public static $prefetchedPolicyRows = null;

    /**
     * How many ids go into one IN () list when the rows are loaded ahead. Oracle refuses more than 1000 (ORA-01795)
     * and eZPersistentObject writes the list as it is, so a user whose roles have more policies or limitations than
     * that is loaded in several queries of this size.
     */
    const PREFETCH_IN_LIST_SIZE = 500;

    /**
     * Loads the policies of $roles, their limitations and the values of those in three queries, for the access array
     * of a user, when site.ini [RoleSettings] AccessArrayPrefetch is enabled. Without it each role, policy and
     * limitation asks the database on its own: one query for every role, policy and limitation of the user, which a
     * user with many roles and limited policies notices each time the role cache is rebuilt. The rows are read in the
     * order the methods that ask one by one read them (policies and limitations by id, values by value), and the
     * objects are built from them as from the database, so the access array is the same, in the same order.
     *
     * Returns the rows as array( policies, limitations, values ) by role, policy and limitation id, with an entry for
     * every id loaded ahead; null when the setting is off, there is nothing to load, the database is MongoDB (whose
     * persistent layer has no IN () condition) or a query failed, and the array is then built role by role.
     *
     * @param eZRole[] $roles
     * @return array|null
     */
    protected static function prefetchAccessRows( array $roles )
    {
        $ini = eZINI::instance();
        if ( !$roles || !$ini->hasVariable( 'RoleSettings', 'AccessArrayPrefetch' )
             || $ini->variable( 'RoleSettings', 'AccessArrayPrefetch' ) !== 'enabled'
             || eZDB::instance()->databaseName() === 'mongo' )
        {
            return null;
        }

        $policyRows = array();
        foreach ( $roles as $role )
        {
            $policyRows[(int)$role->attribute( 'id' )] = array();
        }
        $rows = self::prefetchRows( eZPolicy::definition(), 'role_id', array_keys( $policyRows ),
                                    array( 'original_id' => 0 ), array( 'id' => 'asc' ) );
        if ( $rows === null )
        {
            return null;
        }
        $limitationRows = array();
        foreach ( $rows as $row )
        {
            $policyRows[(int)$row['role_id']][] = $row;
            $limitationRows[(int)$row['id']] = array();
        }

        $rows = self::prefetchRows( eZPolicyLimitation::definition(), 'policy_id', array_keys( $limitationRows ),
                                    array(), array( 'id' => 'asc' ) );
        if ( $rows === null )
        {
            return null;
        }
        // -1: the limitation an assignment adds to each policy (User_Subtree, User_Section) is built with this id and
        // has no rows; without the entry valueList() would ask the database for it once per policy and assignment
        $valueRows = array( -1 => array() );
        foreach ( $rows as $row )
        {
            $limitationRows[(int)$row['policy_id']][] = $row;
            $valueRows[(int)$row['id']] = array();
        }

        // By value, as valueList() reads them one limitation at a time (eZPolicyLimitationValue's default sort)
        $rows = self::prefetchRows( eZPolicyLimitationValue::definition(), 'limitation_id',
                                    array_diff( array_keys( $valueRows ), array( -1 ) ), array(), null );
        if ( $rows === null )
        {
            return null;
        }
        foreach ( $rows as $row )
        {
            $valueRows[(int)$row['limitation_id']][] = $row;
        }

        return array( $policyRows, $limitationRows, $valueRows );
    }

    /**
     * The rows of $definition whose $column is one of $ids, in queries of at most PREFETCH_IN_LIST_SIZE ids, with
     * $conditions and $sorts as fetchObjectList() takes them. All rows of one id come from one query, so they keep
     * the order of $sorts. Null when a query failed.
     *
     * @return array|null
     */
    private static function prefetchRows( array $definition, $column, array $ids, array $conditions, $sorts )
    {
        $rows = array();
        sort( $ids );
        foreach ( array_chunk( $ids, self::PREFETCH_IN_LIST_SIZE ) as $chunk )
        {
            $chunkRows = eZPersistentObject::fetchObjectList( $definition, null,
                                                              array( $column => array( $chunk ) ) + $conditions,
                                                              $sorts, null, false );
            if ( !is_array( $chunkRows ) )
            {
                // Not a failure of the array: it is then built role by role, which reads (and fails closed) itself
                eZDebug::writeWarning( "Loading the rows of " . $definition['name'] . " ahead failed; the access array is built role by role.", __METHOD__ );
                return null;
            }
            foreach ( $chunkRows as $row )
            {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    /**
     * The rows loaded ahead that policyList(), eZPolicy::limitationList() and eZPolicyLimitation::valueList() read
     * from, as array( policies, limitations, values, limit arrays ); null for none. accessArrayByUserID() keeps the
     * state it found and puts it back afterwards, so a build inside a build (a handler that asks for the access
     * array of another user) leaves the outer one its rows.
     *
     * @param array|null $state
     * @return array|null the state before
     */
    protected static function swapPrefetchState( $state )
    {
        $before = self::$prefetchedPolicyRows === null && eZPolicy::$prefetchedLimitationRows === null
                  && eZPolicyLimitation::$prefetchedValueRows === null
            ? null
            : array( self::$prefetchedPolicyRows, eZPolicy::$prefetchedLimitationRows,
                     eZPolicyLimitation::$prefetchedValueRows, eZPolicy::$prefetchedLimitArrays );
        self::$prefetchedPolicyRows = $state[0] ?? null;
        eZPolicy::$prefetchedLimitationRows = $state[1] ?? null;
        eZPolicyLimitation::$prefetchedValueRows = $state[2] ?? null;
        eZPolicy::$prefetchedLimitArrays = $state[3] ?? array();
        return $before;
    }

    /*!
     Fetch access array of current role
    */
    function accessArray( $ignoreLimitIdentifier = false )
    {
        $accessArray = array();

        $policies = $this->attribute( 'policies' );
        $parts = array();
        foreach ( array_keys( $policies ) as $policyKey )
        {
            $parts[] = $policies[$policyKey]->accessArray( $ignoreLimitIdentifier );
        }
        if ( $parts )
        {
            // In one call, as accessArrayByUserID() merges the roles
            $accessArray = array_merge_recursive( ...$parts );
        }

        return $accessArray;
    }

    /**
     * How many policies this role has.
     *
     * The pager needs the total and a page does not contain it. Counted by the
     * database: a role on a large installation can have more policies than are
     * worth bringing into php merely to call count() on them.
     *
     * @param int|false $roleID defaults to this role
     * @return int
     */
    function policyCount( $roleID = false )
    {
        $roleID = $roleID === false ? (int)$this->attribute( 'id' ) : (int)$roleID;

        if ( !$roleID )
            return 0;

        return (int)eZPersistentObject::count( eZPolicy::definition(),
                                               array( 'role_id'     => $roleID,
                                                      'original_id' => 0 ) );
    }

    /**
     * One page of this role's policies.
     *
     * policyList() loads every policy of the role and keeps them, which is what
     * the permission system wants - it has to see all of them to answer a
     * question. A screen does not: it shows twenty five at a time, and on an
     * installation whose roles carry policies in the millions, loading them all
     * to show twenty five is the difference between a page that renders and one
     * that exhausts memory before the first row.
     *
     * The result is deliberately not kept in $this->Policies: that property is
     * the whole list as far as everything else is concerned, and a page left
     * there would be silently wrong for every caller that expects all of them.
     *
     * The policies of a role are kept in the order of their ids, which is the
     * order they were created in and the order the role editor's up and down
     * buttons change (see movePolicy()). That is the default here; the other
     * columns of sortColumnsForPolicyList() sort a page for reading only, with
     * the id as the tie break so paging never drops or repeats a row.
     *
     * @param int $offset
     * @param int|false $limit false for all of them, which is policyList()
     * @param string $sortField one of sortColumnsForPolicyList(); anything else is 'id'
     * @param string $sortOrder 'asc' or 'desc'
     * @return eZPolicy[]
     */
    function policyPage( $offset = 0, $limit = false, $sortField = 'id', $sortOrder = 'asc' )
    {
        $limits = null;
        if ( $limit !== false && (int)$limit > 0 )
            $limits = array( 'offset' => (int)$offset, 'length' => (int)$limit );

        $columns = self::sortColumnsForPolicyList();
        if ( !is_string( $sortField ) || !isset( $columns[$sortField] ) )
            $sortField = 'id';
        // Lower case: fetchObjectList() takes anything but "desc" as ascending.
        $order = ( strtolower( (string)$sortOrder ) === 'desc' ) ? 'desc' : 'asc';

        if ( $sortField === 'limitation' )
        {
            $policies = $this->policyPageByLimitation( $limits, $order );
        }
        else
        {
            $sorting = array( $columns[$sortField] => $order );
            if ( $sortField === 'module' )
                $sorting['function_name'] = $order;
            else if ( $sortField === 'function' )
                $sorting['module_name'] = 'asc';
            if ( $sortField !== 'id' )
                $sorting['id'] = 'asc';

            $policies = eZPersistentObject::fetchObjectList(
                eZPolicy::definition(),
                null,
                array( 'role_id'     => (int)$this->attribute( 'id' ),
                       'original_id' => 0 ),
                $sorting,
                $limits, true );
        }

        if ( !is_array( $policies ) )
            return array();

        // The same decoration policyList() applies, so a row of a page reads
        // exactly like the same row of the whole list.
        if ( $this->LimitIdentifier )
        {
            foreach ( array_keys( $policies ) as $policyKey )
            {
                $policies[$policyKey]->setAttribute( 'limit_identifier', 'User_' . $this->attribute( 'limit_identifier' ) );
                $policies[$policyKey]->setAttribute( 'limit_value', $this->attribute( 'limit_value' ) );
                $policies[$policyKey]->setAttribute( 'user_role_id', $this->attribute( 'user_role_id' ) );
            }
        }

        return $policies;
    }

    /**
     * The columns a role's policy list can be sorted by: the name the address
     * carries => the column of ezpolicy. 'limitation' is not a column of that
     * table; policyPage() sorts it by the policy's first limitation identifier
     * and the number of limitations, a policy without any first.
     *
     * @return array
     */
    static function sortColumnsForPolicyList()
    {
        return array( 'id'         => 'id',
                      'module'     => 'module_name',
                      'function'   => 'function_name',
                      'limitation' => 'limitation' );
    }

    /**
     * One page of this role's policies sorted by their limitations.
     *
     * The limitations live in a table of their own, so the database sorts the
     * policy ids by a join and the page is then fetched by those ids. MongoDB
     * has no join here: the ids and identifiers of the role are read and sorted
     * in php instead, which is fine for any role a person edits by hand.
     *
     * @param array|null $limits offset and length, or null for all
     * @param string $order 'asc' or 'desc'
     * @return eZPolicy[]
     */
    private function policyPageByLimitation( $limits, $order )
    {
        $db = eZDB::instance();
        $roleID = (int)$this->attribute( 'id' );
        $dir = $order === 'desc' ? 'DESC' : 'ASC';

        if ( $db->databaseName() === 'mongo' )
        {
            $rows = eZPersistentObject::fetchObjectList( eZPolicy::definition(), array( 'id' ),
                                                         array( 'role_id' => $roleID, 'original_id' => 0 ),
                                                         array( 'id' => 'asc' ), null, false );
            $keys = array();
            foreach ( (array)$rows as $row )
                $keys[(int)$row['id']] = array( '', 0 );
            if ( $keys )
            {
                $limitations = eZPersistentObject::fetchObjectList( eZPolicyLimitation::definition(),
                                                                    array( 'policy_id', 'identifier' ),
                                                                    array( 'policy_id' => array( array_keys( $keys ) ) ),
                                                                    null, null, false );
                foreach ( (array)$limitations as $limitation )
                {
                    $policyID = (int)$limitation['policy_id'];
                    if ( !isset( $keys[$policyID] ) )
                        continue;
                    if ( $keys[$policyID][1] === 0 || strcmp( $limitation['identifier'], $keys[$policyID][0] ) < 0 )
                        $keys[$policyID][0] = (string)$limitation['identifier'];
                    $keys[$policyID][1]++;
                }
            }
            uksort( $keys, function( $a, $b ) use ( $keys, $order )
            {
                $c = strcmp( $keys[$a][0], $keys[$b][0] );
                if ( $c === 0 )
                    $c = $keys[$a][1] - $keys[$b][1];
                if ( $order === 'desc' )
                    $c = -$c;
                return $c !== 0 ? $c : $a - $b;
            } );
            $ids = array_keys( $keys );
            if ( $limits )
                $ids = array_slice( $ids, $limits['offset'], $limits['length'] );
        }
        else
        {
            $sql = "SELECT p.id AS id
                    FROM ezpolicy p
                    LEFT JOIN ezpolicy_limitation l ON l.policy_id = p.id
                    WHERE p.role_id = $roleID AND p.original_id = 0
                    GROUP BY p.id
                    ORDER BY COALESCE( MIN( l.identifier ), '' ) $dir, COUNT( l.id ) $dir, p.id ASC";
            $params = $limits ? array( 'offset' => $limits['offset'], 'limit' => $limits['length'] ) : array();
            $ids = array();
            foreach ( (array)$db->arrayQuery( $sql, $params ) as $row )
                $ids[] = (int)$row['id'];
        }

        if ( !$ids )
            return array();

        $byID = array();
        $fetched = eZPersistentObject::fetchObjectList( eZPolicy::definition(), null,
                                                        array( 'id' => array( $ids ) ), null, null, true );
        foreach ( (array)$fetched as $policy )
            $byID[(int)$policy->attribute( 'id' )] = $policy;

        $policies = array();
        foreach ( $ids as $id )
        {
            if ( isset( $byID[$id] ) )
                $policies[] = $byID[$id];
        }
        return $policies;
    }

    /**
     * Moves a policy of this role one place up or down in the role's order.
     *
     * The order of a role's policies is the order of their ids: there is no
     * column for it, and none is needed, because the role editor works on a
     * temporary copy of the role whose policies are created afresh, in that
     * order, every time a role is opened for editing, and Save keeps those
     * rows. A move therefore exchanges the contents of the policy and its
     * neighbour - module, function, limitations, and any temporary copy the
     * policy editor holds of either - and leaves both ids in place. Nothing
     * the permission system reads depends on the order: each policy grants
     * access on its own.
     *
     * Only ever called on the temporary version of a role, so the change is
     * kept by Save and dropped by Cancel like every other change in the editor.
     *
     * @param int $policyID a policy of this role
     * @param string $direction 'up' or 'down'
     * @return bool true when the policy moved, false at either end of the list
     *         or for a policy that is not this role's
     */
    function movePolicy( $policyID, $direction )
    {
        $roleID = (int)$this->attribute( 'id' );
        $policy = eZPolicy::fetch( (int)$policyID );
        if ( !$policy instanceof eZPolicy ||
             (int)$policy->attribute( 'role_id' ) !== $roleID ||
             (int)$policy->attribute( 'original_id' ) !== 0 )
            return false;

        $up = ( $direction === 'up' );
        $neighbours = eZPersistentObject::fetchObjectList(
            eZPolicy::definition(), null,
            array( 'role_id'     => $roleID,
                   'original_id' => 0,
                   'id'          => array( $up ? '<' : '>', (int)$policy->attribute( 'id' ) ) ),
            array( 'id' => $up ? 'desc' : 'asc' ),
            array( 'offset' => 0, 'length' => 1 ), true );
        if ( !is_array( $neighbours ) || !$neighbours )
            return false;
        $other = $neighbours[0];

        $a = (int)$policy->attribute( 'id' );
        $b = (int)$other->attribute( 'id' );

        $db = eZDB::instance();
        $db->begin();
        try
        {

            $module   = $policy->attribute( 'module_name' );
            $function = $policy->attribute( 'function_name' );
            $policy->setAttribute( 'module_name', $other->attribute( 'module_name' ) );
            $policy->setAttribute( 'function_name', $other->attribute( 'function_name' ) );
            $other->setAttribute( 'module_name', $module );
            $other->setAttribute( 'function_name', $function );
            $policy->store();
            $other->store();

            // Both lists are read before either is written, so no row is moved twice.
            $limitationsOfA = eZPolicyLimitation::fetchByPolicyID( $a );
            $limitationsOfB = eZPolicyLimitation::fetchByPolicyID( $b );
            foreach ( (array)$limitationsOfA as $limitation )
            {
                $limitation->setAttribute( 'policy_id', $b );
                $limitation->store();
            }
            foreach ( (array)$limitationsOfB as $limitation )
            {
                $limitation->setAttribute( 'policy_id', $a );
                $limitation->store();
            }

            $copiesOfA = eZPersistentObject::fetchObjectList( eZPolicy::definition(), null, array( 'original_id' => $a ), null, null, true );
            $copiesOfB = eZPersistentObject::fetchObjectList( eZPolicy::definition(), null, array( 'original_id' => $b ), null, null, true );
            foreach ( (array)$copiesOfA as $copy )
            {
                $copy->setAttribute( 'original_id', $b );
                $copy->store();
            }
            foreach ( (array)$copiesOfB as $copy )
            {
                $copy->setAttribute( 'original_id', $a );
                $copy->store();
            }

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        unset( $this->Policies );
        return true;
    }

    function policyList()
    {
        if ( !isset( $this->Policies ) )
        {
            // The order of the ids is the role's order of its policies: the
            // editor's temporary copy of a role copies them in this order, so
            // any other order here would undo the order set in the editor the
            // next time the role is opened. It is also a stable order, which a
            // database left to itself is free not to return.
            $sorting = array( 'id' => 'asc' );
            if ( isset( self::$prefetchedPolicyRows[(int)$this->attribute( 'id' )] ) )
            {
                // Rows accessArrayByUserID() loaded for all roles at once, in the same order
                $policies = array();
                foreach ( self::$prefetchedPolicyRows[(int)$this->attribute( 'id' )] as $row )
                {
                    $policies[] = new eZPolicy( $row );
                }
            }
            else
            {
                $policies = eZPersistentObject::fetchObjectList(
                    eZPolicy::definition(),
                    null,
                    array( 'role_id' => $this->attribute( 'id' ), 'original_id' => 0 ),
                    $sorting, null, true );
                if ( !is_array( $policies ) )
                {
                    // A read that failed gives the role no policies: it grants nothing
                    self::noteAccessReadFailure( 'policies of role', $this->attribute( 'id' ) );
                    $policies = array();
                }
            }

            if ( $this->LimitIdentifier )
            {
                foreach ( array_keys( $policies ) as $policyKey )
                {
                    $policies[$policyKey]->setAttribute( 'limit_identifier', 'User_' . $this->attribute( 'limit_identifier' ) );
                    $policies[$policyKey]->setAttribute( 'limit_value', $this->attribute( 'limit_value' ) );
                    $policies[$policyKey]->setAttribute( 'user_role_id', $this->attribute( 'user_role_id' ) );
                }
            }
            $this->Policies = $policies;
        }

        return $this->Policies;
    }

    /**
     * Fetches the list of roles ID matching an array of eZContentObject IDs
     * (either users and/or groups IDs)
     *
     * @param array(eZContentObjectID) $idArray
     *
     * @return array(eZRoleID)
     */
    static function fetchIDListByUser( $idArray )
    {
        $db = eZDB::instance();

        $retArray = array();
        if ( $db->databaseName() !== 'mongo' )
        {
            $groupINSQL = $db->generateSQLINStatement( $idArray, 'ezuser_role.contentobject_id', false, false, 'int' );
            $query = "SELECT DISTINCT ezrole.id AS id
                    FROM ezrole,
                        ezuser_role
                    WHERE $groupINSQL AND
                            ezuser_role.role_id = ezrole.id ORDER BY ezrole.id";

            $idRows = $db->arrayQuery( $query );
            if ( !is_array( $idRows ) )
            {
                self::noteAccessReadFailure( 'role ids of', implode( ',', array_map( 'intval', (array)$idArray ) ) );
                $idRows = array();
            }
            foreach( $idRows as $resultSet )
            {
                $retArray[] = $resultSet['id'];
            }
        }
        elseif ( $db->databaseName() == 'mongo')
        {
            $retArray = [];
            $idArray  = array_values( array_map( 'intval', $idArray ) );

            $pipeline = [
                [
                    '$lookup' => [
                        'from'         => 'ezuser_role',
                        'localField'   => 'id',
                        'foreignField' => 'role_id',
                        'as'           => 'role'
                    ]
                ],
                [ '$unwind' => '$role' ],
                [
                    '$match' => [
                        'role.contentobject_id' => [ '$in' => $idArray ]
                    ]
                ],
                [ '$group' => [ '_id' => '$id' ] ]
            ];

            $roleRows = $db->aggregate( 'ezrole', $pipeline );
            foreach ( $roleRows as $roleRow )
            {
                $retArray[] = (int)( isset( $roleRow['_id'] ) ? $roleRow['_id'] : $roleRow['id'] );
            }
        }
        return $retArray;
    }

    /*!
     Assigns the current role to the given user or user group identified by the id.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
     \note WARNING: Roles and content caches need to be cleared after calling this function.
    */
    function assignToUser( $userID, $limitIdent = '', $limitValue = '' )
    {
        $db = eZDB::instance();
        $limitIdent = $db->databaseName() === 'mongo' ? $limitIdent : $db->escapeString( $limitIdent );
        $limitValue = $db->databaseName() === 'mongo' ? $limitValue : $db->escapeString( $limitValue );
        $userID =(int) $userID;

        // Who assigns which role to whom (doc/eng-us/bc/6.0/audit.md, access.role.assign): recorded when the assignment is new
        $auditLimit = array( 'identifier' => $limitIdent, 'value' => $limitValue );

        switch( $limitIdent )
        {
            case 'subtree':
            {
                $node = eZContentObjectTreeNode::fetch( $limitValue, false, false );
                if ( $node )
                {
                    $limitIdent = 'Subtree';
                    $limitValue = $node['path_string'];
                }
                else
                {
                    $limitValue = '';
                    $limitIdent = '';
                }
            } break;
            case 'section':
            {
                $limitIdent = 'Section';
            } break;
        }

        $query = "SELECT * FROM ezuser_role WHERE role_id='$this->ID' AND contentobject_id='$userID' AND limit_identifier='$limitIdent' AND limit_value='$limitValue'";

        if ( $db->databaseName() === 'mongo' )
        {
            $existing = $db->aggregate( 'ezuser_role', [
                [ '$match' => [
                    'role_id'          => (int)$this->ID,
                    'contentobject_id' => (int)$userID,
                    'limit_identifier' => $limitIdent,
                    'limit_value'      => $limitValue,
                ] ],
                [ '$limit' => 1 ],
            ] );
            if ( !empty( $existing ) )
                return false;

            $newID = $db->nextAtomicID( 'ezuser_role.id', 'ezuser_role', 'id' );
            $db->insert( 'ezuser_role', [
                '_id'              => $newID,
                'id'               => $newID,
                'role_id'          => (int)$this->ID,
                'contentobject_id' => (int)$userID,
                'limit_identifier' => $limitIdent,
                'limit_value'      => $limitValue,
            ] );
            $this->auditAssignment( 'access.role.assign', $userID, $limitIdent, $limitValue, $auditLimit );
            return true;
        }

        $rows = $db->arrayQuery( $query );
        if ( count( $rows ) > 0 )
            return false;

        $db->begin();
        try
        {

            $query = "INSERT INTO ezuser_role ( role_id, contentobject_id, limit_identifier, limit_value ) VALUES ( '$this->ID', '$userID', '$limitIdent', '$limitValue' )";
            $db->query( $query );

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        $this->auditAssignment( 'access.role.assign', $userID, $limitIdent, $limitValue, $auditLimit );
        return true;
    }

    /**
     * Records an assignment of this role made or removed (doc/eng-us/bc/6.0/audit.md, access.role.assign /
     * access.role.unassign).
     *
     * @param string $name
     * @param int $userID the user or group
     * @param string $limitIdent Subtree, Section or ''
     * @param string $limitValue
     * @param array|null $given the limitation as the caller gave it (subtree: the node id)
     */
    protected function auditAssignment( $name, $userID, $limitIdent, $limitValue, $given = null )
    {
        if ( !class_exists( 'expAuditHook' ) )
            return;
        $role = $this;
        expAuditHook::emit( $name, function () use ( $role, $userID, $limitIdent, $limitValue, $given, $name ) {
            $limitation = $limitIdent !== '' ? array( 'identifier' => (string)$limitIdent, 'value' => (string)$limitValue ) : null;
            if ( $limitation && $given && strtolower( (string)$given['identifier'] ) === 'subtree' )
                $limitation['node'] = (int)$given['value'];
            $data = array( 'object' => expAuditHook::role( $role ), 'target' => expAuditHook::userOrGroup( $userID ) );
            $policies = array();
            foreach ( (array)$role->policyList() as $p )
                $policies[] = $p->attribute( 'module_name' ) . '/' . $p->attribute( 'function_name' );
            if ( $name === 'access.role.assign' )
                $data['after'] = array( 'limitation' => $limitation, 'policies' => array_values( array_unique( $policies ) ) );
            else
                $data['before'] = array( 'limitation' => $limitation );
            return $data;
        } );
    }

    /*!
     Fetch user id array which have been assigned to this role.
    */
    function fetchUserID()
    {
        $db = eZDB::instance();

        $query = "SELECT contentobject_id FROM  ezuser_role WHERE role_id='$this->ID'";

        if ( $db->databaseName() === 'mongo' )
        {
            return $db->aggregate( 'ezuser_role', [
                [ '$match'   => [ 'role_id' => (int)$this->ID ] ],
                [ '$project' => [ '_id' => 0, 'contentobject_id' => 1 ] ],
            ] );
        }

        return $db->arrayQuery( $query );
    }

    /*!
     Removes the role assignment
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
     \note WARNING: Roles and content caches need to be cleared after calling this function.
    */
    function removeUserAssignment( $userID )
    {
        $db = eZDB::instance();
        $userID =(int) $userID;
        $auditRows = array();
        if ( class_exists( 'expAuditHook' ) && expAuditHook::on( 'access.role.unassign' ) )
        {
            foreach ( $this->auditAssignmentRows() as $row )
                if ( (int)$row['user_id'] === $userID )
                    $auditRows[] = $row;
        }
        $query = "DELETE FROM ezuser_role WHERE role_id='$this->ID' AND contentobject_id='$userID'";

        if ( $db->databaseName() === 'mongo' )
        {
            $db->deleteWhere( 'ezuser_role', [
                'role_id'          => (int)$this->ID,
                'contentobject_id' => (int)$userID,
            ] );
        }
        else
        {
            $db->query( $query );
        }
        foreach ( $auditRows as $row )
            $this->auditAssignment( 'access.role.unassign', $userID, (string)$row['limit_identifier'], (string)$row['limit_value'] );
    }

    /*!
     Remove ezuser_role by id

     \param ezuser_role id
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
     \note WARNING: Roles and content caches need to be cleared after calling this function.
    */
    function removeUserAssignmentByID( $id )
    {
        // Remove the assignment.
        $db = eZDB::instance();
        $id =(int) $id;
        $query = "DELETE FROM ezuser_role WHERE id='$id'";
        $auditRow = null;
        if ( class_exists( 'expAuditHook' ) && expAuditHook::on( 'access.role.unassign' ) )
        {
            foreach ( $this->auditAssignmentRows() as $row )
            {
                if ( (int)$row['id'] === $id )
                    $auditRow = $row;
            }
        }

        if ( $db->databaseName() === 'mongo' )
        {
            $db->mongoDeleteOne( 'ezuser_role', [ 'id' => $id ] );
        }
        else
        {
            $db->query( $query );
        }
        if ( $auditRow )
            $this->auditAssignment( 'access.role.unassign', (int)$auditRow['user_id'], (string)$auditRow['limit_identifier'], (string)$auditRow['limit_value'] );
    }

    /**
     * The assignments of this role for the audit: user_id, id, limit_identifier, limit_value.
     *
     * @return array
     */
    protected function auditAssignmentRows()
    {
        // The rows themselves, without their objects: removing the selected assignments of a role given to
        // thousands of users asked for these once per removed assignment, and fetchUserByRole() loaded every
        // object each time. The user id is the one of the row, also when its object is gone (it was 0 then).
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $found = (array)$db->aggregate( 'ezuser_role', array(
                array( '$match' => array( 'role_id' => (int)$this->ID ) ),
                array( '$project' => array( '_id' => 0, 'contentobject_id' => 1, 'id' => 1, 'limit_identifier' => 1, 'limit_value' => 1 ) ),
            ) );
        }
        else
        {
            $found = (array)$db->arrayQuery( 'SELECT contentobject_id, id, limit_identifier, limit_value
                                              FROM ezuser_role WHERE role_id = ' . (int)$this->ID );
        }
        $rows = array();
        foreach ( $found as $r )
        {
            $rows[] = array( 'user_id' => (int)$r['contentobject_id'],
                             'id' => (int)$r['id'],
                             'limit_identifier' => isset( $r['limit_identifier'] ) ? (string)$r['limit_identifier'] : '',
                             'limit_value' => isset( $r['limit_value'] ) ? (string)$r['limit_value'] : '' );
        }
        return $rows;
    }

    /*!
      \return the users and user groups assigned to the current role.
    */
    function fetchUserByRole( )
    {
        $db = eZDB::instance();

        $query = "SELECT
                     ezuser_role.contentobject_id as user_id,
                     ezuser_role.limit_value,
                     ezuser_role.limit_identifier,
                     ezuser_role.id
                  FROM
                     ezuser_role
                  WHERE
                    ezuser_role.role_id = '$this->ID'";

        if ( $db->databaseName() === 'mongo' )
        {
            $userRoleArray = $db->aggregate( 'ezuser_role', [
                [ '$match'   => [ 'role_id' => (int)$this->ID ] ],
                [ '$project' => [ '_id' => 0, 'contentobject_id' => 1, 'id' => 1, 'limit_identifier' => 1, 'limit_value' => 1 ] ],
            ] );
            // Remap contentobject_id → user_id to match SQL alias
            $userRoleArray = array_map( function( $userRoleRow ) {
                $userRoleRow['user_id'] = $userRoleRow['contentobject_id'];
                return $userRoleRow;
            }, $userRoleArray );
        }
        else
        {
            $userRoleArray = $db->arrayQuery( $query );
        }
        $userRoles = array();
        foreach ( $userRoleArray as $userRole )
        {
            $role = array();
            $role['user_object'] = eZContentObject::fetch( $userRole['user_id'] );
            $role['user_role_id'] = $userRole['id'];
            $role['limit_ident'] = $userRole['limit_identifier'];
            $role['limit_value'] = $userRole['limit_value'];

            $userRoles[] = $role;
        }
        return $userRoles;
    }

    /**
     * How many users and user groups this role is assigned to, each limited assignment counted on its own.
     *
     * The pager of role/view needs the total, and a page does not contain it. With a $filter only the assignments
     * whose user or group has a name containing it count (see assignmentRows()), so an assignment whose object is
     * gone never matches a filter.
     *
     * @param string $filter
     * @return int
     */
    function assignmentCount( $filter = '' )
    {
        $filter = self::normaliseAssignmentFilter( $filter );
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            if ( $filter === '' )
                return (int)$db->count( 'ezuser_role', array( 'role_id' => (int)$this->ID ) );
            return count( self::sortAssignmentRows( $this->mongoAssignmentRows(), $filter ) );
        }
        if ( $filter === '' )
        {
            $rows = $db->arrayQuery( 'SELECT COUNT(*) AS assignment_count FROM ezuser_role WHERE role_id = ' . (int)$this->ID );
        }
        else
        {
            $rows = $db->arrayQuery( 'SELECT COUNT(*) AS assignment_count
                                      FROM ezuser_role
                                      LEFT JOIN ezcontentobject ON ezcontentobject.id = ezuser_role.contentobject_id
                                      WHERE ezuser_role.role_id = ' . (int)$this->ID . '
                                        AND ' . self::assignmentFilterSQL( $db, $filter ) );
        }
        return isset( $rows[0]['assignment_count'] ) ? (int)$rows[0]['assignment_count'] : 0;
    }

    /**
     * How many assignments of this role point to a user or group that no longer exists (its content object was
     * removed without the assignment). They are listed first on role/view, without a name, so they can be removed.
     *
     * @return int
     */
    function assignmentOrphanCount()
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $orphans = 0;
            foreach ( $this->mongoAssignmentRows() as $row )
            {
                if ( $row['object_id'] === null )
                    $orphans++;
            }
            return $orphans;
        }
        $rows = $db->arrayQuery( 'SELECT COUNT(*) AS assignment_count
                                  FROM ezuser_role
                                  LEFT JOIN ezcontentobject ON ezcontentobject.id = ezuser_role.contentobject_id
                                  WHERE ezuser_role.role_id = ' . (int)$this->ID . '
                                    AND ezcontentobject.id IS NULL' );
        return isset( $rows[0]['assignment_count'] ) ? (int)$rows[0]['assignment_count'] : 0;
    }

    /**
     * How many assignments each of the given roles has, in one query: role id => count, 0 for a role without any.
     * The role list shows it per role.
     *
     * @param array $roleIDs
     * @return array
     */
    static function assignmentCounts( $roleIDs )
    {
        $ids = array();
        foreach ( (array)$roleIDs as $id )
        {
            if ( (int)$id > 0 )
                $ids[(int)$id] = 0;
        }
        if ( !$ids )
            return array();

        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezuser_role', array(
                array( '$match' => array( 'role_id' => array( '$in' => array_keys( $ids ) ) ) ),
                array( '$group' => array( '_id' => '$role_id', 'assignment_count' => array( '$sum' => 1 ) ) ),
            ) );
            foreach ( (array)$rows as $row )
            {
                if ( isset( $ids[(int)$row['_id']] ) )
                    $ids[(int)$row['_id']] = (int)$row['assignment_count'];
            }
            return $ids;
        }

        $rows = $db->arrayQuery( 'SELECT role_id, COUNT(*) AS assignment_count
                                  FROM ezuser_role
                                  WHERE ' . $db->generateSQLINStatement( array_keys( $ids ), 'role_id', false, true, 'int' ) . '
                                  GROUP BY role_id' );
        foreach ( (array)$rows as $row )
        {
            if ( isset( $ids[(int)$row['role_id']] ) )
                $ids[(int)$row['role_id']] = (int)$row['assignment_count'];
        }
        return $ids;
    }

    /**
     * One page of the users and user groups this role is assigned to, in the form of fetchUserByRole() plus:
     *
     *  - user_id: the content object id of the assignment, also when the object is gone
     *  - user_name: the name of the user or group in the language shown ('' when it is gone)
     *  - main_node_id: the main node of the user or group, 0 when it has none (gone or in the trash)
     *  - limit_node: for a Subtree limitation the node it points to, otherwise null
     *  - limit_section: for a Section limitation the section, otherwise null
     *
     * Sorted as assignmentRows() sorts. The objects of a page come in one query, their main nodes in another and the
     * nodes of the subtree limitations in a third, so a page costs the same few queries whatever its size and however
     * many assignments the role has. fetchUserByRole() loads every assignment with its object, which the permission
     * checks need; a screen does not: a role given to thousands of users took long to draw.
     *
     * @param int $offset
     * @param int $limit
     * @param string $filter
     * @return array
     */
    function assignmentPage( $offset, $limit, $filter = '' )
    {
        return self::assignmentPageFromRows( $this->assignmentRows( $offset, $limit, $filter ) );
    }

    /**
     * The rows of one page of assignments, without objects: user_id, id, limit_identifier, limit_value, name and
     * object_id (null for an assignment whose object is gone).
     *
     * Sorted the same on every engine: the assignments whose object is gone first, then by name without regard to
     * case, then by the assignment id, so paging never drops or repeats one. An empty name comes before the others
     * (Oracle stores it as null). Upper and lower case of the letters a to z sort together on every engine; how
     * other letters (accents, umlauts) and punctuation sort is the database's collation (MySQL's general_ci puts
     * "Müller" next to "Muller" and "_" after the letters), and MongoDB, which sorts here in php, sorts them by
     * their bytes after lowering them. The name is the one stored with the object (ezcontentobject.name), which
     * is what a filter matches too.
     *
     * $filter keeps the assignments whose user or group has a name containing it, without regard to case; % and _
     * in it are matched as they are, not as wildcards.
     *
     * @param int $offset
     * @param int $limit
     * @param string $filter
     * @return array
     */
    function assignmentRows( $offset, $limit, $filter = '' )
    {
        $offset = max( 0, (int)$offset );
        $limit = max( 1, (int)$limit );
        $filter = self::normaliseAssignmentFilter( $filter );
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            // No join on this engine: the assignments of the role and the names of their objects come in two
            // queries and are sorted and filtered in php
            return array_slice( self::sortAssignmentRows( $this->mongoAssignmentRows(), $filter ), $offset, $limit );
        }

        $rows = $db->arrayQuery( 'SELECT ezuser_role.contentobject_id AS user_id, ezuser_role.id,
                                         ezuser_role.limit_identifier, ezuser_role.limit_value,
                                         ezcontentobject.id AS object_id, ezcontentobject.name
                                  FROM ezuser_role
                                  LEFT JOIN ezcontentobject ON ezcontentobject.id = ezuser_role.contentobject_id
                                  WHERE ezuser_role.role_id = ' . (int)$this->ID .
                                  ( $filter !== '' ? ' AND ' . self::assignmentFilterSQL( $db, $filter ) : '' ) . '
                                  ORDER BY CASE WHEN ezcontentobject.id IS NULL THEN 0
                                                WHEN ezcontentobject.name IS NULL OR ezcontentobject.name = \'\' THEN 1
                                                ELSE 2 END ASC,
                                           LOWER( ezcontentobject.name ) ASC,
                                           ezuser_role.id ASC',
                                 array( 'offset' => $offset, 'limit' => $limit ) );
        $result = array();
        foreach ( (array)$rows as $row )
        {
            $result[] = self::assignmentRow( $row['user_id'], $row['id'], $row['limit_identifier'], $row['limit_value'],
                                             $row['object_id'] === null || $row['object_id'] === '' ? null : $row['name'] );
        }
        return $result;
    }

    /**
     * Every assignment of this role with the name of its object, for MongoDB: two queries, no objects.
     *
     * @return array rows as assignmentRows() returns them, unsorted
     */
    protected function mongoAssignmentRows()
    {
        $db = eZDB::instance();
        $assignments = (array)$db->aggregate( 'ezuser_role', array(
            array( '$match' => array( 'role_id' => (int)$this->ID ) ),
            array( '$project' => array( '_id' => 0, 'contentobject_id' => 1, 'id' => 1, 'limit_identifier' => 1, 'limit_value' => 1 ) ),
        ) );
        $ids = array();
        foreach ( $assignments as $assignment )
            $ids[(int)$assignment['contentobject_id']] = true;

        $names = array();
        if ( $ids )
        {
            $objects = (array)$db->aggregate( 'ezcontentobject', array(
                array( '$match' => array( 'id' => array( '$in' => array_keys( $ids ) ) ) ),
                array( '$project' => array( '_id' => 0, 'id' => 1, 'name' => 1 ) ),
            ) );
            foreach ( $objects as $object )
                $names[(int)$object['id']] = isset( $object['name'] ) ? (string)$object['name'] : '';
        }

        $rows = array();
        foreach ( $assignments as $assignment )
        {
            $userID = (int)$assignment['contentobject_id'];
            $rows[] = self::assignmentRow( $userID, isset( $assignment['id'] ) ? $assignment['id'] : 0,
                                           isset( $assignment['limit_identifier'] ) ? $assignment['limit_identifier'] : '',
                                           isset( $assignment['limit_value'] ) ? $assignment['limit_value'] : '',
                                           array_key_exists( $userID, $names ) ? $names[$userID] : null );
        }
        return $rows;
    }

    /**
     * One row of assignmentRows(), the same on every engine: an empty limitation is '' (Oracle returns null for an
     * empty string) and object_id is null when the object is gone.
     *
     * @param mixed $userID
     * @param mixed $id
     * @param mixed $limitIdentifier
     * @param mixed $limitValue
     * @param string|null $name null when the object is gone
     * @return array
     */
    static function assignmentRow( $userID, $id, $limitIdentifier, $limitValue, $name )
    {
        return array( 'user_id' => (int)$userID,
                      'id' => (int)$id,
                      'limit_identifier' => (string)$limitIdentifier,
                      'limit_value' => (string)$limitValue,
                      'name' => $name === null ? null : (string)$name,
                      'object_id' => $name === null ? null : (int)$userID );
    }

    /**
     * Filters and sorts rows of assignmentRows() the way the SQL of assignmentRows() does, for an engine that
     * cannot join (MongoDB): the gone ones first, then by the lowered name, then by the assignment id. A filter
     * keeps the rows whose name contains it without regard to case, and never one whose object is gone.
     *
     * @param array $rows
     * @param string $filter
     * @return array
     */
    static function sortAssignmentRows( array $rows, $filter = '' )
    {
        $filter = self::normaliseAssignmentFilter( $filter );
        $needle = $filter === '' ? '' : self::lowerName( $filter );
        $keep = array();
        foreach ( $rows as $row )
        {
            if ( $needle !== '' && ( $row['name'] === null || strpos( self::lowerName( $row['name'] ), $needle ) === false ) )
                continue;
            $keep[] = $row;
        }
        usort( $keep, function ( $a, $b )
        {
            $goneA = $a['name'] === null ? 0 : 1;
            $goneB = $b['name'] === null ? 0 : 1;
            if ( $goneA !== $goneB )
                return $goneA <=> $goneB;
            $byName = strcmp( self::lowerName( (string)$a['name'] ), self::lowerName( (string)$b['name'] ) );
            if ( $byName !== 0 )
                return $byName < 0 ? -1 : 1;
            return (int)$a['id'] <=> (int)$b['id'];
        } );
        return $keep;
    }

    /**
     * A name lowered for sorting and filtering in php.
     *
     * @param string $name
     * @return string
     */
    static function lowerName( $name )
    {
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string)$name, 'UTF-8' ) : strtolower( (string)$name );
    }

    /**
     * A name filter as it is used and put in the address: control characters, '/', '(' and ')' become spaces (the
     * address of a view is split at '/' and an unordered parameter starts with '('), runs of spaces become one, and
     * it is cut to 100 characters.
     *
     * @param mixed $filter
     * @return string
     */
    static function normaliseAssignmentFilter( $filter )
    {
        if ( !is_scalar( $filter ) )
            return '';
        $filter = preg_replace( '#[\x00-\x1F\x7F/()]+#u', ' ', (string)$filter );
        if ( $filter === null )
            return '';
        $filter = trim( preg_replace( '#\s+#u', ' ', $filter ) );
        return function_exists( 'mb_substr' ) ? mb_substr( $filter, 0, 100, 'UTF-8' ) : substr( $filter, 0, 100 );
    }

    /**
     * The LIKE pattern of a name filter: the filter between two %, its own %, _ and the escape character ! escaped
     * with !, so they match only themselves. Written with ESCAPE '!', which every SQL engine takes (SQLite and
     * Oracle have no default escape character, and a backslash is read differently by MySQL and PostgreSQL).
     *
     * @param string $filter
     * @return string
     */
    static function assignmentFilterLikePattern( $filter )
    {
        return '%' . strtr( (string)$filter, array( '!' => '!!', '%' => '!%', '_' => '!_' ) ) . '%';
    }

    /**
     * The condition of a name filter for assignmentRows() and assignmentCount(), on the joined ezcontentobject.
     *
     * @param eZDBInterface $db
     * @param string $filter
     * @return string
     */
    protected static function assignmentFilterSQL( $db, $filter )
    {
        return "LOWER( ezcontentobject.name ) LIKE LOWER( '" . $db->escapeString( self::assignmentFilterLikePattern( $filter ) ) . "' ) ESCAPE '!'";
    }

    /**
     * Turns rows of assignmentRows() into the entries of assignmentPage(), with the objects, main nodes and
     * limitation nodes of all rows fetched at once.
     *
     * @param array $rows
     * @return array
     */
    static function assignmentPageFromRows( array $rows )
    {
        if ( !$rows )
            return array();

        $db = eZDB::instance();
        $objectIDs = array();
        $limitNodeIDs = array();
        foreach ( $rows as $row )
        {
            if ( $row['object_id'] !== null )
                $objectIDs[(int)$row['user_id']] = (int)$row['user_id'];
            $nodeID = self::subtreeLimitationNodeID( $row['limit_identifier'], $row['limit_value'] );
            if ( $nodeID )
                $limitNodeIDs[$nodeID] = $nodeID;
        }

        $objects = $objectIDs ? (array)eZContentObject::fetchIDArray( array_values( $objectIDs ) ) : array();

        $mainNodeIDs = array();
        if ( $objectIDs )
        {
            if ( $db->databaseName() === 'mongo' )
            {
                $treeRows = (array)$db->aggregate( 'ezcontentobject_tree', array(
                    array( '$match' => array( 'contentobject_id' => array( '$in' => array_values( $objectIDs ) ) ) ),
                    array( '$project' => array( '_id' => 0, 'contentobject_id' => 1, 'node_id' => 1, 'main_node_id' => 1 ) ),
                ) );
            }
            else
            {
                $treeRows = (array)$db->arrayQuery( 'SELECT contentobject_id, node_id, main_node_id
                                                     FROM ezcontentobject_tree
                                                     WHERE ' . $db->generateSQLINStatement( array_values( $objectIDs ), 'contentobject_id', false, true, 'int' ) );
            }
            foreach ( $treeRows as $treeRow )
            {
                if ( (int)$treeRow['node_id'] === (int)$treeRow['main_node_id'] )
                    $mainNodeIDs[(int)$treeRow['contentobject_id']] = (int)$treeRow['main_node_id'];
            }
        }

        $limitNodes = array();
        if ( $limitNodeIDs )
        {
            $fetched = eZContentObjectTreeNode::fetch( array_values( $limitNodeIDs ) );
            if ( $fetched instanceof eZContentObjectTreeNode )
                $fetched = array( $fetched );
            foreach ( (array)$fetched as $node )
            {
                if ( $node instanceof eZContentObjectTreeNode )
                    $limitNodes[(int)$node->attribute( 'node_id' )] = $node;
            }
        }

        $page = array();
        foreach ( $rows as $row )
        {
            $userID = (int)$row['user_id'];
            $object = null;
            if ( $row['object_id'] !== null )
            {
                // An object the language filter of fetchIDArray() leaves out (not translated to a language shown
                // and not always available) is fetched on its own; that is rare for users and groups
                $object = isset( $objects[$userID] ) ? $objects[$userID] : eZContentObject::fetch( $userID );
            }
            $nodeID = self::subtreeLimitationNodeID( $row['limit_identifier'], $row['limit_value'] );
            $section = null;
            if ( !$nodeID && strtolower( $row['limit_identifier'] ) === 'section' && (int)$row['limit_value'] > 0 )
                $section = eZSection::fetch( (int)$row['limit_value'] );

            $page[] = array( 'user_object' => $object instanceof eZContentObject ? $object : null,
                             'user_role_id' => $row['id'],
                             'limit_ident' => $row['limit_identifier'],
                             'limit_value' => $row['limit_value'],
                             'user_id' => $userID,
                             // The name in the language shown, as fetchIDArray() joined it: the template reading
                             // user_object.name would ask the database once for every user or group of the page
                             'user_name' => $object instanceof eZContentObject ? ( $object->Name !== null && $object->Name !== '' ? (string)$object->Name : (string)$object->attribute( 'name' ) ) : '',
                             'main_node_id' => isset( $mainNodeIDs[$userID] ) ? $mainNodeIDs[$userID] : 0,
                             'limit_node' => $nodeID && isset( $limitNodes[$nodeID] ) ? $limitNodes[$nodeID] : null,
                             'limit_section' => $section instanceof eZSection ? $section : null );
        }
        return $page;
    }

    /**
     * The node a Subtree limitation points to: the last element of its path string (/1/2/42/ gives 42), or 0 for
     * any other limitation.
     *
     * @param string $limitIdentifier
     * @param string $limitValue
     * @return int
     */
    static function subtreeLimitationNodeID( $limitIdentifier, $limitValue )
    {
        if ( strtolower( (string)$limitIdentifier ) !== 'subtree' )
            return 0;
        $parts = array_values( array_filter( explode( '/', (string)$limitValue ), 'strlen' ) );
        return $parts ? (int)end( $parts ) : 0;
    }

    static function fetchRolesByLimitation( $limit_identifier, $limit_value )
    {
        $db = eZDB::instance();
        $limit_identifier = $db->databaseName() === 'mongo' ? $limit_identifier : $db->escapeString( $limit_identifier );
        $limit_value = $db->databaseName() === 'mongo' ? $limit_value : $db->escapeString( $limit_value );
        $query = "SELECT DISTINCT
                     ezuser_role.role_id as role_id,
                     ezuser_role.contentobject_id as user_id
                  FROM
                     ezuser_role
                  WHERE
                     ezuser_role.limit_value = '$limit_value' AND
                     LOWER( ezuser_role.limit_identifier ) = LOWER( '$limit_identifier' )";

        if ( $db->databaseName() === 'mongo' )
        {
            $userRoleArray = $db->aggregate( 'ezuser_role', [
                [ '$match'   => [ 'limit_value' => $limit_value,
                                 // stored as 'Section' or 'Subtree', asked for as 'section': compared without case
                                 'limit_identifier' => [ '$regex' => '^' . preg_quote( $limit_identifier, '/' ) . '$', '$options' => 'i' ] ] ],
                [ '$project' => [ '_id' => 0, 'contentobject_id' => 1, 'role_id' => 1 ] ],
            ] );
            $userRoleArray = array_map( function( $userRoleRow ) {
                $userRoleRow['user_id'] = $userRoleRow['contentobject_id'];
                return $userRoleRow;
            }, $userRoleArray );
        }
        else
        {
            $userRoleArray = $db->arrayQuery( $query );
        }
        $userRoles = array();
        foreach ( $userRoleArray as $userRole )
        {
            $role = array();
            $role['user'] = eZContentObject::fetch( $userRole['user_id'] );
            $role['role'] = eZRole::fetch( $userRole['role_id'] );
            $userRoles[] = $role;
        }
        return $userRoles;
    }

    /*!
     Fetches the role identified by the role ID \a $roleID and returns it.
     \param $version Which version to fetch, 0 is the published one. Temporary versions get
      the id of the role.
    */
    static function fetch( $roleID, $version = 0 )
    {
        if ( $version != 0 )
        {
            // MongoDB: fetchObjectList mismatches integer version field — bypass it
            $db = eZDB::instance();
            if ( $db->databaseName() === 'mongo' )
            {
                $roleRows = $db->aggregate( 'ezrole', [
                    [ '$match' => [ 'version' => (int)$version ] ],
                    [ '$sort'  => [ 'id' => 1 ] ],
                    [ '$limit' => 1 ],
                ] );
                return !empty( $roleRows ) ? new eZRole( $roleRows[0] ) : null;
            }
            return eZPersistentObject::fetchObject( eZRole::definition(),
                                                    null, array( 'version' => $version ), true );
        }
        return eZPersistentObject::fetchObject( eZRole::definition(),
                                                null, array('id' => $roleID ), true );
    }

    /*!
     Fetches the role identified by the role name \a $roleName and returns it.
     \param $version Which version to fetch, 0 is the published one and 1 is the temporary.
    */
    static function fetchByName( $roleName, $version = 0 )
    {
        return eZPersistentObject::fetchObject( eZRole::definition(),
                                                null, array( 'name' => $roleName,
                                                             'version' => $version ), true );
    }

    static function fetchList( $tempVersions = false )
    {
        if ( !$tempVersions )
        {
            return eZPersistentObject::fetchObjectList( eZRole::definition(),
                                                        null, array( 'version' => '0'), null,null,
                                                        true );
        }
        else
        {
            return eZPersistentObject::fetchObjectList( eZRole::definition(),
                                                        null, array( 'version' => array( '>', '0') ), null,null,
                                                        true);
        }
    }

    /**
     * The columns the role list may be sorted on.
     *
     * The keys are what a url may say. Nothing outside this table reaches the
     * query, so the value can come straight off the address bar.
     *
     * @return array
     */
    /**
     * The page sizes the role list offers, from
     * site.ini [RoleSettings] RolesPerPageList.
     *
     * @return int[]
     */
    static function pageSizes()
    {
        $ini = eZINI::instance( 'site.ini' );

        $sizes = $ini->hasVariable( 'RoleSettings', 'RolesPerPageList' )
               ? (array)$ini->variable( 'RoleSettings', 'RolesPerPageList' )
               : array();

        $clean = array();
        foreach ( $sizes as $size )
        {
            $size = (int)$size;
            if ( $size > 0 && !in_array( $size, $clean, true ) )
                $clean[] = $size;
        }

        // Emptied or filled with nonsense, this still has to answer with a
        // usable page size rather than none at all.
        return $clean ? $clean : array( 10, 25, 50 );
    }

    static function sortColumnsForList()
    {
        return array( 'id' => 'id', 'name' => 'name' );
    }

    /**
     * @param int $offset
     * @param int $limit
     * @param bool $asObject
     * @param bool $ignoreTemp
     * @param bool $ignoreNew
     * @param string|false $sortField one of sortColumnsForList(); anything else
     *        sorts by name, which is what this has always done
     * @param string $sortOrder 'asc' or 'desc'
     */
    static function fetchByOffset( $offset, $limit, $asObject = true, $ignoreTemp = false, $ignoreNew = true,
                                   $sortField = false, $sortOrder = 'asc' )
    {

        if ( $ignoreTemp && $ignoreNew )
            $igTemp = array( 'version' => '0',
                             'is_new' => '0' );
        elseif ( $ignoreTemp )
            $igTemp = array( 'version' => '0' );
        elseif ( $ignoreNew )
            $igTemp = array( 'is_new' => '0' );
        else
            $igTemp = null;

        $columns = self::sortColumnsForList();
        $column  = ( is_string( $sortField ) && isset( $columns[$sortField] ) ) ? $columns[$sortField] : 'name';
        // Lower case deliberately: fetchObjectList() tests the direction with
        // $sort_type == "desc", so anything else - 'DESC' included - is taken
        // as ascending, silently and with no error.
        $order   = ( strtolower( (string)$sortOrder ) === 'desc' ) ? 'desc' : 'asc';

        // id is the tie break, so that two roles of the same name keep a stable
        // order between queries and paging cannot drop or repeat one.
        $sorting = array( $column => $order );
        if ( $column !== 'id' )
            $sorting['id'] = 'asc';

        return eZPersistentObject::fetchObjectList( eZRole::definition(),
                                                    null,
                                                    $igTemp,
                                                    $sorting,
                                                    array( 'offset' => $offset, 'length' => $limit ),
                                                    $asObject );
    }

    /**
     * Fetches the count of created roles
     *
     * @static
     * @param boolean $ignoreNew Wether to ignore draft roles
     *
     * @return int
     */
    static function roleCount( $ignoreNew = true )
    {
        $conds = array( 'version' => 0 );
        if ( $ignoreNew === true )
        {
            $conds['is_new'] = 0;
        }
        return eZPersistentObject::count( eZRole::definition(), $conds );
    }

    /*!
     Sets caching of policies to off for this role.
    */
    function turnOffCaching()
    {
        $this->CachePolicies = false;
    }

    /*!
     Sets caching of policies to on for this role.
    */
    function turnOnCaching()
    {
        $this->CachePolicies = true;
    }


    /// \privatesection
    public $ID;
    public $Name;
    public $Modules;
    public $Functions;
    public $LimitValue;
    public $LimitIdentifier;
    public $UserRoleID;
    public $PolicyArray;
    public $Sets;
    public $Policies;
    public $AccessArray;
    public $CachePolicies = true;
    public $Version;
    public $IsNew;
}

?>
