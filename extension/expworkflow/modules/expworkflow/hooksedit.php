<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Create ('new') or edit a webhook. Saving needs POST and StoreHookButton; the form token of ezformtoken guards the
 * POST. With errors nothing is stored and the form is shown again with the posted values.
 * D:add-workflow-webhooks-and-importers/10
 */

$Module = $Params['Module'];
$http = eZHTTPTool::instance();

$user = eZUser::currentUser();
$access = $user->hasAccessTo( 'expworkflow', 'hooks' );
if ( $access['accessWord'] === 'no' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$id = $Params['Id'] === 'new' ? 0 : (int) $Params['Id'];
$stored = $id > 0 ? expWorkflowHook::fetchById( $id ) : null;
if ( $id === 0 && $Params['Id'] !== 'new' || $id > 0 && !$stored )
    return $Module->handleError( eZError::KERNEL_NOT_FOUND, 'kernel' );

$loopback = false;
$ini = eZINI::instance( 'expworkflow.ini' );
if ( $ini->hasVariable( 'Webhook', 'AllowLoopbackHttp' ) )
    $loopback = $ini->variable( 'Webhook', 'AllowLoopbackHttp' ) === 'enabled';
$secret = expWorkflowWebhookSecret::fromIni();
// Never the key of the mail links. D:add-workflow-mail-approval-links/5
$reserved = array( $ini->hasVariable( 'MailApproval', 'LinkKeyRef' ) ? (string) $ini->variable( 'MailApproval', 'LinkKeyRef' ) : '' );
// Nor the callback token key: the receiver could mint tokens. D:add-workflow-inbound-callbacks/3
$reserved[] = $ini->hasVariable( 'Callback', 'TokenKeyRef' ) ? (string) $ini->variable( 'Callback', 'TokenKeyRef' ) : '';
// The registry lets the rules accept site event entries and feeds the help list. D:add-newsletter-subscriber-webhooks/3
$siteEvents = expWorkflowSiteEvents::fromIni();
$rules = new expWorkflowHookRules( $loopback, null, $secret->resolver(), $secret->envPrefix(), $reserved, $siteEvents );

$values = $stored
    ? array( 'name' => $stored->name, 'url' => $stored->url, 'secret_ref' => $stored->secretRef, 'events' => $stored->events,
             'payload_tpl' => $stored->payloadTpl, 'enabled' => $stored->enabled )
    : array( 'name' => '', 'url' => '', 'secret_ref' => '', 'events' => array(), 'payload_tpl' => '', 'enabled' => true );
$findings = expWorkflowHookForm::byField( array() );

if ( strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) === 'POST' && $http->hasPostVariable( 'StoreHookButton' ) )
{
    $values = expWorkflowHookForm::fromPost( $_POST );
    $check = $rules->check( $values );
    $findings = expWorkflowHookForm::byField( $check );
    // The name is unique in the table; say so here instead of failing in the INSERT.
    $sameName = expWorkflowHook::fetchByName( $values['name'] );
    if ( $sameName && $sameName->id !== $id )
    {
        $check['errors'][] = new expWorkflowFinding( expWorkflowHookRules::TARGET_HOOK, 'name', 'hook_name_taken' );
        $findings = expWorkflowHookForm::byField( $check );
    }
    if ( !expWorkflowHookForm::hasErrors( $check ) )
    {
        $hook = new expWorkflowHook( array( 'id' => $id ) + $values );
        $hook->save();
        return $Module->redirectToView( 'hooks' );
    }
}

$tpl = eZTemplate::factory();
$tpl->setVariable( 'id', $id );
$tpl->setVariable( 'values', $values );
$tpl->setVariable( 'events_text', expWorkflowHookForm::eventsText( $values['events'] ) );
$tpl->setVariable( 'findings', $findings );
$tpl->setVariable( 'site_events', $siteEvents->registered() );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expworkflow/hooks/edit.tpl' );
$Result['path'] = array( array( 'url' => 'expworkflow/hooks', 'text' => ezpI18n::tr( 'extension/expworkflow', 'Webhooks' ) ),
                         array( 'url' => false, 'text' => $stored ? $stored->name : ezpI18n::tr( 'extension/expworkflow', 'New webhook' ) ) );
