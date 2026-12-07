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

    protected function collectionRows( array $blockIds )
    {
        $rows = array(
            array( 'id' => 1, 'block_id' => 407, 'collection_type' => 'dynamic', 'offset_value' => 0, 'limit_value' => 3 ),
            array( 'id' => 2, 'block_id' => 20, 'collection_type' => 'manual', 'offset_value' => 0, 'limit_value' => 0 ),
            array( 'id' => 3, 'block_id' => 415, 'collection_type' => 'dynamic', 'offset_value' => 2, 'limit_value' => 4 ),
        );
        return array_values( array_filter( $rows, function ( $row ) use ( $blockIds ) { return in_array( $row['block_id'], $blockIds, true ); } ) );
    }

    protected function collectionItemRows( array $collectionIds )
    {
        $this->ran[] = 'items:' . implode( ',', $collectionIds );
        return array( array( 'collection_id' => 2, 'value_id' => 11 ), array( 'collection_id' => 2, 'value_id' => 0 ), array( 'collection_id' => 2, 'value_id' => 12 ) );
    }

    protected function dynamicNodeIds( array $row, $blockId )
    {
        $this->ran[] = 'dynamic:' . $blockId . ':' . $row['offset_value'] . ':' . $row['limit_value'];
        return $blockId === 407 ? array( 101, 102, 103 ) : array();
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
        $this->assertSame( array( 'type' => 'dynamic', 'offset' => 0, 'limit' => 3, 'nodeIds' => array( 101, 102, 103 ) ), $answer[407] );
        $this->assertSame( array( 'type' => 'manual', 'offset' => 0, 'limit' => 0, 'nodeIds' => array( 11, 12 ) ), $answer[20] );
        $this->assertSame( array(), $answer[415]['nodeIds'], 'a query without results is empty' );
        $this->assertNull( $answer[99], 'no collection' );
        // the dynamic collections run with their own offset and limit; the items table is read for the manual one only
        $this->assertSame( array( 'dynamic:407:0:3', 'dynamic:415:2:4', 'items:2' ), $source->ran );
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
