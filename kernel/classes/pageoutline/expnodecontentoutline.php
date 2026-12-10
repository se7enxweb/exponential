<?php
/**
 * File containing the expNodeContentOutline class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The content of a node as outline nodes: its attributes, grouped by their class attribute category (content.ini
 * [ClassAttributeSettings] CategoryList, one group per category in the order the class gives them, named with the
 * category's name), each attribute under its group by its name, in class order. What an attribute becomes is up to
 * its datatype's handler (expOutlineDatatypeHandler, layout.ini [OutlineDatatypes]): a text item, a link, a list of
 * tags, the structure of a rich text ...
 *
 *   $outline = new expNodeContentOutline();
 *   $outline->append( $opmlBodyOrOutlineElement, $node );               // the node's groups under the element
 *   $outline->append( $cardElement, 'https://example.com/a/page', 1 );  // a link's node: one level of values
 *
 * Only what the viewer may read: a node the current user cannot read gives nothing, a related or embedded object the
 * user cannot read is left out, and so are the attributes of information collectors (form fields), private datatypes
 * (ezuser, a password ...) and e-mail addresses unless layout.ini [OutlineDatatypes] PublicEmailAttributes[] names
 * the class attribute. Empty attributes are left out, and so is a group with nothing in it. The attributes are the
 * object's current version in the language the siteaccess shows (its prioritized languages), never another one.
 *
 * Each node's content is written once per outline: a second link to the same node (the page itself, a card in two
 * blocks) gets no copy of it. The number of items is bounded (MaxItems), and so is the number of linked nodes read
 * (MaxLinkedNodes).
 *
 * Settings: layout.ini [LayoutSetSettings] NodeContent, LinkedNodeContent, LinkedNodeDepth, NodeDepth, MaxItems,
 * MaxLinkedNodes (a layout set's own group may set them), [OutlineDatatypes].
 * Guide: doc/eng-us/guides/layout-sets.md, "The content of a node"
 *
 * @package kernel
 */
class expNodeContentOutline
{
    /** The attribute that carries, in the outline browser, the address a card's content loads from */
    const SOURCE_ATTRIBUTE = 'expOutlineSrc';

    /** The handlers of the kernel's datatypes, what layout.ini [OutlineDatatypes] Handler[] adds to or changes: the
        outline reads each datatype as it should also where the settings are not read (an INI cache from before) */
    const DEFAULT_HANDLERS = array(
        'ezstring' => 'expOutlineTextHandler', 'eztext' => 'expOutlineTextHandler', 'ezisbn' => 'expOutlineTextHandler',
        'ezidentifier' => 'expOutlineTextHandler', 'ezxmltext' => 'expOutlineRichTextHandler', 'ezrichtext' => 'expOutlineRichTextHandler',
        'ezurl' => 'expOutlineUrlHandler', 'eztags' => 'expOutlineTagsHandler', 'ezkeyword' => 'expOutlineKeywordHandler',
        'ezdate' => 'expOutlineDateHandler', 'ezdatetime' => 'expOutlineDateHandler', 'eztime' => 'expOutlineValueHandler',
        'ezimage' => 'expOutlineImageHandler', 'ezobjectrelation' => 'expOutlineRelationHandler',
        'ezobjectrelationlist' => 'expOutlineRelationHandler', 'ezauthor' => 'expOutlineAuthorHandler',
        'ezinteger' => 'expOutlineValueHandler', 'ezfloat' => 'expOutlineValueHandler', 'ezprice' => 'expOutlineValueHandler',
        'ezboolean' => 'expOutlineValueHandler', 'ezselection' => 'expOutlineValueHandler', 'ezcountry' => 'expOutlineValueHandler',
        'ezbinaryfile' => 'expOutlineFileHandler', 'ezmedia' => 'expOutlineFileHandler', 'ezemail' => 'expOutlineEmailHandler',
    );

    /** @var DOMDocument|null the outline being written */
    protected $document;

