<?php
/**
 * File containing the expOpenIDConnect class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * OpenID Connect 1.0 on the kernel's OAuth 2 server (doc/eng-us/headless/openid-connect.md): an application that asks
 * for the scope openid at oauth/authorize gets an ID token with its tokens, signed with a key of the JWKS document,
 * and can read the user's claims at the userinfo end point. Discovery, the JWKS document and RP-initiated logout are
 * served by expOAuthMetadataController, expOAuthUserInfoController and the view oauth/logout.
 *
 * rest.ini [OpenIDConnectSettings] (OpenIDConnect=enabled by default). The scopes are openid, profile and email; a
 * scope the server does not know is left out of the grant (RFC 6749, section 3.3), as it was ignored before. The
 * scope of a grant is stored with the authorization code and the tokens (ezprest_authcode.scope, ezprest_token.scope)
 * and decides what the ID token and userinfo carry. It does not narrow what the access token may do in the REST API:
 * that is still the user's rights.
 *
 * The subject (sub) is stable and opaque: a SHA-256 of the user's content object remote ID, never the login, the
 * e-mail address or the object ID. It stays the same when the user is renamed, and in a copy of the database.
 *
 * Everything that needs no kernel is here as plain functions, tested without a database in
 * tests/tests/kernel/private/oauth/expOAuthOpenIDConnectTest.php.
 *
 * @since 6.0.15
 */
class expOpenIDConnect
{
    const SCOPE_OPENID = 'openid';
    const SCOPE_PROFILE = 'profile';
    const SCOPE_EMAIL = 'email';

    /** The longest nonce stored with a code (ezprest_authcode.oidc_nonce) */
    const NONCE_MAX_LENGTH = 255;

    /** The session variable with the time the user signed in (eZUser::setCurrentlyLoggedInUser()) */
    const AUTH_TIME_SESSION_VARIABLE = 'expAuthTime';

    /** The session variable with the requests that asked for a fresh sign-in (prompt=login, max_age) */
    const LOGIN_REQUEST_SESSION_VARIABLE = 'ExpOAuthLoginRequests';

    /**
     * Whether OpenID Connect is offered: rest.ini [OpenIDConnectSettings] OpenIDConnect, enabled by default.
     *
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function enabled( $restINI )
    {
        return strtolower( self::setting( $restINI, 'OpenIDConnect', 'enabled' ) ) !== 'disabled';
    }

    /**
     * The scopes the server grants.
     *
     * @return string[]
     */
    public static function supportedScopes()
    {
        return array( self::SCOPE_OPENID, self::SCOPE_PROFILE, self::SCOPE_EMAIL );
    }

    /**
     * The scope that is granted for a requested one: the known scopes of the request, each once, in the order of
     * supportedScopes(); the empty text when none is known or OpenID Connect is off.
     *
     * @param mixed $requested the scope parameter (false or null when there is none)
     * @param bool $enabled self::enabled()
     * @return string
     */
    public static function grantedScope( $requested, $enabled = true )
    {
        if ( !$enabled || !is_string( $requested ) )
            return '';
        $asked = preg_split( '/[ ]+/', trim( $requested ), -1, PREG_SPLIT_NO_EMPTY );
        $granted = array();
        foreach ( self::supportedScopes() as $scope )
        {
            if ( in_array( $scope, $asked, true ) )
                $granted[] = $scope;
        }
        return implode( ' ', $granted );
    }

    /**
     * Whether a stored scope (space separated) has $scope.
     *
     * @param mixed $scopes
     * @param string $scope
     * @return bool
     */
    public static function hasScope( $scopes, $scope )
    {
        return is_string( $scopes ) && in_array( $scope, preg_split( '/[ ]+/', trim( $scopes ), -1, PREG_SPLIT_NO_EMPTY ), true );
    }

    /**
     * The nonce of an authorization request as it is stored: null when there is none.
     *
     * @param mixed $nonce
     * @return string|null
     * @throws InvalidArgumentException when it is longer than NONCE_MAX_LENGTH or not text
     */
    public static function nonce( $nonce )
    {
        if ( $nonce === false || $nonce === null || $nonce === '' )
            return null;
        if ( !is_string( $nonce ) || strlen( $nonce ) > self::NONCE_MAX_LENGTH )
            throw new InvalidArgumentException( 'nonce must be text of at most ' . self::NONCE_MAX_LENGTH . ' characters' );
        return $nonce;
    }

