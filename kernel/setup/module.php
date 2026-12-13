<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

$Module = array( "name" => "eZSetup",
                 "variable_params" => true,
                 'ui_component_match' => 'view',
                 "function" => array(
                     "script" => "setup.php",
                     "params" => array( ) ) );

$ViewList = array();
$ViewList["init"] = array(
    'functions' => array( 'install' ),
    "script" => "ezsetup.php",
    'single_post_actions' => array( 'ChangeStepAction' => 'ChangeStep' ),
    'post_value_action_parameters' => array( 'ChangeStep' => array( 'Step' => 'StepButton' ) ),
    "params" => array() );

$ViewList["cache"] = array(
    "script" => "cache.php",
    'functions' => array( 'managecache' ),
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'ClearCacheButton' => 'ClearCache',
                                    'ClearAllCacheButton' => 'ClearAllCache',
                                    'ClearContentCacheButton' => 'ClearContentCache',
                                    'ClearINICacheButton' => 'ClearINICache',
                                    'ClearTemplateCacheButton' => 'ClearTemplateCache',
                                    'RegenerateStaticCacheButton' => 'RegenerateStaticCache',
                                    // The two caches in front of the database
                                    // and of the page, cleared on their own.
                                    'ClearQueryCacheButton' => 'ClearQueryCache',
                                    'ClearHttpCacheButton' => 'ClearHttpCache',
                                    // PHP's own caches of the server process
                                    // that answers the request.
                                    'ResetOPcacheButton' => 'ResetOPcache',
                                    'ClearAPCuButton' => 'ClearAPCu' ),
    'post_action_parameters' => array( 'ClearCache' => array( 'CacheList' => 'CacheList' ),
                                       // Which site to generate, chosen on the
                                       // page before the button is pressed.
                                       'RegenerateStaticCache' => array( 'StaticCacheSiteAccess' => 'StaticCacheSiteAccess' ) ),
    "params" => array() );

// Setup > Image aliases (expImageAliasAdmin): the state of the image aliases made on demand, their settings, bulk runs
// as jobs, the test tools and the run history of imagealias.log. Seeing it needs setup/aliases, every action (a POST
// with the form token) setup/managealiases. Options are view parameters, never a query string.
$ViewList['aliases'] = array(
    'functions' => array( 'aliases' ),
    'script' => 'aliases.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'SaveSettingsButton' => 'SaveSettings',
                                    'PreviewSettingsButton' => 'PreviewSettings',
                                    'StartRunButton' => 'StartRun',
                                    'PauseBulkButton' => 'PauseBulk',
                                    'ResumeBulkButton' => 'ResumeBulk',
                                    'CancelJobButton' => 'CancelJob',
                                    'TestImageButton' => 'TestImage',
                                    'MakeAliasButton' => 'MakeAlias',
                                    'TestSourceButton' => 'TestSource',
                                    'ResetSourceButton' => 'ResetSource',
                                    'RotateKeyButton' => 'RotateKey',
                                    // the content tree's context menu: generate, regenerate or remove for a node or
                                    // its subtree (the button carries the action)
                                    'NodeActionButton' => 'NodeAction' ),
    'params' => array(),
    'unordered_params' => array( 'tab' => 'Tab', 'job' => 'Job', 'event' => 'Event', 'run' => 'Run', 'alias' => 'Alias',
                                 'text' => 'Text', 'lines' => 'Lines', 'node' => 'Node', 'object' => 'Object' ) );

// The page's feed: the progress of one job and the newest lines of imagealias.log, as JSON (short GET requests,
// polled by the page's script, never held open)
$ViewList['aliasesfeed'] = array(
    'functions' => array( 'aliases' ),
    'script' => 'aliasesfeed.php',
    'ui_context' => 'ajax',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    'unordered_params' => array( 'job' => 'Job', 'log' => 'Log', 'event' => 'Event', 'run' => 'Run', 'alias' => 'Alias',
                                 'text' => 'Text', 'lines' => 'Lines' ) );

// The site's maintenance mode (expMaintenance), as bin/php/maintenance.php
$ViewList['maintenance'] = array(
    'script' => 'maintenance.php',
    'functions' => array( 'administrate' ),
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'SwitchOnButton' => 'SwitchOn',
                                    'SwitchOffButton' => 'SwitchOff' ),
    'params' => array() );

// What the installation reports to install.exponential.earth, the last report, and the switch (expSetupTelemetry)
$ViewList['telemetry'] = array(
    'script' => 'telemetry.php',
    'functions' => array( 'administrate' ),
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'SwitchOnButton' => 'SwitchOn',
                                    'SwitchOffButton' => 'SwitchOff' ),
    'params' => array() );

