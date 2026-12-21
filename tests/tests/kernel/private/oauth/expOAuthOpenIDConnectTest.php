<?php
/**
 * OpenID Connect on the OAuth server: ID tokens signed and verified (RS256, ES256) by expOAuthJwt, the key set of
 * expOAuthSigningKeys (made on first use, rotated with the old key published for the grace period, then removed), the
 * scope, nonce, prompt and max_age rules and the claims of expOpenIDConnect, and the discovery document. The key set is
 * kept in an array instead of the secret store. Needs no installation and no database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/oauth/expOAuthOpenIDConnectTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expOAuthOpenIDConnectTest extends PHPUnit\Framework\TestCase
{
    const ISSUER = 'https://www.example.com';

    /** @var string|null the stored key set of self::keys() */
    private $stored;

    /** @var int writes to the store */
    private $writes = 0;

    protected function setUp(): void
    {
        if ( !extension_loaded( 'openssl' ) )
            $this->markTestSkipped( 'no openssl' );
        $this->stored = null;
        $this->writes = 0;
    }

    private function keys( $grace = 600, $rotationDays = 0 )
    {
        return new expOAuthSigningKeys(
            function () { return $this->stored; },
            function ( $json ) { $this->stored = $json; $this->writes++; return true; },
            $grace, $rotationDays );
    }

    private static function ini( array $values )
    {
        return new class( $values )
        {
            private $values;
            public function __construct( array $values ) { $this->values = $values; }
            public function hasVariable( $section, $name ) { return isset( $this->values[$section][$name] ); }
            public function variable( $section, $name ) { return $this->values[$section][$name]; }
        };
    }

    public static function algorithmProvider()
    {
        return array( 'RS256' => array( expOAuthJwt::RS256 ), 'ES256' => array( expOAuthJwt::ES256 ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('algorithmProvider')]
    public function testSignedTokenVerifiesAgainstTheKeySet( $alg )
    {
        $keys = $this->keys();
        $key = $keys->signingKey( $alg, 1000 );
        $claims = expOpenIDConnect::idTokenClaims( self::ISSUER, 'client-a', array( 'sub' => 'abc' ), 1000, 3600, 990, 'n-0S6_WzA2Mj', 'access' );
        $token = expOAuthJwt::encode( $claims, $key['pem'], $key['alg'], $key['kid'] );

        $decoded = expOAuthJwt::decodeVerified( $token, $keys->jwks( 1000 ) );
        $this->assertNotNull( $decoded );
        $this->assertSame( $alg, $decoded['header']['alg'] );
        $this->assertSame( $key['kid'], $decoded['header']['kid'] );
        $this->assertSame( $claims, $decoded['claims'] );

        // the public key in the JWKS document is the one of the private key, under its RFC 7638 thumbprint
        $jwks = $keys->jwks( 1000 );
        $this->assertCount( 1, $jwks['keys'] );
        $this->assertSame( $key['kid'], expOAuthJwt::thumbprint( $jwks['keys'][0] ) );
        $this->assertArrayNotHasKey( 'd', $jwks['keys'][0], 'no private part in the JWKS document' );
        $this->assertSame( 'sig', $jwks['keys'][0]['use'] );

        // a changed payload or signature does not verify
        list( $h, $p, $s ) = explode( '.', $token );
        $other = expOAuthJwt::base64UrlEncode( expOAuthJwt::json( array( 'sub' => 'someone-else' ) + $claims ) );
        $this->assertNull( expOAuthJwt::decodeVerified( "$h.$other.$s", $jwks ) );
        $this->assertNull( expOAuthJwt::decodeVerified( "$h.$p." . expOAuthJwt::base64UrlEncode( str_repeat( "\1", 64 ) ), $jwks ) );
        $this->assertNull( expOAuthJwt::decodeVerified( "$h.$p", $jwks ) );
    }

    public function testEs256SignatureIsTheRawJwsForm()
    {
        $keys = $this->keys();
        $key = $keys->signingKey( expOAuthJwt::ES256, 1000 );
        $token = expOAuthJwt::encode( array( 'a' => 1 ), $key['pem'], $key['alg'], $key['kid'] );
        $parts = explode( '.', $token );
        $this->assertSame( 64, strlen( expOAuthJwt::base64UrlDecode( $parts[2] ) ) );
        $this->assertSame( 'P-256', $keys->jwks( 1000 )['keys'][0]['crv'] );
    }

    public function testNoneHmacAndForeignKeysAreRefused()
    {
        $keys = $this->keys();
        $key = $keys->signingKey( expOAuthJwt::RS256, 1000 );
        $jwks = $keys->jwks( 1000 );
        $payload = expOAuthJwt::base64UrlEncode( expOAuthJwt::json( array( 'sub' => 'x' ) ) );
        foreach ( array( 'none', 'HS256' ) as $alg )
        {
            $header = expOAuthJwt::base64UrlEncode( expOAuthJwt::json( array( 'alg' => $alg, 'kid' => $key['kid'] ) ) );
            $this->assertNull( expOAuthJwt::decodeVerified( "$header.$payload.", $jwks ), $alg );
            $this->assertNull( expOAuthJwt::decodeVerified( "$header.$payload." . expOAuthJwt::base64UrlEncode( hash_hmac( 'sha256', "$header.$payload", 'k', true ) ), $jwks ), $alg );
        }
        // a token of a key that is not in the set
        $foreign = expOAuthJwt::generatePrivateKey( expOAuthJwt::RS256 );
        $this->assertNull( expOAuthJwt::decodeVerified( expOAuthJwt::encode( array( 'sub' => 'x' ), $foreign, 'RS256', $key['kid'] ), $jwks ) );
        // an ES256 header against an RS256 key
        $ec = expOAuthJwt::generatePrivateKey( expOAuthJwt::ES256 );
        $this->assertNull( expOAuthJwt::decodeVerified( expOAuthJwt::encode( array( 'sub' => 'x' ), $ec, 'ES256', $key['kid'] ), $jwks ) );
        $this->assertNull( expOAuthJwt::decodeVerified( array( 'not a token' ), $jwks ) );
    }

    public function testTheFirstKeyIsMadeOnceAndKept()
    {
        $keys = $this->keys();
        $this->assertSame( array( 'keys' => array() ), $keys->jwks( 1000 ) );
        $first = $keys->signingKey( expOAuthJwt::RS256, 1000 );
        $again = $keys->signingKey( expOAuthJwt::RS256, 5000 );
        $this->assertSame( $first['kid'], $again['kid'] );
        $this->assertSame( 1, $this->writes );
        $this->assertSame( 1000, $first['created'] );
        $this->assertSame( 0, $first['retired'] );
    }

    public function testRotationKeepsTheOldKeyPublishedForTheGracePeriod()
    {
        $keys = $this->keys( 600 );
        $old = $keys->signingKey( expOAuthJwt::RS256, 1000 );
        $token = expOAuthJwt::encode( array( 'sub' => 'x', 'iss' => self::ISSUER, 'aud' => 'c' ), $old['pem'], $old['alg'], $old['kid'] );

        $new = $keys->rotate( expOAuthJwt::RS256, 2000 );
        $this->assertNotSame( $old['kid'], $new['kid'] );
        $this->assertSame( $new['kid'], $keys->signingKey( expOAuthJwt::RS256, 2001 )['kid'], 'the new key signs' );

        // within the grace period both are published, and a token of the old key still verifies
        $kids = array_column( $keys->jwks( 2599 )['keys'], 'kid' );
        $this->assertSame( array( $old['kid'], $new['kid'] ), $kids );
        $this->assertNotNull( expOAuthJwt::decodeVerified( $token, $keys->jwks( 2599 ) ) );

        // after it only the new one; purge removes the old one from the store
        $this->assertSame( array( $new['kid'] ), array_column( $keys->jwks( 2600 )['keys'], 'kid' ) );
        $this->assertNull( expOAuthJwt::decodeVerified( $token, $keys->jwks( 2600 ) ) );
        $this->assertSame( 0, $keys->purge( 2599 ) );
        $this->assertSame( 1, $keys->purge( 2600 ) );
        $this->assertCount( 1, $keys->keys() );
    }

    public function testRotationOfOneAlgorithmLeavesTheOtherActive()
    {
        $keys = $this->keys();
        $rsa = $keys->signingKey( expOAuthJwt::RS256, 1000 );
        $ec = $keys->signingKey( expOAuthJwt::ES256, 1000 );
        $keys->rotate( expOAuthJwt::RS256, 1100 );
        $this->assertSame( $ec['kid'], $keys->signingKey( expOAuthJwt::ES256, 1200 )['kid'] );
        $this->assertNotSame( $rsa['kid'], $keys->signingKey( expOAuthJwt::RS256, 1200 )['kid'] );
        $this->assertCount( 3, $keys->jwks( 1200 )['keys'] );
    }

    public function testKeyRotationDaysRotatesAnOldKeyOnUse()
    {
        $keys = $this->keys( 600, 1 );
        $first = $keys->signingKey( expOAuthJwt::RS256, 1000 );
        $this->assertSame( $first['kid'], $keys->signingKey( expOAuthJwt::RS256, 1000 + 86399 )['kid'] );
        $second = $keys->signingKey( expOAuthJwt::RS256, 1000 + 86400 );
        $this->assertNotSame( $first['kid'], $second['kid'] );
        $this->assertCount( 2, $keys->jwks( 1000 + 86400 )['keys'] );
    }

    public function testAStoreThatCannotBeWrittenFails()
    {
        $keys = new expOAuthSigningKeys( function () { return null; }, function ( $json ) { return false; } );
        $this->expectException( RuntimeException::class );
        $keys->signingKey( expOAuthJwt::RS256 );
    }

    public function testAGarbledStoreIsNoKeySet()
    {
        $this->stored = '{"keys":[{"kid":"x","alg":"none","pem":"-"},"text"]}';
        $this->assertSame( array(), $this->keys()->keys() );
        $this->stored = 'not json';
        $this->assertSame( array(), $this->keys()->keys() );
    }

    public function testJwkToPemRoundTrip()
    {
        foreach ( expOAuthJwt::algorithms() as $alg )
        {
            $pem = expOAuthJwt::generatePrivateKey( $alg );
            $jwk = expOAuthJwt::publicJwk( $pem, $alg, 'k' );
            $public = openssl_pkey_get_details( openssl_pkey_get_private( $pem ) )['key'];
            $this->assertSame( trim( $public ), trim( expOAuthJwt::jwkToPem( $jwk ) ), $alg );
        }
    }

    public function testIdTokenClaims()
    {
        $claims = expOpenIDConnect::idTokenClaims( self::ISSUER, 'client-a', array( 'sub' => 'S', 'email' => 'a@example.com' ),
                                                   1000, 3600, 900, 'nonce-1', 'jHkWEdUXMU1BwAsC4vtUsZwnNvTIxEl0z9K3vx5KF0Y' );
        $this->assertSame( array( 'iss' => self::ISSUER, 'sub' => 'S', 'aud' => 'client-a', 'exp' => 4600, 'iat' => 1000,
                                  'auth_time' => 900, 'nonce' => 'nonce-1', 'at_hash' => '77QmUPtjPfzWtF2AnpK9RQ',
                                  'email' => 'a@example.com' ), $claims );
        // no auth_time, nonce or at_hash when there is none
        $claims = expOpenIDConnect::idTokenClaims( self::ISSUER, 'c', array( 'sub' => 'S' ), 1000, 3600 );
        $this->assertSame( array( 'iss', 'sub', 'aud', 'exp', 'iat' ), array_keys( $claims ) );
    }

    public function testUserClaimsFollowTheScope()
    {
        $values = array( 'sub' => 'S', 'name' => 'Ann Example', 'given_name' => 'Ann', 'family_name' => '', 'preferred_username' => 'ann',
                         'updated_at' => 1700000000, 'email' => 'ann@example.com', 'email_verified' => true );
        $this->assertSame( array( 'sub' => 'S' ), expOpenIDConnect::userClaims( $values, 'openid' ) );
        $this->assertSame( array( 'sub' => 'S', 'name' => 'Ann Example', 'given_name' => 'Ann', 'preferred_username' => 'ann', 'updated_at' => 1700000000 ),
                           expOpenIDConnect::userClaims( $values, 'openid profile' ) );
        $this->assertSame( array( 'sub' => 'S', 'email' => 'ann@example.com', 'email_verified' => true ),
                           expOpenIDConnect::userClaims( $values, 'openid email' ) );
    }

    public function testSubjectIsStableAndOpaque()
    {
        $sub = expOpenIDConnect::subject( 'faaeb9be3bd98ed09f606fc16d144eca' );
        $this->assertSame( $sub, expOpenIDConnect::subject( 'faaeb9be3bd98ed09f606fc16d144eca' ) );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{64}$/', $sub );
        $this->assertStringNotContainsString( 'faaeb9be', $sub );
        $this->assertNotSame( $sub, expOpenIDConnect::subject( 'another' ) );
    }

    public function testGrantedScope()
    {
        $this->assertSame( 'openid profile email', expOpenIDConnect::grantedScope( 'email  read openid profile openid' ) );
        $this->assertSame( 'openid', expOpenIDConnect::grantedScope( 'openid' ) );
        $this->assertSame( '', expOpenIDConnect::grantedScope( 'read write' ) );
        $this->assertSame( '', expOpenIDConnect::grantedScope( false ) );
        $this->assertSame( '', expOpenIDConnect::grantedScope( array( 'openid' ) ) );
        $this->assertSame( '', expOpenIDConnect::grantedScope( 'openid profile', false ), 'OpenID Connect disabled' );
        $this->assertTrue( expOpenIDConnect::hasScope( 'openid email', 'email' ) );
        $this->assertFalse( expOpenIDConnect::hasScope( 'openid emailx', 'email' ) );
        $this->assertFalse( expOpenIDConnect::hasScope( null, 'openid' ) );
    }

    public function testNoncePromptAndMaxAge()
    {
        $this->assertNull( expOpenIDConnect::nonce( false ) );
        $this->assertSame( 'abc', expOpenIDConnect::nonce( 'abc' ) );
        $this->assertSame( array(), expOpenIDConnect::prompt( false ) );
        $this->assertSame( array( 'login', 'consent' ), expOpenIDConnect::prompt( 'login consent login' ) );
        $this->assertNull( expOpenIDConnect::maxAge( false ) );
        $this->assertSame( 0, expOpenIDConnect::maxAge( '0' ) );
        foreach ( array( array( 'nonce', str_repeat( 'n', 256 ) ), array( 'prompt', 'none login' ), array( 'prompt', 'whatever' ),
                         array( 'maxAge', '-1' ), array( 'maxAge', '1e3' ), array( 'nonce', array( 'x' ) ) ) as $case )
        {
            try
            {
                call_user_func( array( 'expOpenIDConnect', $case[0] ), $case[1] );
                $this->fail( $case[0] . ' accepted ' . json_encode( $case[1] ) );
            }
            catch ( InvalidArgumentException $e )
            {
                $this->addToAssertionCount( 1 );
            }
        }
    }

    public function testFreshLoginNeeded()
    {
        // nothing asked: never
        $this->assertFalse( expOpenIDConnect::freshLoginNeeded( array(), null, null, 1000 ) );
        // prompt=login: a sign-in before the request is too old, one after it is fresh
        $this->assertTrue( expOpenIDConnect::freshLoginNeeded( array( 'login' ), null, 900, 1000, 1000 ) );
        $this->assertFalse( expOpenIDConnect::freshLoginNeeded( array( 'login' ), null, 1005, 1010, 1000 ) );
        $this->assertTrue( expOpenIDConnect::freshLoginNeeded( array( 'select_account' ), null, 900, 1000, 1000 ) );
        // max_age
        $this->assertFalse( expOpenIDConnect::freshLoginNeeded( array(), 300, 800, 1000 ) );
        $this->assertTrue( expOpenIDConnect::freshLoginNeeded( array(), 100, 800, 1000 ) );
        // an unknown sign-in time is too old for either
        $this->assertTrue( expOpenIDConnect::freshLoginNeeded( array(), 3600, null, 1000 ) );
        $this->assertTrue( expOpenIDConnect::freshLoginNeeded( array( 'login' ), null, null, 1000, 1000 ) );
    }

    public function testLoginRequestIsRememberedOnce()
    {
        $http = new class
        {
            public $session = array();
            public function hasSessionVariable( $name ) { return isset( $this->session[$name] ); }
            public function sessionVariable( $name ) { return $this->session[$name]; }
            public function setSessionVariable( $name, $value ) { $this->session[$name] = $value; }
        };
        $this->assertSame( 1000, expOpenIDConnect::loginRequestedAt( $http, 'k', 1000 ) );
        $this->assertSame( 1000, expOpenIDConnect::loginRequestedAt( $http, 'k', 2000 ) );
        expOpenIDConnect::forgetLoginRequest( $http, 'k' );
        $this->assertSame( 3000, expOpenIDConnect::loginRequestedAt( $http, 'k', 3000 ) );
        $this->assertNull( expOpenIDConnect::sessionAuthTime( $http ) );
        $http->setSessionVariable( expOpenIDConnect::AUTH_TIME_SESSION_VARIABLE, 1234 );
        $this->assertSame( 1234, expOpenIDConnect::sessionAuthTime( $http ) );
        $nonce = expOpenIDConnect::logoutNonce( $http );
        $this->assertFalse( expOpenIDConnect::logoutNonceValid( $http, 'other' ) );
        $nonce = expOpenIDConnect::logoutNonce( $http );
        $this->assertTrue( expOpenIDConnect::logoutNonceValid( $http, $nonce ) );
        $this->assertFalse( expOpenIDConnect::logoutNonceValid( $http, $nonce ), 'used up' );
    }

    public function testIdTokenHintClaims()
    {
        $keys = $this->keys();
        $key = $keys->signingKey( expOAuthJwt::RS256, 1000 );
        $token = expOAuthJwt::encode( array( 'iss' => self::ISSUER, 'sub' => 'S', 'aud' => 'client-a', 'exp' => 1 ), $key['pem'], $key['alg'], $key['kid'] );
        $claims = expOpenIDConnect::idTokenHintClaims( $token, $keys->jwks( 1000 ), self::ISSUER . '/' );
        $this->assertSame( 'S', $claims['sub'], 'an expired hint is fine' );
        $this->assertSame( 'client-a', expOpenIDConnect::audience( $claims ) );
        $this->assertSame( 'b', expOpenIDConnect::audience( array( 'aud' => array( 'a', 'b' ), 'azp' => 'b' ) ) );
        $this->assertNull( expOpenIDConnect::idTokenHintClaims( $token, $keys->jwks( 1000 ), 'https://other.example.com' ) );
        $this->assertNull( expOpenIDConnect::idTokenHintClaims( 'x.y.z', $keys->jwks( 1000 ), self::ISSUER ) );
    }

    public function testDiscoveryDocument()
    {
        $ini = self::ini( array( 'OAuthSettings' => array() ) );
        $document = expOAuthServerMetadata::document( $ini, self::ISSUER, '/api' );
        $this->assertSame( self::ISSUER, $document['issuer'] );
        $this->assertSame( self::ISSUER . '/oauth/authorize', $document['authorization_endpoint'] );
        $this->assertSame( self::ISSUER . '/api/auth/v1/oauth/token', $document['token_endpoint'] );
        $this->assertSame( self::ISSUER . '/api/auth/v1/oauth/userinfo', $document['userinfo_endpoint'] );
        $this->assertSame( self::ISSUER . '/api/auth/v1/oauth/jwks', $document['jwks_uri'] );
        $this->assertSame( self::ISSUER . '/oauth/logout', $document['end_session_endpoint'] );
        $this->assertSame( self::ISSUER . '/api/auth/v1/oauth/revoke', $document['revocation_endpoint'] );
        $this->assertSame( array( 'openid', 'profile', 'email' ), $document['scopes_supported'] );
        $this->assertSame( array( 'public' ), $document['subject_types_supported'] );
        $this->assertSame( array( 'RS256' ), $document['id_token_signing_alg_values_supported'] );
        $this->assertSame( array( 'code' ), $document['response_types_supported'] );
        $this->assertContains( 'client_secret_basic', $document['token_endpoint_auth_methods_supported'] );
        $this->assertSame( array( 'S256' ), $document['code_challenge_methods_supported'] );
        $this->assertTrue( $document['exp_token_scopes'] );

        $ini = self::ini( array( 'OpenIDConnectSettings' => array( 'SigningAlgorithm' => 'es256', 'EndSessionEndpoint' => 'https://www.example.com/en/oauth/logout' ) ) );
        $document = expOAuthServerMetadata::document( $ini, self::ISSUER, '' );
        $this->assertSame( array( 'ES256' ), $document['id_token_signing_alg_values_supported'] );
        $this->assertSame( 'https://www.example.com/en/oauth/logout', $document['end_session_endpoint'] );
        $this->assertSame( self::ISSUER . '/auth/v1/oauth/jwks', $document['jwks_uri'] );

        $ini = self::ini( array( 'OpenIDConnectSettings' => array( 'OpenIDConnect' => 'disabled' ) ) );
        $document = expOAuthServerMetadata::document( $ini, self::ISSUER, '/api' );
        $this->assertArrayNotHasKey( 'userinfo_endpoint', $document );
        $this->assertArrayNotHasKey( 'scopes_supported', $document );
        $this->assertFalse( $document['exp_token_scopes'] );
        $this->assertFalse( expOpenIDConnect::enabled( $ini ) );
    }

    public function testSigningAlgorithmFallsBackToRs256()
    {
        $this->assertSame( 'RS256', expOpenIDConnect::signingAlgorithm( null ) );
        $this->assertSame( 'RS256', expOpenIDConnect::signingAlgorithm( self::ini( array( 'OpenIDConnectSettings' => array( 'SigningAlgorithm' => 'HS256' ) ) ) ) );
        $this->assertSame( 7, expOpenIDConnect::intSetting( self::ini( array( 'OpenIDConnectSettings' => array( 'KeyRotationDays' => '7' ) ) ), 'KeyRotationDays', 0 ) );
        $this->assertSame( 3600, expOpenIDConnect::intSetting( null, 'IdTokenTTL', 3600 ) );
    }

    public function testConsentKeyWithNonce()
    {
        $plain = expOAuthConsent::key( 'c', 'https://a/cb', 'code', 'openid', 's', 'ch', 'S256' );
        $this->assertSame( $plain, expOAuthConsent::key( 'c', 'https://a/cb', 'code', 'openid', 's', 'ch', 'S256', false ) );
        $this->assertNotSame( $plain, expOAuthConsent::key( 'c', 'https://a/cb', 'code', 'openid', 's', 'ch', 'S256', 'n1' ) );
        $this->assertNotSame( expOAuthConsent::key( 'c', 'https://a/cb', 'code', 'openid', 's', 'ch', 'S256', 'n1' ),
                              expOAuthConsent::key( 'c', 'https://a/cb', 'code', 'openid', 's', 'ch', 'S256', 'n2' ) );
    }
}
