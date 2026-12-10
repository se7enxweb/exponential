<?php
/**
 * File containing the expPageOutline class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * An OPML 2.0 outline of a page's rendered content, as opml.org serves its pages with ?format=opml: the headings of
 * the page become nested outline nodes (an h3 under the h2 before it), paragraphs, list items, table rows and quotes
 * become the nodes under their heading, links become nodes with type="link" and url="...", images nodes with the
 * address of the image, and a node whose content carries a date (<time datetime="...">) gets created="..." in the
 * format of RFC 822. Nothing is cut short: the outline goes as deep as the page.
 *
 *   echo expPageOutline::build( $html, array(
 *       'title' => 'About us', 'url' => 'https://example.com/about',
 *       'date_created' => 1700000000, 'date_modified' => 1710000000, 'owner_name' => 'Example',
 *   ) );
 *
 * The page's HTML is read with DOMDocument (expRenderedHtml) and the OPML is written with DOMDocument, so every
 * text and address is escaped as XML requires; characters XML cannot carry are dropped. The result is always a
 * well-formed document, also for an empty page (a body with no outline).
 *
 * Template operator: page_outline (expPageOutlineOperator). Layout: /layout/set/opml/<path> (settings/layout.ini
 * [opml]). Guide: doc/eng-us/guides/layout-sets.md
 *
 * @package kernel
 */
class expPageOutline
{
    /** The specification the <docs> element points to */
    const DOCS_URL = 'http://opml.org/spec2.opml';

    /** Elements that hold other blocks and give the outline no node of their own */
    private static $blockTags = array(
        'address', 'article', 'aside', 'blockquote', 'caption', 'dd', 'details', 'dialog', 'div', 'dl', 'dt',
        'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hgroup',
        'hr', 'legend', 'li', 'main', 'menu', 'nav', 'ol', 'p', 'pre', 'section', 'summary', 'table', 'tbody', 'td',
        'tfoot', 'th', 'thead', 'tr', 'ul',
        // media are a node of their own wherever they are
        'iframe', 'video', 'audio', 'embed', 'object',
    );

    /** Elements whose inline content is one node */
    private static $itemTags = array( 'p', 'pre', 'dt', 'dd', 'figcaption', 'caption', 'address', 'summary', 'legend' );

    /** Elements never read: they carry no content a reader sees */
    private static $ignoredTags = array( 'script', 'style', 'noscript', 'template', 'head', 'meta', 'link', 'br', 'hr', 'wbr', 'source', 'track', 'param' );

    /** @var expRenderedHtml */
    private $page;

    /** @var DOMDocument the OPML being written */
    private $opml;

    /** @var array<int, array{0: int, 1: DOMElement}> the open headings: level, node */
    private $stack = array();

    /** @var array<string, true> spl_object_hash of nodes already used (a heading that titles a link card) */
    private $used = array();

    /** @var string while reading a link card: its own address, which its content does not repeat as a link node */
    private $linkChildOnly = '';

    /**
     * @param string $html  the rendered content (UTF-8)
     * @param array  $head  title, url (the page's absolute address), date_created and date_modified (Unix time),
     *                      owner_name, owner_email, owner_id, description; created: the date of the page's first
     *                      heading (Unix time, default date_created)
     * @param string[] $stripTags    elements to leave out (with what they contain)
     * @param string[] $stripClasses classes whose elements are left out
     * @return string the OPML document
     */
    public static function build( $html, array $head = array(), array $stripTags = array(), array $stripClasses = array() )
    {
        $builder = new self( $html, isset( $head['url'] ) ? (string)$head['url'] : '', $stripTags, $stripClasses );
        return $builder->toOpml( $head );
    }

    /**
     * @param string   $html
     * @param string   $baseUrl
     * @param string[] $stripTags
     * @param string[] $stripClasses
     */
    private function __construct( $html, $baseUrl, array $stripTags, array $stripClasses )
    {
        $this->page = new expRenderedHtml( $html, $baseUrl );
        $this->page->strip( array_merge( array( 'script', 'style', 'noscript', 'template' ), $stripTags ), $stripClasses );
        $this->opml = new DOMDocument( '1.0', 'UTF-8' );
        $this->opml->formatOutput = true;
    }

