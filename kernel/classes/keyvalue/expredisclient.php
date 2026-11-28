<?php
/**
 * File containing the expRedisClient class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A small client of the Redis protocol (RESP2) in plain PHP, for Redis and Valkey: no extension, over TCP, TLS or a
 * Unix socket. It sends commands one at a time or as a pipeline and reads the replies; it is what the import reader
 * (expRedisReader) needs, not a general client.
 *
 * Server forms: host, host:port, redis://host:port, rediss://host:port (TLS), tls://host:port, unix:///path/to.sock.
 *
 * @since 6.0.15
 * @package kernel
 */
class expRedisClient
{
    /** The port of Redis and Valkey */
    const PORT = 6379;

    /** @var string tcp://host:port, tls://host:port or unix:///path */
    protected $address;

    /** @var string */
    protected $user;

    /** @var string */
    protected $password;

    /** @var int */
    protected $database;

    /** @var array TLS, TLSCAFile, TLSVerifyPeer, TLSCertFile, TLSKeyFile, ConnectTimeout, RequestTimeout */
    protected $settings;

    /** @var resource|null */
    protected $stream = null;

    /** @var callable|null tests: function( array $command ) => reply, in place of a server */
    protected $transport = null;

    /** @var int commands sent */
    public $Commands = 0;

    /**
     * @param string $server
     * @param int $port 6379 when the server names none
     * @param string $user '' for the default user (a password alone: AUTH password)
     * @param string $password '' for none
     * @param int $database the logical database (SELECT)
     * @param array $settings see the property; 'transport' => a stand-in for tests
     */
    public function __construct( $server, $port = 0, $user = '', $password = '', $database = 0, array $settings = array() )
    {
        $this->address = self::address( $server, $port, isset( $settings['TLS'] ) && $settings['TLS'] === 'enabled' );
        $this->user = (string)$user;
        $this->password = (string)$password;
        $this->database = max( 0, (int)$database );
        $this->settings = $settings;
        if ( isset( $settings['transport'] ) && is_callable( $settings['transport'] ) )
            $this->transport = $settings['transport'];
    }

    /**
     * The stream address of a server (pure).
     *
     * @param string $server
     * @param int $port
     * @param bool $tls
     * @return string
     */
    public static function address( $server, $port = 0, $tls = false )
    {
        $server = trim( (string)$server );
        if ( $server === '' )
            $server = '127.0.0.1';
        if ( strncmp( $server, 'unix://', 7 ) === 0 )
            return $server;
        if ( $server[0] === '/' )
            return 'unix://' . $server;
        $scheme = $tls ? 'tls' : 'tcp';
        if ( preg_match( '#^(redis|rediss|valkey|valkeys|tls|tcp)://([^/]+)#i', $server, $m ) )
        {
            if ( in_array( strtolower( $m[1] ), array( 'rediss', 'valkeys', 'tls' ), true ) )
                $scheme = 'tls';
            $server = $m[2];
        }
        $server = preg_replace( '/^[^@]*@/', '', $server );
        $port = $port ? (int)$port : self::PORT;
        if ( $server[0] === '[' )
            $server = preg_match( '/\]:\d+$/', $server ) ? $server : $server . ':' . $port;
        elseif ( substr_count( $server, ':' ) > 1 )
            $server = '[' . $server . ']:' . $port;
        elseif ( !preg_match( '/:\d+$/', $server ) )
            $server .= ':' . $port;
        return $scheme . '://' . $server;
    }

    /** @return string the server, for messages */
    public function target()
    {
        return $this->address;
    }

    /** @return int the logical database */
    public function database()
    {
        return $this->database;
    }

    /**
     * One command.
     *
     * @param string ...$args
     * @return mixed the reply: a string, an int, null, an array
     * @throws RuntimeException on a reply that is an error, or no answer
     */
    public function command( ...$args )
    {
        $reply = $this->pipeline( array( $args ) )[0];
        if ( $reply instanceof expRedisError )
            throw new RuntimeException( 'Redis: ' . $reply->message );
        return $reply;
    }

    /**
     * Several commands in one round trip.
     *
     * @param array[] $commands each a list of arguments
     * @return array the replies in order; an error reply is an expRedisError
     * @throws RuntimeException when the server cannot be reached
     */
    public function pipeline( array $commands )
    {
        if ( !$commands )
            return array();
        $this->Commands += count( $commands );
        if ( $this->transport !== null )
            return array_map( function ( $command ) { return call_user_func( $this->transport, array_map( 'strval', $command ) ); }, $commands );
        $this->connect();
        $out = '';
        foreach ( $commands as $command )
            $out .= self::encode( $command );
        $this->write( $out );
        $replies = array();
        foreach ( $commands as $command )
            $replies[] = $this->read();
        return $replies;
    }

    /**
     * A command in the protocol (pure).
     *
     * @param array $args
     * @return string
     */
    public static function encode( array $args )
    {
        $out = '*' . count( $args ) . "\r\n";
        foreach ( $args as $arg )
        {
            $arg = (string)$arg;
            $out .= '$' . strlen( $arg ) . "\r\n" . $arg . "\r\n";
        }
        return $out;
    }

