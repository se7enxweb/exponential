<?php
/**
 * The response cache of the GraphQL API (doc/eng-us/features/6.0/graphql.md, "Speed"): the key of an anonymous GET
 * made from the raw request, entries with their expiry and lifetime, the early answer of index_rest.php (with its
 * rate limit and 304), and the end point's answer: MISS, then HIT with the same body, BYPASS for what must not be
 * kept, an ETag and 304 for every answer. No database: fixture content (expGraphQLSchemaTest) and directories of
 * their own under var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expGraphQLSchemaTest.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLResponseCacheTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    protected $dir;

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
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/expgraphqlcache-' . getmypid() . '-' . mt_rand();
    }

    protected function tearDown(): void
    {
        self::removeTree( $this->dir );
    }

    protected static function removeTree( $dir )
    {
        if ( !is_dir( $dir ) )
            return;
        foreach ( (array)scandir( $dir ) as $entry )
        {
            if ( $entry === '.' || $entry === '..' )
                continue;
            is_dir( "$dir/$entry" ) ? self::removeTree( "$dir/$entry" ) : unlink( "$dir/$entry" );
        }
        rmdir( $dir );
    }

    protected static function get( array $extra = array() )
    {
        return $extra + array( 'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/api/graphql?id=home', 'QUERY_STRING' => 'id=home',
                               'HTTP_HOST' => 'example.com', 'HTTPS' => 'on', 'REMOTE_ADDR' => '192.0.2.1' );
    }

    public function testTheKeyOfAnAnonymousGetComesFromTheRawRequest()
    {
        $key = expGraphQLResponseCache::anonymousKey( self::get() );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{40}$/', $key );
        $this->assertSame( $key, expGraphQLResponseCache::anonymousKey( self::get( array( 'REMOTE_ADDR' => '192.0.2.2', 'HTTP_COOKIE' => 'x=1' ) ) ),
                           'the address and cookies do not change the answer' );
        foreach ( array( array( 'HTTP_HOST' => 'other.example.com' ), array( 'HTTPS' => '' ), array( 'HTTP_X_SITEACCESS' => 'admin' ),
                         array( 'QUERY_STRING' => 'id=home&variables=%7B%7D', 'REQUEST_URI' => '/api/graphql?id=home&variables=%7B%7D' ) ) as $change )
            $this->assertNotSame( $key, expGraphQLResponseCache::anonymousKey( self::get( $change ) ), json_encode( $change ) );
        $this->assertNotSame( $key, expGraphQLResponseCache::anonymousKey( self::get( array( 'HTTP_ORIGIN' => 'https://app.example.com' ) ) ), 'a CORS request has its own answer' );
        foreach ( array( array( 'REQUEST_METHOD' => 'POST' ), array( 'HTTP_AUTHORIZATION' => 'Bearer x' ), array( 'HTTP_X_API_KEY' => 'k' ),
                         array( 'PHP_AUTH_USER' => 'staff' ),
                         array( 'QUERY_STRING' => 'query=%7Ba%7D', 'REQUEST_URI' => '/api/graphql?query=%7Ba%7D' ),
                         array( 'REQUEST_URI' => '/api/ezp/v2/content?id=home' ) ) as $change )
            $this->assertNull( expGraphQLResponseCache::anonymousKey( self::get( $change ) ), json_encode( $change ) );
        $this->assertNotNull( expGraphQLResponseCache::anonymousKey( self::get( array( 'QUERY_STRING' => 'extensions=%7B%7D', 'REQUEST_URI' => '/site/api/graphql/?extensions=%7B%7D' ) ) ) );
    }

    protected static function post( array $extra = array() )
    {
        return $extra + array( 'REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/api/graphql', 'QUERY_STRING' => '', 'CONTENT_TYPE' => 'application/json',
                               'HTTP_HOST' => 'example.com', 'HTTPS' => 'on', 'REMOTE_ADDR' => '192.0.2.1' );
    }

    public function testTheKeyOfAPostComesFromThePersistedQueryOfItsBody()
    {
        $body = '{"id":"home","variables":{"n":5},"operationName":"Home"}';
        $fields = expGraphQLResponseCache::persistedFields( 'application/json; charset=utf-8', $body );
        $this->assertSame( array( 'id' => 'home', 'persistedHash' => null, 'variables' => array( 'n' => 5 ), 'operationName' => 'Home' ), $fields );
        $key = expGraphQLResponseCache::anonymousKey( self::post(), $fields );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{40}$/', $key );
        // the kernel reads the same body with parseHttpRequest(): the same key, so the early answer finds its entries
        $this->assertSame( $key, expGraphQLResponseCache::anonymousKey( self::post(), expGraphQLServer::parseHttpRequest( 'POST', 'application/json', $body, array(), array() ) ) );
        $this->assertSame( $key, expGraphQLResponseCache::anonymousKey( self::post(), expGraphQLResponseCache::persistedFields( '', '{"variables":"{\"n\":5}","operationName":"Home","id":"home"}' ) ),
                           'variables as a JSON string, no content type' );
        foreach ( array( '{"id":"home","variables":{"n":6},"operationName":"Home"}', '{"id":"other","variables":{"n":5},"operationName":"Home"}',
                         '{"id":"home","variables":{"n":5}}' ) as $other )
            $this->assertNotSame( $key, expGraphQLResponseCache::anonymousKey( self::post(), expGraphQLResponseCache::persistedFields( 'application/json', $other ) ), $other );
        $this->assertNotSame( $key, expGraphQLResponseCache::anonymousKey( self::post( array( 'HTTP_X_SITEACCESS' => 'admin' ) ), $fields ) );
        $this->assertNotSame( expGraphQLResponseCache::anonymousKey( self::get() ), expGraphQLResponseCache::anonymousKey( self::post(), array( 'id' => 'home' ) ), 'a GET and a POST' );
        $this->assertNull( expGraphQLResponseCache::anonymousKey( self::post() ), 'a POST without its body' );
        $this->assertNull( expGraphQLResponseCache::anonymousKey( self::post(), array( 'query' => '{ a }' ) ), 'an ad-hoc query is never cached' );
        $this->assertNull( expGraphQLResponseCache::anonymousKey( self::post( array( 'HTTP_AUTHORIZATION' => 'Bearer x' ) ), $fields ) );
        $this->assertNotNull( expGraphQLResponseCache::signedInKey( self::post( array( 'HTTP_AUTHORIZATION' => 'Bearer x' ) ), 'r', $fields ) );

        // Apollo's hash: with the text only when the text is what the hash says (else the kernel refuses it)
        $query = '{ node(id: 2) { name } }';
        $hash = hash( 'sha256', $query );
        $apollo = array( 'extensions' => array( 'persistedQuery' => array( 'version' => 1, 'sha256Hash' => strtoupper( $hash ) ) ) );
        $this->assertSame( $hash, expGraphQLResponseCache::persistedFields( 'application/json', json_encode( $apollo ) )['persistedHash'] );
        $this->assertSame( $hash, expGraphQLResponseCache::persistedFields( 'application/json', json_encode( $apollo + array( 'query' => $query ) ) )['persistedHash'] );
        $this->assertNull( expGraphQLResponseCache::persistedFields( 'application/json', json_encode( $apollo + array( 'query' => '{ other }' ) ) ) );
        foreach ( array( array( 'application/json', '{"query":"{ a }"}' ), array( 'application/json', '{nope' ), array( 'application/json', '"home"' ),
                         array( 'application/x-www-form-urlencoded', 'id=home' ), array( 'application/graphql', '{ a }' ),
                         array( 'application/json', '{"id":"home","variables":"{nope"}' ) ) as $case )
            $this->assertNull( expGraphQLResponseCache::persistedFields( $case[0], $case[1] ), json_encode( $case ) );
    }

    public function testTheEarlyAnswerServesACachedPost()
    {
        $root = $this->dir . '/root';
        $cache = new expGraphQLResponseCache( expGraphQLResponseCache::directoryOf( $root ) );
        $store = new expGraphQLPersistedQueries( $this->dir . '/store' );
        $store->store( '{ node(id: 2) { name } }', 'home' );
        $body = '{"id":"home"}';
        $server = self::post( array( 'CONTENT_LENGTH' => (string)strlen( $body ) ) );
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, $server, $body ), 'nothing cached yet' );

        $request = expGraphQLServer::parseHttpRequest( 'POST', 'application/json', $body, array(), array() );
        $miss = self::respondWith( $cache, $store, expGraphQLContext::AUTH_ANONYMOUS, $request, $server );
        $this->assertSame( 'MISS', $miss['headers']['X-GraphQL-Cache'] );
        ob_start();
        $served = expGraphQLResponseCache::serveEarly( $root, $server, $body );
        $this->assertSame( $miss['body'], ob_get_clean() );
        $this->assertTrue( $served );
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, $server, '{"id":"home","variables":{"n":1}}' ), 'other variables: the kernel answers' );
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, self::post( array( 'CONTENT_TYPE' => 'application/x-www-form-urlencoded' ) ), 'id=home' ),
                            'a form is read by the kernel' );

        // with credentials: once the kernel checked them, as for a GET
        $signed = self::post( array( 'HTTP_AUTHORIZATION' => 'Bearer abc123' ) );
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, $signed, $body ) );
        $token = self::respondWith( $cache, $store, expGraphQLContext::AUTH_TOKEN, $request, $signed );
        $this->assertSame( 'MISS', $token['headers']['X-GraphQL-Cache'] );
        ob_start();
        $this->assertTrue( expGraphQLResponseCache::serveEarly( $root, $signed, $body ) );
        $this->assertSame( $token['body'], ob_get_clean() );
        $cache->forgetCredentials();
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, $signed, $body ), 'a key was revoked, a role changed' );
    }

    public function testAMutationIsNeverKept()
    {
        $data = array( 'data' => array( 'a' => 1 ) );
        $this->assertTrue( expGraphQLResponseCache::storable( $data, '{ a }', false ) );
        $this->assertTrue( expGraphQLResponseCache::storable( $data, 'query Home { a }', false ) );
        $this->assertFalse( expGraphQLResponseCache::storable( $data, 'mutation { a }', false ), 'served from the cache, a mutation would not run' );
        $this->assertFalse( expGraphQLResponseCache::storable( $data, 'subscription { a }', false ) );
        $document = 'query Read { a } mutation Write { a }';
        $this->assertTrue( expGraphQLResponseCache::storable( $data, $document, false, 'Read' ) );
        $this->assertFalse( expGraphQLResponseCache::storable( $data, $document, false, 'Write' ) );
        $this->assertFalse( expGraphQLResponseCache::storable( $data, $document, false ), 'no operation chosen among several' );
        $this->assertFalse( expGraphQLResponseCache::storable( $data, '{ a', false ), 'a document that cannot be read' );
        $this->assertFalse( expGraphQLResponseCache::storable( array( 'errors' => array( array( 'message' => 'x' ) ), 'data' => null ), '{ a }', false ) );
        $this->assertFalse( expGraphQLResponseCache::storable( $data, '{ currentUser { id } }', true ) );
    }

    public function testAnEntryHoldsUntilItIsExpiredOrOld()
    {
        $cache = new expGraphQLResponseCache( $this->dir );
        $this->assertNull( $cache->read( 'aa11' ) );
        $now = microtime( true );
        $this->assertTrue( $cache->write( 'aa11', '{"data":{}}', array( 'etag' => '"e"', 'schemaHash' => 'h', 'ttl' => 60 ), $now ) );
        $entry = $cache->read( 'aa11', $now + 1 );
        $this->assertSame( '{"data":{}}', $entry['body'] );
        $this->assertSame( '"e"', $entry['etag'] );
        $this->assertNull( $cache->read( 'aa11', $now + 61 ), 'past its lifetime' );
        $cache->write( 'bb22', '{"data":{}}', array( 'etag' => '"e"', 'schemaHash' => 'h', 'ttl' => 0 ), $now - 1 );
        $this->assertNotNull( $cache->read( 'bb22' ) );
        $cache->expire();
        $this->assertNull( $cache->read( 'bb22' ), 'made before the expiry' );
        $cache->write( 'cc33', '{"data":{}}', array( 'etag' => '"e"', 'schemaHash' => 'h', 'ttl' => 0 ) );
        $this->assertNotNull( $cache->read( 'cc33' ) );
        $this->assertSame( 3, $cache->clear(), 'every file, the stale ones too' );
        $this->assertNull( $cache->read( 'cc33' ) );
    }

    public function testAPublishOnOneNodeExpiresTheAnswersOfEveryNodeThroughTheSharedDirectory()
    {
        // two nodes, each with its own var/cache/graphql, and a directory both reach (graphql.ini ResponseCacheSharedDirectory)
        $a = new expGraphQLResponseCache( $this->dir . '/a' );
        $b = new expGraphQLResponseCache( $this->dir . '/b' );
        $a->useSharedDirectory( 'shared/', $this->dir );
        $b->useSharedDirectory( $this->dir . '/shared', '/elsewhere' );
        $this->assertSame( $this->dir . '/shared', $a->sharedDirectory() );
        $this->assertSame( $this->dir . "/shared\n", file_get_contents( $this->dir . '/b/' . expGraphQLResponseCache::SHARED_POINTER ) );
        // (made after the expiry the switch to the shared directory wrote)
        usleep( 2000 );
        $b->write( 'bb22', '{"data":{}}', array( 'etag' => '"e"', 'schemaHash' => 'h', 'ttl' => 0 ) );
        $this->assertNotNull( $b->read( 'bb22' ) );
        usleep( 2000 );
        $a->expire();
        $this->assertNull( $b->read( 'bb22' ), 'node b: made before node a expired the cache' );

        // the paths that read no settings (the early answer, eZContentCacheManager) find the directory in the pointer
        $early = new expGraphQLResponseCache( $this->dir . '/b' );
        $this->assertSame( $this->dir . '/shared', $early->sharedDirectory() );
        usleep( 2000 );
        $b->write( 'cc33', '{"data":{}}', array( 'etag' => '"e"', 'schemaHash' => 'h', 'ttl' => 0 ) );
        $this->assertNotNull( $early->read( 'cc33' ) );
        usleep( 2000 );
        ( new expGraphQLResponseCache( $this->dir . '/a' ) )->expire();
        $this->assertNull( $early->read( 'cc33' ) );

        // the shared directory cannot be reached: no kept answer is used
        $b->useSharedDirectory( $this->dir . '/unmounted', '/' );
        usleep( 2000 );
        $b->write( 'ee55', '{"data":{}}', array( 'etag' => '"e"', 'schemaHash' => 'h', 'ttl' => 0 ) );
        $this->assertNotNull( ( new expGraphQLResponseCache( $this->dir . '/b' ) )->read( 'ee55' ) );
        unlink( $this->dir . '/unmounted/expired' );
        rmdir( $this->dir . '/unmounted' );
        $this->assertNull( ( new expGraphQLResponseCache( $this->dir . '/b' ) )->read( 'ee55' ) );

        // switched off again: the pointer is removed, each node expires its own answers only
        $b->useSharedDirectory( '', '/' );
        $this->assertFileDoesNotExist( $this->dir . '/b/' . expGraphQLResponseCache::SHARED_POINTER );
        $this->assertFalse( ( new expGraphQLResponseCache( $this->dir . '/b' ) )->sharedDirectory() );
    }

    public function testAnAnswerCanLimitHowLongItIsKept()
    {
        // the layout the rules give a page (expGraphQLLayoutsExtension::ruleLifetime()): the shortest limit counts
        $context = new expGraphQLContext( new eZUser( array( 'contentobject_id' => 10, 'login' => 'x' ) ), expGraphQLContext::AUTH_ANONYMOUS,
                                          new expGraphQLTestRepository( expGraphQLClassCatalogue::filtered( array(), array() ), array() ), 'https://example.com' );
        $this->assertNull( $context->cacheLifetime() );
        $context->limitCacheLifetime( 0 );
        $this->assertNull( $context->cacheLifetime(), '0: no limit' );
        $context->limitCacheLifetime( 600 );
        $context->limitCacheLifetime( 900 );
        $this->assertSame( 600, $context->cacheLifetime() );
        $context->limitCacheLifetime( 60 );
        $this->assertSame( 60, $context->cacheLifetime() );
    }

    public function testTheEarlyAnswerServesAnEntryWithItsRateLimitAnd304()
    {
        $root = $this->dir . '/root';
        $cache = new expGraphQLResponseCache( expGraphQLResponseCache::directoryOf( $root ) );
        $server = self::get();
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, $server ), 'nothing cached yet' );
        $cache->write( expGraphQLResponseCache::anonymousKey( $server ), '{"data":{"a":1}}',
                       array( 'etag' => '"abc"', 'schemaHash' => 'h', 'ttl' => 60, 'rateLimit' => 2, 'rateWindow' => 60 ) );
        ob_start();
        $served = expGraphQLResponseCache::serveEarly( $root, $server );
        $this->assertSame( '{"data":{"a":1}}', ob_get_clean() );
        $this->assertTrue( $served );
        ob_start();
        $this->assertTrue( expGraphQLResponseCache::serveEarly( $root, $server + array( 'HTTP_IF_NONE_MATCH' => 'W/"abc"' ) ) );
        $this->assertSame( '', ob_get_clean(), '304: no body' );
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, $server ), 'over the anonymous limit: the kernel answers (429)' );
        ob_start();
        $this->assertTrue( expGraphQLResponseCache::serveEarly( $root, array( 'REMOTE_ADDR' => '192.0.2.9' ) + $server ), 'another address has its own limit' );
        ob_end_clean();
    }

    public function testASignedInGetIsAnsweredEarlyOnceTheKernelCheckedItsCredentials()
    {
        $root = $this->dir . '/root';
        $cache = new expGraphQLResponseCache( expGraphQLResponseCache::directoryOf( $root ) );
        $store = new expGraphQLPersistedQueries( $this->dir . '/store' );
        $store->store( '{ node(id: 2) { name } }', 'home' );
        $server = self::get( array( 'HTTP_AUTHORIZATION' => 'Bearer abc123' ) );
        $this->assertNull( expGraphQLResponseCache::anonymousKey( $server ) );
        $this->assertNotNull( expGraphQLResponseCache::signedInKey( $server, 'r' ) );
        $this->assertNotSame( expGraphQLResponseCache::signedInKey( $server, 'r' ), expGraphQLResponseCache::signedInKey( $server, 's' ), 'other rights, other answer' );
        $this->assertNotSame( expGraphQLResponseCache::credential( $server ), expGraphQLResponseCache::credential( self::get( array( 'HTTP_AUTHORIZATION' => 'Bearer abc124' ) ) ) );
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, $server ), 'credentials the kernel has not checked' );

        $miss = self::respondWith( $cache, $store, expGraphQLContext::AUTH_TOKEN, array( 'id' => 'home' ), $server );
        $this->assertSame( 'MISS', $miss['headers']['X-GraphQL-Cache'] );
        $known = $cache->readCredential( expGraphQLResponseCache::credential( $server ) );
        $this->assertSame( 'roles-of-14', $known['roleHash'] );
        $this->assertSame( 'user:14', $known['identity'] );

        ob_start();
        $served = expGraphQLResponseCache::serveEarly( $root, $server );
        $this->assertSame( $miss['body'], ob_get_clean() );
        $this->assertTrue( $served );
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, self::get( array( 'HTTP_AUTHORIZATION' => 'Bearer other' ) ) ), 'another token' );

        $cache->forgetCredentials();
        $this->assertNull( $cache->readCredential( expGraphQLResponseCache::credential( $server ) ), 'a key was revoked, a role changed' );
        $this->assertFalse( expGraphQLResponseCache::serveEarly( $root, $server ) );
        $this->assertFalse( $cache->writeCredential( 'ab', array( 'roleHash' => 'r', 'ttl' => 0 ) ), 'CredentialCacheTtl=0' );
        $cache->writeCredential( 'cd', array( 'roleHash' => 'r', 'ttl' => 60 ) );
        $this->assertNull( $cache->readCredential( 'cd', microtime( true ) + 61 ), 'past CredentialCacheTtl' );
    }

    public function testAKeyLimitedToSiteAccessesIsAnsweredEarlyOnlyFromEntriesOfThem()
    {
        $here = expGraphQL::currentSiteAccess();
        foreach ( array( 'here' => array( $here, true ), 'elsewhere' => array( 'not-' . $here . 'x', false ), 'unlimited' => array( null, true ) ) as $case => $limit )
        {
            $root = $this->dir . '/root-' . $case;
            $cache = new expGraphQLResponseCache( expGraphQLResponseCache::directoryOf( $root ) );
            $store = new expGraphQLPersistedQueries( $this->dir . '/store-' . $case );
            $store->store( '{ node(id: 2) { name } }', 'home' );
            $server = self::get( array( 'HTTP_AUTHORIZATION' => 'Bearer key-' . $case ) );
            $miss = self::respondWith( $cache, $store, expGraphQLContext::AUTH_API_KEY, array( 'id' => 'home' ), $server,
                                       $limit[0] === null ? array() : array( $limit[0] ) );
            $this->assertSame( 'MISS', $miss['headers']['X-GraphQL-Cache'], $case );
            $known = $cache->readCredential( expGraphQLResponseCache::credential( $server ) );
            $this->assertSame( $limit[0] === null ? array() : array( $limit[0] ), $known['siteaccesses'], $case );
            ob_start();
            $served = expGraphQLResponseCache::serveEarly( $root, $server );
            $body = ob_get_clean();
            $this->assertSame( $limit[1], $served, $case );
            $this->assertSame( $limit[1] ? $miss['body'] : '', $body, $case . ': the kernel answers (and refuses) the key' );
        }
    }

    public function testTheFilesAreWritableByEveryProcessOfTheSite()
    {
        // PHP-FPM runs as the site's user and Velocity as another: both write answers, counters and stamps
        $umask = umask( 022 );
        try
        {
            $cache = new expGraphQLResponseCache( $this->dir . '/cache' );
            $cache->write( 'ab12', '{"data":{}}', array( 'etag' => '"e"', 'schemaHash' => 'h', 'ttl' => 60 ) );
            $cache->expire();
            ( new expGraphQLRateLimiter( $this->dir . '/rate' ) )->hit( 'ip:192.0.2.1', 5, 60 );
        }
        finally
        {
            umask( $umask );
        }
        $this->assertSame( '777', substr( sprintf( '%o', fileperms( $this->dir . '/cache/responses/ab' ) ), -3 ) );
        $this->assertSame( '777', substr( sprintf( '%o', fileperms( $this->dir . '/cache/responses' ) ), -3 ) );
        $this->assertSame( '666', substr( sprintf( '%o', fileperms( $this->dir . '/cache/responses/ab/ab12' ) ), -3 ) );
        $this->assertSame( '666', substr( sprintf( '%o', fileperms( $this->dir . '/cache/expired' ) ), -3 ) );
        $counter = glob( $this->dir . '/rate/*/*' );
        $this->assertCount( 1, $counter );
        $this->assertSame( '666', substr( sprintf( '%o', fileperms( $counter[0] ) ), -3 ) );
        $this->assertSame( '777', substr( sprintf( '%o', fileperms( dirname( $counter[0] ) ) ), -3 ) );
    }

    public function testETags()
    {
        $etag = expGraphQLResponseCache::etag( '{"data":{}}' );
        $this->assertMatchesRegularExpression( '/^"[0-9a-f]{32}"$/', $etag );
        $this->assertTrue( expGraphQLResponseCache::etagMatches( $etag, $etag ) );
        $this->assertTrue( expGraphQLResponseCache::etagMatches( '"x", W/' . $etag, $etag ) );
        $this->assertTrue( expGraphQLResponseCache::etagMatches( '*', $etag ) );
        $this->assertFalse( expGraphQLResponseCache::etagMatches( '"x"', $etag ) );
    }

    public function testTheEndPointKeepsTheAnswersOfPersistedQueries()
    {
        $cache = new expGraphQLResponseCache( $this->dir . '/cache' );
        $store = new expGraphQLPersistedQueries( $this->dir . '/store' );
        $store->store( '{ node(id: 2) { name } }', 'home' );
        $store->store( '{ currentUser { id } node(id: 2) { name } }', 'me' );
        $server = self::get();

        $miss = self::respondWith( $cache, $store, expGraphQLContext::AUTH_ANONYMOUS, array( 'id' => 'home' ), $server );
        $this->assertSame( 200, $miss['status'] );
        $this->assertSame( 'MISS', $miss['headers']['X-GraphQL-Cache'] );
        $this->assertSame( 'public, max-age=0, must-revalidate', $miss['headers']['Cache-Control'] );
        $this->assertStringNotContainsString( 'requestId', $miss['body'], 'the same body for every request' );
        $this->assertSame( array( 'node' => array( 'name' => 'Home' ) ), json_decode( $miss['body'], true )['data'] );
        $this->assertNotNull( $cache->read( expGraphQLResponseCache::anonymousKey( $server ) ), 'kept under the key the early answer reads' );

        $hit = self::respondWith( $cache, $store, expGraphQLContext::AUTH_ANONYMOUS, array( 'id' => 'home' ), $server );
        $this->assertSame( 'HIT', $hit['headers']['X-GraphQL-Cache'] );
        $this->assertSame( $miss['body'], $hit['body'] );
        $this->assertSame( $miss['headers']['ETag'], $hit['headers']['ETag'] );
        $notModified = self::respondWith( $cache, $store, expGraphQLContext::AUTH_ANONYMOUS, array( 'id' => 'home' ),
                                          $server + array( 'HTTP_IF_NONE_MATCH' => $hit['headers']['ETag'] ) );
        $this->assertSame( 304, $notModified['status'] );
        $this->assertSame( '', $notModified['body'] );

        // signed in: kept per rights, private; an answer naming the user is not kept
        $token = self::respondWith( $cache, $store, expGraphQLContext::AUTH_TOKEN, array( 'id' => 'home' ), $server );
        $this->assertSame( 'MISS', $token['headers']['X-GraphQL-Cache'] );
        $this->assertSame( 'private, no-cache', $token['headers']['Cache-Control'] );
        $this->assertSame( 'HIT', self::respondWith( $cache, $store, expGraphQLContext::AUTH_TOKEN, array( 'id' => 'home' ), $server )['headers']['X-GraphQL-Cache'] );
        $this->assertSame( 'BYPASS', self::respondWith( $cache, $store, expGraphQLContext::AUTH_TOKEN, array( 'id' => 'me' ), $server )['headers']['X-GraphQL-Cache'] );
        $this->assertSame( 'BYPASS', self::respondWith( $cache, $store, expGraphQLContext::AUTH_TOKEN, array( 'id' => 'me' ), $server )['headers']['X-GraphQL-Cache'] );

        // ad hoc: never kept, but with an ETag; an error is not kept
        $adHoc = self::respondWith( $cache, $store, expGraphQLContext::AUTH_ANONYMOUS, array( 'query' => '{ node(id: 2) { name } }' ), $server );
        $this->assertArrayNotHasKey( 'X-GraphQL-Cache', $adHoc['headers'] );
        $this->assertSame( 'private, no-store', $adHoc['headers']['Cache-Control'] );
        $this->assertSame( 304, self::respondWith( $cache, $store, expGraphQLContext::AUTH_ANONYMOUS, array( 'query' => '{ node(id: 2) { name } }' ),
                                                   $server + array( 'HTTP_IF_NONE_MATCH' => $adHoc['headers']['ETag'] ) )['status'] );
        $missing = self::respondWith( $cache, $store, expGraphQLContext::AUTH_ANONYMOUS, array( 'id' => 'nope' ), $server );
        $this->assertSame( 'PERSISTED_QUERY_NOT_FOUND', json_decode( $missing['body'], true )['errors'][0]['extensions']['code'] );

        // published content: everything made before is stale
        $cache->expire();
        $this->assertSame( 'MISS', self::respondWith( $cache, $store, expGraphQLContext::AUTH_ANONYMOUS, array( 'id' => 'home' ), $server )['headers']['X-GraphQL-Cache'] );
    }

    /**
     * The answer of the end point for fixture content (a folder at node 2).
     *
     * @param expGraphQLResponseCache $cache
     * @param expGraphQLPersistedQueries $store
     * @param string $authMode
     * @param array $request
     * @param array $server
     * @return array status, body, headers
     */
    protected static function respondWith( $cache, $store, $authMode, array $request, array $server, $siteAccesses = null )
    {
        $catalogue = expGraphQLClassCatalogue::filtered( array( array( 'id' => 1, 'identifier' => 'folder', 'name' => 'Folder', 'description' => '',
            'attributes' => array( array( 'id' => 1, 'identifier' => 'short_name', 'datatype' => 'ezstring', 'name' => 'Short name', 'description' => '',
                                          'required' => false, 'options' => array() ) ) ) ), array() );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ) );
        $repository = new expGraphQLTestRepository( $catalogue, array() );
        $repository->byNode[2] = new expGraphQLTestContent( array( 'id' => 1, 'class' => 'folder', 'name' => 'Home',
            'location' => new expGraphQLTestLocation( array( 'id' => 2, 'parentId' => 1, 'contentId' => 1, 'depth' => 1, 'pathString' => '/1/2/', 'urlAlias' => '' ) ),
            'fields' => array() ) );
        $userId = $authMode === expGraphQLContext::AUTH_ANONYMOUS ? (int)eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ) : 14;
        $user = new eZUser( array( 'contentobject_id' => $userId, 'login' => 'x' ) );
        $context = new expGraphQLContext( $user, $authMode, $repository, 'https://example.com' );
        $context->roleHash = 'roles-of-' . $userId; // no database
        if ( $siteAccesses !== null )
        {
            $context->apiKeyId = 7;
            $context->apiKeySiteAccesses = $siteAccesses;
        }
        $graphql = new expGraphQLServer( $builder );
        $graphql->useStorage( $cache, $store );
        return $graphql->respond( $request, $context, $server );
    }
}
