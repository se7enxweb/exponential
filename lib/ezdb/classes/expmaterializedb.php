<?php
/**
 * File containing the expMaterializeDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The Materialize driver, for data-table connections: DatabaseImplementation=materialize (also materialized, mz) in site.ini.
 * What differs from PostgreSQL is the profile 'materialize' (expPostgreSQLWireProfile); the driver is expPostgreSQLWireDB.
 *
 * @since 6.0.15
 */
class expMaterializeDB extends expPostgreSQLWireDB
{
    const PROFILE = 'materialize';
}
