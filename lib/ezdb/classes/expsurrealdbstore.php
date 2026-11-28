<?php
/**
 * File containing the expSurrealDBStore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * SurrealDB through its HTTP endpoint (POST /sql, SurrealQL; port 8000): the store of the SurrealDB driver
 * (expSurrealDBDB) and the imports (exp:surrealdb:import).
 *
 * The namespace is [SurrealDBSettings] Namespace (the option namespace of a connection), the database the
 * connection's. A table of the driver is a SurrealDB table of the same name; a row is the record
 * table:⟨key⟩ (the key of the driver's id) with exp_id and exp_rev, the driver's id and revision. A column named id
 * is kept as exp_col_id, as id is the record's own. A batch of writes is one request of one statement per row:
 * CREATE (a record that exists is a conflict), UPDATE and DELETE with WHERE exp_rev = the revision read.
 *
 * SurrealQL itself is close enough to SQL for a later dialect (SELECT ... WHERE ... ORDER BY ... LIMIT ... START,
 * GROUP BY, math and string functions); it has no joins, which is why the driver answers SQL like the CouchDB driver,
 * on an in-memory SQLite copy, and sends SurrealDB only = conditions.
 *
 * The imports read the tables as they are: one table per SurrealDB table (doc_id is the record id, table:key), a
 * relation table (records with in and out) with from_id and to_id.
 *
 * @since 6.0.15
 * @package lib
 */
class expSurrealDBStore extends expGraphDocumentStore
{
    /** The tables of the driver that are no rows */
    const DRIVER_TABLES = array( 'exp_couchdb_schema', 'exp_couchdb_sequence' );

    /** The field a column named id is kept in */
    const ID_COLUMN = 'exp_col_id';

    /** @var string|null */
    protected $version = null;

    public function product()
    {
        return 'SurrealDB';
    }

    /** The namespace */
    protected function ns()
    {
        return isset( $this->settings['Namespace'] ) && $this->settings['Namespace'] !== '' ? (string)$this->settings['Namespace'] : 'exp';
    }

    /** An identifier in backticks (pure) */
    public static function ident( $name )
    {
        return '`' . str_replace( array( '\\', '`' ), array( '\\\\', '\\`' ), (string)$name ) . '`';
    }

    /** A record id of a table and key (pure) */
    public static function thing( $table, $key )
    {
        return self::ident( $table ) . ':⟨' . str_replace( array( '\\', '⟩' ), array( '\\\\', '\\⟩' ), (string)$key ) . '⟩';
    }

    /** The key of a driver's id (pure) */
    public static function keyOf( $id )
    {
        $p = strpos( (string)$id, ':' );
        return $p === false ? (string)$id : substr( (string)$id, $p + 1 );
    }

