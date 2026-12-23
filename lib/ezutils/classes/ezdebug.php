<?php
/**
 * File containing the eZDebug class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commits fbbd333a85, e20570a7ad, b7832d110e, e39dde30ff), Copyright (C) Mugo Web, GPL v2
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 4065ed16b3), Copyright (C) Mugo Web, GPL v2
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/*! \defgroup eZUtils Utility classes */

/*!
  \class eZDebug ezdebug.php
  \ingroup eZUtils
  \brief Advanced debug/log system

  The eZ debug library is used to handle debug information. It
  can display information on screen and/or write it to log files.

  You can enable on-screen debug information for specific IP addresses.

  Timing points can be placed in the code to time the different sections of code.

  Each debug message can be turned on/off by using the showTypes() function.

  PHP error messages can also be shown using setHandleType().

  \code

  // write a temporary debug message
  eZDebug::writeDebug( "Test" );

  // write a notice
  eZDebug::writeNotice( "Image found" );

  // write a warning
  eZDebug::writeWarning( "Image not found, using default" );

  // write an error
  eZDebug::writeError( "Object not found, bailing.." );

  // add a timing points
  eZDebug::addTimingPoint( "Module Found" );

  //.... code

  eZDebug::addTimingPoint( "Module loading" );

  // print the results on screen.
  eZDebug::printReport();

  \endcode
*/

class eZDebug
{
    public $StoreLog;
    const LEVEL_NOTICE = 1;
    const LEVEL_WARNING = 2;
    const LEVEL_ERROR = 3;
    const LEVEL_TIMING_POINT = 4;
    const LEVEL_DEBUG = 5;
    const LEVEL_STRICT = 6;
    /// PHP deprecations (E_DEPRECATED, E_USER_DEPRECATED) and writeDeprecated(): written to deprecated.log, counted, not kept for the report
    const LEVEL_DEPRECATED = 7;

    const SHOW_NOTICE = 1; // 1 << (EZ_LEVEL_NOTICE - 1)
    const SHOW_WARNING = 2; // 1 << (EZ_LEVEL_WARNING - 1)
    const SHOW_ERROR = 4; // 1 << (EZ_LEVEL_ERROR - 1)
    const SHOW_TIMING_POINT = 8; // 1 << (EZ_LEVEL_TIMING_POINT - 1)
    const SHOW_DEBUG = 16; // 1 << (EZ_LEVEL_DEBUG - 1)
    const SHOW_STRICT = 32; // 1 << (EZ_LEVEL_STRICT - 1)
    const SHOW_DEPRECATED = 64; // 1 << (EZ_LEVEL_DEPRECATED - 1)
    const SHOW_ALL = 127; // EZ_SHOW_NOTICE | EZ_SHOW_WARNING | EZ_SHOW_ERROR | EZ_SHOW_TIMING_POINT | EZ_SHOW_DEBUG | EZ_SHOW_STRICT | SHOW_DEPRECATED

    const HANDLE_NONE = 0;
    const HANDLE_FROM_PHP = 1;
    const HANDLE_TO_PHP = 2;
    const HANDLE_EXCEPTION = 3;

    const OUTPUT_MESSAGE_SCREEN = 1;
    const OUTPUT_MESSAGE_STORE = 2;

    /// Without site.ini [FileSettings] LogFileMaxSize (and EZPUBLISH_LOG_MAX_FILE_SIZE): 2 MB, was 200 KB
    const MAX_LOGFILE_SIZE = 2097152; // 2*1024*1024
    const MAX_LOGROTATE_FILES = 3;

    /// Where the log files go unless setLogDirectory() names the log directory of the site
    const DEFAULT_LOG_DIR = 'var/log/';

    /// The entry flushLogRepeats() writes; readers of the log files (expSetupLog) match it
    const REPEAT_MESSAGE = 'The entry above was written %d more %s, the last at %s';

    /// See setLogContext()
    protected static $LogContext = '';
    /// Per log file while a context is set: the last entry written and how often it came again
    protected static $LogRepeat = array();
    protected static $LogContextShutdown = false;

    const XDEBUG_SIGNATURE = '--XDEBUG--';

    /*!
      Creates a new debug object.
    */
    function __construct( )
    {
        $this->TmpTimePoints = array( self::LEVEL_NOTICE => array(),
                                      self::LEVEL_WARNING => array(),
                                      self::LEVEL_ERROR => array(),
                                      self::LEVEL_DEBUG => array(),
                                      self::LEVEL_STRICT => array(),
                                      self::LEVEL_DEPRECATED => array() );

        $this->OutputFormat = array( self::LEVEL_NOTICE => array( "color" => "green",
                                                               'style' => 'notice',
                                                               'xhtml-identifier' => 'ezdebug-first-notice',
                                                               "name" => "Notice" ),
                                     self::LEVEL_WARNING => array( "color" => "orange",
                                                                'style' => 'warning',
                                                                'xhtml-identifier' => 'ezdebug-first-warning',
                                                                "name" => "Warning" ),
                                     self::LEVEL_ERROR => array( "color" => "red",
                                                              'style' => 'error',
                                                              'xhtml-identifier' => 'ezdebug-first-error',
                                                              "name" => "Error" ),
                                     self::LEVEL_DEBUG => array( "color" => "brown",
                                                              'style' => 'debug',
                                                              'xhtml-identifier' => 'ezdebug-first-debug',
                                                              "name" => "Debug" ),
                                     self::LEVEL_TIMING_POINT => array( "color" => "blue",
                                                                     'style' => 'timing',
                                                                     'xhtml-identifier' => 'ezdebug-first-timing-point',
                                                                     "name" => "Timing" ),
                                     self::LEVEL_STRICT => array( "color" => "purple",
                                                              'style' => 'strict',
                                                              'xhtml-identifier' => 'ezdebug-first-strict',
                                                              'name' => 'Strict' ),
                                     self::LEVEL_DEPRECATED => array( 'color' => 'gray',
                                                              'style' => 'deprecated',
                                                              'xhtml-identifier' => 'ezdebug-first-deprecated',
                                                              'name' => 'Deprecated' ) );
        $this->LogFiles = array( self::LEVEL_NOTICE => array( "var/log/",
                                                           "notice.log" ),
                                 self::LEVEL_WARNING => array( "var/log/",
                                                            "warning.log" ),
                                 self::LEVEL_ERROR => array( "var/log/",
                                                          "error.log" ),
                                 self::LEVEL_DEBUG => array( "var/log/",
                                                          "debug.log" ),
                                 self::LEVEL_STRICT => array( 'var/log/',
                                                           'strict.log' ),
                                 self::LEVEL_DEPRECATED => array( 'var/log/',
                                                           'deprecated.log' ) );
        $this->MessageTypes = array( self::LEVEL_NOTICE,
                                     self::LEVEL_WARNING,
                                     self::LEVEL_ERROR,
                                     self::LEVEL_TIMING_POINT,
                                     self::LEVEL_DEBUG,
                                     self::LEVEL_STRICT,
                                     self::LEVEL_DEPRECATED );
        $this->MessageNames = array( self::LEVEL_NOTICE => 'Notice',
                                     self::LEVEL_WARNING => 'Warning',
                                     self::LEVEL_ERROR => 'Error',
                                     self::LEVEL_TIMING_POINT => 'TimingPoint',
                                     self::LEVEL_DEBUG => 'Debug',
                                     self::LEVEL_STRICT => 'Strict',
                                     self::LEVEL_DEPRECATED => 'Deprecated' );
        $this->LogFileEnabled = array( self::LEVEL_NOTICE => true,
                                       self::LEVEL_WARNING => true,
                                       self::LEVEL_ERROR => true,
                                       self::LEVEL_TIMING_POINT => true,
                                       self::LEVEL_DEBUG => true,
                                       self::LEVEL_STRICT => true,
                                       self::LEVEL_DEPRECATED => true );
        $this->AlwaysLog = array( self::LEVEL_NOTICE => false,
                                  self::LEVEL_WARNING => false,
                                  self::LEVEL_ERROR => true, // Error is on by default, due to its importance
                                  self::LEVEL_TIMING_POINT => false,
                                  self::LEVEL_DEBUG => false,
                                  self::LEVEL_STRICT => false,
                                  self::LEVEL_DEPRECATED => false );
        $this->GlobalLogFileEnabled = true;
        if ( isset( $GLOBALS['eZDebugLogFileEnabled'] ) )
        {
            $this->GlobalLogFileEnabled = $GLOBALS['eZDebugLogFileEnabled'];
        }
        if ( isset( $GLOBALS['eZDebugLogDir'] ) )
        {
            $this->applyLogDirectory( $GLOBALS['eZDebugLogDir'] );
        }
        $this->ShowTypes = self::SHOW_ALL;
        $this->HandleType = self::HANDLE_NONE;
        $this->OldHandler = false;
        $this->UseCSS = false;
        $this->MessageOutput = self::OUTPUT_MESSAGE_STORE;
        $this->ScriptStart = microtime( true );
        $this->TimeAccumulatorList = array();
        $this->TimeAccumulatorGroupList = array();
        $this->OverrideList = array();
        $this->topReportsList = array();
        $this->bottomReportsList = array();
    }

    function reset()
    {
        $this->DebugStrings = array();
        $this->TmpTimePoints = array( self::LEVEL_NOTICE => array(),
                                      self::LEVEL_WARNING => array(),
                                      self::LEVEL_ERROR => array(),
                                      self::LEVEL_DEBUG => array(),
                                      self::LEVEL_STRICT => array(),
                                      self::LEVEL_DEPRECATED => array() );
        $this->TimeAccumulatorList = array();
        $this->TimeAccumulatorGroupList = array();
        $this->topReportsList = array();
        $this->bottomReportsList = array();
        self::resetDeprecations();
    }

    /**
     * Forgets the deprecations of the request so far: their count and which messages were written
     * (writeDeprecated()). The web kernel calls it when a request starts, so a persistent worker whose
     * warm-up saw deprecations still writes them in its requests.
     *
     * @return void
     */
    static function resetDeprecations()
    {
        unset( $GLOBALS['eZDebugDeprecatedCount'], $GLOBALS['eZDebugDeprecatedSeen'] );
    }

    /*!
     \return the name of the message type.
    */
    function messageName( $messageType )
    {
        return $this->MessageNames[$messageType];
    }

    /**
     * Sets the directory of the log files for the rest of the request: the log directory of the site when
     * site.ini [FileSettings] UseGlobalLogDir is disabled (eZUpdateDebugLogDirectory()), var/log/ for false.
     *
     * The directory is kept in $GLOBALS, so that an instance created later writes there too, and a persistent worker
     * that clears the globals between requests starts the next request with var/log/.
     *
     * @param string|false $logDir
     * @return void
     */
    static function setLogDirectory( $logDir )
    {
        $GLOBALS['eZDebugLogDir'] = $logDir;
        if ( isset( $GLOBALS['eZDebugGlobalInstance'] ) && $GLOBALS['eZDebugGlobalInstance'] instanceof eZDebug )
        {
            $GLOBALS['eZDebugGlobalInstance']->applyLogDirectory( $logDir );
        }
    }

    /**
     * The directory the log files are written to, with a trailing slash; eZLog writes its default logs there too.
     *
     * @return string
     */
    function logDirectory()
    {
        return $this->LogFiles[self::LEVEL_ERROR][0];
    }

