<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowHook lookups against the throwaway database. D:add-workflow-integrations/1
 *
 * @group database
 */
class expWorkflowHookTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZDB::instance()->query( 'DELETE FROM expwf_hook' );
    }

    private function insert( $name, $events, $enabled = 1 ): void
    {
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_hook (name, url, secret_ref, events, payload_tpl, enabled, created, modified) VALUES ('"
            . $db->escapeString( $name ) . "', 'https://example.org/h', '', '" . $db->escapeString( $events ) . "', '', "
            . (int) $enabled . ', 0, 0)' );
    }

    private function names( array $hooks ): array
    {
        return array_map( static function ( $h ) { return $h->name; }, $hooks );
    }

    public function testFetchByNameFindsEnabledAndDisabledHooks(): void
    {
        $this->insert( 'newsroom', '[{"definition":"*"}]' );
        $this->insert( 'off', '[{"definition":"*"}]', 0 );
        self::assertSame( 'newsroom', expWorkflowHook::fetchByName( 'newsroom' )->name );
        self::assertFalse( expWorkflowHook::fetchByName( 'off' )->enabled );
        self::assertNull( expWorkflowHook::fetchByName( 'missing' ) );
    }

    public function testEnabledMatchingByTransitionStageStarAndDefinition(): void
    {
        $this->insert( 'by_transition', '[{"definition":"news","transition":"approve"}]' );
        $this->insert( 'by_stage', '[{"definition":"news","stage":"published"}]' );
        $this->insert( 'star', '[{"definition":"*"}]' );
        $this->insert( 'whole_definition', '[{"definition":"news"}]' );
        $this->insert( 'other_definition', '[{"definition":"blog"}]' );
        $this->insert( 'disabled', '[{"definition":"*"}]', 0 );
        self::assertSame( array( 'by_transition', 'by_stage', 'star', 'whole_definition' ),
            $this->names( expWorkflowHook::enabledMatching( 'news', 'approve', 'published' ) ) );
        self::assertSame( array( 'star', 'whole_definition' ),
            $this->names( expWorkflowHook::enabledMatching( 'news', 'reject', 'draft' ) ) );
    }
}
