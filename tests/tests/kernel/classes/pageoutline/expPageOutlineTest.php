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
