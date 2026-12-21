<?php
/**
 * File containing the expOAuthMetadataController class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * Serves the OAuth 2.0 Authorization Server Metadata (RFC 8414) at /.well-known/oauth-authorization-server and at
 * {ApiPrefix}/auth/v1/oauth/metadata. Needs no authentication (rest.ini [RouteSettings] SkipFilter[]).
 *
 * @see expOAuthServerMetadata
 * @since 6.0.15
 */
class expOAuthMetadataController extends ezcMvcController
{
    /**
     * OpenID Connect Discovery 1.0: the same document at /.well-known/openid-configuration and
     * {ApiPrefix}/auth/v1/oauth/openid-configuration, while OpenID Connect is enabled.
     *
     * @return ezcMvcResult
     */
    public function doOpenidConfiguration()
    {
        if ( !expOpenIDConnect::enabled( eZINI::instance( 'rest.ini' ) ) )
            throw new ezpContentNotFoundException( 'OpenID Connect is not enabled (rest.ini [OpenIDConnectSettings] OpenIDConnect)' );
        return $this->doMetadata();
    }

    /**
     * The JWKS document (RFC 7517) with the public keys of the ID tokens: the active keys and those retired less than
     * [OpenIDConnectSettings] KeyGracePeriod ago (expOAuthSigningKeys). The first key is made here when there is none,
     * so a client can fetch the keys before the first sign-in.
     *
     * @return ezcMvcResult
     */
    public function doJwks()
    {
        $restINI = eZINI::instance( 'rest.ini' );
        if ( !expOpenIDConnect::enabled( $restINI ) )
            throw new ezpContentNotFoundException( 'OpenID Connect is not enabled (rest.ini [OpenIDConnectSettings] OpenIDConnect)' );
        $result = new ezcMvcResult();
        try
        {
            $keys = expOAuthSigningKeys::instance( $restINI );
            $keys->signingKey( expOpenIDConnect::signingAlgorithm( $restINI ) );
            $jwks = $keys->jwks();
            $result->variables = $jwks;
            // a key set changes only on rotation: clients may keep it for an hour
            $result->status = new expOAuthJsonResponse( 200, $jwks, array( 'Cache-Control' => 'public, max-age=3600' ) );
        }
        catch ( RuntimeException $e )
        {
            eZDebug::writeError( 'OpenID Connect JWKS: ' . $e->getMessage(), __METHOD__ );
            $result->status = new expOAuthJsonResponse( 500, array( 'error' => 'server_error' ) );
        }
        return $result;
    }

    public function doMetadata()
    {
        $restINI = eZINI::instance( 'rest.ini' );
        if ( !expOAuthServerMetadata::enabled( $restINI ) )
            throw new ezpContentNotFoundException( 'The OAuth server metadata is not published (rest.ini [OAuthSettings] ServerMetadata)' );

        $issuer = expOAuthServerMetadata::issuer( $restINI, eZINI::instance( 'site.ini' ) );
        if ( $issuer === null )
        {
            eZDebug::writeError( 'The OAuth server metadata is not served: set rest.ini [OAuthSettings] Issuer or site.ini [SiteSettings] SiteURL', __METHOD__ );
            throw new ezpContentNotFoundException( 'The OAuth server metadata has no issuer (rest.ini [OAuthSettings] Issuer, site.ini [SiteSettings] SiteURL)' );
        }
        $document = expOAuthServerMetadata::document( $restINI, $issuer,
                                                      (string)$restINI->variable( 'System', 'ApiPrefix' ),
                                                      expOAuthPasswordGrant::clients() );

        $result = new ezcMvcResult();
        foreach ( $document as $name => $value )
            $result->variables[$name] = $value;
        return $result;
    }
}
