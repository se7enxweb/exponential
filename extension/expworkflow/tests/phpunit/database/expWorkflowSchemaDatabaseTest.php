<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenarios of specs/workflow/storage: install, idempotence, upgrade, check, unique version, empty strings.
 * MySQL runs on the throwaway database of the class, SQLite on a temporary file; Oracle only when the
 * installation is configured for it. D:add-workflow-definitions/8
 *
 * @group database
 */
class expWorkflowSchemaDatabaseTest extends expWorkflowDatabaseTestCase
{
    /** @var string[] */
    private $files = array();

    protected function tearDown(): void
    {
        foreach ( $this->files as $file )
            @unlink( $file );
        $this->files = array();
        parent::tearDown();
    }

    /** @return eZDBInterface a connection without expwf tables, one case per engine */
    private function freshConnection( $engine )
    {
        if ( $engine === 'sqlite' )
        {
            if ( !extension_loaded( 'sqlite3' ) )
                self::markTestSkipped( 'the sqlite3 extension is not loaded' );
            $file = sys_get_temp_dir() . '/expwf_' . getmypid() . '_' . bin2hex( random_bytes( 4 ) ) . '.sqlite';
            $this->files[] = $file;
            return eZDB::instance( 'sqlite3', array( 'database' => $file, 'server' => '', 'user' => '', 'password' => '', 'charset' => 'utf-8' ), true );
        }
        $db = eZDB::instance();
        if ( expWorkflowSchema::engineOf( $db ) !== 'mysql' )
            self::markTestSkipped( 'the throwaway database is not MySQL' );
        // the seed holds the tables of every active extension, expworkflow's included
        foreach ( expWorkflowSchema::tables() as $table )
            $db->query( "DROP TABLE IF EXISTS $table" );
        return $db;
    }

    /**
     * Drops a column to stand in for an earlier database. SQLite has ALTER TABLE ... DROP COLUMN from 3.35 (2021) on;
     * with an older library (AlmaLinux 9 ships 3.34) the earlier database cannot be made, so the case is skipped.
     */
    private function dropColumn( eZDBInterface $db, $engine, $table, $column )
    {
        if ( $engine === 'sqlite' && version_compare( SQLite3::version()['versionString'], '3.35.0', '<' ) )
            self::markTestSkipped( 'SQLite ' . SQLite3::version()['versionString'] . ' cannot drop a column (3.35 or later)' );
        $db->query( "ALTER TABLE $table DROP COLUMN $column" );
    }

