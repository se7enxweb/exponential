<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowListModel::build() on plain arrays: published version, bindings, count per stage, older instances.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowListModelBuildTest extends TestCase
{
    public function testPublishedBindingsAndCountsPerStage(): void
    {
        $versions = array(
            array( 'id' => 12, 'identifier' => 'news', 'def_version' => 3, 'status' => 'draft', 'name' => 'News article' ),
            array( 'id' => 11, 'identifier' => 'news', 'def_version' => 2, 'status' => 'published', 'name' => 'News article' ),
            array( 'id' => 10, 'identifier' => 'news', 'def_version' => 1, 'status' => 'archived', 'name' => 'News article' ),
            array( 'id' => 20, 'identifier' => 'other', 'def_version' => 1, 'status' => 'draft', 'name' => 'Other' ),
        );
        $rules = array(
            new expWorkflowBinding( array( 'id' => 1, 'definition' => 'news', 'class' => 'article', 'subtree' => '/1/2/' ) ),
            new expWorkflowBinding( array( 'id' => 2, 'definition' => 'gone', 'class' => '*' ) ),
        );
        $counts = array(
            array( 'definition_id' => 11, 'stage' => 'review', 'n' => '2' ),
            array( 'definition_id' => 11, 'stage' => 'draft', 'n' => '1' ),
            array( 'definition_id' => 10, 'stage' => 'review', 'n' => '4' ),
        );
        $rows = expWorkflowListModel::build( $versions, $rules, $counts );

        $this->assertCount( 2, $rows );
        $news = $rows[0];
        $this->assertSame( 2, $news['published'] );
        $this->assertSame( 3, $news['newest'] );
        $this->assertSame( array( 'article /1/2/' ), $news['bindings'] );
        $this->assertSame( array( array( 'stage' => 'review', 'name' => 'review', 'count' => 2 ), array( 'stage' => 'draft', 'name' => 'draft', 'count' => 1 ) ), $news['stages'] );
        $this->assertSame( 4, $news['older'] );
        $this->assertNull( $rows[1]['published'] );
        $this->assertSame( 0, $rows[1]['older'] );
    }

    public function testStageNameIsShownAndFallsBackToTheId(): void
    {
        $versions = array( array( 'id' => 11, 'identifier' => 'news', 'def_version' => 2, 'status' => 'published', 'name' => 'News' ) );
        $counts = array(
            array( 'definition_id' => 11, 'stage' => 'review', 'n' => '1' ),
            array( 'definition_id' => 11, 'stage' => 'gone', 'n' => '2' ),
        );
        $names = array( 11 => array( 'review' => 'In review' ) );
        $rows = expWorkflowListModel::build( $versions, array(), $counts, $names );

        $this->assertSame( array(
            array( 'stage' => 'review', 'name' => 'In review', 'count' => 1 ),
            array( 'stage' => 'gone', 'name' => 'gone', 'count' => 2 ),
        ), $rows[0]['stages'] );
    }
}
