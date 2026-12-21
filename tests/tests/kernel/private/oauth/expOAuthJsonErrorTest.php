<?php
/**
 * The token, revocation and userinfo end points answer errors as the standards define them (expOAuthJsonResponse): the
 * JSON object {"error", "error_description"} of RFC 6749, section 5.2, as application/json with Cache-Control:
 * no-store; 401 with WWW-Authenticate for invalid_client; the Bearer challenge of RFC 6750 for userinfo. Before 6.0.15
 * the token end point answered "invalid_grant: ..." as text/html, which client libraries could not read. Also the
 * client authentication of the token end point (client_secret_basic and client_secret_post). Needs no installation.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/oauth/expOAuthJsonErrorTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expOAuthJsonErrorTest extends PHPUnit\Framework\TestCase
{
    public static function exceptionProvider()
    {
        return array(
            'code and description' => array( new ezpOauthInvalidRequestException( 'invalid_grant: Specified refresh-token has expired.' ),
                                             'invalid_grant', 'Specified refresh-token has expired.' ),
            'code alone'           => array( new ezpOauthInvalidRequestException( 'invalid_client' ), 'invalid_client', null ),
            'unauthorized client'  => array( new ezpOauthInvalidRequestException( 'unauthorized_client: The client is not allowed the password grant.' ),
                                             'unauthorized_client', 'The client is not allowed the password grant.' ),
            'unsupported grant'    => array( new ezpOauthInvalidRequestException( 'unsupported_grant_type' ), 'unsupported_grant_type', null ),
            'second factor'        => array( new ezpOauthInvalidRequestException( 'invalid_grant: second_factor_required: Enter the code.' ),
                                             'invalid_grant', 'second_factor_required: Enter the code.' ),
            'missing parameter'    => array( new ezpOauthInvalidRequestException( 'Missing code, redirect_uri parameters.' ),
                                             'invalid_request', 'Missing code, redirect_uri parameters.' ),
            'unknown code'         => array( new ezpOauthInvalidTokenException( 'Specified authorization code does not exist.' ),
                                             'invalid_grant', 'Specified authorization code does not exist.' ),
            'expired code'         => array( new ezpOauthExpiredTokenException( 'Authorization code expired on 2026-01-01' ),
                                             'invalid_grant', 'Authorization code expired on 2026-01-01' ),
            'not a code'           => array( new ezpOauthInvalidRequestException( 'something_else: text' ), 'invalid_request', 'something_else: text' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('exceptionProvider')]
    public function testErrorCodeOfAnException( $exception, $error, $description )
    {
        $this->assertSame( array( 'error' => $error, 'error_description' => $description ), expOAuthJsonResponse::errorFor( $exception ) );
    }

    public function testTokenErrorIsJsonWithNoStore()
    {
        $rendered = expOAuthJsonResponse::tokenError( new ezpOauthInvalidRequestException( 'invalid_grant: Specified refresh-token has expired.' ) )
                    ->render( array( 'Content-Type' => 'text/html', 'X-Other' => 'kept' ) );
        $this->assertSame( array( 'error' => 'invalid_grant', 'error_description' => 'Specified refresh-token has expired.' ), json_decode( $rendered['body'], true ) );
        $this->assertSame( 'application/json; charset=UTF-8', $rendered['headers']['Content-Type'] );
        $this->assertSame( 'no-store', $rendered['headers']['Cache-Control'] );
        $this->assertSame( 'no-cache', $rendered['headers']['Pragma'] );
        $this->assertSame( 'kept', $rendered['headers']['X-Other'] );
        $this->assertArrayHasKey( 'HTTP/1.1 400', $rendered['headers'] );
        $this->assertArrayNotHasKey( 'WWW-Authenticate', $rendered['headers'] );
    }

    public function testInvalidClientIs401WithAChallenge()
    {
        $rendered = expOAuthJsonResponse::tokenError( new ezpOauthInvalidRequestException( 'invalid_client' ) )->render( array() );
        $this->assertArrayHasKey( 'HTTP/1.1 401', $rendered['headers'] );
        $this->assertStringStartsWith( 'Basic realm=', $rendered['headers']['WWW-Authenticate'] );
        $this->assertSame( array( 'error' => 'invalid_client' ), json_decode( $rendered['body'], true ) );
    }

    public function testDescriptionKeepsToTheAllowedCharacters()
    {
        $this->assertSame( 'a b c', expOAuthJsonResponse::description( "a\"b\\c" ) );
        $this->assertSame( 'caf', expOAuthJsonResponse::description( "caf\xC3\xA9" ) );
    }

    public function testBearerErrors()
    {
        $rendered = expOAuthJsonResponse::bearerError( null )->render( array() );
        $this->assertArrayHasKey( 'HTTP/1.1 401', $rendered['headers'] );
        $this->assertSame( 'Bearer realm="Exponential OAuth"', $rendered['headers']['WWW-Authenticate'] );
        $this->assertSame( '', $rendered['body'] );

        $rendered = expOAuthJsonResponse::bearerError( 'invalid_token', 'The access token is unknown or expired.' )->render( array() );
        $this->assertArrayHasKey( 'HTTP/1.1 401', $rendered['headers'] );
        $this->assertSame( 'Bearer realm="Exponential OAuth", error="invalid_token", error_description="The access token is unknown or expired."',
                           $rendered['headers']['WWW-Authenticate'] );
        $this->assertSame( 'invalid_token', json_decode( $rendered['body'], true )['error'] );

        $rendered = expOAuthJsonResponse::bearerError( 'insufficient_scope', 'x' )->render( array() );
        $this->assertArrayHasKey( 'HTTP/1.1 403', $rendered['headers'] );
    }

    public function testSuccessIsJsonWithNoStore()
    {
        $rendered = ( new expOAuthJsonResponse( 200, array( 'access_token' => 'a/b', 'token_type' => 'Bearer' ) ) )->render( array() );
        $this->assertSame( '{"access_token":"a/b","token_type":"Bearer"}', $rendered['body'] );
        $this->assertSame( 'no-store', $rendered['headers']['Cache-Control'] );
        $this->assertArrayHasKey( 'HTTP/1.1 200', $rendered['headers'] );
    }

    public function testClientCredentials()
    {
        // client_secret_post
        $this->assertSame( array( 'app', 's3cret' ), ezpRestOauthTokenController::clientCredentials( array( 'client_id' => 'app', 'client_secret' => 's3cret' ), null ) );
        // a public client
        $this->assertSame( array( 'app', null ), ezpRestOauthTokenController::clientCredentials( array( 'client_id' => 'app' ), 'Bearer abc' ) );
        // client_secret_basic, form-urlencoded before base64 (RFC 6749, section 2.3.1)
        $basic = 'Basic ' . base64_encode( urlencode( 'my app' ) . ':' . urlencode( 'p:ss&word' ) );
        $this->assertSame( array( 'my app', 'p:ss&word' ), ezpRestOauthTokenController::clientCredentials( array(), $basic ) );
        $this->assertSame( array( 'my app', 'p:ss&word' ), ezpRestOauthTokenController::clientCredentials( array( 'client_id' => 'my app' ), $basic ) );

        foreach ( array( array( array(), null, 'invalid_request' ),
                         array( array( 'client_id' => array( 'x' ) ), null, 'invalid_request' ),
                         array( array( 'client_id' => 'other' ), $basic, 'invalid_client' ),
                         array( array( 'client_secret' => 'x' ), $basic, 'invalid_request' ),
                         array( array(), 'Basic !!!', null ),
                         array( array(), 'Basic ' . base64_encode( 'no-colon' ), 'invalid_client' ) ) as $i => $case )
        {
            try
            {
                $result = ezpRestOauthTokenController::clientCredentials( $case[0], $case[1] );
                // 'Basic !!!' is no Basic header: the request names no client at all
                $this->fail( "case $i accepted: " . json_encode( $result ) );
            }
            catch ( ezpOauthInvalidRequestException $e )
            {
                if ( $case[2] !== null )
                    $this->assertSame( $case[2], expOAuthJsonResponse::errorFor( $e )['error'], "case $i" );
            }
        }
    }
}
