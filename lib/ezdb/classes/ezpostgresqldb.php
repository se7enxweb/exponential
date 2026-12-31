<?php
/**
 * File containing the eZPostgreSQLDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3d18f47551), Copyright (C) Mugo Web, GPL v2
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 1bd250d4c6), Copyright (C) Mugo Web, GPL v2
 * @version //autogentag//
 * @package lib
 */

/*!
  \class eZPostgreSQLDB ezpostgresqldb.php
  \ingroup eZDB
  \brief  The eZPostgreSQLDB class provides PostgreSQL database functions.

  eZPostgreSQLDB implementes PostgreSQLDB specific database code.

  \sa eZDB
*/
class eZPostgreSQLDB extends eZDBInterface
{
    /**
     * The range of an integer column: signed 32-bit (eZDBInterface::clampInteger()).
     *
     * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3774a54ead), Copyright (C) Mugo Web, GPL v2
     *
     * @var int
     */
    const MAX_INT = 2147483647;

    /** @var int see MAX_INT */
    const MIN_INT = -2147483648;

    /**
     * The SQLSTATEs of a connection the server ended or that broke: 57P01 administrator command, 57P02 crash shutdown,
     * 57P03 cannot connect now, 57P05 idle_session_timeout (PostgreSQL 14+), 08xxx connection exceptions.
     *
     * @since 6.0.15
     */
    const RECONNECT_SQLSTATES = array( '57P01', '57P02', '57P03', '57P05', '08000', '08003', '08006', '08001', '08004' );

    /**
     * [DatabaseSettings] ReconnectOnLoss: a statement that failed because the connection was lost is sent once more
     * on a new connection, outside a transaction only; a persistent worker checks its connection at the start of a
     * request (ensureConnectionAlive()).
     *
     * @var bool
     * @since 6.0.15
     */
    public $ReconnectOnLoss = true;

    /** @var int how often the connection was opened again since this driver was made (lost connections) */
    public $Reconnects = 0;

    /** @var bool the connection was lost and could not be opened again; the next request start tries again */
    protected $LostConnection = false;

    /** @var bool connect() opens a new connection even where PHP would give back an open one of the same string */
    protected $ForceNewConnection = false;

    /**
     * Creates a new eZPostgreSQLDB object and connects to the database.
     *
     * @param array $parameters
     * @throws eZDBNoConnectionException
     */
    public function __construct( $parameters )
    {
        parent::__construct( $parameters );

        if ( !extension_loaded( 'pgsql' ) )
        {
            if ( function_exists( 'eZAppendWarningItem' ) )
            {
                eZAppendWarningItem( array( 'error' => array( 'type' => 'ezdb',
                                                              'number' => eZDBInterface::ERROR_MISSING_EXTENSION ),
                                            'text' => 'PostgreSQL extension was not found, the DB handler will not be initialized.' ) );
                $this->IsConnected = false;
            }
            eZDebug::writeWarning( 'PostgreSQL extension was not found, the DB handler will not be initialized.', 'eZPostgreSQLDB' );
            return;
        }

        eZDebug::createAccumulatorGroup( 'postgresql_total', 'Postgresql Total' );

        $ini = eZINI::instance();
        $this->ReconnectOnLoss = !$ini->hasVariable( 'DatabaseSettings', 'ReconnectOnLoss' )
                              || $ini->variable( 'DatabaseSettings', 'ReconnectOnLoss' ) !== 'disabled';

        if ( !function_exists( 'pg_pconnect' ) && !function_exists( 'pg_connect' ) )
        {
            $this->IsConnected = false;
            eZDebug::writeError( "PostgreSQL support not compiled into PHP, contact your system administrator", "eZPostgreSQLDB" );
            return;
        }

        $this->DBConnection = $this->connect();
        if ( !$this->DBConnection )
            throw new eZDBNoConnectionException( $this->Server, $this->ErrorMessage, $this->ErrorNumber );
        $this->IsConnected = true;
        $this->setErrorVerbosity();
    }

    /**
     * Opens the connection: pg_pconnect() with [DatabaseSettings] UsePersistentConnection=enabled, pg_connect()
     * otherwise; ConnectRetries more attempts, ConnectRetryWaitTime seconds apart, when it fails.
     *
     * @return resource|object|false the connection, or false
     * @since 6.0.15
     */
    protected function connect()
    {
        $refused = expTestRunDatabase::serverReason( 'postgresql', $this->Server, $this->Port, '', $this->DB );
        if ( $refused !== null )
        {
            $this->IsConnected = false;
            throw new eZDBNoConnectionException( 'postgresql', $refused, 0 );
        }

        $connectString = self::connectString( $this->Server, $this->Port, $this->DB, $this->User, $this->Password );
        $persistent = eZINI::instance()->variable( 'DatabaseSettings', 'UsePersistentConnection' ) == 'enabled' && function_exists( 'pg_pconnect' )
                      && !self::isBeforeFork();
        if ( $persistent )
            eZDebugSetting::writeDebug( 'kernel-db-postgresql', 'enabled', "using persistent connection" );
        else
            eZDebugSetting::writeDebug( 'kernel-db-postgresql', "using real connection",  "using real connection" );

        $maxAttempts = $this->connectRetryCount();
        $waitTime = $this->connectRetryWaitTime();
        $connection = false;
        for ( $attempt = 0; $attempt <= $maxAttempts && !$connection; $attempt++ )
        {
            if ( $attempt > 0 )
                sleep( $waitTime );
            // avoid automatic SQL errors
            $oldHandling = eZDebug::setHandleType( eZDebug::HANDLE_EXCEPTION );
            eZDebug::accumulatorStart( 'postgresql_connection', 'postgresql_total', 'Database connection'  );
            try {
                if ( $persistent )
                    $connection = pg_pconnect( $connectString );
                else if ( $this->ForceNewConnection )
                    $connection = pg_connect( $connectString, PGSQL_CONNECT_FORCE_NEW );
                else
                    $connection = pg_connect( $connectString );
            } catch( ErrorException $e ) {
                $connection = false;
            }
            eZDebug::accumulatorStop( 'postgresql_connection' );
            eZDebug::setHandleType( $oldHandling );
        }
        return $connection;
    }

