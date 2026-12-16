<?php
/**
 * The code of runcronjobs.php, moved into a class (#207 stage 1). The file runcronjobs.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of ./runcronjobs.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace
{


function help()
{
    $argv = $_SERVER['argv'];
    $cli = eZCLI::instance();
    $cli->output( "Usage: " . $argv[0] . " [OPTION]... [PART]\n" .
                  "Executes Exponential cronjobs.\n" .
                  "\n" .
                  "General options:\n" .
                  "  -h,--help          display this help and exit \n" .
                  "  -q,--quiet         do not give any output except when errors occur\n" .
                  "  -s,--siteaccess    selected siteaccess for operations, if not specified default siteaccess is used\n" .
                  "  -d,--debug         display debug output at end of execution\n" .
                  "  -c,--colors        display output using ANSI colors\n" .
                  "  --sql              display sql queries (must be used in conjunction with debug option)\n" .
                  "  --logfiles         create log files\n" .
                  "  --no-logfiles      do not create log files (default)\n" .
                  "  --list             list all cronjobs parts and the scripts contained by each one\n" .
                  "  --script=<file>    run one named script instead of a whole part, for instance\n" .
                  "                     --script=notification.php. The file is looked for in the\n" .
                  "                     directories cronjob.ini names; only its file name is used\n" .
                  "  --time-budget=<s>  a single run for a scheduler (AWS EventBridge, Cloud Scheduler): the part\n" .
                  "                     holds a lock shared by all instances, its scripts stop before <s>\n" .
                  "                     seconds are used, and the exit code says the result: 0 done, 3 work\n" .
                  "                     remains (the next run continues), 4 already running, 1 failed\n" .
                  "  --from-queue       run as an expqueue job (cronjob.ini [CronjobSettings] Runner=expqueue)\n" .
                  "  --no-colors        do not use ANSI coloring (default)\n" );
}

function changeSiteAccessSetting( &$siteaccess, $optionData )
{
    $cli = eZCLI::instance();
    if ( file_exists( 'settings/siteaccess/' . $optionData ) )
    {
        $siteaccess = $optionData;
        return "Using siteaccess $siteaccess for cronjob";
    }
    elseif ( isExtensionSiteaccess( $optionData ) )
    {
        $siteaccess = $optionData;
        eZExtension::prependExtensionSiteAccesses( $siteaccess );
        return "Using extension siteaccess $siteaccess for cronjob";
    }
    else
    {
        return "Siteaccess $optionData does not exist, using default siteaccess";
    }
}

/*
    Look in the ActiveExtensions for $siteaccessName
    We only need to look in ActiveExtensions and not ActiveAccessExtensions
    Return true if siteaccessName exists in an extension, false if not.
*/
function isExtensionSiteaccess( $siteaccessName )
{
    $activeExtensions = eZINI::instance()->variable( 'ExtensionSettings', 'ActiveExtensions' );

    foreach ( $activeExtensions as $extensionName )
    {
        $extensionPath = eZExtension::extensionPath( $extensionName );
        if ( $extensionPath === false )
            continue;

        $possibleExtensionPath = $extensionPath . '/settings/siteaccess/' . $siteaccessName;
        if ( file_exists( $possibleExtensionPath ) )
            return true;
    }
    return false;
}
}

namespace Exponential\Command\Kernel
{

class Runcronjobs extends \Exponential\Runnable\Command
{
    /** The filter asked before the scripts of a cronjob part run */
    const PART_RUN_EVENT = 'cronjob/part/run';

    /**
     * Whether the scripts of a cronjob part may run. The listeners of cronjob/part/run ([RunnableSettings]
     * Listeners[], or attached in code) get ( true, $part, $siteaccess, $scripts, $single ) and return true to run
     * the part; anything else leaves it out. Without listeners every part runs, as before.
     *
     * @param string $part the part as given on the command line; '' for the scripts of [CronjobSettings] and for
     *                     a single script run with --script
     * @param string $siteaccess the siteaccess the scripts run in
     * @param string[] $scripts the file names of the scripts the part would run
     * @param bool $single true for a single script run with --script, so a listener can tell it from the default part
     * @return bool
     */
    public static function partMayRun( $part, $siteaccess, array $scripts, $single = false )
    {
        $events = self::events();
        if ( $events === null )
            return true;
        return $events->filter( self::PART_RUN_EVENT, true, (string)$part, (string)$siteaccess, $scripts, (bool)$single ) === true;
    }

