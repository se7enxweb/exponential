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
            public $name, $fails, $rows, $failTable = '', $deleted = array();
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
            function arrayQuery( $sql, $params = array(), $server = false ) { return $this->fails ? false : array(); }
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
}
