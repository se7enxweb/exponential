<?php
/**
 * An answer from the role-aware HTTP cache (the early exit, Velocity's application cache) to a signed-in visitor or a
 * visitor with a session is theirs alone: Cache-Control: private, no-store, Pragma: no-cache, no Last-Modified, ETag
 * or Expires, and never a 304. Before, a signed-in visitor got "private, no-cache, must-revalidate" with an ETag and
 * the stored Last-Modified: the browser kept the page, and after a logout a cache in front answered its revalidation
 * from the anonymous copy with 304, so the signed-in page was shown again.
 *
 *  PA-01 — Scope=all: a signed-in visitor's hit is private, no-store, without validators, whatever the entry kept
 *  PA-02 — Scope=all: a signed-in visitor's If-None-Match is never answered 304
 *  PA-03 — Scope=all and Scope=anonymous: a visitor with a session of nobody signed in gets the anonymous page,
 *          private, no-store, without validators
 *  PA-04 — An anonymous visitor without a session keeps the public answer, its ETag and its 304
 *  PA-05 — personalAnswerHeaders() removes the validators in any spelling and keeps the other headers
 *
 * No database, no kernel: the contract is pure PHP.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group httpcache
 */

require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachecontract.php';

#[\PHPUnit\Framework\Attributes\Group('httpcache')]
class ezpHttpCachePersonalAnswerTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $sessions;

    protected function setUp(): void
    {
        $base = is_dir( __DIR__ . '/../../../../../var/tmp' ) ? realpath( __DIR__ . '/../../../../../var/tmp' ) : sys_get_temp_dir();
        $this->dir = $base . '/httpcache-personal-' . getmypid() . '-' . mt_rand();
        $this->sessions = $this->dir . '-sessions';
        mkdir( $this->dir, 0770, true );
        mkdir( $this->sessions, 0770, true );
    }

    protected function tearDown(): void
    {
        foreach ( array( $this->dir, $this->sessions ) as $d )
        {
            if ( !is_dir( $d ) )
                continue;
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $d, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST ) as $f )
                $f->isDir() ? rmdir( $f->getPathname() ) : unlink( $f->getPathname() );
            rmdir( $d );
        }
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

    private function request( array $cookies = array(), $ifNoneMatch = null )
    {
        return array( 'scheme' => 'https', 'host' => 'example.org', 'uri' => '/page', 'method' => 'GET',
                      'cookies' => $cookies, 'acceptEncoding' => '', 'ifNoneMatch' => $ifNoneMatch );
    }

    /** Pages stored with the headers a render had before: Last-Modified, an ETag, Expires */
    private function storePages( ezpHttpCacheContract $c )
    {
        $rendered = array( 'Content-Type' => 'text/html', 'Last-Modified' => 'Sat, 12 Dec 2026 22:00:00 GMT',
                           'etag' => '"old"', 'Expires' => 'Mon, 26 Jul 1997 05:00:00 GMT',
                           'Cache-Control' => 'no-cache, must-revalidate' );
        $c->storeEntry( $c->entryKey( 'https', 'example.org', 'site', '/page', $c->anonymousContext( 'site' ) ),
                        200, $rendered, '<p>anonymous page</p>', array( 'ez-all' ), array() );
        $role = $c->roleContext( array( 1, 3 ), array(), 'site' );
        $c->storeRecord( 14, $role );
        $c->storeEntry( $c->entryKey( 'https', 'example.org', 'site', '/page', $role ),
                        200, $rendered, '<p>member page of user 14</p>', array( 'ez-all' ), array() );
    }

    private function session( $userID )
    {
        $sid = substr( str_repeat( dechex( $userID + 10 ), 26 ), 0, 26 );
        file_put_contents( $this->sessions . '/sess_' . $sid, $userID ? 'eZUserLoggedInID|i:' . $userID . ';' : 'eZGlobalSection|a:0:{}' );
        return $sid;
    }

    private function assertPersonal( array $headers, $what )
    {
        $this->assertSame( 'private, no-store', $headers['Cache-Control'], $what );
        $this->assertSame( 'no-cache', $headers['Pragma'], $what );
        foreach ( array_keys( $headers ) as $name )
            $this->assertNotContains( strtolower( $name ), array( 'last-modified', 'etag', 'expires' ), $what . ': ' . $name );
    }

    /** PA-01 */
    public function testASignedInHitIsNeverStoredAndCarriesNoValidator()
    {
        $c = $this->contract();
        $this->storePages( $c );
        $hit = $c->serve( $this->request( array( 'eZSESSID' => $this->session( 14 ), 'is_logged_in' => 'true' ) ) );
        $this->assertNotNull( $hit, (string)$c->lastReason );
        $this->assertSame( '<p>member page of user 14</p>', $hit[2] );
        $this->assertPersonal( $hit[1], 'signed-in hit' );
    }

    /** PA-02 */
    public function testASignedInRevalidationIsNeverAnswered304()
    {
        $c = $this->contract();
        $this->storePages( $c );
        $cookies = array( 'eZSESSID' => $this->session( 14 ), 'is_logged_in' => 'true' );
        $first = $c->serve( $this->request( $cookies ) );
        $this->assertNotNull( $first, (string)$c->lastReason );
        // whatever validator a browser kept from before the change
        foreach ( array( '"old"', '*' ) as $etag )
        {
            $again = $c->serve( $this->request( $cookies, $etag ) );
            $this->assertSame( 200, $again[0], $etag );
            $this->assertSame( '<p>member page of user 14</p>', $again[2] );
        }
    }

    public static function scopes()
    {
        return array( 'all' => array( 'all' ), 'anonymous' => array( 'anonymous' ) );
    }

    /** PA-03 */
    #[\PHPUnit\Framework\Attributes\DataProvider('scopes')]
    public function testAVisitorWithASessionGetsTheAnonymousPageAsTheirOwn( $scope )
    {
        $c = $this->contract( array( 'scope' => $scope ) );
        $this->storePages( $c );
        $hit = $c->serve( $this->request( array( 'eZSESSID' => $this->session( 0 ) ) ) );
        $this->assertNotNull( $hit, (string)$c->lastReason );
        $this->assertSame( '<p>anonymous page</p>', $hit[2] );
        $this->assertPersonal( $hit[1], 'anonymous session hit, Scope=' . $scope );
    }

    /** PA-04 */
    #[\PHPUnit\Framework\Attributes\DataProvider('scopes')]
    public function testAnAnonymousVisitorWithoutSessionKeepsThePublicAnswer( $scope )
    {
        $c = $this->contract( array( 'scope' => $scope ) );
        $this->storePages( $c );
        $hit = $c->serve( $this->request() );
        $this->assertNotNull( $hit, (string)$c->lastReason );
        $this->assertStringStartsWith( 'public, max-age=', $hit[1]['Cache-Control'] );
        $this->assertArrayHasKey( 'ETag', $hit[1] );
        $this->assertSame( 304, $c->serve( $this->request( array(), $hit[1]['ETag'] ) )[0] );
    }

    /** PA-05 */
    public function testPersonalAnswerHeadersRemoveTheValidatorsInAnySpelling()
    {
        $out = ezpHttpCacheContract::personalAnswerHeaders( array(
            'last-modified' => 'x', 'ETAG' => '"e"', 'expires' => 'y', 'cache-control' => 'public, max-age=60',
            'PRAGMA' => '', 'Content-Type' => 'text/html', 'X-Exp-Cache' => 'HIT',
        ) );
        $this->assertSame( array( 'Content-Type' => 'text/html', 'X-Exp-Cache' => 'HIT',
                                  'Cache-Control' => 'private, no-store', 'Pragma' => 'no-cache' ), $out );
    }
}

?>
