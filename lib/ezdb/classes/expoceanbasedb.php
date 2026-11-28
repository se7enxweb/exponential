<?php
/**
 * File containing the expOceanBaseDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The driver of OceanBase Community Edition 4.x in MySQL mode.
 * DatabaseImplementation=oceanbase. What differs from MySQL is the profile expMySQLWireProfile::OCEANBASE; the driver is
 * expMySQLWireDB with it (doc/eng-us/features/6.0/mysql-wire-databases.md).
 */
class expOceanBaseDB extends expMySQLWireDB
{
    const PROFILE = expMySQLWireProfile::OCEANBASE;
}
