<?php
/**
 * File containing the expGraphDocumentStore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The part of CouchDB's HTTP API the CouchDB driver (expCouchDBDB) uses, answered by a graph or multi-model
 * database: the transport of the graph drivers (expGraphDB). The driver keeps its tables as documents, reads them by
 * id, by an id range or by fields compared with =, and writes them with the revision they were read at; a store
 * does the same in its own database:
 *
 *   Neo4j, Amazon Neptune   a row is a node labelled ExpDoc and with its table (openCypher, expCypherStore)
 *   ArangoDB                a row is a document of the collection named like its table (AQL, expArangoDBStore)
 *   SurrealDB               a row is a record of the table of that name (SurrealQL, expSurrealDBStore)
 *
 * Every row keeps the driver's id and revision ("table:key", "3-…") in the fields a store names (_id/_rev on
 * nodes, exp_id/exp_rev elsewhere); a write with a revision that is no longer the row's is a conflict, as with
 * CouchDB. The endpoints answered:
 *
 *   GET /                         the server and its version
 *   GET /_all_dbs                 the databases
 *   GET|PUT|DELETE /{db}          a database: read, make, drop
 *   POST /{db}/_find              rows by = conditions (Mango's selector with exp_table and $and), bookmark = offset
 *   GET /{db}/_all_docs           rows by id range (startkey, endkey, skip, limit), in the order of their ids
 *   POST /{db}/_all_docs          rows by id (keys)
 *   GET|PUT|DELETE /{db}/{id}     one row
 *   POST /{db}/_bulk_docs         writes: new rows, changes and deletions, each with its revision
 *   POST|GET|DELETE /{db}/_index  indexes: the stores make their own (on the id, the table), so these do nothing
 *
 * The same stores read graphs nobody made with the driver for the imports (expGraphReader): nodeTables(),
 * nativeRows().
 *
 * @since 6.0.15
 * @package lib
 */
abstract class expGraphDocumentStore
{
    /** The fields of a row that are the driver's, never columns */
    const SYSTEM_FIELDS = array( '_id', '_rev', '_json', 'exp_id', 'exp_rev', 'exp_table', 'exp_db' );

    /** @var expGraphHttp */
    protected $http;

    /** @var array the settings */
    protected $settings;

    /** @var string the last error */
    public $LastError = '';

    /** @var array the databases prepared (indexes made) in this request */
    protected $prepared = array();

    /**
     * @param expGraphHttp $http
     * @param array $settings
     */
    public function __construct( expGraphHttp $http, array $settings = array() )
    {
        $this->http = $http;
        $this->settings = $settings;
    }

    /** @return expGraphHttp */
    public function http()
    {
        return $this->http;
    }

    /** The product's name (Neo4j, ArangoDB ...) */
    abstract public function product();

    /** The server's version, or false (LastError) */
    abstract public function serverVersion();

    /** The databases, or false */
    abstract public function listDatabases();

    /** Whether a database exists; null when that cannot be told (LastError) */
    abstract public function databaseExists( $db );

    /** Makes a database (true when it exists after) */
    abstract public function createDatabase( $db );

    /** Drops a database (true when it is gone after) */
    abstract public function dropDatabase( $db );

    /**
     * Rows in the order of their ids.
     *
     * @param string $db
     * @param string|null $table null: every table (an id range only)
     * @param array[] $conditions array( field, value ) pairs compared with =
     * @param string|null $start the first id (inclusive)
     * @param string|null $end the last id (inclusive)
     * @param int $skip
     * @param int $limit
     * @return array[]|false the documents (_id, _rev, exp_table, the fields)
     */
    abstract public function select( $db, $table, array $conditions, $start, $end, $skip, $limit );

    /**
     * Rows by id.
     *
     * @param string $db
     * @param string[] $ids
     * @return array|false id => document (missing ids left out)
     */
    abstract public function byIds( $db, array $ids );

