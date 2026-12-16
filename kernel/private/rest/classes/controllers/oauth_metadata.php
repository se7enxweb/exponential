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
    public function doMetadata()
    {
        $restINI = eZINI::instance( 'rest.ini' );
        if ( !expOAuthServerMetadata::enabled( $restINI ) )
            throw new ezpContentNotFoundException( 'The OAuth server metadata is not published (rest.ini [OAuthSettings] ServerMetadata)' );

        $hostUri = $this->request instanceof ezpRestRequest ? $this->request->getHostURI() : '';
        $issuer = expOAuthServerMetadata::issuer( $restINI, $hostUri );
        $document = expOAuthServerMetadata::document( $restINI, $issuer,
                                                      (string)$restINI->variable( 'System', 'ApiPrefix' ),
                                                      expOAuthPasswordGrant::clients() );

        $result = new ezcMvcResult();
        foreach ( $document as $name => $value )
            $result->variables[$name] = $value;
        return $result;
    }
}
