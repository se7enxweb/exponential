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

    /** @var string the page's absolute address, for the links to its sections (page#anchor) */
    private $baseUrl = '';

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
        // Page anchors (site.ini [PageAnchorSettings]): the ids the page gets, so a section's node links to page#anchor
        if ( class_exists( 'expPageAnchors' ) && eZINI::instance()->hasVariable( 'PageAnchorSettings', 'PageAnchors' )
            && eZINI::instance()->variable( 'PageAnchorSettings', 'PageAnchors' ) === 'enabled' )
        {
            $options = expPageAnchors::optionsFromIni( eZINI::instance() );
            $options['toc'] = false;
            $options['fragment'] = true;
            $html = expPageAnchors::process( $html, $options );
        }
        $this->baseUrl = $baseUrl;
        $this->page = new expRenderedHtml( $html, $baseUrl );
        $this->page->strip( array_merge( array( 'script', 'style', 'noscript', 'template' ), $stripTags ), $stripClasses );
        $this->readAnchors( $this->page->root() );
        self::prepare( $this->page->root() );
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
        self::tidy( $body );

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
            // a section of the page: its node links to it (page#anchor), unless the heading is a link itself
            $anchor = $element->getAttribute( 'data-exp-outline-anchor' );
            if ( $anchor !== '' && $this->baseUrl !== '' && !$node->hasAttribute( 'url' ) )
            {
                $node->setAttribute( 'type', 'link' );
                $node->setAttribute( 'url', expRenderedHtml::cleanUtf8( preg_replace( '/#.*$/', '', $this->baseUrl ) . '#' . $anchor ) );
            }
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
        return $this->outline( $image['alt'] !== '' ? 'Image: ' . $image['alt'] : self::imageLabel( $image['url'] ), $image['url'] );
    }

    /**
     * The rendered content made ready for an outline, the same for the OPML layout and the outline a reader browses
     * (expPageOutlineTree): decorative images (alt="", role="presentation" or "none", aria-hidden="true") are taken
     * out; a <time datetime="..."> loses its text, as the outline gives the date beside the item (created="...");
     * and in every section, article, aside and header that has a heading of its own, the heading moves to the front,
     * so what stands before it in the markup (a kicker, a show name, a date) is read as part of it instead of as loose
     * items above it.
     *
     * @param string $html the rendered content (UTF-8)
     * @return string HTML
     */
    public static function prepareHtml( $html )
    {
        $html = (string)$html;
        if ( trim( $html ) === '' )
            return $html;
        $page = new expRenderedHtml( $html );
        self::prepare( $page->root() );
        return $page->html();
    }

    /**
     * prepareHtml() on a loaded fragment.
     *
     * @param DOMElement $root
     */
    public static function prepare( DOMElement $root )
    {
        $xpath = new DOMXPath( $root->ownerDocument );

        $decorative = array();
        foreach ( $xpath->query( './/img', $root ) as $image )
        {
            /** @var DOMElement $image */
            $role = strtolower( trim( $image->getAttribute( 'role' ) ) );
            if ( ( $image->hasAttribute( 'alt' ) && trim( $image->getAttribute( 'alt' ) ) === '' )
                 || $role === 'presentation' || $role === 'none'
                 || strtolower( trim( $image->getAttribute( 'aria-hidden' ) ) ) === 'true' )
                $decorative[] = $image;
        }
        foreach ( $decorative as $image )
        {
            if ( $image->parentNode !== null )
                $image->parentNode->removeChild( $image );
        }

        foreach ( $xpath->query( './/time[@datetime]', $root ) as $time )
        {
            /** @var DOMElement $time */
            if ( self::rfc822( $time->getAttribute( 'datetime' ) ) !== '' )
            {
                while ( $time->firstChild )
                    $time->removeChild( $time->firstChild );
            }
        }

        $sectioning = array( 'section', 'article', 'aside', 'header' );
        foreach ( $xpath->query( './/section|.//article|.//aside|.//header', $root ) as $section )
        {
            /** @var DOMElement $section */
            $heading = $xpath->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $section )->item( 0 );
            if ( !$heading instanceof DOMElement || ( $heading->parentNode === $section && $section->firstChild === $heading ) )
                continue;
            // only a heading of this section, not of a section inside it
            $owner = $heading->parentNode;
            while ( $owner !== null && $owner !== $section && !in_array( strtolower( $owner->nodeName ), $sectioning, true ) )
                $owner = $owner->parentNode;
            if ( $owner !== $section )
                continue;
            $section->insertBefore( $heading->parentNode->removeChild( $heading ), $section->firstChild );
        }
    }

    /**
     * The outline without what says nothing, the same for OPML and the outline a reader browses: a node with no text,
     * no address and no children; a link whose text is only its address or "Image" when the node it is under or a node
     * beside it links to the same address with words; a node that repeats the text and address of a node beside it.
     * A node "Image" is named after the image's file name.
     *
     * @param DOMElement $parent the <body> or an <outline>
     */
    public static function tidy( DOMElement $parent )
    {
        $children = array();
        foreach ( $parent->childNodes as $child )
        {
            if ( $child instanceof DOMElement && $child->nodeName === 'outline' )
                $children[] = $child;
        }
        $parentUrl = $parent->getAttribute( 'type' ) === 'link' ? (string)$parent->getAttribute( 'url' ) : '';
        $named = $parentUrl !== '' ? array( $parentUrl => true ) : array();
        foreach ( $children as $node )
        {
            $url = $node->getAttribute( 'type' ) === 'link' ? (string)$node->getAttribute( 'url' ) : '';
            if ( $url !== '' && !self::isBare( $node ) )
                $named[$url] = true;
        }
        $seen = array();
        foreach ( $children as $node )
        {
            self::tidy( $node );
            $hasChildren = false;
            foreach ( $node->childNodes as $grandchild )
            {
                if ( $grandchild instanceof DOMElement && $grandchild->nodeName === 'outline' )
                {
                    $hasChildren = true;
                    break;
                }
            }
            $text = trim( (string)$node->getAttribute( 'text' ) );
            $url = $node->getAttribute( 'type' ) === 'link' ? (string)$node->getAttribute( 'url' ) : '';
            $key = $text . "\n" . $url;
            $drop = !$hasChildren && ( ( $text === '' && $url === '' )
                                       || ( $url !== '' && self::isBare( $node ) && isset( $named[$url] ) )
                                       || isset( $seen[$key] ) );
            if ( $drop )
            {
                $parent->removeChild( $node );
                continue;
            }
            $seen[$key] = true;
            if ( ( $text === 'Image' || $text === 'Images' ) && $url !== '' )
                $node->setAttribute( 'text', self::imageLabel( $url ) );
        }
    }

    /**
     * Whether a link node has no words of its own: its text is empty, its address, or only "Image"/"Images".
     *
     * @param DOMElement $node
     * @return bool
     */
    public static function isBare( DOMElement $node )
    {
        $text = trim( (string)$node->getAttribute( 'text' ) );
        return $text === '' || $text === trim( (string)$node->getAttribute( 'url' ) ) || $text === 'Image' || $text === 'Images';
    }

    /**
     * The label of an image without alternative text: "Image: " and its file name in words ("Image: Band on stage"
     * for band_on-stage.jpg), or "Image" when the name says nothing (a hash, YouTube's hqdefault).
     *
     * @param string $url
     * @return string
     */
    public static function imageLabel( $url )
    {
        $name = urldecode( (string)pathinfo( (string)parse_url( (string)$url, PHP_URL_PATH ), PATHINFO_FILENAME ) );
        if ( $name === '' || preg_match( '/^(hq|mq|sd|maxres)?default$|^[0-9a-f]{16,}$/i', $name ) )
            return 'Image';
        $words = trim( (string)preg_replace( '/[-_.]+/', ' ', $name ) );
        if ( $words === '' )
            return 'Image';
        $first = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $words, 0, 1 ) ) . mb_substr( $words, 1 ) : ucfirst( $words );
        return 'Image: ' . $first;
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
     * The anchors of the page's sections: the "#" link of a heading (page anchors, or a template's own .home-anchor)
     * names the section's anchor, else the heading's id does. The "#" links themselves are taken out, so they do
     * not become nodes of their own.
     *
     * @param DOMElement $root
     */
    private function readAnchors( DOMElement $root )
    {
        $remove = array();
        foreach ( $root->getElementsByTagName( 'a' ) as $link )
        {
            $classes = ' ' . strtolower( (string)$link->getAttribute( 'class' ) ) . ' ';
            if ( strpos( $classes, ' exp-anchor ' ) === false && strpos( $classes, ' home-anchor ' ) === false )
                continue;
            $href = (string)$link->getAttribute( 'href' );
            for ( $heading = $link->parentNode; $heading instanceof DOMElement; $heading = $heading->parentNode )
            {
                if ( preg_match( '/^h[1-6]$/i', $heading->nodeName ) )
                {
                    if ( strlen( $href ) > 1 && $href[0] === '#' )
                        $heading->setAttribute( 'data-exp-outline-anchor', rawurldecode( substr( $href, 1 ) ) );
                    break;
                }
            }
            $remove[] = $link;
        }
        foreach ( $remove as $link )
            $link->parentNode->removeChild( $link );
        foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $tag )
        {
            foreach ( $root->getElementsByTagName( $tag ) as $heading )
            {
                if ( $heading->getAttribute( 'data-exp-outline-anchor' ) === '' && $heading->getAttribute( 'id' ) !== '' )
                    $heading->setAttribute( 'data-exp-outline-anchor', $heading->getAttribute( 'id' ) );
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
