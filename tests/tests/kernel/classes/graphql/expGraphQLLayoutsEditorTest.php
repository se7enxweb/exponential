<?php
/**
 * The layout editor of the GraphQL API without a database (doc/eng-us/features/6.0/graphql.md, "Layouts"): the
 * draft of a layout (layoutDraft, createLayoutDraft), a block changed by its id or its uuid (updateLayoutBlock), a
 * block a linked zone shows refused, publishLayout and discardLayoutDraft, the policy explayouts_ui_api/edit and the
 * rules of every mutation, the audit and the response cache, the end of a zone's link chain (sourceLayoutId,
 * sourceZone), the purge tags lay<id> of a layout answer, layout(id: null) refused, layout preview tokens and
 * layoutPreview, and the event kind layout.publish with its purge tag.
 *
 * A source of fixture layouts (a published layout 9, its draft 90, a shared layout 2) stands in for explayouts; what
 * explayouts and explayouts_core do with a database is tested by expGraphQLLayoutsEditorSqliteTest.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expGraphQLLayoutsExtensionTest.php';
require_once __DIR__ . '/expGraphQLMutationsTest.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLTestLayoutsEditorSource extends expGraphQLTestLayoutsSource
{
    /** @var bool the user may change layouts */
    public $editor = true;

    /** @var bool the layout home has a draft (90) */
    public $hasDraft = false;

    /** @var array[] the changes asked for: method and arguments */
    public $changes = array();

    protected static function uuidBlock( $id, $zoneId, $layoutId, $definition, $status )
    {
        return array( 'id' => $id, 'uuid' => 'u-' . ( $id >= 100 && $id < 500 ? $id - 100 : $id ), 'zoneId' => $zoneId, 'layoutId' => $layoutId,
                      'parentId' => 0, 'position' => $id % 100, 'definition' => $definition, 'viewType' => $definition, 'itemViewType' => 'line',
                      'name' => '', 'placeholder' => '', 'status' => $status );
    }

    public function canWrite() { return true; }
    public function mayEdit( $user ) { return $this->editor; }
    public function userExists( $userId ) { return true; }
    public function exists( $id ) { return in_array( (int)$id, array( 9, 90 ), true ); }

    public function draft( $id = null, $identifier = null )
    {
        if ( !$this->hasDraft || ( $id !== null && !$this->exists( $id ) ) || ( $id === null && $identifier !== 'home' ) )
            return null;
        return array( 'id' => 90, 'identifier' => 'home', 'name' => 'Home', 'type' => 'layout_2', 'shared' => false, 'modified' => 1767229200,
                      'status' => self::DRAFT, 'publishedId' => 9 );
    }

    public function draftOrPublishedById( $id )
    {
        return $this->exists( $id ) ? ( $this->hasDraft ? $this->draft( $id ) : $this->layoutById( 9 ) ) : null;
    }

    public function draftOrPublished( $identifier )
    {
        return $identifier === 'home' ? $this->draftOrPublishedById( 9 ) : null;
    }

    public function zones( $layoutId, $status = self::PUBLISHED )
    {
        $zones = parent::zones( $layoutId, $status );
        foreach ( $zones as $i => $zone )
        {
            $zones[$i]['layoutId'] = (int)$layoutId;
            $zones[$i]['status'] = (int)$status;
            $zones[$i]['sourceLayoutId'] = $zone['identifier'] === 'header' ? 2 : (int)$layoutId;
            $zones[$i]['sourceZone'] = $zone['identifier'];
            $zones[$i]['sourceStatus'] = $zone['identifier'] === 'header' ? self::PUBLISHED : (int)$status;
            if ( $zone['identifier'] === 'main' && (int)$status === self::DRAFT )
                $zones[$i]['sourceZoneId'] = $zones[$i]['id'] = 102;
        }
        return $zones;
    }

    public function blocks( $zoneId, $status = self::PUBLISHED )
    {
        if ( $zoneId === 102 )
            return array( self::uuidBlock( 120, 102, 90, 'list', self::DRAFT ), self::uuidBlock( 121, 102, 90, 'title', self::DRAFT ) );
        if ( $zoneId === 50 )
            return array( self::uuidBlock( 500, 50, 2, 'menu', self::PUBLISHED ) );
        return parent::blocks( $zoneId, $status );
    }

    public function collectionsOf( array $blockIds, $pageNodeId = null )
    {
        $answer = parent::collectionsOf( $blockIds, $pageNodeId );
        if ( array_key_exists( 120, $answer ) )
            $answer[120] = array( 'type' => 'manual', 'offset' => 0, 'limit' => 0, 'nodeIds' => array( 11, 12 ), 'total' => 2 );
        return $answer;
    }

    public function createDraft( $id = null, $identifier = null )
    {
        if ( ( $id !== null && !$this->exists( $id ) ) || ( $id === null && $identifier !== 'home' ) )
            return null;
        $this->changes[] = array( 'createDraft', array( $id, $identifier ) );
        $created = !$this->hasDraft;
        $this->hasDraft = true;
        return array( 'layout' => $this->draft( 90 ), 'created' => $created );
    }

    public function publishDraft( $id )
    {
        $this->changes[] = array( 'publishDraft', array( $id ) );
        $this->hasDraft = false;
        return array( 'modified' => 1767232800 ) + $this->layoutById( 9 );
    }

    public function discardDraft( $id )
    {
        $this->changes[] = array( 'discardDraft', array( $id ) );
        $this->hasDraft = false;
        return $this->layoutById( 9 );
    }

    public function draftBlock( array $draft, $blockId, $uuid )
    {
        $byUuid = array( 'u-20' => 120, 'u-21' => 121, 'u-500' => 500 );
        $byId = array( 20 => 120, 21 => 121, 120 => 120, 121 => 121, 500 => 500 );
        $id = $uuid !== null ? ( isset( $byUuid[$uuid] ) ? $byUuid[$uuid] : 0 ) : ( isset( $byId[(int)$blockId] ) ? $byId[(int)$blockId] : 0 );
        if ( !$id )
            return null;
        $block = $id === 500 ? self::uuidBlock( 500, 50, 2, 'menu', self::PUBLISHED ) : self::uuidBlock( $id, 102, 90, $id === 120 ? 'list' : 'title', self::DRAFT );
        return array( 'block' => $block, 'owner' => $id === 500 ? 'linked' : 'own' );
    }

    public function definition( $definition )
    {
        return $definition === 'title' ? array( 'viewTypes' => array( 'title', 'title_large' ), 'itemViewTypes' => array() ) : null;
    }

    public function updateBlock( $blockId, array $change )
    {
        $this->changes[] = array( 'updateBlock', array( $blockId, $change ) );
        $block = self::uuidBlock( (int)$blockId, 102, 90, 'title', self::DRAFT );
        if ( isset( $change['viewType'] ) )
            $block['viewType'] = $change['viewType'];
        return $block;
    }

    public function previewItem( expGraphQLContent $item, $version, $language )
    {
        return new expGraphQLTestContent( array( 'id' => $item->id(), 'class' => 'article', 'name' => $item->name() . ' (version ' . $version . ')',
                                                 'location' => $item->location(), 'fields' => array() ) );
    }
}

