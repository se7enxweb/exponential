<?php
/**
 * File containing the expLogStream class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * Log entries on standard error, one line each, for container and function platforms that collect a process's
 * output (AWS Lambda and CloudWatch, Cloud Run, Kubernetes). Every eZDebug entry that is logged (errors, warnings,
 * notices, debug output when enabled) and every eZLog file (storage, cluster, cronjob, mail, workflow ...) passes
 * through here.
 *
 *   site.ini [DebugSettings] LogOutput=file|stderr|both   (environment EXP_LOG_OUTPUT wins; default file)
 *   site.ini [DebugSettings] LogFormat=json|text          (environment EXP_LOG_FORMAT wins; default json)
 *
 * A JSON line has time (ISO 8601 UTC), level, log, message, siteaccess and request_id. The request id is the value of
 * an X-Request-Id header, else of X-Amzn-Trace-Id, else one made per request, so every line of one request carries
 * the same id. Line breaks are escaped. The values of configured secrets (database, cluster, cache store and object
 * storage passwords and keys) are replaced by a placeholder before anything is written, in files and on standard
 * error. Redmine #16915 (add-readonly-runtime, D5).
 *
 * @since 6.0.15
 * @package lib
 */
class expLogStream
{
    const PLACEHOLDER = '********';

    /** @var bool guards against an entry written while an entry is written (eZINI logging while read here) */
    private static $busy = false;

    /** @var array|null output, format of the request */
    private static $config = null;

    /** @var array request key => request id */
    private static $requestIds = array();

    /** @var resource|null|false */
    private static $stream = null;

    /**
     * Test seam: a callable( string $line ) instead of standard error.
     * @var callable|null
     */
    public static $writer = null;

    /** Forgets settings and ids (tests, a worker between requests) */
    public static function reset()
    {
        self::$config = null;
        self::$requestIds = array();
    }

    /** @return string file, stderr or both */
    public static function output()
    {
        return self::config()['output'];
    }

    /** @return bool whether files are written (file or both) */
    public static function writesFiles()
    {
        return self::output() !== 'stderr';
    }

    /** @return array output, format */
    private static function config()
    {
        if ( self::$config !== null )
            return self::$config;
        $output = getenv( 'EXP_LOG_OUTPUT' ) ?: '';
        $format = getenv( 'EXP_LOG_FORMAT' ) ?: '';
        if ( ( $output === '' || $format === '' ) && !self::$busy && class_exists( 'eZINI', false ) && eZINI::isLoaded( 'site.ini' ) )
        {
            self::$busy = true;
            try
            {
                $ini = eZINI::instance();
                if ( $output === '' && $ini->hasVariable( 'DebugSettings', 'LogOutput' ) )
                    $output = (string)$ini->variable( 'DebugSettings', 'LogOutput' );
                if ( $format === '' && $ini->hasVariable( 'DebugSettings', 'LogFormat' ) )
                    $format = (string)$ini->variable( 'DebugSettings', 'LogFormat' );
            }
            finally
            {
                self::$busy = false;
            }
            $config = array( 'output' => self::outputValue( $output ), 'format' => strtolower( trim( $format ) ) === 'text' ? 'text' : 'json' );
            self::$config = $config;
            return $config;
        }
        // before site.ini is loaded: the environment only, not cached
        return array( 'output' => self::outputValue( $output ), 'format' => strtolower( trim( $format ) ) === 'text' ? 'text' : 'json' );
    }

    private static function outputValue( $value )
    {
        $value = strtolower( trim( (string)$value ) );
        return in_array( $value, array( 'stderr', 'both' ), true ) ? $value : 'file';
    }

    /**
     * Writes one entry when the output includes standard error.
     *
     * @param string $level error, warning, notice, debug, info ...
     * @param string $log the log's name (error.log, storage.log ...)
     * @param string $message
     */
    public static function write( $level, $log, $message )
    {
        if ( self::$busy )
            return;
        $config = self::config();
        if ( $config['output'] === 'file' )
            return;
        self::$busy = true;
        try
        {
            $line = self::line( $config['format'], $level, $log, $message, self::siteAccess(), self::requestId(), time() );
            if ( self::$writer !== null )
            {
                call_user_func( self::$writer, $line );
            }
            else
            {
                if ( self::$stream === null )
                    self::$stream = defined( 'STDERR' ) ? STDERR : @fopen( 'php://stderr', 'w' );
                if ( self::$stream )
                    @fwrite( self::$stream, $line );
            }
        }
        finally
        {
            self::$busy = false;
        }
    }