    /**
     * Writes; each operation is array( op (create, update, delete), id, table, rev (the revision read, for update
     * and delete), newrev, doc (the fields, without _id and _rev) ).
     *
     * @param string $db
     * @param array[] $ops
     * @return array[]|false per operation array( ok => true, rev ) or array( error => conflict|not_found|..., reason )
     */
    abstract public function write( $db, array $ops );

    /**
     * The tables of a graph as it is (for the imports): its node labels or collections, its edge types.
     *
     * @param string $db
     * @return array[]|false array( name (the source's), kind (node or edge) )
     */
    abstract public function nativeTables( $db );

    /**
     * A page of a native table (pure data): array( id, from, to (edges), props ).
     *
     * @param string $db
     * @param array $table from nativeTables()
     * @param int $skip
     * @param int $limit
     * @return array[]|false
     */
    abstract public function nativeRows( $db, array $table, $skip, $limit );

    /**
     * Makes the store's indexes of a database once per request (the id, the table); nothing by default.
     *
     * @param string $db
     * @return bool
     */
    protected function prepare( $db )
    {
        return true;
    }

    // ------------------------------------------------------------------ CouchDB's API

    /**
     * Answers a request of CouchDB's API (the transport of expCouchDBClient).
     *
     * @param string $method
     * @param string $path
     * @param mixed $body
     * @return array( int status, mixed decoded body )
     */
    public function __invoke( $method, $path, $body = null )
    {
        $this->LastError = '';
        $query = array();
        $q = strpos( $path, '?' );
        if ( $q !== false )
        {
            parse_str( substr( $path, $q + 1 ), $query );
            $path = substr( $path, 0, $q );
        }
        $parts = array_values( array_filter( explode( '/', $path ), 'strlen' ) );
        $parts = array_map( 'rawurldecode', $parts );
        try
        {
            if ( !$parts )
            {
                $version = $this->serverVersion();
                if ( $version === false )
                    return array( 0, array( 'error' => 'unreachable', 'reason' => $this->LastError ) );
                return array( 200, array( 'couchdb' => 'Welcome', 'version' => (string)$version, 'vendor' => array( 'name' => $this->product() ) ) );
            }
            if ( $parts[0] === '_all_dbs' )
            {
                $list = $this->listDatabases();
                return $list === false ? $this->error() : array( 200, array_values( $list ) );
            }
            $db = $parts[0];
            if ( count( $parts ) === 1 )
                return $this->database( $method, $db );
            $rest = $parts[1];
            if ( $rest === '_find' && $method === 'POST' )
                return $this->find( $db, (array)$body );
            if ( $rest === '_all_docs' )
                return $this->allDocs( $db, $query, $method === 'POST' && isset( $body['keys'] ) ? (array)$body['keys'] : null );
            if ( $rest === '_bulk_docs' && $method === 'POST' )
            {
                $docs = isset( $body['docs'] ) ? (array)$body['docs'] : array();
                $results = $this->bulk( $db, $docs );
                return $results === false ? $this->error() : array( 201, $results );
            }
            if ( $rest === '_index' )
                return $method === 'GET' ? array( 200, array( 'total_rows' => 0, 'indexes' => array() ) ) : array( 200, array( 'result' => 'exists', 'ok' => true ) );
            // one document: its id may hold "/" (the rest of the path)
            $id = implode( '/', array_slice( $parts, 1 ) );
            return $this->document( $method, $db, $id, $body, $query );
        }
        catch ( Throwable $e )
        {
            $this->LastError = $e->getMessage();
            return $this->error();
        }
    }

    /** The answer of a failure (LastError) */
    protected function error( $status = 500 )
    {
        return array( $status, array( 'error' => 'graph_store', 'reason' => $this->LastError !== '' ? $this->LastError : 'unknown error' ) );
    }

