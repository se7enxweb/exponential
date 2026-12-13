<?php
/**
 * The code of bin/php/solr.php, moved into a class (#207 stage 1). The file bin/php/solr.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of bin/php/solr.php:
 *
 *
 * File containing the Solr search server control script.
 *
 * @description Control the Solr search server, once it is installed and configured
 * @alias search
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace
{
           // a remote Solr cannot be started or stopped from here

/**
 * A [SolrSettings] value with a fallback, without throwing when it is absent.
 */
function solrSetting( $variable, $default = '' )
{
    $ini = eZINI::instance( 'solr.ini' );
    if ( !$ini->hasVariable( 'SolrSettings', $variable ) )
        return $default;
    return $ini->variable( 'SolrSettings', $variable );
}

/**
 * How a local Solr is launched, from [SolrSettings] BinaryPath and the ezfind
 * extension's bundled Solr. No settings are read here, so a test can call it.
 *
 *  - script : a modern Solr's own control script (bin/solr start|stop|status);
 *             BinaryPath names that script, or a Solr directory holding bin/solr
 *  - jetty  : the Jetty start.jar layout of the Solr 4.10.1 bundled with ezfind
 *             (extension/ezfind/java/start.jar, java/solr is the Solr home),
 *             run with "java -jar start.jar"; BinaryPath names start.jar or a
 *             directory holding it, or, with BinaryPath empty, the bundled copy
 *             under $ezfindJavaDir is used
 *  - none   : nothing to launch
 *
 * @param string $binary        [SolrSettings] BinaryPath, possibly empty
 * @param string $ezfindJavaDir the java directory of the ezfind extension
 * @return array kind, path (script or start.jar), home (the start.jar directory), source
 */
function solrLauncher( $binary, $ezfindJavaDir )
{
    $binary = rtrim( trim( (string)$binary ), '/' );
    if ( $binary !== '' )
    {
        if ( strtolower( substr( $binary, -4 ) ) === '.jar' )
            return array( 'kind' => 'jetty', 'path' => $binary, 'home' => dirname( $binary ), 'source' => 'BinaryPath' );
        if ( is_dir( $binary ) )
        {
            if ( is_file( $binary . '/bin/solr' ) )
                return array( 'kind' => 'script', 'path' => $binary . '/bin/solr', 'home' => $binary, 'source' => 'BinaryPath' );
            if ( is_file( $binary . '/start.jar' ) )
                return array( 'kind' => 'jetty', 'path' => $binary . '/start.jar', 'home' => $binary, 'source' => 'BinaryPath' );
            return array( 'kind' => 'none', 'path' => $binary, 'home' => $binary, 'source' => 'BinaryPath' );
        }
        return array( 'kind' => 'script', 'path' => $binary, 'home' => dirname( dirname( $binary ) ), 'source' => 'BinaryPath' );
    }
    $ezfindJavaDir = rtrim( (string)$ezfindJavaDir, '/' );
    if ( $ezfindJavaDir !== '' && is_file( $ezfindJavaDir . '/start.jar' ) )
        return array( 'kind' => 'jetty', 'path' => $ezfindJavaDir . '/start.jar', 'home' => $ezfindJavaDir, 'source' => 'ezfind' );
    return array( 'kind' => 'none', 'path' => '', 'home' => '', 'source' => '' );
}

/**
 * The mode exp:solr works in. No settings are read here, so a test can call it.
 *
 *  - remote  : Url is set; status and ping reach it, start and stop refuse
 *  - local   : a modern Solr's bin/solr script (BinaryPath)
 *  - bundled : the Jetty start.jar Solr (ezfind's, or BinaryPath naming one)
 *  - none    : nothing to talk to or start
 *
 * @return array mode, configured, launcher
 */
function solrResolveMode( $enabled, $url, $binary, $ezfindJavaDir )
{
    $launcher = solrLauncher( $binary, $ezfindJavaDir );
    if ( trim( (string)$url ) !== '' )
        $mode = 'remote';
    elseif ( $launcher['kind'] === 'script' )
        $mode = 'local';
    elseif ( $launcher['kind'] === 'jetty' )
        $mode = 'bundled';
    else
        $mode = 'none';
    return array( 'mode' => $mode, 'configured' => (bool)$enabled && $mode !== 'none', 'launcher' => $launcher );
}

