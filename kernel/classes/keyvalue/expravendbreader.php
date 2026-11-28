<?php
/**
 * File containing the expRavenDBReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads the collections of a RavenDB database for an import (exp:ravendb:import), over RavenDB's HTTP API.
 *
 * Every collection is a table (@hilo, the documents of RavenDB's identity ranges, is left out; @empty, the documents
 * of no collection, is the table empty). Its documents are read page by page in the collection's order; the
 * document's id (@metadata.@id) is the column doc_id, the primary key, and @metadata is left out. A secured server
 * (https) takes a client certificate: --cert and --cert-key, PEM files.
 *
 * @since 6.0.15
 * @package kernel
 */
class expRavenDBReader extends expKeyValueReader
{
    /** RavenDB's HTTP port (unsecured setups; a secured one is mostly 443) */
    const PORT = 8080;

    /** Documents a page */
    const PAGE_SIZE = 1024;

    /** @var expKeyValueHttp */
    protected $http;

    /** @var string */
    protected $database;

    /**
     * @param expKeyValueHttp $http
     * @param string $database
     * @param int $sampleSize
     * @throws RuntimeException when the database cannot be read
     */
    public function __construct( expKeyValueHttp $http, $database, $sampleSize = self::SAMPLE_SIZE )
    {
        $this->http = $http;
        $this->database = (string)$database;
        if ( $this->database === '' )
            throw new RuntimeException( 'Name the RavenDB database (--database)' );
        parent::__construct( 'ravendb://' . preg_replace( '#^https?://#', '', $http->url() ) . '/' . $this->database, $sampleSize );
        $this->stats();
    }

    public function name()
    {
        return 'ravendb';
    }

    public function format()
    {
        list( $status, $version ) = $this->http->json( 'GET', '/build/version' );
        if ( $status === 200 && is_array( $version ) )
            return 'RavenDB ' . ( isset( $version['FullVersion'] ) ? $version['FullVersion'] : ( isset( $version['ProductVersion'] ) ? $version['ProductVersion'] : '' ) );
        return 'RavenDB';
    }

    /** The path of the database */
    protected function path()
    {
        return '/databases/' . rawurlencode( $this->database );
    }

    /**
     * The collections and their counts.
     *
     * @return array name => documents
     */
    protected function stats()
    {
        list( $status, $stats ) = $this->http->json( 'GET', $this->path() . '/collections/stats' );
        if ( $status !== 200 || !is_array( $stats ) || !isset( $stats['Collections'] ) )
            throw new RuntimeException( "The RavenDB database {$this->database} cannot be read: " . expKeyValueHttp::reason( $status, $stats ) );
        return (array)$stats['Collections'];
    }

    public static function tableName( $group )
    {
        return parent::tableName( ltrim( (string)$group, '@' ) );
    }

    protected function groups()
    {
        $collections = array_values( array_filter( array_map( 'strval', array_keys( $this->stats() ) ), function ( $name ) {
            return strcasecmp( $name, '@hilo' ) !== 0;
        } ) );
        sort( $collections, SORT_STRING );
        return $collections;
    }

    protected function skipFields( $group )
    {
        return array( '@metadata' );
    }

    protected function records( $group, callable $each, $limit = null )
    {
        $count = 0;
        $start = 0;
        do
        {
            $size = $limit !== null ? min( self::PAGE_SIZE, $limit - $count ) : self::PAGE_SIZE;
            list( $status, $page ) = $this->http->json( 'GET', $this->path() . '/collections/docs?name=' . rawurlencode( $group ) . '&start=' . $start . '&pageSize=' . $size );
            if ( $status !== 200 || !is_array( $page ) || !isset( $page['Results'] ) )
                throw new RuntimeException( "The collection $group cannot be read: " . expKeyValueHttp::reason( $status, $page ) );
            $docs = (array)$page['Results'];
            foreach ( $docs as $doc )
            {
                if ( !is_array( $doc ) )
                    continue;
                $id = isset( $doc['@metadata']['@id'] ) ? (string)$doc['@metadata']['@id'] : ( isset( $doc['Id'] ) ? (string)$doc['Id'] : '' );
                unset( $doc['@metadata'] );
                $each( $id, $doc );
                $count++;
            }
            $start += count( $docs );
        }
        while ( count( $docs ) === $size && $size > 0 && ( $limit === null || $count < $limit ) );
        return $count;
    }
}
?>
