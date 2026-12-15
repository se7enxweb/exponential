<?php
/**
 * LiteSpeed Cache headers (httpcache.ini [LiteSpeedSettings], 6.0.15).
 *
 *  LS-01 — Detection: LSAPI, LiteSpeed's SERVER_SOFTWARE or LSWS_EDITION; nothing else (Apache, nginx, CLI)
 *  LS-02 — auto is active only under LiteSpeed, enabled always, disabled never
 *  LS-03 — A content view for an anonymous visitor: public, max-age 300, tags with the prefix and ez-all
 *  LS-04 — Never past the page's own expiry; an expired page is no-cache
 *  LS-05 — no-cache: POST, a status other than 200, an uncached siteaccess (admin), no view (edit, module views),
 *          Set-Cookie, a bypass reason, a query parameter that is not allowed, the kill switch
 *  LS-06 — A signed-in user's page: private 120 by default; bypass: no-cache; vary: public with the vary cookie
 *  LS-07 — vary falls back to private for a user without a role value and for a page kept for one session
 *  LS-08 — A POST of a signed-in user (or with a session) purges their private pages
 *  LS-09 — Tags: comma-separated, prefixed, ez-all first and once; nothing with a space, comma or quote
 *  LS-10 — Tracking parameters (utm_*, gclid, fbclid, msclkid, mc_*) never make a page uncacheable
 *  LS-11 — The kernel cache's own answers: public with tags for a visitor without a session, no-cache for a personal
 *          answer and under the kill switch, nothing when LiteSpeed is not active
 *  LS-13 — Public copies only for PublicSchemes[] (https): LSCache does not key on X-Forwarded-Proto
 *  LS-14 — A new installation under LiteSpeed (or EXP_INSTALL_LITESPEED=1) gets Enabled=auto and the purge driver
 *  LS-12 — The tag header X-LiteSpeed-Tag is comma-separated with the prefix (TagHeader=X-LiteSpeed-Tag)
 *
 * No database, no kernel: the decision is a pure function.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group httpcache
 */

require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachecontract.php';
require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezplitespeedcache.php';

#[\PHPUnit\Framework\Attributes\Group('httpcache')]
class ezpLiteSpeedCacheTest extends PHPUnit\Framework\TestCase
{
    private static function settings( array $over = array() )
    {
        return $over + array( 'enabled' => 'auto', 'signedIn' => 'private', 'publicMaxAge' => 300, 'privateMaxAge' => 120,
                              'tagPrefix' => 'auto', 'siteaccesses' => array( 'site' ), 'purgeOwnPrivate' => true,
                              'queryParameters' => array(), 'schemes' => array( 'https' ) );
    }

    private static function page( array $over = array() )
    {
        return $over + array( 'killed' => false, 'method' => 'GET', 'status' => 200, 'cachedSiteAccess' => true, 'view' => true,
                              'private' => false, 'bypass' => null, 'setCookie' => false, 'registered' => false, 'session' => false,
                              'query' => false, 'maxAge' => null, 'tags' => array( 'ez-all', 'c57', 'l2', 'pl1' ), 'prefix' => 'eabc123_',
                              'vary' => '', 'scheme' => 'https' );
    }

    public function testDetection()
    {
        $this->assertTrue( ezpLiteSpeedCache::detected( array(), 'litespeed' ) );
        $this->assertTrue( ezpLiteSpeedCache::detected( array( 'SERVER_SOFTWARE' => 'LiteSpeed' ), 'fpm-fcgi' ) );
        $this->assertTrue( ezpLiteSpeedCache::detected( array( 'LSWS_EDITION' => 'Openlitespeed 1.9.6' ), 'cgi-fcgi' ) );
        $this->assertFalse( ezpLiteSpeedCache::detected( array( 'SERVER_SOFTWARE' => 'Apache' ), 'fpm-fcgi' ) );
        $this->assertFalse( ezpLiteSpeedCache::detected( array( 'SERVER_SOFTWARE' => 'nginx/1.27' ), 'fpm-fcgi' ) );
        $this->assertFalse( ezpLiteSpeedCache::detected( array(), 'cli' ) );
    }