    protected function database( $method, $db )
    {
        if ( $method === 'GET' || $method === 'HEAD' )
        {
            $exists = $this->databaseExists( $db );
            if ( $exists === null )
                return $this->error();
            return $exists ? array( 200, array( 'db_name' => $db ) ) : array( 404, array( 'error' => 'not_found', 'reason' => 'Database does not exist.' ) );
        }
        if ( $method === 'PUT' )
        {
            $exists = $this->databaseExists( $db );
            if ( $exists )
                return array( 412, array( 'error' => 'file_exists', 'reason' => 'The database could not be created, the file already exists.' ) );
            return $this->createDatabase( $db ) ? array( 201, array( 'ok' => true ) ) : $this->error();
        }
        if ( $method === 'DELETE' )
        {
            $exists = $this->databaseExists( $db );
            if ( $exists === false )
                return array( 404, array( 'error' => 'not_found', 'reason' => 'Database does not exist.' ) );
            return $this->dropDatabase( $db ) ? array( 200, array( 'ok' => true ) ) : $this->error();
        }
        return array( 405, array( 'error' => 'method_not_allowed', 'reason' => $method ) );
    }

    /**
     * The = conditions of a Mango selector (pure): array( table or null, array( array( field, value ) ... ), bool
     * whether the selector holds nothing else ).
     *
     * @param array $selector
     * @return array
     */
    public static function conditions( array $selector )
    {
        $table = null;
        $pairs = array();
        $exact = true;
        $walk = function ( array $selector ) use ( &$walk, &$table, &$pairs, &$exact ) {
            foreach ( $selector as $field => $value )
            {
                if ( $field === '$and' && is_array( $value ) )
                {
                    foreach ( $value as $part )
                        if ( is_array( $part ) )
                            $walk( $part );
                    continue;
                }
                if ( is_array( $value ) || is_object( $value ) || ( is_string( $field ) && $field !== '' && $field[0] === '$' ) )
                {
                    $exact = false;
                    continue;
                }
                if ( $field === 'exp_table' && $table === null )
                    $table = (string)$value;
                elseif ( $field === 'exp_table' && $table !== (string)$value )
                    $pairs[] = array( 'exp_table', $value );
                else
                    $pairs[] = array( (string)$field, $value );
            }
        };
        $walk( $selector );
        return array( $table, $pairs, $exact );
    }

    protected function find( $db, array $request )
    {
        $selector = isset( $request['selector'] ) ? (array)$request['selector'] : array();
        list( $table, $pairs, $exact ) = self::conditions( $selector );
        $limit = isset( $request['limit'] ) ? max( 0, (int)$request['limit'] ) : 25;
        $offset = isset( $request['bookmark'] ) && ctype_digit( (string)$request['bookmark'] ) ? (int)$request['bookmark'] : 0;
        if ( !$this->prepare( $db ) )
            return $this->error();
        // a selector of more than = is filtered here, over every row of the = conditions, then paged
        $docs = $exact ? $this->select( $db, $table, $pairs, null, null, $offset, $limit ) : $this->select( $db, $table, $pairs, null, null, 0, 1000000 );
        if ( $docs === false )
            return $this->error();
        if ( !$exact )
            $docs = array_slice( array_values( array_filter( $docs, function ( $doc ) use ( $selector ) { return self::matchesSelector( $doc, $selector ); } ) ), $offset, $limit );
        return array( 200, array( 'docs' => $docs, 'bookmark' => (string)( $offset + $limit ) ) );
    }

    /**
     * Whether a document matches a selector of =, $and, $eq, $gt, $gte, $lt, $lte, $ne, $in (pure).
     */
    public static function matchesSelector( array $doc, array $selector )
    {
        foreach ( $selector as $field => $value )
        {
            if ( $field === '$and' )
            {
                foreach ( (array)$value as $part )
                    if ( !self::matchesSelector( $doc, (array)$part ) )
                        return false;
                continue;
            }
            $have = array_key_exists( $field, $doc ) ? $doc[$field] : null;
            if ( !is_array( $value ) )
            {
                if ( !array_key_exists( $field, $doc ) || $have !== $value )
                    return false;
                continue;
            }
            foreach ( $value as $op => $operand )
            {
                switch ( $op )
                {
                    case '$eq': $ok = $have === $operand; break;
                    case '$ne': $ok = $have !== $operand; break;
                    case '$gt': $ok = $have !== null && $have > $operand; break;
                    case '$gte': $ok = $have !== null && $have >= $operand; break;
                    case '$lt': $ok = $have !== null && $have < $operand; break;
                    case '$lte': $ok = $have !== null && $have <= $operand; break;
                    case '$in': $ok = in_array( $have, (array)$operand, true ); break;
                    case '$exists': $ok = array_key_exists( $field, $doc ) === (bool)$operand; break;
                    default: $ok = false;
                }
                if ( !$ok )
                    return false;
            }
        }
        return true;
    }