/**
 * The signals that Solr is meant to be used on this installation, so the
 * "not configured" message can say what is missing rather than just "no".
 *
 * @return array enabled, hasUrl, hasBinary, hasEzfind, configured, mode, launcher
 */
function solrDetect()
{
    $enabled = strtolower( trim( (string)solrSetting( 'Enabled', 'false' ) ) );
    $enabled = in_array( $enabled, array( 'true', 'enabled', '1', 'yes' ), true );
    $url = trim( (string)solrSetting( 'Url', '' ) );
    $binary = trim( (string)solrSetting( 'BinaryPath', '' ) );
    $ezfindDir = eZSys::rootDir() . '/extension/ezfind';
    $hasEzfind = is_dir( $ezfindDir );
    $resolved = solrResolveMode( $enabled, $url, $binary, $ezfindDir . '/java' );
    return array(
        'enabled'    => $enabled,
        'hasUrl'     => $url !== '',
        'url'        => $url,
        'hasBinary'  => $binary !== '',
        'binary'     => $resolved['launcher']['path'] !== '' ? $resolved['launcher']['path'] : $binary,
        'hasEzfind'  => $hasEzfind,
        'configured' => $resolved['configured'],
        'mode'       => $resolved['mode'],
        'launcher'   => $resolved['launcher'],
    );
}

/**
 * The base URL to reach Solr at: the configured Url, or one built from Host and
 * Port for a local instance.
 */
function solrBaseUrl( array $d )
{
    if ( $d['hasUrl'] )
        return rtrim( $d['url'], '/' );
    $host = trim( (string)solrSetting( 'Host', '127.0.0.1' ) );
    $port = (int)solrSetting( 'Port', 8983 );
    return 'http://' . ( $host === '' ? '127.0.0.1' : $host ) . ':' . ( $port ?: 8983 );
}

/**
 * Whether Solr answers its system-info endpoint. Returns array reachable, note.
 */
function solrPing( array $d )
{
    $base = solrBaseUrl( $d );
    $endpoint = $base . '/solr/admin/info/system?wt=json';
    $ctx = stream_context_create( array( 'http' => array( 'timeout' => 5, 'ignore_errors' => true ),
                                         'ssl'  => array( 'verify_peer' => false, 'verify_peer_name' => false ) ) );
    // The response headers come from the stream's wrapper_data: PHP 8.0 to 8.3 have no
    // http_get_last_response_headers(), and their local $http_response_header is only set when the
    // function names it literally, which get_defined_vars() does not (PHP 8.5 deprecates the variable)
    $stream = @fopen( $endpoint, 'rb', false, $ctx );
    $body = false;
    $responseHeaders = null;
    if ( $stream !== false )
    {
        $meta = stream_get_meta_data( $stream );
        $responseHeaders = $meta['wrapper_data'] ?? null;
        $body = @stream_get_contents( $stream );
        fclose( $stream );
    }
    if ( $body === false )
        return array( 'reachable' => false, 'url' => $base, 'note' => 'no response from ' . $endpoint );
    $ok = false;
    if ( is_array( $responseHeaders ) )
        foreach ( $responseHeaders as $h )
            if ( preg_match( '#^HTTP/\S+\s+(\d+)#', $h, $m ) && (int)$m[1] < 500 )
                $ok = true;
    return array( 'reachable' => $ok, 'url' => $base,
                  'note' => $ok ? 'answered at ' . $endpoint : 'error response from ' . $endpoint );
}

/**
 * Whether the local Solr port is open.
 */
function solrPortOpen()
{
    $host = trim( (string)solrSetting( 'Host', '127.0.0.1' ) );
    $port = (int)solrSetting( 'Port', 8983 );
    $sock = @fsockopen( $host === '' ? '127.0.0.1' : $host, $port ?: 8983, $errno, $errstr, 2 );
    if ( $sock === false )
        return false;
    fclose( $sock );
    return true;
}

/**
 * Make sure the run and log directories exist, so a local Solr has somewhere to
 * write. Returns the log directory.
 */
