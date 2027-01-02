<?php
/**
        if ( is_object( $document ) && method_exists( $document, 'getArrayCopy' ) )
            $document = $document->getArrayCopy();
 * File containing the expMongoDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3d18f47551), Copyright (C) Mugo Web, GPL v2
 * @version //autogentag//
 * @package sevenx_mongodb
 */

// NOTE: This is the ACTIVE file loaded by var/autoload/ezp_override.php
// Do NOT edit sevenx_mongodb/classes/expmongodb.php (root copy - never loaded)

 use Exception as Exception;
 use MongoDB\Client;

/**
 * The MongoDB database adapter: turns the kernel's SQL-shaped calls into MongoDB operations.
 *
 * Security notes for code that runs on it:
 * - Values from a WHERE clause become scalar comparisons (equality, integers, quoted regular expressions), never
 *   query operators, so a value cannot add an operator to a query. escapeString() therefore returns the value as
 *   it is: nothing is ever built into a query string.
 * - SQL the adapter cannot translate returns an empty result and logs a warning. An empty result is not an answer:
 *   code that decides access must treat it as "no", never as "nothing restricts this". Review the warnings
 *   (doc/eng-us/help/database-administrators/mongodb-limits-and-operations.md) before a site goes into production.
 */
class expMongoDB extends eZDBInterface
{
    /**
     * The range of an integer field: MongoDB stores a PHP integer as a signed 64-bit number (int64), so the
     * range of a PHP integer here (eZDBInterface::clampInteger()).
     *
     * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3774a54ead), Copyright (C) Mugo Web, GPL v2
     *
     * @var int
     */
    const MAX_INT = PHP_INT_MAX;

    /** @var int see MAX_INT */
    const MIN_INT = PHP_INT_MIN;

    var $databaseName = "";

    /** @var string Last error message (cleared on each successful operation) */
    public $ErrorMessage = '';

    /** @var int Last error number (0 = no error) */
    public $ErrorNumber = 0;

    /** @var bool Whether to record errors into ErrorMessage/ErrorNumber */
    public $RecordError = true;

    /** @var bool Persistent connections flag (no-op for MongoDB) */
    public $UsePersistentConnection = false;

    /**
     * Write a statement to a trace file before it runs.
     *
     * A statement that never returns cannot be found in a log written after
     * the fact, and MongoDB's own profiler needs rights this user does not
     * have. Set EXP_MONGO_TRACE to a path to turn this on; it is off and free
     * otherwise.
     */
    function traceStatement( $what )
    {
        self::profileStatement( $what );

        static $path = null;
        if ( $path === null )
            $path = (string) getenv( 'EXP_MONGO_TRACE' );
        if ( $path === '' )
            return;

        file_put_contents( $path,
            date( 'H:i:s' ) . ' ' . preg_replace( '/\s+/', ' ', substr( $what, 0, 400 ) ) . "\n",
            FILE_APPEND );
    }

    /** Per-request statement tally, written at shutdown. See profileStatement(). */
    static $ProfileCounts = array();
    static $ProfileTotal = 0;
    static $ProfileStarted = 0.0;
    /** Whether profiling is on for this request; null until the first statement checks. */
    static $ProfileOn = null;

    /**
     * Count statements for the current request.
     *
     * An env var cannot reach php-fpm, and a page that issues thousands of
     * small queries looks exactly like a page that issues ten slow ones from
     * the outside. Creating var/tmp/mongo_profile.on turns this on for web
     * requests as well as CLI; deleting it turns it off. Off, this is one
     * file_exists() per request.
     */
    static function profileStatement( $what )
    {
        // A static property, not a function static: a persistent worker resets it per
        // request, so the flag file is re-checked and writeProfile() re-registered each request
        $on =& self::$ProfileOn;
        if ( $on === null )
        {
            // Absolute: php-fpm does not run from the project root, so a
            // relative path silently never matches.
            $on = file_exists( self::profilePath( 'mongo_profile.on' ) );
            if ( $on )
            {
                self::$ProfileStarted = microtime( true );
                register_shutdown_function( array( 'expMongoDB', 'writeProfile' ) );
            }
        }
        if ( !$on )
            return;

        // Group by verb and table, so the tally names the caller's shape
        // rather than listing every value it was called with.
        $key = 'other';
        if ( preg_match( '/^(\w+)[ :]+\s*(SELECT|INSERT|UPDATE|DELETE)?\s*(?:INTO|FROM)?\s*([\w.]+)?/i',
            $what, $m ) )
        {
            $key = strtolower( $m[1] ) . ' ' . strtolower( $m[2] ?? '' ) . ' ' . strtolower( $m[3] ?? '' );
        }
        $key = trim( preg_replace( '/\s+/', ' ', $key ) );

        if ( !isset( self::$ProfileCounts[$key] ) )
            self::$ProfileCounts[$key] = 0;
        self::$ProfileCounts[$key]++;
        self::$ProfileTotal++;
    }

    /** An absolute path under the installation's var/tmp. */
    static function profilePath( $name )
    {
        return ( defined( 'EXP_ROOT_DIR' ) && strncmp( __DIR__, 'phar://', 7 ) === 0 ? EXP_ROOT_DIR : dirname( __DIR__, 3 ) ) . '/var/tmp/' . $name;
    }

    static function writeProfile()
    {
        if ( !self::$ProfileTotal )
            return;

        arsort( self::$ProfileCounts );
        $top = array();
        foreach ( array_slice( self::$ProfileCounts, 0, 8, true ) as $key => $count )
            $top[] = $count . 'x ' . $key;

        file_put_contents( self::profilePath( 'mongo_profile.log' ),
            sprintf( "%s  %-52s %5d statements in %6.0f ms  |  %s\n",
                date( 'H:i:s' ),
                substr( (string) ( $_SERVER['REQUEST_URI'] ?? 'cli' ), 0, 52 ),
                self::$ProfileTotal,
                ( microtime( true ) - self::$ProfileStarted ) * 1000,
                implode( ', ', $top ) ),
            FILE_APPEND );
    }

    function logError( $message )
    {
        eZDebug::writeError( $message, 'expMongoDB' );
    }

    /**
     * A statement this driver cannot carry out: nothing was read or written. It goes to the log, and errorMessage() says so to
     * a caller that asks; errorNumber() stays 0, as the server never saw the statement.
     *
     * @param string $message
     * @return bool false, the result of the statement
     */
    private function refused( $message )
    {
        $this->logError( $message );
        if ( $this->RecordError && (string)$this->ErrorMessage === '' ) // the first one names the cause
            $this->ErrorMessage = $message;
        return false;
    }

    public function __construct( $parameters = array() )
    {
        parent::__construct( $parameters );
        try {
            // Test connection by pinging the server
            $this->getClient()->selectDatabase( $this->DB )->command(['ping' => 1]);
            $this->IsConnected = true;
        } catch ( Exception $e ) {
            $this->logError('expMongoDB::__construct connection failed: ' . $e->getMessage());
            $this->IsConnected = false;
        }
    }

    /** Auto_increment column per collection, worked out once and kept. */
    public $AutoIncrementFields = array();

    /** The last generated value, keyed "table.column", for lastSerialID(). */
    public $LastSerialIDs = array();

    function databaseName()
    {
        return 'mongo';
    }

    /**
     * The clients of this process, keyed by connection URI (see getClient()).
     *
     * @var MongoDB\Client[]
     */
    private static $Clients = array();

    /** The process the clients in $Clients were made in. */
    private static $ClientsPid = null;

    public function getClient()
    {
        // One client per connection URI, kept for the life of the process so a persistent
        // worker reuses its connections; keyed, so a later instance for another server,
        // user or database (another siteaccess) does not get the first instance's client.
        // Bounded by the number of configured databases.
        //
        // Only for the life of THIS process: a process forked after connecting (a Velocity
        // worker of a parent that rendered pages during its warm-up) must not go on using
        // the parent's client and its sockets, so the clients are dropped and made again
        // the first time a new process id asks for one.
        $pid = getmypid();
        if ( self::$ClientsPid !== $pid )
        {
            self::$Clients = array();
            self::$ClientsPid = $pid;
        }
        $uri = $this->clientUri();
        if ( !isset( self::$Clients[$uri] ) )
        {
            $refused = expTestRunDatabase::uriReason( 'mongodb', $uri, $this->DB );
            if ( $refused !== null )
                throw new eZDBNoConnectionException( 'mongodb', $refused, 0 );
            self::requireClientLibrary();
            self::$Clients[$uri] = new MongoDB\Client($uri);
        }
        return self::$Clients[$uri];
    }

    /** The profile of the driver (expMongoWireProfile): MongoDB here, FerretDB, DocumentDB or Cosmos DB in a subclass */
    const PROFILE = 'mongodb';

    /** @var array|null see wireProfile() */
    protected $WireProfile = null;

    /** @var array the server version per connection URI (buildInfo), for serverSupportsBitwise() */
    private static $ServerVersions = array();

    /**
     * The profile of the database this driver talks to: site.ini [MongoWireSettings] Profile when it names one,
     * else the driver's own (PROFILE).
     *
     * @return array see expMongoWireProfile::all()
     */
    public function wireProfile()
    {
        if ( $this->WireProfile === null )
        {
            $configured = '';
            if ( class_exists( 'eZINI' ) )
            {
                $ini = eZINI::instance();
                if ( $ini->hasVariable( 'MongoWireSettings', 'Profile' ) )
                    $configured = (string)$ini->variable( 'MongoWireSettings', 'Profile' );
            }
            $this->WireProfile = $configured !== '' ? expMongoWireProfile::get( $configured )
                                                    : expMongoWireProfile::get( static::PROFILE );
        }
        return $this->WireProfile;
    }

    /**
     * site.ini [MongoWireSettings]: TLS, TLSCAFile, ReplicaSet, AuthSource, ReadPreference, RetryWrites, URIOptions.
     *
     * @return array
     */
    public static function wireSettings()
    {
        $settings = array();
        if ( !class_exists( 'eZINI' ) )
            return $settings;
        $ini = eZINI::instance();
        foreach ( array( 'TLS', 'TLSCAFile', 'ReplicaSet', 'AuthSource', 'ReadPreference', 'RetryWrites', 'Transactions', 'URIOptions' ) as $key )
            if ( $ini->hasVariable( 'MongoWireSettings', $key ) )
                $settings[$key] = $ini->variable( 'MongoWireSettings', $key );
        return $settings;
    }

    /**
     * The connection URI of this instance: connectionUri() with the options of the profile and of
     * [MongoWireSettings] (TLS, retryWrites=false, the replica set), and the profile's port when none is set.
     *
     * @return string
     */
    public function clientUri()
    {
        $profile = $this->wireProfile();
        return self::connectionUri( $this->Server, $this->Port ? $this->Port : $profile['port'], $this->User, $this->Password,
                                    $this->DB, expMongoWireProfile::uriOptions( $profile, self::wireSettings(), (string)$this->User !== '' ) );
    }

    /**
     * Whether the server takes $bitAnd, $bitOr, $bitXor and $bitNot in an aggregation expression; asked once per
     * connection URI and process (buildInfo) where the profile leaves it to the version (MongoDB: 6.3 and later).
     *
     * @return bool
     */
    public function serverSupportsBitwise()
    {
        $profile = $this->wireProfile();
        if ( $profile['bitwise_aggregation'] !== 'version' )
            return (bool)$profile['bitwise_aggregation'];
        $uri = $this->clientUri();
        if ( !isset( self::$ServerVersions[$uri] ) )
        {
            $info = $this->databaseServerVersion();
            self::$ServerVersions[$uri] = $info['string'];
        }
        return expMongoWireProfile::bitwiseAggregation( $profile, self::$ServerVersions[$uri] );
    }

    /**
     * A filter or pipeline as the server takes it: the bitwise aggregation operators written as arithmetic where
     * the server has none (expMongoWireProfile::emulateBitwise()), and $bitsAnySet as an $expr where the profile has
     * no bits_query (Azure Cosmos DB for MongoDB).
     *
     * @param mixed $node a filter, or a pipeline when $pipeline
     * @param bool $pipeline
     * @return mixed
     */
    public function forServer( $node, $pipeline = false )
    {
        if ( !is_array( $node ) )
            return $node;
        $profile = $this->wireProfile();
        if ( !$profile['bits_query'] && expMongoWireProfile::hasBitsAnySet( $node ) )
            $node = expMongoWireProfile::emulateBitsAnySet( $node, $pipeline );
        if ( !expMongoWireProfile::hasBitwise( $node ) || $this->serverSupportsBitwise() )
            return $node;
        return expMongoWireProfile::emulateBitwise( $node );
    }

    /**
     * Makes MongoDB\Client available: composer.json only suggests the library mongodb/mongodb, so an
     * installation whose Composer autoloader does not know it (the library copied into vendor/ by hand, or left
     * by an earlier install) has its classes loaded from vendor/mongodb/mongodb/src here. Without the library
     * at all the error says what to install, where it used to be "Class MongoDB\Client not found" in the
     * middle of the setup.
     *
     * @throws RuntimeException when neither the ext-mongodb extension nor the library is there
     */
    static function requireClientLibrary()
    {
        if ( class_exists( 'MongoDB\Client' ) )
            return;
        if ( !extension_loaded( 'mongodb' ) )
            throw new RuntimeException( 'MongoDB as the database needs the PHP extension mongodb (pecl install mongodb)' );
        $root = class_exists( 'eZSys' ) ? (string)eZSys::rootDir() : (string)getcwd();
        $src = rtrim( $root, '/' ) . '/vendor/mongodb/mongodb/src';
        if ( !is_file( $src . '/Client.php' ) )
            throw new RuntimeException( 'MongoDB as the database needs the library mongodb/mongodb: run '
                . '"composer require mongodb/mongodb" in ' . $root );
        spl_autoload_register( function ( $class ) use ( $src )
        {
            if ( strncmp( $class, 'MongoDB\\', 8 ) !== 0 )
                return;
            $file = $src . '/' . str_replace( '\\', '/', substr( $class, 8 ) ) . '.php';
            if ( is_file( $file ) )
                require $file;
        } );
        if ( is_file( $src . '/functions.php' ) && !function_exists( 'MongoDB\add_logger' ) )
            require_once $src . '/functions.php';
    }

    /**
     * Whether this process holds a client for this instance's connection URI.
     *
     * @return bool
     */
    public function hasClient()
    {
        return self::$ClientsPid === getmypid()
            && isset( self::$Clients[$this->clientUri()] );
    }

    /**
     * The connection URI for a server, port, user, password and database.
     *
     * Credentials are written only when a user is configured: the driver refuses
     * "mongodb://:@host" outright, which is what an empty user and password used to
     * produce, so a server without authentication could not be reached at all. A user
     * without a password is written as "user@". Both are percent-encoded, so a
     * password containing ":", "@" or "/" does not split the URI.
     *
     * @param string $server Host name; empty means localhost
     * @param int|string $port Port; empty means 27017
     * @param string $user
     * @param string $password
     * @param string $database
     * @param array $options URI options (name => value), written after "?" (expMongoWireProfile::uriOptions())
     * @return string
     */
    public static function connectionUri( $server, $port, $user, $password, $database, array $options = array() )
    {
        $server = (string)$server !== '' ? (string)$server : 'localhost';
        $port   = $port ? $port : 27017;
        $credentials = '';
        if ( (string)$user !== '' )
        {
            $credentials = rawurlencode( (string)$user );
            if ( (string)$password !== '' )
                $credentials .= ':' . rawurlencode( (string)$password );
            $credentials .= '@';
        }
        $query = array();
        foreach ( $options as $name => $value )
            $query[] = rawurlencode( (string)$name ) . '=' . rawurlencode( (string)$value );
        return 'mongodb://' . $credentials . $server . ':' . $port . '/' . $database . ( $query ? '?' . implode( '&', $query ) : '' );
    }

    function findOne( $table, $condition, $server = false )
    {
        $dbName = $this->DB;
        $results = false;
        try {
            $filter = $this->translateConditions( is_array($condition) ? $condition : [] );
            $doc = $this->collection( $table )->findOne($filter);
            $results = $doc === null ? [] : $doc->getArrayCopy();
        } catch (Exception $e) {
            $this->logError('expMongoDB::findOne ' . $e->getMessage());
        }
        return $results;
    }

    /**
     * Parse a SQL WHERE clause (ANDs only, no ORs) into a MongoDB filter array.
     * Handles: field=N, field='str', field!=N, field<>N, field LIKE 'pfx%', field IN (...)
     */
    /**
     * Translate a SQL WHERE clause into a MongoDB filter.
     *
     * The previous implementation split on AND with a regular expression and
     * quietly dropped every term it did not recognise, so a query scoped to
     * one layout or one status came back with the whole collection. That is
     * what made pages render other pages' blocks. It also had no notion of
     * OR, of the ordering comparisons, or of quotes containing the word AND.
     *
     * This is a tokeniser and a recursive descent parser over the grammar the
     * kernel actually emits: AND, OR, brackets, = != <> < <= > >=, IN, NOT IN,
     * LIKE, NOT LIKE, IS NULL and IS NOT NULL. Anything outside it is
     * reported and the clause is refused, because guessing produces silently
     * wrong pages rather than an error anyone can see.
     *
     * Returns an array filter, or false when the clause cannot be translated.
     *
     * With $table, a comparison on a column the .dba declares NOT NULL with a
     * default also decides documents that have no such field the way a SQL
     * engine decides the default it holds there (declaredDefault(),
     * withDeclaredDefault()).
     *
     * A column qualified by the table itself or by its alias ("cjwnl_subscription.newsletter_user_id",
     * "s.newsletter_user_id") is the table's own field, as on the SQL engines; any other qualifier is kept.
     *
     * @param string $whereSql
     * @param string|null $table the collection the clause is applied to
     * @param string|null $alias the name the statement gives the table ("FROM cjwnl_subscription s")
     */
    private function parseWhereClause( $whereSql, $table = null, $alias = null )
    {
        // a subquery run while the clause is read sets its own table
        $previousTable = $this->WhereTable;
        $previousAlias = $this->WhereAlias;
        $this->WhereTable = $table;
        $this->WhereAlias = $alias;
        try
        {
            $filter = $this->parseWhereClauseOfTable( $whereSql );
            return is_array( $filter ) ? $this->forServer( $filter ) : $filter;
        }
        finally
        {
            $this->WhereTable = $previousTable;
            $this->WhereAlias = $previousAlias;
        }
    }

    /**
     * The words that follow a table name in FROM without being its alias (a regular expression, for a negative
     * lookahead): "FROM ezcontentobject WHERE" names no alias, "FROM ezcontentobject o WHERE" does.
     */
    const NOT_AN_ALIAS = '(?:WHERE|ORDER|GROUP|LIMIT|HAVING|UNION|INNER|LEFT|RIGHT|FULL|CROSS|NATURAL|OUTER|JOIN|STRAIGHT_JOIN|ON|USING|FOR|LOCK|USE|FORCE|IGNORE)\b';

    /** @var string|null the table of the clause parseWhereClause() is reading */
    protected $WhereTable = null;

    /** @var string|null the alias of that table in its statement, if it has one */
    protected $WhereAlias = null;

    /**
     * Whether a qualifier names the table of the clause being read (its name or its alias), compared as the SQL
     * engines compare names, without case.
     *
     * @param string $qualifier
     * @return bool
     */
    protected function namesWhereTable( $qualifier )
    {
        if ( $this->WhereTable === null || (string)$qualifier === '' )
            return false;
        return strcasecmp( $qualifier, $this->WhereTable ) === 0
            || ( $this->WhereAlias !== null && strcasecmp( $qualifier, $this->WhereAlias ) === 0 );
    }

    /**
     * The tokens of a clause with the qualifier taken off every column of the table being read.
     *
     * A document has no field "cjwnl_subscription.newsletter_user_id": MongoDB reads the dot as a path into a
     * sub-document, so "cjwnl_subscription.newsletter_user_id = 5" matched no document at all, and the newsletter
     * listed no subscriber of a list. A qualifier of any other table (a joined one) is left as it is.
     *
     * @param array $tokens from tokeniseSql()
     * @return array
     */
    protected function unqualifyTokens( array $tokens )
    {
        foreach ( $tokens as $index => $token )
        {
            if ( $token['type'] !== 'ident' || ( $dot = strrpos( $token['value'], '.' ) ) === false )
                continue;
            if ( $this->namesWhereTable( substr( $token['value'], 0, $dot ) ) )
                $tokens[$index]['value'] = substr( $token['value'], $dot + 1 );
        }
        return $tokens;
    }

    private function parseWhereClauseOfTable( $whereSql )
    {
        // MySQL's row-locking suffixes. lock() and unlock() on this driver are
        // already no-ops because MongoDB has no equivalent, so the suffix is
        // dropped rather than refused: refusing it turned away every
        // "SELECT ... FOR UPDATE" the content engine issues, two or three per
        // object published.
        $whereSql = preg_replace( '/\s+(FOR\s+UPDATE|LOCK\s+IN\s+SHARE\s+MODE)\s*$/i',
            '', (string)$whereSql );

        $whereSql = $this->expandInSubqueries( $whereSql );
        if ( $whereSql === false )
            return false;

        $tokens = self::tokeniseSql( (string)$whereSql );
        if ( $tokens === false )
        {
            $this->logError( 'expMongoDB::parseWhereClause could not tokenise: ' . substr( $whereSql, 0, 200 ) );
            return false;
        }
        if ( !$tokens )
            return array();
        $tokens = $this->unqualifyTokens( $tokens );

        $position = 0;
        $filter = $this->parseWhereOr( $tokens, $position );

        if ( $filter === false || $position !== count( $tokens ) )
        {
            $this->logError( 'expMongoDB::parseWhereClause could not translate: ' . substr( $whereSql, 0, 200 ) );
            return false;
        }

        return $filter;
    }

    /**
     * Replace "col IN ( SELECT x FROM t WHERE ... )" with the literal list the
     * subquery returns, and a correlated "[NOT] EXISTS ( SELECT ... )" with the
     * IN list it amounts to.
     *
     * MongoDB has no correlated subqueries and the grammar below has no way to
     * express one, so the inner statement is run first and its column folded
     * into an IN list - which is what the SQL engines do for an uncorrelated
     * subquery anyway. Returns false when the inner statement of an IN cannot
     * be run, so the outer one is refused rather than applied to every
     * document. An EXISTS this cannot read is left in place: the clause is then
     * refused and the statement goes to the SQL fallback as before.
     *
     * The subquery ends at its own closing bracket, so brackets inside it -
     * "( c.status = 1 OR c.status = 2 )", a function call - belong to it. The
     * newsletter's edition filter has such a group, and the old pattern, which
     * stopped at the first bracket, left the whole subquery unread.
     */
    protected function expandInSubqueries( $whereSql )
    {
        if ( stripos( $whereSql, 'SELECT' ) === false )
            return $whereSql;

        $pattern = '/\b(NOT\s+IN|IN|NOT\s+EXISTS|EXISTS)\s*\(\s*SELECT\b/is';
        $offset = 0;

        // Bounded: each pass consumes or skips one subquery, and there are never many.
        for ( $pass = 0; $pass < 16; $pass++ )
        {
            if ( !preg_match( $pattern, $whereSql, $m, PREG_OFFSET_CAPTURE, $offset ) )
                return $whereSql;

            $start = $m[0][1];
            $open = strpos( $whereSql, '(', $m[1][1] + strlen( $m[1][0] ) );
            // the words inside a quoted value are not a subquery
            if ( self::insideQuotes( $whereSql, $start ) )
            {
                $offset = $open + 1;
                continue;
            }
            $close = self::closingBracket( $whereSql, $open );
            if ( $close === false )
            {
                $this->logError( 'expMongoDB::parseWhereClause found no end to the subquery in '
                    . substr( $whereSql, 0, 200 ) );
                return false;
            }
            $inner = trim( substr( $whereSql, $open + 1, $close - $open - 1 ) );
            $keyword = strtoupper( preg_replace( '/\s+/', ' ', $m[1][0] ) );

            if ( substr( $keyword, -6 ) === 'EXISTS' )
            {
                $replacement = $this->existsAsInList( $inner, $keyword === 'NOT EXISTS' );
                if ( $replacement === false )
                {
                    $offset = $close + 1;
                    continue;
                }
            }
            else
            {
                $values = $this->subqueryValues( $inner );
                if ( $values === false )
                {
                    $this->logError( 'expMongoDB::parseWhereClause could not run the subquery '
                        . substr( $inner, 0, 200 ) );
                    return false;
                }

                // An empty list matches nothing, which is what SQL does too, and
                // "IN ()" is not something the tokeniser accepts.
                $replacement = $values
                    ? $keyword . ' ( ' . implode( ', ', $values ) . ' )'
                    : ( stripos( $keyword, 'NOT' ) === 0 ? 'IS NOT NULL' : 'IS NULL AND 1 = 0' );
            }

            $whereSql = substr( $whereSql, 0, $start ) . $replacement . substr( $whereSql, $close + 1 );
            $offset = $start + strlen( $replacement );
        }

        return $whereSql;
    }

    /**
     * The values of the first column of a subquery, as SQL literals for an IN list (NULL left out: it is never
     * IN anything). A subquery that joins two tables is read by subqueryJoinRows(); anything else by arrayQuery().
     *
     * @param string $sql
     * @return string[]|false
     */
    protected function subqueryValues( $sql )
    {
        $rows = $this->subqueryJoinRows( $sql );
        if ( $rows === false )
            $rows = $this->arrayQuery( $sql );
        if ( $rows === false || !is_array( $rows ) )
            return false;

        $values = array();
        foreach ( $rows as $row )
        {
            $row = (array)$row;
            if ( !$row )
                continue;
            $literal = self::subqueryLiteral( reset( $row ) );
            if ( $literal !== null )
                $values[$literal] = $literal;
        }
        return array_values( $values );
    }

