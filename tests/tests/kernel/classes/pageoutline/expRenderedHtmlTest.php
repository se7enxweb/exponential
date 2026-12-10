<?php
/**
 * expRenderedHtml: addresses resolved as a browser resolves them, text read as a reader sees it, characters XML cannot
 * carry dropped. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/pageoutline/expRenderedHtmlTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expRenderedHtmlTest extends PHPUnit\Framework\TestCase
{
    public static function urls()
    {
        $base = 'https://example.com:8443/a/b/page?x=1';
        return array(
            'absolute'        => array( 'http://other.example/p', $base, 'http://other.example/p' ),
            'mailto'          => array( 'mailto:me@example.com', $base, 'mailto:me@example.com' ),
            'root relative'   => array( '/c/d', $base, 'https://example.com:8443/c/d' ),
            'scheme relative' => array( '//cdn.example/x.js', $base, 'https://cdn.example/x.js' ),
            'relative'        => array( 'e', $base, 'https://example.com:8443/a/b/e' ),
            'dot segments'    => array( '../../f/./g', $base, 'https://example.com:8443/f/g' ),
            'fragment'        => array( '#top', $base, 'https://example.com:8443/a/b/page?x=1#top' ),
            'query'           => array( '?y=2', $base, 'https://example.com:8443/a/b/page?y=2' ),
            'entity'          => array( '/s?a=1&amp;b=2', $base, 'https://example.com:8443/s?a=1&b=2' ),
            'javascript'      => array( 'JavaScript:alert(1)', $base, '' ),
            'data'            => array( 'data:text/html,x', $base, '' ),
            'empty'           => array( '  ', $base, '' ),
            'no base'         => array( '/x', '', '/x' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('urls')]
    public function testResolveUrl( $url, $base, $expected )
    {
        $this->assertSame( $expected, expRenderedHtml::resolveUrl( $url, $base ) );
    }

    public function testTextIsNormalized()
    {
        $page = new expRenderedHtml( "<p>  One\n\t two&nbsp;three </p>" );
        $this->assertSame( 'One two three', expRenderedHtml::text( $page->root() ) );
    }

    public function testCleanUtf8DropsWhatXmlCannotCarry()
    {
        $this->assertSame( 'ab', expRenderedHtml::cleanUtf8( "a\x01b" ) );
        $this->assertSame( "a\tb\n", expRenderedHtml::cleanUtf8( "a\tb\n" ) );
        $this->assertTrue( (bool)preg_match( '//u', expRenderedHtml::cleanUtf8( "bad \xC3\x28 byte" ) ) );
    }

    public function testHtml5ElementsSurvive()
    {
        $page = new expRenderedHtml( '<section><article><p>Text</p></article></section>' );
        $this->assertSame( '<section><article><p>Text</p></article></section>', $page->html() );
    }

    public function testConvertPrintLinksWithoutAddressRemovesTheElement()
    {
        $page = new expRenderedHtml( '<p>A<button data-exp-print-href="javascript:x()">B</button></p>' );
        $page->convertPrintLinks();
        $this->assertSame( '<p>A</p>', $page->html() );
    }
}
