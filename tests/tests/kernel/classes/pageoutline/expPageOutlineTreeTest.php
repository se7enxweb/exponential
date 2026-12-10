<?php
/**
 * expPageOutlineTree: an OPML outline as the nested list items of the outline browser (/layout/set/outline/<path>),
 * and the rendered content made ready for it. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/pageoutline/expPageOutlineTreeTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expPageOutlineTreeTest extends PHPUnit\Framework\TestCase
{
    private static function opml( $body )
    {
        return '<?xml version="1.0" encoding="UTF-8"?><opml version="2.0"><head><title>t</title></head><body>' . $body . '</body></opml>';
    }

    public function testNodesWithChildrenAreDetailsAndLeavesAreRows()
    {
        $html = expPageOutlineTree::items( self::opml( '<outline text="A"><outline text="a1"/><outline text="a2"/></outline><outline text="B"/>' ) );
        $this->assertSame(
            '<li class="exp-outline__item"><details class="exp-outline__details"><summary class="exp-outline__row"><span class="exp-outline__text">A</span></summary>'
            . '<ul class="exp-outline__group"><li class="exp-outline__item"><div class="exp-outline__row"><span class="exp-outline__text">a1</span></div></li>'
            . '<li class="exp-outline__item"><div class="exp-outline__row"><span class="exp-outline__text">a2</span></div></li></ul></details></li>'
            . '<li class="exp-outline__item"><div class="exp-outline__row"><span class="exp-outline__text">B</span></div></li>',
            $html );
    }

    public function testLinksImagesAndDates()
    {
        $html = expPageOutlineTree::items( self::opml(
            '<outline text="Docs" type="link" url="https://example.com/docs" created="Thu, 19 Aug 2021 21:13:00 GMT"/>'
            . '<outline text="Image: Blue sky 2" type="link" url="https://example.com/var/storage/images/blue_sky-2.jpg"/>' ),
            array( 'date_format' => 'Y-m-d' ) );
        $this->assertStringContainsString( '<a class="exp-outline__link" href="https://example.com/docs">Docs</a>', $html );
        $this->assertStringContainsString( '<time class="exp-outline__date" datetime="2021-08-19T21:13:00+00:00">2021-08-1', $html );
        $this->assertStringContainsString( '<a class="exp-outline__link exp-outline__link--image" href="https://example.com/var/storage/images/blue_sky-2.jpg">Image: Blue sky 2</a>', $html );
    }

    public function testWhatARemovedDateLeavesIsTrimmed()
    {
        $html = expPageOutlineTree::items( self::opml( '<outline text="Newest on the show &#183;" created="Thu, 19 Aug 2021 21:13:00 GMT"/>' ) );
        $this->assertStringContainsString( '<span class="exp-outline__text">Newest on the show</span> <time', $html );
    }

    public function testEverythingIsEscapedAndUnsafeAddressesAreText()
    {
        $html = expPageOutlineTree::items( self::opml(
            '<outline text="&lt;b&gt;x&lt;/b&gt; &amp; &quot;y&quot;" type="link" url="javascript:alert(1)"/>'
            . '<outline text="q" type="link" url="https://e.com/?a=1&amp;b=&quot;2&quot;"/>' ) );
        $this->assertStringNotContainsString( 'javascript:', $html );
        $this->assertStringNotContainsString( '<b>', $html );
        $this->assertStringContainsString( '&lt;b&gt;x&lt;/b&gt; &amp; &quot;y&quot;', $html );
        $this->assertStringContainsString( 'href="https://e.com/?a=1&amp;b=&quot;2&quot;"', $html );
    }

    public function testSafeUrl()
    {
        $this->assertSame( 'https://e.com/', expPageOutlineTree::safeUrl( ' https://e.com/ ' ) );
        $this->assertSame( 'mailto:a@e.com', expPageOutlineTree::safeUrl( 'mailto:a@e.com' ) );
        $this->assertSame( '/about', expPageOutlineTree::safeUrl( '/about' ) );
        $this->assertSame( '#top', expPageOutlineTree::safeUrl( '#top' ) );
        $this->assertSame( '', expPageOutlineTree::safeUrl( '//evil.example/x' ) );
        $this->assertSame( '', expPageOutlineTree::safeUrl( 'data:text/html,x' ) );
        $this->assertSame( '', expPageOutlineTree::safeUrl( 'JavaScript:x' ) );
    }

    public function testDepthIsBounded()
    {
        $html = expPageOutlineTree::items( self::opml( '<outline text="1"><outline text="2"><outline text="3"><outline text="4"/></outline></outline></outline>' ),
                                           array( 'max_depth' => 2 ) );
        // 3 and 4 are listed side by side under 2
        $this->assertSame( 2, substr_count( $html, '<details' ) );
        $this->assertStringContainsString( '<span class="exp-outline__text">3</span></div></li><li class="exp-outline__item"><div class="exp-outline__row"><span class="exp-outline__text">4</span>', $html );
    }

    public function testTheOutlineOfRenderedContentIsTidied()
    {
        // through expPageOutline::build(), as the operator page_outline_tree does: the same items as OPML
        $html = expPageOutlineTree::items( expPageOutline::build(
            '<section><a href="/song"><img src="/t.jpg" alt=""></a><p><a href="/show">Show</a></p><p>Newest &middot; <time datetime="2026-12-09T21:00:12-08:00">2026/12/09</time></p><h2><a href="/song">Song</a></h2></section>'
            . '<p><img src="/var/storage/images/blue_sky-2.jpg"></p>', array( 'url' => 'https://e.com/' ) ) );
        $this->assertSame( 1, substr_count( $html, 'https://e.com/song' ) );
        $this->assertStringNotContainsString( '/t.jpg', $html );
        $this->assertMatchesRegularExpression( '#^<li class="exp-outline__item"><details class="exp-outline__details"><summary class="exp-outline__row"><a class="exp-outline__link" href="https://e.com/song">Song</a>#', $html );
        $this->assertStringContainsString( '<span class="exp-outline__text">Newest</span> <time class="exp-outline__date" datetime="2026-12-10T05:00:12+00:00">', $html );
        $this->assertStringContainsString( '>Image: Blue sky 2</a>', $html );
    }

    public function testEmptyAndBrokenOutlines()
    {
        $this->assertSame( '', expPageOutlineTree::items( '' ) );
        $this->assertSame( '', expPageOutlineTree::items( '<opml><body>' ) );
        $this->assertSame( 0, expPageOutlineTree::count( 'not xml' ) );
        $this->assertSame( 3, expPageOutlineTree::count( self::opml( '<outline text="a"><outline text="b"/></outline><outline text="c"/>' ) ) );
    }
}
