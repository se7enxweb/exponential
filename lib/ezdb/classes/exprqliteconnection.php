<?php
/**
 * File containing the expRqliteConnection class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The transport of expRqliteDB: one rqlite cluster (distributed SQLite over Raft) through its HTTP API, in place of
 * PHP's SQLite3 object, with the methods the SQLite driver calls on it (the same as expLibSQLConnection's).
 *
 * Every statement is one POST to /db/request (rqlite's unified endpoint: a read gets columns, types and values, a
 * write last_insert_id and rows_affected). A follower forwards writes to the leader itself, so any node of the
 * cluster may be named. Integers arrive as JSON numbers (decoded with JSON_BIGINT_AS_STRING), BLOBs as base64 text
 * (decoded by the column's declared type).
 *
 * Transactions: rqlite has no interactive transactions (BEGIN, COMMIT, ROLLBACK, SAVEPOINT and RELEASE sent on their
 * own are refused). They are kept here as a state only: inTransaction() follows them, every statement inside one is
 * committed on its own as it runs, and a ROLLBACK cannot take back what ran before it (it is logged as a warning).
 * What a transaction does is still done; what a failed one did half is left. See the rqlite driver documentation.
 *
 * The auth: rqlite's basic auth ([DatabaseSettings] User and Password), or none.
 *
 * @since 6.0.15
 */
class expRqliteConnection extends expLibSQLConnection
{
    /** @var string the user of rqlite's basic auth ('' for none) */
    protected $User = '';

    /** @var string the read consistency of /db/request: none, weak (the default), linearizable or strong */
    protected $Level = 'weak';

    /** @var int ROLLBACKs that could not undo anything (rqlite has no interactive transactions) */
    public $LostRollbacks = 0;

    /**
     * @param string $url http://host:4001 or https://host:4001
     * @param string $password the basic auth password ('' for none)
     * @param float $timeout seconds per request
     * @param string $user the basic auth user ('' for none)
     */
    public function __construct( $url, $password = '', $timeout = 30.0, $user = '' )
    {
        parent::__construct( $url, $password, $timeout );
        $this->User = (string)$user;
    }

    /**
     * The read consistency: none, weak, linearizable or strong (rqlite's level parameter); anything else is weak.
     *
     * @param string $level
     */
    public function setLevel( $level )
    {
        $level = strtolower( trim( (string)$level ) );
        $this->Level = in_array( $level, array( 'none', 'weak', 'linearizable', 'strong' ), true ) ? $level : 'weak';
    }

    /** @return int 0: rqlite speaks no Hrana */
    public function hranaVersion()
    {
        return 0;
    }

    /** @return array the auth header lines of a request */
    protected function authHeaders()
    {
        if ( $this->User === '' && $this->Token === '' )
            return array();
        return array( 'Authorization: Basic ' . base64_encode( $this->User . ':' . $this->Token ) );
    }

    /**
     * Runs one statement: its columns and rows, or false with the error set. Transaction statements change the state
     * only (see the class).
     *
     * @param string $sql
     * @return array|false
     */
    protected function execute( $sql )
    {
        $this->Statements++;
        $this->Pid = getmypid();
        $control = self::transactionControl( $sql );
        if ( $control !== null )
            return $this->control( $control );
        return $this->request( array( (string)$sql ) );
    }

    /**
     * Several statements separated by ";": rqlite runs a string of statements as one, in one request.
     *
     * @param string $sql
     * @return bool
     */
    protected function sequence( $sql )
    {
        return $this->request( array( (string)$sql ), '/db/execute' ) !== false;
    }

