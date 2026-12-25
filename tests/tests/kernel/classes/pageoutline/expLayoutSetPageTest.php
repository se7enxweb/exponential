<?php
/**
 * expLayoutSetPage: what a layout set (print, opml, outline) draws as the page on an Exponential Layouts site. The
 * zones of a prepared layout without the shared (linked) zones and the excluded ones, the blocks that count, the
 * settings with a layout set's own group, and no layout at all without the extension. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/pageoutline/expLayoutSetPageTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 5 ) . '/kernel/classes/explayoutsetpage.php';

class expLayoutSetPageTest extends PHPUnit\Framework\TestCase
{
    /** @var array layout.ini groups before the test, name => values */
    protected $saved = array();

    protected function setUp(): void
    {
        $ini = eZINI::instance( 'layout.ini' );
        foreach ( array( 'LayoutSetSettings', 'print' ) as $group )
            $this->saved[$group] = $ini->hasGroup( $group ) ? $ini->group( $group ) : null;
    }

    protected function tearDown(): void
    {
        expLayoutSetPage::setLayoutsAvailable( null );
        $ini = eZINI::instance( 'layout.ini' );
        foreach ( $this->saved as $group => $values )
        {
            if ( $values === null )
            {
                $ini->removeGroup( $group );
                continue;
            }
            foreach ( array( 'LinkedZones', 'ExcludeZones', 'PageLayouts', 'PageLayoutViewModes', 'PageLayoutTemplate' ) as $name )
            {
                if ( array_key_exists( $name, $values ) )
                    $ini->setVariable( $group, $name, $values[$name] );
                else
                    $ini->removeSetting( $group, $name );
            }
        }
    }

    /** a layout as Exponential Layouts prepares it: the shared header and footer, the page's own zones */
    protected function layout()
    {
        $block = function ( $id, $definition = 'title', $parent = 0 ) {
            return array( 'id' => $id, 'parent_id' => $parent, 'definition_identifier' => $definition );
        };
        return array(
            'id' => 27,
            'layout_type' => 'layout_2',
            'zones' => array(
                array( 'identifier' => 'header', 'linked_layout_id' => 2, 'blocks' => array( $block( 1, 'tpl_block' ) ) ),
                array( 'identifier' => 'top', 'linked_layout_id' => null, 'blocks' => array( $block( 2 ), $block( 3, 'html', 2 ) ) ),
                array( 'identifier' => 'main', 'linked_layout_id' => null, 'blocks' => array( $block( 4, 'list' ), $block( 5, '' ) ) ),
                array( 'identifier' => 'prefooter', 'linked_layout_id' => 7, 'blocks' => array( $block( 6 ) ) ),
                array( 'identifier' => 'footer', 'linked_layout_id' => 2, 'blocks' => array( $block( 7, 'tpl_block' ) ) ),
            ),
        );
    }

    protected function identifiers( $layout )
    {
        return array_map( function ( $zone ) { return $zone['identifier']; }, $layout['zones'] );
    }

    public function testLinkedZonesAreLeftOut()
    {
        $layout = expLayoutSetPage::prepare( $this->layout() );
        $this->assertSame( array( 'top', 'main' ), $this->identifiers( $layout ) );
        $this->assertSame( 27, $layout['id'] );
        $this->assertSame( 'layout_2', $layout['layout_type'] );
    }

    public function testLinkedZonesIncluded()
    {
        $layout = expLayoutSetPage::prepare( $this->layout(), 'include' );
        $this->assertSame( array( 'header', 'top', 'main', 'prefooter', 'footer' ), $this->identifiers( $layout ) );
    }

    public function testExcludedZones()
    {
        $layout = expLayoutSetPage::prepare( $this->layout(), 'include', array( 'header', 'footer' ) );
        $this->assertSame( array( 'top', 'main', 'prefooter' ), $this->identifiers( $layout ) );
        $layout = expLayoutSetPage::prepare( $this->layout(), 'exclude', array( 'top' ) );
        $this->assertSame( array( 'main' ), $this->identifiers( $layout ) );
    }

    public function testNothingLeftIsTheContentView()
    {
        // only the shared zones have blocks: the content view is the page
        $this->assertFalse( expLayoutSetPage::prepare( $this->layout(), 'exclude', array( 'top', 'main' ) ) );
        $this->assertFalse( expLayoutSetPage::prepare( false ) );
        $this->assertFalse( expLayoutSetPage::prepare( array( 'id' => 1 ) ) );
        $this->assertFalse( expLayoutSetPage::prepare( array( 'id' => 1, 'zones' => array() ) ) );
        $this->assertFalse( expLayoutSetPage::prepare( array( 'id' => 1, 'zones' => array( array( 'identifier' => 'main', 'blocks' => array() ) ) ) ) );
    }

    public function testRenderableBlocks()
    {
        // top-level blocks with a definition: not the child (parent 2), not the block without a definition
        $this->assertSame( 5, expLayoutSetPage::renderableBlockCount( $this->layout() ) );
        $this->assertSame( 2, expLayoutSetPage::renderableBlockCount( expLayoutSetPage::prepare( $this->layout() ) ) );
        $this->assertSame( 0, expLayoutSetPage::renderableBlockCount( array() ) );
        $this->assertSame( 0, expLayoutSetPage::renderableBlockCount( array( 'zones' => array( 'x', array( 'blocks' => 'y' ) ) ) ) );
    }

    public function testSettingsDefaults()
    {
        $ini = eZINI::instance( 'layout.ini' );
        $ini->removeGroup( 'LayoutSetSettings' );
        $settings = expLayoutSetPage::settings( '', $ini );
        $this->assertTrue( $settings['enabled'] );
        $this->assertSame( 'exclude', $settings['linked_zones'] );
        $this->assertSame( array(), $settings['exclude_zones'] );
        $this->assertSame( array( 'full' ), $settings['view_modes'] );
        $this->assertSame( 'design:explayouts/layout.tpl', $settings['template'] );
    }

    public function testSettingsOfALayoutSet()
    {
        $ini = eZINI::instance( 'layout.ini' );
        $ini->setVariable( 'LayoutSetSettings', 'LinkedZones', 'exclude' );
        $ini->setVariable( 'LayoutSetSettings', 'ExcludeZones', array( 'header', ' ', '' ) );
        $ini->setVariable( 'LayoutSetSettings', 'PageLayouts', 'enabled' );
        $ini->setVariable( 'print', 'LinkedZones', 'include' );
        $ini->setVariable( 'print', 'ExcludeZones', array( 'footer' ) );

        $settings = expLayoutSetPage::settings( 'opml', $ini );
        $this->assertSame( 'exclude', $settings['linked_zones'] );
        $this->assertSame( array( 'header' ), $settings['exclude_zones'] );

        $settings = expLayoutSetPage::settings( 'print', $ini );
        $this->assertSame( 'include', $settings['linked_zones'] );
        $this->assertSame( array( 'footer' ), $settings['exclude_zones'] );

        $ini->setVariable( 'LayoutSetSettings', 'PageLayouts', 'disabled' );
        $this->assertFalse( expLayoutSetPage::settings( 'opml', $ini )['enabled'] );
        // anything but include is exclude
        $ini->setVariable( 'print', 'LinkedZones', 'yes' );
        $this->assertSame( 'exclude', expLayoutSetPage::settings( 'print', $ini )['linked_zones'] );
    }

    public function testNoLayoutWithoutTheExtension()
    {
        expLayoutSetPage::setLayoutsAvailable( false );
        $this->assertFalse( expLayoutSetPage::layoutsAvailable() );
        $this->assertFalse( expLayoutSetPage::layoutForNode( 2, 'full', 'print' ) );
        $this->assertSame( array( 'result' => false ), expLayoutSetPage::fetchPageLayout( 2 ) );
    }

    public function testNoLayoutForANodeOrViewModeThatHasNone()
    {
        expLayoutSetPage::setLayoutsAvailable( true );
        $this->assertFalse( expLayoutSetPage::layoutForNode( 0, 'full', 'print' ) );
        $this->assertFalse( expLayoutSetPage::layoutForNode( -3, 'full', 'print' ) );
        // a view mode not in PageLayoutViewModes[]: no module is asked
        $ini = eZINI::instance( 'layout.ini' );
        $ini->setVariable( 'LayoutSetSettings', 'PageLayouts', 'enabled' );
        $ini->setVariable( 'LayoutSetSettings', 'PageLayoutViewModes', array( 'full' ) );
        $this->assertFalse( expLayoutSetPage::layoutForNode( 2, 'line', 'print' ) );
        $ini->setVariable( 'LayoutSetSettings', 'PageLayouts', 'disabled' );
        $this->assertFalse( expLayoutSetPage::layoutForNode( 2, 'full', 'print' ) );
    }

    public function testAPageWithoutBodyIsNotKept()
    {
        // a page whose layout gave no body (a block or the layout could not be loaded for a moment) must not be kept
        // by the template-block cache or a page cache: the request's expiry becomes 0
        expCacheUntil::reset();
        $this->assertNull( expCacheUntil::expires() );
        $result = expLayoutSetPage::fetchPageNotKept( 2, 'print' );
        $this->assertArrayHasKey( 'result', $result );
        $this->assertIsBool( $result['result'] );
        $this->assertSame( 0, expCacheUntil::expires() );
        expCacheUntil::reset();
    }
}
