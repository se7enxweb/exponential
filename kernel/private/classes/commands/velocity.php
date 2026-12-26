<?php
/**
 * The code of bin/php/velocity.php, moved into a class (#207 stage 1). The file bin/php/velocity.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of bin/php/velocity.php:
 *
 *
 * File containing the velocity control script.
 *
 * @alias vc
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace
{


/**
 * A message or note with this installation's paths made relative to it.
 */
function velocityShortPaths( $text )
{
    $root = rtrim( eZSys::rootDir(), '/' );
    return $root !== '' ? str_replace( $root . '/', '', (string)$text ) : (string)$text;
}

/**
 * The state a status array reports: running (it answers), not answering
 * (processes, but no server that takes a request), or stopped.
 */
function velocityState( array $status )
{
    if ( isset( $status['state'] ) )
        return $status['state'];
    return $status['running'] ? 'running' : 'stopped';
}

/**
 * The state word, styled: success, error or warning.
 */
function velocityStyledState( eZCLI $cli, array $status, $pad = 0 )
{
    $state = velocityState( $status );
    $text = $pad ? sprintf( '%-' . (int)$pad . 's', $state ) : $state;
    return $cli->stylize( $state === 'running' ? 'success' : ( $state === 'stopped' ? 'warning' : 'error' ), $text );
}

/**
 * Render a status array for a person to read: a header with the engine and
 * its state, the addresses to open (full URLs, so a terminal makes them
 * clickable), then the details, paths relative to the installation.
 */
function velocityPrintStatus( eZCLI $cli, array $status, $velocity = null, $full = false )
{
    $rel = function ( $path ) use ( $velocity )
    {
        return $velocity !== null ? $velocity->relativePath( $path ) : (string)$path;
    };
    $row = function ( $label, $value ) use ( $cli )
    {
        $cli->output( sprintf( '    %-10s %s', $label, $value ) );
    };

    $cli->output( '' );
    if ( $velocity !== null )
    {
        $name = $velocity->engineName() . '  ' . $velocity->role() . ( $velocity->isDefault() ? ', default' : '' );
        $state = velocityStyledState( $cli, $status );
        $dot = !$status['running'] ? '○' : $cli->stylize( velocityState( $status ) === 'running' ? 'success' : 'error', '●' );
        $cli->output( '  ' . $dot . ' ' . $cli->stylize( 'emphasize', $name ) . '   ' . $state );
    }
    else
        $cli->output( '  ' . velocityState( $status ) );

    if ( $velocity !== null && !$status['running'] && !$full )
    {
        // A stopped server: where it will answer, and how to start it.
        $row( 'Site', $cli->stylize( 'link', $velocity->urls()[0][1] ) );
        $row( '', 'start: exp:velocity start --engine=' . $velocity->engineName() );
    }
    elseif ( $velocity !== null )
    {
        // $full (status --all): a stopped server with every address it will
        // answer at, so all of them are seen at once.
        if ( !$status['running'] )
            $row( '', 'not running -- start: exp:velocity start --engine=' . $velocity->engineName() );
        // Every address of this server: each site reached by a path, the
        // backend pages, and the server's own pages -- on plain HTTP, with the
        // HTTPS address beside each when it serves TLS.
        $http = $https = null;
        $own = array();
        foreach ( $velocity->urls() as $url )
        {
            if ( $url[0] === 'Site' )
                $http = rtrim( $url[1], '/' );
            elseif ( $url[0] === 'HTTPS' )
                $https = rtrim( $url[1], '/' );
            else
                $own[] = $url;
        }
        $pages = array();
        $sites = $velocity->sitePaths();
        foreach ( $sites ? $sites : array( array( '/', '' ) ) as $n => $site )
            $pages[] = array( $n === 0 ? ( $sites ? 'Sites' : 'Site' ) : '', $site[0], $site[1] );
        foreach ( $velocity->adminPaths() as $page )
            $pages[] = array( $page[0], $page[1], '' );

        $width = 0;
        foreach ( $pages as $page )
            $width = max( $width, strlen( $http . $page[1] ) );
        foreach ( $pages as $page )
            $row( $page[0], $cli->stylize( 'link', $https !== null ? str_pad( $http . $page[1], $width ) : $http . $page[1] )
                  . ( $https !== null ? '  ' . $cli->stylize( 'link', $https . $page[1] ) : '' )
                  . ( $page[2] !== '' ? '   ' . $page[2] : '' ) );
        foreach ( $own as $url )
            $row( $url[0], $cli->stylize( 'link', $url[1] ) );
    }

    $cli->output( '' );
    if ( $status['running'] )
    {
        $process = $status['processes'] . ' process' . ( $status['processes'] == 1 ? '' : 'es' )
                 . ( $status['parent'] ? ', parent ' . $status['parent'] : '' )
                 . ' · port ' . ( $status['listening'] ? implode( ', ', $status['listening'] ) : 'not listening yet' );
        if ( isset( $status['server'] ) )
            $process .= ' · ' . $status['threads'] . ( $status['server'] === 'php' ? ' workers' : ' threads' );
        $row( 'Process', $process );
        foreach ( array_values( $status['problems'] ?? array() ) as $n => $problem )
            $row( $n === 0 ? 'Problem' : '', $cli->stylize( 'error', '· ' . velocityShortPaths( $problem ) ) );
    }
    if ( isset( $status['server'] ) )
    {
        $row( 'Version', ( $status['version'] !== '' ? $status['version'] : 'binary missing' )
                         . '  (' . $rel( $status['binary'] ) . ', ' . $status['binarySource'] . ')' );
        if ( $status['running'] && $status['admin'] !== 'none' )
        {
            // Caddy writes a socket as unix/<path>; shown as the path it is.
            $admin = strpos( $status['admin'], 'unix/' ) === 0
                   ? velocityShortPaths( substr( $status['admin'], 5 ) ) . ' (unix socket)' : $status['admin'];
            $row( 'Admin API', $admin . ( $status['adminReachable'] ? '' : ' (not answering)' ) );
        }
        $row( $status['server'] === 'php' ? 'Router' : 'Config', $rel( $status['caddyfile'] ) );
    }
    if ( $velocity !== null && $velocity->engineName() === 'php' )
        $row( 'HTTPS', 'none: the built-in server speaks plain HTTP only' );
    elseif ( $velocity !== null && $velocity->engineName() === 'frankenphp' )
    {
        if ( $status['https'] )
            $row( 'HTTPS', ( $status['running'] ? 'on' : 'on at the next start' ) . ', port ' . $velocity->configuredHttpsPort() . ' · '
                . ( !empty( $status['selfSigned'] )
                    ? 'self-signed certificate ' . velocityShortPaths( $status['certificate'] ) . ' (a browser warns once)'
                    : 'certificate ' . velocityShortPaths( (string)$status['certificate'] ) ) );
        elseif ( $status['running'] && $velocity->httpsEnabled() )
            // The settings have it on; this server was started without.
            $row( 'HTTPS', 'off for this run (started with --no-https, or no certificate could be made);'
                . ' the next start serves port ' . $velocity->configuredHttpsPort() );
        else
            $row( 'HTTPS', 'off; port ' . $velocity->configuredHttpsPort() . ' with start --https, or [FrankenPHPSettings] HTTPS=enabled'
                . ' (the default; self-signed unless [HTTPSSettings] Certificate and Key)' );
    }
    elseif ( $velocity !== null )
        $row( 'HTTPS', $status['https'] ? 'on, port ' . $velocity->configuredHttpsPort()
            : 'off; port ' . $velocity->configuredHttpsPort() . ' once [HTTPSSettings] Enabled=true with Certificate and Key' );
    else
        $row( 'HTTPS', $status['https'] ? 'on' : 'off' );
    // Command-line PHP has APCu off unless asked; say what this server gets and
    // why, rather than letting the HTTP and query caches fall back unseen.
    // FrankenPHP is not command-line PHP, so its SAPI decides there.
    if ( $velocity !== null && $velocity->engineName() === 'qbix' && method_exists( $velocity, 'apcuSummary' ) )
        $row( 'APCu', $velocity->apcuSummary() );
    $requestLogs = $velocity !== null ? $velocity->requestLogs() : array( 'access' => null, 'error' => null );
    if ( $requestLogs['access'] !== null || $requestLogs['error'] !== null )
    {
        if ( $requestLogs['access'] !== null )
            $row( 'Access', $rel( $requestLogs['access'] ) );
        if ( $requestLogs['error'] !== null )
            $row( 'Errors', $rel( $requestLogs['error'] ) );
        $row( 'Console', $rel( $status['log'] ) );
    }
    else
        $row( 'Log', $rel( $status['log'] ) );

    $notes = $status['notes'] ?? array();
    foreach ( array_values( $notes ) as $n => $note )
        $row( $n === 0 ? 'Not used' : '', '· ' . velocityShortPaths( $note ) );
}

