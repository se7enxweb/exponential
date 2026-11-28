<?php
/**
 * @description Import the document and edge collections of a ArangoDB database into the site's database or a data table connection
 * @alias exp:arangodb:import
 *
 * File containing the exp:arangodb:import command (bin/php/exparangodbimport.php); guide:
 * doc/eng-us/features/6.0/graph-databases.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Exparangodbimport extends Expgraphimportbase
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-arangodb-import/1';

    const ENGINE = 'arangodb';
    const PRODUCT = 'ArangoDB';
    const DRIVER = 'expArangoDBDB';
    const UNITS = 'document and edge collections';

    protected function createStore( \expGraphHttp $http, array $settings )
    {
        return new \expArangoDBStore( $http, $settings );
    }
}

}
?>
