<?php
/**
 * The role-aware HTTP cache contract (kernel/private/classes/httpcache).
 *
 *  HC-01 — Keys differ by scheme, host, siteaccess, path and context; query order does not matter
 *  HC-02 — Users with the same roles share a context; other roles, a private context and anonymous never do
 *  HC-03 — A new generation changes every context and makes every entry stale
 *  HC-04 — A tag purge makes the entries carrying the tag stale, and only those
 *  HC-05 — An expired entry is served stale within the window while one request renders it; a purged one never
 *  HC-06 — Placeholders: the form token of each visitor is put back into the stored page
 *  HC-07 — Only listed query parameters are cached
 *  HC-08 — The early exit finds the user in a files session, and treats an unknown session as anonymous
 *  HC-09 — Garbage collection removes expired, purged and orphaned files and keeps current ones
 *  HC-10 — Metadata always points at its own body
 *  HC-11 — The gzip joined from pre-compressed parts is exactly the served page
 *  HC-12 — The siteaccess from the URI (element and map), as eZSiteAccess::match() finds it
 *  HC-13 — The siteaccess from host and URI together (host_uri, every host match method)
 *  HC-14 — MatchOrder, StaticMatch, DefaultAccess; what cannot be known before the kernel is null
 *  HC-15 — Scheme and host as the kernel works them out, behind a load balancer that ends TLS too
 *  HC-16 — A page of a URI-matched siteaccess stored behind a load balancer is found by the early exit and the web server
 *  HC-17 — The purge tags go out in one header, and only when TagHeader names one
 *  HC-18 — request-shield's lookup address: a request with a parameter no key holds is answered from the page without it, the same path only
 *  HC-19 — request-shield's lookup is taken only when it names exactly the request's own parameters the key holds
 *  HC-20 — A lookup is served an expired page as stale and never takes its refresh
 *  HC-21 — The purged tags the state keeps are bounded; more purge every page
 *  HC-22 — The listener stores nothing request-shield marks allow-uncached
 *  HC-23 — A cluster: a tag purge on one server makes the pages carrying the tag stale on every server
 *  HC-24 — A cluster: a full purge on one server makes every page stale on every server; contexts stay each server's
 *  HC-25 — One server (no shared state): a purge stays that server's, nothing is written elsewhere
 *  HC-26 — A missing or unreadable shared state purges nothing
 *  HC-27 — SharedStateCacheTime: the shared state comes from APCu, is read again when due; own purges apply at once
 *  HC-28 — A due shared state is read by one request while the others use the copy; a failed read keeps the copy
 *  HC-29 — Without a cache time (or without APCu) the shared state is read on every lookup
 *  HC-30 — The page stored for anonymous visitors goes out with the caching headers of the next answer from the cache
 *  HC-31 — A server with other session storage (a files path or a redis target) never writes over the contract
 *  HC-32 — The cleanup judges by the file date first: old metadata is removed unread, with its body, and a renewed page stays
 *  HC-33 — A cleanup with a limit stops between two entries and the next one continues there until everything was looked at
 *  HC-34 — A page written while a cleanup runs survives it
 *  HC-35 — The cleanup waits while the load is above the limit, and ends when it stays there
 *
 * No database, no kernel: the contract is pure PHP by design.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file.
 * @package tests
 * @group httpcache
 */

require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachecontract.php';

