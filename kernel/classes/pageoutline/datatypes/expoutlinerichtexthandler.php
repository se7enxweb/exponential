<?php
/**
 * File containing the expOutlineRichTextHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Rich text (ezxmltext, and the DocBook of ezrichtext): its structure as an outline under a node named after the
 * attribute. A section's heading is the parent of what follows it in the section (a heading in a section inside it
 * one level deeper); a paragraph is a text item with its links under it (a paragraph that is one link is the link);
 * a list item is an item, a list inside it goes under it; a table is a node "Table" with a row per item ("a | b");
 * an embedded image is an image item (its address in the alias the embed asks for, else reference), any other
 * embedded object a link to its page. Links go to their address (a link to a node or object to its page). Objects and
 * nodes the current user may not read are left out.
 *
 * The stored XML is read as it is (no templates are rendered), so the outline is the content, not a design's view of it.
 *
 * @package kernel
 */
class expOutlineRichTextHandler extends expOutlineDatatypeHandler
{
    /** Elements that are blocks inside a paragraph */
    private static $blocks = array( 'ul', 'ol', 'itemizedlist', 'orderedlist', 'table', 'informaltable', 'embed', 'ezembed', 'literal', 'programlisting', 'section', 'header', 'title', 'blockquote' );

    /** @var expNodeContentOutline */
    private $outline;

    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $xml = trim( (string)$attribute->attribute( 'data_text' ) );
        if ( $xml === '' )
            return null;
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors( true );
        $loaded = $document->loadXML( $xml, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( !$loaded || !$document->documentElement )
            return null;

        $this->outline = $outline;
        $node = $outline->element( $outline->name( $attribute ) );
        $this->container( $document->documentElement, $node );
        $this->outline = null;
        if ( !self::outlineChildren( $node ) )
            return null;
        // a text of one paragraph without links: "Name: text"
        $children = self::outlineChildren( $node );
        if ( count( $children ) === 1 && !self::outlineChildren( $children[0] ) && !$children[0]->hasAttribute( 'url' ) )
            return $outline->valueItem( $attribute, $children[0]->getAttribute( 'text' ) );
        return $node;
    }

    /**
     * The blocks of a section (or of the document): a heading first makes the node the rest goes under.
     *
     * @param DOMElement $element
     * @param DOMElement $parent
     */
    private function container( DOMElement $element, DOMElement $parent )
    {
        $target = $parent;
        $first = true;
        foreach ( $element->childNodes as $child )
        {
            if ( $child instanceof DOMText )
            {
                $text = expNodeContentOutline::normalize( $child->nodeValue );
                if ( $text !== '' )
                    $target->appendChild( $this->outline->element( $text ) );
                continue;
            }
            if ( !$child instanceof DOMElement )
                continue;
            $name = $child->localName;
            if ( ( $name === 'header' || $name === 'title' ) && $first && $element->localName === 'section' )
            {
                $heading = $this->inlineItem( array( $child ) );
                if ( $heading !== null )
                {
                    $parent->appendChild( $heading );
                    $target = $heading;
                }
                $first = false;
                continue;
            }
            $first = false;
            $this->block( $child, $target );
        }
    }

    /**
     * @param DOMElement $element
     * @param DOMElement $parent
     */
    private function block( DOMElement $element, DOMElement $parent )
    {
        switch ( $element->localName )
        {
            case 'section':
                $this->container( $element, $parent );
                return;
            case 'header':
            case 'title':
                $this->append( $parent, $this->inlineItem( array( $element ) ) );
                return;
            case 'paragraph':
            case 'para':
            case 'blockquote':
            case 'custom':
            case 'line':
                $this->mixed( $element, $parent );
                return;
            case 'ul':
            case 'ol':
            case 'itemizedlist':
            case 'orderedlist':
                foreach ( $element->childNodes as $child )
                {
                    if ( $child instanceof DOMElement && ( $child->localName === 'li' || $child->localName === 'listitem' ) )
                        $this->listItem( $child, $parent );
                }
                return;
            case 'li':
            case 'listitem':
                $this->listItem( $element, $parent );
                return;
            case 'table':
            case 'informaltable':
                $this->table( $element, $parent );
                return;
            case 'embed':
            case 'ezembed':
            case 'embed-inline':
            case 'ezembedinline':
                $this->append( $parent, $this->embed( $element ) );
                return;
            case 'literal':
            case 'programlisting':
                $text = expNodeContentOutline::normalize( $element->textContent );
                if ( $text !== '' )
                    $parent->appendChild( $this->outline->element( $text ) );
                return;
        }
        $this->mixed( $element, $parent );
    }