    /** @var array<int, bool> the nodes whose content is in the outline already */
    protected $written = array();

    /** @var int the items written */
    protected $items = 0;

    /** @var int the linked nodes read */
    protected $linked = 0;

    /** @var array settings(): max_items, max_linked, ... */
    protected $settings;

    /** @var array<string, expOutlineDatatypeHandler|false> the handlers per datatype, made on first use */
    protected $handlers = array();

    /**
     * @param array $settings what settings() gives, or a part of it (the rest: the defaults)
     */
    public function __construct( array $settings = array() )
    {
        $this->settings = $settings + self::defaults();
        if ( isset( $settings['handlers'] ) && is_array( $settings['handlers'] ) )
            $this->settings['handlers'] = $settings['handlers'] + self::DEFAULT_HANDLERS;
    }

    /**
     * The defaults of the settings.
     *
     * @return array
     */
    public static function defaults()
    {
        return array(
            'enabled' => true,
            'linked' => 'inline',
            'node_depth' => 0,
            'linked_depth' => 1,
            'max_items' => 2000,
            'max_linked' => 60,
            'handlers' => self::DEFAULT_HANDLERS,
            'default_handler' => 'expOutlineStringHandler',
            'skip_datatypes' => array( 'ezuser', 'ezpassword', 'ezsubtreesubscription', 'ezinisetting', 'ezpackage' ),
            'public_emails' => array(),
            'image_alias' => 'reference',
        );
    }

    /**
     * The settings for a layout set from layout.ini: the set's own group first ([opml], [outline]), then
     * [LayoutSetSettings]; [OutlineDatatypes] for the handlers.
     *
     * @param string     $layoutSet
     * @param eZINI|null $ini
     * @return array
     */
    public static function settings( $layoutSet = '', ?eZINI $ini = null )
    {
        $ini = $ini ?: eZINI::instance( 'layout.ini' );
        $read = function ( $name, $default ) use ( $ini, $layoutSet ) {
            if ( $layoutSet !== '' && $ini->hasVariable( $layoutSet, $name ) )
                return $ini->variable( $layoutSet, $name );
            if ( $ini->hasVariable( 'LayoutSetSettings', $name ) )
                return $ini->variable( 'LayoutSetSettings', $name );
            return $default;
        };
        $settings = self::defaults();
        $settings['enabled'] = trim( (string)$read( 'NodeContent', 'enabled' ) ) !== 'disabled';
        // the outline browser loads a linked node's content when it opens, OPML carries it
        $linked = trim( (string)$read( 'LinkedNodeContent', $layoutSet === 'outline' ? 'lazy' : 'inline' ) );
        $settings['linked'] = in_array( $linked, array( 'inline', 'lazy', 'none' ), true ) ? $linked : 'inline';
        $settings['node_depth'] = max( 0, (int)$read( 'NodeDepth', 0 ) );
        $settings['linked_depth'] = max( 0, (int)$read( 'LinkedNodeDepth', 1 ) );
        $settings['max_items'] = max( 0, (int)$read( 'MaxItems', 2000 ) );
        $settings['max_linked'] = max( 0, (int)$read( 'MaxLinkedNodes', 60 ) );
        if ( $ini->hasGroup( 'OutlineDatatypes' ) )
        {
            if ( $ini->hasVariable( 'OutlineDatatypes', 'Handler' ) )
            {
                foreach ( (array)$ini->variable( 'OutlineDatatypes', 'Handler' ) as $datatype => $class )
                {
                    if ( is_string( $datatype ) && $datatype !== '' )
                        $settings['handlers'][$datatype] = trim( (string)$class );
                }
            }
            if ( $ini->hasVariable( 'OutlineDatatypes', 'DefaultHandler' ) )
                $settings['default_handler'] = trim( (string)$ini->variable( 'OutlineDatatypes', 'DefaultHandler' ) );
            if ( $ini->hasVariable( 'OutlineDatatypes', 'SkipDatatypes' ) )
                $settings['skip_datatypes'] = array_values( array_filter( array_map( 'trim', (array)$ini->variable( 'OutlineDatatypes', 'SkipDatatypes' ) ), 'strlen' ) );
            if ( $ini->hasVariable( 'OutlineDatatypes', 'ImageAlias' ) && trim( (string)$ini->variable( 'OutlineDatatypes', 'ImageAlias' ) ) !== '' )
                $settings['image_alias'] = trim( (string)$ini->variable( 'OutlineDatatypes', 'ImageAlias' ) );
            if ( $ini->hasVariable( 'OutlineDatatypes', 'PublicEmailAttributes' ) )
                $settings['public_emails'] = array_values( array_filter( array_map( 'trim', (array)$ini->variable( 'OutlineDatatypes', 'PublicEmailAttributes' ) ), 'strlen' ) );
        }
        return $settings;
    }

