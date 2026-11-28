<?php
/**
 * File containing the expRethinkDBClient class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A small client of RethinkDB's driver protocol (V1_0, JSON) in plain PHP, for the import reader
 * (expRethinkDBReader): the handshake with SCRAM-SHA-256, queries as ReQL terms in JSON, and cursors read batch by
 * batch (CONTINUE). Over TCP or TLS (port 28015); no extension but openssl for TLS.
 *
 * @since 6.0.15
 * @package kernel
 */
class expRethinkDBClient
{
    /** The driver port */
    const PORT = 28015;

    /** The protocol V1_0 */
    const MAGIC_V1_0 = 0x34c2bdc3;

    /** Query types */
    const QUERY_START = 1;
    const QUERY_CONTINUE = 2;
    const QUERY_STOP = 3;

    /** Response types */
    const SUCCESS_ATOM = 1;
    const SUCCESS_SEQUENCE = 2;
    const SUCCESS_PARTIAL = 3;
    const SERVER_INFO = 5;
    const CLIENT_ERROR = 16;
    const COMPILE_ERROR = 17;
    const RUNTIME_ERROR = 18;

    /** ReQL terms */
    const TERM_MAKE_ARRAY = 2;
    const TERM_DB = 14;
    const TERM_TABLE = 15;
    const TERM_DB_LIST = 59;
    const TERM_TABLE_LIST = 62;
    const TERM_LIMIT = 71;
    const TERM_INFO = 79;

    /** @var string */
    protected $address;

    /** @var string */
    protected $user;

    /** @var string */
    protected $password;

    /** @var array */
    protected $settings;

    /** @var resource|null */
    protected $stream = null;

    /** @var int */
    protected $token = 0;

    /** @var array the server's answer to the handshake (server_version ...) */
    protected $server = array();

    /** @var callable|null tests: function( array $query ) => array( responses of the batches ) */
    protected $transport = null;

    /** @var int queries sent */
    public $Queries = 0;

    /**
     * @param string $server host, host:port, rethinkdb://host:port, tls://host:port
     * @param int $port
     * @param string $user admin by default
     * @param string $password
     * @param array $settings TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout, RequestTimeout; 'transport' => a stand-in
     */
    public function __construct( $server, $port = 0, $user = 'admin', $password = '', array $settings = array() )
    {
        $tls = isset( $settings['TLS'] ) && $settings['TLS'] === 'enabled';
        $host = trim( (string)$server );
        $host = $host === '' ? '127.0.0.1' : $host;
        if ( preg_match( '#^(rethinkdb|tcp|tls)://([^/]+)#i', $host, $m ) )
        {
            $tls = $tls || strtolower( $m[1] ) === 'tls';
            $host = $m[2];
        }
        if ( !preg_match( '/(^[^:]+|\])(:\d+)$/', $host ) )
            $host .= ':' . ( $port ? (int)$port : self::PORT );
        $this->address = ( $tls ? 'tls://' : 'tcp://' ) . $host;
        $this->user = (string)$user !== '' ? (string)$user : 'admin';
        $this->password = (string)$password;
        $this->settings = $settings;
        if ( isset( $settings['transport'] ) && is_callable( $settings['transport'] ) )
            $this->transport = $settings['transport'];
    }

    /** @return string */
    public function target()
    {
        return $this->address;
    }

    /** @return array the server's answer to the handshake (server_version) */
    public function server()
    {
        $this->connect();
        return $this->server;
    }

    /**
     * Runs a query and gives every result: an atom as a one element list, a sequence complete (every batch).
     *
     * @param array $term the ReQL term
     * @param array $options global options (db ...)
     * @param callable|null $each called per document of a sequence (then nothing is collected)
     * @return array
     * @throws RuntimeException on an error answer
     */
    public function run( array $term, array $options = array(), $each = null )
    {
        $this->Queries++;
        if ( $this->transport !== null )
        {
            $results = array();
            foreach ( call_user_func( $this->transport, $term, $options ) as $response )
                $results = array_merge( $results, $this->results( $response, $each ) );
            return $results;
        }
        $this->connect();
        $token = ++$this->token;
        $query = array( self::QUERY_START, $term, (object)$options );
        $this->send( $token, $query );
        $results = array();
        while ( true )
        {
            $response = $this->receive( $token );
            $results = array_merge( $results, $this->results( $response, $each ) );
            if ( (int)$response['t'] !== self::SUCCESS_PARTIAL )
                return $results;
            $this->send( $token, array( self::QUERY_CONTINUE ) );
        }
    }

