<?php
/**
 * expLayoutSetClassic: a layout set (print, opml, outline) on a single page application siteaccess drawn with the
 * design of its classic siteaccess. Which siteaccess (only a listed layout, an available siteaccess, never the current
 * one), the design list read from a site.ini, the in-memory apply with the override siteaccess and the cache variant
 * key, and its reset for persistent workers. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/pageoutline/expLayoutSetClassicTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 5 ) . '/kernel/classes/explayoutsetclassic.php';

class expLayoutSetClassicTest extends PHPUnit\Framework\TestCase
{
    /** @var array site.ini [DesignSettings] before the test */
    protected $designSettings = array();

    protected function setUp(): void
    {
        $ini = eZINI::instance();
        foreach ( array( 'SiteDesign', 'AdditionalSiteDesignList' ) as $name )
            $this->designSettings[$name] = $ini->hasVariable( 'DesignSettings', $name ) ? $ini->variable( 'DesignSettings', $name ) : array();
        expLayoutSetClassic::beginRequest();
        unset( $GLOBALS['expUISwitchVariantKey'] );
    }

    protected function tearDown(): void
    {
        expLayoutSetClassic::beginRequest();
        $ini = eZINI::instance();
        foreach ( $this->designSettings as $name => $value )
            $ini->setVariable( 'DesignSettings', $name, $value );
        eZTemplateDesignResource::clearInMemoryCache();
        eZTemplateDesignResource::instance()->setOverrideAccess( false );
        unset( $GLOBALS['eZTemplateDesignResourceBases'], $GLOBALS['expUISwitchVariantKey'] );
    }

    public function testSiteAccessFor()
    {
        $layouts = array( 'print', 'opml', 'outline' );
        $available = array( 'site', 'react', 'admin' );
        $this->assertSame( 'site', expLayoutSetClassic::siteAccessFor( 'print', 'react', 'site', $layouts, $available ) );
        $this->assertSame( 'site', expLayoutSetClassic::siteAccessFor( 'outline', 'react', ' site ', $layouts, $available ) );
        // not set, the current siteaccess itself, not available, not a name
        $this->assertSame( '', expLayoutSetClassic::siteAccessFor( 'print', 'react', '', $layouts, $available ) );
        $this->assertSame( '', expLayoutSetClassic::siteAccessFor( 'print', 'site', 'site', $layouts, $available ) );
        $this->assertSame( '', expLayoutSetClassic::siteAccessFor( 'print', 'react', 'gone', $layouts, $available ) );
        $this->assertSame( '', expLayoutSetClassic::siteAccessFor( 'print', 'react', '../site', $layouts, array( '../site' ) ) );
        // a layout not listed, no layout
        $this->assertSame( '', expLayoutSetClassic::siteAccessFor( 'popup', 'react', 'site', $layouts, $available ) );
        $this->assertSame( '', expLayoutSetClassic::siteAccessFor( '', 'react', 'site', $layouts, $available ) );
        $this->assertSame( '', expLayoutSetClassic::siteAccessFor( 'print', 'react', 'site', array(), $available ) );
    }

    public function testDesignList()
    {
        $ini = new eZINI( 'site.ini', 'settings', null, null, true );
        $ini->setVariable( 'DesignSettings', 'SiteDesign', 'media' );
        $ini->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', array( 'ezwebin', 'media', '', 'standard', 'ezwebin', 'base' ) );
        $this->assertSame( array( 'site' => 'media', 'additional' => array( 'ezwebin', 'standard', 'base' ) ), expLayoutSetClassic::designList( $ini ) );
    }

    public function testApplyAndReset()
    {
        $ini = eZINI::instance();
        $ini->setVariable( 'DesignSettings', 'SiteDesign', 'react_media' );
        $ini->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', array( 'media', 'ezwebin', 'standard', 'base' ) );
        $GLOBALS['expUISwitchVariantKey'] = 'fd-doc';

        expLayoutSetClassic::apply( 'site', array( 'site' => 'media', 'additional' => array( 'ezwebin', 'standard', 'base' ) ), $ini );
        $this->assertSame( 'site', expLayoutSetClassic::appliedSiteAccess() );
        $this->assertSame( 'media', $ini->variable( 'DesignSettings', 'SiteDesign' ) );
        $this->assertSame( array( 'ezwebin', 'standard', 'base' ), $ini->variable( 'DesignSettings', 'AdditionalSiteDesignList' ) );
        $this->assertSame( 'media', eZTemplateDesignResource::designSetting( 'site' ) );
        $this->assertSame( 'site', eZTemplateDesignResource::instance()->OverrideSiteAccess );
        $this->assertSame( 'fd-doc.ls-site', $GLOBALS['expUISwitchVariantKey'] );
        // applied once per request
        $this->assertSame( 'site', expLayoutSetClassic::applyRequest( 'print' ) );

        // the next request of a persistent worker starts from the siteaccess's own design
        expLayoutSetClassic::beginRequest();
        $this->assertSame( '', expLayoutSetClassic::appliedSiteAccess() );
        $this->assertSame( 'react_media', $ini->variable( 'DesignSettings', 'SiteDesign' ) );
        $this->assertSame( array( 'media', 'ezwebin', 'standard', 'base' ), $ini->variable( 'DesignSettings', 'AdditionalSiteDesignList' ) );
        $this->assertSame( 'react_media', eZTemplateDesignResource::designSetting( 'site' ) );
        $this->assertFalse( eZTemplateDesignResource::instance()->OverrideSiteAccess );
    }

    public function testApplyRequestWithoutSettingsChangesNothing()
    {
        $ini = eZINI::instance();
        $ini->setVariable( 'DesignSettings', 'SiteDesign', 'react_media' );
        $layoutIni = eZINI::instance( 'layout.ini' );
        $before = $layoutIni->hasVariable( 'LayoutSetSettings', 'ClassicSiteAccess' ) ? $layoutIni->variable( 'LayoutSetSettings', 'ClassicSiteAccess' ) : null;
        $layoutIni->setVariable( 'LayoutSetSettings', 'ClassicSiteAccess', '' );
        try
        {
            $this->assertSame( '', expLayoutSetClassic::applyRequest( 'print' ) );
            $this->assertSame( 'react_media', $ini->variable( 'DesignSettings', 'SiteDesign' ) );
            $this->assertArrayNotHasKey( 'expUISwitchVariantKey', $GLOBALS );
        }
        finally
        {
            if ( $before === null )
                $layoutIni->removeSetting( 'LayoutSetSettings', 'ClassicSiteAccess' );
            else
                $layoutIni->setVariable( 'LayoutSetSettings', 'ClassicSiteAccess', $before );
        }
    }
}
