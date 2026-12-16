<?php
/**
 * The contract of the content REST API without a database (doc/eng-us/headless/rest-and-openapi.md): the OpenAPI
 * document generated from fixture classes (a schema per class, its fields typed by datatype, its typed list
 * operation, the Content union), the schema hash (changes with a class, not with the server), name clashes, every
 * reference resolving, the committed core document being current, the parity of the value types with the GraphQL
 * schema, the routes and settings, ETag matching, paging and the API key scope choice.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose content/read access a test sets. */
class expContentApiTestUser extends eZUser
{
    /** @var array the answer of hasAccessTo( 'content', 'read' ) */
    public $access;

    public function __construct( array $access )
    {
        parent::__construct( array() );
        $this->access = $access;
    }

    public function hasAccessTo( $module, $function = false )
    {
        return $this->access;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expContentApiOpenApiTest extends PHPUnit\Framework\TestCase
{
    /**
     * @param string $identifier
     * @param string $datatype
     * @param array $more
     * @return array an attribute of the catalogue
     */
    protected static function attribute( $identifier, $datatype, array $more = array() )
    {
        return $more + array( 'id' => crc32( $identifier . $datatype ) % 100000, 'identifier' => $identifier, 'datatype' => $datatype,
                              'name' => ucfirst( $identifier ), 'description' => '', 'required' => false, 'translatable' => true,
                              'searchable' => true, 'options' => array() );
    }

    /**
     * @return array fixture classes
     */
    protected static function classes()
    {
        return array(
            array( 'id' => 1, 'identifier' => 'folder', 'name' => 'Folder', 'description' => '', 'container' => true,
                   'attributes' => array( self::attribute( 'name', 'ezstring', array( 'required' => true ) ),
                                          self::attribute( 'description', 'ezxmltext' ) ) ),
            array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'description' => 'A news article', 'container' => false,
                   'attributes' => array( self::attribute( 'title', 'ezstring', array( 'required' => true ) ),
                                          self::attribute( 'intro', 'ezxmltext' ),
                                          self::attribute( 'image', 'ezimage' ),
                                          self::attribute( 'published_on', 'ezdatetime' ),
                                          self::attribute( 'rating', 'ezinteger' ),
                                          self::attribute( 'kind', 'ezselection', array( 'options' => array( 1 => 'News', 2 => 'Blog' ) ) ),
                                          self::attribute( 'tags', 'ezkeyword' ),
                                          self::attribute( 'related', 'ezobjectrelationlist' ),
                                          self::attribute( 'legacy', 'somethingunknown' ) ) ),
            array( 'id' => 3, 'identifier' => 'image', 'name' => 'Image', 'description' => '', 'container' => false,
                   'attributes' => array( self::attribute( 'image', 'ezimage' ) ) ),
            array( 'id' => 4, 'identifier' => 'content', 'name' => 'Content', 'description' => '', 'container' => false,
                   'attributes' => array() ),
        );
    }

    /**
     * @param array|null $classes
     * @return expContentApiOpenApi
     */
    protected static function generator( ?array $classes = null )
    {
        return new expContentApiOpenApi( new expGraphQLClassCatalogue( $classes === null ? self::classes() : $classes ), new expGraphQLNaming() );
    }

    public function testTheCoreDocumentIsValidOpenApi31WithAHashInItsVersion()
    {
        $core = expContentApiOpenApi::core();
        $document = json_decode( $core->json(), true );
        $this->assertSame( '3.1.0', $document['openapi'] );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{12}$/', $core->hash() );
        $this->assertSame( '1.0.0+' . $core->hash(), $document['info']['version'] );
        $this->assertSame( $core->hash(), $document['info']['x-exponential-schema-hash'] );
        foreach ( array( 'Image', 'ImageVariation', 'RichText', 'ContentBase', 'Content', 'Location', 'ContentPage', 'Problem', 'Version', 'ContentClass' ) as $name )
            $this->assertArrayHasKey( $name, $document['components']['schemas'], $name );
        foreach ( array( '/version', '/openapi.json', '/classes', '/content/{contentId}', '/locations/{locationId}/children', '/resolve', '/search' ) as $path )
            $this->assertArrayHasKey( $path, $document['paths'], $path );
        $this->assertArrayNotHasKey( 'servers', $document, 'no server without --server-url' );
    }

    public function testEveryClassHasItsSchemasAndItsTypedListOperation()
    {
        $document = json_decode( self::generator()->json(), true );
        $schemas = $document['components']['schemas'];
        $this->assertSame( array( 'article' ), $schemas['Article']['properties']['classIdentifier']['enum'] );
        $this->assertSame( '#/components/schemas/ArticleFields', $schemas['Article']['properties']['fields']['$ref'] );
        $this->assertSame( 'article', $schemas['Article']['x-exponential-class'] );
        $this->assertSame( 'article', $schemas['Article']['x-graphql-type'] );
        $fields = $schemas['ArticleFields']['properties'];
        $this->assertSame( array( 'title', 'intro', 'image', 'published_on', 'rating', 'kind', 'tags', 'related', 'legacy' ), array_keys( $fields ) );
        $this->assertSame( array( 'string', 'null' ), $fields['title']['type'] );
        $this->assertSame( '#/components/schemas/RichText', $fields['intro']['oneOf'][0]['$ref'] );
        $this->assertSame( 'date-time', $fields['published_on']['format'] );
        $this->assertSame( array( 'integer', 'null' ), $fields['rating']['type'] );
        $this->assertSame( '#/components/schemas/SelectionOption', $fields['kind']['items']['$ref'] );
        $this->assertSame( array( 'News', 'Blog' ), $fields['kind']['x-exponential-options'] );
        $this->assertSame( '#/components/schemas/ContentReference', $fields['related']['items']['$ref'] );
        $this->assertSame( array( 'string', 'null' ), $fields['legacy']['type'], 'a datatype without a mapping is a string' );
        $this->assertSame( array_keys( $fields ), $schemas['ArticleFields']['required'] );
        $this->assertSame( '#/components/schemas/Article', $schemas['ArticlePage']['properties']['items']['items']['$ref'] );

        $this->assertSame( 'listArticleItems', $document['paths']['/classes/article/items']['get']['operationId'] );
        $this->assertSame( 'classIdentifier', $schemas['Content']['discriminator']['propertyName'] );
        $this->assertSame( '#/components/schemas/Article', $schemas['Content']['discriminator']['mapping']['article'] );
        $this->assertCount( 4, $schemas['Content']['oneOf'] );
    }

    public function testAClassNamedLikeACoreSchemaGetsContentAppended()
    {
        $names = self::generator()->classNames();
        $this->assertSame( array( 'Folder', 'Article', 'ImageContent', 'ContentContent' ), array_keys( $names ) );
        $this->assertSame( 'image', $names['ImageContent']['identifier'] );
        $document = json_decode( self::generator()->json(), true );
        $this->assertArrayHasKey( 'ImageContentFields', $document['components']['schemas'] );
        $this->assertSame( 'object', $document['components']['schemas']['Image']['type'], 'the value type Image stays' );
    }

    public function testTheHashChangesWithAClassAndNotWithTheServer()
    {
        $before = self::generator();
        $this->assertSame( $before->hash(), self::generator()->hash(), 'the same classes give the same hash' );
        $this->assertSame( json_decode( $before->json( 'https://a.example/api/content/v1' ), true )['info'],
                           json_decode( $before->json( 'https://b.example/api/content/v1' ), true )['info'] );
        $this->assertSame( 'https://a.example/api/content/v1', json_decode( $before->json( 'https://a.example/api/content/v1/' ), true )['servers'][0]['url'] );

        $classes = self::classes();
        $classes[1]['attributes'][] = self::attribute( 'subtitle', 'ezstring' );
        $after = self::generator( $classes );
        $this->assertNotSame( $before->hash(), $after->hash(), 'a new attribute is a new contract' );
        $this->assertArrayHasKey( 'subtitle', json_decode( $after->json(), true )['components']['schemas']['ArticleFields']['properties'] );

        $classes = self::classes();
        $classes[1]['attributes'][4]['datatype'] = 'ezfloat';
        $this->assertNotSame( $before->hash(), self::generator( $classes )->hash(), 'a changed datatype is a new contract' );
        $this->assertNotSame( $before->hash(), self::generator( array_slice( self::classes(), 0, 2 ) )->hash(), 'a removed class is a new contract' );
    }

    public function testEveryReferenceResolves()
    {
        $document = json_decode( self::generator()->json(), true );
        $refs = array();
        array_walk_recursive( $document, function ( $value, $key ) use ( &$refs ) {
            if ( $key === '$ref' || ( is_string( $value ) && strpos( $value, '#/components/' ) === 0 ) )
                $refs[] = $value;
        } );
        $this->assertNotEmpty( $refs );
        foreach ( array_unique( $refs ) as $ref )
        {
            $node = $document;
            foreach ( explode( '/', substr( $ref, 2 ) ) as $part )
            {
                $this->assertArrayHasKey( $part, $node, "$ref resolves" );
                $node = $node[$part];
            }
        }
    }

    public function testEmptyObjectsStayObjectsInTheJson()
    {
        $json = self::generator()->json();
        $this->assertStringContainsString( '"security": [' . "\n" . '        {},', $json, 'anonymous access is an empty security requirement object' );
        $this->assertStringContainsString( '"properties": {}', $json, 'a class without attributes has an empty properties object' );
        $served = expContentApiOpenApi::withServer( $json, 'https://www.example.com/api/content/v1', 'Example content API' );
        $this->assertStringContainsString( '"properties": {}', $served );
        $document = json_decode( $served, true );
        $this->assertSame( array( 'openapi', 'info', 'servers' ), array_slice( array_keys( $document ), 0, 3 ) );
        $this->assertSame( 'Example content API', $document['info']['title'] );
    }

    public function testTheCommittedCoreDocumentIsCurrent()
    {
        $file = dirname( __DIR__, 5 ) . '/share/api/exponential-core.openapi.json';
        $this->assertFileExists( $file );
        $this->assertSame( expContentApiOpenApi::core()->json(), file_get_contents( $file ),
                           'run ./console exp:api:openapi:export --core --output=share/api/exponential-core.openapi.json' );
    }

    public function testTheValueTypesHaveTheFieldsOfTheGraphQLValueTypes()
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                $this->fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            $this->markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
        $builder = new expGraphQLSchemaBuilder( new expGraphQLClassCatalogue( array() ), new expGraphQLNaming() );
        $types = $builder->types();
        $graphql = array( 'Image' => $types->image(), 'ImageVariation' => $types->imageVariation(), 'RichText' => $types->richText(),
                          'BinaryFile' => $types->binaryFile(), 'Price' => $types->price(), 'Link' => $types->link(),
                          'SelectionOption' => $types->selectionOption(), 'Country' => $types->country(), 'Author' => $types->author(),
                          'Matrix' => $types->matrix(), 'GeoLocation' => $types->geoLocation(), 'Rating' => $types->rating(),
                          'Metadata' => $types->metadata(), 'EnhancedLink' => $types->enhancedLink(), 'Option' => $types->option(),
                          'OptionList' => $types->optionList(), 'OptionGroup' => $types->optionGroup(), 'Range' => $types->range(),
                          'CurrencyPrice' => $types->currencyPrice(), 'EnumValue' => $types->enumValue(),
                          'RichTextLink' => $types->richTextLink() );
        $rest = expContentApiFieldMapper::valueSchemas();
        foreach ( $graphql as $name => $type )
        {
            $this->assertSame( $name, $type->name, 'the same name in both schemas' );
            $fields = array();
            foreach ( $type->getFields() as $field )
            {
                // excerpt(length) is a computation of GraphQL, not a value (REST has text)
                if ( !( $name === 'RichText' && $field->name === 'excerpt' ) )
                    $fields[] = $field->name;
            }
            $this->assertEqualsCanonicalizing( $fields, array_keys( $rest[$name]['properties'] ), "$name has the same fields in REST and GraphQL" );
        }
    }

