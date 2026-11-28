<?php
/**
 * File containing the expDatastoreReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads Google Cloud Datastore (or Firestore in Datastore mode) for an import (exp:datastore:import), through
 * Datastore's REST API (v1, runQuery). Works against the Datastore emulator the same way (no token there).
 *
 * Every kind of the namespace (the kindless query of __kind__; the kinds of Datastore itself, __*__, left out) becomes
 * a table; doc_id is the key's name or id (the last element of its path). Entities are read with a query of their
 * kind, a page at a time (endCursor). Values: see expGoogleAuth::value(); a key value becomes its path as text.
 *
 *   $reader = new expDatastoreReader( $http, 'https://datastore.googleapis.com', 'my-project', '', $auth );
 *
 * @since 6.0.15
 * @package kernel
 */
class expDatastoreReader extends expCloudNoSQLReader
{
    /** @var string scheme://host[:port] */
    protected $endpoint;

    /** @var string */
    protected $project;

    /** @var string '' for the default namespace */
    protected $namespace;

    /** @var string '' for the default database */
    protected $databaseId;

    /** @var expGoogleAuth */
    protected $auth;

    /**
     * @param expCloudNoSQLHttp $http
     * @param string $endpoint scheme://host[:port]
     * @param string $project
     * @param string $namespace '' for the default namespace
     * @param expGoogleAuth $auth
     * @param int $sampleSize
     * @param string $databaseId '' for the project's default database
     */
    public function __construct( expCloudNoSQLHttp $http, $endpoint, $project, $namespace, expGoogleAuth $auth, $sampleSize = self::SAMPLE_SIZE, $databaseId = '' )
    {
        $this->endpoint = rtrim( (string)$endpoint, '/' );
        $this->project = (string)$project;
        $this->namespace = (string)$namespace;
        $this->databaseId = (string)$databaseId;
        $this->auth = $auth;
        parent::__construct( $http, 'datastore://' . preg_replace( '#^https?://#', '', $this->endpoint ) . '/' . $this->project
                                    . ( $this->namespace !== '' ? '/' . $this->namespace : '' ), $sampleSize );
    }

    /**
     * The project and the namespace of a connection's Database, project or project/namespace (pure).
     *
     * @param string $database
     * @return array( project, namespace )
     */
    public static function split( $database )
    {
        $parts = explode( '/', trim( (string)$database, '/' ), 2 );
        return array( $parts[0], isset( $parts[1] ) ? $parts[1] : '' );
    }

    public function name()
    {
        return 'datastore';
    }

    public function format()
    {
        return 'Google Cloud Datastore' . ( $this->auth->hasCredentials() ? '' : ' (no token: emulator)' );
    }

    protected function collections()
    {
        $kinds = array();
        $this->query( '__kind__', function ( $key, array $doc, array $entity ) use ( &$kinds ) {
            if ( $key !== '' && strncmp( $key, '__', 2 ) !== 0 )
                $kinds[] = $key;
        }, null, true );
        return $kinds;
    }

    protected function scan( $collection, callable $each, $limit = null )
    {
        return $this->query( $collection, function ( $key, array $doc ) use ( $each ) {
            $each( $key, $doc );
        }, $limit, false );
    }

    /**
     * The entities of a kind, a page at a time.
     *
     * @param string $kind
     * @param callable $each ( key, properties, entity )
     * @param int|null $limit
     * @param bool $keysOnly
     * @return int
     */
    protected function query( $kind, callable $each, $limit, $keysOnly )
    {
        $count = 0;
        $cursor = null;
        $partition = array( 'projectId' => $this->project );
        if ( $this->namespace !== '' )
            $partition['namespaceId'] = $this->namespace;
        if ( $this->databaseId !== '' )
            $partition['databaseId'] = $this->databaseId;
        do
        {
            $query = array( 'kind' => array( array( 'name' => $kind ) ), 'limit' => $limit !== null ? min( self::PAGE_SIZE, $limit - $count ) : self::PAGE_SIZE );
            if ( $keysOnly )
                $query['projection'] = array( array( 'property' => array( 'name' => '__key__' ) ) );
            if ( $cursor !== null )
                $query['startCursor'] = $cursor;
            $request = array( 'partitionId' => $partition, 'query' => $query );
            if ( $this->databaseId !== '' )
                $request['databaseId'] = $this->databaseId;
            $page = $this->call( '/v1/projects/' . rawurlencode( $this->project ) . ':runQuery', $request,
                                 $kind === '__kind__' ? 'The kinds cannot be listed' : "The entities of $kind cannot be read" );
            $batch = isset( $page['batch'] ) ? (array)$page['batch'] : array();
            $results = isset( $batch['entityResults'] ) ? (array)$batch['entityResults'] : array();
            foreach ( $results as $result )
            {
                $entity = isset( $result['entity'] ) ? (array)$result['entity'] : array();
                $path = isset( $entity['key']['path'] ) ? (array)$entity['key']['path'] : array();
                $last = $path ? end( $path ) : array();
                $key = isset( $last['name'] ) ? (string)$last['name'] : ( isset( $last['id'] ) ? (string)$last['id'] : '' );
                $each( $key, expGoogleAuth::fields( isset( $entity['properties'] ) ? (array)$entity['properties'] : array() ), $entity );
                if ( $limit !== null && ++$count >= $limit )
                    return $count;
                if ( $limit === null )
                    $count++;
            }
            $more = isset( $batch['moreResults'] ) ? (string)$batch['moreResults'] : 'NO_MORE_RESULTS';
            $cursor = $results && $more !== 'NO_MORE_RESULTS' && !empty( $batch['endCursor'] ) ? (string)$batch['endCursor'] : null;
        }
        while ( $cursor !== null );
        return $count;
    }

    /**
     * One request.
     *
     * @param string $path
     * @param array $request
     * @param string $what
     * @return array
     * @throws RuntimeException
     */
    protected function call( $path, array $request, $what )
    {
        $headers = array( 'Accept: application/json', 'Content-Type: application/json' );
        $authorization = $this->auth->header();
        if ( $authorization !== null )
            $headers[] = $authorization;
        list( $status, $page ) = $this->http->request( 'POST', $this->endpoint . $path, $headers, json_encode( $request, JSON_UNESCAPED_SLASHES ) );
        if ( $status !== 200 || !is_array( $page ) )
            throw $this->failure( $what, $status, $page );
        return $page;
    }
}
?>
