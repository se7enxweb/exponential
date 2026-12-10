<?php
/**
 * File containing the expPrintLinkNotes class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The content of a page made ready for paper: what a printed page cannot use is taken out (scripts, forms, players,
 * menus, whatever the layout's StripElements[] and StripClasses[] name), every link gets a number after it, and the
 * numbered addresses are returned as a list for the end of the page, as footnotes are.
 *
 *   $notes = expPrintLinkNotes::build( $html, 'https://example.com/about', array( 'script', 'form' ), array( 'ad' ) );
 *   $notes['html']  // the content, each link followed by <sup class="exp-print-ref">[1]</sup>
 *   $notes['links'] // array( array( 'number' => 1, 'url' => 'https://...', 'text' => 'the link text' ), ... )
 *
 * The same address linked twice keeps its first number. Links inside the page (#section) and links no reader can
 * follow (javascript:) get no number. Images are made to load at once (loading="lazy" is taken off), as a printer
 * does not scroll.
 *
 * Template operator: print_link_notes (expPageOutlineOperator). Guide: doc/eng-us/guides/layout-sets.md
 *
 * @package kernel
 */
class expPrintLinkNotes
{
    /** The class of the number after a link */
    const REF_CLASS = 'exp-print-ref';

    /**
     * @param string   $html       the rendered content (UTF-8)
     * @param string   $baseUrl    the absolute address of the page
     * @param string[] $stripTags  elements to take out
     * @param string[] $stripClasses classes whose elements are taken out
     * @return array{html: string, links: array<int, array{number: int, url: string, text: string}>}
     */
    public static function build( $html, $baseUrl, array $stripTags = array(), array $stripClasses = array() )
    {
        $page = new expRenderedHtml( $html, $baseUrl );
        $page->strip( $stripTags, $stripClasses );
        $document = $page->document();
        $root = $page->root();

        $numbers = array();
        $links = array();
        $anchors = array();
        foreach ( $root->getElementsByTagName( 'a' ) as $anchor )
            $anchors[] = $anchor;

        foreach ( $anchors as $anchor )
        {
            /** @var DOMElement $anchor */
            $href = trim( $anchor->getAttribute( 'href' ) );
            if ( $href === '' || $href[0] === '#' )
                continue;
            $url = $page->absoluteUrl( $href );
            if ( $url === '' )
                continue;
            if ( !isset( $numbers[$url] ) )
            {
                $numbers[$url] = count( $links ) + 1;
                $text = expRenderedHtml::text( $anchor );
                if ( $text === '' )
                {
                    // An image link: its alternative text, else its title
                    foreach ( $anchor->getElementsByTagName( 'img' ) as $image )
                    {
                        $text = expRenderedHtml::normalize( $image->getAttribute( 'alt' ) );
                        break;
                    }
                    if ( $text === '' )
                        $text = expRenderedHtml::normalize( $anchor->getAttribute( 'title' ) );
                }
                $links[] = array( 'number' => $numbers[$url], 'url' => $url, 'text' => $text );
            }
            $anchor->setAttribute( 'href', $url );
            $ref = $document->createElement( 'sup' );
            $ref->setAttribute( 'class', self::REF_CLASS );
            $ref->appendChild( $document->createTextNode( '[' . $numbers[$url] . ']' ) );
            if ( $anchor->nextSibling !== null )
                $anchor->parentNode->insertBefore( $ref, $anchor->nextSibling );
            else
                $anchor->parentNode->appendChild( $ref );
        }

        foreach ( $root->getElementsByTagName( 'img' ) as $image )
        {
            /** @var DOMElement $image */
            if ( strtolower( $image->getAttribute( 'loading' ) ) === 'lazy' )
                $image->removeAttribute( 'loading' );
            $src = $image->getAttribute( 'src' );
            if ( $src !== '' )
            {
                $absolute = $page->absoluteUrl( $src );
                if ( $absolute !== '' )
                    $image->setAttribute( 'src', $absolute );
            }
        }

        return array( 'html' => $page->html(), 'links' => $links );
    }
}

?>
