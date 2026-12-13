<?php
/**
 * The role-aware HTTP cache for anonymous visitors only (httpcache.ini [HttpCacheSettings] Scope=anonymous, 6.0.15).
 *
 *  AS-01 — Scope is "all" unless the setting says "anonymous"; a contract written before the setting is "all"
 *  AS-02 — Scope=all: a signed-in visitor is answered from the pages of their context, as before (private, no-store)
 *  AS-03 — Scope=anonymous: a visitor without a session, or with a session of nobody signed in, gets HIT
 *  AS-04 — Scope=anonymous: the is_logged_in cookie (any value) or a session of a signed-in user is never answered,
 *          not even from a page stored for the anonymous context or for the user's own role context
 *  AS-05 — Scope=anonymous: a session the early exit cannot read is never answered; POST is never answered
 *  AS-06 — The store decision: signed in (rendered for a registered user, or the is_logged_in cookie) never stores
 *          under Scope=anonymous, whatever the page's cache_ttl; POST, other methods and cache_ttl=0 never store
 *  AS-07 — The store decision changes nothing on a siteaccess that is not cached, and nothing under Scope=all
 *  AS-08 — An answer to an anonymous visitor keeps Vary: Accept-Encoding, Cookie
 *  AS-09 — A server with other session storage writes its scope into the contract it keeps, nothing else
 *
 * No database, no kernel: the contract is pure PHP, the listener's decision a pure function.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group httpcache
 */

require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachecontract.php';
require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachelistener.php';

