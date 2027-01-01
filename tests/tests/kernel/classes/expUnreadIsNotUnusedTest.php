<?php
/**
 * Code that removes or moves something because "nothing else uses it" must not take a failed read for that answer.
 * The MongoDB driver answers a failed native read with an empty list and keeps the error apart; a statement with a
 * join that cannot be run gives false on every database. Needs no database: a stub stands in for it.
 *
 *  UU-01 rowsOrFalse(): rows and an empty list are passed on, false and a list with an error are false, an old error
 *        of the connection does not count
 *  UU-02 an image, a file and a media file count as used when the database does not answer
 *  UU-03 the basket collector removes nothing when the sessions cannot be read
 *  UU-04 the branches of other sections, the VAT types in use and the last administrator: refused, not "none"
 *  UU-05 an image file counts as used when only the objects behind its rows cannot be read
 *  UU-06 the user group of LDAP and text file accounts: found without a join, unread is not "no such group"
 *  UU-08 removing a version: an account, a keyword, an address and an unfinished draft stay when it is not known
 *        whether something else uses them
 *  UU-07 a storage scan that is not complete is told apart from a complete one
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUnreadIsNotUnusedTest extends PHPUnit\Framework\TestCase
{
    private $before;

    protected function setUp(): void
    {
        $this->before = isset( $GLOBALS['eZDBGlobalInstance'] ) ? $GLOBALS['eZDBGlobalInstance'] : null;
    }

    protected function tearDown(): void
    {
        if ( $this->before === null )
            unset( $GLOBALS['eZDBGlobalInstance'] );
        else
            $GLOBALS['eZDBGlobalInstance'] = $this->before;
    }

    /**
     * @param string $name mongo or mysql
     * @param bool $fails whether reads fail
     * @param array $rows table => rows of an aggregate()
     */
    private static function database( $name, $fails, array $rows = array() )
    {
        $db = new class( $name, $fails, $rows ) extends eZDBInterface
        {
            public $name, $fails, $rows, $failTable = '', $answers = array(), $asked = array(), $deleted = array();
            public function __construct( $name, $fails, $rows ) { $this->name = $name; $this->fails = $fails; $this->rows = $rows; $this->ErrorMessage = ''; }
            function beginQuery() { return true; }
            function commitQuery() { return true; }
            function rollbackQuery() { return true; }
            function databaseName() { return $this->name; }
            function hasRequiredServerVersion( $minVersion, $name = false ) { return false; }
            function setError( $connection = false ) { $this->ErrorMessage = ''; }
            function escapeString( $str ) { return addslashes( (string)$str ); }
            function isConnected() { return true; }
            function begin() { return true; }
            function commit() { return true; }
            function rollback() { return true; }
            function aggregate( $table, $pipeline = array() )
            {
                if ( $this->fails || $table === $this->failTable )
                {
                    $this->ErrorMessage = 'No suitable servers found';
                    return array();
                }
                return isset( $this->rows[$table] ) ? $this->rows[$table] : array();
            }
            // $answers: table => rows, or false for a failed read, of a statement on that table alone
            function arrayQuery( $sql, $params = array(), $server = false )
            {
                $this->asked[] = $sql;
                if ( $this->fails )
                    return false;
                foreach ( $this->answers as $table => $rows )
                    if ( preg_match( '/FROM\s+' . $table . '\b(?!\s*,)/', $sql ) )
                        return $rows;
                return array();
            }
            function deleteWhere( $table, $filter )
            {
                $this->deleted[] = $table;
                if ( count( $this->deleted ) > 5 )
                    throw new RuntimeException( 'rows in use are removed' );
                return true;
            }
            function query( $sql, $server = false ) { $this->deleted[] = $sql; return true; }
        };
        eZDB::setInstance( $db );
        return $db;
    }

    /** UU-01 */
    public function testRowsOrFalse()
    {
        $db = self::database( 'mongo', false );
        $db->ErrorMessage = 'an error of an earlier statement';
        $this->assertSame( array(), eZPersistentObject::rowsOrFalse( function () { return array(); } ) );
        $this->assertSame( array( 1 ), eZPersistentObject::rowsOrFalse( function () { return array( 1 ); } ) );
        $this->assertFalse( eZPersistentObject::rowsOrFalse( function () use ( $db ) { $db->ErrorMessage = 'x'; return array(); } ) );
        self::database( 'mysql', false );
        $this->assertFalse( eZPersistentObject::rowsOrFalse( function () { return false; } ) );
        $this->assertFalse( eZPersistentObject::rowsOrFalse( function () { return null; } ) );
    }

    /** UU-02 */
    public function testAFileCountsAsUsedWhenTheDatabaseDoesNotAnswer()
    {
        foreach ( array( 'mongo', 'mysql' ) as $name )
        {
            self::database( $name, true );
            $this->assertTrue( eZImageFile::isReferencedByOtherAttributes( 'var/storage/images/a.jpg', 1, 1, 'eng-US' ), $name );
            $this->assertTrue( eZImageFile::isReferencedByOtherImageFiles( 'var/storage/images/a.jpg', 1 ), $name );
            $this->assertTrue( eZImageFile::isNamedByOtherObject( 'var/storage/images/a.jpg', 1 ), $name );
            $this->assertSame( PHP_INT_MAX, eZBinaryFile::countByFileName( 'a.pdf' ), $name );
            $this->assertSame( PHP_INT_MAX, eZMedia::countByFileName( 'a.mp4' ), $name );
        }
        self::database( 'mongo', false );
        $this->assertFalse( eZImageFile::isReferencedByOtherAttributes( 'var/storage/images/a.jpg', 1, 1, 'eng-US' ) );
        $this->assertFalse( eZImageFile::isReferencedByOtherImageFiles( 'var/storage/images/a.jpg', 1 ) );
        $this->assertFalse( eZImageFile::isNamedByOtherObject( 'var/storage/images/a.jpg', 1 ) );
        $this->assertSame( 0, eZBinaryFile::countByFileName( 'a.pdf' ) );
        $this->assertSame( 0, eZMedia::countByFileName( 'a.mp4' ) );
    }

    /** UU-03 */
    public function testTheCollectorsRemoveNothing()
    {
        // the sessions cannot be read, the baskets can
        $db = self::database( 'mongo', false, array( 'ezbasket' => array( array( 'id' => 1, 'productcollection_id' => 2 ) ) ) );
        $db->failTable = 'ezsession';
        eZDBGarbageCollector::collectBaskets( 1 );
        $this->assertSame( array(), $db->deleted );
    }

    /** UU-04 */
    public function testADecisionIsRefused()
    {
        self::database( 'mysql', true );
        $node = new eZContentObjectTreeNode( array( 'node_id' => 42, 'path_string' => '/1/2/42/' ) );
        foreach ( array( function () use ( $node ) { eZContentObjectTreeNode::sectionBoundaryPaths( $node, 1 ); },
                         function () { eZVatType::fetchDependentProductsCount( 1 ); },
                         function () { eZVatType::fetchDependentClassesCount( 1 ); } ) as $i => $call )
        {
            $thrown = false;
            try { $call(); }
            catch ( RuntimeException $e ) { $thrown = true; }
            $this->assertTrue( $thrown, "call $i" );
        }
        $this->assertSame( array(), expUserManager::administratorIDs() );
        $this->assertSame( 'administrators_unread', expUserManager::refusal( 4711, 4712 ) );
        $this->assertNotSame( 'administrators_unread', expUserManager::refusalText( 'administrators_unread' ) );
    }

    /** UU-05 */
    public function testAnImageFileWhoseObjectsCannotBeReadCountsAsUsed()
    {
        $db = self::database( 'mysql', false );
        $file = array( array( 'id' => 1, 'contentobject_attribute_id' => 7, 'filepath' => 'var/storage/images/a.jpg' ) );
        $db->answers = array( 'ezimagefile' => $file, 'ezcontentobject_attribute' => false );
        $this->assertNull( eZImageFile::contentObjectIDOfAttribute( 7 ) );
        $this->assertTrue( eZImageFile::isNamedByOtherObject( 'var/storage/images/a.jpg', 1 ) );
        $this->assertFalse( eZImageFile::isNamedByObject( 'var/storage/images/a.jpg', 7 ), 'not taken over either' );
        // a row whose attribute is gone names no object
        $db->answers['ezcontentobject_attribute'] = array();
        $this->assertFalse( eZImageFile::contentObjectIDOfAttribute( 7 ) );
        $this->assertFalse( eZImageFile::isNamedByOtherObject( 'var/storage/images/a.jpg', 1 ) );
    }

    /** UU-06 */
    public function testTheGroupOfAnAccount()
    {
        $find = new ReflectionMethod( 'eZUser', 'groupLocations' );
        if ( PHP_VERSION_ID < 80100 )
            $find->setAccessible( true );
        $db = self::database( 'mysql', false );
        $db->answers = array( 'ezcontentobject' => array( array( 'id' => '13' ) ), 'ezcontentobject_tree' => array( array( 'node_id' => '15', 'contentobject_id' => '13' ) ) );
        $rows = $find->invoke( null, "name like 'Editors'", 3 );
        $this->assertSame( '15', $rows[0]['node_id'] );
        $this->assertCount( 2, $db->asked );
        foreach ( $db->asked as $sql )
            $this->assertDoesNotMatchRegularExpression( '/FROM\s+\w+\s*,/', $sql, 'no join' );
        $this->assertStringContainsString( 'contentclass_id=3', $db->asked[0] );
        foreach ( array( 'ezcontentobject', 'ezcontentobject_tree' ) as $table )
        {
            $before = $db->answers[$table];
            $db->answers[$table] = false;
            $this->assertFalse( $find->invoke( null, 'id=13' ), $table );
            $db->answers[$table] = array();
            $this->assertSame( array(), $find->invoke( null, 'id=13' ), $table );
            $db->answers[$table] = $before;
        }
    }

    /** UU-07 */
    public function testAnIncompleteScan()
    {
        $name = 'Exponential\\Command\\Kernel\\Contentcheck';
        $this->assertFalse( $name::scanIncomplete( array() ) );
        $this->assertFalse( $name::scanIncomplete( array( 'storage' => array( 'index' => 'ok' ) ) ) );
        $this->assertTrue( $name::scanIncomplete( array( 'storage' => array( 'index' => 'incomplete' ) ) ) );
        $this->assertTrue( $name::scanIncomplete( array( 'storage' => array( 'index' => 'missing' ) ) ) );
    }

    /** UU-08 */
    public function testRemovingAVersionKeepsWhatMayBeInUse()
    {
        // an address: the links cannot be read, and there are none
        foreach ( array( 'mongo', 'mysql' ) as $name )
        {
            $db = self::database( $name, true );
            $this->assertTrue( eZURLObjectLink::hasObjectLinkList( 5 ), $name );
            eZURL::removeUnlinked( array( 5 ) );
            $this->assertSame( array(), $db->deleted, $name );
            $db->fails = false;
            $this->assertFalse( eZURLObjectLink::hasObjectLinkList( 5 ), $name );
        }

        // a keyword: its own links are read, whether others have it is not
        $db = self::database( 'mysql', false );
        $link = array( array( 'id' => 3, 'keyword_id' => 3, 'keyword' => 'a', 'version' => 2, 'language_id' => 2, 'objectattribute_id' => 7 ) );
        $db->answers = array( 'ezkeyword' => $link, 'ezkeyword_attribute_link' => false );
        eZKeyword::removeVersion( 7, 2 );
        $this->assertSame( array(), preg_grep( '/DELETE FROM ezkeyword /', $db->deleted ) );

        // an account: how many versions it has is not known
        $attribute = new eZContentObjectAttribute( array( 'id' => 7, 'contentobject_id' => 14, 'version' => 2 ) );
        foreach ( array( 'mongo', 'mysql' ) as $name )
        {
            $db = self::database( $name, true );
            ( new eZUserType() )->deleteStoredObjectAttribute( $attribute, 2 );
            $this->assertSame( array(), $db->deleted, $name );
        }

        // a draft made in a relation list: whether it has a location is not known
        $db = self::database( 'mysql', false );
        $draft = array( array( 'id' => 9, 'status' => eZContentObject::STATUS_DRAFT ) );
        $db->answers = array( 'ezcontentobject' => $draft );
        $this->assertTrue( eZObjectRelationListType::isUnfinishedDraft( 9 ) );
        foreach ( array( 'ezcontentobject_tree', 'ezcontentobject_trash' ) as $table )
        {
            $db->answers = array( 'ezcontentobject' => $draft, $table => false );
            $this->assertFalse( eZObjectRelationListType::isUnfinishedDraft( 9 ), $table );
        }

        // the version itself: its fields cannot be read, so nothing of it is removed
        $db = self::database( 'mongo', true );
        ( new eZContentObjectVersion( array( 'id' => 20, 'contentobject_id' => 14, 'version' => 2 ) ) )->removeThis();
        $this->assertSame( array(), $db->deleted );
    }
}
