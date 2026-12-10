<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The editorial dashboard: one board per published definition, a column per stage. The cards come from
 * expWorkflowDashboardQuery::page(), whose server-side values win over the filters
 * passed here (the dashboard policy is read there); the model is expWorkflowDashboardBoard. D:add-workflow-review-options/8
 */

$Module = $Params['Module'];

$user = eZUser::currentUser();
$access = $user->hasAccessTo( 'expworkflow', 'dashboard' );
if ( $access['accessWord'] === 'no' )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$get = $_GET;
$filters = expWorkflowDashboardBoard::filters( $get );
$userId = (int) $user->attribute( 'contentobject_id' );

$policyScope = $access['accessWord'] === 'yes' ? '*' : $access['policies'];
$store = new expWorkflowDefinitionStore();
$definitions = array();
foreach ( $store->listVersions() as $row )
{
    if ( $row['status'] !== 'published' || !expWorkflowDashboardQuery::allowsWorkflow( $policyScope, $row['identifier'] ) )
        continue;
    $full = $store->fetch( $row['identifier'] );
    $definition = $full ? expWorkflowDefinition::fromJson( $full['body'] ) : null;
    if ( $definition )
        $definitions[] = array( 'identifier' => (string) $row['identifier'], 'name' => $definition->name(), 'stages' => $definition->stages() );
}

$pages = array();
foreach ( $definitions as $definition )
{
    foreach ( $definition['stages'] as $stage )
        $pages[$definition['identifier']][$stage['id']] = expWorkflowDashboardBoard::pageOf( $get, $definition['identifier'], $stage['id'] );
}

$query = new expWorkflowDashboardQuery();
$repository = new expWorkflowDbInstanceRepository();
$engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
$transitionAccess = $user->hasAccessTo( 'expworkflow', 'transition' );

// The buttons are the viewer's availableTransitions(), as the Workflow tab offers them; firing goes through the same server function.
$transitions = static function ( array $card ) use ( $repository, $engine, $user, $userId, $transitionAccess )
{
    if ( $transitionAccess['accessWord'] === 'no' )
        return array();
    $instance = $repository->loadByUuid( $card['uuid'] );
    $rows = $instance ? eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId ) : array();
    if ( !$rows )
        return array();
    $object = eZContentObject::fetch( (int) $instance->objectId );
    // No buttons for content the viewer may not read: the server function refuses it anyway. D:fix-workflow-security-hardening/3
    if ( !$object || !$object->canRead() )
        return array();
    $paths = array();
    foreach ( $object ? $object->assignedNodes() : array() as $node )
        $paths[] = $node->attribute( 'path_string' );
    $facts = $object ? array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ),
                              'paths' => $paths, 'language' => (string) $object->attribute( 'initial_language_code' ) ) : array();
    return $engine->availableTransitions( $instance, expWorkflowDefinition::fromJson( $rows[0]['body'] ),
        array( 'access' => $transitionAccess, 'userRoleIds' => $user->roleIDList(), 'facts' => $facts, 'userId' => $userId ) );
};
$names = static function ( array $ids )
{
    $named = array();
    foreach ( $ids as $id )
    {
        $object = eZContentObject::fetch( (int) $id );
        $named[(int) $id] = $object ? (string) $object->attribute( 'name' ) : '';
    }
    return $named;
};

$boards = expWorkflowDashboardBoard::build( $definitions, $filters, $pages, static function ( array $request ) use ( $query ) { return $query->page( $request ); },
    $transitions, $names, $userId, time(), static function ( $operation, array $args ) { return expWorkflowTaskLogic::operationText( $operation, $args, array( 'expWorkflowContentTab', 'nodeName' ) ); } );

// Cancel on a card, as the Workflow tab offers it: the only way for content that has no node yet. Per card, like the
// server function: read access, then expworkflow/cancel for the workflow and content or the unpublished version's author. D:fix-workflow-security-hardening/4
$cancelAccess = $user->hasAccessTo( 'expworkflow', 'cancel' );
foreach ( $boards as $b => $board )
{
    foreach ( $board['columns'] as $c => $column )
    {
        foreach ( $column['cards'] as $k => $card )
        {
            $object = eZContentObject::fetch( (int) $card['object_id'] );
            $version = $object ? $object->version( (int) $card['version'] ) : null;
            $may = false;
            if ( $object && $object->canRead() )
            {
                $paths = array();
                foreach ( $object->assignedNodes() as $node )
                    $paths[] = $node->attribute( 'path_string' );
                $facts = array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ),
                                'paths' => $paths, 'language' => (string) $object->attribute( 'initial_language_code' ), 'workflow' => (string) $board['identifier'] );
                $may = expWorkflowPermission::canCancel( $cancelAccess, $facts, $userId, $version ? (int) $version->attribute( 'creator_id' ) : 0,
                    !$version || !expWorkflowContentTab::isUnpublished( (int) $version->attribute( 'status' ) ) );
            }
            $boards[$b]['columns'][$c]['cards'][$k]['canCancel'] = $may;
        }
    }
}

$tpl = eZTemplate::factory();
$tpl->setVariable( 'boards', $boards );
$tpl->setVariable( 'filters', $filters );
$tpl->setVariable( 'workflows', array_map( static function ( $d ) { return array( 'identifier' => $d['identifier'], 'name' => $d['name'] ); }, $definitions ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:expworkflow/dashboard.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'extension/expworkflow', 'Editorial dashboard' ) ) );
