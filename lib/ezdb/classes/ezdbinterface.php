<?php
/**
 * File containing the eZDBInterface class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3d18f47551), Copyright (C) Mugo Web, GPL v2
 * @version //autogentag//
 * @package lib
 */

/**
 * The eZDBInterface defines the interface for all database implementations
 *
 * @todo Convert methods and variables marked as protected/private to protected/private methods and variables
 *
 * @package lib
 * @subpackage eZDB
 */
class eZDBInterface
{
    /**
     * SQL statement profile for this request: null until the first statement
     * looks for var/tmp/sql_profile.on, then true or false. Off it costs one
     * file_exists() per request. ezpKernelWeb resets it at the start of every
     * request (resetSQLProfile()): a persistent worker would otherwise carry
     * the counters of the process it was started from -- under Velocity every
     * line repeated the warm-up's statements and its start time.
     *
     * @var bool|null
     */
    public static $SQLProfileOn = null;
    protected static $SQLProfile = array( 'total' => 0, 'select' => 0, 'seconds' => 0.0, 'seen' => array(), 'repeats' => 0, 'repeatSeconds' => 0.0, 'started' => 0.0 );
    /** @var string|false eZExecution::requestKey() of the request writeSQLProfile() is registered for */
    protected static $SQLProfileRegistered = false;

    /** Starts a new request's profile (ezpKernelWeb, once per request). */
    public static function resetSQLProfile()
    {
        self::$SQLProfileOn = null;
        self::$SQLProfile = array( 'total' => 0, 'select' => 0, 'seconds' => 0.0, 'seen' => array(), 'repeats' => 0, 'repeatSeconds' => 0.0, 'started' => microtime( true ) );
    }

    /**
     * Whether a statement may run on a read replica ([DatabaseSettings] UseSlaveServer). Here: never; a driver that
     * reads from a replica (eZPostgreSQLDB, eZMySQLiDB, ezoracle's eZOracleDB) answers for its own SQL dialect.
     *
     * @param string $sql
     * @return bool
     * @since 6.0.15
     */
    public static function isReplicaReadable( $sql )
    {
        return false;
    }

    /**
     * Whether a statement is one statement and not a batch, the test every driver's isReplicaReadable() makes
     * before looking at the SELECT: pg_query() runs "SELECT 1; UPDATE ..." as a whole, so a batch that starts
     * with a SELECT must still go to the primary. A trailing semicolon is allowed; a semicolon inside a literal
     * or a comment also counts as a second statement, which costs a round trip to the primary, never correctness.
     *
     * @param string $sql
     * @return bool
     * @since 6.0.15
     */
    public static function isSingleReplicaStatement( $sql )
    {
        return strpos( rtrim( (string)$sql, " \t\r\n;" ), ';' ) === false;
    }

    /**
     * Whether this request may read from a read replica at all: a web request (PHP-FPM, Apache or a Velocity
     * worker; never cronjobs and scripts), GET or HEAD, of a visitor who is not signed in (no is_logged_in cookie:
     * editors always read the primary, so they see their own work at once). The same rule for every driver.
     *
     * A POST reads the primary, except a POST to the GraphQL end point /api/graphql without a session or credentials
     * whose document holds queries alone (expGraphQLReplicaRequest::mayReadReplica(); never a mutation or a
     * subscription, and the primary whenever the body cannot be read with certainty). The body is php://input, read
     * only for a POST to /api/graphql. (The signature stays as it is: ezoracle's eZOracleDB overrides it.)
     *
     * @param array $server $_SERVER
     * @param array $cookies $_COOKIE
     * @param bool $isWebProcess
     * @return bool
     * @since 6.0.15
     */
    public static function requestMayReadReplica( array $server, array $cookies, $isWebProcess )
    {
        if ( !$isWebProcess )
            return false;
        $method = isset( $server['REQUEST_METHOD'] ) ? strtoupper( (string)$server['REQUEST_METHOD'] ) : '';
        if ( $method === 'POST' )
            return empty( $cookies['is_logged_in'] ) && class_exists( 'expGraphQLReplicaRequest' )
                   && expGraphQLReplicaRequest::mayReadReplica( $server, $cookies );
        if ( $method !== 'GET' && $method !== 'HEAD' )
            return false;
        return empty( $cookies['is_logged_in'] );
    }

    /**
     * Where the read statements of this request go: 'anonymous' (the replica, the rule of requestMayReadReplica()),
     * 'signed-in' (the replica for a signed-in visitor, SignedInReadsReplica), 'primary', or 'wait' (a signed-in GET
     * or HEAD whose session is not open yet: its statements run on the primary and the decision is made at the first
     * read after the session opened, since only the session knows whether it wrote a moment ago).
     *
     * A signed-in visitor (is_logged_in cookie) reads the replica only when all of these hold: SignedInReadsReplica
     * is enabled, the replica catch-up is on ($catchUp: the replica must have applied what the primary had committed
     * at the start of the request, else the request reads the primary), it is a GET or HEAD web request, and the
     * session has not written to the database within the last SignedInPrimaryStickySeconds ($primaryUntil is the
     * time until which it reads the primary). Never a POST, never a command line process.
     *
     * @param array $server $_SERVER
     * @param array $cookies $_COOKIE
     * @param bool $isWebProcess
     * @param bool $signedInReads SignedInReadsReplica=enabled
     * @param bool $catchUp SlaveServerCatchUp is on and the driver can wait for a position
     * @param bool $sessionActive whether the session of the request is open
     * @param int $primaryUntil the session's sticky primary time stamp (0: none)
     * @param int $now
     * @return string 'anonymous', 'signed-in', 'primary' or 'wait'
     * @since 6.0.15
     */
    public static function replicaRoute( array $server, array $cookies, $isWebProcess, $signedInReads, $catchUp,
                                         $sessionActive, $primaryUntil, $now )
    {
        if ( static::requestMayReadReplica( $server, $cookies, $isWebProcess ) )
            return 'anonymous';
        if ( !$isWebProcess || empty( $cookies['is_logged_in'] ) || !$signedInReads || !$catchUp )
            return 'primary';
        $method = isset( $server['REQUEST_METHOD'] ) ? strtoupper( (string)$server['REQUEST_METHOD'] ) : '';
        if ( $method !== 'GET' && $method !== 'HEAD' )
            return 'primary';
        if ( !$sessionActive )
            return 'wait';
        if ( (int)$primaryUntil > (int)$now )
            return 'primary';
        return 'signed-in';
    }

    /**
     * The route of the current request (replicaRoute()), from the settings, the request and its session.
     *
     * @return string
     * @since 6.0.15
     */
    protected function replicaRequestRoute()
    {
        $signedInReads = $this->replicaSetting( 'SignedInReadsReplica', 'disabled' ) === 'enabled';
        $catchUp = $this->replicaSetting( 'SlaveServerCatchUp', 'enabled' ) !== 'disabled' && $this->replicaCatchUpAvailable();
        $sessionActive = false;
        $primaryUntil = 0;
        if ( $signedInReads && $catchUp && !empty( $_COOKIE['is_logged_in'] ) )
            list( $sessionActive, $primaryUntil ) = $this->replicaSessionState();
        return static::replicaRoute( $_SERVER, $_COOKIE, self::isReplicaWebProcess(), $signedInReads, $catchUp,
                                     $sessionActive, $primaryUntil, time() );
    }

    /**
     * Whether this driver can wait for the replica to reach the primary's position (SlaveServerCatchUp), which a
     * signed-in visitor's read of the replica needs. The drivers that can override it.
     *
     * @return bool
     * @since 6.0.15
     */
    protected function replicaCatchUpAvailable()
    {
        return false;
    }

    /**
     * The session of the request: whether it is open, and until when it reads the primary because it wrote
     * (REPLICA_PRIMARY_UNTIL_KEY, a time stamp in the session; no cookie).
     *
     * @return array( bool $active, int $primaryUntil )
     * @since 6.0.15
     */
    protected function replicaSessionState()
    {
        if ( !self::replicaSessionLoaded() )
            return array( false, 0 );
        return array( true, isset( $_SESSION[self::REPLICA_PRIMARY_UNTIL_KEY] ) ? (int)$_SESSION[self::REPLICA_PRIMARY_UNTIL_KEY] : 0 );
    }

    /**
     * Whether the session's data is loaded: PHP calls it active already while the session handler reads it (that
     * read is a statement of the request too, and $_SESSION is still empty then), so eZSession must have finished
     * starting it.
     *
     * @return bool
     * @since 6.0.15
     */
    protected static function replicaSessionLoaded()
    {
        return session_status() === PHP_SESSION_ACTIVE && ( !class_exists( 'eZSession', false ) || eZSession::hasStarted() );
    }

    /**
     * Records in the open session that it wrote: until $until its requests read the primary. False when no session is
     * open (the next write tries again).
     *
     * @param int $until
     * @return bool
     * @since 6.0.15
     */
    protected function replicaMarkSession( $until )
    {
        if ( !self::replicaSessionLoaded() )
            return false;
        $_SESSION[self::REPLICA_PRIMARY_UNTIL_KEY] = (int)$until;
        return true;
    }

    /**
     * Whether a statement changes stored data that a visitor may want to see on the next page: an INSERT, REPLACE,
     * UPDATE, DELETE, TRUNCATE or MERGE, or a schema change, except the bookkeeping every page view of a signed-in
     * visitor writes (the session, the last visit, the audit and notification queues, temporary search tables), which
     * would otherwise keep every session on the primary. A statement whose table cannot be read counts as a write.
     *
     * @param string $sql
     * @return bool
     * @since 6.0.15
     */
    public static function isSessionVisibleWrite( $sql )
    {
        $sql = ltrim( (string)$sql, " \t\r\n(" );
        if ( !preg_match( '/^(insert|replace|update|delete|truncate|merge|alter|create|drop|rename)\b/i', $sql, $m ) )
            return false;
        $verb = strtolower( $m[1] );
        if ( $verb === 'create' && preg_match( '/^create\s+temporary\b/i', $sql ) )
            return false;
        $patterns = array(
            'insert'   => '/^insert\s+(?:(?:low_priority|delayed|high_priority|ignore)\s+)*(?:into\s+)?([`"\[\]\w.]+)/i',
            'replace'  => '/^replace\s+(?:(?:low_priority|delayed)\s+)*(?:into\s+)?([`"\[\]\w.]+)/i',
            'update'   => '/^update\s+(?:(?:low_priority|ignore)\s+)*([`"\[\]\w.]+)/i',
            'delete'   => '/^delete\s+(?:(?:low_priority|quick|ignore)\s+)*from\s+([`"\[\]\w.]+)/i',
            'truncate' => '/^truncate\s+(?:table\s+)?([`"\[\]\w.]+)/i',
        );
        if ( !isset( $patterns[$verb] ) || !preg_match( $patterns[$verb], $sql, $t ) )
            return true;
        $table = strtolower( trim( $t[1], '`"[]' ) );
        if ( ( $dot = strrpos( $table, '.' ) ) !== false )
            $table = trim( substr( $table, $dot + 1 ), '`"[]' );
        return !in_array( $table, self::$ReplicaBookkeepingTables, true ) && strpos( $table, '_tmp_' ) === false;
    }