function solrEnsureDirs()
{
    $root = rtrim( eZSys::rootDir(), '/' );
    foreach ( array( 'RunDir' => 'var/vc/solr/run', 'LogDir' => 'var/vc/solr/log' ) as $key => $default )
    {
        $dir = trim( (string)solrSetting( $key, $default ) );
        if ( $dir === '' ) $dir = $default;
        $abs = ( \eZDir::isAbsolutePath( $dir ) ) ? $dir : $root . '/' . $dir;
        if ( !is_dir( $abs ) ) @mkdir( $abs, \eZDir::dirMode( 0755 ), true );
    }
    $logDir = trim( (string)solrSetting( 'LogDir', 'var/vc/solr/log' ) );
    if ( $logDir === '' ) $logDir = 'var/vc/solr/log';
    return ( \eZDir::isAbsolutePath( $logDir ) ) ? $logDir : $root . '/' . $logDir;
}

/**
 * The command line to run Solr's own control for a local instance.
 * $action is start, stop, restart or status.
 */
function solrLocalCommand( array $d, $action )
{
    $binary = $d['binary'];
    $port = (int)solrSetting( 'Port', 8983 );
    $host = trim( (string)solrSetting( 'Host', '127.0.0.1' ) );
    $dataDir = trim( (string)solrSetting( 'DataDir', '' ) );

    $args = array( escapeshellarg( $binary ), $action );
    if ( in_array( $action, array( 'start', 'restart' ), true ) )
    {
        $args[] = '-p'; $args[] = (int)( $port ?: 8983 );
        if ( $host !== '' && $host !== '127.0.0.1' && $host !== 'localhost' )
        {
            $args[] = '-h'; $args[] = escapeshellarg( $host );
        }
        if ( $dataDir !== '' )
        {
            $args[] = '-s'; $args[] = escapeshellarg( $dataDir );
        }
    }
    elseif ( $action === 'stop' )
    {
        $args[] = '-p'; $args[] = (int)( $port ?: 8983 );
    }
    return implode( ' ', $args );
}

/**
 * The java binary: [SolrSettings] JavaPath, else $JAVA_HOME/bin/java, else
 * java on the PATH. Returns '' when none is found.
 */
function solrJavaBinary()
{
    $java = trim( (string)solrSetting( 'JavaPath', '' ) );
    if ( $java !== '' )
        return $java;
    $home = getenv( 'JAVA_HOME' );
    if ( $home && is_executable( rtrim( $home, '/' ) . '/bin/java' ) )
        return rtrim( $home, '/' ) . '/bin/java';
    foreach ( explode( PATH_SEPARATOR, (string)getenv( 'PATH' ) ) as $dir )
        if ( $dir !== '' && is_executable( rtrim( $dir, '/' ) . '/java' ) )
            return rtrim( $dir, '/' ) . '/java';
    return '';
}

/**
 * The run directory (pid file), absolute.
 */
function solrRunDir()
{
    $dir = trim( (string)solrSetting( 'RunDir', 'var/vc/solr/run' ) );
    if ( $dir === '' ) $dir = 'var/vc/solr/run';
    return \eZDir::isAbsolutePath( $dir ) ? $dir : rtrim( eZSys::rootDir(), '/' ) . '/' . $dir;
}

/**
 * The command lines that start and stop the Jetty start.jar Solr. No settings
 * are read here, so a test can call it.
 *
 * @param array $launcher solrLauncher() of kind jetty
 * @param array $o java, host, port, stopPort, stopKey, solrHome, pidFile, logFile
 * @return array start, stop (shell command lines)
 */
function solrJettyCommands( array $launcher, array $o )
{
    $props = array(
        '-Djetty.port=' . (int)$o['port'],
        '-DSTOP.PORT=' . (int)$o['stopPort'],
        '-DSTOP.KEY=' . escapeshellarg( $o['stopKey'] ),
        '-Dsolr.solr.home=' . escapeshellarg( $o['solrHome'] ),
    );
    if ( $o['host'] !== '' )
        $props[] = '-Djetty.host=' . escapeshellarg( $o['host'] );
    $java = escapeshellarg( $o['java'] );
    $jar = escapeshellarg( basename( $launcher['path'] ) );
    $cd = 'cd ' . escapeshellarg( $launcher['home'] ) . ' && ';
    return array(
        // in the background; the pid of java is kept for stop and status
        'start' => $cd . 'nohup ' . $java . ' ' . implode( ' ', $props ) . ' -jar ' . $jar
                   . ' >> ' . escapeshellarg( $o['logFile'] ) . ' 2>&1 < /dev/null & echo $! > ' . escapeshellarg( $o['pidFile'] ),
        'stop'  => $cd . $java . ' -DSTOP.PORT=' . (int)$o['stopPort'] . ' -DSTOP.KEY=' . escapeshellarg( $o['stopKey'] )
                   . ' -jar ' . $jar . ' --stop',
    );
}

