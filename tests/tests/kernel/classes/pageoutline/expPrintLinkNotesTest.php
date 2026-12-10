<?php
/**
 * The print layout's content (expPrintLinkNotes, expRenderedHtml): links get numbers and are listed once each,
 * in-page and script links get none, what the layout leaves out is taken out, a marked player becomes a link, lazy
 * images load at once, and nothing the page did not contain is added. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/pageoutline/expPrintLinkNotesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expPrintLinkNotesTest extends PHPUnit\Framework\TestCase
{
    const BASE = 'https://example.com/news/article';

    public function testLinksAreNumberedAndListedOnce()
    {
        $notes = expPrintLinkNotes::build(
            '<p>See <a href="/about">About</a>, <a href="https://other.example/x?a=1&amp;b=2">Other</a> and <a href="/about">About again</a>.</p>',
            self::BASE );
        $this->assertCount( 2, $notes['links'] );
        $this->assertSame( array( 'number' => 1, 'url' => 'https://example.com/about', 'text' => 'About' ), $notes['links'][0] );
        $this->assertSame( 'https://other.example/x?a=1&b=2', $notes['links'][1]['url'] );
        $this->assertSame( 3, substr_count( $notes['html'], 'class="exp-print-ref"' ) );
        // the same address keeps its first number
        $this->assertSame( 2, substr_count( $notes['html'], '[1]</sup>' ) );
        $this->assertStringContainsString( 'href="https://example.com/about"', $notes['html'] );
    }

    public function testInPageAndScriptLinksGetNoNumber()
    {
        $notes = expPrintLinkNotes::build( '<p><a href="#part">Part</a> <a href="javascript:alert(1)">Go</a> <a href="">Empty</a></p>', self::BASE );
        $this->assertSame( array(), $notes['links'] );
        $this->assertStringNotContainsString( 'exp-print-ref', $notes['html'] );
    }

    public function testStrippedElementsAndClassesAreGone()
    {
        $html = '<div><p>Keep</p><nav><a href="/menu">Menu</a></nav><form><input name="q"></form>'
              . '<div class="ad box"><a href="/buy">Buy</a></div><p hidden>Hidden</p><span aria-hidden="true">Icon</span>'
              . '<script>alert(1)</script></div>';
        $notes = expPrintLinkNotes::build( $html, self::BASE, array( 'nav', 'form', 'script' ), array( 'ad' ) );
        $this->assertStringContainsString( 'Keep', $notes['html'] );
        foreach ( array( 'Menu', 'input', 'Buy', 'Hidden', 'Icon', 'alert' ) as $gone )
            $this->assertStringNotContainsString( $gone, $notes['html'] );
        $this->assertSame( array(), $notes['links'] );
    }

    public function testAMarkedPlayerBecomesALinkEvenWhenButtonsAreStripped()
    {
        $html = '<div class="video"><button type="button" data-exp-print-href="https://www.youtube.com/watch?v=abc" '
              . 'data-exp-print-text="Video: Song"><img src="/thumb.jpg" alt=""><span>Play</span></button></div>';
        $notes = expPrintLinkNotes::build( $html, self::BASE, array( 'button' ) );
        $this->assertStringNotContainsString( '<button', $notes['html'] );
        $this->assertStringContainsString( '<a href="https://www.youtube.com/watch?v=abc" class="exp-print-link">Video: Song</a>', $notes['html'] );
        $this->assertSame( 'Video: Song', $notes['links'][0]['text'] );
    }

    public function testAnImageLinkIsNamedByItsAlternativeText()
    {
        $notes = expPrintLinkNotes::build( '<a href="/gallery"><img src="pic.jpg" alt="The gallery" loading="lazy"></a>', self::BASE );
        $this->assertSame( 'The gallery', $notes['links'][0]['text'] );
        $this->assertStringNotContainsString( 'loading=', $notes['html'] );
        $this->assertStringContainsString( 'src="https://example.com/news/pic.jpg"', $notes['html'] );
    }

    public function testTextIsKeptAsItWasAndEscaped()
    {
        $notes = expPrintLinkNotes::build( '<p>Fish &amp; chips &lt;script&gt; – Grüße</p>', self::BASE );
        $this->assertStringContainsString( 'Fish &amp; chips &lt;script&gt;', $notes['html'] );
        $this->assertStringContainsString( 'Grüße', html_entity_decode( $notes['html'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
        $this->assertStringNotContainsString( '<script', $notes['html'] );
    }

    public function testEmptyContent()
    {
        $this->assertSame( array( 'html' => '', 'links' => array() ), expPrintLinkNotes::build( '', self::BASE ) );
    }
}
