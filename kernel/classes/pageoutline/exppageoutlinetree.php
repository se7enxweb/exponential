<?php
/**
 * File containing the expPageOutlineTree class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The items of the outline browser (/layout/set/outline/<path>): an OPML outline (expPageOutline) written as nested
 * HTML list items that a reader can open and close.
 *
 * Every outline node becomes an <li class="exp-outline__item">. A node with children holds them in a
 * <details class="exp-outline__details"> whose <summary class="exp-outline__row"> is the node itself, so the
 * outline opens and closes without JavaScript too; design/standard/javascript/exp-outline.js turns the list into a
 * WAI-ARIA tree (role="tree", role="treeitem", aria-expanded, wedge buttons, arrow keys). A node without children is
 * an <li> with a <div class="exp-outline__row">. A link node (type="link") is an <a class="exp-outline__link">, an
 * image node an <a class="exp-outline__link exp-outline__link--image">, a node with created="..." ends with
 * <time class="exp-outline__date">. A card (expPageOutline) shows its image as a small
 * <a class="exp-outline__image"> after its link and its note (_note: author, duration, a summary) as
 * <span class="exp-outline__note">, in the same row: they are no items of their own. An item that leads to a node
 * of the site (expOutlineSrc="..." in the outline, expNodeContentOutline) opens into that node's content, loaded when
 * it opens: <details data-exp-outline-src="/layout/set/outline/<path>/(fragment)/children">, with a link to the
 * node's own outline until then (and without JavaScript).
 *
 *   echo '<ul class="exp-outline">' . expPageOutlineTree::items( $opml, array( 'max_depth' => 8 ) ) . '</ul>';
 *
 * The outline is expPageOutline's, prepared and tidied there (decorative images out, section headings first, dates
 * beside the items, links that say nothing dropped), so OPML and the outline browser show the same items.
 * Everything is escaped for HTML; a link whose address is not http(s), mailto or a path on the site is shown as text.
 * Nodes deeper than max_depth are listed, in their order, under the node at max_depth: nothing is lost, but the
 * nesting is bounded.
 *
 * Template operator: page_outline_tree (expPageOutlineTreeOperator). Layout: settings/layout.ini [outline].
 * Guide: doc/eng-us/features/6.0/outline-browser.md
 *
 * @package kernel
 */
class expPageOutlineTree
{
    /** How deep the nesting goes when the caller says nothing */
    const DEFAULT_MAX_DEPTH = 8;

    /** @var int */
    private $maxDepth;

    /** @var string the text that marks the date of a node, for screen readers */
    private $dateFormat;

    /**
     * @param int    $maxDepth
     * @param string $dateFormat a date() format for the visible date
     */
    private function __construct( $maxDepth, $dateFormat )
    {
        $this->maxDepth = max( 1, (int)$maxDepth );
        $this->dateFormat = $dateFormat;
    }

    /**
     * The list items of an OPML document's body.
     *
     * @param string $opml    an OPML document (expPageOutline::build())
     * @param array  $options max_depth (int, default 8), date_format (date(), default 'M j, Y')
     * @return string HTML: <li> elements, '' for an empty or unreadable outline
     */
    public static function items( $opml, array $options = array() )
    {
        $body = self::body( (string)$opml );
        if ( $body === null )
            return '';
        $tree = new self( isset( $options['max_depth'] ) && (int)$options['max_depth'] > 0 ? (int)$options['max_depth'] : self::DEFAULT_MAX_DEPTH,
                          isset( $options['date_format'] ) && $options['date_format'] !== '' ? (string)$options['date_format'] : 'M j, Y' );
        $html = '';
        foreach ( self::outlineChildren( $body ) as $outline )
            $html .= $tree->item( $outline, 1 );
        return $html;
    }

    /**
     * The number of outline nodes in an OPML document (all depths).
     *
     * @param string $opml
     * @return int
     */
    public static function count( $opml )
    {
        $body = self::body( (string)$opml );
        return $body === null ? 0 : $body->getElementsByTagName( 'outline' )->length;
    }