    /**
     * A setting.
     *
     * @param string $name
     * @return mixed
     */
    public function setting( $name )
    {
        return isset( $this->settings[$name] ) ? $this->settings[$name] : null;
    }

    /**
     * Writes a node's content (its category groups) under $parent.
     *
     * @param DOMElement                           $parent the element the groups go under (a <body> or an <outline>)
     * @param eZContentObjectTreeNode|int|string   $target the node, its id, or an address on the site that leads to it
     * @param int|null                             $depth  how many levels of values an attribute keeps (0: all;
     *                                                     null: NodeDepth for a node, LinkedNodeDepth for an address)
     * @param bool                               $again  write it also when it is written already (the page's own
     *                                                     node, which its links do not repeat)
     * @return int the groups written
     */
    public function append( DOMElement $parent, $target, $depth = null, $again = false )
    {
        if ( !$this->settings['enabled'] )
            return 0;
        $isLink = is_string( $target ) && !ctype_digit( $target );
        if ( $isLink )
        {
            if ( $this->linked >= $this->settings['max_linked'] )
                return 0;
        }
        $node = $this->resolve( $target );
        if ( !$node )
            return 0;
        $nodeId = (int)$node->attribute( 'node_id' );
        if ( ( isset( $this->written[$nodeId] ) && !$again ) || !$this->budgetLeft() )
            return 0;
        $this->written[$nodeId] = true;
        if ( $isLink )
            ++$this->linked;
        if ( $depth === null )
            $depth = $isLink ? $this->settings['linked_depth'] : $this->settings['node_depth'];

        $this->document = $parent->ownerDocument;
        $count = 0;
        foreach ( $this->groups( $node ) as $group )
        {
            if ( $depth > 0 )
                self::prune( $group, 1 + (int)$depth );
            $parent->appendChild( $group );
            ++$count;
        }
        return $count;
    }

    /**
     * Marks a node as written (the page itself: a card that links to the page gets no copy of it).
     *
     * @param int $nodeId
     */
    public function markWritten( $nodeId )
    {
        $this->written[(int)$nodeId] = true;
    }

    /**
     * Whether a node's content was written already.
     *
     * @param int $nodeId
     * @return bool
     */
    public function isWritten( $nodeId )
    {
        return isset( $this->written[(int)$nodeId] );
    }

    /**
     * The node an address or id leads to, if the current user may read it.
     *
     * @param eZContentObjectTreeNode|int|string $target
     * @return eZContentObjectTreeNode|null
     */
    public function resolve( $target )
    {
        if ( is_object( $target ) )
            $node = $target;
        elseif ( is_int( $target ) || ( is_string( $target ) && ctype_digit( $target ) ) )
            $node = $this->fetchNode( (int)$target );
        else
        {
            $nodeId = $this->nodeIdByUrl( (string)$target );
            $node = $nodeId ? $this->fetchNode( $nodeId ) : null;
            // a page outside the siteaccess's content tree (content.ini [NodeSettings] RootNode) redirects away
            // from its address: it is no page of this site
            if ( $node && !$this->inSiteTree( $node ) )
                return null;
        }
        if ( !$node || !$this->canRead( $node ) )
            return null;
        return $node;
    }

