<?php
/**
 * File containing the ezpRestOauthTokenController class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/**
 * Controller for OAuth token endpoint.
 *
 * @throws ezpOauthExpiredTokenException|ezpOauthInvalidRequestException|ezpOauthInvalidTokenException
 *
 */
class ezpRestOauthTokenController extends ezcMvcController
{
    /**
     * Handles the POST request which is sent to obtain token data.
     *
     * Supported: the authorization code grant (section 4.1.3), the refresh token grant (section 6) and, for the
     * clients of rest.ini [OAuthSettings] PasswordGrantClients[] only, the password grant (section 4.3).
     *
     * @return ezcMvcResult
     */
    public function doHandleRequest()
    {
        // Every error of the token end point is the JSON object of RFC 6749, section 5.2, with Cache-Control: no-store
        // (expOAuthJsonResponse); before 6.0.15 it was the text "invalid_grant: ..." that client libraries could not read
        $result = new ezcMvcResult();
        try
        {
            $data = $this->tokenResponse();
            $result->variables = $data;
            $result->status = new expOAuthJsonResponse( 200, $data );
        }
        catch ( ezpOauthException $e )
        {
            $result->status = expOAuthJsonResponse::tokenError( $e );
        }
        catch ( RuntimeException $e )
        {
            // the ID token could not be signed (no key could be stored, no issuer): logged, never shown
            eZDebug::writeError( 'OAuth token end point: ' . $e->getMessage(), __METHOD__ );
            $result->status = new expOAuthJsonResponse( 500, array( 'error' => 'server_error' ) );
        }
        return $result;
    }

    /**
     * The token response (RFC 6749, section 5.1, and OpenID Connect Core, section 3.1.3.3).
     *
     * @return array
     * @throws ezpOauthException
     */
    protected function tokenResponse()
    {
        // Check that the correct params are present
        // Params for token endpoint per section 4
        // REQUIRED: grant_type, client_id, and client_secret for a confidential client
        // OPTIONAL: scope
        //
        // The client authenticates with client_id and client_secret in the body (client_secret_post) or in an
        // Authorization: Basic header (client_secret_basic, RFC 6749 section 2.3.1); a public client sends its
        // client_id alone.
        //
        // Supported grant types are: authorization_code, refresh_token and, for the clients of
        // rest.ini [OAuthSettings] PasswordGrantClients[] only, password
        //
        // Additional params for 'authorization_code', Section 4.1.1
        // REQUIRED: code, redirect_uri
        //
        // Additional param for 'refresh_token", Section 4.1.4
        // REQUIRED: refresh_token
        //
        // Additional params for 'password', Section 4.3.2
        // REQUIRED: username, password (OPTIONAL: otp, the one-time code of a second sign-in step)

        // A public client (one stored without a secret, RFC 6749 section 2.1) sends no client_secret; it is bound to
        // its authorization code by PKCE (code_verifier, RFC 7636 section 4.5) instead. Whether a client must send
        // a secret is decided in ezpOauthUtility, where the client is loaded.
        // OPTIONAL: client_secret, code_verifier

        // params for grant_type=authorization_code
        $codeRequiredParams = array( 'code', 'redirect_uri' );

        // params for grant_type=refresh_token
        $refreshRequiredParams = array( 'refresh_token' );

        // params for grant_type=password
        $passwordRequiredParams = array( 'username', 'password' );

        // client_id is a parameter unless the client authenticates with an Authorization: Basic header
        $authorization = ezpOauthUtility::getAuthorizationHeader();
        $this->checkParams( is_string( $authorization ) && preg_match( '/^Basic\s/i', $authorization )
                            ? array( 'grant_type' ) : array( 'grant_type', 'client_id' ) );
        list( $client_id, $client_secret ) = self::clientCredentials( $this->request->post, $authorization );

        $grant_type = $this->request->post['grant_type'];
        $code_verifier = isset( $this->request->post['code_verifier'] ) && is_string( $this->request->post['code_verifier'] )
                         ? $this->request->post['code_verifier'] : null;
        $restINI = eZINI::instance( 'rest.ini' );
        $tokenTTL = (int)$restINI->variable( 'OAuthSettings', 'TokenTTL' );

        if ( !$this->validateGrantType( $grant_type ) )
        {
            throw new ezpOauthInvalidRequestException( ezpOauthTokenEndpointErrorType::UNSUPPORTED_GRANT_TYPE );
        }

        $newToken = null;

        switch ( $grant_type )
        {
            case 'authorization_code':
                $this->checkParams( $codeRequiredParams );
                $newToken = ezpOauthUtility::doRefreshTokenWithAuthorizationCode( $client_id, $client_secret, $this->request->post['code'], $this->request->post['redirect_uri'], $code_verifier );
                break;

            case 'refresh_token':
                $this->checkParams( $refreshRequiredParams );
                $newToken = ezpOauthUtility::doRefreshToken( $client_id, $client_secret, $this->request->post['refresh_token'] );
                break;

            case expOAuthPasswordGrant::GRANT_TYPE:
                $this->checkParams( $passwordRequiredParams );
                $newToken = expOAuthPasswordGrant::issue( $client_id, $client_secret, $this->request->post['username'], $this->request->post['password'] );
                break;
        }

        if ( !$newToken instanceof ezpRestToken )
        {
            throw new ezpOauthInvalidRequestException( ezpOauthTokenEndpointErrorType::INVALID_REQUEST );
        }

        $data = array( 'access_token' => $newToken->id,
                       'token_type' => 'Bearer',
                       'expires_in' => $tokenTTL,
                       'refresh_token' => $newToken->refresh_token );
        if ( is_string( $newToken->scope ) && $newToken->scope !== '' )
            $data['scope'] = $newToken->scope;

        // OpenID Connect: an ID token for a grant with the scope openid, with the nonce of the authorization request
        // (not on a refresh) and the time the user signed in
        if ( expOpenIDConnect::hasScope( $newToken->scope, expOpenIDConnect::SCOPE_OPENID ) )
        {
            $user = eZUser::fetch( $newToken->user_id );
            $idToken = $user instanceof eZUser
                ? expOpenIDConnect::idToken( $user, $newToken->client_id, $newToken->scope, $newToken->oidc_auth_time,
                                             $grant_type === 'authorization_code' ? $newToken->nonce : null, $newToken->id, $restINI )
                : null;
            if ( $idToken !== null )
                $data['id_token'] = $idToken;
        }
        return $data;
    }

