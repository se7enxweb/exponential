<?php
/**
 * The links of a rich text field (RichText.links): every <link> of the stored XML with what a front end needs to
 * render it. The stored XML names an external address by an entry of the table ezurl (url_id) and content by its node
 * or object id (or a remote id, in imported XML), so the XML alone cannot be rendered. Each link is resolved as the
 * site's own output handler (eZXHTMLXMLOutput::initHandlerLink()) resolves it, with the reader's rights:
 *
 *   - url_id, href: the address of ezurl or of the attribute, when it is http, https, mailto, tel or relative
 *     (anything else, javascript: above all, gives null); a relative address is made an address of the siteaccess
 *   - node_id, object_id, node_remote_id, object_remote_id: the URL alias of the node (of the main node of an object)
 *     in the current siteaccess, or content/view/<view>/<node> when the link names a view; null when the reader may
 *     not read it or it does not exist
 *   - anchor_name: added after a #, or the whole href of a link to a part of the same page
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
     * An external address a front end may link to: http, https, mailto, tel or relative (no scheme). Entities,
     * spaces and control characters do not hide a scheme (the same reading as eZXMLOutputHandler::isUnsafeURL()).
     *
     * @param string|null $url
     * @return string|null the address, or null when it is empty or has another scheme (javascript:, data: ...)
     */
    public static function safeUrl( $url )
    {
        $url = trim( (string)$url );
        if ( $url === '' )
            return null;
        $decoded = html_entity_decode( html_entity_decode( $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $decoded = preg_replace( '/[\x00-\x20\x7F]+/', '', $decoded );
        if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', (string)$decoded, $m ) )
            return in_array( strtolower( $m[1] ), self::SCHEMES, true ) ? $url : null;
        if ( preg_match( '/^[^\/?#]*:/', (string)$decoded ) )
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
        foreach ( $links as $link )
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
        $nodes = $nodeIds || $nodeRemoteIds ? $this->nodeTargets( array_keys( $nodeIds ), array_map( 'strval', array_keys( $nodeRemoteIds ) ) ) : array();
        $objects = $objectIds || $objectRemoteIds ? $this->objectTargets( array_keys( $objectIds ), array_map( 'strval', array_keys( $objectRemoteIds ) ) ) : array();

        $result = array();
        foreach ( $links as $link )
        {
            $out = array( 'urlId' => $link['urlId'], 'url' => null, 'nodeId' => $link['nodeId'], 'objectId' => $link['objectId'],
                          'nodeRemoteId' => $link['nodeRemoteId'], 'objectRemoteId' => $link['objectRemoteId'], 'href' => null,
                          'anchor' => $link['anchor'] );
            $target = null;
            $internal = false;
            if ( $link['urlId'] !== null )
            {
                $out['url'] = self::safeUrl( isset( $urls[$link['urlId']] ) ? $urls[$link['urlId']] : null );
                $out['href'] = $this->externalHref( $out['url'] );
            }
            elseif ( $link['nodeId'] !== null )
            {
                $internal = true;
                $target = isset( $nodes['id:' . $link['nodeId']] ) ? $nodes['id:' . $link['nodeId']] : null;
            }
            elseif ( $link['objectId'] !== null )
            {
                $internal = true;
                $target = isset( $objects['id:' . $link['objectId']] ) ? $objects['id:' . $link['objectId']] : null;
            }
            elseif ( $link['href'] !== null )
            {
                $out['url'] = self::safeUrl( $link['href'] );
                $out['href'] = $this->externalHref( $out['url'] );
            }
            elseif ( $link['nodeRemoteId'] !== null )
            {
                $internal = true;
                $key = 'remote:' . $link['nodeRemoteId'];
                $target = isset( $nodes[$key] ) ? $nodes[$key] : null;
            }
            elseif ( $link['objectRemoteId'] !== null )
            {
                $internal = true;
                $key = 'remote:' . $link['objectRemoteId'];
                $target = isset( $objects[$key] ) ? $objects[$key] : null;
            }
            elseif ( $link['anchor'] !== null )
            {
                // a link to a part of the same page
                $out['href'] = '#' . $link['anchor'];
                $result[] = $out;
                continue;
            }

            if ( $internal && is_array( $target ) )
            {
                // what the stored XML does not name is completed from the content the reader may read
                foreach ( array( 'nodeId', 'objectId', 'nodeRemoteId', 'objectRemoteId' ) as $key )
                {
                    if ( $out[$key] === null && isset( $target[$key] ) && $target[$key] !== '' )
                        $out[$key] = $target[$key];
                }
                $path = $link['view'] !== null ? 'content/view/' . $link['view'] . '/' . (int)$target['nodeId'] : (string)$target['urlAlias'];
                $out['href'] = (string)call_user_func( $this->siteUrl, $path );
                if ( isset( $target['tags'] ) )
                    $this->cacheTags = array_merge( $this->cacheTags, (array)$target['tags'] );
            }
            if ( $out['href'] !== null && $link['anchor'] !== null )
                $out['href'] .= '#' . $link['anchor'];
            $result[] = $out;
        }
        $this->cacheTags = array_values( array_unique( $this->cacheTags ) );
        return $result;
    }

    /**
     * @return string[] the purge tags of the locations the resolved links show the URL alias of
     */
    public function cacheTags()
    {
        return $this->cacheTags;
    }

    /**
     * @param string|null $url a safe external address (safeUrl())
     * @return string|null an address with a scheme, // or # as it is; a relative one in the current siteaccess
     *                     (as the template operator ezurl makes it in the site's link.tpl)
     */
    protected function externalHref( $url )
    {
        if ( $url === null )
            return null;
        if ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) || substr( $url, 0, 2 ) === '//' || $url[0] === '#' )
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
     * The nodes the reader may read, by id and by remote id.
     *
     * @param int[] $ids
     * @param string[] $remoteIds
     * @return array 'id:<node id>' or 'remote:<remote id>' => target (see target())
     */
    protected function nodeTargets( array $ids, array $remoteIds )
    {
        $targets = array();
        $ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
        if ( $ids )
        {
            $nodes = eZContentObjectTreeNode::fetch( $ids );
            foreach ( is_array( $nodes ) ? $nodes : ( $nodes ? array( $nodes ) : array() ) as $node )
            {
                $target = $this->target( $node );
                if ( $target )
                    $targets['id:' . $target['nodeId']] = $target;
            }
        }
        foreach ( $remoteIds as $remoteId )
        {
            $target = $this->target( eZContentObjectTreeNode::fetchByRemoteID( (string)$remoteId ) );
            if ( $target )
                $targets['remote:' . $remoteId] = $target;
        }
        return $targets;
    }

    /**
     * The objects the reader may read (published, with a main node), by id and by remote id.
     *
     * @param int[] $ids
     * @param string[] $remoteIds
     * @return array 'id:<object id>' or 'remote:<remote id>' => target (see target())
     */
    protected function objectTargets( array $ids, array $remoteIds )
    {
        $objects = array();
        $ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
        if ( $ids )
        {
            foreach ( (array)eZContentObject::fetchIDArray( $ids ) as $object )
            {
                if ( $object instanceof eZContentObject )
                    $objects['id:' . (int)$object->attribute( 'id' )] = $object;
            }
        }
        foreach ( $remoteIds as $remoteId )
        {
            $object = eZContentObject::fetchByRemoteID( (string)$remoteId );
            if ( $object instanceof eZContentObject )
                $objects['remote:' . $remoteId] = $object;
        }
        $targets = array();
        foreach ( $objects as $key => $object )
        {
            if ( (int)$object->attribute( 'status' ) !== eZContentObject::STATUS_PUBLISHED || !$object->canRead() )
                continue;
            $target = $this->target( $object->attribute( 'main_node' ), false );
            if ( $target )
                $targets[$key] = $target;
        }
        return $targets;
    }

    /**
     * @param eZContentObjectTreeNode|null $node
     * @param bool $checkRead false when the reader's right on the object was checked already
     * @return array|null array( nodeId, objectId, nodeRemoteId, objectRemoteId, urlAlias, tags ), null when the reader
     *                    may not read the node
     */
    protected function target( $node, $checkRead = true )
    {
        if ( !$node instanceof eZContentObjectTreeNode || ( $checkRead && !$node->canRead() ) )
            return null;
        $object = $node->object();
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
