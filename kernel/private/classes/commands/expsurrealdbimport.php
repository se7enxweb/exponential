<?php
/**
 * @description Import the tables and relation tables of a SurrealDB database into the site's database or a data table connection
 * @alias exp:surrealdb:import
 *
 * File containing the exp:surrealdb:import command (bin/php/expsurrealdbimport.php); guide:
 * doc/eng-us/features/6.0/graph-databases.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expsurrealdbimport extends Expgraphimportbase
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-surrealdb-import/1';

    const ENGINE = 'surrealdb';
    const PRODUCT = 'SurrealDB';
    const DRIVER = 'expSurrealDBDB';
    const UNITS = 'tables and relation tables';

    protected function createStore( \expGraphHttp $http, array $settings )
    {
        return new \expSurrealDBStore( $http, $settings );
    }

    protected function moreSourceOptions()
    {
        return array( 'namespace' => 'Without --source: the namespace (exp; [SurrealDBSettings] Namespace)' );
    }

    protected function engineSettings( array $options )
    {
        return !empty( $options['namespace'] ) ? array( 'Namespace' => (string)$options['namespace'] ) : array();
    }
}

}
?>
