<?php
/**
 * The code of kernel/role/policyedit.php, moved into a class (#207 stage 1). The file kernel/role/policyedit.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/role/policyedit.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace
{
if ( !function_exists( 'expModuleViewRolePolicyEditProcessDropdownLimitations' ) ) {
/**
 * Applies the POST submitted limitations as found in the dropdowns
 * @param eZPolicy $policy
 * @param string $currentModule
 * @param string $currentFunction
 * @param array $currentFunctionLimitations
 *
 * @return bool True if limitations were found, false otherwise
 */
function expModuleViewRolePolicyEditProcessDropdownLimitations( &$policy, $currentModule, $currentFunction, $currentFunctionLimitations )
{
    $hasLimitation = false;

    $http = eZHTTPTool::instance();

    $db = eZDB::instance();
    $db->begin();
    try
    {

        foreach ( $currentFunctionLimitations as $functionLimitation )
        {
            if ( $http->hasPostVariable( $functionLimitation['name'] ) and
                $functionLimitation['name'] != 'Node' and
                $functionLimitation['name'] != 'Subtree' )
            {
                $limitationValueList = \eZPolicyLimitation::validValues( $functionLimitation, $http->postVariable( $functionLimitation['name'] ) );

                if ( $limitationValueList && !in_array( '-1', $limitationValueList ) )
                {
                    $hasLimitation = true;
                    $policyLimitation = eZPolicyLimitation::createNew( $policy->attribute( 'id' ),
                                                                       $functionLimitation['name'] );
                    foreach ( $limitationValueList as $limitationValue )
                    {
                        eZPolicyLimitationValue::createNew( $policyLimitation->attribute( 'id' ), $limitationValue );
                    }
                }
            }
        }

    }
    catch ( \Throwable $e )
    {
        // nothing of a transaction that failed half way is committed by a later commit()
        if ( $db->transactionCounter() > 0 )
            $db->rollback();
        throw $e;
    }
    $db->commit();

    return $hasLimitation;
}
}
}

