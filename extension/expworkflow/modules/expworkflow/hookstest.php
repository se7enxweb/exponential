<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Test send of one webhook: POST only, the form token of ezformtoken guards it. Sending is expWorkflowHookTester.
 * D:add-workflow-webhooks-and-importers/8, /10
 */

$Module = $Params['Module'];

$user = eZUser::currentUser();
$access = $user->hasAccessTo( 'expworkflow', 'hooks' );
if ( $access['accessWord'] === 'no' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

if ( strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) !== 'POST' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$hook = expWorkflowHook::fetchById( (int) $Params['Id'] );
if ( !$hook )
    return $Module->handleError( eZError::KERNEL_NOT_FOUND, 'kernel' );

$tpl = eZTemplate::factory();
$tpl->setVariable( 'hook', $hook );
$tpl->setVariable( 'result', ( new expWorkflowHookTester() )->test( $hook ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expworkflow/hooks/test.tpl' );
$Result['path'] = array( array( 'url' => 'expworkflow/hooks', 'text' => ezpI18n::tr( 'extension/expworkflow', 'Webhooks' ) ),
                         array( 'url' => false, 'text' => $hook->name ) );
