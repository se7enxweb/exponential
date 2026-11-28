<?php
/**
 * File containing the expArangoDBStore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * ArangoDB through its HTTP API (AQL cursors, /_db/{database}/_api/...; port 8529): the store of the ArangoDB
 * driver (expArangoDBDB) and the imports (exp:arangodb:import).
 *
 * A table of the driver is a document collection of the same name, made on its first write with a unique
 * persistent index on exp_id. A row is a document whose _key is the key of the driver's id (or a hash of it when
 * it holds characters a _key may not), with exp_id and exp_rev, the driver's id and revision. A batch of writes is
 * one AQL statement per collection and kind (INSERT, REPLACE, REMOVE); a change or deletion matches the revision
 * read in its FILTER, so a document changed in between is a conflict.
 *
 * The imports read the collections as they are: one table per document collection (doc_id is the document's _id,
 * collection/key) and one per edge collection (with from_id and to_id, the _from and _to).
 *
 * @since 6.0.15
 * @package lib
 */
class expArangoDBStore extends expGraphDocumentStore
{
    /** The tables of the driver that are no rows */
    const DRIVER_TABLES = array( 'exp_couchdb_schema', 'exp_couchdb_sequence' );

    /** ArangoDB's error of a missing collection */
    const ERROR_COLLECTION_NOT_FOUND = 1203;

    /** @var string|null */
    protected $version = null;

    /** @var array db/collection => true: made in this request */
    protected $collections = array();

    public function product()
    {
        return 'ArangoDB';
    }

    /** An HTTP answer's error as text (pure) */
    public static function reason( $status, $answer )
    {
        if ( is_array( $answer ) && isset( $answer['errorMessage'] ) )
            return $answer['errorMessage'] . ( isset( $answer['errorNum'] ) ? ' (' . $answer['errorNum'] . ')' : '' ) . " (HTTP $status)";
        if ( is_array( $answer ) && isset( $answer['reason'] ) )
            return $answer['reason'] . " (HTTP $status)";
        return "HTTP $status";
    }

    protected static function dbPath( $db )
    {
        return '/_db/' . rawurlencode( (string)$db );
    }

    public function serverVersion()
    {
        if ( $this->version !== null )
            return $this->version;
        list( $status, $answer ) = $this->http->request( 'GET', '/_api/version' );
        if ( $status !== 200 || !is_array( $answer ) )
        {
            $this->LastError = 'ArangoDB does not answer at ' . $this->http->base() . ': ' . self::reason( $status, $answer );
            return false;
        }
        return $this->version = isset( $answer['version'] ) ? (string)$answer['version'] : '';
    }

    /**
     * Runs an AQL statement; every row (the cursor read to its end), or false. A missing collection is no error
     * when $missingIsEmpty: no rows.
     */
    public function aql( $db, $query, array $bindVars = array(), $missingIsEmpty = true )
    {
        list( $status, $answer ) = $this->http->request( 'POST', self::dbPath( $db ) . '/_api/cursor',
                                                         array( 'query' => $query, 'bindVars' => (object)$bindVars, 'batchSize' => 5000 ) );
        $rows = array();
        while ( true )
        {
            if ( $status !== 200 && $status !== 201 )
            {
                if ( $missingIsEmpty && is_array( $answer ) && isset( $answer['errorNum'] ) && (int)$answer['errorNum'] === self::ERROR_COLLECTION_NOT_FOUND )
                    return array();
                $this->LastError = self::reason( $status, $answer );
                return false;
            }
            foreach ( isset( $answer['result'] ) ? (array)$answer['result'] : array() as $row )
                $rows[] = $row;
            if ( empty( $answer['hasMore'] ) || !isset( $answer['id'] ) )
                return $rows;
            $path = self::dbPath( $db ) . '/_api/cursor/' . rawurlencode( (string)$answer['id'] );
            list( $status, $next ) = $this->http->request( 'POST', $path );
            // ArangoDB before 3.11 reads the next batch with PUT
            if ( $status === 405 || $status === 404 )
                list( $status, $next ) = $this->http->request( 'PUT', $path );
            $answer = $next;
        }
    }

    public function listDatabases()
    {
        list( $status, $answer ) = $this->http->request( 'GET', '/_api/database/user' );
        if ( $status !== 200 || !isset( $answer['result'] ) )
        {
            $this->LastError = self::reason( $status, $answer );
            return false;
        }
        return array_values( array_filter( (array)$answer['result'], function ( $n ) { return $n !== '_system'; } ) );
    }

    public function databaseExists( $db )
    {
        list( $status, $answer ) = $this->http->request( 'GET', self::dbPath( $db ) . '/_api/database/current' );
        if ( $status === 200 )
            return true;
        if ( $status === 404 )
            return false;
        $this->LastError = self::reason( $status, $answer );
        return null;
    }