    /**
     * The category groups of a node: one <outline text="<category name>"> per category, the attributes under it.
     *
     * @param eZContentObjectTreeNode $node
     * @return DOMElement[]
     */
    public function groups( $node )
    {
        $object = $node->attribute( 'object' );
        if ( !$object )
            return array();
        $names = $this->categoryNames();
        $groups = array();
        foreach ( $this->groupedDataMap( $object ) as $category => $attributes )
        {
            $group = null;
            $full = false;
            foreach ( $attributes as $attribute )
            {
                if ( !$this->budgetLeft() )
                {
                    $full = true;
                    break;
                }
                $item = $this->attributeItem( $attribute );
                if ( $item === null )
                    continue;
                if ( $group === null )
                    $group = $this->element( isset( $names[$category] ) ? $names[$category] : ucfirst( (string)$category ) );
                $group->appendChild( $item );
            }
            // a group keeps what it has when the outline is full
            if ( $group !== null )
                $groups[] = $group;
            if ( $full )
                break;
        }
        return $groups;
    }

    /**
     * One attribute as an outline node, or null when it is empty, private or has no handler.
     *
     * @param eZContentObjectAttribute $attribute
     * @return DOMElement|null
     */
    public function attributeItem( $attribute )
    {
        $datatype = (string)$attribute->attribute( 'data_type_string' );
        if ( in_array( $datatype, $this->settings['skip_datatypes'], true ) )
            return null;
        $classAttribute = $attribute->contentClassAttribute();
        if ( $classAttribute && $classAttribute->attribute( 'is_information_collector' ) )
            return null;
        if ( !$attribute->hasContent() )
            return null;
        $handler = $this->handler( $datatype );
        if ( !$handler )
            return null;
        $item = $handler->outline( $attribute, $this );
        if ( !$item instanceof DOMElement )
            return null;
        $this->items += 1 + $item->getElementsByTagName( 'outline' )->length;
        return $item;
    }

    /**
     * The handler of a datatype: layout.ini [OutlineDatatypes] Handler[<datatype>], else DefaultHandler.
     *
     * @param string $datatype
     * @return expOutlineDatatypeHandler|null
     */
    public function handler( $datatype )
    {
        if ( !array_key_exists( $datatype, $this->handlers ) )
        {
            $class = isset( $this->settings['handlers'][$datatype] ) ? $this->settings['handlers'][$datatype] : $this->settings['default_handler'];
            $handler = false;
            if ( $class !== '' && $class !== 'none' && class_exists( $class ) )
            {
                $candidate = new $class();
                if ( $candidate instanceof expOutlineDatatypeHandler )
                    $handler = $candidate;
                else
                    eZDebug::writeWarning( "$class is no expOutlineDatatypeHandler, datatype $datatype is left out of the outline", __METHOD__ );
            }
            elseif ( $class !== '' && $class !== 'none' )
                eZDebug::writeWarning( "Outline handler $class of datatype $datatype not found", __METHOD__ );
            $this->handlers[$datatype] = $handler;
        }
        return $this->handlers[$datatype] ?: null;
    }

    /**
     * Whether more items may be written.
     *
     * @return bool
     */
    public function budgetLeft()
    {
        return $this->settings['max_items'] <= 0 || $this->items < $this->settings['max_items'];
    }

    /**
     * Takes out what lies deeper than $levels levels below $element (1: its children only).
     *
     * @param DOMElement $element
     * @param int        $levels
     */
    public static function prune( DOMElement $element, $levels )
    {
        foreach ( iterator_to_array( $element->childNodes ) as $child )
        {
            if ( !$child instanceof DOMElement )
                continue;
            if ( $levels <= 0 )
                $element->removeChild( $child );
            else
                self::prune( $child, $levels - 1 );
        }
    }

    // ---- what handlers write with ----