    /**
     * Writes every log file of this instance into $logDir, var/log/ for false or an empty string.
     *
     * @param string|false $logDir
     * @return void
     */
    protected function applyLogDirectory( $logDir )
    {
        $logDir = ( $logDir === false || $logDir === null || $logDir === '' ) ? self::DEFAULT_LOG_DIR : rtrim( $logDir, '/' ) . '/';
        foreach ( array_keys( $this->LogFiles ) as $level )
        {
            $this->LogFiles[$level][0] = $logDir;
        }
    }

    /**
     * Returns a shared instance of the eZDebug class.
     *
     * @return eZDebug
     */
    static function instance( )
    {
        if ( empty( $GLOBALS["eZDebugGlobalInstance"] ) )
        {
            $GLOBALS["eZDebugGlobalInstance"] = new eZDebug();
        }
        return $GLOBALS["eZDebugGlobalInstance"];
    }

    /*!
     \static
     Returns true if the message type $type can be shown.
    */
    static function showMessage( $type )
    {
        $debug = eZDebug::instance();
        return $debug->ShowTypes & $type;
    }

    /*!
     \return \c true if the debug level \a $level should always log to file.
    */
    static function alwaysLogMessage( $level )
    {
        $instance = eZDebug::instance();
        // If there is a global setting for this get the value
        // and unset it globally
        if ( isset( $GLOBALS['eZDebugAlwaysLog'] ) )
        {
            $instance->AlwaysLog = $GLOBALS['eZDebugAlwaysLog'] + $instance->AlwaysLog;
            unset( $GLOBALS['eZDebugAlwaysLog'] );
        }

        if ( !isset( $instance->AlwaysLog[$level] ) )
        {
            return false;
        }
        return $instance->AlwaysLog[$level];
    }

    /*!
     Determines how PHP errors are handled. If $type is self::HANDLE_TO_PHP all error messages
     is sent to PHP using trigger_error(), if $type is self::HANDLE_FROM_PHP all error messages
     from PHP is fetched using a custom error handler and output as a usual eZDebug message.
     If $type is self::HANDLE_NONE there is no error exchange between PHP and eZDebug.
    */
    static function setHandleType( $type )
    {
        $instance = eZDebug::instance();

        if ( $type != self::HANDLE_TO_PHP and
             $type != self::HANDLE_FROM_PHP and
             $type != self::HANDLE_EXCEPTION )
            $type = self::HANDLE_NONE;
        if ( extension_loaded( 'xdebug' ) and
             $type == self::HANDLE_FROM_PHP )
            $type = self::HANDLE_NONE;
        if ( $type == $instance->HandleType )
            return $instance->HandleType;

        // The handler eZDebug installed itself is removed here, and only that one: HANDLE_TO_PHP and HANDLE_NONE
        // install nothing. Restoring once more for them took off the handler below eZDebug's (the application's,
        // a persistent worker's or the test runner's), on every debug message written.
        if ( $instance->HandleType == self::HANDLE_FROM_PHP or $instance->HandleType == self::HANDLE_EXCEPTION )
            restore_error_handler();
        switch ( $type )
        {
            case self::HANDLE_FROM_PHP:
            {
                set_error_handler( array( $instance, 'recursionProtectErrorHandler' ) );
            } break;

            case self::HANDLE_EXCEPTION:
            {
                set_error_handler( array( $instance, 'exceptionErrorHandler' ) );
            } break;
        }
        $oldHandleType = $instance->HandleType;
        $instance->HandleType = $type;
        return $oldHandleType;
    }

    /*!
     \static
     Sets types to be shown to $types and returns the old show types.
     If $types is not supplied the current value is returned and no change is done.
     $types is one or more of self::SHOW_NOTICE, self::SHOW_WARNING, self::SHOW_ERROR, self::SHOW_TIMING_POINT
     or'ed together.
    */
    static function showTypes( $types = false )
    {
        $instance = eZDebug::instance();

        if ( $types === false )
        {
            return $instance->ShowTypes;
        }
        $old_types = $instance->ShowTypes;
        $instance->ShowTypes = $types;
        return $old_types;
    }

    public function recursionProtectErrorHandler( $errno, $errstr, $errfile, $errline )
    {
        if ( $this->recursionFlag )
        {
            print( "Fatal debug error: A recursion in debug error handler was detected, aborting debug message.<br>" );
            $this->recursionFlag = false;
            return;
        }

        $this->recursionFlag = true;

        $result = $this->errorHandler( $errno, $errstr, $errfile, $errline );
        $this->recursionFlag = false;
        return $result;
    }

    /*!
     Handles PHP errors, creates notice, warning and error messages for
     the various PHP error types.
    */
    function errorHandler( $errno, $errstr, $errfile, $errline )
    {
        if ( error_reporting() == 0 ) // @ error-control operator is used
            return;
        if ( !( error_reporting() & $errno ) ) // respect PHP error_reporting levels
            return true;
        if ( !eZDebug::isDebugEnabled() )
        {
            // With debug output off a PHP deprecation is still written when site.ini [DebugSettings]
            // AlwaysLog[]=deprecated asks for it (and deprecated.log is in use); nothing else is.
            $isDeprecation = ( $errno === E_DEPRECATED || $errno === E_USER_DEPRECATED );
            if ( !$isDeprecation || !eZDebug::isDeprecatedLogEnabled() || !eZDebug::alwaysLogMessage( self::LEVEL_DEPRECATED ) )
                return;
        }
        $str = "$errstr in $errfile on line $errline";
        if ( empty( $GLOBALS['eZDebugPHPErrorNames'] ) )
        {
            $GLOBALS['eZDebugPHPErrorNames'] =
                array( E_ERROR => 'E_ERROR',
                       E_PARSE => 'E_PARSE',
                       E_CORE_ERROR => 'E_CORE_ERROR',
                       E_COMPILE_ERROR => 'E_COMPILE_ERROR',
                       E_USER_ERROR => 'E_USER_ERROR',
                       E_WARNING => 'E_WARNING',
                       E_CORE_WARNING => 'E_CORE_WARNING',
                       E_COMPILE_WARNING => 'E_COMPILE_WARNING',
                       E_USER_WARNING => 'E_USER_WARNING',
                       E_NOTICE => 'E_NOTICE',
                       E_USER_NOTICE => 'E_USER_NOTICE',
                       // E_STRICT => 'E_STRICT'
		       );
            // Since PHP 5.2
            if ( defined('E_RECOVERABLE_ERROR') )
                $GLOBALS['eZDebugPHPErrorNames'][E_RECOVERABLE_ERROR] = 'E_RECOVERABLE_ERROR';
            // Since PHP 5.3
            if ( defined('E_DEPRECATED') )
                $GLOBALS['eZDebugPHPErrorNames'][E_DEPRECATED] = 'E_DEPRECATED';
            if ( defined('E_USER_DEPRECATED') )
                $GLOBALS['eZDebugPHPErrorNames'][E_USER_DEPRECATED] = 'E_USER_DEPRECATED';

        }
        $errname = "Unknown error code ($errno)";
        if ( isset( $GLOBALS['eZDebugPHPErrorNames'][$errno] ) )
        {
            $errname = $GLOBALS['eZDebugPHPErrorNames'][$errno];
        }
        switch ( $errname )
        {
            case 'E_ERROR':
            case 'E_PARSE':
            case 'E_CORE_ERROR':
            case 'E_COMPILE_ERROR':
            case 'E_USER_ERROR':
            case 'E_RECOVERABLE_ERROR':
            {
                $this->writeError( $str, 'PHP: ' . $errname );
            } break;

            case 'E_WARNING':
            case 'E_CORE_WARNING':
            case 'E_COMPILE_WARNING':
            case 'E_USER_WARNING':
            {
                $this->writeWarning( $str, 'PHP: ' . $errname );
            } break;

            case 'E_DEPRECATED':
            case 'E_USER_DEPRECATED':
            {
                // deprecated.log, once per message and request (a warning, as before, with DeprecatedLog=disabled)
                $this->writeDeprecated( $str, 'PHP: ' . $errname );
            } break;

            case 'E_NOTICE':
            case 'E_USER_NOTICE':
            {
                $this->writeNotice( $str, 'PHP: ' . $errname );
            } break;

            case 'E_STRICT':
            {
                return $this->writeStrict( $str, 'PHP: ' . $errname );
            } break;
            default:
            {
                 $this->writeError( $str, 'PHP: ' . $errname );
            } break;
        }
    }

    /*!
      \static
      Writes a strict debug message.

      The global variable \c 'eZDebugStrict' will be set to \c true if the notice is added.
      \param $label This label will be associated with the strict message, e.g. to say where the message came from.
      \param $backgroundClass A string defining the class to use in the HTML debug output.
    */
    static function writeStrict( $string, $label = "", $backgroundClass = "" )
    {
        $alwaysLog = eZDebug::alwaysLogMessage( self::LEVEL_STRICT );
        $enabled = eZDebug::isDebugEnabled();
        if ( !$alwaysLog and !$enabled )
            return;

        $show = eZDebug::showMessage( self::SHOW_STRICT );
        if ( !$alwaysLog and !$show )
            return;

        if ( is_object( $string ) || is_array( $string ) )
             $string = eZDebug::dumpVariable( $string );

        $GLOBALS['eZDebugStrict'] = true;
        if ( !isset( $GLOBALS['eZDebugStrictCount'] ) )
            $GLOBALS['eZDebugStrictCount'] = 0;
        ++$GLOBALS['eZDebugStrictCount'];

        $debug = eZDebug::instance();
        if ( $debug->HandleType == self::HANDLE_TO_PHP )
        {
            // If we get here only because of $alwaysLog we should not trigger a PHP error
            if ( $enabled and $show )
            {
                // we can't trigger E_STRICT but we can let the default error handler handle it
                // see http://www.php.net/manual/en/function.set-error-handler.php#69218
                return false;
            }
        }
        else
        {
            $debug->write( $string, self::LEVEL_STRICT, $label, $backgroundClass, $alwaysLog );
            return true;
        }
    }

    /*!
      \static
      Writes a debug notice.

      The global variable \c 'eZDebugNotice' will be set to \c true if the notice is added.
      \param $label This label will be associated with the notice, e.g. to say where the notice came from.
      \param $backgroundClass A string defining the class to use in the HTML debug output.
    */
    static function writeNotice( $string, $label = "", $backgroundClass = "" )
    {
        $alwaysLog = eZDebug::alwaysLogMessage( self::LEVEL_NOTICE );
        $enabled = eZDebug::isDebugEnabled();
        if ( !$alwaysLog and !$enabled )
            return;

        $show = eZDebug::showMessage( self::SHOW_NOTICE );
        if ( !$alwaysLog and !$show )
            return;

        if ( is_object( $string ) || is_array( $string ) )
             $string = eZDebug::dumpVariable( $string );

        $GLOBALS['eZDebugNotice'] = true;
        if ( !isset( $GLOBALS['eZDebugNoticeCount'] ) )
            $GLOBALS['eZDebugNoticeCount'] = 0;
        ++$GLOBALS['eZDebugNoticeCount'];

        $debug = eZDebug::instance();
        if ( $debug->HandleType == self::HANDLE_TO_PHP )
        {
            // If we get here only because of $alwaysLog we should not trigger a PHP error
            if ( $enabled and $show )
            {
                if ( $label )
                    $string = "$label: $string";
                trigger_error( $string, E_USER_NOTICE );
            }
        }
        else
        {
            $debug->write( $string, self::LEVEL_NOTICE, $label, $backgroundClass, $alwaysLog );
        }
    }