    /**
     * The values of a prompt parameter (OpenID Connect Core, section 3.1.2.1); an empty list when there is none.
     *
     * @param mixed $prompt
     * @return string[]
     * @throws InvalidArgumentException for an unknown value, or none together with another value
     */
    public static function prompt( $prompt )
    {
        if ( $prompt === false || $prompt === null || $prompt === '' )
            return array();
        if ( !is_string( $prompt ) )
            throw new InvalidArgumentException( 'prompt must be text' );
        $values = array_values( array_unique( preg_split( '/[ ]+/', trim( $prompt ), -1, PREG_SPLIT_NO_EMPTY ) ) );
        foreach ( $values as $value )
        {
            if ( !in_array( $value, array( 'none', 'login', 'consent', 'select_account' ), true ) )
                throw new InvalidArgumentException( "unsupported prompt value $value" );
        }
        if ( in_array( 'none', $values, true ) && count( $values ) > 1 )
            throw new InvalidArgumentException( 'prompt=none cannot be combined with another value' );
        return $values;
    }

    /**
     * The max_age parameter in seconds; null when there is none.
     *
     * @param mixed $maxAge
     * @return int|null
     * @throws InvalidArgumentException when it is not a number of seconds
     */
    public static function maxAge( $maxAge )
    {
        if ( $maxAge === false || $maxAge === null || $maxAge === '' )
            return null;
        if ( !is_string( $maxAge ) || !preg_match( '/^\d{1,10}$/', $maxAge ) )
            throw new InvalidArgumentException( 'max_age must be a number of seconds' );
        return (int)$maxAge;
    }

    /**
     * Whether the user's sign-in is too old for the request: prompt=login or select_account ask for a sign-in made
     * after the request ($requestedAt), max_age for one at most that many seconds old. An unknown sign-in time (a
     * session from before the time was kept) is too old for either.
     *
     * @param string[] $prompt self::prompt()
     * @param int|null $maxAge self::maxAge()
     * @param int|null $authTime when the user signed in
     * @param int $now
     * @param int|null $requestedAt when the request first asked for a fresh sign-in
     * @return bool
     */
    public static function freshLoginNeeded( array $prompt, $maxAge, $authTime, $now, $requestedAt = null )
    {
        $fresh = in_array( 'login', $prompt, true ) || in_array( 'select_account', $prompt, true );
        if ( !$fresh && $maxAge === null )
            return false;
        if ( !$authTime )
            return true;
        if ( $maxAge !== null && $now - (int)$authTime > $maxAge )
            return true;
        return $fresh && ( $requestedAt === null || (int)$authTime < (int)$requestedAt );
    }

    /**
     * The subject identifier of a user: SHA-256 of its content object remote ID.
     *
     * @param string $remoteID
     * @return string 64 hexadecimal characters
     */
    public static function subject( $remoteID )
    {
        return hash( 'sha256', 'exp-oidc-sub:' . (string)$remoteID );
    }

    /**
     * The left half of a hash of the access token (at_hash, OpenID Connect Core, section 3.1.3.6), for RS256 and ES256
     * SHA-256.
     *
     * @param string $accessToken
     * @return string
     */
    public static function accessTokenHash( $accessToken )
    {
        return expOAuthJwt::base64UrlEncode( substr( hash( 'sha256', (string)$accessToken, true ), 0, 16 ) );
    }

    /**
     * The claims of the user the granted scope releases (OpenID Connect Core, section 5.4), from the values of
     * self::userValues(); the subject is always there.
     *
     * @param array $values sub, name, preferred_username, given_name, family_name, updated_at, email, email_verified
     * @param string $scope the granted scope
     * @return array
     */
    public static function userClaims( array $values, $scope )
    {
        $claims = array( 'sub' => (string)$values['sub'] );
        if ( self::hasScope( $scope, self::SCOPE_PROFILE ) )
        {
            foreach ( array( 'name', 'given_name', 'family_name', 'preferred_username' ) as $name )
            {
                if ( isset( $values[$name] ) && is_string( $values[$name] ) && $values[$name] !== '' )
                    $claims[$name] = $values[$name];
            }
            if ( !empty( $values['updated_at'] ) )
                $claims['updated_at'] = (int)$values['updated_at'];
        }
        if ( self::hasScope( $scope, self::SCOPE_EMAIL ) && isset( $values['email'] ) && is_string( $values['email'] ) && $values['email'] !== '' )
        {
            $claims['email'] = $values['email'];
            $claims['email_verified'] = !empty( $values['email_verified'] );
        }
        return $claims;
    }

