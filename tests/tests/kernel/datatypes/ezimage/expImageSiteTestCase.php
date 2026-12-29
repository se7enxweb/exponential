<?php
/**
 * Base of the image tests that publish, trash and restore content of the shipped "image" class.
 *
 * With tests/runtests.php --dsn=... --db-per-test (the "Database tests" jobs) every test gets the kernel's schema and
 * clean data on the MySQL or PostgreSQL server of the DSN. Without it the tests run on the content of an installed
 * site, with the kernel started once (the admin siteaccess), and are skipped where there is none or where the test run
 * may not open its database (expTestRunDatabase).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

abstract class expImageSiteTestCase extends ezpDatabaseTestCase
{
    /** @var string|false|null null: the kernel is not started yet, false: started, string: why it could not be */
    private static $bootError = null;

    /** @var array|null the module paths before a test with a database of its own */
    private static $modulePaths = null;

    public static function setUpBeforeClass(): void
    {
        if ( ezpTestRunner::dbPerTest() )
        {
            parent::setUpBeforeClass();
            return;
        }
        if ( self::$bootError !== null )
            return;
        try
        {
            $root = dirname( __DIR__, 5 );
            chdir( $root );
            if ( !class_exists( 'eZScript' ) )
                require_once $root . '/autoload.php';
            $script = eZScript::instance( array( 'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
            $script->startup();
            $script->setUseSiteAccess( 'admin' );
            $script->initialize();
            eZExecution::setCleanExit();
            ezpLiveInstallation::installedSiteDatabase();
            self::$bootError = false;
        }
        catch ( Throwable $e )
        {
            self::$bootError = $e->getMessage();
        }
    }

    protected function setUp(): void
    {
        if ( ezpTestRunner::dbPerTest() )
        {
            parent::setUp();
            // another database than the test before had: nothing of its content, classes and languages is kept
            eZContentObject::clearCache();
            eZContentLanguage::expireCache();
            // the operations of kernel/content, which a siteaccess would name
            self::$modulePaths = eZModule::globalPathList();
            eZModule::setGlobalPathList( array( 'kernel' ) );
        }
        else
        {
            // not ezpDatabaseTestCase: that one makes a throwaway database
            ezpTestCase::setUp();
            if ( self::$bootError )
                $this->markTestSkipped( 'Kernel not available: ' . self::$bootError );
        }
        if ( !eZContentClass::fetchByIdentifier( 'image' ) )
        {
            // the clean data has it: a job with a database per test runs these tests or fails, it never leaves them out
            if ( ezpTestRunner::dbPerTest() )
                $this->fail( 'No "image" class in the clean data' );
            $this->markTestSkipped( 'No "image" class in this database' );
        }
        $admin = eZUser::fetchByName( 'admin' );
        if ( $admin instanceof eZUser )
            eZUser::setCurrentlyLoggedInUser( $admin, $admin->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
    }

    protected function tearDown(): void
    {
        if ( ezpTestRunner::dbPerTest() )
        {
            eZModule::setGlobalPathList( (array)self::$modulePaths );
            parent::tearDown();
        }
        else
            ezpTestCase::tearDown();
    }
}
