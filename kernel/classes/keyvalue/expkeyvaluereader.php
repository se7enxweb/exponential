<?php
/**
 * File containing the expKeyValueReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The common part of the readers of the key-value and document stores that are import sources, not databases of a
 * site: Redis and Valkey (expRedisReader), Riak KV (expRiakReader), RethinkDB (expRethinkDBReader) and RavenDB
 * (expRavenDBReader). It speaks the vocabulary of the Access import's readers (expAccessReader), so the import engine
 * of exp:access:import (expAccessImport) makes the tables and copies the rows.
 *
 * A store names groups of records (a key prefix, a bucket, a table, a collection); every group becomes a table. A
 * record is a document (field => value): its fields become the columns, inferred from a sample of the group
 * (expCouchbaseReader::infer()), and its key becomes the column doc_id, the primary key (RethinkDB: the table's own
 * primary key column). A record that is no document (a plain string, a list) is one column, value.
 *
 * A subclass gives the groups (groups()) and the records of a group (records()).
 *
 * @since 6.0.15
 * @package kernel
 */
abstract class expKeyValueReader extends expAccessReader
{
    /** The records a table's columns are inferred from */
    const SAMPLE_SIZE = 500;

    /** The column of a record's key */
    const KEY_COLUMN = 'doc_id';

    /** The column of a record that is no document */
    const VALUE_COLUMN = 'value';

    /** @var int */
    protected $sampleSize = self::SAMPLE_SIZE;

    /** @var array|null table => group */
    protected $groups = null;

    /** @var array table => description */
    protected $tables = array();

    /**
     * The readers do not read a file: $source names the store (redis://host:6379/0 ...).
     *
     * @param string $source
     * @param int $sampleSize
     */
    public function __construct( $source, $sampleSize = self::SAMPLE_SIZE )
    {
        $this->file = (string)$source;
        $this->sampleSize = max( 1, (int)$sampleSize );
    }

    /**
     * The groups of the store (key prefixes, buckets, tables, collections), in a stable order.
     *
     * @return string[]
     */
    abstract protected function groups();

    /**
     * Calls $each( string $key, array $document ) for the records of a group, at most $limit of them (null: all).
     *
     * @param string $group
     * @param callable $each
     * @param int|null $limit
     * @return int the records read
     */
    abstract protected function records( $group, callable $each, $limit = null );

    /**
     * The column of a group's keys.
     *
     * @param string $group
     * @return string
     */
    protected function keyColumn( $group )
    {
        return self::KEY_COLUMN;
    }

    /**
     * The fields of a group's records that are no columns.
     *
     * @param string $group
     * @return string[]
     */
    protected function skipFields( $group )
    {
        return array();
    }

    /**
     * A table name of a group (pure): lower case letters, digits and _, starting with a letter; '' gives 'keys'.
     *
     * @param string $group
     * @return string
     */
    public static function tableName( $group )
    {
        $name = strtolower( preg_replace( '/[^A-Za-z0-9_]+/', '_', (string)$group ) );
        $name = trim( $name, '_' );
        if ( $name === '' )
            return 'keys';
        if ( !ctype_alpha( $name[0] ) )
            $name = 't_' . $name;
        return substr( $name, 0, 60 );
    }

    /**
     * A record as a document (pure): an array with string keys stays, a JSON object is decoded, anything else is the
     * one field value.
     *
     * @param mixed $value
     * @param bool $json whether a string may hold a JSON object
     * @return array
     */
    public static function document( $value, $json = true )
    {
        if ( is_array( $value ) && ( $value === array() || array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) )
            return $value;
        if ( $json && is_string( $value ) && $value !== '' && $value[0] === '{' )
        {
            $decoded = json_decode( $value, true );
            if ( is_array( $decoded ) && json_last_error() === JSON_ERROR_NONE )
                return $decoded;
        }
        if ( is_string( $value ) && $value !== '' && !mb_check_encoding( $value, 'UTF-8' ) )
            $value = base64_encode( $value );
        return array( self::VALUE_COLUMN => $value );
    }

    /**
     * Table => group, each table name once (a second group of the same name gets _2, _3 ...).
     *
     * @return array
     */
    protected function map()
    {
        if ( $this->groups !== null )
            return $this->groups;
        $this->groups = array();
        foreach ( $this->groups() as $group )
        {
            $name = $base = static::tableName( $group );
            for ( $i = 2; isset( $this->groups[$name] ); $i++ )
                $name = substr( $base, 0, 56 ) . '_' . $i;
            $this->groups[$name] = (string)$group;
        }
        return $this->groups;
    }

    /** @return string */
    protected function groupOf( $table )
    {
        $map = $this->map();
        if ( !isset( $map[$table] ) )
            throw new RuntimeException( "The source {$this->file} has no table '$table'" );
        return $map[$table];
    }

