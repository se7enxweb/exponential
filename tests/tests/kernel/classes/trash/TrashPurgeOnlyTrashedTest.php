<?php
/**
 * The trash purges only what is in the trash: kernel/private/classes/services/trash.php (Exponential\Service\Trash)
 * and its callers, the Remove and Empty buttons of kernel/private/classes/views/content/trash.php.
 *
 *  TP-01 Remove on the trash page with the id of a published object posted: the object stays, published
 *  TP-02 purgeObjects() of a trashed object purges it
 *  TP-03 purgeObjects() of a published object skips it: it still exists, published, with its node
 *  TP-04 purgeObjects() of a mixed list purges only the trashed objects and counts only them
 *  TP-05 trashedIDs() names the ids of the list that are in the trash (status archived), each once
 *  TP-06 Empty (emptyTrash()) leaves a published object alone even when a stale trash row names it, and
 *        drops that row, so the batches end
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

// The kernel wrappers that build the fixtures; the test bootstrap does not load them.
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/node.php';
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/object.php';

class TrashPurgeOnlyTrashedTest extends PHPUnit\Framework\TestCase
{
    protected $backupGlobals = false;

    /** @var int[] objects this test created, removed again in tearDown() */
    private $created = array();

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // the kernel starts here, outside the tests: its error and exception handlers are not counted as theirs
        ezpLiveInstallation::requireOrSkip();
    }

    public function setUp(): void
    {
        parent::setUp();
        ezpLiveInstallation::requireOrSkip();
        $this->created = array();
        if ( !class_exists( 'Exponential\\Service\\Trash' ) )
            require_once 'kernel/private/classes/services/trash.php';
        eZUser::fetch( 14 )->loginCurrent();
        eZContentObject::clearCache();
    }

    public function tearDown(): void
    {
        unset( $_POST['RemoveButton'], $_POST['DeleteIDArray'] );
        if ( $this->created )
        {
            $db = eZDB::instance();
            $db->query( 'DELETE FROM ezcontentobject_trash WHERE contentobject_id IN (' . implode( ',', array_map( 'intval', $this->created ) ) . ')' );
            eZContentObject::clearCache();
            foreach ( $this->created as $id )
            {
                $object = eZContentObject::fetch( $id );
                if ( $object instanceof eZContentObject )
                {
                    $db->begin();
                    $object->purge();
                    $db->commit();
                }
            }
        }
        eZContentObject::clearCache();
        parent::tearDown();
    }

    /** TP-01 */
    public function testRemoveButtonKeepsAPublishedObject()
    {
        $published = $this->folder( 'Published' );
        $trashed = $this->trashedFolder( 'Trashed' );

        $_POST['RemoveButton'] = '1';
        $_POST['DeleteIDArray'] = array( (string)$published, (string)$trashed );
        $module = eZModule::exists( 'content' );
        $this->assertInstanceOf( 'eZModule', $module );
        $view = \Exponential\View\Kernel\Content\Trash::create( 'kernel/content/trash.php' );
        $errorHandler = self::currentErrorHandler();
        $exceptionHandler = self::currentExceptionHandler();
        $level = ob_get_level();
        ob_start();
        try
        {
            $view->run( array( 'Params' => array( 'Module' => $module, 'Offset' => 0 ), 'Module' => $module ) );
        }
        catch ( Throwable $e )
        {
            // the list rendered after the purge is not what this test is about
        }
        while ( ob_get_level() > $level )
            ob_end_clean();
        // the page's template engine installs handlers of its own: leave the ones PHPUnit had
        for ( $i = 0; $i < 10 && self::currentErrorHandler() !== $errorHandler; $i++ )
            restore_error_handler();
        for ( $i = 0; $i < 10 && self::currentExceptionHandler() !== $exceptionHandler; $i++ )
            restore_exception_handler();

        $this->assertSame( eZContentObject::STATUS_PUBLISHED, $this->objectStatus( $published ), 'the published object posted to Remove was purged' );
        $this->assertNull( $this->objectStatus( $trashed ), 'the trashed object posted to Remove is purged' );
    }

    /** TP-02 */
    public function testTrashedObjectIsPurged()
    {
        $trashed = $this->trashedFolder( 'Trashed' );
        $this->assertSame( 1, \Exponential\Service\Trash::purgeObjects( array( $trashed ) ) );
        $this->assertNull( $this->objectStatus( $trashed ) );
        $this->assertNull( eZContentObjectTrashNode::fetchByContentObjectID( $trashed ) );
    }

    /** TP-03 */
    public function testPublishedObjectIsSkipped()
    {
        $published = $this->folder( 'Published' );
        $this->assertSame( 0, \Exponential\Service\Trash::purgeObjects( array( $published ) ) );
        $this->assertSame( eZContentObject::STATUS_PUBLISHED, $this->objectStatus( $published ) );
        $this->assertInstanceOf( 'eZContentObjectTreeNode', eZContentObject::fetch( $published )->attribute( 'main_node' ) );
    }

    /** TP-04 */
    public function testMixedListPurgesOnlyTheTrashed()
    {
        $published = $this->folder( 'Published' );
        $trashedA = $this->trashedFolder( 'Trashed A' );
        $trashedB = $this->trashedFolder( 'Trashed B' );

        $purged = \Exponential\Service\Trash::purgeObjects( array( $trashedA, $published, 'x', 999999999, $trashedB, $trashedA ) );

        $this->assertSame( 2, $purged );
        $this->assertNull( $this->objectStatus( $trashedA ) );
        $this->assertNull( $this->objectStatus( $trashedB ) );
        $this->assertSame( eZContentObject::STATUS_PUBLISHED, $this->objectStatus( $published ) );
    }

    /** TP-05 */
    public function testTrashedIDs()
    {
        $published = $this->folder( 'Published' );
        $trashed = $this->trashedFolder( 'Trashed' );
        $this->assertSame( array( $trashed ),
                           \Exponential\Service\Trash::trashedIDs( array( $published, (string)$trashed, $trashed, 0, -1, 'x', 999999999 ) ) );
        $this->assertSame( array(), \Exponential\Service\Trash::trashedIDs( array() ) );
        $this->assertSame( array(), \Exponential\Service\Trash::trashedIDs( 'not a list' ) );
    }

    /** TP-06 */
    public function testEmptyTrashSkipsAPublishedObjectWithAStaleTrashRow()
    {
        $published = $this->folder( 'Published' );
        $trashed = $this->trashedFolder( 'Trashed' );
        // a trash row left behind for an object that is published again (an interrupted restore)
        $row = eZDB::instance()->arrayQuery( 'SELECT * FROM ezcontentobject_trash WHERE contentobject_id=' . $trashed );
        $this->assertNotEmpty( $row );
        $stale = $row[0];
        $stale['contentobject_id'] = $published;
        $stale['node_id'] = (int)$stale['node_id'] + 900000;
        $db = eZDB::instance();
        $columns = array_keys( $stale );
        $values = array();
        foreach ( $stale as $value )
            $values[] = $value === null ? 'NULL' : "'" . $db->escapeString( (string)$value ) . "'";
        $db->query( 'INSERT INTO ezcontentobject_trash (' . implode( ',', $columns ) . ') VALUES (' . implode( ',', $values ) . ')' );

        $result = \Exponential\Service\Trash::emptyTrash( 100, 0 );

        $this->assertTrue( $result['ok'] );
        $this->assertNull( $this->objectStatus( $trashed ) );
        $this->assertSame( eZContentObject::STATUS_PUBLISHED, $this->objectStatus( $published ), 'Empty purged a published object' );
        $this->assertNull( eZContentObjectTrashNode::fetchByContentObjectID( $published ), 'the stale trash row is dropped' );
    }

    private static function currentErrorHandler()
    {
        $handler = set_error_handler( 'var_dump' );
        restore_error_handler();
        return $handler;
    }

    private static function currentExceptionHandler()
    {
        $handler = set_exception_handler( 'var_dump' );
        restore_exception_handler();
        return $handler;
    }

    /**
     * @return int the id of a published folder below the content root
     */
    private function folder( $name )
    {
        $folder = new ezpObject( 'folder', 2 );
        $folder->name = $name;
        $folder->publish();
        $id = (int)$folder->attribute( 'id' );
        $this->created[] = $id;
        return $id;
    }

    /**
     * @return int the id of a folder moved to the trash
     */
    private function trashedFolder( $name )
    {
        $id = $this->folder( $name );
        $object = eZContentObject::fetch( $id );
        eZContentObjectTreeNode::removeSubtrees( array( (int)$object->attribute( 'main_node_id' ) ), true );
        eZContentObject::clearCache();
        $this->assertSame( eZContentObject::STATUS_ARCHIVED, $this->objectStatus( $id ) );
        $this->assertInstanceOf( 'eZContentObjectTrashNode', eZContentObjectTrashNode::fetchByContentObjectID( $id ) );
        return $id;
    }

    /**
     * @return int|null the object's status, null when it is gone
     */
    private function objectStatus( $id )
    {
        eZContentObject::clearCache();
        $rows = eZDB::instance()->arrayQuery( 'SELECT status FROM ezcontentobject WHERE id=' . (int)$id );
        return $rows ? (int)$rows[0]['status'] : null;
    }
}
