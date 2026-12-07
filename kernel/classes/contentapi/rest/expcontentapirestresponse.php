<?php
/**
 * An answer of the content REST API whose body is already written (JSON, problem JSON, or the GraphQL SDL), with its
 * status and headers as they are; 304 has no body.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApiRestResponse extends ezpRestStatusResponse
{
    /**
     * @param int $code
     * @param string $body
     * @param array $headers name => value (Content-Type included)
     */
    public function __construct( $code, $body, array $headers = array() )
    {
        parent::__construct( (int)$code, (string)$body, $headers );
    }

    public function process( ezcMvcResponseWriter $writer )
    {
        if ( $writer instanceof ezcMvcHttpResponseWriter )
        {
            $reasons = array( 304 => 'Not Modified', 429 => 'Too Many Requests' );
            $writer->headers["HTTP/1.1 " . $this->code] = isset( self::$statusCodes[$this->code] ) ? self::$statusCodes[$this->code]
                                                                                                 : ( isset( $reasons[$this->code] ) ? $reasons[$this->code] : '' );
            $writer->headers = $this->headers + $writer->headers;
        }
        $writer->response->body = $this->code === 304 ? '' : (string)$this->message;
    }
}

?>