class expGraphQLLayoutsEditorTest extends PHPUnit\Framework\TestCase
{
    /** @var array[] the audit records of a test: action, name, data */
    protected $audit = array();

    /** @var int how often the response cache was expired */
    protected $expired = 0;

    /** @var string|null MutationsEnabled before the test */
    protected $mutations = null;

    /** @var string|null LayoutEditor before the test */
    protected $editor = null;

    public static function setUpBeforeClass(): void
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                self::fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            self::markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
    }

    protected function setUp(): void
    {
        $this->mutations = expGraphQL::setting( 'MutationsEnabled' );
        expGraphQL::ini()->setVariable( 'GraphQLSettings', 'MutationsEnabled', 'enabled' );
        $this->editor = expGraphQL::setting( 'LayoutEditor' );
        expGraphQL::ini()->setVariable( 'GraphQLSettings', 'LayoutEditor', 'enabled' );
        expGraphQLLayoutsExtension::resetPublished();
    }

    protected function tearDown(): void
    {
        expGraphQL::ini()->setVariable( 'GraphQLSettings', 'MutationsEnabled', $this->mutations === null ? 'enabled' : $this->mutations );
        expGraphQL::ini()->setVariable( 'GraphQLSettings', 'LayoutEditor', $this->editor === null ? 'disabled' : $this->editor );
    }

    /**
     * @param expGraphQLTestLayoutsEditorSource $source
     * @param string $mode
     * @return array the builder and the context of a request (POST)
     */
    protected function request( expGraphQLTestLayoutsEditorSource $source, $mode = expGraphQLContext::AUTH_TOKEN )
    {
        $catalogue = expGraphQLClassCatalogue::filtered( array( array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'description' => '', 'attributes' => array() ) ), array() );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ), array( new expGraphQLLayoutsExtension( $source ) ) );
        $repository = new expGraphQLTestRepository( $catalogue, array() );
        foreach ( array( 11 => 'One', 12 => 'Two' ) as $node => $name )
            $repository->byNode[$node] = new expGraphQLTestContent( array( 'id' => $node, 'class' => 'article', 'name' => $name,
                'location' => new expGraphQLTestLocation( array( 'id' => $node, 'parentId' => 2, 'contentId' => $node, 'depth' => 2,
                                                                 'pathString' => "/1/2/$node/", 'urlAlias' => strtolower( $name ) ) ),
                'fields' => array() ) );
        $user = $mode === expGraphQLContext::AUTH_ANONYMOUS ? null : new eZUser( array( 'contentobject_id' => 14, 'login' => 'admin' ) );
        $context = new expGraphQLContext( $user, $mode, $repository );
        $context->httpMethod = 'POST';
        $context->writer = new expGraphQLMutationsTestWriter( $repository, $catalogue, null );
        $test = $this;
        $context->auditor = function ( $action, $name, array $data, $id ) use ( $test ) {
            $test->recordAudit( $action, $name, $data );
            return $action === 'begin' ? 'audit-' . count( $test->auditRecords() ) : null;
        };
        $context->cacheExpirer = function () use ( $test ) { $test->recordExpiry(); };
        $context->previewTokens = new expGraphQLPreviewToken( 'test secret' );
        return array( $builder, $context );
    }

    public function recordAudit( $action, $name, array $data )
    {
        $this->audit[] = array( $action, $name, $data );
    }

    public function auditRecords()
    {
        return $this->audit;
    }

    public function recordExpiry()
    {
        $this->expired++;
    }

    protected function run_( $query, expGraphQLTestLayoutsEditorSource $source, $mode = expGraphQLContext::AUTH_TOKEN, &$context = null )
    {
        list( $builder, $context ) = $this->request( $source, $mode );
        return ( new expGraphQLServer( $builder ) )->execute( $query, null, null, $context );
    }

    public function testTheSchemaOfTheEditor()
    {
        list( $builder ) = $this->request( new expGraphQLTestLayoutsEditorSource() );
        // the signatures without their descriptions, on one line
        $sdl = preg_replace( '/\s+/', ' ', preg_replace( '/"(?:[^"\\\\]|\\\\.)*"/', ' ', $builder->sdl() ) );
        $sdl = str_replace( array( ', ', '( ', ' )' ), array( ' ', '(', ')' ), $sdl );
        foreach ( array( 'layoutDraft(id: Int identifier: String): LayoutDraft', 'layoutPreview(token: String! language: String): Layout',
                         'createLayoutDraft(id: Int identifier: String): LayoutDraftPayload', 'publishLayout(id: Int!): LayoutDraftPayload',
                         'discardLayoutDraft(id: Int!): LayoutDraftPayload', 'uuid: String!', 'sourceLayoutId: Int', 'sourceZone: String',
                         'publishedId: Int', 'input LayoutBlockParameterInput', 'input PreviewVersionInput', 'type LayoutPreviewToken',
                         'createLayoutPreviewToken(layoutId: Int! contents: [PreviewVersionInput!] ttl: Int): LayoutPreviewToken',
                         'updateLayoutBlock(layoutId: Int! blockId: Int uuid: String parameters: [LayoutBlockParameterInput!] viewType: String itemViewType: String name: String): LayoutBlockPayload' ) as $part )
            $this->assertStringContainsString( $part, $sdl );
        foreach ( array( 'LayoutDraft', 'LayoutDraftPayload', 'LayoutBlockPayload', 'LayoutBlockParameterInput', 'LayoutPreviewToken', 'PreviewVersion', 'PreviewVersionInput' ) as $type )
            $this->assertContains( $type, expGraphQLNaming::RESERVED_TYPES, 'a content class never takes the name ' . $type );
    }

    public function testTheLayoutEditorIsOffByDefault()
    {
        $this->assertMatchesRegularExpression( '/^LayoutEditor=disabled$/m', file_get_contents( dirname( __DIR__, 5 ) . '/settings/graphql.ini' ) );
        expGraphQL::ini()->setVariable( 'GraphQLSettings', 'LayoutEditor', 'disabled' );
        $source = new expGraphQLTestLayoutsEditorSource();
        $source->hasDraft = true;
        $extension = new expGraphQLLayoutsExtension( $source );
        list( $builder ) = $this->request( $source );
        $sdl = $builder->sdl();
        foreach ( array( 'layoutDraft', 'layoutPreview', 'createLayoutDraft', 'updateLayoutBlock', 'publishLayout', 'discardLayoutDraft',
                         'createLayoutPreviewToken', 'LayoutDraft', 'LayoutPreviewToken' ) as $absent )
            $this->assertStringNotContainsString( $absent, $sdl );
        foreach ( array( 'uuid: String!', 'sourceLayoutId: Int', 'sourceZone: String' ) as $kept )
            $this->assertStringContainsString( $kept, $sdl, 'the fields that only read are there either way' );
        $this->assertSame( array(), $extension->eventKinds(), 'no event kind layout.publish' );
        $this->assertSame( 'explayouts/2', $extension->name() );
        $off = $builder->schemaHash();
        foreach ( array( '{ layoutDraft(id: 9) { id } }', 'mutation { createLayoutDraft(id: 9) { status } }' ) as $query )
            $this->assertSame( 'VALIDATION', $this->run_( $query, $source )['errors'][0]['extensions']['code'], $query );
        $this->assertSame( array(), $source->changes );

        expGraphQL::ini()->setVariable( 'GraphQLSettings', 'LayoutEditor', 'enabled' );
        $this->assertSame( 'explayouts/2+editor', $extension->name() );
        $this->assertNotSame( $off, $this->request( $source )[0]->schemaHash(), 'the schema hash changes with it' );
    }

    public function testNoMutationsWithoutExplayoutsCore()
    {
        $source = new class extends expGraphQLTestLayoutsEditorSource { public function canWrite() { return false; } };
        list( $builder ) = $this->request( $source );
        $this->assertStringNotContainsString( 'createLayoutDraft', $builder->sdl() );
        $this->assertStringContainsString( 'layoutDraft(', $builder->sdl(), 'the queries stay' );
    }

    public function testAnExplicitNullIsNoArgument()
    {
        $source = new expGraphQLTestLayoutsEditorSource();
        foreach ( array( '{ layout(id: null) { id } }', '{ layout(urlAlias: null) { id } }', '{ layout(id: null, identifier: "home") { id } }' ) as $query )
            $this->assertSame( 'BAD_USER_INPUT', $this->run_( $query, $source )['errors'][0]['extensions']['code'], $query );
        $this->assertSame( array(), $source->paths, 'never the front page' );
        $this->assertSame( 'BAD_USER_INPUT', $this->run_( '{ layoutDraft(identifier: null) { id } }', $source )['errors'][0]['extensions']['code'] );
    }

    public function testTheEndOfTheLinkChainAndTheUuids()
    {
        $source = new expGraphQLTestLayoutsEditorSource();
        $answer = $this->run_( '{ layout(id: 9) { zones { identifier linkedLayoutId sourceLayoutId sourceZone blocks { id uuid } } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 'identifier' => 'header', 'linkedLayoutId' => 2, 'sourceLayoutId' => 2, 'sourceZone' => 'header',
                                  'blocks' => array( array( 'id' => 500, 'uuid' => 'u-500' ) ) ), $answer['data']['layout']['zones'][0] );
        $this->assertSame( array( 'identifier' => 'main', 'linkedLayoutId' => null, 'sourceLayoutId' => 9, 'sourceZone' => 'main' ),
                           array_diff_key( $answer['data']['layout']['zones'][1], array( 'blocks' => 1 ) ), 'a zone of its own: its own layout' );
        $this->assertSame( array( 'id' => 20, 'uuid' => 'block-20' ), $answer['data']['layout']['zones'][1]['blocks'][0],
                           'a block stored before the uuids (explayouts 1.4.58) answers a stand-in' );
    }

    public function testTheAnswerOfALayoutNamesItsPurgeTags()
    {
        $source = new expGraphQLTestLayoutsEditorSource();
        $answer = $this->run_( '{ layout(id: 9) { zones { blocks { id } } } }', $source, expGraphQLContext::AUTH_TOKEN, $context );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $tags = $context->cacheTags();
        $this->assertContains( 'lay9', $tags, 'the layout' );
        $this->assertContains( 'lay2', $tags, 'the shared layout a linked zone shows' );
        $this->run_( '{ node(id: 11) { location { layout { id } } } }', $source, expGraphQLContext::AUTH_TOKEN, $context );
        $this->assertContains( 'lay9', $context->cacheTags(), 'Location.layout too' );
    }

    public function testTheDraftIsForEditorsOnly()
    {
        $source = new expGraphQLTestLayoutsEditorSource();
        $source->hasDraft = true;
        $source->editor = false;
        $this->assertSame( 'FORBIDDEN', $this->run_( '{ layoutDraft(identifier: "home") { id } }', $source )['errors'][0]['extensions']['code'] );
        $source->editor = true;
        $answer = $this->run_( '{ layoutDraft(identifier: "home") { id publishedId zone(identifier: "main") { blocks { id uuid } } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 'id' => 90, 'publishedId' => 9, 'zone' => array( 'blocks' => array( array( 'id' => 120, 'uuid' => 'u-20' ), array( 'id' => 121, 'uuid' => 'u-21' ) ) ) ),
                           $answer['data']['layoutDraft'], 'the draft\'s blocks carry the uuids of the published ones' );
        $source->hasDraft = false;
        $this->assertNull( $this->run_( '{ layoutDraft(id: 9) { id } }', $source )['data']['layoutDraft'] );
    }

    public function testCreateChangePublishAndDiscard()
    {
        $source = new expGraphQLTestLayoutsEditorSource();
        $answer = $this->run_( 'mutation { createLayoutDraft(identifier: "home") { status layoutId publishedId layout { id publishedId } published { id } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 'status' => 'DRAFT', 'layoutId' => 90, 'publishedId' => 9, 'layout' => array( 'id' => 90, 'publishedId' => 9 ), 'published' => null ),
                           $answer['data']['createLayoutDraft'] );
        $this->assertSame( array( 'begin', 'content.graphql.mutation' ), array_slice( $this->audit[0], 0, 2 ) );
        $this->assertSame( 'createLayoutDraft', $this->audit[0][2]['after']['mutation'] );
        $this->assertSame( 'layout', $this->audit[0][2]['object']['type'] );
        $this->assertSame( array( 'status' => 'DRAFT', 'layoutId' => 90 ), $this->audit[1][2]['after'] );
        $this->assertSame( 1, $this->expired );

        $answer = $this->run_( 'mutation {
            a: updateLayoutBlock(layoutId: 9, uuid: "u-21", parameters: [{name: "title", value: "New"}, {name: "tag", value: null}], viewType: "title_large", name: "Heading") { status block { id uuid viewType } layout { id } }
            b: updateLayoutBlock(layoutId: 90, blockId: 21, itemViewType: "line") { block { id } }
        }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 'status' => 'DRAFT', 'block' => array( 'id' => 121, 'uuid' => 'u-21', 'viewType' => 'title_large' ), 'layout' => array( 'id' => 90 ) ),
                           $answer['data']['a'] );
        $this->assertSame( 121, $answer['data']['b']['block']['id'], 'an id of the published layout names the same block of the draft' );
        $this->assertSame( array( 'updateBlock', array( 121, array( 'viewType' => 'title_large', 'name' => 'Heading', 'parameters' => array( 'title' => 'New', 'tag' => null ) ) ) ),
                           $source->changes[1] );

        $refusals = array(
            'updateLayoutBlock(layoutId: 9, uuid: "u-500", name: "x")' => 'FORBIDDEN',
            'updateLayoutBlock(layoutId: 9, blockId: 500, name: "x")' => 'FORBIDDEN',
            'updateLayoutBlock(layoutId: 9, uuid: "u-21", viewType: "nope")' => 'BAD_USER_INPUT',
            'updateLayoutBlock(layoutId: 9, uuid: "u-21", blockId: 21, name: "x")' => 'BAD_USER_INPUT',
            'updateLayoutBlock(layoutId: 9, uuid: "u-21")' => 'BAD_USER_INPUT',
            'updateLayoutBlock(layoutId: 9, uuid: "u-21", parameters: [{name: "1x", value: "y"}])' => 'BAD_USER_INPUT',
            'updateLayoutBlock(layoutId: 9, uuid: "u-99", name: "x")' => 'NOT_FOUND',
            'updateLayoutBlock(layoutId: 5, uuid: "u-21", name: "x")' => 'NOT_FOUND',
        );
        $changes = count( $source->changes );
        foreach ( $refusals as $call => $code )
        {
            $answer = $this->run_( "mutation { $call { status } }", $source );
            $this->assertSame( $code, $answer['errors'][0]['extensions']['code'], $call );
        }
        $this->assertCount( $changes, $source->changes, 'nothing refused was changed' );

        $this->expired = 0;
        $answer = $this->run_( 'mutation { publishLayout(id: 90) { status layoutId publishedId layout { id } published { id } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 'status' => 'PUBLISHED', 'layoutId' => 9, 'publishedId' => 9, 'layout' => null, 'published' => array( 'id' => 9 ) ),
                           $answer['data']['publishLayout'] );
        $this->assertSame( array( 'publishDraft', array( 90 ) ), end( $source->changes ) );
        $this->assertSame( 1, $this->expired );
        $this->assertSame( 'BAD_USER_INPUT', $this->run_( 'mutation { publishLayout(id: 9) { status } }', $source )['errors'][0]['extensions']['code'],
                           'no draft: nothing to publish' );
        $this->assertSame( 'NOT_FOUND', $this->run_( 'mutation { publishLayout(id: 5) { status } }', $source )['errors'][0]['extensions']['code'] );
        $this->assertSame( 'BAD_USER_INPUT', $this->run_( 'mutation { discardLayoutDraft(id: 9) { status } }', $source )['errors'][0]['extensions']['code'] );

        $source->hasDraft = true;
        $answer = $this->run_( 'mutation { discardLayoutDraft(id: 9) { status layoutId publishedId published { id } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 'status' => 'DELETED', 'layoutId' => 90, 'publishedId' => 9, 'published' => array( 'id' => 9 ) ), $answer['data']['discardLayoutDraft'] );
    }

    public function testWhoMayChangeLayouts()
    {
        $source = new expGraphQLTestLayoutsEditorSource();
        $source->editor = false;
        $this->audit = array();
        $answer = $this->run_( 'mutation { createLayoutDraft(id: 9) { status } }', $source );
        $this->assertSame( 'FORBIDDEN', $answer['errors'][0]['extensions']['code'] );
        $this->assertSame( array(), $source->changes );
        $this->assertSame( 'content.graphql.mutation.failed', end( $this->audit )[1], 'a refusal is recorded' );
        $this->assertSame( 0, $this->expired );

        $source->editor = true;
        list( $builder, $context ) = $this->request( $source, expGraphQLContext::AUTH_API_KEY );
        $context->apiKeyScopes = array( 'graphql:read' );
        $answer = ( new expGraphQLServer( $builder ) )->execute( 'mutation { createLayoutDraft(id: 9) { status } }', null, null, $context );
        $this->assertSame( 'FORBIDDEN', $answer['errors'][0]['extensions']['code'], 'an API key needs graphql:write' );
        $this->assertSame( array(), $source->changes );
        $this->assertSame( 'FORBIDDEN', $this->run_( 'mutation { createLayoutDraft(id: 9) { status } }', $source, expGraphQLContext::AUTH_ANONYMOUS )['errors'][0]['extensions']['code'] );
        $this->assertSame( array(), $source->changes );
    }

    public function testALayoutPreview()
    {
        $source = new expGraphQLTestLayoutsEditorSource();
        $source->hasDraft = true;
        $answer = $this->run_( 'mutation { createLayoutPreviewToken(layoutId: 9, contents: [{id: 11, version: 4}], ttl: 600) { token expires layoutId contents { id version } } }', $source );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $made = $answer['data']['createLayoutPreviewToken'];
        $this->assertStringStartsWith( 'expl1.', $made['token'] );
        $this->assertSame( array( 90, array( array( 'id' => 11, 'version' => 4 ) ) ), array( $made['layoutId'], $made['contents'] ) );
        $this->assertSame( 0, $this->expired, 'a token changes nothing' );

        $source->editor = false; // the token is the permission
        $answer = $this->run_( '{ layoutPreview(token: "' . $made['token'] . '") { id zone(identifier: "main") { blocks { id items { name } } } } }', $source, expGraphQLContext::AUTH_ANONYMOUS );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( 90, $answer['data']['layoutPreview']['id'], 'the draft' );
        $this->assertSame( array( array( 'name' => 'One (version 4)' ), array( 'name' => 'Two' ) ), $answer['data']['layoutPreview']['zone']['blocks'][0]['items'],
                           'the version the token names in place of the published one' );

        $this->assertSame( 'FORBIDDEN', $this->run_( '{ layoutPreview(token: "' . $made['token'] . 'x") { id } }', $source )['errors'][0]['extensions']['code'] );
        $this->assertSame( 'FORBIDDEN', $this->run_( '{ preview(token: "' . $made['token'] . '") { id } }', $source )['errors'][0]['extensions']['code'],
                           'a layout preview token is no content preview token' );
        $content = ( new expGraphQLPreviewToken( 'test secret' ) )->issue( 11, 4, 'eng-GB', 14, time() + 600 );
        $this->assertSame( 'FORBIDDEN', $this->run_( '{ layoutPreview(token: "' . $content . '") { id } }', $source )['errors'][0]['extensions']['code'],
                           'nor the other way round' );
        $tokens = new expGraphQLPreviewToken( 'test secret' );
        $this->assertNull( $tokens->verifyLayout( $tokens->issueLayout( 'home', array(), 14, time() - 1 ) ), 'an expired token' );
        $this->assertSame( array( 'identifier' => 'home', 'contents' => array( 58 => 2 ), 'userId' => 14, 'expires' => 1999999999 ),
                           $tokens->verifyLayout( $tokens->issueLayout( 'home', array( 58 => 2 ), 14, 1999999999 ) ) );

        $source->editor = true;
        $many = implode( ', ', array_fill( 0, 51, '{id: 11, version: 4}' ) );
        $this->assertSame( 'BAD_USER_INPUT', $this->run_( "mutation { createLayoutPreviewToken(layoutId: 9, contents: [$many]) { token } }", $source )['errors'][0]['extensions']['code'] );
    }

    public function testTheEventKindOfAPublish()
    {
        $kinds = expGraphQLEventKinds::fromExtensions( array( new expGraphQLLayoutsExtension( new expGraphQLTestLayoutsEditorSource() ) ) );
        $this->assertSame( array(), $kinds->refused() );
        $definition = $kinds->definition( 'layout.publish' );
        $this->assertNotNull( $definition );
        $this->assertSame( array( 'explayouts_ui_api', 'read' ), $definition['policy'] );
        $record = expGraphQLEvents::record( array( 'event' => 'layout.publish', 'data' => array( 'layoutId' => 9, 'identifier' => 'home', 'shared' => false ),
                                                    'tags' => array( 'lay9', 'Not a tag', 7 ) ) );
        $this->assertSame( array( 'lay9' ), $record['tags'], 'only tags as the answers name them' );
        $this->assertSame( array( 'lay9' ), expGraphQLEvents::purgeTags( $record ) );
        $this->assertSame( array( 'lay9' ), expGraphQLEvents::publicFields( $record )['purgeTags'] );
        $this->assertSame( array(), expGraphQLEvents::purgeTags( expGraphQLEvents::record( array( 'event' => 'newsletter.subscription.confirmed' ) ) ),
                           'a package event without tags purges nothing' );
    }
}

?>