    public function createDatabase( $db )
    {
        list( $status, $answer ) = $this->http->request( 'POST', '/_api/database', array( 'name' => (string)$db ) );
        if ( $status === 201 || $status === 200 || $status === 409 )
            return true;
        $this->LastError = self::reason( $status, $answer );
        return false;
    }

    public function dropDatabase( $db )
    {
        list( $status, $answer ) = $this->http->request( 'DELETE', '/_api/database/' . rawurlencode( (string)$db ) );
        if ( $status === 200 || $status === 404 )
            return true;
        $this->LastError = self::reason( $status, $answer );
        return false;
    }

    /** The collections of a database: name => type (2 document, 3 edge) */
    protected function collectionList( $db )
    {
        list( $status, $answer ) = $this->http->request( 'GET', self::dbPath( $db ) . '/_api/collection?excludeSystem=true' );
        if ( $status !== 200 || !isset( $answer['result'] ) )
        {
            $this->LastError = self::reason( $status, $answer );
            return false;
        }
        $list = array();
        foreach ( (array)$answer['result'] as $c )
            if ( isset( $c['name'] ) && $c['name'][0] !== '_' )
                $list[(string)$c['name']] = isset( $c['type'] ) ? (int)$c['type'] : 2;
        ksort( $list );
        return $list;
    }

    /** Makes a table's collection and its index on exp_id (once per request) */
    protected function ensureCollection( $db, $table )
    {
        $key = $db . '/' . $table;
        if ( isset( $this->collections[$key] ) )
            return true;
        list( $status, $answer ) = $this->http->request( 'POST', self::dbPath( $db ) . '/_api/collection', array( 'name' => (string)$table ) );
        if ( $status !== 200 && $status !== 201 && $status !== 409 )
        {
            $this->LastError = 'The collection ' . $table . ' cannot be made: ' . self::reason( $status, $answer );
            return false;
        }
        list( $status, $answer ) = $this->http->request( 'POST', self::dbPath( $db ) . '/_api/index?collection=' . rawurlencode( (string)$table ),
                                                         array( 'type' => 'persistent', 'fields' => array( 'exp_id' ), 'unique' => true, 'sparse' => true, 'name' => 'exp_id' ) );
        if ( $status !== 200 && $status !== 201 )
        {
            $this->LastError = 'The index of ' . $table . ' cannot be made: ' . self::reason( $status, $answer );
            return false;
        }
        return $this->collections[$key] = true;
    }

    /** The _key of a driver's id (pure): its key when ArangoDB takes it, else a hash */
    public static function keyOf( $id )
    {
        $p = strpos( (string)$id, ':' );
        $key = $p === false ? (string)$id : substr( (string)$id, $p + 1 );
        if ( $key !== '' && strlen( $key ) <= 254 && preg_match( "/^[A-Za-z0-9_\\-:.@()+,=;\$!*'%]+\$/", $key ) )
            return $key;
        return 'h' . sha1( (string)$id );
    }

    /** The driver's document of an ArangoDB document */
    protected static function documentOf( array $d )
    {
        $doc = array( '_id' => isset( $d['exp_id'] ) ? (string)$d['exp_id'] : '', '_rev' => isset( $d['exp_rev'] ) ? (string)$d['exp_rev'] : '' );
        foreach ( $d as $name => $value )
            if ( $name[0] !== '_' && $name !== 'exp_id' && $name !== 'exp_rev' )
                $doc[$name] = $value;
        return $doc;
    }

    public function select( $db, $table, array $conditions, $start, $end, $skip, $limit )
    {
        if ( $limit <= 0 )
            return array();
        if ( $table === null )
        {
            // every table: each read up to skip + limit, merged by id
            $list = $this->collectionList( $db );
            if ( $list === false )
                return false;
            $docs = array();
            foreach ( array_keys( $list ) as $name )
            {
                $part = $this->select( $db, $name, $conditions, $start, $end, 0, $skip + $limit );
                if ( $part === false )
                    return false;
                foreach ( $part as $doc )
                    $docs[] = $doc;
            }
            usort( $docs, function ( $a, $b ) { return strcmp( $a['_id'], $b['_id'] ); } );
            return array_slice( $docs, $skip, $limit );
        }
        $bind = array( '@c' => (string)$table, 'skip' => (int)$skip, 'limit' => (int)$limit );
        $filters = array( 'd.exp_id != null' );
        foreach ( $conditions as $i => $c )
        {
            $filters[] = 'd[@f' . $i . '] == @v' . $i;
            $bind['f' . $i] = (string)$c[0];
            $bind['v' . $i] = $c[1];
        }
        if ( $start !== null )
        {
            $filters[] = 'd.exp_id >= @start';
            $bind['start'] = (string)$start;
        }
        if ( $end !== null )
        {
            $filters[] = 'd.exp_id <= @end';
            $bind['end'] = (string)$end;
        }
        $rows = $this->aql( $db, 'FOR d IN @@c FILTER ' . implode( ' AND ', $filters ) . ' SORT d.exp_id LIMIT @skip, @limit RETURN d', $bind );
        if ( $rows === false )
            return false;
        return array_map( array( __CLASS__, 'documentOf' ), $rows );
    }

