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
 * installation; the well-known address is routed by rest.ini [WellKnownSettings] Map[] (expRestWellKnown). rest.ini [OAuthSettings]:
 * - ServerMetadata: enabled (the default) or disabled (both addresses answer 404).
 * - Issuer: the issuer identifier; empty (the default) means site.ini [SiteSettings] SiteURL with https:// (never the
 *   Host header of the request). Without either the document is not served (404, and a line in the error log).
 * - AuthorizationEndpoint: empty (the default) means {issuer}/oauth/authorize; set it when the sign-in runs on another
 *   siteaccess, such as https://www.example.com/en/oauth/authorize.
 *
 * Everything in the document comes from the settings: grant types (password only with PasswordGrantClients[]), PKCE
 * methods (plain only with AllowPlainPkce) and response types (token only while public clients may use it). There is
 * With OpenID Connect (rest.ini [OpenIDConnectSettings] OpenIDConnect, enabled by default) the document also has the
 * fields of OpenID Connect Discovery 1.0 (expOpenIDConnect::discovery()): the userinfo, JWKS, end-session and revocation
 * end points, scopes_supported (openid, profile, email) and the ID token's algorithm; the same document is then
 * served at /.well-known/openid-configuration. The scopes decide what the ID token and userinfo carry; an OAuth token
 * still acts with the rights of its user in the REST API (a personal API key can be narrowed, see [ApiKeySettings]).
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
     * The issuer: rest.ini [OAuthSettings] Issuer, or else the site's own address, site.ini [SiteSettings] SiteURL
     * (https:// in front unless it names a scheme). Never the Host header of the request: a request naming another
     * host would get endpoints on that host in the document. null when neither is set; the document is then not served.
     *
     * @param eZINI|object|null $restINI
     * @param eZINI|object|null $siteINI site.ini
     * @return string|null
     */
    public static function issuer( $restINI, $siteINI )
    {
        $issuer = self::setting( $restINI, 'Issuer' );
        if ( $issuer === '' && is_object( $siteINI ) && $siteINI->hasVariable( 'SiteSettings', 'SiteURL' ) )
        {
            $siteUrl = trim( (string)$siteINI->variable( 'SiteSettings', 'SiteURL' ) );
            if ( $siteUrl !== '' )
                $issuer = preg_match( '#^https?://#i', $siteUrl ) ? $siteUrl : 'https://' . $siteUrl;
        }
        return $issuer !== '' ? rtrim( $issuer, '/' ) : null;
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

        // only the authorization code: the implicit grant (response_type=token, ImplicitGrant) is kept for clients
        // written before, but not offered to new ones (RFC 9700, section 2.1.2)
        $responseTypes = array( 'code' );

        $document = array(
            'issuer' => $issuer,
            'authorization_endpoint' => $authorization !== '' ? $authorization : $issuer . '/oauth/authorize',
            'token_endpoint' => $issuer . $apiPrefix . '/auth/v1/oauth/token',
            'response_types_supported' => $responseTypes,
            'response_modes_supported' => array( 'query' ),
            'grant_types_supported' => $grantTypes,
            'token_endpoint_auth_methods_supported' => array( 'client_secret_basic', 'client_secret_post', 'none' ),
            'code_challenge_methods_supported' => $challengeMethods,
            'authorization_response_iss_parameter_supported' => false,
            // Exponential's own: what an application needs to know besides RFC 8414
            'exp_pkce_required_for_public_clients' => expOAuthPkce::isRequiredFor( (object)array( 'client_secret' => '' ), $restINI ),
            'exp_refresh_token_rotation' => true,
            'exp_refresh_token_reuse_detection' => expOAuthRefreshRotation::mode( $restINI ),
            'exp_loopback_redirect_any_port' => true,
            'exp_token_scopes' => false,
        );
        if ( expOpenIDConnect::enabled( $restINI ) )
        {
            $document = array_merge( $document, expOpenIDConnect::discovery( $restINI, $issuer, $apiPrefix ) );
            // the scopes of a grant are stored and decide the ID token and userinfo claims, not the REST API rights
            $document['exp_token_scopes'] = true;
        }
        return $document;
    }

    /**
     * Whether response_type=token (the implicit grant) is offered: rest.ini [OAuthSettings] ImplicitGrant=enabled. Off
     * by default since 6.0.15 (RFC 9700, section 2.1.2); a site that still has clients using it switches it back on.
     * It is never offered to a public client while RequirePkceForPublicClients is enabled (the token would bypass
     * PKCE); see expOAuthClientPolicy::responseTypeAllowed().
     *
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function implicitAllowed( $restINI )
    {
        return strtolower( self::setting( $restINI, 'ImplicitGrant' ) ) === 'enabled';
    }

    /** @return string a trimmed string setting of [OAuthSettings], '' when it is not set */
    protected static function setting( $restINI, $name )
    {
        if ( !is_object( $restINI ) || !$restINI->hasVariable( 'OAuthSettings', $name ) )
            return '';
        return trim( (string)$restINI->variable( 'OAuthSettings', $name ) );
    }
}
