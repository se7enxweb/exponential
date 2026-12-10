<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The webhook list with the last delivery of each hook; a POST button toggles a hook. The form token of
 * ezformtoken guards the POST. D:add-workflow-webhooks-and-importers/10
 */

$Module = $Params['Module'];
$http = eZHTTPTool::instance();

$user = eZUser::currentUser();
$access = $user->hasAccessTo( 'expworkflow', 'hooks' );
if ( $access['accessWord'] === 'no' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

if ( strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) === 'POST' && $http->hasPostVariable( 'ToggleHookButton' ) )
{
    $hook = expWorkflowHook::fetchById( (int) $http->postVariable( 'HookId' ) );
    if ( $hook )
    {
        $hook->enabled = !$hook->enabled;
        $hook->save();
    }
    return $Module->redirectToView( 'hooks' );
}

$rows = array();
foreach ( expWorkflowHook::fetchAll() as $hook )
{
    $last = expWorkflowDelivery::fetchByHook( $hook->id, 1 );
    $rows[] = array( 'hook' => $hook, 'last' => $last ? $last[0] : false );
}

$tpl = eZTemplate::factory();
$tpl->setVariable( 'rows', $rows );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expworkflow/hooks/list.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'extension/expworkflow', 'Webhooks' ) ) );
