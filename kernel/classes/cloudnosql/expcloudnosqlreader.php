<?php
/**
 * File containing the expCloudNoSQLReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * What the readers of the cloud document databases share (Amazon DynamoDB, Google Firestore, Google Cloud Datastore,
 * Azure Cosmos DB), in the vocabulary of the Access import's readers (expAccessReader), whose import engine
 * (expAccessImport) makes the tables and copies the rows; doc/eng-us/features/6.0/cloud-nosql-import.md.
 *
 * Each collection of the source (a DynamoDB table, a Firestore collection, a Datastore kind, a Cosmos DB container)
 * becomes one table. Its columns are the top-level fields of a sample of its documents, typed as the Couchbase import
 * types them (expCouchbaseReader::infer()), plus the document's key: doc_id, unless the source has key attributes of
 * its own (DynamoDB). Nested values (maps, arrays) become JSON text. A field a later document has but the sample had
 * not is left out (raise --sample).
 *
 * A reader implements collections() and scan(); the rest is here.
 *
 * @since 6.0.15
 * @package kernel
 */
abstract class expCloudNoSQLReader extends expAccessReader
{
    /** The documents a table's columns are inferred from */
    const SAMPLE_SIZE = 500;

    /** Documents a page */
    const PAGE_SIZE = 1000;

    /** The column of a document's key */
    const KEY_COLUMN = 'doc_id';

    /** @var expCloudNoSQLHttp */
    protected $http;

    /** @var int */
    protected $sampleSize;

    /** @var array|null table => the collection's name at the source */
    protected $names = null;

    /** @var array table => description */
    protected $tables = array();

    /**
     * The collections of the source, by their names there.
     *
     * @return string[]
     * @throws RuntimeException
     */
    abstract protected function collections();

    /**
     * Calls $each( string $key, array $document ) for the documents of a collection, a page at a time.
     *
     * @param string $collection
     * @param callable $each
     * @param int|null $limit at most this many
     * @return int the documents read
     * @throws RuntimeException
     */
    abstract protected function scan( $collection, callable $each, $limit = null );

    /**
     * The key columns of a collection, when the source has key attributes of its own (null: doc_id).
     *
     * @param string $collection
     * @return string[]|null
     */
    protected function keyAttributes( $collection )
    {
        return null;
    }

    /**
     * The fields of the source itself, never columns.
     *
     * @return string[]
     */
    protected function systemFields()
    {
        return array();
    }

    /**
     * @param expCloudNoSQLHttp $http
     * @param string $file the source as a URL-like name (dynamodb://..., never a secret)
     * @param int $sampleSize
     */
    public function __construct( expCloudNoSQLHttp $http, $file, $sampleSize = self::SAMPLE_SIZE )
    {
        // no file: the parent's constructor is not called
        $this->http = $http;
        $this->file = (string)$file;
        $this->sampleSize = max( 1, (int)$sampleSize );
    }

    /** @return expCloudNoSQLHttp */
    public function http()
    {
        return $this->http;
    }

    /**
     * The tables and the collections they come from.
     *
     * @return array table => collection
     */
    public function names()
    {
        if ( $this->names !== null )
            return $this->names;
        $this->names = array();
        $collections = $this->collections();
        sort( $collections, SORT_STRING );
        foreach ( $collections as $collection )
        {
            $table = expCouchDBReader::tableName( $collection );
            $base = $table;
            for ( $i = 2; isset( $this->names[$table] ); $i++ )
                $table = substr( $base, 0, 56 ) . '_' . $i;
            $this->names[$table] = (string)$collection;
        }
        return $this->names;
    }

    public function tables()
    {
        return array_keys( $this->names() );
    }

    /**
     * The collection of a table.
     *
     * @param string $table
     * @return string
     * @throws RuntimeException
     */
    protected function collectionOf( $table )
    {
        $names = $this->names();
        if ( !isset( $names[$table] ) )
            throw new RuntimeException( "The source {$this->file} has no table '$table'" );
        return $names[$table];
    }

    public function table( $table )
    {
        if ( isset( $this->tables[$table] ) )
            return $this->tables[$table];
        $collection = $this->collectionOf( $table );
        $sample = array();
        $this->scan( $collection, function ( $key, array $doc ) use ( &$sample ) {
            $sample[] = $doc;
        }, $this->sampleSize );
        return $this->tables[$table] = self::describe( $sample, $this->keyAttributes( $collection ), $this->systemFields() );
    }

    /**
     * A table's description from a sample (pure): doc_id first, or the key attributes, then the fields.
     *
     * @param array[] $sample
     * @param string[]|null $keyAttributes
     * @param string[] $skip
     * @return array fields, primary, indexes
     */
    public static function describe( array $sample, $keyAttributes = null, array $skip = array() )
    {
        if ( !$keyAttributes )
            return expCouchbaseReader::infer( $sample, self::KEY_COLUMN, array_merge( $skip, array( self::KEY_COLUMN ) ) );
        $description = expCouchbaseReader::infer( $sample, null, $skip );
        $fields = array();
        foreach ( $keyAttributes as $name )
        {
            $field = isset( $description['fields'][$name] ) ? $description['fields'][$name] : array( 'type' => 'text', 'length' => 255, 'scale' => 0, 'not_null' => true, 'auto' => false );
            // a key is never long text nor JSON
            if ( $field['type'] === 'memo' || $field['type'] === 'boolean' )
                $field = array( 'type' => 'text', 'length' => 255, 'scale' => 0, 'not_null' => true, 'auto' => false );
            $field['not_null'] = true;
            $fields[$name] = $field;
        }
        $description['fields'] = $fields + $description['fields'];
        $description['primary'] = array_values( $keyAttributes );
        return $description;
    }

    public function rows( $table, callable $each )
    {
        $description = $this->table( $table );
        $collection = $this->collectionOf( $table );
        $keyed = in_array( self::KEY_COLUMN, $description['primary'], true );
        return $this->scan( $collection, function ( $key, array $doc ) use ( $description, $keyed, $each ) {
            $row = array();
            foreach ( $description['fields'] as $name => $field )
                $row[$name] = $name === self::KEY_COLUMN && $keyed ? (string)$key
                                                                     : expCouchbaseReader::value( array_key_exists( $name, $doc ) ? $doc[$name] : null, $field['type'] );
            $each( $row );
        } );
    }

    /**
     * The request's error as text, with the source.
     *
     * @param string $what
     * @param int $status
     * @param mixed $body
     * @return RuntimeException
     */
    protected function failure( $what, $status, $body )
    {
        return new RuntimeException( "$what ({$this->file}): " . expCloudNoSQLHttp::reason( $status, $body ) );
    }
}
?>
