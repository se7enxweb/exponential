<?php
/**
 * File containing the expGraphReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads a graph or multi-model database for an import (exp:neo4j:import, exp:neptune:import, exp:arangodb:import,
 * exp:surrealdb:import), in the vocabulary of the Access import's readers (expAccessReader), whose import engine
 * (expAccessImport) makes the tables and copies the rows.
 *
 * The tables are the graph's as it is (expGraphDocumentStore::nativeTables()):
 *
 *   a node label (Neo4j, Neptune), a document collection (ArangoDB), a table (SurrealDB)
 *       -> a table of doc_id (the node's or document's own id) and the properties
 *   a relationship type, an edge collection, a relation table
 *       -> a table of doc_id, from_id and to_id (the ids of the two ends) and the properties
 *
 * Table names are the source's in lower case letters, digits and _ (expCouchDBReader::tableName()); an edge table
 * whose name a node table has already gets the prefix rel_. The columns are inferred from a sample of each table's
 * rows (expCouchbaseReader::infer()): integers, numbers, booleans, text, nested values as JSON text. A table the
 * graph drivers made (expGraphDB) keeps its definition: its columns, types and key.
 *
 * Rows are read a page at a time in the order of their ids (SKIP and LIMIT: a very large label is read slower
 * towards its end).
 *
 * @since 6.0.15
 * @package kernel
 */
class expGraphReader extends expAccessReader
{
    /** The rows a table's columns are inferred from */
    const SAMPLE_SIZE = 500;

    /** Rows a page */
    const PAGE_SIZE = 1000;

    /** The columns of an edge's ends */
    const FROM_COLUMN = 'from_id';
    const TO_COLUMN = 'to_id';

    /** @var expGraphDocumentStore */
    protected $store;

    /** @var string */
    protected $database;

    /** @var string */
    protected $engine;

    /** @var int */
    protected $sampleSize;

    /** @var array|null table => array( name, kind ) of the source */
    protected $sources = null;

    /** @var array table => .dba definition (tables the driver made) */
    protected $definitions = array();

    /** @var array table => description */
    protected $tables = array();

    /**
     * @param expGraphDocumentStore $store
     * @param string $database
     * @param string $engine neo4j, neptune, arangodb, surrealdb
     * @param int $sampleSize
     * @throws RuntimeException when the database cannot be read
     */
    public function __construct( expGraphDocumentStore $store, $database, $engine, $sampleSize = self::SAMPLE_SIZE )
    {
        $this->store = $store;
        $this->database = (string)$database;
        $this->engine = (string)$engine;
        $this->sampleSize = max( 1, (int)$sampleSize );
        $this->file = $this->engine . '://' . preg_replace( '#^https?://#', '', $store->http()->base() ) . '/' . $this->database;
        if ( $store->serverVersion() === false )
            throw new RuntimeException( $store->LastError );
        $exists = $store->databaseExists( $this->database );
        if ( $exists === false )
            throw new RuntimeException( "{$this->engine} has no database {$this->database}" );
        if ( $exists === null )
            throw new RuntimeException( "The database {$this->database} cannot be read: " . $store->LastError );
        // the tables the graph drivers made: their definitions (rows of exp_couchdb_schema)
        $docs = $store->select( $this->database, expCouchDBDB::SCHEMA_TABLE, array(), null, null, 0, 100000 );
        foreach ( is_array( $docs ) ? $docs : array() as $doc )
            if ( isset( $doc['name'], $doc['definition'] ) && is_array( $doc['definition'] ) )
                $this->definitions[expCouchDBReader::tableName( $doc['name'] )] = $doc['definition'];
    }

    public function name()
    {
        return $this->engine;
    }

    public function format()
    {
        $version = $this->store->serverVersion();
        return $this->store->product() . ( $version ? ' ' . $version : '' );
    }

