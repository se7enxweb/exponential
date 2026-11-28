<?php
/**
 * @description Import the node labels and relationship types of a Neo4j database into the site's database or a data table connection
 * @alias exp:neo4j:import
 *
 * File containing the exp:neo4j:import command (bin/php/expneo4jimport.php); guide:
 * doc/eng-us/features/6.0/graph-databases.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expneo4jimport extends Expgraphimportbase
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-neo4j-import/1';

    const ENGINE = 'neo4j';
    const PRODUCT = 'Neo4j';
    const DRIVER = 'expNeo4jDB';
    const UNITS = 'node labels and relationship types';

    protected function createStore( \expGraphHttp $http, array $settings )
    {
        return new \expNeo4jStore( $http, $settings );
    }
}

}
?>
