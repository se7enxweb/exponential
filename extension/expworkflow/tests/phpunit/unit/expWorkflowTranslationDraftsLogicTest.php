<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The kernel-free parts of the translation step: table check and gate check. D:add-workflow-integrations/7
 */
use PHPUnit\Framework\TestCase;

class expWorkflowTranslationDraftsLogicTest extends TestCase
{
    private function db( string $engine, array $rows ): object
    {
        return new class( $engine, $rows ) {
            public $sql = array();
            private string $engine;
            private array $rows;
            public function __construct( string $engine, array $rows ) { $this->engine = $engine; $this->rows = $rows; }
            public function databaseName() { return $this->engine; }
            public function setErrorHandling( $mode ) {}
            public function transactionCounter() { return 0; }
            public function arrayQuery( $sql, $params = array() ) { $this->sql[] = $sql; return $this->rows; }
        };
    }

    public static function engines(): array
    {
        return array(
            'SQLite' => array( 'sqlite', 'sqlite_master' ),
            'MySQL' => array( 'mysqli', 'information_schema.tables' ),
            'PostgreSQL' => array( 'postgresql', 'pg_class' ),
            'Oracle' => array( 'oracle', 'user_tables' ),
            'SQL Server' => array( 'sqlserver', 'sys.tables' ),
            'DuckDB' => array( 'duckdb', 'duckdb_tables()' ),
        );
    }

    /** SHOW TABLES is understood by MySQL only: on the other engines every check failed, with an error in the log. */
    #[\PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testTableExistsAsksTheCatalogOfTheEngine( string $engine, string $catalog ): void
    {
        $db = $this->db( $engine, array( array( 'name' => 'expai_draft_log' ) ) );
        $this->assertTrue( expWorkflowTranslationDrafts::tableExists( $db ) );
        $this->assertCount( 1, $db->sql );
        $this->assertStringContainsString( $catalog, $db->sql[0] );
        $this->assertStringNotContainsString( 'SHOW TABLES', $db->sql[0] );
        $this->assertFalse( expWorkflowTranslationDrafts::tableExists( $this->db( $engine, array() ) ) );
    }

    public function testGateWiredOnlyWithExactlyOneGateEvent(): void
    {
        $gate = expWorkflowGateInstallerLogic::EVENT_TYPE;
        $this->assertFalse( expWorkflowTranslationDrafts::gateWired( array( 'trigger' => null ) ) );
        $this->assertFalse( expWorkflowTranslationDrafts::gateWired( array( 'trigger' => array( 'workflow_id' => 1, 'events' => array( 'event_x' ) ) ) ) );
        $this->assertTrue( expWorkflowTranslationDrafts::gateWired( array( 'trigger' => array( 'workflow_id' => 1, 'events' => array( 'event_x', $gate ) ) ) ) );
    }
}
