<?php
/**
 * The set search (doc/eng-us/headless/search.md): search for front ends, on the contract, with the search engine of the
 * siteaccess (the kernel's own, or Solr through ezfind).
 *
 *   GET /api/content/v1/search/query     searchQuery     hits with highlights, sort, filters, facets (class, section)
 *   GET /api/content/v1/search/page      searchPage      the site's search page (content/search) as its template sees it
 *   GET /api/content/v1/search/suggest   searchSuggest   type-ahead: titles of content and phrases others searched for
 *   GET /api/content/v1/search/top       searchTop       the phrases searched for most (search/stats, never public)
 *   GET /api/content/v1/search/spell     searchSpell     a corrected text, where the engine has a spell checker (ezfind)
 *   GET /api/content/v1/search/similar   searchSimilar   content like a location: its words, searched again
 *   GET|PUT /api/content/v1/search/saved/{id}/alert      alerts for saved searches (cronjob searchalerts.php)
 *
 * Hits are what the engine finds with the requester's read rights, of the classes the contract shows to the requester
 * (so a public request never finds a user account). Facets come from the engine where it has them (ezfind); with the
 * kernel's engine the set counts classes and sections over the first [SearchApiSettings] FacetScanLimit hits and says
 * whether the counts are exact.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiSearchOperations implements expApiOperationEventProvider
{
    /** The recipient event of an alert: new hits for a saved search (only its user hears it, never a webhook) */
    const MATCHED = 'search.saved.matched';

    /** Words never taken as terms of similar content (besides words under four letters and numbers) */
    const STOP_WORDS = array( 'about', 'after', 'also', 'been', 'before', 'being', 'between', 'both', 'could', 'does', 'each',
                              'from', 'have', 'here', 'into', 'just', 'like', 'more', 'most', 'much', 'must', 'only', 'other',
                              'over', 'same', 'should', 'some', 'such', 'than', 'that', 'their', 'them', 'then', 'there', 'these',
                              'they', 'this', 'those', 'through', 'very', 'want', 'were', 'what', 'when', 'where', 'which', 'while',
                              'will', 'with', 'would', 'your', 'aber', 'alle', 'auch', 'auf', 'aus', 'bei', 'beim', 'dass', 'dem',
                              'den', 'denn', 'der', 'des', 'die', 'dies', 'diese', 'doch', 'durch', 'eine', 'einem', 'einen',
                              'einer', 'eines', 'für', 'haben', 'hat', 'hier', 'ich', 'ihr', 'ist', 'kann', 'mehr', 'mit', 'nach',
                              'nicht', 'noch', 'nur', 'oder', 'sehr', 'sein', 'sich', 'sind', 'über', 'und', 'unter', 'vom', 'von',
                              'vor', 'wenn', 'werden', 'wie', 'wird', 'wurde', 'zum', 'zur' );

    /**
     * @var callable|null tests: function( string $text ): array( 'supported' => bool, 'suggestion' => string|null,
     *                    'engine' => kernel|solr ) instead of the engine's spell checker
     */
    public static $speller = null;

    /** @var callable|null tests: function( string[] $words ): array word => in how many objects (the engine's word list) */
    public static $wordFrequency = null;

    public function eventKinds()
    {
        return array(
            self::MATCHED => array( 'description' => 'A saved search with an alert found new hits (only its user hears it).',
                                    'recipient' => true, 'object' => false, 'policy' => null,
                                    'fields' => array( 'savedId' => 'int', 'count' => 'int' ) ),
        );
    }

    /**
     * Notes search.saved.matched for its user only (a recipient event: never a webhook). Never throws.
     *
     * @return bool it was noted
     */
    public static function noteMatched( $userId, $savedId, $count )
    {
        try
        {
            if ( (int)$userId <= 0 || !class_exists( 'expGraphQLEventListener' ) || !class_exists( 'expGraphQLEventKinds' ) || !expGraphQLEventListener::active() )
                return false;
            if ( expGraphQLEventKinds::forSiteAccess()->definition( self::MATCHED ) === null )
                return false;
            return expGraphQLEventListener::packageEvent( self::MATCHED, array( 'savedId' => (int)$savedId, 'count' => (int)$count ), 0, array(), (int)$userId );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /** The sort orders of searchQuery: name => array( kernel SortArray, ezfind SortBy ) */
    const SORTS = array(
        'relevance' => array( null, null ),
        'published' => array( array( 'published', false ), array( 'published' => 'desc' ) ),
        'modified' => array( array( 'modified', false ), array( 'modified' => 'desc' ) ),
        'name' => array( array( 'name', true ), array( 'name' => 'asc' ) ),
    );

    /** The longest snippet, in characters. */
    const SNIPPET_LENGTH = 200;

    /**
     * @var callable|null tests: function( string $text, array $params ): array the engine's answer (SearchResult,
     *                    SearchCount, SearchExtras) instead of eZSearch::search()
     */
    public static $engine = null;

    /**
     * @var callable|null tests: function( string $prefix, int $limit ): array[] phrase rows (phrase, phrase_count,
     *                    result_count) instead of the search log table
     */
    public static $phraseSource = null;

    public function set()
    {
        return 'search';
    }

    public function description()
    {
        return 'Search for front ends: hits with highlights, sort, filters and facets, type-ahead suggestions, spelling, similar content, top phrases, saved searches with alerts.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        return $this->baseSchemas() + $this->pageSchemas() + $this->savedSchemas();
    }

    /**
     * The schemas of search.page: the site's search page (content/search) as its template sees it.
     */
    protected function pageSchemas()
    {
        $string = array( 'type' => 'string' );
        $int = array( 'type' => 'integer' );
        $bool = array( 'type' => 'boolean' );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        return array(
            'SearchPageClass' => array( 'type' => 'object', 'required' => array( 'id', 'identifier', 'name', 'count', 'selected' ),
                                        'properties' => array( 'id' => $int, 'identifier' => $string, 'name' => $string,
                                                               'count' => array( 'type' => array( 'integer', 'null' ), 'description' => 'Hits of the class; null when the engine does not count them.' ),
                                                               'selected' => $bool ) ),
            'SearchPageClassGroup' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'classes' ),
                                             'properties' => array( 'id' => $int, 'name' => $string,
                                                                    'classes' => array( 'type' => 'array', 'items' => $ref( 'SearchPageClass' ) ) ) ),
            'SearchPageLink' => array( 'type' => 'object', 'required' => array( 'type', 'label', 'query' ),
                                       'properties' => array( 'type' => array( 'type' => 'string', 'description' => 'class, section, subtree, language, mode, ... (a chip), or spellcheck.' ),
                                                              'label' => $string,
                                                              'query' => array( 'type' => 'string', 'description' => 'The view parameters of the search it links to, e.g. /(text)/easter.' ) ) ),
            'SearchPageHit' => array( 'type' => 'object', 'required' => array( 'nodeId', 'contentId', 'name', 'classIdentifier', 'className', 'urlAlias', 'published', 'exposed' ),
                                      'properties' => array( 'nodeId' => $int, 'contentId' => $int, 'name' => $string, 'classIdentifier' => $string,
                                                             'className' => $string,
                                                             'urlAlias' => array( 'type' => 'string', 'description' => 'The URL alias of the location, without a leading slash.' ),
                                                             'published' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                                             'exposed' => array( 'type' => 'boolean', 'description' => 'The content API serves the class to the requester (its fields can be read there).' ) ) ),
            'SearchPage' => array( 'type' => 'object',
                                   'required' => array( 'requested', 'engine', 'text', 'textShortened', 'failed', 'total', 'offset', 'limit', 'sort', 'sorts',
                                                        'hasFilters', 'query', 'chips', 'spellcheck', 'subtrees', 'classGroups', 'hits' ),
                                   'properties' => array(
                                       'requested' => array( 'type' => 'boolean', 'description' => 'A search was asked for (false: the empty page).' ),
                                       'engine' => array( 'type' => 'string', 'description' => 'kernel (the built-in engine) or ezfind.' ),
                                       'text' => $string, 'textShortened' => $bool,
                                       'failed' => array( 'type' => 'boolean', 'description' => 'The engine could not run the search.' ),
                                       'total' => $int, 'offset' => $int,
                                       'limit' => array( 'type' => 'integer', 'description' => 'Hits per page.' ),
                                       'sort' => array( 'type' => 'string', 'description' => 'The sort order in effect (name_asc, modified_desc, ...).' ),
                                       'sorts' => array( 'type' => 'array', 'items' => $string, 'description' => 'The sort orders the engine offers, in the order of the filter bar.' ),
                                       'hasFilters' => $bool,
                                       'query' => array( 'type' => 'string', 'description' => 'This search as view parameters without the page: the suffix of the pager\'s addresses.' ),
                                       'chips' => array( 'type' => 'array', 'items' => $ref( 'SearchPageLink' ), 'description' => 'The active filters, each linking to the search without it.' ),
                                       'spellcheck' => array( 'oneOf' => array( $ref( 'SearchPageLink' ), array( 'type' => 'null' ) ), 'description' => '"Did you mean": the search with the corrected text (ezfind).' ),
                                       'subtrees' => array( 'type' => 'array', 'items' => $int, 'description' => 'The node ids the search is limited to by the request.' ),
                                       'classGroups' => array( 'type' => 'array', 'items' => $ref( 'SearchPageClassGroup' ),
                                                               'description' => 'The content type filter as the site\'s search page offers it ([SiteSearchSuggestSettings] ExcludeClasses, IncludeClasses; classes without hits left out where the engine counts them).' ),
                                       'hits' => array( 'type' => 'array', 'items' => $ref( 'SearchPageHit' ) ),
                                   ) ),
        );
    }

    /**
     * The schemas of saved searches (bookmarks of content/search, expBookmarkTypeSearch).
     */
    protected function savedSchemas()
    {
        $int = array( 'type' => 'integer' );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        return array(
            'SearchSaved' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'q', 'sectionId', 'subtreeId', 'folderId' ),
                                    'properties' => array( 'id' => $int, 'name' => array( 'type' => 'string' ), 'q' => array( 'type' => 'string' ),
                                                           'sectionId' => $nullableInt, 'subtreeId' => $nullableInt,
                                                           'folderId' => array( 'type' => 'integer', 'description' => 'The bookmark folder (0: the top level).' ) ) ),
            'SearchSavedList' => array( 'type' => 'object', 'required' => array( 'items' ),
                                        'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SearchSaved' ) ) ) ),
            'SearchSavedRemoved' => array( 'type' => 'object', 'required' => array( 'removed' ), 'properties' => array( 'removed' => $int ) ),
            'SearchSavedAlert' => array( 'type' => 'object', 'required' => array( 'id', 'enabled', 'since', 'lastChecked', 'lastNotified' ),
                                         'properties' => array(
                                             'id' => $int, 'enabled' => array( 'type' => 'boolean' ),
                                             'since' => array( 'type' => array( 'string', 'null' ), 'description' => 'ISO 8601: hits published after this are new.' ),
                                             'lastChecked' => array( 'type' => array( 'string', 'null' ), 'description' => 'ISO 8601: the last run.' ),
                                             'lastNotified' => array( 'type' => array( 'string', 'null' ), 'description' => 'ISO 8601: the last notice.' ) ) ),
        );
    }

    protected function baseSchemas()
    {
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $int = array( 'type' => 'integer' );
        return array(
            'SearchHit' => array( 'type' => 'object',
                                  'required' => array( 'nodeId', 'contentId', 'remoteId', 'name', 'classIdentifier', 'sectionId', 'urlAlias', 'published', 'modified', 'highlight', 'snippet' ),
                                  'properties' => array(
                                      'nodeId' => $int, 'contentId' => $int, 'remoteId' => $string, 'name' => $string,
                                      'classIdentifier' => $string, 'sectionId' => $int,
                                      'urlAlias' => array( 'type' => 'string', 'description' => 'The URL alias of the location, without a leading slash.' ),
                                      'published' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                      'modified' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                      'highlight' => array( 'type' => 'string', 'description' => 'The name as HTML: escaped, the words searched for in <mark>.' ),
                                      'snippet' => array( 'type' => array( 'string', 'null' ), 'description' => 'A passage of a text field as HTML (escaped, the words in <mark>); null when no text field holds them.' ),
                                  ) ),
            'SearchFacetValue' => array( 'type' => 'object', 'required' => array( 'value', 'name', 'count' ),
                                         'properties' => array( 'value' => $string, 'name' => $string, 'count' => $int ) ),
            'SearchFacet' => array( 'type' => 'object', 'required' => array( 'field', 'values' ),
                                    'properties' => array( 'field' => array( 'type' => 'string', 'enum' => array( 'class', 'section' ) ),
                                                           'values' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SearchFacetValue' ) ) ) ),
            'SearchResults' => array( 'type' => 'object', 'required' => array( 'query', 'total', 'offset', 'limit', 'engine', 'hits', 'facets', 'facetsExact' ),
                                      'properties' => array(
                                          'query' => $string, 'total' => $int, 'offset' => $int, 'limit' => $int,
                                          'engine' => array( 'type' => 'string', 'description' => 'kernel (the built-in engine) or solr (ezfind).' ),
                                          'hits' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SearchHit' ) ),
                                          'facets' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SearchFacet' ) ),
                                          'facetsExact' => array( 'type' => 'boolean', 'description' => 'false when the kernel engine counted only the first FacetScanLimit hits.' ),
                                      ) ),
            'SearchSuggestion' => array( 'type' => 'object', 'required' => array( 'text', 'kind', 'nodeId', 'urlAlias', 'classIdentifier' ),
                                         'properties' => array(
                                             'text' => $string,
                                             'kind' => array( 'type' => 'string', 'enum' => array( 'content', 'phrase' ) ),
                                             'nodeId' => array( 'type' => array( 'integer', 'null' ) ),
                                             'urlAlias' => $nullableString, 'classIdentifier' => $nullableString,
                                         ) ),
            'SearchSuggestions' => array( 'type' => 'object', 'required' => array( 'query', 'items' ),
                                          'properties' => array( 'query' => $string,
                                                                 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SearchSuggestion' ) ) ) ),
            'SearchTopPhrase' => array( 'type' => 'object', 'required' => array( 'phrase', 'count', 'averageHits' ),
                                        'properties' => array( 'phrase' => $string, 'count' => $int,
                                                               'averageHits' => array( 'type' => 'number', 'description' => 'Hits per search, on average.' ) ) ),
            'SearchSpelling' => array( 'type' => 'object', 'required' => array( 'query', 'engine', 'supported', 'suggestion' ),
                                       'properties' => array( 'query' => $string,
                                                              'engine' => array( 'type' => 'string', 'description' => 'kernel (the built-in engine) or solr (ezfind).' ),
                                                              'supported' => array( 'type' => 'boolean', 'description' => 'The engine has a spell checker; false: suggestion is always null.' ),
                                                              'suggestion' => array( 'type' => array( 'string', 'null' ), 'description' => 'The corrected text; null when the text is fine or nothing better is known.' ) ) ),
            'SearchSimilar' => array( 'type' => 'object', 'required' => array( 'nodeId', 'terms', 'hits' ),
                                      'properties' => array( 'nodeId' => $int,
                                                             'terms' => array( 'type' => 'array', 'items' => $string, 'description' => 'The words of the location that were searched for.' ),
                                                             'hits' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SearchHit' ) ) ) ),
            'SearchTopPhrases' => array( 'type' => 'object', 'required' => array( 'items' ),
                                         'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SearchTopPhrase' ) ) ) ),
        );
    }

    public function operations()
    {
        $ints = array( 'type' => 'array', 'items' => array( 'type' => 'integer', 'minimum' => 1 ) );
        return array_merge( array(
            array( 'id' => 'search.query', 'http' => array( 'GET', '/query' ),
                   'summary' => 'Search: hits with highlights, filters, sort and facets.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'q' => array( 'type' => 'string', 'maxLength' => 500, 'description' => 'The text; empty finds everything the filters allow.' ),
                       'classes' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]+$' ), 'description' => 'Class identifiers.' ),
                       'subtree' => $ints + array( 'description' => 'Node ids: only below these.' ),
                       'sections' => $ints + array( 'description' => 'Section ids.' ),
                       'publishedAfter' => array( 'type' => 'string', 'description' => 'ISO 8601 date or time.' ),
                       'publishedBefore' => array( 'type' => 'string', 'description' => 'ISO 8601 date or time.' ),
                       'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$' ),
                       'sort' => array( 'type' => 'string', 'enum' => array_keys( self::SORTS ), 'default' => 'relevance' ),
                       'facets' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => array( 'class', 'section' ) ) ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 10 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 10000, 'default' => 0 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchResults' ), 'policy' => 'public',
                   'problems' => array( 400 => array( 'bad_request' ) ), 'handler' => array( __CLASS__, 'query' ) ),
            array( 'id' => 'search.page', 'http' => array( 'GET', '/page' ),
                   'summary' => 'The site\'s search page (content/search) as its template sees it: the search of view parameters, the filter bar (content types, sort orders), the active filters, "Did you mean", the page of hits and the pager\'s numbers, from the same engine and settings.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'path' => array( 'type' => 'string', 'maxLength' => 2000, 'default' => '',
                                        'description' => 'The view parameters of the address after content/search, e.g. /(text)/easter/(class)/2,16/(offset)/10; empty: the empty search page.' ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchPage' ), 'policy' => 'public',
                   'problems' => array( 400 => array( 'bad_request' ) ), 'handler' => array( __CLASS__, 'page' ) ),
            array( 'id' => 'search.suggest', 'http' => array( 'GET', '/suggest' ),
                   'summary' => 'Type-ahead: titles of content and phrases others searched for that start like the text.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'q' ), 'properties' => array(
                       'q' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 100 ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 20, 'default' => 6 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchSuggestions' ), 'policy' => 'public',
                   'problems' => array( 400 => array( 'bad_request' ) ), 'handler' => array( __CLASS__, 'suggest' ) ),
            array( 'id' => 'search.spell', 'http' => array( 'GET', '/spell' ),
                   'summary' => 'Spelling: the text as the engine\'s spell checker corrects it (ezfind); the kernel\'s engine has none and answers supported false.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'q' ), 'properties' => array(
                       'q' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 200 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchSpelling' ), 'policy' => 'public',
                   'problems' => array( 400 => array( 'bad_request' ) ), 'handler' => array( __CLASS__, 'spell' ) ),
            array( 'id' => 'search.similar', 'http' => array( 'GET', '/similar' ),
                   'summary' => 'Similar content: the telling words of a location the requester may read, searched again; hits by read rights, never the location itself.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ),
                       'classes' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]+$' ), 'description' => 'Class identifiers; default: every class the contract shows the requester.' ),
                       'sameClass' => array( 'type' => 'boolean', 'description' => 'true: only content of the location\'s class.' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 20, 'default' => 5 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchSimilar' ), 'policy' => 'public',
                   'problems' => array( 400 => array( 'bad_request' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'similar' ) ),
            array( 'id' => 'search.top', 'http' => array( 'GET', '/top' ),
                   'summary' => 'The phrases searched for most, with how many hits they got on average.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 20 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
                       'zeroHits' => array( 'type' => 'boolean', 'description' => 'true: only phrases that found nothing (content to write).' ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchTopPhrases' ), 'policy' => array( 'search', 'stats' ),
                   'internal' => true, 'handler' => array( __CLASS__, 'top' ) ),
        ), expApiOperationCatalogue::buildingReference() || self::savedAvailable() ? $this->savedOperations() : array() );
    }

    /**
     * @return bool saved searches can be kept here: the table of system page bookmarks exists and the kind search is on
     */
    public static function savedAvailable()
    {
        return class_exists( 'expBookmarkView' ) && expBookmarkView::isAvailable()
               && expBookmarkView::typeFor( 'content', 'search' ) instanceof expBookmarkTypeSearch;
    }

    /**
     * Saved searches: bookmarks of content/search (expBookmarkTypeSearch), the same the administration keeps, so a
     * search saved in one is in the other.
     */
    protected function savedOperations()
    {
        $id = array( 'type' => 'integer', 'minimum' => 1 );
        $common = array( 'policy' => 'user', 'internal' => true );
        return array_merge( array(
            array( 'id' => 'search.saved.list', 'http' => array( 'GET', '/saved' ), 'summary' => 'The requester\'s saved searches.',
                   'output' => array( '$ref' => '#/components/schemas/SearchSavedList' ), 'handler' => array( __CLASS__, 'savedList' ) ) + $common,
            array( 'id' => 'search.saved.create', 'kind' => 'mutation', 'http' => array( 'POST', '/saved' ),
                   'summary' => 'Saves a search (text, section, subtree) under a name; the same search again keeps one entry and takes the new name.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'q' ), 'properties' => array(
                       'q' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 255 ),
                       'name' => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Default: the text.' ),
                       'sectionId' => $id, 'subtreeId' => $id,
                       'folderId' => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'A bookmark folder of the requester.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchSaved' ), 'scope' => 'read',
                   'problems' => array( 422 => array( 'invalid', 'refused' ) ), 'handler' => array( __CLASS__, 'savedCreate' ) ) + $common,
            array( 'id' => 'search.saved.delete', 'kind' => 'mutation', 'http' => array( 'DELETE', '/saved/{id}' ), 'summary' => 'Removes a saved search of the requester.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array( 'id' => $id ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchSavedRemoved' ), 'scope' => 'read',
                   'problems' => array( 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'savedDelete' ) ) + $common,
            array( 'id' => 'search.saved.run', 'http' => array( 'GET', '/saved/{id}/run' ), 'summary' => 'Runs a saved search: the hits as search.query answers them.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array(
                       'id' => $id,
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 10 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => 10000, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchResults' ),
                   'problems' => array( 400 => array( 'bad_request' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'savedRun' ) ) + $common,
        ), expApiOperationCatalogue::buildingReference() || expSearchAlert::isEnabled() ? $this->alertOperations() : array() );
    }

    /**
     * Alerts for saved searches (expSearchAlert), offered only with rest.ini [SearchApiSettings] SavedSearchAlerts=enabled.
     */
    protected function alertOperations()
    {
        $id = array( 'type' => 'integer', 'minimum' => 1 );
        $common = array( 'policy' => 'user', 'internal' => true );
        return array(
            array( 'id' => 'search.saved.alert.get', 'http' => array( 'GET', '/saved/{id}/alert' ),
                   'summary' => 'Whether a saved search of the requester has an alert, and when it last ran and told.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array( 'id' => $id ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchSavedAlert' ),
                   'problems' => array( 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'alertGet' ) ) + $common,
            array( 'id' => 'search.saved.alert.set', 'kind' => 'mutation', 'http' => array( 'PUT', '/saved/{id}/alert' ),
                   'summary' => 'Switches the alert of a saved search on or off: a user notification when new hits are published (cronjob searchalerts.php, at most AlertNotificationsPerDay a day).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id', 'enabled' ), 'properties' => array(
                              'id' => $id, 'enabled' => array( 'type' => 'boolean' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/SearchSavedAlert' ), 'scope' => 'read', 'events' => array(),
                   'problems' => array( 404 => array( 'not_found' ), 409 => array( 'alert_limit' ) ), 'handler' => array( __CLASS__, 'alertSet' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ saved searches

    /**
     * The address of a saved search (pure): content/search with the search as view parameters, the form the search
     * page takes (content/search/(text)/cookie%20policy/(section)/1/(subtree)/2).
     */
    public static function savedUri( $q, $sectionId = null, $subtreeId = null )
    {
        $options = array( 'text' => (string)$q );
        if ( $sectionId )
            $options['section'] = (string)(int)$sectionId;
        if ( $subtreeId )
            $options['subtree'] = (string)(int)$subtreeId;
        return 'content/search' . expViewParameters::suffix( $options );
    }

    /**
     * A saved search from its address (pure): null when it is not a search. Reads both forms: the view parameters
     * (savedUri(), a bookmark of the search page) and the query string of the saved searches kept before 6.0.15
     * (content/search?SearchText=...&SectionID=...&SubTreeArray=...).
     */
    public static function savedShape( $id, $name, $uri, $folderId )
    {
        $parts = explode( '?', (string)$uri, 2 );
        $path = trim( $parts[0], '/' );
        if ( $path !== 'content/search' && strpos( $path, 'content/search/' ) !== 0 )
            return null;
        $query = array();
        parse_str( isset( $parts[1] ) ? $parts[1] : '', $query );
        // the view parameters, /(name)/value, as the address carries them (rawurldecode) and as they were written
        // (expViewParameters::decode()); they come before the query string
        $segments = explode( '/', substr( $path, strlen( 'content/search' ) ) );
        $names = array( 'text' => 'SearchText', 'section' => 'SectionID', 'subtree' => 'SubTreeArray' );
        for ( $i = 0; $i < count( $segments ) - 1; $i++ )
        {
            if ( preg_match( '/^\(([a-z_]+)\)$/', $segments[$i], $m ) && isset( $names[$m[1]] ) )
                $query[$names[$m[1]]] = expViewParameters::decode( rawurldecode( $segments[$i + 1] ) );
        }
        $int = function ( $key ) use ( $query ) {
            if ( !isset( $query[$key] ) || !is_scalar( $query[$key] ) )
                return null;
            // a list (/(section)/1,3): the first one, the shape has one
            $first = trim( explode( ',', (string)$query[$key] )[0] );
            return ctype_digit( $first ) && (int)$first > 0 ? (int)$first : null;
        };
        return array( 'id' => (int)$id, 'name' => (string)$name, 'q' => isset( $query['SearchText'] ) && is_scalar( $query['SearchText'] ) ? (string)$query['SearchText'] : '',
                      'sectionId' => $int( 'SectionID' ), 'subtreeId' => $int( 'SubTreeArray' ), 'folderId' => (int)$folderId );
    }

    /**
     * @return array id => saved search of a user
     */
    protected static function savedOf( $userId )
    {
        $saved = array();
        foreach ( expBookmarkView::urisForUser( $userId, true ) as $bookmarkId => $uri )
        {
            $bookmark = eZContentBrowseBookmark::fetch( $bookmarkId );
            if ( !$bookmark || (int)$bookmark->attribute( 'user_id' ) !== (int)$userId )
                continue;
            $shape = self::savedShape( $bookmarkId, $bookmark->attribute( 'name' ), $uri, $bookmark->hasAttribute( 'folder_id' ) ? $bookmark->attribute( 'folder_id' ) : 0 );
            if ( $shape !== null )
                $saved[(int)$bookmarkId] = $shape;
        }
        ksort( $saved );
        return $saved;
    }

    public static function savedList( array $input, expApiOperationCall $call )
    {
        return array( 'items' => array_values( self::savedOf( (int)$call->user->attribute( 'contentobject_id' ) ) ) );
    }

    public static function savedCreate( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $q = trim( (string)$input['q'] );
        if ( $q === '' )
            throw new expApiProblem( 422, 'The text is empty.', 'invalid' );
        $name = isset( $input['name'] ) && trim( (string)$input['name'] ) !== '' ? (string)$input['name'] : $q;
        $bookmark = expBookmarkView::createNew( $userId, self::savedUri( $q, isset( $input['sectionId'] ) ? $input['sectionId'] : null,
                                                                       isset( $input['subtreeId'] ) ? $input['subtreeId'] : null ),
                                                $name, isset( $input['folderId'] ) ? (int)$input['folderId'] : false );
        if ( !$bookmark )
            throw new expApiProblem( 422, 'The search could not be saved.', 'refused' );
        $saved = self::savedOf( $userId );
        $id = (int)$bookmark->attribute( 'id' );
        if ( !isset( $saved[$id] ) )
            throw new expApiProblem( 500, 'The saved search could not be read back.' );
        return $saved[$id];
    }

    public static function savedDelete( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $saved = self::savedOf( $userId );
        if ( !isset( $saved[(int)$input['id']] ) )
            throw new expApiProblem( 404, 'There is no saved search ' . (int)$input['id'] . ' of yours.' );
        $bookmark = eZContentBrowseBookmark::fetch( (int)$input['id'] );
        $db = eZDB::instance();
        $db->begin();
        $bookmark->remove();
        expSearchAlert::forget( (int)$input['id'] );
        $db->commit();
        expBookmarkView::urisForUser( $userId, true );
        return array( 'removed' => (int)$input['id'] );
    }

    public static function savedRun( array $input, expApiOperationCall $call )
    {
        $saved = self::savedOf( (int)$call->user->attribute( 'contentobject_id' ) );
        if ( !isset( $saved[(int)$input['id']] ) )
            throw new expApiProblem( 404, 'There is no saved search ' . (int)$input['id'] . ' of yours.' );
        $search = $saved[(int)$input['id']];
        $query = array( 'q' => $search['q'], 'limit' => isset( $input['limit'] ) ? (int)$input['limit'] : 10, 'offset' => isset( $input['offset'] ) ? (int)$input['offset'] : 0 );
        if ( $search['sectionId'] !== null )
            $query['sections'] = array( $search['sectionId'] );
        if ( $search['subtreeId'] !== null )
            $query['subtree'] = array( $search['subtreeId'] );
        return self::query( $query, $call );
    }

    // ------------------------------------------------------------------ alerts

    /**
     * @return array a SearchSavedAlert (pure)
     */
    public static function alertShape( $id, $record )
    {
        $time = function ( $value ) { return $value > 0 ? gmdate( 'c', (int)$value ) : null; };
        return array( 'id' => (int)$id, 'enabled' => $record !== null,
                      'since' => $record !== null ? $time( $record['since'] ) : null,
                      'lastChecked' => $record !== null ? $time( $record['checked'] ) : null,
                      'lastNotified' => $record !== null ? $time( $record['notified'] ) : null );
    }

    /**
     * @return array the saved search of the requester
     * @throws expApiProblem 404
     */
    protected static function ownSaved( $id, expApiOperationCall $call )
    {
        $saved = self::savedOf( (int)$call->user->attribute( 'contentobject_id' ) );
        if ( !isset( $saved[(int)$id] ) )
            throw new expApiProblem( 404, 'There is no saved search ' . (int)$id . ' of yours.' );
        return $saved[(int)$id];
    }

    public static function alertGet( array $input, expApiOperationCall $call )
    {
        self::ownSaved( $input['id'], $call );
        $record = expSearchAlert::fetch( (int)$input['id'] );
        if ( $record !== null && $record['user'] !== (int)$call->user->attribute( 'contentobject_id' ) )
            $record = null;
        return self::alertShape( $input['id'], $record );
    }

    public static function alertSet( array $input, expApiOperationCall $call )
    {
        self::ownSaved( $input['id'], $call );
        $record = expSearchAlert::set( (int)$call->user->attribute( 'contentobject_id' ), (int)$input['id'], !empty( $input['enabled'] ) );
        return self::alertShape( $input['id'], $record );
    }

    // ------------------------------------------------------------------ settings

    /**
     * @return int how many hits the kernel engine's facets are counted over (rest.ini [SearchApiSettings] FacetScanLimit)
     */
    public static function facetScanLimit()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $limit = $ini->hasVariable( 'SearchApiSettings', 'FacetScanLimit' ) ? (int)$ini->variable( 'SearchApiSettings', 'FacetScanLimit' ) : 200;
        return max( 0, min( 2000, $limit ) );
    }

    /**
     * @return bool the engine of the siteaccess is ezfind's (facets, SortBy)
     */
    public static function isSolr()
    {
        return in_array( expGraphQLRepository::searchEngineName(), array( 'eZSolr', 'ezpSolr' ), true );
    }

    // ------------------------------------------------------------------ search.query

    /**
     * @param array $input
     * @param expApiOperationCall $call
     * @param bool $log keep the phrase in the search statistics (false: a run of an alert)
     */
    public static function query( array $input, expApiOperationCall $call, $log = true )
    {
        $repository = new expGraphQLRepository( expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public ) );
        $text = isset( $input['q'] ) ? trim( (string)$input['q'] ) : '';
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 10;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $facets = isset( $input['facets'] ) ? array_values( array_unique( (array)$input['facets'] ) ) : array();
        $solr = self::isSolr();
        $answer = array( 'query' => $text, 'total' => 0, 'offset' => $offset, 'limit' => $limit, 'engine' => $solr ? 'solr' : 'kernel',
                         'hits' => array(), 'facets' => array(), 'facetsExact' => true );
        $classIds = self::classIds( $repository, isset( $input['classes'] ) ? (array)$input['classes'] : array() );
        if ( !$classIds )
            return $answer;
        $params = self::engineParams( $input, $classIds, $solr );
        $params['SearchOffset'] = $offset;
        $params['SearchLimit'] = $limit;
        if ( $solr && $facets )
        {
            $params['Facet'] = array();
            foreach ( $facets as $field )
                $params['Facet'][] = array( 'field' => $field, 'limit' => 20 );
        }
        $result = self::runEngine( $text, $params );
        $terms = self::terms( $text );
        foreach ( self::contents( $repository, $result, isset( $input['language'] ) ? $input['language'] : false ) as $content )
            $answer['hits'][] = self::hit( $content, $terms, $call );
        $answer['total'] = isset( $result['SearchCount'] ) ? (int)$result['SearchCount'] : count( $answer['hits'] );
        // the search statistics, as the search page keeps them (site.ini [SearchSettings] LogSearchStats): first pages only
        if ( $log && $text !== '' && $offset === 0 && self::$engine === null && eZINI::instance()->variable( 'SearchSettings', 'LogSearchStats' ) === 'enabled' )
            eZSearchLog::addPhrase( $text, $answer['total'] );
        if ( $facets )
        {
            if ( $solr )
                $answer['facets'] = self::namedFacets( expGraphQLRepository::searchFacets( isset( $result['SearchExtras'] ) ? $result['SearchExtras'] : null, $facets ) );
            else
            {
                $scanLimit = self::facetScanLimit();
                $scan = $params;
                $scan['SearchOffset'] = 0;
                $scan['SearchLimit'] = $scanLimit;
                $rows = array();
                foreach ( self::contents( $repository, $scanLimit > 0 ? self::runEngine( $text, $scan ) : array(), false ) as $content )
                    $rows[] = array( 'class' => $content->classIdentifier(), 'section' => $content->sectionId() );
                $answer['facets'] = self::countFacets( $rows, $facets, self::facetNames( $repository ) );
                $answer['facetsExact'] = $answer['total'] <= $scanLimit;
            }
        }
        $call->addTags( array( 'exp-search' ) );
        return $answer;
    }

    /**
     * @var callable|null tests: function( array $request, int $offset ): array the answer of
     *                    expContentSearchFilters::fetch() instead of the installation's search
     */
    public static $pageSearch = null;

    /**
     * The view parameters of an address part (/(text)/easter/(offset)/10) as a view's $Params gives them, and the page.
     *
     * @param string $path
     * @return array array( array( 'UserParameters' => name => raw value ), int offset )
     */
    public static function pageParameters( $path )
    {
        $user = array();
        if ( preg_match_all( '#/\(([A-Za-z_]+)\)/([^/]*)#', (string)$path, $matches, PREG_SET_ORDER ) )
        {
            foreach ( $matches as $match )
                $user[$match[1]] = $match[2];
        }
        $offset = isset( $user['offset'] ) && ctype_digit( $user['offset'] ) ? (int)$user['offset'] : 0;
        return array( array( 'UserParameters' => $user ), $offset );
    }

    /**
     * The content type filter as the site's search page (content/front_search_page.tpl) offers it: not in
     * [SiteSearchSuggestSettings] ExcludeClasses, in IncludeClasses when the site lists some, and with hits (or
     * chosen) where the engine counts them.
     *
     * @param array[] $groups expContentSearchFilters::classGroups()
     * @param string[] $excluded
     * @param string[] $included
     * @return array[] SearchPageClassGroup
     */
    public static function offeredClassGroups( array $groups, array $excluded, array $included )
    {
        $out = array();
        foreach ( $groups as $group )
        {
            $classes = array();
            foreach ( $group['classes'] as $class )
            {
                if ( in_array( $class['identifier'], $excluded, true ) || ( $included && !in_array( $class['identifier'], $included, true ) ) )
                    continue;
                if ( !$class['selected'] && $class['count'] !== null && (int)$class['count'] <= 0 )
                    continue;
                $classes[] = array( 'id' => (int)$class['id'], 'identifier' => (string)$class['identifier'], 'name' => (string)$class['name'],
                                    'count' => $class['count'] === null ? null : (int)$class['count'], 'selected' => (bool)$class['selected'] );
            }
            if ( $classes )
                $out[] = array( 'id' => (int)$group['id'], 'name' => (string)$group['name'], 'classes' => $classes );
        }
        return $out;
    }

    /**
     * The module repositories of the kernel and the active extensions, where eZFunctionHandler finds a module's fetch
     * functions; index.php sets them, the API's entry point does not.
     */
    public static function loadModuleRepositories()
    {
        if ( !eZModule::globalPathList() )
            eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
    }

    /**
     * search.page: the search of the site's search page, from the view parameters of its address.
     */
    public static function page( array $input, expApiOperationCall $call )
    {
        list( $params, $offset ) = self::pageParameters( isset( $input['path'] ) ? $input['path'] : '' );
        $request = expContentSearchFilters::requestFromViewParameters( $params );
        if ( self::$pageSearch !== null )
            $page = call_user_func( self::$pageSearch, $request, $offset );
        else
        {
            // the search runs as the template's fetch does (content/search, ezfind/search): the API's entry point has
            // not loaded the module repositories that fetch functions are found in
            self::loadModuleRepositories();
            $filters = new expContentSearchFilters( $request, expContentSearchFilters::currentEngine(), expContentSearchFilters::currentCatalog() );
            $page = $filters->fetch( $offset );
        }
        $ini = eZINI::instance();
        $list = function ( $name ) use ( $ini ) {
            return $ini->hasVariable( 'SiteSearchSuggestSettings', $name ) ? array_values( array_filter( (array)$ini->variable( 'SiteSearchSuggestSettings', $name ), 'is_string' ) ) : array();
        };
        $repository = null;
        $hits = array();
        foreach ( (array)$page['result'] as $node )
        {
            if ( $repository === null )
                $repository = new expGraphQLRepository( expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public ) );
            if ( !$node instanceof eZContentObjectTreeNode )
                continue;
            $object = $node->object();
            if ( !$object instanceof eZContentObject )
                continue;
            $identifier = (string)$object->attribute( 'class_identifier' );
            $hits[] = array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'contentId' => (int)$object->attribute( 'id' ),
                             'name' => (string)$object->attribute( 'name' ), 'classIdentifier' => $identifier,
                             'className' => (string)$node->attribute( 'class_name' ),
                             'urlAlias' => ltrim( (string)$node->attribute( 'url_alias' ), '/' ),
                             'published' => gmdate( 'c', (int)$object->attribute( 'published' ) ),
                             'exposed' => $repository->isExposed( $identifier ) );
        }
        $f = $page['filters'];
        $chips = array();
        foreach ( (array)$page['chips'] as $chip )
            $chips[] = array( 'type' => (string)$chip['type'], 'label' => (string)$chip['label'], 'query' => (string)$chip['query'] );
        $subtrees = array();
        foreach ( (array)$page['subtrees'] as $subtree )
            $subtrees[] = (int)$subtree['node_id'];
        $call->addTags( array( 'exp-search' ) );
        return array( 'requested' => (bool)$page['requested'], 'engine' => (string)$page['engine'],
                      'text' => (string)$f['text'], 'textShortened' => (bool)( $f['text_shortened'] || $page['text_shortened'] ),
                      'failed' => (bool)$page['failed'], 'total' => (int)$page['count'], 'offset' => (int)$page['offset'],
                      'limit' => (int)$f['limit'], 'sort' => (string)$f['sort'], 'sorts' => array_values( array_map( 'strval', (array)$page['sorts'] ) ),
                      'hasFilters' => (bool)$page['has_filters'], 'query' => (string)$page['query'], 'chips' => $chips,
                      'spellcheck' => is_array( $page['spellcheck'] ) ? array( 'type' => 'spellcheck', 'label' => (string)$page['spellcheck']['text'], 'query' => (string)$page['spellcheck']['query'] ) : null,
                      'subtrees' => $subtrees,
                      'classGroups' => self::offeredClassGroups( (array)$page['class_groups'], $list( 'ExcludeClasses' ), $list( 'IncludeClasses' ) ),
                      'hits' => $hits );
    }

    /**
     * @param expGraphQLRepository $repository
     * @param string[] $identifiers the classes asked for (none: every class the contract shows the requester)
     * @return int[] the class ids to search; empty: nothing to find
     */
    public static function classIds( expGraphQLRepository $repository, array $identifiers )
    {
        $identifiers = array_values( array_filter( array_map( 'strval', $identifiers ), 'strlen' ) );
        if ( !$identifiers )
            $identifiers = $repository->catalogue()->identifiers();
        $ids = array();
        foreach ( $identifiers as $identifier )
        {
            $class = $repository->catalogue()->classByIdentifier( $identifier );
            if ( $class !== null && !empty( $class['id'] ) )
                $ids[] = (int)$class['id'];
        }
        return array_values( array_unique( $ids ) );
    }

    /**
     * @param array $input the validated input of search.query
     * @param int[] $classIds
     * @param bool $solr
     * @return array the parameters of eZSearch::search() (without offset and limit)
     * @throws expApiProblem 400 for a date that is not one
     */
    public static function engineParams( array $input, array $classIds, $solr )
    {
        $params = array( 'SearchContentClassID' => $classIds );
        if ( !empty( $input['subtree'] ) )
            $params['SearchSubTreeArray'] = array_values( array_map( 'intval', (array)$input['subtree'] ) );
        if ( !empty( $input['sections'] ) )
            $params['SearchSectionID'] = array_values( array_map( 'intval', (array)$input['sections'] ) );
        $after = self::time( isset( $input['publishedAfter'] ) ? $input['publishedAfter'] : null, 'publishedAfter' );
        $before = self::time( isset( $input['publishedBefore'] ) ? $input['publishedBefore'] : null, 'publishedBefore' );
        if ( $after !== null || $before !== null )
        {
            $params['SearchDate'] = 5;
            $params['SearchTimestamp'] = $before !== null ? array( $after !== null ? $after : 1, $before ) : $after;
            $params['Filter'] = array( 'meta_published_dt:[' . ( $after !== null ? gmdate( 'Y-m-d\TH:i:s\Z', $after ) : '*' ) . ' TO '
                                       . ( $before !== null ? gmdate( 'Y-m-d\TH:i:s\Z', $before ) : '*' ) . ']' );
        }
        if ( !empty( $input['language'] ) )
            $params['SearchLanguages'] = array( (string)$input['language'] );
        $sort = isset( $input['sort'], self::SORTS[$input['sort']] ) ? self::SORTS[$input['sort']] : self::SORTS['relevance'];
        if ( $solr && $sort[1] !== null )
            $params['SortBy'] = $sort[1];
        else if ( !$solr && $sort[0] !== null )
            $params['SortArray'] = array( $sort[0] );
        return $params;
    }

    /**
     * @param string|null $value
     * @param string $name
     * @return int|null
     * @throws expApiProblem
     */
    protected static function time( $value, $name )
    {
        if ( $value === null || $value === '' )
            return null;
        $time = strtotime( (string)$value );
        if ( $time === false )
            throw new expApiProblem( 400, "$name is not a date (ISO 8601, 2026-10-30).", 'bad_request' );
        return $time;
    }

    /**
     * @return array the engine's answer
     */
    protected static function runEngine( $text, array $params )
    {
        if ( self::$engine !== null )
            return (array)call_user_func( self::$engine, $text, $params );
        $result = eZSearch::search( $text, $params );
        return is_array( $result ) ? $result : array();
    }

    /**
     * @param expGraphQLRepository $repository
     * @param array $result
     * @param string|false $language
     * @return expGraphQLContent[] the hits the contract shows
     */
    protected static function contents( expGraphQLRepository $repository, array $result, $language )
    {
        $out = array();
        foreach ( isset( $result['SearchResult'] ) ? (array)$result['SearchResult'] : array() as $node )
        {
            if ( !$node instanceof eZContentObjectTreeNode )
                continue;
            $object = $node->object();
            if ( $object instanceof eZContentObject && $repository->isExposed( (string)$object->attribute( 'class_identifier' ) ) )
                $out[] = new expGraphQLContent( $object, $node, $language );
        }
        return $out;
    }

    /**
     * @param expGraphQLContent $content
     * @param string[] $terms
     * @return array a SearchHit
     */
    public static function hit( expGraphQLContent $content, array $terms, $call = null )
    {
        $location = $content->location();
        $name = $content->name();
        return array(
            'nodeId' => $location ? (int)$location->id() : 0,
            'contentId' => (int)$content->id(),
            'remoteId' => (string)$content->remoteId(),
            'name' => $name,
            'classIdentifier' => (string)$content->classIdentifier(),
            'sectionId' => (int)$content->sectionId(),
            'urlAlias' => $location ? ltrim( (string)$location->urlAlias(), '/' ) : '',
            'published' => gmdate( 'c', $content->published() ),
            'modified' => gmdate( 'c', $content->modified() ),
            'highlight' => self::highlight( $name, $terms ),
            'snippet' => self::snippet( self::texts( $content, $call ), $terms ),
        );
    }

    /**
     * @param expGraphQLContent $content
     * @param expApiOperationCall|null $call the request: the fields it may not be answered (expApiOperationCall::showsField())
     *                                    never give a snippet; null: as an anonymous request
     * @return string[] the plain texts of its text fields (string, text, rich text), in class order
     */
    protected static function texts( expGraphQLContent $content, $call = null )
    {
        $texts = array();
        foreach ( (array)$content->dataMap() as $attribute )
        {
            if ( !$attribute instanceof eZContentObjectAttribute )
                continue;
            $shown = $call instanceof expApiOperationCall ? $call->showsField( $attribute, (string)$content->classIdentifier() )
                   : expApiOperationCall::fieldShown( (string)$content->classIdentifier(), (string)$attribute->attribute( 'contentclass_attribute_identifier' ),
                                                      (string)$attribute->attribute( 'data_type_string' ), false );
            if ( !$shown )
                continue;
            $type = (string)$attribute->attribute( 'data_type_string' );
            if ( in_array( $type, array( 'ezstring', 'eztext' ), true ) )
                $texts[] = (string)$attribute->attribute( 'data_text' );
            else if ( $type === 'ezxmltext' || $type === 'ezrichtext' )
                $texts[] = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( strip_tags( str_replace( '>', '> ', (string)$attribute->attribute( 'data_text' ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
        }
        return $texts;
    }

    // ------------------------------------------------------------------ highlights (pure)

    /**
     * @param string $text what was searched for
     * @return string[] the words to mark: without operators, quotes or wildcards, at least two characters, unique
     */
    public static function terms( $text )
    {
        $words = preg_split( '/[\s"()+]+/u', mb_strtolower( (string)$text, 'UTF-8' ), -1, PREG_SPLIT_NO_EMPTY );
        $terms = array();
        foreach ( $words as $word )
        {
            $word = trim( $word, "*?-" );
            if ( mb_strlen( $word, 'UTF-8' ) >= 2 && !in_array( $word, array( 'and', 'or', 'not' ), true ) )
                $terms[$word] = true;
        }
        return array_keys( $terms );
    }

    /**
     * @param string $text
     * @param string[] $terms
     * @return string the text as HTML: escaped, every word that starts with a term in <mark>
     */
    public static function highlight( $text, array $terms )
    {
        $text = (string)$text;
        if ( !$terms )
            return htmlspecialchars( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $pattern = '/(' . implode( '|', array_map( function ( $term ) { return preg_quote( $term, '/' ); }, $terms ) ) . ')/iu';
        $parts = preg_split( $pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE );
        $html = '';
        foreach ( $parts as $index => $part )
        {
            $escaped = htmlspecialchars( $part, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            $html .= ( $index % 2 === 1 ) ? '<mark>' . $escaped . '</mark>' : $escaped;
        }
        return $html;
    }

    /**
     * @param string[] $texts
     * @param string[] $terms
     * @return string|null a passage of at most SNIPPET_LENGTH characters around the first term of the first text that
     *                     holds one, as highlight(); null when none does
     */
    public static function snippet( array $texts, array $terms )
    {
        if ( !$terms )
            return null;
        foreach ( $texts as $text )
        {
            $lower = mb_strtolower( $text, 'UTF-8' );
            $first = null;
            foreach ( $terms as $term )
            {
                $at = mb_strpos( $lower, $term, 0, 'UTF-8' );
                if ( $at !== false && ( $first === null || $at < $first ) )
                    $first = $at;
            }
            if ( $first === null )
                continue;
            $length = mb_strlen( $text, 'UTF-8' );
            $start = max( 0, $first - (int)( self::SNIPPET_LENGTH / 3 ) );
            if ( $start > 0 )
            {
                // begin at a word
                $space = mb_strpos( $text, ' ', $start, 'UTF-8' );
                if ( $space !== false && $space < $first )
                    $start = $space + 1;
            }
            $passage = mb_substr( $text, $start, self::SNIPPET_LENGTH, 'UTF-8' );
            return ( $start > 0 ? '… ' : '' ) . self::highlight( $passage, $terms ) . ( $start + self::SNIPPET_LENGTH < $length ? ' …' : '' );
        }
        return null;
    }

    // ------------------------------------------------------------------ facets (pure)

    /**
     * @param array[] $rows class (identifier) and section (id) per hit
     * @param string[] $fields class, section
     * @param array $names field => value => name
     * @return array[] SearchFacet, values by count (then by value)
     */
    public static function countFacets( array $rows, array $fields, array $names )
    {
        $facets = array();
        foreach ( $fields as $field )
        {
            $counts = array();
            foreach ( $rows as $row )
            {
                $value = (string)$row[$field];
                $counts[$value] = isset( $counts[$value] ) ? $counts[$value] + 1 : 1;
            }
            $values = array();
            foreach ( $counts as $value => $count )
                $values[] = array( 'value' => (string)$value, 'name' => isset( $names[$field][$value] ) ? (string)$names[$field][$value] : (string)$value, 'count' => $count );
            usort( $values, function ( $a, $b ) { return $b['count'] - $a['count'] ?: strcmp( $a['value'], $b['value'] ); } );
            $facets[] = array( 'field' => $field, 'values' => $values );
        }
        return $facets;
    }

    /**
     * @param array[] $facets expGraphQLRepository::searchFacets()
     * @return array[] SearchFacet
     */
    protected static function namedFacets( array $facets )
    {
        $out = array();
        foreach ( $facets as $facet )
        {
            $values = array();
            foreach ( (array)$facet['values'] as $value )
                $values[] = array( 'value' => (string)$value['value'], 'name' => (string)$value['name'], 'count' => (int)$value['count'] );
            $out[] = array( 'field' => (string)$facet['field'], 'values' => $values );
        }
        return $out;
    }

    /**
     * @return array field => value => name: class names, section names
     */
    protected static function facetNames( expGraphQLRepository $repository )
    {
        $names = array( 'class' => array(), 'section' => array() );
        foreach ( $repository->catalogue()->identifiers() as $identifier )
        {
            $class = $repository->catalogue()->classByIdentifier( $identifier );
            if ( $class !== null )
                $names['class'][$identifier] = isset( $class['name'] ) ? (string)$class['name'] : $identifier;
        }
        foreach ( (array)eZSection::fetchList() as $section )
        {
            if ( $section instanceof eZSection )
                $names['section'][(string)$section->attribute( 'id' )] = (string)$section->attribute( 'name' );
        }
        return $names;
    }

    // ------------------------------------------------------------------ search.suggest

    public static function suggest( array $input, expApiOperationCall $call )
    {
        $text = trim( (string)$input['q'] );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 6;
        $items = array();
        $repository = new expGraphQLRepository( expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public ) );
        $classIds = self::classIds( $repository, array() );
        if ( $classIds && mb_strlen( $text, 'UTF-8' ) >= 2 )
        {
            $ini = eZINI::instance();
            $wildcard = $ini->hasVariable( 'SearchSettings', 'EnableWildcard' ) && $ini->variable( 'SearchSettings', 'EnableWildcard' ) === 'true';
            $minimum = $ini->hasVariable( 'SearchSettings', 'MinCharacterWildcard' ) ? (int)$ini->variable( 'SearchSettings', 'MinCharacterWildcard' ) : 3;
            $result = self::runEngine( expSearchSuggest::searchText( $text, 'auto', $wildcard, $minimum ),
                                       array( 'SearchContentClassID' => $classIds, 'SearchOffset' => 0, 'SearchLimit' => $limit ) );
            foreach ( self::contents( $repository, $result, false ) as $content )
            {
                $location = $content->location();
                $items[] = array( 'text' => $content->name(), 'kind' => 'content', 'nodeId' => $location ? (int)$location->id() : null,
                                  'urlAlias' => $location ? ltrim( (string)$location->urlAlias(), '/' ) : null,
                                  'classIdentifier' => (string)$content->classIdentifier() );
            }
        }
        $phrases = self::phrases( $text, $limit );
        return array( 'query' => $text, 'items' => self::mergeSuggestions( $items, $phrases, $limit ) );
    }

    /**
     * @param array[] $content content suggestions
     * @param string[] $phrases phrases that start like the text, most searched first
     * @param int $limit
     * @return array[] content first, then phrases not already a title, at most $limit
     */
    public static function mergeSuggestions( array $content, array $phrases, $limit )
    {
        $items = array_slice( $content, 0, $limit );
        $seen = array();
        foreach ( $items as $item )
            $seen[mb_strtolower( $item['text'], 'UTF-8' )] = true;
        foreach ( $phrases as $phrase )
        {
            if ( count( $items ) >= $limit )
                break;
            $key = mb_strtolower( $phrase, 'UTF-8' );
            if ( isset( $seen[$key] ) )
                continue;
            $seen[$key] = true;
            $items[] = array( 'text' => $phrase, 'kind' => 'phrase', 'nodeId' => null, 'urlAlias' => null, 'classIdentifier' => null );
        }
        return $items;
    }

    /**
     * @param string $prefix
     * @param int $limit
     * @return string[] logged phrases that start with the prefix and found something, most searched first
     */
    public static function phrases( $prefix, $limit )
    {
        $prefix = trim( (string)$prefix );
        if ( $prefix === '' )
            return array();
        if ( self::$phraseSource !== null )
            $rows = (array)call_user_func( self::$phraseSource, $prefix, $limit );
        else
        {
            $db = eZDB::instance();
            if ( $db->databaseName() === 'mongo' )
                return array();
            $like = $db->escapeString( str_replace( array( '\\', '%', '_' ), array( '\\\\', '\\%', '\\_' ), mb_strtolower( $prefix, 'UTF-8' ) ) );
            $rows = $db->arrayQuery( "SELECT phrase, phrase_count, result_count FROM ezsearch_search_phrase
                                      WHERE phrase LIKE '$like%' AND result_count > 0 ORDER BY phrase_count DESC",
                                     array( 'limit' => (int)$limit, 'offset' => 0 ) );
        }
        $out = array();
        foreach ( (array)$rows as $row )
        {
            if ( isset( $row['phrase'], $row['result_count'] ) && (int)$row['result_count'] > 0 )
                $out[] = (string)$row['phrase'];
        }
        return $out;
    }

    // ------------------------------------------------------------------ search.spell

    /**
     * The engine's own spell checker: ezfind's (the search parameter SpellCheck, its collation). The kernel's engine has
     * none: the answer says supported false and never suggests (a documented no-op).
     */
    public static function spell( array $input, expApiOperationCall $call )
    {
        $text = trim( (string)$input['q'] );
        $solr = self::$speller === null && self::isSolr();
        $answer = array( 'query' => $text, 'engine' => $solr ? 'solr' : 'kernel', 'supported' => false, 'suggestion' => null );
        if ( self::$speller !== null )
        {
            $checked = (array)call_user_func( self::$speller, $text );
            $answer['engine'] = isset( $checked['engine'] ) ? (string)$checked['engine'] : 'kernel';
        }
        else if ( $solr && $text !== '' )
        {
            $result = self::runEngine( $text, array( 'SearchOffset' => 0, 'SearchLimit' => 1, 'SpellCheck' => array( true ) ) );
            $extras = isset( $result['SearchExtras'] ) ? $result['SearchExtras'] : null;
            $collation = is_object( $extras ) && method_exists( $extras, 'attribute' ) ? $extras->attribute( 'spellcheck_collation' ) : null;
            $checked = array( 'supported' => true, 'suggestion' => is_string( $collation ) ? $collation : null );
        }
        else
            $checked = array( 'supported' => false, 'suggestion' => null );
        $answer['supported'] = !empty( $checked['supported'] );
        $answer['suggestion'] = self::correction( $text, isset( $checked['suggestion'] ) ? $checked['suggestion'] : null );
        $call->addTags( array( 'exp-search' ) );
        return $answer;
    }

    /**
     * @return string|null the suggestion when it is one (pure): not empty, not the text itself (case aside)
     */
    public static function correction( $text, $suggestion )
    {
        $suggestion = is_string( $suggestion ) ? trim( $suggestion ) : '';
        if ( $suggestion === '' || mb_strtolower( $suggestion, 'UTF-8' ) === mb_strtolower( trim( (string)$text ), 'UTF-8' ) )
            return null;
        return mb_substr( $suggestion, 0, 200, 'UTF-8' );
    }

    // ------------------------------------------------------------------ search.similar

    /**
     * @return int how many words of a location search.similar searches for (rest.ini [SearchApiSettings] SimilarTerms, 1 to 10)
     */
    public static function similarTerms()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $terms = $ini->hasVariable( 'SearchApiSettings', 'SimilarTerms' ) ? (int)$ini->variable( 'SearchApiSettings', 'SimilarTerms' ) : 5;
        return max( 1, min( 10, $terms ) );
    }

    /**
     * Similar content through the existing search: the telling words of the location (its name and the text fields the
     * request may be answered, expApiOperationCall::showsField()) are searched for one by one with the requester's read
     * rights; a hit scores the weight of every word that found it. Never the location's own object.
     */
    public static function similar( array $input, expApiOperationCall $call )
    {
        $repository = new expGraphQLRepository( expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public ) );
        $node = eZContentObjectTreeNode::fetch( (int)$input['nodeId'] );
        $object = $node instanceof eZContentObjectTreeNode ? $node->object() : null;
        if ( !$object instanceof eZContentObject || !$node->canRead() || !$repository->isExposed( (string)$object->attribute( 'class_identifier' ) ) )
            throw new expApiProblem( 404, 'There is no location ' . (int)$input['nodeId'] . ' this request may read.' );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 5;
        $source = new expGraphQLContent( $object, $node, false );
        $classes = !empty( $input['sameClass'] ) ? array( (string)$object->attribute( 'class_identifier' ) )
                 : ( isset( $input['classes'] ) ? (array)$input['classes'] : array() );
        $answer = array( 'nodeId' => (int)$input['nodeId'], 'terms' => array(), 'hits' => array() );
        $classIds = self::classIds( $repository, $classes );
        $counts = self::wordCounts( array( (string)$source->name() ), self::texts( $source, $call ) );
        $weights = self::termWeights( $counts, self::wordFrequencies( array_keys( $counts ) ), self::similarTerms() );
        $answer['terms'] = array_keys( $weights );
        if ( !$classIds || !$weights )
            return $answer;
        $found = array();
        foreach ( $weights as $term => $weight )
        {
            $result = self::runEngine( $term, array( 'SearchContentClassID' => $classIds, 'SearchOffset' => 0, 'SearchLimit' => 50 ) );
            foreach ( self::contents( $repository, $result, false ) as $content )
            {
                if ( (int)$content->id() === (int)$object->attribute( 'id' ) )
                    continue;
                $id = (int)$content->id();
                if ( !isset( $found[$id] ) )
                    $found[$id] = array( 'content' => $content, 'score' => 0.0, 'order' => count( $found ) );
                $found[$id]['score'] += $weight;
            }
        }
        uasort( $found, function ( $a, $b ) { return $b['score'] <=> $a['score'] ?: $a['order'] - $b['order']; } );
        $terms = array_keys( $weights );
        foreach ( array_slice( $found, 0, $limit, true ) as $entry )
            $answer['hits'][] = self::hit( $entry['content'], $terms, $call );
        $call->addTags( array( 'exp-search' ) );
        return $answer;
    }

    /**
     * @param string[] $names the name of the location (each word counts three times)
     * @param string[] $texts its text fields the request may be answered
     * @return array word => count (pure): lower case, at least four letters, no numbers, no stop words
     */
    public static function wordCounts( array $names, array $texts )
    {
        $counts = array();
        $add = function ( $text, $weight ) use ( &$counts ) {
            foreach ( preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( (string)$text, 'UTF-8' ), -1, PREG_SPLIT_NO_EMPTY ) as $word )
            {
                if ( mb_strlen( $word, 'UTF-8' ) < 4 || preg_match( '/\p{N}/u', $word ) || in_array( $word, self::STOP_WORDS, true ) )
                    continue;
                $counts[$word] = ( isset( $counts[$word] ) ? $counts[$word] : 0 ) + $weight;
            }
        };
        foreach ( $names as $name )
            $add( $name, 3 );
        foreach ( $texts as $text )
            $add( $text, 1 );
        return $counts;
    }

    /**
     * The words to search for (pure): count times rarity (log of the objects of the site per object with the word, where
     * the engine's word list knows it; a word the list knows in no object is dropped: it cannot find anything).
     *
     * @param array $counts word => count
     * @param array|null $frequencies word => objects with it, plus '' => all objects; null: not known (count alone)
     * @param int $limit
     * @return array word => weight, heaviest first, at most $limit
     */
    public static function termWeights( array $counts, $frequencies, $limit )
    {
        $weights = array();
        $total = is_array( $frequencies ) && isset( $frequencies[''] ) ? max( 1, (int)$frequencies[''] ) : 0;
        foreach ( $counts as $word => $count )
        {
            $word = (string)$word;
            if ( $total > 0 )
            {
                $objects = isset( $frequencies[$word] ) ? (int)$frequencies[$word] : 0;
                if ( $objects <= 0 )
                    continue;
                $weights[$word] = round( $count * log( 1 + $total / $objects ), 4 );
            }
            else
                $weights[$word] = (float)$count;
        }
        uksort( $weights, function ( $a, $b ) use ( $weights ) { return $weights[$b] <=> $weights[$a] ?: strcmp( $a, $b ); } );
        return array_slice( $weights, 0, max( 1, (int)$limit ), true );
    }

    /**
     * @param string[] $words
     * @return array|null word => objects with it and '' => all objects, from the kernel engine's word list
     *                    (ezsearch_word); null with another engine or without the table
     */
    protected static function wordFrequencies( array $words )
    {
        if ( self::$wordFrequency !== null )
            return call_user_func( self::$wordFrequency, $words );
        if ( !$words || self::isSolr() )
            return null;
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
            return null;
        // the word list holds words as the engine normalises them (eZSearch::normalizeText())
        $normal = array();
        foreach ( array_slice( $words, 0, 200 ) as $word )
        {
            $normalised = trim( (string)eZSearch::normalizeText( $word ) );
            if ( $normalised !== '' && strpos( $normalised, ' ' ) === false )
                $normal[$word] = $normalised;
        }
        if ( !$normal )
            return null;
        $list = implode( ',', array_map( function ( $word ) use ( $db ) { return "'" . $db->escapeString( $word ) . "'"; }, array_unique( array_values( $normal ) ) ) );
        $rows = $db->arrayQuery( "SELECT word, object_count FROM ezsearch_word WHERE word IN ( $list )" );
        $total = $db->arrayQuery( 'SELECT COUNT(*) AS cnt FROM ezcontentobject WHERE status = 1' );
        if ( !is_array( $rows ) || !is_array( $total ) )
            return null;
        $known = array();
        foreach ( $rows as $row )
            $known[(string)$row['word']] = (int)$row['object_count'];
        $out = array( '' => isset( $total[0]['cnt'] ) ? (int)$total[0]['cnt'] : 0 );
        foreach ( $normal as $word => $normalised )
            $out[$word] = isset( $known[$normalised] ) ? $known[$normalised] : 0;
        return $out;
    }

    // ------------------------------------------------------------------ search.top

    public static function top( array $input, expApiOperationCall $call )
    {
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 20;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $zero = !empty( $input['zeroHits'] );
        $rows = array();
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' || !$zero )
        {
            $rows = (array)eZSearchLog::mostFrequentPhraseArray( array( 'limit' => $zero ? 0 : $limit, 'offset' => $zero ? 0 : $offset ) );
            if ( $zero )
                $rows = array_slice( array_values( array_filter( $rows, function ( $row ) { return (float)$row['result_count'] == 0.0; } ) ), $offset, $limit );
        }
        else
            $rows = $db->arrayQuery( 'SELECT phrase, phrase_count, 0 AS result_count FROM ezsearch_search_phrase WHERE result_count = 0 ORDER BY phrase_count DESC',
                                     array( 'limit' => $limit, 'offset' => $offset ) );
        $items = array();
        foreach ( $rows as $row )
            $items[] = array( 'phrase' => (string)$row['phrase'], 'count' => (int)$row['phrase_count'], 'averageHits' => round( (float)$row['result_count'], 2 ) );
        return array( 'items' => $items );
    }
}

?>