    /**
     * An outline node.
     *
     * @param string $text
     * @param string $url an absolute address: a link node (type="link")
     * @return DOMElement
     */
    public function element( $text, $url = '' )
    {
        if ( $this->document === null )
            $this->document = new DOMDocument( '1.0', 'UTF-8' );
        $node = $this->document->createElement( 'outline' );
        $node->setAttribute( 'text', expRenderedHtml::cleanUtf8( self::normalize( $text ) ) );
        if ( $url !== '' )
        {
            $node->setAttribute( 'type', 'link' );
            $node->setAttribute( 'url', expRenderedHtml::cleanUtf8( $url ) );
        }
        return $node;
    }

    /**
     * "Name: value" as one node.
     *
     * @param eZContentObjectAttribute $attribute
     * @param string                   $value
     * @param string                   $url
     * @return DOMElement|null null for an empty value
     */
    public function valueItem( $attribute, $value, $url = '' )
    {
        $value = self::normalize( $value );
        if ( $value === '' )
            return null;
        return $this->element( $this->name( $attribute ) . ': ' . $value, $url );
    }

    /**
     * A node named after the attribute with $children under it; null when there are none.
     *
     * @param eZContentObjectAttribute $attribute
     * @param DOMElement[]             $children
     * @return DOMElement|null
     */
    public function listItem( $attribute, array $children )
    {
        $children = array_values( array_filter( $children ) );
        if ( !$children )
            return null;
        $node = $this->element( $this->name( $attribute ) );
        foreach ( $children as $child )
            $node->appendChild( $child );
        return $node;
    }

    /**
     * The attribute's name in the language shown.
     *
     * @param eZContentObjectAttribute $attribute
     * @return string
     */
    public function name( $attribute )
    {
        $classAttribute = $attribute->contentClassAttribute();
        $name = $classAttribute ? (string)$classAttribute->attribute( 'name' ) : '';
        if ( $name === '' )
            $name = (string)$attribute->attribute( 'contentclass_attribute_identifier' );
        return self::normalize( $name );
    }

