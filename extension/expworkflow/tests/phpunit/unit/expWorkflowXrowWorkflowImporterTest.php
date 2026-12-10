<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The xrowworkflow and hideuntildate importers on fixtures. D:add-workflow-webhooks-and-importers/14 */
class expWorkflowXrowWorkflowImporterTest extends TestCase
{
    private function fixture( string $name ): array
    {
        return require dirname( __DIR__ ) . "/fixtures/import/{$name}/{$name}.php";
    }

    private function xrow( ?array $f = null ): expWorkflowImportResult
    {
        $f = $f ?? $this->fixture( 'xrowworkflow' );
        return ( new expWorkflowXrowWorkflowImporter() )->import( new expWorkflowArrayImportSource( array(), array(), array( 'settings/xrowworkflow.ini' => $f['ini'] ), $f['groups'] ) );
    }

    private function hide( ?array $f = null, array $groups = array() ): expWorkflowImportResult
    {
        $f = $f ?? $this->fixture( 'hideuntildate' );
        return ( new expWorkflowHideUntilDateImporter() )->import( new expWorkflowArrayImportSource( $f['events'], $f['rows'], array(), $groups ) );
    }

    private function levels( expWorkflowImportResult $r, string $level ): array
    {
        return array_values( array_filter( $r->report, static function ( $l ) use ( $level ) { return $l['level'] === $level; } ) );
    }

    private function valid( array $d ): void
    {
        $this->assertSame( array(), ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( array( 'actions' => array( 'hide', 'unhide' ) ) ) ) );
    }

    public function testXrowStartAndEndTimersAndActions(): void
    {
        $r = $this->xrow();
        $this->assertSame( 'xrowworkflow', ( new expWorkflowXrowWorkflowImporter() )->source() );
        $this->assertCount( 2, $r->definitions );
        $d = $r->definitions[0]['definition'];
        $this->assertSame( 'workflow_date', $d['state_group'] );
        $this->assertSame( array( 'queue', 'online', 'offline' ), array_column( $d['stages'], 'id' ) );
        $this->assertSame( array( 'draft', 'published', 'closed' ), array_column( $d['stages'], 'kind' ) );
        $this->assertSame( array( array( 'action' => 'hide' ) ), $d['stages'][0]['on_enter'] );
        $by = array_column( $d['transitions'], null, 'id' );
        $this->assertSame( array( 'queue', 'online', 'timer' ), array( $by['at_start_date']['from'], $by['at_start_date']['to'], $by['at_start_date']['by'] ) );
        $this->assertSame( array( 'attribute' => 'start_date', 'fallback' => 'now' ), $by['at_start_date']['at'] );
        $this->assertSame( array( array( 'action' => 'unhide' ) ), $by['at_start_date']['actions'] );
        $this->assertSame( array( 'online', 'offline' ), array( $by['at_end_date']['from'], $by['at_end_date']['to'] ) );
        $this->assertSame( array( array( 'action' => 'hide' ) ), $by['at_end_date']['actions'] );
        $this->assertSame( 'never', $by['at_end_date']['at']['fallback'] );
        $this->assertSame( array( 'article', 'event' ), array_column( $r->bindings, 'class' ) );
        $this->valid( $d );
        $this->valid( $r->definitions[1]['definition'] );
    }

    public function testXrowStartOnlyHasNoEndTimerAndNoGroupMeansNoStateGroup(): void
    {
        $f = $this->fixture( 'xrowworkflow' );
        $f['groups'] = array();
        $d = $this->xrow( $f )->definitions[1]['definition'];
        $this->assertArrayNotHasKey( 'state_group', $d );
        $this->assertSame( array( 'at_starts', 'take_offline' ), array_column( $d['transitions'], 'id' ) );
    }

    public function testXrowEndOnlyIsVisibleAtOnce(): void
    {
        $f = $this->fixture( 'xrowworkflow' );
        $f['ini']['Settings']['ReplaceObjectPublishedWithField'] = array();
        $d = $this->xrow( $f )->definitions[0]['definition'];
        $this->assertArrayNotHasKey( 'on_enter', $d['stages'][0] );
        $this->assertSame( array( 'submit', 'at_end_date' ), array_column( $d['transitions'], 'id' ) );
        $this->valid( $d );
    }

    public function testXrowUnknownAndUnsupportedReported(): void
    {
        $items = array_column( $this->levels( $this->xrow(), expWorkflowImportResult::UNSUPPORTED ), 'message', 'item' );
        $this->assertStringContainsString( 'unknown key', $items['settings/xrowworkflow.ini [Settings] Frobnicate'] );
        $this->assertStringContainsString( 'no equivalent', $items['settings/xrowworkflow.ini [Settings] ReceiverArray'] );
        $this->assertStringContainsString( 'DataTypeString', $items['settings/xrowworkflow.ini [ReplaceObjectUnpublished_news]'] );
    }

    public function testXrowWithoutFieldsImportsNothing(): void
    {
        $r = $this->xrow( array( 'ini' => array(), 'groups' => array() ) );
        $this->assertSame( array(), $r->definitions );
        $this->assertCount( 1, $this->levels( $r, expWorkflowImportResult::UNSUPPORTED ) );
    }

    public function testHideUntilDateImportsDatePairs(): void
    {
        $r = $this->hide();
        $this->assertSame( 'hideuntildate', ( new expWorkflowHideUntilDateImporter() )->source() );
        $this->assertCount( 1, $r->definitions );
        $d = $r->definitions[0]['definition'];
        $this->assertSame( expWorkflowImportRunner::identifier( 'hideuntildate', 'article_reveal' ), $d['identifier'] );
        $this->assertSame( array( 'at_reveal', 'take_offline' ), array_column( $d['transitions'], 'id' ) );
        $this->assertSame( array( array( 'action' => 'unhide' ) ), $d['transitions'][0]['actions'] );
        $this->assertSame( array( array( 'action' => 'hide' ) ), $d['stages'][0]['on_enter'] );
        $this->assertSame( 'article', $r->bindings[0]['class'] );
        $this->valid( $d );
        $unsupported = $this->levels( $r, expWorkflowImportResult::UNSUPPORTED );
        $this->assertCount( 1, $unsupported );
        $this->assertStringContainsString( 'eztime', $unsupported[0]['message'] );
    }

    public function testHideUntilDateReusesStateGroupAndReportsModifyPublishDate(): void
    {
        $f = $this->fixture( 'hideuntildate' );
        $f['events'][0]['data']['data_int1'] = 1;
        $r = $this->hide( $f, $this->fixture( 'xrowworkflow' )['groups'] );
        $this->assertSame( 'workflow_date', $r->definitions[0]['definition']['state_group'] );
        $this->assertCount( 2, $this->levels( $r, expWorkflowImportResult::UNSUPPORTED ) );
    }
}
