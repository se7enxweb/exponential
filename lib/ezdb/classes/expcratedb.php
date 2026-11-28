<?php
/**
 * File containing the expCrateDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The CrateDB driver, for data-table connections: DatabaseImplementation=cratedb (also crate) in site.ini.
 * What differs from PostgreSQL is the profile 'cratedb' (expPostgreSQLWireProfile); the driver is expPostgreSQLWireDB.
 *
 * @since 6.0.15
 */
class expCrateDB extends expPostgreSQLWireDB
{
    const PROFILE = 'cratedb';
}
