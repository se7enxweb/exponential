<?php
/**
 * The code of kernel/content/copy.php, moved into a class (#207 stage 1). The file kernel/content/copy.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/copy.php:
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
if ( !function_exists( 'expModuleViewContentCopyCopyObject' ) ) {
/*!
 Copy the specified object to a given node
*/
function expModuleViewContentCopyCopyObject( $Module, $object, $allVersions, $newParentNodeID )
{
    if ( !$newParentNodeID )
        return $Module->redirectToView( 'view', array( 'full', 2 ) );

    // check if we can create node under the specified parent node
    if( ( $newParentNode = eZContentObjectTreeNode::fetch( $newParentNodeID ) ) === null )
        return $Module->redirectToView( 'view', array( 'full', 2 ) );

    $classID = $object->attribute('contentclass_id');

    if ( !$newParentNode->checkAccess( 'create', $classID ) )
    {
        $objectID = $object->attribute( 'id' );
        eZDebug::writeError( "Cannot copy object $objectID to node $newParentNodeID, " .
                               "the current user does not have create permission for class ID $classID",
                             'content/copy' );
        return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );
    }

    $db = eZDB::instance();
    $db->begin();
    try
    {
        $newObject = $object->copy( $allVersions );
        // We should reset section that will be updated in updateSectionID().
        // If sectionID is 0 then the object has been newly created
        $newObject->setAttribute( 'section_id', 0 );
        $newObject->store();

        $curVersion        = $newObject->attribute( 'current_version' );
        $curVersionObject  = $newObject->attribute( 'current' );
        $newObjAssignments = $curVersionObject->attribute( 'node_assignments' );
        unset( $curVersionObject );

        // remove old node assignments
        foreach( $newObjAssignments as $assignment )
        {
            $assignment->purge();
        }

        // and create a new one
        $nodeAssignment = eZNodeAssignment::create( array(
                                                         'contentobject_id' => $newObject->attribute( 'id' ),
                                                         'contentobject_version' => $curVersion,
                                                         'parent_node' => $newParentNodeID,
                                                         'is_main' => 1
                                                         ) );
        $nodeAssignment->store();

        // publish the newly created object
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $newObject->attribute( 'id' ),
                                                                  'version'   => $curVersion ) );
        // Update "is_invisible" attribute for the newly created node.
        $newNode = $newObject->attribute( 'main_node' );
        eZContentObjectTreeNode::updateNodeVisibility( $newNode, $newParentNode );

    }
    catch ( \Throwable $e )
    {
        // nothing of a transaction that failed half way is committed by a later commit()
        if ( $db->transactionCounter() > 0 )
            $db->rollback();
        throw $e;
    }
    $db->commit();

    // Audit (doc/eng-us/bc/6.0/audit.md, content.node.copy)
    if ( class_exists( 'expAuditHook' ) )
        expAuditHook::emit( 'content.node.copy', function () use ( $object, $newObject, $newNode, $newParentNode ) {
            return array( 'object' => expAuditHook::node( $object->attribute( 'main_node' ) ) ?: expAuditHook::object( $object ),
                          'target' => expAuditHook::node( $newParentNode ),
                          'after' => array( 'node' => $newNode ? (int)$newNode->attribute( 'node_id' ) : null,
                                            'object_id' => (int)$newObject->attribute( 'id' ) ) );
        } );
    return $Module->redirectToView( 'view', array( 'full', $newParentNodeID ) );
}
}

if ( !function_exists( 'expModuleViewContentCopyBrowse' ) ) {
/*!
Browse for node to place the object copy into
*/
function expModuleViewContentCopyBrowse( $Module, $object )
{
    if ( $Module->hasActionParameter( 'LanguageCode' ) )
        $languageCode = $Module->actionParameter( 'LanguageCode' );
    else
    {
        $languageCode = false;
    }

    $objectID = $object->attribute( 'id' );
    $node     = $object->attribute( 'main_node' );
    $class    = $object->contentClass();

    $ignoreNodesSelect = array();
    $ignoreNodesClick = array();
    foreach ( $object->assignedNodes( false ) as $element )
    {
        $ignoreNodesSelect[] = $element['node_id'];
        $ignoreNodesClick[]  = $element['node_id'];
    }
    $ignoreNodesSelect = array_unique( $ignoreNodesSelect );
    $ignoreNodesClick = array_unique( $ignoreNodesClick );

    $viewMode = 'full';
    if ( $Module->hasActionParameter( 'ViewMode' ) )
        $viewMode = $Module->actionParameter( 'ViewMode' );


    $sourceParentNodeID = $node->attribute( 'parent_node_id' );
    eZContentBrowse::browse( array( 'action_name' => 'CopyNode',
                                    'description_template' => 'design:content/browse_copy_node.tpl',
                                    'keys' => array( 'class' => $class->attribute( 'id' ),
                                                     'class_id' => $class->attribute( 'identifier' ),
                                                     'classgroup' => $class->attribute( 'ingroup_id_list' ),
                                                     'section' => $object->attribute( 'section_id' ) ),
                                    'ignore_nodes_select' => $ignoreNodesSelect,
                                    'ignore_nodes_click'  => $ignoreNodesClick,
                                    'persistent_data' => array( 'ObjectID' => $objectID ),
                                    'permission' => array( 'access' => 'create', 'contentclass_id' => $class->attribute( 'id' ) ),
                                    'content' => array( 'object_id' => $objectID,
                                                        'object_version' => $object->attribute( 'current_version' ),
                                                        'object_language' => $languageCode ),
                                    'start_node' => $sourceParentNodeID,
                                    'cancel_page' => $Module->redirectionURIForModule( $Module, 'view',
                                                                                       array( $viewMode, $sourceParentNodeID, $languageCode ) ),
                                    'from_page' => "/content/copy" ),
                             $Module );
}
}

