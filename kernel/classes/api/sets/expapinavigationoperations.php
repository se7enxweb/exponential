<?php
/**
 * The set navigation (doc/eng-us/headless/navigation.md): the menus and the breadcrumb a front end draws, as the
 * requester may read them.
 *
 *   GET /api/content/v1/navigation/menu         navigationMenu        the tree below a node, a few levels deep
 *   GET /api/content/v1/navigation/breadcrumb   navigationBreadcrumb  the path from the site's root to a node
 *
 * The menu takes the classes of menu.ini [MenuContentSettings] (TopIdentifierList[] for kind top, LeftIdentifierList[]
 * for kind left) or the classes asked for, in the order the parent sorts its children, hidden nodes as the siteaccess
 * shows them (site.ini [SiteAccessSettings] ShowHiddenNodes). Both start at the siteaccess's content root
 * (content.ini [NodeSettings] RootNode) unless told otherwise, and leave out what the requester may not read.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiNavigationOperations implements expApiOperationProvider
{
    /** Children per level at most */
    const MAX_CHILDREN = 100;

    public function set()
    {
        return 'navigation';
    }

    public function description()
    {
        return 'Menus and the breadcrumb, as the requester may read them.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $item = array( 'nodeId' => array( 'type' => 'integer' ), 'name' => array( 'type' => 'string' ),
                       'url' => array( 'type' => 'string', 'description' => 'The address of the node in this siteaccess, from the root ("/" for the root).' ),
                       'classIdentifier' => array( 'type' => 'string' ) );
        return array(
            'NavigationMenuItem' => array( 'type' => 'object', 'required' => array_merge( array_keys( $item ), array( 'hasChildren', 'children' ) ),
                                           'properties' => $item + array(
                                               'hasChildren' => array( 'type' => 'boolean', 'description' => 'It has menu children, also below the depth asked for.' ),
                                               'children' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/NavigationMenuItem' ) ) ) ),
            'NavigationMenu' => array( 'type' => 'object', 'required' => array( 'rootNodeId', 'items' ),
                                       'properties' => array( 'rootNodeId' => array( 'type' => 'integer' ),
                                                              'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/NavigationMenuItem' ) ) ) ),
            'NavigationCrumb' => array( 'type' => 'object', 'required' => array_keys( $item ), 'properties' => $item ),
            'NavigationBreadcrumb' => array( 'type' => 'object', 'required' => array( 'items' ),
                                             'properties' => array( 'items' => array( 'type' => 'array', 'description' => 'From the root to the node.',
                                                                                      'items' => array( '$ref' => '#/components/schemas/NavigationCrumb' ) ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'navigation.menu', 'http' => array( 'GET', '/menu' ),
                   'summary' => 'The menu below a node (the site\'s root by default), up to four levels, as the parent sorts its children.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'rootNodeId' => array( 'type' => 'integer', 'minimum' => 1 ),
                       'kind' => array( 'type' => 'string', 'enum' => array( 'top', 'left', 'all' ), 'default' => 'top',
                                        'description' => 'top or left: the classes of menu.ini [MenuContentSettings]; all: every class.' ),
                       'classes' => array( 'type' => 'array', 'maxItems' => 50, 'items' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9_]{1,100}$' ),
                                           'description' => 'These classes instead of the kind\'s.' ),
                       'depth' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 4, 'default' => 1 ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_CHILDREN, 'default' => 50, 'description' => 'Children per level at most.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/NavigationMenu' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'menu' ) ),
            array( 'id' => 'navigation.breadcrumb', 'http' => array( 'GET', '/breadcrumb' ), 'summary' => 'The path from the site\'s root to a node, as the requester may read it.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/NavigationBreadcrumb' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'breadcrumb' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * The ancestors of a path between the root and the node (pure): the node ids of path_string from the root on.
     *
     * @param string $pathString /1/2/60/61/
     * @param int $rootNodeId
     * @return int[] from the root to the node; empty when the node is not at or below the root
     */
    public static function trail( $pathString, $rootNodeId )
    {
        $ids = array_values( array_map( 'intval', array_filter( explode( '/', (string)$pathString ), 'strlen' ) ) );
        $at = array_search( (int)$rootNodeId, $ids, true );
        return $at === false ? array() : array_slice( $ids, $at );
    }

    /**
     * @param string $alias a node's url_alias
     * @return string the address from the root of the siteaccess
     */
    public static function url( $alias )
    {
        return '/' . ltrim( (string)$alias, '/' );
    }

    // ------------------------------------------------------------------ handlers

    /** @return int the content root of the siteaccess */
    protected static function rootNodeId()
    {
        return max( 1, (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'RootNode' ) );
    }

    /** @return string[] the classes of a menu kind */
    protected static function classesOf( array $input )
    {
        if ( !empty( $input['classes'] ) )
            return array_values( array_unique( array_map( 'strval', $input['classes'] ) ) );
        $kind = isset( $input['kind'] ) ? (string)$input['kind'] : 'top';
        if ( $kind === 'all' )
            return array();
        $ini = eZINI::instance( 'menu.ini' );
        $name = $kind === 'left' ? 'LeftIdentifierList' : 'TopIdentifierList';
        return $ini->hasVariable( 'MenuContentSettings', $name ) ? array_values( array_filter( (array)$ini->variable( 'MenuContentSettings', $name ), 'strlen' ) ) : array();
    }

    protected static function item( eZContentObjectTreeNode $node )
    {
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'name' => (string)$node->attribute( 'name' ),
                      'url' => (int)$node->attribute( 'node_id' ) === self::rootNodeId() ? '/' : self::url( $node->attribute( 'url_alias' ) ),
                      'classIdentifier' => (string)$node->attribute( 'class_identifier' ) );
    }

    protected static function children( eZContentObjectTreeNode $parent, array $classes, $limit )
    {
        $params = array( 'Depth' => 1, 'Limit' => $limit, 'SortBy' => $parent->attribute( 'sort_array' ) );
        if ( $classes )
            $params += array( 'ClassFilterType' => 'include', 'ClassFilterArray' => $classes );
        return (array)eZContentObjectTreeNode::subTreeByNodeID( $params, (int)$parent->attribute( 'node_id' ) );
    }

    protected static function level( eZContentObjectTreeNode $parent, array $classes, $depth, $limit, expApiOperationCall $call )
    {
        $items = array();
        foreach ( self::children( $parent, $classes, $limit ) as $child )
        {
            $call->addTags( array( 'l' . (int)$child->attribute( 'node_id' ) ) );
            $children = $depth > 1 ? self::level( $child, $classes, $depth - 1, $limit, $call ) : array();
            $hasChildren = $children ? true : (bool)self::children( $child, $classes, 1 );
            $items[] = self::item( $child ) + array( 'hasChildren' => $hasChildren, 'children' => $children );
        }
        return $items;
    }

    public static function menu( array $input, expApiOperationCall $call )
    {
        $rootId = isset( $input['rootNodeId'] ) ? (int)$input['rootNodeId'] : self::rootNodeId();
        $root = eZContentObjectTreeNode::fetch( $rootId );
        if ( !$root instanceof eZContentObjectTreeNode || !$root->canRead() )
            throw new expApiProblem( 404, "There is no node $rootId." );
        $call->addTags( array( 'pl' . $rootId, 'l' . $rootId ) );
        return array( 'rootNodeId' => $rootId,
                      'items' => self::level( $root, self::classesOf( $input ), isset( $input['depth'] ) ? (int)$input['depth'] : 1,
                                              isset( $input['limit'] ) ? (int)$input['limit'] : 50, $call ) );
    }

    public static function breadcrumb( array $input, expApiOperationCall $call )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$input['nodeId'] );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            throw new expApiProblem( 404, 'There is no node ' . (int)$input['nodeId'] . '.' );
        $trail = self::trail( (string)$node->attribute( 'path_string' ), self::rootNodeId() );
        if ( !$trail )
            $trail = array( (int)$node->attribute( 'node_id' ) );
        $items = array();
        foreach ( $trail as $id )
        {
            $step = $id === (int)$node->attribute( 'node_id' ) ? $node : eZContentObjectTreeNode::fetch( $id );
            // an ancestor the requester may not read is left out, its name included
            if ( $step instanceof eZContentObjectTreeNode && ( $step === $node || $step->canRead() ) )
                $items[] = self::item( $step );
            $call->addTags( array( 'l' . $id ) );
        }
        return array( 'items' => $items );
    }
}

?>
