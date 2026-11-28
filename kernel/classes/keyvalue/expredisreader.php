<?php
/**
 * File containing the expRedisReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads the keys of a Redis or Valkey database for an import (exp:redis:import, exp:valkey:import).
 *
 * The keys are walked with SCAN (never KEYS), matching a pattern (--pattern, * by default). A key's table is its
 * first segment or segments: user:1001 and user:1002 make the table user, with --depth=2 shop:order:17 makes
 * shop_order; a key without the separator goes to the table keys. A record by the key's type:
 *
 * - hash: its fields are the columns (HGETALL);
 * - string: a JSON object gives its fields, anything else is the column value;
 * - JSON (the RedisJSON / valkey-json module): the document's fields;
 * - list, set, sorted set, stream: the column value, as JSON (a sorted set as member => score).
 *
 * The key is the column doc_id, the primary key. Keys that expire are read as they are at the moment of reading.
 *
 * @since 6.0.15
 * @package kernel
 */
class expRedisReader extends expKeyValueReader
{
    /** Keys a SCAN step asks for, and the batch of a pipeline */
    const BATCH = 500;

    /** @var expRedisClient */
    protected $client;

    /** @var string */
    protected $pattern;

    /** @var string */
    protected $separator;

    /** @var int */
    protected $depth;

    /** @var string redis or valkey */
    protected $product;

    /**
     * @param expRedisClient $client
     * @param string $pattern a SCAN MATCH pattern
     * @param string $separator what separates the segments of a key ('' : every key in the table keys)
     * @param int $depth the segments that name the table
     * @param int $sampleSize
     * @param string $product redis or valkey (the name of the source)
     */
    public function __construct( expRedisClient $client, $pattern = '*', $separator = ':', $depth = 1, $sampleSize = self::SAMPLE_SIZE, $product = 'redis' )
    {
        $this->client = $client;
        $this->pattern = (string)$pattern !== '' ? (string)$pattern : '*';
        $this->separator = (string)$separator;
        $this->depth = max( 1, (int)$depth );
        $this->product = $product === 'valkey' ? 'valkey' : 'redis';
        $target = preg_replace( '#^(tcp|tls)://#', '', $client->target() );
        parent::__construct( $this->product . '://' . $target . '/' . $client->database(), $sampleSize );
        // the server answers, or the import stops here
        $client->command( 'PING' );
    }

    public function name()
    {
        return $this->product;
    }

    public function format()
    {
        try
        {
            $info = expRedisClient::info( $this->client->command( 'INFO', 'server' ) );
        }
        catch ( Throwable $e )
        {
            return '';
        }
        if ( isset( $info['valkey_version'] ) )
            return 'Valkey ' . $info['valkey_version'];
        if ( isset( $info['server_name'] ) && strtolower( $info['server_name'] ) === 'valkey' && isset( $info['redis_version'] ) )
            return 'Valkey (Redis ' . $info['redis_version'] . ')';
        return isset( $info['redis_version'] ) ? 'Redis ' . $info['redis_version'] : '';
    }

    /**
     * The group of a key (pure): its first $depth segments, '' when it has fewer separators than that.
     *
     * @param string $key
     * @param string $separator
     * @param int $depth
     * @return string
     */
    public static function groupOfKey( $key, $separator = ':', $depth = 1 )
    {
        if ( $separator === '' )
            return '';
        $parts = explode( $separator, (string)$key );
        if ( count( $parts ) <= $depth )
            return '';
        return implode( $separator, array_slice( $parts, 0, $depth ) );
    }

    /**
     * A text matched literally by a SCAN pattern (pure).
     *
     * @param string $text
     * @return string
     */
    public static function globEscape( $text )
    {
        return preg_replace( '/([*?\[\]\\\\])/', '\\\\$1', (string)$text );
    }

    /**
     * Calls $each( array $keys ) for the keys matching a pattern, a SCAN step at a time.
     *
     * @param string $pattern
     * @param callable $each returns false to stop
     */
    protected function scan( $pattern, callable $each )
    {
        $cursor = '0';
        do
        {
            $reply = $this->client->command( 'SCAN', $cursor, 'MATCH', $pattern, 'COUNT', (string)self::BATCH );
            if ( !is_array( $reply ) || count( $reply ) !== 2 )
                throw new RuntimeException( 'Redis: SCAN gave no cursor' );
            $cursor = (string)$reply[0];
            if ( $reply[1] && $each( array_map( 'strval', (array)$reply[1] ) ) === false )
                return;
        }
        while ( $cursor !== '0' );
    }

    protected function groups()
    {
        $groups = array();
        $this->scan( $this->pattern, function ( array $keys ) use ( &$groups ) {
            foreach ( $keys as $key )
                $groups[self::groupOfKey( $key, $this->separator, $this->depth )] = true;
        } );
        $groups = array_keys( $groups );
        $groups = array_map( 'strval', $groups );
        sort( $groups, SORT_STRING );
        return $groups;
    }

