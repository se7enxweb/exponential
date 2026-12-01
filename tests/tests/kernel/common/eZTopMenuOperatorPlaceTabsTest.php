<?php
/**
 * menu.ini [Topmenu_<tab>] After= / Before=: an extension places its own tab next to another one from its own
 * settings, although they are read after the siteaccess's and only append the tab at the end of Tabs[].
 * No database: the tabs and their groups are the test's own.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZTopMenuOperatorPlaceTabsTest extends PHPUnit\Framework\TestCase
{
    const TABS = array( 'x201dashboard', 'x201content', 'x201setup', 'x201design', 'x201store' );

    protected function setUp(): void
    {
        $ini = eZINI::instance( 'menu.ini' );
        foreach ( self::TABS as $tab )
            $ini->setVariable( 'Topmenu_' . $tab, 'Name', $tab );
    }

    protected function tearDown(): void
    {
        $ini = eZINI::instance( 'menu.ini' );
        foreach ( self::TABS as $tab )
            $ini->removeGroup( 'Topmenu_' . $tab );
    }

    private static function set( $tab, $setting, $value )
    {
        eZINI::instance( 'menu.ini' )->setVariable( 'Topmenu_' . $tab, $setting, $value );
    }

    private static function place()
    {
        return eZTopMenuOperator::placeTabs( self::TABS, eZINI::instance( 'menu.ini' ) );
    }

    public function testATabAppendedAtTheEndMovesRightAfterItsAnchor()
    {
        self::set( 'x201store', 'After', 'x201setup' );
        $this->assertSame( array( 'x201dashboard', 'x201content', 'x201setup', 'x201store', 'x201design' ), self::place() );
    }

    public function testBeforePlacesTheTabInFrontOfItsAnchor()
    {
        self::set( 'x201store', 'Before', 'x201content' );
        $this->assertSame( array( 'x201dashboard', 'x201store', 'x201content', 'x201setup', 'x201design' ), self::place() );
    }

    public function testAfterWinsOverBefore()
    {
        self::set( 'x201store', 'After', 'x201setup' );
        self::set( 'x201store', 'Before', 'x201dashboard' );
        $this->assertSame( array( 'x201dashboard', 'x201content', 'x201setup', 'x201store', 'x201design' ), self::place() );
    }

    public function testAnAnchorThatIsNotListedLeavesTheTabWhereItIs()
    {
        self::set( 'x201store', 'After', 'x201missing' );
        $this->assertSame( self::TABS, self::place() );
    }

    public function testNoSettingKeepsTheListAsItIs()
    {
        $this->assertSame( self::TABS, self::place() );
    }
}
