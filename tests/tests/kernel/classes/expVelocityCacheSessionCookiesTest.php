<?php
/**
 * File containing the expVelocityCacheSessionCookiesTest class.
 *
 * Which cookies keep a request away from Velocity's response cache, as the kernel configures it (DB-less):
 *
 *  VS-01  the session cookie is a skip cookie that only says a session exists (Q.web.cache.skip.sessionCookies);
 *         is_logged_in, set for a signed-in visitor, is never one, so it still bypasses the cache
 *  VS-02  a SkipCookies list without the session cookie names no session cookie
 *  VS-03  SessionCookiesServed=disabled names none: the session cookie bypasses the cache as before
 *  VS-04  the session's own paths: the built-in list (basket, user, editing), or SessionPaths[] instead
 *  VS-05  the default handler names PHP's session cookie
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expVelocityCacheSessionCookiesTest extends ezpTestCase
{
    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        parent::tearDown();
    }

    private function velocity()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'Session', 'SessionNameHandler', 'custom' );
        ezpINIHelper::setINISetting( 'site.ini', 'Session', 'SessionNamePrefix', 'eZSESSID' );
        return expVelocity::create( 'velocity.ini', 'qbix' );
    }

    /** VS-01 */
    public function testTheSessionCookieAloneIsNoSignIn()
    {
        $velocity = $this->velocity();
        $skip = $velocity->sessionCookies();
        $this->assertSame( array( 'eZSESSID', 'is_logged_in' ), $skip );
        $this->assertSame( array( 'eZSESSID' ), $velocity->cacheSessionCookies( $skip ) );
        $this->assertNotContains( 'is_logged_in', $velocity->cacheSessionCookies( $skip ) );
    }

    /** VS-02 */
    public function testOnlyASessionCookieOnTheSkipList()
    {
        $this->assertSame( array(), $this->velocity()->cacheSessionCookies( array( 'is_logged_in' ) ) );
    }

    /** VS-03 */
    public function testSwitchedOff()
    {
        $velocity = $this->velocity();
        ezpINIHelper::setINISetting( 'velocity.ini', 'CacheSettings', 'SessionCookiesServed', 'disabled' );
        $this->assertSame( array(), $velocity->cacheSessionCookies( array( 'eZSESSID', 'is_logged_in' ) ) );
    }

    /** VS-04 */
    public function testSessionPaths()
    {
        $velocity = $this->velocity();
        ezpINIHelper::setINISetting( 'velocity.ini', 'CacheSettings', 'SessionPaths', array() );
        $paths = $velocity->cacheSessionPaths();
        foreach ( array( '/user/', '/shop/', '/basket', '/content/edit', '/notification/' ) as $path )
            $this->assertContains( $path, $paths );

        ezpINIHelper::setINISetting( 'velocity.ini', 'CacheSettings', 'SessionPaths', array( ' /my-account/ ', '' ) );
        $this->assertSame( array( '/my-account/' ), $velocity->cacheSessionPaths() );
    }

    /** VS-05 */
    public function testTheDefaultHandler()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'Session', 'SessionNameHandler', 'default' );
        $velocity = expVelocity::create( 'velocity.ini', 'qbix' );
        $skip = $velocity->sessionCookies();
        $name = (string)ini_get( 'session.name' ) !== '' ? (string)ini_get( 'session.name' ) : 'PHPSESSID';
        $this->assertSame( array( $name ), $velocity->cacheSessionCookies( $skip ) );
    }
}
