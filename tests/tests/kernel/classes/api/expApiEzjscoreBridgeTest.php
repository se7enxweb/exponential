<?php
/**
 * The services bridge without a database (doc/eng-us/headless/services-bridge.md): the inventory classifies fixture
 * ezjscore server functions (headless-useful, ui-only, unsafe, dead) and reads their arguments off their code; the
 * bridge exposes only allowlisted useful functions as typed operations, never the others and never a generic call;
 * a call keeps the expservices checks (writes need POST and a bearer request or a form token) and maps refusals to
 * problems; the typed answers of expApiEzjscoreSchemas are components of the contract.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/../../../../../extension/ezjscore/classes/ezjscserverfunctions.php';
require_once __DIR__ . '/../../../../../extension/expservices/classes/expservicebase.php';
require_once __DIR__ . '/../../../../../extension/ezjscore/classes/ezjscserverrouter.php';

/** ezjscore.ini of the fixture: groups() and group() as eZINI answers them. */
class expApiBridgeTestIni
{
    /** @var array group => settings */
    public $groups;

    public function __construct( array $groups )
    {
        $this->groups = $groups;
    }

    public function groups()
    {
        return $this->groups;
    }

    public function group( $name )
    {
        return $this->groups[$name];
    }
}

/** An expservices domain class of the fixture. */
class expApiBridgeTestServices extends expServiceBase
{
    public static $services = array(
        'get' => array( 'summary' => 'A thing', 'access' => array( 'content', 'read' ), 'write' => false,
                        'args' => array( 'node_id' => 'int', 'with_children' => 'bool' ), 'returns' => 'node' ),
        'list' => array( 'summary' => 'Things', 'access' => 'public', 'write' => false,
                         'args' => array( 'limit' => 'int', 'offset' => 'int', 'filter' => 'json', 'ids' => 'list' ), 'returns' => 'page' ),
        'rename' => array( 'summary' => 'Renames a thing. POST: name', 'access' => array( 'content', 'edit' ), 'write' => true,
                           'args' => array( 'node_id' => 'int' ), 'returns' => 'node' ),
        'wipe' => array( 'summary' => 'Wipes', 'access' => 'public', 'write' => true, 'args' => array(), 'returns' => 'count' ),
        'preview' => array( 'summary' => 'HTML preview', 'access' => 'user', 'write' => false, 'args' => array(), 'returns' => 'html' ),
        'export' => array( 'summary' => 'Writes a file', 'access' => 'user', 'write' => false, 'args' => array(), 'returns' => 'path' ),
        'gone' => array( 'summary' => 'Declared only', 'access' => 'user', 'write' => false, 'args' => array(), 'returns' => 'x' ),
    );

    public static function get( $args )
    {
        static::guard( __FUNCTION__ );
        $id = self::arg( $args, 0, 'int' );
        $children = self::arg( $args, 1, 'bool', false );
        if ( $id === 404 )
            throw new expServiceException( 'No node 404', 404 );
        return self::ok( array( 'node_id' => $id, 'children' => $children ) );
    }

    public static function list( $args )
    {
        static::guard( __FUNCTION__ );
        list( $limit, $offset ) = self::paging( $args, 0, 1 );
        $filter = self::arg( $args, 2, 'json', array() );
        return self::page( array( array( 'filter' => $filter, 'ids' => self::arg( $args, 3, 'list', array() ) ) ), 1, $offset, $limit );
    }

    public static function rename( $args )
    {
        return self::renameIt( $args, __FUNCTION__ );
    }

    protected static function renameIt( $args, $method )
    {
        static::guard( $method );
        $id = self::arg( $args, 0, 'int' );
        $name = self::post( 'name', 'string' );
        $note = self::post( 'note', 'string', '' );
        return self::ok( array( 'node_id' => $id, 'name' => $name, 'note' => $note ) );
    }

    public static function wipe( $args )
    {
        static::guard( __FUNCTION__ );
        return self::ok( array( 'count' => 0 ) );
    }

    public static function preview( $args )
    {
        $tpl = eZTemplate::factory();
        return self::ok( $tpl->fetch( 'design:preview.tpl' ) );
    }

