<?php
/**
 * TimescaleDB (the container timescale/timescaledb) live (EXP_TEST_PGWIRE_TIMESCALEDB_HOST ...): the checks of expPostgreSQLWireLiveTestCase. version() says
 * PostgreSQL; the profile's extension (timescaledb) tells the database (testKnowsItself).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expPostgreSQLWireLiveTestCase.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('pgwire-live')]
class expTimescaleDBLiveTest extends expPostgreSQLWireLiveTestCase
{
    const PROFILE = 'timescaledb';
    const DRIVER = 'expTimescaleDB';
}