    /**
     * Inline content and blocks in one element (a paragraph with a list in it): each run of inline content is an item,
     * each block is read as a block, in their order.
     *
     * @param DOMElement $element
     * @param DOMElement $parent
     */
    private function mixed( DOMElement $element, DOMElement $parent )
    {
        $run = array();
        foreach ( $element->childNodes as $child )
        {
            if ( $child instanceof DOMElement && ( in_array( $child->localName, self::$blocks, true ) || $child->localName === 'paragraph' || $child->localName === 'para' || $this->hasBlock( $child ) ) )
            {
                $this->append( $parent, $this->inlineItem( $run ) );
                $run = array();
                $this->block( $child, $parent );
                continue;
            }
            $run[] = $child;
        }
        $this->append( $parent, $this->inlineItem( $run ) );
    }

    /**
     * A list item: its own words are the item, a list inside it goes under it.
     *
     * @param DOMElement $element
     * @param DOMElement $parent
     */
    private function listItem( DOMElement $element, DOMElement $parent )
    {
        $holder = $this->outline->element( '' );
        $this->mixed( $element, $holder );
        $children = self::outlineChildren( $holder );
        if ( !$children )
            return;
        // the first item is the list item itself, the rest (a nested list ...) goes under it
        $item = array_shift( $children );
        $parent->appendChild( $item );
        foreach ( $children as $child )
            $item->appendChild( $child );
    }

    /**
     * @param DOMElement $element
     * @param DOMElement $parent
     */
    private function table( DOMElement $element, DOMElement $parent )
    {
        $table = $this->outline->element( 'Table' );
        foreach ( $element->getElementsByTagName( 'tr' ) as $row )
        {
            $cells = array();
            foreach ( $row->childNodes as $cell )
            {
                if ( $cell instanceof DOMElement && in_array( $cell->localName, array( 'td', 'th', 'entry' ), true ) )
                {
                    $text = expNodeContentOutline::normalize( $cell->textContent );
                    if ( $text !== '' )
                        $cells[] = $text;
                }
            }
            if ( $cells )
                $table->appendChild( $this->outline->element( implode( ' | ', $cells ) ) );
        }
        if ( self::outlineChildren( $table ) )
            $parent->appendChild( $table );
    }

    /**
     * One item for inline content: its words, with a node under it for each link and inline embed; content that is
     * one link is the link itself.
     *
     * @param DOMNode[] $nodes
     * @return DOMElement|null
     */
    private function inlineItem( array $nodes )
    {
        $text = '';
        $links = array();
        $embeds = array();
        foreach ( $nodes as $node )
        {
            $text .= self::inlineText( $node );
            $this->collect( $node, $links, $embeds );
        }
        $text = expNodeContentOutline::normalize( $text );
        if ( $text === '' )
        {
            if ( count( $embeds ) === 1 && !$links )
                return $embeds[0];
            if ( !$embeds && count( $links ) === 1 )
                return $this->outline->element( $links[0]['url'], $links[0]['url'] );
            if ( !$embeds && !$links )
                return null;
        }
        if ( count( $links ) === 1 && !$embeds && $links[0]['text'] === $text )
            return $this->outline->element( $text, $links[0]['url'] );
        $item = $this->outline->element( $text );
        $seen = array();
        foreach ( $links as $link )
        {
            $key = $link['url'] . "\n" . $link['text'];
            if ( isset( $seen[$key] ) )
                continue;
            $seen[$key] = true;
            $item->appendChild( $this->outline->element( $link['text'] !== '' ? $link['text'] : $link['url'], $link['url'] ) );
        }
        foreach ( $embeds as $embed )
            $item->appendChild( $embed );
        return $item;
    }

    /**
     * The words of inline content as they read: text runs joined as they stand (no space where a link or an emphasis
     * starts or ends), a line break (<line>, <br>) as a space.
     *
     * @param DOMNode $node
     * @return string
     */
    private static function inlineText( DOMNode $node )
    {
        if ( $node instanceof DOMText )
            return $node->nodeValue;
        if ( !$node instanceof DOMElement )
            return '';
        $text = '';
        foreach ( $node->childNodes as $child )
            $text .= self::inlineText( $child );
        return in_array( $node->localName, array( 'line', 'br', 'literallayout' ), true ) ? ' ' . $text . ' ' : $text;
    }

    /**
     * The links and inline embeds in some inline content.
     *
     * @param DOMNode $node
     * @param array   $links
     * @param array   $embeds
     */
    private function collect( DOMNode $node, array &$links, array &$embeds )
    {
        if ( !$node instanceof DOMElement )
            return;
        $name = $node->localName;
        if ( $name === 'link' )
        {
            $url = $this->linkUrl( $node );
            if ( $url !== '' )
                $links[] = array( 'url' => $url, 'text' => expNodeContentOutline::normalize( $node->textContent ) );
        }
        elseif ( in_array( $name, array( 'embed', 'embed-inline', 'ezembed', 'ezembedinline' ), true ) )
        {
            $embed = $this->embed( $node );
            if ( $embed !== null )
                $embeds[] = $embed;
            return;
        }
        foreach ( $node->childNodes as $child )
            $this->collect( $child, $links, $embeds );
    }

