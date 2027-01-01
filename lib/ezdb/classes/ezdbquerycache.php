<?php
/**
 * File containing the eZDBQueryCache class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package lib
 */

/**
 * A result cache for the SQL drivers (MySQL/MariaDB, PostgreSQL, SQLite):
 * the rows a SELECT returned, answered again until a write to one of the
 * tables it read makes them stale. The MongoDB driver does not use it.
 *
 * settings/querycache.ini [QueryCacheSettings] Mode:
 *   off      nothing is kept (the default)
 *   request  a memo for the length of one request
 *   shared   the memo, and APCu across requests (where APCu is usable)
 *
 * Validity. Every table has the time of its last write in a state file that
 * every process reads and writes -- the web servers, Velocity and scripts each
 * have an APCu of their own, so the state cannot live there. An entry is kept
 * with the time its query *started* and the tables it read, and is answered
 * only while every one of them was last written before that time: a read that
 * raced a write is always stale, never trusted.
 *
 * Never cached: reads inside a transaction, statements whose tables cannot be
 * read from the text, the database's own catalogue (information_schema,
 * pg_catalog, sqlite_master, Oracle's USER_/ALL_ views ...), and anything
 * that is not the same every time (NOW(), RAND(), locks, FOUND_ROWS(), ...). A write whose tables cannot be read
 * makes everything stale, and so does every change to the schema (CREATE,
 * ALTER, DROP, RENAME ...). Writes inside a transaction count at COMMIT.
 *
 * Storage, under var/<site>/cache/querycache/: state.ser
 *   { generation, genTime, tables: { table => last write }, id, lockFailed }
 *   (id: see current(); lockFailed: when a write last could not take state.lock)
 *
 * See doc/eng-us/bc/6.0/sql-query-cache.md.
 */
class eZDBQueryCache
{
    /** @var array|null settings: mode, maxAge, maxRows, exclude; null until read */
    protected static $settings = null;

    /** @var string|null another state directory (tests); null for var/<site>/cache/querycache */
    protected static $stateDir = null;

    /** @var array|null the state as last read, and when */
    protected static $state = null;
    protected static $stateRead = 0.0;

    /**
     * @var array|null APCu's free share in percent as apcuRoom() last read it, and when; null until read.
     * Pinned by setApcuFree() for tests.
     */
    protected static $apcuFree = null;
    protected static $apcuFreePinned = false;

    /** @var array this request's memo: key => entry */
    protected static $memo = array();

    /**
     * At most this many results in the memo: a long script (an import, a cronjob) would otherwise keep every result
     * it ever read, and every write walks the memo. The oldest goes first.
     */
    const MEMO_MAX = 1000;

    /** @var bool whether this request logged that the state lock could not be taken (once per request) */
    protected static $lockLogged = false;

    /**
     * @var array temporary tables this process created (name => true). Not
     * reset per request: a persistent connection keeps them until dropped.
     */
    protected static $temporary = array();

    /** @var array tables written inside the open transaction */
    protected static $pending = array();

    /** @var array counters for this request (the setup/info box sums them per server) */
    public static $stats = array( 'hits' => 0, 'misses' => 0, 'stores' => 0, 'uncacheable' => 0, 'writes' => 0, 'reserve' => 0 );

    /**
     * @var WeakMap|SplObjectStorage|null per driver object: the session parameters its ALTER
     * SESSION statements set (see noteSession()), which key() adds to every
     * statement of that connection. Not reset per request: the session lives
     * as long as the connection.
     */
    protected static $session = null;

    /**
     * Oracle session parameters that become part of the key instead of making
     * every result stale: the NLS settings (number and date format, length
     * semantics, linguistic comparison and sort, language, territory ...),
     * CURSOR_SHARING and TIME_ZONE. Each changes a result, if at all, only by
     * its value, and every connection's statements are keyed with the values
     * it set, so a result is answered only to a session with the same ones.
     * Anything else (CURRENT_SCHEMA, EDITION, CONTAINER, EVENTS ...) stays a
     * write that makes every result stale.
     */
    const SESSION_KEY_PARAMETERS = '/^(?:NLS_[A-Z_]+|CURSOR_SHARING|TIME_ZONE)$/';

    /**
     * @var array|null this request's debug report, null until the first
     * statement with the debug output on, started again after eZDebug::reset()
     * (see debugBegin()): its own counters (hit, miss, store, skip, write: the
     * request's $stats are zeroed by flushStats() whenever Setup > System
     * information asks), the database time the hits saved (ms, from the
     * duration recorded with each entry), hits on entries without it, why
     * statements were not cached, the writes that made everything stale, and
     * whether the state timing point was set. resetRequest() drops it.
     */
    protected static $debug = null;

    /** At most this many statements that made everything stale are listed in the debug report. */
    const DEBUG_MAX_STALE_STATEMENTS = 20;

    /** Words that make a statement's result depend on more than its tables. */
    /**
     * Oracle's forms of the same, without parentheses: a sequence's NEXTVAL and
     * CURRVAL (the Oracle driver reads every new row's id with
     * "SELECT <sequence>.currval FROM DUAL"), the clock, the SCN, generated
     * ids and the session context; SAMPLE (n) reads a random share of a table.
     */
    const ORACLE_VOLATILE = '/\.\s*(?:NEXTVAL|CURRVAL)\b|\b(?:SYSDATE|SYSTIMESTAMP|CURRENT_SCN|ORA_ROWSCN|SYS_GUID|SYS_CONTEXT|USERENV|DBMS_RANDOM|DBMS_LOCK)\b|\bSAMPLE\s*\(/i';

    const VOLATILE = '/\bUNIX_TIMESTAMP\s*\(\s*\)|\b(?:CURRENT_DATE|CURRENT_TIME|CURRENT_TIMESTAMP|LOCALTIME|LOCALTIMESTAMP|CURRENT_USER)\b|\b(NOW|SYSDATE|CURDATE|CURTIME|CURRENT_DATE|CURRENT_TIME|CURRENT_TIMESTAMP|LOCALTIME|LOCALTIMESTAMP|UTC_DATE|UTC_TIME|UTC_TIMESTAMP|RAND|RANDOM|UUID|UUID_SHORT|LAST_INSERT_ID|LASTVAL|CURRVAL|NEXTVAL|FOUND_ROWS|ROW_COUNT|CONNECTION_ID|GET_LOCK|RELEASE_LOCK|IS_FREE_LOCK|SLEEP|BENCHMARK|DATABASE|USER|CURRENT_USER|SESSION_USER|SYSTEM_USER|VERSION|RANDOMBLOB|CHANGES|TOTAL_CHANGES|LAST_INSERT_ROWID|CLOCK_TIMESTAMP|STATEMENT_TIMESTAMP|TRANSACTION_TIMESTAMP|TIMEOFDAY|TXID_CURRENT\w*|PG_\w+|GEN_RANDOM_UUID|SETVAL|CURRENT_SETTING|SET_CONFIG|INET_CLIENT_ADDR|INET_CLIENT_PORT)\s*\(|\b(?:DATE|TIME|DATETIME|JULIANDAY|UNIXEPOCH)\s*\(\s*\)|\'(?:now|today|tomorrow|yesterday|localtime)\'|\bFOR\s+(?:NO\s+KEY\s+)?UPDATE\b|\bLOCK\s+IN\s+SHARE\s+MODE\b|\bFOR\s+(?:KEY\s+)?SHARE\b|\bSQL_CALC_FOUND_ROWS\b|\bSQL_NO_CACHE\b|@@?\w|\bINTO\s+(OUTFILE|DUMPFILE|@)/i';

    // ── Settings ─────────────────────────────────────────────────────────

    public static function settings()
    {
        if ( self::$settings !== null )
            return self::$settings;
        $s = array( 'mode' => 'off', 'maxAge' => 300, 'maxRows' => 5000, 'exclude' => array(), 'report' => true, 'storage' => 'auto', 'apcuReserve' => 25,
                    'sharedStateDir' => '' );
        if ( class_exists( 'eZINI', false ) && eZINI::exists( 'querycache.ini' ) )
        {
            $ini = eZINI::instance( 'querycache.ini' );
            $mode = strtolower( (string)$ini->variable( 'QueryCacheSettings', 'Mode' ) );
            $s['mode'] = in_array( $mode, array( 'off', 'request', 'shared' ), true ) ? $mode : 'off';
            $s['maxAge'] = max( 1, (int)$ini->variable( 'QueryCacheSettings', 'MaxAge' ) );
            $s['maxRows'] = max( 1, (int)$ini->variable( 'QueryCacheSettings', 'MaxRows' ) );
            foreach ( (array)$ini->variable( 'QueryCacheSettings', 'ExcludeTables' ) as $t )
            {
                if ( $t !== '' )
                    $s['exclude'][strtolower( $t )] = true;
            }
            if ( $ini->hasVariable( 'QueryCacheSettings', 'Storage' ) )
            {
                $storage = strtolower( (string)$ini->variable( 'QueryCacheSettings', 'Storage' ) );
                $s['storage'] = in_array( $storage, array( 'auto', 'apcu', 'file' ), true ) ? $storage : 'auto';
            }
            // a value that is not a number keeps the default rather than switching the reserve off
            if ( $ini->hasVariable( 'QueryCacheSettings', 'ApcuReserve' ) && is_numeric( $ini->variable( 'QueryCacheSettings', 'ApcuReserve' ) ) )
                $s['apcuReserve'] = min( 90, max( 0, (int)$ini->variable( 'QueryCacheSettings', 'ApcuReserve' ) ) );
            if ( $ini->hasVariable( 'DebugSettings', 'Report' ) )
                $s['report'] = $ini->variable( 'DebugSettings', 'Report' ) !== 'disabled';
            $s['sharedStateDir'] = self::sharedStateDirFromSettings(
                $ini->hasVariable( 'QueryCacheSettings', 'SharedStateDir' ) ? (string)$ini->variable( 'QueryCacheSettings', 'SharedStateDir' ) : '' );
        }
        return self::$settings = $s;
    }

    /**
     * Where the servers of a cluster share the state (the time of the last write of every table), in shared mode:
     * querycache.ini [QueryCacheSettings] SharedStateDir (a path, absolute or relative to the installation;
     * "disabled": none), or by default, with the DFS cluster file handler, the folder querycache on its shared disk
     * (file.ini [eZDFSClusteringSettings] MountPointPath). One server (any other file handler): '' -- the state stays
     * in this server's cache directory, as before.
     *
     * @param string $setting
     * @return string
     */
    protected static function sharedStateDirFromSettings( $setting )
    {
        $path = trim( (string)$setting );
        if ( $path === 'disabled' )
            return '';
        if ( $path === '' )
        {
            if ( !eZINI::exists( 'file.ini' ) )
                return '';
            $file = eZINI::instance( 'file.ini' );
            if ( strcasecmp( (string)$file->variable( 'ClusteringSettings', 'FileHandler' ), 'eZDFSFileHandler' ) !== 0 )
                return '';
            $mount = $file->hasVariable( 'eZDFSClusteringSettings', 'MountPointPath' )
                ? trim( (string)$file->variable( 'eZDFSClusteringSettings', 'MountPointPath' ) ) : '';
            if ( $mount === '' )
                return '';
            $path = rtrim( $mount, '/' ) . '/querycache';
        }
        if ( !eZDir::isAbsolutePath( $path ) )
            $path = eZSys::rootDir() . '/' . $path;
        return rtrim( $path, '/' );
    }

    /** For tests and setup/info: set the settings (null reads them again). */
    public static function setSettings( $settings )
    {
        self::$settings = $settings;
    }

    public static function enabled()
    {
        return self::settings()['mode'] !== 'off';
    }

