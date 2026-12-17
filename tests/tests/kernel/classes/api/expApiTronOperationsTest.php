<?php
/**
 * The set tron (doc/eng-us/headless/tron-tools.md): valid descriptors, internal operations, tools filtered by the
 * requester's policies as tron filters tools/list, answers that fit their schemas, and hashes that a client can
 * recompute (the pinned hashes are pinned in @exponentialcms/ai-tools too).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiTronTestUser extends eZUser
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

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiTronOperationsTest extends PHPUnit\Framework\TestCase
{
    /**
     * @return array[] three tools as tron's registry gives them (the fixture of the ai-tools hash test too)
     */
    public static function fixture()
    {
        return array(
            array( 'name' => 'tron_whoami', 'title' => 'Who am I', 'description' => 'The user tron acts as.', 'program' => 'tron',
                   'inputSchema' => array( 'type' => 'object', 'properties' => new stdClass() ),
                   'outputSchema' => array( 'type' => 'object', 'properties' => array( 'login' => array( 'type' => 'string' ) ) ),
                   'write' => false, 'destructive' => false, 'idempotent' => true, 'limitedOk' => false, 'dryRun' => false,
                   'policy' => null ),
            array( 'name' => 'content_node_read', 'title' => 'Read a node', 'description' => 'One node with its fields: ä/ö.',
                   'program' => 'content',
                   'inputSchema' => array( 'type' => 'object', 'required' => array( 'nodeId' ),
                                           'properties' => array( 'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'outputSchema' => null,
                   'write' => false, 'destructive' => false, 'idempotent' => true, 'limitedOk' => true, 'dryRun' => false,
                   'policy' => array( 'module' => 'content', 'function' => 'read' ) ),
            array( 'name' => 'content_node_remove', 'title' => 'Remove a node', 'description' => 'Moves a node to the trash.',
                   'program' => 'content',
                   'inputSchema' => array( 'type' => 'object', 'required' => array( 'nodeId' ),
                                           'properties' => array( 'nodeId' => array( 'type' => 'integer' ) ) ),
                   'outputSchema' => array( 'type' => 'object', 'properties' => array( 'removed' => array( 'type' => 'boolean' ) ) ),
                   'write' => true, 'destructive' => true, 'idempotent' => false, 'limitedOk' => false, 'dryRun' => true,
                   'policy' => array( 'module' => 'content', 'function' => 'remove' ) ),
        );
    }

    protected function setUp(): void
    {
        expApiTronOperations::$source = array( __CLASS__, 'fixture' );
    }

    protected function tearDown(): void
    {
        expApiTronOperations::$source = null;
        expApiTronOperations::reset();
    }

    /**
     * @return expApiOperationCatalogue
     */
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiTronOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function check( expApiOperationCatalogue $catalogue, $id, $answer )
    {
        $operation = $catalogue->operation( $id );
        return expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'tron.' ) === 0; } ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'tron.catalogueHash', 'tron.tool', 'tron.tools' ), self::ids( $catalogue ) );
        $this->assertContains( 'expApiTronOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'tron', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'tronTools', $document['paths']['/tron/tools']['get']['operationId'] );
        $this->assertSame( 'tronTool', $document['paths']['/tron/tools/{name}']['get']['operationId'] );
        $this->assertSame( 'tronCatalogueHash', $document['paths']['/tron/hash']['get']['operationId'] );
    }

    public function testAvailableOnlyWhereTronIsInstalled()
    {
        $provider = new expApiTronOperations();
        $this->assertSame( class_exists( 'tronRegistry' ) && class_exists( 'tronTool' ) && class_exists( 'tronFactory' ) && class_exists( 'tronKernel' ),
                           $provider->isAvailable() );
    }

    public function testOnlyForTronUseAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $anonymous = new expApiTronTestUser( array( 'tron/use' => 'yes' ), true );
        $editor = new expApiTronTestUser( array( 'content/read' => 'yes' ) );
        $agent = new expApiTronTestUser( array( 'tron/use' => 'yes' ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $anonymous, true ) ), 'internal: never for a public request' );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $editor, false ) ), 'tron/use is needed' );
        $this->assertSame( array( 'tron.catalogueHash', 'tron.tool', 'tron.tools' ), self::ids( $catalogue->visibleTo( $agent, false ) ) );
    }

    public function testToolsAreFilteredAsTronFiltersToolsList()
    {
        $entries = expApiTronOperations::entries();
        $names = function ( $user ) use ( $entries ) {
            return array_column( expApiTronOperations::visible( $entries, $user ), 'name' );
        };
        $this->assertSame( array( 'tron_whoami' ), $names( new expApiTronTestUser( array( 'tron/use' => 'yes' ) ) ) );
        $this->assertSame( array( 'content_node_read', 'tron_whoami' ), $names( new expApiTronTestUser( array( 'content/read' => 'limited' ) ) ),
                           'limited is enough where the tool says limitedOk' );
        $this->assertSame( array( 'tron_whoami' ), $names( new expApiTronTestUser( array( 'content/remove' => 'limited' ) ) ),
                           'limited is not enough for a tool without limitedOk' );
        $this->assertSame( array( 'content_node_read', 'content_node_remove', 'tron_whoami' ),
                           $names( new expApiTronTestUser( array( 'content/read' => 'yes', 'content/remove' => 'yes' ) ) ) );
    }

    public function testAnswersFitTheirSchemas()
    {
        $catalogue = self::catalogue();
        $user = new expApiTronTestUser( array( 'tron/use' => 'yes', 'content/read' => 'yes', 'content/remove' => 'yes' ) );
        $call = new expApiOperationCall( array(), $user, null, false );
        $all = expApiTronOperations::tools( array(), $call );
        $this->assertSame( array(), self::check( $catalogue, 'tron.tools', $all ) );
        $this->assertSame( 3, $all['count'] );
        $this->assertSame( array( 'content', 'tron' ), $all['programs'] );
        $writes = expApiTronOperations::tools( array( 'write' => true ), $call );
        $this->assertSame( array( 'content_node_remove' ), array_column( $writes['tools'], 'name' ) );
        $this->assertNotSame( $all['hash'], $writes['hash'], 'the hash is of the tools listed' );
        $this->assertSame( array( 'tron_whoami' ), array_column( expApiTronOperations::tools( array( 'program' => 'tron' ), $call )['tools'], 'name' ) );
        $tool = expApiTronOperations::tool( array( 'name' => 'content_node_read' ), $call );
        $this->assertSame( array(), self::check( $catalogue, 'tron.tool', $tool ) );
        $this->assertNull( $tool['outputSchema'] );
        $hash = expApiTronOperations::catalogueHash( array(), $call );
        $this->assertSame( array(), self::check( $catalogue, 'tron.catalogueHash', $hash ) );
        $this->assertSame( array( 'hash' => $all['hash'], 'count' => 3 ), $hash );
        $this->assertContains( 'exp-tron-catalogue', $call->cacheTags() );
        $this->assertStringContainsString( '"properties":{}', json_encode( expApiTronOperations::tool( array( 'name' => 'tron_whoami' ), $call ) ),
                                           'an empty properties stays a JSON object' );
    }

    public function testAToolTheUserMayNotRunIsNotFound()
    {
        $call = new expApiOperationCall( array(), new expApiTronTestUser( array( 'tron/use' => 'yes' ) ), null, false );
        try
        {
            expApiTronOperations::tool( array( 'name' => 'content_node_remove' ), $call );
            $this->fail( 'a tool the user may not run is not found' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( 404, $problem->status );
        }
    }

    public function testHashesArePinnedAndRecomputable()
    {
        $entries = expApiTronOperations::entries();
        $this->assertSame( array( 'content_node_read', 'content_node_remove', 'tron_whoami' ), array_column( $entries, 'name' ), 'sorted by name' );
        // the same values are pinned in @exponentialcms/ai-tools (test/catalogue.test.ts): both sides compute them alike
        $this->assertSame( array( 'content_node_read' => 'e0197be71ef1b617', 'content_node_remove' => '64d0046cb68ff50b', 'tron_whoami' => '1d5c374d8bfe67fd' ),
                           array_combine( array_column( $entries, 'name' ), array_column( $entries, 'hash' ) ) );
        $this->assertSame( 'ded0be33c176df0c', expApiTronOperations::catalogue( $entries )['hash'] );

        // the order of keys and of tools does not matter; any change of a tool does
        $shuffled = array_reverse( array_map( function ( $entry ) { unset( $entry['hash'] ); return array_reverse( $entry, true ); }, $entries ) );
        $this->assertSame( array_column( $entries, 'hash', 'name' ), array_column( expApiTronOperations::withHashes( $shuffled ), 'hash', 'name' ) );
        $changed = self::fixture();
        $changed[1]['inputSchema']['properties']['nodeId']['minimum'] = 2;
        $again = expApiTronOperations::withHashes( $changed );
        $this->assertNotSame( $entries[0]['hash'], $again[0]['hash'] );
        $this->assertSame( $entries[1]['hash'], $again[1]['hash'] );

        $this->assertSame( '{"a":[{"b":1,"c":"/ä"}],"z":{}}', expApiTronOperations::canonicalJson( array( 'z' => new stdClass(), 'a' => array( array( 'c' => '/ä', 'b' => 1 ) ) ) ) );
        $export = expApiTronOperations::export( $entries );
        $this->assertSame( array( 'format', 'version', 'hash', 'count', 'programs', 'tools' ), array_keys( $export ) );
        $this->assertSame( 'exponential-tron-catalogue', $export['format'] );
    }

    public function testAnEntryIsMadeFromATronTool()
    {
        if ( !class_exists( 'tronTool' ) )
            $this->markTestSkipped( 'tron is not installed in this run' );
        $tool = tronTool::define( array( 'name' => 'demo_list', 'description' => 'Lists.', 'policy' => array( 'tron', 'use' ),
                                         'handler' => function () { return array(); } ) );
        $tool->program = 'demo';
        $entry = expApiTronOperations::entry( $tool );
        $this->assertSame( array( 'module' => 'tron', 'function' => 'use' ), $entry['policy'] );
        $this->assertSame( 'demo', $entry['program'] );
        $this->assertSame( '{}', json_encode( $entry['inputSchema']['properties'] ) );
    }
}

?>
