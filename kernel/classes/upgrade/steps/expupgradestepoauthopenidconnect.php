<?php
/**
 * File containing the expUpgradeStepOAuthOpenIDConnect class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * OpenID Connect for the OAuth authorization server: ezprest_authcode.oidc_nonce and oidc_auth_time, and
 * ezprest_token.oidc_auth_time. Until they exist no authorization code and no token can be stored. Not applicable where
 * the REST tables are not installed.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepOAuthOpenIDConnect extends expUpgradeSchemaStep
{
    public function id()
    {
        return '6.0.15-oauth-openid-connect';
    }

    public function description()
    {
        return 'OpenID Connect for the OAuth authorization server: ezprest_authcode.oidc_nonce and oidc_auth_time, ezprest_token.oidc_auth_time';
    }

    public function after()
    {
        return array( '6.0.15-oauth-public-clients' );
    }

    public function fields()
    {
        return array( 'ezprest_authcode' => array( 'oidc_auth_time', 'oidc_nonce' ),
                      'ezprest_token' => array( 'oidc_auth_time' ) );
    }
}
