<?php
/**
 * The set feeds (doc/eng-us/headless/feeds.md): the RSS exports of the installation (Setup > RSS, rss/feed/<name>) as
 * JSON Feed 1.1 (https://www.jsonfeed.org/version/1.1/), for front ends, apps and static builds that would rather read
 * JSON than XML.
 *
 *   GET /api/content/v1/feeds/feeds          feedsList   the active feeds
 *   GET /api/content/v1/feeds/feeds/{name}   feedsItems  one feed as JSON Feed 1.1
 *
 * The items are exactly those of the feed's public address: the export is generated as Atom by the same code
 * (eZRSSExport::generateFeed()) and read into JSON Feed, so titles, links, texts and dates cannot differ. A list of
 * feeds (OPML) has no items and answers 409. Public: the items are what the requester may read, as on rss/feed.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiFeedOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'feeds';
    }

    public function description()
    {
        return 'The RSS exports of the installation as JSON Feed 1.1.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'eZRSSExport' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        return array(
            'FeedsFeed' => array( 'type' => 'object', 'required' => array( 'name', 'title', 'description', 'format', 'url' ),
                                  'properties' => array( 'name' => array( 'type' => 'string', 'description' => 'The access URL part: rss/feed/<name>.' ),
                                                         'title' => $string, 'description' => $string,
                                                         'format' => array( 'type' => 'string', 'description' => 'The format of the public address: 1.0, 2.0, ATOM, ITUNES or OPML.' ),
                                                         'url' => array( 'type' => 'string', 'description' => 'The public address of the feed in its own format.' ) ) ),
            'FeedsFeeds' => array( 'type' => 'object', 'required' => array( 'items' ),
                                   'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/FeedsFeed' ) ) ) ),
            'FeedsAuthor' => array( 'type' => 'object', 'required' => array( 'name' ), 'properties' => array( 'name' => $string ) ),
            'FeedsItem' => array( 'type' => 'object', 'required' => array( 'id', 'url', 'title', 'content_html', 'summary', 'date_published', 'date_modified', 'authors' ),
                                  'properties' => array( 'id' => $string, 'url' => $nullableString, 'title' => $string,
                                                         'content_html' => array( 'type' => 'string', 'description' => 'The item\'s text as the feed carries it.' ),
                                                         'summary' => $nullableString, 'date_published' => $nullableString, 'date_modified' => $nullableString,
                                                         'authors' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/FeedsAuthor' ) ) ) ),
            'FeedsJsonFeed' => array( 'type' => 'object', 'required' => array( 'version', 'title', 'home_page_url', 'feed_url', 'description', 'items' ),
                                      'description' => 'JSON Feed 1.1.',
                                      'properties' => array( 'version' => array( 'type' => 'string', 'enum' => array( 'https://jsonfeed.org/version/1.1' ) ),
                                                             'title' => $string, 'home_page_url' => $nullableString, 'feed_url' => $nullableString, 'description' => $string,
                                                             'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/FeedsItem' ) ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'feeds.list', 'http' => array( 'GET', '/feeds' ), 'summary' => 'The active feeds with their public address.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/FeedsFeeds' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'feeds' ) ),
            array( 'id' => 'feeds.items', 'http' => array( 'GET', '/feeds/{name}' ), 'summary' => 'One feed as JSON Feed 1.1, the same items as its public address.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ), 'properties' => array(
                       'name' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9_.\-]{1,200}$' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/FeedsJsonFeed' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'items' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * An Atom document as JSON Feed 1.1 (pure).
     *
     * @param string $atom
     * @param string|null $feedUrl
     * @return array|null null when the document is not Atom
     */
    public static function fromAtom( $atom, $feedUrl = null )
    {
        $doc = new DOMDocument();
        if ( !is_string( $atom ) || trim( $atom ) === '' || !@$doc->loadXML( $atom, LIBXML_NONET ) || !$doc->documentElement || $doc->documentElement->localName !== 'feed' )
            return null;
        $xpath = new DOMXPath( $doc );
        $xpath->registerNamespace( 'a', 'http://www.w3.org/2005/Atom' );
        $text = function ( $query, $context = null ) use ( $xpath ) {
            $node = $xpath->query( $query, $context )->item( 0 );
            return $node ? trim( (string)$node->textContent ) : null;
        };
        $link = function ( $context ) use ( $xpath ) {
            foreach ( $xpath->query( 'a:link', $context ) as $l )
                if ( !$l->hasAttribute( 'rel' ) || $l->getAttribute( 'rel' ) === 'alternate' )
                    return $l->getAttribute( 'href' );
            return null;
        };
        $date = function ( $value ) { $t = $value !== null && $value !== '' ? strtotime( $value ) : false; return $t ? gmdate( 'c', $t ) : null; };
        $items = array();
        foreach ( $xpath->query( '/a:feed/a:entry' ) as $entry )
        {
            $authors = array();
            foreach ( $xpath->query( 'a:author/a:name', $entry ) as $name )
                if ( trim( $name->textContent ) !== '' )
                    $authors[] = array( 'name' => trim( $name->textContent ) );
            $content = $text( 'a:content', $entry );
            $summary = $text( 'a:summary', $entry );
            $url = $link( $entry );
            $items[] = array( 'id' => (string)( $text( 'a:id', $entry ) ?: $url ?: '' ), 'url' => $url, 'title' => (string)$text( 'a:title', $entry ),
                              'content_html' => (string)( $content !== null ? $content : (string)$summary ), 'summary' => $summary,
                              'date_published' => $date( $text( 'a:published', $entry ) ), 'date_modified' => $date( $text( 'a:updated', $entry ) ), 'authors' => $authors );
        }
        $feedLink = $link( $doc->documentElement );
        return array( 'version' => 'https://jsonfeed.org/version/1.1', 'title' => (string)$text( '/a:feed/a:title' ), 'home_page_url' => $feedLink,
                      'feed_url' => $feedUrl, 'description' => (string)( $text( '/a:feed/a:subtitle' ) ?: '' ), 'items' => $items );
    }

    // ------------------------------------------------------------------ handlers

    protected static function publicUrl( eZRSSExport $export )
    {
        $path = 'rss/feed/' . (string)$export->attribute( 'access_url' );
        eZURI::transformURI( $path, false, 'full' );
        return $path;
    }

    public static function feeds( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( (array)eZRSSExport::fetchList() as $export )
        {
            if ( !(int)$export->attribute( 'active' ) )
                continue;
            $items[] = array( 'name' => (string)$export->attribute( 'access_url' ), 'title' => (string)$export->attribute( 'title' ),
                              'description' => (string)$export->attribute( 'description' ), 'format' => (string)$export->attribute( 'rss_version' ),
                              'url' => self::publicUrl( $export ) );
        }
        return array( 'items' => $items );
    }

    public static function items( array $input, expApiOperationCall $call )
    {
        $export = eZRSSExport::fetchByName( (string)$input['name'] );
        if ( !$export instanceof eZRSSExport || !(int)$export->attribute( 'active' ) )
            throw new expApiProblem( 404, 'There is no active feed ' . $input['name'] . '.' );
        if ( $export->isOPML() )
            throw new expApiProblem( 409, 'This feed is a list of feeds (OPML): it has no items.', 'no_items' );
        $feed = self::fromAtom( $export->generateFeed( 'atom' ), self::publicUrl( $export ) );
        if ( $feed === null )
            throw new expApiProblem( 500, 'The feed could not be generated.' );
        $call->addTags( array( 'dq' ) );
        return $feed;
    }
}

?>