    public function testEveryDatatypeOfGraphQLHasASchemaOfItsOwnHere()
    {
        $mapper = new expContentApiFieldMapper();
        $plain = $mapper->schema( self::attribute( 'x', 'unmapped_datatype' ) );
        foreach ( expGraphQLFieldMapper::MAPPED as $datatype )
        {
            $schema = $mapper->schema( self::attribute( 'x', $datatype ) );
            $this->assertArrayHasKey( 'description', $schema, $datatype );
            if ( !in_array( $datatype, array( 'ezstring', 'eztext', 'ezemail', 'ezisbn', 'ezidentifier', 'ezinisetting', 'ezpackage', 'ezproductcategory' ), true ) )
                $this->assertNotEquals( array_diff_key( $plain, array( 'description' => 1 ) ), array_diff_key( $schema, array( 'description' => 1 ) ), "$datatype has its own schema" );
        }
    }

    public function testTheRoutesAndSettingsAreRegistered()
    {
        if ( !class_exists( 'ezcMvcRequest' ) )
            $this->markTestSkipped( 'the MVC component of the Zeta Components is not installed' );
        $ini = eZINI::instance( 'rest.ini' );
        $providers = $ini->variable( 'ApiProvider', 'ProviderClass' );
        $this->assertSame( 'expContentApiRestProvider', $providers['content'] );
        $this->assertSame( 'expContentApiSpecProvider', $providers['openapi.json'] );
        $routes = ( new expContentApiRestProvider() )->getRoutes();
        $this->assertCount( 11, $routes );
        foreach ( $routes as $route )
        {
            $this->assertInstanceOf( 'ezpRestVersionedRoute', $route );
            $this->assertSame( expContentApi::VERSIONS, $route->getVersions() );
        }
        $actions = array( 'version', 'openapi', 'classes', 'class', 'classItems', 'content', 'contentByRemoteId', 'location', 'children', 'resolve', 'search', 'sdl' );
        $scopes = $ini->variable( 'ApiKeySettings', 'RouteScopes' );
        foreach ( $actions as $action )
        {
            $this->assertTrue( ezpRestAuthConfiguration::isOptional( new ezcMvcRoutingInformation( '', 'expContentApiRestController', $action ) ), "$action answers anonymous requests" );
            $this->assertSame( 'read|graphql:read', $scopes['expContentApiRestController_' . $action] );
            $this->assertTrue( method_exists( 'expContentApiRestController', 'do' . ucfirst( $action ) ), "do$action" );
        }
        $this->assertSame( 'disabled', $ini->variable( 'expContentApiRestController_CacheSettings', 'ApplicationCache' ) );
        $this->assertSame( 'graphql', $ini->variable( 'ContentApiSettings', 'Enabled' ), 'one switch for headless by default' );
        $this->assertSame( 'graphql', $ini->variable( 'ContentApiSettings', 'SchemaAccess' ) );
    }

