<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The ezwaituntildate importer on fixtures. D:add-workflow-webhooks-and-importers/14 */
class expWorkflowEzWaitUntilDateImporterTest extends TestCase
{
    private function run_( array $data, array $pairs, array $existing = array() ): expWorkflowImportResult
    {
        $events = array( array( 'workflow' => 3, 'type' => 'ezwaituntildate', 'data' => $data + array( 'id' => 7 ) ) );
        foreach ( $pairs as &$p )
            $p += array( 'workflow_event_id' => 7, 'datatype' => 'ezdatetime' );
        return ( new expWorkflowEzWaitUntilDateImporter() )->import( new expWorkflowArrayImportSource( $events, array( 'wait_until_date' => $pairs ), array(), array(), $existing ) );
    }

    private function levels( expWorkflowImportResult $r, string $level ): array
    {
        return array_values( array_filter( $r->report, static function ( $l ) use ( $level ) { return $l['level'] === $level; } ) );
    }

    public function testNewDefinition(): void
    {
        $r = $this->run_( array(), array( array( 'class' => 'article', 'attribute' => 'publish_on' ) ) );
        $this->assertSame( 'ezwaituntildate', ( new expWorkflowEzWaitUntilDateImporter() )->source() );
        $this->assertCount( 1, $r->definitions );
        $d = $r->definitions[0]['definition'];
        $this->assertSame( array( 'draft', 'scheduled', 'published' ), array_column( $d['stages'], 'id' ) );
        $this->assertSame( 'waiting', $d['stages'][1]['kind'] );
        $by = array_column( $d['transitions'], null, 'id' );
        $this->assertSame( array( 'draft', 'scheduled' ), array( $by['submit']['from'], $by['submit']['to'] ) );
        $t = $by['at_publish_on'];
        $this->assertSame( array( 'scheduled', 'published', 'timer' ), array( $t['from'], $t['to'], $t['by'] ) );
        $this->assertSame( array( 'attribute' => 'publish_on', 'fallback' => 'now' ), $t['at'] );
        $this->assertSame( 'article', $r->bindings[0]['class'] );
        $this->assertSame( array(), $this->levels( $r, expWorkflowImportResult::UNSUPPORTED ) );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( array() ) );
        $this->assertSame( array(), $findings );
    }

    public function testMergeRetargetsPublishedTransitions(): void
    {
        $existing = array( 'article' => array(
            'identifier' => 'case1', 'name' => 'Case', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'published', 'by' => 'person' ),
            ),
        ) );
        $r = $this->run_( array(), array( array( 'class' => 'article', 'attribute' => 'publish_on' ) ), $existing );
        $this->assertCount( 1, $r->definitions );
        $this->assertCount( 0, $r->bindings );
        $d = $r->definitions[0]['definition'];
        $this->assertSame( 'case1', $d['identifier'] );
        $by = array_column( $d['transitions'], null, 'id' );
        $this->assertSame( 'scheduled', $by['approve']['to'] );
        $this->assertSame( 'published', $by['at_publish_on']['to'] );
        $this->assertContains( 'scheduled', array_column( $d['stages'], 'id' ) );
        $this->assertSame( 'draft', $existing['article']['stages'][0]['id'] );
        $this->assertCount( 3, $existing['article']['stages'] );
    }

    public function testModifyPublishDateAndEztimeAreReported(): void
    {
        $r = $this->run_( array( 'data_int1' => 1 ), array(
            array( 'class' => 'article', 'attribute' => 'publish_on' ),
            array( 'class' => 'event', 'attribute' => 'starts', 'datatype' => 'eztime' ),
        ) );
        $bad = $this->levels( $r, expWorkflowImportResult::UNSUPPORTED );
        $this->assertCount( 2, $bad );
        $this->assertStringContainsString( 'data_int1', $bad[0]['message'] );
        $this->assertStringContainsString( 'eztime', $bad[1]['message'] );
        $this->assertCount( 1, $r->definitions );
    }

    public function testEventWithoutPairsIsReported(): void
    {
        $r = $this->run_( array(), array() );
        $this->assertCount( 0, $r->definitions );
        $this->assertCount( 1, $this->levels( $r, expWorkflowImportResult::UNSUPPORTED ) );
    }

    private function existing(): array
    {
        return array( 'article' => array(
            'identifier' => 'case1', 'name' => 'Case', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'published', 'by' => 'person' ),
            ),
        ) );
    }

    public function testDryRunKeepsTheExistingIdentifierOnMerge(): void
    {
        $existing = $this->existing();
        $r = $this->run_( array(), array( array( 'class' => 'article', 'attribute' => 'publish_on' ) ), $existing );
        $lines = array();
        $latest = static function ( $id ) use ( $existing ) { return $id === 'case1' ? $existing['article'] : null; };
        $runner = new expWorkflowImportRunner( new expWorkflowEzWaitUntilDateImporter(), $latest, static function ( $l ) use ( &$lines ) { $lines[] = $l; } );
        $in = new expWorkflowArrayImportSource(
            array( array( 'workflow' => 3, 'type' => 'ezwaituntildate', 'data' => array( 'id' => 7 ) ) ),
            array( 'wait_until_date' => array( array( 'workflow_event_id' => 7, 'class' => 'article', 'attribute' => 'publish_on', 'datatype' => 'ezdate' ) ) ),
            array(), array(), $existing );
        $runner->dryRun( $in, 'sa' );
        $this->assertSame( 'case1', $r->definitions[0]['identifier'] );
        $this->assertContains( 'Definition case1 (new version):', $lines );
        $this->assertSame( array(), array_filter( $lines, static function ( $l ) { return strpos( $l, 'ezwaituntildate_' ) !== false && strpos( $l, 'Definition' ) === 0; } ) );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $r->definitions[0]['definition'] ), new expWorkflowArrayEnvironment( array() ) );
        $this->assertSame( array(), $findings );
    }

    public function testExistingScheduledStageIsNotMerged(): void
    {
        $existing = $this->existing();
        $existing['article']['stages'][] = array( 'id' => 'scheduled', 'name' => 'S', 'kind' => 'waiting' );
        $r = $this->run_( array(), array( array( 'class' => 'article', 'attribute' => 'publish_on' ) ), $existing );
        $this->assertCount( 0, $r->definitions );
        $bad = $this->levels( $r, expWorkflowImportResult::UNSUPPORTED );
        $this->assertCount( 1, $bad );
        $this->assertStringContainsString( 'already has a stage scheduled', $bad[0]['message'] );
    }
}