if ( !function_exists( 'expModuleViewContentCopyChooseObjectVersions' ) ) {
/*!
Redirect to the page that lets a user to choose which versions to copy:
either all version or the current one.
*/
function expModuleViewContentCopyChooseObjectVersions( $Module, &$Result, $object )
{
        $tpl = eZTemplate::factory();
        $tpl->setVariable( 'object', $object );
        $tpl->setVariable( 'selected_node_id', \Exponential\View\Kernel\Content\Copy::selectedNodeID( eZContentBrowse::result( $Module->currentAction() ) ) );
        $Result['content'] = $tpl->fetch( 'design:content/copy.tpl' );
        $Result['path'] = array( array( 'url' => false,
                                        'text' => ezpI18n::tr( 'kernel/content', 'Content' ) ),
                                 array( 'url' => false,
                                        'text' => ezpI18n::tr( 'kernel/content', 'Copy' ) ) );
}
}
}

namespace Exponential\View\Kernel\Content
{

class Copy extends \Exponential\Runnable\ModuleView
{
    /**
     * The node ID chosen in the browse page, or false when the result is empty or not a positive integer
     * (eZContentBrowse::result() is false when nothing was selected).
     *
     * @param mixed $browseResult
     * @return int|false
     */
    public static function selectedNodeID( $browseResult )
    {
        if ( !is_array( $browseResult ) || !isset( $browseResult[0] ) || !is_numeric( $browseResult[0] ) )
            return false;
        $nodeID = (int)$browseResult[0];
        return $nodeID > 0 ? $nodeID : false;
    }

    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];
        $ObjectID = $Params['ObjectID'];

        $http = \eZHTTPTool::instance();

        if ( $http->hasPostVariable( 'BrowseCancelButton' ) )
        {
            if ( $http->hasPostVariable( 'BrowseCancelURI' ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectTo( $http->postVariable( 'BrowseCancelURI' ) ) );
            }
        }

        if ( $ObjectID === null )
        {
            // ObjectID is returned after browsing
            $ObjectID = $http->postVariable( 'ObjectID' );
        }

        $object = \eZContentObject::fetch( $ObjectID );

        if ( $object === null )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );

        if ( !$object->attribute( 'can_read' ) )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );

        if ( $Module->isCurrentAction( 'Cancel' ) )
        {
            $mainParentNodeID = $object->attribute( 'main_parent_node_id' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'view', array( 'full', $mainParentNodeID ) ) );
        }

        $contentINI = \eZINI::instance( 'content.ini' );




        /*
         Object copying logic in pseudo-code:

         $targetNodeID = browse();
         $versionsToCopy = fetchObjectVersionsToCopyFromContentINI();
         if ( $versionsToCopy != 'user-defined' )
            $versionsToCopy = askUserAboutVersionsToCopy();
         copyObject( $object, $versionsToCopy, $targeNodeID );

         Action parameters:

         1. initially:                                   null
         2. when user has selected the target node:     'CopyNode'
         3. when/if user has selected versions to copy: 'Copy' or 'Cancel'
        */

        $versionHandling = $contentINI->variable( 'CopySettings', 'VersionHandling' );
        $chooseVersions = ( $versionHandling == 'user-defined' );
        if( $chooseVersions )
            $allVersions = ( $Module->actionParameter( 'VersionChoice' ) == 1 ) ? true : false;
        else
            $allVersions = ( $versionHandling == 'last-published' ) ? false : true;

        if ( $Module->isCurrentAction( 'Copy' ) )
        {
            // actually do copying after a user has selected object versions to copy
            $newParentNodeID = $http->postVariable( 'SelectedNodeID' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  expModuleViewContentCopyCopyObject( $Module, $object, $allVersions, $newParentNodeID ) );
        }
        else if ( $Module->isCurrentAction( 'CopyNode' ) )
        {
            // we get here after a user selects target node to place the source object under;
            // the browse page can also return without a usable node, then there is nothing to copy to
            $nodeID = self::selectedNodeID( \eZContentBrowse::result( $Module->currentAction() ) );
            if ( $nodeID === false )
            {
                $mainParentNodeID = $object->attribute( 'main_parent_node_id' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectToView( 'view', array( 'full', $mainParentNodeID ? $mainParentNodeID : 2 ) ) );
            }
            if( $chooseVersions )
            {
                // redirect to the page with choice of versions to copy
                $Result = array();
                expModuleViewContentCopyChooseObjectVersions( $Module, $Result, $object );
            }
            else
            {
                // actually do copying of the pre-configured object version(s)
                return $this->viewResult( isset( $Result ) ? $Result : null,  expModuleViewContentCopyCopyObject( $Module, $object, $allVersions, $nodeID ) );
            }
        }
        else // default, initial action
        {
            /*
            Browse for target node.
            We get here when a user clicks "copy" button when viewing some node.
            */
            expModuleViewContentCopyBrowse( $Module, $object );
        }

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
