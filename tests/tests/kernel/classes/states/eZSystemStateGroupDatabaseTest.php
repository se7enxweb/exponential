<?php
/**
 * The state groups of the system on a real database server: MySQL/MariaDB and PostgreSQL in the database job (tests/runtests.php
 * --dsn ... --db-per-test), or a throwaway MySQL database of ezpThrowawayDatabase. The checks SG-1 to SG-10 of
 * eZSystemStateGroupEngineChecks.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

require_once __DIR__ . '/eZSystemStateGroupEngineChecks.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZSystemStateGroupDatabaseTest extends ezpDatabaseTestCase
{
    use eZSystemStateGroupEngineChecks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runnerBegin( eZDB::instance() );
        $this->fillGroups();
    }

    protected function tearDown(): void
    {
        $this->forget();
        $this->runnerEnd();
        parent::tearDown();
    }
}
