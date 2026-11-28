<?php
/**
 * File containing the expD1DB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The Cloudflare D1 driver: DatabaseImplementation=d1 in site.ini, a site's database in Cloudflare D1, reached over
 * Cloudflare's REST API with PHP's curl extension (or allow_url_fopen).
 *
 * <code>
 * [DatabaseSettings]
 * DatabaseImplementation=d1
 * Server=<account id>      the Cloudflare account's id
 * Database=<database id>   the D1 database's id (a UUID, wrangler d1 list)
 * Password=<API token>     a token with D1 edit permission ([LibSQLSettings] AuthToken, or CLOUDFLARE_API_TOKEN)
 * </code>
 *
 * The SQL is SQLite's: the libSQL driver's code (expLibSQLDB) over D1's transport (expD1Connection). D1 has no
 * interactive transactions (every statement commits on its own, a ROLLBACK undoes nothing), and every statement is a
 * request to Cloudflare's API, which is rate-limited per account: a data table connection or a small site, not a busy
 * one. See the D1 driver documentation.
 *
 * @since 6.0.15
 */
class expD1DB extends expLibSQLDB
{
    const PROFILE = 'd1';


    protected function openConnection()
    {
        $this->Url = expD1Connection::databaseUrl( $this->Server, $this->DB );
        return parent::openConnection();
    }

    protected function newConnection( $url, $token, $timeout )
    {
        if ( $this->GivenConnection !== null )
            return $this->GivenConnection;
        return new expD1Connection( expD1Connection::databaseUrl( $this->Server, $this->DB ), $token, $timeout );
    }

    function availableDatabases()
    {
        return array( $this->DB );
    }
}
