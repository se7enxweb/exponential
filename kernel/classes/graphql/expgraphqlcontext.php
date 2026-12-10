<?php
/**
 * One GraphQL request: who asks (the user, and how the request was signed in), where (the siteaccess and the
 * address the URLs of the answer start with), the content it reads (the repository) and an id for the request.
 * Made for each request and never kept: a persistent worker (Velocity) starts every request with a new one.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLContext
{
    /** How a request was signed in: none (the anonymous user), an OAuth token, a personal API key, a session
     * cookie of the web interface, or the console (exp:graphql:query). */
    const AUTH_ANONYMOUS = 'anonymous';
    const AUTH_TOKEN = 'token';
    const AUTH_API_KEY = 'apikey';
    const AUTH_SESSION = 'session';
    const AUTH_CONSOLE = 'console';

    /** @var eZUser|null */
    public $user;

    /** @var string one of the AUTH_* constants */
    public $authMode;

    /** @var expGraphQLRepository */
    public $repository;

    /** @var string scheme and host the URLs of the answer start with ('' for addresses from the root) */
    public $baseUrl;

    /** @var string */
    public $requestId;

    /**
     * @param eZUser|null $user
     * @param string $authMode
     * @param expGraphQLRepository $repository
     * @param string $baseUrl
     */
    public function __construct( $user, $authMode, expGraphQLRepository $repository, $baseUrl = '' )
    {
        $this->user = $user;
        $this->authMode = $user instanceof eZUser && $user->isAnonymous() && $authMode !== self::AUTH_CONSOLE ? self::AUTH_ANONYMOUS : (string)$authMode;
        $this->repository = $repository;
        $this->baseUrl = rtrim( (string)$baseUrl, '/' );
        $this->requestId = self::newRequestId();
    }

    /** @var int|null the id of the personal API key the request was signed in with */
    public $apiKeyId = null;

    /** @var string[]|null the scopes of that key (graphql:read, graphql:write ...) */
    public $apiKeyScopes = null;

    /** @var string[]|null the siteaccesses that key is limited to (empty: every siteaccess) */
    public $apiKeySiteAccesses = null;

    /** @var bool that key is a public read key (its rate limit: graphql.ini RateLimitPublicKey) */
    public $apiKeyPublic = false;

    /** @var string|null GET or POST: the HTTP method of the request (null: the console) */
    public $httpMethod = null;

    /** @var bool the request came to the session end point (<siteaccess>/graphql/query): accountForms answers only there */
    public $sessionEndpoint = false;

    /** @var bool a request of a session sent the form token of the session (X-CSRF-Token): it may run mutations */
    public $formTokenChecked = false;

    /**
     * @var bool the request came through the session end point graphql/query with the visitor's web session, also for
     *           an anonymous visitor (whose authMode is anonymous): the basket of the set commerce is then the session's
     *           own basket, the one the site's shop pages show (expApiBasket::forWebSession())
     */
    public $webSession = false;

    /** @var string|null query, mutation or subscription: the operation the request runs, once it is known */
    public $operationType = null;

    /** @var expGraphQLWriter|null how mutations change content, made when first asked for */
    public $writer = null;

    /** @var callable|null function( string $name, array $data ): string|null, records a mutation (null: expAudit) */
    public $auditor = null;

    /** @var callable|null function(): void, expires the response cache after a mutation (null: the installation's) */
    public $cacheExpirer = null;

    /** @var expGraphQLPreviewToken|null the preview tokens (null: the installation's) */
    public $previewTokens = null;

    /** The most purge tags an answer names; with more, it names only ez-all (every change purges it). */
    const MAX_CACHE_TAGS = 500;

    /** @var array tag => true: the purge tags of what the answer shows (noteContent(), noteCacheTags()) */
    protected $cacheTags = array();

    /** @var bool a content of the answer could not name its tags */
    protected $cacheTagsUnknown = false;

    /** @var int|null the most seconds the response cache may keep the answer (limitCacheLifetime()); null: no limit */
    protected $cacheLifetime = null;

    /**
     * Notes the purge tags of a content the answer shows (its object, class, section, location, parent and path).
     *
     * @param mixed $content
     */
    public function noteContent( $content )
    {
        if ( !$content instanceof expGraphQLContent )
            return;
        try
        {
            $this->noteCacheTags( $content->cacheTags() );
        }
        catch ( Throwable $e )
        {
            // a content that cannot name its tags is answered all the same; the answer then names ez-all only
            $this->cacheTagsUnknown = true;
        }
    }

    /**
     * @param string[] $tags purge tags of what the answer shows: lower-case letters and dashes, digits at the end
     */
    /**
     * Limits how long the response cache keeps the answer: for what can change without the expiry of the cache (a
     * publish), such as the layout the rules give a page. The shortest limit of a request counts.
     *
     * @param int $seconds 0 or less: no limit
     */
    public function limitCacheLifetime( $seconds )
    {
        $seconds = (int)$seconds;
        if ( $seconds > 0 && ( $this->cacheLifetime === null || $seconds < $this->cacheLifetime ) )
            $this->cacheLifetime = $seconds;
    }

    /**
     * @return int|null the most seconds the response cache may keep the answer; null: no limit
     */
    public function cacheLifetime()
    {
        return $this->cacheLifetime;
    }

    public function noteCacheTags( array $tags )
    {
        foreach ( $tags as $tag )
        {
            if ( is_string( $tag ) && preg_match( '/^[a-z-]+\d*$/', $tag ) )
                $this->cacheTags[$tag] = true;
        }
    }

    /**
     * The purge tags of the answer, ez-all first (as the pages of the HTTP cache): only ez-all when there are more than
     * MAX_CACHE_TAGS, or when a content could not name its own.
     *
     * @return string[]
     */
    public function cacheTags()
    {
        $tags = $this->cacheTags;
        unset( $tags['ez-all'] );
        if ( $this->cacheTagsUnknown || count( $tags ) > self::MAX_CACHE_TAGS )
            return array( 'ez-all' );
        return array_merge( array( 'ez-all' ), array_keys( $tags ) );
    }

    /**
     * @return expGraphQLWriter
     */
    public function writer()
    {
        if ( $this->writer === null )
            $this->writer = new expGraphQLWriter( $this->repository, $this->repository->catalogue(), $this->user );
        return $this->writer;
    }

    /**
     * @return expGraphQLPreviewToken|null
     */
    public function previewTokens()
    {
        if ( $this->previewTokens === null )
            $this->previewTokens = expGraphQLPreviewToken::fromSettings();
        return $this->previewTokens;
    }

    /**
     * Records an event of a mutation in the audit (begin, end, or a whole refused one).
     *
     * @param string $action begin, end or event
     * @param string $name the audit name (content.graphql.mutation ...)
     * @param array $data
     * @param string|null $id the event begin() made (end)
     * @return string|null
     */
    public function audit( $action, $name, array $data, $id = null )
    {
        if ( $this->auditor !== null )
            return call_user_func( $this->auditor, $action, $name, $data, $id );
        if ( !class_exists( 'expAudit' ) )
            return null;
        if ( $action === 'begin' )
            return expAudit::begin( $name, $data );
        if ( $action === 'end' )
            return expAudit::end( $id, $data );
        return expAudit::event( $name, $data );
    }

    /**
     * Expires the response cache: a mutation changed content that cached answers may show.
     */
    public function expireCache()
    {
        if ( $this->cacheExpirer !== null )
            call_user_func( $this->cacheExpirer );
        else
            expGraphQLResponseCache::expireIfAvailable();
    }

    /** @var string|null the rights of the user as a hash (expGraphQLResponseCache::roleHash()), made when first asked for */
    public $roleHash = null;

    /**
     * @return string the rights of the user as a hash: what the answers of persisted queries are kept by
     */
    public function roleHash()
    {
        if ( $this->roleHash === null )
            $this->roleHash = $this->user instanceof eZUser ? expGraphQLResponseCache::roleHash( $this->user ) : '';
        return $this->roleHash;
    }

    /** @var expGraphQLBatchLoader[] kind => loader, made when first asked for */
    protected $loaders = array();

    /**
     * The batch loader of this request for a kind of value (expGraphQLBatchLoader): the keys a level of the query
     * asks for are fetched together, and a key once fetched is answered from memory.
     *
     *   names            object id => the object's name (owners)
     *   content          object id => expGraphQLContent at its main location (relations)
     *   node             node id => expGraphQLContent at that location (parents)
     *
     * A schema extension names a kind of its own and gives its batch function the first time it asks.
     *
     * @param string $kind
     * @param string|false $language the translation content is read in (content, node)
     * @param callable|null $batch function( array $keys ): array key => value, for a kind of a schema extension
     * @return expGraphQLBatchLoader
     */
    public function loader( $kind, $language = false, $batch = null )
    {
        $key = $kind . '|' . (string)$language;
        if ( !isset( $this->loaders[$key] ) )
        {
            $repository = $this->repository;
            switch ( $kind )
            {
                case 'names':
                    $batch = function ( array $ids ) use ( $repository ) { return $repository->objectNames( $ids ); };
                    break;
                case 'content':
                    $batch = function ( array $ids ) use ( $repository, $language ) { return $repository->relatedList( $ids, $language ); };
                    break;
                case 'node':
                    $batch = function ( array $ids ) use ( $repository, $language ) { return $repository->contentByNodeIdList( $ids, $language ); };
                    break;
                default:
                    if ( !is_callable( $batch ) )
                        throw new InvalidArgumentException( "No GraphQL loader $kind" );
            }
            $this->loaders[$key] = new expGraphQLBatchLoader( $batch );
        }
        return $this->loaders[$key];
    }

    /**
     * @return array kind => array( batches, keys ): what the loaders of this request fetched
     */
    public function loaderStats()
    {
        $stats = array();
        foreach ( $this->loaders as $key => $loader )
            $stats[$key] = array( 'batches' => $loader->batches, 'keys' => $loader->keys );
        return $stats;
    }

    /**
     * @return bool the request was signed in (a token, a key, a session or the console), not anonymous
     */
    public function isSignedIn()
    {
        return $this->authMode !== self::AUTH_ANONYMOUS;
    }

    /**
     * @return bool a public request: anonymous, or signed in with a public read key (it never sees internal classes)
     */
    public function isPublic()
    {
        return $this->authMode === self::AUTH_ANONYMOUS || !empty( $this->apiKeyPublic );
    }

    /**
     * @return bool introspection is allowed for this request (graphql.ini [GraphQLSettings] Introspection)
     */
    public function allowsIntrospection()
    {
        $setting = (string)expGraphQL::setting( 'Introspection', 'signed-in' );
        if ( $setting === 'enabled' )
            return true;
        if ( $setting === 'disabled' )
            return $this->authMode === self::AUTH_CONSOLE;
        return $this->isSignedIn();
    }

    /**
     * @param string $path an address from the root of the site, or a path of the installation (var/...)
     * @return string the address with the base URL in front
     */
    public function absoluteUrl( $path )
    {
        $path = (string)$path;
        if ( $path === '' || preg_match( '#^[a-z][a-z0-9+.-]*://#i', $path ) )
            return $path;
        return $this->baseUrl . '/' . ltrim( $path, '/' );
    }

    /**
     * The address a site URL (a URL alias, a module view) gets in the current siteaccess (eZURI::transformURI()).
     *
     * @param string $url about/company, content/download/1/2
     * @return string
     */
    public function siteUrl( $url )
    {
        $url = '/' . ltrim( (string)$url, '/' );
        eZURI::transformURI( $url, false, 'relative' );
        return $this->absoluteUrl( $url );
    }

    /**
     * @return string the scheme and host of the current HTTP request, '' on the console
     */
    public static function requestBaseUrl()
    {
        if ( PHP_SAPI === 'cli' && !isset( $_SERVER['HTTP_HOST'] ) )
            return '';
        return rtrim( (string)eZSys::serverURL(), '/' );
    }

    /**
     * @return string 16 hexadecimal digits
     */
    public static function newRequestId()
    {
        try
        {
            return bin2hex( random_bytes( 8 ) );
        }
        catch ( Exception $e )
        {
            return substr( sha1( uniqid( '', true ) ), 0, 16 );
        }
    }
}

?>
