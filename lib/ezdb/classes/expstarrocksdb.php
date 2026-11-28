<?php
/**
 * File containing the expStarRocksDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The driver of StarRocks 3.x, for data tables (an analytical database, not a site database).
 * DatabaseImplementation=starrocks. What differs from MySQL is the profile expMySQLWireProfile::STARROCKS; the driver is
 * expMySQLWireDB with it (doc/eng-us/features/6.0/mysql-wire-databases.md).
 */
class expStarRocksDB extends expMySQLWireDB
{
    const PROFILE = expMySQLWireProfile::STARROCKS;
}
