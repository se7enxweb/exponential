<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The read-only publishing overview: definitions, kernel triggers, running work. D:add-workflow-admin-ui/8
 */

$Module = $Params['Module'];

$user = eZUser::currentUser();
$access = $user->hasAccessTo( 'expworkflow', 'design' );
if ( $access['accessWord'] === 'no' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$overview = new expWorkflowOverview();

// i18n placeholders are written %name; the findings carry bare names.
$prefixed = static function ( array $section )
{
    foreach ( $section['warnings'] as &$warning )
    {
        $params = array();
        foreach ( $warning['params'] as $name => $value )
            $params['%' . $name] = $value;
        $warning['params'] = $params;
    }
    return $section;
};

$tpl = eZTemplate::factory();
$tpl->setVariable( 'definitions', $prefixed( $overview->definitions() ) );
$tpl->setVariable( 'kernel', $prefixed( $overview->kernel() ) );
$tpl->setVariable( 'outward', $overview->outward() );
$tpl->setVariable( 'running', $overview->running() );
$tpl->setVariable( 'replaceable', expWorkflowReplaceableExtensions::installed() );
// Hook names and delivery state belong to the `hooks` policy, not `design`. D:add-workflow-webhooks-and-importers/15
$hooksAccess = $user->hasAccessTo( 'expworkflow', 'hooks' );
$tpl->setVariable( 'failing_hooks', $hooksAccess['accessWord'] === 'no' ? array( 'hooks' => array(), 'dead' => 0 ) : $overview->failingHooks() );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expworkflow/overview.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'extension/expworkflow', 'Publishing overview' ) ) );