    public static function export( $args )
    {
        file_put_contents( 'var/x', 'x' );
        return self::ok( 'var/x' );
    }
}

/** The same functions open to everybody, so a call needs no signed-in user (the checks of the call path are the point). */
class expApiBridgeTestCallServices extends expApiBridgeTestServices
{
    public static $services = array(
        'get' => array( 'summary' => 'A thing', 'access' => 'public', 'write' => false, 'args' => array( 'node_id' => 'int', 'with_children' => 'bool' ) ),
        'list' => array( 'summary' => 'Things', 'access' => 'public', 'write' => false, 'args' => array( 'limit' => 'int', 'offset' => 'int', 'filter' => 'json', 'ids' => 'list' ) ),
        'rename' => array( 'summary' => 'Renames a thing', 'access' => 'public', 'write' => true, 'args' => array( 'node_id' => 'int' ) ),
    );

    public static function auditWrite( $class, $method )
    {
    }
}

/** Other ezjscore functions of the fixture. */
class expApiBridgeTestFunctions extends ezjscServerFunctions
{
    // on one line: PHP 7.4 reads #[ as a comment up to the end of the line, so a longer attribute would not parse there
    #[expApiFunction( summary: 'The rating of a node.', input: array( 'type' => 'object', 'required' => array( 'nodeId' ), 'properties' => array( 'nodeId' => array( 'type' => 'integer' ) ) ), output: array( 'type' => 'object', 'required' => array( 'average' ), 'properties' => array( 'average' => array( 'type' => 'number' ) ) ) )]
    public static function rating( $args )
    {
        return array( 'average' => 4.5 + (int)$args[0] / 1000 );
    }

    /**
     * The count of a node.
     *
     * @api-summary The count of things.
     * @api-input {"type": "object", "properties": {"kind": {"type": "string"}}}
     * @api-output {"type": "object", "required": ["count"],
     *              "properties": {"count": {"type": "integer"}}}
     */
    public static function counted( $args )
    {
        return array( 'count' => 3 );
    }

    public static function undeclared( $args )
    {
        return array( 'x' => 1 );
    }

    public static function widget( $args )
    {
        return '<div class="widget">' . (int)$args[0] . '</div>';
    }

    public static function shell( $args )
    {
        return shell_exec( 'ls' );
    }

    public static function unguarded( $args )
    {
        $object = eZContentObject::fetch( (int)$args[0] );
        $object->setAttribute( 'name', 'x' );
        $object->store();
        return array( 'ok' => true );
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiEzjscoreBridgeTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        self::requireDatabase();
        // the services read the current user; make it once, before the tests (it may set up the session's handlers)
        eZUser::currentUser();
    }

    /** Skips without a database to read (the DB-less run of CI): the services read the current user from it. */
    private static function requireDatabase()
    {
        try
        {
            if ( eZDB::instance()->isConnected() )
                return;
            $reason = 'needs a database';
        }
        catch ( Throwable $e )
        {
            $reason = 'needs a database: ' . $e->getMessage();
        }
        self::markTestSkipped( $reason );
    }

    protected function tearDown(): void
    {
        expServiceBase::$postData = null;
        expServiceBase::$viaToken = false;
        expServiceBase::$trustRequest = null;
        unset( $_SERVER['REQUEST_METHOD'] );
    }

    /**
     * @return expApiEzjscoreInventory
     */
    protected static function inventory()
    {
        return new expApiEzjscoreInventory( new expApiBridgeTestIni( array(
            'ezjscServer' => array( 'FunctionList' => array( 'ezjsctest' ) ),
            'ezjscServer_exptest' => array( 'Class' => 'expApiBridgeTestServices' ),
            'ezjscServer_ezjsctest' => array( 'Class' => 'expApiBridgeTestFunctions', 'Functions' => array( 'ezjsctest' ) ),
            'ezjscServer_expdebug' => array( 'Class' => 'expApiBridgeTestServices' ),
            'ezjscServer_gonetest' => array( 'Class' => 'expApiBridgeNoSuchClass' ),
            'ezjscServer_tpltest' => array( 'Class' => 'expApiBridgeTestFunctions', 'TemplateFunction' => 'true' ),
        ) ) );
    }

