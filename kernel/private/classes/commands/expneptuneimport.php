<?php
/**
 * @description Import the node labels and relationship types of a Amazon Neptune database into the site's database or a data table connection
 * @alias exp:neptune:import
 *
 * File containing the exp:neptune:import command (bin/php/expneptuneimport.php); guide:
 * doc/eng-us/features/6.0/graph-databases.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expneptuneimport extends Expgraphimportbase
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-neptune-import/1';

    const ENGINE = 'neptune';
    const PRODUCT = 'Amazon Neptune';
    const DRIVER = 'expNeptuneDB';
    const UNITS = 'node labels and relationship types';

    protected function createStore( \expGraphHttp $http, array $settings )
    {
        return new \expNeptuneStore( $http, $settings );
    }
}

}
?>
