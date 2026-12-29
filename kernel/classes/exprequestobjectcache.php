<?php
/**
 * File containing the expRequestObjectCache class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A small memory of the rows the kernel reads again and again while one page is rendered: a node by id
 * (eZContentObjectTreeNode::fetch()), the main node of an object (findMainNode()), the state links of an object
 * (stateIDArray(), stateIdentifierArray()), a URL by id (eZURL::fetch(), eZURL::url(), the link prefetch of the
 * XML text output) and a user by object id (eZUser::fetch()). A front page with 30 story lines asked for the same
 * parent node, the same owner and the same URLs hundreds of times; each answer now costs one query per request.
 *
 * What is kept are database rows, never objects: every caller still gets a new object built from the row, so code
 * that changes an object it fetched never changes what another caller is given. The one exception is the parent of
 * a node (eZContentObjectTreeNode::fetchParent(), $node.parent in a template): it is fetched once per node object and
 * given again to that node, kept beside it in a WeakMap (objectMemo()) and forgotten with everything else.
 *
 * Validity:
 *  - every write to a table the rows come from (ezcontentobject*, ezcontentclass*, ezcobj_state*, ezurl,
 *    ezurl_object_link, ezuser, ezcontent_language, ezsection, eznode_assignment) forgets everything: the SQL
 *    drivers report each write through eZDBQueryCache::noteWrite(), whatever the query cache's own mode is;
 *  - a rollback forgets everything (rows read inside the transaction may be gone);
 *  - the write paths of the kernel forget it as well (eZContentObject::clearCache(), clearObjectViewCache(),
 *    move, hide and unhide, state assignment, URL changes, node removal), for code that writes another way;
 *  - a new request starts empty (expKernelServiceScope::DEFAULT_RESET_HOOKS 'objectcache', also in a persistent
 *    Velocity worker); a script that runs for long sees no row older than MaxAge seconds;
 *  - a change of the database connection (eZDB::setInstance()) forgets everything.
 *
 * Only the drivers that report their writes keep rows: MySQL/MariaDB, PostgreSQL and SQLite and the drivers built
 * on them. With any other database the cache stays off.
 *
 * Writes of other processes are seen at the next request, as with the other in-memory caches of the kernel
 * (eZContentObject's object cache): a page is rendered from one view of the content.
 *
 * Settings, site.ini [ContentSettings]: RequestObjectCache (enabled|disabled), RequestObjectCacheSize (entries,
 * the oldest goes first), RequestObjectCacheMaxAge (seconds). See doc/eng-us/bc/6.0/request-object-cache.md.
 *
 * @since 6.0.15
 * @package kernel
 */
class expRequestObjectCache
{
    /** At most this many entries unless site.ini [ContentSettings] RequestObjectCacheSize says otherwise. */
    const DEFAULT_MAX_ENTRIES = 2000;

    /** An entry older than this many seconds is read again (long scripts), unless RequestObjectCacheMaxAge says otherwise. */
    const DEFAULT_MAX_AGE = 30;

    /** The tables whose writes make the kept rows stale. */
    const WRITE_TABLES = '/\b(?:ezcontentobject\w*|ezcontentclass\w*|ezcobj_state\w*|ezurl|ezurl_object_link|ezuser|ezcontent_language|exp_language|exp_(?:content|class|state)_translation|ezsection|eznode_assignment)\b/i';

    /** Statement verbs that never change rows. */
    const READ_VERBS = '/^\s*\(?\s*(?:SELECT|SHOW|DESCRIBE|DESC|EXPLAIN|SET|BEGIN|START|COMMIT|ROLLBACK|SAVEPOINT|RELEASE|PRAGMA|USE|ANALYZE|CHECK|CHECKSUM|FLUSH|OPTIMIZE|VACUUM)\b/i';

    /** @var array|null settings: enabled, maxEntries, maxAge; null until read */
    protected static $settings = null;

    /** @var bool|null forced on or off (tests); null follows the settings */
    protected static $forced = null;

    /** @var array "bucket\0key" => array( time, value ), oldest first */
    protected static $entries = array();

    /** @var WeakReference|null the database connection the entries were read from */
    protected static $dbRef = null;

    /** @var bool|null whether that connection reports its writes */
    protected static $dbReports = null;

    /**
     * @var WeakMap|SplObjectStorage|null what was read for an object, kept beside it rather than in it (nothing changes when the
     * object is serialized or cloned, and the entry goes when the object goes): object => name => array( check, value )
     */
    protected static $objectMemo = null;

