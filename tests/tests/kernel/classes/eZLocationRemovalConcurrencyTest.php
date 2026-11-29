<?php
/**
 * File containing the eZLocationRemovalConcurrencyTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * Location removals that overlap with a removal committed by another connection (MySQL/MariaDB only):
 * - testRemoveNodesSeesALocationRemovedMeanwhile
 * - testSnapshotIsolationRefusesALocationChangedMeanwhile
 * - testRemoveNodeFromTreeSeesALocationRemovedMeanwhile
 * - testObjectRemovalSeesALocationRemovedMeanwhile
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZLocationRemovalConcurrencyTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var eZUser|null the user to restore in tearDown() */
    private $previousUser;

    /** @var mysqli|null */
    private $other;

    /** @var bool whether this test changed innodb_snapshot_isolation for the session */
    private $snapshotIsolationChanged = false;

    /** @var string the value to restore */
    private $snapshotIsolationBefore = 'OFF';

    public function setUp(): void
    {
        parent::setUp();
        // Not in setUpBeforeClass(): the throwaway database exists only after the parent set-up
        if ( eZDB::instance()->databaseName() !== 'mysql' || ezpThrowawayDatabase::currentName() === null )
        {
            self::markTestSkipped( 'Needs a MySQL or MariaDB throwaway database' );
        }
        $this->previousUser = eZUser::currentUser();
        $admin = eZUser::fetch( 14 );
        eZUser::setCurrentlyLoggedInUser( $admin, 14, eZUser::NO_SESSION_REGENERATE );
    }

    public function tearDown(): void
    {
        if ( $this->snapshotIsolationChanged )
        {
            eZDB::instance()->query( 'SET SESSION innodb_snapshot_isolation = ' . $this->snapshotIsolationBefore );
            $this->snapshotIsolationChanged = false;
        }
        if ( $this->other instanceof mysqli )
        {
            $this->other->close();
            $this->other = null;
        }
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        parent::tearDown();
    }

    /**
     * Another connection removes location L1 and moves the main flag to L2 after this transaction took its snapshot;
     * removing L2 must see that and keep it as the object's last location.
     */
    public function testRemoveNodesSeesALocationRemovedMeanwhile()
    {
        $f2 = $this->folder( 2, 'Race F2' );
        $x = $this->folder( 2, 'Race X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );

        $db = eZDB::instance();
        // Newer MariaDB refuses a locking read of a row changed since the snapshot; the old behaviour is under test
        $this->setSnapshotIsolation( 'OFF' );
        $db->begin();
        $db->arrayQuery( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id = ' . (int)$x['object'] );
        $this->removeElsewhere( $x['object'], $l1, $l2 );

        $result = eZContentOperationCollection::removeNodes( array( $l2 ) );
        $db->commit();

        $this->assertSame( array(), $result['removed'] );
        $this->assertSame( array( $l2 ), $this->nodes( $x['object'] ) );
        $this->assertSame( $l2, $this->mainNodeID( $x['object'] ) );
    }

    /**
     * With snapshot isolation on, the locking read of a row changed since the snapshot fails and the failure reaches
     * the caller instead of a decision from stale rows.
     */
    public function testSnapshotIsolationRefusesALocationChangedMeanwhile()
    {
        $f2 = $this->folder( 2, 'Snap F2' );
        $x = $this->folder( 2, 'Snap X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );

        $this->setSnapshotIsolation( 'ON' );
        $db = eZDB::instance();
        $db->begin();
        $db->arrayQuery( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id = ' . (int)$x['object'] );
        $this->removeElsewhere( $x['object'], $l1, $l2 );

        $failed = false;
        try
        {
            eZContentOperationCollection::removeNodes( array( $l2 ) );
        }
        catch ( Throwable $e )
        {
            $failed = true;
        }
        $db->rollback();

        $this->assertTrue( $failed );
        $this->assertSame( array( $l2 ), $this->nodes( $x['object'] ) );
    }

    /**
     * removeNodeFromTree() on a node whose sibling location was removed by another connection after this
     * transaction's snapshot: the node is the last location now, so the object goes to the trash with it.
     */
    public function testRemoveNodeFromTreeSeesALocationRemovedMeanwhile()
    {
        $f2 = $this->folder( 2, 'Tree F2' );
        $x = $this->folder( 2, 'Tree X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );

        $node = eZContentObjectTreeNode::fetch( $l2 );
        $db = eZDB::instance();
        $this->setSnapshotIsolation( 'OFF' );
        $db->begin();
        $db->arrayQuery( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id = ' . (int)$x['object'] );
        $this->removeElsewhere( $x['object'], $l1, $l2 );

        $node->removeNodeFromTree( true );
        $db->commit();

        $this->assertSame( array(), $this->nodes( $x['object'] ) );
        $object = eZContentObject::fetch( $x['object'] );
        $this->assertSame( eZContentObject::STATUS_ARCHIVED, (int)$object->attribute( 'status' ) );
        $rows = $db->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcontentobject_trash WHERE contentobject_id = ' . (int)$x['object'] );
        $this->assertSame( 1, (int)$rows[0]['c'] );
    }

    /**
     * eZContentObject::removeThis() for a location whose sibling another connection removed after this transaction's
     * snapshot: the location is the last one now, so the object is archived and no location stays.
     */
    public function testObjectRemovalSeesALocationRemovedMeanwhile()
    {
        $f2 = $this->folder( 2, 'Object F2' );
        $x = $this->folder( 2, 'Object X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );

        $object = eZContentObject::fetch( $x['object'] );
        $db = eZDB::instance();
        $this->setSnapshotIsolation( 'OFF' );
        $db->begin();
        $db->arrayQuery( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id = ' . (int)$x['object'] );
        $this->removeElsewhere( $x['object'], $l1, $l2 );

        $object->removeThis( $l2 );
        $db->commit();

        $this->assertSame( array(), $this->nodes( $x['object'] ) );
        $fresh = eZContentObject::fetch( $x['object'] );
        $this->assertSame( eZContentObject::STATUS_ARCHIVED, (int)$fresh->attribute( 'status' ) );
    }

    /**
     * Sets the session variable, or skips the test when the server does not know it.
     */
    protected function setSnapshotIsolation( $value )
    {
        $db = eZDB::instance();
        try
        {
            $rows = $db->arrayQuery( 'SELECT @@SESSION.innodb_snapshot_isolation AS v' );
            $before = $rows ? $rows[0]['v'] : null;
            if ( $before === null )
                throw new RuntimeException( 'unknown' );
            $this->snapshotIsolationBefore = ( (string)$before === '1' || strtoupper( (string)$before ) === 'ON' ) ? 'ON' : 'OFF';
            $db->query( 'SET SESSION innodb_snapshot_isolation = ' . $value );
            $this->snapshotIsolationChanged = true;
        }
        catch ( Throwable $e )
        {
            self::markTestSkipped( 'The server has no innodb_snapshot_isolation' );
        }
    }

    /**
     * @return mysqli a second connection to the throwaway database, autocommit off
     */
    protected function other()
    {
        if ( $this->other === null )
        {
            $server = ezpThrowawayDatabase::server();
            $port = $server['port'] !== '' ? (int)$server['port'] : 3306;
            $socket = $server['socket'] !== '' ? $server['socket'] : null;
            $this->other = new mysqli( $server['host'] !== '' ? $server['host'] : 'localhost', $server['user'], $server['password'],
                                       ezpThrowawayDatabase::currentName(), $port, $socket );
            $this->other->autocommit( false );
        }
        return $this->other;
    }

    /**
     * Deletes the node and moves the main flag of the object to another node, committed on the second connection.
     */
    protected function removeElsewhere( $objectID, $nodeID, $newMainNodeID )
    {
        $other = $this->other();
        $other->query( 'DELETE FROM ezcontentobject_tree WHERE node_id = ' . (int)$nodeID );
        $other->query( 'UPDATE ezcontentobject_tree SET main_node_id = ' . (int)$newMainNodeID . ' WHERE contentobject_id = ' . (int)$objectID );
        $other->commit();
    }

    protected function folder( $parentNodeID, $name )
    {
        $object = new ezpObject( 'folder', $parentNodeID );
        $object->name = $name;
        $object->publish();
        return array(
            'object' => (int)$object->attribute( 'id' ),
            'node' => (int)$object->attribute( 'main_node_id' )
        );
    }

    protected function addLocation( $objectID, $parentNodeID )
    {
        $node = eZContentObject::fetch( $objectID )->addLocation( $parentNodeID, true );
        $node->updateSubTreePath();
        $node->setAttribute( 'contentobject_is_published', 1 );
        $node->sync();
        return (int)$node->attribute( 'node_id' );
    }

    protected function nodes( $objectID )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id=' . (int)$objectID . ' ORDER BY node_id' );
        return array_map( 'intval', array_column( $rows, 'node_id' ) );
    }

    protected function mainNodeID( $objectID )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT main_node_id FROM ezcontentobject_tree WHERE contentobject_id=' . (int)$objectID );
        return $rows ? (int)$rows[0]['main_node_id'] : null;
    }
}
