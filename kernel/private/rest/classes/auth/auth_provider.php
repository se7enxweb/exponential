<?php
/**
 * File containing ezpRestAuthProvider class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */
class ezpRestAuthProvider implements ezpRestProviderInterface
{
    /**
     * @see ezpRestProviderInterface::getRoutes()
     */
    public function getRoutes()
    {
        // basicAuth and oauthLogin are reached by internal redirects that keep the method of the refused request:
        // they answer every method, so a refused POST or DELETE gets its 401 or 403 and not a 405
        $routes = array(
            'basicAuth'    => new ezpMvcRailsRoute( '/http-basic-auth', 'ezpRestAuthController', ezpMvcRailsRoute::anyMethod( 'basicAuth' ) ),
            'oauthLogin'   => new ezpMvcRailsRoute( '/oauth/login', 'ezpRestAuthController', ezpMvcRailsRoute::anyMethod( 'oauthRequired' ) ),
            'oauthToken'   => new ezpMvcRailsRoute( '/oauth/token', 'ezpRestOauthTokenController', array( 'http-post' => 'handleRequest' )),
            // OAuth 2.0 Authorization Server Metadata (RFC 8414); /.well-known/oauth-authorization-server is routed here
            'oauthMetadata' => new ezpMvcRailsRoute( '/oauth/metadata', 'expOAuthMetadataController', array( 'http-get' => 'metadata' ) ),
            // OpenID Connect: discovery (/.well-known/openid-configuration is routed here), the signing keys, the
            // claims of the user of an access token, and token revocation (RFC 7009)
            'oidcConfiguration' => new ezpMvcRailsRoute( '/oauth/openid-configuration', 'expOAuthMetadataController', array( 'http-get' => 'openidConfiguration' ) ),
            'oidcJwks' => new ezpMvcRailsRoute( '/oauth/jwks', 'expOAuthMetadataController', array( 'http-get' => 'jwks' ) ),
            'oidcUserInfo' => new ezpMvcRailsRoute( '/oauth/userinfo', 'expOAuthUserInfoController', array( 'http-get' => 'userInfo', 'http-post' => 'userInfo' ) ),
            'oauthRevoke' => new ezpMvcRailsRoute( '/oauth/revoke', 'ezpRestOauthTokenController', array( 'http-post' => 'revoke' ) ),
        );
        return $routes;
    }

	/**
     * Returns associated with provider view controller
     *
     * @return ezpRestViewController
     */
    public function getViewController()
    {
        return new ezpRestApiViewController();
    }
}
?>
