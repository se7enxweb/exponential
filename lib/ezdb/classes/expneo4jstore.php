<?php
/**
 * File containing the expNeo4jStore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * Neo4j through its HTTP API (POST /db/{database}/tx/commit, Cypher; port 7474, 7473 with TLS): the store of the
 * Neo4j driver (expNeo4jDB) and the imports (exp:neo4j:import). The statements of one write go in one request,
 * one transaction. A database is a Neo4j database (Enterprise makes and drops them with CREATE/DROP DATABASE;
 * Community has the one named neo4j). The driver's rows get a unique constraint on ExpDoc._id.
 *
 * Bolt is not used: it needs a PHP library or extension, and the HTTP API carries the same Cypher.
 *
 * @since 6.0.15
 * @package lib
 */
class expNeo4jStore extends expCypherStore
{
    /** @var string */
    protected $version = null;

    public function product()
    {
        return 'Neo4j';
    }

    protected function idFunction()
    {
        // Neo4j 5 and later: elementId() (id() is deprecated); 4.x has only id()
        $version = $this->serverVersion();
        return $version !== false && (int)$version >= 5 ? 'elementId' : 'id';
    }

    public function serverVersion()
    {
        if ( $this->version !== null )
            return $this->version;
        list( $status, $answer ) = $this->http->request( 'GET', '/' );
        if ( $status !== 200 || !is_array( $answer ) )
        {
            $this->LastError = 'Neo4j does not answer at ' . $this->http->base() . ': ' . self::reason( $status, $answer );
            return false;
        }
        $version = isset( $answer['neo4j_version'] ) ? (string)$answer['neo4j_version'] : '';
        if ( $version === '' )
        {
            // the discovery document of a server with authentication on the root: the version through dbms.components
            $rows = $this->run( 'system', array( array( 'CALL dbms.components() YIELD versions RETURN versions[0] AS v', array() ) ), false );
            $version = $rows !== false && isset( $rows[0][0]['v'] ) ? (string)$rows[0][0]['v'] : '';
        }
        return $this->version = $version;
    }

    /** An HTTP answer's error as text (pure) */
    public static function reason( $status, $answer )
    {
        if ( is_array( $answer ) && isset( $answer['errors'][0]['message'] ) )
            return $answer['errors'][0]['code'] . ': ' . $answer['errors'][0]['message'] . " (HTTP $status)";
        if ( is_array( $answer ) && isset( $answer['reason'] ) )
            return $answer['reason'] . " (HTTP $status)";
        return "HTTP $status";
    }

    public function run( $db, array $statements, $atomic = true )
    {
        if ( !$statements )
            return array();
        $body = array( 'statements' => array() );
        foreach ( $statements as $s )
            $body['statements'][] = array( 'statement' => $s[0], 'parameters' => (object)$s[1] );
        list( $status, $answer ) = $this->http->request( 'POST', '/db/' . rawurlencode( (string)$db ) . '/tx/commit', $body );
        if ( $status !== 200 || !is_array( $answer ) || !empty( $answer['errors'] ) )
        {
            $this->LastError = self::reason( $status, $answer );
            return false;
        }
        $out = array();
        foreach ( isset( $answer['results'] ) ? $answer['results'] : array() as $result )
        {
            $rows = array();
            foreach ( $result['data'] as $data )
                $rows[] = array_combine( $result['columns'], $data['row'] );
            $out[] = $rows;
        }
        return $out;
    }

    protected function prepare( $db )
    {
        if ( isset( $this->prepared[$db] ) )
            return true;
        // a schema statement runs in a transaction of its own; one that exists already is no error
        $ok = $this->run( $db, array( array( 'CREATE CONSTRAINT exp_doc_id IF NOT EXISTS FOR (n:' . self::ROW_LABEL . ') REQUIRE n.' . self::quote( '_id' ) . ' IS UNIQUE', array() ) ) );
        if ( $ok === false && strpos( $this->LastError, 'EquivalentSchemaRule' ) === false )
            return false;
        return $this->prepared[$db] = true;
    }

    public function listDatabases()
    {
        $rows = $this->run( 'system', array( array( 'SHOW DATABASES YIELD name RETURN DISTINCT name', array() ) ), false );
        if ( $rows === false )
            return false;
        return array_values( array_filter( array_map( function ( $r ) { return (string)$r['name']; }, $rows[0] ), function ( $n ) { return $n !== 'system'; } ) );
    }

    public function databaseExists( $db )
    {
        $rows = $this->run( $db, array( array( 'RETURN 1 AS one', array() ) ), false );
        if ( $rows !== false )
            return true;
        return strpos( $this->LastError, 'DatabaseNotFound' ) !== false ? false : null;
    }

    public function createDatabase( $db )
    {
        // Enterprise only; Community answers with an error (its one database is neo4j)
        return $this->run( 'system', array( array( 'CREATE DATABASE ' . self::quote( $db ) . ' IF NOT EXISTS WAIT', array() ) ), false ) !== false;
    }

    public function dropDatabase( $db )
    {
        if ( $this->run( 'system', array( array( 'DROP DATABASE ' . self::quote( $db ) . ' IF EXISTS WAIT', array() ) ), false ) !== false )
            return true;
        // Community: the rows of the driver are deleted instead
        $error = $this->LastError;
        if ( $this->run( $db, array( array( 'MATCH (n:' . self::ROW_LABEL . ') DETACH DELETE n', array() ) ) ) !== false )
            return true;
        $this->LastError = $error;
        return false;
    }

    protected function labels( $db )
    {
        $results = $this->run( $db, array( array( 'CALL db.labels() YIELD label RETURN label AS name', array() ),
                                           array( 'CALL db.relationshipTypes() YIELD relationshipType RETURN relationshipType AS name', array() ) ), false );
        if ( $results === false )
            return parent::labels( $db );
        return array( array_map( function ( $r ) { return (string)$r['name']; }, $results[0] ),
                      array_map( function ( $r ) { return (string)$r['name']; }, $results[1] ) );
    }
}
?>
