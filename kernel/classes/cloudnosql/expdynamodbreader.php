<?php
/**
 * File containing the expDynamoDBReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads the tables of Amazon DynamoDB for an import (exp:dynamodb:import), through DynamoDB's HTTP API (JSON 1.0,
 * requests signed with AWS Signature Version 4; no SDK needed). Works against DynamoDB Local the same way.
 *
 * Every table of the region (ListTables) becomes a table. Its key attributes (DescribeTable: the partition key and
 * the sort key) are the primary key; the other columns are the top-level attributes of a sample of its items. Items
 * are read with Scan, a page at a time (ExclusiveStartKey). Attribute values: S and N as text and numbers, BOOL as
 * 1/0, NULL as null, B as base64 text, M, L and the sets as JSON text.
 *
 *   $reader = new expDynamoDBReader( $http, 'https://dynamodb.eu-central-1.amazonaws.com', 'eu-central-1', $keyId, $secretKey );
 *
 * @since 6.0.15
 * @package kernel
 */
class expDynamoDBReader extends expCloudNoSQLReader
{
    /** The API version of the requests */
    const TARGET = 'DynamoDB_20120810';

    /** @var string scheme://host[:port] */
    protected $endpoint;

    /** @var string */
    protected $region;

    /** @var string */
    protected $accessKeyId;

    /** @var string */
    protected $secretAccessKey;

    /** @var string */
    protected $sessionToken;

    /** @var array collection => key attributes */
    protected $keys = array();

    /** @var callable|null tests: returns the time to sign with */
    public $clock = null;

    /**
     * @param expCloudNoSQLHttp $http
     * @param string $endpoint scheme://host[:port] (expCloudNoSQLHttp::base())
     * @param string $region e.g. eu-central-1
     * @param string $accessKeyId
     * @param string $secretAccessKey
     * @param string $sessionToken temporary credentials only
     * @param int $sampleSize
     */
    public function __construct( expCloudNoSQLHttp $http, $endpoint, $region, $accessKeyId, $secretAccessKey, $sessionToken = '', $sampleSize = self::SAMPLE_SIZE )
    {
        $this->endpoint = rtrim( (string)$endpoint, '/' );
        $this->region = (string)$region;
        $this->accessKeyId = (string)$accessKeyId;
        $this->secretAccessKey = (string)$secretAccessKey;
        $this->sessionToken = (string)$sessionToken;
        parent::__construct( $http, 'dynamodb://' . preg_replace( '#^https?://#', '', $this->endpoint ) . '/' . $this->region, $sampleSize );
    }

    /** The default endpoint of a region (pure) */
    public static function endpointOf( $region )
    {
        return 'https://dynamodb.' . $region . '.amazonaws.com';
    }

    public function name()
    {
        return 'dynamodb';
    }

    public function format()
    {
        return 'Amazon DynamoDB (' . $this->region . ')';
    }

    protected function collections()
    {
        $tables = array();
        $start = null;
        do
        {
            $request = array( 'Limit' => 100 );
            if ( $start !== null )
                $request['ExclusiveStartTableName'] = $start;
            $page = $this->call( 'ListTables', $request, 'The tables cannot be listed' );
            foreach ( isset( $page['TableNames'] ) ? (array)$page['TableNames'] : array() as $name )
                $tables[] = (string)$name;
            $start = isset( $page['LastEvaluatedTableName'] ) ? (string)$page['LastEvaluatedTableName'] : null;
        }
        while ( $start !== null );
        return $tables;
    }

    protected function keyAttributes( $collection )
    {
        if ( isset( $this->keys[$collection] ) )
            return $this->keys[$collection];
        $page = $this->call( 'DescribeTable', array( 'TableName' => $collection ), "The table $collection cannot be described" );
        $keys = array( 'HASH' => array(), 'RANGE' => array() );
        foreach ( isset( $page['Table']['KeySchema'] ) ? (array)$page['Table']['KeySchema'] : array() as $key )
            if ( isset( $key['AttributeName'], $key['KeyType'], $keys[$key['KeyType']] ) )
                $keys[$key['KeyType']][] = (string)$key['AttributeName'];
        return $this->keys[$collection] = array_merge( $keys['HASH'], $keys['RANGE'] );
    }

    protected function scan( $collection, callable $each, $limit = null )
    {
        $keyNames = $this->keyAttributes( $collection );
        $count = 0;
        $start = null;
        do
        {
            $request = array( 'TableName' => $collection, 'Limit' => $limit !== null ? min( self::PAGE_SIZE, $limit - $count ) : self::PAGE_SIZE );
            if ( $start !== null )
                $request['ExclusiveStartKey'] = $start;
            $page = $this->call( 'Scan', $request, "The items of $collection cannot be read" );
            foreach ( isset( $page['Items'] ) ? (array)$page['Items'] : array() as $item )
            {
                $doc = self::unmarshalItem( $item );
                $key = array();
                foreach ( $keyNames as $name )
                    $key[] = isset( $doc[$name] ) ? (string)$doc[$name] : '';
                $each( implode( '|', $key ), $doc );
                if ( $limit !== null && ++$count >= $limit )
                    return $count;
                if ( $limit === null )
                    $count++;
            }
            $start = isset( $page['LastEvaluatedKey'] ) && $page['LastEvaluatedKey'] ? $page['LastEvaluatedKey'] : null;
        }
        while ( $start !== null );
        return $count;
    }

