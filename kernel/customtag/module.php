<?php
/**
 * The customtag module: the policies of the custom tag library (doc/eng-us/features/6.0/custom-tag-library.md).
 * Its views are the pages of Setup > Custom tags.
 *
 *   customtag/use      with content.ini [CustomTagSettings] LibraryRolePolicy=enabled: the library tags editors are
 *                      offered for new content (limitations Tag, Section, Subtree); stored tags always render and
 *                      stay editable
 *   customtag/trusted  store a trusted library tag (Trusted=true: writes raw HTML from its html attributes) in new
 *                      or changed content (limitations Tag, Section, Subtree); always enforced
 *
 * Section and Subtree are those of the content being edited (its section, the paths of its locations); a policy
 * limited by them grants nothing where that content is not known.
 *
 *   customtag/manage   Setup > Custom tags (doc/eng-us/features/6.0/custom-tag-admin.md): the catalog with live previews,
 *                      switching library tags on and off per siteaccess, class attribute and role, the usage report and
 *                      the presets; writing settings also asks "Verify it's you" (the system group)
 *
 * Only Administrator has them in a new installation (its policy for every module).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$Module = array( 'name' => 'Custom tags',
                 'variable_params' => false );

$ViewList = array();

// Setup > Custom tags: every library tag by family, with a search and its state for one scope
$ViewList['catalog'] = array(
    'functions' => array( 'manage' ),
    'script' => 'catalog.php',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    'unordered_params' => array( 'family' => 'Family', 'search' => 'Search', 'state' => 'State', 'scope' => 'Scope',
                                 'offset' => 'Offset' ) );
// One tag: its definition, the live preview, switching it on and off, the roles that grant it, its presets
$ViewList['tag'] = array(
    'functions' => array( 'manage' ),
    'script' => 'tag.php',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array( 'Name' ),
    'unordered_params' => array( 'scope' => 'Scope' ) );
// The live preview of a tag in the design of a siteaccess (the frame of customtag/tag), light or dark
$ViewList['preview'] = array(
    'functions' => array( 'manage' ),
    'script' => 'preview.php',
    'params' => array( 'Name' ),
    'unordered_params' => array( 'siteaccess' => 'SiteAccess', 'theme' => 'Theme' ) );
// The usage report (exp:customtag:scan)
$ViewList['usage'] = array(
    'functions' => array( 'manage' ),
    'script' => 'usage.php',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array() );
// The presets: named attribute values of a tag
$ViewList['presets'] = array(
    'functions' => array( 'manage' ),
    'script' => 'presets.php',
    'default_navigation_part' => 'ezsetupnavigationpart',
    'params' => array(),
    'unordered_params' => array( 'scope' => 'Scope', 'tag' => 'Tag' ) );

$Tag = array(
    'name' => 'Tag',
    'values' => array(),
    'class' => 'expCustomTagRegistry',
    'function' => 'limitationValues',
    'parameter' => array()
    );

$Section = array(
    'name' => 'Section',
    'values' => array(),
    'class' => 'eZSection',
    'function' => 'fetchList',
    'parameter' => array( false )
    );

$Subtree = array(
    'name' => 'Subtree',
    'values' => array()
    );

$FunctionList = array();
// the library tags offered to editors for new content (with LibraryRolePolicy=enabled)
$FunctionList['use'] = array( 'Tag' => $Tag, 'Section' => $Section, 'Subtree' => $Subtree );
// store trusted library tags (raw HTML)
$FunctionList['trusted'] = array( 'Tag' => $Tag, 'Section' => $Section, 'Subtree' => $Subtree );
// Setup > Custom tags
$FunctionList['manage'] = array();

?>
