<?php
/**
 * @description Kickstarter setup runner — runs the eZ Publish/Exponential CMS setup wizard using kickstart.ini and eZStep classes.
 * @package   kernel
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license   For full copyright and license information view LICENSE file.
 */

require_once 'kernel/setup/ezsetupcommon.php';
require_once 'kernel/setup/ezsetuptests.php';

class expKickstarter
{
    private $script;
    private $cli;
    private $tpl;
    private $http;
    private $ini;
    private $stepData;
    private $persistenceList = array();
    private $rootDir;
    private $argv;
    private $options;
    private $startStep;
    private $stopStep;
    private $force;
    private $startTime;

    public function __construct( $rootDir, $argv = null )
    {
        $this->rootDir   = $rootDir;
        $this->argv      = is_array( $argv ) ? $argv : array();
        // Recorded before anything runs so the summary can report how long the
        // whole invocation took, not just the part after the wizard started.
        $this->startTime = microtime( true );
    }

    public function run()
    {
        $this->bootstrap();

        if ( !file_exists( $this->rootDir . '/kickstart.ini' ) )
        {
            $this->cli->error( 'kickstart.ini not found. Generate it first with: ./bin/php/console exp:kickstarter ini' );
            return 1;
        }

        $this->stepData = new eZStepData();

        if ( !empty( $this->options['list-steps'] ) )
        {
            $this->listSteps();
            $this->script->shutdown( 0 );
        }

        if ( !empty( $this->options['dry-run'] ) )
        {
            $exitCode = $this->dryRun();
            if ( $exitCode != 0 )
            {
                $this->script->shutdown( $exitCode );
            }

            // In dry-run mode we run the wizard steps from DatabaseChoice through
            // SiteDetails to verify the database and that the remote packages
            // can be downloaded. DatabaseChoice is included so the database type
            // is available for DatabaseInit. It stops before SiteAdmin, which can
            // write a generated password to var/log/initial-admin-password, and
            // before Registration, which can send mail: a dry run changes nothing.
            $this->http->setPostVariable( 'eZSetupKickstartDryRun', true );
            $this->options['start-step'] = self::DRY_RUN_START;
            $this->options['stop-step']  = self::DRY_RUN_STOP;
            $this->cleanupDryRun();
        }

        $this->startStep = $this->options['start-step'] ? $this->options['start-step'] : 'welcome';
        $this->stopStep  = $this->options['stop-step'] ? $this->options['stop-step'] : 'final';

        $startIndex = $this->stepIndex( $this->startStep );
        $stopIndex  = $this->stepIndex( $this->stopStep );

        if ( $startIndex === false )
        {
            $this->cli->error( 'Unknown start step: ' . $this->startStep );
            $this->script->shutdown( 1 );
        }
        if ( $stopIndex === false )
        {
            $this->cli->error( 'Unknown stop step: ' . $this->stopStep );
            $this->script->shutdown( 1 );
        }

        // A later start cannot resume an earlier run: the values the earlier
        // steps chose live in this process only
        $classes = array();
        foreach ( $this->stepData->StepTable as $step )
            $classes[] = $step['class'];
        $problem = self::resumeProblem( $classes, $this->startStep, $this->stopStep );
        if ( $problem !== null )
        {
            $this->cli->error( $problem );
            $this->script->shutdown( 1 );
        }

        $createSitesIndex = $this->stepIndex( 'CreateSites' );
        if ( $createSitesIndex !== false && $startIndex <= $createSitesIndex && $stopIndex >= $createSitesIndex && !$this->force )
        {
            $this->cli->error( 'The CreateSites step will modify the database and site settings.' );
            $this->cli->output( 'Re-run with --apply to confirm you want to install the site package.' );
            $this->script->shutdown( 1 );
        }

        $stepCount = $stopIndex - $startIndex + 1;
        $current   = 0;

        expScriptStatus::instance()->start( 'kickstart', 'Kickstart setup' );
        $runId = (string)expSetupLog::start( !empty( $this->options['dry-run'] ) ? 'kickstarter dry run' : 'kickstarter', array(
            'steps' => $this->startStep . ' .. ' . $this->stopStep,
        ) );
        // expSetupTelemetry, channel cli (or the installer's that runs this, EXP_TELEMETRY_CHANNEL): the start now and
        // the result at the end, two calls with one run id; a dry run changes nothing and reports nothing
        $telemetryRun = null;
        $telemetrySteps = array();
        $telemetryReinstall = false;
        if ( empty( $this->options['dry-run'] ) )
        {
            $telemetryReinstall = expSetupWizardGuard::isInstalled( $this->rootDir, true, function () { return false; } );
            $telemetryRun = expSetupTelemetry::cliStart( $this->cli );
        }
        // The site answers with the maintenance page while it is rebuilt: a
        // request meeting a half-built database logged errors that were not
        // the installation's, and could leave a broken page in the caches
        // A maintenance window that was already open is kept as it is: not
        // replaced by this run's, and not switched off at its end
        // PHP 7.4: installed, with the notice that it is usable without support (expPhpSupport)
        if ( class_exists( 'expPhpSupport' ) && ( $phpNotice = expPhpSupport::notice() ) !== '' )
            $this->cli->warning( $phpNotice );

        $maintenanceState = empty( $this->options['dry-run'] )
            ? expMaintenance::beginRun( getcwd(), $runId, array( 'reason' => 'setup' ) ) : false;
        $maintenance = $maintenanceState === 'enabled' || $maintenanceState === 'adopted';
        if ( $maintenanceState === 'adopted' )
            $this->cli->output( 'Maintenance mode is still on from a setup run that failed: this run takes it over and switches it off when it is done.' );
        elseif ( $maintenance )
            $this->cli->output( 'Maintenance mode on: the site shows the maintenance page until the installation is done.' );
        elseif ( $maintenanceState === 'existing' )
            $this->cli->output( 'Maintenance mode was already on: kept as it is, and left on after the installation (php bin/php/maintenance.php off ends it).' );

        foreach ( $this->stepData->StepTable as $index => $step )
        {
            if ( $index < $startIndex )
                continue;
            if ( $index > $stopIndex )
                break;

            $current++;
            $className = $step['class'];
            expScriptStatus::instance()->update( 'Running: ' . $className, $current, $stepCount );

            expSetupLog::stepBegin( $className );
            $status = $this->executeStep( $step );
            if ( $status !== false )
                $telemetrySteps[] = $className;
            // What the steps chose from kickstart.ini, recorded once it is known
            expSetupLog::noteContext( $this->persistenceList );
            expSetupLog::stepEnd( $status === false ? 'FAILED' : 'ok' );
            if ( $status === false )
            {
                expSetupLog::finish( 'FAILED at ' . $className );
                expSetupTelemetry::cliResult( $telemetryRun, $telemetrySteps, false, $this->persistenceList, $telemetryReinstall );
                expScriptStatus::instance()->fail();
                $this->cli->output( '' );
                $this->cli->output( 'Setup failed on step: ' . $className );
                // A half-installed site is not shown: the maintenance page stays
                if ( $maintenance )
                    $this->cli->output( 'The site stays in maintenance mode. After fixing the cause: run the kickstarter again, or php bin/php/maintenance.php off' );
                $this->script->shutdown( 1 );
            }
            if ( $status === 'break' )
            {
                break;
            }
        }

        expScriptStatus::instance()->end();
        if ( !empty( $this->options['dry-run'] ) )
            expSetupLog::finish( 'dry run complete (stopped after ' . self::DRY_RUN_STOP . ')' );
        elseif ( $createSitesIndex !== false && $startIndex <= $createSitesIndex && $stopIndex >= $createSitesIndex )
        {
            expSetupLog::finish( 'installed', true );
            expSetupTelemetry::cliResult( $telemetryRun, $telemetrySteps, true, $this->persistenceList, $telemetryReinstall );
            // DuckDB lets one process write at a time, and the manuals are built by a worker in the background for 20
            // to 30 minutes: there the migrations and the cluster go first, the manuals last
            // (MonetDB too: one writer at a time through its driver's write lock)
            $singleWriter = eZDB::hasInstance() && in_array( eZDB::instance()->databaseName(), array( 'duckdb', 'monetdb' ), true );
            // still in maintenance: the help's content classes and the manuals made from the Markdown help
            if ( !$singleWriter )
                $this->installHelpManuals();
            // and the migrations of the site, its extensions and packages (migration.ini [InstallSettings] RunOnKickstart)
            $migrationsFailed = !$this->runMigrations();
            // a one-node DFS cluster when kickstart.ini asks for it ([cluster] Mode=one-node; exp:cluster:enable)
            $migrationsFailed = !$this->enableCluster() || $migrationsFailed;
            if ( $singleWriter )
                $this->installHelpManuals();
        }
        else
            expSetupLog::finish( 'stopped after ' . $this->stopStep . ' (nothing installed)' );
        // Installed and checked (or nothing changed): the site answers again
        if ( $maintenance && expMaintenance::disable( getcwd(), $runId ) )
            $this->cli->output( 'Maintenance mode off: the site answers again.' );

        if ( !empty( $this->options['dry-run'] ) )
        {
            $this->cli->output( '' );
            $this->cli->output( 'PASS: kickstart.ini checked, database and remote packages verified, stopped after ' . self::DRY_RUN_STOP
                                . ' (dry run, nothing changed; --apply writes)' );
            $this->script->shutdown( 0 );
        }

        $this->showSummary();
        $this->script->shutdown( empty( $migrationsFailed ) ? 0 : 1 );
    }

