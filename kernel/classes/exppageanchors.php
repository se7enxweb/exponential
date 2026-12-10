<?php
/**
 * Direct links to the headings, sections and cards of a page: every heading gets an id (a slug of its text) and a
 * small "#" link after it, a section or card gets an id its first heading links to, and a page with enough sections
 * gets an "On this page" list. Ids a template already wrote are never changed, and new ids never take one of them.
 *
 * Two ways in:
 *   - the page filter: site.ini [PageAnchorSettings] PageAnchors=enabled attaches filter() to response/preoutput, so
 *     the whole page a siteaccess sends (templates and rich text alike) is handled at render time;
 *   - the template operators anchors and anchor_id (expPageAnchorsOperator), for a fragment or a single id.
 *
 * process() is the engine. It works on the HTML as text, with a small tag scanner: the page is never parsed into a
 * document and written out again, so every byte the filter does not add stays as the templates wrote it. Raw text
 * (script, style, textarea, template, pre, code, svg, math, comments) is never touched.
 *
 * Documentation: doc/eng-us/features/6.0/page-anchors.md (German: doc/ger-de/funktionen/6.0/page-anchors.md).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */

class expPageAnchors
{
    /** Marker a template writes where the "On this page" list goes */
    const TOC_MARKER = '<!--exp-anchors:toc-->';

    /** Marker a template writes to keep the "On this page" list off a page */
    const NO_TOC_MARKER = '<!--exp-anchors:no-toc-->';

    /** Marker a template writes to keep the whole page as it is */
    const OFF_MARKER = '<!--exp-anchors:off-->';

    /** Elements whose content is raw text, or which hold no headings of the page */
    const RAW_ELEMENTS = 'script|style|textarea|template|pre|code|svg|math|noscript|iframe|xmp';