    /**
     * @param array $head
     * @return string
     */
    private function toOpml( array $head )
    {
        $opml = $this->opml->createElement( 'opml' );
        $opml->setAttribute( 'version', '2.0' );
        $this->opml->appendChild( $opml );

        $headElement = $this->opml->createElement( 'head' );
        $opml->appendChild( $headElement );
        $this->addHeadField( $headElement, 'title', isset( $head['title'] ) ? $head['title'] : '' );
        if ( !empty( $head['date_created'] ) )
            $this->addHeadField( $headElement, 'dateCreated', self::rfc822( $head['date_created'] ) );
        if ( !empty( $head['date_modified'] ) )
            $this->addHeadField( $headElement, 'dateModified', self::rfc822( $head['date_modified'] ) );
        foreach ( array( 'owner_name' => 'ownerName', 'owner_email' => 'ownerEmail', 'owner_id' => 'ownerId' ) as $key => $name )
        {
            if ( isset( $head[$key] ) && trim( (string)$head[$key] ) !== '' )
                $this->addHeadField( $headElement, $name, $head[$key] );
        }
        $this->addHeadField( $headElement, 'docs', self::DOCS_URL );

        $body = $this->opml->createElement( 'body' );
        $opml->appendChild( $body );
        $this->stack = array( array( 0, $body ) );
        $this->walk( $this->page->root(), null );

        // The page's date on its first heading, where the heading has none of its own
        $created = isset( $head['created'] ) ? $head['created'] : ( isset( $head['date_created'] ) ? $head['date_created'] : 0 );
        if ( $created )
        {
            foreach ( $body->childNodes as $first )
            {
                if ( $first instanceof DOMElement && !$first->hasAttribute( 'created' ) )
                    $first->setAttribute( 'created', self::rfc822( $created ) );
                break;
            }
        }

        $xml = $this->opml->saveXML();
        return $xml === false ? '' : $xml;
    }

    /**
     * A date in the format OPML 2.0 asks for (RFC 822, four digit year): "Thu, 19 Aug 2021 21:13:00 GMT".
     *
     * @param int|string $time Unix time, or a date strtotime() reads
     * @return string '' for a date that cannot be read
     */
    public static function rfc822( $time )
    {
        if ( !is_numeric( $time ) )
            $time = strtotime( (string)$time );
        if ( $time === false || $time === null || (int)$time <= 0 )
            return '';
        return gmdate( 'D, d M Y H:i:s', (int)$time ) . ' GMT';
    }

    /**
     * Reads the children of $node. With $parent null the headings open and close sections (the page's own
     * structure); with a parent, everything is written under it and a heading is one more node.
     *
     * @param DOMNode         $node
     * @param DOMElement|null $parent
     */
    private function walk( DOMNode $node, $parent )
    {
        $run = array();
        foreach ( $node->childNodes as $child )
        {
            if ( $child instanceof DOMText )
            {
                $run[] = $child;
                continue;
            }
            if ( !$child instanceof DOMElement )
                continue;
            $tag = strtolower( $child->nodeName );
            if ( in_array( $tag, self::$ignoredTags, true ) && $tag !== 'br' )
                continue;
            if ( !$this->isBlock( $child ) )
            {
                $run[] = $child;
                continue;
            }
            $this->flush( $run, $parent );
            $run = array();
            $this->block( $child, $parent );
        }
        $this->flush( $run, $parent );
    }

    /**
     * @param DOMElement      $element
     * @param DOMElement|null $parent
     */
    private function block( DOMElement $element, $parent )
    {
        if ( isset( $this->used[spl_object_hash( $element )] ) )
            return;
        $tag = strtolower( $element->nodeName );

        if ( preg_match( '/^h([1-6])$/', $tag, $m ) )
        {
            $node = $this->item( array( $element ), expRenderedHtml::text( $element ) );
            if ( $node === null )
                return;
            if ( $parent !== null )
            {
                $parent->appendChild( $node );
                return;
            }
            $level = (int)$m[1];
            while ( count( $this->stack ) > 1 && $this->stack[count( $this->stack ) - 1][0] >= $level )
                array_pop( $this->stack );
            $this->target( null )->appendChild( $node );
            $this->stack[] = array( $level, $node );
            return;
        }

        if ( in_array( $tag, self::$itemTags, true ) )
        {
            $node = $this->item( array( $element ), expRenderedHtml::text( $element ) );
            if ( $node !== null )
                $this->target( $parent )->appendChild( $node );
            return;
        }

        switch ( $tag )
        {
            case 'li':
                $this->listItem( $element, $parent );
                return;

            case 'table':
                $this->table( $element, $parent );
                return;

            case 'iframe':
            case 'video':
            case 'audio':
            case 'embed':
            case 'object':
                $this->media( $element, $parent );
                return;

            case 'a':
                $this->linkCard( $element, $parent );
                return;

            case 'blockquote':
                // a quotation of one paragraph is one node; a longer one keeps its paragraphs
                if ( !$this->hasBlockChild( $element ) )
                {
                    $node = $this->item( array( $element ), expRenderedHtml::text( $element ) );
                    if ( $node !== null )
                        $this->target( $parent )->appendChild( $node );
                    return;
                }
                $this->walk( $element, $parent );
                return;
        }

        // div, section, article, figure, ul, ol, dl ... : what they contain
        $this->walk( $element, $parent );
    }

