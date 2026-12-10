<?php
/**
 * expPageOutline: the OPML 2.0 outline of a page's rendered content. Well-formed XML whatever the content, the head
 * of OPML 2.0, headings nest by level, items under their heading, links and images as type="link" nodes, dates as
 * RFC 822 in created, and everything escaped. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/pageoutline/expPageOutlineTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expPageOutlineTest extends PHPUnit\Framework\TestCase
{
    const URL = 'https://example.com/guide';

    /**
     * @param string $html
     * @param array  $head
     * @return DOMXPath
     */
    private function outline( $html, array $head = array() )
    {
        $xml = expPageOutline::build( $html, $head + array( 'url' => self::URL ), array( 'form', 'nav' ), array( 'skip' ) );
        $document = new DOMDocument();
        $this->assertTrue( $document->loadXML( $xml ), 'well-formed XML' );
        return new DOMXPath( $document );
    }

    public function testHeadOfOpml2()
    {
        $x = $this->outline( '<p>x</p>', array( 'title' => 'A & B', 'date_created' => 1611041264, 'date_modified' => 1700000000, 'owner_name' => 'Owner' ) );
        $this->assertSame( '2.0', $x->evaluate( 'string(/opml/@version)' ) );
        $this->assertSame( 'A & B', $x->evaluate( 'string(/opml/head/title)' ) );
        $this->assertSame( 'Tue, 19 Jan 2021 07:27:44 GMT', $x->evaluate( 'string(/opml/head/dateCreated)' ) );
        $this->assertSame( 'Tue, 14 Nov 2023 22:13:20 GMT', $x->evaluate( 'string(/opml/head/dateModified)' ) );
        $this->assertSame( 'Owner', $x->evaluate( 'string(/opml/head/ownerName)' ) );
        $this->assertSame( 'http://opml.org/spec2.opml', $x->evaluate( 'string(/opml/head/docs)' ) );
    }

    public function testHeadingsNestByLevel()
    {
        $x = $this->outline( '<h1>Title</h1><p>Intro</p><h2>One</h2><p>a</p><h3>One.one</h3><p>b</p><h2>Two</h2><p>c</p>' );
        $this->assertSame( 1, (int)$x->evaluate( 'count(/opml/body/outline)' ) );
        $this->assertSame( 'Title', $x->evaluate( 'string(/opml/body/outline/@text)' ) );
        $this->assertSame( array( 'Intro', 'One', 'Two' ), $this->texts( $x, '/opml/body/outline/outline' ) );
        $this->assertSame( array( 'a', 'One.one' ), $this->texts( $x, '/opml/body/outline/outline[@text="One"]/outline' ) );
        $this->assertSame( 'b', $x->evaluate( 'string(//outline[@text="One.one"]/outline/@text)' ) );
    }

    public function testSectionsLinkToTheirAnchors()
    {
        // the "#" links of page anchors (and a template's own .home-anchor) name the section; else the heading's id
        $x = $this->outline( '<section id="intro"><h2 id="t">Intro <a class="exp-anchor" href="#intro">#</a></h2><p>a</p></section>'
            . '<h2 id="plain">Plain</h2><p>b</p><h2>No id</h2><p>c</p><h2><a href="/elsewhere">Linked</a></h2>' );
        $this->assertSame( self::URL . '#intro', $x->evaluate( 'string(//outline[@text="Intro"]/@url)' ) );
        $this->assertSame( 'link', $x->evaluate( 'string(//outline[@text="Intro"]/@type)' ) );
        $this->assertSame( self::URL . '#plain', $x->evaluate( 'string(//outline[@text="Plain"]/@url)' ) );
        $this->assertSame( '', $x->evaluate( 'string(//outline[@text="No id"]/@url)' ) );
        $this->assertSame( 'https://example.com/elsewhere', $x->evaluate( 'string(//outline[@text="Linked"]/@url)' ) );
        $this->assertSame( 0, (int)$x->evaluate( 'count(//outline[@text="#"])' ), 'the "#" link is no node of its own' );
    }

    public function testLinksImagesAndListItems()
    {
        $x = $this->outline( '<p>Read <a href="/docs">the docs</a> now.</p><ul><li><a href="https://a.example/">A</a></li>'
                           . '<li>Parent<ul><li>Child</li></ul></li></ul><figure><img src="/i.png" alt="Diagram"></figure>' );
        $this->assertSame( 'link', $x->evaluate( 'string(//outline[@text="the docs"]/@type)' ) );
        $this->assertSame( 'https://example.com/docs', $x->evaluate( 'string(//outline[@text="the docs"]/@url)' ) );
        $this->assertSame( 'Read the docs now.', $x->evaluate( 'string(//outline[@text="the docs"]/../@text)' ) );
        // a list item that is only a link is the link
        $this->assertSame( 'https://a.example/', $x->evaluate( 'string(/opml/body/outline[@text="A"]/@url)' ) );
        $this->assertSame( 'Child', $x->evaluate( 'string(//outline[@text="Parent"]/outline/@text)' ) );
        $this->assertSame( 'https://example.com/i.png', $x->evaluate( 'string(//outline[@text="Image: Diagram"]/@url)' ) );
    }

    public function testDatesBecomeCreated()
    {
        $x = $this->outline( '<p>Posted <time datetime="2024-05-06T07:08:09Z">May 6</time></p>' );
        $this->assertSame( 'Mon, 06 May 2024 07:08:09 GMT', $x->evaluate( 'string(/opml/body/outline/@created)' ) );
    }

    public function testStrippedContentAndScriptsAreLeftOut()
    {
        $x = $this->outline( '<p>Keep</p><nav><a href="/m">Menu</a></nav><div class="skip">Ad</div><script>var a = "<p>no</p>";</script>' );
        $this->assertSame( array( 'Keep' ), $this->texts( $x, '/opml/body/outline' ) );
    }

    public function testEverythingIsEscaped()
    {
        $x = $this->outline( '<h2>Tom &amp; "Jerry" &lt;b&gt;</h2><p><a href="/q?a=1&amp;b=&quot;2&quot;">x</a> y</p>' );
        $this->assertSame( 'Tom & "Jerry" <b>', $x->evaluate( 'string(/opml/body/outline/@text)' ) );
        $this->assertSame( 'https://example.com/q?a=1&b="2"', $x->evaluate( 'string(//outline[@text="x"]/@url)' ) );
    }

    public function testEmptyAndBrokenContentStillGiveAnOutline()
    {
        $x = $this->outline( '' );
        $this->assertSame( 0, (int)$x->evaluate( 'count(/opml/body/outline)' ) );
        $x = $this->outline( "<div><p>Unclosed <b>bold<p>next \x01 char</div></span>" );
        $this->assertGreaterThan( 0, (int)$x->evaluate( 'count(/opml/body/outline)' ) );
    }

    public function testDecorativeImagesAreLeftOutAndOthersNamedAfterTheirFile()
    {
        $x = $this->outline( '<p><img src="/deco.png" alt=""><img src="/i/x.png" role="presentation"></p>'
                           . '<figure><img src="/media/band_on-stage.jpg"></figure><figure><img src="https://i.ytimg.com/vi/x/hqdefault.jpg"></figure>' );
        $this->assertSame( array( 'Image: Band on stage', 'Image' ), $this->texts( $x, '/opml/body/outline' ) );
    }

    public function testASectionsHeadingComesFirst()
    {
        $x = $this->outline( '<section><p class="kicker">SkyWriter</p><h2>Newest</h2><p>Song</p></section>' );
        $this->assertSame( array( 'Newest' ), $this->texts( $x, '/opml/body/outline' ) );
        $this->assertSame( array( 'SkyWriter', 'Song' ), $this->texts( $x, '/opml/body/outline/outline' ) );
    }

    public function testADatesTextIsNotGluedToTheItem()
    {
        $x = $this->outline( '<p>Posted <time datetime="2024-05-06T07:08:09Z">May 6, 2024</time></p>' );
        $this->assertSame( 'Posted', $x->evaluate( 'string(/opml/body/outline/@text)' ) );
        $this->assertSame( 'Mon, 06 May 2024 07:08:09 GMT', $x->evaluate( 'string(/opml/body/outline/@created)' ) );
    }

    public function testBareAndRepeatedLinksAreLeftOut()
    {
        $x = $this->outline( '<ul><li><a href="/a">Alpha</a> <a href="/a"><img src="/0123456789abcdef0123.png"></a> <a href="/a">https://example.com/a</a></li></ul>'
                           . '<p><a href="/b">Beta</a></p><p><a href="/b">Beta</a></p>' );
        $this->assertSame( array( 'Alpha https://example.com/a', 'Beta' ), $this->texts( $x, '/opml/body/outline' ) );
        // under the item: the named link once and the image itself; the link around the image and the address-only
        // link to the same page say nothing more and are left out
        $this->assertSame( array( 'Alpha', 'Image' ), $this->texts( $x, '/opml/body/outline[1]/outline' ) );
        $this->assertSame( 0, (int)$x->evaluate( 'count(/opml/body/outline[1]/outline[@url="https://example.com/a"][@text!="Alpha"])' ) );
    }

    public function testPrepareHtmlIsTheSamePreparation()
    {
        $html = expPageOutline::prepareHtml( '<article><img src="/d.png" alt=""><p>Lead</p><h3>Title</h3></article>' );
        $this->assertSame( '<article><h3>Title</h3><p>Lead</p></article>', $html );
        $this->assertSame( '', expPageOutline::prepareHtml( '' ) );
        $this->assertSame( 'Image', expPageOutline::imageLabel( 'https://cdn.example/0123456789abcdef0123.png' ) );
    }

    public function testACardIsOneOutline()
    {
        // image link, heading link, author and details: one node, not an image node, a title node and a meta node
        $card = '<article><figure><a href="/a" title="Read more"><img src="/a.jpg" alt="A title"></a></figure>'
              . '<header><h3><a href="/a">A title</a></h3><div class="info"><a class="author" href="/authors/x">Author X</a>'
              . '<time datetime="2018-08-22">22 Aug 2018</time><span><span><i class="icon-clock"></i><span>40</span> min</span>'
              . '<span><span>33</span> cal</span></span></div></header></article>';
        $x = $this->outline( $card . $card );
        $this->assertSame( 1, (int)$x->evaluate( 'count(//outline)' ), 'one node, and the repeated card is one too' );
        $this->assertSame( 'A title', $x->evaluate( 'string(/opml/body/outline/@text)' ) );
        $this->assertSame( 'link', $x->evaluate( 'string(/opml/body/outline/@type)' ) );
        $this->assertSame( 'https://example.com/a', $x->evaluate( 'string(/opml/body/outline/@url)' ) );
        $this->assertSame( 'https://example.com/a.jpg', $x->evaluate( 'string(/opml/body/outline/@image)' ) );
        $this->assertSame( 'Author X · 40 min · 33 cal', $x->evaluate( 'string(/opml/body/outline/@_note)' ) );
        $this->assertSame( 'Wed, 22 Aug 2018 00:00:00 GMT', $x->evaluate( 'string(/opml/body/outline/@created)' ) );
    }

    public function testCardImagesAndTheOldReadingAreSettings()
    {
        $card = '<article><a href="/a"><img src="/a.jpg" alt="A title"></a><h3><a href="/a">A title</a></h3><p>By B</p></article>';
        $child = new DOMDocument();
        $child->loadXML( expPageOutline::build( $card, array( 'url' => self::URL ), array(), array(), array( 'card_images' => 'child' ) ) );
        $x = new DOMXPath( $child );
        $this->assertSame( '', $x->evaluate( 'string(/opml/body/outline/@image)' ) );
        $this->assertSame( 'https://example.com/a.jpg', $x->evaluate( 'string(/opml/body/outline[@text="A title"]/outline/@url)' ) );

        $none = expPageOutline::build( $card, array( 'url' => self::URL ), array(), array(), array( 'card_images' => 'none' ) );
        $this->assertStringNotContainsString( 'a.jpg', $none );

        // OutlineCards=disabled: the card's parts are nodes of their own, as before
        $old = new DOMDocument();
        $old->loadXML( expPageOutline::build( $card, array( 'url' => self::URL ), array(), array(), array( 'cards' => false ) ) );
        $x = new DOMXPath( $old );
        $this->assertGreaterThan( 1, (int)$x->evaluate( 'count(//outline)' ) );
        $this->assertSame( 0, (int)$x->evaluate( 'count(//outline[@_note])' ) );
    }

    public function testSettingsFromLayoutIni()
    {
        $settings = expPageOutline::settings( 'opml' );
        $this->assertTrue( $settings['cards'] );
        $this->assertSame( 'attribute', $settings['card_images'] );
    }

    public function testWhatIsNotACard()
    {
        // a block title alone (a heading with a link, nothing else) titles the cards after it
        $x = $this->outline( '<div class="title"><h2><a href="/fitness">Get fit</a></h2></div>'
            . '<article><h3><a href="/a">A</a></h3></article><article><h3><a href="/b">B</a></h3></article>' );
        $this->assertSame( array( 'Get fit' ), $this->texts( $x, '/opml/body/outline' ) );
        $this->assertSame( array( 'A', 'B' ), $this->texts( $x, '/opml/body/outline/outline' ) );
        // a page of its own (a heading without a link) and a long text are content, read as before
        $x = $this->outline( '<article><h1>Page</h1><p>One</p><p>Two</p></article>' );
        $this->assertSame( array( 'One', 'Two' ), $this->texts( $x, '/opml/body/outline[@text="Page"]/outline' ) );
        $x = $this->outline( '<article><h2><a href="/long">Long</a></h2><p>' . str_repeat( 'word ', 120 ) . '</p></article>' );
        $this->assertSame( 0, (int)$x->evaluate( 'count(//outline[@_note])' ) );
    }

    public function testAFrontPageOfExponentialLayoutsBlocks()
    {
        // the zones and blocks of a front page of Exponential Layouts (fixtures/layouts-front-page.html, the media site's front page
        // as the layout sets draw it): hero cards first, then each block title with its cards, one node per card
        $x = $this->outline( (string)file_get_contents( __DIR__ . '/fixtures/layouts-front-page.html' ), array( 'url' => 'https://example.com/' ) );
        $this->assertSame( 0, (int)$x->evaluate( 'count(//outline[starts-with(@text,"Image")])' ), 'no image nodes' );
        $this->assertSame( 0, (int)$x->evaluate( 'count(//outline[(@_note or @image) and outline])' ), 'no card holds other nodes' );
        $first = array();
        foreach ( $x->query( '/opml/body//outline' ) as $node )
        {
            /** @var DOMElement $node */
            $first[] = ( (int)$x->evaluate( 'count(ancestor::outline)', $node ) + 1 ) . ' ' . $node->getAttribute( 'text' )
                     . ( $node->hasAttribute( '_note' ) ? ' [' . $node->getAttribute( '_note' ) . ']' : '' )
                     . ( $node->hasAttribute( 'url' ) ? ' <' . $node->getAttribute( 'url' ) . '>' : '' )
                     . ( $node->hasAttribute( 'image' ) ? ' +image' : '' );
            if ( count( $first ) === 15 )
                break;
        }
        $base = 'https://example.com';
        $this->assertSame( array(
            "1 Do Maximalist Running Shoes Reduce Impact Forces? [Tom Horvat] <$base/fitness/do-maximalist-running-shoes-reduce-impact-forces> +image",
            "1 We Neglect this Factor when Choosing Healthy Food <$base/healthy-eating/we-neglect-this-factor-when-choosing-healthy-food> +image",
            "1 How to Follow the Mediterranean Diet for Senior Health [Tom Horvat] <$base/healthy-eating/how-to-follow-the-mediterranean-diet-for-senior-health> +image",
            '1 Most Popular this Week',
            "2 Jump Rope Beginner Basics: HIIT Workout <$base/video/jump-rope-beginner-basics-hiit-workout>",
            "2 10 Workout Terms You Need To Know <$base/fitness/10-workout-terms-you-need-to-know>",
            "2 8 Healthy Avocado Recipes That Can Be Made In Just 10 Minutes <$base/video/8-healthy-avocado-recipes-that-can-be-made-in-just-10-minutes>",
            "2 Low Carb Almond Breakfast Muffins [Jane Smith · 40 min · 33 cal] <$base/recipes/low-carb-almond-breakfast-muffins>",
            "2 Avocado Kale Pesto Grilled Cheese [John Doe · 15 min · 390 cal] <$base/recipes/avocado-kale-pesto-grilled-cheese>",
            "2 Not Ready for Keto? Try No Carbs Before Dinner [John Doe · I’ve been restricting carbohydrates to dinner-only (and usually a small dinner), and doing so has worked well for me.] <$base/healthy-eating/not-ready-for-keto-try-no-carbs-before-dinner> +image",
            '2 Leaderboard Ad.',
            '1 Editor’s Picks',
            "2 Workouts <$base/bold/careers>",
            "2 Eat, Fast and Refeed Mindfully: Mindful Eating May Boost Metabolic Health <$base/healthy-eating/eat-fast-and-refeed-mindfully-mindful-eating-may-boost-metabolic-health> +image",
            "2 Home-made Hummus [John Doe · 10 min · 700 cal] <$base/recipes/home-made-hummus> +image",
        ), $first );
        // the block titles that follow group their cards too, in the order of the page
        $this->assertSame( array( 'Do Maximalist Running Shoes Reduce Impact Forces?', 'We Neglect this Factor when Choosing Healthy Food',
            'How to Follow the Mediterranean Diet for Senior Health', 'Most Popular this Week', 'Editor’s Picks', 'Get and Stay Fit',
            'Recent Blog Posts', 'Eat Well', 'Recipes', 'Running', 'Latest videos' ), $this->texts( $x, '/opml/body/outline' ) );
    }

    public function testRfc822()
    {
        $this->assertSame( '', expPageOutline::rfc822( 'not a date' ) );
        $this->assertSame( '', expPageOutline::rfc822( 0 ) );
        $this->assertSame( 'Thu, 01 Jan 1970 00:00:01 GMT', expPageOutline::rfc822( 1 ) );
    }

    /**
     * @param DOMXPath $x
     * @param string   $path
     * @return string[]
     */
    private function texts( DOMXPath $x, $path )
    {
        $texts = array();
        foreach ( $x->query( $path ) as $node )
            $texts[] = $node->getAttribute( 'text' );
        return $texts;
    }
}
