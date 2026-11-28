<?php
/**
 * File containing the expPerconaXtraDBClusterDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The driver of Percona XtraDB Cluster 8.0 and 8.4 (Galera); with pxc_strict_mode=ENFORCING table
 * locks and GET_LOCK() are refused, so the driver takes none.
 * DatabaseImplementation=pxc. What differs from MySQL is the profile expMySQLWireProfile::PXC; the driver is
 * expMySQLWireDB with it (doc/eng-us/features/6.0/mysql-wire-databases.md).
 */
class expPerconaXtraDBClusterDB extends expMySQLWireDB
{
    const PROFILE = expMySQLWireProfile::PXC;
}
