<?php
/**
 * The controller of the content REST API (/api/content/v1, expContentApiRestProvider) and of the stable address of
 * its OpenAPI document (/api/openapi.json). Reads as the user the REST layer authenticated (an OAuth token, a personal
 * API key with read or graphql:read, or nobody: the anonymous user), with that user's policies.
 *
 * Every 200 answer has a strong ETag (If-None-Match gives 304), X-Exponential-Schema (the hash of the OpenAPI
 * document) and X-Exponential-Cache-Tags; anonymous answers are public for [ContentApiSettings] AnonymousMaxAge
 * seconds, signed-in ones private. Errors are application/problem+json (RFC 9457) with a stable code.
 *
 *   400 bad_request   a parameter is not valid
 *   403 forbidden     the contract is not readable by this request (SchemaAccess)
 *   404 not_found     not there, not readable, or not in the API; disabled: the API is off in this siteaccess
 *   429 rate_limited  over the rate limit of the GraphQL API (one budget for both)
 *
 * @property-read string $identifier the route's :identifier (a class identifier)
 * @property-read string $contentId the route's :contentId
 * @property-read string $remoteId the route's :remoteId
 * @property-read string $locationId the route's :locationId
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApiRestController extends ezpRestMvcController
{
    /** @var expContentApiContext|null */
    protected $context = null;

    /** @var array the rate-limit headers of this request */
    protected $rateHeaders = array();

    /** @var bool the request was signed in (a key, a token) */
    protected $signedIn = false;

    /** @var bool a public request (anonymous, or a public read key): never the internal classes */
    protected $public = true;

    /** @var string|null the hash of the OpenAPI document of the siteaccess */
    protected $schemaHash = null;

    /** @var string|null the OpenAPI document as JSON, without servers */
    protected $schemaJson = null;

    /**
     * Checks that the API is on and the request within its limits, and prepares the context.
     *
     * @param bool $graphql for the SDL of the GraphQL API: on when that API is on
     * @return ezpRestMvcResult|null a refusal, or null to go on
     */
    protected function begin( $graphql = false )
    {
        if ( $graphql ? !expGraphQL::isEnabled() : !expContentApi::isEnabled() )
            return $this->problem( 404, 'disabled', $graphql ? 'The GraphQL API is switched off in this siteaccess.' : 'The content API is switched off in this siteaccess.' );
        $user = eZUser::currentUser();
        $key = class_exists( 'expApiKeyRest' ) ? expApiKeyRest::current() : null;
        if ( $key !== null )
            $mode = expGraphQLContext::AUTH_API_KEY;
        else
            $mode = $user->isAnonymous() ? expGraphQLContext::AUTH_ANONYMOUS : expGraphQLContext::AUTH_TOKEN;
        $this->signedIn = $mode !== expGraphQLContext::AUTH_ANONYMOUS;
        $this->public = !$this->signedIn || ( $key !== null && $key->isPublic() );
        $hit = expGraphQLRateLimiter::hitRequest( $mode, $user, $key !== null ? (int)$key->attribute( 'id' ) : null, $key !== null && $key->isPublic() );
        $this->rateHeaders = $hit === null ? array() : expGraphQLRateLimiter::headers( $hit );
        if ( $hit !== null && !$hit['allowed'] )
            return $this->problem( 429, 'rate_limited', 'Too many requests. Try again later.' );

        $aliases = expContentApi::defaultImageAliases();
        $asked = $this->query( 'imageAliases' );
        if ( $asked !== '' )
        {
            $aliases = array_values( array_unique( array_filter( array_map( 'trim', explode( ',', $asked ) ), 'strlen' ) ) );
            $manager = eZImageManager::factory();
            if ( count( $aliases ) > 10 )
                return $this->problem( 400, 'bad_request', 'At most 10 image aliases.' );
            foreach ( $aliases as $alias )
            {
                if ( $alias !== 'original' && !$manager->hasAlias( $alias ) )
                    return $this->problem( 400, 'bad_request', "There is no image alias $alias (image.ini [AliasSettings] AliasList[])." );
            }
        }
        $language = $this->query( 'lang' );
        if ( $language !== '' && !eZContentLanguage::fetchByLocale( $language ) instanceof eZContentLanguage )
            return $this->problem( 400, 'bad_request', "There is no language $language." );
        // the classes this user may read; a public request never reads the internal ones (one rule with the schema)
        $repository = new expGraphQLRepository( expGraphQLClassCatalogue::cached()->readableBy( $user, $this->public ) );
        $this->context = new expContentApiContext( $repository, expGraphQLContext::requestBaseUrl(), $aliases,
                                                   (string)eZINI::instance( 'rest.ini' )->variable( 'System', 'ApiPrefix' ) );
        $this->context->signedIn = !$this->public && !$user->isAnonymous();
        return null;
    }

    /**
     * @param string $name
     * @return string a query parameter ('' when absent)
     */
    protected function query( $name )
    {
        $get = (array)$this->request->get;
        return isset( $get[$name] ) && is_scalar( $get[$name] ) ? trim( (string)$get[$name] ) : '';
    }

    /**
     * @return string|false the language asked for (lang), false for the siteaccess languages
     */
    protected function language()
    {
        $language = $this->query( 'lang' );
        return $language !== '' ? $language : false;
    }

    /**
     * @return string the hash of the OpenAPI document of the siteaccess
     */
    protected function schemaHash()
    {
        if ( $this->schemaHash === null )
            list( $this->schemaJson, $this->schemaHash ) = expContentApiOpenApi::cachedJson( eZUser::currentUser(), $this->public );
        return $this->schemaHash;
    }

    /**
     * @param int $status
     * @param string $code
     * @param string $detail
     * @return ezpRestMvcResult an application/problem+json answer
     */
    protected function problem( $status, $code, $detail )
    {
        $titles = array( 'bad_request' => 'Bad request', 'unauthorized' => 'Unauthorized', 'forbidden' => 'Forbidden', 'not_found' => 'Not found',
                         'rate_limited' => 'Too many requests', 'disabled' => 'Not found', 'internal' => 'Internal error' );
        $body = json_encode( array( 'type' => 'urn:exponential:problem:' . $code, 'title' => isset( $titles[$code] ) ? $titles[$code] : $code,
                                    'status' => (int)$status, 'detail' => (string)$detail, 'code' => (string)$code ),
                             JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        $result = new ezpRestMvcResult();
        $result->status = new expContentApiRestResponse( $status, $body, array( 'Content-Type' => 'application/problem+json; charset=UTF-8',
                                                                                'Cache-Control' => 'private, no-store' ) + $this->rateHeaders );
        return $result;
    }

    /**
     * A 200 answer with its ETag, or 304 when If-None-Match names it.
     *
     * @param string $body
     * @param string $contentType
     * @param array $tags cache tags
     * @param array $headers more headers
     * @return ezpRestMvcResult
     */
    protected function answer( $body, $contentType = 'application/json; charset=UTF-8', array $tags = array(), array $headers = array() )
    {
        // an ETag in $headers (the version of what the answer is about) is the one If-None-Match compares
        $etag = isset( $headers['ETag'] ) ? (string)$headers['ETag'] : '"' . substr( sha1( $body ), 0, 32 ) . '"';
        unset( $headers['ETag'] );
        $common = array( 'ETag' => $etag,
                         'Cache-Control' => $this->signedIn ? 'private, no-cache'
                                                            : 'public, max-age=' . expContentApi::intSetting( 'AnonymousMaxAge', 60 ),
                         'Vary' => 'Accept-Language, Authorization, X-Siteaccess',
                         'X-Exponential-Schema' => $this->schemaHash() ) + $headers + $this->rateHeaders;
        if ( $tags && class_exists( 'expGraphQLResponseCache' ) )
            $common += expGraphQLResponseCache::cacheTagHeaders( array_values( array_unique( $tags ) ) );
        $result = new ezpRestMvcResult();
        if ( self::etagMatches( isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? (string)$_SERVER['HTTP_IF_NONE_MATCH'] : '', $etag ) )
            $result->status = new expContentApiRestResponse( 304, '', $common );
        else
            $result->status = new expContentApiRestResponse( 200, $body, array( 'Content-Type' => $contentType ) + $common );
        return $result;
    }

    /**
     * @param string $header the If-None-Match header
     * @param string $etag
     * @return bool it names the ETag (weak comparison, as RFC 9110 asks for If-None-Match), or is *
     */
    public static function etagMatches( $header, $etag )
    {
        $header = trim( (string)$header );
        if ( $header === '' )
            return false;
        if ( $header === '*' )
            return true;
        $plain = preg_replace( '#^W/#', '', $etag );
        foreach ( explode( ',', $header ) as $one )
        {
            if ( preg_replace( '#^W/#', '', trim( $one ) ) === $plain )
                return true;
        }
        return false;
    }

    /**
     * @param mixed $value
     * @return string
     */
    protected static function encode( $value )
    {
        return json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
    }

    /**
     * @param expGraphQLContent|null $content
     * @return ezpRestMvcResult
     */
    protected function contentAnswer( $content )
    {
        if ( !$content instanceof expGraphQLContent )
            return $this->problem( 404, 'not_found', 'There is no such content, or it may not be read.' );
        $serializer = new expContentApiSerializer( $this->context );
        $body = self::encode( $serializer->content( $content ) );
        return $this->answer( $body, 'application/json; charset=UTF-8', $this->context->cacheTags() );
    }

    /**
     * @param array $query
     * @return array|ezpRestMvcResult array( limit, offset ) or a refusal
     */
    protected function pageOf( array $query )
    {
        list( $limit, $offset ) = expContentApi::page( $query );
        if ( $limit === null )
            return $this->problem( 400, 'bad_request', $offset );
        return array( $limit, $offset );
    }

    /**
     * @param string $value a comma separated list
     * @return string[]
     */
    protected static function listOf( $value )
    {
        return array_values( array_unique( array_filter( array_map( 'trim', explode( ',', (string)$value ) ), 'strlen' ) ) );
    }

    /**
     * @return array|ezpRestMvcResult array( sortField or null, sortOrder ) or a refusal
     */
    protected function sortOf()
    {
        $sort = strtoupper( $this->query( 'sort' ) );
        $order = strtoupper( $this->query( 'order' ) );
        if ( $sort !== '' && !isset( expGraphQLRepository::SORT_FIELDS[$sort] ) )
            return $this->problem( 400, 'bad_request', 'sort must be one of ' . implode( ', ', array_keys( expGraphQLRepository::SORT_FIELDS ) ) . '.' );
        if ( $order !== '' && $order !== 'ASC' && $order !== 'DESC' )
            return $this->problem( 400, 'bad_request', 'order must be ASC or DESC.' );
        return array( $sort !== '' ? $sort : null, $order !== '' ? $order : 'ASC' );
    }

    /**
     * @param expGraphQLContent[] $items
     * @param int $total
     * @param int $limit
     * @param int $offset
     * @param string $path
     * @return ezpRestMvcResult
     */
    protected function pageAnswer( array $items, $total, $limit, $offset, $path )
    {
        $serializer = new expContentApiSerializer( $this->context );
        $values = array();
        foreach ( $items as $item )
            $values[] = $serializer->content( $item );
        $body = self::encode( $serializer->page( $values, $total, $limit, $offset, $path, (array)$this->request->get ) );
        return $this->answer( $body, 'application/json; charset=UTF-8', $this->context->cacheTags() );
    }

    /**
     * GET /version: the API version, the kernel version and the hashes (for everybody: they show no content).
     */
    public function doVersion()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        $graphqlHash = null;
        $graphqlOn = expGraphQL::isEnabled();
        if ( expGraphQL::loadLibrary() )
            $graphqlHash = expGraphQLSchemaBuilder::fromSettings()->schemaHash();
        $prefix = rtrim( (string)eZINI::instance( 'rest.ini' )->variable( 'System', 'ApiPrefix' ), '/' );
        $base = $this->context->baseUrl . $prefix;
        $body = self::encode( array( 'api' => expContentApi::VERSION, 'apiVersions' => expContentApi::VERSIONS,
                                     'openapi' => array( 'version' => expContentApi::OPENAPI_VERSION, 'url' => $base . '/openapi.json', 'hash' => $this->schemaHash() ),
                                     'schemaHash' => $this->schemaHash(),
                                     'graphql' => array( 'enabled' => $graphqlOn, 'url' => $base . '/graphql', 'sdlUrl' => $base . '/graphql/schema.graphql',
                                                         'schemaHash' => $graphqlHash ),
                                     'kernel' => expContentApi::kernelVersion(), 'siteaccess' => expGraphQL::currentSiteAccess(),
                                     'classes' => count( $this->context->repository->catalogue()->identifiers() ) ) );
        return $this->answer( $body, 'application/json; charset=UTF-8', array( expContentApi::SCHEMA_TAG ) );
    }

    /**
     * GET /openapi.json (and /api/openapi.json): the OpenAPI document.
     */
    public function doOpenapi()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        if ( !expContentApi::schemaReadable( $this->signedIn ) )
            return $this->problem( 403, 'forbidden', 'The schema is readable for signed-in requests only (rest.ini [ContentApiSettings] SchemaAccess).' );
        $this->schemaHash();
        $prefix = rtrim( (string)eZINI::instance( 'rest.ini' )->variable( 'System', 'ApiPrefix' ), '/' );
        $title = (string)eZINI::instance( 'site.ini' )->variable( 'SiteSettings', 'SiteName' );
        $body = expContentApiOpenApi::withServer( $this->schemaJson, $this->context->baseUrl . $prefix . expContentApi::PATH,
                                                  $title !== '' ? $title . ' content API' : '' );
        return $this->answer( $body, 'application/json; charset=UTF-8', array( expContentApi::SCHEMA_TAG ) );
    }

    /**
     * GET /api/graphql/schema.graphql: the schema language of the GraphQL API, with its hash (ETag, X-GraphQL-Schema).
     * Readable as the OpenAPI document is (SchemaAccess).
     */
    public function doSdl()
    {
        if ( ( $refusal = $this->begin( true ) ) !== null )
            return $refusal;
        if ( !expContentApi::schemaReadable( $this->signedIn ) )
            return $this->problem( 403, 'forbidden', 'The schema is readable for signed-in requests only (rest.ini [ContentApiSettings] SchemaAccess).' );
        if ( !expGraphQL::loadLibrary() )
            return $this->problem( 503, 'internal', 'The GraphQL library is not installed.' );
        list( $sdl, $hash ) = expContentApi::graphqlSdl( eZUser::currentUser(), $this->public );
        return $this->answer( $sdl, 'text/plain; charset=UTF-8', array( expContentApi::SCHEMA_TAG ), array( 'X-GraphQL-Schema' => $hash ) );
    }

    /**
     * @param array $class a class of the catalogue
     * @param string $schema its component name
     * @param string $graphql its GraphQL type
     * @return array a ContentClass value
     */
    protected function classValue( array $class, $schema, $graphql )
    {
        $fields = array();
        foreach ( $class['attributes'] as $attribute )
        {
            $options = array();
            foreach ( isset( $attribute['options'] ) ? (array)$attribute['options'] : array() as $id => $name )
                $options[] = array( 'id' => (int)$id, 'name' => (string)$name );
            $fields[] = array( 'identifier' => (string)$attribute['identifier'], 'name' => (string)$attribute['name'],
                               'description' => isset( $attribute['description'] ) && $attribute['description'] !== '' ? (string)$attribute['description'] : null,
                               'datatype' => (string)$attribute['datatype'], 'required' => !empty( $attribute['required'] ),
                               'translatable' => !isset( $attribute['translatable'] ) || $attribute['translatable'],
                               'searchable' => !isset( $attribute['searchable'] ) || $attribute['searchable'], 'options' => $options );
        }
        return array( 'identifier' => (string)$class['identifier'], 'name' => (string)$class['name'],
                      'description' => isset( $class['description'] ) && $class['description'] !== '' ? (string)$class['description'] : null,
                      'schema' => $schema, 'graphqlType' => $graphql, 'container' => !empty( $class['container'] ), 'fields' => $fields,
                      'itemsHref' => $this->context->href( 'classes/' . $class['identifier'] . '/items' ) );
    }

    /**
     * GET /classes: the classes of the API.
     */
    public function doClasses()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        if ( !expContentApi::schemaReadable( $this->signedIn ) )
            return $this->problem( 403, 'forbidden', 'The schema is readable for signed-in requests only (rest.ini [ContentApiSettings] SchemaAccess).' );
        $catalogue = $this->context->repository->catalogue();
        $items = array();
        foreach ( ( new expContentApiOpenApi( $catalogue, expGraphQLNaming::fromSettings() ) )->classNames() as $schema => $info )
            $items[] = $this->classValue( $catalogue->classByIdentifier( $info['identifier'] ), $schema, $info['graphql'] );
        return $this->answer( self::encode( array( 'items' => $items, 'schemaHash' => $this->schemaHash() ) ), 'application/json; charset=UTF-8',
                              array( expContentApi::SCHEMA_TAG ) );
    }

    /**
     * GET /classes/:identifier: one class.
     */
    public function doClass()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        if ( !expContentApi::schemaReadable( $this->signedIn ) )
            return $this->problem( 403, 'forbidden', 'The schema is readable for signed-in requests only (rest.ini [ContentApiSettings] SchemaAccess).' );
        $catalogue = $this->context->repository->catalogue();
        $identifier = (string)$this->identifier;
        foreach ( ( new expContentApiOpenApi( $catalogue, expGraphQLNaming::fromSettings() ) )->classNames() as $schema => $info )
        {
            if ( $info['identifier'] === $identifier )
                return $this->answer( self::encode( $this->classValue( $catalogue->classByIdentifier( $identifier ), $schema, $info['graphql'] ) ),
                                      'application/json; charset=UTF-8', array( expContentApi::SCHEMA_TAG ) );
        }
        return $this->problem( 404, 'not_found', 'There is no such class in the API.' );
    }

    /**
     * GET /classes/:identifier/items: the items of one class below the root of the siteaccess (or parentLocationId).
     */
    public function doClassItems()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        $identifier = (string)$this->identifier;
        if ( $this->context->repository->catalogue()->classByIdentifier( $identifier ) === null )
            return $this->problem( 404, 'not_found', 'There is no such class in the API.' );
        $page = $this->pageOf( (array)$this->request->get );
        if ( !is_array( $page ) )
            return $page;
        $sort = $this->sortOf();
        if ( !is_array( $sort ) )
            return $sort;
        $parentId = $this->query( 'parentLocationId' ) !== '' ? (int)$this->query( 'parentLocationId' )
                                                              : (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'RootNode' );
        $parent = $this->context->repository->locationById( $parentId, $this->language() );
        if ( $parent === null )
            return $this->problem( 404, 'not_found', 'There is no such location, or it may not be read.' );
        $params = array( 'classes' => array( $identifier ), 'depth' => 0,
                         'sortField' => $sort[0] !== null ? $sort[0] : 'PUBLISHED', 'sortOrder' => $sort[0] !== null ? $sort[1] : 'DESC' );
        $items = $this->context->repository->children( $parent, $params + array( 'limit' => $page[0], 'offset' => $page[1] ) );
        $total = $this->context->repository->childrenCount( $parent, $params );
        // a change anywhere below the parent can change the list
        $this->context->addTags( array( 'p' . (int)$parent->id() ) );
        return $this->pageAnswer( $items, $total, $page[0], $page[1], 'classes/' . $identifier . '/items' );
    }

    /**
     * GET /content/:contentId
     */
    public function doContent()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        if ( !ctype_digit( (string)$this->contentId ) )
            return $this->problem( 400, 'bad_request', 'contentId must be a number.' );
        return $this->contentAnswer( $this->context->repository->contentById( (int)$this->contentId, $this->language() ) );
    }

    /**
     * GET /content/remote/:remoteId
     */
    public function doContentByRemoteId()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        return $this->contentAnswer( $this->context->repository->contentByRemoteId( rawurldecode( (string)$this->remoteId ), $this->language() ) );
    }

    /**
     * GET /locations/:locationId
     */
    public function doLocation()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        if ( !ctype_digit( (string)$this->locationId ) )
            return $this->problem( 400, 'bad_request', 'locationId must be a number.' );
        return $this->contentAnswer( $this->context->repository->contentByNodeId( (int)$this->locationId, $this->language() ) );
    }

    /**
     * GET /locations/:locationId/children
     */
    public function doChildren()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        if ( !ctype_digit( (string)$this->locationId ) )
            return $this->problem( 400, 'bad_request', 'locationId must be a number.' );
        $page = $this->pageOf( (array)$this->request->get );
        if ( !is_array( $page ) )
            return $page;
        $sort = $this->sortOf();
        if ( !is_array( $sort ) )
            return $sort;
        $depth = $this->query( 'depth' ) !== '' ? (int)$this->query( 'depth' ) : 1;
        if ( $depth < 1 || $depth > 10 )
            return $this->problem( 400, 'bad_request', 'depth must be 1 to 10.' );
        $location = $this->context->repository->locationById( (int)$this->locationId, $this->language() );
        if ( $location === null )
            return $this->problem( 404, 'not_found', 'There is no such location, or it may not be read.' );
        $params = array( 'classes' => self::listOf( $this->query( 'class' ) ), 'depth' => $depth,
                         'sortField' => $sort[0], 'sortOrder' => $sort[1] );
        $items = $this->context->repository->children( $location, $params + array( 'limit' => $page[0], 'offset' => $page[1] ) );
        $total = $this->context->repository->childrenCount( $location, $params );
        // the tags of a list below a location, as the GraphQL API names them: pl<parent>, and p<parent> when deeper
        $this->context->addTags( $depth > 1 ? array( 'pl' . (int)$location->id(), 'p' . (int)$location->id() ) : array( 'pl' . (int)$location->id() ) );
        return $this->pageAnswer( $items, $total, $page[0], $page[1], 'locations/' . (int)$location->id() . '/children' );
    }

    /**
     * GET /resolve?urlAlias=/about/company: the content at a URL alias. path is the old name of urlAlias, deprecated
     * since 6.0.15 (a parameter named path collided with the request path in generated clients); urlAlias wins.
     */
    public function doResolve()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        $path = $this->query( 'urlAlias' );
        if ( $path === '' )
            $path = $this->query( 'path' );
        if ( $path === '' )
            return $this->problem( 400, 'bad_request', 'urlAlias is required (/ for the root).' );
        return $this->contentAnswer( $this->context->repository->contentByUrlAlias( $path, $this->language() ) );
    }

    /**
     * GET /search?q=
     */
    public function doSearch()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        $text = $this->query( 'q' );
        if ( $text === '' )
            return $this->problem( 400, 'bad_request', 'q is required.' );
        $page = $this->pageOf( (array)$this->request->get );
        if ( !is_array( $page ) )
            return $page;
        $params = array( 'text' => $text, 'classes' => self::listOf( $this->query( 'class' ) ), 'limit' => $page[0], 'offset' => $page[1] );
        if ( $this->query( 'parentLocationId' ) !== '' )
            $params['subtree'] = array( (int)$this->query( 'parentLocationId' ) );
        if ( $this->language() !== false )
            $params['language'] = $this->language();
        $found = $this->context->repository->search( $params );
        $this->context->addTags( array( 'dq' ) );
        return $this->pageAnswer( $found['items'], (int)$found['count'], $page[0], $page[1], 'search' );
    }
}

?>
