<?php
/**
 * File containing the expCypherStore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * A graph store spoken to in openCypher (Neo4j: expNeo4jStore, Amazon Neptune: expNeptuneStore).
 *
 * A row of the driver is a node with the labels ExpDoc and its table; its properties are the columns and _id, _rev
 * and exp_table (and exp_db where one graph holds several databases, Neptune). A column of a nested value (the
 * definitions) is kept as JSON text and named in _json. A write compares the revision read with the node's _rev in
 * the same statement (MATCH ... WHERE n._rev = $rev SET ...), so a node changed in between is a conflict.
 *
 * The imports read a graph as it is: one table per node label (its nodes: id, the properties) and one per
 * relationship type (id, from_id, to_id, the properties).
 *
 * @since 6.0.15
 * @package lib
 */
abstract class expCypherStore extends expGraphDocumentStore
{
    /** The label of every row of the driver */
    const ROW_LABEL = 'ExpDoc';

    /** The tables of the driver that are no rows (its definitions and counters) */
    const DRIVER_TABLES = array( 'exp_couchdb_schema', 'exp_couchdb_sequence' );

    /**
     * Runs statements; one transaction when the server can (Neo4j), else one after the other (Neptune).
     *
     * @param string $db
     * @param array[] $statements array( cypher, parameters )
     * @param bool $atomic whether all must run or none
     * @return array[]|false per statement its rows (column => value)
     */
    abstract public function run( $db, array $statements, $atomic = true );

    /** Whether one graph holds several databases, told apart by exp_db */
    protected function namespaced()
    {
        return false;
    }

    /** The function of a node's or relationship's own id (elementId, id) */
    abstract protected function idFunction();

    /** A name in backticks (pure) */
    public static function quote( $name )
    {
        return '`' . str_replace( '`', '``', (string)$name ) . '`';
    }

    /** A property of n (pure) */
    protected static function prop( $variable, $name )
    {
        return $variable . '.' . self::quote( $name );
    }

    /** The condition of the database (namespaced stores) and its parameter */
    protected function dbCondition( $variable, $db, array &$params )
    {
        if ( !$this->namespaced() )
            return array();
        $params['exp_db'] = (string)$db;
        return array( self::prop( $variable, 'exp_db' ) . ' = $exp_db' );
    }

    /** A node's document */
    protected function documentOf( $props )
    {
        $doc = self::unflatten( (array)$props );
        unset( $doc['exp_db'] );
        return $doc;
    }

    public function select( $db, $table, array $conditions, $start, $end, $skip, $limit )
    {
        if ( $limit <= 0 )
            return array();
        $params = array();
        $where = $this->dbCondition( 'n', $db, $params );
        foreach ( $conditions as $i => $c )
        {
            $where[] = self::prop( 'n', $c[0] ) . ' = $c' . $i;
            $params['c' . $i] = $c[1];
        }
        if ( $start !== null )
        {
            $where[] = self::prop( 'n', '_id' ) . ' >= $start';
            $params['start'] = (string)$start;
        }
        if ( $end !== null )
        {
            $where[] = self::prop( 'n', '_id' ) . ' <= $end';
            $params['end'] = (string)$end;
        }
        $cypher = 'MATCH (n:' . self::ROW_LABEL . ( $table !== null ? ':' . self::quote( $table ) : '' ) . ')'
                . ( $where ? ' WHERE ' . implode( ' AND ', $where ) : '' )
                . ' WITH n ORDER BY ' . self::prop( 'n', '_id' ) . ' SKIP ' . (int)$skip . ' LIMIT ' . (int)$limit
                . ' RETURN properties(n) AS p';
        $results = $this->run( $db, array( array( $cypher, $params ) ) );
        if ( $results === false )
            return false;
        $docs = array();
        foreach ( $results[0] as $row )
            $docs[] = $this->documentOf( $row['p'] );
        return $docs;
    }

    public function byIds( $db, array $ids )
    {
        if ( !$ids )
            return array();
        $params = array( 'ids' => array_values( array_map( 'strval', $ids ) ) );
        $where = array_merge( array( self::prop( 'n', '_id' ) . ' = i' ), $this->dbCondition( 'n', $db, $params ) );
        $cypher = 'UNWIND $ids AS i MATCH (n:' . self::ROW_LABEL . ') WHERE ' . implode( ' AND ', $where ) . ' RETURN properties(n) AS p';
        $results = $this->run( $db, array( array( $cypher, $params ) ) );
        if ( $results === false )
            return false;
        $found = array();
        foreach ( $results[0] as $row )
        {
            $doc = $this->documentOf( $row['p'] );
            $found[(string)$doc['_id']] = $doc;
        }
        return $found;
    }