/**
 * One line per engine for `status --all`, before the details of those that
 * run: engine, role, state and the address to open.
 */
function velocityPrintOverview( eZCLI $cli, array $engines )
{
    $cli->output( '' );
    $cli->output( sprintf( '    %-11s %-24s %-8s %s', 'Engine', 'Role', 'State', 'URL' ) );
    foreach ( $engines as $engine )
    {
        list( $velocity, $status ) = $engine;
        $role = $velocity->role() . ( $velocity->isDefault() ? ', default' : '' );
        // The site's addresses: plain HTTP, and HTTPS beside it when it is on
        // -- the overview is all start --all prints, so it has to say so.
        $addresses = array();
        foreach ( $velocity->urls() as $url )
            if ( $url[0] === 'Site' || $url[0] === 'HTTPS' )
                $addresses[] = $cli->stylize( 'link', $url[1] );
        $cli->output( '  ' . ( !$status['running'] ? '○' : $cli->stylize( velocityState( $status ) === 'running' ? 'success' : 'error', '●' ) ) . ' '
            . sprintf( '%-11s %-24s ', $velocity->engineName(), $role )
            . velocityStyledState( $cli, $status, 8 ) . ' '
            . implode( '  ', $addresses ) );
    }
    $running = array();
    foreach ( $engines as $engine )
        if ( $engine[1]['running'] )
            $running[] = $engine[0]->engineName();
    if ( $running )
    {
        $commands = array();
        foreach ( $running as $name )
            $commands[] = 'exp:velocity stop --engine=' . $name;
        if ( count( $running ) > 1 )
            $commands[] = 'exp:velocity stop --all';
        $cli->output( '' );
        foreach ( $commands as $n => $command )
            $cli->output( sprintf( '    %-10s %s', $n === 0 ? 'Stop' : '', $command ) );
    }
}

/**
 * Print a settings listing for a person to read.
 */
/**
 * Report the result of a command that writes: as JSON, or one line; a dry run ends with
 * "PASS: ... (dry run, nothing changed; --apply writes)".
 *
 * @param eZCLI $cli
 * @param array $result ok, message
 * @param bool $asJson
 * @param bool $dryRun
 * @param bool $jsonDone the JSON was printed already
 */
function velocityReportWrite( eZCLI $cli, array $result, $asJson, $dryRun, $jsonDone = false )
{
    if ( $asJson )
    {
        if ( !$jsonDone )
            $cli->output( json_encode( $result + array( 'dry_run' => (bool)$dryRun ), JSON_UNESCAPED_SLASHES ) );
        return;
    }
    if ( empty( $result['ok'] ) )
        $cli->error( 'velocity: ' . $result['message'] );
    else if ( $dryRun )
        $cli->output( 'PASS: velocity: ' . $result['message'] . ' (dry run, nothing changed; --apply writes)' );
    else
        $cli->output( $cli->stylize( 'emphasize', 'velocity: ' . $result['message'] ) );
}

function velocityPrintConfig( eZCLI $cli, array $rows )
{
    $block = null;
    foreach ( $rows as $row )
    {
        if ( $row['block'] !== $block )
        {
            $block = $row['block'];
            $cli->output( '' );
            $cli->output( '  [' . $block . ']' );
        }
        // Say which values this installation chose. Without that the listing
        // reads as though every line were deliberate, when most are defaults.
        $mark = $row['overridden'] ? ' *' : '  ';
        $cli->output( sprintf( '  %s %-26s %s',
            $mark, $row['variable'], $row['value'] === '' ? "''" : $row['value'] ) );
    }
    $cli->output( '' );
    $cli->output( '  * set by this installation; everything else is the packaged default' );
}
}

