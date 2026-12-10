<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The workflow editor. An empty identifier starts a new definition. D:add-workflow-admin-ui/4
 */

$Module = $Params['Module'];

$user = eZUser::currentUser();
$access = $user->hasAccessTo( 'expworkflow', 'design' );
if ( $access['accessWord'] === 'no' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$identifier = (string) ( $Params['Identifier'] ?? '' );

// (version)/<n>: open that version; anything but the version the editor would pick is read-only.
$requested = isset( $Params['UserParameters']['version'] ) && ctype_digit( (string) $Params['UserParameters']['version'] )
    ? (int) $Params['UserParameters']['version'] : null;

$tpl = eZTemplate::factory();
$tpl->setVariable( 'conf', expWorkflowEditorConfig::forIdentifier( $identifier, $requested ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expworkflow/edit.tpl' );
$Result['path'] = array(
    array( 'url' => 'expworkflow/list', 'text' => ezpI18n::tr( 'extension/expworkflow', 'Editorial workflows' ) ),
    array( 'url' => false, 'text' => $identifier !== '' ? $identifier : ezpI18n::tr( 'extension/expworkflow', 'New workflow' ) ) );
