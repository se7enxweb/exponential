<?php
/**
 * exphelp/viewer folds a long page (Exponential\View\Kernel\Exphelp\Viewer::folded(), [ViewerSettings] in exphelp.ini):
 * the 6.0.15 changelog has 720 sections and was 2.6 MB of HTML that a phone laid out for 13 s before it answered.
 *
 * - FOLD-01: a page with more h2 sections than FoldSectionsAbove gets the content after each top-level h2, from the
 *   (OpenSections + 1)th on, in <div class="a4-help-section" id="<heading id>-section" hidden="until-found">; the
 *   headings stay outside (the table of contents and links point at them); nothing of the text is lost or moved.
 * - FOLD-02: the table of contents of a folded page keeps its h2 entries.
 * - FOLD-03: a short page, FoldSectionsAbove=0, and a page with an h2 inside a list or a quote are left as they are.
 *
 * DB-less. Run: php vendor/bin/phpunit tests/tests/kernel/classes/help/expHelpViewerFoldedLongPageTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expHelpViewerFoldedLongPageTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        if ( !class_exists( 'Exponential\\View\\Kernel\\Exphelp\\Viewer' ) )
            require_once __DIR__ . '/../../../../../kernel/private/classes/views/exphelp/viewer.php';
    }

    private static function page( $sections )
    {
        $html = '<div class="a4-help-body"><h1 id="t" class="a4-help-h">T</h1><p>intro</p>';
        $toc = array( array( 'level' => 1, 'text' => 'T', 'anchor' => 't' ) );
        for ( $i = 1; $i <= $sections; $i++ )
        {
            $html .= '<h2 id="s' . $i . '" class="a4-help-h">S' . $i . ' <a class="a4-help-anchor" href="#s' . $i . '">#</a></h2>'
                   . '<p>text ' . $i . '</p><ul><li>item ' . $i . '</li></ul><h3 id="d' . $i . '">D' . $i . '</h3><div class="a4-help-code"><pre><code>x</code></pre></div>';
            $toc[] = array( 'level' => 2, 'text' => 'S' . $i, 'anchor' => 's' . $i );
            $toc[] = array( 'level' => 3, 'text' => 'D' . $i, 'anchor' => 'd' . $i );
        }
        return array( $html . '</div>', $toc );
    }

    /** FOLD-01, FOLD-02 */
    public function testLongPageFoldsAfterTheOpenSections()
    {
        list( $html, $toc ) = self::page( 6 );
        $r = Exponential\View\Kernel\Exphelp\Viewer::folded( $html, $toc, 5, 2 );
        $this->assertTrue( $r['folded'] );
        $this->assertSame( 4, substr_count( $r['html'], 'hidden="until-found"' ) );
        $this->assertStringContainsString( '</h2><div class="a4-help-section" id="s3-section" hidden="until-found"><p>text 3</p>', $r['html'] );
        $this->assertStringNotContainsString( 'id="s2-section"', $r['html'] );
        $this->assertStringEndsWith( '<div class="a4-help-code"><pre><code>x</code></pre></div></div></div>', $r['html'] );
        $this->assertSame( strip_tags( $html ), strip_tags( $r['html'] ), 'no text lost or moved' );
        $this->assertSame( substr_count( $html, '<div' ) + 4, substr_count( $r['html'], '<div' ) );
        $this->assertSame( substr_count( $r['html'], '<div' ), substr_count( $r['html'], '</div>' ) );
        $this->assertSame( array( 1, 2, 2, 2, 2, 2, 2 ), array_map( function ( $e ) { return $e['level']; }, $r['toc'] ) );
    }

    /** FOLD-03 */
    public function testShortOrNestedPagesStayAsTheyAre()
    {
        list( $html, $toc ) = self::page( 5 );
        $this->assertFalse( Exponential\View\Kernel\Exphelp\Viewer::folded( $html, $toc, 5, 2 )['folded'] );
        list( $html, $toc ) = self::page( 8 );
        $this->assertFalse( Exponential\View\Kernel\Exphelp\Viewer::folded( $html, $toc, 0, 2 )['folded'] );
        $nested = str_replace( '<h2 id="s4"', '<blockquote><h2 id="s4"', $html );
        $nested = str_replace( '<p>text 4</p>', '<p>text 4</p></blockquote>', $nested );
        $r = Exponential\View\Kernel\Exphelp\Viewer::folded( $nested, $toc, 5, 2 );
        $this->assertFalse( $r['folded'] );
        $this->assertSame( $nested, $r['html'] );
        $this->assertSame( $toc, $r['toc'] );
    }
}