    /**
     * A flat list of field, value, field, value as field => value (pure).
     *
     * @param array|null $list
     * @return array
     */
    public static function pairs( $list )
    {
        $pairs = array();
        if ( is_array( $list ) )
            for ( $i = 0; $i + 1 < count( $list ); $i += 2 )
                $pairs[(string)$list[$i]] = $list[$i + 1];
        return $pairs;
    }

    /**
     * The fields of INFO's text (pure).
     *
     * @param string $info
     * @return array
     */
    public static function info( $info )
    {
        $fields = array();
        foreach ( preg_split( '/\r?\n/', (string)$info ) as $line )
            if ( $line !== '' && $line[0] !== '#' && strpos( $line, ':' ) !== false )
            {
                list( $name, $value ) = explode( ':', $line, 2 );
                $fields[$name] = $value;
            }
        return $fields;
    }

    protected function connect()
    {
        if ( $this->stream !== null )
            return;
        $context = array();
        if ( strncmp( $this->address, 'tls://', 6 ) === 0 )
        {
            $ssl = array( 'peer_name' => preg_replace( '/^\[?(.*?)\]?:\d+$/', '$1', substr( $this->address, 6 ) ) );
            if ( !empty( $this->settings['TLSCAFile'] ) )
                $ssl['cafile'] = (string)$this->settings['TLSCAFile'];
            if ( !empty( $this->settings['TLSCertFile'] ) )
                $ssl['local_cert'] = (string)$this->settings['TLSCertFile'];
            if ( !empty( $this->settings['TLSKeyFile'] ) )
                $ssl['local_pk'] = (string)$this->settings['TLSKeyFile'];
            if ( isset( $this->settings['TLSVerifyPeer'] ) && $this->settings['TLSVerifyPeer'] === 'disabled' )
                $ssl += array( 'verify_peer' => false, 'verify_peer_name' => false );
            $context['ssl'] = $ssl;
        }
        $timeout = isset( $this->settings['ConnectTimeout'] ) ? max( 1, (int)$this->settings['ConnectTimeout'] ) : 5;
        $stream = @stream_socket_client( $this->address, $errno, $error, $timeout, STREAM_CLIENT_CONNECT, stream_context_create( $context ) );
        if ( !$stream )
            throw new RuntimeException( "Redis: {$this->address} cannot be reached: $error ($errno)" );
        stream_set_timeout( $stream, isset( $this->settings['RequestTimeout'] ) ? max( 1, (int)$this->settings['RequestTimeout'] ) : 60 );
        $this->stream = $stream;
        $setup = array();
        if ( $this->password !== '' )
            $setup[] = $this->user !== '' ? array( 'AUTH', $this->user, $this->password ) : array( 'AUTH', $this->password );
        if ( $this->database > 0 )
            $setup[] = array( 'SELECT', (string)$this->database );
        foreach ( $setup ? $this->pipeline( $setup ) : array() as $reply )
            if ( $reply instanceof expRedisError )
            {
                $this->close();
                throw new RuntimeException( 'Redis: ' . $reply->message );
            }
        $this->Commands -= count( $setup );
    }

    protected function write( $bytes )
    {
        while ( $bytes !== '' )
        {
            $written = @fwrite( $this->stream, $bytes );
            if ( $written === false || $written === 0 )
            {
                $this->close();
                throw new RuntimeException( "Redis: the connection to {$this->address} was lost while sending" );
            }
            $bytes = (string)substr( $bytes, $written );
        }
    }

    protected function line()
    {
        $line = fgets( $this->stream );
        if ( $line === false )
        {
            $meta = stream_get_meta_data( $this->stream );
            $this->close();
            throw new RuntimeException( "Redis: no answer from {$this->address}" . ( !empty( $meta['timed_out'] ) ? ' (timed out)' : '' ) );
        }
        return rtrim( $line, "\r\n" );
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
                throw new RuntimeException( "Redis: the connection to {$this->address} was lost while reading" );
            }
            $data .= $chunk;
        }
        return $data;
    }

    /** One reply */
    protected function read()
    {
        $line = $this->line();
        $type = $line === '' ? '' : $line[0];
        $rest = (string)substr( $line, 1 );
        switch ( $type )
        {
            case '+':
                return $rest;
            case '-':
                return new expRedisError( $rest );
            case ':':
                return (int)$rest;
            case '$':
                if ( (int)$rest < 0 )
                    return null;
                $data = $this->bytes( (int)$rest + 2 );
                return substr( $data, 0, -2 );
            case '*':
                if ( (int)$rest < 0 )
                    return null;
                $items = array();
                for ( $i = 0; $i < (int)$rest; $i++ )
                    $items[] = $this->read();
                return $items;
        }
        $this->close();
        throw new RuntimeException( "Redis: an answer of {$this->address} could not be read" );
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

/**
 * An error reply of Redis (-ERR ...), kept in a pipeline's replies.
 *
 * @since 6.0.15
 * @package kernel
 */
class expRedisError
{
    /** @var string */
    public $message;

    public function __construct( $message )
    {
        $this->message = (string)$message;
    }
}
?>