#[\PHPUnit\Framework\Attributes\Group('httpcache')]
class ezpHttpCacheAnonymousScopeTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $sessions;

    protected function setUp(): void
    {
        $base = is_dir( __DIR__ . '/../../../../../var/tmp' ) ? realpath( __DIR__ . '/../../../../../var/tmp' ) : sys_get_temp_dir();
        $this->dir = $base . '/httpcache-anonscope-' . getmypid() . '-' . mt_rand();
        $this->sessions = $this->dir . '-sessions';
        mkdir( $this->dir, 0770, true );
        mkdir( $this->sessions, 0770, true );
    }

    protected function tearDown(): void
    {
        foreach ( array( $this->dir, $this->sessions ) as $d )
            $this->removeTree( $d );
    }

    private function removeTree( $d )
    {
        if ( !is_dir( $d ) )
            return;
        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $f )
            $f->isDir() ? rmdir( $f->getPathname() ) : unlink( $f->getPathname() );
        rmdir( $d );
    }

    private function contract( array $extra = array() )
    {
        return new ezpHttpCacheContract( $extra + array(
            'enabled' => true, 'secret' => str_repeat( 'k', 64 ), 'dir' => $this->dir,
            'hosts' => array( 'example.org' => 'site' ), 'sessionCookie' => array( 'site' => 'eZSESSID' ),
            'sessionSavePath' => $this->sessions, 'formTokenSecret' => 'secret', 'maxAge' => 3600, 'swr' => 60,
            'apcu' => false,
        ) );
    }

    private function request( array $cookies = array(), $method = 'GET' )
    {
        return array( 'scheme' => 'https', 'host' => 'example.org', 'uri' => '/page', 'method' => $method,
                      'cookies' => $cookies, 'acceptEncoding' => '', 'ifNoneMatch' => null );
    }

    /** The anonymous page, and the same address kept for user 14's role context, as the listener stores them */
    private function storePages( ezpHttpCacheContract $c )
    {
        $c->storeEntry( $c->entryKey( 'https', 'example.org', 'site', '/page', $c->anonymousContext( 'site' ) ),
                        200, array( 'Content-Type' => 'text/html' ), '<p>anonymous page</p>', array( 'ez-all' ), array() );
        $role = $c->roleContext( array( 1, 3 ), array(), 'site' );
        $c->storeRecord( 14, $role );
        $c->storeEntry( $c->entryKey( 'https', 'example.org', 'site', '/page', $role ),
                        200, array( 'Content-Type' => 'text/html' ), '<p>member page of user 14</p>', array( 'ez-all' ), array() );
    }

    private function session( $userID )
    {
        $sid = substr( str_repeat( dechex( $userID + 10 ), 26 ), 0, 26 );
        file_put_contents( $this->sessions . '/sess_' . $sid, $userID ? 'eZUserLoggedInID|i:' . $userID . ';' : 'eZGlobalSection|a:0:{}' );
        return $sid;
    }

    /** AS-01 */
    public function testScopeIsAllUnlessTheSettingSaysAnonymous()
    {
        $this->assertSame( 'all', ezpHttpCacheContract::scopeOf( null ) );
        $this->assertSame( 'all', ezpHttpCacheContract::scopeOf( '' ) );
        $this->assertSame( 'all', ezpHttpCacheContract::scopeOf( 'all' ) );
        $this->assertSame( 'all', ezpHttpCacheContract::scopeOf( 'members' ), 'an unknown value keeps the behavior before' );
        $this->assertSame( 'anonymous', ezpHttpCacheContract::scopeOf( 'anonymous' ) );
        $this->assertSame( 'anonymous', ezpHttpCacheContract::scopeOf( ' Anonymous ' ) );
        $this->assertSame( 'all', $this->contract()->scope(), 'a contract written before the setting existed' );
        $this->assertSame( 'anonymous', $this->contract( array( 'scope' => 'anonymous' ) )->scope() );
        $this->assertSame( 'all', $this->contract( array( 'scope' => 'bogus' ) )->scope() );
    }

    /** AS-02 */
    public function testScopeAllAnswersSignedInVisitorsAsBefore()
    {
        $c = $this->contract();
        $this->storePages( $c );
        $sid = $this->session( 14 );
        $hit = $c->serve( $this->request( array( 'eZSESSID' => $sid, 'is_logged_in' => 'true' ) ) );
        $this->assertNotNull( $hit, (string)$c->lastReason );
        $this->assertSame( '<p>member page of user 14</p>', $hit[2] );
        // the member's own page: never kept by the browser, no validator (ezpHttpCacheContract::personalAnswerHeaders())
        $this->assertSame( 'private, no-store', $hit[1]['Cache-Control'] );
        $hit = $c->serve( $this->request() );
        $this->assertSame( '<p>anonymous page</p>', $hit[2] );
    }

    /** AS-03 */
    public function testScopeAnonymousAnswersVisitorsWhoAreNotSignedIn()
    {
        $c = $this->contract( array( 'scope' => 'anonymous' ) );
        $this->storePages( $c );
        $hit = $c->serve( $this->request() );
        $this->assertNotNull( $hit, (string)$c->lastReason );
        $this->assertSame( 'HIT', $hit[1]['X-Exp-Cache'] );
        $this->assertSame( '<p>anonymous page</p>', $hit[2] );
        $this->assertStringStartsWith( 'public, max-age=', $hit[1]['Cache-Control'] );
        // a session of nobody signed in (a basket, a preference): still anonymous
        $hit = $c->serve( $this->request( array( 'eZSESSID' => $this->session( 0 ) ) ) );
        $this->assertNotNull( $hit, (string)$c->lastReason );
        $this->assertSame( '<p>anonymous page</p>', $hit[2] );
        // an empty is_logged_in (the kernel's sign-out sets it to '') is not a signed-in visitor
        $hit = $c->serve( $this->request( array( 'is_logged_in' => '' ) ) );
        $this->assertNotNull( $hit, (string)$c->lastReason );
    }

    /** AS-04 */
    public function testScopeAnonymousNeverAnswersASignedInVisitor()
    {
        $c = $this->contract( array( 'scope' => 'anonymous' ) );
        $this->storePages( $c );
        $sid = $this->session( 14 );
        $cases = array(
            'is_logged_in alone' => array( 'is_logged_in' => 'true' ),
            'is_logged_in, any value' => array( 'is_logged_in' => '1' ),
            'is_logged_in with an anonymous session' => array( 'is_logged_in' => 'true', 'eZSESSID' => $this->session( 0 ) ),
            'session of user 14' => array( 'eZSESSID' => $sid ),
            'session of user 14 and is_logged_in' => array( 'eZSESSID' => $sid, 'is_logged_in' => 'true' ),
        );
        foreach ( $cases as $label => $cookies )
        {
            $this->assertNull( $c->serve( $this->request( $cookies ) ), $label );
            $this->assertSame( ezpHttpCacheContract::SIGNED_IN_REASON, $c->lastReason, $label );
            $this->assertNull( $c->serve( $this->request( $cookies, 'HEAD' ) ), $label . ', HEAD' );
        }
    }

    /** AS-05 */
    public function testScopeAnonymousNeverAnswersAnUnreadableSessionOrAWrite()
    {
        $c = $this->contract( array( 'scope' => 'anonymous', 'sessionSavePath' => '' ) );
        $this->storePages( $c );
        $this->assertNull( $c->serve( $this->request( array( 'eZSESSID' => str_repeat( 'a', 26 ) ) ) ) );
        $this->assertSame( 'session unreadable', $c->lastReason );
        // no session cookie at all: the session storage does not matter
        $this->assertNotNull( $c->serve( $this->request() ), (string)$c->lastReason );
        foreach ( array( 'POST', 'PUT', 'DELETE' ) as $method )
        {
            $this->assertNull( $c->serve( $this->request( array(), $method ) ), $method );
            $this->assertSame( 'method', $c->lastReason );
        }
    }

    /**
     * AS-06: the store decision matrix (ezpHttpCacheListener::storeBypassReason()), the first check storeOrSay() makes.
     */
    public function testTheStoreDecisionMatrix()
    {
        $signedIn = ezpHttpCacheContract::SIGNED_IN_REASON;
        $page = array( 'node_id' => 2 );
        $rows = array(
            // scope, registered, cookies, method, post, result => reason
            array( 'anonymous', false, array(), 'GET', false, $page, null ),
            array( 'anonymous', false, array(), 'HEAD', false, $page, null ),
            array( 'anonymous', false, array( 'eZSESSID' => 'x' ), 'GET', false, $page, null ),
            array( 'anonymous', false, array( 'is_logged_in' => '' ), 'GET', false, $page, null ),
            array( 'anonymous', true, array(), 'GET', false, $page, $signedIn ),
            array( 'anonymous', true, array( 'is_logged_in' => 'true' ), 'GET', false, $page, $signedIn ),
            array( 'anonymous', false, array( 'is_logged_in' => 'true' ), 'GET', false, $page, $signedIn ),
            // a page that asks to be kept (cache_ttl) is still never stored for a signed-in visitor
            array( 'anonymous', true, array(), 'GET', false, $page + array( 'cache_ttl' => 3600 ), $signedIn ),
            array( 'anonymous', true, array( 'is_logged_in' => 'true' ), 'GET', false, $page + array( 'cache_ttl' => 86400 ), $signedIn ),
            array( 'anonymous', false, array( 'is_logged_in' => 'true' ), 'GET', false, $page + array( 'cache_ttl' => 60 ), $signedIn ),
            // signed in comes first, whatever else would also keep the page out
            array( 'anonymous', true, array(), 'POST', true, $page + array( 'cache_ttl' => 0 ), $signedIn ),
            array( 'anonymous', false, array(), 'GET', false, $page + array( 'cache_ttl' => 3600 ), null ),
            array( 'anonymous', false, array(), 'POST', true, $page, 'method' ),
            array( 'anonymous', false, array(), 'GET', true, $page, 'post' ),
            array( 'anonymous', false, array(), 'PUT', false, $page, 'method' ),
            array( 'anonymous', false, array(), 'GET', false, $page + array( 'cache_ttl' => 0 ), 'cache_ttl=0' ),
            array( 'anonymous', false, array(), 'GET', false, $page + array( 'cache_ttl' => '0' ), 'cache_ttl=0' ),
            array( 'anonymous', false, array(), 'GET', false, $page + array( 'no_cache' => true ), 'cache_ttl=0' ),
            // Scope=all: signed-in visitors are stored for their context, as before
            array( 'all', true, array( 'is_logged_in' => 'true' ), 'GET', false, $page, null ),
            array( 'all', true, array( 'is_logged_in' => 'true' ), 'GET', false, $page + array( 'cache_ttl' => 3600 ), null ),
            array( 'all', false, array(), 'GET', false, $page, null ),
            array( 'all', false, array(), 'POST', true, $page, 'method' ),
            array( 'all', true, array(), 'GET', false, $page + array( 'cache_ttl' => 0 ), 'cache_ttl=0' ),
        );
        foreach ( $rows as $i => $row )
        {
            list( $scope, $registered, $cookies, $method, $post, $result, $expected ) = $row;
            $this->assertSame( $expected, ezpHttpCacheListener::storeBypassReason( array(
                'scope' => $scope, 'cached' => true, 'registered' => $registered, 'cookies' => $cookies,
                'method' => $method, 'post' => $post, 'result' => $result,
            ) ), 'row ' . $i . ': ' . json_encode( $row ) );
        }
    }

    /** AS-07 */
    public function testTheStoreDecisionLeavesUncachedSiteAccessesAlone()
    {
        foreach ( array( 'all', 'anonymous' ) as $scope )
        {
            $this->assertNull( ezpHttpCacheListener::storeBypassReason( array(
                'scope' => $scope, 'cached' => false, 'registered' => true, 'cookies' => array( 'is_logged_in' => 'true' ),
                'method' => 'GET', 'post' => false, 'result' => array( 'cache_ttl' => 0 ),
            ) ), $scope . ': the later checks say "siteaccess not cached", as before' );
        }
    }

    /** AS-08 */
    public function testAnAnswerKeepsTheVaryContract()
    {
        $c = $this->contract( array( 'scope' => 'anonymous' ) );
        $this->storePages( $c );
        $hit = $c->serve( $this->request() );
        $this->assertSame( 'Accept-Encoding, Cookie', $hit[1]['Vary'] );
        $meta = array( 'etag' => 'e', 'created' => time(), 'expires' => null, 'maxAge' => 3600 );
        $this->assertSame( 'Accept-Encoding, Cookie', ezpHttpCacheListener::sharedAnswerHeaders( $meta )['Vary'] );
    }

    /**
     * AS-09: a contract on disk written by a server with other session storage (before Scope existed) gets the scope
     * of this server's settings; its session storage and everything else stay. The early exit then never answers a
     * signed-in visitor from it.
     */
    public function testAServerWithOtherSessionStorageWritesItsScopeIntoTheContract()
    {
        $existing = $this->contract()->config;
        unset( $existing['scope'] );
        $existing['sessionSavePath'] = '/elsewhere/sessions';
        $mine = $this->contract( array( 'scope' => 'anonymous', 'sessionSavePath' => '',
                                        'sessionRedis' => array( '127.0.0.1', 6379, 'PHPREDIS_SESSION:', 0 ) ) )->config;
        $this->assertTrue( ezpHttpCacheListener::storageDiffers( $existing, $mine ) );

        $kept = ezpHttpCacheListener::withScopeOf( $existing, $mine );
        $this->assertSame( 'anonymous', $kept['scope'] );
        $this->assertSame( '/elsewhere/sessions', $kept['sessionSavePath'], 'the session storage stays the writer\'s' );
        $this->assertSame( array_diff_key( $existing, array( 'scope' => 1 ) ), array_diff_key( $kept, array( 'scope' => 1 ) ) );
        $this->assertNull( ezpHttpCacheListener::withScopeOf( $kept, $mine ), 'nothing to write when the scope is the same' );
        $back = ezpHttpCacheListener::withScopeOf( $kept, array( 'scope' => 'all' ) );
        $this->assertSame( 'all', $back['scope'], 'switching back reaches the contract too' );

        // the early exit reads the file
        file_put_contents( $this->dir . '/contract.php', ezpHttpCacheListener::contractSource( $kept ) );
        $c = ezpHttpCacheContract::fromDir( $this->dir );
        $this->assertSame( 'anonymous', $c->scope() );
        $this->storePages( $c );
        $this->assertNull( $c->serve( $this->request( array( 'is_logged_in' => 'true', 'eZSESSID' => str_repeat( 'b', 26 ) ) ) ) );
        $this->assertSame( ezpHttpCacheContract::SIGNED_IN_REASON, $c->lastReason );
    }

    /**
     * AS-10: the client stale windows (ClientStaleWhileRevalidate, ClientStaleIfError) are settings of the
     * installation like the scope: a server with other session storage writes them into the contract it keeps, so
     * the early exit and Velocity send what the settings say.
     */
    public function testAServerWithOtherSessionStorageWritesTheClientStaleWindows()
    {
        $existing = $this->contract()->config;
        $existing['sessionSavePath'] = '/elsewhere/sessions';
        $mine = $this->contract( array( 'sessionSavePath' => '', 'clientSwr' => 86400, 'clientSie' => 86400,
                                        'sessionRedis' => array( '127.0.0.1', 6379, 'PHPREDIS_SESSION:', 0 ) ) )->config;
        $kept = ezpHttpCacheListener::withScopeOf( $existing, $mine );
        $this->assertSame( 86400, $kept['clientSwr'] );
        $this->assertSame( 86400, $kept['clientSie'] );
        $this->assertSame( '/elsewhere/sessions', $kept['sessionSavePath'], 'the session storage stays the writer\'s' );
        $this->assertNull( ezpHttpCacheListener::withScopeOf( $kept, $mine ), 'nothing to write when they are the same' );
        $this->assertSame( array( 86400, 86400 ), ( new ezpHttpCacheContract( $kept ) )->clientStale() );
        $off = ezpHttpCacheListener::withScopeOf( $kept, array( 'scope' => $kept['scope'] ) );
        $this->assertSame( array( 0, 0 ), array( $off['clientSwr'], $off['clientSie'] ), 'switching them off reaches the contract too' );
    }
}
