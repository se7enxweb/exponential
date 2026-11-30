<?php
/**
 * Removing a rich-text version must delete only the external addresses that version named.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

// The kernel wrapper test helpers are not loaded by the test bootstrap.
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/class.php';
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/object.php';
require_once __DIR__ . '/../../../../toolkit/extras/kernelwrapper/classes/node.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZXMLTextUrlObjectLinkTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    const CLASS_IDENTIFIER = 'url_link_test';

    public function setUp(): void
    {
        parent::setUp();
        // A static guard of the datatype remembers attribute ids across databases; ids restart in each throwaway one.
        $guard = new ReflectionProperty( 'eZXMLTextType', 'deletedStoredObjectAttribute' );
        $guard->setValue( null, array() );
        eZUser::fetch( 14 )->loginCurrent();
        $this->createClass();
    }

    public function tearDown(): void
    {
        eZContentObject::clearCache();
        parent::tearDown();
    }

    public function testUnrelatedDraftKeepsItsAddress()
    {
        $x = $this->address( 'x' );
        $a = $this->newObject( 'A' );
        $draftA = $this->newDraft( $a );
        $this->storeFromString( $this->body( $a, $draftA ), $this->linkXml( array( $x ) ) );

        $b = $this->newObject( 'B' );
        $draftB = $this->newDraft( $b );
        $this->storeAsEditor( $this->body( $b, $draftB ), $this->linkXml( array( $this->address( 'other' ) ) ) );
        $b->version( $draftB )->removeThis();

        $this->assertNotNull( eZURL::fetch( $x ), 'the address of an unrelated draft was removed' );

        ezpObject::publishContentObject( $a, $draftA );
        $this->assertSame( array( array( (int)$this->body( $a, $draftA )->attribute( 'id' ), $draftA ) ),
                           $this->linkRows( $x ) );
        $this->assertSame( 'http://example.invalid/' . $this->nameOf( 'x' ), eZURL::url( $x ) );
    }

    public function testAddressOnlyTheRemovedVersionNamedGoes()
    {
        $y = $this->address( 'y' );
        $object = $this->newObject( 'Y' );
        $draft = $this->newDraft( $object );
        $this->storeAsEditor( $this->body( $object, $draft ), $this->linkXml( array( $y ) ) );

        $object->version( $draft )->removeThis();

        $this->assertNull( eZURL::fetch( $y ) );
    }

    public function testSharedAddressStays()
    {
        $z = $this->address( 'z' );
        $a = $this->newObject( 'ZA' );
        $draftA = $this->newDraft( $a );
        $this->storeAsEditor( $this->body( $a, $draftA ), $this->linkXml( array( $z ) ) );
        $b = $this->newObject( 'ZB' );
        $draftB = $this->newDraft( $b );
        $this->storeAsEditor( $this->body( $b, $draftB ), $this->linkXml( array( $z ) ) );

        $a->version( $draftA )->removeThis();

        $this->assertNotNull( eZURL::fetch( $z ) );
        $this->assertSame( array( array( (int)$this->body( $b, $draftB )->attribute( 'id' ), $draftB ) ),
                           $this->linkRows( $z ) );
    }

    public function testRemovingAllVersionsAfterOneIsHarmless()
    {
        $z = $this->address( 'all' );
        $other = $this->newObject( 'AllOther' );
        $otherDraft = $this->newDraft( $other );
        $this->storeAsEditor( $this->body( $other, $otherDraft ), $this->linkXml( array( $z ) ) );

        $object = $this->newObject( 'All' );
        $draft = $this->newDraft( $object );
        $attribute = $this->body( $object, $draft );
        $this->storeAsEditor( $attribute, $this->linkXml( array( $this->address( 'own' ) ) ) );

        $object->version( $draft )->removeThis();
        $attribute->dataType()->deleteStoredObjectAttribute( $attribute, null );

        $this->assertNotNull( eZURL::fetch( $z ) );
    }

    public function testCopiedDraftKeepsTheAddressWhenTheOriginalGoes()
    {
        $x = $this->address( 'copy' );
        $object = $this->newObject( 'Copy' );
        $draft = $this->newDraft( $object );
        $this->storeAsEditor( $this->body( $object, $draft ), $this->linkXml( array( $x ) ) );
        ezpObject::publishContentObject( $object, $draft );
        eZContentObject::clearCache();
        $object = eZContentObject::fetch( (int)$object->attribute( 'id' ) );

        $copy = $this->newDraft( $object );
        $object->version( $draft )->removeThis();

        $this->assertNotNull( eZURL::fetch( $x ), 'the address of the copied draft was removed with the original' );
        $this->assertContains( array( (int)$this->body( $object, $copy )->attribute( 'id' ), $copy ), $this->linkRows( $x ) );
    }

    public function testDraftStoredTwiceNamesOnlyItsLastText()
    {
        $x = $this->address( 'twice-x' );
        $y = $this->address( 'twice-y' );
        $object = $this->newObject( 'Twice' );
        $draft = $this->newDraft( $object );
        $attribute = $this->body( $object, $draft );
        $pair = array( (int)$attribute->attribute( 'id' ), $draft );

        $this->storeFromString( $attribute, $this->linkXml( array( $x, $y ) ) );
        $this->assertContains( $pair, $this->linkRows( $x ) );
        $this->assertContains( $pair, $this->linkRows( $y ) );

        $this->storeFromString( $attribute, $this->linkXml( array( $x ) ) );
        $this->assertSame( array( $pair ), $this->linkRows( $x ) );
        $this->assertSame( array(), $this->linkRows( $y ) );
        $this->assertNull( eZURL::fetch( $y ), 'an address nothing names any more was kept' );

        $this->storeFromString( $attribute, $this->linkXml( array() ) );
        $this->assertSame( array(), $this->linkRows( $x ) );
    }

    public function testRolledBackStoreLeavesNoRows()
    {
        $x = $this->address( 'rollback' );
        $object = $this->newObject( 'Rollback' );
        $draft = $this->newDraft( $object );
        $attribute = $this->body( $object, $draft );
        $pair = array( (int)$attribute->attribute( 'id' ), $draft );

        $db = eZDB::instance();
        $db->begin();
        $this->storeFromString( $attribute, $this->linkXml( array( $x ) ) );
        $this->assertSame( array( $pair ), $this->linkRows( $x ) );
        $db->rollback();

        $this->assertSame( array(), $this->linkRows( $x ) );
    }

    public function testTwoFieldsNameTheirAddressesSeparately()
    {
        $s = $this->address( 'shared' );
        $t = $this->address( 'only-body' );
        $object = $this->newObject( 'Fields' );
        $draft = $this->newDraft( $object );
        $dataMap = $object->version( $draft )->dataMap();
        $body = $dataMap['body'];
        $intro = $dataMap['intro'];

        $this->storeFromString( $intro, $this->linkXml( array( $s ) ) );
        $this->storeFromString( $body, $this->linkXml( array( $s, $t ) ) );
        $this->storeFromString( $body, $this->linkXml( array() ) );

        $this->assertSame( array( array( (int)$intro->attribute( 'id' ), $draft ) ), $this->linkRows( $s ) );
        $this->assertNotNull( eZURL::fetch( $s ) );
        $this->assertNull( eZURL::fetch( $t ) );
    }

    public function testUnparsableTextKeepsItsRows()
    {
        $x = $this->address( 'broken' );
        $object = $this->newObject( 'Broken' );
        $draft = $this->newDraft( $object );
        $attribute = $this->body( $object, $draft );
        $this->storeAsEditor( $attribute, $this->linkXml( array( $x ) ) );

        $attribute->setAttribute( 'data_text', '<section><link url_id="1"' );
        $attribute->store();

        $this->assertSame( array( array( (int)$attribute->attribute( 'id' ), $draft ) ), $this->linkRows( $x ) );
        $this->assertNotNull( eZURL::fetch( $x ) );
    }

    public function testUrlIdOfAMissingAddressGetsNoRow()
    {
        $object = $this->newObject( 'Missing' );
        $draft = $this->newDraft( $object );
        $attribute = $this->body( $object, $draft );

        $this->storeFromString( $attribute, $this->linkXml( array( 999999 ) ) );

        $this->assertSame( array(), $this->linkRows( 999999 ) );
    }

    public function testReplacedLocationAddressGoesWhenUnused()
    {
        $object = $this->newObject( 'Location' );
        $draft = $this->newDraft( $object );
        $location = $this->location( $object, $draft );

        $a = $this->storeLocation( $location, 'http://example.invalid/' . $this->nameOf( 'a' ) );
        $this->assertNotNull( eZURL::fetch( $a ) );
        $this->storeLocation( $location, 'http://example.invalid/' . $this->nameOf( 'b' ) );

        $this->assertNull( eZURL::fetch( $a ) );
    }

    public function testReplacedLocationAddressStaysForARichTextDraft()
    {
        $object = $this->newObject( 'Location' );
        $draft = $this->newDraft( $object );
        $location = $this->location( $object, $draft );
        $a = $this->storeLocation( $location, 'http://example.invalid/' . $this->nameOf( 'a' ) );

        $other = $this->newObject( 'Other' );
        $otherDraft = $this->newDraft( $other );
        $this->storeFromString( $this->body( $other, $otherDraft ), $this->linkXml( array( $a ) ) );

        $this->storeLocation( $location, 'http://example.invalid/' . $this->nameOf( 'b' ) );

        $this->assertNotNull( eZURL::fetch( $a ) );
    }

    private function location( eZContentObject $object, $version )
    {
        $dataMap = $object->version( $version )->dataMap();
        return $dataMap['location'];
    }

    /** @return int id of the address now stored */
    private function storeLocation( eZContentObjectAttribute $attribute, $url )
    {
        $attribute->setAttribute( 'data_text', '' );
        $attribute->setContent( $url );
        $attribute->store();
        return (int)eZURL::urlByURL( $url )->attribute( 'id' );
    }

    private function createClass()
    {
        if ( eZContentClass::fetchByIdentifier( self::CLASS_IDENTIFIER ) )
        {
            return;
        }
        $class = new ezpClass( 'Url link test', self::CLASS_IDENTIFIER, '<title>' );
        $class->add( 'Title', 'title', 'ezstring' );
        $class->add( 'Body', 'body', 'ezxmltext' );
        $class->add( 'Intro', 'intro', 'ezxmltext' );
        $class->add( 'Location', 'location', 'ezurl' );
        $class->store();
    }

    private function newObject( $title )
    {
        $object = new ezpObject( self::CLASS_IDENTIFIER, 2 );
        $object->title = $title . ' ' . $this->name();
        $object->publish();
        eZContentObject::clearCache();
        return eZContentObject::fetch( (int)$object->attribute( 'id' ) );
    }

    private function newDraft( eZContentObject $object )
    {
        $version = $object->createNewVersion();
        return (int)$version->attribute( 'version' );
    }

    private function body( eZContentObject $object, $version )
    {
        $dataMap = $object->version( $version )->dataMap();
        return $dataMap['body'];
    }

    private function linkXml( array $urlIDs )
    {
        $links = '';
        foreach ( $urlIDs as $urlID )
        {
            $links .= '<paragraph><link url_id="' . (int)$urlID . '">text</link></paragraph>';
        }
        return '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/"'
            . ' xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">'
            . $links . '</section>';
    }

    /** Stores as the edit form does: link rows first, then the text. */
    private function storeAsEditor( eZContentObjectAttribute $attribute, $xml )
    {
        preg_match_all( '/url_id="(\d+)"/', $xml, $matches );
        eZSimplifiedXMLInput::updateUrlObjectLinks( $attribute, array_map( 'intval', $matches[1] ) );
        $this->storeFromString( $attribute, $xml );
    }

    private function storeFromString( eZContentObjectAttribute $attribute, $xml )
    {
        $attribute->fromString( $xml );
        $attribute->store();
    }

    /** @return array sorted [attribute id, version] pairs naming the address */
    private function linkRows( $urlID )
    {
        $rows = eZDB::instance()->arrayQuery(
            'SELECT contentobject_attribute_id AS a, contentobject_attribute_version AS v FROM ezurl_object_link WHERE url_id=' . (int)$urlID );
        $pairs = array();
        foreach ( $rows as $row )
        {
            $pairs[] = array( (int)$row['a'], (int)$row['v'] );
        }
        sort( $pairs );
        return $pairs;
    }

    private function nameOf( $name )
    {
        return $name . '-' . $this->name();
    }

    private function address( $name )
    {
        return eZURL::registerURL( 'http://example.invalid/' . $this->nameOf( $name ) );
    }
}
