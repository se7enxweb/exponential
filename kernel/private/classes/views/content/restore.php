<?php
/**
 * The code of kernel/content/restore.php, moved into a class (#207 stage 1). The file kernel/content/restore.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/restore.php:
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

class Restore extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $objectID = $Params['ObjectID'];
        $module = $Params['Module'];

        $object = \eZContentObject::fetch( $objectID );
        if ( !is_object( $object ) )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }
        if ( $object->attribute( 'status' ) != \eZContentObject::STATUS_ARCHIVED )
        {
            \eZDebug::writeError( "Object with ID " . (int)$objectID . " is not archived, cannot restore." );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'trash' ) );
        }

        $ini = \eZINI::instance();
        $userClassID = $ini->variable( "UserSettings", "UserClassID" );

        if ( $module->isCurrentAction( 'Cancel' ) )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'trash' ) );
        }

        $class = $object->contentClass();
        $version = $object->attribute( 'current' );

        $location = null;
        $trashNode = \eZContentObjectTrashNode::fetchByContentObjectID( $objectID );
        if ( $trashNode instanceof \eZContentObjectTrashNode )
        {
            $location = $trashNode->attribute( 'original_parent' );
        }

        if ( $module->isCurrentAction( 'Confirm' ) )
        {
            $type = $module->actionParameter( 'RestoreType' );
            if ( $type == 1 )
            {
                if ( $location === null )
                {
                    // Location unavailable – fall back to browse mode
                    $type = 2;
                }
                else
                {
                    $selectedNodeIDArray = array( $location->attribute( 'node_id' ) );
                    $module->setCurrentAction( 'AddLocation' );
                }
            }
            elseif ( $type == 2 )
            {
                $languageCode = $object->attribute( 'initial_language_code' );
                \eZContentBrowse::browse( array( 'action_name' => 'AddNodeAssignment',
                                                'description_template' => 'design:content/browse_placement.tpl',
                                                'keys' => array( 'class' => $class->attribute( 'id' ),
                                                                 'class_id' => $class->attribute( 'identifier' ),
                                                                 'classgroup' => $class->attribute( 'ingroup_id_list' ),
                                                                 'section' => $object->attribute( 'section_id' ) ),
                                                'ignore_nodes_select' => array(),
                                                'ignore_nodes_click'  => array(),
                                                'persistent_data' => array( 'ContentObjectID' => $objectID,
                                                                            'AddLocationAction' => '1' ),
                                                'content' => array( 'object_id' => $objectID,
                                                                    'object_version' => $version->attribute( 'version' ),
                                                                    'object_language' => $languageCode ),
                                                'cancel_page' => '/content/trash/',
                                                'from_page' => "/content/restore/" . $objectID ),
                                         $module );

                return $this->viewResult( isset( $Result ) ? $Result : null, null );
            }
        }

        if ( $module->isCurrentAction( 'AddLocation' ) )
        {
            // If $selectedNodeIDArray is already set then use it as it is,
            // if not get the browse data.
            if ( !isset( $selectedNodeIDArray ) )
            {
                $selectedNodeIDArray = \eZContentBrowse::result( 'AddNodeAssignment' );
                if ( !$selectedNodeIDArray )
                {
                    return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectToView( 'trash' ) );
                }
            }

            // the restore itself is shared with the set objects of the API (expContentObjectActions::restoreFromTrash(),
            // doc/eng-us/headless/objects.md): content/create below every parent first, then the locations, the publish,
            // out of the trash, the audit and the caches
            if ( !class_exists( '\expContentObjectActions' ) )
                require_once 'kernel/classes/expcontentobjectactions.php';
            $restored = \expContentObjectActions::restoreFromTrash( $object, $selectedNodeIDArray );
            if ( $restored['status'] === 'denied' )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );
            }
            if ( $restored['status'] !== null && $restored['status'] != \eZModuleOperationInfo::STATUS_CONTINUE )
            {
                switch( $restored['status'] )
                {
                    case \eZModuleOperationInfo::STATUS_HALTED:
                    case \eZModuleOperationInfo::STATUS_CANCELLED:
                    {
                        $module->redirectToView( 'trash' );
                    }
                }
            }
            $mainNodeID = $restored['main_node_id'];

            $module->redirectToView( 'view', array( 'full', $mainNodeID ) );
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        $tpl = \eZTemplate::factory();

        $res = \eZTemplateDesignResource::instance();

        $designKeys = array( array( 'object', $object->attribute( 'id' ) ), // Object ID
                             array( 'remote_id', $object->attribute( 'remote_id' ) ),
                             array( 'class', $class->attribute( 'id' ) ), // Class ID
                             array( 'class_identifier', $class->attribute( 'identifier' ) ) ); // Class identifier

        $res->setKeys( $designKeys );

        $Result = array();

        $tpl->setVariable( "object",   $object );
        $tpl->setVariable( "version",  $version );
        $tpl->setVariable( "location", $location );

        $Result['content'] = $tpl->fetch( 'design:content/restore.tpl' );
        $Result['path'] = array( array( 'url'  => false,
                                        'text' => \ezpI18n::tr( "kernel/content/restore", "Restore object" ) ),
                                 array( 'url'  => false,
                                        'text' => $object->attribute( 'name' ) ) );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
