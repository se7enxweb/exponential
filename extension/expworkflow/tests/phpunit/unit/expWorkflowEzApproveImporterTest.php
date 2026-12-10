<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The ezapprove importer on fixtures. D:add-workflow-webhooks-and-importers/14 */
class expWorkflowEzApproveImporterTest extends TestCase
{
    private function event( array $data, array $extra = array() ): array
    {
        return array( 'workflow' => 3, 'type' => 'ezapprove', 'data' => $data + array( 'id' => 12 ) ) + $extra;
    }

    private function import( array $events, array $rows = array() ): expWorkflowImportResult
    {
        return ( new expWorkflowEzApproveImporter() )->import( new expWorkflowArrayImportSource( $events, $rows ) );
    }

    private function levels( expWorkflowImportResult $r, string $level ): array
    {
        return array_values( array_filter( $r->report, static function ( $l ) use ( $level ) { return $l['level'] === $level; } ) );
    }

    public function testApprovalImported(): void
    {
        $r = $this->import( array( $this->event( array( 'data_text1' => '1', 'data_text3' => '14, 15', 'data_text4' => '12' ) ) ) );
        $this->assertSame( 'ezapprove', ( new expWorkflowEzApproveImporter() )->source() );
        $this->assertCount( 1, $r->definitions );
        $d = $r->definitions[0]['definition'];
        $this->assertSame( '12', $r->definitions[0]['name'] );
        $this->assertSame( 'draft', $d['start'] );
        $this->assertSame( array( 'draft', 'review', 'published' ), array_column( $d['stages'], 'id' ) );
        $this->assertSame( 'waiting', $d['stages'][1]['kind'] );
        $this->assertSame( array( 'users' => array( '14', '15' ), 'groups' => array( '12' ) ), $d['stages'][1]['assignee'] );
        $by = array_column( $d['transitions'], null, 'id' );
        $this->assertTrue( $by['submit']['submit'] );
        $this->assertSame( array( 'draft', 'review' ), array( $by['submit']['from'], $by['submit']['to'] ) );
        $this->assertSame( 'published', $by['approve']['to'] );
        $this->assertSame( array( 'review', 'draft', 'required' ), array( $by['send_back']['from'], $by['send_back']['to'], $by['send_back']['comment'] ) );
        $this->assertSame( array( array( 'definition' => '12', 'class' => '*', 'section' => 1, 'language' => '' ) ), $r->bindings );
        $this->assertSame( array(), $this->levels( $r, expWorkflowImportResult::UNSUPPORTED ) );
        $this->assertNotEmpty( $this->levels( $r, expWorkflowImportResult::OK ) );
    }

    public function testDefinitionIsValid(): void
    {
        $r = $this->import( array( $this->event( array( 'data_text1' => '1', 'data_text3' => '14', 'data_text4' => '12' ) ) ) );
        $d = $r->definitions[0]['definition'];
        $this->assertSame( expWorkflowImportRunner::identifier( 'ezapprove', '12' ), $d['identifier'] );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( array( 'groups' => array( 12 ) ) ) );
        $this->assertSame( array(), $findings );
    }

    public function testLanguageMaskGivesOneRulePerLanguage(): void
    {
        $rows = array( 'languages' => array(
            array( 'mask' => 2, 'locale' => 'eng-GB' ),
            array( 'mask' => 4, 'locale' => 'ger-DE' ),
            array( 'mask' => 8, 'locale' => 'fre-FR' ),
        ) );
        $r = $this->import( array( $this->event( array( 'data_text1' => '1,2', 'data_int2' => 7 ) ) ), $rows );
        $this->assertCount( 4, $r->bindings );
        $this->assertSame( array( 'eng-GB', 'ger-DE', 'eng-GB', 'ger-DE' ), array_column( $r->bindings, 'language' ) );
        $this->assertSame( array( 1, 1, 2, 2 ), array_column( $r->bindings, 'section' ) );
    }

    public function testUnmappableMaskIsReported(): void
    {
        $r = $this->import( array( $this->event( array( 'data_text1' => '1', 'data_int2' => 6 ) ) ) );
        $this->assertCount( 1, $this->levels( $r, expWorkflowImportResult::UNSUPPORTED ) );
        $this->assertSame( '', $r->bindings[0]['language'] );
    }

    public function testSkipGroupsAndVersionOptionAreReported(): void
    {
        $r = $this->import( array( $this->event( array( 'data_text1' => '1', 'data_text2' => '13', 'data_int3' => 1 ) ) ) );
        $bad = $this->levels( $r, expWorkflowImportResult::UNSUPPORTED );
        $this->assertCount( 2, $bad );
        $this->assertSame( 'event 12', $bad[0]['item'] );
        $this->assertSame( 'ezapprove', $bad[0]['source'] );
        $this->assertStringContainsString( 'data_text2', $bad[0]['message'] );
        $this->assertStringContainsString( 'data_int3', $bad[1]['message'] );
        $this->assertCount( 1, $r->definitions );
    }

    public function testEmptySectionBindsWithoutSection(): void
    {
        $r = $this->import( array( $this->event( array( 'data_text1' => '' ) ) ) );
        $this->assertCount( 1, $r->bindings );
        $this->assertSame( 0, $r->bindings[0]['section'] );
    }

    public function testMultiplexerConditions(): void
    {
        $ok = $this->import( array( $this->event( array(), array( 'multiplexer' => array( 'class', 'section' ) ) ) ) );
        $this->assertSame( array(), $this->levels( $ok, expWorkflowImportResult::UNSUPPORTED ) );
        $bad = $this->import( array( $this->event( array(), array( 'multiplexer' => array( 'class', 'user_group' ) ) ) ) );
        $this->assertCount( 1, $this->levels( $bad, expWorkflowImportResult::UNSUPPORTED ) );
    }

    public function testOtherEventTypesAreIgnored(): void
    {
        $r = $this->import( array( array( 'workflow' => 3, 'type' => 'ezwaituntildate', 'data' => array() ), $this->event( array(), array( 'type' => 'event_ezapprove' ) ) ) );
        $this->assertCount( 1, $r->definitions );
    }
}
