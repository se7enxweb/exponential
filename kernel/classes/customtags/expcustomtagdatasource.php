<?php
/**
 * External data for the data family of the custom tag library: a JSON, CSV or RSS/Atom address read on the server,
 * kept in a cache and given to the tag's template as rows (fetch( 'customtag', 'data', hash( 'url', ... ) )).
 *
 * Nothing is read unless the address passes every check:
 *  - https only (http with [CustomTagDataSettings] AllowHttp=enabled), no user name or password in it;
 *  - its host is in AllowedHosts[] (an exact host, or *.example.org for the subdomains of example.org); the list
 *    is empty in a new installation, so no tag reads anything until an administrator names a host;
 *  - the host does not resolve to a private, loopback or reserved address (AllowPrivateAddresses=enabled lifts it);
 *  - the answer arrives within Timeout seconds, is at most MaxBytes long and redirects are not followed.
 *
 * A good answer is kept for CacheTTL seconds (cluster file handler, so every node shares it). When a new read fails,
 * the last good answer is used and the failure noted, so a slow or broken source never breaks the page.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagDataSource
{
    const FORMATS = array( 'json', 'csv', 'feed' );

    /** @var callable|null replaces the HTTP read in tests: function( $url, $timeout, $maxBytes ) -> string|false */
    public static $reader = null;

    /**
     * The fetch function fetch( 'customtag', 'data', hash( 'url', $url, 'format', 'json', 'path', 'data.items', 'limit', 20 ) ).
     *
     * @param string $url
     * @param string|false $format json, csv or feed
     * @param string|false $path for JSON: the dotted path to the list or value inside the document (data.items, 0.name)
     * @param int|false $limit the most rows given back
     * @return array array( 'result' => array( 'rows', 'columns', 'value', 'error', 'fetched', 'host' ) )
     */
    public static function fetchData( $url, $format = false, $path = false, $limit = false )
    {
        return array( 'result' => self::load( (string)$url, $format ? (string)$format : 'json', $path ? (string)$path : '',
                                              $limit ? (int)$limit : 0 ) );
    }

    /**
     * Whether the content fetch functions can answer: the database is connected. The data family's tags that list
     * the site's own content ask this first and show their empty state otherwise, rather than fail.
     *
     * @return array array( 'result' => bool )
     */
    public static function fetchContentAvailable()
    {
        $available = false;
        if ( class_exists( 'eZDB' ) && eZDB::hasInstance() )
            $available = (bool)eZDB::instance()->isConnected();
        return array( 'result' => $available );
    }

    /**
     * The rows of an address, from the cache when it is fresh.
     *
     * @param string $url
     * @param string $format
     * @param string $path
     * @param int $limit 0 for the configured MaxRows
     * @return array rows (list of hashes of strings), columns (their keys), value (a scalar at the path, or ''),
     *               error ('' or a short English message), fetched (timestamp of the data, 0 for none), host
     */
    public static function load( $url, $format = 'json', $path = '', $limit = 0 )
    {
        $settings = self::settings();
        $maxRows = $limit > 0 ? min( $limit, $settings['max_rows'] ) : $settings['max_rows'];
        $result = array( 'rows' => array(), 'columns' => array(), 'value' => '', 'error' => '', 'fetched' => 0, 'host' => '' );
        if ( !in_array( $format, self::FORMATS, true ) )
        {
            $result['error'] = 'Unknown data format.';
            return $result;
        }
        $sample = expCustomTagSample::body( $url );
        if ( $sample !== null )
            return array( 'fetched' => time(), 'host' => 'www.example.org' ) + self::parse( $sample, $format, $path, $maxRows );
        $error = self::checkUrl( $url, $settings );
        if ( $error !== null )
        {
            $result['error'] = $error;
            return $result;
        }
        $result['host'] = strtolower( (string)parse_url( $url, PHP_URL_HOST ) );

        $cacheFile = self::cacheFile( $url );
        $handler = class_exists( 'eZClusterFileHandler' ) ? eZClusterFileHandler::instance( $cacheFile ) : null;
        $cached = null;
        $cachedAt = 0;
        if ( $handler && $handler->exists() )
        {
            $cachedAt = (int)$handler->mtime();
            $cached = $handler->fetchContents();
        }
        $body = null;
        if ( $cached !== null && $cached !== false && time() - $cachedAt < $settings['ttl'] )
            $body = $cached;
        else
        {
            $error = self::checkAddress( $result['host'], $settings );
            $read = $error === null ? self::read( $url, $settings ) : false;
            if ( $read !== false )
            {
                $body = $read;
                $cachedAt = time();
                if ( $handler )
                    $handler->storeContents( $read, 'customtagdata', 'text/plain' );
            }
            else if ( $cached !== null && $cached !== false )
            {
                $body = $cached;
                $result['error'] = 'The source could not be read; older data is shown.';
            }
            else
            {
                $result['error'] = $error !== null ? $error : 'The source could not be read.';
                return $result;
            }
        }

        $parsed = self::parse( (string)$body, $format, $path, $maxRows );
        $parsed['fetched'] = $cachedAt;
        $parsed['host'] = $result['host'];
        if ( $result['error'] !== '' && $parsed['error'] === '' )
            $parsed['error'] = $result['error'];
        return $parsed;
    }

    /**
     * Rows from a body: the same result as load() without fetched and host.
     *
     * @param string $body
     * @param string $format json, csv or feed
     * @param string $path
     * @param int $maxRows
     * @return array
     */
    public static function parse( $body, $format, $path = '', $maxRows = 100 )
    {
        $result = array( 'rows' => array(), 'columns' => array(), 'value' => '', 'error' => '', 'fetched' => 0, 'host' => '' );
        if ( $format === 'csv' )
            $rows = self::parseCsv( $body );
        else if ( $format === 'feed' )
            $rows = self::parseFeed( $body );
        else
        {
            $data = json_decode( $body, true );
            if ( $data === null && trim( $body ) !== 'null' )
            {
                $result['error'] = 'The source is not valid JSON.';
                return $result;
            }
            foreach ( $path === '' ? array() : explode( '.', $path ) as $step )
            {
                if ( is_array( $data ) && array_key_exists( $step, $data ) )
                    $data = $data[$step];
                else
                {
                    $result['error'] = 'The path was not found in the source.';
                    return $result;
                }
            }
            if ( is_scalar( $data ) )
            {
                $result['value'] = self::scalar( $data );
                return $result;
            }
            $rows = array();
            if ( is_array( $data ) )
            {
                // one object: a row per key (key, value); a list: a row per entry
                if ( $data !== array() && array_keys( $data ) !== range( 0, count( $data ) - 1 ) )
                {
                    $isRecordOfScalars = true;
                    foreach ( $data as $value )
                        $isRecordOfScalars = $isRecordOfScalars && ( is_scalar( $value ) || $value === null );
                    if ( $isRecordOfScalars )
                    {
                        foreach ( $data as $key => $value )
                            $rows[] = array( 'key' => self::scalar( $key ), 'value' => self::scalar( $value ) );
                        $data = array();
                    }
                    else
                        $data = array( $data );
                }
                foreach ( $data as $entry )
                    $rows[] = is_array( $entry ) ? self::flatRow( $entry ) : array( 'value' => self::scalar( $entry ) );
            }
        }
        if ( $rows === null )
        {
            $result['error'] = $format === 'feed' ? 'The source is not a valid feed.' : 'The source is not valid CSV.';
            return $result;
        }
        $rows = array_slice( $rows, 0, max( 1, (int)$maxRows ) );
        $columns = array();
        foreach ( $rows as $row )
            foreach ( array_keys( $row ) as $key )
                $columns[$key] = true;
        $result['rows'] = $rows;
        $result['columns'] = array_keys( $columns );
        return $result;
    }

    /**
     * CSV with a header row; the separator (comma, semicolon or tab) is taken from the header row.
     *
     * @param string $body
     * @return array|null
     */
    public static function parseCsv( $body )
    {
        $body = preg_replace( '/^\xEF\xBB\xBF/', '', (string)$body );
        $lines = preg_split( '/\r\n|\r|\n/', trim( $body ) );
        if ( !$lines || trim( $lines[0] ) === '' )
            return null;
        $counts = array( ',' => substr_count( $lines[0], ',' ), ';' => substr_count( $lines[0], ';' ), "\t" => substr_count( $lines[0], "\t" ) );
        arsort( $counts );
        $separator = key( $counts );
        $header = array_map( 'trim', str_getcsv( $lines[0], $separator, '"', '' ) );
        $rows = array();
        foreach ( array_slice( $lines, 1 ) as $line )
        {
            if ( trim( $line ) === '' )
                continue;
            $cells = str_getcsv( $line, $separator, '"', '' );
            $row = array();
            foreach ( $header as $i => $name )
                $row[$name === '' ? 'column' . ( $i + 1 ) : $name] = isset( $cells[$i] ) ? self::scalar( $cells[$i] ) : '';
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * The items of an RSS 2.0 or Atom feed: title, link, date (ISO 8601) and summary (text). No external entities.
     *
     * @param string $body
     * @return array|null
     */
    public static function parseFeed( $body )
    {
        if ( trim( (string)$body ) === '' || stripos( $body, '<!DOCTYPE' ) !== false || stripos( $body, '<!ENTITY' ) !== false )
            return null;
        $previous = libxml_use_internal_errors( true );
        $xml = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( !$xml )
            return null;
        $rows = array();
        $date = function ( $value ) {
            $time = strtotime( (string)$value );
            return $time ? gmdate( 'Y-m-d\TH:i:s\Z', $time ) : '';
        };
        if ( isset( $xml->channel->item ) )
        {
            foreach ( $xml->channel->item as $item )
                $rows[] = array( 'title' => self::scalar( (string)$item->title ), 'link' => self::scalar( (string)$item->link ),
                                 'date' => $date( $item->pubDate ), 'summary' => self::text( (string)$item->description ) );
        }
        else if ( $xml->getName() === 'feed' )
        {
            $atom = 'http://www.w3.org/2005/Atom';
            foreach ( $xml->children( $atom )->entry as $entry )
            {
                $fields = $entry->children( $atom );
                $link = '';
                foreach ( $fields->link as $candidate )
                {
                    $attributes = $candidate->attributes();
                    $rel = (string)$attributes['rel'];
                    if ( $rel === '' || $rel === 'alternate' )
                    {
                        $link = (string)$attributes['href'];
                        break;
                    }
                }
                $rows[] = array( 'title' => self::scalar( (string)$fields->title ), 'link' => self::scalar( $link ),
                                 'date' => $date( (string)$fields->updated !== '' ? $fields->updated : $fields->published ),
                                 'summary' => self::text( (string)$fields->summary !== '' ? (string)$fields->summary : (string)$fields->content ) );
            }
        }
        else
            return null;
        return $rows;
    }

    /**
     * Why an address may not be read, or null when it may (scheme, credentials, host on the allow list).
     *
     * @param string $url
     * @param array|null $settings settings() when null
     * @return string|null
     */
    public static function checkUrl( $url, $settings = null )
    {
        $settings = $settings === null ? self::settings() : $settings;
        $schemes = $settings['allow_http'] ? array( 'https', 'http' ) : array( 'https' );
        if ( $url === '' || expCustomTagEscaper::safeUrl( $url, $schemes ) !== $url || !preg_match( '#^https?://#i', $url ) )
            return 'The address is not an allowed https address.';
        $parts = parse_url( $url );
        if ( !$parts || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) )
            return 'The address is not an allowed https address.';
        if ( !self::hostAllowed( strtolower( $parts['host'] ), $settings['hosts'] ) )
            return 'The host of the address is not on the list of allowed data sources.';
        return null;
    }

    /**
     * Whether a host is on the allow list: an exact entry, or an entry *.example.org for its subdomains.
     *
     * @param string $host lower case
     * @param string[] $allowed
     * @return bool
     */
    public static function hostAllowed( $host, array $allowed )
    {
        foreach ( $allowed as $entry )
        {
            $entry = strtolower( trim( $entry ) );
            if ( $entry === '' )
                continue;
            if ( $entry === $host )
                return true;
            if ( strpos( $entry, '*.' ) === 0 && substr( $host, -( strlen( $entry ) - 1 ) ) === substr( $entry, 1 ) )
                return true;
        }
        return false;
    }

    /**
     * Refuses a host that resolves to a private, loopback or reserved address unless the settings allow it.
     *
     * @param string $host
     * @param array $settings
     * @return string|null
     */
    protected static function checkAddress( $host, array $settings )
    {
        if ( $settings['allow_private'] )
            return null;
        $addresses = filter_var( $host, FILTER_VALIDATE_IP ) ? array( $host ) : @gethostbynamel( $host );
        if ( !$addresses )
            return 'The host of the address could not be resolved.';
        foreach ( $addresses as $address )
        {
            if ( !filter_var( $address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) )
                return 'The host of the address is a private or reserved address.';
        }
        return null;
    }

    /**
     * Reads an address with the timeout and size limit; false on any failure.
     *
     * @param string $url
     * @param array $settings
     * @return string|false
     */
    protected static function read( $url, array $settings )
    {
        if ( self::$reader !== null )
            return call_user_func( self::$reader, $url, $settings['timeout'], $settings['max_bytes'] );
        if ( !function_exists( 'curl_init' ) )
            return false;
        $body = '';
        $maxBytes = $settings['max_bytes'];
        $handle = curl_init( $url );
        curl_setopt_array( $handle, array(
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $settings['timeout'],
            CURLOPT_TIMEOUT => $settings['timeout'],
            CURLOPT_USERAGENT => 'Exponential custom tag data source',
            CURLOPT_HTTPHEADER => array( 'Accept: application/json, text/csv, application/rss+xml, application/atom+xml, */*;q=0.5' ),
            CURLOPT_WRITEFUNCTION => function ( $handle, $chunk ) use ( &$body, $maxBytes ) {
                $body .= $chunk;
                return strlen( $body ) > $maxBytes ? 0 : strlen( $chunk );
            },
        ) );
        if ( defined( 'CURLOPT_PROTOCOLS_STR' ) )
            curl_setopt( $handle, CURLOPT_PROTOCOLS_STR, $settings['allow_http'] ? 'https,http' : 'https' );
        $ok = curl_exec( $handle );
        $status = (int)curl_getinfo( $handle, CURLINFO_RESPONSE_CODE );
        if ( PHP_VERSION_ID < 80000 )
            curl_close( $handle );
        if ( $ok === false || $status < 200 || $status >= 300 || strlen( $body ) > $maxBytes )
            return false;
        return $body;
    }

    /**
     * content.ini [CustomTagDataSettings], with the defaults of a new installation.
     *
     * @return array
     */
    public static function settings()
    {
        $get = function ( $name, $default ) {
            if ( !class_exists( 'eZINI' ) )
                return $default;
            $ini = eZINI::instance( 'content.ini' );
            return $ini->hasVariable( 'CustomTagDataSettings', $name ) ? $ini->variable( 'CustomTagDataSettings', $name ) : $default;
        };
        return array(
            'hosts' => array_values( array_filter( (array)$get( 'AllowedHosts', array() ), 'strlen' ) ),
            'allow_http' => $get( 'AllowHttp', 'disabled' ) === 'enabled',
            'allow_private' => $get( 'AllowPrivateAddresses', 'disabled' ) === 'enabled',
            'timeout' => max( 1, min( 30, (int)$get( 'Timeout', 5 ) ) ),
            'ttl' => max( 0, (int)$get( 'CacheTTL', 900 ) ),
            'max_bytes' => max( 1024, (int)$get( 'MaxBytes', 1048576 ) ),
            'max_rows' => max( 1, min( 1000, (int)$get( 'MaxRows', 200 ) ) ),
        );
    }

    /**
     * The cache file of an address (below the cache directory, customtags-data/).
     *
     * @param string $url
     * @return string
     */
    public static function cacheFile( $url )
    {
        $directory = class_exists( 'eZSys' ) ? eZSys::cacheDirectory() : sys_get_temp_dir();
        $key = sha1( $url );
        return rtrim( $directory, '/' ) . '/customtags-data/' . substr( $key, 0, 2 ) . '/' . $key . '.data';
    }

    /** A flat row: nested values become their JSON text, so a template only sees strings. */
    protected static function flatRow( array $entry )
    {
        $row = array();
        foreach ( $entry as $key => $value )
            $row[self::scalar( $key )] = is_array( $value ) ? self::scalar( json_encode( $value ) ) : self::scalar( $value );
        return $row;
    }

    /** A value as a string without control characters, at most 2000 characters. */
    protected static function scalar( $value )
    {
        if ( is_bool( $value ) )
            $value = $value ? 'true' : 'false';
        $value = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string)$value );
        return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 2000 ) : substr( $value, 0, 2000 );
    }

    /** The text of HTML (a feed summary), tags removed and white space folded. */
    protected static function text( $html )
    {
        $text = html_entity_decode( strip_tags( (string)$html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        return self::scalar( trim( preg_replace( '/\s+/u', ' ', $text ) ) );
    }
}
