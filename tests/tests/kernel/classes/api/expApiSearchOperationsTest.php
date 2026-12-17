<?php
/**
 * The set search (doc/eng-us/headless/search.md): valid descriptors, who sees which operation, the engine parameters
 * of a query, highlights that escape HTML, snippets, facet counts, and suggestions.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiSearchTestUser extends eZUser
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
class expApiSearchOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiSearchOperations::$engine = null;
        expApiSearchOperations::$phraseSource = null;
        expApiSearchOperations::$pageSearch = null;
    }

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiSearchOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'search.' ) === 0; } ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'search.page', 'search.query', 'search.similar', 'search.spell', 'search.suggest', 'search.top' ), self::ids( $catalogue ) );
        $this->assertContains( 'expApiSearchOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'search', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'searchQuery', $document['paths']['/search/query']['get']['operationId'] );
        $this->assertArrayHasKey( '/search', $document['paths'], 'the content API keeps its own /search' );
    }

    public function testTopIsForSearchStatsAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $anonymous = new expApiSearchTestUser( array(), true );
        $editor = new expApiSearchTestUser( array( 'search/stats' => 'yes' ) );
        $this->assertSame( array( 'search.page', 'search.query', 'search.similar', 'search.spell', 'search.suggest' ), self::ids( $catalogue->visibleTo( $anonymous, true ) ) );
        $this->assertSame( array( 'search.page', 'search.query', 'search.similar', 'search.spell', 'search.suggest', 'search.top' ), self::ids( $catalogue->visibleTo( $editor, false ) ) );
        $this->assertNotContains( 'search.top', self::ids( $catalogue->visibleTo( $editor, true ) ) );
        $FunctionList = null;
        include 'kernel/search/module.php';
        $this->assertArrayHasKey( 'stats', $FunctionList, 'the policy search/stats can be granted' );
    }

    public function testEngineParameters()
    {
        $kernel = expApiSearchOperations::engineParams( array( 'subtree' => array( 2 ), 'sections' => array( 1, 3 ), 'sort' => 'published',
                                                                'publishedAfter' => '2026-01-01', 'language' => 'ger-DE' ), array( 4, 16 ), false );
        $this->assertSame( array( 4, 16 ), $kernel['SearchContentClassID'] );
        $this->assertSame( array( 2 ), $kernel['SearchSubTreeArray'] );
        $this->assertSame( array( 1, 3 ), $kernel['SearchSectionID'] );
        $this->assertSame( array( array( 'published', false ) ), $kernel['SortArray'] );
        $this->assertSame( 5, $kernel['SearchDate'] );
        $this->assertSame( strtotime( '2026-01-01' ), $kernel['SearchTimestamp'] );
        $this->assertSame( array( 'ger-DE' ), $kernel['SearchLanguages'] );
        $this->assertArrayNotHasKey( 'SortBy', $kernel );

        $solr = expApiSearchOperations::engineParams( array( 'sort' => 'name' ), array( 4 ), true );
        $this->assertSame( array( 'name' => 'asc' ), $solr['SortBy'] );
        $this->assertArrayNotHasKey( 'SortArray', $solr );
        $this->assertArrayNotHasKey( 'SortArray', expApiSearchOperations::engineParams( array( 'sort' => 'relevance' ), array( 4 ), false ) );

        try
        {
            expApiSearchOperations::engineParams( array( 'publishedBefore' => 'yesterday-ish' ), array( 4 ), false );
            $this->fail( 'a date that is not one' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( 400, $problem->status );
        }
    }

    public function testHighlightsEscapeHtmlAndMarkTheWords()
    {
        $terms = expApiSearchOperations::terms( 'Oster* "AND" <b>Hase' );
        $this->assertSame( array( 'oster', '<b>hase' ), $terms );
        $terms = expApiSearchOperations::terms( 'ostern hase' );
        $this->assertSame( 'Frohe <mark>Ostern</mark> &amp; <mark>Hase</mark>n &lt;script&gt;',
                           expApiSearchOperations::highlight( 'Frohe Ostern & Hasen <script>', $terms ) );
        $this->assertSame( 'A &lt;b&gt;', expApiSearchOperations::highlight( 'A <b>', array() ) );
    }

    public function testSnippetsComeFromTheFirstTextThatHoldsAWord()
    {
        $long = str_repeat( 'Wort ', 60 ) . 'Der Osterhase bringt Eier. ' . str_repeat( 'Ende ', 60 );
        $snippet = expApiSearchOperations::snippet( array( 'nothing here', $long ), array( 'osterhase' ) );
        $this->assertStringStartsWith( '… ', $snippet );
        $this->assertStringEndsWith( ' …', $snippet );
        $this->assertStringContainsString( '<mark>Osterhase</mark>', $snippet );
        $this->assertLessThanOrEqual( expApiSearchOperations::SNIPPET_LENGTH + 4, mb_strlen( strip_tags( html_entity_decode( $snippet ) ) ) );
        $this->assertSame( 'kurz <mark>da</mark>', expApiSearchOperations::snippet( array( 'kurz da' ), array( 'da' ) ) );
        $this->assertNull( expApiSearchOperations::snippet( array( 'nothing' ), array( 'osterhase' ) ) );
        $this->assertNull( expApiSearchOperations::snippet( array( 'nothing' ), array() ) );
    }

    public function testFacetsAreCountedAndNamed()
    {
        $rows = array( array( 'class' => 'article', 'section' => 1 ), array( 'class' => 'folder', 'section' => 1 ),
                       array( 'class' => 'article', 'section' => 3 ) );
        $facets = expApiSearchOperations::countFacets( $rows, array( 'class', 'section' ),
                                                       array( 'class' => array( 'article' => 'Article' ), 'section' => array( '1' => 'Standard' ) ) );
        $this->assertSame( array(
            array( 'field' => 'class', 'values' => array( array( 'value' => 'article', 'name' => 'Article', 'count' => 2 ),
                                                          array( 'value' => 'folder', 'name' => 'folder', 'count' => 1 ) ) ),
            array( 'field' => 'section', 'values' => array( array( 'value' => '1', 'name' => 'Standard', 'count' => 2 ),
                                                            array( 'value' => '3', 'name' => '3', 'count' => 1 ) ) ),
        ), $facets );
        $catalogue = self::catalogue();
        $answer = array( 'query' => 'x', 'total' => 3, 'offset' => 0, 'limit' => 10, 'engine' => 'kernel', 'hits' => array(),
                         'facets' => $facets, 'facetsExact' => true );
        $operation = $catalogue->operation( 'search.query' );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) ) );
    }

    public function testSuggestionsPutContentFirstAndSkipDuplicatePhrases()
    {
        expApiSearchOperations::$phraseSource = function ( $prefix, $limit ) {
            return array( array( 'phrase' => 'ostern', 'phrase_count' => 9, 'result_count' => 4 ),
                          array( 'phrase' => 'osterhase', 'phrase_count' => 5, 'result_count' => 0 ),
                          array( 'phrase' => 'osterei', 'phrase_count' => 3, 'result_count' => 2 ) );
        };
        $phrases = expApiSearchOperations::phrases( 'oster', 5 );
        $this->assertSame( array( 'ostern', 'osterei' ), $phrases, 'only phrases that found something' );
        $content = array( array( 'text' => 'Ostern', 'kind' => 'content', 'nodeId' => 60, 'urlAlias' => 'ostern', 'classIdentifier' => 'article' ) );
        $items = expApiSearchOperations::mergeSuggestions( $content, $phrases, 5 );
        $this->assertSame( array( 'Ostern', 'osterei' ), array_column( $items, 'text' ) );
        $this->assertSame( array( 'content', 'phrase' ), array_column( $items, 'kind' ) );
        $this->assertCount( 1, expApiSearchOperations::mergeSuggestions( $content, $phrases, 1 ) );
        $this->assertSame( array(), expApiSearchOperations::phrases( '  ', 5 ) );

        $catalogue = self::catalogue();
        $operation = $catalogue->operation( 'search.suggest' );
        $this->assertSame( array(), expJsonSchemaValidator::validate( array( 'query' => 'oster', 'items' => $items ), $catalogue->resolvable( $operation['output'] ) ) );
    }

    public function testPageReadsTheViewParametersOfTheAddress()
    {
        list( $params, $offset ) = expApiSearchOperations::pageParameters( '/(text)/easter~20eggs/(class)/2,16/(offset)/20' );
        $this->assertSame( array( 'UserParameters' => array( 'text' => 'easter~20eggs', 'class' => '2,16', 'offset' => '20' ) ), $params );
        $this->assertSame( 20, $offset );
        $request = expContentSearchFilters::requestFromViewParameters( $params );
        $this->assertSame( 'easter eggs', $request['SearchText'] );
        $this->assertSame( array( '2', '16' ), $request['ClassID'] );
        $this->assertSame( array( array( 'UserParameters' => array() ), 0 ), expApiSearchOperations::pageParameters( '' ) );
        $this->assertSame( 0, expApiSearchOperations::pageParameters( '/(offset)/-5' )[1], 'a page that is not a number is the first' );
    }

    public function testPageOffersTheClassesAsTheSearchPageDoes()
    {
        $groups = array(
            array( 'id' => 1, 'name' => 'Content', 'more' => 0, 'classes' => array(
                array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'count' => null, 'selected' => false, 'more' => false ),
                array( 'id' => 4, 'identifier' => 'user', 'name' => 'User', 'count' => null, 'selected' => false, 'more' => false ),
                array( 'id' => 16, 'identifier' => 'blog_post', 'name' => 'Blog post', 'count' => 0, 'selected' => false, 'more' => false ),
                array( 'id' => 17, 'identifier' => 'folder', 'name' => 'Folder', 'count' => 0, 'selected' => true, 'more' => false ) ) ),
            array( 'id' => 2, 'name' => 'Users', 'more' => 0, 'classes' => array(
                array( 'id' => 4, 'identifier' => 'user_group', 'name' => 'User group', 'count' => null, 'selected' => false, 'more' => false ) ) ),
        );
        $offered = expApiSearchOperations::offeredClassGroups( $groups, array( 'user', 'user_group' ), array() );
        $this->assertSame( array( array( 'id' => 1, 'name' => 'Content', 'classes' => array(
            array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'count' => null, 'selected' => false ),
            array( 'id' => 17, 'identifier' => 'folder', 'name' => 'Folder', 'count' => 0, 'selected' => true ) ) ) ), $offered,
            'excluded classes, classes without hits (unless chosen) and empty groups are left out' );
        $only = expApiSearchOperations::offeredClassGroups( $groups, array(), array( 'article' ) );
        $this->assertSame( array( 'article' ), array_column( $only[0]['classes'], 'identifier' ), 'IncludeClasses lists the only ones offered' );
    }

    public function testPageAnswersWhatTheSearchPageShows()
    {
        $seen = array();
        expApiSearchOperations::$pageSearch = function ( array $request, $offset ) use ( &$seen ) {
            $seen = array( $request, $offset );
            return array( 'engine' => 'kernel', 'requested' => true, 'failed' => false, 'spellcheck' => null, 'text_shortened' => false,
                          'filters' => array( 'text' => 'recipe', 'text_shortened' => false, 'limit' => 10, 'sort' => 'modified_desc' ),
                          'has_filters' => false, 'result' => array(), 'count' => 24, 'offset' => 10,
                          'chips' => array( array( 'type' => 'class', 'value' => 2, 'label' => 'Article', 'query' => '/(text)/recipe' ) ),
                          'query' => '/(text)/recipe', 'subtrees' => array( array( 'node_id' => 2, 'name' => 'Home', 'path' => 'Home' ) ),
                          'sorts' => array( 'name_asc', 'modified_desc' ),
                          'class_groups' => array( array( 'id' => 1, 'name' => 'Content', 'more' => 0, 'classes' => array(
                              array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'count' => null, 'selected' => true, 'more' => false ) ) ) ) );
        };
        $catalogue = self::catalogue();
        $operation = $catalogue->operation( 'search.page' );
        $call = new expApiOperationCall( $operation, new expApiSearchTestUser( array(), true ) );
        $answer = expApiSearchOperations::page( array( 'path' => '/(text)/recipe/(offset)/10' ), $call );
        $this->assertSame( array( array( 'SearchText' => 'recipe' ), 10 ), $seen );
        $this->assertTrue( $answer['requested'] );
        $this->assertSame( array( 24, 10, 10, 'modified_desc' ), array( $answer['total'], $answer['offset'], $answer['limit'], $answer['sort'] ) );
        $this->assertSame( array( 2 ), $answer['subtrees'] );
        $this->assertSame( array( array( 'type' => 'class', 'label' => 'Article', 'query' => '/(text)/recipe' ) ), $answer['chips'] );
        $this->assertNull( $answer['spellcheck'] );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) ) );
    }

    public function testPageLoadsTheModuleRepositoriesItsFetchNeeds()
    {
        $before = eZModule::globalPathList();
        eZModule::setGlobalPathList( array() );
        try
        {
            expApiSearchOperations::loadModuleRepositories();
            $this->assertNotEmpty( eZModule::globalPathList(), 'the API entry point has none; the search fetch needs them' );
            $this->assertContains( 'kernel', eZModule::globalPathList(), 'the kernel\'s own modules first' );
            $paths = eZModule::globalPathList();
            expApiSearchOperations::loadModuleRepositories();
            $this->assertSame( $paths, eZModule::globalPathList(), 'paths already set are kept' );
        }
        finally
        {
            eZModule::setGlobalPathList( $before );
        }
    }
}

?>
