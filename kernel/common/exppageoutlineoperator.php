<?php
/**
 * File containing the expPageOutlineOperator class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The template operators of the print and outline layouts (/layout/set/print/<path>, /layout/set/opml/<path>):
 *
 *   {$module_result.content|page_outline( hash( 'title', $title, 'url', $url, 'date_created', $published,
 *                                              'date_modified', $modified, 'owner_name', $site_name,
 *                                              'download', $file_name ) )}
 *       the OPML 2.0 outline of the rendered content (expPageOutline); output it as it is, never with |wash.
 *       'download' (a file name) sends Content-Disposition: attachment, so the browser saves the file.
 *
 *   {def $notes = $module_result.content|print_link_notes( hash( 'url', $url ) )}
 *       $notes.html: the content made ready for paper, each link followed by its number;
 *       $notes.links: the numbered addresses for the end of the page (expPrintLinkNotes).
 *
 * Both take out of the content what the layout does not want: the elements in layout.ini [<layout>] StripElements[]
 * and the elements with a class in StripClasses[], where <layout> is the layout of the request (or 'layout' in the
 * hash). A design extension adds its own classes to those lists in its settings/layout.ini.append.php.
 *
 * Guide: doc/eng-us/guides/layout-sets.md
 *
 * @package kernel
 */
class expPageOutlineOperator
{
    /** @var string[] */
    public $Operators = array( 'page_outline', 'print_link_notes' );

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
        $options = array( 'options' => array( 'type' => 'array', 'required' => false, 'default' => array() ) );
        return array( 'page_outline' => $options, 'print_link_notes' => $options );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters, $placement )
    {
        $html = is_scalar( $operatorValue ) ? (string)$operatorValue : '';
        $options = isset( $namedParameters['options'] ) && is_array( $namedParameters['options'] ) ? $namedParameters['options'] : array();
        $layout = isset( $options['layout'] ) && $options['layout'] !== '' ? (string)$options['layout'] : self::currentLayout();
        list( $stripTags, $stripClasses ) = self::stripSettings( $layout );
        $url = isset( $options['url'] ) && trim( (string)$options['url'] ) !== '' ? (string)$options['url'] : self::currentUrl();

        if ( $operatorName === 'print_link_notes' )
        {
            $operatorValue = expPrintLinkNotes::build( $html, $url, $stripTags, $stripClasses );
            return;
        }

        $head = $options;
        $head['url'] = $url;
        $operatorValue = expPageOutline::build( $html, $head, $stripTags, $stripClasses, self::buildOptions( $layout, $options ) );
        if ( isset( $options['download'] ) && trim( (string)$options['download'] ) !== '' && !headers_sent() )
            header( 'Content-Disposition: ' . self::attachmentHeader( (string)$options['download'] ) );
    }

    /**
     * The options of expPageOutline::build() for a layout: its card settings, and with a node_id in $options the
     * content of that node and of the nodes the page links to (layout.ini [LayoutSetSettings] NodeContent ...).
     *
     * @param string $layout
     * @param array  $options the operator's: node_id
     * @return array
     */
    public static function buildOptions( $layout, array $options )
    {
        $buildOptions = expPageOutline::settings( $layout );
        $nodeId = isset( $options['node_id'] ) ? (int)$options['node_id'] : 0;
        $settings = expNodeContentOutline::settings( $layout );
        if ( $nodeId > 0 && $settings['enabled'] )
        {
            $buildOptions['node_content'] = new expNodeContentOutline( $settings );
            $buildOptions['node_id'] = $nodeId;
            $buildOptions['node_groups'] = empty( $options['page_only'] );
        }
        return $buildOptions;
    }

    /**
     * The value of a Content-Disposition header that saves the file under a safe name.
     *
     * @param string $fileName
     * @return string
     */
    public static function attachmentHeader( $fileName )
    {
        $fileName = basename( str_replace( '\\', '/', $fileName ) );
        $ascii = trim( (string)preg_replace( '/[^A-Za-z0-9._-]+/', '-', $fileName ), '-.' );
        if ( $ascii === '' )
            $ascii = 'outline.opml';
        return 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode( $fileName );
    }

    /**
     * The elements and classes layout.ini [$layout] leaves out.
     *
     * @param string $layout
     * @return array{0: string[], 1: string[]}
     */
    public static function stripSettings( $layout )
    {
        $tags = array();
        $classes = array();
        if ( $layout === '' )
            return array( $tags, $classes );
        $ini = eZINI::instance( 'layout.ini' );
        if ( !$ini->hasGroup( $layout ) )
            return array( $tags, $classes );
        if ( $ini->hasVariable( $layout, 'StripElements' ) )
            $tags = array_values( array_filter( (array)$ini->variable( $layout, 'StripElements' ), 'strlen' ) );
        if ( $ini->hasVariable( $layout, 'StripClasses' ) )
            $classes = array_values( array_filter( (array)$ini->variable( $layout, 'StripClasses' ), 'strlen' ) );
        return array( $tags, $classes );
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
     * The address of the page as a visitor opens it without a layout: the request's address with /layout/set/<name>
     * taken out.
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
