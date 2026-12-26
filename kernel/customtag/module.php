<?php
/**
 * The customtag module: the policies of the custom tag library (doc/eng-us/features/6.0/custom-tag-library.md).
 * It has no views.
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
 * Only Administrator has them in a new installation (its policy for every module).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$Module = array( 'name' => 'Custom tags',
                 'variable_params' => false );

$ViewList = array();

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

?>