    public static function connectString( $server = null, $port = null, $db = null, $user = null, $password = null )
    {
        $connectParams = array();
        if ( $server !== false and $server !== null )
            $connectParams[] = "host='$server'";
        if ( $db !== false and $db !== null )
            $connectParams[] = "dbname='$db'";
        if ( $user !== false and $user !== null )
            $connectParams[] = "user='$user'";
        if ( $password !== false and $password !== null )
            $connectParams[] = "password='$password'";
        if ( $port )
            $connectParams[] = "port='$port'";

        return implode( " ", $connectParams );
    }

    function availableDatabases()
    {
        // The databases this user may connect to, by name. Templates, and
        // databases that accept no connections, cannot hold a site. (The loop
        // this replaces counted down to 1 and so always left out the first row.)
        $query = "SELECT datname FROM pg_database" .
                 " WHERE NOT datistemplate AND datallowconn" .
                 "   AND has_database_privilege( current_user, datname, 'CONNECT' )" .
                 " ORDER BY datname";
        $rows = $this->arrayQuery( $query, array( 'column' => 'datname' ) );

        return is_array( $rows ) ? array_values( $rows ) : array();
    }

    function databaseName()
    {
        return 'postgresql';
    }

    /**
     * The SQL dialect of the portable helpers (eZDBInterface::sqlLimit() ...): PostgreSQL.
     *
     * @return string
     * @since 6.0.15
     */
    public function sqlHelperDialect()
    {
        return 'postgresql';
    }

    /**
     * Whether this connection's string literals take a backslash literally (standard_conforming_strings, on by
     * default since PostgreSQL 9.1). Read from the connection: the server reports every change of the setting,
     * a SET in this session included, so asking costs no statement. Null without a connection.
     * eZDBQueryCache::backslashEscapes() asks it to tell where a literal ends.
     *
     * @return bool|null
     */
    function standardConformingStrings()
    {
        if ( !$this->DBConnection || !function_exists( 'pg_parameter_status' ) )
            return null;
        $value = @pg_parameter_status( $this->DBConnection, 'standard_conforming_strings' );
        return $value === false ? null : $value === 'on';
    }

    function bindingType( )
    {
        return eZDBInterface::BINDING_NO;
    }

    function bindVariable( $value, $fieldDef = false )
    {
        return $value;
    }

    /**
     * Sends one statement on $connection and returns its result (false on failure, with the warning PHP gives).
     *
     * Through the extended query protocol (pg_query_params() without parameters): the server parses the text as one
     * statement and refuses a text with several ("cannot insert multiple commands into a prepared statement",
     * SQLSTATE 42601), so a value that got into a statement unescaped cannot add a statement of its own (an UPDATE
     * after a SELECT). Transactions, LOCK, SET, DDL and dollar-quoted function bodies are single statements and run
     * there as well. Only a text without any ";" (so one statement in any case) that holds a parameter placeholder
     * ($1 ...), which the extended protocol would read as a parameter that was not given, goes through the simple
     * protocol (pg_query()) as before. A script of several statements is sent with queryScript().
     *
     * @param resource|object $connection
     * @param string $sql
     * @return resource|object|false
     * @since 6.0.15
     */
    protected function sendStatement( $connection, $sql )
    {
        if ( self::needsSimpleProtocol( $sql ) )
            return pg_query( $connection, $sql );
        return pg_query_params( $connection, $sql, array() );
    }

    /**
     * Whether a statement goes through the simple query protocol (see sendStatement()): it holds something the
     * extended protocol reads as a parameter placeholder ($1, $2 ...; also inside a string, where it would be
     * harmless, as no SQL is parsed here) and no ";" apart from trailing ones, so it cannot be more than one statement.
     *
     * @param string $sql
     * @return bool
     * @since 6.0.15
     */
    public static function needsSimpleProtocol( $sql )
    {
        $sql = rtrim( (string)$sql, " \t\r\n;" );
        return strpos( $sql, ';' ) === false && preg_match( '/\$[0-9]/', $sql ) === 1;
    }

    /**
     * Runs a script of several statements separated by ";" in one call, through the simple query protocol, on the
     * primary. For SQL the code itself carries (an upgrade or schema script), never for a statement built from a
     * request: query() and arrayQuery() run one statement only. The statements run in one implicit transaction
     * unless the script has its own. Errors are handled as by query().
     *
     * @param string $sql
     * @return bool
     * @since 6.0.15
     */
    function queryScript( $sql )
    {
        if ( !$this->isConnected() )
            return false;
        $this->notePrimaryStatement( $sql );
        $oldHandling = eZDebug::setHandleType( eZDebug::HANDLE_EXCEPTION );
        try
        {
            $result = @pg_query( $this->DBConnection, $sql );
        }
        catch ( Throwable $e )
        {
            $result = false;
        }
        eZDebug::setHandleType( $oldHandling );
        if ( !$result )
        {
            $this->setError();
            $this->ErrorMessage = self::reasonWithoutValues( $this->ErrorMessage );
            eZDebug::writeError( self::failedQueryMessage( $this->ErrorMessage, $sql, 2000, $this->readsBackslashEscapes() ), "eZPostgreSQLDB" );
            if ( $this->errorHandling == eZDB::ERROR_HANDLING_EXCEPTIONS )
                throw new eZDBException( $this->ErrorMessage, $this->ErrorNumber );
            $this->reportError();
            return false;
        }
        eZDBQueryCache::noteWrite( $this, $sql );
        return true;
    }

