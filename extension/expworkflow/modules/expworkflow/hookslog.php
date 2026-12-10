<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The delivery log of one webhook, newest first, paginated. D:add-workflow-webhooks-and-importers/10
 */

$Module = $Params['Module'];
$http = eZHTTPTool::instance();

$user = eZUser::currentUser();
$access = $user->hasAccessTo( 'expworkflow', 'hooks' );
if ( $access['accessWord'] === 'no' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$hook = expWorkflowHook::fetchById( (int) $Params['Id'] );
if ( !$hook )
    return $Module->handleError( eZError::KERNEL_NOT_FOUND, 'kernel' );

$limit = 25;
$offset = max( 0, (int) ( $Params['UserParameters']['offset'] ?? 0 ) );
// One row more than the page tells the template whether a next page exists.
$deliveries = expWorkflowDelivery::fetchByHook( $hook->id, $offset + $limit + 1 );
$page = array_slice( $deliveries, $offset, $limit );

$tpl = eZTemplate::factory();
$tpl->setVariable( 'hook', $hook );
$tpl->setVariable( 'deliveries', $page );
$tpl->setVariable( 'offset', $offset );
$tpl->setVariable( 'limit', $limit );
$tpl->setVariable( 'has_next', count( $deliveries ) > $offset + $limit );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expworkflow/hooks/log.tpl' );
$Result['path'] = array( array( 'url' => 'expworkflow/hooks', 'text' => ezpI18n::tr( 'extension/expworkflow', 'Webhooks' ) ),
                         array( 'url' => false, 'text' => $hook->name ) );
