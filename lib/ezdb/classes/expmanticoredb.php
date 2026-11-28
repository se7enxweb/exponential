<?php
/**
 * File containing the expManticoreDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The driver of Manticore Search 6.x and later, for data tables and search (not a site database).
 * DatabaseImplementation=manticore. What differs from MySQL is the profile expMySQLWireProfile::MANTICORE; the driver is
 * expMySQLWireDB with it (doc/eng-us/features/6.0/mysql-wire-databases.md).
 */
class expManticoreDB extends expMySQLWireDB
{
    const PROFILE = expMySQLWireProfile::MANTICORE;
}