    /**
     * One line (pure): JSON or text, line breaks escaped, secrets masked, ending in "\n".
     *
     * @return string
     */
    public static function line( $format, $level, $log, $message, $siteAccess, $requestId, $time, ?array $secrets = null )
    {
        $message = self::mask( (string)$message, $secrets === null ? self::secrets() : $secrets );
        $iso = gmdate( 'Y-m-d\TH:i:s\Z', (int)$time );
        if ( $format === 'text' )
        {
            $flat = str_replace( array( "\\", "\r", "\n" ), array( "\\\\", '\r', '\n' ), $message );
            return "$iso [$level] [$log] [$siteAccess] [$requestId] $flat\n";
        }
        $json = json_encode( array( 'time' => $iso, 'level' => (string)$level, 'log' => (string)$log, 'message' => $message,
                                    'siteaccess' => (string)$siteAccess, 'request_id' => (string)$requestId ),
                             JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE );
        return $json . "\n";
    }

    /** @return string $text with every secret value replaced */
    public static function mask( $text, array $secrets )
    {
        foreach ( $secrets as $secret )
        {
            if ( is_string( $secret ) && strlen( $secret ) >= 4 )
                $text = str_replace( $secret, self::PLACEHOLDER, $text );
        }
        return $text;
    }

    /**
     * The values of the configured secrets: database and cluster database passwords, and the values of the
     * environment variables the object storage and cache store settings name.
     *
     * @return string[]
     */
    public static function secrets()
    {
        $values = array();
        foreach ( array( 'AWS_SECRET_ACCESS_KEY', 'AWS_SESSION_TOKEN', 'EXP_DB_PASSWORD', 'VALKEY_PASSWORD', 'REDIS_PASSWORD' ) as $env )
        {
            $value = getenv( $env );
            if ( $value !== false && $value !== '' )
                $values[] = $value;
        }
        // settings given as EXP_INI__<file>__<section>__<setting> whose name says they are secret
        $environment = getenv();
        foreach ( is_array( $environment ) ? $environment : array() as $name => $value )
        {
            if ( strpos( $name, 'EXP_INI__' ) === 0 && preg_match( '/(password|secret|token|key)$/i', $name ) && $value !== '' && strpos( (string)$value, 'env:' ) !== 0 )
                $values[] = (string)$value;
        }
        if ( !class_exists( 'eZINI', false ) )
            return $values;
        $read = function ( $file, $section, $name ) {
            if ( !eZINI::isLoaded( $file ) )
                return '';
            $ini = eZINI::instance( $file );
            return $ini->hasVariable( $section, $name ) ? $ini->variable( $section, $name ) : '';
        };
        $values[] = $read( 'site.ini', 'DatabaseSettings', 'Password' );
        $values[] = $read( 'file.ini', 'eZDFSClusteringSettings', 'DBPassword' );
        foreach ( array( array( 'valkey.ini', 'ValkeySettings', 'PasswordEnvVar' ), array( 'file.ini', 'eZDFSS3Settings', 'SecretAccessKeySecret' ) ) as $ref )
        {
            $name = (string)$read( $ref[0], $ref[1], $ref[2] );
            if ( strpos( $name, 'env:' ) === 0 )
                $name = substr( $name, 4 );
            if ( $name !== '' && preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $name ) )
            {
                $value = getenv( $name );
                if ( $value !== false )
                    $values[] = $value;
            }
        }
        return array_values( array_filter( array_map( 'strval', $values ), 'strlen' ) );
    }

    /** @return string the request id (see the class comment) */
    public static function requestId()
    {
        $key = class_exists( 'eZExecution', false ) && method_exists( 'eZExecution', 'requestKey' ) ? (string)eZExecution::requestKey() : 'process';
        if ( isset( self::$requestIds[$key] ) )
            return self::$requestIds[$key];
        $id = '';
        foreach ( array( 'HTTP_X_REQUEST_ID', 'HTTP_X_AMZN_TRACE_ID' ) as $header )
        {
            if ( !empty( $_SERVER[$header] ) && is_string( $_SERVER[$header] ) )
            {
                $id = substr( preg_replace( '/[^A-Za-z0-9=;:._\-]/', '', $_SERVER[$header] ), 0, 200 );
                if ( $id !== '' )
                    break;
            }
        }
        if ( $id === '' )
            $id = bin2hex( random_bytes( 8 ) );
        if ( count( self::$requestIds ) > 100 )
            self::$requestIds = array();
        return self::$requestIds[$key] = $id;
    }

    /** @return string the current siteaccess, or "-" */
    private static function siteAccess()
    {
        return isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '-';
    }

    /** @return string the level of an eZDebug verbosity level */
    public static function debugLevel( $verbosityLevel )
    {
        $map = array( 1 => 'notice', 2 => 'warning', 3 => 'error', 4 => 'timing', 5 => 'debug', 6 => 'strict', 7 => 'deprecated' );
        return isset( $map[$verbosityLevel] ) ? $map[$verbosityLevel] : 'debug';
    }
}
