<?php
/**
 * A table of contents rendered on the server from the text's own headings (expCustomTagHeadings). No database.
 *
 *  CH-01  the entries carry the anchors the XHTML output gives the headings, also for repeated and nested headings
 *  CH-02  depth, the tag's own headings left out, nothing without headings
 *  CH-03  the anchors survive the page anchors filter: with it on and off the links reach their headings
 *  CH-04  a tag with DataProvider=expCustomTagHeadings gets the list through $customtag.data in every output
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/xmltext/eZXMLTextTestFixtures.php';

class expCustomTagHeadingsTest extends eZXMLTextTestCase
{
    const ROOT = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';

    /** two top headings with the same text, one nested, one deeper, one empty */
    const TEXT = '<section><header>Intro</header><paragraph>a</paragraph>'
               . '<section><header>Details &amp; more</header><paragraph>b</paragraph>'
               . '<section><header>Deep</header><paragraph>c</paragraph></section></section></section>'
               . '<section><header>Intro</header><paragraph>d</paragraph>'
               . '<section><header>Second details</header></section><section><header> </header></section></section>';

    protected function tearDown(): void
    {
        expCustomTagRegistry::replaceInstance( null );
        expCustomTagRegistry::resetInstances();
        parent::tearDown();
    }

    private static function document( $body )
    {
        $dom = new DOMDocument();
        $dom->loadXML( self::ROOT . $body . '</section>' );
        return $dom;
    }

    private static function html( $body )
    {
        $handler = new eZXHTMLXMLOutput( self::ROOT . $body . '</section>', false );
        return (string)$handler->outputText();
    }

    /** CH-01 */
    public function testEntriesMatchTheAnchorsOfTheOutput()
    {
        $entries = expCustomTagHeadings::entries( self::document( self::TEXT ), 0, 3 );
        $this->assertSame( array( 'Intro', 'Details & more', 'Deep', 'Intro', 'Second details' ), array_column( $entries, 'text' ) );
        $this->assertSame( array( 1, 2, 3, 1, 2 ), array_column( $entries, 'level' ) );
        $anchors = array_column( $entries, 'anchor' );
        $this->assertSame( count( $anchors ), count( array_unique( $anchors ) ), 'repeated headings get different anchors' );
        $html = self::html( self::TEXT );
        foreach ( $anchors as $anchor )
            $this->assertStringContainsString( 'id="' . $anchor . '"', $html, $anchor );
        $this->assertSame( 'eztoc42_2_2', expCustomTagHeadings::entries( self::document( self::TEXT ), 42, 3 )[4]['anchor'] ?? null,
                           'the attribute id prefixes the anchor as header.tpl does; level 2 counts on through the text' );
    }

    /** CH-02 */
    public function testDepthSkipAndEmpty()
    {
        $this->assertSame( array( 'Intro', 'Intro' ), array_column( expCustomTagHeadings::entries( self::document( self::TEXT ), 0, 1 ), 'text' ) );
        $this->assertSame( array(), expCustomTagHeadings::entries( self::document( '<paragraph>no headings</paragraph>' ), 0, 3 ) );
        $this->assertSame( '', expCustomTagHeadings::listHtml( array() ) );
        $dom = self::document( '<section><header>Out</header><paragraph><custom name="box"><section><header>In</header></section></custom></paragraph></section>' );
        $box = $dom->getElementsByTagName( 'custom' )->item( 0 );
        $this->assertSame( array( 'Out' ), array_column( expCustomTagHeadings::entries( $dom, 0, 3, $box ), 'text' ) );
        $list = expCustomTagHeadings::listHtml( expCustomTagHeadings::entries( self::document( self::TEXT ), 0, 3 ), 'x' );
        $this->assertSame( 1, preg_match( '#^<ol class="x__list"><li class="x__item x__item--level-1"><a href="\#eztoc1">Intro</a><ol class="x__list"><li class="x__item x__item--level-2"><a href="\#eztoc1_1">Details &amp; more</a><ol class="x__list">#', $list ), $list );
        $this->assertSame( substr_count( $list, '<ol' ), substr_count( $list, '</ol>' ) );
        $this->assertSame( substr_count( $list, '<li' ), substr_count( $list, '</li>' ) );
        libxml_use_internal_errors( true );
        $check = new DOMDocument();
        $this->assertTrue( $check->loadXML( '<div>' . $list . '</div>' ), 'well formed' );
        libxml_clear_errors();
    }

    /** CH-03 */
    public function testAnchorsSurviveThePageAnchorsFilter()
    {
        $html = self::html( self::TEXT );
        $filtered = expPageAnchors::process( $html, array( 'fragment' => true ) );
        foreach ( expCustomTagHeadings::entries( self::document( self::TEXT ), 0, 3 ) as $entry )
        {
            $this->assertStringContainsString( 'id="' . $entry['anchor'] . '"', $html, 'filter off: ' . $entry['anchor'] );
            $this->assertStringContainsString( 'id="' . $entry['anchor'] . '"', $filtered, 'filter on: ' . $entry['anchor'] );
        }
    }

    /** CH-04 */
    public function testDataProviderInEveryOutput()
    {
        expCustomTagRegistry::replaceInstance( expCustomTagRegistry::fromBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'page_toc' ), 'LibraryTagSet' => 'all' ),
            'page_toc' => array( 'Label' => 'Contents', 'CustomAttributes' => array( 'depth' ), 'AttributeType' => array( 'depth' => 'select' ),
                                 'AttributeOptions' => array( 'depth' => 'two;three;four' ), 'AttributeDefault' => array( 'depth' => 'three' ),
                                 'DataProvider' => 'expCustomTagHeadings', 'Contains' => 'none' ),
        ) ) );
        $body = '<paragraph><custom name="page_toc" custom:depth="two"></custom></paragraph>' . self::TEXT;
        $dom = self::document( $body );
        $element = $dom->getElementsByTagName( 'custom' )->item( 0 );
        foreach ( array( 'web', 'email', 'print', 'api' ) as $context )
        {
            $state = array( 'attribute_id' => 7 );
            $prepared = expCustomTagRenderer::prepare( 'page_toc', array( 'name' => 'page_toc', 'custom:depth' => 'two' ), $element, $state, null, $context );
            $data = $prepared['tpl_vars']['customtag']['data'];
            $this->assertSame( 2, $data['count'], $context );
            $this->assertSame( array( 'eztoc7_1', 'eztoc7_2' ), array_column( $data['headings'], 'anchor' ), $context );
            $this->assertStringContainsString( '<a href="#eztoc7_1">Intro</a>', $data['list'], $context );
        }
        $this->assertNull( expCustomTagRenderer::currentElement(), 'the element is only set while the provider runs' );
        $state = array();
        $empty = expCustomTagRenderer::prepare( 'page_toc', array( 'name' => 'page_toc' ), self::document( '<paragraph><custom name="page_toc"></custom></paragraph>' )->getElementsByTagName( 'custom' )->item( 0 ), $state, null, 'web' );
        $this->assertSame( 0, $empty['tpl_vars']['customtag']['data']['count'] );
        $this->assertSame( '', $empty['tpl_vars']['customtag']['data']['list'] );
    }
}
