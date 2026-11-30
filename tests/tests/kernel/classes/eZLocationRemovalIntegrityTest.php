<?php
/**
 * File containing the eZLocationRemovalIntegrityTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * Tests of the locking reads that decide a location removal:
 * - testLockObjectLocationsReturnsRowsInObjectAndPathOrder
 * - testLockRowsBelowListsOnlyNodesBelow
 * - testFailedLockReadThrows
 * - testRemoveThisRefusesANodeWithRowsBelow
 * - testSubtreeRemovalStillRemovesLeafFirst
 * - testEveryLocationListedKeepsTheMainLocation
 * - testGoneAndDuplicateIdsAreSkipped
 * - testRemovingOnlyTheMainLocationPromotesAnother
 * - testLocationWithRowsBelowIsSkipped
 * - testDanglingMainLocationIsRepaired
 * - testTrashingThroughTheMainLocationArchivesOnce
 * - testTrashingTheLastLocationArchivesOnce
 * - testSecondaryLocationsLoseTheirUrlAliases
 * - testRefusedRemovalDoesNotBlockTheNextOne
 * - testWebdavDeleteOfAFolderTrashesItsDocuments
 * - testUnpublishSkipsAnObjectWhoseLocationHasChildren
 * - testRemoveAssignmentLeavesTheMainLocationOut
 * - testShortcutNeedsEveryObjectToKeepALocation
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZLocationRemovalIntegrityTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var eZUser|null the user to restore in tearDown() */
    private $previousUser;

    public function setUp(): void
    {
        parent::setUp();
        $this->previousUser = eZUser::currentUser();
        $admin = eZUser::fetch( 14 );
        eZUser::setCurrentlyLoggedInUser( $admin, 14, eZUser::NO_SESSION_REGENERATE );
    }

    public function tearDown(): void
    {
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        ezpINIHelper::restoreINISettings();
        expGraphQLEventListener::$forceActive = null;
        expGraphQLEventListener::reset();
        parent::tearDown();
    }

    /**
     * Rows come ordered by object id first, then by path, whatever the order of the argument.
     */
    public function testLockObjectLocationsReturnsRowsInObjectAndPathOrder()
    {
        $a = $this->folder( 2, 'Lock A' );
        $b = $this->folder( 2, 'Lock B' );
        $target = $this->folder( 2, 'Lock target' );
        $a2 = $this->addLocation( $a['object'], $target['node'] );
        $this->assertGreaterThan( $a['object'], $b['object'] );

        $db = eZDB::instance();
        $db->begin();
        $rows = eZContentObjectTreeNode::lockObjectLocations( array( $b['object'], $a['object'] ) );
        $db->commit();

        $this->assertCount( 3, $rows );
        foreach ( $rows as $row )
        {
            $this->assertSame( array( 'node_id', 'parent_node_id', 'contentobject_id', 'main_node_id', 'path_string' ),
                               array_keys( $row ) );
        }
        $this->assertSame( array( $a['object'], $a['object'], $b['object'] ),
                           array_map( 'intval', array_column( $rows, 'contentobject_id' ) ) );
        $expectedA = array( $a['node'], $a2 );
        $paths = array();
        foreach ( array( $a['node'], $a2 ) as $nodeID )
        {
            $paths[$nodeID] = eZContentObjectTreeNode::fetch( $nodeID )->attribute( 'path_string' );
        }
        asort( $paths );
        $this->assertSame( array_keys( $paths ),
                           array( (int)$rows[0]['node_id'], (int)$rows[1]['node_id'] ) );
        $this->assertEqualsCanonicalizing( $expectedA, array( (int)$rows[0]['node_id'], (int)$rows[1]['node_id'] ) );
        $this->assertSame( $b['node'], (int)$rows[2]['node_id'] );

        $db->begin();
        $this->assertSame( array(), eZContentObjectTreeNode::lockObjectLocations( array() ) );
        $db->commit();
    }

    /**
     * Only rows below the node are listed, never the node itself.
     */
    public function testLockRowsBelowListsOnlyNodesBelow()
    {
        $f = $this->folder( 2, 'Lock F' );
        $c = $this->folder( $f['node'], 'Lock C' );
        $g = $this->folder( $c['node'], 'Lock G' );

        $db = eZDB::instance();
        $db->begin();
        $below = eZContentObjectTreeNode::lockRowsBelow( eZContentObjectTreeNode::fetch( $f['node'] ) );
        $none = eZContentObjectTreeNode::lockRowsBelow( eZContentObjectTreeNode::fetch( $g['node'] ) );
        $db->commit();

        $this->assertEqualsCanonicalizing( array( $c['node'], $g['node'] ), $below );
        $this->assertSame( array(), $none );
    }

    /**
     * A failed locking read is an error, not an empty answer.
     */
    public function testFailedLockReadThrows()
    {
        $real = eZDB::instance();
        $stub = new class( $real )
        {
            private $real;

            public function __construct( $real )
            {
                $this->real = $real;
            }

            public function arrayQuery( $sql, $params = array() )
            {
                return false;
            }

            public function __call( $name, $arguments )
            {
                return call_user_func_array( array( $this->real, $name ), $arguments );
            }
        };
        $node = eZContentObjectTreeNode::fetch( 2 );

        eZDB::setInstance( $stub );
        try
        {
            try
            {
                eZContentObjectTreeNode::lockObjectLocations( array( 1 ) );
                $this->fail( 'lockObjectLocations() must throw when the read fails' );
            }
            catch ( RuntimeException $e )
            {
                $this->assertInstanceOf( RuntimeException::class, $e );
            }
            try
            {
                eZContentObjectTreeNode::lockRowsBelow( $node );
                $this->fail( 'lockRowsBelow() must throw when the read fails' );
            }
            catch ( RuntimeException $e )
            {
                $this->assertInstanceOf( RuntimeException::class, $e );
            }
        }
        finally
        {
            eZDB::setInstance( $real );
        }
    }

    /**
     * A child published after the caller decided to remove the node stops the removal and the caller's transaction.
     */
    public function testRemoveThisRefusesANodeWithRowsBelow()
    {
        $f = $this->folder( 2, 'Refuse F' );
        $c = $this->folder( $f['node'], 'Refuse C' );
        $db = eZDB::instance();
        $before = $db->transactionCounter();

        $db->begin();
        $thrown = false;
        try
        {
            eZContentObjectTreeNode::fetch( $f['node'] )->removeThis();
        }
        catch ( RuntimeException $e )
        {
            $thrown = true;
        }
        $this->assertTrue( $thrown, 'removeThis() must refuse a node with rows below it' );
        $this->assertSame( $before, $db->transactionCounter(), 'the rollback ends the caller\'s transaction' );

        $this->assertSame( array( $f['node'] ), $this->nodes( $f['object'] ) );
        $this->assertSame( array( $c['node'] ), $this->nodes( $c['object'] ) );
        $aliases = $db->arrayQuery( "SELECT COUNT(*) AS c FROM ezurlalias_ml WHERE action='eznode:" . (int)$c['node'] . "'" );
        $this->assertGreaterThan( 0, (int)$aliases[0]['c'] );
    }

    /**
     * Removing a subtree deletes the deepest node first, so the refusal does not apply to it.
     */
    public function testSubtreeRemovalStillRemovesLeafFirst()
    {
        $f = $this->folder( 2, 'Leaf F' );
        $s = $this->folder( $f['node'], 'Leaf S' );
        $l = $this->folder( $s['node'], 'Leaf L' );

        eZContentObjectTreeNode::removeSubtrees( array( $f['node'] ), true );

        foreach ( array( $f, $s, $l ) as $item )
        {
            $this->assertSame( array(), $this->nodes( $item['object'] ) );
            $this->assertGreaterThan( 0, $this->trashRows( $item['object'] ) );
        }
    }

    /**
     * A list that names every location of an object keeps the main one.
     */
    public function testEveryLocationListedKeepsTheMainLocation()
    {
        $f2 = $this->folder( 2, 'All F2' );
        $x = $this->folder( 2, 'All X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );

        $result = eZContentOperationCollection::removeNodes( array( $l1, $l2 ) );

        $this->assertTrue( $result['status'] );
        $this->assertSame( array( $l1 ), $this->nodes( $x['object'] ) );
        $this->assertSame( $l1, $this->mainNodeID( $x['object'] ) );
        $this->assertSame( eZContentObject::STATUS_PUBLISHED, $this->objectStatus( $x['object'] ) );
        $this->assertSame( array( $l2 ), $result['removed'] );
        $this->assertContains( $l1, $result['skipped'] );
    }

    /**
     * Ids without a node and repeated ids are skipped without an error.
     */
    public function testGoneAndDuplicateIdsAreSkipped()
    {
        $f2 = $this->folder( 2, 'Gone F2' );
        $x = $this->folder( 2, 'Gone X' );
        $l2 = $this->addLocation( $x['object'], $f2['node'] );

        $result = eZContentOperationCollection::removeNodes( array( 999999, $l2, (string)$l2, $l2 ) );

        $this->assertTrue( $result['status'] );
        $this->assertSame( array( $x['node'] ), $this->nodes( $x['object'] ) );
        $this->assertSame( array( $l2 ), $result['removed'] );
        $this->assertContains( 999999, $result['skipped'] );
    }

    /**
     * Removing only the main location promotes another one, and the node assignment follows.
     */
    public function testRemovingOnlyTheMainLocationPromotesAnother()
    {
        $f2 = $this->folder( 2, 'Promote F2' );
        $f3 = $this->folder( 2, 'Promote F3' );
        $x = $this->folder( 2, 'Promote X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );
        $l3 = $this->addLocation( $x['object'], $f3['node'] );

        $result = eZContentOperationCollection::removeNodes( array( $l1 ) );

        $this->assertSame( array( $l1 ), $result['removed'] );
        $this->assertSame( array( $l2, $l3 ), $this->nodes( $x['object'] ) );
        $main = $this->mainNodeID( $x['object'] );
        $this->assertContains( $main, array( $l2, $l3 ) );
        $newParent = (int)eZContentObjectTreeNode::fetch( $main )->attribute( 'parent_node_id' );

        $object = eZContentObject::fetch( $x['object'] );
        $rows = eZDB::instance()->arrayQuery( 'SELECT parent_node, is_main FROM eznode_assignment WHERE contentobject_id=' . (int)$x['object'] .
                                              ' AND contentobject_version=' . (int)$object->attribute( 'current_version' ) );
        $mainParents = array();
        foreach ( $rows as $row )
        {
            if ( (int)$row['is_main'] === 1 )
                $mainParents[] = (int)$row['parent_node'];
        }
        $this->assertSame( array( $newParent ), $mainParents );
    }

    /**
     * A node that still has rows below it is skipped and nothing below it is touched.
     */
    public function testLocationWithRowsBelowIsSkipped()
    {
        $f2 = $this->folder( 2, 'Below F2' );
        $x = $this->folder( 2, 'Below X' );
        $l2 = $this->addLocation( $x['object'], $f2['node'] );
        $child = $this->folder( $l2, 'Below child' );

        $result = eZContentOperationCollection::removeNodes( array( $l2 ) );

        $this->assertSame( array( $l2 ), $result['skipped'] );
        $this->assertSame( array(), $result['removed'] );
        $this->assertSame( array( $x['node'], $l2 ), $this->nodes( $x['object'] ) );
        $this->assertSame( array( $child['node'] ), $this->nodes( $child['object'] ) );
    }

    /**
     * A main_node_id that names no row is repaired: the first location in path order stays and becomes main.
     */
    public function testDanglingMainLocationIsRepaired()
    {
        $f2 = $this->folder( 2, 'Dangling F2' );
        $x = $this->folder( 2, 'Dangling X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );
        eZDB::instance()->query( 'UPDATE ezcontentobject_tree SET main_node_id = 999999 WHERE contentobject_id = ' . (int)$x['object'] );
        $paths = array();
        foreach ( array( $l1, $l2 ) as $id )
            $paths[$id] = eZContentObjectTreeNode::fetch( $id )->attribute( 'path_string' );
        asort( $paths );
        $first = array_keys( $paths )[0];

        eZContentOperationCollection::removeNodes( array( $l1, $l2 ) );

        $this->assertSame( array( $first ), $this->nodes( $x['object'] ) );
        $this->assertSame( $first, $this->mainNodeID( $x['object'] ) );
    }

    /**
     * A dangling main location reports the location that stays as skipped.
     */
    public function testDanglingMainLocationReportsTheKeptLocationAsSkipped()
    {
        $f2 = $this->folder( 2, 'Dangling skip F2' );
        $x = $this->folder( 2, 'Dangling skip X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );
        eZDB::instance()->query( 'UPDATE ezcontentobject_tree SET main_node_id = 999999 WHERE contentobject_id = ' . (int)$x['object'] );

        $result = eZContentOperationCollection::removeNodes( array( $l1, $l2 ) );

        $this->assertCount( 1, $result['removed'] );
        $this->assertCount( 1, $result['skipped'] );
        $this->assertSame( $this->nodes( $x['object'] ), $result['skipped'] );
    }

    /**
     * When the rows name a main location other than the first row, that one stays.
     */
    public function testNamedMainLocationStaysEvenWhenNotFirstInPathOrder()
    {
        $f2 = $this->folder( 2, 'Named F2' );
        $x = $this->folder( 2, 'Named X' );
        $l1 = $x['node'];
        $l2 = $this->addLocation( $x['object'], $f2['node'] );
        $paths = array();
        foreach ( array( $l1, $l2 ) as $id )
            $paths[$id] = eZContentObjectTreeNode::fetch( $id )->attribute( 'path_string' );
        asort( $paths );
        $ids = array_keys( $paths );
        $second = $ids[1];
        eZDB::instance()->query( 'UPDATE ezcontentobject_tree SET main_node_id = ' . (int)$second . ' WHERE contentobject_id = ' . (int)$x['object'] );

        eZContentOperationCollection::removeNodes( array( $l1, $l2 ) );

        $this->assertSame( array( $second ), $this->nodes( $x['object'] ) );
        $this->assertSame( $second, $this->mainNodeID( $x['object'] ) );
    }

    /**
     * An object with two locations removed through its main location is archived once: one trash event, one trash
     * row, no tree row.
     */
    public function testTrashingThroughTheMainLocationArchivesOnce()
    {
        $f2 = $this->folder( 2, 'Once F2' );
        $x = $this->folder( 2, 'Once X' );
        $this->addLocation( $x['object'], $f2['node'] );

        expGraphQLEventListener::$forceActive = true;
        eZContentObject::fetch( $x['object'] )->removeThis();

        $this->assertSame( 1, $this->graphQLTrashEvents( $x['object'] ) );
        $this->assertSame( 1, $this->trashRows( $x['object'] ) );
        $this->assertSame( eZContentObject::STATUS_ARCHIVED, $this->objectStatus( $x['object'] ) );
        $this->assertSame( array(), $this->nodes( $x['object'] ) );
    }

    /**
     * Removing the last location with removeNodeFromTree() archives the object once and takes it out of the search
     * index.
     */
    public function testTrashingTheLastLocationArchivesOnce()
    {
        $x = $this->folder( 2, 'Last X' );

        expGraphQLEventListener::$forceActive = true;
        eZContentObjectTreeNode::fetch( $x['node'] )->removeNodeFromTree( true );

        $this->assertSame( 1, $this->graphQLTrashEvents( $x['object'] ) );
        $this->assertSame( 1, $this->trashRows( $x['object'] ) );
        $this->assertSame( eZContentObject::STATUS_ARCHIVED, $this->objectStatus( $x['object'] ) );
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS c FROM ezsearch_object_word_link WHERE contentobject_id = ' . (int)$x['object'] );
        $this->assertSame( 0, (int)$rows[0]['c'] );
    }

    /**
     * The secondary locations of a trashed object lose their URL aliases.
     */
    public function testSecondaryLocationsLoseTheirUrlAliases()
    {
        $f2 = $this->folder( 2, 'Alias F2' );
        $x = $this->folder( 2, 'Alias X' );
        $l2 = $this->addLocation( $x['object'], $f2['node'] );
        $this->assertNotEmpty( eZURLAliasML::fetchByAction( 'eznode', $l2 ) );

        eZContentObject::fetch( $x['object'] )->removeThis( $x['node'] );

        $this->assertEmpty( eZURLAliasML::fetchByAction( 'eznode', $l2 ) );
        $this->assertSame( array(), $this->nodes( $x['object'] ) );
    }

    /**
     * A removal refused because a location has nodes below it notes no trash event and does not keep the next
     * removal of the object from archiving it.
     */
    public function testRefusedRemovalDoesNotBlockTheNextOne()
    {
        $f2 = $this->folder( 2, 'Refused F2' );
        $x = $this->folder( 2, 'Refused X' );
        $l2 = $this->addLocation( $x['object'], $f2['node'] );
        $child = $this->folder( $l2, 'Refused child' );

        expGraphQLEventListener::$forceActive = true;
        $thrown = false;
        try
        {
            eZContentObject::fetch( $x['object'] )->removeThis();
        }
        catch ( RuntimeException $e )
        {
            $thrown = true;
        }
        $this->assertTrue( $thrown );
        $this->assertSame( 0, $this->graphQLTrashEvents( $x['object'] ) );
        $this->assertSame( eZContentObject::STATUS_PUBLISHED, $this->objectStatus( $x['object'] ) );
        $this->assertCount( 2, $this->nodes( $x['object'] ) );

        eZContentObjectTreeNode::removeSubtrees( array( $child['node'] ), true );
        eZContentObject::fetch( $x['object'] )->removeThis();

        $this->assertSame( eZContentObject::STATUS_ARCHIVED, $this->objectStatus( $x['object'] ) );
        $this->assertSame( 1, $this->graphQLTrashEvents( $x['object'] ) );
        $this->assertSame( array(), $this->nodes( $x['object'] ) );
    }

    /**
     * A WebDAV DELETE of a folder trashes the folder and every document below it, and answers false without
     * removing anything when the current user may not remove the folder.
     */
    public function testWebdavDeleteOfAFolderTrashesItsDocuments()
    {
        $folder = $this->folder( 2, 'Dav folder' );
        $file1 = $this->folder( $folder['node'], 'Dav file 1' );
        $file2 = $this->folder( $folder['node'], 'Dav file 2' );

        $backend = new eZLocationRemovalIntegrityWebdavProbe( $folder['node'] );

        // Case 2 first: a user without the remove right gets false and nothing is removed
        $anonymousID = (int)eZUser::anonymousId();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $anonymousID ), $anonymousID, eZUser::NO_SESSION_REGENERATE );
        $this->assertFalse( $backend->remove() );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        $this->assertCount( 1, $this->nodes( $folder['object'] ) );
        $this->assertCount( 1, $this->nodes( $file1['object'] ) );
        $this->assertCount( 1, $this->nodes( $file2['object'] ) );

        // Case 1: the administrator removes the folder with its two files
        $this->assertTrue( $backend->remove() );
        foreach ( array( $folder, $file1, $file2 ) as $item )
        {
            $this->assertSame( array(), $this->nodes( $item['object'] ) );
            $this->assertSame( 1, $this->trashRows( $item['object'] ) );
            $this->assertSame( eZContentObject::STATUS_ARCHIVED, $this->objectStatus( $item['object'] ) );
        }
    }

    /**
     * @return int the number of trash events noted for the object
     */
    protected function graphQLTrashEvents( $objectID )
    {
        $count = 0;
        foreach ( expGraphQLEventListener::pending() as $note )
        {
            if ( ( $note['event'] ?? null ) === 'trash' && (int)( $note['objectId'] ?? 0 ) === (int)$objectID )
                ++$count;
        }
        return $count;
    }

    /**
     * The unpublish cronjob skips an expired object whose location has children, reports it by object id and
     * goes on with the next expired object.
     */
    public function testUnpublishSkipsAnObjectWhoseLocationHasChildren()
    {
        $class = new ezpClass( 'Unpublish test', 'unpublish_test', '<title>' );
        $class->add( 'Title', 'title', 'ezstring' );
        $class->add( 'Unpublish date', 'unpublish_date', 'ezdatetime' );
        $class->store();
        $classObject = eZContentClass::fetch( $class->id );
        $classObject->setAttribute( 'is_container', 1 );
        $classObject->store();

        $root = $this->folder( 2, 'Unpublish root' );
        $make = function ( $title ) use ( $root )
        {
            $object = new ezpObject( 'unpublish_test', $root['node'] );
            $object->title = $title;
            $object->unpublish_date = time() - 3600;
            $object->publish();
            return array( (int)$object->attribute( 'id' ), (int)$object->attribute( 'main_node_id' ) );
        };
        list( $pObject, $pNode ) = $make( 'Unpublish P' );
        $child = $this->folder( $pNode, 'Unpublish child' );
        list( $qObject, $qNode ) = $make( 'Unpublish Q' );

        ezpINIHelper::setINISetting( 'content.ini', 'UnpublishSettings', 'ClassList', array( 'unpublish_test' ) );
        ezpINIHelper::setINISetting( 'content.ini', 'UnpublishSettings', 'RootNodeList', array( $root['node'] ) );

        $cli = new class
        {
            public $errors = array();
            public function error( $string = false, $addEOL = true )
            {
                $this->errors[] = (string)$string;
            }
        };
        ( new \Exponential\Cronjob\Kernel\Unpublish() )->run( array( 'cli' => $cli ) );

        $this->assertSame( eZContentObject::STATUS_PUBLISHED, $this->objectStatus( $pObject ) );
        $this->assertSame( array( $pNode ), $this->nodes( $pObject ) );
        $this->assertSame( array( $child['node'] ), $this->nodes( $child['object'] ) );
        $this->assertSame( eZContentObject::STATUS_ARCHIVED, $this->objectStatus( $qObject ) );
        $this->assertSame( array(), $this->nodes( $qObject ) );
        $this->assertStringContainsString( (string)$pObject, implode( "\n", $cli->errors ) );
    }

    /**
     * The remove-location action leaves the main location out of the locations it removes.
     */
    public function testRemoveAssignmentLeavesTheMainLocationOut()
    {
        $f2 = $this->folder( 2, 'Assign F2' );
        $x = $this->folder( 2, 'Assign X' );
        $l2 = $this->addLocation( $x['object'], $f2['node'] );

        $ids = \Exponential\View\Kernel\Content\Action::removableLocationIDs(
            array( eZContentObjectTreeNode::fetch( $x['node'] ), eZContentObjectTreeNode::fetch( $l2 ), null ) );

        $this->assertSame( array( $l2 ), $ids );
    }

    /**
     * Removal without confirmation needs every selected object to keep a location.
     */
    public function testShortcutNeedsEveryObjectToKeepALocation()
    {
        $f2 = $this->folder( 2, 'Shortcut F2' );
        $x = $this->folder( 2, 'Shortcut X' );
        $l2 = $this->addLocation( $x['object'], $f2['node'] );
        $y = $this->folder( 2, 'Shortcut Y' );

        $item = function ( $nodeID ) use ( $x )
        {
            return array( 'node' => eZContentObjectTreeNode::fetch( $nodeID ), 'object' => eZContentObject::fetch( $x['object'] ),
                          'object_node_count' => 2 );
        };
        $single = array( 'node' => eZContentObjectTreeNode::fetch( $y['node'] ), 'object' => eZContentObject::fetch( $y['object'] ),
                         'object_node_count' => 1 );
        $view = '\\Exponential\\View\\Kernel\\Content\\Removeobject';

        $this->assertFalse( $view::keepsEveryObjectPlaced( array( $item( $x['node'] ), $item( $l2 ) ) ) );
        $this->assertTrue( $view::keepsEveryObjectPlaced( array( $item( $l2 ) ) ) );
        $this->assertFalse( $view::keepsEveryObjectPlaced( array( $single ) ) );
    }

    public function testFetchReturnsOneNodeForDuplicateNameRows()
    {
        $db = eZDB::instance();
        $nor = eZContentLanguage::addLanguage( 'nor-NO' );
        eZContentLanguage::addLanguage( 'fre-FR' );
        $x = $this->folder( 2, 'Duplicate rows' );
        $y = $this->folder( 2, 'Second node' );
        $objectID = $x['object'];

        // A second name row in another language, and the always-available bit on both rows and the object
        $db->query( 'INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, language_id, name )' .
                    ' SELECT contentobject_id, content_version, \'nor-NO\', \'nor-NO\', ' . (int)$nor->attribute( 'id' ) . ', \'Navn\'' .
                    ' FROM ezcontentobject_name WHERE contentobject_id = ' . (int)$objectID );
        $db->query( 'UPDATE ezcontentobject_name SET language_id = language_id | 1 WHERE contentobject_id = ' . (int)$objectID );
        $db->query( 'UPDATE ezcontentobject SET language_mask = language_mask | 1 | ' . (int)$nor->attribute( 'id' ) . ' WHERE id = ' . (int)$objectID );
        eZContentObject::clearCache();

        eZContentLanguage::setPrioritizedLanguages( array( 'fre-FR' ) );
        try
        {
            $node = eZContentObjectTreeNode::fetch( $x['node'] );
            $this->assertInstanceOf( 'eZContentObjectTreeNode', $node );
            $this->assertSame( 'Duplicate rows', $node->attribute( 'name' ) );

            $row = eZContentObjectTreeNode::fetch( $x['node'], false, false );
            $this->assertArrayHasKey( 'node_id', $row );

            $both = eZContentObjectTreeNode::fetch( array( $x['node'], $y['node'] ) );
            $this->assertCount( 2, $both );
            $this->assertSame( array( $x['node'], $y['node'] ), array_map( 'intval', array( $both[0]->attribute( 'node_id' ), $both[1]->attribute( 'node_id' ) ) ) );

            $asked = eZContentObjectTreeNode::fetch( $x['node'], 'nor-NO' );
            $this->assertSame( 'Navn', $asked->attribute( 'name' ) );
        }
        finally
        {
            eZContentLanguage::clearPrioritizedLanguages();
        }
    }

    public function testReadObjectReportsNotAvailable()
    {
        $result = eZContentOperationCollection::readObject( 999999, 14, '' );
        $this->assertFalse( $result );

        $x = $this->folder( 2, 'Readable' );
        $nor = eZContentLanguage::addLanguage( 'nor-NO' );
        eZDB::instance()->query( 'INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, language_id, name )' .
                                 ' SELECT contentobject_id, content_version, \'nor-NO\', \'nor-NO\', ' . (int)$nor->attribute( 'id' ) . ', \'Navn\'' .
                                 ' FROM ezcontentobject_name WHERE contentobject_id = ' . (int)$x['object'] );
        eZDB::instance()->query( 'UPDATE ezcontentobject_name SET language_id = language_id | 1 WHERE contentobject_id = ' . (int)$x['object'] );
        eZDB::instance()->query( 'UPDATE ezcontentobject SET language_mask = language_mask | 1 | ' . (int)$nor->attribute( 'id' ) . ' WHERE id = ' . (int)$x['object'] );
        eZContentObject::clearCache();
        eZContentLanguage::addLanguage( 'fre-FR' );
        eZContentLanguage::setPrioritizedLanguages( array( 'fre-FR' ) );
        try
        {
            $result = eZContentOperationCollection::readObject( $x['node'], 14, '' );
            $this->assertIsArray( $result );
            $this->assertTrue( $result['status'] );
            $this->assertInstanceOf( 'eZContentObjectTreeNode', $result['node'] );
        }
        finally
        {
            eZContentLanguage::clearPrioritizedLanguages();
        }
    }

    /**
     * @return array array( 'object' => int, 'node' => int )
     */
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

    /**
     * @return int the id of the new location's node
     */
    protected function addLocation( $objectID, $parentNodeID )
    {
        $node = eZContentObject::fetch( $objectID )->addLocation( $parentNodeID, true );
        $node->updateSubTreePath();
        $node->setAttribute( 'contentobject_is_published', 1 );
        $node->sync();
        // As in stored data: every location row names the object's main location
        $mainRows = eZDB::instance()->arrayQuery( 'SELECT main_node_id FROM ezcontentobject_tree WHERE contentobject_id = ' . (int)$objectID .
                                                  ' AND node_id <> ' . (int)$node->attribute( 'node_id' ) . ' ORDER BY node_id' );
        if ( $mainRows )
            eZDB::instance()->query( 'UPDATE ezcontentobject_tree SET main_node_id = ' . (int)$mainRows[0]['main_node_id'] .
                                     ' WHERE node_id = ' . (int)$node->attribute( 'node_id' ) );
        return (int)$node->attribute( 'node_id' );
    }

    /**
     * @return int[] node ids of the object
     */
    protected function nodes( $objectID )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT node_id FROM ezcontentobject_tree WHERE contentobject_id=' . (int)$objectID . ' ORDER BY node_id' );
        return array_map( 'intval', array_column( $rows, 'node_id' ) );
    }

    /**
     * @return int|null
     */
    protected function mainNodeID( $objectID )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT main_node_id FROM ezcontentobject_tree WHERE contentobject_id=' . (int)$objectID );
        return $rows ? (int)$rows[0]['main_node_id'] : null;
    }

    /**
     * @return int
     */
    protected function objectStatus( $objectID )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT status FROM ezcontentobject WHERE id=' . (int)$objectID );
        return (int)$rows[0]['status'];
    }

    /**
     * @return int number of trash rows of the object
     */
    protected function trashRows( $objectID )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcontentobject_trash WHERE contentobject_id=' . (int)$objectID );
        return (int)$rows[0]['c'];
    }
}

/**
 * WebDAV backend whose node lookup answers one fixed node, to reach deleteContent().
 */
class eZLocationRemovalIntegrityWebdavProbe extends eZWebDAVContentBackend
{
    private $nodeID;

    public function __construct( $nodeID )
    {
        $this->nodeID = (int)$nodeID;
    }

    protected function fetchNodeByTranslation( $nodePathString )
    {
        return eZContentObjectTreeNode::fetch( $this->nodeID );
    }

    public function remove()
    {
        return $this->deleteContent( 'site', 'Content', 'folder' );
    }
}