    /**
     * The statement of a write (pure but for the database's condition).
     *
     * @return array( cypher, parameters )
     */
    protected function writeStatement( $db, array $op )
    {
        $params = array( 'id' => $op['id'] );
        $match = array_merge( array( self::prop( 'x', '_id' ) . ' = $id' ), $this->dbCondition( 'x', $db, $params ) );
        if ( $op['op'] === 'create' || $op['op'] === 'update' )
        {
            $props = array( '_id' => $op['id'], '_rev' => $op['newrev'] ) + $op['doc'];
            $props['exp_table'] = $op['table'];
            if ( $this->namespaced() )
                $props['exp_db'] = (string)$db;
            $params['p'] = self::flatten( $props );
        }
        if ( $op['op'] === 'create' )
            return array( 'OPTIONAL MATCH (x:' . self::ROW_LABEL . ') WHERE ' . implode( ' AND ', $match )
                          . ' WITH x WHERE x IS NULL CREATE (n:' . self::ROW_LABEL . ':' . self::quote( $op['table'] ) . ') SET n = $p RETURN n.' . self::quote( '_rev' ) . ' AS rev', $params );
        $params['rev'] = (string)$op['rev'];
        $match[] = self::prop( 'x', '_rev' ) . ' = $rev';
        if ( $op['op'] === 'update' )
            return array( 'MATCH (x:' . self::ROW_LABEL . ') WHERE ' . implode( ' AND ', $match ) . ' SET x = $p RETURN x.' . self::quote( '_rev' ) . ' AS rev', $params );
        return array( 'MATCH (x:' . self::ROW_LABEL . ') WHERE ' . implode( ' AND ', $match ) . ' WITH x, x.' . self::quote( '_rev' ) . ' AS rev DETACH DELETE x RETURN rev', $params );
    }

    public function write( $db, array $ops )
    {
        $statements = array();
        foreach ( $ops as $op )
            $statements[] = $this->writeStatement( $db, $op );
        $batch = max( 1, isset( $this->settings['BatchSize'] ) ? (int)$this->settings['BatchSize'] : 1000 );
        $answers = array();
        foreach ( array_chunk( $statements, $batch, true ) as $chunk )
        {
            $results = $this->run( $db, array_values( $chunk ) );
            if ( $results === false )
            {
                // one statement failed (a unique id taken meanwhile): each on its own, so the others are written
                $results = array();
                foreach ( $chunk as $statement )
                {
                    $one = $this->run( $db, array( $statement ) );
                    $results[] = $one === false ? null : $one[0];
                }
            }
            $k = 0;
            foreach ( array_keys( $chunk ) as $index )
            {
                $rows = $results[$k++];
                if ( $rows === null )
                    $answers[$index] = array( 'error' => 'conflict', 'reason' => $this->LastError );
                elseif ( !$rows )
                    $answers[$index] = array( 'error' => 'conflict', 'reason' => 'Document update conflict.' );
                else
                    $answers[$index] = array( 'ok' => true, 'rev' => $ops[$index]['op'] === 'delete' ? $ops[$index]['rev'] : $ops[$index]['newrev'] );
            }
        }
        ksort( $answers );
        return $answers;
    }

    // ------------------------------------------------------------------ the graph as it is

    /** The node labels of a graph (Neptune has no db.labels()) */
    protected function labels( $db )
    {
        $results = $this->run( $db, array( array( 'MATCH (n) UNWIND labels(n) AS l RETURN DISTINCT l AS name', array() ),
                                           array( 'MATCH ()-[r]->() RETURN DISTINCT type(r) AS name', array() ) ), false );
        if ( $results === false )
            return false;
        return array( array_map( function ( $r ) { return (string)$r['name']; }, $results[0] ),
                      array_map( function ( $r ) { return (string)$r['name']; }, $results[1] ) );
    }

    public function nativeTables( $db )
    {
        $labels = $this->labels( $db );
        if ( $labels === false )
            return false;
        list( $nodes, $edges ) = $labels;
        sort( $nodes );
        sort( $edges );
        $tables = array();
        foreach ( $nodes as $label )
            if ( $label !== self::ROW_LABEL && !in_array( $label, self::DRIVER_TABLES, true ) )
                $tables[] = array( 'name' => $label, 'kind' => 'node' );
        foreach ( $edges as $type )
            $tables[] = array( 'name' => $type, 'kind' => 'edge' );
        return $tables;
    }

    public function nativeRows( $db, array $table, $skip, $limit )
    {
        $f = $this->idFunction();
        if ( $table['kind'] === 'edge' )
            $cypher = 'MATCH (a)-[r:' . self::quote( $table['name'] ) . ']->(b) WITH a, r, b ORDER BY ' . $f . '(r) SKIP ' . (int)$skip . ' LIMIT ' . (int)$limit
                    . ' RETURN ' . $f . '(r) AS id, ' . $f . '(a) AS `from`, ' . $f . '(b) AS `to`, properties(r) AS p';
        else
            $cypher = 'MATCH (n:' . self::quote( $table['name'] ) . ') WITH n ORDER BY ' . $f . '(n) SKIP ' . (int)$skip . ' LIMIT ' . (int)$limit
                    . ' RETURN ' . $f . '(n) AS id, properties(n) AS p';
        $results = $this->run( $db, array( array( $cypher, array() ) ), false );
        if ( $results === false )
            return false;
        $rows = array();
        foreach ( $results[0] as $r )
            $rows[] = array( 'id' => (string)$r['id'], 'from' => isset( $r['from'] ) ? (string)$r['from'] : null, 'to' => isset( $r['to'] ) ? (string)$r['to'] : null,
                             'props' => self::unflatten( is_array( $r['p'] ) ? $r['p'] : array() ) );
        return $rows;
    }
}
?>