    /**
     * The documents of a response.
     *
     * @param array $response
     * @param callable|null $each
     * @return array
     */
    protected function results( array $response, $each )
    {
        $type = isset( $response['t'] ) ? (int)$response['t'] : 0;
        $r = isset( $response['r'] ) ? (array)$response['r'] : array();
        if ( $type >= self::CLIENT_ERROR )
            throw new RuntimeException( 'RethinkDB: ' . ( isset( $r[0] ) && is_scalar( $r[0] ) ? $r[0] : 'error ' . $type ) );
        // an atom that is a list (tableList()) gives its elements
        $docs = $type === self::SUCCESS_ATOM && isset( $r[0] ) && is_array( $r[0] ) && ( $r[0] === array() || array_keys( $r[0] ) === range( 0, count( $r[0] ) - 1 ) ) ? $r[0] : $r;
        if ( $each === null )
            return $docs;
        foreach ( $docs as $doc )
            $each( $doc );
        return array();
    }

    /**
     * SCRAM-SHA-256 (RFC 7677) of the handshake: the client proof and the server signature (pure).
     *
     * @param string $password
     * @param string $clientFirstBare n=user,r=nonce
     * @param string $serverFirst r=nonce,s=salt,i=iterations
     * @return array( string client final message, string expected server signature (base64) )
     * @throws RuntimeException when the server's message is broken
     */
    public static function scram( $password, $clientFirstBare, $serverFirst )
    {
        $fields = array();
        foreach ( explode( ',', (string)$serverFirst ) as $part )
            if ( strlen( $part ) > 2 && $part[1] === '=' )
                $fields[$part[0]] = substr( $part, 2 );
        if ( !isset( $fields['r'], $fields['s'], $fields['i'] ) || (int)$fields['i'] < 1 )
            throw new RuntimeException( 'RethinkDB: the server\'s authentication message cannot be read' );
        $clientNonce = preg_match( '/(?:^|,)r=([^,]+)/', $clientFirstBare, $m ) ? $m[1] : '';
        if ( $clientNonce === '' || strncmp( $fields['r'], $clientNonce, strlen( $clientNonce ) ) !== 0 )
            throw new RuntimeException( 'RethinkDB: the server\'s nonce does not continue the client\'s' );
        $salted = hash_pbkdf2( 'sha256', (string)$password, base64_decode( $fields['s'] ), (int)$fields['i'], 32, true );
        $clientKey = hash_hmac( 'sha256', 'Client Key', $salted, true );
        $storedKey = hash( 'sha256', $clientKey, true );
        $withoutProof = 'c=biws,r=' . $fields['r'];
        $authMessage = $clientFirstBare . ',' . $serverFirst . ',' . $withoutProof;
        $clientSignature = hash_hmac( 'sha256', $authMessage, $storedKey, true );
        $proof = $clientKey ^ $clientSignature;
        $serverKey = hash_hmac( 'sha256', 'Server Key', $salted, true );
        $serverSignature = hash_hmac( 'sha256', $authMessage, $serverKey, true );
        return array( $withoutProof . ',p=' . base64_encode( $proof ), base64_encode( $serverSignature ) );
    }

    /** A user name in SCRAM (pure): = and , escaped */
    public static function saslName( $user )
    {
        return str_replace( array( '=', ',' ), array( '=3D', '=2C' ), (string)$user );
    }