    public function byIds( $db, array $ids )
    {
        $byTable = array();
        foreach ( $ids as $id )
        {
            $table = self::tableOfId( $id );
            if ( $table !== null )
                $byTable[$table][] = (string)$id;
        }
        $found = array();
        foreach ( $byTable as $table => $list )
        {
            $keys = array_values( array_unique( array_map( array( __CLASS__, 'keyOf' ), $list ) ) );
            $rows = $this->aql( $db, 'FOR d IN @@c FILTER d._key IN @keys RETURN d', array( '@c' => $table, 'keys' => $keys ) );
            if ( $rows === false )
                return false;
            foreach ( $rows as $d )
            {
                $doc = self::documentOf( $d );
                if ( in_array( $doc['_id'], $list, true ) )
                    $found[$doc['_id']] = $doc;
            }
        }
        return $found;
    }

    public function write( $db, array $ops )
    {
        // by table and kind: one statement each
        $groups = array();
        foreach ( $ops as $k => $op )
            $groups[$op['table']][$op['op']][$k] = $op;
        $answers = array();
        foreach ( $groups as $table => $kinds )
        {
            if ( !$this->ensureCollection( $db, $table ) )
                return false;
            foreach ( $kinds as $kind => $list )
            {
                $items = array();
                foreach ( $list as $op )
                {
                    $item = array( 'key' => self::keyOf( $op['id'] ), 'rev' => $op['rev'] );
                    if ( $kind !== 'delete' )
                        $item['doc'] = array( '_key' => $item['key'], 'exp_id' => $op['id'], 'exp_rev' => $op['newrev'] ) + $op['doc'];
                    $items[] = $kind === 'create' ? $item['doc'] : $item;
                }
                if ( $kind === 'create' )
                    $query = 'FOR o IN @items INSERT o INTO @@c OPTIONS { ignoreErrors: true } RETURN NEW.exp_id';
                elseif ( $kind === 'update' )
                    $query = 'FOR o IN @items FOR d IN @@c FILTER d._key == o.key AND d.exp_rev == o.rev REPLACE d WITH o.doc IN @@c RETURN NEW.exp_id';
                else
                    $query = 'FOR o IN @items FOR d IN @@c FILTER d._key == o.key AND d.exp_rev == o.rev REMOVE d IN @@c RETURN OLD.exp_id';
                $done = $this->aql( $db, $query, array( '@c' => $table, 'items' => $items ), false );
                if ( $done === false )
                    return false;
                $done = array_flip( array_map( 'strval', $done ) );
                foreach ( $list as $k => $op )
                    $answers[$k] = isset( $done[$op['id']] ) ? array( 'ok' => true, 'rev' => $kind === 'delete' ? $op['rev'] : $op['newrev'] )
                                                             : array( 'error' => 'conflict', 'reason' => 'Document update conflict.' );
            }
        }
        ksort( $answers );
        return $answers;
    }

    public function nativeTables( $db )
    {
        $list = $this->collectionList( $db );
        if ( $list === false )
            return false;
        $tables = array();
        foreach ( $list as $name => $type )
            if ( !in_array( $name, self::DRIVER_TABLES, true ) )
                $tables[] = array( 'name' => $name, 'kind' => $type === 3 ? 'edge' : 'node' );
        return $tables;
    }

    public function nativeRows( $db, array $table, $skip, $limit )
    {
        $rows = $this->aql( $db, 'FOR d IN @@c SORT d._key LIMIT @skip, @limit RETURN d', array( '@c' => $table['name'], 'skip' => (int)$skip, 'limit' => (int)$limit ), false );
        if ( $rows === false )
            return false;
        $out = array();
        foreach ( $rows as $d )
        {
            $props = array();
            foreach ( $d as $name => $value )
                if ( !in_array( $name, array( '_key', '_id', '_rev', '_from', '_to' ), true ) )
                    $props[$name] = $value;
            $out[] = array( 'id' => (string)$d['_id'], 'from' => isset( $d['_from'] ) ? (string)$d['_from'] : null, 'to' => isset( $d['_to'] ) ? (string)$d['_to'] : null, 'props' => $props );
        }
        return $out;
    }
}
?>
