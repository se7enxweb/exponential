<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowDefinitionTest extends TestCase
{
    private function minimal(): array
    {
        return array(
            'identifier' => 'news_article',
            'name' => 'News article',
            'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'published', 'by' => 'person', 'submit' => true ),
            ),
        );
    }

    public function testMinimalDefinitionIsParsed(): void
    {
        $definition = expWorkflowDefinition::fromJson( json_encode( $this->minimal() ) );
        self::assertSame( 'news_article', $definition->identifier() );
        self::assertSame( 'draft', $definition->start() );
        self::assertCount( 2, $definition->stages() );
        self::assertSame( 'submit', $definition->transitions()[0]['id'] );
        self::assertSame( 'published', $definition->stage( 'published' )['kind'] );
        self::assertNull( $definition->stage( 'missing' ) );
    }

    public function testLayoutIsKeptButIgnoredByWithoutLayout(): void
    {
        $a = $this->minimal();
        $b = $this->minimal();
        $a['layout'] = array( 'draft' => array( 20, 150 ) );
        $b['layout'] = array( 'draft' => array( 999, 1 ), 'published' => array( 5, 5 ) );
        $defA = new expWorkflowDefinition( $a );
        $defB = new expWorkflowDefinition( $b );

        self::assertSame( array( 'draft' => array( 20, 150 ) ), $defA->layout() );
        self::assertNotSame( $defA->toArray(), $defB->toArray() );
        self::assertSame( $defA->withoutLayout(), $defB->withoutLayout() );
    }

    public function testNewsArticleExampleRoundTrips(): void
    {
        $text = file_get_contents( dirname( __DIR__, 5 ) . '/openspec/handoff/expworkflow-16702-spec.md' );
        self::assertSame( 1, preg_match( '/```json\n(\{\n  "identifier": "news_article".*?\n\})\n```/s', $text, $m ) );
        $original = json_decode( $m[1], true );
        self::assertIsArray( $original );

        $definition = expWorkflowDefinition::fromJson( $m[1] );
        self::assertSame( $original, $definition->toArray() );
        self::assertSame( $original, expWorkflowDefinition::fromJson( $definition->toJson() )->toArray() );
        self::assertCount( 7, $definition->stages() );
        self::assertCount( 8, $definition->transitions() );
    }

    public function testMissingPartsBecomeEmptyValues(): void
    {
        $definition = new expWorkflowDefinition( array( 'stages' => 'nonsense', 'transitions' => array( 5, array( 'id' => 'x' ) ) ) );
        self::assertSame( '', $definition->identifier() );
        self::assertSame( array(), $definition->stages() );
        self::assertCount( 1, $definition->transitions() );
        self::assertSame( array(), $definition->layout() );
    }

    public function testEmptyLayoutObjectSurvivesToJson(): void
    {
        $json = '{"identifier":"a","layout":{}}';
        self::assertSame( $json, expWorkflowDefinition::fromJson( $json )->toJson() );
    }

    public function testNonObjectJsonIsRefused(): void
    {
        $this->expectException( InvalidArgumentException::class );
        expWorkflowDefinition::fromJson( '[1,2]' );
    }

    public function testFindingToArray(): void
    {
        $finding = new expWorkflowFinding( expWorkflowFinding::TARGET_STAGE, 'review', 'unknown_kind', array( 'kind' => 'pending' ) );
        self::assertSame(
            array( 'target_type' => 'stage', 'target_id' => 'review', 'key' => 'unknown_kind', 'params' => array( 'kind' => 'pending' ) ),
            $finding->toArray()
        );
    }
}
