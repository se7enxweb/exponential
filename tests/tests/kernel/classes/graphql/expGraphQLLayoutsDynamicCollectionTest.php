<?php
/**
 * The items of a dynamic collection in the layouts schema (expGraphQLLayoutsSource::collectionsOf()): the query runs
 * as the page renders it, a manual collection keeps its items placed by hand, the node ids of every result shape.
 * Without a database: the rows and the query come from the test.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expGraphQLDynamicTestLayoutsSource extends expGraphQLLayoutsSource
{
    public $ran = array();

    /** @var int[] the node the collection's context was set to during each fetch (0: none) */
    public $contexts = array();

    protected function collectionRows( array $blockIds )
    {
        $rows = array(
            array( 'id' => 1, 'block_id' => 407, 'collection_type' => 'dynamic', 'offset_value' => 0, 'limit_value' => 3 ),
            array( 'id' => 2, 'block_id' => 20, 'collection_type' => 'manual', 'offset_value' => 0, 'limit_value' => 0 ),
            array( 'id' => 3, 'block_id' => 415, 'collection_type' => 'dynamic', 'offset_value' => 2, 'limit_value' => 4 ),
            array( 'id' => 4, 'block_id' => 30, 'collection_type' => 'manual', 'offset_value' => 1, 'limit_value' => 2 ),
        );
        return array_values( array_filter( $rows, function ( $row ) use ( $blockIds ) { return in_array( $row['block_id'], $blockIds, true ); } ) );
    }

    protected function collectionItemRows( array $collectionIds )
    {
        $this->ran[] = 'items:' . implode( ',', $collectionIds );
        $rows = array( array( 'collection_id' => 2, 'value_id' => 11 ), array( 'collection_id' => 2, 'value_id' => 0 ), array( 'collection_id' => 2, 'value_id' => 12 ),
                       array( 'collection_id' => 4, 'value_id' => 41 ), array( 'collection_id' => 4, 'value_id' => 42 ), array( 'collection_id' => 4, 'value_id' => 43 ),
                       array( 'collection_id' => 4, 'value_id' => 44 ) );
        return array_values( array_filter( $rows, function ( $row ) use ( $collectionIds ) { return in_array( $row['collection_id'], $collectionIds, true ); } ) );
    }

    protected function dynamicResult( array $row, $blockId, $pageNodeId = null )
    {
        $this->ran[] = 'dynamic:' . $blockId . ':' . $row['offset_value'] . ':' . $row['limit_value'] . ( $pageNodeId ? '@' . $pageNodeId : '' );
        if ( $blockId === 407 )
            return array( 'total' => 9, 'items' => array( array( 'node_id' => 101 ), array( 'node_id' => 102 ), array( 'node_id' => 103 ) ) );
        return $blockId === 415 ? false : array( 'total' => 0, 'items' => array() );
    }
}

/** The real dynamicResult() without the explayouts query: the order of setting the page, running, setting it back. */
class expGraphQLContextTestLayoutsSource extends expGraphQLLayoutsSource
{
    public $log = array();
    public $fail = false;

    protected function contextNode( $nodeId )
    {
        return new eZContentObjectTreeNode( array( 'node_id' => (int)$nodeId ) );
    }

    protected function setContextNode( $node )
    {
        $this->log[] = $node instanceof eZContentObjectTreeNode ? 'context:' . $node->attribute( 'node_id' ) : 'context:none';
    }

    protected function runDynamic( array $row, $blockId )
    {
        $this->log[] = 'run:' . $blockId;
        if ( $this->fail )
            throw new RuntimeException( 'the query failed' );
        return array( 'total' => 1, 'items' => array( array( 'node_id' => 5 ) ) );
    }

