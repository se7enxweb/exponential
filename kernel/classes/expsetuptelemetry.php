<?php
/**
 * File containing the expSetupTelemetry class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Anonymous install and upgrade reports to exponential.earth, shown on
 * https://exponential.earth/download/statistics (installations per install
 * path and version, requirements checks only, upgrades from and to version).
 *
 * What is sent, and nothing else: a random id made for the run (never the
 * setup log's run id), the install path (channel), the Exponential version
 * (lib/version.php; for an upgrade also the version before), the steps
 * (shown, answered, or passed without a page), the outcome, PHP major.minor,
 * the database type, new or re-installation, and whether the run is our own
 * automation. No address, host name, path, site name, user name, e-mail or
 * password is sent; the receiver stores no address either.
 *
 * Install paths (channels):
 *   wizard     the setup wizard in a browser: each page from here and by a
 *              beacon of the browser (javascript/exp_setup_telemetry.js)
 *   kickstart  the same wizard driven by kickstart.ini (steps it passes
 *              without a page are "auto")
 *   cli        the kickstarter (bin/php/kickstarter.php, exp:install): its
 *              start and its result, two calls from here
 *   installer, basic, xne, cjw  the installers that run the kickstarter or
 *              exp:upgrade set EXP_TELEMETRY_CHANNEL (and EXP_TELEMETRY_RUN, a
 *              run id of their own they also report with): the run is then
 *              reported once, in their channel
 * Upgrades (exp:upgrade --apply that changes the version) are reported as
 * upgrades, never as installations.
 *
 * Our own automation (demo rebuilds, CI, test installs) sets
 * EXP_TELEMETRY_CHANNEL_INTERNAL=1: counted on its own line, never in the
 * public figures. Never decided by address.
 *
 * Every call is short (1.5 s at most, 0.8 s to connect), its errors ignored:
 * an installation never fails or waits long because of a report.
 *
 * Off with site.ini [SetupSettings] Telemetry=disabled, or the environment
 * variable EXP_SETUP_TELEMETRY=0 (also off, no, false, disabled) or
 * DO_NOT_TRACK=1. Only https:// addresses are used ([SetupSettings]
 * TelemetryURL). The admin's Setup > Telemetry page shows all of it and
 * switches it. Doc: doc/eng-us/bc/6.0/setup-wizard-telemetry.md
 */
class expSetupTelemetry
{
    /** The one call-in address of every install path (schema 2 "run" of https://install.exponential.earth/schema/telemetry.schema.json) */
    const DEFAULT_URL = 'https://install.exponential.earth/api/v1/telemetry';
    const DATABASES = array( 'mysqli', 'mysql', 'mariadb', 'postgresql', 'pgsql', 'sqlite', 'sqlite3', 'oracle', 'mongodb', 'mssql', 'duckdb', 'libsql', 'turso' );
    /** Seconds a report may take in all, and to connect */
    const TIMEOUT = 1.5;
    const CONNECT_TIMEOUT = 0.8;
    const MAX_EVENTS = 24;
    const CHANNELS = array( 'wizard', 'kickstart', 'cli', 'installer', 'basic', 'xne', 'cjw' );
    /** The last report sent, for the admin page (var/log/<this>) */
    const LAST_FILE = 'setup-telemetry-last.json';

    /** @var string[] the events of this request, e.g. done.Welcome, view.SystemCheck */
    protected static $events = array();

    /** @var string|null the kickstarter's run whose result is not sent yet (sent as a failure if the process ends) */
    protected static $cliPending = null;

