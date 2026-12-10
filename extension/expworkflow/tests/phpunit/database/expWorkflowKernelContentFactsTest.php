<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * expWorkflowKernelContentFacts::versionFacts() against the throwaway database. D:add-workflow-condition-transitions/3
 *
 * @group database
 */
class expWorkflowKernelContentFactsTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;
    const CLASS_IDENTIFIER = 'expwf_facts';

    private $files = array();

    protected function tearDown(): void
    {
        foreach ( $this->files as $file )
            @unlink( $file );
        parent::tearDown();
    }

    private function createClass()
    {
        $class = eZContentClass::create( self::ADMIN, array( 'identifier' => self::CLASS_IDENTIFIER, 'name' => 'Facts', 'is_container' => 0, 'version' => 0,
            'contentobject_name' => '<title>' ) );
        $class->store();
        foreach ( array( 'title' => 'ezstring', 'note' => 'eztext', 'body' => 'ezxmltext', 'photo' => 'ezimage', 'links' => 'ezobjectrelationlist' ) as $identifier => $datatype )
        {
            $attribute = eZContentClassAttribute::create( $class->attribute( 'id' ), $datatype, array( 'identifier' => $identifier, 'name' => $identifier, 'version' => 0 ) );
            $attribute->store();
        }
        $class->storeDefined( $class->fetchAttributes() );
    }

    private function xml( $inner )
    {
        return '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/"'
            . ' xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">' . $inner . '</section>';
    }

    private function png()
    {
        $file = tempnam( sys_get_temp_dir(), 'expwf' ) . '.png';
        file_put_contents( $file, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==' ) );
        $this->files[] = $file;
        return $file;
    }

    private function publish( array $attributes )
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => self::CLASS_IDENTIFIER, 'creator_id' => self::ADMIN,
            'attributes' => array( 'title' => 'T' ) + $attributes ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        return $object;
    }

    private function facts( eZContentObject $object )
    {
        return ( new expWorkflowKernelContentFacts() )->versionFacts( (int) $object->attribute( 'id' ), (int) $object->attribute( 'current_version' ) );
    }

    /** Scenario: Blank text. */
    public function testBlankTextAndEmptyParagraphAreNotFilled(): void
    {
        $this->createClass();
        $object = $this->publish( array( 'note' => "  \n ", 'body' => $this->xml( '<paragraph>&nbsp; </paragraph>' ) ) );
        $facts = $this->facts( $object );
        self::assertSame( 'ezstring', $facts['attributes']['title']['datatype'] );
        self::assertTrue( $facts['attributes']['title']['filled'] );
        self::assertFalse( $facts['attributes']['note']['filled'] );
        self::assertFalse( $facts['attributes']['body']['filled'] );
        self::assertSame( array(), $facts['related'] );
    }

    public function testBodyWithTextOrEmbedOnlyIsFilled(): void
    {
        $this->createClass();
        $text = $this->publish( array( 'note' => ' x ', 'body' => $this->xml( '<paragraph>Hello</paragraph>' ) ) );
        $facts = $this->facts( $text );
        self::assertTrue( $facts['attributes']['note']['filled'] );
        self::assertTrue( $facts['attributes']['body']['filled'] );

        $embed = $this->publish( array( 'body' => $this->xml( '<paragraph><embed object_id="1" /></paragraph>' ) ) );
        self::assertTrue( $this->facts( $embed )['attributes']['body']['filled'] );
    }

    /** Scenario: Image without alternative text. */
    public function testImageWithoutAlternativeTextIsFilledButHasNoAltText(): void
    {
        $this->createClass();
        $object = $this->publish( array() );
        self::assertFalse( $this->facts( $object )['attributes']['photo']['filled'], 'no image stored' );

        foreach ( array( '' => false, 'A cat' => true ) as $alt => $hasAlt )
        {
            $object = $this->publish( array() );
            $attribute = $object->fetchDataMap()['photo'];
            $attribute->content()->initializeFromFile( $this->png(), $alt, 'cat.png' );
            $attribute->store();
            $photo = $this->facts( $object )['attributes']['photo'];
            self::assertTrue( $photo['filled'], "image with alt '$alt'" );
            self::assertSame( $hasAlt, $photo['alt_text'], "alt '$alt'" );
        }
    }

    public function testAddedObjectRelationShowsInRelatedAndRelations(): void
    {
        $this->createClass();
        $target = $this->publish( array() );
        $object = $this->publish( array() );
        self::assertSame( 0, $this->facts( $object )['attributes']['links']['relations'] );
        self::assertFalse( $this->facts( $object )['attributes']['links']['filled'] );

        $version = $object->createNewVersion( false, true );
        $attribute = $version->dataMap()['links'];
        $attribute->fromString( (string) $target->attribute( 'id' ) );
        $attribute->store();
        $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $object->attribute( 'id' ), 'version' => $version->attribute( 'version' ) ) );
        self::assertNotNull( $result );
        $object = eZContentObject::fetch( (int) $object->attribute( 'id' ) );

        $facts = $this->facts( $object );
        self::assertSame( 1, $facts['attributes']['links']['relations'] );
        self::assertTrue( $facts['attributes']['links']['filled'] );
        self::assertSame( array( self::CLASS_IDENTIFIER ), $facts['related'] );
    }

    public function testUnknownObjectOrVersionGivesEmptyFacts(): void
    {
        $empty = array( 'attributes' => array(), 'related' => array() );
        $reader = new expWorkflowKernelContentFacts();
        self::assertSame( $empty, $reader->versionFacts( 999999, 1 ) );
        $this->createClass();
        self::assertSame( $empty, $reader->versionFacts( (int) $this->publish( array() )->attribute( 'id' ), 99 ) );
    }
}
