<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowImportRunnerFixtureImporter implements expWorkflowImporter
{
    public $result;
    public function source(): string { return 'fixture'; }
    public function import( expWorkflowImportSource $in ): expWorkflowImportResult { return $this->result; }
}

/** The import runner without kernel or database. D:add-workflow-webhooks-and-importers/13 */
class expWorkflowImportRunnerTest extends TestCase
{
    private $lines = array();
    private $stored = array();
    private $bodies = array();

    private function runner( expWorkflowImportResult $result ): expWorkflowImportRunner
    {
        $this->lines = array();
        $importer = new expWorkflowImportRunnerFixtureImporter();
        $importer->result = $result;
        $latest = function ( $id ) { return $this->bodies[$id] ?? null; };
        return new expWorkflowImportRunner( $importer, $latest, function ( $l ) { $this->lines[] = $l; } );
    }

    private function sample(): expWorkflowImportResult
    {
        $r = new expWorkflowImportResult();
        $r->addDefinition( '12', array( 'stages' => array( 'draft', 'published' ) ) );
        $r->addBinding( array( 'definition' => '12', 'class' => '*', 'enabled' => true ) );
        $r->note( 'fixture', 'event 12', 'skip groups not imported', expWorkflowImportResult::UNSUPPORTED );
        return $r;
    }

    public function testLookFirst(): void
    {
        $code = $this->runner( $this->sample() )->dryRun( new expWorkflowArrayImportSource(), 'lernapp_admin' );
        $text = implode( "\n", $this->lines );
        $this->assertStringContainsString( 'siteaccess lernapp_admin', $text );
        $this->assertStringContainsString( 'source fixture', $text );
        $this->assertStringContainsString( 'Definition fixture_12 (new)', $text );
        $this->assertStringContainsString( '"stages"', $text );
        $this->assertStringContainsString( '"enabled":false', $text );
        $this->assertStringContainsString( '"definition":"fixture_12"', $text );
        $this->assertStringContainsString( 'skip groups not imported', $text );
        $this->assertSame( 0, $code );
        $this->assertSame( array(), $this->stored ); // no store port is ever handed to a dry run
    }

    public function testIdentifierDerivationAndShortening(): void
    {
        $this->assertSame( 'ezapprove_12', expWorkflowImportRunner::identifier( 'ezapprove', '12' ) );
        $this->assertSame( 'oweditorial_news_flow', expWorkflowImportRunner::identifier( 'OWEditorial', 'News Flow' ) );
        $long = expWorkflowImportRunner::identifier( 'oweditorial', str_repeat( 'abc', 20 ) );
        $this->assertLessThanOrEqual( 30, strlen( $long ) );
        $this->assertMatchesRegularExpression( '/^[a-z][a-z0-9_]{0,29}$/', $long );
        $this->assertMatchesRegularExpression( '/^[a-z][a-z0-9_]{0,29}$/', expWorkflowImportRunner::identifier( '', '7' ) );
    }

    public function testUnchangedBodyIsReported(): void
    {
        $this->bodies['fixture_12'] = array( 'stages' => array( 'draft', 'published' ), 'identifier' => 'fixture_12' );
        $this->runner( $this->sample() )->dryRun( new expWorkflowArrayImportSource(), 'kp_admin' );
        $this->assertStringContainsString( 'Definition fixture_12 (unchanged)', implode( "\n", $this->lines ) );
    }

    public function testExitCodes(): void
    {
        $ok = new expWorkflowImportResult();
        $this->assertSame( 0, expWorkflowImportRunner::exitCode( $ok ) );

        $unsupported = new expWorkflowImportResult();
        $unsupported->note( 's', 'i', 'm', expWorkflowImportResult::UNSUPPORTED );
        $this->assertSame( 2, expWorkflowImportRunner::exitCode( $unsupported ) );

        $this->assertSame( 0, expWorkflowImportRunner::exitCode( $this->sample() ) );

        $error = $this->sample();
        $error->note( 's', 'i', 'broken', expWorkflowImportResult::ERROR );
        $this->assertSame( 1, expWorkflowImportRunner::exitCode( $error ) );
    }

    private function writer( expWorkflowImportResult $result ): expWorkflowImportRunner
    {
        $this->lines = array();
        $this->stored = array();
        $importer = new expWorkflowImportRunnerFixtureImporter();
        $importer->result = $result;
        return new expWorkflowImportRunner(
            $importer,
            function ( $id ) { return $this->bodies[$id] ?? null; },
            function ( $l ) { $this->lines[] = $l; },
            function ( $id, array $body ) { $this->stored[] = array( 'definition', $id, $body ); return array( 1, array() ); },
            function ( array $binding ) { $this->stored[] = array( 'binding', $binding ); } );
    }

    public function testWriteStoresDraftAndDisabledBinding(): void
    {
        $code = $this->writer( $this->sample() )->write( new expWorkflowArrayImportSource(), 'lernapp_admin' );
        $this->assertSame( 0, $code );
        $this->assertCount( 2, $this->stored );
        $this->assertSame( 'fixture_12', $this->stored[0][1] );
        $this->assertSame( 'fixture_12', $this->stored[0][2]['identifier'] );
        $this->assertFalse( $this->stored[1][1]['enabled'] );
        $this->assertSame( 'fixture_12', $this->stored[1][1]['definition'] );
        $this->assertStringContainsString( 'stored as draft version 1', implode( "\n", $this->lines ) );
    }

    public function testWriteSkipsUnchangedDefinitionAndItsBinding(): void
    {
        $this->bodies['fixture_12'] = array( 'stages' => array( 'draft', 'published' ), 'identifier' => 'fixture_12' );
        $this->writer( $this->sample() )->write( new expWorkflowArrayImportSource(), 'kp_admin' );
        $this->assertCount( 0, $this->stored ); // binding of an unchanged definition is not duplicated
        $this->assertStringContainsString( 'unchanged, not stored', implode( "\n", $this->lines ) );
    }

    public function testWriteWithoutPortsIsRefusedAndDryRunNeverStores(): void
    {
        $this->expectException( BadMethodCallException::class );
        $this->runner( $this->sample() )->write( new expWorkflowArrayImportSource(), 'kp' );
    }
}
