<?php

class eZSQLite3DB extends eZDBInterface
{
    function __construct( $parameters )
    {
        parent::__construct( $parameters );

        // A read replica ([DatabaseSettings] UseSlaveServer) does not apply to SQLite: the database is one file on
        // one server, which every statement reads and writes. The setting and SlaveServerArray[] are ignored, so a
        // site whose settings carry them (a copy of a MySQL or PostgreSQL site's) works unchanged (6.0.15).
        if ( $this->UseSlaveServer )
        {
            eZDebugSetting::writeDebug( 'kernel-db-sqlite', 'UseSlaveServer is ignored: SQLite has no read replica', __METHOD__ );
            $this->UseSlaveServer = false;
        }

        if ( !extension_loaded( 'sqlite3' ) )
        {
            if ( function_exists( 'eZAppendWarningItem' ) )
            {
                eZAppendWarningItem( array( 'error' => array( 'type' => 'ezdb',
                                                              'number' => eZDBInterface::ERROR_MISSING_EXTENSION ),
                                            'text' => 'SQLite3 extension was not found, the DB handler will not be initialized.' ) );
                $this->IsConnected = false;
            }
            eZDebug::writeError( 'SQLite3 extension was not found, the DB handler will not be initialized.', 'eZSQLite3DB' );
            return;
        }

        if ( $this->DBConnection === false && $this->DB !== null )
        {
            $this->DBConnection = $this->connect( $this->DB );
            // As the MySQL driver does: the callers (the setup wizard, index.php)
            // expect this exception for a database that cannot be reached
            if ( !$this->IsConnected )
                throw new eZDBNoConnectionException( self::filePath( $this->DB ), $this->ErrorMessage, $this->ErrorNumber );
        }


        // The connection's settings first: they include the busy timeout, and
        // until it is set any statement that meets a lock fails at once.
        $this->applyPragmas();
        $this->useWAL();

        // Initialize TempTableList
        $this->TempTableList = array();

        eZDebug::createAccumulatorGroup( 'sqlite3_total', 'SQLite3 Total' );
    }

    /**
     * The connection's settings, from site.ini [DatabaseSettings]
     * SQLitePragmas[] ("name=value"), after these defaults. SQLite's own
     * defaults are made for safety on any hardware, not for a web site:
     *
     * - synchronous=NORMAL: with WAL still crash-safe; FULL synced every commit
     * - cache_size=-65536: 64 MB of page cache (the default was 2 MB)
     * - mmap_size=268435456: read the file through 256 MB of mapped memory,
     *   no read() call and copy per page
     * - temp_store=MEMORY: sorts and temporary tables in memory, not on disk
     * - busy_timeout: how long a statement waits for a lock instead of failing
     *   at once (0 made a request that met another's write fail), from
     *   configuredStatementWaitMs(): 5 s in a web request, 30 s on the command line
     *
     * Applied at every connection: most PRAGMAs belong to the connection.
     */
    protected function applyPragmas()
    {
        if ( !$this->DBConnection )
            return;
        $pragmas = array( 'synchronous' => 'NORMAL', 'cache_size' => '-65536', 'mmap_size' => '268435456',
                          'temp_store' => 'MEMORY', 'busy_timeout' => (string)self::configuredStatementWaitMs() );
        $ini = eZINI::instance();
        if ( $ini->hasVariable( 'DatabaseSettings', 'SQLitePragmas' ) )
        {
            foreach ( (array)$ini->variable( 'DatabaseSettings', 'SQLitePragmas' ) as $line )
            {
                $line = trim( (string)$line );
                $eq = strpos( $line, '=' );
                if ( $line === '' || $eq === false || $eq === 0 )
                    continue;
                $name = strtolower( trim( substr( $line, 0, $eq ) ) );
                $value = trim( substr( $line, $eq + 1 ) );
                if ( !preg_match( '/^[a-z_]+$/', $name ) || !preg_match( '/^[A-Za-z0-9_-]+$/', $value ) )
                    continue;   // a PRAGMA is not a place for anything else
                $pragmas[$name] = $value;
            }
        }
        // The driver always works in WAL mode (useWAL()). Setting another mode first changed the file at every
        // connection, back and forth, and waited for every other connection to it.
        unset( $pragmas['journal_mode'] );
        // The busy timeout before the rest, so they wait for a lock as well. An explicit
        // SQLitePragmas[]=busy_timeout=<ms> still wins over SQLiteBusyTimeout, as it did before that setting.
        $this->StatementWaitMs = max( 0, (int)$pragmas['busy_timeout'] );
        $this->DBConnection->busyTimeout( $this->StatementWaitMs );
        unset( $pragmas['busy_timeout'] );
        foreach ( $pragmas as $name => $value )
        {
            @$this->DBConnection->exec( "PRAGMA $name = $value" );
        }
    }

    /**
     * WAL mode (https://www.sqlite.org/wal.html): readers and one writer at a
     * time without blocking each other. The mode is kept in the database file,
     * so it is switched on once, when the database is not in it yet, instead of
     * by every connection. Asking for it takes a lock; asked for at every
     * connection, before the busy timeout was set, it failed at once whenever
     * another process had the database to itself for a moment (WAL recovery, a
     * checkpoint), and error.log got "PRAGMA journal_mode = wal; -- database is
     * locked" for a request that then worked.
     */
    protected function useWAL()
    {
        if ( !$this->DBConnection )
            return;
        $mode = @$this->DBConnection->querySingle( 'PRAGMA journal_mode' );
        if ( is_string( $mode ) && strtolower( $mode ) === 'wal' )
            return;
        $this->query( 'PRAGMA journal_mode = wal;' );
    }

    /**
     * The directory a database named without a path lives in, relative to
     * the installation root. Below var/storage, which the shipped .htaccess
     * sends to index.php and which Velocity's static allow-list leaves out;
     * .db is not a served extension of either.
     */
    const STORAGE_DIRECTORY = 'var/storage/sqlite3';

    /// The lock files' directory of a database in a LiteFS mount, when SQLiteLockDirectory is empty
    const LITEFS_LOCK_DIRECTORY = 'var/sqlite-locks';

    /**
     * The range of an integer column: SQLite stores INTEGER as a signed 64-bit number, the range of a PHP
     * integer here (eZDBInterface::clampInteger()).
     *
     * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3774a54ead), Copyright (C) Mugo Web, GPL v2
     *
     * @var int
     */
    const MAX_INT = PHP_INT_MAX;

    /** @var int see MAX_INT */
    const MIN_INT = PHP_INT_MIN;

    /**
     * The file a DatabaseSettings Database value names: an absolute path as
     * it is (a Doctrine/SQLite URL bridged in), ":memory:", or a name in
     * STORAGE_DIRECTORY.
     *
     * @param string $fileName
     * @return string
     */
    public static function filePath( $fileName )
    {
        $fileName = (string)$fileName;
        if ( $fileName === ':memory:' )
            return $fileName;
        if ( eZDir::isAbsolutePath( $fileName ) )
            return $fileName;
        return eZDir::path( array( self::STORAGE_DIRECTORY, $fileName ) );
    }