$ViewList['cachetoolbar'] = array(
    'script' => 'cachetoolbar.php',
    'functions' => array( 'managecache' ),
    'single_post_actions' => array( 'ClearCacheButton' => 'ClearCache' ),
    'post_action_parameters' => array( 'ClearCache' => array( 'CacheType' => 'CacheTypeValue',
                                                              'NodeID' => 'NodeID',
                                                              'ObjectID' => 'ObjectID' ) ),
    'params' => array() );

$ViewList['settingstoolbar'] = array(
    'functions' => array( 'setup' ),
    'script' => 'settingstoolbar.php',
    // the page of the quick settings (opened by its address) belongs to the Setup tab
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'SetButton' => 'Set' ),
    'post_action_parameters' => array( 'Set' => array( 'SiteAccess' => 'SiteAccess',
                                                       'AllSettingsList' => 'AllSettingsList',
                                                       'SelectedList' => 'SelectedList' ) ),
    'params' => array() );

$ViewList['session'] = array(
    'functions' => array( 'administrate' ),
    'script'                  => 'session.php',
    'ui_context'              => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions'     => array( 'RemoveAllSessionsButton' => 'RemoveAllSessions',
                                        'ShowAllUsersButton' => 'ShowAllUsers',
                                        'ChangeFilterButton' => 'ChangeFilter',
                                        'RemoveTimedOutSessionsButton' => 'RemoveTimedOutSessions',
                                        'RemoveSelectedSessionsButton' => 'RemoveSelectedSessions' ),
    'post_action_parameters' => array( 'ChangeFilter' => array( 'FilterType' => 'FilterType',
                                                                'ExpirationFilterType' => 'ExpirationFilterType',
                                                                'InactiveUsersCheck' => 'InactiveUsersCheck',
                                                                'InactiveUsersCheckExists' => 'InactiveUsersCheckExists' ) ),
    'params' => array( 'UserID' ) );

$ViewList["info"] = array(
    'functions' => array( 'system_info' ),
    "script" => "info.php",
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( 'Mode' ) );

// Setup > Site data: the rows of ezsite_data, read only (portions derived from LoveStack, commit 94b7b6c239)
$ViewList['sitedata'] = array(
    'functions' => array( 'system_info' ),
    'script' => 'sitedata.php',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    'unordered_params' => array( 'offset' => 'Offset', 'filter' => 'Filter' ) );

// Setup > Interface languages: every locale's translation fallback chain and coverage, read only
// (doc/eng-us/languages.md, "Translation fallbacks")
$ViewList['languages'] = array(
    'functions' => array( 'system_info' ),
    'script' => 'languages.php',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    'unordered_params' => array( 'show' => 'Show', 'locale' => 'Locale' ) );

$ViewList["rad"] = array(
    'functions' => array( 'setup' ),
    "script" => "rad.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    // Which of the extension points to list. In the address so a filtered list
    // can be linked to and come back the same.
    'unordered_params' => array( 'show' => 'Show' ),
    "params" => array( ) );

$ViewList["radsurvey"] = array(
    'functions' => array( 'setup' ),
    "script" => "radsurvey.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    // Which part of the survey to show, and how far down it. In the address so
    // a place in a list of several hundred can be linked to.
    'unordered_params' => array( 'show'   => 'Show',
                                 'offset' => 'Offset',
                                 'find'   => 'Find',
                                 // The class loader check takes seconds, so it
                                 // is asked for in the address rather than run
                                 // every time the page is opened.
                                 'check'  => 'Check',
                                 // Which kind of finding, so a number in the
                                 // summary can link to the ones behind it.
                                 'kind'   => 'Kind' ),
    "params" => array( ) );