    private function bootstrap()
    {
        $_SERVER['HTTP_HOST'] = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : 'localhost';
        if ( date_default_timezone_get() === 'UTC' )
        {
            date_default_timezone_set( 'Europe/London' );
        }

        $this->script = eZScript::instance(
            array(
                'description'    => "Kickstart setup runner.\n\nRuns the Exponential CMS setup wizard using kickstart.ini.",
                'use-session'    => false,
                'use-modules'    => true,
                'use-extensions' => true,
                'site-access'    => 'plain',
            )
        );

        $this->script->startup();

        $this->options = self::parseRunOptions( $this->argv );

        if ( $this->options === false )
        {
            $this->script->shutdown( 1 );
        }
        if ( !empty( $this->options['help'] ) )
        {
            $this->cli = eZCLI::instance();
            $this->showRunHelp();
            $this->script->shutdown( 0 );
        }

        // Without --apply a run is the dry run: it shows the plan and changes nothing. Checked before
        // initialize(), so a usage error ends the run before any database access.
        $problem = self::applyProblem( $this->options );
        if ( $problem !== null )
        {
            eZCLI::instance()->error( 'FAIL: ' . $problem );
            $this->script->shutdown( 2 );
        }
        $this->options = self::withApplyDefault( $this->options );
        // --apply is the confirmation the CreateSites step needs (it was --force alone before 6.0.15)
        $this->force = !empty( $this->options['apply'] );

        $this->script->initialize();

        $this->clearKickstartCache();

        $this->cli = eZCLI::instance();
        $this->tpl = eZTemplate::instance();
        $this->http = eZHTTPTool::instance();
        $this->ini = eZINI::instance();

        // Remove any leftover dry-run repository from a previous run.
        $this->cleanupDryRun();

        return 0;
    }