    /** Elements that never have an end tag */
    const VOID_ELEMENTS = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );

    /** @var array<string,bool> ids handed out in this request (by the operators), so two fragments never share one */
    private static $issued = array();

    /** @var int|null the listener id of filter() on response/preoutput */
    private static $listenerId = null;

    /**
     * The options process() works with when a caller gives none.
     *
     * @return array
     */
    public static function defaultOptions()
    {
        return array(
            'levels' => array( 1, 2, 3, 4 ),
            'containers' => array( 'section', 'article', '.card' ),
            'container_prefix' => array(),
            'exclude' => array( 'nav', '.exp-toc', '.no-anchors', '[data-anchors=off]' ),
            'existing_link_classes' => array( 'exp-anchor', 'home-anchor' ),
            'content' => 'main',
            'toc' => false,
            'toc_levels' => array( 2, 3 ),
            'toc_minimum' => 4,
            'link_text' => '#',
            'link_label' => 'Link to this section',
            'toc_title' => 'On this page',
            'toc_toggle' => 'Show or hide the list of sections',
            'reserved' => array(),
            'fragment' => false,
        );
    }

    /**
     * Attaches filter() to response/preoutput when the siteaccess switched the feature on. Called by
     * ezpEvent::registerEventListeners() once per request; a persistent worker (Velocity) replaces the listener of
     * the request before.
     *
     * @param ezpEvent $events
     */
    public static function attach( ezpEvent $events )
    {
        self::$issued = array();
        if ( self::$listenerId !== null )
        {
            $events->detach( 'response/preoutput', self::$listenerId );
            self::$listenerId = null;
        }
        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'PageAnchorSettings', 'PageAnchors' ) || $ini->variable( 'PageAnchorSettings', 'PageAnchors' ) !== 'enabled' )
            return;
        self::$listenerId = $events->attach( 'response/preoutput', array( __CLASS__, 'filter' ) );
    }

    /**
     * response/preoutput: the page with its anchors. Anything that is not an HTML page (a feed, JSON, an OPML
     * outline) is passed on unchanged, and so is a page that fails for any reason.
     *
     * @param string $html
     * @return string
     */
    public static function filter( $html )
    {
        // a filter before this one may hand on an object that stands for the page (a tidy document, which converts to
        // a string without a __toString() method)
        if ( is_object( $html ) )
        {
            try
            {
                $html = (string)$html;
            }
            catch ( Throwable $e )
            {
                return $html;
            }
        }
        if ( !is_string( $html ) || !self::isHtmlPage( $html ) )
            return $html;
        try
        {
            $options = self::optionsFromIni( eZINI::instance() );
            if ( self::isExcludedLayout( class_exists( 'eZSys' ) ? (string)eZSys::requestURI() : '', $options['exclude_layouts'] ) )
                return $html;
            $result = self::process( $html, $options );
            if ( $options['inject_assets'] )
                $result = self::injectAssets( $result, $options );
            return $result;
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'Page anchors left the page unchanged: ' . $e->getMessage(), __METHOD__ );
            return $html;
        }
    }

    /**
     * Whether the text is a whole HTML page sent as HTML.
     *
     * @param string $html
     * @return bool
     */
    public static function isHtmlPage( $html )
    {
        if ( stripos( $html, '<body' ) === false || strpos( $html, self::OFF_MARKER ) !== false )
            return false;
        if ( strncmp( ltrim( $html ), '<?xml', 5 ) === 0 )
            return false;
        foreach ( headers_list() as $header )
        {
            if ( stripos( $header, 'content-type:' ) === 0 && stripos( $header, 'html' ) === false )
                return false;
        }
        return true;
    }

    /**
     * Whether the request asks for one of the layouts the anchors stay out of (/layout/set/print/...).
     *
     * @param string $uri
     * @param string[] $layouts
     * @return bool
     */
    public static function isExcludedLayout( $uri, array $layouts )
    {
        return $layouts && preg_match( '#(?:^|/)layout/set/([^/?\#]+)#', $uri, $m ) && in_array( strtolower( $m[1] ), array_map( 'strtolower', $layouts ), true );
    }

    /**
     * The options of the current siteaccess, from site.ini [PageAnchorSettings].
     *
     * @param eZINI $ini
     * @return array
     */
    public static function optionsFromIni( eZINI $ini )
    {
        $options = self::defaultOptions();
        $group = 'PageAnchorSettings';
        $read = function ( $name, $default ) use ( $ini, $group ) {
            return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
        };
        $list = function ( $value ) {
            $out = array();
            foreach ( is_array( $value ) ? $value : array( $value ) as $item )
            {
                foreach ( explode( ';', (string)$item ) as $part )
                {
                    $part = trim( $part );
                    if ( $part !== '' )
                        $out[] = $part;
                }
            }
            return $out;
        };
        $levels = function ( $value, $default ) use ( $list ) {
            $out = array();
            foreach ( $list( $value ) as $item )
            {
                if ( preg_match( '/^([1-6])\s*\.\.\s*([1-6])$/', $item, $m ) )
                    $out = array_merge( $out, range( (int)$m[1], (int)$m[2] ) );
                else if ( ctype_digit( $item ) && (int)$item >= 1 && (int)$item <= 6 )
                    $out[] = (int)$item;
            }
            return $out ? array_values( array_unique( $out ) ) : $default;
        };

        $options['levels'] = $levels( $read( 'HeadingLevels', array() ), $options['levels'] );
        $options['containers'] = $list( $read( 'ContainerSelectors', $options['containers'] ) );
        $prefixes = $read( 'ContainerIdPrefix', array() );
        $options['container_prefix'] = is_array( $prefixes ) ? array_filter( $prefixes, 'is_string' ) : array();
        $options['exclude'] = $list( $read( 'ExcludeSelectors', $options['exclude'] ) );
        $options['existing_link_classes'] = $list( $read( 'ExistingLinkClasses', $options['existing_link_classes'] ) );
        $options['content'] = trim( (string)$read( 'ContentSelector', $options['content'] ) );
        $options['toc'] = $read( 'Toc', 'disabled' ) === 'enabled';
        $options['toc_levels'] = $levels( $read( 'TocLevels', array() ), $options['toc_levels'] );
        $options['toc_minimum'] = max( 1, (int)$read( 'TocMinimum', $options['toc_minimum'] ) );
        $options['link_text'] = (string)$read( 'LinkText', $options['link_text'] );
        $options['link_label'] = ezpI18n::tr( 'kernel/pageanchors', (string)$read( 'LinkLabel', $options['link_label'] ) );
        $options['toc_title'] = ezpI18n::tr( 'kernel/pageanchors', (string)$read( 'TocTitle', $options['toc_title'] ) );
        $options['toc_toggle'] = ezpI18n::tr( 'kernel/pageanchors', $options['toc_toggle'] );
        $options['exclude_layouts'] = $list( $read( 'ExcludeLayouts', array( 'print', 'outline' ) ) );
        $options['inject_assets'] = $read( 'InjectAssets', 'enabled' ) === 'enabled';
        $options['offset_selectors'] = $list( $read( 'OffsetSelectors', array() ) );
        $options['offset_fallback'] = trim( (string)$read( 'OffsetFallback', '' ) );
        $options['offset_gap'] = trim( (string)$read( 'OffsetGap', '8' ) );
        $options['stylesheet'] = (string)$read( 'Stylesheet', '/design/standard/stylesheets/exp_anchors.css' );
        $options['script'] = (string)$read( 'Script', '/design/standard/javascript/exp_anchors.js' );
        $options['www_dir'] = class_exists( 'eZSys' ) ? (string)eZSys::wwwDir() : '';
        return $options;
    }

    /**
     * The stylesheet and the script of the feature, put before </head> once.
     *
     * @param string $html
     * @param array $options stylesheet, script (paths from the web root, or full URLs), www_dir
     * @return string
     */
    public static function injectAssets( $html, array $options )
    {
        $tags = '';
        $url = function ( $path ) use ( $options ) {
            if ( $path === '' || preg_match( '#^(https?:)?//#i', $path ) )
                return $path;
            return rtrim( isset( $options['www_dir'] ) ? $options['www_dir'] : '', '/' ) . '/' . ltrim( $path, '/' );
        };
        $css = isset( $options['stylesheet'] ) ? $url( $options['stylesheet'] ) : '';
        $js = isset( $options['script'] ) ? $url( $options['script'] ) : '';
        if ( $css !== '' && strpos( $html, $css ) === false )
            $tags .= '<link rel="stylesheet" href="' . self::escape( $css ) . '">';
        if ( $js !== '' && strpos( $html, $js ) === false )
        {
            // what covers the top of the window, for the script to measure (site.ini OffsetSelectors, OffsetFallback, OffsetGap)
            $data = '';
            if ( !empty( $options['offset_selectors'] ) )
                $data .= ' data-offset-selectors="' . self::escape( implode( ',', $options['offset_selectors'] ) ) . '"';
            if ( isset( $options['offset_fallback'] ) && preg_match( '/^\d+(\.\d+)?(px|rem|em)$/', $options['offset_fallback'] ) )
                $data .= ' data-offset-fallback="' . self::escape( $options['offset_fallback'] ) . '"';
            if ( isset( $options['offset_gap'] ) && preg_match( '/^\d+$/', $options['offset_gap'] ) )
                $data .= ' data-offset-gap="' . self::escape( $options['offset_gap'] ) . '"';
            $tags .= '<script src="' . self::escape( $js ) . '"' . $data . '></script>';
        }
        if ( $tags === '' )
            return $html;
        $pos = stripos( $html, '</head>' );
        return $pos === false ? $html : substr( $html, 0, $pos ) . $tags . substr( $html, $pos );
    }

    /**
     * Adds the anchors to a page or a fragment.
     *
     * @param string $html
     * @param array $options see defaultOptions(); 'fragment' => true handles a piece of a page (no list of sections
     *              unless the marker is in it), 'reserved' => ids to keep clear of
     * @return string
     */
    public static function process( $html, array $options = array() )
    {
        $o = array_merge( self::defaultOptions(), $options );
        if ( !is_string( $html ) || $html === '' || strpos( $html, self::OFF_MARKER ) !== false )
            return $html;

        $levels = array_flip( array_map( 'intval', $o['levels'] ) );
        $tocLevels = array_flip( array_map( 'intval', $o['toc_levels'] ) );
        $containers = self::parseSelectors( $o['containers'] );
        $excludes = self::parseSelectors( $o['exclude'] );
        $content = $o['content'] !== '' ? self::parseSelectors( array( $o['content'] ) ) : array();
        $existingClasses = array_map( 'strtolower', $o['existing_link_classes'] );
        $prefixes = array();
        foreach ( $o['container_prefix'] as $selector => $prefix )
        {
            $parsed = self::parseSelectors( array( $selector ) );
            if ( $parsed )
                $prefixes[] = array( $parsed[0], self::slug( $prefix, '' ) );
        }

        // Every id of the text, anywhere, is taken: new ids never repeat one
        $used = array();
        foreach ( $o['reserved'] as $id )
            $used[(string)$id] = true;
        if ( preg_match_all( '/\sid\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $html, $m ) )
        {
            foreach ( array_keys( $m[0] ) as $i )
                $used[html_entity_decode( $m[1][$i] . $m[2][$i] . $m[3][$i], ENT_QUOTES | ENT_HTML5, 'UTF-8' )] = true;
        }

        $pattern = '#<!--.*?-->|<(' . self::RAW_ELEMENTS . ')\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>.*?</\1\s*>'
                 . '|<(/?)([a-zA-Z][a-zA-Z0-9:-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>#si';
        if ( !preg_match_all( $pattern, $html, $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) )
            return $html;

        $edits = array();
        $toc = array();
        $excluded = array();   // open excluded elements: [tag, depth]
        $stack = array();      // open containers: [tag, depth, offset, id, claimed, prefix]
        $inContent = $content ? 0 : -1;  // -1: no content element, the whole text counts
        $contentTag = null;
        $contentDepth = 0;
        $contentStart = null;   // set once the content element opens (the list needs one, or the marker)
        $tocAt = null;
        $interactive = 0;      // open <a> and <button>
        $count = count( $tokens );

        for ( $t = 0; $t < $count; $t++ )
        {
            $token = $tokens[$t];
            if ( !isset( $token[3] ) || $token[3][0] === '' )
                continue;  // a comment or a raw-text element
            $offset = $token[0][1];
            $whole = $token[0][0];
            $closing = $token[2][0] === '/';
            $tag = strtolower( $token[3][0] );
            $attrText = isset( $token[4] ) ? $token[4][0] : '';
            $selfClosing = !$closing && ( in_array( $tag, self::VOID_ELEMENTS, true ) || substr( rtrim( $attrText ), -1 ) === '/' );

            if ( $closing )
            {
                foreach ( $excluded as $k => $entry )
                {
                    if ( $entry[0] === $tag && --$excluded[$k][1] === 0 )
                        unset( $excluded[$k] );
                }
                foreach ( $stack as $k => $entry )
                {
                    if ( $entry[0] === $tag && --$stack[$k][1] === 0 )
                        unset( $stack[$k] );
                }
                $stack = array_values( $stack );
                if ( $contentTag === $tag && $inContent === 1 && --$contentDepth === 0 )
                    $inContent = 2;
                if ( ( $tag === 'a' || $tag === 'button' ) && $interactive > 0 )
                    $interactive--;
                continue;
            }
            if ( $selfClosing )
                continue;

            $attrs = self::parseAttributes( $attrText );
            foreach ( $excluded as $k => $entry )
            {
                if ( $entry[0] === $tag )
                    $excluded[$k][1]++;
            }
            foreach ( $stack as $k => $entry )
            {
                if ( $entry[0] === $tag )
                    $stack[$k][1]++;
            }
            if ( $contentTag === $tag && $inContent === 1 )
                $contentDepth++;

            if ( self::matchesAny( $tag, $attrs, $excludes ) )
            {
                $excluded[] = array( $tag, 1 );
                continue;
            }
            if ( $tag === 'a' || $tag === 'button' )
            {
                $interactive++;
                continue;
            }
            if ( $inContent === 0 && self::matchesAny( $tag, $attrs, $content ) )
            {
                $inContent = 1;
                $contentTag = $tag;
                $contentDepth = 1;
                $contentStart = $offset + strlen( $whole );
            }
            if ( !$excluded && self::matchesAny( $tag, $attrs, $containers ) )
            {
                $prefix = '';
                foreach ( $prefixes as $entry )
                {
                    if ( self::matches( $tag, $attrs, $entry[0] ) )
                    {
                        $prefix = $entry[1] === '' ? '' : $entry[1] . '-';
                        break;
                    }
                }
                $stack[] = array( $tag, 1, $offset, isset( $attrs['id'] ) && $attrs['id'] !== '' ? $attrs['id'] : null, false, $prefix );
                continue;
            }

            if ( !preg_match( '/^h([1-6])$/', $tag, $hm ) )
                continue;
            $level = (int)$hm[1];
            if ( !preg_match( '#</h' . $level . '\s*>#i', $html, $close, PREG_OFFSET_CAPTURE, $offset + strlen( $whole ) ) )
                continue;
            $closeOffset = $close[0][1];
            $innerStart = $offset + strlen( $whole );
            $inner = substr( $html, $innerStart, $closeOffset - $innerStart );
            // the tokens inside the heading are passed over (a heading holds no section)
            while ( $t + 1 < $count && $tokens[$t + 1][0][1] < $closeOffset + strlen( $close[0][0] ) )
                $t++;

            if ( $excluded || !isset( $levels[$level] ) )
                continue;
            $classes = isset( $attrs['class'] ) ? preg_split( '/\s+/', strtolower( $attrs['class'] ) ) : array();
            if ( in_array( 'no-anchor', $classes, true ) || ( isset( $attrs['data-anchor'] ) && $attrs['data-anchor'] === 'off' ) )
                continue;
            $text = self::text( $inner, $existingClasses );
            if ( $text === '' )
                continue;

            // The first heading of an open section or card speaks for it
            $top = count( $stack ) - 1;
            $container = $top >= 0 && !$stack[$top][4] ? $top : null;
            $existingLink = self::existingLinkTarget( $inner, $existingClasses );
            if ( $container !== null )
            {
                $stack[$container][4] = true;
                if ( $stack[$container][3] === null && $existingLink === null )
                {
                    $id = self::unique( $stack[$container][5] . self::slug( $text ), $used );
                    $edits[] = array( $stack[$container][2] + 1 + strlen( $stack[$container][0] ), ' id="' . self::escape( $id ) . '"' );
                    $stack[$container][3] = $id;
                }
                $target = $existingLink !== null ? $existingLink : $stack[$container][3];
            }
            else if ( $existingLink !== null )
                $target = $existingLink;
            else if ( isset( $attrs['id'] ) && $attrs['id'] !== '' )
                $target = $attrs['id'];
            else
            {
                $target = self::unique( self::slug( $text ), $used );
                $edits[] = array( $offset + 1 + strlen( $tag ), ' id="' . self::escape( $target ) . '"' );
            }

            if ( $existingLink === null && $interactive === 0 )
            {
                $edits[] = array( $closeOffset, ' <a class="exp-anchor" href="#' . self::escape( $target )
                    . '" aria-label="' . self::escape( $o['link_label'] ) . '">' . self::escape( $o['link_text'] ) . '</a>' );
            }
            if ( isset( $tocLevels[$level] ) && $inContent !== 0 && $inContent !== 2 )
            {
                // the list goes before the first section it lists (before its card or section, if it opens one)
                if ( !$toc )
                    $tocAt = $container !== null ? $stack[$container][2] : $offset;
                $toc[] = array( $level, $target, $text );
            }
        }

        // The list of sections
        $tocHtml = '';
        $hasMarker = strpos( $html, self::TOC_MARKER ) !== false;
        if ( $o['toc'] && count( $toc ) >= (int)$o['toc_minimum'] && strpos( $html, self::NO_TOC_MARKER ) === false
            && stripos( $html, 'class="exp-toc' ) === false && ( $hasMarker || $o['fragment'] || $contentStart !== null ) )
        {
            $tocHtml = self::tocHtml( $toc, $o );
            if ( !$hasMarker )
                $edits[] = array( $o['fragment'] ? 0 : $tocAt, $tocHtml );
        }

        usort( $edits, function ( $a, $b ) { return $b[0] - $a[0]; } );
        foreach ( $edits as $edit )
            $html = substr( $html, 0, $edit[0] ) . $edit[1] . substr( $html, $edit[0] );
        if ( $tocHtml !== '' && $hasMarker )
        {
            $pos = strpos( $html, self::TOC_MARKER );
            $html = substr( $html, 0, $pos ) . $tocHtml . substr( $html, $pos + strlen( self::TOC_MARKER ) );
        }
        return $html;
    }

    /**
     * The "On this page" list: a nav with a toggle (shown on phones by the stylesheet) and the nested list.
     *
     * @param array $entries [level, id, text]
     * @param array $o
     * @return string
     */
    public static function tocHtml( array $entries, array $o )
    {
        $top = min( array_map( function ( $e ) { return $e[0]; }, $entries ) );
        $html = '<nav class="exp-toc" aria-label="' . self::escape( $o['toc_title'] ) . '">'
              . '<p class="exp-toc-title"><button type="button" class="exp-toc-toggle" aria-expanded="true" aria-controls="exp-toc-list" title="'
              . self::escape( $o['toc_toggle'] ) . '">' . self::escape( $o['toc_title'] ) . '</button>'
              . '<span class="exp-toc-heading">' . self::escape( $o['toc_title'] ) . '</span></p>'
              . '<ol class="exp-toc-list" id="exp-toc-list">';
        $depth = 0;
        $open = false;
        foreach ( $entries as $entry )
        {
            $want = $entry[0] > $top ? 1 : 0;
            if ( $want > $depth )
            {
                // a sub-heading before any top heading still nests under an item
                if ( !$open )
                    $html .= '<li class="exp-toc-item">';
                $html .= '<ol>';
                $depth = 1;
                $open = false;
            }
            else if ( $want < $depth )
            {
                $html .= ( $open ? '</li>' : '' ) . '</ol></li>';
                $depth = 0;
                $open = false;
            }
            else if ( $open )
                $html .= '</li>';
            $html .= '<li class="exp-toc-item exp-toc-level-' . (int)$entry[0] . '"><a href="#' . self::escape( $entry[1] ) . '">'
                   . self::escape( $entry[2] ) . '</a>';
            $open = true;
        }
        $html .= ( $open ? '</li>' : '' ) . ( $depth ? '</ol></li>' : '' ) . '</ol></nav>';
        return $html;
    }

    /**
     * An id from any text: lower case ASCII letters, digits and dashes, at most 64 characters.
     *
     * @param string $text
     * @param string $fallback for a text without a single letter or digit
     * @return string
     */
    public static function slug( $text, $fallback = 'section' )
    {
        $text = html_entity_decode( strip_tags( (string)$text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = strtr( $text, array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss', '&' => ' and ' ) );
        if ( function_exists( 'transliterator_transliterate' ) )
        {
            $ascii = transliterator_transliterate( 'Any-Latin; Latin-ASCII', $text );
            if ( is_string( $ascii ) )
                $text = $ascii;
        }
        else if ( function_exists( 'iconv' ) )
        {
            $ascii = @iconv( 'UTF-8', 'ASCII//TRANSLIT//IGNORE', $text );
            if ( is_string( $ascii ) )
                $text = $ascii;
        }
        $slug = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $text ) ), '-' );
        if ( strlen( $slug ) > 64 )
        {
            $cut = substr( $slug, 0, 64 );
            $dash = strrpos( $cut, '-' );
            $slug = rtrim( $dash !== false && $dash > 32 ? substr( $cut, 0, $dash ) : $cut, '-' );
        }
        return $slug === '' ? $fallback : $slug;
    }

    /**
     * An id that is not taken yet in this request (for the operators): the slug, else the slug with -2, -3 ...
     *
     * @param string $text
     * @param string $prefix
     * @return string
     */
    public static function issue( $text, $prefix = '' )
    {
        $prefix = $prefix === '' ? '' : self::slug( $prefix, '' ) . '-';
        return self::unique( ( $prefix === '-' ? '' : $prefix ) . self::slug( $text ), self::$issued );
    }

    /**
     * The ids handed out in this request.
     *
     * @return string[]
     */
    public static function issuedIds()
    {
        return array_keys( self::$issued );
    }

    /**
     * Forgets the ids handed out (a new request under a persistent worker; tests).
     */
    public static function reset()
    {
        self::$issued = array();
    }

    /**
     * Records ids as taken (the operator anchors does it for the ids of its fragment).
     *
     * @param string[] $ids
     */
    public static function reserve( array $ids )
    {
        foreach ( $ids as $id )
            self::$issued[(string)$id] = true;
    }

    /**
     * @param string $base
     * @param array $used taken ids as keys; the new one is added
     * @return string
     */
    private static function unique( $base, array &$used )
    {
        $id = $base;
        for ( $n = 2; isset( $used[$id] ); $n++ )
            $id = $base . '-' . $n;
        $used[$id] = true;
        return $id;
    }

    /**
     * The visible text of a heading, without a link to itself.
     */
    private static function text( $inner, array $existingClasses )
    {
        foreach ( $existingClasses as $class )
            $inner = preg_replace( '#<a\b[^>]*\bclass\s*=\s*["\'][^"\']*\b' . preg_quote( $class, '#' ) . '\b[^"\']*["\'][^>]*>.*?</a>#si', '', $inner );
        $inner = preg_replace( '#<(' . self::RAW_ELEMENTS . ')\b[^>]*>.*?</\1\s*>#si', ' ', $inner );
        $inner = preg_replace( '#<(?!code\b)[^>]+>#', ' ', $inner );
        $text = html_entity_decode( strip_tags( $inner ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        return trim( preg_replace( '/\s+/u', ' ', $text ) );
    }

    /**
     * The id an existing "#" link in the heading points to, or null.
     */
    private static function existingLinkTarget( $inner, array $existingClasses )
    {
        foreach ( $existingClasses as $class )
        {
            if ( preg_match( '#<a\b[^>]*\bclass\s*=\s*["\'][^"\']*\b' . preg_quote( $class, '#' ) . '\b[^"\']*["\'][^>]*>#si', $inner, $m )
                && preg_match( '#\bhref\s*=\s*["\']\#([^"\']+)["\']#i', $m[0], $h ) )
                return html_entity_decode( $h[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        }
        return null;
    }

    /**
     * The attributes of a start tag, names in lower case, values decoded.
     *
     * @param string $text
     * @return array<string,string>
     */
    public static function parseAttributes( $text )
    {
        $attrs = array();
        if ( preg_match_all( '/([^\s=\/"\'>]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+)))?/', $text, $m, PREG_SET_ORDER ) )
        {
            foreach ( $m as $a )
            {
                $name = strtolower( $a[1] );
                if ( !isset( $attrs[$name] ) )
                    $attrs[$name] = html_entity_decode( ( isset( $a[2] ) ? $a[2] : '' ) . ( isset( $a[3] ) ? $a[3] : '' ) . ( isset( $a[4] ) ? $a[4] : '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            }
        }
        return $attrs;
    }

    /**
     * Simple selectors: tag, .class, #id, [attr], [attr=value] and combinations of them (tag.class[attr=value]).
     * A selector that is not of that form is left out.
     *
     * @param string[] $selectors
     * @return array
     */
    public static function parseSelectors( array $selectors )
    {
        $out = array();
        foreach ( $selectors as $selector )
        {
            $selector = trim( (string)$selector );
            if ( $selector === '' || !preg_match( '/^([a-zA-Z][a-zA-Z0-9-]*|\*)?((?:[.#][A-Za-z0-9_-]+|\[[A-Za-z0-9_:-]+(?:=["\']?[^\]"\']*["\']?)?\])*)$/', $selector, $m ) )
                continue;
            $parsed = array( 'tag' => isset( $m[1] ) && $m[1] !== '' && $m[1] !== '*' ? strtolower( $m[1] ) : null, 'classes' => array(), 'id' => null, 'attrs' => array() );
            if ( $parsed['tag'] === null && ( !isset( $m[2] ) || $m[2] === '' ) )
                continue;
            preg_match_all( '/\.([A-Za-z0-9_-]+)|#([A-Za-z0-9_-]+)|\[([A-Za-z0-9_:-]+)(?:=["\']?([^\]"\']*)["\']?)?\]/', isset( $m[2] ) ? $m[2] : '', $parts, PREG_SET_ORDER );
            foreach ( $parts as $p )
            {
                if ( isset( $p[1] ) && $p[1] !== '' )
                    $parsed['classes'][] = strtolower( $p[1] );
                else if ( isset( $p[2] ) && $p[2] !== '' )
                    $parsed['id'] = $p[2];
                else
                    $parsed['attrs'][strtolower( $p[3] )] = isset( $p[4] ) ? $p[4] : null;
            }
            $out[] = $parsed;
        }
        return $out;
    }

    /**
     * @param string $tag
     * @param array $attrs
     * @param array $selectors parsed
     * @return bool
     */
    private static function matchesAny( $tag, array $attrs, array $selectors )
    {
        foreach ( $selectors as $selector )
        {
            if ( self::matches( $tag, $attrs, $selector ) )
                return true;
        }
        return false;
    }

    private static function matches( $tag, array $attrs, array $selector )
    {
        if ( $selector['tag'] !== null && $selector['tag'] !== $tag )
            return false;
        if ( $selector['id'] !== null && ( !isset( $attrs['id'] ) || $attrs['id'] !== $selector['id'] ) )
            return false;
        if ( $selector['classes'] )
        {
            $classes = isset( $attrs['class'] ) ? preg_split( '/\s+/', strtolower( trim( $attrs['class'] ) ) ) : array();
            if ( array_diff( $selector['classes'], $classes ) )
                return false;
        }
        foreach ( $selector['attrs'] as $name => $value )
        {
            if ( !array_key_exists( $name, $attrs ) || ( $value !== null && $attrs[$name] !== $value ) )
                return false;
        }
        return true;
    }

    private static function escape( $text )
    {
        return htmlspecialchars( (string)$text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    }
}
