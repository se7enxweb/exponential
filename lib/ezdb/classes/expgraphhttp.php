<?php
/**
 * File containing the expGraphHttp class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * A small JSON client over HTTP (PHP's curl extension) for the graph databases' stores (expNeo4jStore,
 * expNeptuneStore, expArangoDBStore, expSurrealDBStore): one kept connection, basic authentication, TLS and its CA,
 * the time limits of the settings. A body that is an array is sent as JSON, a string as it is.
 *
 * Tests give a transport instead: a callable( $method, $path, $body, $headers ) returning array( status, decoded ).
 *
 * @since 6.0.15
 * @package lib
 */
class expGraphHttp
{
    /** @var string scheme://host:port */
    protected $base;

    /** @var string */
    protected $user;

    /** @var string */
    protected $password;

    /** @var array the curl options of every request */
    protected $options;

    /** @var resource|CurlHandle|null */
    protected $handle = null;

    /** @var callable|null */
    protected $transport = null;

    /** @var int requests sent */
    public $Requests = 0;

    /**
     * @param string $server host, host:port or http(s)://host:port (the first of a comma list)
     * @param int $port the port when $server names none
     * @param int $defaultPort the port without TLS
     * @param int $defaultTLSPort the port with TLS
     * @param string $user
     * @param string $password
     * @param array $settings TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout, RequestTimeout, transport
     */
    public function __construct( $server, $port, $defaultPort, $defaultTLSPort, $user, $password, array $settings = array() )
    {
        $this->base = self::baseOf( $server, $port, $defaultPort, $defaultTLSPort, isset( $settings['TLS'] ) && $settings['TLS'] === 'enabled' );
        $this->user = (string)$user;
        $this->password = (string)$password;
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

    /**
     * The base URL of a server (pure).
     *
     * @param string $server
     * @param int $port
     * @param int $defaultPort
     * @param int $defaultTLSPort
     * @param bool $tls
     * @return string
     */
    public static function baseOf( $server, $port, $defaultPort, $defaultTLSPort, $tls )
    {
        $host = trim( (string)$server );
        $host = $host === '' ? '127.0.0.1' : trim( explode( ',', $host )[0] );
        $scheme = $tls ? 'https' : 'http';
        if ( preg_match( '#^(https?)://(.+)$#i', $host, $m ) )
        {
            $scheme = strtolower( $m[1] );
            $host = $m[2];
        }
        $host = rtrim( $host, '/' );
        if ( !preg_match( '/:\d+$/', $host ) )
            $host .= ':' . ( $port ? (int)$port : ( $scheme === 'https' ? (int)$defaultTLSPort : (int)$defaultPort ) );
        return $scheme . '://' . $host;
    }

    /** @return string */
    public function base()
    {
        return $this->base;
    }

    /** Whether PHP can send the requests (curl) */
    public static function available()
    {
        return function_exists( 'curl_init' );
    }

    /**
     * Sends a request.
     *
     * @param string $method
     * @param string $path from the base, with its query
     * @param mixed $body an array (JSON), a string (as it is) or null
     * @param string[] $headers more headers ("Name: value")
     * @return array( int status (0: no answer), mixed the decoded JSON (or the text when it is none) )
     */
    public function request( $method, $path, $body = null, array $headers = array() )
    {
        $this->Requests++;
        if ( $this->transport !== null )
            return call_user_func( $this->transport, $method, $path, $body, $headers );
        if ( $this->handle === null )
            $this->handle = curl_init();
        else
            curl_reset( $this->handle );
        $contentType = is_string( $body ) ? null : 'Content-Type: application/json';
        foreach ( $headers as $header )
            if ( stripos( $header, 'content-type:' ) === 0 )
                $contentType = null;
        $options = $this->options + array(
            CURLOPT_URL => $this->base . $path,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array_merge( array( 'Accept: application/json' ), $contentType ? array( $contentType ) : array(), $headers ),
        );
        if ( $this->user !== '' || $this->password !== '' )
            $options[CURLOPT_USERPWD] = $this->user . ':' . $this->password;
        if ( $body !== null )
            $options[CURLOPT_POSTFIELDS] = is_string( $body ) ? $body : json_encode( $body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION );
        curl_setopt_array( $this->handle, $options );
        $raw = curl_exec( $this->handle );
        if ( $raw === false && $method === 'GET' )
        {
            // a kept connection the server closed meanwhile: a read is sent once more on a new one
            $this->handle = curl_init();
            curl_setopt_array( $this->handle, $options );
            $raw = curl_exec( $this->handle );
        }
        if ( $raw === false )
        {
            $error = curl_error( $this->handle );
            $this->handle = null;
            return array( 0, array( 'error' => 'unreachable', 'reason' => $error ) );
        }
        $status = (int)curl_getinfo( $this->handle, CURLINFO_HTTP_CODE );
        if ( $raw === '' )
            return array( $status, null );
        $decoded = json_decode( (string)$raw, true );
        return array( $status, $decoded === null && trim( (string)$raw ) !== 'null' ? (string)$raw : $decoded );
    }

    /** Drops the kept connection */
    public function close()
    {
        $this->handle = null;
    }
}
?>
