<?php
/**
 * The headings of a rich text, as the XHTML output numbers them: for a table of contents a custom tag renders on the
 * server, in every output (web, e-mail, print, the APIs), with JavaScript or without. Each entry links to the anchor
 * the output gives every heading (header.tpl: id="eztoc<attribute id>_<number>"), so the links work whether the page
 * anchors filter is on or off; with it on, the filter keeps those anchors and adds its own ids to the headings.
 *
 *   expCustomTagHeadings::entries( $element->ownerDocument, $attributeID, 2 );
 *   // list of array( 'level' => 1, 'text' => 'Getting started', 'anchor' => 'eztoc42_1', 'number' => '1' )
 *
 * DataProvider=expCustomTagHeadings gives a tag $customtag.data.headings (depth from its attribute "depth": a number of
 * heading levels, or two / three / four) and $customtag.data.list, the nested list as escaped HTML.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagHeadings implements expCustomTagDataProvider
{
    /** Words of the depth attribute => heading levels */
    const DEPTHS = array( 'one' => 1, 'two' => 1, 'three' => 2, 'four' => 3, 'five' => 4, 'six' => 5 );

    /**
     * The headings of a stored text in document order, numbered exactly as eZXHTMLXMLOutput numbers them: the level
     * is the depth of the header's section, and each level counts on through the whole text.
     *
     * @param DOMDocument|null $document
     * @param int $attributeID the id of the content object attribute ('' prefix without one)
     * @param int $maxLevel the deepest level listed (1 = the top headings)
     * @param DOMNode|null $skip headings inside this node are left out (the tag itself)
     * @return array list of array( level, text, anchor, number )
     */
    public static function entries( $document, $attributeID = 0, $maxLevel = 2, $skip = null )
    {
        if ( !$document instanceof DOMDocument )
            return array();
        $counts = array();
        $entries = array();
        foreach ( $document->getElementsByTagName( 'header' ) as $header )
        {
            $level = -1;
            for ( $node = $header->parentNode; $node; $node = $node->parentNode )
            {
                if ( $node->nodeName === 'section' )
                    $level++;
            }
            $level = max( 0, $level );
            // eZXHTMLXMLOutput: a section initialises the counter of its level and the next one, a header counts on
            $counts[$level] = ( $counts[$level] ?? 0 ) + 1;
            $parts = array();
            for ( $i = 1; $i <= $level; $i++ )
                $parts[] = $counts[$i] ?? 0;
            $number = implode( '_', $parts );
            $anchor = 'eztoc' . ( $attributeID ? (int)$attributeID . '_' : '' ) . $number;
            if ( $level < 1 || $level > $maxLevel )
                continue;
            if ( $skip instanceof DOMNode && self::inside( $header, $skip ) )
                continue;
            $text = trim( preg_replace( '/\s+/u', ' ', $header->textContent ) );
            if ( $text === '' )
                continue;
            $entries[] = array( 'level' => $level, 'text' => $text, 'anchor' => $anchor, 'number' => str_replace( '_', '.', $number ) );
        }
        return $entries;
    }

    /**
     * The entries as a nested ordered list, escaped; '' without entries.
     *
     * @param array $entries
     * @param string $class the class prefix of the list and its items
     * @return string
     */
    public static function listHtml( array $entries, $class = 'exp-tag-headings' )
    {
        if ( !$entries )
            return '';
        $class = preg_replace( '/[^A-Za-z0-9_-]/', '', (string)$class );
        $top = min( array_column( $entries, 'level' ) );
        $html = '';
        $open = 0;   // lists open below the first
        $current = $top;
        $first = true;
        foreach ( $entries as $entry )
        {
            $level = max( $top, (int)$entry['level'] );
            if ( $first )
            {
                $html .= '<ol class="' . $class . '__list">';
                $first = false;
            }
            else if ( $level > $current )
            {
                for ( ; $current < $level; $current++ )
                {
                    $html .= '<ol class="' . $class . '__list">';
                    $open++;
                }
            }
            else
            {
                $html .= '</li>';
                for ( ; $current > $level && $open > 0; $current-- )
                {
                    $html .= '</ol></li>';
                    $open--;
                }
                $current = $level;
            }
            $html .= '<li class="' . $class . '__item ' . $class . '__item--level-' . $level . '"><a href="#'
                   . expCustomTagEscaper::html( $entry['anchor'] ) . '">' . expCustomTagEscaper::html( $entry['text'] ) . '</a>';
        }
        $html .= '</li>';
        for ( ; $open > 0; $open-- )
            $html .= '</ol></li>';
        return $html . '</ol>';
    }

    /**
     * expCustomTagDataProvider: the headings of the text the tag is in, down to its "depth".
     *
     * @param expCustomTagDefinition $definition
     * @param array $values typed values
     * @param string $context
     * @return array( 'headings' => entries, 'list' => escaped HTML, 'count' => int )
     */
    public static function provide( expCustomTagDefinition $definition, array $values, $context )
    {
        $depth = isset( $values['depth'] ) ? $values['depth'] : 2;
        $maxLevel = is_numeric( $depth ) ? max( 1, (int)$depth ) : ( self::DEPTHS[expCustomTagEscaper::lower( $depth )] ?? 2 );
        $element = expCustomTagRenderer::currentElement();
        $entries = $element instanceof DOMNode
                 ? self::entries( $element->ownerDocument, expCustomTagRenderer::currentAttributeID(), $maxLevel, $element )
                 : array();
        return array( 'headings' => $entries, 'list' => self::listHtml( $entries, 'exp-tag-' . str_replace( '_', '-', $definition->name() ) ),
                      'count' => count( $entries ) );
    }

    /**
     * @param DOMNode $node
     * @param DOMNode $container
     * @return bool
     */
    protected static function inside( DOMNode $node, DOMNode $container )
    {
        for ( $parent = $node->parentNode; $parent; $parent = $parent->parentNode )
        {
            if ( $parent->isSameNode( $container ) )
                return true;
        }
        return false;
    }
}