    function query( $sql, $server = false )
    {
        if ( $this->isConnected() )
        {
            eZDebug::accumulatorStart( 'postgresql_query', 'postgresql_total', 'Postgresql queries' );
            if ( $this->OutputSQL )
            {
                $this->startTimer();
            }
            // A read replica ([DatabaseSettings] UseSlaveServer): a plain SELECT of an anonymous GET/HEAD request that
            // has written nothing yet may run there; anything else, or a failure there, runs on the primary.
            $result = false;
            $replica = $this->replicaConnectionFor( $sql, $server );
            if ( $replica )
                $result = $this->replicaQuery( $replica, $sql );
            else
                $this->notePrimaryStatement( $sql );
            // postgres will by default cast an error if a query fails
            // exception handling mode needs to catch this exception and set the $result variable to false
            if ( $result === false && $this->errorHandling == eZDB::ERROR_HANDLING_EXCEPTIONS )
            {
                $oldHandling = eZDebug::setHandleType( eZDebug::HANDLE_EXCEPTION );
                try {
                    $result = $this->sendStatement( $this->DBConnection, $sql );
                } catch( ErrorException $e ) {
                    $result = false;
                }
                eZDebug::setHandleType( $oldHandling );
            }
            else if ( $result === false )
            {
                // The warning would repeat the server's message, values included; the failure is logged once below, masked.
                set_error_handler( static function () { return true; }, E_WARNING );
                try
                {
                    $result = $this->sendStatement( $this->DBConnection, $sql );
                }
                finally
                {
                    restore_error_handler();
                }
            }

            if ( $this->OutputSQL )
            {
                $this->endTimer();
                if ($this->timeTaken() > $this->SlowSQLTimeout)
                {
                    $this->reportQuery( 'eZPostgreSQLDB', $sql, false, $this->timeTaken() );
                }
            }
            eZDebug::accumulatorStop( 'postgresql_query' );

            if ( !$result )
            {
                $this->setError();
                // A lost connection outside a transaction: opened again and the statement sent once more
                // (ReconnectOnLoss); expPostgreSQLWireDB also after a serialization failure
                $retried = $this->retryFailedQuery( $sql, $server );
                if ( $retried )
                    $result = $retried;
            }
            if ( !$result )
            {
                $this->ErrorMessage = self::reasonWithoutValues( $this->ErrorMessage );
                eZDebug::writeError( self::failedQueryMessage( $this->ErrorMessage, $sql, 2000, $this->readsBackslashEscapes() ), "eZPostgreSQLDB" );
                if ( $this->errorHandling == eZDB::ERROR_HANDLING_EXCEPTIONS )
                {
                    throw new eZDBException( $this->ErrorMessage, $this->ErrorNumber );
                }
                $this->reportError();
            }
            // A write makes the query cache's results for its tables stale.
            if ( $result )
                eZDBQueryCache::noteWrite( $this, $sql );
        }
        else
            $result = false;
        return $result;
    }


    /**
     * A failed statement's second chance: the result of running it again, or false. A statement that failed because
     * the connection was lost (the server ended an idle session, a restart, a network break) is sent once more on a
     * new connection, when [DatabaseSettings] ReconnectOnLoss is enabled and no transaction is open; inside a
     * transaction nothing is repeated, the transaction is lost as a whole. Any other error is the statement's.
     * expPostgreSQLWireDB also repeats a statement after a serialization failure. setError() has run: ErrorNumber
     * is the SQLSTATE.
     *
     * @param string $sql
     * @param int|bool $server
     * @return resource|object|false
     * @since 6.0.15
     */
    protected function retryFailedQuery( $sql, $server )
    {
        if ( (int)$this->TransactionCounter > 0 || !$this->reconnectOnLossEnabled() )
            return false;
        if ( !$this->connectionLost() )
            return false;
        // even when the statement succeeds on the new connection, others of the request may have failed before
        self::noteDegraded( 'the connection was lost during the request (' . $this->ErrorNumber . ')' );
        if ( !$this->reconnect( 'a statement failed on the lost connection (' . $this->ErrorNumber . ')' ) )
            return false;
        return $this->sendAgain( $sql );
    }

    /**
     * Whether a lost connection may be opened again ([DatabaseSettings] ReconnectOnLoss).
     *
     * @return bool
     * @since 6.0.15
     */
    protected function reconnectOnLossEnabled()
    {
        return (bool)$this->ReconnectOnLoss;
    }

    /**
     * Whether the last error says the connection is gone (its SQLSTATE or message), or libpq says so.
     *
     * @return bool
     * @since 6.0.15
     */
    protected function connectionLost()
    {
        return self::isConnectionLost( (string)$this->ErrorNumber, (string)$this->ErrorMessage ) || !$this->connectionAlive();
    }

    /**
     * Whether an error is a lost connection: one of RECONNECT_SQLSTATES, or a message of libpq that says the server
     * closed or broke the connection (libpq gives no SQLSTATE then: ErrorNumber is 1).
     *
     * @param string $sqlState
     * @param string $message
     * @return bool
     * @since 6.0.15
     */
    public static function isConnectionLost( $sqlState, $message = '' )
    {
        if ( in_array( (string)$sqlState, self::RECONNECT_SQLSTATES, true ) )
            return true;
        return (bool)preg_match( '/server closed the connection unexpectedly|no connection to the server|connection (?:to server )?.*(?:lost|reset|refused)|SSL SYSCALL error|could not receive data from server|could not send data to server|terminating connection due to (?:administrator command|idle-session timeout)/i', (string)$message );
    }

    /**
     * Whether the connection still answers (libpq's view of it; no statement is sent).
     *
     * @return bool
     * @since 6.0.15
     */
    protected function connectionAlive()
    {
        return $this->DBConnection && @pg_connection_status( $this->DBConnection ) === PGSQL_CONNECTION_OK;
    }

    /**
     * Opens the connection again after it was lost: the old one is closed, connect() opens a new one, the session is
     * set up as after the first connect. A notice says why. When no connection can be made the driver is left
     * unconnected (statements fail) and the next request start tries again (ensureConnectionAlive()).
     *
     * @param string $why
     * @return bool whether there is a connection again
     * @since 6.0.15
     */
    protected function reconnect( $why )
    {
        eZDebug::writeNotice( 'The PostgreSQL connection was lost, ' . $why . ': connecting again', __METHOD__ );
        if ( $this->DBConnection )
        {
            // a connection the server ended may already count as closed: pg_close() then throws
            try
            {
                @pg_close( $this->DBConnection );
            }
            catch ( Throwable $e )
            {
            }
        }
        $this->DBConnection = false;
        $this->ForceNewConnection = true;
        try
        {
            $connection = $this->connect();
        }
        finally
        {
            $this->ForceNewConnection = false;
        }
        if ( !$connection )
        {
            $this->IsConnected = false;
            $this->LostConnection = true;
            eZDebug::writeError( 'The PostgreSQL connection could not be opened again: ' . $this->ErrorMessage, __METHOD__ );
            return false;
        }
        $this->DBConnection = $connection;
        $this->IsConnected = true;
        $this->LostConnection = false;
        $this->Reconnects++;
        $this->setErrorVerbosity();
        $this->connectionOpenedAgain();
        return true;
    }