    /**
     * RFC 7009 token revocation: an access or refresh token of the authenticated client is revoked (its row, which
     * holds both), any other token is left alone; the answer is 200 either way, so it tells nothing about tokens of
     * other clients. Errors are those of the token end point.
     *
     * @return ezcMvcResult
     */
    public function doRevoke()
    {
        $result = new ezcMvcResult();
        try
        {
            $this->checkParams( array( 'token' ) );
            list( $clientId, $clientSecret ) = self::clientCredentials( $this->request->post, ezpOauthUtility::getAuthorizationHeader() );
            $client = ezpRestClient::fetchByClientId( $clientId );
            if ( !$client instanceof ezpRestClient || !expOAuthPkce::clientAuthenticates( $client, $clientSecret ) )
                throw new ezpOauthInvalidRequestException( ezpOauthTokenEndpointErrorType::INVALID_CLIENT );
            ezpOauthUtility::revokeToken( $clientId, $this->request->post['token'] );
            $result->status = new expOAuthJsonResponse( 200, null );
        }
        catch ( ezpOauthException $e )
        {
            $result->status = expOAuthJsonResponse::tokenError( $e );
        }
        return $result;
    }

    /**
     * The client's identifier and secret: from an Authorization: Basic header (client_secret_basic, both
     * form-urlencoded before the base64 encoding, RFC 6749 section 2.3.1), else from client_id and client_secret of
     * the body. A request that sends both ways, or names two clients, is refused.
     *
     * @param array $post
     * @param string|null $authorization the Authorization header
     * @return array array( client_id, client_secret|null )
     * @throws ezpOauthInvalidRequestException
     */
    public static function clientCredentials( array $post, $authorization )
    {
        $postedId = isset( $post['client_id'] ) ? $post['client_id'] : null;
        $postedSecret = isset( $post['client_secret'] ) ? $post['client_secret'] : null;
        if ( ( $postedId !== null && !is_string( $postedId ) ) || ( $postedSecret !== null && !is_string( $postedSecret ) ) )
            throw new ezpOauthInvalidRequestException( 'Invalid client_id parameter.' );
        if ( is_string( $authorization ) && preg_match( '/^Basic\s+([A-Za-z0-9+\/=]+)\s*$/i', $authorization, $match ) )
        {
            $decoded = base64_decode( $match[1], true );
            if ( $decoded === false || strpos( $decoded, ':' ) === false )
                throw new ezpOauthInvalidRequestException( ezpOauthTokenEndpointErrorType::INVALID_CLIENT );
            list( $id, $secret ) = explode( ':', $decoded, 2 );
            $id = urldecode( $id );
            $secret = urldecode( $secret );
            if ( $postedSecret !== null )
                throw new ezpOauthInvalidRequestException( 'invalid_request: The client authenticates in one way only.' );
            if ( $postedId !== null && $postedId !== $id )
                throw new ezpOauthInvalidRequestException( ezpOauthTokenEndpointErrorType::INVALID_CLIENT );
            return array( $id, $secret );
        }
        if ( $postedId === null || $postedId === '' )
            throw new ezpOauthInvalidRequestException( 'Missing client_id parameter.' );
        return array( $postedId, $postedSecret );
    }

