<?php
/**
 * File containing the expRethinkDBReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads the tables of a RethinkDB database for an import (exp:rethinkdb:import), over the driver protocol
 * (expRethinkDBClient).
 *
 * Every table is a table; its primary key (id unless the table was made with another) is the key column, and the
 * other columns are the fields of a sample of its documents. A table is read as one cursor, batch by batch. RethinkDB's
 * own types are written as the import takes them: a time as 'Y-m-d H:i:s' (UTC), binary data as base64, a geometry
 * as its GeoJSON.
 *
 * @since 6.0.15
 * @package kernel
 */
class expRethinkDBReader extends expKeyValueReader
{
    /** @var expRethinkDBClient */
    protected $client;

    /** @var string */
    protected $database;

    /** @var array table => primary key */
    protected $keys = array();

    /**
     * @param expRethinkDBClient $client
     * @param string $database
     * @param int $sampleSize
     * @throws RuntimeException when the database does not exist
     */
    public function __construct( expRethinkDBClient $client, $database, $sampleSize = self::SAMPLE_SIZE )
    {
        $this->client = $client;
        $this->database = (string)$database !== '' ? (string)$database : 'test';
        parent::__construct( 'rethinkdb://' . preg_replace( '#^(tcp|tls)://#', '', $client->target() ) . '/' . $this->database, $sampleSize );
        $databases = $client->run( array( expRethinkDBClient::TERM_DB_LIST, array() ) );
        if ( !in_array( $this->database, $databases, true ) )
            throw new RuntimeException( "RethinkDB has no database {$this->database}" . ( $databases ? ' (it has ' . implode( ', ', $databases ) . ')' : '' ) );
    }

    public function name()
    {
        return 'rethinkdb';
    }

    public function format()
    {
        try
        {
            $server = $this->client->server();
        }
        catch ( Throwable $e )
        {
            return '';
        }
        return isset( $server['server_version'] ) ? 'RethinkDB ' . $server['server_version'] : 'RethinkDB';
    }

    /** The term of a table */
    protected function term( $table )
    {
        return array( expRethinkDBClient::TERM_TABLE, array( array( expRethinkDBClient::TERM_DB, array( $this->database ) ), (string)$table ) );
    }

    protected function groups()
    {
        $tables = array_map( 'strval', $this->client->run( array( expRethinkDBClient::TERM_TABLE_LIST, array( array( expRethinkDBClient::TERM_DB, array( $this->database ) ) ) ) ) );
        sort( $tables, SORT_STRING );
        return $tables;
    }

    protected function keyColumn( $group )
    {
        if ( !isset( $this->keys[$group] ) )
        {
            $info = $this->client->run( array( expRethinkDBClient::TERM_INFO, array( $this->term( $group ) ) ) );
            $info = isset( $info[0] ) && is_array( $info[0] ) ? $info[0] : $info;
            $this->keys[$group] = isset( $info['primary_key'] ) && $info['primary_key'] !== '' ? (string)$info['primary_key'] : 'id';
        }
        return $this->keys[$group];
    }

    protected function records( $group, callable $each, $limit = null )
    {
        $key = $this->keyColumn( $group );
        $term = $this->term( $group );
        if ( $limit !== null )
            $term = array( expRethinkDBClient::TERM_LIMIT, array( $term, (int)$limit ) );
        $count = 0;
        $this->client->run( $term, array(), function ( $doc ) use ( $key, $each, &$count ) {
            if ( !is_array( $doc ) )
                return;
            $doc = self::convert( $doc );
            $each( array_key_exists( $key, $doc ) ? $doc[$key] : '', $doc );
            $count++;
        } );
        return $count;
    }

    /**
     * RethinkDB's types of a document's top-level fields as plain values (pure).
     *
     * @param array $doc
     * @return array
     */
    public static function convert( array $doc )
    {
        foreach ( $doc as $name => $value )
        {
            if ( !is_array( $value ) || !isset( $value['$reql_type$'] ) )
                continue;
            switch ( $value['$reql_type$'] )
            {
                case 'TIME':
                    $doc[$name] = isset( $value['epoch_time'] ) ? gmdate( 'Y-m-d H:i:s', (int)floor( (float)$value['epoch_time'] ) ) : null;
                    break;
                case 'BINARY':
                    $doc[$name] = isset( $value['data'] ) ? (string)$value['data'] : null;
                    break;
                case 'GEOMETRY':
                    unset( $value['$reql_type$'] );
                    $doc[$name] = $value;
                    break;
            }
        }
        return $doc;
    }
}
?>