    /**
     * Runs after the connection was opened again (a new server session): a driver that sets session state when it
     * connects sets it again here.
     *
     * @since 6.0.15
     */
    protected function connectionOpenedAgain()
    {
    }

    /**
     * One more attempt at a statement on the primary; setError() on failure.
     *
     * @param string $sql
     * @return resource|object|false
     * @since 6.0.15
     */
    protected function sendAgain( $sql )
    {
        $oldHandling = eZDebug::setHandleType( eZDebug::HANDLE_EXCEPTION );
        try
        {
            $result = @$this->sendStatement( $this->DBConnection, $sql );
        }
        catch ( Throwable $e )
        {
            $result = false;
        }
        eZDebug::setHandleType( $oldHandling );
        if ( !$result )
            $this->setError();
        return $result;
    }

    /**
     * The request start check of a persistent worker (reset hook "dbconnection", eZDBInterface::checkConnectionRequest()):
     * a connection the server ended while the worker was idle (idle_session_timeout, a restart) is opened again
     * before the request's first statement. No statement is sent while the connection is healthy: libpq's status
     * is read, and the socket is asked, without waiting, whether the server sent something while nobody asked
     * (the server's goodbye: libpq's status still says OK until it reads). Only then pg_ping() asks the server,
     * which also resets a broken connection; when that fails the connection is opened anew. Not inside an open
     * transaction (the request start rolls it back first), and not when ReconnectOnLoss is disabled.
     *
     * @return bool whether the connection is usable
     * @since 6.0.15
     */
    public function ensureConnectionAlive()
    {
        if ( !$this->reconnectOnLossEnabled() || (int)$this->TransactionCounter > 0 )
            return (bool)$this->DBConnection;
        if ( !$this->DBConnection )
            return $this->LostConnection ? $this->reconnect( 'it could not be opened again before' ) : false;
        if ( $this->connectionAlive() && !$this->serverSentWhileIdle() )
            return true;
        $answer = $this->pingConnection();
        if ( $answer === 'reset' )
        {
            // pg_ping() reset the connection: a new server session
            eZDebug::writeNotice( 'The PostgreSQL connection was lost while the worker was idle: reset by pg_ping()', __METHOD__ );
            $this->Reconnects++;
            $this->LostConnection = false;
            $this->setErrorVerbosity();
            $this->connectionOpenedAgain();
        }
        if ( $answer !== false )
            return true;
        return $this->reconnect( 'it did not answer at the start of the request' );
    }

    /**
     * Asks the server (pg_ping(), which resets a broken connection, as libpq's PQreset()).
     *
     * @return string|bool 'same': it answered on the same session; 'reset': it answered on a new session; false: no answer
     * @since 6.0.15
     */
    protected function pingConnection()
    {
        $pid = @pg_get_pid( $this->DBConnection );
        if ( !@pg_ping( $this->DBConnection ) || @pg_connection_status( $this->DBConnection ) !== PGSQL_CONNECTION_OK )
            return false;
        return @pg_get_pid( $this->DBConnection ) === $pid ? 'same' : 'reset';
    }

    /**
     * Whether the server sent something on the idle connection (a select() on its socket that does not wait). An
     * idle session gets nothing unasked except a notification of LISTEN, which the kernel does not use, and the
     * message the server sends when it ends the session.
     *
     * @return bool
     * @since 6.0.15
     */
    protected function serverSentWhileIdle()
    {
        if ( !function_exists( 'pg_socket' ) )
            return false;
        $socket = @pg_socket( $this->DBConnection );
        if ( !$socket )
            return false;
        $read = array( $socket );
        $write = null;
        $except = null;
        return (int)@stream_select( $read, $write, $except, 0, 0 ) > 0;
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $retArray = array();
        // The query cache (settings/querycache.ini): the rows, while current.
        $cacheTicket = eZDBQueryCache::lookup( $this, $sql, $params, $cached );
        if ( $cached !== null )
            return $cached;
        if ( $this->isConnected() )
        {
            $limit = -1;
            $offset = 0;
            // check for array parameters
            if ( is_array( $params ) )
            {
//                $params = $min;


                $column = false;
                // Written into the SQL text: integers only, a negative limit means none (-1)
                if ( isset( $params["limit"] ) and is_numeric( $params["limit"] ) )
                {
                    $limit = max( -1, (int)$params["limit"] );
                }

                if ( isset( $params["offset"] ) and is_numeric( $params["offset"] ) )
                {
                    $offset = max( 0, (int)$params["offset"] );
                }
                if ( isset( $params["column"] ) and ( is_numeric( $params["column"] ) or is_string( $params["column"] ) ) )
                    $column = $params["column"];
            }

            if ( $limit != -1 )
            {
                $sql .= "\nLIMIT $limit";
            }
            if ( $offset > 0 )
            {
                if ( $limit == -1 )
                    $sql .= "\n";
                else
                    $sql .= " ";
                $sql .= "OFFSET $offset";
            }

            eZDebug::accumulatorStart( 'postgresql_query', 'postgresql_total', 'Postgresql queries' );

            $result = $this->query( $sql, $server );

            eZDebug::accumulatorStop( 'postgresql_query' );

            if ( $result == false )
            {
                return false;
            }

            if ( pg_num_rows( $result ) > 0 )
            {
                eZDebug::accumulatorStart( 'postgresql_loop', 'postgresql_total', 'Looping result' );
                if ( !is_string( $column ) )
                {
                    for($i = 0; $i < pg_num_rows($result); $i++)
                    {
                        $retArray[$i + $offset] = pg_fetch_array( $result, $i, PGSQL_ASSOC );
                    }
                }
                else
                {
                    for ($i = 0; $i < pg_num_rows( $result ); $i++ )
                    {
                        $tmp_row = pg_fetch_array( $result, $i, PGSQL_ASSOC );
                        $retArray[$i + $offset] =& $tmp_row[$column];
                    }
                }
                eZDebug::accumulatorStart( 'postgresql_loop' );
            }
            pg_free_result( $result );
            eZDBQueryCache::store( $cacheTicket, $retArray );
        }
        return $retArray;
    }