    /** A value as a SurrealQL literal (pure) */
    public static function literal( $value )
    {
        if ( $value === null )
            return 'NULL';
        if ( is_bool( $value ) )
            return $value ? 'true' : 'false';
        if ( is_int( $value ) )
            return (string)$value;
        if ( is_float( $value ) )
            return is_finite( $value ) ? json_encode( $value, JSON_PRESERVE_ZERO_FRACTION ) : 'NULL';
        if ( is_array( $value ) || is_object( $value ) )
        {
            $value = (array)$value;
            if ( $value === array() || array_keys( $value ) === range( 0, count( $value ) - 1 ) )
                return '[' . implode( ', ', array_map( array( __CLASS__, 'literal' ), $value ) ) . ']';
            $parts = array();
            foreach ( $value as $k => $v )
                $parts[] = self::literal( (string)$k ) . ': ' . self::literal( $v );
            return '{ ' . implode( ', ', $parts ) . ' }';
        }
        return json_encode( (string)$value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
    }

    /** An HTTP answer's error as text (pure) */
    public static function reason( $status, $answer )
    {
        if ( is_array( $answer ) && isset( $answer['information'] ) )
            return (string)$answer['information'] . " (HTTP $status)";
        if ( is_array( $answer ) && isset( $answer['description'] ) )
            return (string)$answer['description'] . " (HTTP $status)";
        if ( is_array( $answer ) && isset( $answer['reason'] ) )
            return (string)$answer['reason'] . " (HTTP $status)";
        if ( is_string( $answer ) && $answer !== '' )
            return substr( $answer, 0, 300 ) . " (HTTP $status)";
        return "HTTP $status";
    }

    public function serverVersion()
    {
        if ( $this->version !== null )
            return $this->version;
        list( $status, $answer ) = $this->http->request( 'GET', '/version' );
        if ( $status !== 200 )
        {
            $this->LastError = 'SurrealDB does not answer at ' . $this->http->base() . ': ' . self::reason( $status, $answer );
            return false;
        }
        return $this->version = preg_replace( '/^surrealdb-/', '', trim( (string)$answer ) );
    }

    /**
     * Runs statements in a database ('' for the namespace only); per statement array( ok, result or error text ).
     *
     * @param string $db
     * @param string[] $statements
     * @return array[]|false
     */
    public function run( $db, array $statements )
    {
        if ( !$statements )
            return array();
        $headers = array( 'Content-Type: text/plain', 'surreal-ns: ' . $this->ns(), 'NS: ' . $this->ns() );
        if ( (string)$db !== '' )
        {
            $headers[] = 'surreal-db: ' . $db;
            $headers[] = 'DB: ' . $db;
        }
        $sql = '';
        foreach ( $statements as $s )
            $sql .= rtrim( $s, "; \n" ) . ";\n";
        list( $status, $answer ) = $this->http->request( 'POST', '/sql', $sql, $headers );
        if ( $status !== 200 || !is_array( $answer ) || ( $answer && !isset( $answer[0] ) ) )
        {
            $this->LastError = self::reason( $status, $answer );
            return false;
        }
        $out = array();
        foreach ( $answer as $r )
        {
            $ok = isset( $r['status'] ) && $r['status'] === 'OK';
            $out[] = array( $ok, isset( $r['result'] ) ? $r['result'] : null );
        }
        return $out;
    }

    /** One statement's result, or false (LastError) */
    protected function one( $db, $statement, $missingIsEmpty = false )
    {
        $results = $this->run( $db, array( $statement ) );
        if ( $results === false )
            return false;
        if ( !$results[0][0] )
        {
            $message = is_string( $results[0][1] ) ? $results[0][1] : json_encode( $results[0][1] );
            if ( $missingIsEmpty && stripos( $message, 'does not exist' ) !== false )
                return array();
            $this->LastError = $message;
            return false;
        }
        return $results[0][1];
    }

    public function listDatabases()
    {
        $info = $this->one( '', 'INFO FOR NS' );
        if ( $info === false )
            return false;
        $list = isset( $info['databases'] ) ? $info['databases'] : ( isset( $info['db'] ) ? $info['db'] : array() );
        $names = array_map( 'strval', array_keys( (array)$list ) );
        sort( $names );
        return $names;
    }

    public function databaseExists( $db )
    {
        $list = $this->listDatabases();
        if ( $list === false )
            return null;
        return in_array( (string)$db, $list, true );
    }

    public function createDatabase( $db )
    {
        if ( $this->one( '', 'DEFINE NAMESPACE IF NOT EXISTS ' . self::ident( $this->ns() ) ) === false )
            $this->one( '', 'DEFINE NAMESPACE ' . self::ident( $this->ns() ) );
        if ( $this->one( '', 'DEFINE DATABASE IF NOT EXISTS ' . self::ident( $db ) ) !== false )
            return true;
        // SurrealDB 1.x has no IF NOT EXISTS
        return $this->one( '', 'DEFINE DATABASE ' . self::ident( $db ) ) !== false;
    }

    public function dropDatabase( $db )
    {
        return $this->one( '', 'REMOVE DATABASE ' . self::ident( $db ) ) !== false || stripos( $this->LastError, 'does not exist' ) !== false;
    }

    /** The tables of a database: name => its definition */
    protected function tableList( $db )
    {
        $info = $this->one( $db, 'INFO FOR DB' );
        if ( $info === false )
            return false;
        $list = isset( $info['tables'] ) ? $info['tables'] : ( isset( $info['tb'] ) ? $info['tb'] : array() );
        $list = (array)$list;
        ksort( $list );
        return $list;
    }

    /** The driver's document of a record */
    protected static function documentOf( array $r )
    {
        $doc = array( '_id' => isset( $r['exp_id'] ) ? (string)$r['exp_id'] : '', '_rev' => isset( $r['exp_rev'] ) ? (string)$r['exp_rev'] : '' );
        foreach ( $r as $name => $value )
        {
            if ( $name === 'id' || $name === 'exp_id' || $name === 'exp_rev' )
                continue;
            $doc[$name === self::ID_COLUMN ? 'id' : $name] = $value;
        }
        return $doc;
    }

    /** A column's field name (id is the record's) */
    protected static function field( $column )
    {
        return $column === 'id' ? self::ID_COLUMN : (string)$column;
    }

    public function select( $db, $table, array $conditions, $start, $end, $skip, $limit )
    {
        if ( $limit <= 0 )
            return array();
        if ( $table === null )
        {
            $list = $this->tableList( $db );
            if ( $list === false )
                return false;
            $docs = array();
            foreach ( array_keys( $list ) as $name )
            {
                $part = $this->select( $db, (string)$name, $conditions, $start, $end, 0, $skip + $limit );
                if ( $part === false )
                    return false;
                foreach ( $part as $doc )
                    $docs[] = $doc;
            }
            usort( $docs, function ( $a, $b ) { return strcmp( $a['_id'], $b['_id'] ); } );
            return array_slice( $docs, $skip, $limit );
        }
        $where = array( 'exp_id != NONE' );
        foreach ( $conditions as $c )
            $where[] = self::ident( self::field( $c[0] ) ) . ' = ' . self::literal( $c[1] );
        if ( $start !== null )
            $where[] = 'exp_id >= ' . self::literal( (string)$start );
        if ( $end !== null )
            $where[] = 'exp_id <= ' . self::literal( (string)$end );
        $rows = $this->one( $db, 'SELECT * FROM ' . self::ident( $table ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY exp_id LIMIT ' . (int)$limit . ' START ' . (int)$skip, true );
        if ( $rows === false )
            return false;
        return array_map( array( __CLASS__, 'documentOf' ), (array)$rows );
    }

    public function byIds( $db, array $ids )
    {
        $things = array();
        foreach ( $ids as $id )
        {
            $table = self::tableOfId( $id );
            if ( $table !== null )
                $things[] = self::thing( $table, self::keyOf( $id ) );
        }
        if ( !$things )
            return array();
        $found = array();
        foreach ( array_chunk( $things, 500 ) as $chunk )
        {
            $rows = $this->one( $db, 'SELECT * FROM ' . implode( ', ', $chunk ), true );
            if ( $rows === false )
                return false;
            foreach ( (array)$rows as $r )
            {
                $doc = self::documentOf( (array)$r );
                if ( in_array( $doc['_id'], $ids, true ) )
                    $found[$doc['_id']] = $doc;
            }
        }
        return $found;
    }

    /** The statement of a write (pure) */
    public static function writeStatement( array $op )
    {
        $thing = self::thing( $op['table'], self::keyOf( $op['id'] ) );
        if ( $op['op'] === 'delete' )
            return 'DELETE ' . $thing . ' WHERE exp_rev = ' . self::literal( (string)$op['rev'] ) . ' RETURN BEFORE';
        $content = array( 'exp_id' => $op['id'], 'exp_rev' => $op['newrev'] );
        foreach ( $op['doc'] as $name => $value )
            $content[self::field( $name )] = $value;
        if ( $op['op'] === 'create' )
            return 'CREATE ' . $thing . ' CONTENT ' . self::literal( $content ) . ' RETURN exp_id';
        return 'UPDATE ' . $thing . ' CONTENT ' . self::literal( $content ) . ' WHERE exp_rev = ' . self::literal( (string)$op['rev'] ) . ' RETURN exp_id';
    }

    public function write( $db, array $ops )
    {
        $answers = array();
        $batch = max( 1, isset( $this->settings['BatchSize'] ) ? (int)$this->settings['BatchSize'] : 1000 );
        foreach ( array_chunk( $ops, $batch, true ) as $chunk )
        {
            $results = $this->run( $db, array_map( array( __CLASS__, 'writeStatement' ), array_values( $chunk ) ) );
            if ( $results === false )
                return false;
            $k = 0;
            foreach ( $chunk as $index => $op )
            {
                list( $ok, $result ) = isset( $results[$k] ) ? $results[$k] : array( false, 'no answer' );
                $k++;
                if ( $ok && is_array( $result ) && $result )
                    $answers[$index] = array( 'ok' => true, 'rev' => $op['op'] === 'delete' ? $op['rev'] : $op['newrev'] );
                else
                    $answers[$index] = array( 'error' => 'conflict', 'reason' => $ok ? 'Document update conflict.' : ( is_string( $result ) ? $result : 'conflict' ) );
            }
        }
        return $answers;
    }

    public function nativeTables( $db )
    {
        $list = $this->tableList( $db );
        if ( $list === false )
            return false;
        $tables = array();
        foreach ( $list as $name => $definition )
        {
            if ( in_array( (string)$name, self::DRIVER_TABLES, true ) )
                continue;
            $kind = is_string( $definition ) && stripos( $definition, 'TYPE RELATION' ) !== false ? 'edge' : 'node';
            if ( $kind === 'node' )
            {
                // a schemaless table of RELATE: its records have in and out
                $probe = $this->one( $db, 'SELECT in, out FROM ' . self::ident( $name ) . ' LIMIT 1', true );
                if ( is_array( $probe ) && isset( $probe[0]['in'], $probe[0]['out'] ) )
                    $kind = 'edge';
            }
            $tables[] = array( 'name' => (string)$name, 'kind' => $kind );
        }
        return $tables;
    }

    public function nativeRows( $db, array $table, $skip, $limit )
    {
        $rows = $this->one( $db, 'SELECT * FROM ' . self::ident( $table['name'] ) . ' ORDER BY id LIMIT ' . (int)$limit . ' START ' . (int)$skip );
        if ( $rows === false )
            return false;
        $out = array();
        foreach ( (array)$rows as $r )
        {
            $r = (array)$r;
            $props = array();
            $driver = isset( $r['exp_id'] );
            foreach ( $r as $name => $value )
            {
                if ( in_array( $name, array( 'id', 'in', 'out' ), true ) )
                    continue;
                $props[$driver && $name === self::ID_COLUMN ? 'id' : $name] = $value;
            }
            $out[] = array( 'id' => self::text( isset( $r['id'] ) ? $r['id'] : '' ), 'from' => isset( $r['in'] ) ? self::text( $r['in'] ) : null,
                            'to' => isset( $r['out'] ) ? self::text( $r['out'] ) : null, 'props' => $props );
        }
        return $out;
    }

    /** A record id as text (the JSON of the HTTP endpoint gives text; an object form is joined) */
    protected static function text( $value )
    {
        if ( is_array( $value ) && isset( $value['tb'], $value['id'] ) )
            return $value['tb'] . ':' . ( is_scalar( $value['id'] ) ? $value['id'] : json_encode( $value['id'] ) );
        return is_scalar( $value ) ? (string)$value : json_encode( $value );
    }
}
?>
