<?php
/**
 * File containing the expSurrealDBDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The SurrealDB driver (DatabaseImplementation=surrealdb, a data table connection's engine surrealdb): SurrealDB through its HTTP endpoint (SurrealQL). Database is the SurrealDB database, in the namespace of [SurrealDBSettings] Namespace (option namespace).
 * Settings in [SurrealDBSettings]; see expGraphDB for how the SQL is answered.
 *
 * @since 6.0.15
 * @package lib
 */
class expSurrealDBDB extends expGraphDB
{
    const ENGINE = 'surrealdb';
    const SETTINGS_GROUP = 'SurrealDBSettings';
    const DEFAULT_PORT = 8000;
    const DEFAULT_TLS_PORT = 8000;

    protected static function createStore( expGraphHttp $http, array $settings )
    {
        return new expSurrealDBStore( $http, $settings );
    }

    protected static function defaultSettings()
    {
        // the namespace of the database
        return expCouchDBDB::DEFAULT_SETTINGS + array( 'Namespace' => 'exp' );
    }
}
?>