    /*!
     \private
    */
    function subString( $string, $from, $len = null )
    {
        if ( $len == null )
        {
            return " substring( $string from $from ) ";
        }else
        {
            return " substring( $string from $from for $len ) ";
        }

    }

    function concatString( $strings = array() )
    {
        $str = implode( " || " , $strings );
        return "  $str   ";
    }

    /**
     * PostgreSQL's built-in md5(). It gives the same text as encode( digest( ..., 'md5' ), 'hex' ) and needs no
     * pgcrypto: a database made by the Exponential Platform or restored without its extensions does not have it.
     *
     * @param string $str SQL expression
     * @return string
     */
    function md5( $str )
    {
        return " md5( $str ) ";
    }

    function supportedRelationTypeMask()
    {
        return ( eZDBInterface::RELATION_TABLE_BIT |
                 eZDBInterface::RELATION_SEQUENCE_BIT |
                 eZDBInterface::RELATION_TRIGGER_BIT |
                 eZDBInterface::RELATION_VIEW_BIT |
                 eZDBInterface::RELATION_INDEX_BIT );
    }

    function supportedRelationTypes()
    {
        return array( eZDBInterface::RELATION_TABLE,
                      eZDBInterface::RELATION_SEQUENCE,
                      eZDBInterface::RELATION_TRIGGER,
                      eZDBInterface::RELATION_VIEW,
                      eZDBInterface::RELATION_INDEX );
    }

    /*!
     \private
    */
    function relationKind( $relationType )
    {
        $kind = array( eZDBInterface::RELATION_TABLE => 'r',
                       eZDBInterface::RELATION_SEQUENCE => 'S',
                       eZDBInterface::RELATION_TRIGGER => 't',
                       eZDBInterface::RELATION_VIEW => 'v',
                       eZDBInterface::RELATION_INDEX => 'i' );
        if ( !isset( $kind[$relationType] ) )
            return false;
        return $kind[$relationType];
    }

    function relationCounts( $relationMask )
    {
        $relationTypes = $this->supportedRelationTypes();
        $relationKinds = array();
        foreach ( $relationTypes as $relationType )
        {
            $relationBit = ( 1 << $relationType );
            if ( $relationMask & $relationBit )
            {
                $relationKind = $this->relationKind( $relationType );
                if ( $relationKind )
                    $relationKinds[] = $relationKind;
            }
        }
        if ( count( $relationKinds ) == 0 )
            return 0;
        $count = false;
        $relkindText = '';
        $i = 0;
        foreach ( $relationKinds as $relationKind )
        {
            if ( $i > 0 )
                $relkindText .= ' OR ';
            $relkindText .= "relkind='$relationKind'";
            $i++;
        }
        if ( $this->isConnected() )
        {
            $sql = "SELECT COUNT( relname ) as count
                    FROM pg_catalog.pg_class c
                    LEFT JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
                    WHERE ( $relkindText )
                          AND c.relname !~ '^pg_'
                          AND pg_catalog.pg_table_is_visible(c.oid)";
            $array = $this->arrayQuery( $sql, array( 'column' => 'count' ) );
            $count = $array[0];
        }
        return $count;
    }

    function relationCount( $relationType = eZDBInterface::RELATION_TABLE )
    {
        $count = false;
        $relationKind = $this->relationKind( $relationType );
        if ( !$relationKind )
        {
            eZDebug::writeError( "Unsupported relation type '$relationType'", __METHOD__ );
            return false;
        }

        if ( $this->isConnected() )
        {
            $sql = "SELECT COUNT( relname ) as count
                    FROM pg_catalog.pg_class c
                    LEFT JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
                    WHERE c.relkind = '$relationKind'
                          AND c.relname !~ '^pg_'
                          AND pg_catalog.pg_table_is_visible(c.oid)";
            $array = $this->arrayQuery( $sql, array( 'column' => 'count' ) );
            $count = $array[0];
        }
        return $count;
    }

    function relationList( $relationType = eZDBInterface::RELATION_TABLE )
    {
        $count = false;
        $relationKind = $this->relationKind( $relationType );
        if ( !$relationKind )
        {
            eZDebug::writeError( "Unsupported relation type '$relationType'", __METHOD__ );
            return false;
        }

        $array = array();
        if ( $this->isConnected() )
        {
            $sql = "SELECT relname
                    FROM pg_catalog.pg_class c
                    LEFT JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
                    WHERE c.relkind = '$relationKind'
                          AND c.relname !~ '^pg_'
                          AND pg_catalog.pg_table_is_visible( c.oid )";
            $array = $this->arrayQuery( $sql, array( 'column' => 'relname' ) );
        }
        return $array;
    }

    function eZTableList( $server = eZDBInterface::SERVER_MASTER )
    {
        $array = array();
        if ( $this->isConnected() )
        {
            foreach ( array( eZDBInterface::RELATION_TABLE, eZDBInterface::RELATION_SEQUENCE ) as $relationType )
            {
                $sql = "SELECT relname FROM pg_class WHERE relkind='" . $this->relationKind( $relationType ) . "' AND relname like 'ez%'";
                foreach ( $this->arrayQuery( $sql, array( 'column' => 'relname' ) ) as $result )
                {
                    $array[$result] = $relationType;
                }
            }
        }
        return $array;
    }

    function relationMatchRegexp( $relationType )
    {
        return "#^(ez|tmp_notification_rule_s)#";
    }

    function removeRelation( $relationName, $relationType )
    {
        $relationTypeName = $this->relationName( $relationType );
        if ( !$relationTypeName )
        {
            eZDebug::writeError( "Unsupported relation type '$relationType'", __METHOD__ );
            return false;
        }

        if ( $this->isConnected() )
        {
            $sql = "DROP $relationTypeName $relationName";
            return $this->query( $sql );
        }
        return false;
    }

    function lock( $table )
    {
        $this->begin();
        if ( $this->isConnected() )
        {
            if ( is_array( $table ) )
            {
                $lockQuery = "LOCK TABLE";
                $first = true;
                foreach( array_keys( $table ) as $tableKey )
                {
                    if ( $first == true )
                        $first = false;
                    else
                        $lockQuery .= ",";
                    $lockQuery .= " " . $table[$tableKey]['table'];
                }
                $this->query( $lockQuery );
            }
            else
            {
                $this->query( "LOCK TABLE $table" );
            }
        }
    }

