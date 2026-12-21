<?php
/**
 * oauth/authorize redirects only to the end point of a known client (RFC 6749, section 4.1.2.1): with no client ID,
 * an unknown client or a redirect_uri that is not the client's end point it answers 400 Bad Request with no
 * Location, where it sent the browser to any redirect_uri of the request before. Errors after the end point is
 * validated (a missing response_type, access_denied) still go to the client's end point.
 *
 * The view runs in a PHP process of its own with stand-ins for the kernel classes it calls before the login
 * (fixtures/authorize_harness.php). No kernel, database or siteaccess.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/oauth/ezpOauthAuthorizeRedirectTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class ezpOauthAuthorizeRedirectTest extends PHPUnit\Framework\TestCase
{
    const ENDPOINT = 'https://client.example/callback';

    /** @return array the JSON object the harness printed */
    private function authorize( array $get, array $post = array(), array $extra = array() )
    {
        $line = array( ...expTestBarePhpCommand(), '-d', 'display_errors=stderr', __DIR__ . '/fixtures/authorize_harness.php',
                       json_encode( array( 'get' => $get, 'post' => $post ) + $extra ) );
        $process = proc_open( $line, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
        $this->assertIsResource( $process );
        $out = stream_get_contents( $pipes[1] );
        $err = stream_get_contents( $pipes[2] );
        fclose( $pipes[1] );
        fclose( $pipes[2] );
        $this->assertSame( 0, proc_close( $process ), $out . $err );
        $this->assertSame( '', $err );
        $result = json_decode( $out, true );
        $this->assertIsArray( $result, $out );
        return $result;
    }

    public static function refusedProvider()
    {
        return array(
            'no redirect_uri'         => array( array( 'client_id' => 'known-client', 'response_type' => 'code' ) ),
            'no client ID'            => array( array( 'redirect_uri' => 'https://evil.example/', 'response_type' => 'code' ) ),
            'unknown client'          => array( array( 'redirect_uri' => 'https://evil.example/', 'client_id' => 'nobody', 'response_type' => 'code' ) ),
            'foreign redirect_uri'    => array( array( 'redirect_uri' => 'https://evil.example/', 'client_id' => 'known-client', 'response_type' => 'code' ) ),
            'longer redirect_uri'     => array( array( 'redirect_uri' => self::ENDPOINT . '.evil.example/', 'client_id' => 'known-client', 'response_type' => 'code' ) ),
            'no client, no type'      => array( array( 'redirect_uri' => 'https://evil.example/' ) ),
            'redirect_uri as array'   => array( array( 'redirect_uri' => array( self::ENDPOINT ), 'client_id' => 'known-client', 'response_type' => 'code' ) ),
            'client ID as array'      => array( array( 'redirect_uri' => self::ENDPOINT, 'client_id' => array( 'known-client' ), 'response_type' => 'code' ) ),
            'empty redirect_uri of a client stored without end point' => array( array( 'redirect_uri' => '', 'client_id' => 'no-endpoint-client', 'response_type' => 'code' ) ),
            'unknown client by POST'  => array( array(), array( 'AuthorizeButton' => '1', 'redirect_uri' => 'https://evil.example/', 'client_id' => 'nobody' ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refusedProvider')]
    public function testAnUnvalidatedRedirectUriIsNotFollowed( array $get, array $post = array() )
    {
        $this->assertSame( array( 'status' => '400 Bad Request', 'location' => null ), $this->authorize( $get, $post ) );
    }

    public function testAMissingResponseTypeGoesToTheClientsEndPoint()
    {
        $this->assertSame(
            array( 'status' => '302 Found',
                   'location' => self::ENDPOINT . '?error=invalid_request&error_description=' . urlencode( 'Missing response_type parameter' ) ),
            $this->authorize( array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'known-client' ) ) );
    }

    public function testAValidRequestGoesOnToTheLogin()
    {
        $this->assertSame( array( 'reached' => 'login' ),
                           $this->authorize( array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'known-client', 'response_type' => 'code' ) ) );
    }

    private static function validRequest( $responseType = 'code' )
    {
        return array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'known-client', 'response_type' => $responseType );
    }

    public static function deniedAccessProvider()
    {
        return array(
            // the result of the old check "!$access['accessWord'] == 'yes'" was false for every one of these
            'no policy'                    => array( array( 'accessWord' => 'no' ) ),
            'limited to another siteaccess' => array( array( 'accessWord' => 'limited', 'policies' => array( array( 'SiteAccess' => array( (string)crc32( 'other' ) ) ) ) ) ),
            'limited without policies'     => array( array( 'accessWord' => 'limited', 'policies' => array() ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('deniedAccessProvider')]
    public function testASignedInUserWithoutThePolicyIsSentBackWithAccessDenied( array $access )
    {
        $this->assertSame(
            array( 'status' => '302 Found',
                   'location' => self::ENDPOINT . '?error=access_denied&error_description=' . urlencode( 'The user may not authorize clients' ) ),
            $this->authorize( self::validRequest(), array(), array( 'user' => $access, 'siteaccess' => 'site' ) ) );
    }

    public static function allowedAccessProvider()
    {
        return array(
            'every function'             => array( array( 'accessWord' => 'yes' ) ),
            'limited to this siteaccess' => array( array( 'accessWord' => 'limited', 'policies' => array( array( 'SiteAccess' => array( sprintf( '%u', crc32( 'site' ) ) ) ) ) ) ),
            'limited, no siteaccess limitation' => array( array( 'accessWord' => 'limited', 'policies' => array( array( 'Section' => array( '1' ) ) ) ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('allowedAccessProvider')]
    public function testASignedInUserWithThePolicyGoesOnToTheAuthorization( array $access )
    {
        $this->assertSame( array( 'reached' => 'authorization' ),
                           $this->authorize( self::validRequest(), array(), array( 'user' => $access, 'siteaccess' => 'site' ) ) );
    }

    public function testThePolicyCheckCanBeSwitchedOffForAnUpgrade()
    {
        $this->assertSame( array( 'reached' => 'authorization' ),
                           $this->authorize( self::validRequest(), array(),
                                             array( 'user' => array( 'accessWord' => 'no' ), 'requirePolicy' => 'disabled' ) ) );
        $this->assertSame( '302 Found',
                           $this->authorize( self::validRequest(), array(),
                                             array( 'user' => array( 'accessWord' => 'no' ), 'requirePolicy' => 'enabled' ) )['status'] );
    }

    const VERIFIER = 'dBjftJeZ4CVP-mJ92K1qUdtn6O2-yCK3lQrNT3rTtsw';
    const CHALLENGE = 'Fu7DwriVMYUK_uIfg3yACE6SZ22UhWekgh_0o9vhH28';

    private static function signedIn( array $extra = array() )
    {
        return $extra + array( 'user' => array( 'accessWord' => 'yes' ), 'siteaccess' => 'site', 'authorized' => true );
    }

    public function testTheStateComesBackUnchangedWithTheCode()
    {
        $result = $this->authorize( self::validRequest() + array( 'state' => 'xyz /&=+' ), array(), self::signedIn() );
        $this->assertSame( '302 Found', $result['status'] );
        $this->assertSame( self::ENDPOINT . '?code=harness-code&expires_in=600&state=' . urlencode( 'xyz /&=+' ), $result['location'], 'a code lives AuthCodeTTL seconds' );
    }

    public function testTheStateComesBackWithAnError()
    {
        $this->assertSame(
            self::ENDPOINT . '?error=invalid_request&error_description=' . urlencode( 'Missing response_type parameter' ) . '&state=abc',
            $this->authorize( array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'known-client', 'state' => 'abc' ) )['location'] );
        $this->assertSame(
            self::ENDPOINT . '?error=access_denied&error_description=' . urlencode( 'The user may not authorize clients' ) . '&state=abc',
            $this->authorize( self::validRequest() + array( 'state' => 'abc' ), array(),
                              array( 'user' => array( 'accessWord' => 'no' ), 'siteaccess' => 'site' ) )['location'] );
    }

    public function testAnS256ChallengeIsStoredWithTheCode()
    {
        $result = $this->authorize( self::validRequest() + array( 'code_challenge' => self::CHALLENGE, 'code_challenge_method' => 'S256' ),
                                    array(), self::signedIn() );
        $this->assertSame( '302 Found', $result['status'] );
        $this->assertSame( 'ezpRestAuthcode', $result['saved']['class'] );
        $this->assertSame( self::CHALLENGE, $result['saved']['code_challenge'] );
        $this->assertSame( 'S256', $result['saved']['code_challenge_method'] );
        $this->assertSame( 'known-client', $result['saved']['client_id'] );
    }

    public function testACodeWithoutPkceStoresNoChallenge()
    {
        $result = $this->authorize( self::validRequest(), array(), self::signedIn() );
        $this->assertNull( $result['saved']['code_challenge'] );
        $this->assertNull( $result['saved']['code_challenge_method'] );
    }

    public static function refusedPkceProvider()
    {
        return array(
            'plain'              => array( array( 'code_challenge' => self::VERIFIER, 'code_challenge_method' => 'plain' ) ),
            'no method (plain)'  => array( array( 'code_challenge' => self::VERIFIER ) ),
            'unknown method'     => array( array( 'code_challenge' => self::CHALLENGE, 'code_challenge_method' => 'S1' ) ),
            'malformed S256'     => array( array( 'code_challenge' => 'short', 'code_challenge_method' => 'S256' ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refusedPkceProvider')]
    public function testAnUnacceptableChallengeIsRefusedBeforeTheLogin( array $pkce )
    {
        // no "user": the view would stop at the login if it got past the PKCE check
        $result = $this->authorize( self::validRequest() + $pkce + array( 'state' => 's1' ) );
        $this->assertSame( '302 Found', $result['status'] );
        $this->assertStringStartsWith( self::ENDPOINT . '?error=invalid_request&error_description=', $result['location'] );
        $this->assertStringEndsWith( '&state=s1', $result['location'] );
        $this->assertArrayNotHasKey( 'saved', $result );
    }

    public function testPlainIsAcceptedWhenAllowed()
    {
        $result = $this->authorize( self::validRequest() + array( 'code_challenge' => self::VERIFIER, 'code_challenge_method' => 'plain' ),
                                    array(), self::signedIn( array( 'ini' => array( 'AllowPlainPkce' => 'enabled' ) ) ) );
        $this->assertSame( 'plain', $result['saved']['code_challenge_method'] );
    }

    public function testAPublicClientMustUsePkce()
    {
        $request = array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'public-client', 'response_type' => 'code' );
        $this->assertSame( self::ENDPOINT . '?error=invalid_request&error_description=' . urlencode( 'code_challenge required' ),
                           $this->authorize( $request )['location'] );
        $this->assertSame( array( 'reached' => 'login' ),
                           $this->authorize( $request + array( 'code_challenge' => self::CHALLENGE, 'code_challenge_method' => 'S256' ) ) );
        // switched off, a public client goes on without PKCE
        $this->assertSame( array( 'reached' => 'login' ),
                           $this->authorize( $request, array(), array( 'ini' => array( 'RequirePkceForPublicClients' => 'disabled' ) ) ) );
        // a confidential client is not affected by default
        $this->assertSame( array( 'reached' => 'login' ), $this->authorize( self::validRequest() ) );
    }

    public function testAPublicClientUsesS256OnlyEvenWhenPlainIsAllowed()
    {
        $request = array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'public-client', 'response_type' => 'code',
                          'code_challenge' => self::VERIFIER, 'code_challenge_method' => 'plain' );
        $this->assertSame( self::ENDPOINT . '?error=invalid_request&error_description=' . urlencode( 'code_challenge_method plain is not allowed, use S256' ),
                           $this->authorize( $request, array(), array( 'ini' => array( 'AllowPlainPkce' => 'enabled' ) ) )['location'] );
    }

    public function testAPublicClientGetsNoImplicitToken()
    {
        $request = array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'public-client', 'response_type' => 'token', 'state' => 's9' );
        $result = $this->authorize( $request, array(), self::signedIn() );
        $this->assertSame( self::ENDPOINT . '?error=unsupported_response_type&error_description=' . urlencode( 'Use response_type=code with PKCE' ) . '&state=s9',
                           $result['location'] );
        $this->assertArrayNotHasKey( 'saved', $result, 'no token was issued' );
        // a confidential client gets the implicit grant only where the site switched it on (off by default since 6.0.15)
        $off = $this->authorize( self::validRequest( 'token' ), array(), self::signedIn() );
        $this->assertStringStartsWith( self::ENDPOINT . '?error=unsupported_response_type', $off['location'] );
        $on = $this->authorize( self::validRequest( 'token' ), array(), self::signedIn( array( 'ini' => array( 'ImplicitGrant' => 'enabled' ) ) ) );
        $this->assertSame( 'ezpRestToken', $on['saved']['class'] ?? null );
    }

    public function testAPublicClientIsConfirmedOnEverySignIn()
    {
        $request = array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'public-client', 'response_type' => 'code',
                          'code_challenge' => self::CHALLENGE, 'code_challenge_method' => 'S256' );
        // authorized before: a confidential client gets its code at once, a public one sees the form again
        $form = $this->authorize( $request, array(), self::signedIn() );
        $this->assertSame( 'consent', $form['reached'] );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', $form['nonce'] );
        $this->assertSame( 'client.example', $form['target'], 'the consent page names where the user is sent' );

        // the Authorize POST of that form, in the same session, gets the code
        $posted = $this->authorize( array(), array( 'AuthorizeButton' => '1', 'ConsentNonce' => $form['nonce'] ) + $request,
                                    self::signedIn( array( 'session' => $form['session'] ) ) );
        $this->assertSame( '302 Found', $posted['status'] );
        $this->assertSame( self::CHALLENGE, $posted['saved']['code_challenge'] );

        // remembered: as before 6.0.15
        $remembered = $this->authorize( $request, array(), self::signedIn( array( 'ini' => array( 'PublicClientConsent' => 'remembered' ) ) ) );
        $this->assertSame( '302 Found', $remembered['status'] );
    }

    public function testAnAppWithoutScopeGetsItsCodeFromTheFormsOwnFields()
    {
        // the Exponential App sends no scope: the consent form posts what its hidden fields carry, an empty scope and
        // the normalized method, and that must still be the same request (a public client needs S256, so a request
        // without a method is refused before the form; expOAuthConsentKeyTest covers that key too)
        foreach ( array( 'no scope' => 'S256' ) as $label => $method )
        {
            $request = array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'public-client', 'response_type' => 'code',
                              'code_challenge' => self::CHALLENGE, 'state' => 'st-1' );
            if ( $method !== null )
                $request['code_challenge_method'] = $method;
            $form = $this->authorize( $request, array(), self::signedIn() );
            $this->assertSame( 'consent', $form['reached'], $label );

            // the fields of design:oauth/authorize.tpl: client_id, response_type, scope, redirect_uri, state,
            // code_challenge, code_challenge_method (normalized), ConsentNonce
            $fields = array( 'client_id' => 'public-client', 'response_type' => 'code', 'scope' => '',
                             'redirect_uri' => self::ENDPOINT, 'state' => 'st-1', 'code_challenge' => self::CHALLENGE,
                             'code_challenge_method' => expOAuthPkce::normalizeMethod( $method === null ? false : $method ),
                             'ConsentNonce' => $form['nonce'], 'AuthorizeButton' => '1' );
            $posted = $this->authorize( array(), $fields, self::signedIn( array( 'session' => $form['session'] ) ) );
            $this->assertSame( '302 Found', $posted['status'], $label . ': Authorize gives the code, not the form again' );
        }
    }

    public function testAnAuthorizePostThatDidNotComeFromTheFormGrantsNothing()
    {
        $request = array( 'redirect_uri' => self::ENDPOINT, 'client_id' => 'public-client', 'response_type' => 'code',
                          'code_challenge' => self::CHALLENGE, 'code_challenge_method' => 'S256' );
        $form = $this->authorize( $request, array(), self::signedIn() );
        foreach ( array( 'no value' => array(), 'a guessed value' => array( 'ConsentNonce' => str_repeat( 'a', 32 ) ) ) as $label => $nonce )
        {
            $posted = $this->authorize( array(), array( 'AuthorizeButton' => '1' ) + $nonce + $request, self::signedIn( array( 'session' => $form['session'] ) ) );
            $this->assertSame( 'consent', $posted['reached'], $label . ': the form again, no code' );
            $this->assertArrayNotHasKey( 'saved', $posted, $label );
        }
        // the value of one request does not authorize another (another challenge)
        $other = array( 'code_challenge' => strrev( self::CHALLENGE ) ) + $request;
        $posted = $this->authorize( array(), array( 'AuthorizeButton' => '1', 'ConsentNonce' => $form['nonce'] ) + $other,
                                    self::signedIn( array( 'session' => $form['session'] ) ) );
        $this->assertSame( 'consent', $posted['reached'] );
        // and a value is used once
        $first = $this->authorize( array(), array( 'AuthorizeButton' => '1', 'ConsentNonce' => $form['nonce'] ) + $request,
                                   self::signedIn( array( 'session' => $form['session'] ) ) );
        $this->assertSame( '302 Found', $first['status'] );
    }

    public function testTheCodeRemembersItsRedirectUri()
    {
        $result = $this->authorize( self::validRequest(), array(), self::signedIn() );
        $this->assertSame( self::ENDPOINT, $result['saved']['redirect_uri'] );
    }

    public function testTheAuthorizationFormCarriesStateAndChallenge()
    {
        $result = $this->authorize( self::validRequest() + array( 'state' => 's2', 'code_challenge' => self::CHALLENGE, 'code_challenge_method' => 'S256' ),
                                    array(), array( 'user' => array( 'accessWord' => 'yes' ) ) );
        // the harness stops at the authorization step; the Authorize POST repeats the parameters, so it is the same request
        $this->assertSame( array( 'reached' => 'authorization' ), $result );
        $posted = $this->authorize( array(), array( 'AuthorizeButton' => '1' ) + self::validRequest()
                                              + array( 'state' => 's2', 'code_challenge' => self::CHALLENGE, 'code_challenge_method' => 'S256' ),
                                    self::signedIn() );
        $this->assertStringEndsWith( '&state=s2', $posted['location'] );
        $this->assertSame( self::CHALLENGE, $posted['saved']['code_challenge'] );
    }

    public function testTheAuthorizeTemplateWritesEveryParameterAsAHiddenField()
    {
        $tpl = (string)file_get_contents( dirname( __DIR__, 5 ) . '/design/standard/templates/oauth/authorize.tpl' );
        $this->assertStringContainsString( '{foreach $httpParameters as $name => $value}', $tpl );
        $this->assertStringContainsString( 'value="{$value|wash}"', $tpl );
    }

    /** @return array the query parameters of a redirect's Location */
    private static function query( array $result )
    {
        parse_str( (string)parse_url( (string)$result['location'], PHP_URL_QUERY ), $query );
        return $query;
    }

    public function testOpenIDConnectCodeCarriesScopeNonceAndSignInTime()
    {
        $result = $this->authorize( self::validRequest() + array( 'scope' => 'openid email profile read', 'nonce' => 'n-0S6_WzA2Mj' ), array(),
                                    self::signedIn( array( 'session' => array( 'expAuthTime' => 1700000000 ) ) ) );
        $this->assertSame( '302 Found', $result['status'] );
        $this->assertSame( 'ezpRestAuthcode', $result['saved']['class'] );
        // unknown scopes are left out of the grant
        $this->assertSame( 'openid profile email', $result['saved']['scope'] );
        $this->assertSame( 'n-0S6_WzA2Mj', $result['saved']['oidc_nonce'] );
        $this->assertSame( 1700000000, $result['saved']['oidc_auth_time'] );
    }

    public function testAPlainOAuthCodeHasNoScopeAndNoNonce()
    {
        $result = $this->authorize( self::validRequest() + array( 'scope' => 'read', 'nonce' => 'ignored' ), array(), self::signedIn() );
        $this->assertNull( $result['saved']['scope'] );
        $this->assertNull( $result['saved']['oidc_nonce'] );
        $this->assertSame( 0, $result['saved']['oidc_auth_time'] );
    }

    public function testOpenIDConnectNeedsTheCodeFlow()
    {
        $result = $this->authorize( self::validRequest( 'token' ) + array( 'scope' => 'openid', 'state' => 's' ), array(),
                                    self::signedIn( array( 'ini' => array( 'ImplicitGrant' => 'enabled' ) ) ) );
        $this->assertSame( array( 'error' => 'unsupported_response_type', 'error_description' => 'OpenID Connect uses response_type=code', 'state' => 's' ),
                           self::query( $result ) );
        $this->assertArrayNotHasKey( 'saved', $result );
    }

    public static function badOpenIDParameterProvider()
    {
        return array( 'unknown prompt' => array( array( 'prompt' => 'always' ) ),
                      'none with login' => array( array( 'prompt' => 'none login' ) ),
                      'negative max_age' => array( array( 'max_age' => '-5' ) ),
                      'long nonce' => array( array( 'nonce' => str_repeat( 'x', 300 ) ) ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badOpenIDParameterProvider')]
    public function testABadOpenIDParameterIsAnInvalidRequest( array $parameters )
    {
        $result = $this->authorize( self::validRequest() + array( 'scope' => 'openid' ) + $parameters, array(), self::signedIn() );
        $this->assertSame( 'invalid_request', self::query( $result )['error'] );
        $this->assertArrayNotHasKey( 'saved', $result );
    }

    public function testPromptNoneWithoutASignedInUserIsLoginRequired()
    {
        $result = $this->authorize( self::validRequest() + array( 'scope' => 'openid', 'prompt' => 'none', 'state' => 'st' ), array(),
                                    array( 'anonymous' => true ) );
        $this->assertSame( array( 'error' => 'login_required', 'state' => 'st' ), self::query( $result ) );
        // without prompt=none the sign-in form is shown, as before
        $this->assertSame( 'login', $this->authorize( self::validRequest() + array( 'scope' => 'openid' ), array(), array( 'anonymous' => true ) )['reached'] );
    }

    public function testPromptNoneWhereConsentIsNeededIsConsentRequired()
    {
        // a public client is confirmed on every sign-in: with prompt=none it cannot be
        $result = $this->authorize( array( 'client_id' => 'public-client' ) + self::validRequest() + array( 'scope' => 'openid', 'prompt' => 'none',
                                    'code_challenge' => self::CHALLENGE, 'code_challenge_method' => 'S256' ), array(), self::signedIn() );
        $this->assertSame( 'consent_required', self::query( $result )['error'] );
        // a remembered authorization gives the code without a page
        $result = $this->authorize( self::validRequest() + array( 'scope' => 'openid', 'prompt' => 'none' ), array(), self::signedIn() );
        $this->assertSame( 'openid', $result['saved']['scope'] );
    }

    public function testPromptConsentShowsTheConsentPageWithTheNonce()
    {
        $result = $this->authorize( self::validRequest() + array( 'scope' => 'openid', 'prompt' => 'consent', 'nonce' => 'abc' ), array(), self::signedIn() );
        $this->assertSame( 'consent', $result['reached'] );
        $this->assertSame( 'abc', $result['parameters']['nonce'] );
        $this->assertArrayNotHasKey( 'prompt', $result['parameters'], 'prompt is not carried through the form' );
        // the Authorize POST of that form issues the code with the nonce
        $posted = $this->authorize( array(), array( 'AuthorizeButton' => '1', 'ConsentNonce' => $result['nonce'] ) + $result['parameters'],
                                    self::signedIn( array( 'session' => $result['session'] ) ) );
        $this->assertSame( 'abc', $posted['saved']['oidc_nonce'] );
        $this->assertSame( 'openid', $posted['saved']['scope'] );
    }

    public function testPromptLoginSignsTheUserInAgain()
    {
        $request = self::validRequest() + array( 'scope' => 'openid', 'prompt' => 'login', 'nonce' => 'n1' );
        $first = $this->authorize( $request, array(), self::signedIn( array( 'session' => array( 'expAuthTime' => 1000 ) ) ) );
        $this->assertSame( 'login', $first['reached'] );
        $this->assertTrue( $first['loggedOut'] );
        $this->assertArrayNotHasKey( 'expAuthTime', $first['session'] );
        $requests = $first['session']['ExpOAuthLoginRequests'];
        $this->assertCount( 1, $requests );
        $requestedAt = reset( $requests );

        // the sign-in that follows comes back to the same request and is newer: the code is issued, the request forgotten
        $second = $this->authorize( $request, array(), self::signedIn( array( 'session' => array( 'ExpOAuthLoginRequests' => $requests, 'expAuthTime' => $requestedAt + 1 ) ) ) );
        $this->assertSame( '302 Found', $second['status'] );
        $this->assertSame( $requestedAt + 1, $second['saved']['oidc_auth_time'] );
    }

    public function testMaxAgeSignsAnOldSignInAgain()
    {
        $request = self::validRequest() + array( 'scope' => 'openid', 'max_age' => '60' );
        $this->assertSame( 'login', $this->authorize( $request, array(), self::signedIn( array( 'session' => array( 'expAuthTime' => time() - 3600 ) ) ) )['reached'] );
        $this->assertSame( 'login', $this->authorize( $request, array(), self::signedIn() )['reached'], 'an unknown sign-in time is too old' );
        $fresh = $this->authorize( $request, array(), self::signedIn( array( 'session' => array( 'expAuthTime' => time() - 5 ) ) ) );
        $this->assertSame( '302 Found', $fresh['status'] );
        // with prompt=none an old sign-in is login_required, never a page
        $none = $this->authorize( $request + array( 'prompt' => 'none' ), array(), self::signedIn( array( 'session' => array( 'expAuthTime' => time() - 3600 ) ) ) );
        $this->assertSame( 'login_required', self::query( $none )['error'] );
    }

    public function testTheLogoutTemplateWritesEveryParameterAsAHiddenField()
    {
        $tpl = (string)file_get_contents( dirname( __DIR__, 5 ) . '/design/standard/templates/oauth/logout.tpl' );
        $this->assertStringContainsString( '{foreach $httpParameters as $name => $value}', $tpl );
        $this->assertStringContainsString( 'value="{$value|wash}"', $tpl );
        $this->assertStringNotContainsString( 'style=', $tpl );
    }

    public function testTheAutoloadGeneratorFindsNoClassInTheHarness()
    {
        // the stand-ins carry kernel class names; declared as classes, ezpgenerateautoloads.php -s would map them to
        // the harness, a script that runs when it is loaded
        $tokens = token_get_all( (string)file_get_contents( __DIR__ . '/fixtures/authorize_harness.php' ) );
        $this->assertNotEmpty( $tokens );
        foreach ( $tokens as $token )
            $this->assertFalse( is_array( $token ) && in_array( $token[0], array( T_CLASS, T_INTERFACE, T_TRAIT ), true ), 'a class declaration in the harness' );
    }
}
