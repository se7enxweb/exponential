<?php
/**
 * File containing the expPageAnchorsOperator class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The template operators anchors and anchor_id (expPageAnchors):
 *
 *   {$node.data_map.body.content.output.output_text|anchors}     ids and "#" links for the headings of a fragment
 *   {$text|anchors( hash( 'levels', array( 2, 3 ), 'toc', true() ) )}  options of the fragment (see the docs)
 *   <article id="{$node.name|anchor_id( 'post' )}">              an id from a text, unique in the request
 *
 * The page filter (site.ini [PageAnchorSettings] PageAnchors=enabled) does the same for the whole page without any
 * template change; the operators are for a siteaccess that keeps the filter off, and for a list item or block that
 * needs an id the filter cannot derive. Both evaluate when the template runs, never when it is compiled.
 *
 * Reference: doc/eng-us/features/6.0/page-anchors.md.
 *
 * @since 6.0.15
 * @package kernel
 */
class expPageAnchorsOperator
{
    /** @var string[] */
    public $Operators;

    public function __construct()
    {
        $this->Operators = array( 'anchors', 'anchor_id' );
    }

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
        return array(
            'anchors' => array( 'options' => array( 'type' => 'array', 'required' => false, 'default' => array() ) ),
            'anchor_id' => array( 'prefix' => array( 'type' => 'string', 'required' => false, 'default' => '' ) ),
        );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters, $placement = false )
    {
        if ( $operatorName === 'anchor_id' )
        {
            $operatorValue = expPageAnchors::issue( is_scalar( $operatorValue ) ? (string)$operatorValue : '', (string)$namedParameters['prefix'] );
            return;
        }
        if ( !is_string( $operatorValue ) || $operatorValue === '' )
            return;
        $operatorValue = expPageAnchors::process( $operatorValue, self::options( $namedParameters['options'] ) );
        if ( preg_match_all( '/\sid="([^"]*)"/', $operatorValue, $m ) )
            expPageAnchors::reserve( array_map( 'html_entity_decode', $m[1] ) );
    }

    /**
     * The options of a fragment: the siteaccess settings, then those the template gives.
     *
     * @param mixed $given
     * @return array
     */
    public static function options( $given )
    {
        $options = expPageAnchors::optionsFromIni( eZINI::instance() );
        $options['fragment'] = true;
        $options['toc'] = false;
        $options['content'] = '';
        $options['reserved'] = expPageAnchors::issuedIds();
        $map = array( 'levels' => 'levels', 'toc' => 'toc', 'toc_levels' => 'toc_levels', 'toc_minimum' => 'toc_minimum',
                      'containers' => 'containers', 'exclude' => 'exclude', 'link_text' => 'link_text', 'link_label' => 'link_label',
                      'toc_title' => 'toc_title' );
        foreach ( is_array( $given ) ? $given : array() as $key => $value )
        {
            if ( isset( $map[$key] ) )
                $options[$map[$key]] = is_array( $options[$map[$key]] ) && !is_array( $value ) ? array( $value ) : $value;
        }
        return $options;
    }
}