    public function run( array $row, $blockId, $pageNodeId )
    {
        return $this->dynamicResult( $row, $blockId, $pageNodeId );
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('graphql')]
class expGraphQLLayoutsDynamicCollectionTest extends PHPUnit\Framework\TestCase
{
    public function testADynamicCollectionRunsItsQueryAndAManualOneKeepsItsItems()
    {
        $source = new expGraphQLDynamicTestLayoutsSource();
        $answer = $source->collectionsOf( array( 407, 20, 415, 99 ) );
        $this->assertSame( array( 'type' => 'dynamic', 'offset' => 0, 'limit' => 3, 'nodeIds' => array( 101, 102, 103 ), 'total' => 9 ), $answer[407],
                           'one page of the query, and the total of all its results for paging' );
        $this->assertSame( array( 'type' => 'manual', 'offset' => 0, 'limit' => 0, 'nodeIds' => array( 11, 12 ), 'total' => 2 ), $answer[20] );
        $this->assertSame( array(), $answer[415]['nodeIds'], 'a query that cannot run is empty' );
        $this->assertSame( 0, $answer[415]['total'] );
        $this->assertNull( $answer[99], 'no collection' );
        // the dynamic collections run with their own offset and limit; the items table is read for the manual one only
        $this->assertSame( array( 'dynamic:407:0:3', 'dynamic:415:2:4', 'items:2' ), $source->ran );
    }

    public function testAManualCollectionKeepsItsOffsetAndLimit()
    {
        $source = new expGraphQLDynamicTestLayoutsSource();
        $answer = $source->collectionsOf( array( 30, 20 ) );
        $this->assertSame( array( 'type' => 'manual', 'offset' => 1, 'limit' => 2, 'nodeIds' => array( 42, 43 ), 'total' => 4 ), $answer[30],
                           'the items the page shows (offset 1, limit 2) and the total of all placed by hand' );
        $this->assertSame( array( 11, 12 ), $answer[20]['nodeIds'], 'no offset and no limit: all of them' );
    }

    public function testTheCollectionsOfAPageRunForThatPage()
    {
        $source = new expGraphQLDynamicTestLayoutsSource();
        $source->collectionsOf( array( 407, 20 ), 164 );
        $this->assertSame( array( 'dynamic:407:0:3@164', 'items:2' ), $source->ran, 'the page goes to the query of a dynamic collection' );
    }

    public function testThePageIsTheContextNodeOnlyWhileTheQueryRuns()
    {
        $row = array( 'id' => 1, 'block_id' => 407, 'collection_type' => 'dynamic', 'offset_value' => 0, 'limit_value' => 3 );
        $source = new expGraphQLContextTestLayoutsSource();
        $this->assertSame( array( 5 ), expGraphQLLayoutsSource::nodeIdsOf( $source->run( $row, 407, 164 ) ) );
        $this->assertSame( array( 'context:164', 'run:407', 'context:none' ), $source->log );

        $source = new expGraphQLContextTestLayoutsSource();
        $source->run( $row, 407, null );
        $this->assertSame( array( 'run:407' ), $source->log, 'no page: the request\'s own context, untouched' );

        $source = new expGraphQLContextTestLayoutsSource();
        $source->fail = true;
        try
        {
            $source->run( $row, 407, 164 );
            $this->fail( 'the failure goes on' );
        }
        catch ( RuntimeException $e )
        {
        }
        $this->assertSame( array( 'context:164', 'run:407', 'context:none' ), $source->log, 'set back after a failure too, so a persistent worker never keeps the page' );
    }

    public function testNothingIsReadWithoutBlocks()
    {
        $source = new expGraphQLDynamicTestLayoutsSource();
        $this->assertSame( array(), $source->collectionsOf( array() ) );
        $this->assertSame( array(), $source->ran );
    }

    public function testTheNodeIdsOfAResult()
    {
        $node = new eZContentObjectTreeNode( array( 'node_id' => 7 ) );
        $result = array( 'total' => 4, 'items' => array( $node, array( 'node_id' => 8 ), $node, array( 'name' => 'no node' ) ) );
        $this->assertSame( array( 7, 8 ), expGraphQLLayoutsSource::nodeIdsOf( $result ) );
        $this->assertSame( array(), expGraphQLLayoutsSource::nodeIdsOf( false ) );
        $this->assertSame( array(), expGraphQLLayoutsSource::nodeIdsOf( array( 'total' => 0, 'items' => array() ) ) );
    }
}

?>
