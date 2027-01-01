<?php
/**
 * Removing a VAT type (eZVatType::removeThis()), the check that runs on every engine the same way: SQLite in process
 * (eZVatTypeRemovalSqliteTest), MongoDB (eZVatTypeRemovalMongoDBTest), MySQL and PostgreSQL
 * (eZVatTypeRemovalDatabaseTest). Each gives a connection with the kernel schema
 * and the clean data.
 *
 *  VR-1 every product that used the type gets the default type of its class, also when there are more products than
 *       one portion (50); products with another type stay as they are
 *  VR-3 each version of a price field is decided by its own value: versions and drafts with the removed type get the
 *       default, whether the published version has the type or not, and keep their own "including VAT"; those with
 *       another type stay. Also where the versions of a field lie on the border of a portion
 *  VR-4 the default comes from the stored class, not from a draft of it
 *  VR-2 it ends, and the products stay as they are, when the default type of the class is the removed type itself
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/migration/expMigrationRunnerEngineChecks.php';

trait eZVatTypeRemovalEngineChecks
{
    use expMigrationRunnerEngineChecks;

    /**
     * A product class with the default VAT type $default, 120 products with the VAT type $vat and one with $other.
     *
     * @param int $base the first id of the rows
     * @return callable gives the stored values, value => number of products
     */
    private function products( $base, $default, $vat, $other )
    {
        $db = eZDB::instance();
        $rows = array( "INSERT INTO ezcontentclass ( id, version, identifier, contentobject_name ) VALUES ( $base, 0, 'vr_$base', '' )",
                       "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, serialized_name_list, data_float1 )
                        VALUES ( $base, 0, $base, 'price', 'ezprice', '', $default )" );
        for ( $i = 0; $i <= 120; $i++ )
        {
            $id = $base + $i;
            $value = ( $i === 60 ? $other : $vat ) . ',1';
            $rows[] = "INSERT INTO ezcontentobject ( id, contentclass_id, current_version, status, name, remote_id ) VALUES ( $id, $base, 1, 1, 'Product $i', 'vr_$id' )";
            $rows[] = "INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, data_type_string, data_text, language_code )
                       VALUES ( $id, 1, $id, $base, 'ezprice', '$value', 'eng-US' )";
        }
        foreach ( $rows as $sql )
            $this->assertNotFalse( $db->query( $sql ), $sql );
        return function () use ( $base )
        {
            $values = array();
            foreach ( eZPersistentObject::fetchObjectList( eZContentObjectAttribute::definition(), array( 'id', 'data_text' ),
                                                           array( 'contentclassattribute_id' => $base ), null, null, false ) as $row )
                $values[] = $row['data_text'];
            $values = array_count_values( $values );
            ksort( $values );
            return $values;
        };
    }

    private function vatType( $name )
    {
        $type = new eZVatType( array( 'id' => null, 'name' => $name, 'percentage' => 10 ) );
        $type->store();
        return $type;
    }

    /** VR-1 */
    public function testEveryProductGetsTheDefaultType()
    {
        $default = $this->vatType( 'VR default' );
        $other = $this->vatType( 'VR other' );
        $removed = $this->vatType( 'VR removed' );
        $defaultID = (int)$default->attribute( 'id' );
        $otherID = (int)$other->attribute( 'id' );
        $removedID = (int)$removed->attribute( 'id' );
        $values = $this->products( 81000, $defaultID, $removedID, $otherID );
        $this->assertEquals( array( "$removedID,1" => 120, "$otherID,1" => 1 ), $values() );

        $removed->removeThis();
        $this->assertEquals( array( "$defaultID,1" => 120, "$otherID,1" => 1 ), $values() );
        $this->assertNull( eZVatType::fetch( $removedID ) );
    }

    /** VR-2 */
    public function testItEndsWhenTheDefaultIsTheRemovedType()
    {
        $other = (int)$this->vatType( 'VR other' )->attribute( 'id' );
        $removed = (int)$this->vatType( 'VR its own default' )->attribute( 'id' );
        $values = $this->products( 82000, $removed, $removed, $other );
        eZVatType::resetToDefaultInProducts( $removed );
        $this->assertEquals( array( "$removed,1" => 120, "$other,1" => 1 ), $values() );
    }

    /** VR-3 */
    public function testEachVersionIsDecidedByItsOwnValue()
    {
        $default = (int)$this->vatType( 'VR default' )->attribute( 'id' );
        $other = (int)$this->vatType( 'VR other' )->attribute( 'id' );
        $removed = (int)$this->vatType( 'VR removed' )->attribute( 'id' );
        $this->products( 83000, $default, $removed, $other );
        // the published version of every product is version 2 now; 41 products have the removed type in three versions
        $db = eZDB::instance();
        $add = function ( $id, $version, $value ) use ( $db )
        {
            $sql = "INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, data_type_string, data_text, language_code )
                    VALUES ( $id, $version, $id, 83000, 'ezprice', '$value', 'eng-US' )";
            $this->assertNotFalse( $db->query( $sql ), $sql );
        };
        $expected = array();
        for ( $i = 0; $i <= 120; $i++ )
        {
            $id = 83000 + $i;
            $expected["$id-1"] = ( $i === 60 ? $other : $default ) . ',1';
            if ( $i <= 40 )
            {
                $add( $id, 2, "$removed,2" );
                $add( $id, 3, "$removed,1" );
                $expected["$id-2"] = "$default,2";
                $expected["$id-3"] = "$default,1";
            }
            elseif ( $i <= 80 )
            {
                // the published version has another type, version 1 and the draft have the removed one
                $add( $id, 2, "$other,2" );
                $add( $id, 3, "$removed,2" );
                $expected["$id-2"] = "$other,2";
                $expected["$id-3"] = "$default,2";
            }
            else
            {
                // the published version has the removed type, the draft another one
                $add( $id, 2, "$removed,1" );
                $add( $id, 3, "$other,2" );
                $expected["$id-2"] = "$default,1";
                $expected["$id-3"] = "$other,2";
            }
        }
        $this->assertNotFalse( $db->query( 'UPDATE ezcontentobject SET current_version=2 WHERE contentclass_id=83000' ) );

        eZVatType::resetToDefaultInProducts( $removed );
        $found = array();
        foreach ( eZPersistentObject::fetchObjectList( eZContentObjectAttribute::definition(), array( 'id', 'version', 'data_text' ),
                                                       array( 'contentclassattribute_id' => 83000 ), null, null, false ) as $row )
            $found["$row[id]-$row[version]"] = $row['data_text'];
        ksort( $found );
        ksort( $expected );
        $this->assertSame( $expected, $found );
    }

    /** VR-4 */
    public function testTheDefaultOfAClassDraftIsNotUsed()
    {
        $default = (int)$this->vatType( 'VR default' )->attribute( 'id' );
        $other = (int)$this->vatType( 'VR other' )->attribute( 'id' );
        $removed = (int)$this->vatType( 'VR removed' )->attribute( 'id' );
        $values = $this->products( 84000, $default, $removed, $other );
        $db = eZDB::instance();
        // the class is being edited: version 1 is the draft, with another default
        foreach ( array( "INSERT INTO ezcontentclass ( id, version, identifier, serialized_name_list ) VALUES ( 84000, 1, 'vr_84000', '' )",
                         "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, serialized_name_list, data_float1 )
                          VALUES ( 84000, 1, 84000, 'price', 'ezprice', '', $other )" ) as $sql )
            $this->assertNotFalse( $db->query( $sql ), $sql );
        eZVatType::resetToDefaultInProducts( $removed );
        $this->assertEquals( array( "$default,1" => 120, "$other,1" => 1 ), $values() );
    }
}
