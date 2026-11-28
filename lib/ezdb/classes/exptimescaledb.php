<?php
/**
 * File containing the expTimescaleDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The TimescaleDB driver: DatabaseImplementation=timescaledb (also timescale, tigerdata) in site.ini.
 * What differs from PostgreSQL is the profile 'timescaledb' (expPostgreSQLWireProfile); the driver is expPostgreSQLWireDB.
 *
 * @since 6.0.15
 */
class expTimescaleDB extends expPostgreSQLWireDB
{
    const PROFILE = 'timescaledb';
}
