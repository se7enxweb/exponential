<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The kernel-free parts of the translation step: table check and gate check. D:add-workflow-integrations/7
 */
use PHPUnit\Framework\TestCase;

class expWorkflowTranslationDraftsLogicTest extends TestCase
{
    private function db( array $rows ): object
    {
        return new class( $rows ) {
            public $sql;
            private array $rows;
            public function __construct( array $rows ) { $this->rows = $rows; }
            public function arrayQuery( $sql ) { $this->sql = $sql; return $this->rows; }
        };
    }

    public function testTableExistsUsesShowTables(): void
    {
        $db = $this->db( array( array( 'Tables_in_x (expai_draft_log)' => 'expai_draft_log' ) ) );
        $this->assertTrue( expWorkflowTranslationDrafts::tableExists( $db ) );
        $this->assertSame( "SHOW TABLES LIKE 'expai_draft_log'", $db->sql );
        $this->assertFalse( expWorkflowTranslationDrafts::tableExists( $this->db( array() ) ) );
    }

    public function testGateWiredOnlyWithExactlyOneGateEvent(): void
    {
        $gate = expWorkflowGateInstallerLogic::EVENT_TYPE;
        $this->assertFalse( expWorkflowTranslationDrafts::gateWired( array( 'trigger' => null ) ) );
        $this->assertFalse( expWorkflowTranslationDrafts::gateWired( array( 'trigger' => array( 'workflow_id' => 1, 'events' => array( 'event_x' ) ) ) ) );
        $this->assertTrue( expWorkflowTranslationDrafts::gateWired( array( 'trigger' => array( 'workflow_id' => 1, 'events' => array( 'event_x', $gate ) ) ) ) );
    }
}
