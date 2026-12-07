<?php
/**
 * The code of kernel/content/urlalias.php, moved into a class (#207 stage 1). The file kernel/content/urlalias.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 89a5a73877), Copyright (C) Mugo Web, GPL v2
 */
/*
 * The original header of kernel/content/urlalias.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Content
{

class Urlalias extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];
        $http = \eZHTTPTool::instance();

        $NodeID = $Params['NodeID'];
        $Offset = $Params['Offset'];
        $viewParameters = array( 'offset' => $Offset );

        \eZSSLZone::checkNodeID( 'content', 'urlalias', $NodeID );

        $tpl = \eZTemplate::factory();
        $limit = 20;

        $node = \eZContentObjectTreeNode::fetch( $NodeID );
        if ( !$node )
        {
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }

        $infoCode = 'no-errors'; // This will be modified if info/warning is given to user.
        $infoData = array(); // Extra parameters can be added to this array
        $aliasText = false;

        if ( $Module->isCurrentAction( 'RemoveAllAliases' ) )
        {
            $infoCode = self::removeAliases( $node, null );
        }
        else if ( $Module->isCurrentAction( 'RemoveAlias' ) )
        {
            if ( $http->hasPostVariable( 'ElementList' ) )
                $infoCode = self::removeAliases( $node, $http->postVariable( 'ElementList' ) );
        }
        else if ( $Module->isCurrentAction( 'NewAlias' ) )
        {
            $aliasText = trim( $Module->actionParameter( 'AliasText' ) );
            $parentIsRoot = $http->hasPostVariable( 'ParentIsRoot' ) && strlen( trim( $http->postVariable( 'ParentIsRoot' ) ) ) > 0;
            $aliasRedirects  = $http->hasPostVariable( 'AliasRedirects' ) && $http->postVariable( 'AliasRedirects' );
            list( $infoCode, $infoData ) = self::addAlias( $node, $aliasText, $Module->actionParameter( 'LanguageCode' ), $parentIsRoot, $aliasRedirects );
            // the form keeps the text unless the alias was made
            if ( $infoCode === 'feedback-alias-created' || $infoCode === 'feedback-alias-cleanup' )
                $aliasText = false;
        }

        self::audit( $infoCode, $infoData, $node );

        // Fetch generated names of node
        $filter = new \eZURLAliasQuery();
        $filter->actions = array( 'eznode:' . $node->attribute( 'node_id' ) );
        $filter->type = 'name';
        $filter->limit = false;
        $elements = $filter->fetchAll();

        // Fetch custom aliases for node
        $limit = 25;
        $filter->prepare(); // Reset SQLs from previous calls
        $filter->actions = array( 'eznode:' . $node->attribute( 'node_id' ) );
        $filter->type = 'alias';
        $filter->offset = $Offset;
        $filter->limit = $limit;
        $count = $filter->count();
        $aliasList = $filter->fetchAll();

        $path = array();
        $nodePath = $node->attribute( 'path' );
        foreach ( $nodePath as $pathEntry  )
        {
            $url = $pathEntry->attribute( 'url_alias' );
            if ( strlen( $url ) == 0 )
                $url = 'content/view/full/' . $pathEntry->attribute( 'node_id' );
            $path[] = array( 'url'  => $url,
                             'text' => $pathEntry->attribute( 'name' ) );
        }
        $path[] = array( 'url'  => false,
                         'text' => $node->attribute( 'name' ) );

        $languages = \eZContentLanguage::prioritizedLanguages();

        $tpl->setVariable( 'node', $node );
        $tpl->setVariable( 'filter', $filter );
        $tpl->setVariable( 'elements', $elements );
        $tpl->setVariable( 'languages', $languages );
        $tpl->setVariable( 'info_code', $infoCode );
        $tpl->setVariable( 'info_data', $infoData );
        $tpl->setVariable( 'aliasText', $aliasText );
        $tpl->setVariable( 'view_parameters', $viewParameters );

        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:content/urlalias.tpl' );
        $Result['path'] = $path;

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
    /**
     * Removes custom aliases of a node, as "Remove selected" and "Remove all" of the page do (also the API's
     * urlaliases.node.remove), and clears the node's view cache.
     *
     * @param \eZContentObjectTreeNode $node
     * @param array|null $elementList "<parent>.<text md5>.<language>" keys of the aliases; null: every custom alias
     * @return string the info code: feedback-removed-all, feedback-removed, or no-errors when nothing was given
     */
    public static function removeAliases( \eZContentObjectTreeNode $node, $elementList )
    {
        if ( $elementList === null )
        {
            $filter = new \eZURLAliasQuery();
            $filter->actions = array( 'eznode:' . $node->attribute( 'node_id' ) );
            $filter->type = 'alias';
            $filter->offset = 0;
            $filter->limit = 50;

            while ( true )
            {
                $aliasList = $filter->fetchAll();
                if ( count( $aliasList ) == 0 )
                    break;
                foreach ( $aliasList as $alias )
                {
                    $parentID = (int)$alias->attribute( 'parent' );
                    $textMD5  = $alias->attribute( 'text_md5' );
                    $language = $alias->attribute( 'language_object' );
                    \eZURLAliasML::removeSingleEntry( $parentID, $textMD5, $language );
                }
                $filter->prepare();
            }
            \ezpEvent::getInstance()->notify( 'content/cache', array( array( (int)$node->attribute( 'node_id' ) ), array( (int)$node->attribute( 'contentobject_id' ) ) ) );
            return 'feedback-removed-all';
        }
        if ( !is_array( $elementList ) )
            $elementList = array();
        foreach ( $elementList as $element )
        {
            if ( preg_match( "#^([0-9]+).([a-fA-F0-9]+).([a-zA-Z0-9-]+)$#", $element, $matches ) )
            {
                $parentID = (int)$matches[1];
                $textMD5  = $matches[2];
                $language = $matches[3];
                \eZURLAliasML::removeSingleEntry( $parentID, $textMD5, $language );
            }
        }
        \ezpEvent::getInstance()->notify( 'content/cache', array( array( (int)$node->attribute( 'node_id' ) ), array( (int)$node->attribute( 'contentobject_id' ) ) ) );
        return 'feedback-removed';
    }

    /**
     * Adds a custom alias to a node, as "Create" of the page does (also the API's urlaliases.node.add), and clears the
     * node's view cache when it was made.
     *
     * @param \eZContentObjectTreeNode $node
     * @param string $aliasText
     * @param string $languageCode a locale
     * @param bool $parentIsRoot place the alias at the top instead of below the node's parent
     * @param bool $aliasRedirects the alias redirects to the node's address instead of showing the node
     * @return array( info code, info data ): feedback-alias-created, feedback-alias-cleanup (new_alias, orig_alias),
     *               feedback-alias-exists (new_alias, url, action_url), error-invalid-language, error-no-alias-text
     */
    public static function addAlias( \eZContentObjectTreeNode $node, $aliasText, $languageCode, $parentIsRoot, $aliasRedirects )
    {
        $infoCode = 'no-errors';
        $infoData = array();
        $aliasText = trim( (string)$aliasText );
        $language = \eZContentLanguage::fetchByLocale( $languageCode );

        if ( !$language )
        {
            $infoCode = "error-invalid-language";
            $infoData['language'] = $languageCode;
        }
        else if ( strlen( $aliasText ) == 0 )
        {
            $infoCode = "error-no-alias-text";
        }
        else
        {
            $parentID = 0;
            $linkID   = 0;
            $filter = new \eZURLAliasQuery();
            $filter->actions = array( 'eznode:' . $node->attribute( 'node_id' ) );
            $filter->type = 'name';
            $filter->limit = false;
            $existingElements = $filter->fetchAll();
            // TODO: add error handling when $existingElements is empty
            if ( count( $existingElements ) > 0 )
            {
                $parentID = (int)$existingElements[0]->attribute( 'parent' );
                $linkID   = (int)$existingElements[0]->attribute( 'id' );
            }
            if ( $parentIsRoot )
            {
                $parentID = 0; // Start from the top
            }
            $obj = $node->object();
            $alwaysMask = ($obj->attribute( 'language_mask' ) & 1);

            $origAliasText = $aliasText;
            $result = \eZURLAliasML::storePath( $aliasText, 'eznode:' . $node->attribute( 'node_id' ),
                                               $language, $linkID, $alwaysMask, $parentID,
                                               true, false, false, $aliasRedirects );
            if ( $result['status'] === \eZURLAliasML::LINK_ALREADY_TAKEN )
            {
                $lastElements = \eZURLAliasML::fetchByPath( $result['path'] );
                if ( count ( $lastElements ) > 0 )
                {
                    $lastElement  = $lastElements[0];
                    $infoCode = "feedback-alias-exists";
                    $infoData['new_alias'] = $aliasText;
                    $infoData['url'] = $lastElement->attribute( 'path' );
                    $infoData['action_url'] = $lastElement->actionURL();
                }
            }
            else if ( $result['status'] === true )
            {
                $aliasText = $result['path'];
                if ( strcmp( $aliasText, $origAliasText ) != 0 )
                {
                    $infoCode = "feedback-alias-cleanup";
                    $infoData['orig_alias']  = $origAliasText;
                    $infoData['new_alias'] = $aliasText;
                }
                else
                {
                    $infoData['new_alias'] = $aliasText;
                    $infoCode = "feedback-alias-created";
                }
                \ezpEvent::getInstance()->notify( 'content/cache', array( array( (int)$node->attribute( 'node_id' ) ), array( (int)$node->attribute( 'contentobject_id' ) ) ) );
            }
        }
        return array( $infoCode, $infoData );
    }

    /**
     * Audit (doc/eng-us/bc/6.0/audit.md, content.urlalias.change): an alias added or removed.
     *
     * @param string $infoCode
     * @param array $infoData
     * @param \eZContentObjectTreeNode $node
     */
    public static function audit( $infoCode, array $infoData, $node )
    {
        if ( class_exists( 'expAuditHook' ) && in_array( $infoCode, array( 'feedback-removed-all', 'feedback-removed', 'feedback-alias-created',
                                                                           'feedback-alias-cleanup', 'feedback-wildcard-removed-all',
                                                                           'feedback-wildcard-removed', 'feedback-wildcard-created' ), true ) )
            \expAuditHook::emit( 'content.urlalias.change', function () use ( $infoCode, $infoData, $node ) {
                $removed = strpos( $infoCode, 'removed' ) !== false;
                $alias = isset( $infoData['new_alias'] ) ? (string)$infoData['new_alias'] : null;
                return array( 'object' => array( 'type' => 'alias', 'id' => $alias !== null ? $alias : $infoCode ),
                              'target' => \expAuditHook::node( $node ),
                              'verb' => $removed ? 'remove' : 'add',
                              'before' => $removed ? array( 'removed' => $infoCode === 'feedback-removed-all' || $infoCode === 'feedback-wildcard-removed-all' ? 'all' : 'selected' ) : null,
                              'after' => $removed ? null : array( 'alias' => $alias,
                                                                  'cleaned_from' => isset( $infoData['orig_alias'] ) ? (string)$infoData['orig_alias'] : null ) );
            } );
    }
}

}
