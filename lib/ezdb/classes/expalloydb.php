<?php
/**
 * File containing the expAlloyDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The AlloyDB driver (AlloyDB Omni, AlloyDB on Google Cloud): DatabaseImplementation=alloydb (also alloydbomni, alloy) in site.ini.
 * What differs from PostgreSQL is the profile 'alloydb' (expPostgreSQLWireProfile); the driver is expPostgreSQLWireDB.
 *
 * @since 6.0.15
 */
class expAlloyDB extends expPostgreSQLWireDB
{
    const PROFILE = 'alloydb';
}
