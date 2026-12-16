<?php
/**
 * File containing the expOAuthServerMetadata class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * OAuth 2.0 Authorization Server Metadata (RFC 8414): the document at /.well-known/oauth-authorization-server that
 * tells an application where to sign users in and what the server supports, so nothing has to be configured in the
 * application but the site's address and its client_id.
 *
 * The same document is served at {ApiPrefix}/auth/v1/oauth/metadata for hosts that do not pass /.well-known to the
 * installation. rest.ini [OAuthSettings]:
 * - ServerMetadata: enabled (the default) or disabled (both addresses answer 404).
 * - Issuer: the issuer identifier; empty (the default) means the scheme and host of the request. Set it when the
 *   site is reached by several host names, so every one of them names the same issuer.
 * - AuthorizationEndpoint: empty (the default) means {issuer}/oauth/authorize; set it when the sign-in runs on another
 *   siteaccess, such as https://www.example.com/en/oauth/authorize.
 *
 * Everything in the document comes from the settings: grant types (password only with PasswordGrantClients[]), PKCE
 * methods (plain only with AllowPlainPkce) and response types (token only while public clients may use it). There is
 * no scopes_supported: an OAuth token acts with the rights of its user; a token cannot be narrowed to a scope (a
 * personal API key can, see [ApiKeySettings]).
 *
 * No database: tested in tests/tests/kernel/private/oauth/expOAuthServerMetadataTest.php.
 *
 * @since 6.0.15
 */
class expOAuthServerMetadata
{
    /** The address of the document below the API prefix, for hosts without /.well-known */
    const API_PATH = '/auth/v1/oauth/metadata';

    /** The address of the document, RFC 8414 section 3 */
    const WELL_KNOWN_PATH = '/.well-known/oauth-authorization-server';

    /**
     * Whether a request address (as the REST request parser leaves it, without the installation's own path) is the
     * well-known address of the document. The REST kernel then routes it to {ApiPrefix}/auth/v1/oauth/metadata.
     *
     * @param mixed $uri
     * @return bool
     */
    public static function isWellKnownPath( $uri )
    {
        if ( !is_string( $uri ) )
            return false;
        $path = (string)parse_url( $uri, PHP_URL_PATH );
        return $path === self::WELL_KNOWN_PATH;
    }

    /**
     * Whether the document is served.
     *
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function enabled( $restINI )
    {
        if ( !is_object( $restINI ) || !$restINI->hasVariable( 'OAuthSettings', 'ServerMetadata' ) )
            return true;
        return strtolower( trim( (string)$restINI->variable( 'OAuthSettings', 'ServerMetadata' ) ) ) !== 'disabled';
    }

    /**
     * The issuer: rest.ini [OAuthSettings] Issuer, or the scheme and host of the request.
     *
     * @param eZINI|object|null $restINI
     * @param string $hostUri scheme://host[:port] of the request, without a trailing slash
     * @return string
     */
    public static function issuer( $restINI, $hostUri )
    {
        $issuer = self::setting( $restINI, 'Issuer' );
        return rtrim( $issuer !== '' ? $issuer : (string)$hostUri, '/' );
    }

    /**
     * The metadata document.
     *
     * @param eZINI|object|null $restINI rest.ini
     * @param string $issuer self::issuer()
     * @param string $apiPrefix rest.ini [System] ApiPrefix, such as /api
     * @param string[] $passwordGrantClients rest.ini [OAuthSettings] PasswordGrantClients[]
     * @return array
     */
    public static function document( $restINI, $issuer, $apiPrefix, array $passwordGrantClients = array() )
    {
        $issuer = rtrim( (string)$issuer, '/' );
        $authorization = self::setting( $restINI, 'AuthorizationEndpoint' );
        $apiPrefix = '/' . trim( (string)$apiPrefix, '/' );
        if ( $apiPrefix === '/' )
            $apiPrefix = '';

        $grantTypes = array( 'authorization_code', 'refresh_token' );
        if ( $passwordGrantClients )
            $grantTypes[] = 'password';

        $challengeMethods = array( expOAuthPkce::METHOD_S256 );
        if ( expOAuthPkce::plainAllowed( $restINI ) )
            $challengeMethods[] = expOAuthPkce::METHOD_PLAIN;

        $responseTypes = array( 'code' );
        if ( self::implicitAllowed( $restINI ) )
            $responseTypes[] = 'token';

        return array(
            'issuer' => $issuer,
            'authorization_endpoint' => $authorization !== '' ? $authorization : $issuer . '/oauth/authorize',
            'token_endpoint' => $issuer . $apiPrefix . '/auth/v1/oauth/token',
            'response_types_supported' => $responseTypes,
            'response_modes_supported' => array( 'query' ),
            'grant_types_supported' => $grantTypes,
            'token_endpoint_auth_methods_supported' => array( 'client_secret_post', 'none' ),
            'code_challenge_methods_supported' => $challengeMethods,
            'authorization_response_iss_parameter_supported' => false,
            // Exponential's own: what an application needs to know besides RFC 8414
            'exp_pkce_required_for_public_clients' => expOAuthPkce::isRequiredFor( (object)array( 'client_secret' => '' ), $restINI ),
            'exp_refresh_token_rotation' => true,
            'exp_refresh_token_reuse_detection' => expOAuthRefreshRotation::mode( $restINI ),
            'exp_loopback_redirect_any_port' => true,
            'exp_token_scopes' => false,
        );
    }

    /**
     * Whether response_type=token (the implicit grant) is still offered: rest.ini [OAuthSettings] ImplicitGrant,
     * enabled by default as before 6.0.15. It is never offered to a public client while RequirePkceForPublicClients
     * is enabled (the token would bypass PKCE); see expOAuthClientPolicy::responseTypeAllowed().
     *
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function implicitAllowed( $restINI )
    {
        return strtolower( self::setting( $restINI, 'ImplicitGrant' ) ) !== 'disabled';
    }

    /** @return string a trimmed string setting of [OAuthSettings], '' when it is not set */
    protected static function setting( $restINI, $name )
    {
        if ( !is_object( $restINI ) || !$restINI->hasVariable( 'OAuthSettings', $name ) )
            return '';
        return trim( (string)$restINI->variable( 'OAuthSettings', $name ) );
    }
}
