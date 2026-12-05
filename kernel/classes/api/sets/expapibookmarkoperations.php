<?php
/**
 * The set bookmarks (doc/eng-us/headless/bookmarks.md): the signed-in user's bookmarks of content (the "My bookmarks"
 * of the administration and of content/browse, eZContentBrowseBookmark), with their folders.
 *
 *   GET    /api/content/v1/bookmarks/bookmarks        bookmarksList     the bookmarks, all or of one folder
 *   GET    /api/content/v1/bookmarks/folders          bookmarksFolders  the folders
 *   POST   /api/content/v1/bookmarks/bookmarks        bookmarksAdd      bookmark a node, optionally in a folder
 *   DELETE /api/content/v1/bookmarks/bookmarks/{id}   bookmarksRemove   remove a bookmark
 *
 * The user's own only, never a public request. A bookmark of a node the user may no longer read is answered with
 * readable: false and without its address. Saved searches are the set search's; folders are kept in the
 * administration (and the ezjscore functions expbookmark::*).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiBookmarkOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'bookmarks';
    }

    public function description()
    {
        return 'The signed-in user\'s bookmarks of content, with their folders.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'eZContentBrowseBookmark' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        return array(
            'BookmarksBookmark' => array( 'type' => 'object', 'required' => array( 'id', 'kind', 'nodeId', 'name', 'folderId', 'readable', 'url' ),
                                          'properties' => array( 'id' => $int,
                                                                 'kind' => array( 'type' => 'string', 'enum' => array( 'node', 'view' ), 'description' => 'view: a system page of the administration.' ),
                                                                 'nodeId' => array( 'type' => array( 'integer', 'null' ) ), 'name' => $string,
                                                                 'folderId' => array( 'type' => 'integer', 'description' => '0: the top level.' ),
                                                                 'readable' => array( 'type' => 'boolean', 'description' => 'The user may read the node now.' ),
                                                                 'url' => array( 'type' => array( 'string', 'null' ), 'description' => 'The node\'s address from the root of the siteaccess.' ) ) ),
            'BookmarksBookmarks' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                           'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                                  'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/BookmarksBookmark' ) ) ) ),
            'BookmarksFolder' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'parentId' ),
                                        'properties' => array( 'id' => $int, 'name' => $string, 'parentId' => $int ) ),
            'BookmarksFolders' => array( 'type' => 'object', 'required' => array( 'items' ),
                                         'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/BookmarksFolder' ) ) ) ),
        );
    }

    public function operations()
    {
        $bookmark = array( '$ref' => '#/components/schemas/BookmarksBookmark' );
        return array(
            array( 'id' => 'bookmarks.list', 'http' => array( 'GET', '/bookmarks' ), 'summary' => 'The user\'s bookmarks: all of them, or those of one folder (0: the top level).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'folderId' => array( 'type' => 'integer', 'minimum' => 0 ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 50 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/BookmarksBookmarks' ), 'policy' => 'user', 'internal' => true, 'handler' => array( __CLASS__, 'listBookmarks' ) ),
            array( 'id' => 'bookmarks.folders', 'http' => array( 'GET', '/folders' ), 'summary' => 'The user\'s bookmark folders.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/BookmarksFolders' ), 'policy' => 'user', 'internal' => true, 'handler' => array( __CLASS__, 'folders' ) ),
            array( 'id' => 'bookmarks.add', 'kind' => 'mutation', 'http' => array( 'POST', '/bookmarks' ), 'summary' => 'Bookmarks a node the user may read, optionally in one of their folders.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ), 'folderId' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => $bookmark, 'policy' => 'user', 'internal' => true, 'scope' => 'read', 'handler' => array( __CLASS__, 'add' ) ),
            array( 'id' => 'bookmarks.remove', 'kind' => 'mutation', 'http' => array( 'DELETE', '/bookmarks/{id}' ), 'summary' => 'Removes one of the user\'s bookmarks.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/BookmarksBookmarks' ), 'policy' => 'user', 'internal' => true, 'scope' => 'read',
                   'handler' => array( __CLASS__, 'remove' ) ),
        );
    }

    protected static function me( expApiOperationCall $call )
    {
        return (int)$call->user->attribute( 'contentobject_id' );
    }

    /**
     * A bookmark as answered.
     */
    public static function answer( eZContentBrowseBookmark $bookmark )
    {
        $nodeId = (int)$bookmark->attribute( 'node_id' );
        $node = $nodeId > 0 ? eZContentObjectTreeNode::fetch( $nodeId ) : null;
        $readable = $node instanceof eZContentObjectTreeNode && $node->canRead();
        return array( 'id' => (int)$bookmark->attribute( 'id' ), 'kind' => $nodeId > 0 ? 'node' : 'view', 'nodeId' => $nodeId > 0 ? $nodeId : null,
                      'name' => (string)$bookmark->attribute( 'name' ), 'folderId' => (int)$bookmark->attribute( 'folder_id' ), 'readable' => $readable,
                      'url' => $readable ? '/' . ltrim( (string)$node->attribute( 'url_alias' ), '/' ) : null );
    }

    public static function listBookmarks( array $input, expApiOperationCall $call )
    {
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 50;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        if ( isset( $input['folderId'] ) )
        {
            $folder = (int)$input['folderId'];
            if ( $folder > 0 && !eZContentBrowseBookmarkFolder::fetchForUser( self::me( $call ), $folder ) )
                throw new expApiProblem( 404, "There is no bookmark folder $folder of this user." );
            $all = (array)eZContentBrowseBookmark::fetchListForUserInFolder( self::me( $call ), $folder );
            $total = count( $all );
            $page = array_slice( $all, $offset, $limit );
        }
        else
        {
            $total = (int)eZPersistentObject::count( eZContentBrowseBookmark::definition(), array( 'user_id' => self::me( $call ) ) );
            $page = (array)eZContentBrowseBookmark::fetchListForUser( self::me( $call ), $offset, $limit, false );
        }
        $items = array();
        foreach ( $page as $bookmark )
            $items[] = self::answer( $bookmark );
        return array( 'total' => $total, 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }

    public static function folders( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( (array)eZContentBrowseBookmarkFolder::fetchListForUser( self::me( $call ) ) as $folder )
            $items[] = array( 'id' => (int)$folder->attribute( 'id' ), 'name' => (string)$folder->attribute( 'name' ), 'parentId' => (int)$folder->attribute( 'parent_id' ) );
        return array( 'items' => $items );
    }

    public static function add( array $input, expApiOperationCall $call )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$input['nodeId'] );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            throw new expApiProblem( 404, 'There is no node ' . (int)$input['nodeId'] . '.' );
        $folder = isset( $input['folderId'] ) ? (int)$input['folderId'] : 0;
        if ( $folder > 0 && !eZContentBrowseBookmarkFolder::fetchForUser( self::me( $call ), $folder ) )
            throw new expApiProblem( 404, "There is no bookmark folder $folder of this user." );
        foreach ( (array)eZContentBrowseBookmark::fetchListForUser( self::me( $call ), false, false, false ) as $existing )
            if ( (int)$existing->attribute( 'node_id' ) === (int)$node->attribute( 'node_id' ) && (int)$existing->attribute( 'folder_id' ) === $folder )
                return self::answer( $existing );
        return self::answer( eZContentBrowseBookmark::createNew( self::me( $call ), (int)$node->attribute( 'node_id' ), (string)$node->attribute( 'name' ), $folder ) );
    }

    public static function remove( array $input, expApiOperationCall $call )
    {
        $bookmark = eZContentBrowseBookmark::fetch( (int)$input['id'] );
        if ( !$bookmark instanceof eZContentBrowseBookmark || (int)$bookmark->attribute( 'user_id' ) !== self::me( $call ) )
            throw new expApiProblem( 404, 'There is no bookmark ' . (int)$input['id'] . ' of this user.' );
        $bookmark->remove();
        return self::listBookmarks( array(), $call );
    }
}

?>
