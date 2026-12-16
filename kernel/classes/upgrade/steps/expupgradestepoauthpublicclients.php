<?php
/**
 * File containing the expUpgradeStepOAuthPublicClients class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * OAuth for public and native applications: ezprest_clients.redirect_uris (several redirect URIs per client),
 * ezprest_authcode.redirect_uri (a code is redeemed only with the redirect_uri it was issued for) and the table
 * ezprest_token_rotated (refresh token reuse detection). Until they exist the OAuth server issues no code and a client
 * cannot be stored. Every engine: MySQL/MariaDB, PostgreSQL, SQLite and Oracle get the columns and the table from
 * share/db_schema.dba, MongoDB the collection.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepOAuthPublicClients extends expUpgradeSchemaStep
{
    public function id()
    {
        return '6.0.15-oauth-public-clients';
    }

    public function description()
    {
        return 'OAuth for apps: ezprest_clients.redirect_uris, ezprest_authcode.redirect_uri and the table ezprest_token_rotated';
    }

    public function after()
    {
        return array( '6.0.15-oauth-pkce-columns' );
    }

    public function tables()
    {
        return array( 'ezprest_token_rotated' );
    }

    public function fields()
    {
        return array( 'ezprest_clients' => array( 'redirect_uris' ),
                      'ezprest_authcode' => array( 'redirect_uri' ) );
    }
}
