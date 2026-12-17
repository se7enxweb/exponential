<?php
/**
 * The operation half of the API contract without a database (doc/eng-us/headless/feature-sets.md): descriptor checks,
 * the OpenAPI paths and schemas made from a provider, the hash, what a user sees, a call through both transports
 * (input check, policy, key scope, problems), the parity of the GraphQL fields with the OpenAPI operations, the REST
 * routes, the contract check of a removed operation, and the default install having no operation at all.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets: module/function => accessWord. */
class expApiOperationTestUser extends eZUser
{
    /** @var array */
    public $grants;

    /** @var bool */
    public $anonymous;

    public function __construct( array $grants, $anonymous = false )
    {
        parent::__construct( array( 'contentobject_id' => $anonymous ? 10 : 14 ) );
        $this->grants = $grants;
        $this->anonymous = $anonymous;
    }

    public function hasAccessTo( $module, $function = false )
    {
        $key = $module . '/' . $function;
        return array( 'accessWord' => isset( $this->grants[$key] ) ? $this->grants[$key] : 'no' );
    }

    public function isAnonymous()
    {
        return $this->anonymous;
    }

    public function isRegistered()
    {
        return !$this->anonymous;
    }
}

/** An API key with the scopes a test gives it. */
class expApiOperationTestKey
{
    /** @var string[] */
    public $scopes;

    public function __construct( array $scopes )
    {
        $this->scopes = $scopes;
    }

    public function scopeList()
    {
        return $this->scopes;
    }

    public function isPublic()
    {
        return false;
    }
}

/** A provider of the set fixture: a read, a write, an internal and a deprecated operation. */
class expApiOperationTestProvider implements expApiOperationProvider
{
    /** @var array|null operations replacing the default ones */
    public $operations = null;

    /** @var array|null schemas replacing the default ones */
    public $schemas = null;

    /** @var string */
    public $version = '1';

    public function set()
    {
        return 'fixture';
    }

    public function description()
    {
        return 'Fixture operations.';
    }

