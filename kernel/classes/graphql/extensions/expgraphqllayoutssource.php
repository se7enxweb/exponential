<?php
/**
 * Where the layouts schema extension (expGraphQLLayoutsExtension) reads the page builder from, and how it changes
 * it: explayouts, its layouts, zones, blocks, block parameters and collections, as plain arrays, and the drafts of
 * the layout editor through expLayoutsCoreLayoutService (explayouts_core), as the editor makes and publishes them.
 * A test extends it to answer without a database.
 *
 *   layout     id, identifier, name, type, shared, modified, status (2 published, 1 a draft), publishedId
 *   zone       id, identifier, layoutId, status, linkedLayoutId, linkedZone, sourceZoneId, sourceStatus,
 *              sourceLayoutId, sourceZone (the zone whose blocks it shows: itself, or the end of its link chain)
 *   block      id, uuid, zoneId, layoutId, parentId, position, definition, viewType, itemViewType, name, placeholder,
 *              status
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLLayoutsSource
{
    /** The status of a published layout, zone or block. */
    const PUBLISHED = 2;

    /** The status of a draft of the layout editor. */
    const DRAFT = 1;

    /**
     * @return bool explayouts is active here
     */
    public function isAvailable()
    {
        return class_exists( 'expLayoutsLayout' ) && class_exists( 'expLayoutsResolver' ) && class_exists( 'expLayoutsBlock' );
    }

    /**
     * @return bool the drafts of the layout editor can be made and published here (explayouts_core)
     */
    public function canWrite()
    {
        return $this->isAvailable() && class_exists( 'expLayoutsCoreLayoutService' ) && class_exists( 'expLayoutsBlockParameter' );
    }

    /**
     * @param expLayoutsLayout|false|null $layout
     * @param int $status the status it must have
     * @return array|null a layout of the site (not one of the administration) of that status
     */
    protected function layout( $layout, $status = self::PUBLISHED )
    {
        if ( !$layout instanceof expLayoutsLayout || (int)$layout->attribute( 'status' ) !== (int)$status )
            return null;
        $type = (string)$layout->attribute( 'layout_type' );
        if ( class_exists( 'expLayoutsLayoutType' ) && expLayoutsLayoutType::isAdminType( $type ) )
            return null;
        $answer = array( 'id' => (int)$layout->attribute( 'id' ), 'identifier' => (string)$layout->attribute( 'identifier' ),
                         'name' => (string)$layout->attribute( 'name' ), 'type' => $type, 'shared' => (bool)$layout->attribute( 'shared' ),
                         'modified' => (int)$layout->attribute( 'modified' ), 'status' => (int)$status );
        if ( (int)$status === self::DRAFT )
        {
            $published = expLayoutsLayout::fetchByIdentifier( $answer['identifier'], self::PUBLISHED );
            $answer['publishedId'] = $published instanceof expLayoutsLayout ? (int)$published->attribute( 'id' ) : null;
        }
        return $answer;
    }

    /**
     * @param int $id
     * @return array|null
     */
    public function layoutById( $id )
    {
        return $this->layout( (int)$id > 0 ? expLayoutsLayout::fetch( (int)$id ) : null );
    }

    /**
     * @param string $identifier
     * @return array|null
     */
    public function layoutByIdentifier( $identifier )
    {
        return $this->layout( expLayoutsLayout::fetchByIdentifier( (string)$identifier, self::PUBLISHED ) );
    }

    /**
     * The layout the rules of explayouts give a page of the site (the resolver, as the page itself resolves it), with
     * the page's node (pageNodeId): its dynamic collections that follow the page (the current location, the topic of
     * the page) run for that page, as they do when the page renders.
     *
     * @param string $urlAlias the URL alias of the page ('' for the front page)
     * @param int|null $nodeId the node of the page when the caller has it (Location.layout); else found by the alias
     * @return array|null
     */
    public function layoutForPath( $urlAlias, $nodeId = null )
    {
        $path = trim( (string)$urlAlias, '/' );
        $layout = $this->layout( expLayoutsResolver::resolve( $path === '' ? 'home' : $path ) );
        if ( $layout === null )
            return null;
        $layout['pageNodeId'] = (int)$nodeId > 0 ? (int)$nodeId : $this->nodeIdOfPath( $path );
        return $layout;
    }

    /**
     * @param string $path the URL alias of a page ('' for the front page)
     * @return int|null the node of the page, as the page's own dynamic collections find it
     */
    protected function nodeIdOfPath( $path )
    {
        if ( !method_exists( 'expLayoutsResolver', 'nodeFromPath' ) )
            return null;
        $node = expLayoutsResolver::nodeFromPath( $path );
        return $node instanceof eZContentObjectTreeNode ? (int)$node->attribute( 'node_id' ) : null;
    }

    /**
     * The row of a layout of the site, by the id of its published row or of its draft, or by its identifier.
     *
     * @param int|null $id
     * @param string|null $identifier
     * @return expLayoutsLayout|null
     */
    public function row( $id, $identifier )
    {
        $row = null;
        if ( $id !== null )
            $row = (int)$id > 0 ? expLayoutsLayout::fetch( (int)$id ) : null;
        else if ( (string)$identifier !== '' )
        {
            $row = expLayoutsLayout::fetchByIdentifier( (string)$identifier, self::PUBLISHED );
            if ( !$row instanceof expLayoutsLayout )
                $row = expLayoutsLayout::fetchByIdentifier( (string)$identifier, self::DRAFT );
        }
        if ( !$row instanceof expLayoutsLayout || !in_array( (int)$row->attribute( 'status' ), array( self::PUBLISHED, self::DRAFT ), true ) )
            return null;
        if ( class_exists( 'expLayoutsLayoutType' ) && expLayoutsLayoutType::isAdminType( (string)$row->attribute( 'layout_type' ) ) )
            return null;
        return $row;
    }

    /**
     * The draft of a layout of the site, by the id of its published row or of the draft, or by its identifier.
     *
     * @param int|null $id
     * @param string|null $identifier
     * @return array|null null: no such layout, or it has no draft
     */
    public function draft( $id = null, $identifier = null )
    {
        $row = $this->row( $id, $identifier );
        if ( $row === null )
            return null;
        if ( (int)$row->attribute( 'status' ) !== self::DRAFT )
            $row = expLayoutsLayout::fetchByIdentifier( (string)$row->attribute( 'identifier' ), self::DRAFT );
        return $this->layout( $row, self::DRAFT );
    }

    /**
     * @param int $id the id of a layout row (published or draft)
     * @return bool it is a layout of the site
     */
    public function exists( $id )
    {
        return $this->row( (int)$id, null ) !== null;
    }

    /**
     * The draft of a layout, else its published layout, by the id of either row.
     *
     * @param int $id
     * @return array|null
     */
    public function draftOrPublishedById( $id )
    {
        $row = $this->row( (int)$id, null );
        return $row !== null ? $this->draftOrPublished( (string)$row->attribute( 'identifier' ) ) : null;
    }

    /**
     * The draft of a layout, or the published layout when it has none (what a layout preview shows).
     *
     * @param string $identifier
     * @return array|null
     */
    public function draftOrPublished( $identifier )
    {
        $draft = $this->draft( null, $identifier );
        return $draft !== null ? $draft : $this->layoutByIdentifier( $identifier );
    }

    /**
     * @param int $layoutId
     * @param int $status the status of the layout (its zones have it)
     * @return array[] its zones
     */
    public function zones( $layoutId, $status = self::PUBLISHED )
    {
        $zones = array();
        foreach ( (array)expLayoutsZone::fetchByLayout( (int)$layoutId, (int)$status ) as $zone )
        {
            if ( !$zone instanceof expLayoutsZone )
                continue;
            $source = expLayoutsZone::resolveSource( $zone );
            if ( !$source instanceof expLayoutsZone )
                $source = $zone;
            $zones[] = array( 'id' => (int)$zone->attribute( 'id' ), 'identifier' => (string)$zone->attribute( 'identifier' ),
                              'layoutId' => (int)$zone->attribute( 'layout_id' ), 'status' => (int)$status,
                              'linkedLayoutId' => $zone->attribute( 'linked_layout_id' ) ? (int)$zone->attribute( 'linked_layout_id' ) : null,
                              'linkedZone' => $zone->attribute( 'linked_zone_identifier' ) ? (string)$zone->attribute( 'linked_zone_identifier' ) : null,
                              'sourceZoneId' => (int)$source->attribute( 'id' ), 'sourceStatus' => (int)$source->attribute( 'status' ),
                              'sourceLayoutId' => (int)$source->attribute( 'layout_id' ), 'sourceZone' => (string)$source->attribute( 'identifier' ) );
        }
        return $zones;
    }

    /**
     * @param expLayoutsBlock $block
     * @return array
     */
    protected function block( $block )
    {
        return array( 'id' => (int)$block->attribute( 'id' ), 'uuid' => $block->hasAttribute( 'uuid' ) ? (string)$block->attribute( 'uuid' ) : '',
                      'zoneId' => (int)$block->attribute( 'zone_id' ), 'layoutId' => (int)$block->attribute( 'layout_id' ),
                      'parentId' => (int)$block->attribute( 'parent_id' ), 'position' => (int)$block->attribute( 'position' ),
                      'definition' => (string)$block->attribute( 'definition_identifier' ), 'viewType' => (string)$block->attribute( 'view_type' ),
                      'itemViewType' => (string)$block->attribute( 'item_view_type' ), 'name' => (string)$block->attribute( 'name' ),
                      'placeholder' => (string)$block->attribute( 'placeholder' ), 'status' => (int)$block->attribute( 'status' ) );
    }

    /**
     * @param int $zoneId
     * @param int $status the status of the zone
     * @return array[] the blocks at the top of a zone, in their order
     */
    public function blocks( $zoneId, $status = self::PUBLISHED )
    {
        $rows = array();
        foreach ( (array)expLayoutsBlock::fetchByZone( (int)$zoneId, (int)$status ) as $block )
        {
            if ( $block instanceof expLayoutsBlock )
                $rows[] = $this->block( $block );
        }
        return self::blockTree( $rows );
    }

    /**
     * The blocks at the top of a zone with the blocks in each (childBlocks, nested), from every block of the zone: the
     * zone's one query also answers the children of its containers, as the page renderer builds them
     * (expLayoutsRenderer), so LayoutBlock.children asks nothing more. A block whose parent is not among them is left
     * out, as the renderer leaves it out.
     *
     * @param array[] $rows every block of a zone (block()), in their order
     * @return array[] the blocks at the top, each with childBlocks
     */
    public static function blockTree( array $rows )
    {
        $byParent = array();
        foreach ( $rows as $row )
            $byParent[(int)$row['parentId']][] = $row;
        $attach = function ( array $list ) use ( &$attach, $byParent ) {
            foreach ( $list as $i => $b )
                $list[$i]['childBlocks'] = isset( $byParent[(int)$b['id']] ) ? $attach( $byParent[(int)$b['id']] ) : array();
            return $list;
        };
        return isset( $byParent[0] ) ? $attach( $byParent[0] ) : array();
    }

    /**
     * @param int $blockId
     * @param int $status the status of the block
     * @return array[] the blocks in a block (a container's)
     */
    public function children( $blockId, $status = self::PUBLISHED )
    {
        $blocks = array();
        foreach ( (array)expLayoutsBlock::fetchChildren( (int)$blockId, (int)$status ) as $block )
        {
            if ( $block instanceof expLayoutsBlock )
                $blocks[] = $this->block( $block );
        }
        return $blocks;
    }

    /**
     * The parameters of several blocks at once (one query).
     *
     * @param int[] $blockIds
     * @return array block id => array( name => value )
     */
    public function parametersOf( array $blockIds )
    {
        $ids = array_values( array_unique( array_filter( array_map( 'intval', $blockIds ) ) ) );
        $answer = array_fill_keys( $ids, array() );
        if ( !$ids )
            return $answer;
        foreach ( (array)eZPersistentObject::fetchObjectList( expLayoutsBlockParameter::definition(), null, array( 'block_id' => array( $ids ) ),
                                                              array( 'id' => 'asc' ), null, false ) as $row )
            $answer[(int)$row['block_id']][(string)$row['name']] = (string)$row['value'];
        return $answer;
    }

    /**
     * The collections of several blocks at once, with their items: the items placed by hand of a manual collection
     * (two queries for all), the result of the query of a dynamic collection (dynamicResult()), for the page.
     *
     * @param int[] $blockIds
     * @param int|null $pageNodeId the node of the page the blocks are shown on (a dynamic collection that follows the
     *                             page runs for it); null: none, as before
     * @return array block id => array( type, offset, limit, nodeIds, total ) or null (no collection); total counts
     *               every item of a dynamic collection's query (for paging), the items of a manual one
     */
    public function collectionsOf( array $blockIds, $pageNodeId = null )
    {
        $ids = array_values( array_unique( array_filter( array_map( 'intval', $blockIds ) ) ) );
        $answer = array_fill_keys( $ids, null );
        if ( !$ids )
            return $answer;
        $byId = array();
        foreach ( $this->collectionRows( $ids ) as $row )
        {
            if ( isset( $answer[(int)$row['block_id']] ) )
                continue; // a block has one collection; the first
            $answer[(int)$row['block_id']] = array( 'type' => (string)$row['collection_type'], 'offset' => (int)$row['offset_value'],
                                                    'limit' => (int)$row['limit_value'], 'nodeIds' => array(), 'total' => 0 );
            // a dynamic collection is a query: run it as the page does, for the page
            if ( (string)$row['collection_type'] === 'dynamic' )
            {
                $result = $this->dynamicResult( $row, (int)$row['block_id'], $pageNodeId );
                $nodeIds = self::nodeIdsOf( $result );
                $answer[(int)$row['block_id']]['nodeIds'] = $nodeIds;
                $answer[(int)$row['block_id']]['total'] = is_array( $result ) && isset( $result['total'] ) ? max( (int)$result['total'], count( $nodeIds ) ) : count( $nodeIds );
            }
            else
                $byId[(int)$row['id']] = (int)$row['block_id'];
        }
        if ( $byId )
        {
            foreach ( $this->collectionItemRows( array_keys( $byId ) ) as $item )
            {
                $blockId = $byId[(int)$item['collection_id']];
                if ( (int)$item['value_id'] > 0 )
                {
                    $answer[$blockId]['nodeIds'][] = (int)$item['value_id'];
                    $answer[$blockId]['total']++;
                }
            }
            // a manual collection's stored offset and limit, as the page applies them (expLayoutsManualQueryHandler)
            foreach ( $byId as $blockId )
            {
                $c = $answer[$blockId];
                if ( $c['offset'] > 0 || $c['limit'] > 0 )
                    $answer[$blockId]['nodeIds'] = array_values( array_slice( $c['nodeIds'], $c['offset'], $c['limit'] > 0 ? $c['limit'] : null ) );
            }
        }
        return $answer;
    }

    /**
     * @param int[] $blockIds
     * @return array[] the rows of explayouts_collection of these blocks, by id
     */
    protected function collectionRows( array $blockIds )
    {
        return (array)eZPersistentObject::fetchObjectList( expLayoutsCollection::definition(), null, array( 'block_id' => array( $blockIds ) ),
                                                          array( 'id' => 'asc' ), null, false );
    }

    /**
     * @param int[] $collectionIds
     * @return array[] the rows of explayouts_collection_item of these collections, by position
     */
    protected function collectionItemRows( array $collectionIds )
    {
        return (array)eZPersistentObject::fetchObjectList( expLayoutsCollectionItem::definition(), null, array( 'collection_id' => array( $collectionIds ) ),
                                                          array( 'position' => 'asc', 'id' => 'asc' ), null, false );
    }

    /**
     * The items of a dynamic collection, as the content blocks of explayouts render them
     * (expLayoutsAbstractContentBlockHandler::fetchItemsFromSource()): the collection's own query
     * (expLayoutsDynamicCollection::fetch(), with its offset, limit and pinned items), else the query of the block's
     * query_type parameter (default children). The queries fetch as the current user, so a reader gets only what they
     * may read.
     *
     * The request is the API's, not the page's, so the page is set as the collection's context node
     * (expLayoutsDynamicCollection::setContextNode()) for the fetch and set back in a finally block: a collection that
     * follows the current location, excludes it or shares its topic runs for the page, and a persistent worker never
     * carries the page into the next request.
     *
     * @param array $row the collection's row (explayouts_collection)
     * @param int $blockId
     * @param int|null $pageNodeId the node of the page
     * @return array|false array( total, items ) of the query, or false
     */
    protected function dynamicResult( array $row, $blockId, $pageNodeId = null )
    {
        $context = (int)$pageNodeId > 0 ? $this->contextNode( (int)$pageNodeId ) : null;
        if ( $context !== null )
            $this->setContextNode( $context );
        try
        {
            return $this->runDynamic( $row, $blockId );
        }
        finally
        {
            if ( $context !== null )
                $this->setContextNode( null );
        }
    }

    /**
     * @param array $row the collection's row (explayouts_collection)
     * @param int $blockId
     * @return array|false array( total, items ): the collection's own query, else the query of the block's parameters
     */
    protected function runDynamic( array $row, $blockId )
    {
        if ( !class_exists( 'expLayoutsDynamicCollection' ) || !class_exists( 'expLayoutsCollection' ) )
            return false;
        $result = expLayoutsDynamicCollection::fetch( new expLayoutsCollection( $row ) );
        if ( $result === false )
        {
            $parameters = $this->parametersOf( array( $blockId ) );
            $result = self::blockQuery( isset( $parameters[$blockId] ) ? (array)$parameters[$blockId] : array() );
        }
        return $result;
    }

    /**
     * @param eZContentObjectTreeNode|null $node the page a collection is fetched for; null: the request's own again
     */
    protected function setContextNode( $node )
    {
        if ( class_exists( 'expLayoutsDynamicCollection' ) && method_exists( 'expLayoutsDynamicCollection', 'setContextNode' ) )
            expLayoutsDynamicCollection::setContextNode( $node );
    }

    /**
     * @param int $nodeId
     * @return eZContentObjectTreeNode|null the page's node, to run its collections for
     */
    protected function contextNode( $nodeId )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        return $node instanceof eZContentObjectTreeNode ? $node : null;
    }

    /**
     * The query a content block runs from its parameters when its collection has none of its own (query_type, else
     * children of parent_node_id), as expLayoutsAbstractContentBlockHandler::fetchItemsFromSource() runs it.
     *
     * @param array $parameters the block's parameters, name => value
     * @return array|false array( total, items ) or false
     */
    protected static function blockQuery( array $parameters )
    {
        $queryType = isset( $parameters['query_type'] ) && trim( (string)$parameters['query_type'] ) !== '' ? trim( (string)$parameters['query_type'] ) : 'children';
        $handler = class_exists( 'expLayoutsQueryHandlerFactory' ) ? expLayoutsQueryHandlerFactory::get( $queryType ) : null;
        if ( $handler )
        {
            if ( !isset( $parameters['node_id'] ) || (int)$parameters['node_id'] === 0 )
                $parameters['node_id'] = isset( $parameters['parent_node_id'] ) ? (int)$parameters['parent_node_id'] : 0;
            return $handler->fetch( $parameters );
        }
        $parentNodeId = isset( $parameters['parent_node_id'] ) ? (int)$parameters['parent_node_id'] : 0;
        if ( $parentNodeId <= 0 || !class_exists( 'expLayoutsSiteAPI' ) )
            return false;
        return expLayoutsSiteAPI::filterChildren( $parentNodeId, array(
            'limit' => isset( $parameters['limit'] ) ? (int)$parameters['limit'] : 10,
            'offset' => isset( $parameters['offset'] ) ? (int)$parameters['offset'] : 0,
            'class_filter' => isset( $parameters['class_filter'] ) ? trim( (string)$parameters['class_filter'] ) : '',
            'sort' => isset( $parameters['sort'] ) ? $parameters['sort'] : 'published' ) );
    }

    /**
     * @param mixed $result array( total, items ) of a query: locations, or arrays or objects with a node id
     * @return int[] the node ids of its items, in order, each once
     */
    public static function nodeIdsOf( $result )
    {
        $ids = array();
        $items = is_array( $result ) && isset( $result['items'] ) && is_array( $result['items'] ) ? $result['items'] : array();
        foreach ( $items as $item )
        {
            $id = 0;
            if ( $item instanceof eZContentObjectTreeNode )
                $id = (int)$item->attribute( 'node_id' );
            else if ( is_array( $item ) && isset( $item['node_id'] ) )
                $id = (int)$item['node_id'];
            else if ( is_object( $item ) && method_exists( $item, 'attribute' ) && method_exists( $item, 'hasAttribute' ) && $item->hasAttribute( 'node_id' ) )
                $id = (int)$item->attribute( 'node_id' );
            if ( $id > 0 && !in_array( $id, $ids, true ) )
                $ids[] = $id;
        }
        return $ids;
    }

    // ----------------------------------------------------------------------------------------------- the editor

    /**
     * Whether a user may change layouts: the policy of the layout editor, explayouts_ui_api/edit.
     *
     * @param eZUser|null $user
     * @return bool
     */
    public function mayEdit( $user )
    {
        if ( !$user instanceof eZUser || $user->isAnonymous() )
            return false;
        $access = $user->hasAccessTo( 'explayouts_ui_api', 'edit' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    /**
     * @return expLayoutsCoreLayoutService
     */
    protected function service()
    {
        return new expLayoutsCoreLayoutService();
    }

    /**
     * The draft of a layout, made from the published layout when it has none (expLayoutsCoreLayoutService::createDraft;
     * an existing draft is answered as it is).
     *
     * @param int|null $id
     * @param string|null $identifier
     * @return array|null the draft and created (bool); null: no such layout
     */
    public function createDraft( $id = null, $identifier = null )
    {
        $row = $this->row( $id, $identifier );
        if ( $row === null )
            return null;
        $existing = (int)$row->attribute( 'status' ) === self::DRAFT
                    || expLayoutsLayout::fetchByIdentifier( (string)$row->attribute( 'identifier' ), self::DRAFT ) instanceof expLayoutsLayout;
        $draft = $this->service()->createDraft( (int)$row->attribute( 'id' ) );
        $answer = $this->layout( $draft instanceof expLayoutsLayout ? $draft : null, self::DRAFT );
        return $answer === null ? null : array( 'layout' => $answer, 'created' => !$existing );
    }

    /**
     * Publishes the draft of a layout (expLayoutsCoreLayoutService::publish, which publishes a draft only).
     *
     * @param int $id the id of the draft or of the published layout
     * @return array|null the published layout; null: the layout has no draft
     */
    public function publishDraft( $id )
    {
        $draft = $this->draft( $id );
        if ( $draft === null )
            return null;
        $published = $this->service()->publish( (int)$draft['id'] );
        return $this->layout( $published instanceof expLayoutsLayout ? $published : null );
    }

    /**
     * Removes the draft of a layout (expLayoutsCoreLayoutService::discard). A layout never published has only its
     * draft, which is not removed this way.
     *
     * @param int $id the id of the draft or of the published layout
     * @return array|null the published layout; null: the layout has no draft, or no published layout to go back to
     */
    public function discardDraft( $id )
    {
        $draft = $this->draft( $id );
        if ( $draft === null || $draft['publishedId'] === null )
            return null;
        $published = $this->service()->discard( (int)$draft['id'] );
        return $this->layout( $published instanceof expLayoutsLayout ? $published : null );
    }

    /**
     * A block of the draft of a layout: by its id, or by its uuid (the same in the draft and the published layout). An
     * id of the published layout's block names the draft's block of the same uuid.
     *
     * @param array $draft of draft()
     * @param int|null $blockId
     * @param string|null $uuid
     * @return array|null the block, and owner: own (a block of the draft), linked (a block another layout owns, shown
     *                    through a linked zone or a shared layout); null: not there
     */
    public function draftBlock( array $draft, $blockId, $uuid )
    {
        $block = null;
        if ( $uuid !== null && (string)$uuid !== '' )
            $block = self::blockByUuid( (int)$draft['id'], (string)$uuid );
        else if ( $blockId !== null && (int)$blockId > 0 )
        {
            $block = expLayoutsBlock::fetch( (int)$blockId );
            if ( $block instanceof expLayoutsBlock && (int)$block->attribute( 'layout_id' ) === (int)$draft['publishedId']
                 && (int)$block->attribute( 'status' ) === self::PUBLISHED && $block->hasAttribute( 'uuid' )
                 && (string)$block->attribute( 'uuid' ) !== '' )
                $block = self::blockByUuid( (int)$draft['id'], (string)$block->attribute( 'uuid' ) );
        }
        if ( !$block instanceof expLayoutsBlock )
            return null;
        $own = (int)$block->attribute( 'layout_id' ) === (int)$draft['id'] && (int)$block->attribute( 'status' ) === self::DRAFT;
        return array( 'block' => $this->block( $block ), 'owner' => $own ? 'own' : 'linked' );
    }

    /**
     * The block of a draft by its uuid, through expLayoutsBlock::fetchByUuid() of an explayouts that has the column
     * uuid; an older explayouts (no uuid, no fetchByUuid) finds none.
     *
     * @param int $draftId
     * @param string $uuid
     * @return expLayoutsBlock|null
     */
    protected static function blockByUuid( $draftId, $uuid )
    {
        $fetch = array( 'expLayoutsBlock', 'fetchByUuid' );
        if ( !is_callable( $fetch ) )
            return null;
        $block = call_user_func( $fetch, (int)$draftId, (string)$uuid, self::DRAFT );
        return $block instanceof expLayoutsBlock ? $block : null;
    }

    /**
     * The definition of a block (explayouts.ini [BlockDefinition_*]): its view types and item view types.
     *
     * @param string $definition
     * @return array|null viewTypes (string[]), itemViewTypes (string[]); null: unknown here
     */
    public function definition( $definition )
    {
        if ( !class_exists( 'expLayoutsBlockHandlerFactory' ) )
            return null;
        $info = expLayoutsBlockHandlerFactory::getBlockInfo( (string)$definition );
        if ( !is_array( $info ) )
            return null;
        return array( 'viewTypes' => array_values( array_map( 'strval', (array)$info['view_types'] ) ),
                      'itemViewTypes' => array_values( array_map( 'strval', array_keys( (array)( isset( $info['item_view_types'] ) ? $info['item_view_types'] : array() ) ) ) ) );
    }

    /**
     * Changes a block of a draft: parameters (a null value removes one), view type, item view type, name.
     *
     * @param int $blockId a block of a draft (draftBlock(), owner own)
     * @param array $change parameters (name => value|null), viewType, itemViewType, name: only what is given
     * @return array the block as it is now
     */
    public function updateBlock( $blockId, array $change )
    {
        $block = expLayoutsBlock::fetch( (int)$blockId );
        if ( !$block instanceof expLayoutsBlock || (int)$block->attribute( 'status' ) !== self::DRAFT )
            throw new expGraphQLError( expGraphQLMessage::tr( 'The block is not a block of a draft.' ), expGraphQLError::BAD_USER_INPUT );
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $columns = array( 'viewType' => 'view_type', 'itemViewType' => 'item_view_type', 'name' => 'name' );
            $stored = false;
            foreach ( $columns as $key => $column )
            {
                if ( array_key_exists( $key, $change ) )
                {
                    $block->setAttribute( $column, (string)$change[$key] );
                    $stored = true;
                }
            }
            if ( $stored )
                $block->store();
            foreach ( isset( $change['parameters'] ) ? (array)$change['parameters'] : array() as $name => $value )
            {
                if ( $value === null )
                    eZPersistentObject::removeObject( expLayoutsBlockParameter::definition(), array( 'block_id' => (int)$blockId, 'name' => (string)$name ) );
                else
                    expLayoutsBlockParameter::set( (int)$blockId, (string)$name, (string)$value );
            }
            $layout = expLayoutsLayout::fetch( (int)$block->attribute( 'layout_id' ) );
            if ( $layout instanceof expLayoutsLayout )
            {
                $layout->setAttribute( 'modified', time() );
                $layout->store();
            }
            $db->commit();
        }
        catch ( Exception $e )
        {
            $db->rollback();
            throw $e;
        }
        return $this->block( expLayoutsBlock::fetch( (int)$blockId ) );
    }

    /**
     * @param int $userId the content object id of a user
     * @return bool the user is there (the maker of a preview token must still be)
     */
    public function userExists( $userId )
    {
        return (int)$userId > 0 && eZUser::fetch( (int)$userId ) instanceof eZUser;
    }

    /**
     * An item of a layout preview at the version a preview token names, read without the rights of the request.
     *
     * @param expGraphQLContent $item the item as the collection gives it (published)
     * @param int $version
     * @param string|false $language
     * @return expGraphQLContent
     */
    public function previewItem( expGraphQLContent $item, $version, $language )
    {
        $object = $item->object();
        if ( !$object instanceof eZContentObject || !$object->version( (int)$version ) instanceof eZContentObjectVersion )
            return $item;
        return new expGraphQLDraftContent( $object, (int)$version, $language );
    }
}

?>
