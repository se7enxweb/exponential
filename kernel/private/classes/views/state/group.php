<?php
/**
 * The code of kernel/state/group.php, moved into a class (#207 stage 1). The file kernel/state/group.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/state/group.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\State
{

class Group extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];
        $GroupIdentifier = $Params['GroupIdentifier'];
        $LanguageCode = $Params['Language'];

        $group = \eZContentObjectStateGroup::fetchByIdentifier( $GroupIdentifier );

        if ( !is_object( $group ) )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_FOUND, 'kernel' ) );
        }



        $tpl = \eZTemplate::factory();
        $http = \eZHTTPTool::instance();
        $feedback = array();
        $confirmRemove = false;

        $currentAction = $Module->currentAction();

        if ( !$group->isInternal() )
        {
            if ( $currentAction == 'Remove' && $Module->hasActionParameter( 'RemoveIDList' ) && !$http->hasPostVariable( 'ConfirmRemove' ) )
            {
                // Removing states moves their objects to another state and cannot be undone, so
                // the page first says what goes and where the objects go; the second post carries
                // ConfirmRemove.
                $info = Groups::describeGroup( $group, Groups::references() );
                $confirmRemove = Groups::removalConsequence( $info['states'], (array)$Module->actionParameter( 'RemoveIDList' ) );
                $confirmRemove['ids'] = array();
                foreach ( $confirmRemove['removed'] as $removedState )
                    $confirmRemove['ids'][] = $removedState['id'];
                if ( !$confirmRemove['removed'] )
                    $confirmRemove = false;
            }
            else if ( $currentAction == 'Remove' && $Module->hasActionParameter( 'RemoveIDList' ) )
            {
                $removeIDList = $Module->actionParameter( 'RemoveIDList' );
                // Audit (doc/eng-us/bc/6.0/audit.md, content.state.remove)
                if ( class_exists( 'expAuditHook' ) && \expAuditHook::on( 'content.state.remove' ) )
                {
                    foreach ( (array)$removeIDList as $removeID )
                    {
                        $removeState = \eZContentObjectState::fetchById( $removeID );
                        if ( $removeState )
                            \expAuditHook::emit( 'content.state.remove', array(
                                'object' => array( 'type' => 'state', 'id' => (int)$removeID, 'identifier' => (string)$removeState->attribute( 'identifier' ) ),
                                'target' => array( 'type' => 'state_group', 'id' => (int)$group->attribute( 'id' ), 'identifier' => (string)$group->attribute( 'identifier' ) ),
                                'before' => array( 'identifier' => (string)$removeState->attribute( 'identifier' ) ) ) );
                    }
                }
                $removedStateIDs = array();
                foreach ( $group->states() as $state )
                    if ( in_array( $state->attribute( 'id' ), (array)$removeIDList ) )
                        $removedStateIDs[] = $state->attribute( 'id' );
                $group->removeStatesByID( $removeIDList );
                foreach ( $removedStateIDs as $removedStateID )
                    \ezpEvent::getInstance()->notify( 'content/state/cache', array( $removedStateID ) );
                // the states that stay have new positions
                if ( $removedStateIDs )
                    \ezpEvent::getInstance()->notify( 'content/state/group/cache', array( $group->attribute( 'id' ) ) );
                $feedback[] = array( 'ok' => true, 'message' => \ezpI18n::tr( 'design/admin/state/group', 'The selected states were removed.' ) );
            }
            else if ( $currentAction == 'Edit' )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectTo( "state/group_edit/$GroupIdentifier" ) );
            }
            else if ( $currentAction == 'Create' )
            {
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectTo( "state/edit/$GroupIdentifier" ) );
            }
            else if ( $currentAction == 'UpdateOrder' && $Module->hasActionParameter( 'Order' ) )
            {
                $orderArray = $Module->actionParameter( 'Order' );
                asort( $orderArray );
                $stateIDList = array_keys( $orderArray );

                if ( $group->reorderStates( $stateIDList ) )
                {
                    \ezpEvent::getInstance()->notify( 'content/state/group/cache', array( $group->attribute( 'id' ) ) );
                    $feedback[] = array( 'ok' => true, 'message' => \ezpI18n::tr( 'design/admin/state/group', 'The order was saved. The first state is the default for new objects.' ) );
                }
                else
                    $feedback[] = array( 'ok' => false, 'message' => \ezpI18n::tr( 'design/admin/state/group', 'The order could not be saved: the list of states has changed. Look at it again and save once more.' ) );
            }
        }

        $LanguageCode = Groups::knownLocale( $LanguageCode );
        if ( $LanguageCode )
        {
            $group->setCurrentLanguage( $LanguageCode );
        }

        $tpl->setVariable( 'group', $group );
        $tpl->setVariable( 'group_info', Groups::describeGroup( $group, Groups::references(), $LanguageCode ) );
        $tpl->setVariable( 'state_feedback', $feedback );
        $tpl->setVariable( 'confirm_remove', $confirmRemove );
        $tpl->setVariable( 'current_language', $LanguageCode ? (string)$LanguageCode : '' );

        $Result = array(
            'path' => array(
                array( 'url' => false, 'text' => \ezpI18n::tr( 'kernel/state', 'State' ) ),
                array( 'url' => 'state/groups', 'text' => \ezpI18n::tr( 'kernel/state', 'Groups' ) ),
                array( 'url' => false, 'text' => $group->attribute( 'current_translation' )->attribute( 'name' ) )
            ),
            'content' => $tpl->fetch( 'design:state/group.tpl' )
        );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
