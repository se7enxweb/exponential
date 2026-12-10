<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The OWEditorial importer on a fixture in the recorded settings format. D:add-workflow-webhooks-and-importers/14 */
class expWorkflowOwEditorialImporterTest extends TestCase
{
    private function fixture(): array
    {
        return require dirname( __DIR__ ) . '/fixtures/import/oweditorial/editorial.php';
    }

    private function import( ?array $fixture = null ): expWorkflowImportResult
    {
        $f = $fixture ?? $this->fixture();
        return ( new expWorkflowOwEditorialImporter() )->import( new expWorkflowArrayImportSource( array(), array(), array( 'settings/oweditorial.ini' => $f['ini'] ), $f['groups'] ) );
    }

    private function levels( expWorkflowImportResult $r, string $level ): array
    {
        return array_values( array_filter( $r->report, static function ( $l ) use ( $level ) { return $l['level'] === $level; } ) );
    }

    public function testStatesKeptAndStartAndNone(): void
    {
        $r = $this->import();
        $this->assertSame( 'oweditorial', ( new expWorkflowOwEditorialImporter() )->source() );
        $d = $r->definitions[0]['definition'];
        $this->assertSame( 'editorial', $d['state_group'] );
        $this->assertSame( expWorkflowImportRunner::identifier( 'oweditorial', 'editorial' ), $d['identifier'] );
        $this->assertSame( array( 'draft', 'review', 'published', 'archived' ), array_column( $d['stages'], 'id' ) );
        $this->assertSame( array( 'draft', 'waiting', 'published', 'closed' ), array_column( $d['stages'], 'kind' ) );
        $this->assertSame( 'draft', $d['start'] );
        $this->assertSame( array(), $r->bindings );
        $ids = array_column( $d['transitions'], null, 'id' );
        $this->assertSame( array( 'draft_review', 'review_draft', 'review_published', 'published_archived' ), array_keys( $ids ) );
        $this->assertSame( 'Publish', $ids['review_published']['name'] );
        $this->assertSame( 'person', $ids['draft_review']['by'] );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( array() ) );
        $this->assertSame( array(), $findings );
    }

    public function testFirstStateOtherThanNoneAndNoneMapsToStart(): void
    {
        $f = $this->fixture();
        $f['ini']['editorial']['FirstState'] = 'review';
        $d = $this->import( $f )->definitions[0]['definition'];
        $this->assertSame( 'review', $d['start'] );
        $this->assertSame( 'review', array_column( $d['stages'], 'id' )[1] );
        $this->assertNotContains( 'none', array_column( $d['stages'], 'id' ) );
        // none[draft] becomes review -> draft
        $this->assertContains( 'review_draft', array_column( $d['transitions'], 'id' ) );
    }

    public function testUnderivableKindsReportedAndDraftInvalid(): void
    {
        $f = $this->fixture();
        $f['ini']['editorial']['draft'] = array( 'legal' => 'To legal' );
        $f['ini']['editorial']['legal'] = array( 'review' => 'To review' );
        $f['groups'][0]['states'][] = 'legal';
        $r = $this->import( $f );
        $d = $r->definitions[0]['definition'];
        $bad = $this->levels( $r, expWorkflowImportResult::UNSUPPORTED );
        $this->assertStringContainsString( 'legal', json_encode( $bad ) );
        $this->assertArrayNotHasKey( 'kind', array_column( $d['stages'], null, 'id' )['legal'] );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( array() ) );
        $this->assertNotSame( array(), $findings );
    }

    public function testNotificationsAndDashboardReported(): void
    {
        $text = json_encode( $this->levels( $this->import(), expWorkflowImportResult::UNSUPPORTED ) );
        $this->assertStringContainsString( 'notifications_published', $text );
        $this->assertStringContainsString( 'dashboard_editorial', $text );
    }

    public function testMissingGroupIsAnErrorAndSettingsReadWithoutActiveExtension(): void
    {
        $f = $this->fixture();
        $r = $this->import( array( 'ini' => $f['ini'], 'groups' => array() ) );
        $this->assertSame( array(), $r->definitions );
        $this->assertCount( 1, $this->levels( $r, expWorkflowImportResult::ERROR ) );
        // no INI at all: nothing to import, reported
        $r = ( new expWorkflowOwEditorialImporter() )->import( new expWorkflowArrayImportSource() );
        $this->assertSame( array(), $r->definitions );
        $this->assertCount( 1, $this->levels( $r, expWorkflowImportResult::UNSUPPORTED ) );
    }
}
