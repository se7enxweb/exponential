<?php
/**
 * File containing the expSpeculationRules class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Hover preloading of a site's own links with the browser's Speculation Rules API: a page tells the browser, in a
 * <script type="speculationrules"> block, which of its links it may fetch (prefetch) or load and render (prerender)
 * ahead of the click; a prerender rule set names the same links for prefetch too, the fallback where the browser
 * does not prerender. With the eagerness "moderate" the browser does so when the pointer rests on a link for about
 * 200 ms, or when a finger touches it; the click then shows a page that is already there. Browsers without the API
 * ignore the block.
 *
 * The rules are written for site.ini [SpeculationSettings]:
 *
 *   $settings = expSpeculationRules::settingsFromIni( eZINI::instance() );
 *   $rules    = expSpeculationRules::rules( $settings );      // the rule set as an array, [] when there is none
 *   $html     = expSpeculationRules::html();                  // the <script> block for this request, '' when none
 *
 * Only same-origin links are ever named (href_matches "/*" relative to the page), never a link the settings exclude:
 * paths (ExcludePaths[], each also behind any prefix such as a URI siteaccess), and links that match a CSS selector
 * (ExcludeSelectors[]: rel=nofollow, data-no-prefetch, download, links with a query string, links in a form ...).
 * The block is written only for anonymous visitors, only on GET requests, never in a siteaccess that is excluded or
 * requires a login (the admin, the editors' siteaccesses).
 *
 * A request the browser makes ahead of a click carries Sec-Purpose: prefetch (prerender: "prefetch;prerender");
 * isSpeculative() tells such a request apart, so counters can leave it out.
 *
 * Template use: {speculation_rules()} (expSpeculationRulesOperator), or {include uri='design:page_head_speculation_rules.tpl'}
 * in the <head> of a pagelayout; the standard pagelayout has it.
 *
 * Reference: doc/eng-us/features/6.0/speculation-rules.md.
 *
 * @since 6.0.15
 * @package kernel
 */
class expSpeculationRules
{
    /** The actions a rule set may name. */
    const MODES = array( 'prefetch', 'prerender' );

    /** The eagerness values of the API. */
    const EAGERNESS = array( 'conservative', 'moderate', 'eager', 'immediate' );

    /** What the settings are when site.ini says nothing. */
    const DEFAULTS = array(
        'enabled' => false,
        'mode' => 'prefetch',
        'eagerness' => 'moderate',
        'anonymous_only' => true,
        'exclude_paths' => array(),
        'exclude_selectors' => array(),
        'exclude_siteaccesses' => array(),
    );

    /**
     * The settings of site.ini [SpeculationSettings].
     *
     * @param eZINI $ini
     * @return array enabled (bool), mode, eagerness, anonymous_only (bool), exclude_paths, exclude_selectors,
     *               exclude_siteaccesses (string[])
     */
    public static function settingsFromIni( eZINI $ini )
    {
        $group = 'SpeculationSettings';
        $read = function ( $name, $default ) use ( $ini, $group )
        {
            return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
        };
        return self::normalize( array(
            'enabled' => $read( 'Enabled', 'false' ),
            'mode' => $read( 'Mode', 'prefetch' ),
            'eagerness' => $read( 'Eagerness', 'moderate' ),
            'anonymous_only' => $read( 'AnonymousOnly', 'true' ),
            'exclude_paths' => $read( 'ExcludePaths', array() ),
            'exclude_selectors' => $read( 'ExcludeSelectors', array() ),
            'exclude_siteaccesses' => $read( 'ExcludeSiteAccesses', array() ),
        ) );
    }

    /**
     * Settings with every key, in their types: unknown modes and eagerness values fall back to the defaults (prefetch,
     * moderate), lists lose empty and repeated entries.
     *
     * @param array $settings
     * @return array
     */
    public static function normalize( array $settings )
    {
        $s = $settings + self::DEFAULTS;
        $s['enabled'] = self::flag( $s['enabled'] );
        $s['anonymous_only'] = self::flag( $s['anonymous_only'] );
        $s['mode'] = strtolower( trim( (string)$s['mode'] ) );
        if ( !in_array( $s['mode'], self::MODES, true ) )
            $s['mode'] = self::DEFAULTS['mode'];
        $s['eagerness'] = strtolower( trim( (string)$s['eagerness'] ) );
        if ( !in_array( $s['eagerness'], self::EAGERNESS, true ) )
            $s['eagerness'] = self::DEFAULTS['eagerness'];
        foreach ( array( 'exclude_paths', 'exclude_selectors', 'exclude_siteaccesses' ) as $key )
            $s[$key] = self::listOf( $s[$key] );
        return $s;
    }

    /**
     * The path patterns a rule set excludes: each pattern of ExcludePaths[] as written and, for a pattern that starts
     * with "/" but not with "/*", the same behind any prefix ("/user/*" also as "/* /user/*" without the space), so
     * a URI siteaccess or a folder in front does not let a link through. Patterns that do not start with "/" are
     * left out (a pattern relative to the page would mean something else on every page).
     *
     * @param string[] $paths
     * @return string[]
     */
    public static function pathPatterns( array $paths )
    {
        $patterns = array();
        foreach ( $paths as $path )
        {
            $path = trim( (string)$path );
            if ( $path === '' || $path[0] !== '/' )
                continue;
            $patterns[] = $path;
            if ( strncmp( $path, '/*', 2 ) !== 0 )
                $patterns[] = '/*' . $path;
        }
        return array_values( array_unique( $patterns ) );
    }

