<?php
/**
 * @description Import the keys of a Valkey database (hashes, JSON strings and documents) into the site's database or a data table connection
 * @alias exp:valkey:import
 *
 * File containing the exp:valkey:import command (bin/php/expvalkeyimport.php): exp:redis:import for Valkey; guide:
 * doc/eng-us/features/6.0/key-value-imports.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expvalkeyimport extends Expredisimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-valkey-import/1';

    const PRODUCT = 'valkey';
}

}
?>