/**
 * The options of the Jetty start.jar Solr, from [SolrSettings].
 */
function solrJettyOptions( array $d, $logDir )
{
    $host = trim( (string)solrSetting( 'Host', '127.0.0.1' ) );
    $port = (int)solrSetting( 'Port', 8983 ) ?: 8983;
    $stopKey = trim( (string)solrSetting( 'StopKey', '' ) );
    if ( $stopKey === '' )
        $stopKey = 'exp-solr-' . substr( sha1( eZSys::rootDir() ), 0, 12 );
    $dataDir = trim( (string)solrSetting( 'DataDir', '' ) );
    return array(
        'java'     => solrJavaBinary(),
        'host'     => $host,
        'port'     => $port,
        'stopPort' => (int)solrSetting( 'StopPort', 8079 ) ?: 8079,
        'stopKey'  => $stopKey,
        'solrHome' => $dataDir !== '' ? $dataDir : $d['launcher']['home'] . '/solr',
        'pidFile'  => solrRunDir() . '/solr.pid',
        'logFile'  => $logDir . '/solr.log',
    );
}

/**
 * The pid in the pid file, if that process is alive; else 0.
 */
function solrJettyPid( $pidFile )
{
    if ( !is_file( $pidFile ) )
        return 0;
    $pid = (int)trim( (string)@file_get_contents( $pidFile ) );
    if ( $pid <= 0 )
        return 0;
    if ( function_exists( 'posix_kill' ) )
        return @posix_kill( $pid, 0 ) ? $pid : 0;
    return is_dir( '/proc/' . $pid ) ? $pid : 0;
}

/**
 * Report a result for a person or as JSON, and shut down with $exit.
 */
function solrFinish( eZCLI $cli, eZScript $script, $ok, $message, array $data, $asJson, $exit )
{
    if ( $asJson )
        $cli->output( json_encode( array( 'ok' => (bool)$ok, 'message' => $message, 'data' => $data ) ) );
    elseif ( $ok )
        $cli->output( $cli->stylize( 'emphasize', 'solr: ' . $message ) );
    else
        $cli->error( 'solr: ' . $message );
    $script->shutdown( $exit );
}
}