    /*!
      \static
      Writes a debug warning.

      The global variable \c 'eZDebugWarning' will be set to \c true if the notice is added.
      \param $label This label will be associated with the notice, e.g. to say where the notice came from.
    */
    static function writeWarning( $string, $label = "", $backgroundClass = "" )
    {
        $alwaysLog = eZDebug::alwaysLogMessage( self::LEVEL_WARNING );
        $enabled = eZDebug::isDebugEnabled();
        if ( !$alwaysLog and !$enabled )
            return;

        $show = eZDebug::showMessage( self::SHOW_WARNING );
        if ( !$alwaysLog and !$show )
            return;

        if ( is_object( $string ) || is_array( $string ) )
            $string = eZDebug::dumpVariable( $string );

        $GLOBALS['eZDebugWarning'] = true;
        if ( !isset( $GLOBALS['eZDebugWarningCount'] ) )
            $GLOBALS['eZDebugWarningCount'] = 0;
        ++$GLOBALS['eZDebugWarningCount'];

        $debug = eZDebug::instance();
        if ( $debug->HandleType == self::HANDLE_TO_PHP )
        {
            // If we get here only because of $alwaysLog we should not trigger a PHP error
            if ( $enabled and $show )
            {
                if ( $label )
                    $string = "$label: $string";
                trigger_error( $string, E_USER_WARNING );
            }
        }
        else
        {
            $debug->write( $string, self::LEVEL_WARNING, $label, $backgroundClass, $alwaysLog );
        }
    }

    /**
     * Writes a deprecation: PHP's E_DEPRECATED and E_USER_DEPRECATED (errorHandler()), or code that calls it.
     *
     * Deprecations used to be warnings, and PHP 8 raises many of them, often the same one hundreds of times in
     * a request: every one was kept in memory for the debug report and listed in it. With site.ini
     * [DebugSettings] DeprecatedLog=enabled (the default) a deprecation is written to var/log/deprecated.log
     * instead, each distinct message once per request, and only counted: deprecatedCount(), the debug bar's
     * summary, and the warning count (eZDebugWarningCount) it always was part of. Nothing is kept for the
     * report. With DeprecatedLog=disabled it is a warning, as before.
     *
     * It is written while debug output is on, or with AlwaysLog[]=deprecated also while it is off.
     *
     * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commits fbbd333a85, e20570a7ad, b7832d110e),
     * Copyright (C) Mugo Web, GPL v2.
     *
     * @param mixed $string the message; an array or object is dumped
     * @param string $label where it came from
     * @param string $backgroundClass
     * @return void
     */
    static function writeDeprecated( $string, $label = "", $backgroundClass = "" )
    {
        if ( !eZDebug::isDeprecatedLogEnabled() )
        {
            eZDebug::writeWarning( $string, $label, $backgroundClass );
            return;
        }

        $alwaysLog = eZDebug::alwaysLogMessage( self::LEVEL_DEPRECATED );
        $enabled = eZDebug::isDebugEnabled();
        if ( !$alwaysLog and !$enabled )
            return;

        $show = eZDebug::showMessage( self::SHOW_DEPRECATED );
        if ( !$alwaysLog and !$show )
            return;

        if ( is_object( $string ) || is_array( $string ) )
            $string = eZDebug::dumpVariable( $string );
        $string = (string)$string;

        // Counted every time, as a deprecation and, as before, as a warning
        if ( !isset( $GLOBALS['eZDebugDeprecatedCount'] ) )
            $GLOBALS['eZDebugDeprecatedCount'] = 0;
        ++$GLOBALS['eZDebugDeprecatedCount'];
        $GLOBALS['eZDebugWarning'] = true;
        if ( !isset( $GLOBALS['eZDebugWarningCount'] ) )
            $GLOBALS['eZDebugWarningCount'] = 0;
        ++$GLOBALS['eZDebugWarningCount'];

        // Written once per message and request. Kept in $GLOBALS, which a persistent worker (Velocity) gives
        // back as it was before the request, so nothing is carried into the next one; reset() empties it too.
        $key = md5( $label . "\0" . $string );
        if ( isset( $GLOBALS['eZDebugDeprecatedSeen'][$key] ) )
            return;
        $GLOBALS['eZDebugDeprecatedSeen'][$key] = true;

        $debug = eZDebug::instance();
        if ( $debug->HandleType == self::HANDLE_TO_PHP )
        {
            // If we get here only because of $alwaysLog we should not trigger a PHP error
            if ( $enabled and $show )
            {
                if ( $label )
                    $string = "$label: $string";
                trigger_error( $string, E_USER_DEPRECATED );
            }
        }
        else
        {
            // write() keeps no LEVEL_DEPRECATED entry for the report; it only writes the file
            $debug->write( $string, self::LEVEL_DEPRECATED, $label, $backgroundClass, $alwaysLog );
        }
    }

    /**
     * How many deprecations this request wrote (or would have, but for the once-per-message rule), see
     * writeDeprecated(). 0 with DeprecatedLog=disabled: they are warnings then.
     *
     * @return int
     */
    static function deprecatedCount()
    {
        return isset( $GLOBALS['eZDebugDeprecatedCount'] ) ? (int)$GLOBALS['eZDebugDeprecatedCount'] : 0;
    }

    /**
     * Whether deprecations go to deprecated.log (site.ini [DebugSettings] DeprecatedLog, passed in by
     * updateSettings() as 'deprecated-log'); true until the settings say otherwise.
     *
     * @return bool
     */
    static function isDeprecatedLogEnabled()
    {
        return !isset( $GLOBALS['eZDebugDeprecatedLog'] ) || $GLOBALS['eZDebugDeprecatedLog'];
    }

    /*!
      \static
      Writes a debug error.

      The global variable \c 'eZDebugError' will be set to \c true if the notice is added.
      \param $label This label will be associated with the notice, e.g. to say where the notice came from.
    */
    static function writeError( $string, $label = "", $backgroundClass = "" )
    {
        $alwaysLog = eZDebug::alwaysLogMessage( self::LEVEL_ERROR );
        $enabled = eZDebug::isDebugEnabled();
        if ( !$alwaysLog and !$enabled )
            return;

        $show = eZDebug::showMessage( self::SHOW_ERROR );
        if ( !$alwaysLog and !$show )
            return;

        if ( is_object( $string ) || is_array( $string ) )
            $string = eZDebug::dumpVariable( $string );

        $GLOBALS['eZDebugError'] = true;
        if ( !isset( $GLOBALS['eZDebugErrorCount'] ) )
            $GLOBALS['eZDebugErrorCount'] = 0;
        ++$GLOBALS['eZDebugErrorCount'];

        $debug = eZDebug::instance();
        if ( $debug->HandleType == self::HANDLE_TO_PHP )
        {
            // If we get here only because of $alwaysLog we should not trigger a PHP error
            if ( $enabled and $show )
            {
                if ( $label )
                    $string = "$label: $string";
                eZFatalUserError::raise( $string );
            }
        }
        else
        {
            $debug->write( $string, self::LEVEL_ERROR, $label, $backgroundClass, $alwaysLog );
        }
    }

    /*!
      \static
      Writes a debug message.

      The global variable \c 'eZDebugDebug' will be set to \c true if the notice is added.
      \param $label This label will be associated with the notice, e.g. to say where the notice came from.
    */
    static function writeDebug( $string, $label = "", $backgroundClass = "" )
    {
        $alwaysLog = eZDebug::alwaysLogMessage( self::LEVEL_DEBUG );
        $enabled = eZDebug::isDebugEnabled();
        if ( !$alwaysLog and !$enabled )
            return;

        $show = eZDebug::showMessage( self::SHOW_DEBUG );
        if ( !$alwaysLog and !$show )
            return;

        if ( is_object( $string ) || is_array( $string ) )
            $string = eZDebug::dumpVariable( $string );

        $GLOBALS['eZDebugDebug'] = true;
        if ( !isset( $GLOBALS['eZDebugDebugCount'] ) )
            $GLOBALS['eZDebugDebugCount'] = 0;
        ++$GLOBALS['eZDebugDebugCount'];

        $debug = eZDebug::instance();
        if ( $debug->HandleType == self::HANDLE_TO_PHP )
        {
            // If we get here only because of $alwaysLog we should not trigger a PHP error
            if ( $enabled and $show )
            {
                if ( $label )
                    $string = "$label: $string";
                trigger_error( $string, E_USER_NOTICE );
            }
        }
        else
        {
            $debug->write( $string, self::LEVEL_DEBUG, $label, $backgroundClass, $alwaysLog );
        }
    }

    /*!
      \static
      \private
      Dumps the variables contents using the var_dump function
    */
    static function dumpVariable( $var )
    {
        // If we have var_export (PHP >= 4.2.0) we use the instead
        // provides better output, doesn't require output buffering
        // and doesn't get mangled by Xdebug

        // dl: we should always use 'var_dump' since 'var_export' is
        // unable to handle recursion properly.
        //if ( function_exists( 'var_export' ) )
        //    return var_export( $var, true );

        ob_start();
        var_dump( $var );
        $variableContents = '';
        if ( extension_loaded( 'xdebug' ) )
           $variableContents = self::XDEBUG_SIGNATURE;
        $variableContents .= ob_get_contents();
        ob_end_clean();
        return $variableContents;
    }

    /*!
     Enables/disables the use of external CSS. If false the classic HTML report links
     design/standard/stylesheets/debug.css itself; true means the design loads it.
    */
    static function setUseExternalCSS( $use )
    {
        eZDebug::instance()->UseCSS = $use;
    }

    /*!
     Determines the way messages are output, the \a $output parameter
     is self::OUTPUT_MESSAGE_SCREEN and self::OUTPUT_MESSAGE_STORE ored together.
    */
    function setMessageOutput( $output )
    {
        $this->MessageOutput = $output;
    }

    function setStoreLog( $store )
    {
        $this->StoreLog = $store;
    }

    /*!
      Adds a new timing point for the benchmark report.
    */
    static function addTimingPoint( $description = "" )
    {
        if ( !eZDebug::isDebugEnabled() )
            return;
        if ( !eZDebug::showMessage( self::SHOW_TIMING_POINT ) )
            return;

        $time = microtime( true );
        $debug = eZDebug::instance();

        $usedMemory = 0;
        if ( function_exists( "memory_get_usage" ) )
            $usedMemory = memory_get_usage();
        $tp = array( "Time" => $time,
                     "Description" => $description,
                     "MemoryUsage" => $usedMemory );
        $debug->TimePoints[] = $tp;
        $desc = "Timing Point: $description";
        // The last timing point is written before the first message of a request as context, into debug.log
        // only: in error.log, warning.log and notice.log it counted as an entry of its own, a "Timing Point:
        // Module start" line with no problem in it ahead of every first error, warning or notice.
        foreach ( array( self::LEVEL_DEBUG ) as $lvl )
        {
            if ( isset( $debug->TmpTimePoints[$lvl] ) )
                $debug->TmpTimePoints[$lvl] = array();
            if ( $debug->TmpTimePoints[$lvl] === false and
                 $debug->isLogFileEnabled( $lvl ) )
            {
                $files = $debug->logFiles();
                $file = $files[$lvl];
                $debug->writeFile( $file, $desc, $lvl );
            }
            else
                array_push( $debug->TmpTimePoints[$lvl],  $tp );
        }
        $debug->write( $description, self::LEVEL_TIMING_POINT );
    }