    /**
     * A list item: its own text is the node, what it holds in blocks (a nested list ...) goes under it.
     *
     * @param DOMElement      $element
     * @param DOMElement|null $parent
     */
    private function listItem( DOMElement $element, $parent )
    {
        $inline = array();
        $blocks = array();
        foreach ( $element->childNodes as $child )
        {
            if ( $child instanceof DOMElement && $this->isBlock( $child ) )
                $blocks[] = $child;
            elseif ( $child instanceof DOMText || $child instanceof DOMElement )
                $inline[] = $child;
        }
        $node = $this->item( $inline, self::textOf( $inline ) );
        if ( $node === null )
        {
            // nothing of its own: what it holds stands for it
            foreach ( $blocks as $block )
                $this->block( $block, $parent );
            return;
        }
        $this->target( $parent )->appendChild( $node );
        foreach ( $blocks as $block )
            $this->block( $block, $node );
    }

    /**
     * A table: a node with its caption (or "Table"), one node per row with the cells separated by " | ".
     *
     * @param DOMElement      $element
     * @param DOMElement|null $parent
     */
    private function table( DOMElement $element, $parent )
    {
        $caption = '';
        foreach ( $element->getElementsByTagName( 'caption' ) as $captionElement )
        {
            $caption = expRenderedHtml::text( $captionElement );
            break;
        }
        $tableNode = $this->outline( $caption !== '' ? $caption : 'Table' );
        $rows = 0;
        foreach ( $element->getElementsByTagName( 'tr' ) as $row )
        {
            $cells = array();
            $nodes = array();
            foreach ( $row->childNodes as $cell )
            {
                if ( $cell instanceof DOMElement && in_array( strtolower( $cell->nodeName ), array( 'td', 'th' ), true ) )
                {
                    $text = expRenderedHtml::text( $cell );
                    if ( $text !== '' )
                        $cells[] = $text;
                    $nodes[] = $cell;
                }
            }
            $rowNode = $this->item( $nodes, implode( ' | ', $cells ) );
            if ( $rowNode !== null )
            {
                $tableNode->appendChild( $rowNode );
                ++$rows;
            }
        }
        if ( $rows > 0 )
            $this->target( $parent )->appendChild( $tableNode );
    }

    /**
     * An embedded player or frame: a link to what it shows.
     *
     * @param DOMElement      $element
     * @param DOMElement|null $parent
     */
    private function media( DOMElement $element, $parent )
    {
        $src = $element->getAttribute( 'src' );
        if ( $src === '' && $element->hasAttribute( 'data' ) )
            $src = $element->getAttribute( 'data' );
        if ( $src === '' )
        {
            foreach ( $element->getElementsByTagName( 'source' ) as $source )
            {
                $src = $source->getAttribute( 'src' );
                break;
            }
        }
        $url = $this->page->absoluteUrl( $src );
        if ( $url === '' )
            return;
        $title = expRenderedHtml::normalize( $element->getAttribute( 'title' ) );
        if ( $title === '' )
            $title = expRenderedHtml::normalize( $element->getAttribute( 'aria-label' ) );
        $kind = strtolower( $element->nodeName ) === 'audio' ? 'Audio' : ( strtolower( $element->nodeName ) === 'video' ? 'Video' : 'Embedded' );
        $this->target( $parent )->appendChild( $this->outline( $title !== '' ? $kind . ': ' . $title : $kind . ': ' . $url, $url ) );
    }

