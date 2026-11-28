<?php
/**
 * File containing the expCosmosDBReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads a database of Azure Cosmos DB for NoSQL (the SQL API) for an import (exp:cosmosdb:import), through its REST
 * API, signed with the account's key (master key authorization, HMAC-SHA256). Works against the Cosmos DB emulator
 * the same way (its well-known key; its certificate is self-signed: VerifyTLS disabled or its CA file).
 *
 * Every container of the database becomes a table; doc_id is the document's id. A container's partition key, when
 * it is a top-level field other than id, is a column and part of the primary key (an id is unique only within its
 * partition). The fields of Cosmos DB itself (_rid, _self, _etag, _attachments, _ts) are left out. Documents are read
 * with the read feed of the container, a page at a time (x-ms-continuation).
 *
 *   $reader = new expCosmosDBReader( $http, 'https://myaccount.documents.azure.com', 'shop', $accountKey );
 *
 * @since 6.0.15
 * @package kernel
 */
class expCosmosDBReader extends expCloudNoSQLReader
{
    /** The REST API version of the requests */
    const API_VERSION = '2018-12-31';

    /** The fields of Cosmos DB itself */
    const SYSTEM_FIELDS = array( 'id', '_rid', '_self', '_etag', '_attachments', '_ts', '_lsn' );

    /** @var string scheme://host[:port] */
    protected $endpoint;

    /** @var string */
    protected $database;

    /** @var string the account key, base64 */
    protected $key;

    /** @var array container => partition key field ('' when none or nested) */
    protected $partitionKeys = array();

    /** @var callable|null tests: returns the time to sign with */
    public $clock = null;

    /**
     * @param expCloudNoSQLHttp $http
     * @param string $endpoint scheme://host[:port]
     * @param string $database the database id
     * @param string $key the account's primary or secondary key (or a read-only key)
     * @param int $sampleSize
     */
    public function __construct( expCloudNoSQLHttp $http, $endpoint, $database, $key, $sampleSize = self::SAMPLE_SIZE )
    {
        $this->endpoint = rtrim( (string)$endpoint, '/' );
        $this->database = (string)$database;
        $this->key = trim( (string)$key );
        if ( $this->key === '' || base64_decode( $this->key, true ) === false )
            throw new RuntimeException( 'The Cosmos DB key must be the account key (base64), from a secret' );
        parent::__construct( $http, 'cosmosdb://' . preg_replace( '#^https?://#', '', $this->endpoint ) . '/' . $this->database, $sampleSize );
    }

    public function name()
    {
        return 'cosmosdb';
    }

    public function format()
    {
        return 'Azure Cosmos DB for NoSQL';
    }

    protected function systemFields()
    {
        return self::SYSTEM_FIELDS;
    }

    protected function collections()
    {
        $names = array();
        $this->feed( 'colls', 'dbs/' . $this->database, 'DocumentCollections', function ( array $container ) use ( &$names ) {
            if ( !isset( $container['id'] ) )
                return;
            $paths = isset( $container['partitionKey']['paths'] ) ? (array)$container['partitionKey']['paths'] : array();
            $field = count( $paths ) === 1 && preg_match( '#^/([^/]+)$#', (string)$paths[0], $m ) && $m[1] !== 'id' ? $m[1] : '';
            $this->partitionKeys[(string)$container['id']] = $field;
            $names[] = (string)$container['id'];
        }, null, 'The containers cannot be listed' );
        return $names;
    }

    public function table( $table )
    {
        if ( isset( $this->tables[$table] ) )
            return $this->tables[$table];
        $description = parent::table( $table );
        $collection = $this->collectionOf( $table );
        $pk = isset( $this->partitionKeys[$collection] ) ? $this->partitionKeys[$collection] : '';
        if ( $pk !== '' )
        {
            $field = isset( $description['fields'][$pk] ) ? $description['fields'][$pk] : array( 'type' => 'text', 'length' => 255, 'scale' => 0, 'auto' => false );
            if ( $field['type'] === 'memo' || $field['type'] === 'boolean' )
                $field = array( 'type' => 'text', 'length' => 255, 'scale' => 0, 'auto' => false );
            $field['not_null'] = true;
            unset( $description['fields'][$pk] );
            $description['fields'] = array( $pk => $field ) + $description['fields'];
            $description['primary'] = array( $pk, self::KEY_COLUMN );
        }
        return $this->tables[$table] = $description;
    }

    protected function scan( $collection, callable $each, $limit = null )
    {
        return $this->feed( 'docs', 'dbs/' . $this->database . '/colls/' . $collection, 'Documents', function ( array $doc ) use ( $each ) {
            $each( isset( $doc['id'] ) ? (string)$doc['id'] : '', $doc );
        }, $limit, "The documents of $collection cannot be read" );
    }

    /**
     * A read feed (a list of resources), a page at a time.
     *
     * @param string $type colls, docs
     * @param string $link the parent's resource link (dbs/<db>, dbs/<db>/colls/<container>)
     * @param string $listKey the answer's list (DocumentCollections, Documents)
     * @param callable $each
     * @param int|null $limit
     * @param string $what
     * @return int
     */
    protected function feed( $type, $link, $listKey, callable $each, $limit, $what )
    {
        $count = 0;
        $continuation = null;
        $path = '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $link ) ) ) . '/' . $type;
        do
        {
            $time = $this->clock ? call_user_func( $this->clock ) : time();
            $date = gmdate( 'D, d M Y H:i:s \G\M\T', $time );
            $headers = array(
                'Accept: application/json',
                'x-ms-date: ' . $date,
                'x-ms-version: ' . self::API_VERSION,
                'x-ms-max-item-count: ' . ( $limit !== null ? min( self::PAGE_SIZE, $limit - $count ) : self::PAGE_SIZE ),
                'authorization: ' . self::authorization( 'GET', $type, $link, $date, $this->key ),
            );
            if ( $continuation !== null )
                $headers[] = 'x-ms-continuation: ' . $continuation;
            list( $status, $page, $received ) = $this->http->request( 'GET', $this->endpoint . $path, $headers );
            if ( $status !== 200 || !is_array( $page ) )
                throw $this->failure( $what, $status, $page );
            foreach ( isset( $page[$listKey] ) ? (array)$page[$listKey] : array() as $resource )
            {
                $each( (array)$resource );
                if ( $limit !== null && ++$count >= $limit )
                    return $count;
                if ( $limit === null )
                    $count++;
            }
            $continuation = isset( $received['x-ms-continuation'] ) && $received['x-ms-continuation'] !== '' ? (string)$received['x-ms-continuation'] : null;
        }
        while ( $continuation !== null );
        return $count;
    }

    /**
     * The authorization header's value of a request, master key authorization (pure).
     *
     * @param string $verb
     * @param string $resourceType dbs, colls, docs ('' for the account)
     * @param string $resourceLink e.g. dbs/shop/colls/orders (not encoded)
     * @param string $date the x-ms-date header (RFC 1123)
     * @param string $key the account key, base64
     * @return string URL-encoded, as the header takes it
     */
    public static function authorization( $verb, $resourceType, $resourceLink, $date, $key )
    {
        $text = strtolower( $verb ) . "\n" . strtolower( $resourceType ) . "\n" . $resourceLink . "\n" . strtolower( $date ) . "\n\n";
        $signature = base64_encode( hash_hmac( 'sha256', $text, (string)base64_decode( $key ), true ) );
        return rawurlencode( 'type=master&ver=1.0&sig=' . $signature );
    }
}
?>
