<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowReplaceableExtensions::detect() on plain arrays. D:add-workflow-webhooks-and-importers/15
 */
class expWorkflowReplaceableExtensionsTest extends \PHPUnit\Framework\TestCase
{
    protected function map(): array
    {
        return array( 'oweditorial' => 'import:oweditorial', 'hideuntildate' => 'import:xrowworkflow',
                      'ocwebhookserver' => 'feature:hooks' );
    }

    public function testOWEditorialStillActive(): void
    {
        $rows = expWorkflowReplaceableExtensions::detect( $this->map(), array( 'ezfind', 'oweditorial' ), array() );
        $this->assertCount( 1, $rows );
        $this->assertSame( 'oweditorial', $rows[0]['directory'] );
        $this->assertSame( 'import:oweditorial', $rows[0]['replacement'] );
        $this->assertSame( 'import', $rows[0]['kind'] );
        $this->assertSame( 'oweditorial', $rows[0]['target'] );
        $this->assertSame( 'import --from=oweditorial', $rows[0]['command'] );
        $this->assertSame( 'extension', $rows[0]['detected_by'] );
    }

    public function testDetectedByEventType(): void
    {
        $rows = expWorkflowReplaceableExtensions::detect( $this->map(), array(), array( 'event_ezapprove', 'event_hideuntildate' ) );
        $this->assertCount( 1, $rows );
        $this->assertSame( 'event_type', $rows[0]['detected_by'] );
        $this->assertSame( 'import --from=xrowworkflow', $rows[0]['command'] );
    }

    public function testDirectoryNamesAreCaseInsensitive(): void
    {
        $rows = expWorkflowReplaceableExtensions::detect( $this->map(), array( 'OWEditorial', 'OcWebhookServer' ), array() );
        $this->assertSame( array( 'oweditorial', 'ocwebhookserver' ), array_column( $rows, 'directory' ) );
        $this->assertSame( '', $rows[1]['command'] );
        $this->assertSame( 'feature', $rows[1]['kind'] );
        $this->assertSame( 'hooks', $rows[1]['target'] );
    }

    public function testInactiveIsNotListedAndMalformedEntriesAreSkipped(): void
    {
        $map = $this->map() + array( 'broken' => 'nothing', 'odd' => 'other:x' );
        $this->assertSame( array(), expWorkflowReplaceableExtensions::detect( $map, array( 'ezfind', 'broken', 'odd' ), array( 'event_ezapprove' ) ) );
    }
}
