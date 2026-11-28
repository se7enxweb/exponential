<?php
/**
 * File containing the expQuestDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The QuestDB driver, for data-table connections: DatabaseImplementation=questdb (also quest) in site.ini.
 * What differs from PostgreSQL is the profile 'questdb' (expPostgreSQLWireProfile); the driver is expPostgreSQLWireDB.
 *
 * @since 6.0.15
 */
class expQuestDB extends expPostgreSQLWireDB
{
    const PROFILE = 'questdb';
}
