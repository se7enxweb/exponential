<?php
/**
 * The explayouts schema extension of the GraphQL API (doc/eng-us/features/6.0/graphql.md, "Layouts"): layout by
 * id, identifier and URL alias, Location.layout, zones linked to a shared layout, blocks with their parameters and
 * collections in one batch per level, the content of a manual collection as the user may read it, and blocks in a
 * container. No database, no explayouts: a source of a fixture layout.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expGraphQLSchemaTest.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLTestLayoutsSource extends expGraphQLLayoutsSource
{
    /** @var string[] the batches asked for */
    public $batches = array();

    /** @var string[] the paths resolved */
    public $paths = array();

    protected static function fixtureBlock( $id, $zoneId, $definition, $parentId = 0 )
    {
        return array( 'id' => $id, 'zoneId' => $zoneId, 'layoutId' => 9, 'parentId' => $parentId, 'position' => $id, 'definition' => $definition,
                      'viewType' => $definition, 'itemViewType' => 'line', 'name' => '', 'placeholder' => '' );
    }

    public function isAvailable() { return true; }
    public function layoutById( $id ) { return (int)$id === 9 ? array( 'id' => 9, 'identifier' => 'home', 'name' => 'Home', 'type' => 'layout_2', 'shared' => false, 'modified' => 1767225600 ) : null; }
    public function layoutByIdentifier( $identifier ) { return $identifier === 'home' ? $this->layoutById( 9 ) : null; }
    public function layoutForPath( $urlAlias, $nodeId = null )
    {
        $this->paths[] = $urlAlias;
        // the node of the page: the location's own, else found by the alias (the front page is node 2 here)
        return $this->layoutById( 9 ) + array( 'pageNodeId' => $nodeId !== null ? (int)$nodeId : ( $urlAlias === '' ? 2 : null ) );
    }
    public function zones( $layoutId, $status = self::PUBLISHED )
    {
        return array( array( 'id' => 1, 'identifier' => 'header', 'layoutId' => 9, 'linkedLayoutId' => 2, 'linkedZone' => 'header', 'sourceZoneId' => 50 ),
                      array( 'id' => 2, 'identifier' => 'main', 'layoutId' => 9, 'linkedLayoutId' => null, 'linkedZone' => null, 'sourceZoneId' => 2 ) );
    }
    public function blocks( $zoneId, $status = self::PUBLISHED )
    {
        if ( $zoneId === 50 )
            return array( self::fixtureBlock( 500, 50, 'menu' ) );
        $blocks = $zoneId === 2 ? array( self::fixtureBlock( 20, 2, 'list' ), self::fixtureBlock( 21, 2, 'title' ), self::fixtureBlock( 22, 2, 'column' ) ) : array();
        if ( $this->withChildBlocks )
        {
            foreach ( $blocks as $i => $b )
                $blocks[$i]['childBlocks'] = $b['id'] === 22 ? array( self::fixtureBlock( 24, 2, 'text', 22 ) + array( 'childBlocks' => array() ) ) : array();
        }
        return $blocks;
    }
    /** @var bool the zone's blocks carry their children (childBlocks), as the source's blocks() gives them */
    public $withChildBlocks = false;
    /** @var int[] the blocks children() was asked for */
    public $childrenAsked = array();
    public function children( $blockId, $status = self::PUBLISHED )
    {
        $this->childrenAsked[] = $blockId;
        return $blockId === 22 ? array( self::fixtureBlock( 23, 2, 'html', 22 ) ) : array();
    }
    public function parametersOf( array $blockIds )
    {
        $this->batches[] = 'parameters:' . implode( ',', $blockIds );
        $answer = array_fill_keys( $blockIds, array() );
        if ( isset( $answer[21] ) )
            $answer[21] = array( 'title' => 'Latest', 'tag' => 'h2' );
        return $answer;
    }
    public function collectionsOf( array $blockIds, $pageNodeId = null )
    {
        $this->batches[] = 'collections:' . implode( ',', $blockIds ) . ( $pageNodeId ? '@' . $pageNodeId : '' );
        $answer = array_fill_keys( $blockIds, null );
        if ( array_key_exists( 20, $answer ) )
            $answer[20] = array( 'type' => 'manual', 'offset' => 0, 'limit' => 0, 'nodeIds' => array( 11, 999, 12 ), 'total' => 3 );
        if ( array_key_exists( 23, $answer ) )
            $answer[23] = array( 'type' => 'dynamic', 'offset' => 0, 'limit' => 2, 'nodeIds' => $pageNodeId ? array( 12 ) : array(), 'total' => $pageNodeId ? 17 : 0 );
        return $answer;
    }
}

class expGraphQLLayoutsExtensionTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                self::fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            self::markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
    }

    protected static function query( $query, expGraphQLTestLayoutsSource $source )
    {
        $catalogue = expGraphQLClassCatalogue::filtered( array( array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'description' => '', 'attributes' => array() ) ), array() );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ), array( new expGraphQLLayoutsExtension( $source ) ) );
        $repository = new expGraphQLTestRepository( $catalogue, array() );
        foreach ( array( 2 => 'Home', 11 => 'One', 12 => 'Two' ) as $node => $name )
            $repository->byNode[$node] = new expGraphQLTestContent( array( 'id' => $node, 'class' => 'article', 'name' => $name,
                'location' => new expGraphQLTestLocation( array( 'id' => $node, 'parentId' => $node === 2 ? 1 : 2, 'contentId' => $node, 'depth' => $node === 2 ? 1 : 2,
                                                                 'pathString' => $node === 2 ? '/1/2/' : "/1/2/$node/", 'urlAlias' => $node === 2 ? '' : strtolower( $name ) ) ),
                'fields' => array() ) );
        $context = new expGraphQLContext( new eZUser( array( 'contentobject_id' => 14, 'login' => 'admin' ) ), expGraphQLContext::AUTH_TOKEN, $repository );
        return ( new expGraphQLServer( $builder ) )->execute( $query, null, null, $context );
    }

    public function testALayoutWithItsZonesBlocksParametersAndItems()
    {
        $source = new expGraphQLTestLayoutsSource();
        $answer = self::query( '{ layout(identifier: "home") { id name type shared zones { identifier linkedLayoutId linkedZone blocks { id definition } }
                                  zone(identifier: "main") { blocks { id definition itemViewType collectionType parameters { name value } title: parameter(name: "title")
                                                                     items { name } children { definition } } } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $layout = $answer['data']['layout'];
        $this->assertSame( array( 9, 'Home', 'layout_2', false ), array( $layout['id'], $layout['name'], $layout['type'], $layout['shared'] ) );
        $this->assertSame( array( 'identifier' => 'header', 'linkedLayoutId' => 2, 'linkedZone' => 'header', 'blocks' => array( array( 'id' => 500, 'definition' => 'menu' ) ) ),
                           $layout['zones'][0], 'a linked zone shows the blocks of the shared zone' );
        $blocks = $layout['zone']['blocks'];
        $this->assertSame( array( 'id' => 20, 'definition' => 'list', 'itemViewType' => 'line', 'collectionType' => 'manual', 'parameters' => array(), 'title' => null,
                                  'items' => array( array( 'name' => 'One' ), array( 'name' => 'Two' ) ), 'children' => array() ), $blocks[0],
                           'the items at their locations, without what the user may not read (999)' );
        $this->assertSame( array( array( 'name' => 'title', 'value' => 'Latest' ), array( 'name' => 'tag', 'value' => 'h2' ) ), $blocks[1]['parameters'] );
        $this->assertSame( 'Latest', $blocks[1]['title'] );
        $this->assertNull( $blocks[1]['collectionType'] );
        $this->assertSame( array( array( 'definition' => 'html' ) ), $blocks[2]['children'] );
        sort( $source->batches );
        $this->assertSame( array( 'collections:20,21,22', 'parameters:20,21,22' ), $source->batches, 'one batch of each for the blocks of a level' );
    }

    public function testTheBlocksOfAZoneCarryTheirChildrenFromTheSameQuery()
    {
        // every block of a zone in their order (as fetchByZone() reads them): the top ones, each with the blocks in it
        $row = function ( $id, $parent ) { return array( 'id' => $id, 'parentId' => $parent, 'definition' => 'b' . $id ); };
        $tree = expGraphQLLayoutsSource::blockTree( array( $row( 1, 0 ), $row( 3, 2 ), $row( 2, 0 ), $row( 4, 2 ), $row( 5, 4 ), $row( 6, 99 ) ) );
        $this->assertSame( array( 1, 2 ), array_column( $tree, 'id' ) );
        $this->assertSame( array(), $tree[0]['childBlocks'] );
        $this->assertSame( array( 3, 4 ), array_column( $tree[1]['childBlocks'], 'id' ), 'in the order of the zone' );
        $this->assertSame( array( 5 ), array_column( $tree[1]['childBlocks'][1]['childBlocks'], 'id' ) );
        $this->assertSame( array(), expGraphQLLayoutsSource::blockTree( array() ) );

        // LayoutBlock.children reads childBlocks when the zone brought them, and asks the source otherwise
        $source = new expGraphQLTestLayoutsSource();
        $source->withChildBlocks = true;
        $answer = self::query( '{ layout(identifier: "home") { zone(identifier: "main") { blocks { id children { id definition } } } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( array( 'id' => 24, 'definition' => 'text' ) ), $answer['data']['layout']['zone']['blocks'][2]['children'] );
        $this->assertSame( array(), $source->childrenAsked, 'no question per container' );
    }

    public function testTheLayoutOfAPageAndOfALocation()
    {
        $source = new expGraphQLTestLayoutsSource();
        $answer = self::query( '{ byPath: layout(urlAlias: "") { id } byId: layout(id: 9) { identifier } none: layout(id: 5) { id } node(id: 11) { location { layout { identifier } } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 'byPath' => array( 'id' => 9 ), 'byId' => array( 'identifier' => 'home' ), 'none' => null,
                                  'node' => array( 'location' => array( 'layout' => array( 'identifier' => 'home' ) ) ) ), $answer['data'] );
        $this->assertSame( array( '', 'one' ), $source->paths, 'the front page and the URL alias of the location' );
        $this->assertSame( 'BAD_USER_INPUT', self::query( '{ layout { id } }', $source )['errors'][0]['extensions']['code'] );
    }

    public function testTheCollectionsOfAPageRunForThatPageWithTheirTotal()
    {
        $source = new expGraphQLTestLayoutsSource();
        $answer = self::query( '{ layout(urlAlias: "") { zone(identifier: "main") { blocks { id totalCount items { name } children { id collectionType totalCount items { name } } } } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $blocks = $answer['data']['layout']['zone']['blocks'];
        $this->assertSame( 3, $blocks[0]['totalCount'], 'a manual collection counts its items' );
        $this->assertNull( $blocks[1]['totalCount'], 'no collection' );
        $this->assertSame( array( array( 'id' => 23, 'collectionType' => 'dynamic', 'totalCount' => 17, 'items' => array( array( 'name' => 'Two' ) ) ) ),
                           $blocks[2]['children'], 'a dynamic collection of a nested block runs for the page and counts all of its results' );
        sort( $source->batches );
        $this->assertSame( array( 'collections:20,21,22,23@2' ), $source->batches,
                           'the collections are read for the page (node 2), the blocks and their children in one batch' );

        // a location's layout runs them for that location; a layout by identifier for no page, as before
        $source = new expGraphQLTestLayoutsSource();
        $answer = self::query( '{ node(id: 11) { location { layout { zone(identifier: "main") { blocks { totalCount } } } } } byId: layout(identifier: "home") { zone(identifier: "main") { blocks { totalCount } } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        sort( $source->batches );
        $this->assertSame( array( 'collections:20,21,22', 'collections:20,21,22@11' ), $source->batches );
    }
}