    public function version()
    {
        return $this->version;
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        if ( $this->schemas !== null )
            return $this->schemas;
        return array(
            'FixtureItem' => array( 'type' => 'object', 'required' => array( 'id', 'title', 'state', 'tags' ),
                                    'properties' => array( 'id' => array( 'type' => 'integer' ), 'title' => array( 'type' => 'string' ),
                                                           'note' => array( 'type' => array( 'string', 'null' ) ),
                                                           'state' => array( 'type' => 'string', 'enum' => array( 'draft', 'published' ) ),
                                                           'tags' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
                                                           'extra' => array( 'type' => 'object', 'description' => 'Free form.' ) ) ),
            'FixtureItemPage' => array( 'type' => 'object', 'required' => array( 'total', 'items' ),
                                        'properties' => array( 'total' => array( 'type' => 'integer' ),
                                                               'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/FixtureItem' ) ) ) ),
        );
    }

    public function operations()
    {
        if ( $this->operations !== null )
            return $this->operations;
        return array(
            array( 'id' => 'fixture.items.get', 'kind' => 'query', 'http' => array( 'GET', '/items/{id}' ), 'summary' => 'One item.',
                   'input' => array( 'type' => 'object', 'required' => array( 'id' ),
                                     'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ),
                                                            'lang' => array( 'type' => 'string', 'description' => 'A language.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/FixtureItem' ),
                   'policy' => 'public', 'handler' => array( __CLASS__, 'get' ) ),
            array( 'id' => 'fixture.items.list', 'kind' => 'query', 'http' => array( 'GET', '/items' ), 'summary' => 'Items.',
                   'input' => array( 'type' => 'object', 'properties' => array(
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 10 ),
                       'states' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => array( 'draft', 'published' ) ) ),
                       'withNotes' => array( 'type' => 'boolean' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/FixtureItemPage' ),
                   'policy' => array( 'content', 'read' ), 'handler' => array( __CLASS__, 'listItems' ) ),
            array( 'id' => 'fixture.items.create', 'kind' => 'mutation', 'http' => array( 'POST', '/items' ), 'summary' => 'Makes an item.',
                   'input' => array( 'type' => 'object', 'required' => array( 'title' ), 'additionalProperties' => false,
                                     'properties' => array( 'title' => array( 'type' => 'string', 'minLength' => 1 ),
                                                            'meta' => array( 'type' => 'object', 'required' => array( 'source' ),
                                                                             'properties' => array( 'source' => array( 'type' => 'string' ),
                                                                                                    'weight' => array( 'type' => 'number' ) ) ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/FixtureItem' ),
                   'policy' => array( 'content', 'create' ), 'events' => array( 'fixture.created' ), 'handler' => array( __CLASS__, 'create' ) ),
            array( 'id' => 'fixture.secret', 'kind' => 'query', 'http' => array( 'GET', '/secret' ), 'summary' => 'Internal.',
                   'output' => array( 'type' => 'object', 'required' => array( 'ok' ), 'properties' => array( 'ok' => array( 'type' => 'boolean' ) ) ),
                   'policy' => 'user', 'internal' => true, 'handler' => array( __CLASS__, 'secret' ) ),
            array( 'id' => 'fixture.old', 'kind' => 'query', 'http' => array( 'GET', '/old' ), 'summary' => 'Old.',
                   'output' => array( 'type' => 'string' ), 'policy' => 'public', 'deprecated' => 'Use fixture.items.get.',
                   'handler' => array( __CLASS__, 'old' ) ),
            array( 'id' => 'fixture.fail', 'kind' => 'query', 'http' => array( 'GET', '/fail' ), 'summary' => 'Fails.',
                   'output' => array( 'type' => 'string' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'fail' ) ),
        );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        if ( $input['id'] === 404 )
            throw new expApiProblem( 404, 'No item 404.' );
        $call->addTags( array( 'fixture-' . $input['id'] ) );
        return array( 'id' => $input['id'], 'title' => 'Item ' . $input['id'], 'note' => null, 'state' => 'published', 'tags' => array( 'a' ) );
    }

    public static function listItems( array $input, expApiOperationCall $call )
    {
        return array( 'total' => 1, 'items' => array( self::get( array( 'id' => 1 ), $call ) ) );
    }

    public static function create( array $input, expApiOperationCall $call )
    {
        return array( 'id' => 7, 'title' => $input['title'], 'state' => 'draft', 'tags' => array() );
    }

    public static function secret( array $input, expApiOperationCall $call )
    {
        return array( 'ok' => true );
    }

    public static function old( array $input, expApiOperationCall $call )
    {
        return 'old';
    }

    public static function fail( array $input, expApiOperationCall $call )
    {
        throw new RuntimeException( 'database gone' );
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiOperationTest extends PHPUnit\Framework\TestCase
{
    /**
     * @param expApiOperationProvider[]|null $providers
     * @return expApiOperationCatalogue
     */
    protected static function catalogue( $providers = null )
    {
        if ( $providers === null )
            $providers = array( new expApiOperationCoreForTest(), new expApiOperationTestProvider() );
        return new expApiOperationCatalogue( $providers, expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    /**
     * @return expApiOperationTestUser an editor: content/read and content/create
     */
    protected static function editor()
    {
        return new expApiOperationTestUser( array( 'content/read' => 'yes', 'content/create' => 'yes' ) );
    }

    /**
     * @param expApiOperationCatalogue $catalogue
     * @param eZUser $user
     * @param bool $public
     * @param mixed $key
     * @return expApiOperationCall
     */
    protected static function call( $user, $public = false, $key = null, $transport = expApiOperationCall::TRANSPORT_REST )
    {
        return new expApiOperationCall( array(), $user, $key, $public, $transport );
    }

    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheKernelProviderAndTheFixtureAreValid()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'fixture.fail', 'fixture.items.create', 'fixture.items.get', 'fixture.items.list', 'fixture.old', 'fixture.secret',
                                  'operations.get', 'operations.list' ), array_keys( $catalogue->operations() ) );
        $get = $catalogue->operation( 'fixture.items.get' );
        $this->assertSame( 'fixtureItemsGet', $get['name'] );
        $this->assertSame( '/fixture/items/{id}', $get['path'] );
        $this->assertSame( array( 'id' ), $get['pathParams'] );
        $this->assertSame( 'read', $get['scope'] );
        $create = $catalogue->operation( 'fixture.items.create' );
        $this->assertSame( 'edit', $create['scope'], 'a mutation needs edit unless it names its scope' );
        $real = new expApiOperationCatalogue( array( new expApiCoreOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $real->errors() );
        $this->assertSame( array( 'operations.get', 'operations.list' ), array_keys( $real->operations() ) );
    }

    public static function badDescriptors()
    {
        $ok = array( 'id' => 'fixture.x', 'kind' => 'query', 'http' => array( 'GET', '/x' ), 'summary' => 'X.', 'output' => array( 'type' => 'string' ),
                     'policy' => 'public', 'handler' => array( 'expApiOperationTestProvider', 'old' ) );
        return array(
            'id of another set' => array( array( 'id' => 'other.x' ) + $ok, 'the id must be fixture.<name>' ),
            'unknown key' => array( $ok + array( 'cache' => 1 ), 'unknown key cache' ),
            'query served by POST' => array( array( 'http' => array( 'POST', '/x' ) ) + $ok, 'a query is served by GET' ),
            'bad path' => array( array( 'http' => array( 'GET', 'x' ) ) + $ok, 'the path must be' ),
            'object as a GET argument' => array( array( 'input' => array( 'type' => 'object', 'properties' => array( 'f' => array( 'type' => 'object' ) ) ) ) + $ok,
                                                 'the GET argument f must be' ),
            'optional path parameter' => array( array( 'http' => array( 'GET', '/x/{id}' ), 'input' => array( 'type' => 'object', 'properties' => array( 'id' => array( 'type' => 'integer' ) ) ) ) + $ok,
                                                'the path parameter id must be a required input property' ),
            'path parameter not in the input' => array( array( 'http' => array( 'GET', '/x/{id}' ) ) + $ok, 'not an input property' ),
            'unknown schema' => array( array( 'output' => array( '$ref' => '#/components/schemas/FixtureNope' ) ) + $ok, 'FixtureNope is not a schema' ),
            'bad policy' => array( array( 'policy' => 'everybody' ) + $ok, 'policy must be' ),
            'no handler' => array( array( 'handler' => 'nope_nope' ) + $ok, 'handler is not callable' ),
            'no summary' => array( array( 'summary' => '' ) + $ok, 'summary is missing' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badDescriptors')]
    public function testABadDescriptorIsRefusedWithItsReason( array $descriptor, $reason )
    {
        list( $operation, $errors ) = expApiOperation::normalise( $descriptor, 'fixture', array( 'FixtureItem' ) );
        $this->assertNull( $operation );
        $this->assertStringContainsString( $reason, implode( "\n", $errors ) );
    }

    public function testAProviderWithAFaultIsLeftOutWhole()
    {
        $provider = new expApiOperationTestProvider();
        $provider->schemas = $provider->schemas() + array( 'Unprefixed' => array( 'type' => 'string' ) );
        $catalogue = self::catalogue( array( $provider ) );
        $this->assertTrue( $catalogue->isEmpty() );
        $this->assertStringContainsString( 'must be PascalCase and start with Fixture', implode( "\n", $catalogue->errors() ) );

        // a path of the content API itself
        $provider = new class extends expApiOperationTestProvider {
            public function set() { return 'search'; }
            public function schemas() { return array(); }
        };
        $provider->operations = array( array( 'id' => 'search.x', 'http' => array( 'GET', '' ), 'summary' => 'X.', 'output' => array( 'type' => 'string' ),
                                              'policy' => 'public', 'handler' => array( 'expApiOperationTestProvider', 'old' ) ) );
        $catalogue = self::catalogue( array( $provider ) );
        $this->assertTrue( $catalogue->isEmpty() );
        $this->assertStringContainsString( 'GET /search is taken by (the content API)', implode( "\n", $catalogue->errors() ) );

        // a schema with the name of a core schema
        $provider = new class extends expApiOperationTestProvider {
            public function set() { return 'problem'; }
        };
        $provider->schemas = array( 'Problem' => array( 'type' => 'string' ) );
        $provider->operations = array();
        $this->assertStringContainsString( 'the schema Problem is taken', implode( "\n", self::catalogue( array( $provider ) )->errors() ) );
    }

    public function testTheOperationsBecomePathsTagsAndSchemasOfTheDocument()
    {
        $core = expContentApiOpenApi::contentApi();
        $plain = $core->document();
        $document = self::catalogue()->addToDocument( $plain );

        $get = $document['paths']['/fixture/items/{id}']['get'];
        $this->assertSame( 'fixtureItemsGet', $get['operationId'] );
        $this->assertSame( array( 'fixture' ), $get['tags'] );
        $this->assertSame( array( 'name' => 'id', 'in' => 'path', 'required' => true, 'schema' => array( 'type' => 'integer', 'minimum' => 1 ) ), $get['parameters'][0] );
        $this->assertSame( 'query', $get['parameters'][1]['in'] );
        $this->assertFalse( $get['parameters'][1]['required'] );
        $this->assertSame( array( '$ref' => '#/components/schemas/FixtureItem' ), $get['responses']['200']['content']['application/json']['schema'] );
        $this->assertSame( 'Query.fixtureItemsGet', $get['x-graphql-field'] );

        $list = $document['paths']['/fixture/items']['get'];
        $states = $list['parameters'][1];
        $this->assertSame( array( 'states', 'form', false ), array( $states['name'], $states['style'], $states['explode'] ) );

        $create = $document['paths']['/fixture/items']['post'];
        $this->assertSame( 'Mutation.fixtureItemsCreate', $create['x-graphql-field'] );
        $this->assertTrue( $create['requestBody']['required'] );
        $this->assertSame( array( 'title' ), $create['requestBody']['content']['application/json']['schema']['required'] );
        $this->assertArrayNotHasKey( 'parameters', $create );

        $this->assertTrue( $document['paths']['/fixture/old']['get']['deprecated'] );
        $this->assertStringContainsString( 'Deprecated: Use fixture.items.get.', $document['paths']['/fixture/old']['get']['description'] );
        $this->assertArrayHasKey( 'FixtureItemPage', $document['components']['schemas'] );
        $this->assertContains( array( 'name' => 'fixture', 'description' => 'Fixture operations.' ), $document['tags'] );

        // every reference resolves
        $json = json_encode( $document );
        preg_match_all( '~"\$ref":"#\\\\/components\\\\/(schemas|parameters|responses|headers)\\\\/([^"]+)"~', $json, $refs, PREG_SET_ORDER );
        $this->assertNotEmpty( $refs );
        foreach ( $refs as $ref )
            $this->assertArrayHasKey( $ref[2], $document['components'][$ref[1]], "#/components/{$ref[1]}/{$ref[2]} resolves" );
    }

    public function testAStatusAnOperationNamesKeepsTheCataloguesOwnCodesOfThatStatus()
    {
        $provider = new class extends expApiOperationTestProvider {
            public function operations()
            {
                return array(
                    array( 'id' => 'fixture.lock', 'kind' => 'mutation', 'http' => array( 'POST', '/locks' ), 'summary' => 'Locks.',
                           'input' => array( 'type' => 'object', 'properties' => array( 'id' => array( 'type' => 'integer' ) ) ),
                           'output' => array( '$ref' => '#/components/schemas/FixtureItem' ),
                           'policy' => array( 'content', 'create' ), 'handler' => array( 'expApiOperationTestProvider', 'create' ),
                           'problems' => array( 400 => array( 'bad_lock' ), 401 => array( 'lock_token_invalid' ), 403 => array( 'form_token' ),
                                                404 => array( 'lock_gone', 'not_found' ), 409 => array( 'locked' ), 422 => array( 'refused' ),
                                                500 => array( 'internal' ), 503 => array( 'unavailable' ) ) ),
                );
            }
        };
        $catalogue = self::catalogue( array( new expApiOperationCoreForTest(), $provider ) );
        $this->assertSame( array(), $catalogue->errors() );
        $document = $catalogue->addToDocument( expContentApiOpenApi::contentApi()->document() );
        $responses = $document['paths']['/fixture/locks']['post']['responses'];
        $enum = function ( $status ) use ( $responses ) {
            return $responses[$status]['content']['application/problem+json']['schema']['allOf'][1]['properties']['code']['enum'];
        };
        // the operation's own codes first, then the catalogue's: a key without the scope really answers 403 insufficient_scope
        $this->assertSame( array( 'form_token', 'forbidden', 'insufficient_scope' ), $enum( '403' ) );
        $this->assertSame( array( 'bad_lock', 'bad_request' ), $enum( '400' ) );
        $this->assertSame( array( 'lock_token_invalid', 'unauthorized' ), $enum( '401' ) );
        $this->assertSame( array( 'lock_gone', 'not_found' ), $enum( '404' ), 'a code named twice is listed once' );
        $this->assertSame( array( 'refused', 'invalid' ), $enum( '422' ) );
        $this->assertSame( array( 'internal', 'contract_violation' ), $enum( '500' ) );
        // a status the catalogue has no code of keeps the operation's codes only
        $this->assertSame( array( 'locked' ), $enum( '409' ) );
        $this->assertSame( array( 'unavailable' ), $enum( '503' ) );
        $this->assertStringContainsString( 'form_token, forbidden, insufficient_scope', $responses['403']['description'] );
        // every code of every status is one of Problem's
        $codes = $document['components']['schemas']['Problem']['properties']['code']['enum'];
        foreach ( array( '400', '401', '403', '404', '409', '422', '500', '503' ) as $status )
        {
            foreach ( $enum( $status ) as $code )
                $this->assertContains( $code, $codes, "$status $code is a code of Problem" );
        }
        // an operation that names no problems keeps the shared responses, Forbidden among them
        $plain = self::catalogue()->addToDocument( expContentApiOpenApi::contentApi()->document() );
        $this->assertSame( array( '$ref' => '#/components/responses/Forbidden' ), $plain['paths']['/fixture/items']['post']['responses']['403'] );
    }

    public function testEveryCodeTheCatalogueAnswersItselfIsListedAtItsStatus()
    {
        // run() refuses with these for any operation: the map has to list each, or the document leaves them out
        $catalogue = self::catalogue();
        $anonymous = new expApiOperationTestUser( array(), true );
        $seen = array();
        foreach ( array(
            array( 'fixture.nope', array(), self::call( $anonymous, true ) ),
            array( 'fixture.items.list', array(), self::call( $anonymous, true ) ),
            array( 'fixture.items.create', array( 'title' => 'x' ), self::call( new expApiOperationTestUser( array( 'content/read' => 'yes' ) ) ) ),
            array( 'fixture.items.create', array( 'title' => 'x' ), self::call( self::editor(), false, new expApiOperationTestKey( array( 'read' ) ) ) ),
            array( 'fixture.items.create', array( 'title' => '' ), self::call( self::editor() ) ),
            array( 'fixture.fail', array(), self::call( $anonymous, true ) ),
        ) as $case )
        {
            try
            {
                $catalogue->run( $case[0], $case[1], $case[2] );
                $this->fail( $case[0] . ' answers a problem' );
            }
            catch ( expApiProblem $problem )
            {
                $seen[] = $problem->status . ' ' . $problem->problemCode;
                $this->assertArrayHasKey( $problem->status, expApiOperationCatalogue::OWN_STATUS_PROBLEM_CODES );
                $this->assertContains( $problem->problemCode, expApiOperationCatalogue::OWN_STATUS_PROBLEM_CODES[$problem->status] );
            }
        }
        $this->assertSame( array( '404 not_found', '401 unauthorized', '403 forbidden', '403 insufficient_scope', '422 invalid', '500 internal' ), $seen );
        // the answer check and the body check of the REST route
        $this->assertContains( 'contract_violation', expApiOperationCatalogue::OWN_STATUS_PROBLEM_CODES[500] );
        $this->assertContains( 'bad_request', expApiOperationCatalogue::OWN_STATUS_PROBLEM_CODES[400] );
    }

    public function testTheCoreDocumentAndItsHashStayWithoutOperations()
    {
        $before = expContentApiOpenApi::contentApi()->hash();
        $empty = new expApiOperationCatalogue( array() );
        $this->assertSame( json_encode( expContentApiOpenApi::contentApi()->document() ), json_encode( $empty->addToDocument( expContentApiOpenApi::contentApi()->document() ) ) );
        $with = expContentApiOpenApi::contentApi()->withOperations( self::catalogue() );
        $this->assertNotSame( $before, $with->hash(), 'operations count in the schema hash' );
        $this->assertSame( $before, expContentApiOpenApi::contentApi()->withOperations( $empty )->hash() );
        $this->assertSame( $with->hash(), expContentApiOpenApi::contentApi()->withOperations( self::catalogue() )->hash(), 'stable' );
    }

    public function testTheHashFollowsOperationsSchemasAndVersions()
    {
        $hash = self::catalogue()->hash();
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{12}$/', $hash );
        $newer = new expApiOperationTestProvider();
        $newer->version = '2';
        $this->assertNotSame( $hash, self::catalogue( array( new expApiOperationCoreForTest(), $newer ) )->hash() );
        $fewer = new expApiOperationTestProvider();
        $fewer->operations = array_slice( $fewer->operations(), 0, 2 );
        $this->assertNotSame( $hash, self::catalogue( array( new expApiOperationCoreForTest(), $fewer ) )->hash() );
    }

    public function testAUserSeesWhatItsPoliciesAllowAndOnlyTheSchemasOfThat()
    {
        $catalogue = self::catalogue();
        $anonymous = new expApiOperationTestUser( array(), true );
        $public = array_keys( $catalogue->visibleTo( $anonymous, true )->operations() );
        $this->assertSame( array( 'fixture.fail', 'fixture.items.get', 'fixture.old', 'operations.get', 'operations.list' ), $public );
        $editor = array_keys( $catalogue->visibleTo( self::editor(), false )->operations() );
        $this->assertContains( 'fixture.items.create', $editor );
        $this->assertContains( 'fixture.secret', $editor );
        $this->assertNotContains( 'fixture.secret', array_keys( $catalogue->visibleTo( self::editor(), true )->operations() ), 'internal: never public' );
        $this->assertArrayNotHasKey( 'FixtureItemPage', $catalogue->visibleTo( $anonymous, true )->schemas(), 'only the schemas of visible operations' );
        $this->assertArrayHasKey( 'FixtureItem', $catalogue->visibleTo( $anonymous, true )->schemas() );
        $this->assertNotSame( $catalogue->visibleTo( $anonymous, true )->hash(), $catalogue->visibleTo( self::editor(), false )->hash() );
        $this->assertSame( array_keys( $catalogue->operations() ), array_keys( $catalogue->visibleTo( null )->operations() ), 'the console sees all' );
    }

    public function testACallChecksPolicyScopeAndInput()
    {
        $catalogue = self::catalogue();
        $anonymous = new expApiOperationTestUser( array(), true );
        $answer = $catalogue->run( 'fixture.items.get', array( 'id' => 3 ), self::call( $anonymous, true ) );
        $this->assertSame( 'Item 3', $answer['title'] );

        $codes = array();
        foreach ( array(
            array( 'fixture.nope', array(), self::call( $anonymous, true ) ),
            array( 'fixture.items.list', array(), self::call( $anonymous, true ) ),
            array( 'fixture.items.create', array( 'title' => 'x' ), self::call( new expApiOperationTestUser( array( 'content/read' => 'yes' ) ) ) ),
            array( 'fixture.items.create', array( 'title' => 'x' ), self::call( self::editor(), false, new expApiOperationTestKey( array( 'read' ) ) ) ),
            array( 'fixture.items.create', array( 'title' => '' ), self::call( self::editor() ) ),
            array( 'fixture.items.create', array( 'title' => 'x', 'other' => 1 ), self::call( self::editor() ) ),
            array( 'fixture.items.get', array( 'id' => 0 ), self::call( $anonymous, true ) ),
            array( 'fixture.items.get', array( 'id' => 404 ), self::call( $anonymous, true ) ),
            array( 'fixture.fail', array(), self::call( $anonymous, true ) ),
        ) as $case )
        {
            try
            {
                $catalogue->run( $case[0], $case[1], $case[2] );
                $codes[] = 'ok';
            }
            catch ( expApiProblem $problem )
            {
                $codes[] = $problem->status . ' ' . $problem->problemCode;
            }
        }
        $this->assertSame( array( '404 not_found', '401 unauthorized', '403 forbidden', '403 insufficient_scope', '422 invalid', '422 invalid',
                                  '422 invalid', '404 not_found', '500 internal' ), $codes );

        $created = $catalogue->run( 'fixture.items.create', array( 'title' => 'New' ),
                                    self::call( self::editor(), false, new expApiOperationTestKey( array( 'graphql:write' ) ) ) );
        $this->assertSame( 'New', $created['title'], 'graphql:write counts as edit' );
        try
        {
            $catalogue->run( 'fixture.items.create', array( 'title' => '' ), self::call( self::editor() ) );
        }
        catch ( expApiProblem $problem )
        {
            $document = $problem->document();
            $this->assertSame( 'urn:exponential:problem:invalid', $document['type'] );
            $this->assertNotEmpty( $document['errors'] );
        }
    }

    public function testQueryParametersAreTypedByTheInputSchema()
    {
        $operation = self::catalogue()->operation( 'fixture.items.list' );
        $this->assertSame( array( 'limit' => 5, 'states' => array( 'draft', 'published' ), 'withNotes' => true ),
                           expApiOperationCatalogue::coerceQuery( $operation, array( 'limit' => '5', 'states' => 'draft,published', 'withNotes' => 'true', 'x' => '1' ) ) );
        $this->assertSame( array( 'limit' => 'many' ), expApiOperationCatalogue::coerceQuery( $operation, array( 'limit' => 'many' ) ), 'left for the check to refuse' );
    }

    public function testTheRestRoutesMapEveryMethodOfAPath()
    {
        $routes = expApiOperationRestController::routes( self::catalogue() );
        $this->assertArrayHasKey( 'expApiOperation_fixture_items', $routes );
        $this->assertArrayHasKey( 'expApiOperation_fixture_items_id', $routes );
        $this->assertArrayHasKey( 'expApiOperation_operations', $routes );
        foreach ( $routes as $route )
            $this->assertInstanceOf( 'ezpRestVersionedRoute', $route );
        $this->assertSame( array(), expApiOperationRestController::routes( new expApiOperationCatalogue( array() ) ) );
    }

    public function testTheContractCheckAllowsRemovingADeprecatedOperationOnly()
    {
        $old = json_decode( json_encode( expContentApiOpenApi::contentApi()->withOperations( self::catalogue() )->document() ), true );
        $provider = new expApiOperationTestProvider();
        $provider->operations = array_values( array_filter( $provider->operations(), function ( $o ) {
            return !in_array( $o['id'], array( 'fixture.old', 'fixture.items.create' ), true );
        } ) );
        $new = json_decode( json_encode( expContentApiOpenApi::contentApi()->withOperations( self::catalogue( array( new expApiOperationCoreForTest(), $provider ) ) )->document() ), true );
        $result = expContentApiOpenApi::compare( $old, $new );
        $this->assertContains( 'POST /fixture/items removed', $result['breaking'] );
        $this->assertContains( 'GET /fixture/old removed after it was deprecated', $result['additive'] );
        $this->assertNotContains( 'path /fixture/old removed', $result['breaking'] );
    }

    /**
     * @return expGraphQLSchemaBuilder
     */
    protected function builder( expApiOperationCatalogue $catalogue )
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                $this->fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            $this->markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
        $extension = new expApiOperationGraphQLExtension( $catalogue, array( null, false ) );
        return new expGraphQLSchemaBuilder( new expGraphQLClassCatalogue( array() ), new expGraphQLNaming(), array( $extension ) );
    }

    public function testTheGraphQLFieldsHaveTheArgumentsAndAnswersOfTheOpenApiOperations()
    {
        $catalogue = self::catalogue();
        $builder = $this->builder( $catalogue );
        $schema = $builder->schema();
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        foreach ( $catalogue->operations() as $operation )
        {
            $root = $operation['kind'] === 'query' ? $schema->getQueryType() : $schema->getMutationType();
            if ( $root === null )
                continue; // mutations switched off in this siteaccess
            $field = $root->getField( $operation['name'] );
            $required = isset( $operation['input']['required'] ) ? $operation['input']['required'] : array();
            $args = array();
            foreach ( $field->args as $arg )
                $args[$arg->name] = $arg->getType() instanceof GraphQL\Type\Definition\NonNull;
            $expected = array();
            foreach ( array_keys( $operation['input']['properties'] ) as $name )
                $expected[$name] = in_array( $name, $required, true );
            $this->assertSame( $expected, $args, $operation['id'] . ': arguments and nullability' );
            $openapi = $document['paths'][$operation['path']][strtolower( $operation['method'] )];
            $this->assertSame( $operation['name'], $openapi['operationId'] );
            $this->assertSame( $operation['deprecated'] !== null, $field->isDeprecated(), $operation['id'] . ': deprecation' );
        }
        // the answer type: the component of the same name, its required fields non-null
        $item = $schema->getType( 'FixtureItem' );
        $schemas = $catalogue->schemas();
        foreach ( $schemas['FixtureItem']['properties'] as $name => $property )
        {
            $nonNull = $item->getField( $name )->getType() instanceof GraphQL\Type\Definition\NonNull;
            $this->assertSame( in_array( $name, $schemas['FixtureItem']['required'], true ) && $name !== 'note', $nonNull, "FixtureItem.$name" );
        }
        $this->assertInstanceOf( 'GraphQL\Type\Definition\EnumType', $schema->getType( 'FixtureItemState' ) );
        $this->assertSame( 'JSONValue', GraphQL\Type\Definition\Type::getNamedType( $item->getField( 'extra' )->getType() )->name );
        $sdl = $builder->sdl();
        $this->assertMatchesRegularExpression( '/fixtureItemsGet\(\s*id: Int!\s*"A language."\s*lang: String\s*\): FixtureItem!/', $sdl );
        $this->assertStringContainsString( 'fixtureItemsList(limit: Int = 10, states: [FixtureItemsListState!], withNotes: Boolean): FixtureItemPage!', $sdl );
        $this->assertStringContainsString( 'fixtureOld: String! @deprecated(reason: "Use fixture.items.get.")', $sdl );
        if ( $schema->getMutationType() !== null )
            $this->assertStringContainsString( 'fixtureItemsCreate(title: String!, meta: FixtureItemsCreateMetaInput): FixtureItem!', $sdl );
    }

    public function testAGraphQLCallGoesThroughTheSameChecks()
    {
        $this->builder( self::catalogue() );
        // resolve() reads the catalogue of the settings: none there by default
        try
        {
            expApiOperationGraphQLExtension::resolve( 'fixture.items.get', array( 'id' => 1 ), null );
            $this->fail( 'no operation without settings' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertSame( 'NOT_FOUND', $e->errorCode() );
        }
        // a query of the schema answers what the REST call answers, and refuses what it refuses
        $catalogue = self::catalogue();
        $schema = $this->builder( $catalogue )->schema();
        $anonymous = new expApiOperationTestUser( array(), true );
        $ctx = new expGraphQLContext( $anonymous, expGraphQLContext::AUTH_ANONYMOUS, new expGraphQLRepository( new expGraphQLClassCatalogue( array() ) ) );
        $result = GraphQL\GraphQL::executeQuery( $schema, '{ fixtureItemsGet(id: 3) { id title note state tags } }', null, $ctx )->toArray();
        $rest = $catalogue->run( 'fixture.items.get', array( 'id' => 3 ), self::call( $anonymous, true ) );
        unset( $rest['extra'] );
        $this->assertSame( array( 'data' => array( 'fixtureItemsGet' => $rest ) ), $result );
        $this->assertContains( 'fixture-3', $ctx->cacheTags() );
        $refused = GraphQL\GraphQL::executeQuery( $schema, '{ fixtureItemsGet(id: 0) { id } }', null, $ctx );
        $this->assertSame( 'VALIDATION', expGraphQLServer::codeOf( $refused->errors[0] ) );
        $listed = GraphQL\GraphQL::executeQuery( $schema, '{ fixtureItemsList { total } }', null, $ctx );
        $this->assertSame( 'FORBIDDEN', expGraphQLServer::codeOf( $listed->errors[0] ), 'content/read is not granted' );

        $problem = new expApiProblem( 422, 'x' );
        $this->assertSame( 'VALIDATION', $problem->graphqlCode() );
        $this->assertSame( 'FORBIDDEN', ( new expApiProblem( 403, 'x' ) )->graphqlCode() );
    }

    public function testAComponentKeepsItsGraphQLNameAndAHandlerSeesTheGraphQLRequest()
    {
        // a set taking over fields an extension defined before: the input type keeps its name, the answer may be null
        // (as a hand-written mutation was), the handler reads the GraphQL context and answers a code of its own
        $seen = new ArrayObject();
        $provider = new class extends expApiOperationTestProvider {
            public function set() { return 'legacy'; }
        };
        $provider->schemas = array(
            'LegacyChoice' => array( 'type' => 'object', 'x-graphql-name' => 'LegacyChoice', 'required' => array( 'listId' ),
                                     'properties' => array( 'listId' => array( 'type' => 'integer' ),
                                                            'formatIds' => array( 'type' => array( 'array', 'null' ), 'items' => array( 'type' => 'integer' ) ) ) ),
            'LegacyStatus' => array( 'type' => 'string', 'enum' => array( 'ACCEPTED', 'SUBSCRIBED' ), 'x-graphql-name' => 'LegacyStatus' ),
            'LegacyPayload' => array( 'type' => 'object', 'required' => array( 'status' ),
                                      'properties' => array( 'status' => array( '$ref' => '#/components/schemas/LegacyStatus' ) ) ),
        );
        $provider->operations = array(
            array( 'id' => 'legacy.join', 'kind' => 'mutation', 'http' => array( 'POST', '/join' ), 'summary' => 'Joins.', 'policy' => 'public',
                   'input' => array( 'type' => 'object', 'required' => array( 'choices' ),
                                     'properties' => array( 'choices' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/LegacyChoice' ) ),
                                                            'note' => array( 'type' => array( 'string', 'null' ) ) ) ),
                   'output' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/LegacyPayload' ), array( 'type' => 'null' ) ) ),
                   'handler' => function ( array $input, expApiOperationCall $call ) use ( $seen ) {
                       $seen['context'] = $call->context;
                       if ( $input['choices'][0]['listId'] === 0 )
                           throw new expApiProblem( 503, 'Switched off.', 'disabled', array(), 'DISABLED' );
                       return array( 'status' => 'ACCEPTED' );
                   } ),
        );
        $catalogue = self::catalogue( array( $provider ) );
        $this->assertSame( array(), $catalogue->errors() );
        $builder = $this->builder( $catalogue );
        $schema = $builder->schema();
        if ( $schema->getMutationType() === null )
            $this->markTestSkipped( 'mutations are switched off in this siteaccess' );
        $sdl = $builder->sdl();
        $this->assertStringContainsString( 'legacyJoin(choices: [LegacyChoice!]!, note: String): LegacyPayload', $sdl );
        $this->assertStringContainsString( 'input LegacyChoice {', $sdl );
        $this->assertStringNotContainsString( 'LegacyChoiceInput', $sdl );
        $this->assertStringContainsString( 'enum LegacyStatus {', $sdl );

        $ctx = new expGraphQLContext( new expApiOperationTestUser( array(), true ), expGraphQLContext::AUTH_ANONYMOUS,
                                      new expGraphQLRepository( new expGraphQLClassCatalogue( array() ) ) );
        $result = GraphQL\GraphQL::executeQuery( $schema, 'mutation { legacyJoin(choices: [{ listId: 3 }], note: null) { status } }', null, $ctx )->toArray();
        $this->assertSame( array( 'data' => array( 'legacyJoin' => array( 'status' => 'ACCEPTED' ) ) ), $result );
        $this->assertSame( $ctx, $seen['context'], 'the handler sees the GraphQL request' );
        $refused = GraphQL\GraphQL::executeQuery( $schema, 'mutation { legacyJoin(choices: [{ listId: 0 }]) { status } }', null, $ctx );
        $this->assertSame( 'DISABLED', expGraphQLServer::codeOf( $refused->errors[0] ) );
        $this->assertSame( array( 'legacyJoin' => null ), $refused->data, 'a nullable answer: the field is null, the request goes on' );
        $this->assertSame( 'INTERNAL', ( new expApiProblem( 503, 'x', null, array(), 'not a code' ) )->graphqlCode() );
        $this->assertNull( ( new expApiOperationCall( array(), new expApiOperationTestUser( array(), true ) ) )->context, 'REST and console calls have none' );

        // the name is checked like a component name
        $provider->schemas['LegacyChoice']['x-graphql-name'] = 'FixtureChoice';
        $this->assertStringContainsString( 'x-graphql-name of the schema LegacyChoice must be PascalCase and start with Legacy',
                                           implode( "\n", self::catalogue( array( $provider ) )->errors() ) );
        $provider->schemas['LegacyChoice']['x-graphql-name'] = 'LegacyPayload';
        $this->assertStringContainsString( 'the x-graphql-name LegacyPayload of the schema LegacyChoice is taken', implode( "\n", self::catalogue( array( $provider ) )->errors() ) );
    }

    public function testTheDefaultInstallHasNoOperations()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $this->assertTrue( $ini->hasSection( 'ApiOperationSettings' ) );
        $this->assertSame( array(), expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'every set is off by default' );
        $this->assertTrue( expApiOperationCatalogue::fromSettings()->isEmpty() );
        $this->assertSame( array(), expApiOperationRestController::routes() );
        $extension = new expApiOperationGraphQLExtension();
        $this->assertFalse( $extension->isAvailable(), 'the GraphQL schema and its hash stay as they were' );
        $this->assertContains( 'expApiOperationGraphQLExtension', (array)eZINI::instance( 'graphql.ini' )->variable( 'GraphQLSettings', 'SchemaExtensionList' ) );
        $routes = (array)$ini->variable( 'ApiKeySettings', 'RouteScopes' );
        $this->assertArrayHasKey( 'expApiOperationRestController_operation', $routes );
        // anonymous requests reach the route; the operation's policy decides (public operations answer without a key)
        $this->assertContains( 'expApiOperationRestController_operation', (array)$ini->variable( 'RouteSettings', 'OptionalAuthentication' ) );
    }
}

/** The kernel's set operations, reading the catalogue a test gives instead of the settings'. */
class expApiOperationCoreForTest extends expApiCoreOperations
{
}

?>
