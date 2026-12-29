<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

$Module = array( 'name' => 'eZContentObject',
                 'variable_params' => true );

$ViewList = array();

// Editing several objects at once, in one form.
//
// A separate view rather than a mode of 'edit': that one is a single object
// state machine - language choice, version conflicts, placement, browse for
// nodes - and threading a list through every one of its branches would put the
// thing everybody uses all day at risk for the sake of a thing they use
// occasionally. What is shared is everything that matters: the datatype edit
// templates, fetchInput/validateInput/storeInput, and the publish operation.
$ViewList['multiedit'] = array(
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'edit',
    'single_post_actions' => array( 'MultiPublishButton' => 'MultiPublish',
                                    'MultiEditCreateButton' => 'MultiCreate',
                                    'MultiStoreButton'   => 'MultiStore',
                                    'MultiDiscardButton' => 'MultiDiscard' ),
    'script' => 'multiedit.php',
    'params' => array(),
    'unordered_params' => array( 'language' => 'Language' ) );
$ViewList['edit'] = array(
    'functions' => array( 'edit or create' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'edit',
    'single_post_actions' => array( 'PreviewButton' => 'Preview',
                                    'TranslateButton' => 'Translate',
                                    'VersionsButton' => 'VersionEdit',
                                    'PublishButton' => 'Publish',
                                    'PublishNotNotifyButton' => 'Publish',
                                    'DiscardButton' => 'Discard',
                                    'BrowseNodeButton' => 'BrowseForNodes',
                                    'RemoveAssignmentButton' => 'RemoveAssignments',
                                    'EditLanguageButton' => 'EditLanguage',
                                    'FromLanguageButton' => 'FromLanguage',
                                    'TranslateLanguageButton' => 'TranslateLanguage',
                                    'BrowseObjectButton' => 'BrowseForObjects',
                                    'UploadFileRelationButton' => 'UploadFileRelation',
                                    'NewButton' => 'NewObject',
                                    'DeleteRelationButton' => 'DeleteRelation',
                                    'StoreButton' => 'Store',
                                    'StoreExitButton' => 'StoreExit',
                                    'MoveNodeID' => 'MoveNode',
                                    'RemoveNodeID' => 'DeleteNode',
                                    'ConfirmButton' => 'ConfirmAssignmentDelete',
                                    'SectionEditButton' => 'SectionEdit',
                                    'StateEditButton' => 'StateEdit',
                                    ),
    'post_action_parameters' => array( 'EditLanguage' => array( 'SelectedLanguage' => 'EditSelectedLanguage' ),
                                       'FromLanguage' => array( 'FromLanguage' => 'FromLanguage' ),
                                       'TranslateLanguage' => array( 'SelectedLanguage' => 'EditSelectedLanguage' ),
                                       'UploadFileRelation' => array( 'UploadRelationLocation' => 'UploadRelationLocationChoice' ),
                                       'SectionEdit' => array( 'RedirectRelativeURI' => 'RedirectRelativeURI' ) ),
    'post_actions' => array( 'BrowseActionName' ),
    'script' => 'edit.php',
    'params' => array( 'ObjectID', 'EditVersion', 'EditLanguage', 'FromLanguage' ) );

$ViewList['removenode'] = array(
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'edit',
    'single_post_actions' => array( 'ConfirmButton' => 'ConfirmAssignmentRemove',
                                    'CancelButton' => 'CancelAssignmentRemove' ),
    'script' => 'removenode.php',
    'params' => array( 'ObjectID', 'EditVersion', 'EditLanguage', 'NodeID' ) );

$ViewList['removeassignment'] = array(
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'edit',
    'ui_component' => 'content',
    'single_post_actions' => array( 'ConfirmRemovalButton' => 'ConfirmRemoval',
                                    'CancelRemovalButton' => 'CancelRemoval' ),
    'script' => 'removeassignment.php',
    'params' => array() );

$ViewList['pdf'] = array(
    'functions' => array( 'pdf' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'pdf.php',
    'params' => array( 'NodeID' ),
    'unordered_params' => array( 'language' => 'Language',
                                 'offset' => 'Offset',
                                 'year' => 'Year',
                                 'month' => 'Month',
                                 'day' => 'Day' )
    );

$ViewList['view'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'view.php',
    'params' => array( 'ViewMode', 'NodeID' ),
    'unordered_params' => array( 'language' => 'Language',
                                 'offset' => 'Offset',
                                 'year' => 'Year',
                                 'month' => 'Month',
                                 'day' => 'Day' )
    );

$ViewList['copy'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'copy.php',
    'ui_context' => 'edit',
    'single_post_actions' => array( 'CopyButton' => 'Copy',
                                    'CancelButton' => 'Cancel' ),
    'post_action_parameters' => array( 'Copy' => array( 'VersionChoice' => 'VersionChoice' ) ),
    'post_actions' => array( 'BrowseActionName' ),
    'params' => array( 'ObjectID' ) );

$ViewList['copysubtree'] = array(
    'functions' => array( 'create' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'copysubtree.php',
    'ui_context' => 'administration',
    'single_post_actions' => array( 'CopyButton' => 'Copy',
                                    'CancelButton' => 'Cancel' ),
    'post_action_parameters' => array( 'Copy' => array( 'VersionChoice' => 'VersionChoice',
                                                        'CreatorChoice' => 'CreatorChoice',
                                                        'TimeChoice' => 'TimeChoice' ) ),
    'post_actions' => array( 'BrowseActionName' ),
    'params' => array( 'NodeID' )
    );

$ViewList['versionview'] = array(
    'functions' => array( 'versionread' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'edit',
    'script' => 'versionview.php',
    'single_post_actions' => array( 'ChangeSettingsButton' => 'ChangeSettings',
                                    'EditButton' => 'Edit',
                                    'VersionsButton' => 'Versions',
                                    'PreviewPublishButton' => 'Publish',
                                    'PreviewPublishNotNotifyButton' => 'Publish' ),
    'post_action_parameters' => array( 'ChangeSettings' => array( 'Language' => 'SelectedLanguage',
                                                                  'PlacementID' => 'SelectedPlacement',
                                                                  'SiteAccess' => 'SelectedSiteAccess',
                                                                  'ViewMode' => 'SelectedViewMode' ) ),
    'params' => array( 'ObjectID', 'EditVersion', 'LanguageCode', 'FromLanguage' ),
    'unordered_params' => array( 'language' => 'Language',
                                 'offset' => 'Offset',
                                 'site_access' => 'SiteAccess',
                                 'view_mode' => 'ViewMode' ) );

// The preview of a draft through a signed, expiring share link (expContentPreviewLink), for a reviewer without an
// account: no policy (site.ini [RoleSettings] PolicyOmitList[]), the token is the permission
$ViewList['sharedpreview'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'view',
    'script' => 'sharedpreview.php',
    'params' => array( 'Token' ) );

// The preview of a version on the host of its siteaccess (expContentHostPreview): content/versionview in the
// administration sends its preview frame here with a signed one-time token when that siteaccess is served on another
// host. No policy (site.ini [RoleSettings] PolicyOmitList[]): the token is the permission, for that one version
$ViewList['hostpreview'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'view',
    'script' => 'hostpreview.php',
    'params' => array( 'Token' ) );

$ViewList['restore'] = array(
    'functions' => array( 'restore' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'administration',
    'script' => 'restore.php',
    'single_post_actions' => array( 'ConfirmButton' => 'Confirm',
                                    'CancelButton' => 'Cancel',
                                    'AddLocationAction' => 'AddLocation' ),
    'post_action_parameters' => array( 'Confirm' => array( 'RestoreType' => 'RestoreType' ) ),
    'params' => array( 'ObjectID' ) );

$ViewList['search'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'search.php',
    'params' => array( ),
    'unordered_params' => array( 'offset' => 'Offset' ) );

// The suggestions of the administration's header search field as JSON, asked for while the user types
// (content/suggest/(text)/<text>, javascript/page/search_suggest.js): content, PDF pages, users, classes and the
// administration's pages, each only as far as the user may see it (expSearchSuggest). Read only; ajax, so the
// address is not kept as the last page seen. Settings: admininterface.ini [SearchSuggestSettings].
$ViewList['suggest'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'ajax',
    'script' => 'suggest.php',
    'params' => array( ),
    'unordered_params' => array( 'text' => 'Text' ) );

// The suggestions of a site's header search field as JSON (content/sitesuggest/(text)/<text>, the include
// parts/front_search_suggest.tpl): content only, as far as the user may read it, never users, classes or the
// administration's pages; rate-limited, an anonymous answer kept briefly and public (expSearchSuggest::siteSuggest()).
// Settings: site.ini [SiteSearchSuggestSettings].
$ViewList['sitesuggest'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'ajax',
    'script' => 'sitesuggest.php',
    'params' => array( ),
    'unordered_params' => array( 'text' => 'Text' ) );

$ViewList['urlalias'] = array(
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'urlalias.php',
    'ui_context' => 'administration',
    'single_post_actions' => array( 'NewAliasButton' => 'NewAlias',
                                    'RemoveAllAliasesButton' => 'RemoveAllAliases',
                                    'RemoveAliasButton' => 'RemoveAlias' ),
    'post_action_parameters' => array( 'RemoveAlias' => array( 'ElementList' => 'ElementList' ),
                                       'NewAlias' => array( 'LanguageCode' => 'LanguageCode',
                                                            'AliasText' => 'AliasText' ) ),
    'params' => array( 'NodeID' ),
    'unordered_params' => array( 'offset' => 'Offset' ) );

$ViewList['urltranslator'] = array(
    'functions' => array( 'urltranslator' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'urlalias_global.php',
    'ui_context' => 'administration',
    'single_post_actions' => array( 'NewAliasButton' => 'NewAlias',
                                    'RemoveAllAliasesButton' => 'RemoveAllAliases',
                                    'RemoveAliasButton' => 'RemoveAlias' ),
    'post_action_parameters' => array( 'RemoveAlias' => array( 'ElementList' => 'ElementList' ),
                                       'NewAlias' => array( 'LanguageCode' => 'LanguageCode',
                                                            'AliasSourceText' => 'AliasSourceText',
                                                            'AliasDestinationText' => 'AliasDestinationText' ) ),
/*    'single_post_actions' => array( 'NewURLAliasButton' => 'NewURLAlias',
                                    'NewForwardURLAliasButton' => 'NewForwardURLAlias',
                                    'NewWildcardURLAliasButton' => 'NewWildcardURLAlias',
                                    'RemoveURLAliasButton' => 'RemoveURLAlias',
                                    'StoreURLAliasButton' => 'StoreURLAlias' ),*/
    'params' => array( ),
    'unordered_params' => array( 'offset' => 'Offset', 'q' => 'Query' ) );

$ViewList['urlwildcards'] = array(
    'functions' => array( 'urltranslator' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'urlalias_wildcard.php',
    'ui_context' => 'administration',
    'single_post_actions' => array( 'NewWildcardButton' => 'NewWildcard',
                                    'RemoveAllWildcardsButton' => 'RemoveAllWildcards',
                                    'RemoveWildcardButton' => 'RemoveWildcard' ),
    'post_action_parameters' => array( 'RemoveWildcard' => array( 'WildcardIDList' => 'WildcardIDList',
                                                                  'Offset' => 'Offset' ),
                                       'NewWildcard' => array( 'WildcardType' => 'WildcardType',
                                                               'WildcardSourceText' => 'WildcardSourceText',
                                                               'WildcardDestinationText' => 'WildcardDestinationText',
                                                               'Offset' => 'Offset' ) ),
    'params' => array( ),
    'unordered_params' => array( 'offset' => 'Offset', 'q' => 'Query' ) );

// URL maps (since 6.0.15): importing a file of old addresses into the URL translator, the wildcards and the redirects
// (preview, dry run, import as one batch), the imports with their undo, the export, and the redirects checked on the
// full request. Importing and undoing need content/urltranslator_import and ask "Verify it's you".
$ViewList['urlimport'] = array(
    'functions' => array( 'urltranslator_import' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'urlimport.php',
    'ui_context' => 'administration',
    'params' => array( ),
    'unordered_params' => array( 'plan' => 'Plan', 'state' => 'State', 'offset' => 'Offset', 'report' => 'Report', 'source' => 'Source', 'example' => 'Example', 'use' => 'Use' ) );

$ViewList['urlimporthistory'] = array(
    'functions' => array( 'urltranslator_import' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'urlimporthistory.php',
    'ui_context' => 'administration',
    'params' => array( 'BatchID' ),
    'unordered_params' => array( 'offset' => 'Offset', 'done' => 'Done' ) );

$ViewList['urlexport'] = array(
    'functions' => array( 'urltranslator' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'urlexport.php',
    'ui_context' => 'administration',
    'params' => array( ) );

$ViewList['urlredirects'] = array(
    'functions' => array( 'urltranslator' ),
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'urlredirects.php',
    'ui_context' => 'administration',
    'params' => array( ),
    'unordered_params' => array( 'offset' => 'Offset', 'removed' => 'Removed' ) );

$ViewList['advancedsearch'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'advancedsearch.php',
    'params' => array( 'ViewMode' ),
    'unordered_params' => array( 'offset' => 'Offset' ) );

$ViewList['browse'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'browse',
    'script' => 'browse.php',
    'params' => array( 'NodeID', 'ObjectID', 'EditVersion' ),
    'unordered_params' => array( 'offset' => 'Offset' ) );

$ViewList['upload'] = array(
    'functions' => array( 'create' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'upload.php',
    'single_post_actions' => array( 'UploadFileButton' => 'UploadFile',
                                    'CancelUploadButton' => 'CancelUpload' ),
    'post_action_parameters' => array( 'UploadFile' => array( 'UploadLocation' => 'UploadLocationChoice',
                                                              'ObjectName' => 'ObjectName' ) ),
    'params' => array() );

$ViewList['removeobject'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'removeobject.php',
    'params' => array(  ) );

$ViewList['removeuserobject'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezusernavigationpart',
    'script' => 'removeobject.php',
    'params' => array( ) );

$ViewList['removemediaobject'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezmedianavigationpart',
    'script' => 'removeobject.php',
    'params' => array( ) );

$ViewList['removeeditversion'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'removeeditversion.php',
    'ui_context' => 'edit',
    'params' => array( ) );

$ViewList['download'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'download.php',
    'params' => array( 'ContentObjectID', 'ContentObjectAttributeID' ),
    'unordered_params' => array( 'version' => 'Version' ) );

// An image alias made on demand (image.ini [AliasSettings] AliasGeneration=on-demand): the URL forms of
// expImageAliasUrl, as module view parameters only. A signed URL is the permission (site.ini PolicyOmitList[] and
// AnonymousAccessList[] list content/image); no session is started for it.
$ViewList['image'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'image.php',
    'params' => array( 'Part1', 'Part2', 'Part3', 'Part4', 'Part5', 'Part6' ) );

$ViewList['action'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'action.php',
    'ui_context' => 'edit',
    'params' => array(  ),
    'single_post_actions' => array( 'RemoveAssignmentButton' => 'RemoveAssignment',
                                    'AddAssignmentButton' => 'SelectAssignmentLocation',
                                    'AddAssignmentAction' => 'AddAssignment',
                                    'UpdateMainAssignmentButton' => 'UpdateMainAssignment',
                                    'ClearViewCacheButton' => 'ClearViewCache',
                                    'ClearViewCacheSubtreeButton' => 'ClearViewCacheSubtree',
                                    'MoveNodeButton' => 'MoveNodeRequest',
                                    'MoveNodeAction' => 'MoveNode',
                                    'SwapNodeButton' => 'SwapNodeRequest',
                                    'SwapNodeAction' => 'SwapNode',
                                    'UploadFileAction' => 'UploadFile' ),
    'post_action_parameters' => array( 'SelectAssignmentLocation' => array( 'AssignmentIDSelection' => 'AssignmentIDSelection',
                                                                            'NodeID' => 'ContentNodeID',
                                                                            'ObjectID' => 'ContentObjectID',
                                                                            'ViewMode' => 'ViewMode',
                                                                            'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'AddAssignment' => array( 'AssignmentIDSelection' => 'AssignmentIDSelection',
                                                                 'NodeID' => 'ContentNodeID',
                                                                 'ObjectID' => 'ContentObjectID',
                                                                 'ViewMode' => 'ViewMode',
                                                                 'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'RemoveAssignment' => array( 'AssignmentIDSelection' => 'AssignmentIDSelection', // Note: AssignmentIDSelection is deprecated, use LocationIDSelection
                                                                    'LocationIDSelection' => 'LocationIDSelection',
                                                                    'NodeID' => 'ContentNodeID',
                                                                    'ObjectID' => 'ContentObjectID',
                                                                    'ViewMode' => 'ViewMode',
                                                                    'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'UpdateMainAssignment' => array( 'MainAssignmentID' => 'MainAssignmentCheck',
                                                                        'HasMainAssignment' => 'HasMainAssignment',
                                                                        'NodeID' => 'ContentNodeID',
                                                                        'ObjectID' => 'ContentObjectID',
                                                                        'ViewMode' => 'ViewMode',
                                                                        'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'ClearViewCache' => array( 'NodeID' => 'NodeID',
                                                                  'ObjectID' => 'ObjectID',
                                                                  'ViewMode' => 'ViewMode',
                                                                  'LanguageCode' => 'ContentObjectLanguageCode',
                                                                  'CurrentURL' => 'CurrentURL' ),
                                       'ClearViewCacheSubtree' => array( 'NodeID' => 'NodeID',
                                                                         'ObjectID' => 'ObjectID',
                                                                         'ViewMode' => 'ViewMode',
                                                                         'LanguageCode' => 'ContentObjectLanguageCode',
                                                                         'CurrentURL' => 'CurrentURL' ),
                                       'MoveNodeRequest' => array( 'NodeID' => 'ContentNodeID',
                                                                   'ViewMode' => 'ViewMode',
                                                                   'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'MoveNode' => array( 'NodeID' => 'ContentNodeID',
                                                            'ViewMode' => 'ViewMode',
                                                            'NewParentNode' => 'NewParentNode',
                                                            'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'CopyNode' => array( 'NodeID' => 'ContentNodeID',
                                                            'ViewMode' => 'ViewMode',
                                                            'NewParentNode' => 'NewParentNode',
                                                            'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'SwapNodeRequest' => array( 'NodeID' => 'ContentNodeID',
                                                                   'ViewMode' => 'ViewMode',
                                                                   'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'SwapNode' => array( 'NodeID' => 'ContentNodeID',
                                                            'ViewMode' => 'ViewMode',
                                                            'NewNode' => 'NewNode',
                                                            'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'UploadFile' => array( 'UploadActionName' => 'UploadActionName',
                                                              'UploadParentNodes' => 'UploadParentNodes',
                                                              'UploadRedirectBack' => 'UploadRedirectBack' ) ),
    'post_actions' => array( 'BrowseActionName' ) );

$ViewList['collectinformation'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'collectinformation.php',
    'single_post_actions' => array( 'ActionCollectInformation' => 'CollectInformation' ),
    'post_action_parameters' => array( 'CollectInformation' => array( 'ContentObjectID' => 'ContentObjectID',
                                                                      'ContentNodeID' => 'ContentNodeID',
                                                                      'ViewMode' => 'ViewMode' ) ),
    'params' => array(  ) );

$ViewList['draft'] = array(
    'functions' => array( 'edit' ),
    'script' => 'draft.php',
    'default_navigation_part' => 'ezmynavigationpart',
    'params' => array( ),
    'unordered_params' => array( 'offset' => 'Offset', 'q' => 'Query' ) );

$ViewList['history'] = array(
    // The view decides for the object (History::canOpen()): who may edit it, or read it with an edit policy elsewhere
    'functions' => array( 'read or edit' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'edit',
    'script' => 'history.php',
    'single_post_actions' => array( 'HistoryCopyVersionButton' => 'CopyVersion',
                                    'HistoryEditButton' => 'Edit' ),
    'post_action_parameters' => array( 'CopyVersion' => array( 'VersionID' => 'RevertToVersionID',
                                                               'VersionKeyArray' => 'HistoryCopyVersionButton',
                                                               'LanguageArray' => 'CopyVersionLanguage' ),
                                       'Edit' => array( 'VersionID' => 'RevertToVersionID',
                                                        'VersionKeyArray' => 'HistoryEditButton' ) ),
    'params' => array( 'ObjectID' ,'EditVersion' ),
    'unordered_params' => array( 'offset' => 'Offset' ) );

$ViewList['trash'] = array(
    'functions' => array( 'restore' ),
    'script' => 'trash.php',
    'default_navigation_part' => 'ezcontentnavigationpart',
    'params' => array( ),
    'unordered_params' => array( 'offset' => 'Offset' ) );

$ViewList['translations'] = array(
    'functions' => array( 'translations' ),
    'ui_context' => 'administration',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'script' => 'translations.php',
    'single_post_actions' => array( 'RemoveButton' => 'Remove',
                                    'StoreButton' => 'StoreNew',
                                    'NewButton' => 'New',
                                    'ConfirmButton' => 'Confirm',
                                    'ExtraEnableButton' => 'ExtraEnable',
                                    'ExtraClearedButton' => 'ExtraCleared',
                                    'ExtraDisableButton' => 'ExtraDisable' ),
    'post_action_parameters' => array( 'StoreNew' => array( 'LocaleID' => 'LocaleID',
                                                            'TranslationName' => 'TranslationName',
                                                            'TranslationLocale' => 'TranslationLocale',
                                                            'WithoutPlace' => 'WithoutPlace' ),
                                       'Remove' => array( 'SelectedTranslationList' => 'DeleteIDArray' ),
                                       'ExtraCleared' => array( 'Confirmed' => 'ExtraConfirmed' ),
                                       'Confirm' => array( 'ConfirmList' => 'ConfirmTranlationID' ) ),
    'params' => array( 'TranslationID' ) );

$ViewList['tipafriend'] = array(
    'functions' => array( 'tipafriend', 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'tipafriend.php',
    'params' => array( 'NodeID' ) );

$ViewList['keyword'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'keyword.php',
    'params' => array( 'alphabet'=>'Alphabet' ),
    'unordered_params' => array( 'offset' => 'Offset', 'classid' => 'ClassID' ) );

$ViewList['collectedinfo'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'collectedinfo.php',
    'params' => array( 'NodeID' ) );

$ViewList['bookmark'] = array(
    'functions' => array( 'bookmark' ),
    'default_navigation_part' => 'ezmynavigationpart',
    'script' => 'bookmark.php',
    'params' => array(),
    'single_post_actions' => array( 'AddButton' => 'Add',
                                    'RemoveButton' => 'Remove' ),
    'post_actions' => array( 'BrowseActionName' ),
    'post_action_parameters' => array( 'Remove' => array( 'DeleteIDArray' => 'DeleteIDArray' ) ),
    'unordered_params' => array( 'offset' => 'Offset', 'q' => 'Query' ) );

$ViewList['pendinglist'] = array(
    'functions' => array( 'pendinglist' ),
    'default_navigation_part' => 'ezmynavigationpart',
    'script' => 'pendinglist.php',
    'params' => array(),
    'unordered_params' => array( 'offset' => 'Offset' ) );

$ViewList['new'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'newcontent.php',
    'params' => array() );

$ViewList['hide'] = array(
    'functions' => array( 'hide' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    // its confirmation page is no page to return to: after the POST the view returns to the page before it
    'ui_context' => 'administration',
    'script' => 'hide.php',
    'params' => array( 'NodeID' ) );

$ViewList['move'] = array(
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'move.php',
    'params' => array( 'NodeID' ) );

$ViewList['reverserelatedlist'] = array(
    'functions' => array( 'reverserelatedlist' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'reverserelatedlist.php',
    'params' => array( 'NodeID' ),
    'unordered_params' => array( 'offset' => 'Offset' ) );

$ViewList['translation'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'script' => 'translation.php',
    'params' => array(  ),
    'single_post_actions' => array( 'CancelButton' => 'Cancel',
                                    'UpdateInitialLanguageButton' => 'UpdateInitialLanguage',
                                    'UpdateAlwaysAvailableButton' => 'UpdateAlwaysAvailable',
                                    'RemoveTranslationButton' => 'RemoveTranslation' ),
    'post_action_parameters' => array( 'Cancel' => array( 'NodeID' => 'ContentNodeID',
                                                          'ViewMode' => 'ViewMode',
                                                          'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'UpdateInitialLanguage' => array( 'InitialLanguageID' => 'InitialLanguageID',
                                                                         'NodeID' => 'ContentNodeID',
                                                                         'ObjectID' => 'ContentObjectID',
                                                                         'ViewMode' => 'ViewMode',
                                                                         'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'UpdateAlwaysAvailable' => array( 'AlwaysAvailable' => 'AlwaysAvailable',
                                                                         'NodeID' => 'ContentNodeID',
                                                                         'ObjectID' => 'ContentObjectID',
                                                                         'ViewMode' => 'ViewMode',
                                                                         'LanguageCode' => 'ContentObjectLanguageCode' ),
                                       'RemoveTranslation' => array( 'LanguageID' => 'LanguageID',
                                                                     'ConfirmRemoval' => 'ConfirmRemoval',
                                                                     'NodeID' => 'ContentNodeID',
                                                                     'ObjectID' => 'ContentObjectID',
                                                                     'ViewMode' => 'ViewMode',
                                                                     'LanguageCode' => 'ContentObjectLanguageCode' ) ) );

$ViewList['treemenu'] = array(
    'functions' => array( 'read' ),
    'ui_context' => 'ajax',
    'script' => 'treemenu.php',
    'default_navigation_part' => 'ezmynavigationpart',
    'params' => array( 'NodeID', 'Modified', 'Expiry', 'Perm' ) );

// CSV of the admin subitems list: content/subitemsexport/<NodeID>/(columns)/a,b/(sort)/<key>/(order)/0|1
$ViewList['subitemsexport'] = array(
    'functions' => array( 'read' ),
    'script' => 'subitemsexport.php',
    'default_navigation_part' => 'ezcontentnavigationpart',
    'params' => array( 'NodeID' ),
    'unordered_params' => array( 'columns' => 'Columns', 'sort' => 'Sort', 'order' => 'Order' ) );

$ViewList['dashboard'] = array(
    'functions' => array( 'dashboard' ),
    'script' => 'dashboard.php',
    'default_navigation_part' => 'ezmynavigationpart',
    'params' => array( ),
    'unordered_params' => array( ) );

$ViewList['queued'] = array(
    'functions' => array( 'edit' ),
    'default_navigation_part' => 'ezmynavigationpart',
    'script' => 'queued.php',
    'params' => array( 'ContentObjectID', 'version' ) );

// Content jobs: large subtree removes and copies in the background (doc/eng-us/bc/6.0/content-jobs.md).
// content/job/<id> is the progress page ((json)/1 its status, (log)/1 the whole log), content/jobs the list. Both check
// themselves: the job's owner, content/jobs (everybody's jobs), or unlimited content/remove|create.
$ViewList['job'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'administration',
    'script' => 'job.php',
    'params' => array( 'JobID' ),
    'unordered_params' => array( 'json' => 'Json', 'log' => 'Log' ) );

$ViewList['jobs'] = array(
    'functions' => array( 'read' ),
    'default_navigation_part' => 'ezcontentnavigationpart',
    'ui_context' => 'administration',
    'script' => 'jobs.php',
    'params' => array( ),
    'unordered_params' => array( 'all' => 'All', 'state' => 'State', 'type' => 'Type', 'user' => 'User',
                                 'sort' => 'Sort', 'order' => 'Order', 'offset' => 'Offset' ) );

$ClassID = array(
    'name'=> 'Class',
    'values'=> array(),
    'class' => 'eZContentClass',
    'function' => 'fetchList',
    'parameter' => array( 0, false, false, array( 'name' => 'asc' ) )
    );

$ParentClassID = array(
    'name'=> 'ParentClass',
    'values'=> array(),
    'class' => 'eZContentClass',
    'function' => 'fetchList',
    'parameter' => array( 0, false, false, array( 'name' => 'asc' ) )
    );

$SectionID = array(
    'name'=> 'Section',
    'values'=> array(),
    'class' => 'eZSection',
    'function' => 'fetchList',
    'parameter' => array( false )
    );

$VersionStatusRead = array(
    'name'=> 'Status',
    'values'=> array(),
    'class' => 'eZContentObjectVersion',
    'function' => 'statusList',
    'parameter' => array( 'read' )
    );

$VersionStatusRemove = array(
    'name'=> 'Status',
    'values'=> array(),
    'class' => 'eZContentObjectVersion',
    'function' => 'statusList',
    'parameter' => array( 'remove' )
    );

$Language = array(
    'name'=> 'Language',
    'values'=> array(),
    'class' => 'eZContentLanguage',
    'function' => 'fetchLimitationList',
    'parameter' => array( false )
    );

$Assigned = array(
    'name'=> 'Owner',
    'values'=> array(
        array(
            'Name' => 'Self',
            'value' => '1')
        )
    );

$AssignedEdit = array(
    'name'=> 'Owner',
    'single_select' => true,
    'values'=> array(
        array( 'Name' => 'Self',
               'value' => '1'),
        array( 'Name' => 'Self or anonymous users per HTTP session',
               'value' => '2' ) ) );

$ParentAssignedEdit = array(
    'name'=> 'ParentOwner',
    'single_select' => true,
    'values'=> array(
        array( 'Name' => 'Self',
               'value' => '1'),
        array( 'Name' => 'Self or anonymous users per HTTP session',
               'value' => '2' ) ) );


$AssignedGroup = array(
    'name'=> 'Group',
    'single_select' => true,
    'values'=> array(
        array( 'Name' => 'Self',
               'value' => '1') ) );

$ParentAssignedGroup = array(
    'name'=> 'ParentGroup',
    'single_select' => true,
    'values'=> array(
        array( 'Name' => 'Self',
               'value' => '1') ) );

$ParentDepth = array(
    'name' => 'ParentDepth',
    'values' => array(),
    'class' => 'eZContentObjectTreeNode',
    'function' => 'parentDepthLimitationList',
    'parameter' => array( false )
    );

$Node = array(
    'name'=> 'Node',
    'values'=> array()
    );

$Subtree = array(
    'name'=> 'Subtree',
    'values'=> array()
    );

$stateLimitations = eZContentObjectStateGroup::limitations();

$FunctionList = array();
$FunctionList['bookmark'] = array();

$FunctionList['move'] = array();

$FunctionList['read'] = array( 'Class' => $ClassID,
                               'Section' => $SectionID,
                               'Owner' => $Assigned,
                               'Group' => $AssignedGroup,
                               'Node' => $Node,
                               'Subtree' => $Subtree);
$FunctionList['read'] = array_merge( $FunctionList['read'], $stateLimitations );
$FunctionList['diff'] = array( 'Class' => $ClassID,
                               'Section' => $SectionID,
                               'Owner' => $Assigned,
                               'Node' => $Node,
                               'Subtree' => $Subtree);
$FunctionList['view_embed'] = array( 'Class' => $ClassID,
                                     'Section' => $SectionID,
                                     'Owner' => $Assigned,
                                     'Node' => $Node,
                                     'Subtree' => $Subtree);
$FunctionList['create'] = array( 'Class' => $ClassID,
                                 'Section' => $SectionID,
                                 'ParentOwner' => $ParentAssignedEdit,
                                 'ParentGroup' => $ParentAssignedGroup,
                                 'ParentClass' => $ParentClassID,
                                 'ParentDepth' => $ParentDepth,
                                 'Node' => array_merge(  $Node, array( 'DropList' => array( 'ParentClass', 'Section' ) ) ),
                                 'Subtree' => $Subtree,
                                 'Language' => $Language
                                 );
$FunctionList['edit'] = array( 'Class' => $ClassID,
                               'Section' => $SectionID,
                               'Owner' => $AssignedEdit,
                               'Group' => $AssignedGroup,
                               'Node' => $Node,
                               'Subtree' => $Subtree,
                               'Language' => $Language );
$FunctionList['edit'] = array_merge( $FunctionList['edit'], $stateLimitations );

$FunctionList['publish'] = array( 'Class' => $ClassID,
                                  'Section' => $SectionID,
                                  'Owner' => $AssignedEdit,
                                  'Group' => $AssignedGroup,
                                  'Node' => $Node,
                                  'Subtree' => $Subtree,
                                  'Language' => $Language );
$FunctionList['publish'] = array_merge( $FunctionList['publish'], $stateLimitations );

$FunctionList['manage_locations'] = array( 'Class' => $ClassID,
                                           'Section' => $SectionID,
                                           'Owner' => $Assigned,
                                           'Subtree' => $Subtree );
$FunctionList['manage_locations'] = array_merge( $FunctionList['manage_locations'], $stateLimitations );

$FunctionList['hide'] = array( 'Class' => $ClassID,
                               'Section' => $SectionID,
                               'Owner' => $AssignedEdit,
                               'Group' => $AssignedGroup,
                               'Node' => $Node,
                               'Subtree' => $Subtree,
                               'Language' => $Language );

$FunctionList['reverserelatedlist'] = array();

$FunctionList['translate'] = array( 'Class' => $ClassID,
                                    'Section' => $SectionID,
                                    'Owner' => $Assigned,
                                    'Node' => $Node,
                                    'Subtree' => $Subtree,
                                    'Language' => $Language);
$FunctionList['remove'] = array( 'Class' => $ClassID,
                                 'Section' => $SectionID,
                                 'Owner' => $Assigned,
                                 'Node' => $Node,
                                 'Subtree' => $Subtree
                                 );
$FunctionList['remove'] = array_merge( $FunctionList['remove'], $stateLimitations );

$FunctionList['versionread'] = array( 'Class' => $ClassID,
                                      'Section' => $SectionID,
                                      'Owner' => $Assigned,
                                      'Status' => $VersionStatusRead,
                                      'Node' => $Node,
                                      'Subtree' => $Subtree);

$FunctionList['versionremove'] = array( 'Class' => $ClassID,
                                        'Section' => $SectionID,
                                        'Owner' => $Assigned,
                                        'Status' => $VersionStatusRemove,
                                        'Node' => $Node,
                                        'Subtree' => $Subtree);

$FunctionList['pdf'] = array( 'Class' => $ClassID,
                              'Section' => $SectionID,
                              'Owner' => $Assigned,
                              'Node' => $Node,
                              'Subtree' => $Subtree );

$FunctionList['translations'] = array();
$FunctionList['urltranslator'] = array();
// Importing URL maps into the URL translator, the wildcards and the redirects, and undoing an import (content/urlimport,
// content/urlimporthistory; since 6.0.15). Exporting stays under urltranslator. No limitations of its own.
$FunctionList['urltranslator_import'] = array();
$FunctionList['pendinglist'] = array();
$FunctionList['restore'] = array();
$FunctionList['cleantrash'] = array();
$FunctionList['tipafriend'] = array();
$FunctionList['dashboard'] = array();
// Opening content by its system URL (content/view/full/<node>) where a request
// rule asks for it (requestrules.ini, Conditions[policy]=!content/view_system_url).
// The function is checked by no view; doc/eng-us/bc/6.0/view_full_security.md
$FunctionList['view_system_url'] = array();
// Seeing and acting on everybody's content jobs (content/jobs/(all)/1, content/job/<id>).
$FunctionList['jobs'] = array();
// "Publish without notification" in content/edit and the version preview, where notification.ini
// [NotificationSettings] PublishWithoutNotification is enabled. Without the function the button is hidden and a
// posted one publishes with notification. No limitations of its own: a content/* policy grants it.
$FunctionList['publish_without_notification'] = array();
// Breaking the edit lock another user holds on an object (content edit locks, content.ini [EditLockSettings]): the
// edit page's "Break the lock and edit" and editorial.lock.forceRelease of the API. No limitations of its own: a
// content/* policy grants it (Administrator).
$FunctionList['unlock'] = array();

?>