    /**
     * @param string[] $allowlist
     * @return expApiEzjscoreBridge
     */
    protected static function bridge( array $allowlist )
    {
        return new expApiEzjscoreBridge( self::inventory(), $allowlist );
    }

    public function testTheInventoryClassifiesEveryFunctionWithAReason()
    {
        $inventory = self::inventory();
        $categories = array();
        foreach ( $inventory->scan() as $row )
            $categories[$row['section'] . '::' . $row['method']] = $row['category'];
        $this->assertSame( array(
            'expdebug::get' => 'unsafe', 'expdebug::list' => 'unsafe', 'expdebug::rename' => 'unsafe', 'expdebug::wipe' => 'unsafe',
            'expdebug::preview' => 'unsafe', 'expdebug::export' => 'unsafe', 'expdebug::gone' => 'dead',
            'exptest::get' => 'headless-useful', 'exptest::list' => 'headless-useful', 'exptest::rename' => 'headless-useful',
            'exptest::wipe' => 'unsafe', 'exptest::preview' => 'ui-only', 'exptest::export' => 'unsafe', 'exptest::gone' => 'dead',
            'ezjsctest::counted' => 'headless-useful', 'ezjsctest::rating' => 'headless-useful', 'ezjsctest::shell' => 'unsafe',
            'ezjsctest::undeclared' => 'headless-useful', 'ezjsctest::unguarded' => 'headless-useful', 'ezjsctest::widget' => 'ui-only',
            'gonetest::*' => 'dead', 'tpltest::*' => 'ui-only',
        ), $categories );
        $this->assertStringContainsString( 'a write open to anonymous users', implode( ';', $inventory->row( 'exptest', 'wipe' )['reasons'] ) );
        $this->assertStringContainsString( 'file_put_contents', implode( ';', $inventory->row( 'exptest', 'export' )['reasons'] ) );
        $this->assertStringContainsString( 'debug internals', implode( ';', $inventory->row( 'expdebug', 'get' )['reasons'] ) );
        $counts = $inventory->counts();
        $this->assertSame( array( 'headless-useful' => 7, 'ui-only' => 3, 'unsafe' => 9, 'dead' => 3 ), $counts['*'] );
    }

    public function testAWriteWithoutAGuardIsUnsafeUnlessEzjscorePoliciesProtectIt()
    {
        $inventory = new expApiEzjscoreInventory( new expApiBridgeTestIni( array(
            'ezjscServer_open' => array( 'Class' => 'expApiBridgeTestFunctions' ) ) ) );
        $row = $inventory->row( 'open', 'unguarded' );
        $this->assertSame( 'unsafe', $row['category'] );
        $this->assertStringContainsString( 'writes without a permission or form token check', implode( ';', $row['reasons'] ) );
    }

    public function testArgumentsAndPostFieldsAreReadOffTheCode()
    {
        $inventory = self::inventory();
        $get = $inventory->row( 'exptest', 'get' );
        $this->assertSame( array( 0 ), $get['required'], 'arg( $args, 0, int ) without a default is required' );
        $rename = $inventory->row( 'exptest', 'rename' );
        $this->assertSame( array( 0 ), $rename['required'], 'read through the helper renameIt()' );
        $this->assertSame( array( 'name' => array( 'string', true ), 'note' => array( 'string', false ) ), $rename['post'] );
        $rating = $inventory->row( 'ezjsctest', 'rating' );
        $this->assertSame( 'The rating of a node.', $rating['summary'] );
        $this->assertSame( array( 'nodeId' ), $rating['input']['required'] );
        $counted = $inventory->row( 'ezjsctest', 'counted' );
        $this->assertSame( 'The count of things.', $counted['summary'] );
        $this->assertSame( array( 'count' ), $counted['output']['required'] );
    }

