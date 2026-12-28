<?php
/**
 * What a relation list removes together with its items (RL-1 to RL-5 of expRelationListRemovalChecks), on the
 * database server of the database job (tests/runtests.php --dsn ... --db-per-test) or on a throwaway MySQL database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

require_once __DIR__ . '/expRelationListRemovalChecks.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class expRelationListRemovalDatabaseTest extends ezpDatabaseTestCase
{
    use expRelationListRemovalChecks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runnerBegin( eZDB::instance() );
        $this->relationBegin();
    }

    protected function tearDown(): void
    {
        $this->relationEnd();
        parent::tearDown();
    }

    /** RL-1 */
    public function testPublishedContentStays()
    {
        $this->checkPublishedContentStays();
    }

    /** RL-2 */
    public function testTrashedContentIsRestored()
    {
        $this->checkTrashedContentIsRestored();
    }

    /** RL-3 */
    public function testUnfinishedDraftGoes()
    {
        $this->checkUnfinishedDraftGoes();
    }

    /** RL-4 */
    public function testSharedDraftStays()
    {
        $this->checkSharedDraftStays();
    }

    /** RL-5 */
    public function testModifiedItemWithoutVersion()
    {
        $this->checkModifiedItemWithoutVersion();
    }
}