    /**
     * Where shared mode keeps results across requests: 'apcu', 'file', or null
     * (not shared mode, or Storage=apcu without APCu: the request's memo only).
     * Storage=auto takes APCu where this process has it, else the files under
     * entriesDir() -- but only in a process that serves web requests (a web
     * SAPI, or a worker of Exponential Velocity, whose SAPI is cli): cronjobs and
     * scripts would only add disk traffic, so there auto keeps the memo only.
     * Storage=file always the files.
     *
     * @return string|null
     */
    public static function storage()
    {
        $s = self::settings();
        if ( $s['mode'] !== 'shared' )
            return null;
        $want = $s['storage'] ?? 'auto';
        if ( $want === 'file' )
            return 'file';
        if ( function_exists( 'apcu_enabled' ) && apcu_enabled() )
            return 'apcu';
        return $want === 'auto' && self::webProcess() ? 'file' : null;
    }

    /** @var bool|null whether this process serves web requests; null until asked (setWebProcess() for tests) */
    protected static $webProcess = null;

    /**
     * Whether this process serves web requests: a web SAPI (FPM, Apache's module), or
     * a worker of Exponential Velocity, which runs with the cli SAPI.
     *
     * @return bool
     */
    public static function webProcess()
    {
        if ( self::$webProcess === null )
            self::$webProcess = PHP_SAPI !== 'cli' || defined( 'QBIX_WEBSERVER' ) || class_exists( 'Q_WebServer', false );
        return self::$webProcess;
    }

    /** For tests: whether this process counts as serving web requests (null finds out again). */
    public static function setWebProcess( $web )
    {
        self::$webProcess = $web === null ? null : (bool)$web;
    }

    protected static function apcuUsable()
    {
        return self::storage() === 'apcu';
    }

    /**
     * Whether APCu has room for one more result: more than ApcuReserve percent
     * of it free. APCu is one memory for every site of the PHP-FPM pool (other
     * caches, rate limits of a request filter, ...); full with valid entries,
     * it empties itself completely. Below the reserve the query cache stops
     * adding results and leaves the rest to the others; what it holds expires
     * within MaxAge. ApcuReserve=0 never stops. The free share is read before
     * every store (apcu_sma_info() without the block list, under a microsecond),
     * so a long-running process (Velocity, a script) cannot overshoot it.
     *
     * APCu frees an expired entry only when it is deleted by its key, or when an
     * allocation fails; below the reserve the cache allocates nothing, so its
     * own expired entries would hold the memory. purgeExpired() removes them.
     *
     * @return bool
     */
    public static function apcuRoom()
    {
        $reserve = self::settings()['apcuReserve'] ?? 25;
        if ( $reserve <= 0 )
            return true;
        $now = microtime( true );
        if ( !self::$apcuFreePinned )
        {
            $free = null;
            $sma = function_exists( 'apcu_sma_info' ) ? @apcu_sma_info( true ) : false;
            if ( is_array( $sma ) && isset( $sma['seg_size'], $sma['num_seg'], $sma['avail_mem'] ) && $sma['seg_size'] * $sma['num_seg'] > 0 )
                $free = 100 * $sma['avail_mem'] / ( $sma['seg_size'] * $sma['num_seg'] );
            self::$apcuFree = array( $free, $now );
        }
        // without figures from APCu: no reason to hold back
        if ( self::$apcuFree[0] === null || self::$apcuFree[0] > $reserve )
            return true;
        self::schedulePurge();
        return false;
    }

    /** @var string|false eZExecution::requestKey() of the request purgeExpired() is registered to run at the end of */
    protected static $purgeScheduled = false;

    /**
     * purgeExpired() at the end of a web request (after the page, not while a
     * visitor waits), once per request: also in a persistent worker of
     * Exponential Velocity, whose shutdown functions run at the end of each
     * request. At once in a script, which reaches its end only when it stops.
     */
    protected static function schedulePurge()
    {
        if ( !self::webProcess() )
        {
            self::purgeExpired();
            return;
        }
        if ( self::$purgeScheduled !== eZExecution::requestKey() )
        {
            self::$purgeScheduled = eZExecution::requestKey();
            register_shutdown_function( array( __CLASS__, 'purgeExpired' ) );
        }
    }

    /** purgeExpired() runs once a minute at most for the whole pool, and only up to this many APCu entries. */
    const PURGE_INTERVAL = 60;
    const PURGE_MAX_ENTRIES = 30000;

    /**
     * Deletes the query cache's expired entries from APCu by their keys, so
     * their memory is free again (a lookup never answers them anyway). Runs
     * below the reserve only, once a minute at most for the whole pool (an
     * APCu lock), and only while APCu holds at most PURGE_MAX_ENTRIES entries:
     * the list costs about 0.8 KB of PHP memory per entry, and it is left out
     * when that would take the process above 80 % of its memory_limit. Above
     * that, only a larger apc.shm_size helps.
     *
     * @return int|null entries deleted, null when it did not run
     */
    public static function purgeExpired()
    {
        if ( !function_exists( 'apcu_cache_info' ) || !@apcu_add( 'ezqcpurge', time(), self::PURGE_INTERVAL ) )
            return null;
        $summary = @apcu_cache_info( true );
        $entries = is_array( $summary ) ? (int)( $summary['num_entries'] ?? 0 ) : PHP_INT_MAX;
        if ( $entries > self::PURGE_MAX_ENTRIES )
            return null;
        $limit = self::bytes( ini_get( 'memory_limit' ) );
        if ( $limit > 0 && memory_get_usage() + $entries * 1024 > 0.8 * $limit )
            return null;
        // the whole list: an APCUIterator does not list expired entries, the ones this is about
        $info = @apcu_cache_info( false );
        if ( !is_array( $info ) || !isset( $info['cache_list'] ) )
            return null;
        $now = time();
        $deleted = 0;
        foreach ( $info['cache_list'] as $item )
        {
            $key = (string)( $item['info'] ?? $item['key'] ?? '' );
            $ttl = (int)( $item['ttl'] ?? 0 );
            if ( strncmp( $key, 'ezqc:', 5 ) === 0 && $ttl > 0
                 && (int)( $item['creation_time'] ?? $now ) + $ttl < $now && @apcu_delete( $key ) )
                $deleted++;
        }
        return $deleted;
    }

    /** A php.ini size ('128M', '1G', '-1') in bytes; -1 or 0 for no limit. */
    protected static function bytes( $value )
    {
        $value = trim( (string)$value );
        $n = (int)$value;
        switch ( strtoupper( substr( $value, -1 ) ) )
        {
            case 'G': $n *= 1024;
            case 'M': $n *= 1024;
            case 'K': $n *= 1024;
        }
        return $n;
    }

    /** For tests: APCu's free share in percent as apcuRoom() sees it (null reads it from APCu again). */
    public static function setApcuFree( $percent )
    {
        self::$apcuFree = $percent === null ? null : array( (float)$percent, microtime( true ) + 3600 );
        self::$apcuFreePinned = $percent !== null;
    }

    /** The directory of the result files of Storage=file (or auto without APCu): always this server's own. */
    public static function entriesDir()
    {
        return self::localDir() . '/entries';
    }

    /**
     * A result's file: entriesDir()/<first two characters of the key>/<key>, or
     * null for anything that is not a key. A key is a hash (key()): hex digits
     * only, so no name can reach outside the directory, whatever calls this.
     */
    protected static function entryFile( $key )
    {
        $key = (string)$key;
        if ( !preg_match( '/^[0-9a-f]{16,64}$/', $key ) )
            return null;
        return self::entriesDir() . '/' . substr( $key, 0, 2 ) . '/' . $key;
    }

    /** A stored entry from APCu or its file, or null. A file never makes objects (allowed_classes false). */
    protected static function fetchShared( $storage, $key )
    {
        if ( $storage === 'apcu' )
        {
            $got = @apcu_fetch( 'ezqc:' . $key );
            return is_array( $got ) ? $got : null;
        }
        $file = self::entryFile( $key );
        $raw = $file === null ? false : @file_get_contents( $file );
        if ( $raw === false )
            return null;
        $got = @unserialize( $raw, array( 'allowed_classes' => false ) );
        return is_array( $got ) && isset( $got['created'], $got['tables'], $got['rows'] ) ? $got : null;
    }

    /**
     * The owner a root process (Velocity, a CLI script) leaves what it creates in
     * the state directory to: the owner of that directory (or of its parent while
     * it does not exist yet), or the site user's FPM could neither read the files
     * nor write in the directories. False when this process is not root, or the
     * owner is root too.
     *
     * @return array|false stat() of the directory
     */
    protected static function handOverOwner()
    {
        if ( !function_exists( 'posix_geteuid' ) || posix_geteuid() !== 0 )
            return false;
        $owner = @stat( is_dir( self::localDir() ) ? self::localDir() : dirname( self::localDir() ) );
        return $owner && $owner['uid'] !== 0 ? $owner : false;
    }

    /** Group-writable mode (mkdir() and file_put_contents() are subject to the umask), and handed over to $owner. */
    protected static function handOver( $path, $owner, $isDir )
    {
        // each mode through its own limit, as every chmod() of the kernel (expFileModeLimitsTest)
        if ( $isDir )
            @chmod( $path, eZDir::dirMode( 0770 ) );
        else
            @chmod( $path, eZFile::fileMode( 0660 ) );
        if ( $owner )
        {
            @chown( $path, $owner['uid'] );
            @chgrp( $path, $owner['gid'] );
        }
    }

    /**
     * Keeps an entry in APCu (for MaxAge) or in its file: written to a temporary
     * file in the same directory and renamed, so a reader sees the old file or the
     * new one, never half of one (rename() within one directory is atomic, on NFS
     * too). A file that cannot be written is left out: the next lookup misses.
     */
    protected static function storeShared( $storage, $key, array $entry )
    {
        if ( $storage === 'apcu' )
        {
            @apcu_store( 'ezqc:' . $key, $entry, self::settings()['maxAge'] );
            return;
        }
        $file = self::entryFile( $key );
        if ( $file === null )
            return;
        $dir = dirname( $file );
        $owner = self::handOverOwner();
        if ( !is_dir( $dir ) )
        {
            $levels = array_filter( array( self::localDir(), self::entriesDir(), $dir ), function ( $d ) { return !is_dir( $d ); } );
            @mkdir( $dir, eZDir::dirMode( 0770 ), true );
            foreach ( $levels as $made )
                self::handOver( $made, $owner, true );
        }
        $tmp = $file . '.' . getmypid() . '.' . mt_rand() . '.tmp';
        if ( @file_put_contents( $tmp, serialize( $entry ) ) === false )
        {
            @unlink( $tmp );
            return;
        }
        self::handOver( $tmp, $owner, false );
        if ( !@rename( $tmp, $file ) )
            @unlink( $tmp );
        self::scheduleSweep();
    }

    /** The result files (path => name) under entriesDir(), temporary files included. */
    protected static function entryFiles()
    {
        $root = self::entriesDir();
        if ( !is_dir( $root ) )
            return;
        foreach ( (array)glob( $root . '/*', GLOB_ONLYDIR ) as $dir )
        {
            foreach ( (array)@scandir( $dir ) as $name )
            {
                if ( $name !== '.' && $name !== '..' )
                    yield $dir . '/' . $name => $name;
            }
        }
    }