    /** The table of an id ("table:key"), or null (pure) */
    public static function tableOfId( $id )
    {
        $p = strpos( (string)$id, ':' );
        return $p === false || $p === 0 ? null : substr( (string)$id, 0, $p );
    }

    protected function allDocs( $db, array $query, $keys )
    {
        if ( !$this->prepare( $db ) )
            return $this->error();
        $include = isset( $query['include_docs'] ) && $query['include_docs'] === 'true';
        $rows = array();
        if ( $keys !== null )
        {
            $found = $this->byIds( $db, array_map( 'strval', $keys ) );
            if ( $found === false )
                return $this->error();
            foreach ( $keys as $key )
            {
                $key = (string)$key;
                if ( !isset( $found[$key] ) )
                {
                    $rows[] = array( 'key' => $key, 'error' => 'not_found' );
                    continue;
                }
                $row = array( 'id' => $key, 'key' => $key, 'value' => array( 'rev' => $found[$key]['_rev'] ) );
                if ( $include )
                    $row['doc'] = $found[$key];
                $rows[] = $row;
            }
            return array( 200, array( 'total_rows' => count( $rows ), 'offset' => 0, 'rows' => $rows ) );
        }
        $start = isset( $query['startkey'] ) ? json_decode( (string)$query['startkey'], true ) : ( isset( $query['start_key'] ) ? json_decode( (string)$query['start_key'], true ) : null );
        $end = isset( $query['endkey'] ) ? json_decode( (string)$query['endkey'], true ) : ( isset( $query['end_key'] ) ? json_decode( (string)$query['end_key'], true ) : null );
        $limit = isset( $query['limit'] ) ? max( 0, (int)$query['limit'] ) : 1000;
        $skip = isset( $query['skip'] ) ? max( 0, (int)$query['skip'] ) : 0;
        // a range inside one table ("t:" .. "t:\u{fff0}") is read from that table only
        $table = null;
        if ( is_string( $start ) && is_string( $end ) && self::tableOfId( $start ) !== null && self::tableOfId( $start ) === self::tableOfId( $end ) )
            $table = self::tableOfId( $start );
        $docs = $this->select( $db, $table, array(), is_string( $start ) ? $start : null, is_string( $end ) ? $end : null, $skip, $limit );
        if ( $docs === false )
            return $this->error();
        foreach ( $docs as $doc )
        {
            $row = array( 'id' => $doc['_id'], 'key' => $doc['_id'], 'value' => array( 'rev' => $doc['_rev'] ) );
            if ( $include )
                $row['doc'] = $doc;
            $rows[] = $row;
        }
        return array( 200, array( 'total_rows' => count( $rows ), 'offset' => $skip, 'rows' => $rows ) );
    }

    protected function document( $method, $db, $id, $body, array $query )
    {
        if ( !$this->prepare( $db ) )
            return $this->error();
        if ( $method === 'GET' )
        {
            $found = $this->byIds( $db, array( $id ) );
            if ( $found === false )
                return $this->error();
            return isset( $found[$id] ) ? array( 200, $found[$id] ) : array( 404, array( 'error' => 'not_found', 'reason' => 'missing' ) );
        }
        if ( $method === 'PUT' )
            $doc = array( '_id' => $id ) + (array)$body;
        elseif ( $method === 'DELETE' )
            $doc = array( '_id' => $id, '_rev' => isset( $query['rev'] ) ? (string)$query['rev'] : '', '_deleted' => true );
        else
            return array( 405, array( 'error' => 'method_not_allowed', 'reason' => $method ) );
        $results = $this->bulk( $db, array( $doc ) );
        if ( $results === false )
            return $this->error();
        $r = $results[0];
        if ( isset( $r['error'] ) )
            return array( $r['error'] === 'conflict' ? 409 : ( $r['error'] === 'not_found' ? 404 : 500 ), $r );
        return array( $method === 'DELETE' ? 200 : 201, $r );
    }

