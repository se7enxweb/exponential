<?php
/**
 * A logout is seen at the next page, also behind a front cache. Pages of a signed-in visitor (or of a visitor with a
 * session) answer Cache-Control: private, no-store without Last-Modified or ETag, so the browser keeps none of them;
 * the logout answers Clear-Site-Data: "cache" and removes the is_logged_in cookie.
 *
 * Before: the signed-in page went out with no-cache, must-revalidate and a Last-Modified of now. The browser kept it
 * and asked for it again after the logout with If-Modified-Since and no session cookie; the front cache (enterngx,
 * Cloudflare) answered from its older anonymous copy with 304 Not Modified, and the browser showed the signed-in page
 * again. The session itself had ended.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('user')]
class expLogoutNoStoreTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 4 );
    }

    public function testASignedInPageIsNeverStoredAndCarriesNoValidator()
    {
        $headers = ezpKernelWeb::personalPageHeaders( true, true );
        $this->assertIsArray( $headers );
        $this->assertSame( 'private, no-store', $headers['set']['Cache-Control'] );
        $this->assertContains( 'Last-Modified', $headers['remove'] );
        $this->assertContains( 'ETag', $headers['remove'] );
    }

    public function testAPageOfAVisitorWithASessionIsNeverStored()
    {
        $headers = ezpKernelWeb::personalPageHeaders( false, true );
        $this->assertSame( 'private, no-store', $headers['set']['Cache-Control'] );
        $this->assertContains( 'Last-Modified', $headers['remove'] );
    }

    public function testASignedInPageWithoutSessionIsNeverStored()
    {
        // HTTP basic or a token: signed in without a session
        $headers = ezpKernelWeb::personalPageHeaders( true, false );
        $this->assertSame( 'private, no-store', $headers['set']['Cache-Control'] );
    }

    public function testAnAnonymousPageKeepsItsHeaders()
    {
        $this->assertNull( ezpKernelWeb::personalPageHeaders( false, false ) );
    }

    public function testThePersonalHeadersAreSentAfterTheModuleRanAndBeforeTheRedirect()
    {
        $source = file_get_contents( self::root() . '/kernel/private/classes/ezpkernelweb.php' );
        $dispatch = strpos( $source, '$moduleResult = $this->dispatchLoop();' );
        $send = strpos( $source, 'self::sendPersonalPageHeaders();' );
        $redirect = strpos( $source, '$redirect = $this->redirect();' );
        $this->assertNotFalse( $dispatch );
        $this->assertNotFalse( $send, 'the kernel sends the headers of personal pages' );
        $this->assertNotFalse( $redirect );
        $this->assertGreaterThan( $dispatch, $send, 'after the module: a sign-in or sign-out in it counts' );
        $this->assertLessThan( $redirect, $send, 'before the redirect, which returns early' );
    }

    public function testTheLogoutClearsTheBrowsersCacheAndIsNotStored()
    {
        $headers = eZUser::logoutResponseHeaders();
        $this->assertSame( '"cache"', $headers['Clear-Site-Data'] );
        $this->assertSame( 'private, no-store', $headers['Cache-Control'] );
    }

    public function testLogoutEndsTheBrowserStateAfterTheSessionAndRemovesIsLoggedIn()
    {
        $source = file_get_contents( self::root() . '/kernel/classes/datatypes/ezuser/ezuser.php' );
        $start = strpos( $source, 'static function logoutCurrent()' );
        $end = strpos( $source, 'static function updateLastVisitByLogout(' );
        $this->assertNotFalse( $start );
        $this->assertNotFalse( $end );
        $body = substr( $source, $start, $end - $start );
        $remove = strpos( $body, 'eZSession::remove();' );
        $browser = strpos( $body, 'self::endBrowserState();' );
        $this->assertNotFalse( $remove );
        $this->assertNotFalse( $browser, 'logoutCurrent() ends the browser state' );
        $this->assertGreaterThan( $remove, $browser, 'after the session, with the cookie parameters the site sets' );

        $method = new ReflectionMethod( 'eZUser', 'endBrowserState' );
        $lines = array_slice( file( $method->getFileName() ), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1 );
        $code = implode( '', $lines );
        $this->assertMatchesRegularExpression( "/setcookie\\( 'is_logged_in', '', array\\( 'expires' => 1 \\) \\+ eZSession::siteCookieOptions\\(\\) \\)/", $code );
        $this->assertStringContainsString( "unset( \$_COOKIE['is_logged_in'] );", $code );
        $this->assertStringContainsString( "header_remove( 'Last-Modified' );", $code );
    }

    public function testNoUserRowSurvivesTheNextRequestInAPersistentWorker()
    {
        expRequestObjectCache::configure( null, true );
        try
        {
            expRequestObjectCache::set( 'user', 14, array( 'contentobject_id' => 14, 'login' => 'one' ) );
            expRequestObjectCache::get( 'user', 14, $found );
            $this->assertTrue( $found );
            // expKernelServiceScope::DEFAULT_RESET_HOOKS 'objectcache': the next request starts empty
            $hooks = expKernelServiceScope::DEFAULT_RESET_HOOKS;
            $this->assertSame( array( 'expRequestObjectCache', 'resetRequest' ), $hooks['objectcache'] );
            call_user_func( $hooks['objectcache'] );
            expRequestObjectCache::get( 'user', 14, $found );
            $this->assertFalse( $found );
            $this->assertSame( 0, expRequestObjectCache::count() );
        }
        finally
        {
            expRequestObjectCache::configure( null, null );
        }
    }
}

?>
