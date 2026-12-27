<?php
/**
 * Sample media, data and content for the previews of the custom tag library (customtag/preview and the preview of the
 * online editor's catalog). A preview shows a tag before anyone has filled it in, so it needs a picture, a file, rows
 * of a data source and a list of content that are there on every site, and it never reads an outside address for them.
 *
 * The samples answer only inside run(), and only for the sample values themselves: node NODE_ID, the addresses
 * DATA_URL and FEED_URL, and content lists that found nothing. Any other value a preview is given is read as on a page.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md ("Live preview")
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagSample
{
    /** The sample node of node and image attributes: the content root, which has no picture or file of its own */
    const NODE_ID = 2;

    /** The sample addresses of the tags that need a data source (reserved for documentation, RFC 2606) */
    const DATA_URL = 'https://www.example.org/data.json';
    const FEED_URL = 'https://www.example.org/feed.xml';

    /** The host of the PeerTube sample address (content.ini [peertube_video] AttributeExample[url]) */
    const FRAME_HOST = 'framatube.org';

    /** The sample picture, below the web directory */
    const IMAGE = 'design/standard/images/customtags/sample.svg';

    /** @var int how many run() calls are open */
    protected static $depth = 0;

    /**
     * Calls $callback with the samples on.
     *
     * @param callable $callback
     * @return mixed what it returns
     */
    public static function run( $callback )
    {
        self::$depth++;
        try
        {
            return call_user_func( $callback );
        }
        finally
        {
            self::$depth--;
        }
    }

    /** @return bool whether a preview with samples is being rendered */
    public static function active()
    {
        return self::$depth > 0;
    }

    /**
     * @param int|string $nodeId
     * @return bool whether the node stands for the sample media now
     */
    public static function isNode( $nodeId )
    {
        return self::active() && (int)$nodeId === self::NODE_ID;
    }

    /** @return array the sample picture, in the form of expCustomTagMediaFetch::image() */
    public static function image()
    {
        $url = self::address( self::IMAGE );
        return array( 'url' => $url, 'width' => 800, 'height' => 600, 'full_url' => $url, 'alt' => 'Example', 'name' => 'Example', 'node_url' => '#' );
    }

    /**
     * @param string $kind audio, video, image, pdf or ''
     * @return array the sample file, in the form of expCustomTagMediaFetch::file(); its address is the sample
     *               picture's, so a player shows its controls and plays nothing
     */
    public static function file( $kind = '' )
    {
        $types = array( 'audio' => array( 'example.mp3', 'audio/mpeg' ), 'image' => array( 'example.svg', 'image/svg+xml' ),
                        'pdf' => array( 'example.pdf', 'application/pdf' ) );
        list( $filename, $mime ) = isset( $types[$kind] ) ? $types[$kind] : array( 'example.mp4', 'video/mp4' );
        return array( 'url' => self::address( self::IMAGE ), 'name' => 'Example', 'filename' => $filename, 'mime' => $mime, 'size' => 1048576,
                      'node_url' => '#', 'poster' => self::image() );
    }

    /**
     * The body of a sample address, null for any other address or outside a preview.
     *
     * @param string $url
     * @return string|null
     */
    public static function body( $url )
    {
        if ( !self::active() )
            return null;
        if ( $url === self::DATA_URL )
            return json_encode( array( array( 'name' => 'North', 'value' => 42, 'status' => 'operational' ),
                                       array( 'name' => 'South', 'value' => 31, 'status' => 'degraded' ),
                                       array( 'name' => 'West', 'value' => 27, 'status' => 'maintenance' ) ) );
        if ( $url === self::FEED_URL )
        {
            $items = '';
            foreach ( array( 'First entry', 'Second entry', 'Third entry' ) as $i => $title )
                $items .= '<item><title>' . $title . '</title><link>https://www.example.org/' . ( $i + 1 ) . '</link><pubDate>' . gmdate( DATE_RSS, time() - $i * 86400 ) . '</pubDate></item>';
            return '<?xml version="1.0"?><rss version="2.0"><channel><title>Example</title>' . $items . '</channel></rss>';
        }
        return null;
    }

    /**
     * The fetch function fetch( 'customtag', 'sample', hash( 'kind', 'nodes' ) ): what a tag that lists the site's own
     * content shows in a preview when the site has nothing for it. Outside a preview always empty.
     *
     * @param string $kind nodes (as content nodes), keywords or field (a text)
     * @return array array( 'result' => array|string )
     */
    public static function fetchSample( $kind )
    {
        if ( !self::active() )
            return array( 'result' => $kind === 'field' ? '' : array() );
        if ( $kind === 'field' )
            return array( 'result' => 'Example' );
        $items = array();
        foreach ( array( 'First example', 'Second example', 'Third example' ) as $i => $name )
        {
            $time = time() - $i * 86400;
            $items[] = $kind === 'keywords' ? array( 'keyword' => $name )
                : array( 'name' => $name, 'url_alias' => '', 'depth' => 1, 'data_map' => array(),
                         'object' => array( 'published' => $time, 'modified' => $time, 'owner' => array( 'name' => 'Example' ) ) );
        }
        return array( 'result' => $items );
    }

    /**
     * @param string $path below the web directory
     * @return string
     */
    protected static function address( $path )
    {
        return ( class_exists( 'eZSys' ) ? rtrim( (string)eZSys::wwwDir(), '/' ) : '' ) . '/' . $path;
    }
}