    /**
     * A new revision (pure): the generation after the old one and a hash of the document.
     */
    public static function nextRevision( $old, array $doc )
    {
        $generation = $old !== null && $old !== '' ? (int)$old + 1 : 1;
        return $generation . '-' . substr( md5( json_encode( $doc, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) . microtime() . mt_rand() ), 0, 16 );
    }

    /**
     * _bulk_docs: the documents as operations of write(), the answers in CouchDB's form.
     *
     * @return array[]|false
     */
    protected function bulk( $db, array $docs )
    {
        $ops = array();
        foreach ( $docs as $doc )
        {
            $doc = (array)$doc;
            $id = isset( $doc['_id'] ) ? (string)$doc['_id'] : '';
            if ( $id === '' )
                $id = 'exp_doc:' . bin2hex( random_bytes( 16 ) );
            $rev = isset( $doc['_rev'] ) ? (string)$doc['_rev'] : null;
            $deleted = !empty( $doc['_deleted'] );
            $fields = $doc;
            unset( $fields['_id'], $fields['_rev'], $fields['_deleted'] );
            $table = isset( $fields['exp_table'] ) && is_scalar( $fields['exp_table'] ) ? (string)$fields['exp_table'] : self::tableOfId( $id );
            if ( $table === null || $table === '' )
                $table = 'exp_doc';
            $op = $deleted ? 'delete' : ( $rev !== null ? 'update' : 'create' );
            $ops[] = array( 'op' => $op, 'id' => $id, 'table' => $table, 'rev' => $rev, 'newrev' => $deleted ? null : self::nextRevision( $rev, $fields ), 'doc' => $fields );
        }
        if ( !$ops )
            return array();
        $results = $this->write( $db, $ops );
        if ( $results === false )
            return false;
        $answers = array();
        foreach ( $ops as $k => $op )
        {
            $r = isset( $results[$k] ) ? $results[$k] : array( 'error' => 'unknown_error', 'reason' => 'no answer' );
            if ( isset( $r['error'] ) )
                $answers[] = array( 'id' => $op['id'], 'error' => $r['error'], 'reason' => isset( $r['reason'] ) ? $r['reason'] : $r['error'] );
            else
                $answers[] = array( 'ok' => true, 'id' => $op['id'], 'rev' => isset( $r['rev'] ) ? $r['rev'] : $op['newrev'] );
        }
        return $answers;
    }

    // ------------------------------------------------------------------ helpers of the stores

    /**
     * The properties of a node (pure): nested values as JSON text, listed in _json; nulls left out (a missing
     * property reads as NULL).
     *
     * @param array $doc
     * @return array
     */
    public static function flatten( array $doc )
    {
        $props = array();
        $json = array();
        foreach ( $doc as $name => $value )
        {
            if ( $value === null )
                continue;
            if ( is_array( $value ) || is_object( $value ) )
            {
                $props[$name] = json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION );
                $json[] = (string)$name;
            }
            else
                $props[$name] = $value;
        }
        if ( $json )
            $props['_json'] = $json;
        return $props;
    }

    /**
     * The document of a node's properties (pure): the reverse of flatten().
     *
     * @param array $props
     * @return array
     */
    public static function unflatten( array $props )
    {
        if ( isset( $props['_json'] ) )
        {
            foreach ( (array)$props['_json'] as $name )
                if ( isset( $props[$name] ) && is_string( $props[$name] ) )
                    $props[$name] = json_decode( $props[$name], true );
            unset( $props['_json'] );
        }
        return $props;
    }
}
?>
