<?php
/**
 * The code of kernel/content/action.php, moved into a class (#207 stage 1). The file kernel/content/action.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/action.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Content
{

class Action extends \Exponential\Runnable\ModuleView
{

    /**
     * Calls the content jobs GUI helper (Exponential\View\Kernel\Content\Job) when it can be used. Without it
     * (a Velocity worker started before it existed, the engine not installed or failing) the view takes the
     * old synchronous path: runAsJob gives false, everything else null. doc/eng-us/bc/6.0/content-jobs.md
     *
     * @param string $method runAsJob, lockRefusal or startJob
     * @return mixed
     */
    protected static function contentJob( $method, ...$args )
    {
        $default = $method === 'runAsJob' ? false : null;
        if ( !class_exists( 'Exponential\\View\\Kernel\\Content\\Job' ) )
            return $default;
        try
        {
            return call_user_func_array( array( 'Exponential\\View\\Kernel\\Content\\Job', $method ), $args );
        }
        catch ( \Throwable $e )
        {
            \eZDebug::writeError( 'Content jobs: ' . $e->getMessage(), __METHOD__ );
            return $default;
        }
    }

    /**
     * The confirmation page of "Hide selected" (HideButton) with content.ini [HideSettings]
     * ReverseRelationCheck=warn: the selected nodes that other objects point at, or whose objects have further
     * locations, each with its list. Its OK posts the same selection again, with ReverseRelationCheckConfirmed.
     * Null when nothing needs confirming, or when a node is missing or may not be hidden (the action reports that).
     * doc/eng-us/features/6.0/reverse-relation-check.md
     *
     * @param array $nodeIDArray
     * @param int $parentNodeID
     * @param string $viewMode
     * @param string|false $languageCode
     * @return array|null the view's result
     */
    protected static function hideConfirmation( array $nodeIDArray, $parentNodeID, $viewMode, $languageCode )
    {
        $toHide = array();
        foreach ( $nodeIDArray as $nodeID )
        {
            $node = \eZContentObjectTreeNode::fetch( (int) $nodeID );
            if ( !$node || !$node->attribute( 'can_hide' ) )
                return null;
            if ( !$node->attribute( 'is_hidden' ) )
                $toHide[] = (int) $nodeID;
        }
        if ( !$toHide )
            return null;
        $check = \Exponential\Service\ReverseRelationCheck::forNodes( $toHide, true );
        if ( !\Exponential\Service\ReverseRelationCheck::hideNeedsConfirmation( \Exponential\Service\ReverseRelationCheck::WARN, $check, false ) )
            return null;

        $hidden = array( 'HideButton' => '1', 'SelectedIDArray[]' => array_values( array_map( 'intval', $nodeIDArray ) ),
                         'ContentNodeID' => (int) $parentNodeID, 'ViewMode' => (string) $viewMode,
                         \Exponential\Service\ReverseRelationCheck::CONFIRMED_POST => '1' );
        if ( is_string( $languageCode ) && $languageCode !== '' )
            $hidden['ContentObjectLanguageCode'] = $languageCode;
        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'title', \ezpI18n::tr( 'design/admin/content/reverserelations', 'Hide the selected items' ) );
        $tpl->setVariable( 'text', \ezpI18n::tr( 'design/admin/content/reverserelations', 'The selected items and everything below them are hidden from the site.' ) );
        $tpl->setVariable( 'action_url', '/content/action' );
        $tpl->setVariable( 'back_url', '/content/view/' . rawurlencode( (string) $viewMode ) . '/' . (int) $parentNodeID );
        $tpl->setVariable( 'hidden', $hidden );
        $tpl->setVariable( 'operation', 'hide' );
        $tpl->setVariable( 'job_mode', null );
        $tpl->setVariable( 'job_summary', null );
        $tpl->setVariable( 'reverse_relation_check',
                           \Exponential\Service\ReverseRelationCheck::templateData( \Exponential\Service\ReverseRelationCheck::WARN, $check ) );
        return array( 'content' => $tpl->fetch( 'design:content/job_confirm.tpl' ),
                      'path' => array( array( 'text' => $tpl->variable( 'title' ), 'url' => false ) ) );
    }

    /**
     * The ids of the nodes the user may remove as a location and that are not the main location of their object.
     * The main location is left out, as the Locations list of the admin offers no removal for it: a crafted request
     * cannot remove it from this list (make another location the main one first).
     *
     * @param array $nodes fetched nodes, entries that are null or false are ignored
     * @return int[]
     */
    public static function removableLocationIDs( array $nodes )
    {
        $ids = array();
        foreach ( $nodes as $node )
        {
            if ( !$node )
                continue;
            // Security checks: removal rights are required
            if ( !$node->canRemove() && !$node->canRemoveLocation() )
                continue;
            if ( $node->attribute( 'node_id' ) == $node->attribute( 'main_node_id' ) )
            {
                \eZDebug::writeWarning( 'Main location ' . (int)$node->attribute( 'node_id' ) . ' left out of the locations to remove', __METHOD__ );
                continue;
            }
            $ids[] = (int)$node->attribute( 'node_id' );
        }
        return $ids;
    }

    /**
     * "Add a location for selected" (the sub items list, SelectedIDArray / DeleteIDArray): AddLocationsButton
     * opens the browse page for the new parent, with what the operation touches and the now-or-background choice;
     * AddLocationsAction (the browse page's answer) gives each selected item's object a location under that node:
     * now through the kernel's addlocation operation per object, as content/action AddAssignment does it, or as an
     * addlocation content job. Objects already placed there, and items that would be placed under themselves,
     * are left out.
     *
     * @param \eZModule $module
     * @param \eZHTTPTool $http
     * @param string $viewMode
     * @param string|false $languageCode
     * @return mixed the view's result
     */
    protected function addLocations( $module, $http, $viewMode, $languageCode )
    {
        $user = \eZUser::currentUser();
        $viewMode = (string) $http->postVariable( 'ViewMode', $viewMode );
        if ( $http->hasPostVariable( 'AddLocationsAction' ) )
        {
            $nodeIDs = array_values( array_unique( array_filter( array_map( 'intval', explode( ',', (string) $http->postVariable( 'ContentNodeID', '' ) ) ) ) ) );
            $selected = \eZContentBrowse::result( 'MoveNode' );
            $targetID = is_array( $selected ) && $selected ? (int) reset( $selected ) : 0;
        }
        else
        {
            $parentNodeID = (int) $http->postVariable( 'ContentNodeID', 2 );
            $list = $http->hasPostVariable( 'SelectedIDArray' ) ? $http->postVariable( 'SelectedIDArray' ) : $http->postVariable( 'DeleteIDArray', array() );
            $nodeIDs = array_values( array_unique( array_filter( array_map( 'intval', is_array( $list ) ? $list : array() ) ) ) );
            if ( !$nodeIDs )
                return $module->redirectToView( 'view', array( $viewMode, $parentNodeID ) );
        }

        // the same check as AddAssignment, for every selected item
        $nodes = array();
        foreach ( $nodeIDs as $id )
        {
            $node = \eZContentObjectTreeNode::fetch( $id );
            if ( !$node || !$node->object() )
                return $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
            if ( !$node->object()->checkAccess( 'edit' ) && !$user->hasManageLocations() )
                return $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' );
            $nodes[$id] = $node;
        }

        if ( $http->hasPostVariable( 'AddLocationsButton' ) )
        {
            $ignoreSelect = array();
            $ignoreSubtree = array();
            $classIDs = array();
            $classIdentifiers = array();
            $classGroups = array();
            $sections = array();
            $names = array();
            foreach ( $nodes as $node )
            {
                $object = $node->object();
                $class = $object->contentClass();
                $classIDs[] = $class->attribute( 'id' );
                $classIdentifiers[] = $class->attribute( 'identifier' );
                $classGroups = array_merge( $classGroups, $class->attribute( 'ingroup_id_list' ) );
                $sections[] = $object->attribute( 'section_id' );
                $names[] = $object->attribute( 'name' );
                // not under itself, and not where the object is already
                foreach ( $object->assignedNodes( false ) as $element )
                {
                    $ignoreSubtree[] = $element['node_id'];
                    $ignoreSelect[] = $element['node_id'];
                }
            }
            $jobParams = array( 'node_ids' => $nodeIDs );
            \eZContentBrowse::browse( array( 'action_name' => 'AddLocationsSelected',
                                            'type' => 'MoveNode',
                                            'description_template' => 'design:content/browse_add_locations.tpl',
                                            'keys' => array( 'class' => array_unique( $classIDs ),
                                                             'class_id' => array_unique( $classIdentifiers ),
                                                             'classgroup' => array_unique( $classGroups ),
                                                             'section' => array_unique( $sections ) ),
                                            'ignore_nodes_select' => array_values( array_unique( $ignoreSelect ) ),
                                            'ignore_nodes_select_subtree' => array_values( array_unique( $ignoreSubtree ) ),
                                            'persistent_data' => array( 'ContentNodeID' => implode( ',', $nodeIDs ),
                                                                        'ViewMode' => $viewMode,
                                                                        'ContentObjectLanguageCode' => $languageCode,
                                                                        'AddLocationsAction' => '1' ),
                                            'permission' => array( 'access' => 'create', 'contentclass_id' => array_unique( $classIDs ) ),
                                            'content' => array( 'name_list' => $names, 'node_id_list' => $nodeIDs ),
                                            'start_node' => $parentNodeID,
                                            'cancel_page' => $module->redirectionURIForModule( $module, 'view', array( $viewMode, $parentNodeID, $languageCode ) ),
                                            'from_page' => '/content/action',
                                            // content jobs: the now-or-background choice and what the operation touches
                                            'content_job_mode' => self::contentJob( 'modeChoice', 'addlocation', 'addlocation', $jobParams ),
                                            'content_job_summary' => class_exists( 'Exponential\\Service\\ContentJobDetails' )
                                                                     ? \Exponential\Service\ContentJobDetails::subtreeSummary( $nodeIDs, false ) : null ),
                                     $module );
            return null;
        }

        $target = $targetID ? \eZContentObjectTreeNode::fetch( $targetID ) : null;
        if ( !$target )
            return $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
        $backURL = '/content/view/full/' . $targetID;

        // a background job working on the target or on a selected item refuses this, also now
        $jobRefused = self::contentJob( 'lockRefusal', array_merge( $nodeIDs, array( $targetID ) ), $backURL );
        if ( $jobRefused )
            return $jobRefused;

        $jobParams = array( 'node_ids' => $nodeIDs, 'target_node_id' => $targetID );
        if ( self::contentJob( 'chosenAsJob', 'addlocation', 'addlocation', $jobParams ) )
        {
            $jobResult = self::contentJob( 'startJob', $module, 'addlocation', $jobParams, $backURL, $targetID );
            if ( $jobResult )
                return $jobResult;
        }

        // now: per object, as AddAssignment does it (the operation checks the right to create under the target)
        $targetPath = $target->attribute( 'path_string' );
        $done = array();
        foreach ( $nodes as $id => $node )
        {
            $objectID = (int) $node->attribute( 'contentobject_id' );
            if ( isset( $done[$objectID] ) || strpos( $targetPath, $node->attribute( 'path_string' ) ) === 0 )
                continue;
            $done[$objectID] = true;
            $placed = false;
            foreach ( $node->object()->assignedNodes( false ) as $element )
                $placed = $placed || (int) $element['parent_node_id'] === $targetID;
            if ( $placed )
                continue;
            if ( \eZOperationHandler::operationIsAvailable( 'content_addlocation' ) )
                \eZOperationHandler::execute( 'content', 'addlocation', array( 'node_id' => $id, 'object_id' => $objectID,
                                                                               'select_node_id_array' => array( $targetID ) ), null, true );
            else
                \eZContentOperationCollection::addAssignment( $id, $objectID, array( $targetID ) );
        }
        return $module->redirectToView( 'view', array( $viewMode, $targetID ) );
    }

    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $http = \eZHTTPTool::instance();
        $module = $Params['Module'];

        if ( $module->hasActionParameter( 'LanguageCode' ) )
            $languageCode = $module->actionParameter( 'LanguageCode' );
        else
        {
            $languageCode = false;
        }

        $viewMode = 'full';
        if ( $module->hasActionParameter( 'ViewMode' ) )
            $viewMode = $module->actionParameter( 'ViewMode' );

        if ( $http->hasPostVariable( 'BrowseCancelButton' ) || $http->hasPostVariable( 'CancelButton' ) )
        {
            if ( $http->hasPostVariable( 'BrowseCancelURI' ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $http->postVariable( 'BrowseCancelURI' ) ) );
            }
            else if ( $http->hasPostVariable( 'CancelURI' ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $http->postVariable( 'CancelURI' ) ) );
            }
        }
        // Merge post variables and variables that were used before login
        if ( $http->hasSessionVariable( 'LastPostVars' ) )
        {
            $post = $http->attribute( 'post' );
            $currentPostVarNames = array_keys( $post );
            foreach ( $http->sessionVariable( 'LastPostVars' ) as $var => $value )
            {
                if ( !in_array( $var, $currentPostVarNames ) )
                {
                    $http->setPostVariable( $var, $value );
                }
            }

            $http->removeSessionVariable( 'LastPostVars' );
        }

        if ( $http->hasPostVariable( 'NewButton' ) || $module->isCurrentAction( 'NewObjectAddNodeAssignment' )  )
        {
            $hasClassInformation = false;
            $contentClassID = false;
            $contentClassIdentifier = false;
            $languageCode = false;
            $class = false;

            if ( $http->hasPostVariable( 'ClassID' ) )
            {
                $contentClassID = $http->postVariable( 'ClassID' );
                if ( $contentClassID )
                    $hasClassInformation = true;
            }
            else if ( $http->hasPostVariable( 'ClassIdentifier' ) )
            {
                $contentClassIdentifier = $http->postVariable( 'ClassIdentifier' );
                $class = \eZContentClass::fetchByIdentifier( $contentClassIdentifier );
                if ( is_object( $class ) )
                {
                    $contentClassID = $class->attribute( 'id' );
                    if ( $contentClassID )
                        $hasClassInformation = true;
                }
            }

            if ( $http->hasPostVariable( 'ContentLanguageCode' ) )
            {
                $languageCode = $http->postVariable( 'ContentLanguageCode' );
                $languageID = \eZContentLanguage::idByLocale( $languageCode );
                if ( $languageID === false )
                {
                    \eZDebug::writeError( "The language code [$languageCode] specified in ContentLanguageCode does not exist in the system." );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                }
            }
            else
            {
                $allLanguages = \eZContentLanguage::prioritizedLanguages();
                // Only show language selection if there are more than 1 languages.
                if ( count( $allLanguages ) > 1 &&
                     $hasClassInformation )
                {
                    $tpl = \eZTemplate::factory();

                    $tpl->setVariable( 'node_id', $http->postVariable( 'NodeID' ) );
                    $tpl->setVariable( 'class_id', $contentClassID );
                    $tpl->setVariable( 'assignment_remote_id', $http->postVariable( 'AssignmentRemoteID', false ) );
                    $tpl->setVariable( 'redirect_uri_after_publish', $http->postVariable( 'RedirectURIAfterPublish', false ) );
                    $tpl->setVariable( 'redirect_uri_after_discard', $http->postVariable( 'RedirectIfDiscarded', false ) );

                    $Result = array();
                    $Result['content'] = $tpl->fetch( 'design:content/create_languages.tpl' );
                    // a path, so the page has a title ("Language selection"), and the tab of the place it is created in
                    $Result['path'] = array( array( 'text' => \ezpI18n::tr( 'kernel/content', 'Content' ),
                                                    'url' => false ),
                                             array( 'text' => \ezpI18n::tr( 'design/admin/content/create_languages', 'Language selection' ),
                                                    'url' => false ) );
                    $parentNode = \eZContentObjectTreeNode::fetch( (int)$http->postVariable( 'NodeID' ) );
                    $section = $parentNode instanceof \eZContentObjectTreeNode ? \eZSection::fetch( $parentNode->attribute( 'object' )->attribute( 'section_id' ) ) : null;
                    if ( $section )
                    {
                        $Result['navigation_part'] = $section->attribute( 'navigation_part_identifier' );
                        $Result['section_id'] = $section->attribute( 'id' );
                    }
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );
                }
            }

            if ( ( $hasClassInformation && $http->hasPostVariable( 'NodeID' ) ) || $module->isCurrentAction( 'NewObjectAddNodeAssignment' ) )
            {
                if (  $module->isCurrentAction( 'NewObjectAddNodeAssignment' ) )
                {
                    $selectedNodeIDArray = \eZContentBrowse::result( 'NewObjectAddNodeAssignment' );
                    if ( count( $selectedNodeIDArray ) == 0 )
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
                    $node = \eZContentObjectTreeNode::fetch( $selectedNodeIDArray[0] );
                }
                else
                {
                    $node = \eZContentObjectTreeNode::fetch( $http->postVariable( 'NodeID' ) );
                }

                if ( is_object( $node ) )
                {
                    $contentObject = \eZContentObject::createWithNodeAssignment( $node,
                                                                                $contentClassID,
                                                                                $languageCode,
                                                                                $http->postVariable( 'AssignmentRemoteID', false ) );
                    if ( $contentObject )
                    {
                        if ( $http->hasPostVariable( 'RedirectURIAfterPublish' ) )
                        {
                            $http->setSessionVariable( 'RedirectURIAfterPublish', $http->postVariable( 'RedirectURIAfterPublish' ) );
                        }
                        if ( $http->hasPostVariable( 'RedirectIfDiscarded' ) )
                        {
                            $http->setSessionVariable( 'RedirectIfDiscarded', $http->postVariable( 'RedirectIfDiscarded' ) );
                        }
                        $module->redirectTo( $module->functionURI( 'edit' ) . '/' . $contentObject->attribute( 'id' ) . '/' . $contentObject->attribute( 'current_version' ) );
                        return $this->viewResult( isset( $Result ) ? $Result : null, null );
                    }
                    else
                    {
                        // If ACCESS DENIED save current post variables for using after login
                        $http->setSessionVariable( '$_POST_BeforeLogin', $http->attribute( 'post' ) );
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
                    }
                }
                else
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                }
            }
            else if ( $hasClassInformation )
            {
                if ( !is_object( $class ) )
                    $class = \eZContentClass::fetch( $contentClassID );
                \eZContentBrowse::browse( array( 'action_name' => 'NewObjectAddNodeAssignment',
                                                'description_template' => 'design:content/browse_first_placement.tpl',
                                                'keys' => array( 'class' => $class->attribute( 'id' ),
                                                                 'classgroup' => $class->attribute( 'ingroup_id_list' ) ),
                                                'persistent_data' => array( 'ClassID' => $class->attribute( 'id' ), 'ContentLanguageCode' => $languageCode ),
                                                'content' => array( 'class_id' => $class->attribute( 'id' ) ),
                                                'cancel_page' => $module->redirectionURIForModule( $module, 'view', array( 'full', 2 ) ),
                                                'from_page' => "/content/action" ),
                                         $module );
            }
        }
        else if ( $http->hasPostVariable( 'SetSorting' ) &&
                  $http->hasPostVariable( 'ContentObjectID' ) && $http->hasPostVariable( 'ContentNodeID' ) &&
                  $http->hasPostVariable( 'SortingField' )    && $http->hasPostVariable( 'SortingOrder' ) )
        {
            $nodeID          = $http->postVariable( 'ContentNodeID' );
            $contentObjectID = $http->postVariable( 'ContentObjectID' );
            $sortingField    = $http->postVariable( 'SortingField' );
            $sortingOrder    = $http->postVariable( 'SortingOrder' );
            $node = \eZContentObjectTreeNode::fetch( $nodeID );
            $contentObject = \eZContentObject::fetch( $contentObjectID );

            // The sorting of a node is part of editing it: the Ordering tab offers Set only when the node can be edited,
            // and the same is required here, so a posted form cannot change the sorting of a node the user may not edit.
            if ( !$node instanceof \eZContentObjectTreeNode )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }
            if ( !$node->canEdit() )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            }
            // Only a known sort field and an ascending (1) or descending (0) order are stored.
            if ( !is_scalar( $sortingField ) || !ctype_digit( (string)$sortingField ) ||
                 (int)$sortingField < \eZContentObjectTreeNode::SORT_FIELD_PATH ||
                 (int)$sortingField > \eZContentObjectTreeNode::SORT_FIELD_VISIBILITY ||
                 !is_scalar( $sortingOrder ) || !in_array( (string)$sortingOrder, array( '0', '1' ), true ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }
            $nodeID       = (int)$node->attribute( 'node_id' );
            $sortingField = (int)$sortingField;
            $sortingOrder = (int)$sortingOrder;

            if ( \eZOperationHandler::operationIsAvailable( 'content_sort' ) )
            {
                $operationResult = \eZOperationHandler::execute( 'content', 'sort',
                                                                 array( 'node_id' => $nodeID,
                                                                        'sorting_field' => $sortingField,
                                                                        'sorting_order' => $sortingOrder ), null, true );
            }
            else
            {
                \eZContentOperationCollection::changeSortOrder( $nodeID, $sortingField, $sortingOrder );
            }

            if ( $http->hasPostVariable( 'RedirectURIAfterSorting' ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $http->postVariable( 'RedirectURIAfterSorting' ) ) );
            }
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', $nodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'CopyNode' ) )
        {
            /* This action is used through the admin interface subitems menu with the "Copy" button,
             * or in the pop-up menu and will copy a node to a different location. */

            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            if ( $module->hasActionParameter( 'NewParentNode' ) )
            {
                $selectedNodeID = $module->actionParameter( 'NewParentNode' );
            }
            else
            {
                $selectedNodeIDArray = \eZContentBrowse::result( 'CopyNode' );
                $selectedNodeID = $selectedNodeIDArray[0];
            }

            $selectedNode = \eZContentObjectTreeNode::fetch( $selectedNodeID );
            if ( !$selectedNode )
            {
                \eZDebug::writeWarning( "Content node with ID $selectedNodeID does not exist, cannot use that as parent node for node $nodeID",
                                       'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $nodeIDlist = $module->actionParameter( 'NodeID' );
            if ( strpos( $nodeIDlist, ',' ) !== false )
            {
                $nodeIDlist = explode( ',', $nodeIDlist );
            }
            else
            {
                $nodeIDlist = array( $nodeIDlist );
            }

            // Check that all user has access to copy all selected nodes
            $nodeToCopyList = array();
            foreach( $nodeIDlist as $key => $nodeID )
            {
                $node = \eZContentObjectTreeNode::fetch( $nodeID );
                if ( !$node )
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                if ( !$node->canRead() )
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );

                $object = $node->object();
                if ( !$object )
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                $nodeToCopyList[] = array( 'node_id'   => $nodeID,
                                           'object_id' => $object->attribute( 'id' ) );

                $class = $object->contentClass();
                $classID = $class->attribute( 'id' );

                // check if the object can be copyd to (under) the selected node
                if ( !$selectedNode->canMoveTo( $classID ) )
                {
                    \eZDebug::writeError( "Cannot copy node $nodeID as child of parent node $selectedNodeID, the current user does not have create permission for class ID $classID",
                                         'content/action' );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
                }

                // Check if we try to copy the node as child of itself or one of its children
                if ( in_array( $node->attribute( 'node_id' ), $selectedNode->pathArray()  ) )
                {
                    \eZDebug::writeError( "Cannot copy node $nodeID as child of itself or one of its own children (node $selectedNodeID).",
                                         'content/action' );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', $node->attribute( 'node_id' ) ) ) );
                }
            }

            $notifications = array();
            // copy selected nodes, this should probably be inside a transaction
            foreach( $nodeToCopyList as $nodeToCopy )
            {
                // if ( eZOperationHandler::operationIsAvailable( 'content_copysubtree' ) )
                // {
                //     $operationResult = eZOperationHandler::execute( 'content',
                //                                                     'copysubtree', array( 'node_id'     => $nodeToCopy['node_id'],
                //                                                                    'object_id'          => $nodeToCopy['object_id'],
                //                                                                    'new_parent_node_id' => $selectedNodeID ),
                //                                                     null,
                //                                                     true );
                // }
                // else
                // {
                $notifications[] = \eZContentOperationCollection::copyNode( $nodeToCopy['node_id'], $nodeToCopy['object_id'], $selectedNodeID );
                // }
            }

            $contentINI = \eZINI::instance( 'content.ini' );
            $showCopySubtreeNotification = $contentINI->variable( 'CopySettings', 'ShowCopySubtreeNotification' );
            $showNotification = ( $showCopySubtreeNotification == 'enabled' );
            $Result = array();

            if( $showNotification )
            {
                \eZContentObjectTreeNodeOperations::showNotificationAfterCopying( $Result, $notifications, $node );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $selectedNodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'MoveNode' ) )
        {
            /* This action is used through the admin interface with the "Move" button,
             * or in the pop-up menu and will move a node to a different location. */

            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            if ( $module->hasActionParameter( 'NewParentNode' ) )
            {
                $selectedNodeID = $module->actionParameter( 'NewParentNode' );
            }
            else
            {
                $selectedNodeIDArray = \eZContentBrowse::result( 'MoveNode' );
                $selectedNodeID = $selectedNodeIDArray[0];
            }

            $selectedNode = \eZContentObjectTreeNode::fetch( $selectedNodeID );
            if ( !$selectedNode )
            {
                \eZDebug::writeWarning( "Content node with ID $selectedNodeID does not exist, cannot use that as parent node for node $nodeID",
                                       'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $nodeIDlist = $module->actionParameter( 'NodeID' );
            if ( strpos( $nodeIDlist, ',' ) !== false )
            {
                $nodeIDlist = explode( ',', $nodeIDlist );
            }
            else
            {
                $nodeIDlist = array( $nodeIDlist );
            }

            // Check that all user has access to move all selected nodes
            $nodeToMoveList = array();
            foreach( $nodeIDlist as $key => $nodeID )
            {
                $node = \eZContentObjectTreeNode::fetch( $nodeID );
                if ( !$node )
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                if ( !$node->canMoveFrom() )
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );

                $object = $node->object();
                if ( !$object )
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                $nodeToMoveList[] = array( 'node_id'   => $nodeID,
                                           'object_id' => $object->attribute( 'id' ) );

                $class = $object->contentClass();
                $classID = $class->attribute( 'id' );

                // check if the object can be moved to (under) the selected node
                if ( !$selectedNode->canMoveTo( $classID ) )
                {
                    \eZDebug::writeError( "Cannot move node $nodeID as child of parent node $selectedNodeID, the current user does not have create permission for class ID $classID",
                                         'content/action' );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
                }

                // A user account moved into a group whose new accounts need approval (doc/eng-us/bc/6.0/user-account-approval.md)
                if ( class_exists( 'expUserApproval' ) && !\expUserApproval::placementAllowed( $object, $selectedNode ) )
                    return $this->viewResult( null, $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );

                // Check if we try to move the node as child of itself or one of its children
                if ( in_array( $node->attribute( 'node_id' ), $selectedNode->pathArray()  ) )
                {
                    \eZDebug::writeError( "Cannot move node $nodeID as child of itself or one of its own children (node $selectedNodeID).",
                                         'content/action' );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', $node->attribute( 'node_id' ) ) ) );
                }
            }

            // Content jobs (doc/eng-us/bc/6.0/content-jobs.md): a move from or into a subtree a background job is working
            // on is refused.
            $jobRefused = self::contentJob( 'lockRefusal', array_merge( $nodeIDlist, array( $selectedNodeID ) ),
                                            '/content/view/full/' . (int) $selectedNodeID );
            if ( $jobRefused )
                return $jobRefused;

            // Content jobs: one node moved with the "background" choice (or large, without a choice) is a move job
            if ( count( $nodeToMoveList ) === 1 )
            {
                $jobParams = array( 'node_id' => (int) $nodeToMoveList[0]['node_id'], 'new_parent_node_id' => (int) $selectedNodeID );
                if ( self::contentJob( 'chosenAsJob', 'move', 'move', $jobParams ) )
                {
                    $jobResult = self::contentJob( 'startJob', $module, 'move', $jobParams,
                                                   '/content/view/full/' . (int) $nodeToMoveList[0]['node_id'], (int) $selectedNodeID );
                    if ( $jobResult )
                        return $jobResult;
                }
            }

            // move selected nodes, this should probably be inside a transaction
            foreach( $nodeToMoveList as $nodeToMove )
            {
                if ( \eZOperationHandler::operationIsAvailable( 'content_move' ) )
                {
                    $operationResult = \eZOperationHandler::execute( 'content',
                                                                    'move', array( 'node_id'            => $nodeToMove['node_id'],
                                                                                   'object_id'          => $nodeToMove['object_id'],
                                                                                   'new_parent_node_id' => $selectedNodeID ),
                                                                    null,
                                                                    true );
                }
                else
                {
                    \eZContentOperationCollection::moveNode( $nodeToMove['node_id'], $nodeToMove['object_id'], $selectedNodeID );
                }
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $selectedNodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'MoveNodeRequest' ) )
        {
            /* This action is started through the pop-up menu when a "Move" is
             * requested and through the use of the "Move" button. It will start the
             * browser to select where the node should be moved to. */

            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $nodeID = $module->actionParameter( 'NodeID' );
            $node = \eZContentObjectTreeNode::fetch( $nodeID );
            if ( !$node )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

            if ( !$node->canMoveFrom() )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );

            $object = $node->object();
            if ( !$object )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );
            $objectID = $object->attribute( 'id' );
            $class = $object->contentClass();

            $ignoreNodesSelect = array();
            $ignoreNodesSelectSubtree = array();
            $ignoreNodesClick = array();

            $publishedAssigned = $object->assignedNodes( false );
            foreach ( $publishedAssigned as $element )
            {
                $ignoreNodesSelect[] = $element['node_id'];
                $ignoreNodesSelectSubtree[] = $element['node_id'];
                $ignoreNodesClick[]  = $element['node_id'];
                $ignoreNodesSelect[] = $element['parent_node_id'];
            }

            $ignoreNodesSelect = array_unique( $ignoreNodesSelect );
            $ignoreNodesSelectSubtree = array_unique( $ignoreNodesSelectSubtree );
            $ignoreNodesClick = array_unique( $ignoreNodesClick );
            \eZContentBrowse::browse( array( 'action_name' => 'MoveNode',
                                            'description_template' => 'design:content/browse_move_node.tpl',
                                            'keys' => array( 'class' => $class->attribute( 'id' ),
                                                             'class_id' => $class->attribute( 'identifier' ),
                                                             'classgroup' => $class->attribute( 'ingroup_id_list' ),
                                                             'section' => $object->attribute( 'section_id' ) ),
                                            'ignore_nodes_select' => $ignoreNodesSelect,
                                            'ignore_nodes_select_subtree' => $ignoreNodesSelectSubtree,
                                            'ignore_nodes_click'  => $ignoreNodesClick,
                                            'persistent_data' => array( 'ContentNodeID' => $nodeID,
                                                                        'ViewMode' => $viewMode,
                                                                        'ContentObjectLanguageCode' => $languageCode,
                                                                        'MoveNodeAction' => '1' ),
                                            'permission' => array( 'access' => 'create',
                                                                   'contentclass_id' => $class->attribute( 'id' ) ),
                                            'content' => array( 'object_id' => $objectID,
                                                                'object_version' => $object->attribute( 'current_version' ),
                                                                'object_language' => $languageCode ),
                                            'start_node' => $node->attribute( 'parent_node_id' ),
                                            'cancel_page' => $module->redirectionURIForModule( $module, 'view', array( $viewMode, $nodeID, $languageCode ) ),
                                            'from_page' => "/content/action",
                                            // content jobs: the now-or-background choice and what the move touches
                                            'content_job_mode' => self::contentJob( 'modeChoice', 'move', 'move', array( 'node_id' => (int) $nodeID ) ),
                                            'content_job_summary' => class_exists( 'Exponential\\Service\\ContentJobDetails' )
                                                                     ? \Exponential\Service\ContentJobDetails::subtreeSummary( array( (int) $nodeID ) ) : null ),
                                     $module );

            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }
        else if ( $module->isCurrentAction( 'SwapNode' ) )
        {
            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $nodeID = $module->actionParameter( 'NodeID' );
            $node = \eZContentObjectTreeNode::fetch( $nodeID );

            if ( !$node )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

            if ( !$node->canSwap() )
            {
                \eZDebug::writeError( "Cannot swap node $nodeID (no edit permission)" );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
            }

            $nodeParentNodeID = $node->attribute( 'parent_node_id' );

            $object = $node->object();
            if ( !$object )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );
            $objectID = $object->attribute( 'id' );

            if ( $module->hasActionParameter( 'NewNode' ) )
            {
                $selectedNodeID = $module->actionParameter( 'NewNode' );
            }
            else
            {
                 $selectedNodeIDArray = \eZContentBrowse::result( 'SwapNode' );
                 $selectedNodeID = $selectedNodeIDArray[0];
            }

            $selectedNode = \eZContentObjectTreeNode::fetch( $selectedNodeID );
            if ( !$selectedNode )
            {
                \eZDebug::writeWarning( "Content node with ID $selectedNodeID does not exist, cannot use that as exchanging node for node $nodeID",
                                       'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );
            }
            if ( !$selectedNode->canSwap() )
            {
                \eZDebug::writeError( "Cannot use node $selectedNodeID as the exchanging node for $nodeID, the current user does not have edit permission for it",
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
            }

            // verify one of the nodes contains children and the other is not a container.
            if ( !$node->classIsContainer() && $selectedNode->childrenCount() > 0 )
            {
                \eZDebug::writeError( "Cannot use node $selectedNodeID as the exchanging node for $nodeID, as it contains sub items (node is not container)",
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );
            }
            if ( !$selectedNode->classIsContainer() && $node->childrenCount() > 0 )
            {
                \eZDebug::writeError( "Cannot use node $selectedNodeID as the exchanging node for $nodeID, as it is not container (node contains sub items)",
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );
            }

            // clear cache.
            \eZContentCacheManager::clearContentCacheIfNeeded( $objectID );

            $selectedObject = $selectedNode->object();
            $selectedNodeParentNodeID = $selectedNode->attribute( 'parent_node_id' );


            /* In order to swap node1 and node2 a user should have the following permissions:
             * 1. move_from: move node1
             * 2. move_from: move node2
             * 3. move_to: move an object of the same class as node2 under parent of node1
             * 4. move_to: move an object of the same class as node1 under parent of node2
             *
             * The First two has already been checked. Let's check the rest.
             */
            $nodeParent            = $node->attribute( 'parent' );
            $selectedNodeParent    = $selectedNode->attribute( 'parent' );
            $objectClassID         = $object->attribute( 'contentclass_id' );
            $selectedObjectClassID = $selectedObject->attribute( 'contentclass_id' );

            if ( !$nodeParent || !$selectedNodeParent )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

            if ( !$nodeParent->canMoveTo( $selectedObjectClassID ) )
            {
                \eZDebug::writeError( "Cannot move an object of class $selectedObjectClassID to node $nodeParentNodeID (no create permission)" );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
            }
            if ( !$selectedNodeParent->canMoveTo( $objectClassID ) )
            {
                \eZDebug::writeError( "Cannot move an object of class $objectClassID to node $selectedNodeParentNodeID (no create permission)" );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
            }

            // exchange contentobject ids and versions.
            if ( \eZOperationHandler::operationIsAvailable( 'content_swap' ) )
            {
                $operationResult = \eZOperationHandler::execute( 'content',
                                                                'swap',
                                                                 array( 'node_id'          => $nodeID,
                                                                        'selected_node_id' => $selectedNodeID,
                                                                        'node_id_list'        => array( $nodeID, $selectedNodeID ) ),
                                                                 null,
                                                                 true );

            }
            else
            {
                \eZContentOperationCollection::swapNode( $nodeID, $selectedNodeID, array( $nodeID, $selectedNodeID ) );
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'SwapNodeRequest' ) )
        {
            /* This action brings a browse screen up to select with which the selected
             * node should be swapped. It will not actually move the nodes. */

            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $nodeID = $module->actionParameter( 'NodeID' );
            $node = \eZContentObjectTreeNode::fetch( $nodeID );
            if ( !$node )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

            if ( !$node->canSwap() )
            {
                \eZDebug::writeError( "Cannot swap node $nodeID (no edit permission)" );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
            }

            $object = $node->object();
            if ( !$object )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );
            $objectID = $object->attribute( 'id' );
            $class = $object->contentClass();

            $ignoreNodesSelect = array( $nodeID );
            $ignoreNodesClick = array();

            \eZContentBrowse::browse( array( 'action_name' => 'SwapNode',
                                            'description_template' => 'design:content/browse_swap_node.tpl',
                                            'keys' => array( 'class' => $class->attribute( 'id' ),
                                                             'class_id' => $class->attribute( 'identifier' ),
                                                             'classgroup' => $class->attribute( 'ingroup_id_list' ),
                                                             'section' => $object->attribute( 'section_id' ) ),
                                            'ignore_nodes_select' => $ignoreNodesSelect,
                                            'ignore_nodes_click'  => $ignoreNodesClick,
                                            'persistent_data' => array( 'ContentNodeID' => $nodeID,
                                                                        'ViewMode' => $viewMode,
                                                                        'ContentObjectLanguageCode' => $languageCode,
                                                                        'SwapNodeAction' => '1' ),
                                            'permission' => array( 'access' => 'edit',
                                                                   'contentclass_id' => $class->attribute( 'id' ) ),
                                            'content' => array( 'object_id' => $objectID,
                                                                'object_version' => $object->attribute( 'current_version' ),
                                                                'object_language' => $languageCode ),
                                            'start_node' => $node->attribute( 'parent_node_id' ),
                                            'cancel_page' => $module->redirectionURIForModule( $module, 'view', array( $viewMode, $nodeID, $languageCode ) ),
                                            'from_page' => "/content/action" ),
                                     $module );

            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }
        else if ( $module->isCurrentAction( 'UpdateMainAssignment' ) )
        {
            /* This action selects a different main assignment node for the object. */

            if ( !$module->hasActionParameter( 'ObjectID' ) )
            {
                \eZDebug::writeError( "Missing ObjectID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }
            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $objectID = $module->actionParameter( 'ObjectID' );
            $nodeID = $module->actionParameter( 'NodeID' );

            if ( $module->hasActionParameter( 'MainAssignmentID' ) )
            {
                $mainAssignmentID = $module->actionParameter( 'MainAssignmentID' );

                $object = \eZContentObject::fetch( $objectID );
                if ( !$object )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                }

                $existingMainNodeID = false;
                $existingMainNode = $object->attribute( 'main_node' );
                if ( $existingMainNode )
                    $existingMainNodeID = $existingMainNode->attribute( 'node_id' );
                if ( $existingMainNodeID === false or
                     $existingMainNodeID != $mainAssignmentID )
                {
                    if ( $existingMainNode and
                         !$existingMainNode->checkAccess( 'edit' ) )
                    {
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );
                    }

                    $newMainNode = \eZContentObjectTreeNode::fetch( $mainAssignmentID );
                    if ( !$newMainNode )
                    {
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                    }

                    if ( !$newMainNode->checkAccess( 'edit' ) )
                    {
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
                    }

                    $mainAssignmentParentID = $newMainNode->attribute( 'parent_node_id' );
                    if ( \eZOperationHandler::operationIsAvailable( 'content_updatemainassignment' ) )
                    {
                        $operationResult = \eZOperationHandler::execute( 'content',
                                                                        'updatemainassignment', array( 'main_assignment_id' => $mainAssignmentID,
                                                                                    'object_id' => $objectID,
                                                                                    'main_assignment_parent_id' => $mainAssignmentParentID ),null, true );
                    }
                    else
                    {
                        \eZContentOperationCollection::UpdateMainAssignment( $mainAssignmentID, $objectID, $newMainNode->attribute( 'parent_node_id' ) );
                    }
                }
            }
            else
            {
                \eZDebug::writeError( "No MainAssignmentID found for action " . $module->currentAction(),
                                     'content/action' );
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'AddAssignment' ) or
                  $module->isCurrentAction( 'SelectAssignmentLocation' ) )
        {
            if ( !$module->hasActionParameter( 'ObjectID' ) )
            {
                \eZDebug::writeError( "Missing ObjectID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }
            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $objectID = $module->actionParameter( 'ObjectID' );
            $nodeID = $module->actionParameter( 'NodeID' );

            $object = \eZContentObject::fetch( $objectID );
            if ( !$object )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }

            $user = \eZUser::currentUser();
            if ( !$object->checkAccess( 'edit' ) &&
                 !$user->attribute( 'has_manage_locations' ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            }

            $existingNode = \eZContentObjectTreeNode::fetch( $nodeID );
            if ( !$existingNode )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }

            $class = $object->contentClass();
            if ( $module->isCurrentAction( 'AddAssignment' ) )
            {
                $selectedNodeIDArray = \eZContentBrowse::result( 'AddNodeAssignment' );
                if ( !is_array( $selectedNodeIDArray ) )
                    $selectedNodeIDArray = array();

                if ( \eZOperationHandler::operationIsAvailable( 'content_addlocation' ) )
                {
                    $operationResult = \eZOperationHandler::execute( 'content',
                                                                    'addlocation', array( 'node_id'              => $nodeID,
                                                                                          'object_id'            => $objectID,
                                                                                          'select_node_id_array' => $selectedNodeIDArray ),
                                                                    null,
                                                                    true );
                }
                else
                {
                    \eZContentOperationCollection::addAssignment( $nodeID, $objectID, $selectedNodeIDArray );
                }
            }
            else if ( $module->isCurrentAction( 'SelectAssignmentLocation' ) )
            {
                $ignoreNodesSelect = array();
                $ignoreNodesClick  = array();

                $assigned = \eZNodeAssignment::fetchForObject( $objectID, $object->attribute( 'current_version' ), 0, false );
                $publishedAssigned = $object->assignedNodes( false );
                $isTopLevel = false;
                foreach ( $publishedAssigned as $element )
                {
                    $append = false;
                    if ( $element['parent_node_id'] == 1 )
                        $isTopLevel = true;
                    foreach ( $assigned as $ass )
                    {
                        if ( $ass['parent_node'] == $element['parent_node_id'] )
                        {
                            $append = true;
                            break;
                        }
                    }
                    if ( $append )
                    {
                        $ignoreNodesSelect[] = $element['node_id'];
                        $ignoreNodesClick[]  = $element['node_id'];
                        $ignoreNodesSelect[] = $element['parent_node_id'];
                    }
                }

                if ( !$isTopLevel )
                {
                    $ignoreNodesSelect = array_unique( $ignoreNodesSelect );
                    $objectID = $object->attribute( 'id' );
                    \eZContentBrowse::browse( array( 'action_name' => 'AddNodeAssignment',
                                                    'description_template' => 'design:content/browse_placement.tpl',
                                                    'keys' => array( 'class' => $class->attribute( 'id' ),
                                                                     'class_id' => $class->attribute( 'identifier' ),
                                                                     'classgroup' => $class->attribute( 'ingroup_id_list' ),
                                                                     'section' => $object->attribute( 'section_id' ) ),
                                                    'ignore_nodes_select' => $ignoreNodesSelect,
                                                    'ignore_nodes_click'  => $ignoreNodesClick,
                                                    'persistent_data' => array( 'ContentNodeID' => $nodeID,
                                                                                'ContentObjectID' => $objectID,
                                                                                'ViewMode' => $viewMode,
                                                                                'ContentObjectLanguageCode' => $languageCode,
                                                                                'AddAssignmentAction' => '1' ),
                                                    'content' => array( 'object_id' => $objectID,
                                                                        'object_version' => $object->attribute( 'current_version' ),
                                                                        'object_language' => $languageCode ),
                                                    'cancel_page' => $module->redirectionURIForModule( $module, 'view', array( $viewMode, $nodeID, $languageCode ) ),
                                                    'from_page' => "/content/action" ),
                                             $module );

                    return $this->viewResult( isset( $Result ) ? $Result : null, null );
                }
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'RemoveAssignment' )  )
        {
            if ( !$module->hasActionParameter( 'ObjectID' ) )
            {
                \eZDebug::writeError( "Missing ObjectID parameter for action RemoveAssignment",
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }
            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action RemoveAssignment",
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $objectID = $module->actionParameter( 'ObjectID' );
            $nodeID = $module->actionParameter( 'NodeID' );
            $redirectNodeID = $nodeID;

            $object = \eZContentObject::fetch( $objectID );
            if ( !$object )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }

            $user = \eZUser::currentUser();
            if ( !$object->checkAccess( 'edit' ) &&
                 !$user->hasManageLocations() )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            }

            if ( $module->hasActionParameter( 'AssignmentIDSelection' ) )
            {
                \eZDebug::writeError( "Use of POST variable 'AssignmentIDSelection' is deprecated, use the node ID and put it in 'LocationIDSelection' instead" );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }

            if ( !$module->hasActionParameter( 'LocationIDSelection' ) )
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $redirectNodeID, $languageCode ) ) );

            $locationIDSelection = $module->actionParameter( 'LocationIDSelection' );

            $hasChildren = false;

            $nodes = array();
            foreach ( $locationIDSelection as $locationID )
            {
                $nodes[] = \eZContentObjectTreeNode::fetch( $locationID );
            }
            $removeList = array();
            $removableIDs = array_flip( self::removableLocationIDs( $nodes ) );
            foreach ( $nodes as $node )
            {
                if ( $node && isset( $removableIDs[(int)$node->attribute( 'node_id' )] ) )
                {
                    if ( $node->attribute( 'node_id' ) == $nodeID )
                    {
                        $redirectNodeID = $node->attribute( 'parent_node_id' );
                    }

                    $removeList[$node->attribute( 'node_id' )] = 1;
                    // Every node below counts, whether or not the user may read it or the siteaccess shows it
                    $count = $node->subtreeTotalNodeCount();

                    if ( $count > 0 )
                    {
                        $hasChildren = true;
                    }
                }
            }

            // Reverse relations (content.ini [RemoveSettings] ReverseRelationCheck): removing the last locations of an
            // object that others point at (or a location a Layouts block names) goes through content/removeobject,
            // which lists the references, and refuses the removal with block
            if ( !$hasChildren && $removeList
                 && \Exponential\Service\ReverseRelationCheck::removeMode() !== \Exponential\Service\ReverseRelationCheck::DISABLED )
            {
                $relationMode = \Exponential\Service\ReverseRelationCheck::removeMode();
                $relationCheck = \Exponential\Service\ReverseRelationCheck::forNodes( array_keys( $removeList ) );
                if ( \Exponential\Service\ReverseRelationCheck::templateData( $relationMode, $relationCheck ) !== null )
                    $hasChildren = true;
            }

            if ( $hasChildren )
            {
                $http->setSessionVariable( 'CurrentViewMode', $viewMode );
                $http->setSessionVariable( 'DeleteIDArray', array_keys( $removeList ) );
                $http->setSessionVariable( 'ContentNodeID', $nodeID );
                $http->setSessionVariable( 'ContentLanguage', $languageCode );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'removeobject' ) );
            }
            else
            {
                // Content jobs (doc/eng-us/bc/6.0/content-jobs.md): locations a background job is working on are refused;
                // many (or the user's last choice "background") get a confirmation with the now-or-background
                // choice and become a removelocation job; a few are removed at once, as before
                $jobRemoveIDs = array_values( array_map( 'intval', array_keys( $removeList ) ) );
                $jobRefused = self::contentJob( 'lockRefusal', $jobRemoveIDs, '/content/view/full/' . (int) $nodeID );
                if ( $jobRefused )
                    return $jobRefused;
                if ( $jobRemoveIDs )
                {
                    $jobHidden = array( 'ContentNodeID' => (int) $nodeID, 'ContentObjectID' => (int) $objectID, 'ViewMode' => $viewMode,
                                        'RemoveAssignmentButton' => 1, 'LocationIDSelection[]' => $jobRemoveIDs );
                    if ( $languageCode !== false )
                        $jobHidden['ContentObjectLanguageCode'] = $languageCode;
                    $jobResult = self::contentJob( 'interstitial', $module, 'removelocation', 'removelocation', array( 'node_ids' => $jobRemoveIDs ),
                                                   '/content/action', '/content/view/full/' . (int) $nodeID,
                                                   \ezpI18n::tr( 'design/admin/content/job', 'Remove %count locations of %name', null,
                                                                 array( '%count' => count( $jobRemoveIDs ), '%name' => $object->attribute( 'name' ) ) ),
                                                   \ezpI18n::tr( 'design/admin/content/job', 'Only the selected locations are removed; the object keeps its other locations.' ),
                                                   $jobHidden, (int) $redirectNodeID );
                    if ( $jobResult )
                        return $jobResult;
                }

                if ( \eZOperationHandler::operationIsAvailable( 'content_removelocation' ) )
                {
                    $operationResult = \eZOperationHandler::execute( 'content',
                                                                    'removelocation', array( 'node_list' => array_keys( $removeList ) ),
                                                                    null,
                                                                    true );
                }
                else
                {
                    \eZContentOperationCollection::removeNodes( array_keys( $removeList ) );
                }
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $redirectNodeID, $languageCode ) ) );
        }
        else if ( $http->hasPostVariable( 'EditButton' )  )
        {
            if ( $http->hasPostVariable( 'ContentObjectID' ) )
            {
                $parameters = array( $http->postVariable( 'ContentObjectID' ) );
                if ( $http->hasPostVariable( 'ContentObjectVersion' ) )
                {
                    $parameters[] = $http->postVariable( 'ContentObjectVersion' );
                    if ( $http->hasPostVariable( 'ContentObjectLanguageCode' ) )
                    {
                        $parameters[] = $http->postVariable( 'ContentObjectLanguageCode' );
                    }
                }
                else
                {
                    if ( $http->hasPostVariable( 'ContentObjectLanguageCode' ) )
                    {
                        $languageCode = $http->postVariable( 'ContentObjectLanguageCode' );
                        if ( $languageCode == '' )
                        {
                            $parameters[] = 'a'; // this will be treatead as not entering the version number and offering
                                                 // list with new languages
                        }
                        else
                        {
                            $parameters[] = 'f'; // this will be treatead as not entering the version number
                            $parameters[]= $languageCode;
                        }
                    }
                }

                if ( $http->hasPostVariable( 'RedirectURIAfterPublish' ) )
                {
                    $http->setSessionVariable( 'RedirectURIAfterPublish', $http->postVariable( 'RedirectURIAfterPublish' ) );
                }
                if ( $http->hasPostVariable( 'RedirectIfDiscarded' ) )
                {
                    $http->setSessionVariable( 'RedirectIfDiscarded', $http->postVariable( 'RedirectIfDiscarded' ) );
                }

                $module->redirectToView( 'edit', $parameters );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }
        }
        else if ( $http->hasPostVariable( 'PreviewPublishButton' )  )
        {
            if ( $http->hasPostVariable( 'ContentObjectID' ) )
            {
                $parameters = array( $http->postVariable( 'ContentObjectID' ) );
                if ( $http->hasPostVariable( 'ContentObjectVersion' ) )
                {
                    $parameters[] = $http->postVariable( 'ContentObjectVersion' );
                    if ( $http->hasPostVariable( 'ContentObjectLanguageCode' ) )
                    {
                        $parameters[] = $http->postVariable( 'ContentObjectLanguageCode' );
                    }
                }
                $module->setCurrentAction( 'Publish', 'edit' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->run( 'edit', $parameters ) );
            }
        }
        else if ( $http->hasPostVariable( 'AddLocationsButton' ) || $http->hasPostVariable( 'AddLocationsAction' ) )
        {
            // "Add a location for selected" in the sub items list: one new location for each selected item's
            // object under a node chosen in the browse page; many (or the "background" choice) as an addlocation
            // content job (doc/eng-us/bc/6.0/content-jobs.md)
            return $this->viewResult( isset( $Result ) ? $Result : null, $this->addLocations( $module, $http, $viewMode, $languageCode ) );
        }
        else if ( $http->hasPostVariable( 'RemoveButton' ) )
        {
            $viewMode = $http->postVariable( 'ViewMode', 'full' );

            $contentNodeID = $http->postVariable( 'ContentNodeID', 2 );
            $contentObjectID = $http->postVariable( 'ContentObjectID', 1 );

            $hideRemoveConfirm = false;
            if ( $http->hasPostVariable( 'HideRemoveConfirmation' ) )
                $hideRemoveConfirm = $http->postVariable( 'HideRemoveConfirmation' ) ? true : false;

            if ( $http->hasPostVariable( 'DeleteIDArray' ) or $http->hasPostVariable( 'SelectedIDArray' ) )
            {
                if ( $http->hasPostVariable( 'SelectedIDArray' ) )
                    $deleteIDArray = $http->postVariable( 'SelectedIDArray' );
                else
                    $deleteIDArray = $http->postVariable( 'DeleteIDArray' );

                if ( is_array( $deleteIDArray ) && count( $deleteIDArray ) > 0 )
                {
                    $http->setSessionVariable( 'CurrentViewMode', $viewMode );
                    $http->setSessionVariable( 'ContentNodeID', $contentNodeID );
                    $http->setSessionVariable( 'HideRemoveConfirmation', $hideRemoveConfirm );
                    $http->setSessionVariable( 'DeleteIDArray', $deleteIDArray );
                    $object = \eZContentObject::fetch( $contentObjectID );
                    if ( $object instanceof \eZContentObject )
                    {
                        $section = \eZSection::fetch( $object->attribute( 'section_id' ) );
                    }
                    if ( isset($section) && $section )
                        $navigationPartIdentifier = $section->attribute( 'navigation_part_identifier' );
                    else
                        $navigationPartIdentifier = null;
                    if ( $navigationPartIdentifier and $navigationPartIdentifier == 'ezusernavigationpart' )
                    {
                        $module->redirectTo( $module->functionURI( 'removeuserobject' ) . '/' );
                    }
                    elseif ( $navigationPartIdentifier and $navigationPartIdentifier == 'ezmedianavigationpart' )
                    {
                        $module->redirectTo( $module->functionURI( 'removemediaobject' ) . '/' );
                    }
                    else
                    {
                        $module->redirectTo( $module->functionURI( 'removeobject' ) . '/' );
                    }
                }
                else
                {
                    $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $contentNodeID . '/' );
                }
            }
            else
            {
                $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $contentNodeID . '/' );
            }
        }
        else if ( $http->hasPostVariable( 'MoveButton' ) )
        {
            /* action for multi select move, uses same interface as RemoveButton */
            $viewMode = $http->postVariable( 'ViewMode', 'full' );

            $parentNodeID = $http->postVariable( 'ContentNodeID', 2 );
            $parentObjectID = $http->postVariable( 'ContentObjectID', 1 );

            if ( $http->hasPostVariable( 'DeleteIDArray' ) or $http->hasPostVariable( 'SelectedIDArray' ) )
            {
                if ( $http->hasPostVariable( 'SelectedIDArray' ) )
                    $moveIDArray = $http->postVariable( 'SelectedIDArray' );
                else
                    $moveIDArray = $http->postVariable( 'DeleteIDArray' );

                if ( is_array( $moveIDArray ) && count( $moveIDArray ) > 0 )
                {
                    $ignoreNodesSelect = array();
                    $ignoreNodesSelectSubtree = array();
                    $ignoreNodesClick = array();
                    $classIDArray = array();
                    $classIdentifierArray = array();
                    $classGroupArray = array();
                    $sectionIDArray = array();
                    $objectNameArray = array();

                    foreach( $moveIDArray as $nodeID )
                    {
                        $node = \eZContentObjectTreeNode::fetch( $nodeID );
                        if ( !$node )
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                        if ( !$node->canMoveFrom() )
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );

                        $object = $node->object();
                        if ( !$object )
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                        $class = $object->contentClass();

                        $classIDArray[] = $class->attribute( 'id' );
                        $classIdentifierArray[] = $class->attribute( 'identifier' );
                        $classGroupArray = array_merge( $classGroupArray, $class->attribute( 'ingroup_id_list' ) );
                        $sectionIDArray[] = $object->attribute( 'section_id' );
                        $objectNameArray[] = $object->attribute( 'name' );

                        $publishedAssigned = $object->assignedNodes( false );
                        foreach ( $publishedAssigned as $element )
                        {
                            $ignoreNodesSelect[] = $element['node_id'];
                            $ignoreNodesSelectSubtree[] = $element['node_id'];
                            $ignoreNodesClick[]  = $element['node_id'];
                            $ignoreNodesSelect[] = $element['parent_node_id'];
                        }
                    }

                    $parentNode = \eZContentObjectTreeNode::fetch( $parentNodeID );
                    if ( !$parentNode )
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                    $parentObject = $parentNode->object();
                    if ( !$parentObject )
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );
                    $parentObjectID = $parentObject->attribute( 'id' );

                    $ignoreNodesSelect = array_unique( $ignoreNodesSelect );
                    $ignoreNodesSelectSubtree = array_unique( $ignoreNodesSelectSubtree );
                    $ignoreNodesClick = array_unique( $ignoreNodesClick );

                    $classIDArray = array_unique( $classIDArray );
                    $classIdentifierArray = array_unique( $classIdentifierArray );
                    $classGroupArray = array_unique( $classGroupArray );
                    $sectionIDArray = array_unique( $sectionIDArray );

                    \eZContentBrowse::browse( array( 'action_name' => 'MoveNode',
                                                    'description_template' => 'design:content/browse_move_node.tpl',
                                                    'keys' => array( 'class' => $classIDArray,
                                                                     'class_id' => $classIdentifierArray,
                                                                     'classgroup' => $classGroupArray,
                                                                     'section' => $sectionIDArray ),
                                                    'ignore_nodes_select' => $ignoreNodesSelect,
                                                    'ignore_nodes_select_subtree' => $ignoreNodesSelectSubtree,
                                                    'ignore_nodes_click'  => $ignoreNodesClick,
                                                    'persistent_data' => array( 'ContentNodeID' => implode( ',', $moveIDArray ),
                                                                                'ViewMode' => $viewMode,
                                                                                'ContentObjectLanguageCode' => $languageCode,
                                                                                'MoveNodeAction' => '1' ),
                                                    'permission' => array( 'access' => 'create',
                                                                           'contentclass_id' => $classIDArray ),
                                                    'content' => array( 'name_list' => $objectNameArray, 'node_id_list' => $moveIDArray ),
                                                    'start_node' => $parentNodeID,
                                                    'cancel_page' => $module->redirectionURIForModule( $module, 'view', array( $viewMode, $parentNodeID, $languageCode ) ),
                                                    'from_page' => "/content/action" ),
                                             $module );
                }
                else
                {
                    \eZDebug::writeError( "Empty SelectedIDArray parameter for action " . $module->currentAction(),
                                         'content/action' );
                    $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $parentNodeID . '/' );
                }
            }
            else
            {
                \eZDebug::writeError( "Missing SelectedIDArray parameter for action " . $module->currentAction(),
                                     'content/action' );
                $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $parentNodeID . '/' );
            }
        }
        else if ( $http->hasPostVariable( 'CopyButton' ) )
        {
            /* action for multi select copy, uses same interface as MoveButton */
            $viewMode = $http->postVariable( 'ViewMode', 'full' );

            $parentNodeID = $http->postVariable( 'ContentNodeID', 2 );
            $parentObjectID = $http->postVariable( 'ContentObjectID', 1 );

            if ( $http->hasPostVariable( 'DeleteIDArray' ) or $http->hasPostVariable( 'SelectedIDArray' ) )
            {
                if ( $http->hasPostVariable( 'SelectedIDArray' ) )
                    $copyIDArray = $http->postVariable( 'SelectedIDArray' );
                else
                    $copyIDArray = $http->postVariable( 'DeleteIDArray' );

                if ( is_array( $copyIDArray ) && count( $copyIDArray ) > 0 )
                {
                    $ignoreNodesSelect = array();
                    $ignoreNodesSelectSubtree = array();
                    $ignoreNodesClick = array();
                    $classIDArray = array();
                    $classIdentifierArray = array();
                    $classGroupArray = array();
                    $sectionIDArray = array();
                    $objectNameArray = array();

                    foreach( $copyIDArray as $nodeID )
                    {
                        $node = \eZContentObjectTreeNode::fetch( $nodeID );
                        if ( !$node )
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                        if ( !$node->canCreate() )
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );

                        $object = $node->object();
                        if ( !$object )
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                        $class = $object->contentClass();

                        $classIDArray[] = $class->attribute( 'id' );
                        $classIdentifierArray[] = $class->attribute( 'identifier' );
                        $classGroupArray = array_merge( $classGroupArray, $class->attribute( 'ingroup_id_list' ) );
                        $sectionIDArray[] = $object->attribute( 'section_id' );
                        $objectNameArray[] = $object->attribute( 'name' );

                        $publishedAssigned = $object->assignedNodes( false );
                        foreach ( $publishedAssigned as $element )
                        {
                            $ignoreNodesSelect[] = $element['node_id'];
                            $ignoreNodesSelectSubtree[] = $element['node_id'];
                            $ignoreNodesClick[]  = $element['node_id'];
                            $ignoreNodesSelect[] = $element['parent_node_id'];
                        }
                    }

                    $parentNode = \eZContentObjectTreeNode::fetch( $parentNodeID );
                    if ( !$parentNode )
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                    $parentObject = $parentNode->object();
                    if ( !$parentObject )
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );
                    $parentObjectID = $parentObject->attribute( 'id' );

                    $ignoreNodesSelect = array_unique( $ignoreNodesSelect );
                    $ignoreNodesSelectSubtree = array_unique( $ignoreNodesSelectSubtree );
                    $ignoreNodesClick = array_unique( $ignoreNodesClick );

                    $classIDArray = array_unique( $classIDArray );
                    $classIdentifierArray = array_unique( $classIdentifierArray );
                    $classGroupArray = array_unique( $classGroupArray );
                    $sectionIDArray = array_unique( $sectionIDArray );

                    \eZContentBrowse::browse( array( 'action_name' => 'CopyNode',
                                                    'description_template' => 'design:content/browse_copy_subtrees.tpl',
                                                    'keys' => array( 'class' => $classIDArray,
                                                                     'class_id' => $classIdentifierArray,
                                                                     'classgroup' => $classGroupArray,
                                                                     'section' => $sectionIDArray ),
                                                    'ignore_nodes_select' => $ignoreNodesSelect,
                                                    'ignore_nodes_select_subtree' => $ignoreNodesSelectSubtree,
                                                    'ignore_nodes_click'  => $ignoreNodesClick,
                                                    'persistent_data' => array( 'ContentNodeID' => implode( ',', $copyIDArray ),
                                                                                'ViewMode' => $viewMode,
                                                                                'ContentObjectLanguageCode' => $languageCode,
                                                                                'CopyNodeAction' => '1' ),
                                                    'permission' => array( 'access' => 'create',
                                                                           'contentclass_id' => $classIDArray ),
                                                    'content' => array( 'name_list' => $objectNameArray, 'node_id_list' => $copyIDArray ),
                                                    'start_node' => $parentNodeID,
                                                    'cancel_page' => $module->redirectionURIForModule( $module, 'view', array( $viewMode, $parentNodeID, $languageCode ) ),
                                                    'from_page' => "/content/action" ),
                                             $module );
                }
                else
                {
                    \eZDebug::writeError( "Empty SelectedIDArray parameter for action " . $module->currentAction(),
                                         'content/action' );
                    $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $parentNodeID . '/' );
                }
            }
            else
            {
                \eZDebug::writeError( "Missing SelectedIDArray parameter for action " . $module->currentAction(),
                                     'content/action' );
                $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $parentNodeID . '/' );
            }
        }
        else if ( $http->hasPostVariable( 'HideButton' ) || $http->hasPostVariable( 'UnhideButton' ) )
        {
            $viewMode = $http->postVariable( 'ViewMode', 'full' );
            $parentNodeID = $http->postVariable( 'ContentNodeID', 2 );
            $hideSelected = $http->hasPostVariable( 'HideButton' );

            if ( $http->hasPostVariable( 'DeleteIDArray' ) or $http->hasPostVariable( 'SelectedIDArray' ) )
            {
                if ( $http->hasPostVariable( 'SelectedIDArray' ) )
                    $nodeIDArray = $http->postVariable( 'SelectedIDArray' );
                else
                    $nodeIDArray = $http->postVariable( 'DeleteIDArray' );

                if ( is_array( $nodeIDArray ) && count( $nodeIDArray ) > 0 && $hideSelected
                     && \Exponential\Service\ReverseRelationCheck::hideMode() === \Exponential\Service\ReverseRelationCheck::WARN
                     && !$http->hasPostVariable( \Exponential\Service\ReverseRelationCheck::CONFIRMED_POST ) )
                {
                    // Reverse relations (content.ini [HideSettings] ReverseRelationCheck): the nodes about to be hidden
                    // that other objects point at, or whose objects have further locations, are listed first
                    $confirmation = self::hideConfirmation( $nodeIDArray, $parentNodeID, $viewMode, $languageCode );
                    if ( $confirmation !== null )
                        return $this->viewResult( $confirmation, null );
                }

                if ( is_array( $nodeIDArray ) && count( $nodeIDArray ) > 0 )
                {
                    foreach ( $nodeIDArray as $nodeID )
                    {
                        $node = \eZContentObjectTreeNode::fetch( $nodeID );
                        if ( !$node )
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel', array() ) );

                        if ( !$node->attribute( 'can_hide' ) )
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel', array() ) );

                        $isHidden = (bool)$node->attribute( 'is_hidden' );
                        if ( ( $hideSelected && $isHidden ) || ( !$hideSelected && !$isHidden ) )
                            continue;

                        if ( \eZOperationHandler::operationIsAvailable( 'content_hide' ) )
                        {
                            $operationResult = \eZOperationHandler::execute( 'content',
                                                                            'hide',
                                                                            array( 'node_id' => $nodeID ),
                                                                            null,
                                                                            true );
                        }
                        else
                        {
                            \eZContentOperationCollection::changeHideStatus( $nodeID );
                        }
                    }
                }
            }

            if ( $languageCode !== false )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $parentNodeID, $languageCode ) ) );
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $parentNodeID ) ) );
        }
        else if ( $http->hasPostVariable( 'UpdatePriorityButton' ) )
        {
            $viewMode = $http->postVariable( 'ViewMode', 'full' );

            if ( $http->hasPostVariable( 'ContentNodeID' ) )
            {
                $contentNodeID = $http->postVariable( 'ContentNodeID' );
            }
            else
            {
                \eZDebug::writeError( "Variable 'ContentNodeID' can not be found in template." );
                $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $contentNodeID . '/' );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }
            if ( $http->hasPostVariable( 'Priority' ) and $http->hasPostVariable( 'PriorityID' ) )
            {
                $contentNode = \eZContentObjectTreeNode::fetch( $contentNodeID );
                if ( !$contentNode->attribute( 'can_edit' ) )
                {
                    \eZDebug::writeError( 'Current user can not update the priorities because he has no permissions to edit the node' );
                    $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $contentNodeID . '/' );
                    return $this->viewResult( isset( $Result ) ? $Result : null, null );
                }
                $priorityArray = $http->postVariable( 'Priority' );
                $priorityIDArray = $http->postVariable( 'PriorityID' );

                if ( \eZOperationHandler::operationIsAvailable( 'content_updatepriority' ) )
                {
                    $operationResult = \eZOperationHandler::execute( 'content', 'updatepriority',
                                                                     array( 'node_id' => $contentNodeID,
                                                                            'priority' => $priorityArray,
                                                                            'priority_id' => $priorityIDArray ), null, true );
                }
                else
                {
                    \eZContentOperationCollection::updatePriority( $contentNodeID, $priorityArray, $priorityIDArray );
                }
            }

            if ( $http->hasPostVariable( 'ContentObjectID' ) )
            {
                $objectID = $http->postVariable( 'ContentObjectID' );
                \eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
            }

            if ( $http->hasPostVariable( 'RedirectURIAfterPriority' ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $http->postVariable( 'RedirectURIAfterPriority' ) ) );
            }
            $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $contentNodeID . '/' );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }
        else if ( $http->hasPostVariable( "ActionAddToBookmarks" ) )
        {
            $user = \eZUser::currentUser();
            $nodeID = false;
            if ( $http->hasPostVariable( 'ContentNodeID' ) )
            {
                $nodeID = $http->postVariable( 'ContentNodeID' );
                $node = \eZContentObjectTreeNode::fetch( $nodeID );
                // the optional folder (BookmarkFolderID, 0 or missing is the top level)
                $folderID = $http->hasPostVariable( 'BookmarkFolderID' ) ? (int) $http->postVariable( 'BookmarkFolderID' ) : false;
                $bookmark = \eZContentBrowseBookmark::createNew( $user->id(), $nodeID, $node->attribute( 'name' ), $folderID );
            }
            if ( !$nodeID )
            {
                $contentINI = \eZINI::instance( 'content.ini' );
                $nodeID = $contentINI->variable( 'NodeSettings', 'RootNode' );
            }

            $viewMode = $http->postVariable( 'ViewMode', 'full' );

            $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $nodeID . '/' );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }
        else if ( $http->hasPostVariable( "ActionAddToNotification" ) )
        {
            $nodeID = $http->postVariable( 'ContentNodeID' );
            $module->redirectTo( 'notification/addtonotification/' . $nodeID . '/' );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }
        else if ( $http->hasPostVariable( "ContentObjectID" )  )
        {
            $objectID = $http->postVariable( "ContentObjectID" );

            // Check which action to perform
            if ( $http->hasPostVariable( "ActionAddToBasket" ) )
            {
                $shopModule = \eZModule::exists( "shop" );
                $result = $shopModule->run( "basket", array() );
                if ( isset( $result['content'] ) && $result['content'] )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $result );
                }
                else
                {
                    $module->setExitStatus( $shopModule->exitStatus() );
                    $module->setRedirectURI( $shopModule->redirectURI() );
                }
            }
            else if ( $http->hasPostVariable( "ActionAddToWishList" ) )
            {
                if ( !\eZUser::isCurrentUserRegistered() )
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );

                $shopModule = \eZModule::exists( "shop" );
                $result = $shopModule->run( "wishlist", array() );
                $module->setExitStatus( $shopModule->exitStatus() );
                $module->setRedirectURI( $shopModule->redirectURI() );
            }
            else if ( $http->hasPostVariable( "ActionPreview" ) )
            {
                $user = \eZUser::currentUser();
                $object = \eZContentObject::fetch(  $objectID );
                // an object that no longer exists (the form of a removed object sent again) ended in
                // "Call to a member function attribute() on null", as ActionRemove did
                if ( !$object instanceof \eZContentObject )
                {
                    return $this->viewResult( null, $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                }
                $module->redirectTo( $module->functionURI( 'versionview' ) . '/' . $objectID . '/' . $object->attribute( 'current_version' ) . '/' );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );

            }
            else if ( $http->hasPostVariable( "ActionRemove" ) )
            {
                $viewMode = $http->postVariable( 'ViewMode', 'full' );

                $parentNodeID = 2;
                $contentNodeID = null;
                if ( $http->hasPostVariable( 'ContentNodeID' ) and is_numeric( $http->postVariable( 'ContentNodeID' ) ) )
                {
                    $contentNodeID = $http->postVariable( 'ContentNodeID' );
                    $node = \eZContentObjectTreeNode::fetch( $contentNodeID );
                    // a node ID that no longer exists (form sent again after the removal) ended in
                    // "Call to a member function attribute() on null"; answered like the other branches with a missing node.
                    if ( !$node instanceof \eZContentObjectTreeNode )
                    {
                        return $this->viewResult( null, $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                    }
                    $parentNodeID = $node->attribute( 'parent_node_id' );
                }

                $contentObjectID = $http->postVariable( 'ContentObjectID', 1 );

                $hideRemoveConfirm = false;
                if ( $http->hasPostVariable( 'HideRemoveConfirmation' ) )
                    $hideRemoveConfirm = $http->postVariable( 'HideRemoveConfirmation' ) ? true : false;

                if ( $contentNodeID != null )
                {
                    $http->setSessionVariable( 'CurrentViewMode', $viewMode );
                    $http->setSessionVariable( 'ContentNodeID', $parentNodeID );
                    $http->setSessionVariable( 'HideRemoveConfirmation', $hideRemoveConfirm );
                    $http->setSessionVariable( 'DeleteIDArray', array( $contentNodeID ) );

                    $http->setSessionVariable( 'RedirectURIAfterRemove', $http->postVariable( 'RedirectURIAfterRemove', false ) );
                    $http->setSessionVariable( 'RedirectIfCancel', $http->postVariable( 'RedirectIfCancel', false ) );

                    $object = \eZContentObject::fetchByNodeID( $contentNodeID );
                    if ( $object instanceof \eZContentObject )
                    {
                        $section = \eZSection::fetch( $object->attribute( 'section_id' ) );
                    }
                    if ( isset($section) && $section )
                        $navigationPartIdentifier = $section->attribute( 'navigation_part_identifier' );
                    else
                        $navigationPartIdentifier = null;
                    if ( $navigationPartIdentifier and $navigationPartIdentifier == 'ezusernavigationpart' )
                    {
                        $module->redirectTo( $module->functionURI( 'removeuserobject' ) . '/' );
                    }
                    elseif ( $navigationPartIdentifier and $navigationPartIdentifier == 'ezmedianavigationpart' )
                    {
                        $module->redirectTo( $module->functionURI( 'removemediaobject' ) . '/' );
                    }
                    else
                    {
                        $module->redirectTo( $module->functionURI( 'removeobject' ) . '/' );
                    }
                }
                else
                    $module->redirectToView( 'view', array( $viewMode, $parentNodeID ) );
            }
            else if ( $http->hasPostVariable( "ActionCollectInformation" ) )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->run( "collectinformation", array() ) );
            }
            else if( $http->hasPostVariable( 'CreateNodeFeed' ) || $http->hasPostVariable( 'RemoveNodeFeed' ) )
            {
                // First, do permission checking
                $user = \eZUser::currentUser();
                $hasAccess = $user->hasAccessTo( 'rss', 'edit' );
                if ( $hasAccess['accessWord'] === 'no' )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
                }

                // Then make sure we have node id parameter
                if ( !$http->hasPostVariable( 'NodeID' ) )
                {
                    \eZDebug::writeError( 'Create/ Remove NodeFeed: missing node ID parameter.', 'content-action-handler' );
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                }

                $nodeID = $http->postVariable( 'NodeID' );
                if ( $http->hasPostVariable( 'CreateNodeFeed' ) )
                {
                    if ( \eZOperationHandler::operationIsAvailable( 'content_createnodefeed' ) )
                    {
                        $operationResult = \eZOperationHandler::execute( 'content',
                                                                        'createnodefeed', array( 'node_id' => $nodeID ),
                                                                        null,
                                                                        true );
                    }
                    else
                    {
                        $operationResult = \eZContentOperationCollection::createFeedForNode( $nodeID );
                    }
                }
                else // DisableRSS
                {
                    if ( \eZOperationHandler::operationIsAvailable( 'content_removenodefeed' ) )
                    {
                        $operationResult = \eZOperationHandler::execute( 'content',
                                                                        'removenodefeed', array( 'node_id' => $nodeID ),
                                                                        null,
                                                                        true );
                    }
                    else
                    {
                        $operationResult = \eZContentOperationCollection::removeFeedForNode( $nodeID );
                    }
                }

                if ( !isset( $operationResult['status'] ) || !$operationResult['status'] )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                }

                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', $nodeID ) ) );
            }
            else
            {
                // Check if there are any custom actions to handle
                $customActions = \eZINI::instance( 'datatype.ini' )->variable( 'ViewSettings', 'CustomActionMap' );
                foreach( $customActions as $customActionName => $customActionUrl )
                {
                    if ( $http->hasPostVariable( $customActionName ) )
                    {
                        if ( strpos( $customActionUrl, '/' ) !== false )
                        {
                            list( $customActionModuleName, $customActionViewName ) = explode( '/', $customActionUrl );
                            $customActionModule = \eZModule::exists( $customActionModuleName );
                            if ( !$customActionModule instanceof \eZModule )
                            {
                                \eZDebug::writeError( "Could not load custom action module for: $customActionUrl", "kernel/content/action.php" );
                            }

                            $result = $customActionModule->run( $customActionViewName, array() );
                            if ( isset( $result['content'] ) && $result['content'] )
                            {
                                return $this->viewResult( isset( $Result ) ? $Result : null,  $result );
                            }
                            else
                            {
                                $module->setExitStatus( $customActionModule->exitStatus() );
                                $module->setRedirectURI( $customActionModule->redirectURI() );
                                return $this->viewResult( isset( $Result ) ? $Result : null,  $result );
                            }
                        }
                        else
                        {
                            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->run( $customActionUrl ) );
                        }
                    }
                }

                // look for custom content action handlers
                $contentINI = \eZINI::instance( 'content.ini' );
                $extensionDirectories = $contentINI->variable( 'ActionSettings', 'ExtensionDirectories' );
                foreach ( $extensionDirectories as $extensionDirectory )
                {
                    $extensionBase = \eZExtension::extensionPath( $extensionDirectory );
                    if ( $extensionBase === false )
                        continue;

                    $extensionPath = $extensionBase . '/actions/content_actionhandler.php';
                    if ( file_exists( $extensionPath ) )
                    {
                        include_once( $extensionPath );
                        $actionFunction = $extensionDirectory . '_ContentActionHandler';
                        if ( function_exists( $actionFunction ) )
                        {
                            $actionResult = $actionFunction( $module, $http, $objectID );
                            if ( $actionResult )
                                return $this->viewResult( isset( $Result ) ? $Result : null,  $actionResult );
                        }
                    }
                }
                \eZDebug::writeError( "Unknown content object action", "kernel/content/action.php" );

                $fallbackNodeID = $http->postVariable( 'ContentNodeID', $http->postVariable( 'NodeID', 2 ) );
                if ( $languageCode !== false )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', $fallbackNodeID, $languageCode ) ) );
                }

                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', $fallbackNodeID ) ) );
            }
        }
        else if ( $http->hasPostVariable( 'RedirectButton' ) )
        {
            if ( $http->hasPostVariable( 'RedirectURI' ) )
            {
                $module->redirectTo( $http->postVariable( 'RedirectURI' ) );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }
        }
        else if ( $http->hasPostVariable( 'DestinationURL' ) )
        {
            $postVariables = $http->attribute( 'post' );
            $destinationURL = $http->postVariable( 'DestinationURL' );
            $additionalParams = '';

            foreach( $postVariables as $key => $value )
            {
                if ( is_array( $value ) )
                {
                    $value = implode( ',', $value );
                }
                if ( strpos( $key, 'Param' ) === 0 )
                {
                    $destinationURL .= '/' . $value;
                }
                else if ( $key != 'DestinationURL' &&
                          $key != 'Submit' )
                {
                    $additionalParams .= "/$key/$value";
                }
            }

            $module->redirectTo( '/' . $destinationURL . $additionalParams );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }
        else if ( $module->isCurrentAction( 'ClearViewCache' ) or
                  $module->isCurrentAction( 'ClearViewCacheSubtree' ) )
        {
            if ( !$module->hasActionParameter( 'ObjectID' ) )
            {
                \eZDebug::writeError( "Missing ObjectID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }
            if ( !$module->hasActionParameter( 'NodeID' ) )
            {
                \eZDebug::writeError( "Missing NodeID parameter for action " . $module->currentAction(),
                                     'content/action' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( 'full', 2 ) ) );
            }

            $objectID = $module->actionParameter( 'ObjectID' );
            $nodeID = $module->actionParameter( 'NodeID' );

            $object = \eZContentObject::fetch( $objectID );
            if ( !$object )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
            }

            $user = \eZUser::currentUser();
            $result = $user->hasAccessTo( 'setup', 'managecache' );
            if ( $result['accessWord'] != 'yes' )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            }

            if ( $module->isCurrentAction( 'ClearViewCache' ) )
            {
                \eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
            }
            else
            {
                $node = \eZContentObjectTreeNode::fetch( $nodeID );
                if ( !$node )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                }

                \eZContentObjectTreeNode::clearViewCacheForSubtree( $node );
            }

            if ( $module->hasActionParameter( 'CurrentURL' ) )
            {
                $currentURL = $module->actionParameter( 'CurrentURL' );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $currentURL ) );
            }

            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'view', array( $viewMode, $nodeID, $languageCode ) ) );
        }
        else if ( $module->isCurrentAction( 'UploadFile' ) )
        {
            if ( !$module->hasActionParameter( 'UploadActionName' ) )
            {
                \eZDebug::writeError( "Missing UploadActionName parameter for action " . $module->currentAction(),
                                     'content/action' );
                \eZRedirectManager::redirectTo( $module, 'content/view/full/2', true );
                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }

            $user = \eZUser::currentUser();
            $result = $user->hasAccessTo( 'content', 'create' );
            if ( $result['accessWord'] != 'yes' )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            }

            $uploadActionName = $module->actionParameter( 'UploadActionName' );
            $parameters = array( 'action_name' => $uploadActionName );

            // Check for locations for the new object
            if ( $module->hasActionParameter( 'UploadParentNodes' ) )
            {
                $parentNodes = $module->actionParameter( 'UploadParentNodes' );
                if ( !is_array( $parentNodes ) )
                    $parentNodes = array( $parentNodes );

                foreach ( $parentNodes as $parentNodeID )
                {
                    $parentNode = \eZContentObjectTreeNode::fetch( $parentNodeID );
                    if ( !is_object( $parentNode ) )
                    {
                        \eZDebug::writeError( "Cannot upload file as child of parent node $parentNodeID, the parent does not exist",
                                             'content/action:' . $module->currentAction() );
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
                    }
                    if ( !$parentNode->canCreate() )
                    {
                        \eZDebug::writeError( "Cannot upload file as child of parent node $parentNodeID, no permissions" . $module->currentAction(),
                                             'content/action:' . $module->currentAction() );
                        return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
                    }
                }
                $parameters['parent_nodes'] = $parentNodes;
            }

            // Check for redirection to current page
            if ( $module->hasActionParameter( 'UploadRedirectBack' ) )
            {
                if ( $module->actionParameter( 'UploadRedirectBack' ) == 1 )
                {
                    $parameters['result_uri'] = \eZRedirectManager::redirectURI( $module, 'content/view/full/2', true );
                }
                else if ( $module->actionParameter( 'UploadRedirectBack' ) == 2 )
                {
                    $parameters['result_uri'] = \eZRedirectManager::redirectURI( $module, 'content/view/full/2', false );
                }
            }

            // Check for redirection to specific page
            if ( $module->hasActionParameter( 'UploadRedirectURI' ) )
            {
                $parameters['result_uri'] = $module->actionParameter( 'UploadRedirectURI' );
            }

            \eZContentUpload::upload( $parameters, $module );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }
        /*else if ( $http->hasPostVariable( 'RemoveObject' ) )
        {
            $removeObjectID = $http->postVariable( 'RemoveObject' );
            if ( is_numeric( $removeObjectID ) )
            {
                $contentObject = eZContentObject::fetch( $removeObjectID );
                if ( $contentObject->attribute( 'can_remove' ) )
                {
                    $contentObject->removeThis();
                }
            }
            $module->redirectTo( $module->functionURI( 'view' ) . '/' . $viewMode . '/' . $topLevelNode . '/' );
            return;
        }*/
        else if ( !isset( $result ) )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }

        // return module contents
        $Result = array();
        $Result['content'] = isset( $result ) ? $result : null;

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
