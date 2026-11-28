<?php
/**
 * File containing the expPerconaDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The driver of Percona Server for MySQL 8.0 and 8.4; MySQL itself for the kernel.
 * DatabaseImplementation=percona. What differs from MySQL is the profile expMySQLWireProfile::PERCONA; the driver is
 * expMySQLWireDB with it (doc/eng-us/features/6.0/mysql-wire-databases.md).
 */
class expPerconaDB extends expMySQLWireDB
{
    const PROFILE = expMySQLWireProfile::PERCONA;
}
