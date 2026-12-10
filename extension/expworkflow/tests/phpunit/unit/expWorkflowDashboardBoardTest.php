<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowDashboardBoard on plain data: filters from GET, board and column model, cards, paging, template wiring.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowDashboardBoardTest extends TestCase
{
    private function definitions(): array
    {
        return array(
            array( 'identifier' => 'news', 'name' => 'News', 'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting', 'color' => '#A53B3B' ) ) ),
            array( 'identifier' => 'other', 'name' => 'Other', 'stages' => array( array( 'id' => 'one', 'name' => 'One', 'kind' => 'waiting' ) ) ),
        );
    }

    private function card( int $n, int $due = 0 ): array
    {
        return array( 'id' => $n, 'uuid' => 'u' . $n, 'stage' => 'review', 'name' => 'Card ' . $n, 'class' => 'article', 'author_id' => 5, 'node_id' => 40 + $n,
                      'object_id' => 60 + $n, 'version' => 3, 'language' => 'ger-DE', 'comments' => 2, 'entered' => 0, 'modified' => 4321, 'in_stage' => 90061, 'next_due' => $due, 'assignees' => array( 6 ), 'votes' => array() );
    }

    private function build( callable $fetch, array $filters = array(), array $pages = array(), int $now = 1000, bool $ownVote = false ): array
    {
        $transitions = static function ( $card ) use ( $ownVote ) {
            return array( array( 'id' => 'approve', 'name' => 'Approve', 'to' => 'published', 'comment' => 'none', 'votes' => 1, 'needed' => 2, 'ownVote' => $ownVote ),
                          array( 'id' => 'reject', 'name' => 'Reject', 'to' => 'draft', 'comment' => 'required', 'votes' => 0, 'needed' => 0, 'ownVote' => false ) );
        };
        $names = static function ( $ids ) { return array( 5 => 'Ann', 6 => 'Bob Lee' ); };
        return expWorkflowDashboardBoard::build( $this->definitions(), $filters + expWorkflowDashboardBoard::filters( array() ), $pages, $fetch, $transitions, $names, 7, $now );
    }

    public function testFiltersAreWhitelisted(): void
    {
        $f = expWorkflowDashboardBoard::filters( array( 'class' => 'article', 'subtree' => '/1/2/', 'language' => 'eng-GB', 'mine' => '1', 'overdue' => '1', 'workflow' => 'news' ) );
        $this->assertSame( array( 'workflow' => 'news', 'class' => 'article', 'subtree' => '/1/2/', 'language' => 'eng-GB', 'mine' => true, 'overdue' => true ), $f );
        $bad = expWorkflowDashboardBoard::filters( array( 'class' => "a' OR 1=1", 'subtree' => '/1/2/%', 'language' => 'en', 'workflow' => array( 'x' ), 'mine' => '' ) );
        $this->assertSame( array( 'workflow' => '', 'class' => '', 'subtree' => '', 'language' => '', 'mine' => false, 'overdue' => false ), $bad );
    }

    public function testPageOfIsAtLeastOne(): void
    {
        $this->assertSame( 3, expWorkflowDashboardBoard::pageOf( array( 'page' => array( 'news' => array( 'review' => '3' ) ) ), 'news', 'review' ) );
        $this->assertSame( 1, expWorkflowDashboardBoard::pageOf( array( 'page' => array( 'news' => array( 'review' => '-4' ) ) ), 'news', 'review' ) );
        $this->assertSame( 1, expWorkflowDashboardBoard::pageOf( array( 'page' => 'x' ), 'news', 'review' ) );
    }

    public function testDuration(): void
    {
        $this->assertSame( array( 'days' => 1, 'hours' => 1, 'minutes' => 1 ), expWorkflowDashboardBoard::duration( 90061 ) );
        $this->assertSame( array( 'days' => 0, 'hours' => 0, 'minutes' => 0 ), expWorkflowDashboardBoard::duration( -5 ) );
    }

    public function testBoardPerDefinitionColumnPerStageWithCardFields(): void
    {
        $seen = array();
        $boards = $this->build( function ( $r ) use ( &$seen ) { $seen[] = $r; return array( 'total' => 1, 'page' => 1, 'pageSize' => 20, 'cards' => $r['stage'] === 'review' ? array( $this->card( 1, 500 ) ) : array() ); } );
        $this->assertSame( array( 'news', 'other' ), array_column( $boards, 'identifier' ) );
        $this->assertSame( array( 'draft', 'review' ), array_column( $boards[0]['columns'], 'stage' ) );
        $this->assertCount( 3, $seen );
        $card = $boards[0]['columns'][1]['cards'][0];
        $this->assertSame( 4321, $card['modified'] );
        $this->assertSame( 'Ann', $card['author'] );
        $this->assertSame( array( 'Bob Lee' ), $card['assignees'] );
        $this->assertSame( array( array( 'name' => 'Bob Lee', 'initials' => 'BL' ) ), $card['avatars'] );
        $this->assertSame( array( 61, 3, 'ger-DE', 2 ), array( $card['object_id'], $card['version'], $card['language'], $card['comments'] ) );
        $this->assertSame( array( array( 'id' => 'approve', 'to' => 'published', 'comment' => false ), array( 'id' => 'reject', 'to' => 'draft', 'comment' => true ) ), $card['moves'] );
        $this->assertSame( array( -1, 3 ), array_column( $boards[0]['columns'], 'swatch' ) );
        $this->assertSame( 2, $boards[0]['total'] );
        $this->assertSame( array( 'days' => 1, 'hours' => 1, 'minutes' => 1 ), $card['inStage'] );
        $this->assertTrue( $card['overdue'] );
        $this->assertSame( array( array( 'id' => 'approve', 'name' => 'Approve', 'to' => 'published', 'needsComment' => false, 'voted' => false ),
                                  array( 'id' => 'reject', 'name' => 'Reject', 'to' => 'draft', 'needsComment' => true, 'voted' => false ) ), $card['transitions'] );
        $this->assertSame( array( array( 'id' => 'approve', 'name' => 'Approve', 'votes' => 1, 'needed' => 2 ) ), $card['votes'] );
    }

    public function testTransitionTheViewerVotedForIsMarkedAndNotADropTarget(): void
    {
        $boards = $this->build( function ( $r ) { return array( 'total' => 1, 'page' => 1, 'pageSize' => 20, 'cards' => $r['stage'] === 'review' ? array( $this->card( 1 ) ) : array() ); },
            array(), array(), 1000, true );
        $card = $boards[0]['columns'][1]['cards'][0];
        $this->assertTrue( $card['transitions'][0]['voted'] );
        $this->assertSame( array( 'reject' ), array_column( $card['moves'], 'id' ) );
    }

    public function testFilterReachesTheQueryAndMineIsTheViewer(): void
    {
        $seen = array();
        $this->build( function ( $r ) use ( &$seen ) { $seen[] = $r; return array( 'total' => 0, 'page' => 1, 'pageSize' => 20, 'cards' => array() ); },
            array( 'class' => 'article', 'mine' => true, 'overdue' => true, 'workflow' => 'other' ) );
        $this->assertCount( 1, $seen );
        $this->assertSame( 'other', $seen[0]['definition'] );
        $this->assertSame( 7, $seen[0]['assignee'] );
        $this->assertSame( 'article', $seen[0]['class'] );
        $this->assertTrue( $seen[0]['overdue'] );
        $this->assertArrayNotHasKey( 'userId', $seen[0] );
        $this->assertArrayNotHasKey( 'limitations', $seen[0] );
    }

    public function testPagingLinksAndClampingOfAPageBeyondTheEnd(): void
    {
        $calls = array();
        $boards = $this->build( function ( $r ) use ( &$calls ) { $calls[] = $r['page']; return array( 'total' => 45, 'page' => $r['page'], 'pageSize' => 20, 'cards' => array() ); },
            array( 'workflow' => 'other', 'class' => 'article' ), array( 'other' => array( 'one' => 9 ) ) );
        $col = $boards[0]['columns'][0];
        $this->assertSame( array( 9, 3 ), $calls );
        $this->assertSame( 3, $col['pages'] );
        $this->assertSame( 3, $col['page'] );
        $this->assertSame( '', $col['next'] );
        $this->assertSame( 'workflow=other&class=article&page%5Bother%5D%5Bone%5D=2', $col['prev'] );
    }

    public function testQueryStringKeepsOtherColumnsPages(): void
    {
        $q = expWorkflowDashboardBoard::queryString( expWorkflowDashboardBoard::filters( array() ), array( 'news' => array( 'draft' => 2 ) ), 'news', 'review', 3 );
        $this->assertSame( 'page%5Bnews%5D%5Bdraft%5D=2&page%5Bnews%5D%5Breview%5D=3', $q );
    }

    public function testInitialsAndSwatches(): void
    {
        $this->assertSame( 'AL', expWorkflowDashboardBoard::initials( 'Ann Lee' ) );
        $this->assertSame( 'ÜS', expWorkflowDashboardBoard::initials( 'über  Schmidt' ) );
        $this->assertSame( 'B', expWorkflowDashboardBoard::initials( 'bob' ) );
        $this->assertSame( 'JD', expWorkflowDashboardBoard::initials( 'jane.m.doe' ) );
        $this->assertSame( '', expWorkflowDashboardBoard::initials( '  ' ) );
        $this->assertSame( 0, expWorkflowDashboardBoard::swatchOf( '#3b6ea5' ) );
        $this->assertSame( -1, expWorkflowDashboardBoard::swatchOf( '#123456' ) );
        $this->assertSame( -1, expWorkflowDashboardBoard::swatchOf( null ) );
    }

    /** The board's colour list is the editor's: a stage drawn in the editor has the same stripe on the board. */
    public function testSwatchesMatchTheEditor(): void
    {
        preg_match( '/var SWATCHES = \[([^\]]*)\];/', (string) file_get_contents( dirname( __DIR__, 3 ) . '/design/admin4/javascript/expworkflow_editor.js' ), $m );
        preg_match_all( "/'(#[0-9a-f]{6})'/", $m[1], $values );
        $this->assertSame( $values[1], expWorkflowDashboardBoard::SWATCHES );
    }

    /** The labels the template hands to expworkflow_board.js are the script's keys. */
    public function testBoardLabelsMatchScriptKeys(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/dashboard.tpl' );
        preg_match( '/\$board_labels = hash\((.*?)\)\s*\$filtered/s', $tpl, $block );
        preg_match_all( "/^\s*'(\w+)', '/m", $block[1], $given );
        preg_match( '/DEFAULT_LABELS = \{(.*?)\};/s', (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_board.js' ), $js );
        preg_match_all( '/^\s*(\w+):/m', $js[1], $keys );
        $a = $given[1];
        $b = $keys[1];
        sort( $a );
        sort( $b );
        $this->assertNotEmpty( $b );
        $this->assertSame( $b, $a );
    }

    /** Content without a node has no Workflow tab: the card offers the tab's cancel, under the same rule and confirmation. D:fix-workflow-security-hardening/4 */
    public function testCardOffersCancelPerCard(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/dashboard.tpl' );
        $this->assertMatchesRegularExpression( '/\{if \$card\.canCancel\}\s*<div class="expwf-cancel[^"]*">\s*<button type="button"[^>]*data-expwf-action="cancel" data-instance="\{\$card\.uuid\|wash\}"/', $tpl );
        foreach ( array( 'done_cancel', 'cancel_confirm', 'cancel_comment', 'cancel_yes', 'cancel_no' ) as $key )
            $this->assertStringContainsString( "'$key', ", $tpl );
        $module = (string) file_get_contents( $root . '/modules/expworkflow/dashboard.php' );
        $this->assertStringContainsString( "hasAccessTo( 'expworkflow', 'cancel' )", $module );
        $this->assertStringNotContainsString( "hasAccessTo( 'expworkflow', 'design' )", $module, 'design alone does not cancel' );
        $this->assertStringContainsString( '[\'canCancel\'] = $may', $module );
        $this->assertStringContainsString( 'expWorkflowPermission::canCancel(', $module );
    }

    public function testTemplateAndModuleWiring(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/dashboard.tpl' );
        $source = preg_replace( '/\{\*.*?\*\}/s', '', $tpl );
        $this->assertSame( 0, preg_match( '/<select\b|<script\b|\sstyle=|\bon[a-z]+\s*=/i', $source ) );
        // only a card with a transition the viewer may fire can be dragged, and it carries those transitions
        $this->assertStringContainsString( '{if $card.moves|count()} draggable="true" data-expwf-moves="{json_encode( $card.moves )|wash}"{/if}', $source );
        $this->assertStringContainsString( 'data-expwf-collapse', $source );
        foreach ( array( 'expworkflow_api.js', 'expworkflow_tab.js', 'expworkflow_tab_boot.js', 'expworkflow_board.js', 'expworkflow_board_boot.js' ) as $script )
        {
            $this->assertStringContainsString( $script, $tpl );
            $this->assertFileExists( $root . '/design/admin4/javascript/' . $script );
        }
        $this->assertStringContainsString( 'data-expwf-action="fire"', $tpl );
        $this->assertStringContainsString( 'data-modified="{$card.modified|int}"', $tpl );
        $this->assertStringContainsString( 'id="expwf-tab-result"', $tpl );
        $this->assertStringContainsString( 'method="get"', $tpl );
        $css = (string) file_get_contents( $root . '/design/admin4/stylesheets/expworkflow.css' );
        foreach ( array( 'expwf-columns', 'expwf-column', 'expwf-card', 'expwf-filters', 'expwf-paging', 'expwf-overdue', 'expwf-column-head',
                         'expwf-scroll-hint', 'expwf-avatar', 'expwf-card-ref' ) as $class )
        {
            $this->assertStringContainsString( $class, $source );
            $this->assertStringContainsString( '.' . $class, $css );
        }
        foreach ( array( 'expworkflow_board.js', 'expworkflow_board_boot.js' ) as $script )
        {
            $js = (string) file_get_contents( $root . '/design/admin4/javascript/' . $script );
            $this->assertSame( 0, preg_match( '/eval\(|new Function|innerHTML|cssText|setAttribute\(\s*["\']style|\.style\b|\bon[a-z]+\s*=/', $js ), $script );
        }
        $view = (string) file_get_contents( $root . '/modules/expworkflow/dashboard.php' );
        $this->assertStringContainsString( 'expWorkflowDashboardBoard::build', $view );
        $this->assertStringContainsString( '->page(', $view );
        $this->assertStringNotContainsString( 'limitations', $view );
    }
    public function testCardCarriesTheOperationText(): void
    {
        $card = $this->card( 1 ) + array( 'operation' => 'move', 'operation_args' => array( 'new_parent_node_id' => 12 ) );
        $fetch = static function ( $r ) use ( $card ) { return array( 'total' => 1, 'page' => 1, 'pageSize' => 20, 'cards' => $r['stage'] === 'review' && $r['definition'] === 'news' ? array( $card ) : array() ); };
        $transitions = static function () { return array(); };
        $names = static function () { return array(); };
        $text = static function ( $op, $args ) { return $op . ':' . $args['new_parent_node_id']; };
        $boards = expWorkflowDashboardBoard::build( $this->definitions(), expWorkflowDashboardBoard::filters( array() ), array(), $fetch, $transitions, $names, 7, 1000, $text );
        $this->assertSame( 'move:12', $boards[0]['columns'][1]['cards'][0]['operationText'] );
        $plain = $this->build( $fetch );
        $this->assertSame( '', $plain[0]['columns'][1]['cards'][0]['operationText'] );
    }

}