    public function testActive()
    {
        $ls = array( 'SERVER_SOFTWARE' => 'LiteSpeed' );
        $apache = array( 'SERVER_SOFTWARE' => 'Apache' );
        $this->assertTrue( ezpLiteSpeedCache::active( self::settings(), $ls ) );
        $this->assertFalse( ezpLiteSpeedCache::active( self::settings(), $apache ) );
        $this->assertTrue( ezpLiteSpeedCache::active( self::settings( array( 'enabled' => 'enabled' ) ), $apache ) );
        $this->assertFalse( ezpLiteSpeedCache::active( self::settings( array( 'enabled' => 'disabled' ) ), $ls ) );
    }

    public function testAnonymousContentViewIsPublic()
    {
        $h = ezpLiteSpeedCache::decide( self::page(), self::settings() );
        $this->assertSame( 'public,max-age=300', $h['X-LiteSpeed-Cache-Control'] );
        $this->assertSame( 'eabc123_ez-all,eabc123_c57,eabc123_l2,eabc123_pl1', $h['X-LiteSpeed-Tag'] );
        $this->assertArrayNotHasKey( 'X-LiteSpeed-Vary', $h );
        $this->assertArrayNotHasKey( 'X-LiteSpeed-Purge', $h );
    }

    public function testOwnExpiry()
    {
        $this->assertSame( 'public,max-age=42', ezpLiteSpeedCache::decide( self::page( array( 'maxAge' => 42 ) ), self::settings() )['X-LiteSpeed-Cache-Control'] );
        $this->assertSame( 'public,max-age=300', ezpLiteSpeedCache::decide( self::page( array( 'maxAge' => 9000 ) ), self::settings() )['X-LiteSpeed-Cache-Control'] );
        $this->assertSame( array( 'X-LiteSpeed-Cache-Control' => 'no-cache' ), ezpLiteSpeedCache::decide( self::page( array( 'maxAge' => -5 ) ), self::settings() ) );
    }

