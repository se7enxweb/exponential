<?php
/**
 * File containing the eZKeywordVersionsEngineChecks trait
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

/**
 * Another system that shares the database links keywords to single versions, in ezkeyword_attribute_link.version.
 * The checks for every database: eZKeywordVersionsTest (SQL) and eZKeywordVersionsMongoDBTest.
 */
trait eZKeywordVersionsEngineChecks
{
    /** @var eZContentObject */
    private $object;

    /** @var int */
    private $attributeID;

    /** The object with the keywords of every test */
    private function makeObject()
    {
        $class = new ezpClass( 'Keyword versions', 'keyword_versions', '<name>' );
        $class->add( 'Name', 'name' );
        $class->add( 'Tags', 'tags', 'ezkeyword' );
        $class->store();
        $object = new ezpObject( 'keyword_versions', 2 );
        $object->name = 'Keywords';
        $object->tags = 'alpha, beta';
        $object->publish();
        $this->object = eZContentObject::fetch( $object->object->attribute( 'id' ) );
        $this->attributeID = (int)$this->field( 1 )->attribute( 'id' );
    }

    public function testANewVersionHasTheKeywordsOfTheOneBefore()
    {
        $this->linkToVersions();
        $version = $this->newVersion();
        $this->assertSame( array( 'alpha', 'beta' ), $this->links( $version ) );
        $this->assertSame( array( 'alpha', 'beta' ), $this->shown( $version ) );
    }

    public function testAChangeStaysInItsVersion()
    {
        $this->linkToVersions();
        $version = $this->newVersion();
        $this->save( $version, 'beta, gamma' );
        $this->assertSame( array( 'beta', 'gamma' ), $this->links( $version ) );
        $this->assertSame( array( 'beta', 'gamma' ), $this->shown( $version ) );
        $this->assertSame( array( 'alpha', 'beta' ), $this->links( 1 ), 'the version before' );
        $this->assertSame( array( 'alpha', 'beta' ), $this->shown( 1 ), 'the version before' );
        $this->assertSame( array(), $this->links( 0 ), 'nothing for all versions' );
    }

    public function testKeywordsRemovedOnPurposeStayRemoved()
    {
        $this->linkToVersions();
        $version = $this->newVersion();
        $this->save( $version, '' );
        $this->assertSame( array(), $this->shown( $version ) );
        $this->assertSame( array(), $this->shown( $this->newVersion( $version ) ) );
        $this->assertSame( array( 'alpha', 'beta' ), $this->shown( 1 ) );
    }

    public function testADiscardedDraftLeavesNoLinks()
    {
        $this->linkToVersions();
        $version = $this->newVersion();
        $this->save( $version, 'alpha, gamma' );
        $this->object->version( $version )->removeThis();
        $this->assertSame( array(), $this->links( $version ) );
        $this->assertSame( array( 'alpha', 'beta' ), $this->links( 1 ) );
    }

    public function testLinksForAllVersionsBecomeThoseOfTheOtherVersions()
    {
        $this->linkToVersions();
        $second = $this->newVersion();
        $third = $this->newVersion();
        // as an older release left it: the second version only has the links for all versions
        eZDB::instance()->query( 'DELETE FROM ezkeyword_attribute_link WHERE objectattribute_id=' . $this->attributeID . " AND version=$third" );
        eZDB::instance()->query( 'UPDATE ezkeyword_attribute_link SET version=0 WHERE objectattribute_id=' . $this->attributeID . " AND version=$second" );

        $this->save( $third, '' );
        $this->assertSame( array(), $this->shown( $third ) );
        $this->assertSame( array( 'alpha', 'beta' ), $this->links( $second ) );
        $this->assertSame( array( 'alpha', 'beta' ), $this->links( 1 ) );
        $this->assertSame( array(), $this->links( 0 ) );
    }

    public function testTheFirstKeywordsOfAFieldBelongToTheirVersion()
    {
        $this->linkToVersions();
        $db = eZDB::instance();
        // a field of the other system, so that the table is not empty
        $db->query( 'INSERT INTO ezkeyword_attribute_link ( keyword_id, objectattribute_id, version ) VALUES ( 2000000000, 2000000000, 1 )' );
        $db->query( 'DELETE FROM ezkeyword_attribute_link WHERE objectattribute_id=' . $this->attributeID );
        $version = $this->newVersion();
        $this->save( $version, 'gamma, delta' );
        $this->assertSame( array( 'delta', 'gamma' ), $this->links( $version ) );
        $this->assertSame( array( 'delta', 'gamma' ), $this->shown( $version ) );
        $this->assertSame( array(), $this->shown( 1 ), 'the version before' );
        $this->assertSame( array(), $this->links( 0 ), 'nothing for all versions' );
    }

    public function testWithoutLinksOfSingleVersionsAllVersionsShareTheKeywords()
    {
        if ( $this->hasColumn() )
            eZDB::instance()->query( 'UPDATE ezkeyword_attribute_link SET version=0 WHERE objectattribute_id=' . $this->attributeID );
        $version = $this->newVersion();
        $this->assertSame( array( 'alpha', 'beta' ), $this->shown( $version ) );
        $this->save( $version, 'beta, gamma' );
        $this->assertSame( array( 'beta', 'gamma' ), $this->shown( $version ) );
        $this->assertSame( array( 'beta', 'gamma' ), $this->shown( 1 ) );
    }

    /** Makes the links those of version 1. Every test of the class uses the same database: the column is there once. */
    private function linkToVersions()
    {
        $db = eZDB::instance();
        // a document of MongoDB gets the field with its value
        if ( $db->databaseName() !== 'mongo' && !$this->hasColumn() )
            $db->query( 'ALTER TABLE ezkeyword_attribute_link ADD version INTEGER DEFAULT 0 NOT NULL' );
        $db->query( 'UPDATE ezkeyword_attribute_link SET version=1 WHERE objectattribute_id=' . $this->attributeID );
    }

    private function hasColumn()
    {
        return array_key_exists( 'version', eZDB::instance()->arrayQuery( 'SELECT * FROM ezkeyword_attribute_link', array( 'limit' => 1 ) )[0] );
    }

    private function newVersion( $from = 1 )
    {
        return (int)$this->object->createNewVersion( $from )->attribute( 'version' );
    }

    private function field( $version )
    {
        foreach ( $this->object->version( $version )->contentObjectAttributes() as $attribute )
            if ( $attribute->attribute( 'data_type_string' ) === 'ezkeyword' )
                return $attribute;
    }

    private function save( $version, $keywords )
    {
        $field = $this->field( $version );
        $keyword = new eZKeyword();
        $keyword->initializeKeyword( $keywords );
        $field->setContent( $keyword );
        $field->store();
    }

    /** @return array the keywords Exponential shows */
    private function shown( $version )
    {
        $keyword = new eZKeyword();
        $field = $this->field( $version );
        $keyword->fetch( $field );
        $words = array_values( (array)$keyword->attribute( 'keywords' ) );
        sort( $words );
        return $words;
    }

    /** @return array the keywords linked to this version alone */
    private function links( $version )
    {
        return array_column( eZDB::instance()->arrayQuery( 'SELECT ezkeyword.keyword FROM ezkeyword, ezkeyword_attribute_link WHERE ezkeyword.id=ezkeyword_attribute_link.keyword_id'
                                                           . ' AND ezkeyword_attribute_link.objectattribute_id=' . $this->attributeID
                                                           . ' AND ezkeyword_attribute_link.version=' . (int)$version . ' ORDER BY ezkeyword.keyword' ), 'keyword' );
    }
}
