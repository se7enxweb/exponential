<?php
/**
 * OAuth for public and native applications (6.0.15): the redirect URI rules (expOAuthRedirectUri, RFC 8252: several
 * redirect URIs per client, loopback with any port, private-use schemes, https), the rules for public clients
 * (expOAuthClientPolicy: S256 only, no implicit grant, consent on every sign-in, a code redeemed only with its own
 * redirect_uri), refresh token reuse detection settings (expOAuthRefreshRotation) and the authorization server
 * metadata (expOAuthServerMetadata, RFC 8414).
 *
 * No kernel and no database: clients, codes and rest.ini are stand-ins.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/oauth/expOAuthPublicClientRulesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expOAuthPublicClientRulesTest extends PHPUnit\Framework\TestCase
{
    private static function ini( array $values = array() )
    {
        return new class( $values )
        {
            private $values;
            public function __construct( array $values ) { $this->values = $values; }
            public function hasVariable( $section, $name ) { return $section === 'OAuthSettings' && isset( $this->values[$name] ); }
            public function variable( $section, $name ) { return $this->values[$name]; }
        };
    }

    private static function client( $secret, array $redirectUris = array() )
    {
        return new class( $secret, $redirectUris )
        {
            public $client_secret;
            public $redirect_uris;
            public $endpoint_uri;
            public function __construct( $secret, $uris )
            {
                $this->client_secret = $secret;
                $this->redirect_uris = implode( "\n", $uris );
                $this->endpoint_uri = $uris ? $uris[0] : '';
            }
            public function isEndPointValid( $uri )
            {
                return expOAuthRedirectUri::matches( $uri, expOAuthRedirectUri::registered( $this->redirect_uris, $this->endpoint_uri ),
                                                     !is_string( $this->client_secret ) || $this->client_secret === '' );
            }
        };
    }

    private static $registered = array(
        'earth.exponential.app:/oauth/callback',
        'http://127.0.0.1/oauth/callback',
        'http://[::1]:8080/cb?x=1',
        'https://se7enxweb.github.io/exponential-app/auth.html',
    );

    public static function matchCases()
    {
        return array(
            'custom scheme, exact' => array( 'earth.exponential.app:/oauth/callback', true ),
            'custom scheme, other path' => array( 'earth.exponential.app:/oauth/callback2', false ),
            'loopback v4, any port' => array( 'http://127.0.0.1:53111/oauth/callback', true ),
            'loopback v4, no port' => array( 'http://127.0.0.1/oauth/callback', true ),
            'loopback v4, other path' => array( 'http://127.0.0.1:53111/oauth/callbackx', false ),
            'loopback v4, extra query' => array( 'http://127.0.0.1:53111/oauth/callback?a=1', false ),
            'loopback v6, any port, same query' => array( 'http://[::1]:9/cb?x=1', true ),
            'loopback v6, no query' => array( 'http://[::1]:9/cb', false ),
            'localhost is not loopback' => array( 'http://localhost:53111/oauth/callback', false ),
            'https loopback is no exception' => array( 'https://127.0.0.1:53111/oauth/callback', false ),
            'loopback with user information' => array( 'http://evil@127.0.0.1:5/oauth/callback', false ),
            'loopback with a fragment' => array( 'http://127.0.0.1:5/oauth/callback#x', false ),
            'loopback, port out of range' => array( 'http://127.0.0.1:99999/oauth/callback', false ),
            'loopback, port 0' => array( 'http://127.0.0.1:0/oauth/callback', false ),
            'https exact' => array( 'https://se7enxweb.github.io/exponential-app/auth.html', true ),
            'https other port' => array( 'https://se7enxweb.github.io:444/exponential-app/auth.html', false ),
            'https prefix only' => array( 'https://se7enxweb.github.io/exponential-app/auth.html.evil.com', false ),
            'empty' => array( '', false ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('matchCases')]
    public function testRedirectUriMatching( $requested, $expected )
    {
        $this->assertSame( $expected, expOAuthRedirectUri::matches( $requested, self::$registered ) );
    }

    public function testAConfidentialClientsLoopbackAddressIsComparedExactly()
    {
        $this->assertFalse( expOAuthRedirectUri::matches( 'http://127.0.0.1:53111/oauth/callback', self::$registered, false ) );
        $this->assertTrue( expOAuthRedirectUri::matches( 'http://127.0.0.1/oauth/callback', self::$registered, false ) );
        $this->assertTrue( self::client( '', self::$registered )->isEndPointValid( 'http://127.0.0.1:53111/oauth/callback' ) );
        $this->assertFalse( self::client( 'secret', self::$registered )->isEndPointValid( 'http://127.0.0.1:53111/oauth/callback' ) );
    }

    public function testARequestThatIsNotAStringNeverMatches()
    {
        $this->assertFalse( expOAuthRedirectUri::matches( array( 'https://a.example/' ), array( 'https://a.example/' ) ) );
        $this->assertFalse( expOAuthRedirectUri::matches( null, array( '' ) ) );
    }

    public static function registrationCases()
    {
        // uri => array( valid for a public client, valid for a confidential client )
        return array(
            'reverse domain scheme' => array( 'earth.exponential.app:/oauth/callback', true, true ),
            'scheme without a dot' => array( 'myapp:/cb', false, true ),
            'http on a public host' => array( 'http://example.com/cb', false, true ),
            'http on loopback v4' => array( 'http://127.0.0.1/cb', true, true ),
            'http on loopback v6' => array( 'http://[::1]/cb', true, true ),
            'http on localhost' => array( 'http://localhost/cb', false, true ),
            'https' => array( 'https://app.example.com/cb', true, true ),
            'javascript' => array( 'javascript:alert(1)', false, false ),
            'data' => array( 'data:text/html,x', false, false ),
            'file' => array( 'file:///etc/passwd', false, false ),
            'fragment' => array( 'https://a.example/c#f', false, false ),
            'https without host' => array( 'https:/nohost', false, false ),
            'user information' => array( 'https://u:p@a.example/', false, false ),
            'relative' => array( 'relative/path', false, false ),
            'white space' => array( 'https://a.example/ c', false, false ),
            'control character' => array( "https://a.example/\x01", false, false ),
            'backslash in the host' => array( 'https://evil.com\\.good.com/cb', false, false ),
            'percent encoded host' => array( 'https://evil%2ecom/cb', false, false ),
            'double dot host' => array( 'https://a..example/cb', false, false ),
            'IPv4 literal' => array( 'https://192.0.2.1/cb', true, true ),
            'bad IPv6 literal' => array( 'http://[::zz]/cb', false, false ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('registrationCases')]
    public function testRedirectUriRegistration( $uri, $public, $confidential )
    {
        $this->assertSame( $public, expOAuthRedirectUri::validate( $uri, true ) === null, 'public' );
        $this->assertSame( $confidential, expOAuthRedirectUri::validate( $uri, false ) === null, 'confidential' );
    }

    public function testTheListIsParsedTrimmedAndWithoutDuplicates()
    {
        $this->assertSame( array( 'a.b:/c', 'https://x.example/' ),
                           expOAuthRedirectUri::parseList( "  a.b:/c \r\n\nhttps://x.example/\na.b:/c\n" ) );
        $this->assertSame( "a.b:/c\nhttps://x.example/", expOAuthRedirectUri::formatList( array( 'a.b:/c', ' https://x.example/', 'a.b:/c' ) ) );
    }

    public function testAClientStoredBeforeTheListKeepsItsSingleEndPoint()
    {
        $this->assertSame( array( 'https://old.example/cb' ), expOAuthRedirectUri::registered( null, 'https://old.example/cb' ) );
        $this->assertSame( array( 'https://old.example/cb' ), expOAuthRedirectUri::registered( '', 'https://old.example/cb' ) );
        $this->assertSame( array( 'a.b:/c' ), expOAuthRedirectUri::registered( "a.b:/c", 'https://old.example/cb' ) );
        $this->assertSame( array(), expOAuthRedirectUri::registered( '', '' ) );
    }

    public function testListLimits()
    {
        $this->assertNotEmpty( expOAuthRedirectUri::validateList( array(), true ), 'a public client needs a redirect URI' );
        $this->assertSame( array(), expOAuthRedirectUri::validateList( array(), false ) );
        $many = array();
        for ( $i = 0; $i <= expOAuthRedirectUri::MAX_COUNT; $i++ )
            $many[] = "https://a.example/$i";
        $this->assertNotEmpty( expOAuthRedirectUri::validateList( $many, false ) );
    }

    public function testPublicClientsUseS256Only()
    {
        $ini = self::ini( array( 'AllowPlainPkce' => 'enabled' ) );
        $this->assertFalse( expOAuthClientPolicy::plainPkceAllowed( self::client( '' ), $ini ) );
        $this->assertTrue( expOAuthClientPolicy::plainPkceAllowed( self::client( 'secret' ), $ini ) );
        $this->assertFalse( expOAuthClientPolicy::plainPkceAllowed( self::client( 'secret' ), self::ini() ) );
    }

    public function testNoImplicitGrantForPublicClientsWhilePkceIsRequired()
    {
        $public = self::client( '' );
        $this->assertTrue( expOAuthClientPolicy::responseTypeAllowed( $public, 'code', self::ini() ) );
        $this->assertFalse( expOAuthClientPolicy::responseTypeAllowed( $public, 'token', self::ini() ) );
        $this->assertFalse( expOAuthClientPolicy::responseTypeAllowed( self::client( 's' ), 'token', self::ini() ), 'off by default since 6.0.15' );
        $on = array( 'ImplicitGrant' => 'enabled' );
        $this->assertTrue( expOAuthClientPolicy::responseTypeAllowed( $public, 'token', self::ini( $on + array( 'RequirePkceForPublicClients' => 'disabled' ) ) ) );
        $this->assertFalse( expOAuthClientPolicy::responseTypeAllowed( $public, 'token', self::ini( $on ) ) );
        $this->assertTrue( expOAuthClientPolicy::responseTypeAllowed( self::client( 's' ), 'token', self::ini( $on ) ) );
        $this->assertFalse( expOAuthClientPolicy::responseTypeAllowed( self::client( 's' ), 'token', self::ini( array( 'ImplicitGrant' => 'disabled' ) ) ) );
        $this->assertFalse( expOAuthClientPolicy::responseTypeAllowed( $public, 'id_token', self::ini() ) );
        $this->assertFalse( expOAuthClientPolicy::responseTypeAllowed( $public, array( 'code' ), self::ini() ) );
    }

    public function testPublicClientsAreAskedForConsentEveryTime()
    {
        $this->assertTrue( expOAuthClientPolicy::consentEveryTime( self::client( '' ), self::ini() ) );
        $this->assertFalse( expOAuthClientPolicy::consentEveryTime( self::client( '' ), self::ini( array( 'PublicClientConsent' => 'remembered' ) ) ) );
        $this->assertFalse( expOAuthClientPolicy::consentEveryTime( self::client( 's' ), self::ini() ) );
    }

    public function testACodeIsRedeemedOnlyWithTheRedirectUriItWasIssuedFor()
    {
        $client = self::client( '', self::$registered );
        $code = (object)array( 'redirect_uri' => 'http://127.0.0.1:5000/oauth/callback' );
        $this->assertTrue( expOAuthClientPolicy::redemptionRedirectMatches( $client, $code, 'http://127.0.0.1:5000/oauth/callback' ) );
        $this->assertFalse( expOAuthClientPolicy::redemptionRedirectMatches( $client, $code, 'http://127.0.0.1:5001/oauth/callback' ),
                            'another registered loopback port is not the address of the request' );
        $this->assertFalse( expOAuthClientPolicy::redemptionRedirectMatches( $client, $code, 'earth.exponential.app:/oauth/callback' ) );
        $old = (object)array( 'redirect_uri' => null );
        $this->assertTrue( expOAuthClientPolicy::redemptionRedirectMatches( $client, $old, 'earth.exponential.app:/oauth/callback' ),
                           'a code issued before the update is checked against the client' );
        $this->assertFalse( expOAuthClientPolicy::redemptionRedirectMatches( $client, $old, 'https://evil.example/' ) );
        $this->assertFalse( expOAuthClientPolicy::redemptionRedirectMatches( $client, $code, '' ) );
    }

    public function testRefreshTokenReuseDetectionModes()
    {
        $public = self::client( '' );
        $confidential = self::client( 's' );
        $this->assertSame( 'public', expOAuthRefreshRotation::mode( self::ini() ) );
        $this->assertSame( 'public', expOAuthRefreshRotation::mode( self::ini( array( 'RefreshTokenReuseDetection' => 'nonsense' ) ) ) );
        $this->assertTrue( expOAuthRefreshRotation::appliesTo( $public, self::ini() ) );
        $this->assertFalse( expOAuthRefreshRotation::appliesTo( $confidential, self::ini() ) );
        $all = self::ini( array( 'RefreshTokenReuseDetection' => 'all' ) );
        $this->assertTrue( expOAuthRefreshRotation::appliesTo( $confidential, $all ) );
        $off = self::ini( array( 'RefreshTokenReuseDetection' => 'disabled' ) );
        $this->assertFalse( expOAuthRefreshRotation::appliesTo( $public, $off ) );
    }

    public function testRotatedTokensAreRememberedByHashOnly()
    {
        $hash = expOAuthRefreshRotation::hash( 'abc' );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{64}$/', $hash );
        $this->assertNotSame( hash( 'sha256', 'abc' ), $hash, 'domain separated' );
        $this->assertSame( $hash, expOAuthRefreshRotation::hash( 'abc' ) );
        $this->assertSame( 1000 + 3600, expOAuthRefreshRotation::memoryUntil( 1000, 3600 ) );
        $this->assertSame( 1000 + expOAuthRefreshRotation::DEFAULT_MEMORY, expOAuthRefreshRotation::memoryUntil( 1000, 0 ) );
    }

    public function testServerMetadataDocument()
    {
        $ini = self::ini();
        $doc = expOAuthServerMetadata::document( $ini, 'https://demo.example.com/', '/api' );
        $this->assertSame( 'https://demo.example.com', $doc['issuer'] );
        $this->assertSame( 'https://demo.example.com/oauth/authorize', $doc['authorization_endpoint'] );
        $this->assertSame( 'https://demo.example.com/api/auth/v1/oauth/token', $doc['token_endpoint'] );
        $this->assertSame( array( 'S256' ), $doc['code_challenge_methods_supported'] );
        $this->assertSame( array( 'authorization_code', 'refresh_token' ), $doc['grant_types_supported'] );
        $this->assertSame( array( 'client_secret_basic', 'client_secret_post', 'none' ), $doc['token_endpoint_auth_methods_supported'] );
        $this->assertSame( array( 'code' ), $doc['response_types_supported'], 'the implicit grant is not advertised' );
        // the OpenID Connect scopes (6.0.15): they decide the ID token and userinfo, not the REST API rights
        $this->assertSame( array( 'openid', 'profile', 'email' ), $doc['scopes_supported'] );
        $this->assertTrue( $doc['exp_pkce_required_for_public_clients'] );
        $this->assertSame( 'public', $doc['exp_refresh_token_reuse_detection'] );

        $set = self::ini( array( 'AuthorizationEndpoint' => 'https://www.example.com/en/oauth/authorize', 'AllowPlainPkce' => 'enabled',
                                 'ImplicitGrant' => 'disabled' ) );
        $doc = expOAuthServerMetadata::document( $set, 'https://www.example.com', '', array( 'my-app' ) );
        $this->assertSame( 'https://www.example.com/en/oauth/authorize', $doc['authorization_endpoint'] );
        $this->assertSame( 'https://www.example.com/auth/v1/oauth/token', $doc['token_endpoint'], 'an API host without prefix' );
        $this->assertSame( array( 'S256', 'plain' ), $doc['code_challenge_methods_supported'] );
        $this->assertSame( array( 'code' ), $doc['response_types_supported'] );
        $this->assertContains( 'password', $doc['grant_types_supported'] );
    }

    public function testServerMetadataIssuerAndSwitch()
    {
        $site = function ( $url ) {
            return new class( $url )
            {
                private $url;
                public function __construct( $url ) { $this->url = $url; }
                public function hasVariable( $section, $name ) { return $section === 'SiteSettings' && $name === 'SiteURL' && $this->url !== null; }
                public function variable( $section, $name ) { return $this->url; }
            };
        };
        $this->assertSame( 'https://fixed.example', expOAuthServerMetadata::issuer( self::ini( array( 'Issuer' => 'https://fixed.example/' ) ), $site( 'www.example.com' ) ) );
        $this->assertSame( 'https://www.example.com', expOAuthServerMetadata::issuer( self::ini(), $site( 'www.example.com' ) ), 'SiteURL, never the request host' );
        $this->assertSame( 'http://intranet.example/site', expOAuthServerMetadata::issuer( self::ini(), $site( 'http://intranet.example/site/' ) ) );
        $this->assertNull( expOAuthServerMetadata::issuer( self::ini(), $site( '' ) ), 'nothing set: no document' );
        $this->assertNull( expOAuthServerMetadata::issuer( self::ini(), $site( null ) ) );
        $this->assertTrue( expOAuthServerMetadata::enabled( self::ini() ) );
        $this->assertFalse( expOAuthServerMetadata::enabled( self::ini( array( 'ServerMetadata' => 'disabled' ) ) ) );
    }

    public function testWellKnownAddresses()
    {
        $map = array( 'oauth-authorization-server' => '/auth/v1/oauth/metadata', 'assetlinks.json' => '/appconnect/v1/assetlinks.json',
                      'evil' => 'https://evil.example/', 'up' => '/a/../b', 'double' => '//evil.example/x' );
        $this->assertSame( '/auth/v1/oauth/metadata', expRestWellKnown::route( '/.well-known/oauth-authorization-server', $map ) );
        $this->assertSame( '/auth/v1/oauth/metadata', expRestWellKnown::route( '/.well-known/oauth-authorization-server?x=1', $map ) );
        $this->assertSame( '/appconnect/v1/assetlinks.json', expRestWellKnown::route( '/.well-known/assetlinks.json', $map ) );
        $this->assertNull( expRestWellKnown::route( '/.well-known/oauth-authorization-server/extra', $map ) );
        $this->assertNull( expRestWellKnown::route( '/api/.well-known/oauth-authorization-server', $map ) );
        $this->assertNull( expRestWellKnown::route( '/.well-known/security.txt', $map ), 'only names of the map' );
        $this->assertNull( expRestWellKnown::route( '/.well-known/.hidden', array( '.hidden' => '/x' ) ) );
        foreach ( array( 'evil', 'up', 'double' ) as $name )
            $this->assertNull( expRestWellKnown::route( '/.well-known/' . $name, $map ), $name . ': a route is a plain path below the prefix' );
        $this->assertNull( expRestWellKnown::route( array( '/.well-known/assetlinks.json' ), $map ) );

        $ini = new class
        {
            public function hasVariable( $section, $name ) { return $section === 'WellKnownSettings' && $name === 'Map'; }
            public function variable( $section, $name ) { return array( 'oauth-authorization-server' => '/auth/v1/oauth/metadata' ); }
        };
        $this->assertSame( array( 'oauth-authorization-server' => '/auth/v1/oauth/metadata' ), expRestWellKnown::map( $ini ) );
        $this->assertSame( array(), expRestWellKnown::map( null ) );
    }

    public function testTheMetadataIsRoutedAndNeedsNoAuthentication()
    {
        $root = dirname( __DIR__, 5 );
        $provider = new ezpRestAuthProvider();
        $routes = $provider->getRoutes();
        $this->assertArrayHasKey( 'oauthMetadata', $routes );
        $this->assertTrue( class_exists( 'expOAuthMetadataController' ) );
        $this->assertSame( '/auth/v1/oauth/metadata', expOAuthServerMetadata::API_PATH );

        $ini = (string)file_get_contents( $root . '/settings/rest.ini' );
        $this->assertStringContainsString( "SkipFilter[]=expOAuthMetadataController_metadata\n", $ini );
        $this->assertStringContainsString( "[expOAuthMetadataController_CacheSettings]\nApplicationCache=disabled", $ini );
        $this->assertStringContainsString( "Map[oauth-authorization-server]=/auth/v1/oauth/metadata\n", $ini );
        foreach ( array( '.htaccess_root', '.htaccess_root_static' ) as $file )
            $this->assertStringContainsString( "RewriteCond %{SCRIPT_FILENAME} !-f\nRewriteRule ^\\.well-known/[^/]+$ index_rest.php [L]",
                                               (string)file_get_contents( $root . '/' . $file ), $file );
        $mvc = (string)file_get_contents( $root . '/kernel/private/rest/classes/mvc_configuration.php' );
        $this->assertStringContainsString( 'expRestWellKnown::route( $request->uri, expRestWellKnown::map(', $mvc );
    }

    public function testVaryValuesAreMerged()
    {
        $this->assertSame( 'Origin, Accept-Language, Authorization, X-Siteaccess',
                           ezpRestHttpResponseWriter::mergeVary( array( 'Access-Control-Allow-Origin: https://a.example', 'Vary: Origin' ),
                                                                'Accept-Language, Authorization, X-Siteaccess' ) );
        $this->assertSame( 'origin, Authorization', ezpRestHttpResponseWriter::mergeVary( array( 'vary: origin, Authorization' ), 'Origin' ),
                           'each field once, compared without case' );
        $this->assertSame( 'Accept-Encoding', ezpRestHttpResponseWriter::mergeVary( array(), 'Accept-Encoding' ) );
        $this->assertSame( '*', ezpRestHttpResponseWriter::mergeVary( array( 'Vary: Origin' ), '*' ) );
    }
}