    function unlock()
    {
        $this->commit();
    }

    /*!
     The query to start the transaction.
    */
    function beginQuery()
    {
        return $this->query("BEGIN WORK");
    }

    /*!
     The query to commit the transaction.
    */
    function commitQuery()
    {
        return $this->query( "COMMIT WORK" );
    }

    /*!
     The query to cancel the transaction.
    */
    function rollbackQuery()
    {
        return pg_query( $this->DBConnection, "ROLLBACK WORK" );
    }

    /**
     * Returns the last serial ID generated with an auto increment field.
     *
     * In this case that means the current value of the sequence assigned
     * <var>$table</var>
     *
     * @param string|bool $table
     * @param string|bool $column
     * @return int|bool The most recent value for the sequence
     */
    function lastSerialID( $table = false, $column = 'id' )
    {
        $id = false;

        if ( $this->isConnected() )
        {
            $sql = "SELECT currval( '{$table}_{$column}_seq' )";
            $result = $this->sendStatement( $this->DBConnection, $sql );
            if ( !$result )
            {
                eZDebug::writeError( self::failedQueryMessage( pg_last_error( $this->DBConnection ), $sql, 2000, $this->readsBackslashEscapes() ), "eZPostgreSQLDB" );
            }

            if ( $result )
            {
                $array = pg_fetch_row( $result, 0 );
                $id = (int)$array[0];
            }
        }

        return $id;
    }

    /**
     * Asks the server for the SQLSTATE in every error message (libpq's verbose errors), so that setError() can
     * make it the error number. The message keeps its usual form: setError() takes the code and the extra lines
     * of the verbose form out again. libpq builds the message on the client, nothing more is sent.
     */
    protected function setErrorVerbosity()
    {
        if ( $this->DBConnection && function_exists( 'pg_set_error_verbosity' ) )
            pg_set_error_verbosity( $this->DBConnection, PGSQL_ERRORS_VERBOSE );
    }

    /**
     * The error of the last statement: ErrorNumber is its SQLSTATE, the five characters PostgreSQL names every error
     * with ('23505' unique violation, '42P01' undefined table, '25P02' transaction aborted), and 1 when the message
     * has none (an error of the client library); ErrorMessage the message in its usual form, without the code and
     * the LOCATION and ... NAME lines of the verbose form.
     *
     * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3d18f47551), Copyright (C) Mugo Web, GPL v2
     */
    function setError( )
    {
        if ( $this->DBConnection )
        {
            $message = (string)pg_last_error( $this->DBConnection );
            list( $this->ErrorNumber, $this->ErrorMessage ) = self::splitErrorMessage( $message );
        }
    }

    /**
     * Splits a message of libpq into the SQLSTATE and the message as the default verbosity writes it.
     *
     * @param string $message
     * @return array array( SQLSTATE, or 1 when the message has none, or 0 when it is empty; message )
     */
    static function splitErrorMessage( $message )
    {
        if ( $message === '' )
            return array( 0, '' );
        if ( !preg_match( '/^([A-Z]+):  ([0-9A-Z]{5}): /', $message, $m ) )
            return array( 1, $message );
        $message = $m[1] . ':  ' . substr( $message, strlen( $m[0] ) );
        $message = preg_replace( '/^(?:LOCATION|SCHEMA NAME|TABLE NAME|COLUMN NAME|DATATYPE NAME|CONSTRAINT NAME):  .*(?:\n|$)/m', '', $message );
        return array( $m[2], $message );
    }

    function escapeString( $str )
    {
        // As the MySQLi and SQLite3 drivers do: null is an empty string (PHP 8.1 deprecates passing null
        // to str_replace() and pg_escape_string())
        if ( $str === null )
            return '';
        $str = str_replace("\0", '', (string)$str);
        $str = pg_escape_string( $this->DBConnection, $str );
        return $str;
    }

    function close()
    {
        // only an open connection: pg_close( false ) throws a TypeError on PHP 8, and the
        // Velocity warm-up closes the parent's connection before its workers fork
        if ( $this->DBConnection )
            pg_close( $this->DBConnection );
        $this->DBConnection = false;
        $this->IsConnected = false;
        $this->LostConnection = false;
        if ( $this->ReplicaConnection )
            @pg_close( $this->ReplicaConnection );
        $this->ReplicaConnection = false;
        $this->ReplicaState = null;
        $this->ReplicaPinned = false;
    }

    /**
     * Whether a statement may run on a read replica: a plain SELECT that changes nothing and takes no lock. A WITH
     * can hold a data-modifying statement; sequence functions write (and currval() is per session), FOR UPDATE/SHARE
     * and advisory locks lock on the primary only, SELECT ... INTO creates a table. The test is on the text, so a
     * literal that only contains such a word also goes to the primary: that costs a round trip, never correctness.
     *
     * @param string $sql
     * @return bool
     * @since 6.0.15
     */
    public static function isReplicaReadable( $sql )
    {
        $sql = ltrim( (string)$sql, " \t\r\n(" );
        if ( strncasecmp( $sql, 'select', 6 ) !== 0 || !preg_match( '/^select\b/i', $sql )
             || !self::isSingleReplicaStatement( $sql ) )
            return false;
        return !preg_match( '/\b(?:nextval|currval|setval|lastval|pg_advisory\w*|pg_try_advisory\w*|txid_current\w*'
                          . '|pg_current_\w+|pg_notify|set_config|lo_\w+|dblink\w*|pg_sleep\w*)\s*\('
                          . '|\bfor\s+(?:update|share|no\s+key\s+update|key\s+share)\b|\binto\b/i', $sql );
    }

    // requestMayReadReplica(), notePrimaryStatement(), resetReplicaState() and the replica properties are shared by
    // every driver that reads from a replica: eZDBInterface.