    public function testOnlyAllowlistedUsefulFunctionsWithAKnownInputBecomeOperations()
    {
        $bridge = self::bridge( array( 'exptest::get', 'exptest::list', 'exptest::rename', 'exptest::wipe', 'exptest::preview',
                                       'ezjsctest::rating', 'ezjsctest::counted', 'ezjsctest::undeclared', 'ezjsctest::shell', 'nope::x', 'bad' ) );
        $ids = array_map( function ( $o ) { return $o['id']; }, $bridge->operations() );
        $this->assertSame( array( 'services.exptest.get', 'services.exptest.list', 'services.exptest.rename', 'services.ezjsctest.rating',
                                  'services.ezjsctest.counted' ), $ids );
        $skipped = implode( "\n", $bridge->skipped() );
        foreach ( array( 'exptest::wipe: unsafe', 'exptest::preview: ui-only', 'ezjsctest::undeclared: no declared input and output',
                         'ezjsctest::shell: unsafe', 'nope::x: there is no such', 'bad: not <section>::<method>' ) as $reason )
            $this->assertStringContainsString( $reason, $skipped );

        $this->assertFalse( self::bridge( array() )->isAvailable(), 'nothing without an allowlist' );
        $this->assertSame( array(), self::bridge( array() )->operations() );
    }