    public function run()
    {
        // the script's variables were globals; functions of the script read them with "global"
        foreach ( array( 'allowedDebugLevels', 'arg', 'argv', 'block', 'blockValues', 'cli', 'count', 'cronPart', 'cronScript', 'db', 'debugOutput', 'elapsedTime', 'endTime', 'extensionDirectories', 'fileExists', 'fileName', 'filePath', 'flag', 'i', 'index', 'ini', 'inlineData', 'isQuiet', 'level', 'levels', 'listCronjobs', 'longOptionsWithData', 'optionData', 'optionsWithData', 'readOptions', 'script', 'scriptDirectories', 'scriptDirectory', 'scriptFile', 'scriptGroup', 'scripts', 'showSQL', 'siteAccessChangeMessage', 'siteAccessSet', 'siteaccess', 'startTime', 'transactionCounterCheck', 'useColors', 'useDebugAccumulators', 'useDebugTimingpoints', 'useIncludeFiles', 'useLogFiles', 'webOutput' ) as $__name )
            ${$__name} = &$GLOBALS[$__name];
        unset( $__name );

        require_once( 'kernel/common/i18n.php' );

        // Cron parts see the language list of the siteaccess they run in; a part that needs every language
        // turns the cronjob mode on itself.

        $cli = $this->cli();
        $script = $this->script( array( 'debug-message' => '',
                                              'use-session' => true,
                                              'use-modules' => true,
                                              'use-extensions' => true ) );

        $script->startup();

        $webOutput = $cli->isWebOutput();

        $siteaccess = false;
        $debugOutput = false;
        $allowedDebugLevels = false;
        $useDebugAccumulators = false;
        $useDebugTimingpoints = false;
        $useIncludeFiles = false;
        $useColors = false;
        $isQuiet = false;
        $useLogFiles = false;
        $showSQL = false;
        $cronPart = false;
        $listCronjobs = false;
        // One named script instead of a whole part. Everything else about the run is
        // the same: the same siteaccess handling, the same per script mutex, the same
        // output, so a single script cannot collide with the part it belongs to.
        $cronScript = false;

        $optionsWithData = array( 's' );
        $longOptionsWithData = array( 'siteaccess', 'script', 'time-budget' );
        // #16915: single runs for a scheduler (--time-budget) and the expqueue runner
        $timeBudget = null;
        $fromQueue = false;

        $readOptions = true;
        $siteAccessSet = false;

        for ( $i = 1, $count = count( $argv ); $i < $count; ++$i )
        {
            $arg = $argv[$i];
            if ( $readOptions and
                 strlen( $arg ) > 0 and
                 $arg[0] == '-' )
            {
                if ( strlen( $arg ) > 1 and
                     $arg[1] == '-' )
                {
                    $flag = substr( $arg, 2 );
                    // Both --option value and --option=value, so a caller can write
                    // whichever reads better and neither is a surprise.
                    $inlineData = false;
                    if ( strpos( $flag, '=' ) !== false )
                    {
                        list( $flag, $inlineData ) = explode( '=', $flag, 2 );
                    }
                    if ( in_array( $flag, $longOptionsWithData ) )
                    {
                        if ( $inlineData !== false )
                        {
                            $optionData = $inlineData;
                        }
                        else
                        {
                            $optionData = isset( $argv[$i+1] ) ? $argv[$i+1] : false;
                            ++$i;
                        }
                    }
                    if ( $flag == 'help' )
                    {
                        help();
                        exit();
                    }
                    else if ( $flag == 'siteaccess' )
                    {
                        $siteAccessSet = $optionData;
                    }
                    else if ( $flag == 'script' )
                    {
                        $cronScript = $optionData;
                    }
                    else if ( $flag == 'time-budget' )
                    {
                        $timeBudget = is_numeric( $optionData ) && (float)$optionData > 0 ? (float)$optionData : null;
                    }
                    else if ( $flag == 'from-queue' )
                    {
                        $fromQueue = true;
                    }
                    else if ( $flag == 'debug' )
                    {
                        $debugOutput = true;
                    }
                    else if ( $flag == 'quiet' )
                    {
                        $isQuiet = true;
                    }
                    else if ( $flag == 'colors' )
                    {
                        $useColors = true;
                    }
                    else if ( $flag == 'no-colors' )
                    {
                        $useColors = false;
                    }
                    else if ( $flag == 'no-logfiles' )
                    {
                        $useLogFiles = false;
                    }
                    else if ( $flag == 'logfiles' )
                    {
                        $useLogFiles = true;
                    }
                    else if ( $flag == 'list' )
                    {
                        $listCronjobs = true;
                    }
                    else if ( $flag == 'sql' )
                    {
                        $showSQL = true;
                    }
                }
                else
                {
                    $flag = substr( $arg, 1, 1 );
                    $optionData = false;
                    if ( in_array( $flag, $optionsWithData ) )
                    {
                        if ( strlen( $arg ) > 2 )
                        {
                            $optionData = substr( $arg, 2 );
                        }
                        else
                        {
                            $optionData = $argv[$i+1];
                            ++$i;
                        }
                    }
                    if ( $flag == 'h' )
                    {
                        help();
                        exit();
                    }
                    else if ( $flag == 'q' )
                    {
                        $isQuiet = true;
                    }
                    else if ( $flag == 'c' )
                    {
                        $useColors = true;
                    }
                    else if ( $flag == 'd' )
                    {
                        $debugOutput = true;
                        if ( strlen( $arg ) > 2 )
                        {
                            $levels = explode( ',', substr( $arg, 2 ) );
                            $allowedDebugLevels = array();
                            foreach ( $levels as $level )
                            {
                                if ( $level == 'all' )
                                {
                                    $useDebugAccumulators = true;
                                    $allowedDebugLevels = false;
                                    $useDebugTimingpoints = true;
                                    break;
                                }
                                if ( $level == 'accumulator' )
                                {
                                    $useDebugAccumulators = true;
                                    continue;
                                }
                                if ( $level == 'timing' )
                                {
                                    $useDebugTimingpoints = true;
                                    continue;
                                }
                                if ( $level == 'include' )
                                {
                                    $useIncludeFiles = true;
                                }
                                if ( $level == 'error' )
                                    $level = \eZDebug::LEVEL_ERROR;
                                else if ( $level == 'warning' )
                                    $level = \eZDebug::LEVEL_WARNING;
                                else if ( $level == 'debug' )
                                    $level = \eZDebug::LEVEL_DEBUG;
                                else if ( $level == 'notice' )
                                    $level = \eZDebug::LEVEL_NOTICE;
                                else if ( $level == 'timing' )
                                    $level = \eZDebug::LEVEL_TIMING_POINT;
                                $allowedDebugLevels[] = $level;
                            }
                        }
                    }
                    else if ( $flag == 's' )
                    {
                        $siteAccessSet = $optionData;
                    }
                }
            }
            else
            {
                if ( $cronPart === false )
                {
                    $readOptions = false;
                    $cronPart = $arg;
                }
            }
        }
        $script->setUseDebugOutput( $debugOutput );
        $script->setAllowedDebugLevels( $allowedDebugLevels );
        $script->setUseDebugAccumulators( $useDebugAccumulators );
        $script->setUseDebugTimingPoints( $useDebugTimingpoints );
        $script->setUseIncludeFiles( $useIncludeFiles );
        $script->setIsQuiet( $isQuiet );

        $siteAccessChangeMessage = false;

        if ( $siteAccessSet )
        {
            $siteAccessChangeMessage = changeSiteAccessSetting( $siteaccess, $siteAccessSet );
        }

        if ( $webOutput )
            $useColors = true;

        $cli->setUseStyles( $useColors );
        $script->setDebugMessage( "\n\n" . str_repeat( '#', 36 ) . $cli->style( 'emphasize' ) . " DEBUG " . $cli->style( 'emphasize-end' )  . str_repeat( '#', 36 ) . "\n" );

        $script->setUseSiteAccess( $siteaccess );

        $script->initialize();
        if ( !$script->isInitialized() )
        {
            $cli->error( 'Error initializing script: ' . $script->initializationError() . '.' );
            $script->shutdown( 0 );
        }

        if ( $siteAccessChangeMessage )
        {
            $cli->output( $siteAccessChangeMessage );
        }
        else
        {
            $cli->output( "Using siteaccess $siteaccess for cronjob" );
        }

        if ( $cronPart )
        {
            $cli->output( "Running cronjob part '$cronPart'" );
        }

        $db = \eZDB::instance();
        $db->setIsSQLOutputEnabled( $showSQL );

        $ini = \eZINI::instance( 'cronjob.ini' );
        $scriptDirectories = $ini->variable( 'CronjobSettings', 'ScriptDirectories' );

        /* Include extension directories */
        $extensionDirectories = $ini->variable( 'CronjobSettings', 'ExtensionDirectories' );
        $scriptDirectories = array_merge( $scriptDirectories, \eZExtension::expandedPathList( $extensionDirectories, 'cronjobs' ) );

        if ( $listCronjobs )
        {
            foreach ( $ini->groups() as $block => $blockValues )
            {
                if ( strpos( $block, 'Cronjob' ) !== false )
                {
                    $cli->output( $cli->endLineString() );
                    $cli->output( "{$block}:" );

                    foreach ( $blockValues['Scripts'] as $fileName )
                    {
                        $fileExists = false;
                        foreach ( $scriptDirectories as $scriptDirectory )
                        {
                            $filePath = $scriptDirectory . "/" . $fileName;
                            if ( file_exists( $filePath ) )
                            {
                                $fileExists = true;
                                $cli->output( "{$cli->goToColumn( 4 )} {$filePath}" );
                            }
                        }
                        if ( !$fileExists )
                            $cli->output( "{$cli->goToColumn( 4 )} Error: No {$fileName} file in any of configured directories!" );
                    }
                }   
            }
            $script->shutdown( 0 );
        }

        if ( $cronScript !== false && $cronScript !== '' )
        {
            // Only the file name is taken, so a path cannot be used to reach a script
            // outside the directories cronjob.ini names. The loop below looks for it
            // in each of them and skips it if it is in none.
            $scripts = array( basename( $cronScript ) );
            if ( !$isQuiet )
                $cli->output( "Running cronjob script '" . $scripts[0] . "'" );
        }
        else
        {
            $scriptGroup = 'CronjobSettings';
            if ( $cronPart !== false )
                $scriptGroup = "CronjobPart-$cronPart";
            $scripts = $ini->variable( $scriptGroup, 'Scripts' );
        }

        if ( !is_array( $scripts ) or empty( $scripts ) )
        {
            // A part without scripts is a setting, not a fault: --quiet (cron) leaves it out of the cron log, which it
            // filled with one line a minute
            if ( !$isQuiet )
                $cli->notice( 'Notice: No scripts found for execution.' );
            $script->shutdown( 0 );
        }

        // A listener may leave the part out, for instance while a release is deployed; that is not an error.
        $currentAccess = \eZSiteAccess::current();
        $single = $cronScript !== false && $cronScript !== '';
        $partName = !$single && $cronPart !== false ? (string)$cronPart : '';

        // When the part last ran (var/log/cronjob-lastrun.json), for the dashboard's cronjob block and exp:syscard:
        // a start counts even when the part is paused or left out below, since cron did start it.
        $recordRun = !$single && class_exists( '\expCrontabSetup' );
        if ( $recordRun )
            \expCrontabSetup::recordRun( $partName, $currentAccess !== null ? $currentAccess['name'] : (string)$siteaccess, 'started' );

        // A part paused at Setup > Cronjobs is left out before any listener is asked; that is not an error either.
        if ( class_exists( '\expCronjobPause' ) )
        {
            $pauseNotice = \expCronjobPause::notice( $partName, $scripts, $single );
            if ( $pauseNotice !== false )
            {
                $cli->notice( $pauseNotice );
                \expCronjobPause::logSkip( $pauseNotice, $partName, $single ? $scripts[0] : '' );
                $script->shutdown( 0 );
            }
        }
        if ( !static::partMayRun( $partName, $currentAccess !== null ? $currentAccess['name'] : (string)$siteaccess, $scripts, $single ) )
        {
            if ( $single )
                $cli->notice( "Notice: A listener of " . self::PART_RUN_EVENT . " left out the cronjob script '" . $scripts[0] . "'." );
            else
                $cli->notice( "Notice: A listener of " . self::PART_RUN_EVENT . " left out the cronjob part '" . ( $partName !== '' ? $partName : 'default' ) . "'." );
            $script->shutdown( 0 );
        }

        // #16915: Runner=expqueue hands the part to the queue's workers instead of running it here
        $cronjobIni = \eZINI::instance( 'cronjob.ini' );
        $runner = $cronjobIni->hasVariable( 'CronjobSettings', 'Runner' ) ? (string)$cronjobIni->variable( 'CronjobSettings', 'Runner' ) : 'single';
        $siteAccessName = $currentAccess !== null ? $currentAccess['name'] : (string)$siteaccess;
        if ( $runner === 'expqueue' && !$fromQueue && !$single && class_exists( '\expQueue' ) )
        {
            $job = \expQueue::enqueue( 'cronjob_part', array( 'part' => $partName, 'siteaccess' => $siteAccessName ),
                                       array( 'idempotency_key' => 'cronjob_part:' . $siteAccessName . ':' . $partName ) );
            $cli->output( "Queued the cronjob part '" . ( $partName !== '' ? $partName : 'default' ) . "' for the expqueue workers" );
            $script->shutdown( 0 );
        }

        // #16915: a single run (--time-budget) or LockHandler=database holds a lock of the part shared by all instances
        $partLock = \eZRunCronjobs::partLock( $timeBudget !== null );
        if ( $partLock !== null )
        {
            $lockName = $siteAccessName . ':' . ( $single ? 'script:' . $scripts[0] : ( $partName !== '' ? $partName : 'default' ) );
            $ttl = $timeBudget !== null ? (int)ceil( $timeBudget ) + 60 : max( 60, (int)\eZRunCronjobs::maxScriptExecutionTime() );
            if ( !$partLock->acquire( $lockName, $ttl ) )
            {
                $cli->notice( "Notice: the cronjob part '$lockName' is already running on another instance." );
                $script->shutdown( \eZRunCronjobs::EXIT_ALREADY_RUNNING );
            }
            \eZRunCronjobs::setLock( $partLock );
        }
        \eZRunCronjobs::startBudget( $timeBudget );

        $index = 0;

        try
        {
        foreach ( $scripts as $cronScript )
        {
            foreach ( $scriptDirectories as $scriptDirectory )
            {
                $scriptFile = $scriptDirectory . '/' . $cronScript;
                if ( file_exists( $scriptFile ) )
                    break;
            }
            if ( file_exists( $scriptFile ) )
            {
                if ( $index > 0 )
                {
                    // A part paused while it runs: the script that ran goes to its end, the ones after it are left out.
                    if ( !$single && class_exists( '\expCronjobPause' ) )
                    {
                        $pauseNotice = \expCronjobPause::notice( $partName );
                        if ( $pauseNotice !== false )
                        {
                            $pauseNotice .= " Left out: '$cronScript' and the scripts after it.";
                            $cli->notice( $pauseNotice );
                            \expCronjobPause::logSkip( $pauseNotice, $partName, $cronScript );
                            break;
                        }
                    }
                    $cli->output();
                }
                if ( !$isQuiet )
                {
                    $startTime = new \eZDateTime();
                    $cli->output( 'Running ' . $cli->stylize( 'emphasize', $scriptFile ) . ' at: ' . $startTime->toString( true ) );
                }

                \eZDebug::addTimingPoint( "Script $scriptFile starting" );
                \eZRunCronjobs::runScript( $cli, $scriptFile );
                \eZDebug::addTimingPoint( "Script $scriptFile done" );
                ++$index;
                // The transaction check
                $transactionCounterCheck = \eZDB::checkTransactionCounter();
                if ( isset( $transactionCounterCheck['error'] ) )
                    $cli->error( $transactionCounterCheck['error'] );

                if ( !$isQuiet )
                {
                    $endTime = new \eZDateTime();
                    $cli->output( 'Completing ' . $cli->stylize( 'emphasize', $scriptFile ) . ' at: ' . $endTime->toString( true ) );
                    $elapsedTime = new \eZTime( $endTime->timeStamp() - $startTime->timeStamp() );
                    $cli->output( 'Elapsed time: ' . sprintf( '%02d:%02d:%02d', $elapsedTime->hour(), $elapsedTime->minute(), $elapsedTime->second() ) );
                }
            }
        }

        }
        catch ( \Throwable $e )
        {
            if ( $partLock === null && $timeBudget === null )
                throw $e;
            $cli->error( 'The cronjob script ' . ( isset( $scriptFile ) ? $scriptFile : '' ) . ' failed: ' . get_class( $e ) . ': ' . $e->getMessage() );
            \eZDebug::writeError( 'Cronjob failed: ' . ( isset( $scriptFile ) ? $scriptFile : '' ) . ': ' . $e->getMessage(), 'runcronjobs' );
            if ( $partLock !== null )
                $partLock->release();
            $script->shutdown( \eZRunCronjobs::EXIT_FAILED );
        }
        if ( $partLock !== null )
            $partLock->release();

        if ( $recordRun )
            \expCrontabSetup::recordRun( $partName, $currentAccess !== null ? $currentAccess['name'] : (string)$siteaccess, 'finished' );

        if ( $timeBudget !== null && \eZRunCronjobs::workRemains() )
        {
            $cli->output( 'Work remains: the next run continues it.' );
            $script->shutdown( \eZRunCronjobs::EXIT_WORK_REMAINS );
        }
        $script->shutdown();
    }
}

}