$ViewList["settingsextension"] = array(
    'functions' => array( 'setup' ),
    "script" => "settingsextension.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( ) );

$ViewList["contentextension"] = array(
    'functions' => array( 'setup' ),
    "script" => "contentextension.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( ) );

$ViewList["modulewizard"] = array(
    'functions' => array( 'setup' ),
    "script" => "modulewizard.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( ) );

$ViewList["kerneloverride"] = array(
    'functions' => array( 'setup' ),
    "script" => "kerneloverride.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( ) );

$ViewList["designextension"] = array(
    'functions' => array( 'setup' ),
    "script" => "designextension.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( ) );

$ViewList["handlerextension"] = array(
    'functions' => array( 'setup' ),
    "script" => "handlerextension.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    // Which kind of handler, so each is its own address and its own tool.
    "params" => array( 'Kind' ) );

$ViewList["workflowevent"] = array(
    'functions' => array( 'setup' ),
    "script" => "workflowevent.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( ) );

// The module table wizard: a new data table, its class, schema, module, templates and JSON endpoint
// (doc/eng-us/features/6.0/data-tables.md, "The module table wizard")
$ViewList["moduletable"] = array(
    'functions' => array( 'setup' ),
    "script" => "moduletable.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( ),
    'unordered_params' => array( 'source' => 'Source', 'ref' => 'Ref', 'class' => 'ContentClass' ) );

$ViewList["moduleextension"] = array(
    'functions' => array( 'setup' ),
    "script" => "moduleextension.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( ) );

$ViewList["datatype"] = array(
    'functions' => array( 'setup' ),
    "script" => "datatype.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'CreateOverrideButton' => 'CreateOverride'
                                    ),
    "params" => array( ) );

$ViewList["templateoperator"] = array(
    'functions' => array( 'setup' ),
    "script" => "templateoperator.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'CreateOverrideButton' => 'CreateOverride'
                                    ),
    "params" => array( ) );

// "Verify it's you" (doc/eng-us/guides/verify-its-you.md): which groups of actions ask the signed-in user to confirm
// who they are, and for how many minutes a confirmation counts; for every siteaccess (settings/override) or one
// (setup/reauth/<siteaccess>: settings/siteaccess/<name>), with the user groups a group asks.
// Saving asks itself ([ReauthGroup_system] Rules[]=setup/*). See kernel/setup/reauth.php
$ViewList['reauth'] = array(
    'functions' => array( 'setup' ),
    'script' => 'reauth.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array( 'SiteAccess' ) );

$ViewList["extensions"] = array(
    'functions' => array( 'setup' ),
    "script" => "extensions.php",
    'ui_context' => 'administration',
    "default_navigation_part" => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'ActivateExtensionsButton' => 'ActivateExtensions',
                                    'GenerateAutoloadArraysButton' => 'GenerateAutoloadArrays' ),
    // read by nothing since downloads are a posted button (ExtensionDownload): kept so an old download address
    // /setup/extensions/<name>/<format> still opens the list
    "params" => array( 'ExtensionName', 'ExtensionFormat' ) );

// The Setup overview (the Setup tab's first page) shows only the functions the user may open, so it opens for
// anyone with one of the setup module's functions (install aside): the tab used to open setup/cache, and a role
// with managecache alone must keep it. A user with none of them gets the access denied page, which names the policy
// of the last function eZUser::hasAccessToView() asked (system_info); any one of the listed functions opens the view.
$ViewList['menu'] = array(
    'functions' => array( 'setup or administrate or managecache or managecronjobs or preload or system_info or logs or aliases' ),
    'script' => 'setupmenu.php',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array( ) );

// The preloader's console, and the stream that drives it. The stream is a view
// rather than a standalone entry point so it goes through the same siteaccess
// and policy checks as the page that opens it.
$ViewList['preload'] = array(
    'functions' => array( 'preload' ),
    'script' => 'preload.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array() );

// The console's back end: starts a preload in the background, stops it, and
// answers its progress as JSON (expPreloadJob). Unlike the stream it holds no
// request open, so it works behind any web server and proxy.
$ViewList['preloadjob'] = array(
    'functions' => array( 'preload' ),
    'script' => 'preloadjob.php',
    'ui_context' => 'ajax',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array( 'JobID', 'Offset' ) );

$ViewList['preloadstream'] = array(
    'functions' => array( 'preload' ),
    'script' => 'preloadstream.php',
    'ui_context' => 'ajax',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    'unordered_params' => array( 'maxpages' => 'MaxPages',
                                 'maxdepth' => 'MaxDepth' ) );

// The cronjobs console, and the stream that follows a running job's output.
// Launch, stop and clear are actions on the console rather than views of their
// own, so they go through this module's post action handling and one policy.
$ViewList['cronjobs'] = array(
    'functions' => array( 'managecronjobs' ),
    'script' => 'cronjobs.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'LaunchCronjobButton' => 'LaunchCronjob',
                                    'LaunchCronjobScriptButton' => 'LaunchCronjobScript',
                                    'StopCronjobButton' => 'StopCronjob',
                                    'ClearCronjobLogButton' => 'ClearCronjobLog',
                                    'PauseCronjobButton' => 'PauseCronjob',
                                    'ResumeCronjobButton' => 'ResumeCronjob' ),
    // Each part's own submit button carries the part name as its value, so one
    // form serves every part and the page needs no javascript to launch one.
    'post_action_parameters' => array( 'LaunchCronjob' => array( 'CronjobPart' => 'LaunchCronjobButton',
                                                                 'CronjobSiteAccess' => 'CronjobSiteAccess' ),
                                       // The button carries "part|script", so one
                                       // form can run any single script without a
                                       // field per row.
                                       'LaunchCronjobScript' => array( 'CronjobTarget' => 'LaunchCronjobScriptButton',
                                                                       'CronjobSiteAccess' => 'CronjobSiteAccess' ),
                                       // Pause and resume carry the part as the button's value too ("all" for every
                                       // part, "global" for the scripts of [CronjobSettings]), and the optional note
                                       // of the page's one note field.
                                       'PauseCronjob' => array( 'CronjobPart' => 'PauseCronjobButton',
                                                                'CronjobPauseNote' => 'CronjobPauseNote' ),
                                       'ResumeCronjob' => array( 'CronjobPart' => 'ResumeCronjobButton',
                                                                 'CronjobPauseNote' => 'CronjobPauseNote' ) ),
    'params' => array() );

$ViewList['cronjobsstream'] = array(
    'functions' => array( 'managecronjobs' ),
    'script' => 'cronjobsstream.php',
    'ui_context' => 'ajax',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    'unordered_params' => array( 'offset' => 'Offset' ) );

// The stream that drives the static cache generator on the cache view. A view
// rather than a standalone entry point so it goes through the same siteaccess
// and policy checks as the page that opens it, and the same managecache policy
// as the rest of setup/cache.
$ViewList['staticcachestream'] = array(
    'functions' => array( 'managecache' ),
    'script' => 'staticcachestream.php',
    'ui_context' => 'ajax',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    'unordered_params' => array( 'siteaccess' => 'SiteAccess',
                                 'maxpages' => 'MaxPages',
                                 'maxdepth' => 'MaxDepth',
                                 'purge' => 'Purge' ) );

$ViewList['systemupgrade'] = array(
    'functions' => array( 'setup' ),
    'script' => 'systemupgrade.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'MD5CheckButton' => 'MD5Check',
                                    'DBCheckButton' => 'DBCheck',
                                    // the same checks, answered with their report as a file (csv or txt; sql)
                                    'DownloadFileReportButton' => 'DownloadFileReport',
                                    'DownloadSchemaReportButton' => 'DownloadSchemaReport' ),
    'params' => array( ) );

// The log viewer (doc/eng-us/features/6.0/log-viewer.md): the page, its feed (polls, searches, related lines; JSON, short
// requests, never held open) and its actions (POST only). The page's permalinks name a log by its key and its state
// by view parameters: setup/logs/view/<key>/(level)/error/(search)/timeout/(follow)/0 (expLogPermalink). A query
// string is never read; the search form without JavaScript is a POST answered 303 with the permalink.
$ViewList['logs'] = array(
    'functions' => array( 'logs' ),
    'script' => 'logs.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array( 'Mode', 'Key' ),
    'unordered_params' => array( 'rotation' => 'rotation', 'level' => 'level', 'search' => 'search', 'regex' => 'regex',
                                 'case' => 'case', 'from' => 'from', 'to' => 'to', 'siteaccess' => 'siteaccess', 'uri' => 'uri',
                                 'ip' => 'ip', 'reference' => 'reference', 'scope' => 'scope', 'rotations' => 'rotations',
                                 'cursor' => 'cursor', 'offset' => 'offset', 'follow' => 'follow', 'wrap' => 'wrap',
                                 'unmask' => 'unmask', 'done' => 'done', 'ok' => 'ok', 'archive' => 'archive' ) );

// Log management (doc/eng-us/features/6.0/log-viewer.md, "Managing logs"): every log with its archives, sizes and limits,
// rotate, empty, compress and prune one log or all of them, always with a preview first (GET shows, POST with the
// form token and ConfirmButton changes). Policy setup/managelogs; the actions also need [ActionSettings].
$ViewList['logsmanage'] = array(
    'functions' => array( 'managelogs' ),
    'script' => 'logsmanage.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array( 'Key' ),
    'unordered_params' => array( 'op' => 'op', 'days' => 'days' ) );

// The health of the logs: disk use against the budget, the fastest growing, those over their limit, files the web
// server cannot write, the newest error per log, and the effective rotation settings with where each is set.
$ViewList['logshealth'] = array(
    'functions' => array( 'logs' ),
    'script' => 'logshealth.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array() );

// The error digest: the distinct messages of the last hours per log, normalized and counted, each linked to its
// filtered view; "known" messages are hidden per user (preference admin_logviewer_known, POST with the form token).
$ViewList['logsdigest'] = array(
    'functions' => array( 'logs' ),
    'script' => 'logsdigest.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array( 'Key' ),
    'unordered_params' => array( 'hours' => 'hours', 'known' => 'known' ) );

$ViewList['logsfeed'] = array(
    'functions' => array( 'logs' ),
    'script' => 'logsfeed.php',
    'ui_context' => 'ajax',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    // the options as view parameters, never a query string (values as expViewParameters::encode() writes them)
    'unordered_params' => array( 'action' => 'action', 'file' => 'file', 'offset' => 'offset', 'ino' => 'ino', 'unmask' => 'unmask',
                                 'q' => 'q', 'regex' => 'regex', 'case' => 'case', 'levels' => 'levels', 'from' => 'from',
                                 'to' => 'to', 'siteaccess' => 'siteaccess', 'uri' => 'uri', 'ip' => 'ip',
                                 'reference' => 'reference', 'scope' => 'scope', 'rotations' => 'rotations',
                                 'cursor' => 'cursor' ) );

$ViewList['logsaction'] = array(
    'functions' => array( 'logs' ),
    'script' => 'logsaction.php',
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array() );


/*! Provided for backwards compatibility */
$ViewList["toolbarlist"] = array(
    'functions' => array( 'setup' ),
    "script" => "toolbarlist.php",
    "default_navigation_part" => 'ezsetupnavigationpart',
    "params" => array( 'SiteAccess' ) );

$ViewList["toolbar"] = array(
    'functions' => array( 'setup' ),
    "script" => "toolbar.php",
    'ui_context' => 'edit',
    "default_navigation_part" => 'ezsetupnavigationpart',
    'post_actions' => array( 'BrowseActionName' ),
    "params" => array( 'SiteAccess', 'Position' ) );

$ViewList["menuconfig"] = array(
    'functions' => array( 'setup' ),
    "script" => "menuconfig.php",
    'default_navigation_part' => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'StoreButton' => 'Store',
                                    'SelectCurrentSiteAccessButton' => 'SelectCurrentSiteAccess' ),
    "params" => array() );

$ViewList["templatelist"] = array(
    'functions' => array( 'setup' ),
    'script' => 'templatelist.php',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array( ),
    'unordered_params' => array( 'offset' => 'Offset' ) );

$ViewList["templateview"] = array(
    'functions' => array( 'setup' ),
    "script" => "templateview.php",
    "default_navigation_part" => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'SelectCurrentSiteAccessButton' => 'SelectCurrentSiteAccess',
                                    'RemoveOverrideButton' => 'RemoveOverride',
                                    'UpdateOverrideButton' => 'UpdateOverride',
                                    'NewOverrideButton' => 'NewOverride' ),
    "params" => array( ) );

$ViewList["templateedit"] = array(
    'functions' => array( 'setup' ),
    "script" => "templateedit.php",
    'ui_context' => 'edit',
    "default_navigation_part" => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'SaveButton' => 'Save',
                                    'DiscardButton' => 'Discard' ),
    "params" => array( ) );

$ViewList["templatecreate"] = array(
    'functions' => array( 'setup' ),
    "script" => "templatecreate.php",
    'ui_context' => 'edit',
    "default_navigation_part" => 'ezsetupnavigationpart',
    'single_post_actions' => array( 'CreateOverrideButton' => 'CreateOverride',
                                    'CancelOverrideButton' => 'CancelOverride' ),
    "params" => array( ) );


$FunctionList = array();
$FunctionList['administrate'] = array();
$FunctionList['install'] = array();
// the log viewer: read (logs), rotate, empty and remove archives (managelogs), see unmasked (unmasklogs)
$FunctionList['logs'] = array();
$FunctionList['managelogs'] = array();
$FunctionList['unmasklogs'] = array();
$FunctionList['managecache'] = array();
// Setup > Image aliases: see it (aliases), change its settings and run its jobs and tools (managealiases)
$FunctionList['aliases'] = array();
$FunctionList['managealiases'] = array();
$FunctionList['managecronjobs'] = array();
$FunctionList['preload'] = array();
$FunctionList['setup'] = array();
$FunctionList['system_info'] = array();

?>
