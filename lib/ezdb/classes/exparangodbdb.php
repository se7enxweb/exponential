<?php
/**
 * File containing the expArangoDBDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The ArangoDB driver (DatabaseImplementation=arangodb, a data table connection's engine arangodb): ArangoDB through its HTTP API (AQL). Database is the ArangoDB database; a table is a collection.
 * Settings in [ArangoDBSettings]; see expGraphDB for how the SQL is answered.
 *
 * @since 6.0.15
 * @package lib
 */
class expArangoDBDB extends expGraphDB
{
    const ENGINE = 'arangodb';
    const SETTINGS_GROUP = 'ArangoDBSettings';
    const DEFAULT_PORT = 8529;
    const DEFAULT_TLS_PORT = 8529;

    protected static function createStore( expGraphHttp $http, array $settings )
    {
        return new expArangoDBStore( $http, $settings );
    }
}
?>
