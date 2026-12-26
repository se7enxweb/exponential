<?php
/**
 * File containing the eZPDFXMLOutput class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

class eZPDFXMLOutput extends eZXHTMLXMLOutput
{

    public function __construct( $xmlData, $aliasedType, $contentObjectAttribute = null )
    {
        parent::__construct( $xmlData, $aliasedType, $contentObjectAttribute );

        $this->OutputTags['table']['initHandler'] = 'initHandlerTable';
        $this->OutputTags['li']['initHandler'] = 'initHandlerLi';
    }

    function initHandlerTable( $element, &$attributes, &$sibilingParams, &$parentParams )
    {
        $ret = array();

        if( !isset( $attributes['width'] ) )
            $attributes['width'] = '100%';

        if( !isset( $attributes['border'] ) )
            $attributes['border'] = 1;

        return $ret;
    }

    function initHandlerLi( $element, &$attributes, &$sibilingParams, &$parentParams )
    {
        if( !isset( $sibilingParams['list_count'] ) )
            $sibilingParams['list_count'] = 1;
        else
            $sibilingParams['list_count']++;

        $ret = array( 'tpl_vars' => array( 'list_count' => $sibilingParams['list_count'],
                                           'tag_name' => $element->parentNode->nodeName ) );
        return $ret;
    }

    /**
     * Library custom tags render for print in a PDF, all through the shared fallback of the PDF templates
     * (content/datatype/pdf/ezxmltags/customtag/fallback.tpl): the PDF templates speak the pdf() operator, not HTML.
     */
    function initHandlerCustom( $element, &$attributes, &$siblingParams, &$parentParams )
    {
        $ret = parent::initHandlerCustom( $element, $attributes, $siblingParams, $parentParams );
        if ( isset( $ret['tpl_vars']['customtag'] ) )
            $ret['template_name'] = 'customtag/fallback';
        return $ret;
    }

    function customTagContext()
    {
        return 'print';
    }

    public $TemplatesPath = 'design:content/datatype/pdf/ezxmltags/';
}

?>
