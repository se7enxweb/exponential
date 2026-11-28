<?php
/**
 * File containing the expNeptuneStore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * Amazon Neptune through its openCypher HTTPS endpoint (POST /openCypher, port 8182): the store of the Neptune
 * driver (expNeptuneDB) and the imports (exp:neptune:import).
 *
 * A Neptune cluster holds one graph, so a "database" of the driver is a name its rows carry (exp_db): several
 * connections can share a cluster. Each statement is its own request and transaction (the endpoint takes one
 * query); a write's revision check is part of its statement, so a conflict is still found, but a batch is not
 * atomic. Neptune has no constraints: two writers making the same new row at the same moment can both succeed.
 *
 * Authentication: a cluster without IAM database authentication, or one reached through a proxy that signs the
 * requests (Signature Version 4 is not done here). The user and password, when given, are sent as basic
 * authentication (for such a proxy). Neptune is a service of AWS only: this store is not tested against it.
 *
 * @since 6.0.15
 * @package lib
 */
class expNeptuneStore extends expCypherStore
{
    /** @var string|null */
    protected $version = null;

    public function product()
    {
        return 'Amazon Neptune';
    }

    protected function namespaced()
    {
        return true;
    }

    protected function idFunction()
    {
        return 'id';
    }

    public function serverVersion()
    {
        if ( $this->version !== null )
            return $this->version;
        list( $status, $answer ) = $this->http->request( 'GET', '/status' );
        if ( $status !== 200 || !is_array( $answer ) )
        {
            $this->LastError = 'Neptune does not answer at ' . $this->http->base() . ': ' . self::reason( $status, $answer );
            return false;
        }
        return $this->version = isset( $answer['dbEngineVersion'] ) ? (string)$answer['dbEngineVersion'] : '';
    }

    /** An HTTP answer's error as text (pure) */
    public static function reason( $status, $answer )
    {
        if ( is_array( $answer ) && isset( $answer['detailedMessage'] ) )
            return ( isset( $answer['code'] ) ? $answer['code'] . ': ' : '' ) . $answer['detailedMessage'] . " (HTTP $status)";
        if ( is_array( $answer ) && isset( $answer['reason'] ) )
            return $answer['reason'] . " (HTTP $status)";
        return "HTTP $status";
    }

    public function run( $db, array $statements, $atomic = true )
    {
        $out = array();
        foreach ( $statements as $s )
        {
            $form = 'query=' . rawurlencode( $s[0] );
            if ( $s[1] )
                $form .= '&parameters=' . rawurlencode( json_encode( (object)$s[1], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION ) );
            list( $status, $answer ) = $this->http->request( 'POST', '/openCypher', $form, array( 'Content-Type: application/x-www-form-urlencoded' ) );
            if ( $status !== 200 || !is_array( $answer ) )
            {
                $this->LastError = self::reason( $status, $answer );
                return false;
            }
            $out[] = isset( $answer['results'] ) ? (array)$answer['results'] : array();
        }
        return $out;
    }

    public function listDatabases()
    {
        $rows = $this->run( '', array( array( 'MATCH (n:' . self::ROW_LABEL . ') RETURN DISTINCT n.' . self::quote( 'exp_db' ) . ' AS name', array() ) ) );
        if ( $rows === false )
            return false;
        return array_values( array_filter( array_map( function ( $r ) { return (string)$r['name']; }, $rows[0] ), 'strlen' ) );
    }

    public function databaseExists( $db )
    {
        // a name the rows carry: it exists as soon as the cluster answers
        return $this->serverVersion() === false ? null : true;
    }

    public function createDatabase( $db )
    {
        return $this->serverVersion() !== false;
    }

    public function dropDatabase( $db )
    {
        return $this->run( $db, array( array( 'MATCH (n:' . self::ROW_LABEL . ') WHERE n.' . self::quote( 'exp_db' ) . ' = $db DETACH DELETE n', array( 'db' => (string)$db ) ) ) ) !== false;
    }
}
?>
