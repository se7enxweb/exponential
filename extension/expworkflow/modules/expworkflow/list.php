<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The list of workflow definitions with their running instances. D:add-workflow-admin-ui/9
 */

$Module = $Params['Module'];

$user = eZUser::currentUser();
$access = $user->hasAccessTo( 'expworkflow', 'design' );
if ( $access['accessWord'] === 'no' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$tpl = eZTemplate::factory();
$tpl->setVariable( 'rows', ( new expWorkflowListModel() )->rows() );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expworkflow/list.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'extension/expworkflow', 'Editorial workflows' ) ) );
