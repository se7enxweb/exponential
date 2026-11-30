<?php
/**
 * File containing the expHelpLinkCheck class.
 *
 * Checks the links and images of the help pages (doc/eng-us/features/6.0/help-system.md, "Checking the documentation";
 * "./console exp:help check"). Every inline link and image and every reference definition of a Markdown page,
 * outside code, is resolved as the viewer resolves it:
 *
 *   error    missing     a relative link or image whose file does not exist
 *   error    outside     a relative link that leaves the installation root
 *   error    unsafe      a javascript:, vbscript: or data: link (the renderer drops it)
 *   error    image       an image that is not an image of the help (the viewer cannot show it)
 *   warning  anchor      a #anchor that no heading of the target page has
 *   warning  absolute    a site-absolute link (/...), which the viewer cannot resolve
 *   warning  contents    a contents list written by hand that disagrees with the page's headings (contents())
 *   notice   not-served  an existing file that is not a help page (source code, settings, an excluded or untracked
 *                        file): the viewer links it to the repository, not to itself
 *
 * External links (http, https, mailto ...) are counted, never fetched.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expHelpLinkCheck
{
    /** Problem kind => severity */
    const SEVERITY = array( 'missing' => 'error', 'outside' => 'error', 'unsafe' => 'error', 'image' => 'error',
                            'anchor' => 'warning', 'absolute' => 'warning', 'contents' => 'warning', 'not-served' => 'notice' );

    /** Headings (lower case, without a final colon) that introduce a contents list written by hand */
    const CONTENTS_TITLES = array( 'contents', 'table of contents', 'on this page', 'inhalt', 'inhaltsverzeichnis', 'auf dieser seite' );

    /** The closing sections a contents list may leave out: the links to related pages and the shared copyright notice */
    const CONTENTS_APPENDIX = array( 'related pages', 'verwandte seiten', 'copyright and copyleft', 'urheberrecht und copyleft' );

    /** @var expHelpDocumentIndex */
    protected $index;

    /** @var array counts of the last check() */
    protected $stats = array();

    /**
     * @param expHelpDocumentIndex|null $index default expHelpDocumentIndex::instance()
     */
    public function __construct( ?expHelpDocumentIndex $index = null )
    {
        $this->index = $index !== null ? $index : expHelpDocumentIndex::instance();
    }

    /**
     * Checks the pages (all, or those whose id starts with $below).
     *
     * @param string|null $below an id prefix (e.g. 'guides/' or 'guides/caches.md')
     * @return array list of problems: array( 'id', 'line', 'kind' => link|image, 'target', 'problem', 'severity', 'resolved' )
     */
    public function check( $below = null )
    {
        $problems = array();
        $this->stats = array( 'pages' => 0, 'links' => 0, 'images' => 0, 'external' => 0, 'error' => 0, 'warning' => 0, 'notice' => 0 );
        foreach ( $this->index->documents() as $id => $document )
        {
            if ( $below !== null && $below !== '' && strncmp( $id, $below, strlen( $below ) ) !== 0 )
                continue;
            ++$this->stats['pages'];
            if ( $document['format'] !== 'markdown' )
                continue;
            $body = $this->index->body( $id );
            if ( $body === null )
                continue;
            foreach ( self::links( $body ) as $link )
            {
                ++$this->stats[$link['kind'] === 'image' ? 'images' : 'links'];
                $problem = $this->checkLink( $document, $link );
                if ( $problem === null )
                    continue;
                if ( $problem === 'external' )
                {
                    ++$this->stats['external'];
                    continue;
                }
                ++$this->stats[$problem['severity']];
                $problems[] = $problem + array( 'id' => $id, 'line' => $link['line'], 'kind' => $link['kind'], 'target' => $link['target'] );
            }
            foreach ( self::contents( $body ) as $problem )
            {
                ++$this->stats[$problem['severity']];
                $problems[] = $problem + array( 'id' => $id );
            }
        }
        return $problems;
    }

    /**
     * Checks a contents list written by hand against the page's headings. The list is the bullet or numbered list after
     * a heading named "Contents", "Table of contents", "On this page", "Inhalt", "Inhaltsverzeichnis" or "Auf dieser
     * Seite" whose items link to #anchors. It must agree with the headings that follow it, down to the next heading
     * above its own level:
     *
     *   - every #anchor names one of those headings (anchors as the viewer makes them);
     *   - the items are in the order of the headings;
     *   - an item's nesting depth (0 for the outermost items) is its heading's level minus the contents heading's;
     *   - every heading at the contents heading's own level is listed, except the closing sections of
     *     CONTENTS_APPENDIX ("Related pages", the shared copyright notice), which the lists leave out by convention.
     *
     * The viewer builds its own outline ("On this page") from the headings; a list written by hand that disagrees
     * with them is the outline drifting from the page.
     *
     * @param string $markdown the page's body (without front matter)
     * @return array list of array( 'line', 'kind' => 'contents', 'target', 'problem' => 'contents', 'severity', 'resolved' )
     */
    public static function contents( $markdown )
    {
        $headings = expHelpDocumentIndex::headings( $markdown );
        $start = null;
        foreach ( $headings as $i => $heading )
        {
            $title = function_exists( 'mb_strtolower' ) ? mb_strtolower( $heading['text'], 'UTF-8' ) : strtolower( $heading['text'] );
            if ( in_array( rtrim( trim( $title ), ':' ), self::CONTENTS_TITLES, true ) )
            {
                $start = $i;
                break;
            }
        }
        if ( $start === null )
            return array();

        // the list's items: the lines after the contents heading (the same headings expHelpDocumentIndex::headings()
        // counts, outside fenced code), up to the end of the list or the next heading
        $items = array();
        $fence = null;
        $seen = -1;
        $inList = false;
        foreach ( preg_split( '/\r\n|\r|\n/', (string)$markdown ) as $number => $line )
        {
            if ( $fence !== null )
            {
                if ( preg_match( '/^ {0,3}(`{3,}|~{3,})\s*$/', $line, $m ) && $m[1][0] === $fence[0] && strlen( $m[1] ) >= strlen( $fence ) )
                    $fence = null;
                continue;
            }
            if ( preg_match( '/^ {0,3}(`{3,}|~{3,})/', $line, $m ) )
            {
                if ( $seen === $start )
                    break;
                $fence = $m[1];
                continue;
            }
            if ( preg_match( '/^ {0,3}(#{1,6})(?:[ \t]+(.*?))?(?:[ \t]+#+)?[ \t]*$/', $line, $m )
                 && expHelpDocumentIndex::inlineText( isset( $m[2] ) ? $m[2] : '' ) !== '' )
            {
                if ( ++$seen > $start )
                    break;
                continue;
            }
            if ( $seen !== $start || trim( $line ) === '' )
                continue;
            if ( preg_match( '/^(\s*)(?:[-*+]|\d+[.)])\s+(.*)$/', $line, $m ) )
            {
                $inList = true;
                if ( preg_match( '/\]\(\s*<?#([^)\s>]+)>?\s*\)/', $m[2], $a ) )
                    $items[] = array( 'indent' => strlen( str_replace( "\t", '    ', $m[1] ) ), 'anchor' => rawurldecode( $a[1] ),
                                      'line' => $number + 1 );
                continue;
            }
            if ( $inList && preg_match( '/^\s+\S/', $line ) )
                continue; // the continuation of an item
            if ( $inList )
                break;
        }
        if ( !$items )
            return array();

        $level = $headings[$start]['level'];
        $sections = array();
        for ( $i = $start + 1, $n = count( $headings ); $i < $n && $headings[$i]['level'] >= $level; ++$i )
            if ( !isset( $sections[$headings[$i]['anchor']] ) )
                $sections[$headings[$i]['anchor']] = $i;
        $indents = array_values( array_unique( array_map( function ( $item ) { return $item['indent']; }, $items ) ) );
        sort( $indents );

        $problems = array();
        $add = function ( $line, $target, $message ) use ( &$problems ) {
            $problems[] = array( 'line' => $line, 'kind' => 'contents', 'target' => $target, 'problem' => 'contents',
                                 'severity' => self::SEVERITY['contents'], 'resolved' => $message );
        };
        $listed = array();
        $last = -1;
        foreach ( $items as $item )
        {
            $anchor = $item['anchor'];
            $index = isset( $sections[$anchor] ) ? $sections[$anchor] : ( isset( $sections[strtolower( $anchor )] ) ? $sections[strtolower( $anchor )] : null );
            if ( $index === null )
            {
                $add( $item['line'], '#' . $anchor, 'names no heading of the section the contents list covers' );
                continue;
            }
            $listed[$index] = true;
            $depth = (int)array_search( $item['indent'], $indents, true );
            $expected = $headings[$index]['level'] - $level;
            if ( $depth !== $expected )
                $add( $item['line'], '#' . $anchor, sprintf( 'listed at depth %d, but "%s" is a level %d heading (depth %d)',
                                                             $depth, $headings[$index]['text'], $headings[$index]['level'], $expected ) );
            if ( $index < $last )
                $add( $item['line'], '#' . $anchor, sprintf( 'out of order: "%s" comes before "%s" on the page',
                                                             $headings[$index]['text'], $headings[$last]['text'] ) );
            $last = max( $last, $index );
        }
        foreach ( $sections as $anchor => $index )
            if ( $headings[$index]['level'] === $level && !isset( $listed[$index] ) && !self::isContentsAppendix( $headings[$index]['text'] ) )
                $add( $items[0]['line'], '#' . $anchor, sprintf( 'not listed: the section "%s"', $headings[$index]['text'] ) );
        return $problems;
    }

    /**
     * Whether a heading is a closing section a contents list may leave out (CONTENTS_APPENDIX).
     *
     * @param string $text the heading's plain text
     * @return bool
     */
    public static function isContentsAppendix( $text )
    {
        $text = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( (string)$text ), 'UTF-8' ) : strtolower( trim( (string)$text ) );
        return in_array( $text, self::CONTENTS_APPENDIX, true );
    }

    /**
     * The counts of the last check(): pages, links, images, external, error, warning, notice.
     *
     * @return array
     */
    public function stats()
    {
        return $this->stats;
    }

    /**
     * Checks one link of a page.
     *
     * @param array $document the page's index entry
     * @param array $link array( 'kind', 'target', 'line' )
     * @return array|string|null null when it is fine, 'external', else array( 'problem', 'severity', 'resolved' )
     */
    public function checkLink( array $document, array $link )
    {
        $target = trim( $link['target'] );
        if ( $target === '' )
            return self::problem( 'missing', '' );
        if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', $target, $m ) )
        {
            $scheme = strtolower( $m[1] );
            if ( in_array( $scheme, array( 'javascript', 'vbscript', 'data', 'file' ), true ) )
                return self::problem( 'unsafe', '' );
            return 'external';
        }
        if ( strncmp( $target, '//', 2 ) === 0 )
            return 'external';
        if ( $target[0] === '#' )
            return $this->checkAnchor( $document, substr( $target, 1 ), $document['path'] );
        if ( $target[0] === '/' )
            return self::problem( 'absolute', '' );

        $anchor = '';
        if ( ( $hash = strpos( $target, '#' ) ) !== false )
        {
            $anchor = substr( $target, $hash + 1 );
            $target = substr( $target, 0, $hash );
        }
        if ( ( $query = strpos( $target, '?' ) ) !== false )
            $target = substr( $target, 0, $query );
        $resolved = self::resolve( dirname( $document['path'] ), rawurldecode( $target ) );
        if ( $resolved === null )
            return self::problem( 'outside', '' );

        $rootDir = $this->index->allowlist()->rootDir();
        $id = $this->index->idOf( $resolved );
        if ( $link['kind'] === 'image' )
        {
            if ( $id !== null && $this->index->assetInfo( $id ) !== null )
                return null;
            return self::problem( file_exists( $rootDir . '/' . $resolved ) ? 'image' : 'missing', $resolved );
        }
        if ( $id !== null && ( $target = $this->index->document( $id ) ) !== null )
        {
            // an anchor written for another language's version of the page is checked as the heading it maps to
            if ( $anchor !== '' && method_exists( $this->index, 'anchorOf' ) )
                $anchor = $this->index->anchorOf( $id, rawurldecode( $anchor ) );
            return $anchor === '' ? null : $this->checkAnchor( $target, $anchor, $resolved );
        }
        if ( $id !== null && $this->index->assetInfo( $id ) !== null )
            return null;
        if ( is_dir( $rootDir . '/' . $resolved ) )
        {
            // a folder of the help (the viewer shows its index page, or its list of pages)
            if ( $id === '' || $resolved === 'doc' )
                return null;
            if ( $id !== null )
                foreach ( array_keys( $this->index->documents() ) as $documentId )
                    if ( strncmp( $documentId, $id . '/', strlen( $id ) + 1 ) === 0 )
                        return null;
        }
        return self::problem( file_exists( $rootDir . '/' . $resolved ) ? 'not-served' : 'missing', $resolved );
    }

    /**
     * Whether a page has a heading with the anchor.
     *
     * @param array $document
     * @param string $anchor
     * @param string $resolved
     * @return array|null
     */
    protected function checkAnchor( array $document, $anchor, $resolved )
    {
        if ( $anchor === '' || $document['format'] !== 'markdown' )
            return null;
        $anchor = rawurldecode( $anchor );
        foreach ( $document['headings'] as $heading )
            if ( $heading['anchor'] === $anchor || $heading['anchor'] === strtolower( $anchor ) )
                return null;
        return self::problem( 'anchor', $resolved . '#' . $anchor );
    }

    /**
     * @param string $problem
     * @param string $resolved
     * @return array
     */
    protected static function problem( $problem, $resolved )
    {
        return array( 'problem' => $problem, 'severity' => self::SEVERITY[$problem], 'resolved' => $resolved );
    }

    /**
     * A relative path resolved against a directory, both relative to the installation root; null when it would
     * leave the root or holds a NUL or backslash.
     *
     * @param string $dir
     * @param string $relative
     * @return string|null
     */
    public static function resolve( $dir, $relative )
    {
        if ( strpbrk( $relative, "\0\\" ) !== false )
            return null;
        $parts = $dir === '.' || $dir === '' ? array() : explode( '/', $dir );
        foreach ( explode( '/', $relative ) as $segment )
        {
            if ( $segment === '' || $segment === '.' )
                continue;
            if ( $segment === '..' )
            {
                if ( !$parts )
                    return null;
                array_pop( $parts );
                continue;
            }
            $parts[] = $segment;
        }
        return implode( '/', $parts );
    }

    /**
     * The links, images and reference definitions of a Markdown text, outside fenced and indented code and code spans.
     *
     * @param string $markdown
     * @return array list of array( 'kind' => link|image, 'target', 'line' )
     */
    public static function links( $markdown )
    {
        $links = array();
        $fence = null;
        $previousBlank = true;
        foreach ( preg_split( '/\r\n|\r|\n/', (string)$markdown ) as $number => $line )
        {
            if ( $fence !== null )
            {
                if ( preg_match( '/^ {0,3}(`{3,}|~{3,})\s*$/', $line, $m ) && $m[1][0] === $fence[0] && strlen( $m[1] ) >= strlen( $fence ) )
                    $fence = null;
                continue;
            }
            if ( preg_match( '/^ {0,3}(`{3,}|~{3,})/', $line, $m ) )
            {
                $fence = $m[1];
                continue;
            }
            $blank = trim( $line ) === '';
            if ( $previousBlank && preg_match( '/^( {4}|\t)/', $line ) )
                continue; // indented code
            $previousBlank = $blank;
            if ( preg_match( '/^ {0,3}\[([^\]]+)\]:\s*(<[^>]*>|\S+)/', $line, $m ) )
            {
                $links[] = array( 'kind' => 'link', 'target' => trim( $m[2], '<>' ), 'line' => $number + 1 );
                continue;
            }
            // code spans keep their length, so nothing inside them is a link
            $line = preg_replace_callback( '/(`+)(.+?)\1/', function ( $m ) { return str_repeat( ' ', strlen( $m[0] ) ); }, $line );
            // a backslash-escaped bracket or parenthesis is text, as the renderer reads it: "\[x\](y)" is no link
            $line = preg_replace( '/\\\\[\[\]()!]/', '  ', $line );
            if ( strpos( $line, '](' ) === false )
                continue;
            if ( preg_match_all( '/(!?)\[((?:[^\[\]]|\[[^\]]*\])*)\]\(\s*(<[^>]*>|[^\s()]*(?:\([^\s()]*\)[^\s()]*)*)(?:\s+(?:"[^"]*"|\'[^\']*\'|\([^)]*\)))?\s*\)/', $line, $all, PREG_SET_ORDER ) )
                foreach ( $all as $m )
                {
                    $links[] = array( 'kind' => $m[1] === '!' ? 'image' : 'link', 'target' => trim( $m[3], '<>' ), 'line' => $number + 1 );
                    // an image inside a link: [![alt](img)](target)
                    if ( $m[1] === '' && preg_match( '/!\[[^\]]*\]\(\s*(<[^>]*>|[^\s)]+)/', $m[2], $inner ) )
                        $links[] = array( 'kind' => 'image', 'target' => trim( $inner[1], '<>' ), 'line' => $number + 1 );
                }
        }
        return $links;
    }
}