    /**
     * Whether this process answers web requests (as eZSQLite3DB::isWebProcess()): a read replica is only ever read
     * by those.
     *
     * @return bool
     * @since 6.0.15
     */
    protected static function isReplicaWebProcess()
    {
        return PHP_SAPI !== 'cli' || defined( 'QBIX_WEBSERVER' ) || isset( $_SERVER['QBIX_WORKER'] )
               || isset( $_SERVER['VELOCITY'] ) || class_exists( 'Q_WebServer', false );
    }

    /**
     * A statement that runs on the primary: anything that is not a replica-readable SELECT (a write, BEGIN, a lock,
     * a session setting, a sequence) pins the rest of the request to the primary, so the request reads what it wrote.
     *
     * @param string $sql
     * @since 6.0.15
     */
    protected function notePrimaryStatement( $sql )
    {
        if ( !$this->UseSlaveServer )
            return;
        if ( !$this->ReplicaPinned && !static::isReplicaReadable( $sql ) )
            $this->ReplicaPinned = true;
        // SignedInReadsReplica: a signed-in session that wrote reads the primary for SignedInPrimaryStickySeconds
        // (read-your-writes on top of the catch-up); marked once per request
        if ( !$this->ReplicaSessionMarked && $this->ReplicaPinned && !empty( $_COOKIE['is_logged_in'] )
             && static::isSessionVisibleWrite( $sql )
             && $this->replicaSetting( 'SignedInReadsReplica', 'disabled' ) === 'enabled' )
        {
            $seconds = max( 0, (int)$this->replicaSetting( 'SignedInPrimaryStickySeconds', 10 ) );
            $this->ReplicaSessionMarked = $seconds === 0 || $this->replicaMarkSession( time() + $seconds );
        }
    }

    /**
     * A read replica setting of [DatabaseSettings] in site.ini (SlaveServerMaxLag, SlaveServerStatusCheck,
     * SlaveServerCatchUp, SlaveServerCatchUpWait), read once per connection; $ReplicaSettings answers first.
     *
     * @param string $name
     * @param mixed $default
     * @return mixed
     * @since 6.0.15
     */
    protected function replicaSetting( $name, $default )
    {
        if ( !array_key_exists( $name, $this->ReplicaSettings ) )
        {
            $value = $default;
            if ( class_exists( 'eZINI' ) )
            {
                $ini = eZINI::instance();
                if ( $ini->hasVariable( 'DatabaseSettings', $name ) && trim( (string)$ini->variable( 'DatabaseSettings', $name ) ) !== '' )
                    $value = $ini->variable( 'DatabaseSettings', $name );
            }
            $this->ReplicaSettings[$name] = $value;
        }
        return $this->ReplicaSettings[$name];
    }

    /**
     * Starts a request afresh (also in a persistent Velocity worker): the replica decision and the pin of the
     * request before are forgotten; an open replica connection is kept.
     *
     * @since 6.0.15
     */
    public function resetReplicaState()
    {
        $this->ReplicaState = null;
        $this->ReplicaPinned = false;
        $this->ReplicaSessionMarked = false;
    }

    /**
     * The request reset hook (expKernelServiceScope 'dbreplica'): resets the replica state of the current database,
     * whichever driver it is.
     *
     * @since 6.0.15
     */
    public static function resetReplicaRequest()
    {
        if ( isset( $GLOBALS['eZDBGlobalInstance'] ) && $GLOBALS['eZDBGlobalInstance'] instanceof eZDBInterface )
            $GLOBALS['eZDBGlobalInstance']->resetReplicaState();
    }

    /**
     * Whether the connection is usable at the start of a request, opened again when the server ended it while a
     * persistent worker was idle (eZPostgreSQLDB: [DatabaseSettings] ReconnectOnLoss). A driver that cannot tell
     * answers true and sends nothing.
     *
     * @return bool
     * @since 6.0.15
     */
    public function ensureConnectionAlive()
    {
        return true;
    }

    /**
     * The request reset hook (expKernelServiceScope 'dbconnection'): checks the connection of the current database,
     * if there is one yet (in PHP-FPM there is none when a request starts; a persistent Velocity worker keeps its
     * own). Never throws: a connection that cannot be opened fails the request's first statement as before.
     *
     * @since 6.0.15
     */
    public static function checkConnectionRequest()
    {
        if ( !isset( $GLOBALS['eZDBGlobalInstance'] ) || !( $GLOBALS['eZDBGlobalInstance'] instanceof eZDBInterface ) )
            return;
        try
        {
            $GLOBALS['eZDBGlobalInstance']->ensureConnectionAlive();
        }
        catch ( Throwable $e )
        {
            eZDebug::writeWarning( 'The database connection check at the start of the request failed: ' . $e->getMessage(), __METHOD__ );
        }
    }

    /**
     * Records one statement for the profile (see $SQLProfileOn). What a query
     * cache would save shows as the repeats: a SELECT whose exact text came
     * earlier in the same request, and the time those took. One line per
     * request goes to var/tmp/sql_profile.log.
     *
     * @param string $sql
     * @param float $seconds time the statement took
     */
    public static function profileSQL( $sql, $seconds )
    {
        if ( self::$SQLProfileOn === null )
        {
            self::$SQLProfileOn = file_exists( self::sqlProfilePath( 'sql_profile.on' ) );
            if ( !self::$SQLProfileOn )
                return;
            if ( !self::$SQLProfile['started'] )
                self::$SQLProfile['started'] = microtime( true );
            if ( self::$SQLProfileRegistered !== eZExecution::requestKey() )
            {
                self::$SQLProfileRegistered = eZExecution::requestKey();
                register_shutdown_function( array( 'eZDBInterface', 'writeSQLProfile' ) );
            }
        }
        if ( !self::$SQLProfileOn )
            return;
        $p =& self::$SQLProfile;
        $p['total']++;
        $p['seconds'] += $seconds;
        if ( strncasecmp( ltrim( $sql ), 'select', 6 ) === 0 )
        {
            $p['select']++;
            $hash = md5( $sql );
            if ( isset( $p['seen'][$hash] ) )
            {
                $p['repeats']++;
                $p['repeatSeconds'] += $seconds;
                // The shape, values masked, for the top of the log line.
                $shape = substr( preg_replace( array( "/'[^']*'/", '/\b\d+\b/' ), array( "'?'", '?' ), preg_replace( '/\s+/', ' ', $sql ) ), 0, 90 );
                $p['shapes'][$shape] = ( $p['shapes'][$shape] ?? 0 ) + 1;
            }
            $p['seen'][$hash] = true;
        }
    }

    public static function writeSQLProfile()
    {
        $p = self::$SQLProfile;
        // A request that sent nothing to the database writes no line, on every
        // server alike (a persistent worker stays registered between requests).
        if ( !self::$SQLProfileOn || $p['total'] === 0 )
            return;
        // The request's distinct SELECT texts (as hashes), to compare one
        // request with the next: what a cache shared across requests answers.
        if ( file_exists( self::sqlProfilePath( 'sql_profile.hashes' ) ) )
            @file_put_contents( self::sqlProfilePath( 'sql_profile.hashes.' . sprintf( '%.6f', microtime( true ) ) ), implode( "\n", array_keys( $p['seen'] ) ) );
        $shapes = $p['shapes'] ?? array();
        arsort( $shapes );
        if ( getenv( 'SQL_PROFILE_SHAPES' ) !== false || file_exists( self::sqlProfilePath( 'sql_profile.shapes' ) ) )
        {
            foreach ( array_slice( $shapes, 0, 12, true ) as $shape => $n )
                @file_put_contents( self::sqlProfilePath( 'sql_profile.log' ), sprintf( "      %4dx  %s\n", $n, $shape ), FILE_APPEND );
        }
        @file_put_contents( self::sqlProfilePath( 'sql_profile.log' ),
            sprintf( "%s  %-48s %5d statements %5d selects %5d distinct %5d repeats | db %7.1f ms, repeats %6.1f ms | request %7.1f ms\n",
                date( 'H:i:s' ), substr( (string)( $_SERVER['REQUEST_URI'] ?? 'cli' ), 0, 48 ),
                $p['total'], $p['select'], count( $p['seen'] ), $p['repeats'],
                $p['seconds'] * 1000, $p['repeatSeconds'] * 1000, ( microtime( true ) - $p['started'] ) * 1000 ),
            FILE_APPEND );
    }

    private static function sqlProfilePath( $file )
    {
        return ( defined( 'EXP_ROOT_DIR' ) && strncmp( __DIR__, 'phar://', 7 ) === 0 ? EXP_ROOT_DIR : dirname( __DIR__, 3 ) ) . '/var/tmp/' . $file;
    }

    /**
     * The session key that holds until when a signed-in session reads the primary after it wrote (SignedInReadsReplica,
     * SignedInPrimaryStickySeconds): a Unix time stamp.
     *
     * @since 6.0.15
     */
    const REPLICA_PRIMARY_UNTIL_KEY = 'expReplicaPrimaryUntil';

    const BINDING_NO = 0;
    const BINDING_NAME = 1;
    const BINDING_ORDERED = 2;

    const RELATION_TABLE = 0;
    const RELATION_SEQUENCE = 1;
    const RELATION_TRIGGER = 2;
    const RELATION_VIEW = 3;
    const RELATION_INDEX = 4;

