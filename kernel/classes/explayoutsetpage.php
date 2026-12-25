<?php
/**
 * File containing the expLayoutSetPage class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * What a layout set (/layout/set/print|opml|outline/<path>) draws as the page: on a site with Exponential Layouts, a
 * page whose layout has blocks is drawn by the pagelayout from the layout's zones and blocks, not from the content
 * view ($module_result.content holds little or nothing of it: the front page, a landing page, a section page). The
 * print sheet, the OPML outline and the outline browser then need the layout's zones too, or they show an empty page.
 *
 * fetch( 'layout', 'page_layout', hash( 'node_id', <id>, 'view_mode', 'full', 'layout_set', <name> ) ) gives the
 * page's layout, prepared as the extension's design:explayouts/layout.tpl takes it, with the zones a sheet of paper
 * or an outline has no use for left out (layout.ini [LayoutSetSettings] LinkedZones, ExcludeZones[]): the zones
 * linked from a shared layout are the site's header, footer and the like, the same on every page. False when the
 * extension is not active, when the page has no layout or the layout no block: the content view is the page then.
 * design:layout_set/page_body.tpl draws the one or the other.
 *
 * Guide: doc/eng-us/guides/layout-sets.md, "Exponential Layouts pages"
 *
 * @package kernel
 */
class expLayoutSetPage
{
    /** The module and fetch function of Exponential Layouts that resolve a node's layout */
    const LAYOUTS_MODULE = 'explayouts';
    const LAYOUTS_FUNCTION = 'resolve_layout_for_node';

    /** @var bool|null whether the layouts module was found in this request, injected by tests */
    private static $available = null;

    /**
     * The settings for a layout set: layout.ini [LayoutSetSettings], a set's own group ([print], [opml] ...) may
     * set LinkedZones and ExcludeZones[] for itself.
     *
     * @param string $layoutSet the layout set ('' for the defaults)
     * @param eZINI|null $ini layout.ini
     * @return array( 'enabled' => bool, 'linked_zones' => 'exclude'|'include', 'exclude_zones' => string[],
     *                'template' => string, 'view_modes' => string[] )
     */
    public static function settings( $layoutSet = '', ?eZINI $ini = null )
    {
        $ini = $ini ?: eZINI::instance( 'layout.ini' );
        $read = function ( $name, $default ) use ( $ini, $layoutSet ) {
            if ( $layoutSet !== '' && $ini->hasVariable( $layoutSet, $name ) )
                return $ini->variable( $layoutSet, $name );
            if ( $ini->hasVariable( 'LayoutSetSettings', $name ) )
                return $ini->variable( 'LayoutSetSettings', $name );
            return $default;
        };
        $exclude = array();
        foreach ( (array)$read( 'ExcludeZones', array() ) as $identifier )
        {
            $identifier = trim( (string)$identifier );
            if ( $identifier !== '' )
                $exclude[] = $identifier;
        }
        $viewModes = array();
        foreach ( (array)$read( 'PageLayoutViewModes', array( 'full' ) ) as $viewMode )
        {
            $viewMode = trim( (string)$viewMode );
            if ( $viewMode !== '' )
                $viewModes[] = $viewMode;
        }
        $template = trim( (string)$read( 'PageLayoutTemplate', 'design:explayouts/layout.tpl' ) );
        return array(
            'enabled' => $read( 'PageLayouts', 'enabled' ) !== 'disabled',
            'linked_zones' => $read( 'LinkedZones', 'exclude' ) === 'include' ? 'include' : 'exclude',
            'exclude_zones' => $exclude,
            'template' => $template !== '' ? $template : 'design:explayouts/layout.tpl',
            'view_modes' => $viewModes ?: array( 'full' ),
        );
    }

    /**
     * Whether Exponential Layouts is there to ask: its module is found in the active extensions.
     *
     * @return bool
     */
    public static function layoutsAvailable()
    {
        if ( self::$available !== null )
            return self::$available;
        return class_exists( 'eZModule' ) && eZModule::exists( self::LAYOUTS_MODULE ) !== null;
    }

    /**
     * Tests: whether the layouts module is there (true, false), null looks again.
     *
     * @param bool|null $available
     */
    public static function setLayoutsAvailable( $available = null )
    {
        self::$available = $available === null ? null : (bool)$available;
    }

    /**
     * The zones of a prepared layout a layout set draws: without the zones linked from a shared layout (unless
     * $linkedZones is 'include') and without the zones whose identifier is in $excludeZones. False when no zone
     * with a block to draw is left.
     *
     * @param array|mixed $layout a layout prepared by Exponential Layouts (id, zones => array( identifier,
     *                            linked_layout_id, blocks => array( parent_id, definition_identifier ... ) ... ))
     * @param string $linkedZones 'exclude' or 'include'
     * @param string[] $excludeZones zone identifiers
     * @return array|false the layout with its zones filtered
     */
    public static function prepare( $layout, $linkedZones = 'exclude', array $excludeZones = array() )
    {
        if ( !is_array( $layout ) || !isset( $layout['zones'] ) || !is_array( $layout['zones'] ) )
            return false;
        $zones = array();
        foreach ( $layout['zones'] as $zone )
        {
            if ( !is_array( $zone ) )
                continue;
            $identifier = isset( $zone['identifier'] ) ? (string)$zone['identifier'] : '';
            if ( in_array( $identifier, $excludeZones, true ) )
                continue;
            if ( $linkedZones !== 'include' && !empty( $zone['linked_layout_id'] ) )
                continue;
            $zones[] = $zone;
        }
        $layout['zones'] = $zones;
        return self::renderableBlockCount( $layout ) > 0 ? $layout : false;
    }