    /**
     * What a transaction statement does to the state: 'begin', 'commit', 'rollback', 'savepoint', 'release',
     * 'rollback_to' or null for any other statement (pure).
     *
     * @param string $sql
     * @return string|null
     */
    public static function transactionControl( $sql )
    {
        $head = strtoupper( ltrim( preg_replace( '#^(?:\s+|--[^\n]*\n|/\*.*?\*/)*#s', '', substr( (string)$sql, 0, 256 ) ) ) );
        if ( preg_match( '/^BEGIN\b/', $head ) )
            return 'begin';
        if ( preg_match( '/^(COMMIT|END)\b/', $head ) )
            return 'commit';
        if ( preg_match( '/^ROLLBACK\s+(TRANSACTION\s+)?TO\b/', $head ) )
            return 'rollback_to';
        if ( preg_match( '/^ROLLBACK\b/', $head ) )
            return 'rollback';
        if ( preg_match( '/^SAVEPOINT\b/', $head ) )
            return 'savepoint';
        if ( preg_match( '/^RELEASE\b/', $head ) )
            return 'release';
        return null;
    }

    /** A transaction statement: the state only */
    protected function control( $what )
    {
        if ( $what === 'begin' )
            $this->InTransaction = true;
        elseif ( $what === 'commit' )
            $this->InTransaction = false;
        elseif ( $what === 'rollback' || $what === 'rollback_to' )
        {
            if ( $what === 'rollback' )
                $this->InTransaction = false;
            $this->LostRollbacks++;
            if ( class_exists( 'eZDebug', false ) )
                eZDebug::writeWarning( 'rqlite has no interactive transactions: the statements before this ROLLBACK were committed one by one and stay', __CLASS__ );
        }
        $this->Changes = 0;
        $this->setError( 0, '', 'not an error' );
        return array( 'columns' => array(), 'rows' => array(), 'affected' => 0 );
    }

    /**
     * Whether the statements are UTF-8, which their JSON needs; the error is set when not. A blob literal, as libSQL
     * gets one, is no way out here: rqlite answers it as base64 text, by the column's declared type.
     *
     * @param array $statements
     * @return bool
     */
    protected function isSendable( array $statements )
    {
        foreach ( $statements as $sql )
        {
            if ( self::isUtf8( (string)$sql ) )
                continue;
            $this->setError( 1, '', 'the statement holds bytes that are not UTF-8; it was not sent' );
            return false;
        }
        return true;
    }

    /**
     * Sends statements and reads the first result.
     *
     * @param array $statements
     * @param string $path /db/request (reads and writes) or /db/execute
     * @return array|false
     */
    protected function request( array $statements, $path = '/db/request' )
    {
        if ( !$this->isSendable( $statements ) )
            return false;
        $url = $this->Url . $path . '?level=' . $this->Level . '&timings=false';
        $answer = $this->send( 'POST', $url, json_encode( $statements ) );
        if ( $answer['status'] === 0 )
        {
            $this->setError( self::TRANSPORT_ERROR, '', 'rqlite did not answer: ' . $answer['error'] );
            return false;
        }
        if ( $answer['status'] === 401 || $answer['status'] === 403 )
        {
            $this->setError( 23, 'AUTH', 'rqlite refused the credentials (HTTP ' . $answer['status'] . ')' );
            return false;
        }
        $data = json_decode( $answer['body'], true, 512, JSON_BIGINT_AS_STRING );
        if ( $answer['status'] !== 200 || !is_array( $data ) )
        {
            $this->setError( self::TRANSPORT_ERROR, '', 'rqlite answered HTTP ' . $answer['status'] . ': ' . self::shorten( trim( $answer['body'] ) ) );
            return false;
        }
        if ( isset( $data['error'] ) && $data['error'] !== '' )
        {
            $this->setError( 1, '', self::shorten( (string)$data['error'] ) );
            return false;
        }
        $result = isset( $data['results'][0] ) && is_array( $data['results'][0] ) ? $data['results'][0] : array();
        return $this->readResult( $result );
    }