#[\PHPUnit\Framework\Attributes\Group('httpcache')]
class ezpHttpCacheContractTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $sessions;

    protected function setUp(): void
    {
        $base = dirname( __DIR__, 6 ) . '/var/tmp';
        $this->dir = $base . '/httpcache-test-' . getmypid() . '-' . mt_rand();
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

    private function request( $uri = '/page', array $cookies = array() )
    {
        return array( 'scheme' => 'https', 'host' => 'example.org', 'uri' => $uri, 'method' => 'GET',
                      'cookies' => $cookies, 'acceptEncoding' => '', 'ifNoneMatch' => null );
    }

    public function storeAnonymous( ezpHttpCacheContract $c, $uri, $body, array $tags = array( 'ez-all' ), $maxAge = null )
    {
        $key = $c->entryKey( 'https', 'example.org', 'site', $uri, $c->anonymousContext( 'site' ) );
        return array( $key, $c->storeEntry( $key, 200, array( 'Content-Type' => 'text/html' ), $body, $tags, array(), $maxAge ) );
    }

    /** HC-01 */
    public function testKeysDifferByEveryPartAndIgnoreQueryOrder()
    {
        $c = $this->contract();
        $ctx = $c->anonymousContext( 'site' );
        $base = $c->entryKey( 'https', 'example.org', 'site', '/a?x=1&y=2', $ctx );
        $this->assertSame( $base, $c->entryKey( 'https', 'EXAMPLE.org', 'site', '/a?y=2&x=1', $ctx ) );
        foreach ( array(
            $c->entryKey( 'http', 'example.org', 'site', '/a?x=1&y=2', $ctx ),
            $c->entryKey( 'https', 'other.org', 'site', '/a?x=1&y=2', $ctx ),
            $c->entryKey( 'https', 'example.org', 'admin', '/a?x=1&y=2', $ctx ),
            $c->entryKey( 'https', 'example.org', 'site', '/b?x=1&y=2', $ctx ),
            $c->entryKey( 'https', 'example.org', 'site', '/a?x=1&y=2', $c->privateContext( 14, 'site' ) ),
        ) as $other )
            $this->assertNotSame( $base, $other );
    }

    /** HC-02 */
    public function testContextsAreSharedOnlyByTheSameRoles()
    {
        $c = $this->contract();
        $this->assertSame( $c->roleContext( array( 3, 1 ), array( 'a' ), 'site' ), $c->roleContext( array( 1, 3 ), array( 'a' ), 'site' ) );
        $this->assertNotSame( $c->roleContext( array( 1 ), array(), 'site' ), $c->roleContext( array( 1, 3 ), array(), 'site' ) );
        $this->assertNotSame( $c->roleContext( array( 1 ), array( 'a' ), 'site' ), $c->roleContext( array( 1 ), array( 'b' ), 'site' ) );
        $this->assertNotSame( $c->privateContext( 14, 'site' ), $c->privateContext( 15, 'site' ) );
        $this->assertNotSame( $c->anonymousContext( 'site' ), $c->roleContext( array(), array(), 'site' ) );
    }

    /** HC-03 */
    public function testANewGenerationChangesContextsAndStalesEntries()
    {
        $c = $this->contract();
        $before = $c->anonymousContext( 'site' );
        list( $key ) = $this->storeAnonymous( $c, '/page', 'body' );
        $this->assertNotNull( $c->loadEntry( $key ) );
        usleep( 1000 );
        $c->bumpGeneration();
        $this->assertNotSame( $before, $c->anonymousContext( 'site' ) );
        $this->assertNull( $c->loadEntry( $key ) );
    }

    /** HC-04 */
    public function testATagPurgeStalesOnlyEntriesCarryingTheTag()
    {
        $c = $this->contract();
        list( $a ) = $this->storeAnonymous( $c, '/a', 'A', array( 'ez-all', 'l2' ) );
        list( $b ) = $this->storeAnonymous( $c, '/b', 'B', array( 'ez-all', 'l3' ) );
        usleep( 1000 );
        $c->purgeTags( array( 'l2' ) );
        $this->assertNull( $c->loadEntry( $a ) );
        $this->assertSame( 'purged', $c->lastReason );
        $this->assertNotNull( $c->loadEntry( $b ) );
    }

    /** HC-05 */
    public function testStaleWhileRevalidate()
    {
        $c = $this->contract( array( 'maxAge' => 1, 'swr' => 30 ) );
        list( $key ) = $this->storeAnonymous( $c, '/page', 'old' );
        // Age the entry past its max-age.
        $meta = json_decode( file_get_contents( $this->metaFile( $key ) ), true );
        $meta['created'] -= 5;
        file_put_contents( $this->metaFile( $key ), json_encode( $meta ) );

        $this->assertNull( $c->serve( $this->request() ), 'the first request renders' );
        $this->assertSame( 'expired, refreshing', $c->lastReason );
        $stale = $c->serve( $this->request() );
        $this->assertNotNull( $stale, 'the others get the stale page meanwhile' );
        $this->assertSame( 'STALE', $stale[1]['X-Exp-Cache'] );

        $this->storeAnonymous( $c, '/page', 'new' );
        $fresh = $c->serve( $this->request() );
        $this->assertSame( 'HIT', $fresh[1]['X-Exp-Cache'] );
        $this->assertSame( 'new', $fresh[2] );

        // Purged is never served stale.
        $meta = json_decode( file_get_contents( $this->metaFile( $key ) ), true );
        $meta['created'] -= 5;
        file_put_contents( $this->metaFile( $key ), json_encode( $meta ) );
        usleep( 1000 );
        $c->purgeTags( array( 'ez-all' ) );
        $this->assertNull( $c->serve( $this->request() ) );
        $this->assertNull( $c->serve( $this->request() ) );
    }

    private function metaFile( $key )
    {
        return $this->dir . '/e/' . substr( $key, 0, 2 ) . '/' . $key . '.meta';
    }

    /** HC-06 */
    public function testTheFormTokenOfEachVisitorIsPutBack()
    {
        $c = $this->contract();
        $sid = str_repeat( 'a', 26 );
        $token = $c->formToken( $sid );
        $html = '<form><input name="ezxform_token" value="' . $token . '"/></form>';
        list( $body, $offsets ) = ezpHttpCacheContract::extractPlaceholders( $html, array( 'form_token' => $token ) );
        $this->assertStringNotContainsString( $token, $body );
        $key = $c->entryKey( 'https', 'example.org', 'site', '/form', $c->anonymousContext( 'site' ) );
        $c->storeEntry( $key, 200, array(), $body, array( 'ez-all' ), $offsets );

        file_put_contents( $this->sessions . '/sess_' . $sid, '' );
        $mine = $c->serve( $this->request( '/form', array( 'eZSESSID' => $sid ) ) );
        $this->assertSame( $html, $mine[2] );

        $other = str_repeat( 'b', 26 );
        file_put_contents( $this->sessions . '/sess_' . $other, '' );
        $theirs = $c->serve( $this->request( '/form', array( 'eZSESSID' => $other ) ) );
        $this->assertStringContainsString( $c->formToken( $other ), $theirs[2] );
        $this->assertStringNotContainsString( $token, $theirs[2] );
    }

    /** HC-07 */
    public function testOnlyListedQueryParametersAreCached()
    {
        $c = $this->contract( array( 'queryParameters' => array( 'page' ) ) );
        $this->assertTrue( $c->queryAllowed( '/a' ) );
        $this->assertTrue( $c->queryAllowed( '/a?page=2' ) );
        $this->assertFalse( $c->queryAllowed( '/a?page=2&x=1' ) );
        $this->assertNull( $c->serve( $this->request( '/a?utm=1' ) ) );
        $this->assertSame( 'query string', $c->lastReason );
    }

    /** HC-08 */
    public function testSessionsAreReadFromFiles()
    {
        $c = $this->contract();
        $sid = str_repeat( 'c', 26 );
        file_put_contents( $this->sessions . '/sess_' . $sid, 'x|i:1;eZUserLoggedInID|s:2:"14";' );
        $this->assertSame( 14, $c->sessionUserID( $sid ) );
        file_put_contents( $this->sessions . '/sess_' . $sid, 'eZUserLoggedInID|i:15;' );
        $this->assertSame( 15, $c->sessionUserID( $sid ) );
        $this->assertSame( 0, $c->sessionUserID( str_repeat( 'd', 26 ) ), 'no such session: anonymous' );
        $this->assertNull( $c->sessionUserID( '../../etc/passwd' ), 'never a path' );
        // A signed-in user without a record is a miss, never the anonymous page.
        $this->storeAnonymous( $c, '/page', 'anon' );
        $this->assertNull( $c->serve( $this->request( '/page', array( 'eZSESSID' => $sid ) ) ) );
        $this->assertSame( 'no user record', $c->lastReason );
    }

    /** HC-09 */
    public function testGarbageCollection()
    {
        $c = $this->contract();
        list( $keep ) = $this->storeAnonymous( $c, '/keep', 'keep', array( 'ez-all', 'l5' ) );
        list( $gone ) = $this->storeAnonymous( $c, '/gone', 'gone', array( 'ez-all', 'l6' ) );
        usleep( 1000 );
        $c->purgeTags( array( 'l6' ) );
        $orphan = $this->dir . '/e/' . substr( $keep, 0, 2 ) . '/' . $keep . '.0123456789abcdef.body';
        file_put_contents( $orphan, 'x' );
        touch( $orphan, time() - 3600 );
        $counts = $c->gc();
        $this->assertSame( 1, $counts['kept'] );
        $this->assertSame( 1, $counts['entries'] );
        $this->assertFileDoesNotExist( $orphan );
        $this->assertNotNull( $c->loadEntry( $keep ) );
    }

    /** HC-10 */
    public function testMetadataPointsAtItsOwnBody()
    {
        $c = $this->contract();
        list( $key, $first ) = $this->storeAnonymous( $c, '/page', 'first body' );
        list( , $second ) = $this->storeAnonymous( $c, '/page', 'second body, longer' );
        $this->assertNotSame( $first['etag'], $second['etag'] );
        $entry = $c->loadEntry( $key );
        $this->assertSame( 'second body, longer', $entry[1] );
        $bodies = glob( $this->dir . '/e/' . substr( $key, 0, 2 ) . '/' . $key . '.*.body' );
        $this->assertCount( 1, $bodies, 'the old body is removed' );
    }

    /** HC-11 */
    public function testJoinedGzipIsExactlyTheServedPage()
    {
        $token = str_repeat( 'a1b2c3d4e5', 4 );
        $html = '<html><head><title>x</title></head><body>' . str_repeat( '<p class="x">Lorem ipsum dolor sit amet</p>', 400 ) . '</body></html>';
        $cases = array(
            'no placeholder'   => $html,
            'one'              => str_replace( '<body>', '<body><input name="ezxform_token" value="' . $token . '" />', $html ),
            'several'          => str_replace( '<p class="x">', '<p data-t="' . $token . '">', substr( $html, 0, 3000 ) ) . substr( $html, 3000 ),
            'at the start'     => $token . $html,
            'at the end'       => $html . $token,
            'back to back'     => $token . $token . $html,
        );
        foreach ( $cases as $what => $page )
        {
            list( $body, $placeholders ) = ezpHttpCacheContract::extractPlaceholders( $page, array( 'form_token' => $token ) );
            $other = sha1( 'another visitor' );
            $values = array( 'form_token' => $other );
            $plain = ezpHttpCacheContract::substitute( $body, $placeholders, $values );
            $parts = ezpHttpCacheContract::deflateParts( $body, $placeholders );
            $this->assertCount( count( $placeholders ) + 1, $parts, $what );
            $gz = ezpHttpCacheContract::assembleGzip( $parts, $placeholders, $values, $plain );
            $this->assertSame( $plain, gzdecode( $gz ), $what . ': decodes to the page with this visitor\'s value' );
            $this->assertSame( "\x1f\x8b", substr( $gz, 0, 2 ), $what . ': a gzip member' );
            $this->assertLessThan( strlen( $plain ) / 3, strlen( $gz ), $what . ': compressed' );
        }
    }

    /** The site.ini rules eZSiteAccess::match() uses, as the listener writes them. */
    private function matchRules( array $extra = array() )
    {
        return $extra + array(
            'static' => '', 'default' => 'site', 'order' => array( 'uri', 'host' ),
            'list' => array( 'site', 'eng', 'admin', 'bold', 'bold_ger' ),
            'uriType' => 'element', 'uriElement' => 1,
            'uriMap' => array( array( 'admin', 'admin' ), array( 'ADMIN', 'admin' ) ),
            'hostType' => 'map', 'hostMap' => array( array( 'bold.example.org', 'bold' ) ),
            'hostUri' => array(), 'hostUriMethod' => 'strict',
        );
    }

    /** HC-12 */
    public function testTheSiteAccessFromTheUri()
    {
        $c = $this->contract( array( 'match' => $this->matchRules() ) );
        $this->assertSame( 'bold_ger', $c->resolveSiteAccess( 'example.org', '/bold_ger' ) );
        $this->assertSame( 'bold_ger', $c->resolveSiteAccess( 'example.org', '/bold_ger/kontakt?x=1' ) );
        $this->assertSame( 'bold_ger', $c->resolveSiteAccess( 'example.org:8787', '/bold_ger/' ) );
        $this->assertSame( 'eng', $c->resolveSiteAccess( 'example.org', '/eng/about' ) );
        // No siteaccess in the path: the next rule (the host map), then DefaultAccess.
        $this->assertSame( 'bold', $c->resolveSiteAccess( 'bold.example.org', '/kontakt' ) );
        $this->assertSame( 'site', $c->resolveSiteAccess( 'example.org', '/kontakt' ) );
        $this->assertSame( 'site', $c->resolveSiteAccess( 'example.org', '/' ) );
        // The URI wins over the host, as MatchOrder=uri;host says.
        $this->assertSame( 'eng', $c->resolveSiteAccess( 'bold.example.org', '/eng' ) );
        // Decoded as eZURI does.
        $this->assertSame( 'bold_ger', $c->resolveSiteAccess( 'example.org', '/bold%5Fger/x' ) );
        // A name the kernel would normalise (and perhaps redirect): not known here.
        $this->assertNull( $c->resolveSiteAccess( 'example.org', '/bold-ger/x' ) );
        // More than one element.
        $c = $this->contract( array( 'match' => $this->matchRules( array( 'uriElement' => 2, 'list' => array( 'site', 'de_shop' ) ) ) ) );
        $this->assertSame( 'de_shop', $c->resolveSiteAccess( 'example.org', '/de/shop/cart' ) );
        $this->assertSame( 'site', $c->resolveSiteAccess( 'example.org', '/de/other' ) );
        // map: the first element against URIMatchMapItems, only for listed siteaccesses.
        $c = $this->contract( array( 'match' => $this->matchRules( array( 'uriType' => 'map',
            'uriMap' => array( array( 'de', 'bold_ger' ), array( 'x', 'unlisted' ) ) ) ) ) );
        $this->assertSame( 'bold_ger', $c->resolveSiteAccess( 'example.org', '/de/kontakt' ) );
        $this->assertSame( 'site', $c->resolveSiteAccess( 'example.org', '/x/kontakt' ) );
        $this->assertSame( 'site', $c->resolveSiteAccess( 'example.org', '/bold_ger' ) );
    }

    /** HC-13 */
    public function testTheSiteAccessFromHostAndUri()
    {
        $c = $this->contract( array( 'match' => $this->matchRules( array(
            'order' => array( 'host_uri', 'uri' ),
            'hostUri' => array(
                array( 'www.example.org', 'shop', 'bold' ),
                array( 'www.example.org', '', 'eng' ),
                array( 'de.', '', 'bold_ger', 'start' ),
                array( '.example.com', 'en', 'eng', 'end' ),
                array( 'intranet', '', 'admin', 'part' ),
            ),
        ) ) ) );
        $this->assertSame( 'bold', $c->resolveSiteAccess( 'www.example.org', '/shop/cart' ) );
        $this->assertSame( 'bold', $c->resolveSiteAccess( 'www.example.org', '/shop' ) );
        // \b as in the kernel: "shopping" is not "shop".
        $this->assertSame( 'eng', $c->resolveSiteAccess( 'www.example.org', '/shopping' ) );
        $this->assertSame( 'eng', $c->resolveSiteAccess( 'www.example.org:443', '/' ) );
        $this->assertSame( 'bold_ger', $c->resolveSiteAccess( 'de.example.net', '/kontakt' ) );
        $this->assertSame( 'eng', $c->resolveSiteAccess( 'news.example.com', '/en/x' ) );
        $this->assertSame( 'admin', $c->resolveSiteAccess( 'my.intranet.lan', '/' ) );
        // strict is exact.
        $this->assertSame( 'site', $c->resolveSiteAccess( 'www.example.org.evil', '/' ) );
        // No host_uri match: the next rule, then DefaultAccess.
        $this->assertSame( 'bold_ger', $c->resolveSiteAccess( 'other.org', '/bold_ger/x' ) );
        $this->assertSame( 'site', $c->resolveSiteAccess( 'other.org', '/x' ) );
    }

    /**
     * The host map with HostMatchMethod and the method of an item, as eZSiteAccess::hostMatches() compares, and an
     * address DefaultHostUriMatchMapItems may send by the browser's language, which the early exit cannot know.
     */
    public function testTheHostMapMethodsAndTheLanguageDefault()
    {
        $c = $this->contract( array( 'match' => $this->matchRules( array(
            'order' => array( 'host', 'uri' ),
            'hostMap' => array( array( 'bold.example.org', 'bold' ), array( 'admin.example.org', 'admin', 'start' ) ),
            'hostMethod' => 'strict',
        ) ) ) );
        $this->assertSame( 'admin', $c->resolveSiteAccess( 'admin.example.org.test.local', '/x' ), 'the method of the item' );
        $this->assertSame( 'site', $c->resolveSiteAccess( 'bold.example.org.test.local', '/x' ), 'the others stay strict' );
        $this->assertSame( 'bold', $c->resolveSiteAccess( 'BOLD.Example.org.', '/x' ), 'host names do not depend on case' );

        $c = $this->contract( array( 'match' => $this->matchRules( array(
            'order' => array( 'host', 'uri' ),
            'hostMethod' => 'start',
        ) ) ) );
        $this->assertSame( 'bold', $c->resolveSiteAccess( 'bold.example.org.test.local:8080', '/x' ), 'HostMatchMethod' );

        $c = $this->contract( array( 'match' => $this->matchRules( array(
            'defaultHostUri' => array( array( 'example.org', 'ger', 'bold_ger', 'default', 'de' ), array( 'example.org', 'eng', 'eng' ) ),
        ) ) ) );
        $this->assertNull( $c->resolveSiteAccess( 'example.org', '/' ), 'the browser chooses' );
        $this->assertNull( $c->resolveSiteAccess( 'example.org', '/kontakt' ) );
        $this->assertSame( 'bold_ger', $c->resolveSiteAccess( 'example.org', '/bold_ger/kontakt' ), 'a probe matched' );
        $this->assertSame( 'site', $c->resolveSiteAccess( 'other.org', '/' ), 'another host has no entry' );
        $this->assertSame( 'site', $this->contract( array( 'match' => $this->matchRules() ) )->resolveSiteAccess( 'example.org', '/' ),
                           'a contract without the setting answers as before' );
    }

    /** HC-14 */
    public function testMatchOrderAndWhatCannotBeKnown()
    {
        $rules = $this->matchRules();
        $this->assertSame( 'eng', $this->contract( array( 'match' => array( 'static' => 'eng' ) + $rules ) )->resolveSiteAccess( 'example.org', '/bold_ger' ) );
        $this->assertSame( 'site', $this->contract( array( 'match' => array( 'order' => array( 'none' ) ) + $rules ) )->resolveSiteAccess( 'example.org', '/bold_ger' ) );
        $this->assertSame( 'bold', $this->contract( array( 'match' => array( 'order' => array( 'host', 'uri' ) ) + $rules ) )->resolveSiteAccess( 'bold.example.org', '/eng' ) );
        // A rule that needs what the early exit does not have, before anything matched.
        foreach ( array( 'port', 'servervar', 'index' ) as $probe )
            $this->assertNull( $this->contract( array( 'match' => array( 'order' => array( $probe, 'uri' ) ) + $rules ) )->resolveSiteAccess( 'example.org', '/eng' ), $probe );
        // ... but after a rule that matched, it is never asked.
        $this->assertSame( 'eng', $this->contract( array( 'match' => array( 'order' => array( 'uri', 'port' ) ) + $rules ) )->resolveSiteAccess( 'example.org', '/eng' ) );
        foreach ( array( array( 'uriType' => 'regexp' ), array( 'uriType' => 'text' ),
                         array( 'order' => array( 'host' ), 'hostType' => 'element' ),
                         array( 'order' => array( 'host' ), 'hostType' => 'regexp' ) ) as $unsupported )
            $this->assertNull( $this->contract( array( 'match' => $unsupported + $rules ) )->resolveSiteAccess( 'example.org', '/eng' ), json_encode( $unsupported ) );
        // The index file in the path: eZSys strips it, not followed here.
        $this->assertNull( $this->contract( array( 'match' => $rules ) )->resolveSiteAccess( 'example.org', '/index.php/eng' ) );
        // A contract from before 'match': the host map.
        $old = $this->contract();
        $this->assertSame( 'site', $old->resolveSiteAccess( 'EXAMPLE.org:8080', '/eng' ) );
        $this->assertNull( $old->resolveSiteAccess( 'other.org', '/' ) );
        // Which siteaccesses are cached.
        $c = $this->contract( array( 'siteaccesses' => array( 'site', 'bold_ger' ) ) );
        $this->assertTrue( $c->cachesSiteAccess( 'bold_ger' ) );
        $this->assertFalse( $c->cachesSiteAccess( 'eng' ) );
        $this->assertFalse( $c->cachesSiteAccess( null ) );
        $this->assertTrue( $old->cachesSiteAccess( 'site' ) );
    }

    /** HC-15 */
    public function testSchemeAndHostAsTheKernelHasThem()
    {
        $c = $this->contract( array( 'sslPort' => '443' ) );
        $this->assertSame( array( 'http', 'example.org' ), $c->requestOrigin( array( 'HTTP_HOST' => 'example.org', 'SERVER_PORT' => '80' ) ) );
        $this->assertSame( array( 'https', 'example.org' ), $c->requestOrigin( array( 'HTTP_HOST' => 'example.org', 'HTTPS' => 'on' ) ) );
        $this->assertSame( array( 'http', 'example.org' ), $c->requestOrigin( array( 'HTTP_HOST' => 'example.org', 'HTTPS' => 'off' ) ) );
        $this->assertSame( array( 'https', 'example.org' ), $c->requestOrigin( array( 'HTTP_HOST' => 'example.org', 'SERVER_PORT' => '443' ) ) );
        $this->assertSame( array( 'https', 'example.org:443' ), $c->requestOrigin( array( 'HTTP_HOST' => 'example.org:443', 'SERVER_PORT' => '8080' ) ) );
        // A load balancer (10.0.0.5, trusted) that ends TLS and forwards to exp:8080.
        $c = $this->contract( array( 'sslPort' => '443', 'trustedProxies' => array( '10.0.0.0/8' ) ) );
        $lb = array( 'HTTP_HOST' => 'exp:8080', 'SERVER_PORT' => '8080', 'HTTP_X_FORWARDED_PROTO' => 'https', 'REMOTE_ADDR' => '10.0.0.5' );
        $this->assertSame( array( 'https', 'exp:8080' ), $c->requestOrigin( $lb ) );
        // Two trusted proxies: the host the outer one wrote, not the inner one's.
        $this->assertSame( array( 'https', 'www.example.org' ), $c->requestOrigin( $lb + array(
            'HTTP_X_FORWARDED_HOST' => 'www.example.org, proxy.lan', 'HTTP_X_FORWARDED_FOR' => '203.0.113.9, 10.0.0.4' ) ) );
        // One trusted proxy that appends: what the client sent on the left is not used.
        $this->assertSame( array( 'https', 'www.example.org' ), $c->requestOrigin( $lb + array(
            'HTTP_X_FORWARDED_HOST' => 'evil.example, www.example.org', 'HTTP_X_FORWARDED_FOR' => '203.0.113.9' ) ) );
        $this->assertSame( array( 'http', 'exp:8080' ), $c->requestOrigin( array( 'HTTP_X_FORWARDED_PROTO' => 'http' ) + $lb ) );
        $this->assertSame( array( 'https', 'exp:8080' ), $c->requestOrigin( array( 'HTTP_HOST' => 'exp:8080', 'HTTP_X_FORWARDED_PORT' => '443', 'REMOTE_ADDR' => '10.0.0.5' ) ) );
        $this->assertSame( array( 'http', 'exp:8080' ), $c->requestOrigin( array( 'HTTP_HOST' => 'exp:8080', 'HTTP_X_FORWARDED_PORT' => '80', 'REMOTE_ADDR' => '10.0.0.5' ) ) );
        $this->assertSame( array( 'https', 'exp:8080' ), $this->contract( array( 'sslProxyServerName' => 'lb1', 'trustedProxies' => array( '10.0.0.5' ) ) )
            ->requestOrigin( array( 'HTTP_HOST' => 'exp:8080', 'HTTP_X_FORWARDED_SERVER' => 'lb1', 'REMOTE_ADDR' => '10.0.0.5' ) ) );
        // The same headers from anyone else are what a visitor chose, and change nothing.
        $visitor = array( 'REMOTE_ADDR' => '203.0.113.9' ) + $lb + array( 'HTTP_X_FORWARDED_HOST' => 'evil.example' );
        $this->assertSame( array( 'http', 'exp:8080' ), $c->requestOrigin( $visitor ) );
        $this->assertSame( array( 'http', 'exp:8080' ), $c->requestOrigin( array( 'HTTP_HOST' => 'exp:8080', 'HTTP_X_FORWARDED_PORT' => '443', 'REMOTE_ADDR' => '203.0.113.9' ) ) );
        $this->assertSame( array( 'http', 'exp:8080' ), $this->contract( array( 'sslProxyServerName' => 'lb1', 'trustedProxies' => array( '10.0.0.5' ) ) )
            ->requestOrigin( array( 'HTTP_HOST' => 'exp:8080', 'HTTP_X_FORWARDED_SERVER' => 'lb1', 'REMOTE_ADDR' => '203.0.113.9' ) ) );
        // Without REMOTE_ADDR, or with no proxy trusted, nothing forwarded counts.
        $noPeer = $lb;
        unset( $noPeer['REMOTE_ADDR'] );
        $this->assertSame( array( 'http', 'exp:8080' ), $c->requestOrigin( $noPeer ) );
        $this->assertSame( array( 'http', 'exp:8080' ), $this->contract( array( 'trustedProxies' => array() ) )->requestOrigin( $lb ) );
        // A contract written before the setting trusts the loopback addresses, as the kernel does by default.
        $this->assertSame( array( 'https', 'exp:8080' ), $this->contract()->requestOrigin( array( 'REMOTE_ADDR' => '127.0.0.1' ) + $lb ) );
        $this->assertSame( array( 'http', 'exp:8080' ), $this->contract()->requestOrigin( $lb ) );
        // SSLPort elsewhere.
        $this->assertSame( array( 'https', 'example.org:8443' ), $this->contract( array( 'sslPort' => '8443' ) )
            ->requestOrigin( array( 'HTTP_HOST' => 'example.org:8443' ) ) );
    }

    /** HC-16 */
    public function testAUriSiteAccessBehindALoadBalancerIsFound()
    {
        $c = $this->contract( array( 'match' => $this->matchRules(), 'siteaccesses' => array( 'site', 'bold_ger' ),
                                     'sessionCookie' => array( 'site' => 'eZSESSID', 'bold_ger' => 'eZSESSID' ), 'sslPort' => '443',
                                     'trustedProxies' => array( '10.0.0.5' ) ) );
        // Stored as the kernel does: scheme, host and siteaccess from its own view of the request.
        $lb = array( 'HTTP_HOST' => 'exp:8080', 'SERVER_PORT' => '8080', 'HTTP_X_FORWARDED_PROTO' => 'https',
                     'HTTP_X_FORWARDED_HOST' => 'www.example.org', 'REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '10.0.0.5' );
        list( $scheme, $host ) = $c->requestOrigin( $lb );
        $sa = $c->resolveSiteAccess( $host, '/bold_ger/kontakt' );
        $this->assertSame( 'bold_ger', $sa );
        $key = $c->entryKey( $scheme, $host, $sa, '/bold_ger/kontakt', $c->anonymousContext( $sa ) );
        $c->storeEntry( $key, 200, array( 'Content-Type' => 'text/html' ), '<p>kontakt</p>', array( 'ez-all' ), array() );

        $base = array( 'uri' => '/bold_ger/kontakt', 'method' => 'GET', 'cookies' => array(), 'acceptEncoding' => '', 'ifNoneMatch' => null );
        // The early exit hands over $_SERVER.
        $hit = $c->serve( $base + array( 'server' => $lb, 'host' => 'exp:8080' ) );
        $this->assertSame( '<p>kontakt</p>', $hit[2] ?? null );
        // The web server's process hands over the headers, and the peer's address.
        $headers = array( 'host' => 'exp:8080', 'x-forwarded-proto' => 'https', 'x-forwarded-host' => 'www.example.org' );
        $hit = $c->serve( $base + array( 'scheme' => 'http', 'host' => 'exp:8080', 'port' => 8080,
            'headers' => $headers, 'remoteAddr' => '10.0.0.5' ) );
        $this->assertSame( '<p>kontakt</p>', $hit[2] ?? null );
        // Without the peer's address, or from a visitor, the forwarded headers are not believed: a miss.
        $this->assertNull( $c->serve( $base + array( 'scheme' => 'http', 'host' => 'exp:8080', 'port' => 8080, 'headers' => $headers ) ) );
        $this->assertNull( $c->serve( $base + array( 'scheme' => 'http', 'host' => 'exp:8080', 'port' => 8080,
            'headers' => $headers, 'remoteAddr' => '203.0.113.9' ) ) );
        $this->assertNull( $c->serve( $base + array( 'server' => array( 'REMOTE_ADDR' => '203.0.113.9' ) + $lb, 'host' => 'exp:8080' ) ) );
        // One that passes only host and scheme misses; it never gets another page.
        $this->assertNull( $c->serve( $base + array( 'scheme' => 'http', 'host' => 'exp:8080' ) ) );
        // Another siteaccess's URL, a siteaccess that is not cached.
        $this->assertNull( $c->serve( array( 'uri' => '/bold_ger/other' ) + $base + array( 'server' => $lb ) ) );
        $this->assertNull( $c->serve( array( 'uri' => '/eng/kontakt' ) + $base + array( 'server' => $lb ) ) );
        $this->assertSame( 'siteaccess', $c->lastReason );
    }

    /**
     * HC-17: the purge tags go out in one header, and only when TagHeader names
     * one. By default a hit carries none (the tags name internal ids); an old
     * contract's proxyHeaders sends nothing; ProxyHeaders=enabled still reads
     * as xkey; an invalid name is none.
     */
    public function testPurgeTagsAreOneHeaderAndOnlyWhenAskedFor()
    {
        $tags = array( 'ez-all', 'ez-location-2', 'ez-content-57' );
        $names = function ( array $response ) {
            return array_values( array_intersect( array_map( 'strtolower', array_keys( $response[1] ) ),
                                                  array( 'xkey', 'surrogate-key', 'cache-tag' ) ) );
        };

        $off = $this->contract();
        $this->storeAnonymous( $off, '/tags', '<p>t</p>', $tags );
        $hit = $off->serve( $this->request( '/tags' ) );
        $this->assertNotNull( $hit );
        $this->assertSame( array(), $names( $hit ), 'no tag header by default' );
        $this->assertSame( array(), $off->tagHeaders( $tags ) );

        $old = $this->contract( array( 'proxyHeaders' => true ) );
        $this->assertSame( array(), $names( $old->serve( $this->request( '/tags' ) ) ), 'an old contract sends none' );

        foreach ( array( 'xkey', 'Surrogate-Key', 'Cache-Tag' ) as $header )
        {
            $c = $this->contract( array( 'tagHeader' => $header ) );
            $hit = $c->serve( $this->request( '/tags' ) );
            $this->assertSame( array( strtolower( $header ) ), $names( $hit ), "exactly one header: $header" );
            $value = implode( $header === 'Cache-Tag' ? ',' : ' ', $tags );
            $this->assertSame( $value, $hit[1][$header], "$header: commas for Cloudflare, spaces otherwise" );
            $this->assertSame( array( $header => $value ), $c->tagHeaders( $tags ), 'MISS uses the same' );
        }

        $this->assertSame( '', ezpHttpCacheContract::tagHeaderName( 'disabled' ) );
        $this->assertSame( '', ezpHttpCacheContract::tagHeaderName( '' ) );
        $this->assertSame( 'xkey', ezpHttpCacheContract::tagHeaderName( 'disabled', 'enabled' ), 'ProxyHeaders=enabled' );
        $this->assertSame( 'Surrogate-Key', ezpHttpCacheContract::tagHeaderName( 'Surrogate-Key', 'enabled' ) );
        $this->assertSame( '', ezpHttpCacheContract::tagHeaderName( "x key\r\nX-Evil: 1" ), 'not a header name' );
        $this->assertSame( '', ezpHttpCacheContract::tagHeaderName( 'Content-Length' ), 'a framing header' );
    }

    /**
     * HC-18: request-shield in front (set cache-unknown-query hit-only) names
     * in REQUEST_SHIELD_CACHE_LOOKUP the page a request with a parameter no
     * key holds may be answered from. The early exit takes it for the same
     * path only; without it, or for another path, the query is a miss as before.
     */
    public function testAShieldLookupAnswersFromThePageWithoutTheParameter()
    {
        $c = $this->contract( array( 'queryParameters' => array( 'page' ) ) );
        $this->storeAnonymous( $c, '/news', '<p>news</p>' );
        $this->storeAnonymous( $c, '/news?page=2', '<p>news 2</p>' );

        $this->assertNull( $c->serve( $this->request( '/news?x=7' ) ), 'without request-shield: a miss' );
        $this->assertSame( 'query string', $c->lastReason );
        $hit = $c->serve( array( 'lookupUri' => '/news' ) + $this->request( '/news?x=7' ) );
        $this->assertSame( '<p>news</p>', $hit[2] ?? null, 'the page without the parameter' );
        $this->assertSame( 'HIT (request-shield lookup)', $hit[1]['X-Exp-Cache'] ?? null, 'and says how it was found' );
        $this->assertSame( 'HIT', $c->serve( $this->request( '/news' ) )[1]['X-Exp-Cache'] ?? null, 'a plain hit as before' );
        $hit = $c->serve( array( 'lookupUri' => '/news?page=2' ) + $this->request( '/news?page=2&x=7' ) );
        $this->assertSame( '<p>news 2</p>', $hit[2] ?? null, 'a parameter the key holds stays' );

        $this->assertNull( $c->serve( array( 'lookupUri' => '/other' ) + $this->request( '/news?x=7' ) ), 'another path: never' );
        $this->assertNull( $c->serve( array( 'lookupUri' => '/news?x=7' ) + $this->request( '/news?x=7' ) ), 'a lookup that is not allowed itself' );
        $this->assertNull( $c->serve( array( 'lookupUri' => 'news' ) + $this->request( '/news?x=7' ) ), 'not an absolute path' );
        $this->assertNull( $c->serve( array( 'lookupUri' => '/news#x' ) + $this->request( '/news?x=7' ) ), 'a fragment' );
        $this->assertSame( '/news', ezpHttpCacheContract::shieldLookupUri( '/news?x=7#top', '/news' ) );
        $this->assertNull( ezpHttpCacheContract::shieldLookupUri( '/news?x=7', null ) );
    }

    /**
     * HC-19: the lookup is taken only when it names exactly the request's own
     * parameters the key holds. A shield whose cache-query leaves out one of
     * QueryStringParameters, or a lookup naming other values, would answer a
     * request with another variant of the page.
     */
    public function testAShieldLookupNeverNamesAnotherVariantOfThePage()
    {
        $c = $this->contract( array( 'queryParameters' => array( 'page', 'sort' ) ) );
        $this->storeAnonymous( $c, '/news', '<p>news 1</p>' );
        $this->storeAnonymous( $c, '/news?page=2', '<p>news 2</p>' );
        $this->storeAnonymous( $c, '/news?page=2&sort=a', '<p>news 2 a</p>' );

        $this->assertNull( $c->serve( array( 'lookupUri' => '/news' ) + $this->request( '/news?page=2&x=7' ) ), 'a parameter the key holds left out' );
        $this->assertSame( 'query string', $c->lastReason );
        $this->assertNull( $c->serve( array( 'lookupUri' => '/news?page=2' ) + $this->request( '/news?page=3&x=7' ) ), 'another value' );
        $this->assertNull( $c->serve( array( 'lookupUri' => '/news?page=2' ) + $this->request( '/news?x=7' ) ), 'a parameter the request has not' );
        $hit = $c->serve( array( 'lookupUri' => '/news?page=2&sort=a' ) + $this->request( '/news?sort=a&x=7&page=2' ) );
        $this->assertSame( '<p>news 2 a</p>', $hit[2] ?? null, 'the same parameters in another order' );
        $this->assertSame( 'private, max-age=300', $hit[1]['Cache-Control'] ?? null, 'a proxy in front keeps no made-up address either' );
        $this->assertSame( 'public, max-age=300', $c->serve( $this->request( '/news?page=2' ) )[1]['Cache-Control'] ?? null, 'the page itself as before' );
        $this->assertSame( '/news?page=2', $c->keyedUri( '/news?x=7&page=2#top' ) );
    }

    /**
     * HC-20: a lookup never stores, so it must never become the request that
     * renders an expired page again: it is served the page as stale, and the
     * next request for the page itself refreshes it.
     */
    public function testAShieldLookupNeverTakesTheRefreshOfAnExpiredPage()
    {
        $c = $this->contract();
        list( $key ) = $this->storeAnonymous( $c, '/news', '<p>news</p>' );
        $meta = json_decode( file_get_contents( $this->metaFile( $key ) ), true );
        $meta['created'] -= 3610;
        file_put_contents( $this->metaFile( $key ), json_encode( $meta ) );

        $hit = $c->serve( array( 'lookupUri' => '/news' ) + $this->request( '/news?x=7' ) );
        $this->assertSame( 'STALE (request-shield lookup)', $hit[1]['X-Exp-Cache'] ?? null );
        $this->assertNull( $c->serve( $this->request( '/news' ) ), 'the page itself renders it again' );
        $this->assertSame( 'expired, refreshing', $c->lastReason );
    }

    /** HC-21: the purged tags the state keeps are bounded; more purge every page. */
    /** Two servers of a cluster: each its own cache folder, one shared state folder (or none). */
    private function servers( $shared = true )
    {
        foreach ( array( 'a', 'b', 'shared' ) as $d )
        {
            if ( !is_dir( $this->dir . '/' . $d ) )
                mkdir( $this->dir . '/' . $d, 0770, true );
        }
        $sharedDir = $shared ? $this->dir . '/shared' : '';
        return array( $this->contract( array( 'dir' => $this->dir . '/a', 'sharedDir' => $sharedDir ) ),
                      $this->contract( array( 'dir' => $this->dir . '/b', 'sharedDir' => $sharedDir ) ) );
    }

    /** HC-23 */
    public function testATagPurgeOnOneServerReachesEveryServerOfACluster()
    {
        list( $a, $b ) = $this->servers();
        list( $onA ) = $this->storeAnonymous( $a, '/page', 'A', array( 'ez-all', 'n42' ) );
        list( $onB ) = $this->storeAnonymous( $b, '/page', 'B', array( 'ez-all', 'n42' ) );
        list( $otherB ) = $this->storeAnonymous( $b, '/other', 'O', array( 'ez-all', 'n43' ) );
        $this->assertNotNull( $b->loadEntry( $onB ) );
        usleep( 1000 );
        $a->purgeTags( array( 'n42' ) );
        $this->assertNull( $a->loadEntry( $onA ), 'purged where the change was made' );
        // server b, in a later request (a new contract, as the early exit makes one per request)
        list( , $b2 ) = $this->servers();
        $this->assertNull( $b2->loadEntry( $onB ), 'purged on the other server too' );
        $this->assertSame( 'purged', $b2->lastReason );
        $this->assertNotNull( $b2->loadEntry( $otherB ), 'a page without the tag stays' );
        $this->assertFileExists( $this->dir . '/shared/state.ser' );
    }

    /** HC-24 */
    public function testAFullPurgeOnOneServerReachesEveryServerAndContextsStayEachServers()
    {
        list( $a, $b ) = $this->servers();
        $contextB = $b->anonymousContext( 'site' );
        list( $onB ) = $this->storeAnonymous( $b, '/page', 'B' );
        usleep( 1000 );
        $a->bumpGeneration();
        list( , $b2 ) = $this->servers();
        $this->assertNull( $b2->loadEntry( $onB ) );
        $this->assertSame( $contextB, $b2->anonymousContext( 'site' ), 'the generation (and so the context) is this server\'s own' );
        // pages stored after the purge are current again
        usleep( 1000 );
        list( $again ) = $this->storeAnonymous( $b2, '/page', 'B2' );
        $this->assertNotNull( $b2->loadEntry( $again ) );
    }

    /** HC-25 */
    public function testWithoutASharedStateAPurgeStaysTheServersOwn()
    {
        list( $a, $b ) = $this->servers( false );
        $this->assertNull( $a->sharedStatePath() );
        list( $onB ) = $this->storeAnonymous( $b, '/page', 'B', array( 'ez-all', 'n42' ) );
        usleep( 1000 );
        $a->purgeTags( array( 'n42' ) );
        $a->bumpGeneration();
        list( , $b2 ) = $this->servers( false );
        $this->assertNotNull( $b2->loadEntry( $onB ) );
        $this->assertFileDoesNotExist( $this->dir . '/shared/state.ser' );
        $this->assertFileExists( $this->dir . '/a/state.ser' );
    }

    /** HC-26 */
    public function testAMissingOrUnreadableSharedStatePurgesNothing()
    {
        list( , $b ) = $this->servers();
        list( $onB ) = $this->storeAnonymous( $b, '/page', 'B', array( 'ez-all', 'n42' ) );
        list( , $b2 ) = $this->servers();
        $this->assertNotNull( $b2->loadEntry( $onB ), 'no shared state yet' );
        file_put_contents( $this->dir . '/shared/state.ser', 'not a state' );
        list( , $b3 ) = $this->servers();
        $this->assertNotNull( $b3->loadEntry( $onB ), 'a broken shared state' );
    }

    /** Two servers as servers() makes them, reading the shared state through APCu for $time seconds. */
    private function cachedServers( $time )
    {
        if ( !function_exists( 'apcu_enabled' ) || !apcu_enabled() )
            $this->markTestSkipped( 'APCu is not usable here (apc.enable_cli)' );
        foreach ( array( 'a', 'b', 'shared' ) as $d )
        {
            if ( !is_dir( $this->dir . '/' . $d ) )
                mkdir( $this->dir . '/' . $d, 0770, true );
        }
        $config = array( 'sharedDir' => $this->dir . '/shared', 'apcu' => true, 'sharedStateCacheTime' => $time );
        return array( $this->contract( array( 'dir' => $this->dir . '/a' ) + $config ),
                      $this->contract( array( 'dir' => $this->dir . '/b' ) + $config ) );
    }

    /**
     * HC-27: with SharedStateCacheTime a server reads the shared state from APCu; another server's purge reaches it
     * once the copy is due, its own purges at once.
     */
    public function testACachedSharedStateIsReadAgainWhenDueAndOwnPurgesApplyAtOnce()
    {
        list( $a, $b ) = $this->cachedServers( 30 );
        list( $onB ) = $this->storeAnonymous( $b, '/page', 'B', array( 'ez-all', 'n42' ) );
        $this->assertNotNull( $b->loadEntry( $onB ), 'reads the shared state into APCu' );
        $key = 'exphttpcache:shared:' . md5( $this->dir . '/shared/state.ser' );
        $this->assertIsArray( apcu_fetch( $key ) );
        usleep( 1000 );
        // the purge of server a, written to the shared file only (another server's APCu is not this one's)
        $a->purgeTags( array( 'n42' ) );
        apcu_store( $key, array( microtime( true ), array( 'generation' => 1, 'genTime' => 0, 'tags' => array() ) ) );
        list( , $b2 ) = $this->cachedServers( 30 );
        $this->assertNotNull( $b2->loadEntry( $onB ), 'within the cache time the copy answers' );
        apcu_store( $key, array( microtime( true ) - 31, array( 'generation' => 1, 'genTime' => 0, 'tags' => array() ) ) );
        list( , $b3 ) = $this->cachedServers( 30 );
        $this->assertNull( $b3->loadEntry( $onB ), 'once due, the file is read again' );
        $this->assertSame( 'purged', $b3->lastReason );

        // a purge made on this server applies here at once, whatever the copy said
        list( $onB4 ) = $this->storeAnonymous( $b3, '/other', 'O', array( 'ez-all', 'n43' ) );
        usleep( 1000 );
        $b3->purgeTags( array( 'n43' ) );
        list( , $b4 ) = $this->cachedServers( 30 );
        $this->assertNull( $b4->loadEntry( $onB4 ) );
        $this->assertArrayHasKey( 'n43', apcu_fetch( $key )[1]['tags'], 'the copy is the state just written' );
        apcu_delete( $key );
    }

    /** HC-28: while one request reads the due shared state, the others answer with the copy; a failed read keeps it. */
    public function testADueSharedStateIsReadByOneRequestAndAFailedReadKeepsTheCopy()
    {
        list( $a ) = $this->cachedServers( 2 );
        $key = 'exphttpcache:shared:' . md5( $this->dir . '/shared/state.ser' );
        $copy = array( 'generation' => 1, 'genTime' => 0, 'tags' => array( 'n7' => 123.0 ) );
        file_put_contents( $this->dir . '/shared/state.ser', serialize( array( 'generation' => 1, 'genTime' => 0, 'tags' => array( 'n8' => 456.0 ) ) ) );

        apcu_store( $key, array( microtime( true ) - 10, $copy ) );
        apcu_store( $key . ':reading', 1, 60 );
        $this->assertSame( array( 'n7' => 123.0 ), $a->state()['tags'], 'another request is reading: the copy answers' );

        apcu_delete( $key . ':reading' );
        list( $a2 ) = $this->cachedServers( 2 );
        $this->assertSame( array( 'n8' => 456.0 ), $a2->state()['tags'], 'due and nobody reading: the file' );
        $this->assertFalse( apcu_exists( $key . ':reading' ) );

        // the shared disk fails: the copy stays, and is not read again before the cache time
        rename( $this->dir . '/shared/state.ser', $this->dir . '/shared/gone.ser' );
        apcu_store( $key, array( microtime( true ) - 10, $copy ) );
        list( $a3 ) = $this->cachedServers( 2 );
        $this->assertSame( array( 'n7' => 123.0 ), $a3->state()['tags'] );
        $this->assertGreaterThan( microtime( true ) - 1, apcu_fetch( $key )[0] );
        apcu_delete( $key );
    }

    /** HC-29: a cache time of 0 (or APCu off) reads the shared file on every lookup, as before. */
    public function testWithoutACacheTimeTheSharedStateIsReadEveryTime()
    {
        list( $a ) = $this->cachedServers( 0 );
        $key = 'exphttpcache:shared:' . md5( $this->dir . '/shared/state.ser' );
        file_put_contents( $this->dir . '/shared/state.ser', serialize( array( 'generation' => 1, 'genTime' => 0, 'tags' => array( 'n9' => 1.0 ) ) ) );
        $this->assertSame( array( 'n9' => 1.0 ), $a->state()['tags'] );
        $this->assertFalse( apcu_exists( $key ) );
        $c = $this->contract( array( 'dir' => $this->dir . '/a', 'sharedDir' => $this->dir . '/shared', 'apcu' => false, 'sharedStateCacheTime' => 30 ) );
        $this->assertSame( array( 'n9' => 1.0 ), $c->state()['tags'] );
        $this->assertFalse( apcu_exists( $key ) );
    }

    public function testTooManyPurgedTagsPurgeEveryPage()
    {
        $c = $this->contract();
        list( $key ) = $this->storeAnonymous( $c, '/page', 'body', array( 'ez-all', 'l2' ) );
        usleep( 1000 );
        $tags = array();
        for ( $i = 0; $i <= ezpHttpCacheContract::MAX_PURGED_TAGS; $i++ )
            $tags[] = 'rl' . ( 100000 + $i );
        $state = $c->purgeTags( $tags );
        $this->assertSame( array( 'ez-all' ), array_keys( $state['tags'] ) );
        $this->assertNull( $c->loadEntry( $key ), 'every page is purged' );
        $c->purgeTags( array( 'l9' ) );
        $this->assertCount( 2, $c->state()['tags'], 'and the next purge adds to it as before' );
    }

    /**
     * HC-22: the listener stores nothing request-shield marked allow-uncached;
     * any other value, or none, leaves the decision as it was.
     */
    public function testTheListenerStoresNothingRequestShieldMarksAllowUncached()
    {
        require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachelistener.php';
        $reason = new ReflectionMethod( 'ezpHttpCacheListener', 'uncacheableReason' );
        if ( PHP_VERSION_ID < 80100 )
            $reason->setAccessible( true );
        $saved = array( $_SERVER, $_POST, $GLOBALS['ezpRequestRuleNoStore'] ?? null, $GLOBALS['eZCurrentAccess'] ?? null );
        try
        {
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_POST = array();
            unset( $GLOBALS['ezpRequestRuleNoStore'], $GLOBALS['eZCurrentAccess'], $_SERVER['REQUEST_SHIELD'] );
            $this->assertNull( $reason->invoke( null, '<p>page</p>' ), 'without request-shield' );
            $_SERVER['REQUEST_SHIELD'] = 'allow';
            $this->assertNull( $reason->invoke( null, '<p>page</p>' ), 'allowed' );
            $_SERVER['REQUEST_SHIELD'] = 'allow-uncached';
            $this->assertSame( 'request-shield: not for a cache', $reason->invoke( null, '<p>page</p>' ) );
            $this->assertSame( 'empty', $reason->invoke( null, '' ), 'the reasons before it come first, as before' );
        }
        finally
        {
            list( $_SERVER, $_POST ) = $saved;
            if ( $saved[2] !== null )
                $GLOBALS['ezpRequestRuleNoStore'] = $saved[2];
            if ( $saved[3] !== null )
                $GLOBALS['eZCurrentAccess'] = $saved[3];
        }
    }

    /**
     * HC-23: a page with the debug report of its request is never stored. The report (and the Exp Debug bar's
     * panel height of the viewer, data-exp-debug-panel-height) belongs to one request: stored, a reload showed the
     * old report and the old height, and a report shown by IP reached everyone sharing the anonymous context.
     */
    public function testAPageWithTheDebugReportIsNeverStored()
    {
        require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachelistener.php';
        $reason = new ReflectionMethod( 'ezpHttpCacheListener', 'uncacheableReason' );
        if ( PHP_VERSION_ID < 80100 )
            $reason->setAccessible( true );
        $saved = array( $_SERVER, $_POST, $GLOBALS['ezpRequestRuleNoStore'] ?? null, $GLOBALS['eZCurrentAccess'] ?? null );
        try
        {
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $_POST = array();
            unset( $GLOBALS['ezpRequestRuleNoStore'], $GLOBALS['eZCurrentAccess'], $_SERVER['REQUEST_SHIELD'] );
            $bar = '<html><body><p>page</p><div id="debug" class="exp-debug" data-exp-debug-bar="2"><h2><a href="#debug-end">Exp Debug</a></h2>'
                 . '<div id="debug-details" role="region" aria-label="Debug report" data-exp-debug-panel-height="630" data-exp-debug-panel-store="preference">'
                 . '</div></div></body></html>';
            $this->assertSame( 'debug report', $reason->invoke( null, $bar ), 'the Exp Debug bar' );
            $this->assertSame( 'debug report', $reason->invoke( null, '<p>page</p><div id="debug"><h2><a href="#debug-end">Exp Debug </a></h2></div>' ),
                'the classic report' );
            $this->assertSame( 'debug report', $reason->invoke( null, "<p>page</p><div id='debug'>\n</div>" ) );
            // what the debug report itself renders is the real thing
            $debugGlobals = array();
            foreach ( array( 'eZDebugGlobalInstance', 'eZDebugEnabled', 'eZDebugLogOnly', 'eZDebugAlwaysLog', 'eZDebugLogFileEnabled' ) as $key )
                $debugGlobals[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
            unset( $GLOBALS['eZDebugAlwaysLog'], $GLOBALS['eZDebugLogFileEnabled'] );
            $GLOBALS['eZDebugGlobalInstance'] = $instance = new eZDebug();
            $GLOBALS['eZDebugEnabled'] = true;
            $GLOBALS['eZDebugLogOnly'] = false;
            $dir = 'var/tmp/phpunit-httpcache-debug-' . getmypid() . '/';
            @mkdir( $dir, 0777, true );
            foreach ( $instance->LogFiles as $level => $file )
                $instance->LogFiles[$level] = array( $dir, $file[1] );
            ob_start();
            $report = eZDebug::printReport( false, true, true );
            ob_end_clean();
            foreach ( glob( $dir . '*' ) as $file )
                unlink( $file );
            @rmdir( $dir );
            foreach ( $debugGlobals as $key => $value )
            {
                if ( $value === null )
                    unset( $GLOBALS[$key] );
                else
                    $GLOBALS[$key] = $value[0];
            }
            $this->assertIsString( $report );
            $this->assertSame( 'debug report', $reason->invoke( null, '<html><body><p>page</p>' . $report . '</body></html>' ), 'the rendered report' );
            // pages that only mention debug are stored as before
            $this->assertNull( $reason->invoke( null, '<p>page</p><div id="debugger">x</div><div class="debug">y</div>' ) );
            $this->assertNull( $reason->invoke( null, '<p>page</p><a href="#debug">debug</a>' ) );
        }
        finally
        {
            list( $_SERVER, $_POST ) = $saved;
            if ( $saved[2] !== null )
                $GLOBALS['ezpRequestRuleNoStore'] = $saved[2];
            if ( $saved[3] !== null )
                $GLOBALS['eZCurrentAccess'] = $saved[3];
        }
    }

    /** HC-30 */
    public function testStoredAnonymousPageIsSentWithTheHeadersOfTheNextHit()
    {
        require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachelistener.php';
        $c = $this->contract();
        list( , $meta ) = $this->storeAnonymous( $c, '/page', '<p>page</p>' );
        $sent = ezpHttpCacheListener::sharedAnswerHeaders( $meta );
        $hit = $c->serve( $this->request() );
        $this->assertSame( 'HIT', $hit[1]['X-Exp-Cache'] );
        $this->assertSame( 'public, max-age=' . ezpHttpCacheContract::HIT_MAX_AGE, $sent['Cache-Control'] );
        $this->assertSame( $hit[1]['Cache-Control'], $sent['Cache-Control'], 'the same lifetime as the answer from the cache' );
        $this->assertSame( $hit[1]['ETag'], $sent['ETag'], 'a revalidation of the first copy is answered 304 by the cache' );
        $this->assertSame( $hit[1]['Vary'], $sent['Vary'] );

        $request = $this->request();
        $request['ifNoneMatch'] = $sent['ETag'];
        $this->assertSame( 304, $c->serve( $request )[0] );

        // A page that expires sooner ({cache_until()}) is kept no longer than that
        $key = $c->entryKey( 'https', 'example.org', 'site', '/soon', $c->anonymousContext( 'site' ) );
        $now = time();
        $soon = $c->storeEntry( $key, 200, array(), '<p>soon</p>', array( 'ez-all' ), array(), null, $now + 40 );
        $this->assertSame( 'public, max-age=40', ezpHttpCacheListener::sharedAnswerHeaders( $soon, $now )['Cache-Control'] );
    }

    /** HC-31 */
    public function testOtherSessionStorageNeverWritesOverTheContract()
    {
        require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachelistener.php';
        $files = array( 'sessionSavePath' => '/var/lib/php/session', 'sessionRedis' => null );
        $otherFiles = array( 'sessionSavePath' => '/tmp/sessions', 'sessionRedis' => null );
        $redis = array( 'sessionSavePath' => '', 'sessionRedis' => array( '127.0.0.1', 6379, 'PHPREDIS_SESSION:', 0 ) );
        $otherRedis = array( 'sessionSavePath' => '', 'sessionRedis' => array( '127.0.0.1', 6379, 'PHPREDIS_SESSION:', 5 ) );
        $none = array( 'sessionSavePath' => '', 'sessionRedis' => null );

        $this->assertTrue( ezpHttpCacheListener::storageDiffers( $redis, $files ), 'files over a redis contract (the empty path)' );
        $this->assertTrue( ezpHttpCacheListener::storageDiffers( $files, $redis ) );
        $this->assertTrue( ezpHttpCacheListener::storageDiffers( $files, $otherFiles ) );
        $this->assertTrue( ezpHttpCacheListener::storageDiffers( $redis, $otherRedis ), 'another redis database' );
        $this->assertFalse( ezpHttpCacheListener::storageDiffers( $redis, $redis ) );
        $this->assertFalse( ezpHttpCacheListener::storageDiffers( $files, $files ) );
        $this->assertFalse( ezpHttpCacheListener::storageDiffers( $none, $files ), 'nothing known: the server writes it' );
        $this->assertFalse( ezpHttpCacheListener::storageDiffers( array( 'sessionSavePath' => '/var/lib/php/session' ), $files ),
                            'a contract written before sessionRedis existed' );
    }

    /** HC-32 */
    public function testClientStaleWindowsInThePublicCacheControl()
    {
        require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachelistener.php';
        // Off by default: the Cache-Control is exactly as before
        $off = $this->contract();
        $this->storeAnonymous( $off, '/page', '<p>page</p>' );
        $this->assertSame( array( 0, 0 ), $off->clientStale() );
        $this->assertSame( 'public, max-age=' . ezpHttpCacheContract::HIT_MAX_AGE, $off->serve( $this->request() )[1]['Cache-Control'] );

        // Asked for: the answer from the cache and the render that stored the page say the same
        $c = $this->contract( array( 'clientSwr' => 86400, 'clientSie' => 3600 ) );
        list( , $meta ) = $this->storeAnonymous( $c, '/swr', '<p>swr</p>' );
        $want = 'public, max-age=' . ezpHttpCacheContract::HIT_MAX_AGE . ', stale-while-revalidate=86400, stale-if-error=3600';
        $hit = $c->serve( $this->request( '/swr' ) );
        $this->assertSame( 'HIT', $hit[1]['X-Exp-Cache'] );
        $this->assertSame( $want, $hit[1]['Cache-Control'] );
        $this->assertSame( $want, ezpHttpCacheListener::sharedAnswerHeaders( $meta, null, $c->clientStale() )['Cache-Control'] );
        $this->assertSame( 'public, max-age=' . ezpHttpCacheContract::HIT_MAX_AGE, ezpHttpCacheListener::sharedAnswerHeaders( $meta )['Cache-Control'],
                           'callers that pass no windows send none' );

        // A page with its own expiry ({cache_until()}) is never allowed past it
        $now = time();
        $this->assertSame( 'public, max-age=40', ezpHttpCacheContract::publicCacheControl( array( 'expires' => $now + 40 ), $now, array( 86400, 3600 ) ) );
        $this->assertSame( 'public, max-age=300, stale-while-revalidate=100, stale-if-error=100',
                           ezpHttpCacheContract::publicCacheControl( array( 'expires' => $now + 400 ), $now, array( 86400, 3600 ) ) );
        $this->assertSame( 'public, max-age=300, stale-while-revalidate=60',
                           ezpHttpCacheContract::publicCacheControl( array(), $now, array( 60, 0 ) ), 'a window of 0 is left out' );
        $this->assertSame( 'public, max-age=300', ezpHttpCacheContract::publicCacheControl( array(), $now, array( -5, -1 ) ) );
    }

    /** Every file of an entry, as names. */
    private function filesOf( $key )
    {
        return array_map( 'basename', glob( $this->dir . '/e/' . substr( $key, 0, 2 ) . '/' . $key . '.*' ) ?: array() );
    }

    /** Dates every file of an entry $seconds back; the metadata itself still says the page was made now. */
    private function age( $key, $seconds )
    {
        foreach ( $this->filesOf( $key ) as $name )
            touch( $this->dir . '/e/' . substr( $key, 0, 2 ) . '/' . $name, time() - $seconds );
    }

    /** HC-32 */
    public function testCleanupJudgesByTheFileDateFirst()
    {
        $c = $this->contract();
        list( $keep ) = $this->storeAnonymous( $c, '/keep', 'keep' );
        list( $old ) = $this->storeAnonymous( $c, '/old', 'old' );
        list( $renewed ) = $this->storeAnonymous( $c, '/renewed', 'renewed' );
        $this->age( $old, 90000 );
        $this->age( $renewed, 90000 );
        $this->storeAnonymous( $c, '/renewed', 'renewed' );
        file_put_contents( $this->dir . '/contract.php.1.2.tmp', '' );
        touch( $this->dir . '/contract.php.1.2.tmp', time() - 90000 );
        $counts = $c->gc();
        // the metadata of /old says "made now": only its file date can have decided
        $this->assertSame( array(), $this->filesOf( $old ), 'the metadata and the body go together' );
        $this->assertSame( array( 1, 1, 1, 2 ), array( $counts['entries'], $counts['bodies'], $counts['tmp'], $counts['kept'] ) );
        $this->assertTrue( $counts['complete'] );
        $this->assertCount( 2, $this->filesOf( $keep ) );
        $this->assertCount( 2, $this->filesOf( $renewed ), 'a page of the same content stored again has new files' );
        $this->assertSame( 'renewed', $c->loadEntry( $renewed )[1] );
        $this->assertFileDoesNotExist( $this->dir . '/contract.php.1.2.tmp' );
        $this->assertFileDoesNotExist( $this->dir . '/' . ezpHttpCacheContract::GC_POSITION_FILE );
    }

    /** HC-33 */
    public function testCleanupInPortionsContinuesWhereItStopped()
    {
        $c = $this->contract();
        $old = $keep = array();
        for ( $i = 0; $i < 30; $i++ )
        {
            list( $key ) = $this->storeAnonymous( $c, '/page' . $i, 'page ' . $i );
            if ( $i % 3 )
            {
                $this->age( $key, 90000 );
                $old[] = $key;
            }
            else
                $keep[] = $key;
        }
        $limits = array( 'files' => 7, 'continue' => true );
        $removed = $runs = $looked = 0;
        do
        {
            $counts = $c->gc( 120, $limits );
            $removed += $counts['entries'];
            $looked += $counts['looked'];
            $runs++;
            $this->assertLessThanOrEqual( 8, $counts['looked'], 'a run ends at the first entry after the limit' );
            foreach ( $old as $key )
                $this->assertContains( count( $this->filesOf( $key ) ), array( 0, 2 ), 'never half an entry' );
            $this->assertSame( !$counts['complete'], is_file( $this->dir . '/' . ezpHttpCacheContract::GC_POSITION_FILE ) );
        }
        while ( !$counts['complete'] && $runs < 50 );
        $this->assertTrue( $counts['complete'] );
        $this->assertSame( 8, $runs );
        $this->assertSame( 60, $looked, 'every file once' );
        $this->assertSame( 20, $removed );
        foreach ( $keep as $key )
            $this->assertNotNull( $c->loadEntry( $key ) );
        // a run without "continue" always looks at everything, and a damaged position is not followed
        file_put_contents( $this->dir . '/' . ezpHttpCacheContract::GC_POSITION_FILE, '../../x' );
        $this->assertSame( 20, $c->gc( 120, array( 'continue' => true ) )['looked'] );
        $this->assertSame( 20, $c->gc()['looked'] );
        // the time limit
        $this->assertFalse( $c->gc( 120, array( 'seconds' => 0.0000001 ) )['complete'] );
    }

    /** HC-34 */
    public function testPageWrittenDuringTheCleanupSurvives()
    {
        $c = new ezpHttpCacheContractTestLoad( $this->contract()->config );
        list( $renewed ) = $this->storeAnonymous( $c, '/renewed', 'before' );
        $this->age( $renewed, 90000 );
        // gcLoad() is asked after a folder was listed and before its entries are looked at
        $test = $this;
        $c->onLoad = function () use ( $test, $c ) {
            $test->storeAnonymous( $c, '/renewed', 'after' );
            return 0;
        };
        $counts = $c->gc( 120, array( 'load' => 10 ) );
        $this->assertSame( 0, $counts['entries'] );
        $this->assertSame( 1, $counts['kept'] );
        $this->assertSame( 'after', $c->loadEntry( $renewed )[1] );
        $this->assertCount( 2, $this->filesOf( $renewed ) );
    }

    /** HC-35 */
    public function testCleanupWaitsForTheLoad()
    {
        $c = new ezpHttpCacheContractTestLoad( $this->contract()->config );
        list( $old ) = $this->storeAnonymous( $c, '/old', 'old' );
        $this->age( $old, 90000 );
        $c->onLoad = function () { return 11; };
        $counts = $c->gc( 120, array( 'load' => 10, 'continue' => true ) );
        $this->assertFalse( $counts['complete'] );
        $this->assertSame( ezpHttpCacheContract::GC_LOAD_WAIT, $counts['waited'] );
        $this->assertCount( 2, $this->filesOf( $old ), 'nothing is removed while the load is high' );
        $loads = array( 12, 11, 10 );
        $c->onLoad = function () use ( &$loads ) { return count( $loads ) > 1 ? array_shift( $loads ) : $loads[0]; };
        $counts = $c->gc( 120, array( 'load' => 10, 'continue' => true ) );
        $this->assertTrue( $counts['complete'] );
        $this->assertSame( 10, $counts['waited'] );
        $this->assertSame( array(), $this->filesOf( $old ) );
    }
}

/** A contract whose load average the test says, and that never sleeps. */
class ezpHttpCacheContractTestLoad extends ezpHttpCacheContract
{
    public $onLoad;

    protected function gcLoad()
    {
        return (float)call_user_func( $this->onLoad );
    }

    protected function gcSleep( $seconds )
    {
    }
}
