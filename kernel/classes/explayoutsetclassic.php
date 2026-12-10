<?php
/**
 * File containing the expLayoutSetClassic class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A layout set on a siteaccess whose pages a script draws in the browser (a single page application, a React design):
 * the server answers such a siteaccess with a shell, so /layout/set/print|opml|outline/<path> would print, outline or
 * list an empty page. With layout.ini [LayoutSetSettings] ClassicSiteAccess=<siteaccess> in that siteaccess's
 * settings, the layouts of ClassicLayouts[] are drawn with the design list (site.ini [DesignSettings] SiteDesign,
 * AdditionalSiteDesignList[]) and the template overrides (override.ini) of the named classic siteaccess: the same
 * content view templates, the same Exponential Layouts zones and blocks as the classic site. Everything else stays
 * the siteaccess's own: its content, languages, URL prefix and links, so the links in the output lead to the pages
 * of the single page application.
 *
 * - Applied by the view layout/set, before the page in the layout is drawn, for that request only: the design list
 *   is set in memory (as expFrontDesignSwitch does), the template override map is the classic siteaccess's
 *   (eZTemplateDesignResource::setOverrideAccess(), as the version preview does).
 * - Caches: "ls-<siteaccess>" joins the request's cache variant key ($GLOBALS['expUISwitchVariantKey']), which
 *   separates the design base cache, compiled templates, {cache-block} and the content view cache.
 * - Persistent Velocity workers: beginRequest() puts back what the request before changed.
 *
 * Guide: doc/eng-us/guides/layout-sets.md, "React siteaccesses"
 *
 * @package kernel
 */
class expLayoutSetClassic
{
    /** a siteaccess name */
    const SITEACCESS_PATTERN = '/^[A-Za-z0-9_-]{1,64}$/';

    /** @var array|null the SiteDesign and AdditionalSiteDesignList before this request changed them */
    private static $previous = null;

    /** @var string the classic siteaccess applied in this request, '' for none */
    private static $applied = '';

    /**
     * The classic siteaccess a layout set is drawn with, '' when the siteaccess draws it itself.
     *
     * @param string $layoutSet the layout set of the request (print, opml, outline ...)
     * @param string $currentSiteAccess the siteaccess of the request
     * @param string $classicSiteAccess layout.ini [LayoutSetSettings] ClassicSiteAccess
     * @param string[] $classicLayouts layout.ini [LayoutSetSettings] ClassicLayouts[]
     * @param string[] $availableSiteAccesses site.ini [SiteAccessSettings] AvailableSiteAccessList[]
     * @return string
     */
    public static function siteAccessFor( $layoutSet, $currentSiteAccess, $classicSiteAccess, array $classicLayouts, array $availableSiteAccesses )
    {
        $layoutSet = (string)$layoutSet;
        $classicSiteAccess = trim( (string)$classicSiteAccess );
        if ( $layoutSet === '' || $classicSiteAccess === '' || $classicSiteAccess === (string)$currentSiteAccess )
            return '';
        if ( !preg_match( self::SITEACCESS_PATTERN, $classicSiteAccess ) )
            return '';
        if ( !in_array( $layoutSet, array_map( 'trim', array_map( 'strval', $classicLayouts ) ), true ) )
            return '';
        if ( !in_array( $classicSiteAccess, array_map( 'strval', $availableSiteAccesses ), true ) )
            return '';
        return $classicSiteAccess;
    }

    /**
     * The design list of a siteaccess: its SiteDesign first, then AdditionalSiteDesignList[] (without doubles).
     *
     * @param eZINI $siteIni the siteaccess's site.ini
     * @return array( 'site' => string, 'additional' => string[] )
     */
    public static function designList( eZINI $siteIni )
    {
        $site = (string)$siteIni->variable( 'DesignSettings', 'SiteDesign' );
        $additional = array();
        if ( $siteIni->hasVariable( 'DesignSettings', 'AdditionalSiteDesignList' ) )
        {
            foreach ( (array)$siteIni->variable( 'DesignSettings', 'AdditionalSiteDesignList' ) as $design )
            {
                $design = trim( (string)$design );
                if ( $design !== '' && $design !== $site && !in_array( $design, $additional, true ) )
                    $additional[] = $design;
            }
        }
        return array( 'site' => $site, 'additional' => $additional );
    }