    /**
     * An item as plain values (pure).
     *
     * @param array $item attribute => typed value
     * @return array
     */
    public static function unmarshalItem( array $item )
    {
        $doc = array();
        foreach ( $item as $name => $value )
            $doc[(string)$name] = self::unmarshal( $value );
        return $doc;
    }

    /**
     * One typed attribute value as a plain value (pure).
     *
     * @param array $value e.g. array( 'N' => '5' )
     * @return mixed
     */
    public static function unmarshal( $value )
    {
        if ( !is_array( $value ) || !$value )
            return null;
        $type = (string)key( $value );
        $v = current( $value );
        switch ( $type )
        {
            case 'S':
            case 'B':
                return (string)$v;
            case 'N':
                return self::number( $v );
            case 'BOOL':
                return (bool)$v;
            case 'NULL':
                return null;
            case 'M':
                return self::unmarshalItem( (array)$v );
            case 'L':
                return array_map( array( __CLASS__, 'unmarshal' ), array_values( (array)$v ) );
            case 'SS':
            case 'BS':
                return array_map( 'strval', array_values( (array)$v ) );
            case 'NS':
                return array_map( array( __CLASS__, 'number' ), array_values( (array)$v ) );
        }
        return null;
    }

    /**
     * A DynamoDB number (text, up to 38 digits) as an integer, a float, or the text when it does not fit (pure).
     *
     * @param string $text
     * @return int|float|string
     */
    public static function number( $text )
    {
        $text = trim( (string)$text );
        if ( preg_match( '/^(-?)0*(\d+)$/', $text, $m ) )
            // up to 18 digits always fit a 64-bit integer; longer ones stay text
            return strlen( $m[2] ) <= 18 ? (int)( $m[1] . $m[2] ) : $m[1] . $m[2];
        return is_numeric( $text ) ? (float)$text : $text;
    }

    /**
     * One API call.
     *
     * @param string $operation ListTables, DescribeTable, Scan
     * @param array $request
     * @param string $what the error's beginning
     * @return array
     * @throws RuntimeException
     */
    protected function call( $operation, array $request, $what )
    {
        $body = json_encode( (object)$request, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION );
        $parts = parse_url( $this->endpoint );
        $host = $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
        $time = $this->clock ? call_user_func( $this->clock ) : time();
        $headers = array(
            'content-type' => 'application/x-amz-json-1.0',
            'host' => $host,
            'x-amz-date' => gmdate( 'Ymd\THis\Z', $time ),
            'x-amz-target' => self::TARGET . '.' . $operation,
        );
        if ( $this->sessionToken !== '' )
            $headers['x-amz-security-token'] = $this->sessionToken;
        $headers['authorization'] = self::sign( 'POST', '/', '', $headers, $body, 'dynamodb', $this->region, $this->accessKeyId, $this->secretAccessKey );
        $lines = array();
        foreach ( $headers as $name => $value )
            if ( $name !== 'host' )
                $lines[] = $name . ': ' . $value;
        list( $status, $page ) = $this->http->request( 'POST', $this->endpoint . '/', $lines, $body );
        if ( $status !== 200 || !is_array( $page ) )
            throw $this->failure( $what, $status, $page );
        return $page;
    }

    /**
     * The Authorization header of a request, AWS Signature Version 4 (pure).
     *
     * @param string $method
     * @param string $path the URI path, encoded
     * @param string $query the canonical query string ('' when none)
     * @param array $headers lower-case name => value; must hold host and x-amz-date (Ymd\THis\Z)
     * @param string $body
     * @param string $service dynamodb
     * @param string $region
     * @param string $accessKeyId
     * @param string $secretAccessKey
     * @return string
     */
    public static function sign( $method, $path, $query, array $headers, $body, $service, $region, $accessKeyId, $secretAccessKey )
    {
        $canonical = array();
        foreach ( $headers as $name => $value )
            $canonical[strtolower( trim( $name ) )] = preg_replace( '/\s+/', ' ', trim( (string)$value ) );
        unset( $canonical['authorization'] );
        ksort( $canonical, SORT_STRING );
        $signed = implode( ';', array_keys( $canonical ) );
        $headerLines = '';
        foreach ( $canonical as $name => $value )
            $headerLines .= $name . ':' . $value . "\n";
        $request = implode( "\n", array( strtoupper( $method ), $path, $query, $headerLines, $signed, hash( 'sha256', (string)$body ) ) );
        $amzDate = $canonical['x-amz-date'];
        $date = substr( $amzDate, 0, 8 );
        $scope = "$date/$region/$service/aws4_request";
        $toSign = "AWS4-HMAC-SHA256\n$amzDate\n$scope\n" . hash( 'sha256', $request );
        $key = hash_hmac( 'sha256', $date, 'AWS4' . $secretAccessKey, true );
        $key = hash_hmac( 'sha256', $region, $key, true );
        $key = hash_hmac( 'sha256', $service, $key, true );
        $key = hash_hmac( 'sha256', 'aws4_request', $key, true );
        $signature = hash_hmac( 'sha256', $toSign, $key );
        return "AWS4-HMAC-SHA256 Credential=$accessKeyId/$scope, SignedHeaders=$signed, Signature=$signature";
    }
}
?>
