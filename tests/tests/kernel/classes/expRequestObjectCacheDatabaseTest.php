<?php
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * expRequestObjectCache against a database: the rows it keeps for the request are read again after every write, so
 * nothing a write changed is answered from the cache. Each test first reads (the cache is warm, and a second read is
 * shown to come from it), then writes the way the kernel does, then reads again.
 *
 *  RD-01 publish: a node fetched by id has the new name after a new version is published
 *  RD-02 move: a node fetched by id and the parent of a node ($node.parent) are the new ones after a move; the parent
 *        is the same object for every read of one node until then
 *  RD-03 state change: stateIDArray() and stateIdentifierArray() of another instance of the object show the new state
 *        after assignState(), and after an UPDATE of ezcobj_state_link by hand
 *  RD-04 URL: eZURL::url() and eZURL::fetch() follow setIsValid() and an UPDATE by hand; a rollback forgets what was
 *        read inside the transaction
 *  RD-05 RequestObjectCache=disabled keeps nothing
 *
 * Runs with tests/runtests.php --dsn ... --db-per-test (the database job of CI) or on a throwaway database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class expRequestObjectCacheDatabaseTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    protected function setUp(): void
    {
        parent::setUp();
        expRequestObjectCache::configure( null, null );
        expRequestObjectCache::resetRequest();
        eZContentObject::clearCache();
        if ( !expRequestObjectCache::enabled() )
            $this->markTestSkipped( 'the request object cache is off for ' . get_class( eZDB::instance() ) );
    }

    protected function tearDown(): void
    {
        expRequestObjectCache::configure( null, null );
        expRequestObjectCache::resetRequest();
        parent::tearDown();
    }

    /**
     * A published folder below $parentNodeID.
     *
     * @return eZContentObject
     */
    private function folder( $name, $parentNodeID = 2 )
    {
        $folder = new ezpObject( 'folder', $parentNodeID );
        $folder->name = $name;
        $folder->publish();
        $object = eZContentObject::fetch( $folder->attribute( 'id' ) );
        $this->assertInstanceOf( 'eZContentObject', $object );
        return $object;
    }

    /**
     * Runs $read twice and returns the second result, asserting that the second came from the cache.
     */
    private function readTwice( callable $read, $what )
    {
        $read();
        $hits = expRequestObjectCache::$stats['hits'];
        $result = $read();
        $this->assertGreaterThan( $hits, expRequestObjectCache::$stats['hits'], "$what: the second read comes from the cache" );
        return $result;
    }

    // ---- RD-01 ----------------------------------------------------------------------------------

    public function testPublishInvalidates()
    {
        $object = $this->folder( 'RD-01 before' );
        $nodeID = (int)$object->attribute( 'main_node_id' );

        $name = $this->readTwice( function() use ( $nodeID ) {
            return eZContentObjectTreeNode::fetch( $nodeID )->attribute( 'name' );
        }, 'node' );
        $this->assertSame( 'RD-01 before', $name );

        $this->assertTrue( eZContentFunctions::updateAndPublishObject( $object, array( 'attributes' => array( 'name' => 'RD-01 after' ) ) ) );

        $this->assertSame( 'RD-01 after', eZContentObjectTreeNode::fetch( $nodeID )->attribute( 'name' ) );
        $this->assertSame( $nodeID, (int)eZContentObjectTreeNode::findMainNode( $object->attribute( 'id' ) ) );
    }

    // ---- RD-02 ----------------------------------------------------------------------------------

    public function testMoveInvalidates()
    {
        $one = $this->folder( 'RD-02 one' );
        $two = $this->folder( 'RD-02 two' );
        $oneNodeID = (int)$one->attribute( 'main_node_id' );
        $twoNodeID = (int)$two->attribute( 'main_node_id' );
        $child = $this->folder( 'RD-02 child', $oneNodeID );
        $childNodeID = (int)$child->attribute( 'main_node_id' );

        $node = eZContentObjectTreeNode::fetch( $childNodeID );
        $parent = $node->attribute( 'parent' );
        $this->assertSame( $oneNodeID, (int)$parent->attribute( 'node_id' ) );
        $this->assertSame( $parent, $node->attribute( 'parent' ), '$node.parent is fetched once per node' );
        $this->readTwice( function() use ( $childNodeID ) {
            return eZContentObjectTreeNode::fetch( $childNodeID );
        }, 'node' );

        $this->assertTrue( eZContentObjectTreeNodeOperations::move( $childNodeID, $twoNodeID ) );

        $moved = eZContentObjectTreeNode::fetch( $childNodeID );
        $this->assertSame( $twoNodeID, (int)$moved->attribute( 'parent_node_id' ), 'the node is read again' );
        $this->assertSame( $twoNodeID, (int)$moved->attribute( 'parent' )->attribute( 'node_id' ) );
        $this->assertNotSame( $parent, $node->attribute( 'parent' ), 'the kept parent of the node read before is forgotten' );
    }

    // ---- RD-03 ----------------------------------------------------------------------------------

    public function testStateChangeInvalidates()
    {
        $object = $this->folder( 'RD-03' );
        $id = (int)$object->attribute( 'id' );
        $group = eZContentObjectStateGroup::fetchByIdentifier( 'ez_lock' );
        $this->assertInstanceOf( 'eZContentObjectStateGroup', $group );
        $groupID = (int)$group->attribute( 'id' );
        $notLocked = $group->stateByIdentifier( 'not_locked' );
        $locked = $group->stateByIdentifier( 'locked' );

        $states = $this->readTwice( function() use ( $id ) {
            return ( new eZContentObject( array( 'id' => $id ) ) )->stateIDArray();
        }, 'state links' );
        $this->assertEquals( $notLocked->attribute( 'id' ), $states[$groupID] );
        $this->readTwice( function() use ( $id ) {
            return ( new eZContentObject( array( 'id' => $id ) ) )->stateIdentifierArray();
        }, 'state identifiers' );

        $this->assertTrue( $object->assignState( $locked ) );

        $fresh = new eZContentObject( array( 'id' => $id ) );
        $states = $fresh->stateIDArray();
        $this->assertEquals( $locked->attribute( 'id' ), $states[$groupID], 'stateIDArray() after assignState()' );
        $this->assertContains( 'ez_lock/locked', $fresh->stateIdentifierArray() );

        // a write by hand, through the database only
        ( new eZContentObject( array( 'id' => $id ) ) )->stateIDArray();
        eZDB::instance()->query( 'UPDATE ezcobj_state_link SET contentobject_state_id=' . (int)$notLocked->attribute( 'id' ) .
                                 ' WHERE contentobject_state_id=' . (int)$locked->attribute( 'id' ) . ' AND contentobject_id=' . $id );
        $states = ( new eZContentObject( array( 'id' => $id ) ) )->stateIDArray();
        $this->assertEquals( $notLocked->attribute( 'id' ), $states[$groupID], 'stateIDArray() after an UPDATE' );
    }

    // ---- RD-04 ----------------------------------------------------------------------------------

    public function testURLInvalidates()
    {
        $address = 'https://example.com/rd-04/' . uniqid();
        $id = (int)eZURL::registerURL( $address );
        $this->assertGreaterThan( 0, $id );
        eZURL::setIsValid( $id, true );

        $this->assertSame( $address, $this->readTwice( function() use ( $id ) {
            return eZURL::url( $id, true );
        }, 'url' ) );

        eZURL::setIsValid( $id, false );
        $this->assertSame( '/url/view/' . $id, eZURL::url( $id, true ), 'setIsValid()' );
        $this->assertSame( 0, (int)eZURL::fetch( $id )->attribute( 'is_valid' ) );

        $db = eZDB::instance();
        $db->query( "UPDATE ezurl SET url='" . $db->escapeString( $address . '/b' ) . "' WHERE id=$id" );
        $this->assertSame( $address . '/b', eZURL::url( $id ), 'an UPDATE by hand' );

        $db->begin();
        $db->query( "UPDATE ezurl SET url='" . $db->escapeString( $address . '/c' ) . "' WHERE id=$id" );
        $this->assertSame( $address . '/c', eZURL::url( $id ), 'read inside the transaction' );
        $db->rollback();
        $this->assertSame( $address . '/b', eZURL::url( $id ), 'the rollback forgot it' );
    }

    // ---- RD-05 ----------------------------------------------------------------------------------

    public function testDisabledKeepsNothing()
    {
        $object = $this->folder( 'RD-05' );
        $nodeID = (int)$object->attribute( 'main_node_id' );
        expRequestObjectCache::configure( array( 'enabled' => false ), null );
        eZContentObjectTreeNode::fetch( $nodeID );
        eZContentObjectTreeNode::fetch( $nodeID );
        $this->assertSame( 0, expRequestObjectCache::count() );
        $this->assertSame( 0, expRequestObjectCache::$stats['hits'] );
    }
}