    /**
     * An address on the site as a full address (with the siteaccess, as |ezurl( 'no', 'full' ) writes it).
     *
     * @param string $path a path ('/tags/view/Running', 'content/view/full/2') or a full address
     * @return string
     */
    public function url( $path )
    {
        $path = trim( (string)$path );
        if ( $path === '' )
            return '';
        if ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $path ) || substr( $path, 0, 2 ) === '//' )
            return $path;
        $path = '/' . ltrim( $path, '/' );
        eZURI::transformURI( $path, false, 'full' );
        return $path;
    }

    /**
     * The full address of a node.
     *
     * @param eZContentObjectTreeNode $node
     * @return string
     */
    public function nodeUrl( $node )
    {
        return $this->url( (string)$node->urlAlias() );
    }

    /**
     * A readable node by id.
     *
     * @param int $nodeId
     * @return eZContentObjectTreeNode|null
     */
    public function readableNode( $nodeId )
    {
        $node = $this->fetchNode( (int)$nodeId );
        return $node && $this->canRead( $node ) ? $node : null;
    }

    /**
     * The main node of an object, if the current user may read it.
     *
     * @param int $objectId
     * @return eZContentObjectTreeNode|null
     */
    public function readableObjectNode( $objectId )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        if ( !$object || !$object->attribute( 'can_read' ) )
            return null;
        $node = $object->attribute( 'main_node' );
        return $node && $this->canRead( $node ) ? $node : null;
    }

    /**
     * A readable object by id (an embedded image may have no node of its own that is visible).
     *
     * @param int $objectId
     * @return eZContentObject|null
     */
    public function readableObject( $objectId )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        return $object && $object->attribute( 'can_read' ) ? $object : null;
    }

    /**
     * The address eZURL keeps under an id (links in rich text).
     *
     * @param int $urlId
     * @return string
     */
    public function urlById( $urlId )
    {
        $url = eZURL::url( (int)$urlId );
        return is_string( $url ) ? $this->url( $url ) : '';
    }

    /**
     * An image alias of an ezimage attribute: its full address and alternative text.
     *
     * @param eZContentObjectAttribute $attribute
     * @param string                   $alias
     * @return array{url: string, alt: string}|null
     */
    public function image( $attribute, $alias = 'reference' )
    {
        $content = $attribute->content();
        if ( !is_object( $content ) || !method_exists( $content, 'imageAlias' ) )
            return null;
        $data = $content->imageAlias( $alias );
        if ( !is_array( $data ) || empty( $data['url'] ) )
            $data = $content->imageAlias( 'original' );
        if ( !is_array( $data ) || empty( $data['url'] ) )
            return null;
        $url = (string)$data['url'];
        if ( !preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) )
            $url = rtrim( eZSys::serverURL(), '/' ) . eZSys::wwwDir() . '/' . ltrim( $url, '/' );
        $alt = isset( $data['alternative_text'] ) ? self::normalize( $data['alternative_text'] ) : '';
        return array( 'url' => $url, 'alt' => $alt );
    }

    /**
     * A date for a reader, in the siteaccess's locale.
     *
     * @param int  $time Unix time
     * @param bool $withTime
     * @return string
     */
    public function formatDate( $time, $withTime )
    {
        $locale = eZLocale::instance();
        return $withTime ? $locale->formatDateTime( (int)$time ) : $locale->formatDate( (int)$time );
    }

    /**
     * A word in the language of the site (Yes, No ...).
     *
     * @param string $text
     * @return string
     */
    public function translate( $text )
    {
        return class_exists( 'ezpI18n' ) ? (string)ezpI18n::tr( 'design/standard/content/datatype', $text ) : $text;
    }

    /**
     * Whitespace as one space, trimmed.
     *
     * @param string $text
     * @return string
     */
    public static function normalize( $text )
    {
        return trim( (string)preg_replace( '/[\s\x{00A0}]+/u', ' ', (string)$text ) );
    }

    // ---- what the kernel answers (tests replace these) ----

    /**
     * @param int $nodeId
     * @return eZContentObjectTreeNode|null
     */
    protected function fetchNode( $nodeId )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        return $node instanceof eZContentObjectTreeNode ? $node : null;
    }

    /**
     * @param eZContentObjectTreeNode $node
     * @return bool
     */
    protected function canRead( $node )
    {
        return (bool)$node->canRead() && !$node->attribute( 'is_invisible' );
    }

    /**
     * Whether a node is in the content tree of the siteaccess (content.ini [NodeSettings] RootNode).
     *
     * @param eZContentObjectTreeNode $node
     * @return bool
     */
    protected function inSiteTree( $node )
    {
        $ini = eZINI::instance( 'content.ini' );
        $root = $ini->hasVariable( 'NodeSettings', 'RootNode' ) ? (int)$ini->variable( 'NodeSettings', 'RootNode' ) : 2;
        if ( $root <= 1 )
            return true;
        return strpos( (string)$node->attribute( 'path_string' ), '/' . $root . '/' ) !== false;
    }

    /**
     * The attributes of an object grouped by category, in the order the class gives them.
     *
     * @param eZContentObject $object
     * @return array<string, eZContentObjectAttribute[]>
     */
    protected function groupedDataMap( $object )
    {
        return eZContentObject::createGroupedDataMap( $object->dataMap() );
    }

    /**
     * The names of the attribute categories (content.ini [ClassAttributeSettings] CategoryList).
     *
     * @return array<string, string>
     */
    protected function categoryNames()
    {
        $ini = eZINI::instance( 'content.ini' );
        $names = $ini->hasVariable( 'ClassAttributeSettings', 'CategoryList' ) ? (array)$ini->variable( 'ClassAttributeSettings', 'CategoryList' ) : array();
        foreach ( $names as $key => $name )
            $names[$key] = class_exists( 'ezpI18n' ) ? (string)ezpI18n::tr( 'design/admin/content/edit', $name ) : $name;
        return $names;
    }

    /**
     * The node an address on this site leads to (its URL alias, a /content/view/<mode>/<id> path), 0 for an address
     * elsewhere or one that leads to no node.
     *
     * @param string $url
     * @return int
     */
    public function nodeIdByUrl( $url )
    {
        $path = self::sitePath( $url, eZSys::serverURL(), self::accessPrefix() );
        if ( $path === null )
            return 0;
        if ( preg_match( '#^content/view/[a-z_]+/(\d+)(/|$)#i', $path, $m ) )
            return (int)$m[1];
        if ( $path === '' )
        {
            $index = trim( (string)eZINI::instance()->variable( 'SiteSettings', 'IndexPage' ), '/' );
            if ( preg_match( '#^content/view/[a-z_]+/(\d+)#i', $index, $m ) )
                return (int)$m[1];
            return 0;
        }
        $uri = $path;
        $result = eZURLAliasML::translate( $uri );
        if ( $result === true && is_string( $uri ) && preg_match( '#^/?content/view/[a-z_]+/(\d+)#i', $uri, $m ) )
            return (int)$m[1];
        return 0;
    }

    /**
     * The path of an address on this site, without the siteaccess part, the index file, the query and the fragment;
     * null for an address elsewhere.
     *
     * @param string   $url
     * @param string   $serverUrl the site's scheme and host (https://example.com)
     * @param string[] $prefixes  the path parts of the siteaccess (array( 'react' ))
     * @return string|null
     */
    public static function sitePath( $url, $serverUrl, array $prefixes = array() )
    {
        $url = trim( (string)$url );
        if ( $url === '' || $url[0] === '#' )
            return null;
        $parts = parse_url( $url );
        if ( $parts === false )
            return null;
        if ( isset( $parts['host'] ) )
        {
            $server = parse_url( (string)$serverUrl );
            if ( !isset( $server['host'] ) || strcasecmp( $server['host'], $parts['host'] ) !== 0 )
                return null;
        }
        elseif ( isset( $parts['scheme'] ) )
            return null;
        $path = isset( $parts['path'] ) ? rawurldecode( $parts['path'] ) : '';
        $path = trim( $path, '/' );
        if ( preg_match( '#^index\.php(/|$)#', $path ) )
            $path = trim( substr( $path, 9 ), '/' );
        $prefix = trim( implode( '/', $prefixes ), '/' );
        if ( $prefix !== '' && ( $path === $prefix || strpos( $path, $prefix . '/' ) === 0 ) )
            $path = trim( substr( $path, strlen( $prefix ) ), '/' );
        // view parameters are no part of the alias
        $path = (string)preg_replace( '#/\(.*$#', '', $path );
        return $path;
    }

    /**
     * The path parts of the current siteaccess in its addresses (a siteaccess matched by URI), else none.
     *
     * @return string[]
     */
    protected static function accessPrefix()
    {
        $access = class_exists( 'eZSiteAccess' ) ? eZSiteAccess::current() : null;
        return is_array( $access ) && !empty( $access['uri_part'] ) ? array_values( (array)$access['uri_part'] ) : array();
    }

    /**
     * The address the outline browser loads a node's content from: /layout/set/outline/<its path>/(fragment)/children
     * (its groups, its page when it has a layout of its own, the pages under it).
     *
     * @param eZContentObjectTreeNode $node
     * @param int                     $depth the page level of the pages under it (layout.ini [outline] MaxSubtreeDepth)
     * @return string a path on the site (with the siteaccess)
     */
    public function fragmentUrl( $node, $depth = 2 )
    {
        $path = '/layout/set/outline/' . trim( (string)$node->urlAlias(), '/' ) . '/(fragment)/children/(depth)/' . max( 1, (int)$depth );
        eZURI::transformURI( $path );
        return $path;
    }
}

?>
