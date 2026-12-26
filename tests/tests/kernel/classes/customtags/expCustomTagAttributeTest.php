<?php
/**
 * Typed attributes of library custom tags (expCustomTagAttribute) and escaping (expCustomTagEscaper). No database.
 *
 *  CA-01  each type validates its values: text/textarea length and pattern, number range, boolean words, select
 *         options, color tokens, node and image ids, dates and their range, url schemes
 *  CA-02  normalize() gives the typed value, the default for an empty or invalid value, null without a default
 *  CA-03  printable() is escaped for HTML; only an html attribute of a trusted tag is given raw
 *  CA-04  safeUrl(): allowed schemes, relative addresses; javascript:, data:, //host, control characters refused
 *  CA-05  html, json (safe inside <script>), css identifiers and plain text
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagAttributeTest extends PHPUnit\Framework\TestCase
{
    private function attribute( $type, array $spec = array() )
    {
        return new expCustomTagAttribute( 'a', array( 'type' => $type ) + $spec );
    }

    /** CA-01 */
    public function testValidation()
    {
        $text = $this->attribute( 'text', array( 'min' => 2, 'max' => 5, 'pattern' => '^[a-z]+$' ) );
        $this->assertNull( $text->validate( 'abc' ) );
        $this->assertNotNull( $text->validate( 'a' ) );
        $this->assertNotNull( $text->validate( 'abcdef' ) );
        $this->assertNotNull( $text->validate( 'AB1' ) );
        $this->assertNull( $text->validate( '' ), 'empty is fine unless required' );
        $this->assertNotNull( $this->attribute( 'text', array( 'required' => true ) )->validate( ' ' ) );
        $this->assertNull( $this->attribute( 'text', array( 'required' => true, 'default' => 'x' ) )->validate( '' ), 'a default fills a required value' );

        $number = $this->attribute( 'number', array( 'min' => 0, 'max' => 10 ) );
        $this->assertNull( $number->validate( '7' ) );
        $this->assertNull( $number->validate( '2.5' ) );
        $this->assertNotNull( $number->validate( '11' ) );
        $this->assertNotNull( $number->validate( '-1' ) );
        $this->assertNotNull( $number->validate( 'ten' ) );

        $boolean = $this->attribute( 'boolean' );
        foreach ( array( 'true', 'false', '1', '0', 'yes', 'no', 'on', 'off' ) as $word )
            $this->assertNull( $boolean->validate( $word ) );
        $this->assertNotNull( $boolean->validate( 'maybe' ) );

        $select = $this->attribute( 'select', array( 'options' => array( 'info', 'warning' ) ) );
        $this->assertNull( $select->validate( 'info' ) );
        $this->assertNotNull( $select->validate( 'INFO' ) );

        $color = $this->attribute( 'color' );
        $this->assertNull( $color->validate( 'accent' ) );
        $this->assertNotNull( $color->validate( '#ff0000' ) );

        foreach ( array( 'node', 'image' ) as $type )
        {
            $this->assertNull( $this->attribute( $type )->validate( '42' ) );
            $this->assertNotNull( $this->attribute( $type )->validate( '0' ) );
            $this->assertNotNull( $this->attribute( $type )->validate( '4 2' ) );
        }

        $date = $this->attribute( 'date', array( 'min' => gmmktime( 0, 0, 0, 1, 1, 2020 ) ) );
        $this->assertNull( $date->validate( '2026-12-26' ) );
        $this->assertNotNull( $date->validate( '2026-02-30' ) );
        $this->assertNotNull( $date->validate( '26.12.2026' ) );
        $this->assertNotNull( $date->validate( '2019-12-31' ) );

        $url = $this->attribute( 'url', array( 'schemes' => array( 'https' ) ) );
        $this->assertNull( $url->validate( 'https://example.invalid/' ) );
        $this->assertNotNull( $url->validate( 'http://example.invalid/' ) );
        $this->assertNotNull( $url->validate( 'javascript:alert(1)' ) );
    }

    /** CA-02 */
    public function testNormalize()
    {
        $this->assertSame( 7, $this->attribute( 'number' )->normalize( '7' ) );
        $this->assertSame( 2.5, $this->attribute( 'number' )->normalize( '2.5' ) );
        $this->assertTrue( $this->attribute( 'boolean' )->normalize( 'yes' ) );
        $this->assertFalse( $this->attribute( 'boolean' )->normalize( '' ) );
        $this->assertTrue( $this->attribute( 'boolean', array( 'default' => 'true' ) )->normalize( 'bogus' ) );
        $this->assertSame( 42, $this->attribute( 'node' )->normalize( '42' ) );
        $this->assertSame( array( 'iso' => '2026-12-26', 'timestamp' => gmmktime( 0, 0, 0, 12, 26, 2026 ) ), $this->attribute( 'date' )->normalize( '2026-12-26' ) );
        $select = $this->attribute( 'select', array( 'options' => array( 'info', 'tip' ), 'default' => 'info' ) );
        $this->assertSame( 'tip', $select->normalize( 'tip' ) );
        $this->assertSame( 'info', $select->normalize( 'evil' ), 'an invalid stored value shows as the default' );
        $this->assertNull( $this->attribute( 'text' )->normalize( '' ) );
        $this->assertSame( '', $this->attribute( 'url' )->normalize( 'javascript:x' ) === null ? '' : 'not null' );
    }

    /** CA-03 */
    public function testPrintableIsEscaped()
    {
        $text = $this->attribute( 'text' );
        $this->assertSame( '&lt;b&gt; &quot;x&quot; &#039;y&#039; &amp;', $text->printable( $text->normalize( '<b> "x" \'y\' &' ) ) );
        $html = $this->attribute( 'html' );
        $this->assertSame( '&lt;b&gt;', $html->printable( '<b>', false ) );
        $this->assertSame( '<b>', $html->printable( '<b>', true ) );
        $this->assertSame( '', $this->attribute( 'color' )->printable( 'x y' ) );
        $this->assertSame( 'link', $this->attribute( 'url' )->editorType() );
        $this->assertSame( 'checkbox', $this->attribute( 'boolean' )->editorType() );
    }

    /** CA-04 */
    public function testSafeUrl()
    {
        $schemes = array( 'https', 'http', 'mailto', 'tel' );
        foreach ( array( 'https://example.invalid/a?b=c', 'mailto:a@example.invalid', '/path', 'page.html', '?q=1', '#top' ) as $url )
            $this->assertSame( $url, expCustomTagEscaper::safeUrl( $url, $schemes ), $url );
        foreach ( array( 'javascript:alert(1)', 'JaVaScRiPt:alert(1)', "java\tscript:alert(1)", 'data:text/html,x', '//evil.invalid/',
                         '/\\evil.invalid', 'vbscript:x', 'a:b/c', '' ) as $url )
            $this->assertSame( '', expCustomTagEscaper::safeUrl( $url, $schemes ), $url );
        $this->assertSame( '', expCustomTagEscaper::safeUrl( 'http://x.invalid/', array( 'https' ) ) );
        $this->assertSame( 'https://x.invalid/?a=1&amp;b=2', expCustomTagEscaper::escape( 'https://x.invalid/?a=1&b=2', 'url', $schemes ) );
    }

    /** CA-05 */
    public function testContexts()
    {
        $this->assertSame( '&lt;script&gt;', expCustomTagEscaper::escape( '<script>' ) );
        $json = expCustomTagEscaper::json( array( 'a' => '</script><!--&\'' ) );
        $this->assertStringNotContainsString( '</script>', $json );
        $this->assertStringNotContainsString( '<!--', $json );
        $this->assertSame( array( 'a' => '</script><!--&\'' ), json_decode( $json, true ) );
        $this->assertSame( 'accent-2', expCustomTagEscaper::cssIdentifier( ' Accent-2 ' ) );
        $this->assertSame( '', expCustomTagEscaper::cssIdentifier( 'red;}body{' ) );
        $this->assertSame( 'a b', expCustomTagEscaper::text( "<i>a</i>\n\x07 b" ) );
        $this->assertSame( '', expCustomTagEscaper::html( array( 'x' ) ) );
    }
}
