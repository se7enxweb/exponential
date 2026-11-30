<?php
/**
 * File containing the expViewCountState class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Where the view counter stopped reading an access log, for each siteaccess that counts from it: one JSON file per
 * log in the state directory (logfile.ini [ViewCountSettings] StateDir, by default <VarDir>/viewcount), with a lock
 * file next to it so two runs never read the same log at once.
 *
 *   {"format": "exp-viewcount-state/1", "log": "/var/log/httpd/access_log",
 *    "sites": {"site": {"inode": 1234, "device": 64768, "offset": 81920, "head": "<sha1 of the first line>",
 *                       "lines": 512, "updated": "2026-11-03T10:00:00+00:00"}}}
 *
 * Each siteaccess has an offset of its own, so siteaccesses that share a log, whether counted by one run or by one
 * run each (-s), never move each other's place, and a siteaccess added later starts at the beginning of the log
 * instead of where the others are. The file is written to a temporary file and renamed: a run that stops halfway
 * leaves the previous state, never half of one.
 */
class expViewCountState
{
    const FORMAT = 'exp-viewcount-state/1';

    /** @var string */
    private $directory;

    /** @var string */
    private $logFile;

    /** @var array|null site name => entry */
    private $sites = null;

    /** @var resource|null */
    private $lockHandle = null;

    /**
     * The widest mode of the view count folders (StateDir, MirrorDir and the copies' folders below it): they hold
     * the read positions and copies of access logs, which name every visitor's address, so they are never open to
     * other users of the server, whatever [FileSettings] StorageDirPermissions allows (0777 by default).
     */
    const DIR_MODE_MAX = 0770;

    /**
     * The mode of a view count folder: the installation's directory mode ([FileSettings] StorageDirPermissions,
     * within EZP_DIR_MODE_MAX), narrowed to DIR_MODE_MAX.
     *
     * @return int
     */
    public static function directoryMode()
    {
        return eZDir::directoryPermission() & self::DIR_MODE_MAX;
    }

    /**
     * Makes a view count folder and its missing parents with directoryMode().
     *
     * @param string $dir
     * @return bool true: the folder exists
     */
    public static function makeDirectory( $dir )
    {
        return is_dir( $dir ) || eZDir::mkdir( $dir, self::directoryMode(), true ) || is_dir( $dir );
    }

    /**
     * @param string $directory the state directory (made when the state is saved)
     * @param string $logFile the access log the state is for
     */
    public function __construct( $directory, $logFile )
    {
        $this->directory = rtrim( (string)$directory, '/' );
        $this->logFile = (string)$logFile;
    }

    /**
     * The state file of the log: the log's file name, made safe, and a hash of its full path, so two logs with the
     * same name in different directories (two virtual hosts' access_log) never share one. A log below the state
     * directory (the copies of exp:viewcount:collect, MirrorDir/<node>/...) is hashed by its path there, so the state
     * is the same file on every node, wherever the installation is.
     *
     * @return string
     */
    public function file()
    {
        $name = preg_replace( '~[^A-Za-z0-9._-]+~', '-', basename( str_replace( '\\', '/', $this->logFile ) ) );
        $key = $this->logFile;
        $below = self::below( $key, $this->directory );
        if ( $below !== null )
            $key = 'state:' . $below;
        return $this->directory . '/' . trim( $name, '-.' ) . '-' . substr( sha1( $key ), 0, 12 ) . '.json';
    }

    /**
     * The path of $file below $directory with / between its parts, null when it is not below it. The log of a job is
     * its real path (expViewCountConfiguration::logKey()), so the directory is compared as written and as its real
     * path: a state directory reached through a symbolic link, or on Windows, where the real path has \ and the
     * settings /, still gives the same state file on every node.
     *
     * @param string $file
     * @param string $directory
     * @return string|null
     */
    private static function below( $file, $directory )
    {
        $file = str_replace( '\\', '/', (string)$file );
        $candidates = array( str_replace( '\\', '/', (string)$directory ) );
        $real = $directory !== '' ? @realpath( $directory ) : false;
        if ( $real !== false )
            $candidates[] = str_replace( '\\', '/', $real );
        foreach ( $candidates as $candidate )
        {
            $candidate = rtrim( $candidate, '/' );
            if ( $candidate !== '' && strpos( $file, $candidate . '/' ) === 0 )
                return substr( $file, strlen( $candidate ) + 1 );
        }
        return null;
    }

    /**
     * Takes the lock of the log, waiting up to $timeout seconds for a run that holds it.
     *
     * @param int $timeout seconds
     * @return bool false: another run still holds it, or the lock file cannot be made
     */
    public function lock( $timeout = 60 )
    {
        if ( $this->lockHandle !== null )
            return true;
        if ( !self::makeDirectory( $this->directory ) )
            return false;
        $handle = @fopen( $this->file() . '.lock', 'c' );
        if ( !$handle )
            return false;
        $until = microtime( true ) + max( 0, (int)$timeout );
        while ( !flock( $handle, LOCK_EX | LOCK_NB ) )
        {
            if ( microtime( true ) >= $until )
            {
                fclose( $handle );
                return false;
            }
            usleep( 250000 );
        }
        $this->lockHandle = $handle;
        return true;
    }

    /** Lets the lock go. */
    public function unlock()
    {
        if ( $this->lockHandle !== null )
        {
            flock( $this->lockHandle, LOCK_UN );
            fclose( $this->lockHandle );
            $this->lockHandle = null;
        }
    }

    /**
     * The entry of a site: inode, device, offset, head, lines, updated; null when it has none.
     *
     * @param string $site
     * @return array|null
     */
    public function entry( $site )
    {
        $sites = $this->sites();
        return isset( $sites[$site] ) ? $sites[$site] : null;
    }

    /**
     * @param string $site
     * @param array $entry
     */
    public function set( $site, array $entry )
    {
        $this->sites();
        $this->sites[(string)$site] = $entry;
    }

    /** @param string $site */
    public function remove( $site )
    {
        $this->sites();
        unset( $this->sites[(string)$site] );
    }

    /** @return array site name => entry */
    public function sites()
    {
        if ( $this->sites === null )
        {
            $this->sites = array();
            $file = $this->file();
            if ( is_file( $file ) )
            {
                $data = json_decode( (string)@file_get_contents( $file ), true );
                if ( is_array( $data ) && isset( $data['sites'] ) && is_array( $data['sites'] ) )
                    $this->sites = $data['sites'];
            }
        }
        return $this->sites;
    }

    /**
     * Writes the state: to a temporary file next to it, then renamed over it.
     *
     * @return bool
     */
    public function save()
    {
        if ( !self::makeDirectory( $this->directory ) )
            return false;
        $file = $this->file();
        $data = array( 'format' => self::FORMAT, 'log' => $this->logFile, 'sites' => (object)$this->sites() );
        $tmp = $file . '.' . getmypid() . '.tmp';
        $json = json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
        if ( @file_put_contents( $tmp, $json, LOCK_EX ) !== strlen( $json ) )
        {
            @unlink( $tmp );
            return false;
        }
        if ( !@rename( $tmp, $file ) )
        {
            @unlink( $tmp );
            return false;
        }
        return true;
    }
}