namespace Exponential\Command\Kernel
{

class Velocity extends \Exponential\Runnable\Command
{
    public function run()
    {
        // the script's variables were globals; functions of the script read them with "global"
        foreach ( array( 'a', 'action', 'actions', 'allOk', 'apply', 'args', 'dryRun', 'writers', 'asJson', 'assets', 'block', 'cli', 'config', 'deploy', 'deployOnly', 'e', 'engine', 'engineList', 'engineName', 'info', 'installOptions', 'keep', 'line', 'lists', 'name', 'options', 'overview', 'ownFlags', 'pair', 'path', 'paths', 'printer', 'report', 'result', 'rows', 'script', 'shown', 'status', 'value', 'variable', 'velocity', 'velocityArgs', 'velocityArgv', 'velocityExtArgs', 'velocityExtAt', 'velocityTail', 'verb', 'verbs', 'what', 'where' ) as $__name )
            ${$__name} = &$GLOBALS[$__name];
        unset( $__name );

        $cli = $this->cli();
        $script = $this->script( array( 'description' => (
            "Exponential Velocity - control the bundled application server\n\n" .
            "Commands:\n" .
            "  status     what it is doing (the default); running only when it answers a request,\n" .
            "             else not answering, with the problems it finds (exit 1)\n" .
            "  start      start it\n" .
            "  stop       ask it to stop, and wait; every process of this installation, not only\n" .
            "             the pid files' (qbix: SIGKILL after [ControlSettings] StopTimeout)\n" .
            "             (it stays stopped: the watchdog does not start it again until start)\n" .
            "  graceful   re-exec without dropping the listening socket\n" .
            "  restart    stop, then start; succeeds only when a new parent answers (qbix),\n" .
            "             and finishes a restart that was interrupted. Runs detached (own\n" .
            "             session, and a systemd scope vc-restart-<ts> as root), so a caller\n" .
            "             killed half-way does not leave the server down\n" .
            "             (the engine archive is rebuilt first only when a file in kernel/,\n" .
            "              lib/ or autoload/ was added, removed or changed; --rebuild-phar: always)\n" .
            "  deploy     everything a PHP code change needs, in order, PASS/FAIL per step:\n" .
            "             extension autoloads, INI + template + template-override + translation\n" .
            "             + design_base caches, PHP-FPM (waits for OPcache to revalidate, or reloads\n" .
            "             [DeploySettings] PhpFpmService), restart Velocity, and only then the content,\n" .
            "             exphttpcache, template-block and response caches, the help content cache of each\n" .
            "             siteaccess that shows the help (exp:help:content cache), then warm-up requests\n" .
            "             ([DeploySettings] WarmUpURL[]). Stops at the first step that fails.\n" .
            "             A cache is cleared only when what it holds can have changed since the last deploy\n" .
            "             that passed (files below design/, settings/, translations and the template engines'\n" .
            "             code, by modification time): a deploy of PHP classes keeps the INI caches and the\n" .
            "             caches of rendered output (content, exphttpcache, template-block, response cache).\n" .
            "             --dry-run says for each cache why it is cleared or kept.\n" .
            "             --kernel (kernel autoloads too)  --no-autoload  --no-fpm  --fpm-reload  --no-velocity\n" .
            "             --rebuild-phar  --packer (packed scripts + styles, with template-block)\n" .
            "             --assets-only [--purge-host=<host>]: style sheets, scripts, images, fonts only: packed files\n" .
            "             and template-block, then an edge purge of the changed design files; nothing else\n" .
            "             --clear-content (the caches of rendered output anyway)  --all-caches (every cache)\n" .
            "             --caches=content,template-block (these caches too: the list of a migration run)\n" .
            "             --migrate (run the pending migrations after the caches of settings and templates,\n" .
            "              before PHP-FPM and Velocity: [DeploySettings] Migrate)  --no-migrate\n" .
            "             --dry-run (print the steps, do nothing)  --json\n" .
            "  kill       stop without asking, for a wedged worker\n" .
            "  command    print the command line it would run, and exit\n" .
            "             (--keep-global=Name[,Name] appends globals to keep between\n" .
            "              requests, after the built-in defaults; also on start/restart)\n" .
            "  config     read and write the settings it runs on (set, unset: --apply)\n" .
            "  cache      cache clear --apply: re-render every cached page on its next request\n" .
            "             (after a template or stylesheet change; no restart needed)\n" .
            "             cache stats: where it is, how much it holds, when it was cleared\n" .
            "             (every other cache of the installation: exp:cache --help)\n" .
            "  layout    the configuration tree and every file the server uses\n" .
            "  site|conf|mod enable|disable <name>   as a2ensite/a2enconf/a2enmod do\n" .
            "  ctl        the engine's qbixctl with this installation's tree, site and pid file:\n" .
            "             ctl status | ctl configtest | ctl layout | ctl ensite NAME ...\n" .
            "             (frankenphp: ctl caddyfile | validate | adapt | version | list-modules)\n" .
            "  ssl        the certificates it serves (qbix only): ssl show [host...] (--json)\n" .
            "             ssl renew [host...]; the running server picks a renewal up within\n" .
            "             a minute, no restart\n" .
            "  ext        the PHP extensions the server provides (see below)\n" .
            "  watchdog   the safety net (off until installed): starts the engine again when it\n" .
            "             is down, unless stopped on purpose or a restart is under way\n" .
            "             watchdog run (one check now) | status | install (systemd timer,\n" .
            "             root) | remove; log in var/log/velocity-watchdog.log\n" .
            "  install    put the engine's binary in place (frankenphp: download the pinned\n" .
            "             release and verify its SHA-256; --force, --from=<file>, --check,\n" .
            "             --trust-github-digest; qbix: nothing to do)\n\n" .
            "Engines ([ServerSettings] Engine is the default; --engine=<name>[,<name>] or --all\n" .
            "for start, stop, restart, graceful, kill and status reach the others):\n" .
            "  php         PHP's built-in web server: development, always works (shipped default)\n" .
            "  qbix        Velocity's own server: recommended for every stage, development to production\n" .
            "  frankenphp  FrankenPHP (Caddy with PHP built in): production-ready alternative\n" .
            "  Each has its own port, pid file and logs, so they can run side by side.\n\n" .
            "Configuration tree (Debian Apache style, /etc/vc or /etc/qbix):\n" .
            "  layout                               show it: vc.conf, ports.conf, envvars,\n" .
            "                                       sites/conf/mods-available and -enabled\n" .
            "  layout migrate --apply               write it from these settings now\n" .
            "  site enable|disable <name> --apply   link or unlink sites-enabled/<name>.conf\n" .
            "  conf enable|disable <name> --apply   link or unlink conf-enabled/<name>.conf\n" .
            "  mod enable|disable <name> --apply    link or unlink mods-enabled/<name>.conf\n\n" .
            "What writes (config set|unset, cache clear, layout migrate, site|conf|mod enable|disable,\n" .
            "ssl renew, watchdog install|remove, install) is a dry run unless --apply is given: it says\n" .
            "what it would change and changes nothing. --dry-run means the same; both together are a\n" .
            "usage error (exit 2). start, stop, graceful, restart, kill, status, watchdog run and deploy\n" .
            "run as before (deploy --dry-run prints its steps).\n\n" .
            "PHP extensions (the standard set this server provides):\n" .
            "  ext check [--variant=standard]        what this PHP is missing, with the fix\n" .
            "  ext list|plan [--variant --php --platform --format]  what a build carries\n" .
            "  ext install-hint <ext...>            the install command for this OS\n" .
            "  ext build --variant --php [--dry-run] build a static binary with spc\n\n" .
            "Configuration:\n" .
            "  config list [Block]                  every setting, and which are overridden\n" .
            "  config get <Block> <Variable>        one value\n" .
            "  config set <Block> <Variable> <v>    write it to this installation (with --apply)\n" .
            "  config unset <Block> <Variable>      return it to the packaged value (with --apply)\n" .
            "  config paths                         which file is which\n\n" .
            "Through the console:\n" .
            "  ./bin/php/console exp:velocity status --allow-root-user\n" .
            "  ./bin/php/console exp:velocity restart --allow-root-user\n" .
            "  ./bin/php/console exp:velocity deploy --allow-root-user   (after a PHP change)\n" .
            "  ./bin/php/console exp:velocity deploy --dry-run --allow-root-user\n" .
            "  ./bin/php/console exp:velocity cache clear --allow-root-user           (dry run)\n" .
            "  ./bin/php/console exp:velocity cache clear --apply --allow-root-user   (clears it)\n" .
            "  ./bin/php/console exp:vc status --allow-root-user   (exp:vc is shorthand for exp:velocity)\n\n" .
            "Directly:\n" .
            "  php bin/php/velocity.php start --allow-root-user\n" .
            "  php bin/php/velocity.php status --json --allow-root-user\n\n" .
            "Settings come from velocity.ini; override per installation in\n" .
            "settings/override/velocity.ini.append.php." ),
            'use-session' => false,
            'use-modules' => false,
            'use-extensions' => true ) );

        $script->startup();

        // ext passes its own options (--variant, --php, --platform, --format, ...) to
        // the engine's qbixctl ext:* commands. They are not this script's, and eZCLI
        // would refuse them, so they are set aside before the options are read.
        $velocityExtArgs = array();
        $velocityArgv = array_slice( $_SERVER['argv'], 1 );
        $velocityExtAt = array_search( 'ext', $velocityArgv, true );
        if ( $velocityExtAt !== false )
        {
            $ownFlags = array( '--allow-root-user', '--json', '--no-colors', '--colors', '--quiet', '--verbose', '--debug', '--help' );
            $keep = array_slice( $velocityArgv, 0, $velocityExtAt + 1 );
            foreach ( array_slice( $velocityArgv, $velocityExtAt + 1 ) as $a )
            {
                if ( in_array( $a, $ownFlags, true ) || strncmp( $a, '--siteaccess', 12 ) === 0 )
                    $keep[] = $a;
                else
                    $velocityExtArgs[] = $a;
            }
            $velocityArgv = $keep;
        }

        // GNU and BSD spellings alike (--name V, -name=V, -name, --no-name, --), as the
        // engine's own console takes them; eZCLI reads only --name=V and --name. Names
        // that take a value: this script's and eZScript's standard ones.
        list( $velocityArgs, $velocityTail ) = \expVelocity::normalizeCliArguments(
            $velocityArgv,
            array( 'keep-global', 'siteaccess', 'login', 'password', 'engine', 'from', 'purge-host' ),
            array( 'json', 'help', 'quiet', 'verbose', 'colors', 'no-colors', 'logfiles', 'no-logfiles',
                   'allow-root-user', 'debug', 'force', 'check', 'trust-github-digest', 'all',
                   'rebuild-phar', 'kernel', 'apply', 'dry-run', 'no-fpm', 'fpm-reload', 'no-velocity', 'no-autoload', 'packer', 'assets-only' ) );

        $options = $this->options( '[json][keep-global:][engine:][from:][force][check][trust-github-digest][all][https][no-https][rebuild-phar][kernel][apply][dry-run][no-fpm][fpm-reload][no-velocity][no-autoload][packer][assets-only][purge-host:][clear-content][all-caches][caches:][migrate][no-migrate]', '[command]',
            array( 'json' => 'Report as JSON, for a caller that is not a person',
                   'keep-global' => 'More globals to keep between requests (comma-separated), appended to the '
                                  . 'built-in defaults and velocity.ini KeepGlobals[]; for start, restart and command',
                   'engine' => 'php, frankenphp or qbix -- or several, comma-separated -- for this command only, '
                             . 'instead of [ServerSettings] Engine',
                   'all' => 'start, stop, restart, graceful, kill or status every engine, one after the other',
                   'from' => 'install: take the binary from this file instead of downloading it (still verified)',
                   'force' => 'install: download again even if the binary is already there',
                   'check' => 'install: re-hash the installed binary against its SHA-256',
                   'trust-github-digest' => 'install: with no Sha256 pinned for the version, accept the digest '
                                          . 'GitHub publishes for the release',
                   'rebuild-phar' => 'start, restart, graceful, deploy: rebuild the engine archive even when it is current',
                   'kernel' => 'deploy: regenerate the kernel autoload array too (kernel/ and lib/ only)',
                   'apply' => 'config set|unset, cache clear, layout migrate, site|conf|mod, ssl renew, watchdog install|remove, '
                            . 'install: make the change (without it they are a dry run that changes nothing)',
                   'dry-run' => 'the default of the commands that write (kept for scripts that pass it); deploy: print the '
                              . 'steps and what each would do, and do nothing',
                   'no-fpm' => 'deploy: leave PHP-FPM alone (no reload, no wait)',
                   'fpm-reload' => 'deploy: reload PHP-FPM even when its OPcache revalidates the files (php.ini or pool changed, files renamed)',
                   'no-velocity' => 'deploy: do not restart Velocity, nor the other Velocity servers serving this installation',
                   'no-autoload' => 'deploy: do not regenerate autoload arrays',
                   'packer' => 'deploy: clear the packed scripts and styles too (ezjscore-packer, first, before the caches that name them)',
                   'assets-only' => 'deploy: style sheets, scripts, images or fonts only: the packed files (older than the grace period) and template-block caches, and an edge purge of the changed design files; no restart and no clear of the content, exphttpcache or response caches',
                   'purge-host' => 'deploy --assets-only: the host whose changed design files are purged at the edge (default: the host of SiteURL)',
                   'clear-content' => 'deploy: clear the content, exphttpcache, template-block and response caches even when no template, design file, setting or translation changed',
                   'all-caches' => 'deploy: clear every cache, whatever changed since the last deploy',
                   'caches' => 'deploy: clear these caches too, whatever changed (ids or tags of ezcache, comma-separated: the list a migration run reports)',
                   'migrate' => 'deploy: run the pending migrations (exp:migration:migrate --apply) before PHP-FPM and Velocity run the new code, whatever [DeploySettings] Migrate says',
                   'no-migrate' => 'deploy: do not run the pending migrations, whatever [DeploySettings] Migrate says' ),
            $velocityArgs );
        // After "--": plain arguments, never read as options here.
        $options['arguments'] = array_merge( $options['arguments'], $velocityTail );

        // The commands that write are a dry run unless --apply; both flags are a usage error, before anything is read
        // or written.
        $apply = self::applyRequested( $options );
        if ( $apply === null )
        {
            $cli->error( 'FAIL: --apply and --dry-run exclude each other; without --apply the script changes nothing' );
            $script->shutdown( 2 );
        }
        $dryRun = !$apply;
        $script->initialize();

        $verbs = array( 'start', 'stop', 'graceful', 'restart', 'kill', 'status', 'deploy',
                        'command', 'config', 'cache', 'layout', 'site', 'conf', 'mod', 'ctl', 'ssl', 'ext', 'install', 'watchdog' );
        $verb = isset( $options['arguments'][0] ) ? strtolower( trim( $options['arguments'][0] ) ) : 'status';

        if ( !in_array( $verb, $verbs, true ) )
        {
            $cli->error( "Unknown command '$verb'. Try one of: " . implode( ', ', $verbs ) );
            $script->shutdown( 1 );
        }

        // Which engines this command is for: --all, a list in --engine, or one.
        $engineList = !empty( $options['all'] ) ? \expVelocity::engines()
                    : array_values( array_filter( array_map( 'trim', explode( ',', (string)( $options['engine'] ?? '' ) ) ) ) );
        try
        {
            $velocity = \expVelocity::create( 'velocity.ini', count( $engineList ) === 1 ? $engineList[0] : null );
            foreach ( $engineList as $engineName )
                \expVelocity::create( 'velocity.ini', $engineName );
        }
        catch ( \InvalidArgumentException $e )
        {
            $cli->error( 'velocity: ' . $e->getMessage() );
            $script->shutdown( 1 );
        }
        $asJson = !empty( $options['json'] );
        if ( !empty( $options['keep-global'] ) )
            $velocity->appendKeepGlobals( $options['keep-global'] );

        // --https: TLS for this start, with a self-signed certificate unless
        // [HTTPSSettings] names one. The frankenphp engine's; with --all it reaches
        // that engine and leaves the others as they are.
        if ( !empty( $options['https'] ) && !empty( $options['no-https'] ) )
        {
            $cli->error( 'velocity: --https and --no-https contradict each other' );
            $script->shutdown( 1 );
        }
        if ( !empty( $options['no-https'] ) )
        {
            if ( !in_array( $verb, array( 'start', 'restart', 'graceful' ), true ) )
            {
                $cli->error( 'velocity: --no-https goes with start, restart and graceful' );
                $script->shutdown( 1 );
            }
            if ( method_exists( $velocity, 'withoutHttps' ) )
                $velocity->withoutHttps();
        }
        if ( !empty( $options['https'] ) )
        {
            if ( !in_array( $verb, array( 'start', 'restart', 'graceful' ), true ) )
            {
                $cli->error( 'velocity: --https goes with start, restart and graceful' );
                $script->shutdown( 1 );
            }
            if ( count( $engineList ) <= 1 && !method_exists( $velocity, 'forceHttps' ) )
            {
                $cli->error( 'velocity: --https is the frankenphp engine\'s (--engine=frankenphp); '
                             . ( $velocity->engineName() === 'php' ? 'the built-in server has no TLS'
                                 : 'the ' . $velocity->engineName() . ' engine uses [HTTPSSettings] Enabled with Certificate and Key' ) );
                $script->shutdown( 1 );
            }
            if ( method_exists( $velocity, 'forceHttps' ) )
                $velocity->forceHttps();
        }

        // --rebuild-phar: the engine archive is rebuilt at this start even when it
        // already carries exactly the files on disk.
        if ( !empty( $options['rebuild-phar'] ) )
        {
            if ( !in_array( $verb, array( 'start', 'restart', 'graceful', 'deploy' ), true ) )
            {
                $cli->error( 'velocity: --rebuild-phar goes with start, restart, graceful and deploy' );
                $script->shutdown( 1 );
            }
            $velocity->forceEngineRebuild();
        }
        $writers = array( 'config', 'cache', 'layout', 'site', 'conf', 'mod', 'ssl', 'watchdog', 'install', 'deploy' );
        if ( !empty( $options['dry-run'] ) && !in_array( $verb, $writers, true ) )
        {
            $cli->error( 'velocity: --dry-run goes with deploy and the commands that write (' . implode( ', ', $writers ) . ')' );
            $script->shutdown( 1 );
        }
        foreach ( array( 'kernel', 'no-fpm', 'fpm-reload', 'no-velocity', 'no-autoload', 'clear-content', 'all-caches', 'caches', 'migrate', 'no-migrate', 'assets-only', 'purge-host' ) as $deployOnly )
        {
            if ( !empty( $options[$deployOnly] ) && $verb !== 'deploy' )
            {
                $cli->error( 'velocity: --' . $deployOnly . ' goes with deploy' );
                $script->shutdown( 1 );
            }
        }
        // --assets-only is its own, short run: the options of a full deploy have no meaning with it
        if ( !empty( $options['assets-only'] ) )
        {
            foreach ( array( 'kernel', 'packer', 'rebuild-phar', 'clear-content', 'all-caches', 'caches', 'migrate', 'fpm-reload' ) as $full )
            {
                if ( !empty( $options[$full] ) )
                {
                    $cli->error( 'velocity: --' . $full . ' does not go with --assets-only (run a full deploy)' );
                    $script->shutdown( 1 );
                }
            }
        }
        elseif ( !empty( $options['purge-host'] ) )
        {
            $cli->error( 'velocity: --purge-host goes with deploy --assets-only' );
            $script->shutdown( 1 );
        }

        // restart runs as one detached unit (expVelocityRestartUnit): the stop
        // and the start go on in their own session and scope, so a caller that
        // is killed between them no longer leaves the server down. This process
        // waits and prints what the restart printed, with its exit code.
        $restartTargets = $engineList ? array_map( function ( $name ) { return \expVelocity::create( 'velocity.ini', $name ); }, $engineList )
                                      : array( $velocity );
        $restartDirs = array_map( function ( $engine ) { return dirname( $engine->pidFile() ); }, $restartTargets );
        if ( $verb === 'restart' && \expVelocityRestartUnit::enabled(
                 \eZINI::instance( 'velocity.ini' )->hasVariable( 'ControlSettings', 'DetachedRestart' )
                 ? \eZINI::instance( 'velocity.ini' )->variable( 'ControlSettings', 'DetachedRestart' ) : 'enabled' ) )
        {
            $unit = new \expVelocityRestartUnit( $restartDirs[0] );
            $outcome = $unit->delegate( realpath( $_SERVER['argv'][0] ) ?: $_SERVER['argv'][0], array_slice( $_SERVER['argv'], 1 ), $restartDirs );
            if ( $outcome !== null )
            {
                fwrite( STDOUT, $outcome[1] );
                $script->shutdown( $outcome[0] );
            }
            // Could not be detached: restarted here, as before.
        }
        if ( $verb === 'restart' )
            \expVelocityRestartUnit::beginChild( $restartDirs, 'restart' );

        // An explicit stop or kill keeps the server down (the watchdog leaves
        // it alone); start, restart and graceful lift that.
        if ( in_array( $verb, array( 'stop', 'kill', 'start', 'restart', 'graceful' ), true ) )
            foreach ( $restartTargets as $engine )
            {
                $markers = \expVelocityMarkers::forVelocity( $engine );
                if ( in_array( $verb, array( 'stop', 'kill' ), true ) )
                    $markers->markStopped( $verb );
                else
                {
                    $markers->clear( \expVelocityMarkers::STOPPED );
                    $markers->clearStaleRestart();
                }
            }

        // Several engines: the same verb for each, one after the other. One that
        // fails does not stop the rest; the exit code says whether all succeeded.
        if ( count( $engineList ) > 1 )
        {
            if ( !in_array( $verb, array( 'start', 'stop', 'restart', 'graceful', 'kill', 'status' ), true ) )
            {
                $cli->error( "velocity: --all and several engines work with start, stop, restart, graceful, kill and status, not $verb" );
                $script->shutdown( 1 );
            }
            $allOk = true;
            $report = array();
            $overview = array();
            foreach ( $engineList as $engineName )
            {
                $engine = \expVelocity::create( 'velocity.ini', $engineName );
                if ( !empty( $options['keep-global'] ) )
                    $engine->appendKeepGlobals( $options['keep-global'] );
                if ( !empty( $options['https'] ) && method_exists( $engine, 'forceHttps' ) )
                    $engine->forceHttps();
                if ( !empty( $options['rebuild-phar'] ) )
                    $engine->forceEngineRebuild();
                if ( !empty( $options['no-https'] ) && method_exists( $engine, 'withoutHttps' ) )
                    $engine->withoutHttps();
                if ( $verb === 'status' )
                {
                    $status = $engine->status();
                    $report[$engineName] = array( 'ok' => true, 'role' => $engine->role(),
                                                  'default' => $engine->isDefault(), 'data' => $status );
                    $overview[] = array( $engine, $status );
                    continue;
                }
                $result = $engine->$verb();
                // For every engine at once, one that is already running is where
                // start was meant to take it, not a failure.
                if ( $verb === 'start' && !$result['ok'] && $result['message'] === 'already running' )
                    $result['ok'] = true;
                $allOk = $allOk && $result['ok'];
                $report[$engineName] = $result + array( 'role' => $engine->role(), 'default' => $engine->isDefault() );
                if ( !$asJson )
                {
                    $line = 'velocity ' . $engineName . ': ' . velocityShortPaths( $result['message'] );
                    $result['ok'] ? $cli->output( $cli->stylize( 'emphasize', $line ) ) : $cli->error( $line );
                }
            }
            if ( $asJson )
                $cli->output( json_encode( array( 'ok' => $allOk, 'data' => $report ) ) );
            elseif ( $overview )
            {
                // An overview of all, then the complete status of each -- stopped
                // ones included, with the addresses they will answer at.
                velocityPrintOverview( $cli, $overview );
                foreach ( $overview as $engine )
                    velocityPrintStatus( $cli, $engine[1], $engine[0], true );
                $cli->output( '' );
            }
            elseif ( in_array( $verb, array( 'start', 'restart', 'graceful' ), true ) )
            {
                // What status --all shows, straight away: the overview and the
                // complete status of every engine, every address included.
                $overview = array();
                foreach ( \expVelocity::engines() as $engineName )
                {
                    $engine = \expVelocity::create( 'velocity.ini', $engineName );
                    $overview[] = array( $engine, $engine->status() );
                }
                velocityPrintOverview( $cli, $overview );
                foreach ( $overview as $engine )
                    velocityPrintStatus( $cli, $engine[1], $engine[0], true );
                $cli->output( '' );
            }
            if ( $verb === 'restart' )
                \expVelocityRestartUnit::childDone( $allOk );
            $script->shutdown( $allOk ? 0 : 1 );
        }

        switch ( $verb )
        {
            case 'config':
            {
                $config = new \expVelocityConfig();
                $action = isset( $options['arguments'][1] )
                    ? strtolower( trim( $options['arguments'][1] ) ) : 'list';
                $block = $options['arguments'][2] ?? null;
                $variable = $options['arguments'][3] ?? null;
                $value = $options['arguments'][4] ?? null;

                if ( $action === 'paths' )
                {
                    $paths = $config->paths();
                    if ( $asJson )
                        $cli->output( json_encode( array( 'ok' => true, 'data' => $paths ) ) );
                    else
                    {
                        $cli->output( '' );
                        foreach ( $paths as $what => $where )
                            $cli->output( sprintf( '  %-38s %s', $what, $where ) );
                        $cli->output( '' );
                    }
                    $script->shutdown( 0 );
                }

                if ( $action === 'list' )
                {
                    // `config list Block` reads better than requiring a flag, so the
                    // third argument is the block when there is one.
                    $rows = $config->listAll( $block );
                    if ( $asJson )
                        $cli->output( json_encode( array( 'ok' => true, 'data' => $rows ) ) );
                    else if ( !$rows )
                        $cli->error( 'velocity: no settings found'
                            . ( $block ? " in [$block]" : '' ) );
                    else
                        velocityPrintConfig( $cli, $rows );
                    $script->shutdown( $rows ? 0 : 1 );
                }

                if ( $block === null || $variable === null )
                {
                    $cli->error( "velocity: $action needs a block and a variable, "
                        . 'for example: config get ServerSettings Port' );
                    $script->shutdown( 1 );
                }

                if ( $action === 'get' )
                {
                    $result = $config->get( $block, $variable );
                    if ( $asJson )
                        $cli->output( json_encode( $result ) );
                    else if ( empty( $result['ok'] ) )
                        $cli->error( 'velocity: ' . $result['message'] );
                    else
                        $cli->output( $result['value'] );
                    $script->shutdown( empty( $result['ok'] ) ? 1 : 0 );
                }

                if ( $action === 'set' )
                {
                    if ( $value === null )
                    {
                        $cli->error( 'velocity: set needs a value, '
                            . 'for example: config set ServerSettings Port 8088' );
                        $script->shutdown( 1 );
                    }
                    $result = $config->planSet( $block, $variable, $value );
                    if ( !$dryRun && !empty( $result['ok'] ) )
                        $result = $config->set( $block, $variable, $value );
                }
                else if ( $action === 'unset' )
                {
                    $result = $config->planUnset( $block, $variable );
                    if ( !$dryRun && !empty( $result['ok'] ) )
                        $result = $config->unsetVariable( $block, $variable );
                }
                else
                {
                    $cli->error( "velocity: unknown config action '$action'. "
                        . 'Try list, get, set, unset or paths.' );
                    $script->shutdown( 1 );
                }

                if ( !$dryRun && !empty( $result['ok'] ) )
                {
                    // Check what was stored
                    $now = $config->get( $block, $variable );
                    if ( $action === 'set' && ( empty( $now['ok'] ) || (string)$now['value'] !== (string)$value ) )
                        $result = array( 'ok' => false, 'message' => "[$block] $variable does not read '$value' after writing it" );
                    if ( $action === 'unset' && !empty( $now['overridden'] ) )
                        $result = array( 'ok' => false, 'message' => "[$block] $variable is still overridden after removing it" );
                }
                velocityReportWrite( $cli, $result, $asJson, $dryRun );
                $script->shutdown( empty( $result['ok'] ) ? 1 : 0 );
            }
            break;

            case 'ctl':
                // The engine's own control (qbixctl), with this installation's
                // configuration tree, site file and pid file filled in. Word forms
                // (configtest, layout) rather than -t / -S: single-dash flags are
                // this script's own options.
                $script->shutdown( $velocity->ctl( array_slice( $options['arguments'], 1 ) ) );
                break;

            case 'ssl':
            {
                if ( !$velocity->supports( 'ssl' ) )
                {
                    $cli->error( 'velocity: ssl is for the qbix engine; the ' . $velocity->engineName()
                        . ' engine takes its certificate from [HTTPSSettings] (graceful after replacing it)' );
                    $script->shutdown( 1 );
                }
                // The engine's ssl:show and ssl:renew, with this installation's tree
                // filled in. A renewal is picked up by the running server within its
                // watch interval (a minute), with no restart.
                $action = isset( $options['arguments'][1] ) ? strtolower( trim( $options['arguments'][1] ) ) : 'show';
                if ( !in_array( $action, array( 'show', 'renew' ), true ) )
                {
                    $cli->error( "Usage: ssl show|renew [host...]" );
                    $script->shutdown( 1 );
                }
                $args = array_merge( array( 'ssl:' . $action ), array_slice( $options['arguments'], 2 ) );
                if ( $asJson && $action === 'show' )
                    $args[] = '--json';
                if ( $action === 'renew' && $dryRun )
                {
                    // What a renewal would replace: the certificates as they are now (ssl:show only reads)
                    $cli->output( 'velocity: ssl renew would renew the certificates of '
                                  . ( count( $options['arguments'] ) > 2 ? implode( ', ', array_slice( $options['arguments'], 2 ) ) : 'every host' )
                                  . '; they are now:' );
                    $code = $velocity->ctl( array_merge( array( 'ssl:show' ), array_slice( $options['arguments'], 2 ) ) );
                    if ( $code === 0 )
                        $cli->output( 'PASS: ssl renew (dry run, nothing changed; --apply writes)' );
                    $script->shutdown( $code );
                }
                if ( !$dryRun || $action === 'show' )
                    $script->shutdown( $velocity->ctl( $args ) );
                break;
            }

            case 'ext':
            {
                // The engine's PHP extension baseline -- qbixctl ext:list, check,
                // plan, install-hint and build -- with this installation's tree filled
                // in. Its options go through unchanged (see above).
                $actions = array( 'list', 'check', 'plan', 'install-hint', 'build' );
                $action = $velocityExtArgs ? strtolower( array_shift( $velocityExtArgs ) ) : 'check';
                if ( !in_array( $action, $actions, true ) )
                {
                    $cli->error( "Usage: ext list|check|plan|install-hint|build [options]  (qbixctl ext:<action> --help for each)" );
                    $script->shutdown( 1 );
                }
                $args = array_merge( array( 'ext:' . $action ), $velocityExtArgs );
                if ( $asJson && !preg_grep( '/^--format/', $velocityExtArgs ) )
                    $args[] = '--format=json';
                $script->shutdown( $velocity->ctl( $args ) );
                break;
            }

            case 'cache':
            {
                $action = isset( $options['arguments'][1] ) ? strtolower( trim( $options['arguments'][1] ) ) : '';
                if ( $action !== 'clear' && $action !== 'stats' )
                {
                    $cli->error( "Usage: cache clear|stats   (every other cache: exp:cache --help)" );
                    $script->shutdown( 1 );
                }
                // The same function exp:cache velocity status uses.
                if ( $action === 'stats' )
                {
                    require_once 'kernel/classes/expcachemanager.php';
                    $result = \expCacheManager::velocityCacheStatus();
                }
                else if ( $dryRun )
                {
                    // What clearCache() of this engine would do: the qbix engine touches its generation marker (with
                    // the HTTP cache on, a new HTTP cache generation); the others have no response cache.
                    if ( $velocity->engineName() === 'qbix' )
                        $result = array( 'ok' => true, 'message' => 'cache clear would touch ' . $velocity->cacheDirectory() . '/.generation'
                                         . ( \eZINI::instance( 'httpcache.ini' )->variable( 'HttpCacheSettings', 'Enabled' ) === 'enabled'
                                             ? ' and start a new HTTP cache generation' : '' )
                                         . ': every page stored before now is rendered again on its next request' );
                    else
                        $result = array( 'ok' => true, 'message' => 'cache clear would do nothing: the ' . $velocity->engineName()
                                         . ' engine runs without a response cache' );
                }
                else
                    $result = $velocity->clearCache();
                velocityReportWrite( $cli, $result, $asJson, $dryRun && $action === 'clear' );
                $script->shutdown( $result['ok'] ? 0 : 1 );
            }
            break;

            case 'layout':
            {
                $action = isset( $options['arguments'][1] ) ? strtolower( trim( $options['arguments'][1] ) ) : 'show';
                if ( !$velocity->supports( 'layout' ) && $action !== 'migrate' )
                {
                    // No configuration tree on this engine: the files it uses instead.
                    $assets = $velocity->assets();
                    if ( $asJson )
                    {
                        $cli->output( json_encode( array( 'ok' => true, 'data' => array( 'confDir' => null, 'assets' => $assets ) ) ) );
                        $script->shutdown( 0 );
                    }
                    $cli->output( '  configuration : not used by the ' . $velocity->engineName() . ' engine (generated Caddyfile)' );
                    $cli->output( '' );
                    $cli->output( '  Files the server uses:' );
                    foreach ( $assets as $name => $path )
                        $cli->output( sprintf( '    %-16s %s', $name, $path === null ? '-' : $path ) );
                    $script->shutdown( 0 );
                }
                if ( $action === 'migrate' && $dryRun )
                {
                    if ( !$velocity->supports( 'layout' ) )
                        $result = array( 'ok' => false, 'message' => 'the ' . $velocity->engineName() . ' engine has no configuration tree to migrate' );
                    else
                    {
                        $info = $velocity->layout()->describe();
                        $result = array( 'ok' => true, 'message' => 'layout migrate would write var/tmp/velocity-server.json and bring '
                                         . ( $info['confDir'] ?? '(the configuration tree)' ) . ' up to date for the site ' . $info['site']
                                         . ' (vc.conf, ports.conf, envvars, sites/conf/mods-available and -enabled), as start does',
                                         'data' => array( 'actions' => array() ) );
                    }
                    velocityReportWrite( $cli, $result, $asJson, true );
                    $script->shutdown( $result['ok'] ? 0 : 1 );
                }
                if ( $action === 'migrate' )
                {
                    if ( !$dryRun )
                        $result = $velocity->migrateLayout();
                    if ( $asJson )
                        $cli->output( json_encode( $result ) );
                    else
                    {
                        foreach ( (array)( $result['data']['actions'] ?? array() ) as $line )
                            $cli->output( '  ' . $line );
                        $result['ok'] ? $cli->output( $cli->stylize( 'emphasize', 'velocity: ' . $result['message'] ) )
                                      : $cli->error( 'velocity: ' . $result['message'] );
                    }
                    $script->shutdown( $result['ok'] ? 0 : 1 );
                }
                $info = $velocity->layout()->describe();
                if ( $asJson )
                {
                    $cli->output( json_encode( array( 'ok' => true, 'data' => $info ) ) );
                    $script->shutdown( 0 );
                }
                $cli->output( '  configuration : ' . ( $info['confDir'] ?? 'disabled (single file)' ) );
                $cli->output( '  site          : ' . $info['site'] );
                $cli->output( '  metadata      : ' . $info['stateDir'] );
                foreach ( $info['pairs'] as $pair => $lists )
                    $cli->output( sprintf( '  %-13s : %s', $pair, $lists['available']
                        ? implode( ', ', array_map( function ( $f ) use ( $lists ) {
                              return in_array( $f, $lists['enabled'], true ) ? $f . ' (enabled)' : $f; }, $lists['available'] ) )
                        : 'none' ) );
                $cli->output( '  envvars       : ' . ( $info['envvars'] ? implode( ', ', $info['envvars'] ) : 'none' ) );
                $cli->output( '  site envvars  : ' . ( $info['siteEnvvars'] ? implode( ', ', $info['siteEnvvars'] ) : 'none' ) );
                $cli->output( '  keep globals  : ' . implode( ', ', $velocity->keepGlobals() ) );
                $cli->output( '' );
                $cli->output( '  Files the server uses:' );
                foreach ( $info['assets'] as $name => $path )
                    $cli->output( sprintf( '    %-16s %s', $name, $path === null ? '-' : $path ) );
                $script->shutdown( 0 );
            }
            break;

            case 'site':
            case 'conf':
            case 'mod':
            {
                $action = isset( $options['arguments'][1] ) ? strtolower( trim( $options['arguments'][1] ) ) : '';
                $name = isset( $options['arguments'][2] ) ? trim( $options['arguments'][2] ) : '';
                if ( !in_array( $action, array( 'enable', 'disable' ), true ) || $name === '' )
                {
                    $cli->error( "Usage: $verb enable|disable <name>" );
                    $script->shutdown( 1 );
                }
                if ( !$velocity->supports( 'layout' ) )
                {
                    $cli->error( "velocity: $verb enable|disable works on the /etc/vc tree of the qbix engine; the "
                        . $velocity->engineName() . ' engine takes own directives from [FrankenPHPSettings] SiteInclude' );
                    $script->shutdown( 1 );
                }
                $result = $velocity->layout()->planToggle( $verb, $name, $action === 'enable' );
                if ( !$dryRun && $result['ok'] )
                    $result = $velocity->layout()->toggle( $verb, $name, $action === 'enable' );
                velocityReportWrite( $cli, $result, $asJson, $dryRun );
                $script->shutdown( $result['ok'] ? 0 : 1 );
            }
            break;

            case 'watchdog':
            {
                // The safety net that starts the engine again when it is down and
                // nobody stopped it (expVelocityWatchdog); off until installed.
                $action = isset( $options['arguments'][1] ) ? strtolower( trim( $options['arguments'][1] ) ) : 'status';
                if ( !in_array( $action, array( 'run', 'status', 'install', 'remove' ), true ) )
                {
                    $cli->error( "velocity: watchdog run|status|install|remove, not '$action'" );
                    $script->shutdown( 1 );
                }
                $watchdog = new \expVelocityWatchdog( $velocity );
                $writes = in_array( $action, array( 'install', 'remove' ), true );
                if ( $writes && $dryRun )
                {
                    $result = $watchdog->plan( $action );
                    if ( $asJson )
                        $cli->output( json_encode( $result, JSON_UNESCAPED_SLASHES ) );
                    else
                    {
                        foreach ( $result['actions'] as $line )
                            $cli->output( '  ' . velocityShortPaths( $line ) );
                    }
                    velocityReportWrite( $cli, $result, $asJson, true, true );
                    $script->shutdown( $result['ok'] ? 0 : 1 );
                }
                if ( !$dryRun || !$writes )
                    $result = $watchdog->$action();
                if ( $action === 'run' )
                {
                    // Audit only on action (doc/eng-us/bc/6.0/audit.md): the timer runs this every 45 s, so instead of
                    // system.command.run for every run it records one system.velocity.watchdog.* event when it
                    // started the engine, backed off or skipped, and nothing when the engine was running.
                    $script->setAuditCommandRun( false );
                    \expVelocityWatchdog::audit( $result );
                }
                if ( $action === 'status' )
                    $result = array( 'ok' => true ) + $result;
                if ( $asJson )
                    $cli->output( json_encode( $result, JSON_UNESCAPED_SLASHES ) );
                elseif ( $action === 'status' )
                {
                    foreach ( $result as $name => $value )
                        if ( $name !== 'ok' )
                            $cli->output( sprintf( '  %-15s %s', $name, is_array( $value ) ? json_encode( $value, JSON_UNESCAPED_SLASHES )
                                : ( is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : ( $value === null ? '-' : velocityShortPaths( (string)$value ) ) ) ) );
                }
                else
                {
                    foreach ( $result['actions'] ?? array() as $line )
                        $cli->output( '  ' . velocityShortPaths( $line ) );
                    $line = 'velocity watchdog: ' . ( $action === 'run'
                        ? $result['action'] . ' (' . $result['reason'] . ')' . ( $result['detail'] !== '' ? ': ' . $result['detail'] : '' )
                        : $result['message'] );
                    $result['ok'] ? $cli->output( $cli->stylize( 'emphasize', velocityShortPaths( $line ) ) ) : $cli->error( velocityShortPaths( $line ) );
                }
                $script->shutdown( $result['ok'] ? 0 : 1 );
            }
            break;

            case 'install':
            {
                $installOptions = array(
                    'force' => !empty( $options['force'] ),
                    'from' => !empty( $options['from'] ) ? $options['from'] : null,
                    'check' => !empty( $options['check'] ),
                    'trustGithubDigest' => !empty( $options['trust-github-digest'] ),
                );
                if ( !$asJson )
                    $installOptions['progress'] = function ( $line ) use ( $cli ) { $cli->output( '  ' . $line ); };
                // Only the frankenphp engine downloads and writes a binary; --check only hashes it, and the php and
                // qbix engines have nothing to install. Their install() runs as before.
                $installWrites = method_exists( $velocity, 'installer' ) && empty( $installOptions['check'] );
                if ( $installWrites && $dryRun )
                    $result = $velocity->installer()->plan( $installOptions );
                if ( !$dryRun || !$installWrites )
                    $result = $velocity->install( $installOptions );
                velocityReportWrite( $cli, $result, $asJson, $installWrites && $dryRun );
                $script->shutdown( $result['ok'] ? 0 : 1 );
            }
            break;

            case 'deploy':
            {
                // Every step prints as it finishes, so a long restart is seen to be
                // the restart and not a hang.
                $printer = $asJson ? null : function ( array $step, $number, $count ) use ( $cli )
                {
                    $status = str_pad( $step['status'], 7 );
                    $time = $step['status'] === 'PASS' || $step['status'] === 'FAIL'
                          ? sprintf( '%5.1fs', $step['seconds'] ) : '      ';
                    $line = sprintf( '  [%2d/%d] %s %s  %s', $number, $count, $status, $time, $step['label'] );
                    $detail = $step['status'] === 'DRY' ? $step['command'] . ( $step['message'] !== '' ? '  -- ' . $step['message'] : '' )
                            : $step['message'];
                    if ( $detail !== '' )
                        $line .= ': ' . velocityShortPaths( $detail );
                    $step['status'] === 'FAIL' ? $cli->error( $line ) : $cli->output( $line );
                };
                $deploy = new \expVelocityDeploy( $velocity, array(
                    'kernel'       => !empty( $options['kernel'] ),
                    'autoload'     => empty( $options['no-autoload'] ),
                    'fpm'          => empty( $options['no-fpm'] ),
                    'velocity'     => empty( $options['no-velocity'] ),
                    'dry-run'      => !empty( $options['dry-run'] ),
                    'rebuild-phar' => !empty( $options['rebuild-phar'] ),
                    'packer'       => !empty( $options['packer'] ),
                    'fpm-reload'   => !empty( $options['fpm-reload'] ),
                    'clear-content' => !empty( $options['clear-content'] ),
                    'all-caches'   => !empty( $options['all-caches'] ),
                    'caches'       => isset( $options['caches'] ) ? (string)$options['caches'] : '',
                    'migrate'      => !empty( $options['migrate'] ) ? true : ( !empty( $options['no-migrate'] ) ? false : null ),
                    'engine'       => count( $engineList ) === 1 ? $engineList[0] : '',
                    'assets-only'  => !empty( $options['assets-only'] ),
                    'purge-host'   => isset( $options['purge-host'] ) ? (string)$options['purge-host'] : '',
                ), $printer );
                if ( !$asJson )
                    $cli->output( 'velocity deploy' . ( !empty( $options['dry-run'] ) ? ' --dry-run (nothing is done)' : '' )
                                  . ': ' . \eZSys::rootDir() );
                $result = $deploy->run();
                if ( $asJson )
                    $cli->output( json_encode( $result ) );
                elseif ( $result['ok'] )
                    $cli->output( $cli->stylize( 'emphasize', 'velocity deploy: ' . ( $result['dry-run'] ? 'DRY RUN' : 'PASS' )
                                                                . ', ' . count( $result['steps'] ) . ' steps in ' . $result['seconds'] . 's' ) );
                else
                    $cli->error( 'velocity deploy: FAIL after ' . $result['seconds'] . 's; the steps after the failed one were not run' );
                $script->shutdown( $result['ok'] ? 0 : 1 );
            }
            break;

            case 'command':
                $line = implode( ' ', array_map( 'escapeshellarg', $velocity->command() ) );
                if ( $asJson )
                    $cli->output( json_encode( array( 'ok' => true, 'command' => $velocity->command() ) ) );
                else
                    $cli->output( $line );
                $script->shutdown( 0 );
                break;

            case 'status':
                $status = $velocity->status();
                if ( $asJson )
                    $cli->output( json_encode( array( 'ok' => true, 'data' => $status ) ) );
                elseif ( trim( (string)( $options['engine'] ?? '' ) ) === '' )
                {
                    // Without --engine: every engine, so that one running beside the
                    // default -- left over from a test -- is seen and can be stopped.
                    // The details of each that runs; the default's when none does.
                    $overview = array();
                    foreach ( \expVelocity::engines() as $engineName )
                    {
                        $engine = $engineName === $velocity->engineName() ? $velocity : \expVelocity::create( 'velocity.ini', $engineName );
                        $overview[] = array( $engine, $engine === $velocity ? $status : $engine->status() );
                    }
                    velocityPrintOverview( $cli, $overview );
                    $shown = 0;
                    foreach ( $overview as $engine )
                        if ( $engine[1]['running'] )
                        {
                            velocityPrintStatus( $cli, $engine[1], $engine[0] );
                            ++$shown;
                        }
                    if ( !$shown )
                        velocityPrintStatus( $cli, $status, $velocity );
                    $cli->output( '' );
                }
                else
                {
                    velocityPrintStatus( $cli, $status, $velocity );
                    $cli->output( '' );
                }
                // The default engine's state: what monitoring checks. Running
                // means answering; processes that accept nothing are a failure.
                $script->shutdown( velocityState( $status ) === 'running' ? 0 : 1 );
                break;

            default:
                $result = $velocity->$verb();

                if ( $asJson )
                {
                    $cli->output( json_encode( $result ) );
                    if ( $verb === 'restart' )
                        \expVelocityRestartUnit::childDone( $result['ok'] );
                    $script->shutdown( $result['ok'] ? 0 : 1 );
                    break;
                }

                if ( $result['ok'] )
                    $cli->output( $cli->stylize( 'emphasize', 'velocity: ' . velocityShortPaths( $result['message'] ) ) );
                else
                    $cli->error( 'velocity: ' . velocityShortPaths( $result['message'] ) );

                $status = $velocity->status();
                if ( in_array( $verb, array( 'start', 'restart', 'graceful' ), true ) )
                {
                    // After a start: which engines run now, then all about this one.
                    $overview = array();
                    foreach ( \expVelocity::engines() as $engineName )
                        $overview[] = $engineName === $velocity->engineName()
                                    ? array( $velocity, $status )
                                    : array( $engine = \expVelocity::create( 'velocity.ini', $engineName ), $engine->status() );
                    velocityPrintOverview( $cli, $overview );
                }
                velocityPrintStatus( $cli, $status, $velocity );
                $cli->output( '' );
                if ( $verb === 'restart' )
                    \expVelocityRestartUnit::childDone( $result['ok'] );
                $script->shutdown( $result['ok'] ? 0 : 1 );
        }
    }
}

}