    /*!
      \private
      Writes a debug log message.
    */
    function write( $string, $verbosityLevel = self::LEVEL_NOTICE, $label = "", $backgroundClass = "", $alwaysLog = false )
    {
        $enabled = eZDebug::isDebugEnabled();
        if ( !$alwaysLog and !$enabled )
            return;
        switch ( $verbosityLevel )
        {
            case self::LEVEL_NOTICE:
            case self::LEVEL_WARNING:
            case self::LEVEL_ERROR:
            case self::LEVEL_DEBUG:
            case self::LEVEL_TIMING_POINT:
            case self::LEVEL_STRICT:
            case self::LEVEL_DEPRECATED:
                break;

            default:
                $verbosityLevel = self::LEVEL_ERROR;
            break;
        }
        if ( $this->MessageOutput & self::OUTPUT_MESSAGE_SCREEN and $enabled )
        {
            print( "$verbosityLevel: $string ($label)\n" );
        }
        $files = $this->logFiles();
        $fileName = false;
        if ( isset( $files[$verbosityLevel] ) )
            $fileName = $files[$verbosityLevel];
        if ( $this->MessageOutput & self::OUTPUT_MESSAGE_STORE or $alwaysLog )
        {
            // A deprecation is only written to its log file, never kept for the report (writeDeprecated())
            if ( ! eZDebug::isLogOnlyEnabled() and $enabled and $verbosityLevel !== self::LEVEL_DEPRECATED )
            {
                $ip = eZSys::clientIP();
                if ( !$ip )
                    $ip = eZSys::serverVariable( 'HOSTNAME', true );
                $this->DebugStrings[] = array( "Level" => $verbosityLevel,
                                               "IP" => $ip,
                                               "Time" => time(),
                                               "Label" => $label,
                                               "String" => $string,
                                               "BackgroundClass" => $backgroundClass );
            }

            if ( $fileName !== false )
            {
                $timePoints = $this->TmpTimePoints[$verbosityLevel];
                if ( is_array( $timePoints ) )
                {
                    if ( $this->isLogFileEnabled( $verbosityLevel ) )
                    {
                        foreach ( $timePoints as $tp )
                        {
                            $desc = "Timing Point: " . $tp["Description"];
                            $this->writeFile( $fileName, $desc, $verbosityLevel, $alwaysLog );
                        }
                    }
                    $this->TmpTimePoints[$verbosityLevel] = false;
                }
                if ( $this->isLogFileEnabled( $verbosityLevel ) )
                {
                    $string = "$label:\n$string";
                    $this->writeFile( $fileName, $string, $verbosityLevel, $alwaysLog );
                }
            }
        }
    }

    /*!
     \static
     \return the maxium size for a log file in bytes.
    */
    static function maxLogSize()
    {
        if ( isset( $GLOBALS['eZDebugMaxLogSize'] ) )
        {
            return $GLOBALS['eZDebugMaxLogSize'];
        }
        else if ( defined( 'EZPUBLISH_LOG_MAX_FILE_SIZE' ) )
        {
            self::setMaxLogSize( (int)EZPUBLISH_LOG_MAX_FILE_SIZE );
            return (int)EZPUBLISH_LOG_MAX_FILE_SIZE;
        }
        $fromINI = class_exists( 'eZLog' ) ? eZLog::fileSetting( 'LogFileMaxSize', 1 ) : null;
        return $fromINI !== null ? $fromINI : self::MAX_LOGFILE_SIZE;
    }

    /*!
     \static
     Sets the maxium size for a log file to \a $size.
    */
    static function setMaxLogSize( $size )
    {
        $GLOBALS['eZDebugMaxLogSize'] = $size;
    }

    /*!
     \static
     \return the maxium number of logrotate files to keep.
    */
    static function maxLogrotateFiles()
    {
        if ( isset( $GLOBALS['eZDebugMaxLogrotateFiles'] ) )
        {
            return $GLOBALS['eZDebugMaxLogrotateFiles'];
        }
        else if ( defined( 'EZPUBLISH_LOG_ROTATE_FILES' ) )
        {
            self::setLogrotateFiles( (int)EZPUBLISH_LOG_ROTATE_FILES );
            return (int)EZPUBLISH_LOG_ROTATE_FILES;
        }
        $fromINI = class_exists( 'eZLog' ) ? eZLog::fileSetting( 'LogFileRotateCount', 0 ) : null;
        return $fromINI !== null ? $fromINI : self::MAX_LOGROTATE_FILES;
    }

    /*!
     \static
     Sets the maxium number of logrotate files to keep to \a $files.
    */
    static function setLogrotateFiles( $files )
    {
        $GLOBALS['eZDebugMaxLogrotateFiles'] = $files;
    }

    /**
     * Rotates a log file as eZLog::rotateLog() does (expLogRotator), keeping maxLogrotateFiles() archives.
     *
     * @param string $fileName
     * @param int $minSize rotate only when the file is still larger than this under the lock (0: always)
     * @return bool|null true when rotated (or another process did meanwhile), false when not (also when no longer bigger than $minSize), null when switched off
     */
    static function rotateLog( $fileName, $minSize = 0 )
    {
        $maxLogrotateFiles = eZDebug::maxLogrotateFiles();
        if ( $maxLogrotateFiles == 0 )
        {
            return null;
        }
        if ( class_exists( 'expLogRotator' ) )
        {
            $compress = class_exists( 'eZLog' ) ? eZLog::compressArchives() : false;
            $result = expLogRotator::rotate( $fileName, $maxLogrotateFiles, array( 'compress' => $compress, 'minSize' => (int)$minSize ) );
            return $result['ok'] || $result['error'] === 'moved';
        }
        // A process that loaded its classes before expLogRotator existed (a long running worker)
        for ( $i = $maxLogrotateFiles; $i > 0; --$i )
        {
            $logRotateName = $fileName . '.' . $i;
            if ( file_exists( $logRotateName ) )
            {
                if ( $i == $maxLogrotateFiles )
                {
                    @unlink( $logRotateName );
                }
                else
                {
                    @rename( $logRotateName, $fileName . '.' . ( $i + 1 ) );
                }
            }
        }
        if ( file_exists( $fileName ) )
        {
            return @rename( $fileName, $fileName . '.1' );
        }
        return false;
    }

    /*!
     \private
     Writes the log message $string to the file $fileName.
    */
    function writeFile( &$logFileData, &$string, $verbosityLevel, $alwaysLog = false )
    {
        $enabled = eZDebug::isDebugEnabled();
        if ( !$alwaysLog and !$enabled )
            return;
        if ( !$alwaysLog and !$this->isLogFileEnabled( $verbosityLevel ) )
            return;
        // #16915: site.ini [DebugSettings] LogOutput=stderr|both sends the entry to standard error (expLogStream)
        if ( class_exists( 'expLogStream' ) )
        {
            expLogStream::write( expLogStream::debugLevel( $verbosityLevel ), $logFileData[1], $string );
            if ( !expLogStream::writesFiles() )
                return;
        }
        $oldHandleType = eZDebug::setHandleType( self::HANDLE_TO_PHP );
        $logDir = $logFileData[0];
        $logName = $logFileData[1];
        $fileName = $logDir . $logName;
        if ( !file_exists( $logDir ) )
        {
            eZDir::mkdir( $logDir, false, true );
        }
        $oldumask = @umask( eZFile::creationUmask() );
        clearstatcache( true, $fileName );
        $fileExisted = file_exists( $fileName );
        if ( $fileExisted and
             filesize( $fileName ) > eZDebug::maxLogSize() )
        {
            if ( eZDebug::rotateLog( $fileName, eZDebug::maxLogSize() ) )
                $fileExisted = file_exists( $fileName );
        }
        $text = class_exists( 'expLogStream' ) ? expLogStream::mask( (string)$string, expLogStream::secrets() ) : $string;
        if ( self::$LogContext !== '' )
        {
            // While a setup runs, an entry the same as the one before it in this
            // file is counted instead of written again; the count follows it as
            // one entry when something else is written or the setup ends.
            if ( isset( self::$LogRepeat[$fileName] ) && self::$LogRepeat[$fileName]['string'] === $string )
            {
                self::$LogRepeat[$fileName]['count']++;
                self::$LogRepeat[$fileName]['last'] = date( 'H:i:s' );
                @umask( $oldumask );
                eZDebug::setHandleType( $oldHandleType );
                return;
            }
            self::flushLogRepeats( $fileName );
            self::$LogRepeat[$fileName] = array( 'string' => $string, 'count' => 0, 'last' => '' );
            $text .= "\n    (" . self::$LogContext . ")";
        }
        $logFile = @fopen( $fileName, "a" );
        if ( $logFile )
        {
            $time = date( "M d Y H:i:s", strtotime( "now" ) );
            $ip = eZSys::clientIP();
            if ( !$ip )
                $ip = eZSys::serverVariable( 'HOSTNAME', true );
            // The request's full address (or a script's command line) after the client IP, so a logged
            // problem can be repeated: eZLog::requestContext()
            $notice = "[ " . $time . " ] [" . $ip . "] [" . ( class_exists( "eZLog" ) ? eZLog::siteAccessName() . "] [" . eZLog::requestContext() : "-] [" ) . "] " . $text . "\n";
            @fwrite( $logFile, $notice );
            @fclose( $logFile );
            if ( !$fileExisted )
            {
                $ini = eZINI::instance();
                $permissions = octdec( $ini->variable( 'FileSettings', 'LogFilePermissions' ) );
                @chmod( $fileName, eZFile::fileMode( $permissions ) );
            }
            @umask( $oldumask );
        }
        else
        {
            @umask( $oldumask );
            $logEnabled = $this->isLogFileEnabled( $verbosityLevel );
            $this->setLogFileEnabled( false, $verbosityLevel );
            if ( $verbosityLevel != self::LEVEL_ERROR or
                 $logEnabled )
            {
                eZDebug::setHandleType( $oldHandleType );
                $this->writeError( "Cannot open log file '$fileName' for writing\n" .
                                   "The web server must be allowed to modify the file.\n" .
                                   "File logging for '$fileName' is disabled." , 'eZDebug::writeFile' );
            }
        }
        eZDebug::setHandleType( $oldHandleType );
    }

    /**
     * What is running, appended to every entry written to a log file until it
     * is set to '' again: a setup sets its run id and step here, so each entry
     * it causes in error.log says which run and step it came from. While it is
     * set, identical entries in a row are written once, with their count.
     *
     * @param string $context
     */
    static function setLogContext( $context )
    {
        self::flushLogRepeats();
        self::$LogContext = trim( str_replace( array( "\r", "\n" ), ' ', (string)$context ) );
        if ( self::$LogContext !== '' && self::$LogContextShutdown !== eZExecution::requestKey() )
        {
            // A setup that ends in a fatal error still gets its last count written
            register_shutdown_function( array( 'eZDebug', 'flushLogRepeats' ) );
            // per request: a Velocity worker runs and forgets the shutdown functions at the end of each one
            self::$LogContextShutdown = eZExecution::requestKey();
        }
    }

    /** @return string the context setLogContext() set, '' when none */
    static function logContext()
    {
        return self::$LogContext;
    }