    /**
     * Removes the result files that can no longer be answered: older than MaxAge
     * or from before the last clear (genTime), and temporary files left over by
     * an aborted write. The cronjob part cache_cleanup runs it
     * (cronjobs/querycache_cleanup.php), sweepFiles() too, and clearAll() when there
     * are files.
     *
     * @param int|null $now
     * @param float|null $seconds stop after this long ('truncated'); null: no limit
     * @return array removed, kept, bytes (removed), tmp (temporary files removed), truncated
     */
    public static function cleanupFiles( $now = null, $seconds = null )
    {
        $out = array( 'removed' => 0, 'kept' => 0, 'bytes' => 0, 'tmp' => 0, 'truncated' => false );
        $now = $now === null ? time() : (int)$now;
        $deadline = $seconds === null ? null : microtime( true ) + $seconds;
        $state = self::freshState();
        $horizon = max( $now - self::settings()['maxAge'], (int)( $state['genTime'] ?? 0 ) );
        foreach ( self::entryFiles() as $file => $name )
        {
            if ( $deadline !== null && microtime( true ) > $deadline )
            {
                $out['truncated'] = true;
                break;
            }
            $mtime = @filemtime( $file );
            if ( $mtime === false )
                continue;
            $isTmp = substr( $name, -4 ) === '.tmp';
            if ( $isTmp ? $mtime < $now - 60 : $mtime <= $horizon )
            {
                $size = (int)@filesize( $file );
                if ( @unlink( $file ) )
                {
                    $out[$isTmp ? 'tmp' : 'removed']++;
                    $out['bytes'] += $size;
                }
            }
            else if ( !$isTmp )
                $out['kept']++;
        }
        return $out;
    }

    /** sweepFiles() runs at most this often per installation (seconds; MaxAge when that is longer), for at most this long. */
    const SWEEP_INTERVAL = 600;
    const SWEEP_SECONDS = 0.5;

    /** @var string|false eZExecution::requestKey() of the request sweepFiles() is registered to run at the end of */
    protected static $sweepRegistered = false;

    /** Asks for sweepFiles() at the end of this web request, once per request (a persistent worker's too). */
    protected static function scheduleSweep()
    {
        if ( !self::webProcess() || self::$sweepRegistered === eZExecution::requestKey() )
            return;
        self::$sweepRegistered = eZExecution::requestKey();
        register_shutdown_function( array( __CLASS__, 'sweepFiles' ) );
    }

    /**
     * cleanupFiles() from the requests themselves, so the result files do not
     * grow without bounds where the cronjob part cache_cleanup is not scheduled:
     * at the end of a request that stored a file, at most every SWEEP_INTERVAL
     * seconds (or MaxAge) for the whole installation (the time of entriesDir()/.swept,
     * one sweeper at a time by a lock), and for at most SWEEP_SECONDS.
     *
     * @return array|null cleanupFiles(), null when it was not due or another process sweeps
     */
    public static function sweepFiles()
    {
        $root = self::entriesDir();
        $stamp = $root . '/.swept';
        $mtime = @filemtime( $stamp );
        if ( !is_dir( $root ) || ( $mtime !== false && $mtime > time() - max( self::SWEEP_INTERVAL, self::settings()['maxAge'] ) ) )
            return null;
        $lock = @fopen( $root . '/.sweep.lock', 'c' );
        if ( !$lock )
            return null;
        if ( !flock( $lock, LOCK_EX | LOCK_NB ) )
        {
            fclose( $lock );
            return null;
        }
        $owner = self::handOverOwner();
        @touch( $stamp );
        self::handOver( $stamp, $owner, false );
        self::handOver( $root . '/.sweep.lock', $owner, false );
        $out = self::cleanupFiles( null, self::SWEEP_SECONDS );
        flock( $lock, LOCK_UN );
        fclose( $lock );
        return $out;
    }

    // ── Reads ────────────────────────────────────────────────────────────

    /**
     * Before a driver runs a SELECT through arrayQuery(): the rows if they are
     * cached and current (as $hit), and the key to store() them under, or null
     * when this statement is not cached.
     *
     * @param eZDBInterface $db
     * @param string $sql
     * @param array $params arrayQuery()'s offset, limit, column
     * @param mixed $hit set to the rows on a hit, null otherwise
     * @return array|null [key, tables, started] for store()
     */
    public static function lookup( $db, $sql, $params, &$hit )
    {
        $hit = null;
        if ( !self::enabled() )
            return null;
        // arrayQuery( ..., array( 'query_cache' => false ) ): what the database holds now
        if ( is_array( $params ) && isset( $params['query_cache'] ) && $params['query_cache'] === false )
            return null;
        self::registerFlush();
        // eZDebug::isDebugEnabled() inlined: with the debug output off, this test is all the
        // debug report costs a statement (no call; measured ~150 ns a lookup with two calls)
        $debugStart = empty( $GLOBALS['eZDebugEnabled'] ) ? null : self::debugStart();
        if ( ( $db->TransactionCounter ?? 0 ) > 0 )
        {
            self::debugSkip( 'inside a transaction', $debugStart );
            return null;
        }
        // The stored entry first: it carries the tables its statement read, so
        // a hit needs no parsing. Reading the tables from the text was the
        // largest single cost of a rendered page (a third of it, ~0.12 ms a
        // statement for ~545 statements); only a miss parses now.
        $key = self::key( $db, $sql, $params );
        $entry = self::$memo[$key] ?? null;
        $storage = self::storage();
        if ( $entry === null && $storage !== null )
            $entry = self::fetchShared( $storage, $key );
        // Only statements that were cacheable when stored have entries; one of
        // their tables excluded since, or temporary, is not answered from it.
        if ( $entry !== null && self::current( $entry ) && self::answerable( $entry['tables'] ) )
        {
            self::remember( $key, $entry );
            self::$stats['hits']++;
            $hit = $entry['rows'];
            if ( $debugStart !== null )
            {
                if ( isset( $entry['ms'] ) )
                    self::$debug['saved_ms'] += $entry['ms'];
                else
                    self::$debug['hits_unmeasured']++;
                self::debugTime( 'hit', $debugStart );
            }
            return null;
        }
        // Below the reserve an expired or stale entry of this key would keep its memory (APCu frees only what is
        // deleted by its key): delete it.
        if ( $storage === 'apcu' && !self::apcuRoom() )
            @apcu_delete( 'ezqc:' . $key );
        $tables = self::readTables( $sql, self::backslashEscapes( $db ) );
        if ( $tables === null )
        {
            self::$stats['uncacheable']++;
            self::debugSkip( 'statement (volatile or tables not readable)', $debugStart );
            return null;
        }
        $s = self::settings();
        foreach ( $tables as $t )
        {
            if ( isset( $s['exclude'][$t] ) )
            {
                self::debugSkip( 'excluded table', $debugStart );
                return null;
            }
            // A temporary table belongs to one connection and its name is
            // reused: another request's rows must never answer for it. A
            // database's own catalogue changes without any write this cache
            // sees (ANALYZE, a schema change): never answered either.
            if ( self::isTemporary( $t ) || self::isSystemTable( $t ) )
            {
                self::$stats['uncacheable']++;
                self::debugSkip( self::isTemporary( $t ) ? 'temporary table' : 'catalogue table', $debugStart );
                return null;
            }
        }
        self::$stats['misses']++;
        if ( $debugStart !== null )
            self::debugTime( 'miss', $debugStart );
        // The state as the statement starts: a result is only ever answered under the same state file (see current())
        return array( $key, $tables, microtime( true ), self::state()['id'] ?? null );
    }

    /** Keeps an entry in the memo as the newest, dropping the least recently used beyond MEMO_MAX. */
    protected static function remember( $key, array $entry )
    {
        unset( self::$memo[$key] );
        self::$memo[$key] = $entry;
        if ( count( self::$memo ) > self::MEMO_MAX )
            unset( self::$memo[array_key_first( self::$memo )] );
    }

    /**
     * The key of a statement: the connection (driver, database, server, port,
     * socket and user: two sites on one server and one APCu may share a
     * database name but not its rows), its session settings (Oracle,
     * see noteSession()), the text and arrayQuery()'s parameters. xxh128
     * where PHP has it (8.1+), several times faster than
     * md5 on a long statement; the parameters (offset, limit, column) joined
     * instead of serialized.
     */
    public static function key( $db, $sql, $params )
    {
        $p = '';
        if ( is_array( $params ) )
        {
            foreach ( $params as $name => $value )
                $p .= $name . '=' . ( is_scalar( $value ) || $value === null ? (string)$value : serialize( $value ) ) . ';';
        }
        $raw = get_class( $db ) . "\0" . ( $db->DB ?? '' ) . "\0" . ( $db->Server ?? '' ) . "\0" . ( $db->Port ?? '' ) . "\0" . ( $db->SocketPath ?? '' ) . "\0" . ( $db->User ?? '' )
             . "\0" . self::sessionKey( $db ) . "\0" . $sql . "\0" . $p;
        static $xxh = null;
        if ( $xxh === null )
            $xxh = in_array( 'xxh128', hash_algos(), true );
        return $xxh ? hash( 'xxh128', $raw ) : md5( $raw );
    }

    /**
     * A table of the database's own catalogue: sqlite_master, sqlite_stat1, pg_class, and every table named with a
     * catalogue schema as readTables() gives it ("information_schema.columns", "pg_catalog.pg_attribute",
     * "mysql.user", "sys.tables" ...).
     */
    public static function isSystemTable( $table )
    {
        $table = (string)$table;
        if ( ( $dot = strpos( $table, '.' ) ) !== false && self::isSystemSchema( substr( $table, 0, $dot ) ) )
            return true;
        // ... and Oracle's: USER_TABLES, ALL_TAB_COLUMNS, DBA_SEQUENCES, V$SESSION ...
        return preg_match( '/^(sqlite_|pg_|information_schema)/i', $table ) === 1
            || preg_match( '/^(?:(?:user|all|dba|cdb)_[a-z0-9_$#]+|g?v\$[a-z0-9_$#]*)$/i', $table ) === 1;
    }

    /**
     * A schema that holds the database's own catalogue: information_schema (MySQL/MariaDB, PostgreSQL, SQL Server),
     * pg_catalog and pg_toast (PostgreSQL), mysql, performance_schema and sys (MySQL/MariaDB), sys (SQL Server,
     * Oracle's SYS) and SYSTEM (Oracle), SYSCAT/SYSIBM (Db2), and temp (SQLite: one connection's own tables).
     */
    public static function isSystemSchema( $schema )
    {
        return preg_match( '/^(?:information_schema|pg_catalog|pg_toast|pg_temp\w*|mysql|performance_schema|sys|system|syscat|sysibm|sysibmadm|temp)$/i', (string)$schema ) === 1;
    }

    /**
     * The table a SELECT reads from an item of its FROM list or after JOIN: tableName(), except that a name in a
     * catalogue schema keeps the schema ("information_schema.columns"), so lookup() sees it is the catalogue.
     * Without the schema "information_schema.columns" read as a table "columns" that no write ever makes stale: a
     * schema check run after an ALTER TABLE was answered the column types from before it.
     */
    protected static function readName( $item )
    {
        $name = self::tableName( $item );
        if ( $name === null )
            return null;
        $first = str_replace( array( '`', '"', '[', ']' ), '', preg_split( '/\s+/', trim( $item ) )[0] );
        $parts = explode( '.', $first );
        // schema.table, or database.schema.table (SQL Server): any catalogue schema in front of the name
        array_pop( $parts );
        foreach ( $parts as $schema )
        {
            if ( self::isSystemSchema( $schema ) )
                return strtolower( $schema ) . '.' . $name;
        }
        return $name;
    }

    /** Whether a stored entry's tables may still be answered: none excluded, none temporary, none of the catalogue. */
    protected static function answerable( array $tables )
    {
        $exclude = self::settings()['exclude'];
        foreach ( $tables as $t )
        {
            if ( isset( $exclude[$t] ) || self::isTemporary( $t ) || self::isSystemTable( $t ) )
                return false;
        }
        return true;
    }

