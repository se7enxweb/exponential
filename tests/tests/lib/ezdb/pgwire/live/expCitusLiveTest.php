<?php
/**
 * Citus (the container citusdata/citus; Azure Cosmos DB for PostgreSQL is Citus) live (EXP_TEST_PGWIRE_CITUS_HOST ...): the checks of expPostgreSQLWireLiveTestCase. version() says
 * PostgreSQL; the profile's extension (citus) tells the database (testKnowsItself).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expPostgreSQLWireLiveTestCase.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('pgwire-live')]
class expCitusLiveTest extends expPostgreSQLWireLiveTestCase
{
    const PROFILE = 'citus';
    const DRIVER = 'expCitusDB';
}