    /**
     * Writes how often the last entry of each log file (or of $fileName only)
     * was repeated, when it was.
     *
     * @param string|null $fileName
     */
    static function flushLogRepeats( $fileName = null )
    {
        foreach ( self::$LogRepeat as $file => $repeat )
        {
            if ( $fileName !== null && $file !== $fileName )
                continue;
            unset( self::$LogRepeat[$file] );
            if ( $repeat['count'] < 1 )
                continue;
            $ip = eZSys::clientIP();
            if ( !$ip )
                $ip = eZSys::serverVariable( 'HOSTNAME', true );
            $line = "[ " . date( "M d Y H:i:s" ) . " ] [" . $ip . "] [" . ( class_exists( "eZLog" ) ? eZLog::siteAccessName() . "] [" . eZLog::requestContext() : "-] [" ) . "] eZDebug:\n" .
                    sprintf( self::REPEAT_MESSAGE, $repeat['count'], $repeat['count'] === 1 ? 'time' : 'times', $repeat['last'] ) .
                    ( self::$LogContext !== '' ? "\n    (" . self::$LogContext . ")" : '' ) . "\n";
            @file_put_contents( $file, $line, FILE_APPEND );
        }
    }

    /*!
     \static
     Enables or disables logging to file for a given message type.
     If \a $types is not supplied it will do the operation for all types.
    */
    static function setLogFileEnabled( $enabled, $types = false )
    {
        $instance = eZDebug::instance();
        if ( $types === false )
        {
            $types = $instance->messageTypes();
        }
        if ( !is_array( $types ) )
        {
            $types = array( $types );
        }
        foreach ( $types as $type )
        {
            $instance->LogFileEnabled[$type] = $enabled;
        }
    }

    /*!
     \return true if the message type \a $type has logging to file enabled.
     \sa isGlobalLogFileEnabled, setIsLogFileEnabled
    */
    function isLogFileEnabled( $type )
    {
        if ( !$this->isGlobalLogFileEnabled() )
            return false;
        return $this->LogFileEnabled[$type];
    }

    /*!
     \return true if the message type \a $type has logging to file enabled.
     \sa isLogFileEnabled, setIsGlobalLogFileEnabled
    */
    function isGlobalLogFileEnabled()
    {
        return $this->GlobalLogFileEnabled;
    }

    /*!
     Sets whether the logfile \a $type is enabled or disabled to \a $enabled.
     \sa isLogFileEnabled
    */
    function setIsLogFileEnabled( $type, $enabled )
    {
        $this->LogFileEnabled[$type] = $enabled;
    }

    /*!
     Sets whether logfiles are enabled or disabled globally. Sets the value to \a $enabled.
     \sa isLogFileEnabled, isGlobalLogFileEnabled
    */
    function setIsGlobalLogFileEnabled( $enabled )
    {
        $this->GlobalLogFileEnabled = $enabled;
    }

    /*!
     Sets whether debug output should be logged only
    */
    function setLogOnly( $enabled )
    {
        $GLOBALS['eZDebugLogOnly'] = $enabled;
    }

    /*!
     \return an array with the available message types.
    */
    function messageTypes()
    {
        return $this->MessageTypes;
    }

    /*!
     Returns an associative array of all the log files used by this class
     where each key is the debug level (self::LEVEL_NOTICE, self::LEVEL_WARNING or self::LEVEL_ERROR or self::LEVEL_DEBUG).
    */
    function logFiles()
    {
        return $this->LogFiles;
    }

    /*!
     \static
     \return true if debug should be enabled.
     \note Will return false until the real settings has been updated with updateSettings()
    */
    static function isDebugEnabled()
    {
        if ( isset( $GLOBALS['eZDebugEnabled'] ) )
        {
            return $GLOBALS['eZDebugEnabled'];
        }

        return false;
    }

    /**
     * Whether this request's statistics are collected: the accumulators (page time, SQL statements and their time)
     * and the render statistics (expRenderStats: view cache, cache-blocks, the template tree). True with debug output
     * on, and also without it for a user one of site.ini [DebugSettings] CollectStatsPolicyList[] matches
     * (expRenderStats::checkCollectByPolicy()), for a tool of theirs to show; nothing is printed then and no message
     * is kept.
     *
     * @return bool
     */
    static function isCollecting()
    {
        return !empty( $GLOBALS['eZDebugEnabled'] ) || !empty( $GLOBALS['eZDebugCollect'] );
    }

    /*!
     \static
     \return true if there should only be logging of debug strings to file.
     \note Will return false until the real settings has been updated with updateSettings()
    */
    static function isLogOnlyEnabled()
    {
        if ( isset( $GLOBALS['eZDebugLogOnly'] ) )
        {
            return $GLOBALS['eZDebugLogOnly'];
        }

        return false;
    }

    /*!
     \static
     Determine if an ipaddress is in a network. E.G. 120.120.120.120 in 120.120.0.0/24.
     \return true or false.
    */
    static function isIPInNet( $ipaddress, $network, $mask = 24 )
    {
        $lnet = ip2long( $network );
        $lip = ip2long( $ipaddress );
        $binnet = str_pad( decbin( $lnet ), 32, '0', STR_PAD_LEFT );
        $firstpart = substr( $binnet, 0, $mask );
        $binip = str_pad( decbin( $lip ), 32, '0', STR_PAD_LEFT );
        $firstip = substr( $binip, 0, $mask );
        return( strcmp( $firstpart, $firstip ) == 0 );
    }

    /**
     * Determine if an IPv6 ipaddress is in a network. E.G. 2620:0:860:2:: in 2620:0:860:2::/64
     *
     * @param string $ipAddress IP Address
     * @param string $ipAddressRange IP Address Range
     * @return bool Returns true if address is in the network and false if not in the network
     */
    private static function isIPInNetIPv6( $ipAddress, $ipAddressRange )
    {
        // Split the ip addres range into network part and netmask number
        list( $ipAddressRangeNetworkPrefix, $networkMaskBits ) = explode( '/', $ipAddressRange );

        // Convert ip addresses to their binary representations, truncate to the specified network mask length
        $binaryIpAddressRangeNetworkPrefix = substr( self::packedToBin( inet_pton( $ipAddressRangeNetworkPrefix ) ), 0, $networkMaskBits );
        $binaryIpAddressNetworkPrefix = substr( self::packedToBin( inet_pton( $ipAddress ) ), 0, $networkMaskBits );

        return $binaryIpAddressRangeNetworkPrefix === $binaryIpAddressNetworkPrefix;
    }

    /**
     * Turns the 'packed' output of inet_pton into a full binary representation
     *
     * @param string $packedIPAddress Packed ip address in binary string form
     * @return string Returns binary string representation
     */
     private static function packedToBin( $packedIPAddress )
     {
        $binaryIPAddress = '';

        // In PHP v5.5 (and up) the unpack function's returned value formats behavior differs
        if ( version_compare( PHP_VERSION, '5.5.0-dev', '>=' ) )
        {
            // Turns the space padded string into an array of the unpacked in_addr representation
            // In PHP v5.5 format 'a' retains trailing null bytes
            $unpackedIPAddress = unpack( 'a16', $packedIPAddress );
        }
        else
        {
            // Turns the space padded string into an array of the unpacked in_addr representation
            // In PHP v5.4 <= format 'A' retains trailing null bytes
            $unpackedIPAddress = unpack( 'A16', $packedIPAddress );
        }
        $unpackedIPAddressArray = str_split( $unpackedIPAddress[1] );

        // Get each characters ascii number, then turn that number into a binary
        // and pad it with 0's to the left if it isn't 8 digits long
        foreach( $unpackedIPAddressArray as $character )
        {
            $binaryIPAddress .= str_pad( decbin( ord( $character ) ), 8, '0', STR_PAD_LEFT );
        }

        return $binaryIPAddress;
     }

    /*!
     \static
     Updates the settings for debug handling with the settings array \a $settings.
     The array must contain the following keys.
     - debug-enabled - boolean which controls debug handling
     - debug-by-ip   - boolean which controls IP controlled debugging
     - debug-ip-list - array of IPs which gets debug
     - debug-by-user - boolean which controls userID controlled debugging
     - debug-user-list - array of UserIDs which gets debug
    */
    static function updateSettings( $settings )
    {
        // Make sure errors are handled by PHP when we read, including our own debug output.
        $oldHandleType = eZDebug::setHandleType( self::HANDLE_TO_PHP );

        if ( isset( $settings['debug-log-files-enabled'] ) )
        {
            $GLOBALS['eZDebugLogFileEnabled'] = $settings['debug-log-files-enabled'];
            if ( isset( $GLOBALS["eZDebugGlobalInstance"] ) )
                $GLOBALS["eZDebugGlobalInstance"]->GlobalLogFileEnabled = $settings['debug-log-files-enabled'];
        }

        if ( isset( $settings['debug-styles'] ) )
        {
            $GLOBALS['eZDebugStyles'] = $settings['debug-styles'];
        }

        if ( isset( $settings['always-log'] ) and
             is_array( $settings['always-log'] ) )
        {
            $GLOBALS['eZDebugAlwaysLog'] = $settings['always-log'];
        }

        if ( isset( $settings['log-only'] ) )
        {
            $GLOBALS['eZDebugLogOnly'] = ( $settings['log-only'] == 'enabled' );
        }

        // site.ini [DebugSettings] DeprecatedLog: deprecations to deprecated.log (enabled), or as warnings (disabled)
        if ( isset( $settings['deprecated-log'] ) )
        {
            $GLOBALS['eZDebugDeprecatedLog'] = is_bool( $settings['deprecated-log'] ) ? $settings['deprecated-log'] : ( $settings['deprecated-log'] !== 'disabled' );
        }

        $GLOBALS['eZDebugAllowedByIP'] = ( isset( $settings['debug-by-ip'] ) && $settings['debug-by-ip'] ) ? self::isAllowedByCurrentIP( $settings['debug-ip-list'] ) : true;

        // updateSettings is meant to be called before the user session is started
        // so we do not take debug-by-user into account yet, but store the debug-user-list in $GLOBALS
        // so it can be used in the final check, done by checkDebugByUser()
        if ( isset( $settings['debug-by-user'] ) && $settings['debug-by-user'] )
        {
            $GLOBALS['eZDebugUserIDList'] = $settings['debug-user-list'] ? $settings['debug-user-list'] : array();
        }

        $GLOBALS['eZDebugAllowed'] = $GLOBALS['eZDebugAllowedByIP'];
        $GLOBALS['eZDebugEnabled'] = $settings['debug-enabled'] && $GLOBALS['eZDebugAllowedByIP'];
        // collecting without output is decided per request, after the user is known (expRenderStats::checkCollectByPolicy())
        $GLOBALS['eZDebugCollect'] = false;

        // A page a static publishing build fetches from this server, with its signed header (expStaticBuildSignature):
        // no debug output, as a visitor outside DebugIPList[] sees it. It only ever turns debug output off.
        // class_exists: a Velocity worker started before the class was added keeps the debug settings as they are.
        if ( class_exists( 'expStaticBuildSignature' ) && expStaticBuildSignature::noDebugRequested() )
            expStaticBuildSignature::applyNoDebug();

        eZDebug::setHandleType( $oldHandleType );
    }

    /*!
      \static
      Final checking for debug by user id.
      Checks if we should enable debug.

      Returns false if debug-by-user is not active, was already checked before
      or if there is no current user. Returns true otherwise.
    */
    static function checkDebugByUser()
    {
        if ( !isset( $GLOBALS['eZDebugUserIDList'] ) ||
             !is_array( $GLOBALS['eZDebugUserIDList'] ) )
        {
            return false;
        }
        else
        {
            $currentUserID = eZUser::currentUserID();

            if ( !$currentUserID )
            {
                return false;
            }
            else
            {
                $GLOBALS['eZDebugAllowedByUser'] = in_array( $currentUserID, $GLOBALS['eZDebugUserIDList'] );

                if ( $GLOBALS['eZDebugAllowed'] )
                {
                    $GLOBALS['eZDebugAllowed'] = $GLOBALS['eZDebugAllowedByUser'];
                }

                if ( $GLOBALS['eZDebugEnabled'] )
                {
                    $GLOBALS['eZDebugEnabled'] = $GLOBALS['eZDebugAllowedByUser'];
                }

                unset( $GLOBALS['eZDebugUserIDList'] );

                return true;
            }
        }
    }