    /** After a driver ran the SELECT lookup() handed a key for: keep its rows. */
    public static function store( $ticket, $rows )
    {
        if ( $ticket === null || !is_array( $rows ) )
            return;
        list( $key, $tables, $started ) = $ticket;
        $stateId = $ticket[3] ?? null;
        $debugStart = empty( $GLOBALS['eZDebugEnabled'] ) ? null : self::debugStart();
        if ( count( $rows ) > self::settings()['maxRows'] )
        {
            self::debugSkip( 'more rows than MaxRows', $debugStart );
            return;
        }
        // Values, not references (arrayQuery() with a column hands out
        // references): the caller may change what it was given.
        $copy = array();
        foreach ( $rows as $k => $v )
            $copy[$k] = $v;
        // 'ms': how long the database took for the statement and its rows, which
        // every later hit saves; the debug report adds them up.
        $entry = array( 'created' => $started, 'tables' => $tables, 'rows' => $copy,
                        'ms' => round( ( microtime( true ) - $started ) * 1000, 3 ), 'state' => $stateId );
        self::remember( $key, $entry );
        if ( ( $storage = self::storage() ) === 'apcu' && !self::apcuRoom() )
        {
            // kept for this request only: APCu is short of room for the pool's other users
            self::$stats['reserve']++;
            self::debugSkip( 'APCu reserve (less than ' . self::settings()['apcuReserve'] . ' % free)', $debugStart );
            return;
        }
        if ( $storage !== null )
            self::storeShared( $storage, $key, $entry );
        self::$stats['stores']++;
        if ( $debugStart !== null )
            self::debugTime( 'store', $debugStart );
    }

    /**
     * Whether an entry is current: nothing it read was written since its query started, under the same state file.
     * A state file that is gone (deleted with the cache directory, unreadable) and written anew gets a new id, so the
     * results kept in APCu before, whose writes it no longer knows, are not answered again.
     */
    protected static function current( array $entry )
    {
        if ( microtime( true ) - $entry['created'] > self::settings()['maxAge'] )
            return false;
        $state = self::state();
        if ( ( $entry['state'] ?? null ) !== ( $state['id'] ?? null ) )
            return false;
        if ( $entry['created'] <= $state['genTime'] )
            return false;
        foreach ( $entry['tables'] as $t )
        {
            if ( isset( $state['tables'][$t] ) && $entry['created'] <= $state['tables'][$t] )
                return false;
        }
        return true;
    }

    // ── Debug output ─────────────────────────────────────────────────────

    /**
     * The start time for a debug accumulator, or null when the debug output is
     * off or querycache.ini [DebugSettings] Report=disabled. With the debug
     * output off the callers do not call it: they test the global eZDebug::isDebugEnabled() reads first.
     *
     * The first call of a request with the debug output on, and the first one
     * after eZDebug::reset() (a worker between two jobs: the reset dropped the
     * report and the accumulators), starts the report of that request or job.
     *
     * @return float|null
     */
    protected static function debugStart()
    {
        if ( self::$debug === null || !isset( eZDebug::instance()->bottomReportsList['Query cache'] ) )
        {
            if ( !class_exists( 'eZDebug', false ) || !eZDebug::isDebugEnabled() || !( self::settings()['report'] ?? true ) )
                return null;
            self::debugBegin();
        }
        return microtime( true );
    }

    /**
     * Starts the debug report of a request or job: empty counters, the
     * accumulator group and the bottom report registered with eZDebug, and the
     * timing point: at once when this process already holds the state (a job
     * after eZDebug::reset(), whose statements may never read it again), else
     * with the first look at it.
     */
    protected static function debugBegin()
    {
        self::$debug = array( 'count' => array( 'hit' => 0, 'miss' => 0, 'store' => 0, 'skip' => 0, 'write' => 0 ),
                              'saved_ms' => 0.0, 'hits_unmeasured' => 0, 'skipped' => array(), 'stale' => array(),
                              'stale_more' => 0, 'state_point' => false );
        eZDebug::createAccumulatorGroup( 'querycache_total', 'Query cache' );
        eZDebug::appendBottomReport( 'Query cache', array( __CLASS__, 'debugReport' ) );
        if ( self::$state !== null )
            self::debugStatePoint();
    }

    /** The timing point of the state, once per debug report. */
    protected static function debugStatePoint()
    {
        self::$debug['state_point'] = true;
        eZDebug::addTimingPoint( 'Query cache: state read (generation ' . (int)self::$state['generation'] . ')' );
    }

    /** The accumulators of the group "Query cache": debug counter => accumulator key and name. */
    const DEBUG_ACCUMULATORS = array( 'hit' => array( 'querycache_hit', 'Hits' ),
                                      'miss' => array( 'querycache_miss', 'Misses (lookup only)' ),
                                      'store' => array( 'querycache_store', 'Stores' ),
                                      'skip' => array( 'querycache_skip', 'Not cached' ) );

    /** Counts one statement as $what (hit, miss, store, skip) and adds the time since $started to its accumulator. */
    protected static function debugTime( $what, $started )
    {
        self::$debug['count'][$what]++;
        list( $key, $name ) = self::DEBUG_ACCUMULATORS[$what];
        $debug = eZDebug::instance();
        if ( !isset( $debug->TimeAccumulatorList[$key] ) )
            eZDebug::createAccumulator( $key, 'querycache_total', $name );
        $debug->TimeAccumulatorList[$key]['time'] += microtime( true ) - $started;
        $debug->TimeAccumulatorList[$key]['count']++;
    }

    /** Counts a statement that was not cached, by reason, and its lookup time. */
    protected static function debugSkip( $reason, $started )
    {
        if ( $started === null )
            return;
        self::$debug['skipped'][$reason] = ( self::$debug['skipped'][$reason] ?? 0 ) + 1;
        self::debugTime( 'skip', $started );
    }

    /** Counts a write, and remembers one that makes every result stale ($everything), for the debug report. */
    protected static function debugWrite( $sql, $everything )
    {
        if ( empty( $GLOBALS['eZDebugEnabled'] ) || self::debugStart() === null )
            return;
        self::$debug['count']['write']++;
        if ( !$everything )
            return;
        if ( count( self::$debug['stale'] ) >= self::DEBUG_MAX_STALE_STATEMENTS )
        {
            self::$debug['stale_more']++;
            return;
        }
        // Literals masked: values from requests and content stay out of the
        // report. Only the start is masked: an unterminated literal is masked
        // to the end, so cutting the text first hides nothing it would show.
        $text = preg_replace( '/\s+/', ' ', trim( self::maskLiterals( substr( (string)$sql, 0, 4096 ) ) ) );
        self::$debug['stale'][] = strlen( $text ) > 200 ? substr( $text, 0, 200 ) . ' ...' : $text;
    }

    /**
     * $sql with every string literal replaced by '?'. Where a literal ends
     * depends on the database: SQL-standard quoting doubles a quote inside it
     * ('it''s', Oracle, PostgreSQL, SQLite), MySQL also escapes it with a
     * backslash ('it\'s', what eZDBInterface::escapeString() writes there), and
     * a backslash before the closing quote ('C:\') ends a standard literal but
     * not a MySQL one. Both readings are masked, and so is everything from an
     * unterminated quote to the end: no part of a literal shows under either.
     * Double-quoted text (an identifier, except in MySQL without ANSI_QUOTES)
     * is left as it is.
     *
     * @param string $sql
     * @return string
     */
    public static function maskLiterals( $sql )
    {
        $sql = (string)$sql;
        if ( strpos( $sql, "'" ) === false )
            return $sql;
        $ranges = array();
        foreach ( array( "/'(?:[^']++|'')*+(?:'|$)/", "/'(?:[^'\\\\]++|''|\\\\.?)*+(?:'|$)/s" ) as $pattern )
        {
            if ( preg_match_all( $pattern, $sql, $m, PREG_OFFSET_CAPTURE ) )
            {
                foreach ( $m[0] as $hit )
                    $ranges[] = array( $hit[1], $hit[1] + strlen( $hit[0] ) );
            }
        }
        sort( $ranges );
        $out = '';
        $pos = 0;
        $end = -1;
        foreach ( $ranges as $range )
        {
            if ( $range[0] < $end )
            {
                $end = max( $end, $range[1] );
                continue;
            }
            if ( $end >= 0 )
            {
                $out .= "'?'";
                $pos = $end;
            }
            $out .= substr( $sql, $pos, $range[0] - $pos );
            $end = $range[1];
        }
        if ( $end >= 0 )
        {
            $out .= "'?'";
            $pos = $end;
        }
        return $out . substr( $sql, $pos );
    }

    /**
     * This request's (or, after eZDebug::reset(), this job's) figures for the
     * debug output, from the report's own counters, or null while nothing was
     * measured (debug output off, Report=disabled, or no statement yet). Reads
     * no state and sets no timing point: 'generation' is the one the request
     * last read, null before it read any.
     *
     * @return array|null mode, apcu, storage, generation, hits, misses, stores, not_cached,
     *                    writes, hit_rate (percent, null without lookups), saved_ms,
     *                    request_ms (this request so far, see requestMs(); null when unknown),
     *                    saved_share (saved_ms in percent of request_ms, see savedShare()),
     *                    hits_unmeasured, skipped (reason => count), stale (statements, literals masked), stale_more,
     *                    lock_failed (a write of this request could not take the state lock)
     */
    public static function debugSnapshot()
    {
        if ( self::$debug === null )
            return null;
        $d = self::$debug;
        $looked = $d['count']['hit'] + $d['count']['miss'];
        $requestMs = self::requestMs();
        return array(
            'mode' => self::settings()['mode'],
            'apcu' => self::apcuUsable(),
            'storage' => self::storage(),
            'generation' => self::$state !== null ? (int)self::$state['generation'] : null,
            'hits' => $d['count']['hit'],
            'misses' => $d['count']['miss'],
            'stores' => $d['count']['store'],
            'not_cached' => $d['count']['skip'],
            'writes' => $d['count']['write'],
            'hit_rate' => $looked > 0 ? round( 100 * $d['count']['hit'] / $looked, 1 ) : null,
            'saved_ms' => round( $d['saved_ms'], 1 ),
            'request_ms' => $requestMs,
            // from the rounded time the snapshot reports, so its share always agrees with its own figures
            'saved_share' => self::savedShare( round( $d['saved_ms'], 1 ), $requestMs ),
            'hits_unmeasured' => $d['hits_unmeasured'],
            'skipped' => $d['skipped'],
            'stale' => $d['stale'],
            'stale_more' => $d['stale_more'],
            // a write of this request could not take state.lock and made everything stale
            'lock_failed' => self::$lockLogged,
        );
    }

    /** @var float|null where the page ends for requestMs(): set by the Exp Debug bar when its output starts; null: now */
    protected static $requestEnd = null;

    /**
     * Ends the page for requestMs() at $time (microtime), so every figure the
     * debug output gives -- the report's row and the bar's chip -- measures the
     * same span; null measures to now again. resetRequest() clears it.
     *
     * @param float|null $time
     */
    public static function setRequestEnd( $time )
    {
        self::$requestEnd = $time === null ? null : (float)$time;
    }

    /**
     * How long this request has taken so far, in ms, on the one time base the
     * Exp Debug bar measures the page's time on as well (expDebugBarSummary):
     * from eZDebug's script start, which the web kernel sets at the start of
     * every request (in a persistent worker of Exponential Velocity too), else
     * from PHP's REQUEST_TIME_FLOAT (scripts; Velocity sets it for every
     * request), to where setRequestEnd() ended the page (the start of the bar's
     * output), else to eZDebug's script stop once that is set, else to now. Null
     * when no start is known, or when the result is not plausible (negative, or
     * more than a day: a start left from an earlier request would make every
     * share meaningless).
     *
     * @return float|null
     */
    public static function requestMs()
    {
        $debug = class_exists( 'eZDebug', false ) ? eZDebug::instance() : null;
        if ( $debug && $debug->ScriptStart )
            $start = (float)$debug->ScriptStart;
        else if ( isset( $_SERVER['REQUEST_TIME_FLOAT'] ) )
            $start = (float)$_SERVER['REQUEST_TIME_FLOAT'];
        else
            return null;
        $stop = self::$requestEnd ?? ( $debug && $debug->ScriptStop ? (float)$debug->ScriptStop : microtime( true ) );
        $ms = ( $stop - $start ) * 1000;
        return $ms >= 0 && $ms < 86400000 ? round( $ms, 1 ) : null;
    }

