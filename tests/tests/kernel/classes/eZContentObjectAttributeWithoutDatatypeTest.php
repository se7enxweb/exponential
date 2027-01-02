<?php
/**
 * A field whose datatype this installation does not have (content of another system in the same database, or of an
 * extension that is switched off) keeps its values in every copy of a version: each test makes such a copy and
 * compares the values with the row it was made from.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentObjectAttributeWithoutDatatypeTest extends ezpDatabaseTestCase
{
    const DATATYPE = 'x_not_installed';
    const LANGUAGE = 'eng-GB';
    const NEW_LANGUAGE = 'nor-NO';

    protected $backupGlobals = false;

    /** @var int */
    private $objectID;

    /** @var int */
    private $classAttributeID;

    /** @var array the values of the field as they were stored */
    private $stored;

    public function setUp(): void
    {
        parent::setUp();

        $admin = eZUser::fetch( 14 );
        eZUser::setCurrentlyLoggedInUser( $admin, 14, eZUser::NO_SESSION_REGENERATE );
        eZContentLanguage::addLanguage( self::NEW_LANGUAGE, 'Norsk' );

        $article = new ezpObject( 'article', 2 );
        $article->title = 'Before';
        $article->publish();
        $this->objectID = (int) $article->object->attribute( 'id' );

        // the field "body" becomes one of a datatype that is not installed
        $dataMap = eZContentObject::fetch( $this->objectID )->dataMap();
        $this->classAttributeID = (int) $dataMap['body']->attribute( 'contentclassattribute_id' );
        $db = eZDB::instance();
        $db->query( "UPDATE ezcontentclass_attribute SET data_type_string = '" . self::DATATYPE . "' WHERE id = $this->classAttributeID" );
        $this->storeValues( "'" . $db->escapeString( "<section>\n  <para>Größe &amp; \"x\" 'y' \\ 100 %</para>\n</section>\n " ) . "'", '42', '1.5', '7', "'größe'" );
        $this->forget();
    }

    public function tearDown(): void
    {
        $this->forget();
        eZContentLanguage::expireCache();
        parent::tearDown();
    }

    private function storeValues( $text, $int, $float, $sortInt, $sortString )
    {
        eZDB::instance()->query( "UPDATE ezcontentobject_attribute
                                  SET data_type_string = '" . self::DATATYPE . "', data_text = $text, data_int = $int, data_float = $float,
                                      sort_key_int = $sortInt, sort_key_string = $sortString
                                  WHERE contentclassattribute_id = $this->classAttributeID" );
        $this->stored = $this->values( $this->objectID, 1, self::LANGUAGE );
        $this->assertNotNull( $this->stored );
    }

    /** What the kernel keeps in memory is read again, as in the next request */
    private function forget()
    {
        unset( $GLOBALS['eZContentClassAttributeCache'], $GLOBALS['eZContentClassAttributeCacheList'], $GLOBALS['eZContentClassAttributeCacheListFull'],
               $GLOBALS['eZContentClassObjectCache'] );
        eZContentObject::clearCache();
        if ( class_exists( 'expRequestObjectCache' ) )
            expRequestObjectCache::clear();
    }

    /** The values of the field in one version and language, null without a row */
    private function values( $objectID, $version, $language )
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT data_type_string, data_text, data_int, data_float, sort_key_int, sort_key_string
                                               FROM ezcontentobject_attribute
                                               WHERE contentobject_id = " . (int) $objectID . " AND version = " . (int) $version . "
                                                     AND contentclassattribute_id = $this->classAttributeID AND language_code = '$language'" );
        $this->assertLessThanOrEqual( 1, count( $rows ) );
        return $rows ? $rows[0] : null;
    }

    private function publish( $version )
    {
        $this->forget();
        $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $this->objectID, 'version' => (int) $version ) );
        $this->forget();
        $this->assertSame( eZModuleOperationInfo::STATUS_CONTINUE, $result['status'] );
        $this->assertEquals( $version, eZContentObject::fetch( $this->objectID )->attribute( 'current_version' ) );
    }

    private function setTitle( $version, $language, $title )
    {
        foreach ( $version->contentObjectAttributes( $language ) as $attribute )
        {
            if ( $attribute->attribute( 'contentclass_attribute_identifier' ) === 'title' )
            {
                $attribute->setAttribute( 'data_text', $title );
                $attribute->store();
            }
        }
    }

    public function testTheDatatypeIsNotInstalled()
    {
        $dataMap = eZContentObject::fetch( $this->objectID )->dataMap();
        $this->assertSame( self::DATATYPE, $dataMap['body']->attribute( 'data_type_string' ) );
        $this->assertNull( $dataMap['body']->dataType() );
    }

    public function testNewVersion()
    {
        $version = eZContentObject::fetch( $this->objectID )->createNewVersion();
        $number = $version->attribute( 'version' );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::LANGUAGE ), 'the draft' );

        $this->setTitle( $version, self::LANGUAGE, 'After' );
        $this->publish( $number );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::LANGUAGE ), 'the published version' );
        $this->assertSame( 'After', eZContentObject::fetch( $this->objectID )->attribute( 'name' ) );
    }

    public function testValuesThatAreNotSetStayUnset()
    {
        $this->storeValues( 'NULL', 'NULL', 'NULL', '0', "''" );
        $this->forget();
        $this->assertNull( $this->stored['data_int'] );

        $number = eZContentObject::fetch( $this->objectID )->createNewVersion()->attribute( 'version' );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::LANGUAGE ) );
    }

    public function testStoredDraft()
    {
        $object = eZContentObject::fetch( $this->objectID );
        $version = $object->createNewVersion();
        $attributes = $version->contentObjectAttributes( self::LANGUAGE );
        $base = 'ContentObjectAttribute';
        foreach ( $attributes as $attribute )
        {
            if ( $attribute->attribute( 'contentclass_attribute_identifier' ) === 'title' )
                $_POST[$base . '_ezstring_data_text_' . $attribute->attribute( 'id' )] = 'From the form';
        }
        $object->validateInput( $attributes, $base );
        $input = $object->fetchInput( $attributes, $base, array(), array() );
        $object->storeInput( $attributes, $input['attribute-input-map'] );
        $_POST = array();

        $number = $version->attribute( 'version' );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::LANGUAGE ) );
        $this->publish( $number );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::LANGUAGE ) );
        $this->assertSame( 'From the form', eZContentObject::fetch( $this->objectID )->attribute( 'name' ) );
    }

    public function testCopyOfAnOldVersion()
    {
        $number = eZContentObject::fetch( $this->objectID )->createNewVersion()->attribute( 'version' );
        $this->publish( $number );
        // the published version has another text now
        eZDB::instance()->query( "UPDATE ezcontentobject_attribute SET data_text = 'later' WHERE contentclassattribute_id = $this->classAttributeID
                                  AND contentobject_id = $this->objectID AND version = " . (int) $number );
        $this->forget();

        $copy = eZContentObject::fetch( $this->objectID )->copyRevertTo( 1, self::LANGUAGE );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $copy, self::LANGUAGE ) );
        $this->publish( $copy );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $copy, self::LANGUAGE ) );
    }

    public function testNewLanguageAndItsEditing()
    {
        $version = eZContentObject::fetch( $this->objectID )->createNewVersionIn( self::NEW_LANGUAGE, self::LANGUAGE );
        $number = $version->attribute( 'version' );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::NEW_LANGUAGE ), 'the draft' );
        $this->publish( $number );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::NEW_LANGUAGE ), 'the new language' );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::LANGUAGE ), 'the language that was there' );

        // one language is edited, the other one is taken over when it is published
        $version = eZContentObject::fetch( $this->objectID )->createNewVersionIn( self::NEW_LANGUAGE );
        $number = $version->attribute( 'version' );
        $this->setTitle( $version, self::NEW_LANGUAGE, 'Etter' );
        $this->publish( $number );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::NEW_LANGUAGE ), 'the edited language' );
        $this->assertSame( $this->stored, $this->values( $this->objectID, $number, self::LANGUAGE ), 'the other language' );
    }

    public function testTranslationOfAField()
    {
        $dataMap = eZContentObject::fetch( $this->objectID )->dataMap();
        $translation = $dataMap['body']->translateTo( self::NEW_LANGUAGE );
        $this->assertGreaterThan( 0, (int) $translation->attribute( 'id' ) );
        $this->assertSame( $this->stored, $this->values( $this->objectID, 1, self::NEW_LANGUAGE ) );
        $this->assertSame( $this->stored, $this->values( $this->objectID, 1, self::LANGUAGE ) );
    }

    public function testCopyOfTheObject()
    {
        foreach ( array( true, false ) as $allVersions )
        {
            $copy = eZContentObject::fetch( $this->objectID )->copy( $allVersions );
            $this->assertNotEquals( $this->objectID, $copy->attribute( 'id' ) );
            $this->assertSame( $this->stored, $this->values( $copy->attribute( 'id' ), $copy->attribute( 'current_version' ), self::LANGUAGE ) );
            $this->forget();
        }
        $this->assertSame( $this->stored, $this->values( $this->objectID, 1, self::LANGUAGE ), 'the original' );
    }

    public function testCopyOfTheSubtree()
    {
        $folder = new ezpObject( 'folder', 2 );
        $folder->name = 'Target';
        $folder->publish();
        $target = (int) $folder->object->attribute( 'main_node_id' );
        $this->forget();

        $source = (int) eZContentObject::fetch( $this->objectID )->attribute( 'main_node_id' );
        eZContentObjectTreeNodeOperations::copy( $source, $target );
        $this->forget();

        $children = eZContentObjectTreeNode::subTreeByNodeID( array( 'Limitation' => array() ), $target );
        $this->assertCount( 1, $children );
        $copy = $children[0]->object();
        $this->assertNotEquals( $this->objectID, $copy->attribute( 'id' ) );
        $this->assertSame( $this->stored, $this->values( $copy->attribute( 'id' ), $copy->attribute( 'current_version' ), self::LANGUAGE ) );
    }

    public function testUpdateByAScript()
    {
        $this->assertTrue( eZContentFunctions::updateAndPublishObject( eZContentObject::fetch( $this->objectID ), array( 'attributes' => array( 'title' => 'By a script' ) ) ) );
        $this->forget();
        $object = eZContentObject::fetch( $this->objectID );
        $this->assertSame( 'By a script', $object->attribute( 'name' ) );
        $this->assertSame( 2, (int) $object->attribute( 'current_version' ) );
        $this->assertSame( $this->stored, $this->values( $this->objectID, 2, self::LANGUAGE ) );
    }
}