    const RELATION_TABLE_BIT = 1;
    const RELATION_SEQUENCE_BIT = 2;
    const RELATION_TRIGGER_BIT = 4;
    const RELATION_VIEW_BIT = 8;
    const RELATION_INDEX_BIT = 16;

    const RELATION_NONE = 0;
    const RELATION_MASK = 31;

    const ERROR_MISSING_EXTENSION = 1;

    const SERVER_MASTER = 1;
    const SERVER_SLAVE = 2;

    /**
     * Maximal value for int columns. A driver whose integer columns hold more (SQLite, MongoDB) has its own
     * value; read it as $db::MAX_INT, or use clampInteger().
     *
     * @var int
     */
    const MAX_INT = 2147483647;

    /**
     * Minimal value for int columns, see MAX_INT
     *
     * @var int
     */
    const MIN_INT = -2147483648;

    /**
     * $value as an integer that an integer column of this database can hold: a number above MAX_INT of the
     * driver becomes MAX_INT, one below MIN_INT becomes MIN_INT, a fraction is cut off, and a value that is not
     * a number becomes 0. A number written as a float ("1e30") is compared before it is turned into an integer,
     * so it never wraps around.
     *
     * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3774a54ead), Copyright (C) Mugo Web, GPL v2
     *
     * @param mixed $value
     * @return int
     */
    public function clampInteger( $value )
    {
        $max = static::MAX_INT;
        $min = static::MIN_INT;
        if ( is_bool( $value ) )
            return (int)$value;
        if ( is_string( $value ) )
            $value = trim( $value );
        if ( !is_int( $value ) )
        {
            if ( !is_numeric( $value ) )
                return 0;
            if ( is_string( $value ) && preg_match( '/^[+-]?[0-9]+$/', $value ) )
            {
                // Digits only: PHP stops at PHP_INT_MAX / PHP_INT_MIN, so the cast is exact or at the limit
                $value = (int)$value;
            }
            else
            {
                $float = (float)$value;
                if ( is_nan( $float ) )
                    return 0;
                if ( $float >= (float)$max )
                    return $max;
                if ( $float <= (float)$min )
                    return $min;
                $value = (int)$float;
            }
        }
        return max( $min, min( $max, $value ) );
    }

    /**
     * Creates a new eZDBInterface object and connects to the database backend.
     *
     * @param array $parameters
     */
    public function __construct( $parameters )
    {
        $server = $parameters['server'];
        $port = $parameters['port'];
        $user = $parameters['user'];
        $password = $parameters['password'];
        $db = $parameters['database'];
        $useSlaveServer = $parameters['use_slave_server'];
        $slaveServer = $parameters['slave_server'];
        $slavePort = $parameters['slave_port'];
        $slaveUser = $parameters['slave_user'];
        $slavePassword = $parameters['slave_password'];
        $slaveDB =  $parameters['slave_database'];
        $socketPath = $parameters['socket'];
        $charset = $parameters['charset'];
        $isInternalCharset = $parameters['is_internal_charset'];
        $builtinEncoding = $parameters['builtin_encoding'];
        $connectRetries = $parameters['connect_retries'];

        if ( $parameters['use_persistent_connection'] == 'enabled' && !self::isBeforeFork() )
        {
            $this->UsePersistentConnection = true;
        }

        $this->DB = $db;
        $this->Server = $server;
        $this->Port = $port;
        $this->SocketPath = $socketPath;
        $this->User = $user;
        $this->Password = $password;
        $this->UseSlaveServer = $useSlaveServer;
        $this->SlaveDB = $slaveDB;
        $this->SlaveServer = $slaveServer;
        $this->SlavePort = $slavePort;
        $this->SlaveUser = $slaveUser;
        $this->SlavePassword = $slavePassword;
        $this->Charset = $charset;
        $this->IsInternalCharset = $isInternalCharset;
        $this->UseBuiltinEncoding = $builtinEncoding;
        $this->ConnectRetries = $connectRetries;
        $this->DBConnection = false;
        $this->DBWriteConnection = false;
        $this->TransactionCounter = 0;
        $this->TransactionIsValid = false;
        $this->TransactionStackTree = false;

        $this->OutputTextCodec = null;
        $this->InputTextCodec = null;

        $tmpOutputTextCodec = eZTextCodec::instance( $charset, false, false );
        $tmpInputTextCodec = eZTextCodec::instance( false, $charset, false );
        unset( $this->OutputTextCodec );
        unset( $this->InputTextCodec );
        $this->OutputTextCodec = null;
        $this->InputTextCodec = null;

        if ( $tmpOutputTextCodec && $tmpInputTextCodec )
        {
            if ( $tmpOutputTextCodec->conversionRequired() && $tmpInputTextCodec->conversionRequired() )
            {
                $this->OutputTextCodec =& $tmpOutputTextCodec;
                $this->InputTextCodec =& $tmpInputTextCodec;
            }
        }

        $this->OutputSQL = false;
        $this->SlowSQLTimeout = 0;
        $ini = eZINI::instance();
        if ( ( $ini->variable( "DatabaseSettings", "SQLOutput" ) == "enabled" ) and
             ( $ini->variable( "DebugSettings", "DebugOutput" ) == "enabled" ) )
        {
            $this->OutputSQL = true;

            $this->SlowSQLTimeout = (int) $ini->variable( "DatabaseSettings", "SlowQueriesOutput" );
        }
        if ( $ini->variable( "DatabaseSettings", "DebugTransactions" ) == "enabled" )
        {
            // Setting it to an array turns on the debugging
            $this->TransactionStackTree = array();
        }

        $this->QueryAnalysisOutput = false;
        if ( $ini->variable( "DatabaseSettings", "QueryAnalysisOutput" ) == "enabled" )
        {
            $this->QueryAnalysisOutput = true;
        }

        $this->IsConnected = false;
        $this->NumQueries = 0;
        $this->StartTime = false;
        $this->EndTime = false;
        $this->TimeTaken = false;

        $this->AttributeVariableMap =
        array(
            'database_name' => 'DB',
            'database_server' => 'Server',
            'database_port' => 'Port',
            'database_socket_path' => 'SocketPath',
            'database_user' => 'User',
            'use_slave_server' => 'UseSlaveServer',
            'slave_database_name' => 'SlaveDB',
            'slave_database_server' => 'SlaveServer',
            'slave_database_port' => 'SlavePort',
            'slave_database_user' => 'SlaveUser',
            'charset' => 'Charset',
            'is_internal_charset' => 'IsInternalCharset',
            'use_builting_encoding' => 'UseBuiltinEncoding',
            'retry_count' => 'ConnectRetries' );
    }

    /**
     * Returns the available attributes for this database handler.
     *
     * @return array
     */
    function attributes()
    {
        return array_keys( $this->AttributeVariableMap );
    }

    /**
     * Returns true if the attribute $name exists for this database handler.
     *
     * @param string $name
     * @return bool
     */
    function hasAttribute( $name )
    {
        if ( isset( $this->AttributeVariableMap[$name] ) )
        {
            return true;
        }
        return false;
    }

    /**
     * Returns the value of the attribute $name if it exists, otherwise null.
     *
     * @param string $name
     * @return null
     */
    function attribute( $name )
    {
        if ( isset( $this->AttributeVariableMap[$name] ) )
        {
            $memberVariable = $this->AttributeVariableMap[$name];
            return $this->$memberVariable;
        }
        else
        {
            eZDebug::writeError( "Attribute '$name' does not exist", __METHOD__ );
            return null;
        }
    }

    /**
     * Checks if the requested character set matches the one used in the database.
     *
     * The default is to always return true, see the specific database handler for more information.
     *
     * @param string|array $charset
     * @param string $currentCharset The charset that the database uses, will only be set if the match fails.
     * @return bool true if it matches or false if it differs.
     */
    function checkCharset( $charset, &$currentCharset )
    {
        return true;
    }

    /**
     * Prepare the sql file so we can create the database.
     *
     * @access private
     * @param resource $fd The file descriptor
     * @param string $buffer Reference to string buffer for SQL queries.
     * @return array
     */
    function prepareSqlQuery( &$fd, &$buffer )
    {

        $sqlQueryArray = array();
        while( count( $sqlQueryArray ) == 0 && !feof( $fd ) )
        {
            $buffer  .= fread( $fd, 4096 );
            if ( $buffer )
            {
                // Fix SQL file by deleting all comments and newlines
                // eZDebug::writeDebug( $buffer, "read data" );
                $sqlQuery = preg_replace( array( "/^#.*\n" . "/m",
                                                 "#^/\*.*\*/\n" . "#m",
                                                 "/^--.*\n" . "/m",
                                                 "/\n|\r\n|\r/m" ),
                                          array( "",
                                                 "",
                                                 "",
                                                 "\n" ),
                                          $buffer );
//            eZDebug::writeDebug( $sqlQuery, "read data" );

                // Split the query into an array
                $sqlQueryArray = preg_split( "/;\n/m", $sqlQuery );

                if ( preg_match( '/;\n/m', $sqlQueryArray[ count( $sqlQueryArray ) -1 ] ) )
                {
                    $buffer = '';
                }
                else
                {
                    $buffer = $sqlQueryArray[ count( $sqlQueryArray ) -1 ];
                    array_splice( $sqlQueryArray, count( $sqlQueryArray ) -1 , 1 );
                }
            }
            else
            {
                return $sqlQueryArray;

            }
        }
        return $sqlQueryArray;
    }

