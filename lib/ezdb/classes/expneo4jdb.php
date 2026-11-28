<?php
/**
 * File containing the expNeo4jDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The Neo4j driver (DatabaseImplementation=neo4j, a data table connection's engine neo4j): Neo4j through its HTTP API (Cypher). Database is the Neo4j database (Community: neo4j).
 * Settings in [Neo4jSettings]; see expGraphDB for how the SQL is answered.
 *
 * @since 6.0.15
 * @package lib
 */
class expNeo4jDB extends expGraphDB
{
    const ENGINE = 'neo4j';
    const SETTINGS_GROUP = 'Neo4jSettings';
    const DEFAULT_PORT = 7474;
    const DEFAULT_TLS_PORT = 7473;

    protected static function createStore( expGraphHttp $http, array $settings )
    {
        return new expNeo4jStore( $http, $settings );
    }
}
?>
