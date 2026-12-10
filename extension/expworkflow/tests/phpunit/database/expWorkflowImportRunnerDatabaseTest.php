<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The writing mode on the throwaway database: drafts and disabled bindings appear, kernel workflow tables keep
 * their row counts, a dry run changes no row. Skipped without the exp_test account.
 * D:add-workflow-webhooks-and-importers/13
 *
 * @group database
 */
class expWorkflowImportRunnerDatabaseTest extends expWorkflowDatabaseTestCase
{
    private static $kernelTables = array( 'ezworkflow', 'ezworkflow_event', 'eztrigger', 'ezcobj_state_group' );

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
    }

    private function counts(): array
    {
        $db = eZDB::instance();
        $counts = array();
        foreach ( array_merge( self::$kernelTables, array( 'expwf_definition', 'expwf_binding' ) ) as $table )
        {
            $rows = $db->arrayQuery( "SELECT COUNT(*) AS n FROM $table" );
            $counts[$table] = (int) $rows[0]['n'];
        }
        return $counts;
    }

    private function runner( array &$lines ): expWorkflowImportRunner
    {
        $importer = new class implements expWorkflowImporter {
            public function source(): string { return 'fixture'; }
            public function import( expWorkflowImportSource $in ): expWorkflowImportResult
            {
                $r = new expWorkflowImportResult();
                $r->addDefinition( '1', array( 'name' => 'Fixture', 'start' => 'draft',
                    'stages' => array( array( 'id' => 'draft', 'kind' => 'draft' ) ), 'transitions' => array() ) );
                $r->addBinding( array( 'definition' => '1', 'class' => '*', 'enabled' => true ) );
                return $r;
            }
        };
        $store = new expWorkflowDefinitionStore();
        $bindings = new expWorkflowBindingStore();
        return new expWorkflowImportRunner(
            $importer,
            function ( $id ) use ( $store ) { $v = $store->listVersions( $id ); $row = $v ? $store->fetch( $id, (int) $v[0]['def_version'] ) : null; return $row ? json_decode( $row['body'], true ) : null; },
            function ( $l ) use ( &$lines ) { $lines[] = $l; },
            function ( $id, array $body ) use ( $store ) { return $store->save( new expWorkflowDefinition( $body ) ); },
            function ( array $binding ) use ( $bindings ) { $bindings->add( new expWorkflowBinding( $binding ) ); } );
    }

    public function testDryRunChangesNoRow(): void
    {
        $lines = array();
        $before = $this->counts();
        $this->runner( $lines )->dryRun( new expWorkflowArrayImportSource(), 'test' );
        $this->assertSame( $before, $this->counts() );
    }

    public function testWriteCreatesDraftAndDisabledBindingOnly(): void
    {
        $lines = array();
        $before = $this->counts();
        $this->runner( $lines )->write( new expWorkflowArrayImportSource(), 'test' );
        $after = $this->counts();
        foreach ( self::$kernelTables as $table )
            $this->assertSame( $before[$table], $after[$table], "$table untouched" );
        $this->assertSame( $before['expwf_definition'] + 1, $after['expwf_definition'] );
        $this->assertSame( $before['expwf_binding'] + 1, $after['expwf_binding'] );
        $rows = eZDB::instance()->arrayQuery( "SELECT status FROM expwf_definition WHERE identifier = 'fixture_1'" );
        $this->assertSame( 'draft', $rows[0]['status'] );
        $rows = eZDB::instance()->arrayQuery( "SELECT enabled FROM expwf_binding WHERE wf_identifier = 'fixture_1'" );
        $this->assertSame( 0, (int) $rows[0]['enabled'] );

        $this->runner( $lines )->write( new expWorkflowArrayImportSource(), 'test' );
        $this->assertSame( $after['expwf_definition'], $this->counts()['expwf_definition'], 'unchanged body is not stored again' );
    }
}
