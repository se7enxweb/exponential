<?php
/**
 * The links of a rich text field (RichText.links): every <link> of the stored XML with what a front end needs to
 * render it. The stored XML names an external address by an entry of the table ezurl (url_id) and content by its node
 * or object id (or a remote id, in imported XML), so the XML alone cannot be rendered. Each link is resolved as the
 * site's own output handler (eZXHTMLXMLOutput::initHandlerLink()) resolves it, with the reader's rights:
 *
 *   - url_id, href: the address of ezurl or of the attribute, when it is http, https, mailto, tel or relative
 *     (anything else, javascript: and protocol-relative //host above all, gives null); a relative address is made an
 *     address of the siteaccess. url is data (what is stored); href is the address to link to.
 *   - node_id, object_id, node_remote_id, object_remote_id: the URL alias of the node (of the main node of an object)
 *     in the current siteaccess, or content/view/<view>/<node> when the link names a view; null when the reader may
 *     not read it or it does not exist. As everywhere in the API, a hidden or invisible node resolves when
 *     canRead() allows it.
 *   - anchor_name: added after a #, or the whole href of a link to a part of the same page
 *
 * The cost does not grow with the number of links: one query for the addresses, one per kind of remote id, one for
 * the main nodes of the objects, one for the nodes, one for the objects and two for the URL aliases, whatever the
 * number of links. At most MAX_LINKS links of a field are resolved; the others are listed with href null.
 *
 * Purge tags: l<node> and the path tags of every linked location, and l<node> / c<object> for an id the XML names
 * that did not resolve (a later publish of it purges the answer). An edit of an ezurl entry purges nothing: the
 * kernel has no purge tag for it.
 *
 * The lookups are protected methods, so the resolution is tested without a database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLRichTextLinks
{
    /** The schemes an external address may have; an address without a scheme is relative to the site. */
    const SCHEMES = array( 'http', 'https', 'mailto', 'tel' );

    /** The most links of one field that are resolved; the others are listed with href null. */
    const MAX_LINKS = 500;

    /** @var callable function( string $url ): string, the address of a site URL in the current siteaccess */
    protected $siteUrl;

    /** @var string[] purge tags of the linked locations (their URL alias is in the answer) */
    protected $cacheTags = array();

    /**
     * @param callable $siteUrl function( string $url ): string (expGraphQLContext::siteUrl())
     */
    public function __construct( callable $siteUrl )
    {
        $this->siteUrl = $siteUrl;
    }

    /**
     * The <link> elements of the stored XML, in the order of the document.
     *
     * @param string $xml
     * @return array[] each array( urlId, href, nodeId, objectId, nodeRemoteId, objectRemoteId, view, anchor ), null for
     *                 an attribute the link does not have
     */
    public static function parse( $xml )
    {
        $xml = (string)$xml;
        if ( $xml === '' || stripos( $xml, '<link' ) === false )
            return array();
        $dom = new DOMDocument( '1.0', 'utf-8' );
        $previous = libxml_use_internal_errors( true );
        // LIBXML_NONET: an imported document never makes the server fetch anything
        $loaded = $dom->loadXML( $xml, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( !$loaded )
            return array();
        $int = function ( DOMElement $e, $name ) {
            $value = trim( $e->getAttribute( $name ) );
            return ctype_digit( $value ) && (int)$value > 0 ? (int)$value : null;
        };
        $string = function ( DOMElement $e, $name ) {
            $value = trim( $e->getAttribute( $name ) );
            return $value !== '' ? $value : null;
        };
        $links = array();
        foreach ( $dom->getElementsByTagName( 'link' ) as $element )
        {
            $view = $string( $element, 'view' );
            $links[] = array(
                'urlId' => $int( $element, 'url_id' ),
                'href' => $string( $element, 'href' ),
                'nodeId' => $int( $element, 'node_id' ),
                'objectId' => $int( $element, 'object_id' ),
                'nodeRemoteId' => $string( $element, 'node_remote_id' ),
                'objectRemoteId' => $string( $element, 'object_remote_id' ),
                'view' => $view !== null && preg_match( '/^[A-Za-z0-9_-]+$/', $view ) ? $view : null,
                'anchor' => $string( $element, 'anchor_name' ),
            );
        }
        return $links;
    }

    /**
     * Decodes what a browser decodes in an attribute before it reads a scheme: named entities, and numeric ones with
     * or without the closing semicolon (a code point beyond U+10FFFF is left as it is).
     *
     * @param string $text
     * @return string
     */
    protected static function decodeForProbe( $text )
    {
        $text = preg_replace_callback( '/&#(?:[xX]([0-9a-fA-F]{1,8})|([0-9]{1,10}));?/', function ( $m ) {
            $code = isset( $m[1] ) && $m[1] !== '' ? hexdec( $m[1] ) : (int)$m[2];
            return $code <= 0x10FFFF ? mb_chr( (int)$code, 'UTF-8' ) : $m[0];
        }, (string)$text );
        return html_entity_decode( (string)$text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    }

    /**
     * An external address a front end may link to: http, https, mailto, tel or relative (no scheme). Entities (also
     * numeric ones without a semicolon), spaces and control characters do not hide a scheme, and a protocol-relative
     * address (//host, \\host, \/host: another host) is refused, as the SDK's safeHref() refuses it.
     *
     * @param string|null $url
     * @return string|null the address, or null when it is empty, protocol-relative or has another scheme
     */
    public static function safeUrl( $url )
    {
        $url = trim( (string)$url );
        if ( $url === '' )
            return null;
        $decoded = self::decodeForProbe( self::decodeForProbe( $url ) );
        $decoded = (string)preg_replace( '/[\x00-\x20\x7F]+/', '', $decoded );
        // browsers read a backslash as a slash: \\host and \/host are other hosts
        if ( strpos( str_replace( '\\', '/', $decoded ), '//' ) === 0 )
            return null;
        if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', $decoded, $m ) )
            return in_array( strtolower( $m[1] ), self::SCHEMES, true ) ? $url : null;
        if ( preg_match( '/^[^\/?#]*:/', $decoded ) )
            return null;
        return $url;
    }

    /**
     * Resolves the links of a stored XML with the rights of the current user.
     *
     * @param string $xml
     * @return array[] each array( urlId, url, nodeId, objectId, nodeRemoteId, objectRemoteId, href, anchor )
     */
    public function linksOf( $xml )
    {
        return $this->resolve( self::parse( $xml ) );
    }

    /**
     * @param array[] $links as parse() gives them
     * @return array[] each array( urlId, url, nodeId, objectId, nodeRemoteId, objectRemoteId, href, anchor )
     */
    public function resolve( array $links )
    {
        $urlIds = $nodeIds = $objectIds = $nodeRemoteIds = $objectRemoteIds = array();
        foreach ( array_slice( $links, 0, self::MAX_LINKS ) as $link )
        {
            // the same order as the site's output handler: the first attribute of these the link has decides
            if ( $link['urlId'] !== null )
                $urlIds[$link['urlId']] = true;
            elseif ( $link['nodeId'] !== null )
                $nodeIds[$link['nodeId']] = true;
            elseif ( $link['objectId'] !== null )
                $objectIds[$link['objectId']] = true;
            elseif ( $link['href'] === null && $link['nodeRemoteId'] !== null )
                $nodeRemoteIds[$link['nodeRemoteId']] = true;
            elseif ( $link['href'] === null && $link['objectRemoteId'] !== null )
                $objectRemoteIds[$link['objectRemoteId']] = true;
        }
        $urls = $urlIds ? $this->urls( array_keys( $urlIds ) ) : array();
        $targets = $nodeIds || $objectIds || $nodeRemoteIds || $objectRemoteIds
            ? $this->targets( array_keys( $nodeIds ), array_map( 'strval', array_keys( $nodeRemoteIds ) ),
                              array_keys( $objectIds ), array_map( 'strval', array_keys( $objectRemoteIds ) ) )
            : array();

        $result = array();
        foreach ( $links as $index => $link )
        {
            $out = array( 'urlId' => $link['urlId'], 'url' => null, 'nodeId' => $link['nodeId'], 'objectId' => $link['objectId'],
                          'nodeRemoteId' => $link['nodeRemoteId'], 'objectRemoteId' => $link['objectRemoteId'], 'href' => null,
                          'anchor' => $link['anchor'] );
            if ( $index >= self::MAX_LINKS )
            {
                // beyond the cap: listed as stored, not resolved
                $result[] = $out;
                continue;
            }
            $key = null;
            if ( $link['urlId'] !== null )
            {
                $out['url'] = self::safeUrl( isset( $urls[$link['urlId']] ) ? $urls[$link['urlId']] : null );
                $out['href'] = $this->externalHref( $out['url'] );
            }
            elseif ( $link['nodeId'] !== null )
                $key = 'node:' . $link['nodeId'];
            elseif ( $link['objectId'] !== null )
                $key = 'object:' . $link['objectId'];
            elseif ( $link['href'] !== null )
            {
                $out['url'] = self::safeUrl( $link['href'] );
                $out['href'] = $this->externalHref( $out['url'] );
            }
            elseif ( $link['nodeRemoteId'] !== null )
                $key = 'noderemote:' . $link['nodeRemoteId'];
            elseif ( $link['objectRemoteId'] !== null )
                $key = 'objectremote:' . $link['objectRemoteId'];
            elseif ( $link['anchor'] !== null )
            {
                // a link to a part of the same page
                $out['href'] = '#' . $link['anchor'];
                $result[] = $out;
                continue;
            }

            if ( $key !== null )
            {
                $target = isset( $targets[$key] ) && is_array( $targets[$key] ) ? $targets[$key] : null;
                if ( $target !== null )
                {
                    // what the stored XML does not name is completed from the content the reader may read
                    foreach ( array( 'nodeId', 'objectId', 'nodeRemoteId', 'objectRemoteId' ) as $field )
                    {
                        if ( $out[$field] === null && isset( $target[$field] ) && $target[$field] !== '' )
                            $out[$field] = $target[$field];
                    }
                    $path = $link['view'] !== null ? 'content/view/' . $link['view'] . '/' . (int)$target['nodeId'] : (string)$target['urlAlias'];
                    $out['href'] = (string)call_user_func( $this->siteUrl, $path );
                    if ( isset( $target['tags'] ) )
                        $this->cacheTags = array_merge( $this->cacheTags, (array)$target['tags'] );
                }
                elseif ( $link['nodeId'] !== null )
                    $this->cacheTags[] = 'l' . (int)$link['nodeId'];
                elseif ( $link['objectId'] !== null )
                    $this->cacheTags[] = 'c' . (int)$link['objectId'];
            }
            if ( $out['href'] !== null && $link['anchor'] !== null )
                $out['href'] .= '#' . $link['anchor'];
            $result[] = $out;
        }
        $this->cacheTags = array_values( array_unique( $this->cacheTags ) );
        return $result;
    }

    /**
     * @return string[] the purge tags of the locations the resolved links show the URL alias of, and of the ids
     *                  named that did not resolve
     */
    public function cacheTags()
    {
        return $this->cacheTags;
    }

    /**
     * @param string|null $url a safe external address (safeUrl(), never protocol-relative)
     * @return string|null an address with a scheme or # as it is; a relative one in the current siteaccess (as the
     *                     template operator ezurl makes it in the site's link.tpl)
     */
    protected function externalHref( $url )
    {
        if ( $url === null )
            return null;
        if ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) || $url[0] === '#' )
            return $url;
        return (string)call_user_func( $this->siteUrl, $url );
    }

    /**
     * @param int[] $ids ids of ezurl
     * @return array id => the stored address
     */
    protected function urls( array $ids )
    {
        $ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
        if ( !$ids )
            return array();
        $rows = eZDB::instance()->arrayQuery( 'SELECT id, url FROM ezurl WHERE id IN ( ' . implode( ', ', $ids ) . ' )' );
        $urls = array();
        foreach ( (array)$rows as $row )
            $urls[(int)$row['id']] = (string)$row['url'];
        return $urls;
    }

    /**
     * @param eZDBInterface $db
     * @param string[] $values
     * @return string a list for IN ( ... ), every value escaped and quoted
     */
    protected static function inList( $db, array $values )
    {
        return implode( ', ', array_map( function ( $v ) use ( $db ) { return "'" . $db->escapeString( (string)$v ) . "'"; }, $values ) );
    }

    /**
     * The content the links name, as the reader may read it, in a fixed number of queries.
     *
     * @param int[] $nodeIds
     * @param string[] $nodeRemoteIds
     * @param int[] $objectIds
     * @param string[] $objectRemoteIds
     * @return array 'node:<id>', 'noderemote:<remote id>', 'object:<id>', 'objectremote:<remote id>' => target (see
     *               target()); a key is missing when the reader may not read the content or it does not exist
     */
    protected function targets( array $nodeIds, array $nodeRemoteIds, array $objectIds, array $objectRemoteIds )
    {
        $db = eZDB::instance();
        $nodeIds = array_values( array_unique( array_filter( array_map( 'intval', $nodeIds ) ) ) );
        $objectIds = array_values( array_unique( array_filter( array_map( 'intval', $objectIds ) ) ) );
        $nodeKeys = array();
        foreach ( $nodeIds as $id )
            $nodeKeys['node:' . $id] = $id;
        $objectKeys = array();
        foreach ( $objectIds as $id )
            $objectKeys['object:' . $id] = $id;

        // remote ids: one query per kind
        if ( $nodeRemoteIds )
        {
            foreach ( (array)$db->arrayQuery( 'SELECT node_id, remote_id FROM ezcontentobject_tree WHERE remote_id IN ( ' . self::inList( $db, $nodeRemoteIds ) . ' )' ) as $row )
            {
                $nodeKeys['noderemote:' . $row['remote_id']] = (int)$row['node_id'];
                $nodeIds[] = (int)$row['node_id'];
            }
        }
        if ( $objectRemoteIds )
        {
            foreach ( (array)$db->arrayQuery( 'SELECT id, remote_id FROM ezcontentobject WHERE remote_id IN ( ' . self::inList( $db, $objectRemoteIds ) . ' )' ) as $row )
            {
                $objectKeys['objectremote:' . $row['remote_id']] = (int)$row['id'];
                $objectIds[] = (int)$row['id'];
            }
        }

        // the main nodes of the objects: one query
        $mainNodes = array();
        $objectIds = array_values( array_unique( $objectIds ) );
        if ( $objectIds )
        {
            foreach ( (array)$db->arrayQuery( 'SELECT node_id, contentobject_id FROM ezcontentobject_tree WHERE node_id = main_node_id AND contentobject_id IN ( '
                                              . implode( ', ', $objectIds ) . ' )' ) as $row )
            {
                $mainNodes[(int)$row['contentobject_id']] = (int)$row['node_id'];
                $nodeIds[] = (int)$row['node_id'];
            }
        }

        // the nodes: one query; their objects: one query (later object() calls read the object cache)
        $nodes = array();
        $nodeIds = array_values( array_unique( $nodeIds ) );
        if ( $nodeIds )
        {
            $fetched = eZContentObjectTreeNode::fetch( $nodeIds );
            foreach ( is_array( $fetched ) ? $fetched : ( $fetched ? array( $fetched ) : array() ) as $node )
            {
                if ( $node instanceof eZContentObjectTreeNode )
                    $nodes[(int)$node->attribute( 'node_id' )] = $node;
            }
        }
        $objects = array();
        $allObjectIds = $objectIds;
        foreach ( $nodes as $node )
            $allObjectIds[] = (int)$node->attribute( 'contentobject_id' );
        $allObjectIds = array_values( array_unique( array_filter( $allObjectIds ) ) );
        if ( $allObjectIds )
        {
            foreach ( (array)eZContentObject::fetchIDArray( $allObjectIds ) as $object )
            {
                if ( $object instanceof eZContentObject )
                    $objects[(int)$object->attribute( 'id' )] = $object;
            }
        }

        // which the reader may read
        $readable = array();
        foreach ( $nodeKeys as $key => $nodeId )
        {
            if ( isset( $nodes[$nodeId] ) && $nodes[$nodeId]->canRead() )
                $readable[$key] = $nodes[$nodeId];
        }
        foreach ( $objectKeys as $key => $objectId )
        {
            $object = isset( $objects[$objectId] ) ? $objects[$objectId] : null;
            if ( !$object || (int)$object->attribute( 'status' ) !== eZContentObject::STATUS_PUBLISHED || !$object->canRead() )
                continue;
            if ( isset( $mainNodes[$objectId] ) && isset( $nodes[$mainNodes[$objectId]] ) )
                $readable[$key] = $nodes[$mainNodes[$objectId]];
        }

        // the URL aliases of all of them: two queries
        if ( $readable && method_exists( 'eZURLAliasML', 'primePathsForNodes' ) )
            eZURLAliasML::primePathsForNodes( array_values( $readable ) );

        $targets = array();
        foreach ( $readable as $key => $node )
        {
            $objectId = (int)$node->attribute( 'contentobject_id' );
            $targets[$key] = $this->target( $node, isset( $objects[$objectId] ) ? $objects[$objectId] : null );
        }
        return $targets;
    }

    /**
     * @param eZContentObjectTreeNode $node a node the reader may read
     * @param eZContentObject|null $object its object
     * @return array array( nodeId, objectId, nodeRemoteId, objectRemoteId, urlAlias, tags )
     */
    protected function target( eZContentObjectTreeNode $node, $object )
    {
        $location = new expGraphQLLocation( $node );
        return array(
            'nodeId' => (int)$node->attribute( 'node_id' ),
            'objectId' => (int)$node->attribute( 'contentobject_id' ),
            'nodeRemoteId' => (string)$node->attribute( 'remote_id' ),
            'objectRemoteId' => $object instanceof eZContentObject ? (string)$object->attribute( 'remote_id' ) : '',
            'urlAlias' => $location->urlAlias(),
            'tags' => $location->cacheTags(),
        );
    }
}

?>
