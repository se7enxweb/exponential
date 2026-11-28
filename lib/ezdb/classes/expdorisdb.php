<?php
/**
 * File containing the expDorisDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The driver of Apache Doris 2.x, for data tables (an analytical database, not a site database).
 * DatabaseImplementation=doris. What differs from MySQL is the profile expMySQLWireProfile::DORIS; the driver is
 * expMySQLWireDB with it (doc/eng-us/features/6.0/mysql-wire-databases.md).
 */
class expDorisDB extends expMySQLWireDB
{
    const PROFILE = expMySQLWireProfile::DORIS;
}
