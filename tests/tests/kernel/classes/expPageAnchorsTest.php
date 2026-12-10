<?php
/**
 * Tests of expPageAnchors (direct links to headings, sections and cards) and of its template operators anchors and
 * anchor_id: ids from heading text, unique per page, existing ids never changed or repeated, sections and cards,
 * excluded parts, raw text, the "On this page" list, the markers, the settings, the assets. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expPageAnchorsTest extends PHPUnit\Framework\TestCase
{
    private $saved = array();

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        expPageAnchors::reset();
    }

    protected function tearDown(): void
    {
        foreach ( array_reverse( $this->saved ) as $entry )
        {
            list( $group, $name, $had, $value ) = $entry;
            $ini = eZINI::instance();
            if ( $had )
                $ini->setVariable( $group, $name, $value );
            else
                $ini->removeSetting( $group, $name );
        }
        $this->saved = array();
        expPageAnchors::reset();
    }

    private function setIni( $name, $value )
    {
        $ini = eZINI::instance();
        $had = $ini->hasVariable( 'PageAnchorSettings', $name );
        $this->saved[] = array( 'PageAnchorSettings', $name, $had, $had ? $ini->variable( 'PageAnchorSettings', $name ) : null );
        $ini->setVariable( 'PageAnchorSettings', $name, $value );
    }

    private static function page( $body )
    {
        return '<!DOCTYPE html><html><head><title>t</title></head><body>' . $body . '</body></html>';
    }

    /** every id of a page */
    private static function ids( $html )
    {
        preg_match_all( '/\sid="([^"]*)"/', $html, $m );
        return $m[1];
    }

    /** every href="#..." of a page */
    private static function fragments( $html )
    {
        preg_match_all( '/href="#([^"]*)"/', $html, $m );
        return $m[1];
    }

    private static function assertLinksResolve( $html )
    {
        $ids = array_flip( self::ids( $html ) );
        foreach ( self::fragments( $html ) as $fragment )
            self::assertArrayHasKey( $fragment, $ids, "#$fragment has no target" );
        self::assertSame( count( self::ids( $html ) ), count( array_unique( self::ids( $html ) ) ), 'ids are unique' );
    }

    public function testSlug()
    {
        $this->assertSame( 'coming-from-another-stack', expPageAnchors::slug( 'Coming from another stack' ) );
        $this->assertSame( 'uebersicht-und-preise', expPageAnchors::slug( 'Übersicht und Preise' ) );
        $this->assertSame( 'cafe-and-more', expPageAnchors::slug( 'Café &amp; more' ) );
        $this->assertSame( 'what-s-new-in-6-0-15', expPageAnchors::slug( "What's new in 6.0.15?" ) );
        $this->assertSame( 'section', expPageAnchors::slug( '***' ) );
        $this->assertSame( '', expPageAnchors::slug( '', '' ) );
        $long = expPageAnchors::slug( str_repeat( 'word ', 40 ) );
        $this->assertLessThanOrEqual( 64, strlen( $long ) );
        $this->assertStringEndsWith( 'word', $long );
    }

    public function testHeadingsGetIdsAndLinks()
    {
        $out = expPageAnchors::process( self::page( '<h1>Page title</h1><h2 class="x">Getting <em>started</em></h2><h3>Next</h3><h5>Small</h5>' ) );
        $this->assertStringContainsString( '<h1 id="page-title">Page title <a class="exp-anchor" href="#page-title" aria-label="Link to this section">#</a></h1>', $out );
        $this->assertStringContainsString( '<h2 id="getting-started" class="x">Getting <em>started</em> <a class="exp-anchor" href="#getting-started"', $out );
        $this->assertStringContainsString( '<h3 id="next">', $out );
        $this->assertStringContainsString( '<h5>Small</h5>', $out, 'h5 is not in the default levels' );
        self::assertLinksResolve( $out );
    }

    public function testDuplicateTextsGetSuffixes()
    {
        $out = expPageAnchors::process( self::page( '<h2>Prices</h2><h2>Prices</h2><h2>Prices</h2>' ) );
        $this->assertSame( array( 'prices', 'prices-2', 'prices-3' ), self::ids( $out ) );
        self::assertLinksResolve( $out );
    }

    public function testExistingIdsAreKeptAndNeverRepeated()
    {
        $html = self::page( '<div id="support">x</div><h2 id="g-support-rates">Rates</h2><h2>Support</h2><p id="support-2">y</p><h2>Support</h2>' );
        $out = expPageAnchors::process( $html );
        $this->assertStringContainsString( '<h2 id="g-support-rates">Rates <a class="exp-anchor" href="#g-support-rates"', $out );
        $this->assertSame( array( 'support', 'g-support-rates', 'support-3', 'support-2', 'support-4' ), self::ids( $out ) );
        self::assertLinksResolve( $out );
    }

    public function testSectionsAndCards()
    {
        $html = self::page(
            '<section class="intro" id="coming-from-another-stack" aria-labelledby="sc-title"><h2 id="sc-title">Coming from another stack</h2><h3>Detail</h3></section>'
          . '<section><h2>Features</h2><div class="card"><h3>Fast</h3></div><div class="card"><h3>Fast</h3></div></section>' );
        $out = expPageAnchors::process( $html );
        // a section with an id: its heading links to it, both ids stay
        $this->assertStringContainsString( '<h2 id="sc-title">Coming from another stack <a class="exp-anchor" href="#coming-from-another-stack"', $out );
        $this->assertStringContainsString( '<h3 id="detail">Detail <a class="exp-anchor" href="#detail"', $out );
        // a section without one gets the slug of its first heading
        $this->assertStringContainsString( '<section id="features"><h2>Features <a class="exp-anchor" href="#features"', $out );
        $this->assertStringContainsString( '<div id="fast" class="card"><h3>Fast <a class="exp-anchor" href="#fast"', $out );
        $this->assertStringContainsString( '<div id="fast-2" class="card"><h3>Fast <a class="exp-anchor" href="#fast-2"', $out );
        self::assertLinksResolve( $out );
    }

    public function testContainerPrefix()
    {
        $out = expPageAnchors::process( self::page( '<article class="line-blog_post"><h2><a href="/blog/a">Hello world</a></h2></article>' ),
            array( 'container_prefix' => array( '.line-blog_post' => 'post' ) ) );
        $this->assertStringContainsString( '<article id="post-hello-world" class="line-blog_post"><h2><a href="/blog/a">Hello world</a> <a class="exp-anchor" href="#post-hello-world"', $out );
    }

    public function testExcludedAndRawText()
    {
        $html = self::page( '<nav><h2>Menu</h2></nav><div class="no-anchors"><div><h2>Inside</h2></div></div><h2 class="no-anchor">Skip</h2>'
          . '<h2 data-anchor="off">Off</h2><script>var s = "<h2>Script</h2>";</script><!-- <h2>Comment</h2> --><pre><h2>Pre</h2></pre>'
          . '<textarea><h2>Text</h2></textarea><h2>After</h2>' );
        $out = expPageAnchors::process( $html );
        $this->assertSame( array( 'after' ), self::ids( $out ) );
        $this->assertSame( str_replace( '<h2>After</h2>', '', $html ), str_replace( '<h2 id="after">After <a class="exp-anchor" href="#after" aria-label="Link to this section">#</a></h2>', '', $out ),
            'everything else is byte for byte the same' );
    }

    public function testHeadingInsideALinkGetsAnIdButNoNestedLink()
    {
        $out = expPageAnchors::process( self::page( '<a class="tile" href="/x"><h3>Tile</h3></a><h3>Free</h3>' ) );
        $this->assertStringContainsString( '<a class="tile" href="/x"><h3 id="tile">Tile</h3></a>', $out );
        $this->assertStringContainsString( '<h3 id="free">Free <a class="exp-anchor"', $out );
    }

    public function testExistingHomeAnchorIsKept()
    {
        $html = self::page( '<h2 id="sc-title">Coming <a class="home-anchor" href="#coming" aria-label="Link to this section">#</a></h2>' );
        $out = expPageAnchors::process( $html );
        $this->assertSame( $html, $out );
    }

    public function testEmptyHeadingIsLeftAlone()
    {
        $html = self::page( '<h2><img src="x.png" alt=""></h2><h2>   </h2>' );
        $this->assertSame( $html, expPageAnchors::process( $html ) );
    }

    public function testTableOfContents()
    {
        $body = '<header><h1>Site</h1></header><main><h1>Guide</h1><p>Intro</p><h2>One</h2><h3>One a</h3><h2>Two</h2><h2>Three</h2><section><h2>Four</h2></section></main><footer><h2>Footer</h2></footer>';
        $out = expPageAnchors::process( self::page( $body ), array( 'toc' => true ) );
        $this->assertSame( 1, substr_count( $out, '<nav class="exp-toc"' ) );
        // right before the first heading it lists
        $this->assertStringContainsString( '<p>Intro</p><nav class="exp-toc" aria-label="On this page">', $out );
        $this->assertStringContainsString( '<li class="exp-toc-item exp-toc-level-2"><a href="#one">One</a><ol><li class="exp-toc-item exp-toc-level-3"><a href="#one-a">One a</a></li></ol></li>', $out );
        $this->assertStringContainsString( '<a href="#four">Four</a>', $out );
        $this->assertStringNotContainsString( '<a href="#footer">', $out, 'headings outside the content are not listed' );
        self::assertLinksResolve( $out );
    }

    public function testTableOfContentsIsOffByDefault()
    {
        $body = '<main><h2>One</h2><h2>Two</h2><h2>Three</h2><h2>Four</h2></main>';
        $this->assertStringNotContainsString( 'exp-toc', expPageAnchors::process( self::page( $body ) ) );
        $this->assertFalse( expPageAnchors::optionsFromIni( eZINI::instance() )['toc'] );
        $this->assertStringContainsString( '<nav class="exp-toc"', expPageAnchors::process( self::page( $body ), array( 'toc' => true ) ) );
    }

    public function testTableOfContentsNeedsTheMinimum()
    {
        $out = expPageAnchors::process( self::page( '<main><h2>One</h2><h2>Two</h2><h2>Three</h2></main>' ), array( 'toc' => true ) );
        $this->assertStringNotContainsString( 'exp-toc', $out );
        $out = expPageAnchors::process( self::page( '<main><h2>One</h2><h2>Two</h2><h2>Three</h2></main>' ), array( 'toc' => true, 'toc_minimum' => 3 ) );
        $this->assertStringContainsString( '<main><nav class="exp-toc"', $out );
        // before the section the first listed heading opens
        $out = expPageAnchors::process( self::page( '<main><h1>T</h1><section class="s"><h2>One</h2></section><h2>Two</h2><h2>Three</h2></main>' ), array( 'toc' => true, 'toc_minimum' => 3 ) );
        $this->assertMatchesRegularExpression( '#</h1><nav class="exp-toc".*</nav><section id="one" class="s">#', $out );
    }

    public function testMarkers()
    {
        $body = '<main><h2>One</h2><h2>Two</h2><div class="side"><!--exp-anchors:toc--></div><h2>Three</h2><h2>Four</h2></main>';
        $out = expPageAnchors::process( self::page( $body ), array( 'toc' => true ) );
        $this->assertStringContainsString( '<div class="side"><nav class="exp-toc"', $out );
        $this->assertStringNotContainsString( 'exp-anchors:toc', $out );

        $out = expPageAnchors::process( self::page( '<!--exp-anchors:no-toc--><main><h2>1 a</h2><h2>2 b</h2><h2>3 c</h2><h2>4 d</h2></main>' ), array( 'toc' => true ) );
        $this->assertStringNotContainsString( 'exp-toc', $out );
        $this->assertStringContainsString( 'id="1-a"', $out );

        $off = self::page( '<!--exp-anchors:off--><h2>One</h2>' );
        $this->assertSame( $off, expPageAnchors::process( $off ) );
    }

    public function testSelectors()
    {
        $parsed = expPageAnchors::parseSelectors( array( 'div.card.big', '#main', '[data-x=y]', 'nav', 'not a selector', '' ) );
        $this->assertCount( 4, $parsed );
        $this->assertSame( 'div', $parsed[0]['tag'] );
        $this->assertSame( array( 'card', 'big' ), $parsed[0]['classes'] );
        $this->assertSame( 'main', $parsed[1]['id'] );
        $this->assertSame( array( 'data-x' => 'y' ), $parsed[2]['attrs'] );

        $out = expPageAnchors::process( self::page( '<div id="content"><h2>A</h2><h2>B</h2><h2>C</h2><h2>D</h2></div>' ), array( 'content' => '#content', 'toc' => true ) );
        $this->assertStringContainsString( '<div id="content"><nav class="exp-toc"', $out );
    }

    public function testNestedSameTagContainersClose()
    {
        $out = expPageAnchors::process( self::page( '<section><div><div></div></div><section><h2>Inner</h2></section><h2>Outer</h2></section>' ) );
        $this->assertStringContainsString( '<section id="inner"><h2>Inner', $out );
        $this->assertStringContainsString( '<section id="outer"><div>', $out );
        self::assertLinksResolve( $out );
    }

    public function testSettingsFromIni()
    {
        $this->setIni( 'HeadingLevels', array( '2..3' ) );
        $this->setIni( 'ContainerSelectors', array( '.box;section' ) );
        $this->setIni( 'TocMinimum', '2' );
        $this->setIni( 'LinkText', '¶' );
        $options = expPageAnchors::optionsFromIni( eZINI::instance() );
        $this->assertSame( array( 2, 3 ), $options['levels'] );
        $this->assertSame( array( '.box', 'section' ), $options['containers'] );
        $this->assertSame( 2, $options['toc_minimum'] );
        $out = expPageAnchors::process( self::page( '<h1>Top</h1><h2>Sub</h2>' ), $options );
        $this->assertStringContainsString( '<h1>Top</h1>', $out );
        $this->assertStringContainsString( '>¶</a></h2>', $out );
    }

    public function testFilterOnlyHandlesHtmlPages()
    {
        $this->assertSame( '{"a":"<h2>x</h2>"}', expPageAnchors::filter( '{"a":"<h2>x</h2>"}' ) );
        $opml = '<?xml version="1.0"?><opml><body><outline text="x"/></body></opml>';
        $this->assertSame( $opml, expPageAnchors::filter( $opml ) );
        $this->assertTrue( expPageAnchors::isHtmlPage( self::page( '<h2>x</h2>' ) ) );
        // a filter before may hand on an object that stands for the page (BcMarkupTidyOutputFilter: a tidy document)
        $page = new class( self::page( '<h2>Tidy</h2>' ) ) {
            private $html;
            public function __construct( $html ) { $this->html = $html; }
            public function __toString() { return $this->html; }
        };
        $this->setIni( 'PageAnchors', 'enabled' );
        $this->assertStringContainsString( 'id="tidy"', expPageAnchors::filter( $page ) );
    }

    public function testExcludedLayouts()
    {
        $this->assertTrue( expPageAnchors::isExcludedLayout( '/layout/set/print/about', array( 'print', 'outline' ) ) );
        $this->assertTrue( expPageAnchors::isExcludedLayout( '/eng/layout/set/Outline', array( 'print', 'outline' ) ) );
        $this->assertFalse( expPageAnchors::isExcludedLayout( '/layout/set/opml/about', array( 'print' ) ) );
        $this->assertFalse( expPageAnchors::isExcludedLayout( '/about/layout-set-print', array( 'print' ) ) );
        $this->assertFalse( expPageAnchors::isExcludedLayout( '/layout/set/print/about', array() ) );
        $this->assertSame( array( 'print', 'outline' ), expPageAnchors::optionsFromIni( eZINI::instance() )['exclude_layouts'] );
    }

    public function testInjectAssets()
    {
        $options = array( 'stylesheet' => '/design/standard/stylesheets/exp_anchors.css', 'script' => '/design/standard/javascript/exp_anchors.js', 'www_dir' => '/sub' );
        $out = expPageAnchors::injectAssets( self::page( '' ), $options );
        $this->assertStringContainsString( '<link rel="stylesheet" href="/sub/design/standard/stylesheets/exp_anchors.css"><script src="/sub/design/standard/javascript/exp_anchors.js"></script></head>', $out );
        $this->assertSame( $out, expPageAnchors::injectAssets( $out, $options ), 'once only' );
        $options['offset_selectors'] = array( '.site-header', '#ezwt' );
        $options['offset_fallback'] = '5rem';
        $options['offset_gap'] = '12';
        $out = expPageAnchors::injectAssets( self::page( '' ), $options );
        $this->assertStringContainsString( '<script src="/sub/design/standard/javascript/exp_anchors.js" data-offset-selectors=".site-header,#ezwt" data-offset-fallback="5rem" data-offset-gap="12"></script>', $out );
        $options['offset_fallback'] = '5rem;}';
        $this->assertStringNotContainsString( 'data-offset-fallback', expPageAnchors::injectAssets( self::page( '' ), $options ) );
    }

    public function testOperators()
    {
        $operator = new expPageAnchorsOperator();
        $this->assertSame( array( 'anchors', 'anchor_id' ), $operator->operatorList() );

        $value = 'Hello World';
        $operator->modify( null, 'anchor_id', array( 'post' ), array(), array(), $value, array( 'prefix' => 'post' ) );
        $this->assertSame( 'post-hello-world', $value );
        $value = 'Hello World';
        $operator->modify( null, 'anchor_id', array( 'post' ), array(), array(), $value, array( 'prefix' => 'post' ) );
        $this->assertSame( 'post-hello-world-2', $value, 'unique in the request' );

        $value = '<h2>Hello world</h2><p>x</p>';
        $operator->modify( null, 'anchors', array(), array(), array(), $value, array( 'options' => array() ) );
        $this->assertSame( '<h2 id="hello-world">Hello world <a class="exp-anchor" href="#hello-world" aria-label="Link to this section">#</a></h2><p>x</p>', $value );
        $value = '<h2>Hello world</h2>';
        $operator->modify( null, 'anchors', array(), array(), array(), $value, array( 'options' => array( 'levels' => array( 3 ) ) ) );
        $this->assertSame( '<h2>Hello world</h2>', $value );
        $value = '<h2>Hello world</h2>';
        $operator->modify( null, 'anchors', array(), array(), array(), $value, array( 'options' => array() ) );
        $this->assertStringContainsString( 'id="hello-world-2"', $value, 'a second fragment never repeats an id of the first' );
    }

    public function testAttachOnlyWhenEnabled()
    {
        $events = new ezpEvent( false );
        $this->setIni( 'PageAnchors', 'disabled' );
        expPageAnchors::attach( $events );
        $page = self::page( '<h2>x</h2>' );
        $this->assertSame( $page, $events->filter( 'response/preoutput', $page ) );
        $this->setIni( 'PageAnchors', 'enabled' );
        expPageAnchors::attach( $events );
        expPageAnchors::attach( $events );
        $out = $events->filter( 'response/preoutput', $page );
        $this->assertSame( 1, substr_count( $out, 'class="exp-anchor"' ), 'attached once' );
        $this->setIni( 'PageAnchors', 'disabled' );
        expPageAnchors::attach( $events );
    }
}
