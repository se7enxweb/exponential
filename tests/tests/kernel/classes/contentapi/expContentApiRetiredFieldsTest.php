<?php
/**
 * File containing the expContentApiRetiredFieldsTest class.
 *
 * A field removed from a class stays in the API contract for one version (expContentApiRetiredFields,
 * doc/eng-us/headless/rest-and-openapi.md): no database, plain catalogue arrays.
 *
 *  RF-01 the removal of a stored class is recorded with the release; an attribute that is back takes its record back
 *  RF-02 a record is active in the release it was made in only
 *  RF-03 both formats keep the field, with its type, deprecated with the reason
 *  RF-04 the contract check: retiring is not breaking, and dropping the retired field at the next release is not either
 *  RF-05 the class edit warns only for classes of the contract, about the fields the draft lost
 *  RF-06 a retired field reads null, or the empty value of a type without null
 *  RF-07 the warning counts the contract served in any siteaccess, not only in the siteaccess of the class edit
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expContentApiRetiredFieldsTest extends PHPUnit\Framework\TestCase
{
    protected static function attribute( $identifier, $datatype )
    {
        return array( 'id' => crc32( $identifier ) % 100000, 'identifier' => $identifier, 'datatype' => $datatype, 'name' => ucfirst( $identifier ),
                      'description' => '', 'required' => false, 'translatable' => true, 'searchable' => true, 'options' => array() );
    }

    protected static function classes( $withRating = true )
    {
        $attributes = array( self::attribute( 'title', 'ezstring' ), self::attribute( 'tags', 'ezkeyword' ), self::attribute( 'featured', 'ezboolean' ) );
        if ( $withRating )
            $attributes[] = self::attribute( 'rating', 'ezinteger' );
        return array( array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'description' => '', 'container' => false,
                             'attributes' => $attributes ) );
    }

    protected static function document( array $classes )
    {
        return json_decode( ( new expContentApiOpenApi( expGraphQLClassCatalogue::filtered( $classes, array() ), new expGraphQLNaming() ) )->json(), true );
    }

    /** RF-01 */
    public function testARemovalIsRecordedWithTheRelease()
    {
        $before = array( 'title' => array( 'datatype' => 'ezstring', 'name' => 'Title' ), 'rating' => array( 'datatype' => 'ezinteger', 'name' => 'Rating' ) );
        $this->assertSame( array( 'rating' => $before['rating'] ), expContentApiRetiredFields::removed( $before, array( 'title' ) ) );
        $records = expContentApiRetiredFields::withRemoval( array(), 'article', array( 'rating' => $before['rating'] ), array( 'title' ), '6.0.15', 100 );
        $this->assertSame( array( array( 'class' => 'article', 'attribute' => 'rating', 'datatype' => 'ezinteger', 'name' => 'Rating',
                                         'release' => '6.0.15', 'removed' => 100 ) ), $records );
        $this->assertSame( array(), expContentApiRetiredFields::withRemoval( $records, 'article', array(), array( 'title', 'rating' ), '6.0.15', 200 ),
                           'the attribute is back: its record goes' );
        $this->assertSame( $records, expContentApiRetiredFields::withRemoval( $records, 'folder', array(), array( 'name' ), '6.0.15', 200 ),
                           'another class leaves it alone' );
        $this->assertCount( 1, expContentApiRetiredFields::valid( array_merge( $records, $records, array( array( 'class' => 'x' ) ) ) ), 'once, and only whole records' );
    }

    /** RF-02 */
    public function testARecordLastsOneRelease()
    {
        $records = array( array( 'class' => 'article', 'attribute' => 'rating', 'datatype' => 'ezinteger', 'name' => 'Rating', 'release' => '6.0.15', 'removed' => 1 ) );
        $this->assertCount( 1, expContentApiRetiredFields::active( $records, '6.0.15' ) );
        $this->assertCount( 0, expContentApiRetiredFields::active( $records, '6.0.16' ), 'gone with the next release' );
    }

    /** RF-03, RF-04 */
    public function testBothFormatsKeepTheFieldDeprecatedAndTheCheckPasses()
    {
        $records = array( array( 'class' => 'article', 'attribute' => 'rating', 'datatype' => 'ezinteger', 'name' => 'Rating', 'release' => '6.0.15', 'removed' => 1 ) );
        $retiredClasses = expContentApiRetiredFields::mergeInto( self::classes( false ), $records );
        $catalogue = expGraphQLClassCatalogue::filtered( $retiredClasses, array() );
        $rating = array_column( $catalogue->classByIdentifier( 'article' )['attributes'], null, 'identifier' )['rating'];
        $this->assertTrue( $rating['retired'] );
        $this->assertSame( expContentApiRetiredFields::reason( $records[0] ), $rating['deprecated'] );
        $this->assertSame( array(), expContentApiRetiredFields::mergeInto( array(), $records ), 'no class, nothing to add' );
        $this->assertCount( 4, expContentApiRetiredFields::mergeInto( self::classes( true ), $records )[0]['attributes'], 'a field that exists is not added twice' );

        $base = self::document( self::classes( true ) );
        $retired = self::document( $retiredClasses );
        $property = $retired['components']['schemas']['ArticleFields']['properties']['rating'];
        $this->assertTrue( $property['deprecated'] );
        unset( $property['deprecated'], $property['description'] );
        $original = $base['components']['schemas']['ArticleFields']['properties']['rating'];
        unset( $original['description'] );
        $this->assertSame( $original, $property, 'the same type' );

        $diff = expContentApiOpenApi::compare( $base, $retired );
        $this->assertSame( array(), $diff['breaking'], 'retiring breaks nothing' );
        $this->assertSame( array( 'class article.rating is deprecated now' ), $diff['deprecated'] );
        $next = expContentApiOpenApi::compare( $retired, self::document( self::classes( false ) ) );
        $this->assertSame( array(), $next['breaking'], 'the next release drops it: allowed, it was deprecated' );
        $this->assertNotSame( array(), expContentApiOpenApi::compare( $base, self::document( self::classes( false ) ) )['breaking'],
                              'removing without the retirement still breaks' );

        if ( expGraphQL::loadLibrary() )
        {
            $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming() );
            $field = $builder->classType( 'article' )->getField( 'rating' );
            $this->assertSame( expContentApiRetiredFields::reason( $records[0] ), $field->deprecationReason );
            $plain = ( new expGraphQLSchemaBuilder( expGraphQLClassCatalogue::filtered( self::classes( true ), array() ), new expGraphQLNaming() ) )
                ->classType( 'article' )->getField( 'rating' );
            $this->assertSame( (string)$plain->getType(), (string)$field->getType(), 'the same GraphQL type' );
            $this->assertNull( ( $field->resolveFn )( null, array(), null ) );
        }
    }

    /** RF-05 */
    public function testTheClassEditWarnsForContractClassesOnly()
    {
        $defined = array( 'title' => 'Title', 'rating' => 'Rating' );
        $this->assertSame( array( 'rating' ), expContentApiRetiredFields::pendingRemovals( 'article', $defined, array( 'title', 'new_field' ), true ) );
        $this->assertSame( array(), expContentApiRetiredFields::pendingRemovals( 'article', $defined, array( 'title' ), false ), 'not in the contract' );
        $this->assertSame( array(), expContentApiRetiredFields::pendingRemovals( 'article', $defined, array( 'title', 'rating' ), true ) );
    }

    /** RF-06 */
    public function testARetiredFieldReadsNullOrTheEmptyValue()
    {
        $this->assertNull( expContentApiRetiredFields::emptySchemaValue( array( 'type' => array( 'integer', 'null' ) ) ) );
        $this->assertSame( array(), expContentApiRetiredFields::emptySchemaValue( array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ) ) );
        $this->assertFalse( expContentApiRetiredFields::emptySchemaValue( array( 'type' => 'boolean' ) ) );
        $this->assertSame( '', expContentApiRetiredFields::emptySchemaValue( array( 'type' => 'string' ) ) );
        $this->assertNull( expContentApiRetiredFields::emptySchemaValue( array( '$ref' => '#/components/schemas/Image' ) ) );
        $this->assertNull( expContentApiRetiredFields::emptySchemaValue( array( 'oneOf' => array( array( 'type' => 'null' ), array( 'type' => 'string' ) ), 'type' => 'string' ) ) );
        if ( expGraphQL::loadLibrary() )
        {
            $this->assertNull( expContentApiRetiredFields::emptyGraphQLValue( \GraphQL\Type\Definition\Type::int() ) );
            $this->assertSame( array(), expContentApiRetiredFields::emptyGraphQLValue( \GraphQL\Type\Definition\Type::nonNull(
                \GraphQL\Type\Definition\Type::listOf( \GraphQL\Type\Definition\Type::nonNull( \GraphQL\Type\Definition\Type::string() ) ) ) ) );
            $this->assertFalse( expContentApiRetiredFields::emptyGraphQLValue( \GraphQL\Type\Definition\Type::nonNull( \GraphQL\Type\Definition\Type::boolean() ) ) );
        }
    }

    /** RF-07 */
    public function testTheContractCountsWhenServedInAnySiteaccess()
    {
        $this->assertTrue( expContentApiRetiredFields::servedAnywhere( 'enabled', 'graphql' ), 'GraphQL on, limited to the public siteaccesses' );
        $this->assertTrue( expContentApiRetiredFields::servedAnywhere( 'disabled', 'enabled' ), 'only the content API' );
        $this->assertFalse( expContentApiRetiredFields::servedAnywhere( 'disabled', 'graphql' ), 'the content API follows GraphQL, which is off' );
        $this->assertFalse( expContentApiRetiredFields::servedAnywhere( 'disabled', 'disabled' ) );
    }
}