    /**
     * @param string $opml
     * @return DOMElement|null
     */
    private static function body( $opml )
    {
        if ( trim( $opml ) === '' )
            return null;
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors( true );
        $loaded = $document->loadXML( $opml, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( !$loaded )
            return null;
        foreach ( $document->getElementsByTagName( 'body' ) as $body )
            return $body;
        return null;
    }

    /**
     * @param DOMElement $element
     * @return DOMElement[]
     */
    private static function outlineChildren( DOMElement $element )
    {
        $children = array();
        foreach ( $element->childNodes as $child )
        {
            if ( $child instanceof DOMElement && $child->nodeName === 'outline' )
                $children[] = $child;
        }
        return $children;
    }

    /**
     * @param DOMElement $outline
     * @param int        $depth 1 for the top
     * @return string
     */
    private function item( DOMElement $outline, $depth )
    {
        $children = self::outlineChildren( $outline );
        if ( $children && $depth >= $this->maxDepth )
        {
            // bounded: everything below this node, in its order, one level down
            $flat = array();
            self::descendants( $outline, $flat );
            $children = $flat;
        }
        $row = $this->row( $outline );
        $source = self::safeUrl( (string)$outline->getAttribute( 'expOutlineSrc' ) );
        if ( !$children && $source !== '' && $source[0] === '/' )
            return self::lazyItem( $row, $source );
        if ( !$children )
            return '<li class="exp-outline__item"><div class="exp-outline__row">' . $row . '</div></li>';

        $html = '<li class="exp-outline__item"><details class="exp-outline__details"><summary class="exp-outline__row">' . $row . '</summary><ul class="exp-outline__group">';
        foreach ( $children as $child )
            $html .= $depth >= $this->maxDepth ? $this->leaf( $child ) : $this->item( $child, $depth + 1 );
        return $html . '</ul></details></li>';
    }

    /**
     * An item whose children load when it opens (javascript/exp-outline.js): until then, and without JavaScript, a
     * link to the outline of the node it leads to.
     *
     * @param string $row
     * @param string $source the address of the fragment: /layout/set/outline/<path>/(fragment)/<name>[/(depth)/<n>]
     * @return string
     */
    public static function lazyItem( $row, $source )
    {
        $page = (string)preg_replace( '#/\(fragment\)/.*$#', '', $source );
        $label = class_exists( 'ezpI18n' ) ? ezpI18n::tr( 'design/admin/pagelayout', 'Content structure' ) : 'Content structure';
        return '<li class="exp-outline__item exp-outline__item--node"><details class="exp-outline__details" data-exp-outline-src="' . self::escape( $source ) . '">'
            . '<summary class="exp-outline__row">' . $row . '</summary><ul class="exp-outline__group"><li class="exp-outline__item"><div class="exp-outline__row">'
            . '<a class="exp-outline__link" href="' . self::escape( $page ) . '">' . self::escape( $label ) . '</a></div></li></ul></details></li>';
    }

    /**
     * A node shown without its children (they are listed beside it already).
     *
     * @param DOMElement $outline
     * @return string
     */
    private function leaf( DOMElement $outline )
    {
        return '<li class="exp-outline__item"><div class="exp-outline__row">' . $this->row( $outline ) . '</div></li>';
    }

    /**
     * @param DOMElement   $outline
     * @param DOMElement[] $list
     */
    private static function descendants( DOMElement $outline, array &$list )
    {
        foreach ( self::outlineChildren( $outline ) as $child )
        {
            $list[] = $child;
            self::descendants( $child, $list );
        }
    }

    /**
     * What a row shows: the text (a link where the node is one) and its date.
     *
     * @param DOMElement $outline
     * @return string
     */
    private function row( DOMElement $outline )
    {
        $text = (string)$outline->getAttribute( 'text' );
        $url = $outline->getAttribute( 'type' ) === 'link' ? self::safeUrl( (string)$outline->getAttribute( 'url' ) ) : '';
        if ( $text === '' )
            $text = $url;
        // what a removed date leaves at the end: " · ", " - ", " | "
        $text = (string)preg_replace( '/[\s\x{00B7}|\x{2013}\x{2014}-]+$/u', '', $text );
        if ( $text === '' )
            $text = $url;
        $html = '';
        if ( $url !== '' )
        {
            $class = 'exp-outline__link';
            if ( strpos( $text, 'Image' ) === 0 && preg_match( '/\.(avif|gif|jpe?g|png|svg|webp)(\?|$)/i', $url ) )
                $class .= ' exp-outline__link--image';
            $html .= '<a class="' . $class . '" href="' . self::escape( $url ) . '">' . self::escape( $text ) . '</a>';
        }
        else
            $html .= '<span class="exp-outline__text">' . self::escape( $text ) . '</span>';

        $image = self::safeUrl( (string)$outline->getAttribute( 'image' ) );
        if ( $image !== '' )
        {
            $label = 'Image: ' . ( $text !== '' ? $text : $image );
            $html .= ' <a class="exp-outline__image" href="' . self::escape( $image ) . '" title="' . self::escape( $label ) . '" aria-label="' . self::escape( $label ) . '"></a>';
        }

        $created = (string)$outline->getAttribute( 'created' );
        $time = $created !== '' ? strtotime( $created ) : false;
        if ( $time !== false && $time > 0 )
            $html .= ' <time class="exp-outline__date" datetime="' . gmdate( 'c', $time ) . '">' . self::escape( date( $this->dateFormat, $time ) ) . '</time>';
        $note = trim( (string)$outline->getAttribute( '_note' ) );
        if ( $note !== '' )
            $html .= ' <span class="exp-outline__note">' . self::escape( $note ) . '</span>';
        return $html;
    }

    /**
     * An address a link may have: http(s), mailto, a path on the site or a fragment. '' for anything else
     * (javascript:, data: ...).
     *
     * @param string $url
     * @return string
     */
    public static function safeUrl( $url )
    {
        $url = trim( $url );
        if ( $url === '' )
            return '';
        if ( preg_match( '#^(https?://|mailto:)#i', $url ) )
            return $url;
        if ( ( $url[0] === '/' && substr( $url, 0, 2 ) !== '//' ) || $url[0] === '#' )
            return $url;
        return '';
    }

    /**
     * @param string $text
     * @return string
     */
    private static function escape( $text )
    {
        return htmlspecialchars( (string)$text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' );
    }
}

?>