    /**
     * A link around blocks (a card: image, heading, summary): one link node titled by its heading, the rest under it.
     *
     * @param DOMElement      $element
     * @param DOMElement|null $parent
     */
    private function linkCard( DOMElement $element, $parent )
    {
        $url = $this->page->absoluteUrl( $element->getAttribute( 'href' ) );
        $title = '';
        foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $headingTag )
        {
            foreach ( $element->getElementsByTagName( $headingTag ) as $heading )
            {
                $title = expRenderedHtml::text( $heading );
                if ( $title !== '' )
                {
                    $this->used[spl_object_hash( $heading )] = true;
                    break 2;
                }
            }
        }
        if ( $title === '' )
            $title = expRenderedHtml::normalize( $element->getAttribute( 'title' ) );
        if ( $title === '' )
            $title = expRenderedHtml::normalize( $element->getAttribute( 'aria-label' ) );
        if ( $title === '' )
            $title = expRenderedHtml::text( $element );
        if ( $title === '' && $url === '' )
        {
            $this->walk( $element, $parent );
            return;
        }
        $node = $this->outline( $title !== '' ? $title : $url, $url );
        $this->setCreated( $node, array( $element ) );
        $this->target( $parent )->appendChild( $node );
        $this->linkChildOnly = $url;
        $this->walk( $element, $node );
        $this->linkChildOnly = '';
    }

    /**
     * Inline content between blocks: one node, as a paragraph.
     *
     * @param DOMNode[]       $run
     * @param DOMElement|null $parent
     */
    private function flush( array $run, $parent )
    {
        if ( !$run )
            return;
        $node = $this->item( $run, self::textOf( $run ) );
        if ( $node !== null )
            $this->target( $parent )->appendChild( $node );
    }

    /**
     * One node for some content: its text, and under it a node for each link and each image it contains. A node that
     * is nothing but a link is the link itself; a node with no text but an image is the image.
     *
     * @param DOMNode[] $nodes
     * @param string    $text
     * @return DOMElement|null null when there is nothing to show
     */
    private function item( array $nodes, $text )
    {
        $links = array();
        $images = array();
        foreach ( $nodes as $node )
            $this->collect( $node, $links, $images );

        if ( $text === '' )
        {
            if ( count( $images ) === 1 && count( $links ) <= 1 )
            {
                $image = $images[0];
                if ( $links && $links[0]['url'] !== '' )
                {
                    // an image that links somewhere: the link, titled by the image
                    $node = $this->outline( $image['alt'] !== '' ? $image['alt'] : 'Image', $links[0]['url'] );
                    $node->appendChild( $this->imageNode( $image ) );
                    return $node;
                }
                return $this->imageNode( $image );
            }
            if ( !$images && count( $links ) === 1 && $links[0]['url'] !== '' )
                return $this->outline( $links[0]['url'], $links[0]['url'] );
            if ( !$images && !$links )
                return null;
            $text = 'Images';
        }

        // The whole node is one link
        if ( count( $links ) === 1 && $links[0]['text'] === $text && $links[0]['url'] !== '' )
        {
            $node = $this->outline( $text, $links[0]['url'] );
            foreach ( $images as $image )
                $node->appendChild( $this->imageNode( $image ) );
            $this->setCreated( $node, $nodes );
            return $node;
        }

        $node = $this->outline( $text );
        $this->setCreated( $node, $nodes );
        $seen = array();
        foreach ( $links as $link )
        {
            if ( $link['url'] === '' || $link['url'] === $this->linkChildOnly || isset( $seen[$link['url'] . "\n" . $link['text']] ) )
                continue;
            $seen[$link['url'] . "\n" . $link['text']] = true;
            $node->appendChild( $this->outline( $link['text'] !== '' ? $link['text'] : $link['url'], $link['url'] ) );
        }
        foreach ( $images as $image )
            $node->appendChild( $this->imageNode( $image ) );
        return $node;
    }

    /**
     * The links and images in some content, in the order of the page.
     *
     * @param DOMNode $node
     * @param array   $links
     * @param array   $images
     */
    private function collect( DOMNode $node, array &$links, array &$images )
    {
        if ( !$node instanceof DOMElement )
            return;
        $tag = strtolower( $node->nodeName );
        if ( $tag === 'a' && $node->hasAttribute( 'href' ) )
        {
            $href = trim( $node->getAttribute( 'href' ) );
            $text = expRenderedHtml::text( $node );
            if ( $text === '' )
            {
                foreach ( $node->getElementsByTagName( 'img' ) as $image )
                {
                    $text = expRenderedHtml::normalize( $image->getAttribute( 'alt' ) );
                    break;
                }
            }
            if ( $text === '' )
                $text = expRenderedHtml::normalize( $node->getAttribute( 'title' ) );
            if ( $text === '' )
                $text = expRenderedHtml::normalize( $node->getAttribute( 'aria-label' ) );
            $links[] = array( 'url' => $href === '' ? '' : $this->page->absoluteUrl( $href ), 'text' => $text );
        }
        elseif ( $tag === 'img' )
        {
            $src = $node->getAttribute( 'src' );
            if ( ( $src === '' || strpos( $src, 'data:' ) === 0 ) && $node->hasAttribute( 'data-src' ) )
                $src = $node->getAttribute( 'data-src' );
            $url = $this->page->absoluteUrl( $src );
            if ( $url !== '' )
                $images[] = array( 'url' => $url, 'alt' => expRenderedHtml::normalize( $node->getAttribute( 'alt' ) ) );
            return;
        }
        foreach ( $node->childNodes as $child )
            $this->collect( $child, $links, $images );
    }

    /**
     * @param array{url: string, alt: string} $image
     * @return DOMElement
     */
    private function imageNode( array $image )
    {
        return $this->outline( $image['alt'] !== '' ? 'Image: ' . $image['alt'] : 'Image', $image['url'] );
    }

    /**
     * The first date in some content (<time datetime="...">, or a <time> whose text is a date) as created="...".
     *
     * @param DOMElement $outline
     * @param DOMNode[]  $nodes
     */
    private function setCreated( DOMElement $outline, array $nodes )
    {
        foreach ( $nodes as $node )
        {
            if ( !$node instanceof DOMElement )
                continue;
            $times = strtolower( $node->nodeName ) === 'time' ? array( $node ) : iterator_to_array( $node->getElementsByTagName( 'time' ) );
            foreach ( $times as $time )
            {
                $value = $time->hasAttribute( 'datetime' ) ? $time->getAttribute( 'datetime' ) : expRenderedHtml::text( $time );
                $date = self::rfc822( $value );
                if ( $date !== '' )
                {
                    $outline->setAttribute( 'created', $date );
                    return;
                }
            }
        }
    }

    /**
     * @param string $text
     * @param string $url a link: type="link" url="..."
     * @return DOMElement
     */
    private function outline( $text, $url = '' )
    {
        $node = $this->opml->createElement( 'outline' );
        $node->setAttribute( 'text', expRenderedHtml::cleanUtf8( $text ) );
        if ( $url !== '' )
        {
            $node->setAttribute( 'type', 'link' );
            $node->setAttribute( 'url', expRenderedHtml::cleanUtf8( $url ) );
        }
        return $node;
    }

    /**
     * Where a node goes: under $parent, else under the heading open now.
     *
     * @param DOMElement|null $parent
     * @return DOMElement
     */
    private function target( $parent )
    {
        return $parent !== null ? $parent : $this->stack[count( $this->stack ) - 1][1];
    }

    /**
     * @param DOMElement $head
     * @param string     $name
     * @param string     $value
     */
    private function addHeadField( DOMElement $head, $name, $value )
    {
        $element = $this->opml->createElement( $name );
        $element->appendChild( $this->opml->createTextNode( expRenderedHtml::cleanUtf8( expRenderedHtml::normalize( (string)$value ) ) ) );
        $head->appendChild( $element );
    }

    /**
     * Whether an element is read as a block: a block element, or an inline one around a block (a link card).
     *
     * @param DOMElement $element
     * @return bool
     */
    private function isBlock( DOMElement $element )
    {
        if ( in_array( strtolower( $element->nodeName ), self::$blockTags, true ) )
            return true;
        return $this->hasBlockChild( $element, true );
    }

    /**
     * @param DOMElement $element
     * @param bool       $deep look at every descendant, not only the children
     * @return bool
     */
    private function hasBlockChild( DOMElement $element, $deep = false )
    {
        foreach ( $element->childNodes as $child )
        {
            if ( !$child instanceof DOMElement )
                continue;
            if ( in_array( strtolower( $child->nodeName ), self::$blockTags, true ) )
                return true;
            if ( $deep && $this->hasBlockChild( $child, true ) )
                return true;
        }
        return false;
    }

    /**
     * @param DOMNode[] $nodes
     * @return string
     */
    private static function textOf( array $nodes )
    {
        $text = '';
        foreach ( $nodes as $node )
            $text .= ' ' . $node->textContent;
        return expRenderedHtml::normalize( $text );
    }
}

?>
