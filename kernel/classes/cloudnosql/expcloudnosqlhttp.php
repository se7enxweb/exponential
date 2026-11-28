<?php
/**
 * File containing the expCloudNoSQLHttp class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The HTTP client of the cloud document database imports (Amazon DynamoDB, Google Firestore, Google Cloud Datastore,
 * Azure Cosmos DB): JSON requests over PHP's curl extension, one handle per client so the connection is kept, the
 * response headers returned with the body (Cosmos DB pages by a header).
 *
 * The client never writes a request or its headers anywhere: the signatures and tokens the readers put into the
 * headers stay in memory. Tests give it a stand-in: any callable( $method, $url, array $headers, $body ) returning
 * array( status, decoded body[, array lower-case header => value] ).
 *
 * @since 6.0.15
 * @package kernel
 */
class expCloudNoSQLHttp
{
    /** @var array curl options of TLS and timeouts */
    protected $options;

    /** @var resource|CurlHandle|null */
    protected $handle = null;

    /** @var callable|null a stand-in (tests) */
    protected $transport = null;

    /** @var int requests sent */
    public $Requests = 0;

    /**
     * @param array $settings ConnectTimeout, RequestTimeout, TLSCAFile, TLSVerifyPeer (enabled, disabled); 'transport' => a stand-in
     */
    public function __construct( array $settings = array() )
    {
        $this->options = array(
            CURLOPT_CONNECTTIMEOUT => isset( $settings['ConnectTimeout'] ) ? max( 1, (int)$settings['ConnectTimeout'] ) : 5,
            CURLOPT_TIMEOUT => isset( $settings['RequestTimeout'] ) ? max( 1, (int)$settings['RequestTimeout'] ) : 60,
        );
        if ( !empty( $settings['TLSCAFile'] ) )
            $this->options[CURLOPT_CAINFO] = (string)$settings['TLSCAFile'];
        if ( isset( $settings['TLSVerifyPeer'] ) && $settings['TLSVerifyPeer'] === 'disabled' )
        {
            $this->options[CURLOPT_SSL_VERIFYPEER] = false;
            $this->options[CURLOPT_SSL_VERIFYHOST] = 0;
        }
        if ( isset( $settings['transport'] ) && is_callable( $settings['transport'] ) )
            $this->transport = $settings['transport'];
    }

    /** Whether PHP can reach the services (curl) */
    public static function available()
    {
        return function_exists( 'curl_init' );
    }

    /**
     * One request.
     *
     * @param string $method GET, POST ...
     * @param string $url the whole URL
     * @param string[] $headers "Name: value" lines
     * @param string|null $body sent as it is (null: none)
     * @return array( int status (0: no answer), mixed decoded body, array lower-case header name => value )
     */
    public function request( $method, $url, array $headers = array(), $body = null )
    {
        $this->Requests++;
        if ( $this->transport !== null )
        {
            $answer = call_user_func( $this->transport, $method, $url, $headers, $body );
            return array( (int)$answer[0], $answer[1], isset( $answer[2] ) ? (array)$answer[2] : array() );
        }
        if ( $this->handle === null )
            $this->handle = curl_init();
        else
            curl_reset( $this->handle );
        $received = array();
        $options = $this->options + array(
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADERFUNCTION => function ( $handle, $line ) use ( &$received ) {
                $parts = explode( ':', $line, 2 );
                if ( count( $parts ) === 2 )
                    $received[strtolower( trim( $parts[0] ) )] = trim( $parts[1] );
                return strlen( $line );
            },
        );
        if ( $body !== null )
            $options[CURLOPT_POSTFIELDS] = (string)$body;
        curl_setopt_array( $this->handle, $options );
        $raw = curl_exec( $this->handle );
        if ( $raw === false )
        {
            $error = curl_error( $this->handle );
            $this->handle = null;
            return array( 0, array( 'message' => 'unreachable: ' . $error ), array() );
        }
        $status = (int)curl_getinfo( $this->handle, CURLINFO_HTTP_CODE );
        $decoded = $raw === '' ? null : json_decode( (string)$raw, true );
        if ( $decoded === null && $raw !== '' )
            $decoded = array( 'message' => mb_substr( (string)$raw, 0, 300 ) );
        return array( $status, $decoded, $received );
    }

    /**
     * A service's error of a response as text (pure): the message fields the four services use.
     *
     * @param int $status
     * @param mixed $body
     * @return string
     */
    public static function reason( $status, $body )
    {
        $message = '';
        if ( is_array( $body ) )
        {
            if ( isset( $body['error']['message'] ) )
                $message = (string)$body['error']['message'];                       // Google
            elseif ( isset( $body['message'] ) && is_string( $body['message'] ) )
                $message = $body['message'];                                        // DynamoDB, Cosmos DB
            elseif ( isset( $body['Message'] ) && is_string( $body['Message'] ) )
                $message = $body['Message'];
            if ( isset( $body['__type'] ) )
                $message = substr( strrchr( '#' . $body['__type'], '#' ), 1 ) . ( $message !== '' ? ': ' . $message : '' );
            elseif ( isset( $body['code'] ) && is_string( $body['code'] ) )
                $message = $body['code'] . ( $message !== '' ? ': ' . $message : '' );
        }
        $message = preg_replace( '/\s+/', ' ', mb_substr( $message, 0, 300 ) );
        return ( $message !== '' ? $message . ' ' : '' ) . "(HTTP $status)";
    }

    /**
     * The base URL of a server (pure): host, host:port or http(s)://host:port.
     *
     * @param string $server
     * @param int $port 0: the scheme's
     * @param bool $tls https when the server names no scheme
     * @return string scheme://host[:port], no trailing /
     */
    public static function base( $server, $port, $tls )
    {
        $host = trim( (string)$server );
        $scheme = $tls ? 'https' : 'http';
        if ( preg_match( '#^(https?)://(.+)$#i', $host, $m ) )
        {
            $scheme = strtolower( $m[1] );
            $host = $m[2];
        }
        $host = rtrim( $host, '/' );
        if ( $port && !preg_match( '/:\d+$/', $host ) )
            $host .= ':' . (int)$port;
        return $scheme . '://' . $host;
    }
}
?>