    /**
     * Whether reports are sent.
     *
     * @param eZINI|null $ini
     * @return bool
     */
    public static function enabled( $ini = null )
    {
        try
        {
            if ( self::offByEnvironment() !== '' )
                return false;
            $ini = $ini ?: eZINI::instance();
            if ( $ini->hasVariable( 'SetupSettings', 'Telemetry' ) && $ini->variable( 'SetupSettings', 'Telemetry' ) !== 'enabled' )
                return false;
            return self::url( $ini ) !== '';
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /** The environment variable that turns the reports off ('' when none does). */
    public static function offByEnvironment()
    {
        foreach ( array( 'EXP_SETUP_TELEMETRY' => array( '0', 'off', 'no', 'false', 'disabled' ), 'DO_NOT_TRACK' => array( '1', 'true', 'yes' ) ) as $name => $off )
        {
            $value = getenv( $name );
            if ( $value !== false && in_array( strtolower( trim( (string)$value ) ), $off, true ) )
                return $name;
        }
        return '';
    }

    /**
     * The receiver: [SetupSettings] TelemetryURL, https:// only; '' when not usable.
     *
     * @param eZINI|null $ini
     * @return string
     */
    public static function url( $ini = null )
    {
        $ini = $ini ?: eZINI::instance();
        $url = $ini->hasVariable( 'SetupSettings', 'TelemetryURL' ) ? trim( (string)$ini->variable( 'SetupSettings', 'TelemetryURL' ) ) : self::DEFAULT_URL;
        if ( $url === '' )
            $url = self::DEFAULT_URL;
        return preg_match( '#^https://[A-Za-z0-9.-]+(:\d+)?(/[A-Za-z0-9._~/-]*)?$#', $url ) === 1 ? $url : '';
    }

    /** The one-line notice every install path shows (the wizard's footer, the kickstarter's output). */
    public static function notice()
    {
        return 'This installation reports anonymous usage (a random run id, the install path, the version, the steps, '
             . 'PHP and database type) to install.exponential.earth. Turn it off with [SetupSettings] Telemetry=disabled, '
             . 'EXP_SETUP_TELEMETRY=0 or DO_NOT_TRACK=1.';
    }

    /**
     * The install path: EXP_TELEMETRY_CHANNEL when an installer set it (installer, basic, xne, cjw, or one of the
     * kernel's), else $default.
     *
     * @param string $default
     * @return string
     */
    public static function channel( $default )
    {
        $env = strtolower( trim( (string)getenv( 'EXP_TELEMETRY_CHANNEL' ) ) );
        return in_array( $env, self::CHANNELS, true ) ? $env : $default;
    }

    /** Our own automation: EXP_TELEMETRY_CHANNEL_INTERNAL=1. */
    public static function internal()
    {
        return in_array( strtolower( trim( (string)getenv( 'EXP_TELEMETRY_CHANNEL_INTERNAL' ) ) ), array( '1', 'true', 'yes' ), true );
    }

    /** A run id an installer passed on (EXP_TELEMETRY_RUN, 32 hex), else null. */
    public static function inheritedRunId()
    {
        $id = strtolower( trim( (string)getenv( 'EXP_TELEMETRY_RUN' ) ) );
        return preg_match( '/^[0-9a-f]{32}$/', $id ) === 1 ? $id : null;
    }

    /** A new random run id (32 hex). */
    public static function newRunId()
    {
        try
        {
            return bin2hex( random_bytes( 16 ) );
        }
        catch ( Throwable $e )
        {
            return md5( uniqid( '', true ) . mt_rand() );
        }
    }

    /**
     * Remembers an event of this request.
     *
     * @param string $event start, view (a page shown), done (a page answered), auto (passed without a page) or result
     * @param string $value the step class (Welcome, SystemCheck, ...), success/failure, or '' for start
     */
    public static function add( $event, $value = '' )
    {
        $item = $event === 'start' ? 'start' : $event . '.' . $value;
        if ( preg_match( '/^(view|done|auto)\.[A-Za-z]{1,32}$|^result\.(success|failure)$|^start$/', $item ) === 1
             && !in_array( $item, self::$events, true ) && count( self::$events ) < self::MAX_EVENTS )
            self::$events[] = $item;
    }

    /** @return string[] */
    public static function events()
    {
        return self::$events;
    }

    /** Forgets the events (a persistent worker serves the next request with a clean list). */
    public static function reset()
    {
        self::$events = array();
    }

    /**
     * The version as reported: 6.0.15, or 6.0.16alpha1 for a state other than stable.
     *
     * @return string
     */
    public static function version()
    {
        $class = class_exists( 'ExponentialSDK' ) ? 'ExponentialSDK' : 'eZPublishSDK';
        $version = $class::version( true, false, false );
        $state = (string)$class::state();
        if ( $state !== '' && $state !== 'stable' )
            $version .= $state;
        return $version;
    }

    /**
     * The version lib/version.php names on disk now (after an upgrade moved the code, the loaded class is the old
     * one), in the same form as version(); '' when it cannot be read.
     *
     * @param string $root
     * @return string
     */
    public static function versionOnDisk( $root )
    {
        $text = @file_get_contents( rtrim( $root, '/' ) . '/lib/version.php' );
        if ( !is_string( $text ) )
            return '';
        $get = function ( $name ) use ( $text ) {
            return preg_match( '/const\s+' . $name . '\s*=\s*\'?([0-9A-Za-z]*)\'?\s*;/', $text, $m ) ? $m[1] : '';
        };
        $major = $get( 'VERSION_MAJOR' );
        $minor = $get( 'VERSION_MINOR' );
        $release = $get( 'VERSION_RELEASE' );
        if ( $major === '' || $minor === '' || $release === '' )
            return '';
        $state = $get( 'VERSION_STATE' );
        return $major . '.' . $minor . '.' . $release . ( $state !== '' && $state !== 'stable' ? $state : '' );
    }

    /**
     * New installation or re-installation: a site that was installed before
     * (the wizard confirmed on an installed site), or existing data removed.
     *
     * @param array|null $persistenceList
     * @param bool $installedSite
     * @return string new or reinstall
     */
    public static function kind( $persistenceList, $installedSite = false )
    {
        if ( $installedSite )
            return 'reinstall';
        $found = false;
        $walk = function ( $list, $depth ) use ( &$walk, &$found )
        {
            if ( !is_array( $list ) || $depth > 3 || $found )
                return;
            foreach ( $list as $key => $value )
            {
                if ( $key === 'existing_database' && (int)$value === eZStepInstaller::DB_DATA_REMOVE )
                    $found = true;
                else if ( is_array( $value ) )
                    $walk( $value, $depth + 1 );
            }
        };
        if ( class_exists( 'eZStepInstaller', false ) )
            $walk( $persistenceList, 0 );
        return $found ? 'reinstall' : 'new';
    }

    /**
     * An install report: a "run" of schema 2 (JSON).
     *
     * @param string $runId 32 hex characters
     * @param array|null $persistenceList the setup's choices (only the database type is read)
     * @param string $kind new, reinstall or ''
     * @param string $via server or browser
     * @param string[]|null $events default: this request's events
     * @param string $channel
     * @return array<string,mixed>
     */
    public static function fields( $runId, $persistenceList, $kind, $via, $events = null, $channel = 'wizard' )
    {
        $fields = array(
            'kind' => 'run',
            'schema' => 2,
            'run_id' => (string)$runId,
            'type' => 'install',
            'channel' => (string)$channel,
            'internal' => self::internal(),
            'exponential' => self::version(),
            'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
            'via' => (string)$via,
            'events' => array_values( $events === null ? self::$events : $events ),
        );
        if ( is_array( $persistenceList ) && isset( $persistenceList['database_info']['type'] ) )
        {
            $db = strtolower( preg_replace( '/[^A-Za-z0-9]/', '', (string)$persistenceList['database_info']['type'] ) );
            $fields['db'] = in_array( $db, self::DATABASES, true ) ? $db : 'other';
        }
        if ( $kind === 'new' || $kind === 'reinstall' )
            $fields['reinstall'] = $kind === 'reinstall';
        return $fields;
    }

    /**
     * Sends a report: one POST, at most TIMEOUT seconds, the answer not read beyond its status. Never throws;
     * false when not sent. The last report is kept for the admin page (var/log/setup-telemetry-last.json).
     *
     * @param array<string,string> $fields
     * @param string $url
     * @return bool
     */
    public static function send( array $fields, $url )
    {
        if ( $url === '' || strncmp( $url, 'https://', 8 ) !== 0 || empty( $fields['events'] ) || empty( $fields['run_id'] ) )
            return false;
        $body = (string)json_encode( $fields, JSON_UNESCAPED_SLASHES );
        $agent = 'Exponential-Setup/' . $fields['exponential'];
        $status = 0;
        try
        {
            if ( function_exists( 'curl_init' ) )
            {
                $ch = curl_init( $url );
                $options = array(
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_HTTPHEADER => array( 'Content-Type: application/json' ),
                    CURLOPT_USERAGENT => $agent,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_NOSIGNAL => true,
                    CURLOPT_TIMEOUT_MS => (int)( self::TIMEOUT * 1000 ),
                    CURLOPT_CONNECTTIMEOUT_MS => (int)( self::CONNECT_TIMEOUT * 1000 ),
                    CURLOPT_SSL_VERIFYPEER => true,
                );
                if ( defined( 'CURLOPT_PROTOCOLS' ) && defined( 'CURLPROTO_HTTPS' ) )
                    $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
                curl_setopt_array( $ch, $options );
                curl_exec( $ch );
                $status = (int)curl_getinfo( $ch, CURLINFO_HTTP_CODE );
                if ( PHP_VERSION_ID < 80000 )
                    curl_close( $ch );
            }
            else
            {
                $context = stream_context_create( array(
                    'http' => array( 'method' => 'POST', 'header' => "Content-Type: application/json\r\nUser-Agent: $agent\r\n",
                                     'content' => $body, 'timeout' => self::TIMEOUT, 'follow_location' => 0, 'ignore_errors' => true ),
                    'ssl' => array( 'verify_peer' => true, 'verify_peer_name' => true ),
                ) );
                $handle = @fopen( $url, 'rb', false, $context );
                if ( $handle !== false )
                {
                    $meta = stream_get_meta_data( $handle );
                    if ( isset( $meta['wrapper_data'][0] ) && preg_match( '#^HTTP/\S+\s+(\d{3})#', (string)$meta['wrapper_data'][0], $m ) )
                        $status = (int)$m[1];
                    fclose( $handle );
                }
            }
        }
        catch ( Throwable $e )
        {
            $status = 0;
        }
        self::remember( $fields, $status );
        return $status >= 200 && $status < 300;
    }

    /** Keeps the last report and its answer for the admin page. Never throws. */
    protected static function remember( array $fields, $status )
    {
        try
        {
            if ( !class_exists( 'eZSys' ) )
                return;
            $dir = eZSys::varDirectory() . '/log';
            if ( !is_dir( $dir ) )
                return;
            $file = $dir . '/' . self::LAST_FILE;
            @file_put_contents( $file . '.tmp', json_encode( array( 'time' => time(), 'status' => (int)$status, 'fields' => $fields ), JSON_UNESCAPED_SLASHES ) );
            @rename( $file . '.tmp', $file );
        }
        catch ( Throwable $e )
        {
        }
    }

    /**
     * The last report sent from this installation (time, status, fields), or null.
     *
     * @return array|null
     */
    public static function lastReport()
    {
        $file = eZSys::varDirectory() . '/log/' . self::LAST_FILE;
        $data = is_file( $file ) ? json_decode( (string)@file_get_contents( $file ), true ) : null;
        return is_array( $data ) ? $data : null;
    }

    /**
     * End of a wizard request: sends this request's events from here and returns what the page needs for the
     * browser's beacon (null: nothing to send).
     *
     * @param array|null $persistenceList
     * @param string|null $runId expSetupLog::telemetryId() of the run
     * @param bool $installedSite the run re-installs a site that was installed before
     * @param string $channel wizard or kickstart
     * @return array|null url, fields (the browser's report, JSON)
     */
    public static function finishRequest( $persistenceList, $runId, $installedSite = false, $channel = 'wizard' )
    {
        try
        {
            $events = self::$events;
            self::reset();
            if ( !$events || $runId === null || preg_match( '/^[0-9a-f]{32}$/', (string)$runId ) !== 1 || !self::enabled() )
                return null;
            $kind = self::kind( $persistenceList, $installedSite );
            $url = self::url();
            $channel = self::channel( $channel );
            self::send( self::fields( $runId, $persistenceList, $kind, 'server', $events, $channel ), $url );
            // the browser confirms what it shows: the start, the page's view and the outcome
            $shown = array_values( array_filter( $events, function ( $e ) { return strncmp( $e, 'done.', 5 ) !== 0 && strncmp( $e, 'auto.', 5 ) !== 0; } ) );
            if ( !$shown )
                return null;
            return array( 'url' => $url,
                          'fields' => (string)json_encode( self::fields( $runId, $persistenceList, $kind, 'browser', $shown, $channel ), JSON_UNESCAPED_SLASHES ) );
        }
        catch ( Throwable $e )
        {
            return null;
        }
    }

    /**
     * The kickstarter (channel cli, or the installer's that runs it): its start, one call. Returns the run id to
     * report the result with (null: off). Prints the notice line through $cli when given.
     *
     * @param eZCLI|null $cli
     * @return string|null
     */
    public static function cliStart( $cli = null )
    {
        try
        {
            if ( !self::enabled() )
                return null;
            if ( $cli )
                $cli->output( self::notice() );
            $runId = self::inheritedRunId() ?: self::newRunId();
            self::send( self::fields( $runId, null, '', 'server', array( 'start' ), self::channel( 'cli' ) ), self::url() );
            // a run that dies before its result (a fatal error, an exit) still says that it failed
            self::$cliPending = $runId;
            register_shutdown_function( array( __CLASS__, 'cliShutdown' ) );
            return $runId;
        }
        catch ( Throwable $e )
        {
            return null;
        }
    }

    /**
     * The kickstarter's result, the second call: every step it ran (auto: no page), and success or failure.
     *
     * @param string|null $runId from cliStart()
     * @param string[] $steps the step classes run
     * @param bool $ok
     * @param array|null $persistenceList
     * @param bool $installedSite
     */
    public static function cliResult( $runId, array $steps, $ok, $persistenceList, $installedSite = false )
    {
        try
        {
            if ( $runId === self::$cliPending )
                self::$cliPending = null;
            if ( $runId === null || !self::enabled() )
                return;
            $events = array();
            foreach ( $steps as $step )
                if ( preg_match( '/^[A-Za-z]{1,32}$/', (string)$step ) === 1 && count( $events ) < self::MAX_EVENTS - 1 )
                    $events[] = 'auto.' . $step;
            $events[] = $ok ? 'result.success' : 'result.failure';
            self::send( self::fields( $runId, $persistenceList, self::kind( $persistenceList, $installedSite ), 'server', array_values( array_unique( $events ) ),
                                      self::channel( 'cli' ) ), self::url() );
        }
        catch ( Throwable $e )
        {
        }
    }

    /**
     * At the end of the process: a kickstarter run that never sent its result is reported as failed.
     *
     * @return bool whether a failure was sent
     */
    public static function cliShutdown()
    {
        $runId = self::$cliPending;
        if ( $runId === null )
            return false;
        self::$cliPending = null;
        try
        {
            return self::enabled() && self::send( self::fields( $runId, null, '', 'server', array( 'result.failure' ), self::channel( 'cli' ) ), self::url() );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * An upgrade: its start or its result (t=upgrade, from and to version). Never counted as an installation.
     *
     * @param string $runId
     * @param string $from the version before
     * @param string $to the version after (or the one aimed at, when it failed)
     * @param string|null $result null: the start; 'success' or 'failure'
     * @param string $channel cli (exp:upgrade), or xne when xne runs it (EXP_TELEMETRY_CHANNEL)
     * @return bool sent
     */
    public static function upgrade( $runId, $from, $to, $result = null, $channel = 'cli' )
    {
        try
        {
            if ( !self::enabled() || $from === '' || $to === '' )
                return false;
            $fields = array(
                'kind' => 'run', 'schema' => 2, 'run_id' => (string)$runId, 'type' => 'upgrade',
                'channel' => self::channel( $channel ), 'internal' => self::internal(),
                'exponential' => (string)$to, 'upgrade_from' => (string)$from,
                'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, 'via' => 'server',
                'events' => array( $result === null ? 'start' : 'result.' . ( $result === 'success' ? 'success' : 'failure' ) ),
            );
            return self::send( $fields, self::url() );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }
}
