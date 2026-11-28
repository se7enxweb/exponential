<?php
/**
 * File containing the expFirestoreReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads a Google Cloud Firestore database (native mode) for an import (exp:firestore:import), through Firestore's REST
 * API (v1). Works against the Firestore emulator the same way (no token there).
 *
 * Every top-level collection (listCollectionIds) becomes a table; doc_id is the document's id (the last part of its
 * name). Sub-collections are not read. Documents are listed in the order of their names, a page at a time
 * (pageToken). Values: see expGoogleAuth::value().
 *
 *   $reader = new expFirestoreReader( $http, 'https://firestore.googleapis.com', 'my-project', '(default)', $auth );
 *
 * @since 6.0.15
 * @package kernel
 */
class expFirestoreReader extends expCloudNoSQLReader
{
    /** The default database of a project */
    const DEFAULT_DATABASE = '(default)';

    /** @var string scheme://host[:port] */
    protected $endpoint;

    /** @var string projects/<project>/databases/<database>/documents */
    protected $root;

    /** @var expGoogleAuth */
    protected $auth;

    /**
     * @param expCloudNoSQLHttp $http
     * @param string $endpoint scheme://host[:port]
     * @param string $project
     * @param string $database (default) when empty
     * @param expGoogleAuth $auth
     * @param int $sampleSize
     */
    public function __construct( expCloudNoSQLHttp $http, $endpoint, $project, $database, expGoogleAuth $auth, $sampleSize = self::SAMPLE_SIZE )
    {
        $this->endpoint = rtrim( (string)$endpoint, '/' );
        $database = (string)$database !== '' ? (string)$database : self::DEFAULT_DATABASE;
        $this->root = 'projects/' . rawurlencode( (string)$project ) . '/databases/' . rawurlencode( $database ) . '/documents';
        $this->auth = $auth;
        parent::__construct( $http, 'firestore://' . preg_replace( '#^https?://#', '', $this->endpoint ) . '/' . $project . '/' . $database, $sampleSize );
    }

    /**
     * The project and the database of a connection's Database, project or project/database (pure).
     *
     * @param string $database
     * @return array( project, database )
     */
    public static function split( $database )
    {
        $parts = explode( '/', trim( (string)$database, '/' ), 2 );
        return array( $parts[0], isset( $parts[1] ) && $parts[1] !== '' ? $parts[1] : self::DEFAULT_DATABASE );
    }

    public function name()
    {
        return 'firestore';
    }

    public function format()
    {
        return 'Google Cloud Firestore' . ( $this->auth->hasCredentials() ? '' : ' (no token: emulator)' );
    }

    protected function collections()
    {
        $ids = array();
        $token = null;
        do
        {
            $request = array( 'pageSize' => 300 );
            if ( $token !== null )
                $request['pageToken'] = $token;
            $page = $this->call( 'POST', '/v1/' . $this->root . ':listCollectionIds', $request, 'The collections cannot be listed' );
            foreach ( isset( $page['collectionIds'] ) ? (array)$page['collectionIds'] : array() as $id )
                $ids[] = (string)$id;
            $token = !empty( $page['nextPageToken'] ) ? (string)$page['nextPageToken'] : null;
        }
        while ( $token !== null );
        return $ids;
    }

    protected function scan( $collection, callable $each, $limit = null )
    {
        $count = 0;
        $token = null;
        do
        {
            $size = $limit !== null ? min( self::PAGE_SIZE, $limit - $count ) : self::PAGE_SIZE;
            $query = '?pageSize=' . $size . ( $token !== null ? '&pageToken=' . rawurlencode( $token ) : '' );
            $page = $this->call( 'GET', '/v1/' . $this->root . '/' . rawurlencode( $collection ) . $query, null, "The documents of $collection cannot be read" );
            foreach ( isset( $page['documents'] ) ? (array)$page['documents'] : array() as $document )
            {
                $name = isset( $document['name'] ) ? (string)$document['name'] : '';
                $each( (string)substr( strrchr( '/' . $name, '/' ), 1 ), expGoogleAuth::fields( isset( $document['fields'] ) ? (array)$document['fields'] : array() ) );
                if ( $limit !== null && ++$count >= $limit )
                    return $count;
                if ( $limit === null )
                    $count++;
            }
            $token = !empty( $page['nextPageToken'] ) ? (string)$page['nextPageToken'] : null;
        }
        while ( $token !== null );
        return $count;
    }

    /**
     * One request.
     *
     * @param string $method
     * @param string $path
     * @param array|null $request sent as JSON
     * @param string $what
     * @return array
     * @throws RuntimeException
     */
    protected function call( $method, $path, $request, $what )
    {
        $headers = array( 'Accept: application/json' );
        if ( $request !== null )
            $headers[] = 'Content-Type: application/json';
        $authorization = $this->auth->header();
        // without credentials (the emulator): the emulator's admin token, as listing the collections is an admin
        // operation there ("Metadata operations require admin authentication", measured with the emulator of
        // google-cloud-cli)
        $headers[] = $authorization !== null ? $authorization : 'Authorization: Bearer owner';
        list( $status, $page ) = $this->http->request( $method, $this->endpoint . $path, $headers,
                                                       $request !== null ? json_encode( (object)$request, JSON_UNESCAPED_SLASHES ) : null );
        if ( $status !== 200 || !is_array( $page ) )
        {
            // an empty answer of a list is an empty list
            if ( $status === 200 )
                return array();
            throw $this->failure( $what, $status, $page );
        }
        return $page;
    }
}
?>