    /**
     * Start of a request: puts back the design settings the request before changed (persistent Velocity workers).
     */
    public static function beginRequest()
    {
        if ( self::$previous !== null )
        {
            $ini = eZINI::instance();
            $ini->setVariable( 'DesignSettings', 'SiteDesign', self::$previous['site'] );
            $ini->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', self::$previous['additional'] );
            self::resetDesignState();
        }
        if ( self::$applied !== '' && isset( $GLOBALS['eZTemplateDesignResourceInstance'] ) )
            $GLOBALS['eZTemplateDesignResourceInstance']->setOverrideAccess( false );
        self::$previous = null;
        self::$applied = '';
    }

    /**
     * Draws the layout set of this request with the classic siteaccess's design, when the settings ask for it.
     * Never throws.
     *
     * @param string $layoutSet the layout set (print, opml, outline ...)
     * @return string the classic siteaccess applied, '' when none
     */
    public static function applyRequest( $layoutSet )
    {
        try
        {
            if ( self::$applied !== '' )
                return self::$applied;
            $layoutIni = eZINI::instance( 'layout.ini' );
            $siteIni = eZINI::instance();
            $siteAccess = self::siteAccessFor(
                $layoutSet,
                isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '',
                $layoutIni->hasVariable( 'LayoutSetSettings', 'ClassicSiteAccess' ) ? $layoutIni->variable( 'LayoutSetSettings', 'ClassicSiteAccess' ) : '',
                $layoutIni->hasVariable( 'LayoutSetSettings', 'ClassicLayouts' ) ? (array)$layoutIni->variable( 'LayoutSetSettings', 'ClassicLayouts' ) : array(),
                $siteIni->hasVariable( 'SiteAccessSettings', 'AvailableSiteAccessList' ) ? (array)$siteIni->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' ) : array()
            );
            if ( $siteAccess === '' )
                return '';
            $designs = self::designList( eZSiteAccess::getIni( $siteAccess, 'site.ini' ) );
            if ( $designs['site'] === '' )
                return '';
            self::apply( $siteAccess, $designs, $siteIni );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
        }
        return self::$applied;
    }

    /**
     * Sets the design list and the override siteaccess for this request, and the cache variant key.
     *
     * @param string $siteAccess
     * @param array $designs array( 'site' => string, 'additional' => string[] )
     * @param eZINI $siteIni the current site.ini
     */
    public static function apply( $siteAccess, array $designs, eZINI $siteIni )
    {
        self::$previous = array( 'site' => (string)$siteIni->variable( 'DesignSettings', 'SiteDesign' ),
                                 'additional' => $siteIni->hasVariable( 'DesignSettings', 'AdditionalSiteDesignList' ) ? (array)$siteIni->variable( 'DesignSettings', 'AdditionalSiteDesignList' ) : array() );
        $siteIni->setVariable( 'DesignSettings', 'SiteDesign', $designs['site'] );
        $siteIni->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', $designs['additional'] );
        self::resetDesignState();
        if ( class_exists( 'eZTemplateDesignResource' ) )
            eZTemplateDesignResource::instance()->setOverrideAccess( $siteAccess );
        self::$applied = (string)$siteAccess;
        $key = isset( $GLOBALS['expUISwitchVariantKey'] ) ? (string)$GLOBALS['expUISwitchVariantKey'] : '';
        $GLOBALS['expUISwitchVariantKey'] = ( $key !== '' ? $key . '.' : '' ) . 'ls-' . $siteAccess;
    }

    /**
     * @return string the classic siteaccess applied in this request, '' when none
     */
    public static function appliedSiteAccess()
    {
        return self::$applied;
    }

    /**
     * Forgets what was built from the design list (design names, design bases, the template override map).
     */
    protected static function resetDesignState()
    {
        if ( class_exists( 'eZTemplateDesignResource' ) )
            eZTemplateDesignResource::clearInMemoryCache();
        unset( $GLOBALS['eZTemplateDesignResourceBases'] );
    }
}

?>
