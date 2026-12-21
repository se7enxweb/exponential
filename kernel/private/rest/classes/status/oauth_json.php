<?php
/**
 * File containing the expOAuthJsonResponse class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * A JSON answer of the OAuth end points (token, revocation, userinfo) as the standards define it, whatever the view
 * renders: the status code, Content-Type application/json, Cache-Control: no-store and Pragma: no-cache (RFC 6749,
 * sections 5.1 and 5.2), and the body.
 *
 * Errors of the token and revocation end points are the JSON object of RFC 6749, section 5.2 ({"error": ...,
 * "error_description": ...}, 400, or 401 with WWW-Authenticate for invalid_client); before 6.0.15 they were the text
 * "invalid_grant: ..." with a text/html type that client libraries could not read. Errors of the userinfo end point are
 * those of RFC 6750, section 3 (401 invalid_token, 403 insufficient_scope, with WWW-Authenticate: Bearer).
 *
 * The mapping of the kernel's OAuth exceptions to an error code is self::errorFor(), without a kernel: tested in
 * tests/tests/kernel/private/oauth/expOAuthJsonErrorTest.php.
 *
 * @since 6.0.15
 */
class expOAuthJsonResponse implements ezcMvcResultStatusObject
{
    /** The error codes of RFC 6749, section 5.2, and RFC 7009, section 2.2.1 */
    const TOKEN_ERRORS = array( 'invalid_request', 'invalid_client', 'invalid_grant', 'unauthorized_client',
                                'unsupported_grant_type', 'invalid_scope', 'unsupported_token_type' );

    /** @var int */
    public $code;

    /** @var array|null the JSON body; null for an empty body */
    public $data;

    /** @var array name => value */
    public $headers;

    /**
     * @param int $code
     * @param array|null $data
     * @param array $headers
     */
    public function __construct( $code, $data, array $headers = array() )
    {
        $this->code = (int)$code;
        $this->data = $data;
        $this->headers = $headers;
    }

    /**
     * The error answer of the token or revocation end point for an exception.
     *
     * @param Exception $exception
     * @return expOAuthJsonResponse
     */
    public static function tokenError( $exception )
    {
        $error = self::errorFor( $exception );
        return self::error( $error['error'], $error['error_description'] );
    }

    /**
     * An error answer of the token or revocation end point.
     *
     * @param string $error
     * @param string|null $description
     * @return expOAuthJsonResponse
     */
    public static function error( $error, $description = null )
    {
        $data = array( 'error' => (string)$error );
        if ( $description !== null && $description !== '' )
            $data['error_description'] = self::description( $description );
        $headers = array();
        $code = 400;
        if ( $error === 'invalid_client' )
        {
            $code = 401;
            $headers['WWW-Authenticate'] = 'Basic realm="Exponential OAuth"';
        }
        return new self( $code, $data, $headers );
    }

    /**
     * An error answer of the userinfo end point (RFC 6750, section 3).
     *
     * @param string $error invalid_request, invalid_token or insufficient_scope
     * @param string|null $description
     * @return expOAuthJsonResponse
     */
    public static function bearerError( $error, $description = null )
    {
        $codes = array( 'invalid_request' => 400, 'invalid_token' => 401, 'insufficient_scope' => 403 );
        $challenge = 'Bearer realm="Exponential OAuth"';
        $data = null;
        if ( $error !== null )
        {
            $challenge .= ', error="' . $error . '"';
            if ( $description !== null && $description !== '' )
                $challenge .= ', error_description="' . str_replace( array( '"', '\\' ), '', self::description( $description ) ) . '"';
            $data = array( 'error' => $error );
            if ( $description !== null && $description !== '' )
                $data['error_description'] = self::description( $description );
        }
        return new self( $error !== null && isset( $codes[$error] ) ? $codes[$error] : 401, $data, array( 'WWW-Authenticate' => $challenge ) );
    }

    /**
     * The error code and description of an exception of the token end point. The kernel's OAuth exceptions carry the
     * code first in the message ("invalid_grant: Specified refresh-token has expired."), or the code alone; an
     * authorization code or refresh token that is unknown, expired or of another client is invalid_grant; a
     * missing or malformed parameter is invalid_request.
     *
     * @param Exception $exception
     * @return array array( 'error' => string, 'error_description' => string|null )
     */
    public static function errorFor( $exception )
    {
        $message = trim( (string)$exception->getMessage() );
        if ( preg_match( '/^([a-z_]+)(?::\s*(.*))?$/s', $message, $match ) && in_array( $match[1], self::TOKEN_ERRORS, true ) )
            return array( 'error' => $match[1], 'error_description' => isset( $match[2] ) && $match[2] !== '' ? $match[2] : null );
        if ( $exception instanceof ezpOauthInvalidTokenException || $exception instanceof ezpOauthExpiredTokenException )
            return array( 'error' => 'invalid_grant', 'error_description' => $message !== '' ? $message : null );
        return array( 'error' => 'invalid_request', 'error_description' => $message !== '' ? $message : null );
    }

    /**
     * A description as RFC 6749 allows it: printable ASCII without " and \ (section 5.2).
     *
     * @param string $description
     * @return string
     */
    public static function description( $description )
    {
        return trim( (string)preg_replace( '/[^\x20\x21\x23-\x5B\x5D-\x7E]+/', ' ', (string)$description ) );
    }

    /**
     * The headers and the body of the answer.
     *
     * @param array $headers the response headers so far
     * @return array array( 'headers' => array, 'body' => string )
     */
    public function render( array $headers )
    {
        $headers['Content-Type'] = 'application/json; charset=UTF-8';
        $headers['Cache-Control'] = 'no-store';
        $headers['Pragma'] = 'no-cache';
        foreach ( $this->headers as $name => $value )
            $headers[$name] = $value;
        $headers['HTTP/1.1 ' . $this->code] = '';
        return array( 'headers' => $headers,
                      'body' => $this->data === null ? '' : (string)json_encode( $this->data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
    }

    public function process( ezcMvcResponseWriter $writer )
    {
        if ( !$writer instanceof ezcMvcHttpResponseWriter )
            return;
        // the view's own Content-Type goes; ours is the one sent
        foreach ( array_keys( $writer->headers ) as $name )
        {
            if ( strcasecmp( (string)$name, 'Content-Type' ) === 0 )
                unset( $writer->headers[$name] );
        }
        $rendered = $this->render( $writer->headers );
        $writer->headers = $rendered['headers'];
        if ( isset( $writer->response ) )
            $writer->response->body = $rendered['body'];
    }
}