    protected function records( $group, callable $each, $limit = null )
    {
        // a group's own keys only: the pattern narrowed to its prefix when the pattern is the default one
        $pattern = $this->pattern;
        if ( $group !== '' && $pattern === '*' )
            $pattern = self::globEscape( $group . $this->separator ) . '*';
        $seen = array();
        $count = 0;
        $this->scan( $pattern, function ( array $keys ) use ( $group, $each, $limit, &$seen, &$count ) {
            $mine = array();
            foreach ( $keys as $key )
                if ( !isset( $seen[$key] ) && self::groupOfKey( $key, $this->separator, $this->depth ) === $group )
                {
                    $seen[$key] = true;
                    $mine[] = $key;
                }
            if ( $limit !== null )
                $mine = array_slice( $mine, 0, $limit - $count );
            foreach ( $this->fetch( $mine ) as $key => $doc )
            {
                $each( $key, $doc );
                $count++;
            }
            return $limit === null || $count < $limit;
        } );
        return $count;
    }

    /**
     * The records of keys, two round trips: their types, then their values.
     *
     * @param string[] $keys
     * @return array key => document (keys gone meanwhile or of a type that is not read are left out)
     */
    public function fetch( array $keys )
    {
        if ( !$keys )
            return array();
        $types = $this->client->pipeline( array_map( function ( $key ) { return array( 'TYPE', $key ); }, $keys ) );
        $commands = array();
        foreach ( $keys as $i => $key )
        {
            $type = is_string( $types[$i] ) ? strtolower( $types[$i] ) : 'none';
            switch ( $type )
            {
                case 'hash': $commands[$key] = array( 'HGETALL', $key ); break;
                case 'string': $commands[$key] = array( 'GET', $key ); break;
                case 'rejson-rl': $commands[$key] = array( 'JSON.GET', $key, '$' ); break;
                case 'list': $commands[$key] = array( 'LRANGE', $key, '0', '-1' ); break;
                case 'set': $commands[$key] = array( 'SMEMBERS', $key ); break;
                case 'zset': $commands[$key] = array( 'ZRANGE', $key, '0', '-1', 'WITHSCORES' ); break;
                case 'stream': $commands[$key] = array( 'XRANGE', $key, '-', '+' ); break;
            }
        }
        $replies = $this->client->pipeline( array_values( $commands ) );
        $docs = array();
        $i = 0;
        foreach ( $commands as $key => $command )
        {
            $reply = $replies[$i++];
            if ( $reply instanceof expRedisError || $reply === null )
                continue;
            $docs[(string)$key] = self::toDocument( $command[0], $reply );
        }
        return $docs;
    }

    /**
     * A reply as a document (pure).
     *
     * @param string $command the command that read it
     * @param mixed $reply
     * @return array
     */
    public static function toDocument( $command, $reply )
    {
        switch ( $command )
        {
            case 'HGETALL':
                $doc = array();
                foreach ( expRedisClient::pairs( $reply ) as $field => $value )
                    $doc[$field] = self::scalar( $value );
                return $doc;
            case 'GET':
                return self::document( $reply );
            case 'JSON.GET':
                $decoded = json_decode( (string)$reply, true );
                // JSON.GET key $ gives the matches as a list: the document is its first
                if ( is_array( $decoded ) && array_keys( $decoded ) === array( 0 ) )
                    $decoded = $decoded[0];
                return is_array( $decoded ) && $decoded !== array() && array_keys( $decoded ) !== range( 0, count( $decoded ) - 1 ) ? $decoded : array( self::VALUE_COLUMN => $decoded );
            case 'SMEMBERS':
                $members = array_map( 'strval', (array)$reply );
                sort( $members, SORT_STRING );
                return array( self::VALUE_COLUMN => $members );
            case 'ZRANGE':
                $scores = array();
                foreach ( expRedisClient::pairs( $reply ) as $member => $score )
                    $scores[$member] = is_numeric( $score ) ? $score + 0 : $score;
                return array( self::VALUE_COLUMN => $scores );
            case 'XRANGE':
                $entries = array();
                foreach ( (array)$reply as $entry )
                    if ( is_array( $entry ) && count( $entry ) === 2 )
                        $entries[] = array( 'id' => $entry[0], 'fields' => expRedisClient::pairs( $entry[1] ) );
                return array( self::VALUE_COLUMN => $entries );
        }
        return array( self::VALUE_COLUMN => $reply );
    }

    /**
     * A hash field's text as the value it holds (pure): integers and numbers as numbers, the rest as text. Redis keeps
     * only text, so this is what lets the columns of a hash be typed.
     *
     * @param mixed $value
     * @return mixed
     */
    public static function scalar( $value )
    {
        if ( !is_string( $value ) )
            return $value;
        if ( preg_match( '/^-?(0|[1-9][0-9]{0,17})$/', $value ) )
            return (int)$value;
        if ( preg_match( '/^-?(0|[1-9][0-9]*)\.[0-9]+$/', $value ) && strlen( $value ) < 20 )
            return (float)$value;
        if ( !mb_check_encoding( $value, 'UTF-8' ) )
            return base64_encode( $value );
        return $value;
    }
}
?>