    /**
     * The options of every eZScript, accepted and ignored: exp:install and the
     * console pass --allow-root-user on, and a habit such as --no-colors or -s
     * must not stop the run with "invalid option". The kickstarter always runs
     * on the plain siteaccess, so --siteaccess has no effect either.
     */
    /** The steps a dry run runs: the database, the packages and the site details; nothing that writes or mails. */
    const DRY_RUN_START = 'DatabaseChoice';
    const DRY_RUN_STOP = 'SiteDetails';

    const STANDARD_OPTIONS = '[q|quiet][d;*|debug;*][c|colors][no-colors][logfiles][no-logfiles][s:|siteaccess:][v*|verbose*][r?|allow-root-user?]';

    /** The option string of "run": its own options and the eZScript standard ones. */
    public static function runOptionConfig()
    {
        return '[apply][start-step:][stop-step:][dry-run][list-steps][h|help][force]' . self::STANDARD_OPTIONS;
    }

    /**
     * Why the run options cannot be used, null when they can: --apply together with --dry-run, or --force without
     * --apply (--force installed on its own before; a script that still passes it alone must not get a dry run that
     * looks like a success). Exit code 2.
     *
     * @param array $options as parseRunOptions() returns them
     * @return string|null
     */
    public static function applyProblem( array $options )
    {
        $apply = \Exponential\Runnable\Command::applyRequested( $options );
        if ( $apply === null )
            return '--apply and --dry-run exclude each other; without --apply the run changes nothing';
        if ( !$apply && !empty( $options['force'] ) && empty( $options['list-steps'] ) )
            return '--force no longer installs on its own: add --apply (exp:kickstarter run --apply); without --apply the run is a dry run';
        return null;
    }

    /**
     * The options with the dry run as the default: without --apply, 'dry-run' is set (a --list-steps run only lists).
     *
     * @param array $options as parseRunOptions() returns them
     * @return array
     */
    public static function withApplyDefault( array $options )
    {
        $options['apply'] = !empty( $options['apply'] );
        if ( !$options['apply'] && empty( $options['list-steps'] ) )
            $options['dry-run'] = true;
        return $options;
    }

    /**
     * What a run with --apply would do, from kickstart.ini, for the dry run: the database (and whether it is emptied
     * first), the package, the languages, the siteaccesses and the files and settings it writes. Passwords are never
     * shown.
     *
     * @param eZINI $ini kickstart.ini
     * @return string[] lines
     */
    public static function planLines( $ini )
    {
        $get = function ( $group, $name, $default = '' ) use ( $ini ) {
            return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
        };
        $type = (string)$get( 'database_choice', 'Type', '?' );
        // over ODBC: the dialect and the driver or data source name ([database_choice] Dialect, [database_init] ODBCDriver, DataSourceName)
        if ( strtolower( $type ) === 'odbc' )
            $type = 'odbc (' . (string)$get( 'database_choice', 'Dialect', '?' )
                  . ( (string)$get( 'database_init', 'DataSourceName', '' ) !== '' ? ', DSN ' . $get( 'database_init', 'DataSourceName', '' )
                      : ( (string)$get( 'database_init', 'ODBCDriver', '' ) !== '' ? ', ' . $get( 'database_init', 'ODBCDriver', '' ) : '' ) ) . ')';
        $database = (string)$get( 'site_details', 'Database', $get( 'database_init', 'Database', '?' ) );
        $server = (string)$get( 'database_init', 'Server', '' );
        $port = (string)$get( 'database_init', 'Port', '' );
        $user = (string)$get( 'database_init', 'User', '' );
        $action = (string)$get( 'site_details', 'DatabaseAction', 'remove' );
        $where = $server !== '' && strpos( $type, 'sqlite' ) === false ? ' at ' . $server . ( $port !== '' ? ':' . $port : '' ) : '';
        $lines = array();
        $lines[] = "database      $type $database$where" . ( $user !== '' ? ", user $user" : '' );
        if ( $action === 'remove' )
            $lines[] = "              would DROP every table of $database and its data (DatabaseAction=remove), then install afresh";
        else if ( $action === 'skip' )
            $lines[] = "              would install into $database without emptying it first (DatabaseAction=skip)";
        else
            $lines[] = "              would install into $database, keeping what is there (DatabaseAction=$action)";
        $languages = (array)$get( 'language_options', 'Languages', array() );
        $lines[] = 'package       ' . $get( 'site_types', 'Site_package', '?' ) . ', ' . $get( 'language_options', 'Primary', 'eng-US' )
                 . ( $languages ? ' + ' . implode( ',', $languages ) : '' );
        $access = (string)$get( 'site_access', 'Access', 'url' );
        $suffix = $access === 'port' ? 'Port' : ( $access === 'hostname' ? 'Hostname' : '' );
        $names = array();
        foreach ( array( 'Access', 'AdminAccess', 'EditorAccess' ) as $key )
        {
            $name = (string)$get( 'site_details', $key, '' );
            $value = $suffix !== '' ? (string)$get( 'site_details', $key . $suffix, '' ) : '';
            if ( $name !== '' || $value !== '' )
                $names[] = ( $name !== '' ? $name : $key ) . ( $value !== '' ? " ($value)" : '' );
        }
        $lines[] = 'siteaccesses  ' . ( $names ? implode( ', ', $names ) : '(defaults)' ) . ", told apart by $access";
        $lines[] = 'would write   settings/override/site.ini.append.php and the other override settings, settings/siteaccess/<each siteaccess>,';
        $lines[] = '              var/log/initial-admin-password when the password is generated, the cron job of the installation';
        $lines[] = '              (unless [CrontabSettings] Install=disabled), var/log/kickstart.log';
        $lines[] = 'administrator ' . $get( 'site_admin', 'Email', '?' ) . ' (password not shown)';
        $cluster = self::clusterChoice( $ini );
        if ( is_string( $cluster ) )
            $lines[] = 'cluster       ' . $cluster;
        else if ( $cluster['mode'] === 'one-node' )
            $lines[] = 'cluster       one-node DFS cluster after the install (exp:cluster:enable), share ' . ( $cluster['share'] !== '' ? $cluster['share'] : 'dfs next to the installation' );
        return $lines;
    }

