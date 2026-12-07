<?php
/**
 * The set cache (doc/eng-us/headless/cache.md): the state of Exponential's own HTTP caches and purging them by the cache
 * tags the API and the pages send (X-Exponential-Cache-Tags: c<object>, l<node>, pl<parent>, p<path node>, dq ...).
 *
 *   GET  /api/content/v1/cache/status   cacheStatus   the role-aware HTTP cache and the API's response cache
 *   POST /api/content/v1/cache/purge    cachePurge    purge by tags, or everything; dryRun reports only
 *
 * For setup/managecache, never a public request; purging needs an API key's scope cache. The role-aware HTTP cache
 * purges by tag; the API's response cache (persisted GraphQL queries) has no tags and is expired as a whole when a
 * purge names any tag. A CDN in front of the site purges on the events of the journal (webhooks, the set events) as
 * before; this set purges what Exponential keeps itself.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiCacheOperations implements expApiOperationProvider
{
    /** A cache tag: c12, l61, pl60, p2, dq, ez-all, or a package's (letters, digits, - _ :) */
    const TAG_PATTERN = '^[a-z][a-z0-9_:-]{0,63}$';

    /** @var array|null tests: function names => callables replacing the kernel's caches (httpPurgeTags, httpPurgeAll, responseExpire, httpStats, responseStats) */
    public static $caches = null;

    public function set()
    {
        return 'cache';
    }

    public function description()
    {
        return 'Exponential\'s own HTTP caches: their state, and purging them by cache tag.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'ezpHttpCacheListener' ) || class_exists( 'expGraphQLResponseCache' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $bool = array( 'type' => 'boolean' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        return array(
            'CacheHttp' => array( 'type' => 'object', 'required' => array( 'enabled', 'hits', 'misses', 'stores', 'servers', 'since' ),
                                  'properties' => array( 'enabled' => array( 'type' => 'boolean', 'description' => 'httpcache.ini [HttpCacheSettings] Enabled.' ),
                                                         'hits' => $int, 'misses' => $int, 'stores' => $int, 'servers' => $int, 'since' => $nullableString ) ),
            'CacheResponses' => array( 'type' => 'object', 'required' => array( 'entries', 'bytes', 'expiredAt' ),
                                       'properties' => array( 'entries' => $int, 'bytes' => $int, 'expiredAt' => $nullableString ) ),
            'CacheStatus' => array( 'type' => 'object', 'required' => array( 'http', 'responses' ),
                                    'properties' => array( 'http' => array( '$ref' => '#/components/schemas/CacheHttp' ),
                                                           'responses' => array( '$ref' => '#/components/schemas/CacheResponses' ) ) ),
            'CachePurge' => array( 'type' => 'object', 'required' => array( 'dryRun', 'all', 'tags', 'http', 'responses' ),
                                   'properties' => array( 'dryRun' => $bool, 'all' => $bool,
                                                          'tags' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
                                                          'http' => array( 'type' => 'string', 'enum' => array( 'tags', 'all', 'none', 'off' ),
                                                                           'description' => 'What the HTTP cache purged (off: it is switched off).' ),
                                                          'responses' => array( 'type' => 'string', 'enum' => array( 'expired', 'none' ),
                                                                                'description' => 'The response cache is expired as a whole when a purge names any tag.' ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'cache.status', 'http' => array( 'GET', '/status' ), 'summary' => 'The role-aware HTTP cache (hits, misses, stores) and the API\'s response cache.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/CacheStatus' ), 'policy' => array( 'setup', 'managecache' ), 'internal' => true,
                   'handler' => array( __CLASS__, 'status' ) ),
            array( 'id' => 'cache.purge', 'kind' => 'mutation', 'http' => array( 'POST', '/purge' ),
                   'summary' => 'Purges Exponential\'s HTTP caches by cache tags (or all); dryRun only reports what would be purged.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'tags' => array( 'type' => 'array', 'maxItems' => 500, 'items' => array( 'type' => 'string', 'pattern' => self::TAG_PATTERN ) ),
                       'all' => array( 'type' => 'boolean', 'default' => false ),
                       'dryRun' => array( 'type' => 'boolean', 'default' => false ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/CachePurge' ), 'policy' => array( 'setup', 'managecache' ), 'scope' => 'cache', 'internal' => true,
                   'handler' => array( __CLASS__, 'purge' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * What a purge does (pure).
     *
     * @param string[] $tags
     * @param bool $all
     * @param bool $httpEnabled
     * @return array( http: tags|all|none|off, responses: expired|none, tags: the tags, unique, ez-all making it all )
     */
    public static function plan( array $tags, $all, $httpEnabled )
    {
        $tags = array_values( array_unique( array_map( 'strval', $tags ) ) );
        if ( in_array( 'ez-all', $tags, true ) )
            $all = true;
        if ( $all )
            $tags = array();
        $http = !$httpEnabled ? 'off' : ( $all ? 'all' : ( $tags ? 'tags' : 'none' ) );
        return array( 'http' => $http, 'responses' => $all || $tags ? 'expired' : 'none', 'tags' => $tags, 'all' => (bool)$all );
    }

    // ------------------------------------------------------------------ handlers

    protected static function call( $name, array $arguments = array() )
    {
        if ( self::$caches !== null && isset( self::$caches[$name] ) )
            return call_user_func_array( self::$caches[$name], $arguments );
        switch ( $name )
        {
            case 'httpEnabled':
                return eZINI::instance( 'httpcache.ini' )->variable( 'HttpCacheSettings', 'Enabled' ) === 'enabled';
            case 'httpPurgeTags':
                return ezpHttpCacheListener::purgeTags( $arguments[0] );
            case 'httpPurgeAll':
                return ezpHttpCacheListener::purgeAll();
            case 'httpStats':
                $contract = ezpHttpCacheListener::contract();
                return $contract ? $contract->statistics() : null;
            case 'responseExpire':
                return class_exists( 'expGraphQLResponseCache' ) ? expGraphQLResponseCache::forInstallation()->expire() : null;
            case 'responseStats':
                return class_exists( 'expGraphQLResponseCache' ) ? expGraphQLResponseCache::forInstallation()->stats() : array();
        }
        return null;
    }

    public static function status( array $input, expApiOperationCall $call )
    {
        $stats = (array)self::call( 'httpStats' );
        $responses = (array)self::call( 'responseStats' );
        return array( 'http' => array( 'enabled' => (bool)self::call( 'httpEnabled' ), 'hits' => (int)( $stats['hits'] ?? 0 ), 'misses' => (int)( $stats['misses'] ?? 0 ),
                                       'stores' => (int)( $stats['stores'] ?? 0 ), 'servers' => (int)( $stats['servers'] ?? 0 ),
                                       'since' => !empty( $stats['since'] ) ? gmdate( 'c', (int)$stats['since'] ) : null ),
                      'responses' => array( 'entries' => (int)( $responses['entries'] ?? 0 ), 'bytes' => (int)( $responses['bytes'] ?? 0 ),
                                            'expiredAt' => !empty( $responses['expiredAt'] ) ? gmdate( 'c', (int)$responses['expiredAt'] ) : null ) );
    }

    public static function purge( array $input, expApiOperationCall $call )
    {
        $plan = self::plan( isset( $input['tags'] ) ? (array)$input['tags'] : array(), !empty( $input['all'] ), (bool)self::call( 'httpEnabled' ) );
        if ( !$plan['all'] && !$plan['tags'] )
            throw new expApiProblem( 422, 'Name the tags to purge, or all: true.', 'invalid' );
        $dryRun = !empty( $input['dryRun'] );
        $start = microtime( true );
        if ( !$dryRun )
        {
            if ( $plan['http'] === 'all' )
                self::call( 'httpPurgeAll' );
            else if ( $plan['http'] === 'tags' )
                self::call( 'httpPurgeTags', array( $plan['tags'] ) );
            if ( $plan['responses'] === 'expired' )
                self::call( 'responseExpire' );
            // audited as every cache clear is (system.cache.clear, how purge)
            if ( class_exists( 'eZCache' ) )
                eZCache::auditCleared( $plan['all'] ? 'all' : 'purge', $plan['all'] ? array() : array_slice( $plan['tags'], 0, 50 ), array(), $start );
        }
        return array( 'dryRun' => $dryRun ) + $plan;
    }
}

?>