namespace Exponential\View\Kernel\Role
{

class Policyedit extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];
        $policyID = $Params['PolicyID'];

        // A policy that does not exist is "not available" (it was a fatal error: the id was read before the check)
        $policy = ( is_scalar( $policyID ) && ctype_digit( (string)$policyID ) && \eZPolicy::fetch( (int)$policyID ) )
                ? \eZPolicy::fetchTemporaryCopy( (int)$policyID ) : null;
        if ( !$policy instanceof \eZPolicy )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }
        $policyID = $policy->attribute( 'id' );
        $originalPolicyID = $policy->attribute( 'original_id' );

        $currentModule = $policy->attribute( 'module_name' );
        $currentFunction = $policy->attribute( 'function_name' );
        $roleID = $policy->attribute( 'role_id' );
        $role = \eZRole::fetch( $roleID );
        $roleName = $role->attribute( 'name' );
        $limitationValueList = $policy->limitationList();
        $nodeList = array();
        $subtreeList = array();

        if ( $currentModule == '*' )
        {
            $functions = array();
        }
        else
        {
            $mod = \eZModule::exists( $currentModule );
            $functions = $mod->attribute( 'available_functions' );
        }
        $currentFunctionLimitations = array();
        if ( isset( $functions[$currentFunction] ) && $functions[$currentFunction] )
        {
            foreach ( \eZContentObjectStateGroup::withStoredLimitation( $functions[$currentFunction], $policyID ) as $key => $limitation )
            {
                if ( ( count( $limitation['values'] ) == 0 ) && array_key_exists( 'class', $limitation ) )
                {
                    $obj = new $limitation['class']( array() );
                    $limitationValueList = call_user_func_array( array( $obj, $limitation['function'] ), $limitation['parameter'] );
                    $limitationValueArray = array();
                    foreach ( $limitationValueList as $limitationValue )
                    {
                        $limitationValuePair = array();
                        $limitationValuePair['Name'] = $limitationValue['name'];
                        $limitationValuePair['value'] = $limitationValue['id'];
                        $limitationValueArray[] = $limitationValuePair;
                    }
                    $limitation['values'] = $limitationValueArray;
                }
                $currentFunctionLimitations[ $key ] = $limitation;
            }
        }

        $http = \eZHTTPTool::instance();
        if ( $http->hasPostVariable( 'DeleteNodeButton' ) )
        {
            expModuleViewRolePolicyEditProcessDropdownLimitations( $policy, $currentModule, $currentFunction, $currentFunctionLimitations );

            if ( $http->hasPostVariable( 'DeleteNodeIDArray' ) )
            {
                $deletedIDList = $http->postVariable( 'DeleteNodeIDArray' );

                $db = \eZDB::instance();
                $db->begin();
                try
                {
                    foreach ( $deletedIDList as $deletedID )
                    {
                        \eZPolicyLimitationValue::removeByValue( $deletedID, $policyID );
                    }
                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();
            }

            /* Clean up policy cache */
            \eZUser::cleanupCache();
        }

        if ( $http->hasPostVariable( 'DeleteSubtreeButton' ) )
        {
            expModuleViewRolePolicyEditProcessDropdownLimitations( $policy, $currentModule, $currentFunction, $currentFunctionLimitations );

            // store the temporary policy
            if ( $http->hasPostVariable( 'DeleteSubtreeIDArray' ) )
            {
                $deletedIDList = $http->postVariable( 'DeleteSubtreeIDArray' );

                $db = \eZDB::instance();
                $db->begin();
                try
                {
                    foreach ( $deletedIDList as $deletedID )
                    {
                        $subtree = \eZContentObjectTreeNode::fetch( $deletedID, false, false );
                        $path = $subtree['path_string'];
                        \eZPolicyLimitationValue::removeByValue( $path, $policyID );
                    }
                }
                catch ( \Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
                $db->commit();
            }

            /* Clean up policy cache */
            \eZUser::cleanupCache();
        }

        // Fetch node limitations
        $nodeIDList = array();
        $nodeLimitation = \eZPolicyLimitation::fetchByIdentifier( $policyID, 'Node' );
        if ( $nodeLimitation != null )
        {
            $nodeLimitationID = $nodeLimitation->attribute( 'id' );
            $nodeLimitationValues = \eZPolicyLimitationValue::fetchList( $nodeLimitationID );
            foreach ( $nodeLimitationValues as $nodeLimitationValue )
            {
                $nodeID = $nodeLimitationValue->attribute( 'value' );
                $nodeIDList[] = $nodeID;
                $node = \eZContentObjectTreeNode::fetch( $nodeID );
                $nodeList[] = $node;
            }
        }

        // Fetch subtree limitations
        $subtreeLimitation = \eZPolicyLimitation::fetchByIdentifier( $policyID, 'Subtree' );
        if ( $subtreeLimitation != null )
        {
            $subtreeLimitationID = $subtreeLimitation->attribute('id');
            $subtreeLimitationValues = \eZPolicyLimitationValue::fetchList( $subtreeLimitationID );
            foreach ( $subtreeLimitationValues as $subtreeLimitationValue )
            {
                $subtreePath = $subtreeLimitationValue->attribute( 'value' );
                $subtreeObject = \eZContentObjectTreeNode::fetchByPath( $subtreePath );
                if ( $subtreeObject )
                {
                    $subtreeID = $subtreeObject->attribute( 'node_id' );
                    if ( !isset( $subtreeIDList ) )
                        $subtreeIDList = array();
                    $subtreeIDList[] = $subtreeID;
                    $subtree = \eZContentObjectTreeNode::fetch( $subtreeID );
                    $subtreeList[] = $subtree;
                }
            }
        }

        $http->setSessionVariable( 'DisableRoleCache', 1 );

        if ( $http->hasPostVariable( 'DiscardChange' ) )
        {
            $policy->removeThis();
            $Module->redirectTo( $Module->functionURI( 'edit' ) . '/' . $roleID . '/' );
        }
        if ( $http->hasPostVariable( 'UpdatePolicy' ) )
        {
            // Set flag for audit role-change. If true audit will be processed after applying
            $http->setSessionVariable( 'RoleWasChanged', true );

            $hasNodeLimitation = false;
            $hasLimitation = false;
            $db = \eZDB::instance();
            $db->begin();
            try
            {
                $limitationList = \eZPolicyLimitation::fetchByPolicyID( $policyID );
                foreach ( $limitationList as $limitation )
                {
                    $limitationID = $limitation->attribute( 'id' );
                    $limitationIdentifier = $limitation->attribute( 'identifier' );
                    if ( $limitationIdentifier != 'Node' and $limitationIdentifier != 'Subtree' )
                        \eZPolicyLimitation::removeByID( $limitationID );
                    if ( $limitationIdentifier == 'Node' )
                    {
                        $nodeLimitationValues = \eZPolicyLimitationValue::fetchList( $limitationID );
                        if ( $nodeLimitationValues != null )
                            $hasNodeLimitation = true;
                        else
                            \eZPolicyLimitation::removeByID( $limitationID );
                    }

                    if ( $limitationIdentifier == 'Subtree' )
                    {
                        $nodeLimitationValues = \eZPolicyLimitationValue::fetchList( $limitationID );
                        if ( $nodeLimitationValues != null )
                            $hasLimitation = true;
                        else
                            \eZPolicyLimitation::removeByID( $limitationID );

                    }
                }

                if ( expModuleViewRolePolicyEditProcessDropdownLimitations( $policy, $currentModule, $currentFunction, $currentFunctionLimitations ) === true )
                    $hasLimitation = true;

                $policy->store();

                // Nothing the editor could not grant (site.ini [RoleSettings] PreventPrivilegeEscalation): a change that
                // makes the policy broader than the editor's own access is dropped and the policy stays as it was
                $grantCheck = \expRoleGrantCheck::forCurrentUser();
                $grant = $grantCheck ? \expRoleGrantCheck::grantOf( $policy ) : null;
                if ( $grant && !$grantCheck->covers( $grant['module'], $grant['function'], $grant['limitations'] ) )
                {
                    $db->commit();
                    \expRoleGrantCheck::remember( 'policy', array( $grant ) );
                    $policy->removeThis();
                    return $this->viewResult( null, $Module->redirectTo( $Module->functionURI( 'edit' ) . '/' . $roleID . '/' ) );
                }

                // Replace the real edited policy with the temporary one
                $policy->saveTemporary();
            }
            catch ( \Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();

            /* Clean up policy cache */
            \eZUser::cleanupCache();

            $Module->redirectTo( $Module->functionURI( 'edit' ) . '/' . $roleID . '/');
        }

        if ( $http->hasPostVariable( 'BrowseLimitationNodeButton' ) )
        {
            expModuleViewRolePolicyEditProcessDropdownLimitations( $policy, $currentModule, $currentFunction, $currentFunctionLimitations );
            \eZContentBrowse::browse( array( 'action_name' => 'FindLimitationNode',
                                            'content' => array( 'policy_id' => $originalPolicyID ),
                                            'from_page' => '/role/policyedit/' . $originalPolicyID ),
                                     $Module );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        if ( $http->hasPostVariable( 'BrowseLimitationSubtreeButton' ) )
        {
            expModuleViewRolePolicyEditProcessDropdownLimitations( $policy, $currentModule, $currentFunction, $currentFunctionLimitations );
            \eZContentBrowse::browse( array( 'action_name' => 'FindLimitationSubtree',
                                            'content' => array( 'policy_id' => $originalPolicyID ),
                                            'from_page' => '/role/policyedit/' . $originalPolicyID ),
                                     $Module );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        if ( $http->hasPostVariable( 'SelectedNodeIDArray' ) and
             $http->postVariable( 'BrowseActionName' ) == 'FindLimitationNode' and
             !$http->hasPostVariable( 'BrowseCancelButton' ) )
        {
            $db = \eZDB::instance();
            $db->begin();
            try
            {
                $limitationList = \eZPolicyLimitation::fetchByPolicyID( $policyID );

                // Remove other limitations. When the policy is applied to node, no other constraints needed.
                // Removes limitations only from a DropList if it is specified in the module.
                if ( isset( $currentFunctionLimitations['Node']['DropList'] ) )
                {
                    $dropList = $currentFunctionLimitations['Node']['DropList'];
                    foreach ( $limitationList as $limitation )
                    {
                        $limitationID = $limitation->attribute( 'id' );
                        $limitationIdentifier = $limitation->attribute( 'identifier' );
                        if ( in_array( $limitationIdentifier, $dropList ) )
                        {
                            \eZPolicyLimitation::removeByID( $limitationID );
                        }
                    }
                }
                else
                {
                    foreach ( $limitationList as $limitation )
                    {
                        $limitationID = $limitation->attribute( 'id' );
                        $limitationIdentifier = $limitation->attribute( 'identifier' );
                        if ( $limitationIdentifier != 'Node' and $limitationIdentifier != 'Subtree' )
                            \eZPolicyLimitation::removeByID( $limitationID );
                    }
                }

            }
            catch ( \Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();

            $selectedNodeIDList = $http->postVariable( 'SelectedNodeIDArray' );

            if ( $nodeLimitation == null )
                $nodeLimitation = \eZPolicyLimitation::createNew( $policyID, 'Node' );
            foreach ( $selectedNodeIDList as $nodeID )
            {
                if ( !in_array( $nodeID, $nodeIDList ) )
                {
                    $nodeLimitationValue = \eZPolicyLimitationValue::createNew( $nodeLimitation->attribute( 'id' ),  $nodeID );
                    $node = \eZContentObjectTreeNode::fetch( $nodeID );
                    $nodeList[] = $node;
                }
            }
        }

        if ( $http->hasPostVariable( 'SelectedNodeIDArray' ) and
             $http->postVariable( 'BrowseActionName' ) == 'FindLimitationSubtree' and
             !$http->hasPostVariable( 'BrowseCancelButton' ) )
        {
            $selectedSubtreeIDList = $http->postVariable( 'SelectedNodeIDArray' );

            $db = \eZDB::instance();
            $db->begin();
            try
            {
                if ( $subtreeLimitation == null )
                    $subtreeLimitation = \eZPolicyLimitation::createNew( $policyID, 'Subtree' );

                foreach ( $selectedSubtreeIDList as $nodeID )
                {
                    if ( !isset( $subtreeIDList ) or !in_array( $nodeID, $subtreeIDList ) )
                    {
                        $subtree = \eZContentObjectTreeNode::fetch( $nodeID );
                        $pathString = $subtree->attribute( 'path_string' );
                        $policyLimitationValue = \eZPolicyLimitationValue::createNew( $subtreeLimitation->attribute( 'id' ),  $pathString );
                        $subtreeList[] = $subtree;
                    }
                }
            }
            catch ( \Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();
        }

        $currentLimitationList = array();
        foreach ( $currentFunctionLimitations as $currentFunctionLimitation )
        {
            $currentLimitationList[$currentFunctionLimitation['name']] = '-1';
        }

        $limitationList = \eZPolicyLimitation::fetchByPolicyID( $policyID );
        foreach ( $limitationList as $limitation )
        {
            $limitationID = $limitation->attribute( 'id' );
            $limitationIdentifier = $limitation->attribute( 'identifier' );
            $limitationValueList = \eZPolicyLimitationValue::fetchList( $limitationID );
            $valueList = array();
            foreach ( $limitationValueList as $limitationValue )
            {
                $valueList[] = $limitationValue->attribute( 'value' );
            }
            $currentLimitationList[$limitationIdentifier] = $valueList;
        }

        $Module->setTitle( 'Edit policy' );
        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'Module', $Module );
        $tpl->setVariable( 'current_function', $currentFunction );
        $tpl->setVariable( 'role_id', $roleID );
        $tpl->setVariable( 'role_name', $roleName );
        $tpl->setVariable( 'current_module', $currentModule );
        $tpl->setVariable( 'function_limitations', $currentFunctionLimitations );
        $tpl->setVariable( 'policy_id', $originalPolicyID );
        $tpl->setVariable( 'policy_limitation_list', $limitationValueList );
        $tpl->setVariable( 'node_list', $nodeList );
        $tpl->setVariable( 'subtree_list', $subtreeList );
        $tpl->setVariable( 'current_limitation_list', $currentLimitationList );

        $Result = array();

        $Result['path'] = array( array( 'url' => false,
                                        'text' => \ezpI18n::tr( 'kernel/role', 'Editing policy' ) ) );
        $Result['content'] = $tpl->fetch( 'design:role/policyedit.tpl' );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
