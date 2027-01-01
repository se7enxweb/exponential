<?php
/**
 * The pages with keywords on a real database server: MySQL/MariaDB and PostgreSQL in the database job (tests/runtests.php
 * --dsn ... --db-per-test), or a throwaway MySQL database of ezpThrowawayDatabase. The checks KP-1 to KP-5 of
 * eZKeywordPagesEngineChecks.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

require_once __DIR__ . '/eZKeywordPagesEngineChecks.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZKeywordPagesDatabaseTest extends ezpDatabaseTestCase
{
    use eZKeywordPagesEngineChecks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runnerBegin( eZDB::instance() );
        $this->fillKeywords();
        $this->beAdministrator();
    }

    protected function tearDown(): void
    {
        $this->beWhoItWas();
        $this->runnerEnd();
        parent::tearDown();
    }
}