    public function testAFunctionAFeatureSetReplacesIsDeprecatedNotRemoved()
    {
        $bridge = new expApiEzjscoreBridge( self::inventory(), array( 'exptest::get', 'exptest::list' ), array( 'exptest::get' => 'things.get' ) );
        $operations = array();
        foreach ( $bridge->operations() as $operation )
            $operations[$operation['id']] = $operation;
        $this->assertSame( array( 'services.exptest.get', 'services.exptest.list' ), array_keys( $operations ), 'still served' );
        $this->assertSame( 'Use the operation things.get instead.', $operations['services.exptest.get']['deprecated'] );
        $this->assertArrayNotHasKey( 'deprecated', $operations['services.exptest.list'] );
        $catalogue = new expApiOperationCatalogue( array( new expApiCoreOperations(), $bridge ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $all = $catalogue->operations();
        $this->assertSame( 'Use the operation things.get instead.', $all['services.exptest.get']['deprecated'] );
    }

    public function testTheShippedSupersededFunctionsAreAllowlisted()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $allowlist = (array)$ini->variable( 'EzjscoreBridgeSettings', 'ExposedFunctionList' );
        $superseded = ( new expApiEzjscoreBridge( self::inventory(), array() ) )->superseded();
        $this->assertNotEmpty( $superseded );
        foreach ( $superseded as $function => $operation )
        {
            $this->assertContains( $function, $allowlist, "$function is deprecated, so it is still served" );
            $this->assertMatchesRegularExpression( '/^[a-z0-9]+(\.[a-zA-Z0-9]+)+$/', $operation, "$function names an operation id" );
        }
    }

    public function testTheDescriptorsAreTypedFromTheDeclarations()
    {
        $bridge = self::bridge( array( 'exptest::get', 'exptest::list', 'exptest::rename', 'ezjsctest::rating' ) );
        $catalogue = new expApiOperationCatalogue( array( $bridge ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $get = $catalogue->operation( 'services.exptest.get' );
        $this->assertSame( array( 'GET', '/services/exptest/get', 'query', 'read' ), array( $get['method'], $get['path'], $get['kind'], $get['scope'] ) );
        $this->assertSame( array( 'nodeId' => array( 'type' => 'integer' ), 'withChildren' => array( 'type' => 'boolean' ) ), $get['input']['properties'] );
        $this->assertSame( array( 'nodeId' ), $get['input']['required'] );
        $this->assertSame( array( 'content', 'read' ), $get['policy'] );
        $this->assertSame( 'servicesExptestGet', $get['name'] );

        $list = $catalogue->operation( 'services.exptest.list' );
        $this->assertSame( 'public', $list['policy'] );
        $this->assertSame( array( 'type' => 'string', 'description' => 'JSON text.' ), $list['input']['properties']['filter'] );
        $this->assertSame( 'array', $list['input']['properties']['ids']['type'] );

        $rename = $catalogue->operation( 'services.exptest.rename' );
        $this->assertSame( array( 'POST', 'mutation', 'edit' ), array( $rename['method'], $rename['kind'], $rename['scope'] ) );
        $this->assertSame( array( 'nodeId', 'name', 'note' ), array_keys( $rename['input']['properties'] ) );
        $this->assertSame( array( 'nodeId', 'name' ), $rename['input']['required'] );

        $rating = $catalogue->operation( 'services.ezjsctest.rating' );
        $this->assertSame( array( 'ezjscore', 'call' ), $rating['policy'], 'Functions[] of the block: ezjscore/call' );
        $this->assertIsCallable( $rating['access'] );
        $this->assertSame( array( 'average' ), $rating['output']['required'] );

        // the document is valid enough to merge, and names the envelope meta
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertArrayHasKey( '/services/exptest/get', $document['paths'] );
        $this->assertArrayHasKey( 'ServicesMeta', $document['components']['schemas'] );
    }

    public function testACallKeepsTheChecksOfTheServicesAndMapsRefusals()
    {
        $editor = new expApiOperationTestUserForBridge( array( 'content/read' => 'yes', 'content/edit' => 'yes' ) );
        $call = new expApiOperationCall( array(), $editor );
        try
        {
            $answer = expApiEzjscoreBridge::callService( 'expApiBridgeTestCallServices', 'get', array( 5, 'true' ), array(), $call );
            $this->assertSame( array( 'node_id' => 5, 'children' => true ), $answer['data'] );
            $this->assertInstanceOf( 'stdClass', $answer['meta'], 'an empty meta is a JSON object' );

            $page = expApiEzjscoreBridge::callService( 'expApiBridgeTestCallServices', 'list', array( 10, 0, '{"a":1}', array( 'x', 'y' ) ), array(), $call );
            $this->assertSame( array( 'a' => 1 ), $page['data'][0]['filter'] );
            $this->assertSame( 1, $page['meta']['total'] );

            try
            {
                expApiEzjscoreBridge::callService( 'expApiBridgeTestCallServices', 'get', array( 404 ), array(), $call );
                $this->fail( 'a 404 of the service' );
            }
            catch ( expApiProblem $problem )
            {
                $this->assertSame( array( 404, 'not_found' ), array( $problem->status, $problem->problemCode ) );
            }

            // a write: POST, and a bearer request or the form token of the session
            $_SERVER['REQUEST_METHOD'] = 'GET';
            try
            {
                expApiEzjscoreBridge::callService( 'expApiBridgeTestCallServices', 'rename', array( 5 ), array( 'name' => 'New' ), $call );
                $this->fail( 'a change sent with GET' );
            }
            catch ( expApiProblem $problem )
            {
                $this->assertSame( array( 403, 'Changes are sent with POST' ), array( $problem->status, $problem->getMessage() ) );
            }
            $_SERVER['REQUEST_METHOD'] = 'POST';
            if ( expServiceBase::formToken() !== null )
            {
                try
                {
                    expApiEzjscoreBridge::callService( 'expApiBridgeTestCallServices', 'rename', array( 5 ), array( 'name' => 'New' ), $call );
                    $this->fail( 'no form token, no bearer' );
                }
                catch ( expApiProblem $problem )
                {
                    $this->assertSame( 403, $problem->status );
                }
            }
            $call->bearer = true;
            $renamed = expApiEzjscoreBridge::callService( 'expApiBridgeTestCallServices', 'rename', array( 5 ), array( 'name' => 'New' ), $call );
            $this->assertSame( array( 'node_id' => 5, 'name' => 'New', 'note' => '' ), $renamed['data'] );
            $this->assertNull( expServiceBase::$postData, 'the POST fields of the call are put back' );
            $this->assertFalse( expServiceBase::$viaToken );
        }
        finally
        {
        }
    }

    public function testAFunctionNotInEzjscoreIniIsNotThere()
    {
        $bridge = self::bridge( array( 'exptest::get' ) );
        $row = self::inventory()->row( 'exptest', 'get' );
        $anonymous = new expApiOperationTestUserForBridge( array(), true );
        try
        {
            $bridge->call( $row, array( 'nodeId' => array( 'arg', 0 ) ), array( 'nodeId' => 1 ), new expApiOperationCall( array(), $anonymous ) );
            $this->fail( 'the router knows no [ezjscServer_exptest]' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( 404, $problem->status );
        }
    }

    public function testTheTypedAnswersAreComponentsOfTheContract()
    {
        $components = expApiEzjscoreSchemas::components();
        foreach ( $components as $name => $schema )
        {
            $this->assertStringStartsWith( 'Services', $name );
            foreach ( expApiOperation::references( $schema ) as $ref )
                $this->assertArrayHasKey( $ref, $components, "$name names $ref" );
        }
        foreach ( array_keys( expApiEzjscoreSchemas::OUTPUTS ) as $function )
        {
            list( $section, $method ) = explode( '::', $function );
            $class = array( 'expnode' => 'expNodeServices', 'expsearch' => 'expSearchServices' )[$section];
            $file = array( 'expnode' => 'content/expnodeservices.php', 'expsearch' => 'content/expsearchservices.php' )[$section];
            $source = file_get_contents( __DIR__ . '/../../../../../extension/expservices/classes/' . $file );
            $this->assertMatchesRegularExpression( "/'$method' => array\\( 'summary'/", $source, "$class declares $method" );
            $this->assertNotNull( expApiEzjscoreSchemas::output( $section, $method ) );
        }
        $this->assertNull( expApiEzjscoreSchemas::output( 'expnode', 'nope' ) );
    }

    public function testTheShippedAllowlistNamesOnlyFunctionsOfShippedSections()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $this->assertContains( 'expApiEzjscoreBridge', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertSame( array(), expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'the set services is off by default' );
        $list = (array)$ini->variable( 'EzjscoreBridgeSettings', 'ExposedFunctionList' );
        $this->assertNotEmpty( $list );
        foreach ( $list as $entry )
            $this->assertMatchesRegularExpression( '/^[a-z][a-z0-9_]*::[a-zA-Z][a-zA-Z0-9_]*$/', $entry );
        // no generic call: no operation takes a function name
        foreach ( self::bridge( array( 'exptest::get', 'exptest::list' ) )->operations() as $operation )
            $this->assertArrayNotHasKey( 'function', $operation['input']['properties'] );
    }

    /** Functions that answer content field values or other users' data: never in the shipped list */
    const NEVER_SHIPPED = array( 'expattribute::get', 'expattribute::value', 'expattribute::string', 'expattribute::history', 'expattribute::languages',
                                 'expnode::dataMap', 'expobject::dataMap', 'expversion::dataMap', 'expversion::compare', 'exptranslation::content',
                                 'expproduct::view', 'expinfocollection::view', 'expsearch::byAttribute', 'expuser::fetch', 'expuser::byEmail',
                                 'expuser::search', 'expuser::listAll', 'expuser::profile', 'expuser::exists', 'expusergroup::members',
                                 'exporder::account', 'exporder::customers', 'expnotification::subscribers', 'expnewsletter::users',
                                 'exppreferences::getOf', 'expbasket::adminView', 'expwishlist::adminView' );

    public function testTheShippedAllowlistAnswersNoFieldValuesAndNoOtherUsersData()
    {
        $list = (array)eZINI::instance( 'rest.ini' )->variable( 'EzjscoreBridgeSettings', 'ExposedFunctionList' );
        foreach ( self::NEVER_SHIPPED as $entry )
            $this->assertNotContains( $entry, $list, "$entry answers field values or other users' data" );
        foreach ( $list as $entry )
            $this->assertDoesNotMatchRegularExpression( '/^(?!expclass::).*::(dataMap|attribute|profile|byEmail|byLogin|subscribers|members|customers)$/', $entry, $entry );
    }
}

/** A user whose policies a test sets (like expApiOperationTestUser, without depending on that test file). */
class expApiOperationTestUserForBridge extends eZUser
{
    public $grants;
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

?>
