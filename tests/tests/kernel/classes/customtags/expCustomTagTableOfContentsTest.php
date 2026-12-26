<?php
/**
 * The table_of_contents tag of the layout family, rendered through the real templates: the list of the text's
 * headings is made on the server, the same in every output and without JavaScript. No database.
 *
 *  TC-01  the web output lists the headings down to depth, links reach the heading anchors, repeated headings differ
 *  TC-02  e-mail, print and API outputs carry the same list, no script is loaded
 *  TC-03  without headings: the tag's own content, and with no content nothing at all
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/xmltext/eZXMLTextTestFixtures.php';

class expCustomTagTableOfContentsTest extends eZXMLTextTestCase
{
    const ROOT = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';

    const TEXT = '<section><header>Intro</header><paragraph>a</paragraph><section><header>Details &amp; more</header><paragraph>b</paragraph>'
               . '<section><header>Deep</header><paragraph>c</paragraph></section></section></section>'
               . '<section><header>Intro</header><paragraph>d</paragraph></section>';

    protected function setUp(): void
    {
        parent::setUp();
        expCustomTagRegistry::resetInstances();
        $schema = $GLOBALS['eZXMLSchemaGlobalInstance'];
        $definition = expCustomTagRegistry::instance()->definition( 'table_of_contents' );
        if ( !$definition )
            $this->markTestSkipped( 'table_of_contents is not defined in settings/content.ini' );
        if ( !in_array( 'table_of_contents', $schema->Schema['custom']['tagList'], true ) )
            $schema->Schema['custom']['tagList'][] = 'table_of_contents';
        $schema->Schema['custom']['customAttributes']['table_of_contents'] = $definition->storableAttributeNames();
    }

    protected function tearDown(): void
    {
        expCustomTagRegistry::resetInstances();
        parent::tearDown();
    }

    private function html( $body, $context = 'web' )
    {
        return expCustomTagContext::run( $context, function () use ( $body ) {
            $handler = new eZXHTMLXMLOutput( self::ROOT . $body . '</section>', false );
            return (string)$handler->outputText();
        } );
    }

    /** TC-01 */
    public function testWebListsTheHeadings()
    {
        $html = $this->html( '<paragraph><custom name="table_of_contents" custom:depth="three"></custom></paragraph>' . self::TEXT );
        $this->assertStringContainsString( 'data-exp-tag="table_of_contents"', $html );
        foreach ( array( 'eztoc1' => 'Intro', 'eztoc1_1' => 'Details &amp; more', 'eztoc2' => 'Intro' ) as $anchor => $text )
        {
            $this->assertStringContainsString( '<a href="#' . $anchor . '">' . $text . '</a>', $html );
            $this->assertStringContainsString( 'id="' . $anchor . '"', $html );
        }
        $this->assertStringNotContainsString( '>Deep</a>', $html, 'depth three stops at the second level' );
        $this->assertStringNotContainsString( 'table_of_contents.js', $html );
        $four = $this->html( '<paragraph><custom name="table_of_contents" custom:depth="four"></custom></paragraph>' . self::TEXT );
        $this->assertStringContainsString( '<a href="#eztoc1_1_1">Deep</a>', $four );
    }

    /** TC-02 */
    public function testEveryOutput()
    {
        foreach ( array( 'email', 'print', 'api' ) as $context )
        {
            $html = $this->html( '<paragraph><custom name="table_of_contents"></custom></paragraph>' . self::TEXT, $context );
            $this->assertStringContainsString( '<a href="#eztoc1_1">Details &amp; more</a>', $html, $context );
            $this->assertStringNotContainsString( '<script', $html, $context );
        }
    }

    /** TC-03 */
    public function testWithoutHeadings()
    {
        $manual = $this->html( '<paragraph><custom name="table_of_contents"><paragraph>See below</paragraph></custom></paragraph><paragraph>x</paragraph>' );
        $this->assertStringContainsString( 'See below', $manual );
        $this->assertStringContainsString( 'exp-tag-table-of-contents__body', $manual );
        $none = $this->html( '<paragraph><custom name="table_of_contents"></custom></paragraph><paragraph>x</paragraph>' );
        $this->assertStringNotContainsString( 'exp-tag-table-of-contents', $none );
    }
}