    /**
     * Inserts the SQL file $sqlFile found in the path $path into the currently connected database.
     *
     * @param string $path
     * @param string $sqlFile
     * @param bool $usePathType
     * @return bool true if succesful.
     */
    function insertFile( $path, $sqlFile, $usePathType = true )
    {
        $type = $this->databaseName();

        if ( $usePathType )
            $sqlFileName = eZDir::path( array( $path, $type, $sqlFile ) );
        else
            $sqlFileName = eZDir::path( array( $path, $sqlFile ) );
        if ( !file_exists( $sqlFileName ) )
        {
            eZDebug::writeError( "File not found: $sqlFileName", __METHOD__ );
            return false;
        }
        $sqlFileHandler = fopen( $sqlFileName, 'rb' );
        $buffer = '';
        $done = false;
        while ( count( ( $sqlArray = $this->prepareSqlQuery( $sqlFileHandler, $buffer ) ) ) > 0 )
        {
            // Turn unneccessary SQL debug output off
            $oldOutputSQL = $this->OutputSQL;
            $this->OutputSQL = false;
            if ( $sqlArray && is_array( $sqlArray ) )
            {
                $done = true;
                foreach( $sqlArray as $singleQuery )
                {
                    $singleQuery = preg_replace( "/\n|\r\n|\r/", " ", $singleQuery );
                    if ( preg_match( "#^ */(.+)$#", $singleQuery, $matches ) )
                    {
                        $singleQuery = $matches[1];
                    }
                    if ( trim( $singleQuery ) != "" )
                    {
//                    eZDebug::writeDebug( $singleQuery );
                        $this->query( trim( $singleQuery ) );
                        if ( $this->errorNumber() )
                        {
                            return false;
                        }
                    }
                }

            }
            $this->OutputSQL = $oldOutputSQL;
        }
        return $done;

    }

    /**
     * Writes a debug notice with query information.
     *
     * @access private
     * @param string $class
     * @param string $sql
     * @param int|string $numRows
     * @param int|string $timeTaken
     * @param bool $asDebug
     */
    function reportQuery( $class, $sql, $numRows, $timeTaken, $asDebug = false )
    {
        $rowText = '';
        if ( $numRows !== false ) $rowText = "$numRows rows, ";

        $backgroundClass = ($this->TransactionCounter > 0  ? "debugtransaction transactionlevel-$this->TransactionCounter" : '');
        if ( $asDebug )
            eZDebug::writeDebug( "$sql", "$class::query($rowText" . number_format( $timeTaken, 3 ) . ' ms) query number per page:' . $this->NumQueries++, $backgroundClass );
        else
            eZDebug::writeNotice( "$sql", "$class::query($rowText" . number_format( $timeTaken, 3 ) . ' ms) query number per page:' . $this->NumQueries++, $backgroundClass );
    }

    /**
     * Enabled or disables sql output.
     *
     * @param bool $enabled
     */
    function setIsSQLOutputEnabled( $enabled )
    {
        $this->OutputSQL = $enabled;
    }

    /**
     * Records the current micro time. End the timer with endTimer() and fetch the result with timeTaken();
     *
     * @access private
     */
    function startTimer()
    {
        $this->StartTime = microtime( true );
    }

    /**
     * Stops the current timer and calculates the time taken.
     *
     * @access private
     */
    function endTimer()
    {
        $this->EndTime = microtime( true );
        // Calculate time taken in ms
        $this->TimeTaken = $this->EndTime - $this->StartTime;
        $this->TimeTaken *= 1000.0;
    }

    /**
     * Returns the micro time when the timer was start or false if no timer.
     *
     * @access private
     * @return bool|float
     */
    function startTime()
    {
        return $this->StartTime;
    }

    /**
     * Returns the micro time when the timer was ended or false if no timer.
     *
     * @access private
     * @return bool|float
     */
    function endTime()
    {
        return $this->EndTime;
    }

    /**
     * Returns the number of milliseconds the last operation took or false if no value.
     *
     * @access private
     * @return bool|float
     */
    function timeTaken()
    {
        return $this->TimeTaken;
    }

    /**
     * Returns the name of driver, this is used to determine the name of the database type.
     *
     * For instance multiple implementations of the MySQL database will all return 'mysql'.
     *
     * @return string
     */
    function databaseName()
    {
        return '';
    }

    /**
     * Returns the socket path for the database or false if no socket path was defined.
     *
     * @return string|bool
     */
    function socketPath()
    {
        return $this->SocketPath;
    }

    /**
     * Returns the number of times the db handler should try to reconnect if it fails.
     *
     * @return int
     */
    function connectRetryCount()
    {
        return $this->ConnectRetries;
    }

    /**
     * Returns the number of seconds the db handler should wait before rereconnecting.
     *
     * @return int
     */
    function connectRetryWaitTime()
    {
        return 3;
    }

    /**
     * Returns a mask of the relation type it supports.
     *
     * @return int
     */
    function supportedRelationTypeMask()
    {
        return eZDBInterface::RELATION_NONE;
    }

    /**
     * Returns if the short column names should be used insted of default ones
     *
     * @return bool
     */
    function useShortNames()
    {
        return false;
    }

    /**
     * Returns an array of the relation types.
     * @return array
     */
    function supportedRelationTypes()
    {
        return array();
    }

    /**
     * Returns a sql-expression(string) to get substring.
     *
     * @param string $string
     * @param int $from
     * @param int $len
     * @return string
     */
    function subString( $string, $from, $len = null )
    {
        return '';
    }

    /**
     * Returns a sql-expression(string) to concatenate strings.
     *
     * @param array $strings
     * @return string
     */
    function concatString( $strings = array() )
    {
        return '';
    }

    /**
     * Returns a sql-expression(string) to generate a md5 sum of the string.
     *
     * @param string $str
     * @return string
     */
    function md5( $str )
    {
        return '';
    }

    /**
     * Returns a sql-expression(string) to generate a bit and  of the argument.
     *
     * @param string $arg1
     * @param string $arg2
     * @return string
     */
    function bitAnd( $arg1, $arg2 )
    {
        return '(' . $arg1 . ' & ' . $arg2 . ' ) ';
    }

    /**
     * Returns a sql-expression(string) to generate a bit and  of the argument.
     *
     * @param string $arg1
     * @param string $arg2
     * @return string
     */
    function bitOr( $arg1, $arg2 )
    {
        return '( ' . $arg1 . ' | ' . $arg2 . ' ) ';
    }

    /**
     * Checks if the version number of the server is equal or larger than $minVersion.
     *
     * Will also check if the database type is correct if $name is set.
     *
     * @param string $minVersion A string denoting the min. required version.
     * @param string|bool $name The name of the database type it requires or false if it does not matter.
     * @return bool true if the server fulfills the requirements.
     */
    function hasRequiredServerVersion( $minVersion, $name = false )
    {
        if ( $name !== false and
             $name != $this->databaseName() )
            return false;

        $version = $this->databaseServerVersion();
        $version = $version['string'];
        return version_compare( $version, $minVersion ) >= 0;
    }

    /**
     * Returns the version of the database server or false if no version could be retrieved/
     *
     * @return string|bool
     */
    function databaseServerVersion()
    {
    }

    /**
     * Returns the version of the database client or false if no version could be retrieved/
     *
     * @return string|bool
     */
    function databaseClientVersion()
    {
    }

    /**
     * Returns true if the charset $charset is supported by the connected database.
     *
     * @param string $charset
     * @return bool
     */
    function isCharsetSupported( $charset )
    {
        return false;
    }

    /**
     * Returns the charset which the database is encoded in.
     *
     * @see usesBuiltinEncoding()
     * @return string
     */
    function charset()
    {
        return $this->Charset;
    }

    /**
     * Returns true if the database handles encoding itself. If not, all queries and returned data must be decoded yourselves.
     *
     * This functionality might be removed in the future
     *
     * @return bool
     */
    function usesBuiltinEncoding()
    {
        return $this->UseBuiltinEncoding;
    }

    /**
     * Returns type of binding used in database plugin.
     *
     * @return int
     */
    function bindingType()
    {
    }

    /**
     * Binds variable.
     *
     * @param mixed $value
     * @param mixed $fieldDef
     * @return mixed
     */
    function bindVariable( $value, $fieldDef = false )
    {
    }

    /**
     * Execute a query on the global MySQL database link.  If it returns an error, the script is halted and the
     * attempted SQL query and MySQL error message are printed.
     *
     * @param string $sql SQL query to execute.
     * @param int|bool $server
     * @return mixed
     */
    function query( $sql, $server = false )
    {
    }

    /**
     * Executes a write that may be left out when the database is busy: a last-seen time, a visit stamp, which the
     * next request writes again. A driver whose database has one writer at a time (SQLite) waits only briefly for
     * the lock and answers false instead of failing; the others run it as query() does.
     *
     * Never for a write that matters: those wait for the lock as long as query() does.
     *
     * @param string $sql
     * @return bool true when it was written
     */
    function queryUnlessBusy( $sql )
    {
        return (bool)$this->query( $sql );
    }

    /**
     * Executes an SQL query and returns the result as an array of accociative arrays.
     *
     * Example:
     * <code>
     * $db->arrayQuery( 'SELECT * FROM eztable', array( 'limit' => 10, 'offset' => 5 ) );
     * </code>
     *
     * @param string $sql SQL query to execute.
     * @param array $params Associative array containing extra parameters, can contain:
     *                      - offset -> The offset of the query.
     *                      - limit -> The limit of the query.
     *                      - column - Limit returned row arrays to only contain this column.
     * @param int|bool $server Which server to execute the query on, either eZDBInterface::SERVER_MASTER or eZDBInterface::SERVER_SLAVE
     * @return array
     */
    function arrayQuery( $sql, $params = array(), $server = false )
    {
    }

    /**
     * Locks one or several tables
     *
     * @param string|array $table
     */
    function lock( $table )
    {
    }

    /**
     * Releases table locks.
     *
     * @return void
     */
    function unlock()
    {
    }

    /**
     * Begin a new transaction.
     *
     * If we are already in transaction then we omit this new transaction and its matching commit or rollback.
     *
     * @return bool
     */
    function begin()
    {
        $ini = eZINI::instance();
        if ($ini->variable( "DatabaseSettings", "Transactions" ) == "enabled")
        {
            if ( $this->TransactionCounter > 0 )
            {
                if ( is_array( $this->TransactionStackTree ) )
                {
                    // Make a new sub-level for debugging
                    $bt = debug_backtrace();
                    $subLevels =& $this->TransactionStackTree['sub_levels'];
                    for ( $i = 1; $i < $this->TransactionCounter; ++$i )
                    {
                        $subLevels =& $subLevels[count( $subLevels ) - 1]['sub_levels'];
                    }
                    // Next entry will be at the end
                    $subLevels[count( $subLevels )] = array( 'level' => $this->TransactionCounter,
                                                             'trace' => $bt,
                                                             'sub_levels' => array() );
                }
                ++$this->TransactionCounter;
                return false;
            }
            else
            {
                if ( is_array( $this->TransactionStackTree ) )
                {
                    // Start new stack tree for debugging
                    $bt = debug_backtrace();
                    $this->TransactionStackTree = array( 'level' => $this->TransactionCounter,
                                                         'trace' => $bt,
                                                         'sub_levels' => array() );
                }
            }
            $this->TransactionIsValid = true;

            if ( $this->isConnected() )
            {
                $oldRecordError = $this->RecordError;
                // Turn off error handling while we begin
                $this->RecordError = false;
                $this->beginQuery();
                $this->RecordError = $oldRecordError;

                // We update the transaction counter after the query, otherwise we
                // mess up the debug background highlighting.
                ++$this->TransactionCounter;
            }
        }
        return true;
    }