    protected function connect()
    {
        if ( $this->stream !== null || $this->transport !== null )
            return;
        $context = array();
        if ( strncmp( $this->address, 'tls://', 6 ) === 0 )
        {
            $ssl = array( 'peer_name' => preg_replace( '/^\[?(.*?)\]?:\d+$/', '$1', substr( $this->address, 6 ) ) );
            if ( !empty( $this->settings['TLSCAFile'] ) )
                $ssl['cafile'] = (string)$this->settings['TLSCAFile'];
            if ( isset( $this->settings['TLSVerifyPeer'] ) && $this->settings['TLSVerifyPeer'] === 'disabled' )
                $ssl += array( 'verify_peer' => false, 'verify_peer_name' => false );
            $context['ssl'] = $ssl;
        }
        $timeout = isset( $this->settings['ConnectTimeout'] ) ? max( 1, (int)$this->settings['ConnectTimeout'] ) : 5;
        $stream = @stream_socket_client( $this->address, $errno, $error, $timeout, STREAM_CLIENT_CONNECT, stream_context_create( $context ) );
        if ( !$stream )
            throw new RuntimeException( "RethinkDB: {$this->address} cannot be reached: $error ($errno)" );
        stream_set_timeout( $stream, isset( $this->settings['RequestTimeout'] ) ? max( 1, (int)$this->settings['RequestTimeout'] ) : 120 );
        $this->stream = $stream;
        try
        {
            $nonce = base64_encode( random_bytes( 18 ) );
            $bare = 'n=' . self::saslName( $this->user ) . ',r=' . $nonce;
            $this->write( pack( 'V', self::MAGIC_V1_0 ) . json_encode( array( 'protocol_version' => 0, 'authentication_method' => 'SCRAM-SHA-256',
                                                                              'authentication' => 'n,,' . $bare ) ) . "\0" );
            $this->server = $this->message();
            $first = $this->message();
            list( $final, $signature ) = self::scram( $this->password, $bare, (string)$first['authentication'] );
            $this->write( json_encode( array( 'authentication' => $final ) ) . "\0" );
            $last = $this->message();
            if ( !isset( $last['authentication'] ) || (string)$last['authentication'] !== 'v=' . $signature )
                throw new RuntimeException( 'RethinkDB: the server\'s signature is wrong' );
        }
        catch ( Throwable $e )
        {
            $this->close();
            throw $e instanceof RuntimeException ? $e : new RuntimeException( 'RethinkDB: ' . $e->getMessage() );
        }
    }

    /** A null-terminated JSON message of the handshake, which must say success */
    protected function message()
    {
        $data = '';
        while ( true )
        {
            $c = fread( $this->stream, 1 );
            if ( $c === false || $c === '' )
                throw new RuntimeException( 'RethinkDB: the server closed the connection during the handshake' . ( $data !== '' ? ': ' . $data : '' ) );
            if ( $c === "\0" )
                break;
            $data .= $c;
        }
        $message = json_decode( $data, true );
        if ( !is_array( $message ) )
            throw new RuntimeException( 'RethinkDB: ' . trim( $data ) );
        if ( empty( $message['success'] ) )
            throw new RuntimeException( 'RethinkDB: ' . ( isset( $message['error'] ) ? $message['error'] : 'the handshake failed' ) );
        return $message;
    }

    protected function send( $token, array $query )
    {
        $json = json_encode( $query, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        $this->write( pack( 'P', $token ) . pack( 'V', strlen( $json ) ) . $json );
    }

    protected function receive( $token )
    {
        $header = $this->bytes( 12 );
        $got = unpack( 'P', substr( $header, 0, 8 ) )[1];
        $length = unpack( 'V', substr( $header, 8, 4 ) )[1];
        $response = json_decode( $this->bytes( $length ), true );
        if ( (int)$got !== (int)$token || !is_array( $response ) )
            throw new RuntimeException( 'RethinkDB: an answer could not be read' );
        return $response;
    }

    protected function write( $bytes )
    {
        while ( $bytes !== '' )
        {
            $written = @fwrite( $this->stream, $bytes );
            if ( $written === false || $written === 0 )
            {
                $this->close();
                throw new RuntimeException( "RethinkDB: the connection to {$this->address} was lost while sending" );
            }
            $bytes = (string)substr( $bytes, $written );
        }
    }

    protected function bytes( $length )
    {
        $data = '';
        while ( strlen( $data ) < $length )
        {
            $chunk = fread( $this->stream, min( 65536, $length - strlen( $data ) ) );
            if ( $chunk === false || ( $chunk === '' && feof( $this->stream ) ) )
            {
                $this->close();
                throw new RuntimeException( "RethinkDB: the connection to {$this->address} was lost while reading" );
            }
            if ( $chunk === '' )
            {
                $meta = stream_get_meta_data( $this->stream );
                if ( !empty( $meta['timed_out'] ) )
                {
                    $this->close();
                    throw new RuntimeException( "RethinkDB: {$this->address} did not answer in time" );
                }
            }
            $data .= $chunk;
        }
        return $data;
    }

    public function close()
    {
        if ( is_resource( $this->stream ) )
            @fclose( $this->stream );
        $this->stream = null;
    }

    public function __destruct()
    {
        $this->close();
    }
}
?>