    /**
     * The replica connection for this statement, or false for the primary. The first statement of a request that
     * may use the replica decides for the whole request: the request must be allowed to (requestMayReadReplica()),
     * the replica must answer, and it must be streaming from its primary (or be a primary itself), so a replica
     * whose stream is broken is not read. A node without a replica (nothing listens on the configured port) reads
     * the primary, so the same settings serve every node of a cluster.
     *
     * @param string $sql
     * @param int|bool $server eZDBInterface::SERVER_MASTER forces the primary
     * @return resource|object|false
     */
    protected function replicaConnectionFor( $sql, $server )
    {
        if ( !$this->UseSlaveServer || $this->ReplicaPinned || $this->ReplicaState === 'off'
             || $this->TransactionCounter > 0 || $server === eZDBInterface::SERVER_MASTER
             || !self::isReplicaReadable( $sql ) )
            return false;
        if ( $this->ReplicaState === null )
        {
            // a signed-in GET or HEAD reads the replica too with SignedInReadsReplica=enabled (replicaRoute()), only
            // with a WAL position to wait for; before its session opened it reads the primary
            $route = $this->SlaveServer ? $this->replicaRequestRoute() : 'primary';
            if ( $route === 'wait' )
                return false;
            $this->ReplicaState = 'off';
            if ( $route !== 'anonymous' && $route !== 'signed-in' )
                return false;
            if ( !$this->ReplicaConnection || pg_connection_status( $this->ReplicaConnection ) !== PGSQL_CONNECTION_OK )
                $this->ReplicaConnection = $this->connectReplica();
            if ( !$this->ReplicaConnection )
                return false;
            // the primary's WAL position first: whatever it had committed before this request, the standby must have
            // replayed (SlaveServerCatchUp), so a visitor right after an edit sees it, on any node
            $catchUp = $this->replicaSetting( 'SlaveServerCatchUp', 'enabled' ) !== 'disabled' && $this->replicaCatchUpSupported();
            $position = $catchUp ? $this->primaryWalPosition() : '';
            if ( $route === 'signed-in' && $position === '' )
                return false;
            $status = $this->replicaQueryValue( $this->replicaStatusQuery() );
            if ( $status !== 'streaming' && $status !== 'primary' )
            {
                eZDebug::writeWarning( "The read replica {$this->SlaveServer}:{$this->SlavePort} is not streaming ("
                                     . var_export( $status, true ) . "), reading from the primary", __METHOD__ );
                return false;
            }
            if ( $status === 'streaming' && $position !== ''
                 && !$this->replicaHasReplayed( $position, (int)$this->replicaSetting( 'SlaveServerCatchUpWait', 100 ) ) )
            {
                eZDebugSetting::writeDebug( 'kernel-db-postgresql', "The read replica {$this->SlaveServer}:{$this->SlavePort} has not replayed the primary's position $position yet, reading from the primary", __METHOD__ );
                return false;
            }
            $this->ReplicaState = 'on';
        }
        return $this->ReplicaConnection;
    }

    /**
     * Whether the replica replays the primary's WAL, so SlaveServerCatchUp can wait for a position. A database on the
     * PostgreSQL wire protocol whose readers replicate otherwise (expPostgreSQLWireDB, Aurora) answers false.
     *
     * @return bool
     * @since 6.0.15
     */
    protected function replicaCatchUpSupported()
    {
        return true;
    }

    /**
     * Whether the standby can be waited for (replicaCatchUpSupported()), which a signed-in read needs.
     *
     * @return bool
     * @since 6.0.15
     */
    protected function replicaCatchUpAvailable()
    {
        return $this->replicaCatchUpSupported();
    }

    /**
     * The primary's current WAL position (pg_current_wal_lsn()), read on the write connection without pinning the
     * request; '' when it cannot be read (then only the stream status decides, as before).
     *
     * @return string
     * @since 6.0.15
     */
    protected function primaryWalPosition()
    {
        if ( !$this->DBConnection )
            return '';
        $result = @pg_query( $this->DBConnection, 'SELECT pg_current_wal_lsn()' );
        if ( !$result )
            return '';
        $row = pg_fetch_row( $result );
        pg_free_result( $result );
        $lsn = ( $row && $row[0] !== null ) ? (string)$row[0] : '';
        return self::isWalPosition( $lsn ) ? $lsn : '';
    }

    /**
     * Whether $lsn is a PostgreSQL WAL position (pg_lsn text: two hexadecimal numbers joined by a slash).
     *
     * @param string $lsn
     * @return bool
     * @since 6.0.15
     */
    public static function isWalPosition( $lsn )
    {
        return is_string( $lsn ) && (bool)preg_match( '#^[0-9A-Fa-f]{1,8}/[0-9A-Fa-f]{1,8}$#', $lsn );
    }

    /**
     * The statement that asks a standby whether it has replayed $lsn: 't' once it has. Null for anything that is not
     * a WAL position.
     *
     * @param string $lsn
     * @return string|null
     * @since 6.0.15
     */
    public static function catchUpStatement( $lsn )
    {
        if ( !self::isWalPosition( $lsn ) )
            return null;
        return "SELECT pg_last_wal_replay_lsn() >= '{$lsn}'::pg_lsn";
    }

    /**
     * Whether the answer of catchUpStatement() says the standby has replayed the position ('t' from pg_query, true
     * from a driver that converts booleans).
     *
     * @param mixed $value
     * @return bool
     * @since 6.0.15
     */
    public static function catchUpVerdict( $value )
    {
        return $value === true || $value === 't' || $value === 'true' || $value === '1';
    }

    /**
     * Whether the standby has replayed $lsn, waiting up to $waitMs milliseconds for it (PostgreSQL has no wait
     * function for a standby before 19, so the position is asked again every few milliseconds). A failed statement
     * turns the replica off for the request (replicaQuery()).
     *
     * @param string $lsn
     * @param int $waitMs
     * @return bool
     * @since 6.0.15
     */
    protected function replicaHasReplayed( $lsn, $waitMs )
    {
        $statement = self::catchUpStatement( $lsn );
        if ( $statement === null )
            return true;
        $deadline = microtime( true ) + max( 0, (int)$waitMs ) / 1000;
        do
        {
            $value = $this->replicaQueryValue( $statement );
            if ( $value === null )
                return false;
            if ( self::catchUpVerdict( $value ) )
                return true;
            usleep( 5000 );
        } while ( microtime( true ) < $deadline );
        return false;
    }