    /** The source of each table: table => array( name, kind ) */
    protected function sources()
    {
        if ( $this->sources !== null )
            return $this->sources;
        $native = $this->store->nativeTables( $this->database );
        if ( $native === false )
            throw new RuntimeException( "The tables of {$this->database} cannot be read: " . $this->store->LastError );
        $this->sources = array();
        foreach ( $native as $source )
        {
            if ( $source['kind'] !== 'node' )
                continue;
            $this->sources[expCouchDBReader::tableName( $source['name'] )] = $source;
        }
        foreach ( $native as $source )
        {
            if ( $source['kind'] !== 'edge' )
                continue;
            $name = expCouchDBReader::tableName( $source['name'] );
            if ( isset( $this->sources[$name] ) )
                $name = substr( 'rel_' . $name, 0, 60 );
            $this->sources[$name] = $source;
        }
        return $this->sources;
    }

    public function tables()
    {
        return array_keys( $this->sources() );
    }

    /** The source of a table */
    protected function sourceOf( $table )
    {
        $sources = $this->sources();
        if ( !isset( $sources[$table] ) )
            throw new RuntimeException( "The database {$this->database} has no table '$table'" );
        return $sources[$table];
    }

    /**
     * A native row as a document (pure): doc_id, from_id and to_id (edges), the properties.
     *
     * @param array $row array( id, from, to, props )
     * @param bool $edge
     * @return array
     */
    public static function documentOf( array $row, $edge )
    {
        $doc = array( expCouchbaseReader::KEY_COLUMN => (string)$row['id'] );
        if ( $edge )
        {
            $doc[self::FROM_COLUMN] = $row['from'];
            $doc[self::TO_COLUMN] = $row['to'];
        }
        foreach ( (array)$row['props'] as $name => $value )
            if ( !isset( $doc[$name] ) )
                $doc[$name] = $value;
        return $doc;
    }

    public function table( $table )
    {
        if ( isset( $this->tables[$table] ) )
            return $this->tables[$table];
        $source = $this->sourceOf( $table );
        if ( isset( $this->definitions[$table] ) && $source['kind'] === 'node' )
            return $this->tables[$table] = expCouchbaseReader::fromDefinition( $this->definitions[$table] );
        $rows = $this->store->nativeRows( $this->database, $source, 0, $this->sampleSize );
        if ( $rows === false )
            throw new RuntimeException( "The rows of $table cannot be read: " . $this->store->LastError );
        $edge = $source['kind'] === 'edge';
        $sample = array();
        foreach ( $rows as $row )
            $sample[] = self::documentOf( $row, $edge );
        $description = expCouchbaseReader::infer( $sample, expCouchbaseReader::KEY_COLUMN, expGraphDocumentStore::SYSTEM_FIELDS );
        if ( $edge )
        {
            // the ends first, after the key, and always text
            $fields = array( expCouchbaseReader::KEY_COLUMN => $description['fields'][expCouchbaseReader::KEY_COLUMN] );
            foreach ( array( self::FROM_COLUMN, self::TO_COLUMN ) as $column )
                $fields[$column] = array( 'type' => 'text', 'length' => 255, 'scale' => 0, 'not_null' => false, 'auto' => false );
            $description['fields'] = $fields + $description['fields'];
            $description['indexes'] = array( $table . '_from' => array( 'unique' => false, 'fields' => array( self::FROM_COLUMN ) ),
                                             $table . '_to' => array( 'unique' => false, 'fields' => array( self::TO_COLUMN ) ) );
        }
        return $this->tables[$table] = $description;
    }

    public function rows( $table, callable $each )
    {
        $description = $this->table( $table );
        $source = $this->sourceOf( $table );
        $edge = $source['kind'] === 'edge';
        $driver = isset( $this->definitions[$table] ) && !$edge;
        $count = 0;
        $skip = 0;
        do
        {
            $page = $this->store->nativeRows( $this->database, $source, $skip, self::PAGE_SIZE );
            if ( $page === false )
                throw new RuntimeException( "The rows of $table cannot be read: " . $this->store->LastError );
            foreach ( $page as $native )
            {
                $doc = $driver ? (array)$native['props'] : self::documentOf( $native, $edge );
                $row = array();
                foreach ( $description['fields'] as $name => $field )
                    $row[$name] = expCouchbaseReader::value( array_key_exists( $name, $doc ) ? $doc[$name] : null, $field['type'] );
                $each( $row );
                $count++;
            }
            $skip += count( $page );
        }
        while ( count( $page ) === self::PAGE_SIZE );
        return $count;
    }
}
?>