    /**
     * The query to start a transaction.
     *
     * This function must be reimplemented in the subclasses.
     *
     * @return bool
     */
     function beginQuery()
    {
        return false;
    }

    /**
     * Commits the current transaction. If this is not the outermost it will not commit
     * to the database immediately but instead decrease the transaction counter.
     *
     * If the current transaction had any errors in it the transaction will be rollbacked
     * instead of commited. This ensures that the database is in a valid state.
     * Also the PHP execution will be stopped.
     *
     * @return bool true if the transaction was successful, false otherwise.
     */
    function commit()
    {
        $committed = true;
        $ini = eZINI::instance();
        if ($ini->variable( "DatabaseSettings", "Transactions" ) == "enabled")
        {
            if ( $this->TransactionCounter <= 0 )
            {
                eZDebug::writeError( 'No transaction in progress, cannot commit', __METHOD__ );
                return false;
            }

            --$this->TransactionCounter;
            if ( $this->TransactionCounter == 0 )
            {
                if ( is_array( $this->TransactionStackTree ) )
                {
                    // Reset the stack debug tree since the top commit was done
                    $this->TransactionStackTree = array();
                }
                if ( $this->isConnected() )
                {
                    // Check if we have encountered any problems, if so we have to rollback
                    if ( !$this->TransactionIsValid )
                    {
                        $oldRecordError = $this->RecordError;
                        // Turn off error handling while we rollback
                        $this->RecordError = false;
                        $this->rollbackQuery();
                        $this->RecordError = $oldRecordError;
                        eZDBQueryCache::afterRollback();

                        return false;
                    }
                    else
                    {
                        $oldRecordError = $this->RecordError;
                        // Turn off error handling while we commit
                        $this->RecordError = false;
                        // false: the database refused the COMMIT, so nothing of the transaction is stored
                        $committed = $this->commitQuery() !== false;
                        $this->RecordError = $oldRecordError;
                        // What the transaction wrote is visible now: stale in the query cache.
                        eZDBQueryCache::afterCommit();
                    }
                }
            }
            else
            {
                if ( is_array( $this->TransactionStackTree ) )
                {
                    // Close the last open nested transaction
                    $bt = debug_backtrace();
                    // Store commit trace
                    $subLevels =& $this->TransactionStackTree['sub_levels'];
                    for ( $i = 1; $i < $this->TransactionCounter; ++$i )
                    {
                        $subLevels =& $subLevels[count( $subLevels ) - 1]['sub_levels'];
                    }
                    // Find last entry and add the commit trace
                    $subLevels[count( $subLevels ) - 1]['commit_trace'] = $bt;
                }
            }
        }
        return $committed;
    }

    /**
     * The query to commit the transaction.
     *
     * This function must be reimplemented in the subclasses.
     *
     * @return bool
     */
    function commitQuery()
    {
        return false;
    }

    /**
     * Cancels the transaction.
     *
     * @return bool
     */
    function rollback()
    {
        if ( is_array( $this->TransactionStackTree ) )
        {
            // All transactions were rollbacked, reset the tree.
            $this->TransactionStackTree = array();
        }
        $ini = eZINI::instance();
        if ($ini->variable( "DatabaseSettings", "Transactions" ) == "enabled")
        {
            if ( $this->TransactionCounter <= 0 )
            {
                eZDebug::writeError( 'No transaction in progress, cannot rollback', __METHOD__ );
                return false;
            }
            // Reset the transaction counter
            $this->TransactionCounter = 0;
            if ( $this->isConnected() )
            {
                $oldRecordError = $this->RecordError;
                // Turn off error handling while we rollback
                $this->RecordError = false;
                $this->rollbackQuery();
                $this->RecordError = $oldRecordError;
            }
            eZDBQueryCache::afterRollback();
        }
        return true;
    }

    /*!

    */
    /**
     * Goes through the transaction stack tree {@see eZDBInterface::$TransactionStackTree},
     * generates the text output for it and returns it.
     *
     * @return bool|string The generated string or false if it is disabled.
     */
    function generateFailedTransactionStack()
    {
        if ( !$this->TransactionStackTree )
        {
            return false;
        }
        return $this->generateFailedTransactionStackEntry( $this->TransactionStackTree, 0 );
    }

    /**
     * Recursive helper function for generating stack tree output.
     *
     * @access private
     * @param array $stack
     * @param int $indentCount
     * @return string The generated string
     */
    function generateFailedTransactionStackEntry( $stack, $indentCount )
    {
        $stackText = '';
        $indent = '';
        if ( $indentCount > 0 )
        {
            $indent = str_repeat( " ", $indentCount*4 );
        }
        $stackText .= $indent . "Level " . $stack['level'] . "\n" . $indent . "{" . $indent . "\n";
        $stackText .= $indent . "  Began at:\n";
        for ( $i = 0; $i < 2 && $i < count( $stack['trace'] ); ++$i )
        {
            $indent2 = str_repeat( "  ", $i + 1 );
            if ( $i > 0 )
            {
                $indent2 .= "->";
            }
            $stackText .= $indent . $indent2 . $this->generateTraceEntry( $stack['trace'][$i] );
            $stackText .= "\n";
        }
        foreach ( $stack['sub_levels'] as $subStack )
        {
            $stackText .= $this->generateFailedTransactionStackEntry( $subStack, $indentCount + 1 );
        }
        if ( isset( $stack['commit_trace'] ) )
        {
            $stackText .= $indent . "  And commited at:\n";
            for ( $i = 0; $i < 2 && $i < count( $stack['commit_trace'] ); ++$i )
            {
                $indent2 = str_repeat( "  ", $i + 1 );
                if ( $i > 0 )
                {
                    $indent2 .= "->";
                }
                $stackText .= $indent . $indent2 . $this->generateTraceEntry( $stack['commit_trace'][$i] );
                $stackText .= "\n";
            }
        }
        $stackText .= $indent . "}" . "\n";
        return $stackText;
    }

    /**
     * Helper function for generating output for one stack-trace entry.
     *
     * @access private
     * @param array $entry
     * @return string The generated string
     */
    function generateTraceEntry( $entry )
    {
        if ( isset( $entry['file'] ) )
        {
            $stackText = $entry['file'];
        }
        else
        {
            $stackText = "???";
        }
        $stackText .= ":";
        if ( isset( $entry['line'] ) )
        {
            $stackText .= $entry['line'];
        }
        else
        {
            $stackText .= "???";
        }
        $stackText .= " ";
        if ( isset( $entry['class'] ) )
        {
            $stackText .= $entry['class'];
        }
        else
        {
            $stackText .= "???";
        }
        $stackText .= "::";
        if ( isset( $entry['function'] ) )
        {
            $stackText .= $entry['function'];
        }
        else
        {
            $stackText .= "???";
        }
        return $stackText;
    }

    /**
     * The query to cancel the transaction.
     *
     * This function must be reimplemented in the subclasses.
     *
     * @return bool
     */
    function rollbackQuery()
    {
        return false;
    }

    /**
     * Invalidates the current transaction, see {@see commit()} for more details on this.
     *
     * @see isTransactionValid()
     * @return bool true if it was invalidated or false if there is no transaction to invalidate.
     */
    function invalidateTransaction()
    {
        if ( $this->TransactionCounter <= 0 )
            return false;
        $this->TransactionIsValid = false;
        return true;
    }

    /**
     * This is called whenever an error occurs in one of the database handlers.
     *
     * If a transaction is active it will be invalidated as well.
     *
     * @access protected
     * @throws eZDBException
     */
    function reportError()
    {
        // what this request renders from now on may lack what the statement should have read: it is not cached
        self::noteDegraded( 'a statement failed (' . $this->ErrorNumber . ')', $this->ErrorNumber );

        // If we have a running transaction we must mark as invalid
        // in which case a call to commit() will perform a rollback
        if ( $this->TransactionCounter > 0 )
        {
            $this->invalidateTransaction();

            // This is the unique ID for this incidence which will also be placed in the error logs.
            $transID = 'TRANSID-' . md5( time() . mt_rand() );

            eZDebug::writeError( 'Transaction in progress failed due to DB error, transaction was rollbacked. Transaction ID is ' . $transID . '.', 'eZDBInterface::commit ' . $transID );

            // The error is the failed statement's, not the rollback's: a driver that clears its error state at
            // every statement (Oracle) would otherwise report the rollback, and the exception below would carry
            // no error number (eZDBException::getCode() is the driver's error number).
            $errorNumber = $this->ErrorNumber;
            $errorMessage = $this->ErrorMessage;
            $this->rollback();
            if ( $errorNumber )
            {
                $this->ErrorNumber = $errorNumber;
                $this->ErrorMessage = $errorMessage;
            }

            if ( $this->errorHandling == eZDB::ERROR_HANDLING_EXCEPTIONS )
            {
                throw new eZDBException( $this->ErrorMessage, $this->ErrorNumber );
            }
            else
            {
                // Stop execution immediately while allowing other systems (session etc.) to cleanup
                eZExecution::cleanup();
                eZExecution::setCleanExit();

                // Give some feedback, and also possibly show the debug output
                eZDebug::setHandleType( eZDebug::HANDLE_NONE );

                $ini = eZINI::instance();
                $adminEmail = $ini->variable( 'MailSettings', 'AdminEmail' );
                // isWebRequest(), not isShellExecution(): a web server running in
                // the CLI SAPI answers browsers too, and they got an empty page.
                if ( eZExecution::isWebRequest() )
                {
                    // The site's error page; the transaction ID is the
                    // reference the visitor can quote, and is in the log.
                    eZExecution::renderErrorPage( 500, $transID );

                    $templateResult = null;
                    if ( function_exists( 'eZDisplayResult' ) )
                    {
                        eZDisplayResult( $templateResult );
                    }
                }
                else
                {
                    fputs( STDERR,"Fatal error: A database transaction in Exponential failed.\n" );
                    fputs( STDERR, "\n" );
                    fputs( STDERR, "The current execution was stopped to prevent further problems.\n" .
                           "You should contact the System Administrator ($adminEmail) of this site.\n" .
                           "The current transaction ID is $transID and has been logged.\n" .
                           "Please include the transaction ID and the name of the current script when contacting the system administrator.\n" );
                    fputs( STDERR, "\n" );

                    fputs( STDERR, eZDebug::printReport( false, false, true ) );
                }

                // PHP execution stops here
                exit( 1 );
            }
        }
    }