    /**
     * The SQLCipher key of the database, from [DatabaseSettings] SQLiteEncryptionKey; '' for none (an unencrypted
     * file). The setting names where the key is, so that it is never written into site.ini itself:
     *
     *  - env:NAME     the environment variable NAME of the PHP process (the web server's pool, Velocity's envvars)
     *  - file:/path   the first line of a file only the site's user can read
     *  - secret:NAME  secrets.ini [SecretSettings] Secrets[NAME] (an INI file outside the repository; the secret store's
     *                 table cannot hold it: it is in the database the key opens)
     *  - x'<64 hex>'  a raw 256-bit key, as SQLCipher's PRAGMA key takes it
     *
     * Anything else is the passphrase itself (discouraged: site.ini is not a secret).
     *
     * @return string
     */
    public static function encryptionKey()
    {
        if ( !class_exists( 'eZINI' ) )
            return '';
        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'DatabaseSettings', 'SQLiteEncryptionKey' ) )
            return '';
        return self::resolveEncryptionKey( (string)$ini->variable( 'DatabaseSettings', 'SQLiteEncryptionKey' ) );
    }

    /**
     * The key a SQLiteEncryptionKey value names (see encryptionKey()); '' when it names nothing that is there.
     *
     * @param string $value
     * @return string
     */
    public static function resolveEncryptionKey( $value )
    {
        $value = trim( (string)$value );
        if ( $value === '' )
            return '';
        if ( strncmp( $value, 'env:', 4 ) === 0 )
        {
            $key = getenv( substr( $value, 4 ) );
            return is_string( $key ) ? $key : '';
        }
        if ( strncmp( $value, 'file:', 5 ) === 0 )
        {
            $text = @file_get_contents( substr( $value, 5 ) );
            return $text === false ? '' : rtrim( (string)strtok( $text, "\n" ), "\r" );
        }
        if ( strncmp( $value, 'secret:', 7 ) === 0 )
        {
            $secrets = eZINI::instance( 'secrets.ini' );
            $list = $secrets->hasVariable( 'SecretSettings', 'Secrets' ) ? (array)$secrets->variable( 'SecretSettings', 'Secrets' ) : array();
            $name = substr( $value, 7 );
            return isset( $list[$name] ) ? (string)$list[$name] : '';
        }
        return $value;
    }

    /**
     * The PRAGMA key statement of a key: a raw key x'<hex>' as it is, a passphrase quoted (pure).
     *
     * @param string $key
     * @return string
     */
    public static function keyPragma( $key )
    {
        if ( preg_match( "/^x'[0-9a-f]{64}(?:[0-9a-f]{32})?'$/i", $key ) )
            return 'PRAGMA key = "' . $key . '"';
        return "PRAGMA key = '" . str_replace( "'", "''", $key ) . "'";
    }

    /**
     * Opens an encrypted database (SQLCipher): the key as the first statement, then a check that PHP's sqlite3 is
     * SQLCipher (PRAGMA cipher_version answers) and that the key opens the file. False with ErrorMessage set when the
     * setting names a key that is not there, PHP's SQLite is not SQLCipher, or the key is wrong; true without a key.
     *
     * @param SQLite3 $connection
     * @return bool false with ErrorNumber and ErrorMessage set: SQLite's busy code when another process held the lock
     */
    protected function applyEncryptionKey( $connection )
    {
        $this->ErrorNumber = 26;   // SQLITE_NOTADB, unless the database only was busy
        $setting = '';
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance();
            $setting = $ini->hasVariable( 'DatabaseSettings', 'SQLiteEncryptionKey' ) ? trim( (string)$ini->variable( 'DatabaseSettings', 'SQLiteEncryptionKey' ) ) : '';
        }
        if ( $setting === '' )
        {
            $this->ErrorNumber = 0;
            return true;
        }
        $key = self::resolveEncryptionKey( $setting );
        if ( $key === '' )
        {
            $this->ErrorMessage = 'SQLiteEncryptionKey names no key (' . preg_replace( '/^(env|file|secret):.*$/', '$1:...', $setting ) . ' is empty or missing)';
            return false;
        }
        @$connection->exec( self::keyPragma( $key ) );
        $cipher = @$connection->querySingle( 'PRAGMA cipher_version' );
        if ( !is_string( $cipher ) || $cipher === '' )
        {
            $this->ErrorMessage = 'SQLiteEncryptionKey is set, but PHP\'s sqlite3 is not SQLCipher (PRAGMA cipher_version answers nothing): the database is not opened';
            return false;
        }
        // the first read of the file: it waits for a lock like every statement after it
        $connection->busyTimeout( self::configuredStatementWaitMs() );
        if ( @$connection->querySingle( 'SELECT count(*) FROM sqlite_master' ) === false )
        {
            $code = $connection->lastErrorCode();
            if ( self::isBusyCode( $code ) )
            {
                $this->ErrorNumber = $code;
                $this->ErrorMessage = 'database is busy: another process kept the encrypted database locked while it was opened (' . $connection->lastErrorMsg() . ')';
                return false;
            }
            $this->ErrorMessage = 'SQLCipher could not open the database with the key of SQLiteEncryptionKey (a wrong key, or a file that is not encrypted)';
            return false;
        }
        $this->CipherVersion = $cipher;
        $this->ErrorNumber = 0;
        return true;
    }

    /** @var string SQLCipher's version when the database is encrypted, '' otherwise */
    public $CipherVersion = '';

    /**
     * The node LiteFS names as the primary while this node holds a read-only replica of the database (the first line
     * of the .primary file LiteFS keeps in its mount); '' on the primary, or for a file not in a LiteFS mount.
     *
     * @return string
     */
    public function liteFSPrimary()
    {
        $path = self::filePath( (string)$this->DB );
        if ( $path === ':memory:' || $path === '' )
            return '';
        $file = dirname( $path ) . '/.primary';
        clearstatcache( true, $file );
        if ( !is_file( $file ) )
            return '';
        return trim( (string)strtok( (string)@file_get_contents( $file ), "\n" ) );
    }

    /**
     * The lock file of the writer gate or queue: next to the database (<database>.writer-lock), or in
     * [DatabaseSettings] SQLiteLockDirectory when set. A database in a LiteFS mount gets var/sqlite-locks without the
     * setting: the mount holds databases only, and one other file created there stops LiteFS creating journals.
     *
     * The name is made from the resolved path (resolvedPath()): every process that has the database open uses the same
     * lock file, whether its settings name the file with a relative path, an absolute one or through a link. The
     * SQLite driver of the Exponential Platform names its lock files by the same rule. A relative lock directory is
     * relative to the installation root. On Windows the name is made from lockKey() of the resolved path, and the path
     * of a lock file next to the database is written with "/": one file has one name there too.
     *
     * @param string $path the database file
     * @param string $suffix writer-lock or writer-queue
     * @return string
     */
    public static function lockFilePath( $path, $suffix )
    {
        $dir = '';
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance();
            if ( $ini->hasVariable( 'DatabaseSettings', 'SQLiteLockDirectory' ) )
                $dir = trim( (string)$ini->variable( 'DatabaseSettings', 'SQLiteLockDirectory' ) );
        }
        // A LiteFS mount (its .lag file is in every mount) holds databases only: creating any other file there fails
        // with EIO, and LiteFS then refuses to create the database's own journal until it is mounted again
        $file = self::resolvedPath( $path );
        if ( $dir === '' && is_file( dirname( $file ) . '/.lag' ) )
            $dir = self::LITEFS_LOCK_DIRECTORY;
        if ( $dir === '' )   // next to the file itself; through a linked directory that is the same place
        {
            $beside = is_link( $path ) ? $file : (string)$path;
            return ( DIRECTORY_SEPARATOR === '\\' ? str_replace( '\\', '/', $beside ) : $beside ) . '.' . $suffix;
        }
        if ( !eZDir::isAbsolutePath( $dir ) && class_exists( 'eZSys', false ) )
        {
            $root = rtrim( (string)eZSys::rootDir(), '/' );
            if ( $root !== '' && $root !== getcwd() )
                $dir = $root . '/' . $dir;
        }
        if ( !is_dir( $dir ) && @mkdir( $dir, eZDir::dirMode( 0775 ), true ) && ( $owner = @stat( $file ) ) && ( $made = @lstat( $dir ) ) )
            self::giveToOwnerOf( $dir, $owner, $made );
        return rtrim( $dir, '/' ) . '/' . basename( $file ) . '-' . substr( md5( self::lockKey( $file ) ), 0, 8 ) . '.' . $suffix;
    }

    /**
     * The absolute path of a database file without links. A file that is not there yet is resolved by its directory;
     * a path that cannot be resolved, and ":memory:", are returned as they are.
     *
     * @param string $path
     * @return string
     * @since 6.0.15
     */
    public static function resolvedPath( $path )
    {
        $path = (string)$path;
        if ( $path === '' || $path === ':memory:' )
            return $path;
        $file = realpath( $path );
        if ( $file !== false )
            return $file;
        $directory = realpath( dirname( $path ) );
        return $directory !== false ? rtrim( $directory, '/' . DIRECTORY_SEPARATOR ) . '/' . basename( $path ) : $path;
    }

    /**
     * A resolved path in the one spelling that stands for its file: on Windows, where "\" and "/" separate alike and
     * names ignore case, with "/" and the letters A to Z in lower case; elsewhere the path as it is.
     *
     * @param string $path a path of resolvedPath()
     * @param bool $windows whether the rule of Windows applies
     * @return string
     * @since 6.0.15
     */
    public static function lockKey( $path, $windows = DIRECTORY_SEPARATOR === '\\' )
    {
        return $windows ? strtr( (string)$path, '\\ABCDEFGHIJKLMNOPQRSTUVWXYZ', '/abcdefghijklmnopqrstuvwxyz' ) : (string)$path;
    }

    /**
     * Whether this connection is in a transaction on the SQLite file $file, and so holds its write lock: another
     * connection of the same process that writes to the file would wait for itself (the cluster's SQLite backend asks).
     *
     * @param string $file
     * @return bool
     * @since 6.0.15
     */
    public function isInTransactionOn( $file )
    {
        return $this->InSQLTransaction && $this->IsConnected && $this->DBConnection instanceof SQLite3
               && (string)$file !== '' && (string)$file !== ':memory:'
               && self::lockKey( self::resolvedPath( self::filePath( $this->DB ) ) ) === self::lockKey( self::resolvedPath( $file ) );
    }

    /*!
     \private
     Opens a new connection to a SQLite database and returns the connection
    */
    private function connect( $fileName )
    {
/*
        print( $sql . PHP_EOL . PHP_EOL );

        $backtrace = debug_backtrace();
        $cleanedBackTrace = array();
        foreach ( $backtrace as $call )
        {
            $item = '';
            if ( isset( $call['class'] ) )
            {
                $item .= $call['class'];
            }

            if ( isset( $call['type'] ) )
            {
                $item .= $call['type'];
            }

            $item .= $call['function'] . " in file " . $call['file'] . " line " . $call['line'];

            //$item .= var_export( $call['args'], true );
            $cleanedBacktrace[] = $item;
        }

        print( implode( PHP_EOL, $cleanedBacktrace ) . PHP_EOL . PHP_EOL );
*/
        $connection = false;
        $error = 0;
        $openError = false;

        $maxAttempts = $this->connectRetryCount() + 1;
        $waitTime = $this->connectRetryWaitTime();
        $numAttempts = 1;
        $fullPath = self::filePath( $fileName );
        $refused = expTestRunDatabase::fileReason( 'sqlite', $fullPath );
        if ( $refused !== null )
        {
            $this->IsConnected = false;
            throw new eZDBNoConnectionException( 'sqlite', $refused, 0 );
        }

        $directoryPath = dirname( $fullPath );
        while ( ( $connection == false || $error !== 0 ) && $numAttempts <= $maxAttempts )
        {
            // SQLite3 creates the file itself (SQLITE3_OPEN_CREATE); only the
            // directory has to be there. A directory that cannot be created,
            // or a file that cannot be opened, is a failed connection, not a
            // PHP warning followed by an uncaught exception.
            if ( $fullPath !== ':memory:' && !is_dir( $directoryPath ) )
                @mkdir( $directoryPath, eZDir::dirMode( 0775 ), true );
            try
            {
                $connection = new SQLite3( $fullPath );
                $error = $connection->lastErrorCode();
                // SQLCipher: the key before any other statement ([DatabaseSettings] SQLiteEncryptionKey)
                if ( $error === 0 && $fullPath !== ':memory:' && !$this->applyEncryptionKey( $connection ) )
                {
                    $openError = $this->ErrorMessage;
                    $connection->close();
                    $connection = false;
                    $error = $this->ErrorNumber;
                    break;
                }
                if ( $error !== 0 && $this->OutputSQL )
                {
                    eZDebug::writeDebug( "SQLite3 error code: $error - " . $connection->lastErrorMsg(), __METHOD__ );
                }
            }
            catch ( Exception $e )
            {
                $connection = false;
                $error = -1;
                $openError = $e->getMessage();
            }
            if ( $this->OutputSQL && $connection )
            {
                eZDebug::writeDebug( "Opened SQLite3 database: $fullPath", __METHOD__ );
            }
            $numAttempts++;
        }

        if ( $error !== 0 )
        {
            $this->ErrorNumber = $error;
            $this->ErrorMessage = $connection ? $connection->lastErrorMsg() : $openError . " ($fullPath)";
            eZDebug::writeError( "Connection error: Couldn't connect to database. Please try again later or inform the system administrator. " . $this->ErrorMessage, "eZSQLite3DB" );
            $this->IsConnected = false;
            $connection = false;
        }
        else
        {
            $connection->createFunction( 'md5', array( $this, 'md5UDF' ) );

            // MySQL's bitwise aggregates. The content engine folds language
            // masks with BIT_OR, and SQLite ships no equivalent, so the
            // statement fails and takes the surrounding transaction with it.
            $connection->createAggregate( 'BIT_OR',
                function ( $context, $rows, $value ) { return (int)$context | (int)$value; },
                function ( $context, $rows ) { return (int)$context; }, 1 );
            $connection->createAggregate( 'BIT_AND',
                function ( $context, $rows, $value ) {
                    // -1 is all bits set, the identity for AND.
                    return ( $rows <= 1 ? (int)$value : (int)$context & (int)$value );
                },
                function ( $context, $rows ) { return $rows > 0 ? (int)$context : 0; }, 1 );

            // MySQL's MOD(). eZ Tags reads the main language bit of a language mask with
            // MOD( language_mask, 2 ), and the SQLite builds without the math functions
            // (3.34 among them) do not know it: editing content with a tags field failed
            // with "no such function: MOD" and a failed transaction. NULL for a NULL
            // argument or a zero divisor, as MySQL answers; the sign follows the dividend.
            $connection->createFunction( 'MOD',
                function ( $dividend, $divisor ) {
                    if ( !is_numeric( $dividend ) || !is_numeric( $divisor ) || $divisor == 0 )
                        return null;
                    if ( is_float( $dividend + 0 ) || is_float( $divisor + 0 ) )
                        return fmod( (float)$dividend, (float)$divisor );
                    return (int)$dividend % (int)$divisor;
                }, 2 );

            $this->IsConnected = true;
        }

        return $connection;
    }

    /*!
     \reimp
    */
    function databaseName()
    {
        return 'sqlite';
    }

    /**
     * The SQL dialect of the portable helpers (eZDBInterface::sqlLimit() ...): SQLite (3.24 or later for ON CONFLICT).
     *
     * @return string
     * @since 6.0.15
     */
    public function sqlHelperDialect()
    {
        return 'sqlite';
    }

    /*!
      \reimp
    */
    function bindingType( )
    {
        return eZDBInterface::BINDING_NO;
    }

    /*!
      \reimp
    */
    function bindVariable( $value, $fieldDef = false )
    {
        return $value;
    }

    /*
    */
    function checkCharset( $charset, &$currentCharset )
    {
        return true;
    }

    /*!
     \reimp
    */
    /**
     * Rewrite MySQL's "UPDATE t a INNER JOIN ( sub ) x ON c SET ..." into the
     * "UPDATE t AS a SET ... FROM ( sub ) x WHERE c" form SQLite understands.
     *
     * SQLite has supported UPDATE ... FROM since 3.33 and accepts an alias on
     * the target, so the two say the same thing. The content engine rebuilds
     * its language masks with exactly this shape, and without the rewrite the
     * statement fails and rolls back the install.
     *
     * Anything that does not match is handed back untouched.
     */
    function rewriteJoinedUpdate( $sql )
    {
        if ( !preg_match( '/^\s*UPDATE\s+(\w+)\s+(\w+)\s+INNER\s+JOIN\s*\(/is', $sql, $head ) )
            return $sql;

        // Clauses and brackets are looked for in $blank only, where the text values are blank: a text that reads
        // like SQL ("... a WHERE b ...", ", t.name", an odd bracket) is stored as it is
        $blank = self::blankLiterals( $sql );

        $table = $head[1];
        $alias = $head[2];

        // Find the subquery's closing bracket by counting, so brackets inside
        // it - BIT_OR( ... ), a nested SELECT - do not end it early.
        $open = strpos( $sql, '(', strlen( $head[0] ) - 1 );
        if ( $open === false )
            return $sql;

        $depth = 0;
        $close = false;
        for ( $i = $open, $length = strlen( $sql ); $i < $length; $i++ )
        {
            if ( $blank[$i] === '(' )
                $depth++;
            elseif ( $blank[$i] === ')' )
            {
                $depth--;
                if ( $depth === 0 )
                {
                    $close = $i;
                    break;
                }
            }
        }
        if ( $close === false )
            return $sql;

        $subQuery = substr( $sql, $open + 1, $close - $open - 1 );
        $rest = substr( $sql, $close + 1 );

        if ( !preg_match( '/^\s*(\w+)\s+ON\s+(.+?)\s+SET\s+(.+?)(?:\s+WHERE\s+(.+))?\s*;?\s*$/is',
            substr( $blank, $close + 1 ), $tail, PREG_OFFSET_CAPTURE ) )
        {
            return $sql;
        }

        $subAlias = $tail[1][0];
        $onClause = trim( substr( $rest, $tail[2][1], strlen( $tail[2][0] ) ) );
        $setClause = substr( $rest, $tail[3][1], strlen( $tail[3][0] ) );
        $whereClause = isset( $tail[4] ) ? trim( substr( $rest, $tail[4][1], strlen( $tail[4][0] ) ) ) : '';

        // SQLite wants a bare column on the left of each assignment.
        if ( preg_match_all( '/(?:^|,)\s*(' . preg_quote( $alias, '/' ) . '\.)/', $tail[3][0], $prefixes, PREG_OFFSET_CAPTURE ) )
        {
            foreach ( array_reverse( $prefixes[1] ) as $prefix )
                $setClause = substr_replace( $setClause, '', $prefix[1], strlen( $prefix[0] ) );
        }
        $setClause = trim( $setClause );

        $rewritten = 'UPDATE ' . $table . ' AS ' . $alias
            . ' SET ' . $setClause
            . ' FROM ( ' . trim( $subQuery ) . ' ) ' . $subAlias
            . ' WHERE ' . $onClause
            . ( $whereClause !== '' ? ' AND ( ' . $whereClause . ' )' : '' );

        return $rewritten;
    }

    /**
     * The statement with every text value, quoted name and comment replaced by as many spaces (the quotes stay), so
     * that what looks like SQL can be searched for without finding it inside a text, at the same offsets (pure).
     * A backslash is an ordinary character, as in SQLite. A quote that is never closed blanks the rest.
     *
     * @param string $sql
     * @return string
     * @since 6.0.15
     */
    public static function blankLiterals( $sql )
    {
        $sql = (string)$sql;
        $out = '';
        for ( $i = 0, $n = strlen( $sql ); $i < $n; )
        {
            $plain = strcspn( $sql, "'\"`[-/", $i );
            $out .= substr( $sql, $i, $plain );
            $i += $plain;
            if ( $i >= $n )
                break;
            $c = $sql[$i];
            $next = $i + 1 < $n ? $sql[$i + 1] : '';
            if ( $c === "'" || $c === '"' || $c === '`' )
            {
                $end = $i + 1;
                while ( ( $end = strpos( $sql, $c, min( $end, $n ) ) ) !== false && $end + 1 < $n && $sql[$end + 1] === $c )
                    $end += 2;
                if ( $end === false )
                    return $out . $c . str_repeat( ' ', $n - $i - 1 );
                $out .= $c . str_repeat( ' ', $end - $i - 1 ) . $c;
                $i = $end + 1;
                continue;
            }
            if ( $c === '[' )
            {
                $end = strpos( $sql, ']', $i );
                $end = $end === false ? $n : $end + 1;
            }
            elseif ( $c === '-' && $next === '-' )
            {
                $end = strpos( $sql, "\n", $i );
                $end = $end === false ? $n : $end;
            }
            elseif ( $c === '/' && $next === '*' )
            {
                $end = strpos( $sql, '*/', $i + 2 );
                $end = $end === false ? $n : $end + 2;
            }
            else
            {
                $out .= $c;
                $i++;
                continue;
            }
            $out .= str_repeat( ' ', $end - $i );
            $i = $end;
        }
        return $out;
    }

    function query( $sql, $server = false )
    {
        if ( $this->IsConnected )
        {
            // MySQL session settings the installers emit around bulk loads.
            // SQLite has no such switches - it enforces foreign keys only when
            // asked to, and speaks UTF-8 - so there is nothing to apply and
            // nothing lost, but failing them aborts the surrounding
            // transaction and takes the whole install with it.
            if ( preg_match( '/^\s*SET\s+(?:SESSION\s+|GLOBAL\s+)?(?:FOREIGN_KEY_CHECKS|NAMES|'
                . 'CHARACTER\s+SET|AUTOCOMMIT|SQL_MODE|UNIQUE_CHECKS)\b/i', $sql ) )
            {
                return true;
            }

            // The accumulator counts every statement, as the MySQL and PostgreSQL drivers do: the debug output's
            // number of queries and their time; SQLOutput only decides whether each statement is listed.
            eZDebug::accumulatorStart( 'sqlite3_query', 'sqlite3_total', 'sqlite3_queries' );
            if ( $this->OutputSQL )
            {
                $this->startTimer();
            }

            $sql = $this->rewriteJoinedUpdate( $sql );

            $result = $this->execWaitingForLock( $sql );
            eZDebug::accumulatorStop( 'sqlite3_query' );
            if ( $this->OutputSQL )
            {
                $this->endTimer();

                if ( $this->timeTaken() > $this->SlowSQLTimeout )
                {
                    $this->reportQuery( 'SQLite3DB', $sql, false, $this->timeTaken() );
                }
            }

            if ( !$result )
            {
                // execWaitingForLock() has set the error, with the busy wait's own message when it ran out of time
                $this->ErrorMessage = self::reasonWithoutValues( $this->ErrorMessage );
                eZDebug::writeError( self::failedQueryMessage( $this->ErrorMessage, $sql, 2000, $this->readsBackslashEscapes() ), "eZSQLite3DB" );
                $this->reportError();
            }
            else
            {
                // A write makes the query cache's results for its tables stale.
                eZDBQueryCache::noteWrite( $this, $sql );
                return true;
            }
        }
        else
        {
            self::noteDegraded( 'a statement ran without a connection' );
            eZDebug::writeError( "Trying to do a query without being connected to a database!", "eZSQLite3DB"  );
        }

        return false;
    }

    /**
     * Runs one statement of query(), waiting for the write lock instead of failing at once.
     *
     * A write outside a transaction (eZURL's insert of an external link, a single UPDATE of a cronjob) queues on
     * the writer gate like a transaction's start (acquireWriterGate()), then runs. Without the gate it waited
     * only in SQLite's busy handler, which sleeps up to 100 ms between tries, while the writers on the gate took
     * the lock back within milliseconds of each commit: behind an import's link pass, which writes in a loop of
     * short transactions, every such insert lost each race for its whole busy_timeout and failed with "database
     * is locked", and the online editor's links lost their URL id. A statement that SQLite answers with
     * SQLITE_BUSY or SQLITE_LOCKED without calling the busy handler (WAL recovery, a COMMIT that waits for
     * readers in rollback-journal mode) is tried again with a short, growing pause. Either way the wait ends
     * after the statements' wait (statementWaitMs(), [DatabaseSettings] SQLiteBusyTimeout or
     * SQLiteCLIBusyTimeout), and the error then says the database was busy and for how long.
     *
     * Retrying is safe: a statement that failed for a lock has changed nothing. Inside a transaction the
     * connection holds the write lock already (BEGIN IMMEDIATE), so only a COMMIT can still meet a lock.
     *
     * @param string $sql
     * @return bool
     */
    protected function execWaitingForLock( $sql )
    {
        $start = microtime( true );
        $deadline = $start + $this->StatementWaitMs / 1000;
        $gated = false;
        if ( !$this->InSQLTransaction && !$this->holdsGate() && self::isWriteStatement( $sql ) )
        {
            if ( !$this->acquireWriterGate( $start, $deadline ) )
            {
                $this->ErrorNumber = 5;   // SQLITE_BUSY
                $this->ErrorMessage = $this->busyMessage( 'statement', microtime( true ) - $start );
                return false;
            }
            $gated = $this->HoldsWriterGate;   // false: no gate file, SQLite's own wait does the queueing
        }

        $tries = 0;
        while ( true )
        {
            // The busy handler waits what is left of the statement's wait, never longer
            $this->DBConnection->busyTimeout( (int)max( 1, ( $deadline - microtime( true ) ) * 1000 ) );
            // A failure is reported by query() with its reason and the statement; the warning PHP adds for it
            // said the same a second time
            $result = @$this->DBConnection->exec( $sql );
            if ( $result )
                break;
            $code = $this->DBConnection->lastErrorCode();
            if ( $this->isStaleSnapshot() )
                break;
            // SQLITE_LOCKED inside a transaction is a conflict of this connection with itself; waiting cannot end it
            if ( !self::isBusyCode( $code ) || ( $this->InSQLTransaction && ( $code & 0xff ) == 6 )
                 || microtime( true ) >= $deadline )
                break;
            self::backoff( $tries++, $deadline );
        }
        $this->DBConnection->busyTimeout( $this->StatementWaitMs );

        if ( !$result )
        {
            $this->setError();
            if ( self::isBusyCode( $this->ErrorNumber ) )
                $this->ErrorMessage = $this->isStaleSnapshot() ? self::STALE_SNAPSHOT
                    : $this->busyMessage( 'statement', microtime( true ) - $start );
        }
        if ( $gated )
            $this->releaseWriterGate();
        return (bool)$result;
    }

    /**
     * Whether $sql may write, and so has to queue for the write lock. Reads (SELECT, EXPLAIN, a PRAGMA that only
     * asks) run beside a writer under WAL and never queue; transaction control (BEGIN, COMMIT, ROLLBACK,
     * SAVEPOINT, RELEASE) is not a write of its own. Anything else counts as a write, the safe side.
     *
     * @param string $sql
     * @return bool
     */
    public static function isWriteStatement( $sql )
    {
        // Only the start matters; an import's statement can be megabytes long
        $head = substr( (string)$sql, 0, 4096 );
        $head = preg_replace( '#^(?:\s+|--[^\n]*(?:\n|$)|/\*.*?\*/)+#s', '', $head );
        if ( preg_match( '/^(?:SELECT|EXPLAIN|VALUES|BEGIN|COMMIT|END|ROLLBACK|SAVEPOINT|RELEASE)\b/i', $head ) )
            return false;
        if ( preg_match( '/^PRAGMA\b/i', $head ) )
            return strpos( $head, '=' ) !== false || preg_match( '/\b(?:wal_checkpoint|optimize|incremental_vacuum)\b/i', $head ) === 1;
        return true;
    }

    /**
     * Whether an SQLite result code means another connection held a lock: SQLITE_BUSY (5) or SQLITE_LOCKED (6),
     * extended codes included (SQLITE_BUSY_RECOVERY, SQLITE_BUSY_SNAPSHOT ...).
     *
     * @param int $code
     * @return bool
     */
    public static function isBusyCode( $code )
    {
        $primary = (int)$code & 0xff;
        return $primary === 5 || $primary === 6;
    }

    /** The reason of SQLITE_BUSY_SNAPSHOT, see isStaleSnapshot() */
    const STALE_SNAPSHOT = 'database is busy: a SELECT of this connection is still being read and shows the database before another write; nothing was written';

    /**
     * Whether the last statement failed with SQLITE_BUSY_SNAPSHOT (517): a result of this very connection is still
     * open, and another connection has written since it was read. Waiting never ends that, so it is not tried again.
     *
     * @return bool
     */
    protected function isStaleSnapshot()
    {
        return $this->DBConnection instanceof SQLite3 && $this->DBConnection->lastExtendedErrorCode() === 517;
    }

    /**
     * A pause before the next try at a lock: 2, 4, 8, 16, then 32 ms, with jitter so waiters do not wake
     * together, and never past $deadline.
     *
     * @param int $tries the tries so far
     * @param float $deadline microtime( true ) when the wait ends
     */
    protected static function backoff( $tries, $deadline )
    {
        $ms = ( 2 << min( 4, (int)$tries ) ) * mt_rand( 75, 125 ) / 100;
        $left = ( $deadline - microtime( true ) ) * 1000;
        if ( $left > 0 )
            usleep( (int)( min( $ms, $left ) * 1000 ) );
    }

    /**
     * The message of a statement or a transaction that did not get the lock in time: that the database was
     * busy, how long it waited, the limit and the setting that sets it.
     *
     * @param string $what 'statement' or 'transaction'
     * @param float $waited seconds
     * @return string
     */
    protected function busyMessage( $what, $waited )
    {
        $web = self::isWebProcess();
        if ( $what === 'transaction' )
        {
            $limit = $this->transactionWaitMs() / 1000;
            $setting = $web ? 'SQLiteTransactionWait' : 'SQLiteCLITransactionWait';
            return sprintf( 'database is busy: the transaction could not start within %s s (waited %.1f s, [DatabaseSettings] %s), another write held the lock all that time; nothing was written',
                            self::seconds( $limit ), $waited, $setting );
        }
        $limit = $this->StatementWaitMs / 1000;
        $setting = $web ? 'SQLiteBusyTimeout' : 'SQLiteCLIBusyTimeout';
        return sprintf( 'database is busy: the statement waited %.1f s for another write to end (limit %s s, [DatabaseSettings] %s) and was not run; nothing was written',
                        $waited, self::seconds( $limit ), $setting );
    }

    /// 25 for 25.0, 0.5 for 0.5
    private static function seconds( $value )
    {
        return rtrim( rtrim( sprintf( '%.1f', $value ), '0' ), '.' );
    }

    /**
     * Whether this process answers web requests: PHP-FPM, Apache, or a Velocity worker (PHP's command line SAPI,
     * serving requests). Cronjobs and scripts are the command line and may wait longer for a lock.
     *
     * @return bool
     */
    public static function isWebProcess()
    {
        return PHP_SAPI !== 'cli' || defined( 'QBIX_WEBSERVER' ) || isset( $_SERVER['QBIX_WORKER'] )
               || isset( $_SERVER['VELOCITY'] ) || class_exists( 'Q_WebServer', false );
    }

    /**
     * How long a statement waits for a lock, in ms, as configured: [DatabaseSettings] SQLiteBusyTimeout in a
     * web request (default 5000), SQLiteCLIBusyTimeout on the command line (default 30000: a cronjob or an
     * import waits for the other writers, nobody is waiting for a page). SQLitePragmas[]=busy_timeout=<ms>,
     * where set, still wins (applyPragmas()).
     *
     * @return int
     */
    public static function configuredStatementWaitMs()
    {
        $web = self::isWebProcess();
        $ms = $web ? 5000 : 30000;
        $key = $web ? 'SQLiteBusyTimeout' : 'SQLiteCLIBusyTimeout';
        $ini = eZINI::instance();
        if ( $ini->hasVariable( 'DatabaseSettings', $key ) && is_numeric( $ini->variable( 'DatabaseSettings', $key ) ) )
            $ms = max( 0, (int)$ini->variable( 'DatabaseSettings', $key ) );
        return $ms;
    }

    /**
     * This connection's statement wait for a lock, in ms (its busy_timeout).
     *
     * @return int
     */
    public function statementWaitMs()
    {
        return $this->StatementWaitMs;
    }

    /**
     * \reimp
     * A write that may be left out (a last-seen time, a visit stamp) waits for the write lock only
     * SKIPPABLE_WRITE_WAIT_MS instead of busy_timeout, and is left out with a notice when another write holds it.
     * With busy_timeout a page view of a signed-in user stood still 5 s behind every longer write (a publish, a
     * content job holds the lock for many seconds), and then failed with "database is locked" in error.log, for
     * a time the next request writes again. Inside a transaction, which holds the lock from its start (BEGIN
     * IMMEDIATE), it is an ordinary statement; any other error is reported as query() reports it.
     *
     * @param string $sql
     * @return bool true when it was written, false when it was left out or failed
     */
    function queryUnlessBusy( $sql )
    {
        if ( !$this->IsConnected || $this->InSQLTransaction || $this->TransactionCounter > 0 )
            return (bool)$this->query( $sql );

        // A LiteFS replica is read-only: a write that may be left out is left out, not an error
        if ( ( $primary = $this->liteFSPrimary() ) !== '' )
        {
            eZDebug::writeNotice( "Left out on a LiteFS replica of $primary: $sql", __METHOD__ );
            return false;
        }

        $this->DBConnection->busyTimeout( self::SKIPPABLE_WRITE_WAIT_MS );
        $result = @$this->DBConnection->exec( $this->rewriteJoinedUpdate( $sql ) );
        $code = $this->DBConnection->lastErrorCode();
        if ( !$result )
            $this->setError();
        $this->DBConnection->busyTimeout( $this->StatementWaitMs );

        if ( $result )
        {
            eZDBQueryCache::noteWrite( $this, $sql );
            return true;
        }
        if ( ( $code & 0xff ) == 5 || ( $code & 0xff ) == 6 )   // SQLITE_BUSY, SQLITE_LOCKED (and their extended codes)
        {
            eZDebug::writeNotice( 'Left out, another write holds the database: ' . self::statementWithoutValues( $sql, false ), __METHOD__ );
            return false;
        }
        $this->ErrorMessage = self::reasonWithoutValues( $this->ErrorMessage );
        eZDebug::writeError( self::failedQueryMessage( $this->ErrorMessage, $sql, 2000, $this->readsBackslashEscapes() ), "eZSQLite3DB" );
        $this->reportError();
        return false;
    }

    /// How long a write that may be left out waits for the write lock, in ms (queryUnlessBusy())
    const SKIPPABLE_WRITE_WAIT_MS = 200;

    /*!
     \reimp
    */
    function arrayQuery( $sql, $params = array(), $server = false )
    {
/*
        print( $sql . PHP_EOL . PHP_EOL );

        $backtrace = debug_backtrace();
        $cleanedBackTrace = array();
        foreach ( $backtrace as $call )
        {
            $item = '';
            if ( isset( $call['class'] ) )
            {
                $item .= $call['class'];
            }

            if ( isset( $call['type'] ) )
            {
                $item .= $call['type'];
            }

            $item .= $call['function'] . " in file " . $call['file'] . " line " . $call['line'];

            //$item .= var_export( $call['args'], true );
            $cleanedBacktrace[] = $item;
        }

        print( implode( PHP_EOL, $cleanedBacktrace ) . PHP_EOL . PHP_EOL );
        /  */

        $retArray = array();
        // The query cache (settings/querycache.ini): the rows, while current.
        $cacheTicket = eZDBQueryCache::lookup( $this, $sql, $params, $cached );
        if ( $cached !== null )
            return $cached;
        if ( $this->IsConnected )
        {
            $limit = false;
            $offset = 0;
            $column = false;
            // check for array parameters
            if ( is_array( $params ) )
            {
                // Written into the SQL text: integers only, a negative limit means none
                if ( isset( $params["limit"] ) and is_numeric( $params["limit"] ) and (int)$params["limit"] >= 0 )
                    $limit = (int)$params["limit"];

                if ( isset( $params["offset"] ) and is_numeric( $params["offset"] ) )
                    $offset = max( 0, (int)$params["offset"] );

                if ( isset( $params["column"] ) and ( is_numeric( $params["column"] ) or is_string( $params["column"] ) ) )
                    $column = $params["column"];
            }

            if ( $limit !== false and is_numeric( $limit ) )
            {
                $sql .= "\nLIMIT $offset, $limit ";
            }
            else if ( $offset !== false and is_numeric( $offset ) and $offset > 0 )
            {
                // SQLite: a negative limit is no limit; 2^64-1, as MySQL writes it, is out of its integer range
                $sql .= "\nLIMIT -1 OFFSET $offset";
            }

            // The accumulator counts every statement, as the MySQL and PostgreSQL drivers do: the debug output's
            // number of queries and their time; SQLOutput only decides whether each statement is listed.
            eZDebug::accumulatorStart( 'sqlite3_query', 'sqlite3_total', 'sqlite3_queries' );
            if ( $this->OutputSQL )
            {
                $this->startTimer();
            }

            // Reported below when it fails. A read meets a lock only for a moment (WAL recovery, a checkpoint that
            // restarts the log), and SQLite answers some of those at once without its busy handler: try again
            // within the statements' wait instead of failing the page.
            $readStart = microtime( true );
            $deadline = $readStart + $this->StatementWaitMs / 1000;
            $tries = 0;
            while ( ( $results = @$this->DBConnection->query( $sql ) ) === false
                    && self::isBusyCode( $this->DBConnection->lastErrorCode() ) && microtime( true ) < $deadline )
            {
                self::backoff( $tries++, $deadline );
            }

            eZDebug::accumulatorStop( 'sqlite3_query' );
            if ( $this->OutputSQL )
            {
                $this->endTimer();

                if ( $this->timeTaken() > $this->SlowSQLTimeout )
                {
                    $this->reportQuery( 'SQLite3DB', $sql, false, $this->timeTaken() );
                }
            }

            if ( $results === false )
            {
                $this->setError();
                if ( self::isBusyCode( $this->ErrorNumber ) )
                    $this->ErrorMessage = $this->busyMessage( 'statement', microtime( true ) - $readStart );
                $this->ErrorMessage = self::reasonWithoutValues( $this->ErrorMessage );
                eZDebug::writeError( self::failedQueryMessage( $this->ErrorMessage, $sql, 2000, $this->readsBackslashEscapes() ), "eZSQLite3DB" );
                $this->reportError();

                return false;
            }

            $i = 0;
            while ( $row = @$results->fetchArray( SQLITE3_ASSOC ) )
            {
                eZDebug::accumulatorStart( 'sqlite3_loop', 'sqlite3_total', 'Looping result' );

                // SQLite sometimes gives back column names prefixed with the table name
                // we need to transform the row so that there are no table names
                $transformedRow = array();
                foreach ( $row as $identifier => $value )
                {
                    if ( strpos( $identifier, '.' ) !== false )
                    {
                        $parts = explode( '.', $identifier );
                        $newIdentifier = array_pop( $parts );
                    }
                    else
                    {
                        $newIdentifier = $identifier;
                    }

                    $transformedRow[$newIdentifier] = $value;
                }

                $retArray[$i + $offset] = is_string( $column ) ? $transformedRow[$column] : $transformedRow;
                $i++;
                eZDebug::accumulatorStop( 'sqlite3_loop' );
            }

            // The rows are read one by one: a read that fails after the first ones (a damaged page, an overflow in an
            // expression) ends the loop like the last row does. 100 is SQLITE_ROW, 101 SQLITE_DONE.
            if ( $this->DBConnection instanceof SQLite3
                 && !in_array( $this->DBConnection->lastErrorCode(), array( 0, 100, 101 ), true ) )
            {
                $this->setError();
                $this->ErrorMessage = self::reasonWithoutValues( $this->ErrorMessage );
                $results->finalize();
                eZDebug::writeError( self::failedQueryMessage( $this->ErrorMessage, $sql, 2000, $this->readsBackslashEscapes() ), "eZSQLite3DB" );
                $this->reportError();
                return false;
            }

            $results->finalize();
            eZDBQueryCache::store( $cacheTicket, $retArray );
        }
        return $retArray;
    }

    function subString( $string, $from, $len = null )
    {
        if ( $len == null )
        {
            // The rest of the string from $from, as SUBSTRING( s FROM n ) gives it on the other engines.
            // SQLite counts from 1, so substr( s, n, length( s ) - n ) stopped one character short; that
            // dropped the last character of every path below a moved node (eZContentObjectTreeNode::move()).
            return " substr( $string, $from ) ";
        }
        else
        {
            return " substr( $string, $from, $len ) ";
        }
    }

    function concatString( $strings = array() )
    {
        return implode( " || " , $strings );
    }

    function md5( $str )
    {
        return " MD5( $str ) ";
    }

    function md5UDF( $str )
    {
        return md5( $str );
    }

    function bitAnd( $arg1, $arg2 )
    {
        return '(' . $arg1 . ' & ' . $arg2 . ' ) ';
    }

    function bitOr( $arg1, $arg2 )
    {
        return '( ' . $arg1 . ' | ' . $arg2 . ' ) ';
    }

    /*!
     \reimp
     The query to start the transaction.

     BEGIN IMMEDIATE, not a plain (deferred) BEGIN: a deferred transaction
     reads from a snapshot first and asks for the write lock only at its first
     write. When another connection has committed in between, that snapshot
     is stale and SQLite answers SQLITE_BUSY at once, without calling the busy
     handler, because waiting cannot make it current: the write failed with
     "database is locked" however long busy_timeout was, and publishing
     (above all the asynchronous publisher next to web requests) lost its
     transaction. IMMEDIATE takes the write lock at the start, where the busy
     timeout applies, so a transaction waits for another writer and then sees
     its commit. SQLite allows one writer at a time anyway; readers outside a
     transaction are not affected (WAL).

     Writers queue instead of failing. Once a transaction has the write lock
     nothing inside it can lose a lock race, and WAL makes its commit all or
     nothing, so the start is the only place a transaction can fail for a
     lock, and the safe place to wait: nothing has been written yet. The start
     therefore waits [DatabaseSettings] SQLiteTransactionWait seconds (default
     25, below Velocity's 30 s request timeout) instead of the statements'
     busy_timeout; a publish behind others waits its turn and completes.

     The queue is a lock file next to the database (<database>.writer-lock):
     a transaction takes it before BEGIN IMMEDIATE and gives it back when it
     ends. A try at it costs a quarter of a failed BEGIN IMMEDIATE (which
     opens a read snapshot and reports an error through PHP); the tries come
     every 1-15 ms, thinning out as the wait grows, so the next writer is in
     within a few ms of a commit (SQLite's busy handler sleeps up to 100 ms
     between tries, and a released lock stood idle that long); and a writer
     waiting longer than a second tries more often than the ones after it,
     which serves writers about in the order they came (with the busy handler
     newcomers overtook the longest waiters). The operating system releases
     the lock of a process that ends, so no crash can block the queue. Writers
     that do not use it (single statements, other programs) are still waited
     for by SQLite's busy handler, within what is left of the wait. Measured
     (#199): 192 publishes from 64 processes at once all completed whole,
     where the generic start lost 6; 48 transactions of 300 ms at once were
     done in 14.7 s, the 14.4 s they take one after another.

     A waiting writer says so with a shared lock on <database>.writer-queue,
     and a writer that finds the gate free while others wait leaves it to
     them for HANDOFF_MS first. A loop that commits and begins at once took
     the gate back within 0.2 ms of every commit and kept it for minutes: on
     the demo (2026-11-02) the indexcontent cronjob part held it that way for
     over seven minutes while a help manuals content job queued objects for
     it, and a user's save failed after its 25 s with "database is busy".
    */
    function beginQuery()
    {
        $start = microtime( true );
        $deadline = $start + $this->transactionWaitMs() / 1000;
        if ( !$this->acquireWriterGate( $start, $deadline ) )
        {
            $this->ErrorNumber = 5;
            $this->ErrorMessage = 'database is locked';
            $this->BeginFailed = true;
            return false;
        }
        // SQLite's busy handler waits for a writer outside the gate (another program); a BUSY it answers at once
        // (WAL recovery) is tried again, within the same wait
        $tries = 0;
        while ( true )
        {
            $this->DBConnection->busyTimeout( (int)max( 1, ( $deadline - microtime( true ) ) * 1000 ) );
            $ok = @$this->DBConnection->exec( "BEGIN IMMEDIATE" );
            if ( $ok || !self::isBusyCode( $this->DBConnection->lastErrorCode() ) || $this->isStaleSnapshot() || microtime( true ) >= $deadline )
                break;
            self::backoff( $tries++, $deadline );
        }
        $this->DBConnection->busyTimeout( $this->StatementWaitMs );
        if ( $ok )
        {
            $this->InSQLTransaction = true;
            return true;
        }
        $this->setError();
        if ( $this->isStaleSnapshot() )
            $this->ErrorMessage = self::STALE_SNAPSHOT;
        $this->releaseWriterGate();
        $this->BeginFailed = true;
        return false;
    }

    /**
     * Takes the writer gate (<database>.writer-lock) for a transaction's start or a single write, waiting in
     * line until $deadline (see beginQuery()). True when this connection holds it, or when there is no gate
     * (an in-memory database, a lock file that cannot be opened, a file system that refuses the lock: SQLite's own
     * wait queues then); false when the wait ran out.
     *
     * @param float $start microtime( true ) when the wait began
     * @param float $deadline microtime( true ) when it ends
     * @return bool
     */
    protected function acquireWriterGate( $start, $deadline )
    {
        if ( $this->holdsGate() )
            return true;
        $gate = $this->writerGate();
        if ( $gate )
        {
            // Writers already waiting go first: a loop that commits and begins again at once (indexcontent,
            // a content job's batches) took the lock back within 0.2 ms of its commit, long before a waiter's
            // next try, and held it for minutes in one-object transactions while a page's save failed after
            // its 25 s. A writer that finds others waiting gives them HANDOFF_MS before its first try.
            $queue = $this->writerQueue();
            $handoffUntil = 0;
            if ( flock( $gate, LOCK_EX | LOCK_NB, $held ) )
            {
                // Free: take it, unless other writers have been waiting for it (held: wait like them, below)
                if ( $queue && $this->writersWaiting( $queue ) )
                {
                    flock( $gate, LOCK_UN );
                    $handoffUntil = microtime( true ) + self::HANDOFF_MS / 1000;
                }
                else
                    $this->HoldsWriterGate = true;
            }
            elseif ( !$held )
            {
                // Not held by another writer: this handle cannot be locked at all (an exclusive lock on a file that
                // is open for reading only, over NFS). Waiting would never end; SQLite's own wait does the queueing.
                $this->WriterGate = false;
                return true;
            }
            if ( !$this->HoldsWriterGate )
            {
                if ( $queue )
                    flock( $queue, LOCK_SH );   // "a writer is waiting", for the writer that commits next
                while ( microtime( true ) < $handoffUntil || !flock( $gate, LOCK_EX | LOCK_NB ) )
                {
                    $waited = microtime( true ) - $start;
                    if ( microtime( true ) >= $deadline )
                    {
                        if ( $queue )
                            flock( $queue, LOCK_UN );
                        return false;
                    }
                    // Every wake-up costs CPU (about 50 us here, whatever is done awake), so the tries thin out
                    // as the wait grows, and a writer waiting longer than a second tries more often again than
                    // those that came after it, which keeps the queue about in arrival order.
                    usleep( $waited < 0.02 ? mt_rand( 1000, 2000 ) : ( $waited < 0.2 ? mt_rand( 3000, 6000 )
                            : ( $waited < 1 ? mt_rand( 8000, 15000 ) : mt_rand( 3000, 6000 ) ) ) );
                }
                if ( $queue )
                    flock( $queue, LOCK_UN );
                $this->HoldsWriterGate = true;
            }
        }
        return true;
    }

    /**
     * The open lock file that queues this database's transactions, or false
     * (an in-memory database, or a file that cannot be opened: then SQLite's
     * own wait does the queueing). Opened once per connection; read-only is
     * enough for flock(), so a file another user created works as well.
     */
    protected function writerGate()
    {
        // A forked process (a Velocity worker) must not use its parent's handle: flock() belongs to the open
        // file, so processes sharing one would all count as its holder and no longer exclude each other.
        if ( $this->WriterGate !== null && $this->WriterGatePid === getmypid() )
            return $this->WriterGate;
        $this->WriterGate = false;
        $this->HoldsWriterGate = false;
        $this->WriterGatePid = getmypid();
        $path = self::filePath( $this->DB );
        if ( $path === ':memory:' || $path === '' )
            return false;
        $fh = $this->openLockFile( self::lockFilePath( $path, 'writer-lock' ), $path );
        if ( $fh )
            $this->WriterGate = $fh;
        return $this->WriterGate;
    }

    /**
     * Opens a lock file for flock(); a missing one is made with the rights of the database file (createLockFile()).
     * A file that is there is never changed. One that this process may not open is said in the log (lockFileRefused()).
     *
     * @param string $lock
     * @param string $database the database file
     * @return resource|false
     */
    protected function openLockFile( $lock, $database )
    {
        clearstatcache( true, $lock );
        if ( !file_exists( $lock ) )
        {
            // a link to nothing: opening it would make the file it names
            if ( is_link( $lock ) )
                return false;
            self::createLockFile( $lock, $database );
        }
        $handle = @fopen( $lock, 'c' );
        if ( !$handle )
            $handle = @fopen( $lock, 'r' );
        clearstatcache( true, $lock );
        if ( !$handle && file_exists( $lock ) )
            $this->lockFileRefused( $lock );
        return $handle;
    }

    /**
     * Makes a lock file as SQLite makes -wal and -shm: with the read and write rights of the database file (never more
     * than EZP_FILE_MODE_MAX allows), whatever the umask of this process, and, when root makes it, with the owner and group of the database file. Otherwise a
     * command run by root with a strict umask left files the web server could not open, and its saves no longer
     * queued. The file is made new ('x'), so nothing that is there is opened, followed or changed.
     *
     * @param string $lock
     * @param string $database
     */
    private static function createLockFile( $lock, $database )
    {
        $stat = DIRECTORY_SEPARATOR === '\\' ? false : @stat( $database );
        if ( !$stat )   // Windows, or the database is not there yet: openLockFile() makes the file
            return;
        // the umask belongs to the whole process: with threads another request would make its files with it
        $oldumask = PHP_ZTS ? null : umask( eZFile::creationUmask( 0777 & ~( $stat['mode'] & 0666 ) ) );
        $handle = @fopen( $lock, 'x' );
        if ( $oldumask !== null )
            umask( $oldumask );
        if ( !$handle )
            return;
        self::giveToOwnerOf( $lock, $stat, fstat( $handle ) );
        fclose( $handle );
    }

    /**
     * Gives what root has just made to the owner and group of the database file; does nothing for any other user.
     *
     * @param string $path
     * @param array $owner stat() of the database file
     * @param array $made stat of what was made: only that very file is given away
     */
    private static function giveToOwnerOf( $path, array $owner, array $made )
    {
        if ( !function_exists( 'posix_geteuid' ) || posix_geteuid() !== 0 )
            return;
        clearstatcache( true, $path );
        $now = @lstat( $path );
        if ( !$now || $now['ino'] !== $made['ino'] || $now['dev'] !== $made['dev'] || ( !is_dir( $path ) && $now['nlink'] !== 1 ) )
            return;
        if ( $now['gid'] !== $owner['gid'] )
            @lchgrp( $path, $owner['gid'] );
        if ( $now['uid'] !== $owner['uid'] )
            @lchown( $path, $owner['uid'] );
    }

    /**
     * Says in the log that a lock file cannot be opened, once a day for a file: saves work, but do not queue.
     *
     * @param string $lock
     */
    protected function lockFileRefused( $lock )
    {
        static $said = array();
        if ( isset( $said[$lock] ) )
            return;
        $said[$lock] = true;
        if ( class_exists( 'eZSys', false ) )
        {
            $marker = eZSys::cacheDirectory() . '/sqlite-lock-' . substr( md5( $lock ), 0, 8 ) . '.said';
            if ( (int)@filemtime( $marker ) > time() - 86400 )
                return;
            @touch( $marker );
        }
        eZDebug::writeWarning( "The SQLite lock file $lock cannot be opened by this process, so its saves do not wait in the queue. " .
                               'Give the file the owner, group and mode of the database file.', __METHOD__ );
    }

    /**
     * The open file that tells a writer whether others are waiting for the
     * write lock (<database>.writer-queue), or false: every writer that waits
     * holds a shared lock on it, so an exclusive try that fails means someone
     * is waiting. Opened once per connection and process, as writerGate().
     */
    protected function writerQueue()
    {
        if ( $this->WriterQueue !== null && $this->WriterQueuePid === getmypid() )
            return $this->WriterQueue;
        $this->WriterQueue = false;
        $this->WriterQueuePid = getmypid();
        $path = self::filePath( $this->DB );
        if ( $path === ':memory:' || $path === '' )
            return false;
        $fh = $this->openLockFile( self::lockFilePath( $path, 'writer-queue' ), $path );
        if ( $fh )
            $this->WriterQueue = $fh;
        return $this->WriterQueue;
    }

    /// Whether another writer is waiting for the write lock (holds its shared lock on the queue file)
    protected function writersWaiting( $queue )
    {
        if ( flock( $queue, LOCK_EX | LOCK_NB, $held ) )
        {
            flock( $queue, LOCK_UN );
            return false;
        }
        return (bool)$held;   // a file that cannot be locked at all says nothing about others
    }

    /**
     * Whether this connection holds the writer gate, in this process: a forked child has a copy of its parent's state,
     * but the lock is the parent's.
     *
     * @return bool
     */
    protected function holdsGate()
    {
        return $this->HoldsWriterGate && $this->WriterGatePid === getmypid();
    }

    /// Gives the queue's lock back (after COMMIT or ROLLBACK, or a failed start). Never the one of the process this one
    /// was forked from: the lock belongs to the open file both share, and LOCK_UN here would end it for the parent.
    protected function releaseWriterGate()
    {
        if ( $this->holdsGate() && $this->WriterGate )
            flock( $this->WriterGate, LOCK_UN );
        $this->HoldsWriterGate = false;
    }

    /**
     * How long a transaction's start waits for the write lock, in ms:
     * [DatabaseSettings] SQLiteTransactionWait, in seconds (default 25: below
     * Velocity's request timeout, Q.webserver.requestTimeout, 30 s unless
     * changed, so a request that waits too long fails with this driver's own
     * message rather than being killed with a 504). On the command line
     * (cronjobs, imports, scripts) SQLiteCLITransactionWait instead, default
     * 300: nobody waits for a page there, and a cronjob that gave up after 25 s
     * behind an import's long write stopped with "A database transaction in
     * Exponential failed".
     */
    protected function transactionWaitMs()
    {
        $seconds = 25;
        $key = 'SQLiteTransactionWait';
        if ( !self::isWebProcess() )
        {
            $seconds = 300;
            $key = 'SQLiteCLITransactionWait';
        }
        $ini = eZINI::instance();
        if ( $ini->hasVariable( 'DatabaseSettings', $key ) && is_numeric( $ini->variable( 'DatabaseSettings', $key ) ) )
            $seconds = max( 1, (int)$ini->variable( 'DatabaseSettings', $key ) );
        return $seconds * 1000;
    }

    /*!
     \reimp
     A start that did not get the write lock in time must not count as a
     transaction. The generic begin() counts it whatever the start answered,
     so everything after it ran as single statements, each committed on its
     own, and the failure surfaced only at the next write, as "cannot rollback
     - no transaction is active". Here it is reported at once, as the failed
     transaction it is (error page, or eZDBException when asked for), with
     the reason, and nothing has been written.
    */
    function begin()
    {
        $this->BeginFailed = false;
        $start = microtime( true );
        $result = parent::begin();
        if ( $this->BeginFailed )
        {
            $this->BeginFailed = false;
            if ( $this->ErrorMessage !== self::STALE_SNAPSHOT )   // there no wait ran out, and the message says all
            {
                if ( self::isBusyCode( $this->ErrorNumber ) )   // SQLITE_BUSY, SQLITE_LOCKED: out of time, say so
                    $this->ErrorMessage = $this->busyMessage( 'transaction', microtime( true ) - $start );
                else
                    $this->ErrorMessage = 'the transaction could not start: ' . $this->ErrorMessage . '; nothing was written';
            }
            eZDebug::writeError( $this->ErrorMessage, 'eZSQLite3DB' );
            $this->reportError();
        }
        return $result;
    }

    /*!
     \reimp
     The query to commit the transaction. A COMMIT that fails (a full disk, a reader that kept the lock in
     rollback-journal mode, a deferred foreign key) leaves the transaction open in SQLite: it is rolled back, and the
     write lock given back, so that neither the next transaction nor another process meets it. commit() reports it.
    */
    function commitQuery()
    {
        $ok = $this->query( "COMMIT" );
        if ( !$ok )
        {
            $number = $this->ErrorNumber;
            $reason = $this->ErrorMessage;
            @$this->DBConnection->exec( 'ROLLBACK' );
            $this->ErrorNumber = $number;
            // Certain for a file only (SQLite may have rolled it back itself, then the ROLLBACK does nothing). A server
            // reached over HTTP that did not answer the COMMIT may have carried it out; its own message says so.
            $this->ErrorMessage = $reason . ( $this->DBConnection instanceof SQLite3 ? '; the transaction was rolled back' : '' );
            $this->CommitFailed = true;
        }
        $this->InSQLTransaction = false;
        $this->releaseWriterGate();
        return $ok;
    }

    /*!
     \reimp
     A COMMIT that failed is reported as the failed transaction it is (error page, or eZDBException when asked for), as
     a start that failed is (begin()). The generic commit() left it at a line in error.log, and the code after it went
     on as if the content was stored.
    */
    function commit()
    {
        $this->CommitFailed = false;
        $result = parent::commit();
        if ( $this->CommitFailed )
        {
            $this->CommitFailed = false;
            $this->ErrorMessage = 'the transaction could not be committed: ' . $this->ErrorMessage;
            eZDebug::writeError( $this->ErrorMessage, 'eZSQLite3DB' );
            ++$this->TransactionCounter;   // reportError() ends a transaction that is counted
            $this->reportError();
        }
        return $result;
    }

    /*!
     \reimp
     The query to cancel the transaction. Nothing to cancel when SQLite has no
     transaction open (its start failed, or SQLite ended it itself after an
     error): answering ROLLBACK there failed with "no transaction is active"
     and hid the error that mattered.
    */
    function rollbackQuery()
    {
        if ( !$this->InSQLTransaction )
        {
            $this->releaseWriterGate();
            return true;
        }
        $this->InSQLTransaction = false;
        $ok = @$this->DBConnection->exec( "ROLLBACK" )
              || stripos( (string)$this->DBConnection->lastErrorMsg(), 'no transaction is active' ) !== false
              || $this->query( "ROLLBACK" );
        $this->releaseWriterGate();
        return $ok;
    }

    /**
     * Whether an insert into $table must give its serial column $column a value itself.
     *
     * SQLite numbers a column only when it is the table's single INTEGER PRIMARY KEY (an
     * alias of the rowid). The legacy kernel's own schema has columns like that or leaves the
     * column nullable, and lastSerialID() numbers the new row after the insert. A schema made
     * by the Platform (Doctrine) keeps the id in a primary key of two columns and declares it
     * NOT NULL, for example ezcontentobject_attribute (id, version) of Exponential Platform 4.6
     * and 5: an insert without an id failed with "NOT NULL constraint failed", so creating
     * content (uploads among it) in the legacy admin on SQLite stopped with an error page.
     * The Platform numbers those rows itself (the maximum + 1, inside its transaction), and
     * so does nextSerialID() below.
     *
     * @param string $table
     * @param string $column
     * @return bool
     */
    function serialIDNeedsValue( $table, $column )
    {
        $cacheKey = $table . '.' . $column;
        if ( isset( $this->SerialIDNeedsValue[$cacheKey] ) )
            return $this->SerialIDNeedsValue[$cacheKey];
        $needs = false;
        if ( $this->IsConnected && preg_match( '/^[A-Za-z0-9_]+$/', $table ) )
        {
            $rows = $this->arrayQuery( "PRAGMA table_info($table)" );
            $keys = array();
            $columnRow = null;
            foreach ( is_array( $rows ) ? $rows : array() as $row )
            {
                if ( (int)$row['pk'] > 0 )
                    $keys[] = $row['name'];
                if ( $row['name'] === $column )
                    $columnRow = $row;
            }
            $rowidAlias = count( $keys ) === 1 && $keys[0] === $column
                          && strtoupper( (string)$columnRow['type'] ) === 'INTEGER';
            $needs = $columnRow !== null && !$rowidAlias && (int)$columnRow['notnull'] === 1;
        }
        return $this->SerialIDNeedsValue[$cacheKey] = $needs;
    }

    /**
     * The next value of the serial column $column of $table: the maximum + 1, as the Platform
     * computes it on SQLite. Only race free inside a transaction (which holds the write lock
     * from its start, BEGIN IMMEDIATE); eZPersistentObject::storeObject() opens one around it.
     *
     * @param string $table
     * @param string $column
     * @return int
     */
    function nextSerialID( $table, $column )
    {
        $rows = $this->arrayQuery( "SELECT MAX($column) AS maximum FROM $table" );
        return (int)( is_array( $rows ) && isset( $rows[0]['maximum'] ) ? $rows[0]['maximum'] : 0 ) + 1;
    }

    /**
     * The column sets of $table's unique keys: its primary key and every unique index.
     *
     * @param string $table
     * @return array[] one list of column names per key; empty for an unknown table
     */
    function uniqueKeyColumns( $table )
    {
        if ( isset( $this->UniqueKeyColumns[$table] ) )
            return $this->UniqueKeyColumns[$table];
        $sets = array();
        if ( $this->IsConnected && preg_match( '/^[A-Za-z0-9_]+$/', $table ) )
        {
            $primary = array();
            foreach ( (array)$this->arrayQuery( "PRAGMA table_info($table)" ) as $row )
            {
                if ( (int)$row['pk'] > 0 )
                    $primary[(int)$row['pk']] = $row['name'];
            }
            if ( $primary )
            {
                ksort( $primary );
                $sets[] = array_values( $primary );
            }
            foreach ( (array)$this->arrayQuery( "PRAGMA index_list($table)" ) as $index )
            {
                if ( (int)$index['unique'] !== 1 || !preg_match( '/^[A-Za-z0-9_]+$/', $index['name'] ) )
                    continue;
                $columns = array();
                foreach ( (array)$this->arrayQuery( "PRAGMA index_info(" . $index['name'] . ")" ) as $column )
                    $columns[] = $column['name'];
                if ( $columns && !in_array( $columns, $sets ) )
                    $sets[] = $columns;
            }
        }
        return $this->UniqueKeyColumns[$table] = $sets;
    }

    /**
     * Whether "INSERT OR REPLACE" into $table can only replace the row its persistent object
     * definition identifies by $keys.
     *
     * REPLACE deletes every row that collides with the new one on any unique key of the table.
     * That is the row with the same $keys only when each unique key contains all of $keys. A
     * schema made by the Platform (Doctrine) gives ezcontentobject_attribute the key (id) alone,
     * while the legacy kernel identifies a row by (id, version): copying an attribute into a new
     * version (same id) replaced, that is deleted, the attribute of the published version, and
     * every edit in the legacy admin lost the published content. Where this is false the kernel
     * inserts without REPLACE, so a collision fails with an error instead of deleting a row.
     *
     * A key that the shipped schema (share/db_schema.dba) gives the table itself, such as the
     * unique remote_id of ezcontentobject or the primary key (id, version) of
     * ezcontentobject_attribute, also makes REPLACE unsafe, but there is nothing to rebuild:
     * the kernel just inserts without REPLACE, quietly. Only a key the shipped schema does not
     * have is reported, once per table and connection.
     *
     * @param string $table
     * @param string[] $keys
     * @return bool
     */
    function insertOrReplaceIsSafe( $table, array $keys )
    {
        foreach ( $this->uniqueKeyColumns( $table ) as $columns )
        {
            if ( array_diff( $keys, $columns ) )
            {
                if ( !isset( $this->UnsafeReplaceReported[$table] ) )
                {
                    $this->UnsafeReplaceReported[$table] = true;
                    if ( !in_array( $columns, self::shippedUniqueKeys( $table ) ) )
                        eZDebug::writeWarning( "Table $table has the unique key (" . implode( ', ', $columns )
                            . ") without all of (" . implode( ', ', $keys ) . "), the key its rows are stored by,"
                            . " and the shipped schema (share/db_schema.dba) does not have that key: inserting without"
                            . " REPLACE. Rebuild the table with the keys of the shipped schema.",
                            __METHOD__ );
                }
                return false;
            }
        }
        return true;
    }

    /**
     * The primary and unique keys the shipped schema gives a table: the kernel's share/db_schema.dba,
     * then the share/db_schema.dba of each active extension for the tables an extension creates.
     *
     * @param string $table
     * @return array[] one list of column names per key; empty when the table or the schema file is not there
     */
    static function shippedUniqueKeys( $table )
    {
        static $schema = null;
        if ( $schema === null )
            $schema = self::shippedSchema( self::shippedSchemaFiles() );
        return self::schemaUniqueKeys( $schema, $table );
    }

    /**
     * The schema files shippedUniqueKeys() reads, the kernel's first.
     *
     * @return string[]
     */
    static function shippedSchemaFiles()
    {
        $root = rtrim( (string)( class_exists( 'eZSys', false ) ? eZSys::rootDir() : getcwd() ), '/' );
        $files = array( $root . '/share/db_schema.dba' );
        if ( class_exists( 'eZExtension' ) && class_exists( 'eZINI' ) )
        {
            try
            {
                foreach ( (array)eZExtension::activeExtensions() as $extension )
                    $files[] = $root . '/extension/' . $extension . '/share/db_schema.dba';
            }
            catch ( Throwable $e )
            {
                // without settings only the kernel's schema is known
            }
        }
        return $files;
    }

    /**
     * Reads schema files into one schema; a table keeps the definition of the first file that has it.
     *
     * @param string[] $files
     * @return array
     */
    static function shippedSchema( array $files )
    {
        $schema = array();
        foreach ( $files as $file )
        {
            if ( !is_file( $file ) )
                continue;
            $loaded = ( static function ( $file ) {
                $schema = null;
                include $file;
                return $schema;
            } )( $file );
            if ( is_array( $loaded ) )
                $schema += $loaded;
        }
        return $schema;
    }

    /**
     * The primary and unique keys a schema gives a table.
     *
     * @param array $schema
     * @param string $table
     * @return array[] one list of column names per key
     */
    static function schemaUniqueKeys( array $schema, $table )
    {
        $keys = array();
        if ( isset( $schema[$table]['indexes'] ) && is_array( $schema[$table]['indexes'] ) )
        {
            foreach ( $schema[$table]['indexes'] as $index )
            {
                if ( isset( $index['type'], $index['fields'] ) && in_array( $index['type'], array( 'primary', 'unique' ), true ) )
                {
                    $fields = array();
                    foreach ( (array)$index['fields'] as $field )
                        $fields[] = is_array( $field ) ? (string)( $field['name'] ?? '' ) : (string)$field;
                    $keys[] = $fields;
                }
            }
        }
        return $keys;
    }

    /*!
     \reimp
    */
    function lastSerialID( $table = false, $column = false )
    {
        if ( $this->IsConnected )
        {
            $id = $this->DBConnection->lastInsertRowID();

            // if the primary key consists of more than one field
            // then we can not rely on the auto increment functionality of SQLite,
            /// because it only works on a PRIMARY KEY of 1 column
            // so we need to check if the autoincrement field matches the rowid
            // if not, we'll update it
            $result = $this->arrayQuery( "SELECT $column FROM $table WHERE rowid=$id" );
            if ( $result[0][$column] != $id )
            {
                // we use the maximum + 1 instead of the rowid, because some autoincrement fields
                // in the standard data do not follow up each other
                // so for the standard data the autoincrement column might not match the rowid
                // and query errors will appear when we add new data because of unique key violations
                $max = $this->arrayQuery( "SELECT MAX($column) AS maximum FROM $table" );

                $newID = $max['0']['maximum'] + 1;

                $this->query( "UPDATE $table SET $column=$newID WHERE rowid=$id" );

                return $newID;
            }
            else
            {
                return $id;
            }
        }
        else
        {
            return false;
        }
    }

    /*!
     \reimp
    */
    function escapeString( $str )
    {
        // As the MySQL driver does: null is an empty string (PHP 8.1 deprecates
        // passing null to SQLite3::escapeString)
        if ( $str === null )
            return '';
        if ( $this->IsConnected )
        {
            return $this->DBConnection->escapeString( (string)$str );
        }
        else
        {
            // SQLite3::escapeString() needs no connection; returning the value
            // unescaped broke every statement with a quote in it.
            return SQLite3::escapeString( (string)$str );
        }
    }

    /*!
     \reimp
    */
    function close()
    {
        if ( $this->IsConnected )
        {
            $this->DBConnection->close();   // SQLite rolls back a transaction left open
            $this->IsConnected = false;
            $this->InSQLTransaction = false;
        }
        $this->releaseWriterGate();
        if ( $this->WriterGate )
            fclose( $this->WriterGate );
        $this->WriterGate = null;
        if ( $this->WriterQueue )
            fclose( $this->WriterQueue );
        $this->WriterQueue = null;
    }

    function __destruct()
    {
        $this->close();
    }

    /*!
     \reimp
    */
    function createDatabase( $dbName )
    {
        // A SQLite database is a file, and connect() creates it on demand, so
        // there is nothing to do here beyond making sure the directory exists.
        $directory = self::STORAGE_DIRECTORY;
        if ( !file_exists( $directory ) )
            eZDir::mkdir( $directory, false, true );
    }

    /**
     * Empty the database.
     *
     * The installers ask for the database to be removed and recreated before
     * they load a schema. A SQLite database is a file rather than something
     * the server owns, so the inherited no-op left the previous install in
     * place and every CREATE TABLE that followed failed with "table already
     * exists" - which is what stopped a SQLite install part way through.
     *
     * The objects are dropped rather than the file unlinked: the connection is
     * open and other handles may hold the same path, and an emptied database
     * is what "remove then create" is asking for.
     */
    function removeDatabase( $dbName )
    {
        if ( !$this->IsConnected )
            return false;

        $objects = array();
        $result = $this->DBConnection->query(
            "SELECT type, name FROM sqlite_master"
            . " WHERE name NOT LIKE 'sqlite_%'"
            . " AND type IN ( 'table', 'view', 'index', 'trigger' )" );
        if ( $result )
        {
            while ( $row = $result->fetchArray( SQLITE3_ASSOC ) )
                $objects[] = $row;
        }

        // Triggers and views first, then indexes, then the tables they sit on.
        $order = array( 'trigger' => 0, 'view' => 1, 'index' => 2, 'table' => 3 );
        usort( $objects, function ( $left, $right ) use ( $order ) {
            return $order[$left['type']] - $order[$right['type']];
        } );

        $foreignKeys = (int)$this->DBConnection->querySingle( 'PRAGMA foreign_keys' );
        $this->DBConnection->exec( 'PRAGMA foreign_keys = OFF' );

        $removed = 0;
        foreach ( $objects as $object )
        {
            // An index backing a UNIQUE or PRIMARY KEY constraint cannot be
            // dropped on its own; it goes when its table does.
            if ( $object['type'] === 'index' && strpos( $object['name'], 'sqlite_autoindex' ) === 0 )
                continue;

            if ( @$this->DBConnection->exec(
                'DROP ' . strtoupper( $object['type'] ) . ' IF EXISTS "' . $object['name'] . '"' ) )
            {
                $removed++;
            }
        }

        // as it was before: off, unless the installation switched it on with SQLitePragmas[]
        if ( $foreignKeys === 1 )
            $this->DBConnection->exec( 'PRAGMA foreign_keys = ON' );
        $this->DBConnection->exec( 'VACUUM' );

        eZDebug::writeNotice( "Emptied SQLite database '$dbName': dropped $removed object(s)",
                              __METHOD__ );

        return true;
    }

    /*!
     \reimp
    */
    function setError()
    {
        if ( $this->DBConnection )
        {
            $this->ErrorNumber = $this->DBConnection->lastErrorCode();
            $this->ErrorMessage = $this->DBConnection->lastErrorMsg();
        }
    }

    /*!
     \reimp
    */
    function availableDatabases()
    {
        return self::availableDatabasesIn( self::STORAGE_DIRECTORY );
    }

    /**
     * Whether a file is a SQLite database, without opening one that may be in use.
     *
     * Never read a live database file with fopen(), file_get_contents(), copy() or md5_file(). SQLite's locks on it are
     * POSIX locks: they belong to the process, and closing any handle of the file drops them all, also those of an open
     * connection (https://www.sqlite.org/howtocorrupt.html, 2.2). The next process that closes the database then takes
     * itself for the last user and deletes the write-ahead log this process still works with: its reads fail with
     * "database disk image is malformed", and what it writes is lost.
     *
     * A connection in WAL mode, the mode of this driver and of the cluster's SQLite backend, has <file>-wal and
     * <file>-shm next to the file while it is open; a writer in the other modes has <file>-journal. A file with one of
     * them is a database, and is not touched. That holds for every connection, whichever copy of the SQLite library
     * opened it (PDO and the SQLite3 class can have one each, which do not know each other's locks).
     *
     * @param string $path
     * @return bool false for an encrypted database (SQLCipher) that is not in use, and for an empty file
     * @since 6.0.15
     */
    public static function isDatabaseFile( $path )
    {
        // SQLite puts these files next to the file itself, not next to a link to it
        $file = self::resolvedPath( $path );
        if ( !is_file( $file ) )
            return false;
        foreach ( array( '-wal', '-shm', '-journal' ) as $suffix )
        {
            if ( file_exists( $file . $suffix ) )
                return true;
        }
        return @file_get_contents( $file, false, null, 0, 16 ) === "SQLite format 3\0";
    }

    /**
     * The database files in a directory, sorted by name.
     *
     * Databases only: WAL mode keeps <name>-wal and <name>-shm next to each
     * one, and a rollback journal is <name>-journal; offered as a database,
     * any of them could be the setup wizard's first choice.
     *
     * @param string $directory
     * @return string[]
     */
    public static function availableDatabasesIn( $directory )
    {
        $returnFiles = array();
        if ( $handle = @opendir( $directory ) )
        {
            while ( ( $file = readdir( $handle ) ) !== false )
            {
                if ( $file[0] === '.' || preg_match( '/-(wal|shm|journal)$/', $file ) )
                    continue;
                if ( !is_file( $directory . '/' . $file ) )
                    continue;
                // only SQLite databases (or empty files, which SQLite opens as new ones): no SQL dumps or other files
                if ( @filesize( $directory . '/' . $file ) !== 0 && !self::isDatabaseFile( $directory . '/' . $file ) )
                    continue;
                $returnFiles[] = $file;
            }
            @closedir( $handle );
        }
        sort( $returnFiles );
        return $returnFiles;
    }

    /*!
     \reimp
    */
    function databaseServerVersion()
    {
        // no server, so returning client version
        //return $this->databaseClientVersion();
        //setup require string instead of array
        $versionInfo = SQLite3::version();
        $versionString = $versionInfo['versionString'];
        return array( 'string' => $versionString, 'values' => $versionString );
    }

    /*!
     \reimp
    */
    function databaseClientVersion()
    {
        $versionInfo = SQLite3::version();
        $versionString = $versionInfo['versionString'];

        $versionArray = explode( '.', $versionString );

        return array( 'string' => $versionInfo,
                      'values' => $versionArray );
    }

    /*!
     \reimp
    */
    function isCharsetSupported( $charset )
    {
        return true;
    }

    function eZTableList( $server = eZDBInterface::SERVER_MASTER )
    {
        $tables = array();
        if ( $this->IsConnected )
        {
            $sql = "SELECT name FROM sqlite_master WHERE type='table' ORDER BY name";
            $results = $this->arrayQuery( $sql ) ?: array();

            foreach ( $results as $entry )
            {
                $tableName = $entry['name'];
                if ( substr( $tableName, 0, 2 ) == 'ez' )
                {
                    $tables[$tableName] = eZDBInterface::RELATION_TABLE;
                }
            }
        }
        return $tables;
    }

    /*!
     \reimp
    */
    function supportedRelationTypes()
    {
        return array( eZDBInterface::RELATION_TABLE );
    }

    function relationList( $relationType = eZDBInterface::RELATION_TABLE )
    {
        if ( $relationType != eZDBInterface::RELATION_TABLE )
        {
            eZDebug::writeError( "Unsupported relation type '$relationType'", 'eZSQLite3DB::relationList' );
            return false;
        }

        $tables = array_keys( $this->eZTableList() );
        return $tables;
    }

    /*!
      \reimp
    */
    function removeRelation( $relationName, $relationType )
    {
        $relationTypeName = $this->relationName( $relationType );
        if ( !$relationTypeName )
        {
            eZDebug::writeError( "Unknown relation type '$relationType'", 'eZSQLite3DB::removeRelation' );
            return false;
        }

        if ( $this->IsConnected )
        {
            $sql = "DROP $relationTypeName $relationName";
            return $this->query( $sql );
        }
        return false;
    }

    public $TempTableList;

    /// The statements' lock wait in ms (busy_timeout), restored after a transaction's longer one
    protected $StatementWaitMs = 5000;
    /// Whether SQLite has a transaction open on this connection (BEGIN IMMEDIATE succeeded, not ended yet)
    protected $InSQLTransaction = false;

    /// uniqueKeyColumns() per table, and the tables insertOrReplaceIsSafe() reported
    protected $UniqueKeyColumns = array();
    protected $UnsafeReplaceReported = array();

    /// serialIDNeedsValue() per "table.column"
    protected $SerialIDNeedsValue = array();
    /// Set by beginQuery() when the start did not get the write lock in time
    protected $BeginFailed = false;
    /// Set by commitQuery() when the COMMIT failed, see commit()
    protected $CommitFailed = false;
    /// The open <database>.writer-lock file (null: not opened yet, false: none), and whether this connection holds it
    protected $WriterGate = null;
    protected $HoldsWriterGate = false;
    protected $WriterGatePid = 0;
    /// The open <database>.writer-queue file (null: not opened yet, false: none), see writerQueue()
    protected $WriterQueue = null;
    protected $WriterQueuePid = 0;

    /**
     * How long a writer that finds the write lock free, but others waiting for
     * it, leaves it to them before its own first try, in ms: above the longest
     * pause between a waiter's tries (15 ms), so one of them is in first.
     */
    const HANDOFF_MS = 30;
}

?>