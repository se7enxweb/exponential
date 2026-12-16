<?php
/**
 * File containing the expCronLockDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The cronjob part lock in the database, shared by every server and function instance: one row per part in
 * exp_cron_lock (part, holder, expires, cursor). acquire() inserts the row, or takes it over with a conditional update
 * when its lifetime ran out; both are single statements, so two instances never both win. The table is made on first
 * use. Redmine #16915.
 *
 * @since 6.0.15
 * @package kernel
 */
class expCronLockDB implements expCronLock
{
    const TABLE = 'exp_cron_lock';

    /** @var eZDBInterface */
    private $db;

    /** @var string|null */
    private $part = null;

    /** @var string */
    private $holder;

    /** @var int */
    private $ttl = 0;

    /** @var bool */
    private static $tableChecked = false;

    public function __construct( $db = null )
    {
        $this->db = $db;
        $this->holder = substr( php_uname( 'n' ), 0, 60 ) . ':' . getmypid() . ':' . bin2hex( random_bytes( 4 ) );
    }

    /** @return eZDBInterface|object the database, connected on first use */
    private function db()
    {
        if ( $this->db === null )
            $this->db = eZDB::instance();
        return $this->db;
    }

    /** @return string this lock's holder id */
    public function holder()
    {
        return $this->holder;
    }

    /** Makes the table when it is missing (CREATE TABLE in the dialect of the database) */
    public function ensureTable()
    {
        if ( self::$tableChecked )
            return;
        $exists = false;
        try
        {
            $tables = $this->db()->eZTableList();
            $exists = is_array( $tables ) && array_key_exists( self::TABLE, $tables );
        }
        catch ( Exception $e )
        {
        }
        if ( !$exists )
        {
            $type = $this->db()->databaseName();
            $text = $type === 'oracle' ? 'VARCHAR2(255)' : 'VARCHAR(255)';
            $cursor = $type === 'oracle' ? 'VARCHAR2(4000)' : ( $type === 'mysql' ? 'TEXT' : 'TEXT' );
            $int = $type === 'oracle' ? 'NUMBER(19)' : 'BIGINT';
            $this->db()->query( 'CREATE TABLE ' . self::TABLE . " ( part $text NOT NULL PRIMARY KEY, holder $text NOT NULL, expires $int NOT NULL, cursor_value $cursor )" );
        }
        self::$tableChecked = true;
    }

    /** Forgets that the table was checked (tests) */
    public static function resetTableCheck()
    {
        self::$tableChecked = false;
    }

    public function acquire( $part, $ttl )
    {
        $this->ensureTable();
        $this->part = (string)$part;
        $this->ttl = max( 1, (int)$ttl );
        $now = time();
        $p = $this->db()->escapeString( $this->part );
        $h = $this->db()->escapeString( $this->holder );
        $expires = $now + $this->ttl;
        // take over a lock that ran out (or one without holder), in one statement
        $this->db()->query( 'UPDATE ' . self::TABLE . " SET holder = '$h', expires = $expires WHERE part = '$p' AND expires < $now" );
        if ( $this->isHolder() )
            return true;
        $exists = $this->db()->arrayQuery( 'SELECT holder FROM ' . self::TABLE . " WHERE part = '$p'" );
        if ( $exists )
            return false;
        // a second instance that inserts at the same moment gets a duplicate key error: it lost
        $this->db()->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            $this->db()->query( 'INSERT INTO ' . self::TABLE . " ( part, holder, expires, cursor_value ) VALUES ( '$p', '$h', $expires, NULL )" );
        }
        catch ( Exception $e )
        {
        }
        finally
        {
            $this->db()->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
        }
        return $this->isHolder();
    }

    /** @return bool whether this lock holds the row */
    public function isHolder()
    {
        if ( $this->part === null )
            return false;
        $rows = $this->db()->arrayQuery( 'SELECT holder FROM ' . self::TABLE . " WHERE part = '" . $this->db()->escapeString( $this->part ) . "'" );
        return $rows && $rows[0]['holder'] === $this->holder;
    }

    public function refresh()
    {
        if ( $this->part === null )
            return;
        $this->db()->query( 'UPDATE ' . self::TABLE . ' SET expires = ' . ( time() + $this->ttl ) . " WHERE part = '" . $this->db()->escapeString( $this->part )
                          . "' AND holder = '" . $this->db()->escapeString( $this->holder ) . "'" );
    }

    public function release()
    {
        if ( $this->part === null )
            return;
        // the row stays (it keeps the cursor); it is free again
        $this->db()->query( 'UPDATE ' . self::TABLE . " SET expires = 0 WHERE part = '" . $this->db()->escapeString( $this->part )
                          . "' AND holder = '" . $this->db()->escapeString( $this->holder ) . "'" );
        $this->part = null;
    }

    public function cursor()
    {
        if ( $this->part === null )
            return null;
        $rows = $this->db()->arrayQuery( 'SELECT cursor_value FROM ' . self::TABLE . " WHERE part = '" . $this->db()->escapeString( $this->part ) . "'" );
        return $rows && $rows[0]['cursor_value'] !== null && $rows[0]['cursor_value'] !== '' ? (string)$rows[0]['cursor_value'] : null;
    }

    public function setCursor( $cursor )
    {
        if ( $this->part === null )
            return;
        $value = $cursor === null ? 'NULL' : "'" . $this->db()->escapeString( (string)$cursor ) . "'";
        $this->db()->query( 'UPDATE ' . self::TABLE . " SET cursor_value = $value WHERE part = '" . $this->db()->escapeString( $this->part )
                          . "' AND holder = '" . $this->db()->escapeString( $this->holder ) . "'" );
    }
}