    public function testAKeyNeedsOneOfTheScopesARouteNames()
    {
        $catalogue = array( 'read' => array( 'policy' => 'content/read' ), 'graphql:read' => array( 'policy' => 'content/read' ) );
        $this->assertSame( 'graphql:read', expApiKeyRest::chooseScope( 'read|graphql:read', array( 'graphql:read' ), $catalogue ), 'a public read key reads the content API' );
        $this->assertSame( 'read', expApiKeyRest::chooseScope( 'read|graphql:read', array( 'read', 'graphql:read' ), $catalogue ) );
        $this->assertSame( 'read', expApiKeyRest::chooseScope( 'read|graphql:read', array( 'edit' ), $catalogue ), 'none of them: the first, refused as scope' );
        $this->assertSame( 'edit', expApiKeyRest::chooseScope( 'edit', array(), $catalogue ), 'a single scope is as before' );
        $this->assertNull( expApiKeyRest::chooseScope( null, array( 'read' ), $catalogue ) );
    }

    public function testETagsMatchAsIfNoneMatchAsks()
    {
        $this->assertTrue( expContentApiRestController::etagMatches( '"abc"', '"abc"' ) );
        $this->assertTrue( expContentApiRestController::etagMatches( 'W/"abc"', '"abc"' ), 'weak comparison' );
        $this->assertTrue( expContentApiRestController::etagMatches( '"x", "abc"', '"abc"' ) );
        $this->assertTrue( expContentApiRestController::etagMatches( '*', '"abc"' ) );
        $this->assertFalse( expContentApiRestController::etagMatches( '', '"abc"' ) );
        $this->assertFalse( expContentApiRestController::etagMatches( '"abd"', '"abc"' ) );
    }

