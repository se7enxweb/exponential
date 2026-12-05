<?php
/**
 * A refusal or failure of an operation of the API contract. REST answers it as application/problem+json (RFC 9457)
 * with the HTTP status and the code; GraphQL as an error whose extensions.code is the GraphQL code of the status.
 * A code, once released, stays.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiProblem extends Exception
{
    /** status => array( the default code, the GraphQL code ) */
    const STATUSES = array(
        400 => array( 'bad_request', 'BAD_USER_INPUT' ),
        401 => array( 'unauthorized', 'FORBIDDEN' ),
        403 => array( 'forbidden', 'FORBIDDEN' ),
        404 => array( 'not_found', 'NOT_FOUND' ),
        409 => array( 'conflict', 'BAD_USER_INPUT' ),
        422 => array( 'invalid', 'VALIDATION' ),
        429 => array( 'rate_limited', 'RATE_LIMITED' ),
        500 => array( 'internal', 'INTERNAL' ),
        503 => array( 'unavailable', 'INTERNAL' ),
    );

    /** @var int */
    public $status;

    /** @var string */
    public $problemCode;

    /** @var array more members of the problem document (errors: the failed checks of the input) */
    public $extra;

    /**
     * @param int $status an HTTP status of STATUSES
     * @param string $detail a sentence for a human
     * @param string|null $code a stable code (lower snake case); null: the default code of the status
     * @param array $extra
     */
    public function __construct( $status, $detail, $code = null, array $extra = array() )
    {
        $status = isset( self::STATUSES[(int)$status] ) ? (int)$status : 500;
        parent::__construct( (string)$detail );
        $this->status = $status;
        $this->problemCode = $code !== null && $code !== '' ? (string)$code : self::STATUSES[$status][0];
        $this->extra = $extra;
    }

    /**
     * @return string the code of extensions.code in GraphQL
     */
    public function graphqlCode()
    {
        return self::STATUSES[$this->status][1];
    }

    /**
     * @return array the problem document (RFC 9457)
     */
    public function document()
    {
        return array( 'type' => 'urn:exponential:problem:' . $this->problemCode,
                      'title' => ucfirst( str_replace( '_', ' ', $this->problemCode ) ),
                      'status' => $this->status, 'detail' => $this->getMessage(), 'code' => $this->problemCode ) + $this->extra;
    }
}

?>
