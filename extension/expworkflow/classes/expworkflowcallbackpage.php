<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The answer of expworkflow/callback/<uuid>: reads the request, asks expWorkflowCallbackService and returns status,
 * headers and a JSON body. No layout, no session, no cookie. D:add-workflow-inbound-callbacks/6
 */
class expWorkflowCallbackPage
{
    const ERROR_BODY = '{"error":"server_error"}';

    /** @var expWorkflowCallbackPorts */
    protected $ports;

    public function __construct( ?expWorkflowCallbackPorts $ports = null )
    {
        $this->ports = $ports ?: new expWorkflowKernelCallbackPorts();
    }

    /** @return array name => value; the same for every answer, so a refusal differs only by status and body */
    public static function headers( $status )
    {
        $headers = array( 'Content-Type' => 'application/json', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff' );
        if ( (int) $status === 429 )
            $headers['Retry-After'] = '60';
        return $headers;
    }

    /** The client address as one short plain token: the log and the rate limit never see anything else. */
    public static function requestAddress()
    {
        $resolved = class_exists( 'eZSys' ) ? eZSys::clientIP() : null;
        return expWorkflowKernelCallbackPorts::cleanAddress( expWorkflowMailLinkPage::clientAddress( $resolved, $_SERVER['REMOTE_ADDR'] ?? null ) );
    }

    /** @return array lower-case header name => value of the `X-Expworkflow-*` request headers */
    public static function requestHeaders( array $server )
    {
        $headers = array();
        foreach ( $server as $key => $value )
        {
            if ( is_string( $key ) && strpos( $key, 'HTTP_X_EXPWORKFLOW_' ) === 0 && is_string( $value ) )
                $headers[strtolower( str_replace( '_', '-', substr( $key, 5 ) ) )] = $value;
        }
        return $headers;
    }

    /** @return string the body, at most $limit + 1 bytes: one more than allowed tells the service it is too large */
    public static function readBody( $limit, $stream = 'php://input' )
    {
        $handle = @fopen( $stream, 'r' );
        if ( $handle === false )
            return '';
        $body = (string) stream_get_contents( $handle, max( 1, (int) $limit ) + 1 );
        fclose( $handle );
        return $body;
    }

    /**
     * Reads the request and answers it. The reads sit inside the guard of respond(): a port that fails here gives the
     * same fixed 500. D:add-workflow-inbound-callbacks/6
     *
     * @param array $server the `$_SERVER` of the request
     * @return array `status`, `headers`, `body`
     */
    public function serve( array $server, $uuid, $now )
    {
        $address = '?';
        try
        {
            $address = self::requestAddress();
            $headers = self::requestHeaders( $server );
            $body = self::readBody( $this->ports->maxBodyBytes() );
        }
        catch ( Throwable $e )
        {
            return $this->fail( $address, $e );
        }
        return $this->respond( (string) ( $server['REQUEST_METHOD'] ?? 'GET' ), $address, $headers, $body, (string) $uuid, $now );
    }

    protected function fail( $address, Throwable $e )
    {
        // A port failed: one fixed answer, and the log gets the class of the exception only.
        try
        {
            if ( method_exists( $this->ports, 'logError' ) )
                $this->ports->logError( $address, $e );
        }
        catch ( Throwable $ignored )
        {
        }
        return array( 'status' => 500, 'headers' => self::headers( 500 ), 'body' => self::ERROR_BODY );
    }

    /**
     * @param string $method request method
     * @param string $address cleaned client address
     * @param array $headers see requestHeaders()
     * @param string $body see readBody()
     * @param string $uuid the view parameter
     * @return array `status`, `headers`, `body`
     */
    public function respond( $method, $address, array $headers, $body, $uuid, $now )
    {
        try
        {
            $answer = ( new expWorkflowCallbackService( $this->ports ) )->handle( $method, $address, $headers, $body, $uuid, $now );
            return array( 'status' => (int) $answer['status'], 'headers' => self::headers( $answer['status'] ), 'body' => (string) $answer['body'] );
        }
        catch ( Throwable $e )
        {
            return $this->fail( $address, $e );
        }
    }
}