    /** @var array counters of this request */
    public static $stats = array( 'hits' => 0, 'misses' => 0, 'clears' => 0, 'evictions' => 0 );

    /**
     * Whether rows are kept: the setting, and a database connection that reports its writes.
     *
     * @return bool
     */
    public static function enabled()
    {
        if ( self::$forced !== null )
            return self::$forced;
        if ( !self::settings()['enabled'] )
            return false;
        return self::checkConnection();
    }

    /**
     * Whether rows of a persistent object class are kept: enabled(), and the class is read from the site's database
     * connection, not one of its own (expDataConnections).
     *
     * @param array $definition the class's definition()
     * @return bool
     */
    public static function enabledFor( array $definition )
    {
        if ( self::$forced !== null )
            return self::$forced;
        return self::enabled() && eZPersistentObject::dbFor( $definition ) === eZDB::instance();
    }

    /**
     * Returns the value kept under $bucket/$key and sets $found, or null with $found false.
     *
     * @param string $bucket
     * @param string|int $key
     * @param bool $found
     * @return mixed
     */
    public static function get( $bucket, $key, &$found = null )
    {
        $found = false;
        if ( !self::enabled() )
            return null;
        $k = $bucket . "\0" . $key;
        if ( !isset( self::$entries[$k] ) )
        {
            self::$stats['misses']++;
            return null;
        }
        $entry = self::$entries[$k];
        if ( microtime( true ) - $entry[0] > self::settings()['maxAge'] )
        {
            unset( self::$entries[$k] );
            self::$stats['misses']++;
            return null;
        }
        // the most recently used goes to the end, so the oldest unused one is the first to go
        unset( self::$entries[$k] );
        self::$entries[$k] = $entry;
        self::$stats['hits']++;
        $found = true;
        return $entry[1];
    }

    /**
     * Keeps $value under $bucket/$key. Nothing is kept when the cache is off or the value is false (a failed query).
     *
     * @param string $bucket
     * @param string|int $key
     * @param mixed $value
     */
    public static function set( $bucket, $key, $value )
    {
        if ( $value === false || !self::enabled() )
            return;
        $k = $bucket . "\0" . $key;
        unset( self::$entries[$k] );
        self::$entries[$k] = array( microtime( true ), $value );
        $max = self::settings()['maxEntries'];
        while ( count( self::$entries ) > $max )
        {
            reset( self::$entries );
            unset( self::$entries[key( self::$entries )] );
            self::$stats['evictions']++;
        }
    }

    /**
     * The value under $bucket/$key, read with $loader when it is not kept; a result of false is not kept.
     *
     * @param string $bucket
     * @param string|int $key
     * @param callable $loader
     * @return mixed
     */
    public static function remember( $bucket, $key, $loader )
    {
        $value = self::get( $bucket, $key, $found );
        if ( $found )
            return $value;
        $value = call_user_func( $loader );
        self::set( $bucket, $key, $value );
        return $value;
    }

    /**
     * Forgets everything. Called by every write path; cheap when nothing is kept.
     */
    public static function clear()
    {
        if ( self::$entries || self::$objectMemo !== null )
            self::$stats['clears']++;
        self::$entries = array();
        self::$objectMemo = null;
    }

    /**
     * A statement the database ran (from eZDBQueryCache::noteWrite(), called by the SQL drivers for every
     * statement that succeeded): a write to one of WRITE_TABLES forgets everything.
     *
     * @param string $sql
     */
    public static function noteWrite( $sql )
    {
        if ( ( !self::$entries && self::$objectMemo === null ) || stripos( (string)$sql, 'ez' ) === false )
            return;
        if ( preg_match( self::READ_VERBS, $sql ) )
            return;
        if ( preg_match( self::WRITE_TABLES, $sql ) )
            self::clear();
    }

    /**
     * A transaction was rolled back: rows read inside it may be gone.
     */
    public static function afterRollback()
    {
        self::clear();
    }

    /**
     * What was read for $object under $name, as long as nothing was written since and it was read for the same
     * $check (the parent node id a parent was fetched for); null with $found false otherwise.
     *
     * @param object $object
     * @param string $name
     * @param mixed $check
     * @param bool $found
     * @return mixed
     */
    public static function objectMemo( $object, $name, $check, &$found = null )
    {
        $found = false;
        if ( self::$objectMemo === null || !self::enabled() || !isset( self::$objectMemo[$object][$name] ) )
            return null;
        $entry = self::$objectMemo[$object][$name];
        if ( $entry[0] !== $check || microtime( true ) - $entry[2] > self::settings()['maxAge'] )
            return null;
        self::$stats['hits']++;
        $found = true;
        return $entry[1];
    }