    /**
     * Returns if the current or last running transaction is valid
     *
     * @see invalidateTransaction()
     * @return bool true if the current or last running transaction was valid, false otherwise
     */
    function isTransactionValid()
    {
        return $this->TransactionIsValid;
    }

    /**
     * Returns the current transaction counter.
     *
     * 0 means no transactions, 1 or higher means 1 or more transactions are running and
     * a negative value means something is wrong.
     *
     * @return int
     */
    function transactionCounter()
    {
        return $this->TransactionCounter;
    }

    /**
     * Returns the relation count for all relation types in the mask $relationMask.
     *
     * @param int $relationMask
     * @return int
     */
    function relationCounts( $relationMask )
    {
    }

    /**
     * Returns the number of relation objects in the database for the relation type $relationType.
     *
     * @param int $relationType
     * @return int
     */
    function relationCount( $relationType = eZDBInterface::RELATION_TABLE )
    {
    }

    /**
     * Returns the existing ez publish tables in database
     *
     * @param int $server
     * @return array
     */
    function eZTableList( $server = self::SERVER_MASTER )
    {
    }

    /**
     * Returns the relation names in the database as an array for the relation type $relationType.
     *
     * @param int $relationType
     * @return array
     */
    function relationList( $relationType = eZDBInterface::RELATION_TABLE )
    {
    }

    /**
     * Tries to remove the relation type $relationType named $relationName
     *
     * @param string $relationName
     * @param int $relationType
     * @return bool true if successful
     */
    function removeRelation( $relationName, $relationType )
    {
        return false;
    }

    /**
     * Returns the name of the relation type which is usable in SQL or false if unknown type.
     *
     * This function can be used by some database handlers which can operate on relation types using SQL.
     *
     * @access protected
     * @param int $relationType
     * @return bool
     */
    function relationName( $relationType )
    {
        $names = array( eZDBInterface::RELATION_TABLE => 'TABLE',
                        eZDBInterface::RELATION_SEQUENCE => 'SEQUENCE',
                        eZDBInterface::RELATION_TRIGGER => 'TRIGGER',
                        eZDBInterface::RELATION_VIEW => 'VIEW',
                        eZDBInterface::RELATION_INDEX => 'INDEX' );
        if ( !isset( $names[$relationType] ) )
            return false;
        return $names[$relationType];
    }

    /**
     * Return A regexp (PCRE) that can be used to filter out certain relation elements.
     * If no special regexp is provided it will return false.
     *
     * An example, will only match tables that start with 'ez'.
     * <code>
     * return "#^ez#";
     * </code>
     *
     * This function is currently used by the eZDBTool class to remove relation elements of a specific kind
     * (Most likely eZ Publish related elements).
     *
     * @param int $relationType The type which needs to be filtered, this allows one regexp per type.
     * @return bool
     */
    function relationMatchRegexp( $relationType )
    {
        return false;
    }

    /**
     * Casts elements of $pieces to type $type and returns them as string separated by $glue.
     *
     * Use {@see generateSQLINStatement()} if you intend to use this for IN statments!
     * Example:
     * <code>
     * $this->implodeWithTypeCast( ',', $myArray, 'int' );
     * </code>
     *
     * @param string $glue The separator.
     * @param array $pieces The array containing the elements.
     * @param string $type The type to cast to.
     * @return string
     */
    function implodeWithTypeCast( $glue, &$pieces, $type )
    {
        if ( !is_array( $pieces ) )
            return '';

        // joined, not trimmed: rtrim() takes a character list and also cut the last value's own trailing characters
        $castPieces = array();
        foreach( $pieces as $piece )
        {
            settype( $piece, $type );
            $castPieces[] = $piece;
        }
        return implode( $glue, $castPieces );
    }

    /**
     * Returns the last serial ID generated with an auto increment field.
     *
     * @param string|bool $table
     * @param string|bool $column
     * @return int|bool The most recent value for the sequence
     */
    function lastSerialID( $table = false, $column = false )
    {
    }

    /**
     * The statement with every value (strings, numbers, hex and bit strings,
     * dollar-quoted strings, comments) replaced by "?", so that a log line
     * names the shape of a query but not what it carried. Backtick
     * identifiers are kept. Text that cannot be masked reliably (the regular
     * expression engine gave up) is not returned at all.
     *
     * @param string $sql
     * @param bool $backslashEscapes whether a backslash escapes the next
     *        character inside a quoted string (MySQL default, PostgreSQL
     *        escape strings); false when the server reads it literally
     * @return string
     */
    public static function statementWithoutValues( $sql, $backslashEscapes = true )
    {
        $single = $backslashEscapes ? '\'(?:[^\'\\\\]++|\\\\.|\'\')*+(?:\'|\\\\?\z)' : '\'(?:[^\']++|\'\')*+(?:\'|\z)';
        $double = $backslashEscapes ? '"(?:[^"\\\\]++|\\\\.|"")*+(?:"|\\\\?\z)' : '"(?:[^"]++|"")*+(?:"|\z)';
        $pattern = '/(?<id>`(?:[^`]++|``)*+(?:`|\z))'
            . '|(?<!\w)[Ee]\'(?:[^\'\\\\]++|\\\\.|\'\')*+(?:\'|\\\\?\z)'
            . '|(?<!\w)[XxBb]\'(?:[^\']++|\'\')*+(?:\'|\z)'
            . '|\$(?<tag>(?:[A-Za-z_]\w*)?)\$(?:(?!\$\k<tag>\$).)*+(?:\$\k<tag>\$|\z)'
            . '|' . $single
            . '|' . $double
            . '|(?<![\w$.])(?:0[xX][0-9a-fA-F]++|0[bB][01]++|(?:\d++(?:\.\d*+)?|\.\d++)(?:[eE][+-]?\d++)?)(?!\w)'
            . '|\/\*(?:[^*]++|\*(?!\/))*+(?:\*\/|\z)'
            . '|--[^\n]*+|#[^\n]*+/s';
        $masked = preg_replace_callback(
            $pattern,
            function ( $match )
            {
                return isset( $match['id'] ) && $match['id'] !== '' ? $match[0] : '?';
            },
            (string)$sql
        );
        return $masked === null ? '[statement not logged]' : $masked;
    }

    /**
     * The database's error message with the values it repeats (the duplicate
     * entry, the offending literal, the statement excerpt, the failing row)
     * replaced by "?". Names of keys, columns and tables stay.
     *
     * @param string $reason
     * @return string
     */
    public static function reasonWithoutValues( $reason )
    {
        $failed = '[reason not logged]';
        $reason = preg_replace( '/^(LINE \d++:)[^\n]*+(?:\n\h*+\^\h*+)?/m', '$1 ?', (string)$reason );
        if ( $reason === null )
            return $failed;
        $reason = preg_replace( '/Key \(([^)\n]*+)\)=\((?:(?:(?!\n[A-Z][A-Z ]*:).)*\)|.*)/s', 'Key ($1)=(?)', $reason );
        if ( $reason === null )
            return $failed;
        $reason = preg_replace( '/Failing row contains \((?:(?:(?!\n[A-Z][A-Z ]*:).)*\)|.*)/s', 'Failing row contains (?)', $reason );
        if ( $reason === null )
            return $failed;
        $reason = preg_replace( '/(?<![\w\'"])0x[0-9a-fA-F]{2}(?: 0x[0-9a-fA-F]{2})*+/', '?', $reason );
        if ( $reason === null )
            return $failed;

        $names = 'key|column|table|relation|constraint|index|database|schema|field|function|type|sequence|view|trigger|role|user|encoding';
        $parts = preg_split( '/(\b(?:' . $names . ')\s++(?:\'[^\']*+\'|"[^"]*+"))/i', $reason, -1, PREG_SPLIT_DELIM_CAPTURE );
        if ( $parts === false )
            return $failed;
        foreach ( $parts as $index => $part )
        {
            if ( $index % 2 === 1 )
                continue;
            $part = preg_replace( '/(?<!\w)[\'"](?:.*[\'"](?!\w)|.*)/s', '?', $part );
            if ( $part === null )
                return $failed;
            $parts[$index] = $part;
        }
        return implode( '', $parts );
    }

    /**
     * Whether this connection reads a backslash inside a string as an escape,
     * judged by what escapeString() does to one. A connection that cannot
     * answer (it may be the reason the query failed) counts as yes, the
     * default of MySQL.
     *
     * @return bool
     */
    public function readsBackslashEscapes()
    {
        try
        {
            return $this->escapeString( '\\' ) !== '\\';
        }
        catch ( Throwable $e )
        {
            return true;
        }
    }

    /**
     * The text a driver logs for a query that failed: the database's reason
     * first, then the statement on one line (a CREATE TABLE took a dozen lines
     * of error.log), shortened past $max characters. Values of the statement
     * and of the reason are not logged.
     *
     * @param string $reason
     * @param string $sql
     * @param int $max
     * @param bool $backslashEscapes see statementWithoutValues()
     * @return string
     */
    static function failedQueryMessage( $reason, $sql, $max = 2000, $backslashEscapes = true )
    {
        $sql = trim( preg_replace( '/\s+/', ' ', self::statementWithoutValues( $sql, $backslashEscapes ) ) );
        $length = strlen( $sql );
        if ( $length > $max )
            $sql = substr( $sql, 0, $max ) . " ... ($length characters in all)";
        $reason = trim( self::reasonWithoutValues( trim( (string)$reason ) ) );
        return 'Query failed: ' . ( $reason !== '' ? $reason : 'no reason given by the database' ) . "\nQuery: " . $sql;
    }