    /**
     * The database time the hits saved, in percent of the time the request
     * took with them: 200 means the hits saved twice the request's time, so
     * without the cache it would have taken three times as long. Null when
     * nothing was saved or the request's time is unknown.
     *
     * @param float $savedMs
     * @param float|null $requestMs
     * @return int|null
     */
    public static function savedShare( $savedMs, $requestMs )
    {
        if ( $requestMs === null || $requestMs <= 0 || round( (float)$savedMs ) <= 0 )
            return null;
        return (int)round( 100 * $savedMs / $requestMs );
    }

    /**
     * How many times as long the request would have taken without the cache,
     * rounded, once the hits saved at least the request's own time (a share of
     * 100 % or more: "186 %" alone reads like a share of the page); null below.
     *
     * @param float $savedMs
     * @param float|null $requestMs
     * @return int|null
     */
    public static function savedFactor( $savedMs, $requestMs )
    {
        $share = self::savedShare( $savedMs, $requestMs );
        if ( $share === null || $share < 100 )
            return null;
        return (int)round( ( $requestMs + $savedMs ) / $requestMs );
    }

    /**
     * The bottom report of the debug output: this request's (or, after
     * eZDebug::reset(), this job's) counters, the database time the hits
     * saved, why statements were not cached and which writes made everything
     * stale. The Exp Debug bar shows it in its SQL tab.
     *
     * @param bool $as_html
     * @return string
     */
    public static function debugReport( $as_html = true )
    {
        $d = self::debugSnapshot();
        if ( $d === null )
            return '';
        $rows = array(
            'Mode' => $d['mode'] . ( $d['mode'] !== 'shared' ? ''
                      : ( $d['storage'] !== null ? ' (' . $d['storage'] . ')' : ' (no APCu: works as request)' ) ),
            // as the request last read it; the report itself reads nothing and sets no timing point
            'Generation' => $d['generation'] ?? 'not read',
            'Hits' => $d['hits'],
            'Misses' => $d['misses'],
            'Hit rate' => $d['hit_rate'] !== null ? $d['hit_rate'] . ' %' : '-',
            'Stored' => $d['stores'],
            'Not cached' => $d['not_cached'],
            'Writes' => $d['writes'],
            'Database time saved (estimated)' => $d['saved_ms'] . ' ms'
                . ( $d['saved_share'] !== null
                    ? ' = ' . $d['saved_share'] . ' % of the page so far (' . round( $d['request_ms'] ) . ' ms; without the cache about '
                      . round( $d['request_ms'] + $d['saved_ms'] ) . ' ms'
                      . ( ( $factor = self::savedFactor( $d['saved_ms'], $d['request_ms'] ) ) !== null ? ', ' . $factor . ' times as long' : '' ) . ')'
                    : '' )
                . ( $d['hits_unmeasured'] ? ' (+ ' . $d['hits_unmeasured'] . ' hits on entries without a duration)' : '' ),
        );
        foreach ( $d['skipped'] as $reason => $n )
            $rows['Not cached: ' . $reason] = $n;
        if ( !empty( $d['lock_failed'] ) )
            $rows['State lock'] = 'could not be taken: this request\'s writes made every cached result stale'
                                . ' (state.lock must be writable by every user the site runs as; on NFS: NFSv4 or lockd)';
        $stale = $d['stale'];
        if ( $d['stale_more'] )
            $stale[] = '... and ' . $d['stale_more'] . ' more';

        if ( !$as_html )
        {
            $out = "Query cache\n";
            foreach ( $rows as $label => $value )
                $out .= sprintf( "%-40s %s\n", $label, $value );
            foreach ( $stale as $sql )
                $out .= 'Made everything stale: ' . $sql . "\n";
            return $out;
        }
        $out = '<div id="querycachereport"><h3>Query cache:</h3>'
             . '<table id="querycache" class="debug_resource_usage" title="SQL query cache of this request">';
        foreach ( $rows as $label => $value )
            $out .= '<tr class="data"><td>' . self::html( $label ) . '</td><td>' . self::html( $value ) . '</td></tr>';
        foreach ( $stale as $sql )
            $out .= '<tr class="data"><td>Made everything stale</td><td>' . self::html( $sql ) . '</td></tr>';
        return $out . '</table></div>';
    }