    public function testPagesTakeOffsetsOrTheCursorsOfTheGraphQLApi()
    {
        $this->assertSame( array( 25, 0 ), expContentApi::page( array() ) );
        $this->assertSame( array( 10, 20 ), expContentApi::page( array( 'limit' => '10', 'offset' => '20' ) ) );
        $this->assertSame( array( 100, 0 ), expContentApi::page( array( 'limit' => '5000' ) ), 'at most MaxLimit' );
        $this->assertSame( array( 1, 0 ), expContentApi::page( array( 'limit' => '-3' ) ) );
        $this->assertSame( array( 25, 10 ), expContentApi::page( array( 'cursor' => expGraphQLConnection::encodeCursor( 9 ) ) ) );
        $this->assertNull( expContentApi::page( array( 'cursor' => 'nonsense' ) )[0] );
    }

    /**
     * @return array a class with an attribute of every datatype the GraphQL API maps, and one it does not
     */
    protected static function everyDatatypeClasses()
    {
        $attributes = array();
        foreach ( array_merge( expGraphQLFieldMapper::MAPPED, array( 'unmapped_datatype' ) ) as $datatype )
            $attributes[] = self::attribute( 'f_' . $datatype, $datatype, $datatype === 'ezselection' ? array( 'options' => array( 1 => 'One' ) ) : array() );
        $attributes[0]['deprecated'] = 'Use f_eztext.';
        return array_merge( self::classes(), array( array( 'id' => 9, 'identifier' => 'every', 'name' => 'Every', 'description' => '', 'container' => false,
                                                           'attributes' => $attributes ) ) );
    }