    /**
     * A value as a SQL literal the tokeniser reads back unchanged: a number as it is, anything else quoted. Null for
     * NULL.
     *
     * @param mixed $value
     * @return string|null
     */
    static function subqueryLiteral( $value )
    {
        if ( $value === null )
            return null;
        if ( is_bool( $value ) )
            return $value ? '1' : '0';
        if ( is_int( $value ) || is_float( $value ) )
            return (string)$value;
        if ( is_object( $value ) && !method_exists( $value, '__toString' ) )
            return null;
        return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "''" ), (string)$value ) . "'";
    }

    /**
     * Whether a position of a statement lies inside a quoted value.
     *
     * @param string $sql
     * @param int $position
     * @return bool
     */
    static function insideQuotes( $sql, $position )
    {
        $inside = false;
        for ( $i = 0; $i < $position; $i++ )
        {
            if ( $inside && $sql[$i] === '\\' )
                $i++;
            elseif ( $sql[$i] === "'" )
                $inside = !$inside;
        }
        return $inside;
    }

    /**
     * The position of the bracket that closes the one at $open, outside quoted values; false when there is none.
     *
     * @param string $sql
     * @param int $open
     * @return int|false
     */
    static function closingBracket( $sql, $open )
    {
        $depth = 0;
        $inside = false;
        $length = strlen( $sql );
        for ( $i = $open; $i < $length; $i++ )
        {
            $char = $sql[$i];
            if ( $inside )
            {
                if ( $char === '\\' )
                    $i++;
                elseif ( $char === "'" )
                    $inside = false;
                continue;
            }
            if ( $char === "'" )
                $inside = true;
            elseif ( $char === '(' )
                $depth++;
            elseif ( $char === ')' && --$depth === 0 )
                return $i;
        }
        return false;
    }

    /**
     * The terms of a condition joined by AND at its top level (outside brackets and quotes). False when an OR stands
     * at the top level too, since splitting on AND alone would then change what the condition means.
     *
     * With $flatten, a term that is itself a bracketed group of ANDs ("( a.k = b.k AND a.v = b.v )", as an ON condition
     * is written) gives its own terms.
     *
     * @param string $sql
     * @param bool $flatten
     * @return string[]|false
     */
    static function topLevelAndTerms( $sql, $flatten = false )
    {
        $terms = array();
        $depth = 0;
        $inside = false;
        $current = '';
        $length = strlen( $sql );
        for ( $i = 0; $i < $length; $i++ )
        {
            $char = $sql[$i];
            if ( $inside )
            {
                $current .= $char;
                if ( $char === '\\' && $i + 1 < $length )
                    $current .= $sql[++$i];
                elseif ( $char === "'" )
                    $inside = false;
                continue;
            }
            if ( $char === "'" )
                $inside = true;
            elseif ( $char === '(' )
                $depth++;
            elseif ( $char === ')' )
                $depth--;
            elseif ( $depth === 0 && ( $i === 0 || !preg_match( '/\w/', $sql[$i - 1] ) )
                     && preg_match( '/\G(AND|OR)\b/i', $sql, $word, 0, $i ) )
            {
                if ( strtoupper( $word[1] ) === 'OR' )
                    return false;
                $terms[] = trim( $current );
                $current = '';
                $i += 2;
                continue;
            }
            $current .= $char;
        }
        $terms[] = trim( $current );
        $flat = array();
        foreach ( $terms as $term )
        {
            if ( $term === '' )
                return false;
            if ( $flatten && $term[0] === '(' && self::closingBracket( $term, 0 ) === strlen( $term ) - 1 )
            {
                $inner = self::topLevelAndTerms( substr( $term, 1, -1 ), true );
                if ( $inner !== false )
                {
                    $flat = array_merge( $flat, $inner );
                    continue;
                }
            }
            $flat[] = $term;
        }
        return $flat;
    }

    /**
     * The qualifiers ("a" of "a.col") of the columns a condition names, and whether it names a column without one.
     *
     * @param array $tokens from tokeniseSql()
     * @param bool $unqualified set to true when a column has no qualifier
     * @return string[] the qualifiers, lower case
     */
    static function qualifiersOfTokens( array $tokens, &$unqualified )
    {
        $unqualified = false;
        $qualifiers = array();
        foreach ( $tokens as $index => $token )
        {
            if ( $token['type'] !== 'ident' )
                continue;
            // a function name (LOWER( ... )) and ESCAPE '!' are not columns
            if ( isset( $tokens[$index + 1] ) && $tokens[$index + 1]['type'] === '(' )
                continue;
            if ( strtoupper( $token['value'] ) === 'ESCAPE' )
                continue;
            $dot = strrpos( $token['value'], '.' );
            if ( $dot === false )
                $unqualified = true;
            else
                $qualifiers[strtolower( substr( $token['value'], 0, $dot ) )] = true;
        }
        return array_keys( $qualifiers );
    }

    /**
     * A subquery that joins two tables, "SELECT a.col FROM t1 a, t2 b WHERE a.k = b.k AND <conditions>" or
     * "... FROM t1 a [INNER] JOIN t2 b ON a.k = b.k WHERE ...", read without the SQL fallback: the table of the
     * selected column is read with its own conditions, then the other one with its own conditions and the joining
     * values found, and the rows of the first whose joining values the second has are kept. That is the edition
     * filter of the newsletter, which joins its sends to the objects' current versions.
     *
     * Every condition has to belong to one of the two tables (its columns qualified by that table's name or alias)
     * or join them with "=" on two columns; at least one has to join them. Anything else - an unqualified column,
     * an OR between the tables, ORDER BY, GROUP BY, LIMIT, a third table - returns false, and the subquery is run
     * as before (arrayQuery(), with the SQL fallback).
     *
     * @param string $sql
     * @return array[]|false the rows, each array( column => value )
     */
    protected function subqueryJoinRows( $sql )
    {
        if ( !preg_match( '/^\s*SELECT\s+(?:DISTINCT\s+)?(\w+)\.(\w+)(?:\s+AS\s+\w+)?\s+FROM\s+(.+?)\s+WHERE\s+(.+?)\s*$/is', $sql, $m )
             || preg_match( '/\b(?:GROUP\s+BY|ORDER\s+BY|LIMIT|HAVING|UNION|LEFT|RIGHT|OUTER|CROSS|NATURAL)\b/i', $sql ) )
            return false;
        $selectQualifier = strtolower( $m[1] );
        $selectColumn = $m[2];
        $from = trim( $m[3] );
        $where = trim( $m[4] );

        $table = '(\w+)(?:\s+(?:AS\s+)?(?!' . self::NOT_AN_ALIAS . ')(\w+))?';
        if ( preg_match( '/^' . $table . '\s*,\s*' . $table . '$/is', $from, $f ) )
            $on = '';
        elseif ( preg_match( '/^' . $table . '\s+(?:INNER\s+)?JOIN\s+' . $table . '\s+ON\s+(.+)$/is', $from, $f ) )
            $on = trim( $f[5] );
        else
            return false;

        $sides = array();
        foreach ( array( array( $f[1], isset( $f[2] ) ? $f[2] : '' ), array( $f[3], isset( $f[4] ) ? $f[4] : '' ) ) as $side )
            $sides[] = array( 'table' => $side[0], 'alias' => $side[1] !== '' ? $side[1] : $side[0], 'terms' => array(), 'keys' => array() );
        if ( strcasecmp( $sides[0]['alias'], $sides[1]['alias'] ) === 0 )
            return false;
        $sideOf = array( strtolower( $sides[0]['alias'] ) => 0, strtolower( $sides[1]['alias'] ) => 1 );
        if ( !isset( $sideOf[$selectQualifier] ) )
            return false;
        $result = $sideOf[$selectQualifier];
        $other = 1 - $result;

        $expanded = self::topLevelAndTerms( $on !== '' ? '( ' . $on . ' ) AND ' . $where : $where, true );
        if ( $expanded === false )
            return false;

        foreach ( $expanded as $term )
        {
            $tokens = self::tokeniseSql( $term );
            if ( $tokens === false )
                return false;
            $qualifiers = self::qualifiersOfTokens( $tokens, $unqualified );
            if ( $unqualified )
                return false;
            $named = array();
            foreach ( $qualifiers as $qualifier )
            {
                if ( !isset( $sideOf[$qualifier] ) )
                    return false;
                $named[$sideOf[$qualifier]] = true;
            }
            if ( count( $named ) === 2 )
            {
                // a.k = b.k
                if ( count( $tokens ) !== 3 || $tokens[0]['type'] !== 'ident' || $tokens[1]['type'] !== 'op'
                     || $tokens[1]['value'] !== '=' || $tokens[2]['type'] !== 'ident' )
                    return false;
                $left = explode( '.', $tokens[0]['value'] );
                $right = explode( '.', $tokens[2]['value'] );
                $leftSide = $sideOf[strtolower( $left[0] )];
                $sides[$leftSide]['keys'][] = end( $left );
                $sides[1 - $leftSide]['keys'][] = end( $right );
            }
            else
                // a condition on one table, or on none ("1 = 1"), which goes with the selected one
                $sides[$named ? key( $named ) : $result]['terms'][] = $term;
        }
        if ( !$sides[$result]['keys'] )
            return false;

        // the selected table, with its own conditions
        $columns = array_values( array_unique( array_merge( array( $selectColumn ), $sides[$result]['keys'] ) ) );
        $rows = $this->arrayQuery( self::sideSelect( $sides[$result], $columns, $sides[$result]['terms'] ) );
        if ( !is_array( $rows ) )
            return false;
        $wanted = array();
        foreach ( $rows as $row )
        {
            $key = self::joinKey( $row, $sides[$result]['keys'] );
            if ( $key !== null )
                $wanted[$row[$sides[$result]['keys'][0]] === null ? '' : self::joinKeyPart( $row[$sides[$result]['keys'][0]] )] = $row[$sides[$result]['keys'][0]];
        }
        if ( !$wanted )
            return array();

        // the other table: its own conditions and the joining values of the first, a bounded list at a time
        $found = array();
        $firstKey = $sides[$other]['alias'] . '.' . $sides[$other]['keys'][0];
        foreach ( array_chunk( array_values( $wanted ), 1000 ) as $chunk )
        {
            $literals = array();
            foreach ( $chunk as $value )
            {
                foreach ( self::joinValueVariants( $value ) as $variant )
                {
                    $literal = self::subqueryLiteral( $variant );
                    if ( $literal !== null )
                        $literals[$literal] = $literal;
                }
            }
            $terms = $sides[$other]['terms'];
            $terms[] = $firstKey . ' IN ( ' . implode( ', ', $literals ) . ' )';
            $otherRows = $this->arrayQuery( self::sideSelect( $sides[$other], array_values( array_unique( $sides[$other]['keys'] ) ), $terms ) );
            if ( !is_array( $otherRows ) )
                return false;
            foreach ( $otherRows as $row )
            {
                $key = self::joinKey( $row, $sides[$other]['keys'] );
                if ( $key !== null )
                    $found[$key] = true;
            }
        }

        $joined = array();
        foreach ( $rows as $row )
        {
            $key = self::joinKey( $row, $sides[$result]['keys'] );
            if ( $key !== null && isset( $found[$key] ) )
                $joined[] = array( $selectColumn => array_key_exists( $selectColumn, $row ) ? $row[$selectColumn] : null );
        }
        return $joined;
    }

    /**
     * The single-table SELECT of one side of a join, for subqueryJoinRows().
     *
     * @param array $side table, alias
     * @param string[] $columns
     * @param string[] $terms
     * @return string
     */
    protected static function sideSelect( array $side, array $columns, array $terms )
    {
        $select = array();
        foreach ( $columns as $column )
            $select[] = $side['alias'] . '.' . $column;
        return 'SELECT ' . implode( ', ', $select ) . ' FROM ' . $side['table'] . ' ' . $side['alias']
            . ( $terms ? ' WHERE ' . implode( ' AND ', $terms ) : '' );
    }

    /**
     * A joining value as SQL compares it: a number as its numeric value (10, 10.0 and '10' are one value), anything
     * else as text.
     *
     * @param mixed $value
     * @return string
     */
    static function joinKeyPart( $value )
    {
        if ( is_bool( $value ) )
            $value = (int)$value;
        if ( is_int( $value ) || is_float( $value ) || ( is_string( $value ) && is_numeric( $value ) ) )
            return 'n' . ( 0 + $value );
        return 's' . (string)$value;
    }

    /**
     * The joining values of a row as one key, or null when one of them is NULL (NULL never equals anything).
     *
     * @param array $row
     * @param string[] $columns
     * @return string|null
     */
    static function joinKey( array $row, array $columns )
    {
        $parts = array();
        foreach ( $columns as $column )
        {
            if ( !isset( $row[$column] ) || is_array( $row[$column] ) || ( is_object( $row[$column] ) && !method_exists( $row[$column], '__toString' ) ) )
                return null;
            $parts[] = self::joinKeyPart( $row[$column] );
        }
        return implode( "\0", $parts );
    }

    /**
     * A joining value in the forms a document may hold it: a whole number as a number and as text.
     *
     * @param mixed $value
     * @return array
     */
    static function joinValueVariants( $value )
    {
        if ( is_int( $value ) )
            return array( $value, (string)$value );
        if ( is_string( $value ) && preg_match( '/^-?\d+$/', $value ) )
            return array( (int)$value, $value );
        return array( $value );
    }

    /**
     * A correlated "[NOT] EXISTS ( SELECT ... FROM t [alias] WHERE t.k = outer.col AND <conditions of t> )" as the
     * IN list it amounts to: "col IN ( <the values of t.k> )", or NOT IN for NOT EXISTS. The subquery has to read one
     * table, be tied to the outer table (its name or alias) by exactly one "=" between a column of each, and have no
     * other mention of the outer table. Without a match: "1 = 0" for EXISTS, "1 = 1" for NOT EXISTS.
     *
     * @param string $sql the subquery
     * @param bool $negated NOT EXISTS
     * @return string|false the replacement, or false when the subquery is not of that form
     */
    protected function existsAsInList( $sql, $negated )
    {
        if ( $this->WhereTable === null
             || !preg_match( '/^\s*SELECT\s+.+?\s+FROM\s+(\w+)(?:\s+(?:AS\s+)?(?!' . self::NOT_AN_ALIAS . ')(\w+))?\s+WHERE\s+(.+?)\s*$/is', $sql, $m )
             || preg_match( '/\b(?:GROUP\s+BY|ORDER\s+BY|LIMIT|HAVING|UNION|JOIN)\b/i', $sql ) )
            return false;
        $innerTable = $m[1];
        $innerAlias = isset( $m[2] ) && $m[2] !== '' ? $m[2] : $innerTable;
        // the same name inside and out: which table a column means is not for this to guess
        if ( $this->namesWhereTable( $innerAlias ) )
            return false;
        $terms = self::topLevelAndTerms( $m[3] );
        if ( $terms === false )
            return false;

        $outerColumn = null;
        $innerColumn = null;
        $rest = array();
        foreach ( $terms as $term )
        {
            $tokens = self::tokeniseSql( $term );
            if ( $tokens === false )
                return false;
            $outerNamed = false;
            foreach ( self::qualifiersOfTokens( $tokens, $unqualified ) as $qualifier )
            {
                if ( $this->namesWhereTable( $qualifier ) )
                    $outerNamed = true;
                elseif ( strcasecmp( $qualifier, $innerAlias ) !== 0 )
                    return false;
            }
            if ( !$outerNamed )
            {
                $rest[] = $term;
                continue;
            }
            // the correlation: inner.k = outer.col, either way round, once
            if ( $outerColumn !== null || count( $tokens ) !== 3 || $tokens[0]['type'] !== 'ident' || $tokens[2]['type'] !== 'ident'
                 || $tokens[1]['type'] !== 'op' || $tokens[1]['value'] !== '=' )
                return false;
            foreach ( array( array( 0, 2 ), array( 2, 0 ) ) as $pair )
            {
                $outer = $tokens[$pair[0]]['value'];
                $inner = $tokens[$pair[1]]['value'];
                $outerDot = strrpos( $outer, '.' );
                $innerDot = strrpos( $inner, '.' );
                if ( $outerDot !== false && $this->namesWhereTable( substr( $outer, 0, $outerDot ) )
                     && ( $innerDot === false || strcasecmp( substr( $inner, 0, $innerDot ), $innerAlias ) === 0 ) )
                {
                    $outerColumn = substr( $outer, $outerDot + 1 );
                    $innerColumn = $innerDot === false ? $inner : substr( $inner, $innerDot + 1 );
                    break;
                }
            }
            if ( $outerColumn === null )
                return false;
        }
        if ( $outerColumn === null )
            return false;

        $values = $this->subqueryValues( 'SELECT ' . $innerAlias . '.' . $innerColumn . ' FROM ' . $innerTable . ' ' . $innerAlias
            . ( $rest ? ' WHERE ' . implode( ' AND ', $rest ) : '' ) );
        if ( $values === false )
            return false;
        if ( !$values )
            return $negated ? '1 = 1' : '1 = 0';
        return $outerColumn . ( $negated ? ' NOT IN ( ' : ' IN ( ' ) . implode( ', ', $values ) . ' )';
    }

    /**
     * Break a clause into tokens: strings, numbers, identifiers, operators and
     * brackets. Quoted strings are kept whole, so a value containing AND or a
     * bracket cannot be mistaken for syntax.
     */
    static function tokeniseSql( $sql )
    {
        $tokens = array();
        $length = strlen( $sql );
        $i = 0;

        while ( $i < $length )
        {
            $char = $sql[$i];

            if ( ctype_space( $char ) )
            {
                $i++;
                continue;
            }

            // A quoted string, with '' and \' both meaning a literal quote.
            if ( $char === "'" )
            {
                $value = '';
                $i++;
                while ( $i < $length )
                {
                    if ( $sql[$i] === '\\' && $i + 1 < $length )
                    {
                        $value .= $sql[$i + 1];
                        $i += 2;
                        continue;
                    }
                    if ( $sql[$i] === "'" )
                    {
                        if ( $i + 1 < $length && $sql[$i + 1] === "'" )
                        {
                            $value .= "'";
                            $i += 2;
                            continue;
                        }
                        $i++;
                        break;
                    }
                    $value .= $sql[$i++];
                }
                $tokens[] = array( 'type' => 'string', 'value' => $value );
                continue;
            }

            // Two-character operators first, so <= does not read as < then =.
            $two = substr( $sql, $i, 2 );
            if ( in_array( $two, array( '<=', '>=', '!=', '<>' ), true ) )
            {
                $tokens[] = array( 'type' => 'op', 'value' => $two === '<>' ? '!=' : $two );
                $i += 2;
                continue;
            }

            if ( strpos( '=<>', $char ) !== false )
            {
                $tokens[] = array( 'type' => 'op', 'value' => $char );
                $i++;
                continue;
            }

            // The bitwise operators. The kernel writes these into WHERE for the
            // language masks - "language_mask & 1 = 1", "( lang_mask & 2 ) > 0"
            // - and refusing them left the url alias rows unfiltered. General
            // arithmetic is deliberately still out of the grammar, so anything
            // beyond this is refused rather than approximated.
            if ( strpos( '&|^~', $char ) !== false )
            {
                $tokens[] = array( 'type' => 'op', 'value' => $char );
                $i++;
                continue;
            }

            if ( $char === '(' || $char === ')' || $char === ',' )
            {
                $tokens[] = array( 'type' => $char, 'value' => $char );
                $i++;
                continue;
            }

            // A number, including a negative one and a decimal.
            if ( ctype_digit( $char )
                || ( $char === '-' && $i + 1 < $length && ctype_digit( $sql[$i + 1] ) ) )
            {
                $number = $char;
                $i++;
                while ( $i < $length && ( ctype_digit( $sql[$i] ) || $sql[$i] === '.' ) )
                    $number .= $sql[$i++];
                $tokens[] = array( 'type' => 'number', 'value' => $number );
                continue;
            }

            // An identifier, a keyword, or a qualified column name.
            if ( ctype_alpha( $char ) || $char === '_' )
            {
                $word = '';
                while ( $i < $length && ( ctype_alnum( $sql[$i] ) || $sql[$i] === '_' || $sql[$i] === '.' ) )
                    $word .= $sql[$i++];

                $upper = strtoupper( $word );
                if ( in_array( $upper, array( 'AND', 'OR', 'NOT', 'IN', 'LIKE', 'IS', 'NULL' ), true ) )
                    $tokens[] = array( 'type' => 'keyword', 'value' => $upper );
                else
                    $tokens[] = array( 'type' => 'ident', 'value' => $word );
                continue;
            }

            // Anything else - a function call, an arithmetic operator, a
            // placeholder - is not part of the grammar this understands.
            return false;
        }

        return $tokens;
    }

    protected function parseWhereOr( array $tokens, &$i )
    {
        $branches = array();
        $first = $this->parseWhereAnd( $tokens, $i );
        if ( $first === false )
            return false;
        $branches[] = $first;

        while ( $i < count( $tokens )
            && $tokens[$i]['type'] === 'keyword' && $tokens[$i]['value'] === 'OR' )
        {
            $i++;
            $next = $this->parseWhereAnd( $tokens, $i );
            if ( $next === false )
                return false;
            $branches[] = $next;
        }

        if ( count( $branches ) === 1 )
            return $branches[0];

        return array( '$or' => $branches );
    }

    protected function parseWhereAnd( array $tokens, &$i )
    {
        $terms = array();
        $first = $this->parseWhereTerm( $tokens, $i );
        if ( $first === false )
            return false;
        $terms[] = $first;

        while ( $i < count( $tokens )
            && $tokens[$i]['type'] === 'keyword' && $tokens[$i]['value'] === 'AND' )
        {
            $i++;
            $next = $this->parseWhereTerm( $tokens, $i );
            if ( $next === false )
                return false;
            $terms[] = $next;
        }

        if ( count( $terms ) === 1 )
            return $terms[0];

        // $and rather than merging keys, so two conditions on one column both
        // survive instead of the second overwriting the first.
        return array( '$and' => $terms );
    }

    protected function parseWhereTerm( array $tokens, &$i )
    {
        if ( $i >= count( $tokens ) )
            return false;

        // A bracketed boolean group. A bracket can equally open an integer
        // expression - "( lang_mask & 2 ) > 0" - so when the group does not
        // read as a boolean, or an operator follows it, the position is put
        // back and the term is retried as a comparison.
        if ( $tokens[$i]['type'] === '(' )
        {
            $saved = $i;
            $i++;
            $inner = $this->parseWhereOr( $tokens, $i );
            if ( $inner !== false && $i < count( $tokens ) && $tokens[$i]['type'] === ')' )
            {
                $i++;
                if ( $i >= count( $tokens ) || $tokens[$i]['type'] !== 'op' )
                    return $inner;
            }
            $i = $saved;
        }

        $left = $this->parseWhereOperand( $tokens, $i );
        if ( $left === false )
            return false;

        if ( $i >= count( $tokens ) )
            return false;

        // Null when the left side is an expression rather than a plain column.
        $column = isset( $left['field'] ) ? $left['field'] : null;
        $token = $tokens[$i];

        // LOWER( column ) LIKE '...' (a pattern in lower case): the column's regex, without case
        if ( $column === null && !empty( $left['column'] ) && $token['type'] === 'keyword' && $token['value'] === 'LIKE' )
        {
            $i++;
            $regex = $this->parseWhereLike( $tokens, $i, 'i' );
            return $regex === false ? false : array( $left['column'] => $regex );
        }

        // IN, LIKE and IS NULL read a column, never an expression.
        if ( $column === null && $token['type'] === 'keyword' )
            return false;

        // column IS NULL / IS NOT NULL
        if ( $token['type'] === 'keyword' && $token['value'] === 'IS' )
        {
            $i++;
            $negated = false;
            if ( $i < count( $tokens ) && $tokens[$i]['type'] === 'keyword' && $tokens[$i]['value'] === 'NOT' )
            {
                $negated = true;
                $i++;
            }
            if ( $i >= count( $tokens ) || $tokens[$i]['type'] !== 'keyword' || $tokens[$i]['value'] !== 'NULL' )
                return false;
            $i++;
            return $negated ? array( $column => array( '$ne' => null ) ) : array( $column => null );
        }

        // column NOT IN (...) / column NOT LIKE '...'
        if ( $token['type'] === 'keyword' && $token['value'] === 'NOT' )
        {
            $i++;
            if ( $i >= count( $tokens ) || $tokens[$i]['type'] !== 'keyword' )
                return false;
            $keyword = $tokens[$i]['value'];
            $i++;
            if ( $keyword === 'IN' )
            {
                $values = $this->parseWhereValueList( $tokens, $i, $column );
                return $values === false ? false
                    : $this->withDeclaredDefault( $column, array( '$nin' => $values ), 'NOT IN', $values );
            }
            if ( $keyword === 'LIKE' )
            {
                $regex = $this->parseWhereLike( $tokens, $i );
                return $regex === false ? false : array( $column => array( '$not' => $regex ) );
            }
            return false;
        }

        // column IN (...)
        if ( $token['type'] === 'keyword' && $token['value'] === 'IN' )
        {
            $i++;
            $values = $this->parseWhereValueList( $tokens, $i, $column );
            return $values === false ? false
                : $this->withDeclaredDefault( $column, array( '$in' => $values ), 'IN', $values );
        }

        // column LIKE '...'
        if ( $token['type'] === 'keyword' && $token['value'] === 'LIKE' )
        {
            $i++;
            $regex = $this->parseWhereLike( $tokens, $i );
            return $regex === false ? false : array( $column => $regex );
        }

        // <column or expression> <op> value
        if ( $token['type'] === 'op' )
        {
            $operator = $token['value'];
            if ( !isset( self::$ComparisonOperators[$operator] ) )
                return false;
            $i++;
            if ( $i >= count( $tokens ) )
                return false;
            $valueToken = $tokens[$i];
            if ( !in_array( $valueToken['type'], array( 'number', 'string' ), true ) )
                return false;
            $i++;
            // a text function's result is compared as text: '42' stays a string
            $value = !empty( $left['text'] ) ? (string)$valueToken['value'] : self::whereValue( $valueToken );

            // a text column holds "2024" as text; a site installed before that was so holds the number until its
            // upgrade (expUpgradeStepMongoDBCorrections), so equality takes both
            if ( $column !== null && $this->isTextColumnOfClause( $column ) )
            {
                $variants = self::textValueVariants( (string)$valueToken['value'] );
                $value = $valueToken['type'] === 'string' ? $variants[0] : $value;
                if ( count( $variants ) > 1 && $operator === '=' )
                    return $this->withDeclaredDefault( $column, array( '$in' => $variants ), $operator, $variants[0] );
                if ( count( $variants ) > 1 && $operator === '!=' )
                    return $this->withDeclaredDefault( $column, array( '$nin' => $variants ), $operator, $variants[0] );
            }

            if ( $column === null )
            {
                // $expr keeps the arithmetic in the server, so the comparison
                // is evaluated over the real field rather than approximated
                // here over a guess at what the field holds.
                return array( '$expr' => array(
                    self::$ComparisonOperators[$operator] => array( $left['expr'], $value ) ) );
            }

            switch ( $operator )
            {
                case '=':  return $this->withDeclaredDefault( $column, $value, $operator, $value );
                case '!=': return $this->withDeclaredDefault( $column, array( '$ne' => $value ), $operator, $value );
                case '<':  return $this->withDeclaredDefault( $column, array( '$lt' => $value ), $operator, $value );
                case '<=': return $this->withDeclaredDefault( $column, array( '$lte' => $value ), $operator, $value );
                case '>':  return $this->withDeclaredDefault( $column, array( '$gt' => $value ), $operator, $value );
                case '>=': return $this->withDeclaredDefault( $column, array( '$gte' => $value ), $operator, $value );
            }
            return false;
        }

        return false;
    }

    /**
     * The filter for one comparison on a column, deciding documents without the field as a SQL engine decides
     * the column's default.
     *
     * A SQL table gives every row every column; a row written before a column was added holds its default. A
     * document written before then has no field at all, and MongoDB decides a missing field its own way:
     * $eq, $in and the ranges never match it, $ne and $nin always do. So "trashed_by = 0" missed every document
     * older than the column, and "trashed_by <> 0" listed them. For a column the .dba declares NOT NULL with a
     * default, the missing field is matched exactly when the default satisfies the comparison. Every other
     * column, a qualified name, and a clause without a known table keep the plain filter.
     *
     * @param string $column
     * @param mixed $condition the MongoDB condition on the field
     * @param string $operator =, !=, <, <=, >, >=, IN or NOT IN
     * @param mixed $value the compared value, or the list for IN and NOT IN
     * @return array
     */
    protected function withDeclaredDefault( $column, $condition, $operator, $value )
    {
        $plain = array( $column => $condition );
        if ( $this->WhereTable === null )
            return $plain;
        $default = self::declaredDefault( $this->WhereTable, $column );
        if ( $default === null )
            return $plain;
        $default = $default[0];

        switch ( $operator )
        {
            case 'IN':
            case 'NOT IN':
                $found = false;
                foreach ( (array)$value as $item )
                {
                    if ( self::compareSqlValues( $default, $item ) === 0 )
                        $found = true;
                }
                $holds = $operator === 'IN' ? $found : !$found;
                break;
            default:
                $comparison = self::compareSqlValues( $default, $value );
                $holds = ( $operator === '=' && $comparison === 0 ) || ( $operator === '!=' && $comparison !== 0 )
                      || ( $operator === '<' && $comparison < 0 ) || ( $operator === '<=' && $comparison <= 0 )
                      || ( $operator === '>' && $comparison > 0 ) || ( $operator === '>=' && $comparison >= 0 );
        }
        // what MongoDB does with a missing field for this condition
        $matchesMissing = $operator === '!=' || $operator === 'NOT IN';

        if ( $holds && !$matchesMissing )
            return array( '$or' => array( $plain, array( $column => array( '$exists' => false ) ) ) );
        if ( !$holds && $matchesMissing )
            return array( '$and' => array( $plain, array( $column => array( '$exists' => true ) ) ) );
        return $plain;
    }

    /**
     * Compares two values as SQL compares a column with a literal: as numbers when both are numbers, else as text.
     *
     * @param mixed $a
     * @param mixed $b
     * @return int -1, 0 or 1
     */
    static function compareSqlValues( $a, $b )
    {
        if ( is_numeric( $a ) && is_numeric( $b ) )
            return ( (float)$a < (float)$b ) ? -1 : ( ( (float)$a > (float)$b ) ? 1 : 0 );
        $result = strcmp( (string)$a, (string)$b );
        return $result < 0 ? -1 : ( $result > 0 ? 1 : 0 );
    }

    /**
     * The left side of a comparison: either a plain column, or an integer
     * expression over columns and constants.
     *
     * Returns array( 'field' => name ) for a lone column, so the everyday
     * "node_id = 42" still produces a plain indexable filter, or
     * array( 'expr' => tree ) for an aggregation expression MongoDB evaluates
     * itself.
     */
    protected function parseWhereOperand( array $tokens, &$i )
    {
        // LOWER( column ) and UPPER( column ), as eZUser::fetchByName() and fetchByEmail() compare: the text
        // function in the server ($toLower, $toUpper), compared with the literal as text
        if ( $i + 3 < count( $tokens ) && $tokens[$i]['type'] === 'ident' && in_array( strtoupper( $tokens[$i]['value'] ), array( 'LOWER', 'UPPER' ), true )
             && $tokens[$i + 1]['type'] === '(' && $tokens[$i + 2]['type'] === 'ident' && $tokens[$i + 3]['type'] === ')' )
        {
            $function = strtoupper( $tokens[$i]['value'] ) === 'LOWER' ? '$toLower' : '$toUpper';
            $column = $tokens[$i + 2]['value'];
            $i += 4;
            return array( 'expr' => array( $function => '$' . $column ), 'text' => true, 'column' => $column );
        }

        $start = $i;
        $tree = $this->parseOperandBitOr( $tokens, $i );
        if ( $tree === false )
            return false;

        if ( $i === $start + 1 && $tokens[$start]['type'] === 'ident' )
            return array( 'field' => $tokens[$start]['value'] );

        return array( 'expr' => $tree );
    }

    protected function parseOperandBitOr( array $tokens, &$i )
    {
        $left = $this->parseOperandBitXor( $tokens, $i );
        if ( $left === false )
            return false;
        while ( $i < count( $tokens ) && $tokens[$i]['type'] === 'op' && $tokens[$i]['value'] === '|' )
        {
            $i++;
            $right = $this->parseOperandBitXor( $tokens, $i );
            if ( $right === false )
                return false;
            $left = array( '$bitOr' => array( $left, $right ) );
        }
        return $left;
    }

    protected function parseOperandBitXor( array $tokens, &$i )
    {
        $left = $this->parseOperandBitAnd( $tokens, $i );
        if ( $left === false )
            return false;
        while ( $i < count( $tokens ) && $tokens[$i]['type'] === 'op' && $tokens[$i]['value'] === '^' )
        {
            $i++;
            $right = $this->parseOperandBitAnd( $tokens, $i );
            if ( $right === false )
                return false;
            $left = array( '$bitXor' => array( $left, $right ) );
        }
        return $left;
    }

    protected function parseOperandBitAnd( array $tokens, &$i )
    {
        $left = $this->parseOperandUnary( $tokens, $i );
        if ( $left === false )
            return false;
        while ( $i < count( $tokens ) && $tokens[$i]['type'] === 'op' && $tokens[$i]['value'] === '&' )
        {
            $i++;
            $right = $this->parseOperandUnary( $tokens, $i );
            if ( $right === false )
                return false;
            $left = array( '$bitAnd' => array( $left, $right ) );
        }
        return $left;
    }

    protected function parseOperandUnary( array $tokens, &$i )
    {
        if ( $i >= count( $tokens ) )
            return false;

        $token = $tokens[$i];

        if ( $token['type'] === 'op' && $token['value'] === '~' )
        {
            $i++;
            $inner = $this->parseOperandUnary( $tokens, $i );
            return $inner === false ? false : array( '$bitNot' => $inner );
        }

        if ( $token['type'] === '(' )
        {
            $i++;
            $inner = $this->parseOperandBitOr( $tokens, $i );
            if ( $inner === false || $i >= count( $tokens ) || $tokens[$i]['type'] !== ')' )
                return false;
            $i++;
            return $inner;
        }

        if ( $token['type'] === 'number' )
        {
            $i++;
            return self::whereValue( $token );
        }

        if ( $token['type'] === 'ident' )
        {
            $i++;
            // $bitAnd and friends accept only int and long, and some of these
            // masks are stored as strings. $convert reads one either way and
            // treats an absent or unreadable value as 0, which is how the SQL
            // engines compare a NULL mask and how evaluateIntExpression()
            // reads one.
            return array( '$convert' => array(
                'input' => '$' . $token['value'], 'to' => 'long', 'onError' => 0, 'onNull' => 0 ) );
        }

        return false;
    }

    protected function parseWhereValueList( array $tokens, &$i, $column = null )
    {
        // a quoted number in the list of a text column stays text, as "column = '123'" does: object_id IN ('200000')
        // on expaudit_event (varchar) found nothing, the list being read as integers
        $text = $column !== null && $this->isTextColumnOfClause( $column );
        if ( $i >= count( $tokens ) || $tokens[$i]['type'] !== '(' )
            return false;
        $i++;

        $values = array();
        while ( $i < count( $tokens ) && $tokens[$i]['type'] !== ')' )
        {
            if ( $tokens[$i]['type'] === ',' )
            {
                $i++;
                continue;
            }
            if ( !in_array( $tokens[$i]['type'], array( 'number', 'string' ), true ) )
                return false;
            if ( $text )
            {
                foreach ( self::textValueVariants( (string)$tokens[$i]['value'] ) as $variant )
                    $values[] = $variant;
            }
            else
                $values[] = self::whereValue( $tokens[$i] );
            $i++;
        }

        if ( $i >= count( $tokens ) || $tokens[$i]['type'] !== ')' )
            return false;
        $i++;

        return $values;
    }

    /**
     * A LIKE pattern as a regex. % and _ are SQL's wildcards; everything else
     * is quoted so a dot or a bracket in a path does not become a wildcard.
     * "LIKE 'a!%b%' ESCAPE '!'" (one character, as every SQL engine takes it)
     * makes the character after the escape character literal: here a %.
     */
    protected function parseWhereLike( array $tokens, &$i, $flags = '' )
    {
        if ( $i >= count( $tokens ) || $tokens[$i]['type'] !== 'string' )
            return false;

        $pattern = $tokens[$i]['value'];
        $i++;

        $escape = null;
        if ( $i < count( $tokens ) && $tokens[$i]['type'] === 'ident' && strtoupper( $tokens[$i]['value'] ) === 'ESCAPE' )
        {
            if ( $i + 1 >= count( $tokens ) || $tokens[$i + 1]['type'] !== 'string' || strlen( $tokens[$i + 1]['value'] ) !== 1 )
                return false;
            $escape = $tokens[$i + 1]['value'];
            $i += 2;
        }

        $regex = '';
        $length = strlen( $pattern );
        for ( $k = 0; $k < $length; $k++ )
        {
            $char = $pattern[$k];
            if ( $escape !== null && $char === $escape )
            {
                // a trailing escape character escapes nothing: SQL refuses it, so does this
                if ( $k + 1 >= $length )
                    return false;
                $regex .= preg_quote( $pattern[++$k] );
            }
            elseif ( $char === '%' )
                $regex .= '.*';
            elseif ( $char === '_' )
                $regex .= '.';
            else
                // No delimiter: a MongoDB regex has none, so escaping the
                // slashes in a path would only add noise to the pattern.
                $regex .= preg_quote( $char );
        }

        // "s": % and _ match a line break, as in SQL. Without it a LIKE never matched a value of more than one line
        // (XML in data_text), and the package installer left every object relation list unresolved.
        if ( strpos( $flags, 's' ) === false )
            $flags .= 's';
        return new MongoDB\BSON\Regex( '^' . $regex . '$', $flags );
    }

    /**
     * Whether a column of the clause being read is declared, and not as a number.
     *
     * @param string $column
     * @return bool
     */
    protected function isTextColumnOfClause( $column )
    {
        if ( $this->WhereTable === null )
            return false;
        $declared = self::declaredColumns( $this->WhereTable );
        $numeric = self::numericColumns( $this->WhereTable );
        return isset( $declared[$column] ) && !isset( $numeric[$column] );
    }

    /**
     * A value of a text column in the forms a document may hold it: the text, and the whole number an installer before
     * 6.0.15 made of it. Only a number that is written the same way counts: "007" was stored as 7, which is also
     * another text's number.
     *
     * @param string $value
     * @return array the text first
     */
    static function textValueVariants( $value )
    {
        $value = (string)$value;
        return (string)(int)$value === $value ? array( $value, (int)$value ) : array( $value );
    }

    /**
     * The PHP value for a token.
     *
     * A quoted numeric string becomes an integer because the kernel quotes
     * integers throughout - "WHERE node_id = '42'" - while the documents hold
     * them as numbers.
     */
    static function whereValue( array $token )
    {
        if ( $token['type'] === 'number' )
            return strpos( $token['value'], '.' ) !== false ? (float)$token['value'] : (int)$token['value'];

        $value = $token['value'];
        if ( preg_match( '/^-?\d+$/', $value ) )
            return (int)$value;

        return $value;
    }

    function query( $sql, $server = false )
    {
        $dbName = $this->DB;
        $sql = trim( $sql );
        // errorNumber()/errorMessage() describe this statement: a failure of the server below sets them again
        $this->setError();
        $this->traceStatement( 'query: ' . $sql );
        if ( !preg_match( '/^\(?\s*SELECT\b/i', $sql ) )
            $this->fallbackInvalidate();

        // --- UPDATE table SET col=val [, col=val ...] WHERE conditions ---
        if ( preg_match( '/^\s*UPDATE\s+([\w]+)\s+SET\s+/i', $sql, $m )
             && ( $clauses = self::splitSetAndWhere( $sql, strlen( $m[0] ) ) ) !== false )
        {
            $table = trim( $m[1] );
            list( $setClause, $whereSql ) = $clauses;

            // SET values computed by SQL functions (CONCAT, SUBSTRING, REPLACE ...) are worked out by the SQL
            // fallback, row by row
            $updated = $this->fallbackUpdate( $table, $setClause, $whereSql, $handled );
            if ( $handled )
                return $updated;

            // Parse SET clause into individual assignments (handles simple col=val and col=col+expr)
            $setFields = [];
            // Split on commas that are not inside parentheses or a quoted
            // string. Tracking only the brackets cut every JSON value at its
            // first comma - the layout collections store their whole query as
            // JSON, so each one was left holding
            // '{"use_topic_from_current_content":true and nothing else, and
            // every dynamic list on the site came back wrong or empty.
            $parts = [];
            $depth = 0;
            $inString = false;
            $current = '';
            $length = strlen( $setClause );
            for ( $i = 0; $i < $length; $i++ )
            {
                $c = $setClause[$i];

                if ( $inString )
                {
                    $current .= $c;
                    if ( $c === '\\' && $i + 1 < $length )
                    {
                        // A backslash escape carries the next character with it.
                        $current .= $setClause[++$i];
                    }
                    elseif ( $c === "'" )
                    {
                        if ( $i + 1 < $length && $setClause[$i + 1] === "'" )
                            $current .= $setClause[++$i];   // '' is one quote
                        else
                            $inString = false;
                    }
                    continue;
                }

                if ( $c === "'" )
                {
                    $inString = true;
                    $current .= $c;
                    continue;
                }

                if ( $c === '(' ) $depth++;
                elseif ( $c === ')' ) $depth--;
                if ( $c === ',' && $depth === 0 )
                {
                    $parts[] = $current;
                    $current = '';
                }
                else
                {
                    $current .= $c;
                }
            }
            if ( $current !== '' ) $parts[] = $current;
            foreach ( $parts as $part )
            {
                $part = trim( $part );
                if ( preg_match( '/^([\w]+)\s*=\s*(.+)$/s', $part, $fm ) )
                {
                    $col = trim( $fm[1] );
                    $val = trim( $fm[2] );
                    // Integer literal
                    if ( preg_match( '/^-?\d+$/', $val ) )
                    {
                        $setFields[$col] = self::castSqlLiteralForColumn( $val, $table, $col );
                    }
                    // depth = depth +/- N [+/- M ...] — evaluate the arithmetic
                    // delta. The kernel writes this both bare and bracketed,
                    // as "object_count = ( object_count - 1 )", so the
                    // brackets come off first.
                    elseif ( preg_match( '/^\(\s*(.+?)\s*\)$/s', $val, $bm )
                        && preg_match( '/^' . $col . '\s*[\+\-]/i', trim( $bm[1] ) )
                        && ( $val = trim( $bm[1] ) ) !== ''
                        && preg_match( '/^' . $col . '\s*([\+\-\d\s]+)$/i', $val, $dm ) )
                    {
                        $expr = $dm[1];
                        preg_match_all( '/([\+\-])\s*(\d+)/', $expr, $terms, PREG_SET_ORDER );
                        $delta = 0;
                        foreach ( $terms as $term )
                            $delta += ( $term[1] === '+' ? 1 : -1 ) * (int) $term[2];
                        $setFields[$col] = [ '$inc' => $delta ];
                    }
                    elseif ( preg_match( '/^' . $col . '\s*([\+\-\d\s]+)$/i', $val, $dm ) )
                    {
                        // Extract and evaluate: e.g. " + 3 - 2 + 1" => 2
                        $expr = $dm[1];
                        preg_match_all( '/([\+\-])\s*(\d+)/', $expr, $terms, PREG_SET_ORDER );
                        $delta = 0;
                        foreach ( $terms as $term )
                            $delta += ( $term[1] === '+' ? 1 : -1 ) * (int) $term[2];
                        $setFields[$col] = [ '$inc' => $delta ];
                    }
                    // String literal 'value'. A doubled quote is SQL's way of
                    // writing one, the same as castSqlLiteral() reads it.
                    elseif ( preg_match( "/^'(.*)'$/s", $val, $sm ) )
                    {
                        // Typed by the column, not by the quoting: writing a
                        // quoted number into a numeric column as a string is
                        // what stopped the next $inc on it from working.
                        $setFields[$col] = self::castSqlLiteralForColumn( $val, $table, $col );
                    }
                    // A bitwise expression over the row's own columns, which the
                    // kernel writes as raw SQL for the language masks, e.g.
                    // "language_id & ~1" or "( language_id & 1 ) | 2". Left as a
                    // string these land in the document as SQL text, and the next
                    // read of them fails on "Unsupported operand types".
                    elseif ( self::looksLikeIntExpression( $val ) )
                    {
                        $setFields[$col] = [ '__expr__' => $val ];
                    }
                    // CONCAT( expr, expr ) — for path_string / path_identification_string rebuild
                    elseif ( preg_match( '/^CONCAT\s*\((.+)\)$/is', $val, $cm ) )
                    {
                        // Store as a special marker; handled per-document below
                        $setFields[$col] = [ '__concat__' => $cm[1] ];
                    }
                    // An unquoted value that is neither a literal nor an
                    // expression this driver understands must not be written
                    // through: storing SQL text as a field value corrupts the
                    // row silently and only fails much later, somewhere else.
                    elseif ( preg_match( '/[()&|~^*\/]|\b[a-z_]+\s*\(/i', $val ) )
                    {
                        return $this->refused( 'expMongoDB::query cannot translate the SET expression '
                            . var_export( $val, true ) . ' for column ' . $col
                            . '; refusing to store it as text. SQL: ' . substr( $sql, 0, 200 ) );
                    }
                    else
                    {
                        $setFields[$col] = $val; // a bare unquoted scalar
                    }
                }
            }

            // A clause the parser refuses must stop the statement. Treating it
            // as an empty filter would update every document in the
            // collection, which is far worse than not updating at all.
            $filter = $this->parseWhereClause( $whereSql, $table );
            if ( $filter === false )
            {
                return $this->refused( 'expMongoDB::query UPDATE refused, its WHERE could not be translated: '
                    . substr( $sql, 0, 200 ) );
            }
            if ( empty( $filter ) )
            {
                return $this->refused( 'expMongoDB::query UPDATE refused, its WHERE matched nothing to scope it: '
                    . substr( $sql, 0, 200 ) );
            }

            $collection = $this->collection( $table );

            // CONCAT and bitwise expressions both need the document in hand
            // before the new value can be worked out.
            $hasConcatField = false;
            foreach ( $setFields as $col => $val )
            {
                if ( is_array( $val ) && ( isset( $val['__concat__'] ) || isset( $val['__expr__'] ) ) )
                {
                    $hasConcatField = true;
                    break;
                }
            }

            try
            {
                if ( $hasConcatField )
                {
                    // Per-document update needed for CONCAT expressions
                    $docs = $collection->find( $filter );
                    foreach ( $docs as $doc )
                    {
                        $docUpdate = [];
                        foreach ( $setFields as $col => $fieldVal )
                        {
                            if ( is_array( $fieldVal ) && isset( $fieldVal['__concat__'] ) )
                            {
                                // Evaluate CONCAT: replace old path prefix with new path prefix
                                // Pattern: CONCAT('newPrefix', SUBSTRING(field, offset))
                                $concatExpr = $fieldVal['__concat__'];
                                // Handle both SUBSTRING(col, N) and substring( col from N ) syntax
                                if ( preg_match( "/^'([^']*)'\s*,\s*(?:SUBSTRING|SUBSTR)\s*\(\s*[\w]+\s*(?:,|FROM)\s*(\d+)\s*\)/i", $concatExpr, $concatM )
                                     || preg_match( "/^'([^']*)'\s*,\s*substring\s*\(\s*[\w]+\s+from\s+(\d+)\s*(?:for\s+\d+\s*)?\)/i", $concatExpr, $concatM ) )
                                {
                                    $newPrefix = $concatM[1];
                                    $offset    = (int) $concatM[2] - 1; // SQL SUBSTRING is 1-based
                                    $oldVal    = isset( $doc[$col] ) ? (string) $doc[$col] : '';
                                    $docUpdate[$col] = $newPrefix . substr( $oldVal, $offset );
                                }
                            }
                            elseif ( is_array( $fieldVal ) && isset( $fieldVal['__expr__'] ) )
                            {
                                $evaluated = self::evaluateIntExpression( $fieldVal['__expr__'], $doc );
                                if ( $evaluated === false )
                                {
                                    return $this->refused( 'expMongoDB::query could not evaluate '
                                        . var_export( $fieldVal['__expr__'], true ) . ' for column ' . $col );
                                }
                                $docUpdate[$col] = $evaluated;
                            }
                            elseif ( is_array( $fieldVal ) && isset( $fieldVal['$inc'] ) )
                            {
                                $docUpdate[$col] = ( (int) $doc[$col] ) + $fieldVal['$inc'];
                            }
                            elseif ( is_array( $fieldVal ) && isset( $fieldVal['$dec'] ) )
                            {
                                $docUpdate[$col] = ( (int) $doc[$col] ) - $fieldVal['$dec'];
                            }
                            else
                            {
                                $docUpdate[$col] = $fieldVal;
                            }
                        }
                        if ( $docUpdate )
                            $collection->updateOne( [ '_id' => $doc['_id'] ],
                                [ '$set' => self::toBsonSafe( $docUpdate ) ] );
                    }
                }
                else
                {
                    // Build standard $set / $inc updateMany
                    $setOp = [];
                    $incOp = [];
                    foreach ( $setFields as $col => $fieldVal )
                    {
                        if ( is_array( $fieldVal ) && isset( $fieldVal['$inc'] ) )
                            $incOp[$col] = $fieldVal['$inc'];
                        elseif ( is_array( $fieldVal ) && isset( $fieldVal['$dec'] ) )
                            $incOp[$col] = -$fieldVal['$dec'];
                        else
                            $setOp[$col] = $fieldVal;
                    }
                    $updateDoc = [];
                    if ( $setOp ) $updateDoc['$set'] = self::toBsonSafe( $setOp );
                    if ( $incOp ) $updateDoc['$inc'] = $incOp;
                    if ( $updateDoc )
                        $collection->updateMany( $filter, $updateDoc );
                }
            }
            catch ( Exception $e )
            {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::query UPDATE failed: ' . $e->getMessage() . ' SQL: ' . substr( $sql, 0, 200 ) );
                $this->writeFailed( $e );
                return false;
            }
            return true;
        }

        // --- INSERT INTO table ( cols ) VALUES ( ... ) [, ( ... ) ...] ---
        // The kernel writes these by hand, with the table and columns spread
        // over several lines and sometimes several value tuples at once - the
        // search engine and the object state links both do. query() had no
        // INSERT branch at all, so every one of them was logged as unhandled
        // and silently dropped, which is why objects failed to reach the
        // search index and no state links were ever written.
        // The pattern ends before the values: one that runs over them stops at pcre.backtrack_limit, which an INSERT of
        // about 220 kB reached, and nothing was written.
        if ( preg_match( '/^\s*INSERT\s+(?:IGNORE\s+)?INTO\s+([\w]+)\s*\(([^)]*)\)\s*VALUES\s*(?=\S)/i', $sql, $m ) )
        {
            $table = trim( $m[1] );
            $columns = array_map( 'trim', explode( ',', $m[2] ) );
            $tuples = self::splitSqlTuples( substr( $sql, strlen( $m[0] ) ) );

            if ( !$tuples )
            {
                return $this->refused( 'expMongoDB::query INSERT with no parsable values: ' . substr( $sql, 0, 200 ) );
            }

            $documents = array();
            foreach ( $tuples as $tuple )
            {
                $values = self::splitSqlList( $tuple );
                if ( count( $values ) !== count( $columns ) )
                {
                    return $this->refused( 'expMongoDB::query INSERT column/value count mismatch ('
                        . count( $columns ) . ' vs ' . count( $values ) . '): ' . substr( $sql, 0, 200 ) );
                }
                $document = array();
                foreach ( $columns as $index => $column )
                    $document[$column] = self::castSqlLiteralForColumn( $values[$index], $table, $column );
                $documents[] = $document;
            }

            try
            {
                $collection = $this->collection( $table );
                $documents = $this->applyAutoIncrementBatch( $table, $documents );
                $documents = expMongoDBTransaction::withDocumentId( 'insertMany', array( self::toBsonSafe( $documents ) ) )[0];
                if ( count( $documents ) === 1 )
                    $collection->insertOne( $documents[0] );
                else
                    $collection->insertMany( $documents );
            }
            catch ( Exception $e )
            {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::query INSERT failed: ' . $e->getMessage()
                    . ' SQL: ' . substr( $sql, 0, 200 ) );
                $this->writeFailed( $e );
                return false;
            }
            return true;
        }

        // --- INSERT INTO table ( cols ) SELECT col|literal, ... FROM source ---
        // eZContentObjectState::store() gives a new state of a group to every object at once this way (the
        // 6.0.15-review-hold upgrade step and every new state group): unhandled, no object got the state
        if ( preg_match( '/^\s*INSERT\s+INTO\s+(\w+)\s*\(([^)]*)\)\s*SELECT\s+(.+?)\s+FROM\s+(\w+)\s*;?\s*$/is', $sql, $m ) )
        {
            $plan = self::insertSelectPlan( array_map( 'trim', explode( ',', $m[2] ) ), self::splitSqlList( $m[3] ) );
            if ( $plan === false )
            {
                return $this->refused( 'expMongoDB::query INSERT ... SELECT with a select list it cannot copy: ' . substr( $sql, 0, 200 ) );
            }
            $table = trim( $m[1] );
            $project = array( '_id' => 0 );
            foreach ( $plan as $column => $source )
            {
                if ( $source['field'] !== null )
                    $project[$source['field']] = 1;
            }
            try
            {
                $rows = $this->aggregate( trim( $m[4] ), array( array( '$project' => $project ) ) );
                if ( $rows === false )
                    return false;
                $documents = array();
                foreach ( $rows as $row )
                {
                    $document = array();
                    foreach ( $plan as $column => $source )
                        $document[$column] = $source['field'] !== null
                            ? ( isset( $row[$source['field']] ) ? $row[$source['field']] : null )
                            : self::castSqlLiteralForColumn( $source['literal'], $table, $column );
                    $documents[] = $document;
                }
                if ( $documents )
                {
                    $collection = $this->collection( $table );
                    foreach ( array_chunk( $documents, 1000 ) as $chunk )
                        $collection->insertMany( expMongoDBTransaction::withDocumentId( 'insertMany', array( self::toBsonSafe( $this->applyAutoIncrementBatch( $table, $chunk ) ) ) )[0] );
                }
            }
            catch ( Exception $e )
            {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::query INSERT ... SELECT failed: ' . $e->getMessage() . ' SQL: ' . substr( $sql, 0, 200 ) );
                $this->writeFailed( $e );
                return false;
            }
            return true;
        }

        // --- DELETE FROM table WHERE conditions, and DELETE FROM table (the cleanup() of the kernel's classes) ---
        if ( preg_match( '/^\s*DELETE\s+FROM\s+(\w+)\s*;?\s*$/i', $sql, $m )
             || preg_match( '/^\s*DELETE\s+FROM\s+([\w]+)\s+WHERE\s+(.+)$/is', $sql, $m ) )
        {
            $table = trim( $m[1] );
            $all = !isset( $m[2] );
            $filter = $all ? array() : $this->parseWhereClause( trim( $m[2] ), $table );
            if ( $filter === false || ( !$all && empty( $filter ) ) )
            {
                return $this->refused( 'expMongoDB::query DELETE refused, its WHERE could not be translated: '
                    . substr( $sql, 0, 200 ) );
            }
            try
            {
                $this->collection( $table )->deleteMany( $filter );
            }
            catch ( Exception $e )
            {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::query DELETE failed: ' . $e->getMessage() );
                $this->writeFailed( $e );
                return false;
            }
            return true;
        }

        // --- UPDATE a alias INNER JOIN b alias ON a.x = b.y SET ... WHERE ... ---
        // eztags upgrades its rows this way. A join is two reads in MongoDB:
        // collect the joining values from the second collection, then update
        // the first where its own column is one of them.
        if ( preg_match( '/^\s*UPDATE\s+(\w+)\s+(\w+)\s+INNER\s+JOIN\s+(\w+)\s+(\w+)'
            . '\s+ON\s+(\w+)\.(\w+)\s*=\s*(\w+)\.(\w+)\s+SET\s+/i',
            $sql, $m ) && ( $clauses = self::splitSetAndWhere( $sql, strlen( $m[0] ) ) ) !== false )
        {
            $left = trim( $m[1] );
            $leftAlias = trim( $m[2] );
            $right = trim( $m[3] );
            $rightAlias = trim( $m[4] );
            $onLeft = array( trim( $m[5] ) => trim( $m[6] ) );
            $onRight = array( trim( $m[7] ) => trim( $m[8] ) );
            list( $setClause, $whereSql ) = $clauses;

            // The ON sides may be written either way round.
            $aliases = array( $leftAlias => $left, $rightAlias => $right );
            $joinColumns = $onLeft + $onRight;
            if ( count( $joinColumns ) !== 2
                || !isset( $joinColumns[$leftAlias] ) || !isset( $joinColumns[$rightAlias] ) )
            {
                return $this->refused( 'expMongoDB::query JOIN UPDATE refused, its ON clause does not '
                    . 'name both aliases: ' . substr( $sql, 0, 300 ) );
            }

            // Everything in SET must belong to the updated collection, and
            // everything in WHERE to the joined one, or the rewrite would not
            // mean the same thing.
            $setFields = array();
            foreach ( self::splitOutsideTexts( $setClause ) as $assignment )
            {
                if ( !preg_match( '/^\s*(\w+)\.(\w+)\s*=\s*(.+?)\s*$/s', $assignment, $am )
                    || $am[1] !== $leftAlias )
                {
                    return $this->refused( 'expMongoDB::query JOIN UPDATE refused, SET assigns outside '
                        . 'the updated table: ' . substr( $sql, 0, 300 ) );
                }
                $setFields[$am[2]] = self::castSqlLiteralForColumn( trim( $am[3] ), $left, $am[2] );
            }

            $joinedWhere = $this->parseWhereClause( self::withoutAlias( $whereSql, $rightAlias ), $right );
            if ( $joinedWhere === false || empty( $joinedWhere ) )
            {
                return $this->refused( 'expMongoDB::query JOIN UPDATE refused, its WHERE could not be '
                    . 'translated: ' . substr( $sql, 0, 300 ) );
            }

            try
            {
                $keys = array();
                $cursor = $this->collection( $right )->find(
                    $joinedWhere, array( 'projection' => array( $joinColumns[$rightAlias] => 1 ) ) );
                foreach ( $cursor as $row )
                {
                    if ( isset( $row[$joinColumns[$rightAlias]] ) )
                        $keys[] = $row[$joinColumns[$rightAlias]];
                }
                $keys = array_values( array_unique( $keys, SORT_REGULAR ) );
                if ( !$keys )
                    return true;

                $this->collection( $left )->updateMany(
                    array( $joinColumns[$leftAlias] => array( '$in' => $keys ) ),
                    array( '$set' => self::toBsonSafe( $setFields ) ) );
            }
            catch ( Exception $e )
            {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::query JOIN UPDATE failed: ' . $e->getMessage()
                    . ' SQL: ' . substr( $sql, 0, 300 ) );
                $this->writeFailed( $e );
                return false;
            }
            return true;
        }

        // --- TRUNCATE TABLE x --- empties the collection, keeps it in place.
        if ( preg_match( '/^\s*TRUNCATE\s+(?:TABLE\s+)?(\w+)\s*;?\s*$/i', $sql, $m ) )
        {
            try
            {
                $this->collection( trim( $m[1] ) )->deleteMany( array() );
            }
            catch ( Exception $e )
            {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::query TRUNCATE failed: ' . $e->getMessage()
                    . ' SQL: ' . substr( $sql, 0, 300 ) );
                $this->writeFailed( $e );
                return false;
            }
            return true;
        }

        // --- DROP TABLE [IF EXISTS] x --- dropping an absent collection is
        // not an error in MongoDB, so IF EXISTS needs no special case.
        if ( preg_match( '/^\s*DROP\s+TABLE\s+(?:IF\s+EXISTS\s+)?(\w+)\s*;?\s*$/i', $sql, $m ) )
        {
            try
            {
                $this->collection( trim( $m[1] ) )->drop();
            }
            catch ( Exception $e )
            {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::query DROP TABLE failed: ' . $e->getMessage()
                    . ' SQL: ' . substr( $sql, 0, 300 ) );
                $this->writeFailed( $e );
                return false;
            }
            return true;
        }

        // --- CREATE TABLE [IF NOT EXISTS] x ( ... ) --- MongoDB creates a
        // collection on first write, so the statement exists here for its
        // indexes. Without a PRIMARY index autoIncrementField() has no key to
        // read and generated ids come back empty; without the UNIQUE ones
        // nothing stops a duplicate. Extensions that build a table at runtime
        // used to get the unhandled-SQL path instead, which returned false and
        // left them writing into a collection that was never prepared.
        if ( preg_match( '/^\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`"]?(\w+)[`"]?\s*\((.*)\)[^)]*$/is', $sql, $m ) )
        {
            $tableName = trim( $m[1] );
            try
            {
                $collection = $this->collection( $tableName );
                $nullable = self::parseCreateTableNullable( $m[2] );
                foreach ( self::parseCreateTableIndexes( $m[2] ) as $indexName => $index )
                {
                    $keyDoc = array();
                    foreach ( $index['fields'] as $fieldName )
                        $keyDoc[$fieldName] = 1;

                    $options = array( 'name' => $indexName );
                    if ( $index['unique'] )
                        $options['unique'] = true;

                    // Re-issuing an identical index is a no-op in MongoDB, which
                    // is what IF NOT EXISTS has to mean here.
                    $this->createTableIndex( $collection, $keyDoc, $options, $nullable );
                }
                // A database whose sort needs an index on the field (Cosmos DB): one per column
                foreach ( self::sortIndexes( $this->wireProfile(), self::parseCreateTableColumns( $m[2] ),
                                             self::parseCreateTableIndexes( $m[2] ) ) as $indexName => $keyDoc )
                    $collection->createIndex( $keyDoc, array( 'name' => $indexName ) );
            }
            catch ( Exception $e )
            {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::query CREATE TABLE failed: ' . $e->getMessage()
                    . ' SQL: ' . substr( $sql, 0, 300 ) );
                $this->writeFailed( $e );
                return false;
            }
            $this->AutoIncrementFields = array();
            return true;
        }

        // --- SET <session variable> = ... --- MySQL session settings such as
        // FOREIGN_KEY_CHECKS and NAMES. MongoDB enforces no foreign keys and
        // speaks only UTF-8, so there is nothing to apply and nothing lost.
        if ( preg_match( '/^\s*SET\s+(?:SESSION\s+|GLOBAL\s+)?(?:FOREIGN_KEY_CHECKS|NAMES|'
            . 'CHARACTER\s+SET|AUTOCOMMIT|SQL_MODE|UNIQUE_CHECKS)\b/i', $sql ) )
        {
            return true;
        }

        return $this->refused( 'expMongoDB::query unhandled SQL: ' . substr( $sql, 0, 300 ) );
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $dbName = $this->DB;
        $sql = trim( $sql );
        // as in query(): errorMessage() describes this statement
        $this->setError();
        $this->traceStatement( 'arrayQuery: ' . $sql );
        // The patterns below run over the whole statement and would stop at pcre.backtrack_limit, from about 225 kB on
        $longValues = array();
        $shortSQL = strlen( $sql ) > 50000 ? self::shortenLongValues( $sql, $longValues ) : $sql;

        // --- SELECT col[, col...] FROM single_table [[AS] alias] WHERE conditions [ORDER BY ...] [LIMIT n] ---
        // Only handle single-table, no JOINs, no sub-queries
        if ( preg_match( '/^\s*SELECT\s+(?:DISTINCT\s+)?(.+?)\s+FROM\s+([\w]+)'
                . '(?:\s+(?:AS\s+)?(?!' . self::NOT_AN_ALIAS . ')(\w+))?\s*'
                . '(?:WHERE\s+(.+?))?(?:\s+ORDER\s+BY\s+(.+?))?'
                . '(?:\s+LIMIT\s+(\d+)(?:\s*,\s*(\d+))?)?\s*$/is', $shortSQL, $m )
             && strpos( $m[2], ',' ) === false     // single table only
             && !preg_match( '/\sFROM\s/i', $m[1] ) // "SELECT id FROM a UNION SELECT id FROM b" is two of them
             && stripos( $shortSQL, ' GROUP BY ' ) === false )
        {
            if ( $longValues )
            {
                foreach ( $m as $index => $part )
                    $m[$index] = strtr( $part, $longValues );
            }
            $selectClause = trim( $m[1] );
            $table        = trim( $m[2] );
            $tableAlias   = isset( $m[3] ) && $m[3] !== '' ? trim( $m[3] ) : null;
            $whereSql     = isset( $m[4] ) ? trim( $m[4] ) : '';
            $orderBySql   = isset( $m[5] ) ? trim( $m[5] ) : '';
            $limitSql     = isset( $m[6] ) && $m[6] !== '' ? (int)$m[6] : 0;
            $limitOffset  = isset( $m[7] ) && $m[7] !== '' ? (int)$m[7] : 0;

            // "LIMIT offset, count" puts the offset first.
            if ( $limitOffset > 0 )
            {
                $skipRows = $limitSql;
                $limitSql = $limitOffset;
            }
            else
            {
                $skipRows = 0;
            }

            // An aggregate select - the existence checks and the counters -
            // has to be answered by a $group, not by handing back documents
            // that carry no such column.
            $aggregates = self::parseSelectAggregates( $selectClause );
            if ( $aggregates !== false )
            {
                $filter = $whereSql !== '' ? $this->parseWhereClause( $whereSql, $table, $tableAlias ) : array();
                if ( $filter === false )
                {
                    $rows = $this->sqlFallback( $sql, $params, $handled );
                    if ( $handled )
                        return $rows;
                    return $this->refused( 'expMongoDB::arrayQuery aggregate refused, its WHERE could not '
                        . 'be translated: ' . substr( $sql, 0, 200 ) );
                }
                return $this->runAggregateSelect( $table, $filter, $aggregates, $sql );
            }

            // Build projection from SELECT list (skip * and COUNT(*))
            $projection = [ '_id' => 0 ];
            // "column AS name": the column is projected and the row answers to the name, as on the SQL engines
            // (the projection used to ask for a field called "column AS name", so the row came back without it)
            $aliases = array();
            $selectedColumns = array();
            if ( $selectClause !== '*' && stripos( $selectClause, 'COUNT(' ) === false )
            {
                foreach ( preg_split( '/\s*,\s*/', $selectClause ) as $col )
                {
                    $col = trim( $col );
                    $alias = null;
                    if ( preg_match( '/^([\w.]+)\s+AS\s+(\w+)$/i', $col, $am ) )
                    {
                        $col = $am[1];
                        $alias = $am[2];
                    }
                    // strip table.col prefix if present
                    if ( strpos( $col, '.' ) !== false )
                        $col = substr( $col, strrpos( $col, '.' ) + 1 );
                    if ( $col !== '' )
                        $projection[$col] = 1;
                    if ( $alias !== null && $col !== '' && $alias !== $col )
                        $aliases[$alias] = $col;
                    else if ( $col !== '' )
                        $selectedColumns[] = $col;
                }
            }
            else
            {
                $projection = []; // no projection = all fields
            }

            $filter = $whereSql !== '' ? $this->parseWhereClause( $whereSql, $table, $tableAlias ) : array();
            if ( $filter === false )
            {
                $rows = $this->sqlFallback( $sql, $params, $handled );
                if ( $handled )
                    return $rows;
                // Returning every document would render one page's content on
                // another, which is exactly what the old silent-drop did.
                return $this->refused( 'expMongoDB::query SELECT refused, its WHERE could not be translated: '
                    . substr( $sql, 0, 200 ) );
            }

            // Pagination from $params
            $options = [];
            if ( !empty( $projection ) )
                $options['projection'] = $projection;
            if ( isset( $params['limit'] ) && $params['limit'] > 0 )
                $options['limit'] = (int) $params['limit'];
            if ( isset( $params['offset'] ) && $params['offset'] > 0 )
                $options['skip'] = (int) $params['offset'];

            // ORDER BY and LIMIT used to be matched and thrown away, so
            // "ORDER BY node_id ASC LIMIT 1" returned whichever row the
            // collection happened to yield first.
            if ( $orderBySql !== '' )
            {
                $sort = array();
                foreach ( explode( ',', $orderBySql ) as $term )
                {
                    $term = trim( $term );
                    if ( $term === '' )
                        continue;
                    $parts = preg_split( '/\s+/', $term );
                    $field = $parts[0];
                    if ( strpos( $field, '.' ) !== false )
                        $field = substr( $field, strrpos( $field, '.' ) + 1 );
                    if ( isset( $aliases[$field] ) )
                        $field = $aliases[$field];
                    $sort[$field] = ( isset( $parts[1] ) && strtoupper( $parts[1] ) === 'DESC' ) ? -1 : 1;
                }
                if ( $sort )
                    $options['sort'] = $sort;
            }
            if ( $limitSql > 0 && !isset( $options['limit'] ) )
                $options['limit'] = $limitSql;
            if ( $skipRows > 0 && !isset( $options['skip'] ) )
                $options['skip'] = $skipRows;

            // DISTINCT: each combination of the columns once, and the limit counts those
            $distinct = $projection && preg_match( '/^\s*SELECT\s+DISTINCT\s/i', $sql ) ? $options : false;
            if ( $distinct )
                unset( $options['limit'], $options['skip'] );

            // A named column the document lacks reads as the SQL engines read it: the declared default of a NOT
            // NULL column (a document older than the column), else NULL. Without it the row had no such key.
            $missing = array();
            $columns = $projection ? self::declaredColumns( $table ) : array();
            foreach ( array_keys( $projection ) as $column )
            {
                if ( $column === '_id' )
                    continue;
                if ( !isset( $columns[$column] ) )
                    continue;
                $default = self::declaredDefault( $table, $column );
                $missing[$column] = $default === null ? null : $default[0];
            }

            $result = [];
            try {
                $cursor = $this->collection( $table )->find( $filter, $options );
                foreach ( $cursor as $doc )
                {
                    $row = $doc->getArrayCopy();
                    foreach ( $missing as $column => $default )
                    {
                        if ( !array_key_exists( $column, $row ) )
                            $row[$column] = $default;
                    }
                    foreach ( $aliases as $alias => $column )
                    {
                        $row[$alias] = array_key_exists( $column, $row ) ? $row[$column] : null;
                        if ( !in_array( $column, $selectedColumns, true ) )
                            unset( $row[$column] );
                    }
                    $result[] = $row;
                }
            } catch ( Exception $e ) {
                $this->recordDriverError( $e );
                $this->logError( 'expMongoDB::arrayQuery SELECT failed: ' . $e->getMessage() . ' SQL: ' . substr( $sql, 0, 200 ) );
                return false; // no rows, or only some of them: never to be taken for the answer
            }
            if ( $distinct )
            {
                $different = array();
                foreach ( $result as $row )
                {
                    $values = $row;
                    ksort( $values );
                    $different += array( serialize( $values ) => $row );
                }
                $result = array_slice( array_values( $different ), $distinct['skip'] ?? 0, $distinct['limit'] ?? null );
            }
            return $result;
        }

        // Multi-table SQL (JOIN, GROUP BY, UNION, sub-selects ...): answered by the SQL fallback when it is on.
        $rows = $this->sqlFallback( $sql, $params, $handled );
        if ( $handled || $rows === false )
            return $rows;

        // Cannot translate arbitrary multi-table SQL to MongoDB. Log caller info.
        $trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 5 );
        // Find the first frame outside this file
        $caller = '';
        foreach ( $trace as $frame )
        {
            $file = isset( $frame['file'] ) ? $frame['file'] : '';
            if ( strpos( $file, 'expmongodb.php' ) !== false ) continue;
            $root  = rtrim( class_exists( 'eZSys' ) ? (string)eZSys::rootDir() : (string)getcwd(), '/' ) . '/';
            if ( $root !== '/' && strpos( $file, $root ) === 0 )
                $file = substr( $file, strlen( $root ) );
            $line  = isset( $frame['line'] ) ? $frame['line'] : '?';
            $func  = ( isset( $frame['class'] ) ? $frame['class'] . '::' : '' ) . ( isset( $frame['function'] ) ? $frame['function'] : '' );
            $caller = "$file:$line ($func)";
            break;
        }
        // Extract tables referenced in the SQL for a concise label
        $tables = '';
        if ( preg_match( '/\bFROM\s+([\w, ]+?)(?:\s+WHERE|\s+ORDER|\s+GROUP|\s+LIMIT|$)/is', $sql, $m ) )
            $tables = trim( preg_replace( '/\s+/', ' ', $m[1] ) );
        $label = "MONGO TODO arrayQuery: tables=[$tables] caller=$caller";
        eZDebug::writeWarning( $label, 'expMongoDB' );
        if ( $this->OutputSQL )
        {
            eZDebug::accumulatorStart( 'mongodb_query', 'MongoDB Total', 'MongoDB queries' );
            $this->startTimer();
        }
        $result = [];
        if ( $this->OutputSQL )
        {
            $this->endTimer();
            $this->reportQuery( __CLASS__, $label, 0, $this->timeTaken() );
            eZDebug::accumulatorStop( 'mongodb_query' );
        }
        return $result;
    }

    /** @var SQLite3|null the in-memory database of sqlFallback(); null: not opened, or dropped after a write */
    protected $FallbackDB = null;

    /** @var array table => true, the collections copied into $FallbackDB */
    protected $FallbackTables = array();

    /** @var float when $FallbackDB was opened (microtime) */
    protected $FallbackStamp = 0.0;

    /** @var array|null collection name => index, read once per copy of the fallback database */
    protected $FallbackCollections = null;

    /** @var array|null the fallback settings, read once: array( enabled, max rows, seconds a copy is kept ) */
    protected static $FallbackSettings = null;

    /**
     * Forgets the collections copied for sqlFallback(). Every write through this adapter calls it, so a
     * SELECT after a write never reads the copy made before it.
     */
    function fallbackInvalidate()
    {
        if ( $this->FallbackDB !== null )
        {
            $this->FallbackDB->close();
            $this->FallbackDB = null;
        }
        $this->FallbackTables = array();
        $this->FallbackCollections = null;
    }

    /**
     * The fallback settings: site.ini [DatabaseSettings] MongoSQLFallback (enabled), MongoSQLFallbackMaxRows
     * (200000, a larger collection is refused as before) and MongoSQLFallbackLifetime (2 seconds: how long
     * the copy of a collection answers further statements when no write came in between).
     *
     * @return array
     */
    static function fallbackSettings()
    {
        if ( self::$FallbackSettings === null )
        {
            $settings = array( true, 200000, 2.0 );
            if ( class_exists( 'eZINI' ) )
            {
                $ini = eZINI::instance();
                if ( $ini->hasVariable( 'DatabaseSettings', 'MongoSQLFallback' ) )
                    $settings[0] = $ini->variable( 'DatabaseSettings', 'MongoSQLFallback' ) !== 'disabled';
                if ( $ini->hasVariable( 'DatabaseSettings', 'MongoSQLFallbackMaxRows' ) )
                    $settings[1] = max( 1, (int)$ini->variable( 'DatabaseSettings', 'MongoSQLFallbackMaxRows' ) );
                if ( $ini->hasVariable( 'DatabaseSettings', 'MongoSQLFallbackLifetime' ) )
                    $settings[2] = max( 0.0, (float)$ini->variable( 'DatabaseSettings', 'MongoSQLFallbackLifetime' ) );
            }
            self::$FallbackSettings = $settings;
        }
        return self::$FallbackSettings;
    }

    /**
     * Whether SQL the adapter cannot translate is answered (the SQL fallback is on and PHP has sqlite3): code that
     * switched a feature off on MongoDB because its SQL came back empty asks this instead.
     *
     * @return bool
     */
    static function sqlFallbackAvailable()
    {
        $settings = self::fallbackSettings();
        return $settings[0] && class_exists( 'SQLite3' );
    }

    /**
     * Answers a SELECT this adapter cannot translate into MongoDB operations - joins, GROUP BY with HAVING,
     * UNION, DISTINCT over several tables, sub-selects - with the SQL itself: the collections it names are
     * copied into an in-memory SQLite database, typed by the .dba schema, and the statement runs there.
     *
     * The answer is the one the SQL engines give, where the adapter used to return an empty result (and code
     * reading the empty result as "nothing there" went wrong quietly). The cost is reading every document of
     * the collections involved, so the copy is kept for further statements until the next write through
     * this adapter or for MongoSQLFallbackLifetime seconds; a collection larger than MongoSQLFallbackMaxRows
     * is not copied and the statement is refused: false, never an empty list, and errorMessage() says why.
     *
     * With $params['rows'] the statement runs on a copy of its own that holds only the rows it needs, see
     * sqlOnNeededRows(); that limit counts those rows then.
     *
     * @param string $sql
     * @param array $params arrayQuery() parameters (limit, offset, column, rows)
     * @param bool $handled set to true when the fallback answered (the result may be empty)
     * @return array|false false when the statement could not be read; an empty array with $handled false when the
     *                     fallback is switched off
     */
    function sqlFallback( $sql, $params, &$handled )
    {
        $handled = false;
        list( $enabled, $maxRows, $lifetime ) = self::fallbackSettings();
        if ( !$enabled || !class_exists( 'SQLite3' ) || !preg_match( '/^\(?\s*SELECT\b/i', $sql ) )
            return array();
        if ( !empty( $params['rows'] ) )
            return $this->sqlOnNeededRows( $sql, $params, $handled, $maxRows );

        $now = microtime( true );
        if ( $this->FallbackDB !== null && $now - $this->FallbackStamp > $lifetime )
            $this->fallbackInvalidate();
        if ( $this->FallbackDB === null )
        {
            try
            {
                $this->FallbackDB = self::openFallbackDatabase();
            }
            catch ( Exception $e )
            {
                return $this->refused( 'expMongoDB::sqlFallback could not open SQLite: ' . $e->getMessage() );
            }
            $this->FallbackTables = array();
            $this->FallbackStamp = $now;
        }

        if ( $this->FallbackCollections === null )
            $this->FallbackCollections = array_flip( $this->listCollectionNames() );
        $collections = $this->FallbackCollections;
        foreach ( self::fallbackTableNames( $sql ) as $table )
        {
            if ( isset( $this->FallbackTables[$table] ) )
                continue;
            if ( !isset( $collections[$table] ) && !self::declaredColumns( $table ) )
                continue;   // an alias, a derived table's name, or a table neither stored nor declared
            if ( !$this->copyCollectionToFallback( $this->FallbackDB, $table, isset( $collections[$table] ), $maxRows ) )
                return false;
            $this->FallbackTables[$table] = true;
        }
        return $this->fallbackAnswer( $this->FallbackDB, $sql, $params, $handled );
    }

    /**
     * Runs a statement on a copy that holds only the rows it needs, so that it is answered also where a collection
     * is larger than MongoSQLFallbackMaxRows. The copy is made for this statement and never used for another one.
     *
     * $params['rows'] lists the rows, one step after the other. Each step reads from one table and may use what an
     * earlier one read:
     *   array( 'table'  => 'ezcontentobject_attribute',
     *          'match'  => array( 'contentclassattribute_id' => 12 ),       a value, or a list of them
     *          'begins' => array( 'keyword' => 'ski' ),                     the beginning of a text, in any case
     *          'in'     => array( 'id', 'ezkeyword_attribute_link', 'objectattribute_id' ) )
     * 'in': the column has a value that the named column of that table has in the rows read so far. Two steps may
     * read from the same table, each row is there once. A step may read more rows than the statement needs, never
     * fewer: the statement still applies all its conditions. A step for a table the statement does not name is left
     * out, and a table without a step is copied whole. Only the columns the statement names are copied, so long
     * texts stay where they are.
     *
     * @param string $sql
     * @param array $params
     * @param bool $handled
     * @param int $maxRows the most rows of one table
     * @return array|false
     */
    protected function sqlOnNeededRows( $sql, $params, &$handled, $maxRows )
    {
        try
        {
            $db = self::openFallbackDatabase();
        }
        catch ( Exception $e )
        {
            return $this->refused( 'expMongoDB::sqlFallback could not open SQLite: ' . $e->getMessage() );
        }
        if ( $this->FallbackCollections === null )
            $this->FallbackCollections = array_flip( $this->listCollectionNames() );
        $collections = $this->FallbackCollections;
        $tables = self::fallbackTableNames( $sql );
        preg_match_all( '/\w+/', $sql, $words );
        $words = preg_match( '/(?:\bSELECT|\bDISTINCT|,|\.)\s*\*/i', $sql ) ? array() : array_flip( $words[0] );
        foreach ( $words ? $params['rows'] : array() as $step )
        {
            if ( isset( $step['in'] ) )
                $words[$step['in'][2]] = true; // the next step reads it, also where the statement does not name it
        }

        $documents = array();
        $columns = array();
        foreach ( $params['rows'] as $step )
        {
            $table = $step['table'];
            if ( !in_array( $table, $tables, true ) )
                continue;
            // without the rows of that table the step would read none, and the answer would be short
            if ( isset( $step['in'] ) && !isset( $documents[$step['in'][1]] ) )
                return $this->refused( "expMongoDB::sqlFallback refused: the rows of $table depend on " . $step['in'][1]
                    . ', which the statement does not name or a later step reads' );
            if ( !isset( $documents[$table] ) )
            {
                $documents[$table] = array();
                $columns[$table] = $words ? array_keys( array_intersect_key( self::declaredColumns( $table ), $words ) ) : array();
            }
            if ( isset( $collections[$table] ) && !$this->readNeededRows( $step, $documents, $columns[$table], $maxRows ) )
                return false;
        }
        foreach ( $tables as $table )
        {
            if ( isset( $documents[$table] ) )
            {
                if ( !$this->fillFallbackTable( $db, $table, $documents[$table], $columns[$table] ) )
                    return false;
                unset( $documents[$table] );
            }
            else if ( ( isset( $collections[$table] ) || self::declaredColumns( $table ) )
                      && !$this->copyCollectionToFallback( $db, $table, isset( $collections[$table] ), $maxRows ) )
                return false;
        }
        $rows = $this->fallbackAnswer( $db, $sql, $params, $handled );
        $db->close();
        return $rows;
    }

    /**
     * Reads the rows of one step of sqlOnNeededRows().
     *
     * @param array $step
     * @param array $documents table => rows read so far, by their _id
     * @param string[] $columns the columns to read, none for all
     * @param int $maxRows
     * @return bool false when there are too many of them or they could not be read
     */
    private function readNeededRows( array $step, array &$documents, array $columns, $maxRows )
    {
        $table = $step['table'];
        $numeric = self::numericColumns( $table );
        $typed = function ( $column, $values ) use ( $numeric )
        {
            $type = isset( $numeric[$column] ) ? $numeric[$column] : '';
            return array_map( $type === 'int' ? 'intval' : ( $type === '' ? 'strval' : 'floatval' ), array_values( $values ) );
        };
        $filter = array();
        foreach ( isset( $step['match'] ) ? $step['match'] : array() as $column => $value )
            $filter[$column] = array( '$in' => $typed( $column, (array)$value ) );
        foreach ( isset( $step['begins'] ) ? $step['begins'] : array() as $column => $text )
        {
            if ( (string)$text !== '' )
                $filter[$column] = new MongoDB\BSON\Regex( '^' . preg_quote( $text ), 'i' );
        }
        $filters = array( $filter );
        if ( isset( $step['in'] ) )
        {
            list( $column, $source, $sourceColumn ) = $step['in'];
            $values = array();
            foreach ( isset( $documents[$source] ) ? $documents[$source] : array() as $row )
            {
                if ( isset( $row[$sourceColumn] ) )
                    $values[(string)$row[$sourceColumn]] = true;
            }
            $filters = array();
            foreach ( array_chunk( $typed( $column, array_keys( $values ) ), 10000 ) as $chunk )
                $filters[] = array( '$and' => array( (object)$filter, array( $column => array( '$in' => $chunk ) ) ) );
        }
        $options = $columns ? array( 'projection' => array_fill_keys( $columns, 1 ) ) : array();
        try
        {
            $collection = $this->collection( $table );
            self::profileStatement( 'fallback copy' );
            foreach ( $filters as $filter )
            {
                foreach ( $collection->find( $filter, $options ) as $document )
                {
                    $row = self::fallbackRow( $document );
                    $id = $row['_id'];
                    unset( $row['_id'] );
                    $documents[$table][$id] = $row;
                    if ( count( $documents[$table] ) > $maxRows )
                        return $this->refused( "expMongoDB::sqlFallback refused: the statement needs more than "
                            . "MongoSQLFallbackMaxRows ($maxRows) documents of $table" );
                }
            }
        }
        catch ( Exception $e )
        {
            return $this->refused( 'expMongoDB::sqlFallback could not read ' . $table . ': ' . $e->getMessage() );
        }
        return true;
    }

    /**
     * Runs a statement on the copied tables.
     *
     * @param SQLite3 $db
     * @param string $sql
     * @param array $params arrayQuery() parameters (limit, offset, column)
     * @param bool $handled set to true, also when SQLite refuses the statement
     * @return array|false
     */
    private function fallbackAnswer( $db, $sql, $params, &$handled )
    {
        $lite = self::fallbackDialect( $sql );
        $limit = isset( $params['limit'] ) ? (int)$params['limit'] : 0;
        $offset = isset( $params['offset'] ) ? (int)$params['offset'] : 0;
        if ( $limit > 0 || $offset > 0 )
            $lite = 'SELECT * FROM ( ' . $lite . ' ) LIMIT ' . ( $limit > 0 ? $limit : -1 ) . ' OFFSET ' . $offset;

        $this->traceStatement( 'sqlFallback: ' . $lite );
        self::profileStatement( 'fallback' );
        $handled = true;
        try
        {
            $result = $db->query( $lite );
        }
        catch ( Exception $e )
        {
            $this->refused( 'expMongoDB::sqlFallback SQLite refused the statement (' . $e->getMessage()
                . '): ' . substr( $sql, 0, 300 ) );
            // MongoDB makes a collection at its first row: a table that is not there has no rows yet
            return strpos( $e->getMessage(), 'no such table' ) !== false ? array() : false;
        }
        $rows = array();
        $column = isset( $params['column'] ) ? $params['column'] : false;
        while ( $row = $result->fetchArray( SQLITE3_ASSOC ) )
        {
            if ( $column !== false && $column !== null && $column !== '' )
            {
                if ( is_int( $column ) )
                {
                    $values = array_values( $row );
                    $rows[] = isset( $values[$column] ) ? $values[$column] : null;
                }
                else
                    $rows[] = array_key_exists( $column, $row ) ? $row[$column] : null;
            }
            else
                $rows[] = $row;
        }
        $result->finalize();
        return $rows;
    }

    /**
     * An UPDATE whose SET computes values with SQL functions - the node move's
     * "path_string = CONCAT( '/1/2/45/', SUBSTRING( path_string FROM 13 ) )", for one - is done with the SQL
     * fallback: the matching documents are read from MongoDB, the SET expressions are evaluated for each of them
     * by SQLite, and each document gets its new values. The adapter's own SET translation knew CONCAT only in a
     * simple form, so a moved node kept its old path, its subtree vanished from fetches and it lost its URL alias.
     *
     * @param string $table
     * @param string $setClause
     * @param string $whereSql
     * @param bool $handled set to true when this did the update (or refused it)
     * @return bool
     */
    protected function fallbackUpdate( $table, $setClause, $whereSql, &$handled )
    {
        $handled = false;
        if ( !preg_match( '/\b(concat|concat_ws|substring|substr|replace|lower|upper|lcase|ucase|trim|ltrim|rtrim|coalesce|ifnull|if|cast|length|char_length|md5|left|right)\s*\(/i', eZSQLite3DB::blankLiterals( $setClause ) )
             || !self::sqlFallbackAvailable() )
            return false;

        $assignments = array();
        foreach ( self::splitSqlList( $setClause ) as $part )
        {
            if ( !preg_match( '/^\s*(?:\w+\.)?(\w+)\s*=\s*(.+)$/s', $part, $am ) )
                return false;
            $assignments[$am[1]] = trim( $am[2] );
        }
        $filter = $this->parseWhereClause( $whereSql, $table );
        if ( $filter === false )
            return false;
        $handled = true;

        try
        {
            $collection = $this->collection( $table );
            $documents = array();
            foreach ( $collection->find( $filter ) as $document )
                $documents[] = $document;
            if ( !$documents )
                return true;

            $db = self::openFallbackDatabase();
            $numeric = self::numericColumns( $table );
            $columns = array();
            $rows = array();
            $ids = array();
            foreach ( $documents as $index => $document )
            {
                $raw = is_object( $document ) && method_exists( $document, 'getArrayCopy' ) ? $document->getArrayCopy() : (array)$document;
                $ids[$index] = $raw['_id'];
                $row = self::fallbackRow( $raw );
                unset( $row['_id'] );
                $rows[$index] = $row;
                foreach ( $row as $column => $value )
                    $columns[$column] = true;
            }
            foreach ( array_keys( self::declaredColumns( $table ) ) as $column )
                $columns[$column] = true;
            $names = array_keys( $columns );
            $definitions = array( '"__row" INTEGER' );
            foreach ( $names as $column )
                $definitions[] = '"' . str_replace( '"', '""', $column ) . '"'
                    . ( isset( $numeric[$column] ) ? ( $numeric[$column] === 'int' ? ' INTEGER' : ' REAL' ) : ' TEXT' );
            $db->exec( 'CREATE TABLE "' . $table . '" ( ' . implode( ', ', $definitions ) . ' )' );
            $insert = $db->prepare( 'INSERT INTO "' . $table . '" VALUES ( ' . implode( ', ', array_fill( 0, count( $names ) + 1, '?' ) ) . ' )' );
            foreach ( $rows as $index => $row )
            {
                $insert->bindValue( 1, $index, SQLITE3_INTEGER );
                foreach ( $names as $position => $column )
                {
                    $value = array_key_exists( $column, $row ) ? $row[$column] : null;
                    $insert->bindValue( $position + 2, $value, $value === null ? SQLITE3_NULL
                        : ( is_int( $value ) ? SQLITE3_INTEGER : ( is_float( $value ) ? SQLITE3_FLOAT : SQLITE3_TEXT ) ) );
                }
                $insert->execute();
                $insert->reset();
            }
            $select = array( '"__row"' );
            foreach ( $assignments as $column => $expression )
                $select[] = self::fallbackDialect( $expression ) . ' AS "' . $column . '"';
            $result = $db->query( 'SELECT ' . implode( ', ', $select ) . ' FROM "' . $table . '"' );
            while ( $values = $result->fetchArray( SQLITE3_ASSOC ) )
            {
                $index = (int)$values['__row'];
                unset( $values['__row'] );
                foreach ( $values as $column => $value )
                {
                    if ( isset( $numeric[$column] ) && $value !== null )
                        $values[$column] = $numeric[$column] === 'int' ? (int)$value : (float)$value;
                }
                $collection->updateOne( array( '_id' => $ids[$index] ), array( '$set' => $values ) );
            }
            $db->close();
        }
        catch ( Exception $e )
        {
            $this->logError( 'expMongoDB::fallbackUpdate ' . $table . ' failed: ' . $e->getMessage() );
            $this->writeFailed( $e );
            return false;
        }
        return true;
    }

    /**
     * An in-memory SQLite database with the MySQL functions the kernel's SQL uses.
     *
     * @return SQLite3
     */
    static function openFallbackDatabase()
    {
        $db = new SQLite3( ':memory:' );
        $db->enableExceptions( true );
        $db->exec( 'PRAGMA journal_mode = OFF; PRAGMA synchronous = OFF; PRAGMA case_sensitive_like = OFF' );
        $db->createFunction( 'CONCAT', function () { return implode( '', array_map( 'strval', func_get_args() ) ); } );
        $db->createFunction( 'CONCAT_WS', function ()
        {
            $args = func_get_args();
            $separator = (string)array_shift( $args );
            return implode( $separator, array_map( 'strval', array_filter( $args, function ( $v ) { return $v !== null; } ) ) );
        } );
        $db->createFunction( 'MD5', function ( $value ) { return md5( (string)$value ); }, 1 );
        $db->createFunction( 'MOD', function ( $a, $b ) { return (int)$b === 0 ? null : (int)$a % (int)$b; }, 2 );
        $db->createFunction( 'FIND_IN_SET', function ( $needle, $list )
        {
            $position = array_search( (string)$needle, explode( ',', (string)$list ), true );
            return $position === false ? 0 : $position + 1;
        }, 2 );
        $db->createFunction( 'UNIX_TIMESTAMP', function () { return time(); }, 0 );
        $db->createFunction( 'NOW', function () { return date( 'Y-m-d H:i:s' ); }, 0 );
        $db->createFunction( 'GREATEST', function () { return max( func_get_args() ); } );
        $db->createFunction( 'LEAST', function () { return min( func_get_args() ); } );
        $step = function ( $operator )
        {
            return function ( $context, $rowNumber, $value ) use ( $operator )
            {
                if ( $value === null )
                    return $context;
                if ( $context === null )
                    return (int)$value;
                return $operator === '|' ? ( $context | (int)$value ) : ( $context & (int)$value );
            };
        };
        $final = function ( $context ) { return $context === null ? 0 : $context; };
        $db->createAggregate( 'BIT_OR', $step( '|' ), $final, 1 );
        $db->createAggregate( 'BIT_AND', $step( '&' ), $final, 1 );
        return $db;
    }

    /**
     * The table names a statement reads: after FROM and JOIN, and every entry of a comma list after FROM.
     *
     * @param string $sql
     * @return string[]
     */
    static function fallbackTableNames( $sql )
    {
        $names = array();
        if ( preg_match_all( '/\b(?:FROM|JOIN)\s+`?([A-Za-z_]\w*)`?/i', $sql, $m ) )
            $names = $m[1];
        if ( preg_match_all( '/\bFROM\s+([A-Za-z_`][^()]*?)(?=\s+(?:WHERE|ORDER|GROUP|LIMIT|HAVING|UNION|INNER|LEFT|RIGHT|CROSS|JOIN|STRAIGHT_JOIN)\b|\)|;|$)/is', $sql, $m ) )
        {
            foreach ( $m[1] as $list )
            {
                foreach ( explode( ',', $list ) as $entry )
                {
                    if ( preg_match( '/^\s*`?([A-Za-z_]\w*)`?/', $entry, $e ) )
                        $names[] = $e[1];
                }
            }
        }
        $names = array_unique( $names );
        return array_values( array_filter( $names, function ( $name )
        {
            return !in_array( strtoupper( $name ), array( 'SELECT', 'DUAL' ), true );
        } ) );
    }

    /**
     * Copies one collection into the fallback database as a table typed by the .dba schema (INTEGER and REAL
     * columns compare with quoted numbers as the SQL engines do), with every field a document carries.
     *
     * @param SQLite3 $db
     * @param string $table
     * @param bool $exists whether the collection exists (a declared table without one is created empty)
     * @param int $maxRows
     * @return bool false when the collection is too large or could not be read (logged)
     */
    protected function copyCollectionToFallback( $db, $table, $exists, $maxRows )
    {
        $documents = array();
        if ( $exists )
        {
            try
            {
                $collection = $this->collection( $table );
                // counted, and no further than needed; estimatedDocumentCount() answers from statistics, which can be wrong
                if ( $collection->countDocuments( array(), array( 'limit' => $maxRows + 1 ) ) > $maxRows )
                    return $this->refused( "expMongoDB::sqlFallback refused: $table holds more than MongoSQLFallbackMaxRows ($maxRows) documents" );
                self::profileStatement( 'fallback copy' );
                foreach ( $collection->find( array(), array( 'projection' => array( '_id' => 0 ) ) ) as $document )
                    $documents[] = self::fallbackRow( $document );
            }
            catch ( Exception $e )
            {
                return $this->refused( 'expMongoDB::sqlFallback could not read ' . $table . ': ' . $e->getMessage() );
            }
        }
        return $this->fillFallbackTable( $db, $table, $documents );
    }

    /**
     * Makes a table of the fallback database and fills it.
     *
     * @param SQLite3 $db
     * @param string $table
     * @param array $documents rows of fallbackRow()
     * @param string[] $only the declared columns the table gets; a statement that names another one is refused by
     *                       SQLite. None: all
     * @return bool
     */
    private function fillFallbackTable( $db, $table, $documents, array $only = array() )
    {
        $declared = self::declaredColumns( $table );
        if ( $only )
            $declared = array_intersect_key( $declared, array_flip( $only ) );
        $numeric = self::numericColumns( $table );
        $columns = array();
        foreach ( $declared as $column => $definition )
            $columns[$column] = true;
        foreach ( $documents as $row )
        {
            foreach ( $row as $column => $value )
                $columns[$column] = true;
        }
        if ( !$columns )
            $columns['id'] = true;

        $definitions = array();
        foreach ( array_keys( $columns ) as $column )
        {
            $type = '';
            if ( isset( $numeric[$column] ) )
                $type = $numeric[$column] === 'int' ? ' INTEGER' : ' REAL';
            else if ( isset( $declared[$column] ) )
                $type = ' TEXT';
            $definitions[] = '"' . str_replace( '"', '""', $column ) . '"' . $type;
        }
        $quotedTable = '"' . str_replace( '"', '""', $table ) . '"';
        try
        {
            $db->exec( 'DROP TABLE IF EXISTS ' . $quotedTable );
            if ( !$db->exec( 'CREATE TABLE ' . $quotedTable . ' ( ' . implode( ', ', $definitions ) . ' )' ) )
            {
                $this->logError( 'expMongoDB::sqlFallback could not create ' . $table . ': ' . $db->lastErrorMsg() );
                return false;
            }
            if ( !$documents )
                return true;

            // a NOT NULL column a document lacks reads as its declared default, as in arrayQuery()
            $defaults = array();
            foreach ( array_keys( $declared ) as $column )
            {
                $default = self::declaredDefault( $table, $column );
                if ( $default !== null )
                    $defaults[$column] = $default[0];
            }
            $names = array_keys( $columns );
            $statement = $db->prepare( 'INSERT INTO ' . $quotedTable . ' VALUES ( '
                . implode( ', ', array_fill( 0, count( $names ), '?' ) ) . ' )' );
            $db->exec( 'BEGIN' );
            foreach ( $documents as $row )
            {
                foreach ( $names as $index => $column )
                {
                    $value = array_key_exists( $column, $row ) ? $row[$column]
                        : ( array_key_exists( $column, $defaults ) ? $defaults[$column] : null );
                    $type = $value === null ? SQLITE3_NULL : ( is_int( $value ) ? SQLITE3_INTEGER
                        : ( is_float( $value ) ? SQLITE3_FLOAT : SQLITE3_TEXT ) );
                    $statement->bindValue( $index + 1, $value, $type );
                }
                $statement->execute();
                $statement->reset();
            }
            $db->exec( 'COMMIT' );
            $statement->close();
        }
        catch ( Exception $e )
        {
            $this->logError( 'expMongoDB::sqlFallback could not copy ' . $table . ': ' . $e->getMessage() );
            return false;
        }
        return true;
    }

    /**
     * A document as a row of scalars: booleans as 0/1, BSON numbers and dates as PHP numbers and strings,
     * arrays and sub-documents as JSON.
     *
     * @param mixed $document
     * @return array
     */
    static function fallbackRow( $document )
    {
        $row = array();
        if ( is_object( $document ) && method_exists( $document, 'getArrayCopy' ) )
            $document = $document->getArrayCopy();
        foreach ( $document as $field => $value )
        {
            if ( is_bool( $value ) )
                $value = (int)$value;
            else if ( $value instanceof MongoDB\BSON\Int64 )
                $value = (int)(string)$value;
            else if ( $value instanceof MongoDB\BSON\Decimal128 )
                $value = (float)(string)$value;
            else if ( $value instanceof MongoDB\BSON\UTCDateTime )
                $value = (int)( (string)$value / 1000 );
            else if ( $value instanceof MongoDB\BSON\ObjectId )
                $value = (string)$value;
            else if ( is_object( $value ) || is_array( $value ) )
                // a sub-document or array of the library (an ArrayObject) as its plain array
                $value = json_encode( is_object( $value ) && method_exists( $value, 'getArrayCopy' ) ? $value->getArrayCopy() : $value );
            $row[$field] = $value;
        }
        return $row;
    }

    /**
     * The MySQL spellings the kernel builds, in SQLite's dialect.
     *
     * @param string $sql
     * @return string
     */
    static function fallbackDialect( $sql )
    {
        // String literals in SQLite's form: a backslash escapes nothing there, so the MySQL escapes that
        // escapeString() and the kernel write (\\ and \') become a plain backslash and a doubled quote
        if ( strpos( $sql, '\\' ) !== false )
        {
            $sql = preg_replace_callback( "/'[^'\\\\]*+(?:(?:''|\\\\.)[^'\\\\]*+)*+'/s", function ( $m )
            {
                $inner = substr( $m[0], 1, -1 );
                $inner = preg_replace_callback( '/\\\\(.)/s', function ( $e ) { return $e[1] === "'" ? "''" : $e[1]; }, $inner );
                return "'" . $inner . "'";
            }, $sql );
        }
        // The text values out of the way of the rewrites below, as '0', '1' ...: a name like "IF (then)" or "binary
        // tree" that a condition compares with was rewritten too, and its rows were not found
        $texts = array();
        $sql = preg_replace_callback( '/\'[^\']*+(?:\'\'[^\']*+)*+\'|"[^"]*+(?:""[^"]*+)*+"/', function ( $m ) use ( &$texts )
        {
            $texts[] = $m[0];
            return "'" . ( count( $texts ) - 1 ) . "'";
        }, $sql );
        $sql = preg_replace( '/\bsubstring\s*\(\s*([^()]+?)\s+from\s+([^()]+?)\s+for\s+([^()]+?)\s*\)/i', 'substr( $1, $2, $3 )', $sql );
        $sql = preg_replace( '/\bsubstring\s*\(\s*([^()]+?)\s+from\s+([^()]+?)\s*\)/i', 'substr( $1, $2 )', $sql );
        $sql = preg_replace( '/\bcast\s*\(\s*(.+?)\s+AS\s+(?:UNSIGNED|SIGNED)(?:\s+INTEGER)?\s*\)/i', 'CAST( $1 AS INTEGER )', $sql );
        $sql = preg_replace( '/\bSTRAIGHT_JOIN\b/i', 'JOIN', $sql );
        $sql = preg_replace( '/\b(?:USE|FORCE|IGNORE)\s+INDEX\s*\([^)]*\)/i', '', $sql );
        $sql = preg_replace( '/\s+FOR\s+UPDATE\s*$|\s+LOCK\s+IN\s+SHARE\s+MODE\s*$/i', '', $sql );
        $sql = preg_replace( '/\bCOLLATE\s+\w+/i', '', $sql );
        $sql = preg_replace( '/\bBINARY\s+(?=[\w`(\'])/i', '', $sql );
        $sql = preg_replace( '/\bIF\s*\(/i', 'iif(', $sql );
        $sql = preg_replace( '/\bLCASE\s*\(/i', 'lower(', $sql );
        $sql = preg_replace( '/\bUCASE\s*\(/i', 'upper(', $sql );
        $sql = preg_replace( '/\bCHAR_LENGTH\s*\(/i', 'length(', $sql );
        $sql = preg_replace( '/\bRAND\s*\(\s*\)/i', 'random()', $sql );
        $sql = preg_replace( '/\bGROUP_CONCAT\s*\(\s*(.+?)\s+SEPARATOR\s+(\'[^\']*\')\s*\)/i', 'group_concat( $1, $2 )', $sql );
        return preg_replace_callback( "/'(\\d+)'/", function ( $m ) use ( $texts ) { return $texts[(int)$m[1]]; }, $sql );
    }

    /**
     * Read a SELECT list that is nothing but aggregate calls.
     *
     * Returns one entry per column - function, argument, distinct flag and the
     * name the caller will read the value back under - or false when the list
     * holds anything else, so an ordinary SELECT still takes the find() path.
     */
    static function parseSelectAggregates( $selectClause )
    {
        $columns = self::splitSqlList( $selectClause );
        if ( !$columns )
            return false;

        $aggregates = array();
        foreach ( $columns as $column )
        {
            if ( !preg_match( '/^\s*(COUNT|MAX|MIN|SUM|AVG)\s*\(\s*(DISTINCT\s+)?'
                . '(\*|[\w.]+)\s*\)(?:\s+AS\s+(\w+))?\s*$/i', $column, $m ) )
            {
                return false;
            }

            $field = $m[3];
            if ( strpos( $field, '.' ) !== false )
                $field = substr( $field, strrpos( $field, '.' ) + 1 );

            $aggregates[] = array(
                'function' => strtoupper( $m[1] ),
                'field'    => $field,
                'distinct' => trim( $m[2] ) !== '',
                // With no AS, MySQL names the column after the expression, and
                // that is what the caller indexes the row with.
                'alias'    => isset( $m[4] ) && $m[4] !== '' ? $m[4] : trim( $column ),
            );
        }

        return $aggregates;
    }

    /**
     * Answer an aggregate SELECT with a $group, returning the single row the
     * caller expects. An empty collection still yields a row, with 0 for the
     * counts and null for the rest, exactly as SQL does.
     */
    protected function runAggregateSelect( $table, array $filter, array $aggregates, $sql )
    {
        $group = array( '_id' => null );
        $project = array( '_id' => 0 );
        $empty = array();

        foreach ( $aggregates as $index => $aggregate )
        {
            $key = 'a' . $index;
            $alias = $aggregate['alias'];
            $field = '$' . $aggregate['field'];

            if ( $aggregate['function'] === 'COUNT' )
            {
                $empty[$alias] = 0;
                if ( $aggregate['distinct'] )
                {
                    $group[$key] = array( '$addToSet' => $field );
                    $project[$alias] = array( '$size' => '$' . $key );
                    continue;
                }
                $group[$key] = $aggregate['field'] === '*'
                    ? array( '$sum' => 1 )
                    : array( '$sum' => array( '$cond' => array(
                        array( '$ne' => array( $field, null ) ), 1, 0 ) ) );
                $project[$alias] = '$' . $key;
                continue;
            }

            $empty[$alias] = null;
            $group[$key] = array( '$' . strtolower( $aggregate['function'] ) => $field );
            $project[$alias] = '$' . $key;
        }

        $pipeline = array();
        if ( $filter )
            $pipeline[] = array( '$match' => $filter );
        $pipeline[] = array( '$group' => $group );
        $pipeline[] = array( '$project' => $project );

        try
        {
            $rows = iterator_to_array(
                $this->collection( $table )->aggregate( $pipeline ) );
        }
        catch ( Exception $e )
        {
            $this->logError( 'expMongoDB::arrayQuery aggregate failed: ' . $e->getMessage()
                . ' SQL: ' . substr( $sql, 0, 200 ) );
            return false;
        }

        if ( !$rows )
            return array( $empty );

        $row = is_object( $rows[0] ) && method_exists( $rows[0], 'getArrayCopy' )
            ? $rows[0]->getArrayCopy() : (array)$rows[0];

        // A $max over no rows gives null; keep the SQL shape either way.
        return array( array_merge( $empty, $row ) );
    }

    /**
     * Turn a pipeline that is really a query back into a query.
     *
     * Most of what reaches aggregate() is a find() written the long way: a
     * $match, usually a $sort, and a $project that drops _id. An aggregation
     * costs several times a find for the same work, and the content engine
     * issues these by the thousand - on a search reindex, eighty eight of
     * every ninety eight.
     *
     * Only the stages that map exactly onto find() options are accepted, and
     * only in an order where the two mean the same thing: a $limit ahead of a
     * $sort limits first, which find cannot express, and a $project ahead of
     * a $sort can remove the field being sorted on. A second $match would
     * have to be merged with the first, which is not always the same query.
     * Anything else keeps the pipeline.
     *
     * @param array $pipeline
     * @return array|false array( 'filter' => array, 'options' => array )
     */
    static function findFromSimplePipeline( $pipeline )
    {
        if ( !is_array( $pipeline ) || !$pipeline )
            return false;

        // The order find() imposes: match, then sort, then skip, then limit,
        // and a projection that applies to what comes out.
        $order = array( '$match' => 1, '$sort' => 2, '$skip' => 3, '$limit' => 4, '$project' => 5 );

        $filter = array();
        $options = array();
        $seen = array();
        $previous = 0;

        foreach ( $pipeline as $stage )
        {
            if ( !is_array( $stage ) || count( $stage ) !== 1 )
                return false;

            $name = key( $stage );
            $value = current( $stage );

            if ( !isset( $order[$name] ) || isset( $seen[$name] ) || $order[$name] < $previous )
                return false;

            $previous = $order[$name];
            $seen[$name] = true;

            switch ( $name )
            {
                case '$match':   $filter = (array) $value;                break;
                case '$sort':    $options['sort'] = (array) $value;       break;
                case '$project': $options['projection'] = (array) $value; break;
                case '$skip':    $options['skip'] = (int) $value;         break;
                case '$limit':   $options['limit'] = (int) $value;        break;
            }
        }

        return array( 'filter' => $filter, 'options' => $options );
    }

    /**
     * Run what findFromSimplePipeline() reduced a pipeline to.
     * Returns rows in the same shape aggregate() would have.
     */
    protected function runFind( $table, array $find )
    {
        $find['filter'] = $this->forServer( $find['filter'] );
        $this->traceStatement( 'find ' . $table . ': ' . json_encode( $find['filter'] ) );

        $results = array();
        if ( $this->OutputSQL )
        {
            eZDebug::accumulatorStart( 'mongodb_query', 'MongoDB Total', 'MongoDB queries' );
            $this->startTimer();
        }

        try
        {
            $cursor = $this->collection( $table )
                ->find( $find['filter'], $find['options'] );
            foreach ( $cursor as $document )
                $results[] = $document->getArrayCopy();
        }
        catch ( Exception $e )
        {
            $this->logError( 'expMongoDB::runFind ' . $e->getMessage()
                . ' filter: ' . json_encode( $find['filter'] ) );
            $this->recordDriverError( $e );
        }

        if ( $this->OutputSQL )
        {
            $this->endTimer();
            $this->reportQuery( __CLASS__, "find($table) " . json_encode( $find['filter'] ),
                count( $results ), $this->timeTaken() );
            eZDebug::accumulatorStop( 'mongodb_query' );
        }

        return $results;
    }

    function aggregate( $table, $pipeline = [] )
    {
        // the bitwise operators as arithmetic where the server has none, before a simple pipeline becomes a find
        $pipeline = $this->forServer( $pipeline, true );
        $find = self::findFromSimplePipeline( $pipeline );
        if ( $find !== false )
            return $this->runFind( $table, $find );

        // An empty PHP array is a BSON array, and the server refuses "$match: []" ("the match filter must be an
        // expression in an object"): a caller that builds its filter from optional conditions got an error and
        // an empty result whenever none applied (the list of all links, Setup > URL list).
        foreach ( $pipeline as $index => $stage )
        {
            if ( is_array( $stage ) && array_key_exists( '$match', $stage ) && $stage['$match'] === array() )
                $pipeline[$index]['$match'] = new stdClass();
        }
        $profile = $this->wireProfile();
        if ( !$profile['lookup_let'] && expMongoWireProfile::hasCorrelatedLookup( $pipeline ) )
            eZDebug::writeWarning( $profile['label'] . ' has no $lookup with let or pipeline; the server will refuse the '
                . 'aggregation on ' . $table . ' (doc/eng-us/help/database-administrators/mongodb-limits-and-operations.md)', __METHOD__ );

        $this->traceStatement( 'aggregate ' . $table . ': ' . json_encode( $pipeline ) );

        $dbName = $this->DB;
        $results = [];
        if ( $this->OutputSQL )
        {
            eZDebug::accumulatorStart( 'mongodb_query', 'MongoDB Total', 'MongoDB queries' );
            $this->startTimer();
        }
        try {
            $cursor = $this->collection( $table )->aggregate($pipeline);
            foreach ( $cursor as $doc ) {
                $results[] = $doc->getArrayCopy();
            }
        } catch (Exception $e) {
            $this->logError('expMongoDB::aggregate ' . $e->getMessage());
            $this->recordDriverError( $e );
        }
        if ( $this->OutputSQL )
        {
            $this->endTimer();
            $matchStage = isset( $pipeline[0]['$match'] ) ? json_encode( $pipeline[0]['$match'] ) : '...';
            $this->reportQuery( __CLASS__, "aggregate($table) " . $matchStage, count( $results ), $this->timeTaken() );
            eZDebug::accumulatorStop( 'mongodb_query' );
        }
        return $results;
    }

    /**
     * How many documents in $table match $conds.
     *
     * The kernel calls this where the SQL path issues SELECT COUNT(*): a pager
     * needs the total without fetching the rows. $conds takes the same shape
     * find() accepts.
     */
    function count( $table, $conds = array() )
    {
        try
        {
            return (int) $this->collection( $table )
                ->countDocuments( $this->forServer( $this->translateConditions( $conds ) ) );
        }
        catch ( Exception $e )
        {
            $this->logError( 'expMongoDB::count ' . $table . ' ' . $e->getMessage() );
            return 0;
        }
    }

    function find( $table, $conds, $projection = [] )
    {
        $dbName = $this->DB;
        $results = false;
        $options = [];
        if ( !empty( $projection ) )
            $options['projection'] = $projection;
        try {
            $filter = $this->forServer( $this->translateConditions( $conds ) );
            $cursor = $this->collection( $table )->find( $filter, $options );
            $results = [];
            foreach ( $cursor as $doc ) {
                $results[] = $doc->getArrayCopy();
            }
        } catch (Exception $e) {
            $this->logError('expMongoDB::find ' . $e->getMessage());
        }
        return $results;
    }

    /**
     * Translates eZPersistentObject condition array to a MongoDB filter array.
     *   'field' => scalar                  -> exact match
     *   'field' => ['>', value]            -> $gt / $gte / $lt / $lte / $ne
     *   'field' => ['like', '%val%']       -> $regex
     *   'field' => [false, [start, end]]   -> $gte/$lte range
     *   'field' => [[1,5,7]]               -> $in
     */
    public function translateConditions( $conds )
    {
        if ( empty( $conds ) )
            return [];

        $opMap = [
            '='  => null,
            '!=' => '$ne',
            '>'  => '$gt',
            '>=' => '$gte',
            '<'  => '$lt',
            '<=' => '$lte',
        ];

        $filter = [];
        foreach ( $conds as $field => $value )
        {
            if ( !is_array( $value ) )
            {
                $filter[$field] = $value;
            }
            elseif ( isset( $value[0] ) && $value[0] === false && isset( $value[1] ) && is_array( $value[1] ) )
            {
                $filter[$field] = [ '$gte' => $value[1][0], '$lte' => $value[1][1] ];
            }
            elseif ( isset( $value[0] ) && is_array( $value[0] ) )
            {
                $filter[$field] = [ '$in' => $value[0] ];
            }
            elseif ( isset( $value[0] ) && is_string( $value[0] ) && array_key_exists( $value[0], $opMap ) )
            {
                $op = $opMap[$value[0]];
                $filter[$field] = $op === null ? $value[1] : [ $op => $value[1] ];
            }
            elseif ( isset( $value[0] ) && strtolower( $value[0] ) === 'like' )
            {
                $pattern = preg_quote( trim( $value[1], '%' ), '/' );
                $filter[$field] = [ '$regex' => $pattern, '$options' => 'i' ];
            }
            else
            {
                $filter[$field] = $value;
            }
        }
        return $filter;
    }

    /**
     * Insert a document into $table. If $doc does not contain the increment_key
     * field (or it is null/0), a new sequential ID is generated via nextSeqID().
     * Returns the inserted ID on success, false on failure.
     */
    function insert( $table, $doc )
    {
        $dbName = $this->DB;
        $this->fallbackInvalidate();
        try {
            $doc = $this->applyAutoIncrement( $table, $doc );
            $this->collection( $table )->insertOne( expMongoDBTransaction::withDocumentId( 'insertOne', array( self::toBsonSafe( $doc ) ) )[0] );
            return true;
        } catch ( Exception $e ) {
            $this->logError( 'expMongoDB::insert ' . $table . ' ' . $e->getMessage() );
            $this->recordDriverError( $e );
            $this->writeFailed( $e );
            return false;
        }
    }

    /**
     * Upsert: update matching $filter with $doc fields; insert if no match.
     */
    function upsert( $table, $filter, $doc )
    {
        $dbName = $this->DB;
        $this->fallbackInvalidate();

        // A null in the filter matches no row, so the upsert would insert one
        // built from the filter - a document keyed on null, which nothing can
        // find again and which joins then multiply. Callers that meant an
        // UPDATE should use mongoUpdateMany().
        foreach ( $filter as $field => $value )
        {
            if ( $value === null )
            {
                $this->logError( 'expMongoDB::upsert ' . $table . ' refused, its filter has a null '
                    . $field . ', which would invent a row rather than update one' );
                return false;
            }
        }

        try {
            // Remove key fields from the $set payload to avoid immutable field errors
            $setDoc = self::toBsonSafe( array_diff_key( $doc, $filter ) );

            // Every field was part of the filter, so there is nothing to set
            // and the caller only wants the row to exist. MongoDB rejects
            // { $set: [] }, which is what this used to send.
            $update = $setDoc ? [ '$set' => $setDoc ] : [ '$setOnInsert' => $filter ];

            $this->collection( $table )->updateOne(
                $filter,
                $update,
                [ 'upsert' => true ]
            );
            return true;
        } catch ( Exception $e ) {
            $this->logError( 'expMongoDB::upsert ' . $table . ' ' . $e->getMessage() );
            $this->recordDriverError( $e );
            $this->writeFailed( $e );
            return false;
        }
    }

    /**
     * Return the next available sequential integer for $column in $table.
     * Uses a MongoDB $max aggregate to find the current maximum, then adds 1.
     */
    function nextSeqID( $table, $column )
    {
        $dbName = $this->DB;
        try {
            $cursor = $this->collection( $table )->aggregate( [
                [ '$group' => [ '_id' => null, 'maxVal' => [ '$max' => '$' . $column ] ] ],
            ] );
            $rows = iterator_to_array( $cursor );
            $max  = ( !empty( $rows ) && isset( $rows[0]['maxVal'] ) ) ? (int) $rows[0]['maxVal'] : 0;
            return $max + 1;
        } catch ( Exception $e ) {
            $this->logError( 'expMongoDB::nextSeqID ' . $table . '.' . $column . ' ' . $e->getMessage() );
            return 1;
        }
    }

    function lock( $table ) {}
    function unlock() {}

    /** @var expMongoDBTransaction|null the open transaction, null where the server has none */
    protected $Transaction = null;

    /** @var array[] transactionSupport() per connection URI, asked once per process */
    private static $TransactionSupport = array();

    /**
     * Whether begin() starts a real transaction. MongoDB has them on a replica set (one of a single member is enough) and
     * on a sharded cluster, not on a standalone server: there every statement is stored at once, as before 6.0.15.
     * [MongoWireSettings] Transactions=disabled switches them off; =enabled uses them also with a database whose
     * profile has none.
     *
     * @return array active (bool), topology (replicaset, sharded, standalone, ''), reason ('' when active, else
     *               setting, profile, standalone, version or unknown)
     */
    public function transactionSupport()
    {
        $settings = self::wireSettings();
        $setting = isset( $settings['Transactions'] ) ? strtolower( trim( (string)$settings['Transactions'] ) ) : '';
        $key = $this->clientUri();
        if ( !isset( self::$TransactionSupport[$key] ) )
        {
            $hello = array();
            // hello since 4.4.2, isMaster on every version
            foreach ( array( 'hello', 'isMaster' ) as $command )
            {
                try
                {
                    foreach ( $this->getClient()->selectDatabase( 'admin' )->command( array( $command => 1 ) ) as $answer )
                        $hello = is_object( $answer ) && method_exists( $answer, 'getArrayCopy' ) ? $answer->getArrayCopy() : (array)$answer;
                    break;
                }
                catch ( Exception $e )
                {
                    $hello = null;
                }
            }
            if ( $hello === null )
                return array( 'active' => false, 'topology' => '', 'reason' => 'unknown' );
            self::$TransactionSupport[$key] = $hello;
        }
        return expMongoWireProfile::transactions( $this->wireProfile(), self::$TransactionSupport[$key], $setting );
    }

    /**
     * A collection as the statements of this driver use it: inside the open transaction when there is one.
     *
     * @param string $table
     * @return MongoDB\Collection|expMongoDBTransactionCollection
     */
    public function collection( $table )
    {
        if ( $this->Transaction && !$this->Transaction->isOwn() )
            $this->Transaction = null;
        return $this->Transaction ? new expMongoDBTransactionCollection( $this, $this->Transaction, $table )
                                  : $this->getClient()->selectCollection( $this->DB, $table );
    }

    /**
     * Stores what the open transaction wrote and goes on with a new one: to be called before an index or a collection is
     * made or dropped, which cannot be part of a transaction and would wait for it. MySQL does the same by itself.
     */
    public function commitForDefinition()
    {
        if ( !$this->Transaction )
            return;
        $this->commitQuery();
        $this->beginQuery();
    }

    /**
     * Starts a transaction where the server has them. Called by eZDBInterface::begin() for the outermost begin() only.
     */
    function beginQuery()
    {
        $this->Transaction = null;
        $support = $this->transactionSupport();
        if ( !$support['active'] )
            return true;
        try
        {
            $this->Transaction = new expMongoDBTransaction( $this->getClient(), $this->DB );
        }
        catch ( Exception $e )
        {
            $this->logError( 'expMongoDB::beginQuery ' . $e->getMessage() );
            return false;
        }
        return true;
    }

    /**
     * Stores the transaction. When that fails nothing of it is stored, and the failure is reported as a failed
     * statement is on the SQL engines: eZDBInterface::commit() does not look at the result.
     */
    function commitQuery()
    {
        $transaction = $this->Transaction;
        $this->Transaction = null;
        if ( !$transaction || !$transaction->isOwn() )
            return true;
        $this->fallbackInvalidate();
        try
        {
            $transaction->commit();
            return true;
        }
        catch ( Exception $e )
        {
            $transaction->abort();
            $this->logError( 'expMongoDB::commitQuery ' . $e->getMessage() );
            $this->RecordError = true;
            $this->recordDriverError( $e );
            // The base class has closed the transaction already; reportError() ends the request only inside one
            $this->TransactionCounter = 1;
            $this->reportError();
            return false;
        }
    }

    /**
     * Drops what the transaction wrote. Without transactions (standalone server) there is nothing to roll back.
     */
    function rollbackQuery()
    {
        $transaction = $this->Transaction;
        $this->Transaction = null;
        if ( $transaction )
        {
            $transaction->abort();
            $this->fallbackInvalidate();
            // Their collections may be gone with the transaction
            $this->AutoIncrementFields = array();
        }
        return true;
    }

    /**
     * A write the server refused inside a real transaction rolls everything back and ends the request, as on the SQL
     * engines: going on would store the rest without it. Outside a transaction, on a standalone server, and where the
     * caller switched the error handling off, the caller only gets false, as before.
     *
     * @param Throwable $e
     */
    protected function writeFailed( $e )
    {
        if ( !$this->Transaction || !$this->RecordError )
            return;
        $this->recordDriverError( $e );
        $this->reportError();
    }

    function deleteWhere( $table, $filter )
    {
        $dbName = $this->DB;
        $this->fallbackInvalidate();
        try {
            $this->collection( $table )->deleteMany( $filter );
            return true;
        } catch ( Exception $e ) {
            $this->logError( 'expMongoDB::deleteWhere ' . $table . ' ' . $e->getMessage() );
            $this->recordDriverError( $e );
            $this->writeFailed( $e );
            return false;
        }
    }

    function eZTableList( $server = eZDBInterface::SERVER_MASTER )
    {
        $tables = array();
        foreach ( $this->listCollectionNames() as $name )
        {
            if ( strncmp( $name, 'ez', 2 ) === 0 )
                $tables[$name] = eZDBInterface::RELATION_TABLE;
        }
        return $tables;
    }

    /**
     * Returns a plain array of collection names present in the MongoDB database.
     * Used by setup/systemupgrade.php to validate expected collections exist.
     */
    function listCollectionNames()
    {
        $dbName = $this->DB;
        $names  = [];
        try {
            foreach ( $this->getClient()->selectDatabase( $dbName )->listCollectionNames() as $name )
                $names[] = $name;
            // A collection the open transaction made is in no list yet
            if ( $this->Transaction )
                $names = array_values( array_unique( array_merge( $names, $this->Transaction->collections() ) ) );
        } catch ( Exception $e ) {
            $this->logError( 'expMongoDB::listCollectionNames ' . $e->getMessage() );
        }
        return $names;
    }

    /**
     * Whether a table exists here (eZDBInterface::tableExistsInSchema()): a collection of the database, or a table the
     * .dba schema of the installation declares (declaredColumns()).
     *
     * MongoDB makes a collection the first time something is written to it, and reads an absent one as empty, so a
     * declared table is ready to use before its collection is there. Asked only for the collections, the kernel's
     * e-mail preferences (expmail_preference, expmail_consent_log ...) counted as not installed on a site that had not
     * stored a preference yet, and every feature built on them (the newsletter's among them) switched itself off.
     *
     * @param string $table
     * @return bool
     */
    public function tableExistsInSchema( $table )
    {
        $table = (string)$table;
        if ( !preg_match( '/^[A-Za-z_][A-Za-z0-9_]{0,127}$/', $table ) )
            return false;
        if ( self::declaredColumns( $table ) )
            return true;
        return in_array( $table, $this->listCollectionNames(), true );
    }

    /**
     * The column MySQL would fill in for this collection: the single field of
     * its PRIMARY index.
     *
     * Read from the collection's own indexes rather than a list kept here, so
     * it follows the schema instead of drifting from it. A compound primary
     * key has no auto_increment column and returns false. A collection with no
     * PRIMARY index at all (an imported one) gets the column the .dba schema
     * declares as auto_increment.
     */
    function autoIncrementField( $table )
    {
        if ( isset( $this->AutoIncrementFields[$table] ) )
            return $this->AutoIncrementFields[$table];

        $field = false;
        $hasPrimary = false;
        try
        {
            foreach ( $this->collection( $table )->listIndexes() as $index )
            {
                if ( $index->getName() !== 'PRIMARY' )
                    continue;
                $hasPrimary = true;
                $keys = array_keys( (array)$index->getKey() );
                if ( count( $keys ) === 1 )
                    $field = $keys[0];
                break;
            }
        }
        catch ( Exception $e )
        {
            // An absent collection simply has no key to fill.
            $field = false;
        }

        // An imported collection has no index of that name: the schema says which column is generated. Without it an
        // INSERT that leaves the id to the database stored a row without one.
        if ( !$hasPrimary )
        {
            foreach ( self::declaredColumns( $table ) as $column => $definition )
            {
                if ( $definition['type'] === 'auto_increment' )
                {
                    $field = $column;
                    break;
                }
            }
        }

        $this->AutoIncrementFields[$table] = $field;
        return $field;
    }

    /**
     * Fill a document's auto_increment key when the statement left it out,
     * and remember the value for lastSerialID().
     */
    function applyAutoIncrement( $table, array $document )
    {
        $field = $this->autoIncrementField( $table );
        if ( $field === false || ( array_key_exists( $field, $document ) && $document[$field] !== null ) )
            return $document;

        // nextSeqID() answers this with a $group taking the maximum over the
        // whole collection. That is a full scan for one id, and the cost grows
        // with the collection: indexing a single article wrote hundreds of
        // ezsearch_object_word_link rows, each one scanning a table already
        // tens of thousands of rows long. The sequence counter is O(1).
        $newID = $this->nextAtomicID( $table . '.' . $field, $table, $field );
        if ( !$newID )
            return $document;

        $document[$field] = (int)$newID;
        $this->_lastInsertedID = (int)$newID;
        $this->LastSerialIDs[$table . '.' . $field] = (int)$newID;
        return $document;
    }

    /**
     * Give a whole batch of documents their ids in one reservation.
     *
     * One document at a time means one round trip each, which is what made a
     * multi-row INSERT of several hundred rows slow even after the scan was
     * gone. A single $inc of the batch size reserves a contiguous block, and
     * the ids are handed out from it locally.
     *
     * @param string $table
     * @param array $documents
     * @return array the documents, with ids filled in
     */
    function applyAutoIncrementBatch( $table, array $documents )
    {
        $field = $this->autoIncrementField( $table );
        if ( $field === false || !$documents )
            return $documents;

        $needing = array();
        foreach ( $documents as $index => $document )
        {
            if ( !array_key_exists( $field, $document ) || $document[$field] === null )
                $needing[] = $index;
        }

        if ( !$needing )
            return $documents;

        // One id is the ordinary case and the counter already handles it.
        if ( count( $needing ) === 1 )
        {
            $index = $needing[0];
            $documents[$index] = $this->applyAutoIncrement( $table, $documents[$index] );
            return $documents;
        }

        $last = $this->reserveAtomicIDs( $table . '.' . $field, count( $needing ), $table, $field );
        if ( !$last )
        {
            // Fall back to one at a time rather than write rows with no id.
            foreach ( $needing as $index )
                $documents[$index] = $this->applyAutoIncrement( $table, $documents[$index] );
            return $documents;
        }

        $next = $last - count( $needing ) + 1;
        foreach ( $needing as $index )
        {
            $documents[$index][$field] = (int)$next;
            $this->_lastInsertedID = (int)$next;
            $this->LastSerialIDs[$table . '.' . $field] = (int)$next;
            $next++;
        }

        return $documents;
    }

    /**
     * The tables whose counter has the table's name alone; every other counter is "<table>.<column>". The names are
     * part of the stored format: the Exponential Platform raises the same counters.
     */
    const COUNTERS_NAMED_BY_TABLE = array( 'ezurlalias_ml', 'ezkeyword', 'ezpreferences' );

    /**
     * The one counter of a table: an INSERT statement asks for "ezpreferences.id" where the native code asks for
     * "ezpreferences", and two counters of one table would give the same id twice.
     *
     * @param string $name "<table>.<column>" or a counter name
     * @return string
     */
    static function counterName( $name )
    {
        $table = substr( (string)$name, 0, (int)strpos( (string)$name . '.', '.' ) );
        return $name === $table . '.id' && in_array( $table, self::COUNTERS_NAMED_BY_TABLE, true ) ? $table : $name;
    }

    /**
     * Raises the counter of a table to $value after rows with ids of their own were stored. A counter is never lowered,
     * and one that does not exist yet is not made: its first use takes the highest id of the whole collection.
     *
     * @param string $table
     * @param string $column
     * @param int $value the highest id stored
     * @return bool
     */
    function setSequenceValue( $table, $column, $value )
    {
        try
        {
            $this->getClient()->selectCollection( $this->DB, 'ezsequence' )->updateOne(
                array( '_id' => self::counterName( $table . '.' . $column ) ), array( '$max' => array( 'seq' => (int)$value ) ) );
            return true;
        }
        catch ( Exception $e )
        {
            $this->logError( 'expMongoDB::setSequenceValue ' . $table . '.' . $column . ' ' . $e->getMessage() );
            return false;
        }
    }

    /**
     * Whether a text column may hold whole numbers as numbers: the columns that refer to an id
     * (ezcollab_notification_rule.user_id) and are written and searched as numbers by their class, whatever the
     * schema says. A remote id is a text.
     *
     * @param string $column
     * @return bool
     */
    static function textColumnMayHoldNumbers( $column )
    {
        return (bool)preg_match( '/(?<!remote)_id$/', (string)$column );
    }

    /**
     * The highest value of a column, for a new counter: of the rows everybody sees, and of the ones the open transaction
     * has stored.
     *
     * @param string $table
     * @param string $column
     * @return int
     */
    private function highestValue( $table, $column )
    {
        $collections = array( $this->getClient()->selectCollection( $this->DB, $table ) );
        if ( $this->Transaction )
            $collections[] = $this->collection( $table );
        $highest = 0;
        foreach ( $collections as $collection )
            foreach ( $collection->aggregate( array( array( '$group' => array( '_id' => null, 'maxVal' => array( '$max' => '$' . $column ) ) ) ) ) as $row )
                $highest = max( $highest, isset( $row['maxVal'] ) ? (int)$row['maxVal'] : 0 );
        return $highest;
    }

    /**
     * Reserve $count consecutive sequence values and return the last of them.
     * Seeds the counter the same way nextAtomicID() does.
     */
    function reserveAtomicIDs( $counterName, $count, $seedTable = null, $seedColumn = 'id' )
    {
        $count = (int)$count;
        if ( $count < 1 )
            return false;
        $counterName = self::counterName( $counterName );

        try
        {
            $collection = $this->getClient()->selectCollection( $this->DB, 'ezsequence' );

            if ( $seedTable !== null && $collection->findOne( array( '_id' => $counterName ) ) === null )
            {
                $seed = $this->highestValue( $seedTable, $seedColumn );
                $collection->updateOne( array( '_id' => $counterName ),
                    array( '$setOnInsert' => array( 'seq' => $seed ) ), array( 'upsert' => true ) );
            }

            $result = $collection->findOneAndUpdate(
                array( '_id' => $counterName ),
                array( '$inc' => array( 'seq' => $count ) ),
                array( 'upsert' => true,
                       'returnDocument' => \MongoDB\Operation\FindOneAndUpdate::RETURN_DOCUMENT_AFTER ) );

            return isset( $result['seq'] ) ? (int)$result['seq'] : false;
        }
        catch ( Exception $e )
        {
            $this->logError( 'expMongoDB::reserveAtomicIDs ' . $counterName . ' ' . $e->getMessage() );
            return false;
        }
    }

    function lastSerialID( $table = false, $column = false )
    {
        if ( $table !== false && $column !== false
            && isset( $this->LastSerialIDs[$table . '.' . $column] ) )
        {
            return $this->LastSerialIDs[$table . '.' . $column];
        }

        return $this->_lastInsertedID;
    }

    private $_lastInsertedID = false;

    /**
     * Atomically increment and return a sequential integer counter for $counterName.
     * Uses a dedicated 'ezsequence' collection with {_id: $counterName, seq: N}.
     * Seeds from the current max of $seedTable.$seedColumn on first use.
     */
    function nextAtomicID( $counterName, $seedTable = null, $seedColumn = 'id' )
    {
        $dbName = $this->DB;
        $counterName = self::counterName( $counterName );
        try {
            $col = $this->getClient()->selectCollection( $dbName, 'ezsequence' );
            // If counter does not exist yet, seed it from the current max in the real collection
            $existing = $col->findOne( [ '_id' => $counterName ] );
            if ( $existing === null && $seedTable !== null ) {
                $seed = $this->highestValue( $seedTable, $seedColumn );
                $col->updateOne(
                    [ '_id' => $counterName ],
                    [ '$setOnInsert' => [ 'seq' => $seed ] ],
                    [ 'upsert' => true ]
                );
            }
            $result = $col->findOneAndUpdate(
                [ '_id' => $counterName ],
                [ '$inc' => [ 'seq' => 1 ] ],
                [ 'upsert' => true, 'returnDocument' => \MongoDB\Operation\FindOneAndUpdate::RETURN_DOCUMENT_AFTER ]
            );
            return (int)( $result['seq'] ?? 1 );
        } catch ( \Exception $e ) {
            $this->logError( 'expMongoDB::nextAtomicID ' . $counterName . ' ' . $e->getMessage() );
            // Fallback: read max from actual table
            return $this->nextSeqID( $seedTable ?? $counterName, $seedColumn );
        }
    }

    /**
     * Escapes a value for a string literal of the SQL this adapter parses, as the SQL engines' drivers do: a single
     * quote is doubled and a backslash is escaped, which is how tokeniseSql() and castSqlLiteral() read a literal
     * back. Returned unchanged, a value with a quote (O'Brien, l'été) ended its literal early, so the statement was
     * refused or - with something like "x' OR '1'='1" - read as another condition.
     *
     * The MongoDB branches of the kernel pass their values to find(), aggregate() and the other native calls
     * unescaped; only SQL text gets this.
     *
     * @param mixed $str
     * @return string
     */
    function escapeString( $str )
    {
        if ( $str === null )
            return '';
        return str_replace( array( '\\', "'" ), array( '\\\\', "''" ), (string)$str );
    }

    /**
     * Clears the error state. Called by the base class before every operation.
     */
    function setError( $connection = false )
    {
        $this->ErrorMessage = '';
        $this->ErrorNumber  = 0;
    }

    /**
     * Records the error of a statement the MongoDB server refused: ErrorNumber is the server's error code
     * (11000 duplicate key, 26 namespace not found ...), as the other drivers record their own error numbers,
     * ErrorMessage its message. A failure without a code (a statement this driver cannot translate) leaves 0.
     * The driver reports failures by its return value (false), it throws no eZDBException.
     *
     * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3d18f47551), Copyright (C) Mugo Web, GPL v2
     *
     * @param Throwable $e
     */
    function recordDriverError( $e )
    {
        if ( !$this->RecordError || !$e instanceof Throwable )
            return;
        $this->ErrorNumber = (int)$e->getCode();
        $this->ErrorMessage = (string)$e->getMessage();
    }

    // -------------------------------------------------------------------------
    // Binding — MongoDB uses native PHP types, no binding needed
    // -------------------------------------------------------------------------

    function bindingType()
    {
        return eZDBInterface::BINDING_NO;
    }

    function bindVariable( $value, $fieldDef = false )
    {
        return $value;
    }

    // -------------------------------------------------------------------------
    // Charset — MongoDB stores UTF-8 natively
    // -------------------------------------------------------------------------

    function checkCharset( $charset, &$currentCharset )
    {
        return true;
    }

    function isCharsetSupported( $charset )
    {
        return true;
    }

    // -------------------------------------------------------------------------
    // SQL expression helpers — these return SQL-style expressions.
    // In practice they are never invoked via the MongoDB code path, but the
    // kernel may call them unconditionally, so we mirror the MySQL behaviour.
    // -------------------------------------------------------------------------

    function subString( $string, $from, $len = null )
    {
        return $len === null
            ? " substring( $string from $from ) "
            : " substring( $string from $from for $len ) ";
    }

    function concatString( $strings = array() )
    {
        return ' concat( ' . implode( ', ', $strings ) . ' ) ';
    }

    function md5( $str )
    {
        // The kernel hands this a quoted literal and puts the result straight
        // into a WHERE. Returning SQL text meant nothing could read it back,
        // so a literal is hashed here and only a column reference is left as
        // SQL for the engines that can evaluate it.
        if ( preg_match( "/^\s*'(.*)'\s*$/s", $str, $m ) )
            return "'" . md5( stripslashes( $m[1] ) ) . "'";

        return " MD5( $str ) ";
    }

    // The kernel asks the driver to spell a bitwise operation in its own
    // dialect. These were copied from the MySQL driver and returned
    // "cast( x & y AS SIGNED )", which this driver then could not read back;
    // a plain parenthesised expression is what its own SET parser evaluates.
    function bitAnd( $arg1, $arg2 )
    {
        return ' ( ' . $arg1 . ' & ' . $arg2 . ' ) ';
    }

    function bitOr( $arg1, $arg2 )
    {
        return ' ( ' . $arg1 . ' | ' . $arg2 . ' ) ';
    }

    /**
     * Update a single document in $table matching $filter with raw MongoDB $update operators.
     */
    function mongoUpdateOne( $table, $filter, $update )
    {
        $dbName = $this->DB;
        $this->fallbackInvalidate();
        try {
            $this->collection( $table )->updateOne( $filter, $update );
            return true;
        } catch ( \Exception $e ) {
            $this->logError( 'expMongoDB::mongoUpdateOne ' . $table . ' ' . $e->getMessage() );
            $this->writeFailed( $e );
            return false;
        }
    }

    /**
     * Update all documents in $table matching $filter with raw MongoDB $update operators.
     */
    function mongoUpdateMany( $table, $filter, $update )
    {
        $dbName = $this->DB;
        $this->fallbackInvalidate();
        try {
            $this->collection( $table )->updateMany( $filter, $update );
            return true;
        } catch ( \Exception $e ) {
            $this->logError( 'expMongoDB::mongoUpdateMany ' . $table . ' ' . $e->getMessage() );
            $this->recordDriverError( $e );
            $this->writeFailed( $e );
            return false;
        }
    }

    /**
     * Delete a single document from $table matching $filter.
     */
    function mongoDeleteOne( $table, $filter )
    {
        $dbName = $this->DB;
        $this->fallbackInvalidate();
        try {
            $this->collection( $table )->deleteOne( $filter );
            return true;
        } catch ( \Exception $e ) {
            $this->logError( 'expMongoDB::mongoDeleteOne ' . $table . ' ' . $e->getMessage() );
            $this->writeFailed( $e );
            return false;
        }
    }

    // =========================================================================
    // Relation / schema introspection
    // =========================================================================

    function supportedRelationTypeMask()
    {
        return eZDBInterface::RELATION_TABLE_BIT;
    }

    function supportedRelationTypes()
    {
        return array( eZDBInterface::RELATION_TABLE );
    }

    function relationCounts( $relationMask )
    {
        if ( $relationMask & eZDBInterface::RELATION_TABLE_BIT )
            return $this->relationCount( eZDBInterface::RELATION_TABLE );
        return 0;
    }

    function relationCount( $relationType = eZDBInterface::RELATION_TABLE )
    {
        if ( $relationType !== eZDBInterface::RELATION_TABLE )
            return 0;
        return count( $this->listCollectionNames() );
    }

    function relationList( $relationType = eZDBInterface::RELATION_TABLE )
    {
        if ( $relationType !== eZDBInterface::RELATION_TABLE )
            return array();
        return $this->listCollectionNames();
    }

    function removeRelation( $relationName, $relationType )
    {
        if ( $relationType !== eZDBInterface::RELATION_TABLE )
            return false;
        $dbName = $this->DB;
        try {
            $this->collection( $relationName )->drop();
            return true;
        } catch ( \Exception $e ) {
            $this->logError( 'expMongoDB::removeRelation ' . $relationName . ' ' . $e->getMessage() );
            return false;
        }
    }

    function relationMatchRegexp( $relationType )
    {
        return '#^ez#';
    }

    // =========================================================================
    // Version and server information
    // =========================================================================

    function databaseServerVersion()
    {
        try {
            $result = $this->getClient()->selectDatabase( $this->DB )->command( array( 'buildInfo' => 1 ) );
            $info   = current( iterator_to_array( $result ) );
            $versionString = isset( $info['version'] ) ? (string)$info['version'] : '0.0.0';
            return array( 'string' => $versionString,
                          'values' => explode( '.', $versionString ) );
        } catch ( \Exception $e ) {
            return array( 'string' => '0.0.0', 'values' => array( '0', '0', '0' ) );
        }
    }

    function databaseClientVersion()
    {
        // MongoDB PHP library version via Composer metadata
        $composerJson = dirname( __FILE__ ) . '/../../../../vendor/mongodb/mongodb/composer.json';
        $versionString = '0.0.0';
        if ( file_exists( $composerJson ) )
        {
            $json = json_decode( file_get_contents( $composerJson ), true );
            if ( isset( $json['version'] ) )
                $versionString = $json['version'];
        }
        return array( 'string' => $versionString,
                      'values' => explode( '.', $versionString ) );
    }

    function version()
    {
        $info = $this->databaseServerVersion();
        return $info['string'];
    }

    function availableDatabases()
    {
        $names = array();
        try {
            foreach ( $this->getClient()->listDatabaseNames() as $name )
                $names[] = $name;
        } catch ( \Exception $e ) {
            $this->logError( 'expMongoDB::availableDatabases ' . $e->getMessage() );
            return null;
        }
        return $names ?: false;
    }

    // =========================================================================
    // Database lifecycle
    // =========================================================================

    /**
     * MongoDB creates databases on first write — this is a no-op.
     */
    function createDatabase( $dbName )
    {
        // No explicit CREATE DATABASE in MongoDB; the DB is created on first insert.
    }

    /**
     * Drops the named MongoDB database.
     */
    function removeDatabase( $dbName )
    {
        try {
            $this->getClient()->selectDatabase( $dbName )->drop();
        } catch ( \Exception $e ) {
            $this->logError( 'expMongoDB::removeDatabase ' . $dbName . ' ' . $e->getMessage() );
        }
    }

    /**
     * MongoDB has no concept of temporary tables — silently ignore.
     */
    function createTempTable( $createTableQuery = '', $server = self::SERVER_SLAVE )
    {
        // no-op
    }

    /**
     * MongoDB has no concept of temporary tables — silently ignore.
     */
    function dropTempTable( $dropTableQuery = '', $server = self::SERVER_SLAVE )
    {
        // no-op
    }

    /**
     * Does this SET value look like an integer expression over the row's own
     * columns rather than a literal?
     *
     * The kernel writes raw SQL for the language masks - "language_id & ~1",
     * "( language_id & 1 ) | 2", and bitand( language_id, -2 ) on Oracle - and
     * expects the database to evaluate it. Only bitwise and simple arithmetic
     * over bare identifiers and integers counts; anything else is refused by
     * the caller rather than stored as text.
     */
    /**
     * The aggregation operator for each SQL comparison, used when the left
     * side of a comparison is an expression rather than a column.
     */
    static $ComparisonOperators = array(
        '='  => '$eq',
        '!=' => '$ne',
        '<'  => '$lt',
        '<=' => '$lte',
        '>'  => '$gt',
        '>=' => '$gte',
    );

    /**
     * Make a value safe to store as BSON.
     *
     * BSON strings must be valid UTF-8 and MongoDB rejects the whole write
     * when they are not. Some of the seeded content carries latin-1 bytes in
     * its sort keys - "\xdcber uns" - which MySQL stored happily and which
     * cost the attribute its value here. Those bytes are converted rather
     * than stripped, so the text survives as "Ueber uns" spelt properly.
     */
    static function toBsonSafe( $value )
    {
        if ( is_array( $value ) )
        {
            foreach ( $value as $key => $item )
                $value[$key] = self::toBsonSafe( $item );
            return $value;
        }

        if ( is_string( $value ) && !mb_check_encoding( $value, 'UTF-8' ) )
            return mb_convert_encoding( $value, 'UTF-8', 'ISO-8859-1' );

        return $value;
    }

    static function looksLikeIntExpression( $value )
    {
        $value = trim( (string)$value );
        if ( $value === '' )
            return false;

        // It has to contain an operator or a bitand() call to be an expression
        // at all, and must not contain a quoted string.
        if ( strpos( $value, "'" ) !== false || strpos( $value, '"' ) !== false )
            return false;
        if ( !preg_match( '/[&|~^]|bitand\s*\(/i', $value ) )
            return false;

        // Every token must be an identifier, an integer, an operator or a bracket.
        $stripped = preg_replace( '/\b(bitand|cast|as|signed|unsigned|integer)\b/i', '', $value );
        return (bool)preg_match( '/^[\s\w()&|~^+\-,]+$/', $stripped );
    }

    /**
     * Evaluate an integer expression against one document.
     *
     * Identifiers resolve to that document's fields; a field that is absent or
     * non-numeric counts as 0, which is how the database treats NULL in these
     * masks. Returns false when the expression cannot be parsed, so the caller
     * can refuse the write rather than guess.
     */
    static function evaluateIntExpression( $expression, $document )
    {
        // A cursor yields MongoDB\Model\BSONDocument, which is an ArrayObject
        // rather than an array; the parser below wants plain keys.
        if ( $document instanceof ArrayObject )
            $document = $document->getArrayCopy();
        elseif ( is_object( $document ) )
            $document = get_object_vars( $document );
        if ( !is_array( $document ) )
            return false;

        $normalised = (string)$expression;

        // cast( expr AS SIGNED ) is MySQL's wrapper; the cast is irrelevant here
        // because the result is used as an integer either way.
        $guardCast = 0;
        while ( preg_match( '/\bcast\s*\((.+?)\s+AS\s+\w+\s*\)/is', $normalised, $cm ) && $guardCast++ < 20 )
        {
            $normalised = str_replace( $cm[0], '(' . $cm[1] . ')', $normalised );
        }

        // bitand( a, b ) is Oracle's spelling of a & b.
        $guard = 0;
        while ( preg_match( '/bitand\s*\(([^(),]+),([^(),]+)\)/i', $normalised, $m ) && $guard++ < 20 )
        {
            $normalised = str_replace( $m[0], '(' . $m[1] . ' & ' . $m[2] . ')', $normalised );
        }

        $tokens = array();
        if ( !preg_match_all( '/\s*(\d+|[A-Za-z_][A-Za-z0-9_]*|[&|~^()+\-])/', $normalised, $matches, PREG_SET_ORDER ) )
            return false;
        foreach ( $matches as $match )
            $tokens[] = $match[1];

        // Reject anything the tokeniser did not consume entirely.
        if ( preg_replace( '/\s+/', '', implode( '', $tokens ) ) !== preg_replace( '/\s+/', '', $normalised ) )
            return false;

        $position = 0;
        $value = self::parseBitOr( $tokens, $position, $document );
        if ( $value === false || $position !== count( $tokens ) )
            return false;

        return (int)$value;
    }

    // A precedence ladder matching SQL and C: | then ^ then & then + - then unary.
    protected static function parseBitOr( array $tokens, &$i, array $doc )
    {
        $left = self::parseBitXor( $tokens, $i, $doc );
        if ( $left === false ) return false;
        while ( $i < count( $tokens ) && $tokens[$i] === '|' )
        {
            $i++;
            $right = self::parseBitXor( $tokens, $i, $doc );
            if ( $right === false ) return false;
            $left = $left | $right;
        }
        return $left;
    }

    protected static function parseBitXor( array $tokens, &$i, array $doc )
    {
        $left = self::parseBitAnd( $tokens, $i, $doc );
        if ( $left === false ) return false;
        while ( $i < count( $tokens ) && $tokens[$i] === '^' )
        {
            $i++;
            $right = self::parseBitAnd( $tokens, $i, $doc );
            if ( $right === false ) return false;
            $left = $left ^ $right;
        }
        return $left;
    }

    protected static function parseBitAnd( array $tokens, &$i, array $doc )
    {
        $left = self::parseAdditive( $tokens, $i, $doc );
        if ( $left === false ) return false;
        while ( $i < count( $tokens ) && $tokens[$i] === '&' )
        {
            $i++;
            $right = self::parseAdditive( $tokens, $i, $doc );
            if ( $right === false ) return false;
            $left = $left & $right;
        }
        return $left;
    }

    protected static function parseAdditive( array $tokens, &$i, array $doc )
    {
        $left = self::parseUnary( $tokens, $i, $doc );
        if ( $left === false ) return false;
        while ( $i < count( $tokens ) && ( $tokens[$i] === '+' || $tokens[$i] === '-' ) )
        {
            $op = $tokens[$i++];
            $right = self::parseUnary( $tokens, $i, $doc );
            if ( $right === false ) return false;
            $left = $op === '+' ? $left + $right : $left - $right;
        }
        return $left;
    }

    protected static function parseUnary( array $tokens, &$i, array $doc )
    {
        if ( $i >= count( $tokens ) )
            return false;

        $token = $tokens[$i];

        if ( $token === '~' )
        {
            $i++;
            $operand = self::parseUnary( $tokens, $i, $doc );
            return $operand === false ? false : ~$operand;
        }
        if ( $token === '-' )
        {
            $i++;
            $operand = self::parseUnary( $tokens, $i, $doc );
            return $operand === false ? false : -$operand;
        }
        if ( $token === '(' )
        {
            $i++;
            $inner = self::parseBitOr( $tokens, $i, $doc );
            if ( $inner === false || $i >= count( $tokens ) || $tokens[$i] !== ')' )
                return false;
            $i++;
            return $inner;
        }
        if ( preg_match( '/^\d+$/', $token ) )
        {
            $i++;
            return (int)$token;
        }
        if ( preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $token ) )
        {
            $i++;
            // A column of this row. Absent or non-numeric behaves as 0, the way
            // the database treats NULL in these masks.
            if ( !array_key_exists( $token, $doc ) )
                return 0;
            $fieldValue = $doc[$token];
            return is_numeric( $fieldValue ) ? (int)$fieldValue : 0;
        }

        return false;
    }

    /**
     * Read the index definitions out of a CREATE TABLE body.
     *
     * Only the parts MongoDB can act on are taken: the key clauses. Column
     * definitions and storage options carry nothing a collection can hold, so
     * they are skipped rather than translated.
     *
     * The names mirror MySQL's, because autoIncrementField() looks for an
     * index called PRIMARY and expMongoSchema writes the same names when it
     * builds collections from a .dba.
     *
     * @param string $body the text between the outer brackets
     * @return array indexName => array( 'fields' => array, 'unique' => bool )
     */
    /**
     * The column names of the body of a CREATE TABLE, in order (the clauses that are not a key or a constraint).
     *
     * @param string $body
     * @return string[]
     */
    static function parseCreateTableColumns( $body )
    {
        $columns = array();
        foreach ( self::splitSqlList( $body ) as $clause )
        {
            $clause = trim( $clause );
            if ( preg_match( '/^(PRIMARY|UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN|CHECK|FULLTEXT|SPATIAL)\b/i', $clause ) )
                continue;
            if ( preg_match( '/^[`"]?(\w+)[`"]?\s+\w/', $clause, $m ) )
                $columns[] = $m[1];
        }
        return $columns;
    }

    /**
     * The extra single-field indexes a profile with index_every_field needs (Azure Cosmos DB for MongoDB sorts only
     * on an indexed field): one for every column that does not already lead an index, named exp_sort_<column>.
     *
     * @param array $profile expMongoWireProfile
     * @param string[] $columns
     * @param array $indexes name => array( 'fields' => string[] ), as parseCreateTableIndexes() gives them
     * @return array index name => key document
     */
    static function sortIndexes( array $profile, array $columns, array $indexes )
    {
        if ( empty( $profile['index_every_field'] ) )
            return array();
        $leading = array();
        foreach ( $indexes as $index )
            if ( !empty( $index['fields'] ) )
                $leading[reset( $index['fields'] )] = true;
        $extra = array();
        foreach ( $columns as $column )
            if ( !isset( $leading[$column] ) )
                $extra['exp_sort_' . $column] = array( $column => 1 );
        return $extra;
    }

    /**
     * The columns of the body of a CREATE TABLE that may be NULL and have no other default, as uniqueIndexFilter() reads
     * them.
     *
     * @param string $body
     * @return array column => array( 'type' => 'varchar' or 'int' ); a column that is neither text nor number is left out
     */
    static function parseCreateTableNullable( $body )
    {
        $nullable = array();
        foreach ( self::splitSqlList( $body ) as $clause )
        {
            $clause = trim( $clause );
            if ( preg_match( '/^(PRIMARY|UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN|CHECK|FULLTEXT|SPATIAL)\b/i', $clause )
              || !preg_match( '/^[`"]?(\w+)[`"]?\s+(\w+)/', $clause, $m )
              || preg_match( '/\bNOT\s+NULL\b|\bPRIMARY\s+KEY\b|\bAUTO_INCREMENT\b|\bSERIAL\b|\bDEFAULT\s+(?!NULL\b)/i', $clause ) )
                continue;
            if ( preg_match( '/char|text/i', $m[2] ) )
                $nullable[$m[1]] = array( 'type' => 'varchar' );
            elseif ( preg_match( '/int|decimal|numeric|float|double|real/i', $m[2] ) )
                $nullable[$m[1]] = array( 'type' => 'int' );
        }
        return $nullable;
    }

    /**
     * What a unique index covers, so that several rows may have no value, as in SQL: MongoDB counts a missing or null
     * value as a value and allows it once. Every column that may be NULL gets the condition that it has a value, written
     * as a range, which a search for one value lies in, so that the index still answers it. The Exponential Platform makes
     * the same index in a shared database. Pure.
     *
     * @param string[] $fields the columns of the index
     * @param array $columns column => array( 'type', 'not_null', 'default' ) as a .dba file or declaredColumns() has them
     * @return array the partialFilterExpression, empty when no column may be NULL
     */
    static function uniqueIndexFilter( array $fields, array $columns )
    {
        $filter = array();
        foreach ( $fields as $field )
            if ( isset( $columns[$field]['type'] ) && empty( $columns[$field]['not_null'] ) && !isset( $columns[$field]['default'] )
                 && $columns[$field]['type'] !== 'auto_increment' )
                $filter[$field] = array( '$gte' => preg_match( '/char|text/', $columns[$field]['type'] ) ? '' : -INF );
        return $filter;
    }

    /**
     * Makes an index of a table. An index of that name that an earlier version made without the condition of
     * uniqueIndexFilter() stays (the upgrade step 6.0.15-mongodb-corrections replaces it), and a database that has no
     * partial indexes gets the plain one.
     *
     * @param MongoDB\Collection|expMongoDBTransactionCollection $collection
     * @param array $keyDoc
     * @param array $options name, unique
     * @param array $columns see uniqueIndexFilter()
     */
    function createTableIndex( $collection, array $keyDoc, array $options, array $columns )
    {
        $filter = !empty( $options['unique'] ) && $options['name'] !== 'PRIMARY' ? self::uniqueIndexFilter( array_keys( $keyDoc ), $columns ) : array();
        if ( $filter )
        {
            try
            {
                $collection->createIndex( $keyDoc, $options + array( 'partialFilterExpression' => $filter ) );
                return;
            }
            catch ( Exception $e )
            {
                // 85 IndexOptionsConflict, 86 IndexKeySpecsConflict
                $profile = $this->wireProfile();
                if ( !in_array( (int)$e->getCode(), array( 85, 86 ), true ) && $profile['name'] === 'mongodb' )
                    throw $e;
            }
        }
        $collection->createIndex( $keyDoc, $options );
    }

    static function parseCreateTableIndexes( $body )
    {
        $indexes = array();
        $unnamed = 0;

        foreach ( self::splitSqlList( $body ) as $clause )
        {
            $clause = trim( $clause );

            if ( preg_match( '/^PRIMARY\s+KEY\s*\((.+?)\)/is', $clause, $m ) )
            {
                $indexes['PRIMARY'] = array( 'fields' => self::parseIndexFieldList( $m[1] ), 'unique' => true );
                continue;
            }

            if ( preg_match( '/^(UNIQUE)\s+(?:KEY|INDEX)\s*[`"]?(\w*)[`"]?\s*\((.+?)\)/is', $clause, $m )
              || preg_match( '/^()(?:KEY|INDEX)\s*[`"]?(\w*)[`"]?\s*\((.+?)\)/is', $clause, $m ) )
            {
                $name = $m[2] !== '' ? $m[2] : 'idx_' . ( ++$unnamed );
                $indexes[$name] = array(
                    'fields' => self::parseIndexFieldList( $m[3] ),
                    'unique' => strtoupper( $m[1] ) === 'UNIQUE',
                );
                continue;
            }

            // A column definition carrying its own UNIQUE marker.
            if ( preg_match( '/^[`"]?(\w+)[`"]?\s+[\w()]+.*\bUNIQUE\b/is', $clause, $m ) )
                $indexes[$m[1]] = array( 'fields' => array( $m[1] ), 'unique' => true );
        }

        return $indexes;
    }

    /**
     * Turn "`a`, b(64), c" from an index clause into plain field names.
     * A prefix length is a MySQL storage detail with no MongoDB equivalent.
     */
    static function parseIndexFieldList( $text )
    {
        $fields = array();
        foreach ( explode( ',', $text ) as $field )
        {
            $field = trim( $field );
            $field = preg_replace( '/\(\s*\d+\s*\)\s*$/', '', $field );
            $field = trim( $field, " \t`\"[]" );
            if ( $field !== '' )
                $fields[] = $field;
        }
        return $fields;
    }

    /**
     * The statement with a short mark in place of each long text value and each long list of values, for a pattern that
     * looks at the clauses around them. strtr() with $values puts them back.
     *
     * @param string $sql
     * @param string[] $values set to mark => what it stands for
     * @return string
     */
    static function shortenLongValues( $sql, &$values )
    {
        $values = array();
        $short = '';
        $length = strlen( $sql );
        $sign = "\x01"; // no text value of the statement begins with it
        while ( strpos( $sql, "'" . $sign ) !== false )
            $sign .= "\x01";
        for ( $i = 0; $i < $length; )
        {
            $plain = strcspn( $sql, "'(", $i );
            $short .= substr( $sql, $i, $plain );
            $i += $plain;
            if ( $i >= $length )
                break;
            if ( $sql[$i] === "'" )
                $end = self::endOfText( $sql, $i );
            else
            {
                // a list: numbers and texts with commas between them, up to the closing bracket
                $end = $i + 1;
                do
                {
                    $end += strspn( $sql, "0123456789-+., \t\r\n", $end );
                    $text = $end < $length && $sql[$end] === "'";
                    if ( $text )
                        $end = self::endOfText( $sql, $end );
                }
                while ( $text );
                $end = $end < $length && $sql[$end] === ')' ? $end + 1 : $i + 1;
            }
            $value = substr( $sql, $i, $end - $i );
            if ( $end - $i > 1000 )
            {
                $mark = "'" . $sign . count( $values ) . "'";
                if ( $sql[$i] === '(' )
                    $mark = '( ' . $mark . ' )';
                $values[$mark] = $value;
                $value = $mark;
            }
            $short .= $value;
            $i = $end;
        }
        return $short;
    }

    /**
     * The position after the text value that starts with the quote at $start: a backslash carries the next character
     * with it, '' is one quote.
     *
     * @param string $sql
     * @param int $start
     * @return int the length of $sql when the value has no end
     */
    private static function endOfText( $sql, $start )
    {
        $length = strlen( $sql );
        for ( $i = $start + 1; $i < $length; $i += 2 )
        {
            $i += strcspn( $sql, "'\\", $i );
            if ( $i < $length && $sql[$i] === "'" && ( $i + 1 >= $length || $sql[$i + 1] !== "'" ) )
                return $i + 1;
        }
        return $length;
    }

    /**
     * The assignments and the condition of an UPDATE: the text from $offset on up to the first WHERE outside a quoted
     * value, and the text after it. Read step by step, so that neither the length of a value nor the word WHERE in it
     * matters.
     *
     * @param string $sql
     * @param int $offset the position after SET
     * @return string[]|false array( assignments, condition ), false without a WHERE
     */
    static function splitSetAndWhere( $sql, $offset )
    {
        $length = strlen( $sql );
        for ( $i = $offset; $i < $length; )
        {
            $plain = substr( $sql, $i, strcspn( $sql, "'", $i ) );
            if ( preg_match( '/\sWHERE\s/i', $plain, $m, PREG_OFFSET_CAPTURE ) )
            {
                $clauses = array( trim( substr( $sql, $offset, $i + $m[0][1] - $offset ) ), trim( substr( $sql, $i + $m[0][1] + 7 ) ) );
                return $clauses[0] !== '' && $clauses[1] !== '' ? $clauses : false;
            }
            $i += strlen( $plain );
            if ( $i < $length )
                $i = self::endOfText( $sql, $i );
        }
        return false;
    }

    /**
     * Split "( a, b ), ( c, d )" into the text of each tuple, respecting
     * quotes so a bracket or comma inside a string does not end one early.
     */
    static function splitSqlTuples( $text )
    {
        $tuples = array();
        $depth = 0;
        $inQuote = false;
        $current = '';
        $length = strlen( $text );

        for ( $i = 0; $i < $length; $i++ )
        {
            $char = $text[$i];

            if ( $inQuote )
            {
                if ( $char === '\\' && $i + 1 < $length )
                {
                    $current .= $char . $text[++$i];
                    continue;
                }
                if ( $char === "'" )
                {
                    // A doubled quote is an escaped one, not the end.
                    if ( $i + 1 < $length && $text[$i + 1] === "'" )
                    {
                        $current .= "''";
                        $i++;
                        continue;
                    }
                    $inQuote = false;
                }
                $current .= $char;
                continue;
            }

            if ( $char === "'" )
            {
                $inQuote = true;
                $current .= $char;
                continue;
            }
            if ( $char === '(' )
            {
                $depth++;
                if ( $depth === 1 )
                    continue;   // the tuple's own opening bracket
            }
            elseif ( $char === ')' )
            {
                $depth--;
                if ( $depth === 0 )
                {
                    $tuples[] = $current;
                    $current = '';
                    continue;
                }
            }

            if ( $depth >= 1 )
                $current .= $char;
        }

        return $tuples;
    }

    /**
     * What an INSERT ... SELECT copies into each column: a field of the source rows (a column name, also with its
     * table or an alias) or a literal (a number or a quoted string). Anything else, or a count that differs from the
     * columns, gives false: the statement is refused rather than half copied.
     *
     * @param string[] $columns the columns of the INSERT
     * @param string[] $selectList the expressions of the SELECT (splitSqlList())
     * @return array|false column => array( 'field' => name or null, 'literal' => SQL literal or null )
     */
    static function insertSelectPlan( array $columns, array $selectList )
    {
        if ( count( $columns ) !== count( $selectList ) || !$columns )
            return false;
        $plan = array();
        foreach ( array_values( $columns ) as $index => $column )
        {
            $expression = trim( preg_replace( '/\s+AS\s+\w+$/i', '', trim( $selectList[$index] ) ) );
            if ( !preg_match( '/^\w+$/', $column ) )
                return false;
            if ( preg_match( '/^-?\d+(\.\d+)?$/', $expression ) || preg_match( "/^'(?:[^']|'')*'$/", $expression ) )
                $plan[$column] = array( 'field' => null, 'literal' => $expression );
            else if ( preg_match( '/^(?:\w+\.)?([A-Za-z_]\w*)$/', $expression, $m ) && strtoupper( $m[1] ) !== 'NULL' )
                $plan[$column] = array( 'field' => $m[1], 'literal' => null );
            else
                return false;
        }
        return $plan;
    }

    /**
     * Split one tuple's text on top-level commas, keeping quoted commas.
     */
    static function splitSqlList( $text )
    {
        $values = array();
        $inQuote = false;
        $depth = 0;
        $current = '';
        $length = strlen( $text );

        for ( $i = 0; $i < $length; $i++ )
        {
            $char = $text[$i];

            if ( $inQuote )
            {
                if ( $char === '\\' && $i + 1 < $length )
                {
                    $current .= $char . $text[++$i];
                    continue;
                }
                if ( $char === "'" )
                {
                    if ( $i + 1 < $length && $text[$i + 1] === "'" )
                    {
                        $current .= "''";
                        $i++;
                        continue;
                    }
                    $inQuote = false;
                }
                $current .= $char;
                continue;
            }

            if ( $char === "'" )
            {
                $inQuote = true;
                $current .= $char;
                continue;
            }
            if ( $char === '(' ) $depth++;
            if ( $char === ')' ) $depth--;

            if ( $char === ',' && $depth === 0 )
            {
                $values[] = trim( $current );
                $current = '';
                continue;
            }
            $current .= $char;
        }

        if ( trim( $current ) !== '' )
            $values[] = trim( $current );

        return $values;
    }

    /**
     * Turn one SQL literal into the PHP value it should be stored as, so an
     * integer column does not arrive in the document as a string.
     */
    /**
     * The numeric columns of a table, taken from the shipped .dba schema.
     *
     * MongoDB stores whatever type it is handed, and the two halves of this
     * driver disagreed about a quoted number: an INSERT wrote '1' as the
     * string "1", while a WHERE looked for the integer 1. A row written by
     * raw SQL could therefore never be found by raw SQL again.
     *
     * The consequences were not limited to lookups. MongoDB's $inc refuses a
     * string, so "SET object_count = object_count + 1" failed on every word
     * the search indexer touched, and the index stayed at fourteen objects out
     * of two hundred and eighty four.
     *
     * Guessing from the literal is not good enough - a digits-only value in a
     * genuinely textual column, a remote_id for instance, would be turned into
     * a number and stop matching what eZPersistentObject writes there. The
     * .dba is the same description the collections were built from, so it is
     * what decides the type.
     *
     * @param string $table
     * @return array column => 'int'|'float'
     */
    static function numericColumns( $table )
    {
        if ( self::$NumericColumns === null )
            self::$NumericColumns = self::loadNumericColumns();

        return isset( self::$NumericColumns[$table] ) ? self::$NumericColumns[$table] : array();
    }

    static protected $NumericColumns = null;

    /**
     * The columns of a table as the shipped .dba schema declares them, read
     * together with numericColumns().
     *
     * A collection has no columns: a document written before a column was
     * added to the schema simply has no such field, where a SQL table gives
     * every row the column's default. The declared default is what lets the
     * WHERE translation and the SELECT results treat a missing field as the
     * SQL engines treat the column (see declaredDefault()).
     *
     * @param string $table
     * @return array column => array( 'type' => string, 'not_null' => bool, 'default' => mixed|null )
     */
    static function declaredColumns( $table )
    {
        if ( self::$DeclaredColumns === null )
        {
            self::$DeclaredColumns = array();
            if ( self::$NumericColumns === null )
                self::$NumericColumns = self::loadNumericColumns();
        }

        return isset( self::$DeclaredColumns[$table] ) ? self::$DeclaredColumns[$table] : array();
    }

    /**
     * The value a SQL engine gives a column of a row that never had it
     * written: the declared default of a NOT NULL column, typed as the column
     * is. Null when the column is not declared, may be NULL, or has no
     * default - a missing field then stays missing.
     *
     * @param string $table
     * @param string $column
     * @return array|null array( value ), or null for none
     */
    static function declaredDefault( $table, $column )
    {
        if ( (string)$table === '' || strpos( (string)$column, '.' ) !== false )
            return null;
        $columns = self::declaredColumns( $table );
        if ( !isset( $columns[$column] ) )
            return null;
        $field = $columns[$column];
        if ( empty( $field['not_null'] ) || $field['default'] === null || $field['default'] === false )
            return null;
        $numeric = self::numericColumns( $table );
        $default = $field['default'];
        if ( isset( $numeric[$column] ) && is_numeric( $default ) )
            $default = $numeric[$column] === 'int' ? (int)$default : (float)$default;
        else if ( is_scalar( $default ) )
            $default = (string)$default;
        else
            return null;
        return array( $default );
    }

    /** @var array|null table => column => declaration, from the .dba files; null: not read yet */
    static protected $DeclaredColumns = null;

    /**
     * Read every .dba the installation ships and note the numeric columns
     * (and, for declaredColumns(), every column's declaration).
     * Done once per request; the files are plain PHP and stay in the opcode
     * cache.
     */
    static protected function loadNumericColumns()
    {
        $map = array();
        $declared = array();

        $root = class_exists( 'eZSys' ) ? eZSys::rootDir() : '.';
        $files = array( $root . '/share/db_schema.dba' );

        if ( class_exists( 'eZExtension' ) )
        {
            // without a full kernel (the driver on its own, as in its unit tests) the extensions cannot be listed
            try
            {
                foreach ( (array) eZExtension::activeExtensions() as $extension )
                    $files[] = $root . '/extension/' . $extension . '/share/db_schema.dba';
            }
            catch ( Throwable $e )
            {
            }
        }

        // auto_increment is the .dba's type of the generated primary key, an integer on every engine: read as text, the
        // id of every kernel table was a TEXT column in the SQL fallback's copy, where 10 = '10' is false, so a join on
        // it ("e.id = c.edition_contentobject_id") found nothing; and a quoted id in an IN list stayed text
        $integerTypes = array( 'int', 'integer', 'bigint', 'smallint', 'tinyint', 'mediumint', 'auto_increment' );
        $floatTypes   = array( 'float', 'double', 'decimal', 'numeric' );

        foreach ( $files as $file )
        {
            // without the schema class (the driver loaded on its own) there is nothing to read the files with
            if ( !is_readable( $file ) || !class_exists( 'eZDbSchema' ) )
                continue;

            $schema = eZDbSchema::readArray( $file );
            if ( !is_array( $schema ) )
                continue;

            foreach ( $schema as $tableName => $definition )
            {
                if ( !is_array( $definition ) || !isset( $definition['fields'] )
                  || !is_array( $definition['fields'] ) )
                    continue;

                foreach ( $definition['fields'] as $column => $field )
                {
                    $type = isset( $field['type'] ) ? strtolower( (string) $field['type'] ) : '';
                    $declared[$tableName][$column] = array(
                        'type'     => $type,
                        'not_null' => !empty( $field['not_null'] ),
                        'default'  => array_key_exists( 'default', (array)$field ) ? $field['default'] : null );
                    if ( in_array( $type, $integerTypes, true ) )
                        $map[$tableName][$column] = 'int';
                    elseif ( in_array( $type, $floatTypes, true ) )
                        $map[$tableName][$column] = 'float';
                }
            }
        }

        self::$DeclaredColumns = $declared;
        return $map;
    }

    /**
     * The parts of an SQL text between its commas; a comma in a text value separates nothing (pure).
     *
     * @param string $sql
     * @return string[]
     */
    static function splitOutsideTexts( $sql )
    {
        $parts = array();
        $start = 0;
        foreach ( explode( ',', eZSQLite3DB::blankLiterals( $sql ) ) as $part )
        {
            $parts[] = substr( $sql, $start, strlen( $part ) );
            $start += strlen( $part ) + 1;
        }
        return $parts;
    }

    /**
     * An SQL text without the prefix "$alias." of its column names; a text value that holds it stays as it is (pure).
     *
     * @param string $sql
     * @param string $alias
     * @return string
     */
    static function withoutAlias( $sql, $alias )
    {
        preg_match_all( '/\b' . preg_quote( $alias, '/' ) . '\./', eZSQLite3DB::blankLiterals( $sql ), $found, PREG_OFFSET_CAPTURE );
        foreach ( array_reverse( $found[0] ) as $prefix )
            $sql = substr_replace( $sql, '', $prefix[1], strlen( $prefix[0] ) );
        return $sql;
    }

    /**
     * castSqlLiteral(), with the column's declared type applied.
     *
     * Use this wherever a value is written, so what goes into a document is
     * the type the schema says the column holds rather than the type the SQL
     * happened to quote it as.
     */
    static function castSqlLiteralForColumn( $literal, $table, $column )
    {
        $value = self::castSqlLiteral( $literal );

        // an unquoted number written into a declared text column is text, as a SQL engine stores it: kept as a
        // number it no longer matched the column's other values (a Section limitation written "VALUES ( 5, 1 )"
        // was not found by eZPolicyLimitation::findByType(), and Section > view left its policies out)
        if ( ( is_int( $value ) || is_float( $value ) ) && !isset( self::numericColumns( $table )[$column] ) )
        {
            $declared = self::declaredColumns( $table );
            $textTypes = array( 'char', 'varchar', 'text', 'tinytext', 'mediumtext', 'longtext' );
            if ( isset( $declared[$column] ) && in_array( $declared[$column]['type'], $textTypes, true ) )
                return trim( (string)$literal );
        }

        if ( !is_string( $value ) || $value === '' )
            return $value;

        $numeric = self::numericColumns( $table );
        if ( !isset( $numeric[$column] ) )
            return $value;

        if ( $numeric[$column] === 'int' && preg_match( '/^-?\d+$/', $value ) )
            return (int) $value;
        if ( $numeric[$column] === 'float' && is_numeric( $value ) )
            return (float) $value;

        return $value;
    }

    static function castSqlLiteral( $literal )
    {
        $literal = trim( (string)$literal );

        if ( $literal === '' )
            return '';
        if ( strcasecmp( $literal, 'NULL' ) === 0 )
            return null;
        if ( preg_match( "/^'(.*)'$/s", $literal, $m ) )
        {
            $value = str_replace( "''", "'", $m[1] );
            return stripslashes( $value );
        }
        if ( preg_match( '/^-?\d+$/', $literal ) )
            return (int)$literal;
        if ( is_numeric( $literal ) )
            return (float)$literal;

        return $literal;
    }

    /**
     * Releases this process's client for this instance's connection URI. Another instance on the
     * same URI, or this one used again, gets a new client from getClient().
     *
     * The driver (ext-mongodb) may keep the underlying connection pool for the process and reuse it
     * for the next client; it resets that pool itself in a forked child.
     */
    function close()
    {
        $this->rollbackQuery();
        if ( self::$ClientsPid === getmypid() )
            unset( self::$Clients[$this->clientUri()] );
        $this->IsConnected = false;
    }
}