    /**
     * Notes that the database failed the current request (a statement, a connection, a reconnect): what the request
     * renders from now on is not stored in the caches (expDegradedRender, expCacheStoreGuard). Drivers call it from
     * their error paths; reportError() calls it for every failed statement of the drivers that use it.
     *
     * @param string $reason a short text for the log, without the values of a statement
     * @param int|string|null $code the driver's error number; one of [DegradedRenderSettings] IgnoreErrorCodes[]
     *                              (a duplicate key the code expects and handles) does not count
     * @since 6.0.15
     */
    public static function noteDegraded( $reason, $code = null )
    {
        if ( class_exists( 'expDegradedRender' ) )
            expDegradedRender::mark( $reason, $code );
    }

    /**
     * Will escape a string so it's ready to be inserted in the database.
     *
     * @param string $str
     * @return string mixed
     */
    function escapeString( $str )
    {
        return $str;
    }

    /**
     * Will close the database connection.
     *
     * @return void
     */
    function close()
    {
    }

    /**
     * Returns true if we're connected to the database backend.
     *
     * @access protected
     * @return bool
     */
    function isConnected()
    {
        return $this->IsConnected;
    }

    /**
     * Create a new database
     *
     * @param string $dbName
     * @return void
     */
    function createDatabase( $dbName )
    {
    }

    /**
     * Removes a database
     *
     * @param string $dbName
     * @return void
     */
    function removeDatabase( $dbName )
    {
    }

    /**
     * Create a new temporary table
     *
     * @param string $createTableQuery
     * @param int $server
     */
    function createTempTable( $createTableQuery = '', $server = self::SERVER_SLAVE )
    {
        $this->query( $createTableQuery, $server );
    }

    /**
     * Drop temporary table
     *
     * @param string $dropTableQuery
     * @param int $server
     * @return void
     */
    function dropTempTable( $dropTableQuery = '', $server = self::SERVER_SLAVE )
    {
        $this->query( $dropTableQuery, $server );
    }

    /**
     * Drop temporary table list
     *
     * @param array $tableList
     * @param int $server
     */
    function dropTempTableList( $tableList, $server = self::SERVER_SLAVE )
    {
        foreach( $tableList as $tableName )
            $this->dropTempTable( "DROP TABLE $tableName", $server );
    }

    /**
     * Sets the error message and error message number
     *
     * @return void
     */
    function setError()
    {
    }

    /**
     * Returns the error message
     *
     * @return string
     */
    function errorMessage()
    {
        return $this->ErrorMessage;
    }

    /**
     * Returns the error number of the last failed statement, as the driver reports it: MySQL's error number
     * (1062 duplicate entry, 1146 table missing), SQLite's result code (19 constraint, 1 for most others),
     * Oracle's ORA number (1 unique constraint, 942 table missing), PostgreSQL's SQLSTATE, a string of five
     * characters ('23505' unique violation, '42P01' table missing), MongoDB's server error code (11000 duplicate
     * key). It is also the code of the eZDBException thrown for the statement (getCode()).
     *
     * @return int|string
     */
    function errorNumber()
    {
        return $this->ErrorNumber;
    }

    /**
     * Returns an array of available databases in the database, null of none available,
     * false if listing databases not supported by database
     *
     * @return array|null|bool
     */
    function availableDatabases()
    {
        return false;
    }

    /*!



    */
    /**
     * Generate unique table name basing on the given pattern.
     *
     * If the pattern contains a (%) character then the character
     * is replaced with a part providing uniqueness (e.g. random number).
     *
     * @param string $pattern
     * @param bool $randomizeIndex
     * @param int $server
     * @return string
     */
    function generateUniqueTempTableName( $pattern, $randomizeIndex = false, $server = self::SERVER_SLAVE )
    {
        $tableList = array_keys( $this->eZTableList( $server ) );
        if ( $randomizeIndex === false )
        {
            $randomizeIndex = mt_rand( 10, 1000 );
        }
        do
        {
            $uniqueTempTableName = str_replace( '%', $randomizeIndex, $pattern );
            $randomizeIndex++;
        } while ( in_array( $uniqueTempTableName, $tableList ) );

        return $uniqueTempTableName;
    }

    /**
     * Get database version number
     *
     * @return string|bool Version number, false if not supported
     */
    function version()
    {
        return false;
    }

    /**
     * This function can be used to create a SQL IN statement to be used in a WHERE clause:
     *
     * WHERE columnName IN ( element1, element2, ... )
     * By default, the elements that can be submitted as an anonymous array (or an integer value
     * in case of a single element) will just be imploded. Drivers for databases with a limitation
     * of the elements within an IN statement have to reimplement this function. It is also possible
     * to negate the "IN" to a "NOT IN" by using the last parameter of this function.
     *
     * Usage:
     *
     * $db =& eZDB::instance();
     * $db->generateSQLINStatement( array( 2, 5, 43, ) );
     *
     * @param int|array $elements
     *        Elements that should (not) be matched by the IN statment as an
     *        integer or anonymous array
     * @param string $columnName
     *        Column name of the database table the IN statement should be
     *        created for
     * @param bool $not
     *        Will generate a "NOT IN" ( if set to true ) statement instead
     *        of an "IN" ( if set to false , default )
     * @param $unique
     *        Wether or not to make the array unique. Not implemented in this
     *        class, but can be used by extending classes (oracle does use it)
     * @param $type The type to cast the array elements to
     *
     * @return string A string with the correct IN statement like for example
     *         "columnName IN ( element1, element2 )"
     */
    function generateSQLINStatement( $elements, $columnName = '', $not = false, $unique = true, $type = false )
    {
        $result    = '';
        $statement = $columnName . ' IN';
        if ( $not === true )
        {
            $statement = $columnName . ' NOT IN';
        }

        if ( !is_array( $elements ) )
        {
            $elements = array( $elements );
        }

        $impString = $type ? $this->implodeWithTypeCast( ', ', $elements, $type ) : implode( ', ', $elements );
        $result = $statement . ' ( ' . $impString . ' )';

        return $result;
    }

    /**
     * The SQL dialect of the portable helpers below (expDBSQLHelpers): mysql here; a driver that speaks another one
     * answers for it (postgresql, sqlite, oracle, sqlserver, generic).
     *
     * @return string
     * @since 6.0.15
     */
    public function sqlHelperDialect()
    {
        return 'mysql';
    }

    /**
     * A PHP value as an SQL literal of this database (NULL, 1/0, digits, a float without exponent, escaped text).
     *
     * @param mixed $value
     * @return string
     * @since 6.0.15
     */
    public function sqlLiteral( $value )
    {
        return expDBSQLHelpers::literal( array( $this, 'escapeString' ), $value );
    }

    /**
     * A table or column name in this database's quotes (a dotted name part by part).
     *
     * @param string $name
     * @return string
     * @since 6.0.15
     */
    public function sqlQuoteIdentifier( $name )
    {
        return expDBSQLHelpers::quoteIdentifier( $this->sqlHelperDialect(), $name );
    }

    /**
     * A SELECT with LIMIT and OFFSET in this database's words; null when $limit is 0 (no rows: send nothing).
     *
     * @param string $sql
     * @param int|false|null $limit false or null: no limit
     * @param int $offset
     * @return string|null
     * @since 6.0.15
     */
    public function sqlLimit( $sql, $limit, $offset = 0 )
    {
        return expDBSQLHelpers::limit( $this->sqlHelperDialect(), $sql, $limit, $offset );
    }

    /**
     * A SELECT that locks the rows it reads until the end of the transaction (MySQL's SELECT ... FOR UPDATE).
     *
     * @param string $sql a SELECT without FOR UPDATE
     * @return string
     * @since 6.0.15
     */
    public function sqlForUpdate( $sql )
    {
        return expDBSQLHelpers::forUpdate( $this->sqlHelperDialect(), $sql );
    }

    /**
     * A SELECT ordered by $orderBy that locks the rows it reads until the end of the transaction. On a database whose
     * locking read cannot carry an ORDER BY (sqlForUpdateTakesOrderBy() false: Informix, Adaptive Server) the
     * statement has no ORDER BY, and the caller sorts the rows.
     *
     * @param string $sql a SELECT without ORDER BY and without FOR UPDATE
     * @param string $orderBy the ORDER BY list, without the words ORDER BY
     * @return string
     * @since 6.0.15
     */
    public function sqlForUpdateOrdered( $sql, $orderBy )
    {
        $sql = rtrim( (string)$sql, " \t\r\n;" );
        if ( $this->sqlForUpdateTakesOrderBy() )
            $sql .= ' ORDER BY ' . $orderBy;
        return $this->sqlForUpdate( $sql );
    }

    /**
     * Whether sqlForUpdateOrdered() keeps the ORDER BY, so the rows come sorted from the database.
     *
     * @return bool
     * @since 6.0.15
     */
    public function sqlForUpdateTakesOrderBy()
    {
        return expDBSQLHelpers::forUpdateTakesOrderBy( $this->sqlHelperDialect() );
    }

    /**
     * An insert-or-update of one row, atomic in the database, as one statement of this database's words.
     *
     * @param string $table
     * @param array $row column => PHP value
     * @param string[] $keyColumns the primary key or unique columns that find the row
     * @param string[]|null $updateColumns the columns to update when the row exists; null: all but the keys;
     *                                     array(): insert only, leave an existing row as it is
     * @return string
     * @throws InvalidArgumentException without columns or keys
     * @since 6.0.15
     */
    public function sqlUpsert( $table, array $row, array $keyColumns, $updateColumns = null )
    {
        return expDBSQLHelpers::upsert( $this->sqlHelperDialect(), array( $this, 'sqlLiteral' ), $table, $row, $keyColumns, $updateColumns );
    }

    /**
     * The values of a group joined into one text (MySQL's GROUP_CONCAT).
     *
     * @param string $expression
     * @param string $separator
     * @param string|null $orderBy e.g. "name ASC"
     * @return string
     * @since 6.0.15
     */
    public function sqlGroupConcat( $expression, $separator = ',', $orderBy = null )
    {
        return expDBSQLHelpers::groupConcat( $this->sqlHelperDialect(), array( $this, 'sqlLiteral' ), $expression, $separator, $orderBy );
    }

