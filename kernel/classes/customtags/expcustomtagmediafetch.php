<?php
/**
 * Safe fetches of the media custom tags (template fetch functions of the customtag module, kernel/customtag/
 * function_definition.php): an image, a file, or the images and files below a folder, as plain arrays a tag
 * template prints with |wash. Only nodes the current user may read are returned; nothing is fetched without a
 * database connection (a tag then renders its empty state).
 *
 *   fetch( 'customtag', 'media_image', hash( 'node_id', 42, 'alias', 'large' ) )
 *       url, width, height, full_url (the original), alt, name, node_url; false when there is no readable image
 *   fetch( 'customtag', 'media_images', hash( 'parent_node_id', 42, 'alias', 'medium', 'limit', 24 ) )
 *       the images of the children, in the folder's sort order
 *   fetch( 'customtag', 'media_file', hash( 'node_id', 42 ) )
 *       url (the download address), name, filename, mime, size, node_url, poster (an image of the node or false);
 *       with 'kind' only a file of that kind
 *   fetch( 'customtag', 'media_files', hash( 'parent_node_id', 42, 'kind', 'audio', 'limit', 50 ) )
 *       the files of the children; kind audio, video, image, pdf or '' for any
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagMediaFetch
{
    /** The image aliases a tag may ask for */
    const ALIASES = array( 'reference', 'small', 'tiny', 'medium', 'large', 'original' );

    /** The most children a list fetch returns */
    const MAX_LIMIT = 100;

    /**
     * Test data used instead of the database: array( 'image' => array(...), 'file' => array(...) ). A list fetch
     * returns three of them. Null in production.
     *
     * @var array|null
     */
    public static $fixtures = null;

    public static function fetchImage( $nodeId, $alias = 'large' )
    {
        return array( 'result' => self::image( $nodeId, $alias ) );
    }

    public static function fetchImages( $parentNodeId, $alias = 'medium', $limit = 24 )
    {
        return array( 'result' => self::images( $parentNodeId, $alias, $limit ) );
    }

    public static function fetchFile( $nodeId, $kind = '' )
    {
        return array( 'result' => self::file( $nodeId, $kind ) );
    }

    public static function fetchFiles( $parentNodeId, $kind = '', $limit = 50 )
    {
        return array( 'result' => self::files( $parentNodeId, $kind, $limit ) );
    }

    /**
     * @param int $nodeId
     * @param string $alias
     * @return array|false
     */
    public static function image( $nodeId, $alias = 'large' )
    {
        $nodeId = (int)$nodeId;
        if ( $nodeId <= 0 )
            return false;
        if ( self::$fixtures !== null )
            return isset( self::$fixtures['image'] ) ? self::$fixtures['image'] : false;
        if ( expCustomTagSample::isNode( $nodeId ) )
            return expCustomTagSample::image();
        $node = self::readableNode( $nodeId );
        return $node ? self::imageOfNode( $node, $alias ) : false;
    }

    /**
     * @param int $parentNodeId
     * @param string $alias
     * @param int $limit
     * @return array
     */
    public static function images( $parentNodeId, $alias = 'medium', $limit = 24 )
    {
        $parentNodeId = (int)$parentNodeId;
        if ( $parentNodeId <= 0 )
            return array();
        if ( self::$fixtures !== null )
            return isset( self::$fixtures['image'] ) ? array_fill( 0, 3, self::$fixtures['image'] ) : array();
        if ( expCustomTagSample::isNode( $parentNodeId ) )
            return array_fill( 0, 3, expCustomTagSample::image() );
        $images = array();
        foreach ( self::children( $parentNodeId, $limit ) as $child )
        {
            $image = self::imageOfNode( $child, $alias );
            if ( $image )
                $images[] = $image;
        }
        return $images;
    }

    /**
     * @param int $nodeId
     * @param string $kind audio, video, image, pdf or '' for any file; a file of another kind gives false
     * @return array|false
     */
    public static function file( $nodeId, $kind = '' )
    {
        $nodeId = (int)$nodeId;
        if ( $nodeId <= 0 )
            return false;
        if ( self::$fixtures !== null )
            return isset( self::$fixtures['file'] ) ? self::$fixtures['file'] : false;
        if ( expCustomTagSample::isNode( $nodeId ) )
            return expCustomTagSample::file( $kind );
        $node = self::readableNode( $nodeId );
        $file = $node ? self::fileOfNode( $node ) : false;
        return $file && self::isKind( $file['mime'], $kind ) ? $file : false;
    }

    /**
     * @param int $parentNodeId
     * @param string $kind audio, video, image, pdf or '' for any file
     * @param int $limit
     * @return array
     */
    public static function files( $parentNodeId, $kind = '', $limit = 50 )
    {
        $parentNodeId = (int)$parentNodeId;
        if ( $parentNodeId <= 0 )
            return array();
        if ( self::$fixtures !== null )
            return isset( self::$fixtures['file'] ) ? array_fill( 0, 3, self::$fixtures['file'] ) : array();
        if ( expCustomTagSample::isNode( $parentNodeId ) )
            return array_fill( 0, 3, expCustomTagSample::file( $kind ) );
        $files = array();
        foreach ( self::children( $parentNodeId, $limit ) as $child )
        {
            $file = self::fileOfNode( $child );
            if ( $file && self::isKind( $file['mime'], $kind ) )
                $files[] = $file;
        }
        return $files;
    }

    /**
     * True when a MIME type belongs to a kind.
     *
     * @param string $mime
     * @param string $kind audio, video, image, pdf or ''
     * @return bool
     */
    public static function isKind( $mime, $kind )
    {
        $mime = strtolower( (string)$mime );
        switch ( (string)$kind )
        {
            case '': return true;
            case 'pdf': return $mime === 'application/pdf';
            case 'audio': case 'video': case 'image': return strpos( $mime, $kind . '/' ) === 0;
        }
        return false;
    }

    /**
     * A node the current user may read, null otherwise or without a database.
     *
     * @param int $nodeId
     * @return eZContentObjectTreeNode|null
     */
    protected static function readableNode( $nodeId )
    {
        if ( !self::hasDatabase() )
            return null;
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        return $node instanceof eZContentObjectTreeNode && $node->canRead() ? $node : null;
    }

    /**
     * The readable children of a node in its sort order.
     *
     * @param int $parentNodeId
     * @param int $limit
     * @return eZContentObjectTreeNode[]
     */
    protected static function children( $parentNodeId, $limit )
    {
        $parent = self::readableNode( $parentNodeId );
        if ( !$parent )
            return array();
        $limit = max( 1, min( self::MAX_LIMIT, (int)$limit ) );
        $children = eZContentObjectTreeNode::subTreeByNodeID( array( 'Depth' => 1, 'DepthOperator' => 'eq', 'Limit' => $limit,
                                                                     'SortBy' => $parent->attribute( 'sort_array' ) ), $parent->attribute( 'node_id' ) );
        return is_array( $children ) ? $children : array();
    }

    /**
     * @return bool
     */
    protected static function hasDatabase()
    {
        if ( !class_exists( 'eZDB' ) || !eZDB::hasInstance() )
            return false;
        $db = eZDB::instance();
        return $db && $db->isConnected();
    }

    /**
     * The first image attribute of a node.
     *
     * @param eZContentObjectTreeNode $node
     * @param string $alias
     * @return array|false
     */
    protected static function imageOfNode( eZContentObjectTreeNode $node, $alias )
    {
        $alias = in_array( $alias, self::ALIASES, true ) ? $alias : 'large';
        foreach ( $node->dataMap() as $attribute )
        {
            if ( $attribute->attribute( 'data_type_string' ) !== 'ezimage' || !$attribute->hasContent() )
                continue;
            $handler = $attribute->content();
            $variant = $handler->imageAlias( $alias );
            $original = $handler->imageAlias( 'original' );
            if ( !$variant || empty( $variant['url'] ) )
                continue;
            $alt = isset( $variant['alternative_text'] ) ? (string)$variant['alternative_text'] : '';
            return array( 'url' => self::address( $variant['url'] ),
                          'width' => isset( $variant['width'] ) ? (int)$variant['width'] : 0,
                          'height' => isset( $variant['height'] ) ? (int)$variant['height'] : 0,
                          'full_url' => $original && !empty( $original['url'] ) ? self::address( $original['url'] ) : self::address( $variant['url'] ),
                          'alt' => $alt,
                          'name' => (string)$node->attribute( 'name' ),
                          'node_url' => self::address( $node->attribute( 'url_alias' ) ) );
        }
        return false;
    }

    /**
     * The first binary file or media attribute of a node.
     *
     * @param eZContentObjectTreeNode $node
     * @return array|false
     */
    protected static function fileOfNode( eZContentObjectTreeNode $node )
    {
        foreach ( $node->dataMap() as $attribute )
        {
            if ( !in_array( $attribute->attribute( 'data_type_string' ), array( 'ezbinaryfile', 'ezmedia' ), true ) || !$attribute->hasContent() )
                continue;
            $content = $attribute->content();
            if ( !is_object( $content ) )
                continue;
            $filename = (string)$content->attribute( 'original_filename' );
            $path = 'content/download/' . (int)$attribute->attribute( 'contentobject_id' ) . '/' . (int)$attribute->attribute( 'id' ) .
                    '/file/' . rawurlencode( $filename );
            return array( 'url' => self::address( $path ),
                          'name' => (string)$node->attribute( 'name' ),
                          'filename' => $filename,
                          'mime' => (string)$content->attribute( 'mime_type' ),
                          'size' => (int)$content->attribute( 'filesize' ),
                          'node_url' => self::address( $node->attribute( 'url_alias' ) ),
                          'poster' => self::imageOfNode( $node, 'large' ) );
        }
        return false;
    }

    /**
     * A site address of a path, through eZURI (index directory, CDN rules).
     *
     * @param string $path
     * @return string
     */
    protected static function address( $path )
    {
        $path = (string)$path;
        if ( class_exists( 'eZURI' ) )
            eZURI::transformURI( $path, true );
        return $path;
    }
}
