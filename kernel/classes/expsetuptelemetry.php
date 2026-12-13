<?php
/**
 * File containing the expSetupTelemetry class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The setup wizard's anonymous usage reports to exponential.earth, shown on
 * https://exponential.earth/download/statistics (installations, wizard runs,
 * requirements checks only, per version).
 *
 * What is sent, and nothing else: a random id made for this run of the wizard
 * (never the setup log's run id, never the same for two runs), the Exponential
 * version (lib/version.php), the step shown or completed, the outcome, PHP
 * major.minor, the database type chosen, and whether the run re-installs a
 * site. No address, host name, path, site name, user name or e-mail is sent;
 * the receiver stores no address either.
 *
 * Each page is reported twice: from here (server side, after the step ran, with
 * a short timeout and every error swallowed, so the wizard never waits long or
 * fails because of it) and from the browser (a beacon on page render,
 * design/standard/javascript/exp_setup_telemetry.js). The receiver counts a run
 * once, by its id.
 *
 * Off with site.ini [SetupSettings] Telemetry=disabled, or the environment
 * variable EXP_SETUP_TELEMETRY=0 (also off, no, false, disabled) or
 * DO_NOT_TRACK=1. Only https:// addresses are used ([SetupSettings]
 * TelemetryURL). Doc: doc/eng-us/bc/6.0/setup-wizard-telemetry.md
 */
class expSetupTelemetry
{
    const DEFAULT_URL = 'https://exponential.earth/download/statistics/setup-wizard';
    /** Seconds the server-side report may take in all, and to connect */
    const TIMEOUT = 1.5;
    const CONNECT_TIMEOUT = 0.8;
    const MAX_EVENTS = 8;

    /** @var string[] the events of this request, e.g. done.Welcome, view.SystemCheck */
    protected static $events = array();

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
            foreach ( array( 'EXP_SETUP_TELEMETRY' => array( '0', 'off', 'no', 'false', 'disabled' ), 'DO_NOT_TRACK' => array( '1', 'true', 'yes' ) ) as $name => $off )
            {
                $value = getenv( $name );
                if ( $value !== false && in_array( strtolower( trim( (string)$value ) ), $off, true ) )
                    return false;
            }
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

    /**
     * Remembers an event of this request.
     *
     * @param string $event view, done or result
     * @param string $value the step class (Welcome, SystemCheck, ...) or success/failure
     */
    public static function add( $event, $value )
    {
        $item = $event . '.' . $value;
        if ( preg_match( '/^(view|done)\.[A-Za-z]{1,32}$|^result\.(success|failure)$/', $item ) === 1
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
     * The fields of a report (application/x-www-form-urlencoded).
     *
     * @param string $runId 32 hex characters
     * @param array|null $persistenceList the wizard's choices (only the database type is read)
     * @param string $kind new, reinstall or ''
     * @param string $via server or browser
     * @param string[]|null $events default: this request's events
     * @return array<string,string>
     */
    public static function fields( $runId, $persistenceList, $kind, $via, $events = null )
    {
        $db = '';
        if ( is_array( $persistenceList ) && isset( $persistenceList['database_info']['type'] ) )
            $db = strtolower( preg_replace( '/[^A-Za-z0-9]/', '', (string)$persistenceList['database_info']['type'] ) );
        return array(
            'r' => (string)$runId,
            'v' => self::version(),
            'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
            'db' => substr( $db, 0, 16 ),
            'k' => (string)$kind,
            'via' => (string)$via,
            'e' => implode( ',', $events === null ? self::$events : $events ),
        );
    }

    /**
     * Sends a report from here: one POST, at most TIMEOUT seconds, the answer
     * not read beyond its status. Never throws; false when not sent.
     *
     * @param array<string,string> $fields
     * @param string $url
     * @return bool
     */
    public static function send( array $fields, $url )
    {
        if ( $url === '' || strncmp( $url, 'https://', 8 ) !== 0 || $fields['e'] === '' || $fields['r'] === '' )
            return false;
        $body = http_build_query( $fields, '', '&' );
        $agent = 'Exponential-Setup/' . $fields['v'];
        try
        {
            if ( function_exists( 'curl_init' ) )
            {
                $ch = curl_init( $url );
                $options = array(
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_HTTPHEADER => array( 'Content-Type: application/x-www-form-urlencoded' ),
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
                return $status >= 200 && $status < 300;
            }
            $context = stream_context_create( array(
                'http' => array( 'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: $agent\r\n",
                                 'content' => $body, 'timeout' => self::TIMEOUT, 'follow_location' => 0, 'ignore_errors' => true ),
                'ssl' => array( 'verify_peer' => true, 'verify_peer_name' => true ),
            ) );
            $handle = @fopen( $url, 'rb', false, $context );
            if ( $handle === false )
                return false;
            fclose( $handle );
            return true;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * End of a wizard request: sends this request's events from here and returns
     * what the page needs for the browser's beacon (null: nothing to send).
     *
     * @param array|null $persistenceList
     * @param string|null $runId expSetupLog::telemetryId() of the run
     * @param bool $installedSite the run re-installs a site that was installed before
     * @return array|null url, fields (the browser's report, urlencoded)
     */
    public static function finishRequest( $persistenceList, $runId, $installedSite = false )
    {
        try
        {
            $events = self::$events;
            self::reset();
            if ( !$events || $runId === null || preg_match( '/^[0-9a-f]{32}$/', (string)$runId ) !== 1 || !self::enabled() )
                return null;
            $kind = self::kind( $persistenceList, $installedSite );
            $url = self::url();
            self::send( self::fields( $runId, $persistenceList, $kind, 'server', $events ), $url );
            // the browser confirms what it shows: the page's view and the outcome
            $shown = array_values( array_filter( $events, function ( $e ) { return strncmp( $e, 'done.', 5 ) !== 0; } ) );
            if ( !$shown )
                return null;
            return array( 'url' => $url,
                          'fields' => http_build_query( self::fields( $runId, $persistenceList, $kind, 'browser', $shown ), '', '&' ) );
        }
        catch ( Throwable $e )
        {
            return null;
        }
    }
}