    /**
     * @param array $argv the arguments after "run" (no script name)
     * @return array|false the options, false when one is not known (eZCLI has said which)
     */
    public static function parseRunOptions( array $argv )
    {
        return eZCLI::instance()->getOptions( self::runOptionConfig(), '', $argv );
    }

    /**
     * The steps whose results each step reads. The steps keep what they chose
     * (the database type and connection, the chosen package and its
     * languages, the site access values, the system check's ImageMagick
     * result, the administrator) in this process only; kickstart.ini holds the
     * answers, not those results, so a run cannot pick them up from an earlier
     * one.
     *
     * @return array step class => list of step classes
     */
    public static function stepPrerequisites()
    {
        return array(
            'SystemFinetune'         => array( 'SystemCheck' ),
            'DatabaseInit'           => array( 'DatabaseChoice' ),
            'LanguageOptions'        => array( 'DatabaseInit' ),
            'PackageLanguageOptions' => array( 'SiteTypes', 'LanguageOptions' ),
            'SiteAccess'             => array( 'SiteTypes' ),
            'SiteDetails'            => array( 'SiteAccess', 'DatabaseInit', 'LanguageOptions' ),
            'SiteAdmin'              => array( 'SiteTypes' ),
            'Registration'           => array( 'Welcome', 'SystemCheck', 'EmailSettings', 'SiteDetails' ),
            'CreateSites'            => array( 'Welcome', 'SystemCheck', 'EmailSettings', 'PackageLanguageOptions', 'SiteDetails', 'SiteAdmin' ),
            'Final'                  => array( 'CreateSites' ),
        );
    }

    /**
     * Why a run from $start to $stop cannot work, null when it can: a step in
     * the run reads results of a step before $start, which this process never
     * ran. The message names the earliest step the run can start at.
     *
     * @param array $stepClasses the step classes in order
     * @param string $start
     * @param string $stop
     * @return string|null
     */
    public static function resumeProblem( array $stepClasses, $start, $stop )
    {
        $index = array();
        foreach ( array_values( $stepClasses ) as $i => $class )
            $index[strtolower( $class )] = $i;
        $startKey = strtolower( (string)$start );
        $stopKey = strtolower( (string)$stop );
        if ( !isset( $index[$startKey] ) || !isset( $index[$stopKey] ) )
            return null;
        $startIndex = $index[$startKey];
        $stopIndex = $index[$stopKey];

        $prerequisites = array();
        foreach ( self::stepPrerequisites() as $class => $list )
            $prerequisites[strtolower( $class )] = $list;

        $earliest = $startIndex;
        $missing = array();
        for ( $i = $startIndex; $i <= $stopIndex; ++$i )
        {
            // every step this one needs, directly or through another
            $queue = array( strtolower( $stepClasses[$i] ) );
            $seen = array();
            while ( $queue )
            {
                $key = array_shift( $queue );
                if ( !isset( $prerequisites[$key] ) )
                    continue;
                foreach ( $prerequisites[$key] as $needed )
                {
                    $neededKey = strtolower( $needed );
                    if ( isset( $seen[$neededKey] ) || !isset( $index[$neededKey] ) )
                        continue;
                    $seen[$neededKey] = true;
                    $queue[] = $neededKey;
                    if ( $index[$neededKey] < $startIndex )
                    {
                        $missing[$index[$neededKey]] = $stepClasses[$index[$neededKey]];
                        $earliest = min( $earliest, $index[$neededKey] );
                    }
                }
            }
        }
        if ( !$missing )
            return null;
        ksort( $missing );
        return '--start-step=' . $stepClasses[$startIndex] . ' cannot work: the steps ' . $stepClasses[$startIndex]
            . '..' . $stepClasses[$stopIndex] . ' need what '
            . implode( ', ', $missing ) . ' found out earlier in the same run (such as the database type, the chosen'
            . ' package or the system check results), and a run does not keep them for the next one.'
            . ' Start at ' . $stepClasses[$earliest] . ' or earlier: --start-step=' . $stepClasses[$earliest] . '.';
    }

    private function stepIndex( $className )
    {
        foreach ( $this->stepData->StepTable as $index => $step )
        {
            if ( strtolower( $step['class'] ) === strtolower( $className ) )
            {
                return $index;
            }
        }
        return false;
    }