    /**
     * Seconds since 1970 (UTC) of now, or of a date/time expression (MySQL's UNIX_TIMESTAMP()).
     *
     * @param string|null $expression
     * @return string
     * @since 6.0.15
     */
    public function sqlUnixTimestamp( $expression = null )
    {
        return expDBSQLHelpers::unixTimestamp( $this->sqlHelperDialect(), $expression );
    }

    /**
     * A date/time (UTC) of seconds since 1970 (MySQL's FROM_UNIXTIME()).
     *
     * @param string $expression
     * @return string
     * @since 6.0.15
     */
    public function sqlFromUnixTimestamp( $expression )
    {
        return expDBSQLHelpers::fromUnixTimestamp( $this->sqlHelperDialect(), $expression );
    }

    /**
     * Whether an error is the refusal of a unique index or primary key, as this driver tells it: true or false when
     * the driver knows its errors, null (here) when it leaves the answer to the caller, which then reads the error by
     * the database's name (expUserLoginIntegrity::isDuplicateKeyError()).
     *
     * @param int|string $code the error number (errorNumber(), or an eZDBException's code)
     * @param string $message the error message
     * @return bool|null
     * @since 6.0.15
     */
    public function isUniqueViolation( $code, $message )
    {
        return null;
    }

    /**
     * Whether the current schema has a table of this name, as this driver asks its catalogue: true or false when the
     * driver answers it, null (here) when it leaves the question to the caller (expMailPreferencesService::tableExists()).
     *
     * @param string $table
     * @return bool|null
     * @since 6.0.15
     */
    public function tableExistsInSchema( $table )
    {
        return null;
    }

    /**
     * Whether the database runs PostgreSQL's UPDATE <table> SET ... FROM ( <subquery> ) <alias> WHERE ..., an update
     * that joins another relation; false here. PostgreSQL's driver is asked by its name; a driver of another
     * database that takes the same statement says true.
     *
     * @return bool
     * @since 6.0.15
     */
    public function supportsUpdateFrom()
    {
        return false;
    }

    /**
     * Returns true if the database handler support the insertion of default values, false if not
     *
     * @return bool
     */
    function supportsDefaultValuesInsertion()
    {
        return true;
    }

    /**
     * Sets the eZDB error handling mode
     * @param int $errorHandling
     *        Possible values are:pm
     *        - eZDB::ERROR_HANDLING_STANDARD: backward compatible error handling, using reportError
     *        - eZDB::ERROR_HANDLING_EXCEPTION: using exceptions
     * @since 4.5
     */
    public function setErrorHandling( $errorHandling )
    {
        if ( $errorHandling != eZDB::ERROR_HANDLING_EXCEPTIONS &&
             $errorHandling != eZDB::ERROR_HANDLING_STANDARD )
            throw new RuntimeException( "Unknown eZDB error handling mode $errorHandling" );

        $this->errorHandling = $errorHandling;
    }

    /**
     * Truncates a $string to a $maxLength
     *
     * This method is meant to be overridden if needed by different DB implementation:
     * for example oracle handles bytes and not char
     *
     * @param $string
     * @param $maxLength
     * @param $fieldName
     * @param $truncationSuffix string to be added at the end, room will be left so it can be added later.
     *
     * @return string
     */
    public function truncateString( $string, $maxLength, $fieldName, $truncationSuffix = '' )
    {
        if ( mb_strlen( $string, "utf-8" ) <= $maxLength )
        {
            return $string;
        }

        eZDebug::writeDebug( $string, "truncation of $fieldName to max_length=". $maxLength );

        return mb_substr(  $string , 0, $maxLength - mb_strlen( $truncationSuffix, "utf-8" ), "utf-8" );
    }

    /**
     * Returns the size of the $string
     *
     * This method is meant to be overridden if needed by different DB implementation:
     * for example oracle handles bytes and not char
     *
     * @param $string
     *
     * @return int
     */
    public function countStringSize( $string )
    {
        if ( !is_string( $string ) )
            return 0;
        else
            return mb_strlen( $string, "utf-8" );
    }

    /**
     * Contains the current server
     *
     * @access protected
     * @var string
     */
    public $Server;

    /**
     * Contains the current port
     *
     * @access protected
     * @var int
     */
    public $Port;

    /**
     * The socket path, used by MySQL
     *
     * @access protected
     * @var string
     */
    public $SocketPath;

    /**
     * The current database name
     *
     * @access protected
     * @var string
     */
    public $DB;

    /**
     * The current connection, false if not connection has been made
     *
     * @access protected
     * @var resource|bool
     */
    public $DBConnection;

    /**
     * Contains the write database connection if used
     *
     * @access protected
     * @var resource|bool
     */
    public $DBWriteConnection;

    /**
     * Stores the database connection user
     *
     * @access protected
     * @var string
     */
    public $User;

    /**
     * Stores the database connection password
     *
     * @access protected
     * @var string
     */
    public $Password;

    /**
     * The charset used for the current database
     *
     * @access protected
     * @var string
     */
    public $Charset;

    /**
     * The number of times to retry a connection if it fails
     *
     * @access protected
     * @var int
     */
    public $ConnectRetries;

    /**
     * Instance of a textcodec which handles text conversion, may not be set if no builtin encoding is used
     *
     * @access protected
     * @var eZTextCodec|null|bool
     */
    public $OutputTextCodec;

    /**
     * Instance of a textcodec which handles text conversion, may not be set if no builtin encoding is used
     *
     * @access protected
     * @var eZTextCodec|null|bool
     */
    public $InputTextCodec;

    /**
     * True if a builtin encoder is to be used, this means that all input/output text is converted
     *
     * @access protected
     * @var bool
     */
    public $UseBuiltinEncoding;

    /**
     * Setting if SQL queries should be sent to debug output
     *
     * @access protected
     * @var bool
     */
    public $OutputSQL;

    /**
     * Contains true if we're connected to the database backend
     *
     * @access protected
     * @var bool
     */
    public $IsConnected = false;

    /**
     * Contains number of queries sended to DB
     *
     * @access protected
     * @var int
     */
    public $NumQueries = 0;

    /**
     * The start time of the timer
     *
     * @access protected
     * @var bool|float
     */
    public $StartTime;

    /**
     * The end time of the timer
     *
     * @access protected
     * @var bool|float
     */
    public $EndTime;

    /**
     * The total number of milliseconds the timer took
     *
     * @access protected
     * @var bool|float
     */
    public $TimeTaken;

    /**
     * The database error message of the last executed function
     *
     * @access protected
     * @var string
     */
    public $ErrorMessage;

    /**
     * The database error message number of the last executed function
     *
     * @access protected
     * @var int
     */
    public $ErrorNumber = 0;

    /**
     * If true then ErrorMessage and ErrorNumber get filled
     *
     * @access protected
     * @var bool
     */
    public $RecordError = true;

    /**
     * If true then the database connection should be persistent
     *
     * @access protected
     * @var bool
     */
    public $UsePersistentConnection = false;

    /**
     * Whether this process forks its workers after this connection was used: Velocity's warm-up. A persistent
     * connection stays open in the process when it is closed, and every worker would get that same one.
     *
     * @return bool
     */
    public static function isBeforeFork()
    {
        return !empty( $GLOBALS['expVelocityWarmup'] );
    }

    /**
     * True if slave servers are enabled
     *
     * @access protected
     * @var bool
     */
    public $UseSlaveServer;

    /**
     * The slave database name
     *
     * @access protected
     * @var string
     */
    public $SlaveDB;

    /**
     * The slave server name
     *
     * @access protected
     * @var string
     */
    public $SlaveServer;

    /**
     * The slave server port
     *
     * @access protected
     * @var int
     */
    public $SlavePort;

    /**
     * The slave database user
     *
     * @access protected
     * @var string
     */
    public $SlaveUser;

    /**
     * The slave database user password
     *
     * @access protected
     * @var string
     */
    public $SlavePassword;

    /**
     * The read replica's connection (UseSlaveServer, SlaveServerArray ...), opened on first use; false while none.
     *
     * @var mixed
     * @since 6.0.15
     */
    public $ReplicaConnection = false;

    /**
     * This request's decision about the replica: null (not made yet), 'on' or 'off'.
     *
     * @var string|null
     * @since 6.0.15
     */
    public $ReplicaState = null;

    /**
     * Whether this request has run a statement that writes (or locks, or opens a transaction): from then on it reads
     * from the primary only.
     *
     * @var bool
     * @since 6.0.15
     */
    public $ReplicaPinned = false;

    /**
     * The read replica settings read so far (replicaSetting()), by name.
     *
     * @var array
     * @since 6.0.15
     */
    public $ReplicaSettings = array();

    /**
     * Whether this request has recorded in its session that it wrote (SignedInReadsReplica).
     *
     * @var bool
     * @since 6.0.15
     */
    public $ReplicaSessionMarked = false;

    /**
     * The tables every page view of a signed-in visitor may write that do not change what a page shows; a write to
     * them does not keep the session on the primary (isSessionVisibleWrite()).
     *
     * @var string[]
     * @since 6.0.15
     */
    public static $ReplicaBookkeepingTables = array( 'ezsession', 'ezuservisit', 'eznotificationevent', 'expaudit_event' );

    /**
     * The transaction counter, 0 means no transaction
     *
     * @access protected
     * @var int
     */
    public $TransactionCounter;

    /**
     * Flag which tells if a transaction is considered valid or not. A transaction will be made invalid if SQL errors occur
     *
     * @access protected
     * @var bool
     */
    public $TransactionIsValid;

    /**
     * Holds the transactions
     *
     * @access protected
     * @var array|bool
     */
    public $TransactionStackTree;

    /**
     * Error handling mechanism
     *
     * @var int One of the eZDB::ERROR_HANDLING_* constants
     */
    protected $errorHandling = eZDB::ERROR_HANDLING_STANDARD;

    public $IsInternalCharset;
    public $SlowSQLTimeout;
    public $QueryAnalysisOutput;
    public $AttributeVariableMap;
}

?>