    /**
     * How many blocks of a prepared layout are drawn: the top-level blocks (parent 0) with a block definition, as the
     * pagelayout of a design counts them before it draws a layout.
     *
     * @param array $layout
     * @return int
     */
    public static function renderableBlockCount( array $layout )
    {
        $count = 0;
        foreach ( isset( $layout['zones'] ) ? (array)$layout['zones'] : array() as $zone )
        {
            if ( !is_array( $zone ) || !isset( $zone['blocks'] ) || !is_array( $zone['blocks'] ) )
                continue;
            foreach ( $zone['blocks'] as $block )
            {
                if ( is_array( $block )
                     && (int)( $block['parent_id'] ?? 0 ) === 0
                     && (string)( $block['definition_identifier'] ?? '' ) !== '' )
                    $count++;
            }
        }
        return $count;
    }

    /**
     * The layout a layout set draws for a node, false for the content view. Never throws.
     *
     * @param int $nodeId
     * @param string $viewMode the view mode of the page ('full' for a page)
     * @param string $layoutSet the layout set (default: the one of the request)
     * @param bool $values false: the blocks without their values (no query of a block), enough to tell whether the
     *                     page is drawn from its layout and to key a cache-block
     * @return array|false
     */
    public static function layoutForNode( $nodeId, $viewMode = 'full', $layoutSet = null, $values = true )
    {
        $nodeId = (int)$nodeId;
        if ( $nodeId <= 0 )
            return false;
        if ( $layoutSet === null )
            $layoutSet = class_exists( 'expLayoutSet' ) ? expLayoutSet::current() : '';
        try
        {
            $settings = self::settings( (string)$layoutSet );
            if ( !$settings['enabled'] || !in_array( (string)$viewMode, $settings['view_modes'], true ) || !self::layoutsAvailable() )
                return false;
            $layout = eZFunctionHandler::execute( self::LAYOUTS_MODULE, self::LAYOUTS_FUNCTION, array( 'node_id' => $nodeId, 'values' => (bool)$values ) );
            return self::prepare( $layout, $settings['linked_zones'], $settings['exclude_zones'] );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
            return false;
        }
    }

    /**
     * Keeps the page of this request out of every cache: the template-block cache of the {cache-block} it is called
     * in and the caches in front of the site (Velocity, the front nginx, a CDN), and writes a warning.
     *
     * A layout set calls it when a page whose layout has blocks could not be drawn from its layout: the layout or a
     * block failed to load for a moment (a database or cluster file system that did not answer), so the page has no
     * body. Without it the empty page was kept as if it were the page, and every visitor got an empty sheet, an
     * empty outline or an outline with no items for the lifetime of each cache. The next request draws it again.
     *
     * @param int $nodeId the page's node, for the warning
     * @param string $layoutSet the layout set, for the warning
     * @return bool true when the response headers could still be changed
     */
    public static function keepPageOutOfCaches( $nodeId = 0, $layoutSet = '' )
    {
        if ( class_exists( 'expCacheUntil' ) )
            expCacheUntil::limit( 0, 'layout set ' . $layoutSet . ': page body not drawn' );
        eZDebug::writeWarning( 'The layout of node ' . (int)$nodeId . ' gave no page body for the layout set "' . $layoutSet
                               . '"; the page is not kept in any cache', __METHOD__ );
        if ( headers_sent() )
            return false;
        header( 'Cache-Control: private, no-store', true );
        header( 'Pragma: no-cache', true );
        return true;
    }

    /**
     * fetch( 'layout', 'page_not_kept', hash( 'node_id', <id>, 'layout_set', <name> ) ): keepPageOutOfCaches().
     *
     * @param int $nodeId
     * @param string|false $layoutSet
     * @return array( 'result' => bool )
     */
    public static function fetchPageNotKept( $nodeId = 0, $layoutSet = false )
    {
        return array( 'result' => self::keepPageOutOfCaches( $nodeId, $layoutSet === false || $layoutSet === null ? '' : (string)$layoutSet ) );
    }

    /**
     * fetch( 'layout', 'page_layout', hash( 'node_id', <id>, 'view_mode', 'full', 'layout_set', <name>, 'values', true() ) )
     *
     * @param int $nodeId
     * @param string|false $viewMode
     * @param string|false $layoutSet
     * @param bool $values
     * @return array( 'result' => array|false )
     */
    public static function fetchPageLayout( $nodeId, $viewMode = false, $layoutSet = false, $values = true )
    {
        $viewMode = ( $viewMode === false || $viewMode === null || $viewMode === '' ) ? 'full' : (string)$viewMode;
        $layoutSet = ( $layoutSet === false || $layoutSet === null || $layoutSet === '' ) ? null : (string)$layoutSet;
        return array( 'result' => self::layoutForNode( $nodeId, $viewMode, $layoutSet, $values !== false && $values !== 0 && $values !== '0' ) );
    }
}

?>