    public function tables()
    {
        return array_keys( $this->map() );
    }

    public function table( $table )
    {
        if ( isset( $this->tables[$table] ) )
            return $this->tables[$table];
        $group = $this->groupOf( $table );
        $key = $this->keyColumn( $group );
        $sample = array();
        $this->records( $group, function ( $id, array $doc ) use ( &$sample ) {
            $sample[] = $doc;
        }, $this->sampleSize );
        return $this->tables[$table] = expCouchbaseReader::infer( $sample, $key, $this->skipFields( $group ) );
    }

    public function rows( $table, callable $each )
    {
        $description = $this->table( $table );
        $group = $this->groupOf( $table );
        $key = $this->keyColumn( $group );
        return $this->records( $group, function ( $id, array $doc ) use ( $description, $key, $each ) {
            $row = array();
            foreach ( $description['fields'] as $name => $field )
            {
                if ( $name === $key )
                    $row[$name] = is_scalar( $id ) ? (string)$id : json_encode( $id, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
                else
                    $row[$name] = expCouchbaseReader::value( array_key_exists( $name, $doc ) ? $doc[$name] : null, $field['type'] );
            }
            $each( $row );
        } );
    }

    /**
     * The connection of an import command's options (pure apart from the settings and the secret): a data table
     * connection (--source, its engine one of $engines) or --server, --port, --database, --user, --secret.
     *
     * @param array $options the command's options
     * @param string[] $engines the engines the command reads
     * @return array server, port, database, user, password, options (the connection's options), identifier
     * @throws RuntimeException
     */
    public static function connection( array $options, array $engines )
    {
        if ( !empty( $options['source'] ) )
        {
            $c = expDataConnections::get( (string)$options['source'] );
            if ( $c === null )
                throw new RuntimeException( "There is no data table connection '{$options['source']}'." );
            if ( !in_array( $c['engine'], $engines, true ) )
                throw new RuntimeException( "The connection {$options['source']} is no " . implode( ' or ', $engines ) . " connection (engine {$c['engine']})" );
            $c['password'] = $c['secret'] !== '' ? (string)expSecrets::get( $c['secret'] ) : '';
            return $c;
        }
        if ( empty( $options['server'] ) )
            throw new RuntimeException( 'Name the source: --source=<connection>, or --server' );
        $options += array( 'port' => 0, 'database' => '', 'user' => '', 'secret' => '' );
        return array(
            'identifier' => '', 'engine' => $engines[0], 'server' => (string)$options['server'], 'port' => (int)$options['port'],
            'database' => (string)$options['database'], 'user' => (string)$options['user'],
            'password' => $options['secret'] !== '' ? (string)expSecrets::get( (string)$options['secret'] ) : '',
            'options' => array(),
        );
    }

    /**
     * The client settings of a connection's options (TLS, TLSCAFile, TLSVerifyPeer, TLSCertFile, TLSKeyFile).
     *
     * @param array $c a connection (connection())
     * @param array $options the command's options: tls, ca, cert, cert-key, verify-tls
     * @return array
     */
    public static function tlsSettings( array $c, array $options = array() )
    {
        $o = isset( $c['options'] ) ? $c['options'] : array();
        $on = function ( $v ) { return in_array( strtolower( trim( (string)$v ) ), array( '1', 'true', 'yes', 'enabled', 'on', 'require', 'required' ), true ); };
        $settings = array();
        if ( ( isset( $o['tls'] ) && $on( $o['tls'] ) ) || ( isset( $o['ssl'] ) && $on( $o['ssl'] ) ) || !empty( $options['tls'] ) )
            $settings['TLS'] = 'enabled';
        foreach ( array( 'TLSCAFile' => array( 'ssl_ca', 'ca' ), 'TLSCertFile' => array( 'ssl_cert', 'cert' ), 'TLSKeyFile' => array( 'ssl_key', 'cert-key' ) ) as $setting => $keys )
        {
            if ( !empty( $options[$keys[1]] ) )
                $settings[$setting] = (string)$options[$keys[1]];
            elseif ( !empty( $o[$keys[0]] ) )
                $settings[$setting] = (string)$o[$keys[0]];
        }
        if ( ( isset( $o['verify_tls'] ) && !$on( $o['verify_tls'] ) ) || ( isset( $options['verify-tls'] ) && !$on( $options['verify-tls'] ) ) )
            $settings['TLSVerifyPeer'] = 'disabled';
        try
        {
            $settings['ConnectTimeout'] = expDataConnections::connectTimeout();
        }
        catch ( Throwable $e )
        {
        }
        return $settings;
    }
}
?>
