<?php
/**
 * File containing the expKeyValueHttp class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The HTTP client of the import readers of Riak KV (expRiakReader) and RavenDB (expRavenDBReader), through PHP's curl
 * extension: one kept connection, basic authentication or a client certificate (RavenDB), the raw body and its
 * content type (a Riak value need not be JSON).
 *
 * @since 6.0.15
 * @package kernel
 */
class expKeyValueHttp
{
    /** @var string scheme://host:port */
    protected $base;

    /** @var string */
    protected $user;

    /** @var string */
    protected $password;

    /** @var array curl options of every request */
    protected $options;

    /** @var resource|CurlHandle|null */
    protected $handle = null;

    /** @var callable|null tests: function( $method, $path, $body, array $headers ) => array( status, raw, content type ) */
    protected $transport = null;

    /** @var int requests sent */
    public $Requests = 0;

    /**
     * @param string $server host, host:port or http(s)://host:port
     * @param int $port the port when the server names none
     * @param int $defaultPort the store's port
     * @param string $user '' for none
     * @param string $password
     * @param array $settings TLS, TLSCAFile, TLSVerifyPeer, TLSCertFile, TLSKeyFile, ConnectTimeout, RequestTimeout;
     *              'transport' => a stand-in
     */
    public function __construct( $server, $port, $defaultPort, $user = '', $password = '', array $settings = array() )
    {
        $this->base = self::base( $server, $port, $defaultPort, isset( $settings['TLS'] ) && $settings['TLS'] === 'enabled' );
        $this->user = (string)$user;
        $this->password = (string)$password;
        $this->options = array();
        if ( defined( 'CURLOPT_CONNECTTIMEOUT' ) )
        {
            $this->options = array(
                CURLOPT_CONNECTTIMEOUT => isset( $settings['ConnectTimeout'] ) ? max( 1, (int)$settings['ConnectTimeout'] ) : 5,
                CURLOPT_TIMEOUT => isset( $settings['RequestTimeout'] ) ? max( 1, (int)$settings['RequestTimeout'] ) : 120,
            );
            if ( !empty( $settings['TLSCAFile'] ) )
                $this->options[CURLOPT_CAINFO] = (string)$settings['TLSCAFile'];
            if ( !empty( $settings['TLSCertFile'] ) )
                $this->options[CURLOPT_SSLCERT] = (string)$settings['TLSCertFile'];
            if ( !empty( $settings['TLSKeyFile'] ) )
                $this->options[CURLOPT_SSLKEY] = (string)$settings['TLSKeyFile'];
            if ( isset( $settings['TLSVerifyPeer'] ) && $settings['TLSVerifyPeer'] === 'disabled' )
            {
                $this->options[CURLOPT_SSL_VERIFYPEER] = false;
                $this->options[CURLOPT_SSL_VERIFYHOST] = 0;
            }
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
     * @param bool $tls
     * @return string
     */
    public static function base( $server, $port, $defaultPort, $tls = false )
    {
        $host = trim( (string)$server );
        $host = $host === '' ? '127.0.0.1' : explode( ',', $host )[0];
        $scheme = $tls ? 'https' : 'http';
        if ( preg_match( '#^(https?)://(.+)$#i', $host, $m ) )
        {
            $scheme = strtolower( $m[1] );
            $host = $m[2];
        }
        $host = rtrim( $host, '/' );
        if ( !preg_match( '/(^[^:]+|\])(:\d+)$/', $host ) )
            $host .= ':' . ( $port ? (int)$port : (int)$defaultPort );
        return $scheme . '://' . $host;
    }

    /** @return string */
    public function url()
    {
        return $this->base;
    }

    /** Whether PHP can make the requests (curl) */
    public static function available()
    {
        return function_exists( 'curl_init' );
    }

    /**
     * One request.
     *
     * @param string $method
     * @param string $path with its query
     * @param mixed $body sent as JSON (null: none)
     * @param string[] $headers more headers
     * @return array( int status (0: no answer), string raw body, string content type )
     */
    public function raw( $method, $path, $body = null, array $headers = array() )
    {
        $this->Requests++;
        if ( $this->transport !== null )
        {
            $answer = call_user_func( $this->transport, $method, $path, $body, $headers );
            return array( (int)$answer[0], (string)$answer[1], isset( $answer[2] ) ? (string)$answer[2] : 'application/json' );
        }
        if ( !self::available() )
            return array( 0, 'PHP\'s curl extension is not loaded', '' );
        if ( $this->handle === null )
            $this->handle = curl_init();
        else
            curl_reset( $this->handle );
        $options = $this->options + array(
            CURLOPT_URL => $this->base . $path,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => preg_grep( '/^content-type:/i', $headers ) ? $headers : array_merge( array( 'Content-Type: application/json' ), $headers ),
        );
        if ( $this->user !== '' )
            $options[CURLOPT_USERPWD] = $this->user . ':' . $this->password;
        if ( $body !== null )
            $options[CURLOPT_POSTFIELDS] = is_string( $body ) ? $body : json_encode( $body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        curl_setopt_array( $this->handle, $options );
        $raw = curl_exec( $this->handle );
        if ( $raw === false && $method === 'GET' )
        {
            $this->handle = curl_init();
            curl_setopt_array( $this->handle, $options );
            $raw = curl_exec( $this->handle );
        }
        if ( $raw === false )
        {
            $error = curl_error( $this->handle );
            $this->handle = null;
            return array( 0, $error, '' );
        }
        return array( (int)curl_getinfo( $this->handle, CURLINFO_HTTP_CODE ), (string)$raw, (string)curl_getinfo( $this->handle, CURLINFO_CONTENT_TYPE ) );
    }

    /**
     * A request whose answer is JSON.
     *
     * @return array( int status, mixed decoded body (the raw text when it is no JSON) )
     */
    public function json( $method, $path, $body = null, array $headers = array() )
    {
        list( $status, $raw ) = $this->raw( $method, $path, $body, array_merge( array( 'Accept: application/json' ), $headers ) );
        $decoded = $raw === '' ? null : json_decode( $raw, true );
        return array( $status, $decoded === null && $raw !== '' && $raw !== 'null' ? $raw : $decoded );
    }

    /**
     * What a failed answer says (pure).
     *
     * @param int $status
     * @param mixed $body
     * @return string
     */
    public static function reason( $status, $body )
    {
        $text = '';
        if ( is_array( $body ) )
        {
            foreach ( array( 'Message', 'message', 'error', 'Error', 'reason' ) as $key )
                if ( isset( $body[$key] ) && is_scalar( $body[$key] ) )
                {
                    $text = (string)$body[$key];
                    break;
                }
        }
        elseif ( is_scalar( $body ) )
            $text = trim( (string)$body );
        $text = mb_substr( preg_replace( '/\s+/', ' ', $text ), 0, 300 );
        return $status === 0 ? 'no answer' . ( $text !== '' ? " ($text)" : '' ) : "HTTP $status" . ( $text !== '' ? ": $text" : '' );
    }

    public function close()
    {
        $this->handle = null;
    }
}
?>