    /**
     * The claims of an ID token (OpenID Connect Core, section 2).
     *
     * @param string $issuer
     * @param string $clientId the audience
     * @param array $userClaims self::userClaims()
     * @param int $now
     * @param int $ttl seconds
     * @param int|null $authTime when the user signed in; left out when unknown
     * @param string|null $nonce of the authorization request
     * @param string|null $accessToken issued with it, for at_hash
     * @return array
     */
    public static function idTokenClaims( $issuer, $clientId, array $userClaims, $now, $ttl, $authTime = null, $nonce = null, $accessToken = null )
    {
        $claims = array( 'iss' => (string)$issuer, 'sub' => (string)$userClaims['sub'], 'aud' => (string)$clientId,
                         'exp' => (int)$now + max( 60, (int)$ttl ), 'iat' => (int)$now );
        if ( $authTime )
            $claims['auth_time'] = (int)$authTime;
        if ( is_string( $nonce ) && $nonce !== '' )
            $claims['nonce'] = $nonce;
        if ( is_string( $accessToken ) && $accessToken !== '' )
            $claims['at_hash'] = self::accessTokenHash( $accessToken );
        unset( $userClaims['sub'] );
        return $claims + $userClaims;
    }

    /**
     * The algorithm ID tokens are signed with: rest.ini [OpenIDConnectSettings] SigningAlgorithm, RS256 by default.
     *
     * @param eZINI|object|null $restINI
     * @return string
     */
    public static function signingAlgorithm( $restINI )
    {
        $alg = strtoupper( self::setting( $restINI, 'SigningAlgorithm', expOAuthJwt::RS256 ) );
        return in_array( $alg, expOAuthJwt::algorithms(), true ) ? $alg : expOAuthJwt::RS256;
    }

    /**
     * The OpenID Connect part of the discovery document (OpenID Connect Discovery 1.0, section 3), to be merged into
     * the RFC 8414 document of expOAuthServerMetadata.
     *
     * @param eZINI|object|null $restINI
     * @param string $issuer
     * @param string $apiPrefix
     * @return array
     */
    public static function discovery( $restINI, $issuer, $apiPrefix )
    {
        $issuer = rtrim( (string)$issuer, '/' );
        $apiPrefix = '/' . trim( (string)$apiPrefix, '/' );
        if ( $apiPrefix === '/' )
            $apiPrefix = '';
        $endSession = self::setting( $restINI, 'EndSessionEndpoint', '' );
        return array(
            'userinfo_endpoint' => $issuer . $apiPrefix . '/auth/v1/oauth/userinfo',
            'jwks_uri' => $issuer . $apiPrefix . '/auth/v1/oauth/jwks',
            'end_session_endpoint' => $endSession !== '' ? $endSession : $issuer . '/oauth/logout',
            'revocation_endpoint' => $issuer . $apiPrefix . '/auth/v1/oauth/revoke',
            'revocation_endpoint_auth_methods_supported' => array( 'client_secret_basic', 'client_secret_post', 'none' ),
            'scopes_supported' => self::supportedScopes(),
            'subject_types_supported' => array( 'public' ),
            'id_token_signing_alg_values_supported' => array( self::signingAlgorithm( $restINI ) ),
            'claims_supported' => array( 'iss', 'sub', 'aud', 'exp', 'iat', 'auth_time', 'nonce', 'at_hash', 'name',
                                         'given_name', 'family_name', 'preferred_username', 'updated_at', 'email',
                                         'email_verified' ),
            'claims_parameter_supported' => false,
            'request_parameter_supported' => false,
            'request_uri_parameter_supported' => false,
            'prompt_values_supported' => array( 'none', 'login', 'consent', 'select_account' ),
            'frontchannel_logout_supported' => false,
            'backchannel_logout_supported' => false,
        );
    }

