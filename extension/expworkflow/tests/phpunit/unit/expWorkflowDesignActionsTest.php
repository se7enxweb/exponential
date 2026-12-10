<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** In-memory stand-in for the definition store: versions per identifier, no validation of its own. */
class expWorkflowFakeDefinitionStore
{
    public $rows = array();
    public $findings = array();

    public function save( expWorkflowDefinition $definition, $creatorId = 0 )
    {
        $id = $definition->identifier();
        $version = count( $this->rows[$id] ?? array() ) + 1;
        $this->rows[$id][$version] = array( 'def_version' => $version, 'status' => 'draft', 'body' => $definition->toJson() );
        return array( $version, $this->findings );
    }

    public function publish( $identifier, $version )
    {
        if ( !isset( $this->rows[$identifier][$version] ) || $this->rows[$identifier][$version]['status'] !== 'draft' )
            throw new InvalidArgumentException( 'not a draft' );
        if ( $this->findings )
            return $this->findings;
        $this->rows[$identifier][$version]['status'] = 'published';
        return array();
    }

    public function archive( $identifier, $version )
    {
        $this->rows[$identifier][$version]['status'] = 'archived';
        return true;
    }

    public function deleteDraft( $identifier, $version )
    {
        if ( ( $this->rows[$identifier][$version]['status'] ?? '' ) !== 'draft' || count( $this->rows[$identifier] ) < 2 )
            return false;
        unset( $this->rows[$identifier][$version] );
        return true;
    }

    public function fetch( $identifier, $version = null )
    {
        foreach ( array_reverse( $this->rows[$identifier] ?? array(), true ) as $row )
        {
            if ( $version === null ? $row['status'] === 'published' : $row['def_version'] === $version )
                return $row;
        }
        return null;
    }

    public function listVersions( $identifier = null )
    {
        return array_values( array_reverse( $this->rows[$identifier] ?? array(), true ) );
    }
}

class expWorkflowDesignActionsTest extends TestCase
{
    private $store;
    private $moved;

    private function actions( array $migrateResult = array( 'moved' => array(), 'refused' => array() ) ): expWorkflowDesignActions
    {
        $this->store = new expWorkflowFakeDefinitionStore();
        $translate = static function ( $key, array $params, $isError = false ) { return $key . ( $params ? ' ' . json_encode( $params ) : '' ); };
        $migrate = function ( $identifier, $to, $userId ) use ( $migrateResult ) {
            $this->moved = array( $identifier, $to, $userId );
            return $migrateResult;
        };
        return new expWorkflowDesignActions( $this->store, new expWorkflowArrayEnvironment(), $migrate, $translate );
    }

    private function json( string $identifier = 'news', bool $orphan = false ): string
    {
        $stages = array(
            array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
            array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published' ),
        );
        if ( $orphan )
            $stages[] = array( 'id' => 'lost', 'name' => 'Lost', 'kind' => 'waiting' );
        return json_encode( array(
            'identifier' => $identifier, 'name' => 'News', 'start' => 'draft', 'stages' => $stages,
            'transitions' => array( array( 'id' => 'go', 'from' => 'draft', 'to' => 'live', 'by' => 'person', 'submit' => true ) ),
        ) );
    }

    public function testValidateReportsUnreachableStageAtTheStageWithText(): void
    {
        $answer = $this->actions()->validate( $this->json( 'news', true ) );
        self::assertFalse( $answer['ok'] );
        $hits = array_filter( $answer['findings'], static function ( $f ) { return $f['target_type'] === 'stage' && $f['target_id'] === 'lost'; } );
        self::assertNotSame( array(), $hits );
        self::assertNotSame( '', reset( $hits )['text'] );
    }

    public function testValidateOfAGoodDefinitionIsOk(): void
    {
        $answer = $this->actions()->validate( $this->json() );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( array(), $answer['findings'] );
    }

    public function testNonObjectJsonIsAnError(): void
    {
        $answer = $this->actions()->save( '[1,2]', 5 );
        self::assertFalse( $answer['ok'] );
        self::assertNotSame( '', $answer['error'] );
    }

    public function testSaveStoresDraftEvenWithFindingsAndNamesVersion(): void
    {
        $actions = $this->actions();
        $this->store->findings = array( new expWorkflowFinding( 'stage', 'lost', 'orphan_stage', array( 'id' => 'lost' ) ) );
        $answer = $actions->save( $this->json(), 5 );
        self::assertTrue( $answer['ok'] );
        self::assertSame( 1, $answer['version'] );
        self::assertSame( 'lost', $answer['findings'][0]['target_id'] );
        self::assertStringContainsString( '"%id":"lost"', $answer['findings'][0]['text'] );
    }

    public function testPublishRefusedWithFindingsAndUnknownVersionIsAnError(): void
    {
        $actions = $this->actions();
        $actions->save( $this->json(), 5 );
        $this->store->findings = array( new expWorkflowFinding( 'stage', 'lost', 'orphan_stage', array( 'id' => 'lost' ) ) );
        self::assertFalse( $actions->publish( 'news', 1 )['ok'] );
        self::assertSame( 'draft', $this->store->rows['news'][1]['status'] );
        $this->store->findings = array();
        self::assertTrue( $actions->publish( 'news', 1 )['ok'] );
        $answer = $actions->publish( 'news', 9 );
        self::assertFalse( $answer['ok'] );
        self::assertNotSame( '', $answer['error'] );
    }