    private function showRunHelp()
    {
        $this->cli->output( 'Usage: ./bin/php/console exp:kickstarter run [options]' );
        $this->cli->output( '       ./bin/php/kickstarter.php run [options]' );
        $this->cli->output( '' );
        $this->cli->output( 'Run the Exponential CMS setup wizard using kickstart.ini.' );
        $this->cli->output( 'Without --apply nothing is written: the run shows what it would install (the database, and whether' );
        $this->cli->output( 'it is emptied first, the package, the siteaccesses, the files) and checks the database and the remote' );
        $this->cli->output( 'packages. --dry-run means the same as no flag; --apply together with --dry-run is a usage error, and so' );
        $this->cli->output( 'is --force without --apply (exit 2).' );
        $this->cli->output( '' );
        $this->cli->output( 'Examples: ./bin/php/kickstarter.php run' );
        $this->cli->output( '          ./bin/php/kickstarter.php run --apply' );
        $this->cli->output( '' );
        $this->cli->output( 'Options:' );
        $this->cli->output( '  --apply              Install: run the steps from --start-step to --stop-step (all of them by default)' );
        $this->cli->output( '  --start-step=<step>  First step to run (default: welcome)' );
        $this->cli->output( '                       A run cannot resume an earlier one: a later start is refused when a step' );
        $this->cli->output( '                       needs results of steps before it, and the message names where to start' );
        $this->cli->output( '  --stop-step=<step>   Last step to run (default: final)' );
        $this->cli->output( '  --dry-run            The default: validate kickstart.ini, show the plan, then run DatabaseChoice..SiteDetails to test the database and remote packages (writes no password, sends no mail, installs nothing)' );
        $this->cli->output( '  --force              Accepted with --apply for scripts that passed it; --apply alone installs' );
        $this->cli->output( '  --list-steps         List all setup steps and exit' );
        $this->cli->output( '  --help, -h           Show this help' );
        $this->cli->output( '' );
        $this->cli->output( 'The standard script options (--allow-root-user, --no-colors, --quiet, --debug, --verbose,' );
        $this->cli->output( '--siteaccess, --logfiles) are accepted and ignored: the kickstarter always runs on the plain siteaccess.' );
    }

    private function listSteps()
    {
        $this->cli->output( 'Setup steps:' );
        foreach ( $this->stepData->StepTable as $index => $step )
        {
            $count = ( !isset( $step['count_step'] ) || $step['count_step'] ) ? 'counted' : 'hidden';
            $this->cli->output( sprintf( '  [%2d] %-24s (%s)', $index, $step['class'], $count ) );
        }
    }

    private function dryRun()
    {
        $this->cli->output( 'Dry-run: validating kickstart.ini' );
        $kickstartIni = eZINI::instance( 'kickstart.ini', '.' );
        $groups = $kickstartIni->groups();
        if ( !is_array( $groups ) || count( $groups ) === 0 )
        {
            $this->cli->error( 'No groups found in kickstart.ini' );
            return 1;
        }
        $this->cli->output( 'Sections found: ' . implode( ', ', array_keys( $groups ) ) );
        $this->listSteps();
        $this->cli->output( '' );
        $this->cli->output( 'With --apply the run would install:' );
        foreach ( self::planLines( $kickstartIni ) as $line )
            $this->cli->output( '  ' . $line );
        $this->cli->output( '' );
        $this->cli->output( 'Now checking the database and the remote packages (DatabaseChoice..SiteDetails), writing nothing:' );
        return 0;
    }

    private function executeStep( $step )
    {
        $className = 'eZStep' . $step['class'];
        $method    = 'handle' . $step['class'];

        if ( !method_exists( $this, $method ) )
        {
            $stepObject = new $className( $this->tpl, $this->http, $this->ini, $this->persistenceList );
            $ret = $stepObject->init();
            if ( $ret === true )
                return true;
            if ( $ret === false )
                return $this->reportStepFailure( $step['class'], $stepObject );
            return $this->reportStepRedirect( $step['class'], $ret );
        }

        return $this->$method( $step );
    }