    /**
     * The values of a user for self::userClaims(): from its account and content object. rest.ini
     * [OpenIDConnectSettings] GivenNameAttribute and FamilyNameAttribute name the attributes of the user class that
     * hold the given and family name (first_name and last_name by default); EmailVerified says whether an address
     * counts as verified (auto: when site.ini [UserSettings] VerifyUserType is email, the address confirmed at
     * registration; true; false).
     *
     * @param eZUser $user
     * @param eZINI|object|null $restINI
     * @return array
     */
    public static function userValues( $user, $restINI )
    {
        $object = $user->attribute( 'contentobject' );
        $values = array( 'sub' => self::userSubject( $user ),
                         'preferred_username' => (string)$user->attribute( 'login' ),
                         'email' => (string)$user->attribute( 'email' ),
                         'email_verified' => self::emailVerified( $restINI ) );
        if ( $object instanceof eZContentObject )
        {
            $values['name'] = (string)$object->attribute( 'name' );
            $values['updated_at'] = (int)$object->attribute( 'modified' );
            $dataMap = $object->attribute( 'data_map' );
            foreach ( array( 'given_name' => 'GivenNameAttribute', 'family_name' => 'FamilyNameAttribute' ) as $claim => $setting )
            {
                $identifier = self::setting( $restINI, $setting, $claim === 'given_name' ? 'first_name' : 'last_name' );
                if ( $identifier !== '' && isset( $dataMap[$identifier] ) )
                    $values[$claim] = trim( (string)$dataMap[$identifier]->attribute( 'data_text' ) );
            }
        }
        return $values;
    }

    /**
     * The subject identifier of a user (self::subject() of its content object's remote ID).
     *
     * @param eZUser $user
     * @return string
     */
    public static function userSubject( $user )
    {
        $object = $user->attribute( 'contentobject' );
        return self::subject( $object instanceof eZContentObject ? $object->attribute( 'remote_id' ) : 'user-' . (int)$user->attribute( 'contentobject_id' ) );
    }

    /**
     * The claims of an id_token_hint (OpenID Connect RP-Initiated Logout 1.0, section 2): a token this server signed
     * (with a key of the JWKS document) for this issuer; it may have expired. null when it is not one.
     *
     * @param mixed $hint
     * @param array $jwks expOAuthSigningKeys::jwks()
     * @param string $issuer
     * @return array|null
     */
    public static function idTokenHintClaims( $hint, array $jwks, $issuer )
    {
        $decoded = expOAuthJwt::decodeVerified( $hint, $jwks );
        if ( $decoded === null || !isset( $decoded['claims']['iss'], $decoded['claims']['sub'], $decoded['claims']['aud'] )
             || $decoded['claims']['iss'] !== rtrim( (string)$issuer, '/' ) || !is_string( $decoded['claims']['sub'] ) )
            return null;
        return $decoded['claims'];
    }

    /**
     * The client an ID token was issued to: its aud, or the first of a list.
     *
     * @param array $claims
     * @return string|null
     */
    public static function audience( array $claims )
    {
        $aud = isset( $claims['aud'] ) ? $claims['aud'] : null;
        if ( is_array( $aud ) )
            $aud = isset( $claims['azp'] ) ? $claims['azp'] : reset( $aud );
        return is_string( $aud ) && $aud !== '' ? $aud : null;
    }

    /**
     * A new one-time value for the sign-out form, kept in the session.
     *
     * @param eZHTTPTool $http
     * @return string
     */
    public static function logoutNonce( $http )
    {
        $nonce = bin2hex( random_bytes( 16 ) );
        $http->setSessionVariable( 'ExpOAuthLogoutNonce', $nonce );
        return $nonce;
    }

    /**
     * Whether the one-time value posted with the sign-out form is the one of the form shown; it is used up either way.
     *
     * @param eZHTTPTool $http
     * @param mixed $posted
     * @return bool
     */
    public static function logoutNonceValid( $http, $posted )
    {
        $expected = $http->hasSessionVariable( 'ExpOAuthLogoutNonce' ) ? (string)$http->sessionVariable( 'ExpOAuthLogoutNonce' ) : '';
        $http->setSessionVariable( 'ExpOAuthLogoutNonce', '' );
        return $expected !== '' && is_string( $posted ) && hash_equals( $expected, $posted );
    }