    protected static function html( $value )
    {
        return htmlspecialchars( (string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
    }

    /** inventory() reads at most this many APCu entries, and for at most this many seconds. */
    const INVENTORY_MAX_ENTRIES = 5000;
    const INVENTORY_MAX_SECONDS = 1.0;

    /**
     * What this server holds, for the cache tab of the Exp Debug bar: status()
     * (settings, state, counters), the APCu memory, and the entries (from APCu
     * or, with the file storage, from their files; hits null) grouped by
     * the tables they read (an entry that read several tables counts for each)
     * with their rows, size and hits, and the largest entries. Entries carry no
     * statement text, only its key. Reads the entries with their rows, at most
     * INVENTORY_MAX_ENTRIES of them for at most INVENTORY_MAX_SECONDS: on request
     * only. 'entries' and 'memory' count what was read ('truncated' when that was
     * not all of it).
     *
     * @param int $limit tables and entries listed
     * @return array status() plus 'sma' (size, available, used_pct) or null,
     *               'tables', 'largest', 'entries_read', 'truncated'
     */
    public static function inventory( $limit = 15 )
    {
        // without the paths of the state file and of the result files: the inventory goes to the browser
        $out = array_diff_key( self::status( false ), array( 'state_file' => true, 'entries_dir' => true ) )
             + array( 'sma' => null, 'tables' => array(), 'largest' => array(),
                      'entries_read' => 0, 'truncated' => false );
        if ( $out['storage'] === 'file' )
            return self::fileInventory( $out, $limit );
        if ( !$out['apcu'] || !class_exists( 'APCUIterator' ) )
            return $out;
        $sma = @apcu_sma_info( true );
        if ( is_array( $sma ) && isset( $sma['seg_size'], $sma['num_seg'], $sma['avail_mem'] ) )
        {
            $size = (int)$sma['seg_size'] * (int)$sma['num_seg'];
            $out['sma'] = array( 'size' => $size, 'available' => (int)$sma['avail_mem'],
                                 'used_pct' => $size > 0 ? round( 100 * ( $size - $sma['avail_mem'] ) / $size, 1 ) : null );
        }
        $now = time();
        $deadline = microtime( true ) + self::INVENTORY_MAX_SECONDS;
        $tables = array();
        $largest = array();
        $it = new APCUIterator( '/^ezqc:/', APC_ITER_KEY | APC_ITER_VALUE | APC_ITER_MEM_SIZE | APC_ITER_NUM_HITS | APC_ITER_CTIME );
        foreach ( $it as $item )
        {
            if ( $out['entries_read'] >= self::INVENTORY_MAX_ENTRIES || microtime( true ) > $deadline )
            {
                $out['truncated'] = true;
                break;
            }
            $out['entries_read']++;
            $out['entries']++;
            $out['memory'] += (int)$item['mem_size'];
            $value = $item['value'];
            if ( !is_array( $value ) || !isset( $value['tables'] ) )
                continue;
            $rows = isset( $value['rows'] ) && is_array( $value['rows'] ) ? count( $value['rows'] ) : 0;
            $bytes = (int)$item['mem_size'];
            $hits = (int)$item['num_hits'];
            foreach ( (array)$value['tables'] as $t )
            {
                if ( !isset( $tables[$t] ) )
                    $tables[$t] = array( 'table' => $t, 'entries' => 0, 'rows' => 0, 'bytes' => 0, 'hits' => 0 );
                $tables[$t]['entries']++;
                $tables[$t]['rows'] += $rows;
                $tables[$t]['bytes'] += $bytes;
                $tables[$t]['hits'] += $hits;
            }
            $largest[] = array( 'key' => substr( (string)$item['key'], 5, 12 ), 'tables' => array_values( (array)$value['tables'] ),
                                'rows' => $rows, 'bytes' => $bytes, 'hits' => $hits,
                                'age_s' => max( 0, $now - (int)$item['creation_time'] ) );
        }
        usort( $tables, function ( $a, $b ) { return $b['bytes'] <=> $a['bytes'] ?: strcmp( $a['table'], $b['table'] ); } );
        usort( $largest, function ( $a, $b ) { return $b['bytes'] <=> $a['bytes'] ?: strcmp( $a['key'], $b['key'] ); } );
        $out['tables'] = array_slice( array_values( $tables ), 0, max( 1, (int)$limit ) );
        $out['largest'] = array_slice( $largest, 0, max( 1, (int)$limit ) );
        return $out;
    }

    /** inventory() for the file storage: 'entries' and 'memory' (bytes on disk) count the files read. */
    protected static function fileInventory( array $out, $limit )
    {
        $out['entries'] = 0;
        $out['memory'] = 0;
        $now = time();
        $deadline = microtime( true ) + self::INVENTORY_MAX_SECONDS;
        $tables = array();
        $largest = array();
        foreach ( self::entryFiles() as $file => $name )
        {
            if ( substr( $name, -4 ) === '.tmp' )
                continue;
            if ( $out['entries_read'] >= self::INVENTORY_MAX_ENTRIES || microtime( true ) > $deadline )
            {
                $out['truncated'] = true;
                break;
            }
            $raw = @file_get_contents( $file );
            if ( $raw === false )
                continue;
            $out['entries_read']++;
            $out['entries']++;
            $bytes = strlen( $raw );
            $out['memory'] += $bytes;
            $value = @unserialize( $raw, array( 'allowed_classes' => false ) );
            if ( !is_array( $value ) || !isset( $value['tables'] ) )
                continue;
            $rows = isset( $value['rows'] ) && is_array( $value['rows'] ) ? count( $value['rows'] ) : 0;
            foreach ( (array)$value['tables'] as $t )
            {
                if ( !isset( $tables[$t] ) )
                    $tables[$t] = array( 'table' => $t, 'entries' => 0, 'rows' => 0, 'bytes' => 0, 'hits' => null );
                $tables[$t]['entries']++;
                $tables[$t]['rows'] += $rows;
                $tables[$t]['bytes'] += $bytes;
            }
            $largest[] = array( 'key' => substr( $name, 0, 12 ), 'tables' => array_values( (array)$value['tables'] ),
                                'rows' => $rows, 'bytes' => $bytes, 'hits' => null,
                                'age_s' => max( 0, $now - (int)( $value['created'] ?? $now ) ) );
        }
        usort( $tables, function ( $a, $b ) { return $b['bytes'] <=> $a['bytes'] ?: strcmp( $a['table'], $b['table'] ); } );
        usort( $largest, function ( $a, $b ) { return $b['bytes'] <=> $a['bytes'] ?: strcmp( $a['key'], $b['key'] ); } );
        $out['tables'] = array_slice( array_values( $tables ), 0, max( 1, (int)$limit ) );
        $out['largest'] = array_slice( $largest, 0, max( 1, (int)$limit ) );
        return $out;
    }

    // ── Writes ───────────────────────────────────────────────────────────

    /**
     * After a driver ran a statement that is not a SELECT: the tables it wrote
     * are stale from now on -- at once outside a transaction, at COMMIT inside
     * one. A write whose tables cannot be read makes everything stale.
     */
    public static function noteWrite( $db, $sql )
    {
        // The rows the kernel keeps for the length of a request (expRequestObjectCache) go stale with a write too,
        // whatever this cache's own mode is.
        if ( class_exists( 'expRequestObjectCache', false ) )
            expRequestObjectCache::noteWrite( $sql );
        if ( !self::enabled() )
            return;
        // An anonymous PL/SQL block (Oracle) can write anything: DECLARE ..., or
        // BEGIN ... END; -- unlike the bare BEGIN that starts a transaction in
        // MySQL. Its tables cannot be read, so it makes everything stale.
        if ( preg_match( '/^\s*DECLARE\b/i', $sql ) || preg_match( '/^\s*BEGIN\b.*\bEND\b\s*;?\s*$/is', $sql ) )
        {
            self::$stats['writes']++;
            self::debugWrite( $sql, true );
            if ( ( $db->TransactionCounter ?? 0 ) > 0 )
                self::$pending['*'] = true;
            else
                self::bump( null );
            return;
        }
        $verb = strtoupper( (string)strtok( ltrim( $sql ), " \t\r\n(" ) );
        // ezoracle runs one ALTER SESSION on every connect. Counted as a write of
        // unknown tables it made every result stale on every request. Its parameters
        // (SESSION_KEY_PARAMETERS) go into the connection's key instead; any other
        // ALTER SESSION (CURRENT_SCHEMA, EDITION, CONTAINER ...) stays an unreadable write.
        if ( $verb === 'ALTER' && ( $set = self::sessionSettings( $sql ) ) !== null )
        {
            self::noteSession( $db, $set );
            return;
        }
        if ( in_array( $verb, array( 'SELECT', 'SHOW', 'DESCRIBE', 'DESC', 'EXPLAIN', 'SET', 'BEGIN', 'START', 'COMMIT', 'ROLLBACK', 'SAVEPOINT', 'RELEASE', 'PRAGMA', 'USE', 'LOCK', 'UNLOCK', 'ANALYZE', 'CHECK', 'CHECKSUM', 'FLUSH', 'KILL', 'OPTIMIZE', 'VACUUM' ), true ) )
            return;
        // Temporary tables are never cached, so their writes invalidate
        // nothing and stay out of the shared state.
        if ( preg_match( '/^\s*CREATE\s+TEMPORARY\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?([`"\w.]+)/i', $sql, $m ) )
        {
            $name = self::tableName( $m[1] );
            if ( $name !== null )
                self::$temporary[$name] = true;
            return;
        }
        if ( preg_match( '/^\s*DROP\s+TEMPORARY\s+TABLE\b/i', $sql ) )
            return;
        self::$stats['writes']++;
        // A change to the schema makes everything stale, not only the tables it names: views, foreign keys and
        // triggers on them change with it, and so does what a schema check reads.
        $tables = self::isSchemaChange( $sql ) ? null : self::writtenTables( $sql, self::backslashEscapes( $db ) );
        self::debugWrite( $sql, $tables === null );
        if ( $tables !== null )
        {
            $tables = array_values( array_filter( $tables, function ( $t ) { return !self::isTemporary( $t ); } ) );
            if ( !$tables )
                return;
        }
        if ( ( $db->TransactionCounter ?? 0 ) > 0 )
        {
            if ( $tables === null )
                self::$pending['*'] = true;
            else
                foreach ( $tables as $t ) self::$pending[$t] = true;
            return;
        }
        self::bump( $tables );
    }

    /**
     * Whether $sql changes the schema (DDL): CREATE, ALTER, DROP, RENAME, COMMENT ON, GRANT or REVOKE. TRUNCATE
     * empties the tables it names and changes nothing else, so it stays a write of those tables. noteWrite() has
     * taken out ALTER SESSION and the temporary tables before.
     *
     * @param string $sql
     * @return bool
     */
    public static function isSchemaChange( $sql )
    {
        return preg_match( '/^\s*(?:CREATE|ALTER|DROP|RENAME|COMMENT|GRANT|REVOKE)\b/i', (string)$sql ) === 1;
    }

    /**
     * Whether $sql is an ALTER SESSION SET that changes nothing a stored result
     * could be wrong about: it only sets parameters of SESSION_KEY_PARAMETERS
     * (the statement ezoracle runs on every connect, with or without
     * OracleCaseInsensitive). noteWrite() makes such a statement part of the
     * connection's key instead of a write.
     *
     * @param string $sql
     * @return bool
     */
    public static function isNeutralAlterSession( $sql )
    {
        return self::sessionSettings( $sql ) !== null;
    }

    /**
     * The parameters an ALTER SESSION SET sets (NAME => value, names and
     * unquoted values in upper case, a quoted value as written), or null when
     * $sql is anything else or sets a parameter outside SESSION_KEY_PARAMETERS.
     *
     * @param string $sql
     * @return array|null
     */
    public static function sessionSettings( $sql )
    {
        if ( !preg_match( '/^\s*ALTER\s+SESSION\s+SET\s+(.+?)\s*;?\s*$/is', $sql, $m ) )
            return null;
        $rest = $m[1];
        $set = array();
        while ( $rest !== '' )
        {
            if ( !preg_match( "/^([A-Za-z_][A-Za-z0-9_\$#]*)\s*=\s*('(?:[^']++|'')*+'|[^\s']++)\s*/", $rest, $p ) )
                return null;
            $name = strtoupper( $p[1] );
            if ( !preg_match( self::SESSION_KEY_PARAMETERS, $name ) )
                return null;
            $set[$name] = $p[2][0] === "'" ? $p[2] : strtoupper( $p[2] );
            $rest = (string)substr( $rest, strlen( $p[0] ) );
        }
        return $set ?: null;
    }

    /**
     * Adds the session parameters $set to what the key of $db's statements
     * carries from now on. A connection's session lives as long as the driver
     * object (a persistent worker's too), so this is not reset per request.
     */
    protected static function noteSession( $db, array $set )
    {
        if ( self::$session === null )
            // WeakMap from PHP 8.0 on; on PHP 7.4 SplObjectStorage (the same array access, but it keeps
            // the driver alive, which is how long a connection lives anyway)
            self::$session = class_exists( 'WeakMap' ) ? new WeakMap() : new SplObjectStorage();
        $all = ( isset( self::$session[$db] ) ? self::$session[$db]['set'] : array() );
        foreach ( $set as $name => $value )
            $all[$name] = $value;
        ksort( $all );
        $text = '';
        foreach ( $all as $name => $value )
            $text .= $name . '=' . $value . ' ';
        self::$session[$db] = array( 'set' => $all, 'key' => $text );
    }

    /**
     * What key() adds for $db: the session parameters noteSession() saw on it,
     * '' for a connection that set none.
     *
     * @param object $db
     * @return string
     */
    public static function sessionKey( $db )
    {
        return self::$session !== null && isset( self::$session[$db] ) ? self::$session[$db]['key'] : '';
    }

    /**
     * Whether a table is temporary: created as one by this process, or named
     * the way eZDBInterface::generateUniqueTempTableName() names them
     * (ezproductcoll_tmp_123, ezsearch_tmp_4, eznode_count_56, ...).
     */
    public static function isTemporary( $table )
    {
        return isset( self::$temporary[$table] ) || preg_match( '/(?:_tmp_|^eznode_count_)\d+$/', $table ) === 1;
    }

    /** From eZDBInterface::commit(), once the outermost transaction is committed. */
    public static function afterCommit()
    {
        if ( !self::$pending )
            return;
        $pending = self::$pending;
        self::$pending = array();
        self::bump( isset( $pending['*'] ) ? null : array_keys( $pending ) );
    }

    /** From eZDBInterface::rollback(): nothing written was kept. */
    public static function afterRollback()
    {
        if ( class_exists( 'expRequestObjectCache', false ) )
            expRequestObjectCache::afterRollback();
        self::$pending = array();
    }

    /**
     * Everything stale at once (Setup > Caches, ezcache.php --clear-id=querycache).
     *
     * @param bool $cleanup remove the result files as well, which takes longer
     */
    public static function clearAll( $cleanup = true )
    {
        // A clear also forgets the last lock failure (status() 'lock_failed'): an admin who fixed state.lock clears
        // the cache to see whether the notice comes back.
        self::bump( null, true );
        // Result files from before the new generation are never answered again: free their space now.
        if ( $cleanup && is_dir( self::entriesDir() ) )
            self::cleanupFiles();
    }

    /** Marks tables (null: all) written now, in the shared state and this request. */
    protected static function bump( $tables, $forgetLockFailure = false )
    {
        $now = microtime( true );
        // The memo forgets what the write touched: it would otherwise answer
        // this request's next read of the table from before the write.
        foreach ( self::$memo as $key => $entry )
        {
            if ( $tables === null || array_intersect( $entry['tables'], $tables ) )
                unset( self::$memo[$key] );
        }
        self::updateState( function ( $s ) use ( $tables, $now, $forgetLockFailure ) {
            if ( $forgetLockFailure )
                unset( $s['lockFailed'] );
            if ( $tables === null )
            {
                $s['generation'] = (int)$s['generation'] + 1;
                $s['genTime'] = $now;
                $s['tables'] = array();
            }
            else
            {
                // A write older than the longest entry life can no longer matter.
                $horizon = $now - self::settings()['maxAge'] - 1;
                foreach ( $s['tables'] as $t => $time )
                {
                    if ( $time < $horizon )
                        unset( $s['tables'][$t] );
                }
                foreach ( $tables as $t )
                    $s['tables'][$t] = $now;
            }
            return $s;
        } );
    }

    // ── State ────────────────────────────────────────────────────────────

    /**
     * Where the state file lives: in shared mode on a cluster the shared state directory (sharedStateDir), so a write
     * on any server makes the results of every server stale at once; otherwise this server's own (localDir()).
     */
    public static function stateDir()
    {
        if ( self::$stateDir !== null )
            return self::$stateDir;
        $s = self::settings();
        if ( $s['mode'] === 'shared' && ( $s['sharedStateDir'] ?? '' ) !== '' )
            return $s['sharedStateDir'];
        return self::localDir();
    }

    /** This server's own directory of the cache: the state on one server, and the result files always. */
    public static function localDir()
    {
        if ( self::$localDir !== null )
            return self::$localDir;
        if ( self::$stateDir !== null )
            return self::$stateDir;
        return eZSys::rootDir() . '/' . eZSys::cacheDirectory() . '/querycache';
    }

    /** @var string|null another directory for this server's own files (tests: two servers in one process); null for the site's */
    protected static $localDir = null;

    /** Uses another directory for this server's own files (tests), or the site's again with null. */
    public static function setLocalDir( $dir )
    {
        self::$localDir = $dir;
        self::$state = null;
    }

    /**
     * The state as this request knows it, read again when it is older than a
     * second, so a long script sees other processes' writes.
     */
    public static function state()
    {
        $now = microtime( true );
        if ( self::$state === null || $now - self::$stateRead > 1.0 )
        {
            $raw = @file_get_contents( self::stateDir() . '/state.ser' );
            $s = $raw === false ? false : @unserialize( $raw, array( 'allowed_classes' => false ) );
            // No file, or one that cannot be read: no id, so no result kept under an earlier file is current
            self::$state = is_array( $s ) ? $s : array( 'generation' => 1, 'genTime' => 0, 'tables' => array(), 'id' => null );
            self::$stateRead = $now;
        }
        // Once per debug report, where the request first looks at the state.
        if ( self::$debug !== null && !self::$debug['state_point'] )
            self::debugStatePoint();
        return self::$state;
    }

    /** Uses another state directory (tests), or the site's again with null. */
    public static function setStateDir( $dir )
    {
        self::$stateDir = $dir;
        self::$state = null;
    }

    /** The state as on disk now (setup/info, tests), without touching this request's memo. */
    public static function freshState()
    {
        self::$state = null;
        return self::state();
    }

    /** Makes the state directory; a root process (Velocity, a CLI script) hands it to the owner of its parent. */
    protected static function makeStateDir( $dir, $asRoot )
    {
        if ( is_dir( $dir ) )
            return;
        @mkdir( $dir, eZDir::dirMode( 0770 ), true );
        // A root-owned directory left behind would keep the site user's cron and FPM from writing in it.
        if ( $asRoot && ( $parent = @stat( dirname( $dir ) ) ) && $parent['uid'] !== 0 )
        {
            @chown( $dir, $parent['uid'] );
            @chgrp( $dir, $parent['gid'] );
        }
    }

    /** How often lockState() opens state.lock again when the file it locked was replaced meanwhile. */
    const LOCK_ATTEMPTS = 3;

    /**
     * Opens state.lock and takes it, or false. The lock must be on the file at the path: a process that waited for
     * it while the cache directory was deleted (an rm -r, ezcache.php) gets it on a file that is gone, while the next
     * process creates a new state.lock and takes that one -- both would write the state at once, and one's tables
     * would be lost. So the file held is compared with the one at the path, and opened again when they differ.
     *
     * @param string $dir
     * @param bool $asRoot
     * @return resource|false
     */
    protected static function lockState( $dir, $asRoot )
    {
        $path = $dir . '/state.lock';
        for ( $attempt = 0; $attempt < self::LOCK_ATTEMPTS; $attempt++ )
        {
            self::makeStateDir( $dir, $asRoot );
            $lock = @fopen( $path, 'c' );
            if ( !$lock )
                return false;
            if ( !flock( $lock, LOCK_EX ) )
            {
                fclose( $lock );
                return false;
            }
            // Not from the stat cache: in a persistent worker (Velocity) it may hold the file before the deletion.
            clearstatcache( true, $path );
            $held = @fstat( $lock );
            $there = @stat( $path );
            if ( $held && $there && $held['ino'] === $there['ino'] && $held['dev'] === $there['dev'] )
                return $lock;
            flock( $lock, LOCK_UN );
            fclose( $lock );
        }
        return false;
    }

    protected static function updateState( $change )
    {
        $dir = self::stateDir();
        $asRoot = function_exists( 'posix_geteuid' ) && posix_geteuid() === 0;
        $lock = self::lockState( $dir, $asRoot );
        self::$state = null;
        $state = call_user_func( $change, self::state() );
        if ( !$lock )
        {
            // Without the lock another process's change can be lost between reading and writing the state: a write
            // it noted for its tables would vanish. Making everything stale narrows that to the moment between this
            // read and this rename (a locked writer's change in between is still overwritten); it does not close
            // it. The lock is what makes the state safe: state.lock must be writable by every user the site runs
            // as, and on NFS needs NFSv4 or lockd.
            if ( !self::$lockLogged )
                error_log( 'eZDBQueryCache: could not lock ' . $dir . '/state.lock; writes make every cached result stale' );
            self::$lockLogged = true;
            $state['generation'] = (int)$state['generation'] + 1;
            $state['genTime'] = microtime( true );
            $state['tables'] = array();
            // Kept in the shared state, so Setup > System information shows it whichever process failed (a cronjob
            // as another user, a Velocity worker); clearAll() forgets it.
            $state['lockFailed'] = time();
        }
        // A new file (none before, or one that could not be read) gets an id of its own: see current()
        if ( empty( $state['id'] ) )
        {
            try
            {
                $state['id'] = bin2hex( random_bytes( 8 ) );
            }
            catch ( Exception $e )
            {
                $state['id'] = uniqid( '', true ) . mt_rand();
            }
        }
        $tmp = $dir . '/state.ser.' . getmypid() . '.' . mt_rand() . '.tmp';
        $ok = @file_put_contents( $tmp, serialize( $state ) ) !== false;
        if ( $ok )
        {
            // the mode is a convenience for other users of the group; a failure does not stop the write
            @chmod( $tmp, eZFile::fileMode( 0660 ) );
            $ok = @rename( $tmp, $dir . '/state.ser' );
        }
        if ( !$ok )
        {
            @unlink( $tmp );
            error_log( 'eZDBQueryCache: could not write ' . $dir . '/state.ser; cached results may be stale until MaxAge' );
        }
        // A root process (a script, a server) leaves the files to the directory's owner.
        if ( $asRoot && ( $owner = @stat( $dir ) ) && $owner['uid'] !== 0 )
        {
            @chown( $dir . '/state.ser', $owner['uid'] );
            @chgrp( $dir . '/state.ser', $owner['gid'] );
            @chown( $dir . '/state.lock', $owner['uid'] );
            @chgrp( $dir . '/state.lock', $owner['gid'] );
        }
        self::$state = $state;
        self::$stateRead = microtime( true );
        if ( $lock )
        {
            flock( $lock, LOCK_UN );
            fclose( $lock );
        }
    }

    /** Resets what belongs to one request (a persistent worker calls this per request). */
    public static function resetRequest()
    {
        self::flushStats();
        self::$memo = array();
        self::$pending = array();
        self::$state = null;
        self::$settings = null;
        self::$stats = array( 'hits' => 0, 'misses' => 0, 'stores' => 0, 'uncacheable' => 0, 'writes' => 0, 'reserve' => 0 );
        self::$debug = null;
        self::$requestEnd = null;
        self::$lockLogged = false;
    }

    /** @var string|false eZExecution::requestKey() of the request flushStats() is registered to run at the end of */
    protected static $flushRegistered = false;

    /**
     * Adds this request's counters to the totals of the server process group
     * (APCu ezqcstat:*), for Setup > System information, and zeroes them. Runs
     * at shutdown and again at the next resetRequest(), whichever comes first,
     * so a persistent worker counts every request once.
     */
    public static function flushStats()
    {
        $any = array_sum( self::$stats ) > 0;
        if ( $any && function_exists( 'apcu_enabled' ) && apcu_enabled() )
        {
            if ( !@apcu_exists( 'ezqcstat:since' ) )
                @apcu_add( 'ezqcstat:since', time() );
            foreach ( self::$stats as $name => $n )
            {
                if ( $n > 0 && @apcu_inc( 'ezqcstat:' . $name, $n ) === false )
                    @apcu_store( 'ezqcstat:' . $name, $n );
            }
            if ( @apcu_inc( 'ezqcstat:requests', 1 ) === false )
                @apcu_store( 'ezqcstat:requests', 1 );
        }
        self::$stats = array( 'hits' => 0, 'misses' => 0, 'stores' => 0, 'uncacheable' => 0, 'writes' => 0, 'reserve' => 0 );
    }

    /** Makes sure the counters of a plain (non-persistent) request are flushed. */
    protected static function registerFlush()
    {
        if ( self::$flushRegistered !== eZExecution::requestKey() )
        {
            self::$flushRegistered = eZExecution::requestKey();
            register_shutdown_function( array( __CLASS__, 'flushStats' ) );
        }
    }

    /**
     * What Setup > System information shows: settings, state, where shared mode
     * keeps results ('storage'), what this server holds in APCu or in the result
     * files (entries, memory = bytes on disk) and its counters since they were
     * last reset (APCu only).
     */
    public static function status( $countEntries = true )
    {
        $s = self::settings();
        $state = self::freshState();
        $tables = $state['tables'] ?? array();
        arsort( $tables );
        $out = array(
            'mode' => $s['mode'],
            'enabled' => $s['mode'] !== 'off',
            'max_age' => $s['maxAge'],
            'max_rows' => $s['maxRows'],
            'apcu_reserve' => $s['apcuReserve'] ?? 25,
            'storage_setting' => $s['storage'] ?? 'auto',
            'exclude' => array_keys( $s['exclude'] ),
            'state_file' => self::stateDir() . '/state.ser',
            'state_exists' => is_file( self::stateDir() . '/state.ser' ),
            'lock_file' => self::stateDir() . '/state.lock',
            'generation' => (int)( $state['generation'] ?? 1 ),
            'cleared' => (int)( $state['genTime'] ?? 0 ),
            // when a write last could not take state.lock (any process; clearAll() forgets it), 0: never
            'lock_failed' => (int)( $state['lockFailed'] ?? 0 ),
            'tables_tracked' => count( $tables ),
            'recent_writes' => array_slice( array_map( 'intval', $tables ), 0, 8, true ),
            'apcu' => function_exists( 'apcu_enabled' ) && apcu_enabled(),
            'storage' => self::storage(),
            'entries_dir' => self::entriesDir(),
            'entries' => 0,
            'entries_truncated' => false,
            'memory' => 0,
            'counters' => null,
        );
        if ( $out['storage'] === 'file' && $countEntries )
        {
            // like inventory(): at most INVENTORY_MAX_ENTRIES files for INVENTORY_MAX_SECONDS ('entries_truncated')
            $deadline = microtime( true ) + self::INVENTORY_MAX_SECONDS;
            foreach ( self::entryFiles() as $file => $name )
            {
                if ( substr( $name, -4 ) === '.tmp' )
                    continue;
                if ( $out['entries'] >= self::INVENTORY_MAX_ENTRIES || microtime( true ) > $deadline )
                {
                    $out['entries_truncated'] = true;
                    break;
                }
                $out['entries']++;
                $out['memory'] += (int)@filesize( $file );
            }
        }
        if ( $out['apcu'] && class_exists( 'APCUIterator' ) )
        {
            // inventory() counts while it reads the entries anyway; the file storage counted its files above
            if ( $countEntries && $out['storage'] !== 'file' )
            {
                $it = new APCUIterator( '/^ezqc:/', APC_ITER_MEM_SIZE );
                foreach ( $it as $item )
                {
                    $out['entries']++;
                    $out['memory'] += (int)$item['mem_size'];
                }
            }
            $c = array();
            foreach ( array( 'requests', 'hits', 'misses', 'stores', 'uncacheable', 'writes', 'reserve', 'since' ) as $name )
                $c[$name] = (int)@apcu_fetch( 'ezqcstat:' . $name );
            $looked = $c['hits'] + $c['misses'];
            $c['hit_rate'] = $looked > 0 ? round( 100 * $c['hits'] / $looked, 1 ) : null;
            $out['counters'] = $c;
        }
        return $out;
    }

    /** Zeroes this server's counters (Setup > System information). */
    public static function resetStats()
    {
        if ( function_exists( 'apcu_enabled' ) && apcu_enabled() && class_exists( 'APCUIterator' ) )
            @apcu_delete( new APCUIterator( '/^ezqcstat:/' ) );
    }

    // ── Reading the tables from SQL ──────────────────────────────────────

    /**
     * The tables a SELECT reads (lower case), or null when it must not be
     * cached: not a plain SELECT, volatile, no table found, or an item of a
     * FROM list that is not a table name (a derived table, TABLE(...)): its
     * tables could not all be told, and a result kept for too few tables
     * would outlive a write to the others.
     *
     * @param string $sql
     * @param bool|null $backslash see withoutStrings()
     * @return array|null
     */
    public static function readTables( $sql, $backslash = null )
    {
        $sql = (string)$sql;
        if ( strncasecmp( ltrim( $sql ), 'select', 6 ) !== 0 )
            return null;
        if ( preg_match( self::VOLATILE, $sql ) || preg_match( self::ORACLE_VOLATILE, $sql ) )
            return null;
        $text = self::withoutStrings( $sql, $backslash );
        if ( $text === null )
            return null;
        // A parenthesised join "JOIN ( b JOIN c ... )" or a derived table after JOIN: its tables are not all read
        // below. A comma list after a join ("JOIN b ON a.i = b.i, c", "JOIN b USING ( i ), c", "JOIN b x, c") is
        // never read either. Checked with every parenthesised group taken out (IN lists, functions, subqueries).
        if ( preg_match( '/\bJOIN\s*\(/i', $text ) )
            return null;
        $flat = $text;
        for ( $depth = 0; $depth < 32 && strpos( $flat, '(' ) !== false; $depth++ )
        {
            $next = preg_replace( '/\([^()]*+\)/', '', $flat );
            if ( $next === null || $next === $flat )
                return null;
            $flat = $next;
        }
        if ( strpos( $flat, '(' ) !== false
             || preg_match( '/\b(?:ON|JOIN)\b(?:(?!\b(?:WHERE|GROUP|ORDER|LIMIT|HAVING|UNION|MINUS|INTERSECT|EXCEPT|JOIN|STRAIGHT_JOIN|INNER|LEFT|RIGHT|CROSS|FULL|NATURAL|OUTER)\b)[^,])*+,/is', $flat ) )
            return null;
        $tables = array();
        // FROM a, b alias, c ... up to the next clause; subqueries have their own FROM, and so has each
        // SELECT of a set operation (UNION, Oracle's MINUS, INTERSECT, EXCEPT).
        $found = preg_match_all( '/\bFROM\s+(.+?)(?=\bWHERE\b|\bGROUP\s+BY\b|\bORDER\s+BY\b|\bLIMIT\b|\bHAVING\b|\bUNION\b|\bMINUS\b|\bINTERSECT\b|\bEXCEPT\b|\b(?:INNER|LEFT|RIGHT|CROSS|FULL|STRAIGHT_JOIN|NATURAL|OUTER)\b|\bJOIN\b|\bON\b|\)|$)/is', $text, $m );
        if ( $found === false )
            return null;
        foreach ( $m[1] as $list )
        {
            foreach ( explode( ',', $list ) as $item )
            {
                if ( trim( $item ) === '' )
                    continue;
                // A derived table "FROM ( SELECT ... ) x, b" ends the match at its first ")": the list after it is
                // never read, nor is the subquery's own FROM. So does an index hint ("a FORCE INDEX (i), b"),
                // PARTITION (p), TABLE( ... ) or LATERAL ( ... ). Not readable, so not cached.
                if ( strpos( $item, '(' ) !== false || preg_match( '/^\s*(?:ONLY|LATERAL|TABLE)\b/i', $item ) )
                    return null;
                $name = self::readName( $item );
                if ( $name === null )
                    return null;
                $tables[$name] = true;
            }
        }
        if ( preg_match_all( '/\b(?:STRAIGHT_)?JOIN\s+(\S+)/i', $text, $m ) === false )
            return null;
        foreach ( $m[1] as $item )
        {
            if ( preg_match( '/^(?:ONLY|LATERAL|TABLE)$/i', $item ) )
                return null;
            $name = self::readName( $item );
            if ( $name === null )
                return null;
            $tables[$name] = true;
        }
        return $tables ? array_keys( $tables ) : null;
    }

    /**
     * The tables a write statement changes (lower case), or null when not readable.
     *
     * @param string $sql
     * @param bool|null $backslash see withoutStrings()
     * @return array|null
     */
    public static function writtenTables( $sql, $backslash = null )
    {
        $text = self::withoutStrings( (string)$sql, $backslash );
        if ( $text === null )
            return null;
        // PostgreSQL's TRUNCATE ... CASCADE empties every table that refers to the named ones, and DROP ... CASCADE
        // drops the views on them: which, the text does not say.
        if ( preg_match( '/^\s*(?:TRUNCATE|DROP)\b.*\bCASCADE\b/is', $text ) )
            return null;
        $patterns = array(
            '/^\s*(?:INSERT|REPLACE)\s+(?:LOW_PRIORITY\s+|DELAYED\s+|HIGH_PRIORITY\s+|IGNORE\s+|OR\s+\w+\s+)*INTO\s+([`"\w.]+)/i',
            '/^\s*UPDATE\s+(?:LOW_PRIORITY\s+|IGNORE\s+|OR\s+\w+\s+)*(.+?)\s+SET\b/is',
            '/^\s*DELETE\s+(?:LOW_PRIORITY\s+|QUICK\s+|IGNORE\s+)*(?:[`"\w.,\s]*?\s)?FROM\s+(.+?)(?=\bWHERE\b|\bUSING\b|\bORDER\b|\bLIMIT\b|\bRETURNING\b|$)/is',
            // a list (PostgreSQL: TRUNCATE a, b), with PostgreSQL's options at the end
            '/^\s*TRUNCATE\s+(?:TABLE\s+)?(.+?)\s*(?:\b(?:RESTART|CONTINUE)\s+IDENTITY\b\s*)?(?:\bRESTRICT\b\s*)?;?\s*$/is',
            '/^\s*DROP\s+(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+EXISTS\s+)?(.+?)\s*(?:\bRESTRICT\b\s*)?;?\s*$/is',
            '/^\s*(?:ALTER|CREATE)\s+(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+(?:NOT\s+)?EXISTS\s+)?(?:ONLY\s+)?([`"\w.]+)/i',
            '/^\s*(?:CREATE|DROP)\s+(?:UNIQUE\s+)?INDEX\s+[`"\w.]+\s+ON\s+(?:ONLY\s+)?([`"\w.]+)/i',
        );
        foreach ( $patterns as $p )
        {
            if ( !preg_match( $p, $text, $m ) )
                continue;
            $tables = array();
            // A multi-table UPDATE or DELETE names several, and may JOIN more; PostgreSQL's ONLY (no inheriting
            // tables) names the table after it. A name that cannot be read makes the whole write unreadable: kept
            // out, its table would never be stale.
            foreach ( preg_split( '/,|\bJOIN\b/i', $m[1] ) as $item )
            {
                $name = self::tableName( preg_replace( '/^\s*ONLY\s+/i', '', $item ) );
                if ( $name === null )
                    return null;
                $tables[$name] = true;
            }
            if ( preg_match_all( '/\bJOIN\s+(?:ONLY\s+)?([`"\w.]+)/i', $text, $j ) )
            {
                foreach ( $j[1] as $item )
                {
                    $name = self::tableName( $item );
                    if ( $name !== null )
                        $tables[$name] = true;
                }
            }
            // ALTER TABLE a RENAME TO b: both names
            if ( preg_match( '/^\s*ALTER\s+TABLE\b.*?\bRENAME\s+TO\s+([`"\w.]+)/is', $text, $r ) && ( $name = self::tableName( $r[1] ) ) !== null )
                $tables[$name] = true;
            return $tables ? array_keys( $tables ) : null;
        }
        // RENAME TABLE a TO b, and anything else: not readable.
        if ( preg_match_all( '/\bRENAME\s+TABLE\s+([`"\w.]+)\s+TO\s+([`"\w.]+)/i', $text, $m ) )
            return array_values( array_unique( array_map( array( __CLASS__, 'tableName' ), array_merge( $m[1], $m[2] ) ) ) );
        return null;
    }

    /** The table of "name", "`name`", "db.name", "name alias" or "name AS alias"; null for a subquery. */
    protected static function tableName( $item )
    {
        $item = trim( $item );
        if ( $item === '' || $item[0] === '(' )
            return null;
        $first = preg_split( '/\s+/', $item )[0];
        // a quoted name with a space in it ("My Table") is split here: its quotes do not pair
        if ( substr_count( $first, '`' ) % 2 || substr_count( $first, '"' ) % 2 )
            return null;
        $first = str_replace( array( '`', '"' ), '', $first );
        if ( strpos( $first, '.' ) !== false )
            $first = substr( $first, strrpos( $first, '.' ) + 1 );
        return preg_match( '/^\w+$/', $first ) ? strtolower( $first ) : null;
    }

    /**
     * Whether a backslash escapes the next character in the string literals of $db's statements: true for
     * MySQL and MariaDB, false for Oracle, PostgreSQL (standard_conforming_strings on, the default) and SQLite,
     * null when the driver does not say (withoutStrings() then reads the statement both ways). A PostgreSQL
     * connection with standard_conforming_strings off (the server's setting, or a SET in the session) escapes:
     * the driver's standardConformingStrings() says so.
     *
     * @param object $db
     * @return bool|null
     */
    public static function backslashEscapes( $db )
    {
        if ( !is_object( $db ) || !method_exists( $db, 'databaseName' ) )
            return null;
        switch ( $db->databaseName() )
        {
            case 'mysql':
            // MonetDB and ClickHouse read C escapes in string literals as MySQL does
            case 'monetdb':
            case 'clickhouse':
                return true;
            case 'postgresql':
                return method_exists( $db, 'standardConformingStrings' ) && $db->standardConformingStrings() === false;
            case 'oracle':
            case 'sqlite':
            case 'SQLServer':
            case 'firebird':
            case 'db2':
            case 'informix':
            case 'duckdb':
            case 'hana':
            case 'ase':
                return false;
        }
        return null;
    }

    /**
     * The SQL with string literals blanked, so a word in a value is not read as SQL. Null when the
     * text cannot be read safely: the pattern failed, a quote is left unpaired (a literal that does
     * not end), a quoted name holds a quote, a comment is left outside the literals, a literal ends
     * elsewhere than a plain one (Oracle's q'', PostgreSQL's E'' and dollar quoting), or (with
     * $backslash null) a backslash makes the literals end in different places depending on whether
     * it escapes the next character, as in MySQL, or not, as in Oracle, PostgreSQL and SQLite
     * ('C:\' is a whole literal there).
     *
     * @param string $sql
     * @param bool|null $backslash whether a backslash escapes (backslashEscapes()); null: unknown
     * @return string|null
     */
    protected static function withoutStrings( $sql, $backslash = null )
    {
        $text = self::blankLiterals( $sql, $backslash !== false );
        if ( $text === null )
            return null;
        if ( $backslash === null && ( strpos( $sql, '\\' ) !== false || strpos( $sql, '"' ) !== false )
             && self::blankLiterals( $sql, false ) !== $text )
            return null;
        // A quote left over opens a literal that never ends: what follows it cannot be told from SQL. (A name in
        // brackets with an apostrophe, SQLite's [it's], leaves one too.)
        if ( strpos( str_replace( "''", '', $text ), "'" ) !== false )
            return null;
        // Oracle's alternative quoting q'[...]' and PostgreSQL's escape strings E'...' end elsewhere than a plain
        // literal: not read. Their first quote always opens a pair, so the prefix stays before a blanked ''.
        if ( preg_match( "/(?<![\\w'])(?:[nN]?[qQ]|[eE])''/", $text ) )
            return null;
        // PostgreSQL's dollar quoting ($$...$$, $tag$...$tag$) holds apostrophes that would pair with a literal's
        // quote. Not $1 (a parameter), nor a dollar inside a name (Oracle's V$SESSION).
        if ( preg_match( '/(?<![\w$])\$(?:[A-Za-z_]\w*+)?\$/', $text ) )
            return null;
        // A comment can hide a table, and an apostrophe in it would pair with the next literal's
        // quote. Its marker stays outside the literals, before any apostrophe it holds; MySQL also
        // takes # as a comment (PostgreSQL: an operator).
        if ( strpos( $text, '--' ) !== false || strpos( $text, '/*' ) !== false
             || ( $backslash !== false && strpos( $text, '#' ) !== false ) )
            return null;
        return $text;
    }

    /**
     * $sql with every string literal replaced by '', read from left to right, so a quote inside a
     * quoted name ("it's", `it's`) does not open a literal. Where a backslash escapes ($escapes:
     * MySQL), double quotes delimit strings as well; elsewhere they quote a name, which is kept.
     * Null when the pattern failed or a quoted name holds a quote: a reading that does not know the
     * name would pair that quote with a literal's.
     *
     * Unrolled: one step per escape or doubled quote rather than one per character, so a long
     * literal (an attribute's XML) stays within PCRE's limits.
     *
     * @param string $sql
     * @param bool $escapes
     * @return string|null
     */
    protected static function blankLiterals( $sql, $escapes )
    {
        $pattern = $escapes
            ? "/'[^'\\\\]*+(?:(?:\\\\.|'')[^'\\\\]*+)*+'|\"[^\"\\\\]*+(?:(?:\\\\.|\"\")[^\"\\\\]*+)*+\"|`[^`]*+(?:``[^`]*+)*+`/s"
            : "/'[^']*+(?:''[^']*+)*+'|\"[^\"]*+(?:\"\"[^\"]*+)*+\"|`[^`]*+(?:``[^`]*+)*+`/s";
        $quoteInName = false;
        $text = preg_replace_callback( $pattern, function ( $m ) use ( $escapes, &$quoteInName ) {
            $q = $m[0][0];
            if ( $q === "'" || ( $q === '"' && $escapes ) )
                return "''";
            if ( strpbrk( $m[0], $q === '"' ? "'" : "'\"" ) !== false )
                $quoteInName = true;
            return $m[0];
        }, (string)$sql );
        return $text === null || $quoteInName ? null : $text;
    }
}