    public function testDuplicateMakesDraftOneOfTheNewIdentifierAndRefusesClash(): void
    {
        $actions = $this->actions();
        $actions->save( $this->json(), 5 );
        $actions->save( $this->json(), 5 );
        $answer = $actions->duplicate( 'news', 'news_copy', 5 );
        self::assertTrue( $answer['ok'] );
        self::assertSame( array( 'identifier' => 'news_copy', 'version' => 1 ), array( 'identifier' => $answer['identifier'], 'version' => $answer['version'] ) );
        self::assertSame( 'news_copy', json_decode( $this->store->rows['news_copy'][1]['body'], true )['identifier'] );
        self::assertFalse( $actions->duplicate( 'news', 'news_copy', 5 )['ok'] );
        self::assertFalse( $actions->duplicate( 'missing', 'other', 5 )['ok'] );
    }

    public function testArchiveNeedsAPublishedVersion(): void
    {
        $actions = $this->actions();
        $actions->save( $this->json(), 5 );
        self::assertFalse( $actions->archive( 'news' )['ok'] );
        $actions->publish( 'news', 1 );
        self::assertTrue( $actions->archive( 'news' )['ok'] );
        self::assertSame( 'archived', $this->store->rows['news'][1]['status'] );
    }

    public function testDeleteDraftRemovesOnlyADraftBesideAnotherVersion(): void
    {
        $actions = $this->actions();
        $actions->save( $this->json(), 5 );
        self::assertFalse( $actions->deleteDraft( 'news', 1 )['ok'], 'the only version' );
        $actions->save( $this->json(), 5 );
        $actions->publish( 'news', 1 );
        self::assertFalse( $actions->deleteDraft( 'news', 1 )['ok'], 'published' );
        self::assertNotSame( '', $actions->deleteDraft( 'news', 1 )['error'] );
        self::assertTrue( $actions->deleteDraft( 'news', 2 )['ok'] );
        self::assertArrayNotHasKey( 2, $this->store->rows['news'] );
    }

    public function testMoveReportsRefusedInstances(): void
    {
        $refused = array( array( 'id' => 7, 'stage' => 'old', 'reason' => 'stage_removed' ) );
        $answer = $this->actions( array( 'moved' => array( 3 ), 'refused' => $refused ) )->move( 'news', '2', 5 );
        self::assertSame( array( 'news', 2, 5 ), $this->moved );
        self::assertFalse( $answer['ok'] );
        self::assertSame( $refused, $answer['refused'] );
        self::assertSame( array( 3 ), $answer['moved'] );
        self::assertNotSame( '', $answer['error'] );
        self::assertTrue( $this->actions()->move( 'news', 2, 5 )['ok'] );
    }

    public function testMoveToMissingVersionIsAnError(): void
    {
        $actions = new expWorkflowDesignActions( new expWorkflowFakeDefinitionStore(), new expWorkflowArrayEnvironment(),
            static function () { throw new InvalidArgumentException( 'no version' ); }, static function ( $k ) { return $k; } );
        $answer = $actions->move( 'news', 9, 5 );
        self::assertFalse( $answer['ok'] );
        self::assertNotSame( '', $answer['error'] );
    }

    private function testRunActions( &$runner, int $objectId = 42 ): expWorkflowDesignActions
    {
        $runner = new class {
            public $calls = array();
            public $throw = false;
            public function run( $definition, $objectID, array $path, $tester )
            {
                if ( $this->throw )
                    throw new RuntimeException( 'secret detail' );
                $this->calls[] = array( $definition->identifier(), $objectID, $path, $tester );
                return array( 'stage' => 'live', 'steps' => array( array( 'transition' => 'go', 'from' => 'draft', 'to' => 'live', 'actions' => array(), 'timers' => array() ) ) );
            }
        };
        $translate = static function ( $key ) { return $key; };
        return new expWorkflowDesignActions( new expWorkflowFakeDefinitionStore(), new expWorkflowArrayEnvironment(),
            static function () { return array(); }, $translate, null, $runner, static function ( $node ) use ( $objectId ) { return (int) $node === 7 ? $objectId : 0; } );
    }

    public function testTestRunResolvesTheNodeAndPassesTheUnsavedDefinitionAndPath(): void
    {
        $actions = $this->testRunActions( $runner );
        $answer = $actions->testRun( $this->json( 'unsaved' ), '7', '["go"]', 'tester' );
        self::assertTrue( $answer['ok'] );
        self::assertSame( 'live', $answer['result']['stage'] );
        self::assertSame( array( array( 'unsaved', 42, array( 'go' ), 'tester' ) ), $runner->calls );
    }

    public function testTestRunRefusesBadInputWithTranslatedErrors(): void
    {
        $actions = $this->testRunActions( $runner );
        foreach ( array( array( 'nope', '7', '[]' ), array( $this->json(), '8', '[]' ), array( $this->json(), '7', 'x' ), array( $this->json(), '7', '[["a"]]' ) ) as $args )
        {
            $answer = $actions->testRun( $args[0], $args[1], $args[2], 'tester' );
            self::assertFalse( $answer['ok'] );
            self::assertNotSame( '', $answer['error'] );
        }
        self::assertSame( array(), $runner->calls );
    }

    public function testTestRunDoesNotLeakAnException(): void
    {
        $actions = $this->testRunActions( $runner );
        $runner->throw = true;
        $answer = $actions->testRun( $this->json(), '7', '[]', 'tester' );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'The request failed.', $answer['error'] );
        self::assertStringNotContainsString( 'secret', json_encode( $answer ) );
    }
}