    /**
     * One result of rqlite: columns, rows and the counts, or false with the error set.
     *
     * @param array $result
     * @return array|false
     */
    protected function readResult( array $result )
    {
        if ( isset( $result['error'] ) && $result['error'] !== '' )
        {
            $message = (string)$result['error'];
            $this->setError( self::errorCode( $message ), '', self::shorten( $message ) );
            return false;
        }
        $columns = isset( $result['columns'] ) ? array_map( 'strval', (array)$result['columns'] ) : array();
        $types = isset( $result['types'] ) ? (array)$result['types'] : array();
        $rows = array();
        foreach ( isset( $result['values'] ) ? (array)$result['values'] : array() as $row )
        {
            $values = array();
            foreach ( array_values( (array)$row ) as $n => $value )
                $values[] = self::decodeJsonValue( $value, isset( $types[$n] ) ? (string)$types[$n] : '' );
            $rows[] = $values;
        }
        $this->Changes = isset( $result['rows_affected'] ) ? (int)$result['rows_affected'] : 0;
        if ( isset( $result['last_insert_id'] ) && $result['last_insert_id'] !== null )
            $this->LastInsertRowId = self::decodeInteger( $result['last_insert_id'] );
        $this->setError( 0, '', 'not an error' );
        return array( 'columns' => $columns, 'rows' => $rows, 'affected' => $this->Changes );
    }

    /**
     * A JSON value as PHP's SQLite3 gives it: an integer as int (a string beyond PHP's range), a float, text, a BLOB
     * (base64 text, by the declared type) as its bytes, null (pure).
     *
     * @param mixed $value
     * @param string $type the column's declared type
     * @return mixed
     */
    public static function decodeJsonValue( $value, $type = '' )
    {
        if ( $value === null || is_int( $value ) || is_float( $value ) )
        {
            if ( is_float( $value ) && floor( $value ) === $value && abs( $value ) < 9007199254740992 && stripos( $type, 'int' ) !== false )
                return (int)$value;
            return $value;
        }
        if ( is_bool( $value ) )
            return $value ? 1 : 0;
        if ( is_array( $value ) )
            return implode( '', array_map( 'chr', $value ) );   // a BLOB as a byte array
        $text = (string)$value;
        if ( stripos( $type, 'int' ) !== false && preg_match( '/^-?\d{16,}$/', $text ) )
            return self::decodeInteger( $text );   // JSON_BIGINT_AS_STRING
        if ( strtolower( $type ) === 'blob' )
        {
            $bytes = base64_decode( $text, true );
            return $bytes === false ? $text : $bytes;
        }
        return $text;
    }

    /**
     * The SQLite result code of an error message of rqlite (it sends the text only) (pure).
     *
     * @param string $message
     * @return int
     */
    public static function errorCode( $message )
    {
        $message = strtolower( (string)$message );
        if ( strpos( $message, 'constraint' ) !== false )
            return 19;
        if ( strpos( $message, 'database is locked' ) !== false || strpos( $message, 'busy' ) !== false )
            return 5;
        if ( strpos( $message, 'readonly' ) !== false || strpos( $message, 'read-only' ) !== false )
            return 8;
        if ( strpos( $message, 'not leader' ) !== false || strpos( $message, 'leadership' ) !== false )
            return self::TRANSPORT_ERROR;
        return 1;
    }

    /** Nothing is held open between requests */
    public function close()
    {
        $this->InTransaction = false;
        $this->Curl = null;
        return true;
    }

    /**
     * The version of rqlite (the X-Rqlite-Version header of /status, or its build.version), '' when it does not say.
     *
     * @return string
     */
    public function serverVersion()
    {
        $answer = $this->send( 'GET', $this->Url . '/status', null );
        if ( $answer['status'] !== 200 )
            return '';
        $data = json_decode( $answer['body'], true );
        return isset( $data['build']['version'] ) ? 'rqlite ' . $data['build']['version'] : '';
    }

    /**
     * Whether the node answers and the cluster has a leader (GET /readyz).
     *
     * @return bool
     */
    public function ping()
    {
        $answer = $this->send( 'GET', $this->Url . '/readyz', null );
        if ( $answer['status'] === 200 )
            return true;
        $this->setError( self::TRANSPORT_ERROR, '', $answer['error'] !== '' ? $answer['error'] : 'rqlite answered HTTP ' . $answer['status'] );
        return false;
    }
}
