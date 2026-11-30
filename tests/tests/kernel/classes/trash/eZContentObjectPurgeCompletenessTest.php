<?php
/**
 * Purge and the move to the trash have to reach every stored attribute row of an object.
 *
 * The fixture is an image object with eight published versions, each with an image of its own, and one
 * translation, so that it has far more attribute rows than one page of any paging loop.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

// The kernel wrappers that build the fixtures; the test bootstrap does not load them.
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/node.php';
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/object.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentObjectPurgeCompletenessTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var string[] copied image files to remove again */
    private $copies = array();

    public function setUp(): void
    {
        parent::setUp();
        if ( !eZContentLanguage::fetchByLocale( 'ger-DE' ) )
        {
            eZContentLanguage::addLanguage( 'ger-DE', 'German' );
        }
        eZUser::fetch( 14 )->loginCurrent();
    }

    public function tearDown(): void
    {
        foreach ( $this->copies as $copy )
        {
            if ( file_exists( $copy ) )
            {
                unlink( $copy );
            }
        }
        $this->copies = array();
        eZContentObject::clearCache();
        parent::tearDown();
    }

    public function testVisitStoredAttributesHandsEveryRowOnce()
    {
        $object = $this->imageObjectWithManyRows();
        $objectID = (int)$object->attribute( 'id' );

        $seen = $this->visitedKeys( $objectID );

        $this->assertSame( $this->storedKeys( $objectID ), $seen );

        $this->assertSame( array(), $this->visitedKeys( 999999999 ) );
    }

    public function testVisitStoredAttributesSkipsRowsWithoutADatatype()
    {
        $object = $this->imageObjectWithManyRows();
        $objectID = (int)$object->attribute( 'id' );

        $db = eZDB::instance();
        $row = $db->arrayQuery( "SELECT id, version FROM ezcontentobject_attribute
                                 WHERE contentobject_id=$objectID AND version=1 ORDER BY id", array( 'limit' => 1 ) );
        $this->assertNotEmpty( $row );
        $skipped = $row[0]['id'] . '/' . $row[0]['version'];
        $db->query( "UPDATE ezcontentobject_attribute SET data_type_string='expnosuchtype'
                     WHERE contentobject_id=$objectID AND id=" . (int)$row[0]['id'] . " AND version=1" );

        $expected = array_values( array_diff( $this->storedKeys( $objectID ), array( $skipped ) ) );
        $this->assertSame( $expected, $this->visitedKeys( $objectID ) );
    }

    public function testPurgeRemovesTheImagesOfEveryVersion()
    {
        $object = $this->imageObjectWithManyRows();
        $objectID = (int)$object->attribute( 'id' );
        $paths = $this->imagePathsOf( $objectID );
        $this->assertGreaterThan( 8, count( $paths ) );
        foreach ( $paths as $path )
        {
            $this->assertFileExists( $path );
        }

        $db = eZDB::instance();
        $db->begin();
        $object->purge();
        $db->commit();

        foreach ( $paths as $key => $path )
        {
            $this->assertFileDoesNotExist( $path, "image of $key was left behind by purge()" );
        }
    }

    public function testPurgeRemovesTheUrlAliasesOfItsLocations()
    {
        $parent = new ezpObject( 'folder', 2 );
        $parent->name = 'Parent';
        $parent->publish();
        $other = new ezpObject( 'folder', 2 );
        $other->name = 'Other';
        $other->publish();

        $alex = new ezpObject( 'folder', $parent->mainNode->attribute( 'node_id' ) );
        $alex->name = 'Alex';
        $alex->publish();
        $alex->refresh();
        $second = $alex->addNode( $other->mainNode->attribute( 'node_id' ) );

        $nodeIDs = array( (int)$alex->mainNode->attribute( 'node_id' ), (int)$second->attribute( 'node_id' ) );
        $oldPath = $alex->mainNode->urlAlias();
        foreach ( $nodeIDs as $nodeID )
        {
            $this->assertNotEmpty( eZURLAliasML::fetchByAction( 'eznode', $nodeID ), "node $nodeID has aliases before the purge" );
        }

        $object = eZContentObject::fetch( (int)$alex->attribute( 'id' ) );
        $db = eZDB::instance();
        $db->begin();
        $object->purge();
        $db->commit();

        foreach ( $nodeIDs as $nodeID )
        {
            $this->assertEmpty( eZURLAliasML::fetchByAction( 'eznode', $nodeID ), "aliases of node $nodeID remain" );
        }
        $this->assertFalse( eZURLAliasML::translate( $oldPath ), 'the old path still resolves' );

        $again = new ezpObject( 'folder', $parent->mainNode->attribute( 'node_id' ) );
        $again->name = 'Alex';
        $again->publish();
        $again->refresh();
        $this->assertSame( $oldPath, $again->mainNode->urlAlias() );
    }

    public function testTrashMovesEveryImageOnce()
    {
        $object = $this->imageObjectWithManyRows();
        $objectID = (int)$object->attribute( 'id' );
        $paths = $this->imagePathsOf( $objectID );
        $this->assertGreaterThan( 8, count( $paths ) );

        $trashNode = eZContentObjectTrashNode::createFromNode( $object->attribute( 'main_node' ) );
        $trashNode->storeToTrash();

        foreach ( $paths as $key => $path )
        {
            $this->assertFileDoesNotExist( $path, "image of $key was not moved to the trash" );
            $trashed = dirname( $path ) . '/trashed/' . md5( pathinfo( $path, PATHINFO_FILENAME ) ) . '.' . pathinfo( $path, PATHINFO_EXTENSION );
            $this->assertFileExists( $trashed, "image of $key is not in the trashed folder" );
            $this->copies[] = $trashed;
        }
    }

    public function testFewAttributeRowsAreHandledAsBefore()
    {
        $base = dirname( __DIR__, 2 ) . '/datatypes/ezimage/ezimagefile_regression_issue16078.png';
        $image = new ezpObject( 'image', 2 );
        $image->name = __CLASS__ . ' few';
        $image->image = $this->imageCopy( $base, 21 );
        $image->publish();
        $image->refresh();
        $objectID = (int)$image->object->attribute( 'id' );
        $this->assertSame( $this->storedKeys( $objectID ), $this->visitedKeys( $objectID ) );
        $paths = $this->imagePathsOf( $objectID );
        $this->assertCount( 1, $paths );

        $db = eZDB::instance();
        $db->begin();
        eZContentObject::fetch( $objectID )->purge();
        $db->commit();

        $this->assertFileDoesNotExist( reset( $paths ) );
        $this->assertSame( array(), $this->storedKeys( $objectID ) );
    }

    /**
     * @return string[] "id/version" in the order the visitor was called
     */
    private function visitedKeys( $objectID )
    {
        $seen = array();
        eZContentObject::visitStoredAttributes(
            $objectID,
            function ( $dataType, $attribute ) use ( &$seen )
            {
                $this->assertInstanceOf( 'eZDataType', $dataType );
                $seen[] = $attribute->attribute( 'id' ) . '/' . $attribute->attribute( 'version' );
            }
        );
        return $seen;
    }

    /**
     * @return string[] "id/version" of every row in the table, ordered by id and version
     */
    private function storedKeys( $objectID )
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT id, version FROM ezcontentobject_attribute
                                               WHERE contentobject_id=" . (int)$objectID . " ORDER BY id, version" );
        $keys = array();
        foreach ( $rows as $row )
        {
            $keys[] = $row['id'] . '/' . $row['version'];
        }
        return $keys;
    }

    /**
     * An image object with eight published versions, each with its own image, and a ger-DE translation.
     *
     * @return eZContentObject
     */
    private function imageObjectWithManyRows()
    {
        $base = dirname( __DIR__, 2 ) . '/datatypes/ezimage/ezimagefile_regression_issue16078.png';
        $this->assertFileExists( $base );

        $image = new ezpObject( 'image', 2 );
        $image->name = __CLASS__;
        $image->image = $this->imageCopy( $base, 1 );
        $image->publish();
        $image->refresh();
        $object = $image->object;

        for ( $i = 2; $i <= 8; $i++ )
        {
            $this->publishNewVersion( $object, 'eng-GB', $this->imageCopy( $base, $i ) );
        }
        $this->publishNewVersion( $object, 'ger-DE', $this->imageCopy( $base, 9 ) );

        $objectID = (int)$object->attribute( 'id' );
        $count = (int)eZDB::instance()->arrayQuery(
            "SELECT COUNT(*) AS c FROM ezcontentobject_attribute WHERE contentobject_id=$objectID" )[0]['c'];
        $this->assertGreaterThan( 20, $count );

        eZContentObject::clearCache();
        return eZContentObject::fetch( $objectID );
    }

    private function imageCopy( $base, $number )
    {
        $path = dirname( $base ) . '/ezimagefile_purge_' . md5( __CLASS__ . $number . getmypid() ) . '_' . $number . '.png';
        copy( $base, $path );
        $this->copies[] = $path;
        return $path;
    }

    private function publishNewVersion( $object, $languageCode, $imagePath )
    {
        $version = $object->createNewVersionIn( $languageCode );
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT );
        $version->store();
        foreach ( $version->contentObjectAttributes( $languageCode ) as $attribute )
        {
            if ( $attribute->attribute( 'data_type_string' ) === 'ezimage' )
            {
                $attribute->fromString( $imagePath );
                $attribute->store();
            }
        }
        ezpObject::publishContentObject( $object, $version );
    }

    /**
     * @return array "<id>/<version>/<language>" => path of the original image
     */
    private function imagePathsOf( $objectID )
    {
        $paths = array();
        $rows = eZDB::instance()->arrayQuery(
            "SELECT id, version, language_code FROM ezcontentobject_attribute
             WHERE contentobject_id=" . (int)$objectID . " AND data_type_string='ezimage' ORDER BY id, version" );
        foreach ( $rows as $row )
        {
            $attribute = eZContentObjectAttribute::fetch( (int)$row['id'], (int)$row['version'] );
            $handler = $attribute->attribute( 'content' );
            $alias = $handler->imageAlias( 'original' );
            if ( is_array( $alias ) && !empty( $alias['url'] ) )
            {
                $paths[$row['id'] . '/' . $row['version'] . '/' . $row['language_code']] = $alias['url'];
            }
        }
        return $paths;
    }

    public function testAnAgeLimitPurgesOnlyOldItems()
    {
        $old = new ezpObject( 'folder', 2 );
        $old->name = 'Old';
        $old->publish();
        $recent = new ezpObject( 'folder', 2 );
        $recent->name = 'Recent';
        $recent->publish();
        $oldID = (int)$old->attribute( 'id' );
        $recentID = (int)$recent->attribute( 'id' );

        foreach ( array( $old, $recent ) as $folder )
        {
            eZContentObject::fetch( (int)$folder->attribute( 'id' ) )->removeThis( (int)$folder->mainNode->attribute( 'node_id' ) );
        }
        $db = eZDB::instance();
        $db->query( 'UPDATE ezcontentobject_trash SET trashed = ' . ( time() - 40 * 86400 ) . ' WHERE contentobject_id = ' . $oldID );

        $this->assertTrue( \Exponential\Service\Trash::purge( eZCLI::instance(), true, false, null, 100, 0, 30 ) );
        $this->assertNull( eZContentObject::fetch( $oldID, false ), 'the old item is purged' );
        $this->assertNotEmpty( $db->arrayQuery( "SELECT 1 FROM ezcontentobject_trash WHERE contentobject_id = $recentID" ), 'the recent item stays in the trash' );

        $this->assertTrue( \Exponential\Service\Trash::purge( eZCLI::instance(), true, false, null, 100, 0, null ) );
        $this->assertEmpty( $db->arrayQuery( "SELECT 1 FROM ezcontentobject_trash WHERE contentobject_id = $recentID" ), 'without an age everything goes' );
    }
}
