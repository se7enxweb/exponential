<?php
/**
 * eZContentClass::fetchAllClasses() on every engine the database tests run on (MySQL/MariaDB, PostgreSQL, SQLite):
 * the defined classes of the clean data, ordered by name, as objects and as rows, and filtered by class group.
 * PostgreSQL refused its query (SELECT DISTINCT cc.* ... ORDER BY the class name, which was not selected) and the
 * function returned no class at all there.
 *
 *  CC-01 - as objects: every defined class, ordered by name, folder and article among them
 *  CC-02 - as rows: id and name, the same classes in the same order
 *  CC-03 - a group filter: the classes of the group, and the others with the filter reversed
 *  CC-04 - canInstantiateClassList(): a class with a name in two languages is there once, as rows with the name of the
 *          first site language, and none is lost
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentClassFetchAllClassesTest extends ezpDatabaseTestCase
{
    /** @return string[] the identifiers of the classes, in their order */
    private static function identifiers( array $classes )
    {
        return array_map( function ( $class ) { return $class->attribute( 'identifier' ); }, $classes );
    }

    /** CC-01 */
    public function testAllClassesAsObjectsOrderedByName()
    {
        $classes = eZContentClass::fetchAllClasses();
        $this->assertNotEmpty( $classes, 'the defined classes of the clean data' );
        $this->assertContainsOnlyInstancesOf( 'eZContentClass', $classes );
        $identifiers = self::identifiers( $classes );
        $this->assertContains( 'folder', $identifiers );
        $this->assertContains( 'article', $identifiers );
        $this->assertSame( count( $identifiers ), count( array_unique( $identifiers ) ), 'each class once' );
        $names = array_map( function ( $class ) { return $class->attribute( 'name' ); }, $classes );
        $sorted = $names;
        usort( $sorted, 'strcmp' );
        $this->assertSame( array_map( 'strtolower', $sorted ), array_map( 'strtolower', $names ), 'ordered by name' );
        foreach ( $classes as $class )
            $this->assertSame( eZContentClass::VERSION_STATUS_DEFINED, (int)$class->attribute( 'version' ) );
    }

    /** CC-02 */
    public function testAllClassesAsRows()
    {
        $rows = eZContentClass::fetchAllClasses( false );
        $this->assertNotEmpty( $rows );
        $ids = array_map( function ( $row ) { return (int)$row['id']; }, $rows );
        $objects = array_map( function ( $class ) { return (int)$class->attribute( 'id' ); }, eZContentClass::fetchAllClasses() );
        $this->assertSame( $objects, $ids, 'the same classes in the same order' );
    }

    /** CC-03 */
    public function testGroupFilter()
    {
        $all = self::identifiers( eZContentClass::fetchAllClasses() );
        $inGroup = self::identifiers( eZContentClass::fetchAllClasses( true, true, array( 1 ) ) );
        $outside = self::identifiers( eZContentClass::fetchAllClasses( true, false, array( 1 ) ) );
        $this->assertContains( 'folder', $inGroup, 'folder is in the group Content (1)' );
        $this->assertNotContains( 'folder', $outside );
        $this->assertSame( array(), array_values( array_intersect( $inGroup, $outside ) ) );
        $both = array_merge( $inGroup, $outside );
        sort( $both );
        $sortedAll = $all;
        sort( $sortedAll );
        $this->assertSame( $sortedAll, $both, 'the group and the rest are every class' );
    }

    /** CC-04 */
    public function testAClassWithTwoNamesIsListedOnce()
    {
        $current = eZUser::currentUserID();
        $first = eZContentLanguage::topPriorityLanguage()->attribute( 'locale' );
        $language = eZContentLanguage::addLanguage( 'nor-NO', 'Norsk' );
        $folder = eZContentClass::fetchByIdentifier( 'folder' );
        try
        {
            eZUser::setCurrentlyLoggedInUser( eZUser::fetchByName( 'admin' ), 14 );
            $expected = array_column( eZContentClass::fetchAllClasses( false, true, array( 1 ) ), 'name', 'id' );
            $folder->setName( 'Mappe', 'nor-NO' );
            $folder->store();
            eZContentLanguage::setPrioritizedLanguages( array( $first, 'nor-NO' ) );
            $rows = eZContentClass::canInstantiateClassList( false, true, array( 1 ) );
            $this->assertSame( count( $expected ), count( $rows ), 'each class once' );
            $this->assertEquals( $expected, array_column( $rows, 'name', 'id' ), 'the names in the first language' );
            $identifiers = self::identifiers( eZContentClass::canInstantiateClassList( true, true, array( 1 ) ) );
            $this->assertSame( count( $expected ), count( $identifiers ) );
            $this->assertSame( array_values( array_unique( $identifiers ) ), array_values( $identifiers ) );
            eZContentLanguage::clearPrioritizedLanguages();
            eZContentLanguage::setPrioritizedLanguages( array( 'nor-NO', $first ) );
            $rows = eZContentClass::canInstantiateClassList( false, true, array( 1 ) );
            $this->assertSame( 'Mappe', array_column( $rows, 'name', 'id' )[$folder->attribute( 'id' )] );
            $this->assertSame( count( $expected ), count( $rows ) );
        }
        finally
        {
            eZContentLanguage::clearPrioritizedLanguages();
            $folder->removeTranslation( $language->attribute( 'id' ) );
            eZContentLanguage::removeLanguage( $language->attribute( 'id' ) );
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $current ), $current );
        }
    }
}
