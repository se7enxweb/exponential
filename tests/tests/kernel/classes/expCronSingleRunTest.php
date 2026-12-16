<?php
/**
 * Single runs of cronjob parts: the shared lock in exp_cron_lock (two instances, a holder that died, the cursor),
 * the time budget, the exit codes and the lock handler. The lock runs on SQLite through a small stand-in of eZDB.
 * No site database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCronTestSQLiteDB
{
    public $pdo;
    private $exceptions = false;

    public function __construct( PDO $pdo )
    {
        $this->pdo = $pdo;
    }

    public function databaseName()
    {
        return 'sqlite';
    }

    public function eZTableList()
    {
        $tables = array();
        foreach ( $this->pdo->query( "SELECT name FROM sqlite_master WHERE type = 'table'" ) as $row )
            $tables[$row['name']] = 1;
        return $tables;
    }

    public function setErrorHandling( $mode )
    {
        $this->exceptions = $mode === eZDB::ERROR_HANDLING_EXCEPTIONS;
    }

    public function escapeString( $s )
    {
        return str_replace( "'", "''", $s );
    }

    public function query( $sql )
    {
        try
        {
            return $this->pdo->exec( $sql ) !== false;
        }
        catch ( PDOException $e )
        {
            if ( $this->exceptions )
                throw new RuntimeException( $e->getMessage() );
            return false;
        }
    }

    public function arrayQuery( $sql )
    {
        return $this->pdo->query( $sql )->fetchAll( PDO::FETCH_ASSOC );
    }
}

class expCronSingleRunTest extends ezpTestCase
{
    private $db;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !extension_loaded( 'pdo_sqlite' ) )
            $this->markTestSkipped( 'pdo_sqlite is not loaded' );
        $this->db = new expCronTestSQLiteDB( new PDO( 'sqlite::memory:', null, null, array( PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION ) ) );
        expCronLockDB::resetTableCheck();
        eZRunCronjobs::startBudget( null );
        eZRunCronjobs::setLock( null );
    }

    protected function tearDown(): void
    {
        expCronLockDB::resetTableCheck();
        eZRunCronjobs::startBudget( null );
        eZRunCronjobs::setLock( null );
        ezpINIHelper::restoreINISettings();
        parent::tearDown();
    }

    public function testTwoInvocationsOverlap()
    {
        $a = new expCronLockDB( $this->db );
        $b = new expCronLockDB( $this->db );
        $this->assertTrue( $a->acquire( 'site:indexcontent', 600 ) );
        $this->assertFalse( $b->acquire( 'site:indexcontent', 600 ), 'already running' );
        $this->assertTrue( $b->acquire( 'site:frequent', 600 ), 'another part is free' );
        $a->release();
        $this->assertTrue( $b->acquire( 'site:indexcontent', 600 ), 'free after the release' );
    }

    public function testHolderDied()
    {
        $a = new expCronLockDB( $this->db );
        $this->assertTrue( $a->acquire( 'site:infrequent', 600 ) );
        $this->db->pdo->exec( 'UPDATE exp_cron_lock SET expires = ' . ( time() - 1 ) );
        $b = new expCronLockDB( $this->db );
        $this->assertTrue( $b->acquire( 'site:infrequent', 600 ), 'the lifetime ran out' );
        $this->assertFalse( $a->isHolder() );
    }

    public function testCursorSurvivesRuns()
    {
        $a = new expCronLockDB( $this->db );
        $a->acquire( 'site:workflow', 60 );
        $this->assertNull( $a->cursor() );
        eZRunCronjobs::setLock( $a );
        eZRunCronjobs::setCursor( '12345' );
        $a->release();
        $b = new expCronLockDB( $this->db );
        $b->acquire( 'site:workflow', 60 );
        eZRunCronjobs::setLock( $b );
        $this->assertSame( '12345', eZRunCronjobs::cursor() );
    }

    public function testBudget()
    {
        $this->assertNull( eZRunCronjobs::remainingTime() );
        $this->assertFalse( eZRunCronjobs::budgetExhausted( 1000 ), 'no budget: a crontab run goes to the end' );
        eZRunCronjobs::startBudget( 10 );
        $this->assertFalse( eZRunCronjobs::budgetExhausted( 5 ) );
        $this->assertTrue( eZRunCronjobs::budgetExhausted( 20 ) );
        $this->assertFalse( eZRunCronjobs::workRemains() );
        eZRunCronjobs::reportWorkRemains();
        $this->assertTrue( eZRunCronjobs::workRemains() );
    }

    public function testExitCodes()
    {
        $this->assertSame( array( 0, 1, 3, 4 ), array( eZRunCronjobs::EXIT_DONE, eZRunCronjobs::EXIT_FAILED,
                                                       eZRunCronjobs::EXIT_WORK_REMAINS, eZRunCronjobs::EXIT_ALREADY_RUNNING ) );
    }

    public function testLockHandlerSelection()
    {
        ezpINIHelper::setINISetting( 'cronjob.ini', 'CronjobSettings', 'LockHandler', 'mutex' );
        $this->assertNull( eZRunCronjobs::partLock( false ), 'crontab runs keep the file lock' );
        $this->assertInstanceOf( 'expCronLockDB', eZRunCronjobs::partLock( true ), 'a single run takes a shared lock' );
        ezpINIHelper::setINISetting( 'cronjob.ini', 'CronjobSettings', 'LockHandler', 'database' );
        $this->assertInstanceOf( 'expCronLockDB', eZRunCronjobs::partLock( false ) );
    }
}