    private function handleWelcome()
    {
        $stepObject = new eZStepWelcome( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $this->http->setPostVariable( 'eZSetupWizardLanguage', 'eng-GB' );
        $stepObject->init();
        $stepObject->processPostData();
        return true;
    }

    private function handleSystemCheck()
    {
        $stepObject = new eZStepSystemCheck( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'SystemCheck', $stepObject );
    }

    private function handleSystemFinetune()
    {
        $stepObject = new eZStepSystemFinetune( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        $stepObject->processPostData();
        return true;
    }

    private function handleEmailSettings()
    {
        $stepObject = new eZStepEmailSettings( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'EmailSettings', $stepObject );
    }

    private function handleDatabaseChoice()
    {
        $stepObject = new eZStepDatabaseChoice( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'DatabaseChoice', $stepObject );
    }

    private function handleDatabaseInit()
    {
        $stepObject = new eZStepDatabaseInit( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'DatabaseInit', $stepObject );
    }

    private function handleLanguageOptions()
    {
        $stepObject = new eZStepLanguageOptions( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'LanguageOptions', $stepObject );
    }

    private function handleSiteTypes()
    {
        $stepObject = new eZStepSiteTypes( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();

        // Dry-run imports into a temporary repository; clean it up as soon as
        // the step is done so it does not linger in var/storage/packages.
        if ( !empty( $this->options['dry-run'] ) )
        {
            $this->cleanupDryRun();
        }

        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'SiteTypes', $stepObject );
    }

    private function handlePackageLanguageOptions()
    {
        $stepObject = new eZStepPackageLanguageOptions( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;

        $missed = $stepObject->MissedPackageLanguageList;
        if ( is_array( $missed ) && count( $missed ) > 0 )
        {
            // Each package language is created as itself, the wizard's default
            // too: mapping it onto the primary language relabelled the content
            // without translating it, and split the site across languages
            $map = array();
            foreach ( $missed as $language )
            {
                $map[$language['locale']] = $language['locale'];
            }
            $this->http->setPostVariable( 'eZSetupPackageLanguageMap', $map );
            $stepObject->processPostData();
            return true;
        }

        return $this->reportStepFailure( 'PackageLanguageOptions', $stepObject );
    }

    private function handleSiteAccess()
    {
        $stepObject = new eZStepSiteAccess( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'SiteAccess', $stepObject );
    }

    private function handleSiteDetails()
    {
        $stepObject = new eZStepSiteDetails( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        if ( is_string( $ret ) )
            return $this->reportStepRedirect( 'SiteDetails', $ret );
        return $this->reportStepFailure( 'SiteDetails', $stepObject );
    }

    private function handleSiteAdmin()
    {
        $stepObject = new eZStepSiteAdmin( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'SiteAdmin', $stepObject );
    }

    private function handleSecurity()
    {
        $stepObject = new eZStepSecurity( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        $stepObject->processPostData();
        return true;
    }

    private function handleRegistration()
    {
        $stepObject = new eZStepRegistration( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        $stepObject->processPostData();
        return true;
    }

    private function handleCreateSites()
    {
        $stepObject = new eZStepCreateSites( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $ret = $stepObject->init();
        if ( $ret === true )
            return true;
        return $this->reportStepFailure( 'CreateSites', $stepObject );
    }

    private function handleFinal()
    {
        $stepObject = new eZStepFinal( $this->tpl, $this->http, $this->ini, $this->persistenceList );
        $stepObject->init();
        $stepObject->processPostData();
        // the cron job init() wrote, or the lines to add by hand (doc/eng-us/bc/6.0/installer-crontab.md)
        if ( is_array( $stepObject->CrontabResult ) )
        {
            foreach ( $stepObject->CrontabResult['lines'] as $line )
                $this->cli->output( $line );
        }
        return 'break';
    }

    private function reportStepFailure( $stepName, $stepObject )
    {
        $this->cli->output( '' );
        $this->cli->output( $this->cli->stylize( 'error', 'Step ' . $stepName . ' failed:' ) );

        if ( $stepObject instanceof eZStepSystemCheck &&
             $stepObject->Result !== null &&
             $stepObject->Result !== EZ_SETUP_TEST_SUCCESS )
        {
            foreach ( $stepObject->Results as $resultItem )
            {
                if ( $resultItem[0] != EZ_SETUP_TEST_SUCCESS )
                {
                    $msg = $resultItem[1];
                    if ( is_array( $resultItem[2] ) && !empty( $resultItem[2]['message'] ) )
                    {
                        $msg .= ' - ' . $resultItem[2]['message'];
                    }
                    $this->failLine( $msg );
                }
            }
            return false;
        }

        if ( isset( $stepObject->Error ) && !empty( $stepObject->Error ) )
        {
            if ( is_int( $stepObject->Error ) )
            {
                $info = $this->databaseErrorInfo( $stepObject->Error );
                if ( is_array( $info ) && isset( $info['text'] ) )
                {
                    $this->failLine( $info['text'] );
                }
                else
                {
                    $this->cli->output( '  - Database error code: ' . $stepObject->Error );
                }
            }
            elseif ( is_array( $stepObject->Error ) )
            {
                if ( isset( $stepObject->Error['errors'] ) && is_array( $stepObject->Error['errors'] ) )
                {
                    foreach ( $stepObject->Error['errors'] as $error )
                    {
                        if ( is_array( $error ) )
                        {
                            $this->failLine( ( isset( $error['text'] ) ? $error['text'] : $error['code'] ) );
                        }
                        else
                        {
                            $this->failLine( $error );
                        }
                    }
                }
                elseif ( isset( $stepObject->Error[0]['type'] ) && $stepObject->Error[0]['type'] === 'db' )
                {
                    $info = $this->databaseErrorInfo( $stepObject->Error[0]['error_code'] );
                    $this->failLine( ( is_array( $info ) && isset( $info['text'] ) ? $info['text'] : 'Database error' ) );
                }
                elseif ( isset( $stepObject->Error[0] ) )
                {
                    $this->cli->output( '  - Error: ' . $stepObject->Error[0] );
                }
                else
                {
                    $this->failLine( print_r( $stepObject->Error, true ) );
                }
            }
            return false;
        }

        if ( isset( $stepObject->ErrorMsg ) && $stepObject->ErrorMsg )
        {
            $this->failLine( $stepObject->ErrorMsg );
            return false;
        }

        foreach ( self::failureReasons( $stepObject ) as $reason )
            $this->failLine( $reason );
        return false;
    }

    /**
     * Why a step stopped when it set no error of its own: the reasons a step
     * shows on its wizard page, which the command line never sees. A
     * kickstart.ini without the step's section, a section with Continue other
     * than true, and a language the installation has no locale for.
     *
     * @param object $stepObject an eZStepInstaller after init()
     * @return array of messages, never empty
     */
    public static function failureReasons( $stepObject )
    {
        $section = isset( $stepObject->Identifier ) ? (string)$stepObject->Identifier : '';
        if ( !empty( $stepObject->LanguageErrors ) && is_array( $stepObject->LanguageErrors ) )
        {
            $reasons = array();
            foreach ( $stepObject->LanguageErrors as $error )
                $reasons[] = 'kickstart.ini [' . $section . ']: ' . $error;
            return $reasons;
        }
        if ( $section !== '' && property_exists( $stepObject, 'KickstartData' ) )
        {
            $data = $stepObject->KickstartData;
            if ( $data === false || $data === null )
                return array( 'kickstart.ini has no [' . $section . '] section: the step needs one to run without the web wizard'
                            . ' (kickstart.ini-dist documents it).' );
            if ( is_array( $data ) && ( !isset( $data['Continue'] ) || $data['Continue'] !== 'true' ) )
                return array( 'kickstart.ini [' . $section . '] has '
                            . ( isset( $data['Continue'] ) ? 'Continue=' . $data['Continue'] : 'no Continue=' )
                            . ': the step stops there for the web wizard. Set Continue=true to run it from the command line.' );
        }
        return array( 'Unknown failure' );
    }

    private function reportStepRedirect( $stepName, $redirect )
    {
        $this->cli->output( '' );
        $this->cli->output( $this->cli->stylize( 'warning', 'Step ' . $stepName . ' requested redirect to: ' . $redirect ) );
        expSetupLog::problem( 'ERROR', 'Step ' . $stepName . ' requested redirect to: ' . $redirect );
        return false;
    }

    /** A failure detail: printed as before, and kept in var/log/setup.log. */
    private function failLine( $message )
    {
        $this->cli->output( '  - ' . $message );
        expSetupLog::problem( 'ERROR', $message );
    }

    private function databaseErrorInfo( $errorCode )
    {
        $installer = new eZStepInstaller( $this->tpl, $this->http, $this->ini, $this->persistenceList, 'database', 'Database' );
        return $installer->databaseErrorInfo(
            array(
                'error_code' => $errorCode,
                'database_info' => isset( $this->persistenceList['database_info'] ) ? $this->persistenceList['database_info'] : array(),
            )
        );
    }

    private function clearKickstartCache()
    {
        // config.php disables EZP_INI_FILEMTIME_CHECK, so stale eZINI kickstart
        // caches will not be invalidated. Delete them explicitly before the setup
        // wizard reads kickstart.ini.
        $cacheDir = isset( $GLOBALS['eZINI_CONFIG_CACHE_DIR'] )
            ? $GLOBALS['eZINI_CONFIG_CACHE_DIR']
            : $this->rootDir . '/var/cache/ini/';

        foreach ( glob( $cacheDir . 'kickstart-*.php' ) ?: array() as $file )
        {
            @unlink( $file );
        }
    }

    private function cleanupDryRun()
    {
        $dryRunPath = $this->rootDir . '/var/storage/packages/dryrun';
        if ( is_dir( $dryRunPath ) )
        {
            eZPackage::removeFiles( $dryRunPath );
        }
    }

    /**
     * After an installation: queues the build of the help's manuals (doc/eng-us/features/6.0/help-content.md,
     * "Manuals from the Markdown help") as the background content job helpmanuals, with "./console exp:help:content
     * build-manuals --queue -s admin" in a process of its own on the new site's settings. The job installs the help as
     * content and builds the manuals over the next 20 to 30 minutes; the installation does not wait for it.
     * exphelp.ini [ManualSettings] BuildOnInstall=disabled leaves it out. A queue that fails is reported and never fails
     * the installation: the site works without the manuals, and the command can be run later.
     */
    /**
     * Runs the pending migrations of the new installation: ./console exp:migration:migrate --apply in a process of its
     * own (expMigrationInstall::afterKickstart()).
     *
     * @return bool false when the run failed
     */
    private function runMigrations()
    {
        $result = class_exists( 'expMigrationInstall' ) ? expMigrationInstall::afterKickstart( array( 'root' => getcwd() ) ) : null;
        if ( $result === null )
            return true;
        expSetupLog::note( 'migrations: ' . $result['message'] );
        if ( $result['ok'] )
        {
            $this->cli->output( 'Migrations: ' . $result['message'] );
            return true;
        }
        $this->cli->output( 'Migrations: FAIL ' . $result['message'] );
        $this->cli->output( 'The site is installed; after fixing the cause run ./console exp:migration:resume --apply (./console exp:migration:status shows what is pending)' );
        return false;
    }

    /**
     * The cluster choice of kickstart.ini (pure): [cluster] Mode=single (the default) or one-node, Share (empty: dfs next
     * to the installation). @return array|string mode, share; or what is wrong
     */
    public static function clusterChoice( $ini )
    {
        $mode = $ini->hasVariable( 'cluster', 'Mode' ) ? strtolower( trim( (string)$ini->variable( 'cluster', 'Mode' ) ) ) : 'single';
        $share = $ini->hasVariable( 'cluster', 'Share' ) ? trim( (string)$ini->variable( 'cluster', 'Share' ) ) : '';
        if ( !in_array( $mode, array( 'single', 'one-node' ), true ) )
            return '[cluster] Mode must be single or one-node, not ' . $mode;
        if ( $share !== '' && ( $share[0] !== '/' || preg_match( '#/\.\.?(/|$)#', $share ) ) )
            return '[cluster] Share must be an absolute path';
        return array( 'mode' => $mode, 'share' => $share );
    }

    /** The one-node cluster after the install (exp:cluster:enable in a process of its own: it reads the new settings). */
    private function enableCluster()
    {
        $choice = self::clusterChoice( eZINI::instance( 'kickstart.ini', '.' ) );
        if ( is_string( $choice ) )
        {
            $this->cli->output( 'Cluster: FAIL ' . $choice );
            return false;
        }
        if ( $choice['mode'] !== 'one-node' )
            return true;
        $rootUser = function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 ? array( '--allow-root-user' ) : array();
        $command = array_merge( array( PHP_BINARY, getcwd() . '/bin/php/expclusterenable.php', '--apply' ),
                                $choice['share'] !== '' ? array( '--share=' . $choice['share'] ) : array(), $rootUser );
        // a DuckDB site: the child process opens the file, which only one process may write
        expDuckDBDB::releaseForChildProcess();
        $process = proc_open( $command, array( 0 => array( 'file', '/dev/null', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'redirect', 1 ) ), $pipes, getcwd() );
        if ( !is_resource( $process ) )
        {
            $this->cli->output( 'Cluster: FAIL exp:cluster:enable could not be started (run ./console exp:cluster:enable --apply)' );
            return false;
        }
        $output = stream_get_contents( $pipes[1] );
        fclose( $pipes[1] );
        $ok = proc_close( $process ) === 0;
        foreach ( preg_split( '/\R/', trim( (string)$output ) ) as $line )
            if ( preg_match( '/^(PASS|FAIL|backend|  |    )/', $line ) )
                $this->cli->output( 'Cluster: ' . rtrim( $line ) );
        expSetupLog::note( 'cluster: one-node ' . ( $ok ? 'on' : 'FAILED' ) );
        if ( !$ok )
            $this->cli->output( 'The site is installed on its own file system; after fixing the cause run ./console exp:cluster:enable --apply' );
        return $ok;
    }

    private function installHelpManuals()
    {
        $ini = eZINI::instance( 'exphelp.ini' );
        if ( $ini->hasVariable( 'ManualSettings', 'BuildOnInstall' ) && $ini->variable( 'ManualSettings', 'BuildOnInstall' ) === 'disabled' )
            return;
        $script = getcwd() . '/bin/php/exphelpcontent.php';
        if ( !is_file( $script ) || !function_exists( 'proc_open' ) )
        {
            $this->cli->output( 'Help manuals: not queued here (run ./console exp:help:content build-manuals -s admin --queue --apply)' );
            return;
        }
        $rootUser = function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 ? array( '--allow-root-user' ) : array();
        // --apply: without it the command only says it would queue the job
        $command = array_merge( array( PHP_BINARY, $script, 'build-manuals', '--queue', '--apply', '-s', 'admin' ), $rootUser );
        // a DuckDB site: the child process opens the file, which only one process may write
        expDuckDBDB::releaseForChildProcess();
        $process = proc_open( $command, array( 0 => array( 'file', '/dev/null', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'redirect', 1 ) ), $pipes, getcwd() );
        if ( !is_resource( $process ) )
        {
            $this->cli->output( 'Help manuals: could not be queued; run ./console exp:help:content build-manuals -s admin --queue --apply later' );
            return;
        }
        $last = '';
        while ( ( $line = fgets( $pipes[1] ) ) !== false )
        {
            if ( trim( $line ) !== '' )
                $last = rtrim( $line );
        }
        fclose( $pipes[1] );
        $code = proc_close( $process );
        if ( $code !== 0 )
        {
            $this->cli->output( "Help manuals: could not be queued ($last); the site works without them, run ./console exp:help:content build-manuals -s admin --queue --apply later" );
            return;
        }
        $this->cli->output( 'Help manuals: built in the background over the next 20 to 30 minutes (./console exp:help:content report -s admin shows how far)' );
    }

    private function showSummary()
    {
        $this->cli->output( '' );
        $this->cli->output( 'Setup summary' );
        $this->cli->output( str_repeat( '-', 50 ) );

        // The early return below is why this is not simply appended at the end
        // of the method: a run that selected no site type still needs to say
        // when it finished.
        if ( !isset( $this->persistenceList['chosen_site_package']['0'] ) )
        {
            $this->cli->output( 'No site type was selected. Stopped at step: ' . $this->stopStep );
            $this->showFinishTime();
            return;
        }

        $installer = new eZStepInstaller( $this->tpl, $this->http, $this->ini, $this->persistenceList, 'summary', 'Summary' );
        $siteType = $installer->chosenSiteType();
        $urls     = $installer->siteaccessURLs();

        $this->cli->output( 'Site package: ' . $siteType['identifier'] );
        $this->cli->output( 'Title:        ' . $siteType['title'] );
        $this->cli->output( 'Database:     ' . $siteType['database'] );
        $this->cli->output( 'Access type:  ' . $siteType['access_type'] );
        $this->cli->output( 'Site URL:     ' . $urls['url'] );
        $this->cli->output( 'Admin URL:    ' . $urls['admin_url'] );

        $this->showFinishTime();
    }

    /**
     * Close the summary with when the run finished and how long it took.
     *
     * Two runs of the same kickstart.ini otherwise produce byte-identical
     * output, so there is no way to tell a fresh install from scrollback of an
     * earlier one. The timestamp makes every run distinguishable, and the
     * elapsed time saves reaching for a stopwatch to compare them.
     */
    private function showFinishTime()
    {
        $this->cli->output( str_repeat( '-', 50 ) );
        $this->cli->output( 'Finished:     ' . date( 'Y-m-d H:i:s T' ) );

        if ( $this->startTime )
        {
            $seconds = microtime( true ) - $this->startTime;
            $this->cli->output( 'Elapsed:      ' . sprintf( '%02d:%02d:%02d (%.1f seconds)',
                                                            (int) ( $seconds / 3600 ),
                                                            (int) ( $seconds / 60 ) % 60,
                                                            (int) $seconds % 60,
                                                            $seconds ) );
        }
    }
}