    /*!
      \static
      Prints the debug report, or returns it as a string when \a $returnReport is true.
      With \a $newWindow the report is written to var/cache/debug.html and a script that
      opens it in a window of its own is printed.
    */
    static function printReport( $newWindow = false, $as_html = true, $returnReport = false,
                           $allowedDebugLevels = false, $useAccumulators = true, $useTiming = true, $useIncludedFiles = false )
    {
        if ( !self::isDebugEnabled() )
            return null;

        $debug = self::instance();
        // The report is needed as a string both to return it and to write it to the file the new window opens;
        // printReportInternal() prints it only when it is not asked to return it.
        $report = $debug->printReportInternal( $as_html, $returnReport || $newWindow, $allowedDebugLevels, $useAccumulators, $useTiming, $useIncludedFiles );

        if ( $newWindow == true )
        {
            $debugFilePath = eZDir::path( array( eZSys::varDirectory(), 'cache', 'debug.html' ) );
            $debugFileURL = $debugFilePath;
            eZURI::transformURI( $debugFileURL, true );
            print( "
<script type='text/javascript'>
<!--

(function()
{
    var debugWindow;

    if  (navigator.appName == \"Microsoft Internet Explorer\")
    {
        //Microsoft Internet Explorer
        debugWindow = window.open( '$debugFileURL', 'ezdebug', 'width=500,height=550,status,scrollbars,resizable,screenX=0,screenY=20,left=20,top=40');
        debugWindow.document.close();
        debugWindow.location.reload();
    }
    else if (navigator.appName == \"Opera\")
    {
        //Opera
        debugWindow = window.open( '', 'ezdebug', 'width=500,height=550,status,scrollbars,resizable,screenX=0,screenY=20,left=20,top=40');
        debugWindow.location.href=\"$debugFileURL\";
        debugWindow.navigate(\"$debugFileURL\");
    }
    else
    {
        //Mozilla, Firefox, etc.
        debugWindow = window.open( '', 'ezdebug', 'width=500,height=550,status,scrollbars,resizable,screenX=0,screenY=20,left=20,top=40');
        debugWindow.document.location.href=\"$debugFileURL\";
    };
})();

// -->
</script>
" );
            $header = "<!DOCTYPE html><html><head><title>Exp Debug</title></head><body>";
            $footer = "</body></html>";
            $fullPage = ezpEvent::getInstance()->filter( 'response/output', $header . $report . $footer );
            file_put_contents( $debugFilePath, $fullPage );
        }
        else
        {
            if ( $returnReport )
                return $report;
        }
        return null;
    }

    /*!
     Sets the time of the start of the script ot \a $time.
     If \a $time is not supplied it gets the current \c microtime( true ).
     This is used to calculate total execution time and percentages.
    */
    static function setScriptStart( $time = false )
    {
        if ( $time == false )
            $time = microtime( true );
        $debug = eZDebug::instance();
        $debug->ScriptStart = $time;
    }

    /*!
       Sets the time of the stop of the script ot \a $time.
       If \a $time is not supplied it gets the current \c microtime( true ).
       This is used to calculate total execution time and percentages.
    */
    static function setScriptStop( $time = false )
    {
        if ( $time === false )
            $time = microtime( true );
        $debug = eZDebug::instance();
        $debug->ScriptStop = $time;
    }

    /*!
      Creates an accumulator group with key \a $key and group name \a $name.
      If \a $name is not supplied name is taken from \a $key.
    */
    static function createAccumulatorGroup( $key, $name = false )
    {
        if ( !eZDebug::isCollecting() )
            return;
        if ( $name == '' or
             $name === false )
            $name = $key;
        $debug = eZDebug::instance();
        if ( !array_key_exists( $key, $debug->TimeAccumulatorList ) )
            $debug->TimeAccumulatorList[$key] = array( 'name' => $name,  'time' => 0, 'count' => 0, 'is_group' => true, 'in_group' => false );
        if ( !array_key_exists( $key, $debug->TimeAccumulatorGroupList ) )
            $debug->TimeAccumulatorGroupList[$key] = array();
    }

    /*!
     Creates a new accumulator entry if one does not already exist and initializes with default data.
     If \a $name is not supplied name is taken from \a $key.
     If \a $inGroup is supplied it will place the accumulator under the specified group.
    */
    static function createAccumulator( $key, $inGroup = false, $name = false )
    {
        if ( !eZDebug::isCollecting() )
            return;
        if ( $name == '' or
             $name === false )
            $name = $key;
        $debug = eZDebug::instance();
        $isGroup = false;
        if ( array_key_exists( $key, $debug->TimeAccumulatorList ) and
             array_key_exists( $key, $debug->TimeAccumulatorGroupList ) )
            $isGroup = true;
        $debug->TimeAccumulatorList[$key] = array( 'name' => $name,  'time' => 0, 'count' => 0, 'is_group' => $isGroup, 'in_group' => $inGroup );
        if ( $inGroup !== false )
        {
            $groupKeys = array();
            if ( array_key_exists( $inGroup, $debug->TimeAccumulatorGroupList ) )
                $groupKeys = $debug->TimeAccumulatorGroupList[$inGroup];
            $debug->TimeAccumulatorGroupList[$inGroup] = array_unique( array_merge( $groupKeys, array( $key ) ) );
            if ( array_key_exists( $inGroup, $debug->TimeAccumulatorList ) )
                $debug->TimeAccumulatorList[$inGroup]['is_group'] = true;
        }
    }

    /*!
     Starts an time count for the accumulator \a $key.
     You can also specify a name which will be displayed.
    */
    static function accumulatorStart( $key, $inGroup = false, $name = false, $recursive = false )
    {
        if ( !eZDebug::isCollecting() )
            return;
        $startTime = microtime( true );
        $debug = eZDebug::instance();
        $key = $key === false ? 'Default Debug-Accumulator' : $key;
        if ( ! array_key_exists( $key, $debug->TimeAccumulatorList ) )
        {
            $debug->createAccumulator( $key, $inGroup, $name );
        }

        if ( $recursive )
        {
            if ( isset( $debug->TimeAccumulatorList[$key]['recursive_counter'] ) )
            {
                $debug->TimeAccumulatorList[$key]['recursive_counter']++;
                return;
            }
            $debug->TimeAccumulatorList[$key]['recursive_counter'] = 0;
        }

        $debug->TimeAccumulatorList[$key]['temp_time'] = $startTime;
    }

    /*!
     Stops a previous time count and adds the total time to the accumulator \a $key.
    */
    static function accumulatorStop( $key, $recursive = false )
    {
        if ( !eZDebug::isCollecting() )
            return;
        $stopTime = microtime( true );
        $debug = eZDebug::instance();
        $key = $key === false ? 'Default Debug-Accumulator' : $key;
        if ( ! array_key_exists( $key, $debug->TimeAccumulatorList ) )
        {
            eZDebug::writeWarning( "Accumulator '$key' does not exist, run eZDebug::accumulatorStart first", __METHOD__ );
            return;
        }
        $accumulator = $debug->TimeAccumulatorList[$key];
        if ( $recursive )
        {
            if ( isset( $accumulator['recursive_counter'] ) )
            {
                if ( $accumulator['recursive_counter'] > 0 )
                {
                    $accumulator['recursive_counter']--;
                    return;
                }
            }
        }
        $diffTime = $stopTime - $accumulator['temp_time'];
        $accumulator['time'] = $accumulator['time'] + $diffTime;
        ++$accumulator['count'];
        $debug->TimeAccumulatorList[$key] = $accumulator;
    }


    /*!
      \private
      Prints a full debug report with notice, warnings, errors and a timing report.
    */
    function printReportInternal( $as_html = true, $returnReport = true, $allowedDebugLevels = false,
                                  $useAccumulators = true, $useTiming = true, $useIncludedFiles = false )
    {
        // The HTML report is the "Exp Debug" bar (lib/ezutils/classes/expdebugbarreport.php): a pinned bar
        // with a summary and a tabbed panel over the same sections. Loaded by path, so a server whose
        // workers kept an older autoload array still finds it; without the file the classic report below.
        if ( $as_html && $this->UseDebugBar )
        {
            if ( !class_exists( 'expDebugBarReport', false ) && is_file( __DIR__ . '/expdebugbarreport.php' ) )
                require_once __DIR__ . '/expdebugbarreport.php';
            if ( class_exists( 'expDebugBarReport', false ) )
                return expDebugBarReport::render( $this, $returnReport, $allowedDebugLevels, $useAccumulators, $useTiming, $useIncludedFiles );
        }

        $reportStart = microtime( true );

        if ( isset( $GLOBALS['eZDebugStyles'] ) )
        {
            $styles = $GLOBALS['eZDebugStyles'];
        }
        else
        {
            $styles = array( 'strict' => false,
                             'strict-end' => false,
                             'warning' => false,
                             'warning-end' => false,
                             'error' => false,
                             'error-end' => false,
                             'debug' => false,
                             'debug-end' => false,
                             'notice' => false,
                             'notice-end' => false,
                             'timing' => false,
                             'timing-end' => false,
                             'mark' => false,
                             'mark-end' => false,
                             'emphasize' => false,
                             'emphasize-end' => false,
                             'bold' => false,
                             'bold-end' => false );
        }
        if ( !$allowedDebugLevels )
        {
            $allowedDebugLevels = array( self::LEVEL_NOTICE, self::LEVEL_WARNING, self::LEVEL_ERROR,
                                         self::LEVEL_DEBUG, self::LEVEL_TIMING_POINT, self::LEVEL_STRICT );
        }

        $startTime = $this->ScriptStart;
        if ( $this->ScriptStop == null )
        {
            $endTime = $reportStart;
        }
        else
        {
            $endTime = $this->ScriptStop;
        }
        $totalElapsed = $endTime - $startTime;
        if ( function_exists( 'memory_get_peak_usage' ) )
        {
            $peakMemory = memory_get_peak_usage( true );
        }

        if ( $returnReport )
        {
            ob_start();
        }

        if ( $as_html )
	{
	    $ini = eZINI::instance();

	    if( $ini->variable( 'DebugSettings', 'DebugByUser' ) == 'enabled' )
	    {
	        $byUser = " (By User)";
	    } else {
	        $byUser = false;
	    }
	    if( $ini->variable( 'DebugSettings', 'DebugByIP' ) == 'enabled' )
	    {
	        $byIP = " (By IP Address)";
	    } else {
	        $byIP = false;
	    }

            echo "<div id=\"debug\"><h2><a href=\"#debug-end\">Exp Debug " . $byUser . $byIP . "</a></h2>";
            echo "<div id=\"debug-details\">";

            if ( !$this->UseCSS )
            {
                $wwwDir = eZSys::wwwDir();
                echo "<link rel=\"stylesheet\" type=\"text/css\" href=\"$wwwDir/design/standard/stylesheets/debug.css\">\n";
            }
            echo "<table id='main-debug-table' title='Table for actual debug output, shows notices, warnings and errors'>";
        }

        $this->printTopReportsList();

        $hasLevel = array( self::LEVEL_NOTICE => false,
                           self::LEVEL_WARNING => false,
                           self::LEVEL_ERROR => false,
                           self::LEVEL_TIMING_POINT => false,
                           self::LEVEL_DEBUG => false,
                           self::LEVEL_STRICT => false );

        foreach ( $this->DebugStrings as $debug )
        {
            if ( !in_array( $debug['Level'], $allowedDebugLevels ) )
                continue;
            $time = date( "M d Y H:i:s", $debug['Time'] );

            $outputData = $this->OutputFormat[$debug["Level"]];
            if ( is_array( $outputData ) )
            {
                $identifierText = '';
                if ( !$hasLevel[$debug['Level']] )
                {
                    $hasLevel[$debug['Level']] = true;
                    $identifierText = ' id="' . $outputData['xhtml-identifier'] . '"';
                }
                $style = $outputData["style"];
                $name = $outputData["name"];
                $label = $debug["Label"];
                $bgclass = $debug["BackgroundClass"];
                $pre = ($bgclass != '' ? " class='$bgclass'" : '');
                if ( $as_html )
                {
                    $label = htmlspecialchars( (string)$label, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );

                    $contents = '';
                    if ( extension_loaded( 'xdebug' ) && ( strncmp( self::XDEBUG_SIGNATURE, $debug['String'], strlen( self::XDEBUG_SIGNATURE ) ) === 0 ) )
                        $contents = substr( $debug['String'], strlen( self::XDEBUG_SIGNATURE ) );
                    else
                        $contents = htmlspecialchars( (string)$debug['String'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );

                    echo "<tr class='$style'><td class='debugheader debuglabel'$identifierText><span>$name:</span> $label</td>
                                    <td class='debugheader debugtime'>$time</td></tr>
                                    <tr><td colspan='2'><pre$pre>" .  $contents . "</pre></td></tr>";
                }
                else
                {
                    echo $styles[$outputData['style']] . "$name:" . $styles[$outputData['style'].'-end'] . " ";
                    echo $styles['bold'] . "($label)" . $styles['bold-end'] . "\n" . $debug["String"] . "\n\n";
                }
            }
        }
        if ( $as_html )
        {
            echo "</table>";

            // Resources we always print out, just like log messages

            echo "<div id='main-resources'><h3>Main resources:</h3>";
            echo "<table id='debug_resources' title='Most important resource consumption indicators'>";
        }
        if ( $as_html )
        {
            echo "<tr class='data'><td>Total runtime</td><td>" .
                number_format( $totalElapsed, $this->TimingAccuracy ) . " sec</td></tr>";
        }
        else
        {
            echo "Total runtime: " .
                number_format( $totalElapsed, $this->TimingAccuracy ) . " sec\n";
        }
        if ( isset( $peakMemory ) )
        {
            if ( $as_html )
            {
                echo "<tr class='data'><td>Peak memory usage</td><td>" .
                    number_format( $peakMemory / 1024, $this->TimingAccuracy ) . " KB</td></tr>";
            }
            else
            {
                echo "Peak memory usage: " .
                    number_format( $peakMemory / 1024, $this->TimingAccuracy ) . " KB\n";
            }
        }
        $dbini = eZINI::instance();
        // note: we cannot use $db->databasename() because we get the same for mysql and mysqli
        $type = preg_replace( '/^ez/', '', $dbini->variable( 'DatabaseSettings', 'DatabaseImplementation' ) );
        $type .= '_query';
        if ( isset( $this->TimeAccumulatorList[$type] ) )
        {
            if ( $as_html )
            {
                echo "<tr class='data'><td>Database Queries</td><td>" .
                   $this->TimeAccumulatorList[$type]['count'] . "</td></tr>";
            }
            else
            {
                echo "Database Queries: " .
                    $this->TimeAccumulatorList[$type]['count'] . "\n";
            }
        }
        if ( $as_html )
        {
            echo "</table></div>";
        }

        if ( $useTiming )
        {
            if ( $as_html )
            {
                echo "<div id='timing-points'><h3>Timing points:</h3>";
                echo "<table id='timingpoints' title='Timing point stats'><tr><th>Checkpoint</th><th>Start (sec)</th><th>Duration (sec)</th><th>Memory at start (KB)</th><th>Memory used (KB)</th></tr>";
            }

            for ( $i = 0, $l = count( $this->TimePoints ); $i < $l; ++$i )
            {
                $point = $this->TimePoints[$i];
                $nextPoint = false;
                if ( isset( $this->TimePoints[$i + 1] ) )
                    $nextPoint = $this->TimePoints[$i + 1];
                $time = $point["Time"];
                $nextTime = false;
                $elapsed = $time - $startTime;

                $relMemory = 0;
                $memory = $point["MemoryUsage"];
                // Calculate relative time and memory usage
                if ( $nextPoint !== false )
                {
                    $nextTime = $nextPoint["Time"];
                    $relElapsed = $nextTime - $time;
                    $relElapsed = number_format( $relElapsed, $this->TimingAccuracy );

                    $nextMemory = $nextPoint["MemoryUsage"];
                    $relMemory = $nextMemory - $memory;
                    $relMemory = number_format( $relMemory / 1024, $this->TimingAccuracy );
                }
                else
                {
                    $relElapsed = $as_html ? '&nbsp;' : '';
                    $relMemory = $as_html ? '&nbsp;' : '';
                }

                // Convert memory usage to human readable
                $memory = number_format( $memory / 1024, $this->TimingAccuracy );
                $elapsed = number_format( $elapsed, $this->TimingAccuracy );

                if ( $as_html )
                {
                    echo "<tr class='data'><td>" . $point["Description"] . "</td>
                          <td class='num'>$elapsed</td><td class='num'>$relElapsed</td>
                          <td class='num'>$memory</td><td class='num'>$relMemory</td></tr>";
                }
                else
                {
                    echo $point["Description"] . ' ' . $elapsed . $relElapsed . "\n";
                }
            }

            if ( $as_html )
            {
                echo "</table></div>";
            }
        }

        if ( $useAccumulators )
        {
            $timeList = $this->TimeAccumulatorList;
            $groups = $this->TimeAccumulatorGroupList;
            $groupList = array();
            foreach ( $groups as $groupKey => $keyList )
            {
                if ( count( $keyList ) == 0 and
                    !array_key_exists( $groupKey, $timeList ) )
                    continue;
                $groupList[$groupKey] = array( 'name' => $groupKey );
                if ( array_key_exists( $groupKey, $timeList ) )
                {
                    if ( $timeList[$groupKey]['time'] != 0 )
                        $groupList[$groupKey]['time_data'] = $timeList[$groupKey];
                    $groupList[$groupKey]['name'] = $timeList[$groupKey]['name'];
                    unset( $timeList[$groupKey] );
                }
                $groupChildren = array();
                foreach ( $keyList as $timeKey )
                {
                    if ( array_key_exists( $timeKey, $timeList ) )
                    {
                        $groupChildren[] = $timeList[$timeKey];
                        unset( $timeList[$timeKey] );
                    }
                }
                $groupList[$groupKey]['children'] = $groupChildren;
            }
            if ( count( $timeList ) > 0 )
            {
                $groupList['general'] = array( 'name' => 'General',
                                               'children' => $timeList );
            }

            if ( $as_html )
            {
                echo "<div id='time-accumulators'><h3>Time accumulators:</h3>";
                echo "<table id='timeaccumulators' title='Detailed list of time accumulators'><tr><th>&nbsp;Accumulator</th><th>&nbsp;Duration (sec)</th><th>&nbsp;Duration (%)</th><th>&nbsp;Count</th><th>&nbsp;Average (sec)</th></tr>";
            }

            foreach ( $groupList as $group )
            {
                $groupName = $group['name'];
                $groupChildren = $group['children'];
                if ( count( $groupChildren ) == 0 and
                     !array_key_exists( 'time_data', $group ) )
                    continue;
                if ( $as_html )
                    echo "<tr class='group'><td class='groupname'>$groupName</td>";
                else
                    echo "Group " . $styles['mark'] . "$groupName:" . $styles['mark-end'] . " ";
                if ( array_key_exists( 'time_data', $group ) )
                {
                    $groupData = $group['time_data'];
                    $groupElapsed = number_format( ( $groupData['time'] ), $this->TimingAccuracy );
                    $groupPercent = number_format( ( $groupData['time'] * 100.0 ) / $totalElapsed, 1 );
                    $groupCount = $groupData['count'];
                    $groupAverage = number_format( ( $groupData['time'] / $groupData['count'] ), $this->TimingAccuracy );
                    if ( $as_html )
                    {
                        echo ( "<td class='num'>$groupElapsed</td>".
                               "<td class='num'>$groupPercent</td>".
                               "<td class='num'>$groupCount</td>".
                               "<td class='num'>$groupAverage</td>" );
                    }
                    else
                    {
                        echo $styles['emphasize'] . "$groupElapsed" . $styles['emphasize-end'] . " sec ($groupPercent%), $groupAverage avg sec ($groupCount)";
                    }
                }
                else if ( $as_html )
                {
                    echo ( "<td></td>".
                           "<td></td>".
                           "<td></td>".
                           "<td></td>" );
                }
                if ( $as_html )
                    echo "</tr>";
                else
                    echo "\n";

                foreach ( $groupChildren as $child )
                {
                    $childName = $child['name'];
                    $childElapsed = number_format( ( $child['time'] ), $this->TimingAccuracy );
                    $childPercent = number_format( ( $child['time'] * 100.0 ) / $totalElapsed, $this->PercentAccuracy );
                    $childCount = $child['count'];
                    $childAverage = 0.0;
                    if ( $childCount > 0 )
                    {
                        $childAverage = $child['time'] / $childCount;
                    }
                    $childAverage = number_format( $childAverage, $this->PercentAccuracy );

                    if ( $as_html )
                    {
                        echo ( "<tr class='data'>" .
                                         "<td>$childName</td>" .
                                         "<td class='num'>$childElapsed</td>" .
                                         "<td class='num'>$childPercent</td>" .
                                         "<td class='num'>$childCount</td>" .
                                         "<td class='num'>$childAverage</td>" .
                                         "</tr>" );
                    }
                    else
                    {
                        echo "$childName: " . $styles['emphasize'] . $childElapsed . $styles['emphasize-end'] . " sec ($childPercent%), $childAverage avg sec ($childCount)\n";
                    }
                }
            }

            if ( $as_html )
            {
                echo "<tr><td colspan=\"5\">Note: percentages do not add up to 100% because some accumulators overlap</td></tr>";
                echo "</table></div>";
            }
        }

        if ( $useIncludedFiles )
        {
            if ( $as_html )
            {
                echo "<div id='included-files'><h3>Included files:</h3><table id=\"debug_includes\" title='List of included php files used in the processing of this page'><tr><th>File</th></tr>";
            }
            else
            {
                echo $styles['emphasize'] . "Includes" . $styles['emphasize-end'] . "\n";
            }
            $phpFiles = get_included_files();
            $currentPathReg = preg_quote( realpath( "." ) );
            foreach ( $phpFiles as $phpFile )
            {
                if ( preg_match( "#^$currentPathReg/(.+)$#", $phpFile, $matches ) )
                    $phpFile = $matches[1];
                if ( $as_html )
                {
                    echo "<tr class='data'><td>$phpFile</td></tr>";
                }
                else
                {
                    echo "$phpFile\n";
                }
            }
            if ( $as_html )
            {
                echo "<tr class='summary'><td>Number of files included: " . count( $phpFiles ) . "</td></tr>";
                echo "</table></div>";
            }
        }

        $this->printBottomReportsList( $as_html );

        if ( $as_html )
        {
            $reportStop = microtime( true );
            $reportTime = number_format( $reportStop - $reportStart, 4 );
            echo "<p class='debugreporttime'>Time used to render debug report: $reportTime secs</p>";

            echo "</div>";
            echo "</div>";
            echo "<a id=\"debug-end\"></a>";

            // The debug details open and close with a click on the header. "Keep open on reload" remembers
            // the state in the browser's localStorage (exp-debug-keep, exp-debug-open); unticked, the details
            // start closed on every page. Storage that throws (private windows, blocked site data) is ignored.
            // The bar stays at the bottom of the window wherever the page is scrolled, and the details open
            // as a panel above it that scrolls on its own. The rules are in design/standard/stylesheets/debug.css
            // (linked above, or loaded by the design); the report carries no inline CSS.
            echo "<script>
(function () {
  const header = document.querySelector('#debug h2 a');
  const content = document.querySelector('#debug-details');
  const anchor = null;
  if (!header || !content) return;
  document.body.classList.add('exp-debug-bar');
  // The link's #debug-end jump would scroll the page away; the panel opens in place instead.
  header.addEventListener('click', (e) => e.preventDefault());
  const read = (key) => { try { return window.localStorage.getItem(key); } catch (e) { return null; } };
  const write = (key, value) => { try { window.localStorage.setItem(key, value); } catch (e) {} };
  const setOpen = (open) => {
    header.classList.toggle('active', open);
    content.classList.toggle('active', open);
  };

  const keepLabel = document.createElement('label');
  keepLabel.className = 'debug-keep-open';
  const keep = document.createElement('input');
  keep.type = 'checkbox';
  keep.checked = read('exp-debug-keep') === '1';
  keepLabel.appendChild(keep);
  keepLabel.appendChild(document.createTextNode(' Keep open on reload'));
  header.parentNode.appendChild(keepLabel);

  if (keep.checked && read('exp-debug-open') === '1') setOpen(true);

  keep.addEventListener('change', () => {
    write('exp-debug-keep', keep.checked ? '1' : '0');
    write('exp-debug-open', keep.checked && content.classList.contains('active') ? '1' : '0');
  });
  header.addEventListener('click', () => {
    setOpen(!content.classList.contains('active'));
    const open = content.classList.contains('active');
    if (keep.checked) write('exp-debug-open', open ? '1' : '0');
    if (open && anchor) {
        anchor.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
})();
</script>";

        }

        if ( $returnReport )
        {
            $returnText = ob_get_contents();
            ob_end_clean();
            return $returnText;
        }
        else
        {
            return NULL;
        }
    }

    /*!
     Appends report to 'top' reports list.
    */
    static function appendTopReport( $reportName, $reportContent )
    {
        $debug = eZDebug::instance();
        $debug->topReportsList[$reportName] = $reportContent;
    }

    /*!
     Prints all 'top' reports
    */
    static function printTopReportsList()
    {
        $debug = eZDebug::instance();
        $reportNames = array_keys( $debug->topReportsList );
        foreach ( $reportNames as $reportName )
        {
            echo $debug->topReportsList[$reportName];
        }
    }

    /*!
     Appends report to 'bottom' reports list.
    */
    static function appendBottomReport( $reportName, $reportContent )
    {
        $debug = eZDebug::instance();
        $debug->bottomReportsList[$reportName] = $reportContent;
    }

    /**
     * Loop over all bottom reports and if callable call them with $as_html parameter,
     * if not output as is (string).
     *
     * @param bool $as_html
     */
    static function printBottomReportsList( $as_html = true )
    {
        $debug = eZDebug::instance();
        $reportNames = array_keys( $debug->bottomReportsList );
        foreach ( $reportNames as $reportName )
        {
            if ( is_callable( $debug->bottomReportsList[$reportName] ) )
            {
                echo call_user_func_array( $debug->bottomReportsList[$reportName], array( $as_html ) );
            }
            else
            {
                echo $debug->bottomReportsList[$reportName];
            }
        }
    }

    /*!
     If debugging is allowed, given the limitations of the DebugByIP and DebugByUser settings.
    */
    function isDebugAllowed()
    {

    }

    /**
     * If debugging is allowed for the current IP address.
     *
     * @param array $allowedIpList
     * @return bool
     */
    private static function isAllowedByCurrentIP( $allowedIpList )
    {
        $ipAddresIPV4Pattern = "/^(([0-9]+)\.([0-9]+)\.([0-9]+)\.([0-9]+))(\/([0-9]+)$|$)/";
        $ipAddressIPV6Pattern = "/^((([0-9A-Fa-f]{1,4}:){7}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}:[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){5}:([0-9A-Fa-f]{1,4}:)?[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){4}:([0-9A-Fa-f]{1,4}:){0,2}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){3}:([0-9A-Fa-f]{1,4}:){0,3}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){2}:([0-9A-Fa-f]{1,4}:){0,4}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(([0-9A-Fa-f]{1,4}:){0,5}:((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(::([0-9A-Fa-f]{1,4}:){0,5}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|([0-9A-Fa-f]{1,4}::([0-9A-Fa-f]{1,4}:){0,5}[0-9A-Fa-f]{1,4})|(::([0-9A-Fa-f]{1,4}:){0,6}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){1,7}:))(\/([0-9]+)$|$)$/";

        // A request that asks for no debug report (X-Exp-Debug: off, sent by exp:benchmark) gets none, so it is
        // measured as a visitor sees the page, cacheable. It can only switch the report off, never on.
        if ( isset( $_SERVER['HTTP_X_EXP_DEBUG'] ) && strtolower( trim( (string)$_SERVER['HTTP_X_EXP_DEBUG'] ) ) === 'off' )
            return false;

        $ipAddress = eZSys::clientIP();
        $allowedIpList = is_array( $allowedIpList ) ? $allowedIpList : array();

        // The list engine of the debug bar (kernel/classes/debugbar/expdebugbariplist.php): IPv4 and IPv6 CIDR,
        // entries with a label and an expiry ("203.0.113.7/32 ; Laptop ; expires=2026-10-02T15:00"). The entry
        // that matched is kept for the debug bar.
        if ( class_exists( 'expDebugBarIPList' ) )
        {
            // 'commandline' is for scripts run from a shell: a web request that reached PHP without an address (a
            // server on the command line SAPI behind a Unix socket) has a request method and never matches it
            $isShell = eZSys::isShellExecution() && empty( $_SERVER['REQUEST_METHOD'] );
            $match = expDebugBarIPList::match( $ipAddress ? $ipAddress : null, $allowedIpList, null, $isShell );
            $GLOBALS['eZDebugIPMatch'] = $match;
            return $match !== null;
        }

        // Without it: the address part of each line, an expired entry left out
        $plainList = array();
        foreach ( $allowedIpList as $itemToMatch )
        {
            $itemToMatch = self::ipListEntryAddress( $itemToMatch );
            if ( $itemToMatch !== '' )
                $plainList[] = $itemToMatch;
        }
        $allowedIpList = $plainList;

        if ( $ipAddress )
        {
            foreach( $allowedIpList as $itemToMatch )
            {
                // Test for IPv6 Addresses first instead of IPv4 addresses as IPv6
                // addresses can contain dot separators within them
                if ( preg_match( "/:/", $ipAddress ) )
                {
                    if ( preg_match( $ipAddressIPV6Pattern, $itemToMatch, $matches ) )
                    {
                        if ( $matches[69] )
                        {
                            if ( self::isIPInNetIPv6( $ipAddress, $itemToMatch ) )
                            {
                                return true;
                            }

                        }
                        else
                        {
                            if ( $matches[1] == $itemToMatch )
                            {
                                return true;
                            }
                        }
                    }
                }
                elseif ( preg_match( "/\./", $ipAddress) )
                {
                    if ( preg_match( $ipAddresIPV4Pattern, $itemToMatch, $matches ) )
                    {
                        if ( $matches[6] )
                        {
                            if ( self::isIPInNet( $ipAddress, $matches[1], $matches[7] ) )
                            {
                                return true;
                             }
                        }
                        else
                        {
                            if ( $matches[1] == $ipAddress )
                            {
                                return true;
                            }
                        }
                    }
                }
            }

            return false;
        }
        else
        {
            return eZSys::isShellExecution() && in_array( 'commandline', $allowedIpList );
        }
    }

    /**
     * The address part of a DebugIPList[] line ("203.0.113.7/32 ; label ; expires=2026-10-02T15:00" gives
     * "203.0.113.7/32"); '' when the entry has expired or its expiry cannot be read. A plain line is returned as it is.
     *
     * @param string $line
     * @return string
     */
    private static function ipListEntryAddress( $line )
    {
        if ( !is_scalar( $line ) )
            return '';
        $line = trim( (string)$line );
        if ( strpos( $line, ';' ) === false )
            return $line;
        $parts = array_map( 'trim', explode( ';', $line ) );
        foreach ( array_slice( $parts, 1 ) as $part )
        {
            if ( preg_match( '/^expires\s*=\s*(.*)$/i', $part, $m ) )
            {
                $expires = strtotime( $m[1] );
                if ( $expires === false || $expires <= time() )
                    return '';
            }
        }
        return $parts[0];
    }

    /**
     * Exception based error handler, very basic
     * @since 4.5
     * @throws ErrorException
     */
    public static function exceptionErrorHandler( $errno, $errstr, $errfile, $errline )
    {
        throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
    }

    /// \privatesection
    /// String array containing the debug information
    public $DebugStrings = array();

    /// Array which contains the time points
    public $TimePoints = array();

    /// Array which contains the temporary time points
    public $TmpTimePoints;

    /// Array wich contains time accumulators
    public $TimeAccumulatorList = array();

    /// Determines which debug messages should be shown
    public $ShowTypes;

    /// Determines what to do with php errors, ignore, fetch or output
    public $HandleType;

    /// An array of the outputformats for the different debug levels
    public $OutputFormat;

    /// An array of logfiles used by the debug class with each key being the debug level
    public $LogFiles;

    /// How many places behind . should be displayed when showing times
    public $TimingAccuracy = 4;

    /// How many places behind . should be displayed when showing percentages
    public $PercentAccuracy = 4;

    /// Whether the design loads debug.css itself (true) or the HTML report links it (false).
    public $UseCSS;

    /// Whether the HTML report is the Exp Debug bar (expDebugBarReport); false prints the classic report.
    public $UseDebugBar = true;

    /// Determines how messages are output (screen/log)
    public $MessageOutput;

    /// A list of message types
    public $MessageTypes;

    /// A map with message types and whether they should do file logging.
    public $LogFileEnabled;

    /// Controls whether logfiles are used at all.
    public $GlobalLogFileEnabled;

    /// The time when the script was started
    public $ScriptStart;

    /// The time when the script was stopped (of course this is an approximation,
    /// since the script must stop after printing debug info)
    public $ScriptStop;

    /// A list of override directories
    public $OverrideList;

    /// A list of debug reports that appears at the bottom of debug output
    public $bottomReportsList;

    /// A list of debug reports that appears at the top of debug output
    public $topReportsList;

    private $recursionFlag = false;

    public $MessageNames;

    public $AlwaysLog;

    public $OldHandler;

    public $TimeAccumulatorGroupList;


}

?>
