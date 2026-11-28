<?php
/**
 * File containing the expDoltDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The driver of Dolt, the MySQL-compatible database with Git versioning of the data.
 * DatabaseImplementation=dolt. What differs from MySQL is the profile expMySQLWireProfile::DOLT; the driver is
 * expMySQLWireDB with it (doc/eng-us/features/6.0/mysql-wire-databases.md).
 */
class expDoltDB extends expMySQLWireDB
{
    const PROFILE = expMySQLWireProfile::DOLT;
}
