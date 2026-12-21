<?php
/**
 * File containing the expOAuthUserInfoController class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * The OpenID Connect userinfo end point (OpenID Connect Core, section 5.3) at {ApiPrefix}/auth/v1/oauth/userinfo, GET
 * or POST: the claims of the user of an access token, as far as the token's scope releases them (sub always, profile
 * and email by scope). The token is a bearer token (RFC 6750): the Authorization header, or the form body (access_token
 * or oauth_token) unless rest.ini [OAuthSettings] AllowTokenInBody is disabled. A token without the scope openid gets
 * 403 insufficient_scope; a missing, unknown or expired token, or one whose user is disabled or locked, gets 401
 * invalid_token, with WWW-Authenticate: Bearer.
 *
 * The route checks the token itself (rest.ini [RouteSettings] SkipFilter[]), so the errors are those of RFC 6750.
 *
 * @see expOpenIDConnect
 * @since 6.0.15
 */
class expOAuthUserInfoController extends ezcMvcController
{
    public function doUserInfo()
    {
        $result = new ezcMvcResult();
        $restINI = eZINI::instance( 'rest.ini' );
        if ( !expOpenIDConnect::enabled( $restINI ) )
            throw new ezpContentNotFoundException( 'OpenID Connect is not enabled (rest.ini [OpenIDConnectSettings] OpenIDConnect)' );

        $tokenString = ezpOauthUtility::getToken( $this->request );
        if ( $tokenString === null && in_array( 'post', ezpOauthUtility::tokenSources(), true )
             && isset( $this->request->post['access_token'] ) && is_string( $this->request->post['access_token'] ) )
            $tokenString = $this->request->post['access_token'];
        if ( !is_string( $tokenString ) || $tokenString === '' )
        {
            // no credentials: the challenge alone (RFC 6750, section 3.1)
            $result->status = expOAuthJsonResponse::bearerError( null );
            return $result;
        }

        $token = self::findToken( $tokenString );
        if ( !$token instanceof ezpRestToken || ( (int)$token->expirytime !== 0 && (int)$token->expirytime < time() ) )
        {
            $result->status = expOAuthJsonResponse::bearerError( 'invalid_token', 'The access token is unknown or expired.' );
            return $result;
        }
        $user = eZUser::fetch( (int)$token->user_id );
        if ( !ezpOauthUtility::userMayUseToken( $user ) || !ezpRestClient::fetchByClientId( $token->client_id ) instanceof ezpRestClient )
        {
            $result->status = expOAuthJsonResponse::bearerError( 'invalid_token', 'The access token is unknown or expired.' );
            return $result;
        }
        if ( !expOpenIDConnect::hasScope( $token->scope, expOpenIDConnect::SCOPE_OPENID ) )
        {
            $result->status = expOAuthJsonResponse::bearerError( 'insufficient_scope', 'The access token was not issued for the scope openid.' );
            return $result;
        }

        $claims = expOpenIDConnect::userClaims( expOpenIDConnect::userValues( $user, $restINI ), (string)$token->scope );
        $result->variables = $claims;
        $result->status = new expOAuthJsonResponse( 200, $claims );
        return $result;
    }

    /**
     * The token row of an access token.
     *
     * @param string $tokenString
     * @return ezpRestToken|null
     */
    protected static function findToken( $tokenString )
    {
        if ( strlen( $tokenString ) > 200 )
            return null;
        $session = ezcPersistentSessionInstance::get();
        $q = $session->createFindQuery( 'ezpRestToken' );
        $q->where( $q->expr->eq( 'id', $q->bindValue( $tokenString ) ) );
        $rows = $session->find( $q, 'ezpRestToken' );
        $row = $rows ? array_shift( $rows ) : null;
        return $row instanceof ezpRestToken && hash_equals( (string)$row->id, $tokenString ) ? $row : null;
    }
}
