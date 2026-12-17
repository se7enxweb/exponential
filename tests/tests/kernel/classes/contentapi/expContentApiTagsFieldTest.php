<?php
/**
 * An eztags field in the content REST API (API gap G11 of the Exponential App): its own property keeps the serialized
 * string of eztags for one release, deprecated, and a property beside it, <identifier>_tags, carries the list of its
 * tags as Tag objects (id, keyword, remoteId, parentId, mainTagId, depth, pathString, languages). Not added where the
 * class already has an attribute of that name. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentapi/expContentApiTagsFieldTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expContentApiTagsFieldTest extends PHPUnit\Framework\TestCase
{
    private static function attribute( $identifier, $datatype )
    {
        return array( 'id' => crc32( $identifier . $datatype ) % 100000, 'identifier' => $identifier, 'datatype' => $datatype,
                      'name' => ucfirst( $identifier ), 'description' => '', 'required' => false, 'translatable' => true,
                      'searchable' => true, 'options' => array() );
    }

    private static function document( array $attributes )
    {
        $classes = array( array( 'id' => 1, 'identifier' => 'recipe', 'name' => 'Recipe', 'description' => '', 'container' => false,
                                 'attributes' => $attributes ) );
        return ( new expContentApiOpenApi( new expGraphQLClassCatalogue( $classes ), new expGraphQLNaming() ) )->document();
    }

    public function testAnEztagsFieldGetsItsTagsBesideTheDeprecatedString()
    {
        $document = self::document( array( self::attribute( 'title', 'ezstring' ), self::attribute( 'tags', 'eztags' ) ) );
        $schemas = $document['components']['schemas'];
        $fieldsName = null;
        foreach ( $schemas as $name => $schema )
            if ( substr( $name, -6 ) === 'Fields' && isset( $schema['properties']['tags'] ) )
                $fieldsName = $name;
        $this->assertNotNull( $fieldsName );
        $fields = $schemas[$fieldsName]['properties'];
        $this->assertTrue( $fields['tags']['deprecated'], 'the serialized string stays one release, deprecated' );
        $this->assertStringContainsString( 'tags_tags', $fields['tags']['description'] );
        $this->assertSame( 'array', $fields['tags_tags']['type'] );
        $this->assertSame( '#/components/schemas/Tag', $fields['tags_tags']['items']['$ref'] );
        $this->assertContains( 'tags_tags', $schemas[$fieldsName]['required'] );
        $this->assertSame( array( 'id', 'keyword', 'remoteId', 'parentId', 'mainTagId', 'depth', 'pathString', 'languages' ),
                           array_keys( $schemas['Tag']['properties'] ) );
        $this->assertArrayNotHasKey( 'deprecated', $fields['title'] );
    }

    public function testATakenNameGetsNoCompanion()
    {
        $this->assertSame( array(), expContentApiFieldMapper::companions( self::attribute( 'tags', 'eztags' ), array( 'tags', 'tags_tags' ) ) );
        $this->assertSame( array(), expContentApiFieldMapper::companions( self::attribute( 'keywords', 'ezkeyword' ) ) );
    }

    public function testATagHasTheShapeOfTheContract()
    {
        $this->assertSame( array( 'id' => 7, 'keyword' => 'Pasta', 'remoteId' => null, 'parentId' => 2, 'mainTagId' => 0, 'depth' => 2,
                                  'pathString' => '/2/7/', 'languages' => array( 'eng-GB', 'ger-DE' ) ),
                           expContentApiFieldMapper::tagShape( array( 'id' => '7', 'keyword' => 'Pasta', 'remoteId' => '', 'parentId' => 2, 'mainTagId' => 0,
                                                                      'depth' => 2, 'pathString' => '/2/7/', 'url' => 'tags/view/x',
                                                                      'languages' => array( 'eng-GB', 'ger-DE' ) ) ) );
        // without a field (anonymous and hidden, or missing) the list is empty, never null
        $mapper = new expContentApiFieldMapper();
        $this->assertSame( array( 'tags_tags' => array() ), $mapper->companionValues( self::attribute( 'tags', 'eztags' ), null, array( 'tags' ) ) );
    }
}