    /**
     * @param array $schema an OpenAPI property
     * @return array array( nullable, list )
     */
    protected static function shapeOf( array $schema )
    {
        $nullable = ( isset( $schema['type'] ) && is_array( $schema['type'] ) && in_array( 'null', $schema['type'], true ) )
                    || ( isset( $schema['oneOf'] ) && in_array( array( 'type' => 'null' ), $schema['oneOf'], true ) );
        return array( $nullable, isset( $schema['type'] ) && $schema['type'] === 'array' );
    }

    public function testBothFormatsAreOneContractSameClassesFieldsAndNullability()
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                $this->fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            $this->markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
        $catalogue = new expGraphQLClassCatalogue( self::everyDatatypeClasses() );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming() );
        $openapi = new expContentApiOpenApi( $catalogue, new expGraphQLNaming() );
        $document = json_decode( $openapi->json(), true );
        $summary = $builder->summary();

        $graphqlClasses = array_column( $summary['classes'], 'type', 'identifier' );
        $openapiClasses = array();
        foreach ( $openapi->classNames() as $name => $info )
            $openapiClasses[$info['identifier']] = $info['graphql'];
        $this->assertSame( $graphqlClasses, $openapiClasses, 'the same classes, and the same GraphQL type for each' );

        foreach ( $summary['classes'] as $class )
        {
            $name = array_search( $class['identifier'], array_column( $openapi->classNames(), 'identifier' ), true );
            $component = array_keys( $openapi->classNames() )[$name];
            $properties = $document['components']['schemas'][$component . 'Fields']['properties'];
            $this->assertSame( array_column( $class['fields'], 'attribute' ), array_keys( $properties ), $class['identifier'] . ': the same fields' );
            foreach ( $class['fields'] as $field )
            {
                $type = (string)$field['graphqlType'];
                list( $nullable, $list ) = self::shapeOf( $properties[$field['attribute']] );
                $this->assertSame( substr( $type, -1 ) !== '!', $nullable, $class['identifier'] . '.' . $field['attribute'] . " ($type): the same nullability" );
                $this->assertSame( strpos( ltrim( $type ), '[' ) === 0, $list, $class['identifier'] . '.' . $field['attribute'] . " ($type): a list in both or neither" );
                $deprecated = $builder->classType( $class['identifier'] )->getField( $field['field'] )->deprecationReason;
                $this->assertSame( $deprecated !== null, !empty( $properties[$field['attribute']]['deprecated'] ), $field['attribute'] . ': deprecated in both or neither' );
            }
        }
    }

    public function testADeprecatedFieldIsMarkedAndChangesTheHash()
    {
        $settings = array( 'DeprecatedFieldList' => array( 'article/rating' => 'Use stars.', '*/legacy' => 'Going away.' ) );
        $catalogue = expGraphQLClassCatalogue::filtered( self::classes(), $settings );
        $article = $catalogue->classByIdentifier( 'article' );
        $byIdentifier = array_column( $article['attributes'], null, 'identifier' );
        $this->assertSame( 'Use stars.', $byIdentifier['rating']['deprecated'] );
        $this->assertSame( 'Going away.', $byIdentifier['legacy']['deprecated'] );
        $this->assertArrayNotHasKey( 'deprecated', $byIdentifier['title'] );
        $this->assertNotSame( ( new expGraphQLClassCatalogue( self::classes() ) )->hash(), $catalogue->hash() );
        $document = json_decode( ( new expContentApiOpenApi( $catalogue, new expGraphQLNaming() ) )->json(), true );
        $rating = $document['components']['schemas']['ArticleFields']['properties']['rating'];
        $this->assertTrue( $rating['deprecated'] );
        $this->assertStringEndsWith( 'Deprecated: Use stars.', $rating['description'] );
    }

    public function testTheContractCheckFindsBreakingChanges()
    {
        $base = json_decode( self::generator()->json(), true );
        $same = expContentApiOpenApi::compare( $base, $base );
        $this->assertSame( array(), $same['breaking'] );
        $this->assertSame( array(), $same['additive'] );

        $classes = self::classes();
        array_splice( $classes[1]['attributes'], 4, 1 );              // rating removed
        $classes[1]['attributes'][] = self::attribute( 'subtitle', 'ezstring' );
        $classes[0]['attributes'][0]['datatype'] = 'ezinteger';       // folder.name: string -> integer
        unset( $classes[3] );                                         // class content removed
        $diff = expContentApiOpenApi::compare( $base, json_decode( self::generator( array_values( $classes ) )->json(), true ) );
        $this->assertContains( 'class article.rating removed without being deprecated first', $diff['breaking'] );
        $this->assertContains( 'class folder.name changed its type or nullability', $diff['breaking'] );
        $this->assertContains( 'class content removed', $diff['breaking'] );
        $this->assertContains( 'class article.subtitle added', $diff['additive'] );
        $this->assertContains( 'path /classes/content/items removed', $diff['breaking'] );

        // deprecate first, remove later: allowed
        $deprecated = json_decode( ( new expContentApiOpenApi( expGraphQLClassCatalogue::filtered( self::classes(), array( 'DeprecatedFieldList' => array( 'article/rating' => 'Use stars.' ) ) ),
                                                               new expGraphQLNaming() ) )->json(), true );
        $this->assertSame( array( 'class article.rating is deprecated now' ), expContentApiOpenApi::compare( $base, $deprecated )['deprecated'] );
        $classes = self::classes();
        array_splice( $classes[1]['attributes'], 4, 1 );
        $later = expContentApiOpenApi::compare( $deprecated, json_decode( self::generator( $classes )->json(), true ) );
        $this->assertSame( array(), $later['breaking'] );
        $this->assertContains( 'class article.rating removed after it was deprecated', $later['additive'] );
    }

    public function testAPublicSchemaNeverShowsInternalClasses()
    {
        $classes = self::classes();
        $classes[] = array( 'id' => 10, 'identifier' => 'user', 'name' => 'User', 'description' => '', 'container' => false,
                            'attributes' => array( self::attribute( 'first_name', 'ezstring' ) ) );
        $classes[] = array( 'id' => 11, 'identifier' => 'member', 'name' => 'Member', 'description' => '', 'container' => false,
                            'attributes' => array( self::attribute( 'account', 'ezuser' ) ) );
        // ClassList[] names user: a site may expose it to signed-in editors, never to the public
        $catalogue = new expGraphQLClassCatalogue( $classes );
        $this->assertSame( array( 'folder', 'article', 'image', 'content', 'user', 'member' ), $catalogue->readableBy( null, false )->identifiers() );
        $this->assertSame( array( 'folder', 'article', 'image', 'content' ), $catalogue->readableBy( null, true )->identifiers() );
    }

    public function testTheSchemaShowsOnlyTheClassesTheUserMayRead()
    {
        $user = new expContentApiTestUser( array( 'accessWord' => 'limited', 'policies' => array( 7 => array( 'Class' => array( '2', '3' ) ) ) ) );
        $catalogue = new expGraphQLClassCatalogue( self::classes() );
        $this->assertSame( array( 'article', 'image' ), $catalogue->readableBy( $user, true )->identifiers() );
        $user->access = array( 'accessWord' => 'limited', 'policies' => array( 7 => array( 'Class' => array( '2' ) ), 8 => array( 'Section' => array( '1' ) ) ) );
        $this->assertSame( array( 'folder', 'article', 'image', 'content' ), $catalogue->readableBy( $user, true )->identifiers(), 'a policy without Class allows every class' );
        $user->access = array( 'accessWord' => 'no' );
        $this->assertSame( array(), $catalogue->readableBy( $user, true )->identifiers() );
        $user->access = array( 'accessWord' => 'yes' );
        $this->assertCount( 4, $catalogue->readableBy( $user, false )->identifiers() );
        $names = array_keys( ( new expContentApiOpenApi( ( new expGraphQLClassCatalogue( self::classes() ) )->readableBy(
            new expContentApiTestUser( array( 'accessWord' => 'limited', 'policies' => array( array( 'Class' => array( '2' ) ) ) ) ), true ), new expGraphQLNaming() ) )->classNames() );
        $this->assertSame( array( 'Article' ), $names, 'the OpenAPI document of that user has only Article' );
    }

    public function testAKeyLimitedToClassesSeesOnlyThemInBothFormats()
    {
        // the owner reads everything; the key is limited to the class article (id 2)
        $owner = new expApiKeyUser( array( 'contentobject_id' => 14, 'login' => 'admin' ) );
        $owner->AccessArray = array( '*' => array( '*' => array( '*' => '*' ) ) );
        $owner->setKeyLimit( array( 2 ), array() );
        $readable = ( new expGraphQLClassCatalogue( self::classes() ) )->readableBy( $owner, false );
        $this->assertSame( array( 'article' ), $readable->identifiers() );
        $this->assertSame( array( 'Article' ), array_keys( ( new expContentApiOpenApi( $readable, new expGraphQLNaming() ) )->classNames() ),
                           'the OpenAPI document of the key has only Article' );
        $sdl = ( new expGraphQLSchemaBuilder( $readable, new expGraphQLNaming() ) )->catalogue()->identifiers();
        $this->assertSame( array( 'article' ), $sdl, 'the GraphQL schema of the key: the same class' );
    }
}

?>
