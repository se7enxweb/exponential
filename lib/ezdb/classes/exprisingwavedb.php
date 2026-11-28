<?php
/**
 * File containing the expRisingWaveDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The RisingWave driver, for data-table connections: DatabaseImplementation=risingwave (also rw) in site.ini.
 * What differs from PostgreSQL is the profile 'risingwave' (expPostgreSQLWireProfile); the driver is expPostgreSQLWireDB.
 *
 * @since 6.0.15
 */
class expRisingWaveDB extends expPostgreSQLWireDB
{
    const PROFILE = 'risingwave';
}
