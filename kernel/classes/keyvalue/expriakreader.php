<?php
/**
 * File containing the expRiakReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads the buckets of a Riak KV bucket type for an import (exp:riak:import), over Riak's HTTP API (port 8098).
 *
 * Every bucket is a table (or the buckets named with --buckets, which spares Riak the listing of every bucket). Its
 * keys are listed (keys=true), sorted, and every object read: a JSON object gives its fields, any other value is the
 * column value (text, or base64 for binary data). An object with siblings (allow_mult) is read as its first sibling.
 * The key is the column doc_id, the primary key.
 *
 * Listing buckets and keys walks every key of the cluster; Riak advises against it on a busy production cluster, so
 * run the import against a quiet node or a copy.
 *
 * @since 6.0.15
 * @package kernel
 */
class expRiakReader extends expKeyValueReader
{
    /** Riak's HTTP port */
    const PORT = 8098;

    /** @var expKeyValueHttp */
    protected $http;

    /** @var string the bucket type */
    protected $type;

    /** @var string[]|null the buckets to read (null: every bucket of the type) */
    protected $buckets;

    /**
     * @param expKeyValueHttp $http
     * @param string $type the bucket type ('' : default)
     * @param string[]|null $buckets
     * @param int $sampleSize
     * @throws RuntimeException when Riak does not answer
     */
    public function __construct( expKeyValueHttp $http, $type = 'default', $buckets = null, $sampleSize = self::SAMPLE_SIZE )
    {
        $this->http = $http;
        $this->type = (string)$type !== '' ? (string)$type : 'default';
        $this->buckets = $buckets ? array_values( array_map( 'strval', $buckets ) ) : null;
        parent::__construct( 'riak://' . preg_replace( '#^https?://#', '', $http->url() ) . '/' . $this->type, $sampleSize );
        list( $status, $body ) = $http->raw( 'GET', '/ping' );
        if ( $status !== 200 )
            throw new RuntimeException( 'Riak does not answer at ' . $http->url() . ': ' . expKeyValueHttp::reason( $status, $body ) );
    }

    public function name()
    {
        return 'riak';
    }

    public function format()
    {
        list( $status, $stats ) = $this->http->json( 'GET', '/stats' );
        if ( $status === 200 && is_array( $stats ) && isset( $stats['riak_kv_version'] ) )
            return 'Riak KV ' . preg_replace( '/^riak_kv-/', '', (string)$stats['riak_kv_version'] );
        return 'Riak KV';
    }

    /** The path of a bucket */
    protected function bucketPath( $bucket )
    {
        return '/types/' . rawurlencode( $this->type ) . '/buckets/' . rawurlencode( (string)$bucket );
    }

    protected function groups()
    {
        if ( $this->buckets !== null )
            return $this->buckets;
        list( $status, $body ) = $this->http->json( 'GET', '/types/' . rawurlencode( $this->type ) . '/buckets?buckets=true' );
        if ( $status !== 200 || !is_array( $body ) || !isset( $body['buckets'] ) )
            throw new RuntimeException( "The buckets of the type {$this->type} cannot be listed: " . expKeyValueHttp::reason( $status, $body ) );
        $buckets = array_map( 'strval', (array)$body['buckets'] );
        sort( $buckets, SORT_STRING );
        return $buckets;
    }

    /** The keys of a bucket, sorted */
    protected function keys( $bucket )
    {
        list( $status, $body ) = $this->http->json( 'GET', $this->bucketPath( $bucket ) . '/keys?keys=true' );
        if ( $status !== 200 || !is_array( $body ) || !isset( $body['keys'] ) )
            throw new RuntimeException( "The keys of the bucket $bucket cannot be listed: " . expKeyValueHttp::reason( $status, $body ) );
        $keys = array_values( array_unique( array_map( 'strval', (array)$body['keys'] ) ) );
        sort( $keys, SORT_STRING );
        return $keys;
    }

    protected function records( $group, callable $each, $limit = null )
    {
        $count = 0;
        foreach ( $this->keys( $group ) as $key )
        {
            $doc = $this->object( $group, $key );
            if ( $doc === null )
                continue;
            $each( $key, $doc );
            if ( $limit !== null && ++$count >= $limit )
                return $count;
            if ( $limit === null )
                $count++;
        }
        return $count;
    }

    /**
     * One object as a document, or null when it is gone.
     *
     * @param string $bucket
     * @param string $key
     * @return array|null
     */
    public function object( $bucket, $key )
    {
        $path = $this->bucketPath( $bucket ) . '/keys/' . rawurlencode( (string)$key );
        list( $status, $raw, $type ) = $this->http->raw( 'GET', $path );
        if ( $status === 300 )
        {
            // siblings: the answer lists their vtags, the first is read
            $vtags = array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ), function ( $line ) { return $line !== '' && $line !== 'Siblings:'; } ) );
            if ( !$vtags )
                return null;
            list( $status, $raw, $type ) = $this->http->raw( 'GET', $path . '?vtag=' . rawurlencode( $vtags[0] ) );
        }
        if ( $status === 404 )
            return null;
        if ( $status !== 200 )
            throw new RuntimeException( "The object $bucket/$key cannot be read: " . expKeyValueHttp::reason( $status, $raw ) );
        return self::decode( $raw, $type );
    }

    /**
     * A value of a content type as a document (pure).
     *
     * @param string $raw
     * @param string $type
     * @return array
     */
    public static function decode( $raw, $type )
    {
        $type = strtolower( trim( explode( ';', (string)$type )[0] ) );
        if ( $type === 'application/json' || ( $raw !== '' && ( $raw[0] === '{' || $raw[0] === '[' ) ) )
        {
            $decoded = json_decode( $raw, true );
            if ( json_last_error() === JSON_ERROR_NONE )
                return self::document( $decoded, false );
        }
        if ( strncmp( $type, 'text/', 5 ) === 0 || mb_check_encoding( $raw, 'UTF-8' ) )
            return array( self::VALUE_COLUMN => (string)$raw );
        return array( self::VALUE_COLUMN => base64_encode( (string)$raw ) );
    }
}
?>
