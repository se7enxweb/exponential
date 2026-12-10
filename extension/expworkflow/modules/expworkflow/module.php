<?php
/**
 * The module "expworkflow" (workflow designer). Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Policies:
 *   expworkflow/transition  fire a transition; limitations Workflow, Transition, Class, Section, Subtree
 *   expworkflow/start       start a workflow; limitations Workflow, Class, Section, Subtree
 *   expworkflow/dashboard   the editorial dashboard; limitations Workflow, Class, Section, Subtree. D:add-workflow-review-options/8
 *   expworkflow/design      the designer views list, edit and overview; no limitations. D:add-workflow-admin-ui/10
 *   expworkflow/hooks       the webhook admin: list, edit, log and test; no limitations. D:add-workflow-webhooks-and-importers/10
 *
 * The views of the webhook admin are hooks, hooksedit, hookslog and hookstest: eZ view names cannot contain a slash,
 * so the "hooks/edit", "hooks/log" and "hooks/test" of the design map to these names.
 *
 * The view revieweredit has no policy: expWorkflowReviewerEdit checks stage, assignee and the edit right.
 * The view approve has no policy either (site.ini AnonymousAccessList[], PolicyOmitList[]): the signed mail link is the
 * permission and the decision is checked as the link's user. D:add-workflow-mail-approval-links/7
 *
 * The view callback (expworkflow/callback) has no policy either (AnonymousAccessList[], PolicyOmitList[]): an external system's request is
 * signed with the hook secret and carries a site-keyed token; the view answers 404 while callbacks are disabled.
 * D:add-workflow-inbound-callbacks/6
 *
 * The views are guarded by expworkflow/design; the transition and start policies guard the runtime. D:add-workflow-runtime/6
 */

$Module = array( 'name' => 'Workflow designer', 'variable_params' => false );

$ViewList = array();
foreach ( array( 'list', 'edit', 'overview' ) as $view )
    $ViewList[$view] = array( 'script' => $view . '.php', 'functions' => array( 'design' ),
                              'default_navigation_part' => 'ezsetupnavigationpart', 'params' => array() );
$ViewList['edit']['params'] = array( 'Identifier' );
foreach ( array( 'hooks' => array(), 'hooksedit' => array( 'Id' ), 'hookslog' => array( 'Id' ), 'hookstest' => array( 'Id' ) ) as $view => $params )
    $ViewList[$view] = array( 'script' => $view . '.php', 'functions' => array( 'hooks' ),
                              'default_navigation_part' => 'ezsetupnavigationpart', 'params' => $params );
$ViewList['dashboard'] = array( 'script' => 'dashboard.php', 'functions' => array( 'dashboard' ),
                                'default_navigation_part' => 'ezsetupnavigationpart', 'params' => array() );
// A reviewer's edit of content under review: no policy of its own, the stage and the edit right decide. D:add-workflow-review-options/6
$ViewList['revieweredit'] = array( 'script' => 'revieweredit.php', 'default_navigation_part' => 'ezcontentnavigationpart',
                                   'params' => array( 'InstanceUuid' ) );

// The page of a mail approval link: GET shows, POST decides. D:add-workflow-mail-approval-links/7
$ViewList['approve'] = array( 'script' => 'approve.php', 'default_navigation_part' => 'ezcontentnavigationpart',
                              'params' => array( 'Token' ) );

// An external system's signed callback: POST, JSON answers. D:add-workflow-inbound-callbacks/6
$ViewList['callback'] = array( 'script' => 'callback.php', 'default_navigation_part' => 'ezcontentnavigationpart',
                              'params' => array( 'InstanceUuid' ) );

$Workflow = array( 'name' => 'Workflow', 'values' => array(), 'class' => 'expWorkflowPolicy', 'function' => 'workflows', 'parameter' => array() );
$Transition = array( 'name' => 'Transition', 'values' => array(), 'class' => 'expWorkflowPolicy', 'function' => 'transitions', 'parameter' => array() );
$Class = array( 'name' => 'Class', 'values' => array(), 'class' => 'eZContentClass', 'function' => 'fetchList',
                'parameter' => array( 0, false, false, array( 'name' => 'asc' ) ) );
$Section = array( 'name' => 'Section', 'values' => array(), 'class' => 'eZSection', 'function' => 'fetchList',
                  'parameter' => array( false ) );
$Subtree = array( 'name' => 'Subtree', 'values' => array() );

$FunctionList = array();
$FunctionList['transition'] = array( 'Workflow' => $Workflow, 'Transition' => $Transition, 'Class' => $Class,
                                     'Section' => $Section, 'Subtree' => $Subtree );
$FunctionList['start'] = array( 'Workflow' => $Workflow, 'Class' => $Class, 'Section' => $Section, 'Subtree' => $Subtree );
$FunctionList['cancel'] = array( 'Workflow' => $Workflow, 'Class' => $Class, 'Section' => $Section, 'Subtree' => $Subtree );
$FunctionList['design'] = array();
$FunctionList['hooks'] = array();
$FunctionList['dashboard'] = array( 'Workflow' => $Workflow, 'Class' => $Class, 'Section' => $Section, 'Subtree' => $Subtree );