    /**
     * The address of a link: url_id (eZURL), node_id, object_id, href (also ezlocation:// and ezcontent://).
     *
     * @param DOMElement $link
     * @return string '' for a link the user may not follow or one to an anchor of the same text
     */
    private function linkUrl( DOMElement $link )
    {
        if ( $link->hasAttribute( 'url_id' ) && (int)$link->getAttribute( 'url_id' ) > 0 )
            return $this->outline->urlById( (int)$link->getAttribute( 'url_id' ) );
        if ( $link->hasAttribute( 'node_id' ) && (int)$link->getAttribute( 'node_id' ) > 0 )
        {
            $node = $this->outline->readableNode( (int)$link->getAttribute( 'node_id' ) );
            return $node ? $this->outline->nodeUrl( $node ) : '';
        }
        if ( $link->hasAttribute( 'object_id' ) && (int)$link->getAttribute( 'object_id' ) > 0 )
        {
            $node = $this->outline->readableObjectNode( (int)$link->getAttribute( 'object_id' ) );
            return $node ? $this->outline->nodeUrl( $node ) : '';
        }
        $href = $link->getAttribute( 'href' );
        if ( $href === '' )
            $href = $link->getAttributeNS( 'http://www.w3.org/1999/xlink', 'href' );
        if ( preg_match( '#^ezlocation://(\d+)#', $href, $m ) )
        {
            $node = $this->outline->readableNode( (int)$m[1] );
            return $node ? $this->outline->nodeUrl( $node ) : '';
        }
        if ( preg_match( '#^ezcontent://(\d+)#', $href, $m ) )
        {
            $node = $this->outline->readableObjectNode( (int)$m[1] );
            return $node ? $this->outline->nodeUrl( $node ) : '';
        }
        if ( $href === '' || $href[0] === '#' || preg_match( '#^(javascript|data|vbscript):#i', $href ) )
            return '';
        return $this->outline->url( $href );
    }

    /**
     * An embedded object: an image as an image item, anything else as a link to its page.
     *
     * @param DOMElement $embed
     * @return DOMElement|null
     */
    private function embed( DOMElement $embed )
    {
        $objectId = (int)$embed->getAttribute( 'object_id' );
        $nodeId = (int)$embed->getAttribute( 'node_id' );
        $href = $embed->getAttribute( 'href' );
        if ( $href === '' )
            $href = $embed->getAttributeNS( 'http://www.w3.org/1999/xlink', 'href' );
        if ( preg_match( '#^ezcontent://(\d+)#', $href, $m ) )
            $objectId = (int)$m[1];
        elseif ( preg_match( '#^ezlocation://(\d+)#', $href, $m ) )
            $nodeId = (int)$m[1];

        $node = null;
        if ( $nodeId > 0 )
        {
            $node = $this->outline->readableNode( $nodeId );
            if ( !$node )
                return null;
            $object = $node->attribute( 'object' );
        }
        else
        {
            $object = $objectId > 0 ? $this->outline->readableObject( $objectId ) : null;
            if ( !$object )
                return null;
        }
        $name = expNodeContentOutline::normalize( $object->attribute( 'name' ) );
        foreach ( $object->dataMap() as $attribute )
        {
            if ( $attribute->attribute( 'data_type_string' ) === 'ezimage' && $attribute->hasContent() )
            {
                $size = $embed->getAttribute( 'size' );
                $image = $this->outline->image( $attribute, $size !== '' ? $size : 'reference' );
                if ( $image !== null )
                    return $this->outline->element( 'Image: ' . ( $image['alt'] !== '' ? $image['alt'] : $name ), $image['url'] );
            }
        }
        if ( !$node )
            $node = $this->outline->readableObjectNode( (int)$object->attribute( 'id' ) );
        return $node ? $this->outline->element( $name, $this->outline->nodeUrl( $node ) ) : null;
    }

    /**
     * Whether an inline element holds a block (a custom tag around paragraphs).
     *
     * @param DOMElement $element
     * @return bool
     */
    private function hasBlock( DOMElement $element )
    {
        foreach ( $element->childNodes as $child )
        {
            if ( $child instanceof DOMElement && ( in_array( $child->localName, self::$blocks, true ) || in_array( $child->localName, array( 'paragraph', 'para' ), true ) || $this->hasBlock( $child ) ) )
                return true;
        }
        return false;
    }

    /**
     * @param DOMElement      $parent
     * @param DOMElement|null $child
     */
    private function append( DOMElement $parent, $child )
    {
        if ( $child instanceof DOMElement )
            $parent->appendChild( $child );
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
}

?>
