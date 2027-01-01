<?php
/**
 * File containing the eZContentClassUndefinedColumnsTest class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 * @group database
 */

/**
 * Another system that shares the database has columns of its own in the tables of the content types. Storing a content
 * type removes its rows and inserts them again, and keeps the values in those columns.
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentClassUndefinedColumnsTest extends ezpDatabaseTestCase
{
    const COLUMN = 'is_thumbnail';

    /** @var ezpClass */
    private $class;

    public function setUp(): void
    {
        parent::setUp();
        $this->class = new ezpClass( 'Undefined columns', 'undefined_columns', '<name>' );
        $this->class->add( 'Name', 'name' );
        $this->class->add( 'Picture', 'picture' );
        $this->class->store();
    }

    public function testStoringADraftAsTheDefinedClassKeepsTheValue()
    {
        $this->addColumn( 'ezcontentclass_attribute' );
        $this->mark( 'picture', eZContentClass::VERSION_STATUS_DEFINED );

        $draft = $this->openDraft();
        $this->assertSame( array( 'name' => 0, 'picture' => 1 ), $this->marks( eZContentClass::VERSION_STATUS_TEMPORARY ), 'draft' );

        $draft->storeDefined( $draft->fetchAttributes() );
        $this->assertSame( array( 'name' => 0, 'picture' => 1 ), $this->marks( eZContentClass::VERSION_STATUS_DEFINED ), 'stored' );
        $this->assertSame( array(), $this->marks( eZContentClass::VERSION_STATUS_TEMPORARY ), 'the draft is gone' );
    }

    public function testTheValueOfTheDraftCounts()
    {
        $this->addColumn( 'ezcontentclass_attribute' );
        $this->mark( 'picture', eZContentClass::VERSION_STATUS_DEFINED );
        $draft = $this->openDraft();
        $this->mark( 'name', eZContentClass::VERSION_STATUS_TEMPORARY );
        $this->mark( 'picture', eZContentClass::VERSION_STATUS_TEMPORARY, 0 );

        $draft->store( $draft->fetchAttributes() );
        $this->assertSame( array( 'name' => 1, 'picture' => 0 ), $this->marks( eZContentClass::VERSION_STATUS_TEMPORARY ), 'draft stored again' );

        $draft->storeDefined( $draft->fetchAttributes() );
        $this->assertSame( array( 'name' => 1, 'picture' => 0 ), $this->marks( eZContentClass::VERSION_STATUS_DEFINED ), 'stored' );
    }

    public function testARemovedAttributeStaysRemoved()
    {
        $this->addColumn( 'ezcontentclass_attribute' );
        $this->mark( 'picture', eZContentClass::VERSION_STATUS_DEFINED );
        $draft = $this->openDraft();

        $rest = array_values( array_filter( $draft->fetchAttributes(), function ( $attribute ) {
            return $attribute->attribute( 'identifier' ) !== 'picture';
        } ) );
        $draft->storeDefined( $rest );
        $this->assertSame( array( 'name' => 0 ), $this->marks( eZContentClass::VERSION_STATUS_DEFINED ) );
    }

    public function testAColumnOfTheClassItselfIsKept()
    {
        $this->addColumn( 'ezcontentclass' );
        $db = eZDB::instance();
        $db->query( 'UPDATE ezcontentclass SET ' . self::COLUMN . '=1 WHERE id=' . (int)$this->class->id );

        $draft = $this->openDraft();
        $draft->storeDefined( $draft->fetchAttributes() );

        $rows = $db->arrayQuery( 'SELECT version, ' . self::COLUMN . ' FROM ezcontentclass WHERE id=' . (int)$this->class->id );
        $this->assertCount( 1, $rows );
        $this->assertSame( 0, (int)$rows[0]['version'] );
        $this->assertSame( 1, (int)$rows[0][self::COLUMN] );
    }

    public function testAnEmptyValueIsKeptToo()
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( 'SELECT * FROM ezcontentclass_attribute', array( 'limit' => 1 ) );
        if ( !array_key_exists( 'hint_length', $rows[0] ) )
            $db->query( 'ALTER TABLE ezcontentclass_attribute ADD hint_length INTEGER DEFAULT 5' );
        $where = ' WHERE contentclass_id=' . (int)$this->class->id . " AND identifier='picture'";
        $db->query( 'UPDATE ezcontentclass_attribute SET hint_length=NULL' . $where );

        $draft = $this->openDraft();
        $draft->storeDefined( $draft->fetchAttributes() );
        $rows = $db->arrayQuery( 'SELECT hint_length FROM ezcontentclass_attribute' . $where );
        $this->assertCount( 1, $rows );
        $this->assertNull( $rows[0]['hint_length'] );
    }

    public function testACopyTakesTheValuesAlong()
    {
        $this->addColumn( 'ezcontentclass_attribute' );
        $this->mark( 'picture', eZContentClass::VERSION_STATUS_DEFINED );

        $class = eZContentClass::fetch( $this->class->id );
        $copy = clone $class;
        $copy->initializeCopy( $class );
        $copy->setAttribute( 'version', eZContentClass::VERSION_STATUS_TEMPORARY );
        $copy->store();
        $ids = array();
        foreach ( $class->fetchAttributes() as $attribute )
        {
            $attributeCopy = clone $attribute;
            $attributeCopy->dataType()->cloneClassAttribute( $attribute, $attributeCopy );
            $attributeCopy->setAttribute( 'contentclass_id', $copy->attribute( 'id' ) );
            $attributeCopy->setAttribute( 'version', eZContentClass::VERSION_STATUS_TEMPORARY );
            $attributeCopy->store();
            $ids[(int)$attribute->attribute( 'id' )] = (int)$attributeCopy->attribute( 'id' );
        }
        $copy->copyUndefinedColumns( $class, $ids );
        $copy->storeDefined( $copy->fetchAttributes() );

        $this->assertSame( array( 'name' => 0, 'picture' => 1 ),
                           $this->marks( eZContentClass::VERSION_STATUS_DEFINED, $copy->attribute( 'id' ) ) );
    }

    public function testWithoutSuchColumnsTheClassIsStoredAsBefore()
    {
        $draft = $this->openDraft();
        $draft->storeDefined( $draft->fetchAttributes() );

        $stored = eZContentClass::fetch( $this->class->id );
        $identifiers = array();
        foreach ( $stored->fetchAttributes() as $attribute )
            $identifiers[] = $attribute->attribute( 'identifier' );
        $this->assertSame( array( 'name', 'picture' ), $identifiers );
    }

    /** Opens the class for editing, as class/edit does. */
    private function openDraft()
    {
        $class = eZContentClass::fetch( $this->class->id );
        $attributes = $class->fetchAttributes();
        $class->setVersion( eZContentClass::VERSION_STATUS_TEMPORARY, $attributes );
        $class->store( $attributes );
        return eZContentClass::fetch( $this->class->id, true, eZContentClass::VERSION_STATUS_TEMPORARY );
    }

    /** Every test of the class uses the same database: the column is there once. */
    private function addColumn( $table )
    {
        $db = eZDB::instance();
        $row = $db->arrayQuery( "SELECT * FROM $table", array( 'limit' => 1 ) )[0];
        if ( !array_key_exists( self::COLUMN, $row ) )
            $db->query( "ALTER TABLE $table ADD " . self::COLUMN . ' INTEGER DEFAULT 0 NOT NULL' );
    }

    private function mark( $identifier, $version, $value = 1 )
    {
        eZDB::instance()->query( 'UPDATE ezcontentclass_attribute SET ' . self::COLUMN . '=' . (int)$value
                                 . ' WHERE contentclass_id=' . (int)$this->class->id . ' AND version=' . (int)$version
                                 . " AND identifier='$identifier'" );
    }

    /** @return array identifier => value of the column, by placement */
    private function marks( $version, $classID = null )
    {
        $marks = array();
        foreach ( eZDB::instance()->arrayQuery( 'SELECT identifier, ' . self::COLUMN . ' FROM ezcontentclass_attribute WHERE contentclass_id='
                                                . (int)( $classID ?? $this->class->id ) . ' AND version=' . (int)$version . ' ORDER BY placement' ) as $row )
            $marks[$row['identifier']] = (int)$row[self::COLUMN];
        return $marks;
    }
}
