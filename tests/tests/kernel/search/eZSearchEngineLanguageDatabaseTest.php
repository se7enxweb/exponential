<?php
/**
 * The language of the words in the search index on a real database server: MySQL/MariaDB and PostgreSQL in the database
 * job (tests/runtests.php --dsn ... --db-per-test), or a throwaway MySQL database of ezpThrowawayDatabase. The checks
 * WL-1 to WL-3 of eZSearchEngineLanguageEngineChecks.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

require_once __DIR__ . '/eZSearchEngineLanguageEngineChecks.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZSearchEngineLanguageDatabaseTest extends ezpDatabaseTestCase
{
    use eZSearchEngineLanguageEngineChecks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runnerBegin( eZDB::instance() );
    }

    protected function tearDown(): void
    {
        $this->forgetColumn();
        $this->runnerEnd();
        parent::tearDown();
    }
}
