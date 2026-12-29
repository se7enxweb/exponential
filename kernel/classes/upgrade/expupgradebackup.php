<?php
/**
 * File containing the expUpgradeBackup class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The backup exp:upgrade makes before its first write, and exp:upgrade:backup makes on its own: one directory
 * var/backup/upgrade/<YYYYmmdd-HHMMSS>/ with
 *
 *   database.sqlite   SQLite: VACUUM INTO (a consistent copy while the site runs), SQLite's backup function as a fallback
 *   database.sql      MySQL/MariaDB (mysqldump --single-transaction) and PostgreSQL (pg_dump)
 *   mongodb/          MongoDB (mongodump)
 *   settings/override a copy of the installation's settings overrides
 *   manifest.json     what is there, the engine, the time, the version the database said
 *
 * Oracle has no dump here: the result says so and the run refuses to write without --no-backup (make one with
 * expdp first). The password of a connection is passed to the dump tool in a file readable by its owner only (MySQL)
 * or its environment (PostgreSQL), never on the command line, and is never printed.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeBackup
{
    /**
     * The default parent directory.
     *
     * @return string
     */
    public static function baseDir()
    {
        return rtrim( eZSys::rootDir(), '/' ) . '/var/backup/upgrade';
    }

    /**
     * Makes a backup.
     *
     * @param eZDBInterface $db
     * @param string|null $dir the parent directory (baseDir() when null); the backup goes into <dir>/<time>
     * @param string|null $root the installation root (eZSys::rootDir() when null): its settings/override, composer.json,
     *                          composer.lock and vendor/composer/installed.json are copied
     * @return array( 'ok' => bool, 'dir' => string, 'files' => string[], 'messages' => string[] )
     */
    public static function create( $db, $dir = null, $root = null )
    {
        $root = rtrim( $root ?: eZSys::rootDir(), '/' );
        $parent = rtrim( $dir ?: self::baseDir(), '/' );
        $target = $parent . '/' . date( 'Ymd-His' );
        $n = 1;
        while ( file_exists( $target ) )
            $target = $parent . '/' . date( 'Ymd-His' ) . '-' . ( ++$n );
        $result = array( 'ok' => false, 'dir' => $target, 'files' => array(), 'messages' => array() );
        if ( !@mkdir( $target, eZDir::dirMode( 0700 ), true ) && !is_dir( $target ) )
        {
            $result['messages'][] = "cannot create $target";
            return $result;
        }
        $engine = expKernelTableSchema::type( $db );
        $ok = false;
        try
        {
            switch ( $engine )
            {
                case 'sqlite':
                    // libSQL and Turso speak SQLite's SQL from a server: VACUUM INTO would write the file on the server
                    if ( $db instanceof expLibSQLDB )
                        $result['messages'][] = 'no built-in dump for a libSQL server: back it up with the server\'s own tools (a copy of sqld\'s data directory, Turso\'s point-in-time restore) and run with --no-backup';
                    else
                        $ok = self::sqlite( $db, $target, $result );
                    break;
                case 'mysql':
                    $ok = self::mysql( $db, $target, $result );
                    break;
                case 'postgresql':
                    $ok = self::postgresql( $db, $target, $result );
                    break;
                case 'mongodb':
                    $ok = self::mongodb( $db, $target, $result );
                    break;
                default:
                    $result['messages'][] = "no built-in dump for $engine: make one with the engine's own tool (Oracle: expdp) and run with --no-backup";
            }
        }
        catch ( Throwable $e )
        {
            $result['messages'][] = 'the database dump failed: ' . $e->getMessage();
            $ok = false;
        }
        $override = $root . '/settings/override';
        if ( is_dir( $override ) )
        {
            $settings = $target . '/settings';
            eZDir::mkdir( $settings, 0700, true );
            eZDir::copy( $override, $settings, true, true );
            $result['files'][] = 'settings/override';
        }
        // the libraries as they were: exp:upgrade:rollback puts composer.lock back and installs from it
        foreach ( array( 'composer.json', 'composer.lock', 'vendor/composer/installed.json' ) as $file )
        {
            if ( !is_file( "$root/$file" ) )
                continue;
            eZDir::mkdir( $target . '/libraries/' . dirname( $file ), 0700, true );
            if ( copy( "$root/$file", "$target/libraries/$file" ) )
                $result['files'][] = "libraries/$file";
        }
        $stored = $engine === 'mongodb' ? null : expUpgradeStepSiteVersion::stored( $db );
        file_put_contents( $target . '/manifest.json', json_encode( array(
            'format' => 'exp-upgrade-backup/1',
            'created' => date( 'c' ),
            'engine' => $engine,
            'database_version' => $stored,
            // the tables at backup time: a rollback drops the tables that came later
            'tables' => (array)expKernelTableSchema::tables( $db ),
            'files' => $result['files'],
            'complete' => $ok,
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );
        @chmod( $target . '/manifest.json', eZFile::fileMode( 0600 ) );
        $result['ok'] = $ok;
        return $result;
    }

    protected static function sqlite( $db, $target, array &$result )
    {
        $file = $target . '/database.sqlite';
        $quoted = "'" . str_replace( "'", "''", $file ) . "'";
        if ( file_exists( $file ) )
        {
            $result['messages'][] = "cannot copy the SQLite database: $file exists already";
            return false;
        }
        $before = expAuditIndexSchema::errorHandling( $db );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            // outside a transaction a failed statement is false, inside one it is an exception
            $reason = $db->query( "VACUUM INTO $quoted" ) ? '' : (string)$db->errorMessage();
            $done = $reason === '' && is_file( $file );
        }
        catch ( Throwable $e )
        {
            $done = false;
            $reason = $e->getMessage();
        }
        $db->setErrorHandling( $before );
        if ( !$done )
        {
            if ( is_file( $file ) )   // what a full disk left of it
                unlink( $file );
            $source = eZSQLite3DB::filePath( (string)$db->DB );
            if ( !eZDir::isAbsolutePath( $source ) )
                $source = rtrim( eZSys::rootDir(), '/' ) . '/' . $source;
            $failed = self::sqliteCopy( $source, $file );
            if ( $failed !== '' )
            {
                if ( is_file( $file ) )
                    unlink( $file );
                $result['messages'][] = "cannot copy the SQLite database: $reason; $failed";
                return false;
            }
            $result['messages'][] = "VACUUM INTO did not work ($reason); the database was copied with SQLite's backup function";
        }
        @chmod( $file, eZFile::fileMode( 0600 ) );
        $result['files'][] = 'database.sqlite';
        return is_file( $file ) && filesize( $file ) > 0;
    }

    /**
     * Copies a SQLite database with SQLite's own backup function and checks the copy. A copy of the file alone would
     * miss every transaction that is still in <file>-wal.
     *
     * @param string $source
     * @param string $target a file that is not there yet
     * @return string '' or why it did not work
     */
    protected static function sqliteCopy( $source, $target )
    {
        if ( !is_file( $source ) )
            return 'the database file was not found';
        $refused = expTestRunDatabase::fileReason( 'sqlite', $source );
        if ( $refused !== null )
            return $refused;
        $from = $to = null;
        try
        {
            $from = new SQLite3( $source, SQLITE3_OPEN_READWRITE );
            $from->busyTimeout( 30000 );
            $to = new SQLite3( $target );
            if ( !@$from->backup( $to ) )
                return 'backup: ' . ( $to->lastErrorCode() ? $to->lastErrorMsg() : $from->lastErrorMsg() );
            $check = @$to->querySingle( 'PRAGMA quick_check(1)' );
            return $check === 'ok' ? '' : 'the copy is damaged: ' . ( is_string( $check ) ? $check : $to->lastErrorMsg() );
        }
        catch ( Throwable $e )
        {
            return $e->getMessage();
        }
        finally
        {
            if ( $to )
                $to->close();
            if ( $from )
                $from->close();
        }
    }

    protected static function mysql( $db, $target, array &$result )
    {
        $file = $target . '/database.sql';
        $cnf = self::mysqlDefaultsFile( $db, $target . '/.my.cnf' );
        $err = $target . '/.mysqldump.err';
        $cmd = 'mysqldump --defaults-extra-file=' . escapeshellarg( $cnf ) . ' --single-transaction --routines --triggers '
             . escapeshellarg( (string)$db->DB ) . ' > ' . escapeshellarg( $file ) . ' 2> ' . escapeshellarg( $err );
        exec( $cmd, $out, $code );
        @unlink( $cnf );
        if ( $code !== 0 && is_file( $err ) )
            $result['messages'][] = 'mysqldump: ' . preg_replace( '/\s+/', ' ', trim( (string)file_get_contents( $err ) ) );
        @unlink( $err );
        return self::finish( $file, $code, 'mysqldump', $result );
    }

    /**
     * Writes a MySQL option file with the connection's credentials, readable by its owner only (the password never
     * reaches a command line). The caller removes it.
     *
     * @param eZDBInterface $db
     * @param string $path
     * @return string $path
     */
    public static function mysqlDefaultsFile( $db, $path )
    {
        $lines = array( '[client]', 'user=' . self::cnf( $db->User ), 'password=' . self::cnf( $db->Password ) );
        if ( $db->SocketPath )
            $lines[] = 'socket=' . self::cnf( $db->SocketPath );
        else
            $lines[] = 'host=' . self::cnf( $db->Server ?: 'localhost' );
        if ( $db->Port )
            $lines[] = 'port=' . (int)$db->Port;
        file_put_contents( $path, '' );
        chmod( $path, eZFile::fileMode( 0600 ) );
        file_put_contents( $path, implode( "\n", $lines ) . "\n" );
        return $path;
    }

    /**
     * Runs a command with extra environment variables (a password for PostgreSQL tools), without a shell line that
     * shows them.
     *
     * @param string $cmd
     * @param array $env name => value
     * @param string $stderr what the command wrote to its error output
     * @return int the exit code
     */
    public static function runWithEnv( $cmd, array $env, &$stderr = '' )
    {
        $process = proc_open( $cmd, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, null, $env + getenv() );
        if ( !is_resource( $process ) )
        {
            $stderr = 'cannot start the command';
            return 127;
        }
        // both pipes drained together: a tool that writes much to stderr (mongorestore's progress) would block on a
        // full pipe while stdout is read to its end
        $stderr = '';
        $open = array( 1 => $pipes[1], 2 => $pipes[2] );
        foreach ( $open as $pipe )
            stream_set_blocking( $pipe, false );
        while ( $open )
        {
            $read = array_values( $open );
            $write = $except = null;
            if ( @stream_select( $read, $write, $except, 5 ) === false )
                break;
            foreach ( $open as $n => $pipe )
            {
                $chunk = fread( $pipe, 65536 );
                if ( $chunk !== false && $chunk !== '' && $n === 2 && strlen( $stderr ) < 1048576 )
                    $stderr .= $chunk;
                if ( feof( $pipe ) )
                {
                    fclose( $pipe );
                    unset( $open[$n] );
                }
            }
        }
        foreach ( $open as $pipe )
            fclose( $pipe );
        return proc_close( $process );
    }

    /**
     * The PostgreSQL client program $name (pg_dump, psql) to use with the server of $db: pg_dump refuses a server of a
     * newer major version ("aborting because of server version mismatch"), so a host whose default client is older
     * than the database server (PostgreSQL 13 tools against a server upgraded to 18) could make no backup. The first
     * of these whose major version is at least the server's wins:
     *
     *   1. upgrade.ini [UpgradeSettings] PostgreSQLClientDir (a bin directory), when set
     *   2. the program on PATH
     *   3. the versioned installations: /usr/pgsql-<major>/bin (PGDG RPM), /usr/lib/postgresql/<major>/bin (Debian),
     *      /opt/exp-pg<major>/current/bin, /usr/local/pgsql/bin, newest major first
     *
     * Without one new enough, the newest found (or the bare name) is returned and the tool reports the mismatch itself.
     *
     * @param string $name pg_dump, psql, pg_restore
     * @param eZDBInterface|int|null $server a PostgreSQL connection, or the server's major version (null: unknown)
     * @param string[]|null $dirs the directories to look in instead of 2. and 3. (tests)
     * @return string the program: a path, or $name itself
     */
    public static function postgresqlTool( $name, $server = null, ?array $dirs = null )
    {
        $major = is_int( $server ) ? $server : self::postgresqlServerMajor( $server );
        $candidates = array();
        $configured = '';
        if ( $dirs === null && class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'upgrade.ini' );
            if ( $ini->hasVariable( 'UpgradeSettings', 'PostgreSQLClientDir' ) )
                $configured = trim( (string)$ini->variable( 'UpgradeSettings', 'PostgreSQLClientDir' ) );
        }
        if ( $configured !== '' )
            $candidates[] = rtrim( $configured, '/' ) . '/' . $name;
        if ( $dirs === null )
        {
            $dirs = array_filter( explode( PATH_SEPARATOR, (string)getenv( 'PATH' ) ) );
            $versioned = array_merge( glob( '/usr/pgsql-*/bin', GLOB_ONLYDIR ) ?: array(),
                                      glob( '/usr/lib/postgresql/*/bin', GLOB_ONLYDIR ) ?: array(),
                                      glob( '/opt/exp-pg*/current/bin', GLOB_ONLYDIR ) ?: array(),
                                      array( '/usr/local/pgsql/bin' ) );
            usort( $versioned, function ( $a, $b ) { return strnatcmp( $b, $a ); } );
            $dirs = array_merge( $dirs, $versioned );
        }
        foreach ( $dirs as $dir )
            $candidates[] = rtrim( $dir, '/' ) . '/' . $name;

        $newest = null;
        $newestMajor = -1;
        foreach ( array_unique( $candidates ) as $path )
        {
            if ( !is_file( $path ) || !is_executable( $path ) )
                continue;
            $toolMajor = self::postgresqlToolMajor( $path );
            if ( $major === null || $toolMajor >= $major )
                return $path;
            if ( $toolMajor > $newestMajor )
            {
                $newest = $path;
                $newestMajor = $toolMajor;
            }
        }
        return $newest !== null ? $newest : $name;
    }

    /**
     * The major version of a PostgreSQL client program, from its --version ("pg_dump (PostgreSQL) 18.1"); 0 unknown.
     *
     * @param string $path
     * @return int
     */
    public static function postgresqlToolMajor( $path )
    {
        static $cache = array();
        if ( !isset( $cache[$path] ) )
        {
            $out = array();
            @exec( escapeshellarg( $path ) . ' --version 2>/dev/null', $out );
            $cache[$path] = preg_match( '/\(PostgreSQL\)\s+(\d+)/', implode( ' ', $out ), $m ) ? (int)$m[1] : 0;
        }
        return $cache[$path];
    }

    /**
     * The major version of the server of a PostgreSQL connection (18 for 18.1, 19 for 19rc1), null when unknown.
     *
     * @param eZDBInterface|null $db
     * @return int|null
     */
    public static function postgresqlServerMajor( $db )
    {
        if ( !is_object( $db ) || !method_exists( $db, 'databaseServerVersion' ) )
            return null;
        $version = $db->databaseServerVersion();
        if ( !is_array( $version ) || !preg_match( '/^(\d+)/', (string)$version['string'], $m ) )
            return null;
        return (int)$m[1];
    }

    /**
     * The psql command line for a connection, as a shell string: the program postgresqlTool() picks, host, port, user
     * and database. The password goes into the environment (runWithEnv()), never here.
     *
     * @param eZDBInterface $db the connection (server, port, user, and the server version the client must match)
     * @param string $database the database psql connects to
     * @param string $options more options, already quoted (e.g. '-X -q -v ON_ERROR_STOP=1')
     * @return string
     */
    public static function psqlCommand( $db, $database, $options = '-X -q' )
    {
        return escapeshellarg( self::postgresqlTool( 'psql', $db ) ) . ' ' . $options . ' -h ' . escapeshellarg( $db->Server ?: 'localhost' )
             . ( $db->Port ? ' -p ' . (int)$db->Port : '' ) . ' -U ' . escapeshellarg( (string)$db->User ) . ' -d ' . escapeshellarg( (string)$database );
    }

    protected static function postgresql( $db, $target, array &$result )
    {
        $file = $target . '/database.sql';
        $cmd = escapeshellarg( self::postgresqlTool( 'pg_dump', $db ) ) . ' --no-owner --clean --if-exists -h ' . escapeshellarg( $db->Server ?: 'localhost' )
             . ( $db->Port ? ' -p ' . (int)$db->Port : '' )
             . ' -U ' . escapeshellarg( (string)$db->User ) . ' -f ' . escapeshellarg( $file ) . ' ' . escapeshellarg( (string)$db->DB );
        // the password in the environment of pg_dump only, never on a command line another user can read
        $env = getenv();
        $env['PGPASSWORD'] = (string)$db->Password;
        $process = proc_open( $cmd, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, null, $env );
        if ( !is_resource( $process ) )
        {
            $result['messages'][] = 'cannot start pg_dump';
            return false;
        }
        $err = stream_get_contents( $pipes[2] );
        fclose( $pipes[1] );
        fclose( $pipes[2] );
        $code = proc_close( $process );
        if ( $code !== 0 && $err !== '' )
            $result['messages'][] = 'pg_dump: ' . preg_replace( '/\s+/', ' ', trim( $err ) );
        return self::finish( $file, $code, 'pg_dump', $result );
    }

    protected static function mongodb( $db, $target, array &$result )
    {
        $dir = $target . '/mongodb';
        $cnf = self::mongoConfigFile( $db, $target . '/.mongo.yaml' );
        exec( 'mongodump --config=' . escapeshellarg( $cnf ) . ' --out=' . escapeshellarg( $dir ) . ' 2>&1', $out, $code );
        @unlink( $cnf );
        if ( $code !== 0 || !is_dir( $dir ) )
        {
            $result['messages'][] = 'mongodump failed (exit ' . $code . ')';
            return false;
        }
        $result['files'][] = 'mongodb/';
        return true;
    }

    /**
     * A configuration file for mongodump and mongorestore (--config) with the connection string of the connection, so
     * the password is never on a command line. Readable by its owner only; the caller removes it.
     *
     * @param eZDBInterface $db
     * @param string $path
     * @return string the file
     */
    public static function mongoConfigFile( $db, $path )
    {
        $uri = 'mongodb://' . ( $db->User !== '' && $db->User !== null ? rawurlencode( $db->User ) . ':' . rawurlencode( (string)$db->Password ) . '@' : '' )
             . ( $db->Server ?: 'localhost' ) . ( $db->Port ? ':' . (int)$db->Port : '' ) . '/' . rawurlencode( (string)$db->DB );
        file_put_contents( $path, '' );
        chmod( $path, eZFile::fileMode( 0600 ) );
        file_put_contents( $path, 'uri: "' . str_replace( '"', '\\"', $uri ) . "\"\n" );
        return $path;
    }

    protected static function finish( $file, $code, $tool, array &$result )
    {
        @chmod( $file, eZFile::fileMode( 0600 ) );
        if ( $code !== 0 || !is_file( $file ) || filesize( $file ) === 0 )
        {
            $tail = is_file( $file ) ? trim( (string)file_get_contents( $file, false, null, max( 0, filesize( $file ) - 400 ) ) ) : '';
            $result['messages'][] = "$tool failed (exit $code)" . ( $tail !== '' ? ': ' . preg_replace( '/\s+/', ' ', $tail ) : '' );
            return false;
        }
        $result['files'][] = basename( $file );
        return true;
    }

    /** A value for an option file: quoted, so a # or ; in a password is kept. */
    protected static function cnf( $value )
    {
        return '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), (string)$value ) . '"';
    }

    /**
     * The backups made so far, newest first: name => manifest.
     *
     * @param string|null $dir
     * @return array
     */
    public static function all( $dir = null )
    {
        $parent = rtrim( $dir ?: self::baseDir(), '/' );
        $out = array();
        foreach ( glob( $parent . '/*/manifest.json' ) ?: array() as $manifest )
        {
            $data = json_decode( (string)file_get_contents( $manifest ), true );
            $out[basename( dirname( $manifest ) )] = is_array( $data ) ? $data : array();
        }
        krsort( $out );
        return $out;
    }
}
