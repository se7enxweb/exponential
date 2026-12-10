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
            . '<p><img src="/var/storage/images/blue_sky-2.jpg"></p>', array( 'url' => 'https://e.com/' ), array(), array(), array( 'cards' => false ) ) );
        $this->assertSame( 1, substr_count( $html, 'https://e.com/song' ) );
        $this->assertStringNotContainsString( '/t.jpg', $html );
        $this->assertMatchesRegularExpression( '#^<li class="exp-outline__item"><details class="exp-outline__details"><summary class="exp-outline__row"><a class="exp-outline__link" href="https://e.com/song">Song</a>#', $html );
        $this->assertStringContainsString( '<span class="exp-outline__text">Newest</span> <time class="exp-outline__date" datetime="2026-12-10T05:00:12+00:00">', $html );
        $this->assertStringContainsString( '>Image: Blue sky 2</a>', $html );
    }

    public function testACardIsOneRowWithItsImageDateAndNote()
    {
        $html = expPageOutlineTree::items( expPageOutline::build(
            '<section><a href="/song"><img src="/t.jpg" alt="Cover"></a><p><a href="/show">Show</a></p><p>Newest &middot; <time datetime="2026-12-09T21:00:12-08:00">2026/12/09</time></p><h2><a href="/song">Song</a></h2></section>',
            array( 'url' => 'https://e.com/' ) ), array( 'date_format' => 'Y-m-d' ) );
        $this->assertSame( '<li class="exp-outline__item"><div class="exp-outline__row"><a class="exp-outline__link" href="https://e.com/song">Song</a>'
            . ' <a class="exp-outline__image" href="https://e.com/t.jpg" title="Image: Song" aria-label="Image: Song"></a>'
            . ' <time class="exp-outline__date" datetime="2026-12-10T05:00:12+00:00">2026-12-10</time>'
            . ' <span class="exp-outline__note">Show · Newest</span></div></li>', $html );
    }

    public function testAFrontPageOfExponentialLayoutsBlocksAsRows()
    {
        // the first rows of the outline of a front page of Exponential Layouts blocks (the media site, fixtures/layouts-front-page.html):
        // one row per card, no "Image: ..." rows, the card's metadata in its row, block titles grouping their cards
        $html = expPageOutlineTree::items( expPageOutline::build( (string)file_get_contents( __DIR__ . '/fixtures/layouts-front-page.html' ),
            array( 'url' => 'https://example.com/' ) ) );
        $this->assertStringNotContainsString( '>Image: ', $html );
        $this->assertSame( 0, substr_count( $html, 'exp-outline__link--image' ) );
        $document = new DOMDocument();
        $this->assertTrue( $document->loadXML( '<ul>' . $html . '</ul>' ) );
        $x = new DOMXPath( $document );
        $rows = array();
        foreach ( $x->query( '//*[contains(@class,"exp-outline__row")]' ) as $row )
        {
            $depth = (int)$x->evaluate( 'count(ancestor::li)', $row );
            $link = $x->query( './/a[@class="exp-outline__link"]|.//span[@class="exp-outline__text"]', $row )->item( 0 );
            $note = $x->query( './/span[@class="exp-outline__note"]', $row )->item( 0 );
            $rows[] = $depth . ' ' . $link->textContent . ( $note ? ' [' . $note->textContent . ']' : '' );
            if ( count( $rows ) === 15 )
                break;
        }
        $this->assertSame( array(
            '1 Do Maximalist Running Shoes Reduce Impact Forces? [Tom Horvat]',
            '1 We Neglect this Factor when Choosing Healthy Food',
            '1 How to Follow the Mediterranean Diet for Senior Health [Tom Horvat]',
            '1 Most Popular this Week',
            '2 Jump Rope Beginner Basics: HIIT Workout',
            '2 10 Workout Terms You Need To Know',
            '2 8 Healthy Avocado Recipes That Can Be Made In Just 10 Minutes',
            '2 Low Carb Almond Breakfast Muffins [Jane Smith · 40 min · 33 cal]',
            '2 Avocado Kale Pesto Grilled Cheese [John Doe · 15 min · 390 cal]',
            '2 Not Ready for Keto? Try No Carbs Before Dinner [John Doe · I’ve been restricting carbohydrates to dinner-only (and usually a small dinner), and doing so has worked well for me.]',
            '2 Leaderboard Ad.',
            '1 Editor’s Picks',
            '2 Workouts',
            '2 Eat, Fast and Refeed Mindfully: Mindful Eating May Boost Metabolic Health',
            '2 Home-made Hummus [John Doe · 10 min · 700 cal]',
        ), $rows );
    }

    public function testEmptyAndBrokenOutlines()
    {
        $this->assertSame( '', expPageOutlineTree::items( '' ) );
        $this->assertSame( '', expPageOutlineTree::items( '<opml><body>' ) );
        $this->assertSame( 0, expPageOutlineTree::count( 'not xml' ) );
        $this->assertSame( 3, expPageOutlineTree::count( self::opml( '<outline text="a"><outline text="b"/></outline><outline text="c"/>' ) ) );
    }
}
