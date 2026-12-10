<?php
/**
 * File containing the expPageOutlineTreeOperator class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The template operator of the outline browser (/layout/set/outline/<path>):
 *
 *   <ul class="exp-outline">{$module_result.content|page_outline_tree( hash( 'url', $url ) )}</ul>
 *
 * The rendered content as the list items of an outline that opens and closes (expPageOutlineTree): the same outline
 * as /layout/set/opml/<path> (expPageOutline), without what layout.ini [<layout>] StripElements[] and
 * StripClasses[] name. Output it as it is, never with |wash: every text is escaped already.
 *
 * Options (all optional): url (the page's address, default the request's without /layout/set/<name>), layout (whose
 * Strip* settings apply, default the request's), max_depth (default layout.ini [outline] MaxDepth, else 8),
 * date_format (a date() format, default layout.ini [outline] DateFormat, else 'M j, Y'), node_id (the page's node:
 * its content, grouped by attribute category, after the page, and the items that link to nodes open into theirs;
 * layout.ini [LayoutSetSettings] NodeContent ...), node_only (true: only the node's content, no page; the fragment
 * /(fragment)/children), page_only (true: the page and its links to nodes, without the node's own content).
 *
 * Guide: doc/eng-us/features/6.0/outline-browser.md
 *
 * @package kernel
 */
class expPageOutlineTreeOperator
{
    /** @var string[] */
    public $Operators = array( 'page_outline_tree' );

    /**
     * @return string[]
     */
    function operatorList()
    {
        return $this->Operators;
    }

    /**
     * @return bool
     */
    function namedParameterPerOperator()
    {
        return true;
    }

    /**
     * @return array
     */
    function namedParameterList()
    {
        return array( 'page_outline_tree' => array( 'options' => array( 'type' => 'array', 'required' => false, 'default' => array() ) ) );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters, $placement )
    {
        $html = is_scalar( $operatorValue ) ? (string)$operatorValue : '';
        $options = isset( $namedParameters['options'] ) && is_array( $namedParameters['options'] ) ? $namedParameters['options'] : array();
        $operatorValue = self::build( $html, $options );
    }

    /**
     * The outline items of some rendered content.
     *
     * @param string $html
     * @param array  $options see the class
     * @return string
     */
    public static function build( $html, array $options = array() )
    {
        $layout = isset( $options['layout'] ) && $options['layout'] !== '' ? (string)$options['layout'] : self::currentLayout();
        list( $stripTags, $stripClasses ) = expPageOutlineOperator::stripSettings( $layout );
        $url = isset( $options['url'] ) && trim( (string)$options['url'] ) !== '' ? (string)$options['url'] : self::currentUrl();
        if ( !empty( $options['node_only'] ) )
            $html = '';
        $opml = expPageOutline::build( $html, array( 'url' => $url ), $stripTags, $stripClasses, expPageOutlineOperator::buildOptions( $layout, $options ) );

        $ini = eZINI::instance( 'layout.ini' );
        $treeOptions = array();
        $treeOptions['max_depth'] = isset( $options['max_depth'] ) ? (int)$options['max_depth']
            : ( $ini->hasVariable( 'outline', 'MaxDepth' ) ? (int)$ini->variable( 'outline', 'MaxDepth' ) : expPageOutlineTree::DEFAULT_MAX_DEPTH );
        $treeOptions['date_format'] = isset( $options['date_format'] ) ? (string)$options['date_format']
            : ( $ini->hasVariable( 'outline', 'DateFormat' ) ? (string)$ini->variable( 'outline', 'DateFormat' ) : '' );
        return expPageOutlineTree::items( $opml, $treeOptions );
    }

    /**
     * The layout of the request (set by /layout/set/<name>), '' for none.
     *
     * @return string
     */
    private static function currentLayout()
    {
        $keys = eZTemplateDesignResource::instance()->keys();
        return isset( $keys['layout'] ) && is_string( $keys['layout'] ) ? $keys['layout'] : '';
    }

    /**
     * The address of the page without /layout/set/<name> and without view parameters of the outline itself.
     *
     * @return string
     */
    private static function currentUrl()
    {
        $uri = (string)eZSys::requestURI();
        $uri = (string)preg_replace( '#/layout/set/[^/?]+#', '', $uri );
        return rtrim( eZSys::serverURL(), '/' ) . ( $uri === '' || $uri[0] !== '/' ? '/' . $uri : $uri );
    }
}

?>