    public static function engines(): array
    {
        return array( 'mysql' => array( 'mysql' ), 'sqlite' => array( 'sqlite' ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testFreshInstall( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        self::assertSame( expWorkflowSchema::tables(), array_values( array_intersect( expWorkflowSchema::tables(), expWorkflowSchema::missingTables( $db ) ) ) );
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingTables( $db ) );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
        self::assertEqualsCanonicalizing( expWorkflowSchema::tables(), $created );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testSecondRunChangesNothing( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        self::assertSame( array(), expWorkflowSchema::upgradeStatements( $db ) );
        self::assertSame( array( array(), array() ), expWorkflowSchema::ensure( $db ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testMissingColumnAddedAndRowsKept( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $db->query( "INSERT INTO expwf_reviewer ( instance_id, stage, user_id ) VALUES ( 7, 'review', 42 )" );
        // the index goes first: SQLite refuses to drop a column an index uses
        $db->query( 'DROP INDEX expwf_reviewer_inst' . ( $engine === 'mysql' ? ' ON expwf_reviewer' : '' ) );
        $this->dropColumn( $db, $engine, 'expwf_reviewer', 'stage' );
        self::assertContains( 'expwf_reviewer.stage', expWorkflowSchema::missingColumns( $db ) );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
        $rows = $db->arrayQuery( 'SELECT instance_id, user_id, stage FROM expwf_reviewer' );
        self::assertCount( 1, $rows );
        self::assertSame( '42', (string) $rows[0]['user_id'] );
        self::assertSame( '', (string) $rows[0]['stage'] );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testMilestoneOneInstanceTableGetsRuntimeColumns( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $this->dropColumn( $db, $engine, 'expwf_instance', 'fire_token' );
        $this->dropColumn( $db, $engine, 'expwf_instance', 'drift_state' );
        self::assertContains( 'expwf_instance.fire_token', expWorkflowSchema::missingColumns( $db ) );
        self::assertContains( 'expwf_instance.drift_state', expWorkflowSchema::missingColumns( $db ) );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testMilestoneTwoTimerTableGetsKindColumn( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $this->dropColumn( $db, $engine, 'expwf_timer', 'kind' );
        self::assertContains( 'expwf_timer.kind', expWorkflowSchema::missingColumns( $db ) );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
        $db->query( "INSERT INTO expwf_timer ( instance_id, transition, due ) VALUES ( 1, 'expire', 5 )" );
        $rows = $db->arrayQuery( 'SELECT kind FROM expwf_timer' );
        self::assertSame( 'fire', (string) $rows[0]['kind'] );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testReviewOptionColumnsAreAddedToAnEarlierDatabase( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $this->dropColumn( $db, $engine, 'expwf_history', 'kind' );
        $this->dropColumn( $db, $engine, 'expwf_instance', 'votes_reset' );
        $this->dropColumn( $db, $engine, 'expwf_instance', 'edit_version' );
        self::assertEqualsCanonicalizing( array( 'expwf_history.kind', 'expwf_instance.votes_reset', 'expwf_instance.edit_version' ), array_values( array_intersect( expWorkflowSchema::missingColumns( $db ), array( 'expwf_history.kind', 'expwf_instance.votes_reset', 'expwf_instance.edit_version' ) ) ) );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testParentColumnsAreAddedToAnInstalledInstanceTable( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $db->query( "INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, language_code, stage, status ) VALUES ( 'u-parent', 1, 7, 1, 'eng-GB', 'draft', 'running' )" );
        $db->query( $engine === 'sqlite' ? 'DROP INDEX expwf_instance_parent' : 'ALTER TABLE expwf_instance DROP INDEX expwf_instance_parent' );
        $this->dropColumn( $db, $engine, 'expwf_instance', 'parent_id' );
        $this->dropColumn( $db, $engine, 'expwf_instance', 'parent_entered' );
        $missing = expWorkflowSchema::missingColumns( $db );
        self::assertContains( 'expwf_instance.parent_id', $missing );
        self::assertContains( 'expwf_instance.parent_entered', $missing );
        self::assertContains( 'expwf_instance index expwf_instance_parent', $missing );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
        self::assertContains( 'expwf_instance_parent', expWorkflowSchema::existingIndexes( 'expwf_instance', $db ) );
        $rows = $db->arrayQuery( 'SELECT parent_id, parent_entered FROM expwf_instance' );
        self::assertCount( 1, $rows );
        self::assertSame( array( 0, 0 ), array( (int) $rows[0]['parent_id'], (int) $rows[0]['parent_entered'] ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testOutwardTableAndOutcomeColumnAreAddedToAMilestone7Database( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $db->query( 'DROP TABLE expwf_outward' );
        $this->dropColumn( $db, $engine, 'expwf_delivery', 'outcome' );
        self::assertContains( "UPDATE expwf_delivery SET outcome='failed' WHERE status_code IS NULL OR status_code<200 OR status_code>=300", expWorkflowSchema::upgradeStatements( $db ) );
        self::assertSame( array( 'expwf_outward' ), expWorkflowSchema::missingTables( $db ) );
        self::assertContains( 'expwf_delivery.outcome', expWorkflowSchema::missingColumns( $db ) );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingTables( $db ) );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testMailLinkTableIsAddedWithItsUniqueIndex( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $db->query( 'DROP TABLE expwf_mail_link' );
        self::assertSame( array( 'expwf_mail_link' ), expWorkflowSchema::missingTables( $db ) );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingTables( $db ) );
        self::assertNotFalse( $db->query( "INSERT INTO expwf_mail_link ( instance_id, entered, user_id, transition, history_id, created ) VALUES ( 1, 5, 7, 'approve', 3, 9 )" ) );
        $second = "INSERT INTO expwf_mail_link ( instance_id, entered, user_id, transition, history_id, created ) VALUES ( 1, 5, 7, 'reject', 4, 10 )";
        $before = error_reporting( 0 );
        try
        {
            $result = $db->query( $second );
        }
        catch ( \Throwable $e )
        {
            $result = false;
        }
        finally
        {
            error_reporting( $before );
        }
        self::assertFalse( $result, 'a second link for the same instance, entry and approver is refused' );
        $rows = $db->arrayQuery( 'SELECT COUNT(*) AS n, MIN(transition) AS t FROM expwf_mail_link WHERE instance_id = 1 AND entered = 5 AND user_id = 7' );
        self::assertSame( '1', (string) $rows[0]['n'] );
        self::assertSame( 'approve', $rows[0]['t'] );
        self::assertNotFalse( $db->query( "INSERT INTO expwf_mail_link ( instance_id, entered, user_id, transition, history_id, created ) VALUES ( 1, 6, 7, 'approve', 5, 11 )" ), 'another entry of the same stage gets its own link' );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testCallbackTableIsAddedToAnInstalledDatabase( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $this->assertNotFalse( $db->query( "INSERT INTO expwf_hook ( name, url, secret_ref, events, payload_tpl, enabled, created, modified ) VALUES ( 'keep', 'https://example.com/h', '', '', '', 1, 1, 1 )" ) );
        $db->query( 'DROP TABLE expwf_callback' );
        self::assertSame( array( 'expwf_callback' ), expWorkflowSchema::missingTables( $db ) );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingTables( $db ) );
        $rows = $db->arrayQuery( "SELECT COUNT(*) AS n FROM expwf_hook WHERE name = 'keep'" );
        self::assertSame( '1', (string) $rows[0]['n'], 'rows of the other tables stay' );
        self::assertNotFalse( $db->query( "INSERT INTO expwf_callback ( instance_id, transition, entered, request_id, created ) VALUES ( 1, 'done', 5, 'r1', 9 )" ) );
        $before = error_reporting( 0 );
        try
        {
            $result = $db->query( "INSERT INTO expwf_callback ( instance_id, transition, entered, request_id, created ) VALUES ( 1, 'done', 5, 'r2', 10 )" );
        }
        catch ( \Throwable $e )
        {
            $result = false;
        }
        finally
        {
            error_reporting( $before );
        }
        self::assertFalse( $result, 'a second claim of the same instance, transition and entry is refused' );
        self::assertNotFalse( $db->query( "INSERT INTO expwf_callback ( instance_id, transition, entered, request_id, created ) VALUES ( 1, 'done', 6, 'r3', 11 )" ), 'another entry of the stage gets its own row' );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testUpgradeAddsTheOperationColumns( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $db->query( "INSERT INTO expwf_binding ( wf_identifier, class_identifier ) VALUES ( 'news', 'article' )" );
        $db->query( "INSERT INTO expwf_instance ( uuid, object_id, obj_version ) VALUES ( 'u-1', 5, 2 )" );
        // the index goes first: SQLite refuses to drop a column an index uses
        $db->query( 'DROP INDEX expwf_instance_op' . ( $engine === 'mysql' ? ' ON expwf_instance' : '' ) );
        $this->dropColumn( $db, $engine, 'expwf_binding', 'operation' );
        $this->dropColumn( $db, $engine, 'expwf_instance', 'operation' );
        $this->dropColumn( $db, $engine, 'expwf_instance', 'operation_args' );
        $expected = array( 'expwf_binding.operation', 'expwf_instance.operation', 'expwf_instance.operation_args', 'expwf_instance index expwf_instance_op' );
        self::assertEqualsCanonicalizing( $expected, expWorkflowSchema::missingColumns( $db ) );
        foreach ( expWorkflowSchema::upgradeStatements( $db ) as $statement )
            self::assertNotFalse( $db->query( $statement ), $statement );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
        // rows of the earlier state read as publish
        $rows = $db->arrayQuery( 'SELECT operation FROM expwf_binding' );
        self::assertSame( 'publish', (string) $rows[0]['operation'] );
        $rows = $db->arrayQuery( 'SELECT operation, operation_args FROM expwf_instance' );
        self::assertSame( 'publish', (string) $rows[0]['operation'] );
        self::assertSame( '', (string) $rows[0]['operation_args'] );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testUpgradeAddsTheBindingStartStateColumn( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $db->query( "INSERT INTO expwf_binding ( wf_identifier, class_identifier ) VALUES ( 'news', 'article' )" );
        $this->dropColumn( $db, $engine, 'expwf_binding', 'start_state' );
        self::assertSame( array( 'expwf_binding.start_state' ), expWorkflowSchema::missingColumns( $db ) );
        foreach ( expWorkflowSchema::upgradeStatements( $db ) as $statement )
            self::assertNotFalse( $db->query( $statement ), $statement );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
        $rows = $db->arrayQuery( 'SELECT start_state FROM expwf_binding' );
        self::assertSame( '', (string) $rows[0]['start_state'] );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testCheckOnAnIncompleteDatabaseNamesTheIndexAndChangesNothing( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $db->query( 'DROP INDEX expwf_timer_due' . ( $engine === 'mysql' ? ' ON expwf_timer' : '' ) );
        $missing = expWorkflowSchema::missingColumns( $db );
        self::assertSame( array( 'expwf_timer index expwf_timer_due' ), $missing );
        // reporting is read-only: asking again gives the same answer
        self::assertSame( $missing, expWorkflowSchema::missingColumns( $db ) );
        self::assertNotSame( array(), expWorkflowSchema::upgradeStatements( $db ) );
        self::assertSame( $missing, expWorkflowSchema::missingColumns( $db ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testHookNameIndexIsAddedToAnEarlierDatabase( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $db->query( 'DROP INDEX expwf_hook_name' . ( $engine === 'mysql' ? ' ON expwf_hook' : '' ) );
        self::assertSame( array( 'expwf_hook index expwf_hook_name' ), expWorkflowSchema::missingColumns( $db ) );
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testCheckOnACompleteDatabaseReportsNothing( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        self::assertSame( array(), expWorkflowSchema::missingTables( $db ) );
        self::assertSame( array(), expWorkflowSchema::missingColumns( $db ) );
    }

    /** @dataProvider engines */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testDuplicateDefinitionVersionIsRefused( $engine ): void
    {
        $db = $this->freshConnection( $engine );
        expWorkflowSchema::ensure( $db );
        $insert = "INSERT INTO expwf_definition ( identifier, def_version, status, name, body ) VALUES ( 'news', 1, 'draft', 'News', '{}' )";
        self::assertNotFalse( $db->query( $insert ) );
        $before = error_reporting( 0 );
        try
        {
            $result = $db->query( $insert );
        }
        catch ( \Throwable $e )
        {
            $result = false;
        }
        finally
        {
            error_reporting( $before );
        }
        self::assertFalse( $result );
        $rows = $db->arrayQuery( "SELECT COUNT(*) AS n FROM expwf_definition WHERE identifier = 'news' AND def_version = 1" );
        self::assertSame( '1', (string) $rows[0]['n'] );
    }

    public function testEmptyOptionalValueOnOracle(): void
    {
        $db = eZDB::instance();
        if ( expWorkflowSchema::engineOf( $db ) !== 'oracle' )
            self::markTestSkipped( 'no Oracle database is configured for the tests (the throwaway database is ' . expWorkflowSchema::engineOf( $db ) . ')' );
        expWorkflowSchema::ensure( $db );
        $db->query( "INSERT INTO expwf_binding ( wf_identifier, class_identifier, subtree_path ) VALUES ( 'news', 'article', '' )" );
        $rows = $db->arrayQuery( "SELECT subtree_path FROM expwf_binding WHERE wf_identifier = 'news'" );
        self::assertCount( 1, $rows );
        self::assertSame( '', (string) $rows[0]['subtree_path'] );
    }
}