namespace Exponential\Command\Kernel
{

class Solr extends \Exponential\Runnable\Command
{
    public function run()
    {
        // the script's variables were globals; functions of the script read them with "global"
        foreach ( array( 'EXIT_FAIL', 'EXIT_NOT_CONFIGURED', 'EXIT_OK', 'EXIT_REMOTE', 'action', 'asJson', 'binary', 'cli', 'command', 'd', 'deadline', 'full', 'l', 'lines', 'logDir', 'logFile', 'ok', 'options', 'out', 'p', 'portOpen', 'ret', 'running', 'script', 'timeout', 'verb', 'verbs', 'why' ) as $__name )
            ${$__name} = &$GLOBALS[$__name];
        unset( $__name );

        $cli = $this->cli();
        $script = $this->script( array( 'description' => (
            "Exponential Solr - control the Solr search server\n\n" .
            "Solr is optional. This installation uses the built-in eZ search index by\n" .
            "default (bin/php/updatesearchindex.php); Solr takes over only once it is\n" .
            "installed and turned on. Until then every verb below says so plainly and\n" .
            "start exits non-zero, so nothing silently pretends a search server is\n" .
            "running when none is.\n\n" .
            "Commands (same shape as exp:webserver):\n" .
            "  status      whether Solr is configured, and if so whether it answers\n" .
            "  start       start the local Solr instance (bin/solr or the bundled Jetty\n" .
            "              start.jar), or report that a remote Solr (Url) is managed\n" .
            "              externally\n" .
            "  stop        stop the local Solr instance\n" .
            "  restart     stop, then start\n" .
            "  ping        ask Solr whether it is alive\n\n" .
            "Enable Solr in settings/solr.ini (override in\n" .
            "settings/override/solr.ini.append.php):\n" .
            "  [SolrSettings]\n" .
            "  Enabled=true\n" .
            "  Url=http://127.0.0.1:8983          a running Solr to talk to, or\n" .
            "  BinaryPath=/opt/solr/bin/solr      a modern Solr's control script, or\n" .
            "  BinaryPath=/path/to/java/start.jar a Jetty start.jar Solr (4.x), or\n" .
            "  (both empty)                       the Solr bundled with ezfind,\n" .
            "                                     extension/ezfind/java/start.jar\n" .
            "  Host=127.0.0.1  Port=8983  DataDir=  StopPort=8079  StopKey=  JavaPath=\n\n" .
            "Modes, as status reports them:\n" .
            "  remote   Url is set. Solr runs elsewhere (another box, a service, a\n" .
            "           container): status and ping reach Url, start and stop refuse\n" .
            "           (exit 4), since that Solr is not this command's to run. Url wins\n" .
            "           over BinaryPath. ezfind itself talks to [SolrBase]\n" .
            "           SearchServerURI in its own solr.ini; point both at the same Solr.\n" .
            "  local    BinaryPath names bin/solr (or a Solr directory holding it):\n" .
            "           start/stop/restart run that script with -p Port (-s DataDir).\n" .
            "  bundled  BinaryPath names a start.jar (or a directory holding one), or is\n" .
            "           empty and ezfind ships java/start.jar: start runs\n" .
            "           java -Djetty.port=Port -DSTOP.PORT=StopPort -DSTOP.KEY=StopKey\n" .
            "                -Dsolr.solr.home=<java dir>/solr (or DataDir) -jar start.jar\n" .
            "           in the background, pid in RunDir/solr.pid, log in LogDir/solr.log;\n" .
            "           stop sends Jetty's stop key (then SIGTERM to the pid if needed).\n" .
            "Logs and pid files live under var/vc/solr/ to match the Velocity layout.\n\n" .
            "Through the console:\n" .
            "  ./bin/php/console exp:solr status --allow-root-user\n" .
            "  ./bin/php/console exp:solr start --allow-root-user" ),
            'use-session' => false,
            'use-modules' => false,
            'use-extensions' => true ) );

        $options = $this->startup( '[json]', '[command]',
            array( 'json' => 'Report as JSON, for a caller that is not a person' ) );

        $asJson = !empty( $options['json'] );

        $verbs = array( 'status', 'start', 'stop', 'restart', 'ping' );
        $verb = isset( $options['arguments'][0] ) ? strtolower( trim( $options['arguments'][0] ) ) : 'status';
        if ( !in_array( $verb, $verbs, true ) )
        {
            $cli->error( "solr: unknown command '$verb'. Try one of: " . implode( ', ', $verbs ) );
            $script->shutdown( 1 );
        }

        // Exit codes: a caller can tell the states apart.
        $EXIT_OK = 0;               // did what was asked / running
        $EXIT_FAIL = 1;             // configured, but the action failed / not answering
        $EXIT_NOT_CONFIGURED = 3;   // Solr is not installed or not enabled here
        $EXIT_REMOTE = 4;

        $d = solrDetect();

        // ── not configured ────────────────────────────────────────────────────────
        if ( !$d['configured'] )
        {
            $why = !$d['enabled']
                ? '[SolrSettings] Enabled is not true'
                : 'neither [SolrSettings] Url nor BinaryPath is set, and no bundled ezfind Solr (java/start.jar) was found';
            $lines = array(
                'Solr is not installed or configured on this installation.',
                '  reason      : ' . $why,
                '  search now  : the built-in eZ index (bin/php/updatesearchindex.php)',
                '  ezfind ext  : ' . ( $d['hasEzfind'] ? 'present' : 'not installed' ),
                '  to enable   : set [SolrSettings] Enabled=true in settings/solr.ini and',
                '                either Url=<running Solr base URL> or BinaryPath=<bin/solr or start.jar>',
                '                (with Host, Port, DataDir for a local instance); with ezfind',
                '                installed, BinaryPath may stay empty: its bundled Solr is used.',
            );
            if ( $asJson )
                solrFinish( $cli, $script, false, 'not configured',
                    array( 'configured' => false, 'detect' => $d ), true,
                    $verb === 'start' ? $EXIT_NOT_CONFIGURED : ( $verb === 'status' ? $EXIT_OK : $EXIT_NOT_CONFIGURED ) );
            $cli->output( '' );
            foreach ( $lines as $l ) $cli->output( '  ' . $l );
            $cli->output( '' );
            // status reports cleanly (0); the acting verbs make the missing server an error.
            $script->shutdown( $verb === 'status' ? $EXIT_OK : $EXIT_NOT_CONFIGURED );
        }

        // ── configured: remote (Url) ────────────────────────────────────────────────
        if ( $d['mode'] === 'remote' )
        {
            if ( $verb === 'status' || $verb === 'ping' )
            {
                $p = solrPing( $d );
                solrFinish( $cli, $script, $p['reachable'],
                    ( $p['reachable'] ? 'remote Solr is answering at ' : 'remote Solr is NOT answering at ' ) . $p['url']
                      . ' (' . $p['note'] . ')',
                    array( 'mode' => 'remote', 'ping' => $p ), $asJson,
                    $p['reachable'] ? $EXIT_OK : $EXIT_FAIL );
            }
            // start / stop / restart of a remote instance is not this command's to do.
            solrFinish( $cli, $script, false,
                "remote Solr at " . solrBaseUrl( $d ) . " is managed externally; cannot $verb it from here"
                  . ' (use status/ping to check it)',
                array( 'mode' => 'remote' ), $asJson, $EXIT_REMOTE );
        }

        // ── configured: bundled (Jetty start.jar, ezfind's Solr 4.10.1) ────────────
        if ( $d['mode'] === 'bundled' )
            $this->runBundled( $cli, $script, $d, $verb, $asJson, $EXIT_OK, $EXIT_FAIL );

        // ── configured: local (BinaryPath) ──────────────────────────────────────────
        $binary = $d['binary'];
        if ( !is_file( $binary ) || !is_executable( $binary ) )
        {
            solrFinish( $cli, $script, false,
                "the Solr binary [SolrSettings] BinaryPath=$binary is missing or not executable",
                array( 'mode' => 'local', 'binary' => $binary ), $asJson, $EXIT_FAIL );
        }

        $logDir = solrEnsureDirs();

        if ( $verb === 'ping' )
        {
            $p = solrPing( $d );
            solrFinish( $cli, $script, $p['reachable'],
                ( $p['reachable'] ? 'Solr is answering at ' : 'Solr is NOT answering at ' ) . $p['url'] . ' (' . $p['note'] . ')',
                array( 'mode' => 'local', 'ping' => $p ), $asJson, $p['reachable'] ? $EXIT_OK : $EXIT_FAIL );
        }

        if ( $verb === 'status' )
        {
            $portOpen = solrPortOpen();
            $p = $portOpen ? solrPing( $d ) : array( 'reachable' => false, 'url' => solrBaseUrl( $d ), 'note' => 'port closed' );
            $running = $portOpen && $p['reachable'];
            solrFinish( $cli, $script, $running,
                $running ? 'local Solr is running at ' . $p['url'] : 'local Solr is stopped (' . $p['note'] . ')',
                array( 'mode' => 'local', 'running' => $running, 'binary' => $binary, 'port' => (int)solrSetting( 'Port', 8983 ),
                       'logDir' => $logDir, 'ping' => $p ), $asJson, $running ? $EXIT_OK : $EXIT_FAIL );
        }

        // start / stop / restart — drive Solr's own control binary.
        $action = $verb; // start|stop|restart map 1:1 to Solr's subcommands
        $command = solrLocalCommand( $d, $action );
        $logFile = $logDir . '/solr-' . $action . '.log';

        if ( !$asJson )
            $cli->output( $cli->stylize( 'emphasize', "solr: $action -> $command" ) );

        $full = $command . ' > ' . escapeshellarg( $logFile ) . ' 2>&1';
        $ret = 0;
        $out = array();
        exec( $full, $out, $ret );

        $ok = ( $ret === 0 );
        if ( $ok && in_array( $action, array( 'start', 'restart' ), true ) )
        {
            // Wait for the port to answer, up to StartTimeout seconds.
            $timeout = (int)solrSetting( 'StartTimeout', 60 );
            $deadline = time() + max( 5, $timeout );
            $ok = false;
            while ( time() < $deadline )
            {
                if ( solrPortOpen() ) { $ok = true; break; }
                usleep( 500000 );
            }
        }

        solrFinish( $cli, $script, $ok,
            $ok ? "$action ok (log: " . $logFile . ')'
                : "$action failed (exit $ret; see " . $logFile . ')',
            array( 'mode' => 'local', 'action' => $action, 'exit' => $ret, 'log' => $logFile ), $asJson,
            $ok ? $EXIT_OK : $EXIT_FAIL );
    }

