<?php
/**
 * The markup of the version comparison in content/history (admin4): the inline block #diffview, the side-by-side
 * block with an old and a new column for two versions in the same language, the table of two languages with the marks
 * "identical" and "shared by all languages", and the refusal for a language a version does not have. No script, no
 * style attribute, every string in the context design/admin/content/history. Checked on the files alone (no database).
 *
 * Run: php vendor/bin/phpunit tests/tests/design/AdminContentHistoryCompareTest.php
 *
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';
require_once __DIR__ . '/AdminNodeBinary.php';

class AdminContentHistoryCompareTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 3 );
    }

    /** @return string[] path => contents of the templates of the comparison */
    private static function templates()
    {
        $files = array(
            'design/admin4/templates/content/history.tpl',
            'design/admin4/templates/content/history_access_messages.tpl',
            'design/standard/templates/content/history_compare_side.tpl',
            'design/standard/templates/content/history_compare_languages.tpl',
        );
        $result = array();
        foreach ( $files as $file )
        {
            $result[$file] = AdminFiles::read( self::root() . '/' . $file );
        }
        return $result;
    }

    public function testInlineBlockStaysAndIsVisible()
    {
        $tpl = self::templates();
        $history = $tpl['design/admin4/templates/content/history.tpl'];
        $this->assertStringContainsString( 'id="diffview"', $history );
        $this->assertMatchesRegularExpression( '#<div id="diffview"[^>]*>#', $history );
        $this->assertDoesNotMatchRegularExpression( '#<div id="diffview"[^>]*hidden#', $history, 'the inline markup is shown without a script' );
        $this->assertStringContainsString( 'attribute_diff_gui', $history );
    }

    public function testSideBySideBlockHasTwoColumns()
    {
        $tpl = self::templates();
        $side = $tpl['design/standard/templates/content/history_compare_side.tpl'];
        $this->assertStringContainsString( 'data-side="old"', $side );
        $this->assertStringContainsString( 'data-side="new"', $side );
        $this->assertStringContainsString( 'status, 2', $side, 'the old column leaves the added entries out' );
        $this->assertStringContainsString( 'status, 1', $side, 'the new column leaves the removed entries out' );
        $this->assertStringContainsString( 'old_content', $side );
        $this->assertStringContainsString( 'new_content', $side );
        $this->assertStringContainsString( 'This field is shown in the inline layout only.', $side, 'other shapes: one column and a note' );

        $history = $tpl['design/admin4/templates/content/history.tpl'];
        $this->assertStringContainsString( 'history_compare_side.tpl', $history );
        $this->assertMatchesRegularExpression( '#<div class="a4-content-history-sidebyside"[^>]*\bhidden\b#', $history,
            'for two versions in the same language the side-by-side block is hidden until the script shows it' );
    }

    public function testLanguagesTableHasTheMarks()
    {
        $tpl = self::templates();
        $table = $tpl['design/standard/templates/content/history_compare_languages.tpl'];
        $this->assertStringContainsString( '<table', $table );
        $this->assertStringContainsString( '.identical', $table );
        $this->assertStringContainsString( '.translatable', $table );
        $this->assertStringContainsString( 'Identical in both languages', $table );
        $this->assertStringContainsString( 'Shared by all languages', $table );
        $this->assertStringContainsString( 'attribute_view_gui', $table );
        $this->assertStringContainsString( 'Not in this version', $table );

        $history = $tpl['design/admin4/templates/content/history.tpl'];
        $this->assertStringContainsString( 'history_compare_languages.tpl', $history );
        $this->assertStringContainsString( 'compare_layout', $history );
        $this->assertStringContainsString( 'compare_fields', $history );
    }

    public function testRefusalNamesVersionAndLanguage()
    {
        $tpl = self::templates();
        $messages = $tpl['design/admin4/templates/content/history_access_messages.tpl'];
        $this->assertStringContainsString( "match='diff-language'", $messages );
        $this->assertStringContainsString( "refused.language|implode", $messages );
        $this->assertStringContainsString( "refused.reason", $messages );
        $this->assertStringContainsString( 'language-denied', $messages );
        $this->assertStringContainsString( 'The versions were not compared', $messages );
    }

    public function testNoScriptAndNoStyleAttribute()
    {
        foreach ( self::templates() as $path => $contents )
        {
            $this->assertStringNotContainsString( '<script', $contents, "$path has no inline script" );
            $this->assertDoesNotMatchRegularExpression( '#\sstyle\s*=#i', $contents, "$path has no style attribute" );
        }
    }

    public function testEveryNewStringIsInTheHistoryContext()
    {
        $tpl = self::templates();
        // the parts carry nothing but strings of the page
        foreach ( array( 'history_compare_side.tpl', 'history_compare_languages.tpl' ) as $part )
        {
            $contents = $tpl['design/standard/templates/content/' . $part];
            preg_match_all( "#'([^']+)'\\s*\\|\\s*i18n\\(\\s*'([^']+)'#", $contents, $matches, PREG_SET_ORDER );
            $this->assertNotEmpty( $matches );
            foreach ( $matches as $match )
            {
                $this->assertSame( 'design/admin/content/history', $match[2], "$part: the string '{$match[1]}' is in the context of the page" );
            }
            $this->assertSame( substr_count( $contents, '|i18n(' ), count( $matches ), "$part: every i18n call has a literal string and context" );
        }
        $new = array(
            'design/admin4/templates/content/history.tpl' => array(
                'The two languages are shown next to each other, without marking words.' ),
            'design/admin4/templates/content/history_access_messages.tpl' => array(
                'You may not read the language %2 of version %1.', 'Version %1 does not have the language %2.' ),
        );
        foreach ( $new as $path => $strings )
        {
            foreach ( $strings as $string )
            {
                $this->assertStringContainsString( "'" . $string . "'|i18n( 'design/admin/content/history'", $tpl[$path], "$path: '$string'" );
            }
        }
    }

    /** The JSON lines a harness of js/ printed, by case name */
    private function harness( $script, $file )
    {
        $node = AdminNodeBinary::require();
        $out = (string)shell_exec( escapeshellarg( $node ) . ' ' . escapeshellarg( __DIR__ . "/js/$script" ) . ' '
                                   . escapeshellarg( self::root() . "/$file" ) . ' 2>&1' );
        $cases = array();
        foreach ( array_filter( explode( "\n", $out ) ) as $line )
        {
            $row = json_decode( $line, true );
            $this->assertIsArray( $row, "the harness ran: $out" );
            $cases[$row['name']] = $row;
        }
        return $cases;
    }

    /** Without script the comparison stays inline: the columns and the list of modes are hidden in the markup */
    public function testWithoutScriptOnlyTheInlineMarkupShows()
    {
        $tpl = AdminFiles::read( self::root() . '/design/admin4/templates/content/history.tpl' );
        $this->assertMatchesRegularExpression( '/<ul class="[^"]*a4-content-history-js-only[^"]*" id="history-diff-modes" hidden>/', $tpl );
        $this->assertMatchesRegularExpression( '/<div class="a4-content-history-sidebyside" hidden>/', $tpl );
        $this->assertMatchesRegularExpression( '/<div class="attribute-view-diff">/', $tpl );
        $this->assertDoesNotMatchRegularExpression( '/<div class="attribute-view-diff"[^>]*hidden/', $tpl );
        $this->assertMatchesRegularExpression( '/<div id="diffview" class="inlinechanges">/', $tpl );
        $this->assertStringContainsString( 'data-mode="sidebyside" aria-pressed="false">{\'Side by side\'|i18n( \'design/admin/content/history\' )}', $tpl );
    }

    /** The script offers the side-by-side mode, and every other mode takes it back */
    public function testTheSideBySideModeSwitchesTheColumnsAndTheInlineMarkup()
    {
        $c = $this->harness( 'content_history_layout.js', 'design/admin4/javascript/page/content_history.js' );
        $modes = array( 'inlinechanges', 'blockchanges', 'previous', 'latest', 'sidebyside' );
        $this->assertFalse( $c['loaded']['modesHidden'], 'the list of modes appears with script' );
        $this->assertTrue( $c['loaded']['sideHidden'] );
        $this->assertFalse( $c['loaded']['inlineHidden'] );

        $side = $c['sidebyside'];
        $this->assertSame( 'sidebyside', $side['viewClass'] );
        $this->assertFalse( $side['sideHidden'], 'the columns show' );
        $this->assertTrue( $side['inlineHidden'], 'the inline markup of that field is hidden' );
        $this->assertFalse( $side['loneInlineHidden'], 'a field without columns keeps its inline markup' );
        $this->assertSame( array( 'false', 'false', 'false', 'false', 'true' ), $side['pressed'] );
        $this->assertSame( array( false, false, false, false, true ), $side['current'] );

        foreach ( array( 'blockchanges', 'inlinechanges' ) as $mode )
        {
            $row = $c[$mode];
            $this->assertSame( $mode, $row['viewClass'] );
            $this->assertTrue( $row['sideHidden'], "$mode: the columns are hidden again" );
            $this->assertFalse( $row['inlineHidden'], "$mode: the inline markup shows" );
            $this->assertSame( count( $modes ), count( $row['pressed'] ) );
            $this->assertSame( 1, count( array_keys( $row['pressed'], 'true', true ) ), $mode );
            $this->assertSame( 'true', $row['pressed'][array_search( $mode, $modes, true )], $mode );
        }
    }

    /** A comparison of two languages has no list of modes: the script changes nothing */
    public function testTheLanguageComparisonIsLeftAlone()
    {
        $c = $this->harness( 'content_history_layout.js', 'design/admin4/javascript/page/content_history.js' );
        $this->assertSame( '', $c['languages']['error'] );
        $this->assertSame( 'languages', $c['languages']['viewClass'] );
        $this->assertSame( 0, $c['languages']['hidden'] );
    }

    /** A language select per side, named for the controller, next to the old field names (D7) */
    public function testTheFormHasAVersionAndALanguagePerSide()
    {
        $tpl = AdminFiles::read( self::root() . '/design/admin4/templates/content/history.tpl' );
        foreach ( array( 'FromVersion', 'ToVersion', 'FromLanguage', 'ToLanguage', 'Language', 'DiffButton' ) as $name )
        {
            $this->assertMatchesRegularExpression( '/name="' . $name . '"/', $tpl, "the field $name is posted" );
        }
        $this->assertMatchesRegularExpression( '/<input type="hidden" name="Language"/', $tpl, 'the old field stays, no longer a visible select' );
        $this->assertSame( 2, substr_count( $tpl, 'data-language-select=' ), 'both version selects name their language select' );
        $this->assertStringContainsString( 'data-languages="', $tpl, 'the options carry the languages of their version' );
        foreach ( array( 'Language of the older version', 'Language of the newer version' ) as $string )
        {
            $this->assertStringContainsString( "'" . $string . "'|i18n( 'design/admin/content/history' )", $tpl );
        }
    }

    /** Each language select lists what the version chosen on its side has; a version without a list offers all */
    public function testTheScriptFiltersTheLanguagesPerVersion()
    {
        $c = $this->harness( 'content_history_layout.js', 'design/admin4/javascript/page/content_history.js' );
        $this->assertSame( array( false, false ), $c['filterLoaded']['from']['disabled'] );
        $this->assertSame( array( false, true ), $c['filterLoaded']['to']['disabled'], 'the newer side has only German' );
        $this->assertSame( 'de-DE', $c['filterLoaded']['to']['value'], 'a language the version lacks is replaced' );
        $this->assertSame( array( false, true ), $c['filterVersion2']['from']['disabled'] );
        $this->assertSame( 'de-DE', $c['filterVersion2']['from']['value'] );
        $this->assertSame( array( false, false ), $c['filterNoList']['from']['disabled'], 'no list: every language of the object' );
    }

    /** admin, admin3 and standard keep the single Language select and only point to admin4 for two languages (D9) */
    public function testOlderDesignsShowOnlyANoticeForTwoLanguages()
    {
        $notice = 'Comparing two translations is available in the admin4 design.';
        foreach ( array( 'admin' => 'design/admin/content/history', 'admin3' => 'design/admin/content/history', 'standard' => 'design/standard/content/history' ) as $design => $context )
        {
            $tpl = AdminFiles::read( self::root() . "/design/$design/templates/content/history.tpl" );
            $this->assertStringContainsString( "'$notice'|i18n( '$context' )", $tpl, $design );
            $this->assertMatchesRegularExpression( "/\\{if eq\\( first_set\\( \\\$compare_layout, '' \\), 'languages' \\)\\}\\s*(?:<[a-z]+[^>]*>)+\\{'" . preg_quote( $notice, '/' ) . "'/", $tpl, "$design: the notice is guarded by compare_layout" );
            $this->assertSame( substr_count( $tpl, 'compare_layout' ), substr_count( $tpl, 'first_set( $compare_layout' ), "$design: compare_layout is never read unprotected" );
        }
    }
}