    /**
     * The statement that tells whether the replica may be read: 'primary', 'streaming', or anything else (not read).
     * A PostgreSQL standby must be streaming from its primary; Amazon Aurora's readers replicate in the storage and
     * have no WAL receiver (expPostgreSQLWireDB asks pg_is_in_recovery() alone there).
     *
     * @return string
     * @since 6.0.15
     */
    protected function replicaStatusQuery()
    {
        return "SELECT CASE WHEN NOT pg_is_in_recovery() THEN 'primary'"
             . " ELSE (SELECT status FROM pg_stat_wal_receiver) END";
    }

    /**
     * Opens the replica connection: once, no retries, a short timeout.
     *
     * @return resource|object|false
     */
    protected function connectReplica()
    {
        $refused = expTestRunDatabase::serverReason( 'postgresql', $this->SlaveServer, $this->SlavePort, '', $this->SlaveDB );
        if ( $refused !== null )
        {
            eZDebug::writeWarning( $refused, __METHOD__ );
            return false;
        }
        $connectString = self::connectString( $this->SlaveServer, $this->SlavePort, $this->SlaveDB, $this->SlaveUser,
                                              $this->SlavePassword ) . " connect_timeout='2'";
        $oldHandling = eZDebug::setHandleType( eZDebug::HANDLE_EXCEPTION );
        try {
            $connection = @pg_connect( $connectString, PGSQL_CONNECT_FORCE_NEW );
        } catch ( Throwable $e ) {
            $connection = false;
        }
        eZDebug::setHandleType( $oldHandling );
        if ( !$connection )
            eZDebugSetting::writeDebug( 'kernel-db-postgresql', "No read replica at {$this->SlaveServer}:{$this->SlavePort}, reading from the primary", __METHOD__ );
        return $connection ?: false;
    }

    /**
     * Runs a SELECT on the replica. On any failure the replica is not used again in this request (and its
     * connection is dropped when it broke) and false is returned, so the caller runs the statement on the primary.
     *
     * @param resource|object $replica
     * @param string $sql
     * @return resource|object|false
     */
    protected function replicaQuery( $replica, $sql )
    {
        $oldHandling = eZDebug::setHandleType( eZDebug::HANDLE_EXCEPTION );
        try {
            $result = @$this->sendStatement( $replica, $sql );
        } catch ( Throwable $e ) {
            $result = false;
        }
        eZDebug::setHandleType( $oldHandling );
        if ( $result === false )
        {
            $this->ReplicaState = 'off';
            eZDebug::writeWarning( 'A statement failed on the read replica and runs on the primary: '
                                 . trim( (string)@pg_last_error( $replica ) ), __METHOD__ );
            if ( pg_connection_status( $replica ) !== PGSQL_CONNECTION_OK )
            {
                @pg_close( $replica );
                $this->ReplicaConnection = false;
            }
        }
        return $result;
    }

    /**
     * The first column of the first row of a statement on the replica, or null.
     *
     * @param string $sql
     * @return string|null
     */
    protected function replicaQueryValue( $sql )
    {
        $result = $this->replicaQuery( $this->ReplicaConnection, $sql );
        if ( !$result )
            return null;
        $row = pg_fetch_row( $result );
        pg_free_result( $result );
        return ( $row && $row[0] !== null ) ? (string)$row[0] : null;
    }

    /**
     * Resets the replica state of the current database; the reset hook itself is eZDBInterface::resetReplicaRequest(),
     * which does this for every driver.
     *
     * @since 6.0.15
     */
    public static function resetRequest()
    {
        eZDBInterface::resetReplicaRequest();
    }

    function createDatabase( $dbName )
    {
        if ( $this->DBConnection != false )
        {
            $this->query( "CREATE DATABASE $dbName" );
            $this->setError();
        }
    }

    function removeDatabase( $dbName )
    {
        if ( $this->DBConnection != false )
        {
            $this->query( "DROP DATABASE $dbName" );
            $this->setError();
        }
    }

    function isCharsetSupported( $charset )
    {
        return true;
    }

    function databaseServerVersion()
    {
        if ( $this->isConnected() )
        {
            $sql = "SELECT version()";
            $result = pg_query( $this->DBConnection, $sql );
            if ( !$result )
            {
                eZDebug::writeError( self::failedQueryMessage( pg_last_error( $this->DBConnection ), $sql, 2000, $this->readsBackslashEscapes() ), "eZPostgreSQLDB" );
            }

            if ( $result )
            {
                $array = pg_fetch_row( $result, 0 );
                $versionText = $array[0];
            }
            list( $dbType, $versionInfo ) = explode( ' ', $versionText );
            $versionArray = explode( '.', $versionInfo );
            return array( 'string' => $versionInfo,
                          'values' => $versionArray );
        }
        return false;
    }

    /**
     * Sets PostgreSQL sequence values to the maximum values used in the corresponding columns. Only the tables of
     * the search path: an extension keeps tables with serial columns in schemas of its own (TimescaleDB's
     * _timescaledb_config), which setval() without the schema would not find, and none of the system catalogue
     * (Citus keeps pg_dist_node there).
     */
    function correctSequenceValues()
    {
        if ( $this->isConnected() )
        {
            $rows = $this->arrayQuery( "SELECT pg_class.relname AS table, pg_attribute.attname AS column
                FROM pg_class,pg_attribute,pg_attrdef
                WHERE pg_get_expr(pg_attrdef.adbin, pg_attrdef.adrelid) LIKE 'nextval(%'
                    AND pg_attrdef.adrelid=pg_attribute.attrelid
                    AND pg_attrdef.adnum=pg_attribute.attnum
                    AND pg_attribute.attrelid=pg_class.oid
                    AND pg_catalog.pg_table_is_visible(pg_class.oid)
                    AND pg_class.relnamespace NOT IN ( SELECT oid FROM pg_catalog.pg_namespace
                                                       WHERE nspname IN ( 'pg_catalog', 'information_schema' ) )" );
            foreach ( $rows as $row )
            {
                $this->query( "SELECT setval('".$row['table'].'_'.$row['column']."_seq', max(".$row['column'].")) from ".$row['table'] );
            }
            return true;
        }
        return false;
    }

    /// \privatesection
}

?>