    /**
     * Whether e-mail addresses count as verified (EmailVerified).
     *
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function emailVerified( $restINI )
    {
        $mode = strtolower( self::setting( $restINI, 'EmailVerified', 'auto' ) );
        if ( $mode === 'true' || $mode === 'enabled' )
            return true;
        if ( $mode !== 'auto' )
            return false;
        $siteINI = eZINI::instance( 'site.ini' );
        return $siteINI->hasVariable( 'UserSettings', 'VerifyUserType' )
               && strtolower( trim( (string)$siteINI->variable( 'UserSettings', 'VerifyUserType' ) ) ) === 'email';
    }

    /**
     * The ID token for a grant, signed with the active key; null when the grant has no openid scope or OpenID Connect
     * is off.
     *
     * @param eZUser $user
     * @param string $clientId
     * @param string $scope the granted scope
     * @param int|null $authTime
     * @param string|null $nonce
     * @param string|null $accessToken
     * @param eZINI|object|null $restINI
     * @return string|null
     * @throws RuntimeException when no key can be had, or no issuer is known
     */
    public static function idToken( $user, $clientId, $scope, $authTime, $nonce, $accessToken, $restINI = null )
    {
        if ( $restINI === null )
            $restINI = eZINI::instance( 'rest.ini' );
        if ( !self::enabled( $restINI ) || !self::hasScope( $scope, self::SCOPE_OPENID ) )
            return null;
        $issuer = expOAuthServerMetadata::issuer( $restINI, eZINI::instance( 'site.ini' ) );
        if ( $issuer === null )
            throw new RuntimeException( 'OpenID Connect: no issuer (rest.ini [OAuthSettings] Issuer, site.ini [SiteSettings] SiteURL)' );
        $alg = self::signingAlgorithm( $restINI );
        $key = expOAuthSigningKeys::instance( $restINI )->signingKey( $alg );
        $claims = self::idTokenClaims( $issuer, $clientId, self::userClaims( self::userValues( $user, $restINI ), $scope ), time(),
                                       self::intSetting( $restINI, 'IdTokenTTL', 3600 ), $authTime, $nonce, $accessToken );
        return expOAuthJwt::encode( $claims, $key['pem'], $key['alg'], $key['kid'] );
    }

    /**
     * When the current session signed in (self::AUTH_TIME_SESSION_VARIABLE); null when unknown.
     *
     * @param eZHTTPTool $http
     * @return int|null
     */
    public static function sessionAuthTime( $http )
    {
        if ( !$http->hasSessionVariable( self::AUTH_TIME_SESSION_VARIABLE ) )
            return null;
        $time = (int)$http->sessionVariable( self::AUTH_TIME_SESSION_VARIABLE );
        return $time > 0 ? $time : null;
    }

    /**
     * When the request $key first asked for a fresh sign-in in this session, remembered on the first call (at most ten
     * requests are kept).
     *
     * @param eZHTTPTool $http
     * @param string $key
     * @param int $now
     * @return int
     */
    public static function loginRequestedAt( $http, $key, $now )
    {
        $requests = $http->hasSessionVariable( self::LOGIN_REQUEST_SESSION_VARIABLE ) ? (array)$http->sessionVariable( self::LOGIN_REQUEST_SESSION_VARIABLE ) : array();
        if ( !isset( $requests[$key] ) )
        {
            $requests[$key] = (int)$now;
            $http->setSessionVariable( self::LOGIN_REQUEST_SESSION_VARIABLE, array_slice( $requests, -10, null, true ) );
        }
        return (int)$requests[$key];
    }

    /**
     * Forgets the fresh sign-in request $key (it was answered).
     *
     * @param eZHTTPTool $http
     * @param string $key
     */
    public static function forgetLoginRequest( $http, $key )
    {
        if ( !$http->hasSessionVariable( self::LOGIN_REQUEST_SESSION_VARIABLE ) )
            return;
        $requests = (array)$http->sessionVariable( self::LOGIN_REQUEST_SESSION_VARIABLE );
        unset( $requests[$key] );
        $http->setSessionVariable( self::LOGIN_REQUEST_SESSION_VARIABLE, $requests );
    }

    /**
     * An integer setting of [OpenIDConnectSettings].
     *
     * @param eZINI|object|null $restINI
     * @param string $name
     * @param int $default
     * @return int
     */
    public static function intSetting( $restINI, $name, $default )
    {
        $value = self::setting( $restINI, $name, '' );
        return $value === '' || !is_numeric( $value ) ? (int)$default : (int)$value;
    }

    /**
     * A trimmed setting of [OpenIDConnectSettings].
     *
     * @param eZINI|object|null $restINI
     * @param string $name
     * @param string $default
     * @return string
     */
    public static function setting( $restINI, $name, $default = '' )
    {
        if ( !is_object( $restINI ) || !$restINI->hasVariable( 'OpenIDConnectSettings', $name ) )
            return (string)$default;
        $value = $restINI->variable( 'OpenIDConnectSettings', $name );
        return is_string( $value ) ? trim( $value ) : (string)$default;
    }
}
