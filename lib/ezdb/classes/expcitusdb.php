<?php
/**
 * File containing the expCitusDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The Citus driver (and Azure Cosmos DB for PostgreSQL, which is Citus): DatabaseImplementation=citus (also citusdata, cosmosdbpostgresql) in site.ini.
 * What differs from PostgreSQL is the profile 'citus' (expPostgreSQLWireProfile); the driver is expPostgreSQLWireDB.
 *
 * @since 6.0.15
 */
class expCitusDB extends expPostgreSQLWireDB
{
    const PROFILE = 'citus';
}
