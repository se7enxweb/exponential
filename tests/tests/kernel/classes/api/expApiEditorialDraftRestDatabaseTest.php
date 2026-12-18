<?php
/**
 * The REST operations that write into a draft (editorial.drafts.update, If-Match, editorial.drafts.publish with
 * expectedVersion) on the database of the run: MySQL and PostgreSQL in CI (tests/runtests.php --dsn ...). The cases are
 * expApiEditorialDraftRestCases; expApiEditorialDraftRestSqliteTest runs them on SQLite.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expApiEditorialDraftRestCases.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class expApiEditorialDraftRestDatabaseTest extends ezpDatabaseTestCase
{
    use expApiEditorialDraftRestCases;

    protected $backupGlobals = false;

    /** @var eZUser|null */
    private $previousUser;

    /** @var array|null */
    private $savedModules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->noteSession();
        $this->previousUser = eZUser::currentUser();
        // content/publish is read from the kernel's modules
        $this->savedModules = eZModule::globalPathList();
        if ( !$this->savedModules )
            eZModule::setGlobalPathList( array( 'kernel' ) );
        eZContentObject::clearCache();
    }

    protected function tearDown(): void
    {
        if ( $this->previousUser instanceof eZUser )
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        eZModule::setGlobalPathList( $this->savedModules );
        $this->leaveSession();
        expApiOperationCatalogue::reset();
        eZContentObject::clearCache();
        parent::tearDown();
    }

    protected function database()
    {
        return eZDB::instance();
    }
}

?>