    public static function noCacheCases()
    {
        return array(
            'POST' => array( array( 'method' => 'POST' ) ),
            'PUT' => array( array( 'method' => 'PUT' ) ),
            '404' => array( array( 'status' => 404 ) ),
            '302' => array( array( 'status' => 302 ) ),
            'admin siteaccess' => array( array( 'cachedSiteAccess' => false ) ),
            'no view (edit, module)' => array( array( 'view' => false ) ),
            'Set-Cookie' => array( array( 'setCookie' => true ) ),
            'bypass reason' => array( array( 'bypass' => 'cache_ttl=0' ) ),
            'query string' => array( array( 'query' => true ) ),
            'kill switch' => array( array( 'killed' => true ) ),
            'plain HTTP (shares a copy with HTTPS behind a TLS proxy)' => array( array( 'scheme' => 'http' ) ),
            'kill switch, signed in' => array( array( 'killed' => true, 'registered' => true ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('noCacheCases')]
    /** @dataProvider noCacheCases */
    public function testNoCache( array $over )
    {
        $h = ezpLiteSpeedCache::decide( self::page( $over ), self::settings() );
        $this->assertSame( 'no-cache', $h['X-LiteSpeed-Cache-Control'] );
        $this->assertArrayNotHasKey( 'X-LiteSpeed-Tag', $h );
    }

    public function testSignedInModes()
    {
        $signedIn = self::page( array( 'registered' => true, 'vary' => 'r0le' ) );
        $h = ezpLiteSpeedCache::decide( $signedIn, self::settings() );
        $this->assertSame( 'private,max-age=120', $h['X-LiteSpeed-Cache-Control'] );
        $this->assertArrayNotHasKey( 'X-LiteSpeed-Vary', $h );
        $this->assertSame( array( 'X-LiteSpeed-Cache-Control' => 'no-cache' ), ezpLiteSpeedCache::decide( $signedIn, self::settings( array( 'signedIn' => 'bypass' ) ) ) );
        $h = ezpLiteSpeedCache::decide( $signedIn, self::settings( array( 'signedIn' => 'vary' ) ) );
        $this->assertSame( 'public,max-age=300', $h['X-LiteSpeed-Cache-Control'] );
        $this->assertSame( 'cookie=_lscache_vary', $h['X-LiteSpeed-Vary'] );
        // anonymous pages vary on the same cookie, so they are one copy for everyone without it
        $h = ezpLiteSpeedCache::decide( self::page(), self::settings( array( 'signedIn' => 'vary' ) ) );
        $this->assertSame( 'cookie=_lscache_vary', $h['X-LiteSpeed-Vary'] );
        // an anonymous visitor with a session is never shared
        $h = ezpLiteSpeedCache::decide( self::page( array( 'session' => true ) ), self::settings() );
        $this->assertSame( 'private,max-age=120', $h['X-LiteSpeed-Cache-Control'] );
    }

    public function testVaryFallsBackToPrivate()
    {
        $vary = self::settings( array( 'signedIn' => 'vary' ) );
        $this->assertSame( 'private,max-age=120', ezpLiteSpeedCache::decide( self::page( array( 'registered' => true, 'vary' => '' ) ), $vary )['X-LiteSpeed-Cache-Control'] );
        $this->assertSame( 'private,max-age=120', ezpLiteSpeedCache::decide( self::page( array( 'registered' => true, 'vary' => 'r', 'private' => true ) ), $vary )['X-LiteSpeed-Cache-Control'] );
        $this->assertSame( 'no-cache', ezpLiteSpeedCache::decide( self::page( array( 'registered' => true ) ), self::settings( array( 'privateMaxAge' => 0 ) ) )['X-LiteSpeed-Cache-Control'] );
    }

    public function testPostPurgesOwnPrivatePages()
    {
        $h = ezpLiteSpeedCache::decide( self::page( array( 'method' => 'POST', 'registered' => true ) ), self::settings() );
        $this->assertSame( 'private,*', $h['X-LiteSpeed-Purge'] );
        $this->assertSame( 'no-cache', $h['X-LiteSpeed-Cache-Control'] );
        $h = ezpLiteSpeedCache::decide( self::page( array( 'method' => 'POST' ) ), self::settings() );
        $this->assertArrayNotHasKey( 'X-LiteSpeed-Purge', $h );
        $h = ezpLiteSpeedCache::decide( self::page( array( 'method' => 'POST', 'registered' => true ) ), self::settings( array( 'purgeOwnPrivate' => false ) ) );
        $this->assertArrayNotHasKey( 'X-LiteSpeed-Purge', $h );
    }

    public function testTagValue()
    {
        $this->assertSame( 'p_ez-all,p_l2,p_c5', ezpLiteSpeedCache::tagValue( array( 'l2', 'ez-all', 'c5', 'l2' ), 'p_' ) );
        $this->assertSame( 'ez-all,l2', ezpLiteSpeedCache::tagValue( array( 'l2', 'bad tag', 'x,y', 'q"' ), '' ) );
    }

    public function testQueryStrings()
    {
        $this->assertFalse( ezpLiteSpeedCache::queryUncacheable( '/news', array() ) );
        $this->assertFalse( ezpLiteSpeedCache::queryUncacheable( '/news?utm_source=x&utm_campaign=y&gclid=1&fbclid=2&msclkid=3&mc_cid=4&mc_eid=5', array() ) );
        $this->assertTrue( ezpLiteSpeedCache::queryUncacheable( '/news?page=2', array() ) );
        $this->assertFalse( ezpLiteSpeedCache::queryUncacheable( '/news?page=2&utm_medium=m', array( 'page' ) ) );
    }

    public function testKernelCacheAnswers()
    {
        $ls = array( 'enabled' => 'enabled', 'publicMaxAge' => 300, 'signedIn' => 'private', 'prefix' => 'p_', 'killFile' => '' );
        $meta = array( 'tags' => array( 'ez-all', 'l2' ), 'expires' => null );
        $h = ezpHttpCacheContract::liteSpeedAnswerHeaders( $ls, $meta, false, array() );
        $this->assertSame( 'public,max-age=300', $h['X-LiteSpeed-Cache-Control'] );
        $this->assertSame( 'p_ez-all,p_l2', $h['X-LiteSpeed-Tag'] );
        $this->assertSame( array( 'X-LiteSpeed-Cache-Control' => 'no-cache' ), ezpHttpCacheContract::liteSpeedAnswerHeaders( $ls, $meta, true, array() ) );
        $this->assertSame( array(), ezpHttpCacheContract::liteSpeedAnswerHeaders( array( 'enabled' => 'auto' ) + $ls, $meta, false, array( 'SERVER_SOFTWARE' => 'Apache' ) ) );
        $this->assertSame( array(), ezpHttpCacheContract::liteSpeedAnswerHeaders( array(), $meta, false, array() ) );
        $kill = tempnam( sys_get_temp_dir(), 'lsk' );
        try
        {
            $this->assertSame( array( 'X-LiteSpeed-Cache-Control' => 'no-cache' ),
                ezpHttpCacheContract::liteSpeedAnswerHeaders( array( 'killFile' => $kill ) + $ls, $meta, false, array() ) );
        }
        finally
        {
            unlink( $kill );
        }
        $h = ezpHttpCacheContract::liteSpeedAnswerHeaders( $ls, array( 'tags' => array(), 'expires' => time() + 30 ), false, array() );
        $this->assertMatchesRegularExpression( '/^public,max-age=(29|30)$/', $h['X-LiteSpeed-Cache-Control'] );
    }

    public function testTagHeaderValue()
    {
        $this->assertSame( 'p_ez-all,p_l2', ezpHttpCacheContract::tagHeaderValue( 'X-LiteSpeed-Tag', array( 'l2' ), 'p_' ) );
        $this->assertSame( 'l2 c5', ezpHttpCacheContract::tagHeaderValue( 'xkey', array( 'l2', 'c5' ), 'p_' ) );
        $this->assertSame( 'l2,c5', ezpHttpCacheContract::tagHeaderValue( 'Cache-Tag', array( 'l2', 'c5' ) ) );
    }

    public function testInstallDetection()
    {
        $this->assertTrue( ezpLiteSpeedCache::installDetected( array( 'SERVER_SOFTWARE' => 'LiteSpeed' ), array(), 'litespeed' ) );
        $this->assertTrue( ezpLiteSpeedCache::installDetected( array(), array( 'EXP_INSTALL_LITESPEED' => '1' ), 'cli' ) );
        $this->assertFalse( ezpLiteSpeedCache::installDetected( array( 'SERVER_SOFTWARE' => 'Apache' ), array(), 'fpm-fcgi' ) );
        $this->assertFalse( ezpLiteSpeedCache::installDetected( array(), array(), 'cli' ) );
    }

    public function testInstallSettings()
    {
        $s = ezpLiteSpeedCache::installSettings( 'www.example.com/', 'site', '/srv/x/settings/override/litespeed-purge.token' );
        $this->assertSame( 'auto', $s['httpcache.ini']['LiteSpeedSettings']['Enabled'] );
        $this->assertSame( array( 'site' ), $s['httpcache.ini']['LiteSpeedSettings']['CachedSiteAccesses'] );
        $this->assertSame( 'X-LiteSpeed-Tag', $s['httpcache.ini']['HttpCacheSettings']['TagHeader'] );
        $this->assertSame( 'enabled', $s['exp_proxy_purge.ini']['GeneralSettings']['Enabled'] );
        $this->assertSame( array( 'litespeed' ), $s['exp_proxy_purge.ini']['GeneralSettings']['Drivers'] );
        $this->assertSame( array( 'https://www.example.com' ), $s['exp_proxy_purge.ini']['GeneralSettings']['SiteUrls'] );
        $this->assertSame( 'litespeed', $s['exp_proxy_purge.ini']['Driver_litespeed']['Type'] );
        $this->assertSame( array( 'http://intra.test' ), ezpLiteSpeedCache::installSettings( 'http://intra.test/index.php', 'site', 't' )['exp_proxy_purge.ini']['GeneralSettings']['SiteUrls'] );
    }
}