    /**
     * Keeps $value for $object under $name, read for $check (see objectMemo()).
     *
     * @param object $object
     * @param string $name
     * @param mixed $check
     * @param mixed $value
     */
    public static function setObjectMemo( $object, $name, $check, $value )
    {
        if ( !self::enabled() )
            return;
        if ( self::$objectMemo === null )
            // WeakMap from PHP 8.0 on; on PHP 7.4 SplObjectStorage (the same array access, but it keeps the object
            // alive until the cache is cleared, at the latest at the end of the request)
            self::$objectMemo = class_exists( 'WeakMap' ) ? new WeakMap() : new SplObjectStorage();
        $names = isset( self::$objectMemo[$object] ) ? self::$objectMemo[$object] : array();
        $names[$name] = array( $check, $value, microtime( true ) );
        self::$objectMemo[$object] = $names;
    }

    /**
     * A new request: nothing of the request before is kept, the settings are read again.
     * expKernelServiceScope::DEFAULT_RESET_HOOKS 'objectcache'.
     */
    public static function resetRequest()
    {
        self::clear();
        self::$settings = null;
        self::$dbRef = null;
        self::$dbReports = null;
        self::$stats = array( 'hits' => 0, 'misses' => 0, 'clears' => 0, 'evictions' => 0 );
    }

    /**
     * The number of entries kept.
     *
     * @return int
     */
    public static function count()
    {
        return count( self::$entries );
    }

    /**
     * site.ini [ContentSettings] RequestObjectCache, RequestObjectCacheSize, RequestObjectCacheMaxAge.
     *
     * @return array enabled, maxEntries, maxAge
     */
    public static function settings()
    {
        if ( self::$settings !== null )
            return self::$settings;
        $s = array( 'enabled' => true, 'maxEntries' => self::DEFAULT_MAX_ENTRIES, 'maxAge' => self::DEFAULT_MAX_AGE );
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance();
            if ( $ini->hasVariable( 'ContentSettings', 'RequestObjectCache' ) )
                $s['enabled'] = $ini->variable( 'ContentSettings', 'RequestObjectCache' ) !== 'disabled';
            if ( $ini->hasVariable( 'ContentSettings', 'RequestObjectCacheSize' ) && is_numeric( $ini->variable( 'ContentSettings', 'RequestObjectCacheSize' ) ) )
                $s['maxEntries'] = max( 1, (int)$ini->variable( 'ContentSettings', 'RequestObjectCacheSize' ) );
            if ( $ini->hasVariable( 'ContentSettings', 'RequestObjectCacheMaxAge' ) && is_numeric( $ini->variable( 'ContentSettings', 'RequestObjectCacheMaxAge' ) ) )
                $s['maxAge'] = max( 0, (int)$ini->variable( 'ContentSettings', 'RequestObjectCacheMaxAge' ) );
        }
        return self::$settings = $s;
    }

    /**
     * For tests: set the settings (null reads them again) and force the cache on or off whatever the database
     * (null follows the settings and the connection again). Both forget everything.
     *
     * @param array|null $settings
     * @param bool|null $forced
     */
    public static function configure( $settings = null, $forced = null )
    {
        self::$settings = $settings === null ? null : $settings + array( 'enabled' => true, 'maxEntries' => self::DEFAULT_MAX_ENTRIES, 'maxAge' => self::DEFAULT_MAX_AGE );
        self::$forced = $forced;
        self::$dbRef = null;
        self::$dbReports = null;
        self::clear();
    }

    /**
     * Whether the current connection reports its writes; a connection other than the one the entries were read
     * from forgets them.
     *
     * @return bool
     */
    protected static function checkConnection()
    {
        if ( !class_exists( 'eZDB' ) || !eZDB::hasInstance() )
            return false;
        $db = eZDB::instance();
        if ( self::$dbRef === null || self::$dbRef->get() !== $db )
        {
            self::clear();
            self::$dbRef = WeakReference::create( $db );
            self::$dbReports = self::reportsWrites( $db );
        }
        return self::$dbReports;
    }

    /**
     * The drivers whose query() reports every write to eZDBQueryCache::noteWrite(), and the ones built on them.
     *
     * @param object $db
     * @return bool
     */
    public static function reportsWrites( $db )
    {
        foreach ( array( 'eZMySQLiDB', 'eZPostgreSQLDB', 'eZSQLite3DB' ) as $class )
        {
            if ( $db instanceof $class )
                return true;
        }
        return false;
    }
}