    protected function validateClient( $client_id, $client_secret )
    {

    }

    protected function checkParams( $paramsToCheck )
    {
        // $missingParams used to be reset inside the loop, so only a missing last parameter was
        // refused: a request without client_id went on to fetchByClientId( null ) with
        // "Undefined array key" warnings. Every missing parameter is reported now.
        $missingParams = self::missingParams( $this->request->post, $paramsToCheck );
        if ( !empty( $missingParams ) )
        {
            throw new ezpOauthInvalidRequestException( 'Missing ' . implode( ', ', $missingParams ) . ( count( $missingParams ) > 1 ? ' parameters.' : ' parameter.' ) );
        }
        // A parameter posted as a list (client_id[]=..., refresh_token[]=...) reached the client and token lookups
        // as an array, where the database layer failed with an error page instead of an OAuth answer.
        $invalidParams = self::invalidParams( $this->request->post, $paramsToCheck );
        if ( !empty( $invalidParams ) )
        {
            throw new ezpOauthInvalidRequestException( 'Invalid ' . implode( ', ', $invalidParams ) . ( count( $invalidParams ) > 1 ? ' parameters.' : ' parameter.' ) );
        }
    }

    /**
     * The names in $paramsToCheck whose value in $post is present but not a string (a list posted as name[]=...).
     *
     * @param array $post
     * @param array $paramsToCheck
     * @return array
     */
    public static function invalidParams( $post, $paramsToCheck )
    {
        $invalidParams = array();
        foreach ( $paramsToCheck as $param )
        {
            if ( isset( $post[$param] ) && !is_string( $post[$param] ) )
            {
                $invalidParams[] = $param;
            }
        }
        return $invalidParams;
    }

    /**
     * The names in $paramsToCheck that $post does not carry, in their order.
     *
     * @param array $post
     * @param array $paramsToCheck
     * @return array
     */
    public static function missingParams( $post, $paramsToCheck )
    {
        $missingParams = array();
        foreach( $paramsToCheck as $param )
        {
            if ( !isset( $post[$param] ) )
            {
                $missingParams[] = $param;
            }
        }
        return $missingParams;
    }

    protected function validateGrantType( $grant )
    {
        return in_array( $grant, self::grantTypes( expOAuthPasswordGrant::clients() ), true );
    }

    /**
     * The grant types the endpoint takes: authorization_code and refresh_token, and password while rest.ini
     * [OAuthSettings] PasswordGrantClients[] names a client (expOAuthPasswordGrant). Without such a client the
     * password grant answers unsupported_grant_type, as before it existed.
     *
     * @param string[] $passwordGrantClients
     * @return string[]
     */
    public static function grantTypes( array $passwordGrantClients )
    {
        $grantTypes = array( 'authorization_code', 'refresh_token' );
        if ( !empty( $passwordGrantClients ) )
            $grantTypes[] = expOAuthPasswordGrant::GRANT_TYPE;
        return $grantTypes;
    }
}
