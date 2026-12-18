<?php
/**
 * The key of the OAuth consent form is the same when the form is shown (the app's GET) and when Authorize is posted
 * (the form's hidden fields), whatever the app left out: an authorize request without scope (the Exponential App)
 * showed the consent page again after every Authorize, because the GET had no scope and the POST an empty one.
 *
 * No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expOAuthConsentKeyTest extends PHPUnit\Framework\TestCase
{
    /** What the consent form posts back for a GET's parameters (design/standard/templates/oauth/authorize.tpl) */
    private static function posted( $clientId, $redirectUri, $responseType, $scope, $state, $challenge, $method )
    {
        return array( $clientId, $redirectUri, $responseType, $scope === false ? '' : $scope,
                      $state, $challenge, $challenge === false ? false : expOAuthPkce::normalizeMethod( $method ) );
    }

    public static function requests()
    {
        $uri = 'https://se7enxweb.github.io/exponential-app/web/oauth/callback';
        return array(
            'no scope (Exponential App)' => array( 'exponential-app', $uri, 'code', false, 'st', 'ch', 'S256' ),
            'empty scope' => array( 'exponential-app', $uri, 'code', '', 'st', 'ch', 'S256' ),
            'a scope' => array( 'exponential-app', $uri, 'code', 'read edit', 'st', 'ch', 'S256' ),
            'no state' => array( 'exponential-app', $uri, 'code', false, false, 'ch', 'S256' ),
            'challenge without method' => array( 'exponential-app', $uri, 'code', false, 'st', 'ch', false ),
            'no challenge (confidential client)' => array( 'abc', 'https://app.example.com/cb', 'code', false, 'st', false, false ),
        );
    }

    /**
     * @dataProvider requests
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('requests')]
    public function testGetAndPostGiveTheSameKey( $clientId, $redirectUri, $responseType, $scope, $state, $challenge, $method )
    {
        $get = expOAuthConsent::key( $clientId, $redirectUri, $responseType, $scope, $state, $challenge, $method );
        $post = call_user_func_array( array( 'expOAuthConsent', 'key' ), self::posted( $clientId, $redirectUri, $responseType, $scope, $state, $challenge, $method ) );
        $this->assertSame( $get, $post );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', $get );
    }

    public function testAnotherRequestGetsAnotherKey()
    {
        $base = array( 'exponential-app', 'https://a.example/cb', 'code', false, 'st', 'ch', 'S256' );
        $key = call_user_func_array( array( 'expOAuthConsent', 'key' ), $base );
        foreach ( array( 0 => 'other-app', 1 => 'https://b.example/cb', 3 => 'admin', 4 => 'st2', 5 => 'ch2', 6 => 'plain' ) as $i => $value )
        {
            $other = $base;
            $other[$i] = $value;
            $this->assertNotSame( $key, call_user_func_array( array( 'expOAuthConsent', 'key' ), $other ), "parameter $i" );
        }
    }

    public function testTheViewUsesTheKey()
    {
        $source = (string)file_get_contents( dirname( __DIR__, 5 ) . '/kernel/private/modules/oauth/authorize.php' );
        $this->assertStringContainsString( 'expOAuthConsent::key(', $source );
    }
}
