<?php
/**
 * File containing the expD1Connection class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The transport of expD1DB: one Cloudflare D1 database (SQLite in Cloudflare's network) through Cloudflare's REST API,
 * POST https://api.cloudflare.com/client/v4/accounts/<account id>/d1/database/<database id>/raw, with an API token
 * that may edit D1 (Bearer).
 *
 * D1 is SQLite, so the SQL and the schema are the SQLite driver's. Like rqlite, D1 has no interactive transactions
 * (BEGIN and COMMIT are refused); the state is kept as expRqliteConnection keeps it, every statement commits on its
 * own. Every statement is one HTTPS request to Cloudflare's API, which Cloudflare rate-limits per account: the API is
 * meant for administration, not as a web site's database connection. See the D1 driver documentation.
 *
 * @since 6.0.15
 */
class expD1Connection extends expRqliteConnection
{
    /** The REST API's base */
    const API = 'https://api.cloudflare.com/client/v4';

    /**
     * The URL of a database (pure).
     *
     * @param string $account the account id (32 hex)
     * @param string $database the database id (a UUID)
     * @return string
     */
    public static function databaseUrl( $account, $database )
    {
        return self::API . '/accounts/' . rawurlencode( trim( (string)$account ) ) . '/d1/database/' . rawurlencode( trim( (string)$database ) );
    }

    /**
     * @param string $url databaseUrl()
     * @param string $token the API token
     * @param float $timeout
     */
    public function __construct( $url, $token = '', $timeout = 30.0 )
    {
        parent::__construct( self::API, $token, $timeout );
        $this->Url = rtrim( (string)$url, '/' );   // the path is the database's: not normalized away
    }

    protected function authHeaders()
    {
        return $this->Token === '' ? array() : array( 'Authorization: Bearer ' . $this->Token );
    }

    protected function sequence( $sql )
    {
        return $this->request( array( (string)$sql ) ) !== false;
    }

    /**
     * One statement through /raw: columns and rows as lists.
     *
     * @param array $statements one
     * @param string $path unused
     * @return array|false
     */
    protected function request( array $statements, $path = '' )
    {
        if ( !$this->isSendable( $statements ) )
            return false;
        $answer = $this->send( 'POST', $this->Url . '/raw', json_encode( array( 'sql' => (string)$statements[0] ) ) );
        if ( $answer['status'] === 0 )
        {
            $this->setError( self::TRANSPORT_ERROR, '', 'Cloudflare\'s API did not answer: ' . $answer['error'] );
            return false;
        }
        $data = json_decode( $answer['body'], true, 512, JSON_BIGINT_AS_STRING );
        if ( !is_array( $data ) )
        {
            $this->setError( self::TRANSPORT_ERROR, '', 'Cloudflare\'s API answered HTTP ' . $answer['status'] . ': ' . self::shorten( trim( $answer['body'] ) ) );
            return false;
        }
        if ( empty( $data['success'] ) )
        {
            $messages = array();
            foreach ( isset( $data['errors'] ) ? (array)$data['errors'] : array() as $error )
                $messages[] = is_array( $error ) && isset( $error['message'] ) ? (string)$error['message'] : (string)json_encode( $error );
            $message = $messages ? implode( '; ', $messages ) : 'HTTP ' . $answer['status'];
            $code = in_array( $answer['status'], array( 401, 403 ), true ) ? 23 : ( $answer['status'] === 429 ? 5 : self::errorCode( $message ) );
            $this->setError( $code, '', self::shorten( $message ) );
            return false;
        }
        $first = isset( $data['result'][0] ) && is_array( $data['result'][0] ) ? $data['result'][0] : array();
        $results = isset( $first['results'] ) && is_array( $first['results'] ) ? $first['results'] : array();
        $meta = isset( $first['meta'] ) && is_array( $first['meta'] ) ? $first['meta'] : array();
        return $this->readResult( array( 'columns' => isset( $results['columns'] ) ? $results['columns'] : array(),
                                         'values' => isset( $results['rows'] ) ? $results['rows'] : array(),
                                         'rows_affected' => isset( $meta['changes'] ) ? $meta['changes'] : 0,
                                         'last_insert_id' => isset( $meta['last_row_id'] ) ? $meta['last_row_id'] : null ) );
    }

    /** @return string D1 says no version over the API */
    public function serverVersion()
    {
        return 'Cloudflare D1';
    }

    /** Whether the database answers a statement */
    public function ping()
    {
        return $this->request( array( 'SELECT 1' ) ) !== false;
    }
}