    /**
     * The rule set for the settings, as the array that becomes the JSON of the <script type="speculationrules">
     * block; an empty array when the settings are off.
     *
     *   { "prefetch": [ { "source": "document",
     *                     "where": { "and": [ { "href_matches": "/*" },
     *                                         { "not": { "href_matches": [ "/user/*", "/* /user/*", ... ] } },
     *                                         { "not": { "selector_matches": [ "[rel~=nofollow]", ... ] } } ] },
     *                     "eagerness": "moderate" } ] }
     *
     * @param array $settings settingsFromIni() or normalize()
     * @return array
     */
    public static function rules( array $settings )
    {
        $s = self::normalize( $settings );
        if ( !$s['enabled'] )
            return array();
        $conditions = array( array( 'href_matches' => '/*' ) );
        $paths = self::pathPatterns( $s['exclude_paths'] );
        if ( $paths !== array() )
            $conditions[] = array( 'not' => array( 'href_matches' => $paths ) );
        if ( $s['exclude_selectors'] !== array() )
            $conditions[] = array( 'not' => array( 'selector_matches' => $s['exclude_selectors'] ) );
        $rule = array(
            array(
                'source' => 'document',
                'where' => array( 'and' => $conditions ),
                'eagerness' => $s['eagerness'],
            ),
        );
        // prerender also names the same links for prefetch: where the browser does not prerender (its limit of
        // pages reached, prerendering switched off, developer tools open) it still has the page's HTML ahead.
        return $s['mode'] === 'prerender' ? array( 'prerender' => $rule, 'prefetch' => $rule ) : array( 'prefetch' => $rule );
    }

    /**
     * The rule set as JSON, safe inside a <script> element ("<", ">" and "&" escaped); '' when there is none.
     *
     * @param array $settings
     * @return string
     */
    public static function json( array $settings )
    {
        $rules = self::rules( $settings );
        if ( $rules === array() )
            return '';
        return (string)json_encode( $rules, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP );
    }

    /**
     * The <script type="speculationrules"> block for the settings; '' when there is none.
     *
     * @param array $settings
     * @return string
     */
    public static function scriptTag( array $settings )
    {
        $json = self::json( $settings );
        return $json === '' ? '' : '<script type="speculationrules">' . $json . '</script>';
    }

    /**
     * Whether a page for this visitor gets the rules.
     *
     * @param array $settings
     * @param array $context anonymous (bool), siteaccess (string), requires_login (bool: the siteaccess has
     *                       [SiteAccessSettings] RequireUserLogin=true), method (string, the request's)
     * @return bool
     */
    public static function applies( array $settings, array $context )
    {
        $s = self::normalize( $settings );
        $context += array( 'anonymous' => false, 'siteaccess' => '', 'requires_login' => false, 'method' => 'GET' );
        if ( !$s['enabled'] )
            return false;
        if ( $s['anonymous_only'] && !$context['anonymous'] )
            return false;
        if ( $context['requires_login'] )
            return false;
        if ( strtoupper( (string)$context['method'] ) !== 'GET' )
            return false;
        if ( $context['siteaccess'] !== '' && in_array( (string)$context['siteaccess'], $s['exclude_siteaccesses'], true ) )
            return false;
        return true;
    }

    /**
     * The block for the current request: settings of the current siteaccess, the current user, the request method.
     *
     * @return string
     */
    public static function html()
    {
        $ini = eZINI::instance();
        $settings = self::settingsFromIni( $ini );
        if ( !$settings['enabled'] )
            return '';
        $access = eZSiteAccess::current();
        $context = array(
            'anonymous' => !eZUser::isCurrentUserRegistered(),
            'siteaccess' => is_array( $access ) && isset( $access['name'] ) ? (string)$access['name'] : '',
            'requires_login' => $ini->hasVariable( 'SiteAccessSettings', 'RequireUserLogin' )
                && $ini->variable( 'SiteAccessSettings', 'RequireUserLogin' ) === 'true',
            'method' => isset( $_SERVER['REQUEST_METHOD'] ) ? (string)$_SERVER['REQUEST_METHOD'] : 'GET',
        );
        return self::applies( $settings, $context ) ? self::scriptTag( $settings ) : '';
    }

    /**
     * Whether a request is one the browser made ahead of a click (speculation rules, <link rel=prefetch>, an older
     * browser's prefetch): its Sec-Purpose (or Purpose, X-Moz, X-Purpose) header names "prefetch" or "preview".
     *
     * @param array|null $server $_SERVER, or the server variables of another request
     * @return bool
     */
    public static function isSpeculative( $server = null )
    {
        $server = is_array( $server ) ? $server : $_SERVER;
        foreach ( array( 'HTTP_SEC_PURPOSE', 'HTTP_PURPOSE', 'HTTP_X_PURPOSE', 'HTTP_X_MOZ' ) as $name )
        {
            if ( isset( $server[$name] ) && is_string( $server[$name] )
                 && preg_match( '/(?:^|[\s,;])(?:prefetch|preview)(?:$|[\s,;])/i', $server[$name] ) === 1 )
                return true;
        }
        return false;
    }

    /**
     * @param mixed $value
     * @return bool
     */
    private static function flag( $value )
    {
        if ( is_bool( $value ) )
            return $value;
        return in_array( strtolower( trim( (string)$value ) ), array( 'true', 'enabled', '1', 'yes', 'on' ), true );
    }

    /**
     * @param mixed $value
     * @return string[]
     */
    private static function listOf( $value )
    {
        $list = array();
        foreach ( is_array( $value ) ? $value : ( $value === null || $value === '' ? array() : array( $value ) ) as $entry )
        {
            if ( !is_scalar( $entry ) )
                continue;
            $entry = trim( (string)$entry );
            if ( $entry !== '' && !in_array( $entry, $list, true ) )
                $list[] = $entry;
        }
        return $list;
    }
}
