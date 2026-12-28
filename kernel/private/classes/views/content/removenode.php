<?php
/**
 * The code of kernel/content/removenode.php, moved into a class (#207 stage 1). The file kernel/content/removenode.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/removenode.php:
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

class Removenode extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $http = \eZHTTPTool::instance();

        $tpl = \eZTemplate::factory();

        $Module = $Params['Module'];
        $ObjectID = $Params['ObjectID'];

        $NodeID = $Params['NodeID'];
        if ( !isset( $EditVersion ) )
            $EditVersion = $Params['EditVersion'];

        $object = \eZContentObject::fetch( $ObjectID );
        if ( $object === null )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );

        if ( !$object->attribute( 'can_remove' ) )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_ACCESS_DENIED, 'kernel' ) );

        // The version being edited. Without one (0 stands for the current version) the assignment would go from the
        // published version
        $version = (int)$EditVersion > 0 ? $object->version( (int)$EditVersion ) : null;
        if ( !$version instanceof \eZContentObjectVersion )
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        $node = \eZContentObjectTreeNode::fetchNode( $ObjectID, $NodeID );
        if ( $node !== null )
            $ChildObjectsCount = $node->subTreeCount();
        else
            $ChildObjectsCount = 0;
        $ChildObjectsCount .= " ";
        if ( $ChildObjectsCount == 1 )
            $ChildObjectsCount .= \ezpI18n::tr( 'kernel/content/removenode',
                                          'child',
                                          '1 child' );
        else
            $ChildObjectsCount .= \ezpI18n::tr( 'kernel/content/removenode',
                                          'children',
                                          'several children' );

        if ( $Module->isCurrentAction( 'ConfirmAssignmentRemove' ) )
        {
            $nodeID = $http->postVariable( 'RemoveNodeID' ) ;
            $version->removeAssignment( $nodeID );
            $Module->redirectToView( "edit", array( $ObjectID, $EditVersion ) );
        }
        elseif ( $Module->isCurrentAction( 'CancelAssignmentRemove' ) )
        {
            $Module->redirectToView( "edit", array( $ObjectID, $EditVersion ) );
        }

        $tpl->setVariable( 'object', $object );
        $tpl->setVariable( 'edit_version', $EditVersion );
        $tpl->setVariable( 'content_version', $version );
        $tpl->setVariable( 'ChildObjectsCount', $ChildObjectsCount );
        $tpl->setVariable( 'node', $node );


        $Result['content'] = $tpl->fetch( 'design:node/removenode.tpl' );

        $Result['path'] = array( array( 'text' => $object->attribute( 'name' ),
                                        'url' => false ) );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
