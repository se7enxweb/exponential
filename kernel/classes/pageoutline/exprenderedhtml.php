<?php
/**
 * File containing the expRenderedHtml class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The rendered HTML of a page's content (the content view's output, $module_result.content in a pagelayout), loaded
 * into a DOM so that the print layout and the outline layout can work on it safely: elements a layout does not want
 * are taken out, addresses are made absolute, text is read as a reader sees it.
 *
 * It never runs a script and never fetches anything: libxml reads the markup with network access off and with its
 * own error messages kept to itself (a template's HTML5 elements are unknown to libxml's HTML 4 parser, which is
 * harmless here).
 *
 * Guide: doc/eng-us/guides/layout-sets.md
 *
 * @package kernel
 */
class expRenderedHtml
{
    /** The id of the wrapper element the fragment is loaded into */
    const ROOT_ID = 'exp-rendered-html-root';

    /** @var DOMDocument */
    private $document;

    /** @var DOMElement */
    private $root;

    /** @var string The address relative links are resolved against */
    private $baseUrl;

    /**
     * @param string $html    an HTML fragment in UTF-8
     * @param string $baseUrl the absolute address of the page (relative links and image sources resolve against it)
     */
    public function __construct( $html, $baseUrl = '' )
    {
        $this->baseUrl = (string)$baseUrl;
        $this->document = new DOMDocument( '1.0', 'UTF-8' );
        $previous = libxml_use_internal_errors( true );
        $markup = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>'
                . '<body><div id="' . self::ROOT_ID . '">' . self::cleanUtf8( (string)$html ) . '</div></body></html>';
        $this->document->loadHTML( $markup, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        $root = $this->document->getElementById( self::ROOT_ID );
        if ( !$root instanceof DOMElement )
        {
            // The parser lost the wrapper (it cannot, short of a libxml fault): start from an empty one
            $root = $this->document->createElement( 'div' );
            $this->document->appendChild( $root );
        }
        $this->root = $root;
    }

    /**
     * @return DOMDocument
     */
    public function document()
    {
        return $this->document;
    }

    /**
     * The element whose children are the fragment.
     *
     * @return DOMElement
     */
    public function root()
    {
        return $this->root;
    }

    /**
     * @return string
     */
    public function baseUrl()
    {
        return $this->baseUrl;
    }

    /**
     * Turns every element with data-exp-print-href="<address>" into a plain link to that address, with the text of
     * data-exp-print-text (else its aria-label, else its own text). A template marks a player button, a still that
     * plays a video, a "listen" control this way, so that paper and outlines get the address of what it plays
     * instead of a button nobody can press:
     *
     *   <button class="play" data-exp-print-href="https://www.youtube.com/watch?v=..." data-exp-print-text="Song">
     *
     * The link has the class exp-print-link. Called by strip() first, so a marked button survives the stripping of
     * buttons.
     *
     * @return int the number of elements turned into links
     */
    public function convertPrintLinks()
    {
        $marked = array();
        foreach ( $this->root->getElementsByTagName( '*' ) as $element )
        {
            if ( $element->hasAttribute( 'data-exp-print-href' ) )
                $marked[] = $element;
        }
        $count = 0;
        foreach ( $marked as $element )
        {
            /** @var DOMElement $element */
            if ( $element->parentNode === null || !self::isInside( $element, $this->root ) )
                continue;
            $url = $this->absoluteUrl( $element->getAttribute( 'data-exp-print-href' ) );
            $text = self::normalize( $element->getAttribute( 'data-exp-print-text' ) );
            if ( $text === '' )
                $text = self::normalize( $element->getAttribute( 'aria-label' ) );
            if ( $text === '' )
                $text = self::text( $element );
            if ( $url === '' )
            {
                $element->parentNode->removeChild( $element );
                continue;
            }
            $link = $this->document->createElement( 'a' );
            $link->setAttribute( 'href', $url );
            $link->setAttribute( 'class', 'exp-print-link' );
            $link->appendChild( $this->document->createTextNode( $text !== '' ? $text : $url ) );
            $element->parentNode->replaceChild( $link, $element );
            ++$count;
        }
        return $count;
    }

    /**
     * Takes out every element named in $tagNames, every element with one of $classNames, and every element that is
     * hidden (the attribute hidden, aria-hidden="true"), with all it contains.
     *
     * @param string[] $tagNames   lower case element names (script, form, nav ...)
     * @param string[] $classNames class names (an element with any of them is taken out)
     * @return int the number of elements taken out
     */
    public function strip( array $tagNames, array $classNames = array() )
    {
        $this->convertPrintLinks();
        $tagNames = array_flip( array_map( 'strtolower', array_filter( array_map( 'trim', $tagNames ), 'strlen' ) ) );
        $classNames = array_flip( array_filter( array_map( 'trim', $classNames ), 'strlen' ) );
        $remove = array();
        foreach ( $this->root->getElementsByTagName( '*' ) as $element )
        {
            if ( self::shouldStrip( $element, $tagNames, $classNames ) )
                $remove[] = $element;
        }
        $count = 0;
        foreach ( $remove as $element )
        {
            // An element inside one already taken out has no parent in the document any more
            if ( $element->parentNode !== null && self::isInside( $element, $this->root ) )
            {
                $element->parentNode->removeChild( $element );
                ++$count;
            }
        }
        return $count;
    }

    /**
     * The HTML of the fragment as it is now.
     *
     * @return string
     */
    public function html()
    {
        $html = '';
        foreach ( $this->root->childNodes as $child )
            $html .= $this->document->saveHTML( $child );
        return $html;
    }

    /**
     * An address as an absolute one: resolved against the page's address, '' for an address no reader can follow
     * (javascript:, data:, empty).
     *
     * @param string $url
     * @return string
     */
    public function absoluteUrl( $url )
    {
        return self::resolveUrl( $url, $this->baseUrl );
    }

    /**
     * @param string $url
     * @param string $base an absolute address
     * @return string
     */
    public static function resolveUrl( $url, $base )
    {
        $url = trim( html_entity_decode( (string)$url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
        if ( $url === '' )
            return '';
        if ( preg_match( '#^([a-z][a-z0-9+.-]*):#i', $url, $m ) )
        {
            $scheme = strtolower( $m[1] );
            return in_array( $scheme, array( 'javascript', 'data', 'vbscript', 'blob' ), true ) ? '' : $url;
        }
        $parts = parse_url( (string)$base );
        if ( !is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) )
            return $url;
        $origin = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
        if ( substr( $url, 0, 2 ) === '//' )
            return $parts['scheme'] . ':' . $url;
        if ( $url[0] === '/' )
            return $origin . self::removeDotSegments( $url );
        $basePath = isset( $parts['path'] ) ? $parts['path'] : '/';
        if ( $url[0] === '#' )
            return $origin . $basePath . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' ) . $url;
        if ( $url[0] === '?' )
            return $origin . $basePath . $url;
        $directory = substr( $basePath, 0, (int)strrpos( $basePath, '/' ) + 1 );
        return $origin . self::removeDotSegments( ( $directory === '' ? '/' : $directory ) . $url );
    }

    /**
     * The text of a node as a reader sees it: white space collapsed, trimmed.
     *
     * @param DOMNode $node
     * @return string
     */
    public static function text( DOMNode $node )
    {
        return self::normalize( $node->textContent );
    }

    /**
     * @param string $text
     * @return string
     */
    public static function normalize( $text )
    {
        $text = str_replace( "\xC2\xA0", ' ', (string)$text );
        return trim( (string)preg_replace( '/\s+/u', ' ', $text ) );
    }

    /**
     * A string with what XML 1.0 cannot carry taken out: invalid UTF-8 and control characters other than tab and
     * line breaks.
     *
     * @param string $text
     * @return string
     */
    public static function cleanUtf8( $text )
    {
        $text = (string)$text;
        if ( !preg_match( '//u', $text ) )
        {
            $text = function_exists( 'mb_convert_encoding' )
                ? (string)mb_convert_encoding( $text, 'UTF-8', 'UTF-8' )
                : (string)iconv( 'UTF-8', 'UTF-8//IGNORE', $text );
        }
        return (string)preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text );
    }

    /**
     * @param DOMElement $element
     * @param array $tagNames   names as keys
     * @param array $classNames names as keys
     * @return bool
     */
    private static function shouldStrip( DOMElement $element, array $tagNames, array $classNames )
    {
        if ( isset( $tagNames[strtolower( $element->nodeName )] ) )
            return true;
        if ( $element->hasAttribute( 'hidden' ) )
            return true;
        if ( strtolower( trim( $element->getAttribute( 'aria-hidden' ) ) ) === 'true' )
            return true;
        if ( $classNames && $element->hasAttribute( 'class' ) )
        {
            foreach ( preg_split( '/\s+/', $element->getAttribute( 'class' ), -1, PREG_SPLIT_NO_EMPTY ) as $class )
            {
                if ( isset( $classNames[$class] ) )
                    return true;
            }
        }
        return false;
    }

    /**
     * @param DOMNode $node
     * @param DOMNode $ancestor
     * @return bool
     */
    private static function isInside( DOMNode $node, DOMNode $ancestor )
    {
        for ( $parent = $node->parentNode; $parent !== null; $parent = $parent->parentNode )
        {
            if ( $parent->isSameNode( $ancestor ) )
                return true;
        }
        return false;
    }

    /**
     * @param string $path a path with its query and fragment
     * @return string
     */
    private static function removeDotSegments( $path )
    {
        $suffix = '';
        if ( preg_match( '/[?#]/', $path, $m, PREG_OFFSET_CAPTURE ) )
        {
            $suffix = substr( $path, $m[0][1] );
            $path = substr( $path, 0, $m[0][1] );
        }
        if ( strpos( $path, '.' ) === false )
            return $path . $suffix;
        $out = array();
        foreach ( explode( '/', $path ) as $segment )
        {
            if ( $segment === '..' )
            {
                if ( count( $out ) > 1 )
                    array_pop( $out );
            }
            elseif ( $segment !== '.' )
            {
                $out[] = $segment;
            }
        }
        $result = implode( '/', $out );
        if ( substr( $path, -2 ) === '/.' || substr( $path, -3 ) === '/..' )
            $result .= '/';
        return ( $result === '' || $result[0] !== '/' ? '/' . $result : $result ) . $suffix;
    }
}

?>