    /**
     * status, ping, start, stop and restart of the Jetty start.jar Solr. Ends the script.
     */
    private function runBundled( \eZCLI $cli, \eZScript $script, array $d, $verb, $asJson, $EXIT_OK, $EXIT_FAIL )
    {
        $launcher = $d['launcher'];
        $where = 'bundled Solr (' . $launcher['path'] . ')';
        if ( !is_file( $launcher['path'] ) )
            solrFinish( $cli, $script, false, "the Jetty launcher {$launcher['path']} is missing",
                array( 'mode' => 'bundled', 'launcher' => $launcher ), $asJson, $EXIT_FAIL );

        $logDir = solrEnsureDirs();
        $o = solrJettyOptions( $d, $logDir );
        $data = array( 'mode' => 'bundled', 'launcher' => $launcher, 'port' => $o['port'], 'solrHome' => $o['solrHome'],
                       'pidFile' => $o['pidFile'], 'log' => $o['logFile'], 'java' => $o['java'] );

        if ( $verb === 'status' || $verb === 'ping' )
        {
            $portOpen = solrPortOpen();
            $p = $portOpen ? solrPing( $d ) : array( 'reachable' => false, 'url' => solrBaseUrl( $d ), 'note' => 'port closed' );
            $pid = solrJettyPid( $o['pidFile'] );
            $running = $portOpen && $p['reachable'];
            solrFinish( $cli, $script, $running,
                $running ? "$where is running at " . $p['url'] . ( $pid ? " (pid $pid)" : '' )
                         : "$where is stopped (" . $p['note'] . ')',
                $data + array( 'running' => $running, 'pid' => $pid, 'ping' => $p ), $asJson, $running ? $EXIT_OK : $EXIT_FAIL );
        }

        if ( $o['java'] === '' )
            solrFinish( $cli, $script, false, "no java found to run $where: set [SolrSettings] JavaPath or JAVA_HOME",
                $data, $asJson, $EXIT_FAIL );

        $commands = solrJettyCommands( $launcher, $o );

        if ( $verb === 'stop' || $verb === 'restart' )
        {
            $pid = solrJettyPid( $o['pidFile'] );
            if ( solrPortOpen() || $pid )
            {
                if ( !$asJson )
                    $cli->output( $cli->stylize( 'emphasize', 'solr: stop -> ' . $commands['stop'] ) );
                exec( $commands['stop'] . ' >> ' . escapeshellarg( $o['logFile'] ) . ' 2>&1' );
                $deadline = time() + 15;
                while ( time() < $deadline && solrPortOpen() )
                    usleep( 500000 );
                if ( solrPortOpen() && $pid && function_exists( 'posix_kill' ) )
                {
                    @posix_kill( $pid, 15 );
                    $deadline = time() + 10;
                    while ( time() < $deadline && solrPortOpen() )
                        usleep( 500000 );
                }
            }
            $stopped = !solrPortOpen();
            if ( $stopped && is_file( $o['pidFile'] ) )
                @unlink( $o['pidFile'] );
            if ( $verb === 'stop' || !$stopped )
                solrFinish( $cli, $script, $stopped,
                    $stopped ? "stop ok (log: {$o['logFile']})" : "stop failed, port {$o['port']} still open (see {$o['logFile']})",
                    $data + array( 'action' => 'stop' ), $asJson, $stopped ? $EXIT_OK : $EXIT_FAIL );
        }

        // start (and the second half of restart)
        if ( solrPortOpen() )
            solrFinish( $cli, $script, true, "$where is already running on port {$o['port']}",
                $data + array( 'action' => 'start' ), $asJson, $EXIT_OK );
        if ( !$asJson )
            $cli->output( $cli->stylize( 'emphasize', 'solr: start -> ' . $commands['start'] ) );
        exec( $commands['start'] );
        $deadline = time() + max( 5, (int)solrSetting( 'StartTimeout', 60 ) );
        $ok = false;
        while ( time() < $deadline )
        {
            if ( solrPortOpen() ) { $ok = true; break; }
            usleep( 500000 );
        }
        solrFinish( $cli, $script, $ok,
            $ok ? "$verb ok (pid " . solrJettyPid( $o['pidFile'] ) . ", log: {$o['logFile']})"
                : "$verb failed, port {$o['port']} did not open (see {$o['logFile']})",
            $data + array( 'action' => $verb ), $asJson, $ok ? $EXIT_OK : $EXIT_FAIL );
    }
}

}
