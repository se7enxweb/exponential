<?php
/**
 * The icons and the preview samples of the custom tag library. No database, no rendering.
 *
 *  CI-01  every library tag of settings/content.ini has an Icon, and the icon set (share/icons/bootstrap-icons) has it
 *  CI-02  the editor's catalog names an icon of the set for each tag, the neutral one for an unknown or unsafe name
 *  CI-03  the catalog script and the admin's stylesheets: the icon box carries no data-icon attribute, which the admin
 *         designs draw as text in their icon font
 *  CI-04  sampleOf(): the example, then the default, then a sample of the type; optional addresses, nodes and images
 *         and samples that would not be valid stay empty; a date example counts from today
 *  CI-05  the samples of expCustomTagSample answer in run() only, and for the sample values only
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagIconsTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    /** CI-01 */
    public function testEveryLibraryIconIsInTheSet()
    {
        $missing = array();
        $count = 0;
        $section = $label = $icon = '';
        $check = function () use ( &$missing, &$count, &$section, &$label, &$icon ) {
            if ( $label === '' )
                return;
            $count++;
            if ( $icon === '' || !is_file( self::root() . '/' . expCustomTagEditorCatalog::ICON_DIRECTORY . '/' . $icon . '.svg' ) )
                $missing[] = "[$section] Icon=$icon";
        };
        foreach ( file( self::root() . '/settings/content.ini', FILE_IGNORE_NEW_LINES ) as $line )
        {
            if ( preg_match( '/^\[([^\]]+)\]\s*$/', $line, $m ) )
            {
                $check();
                $section = $m[1];
                $label = $icon = '';
            }
            else if ( preg_match( '/^Label=(.+)$/', $line, $m ) )
                $label = trim( $m[1] );
            else if ( preg_match( '/^Icon=(.*)$/', $line, $m ) )
                $icon = trim( $m[1] );
        }
        $check();
        $this->assertGreaterThan( 900, $count, 'the library tags were read' );
        $this->assertSame( array(), $missing, 'tags whose icon is not in share/icons/bootstrap-icons/svg' );
    }

    /** CI-02 */
    public function testCatalogIconName()
    {
        $this->assertSame( 'chat-square-text', expCustomTagEditorCatalog::iconName( 'chat-square-text' ) );
        foreach ( array( '', 'local_shipping', 'no-such-icon', '../svg/tag', 'a.svg' ) as $unknown )
            $this->assertSame( expCustomTagEditorCatalog::DEFAULT_ICON, expCustomTagEditorCatalog::iconName( $unknown ), $unknown );
        $this->assertFileExists( self::root() . '/' . expCustomTagEditorCatalog::ICON_DIRECTORY . '/' . expCustomTagEditorCatalog::DEFAULT_ICON . '.svg' );
    }

    /** CI-03 */
    public function testIconBoxIsNotDrawnByTheIconFont()
    {
        $script = file_get_contents( self::root() . '/extension/ezoe/design/standard/javascript/customtags/exp-customtag-catalog.js' );
        $this->assertStringNotContainsString( "'data-icon'", $script );
        $this->assertStringContainsString( 'exp-cte__glyph', $script );
        $this->assertStringContainsString( '.exp-cte__glyph', file_get_contents( self::root() . '/extension/ezoe/design/standard/stylesheets/customtags/exp-customtag-catalog.css' ) );
    }

    private static function attribute( $type, array $spec = array() )
    {
        return new expCustomTagAttribute( 'thing', array( 'type' => $type ) + $spec );
    }

    /** CI-04 */
    public function testSampleOf()
    {
        $sample = function ( $type, array $spec = array() ) { return expCustomTagAdmin::sampleOf( self::attribute( $type, $spec ) ); };
        $this->assertSame( 'A=1;B=2', $sample( 'textarea', array( 'example' => 'A=1;B=2', 'default' => 'x' ) ) );
        $this->assertSame( 'x', $sample( 'text', array( 'default' => 'x' ) ) );
        $this->assertSame( 'Thing', $sample( 'text' ) );
        $this->assertSame( '', $sample( 'text', array( 'example' => '' ) ) );
        $this->assertSame( '', $sample( 'text', array( 'max' => 3 ) ), 'the label is too long' );
        foreach ( array( 'url', 'node', 'image' ) as $type )
        {
            $this->assertSame( '', $sample( $type ), "optional $type" );
            $this->assertNotSame( '', $sample( $type, array( 'required' => true ) ), "required $type" );
        }
        $this->assertSame( date( 'Y-m-d', strtotime( '+30 days' ) ), $sample( 'date', array( 'example' => '+30 days' ) ) );
        $this->assertArrayNotHasKey( 'example', self::attribute( 'text' )->toArray() );
        $this->assertSame( 'b', self::attribute( 'text', array( 'example' => 'b' ) )->toArray()['example'] );
    }

    /** CI-05 */
    public function testSamplesOnlyInAPreview()
    {
        $this->assertFalse( expCustomTagSample::isNode( expCustomTagSample::NODE_ID ) );
        $this->assertNull( expCustomTagSample::body( expCustomTagSample::DATA_URL ) );
        $this->assertSame( array( 'result' => array() ), expCustomTagSample::fetchSample( 'nodes' ) );
        $this->assertNotContains( expCustomTagSample::FRAME_HOST, expCustomTagConsent::frameHosts() );
        expCustomTagSample::run( function () {
            $this->assertTrue( expCustomTagSample::isNode( 2 ) );
            $this->assertFalse( expCustomTagSample::isNode( 3 ) );
            $this->assertNull( expCustomTagSample::body( 'https://www.example.org/other.json' ) );
            $this->assertCount( 3, expCustomTagDataSource::load( expCustomTagSample::DATA_URL )['rows'] );
            $this->assertCount( 3, expCustomTagDataSource::load( expCustomTagSample::FEED_URL, 'feed' )['rows'] );
            $this->assertCount( 3, expCustomTagSample::fetchSample( 'nodes' )['result'] );
        } );
        $this->assertFalse( expCustomTagSample::active() );
    }
}
