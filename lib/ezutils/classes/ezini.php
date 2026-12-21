<?php
/**
 * ### EXP-MULTI-SITE-OVERRIDE-SETTINGS ###
 * - lib/ezutils/classes/ezini.php - new ini setting  ext-siteaccess-override
 * -                               - new ini setting  ext-siteaccess-override__group
 *
 * ### EXP-MULTI-SITE-OVERRIDE-SETTINGS ### - multisite-hosting: CLEAR INI CACHE for project A also clear
 *                                  INI CACHE for all other projects on the same ez installation
 *
 * File containing the eZINI class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/*!
  \class eZINI ezini.php
  \ingroup eZUtils
  \brief Reads and writes .ini style configuration files

  The most common way of using it is.
  \code

  $ini = eZINI::instance( "site.ini" );

  // get a variable from the file.
  $iniVar = $ini->variable( "BlockName", "Variable" );

  \endcode

  The default ini file is site.ini but others can be passed to the instance() function
  among with some others. It will create one unique instance for each ini file and rootdir,
  this means that the next time instance() is used with the same parameters the same
  object will be returned and no new parsing is required.

  The class will by default try to create a cache file in var/cache/ini, however to change
  this behaviour the static setIsCacheEnabled() function can be used, or use the $useCache
  parameter in instance() for setting this for one object only.

  The class will also handle charset conversion using eZTextCodec, to turn this behaviour
  off use the static setIsTextCodecEnabled() function or set the $useTextCodec parameter
  in instance() for a per object basis setting.

  Normally the eZINI class will not give out much information about what it's doing,
  it's only when errors occur that you'll see this. To enable internal debugging use
  the static setIsDebugEnabled() function. The class will then give information about
  which files are load, if cache files are used and when cache files are written.
*/
#[AllowDynamicProperties]
class eZINI
{
    /**
     * Constant path to directory for configuration cache
     *
     * @var string
     */
    const CONFIG_CACHE_DIR = 'var/cache/ini/';

    /**
     * Constant integer to check against configuration cache format revision
     *
     * @var int
     */
    const CONFIG_CACHE_REV = 2;


    /**
     * Fake path of injected settings used to differentiate those from default,
     * override, extension, ...
     *
     * @var string
     */
    const INJECTED_PATH = 'injected';

    /**
     * Mode of a settings file that save() creates (owner read/write, group read),
     * unless EZP_INI_SAVE_FILE_PERMISSION says otherwise. A file that already
     * exists keeps its own mode. See doc/eng-us/bc/6.0/ini-save-file-permissions.md.
     *
     * @var int
     */
    const SAVE_FILE_PERMISSION = 0640;

    /**
     * Mode of a settings directory that save() has to create.
     *
     * @var int
     */
    const SAVE_DIRECTORY_PERMISSION = 0755;

    /**
     * Set EZP_INI_FILEMTIME_CHECK constant to false to improve performance by
     * not checking modified time on ini files. You can also set it to a string, the name
     * of a ini file you still want to check modified time on, best example would be to
     * set it to 'site.ini' to make the system still check that but not the rest.
     *
     * @var null|bool
     */
    static protected $checkFileMtime = null;

    /**
     * Mode of the INI cache files (var/cache/ini). Set the EZP_INI_FILE_PERMISSION
     * constant to change it; the default is 0644 (it was 0666). Settings files
     * written by save() do not use it: see SAVE_FILE_PERMISSION.
     *
     * @var null|int
     */
    static protected $filePermission = null;

    /**
     * Array of eZINI instances
     *
     * @var array(eZINI)
     */
    static protected $instances = array();

    /**
     * The worker-scoped store of the kernel service container (expKernelServices), or null when none is attached.
     *
     * An object with a public array property "ini": [state][instance key] => eZINI, each a pristine copy taken
     * right after the instance was built. While a store is attached, instance() hands out a copy of the stored
     * instance instead of loading the file again, and stores a copy of every instance it builds. The container
     * attaches it only while the override directories are exactly those of a recorded state (see
     * attachSharedStore()); any change of the global override directories, any reset and any save detaches or
     * empties it again, so the next instance is built from the files as before. An object and never a reference:
     * a persistent worker that puts every static back after a request then only drops the handle.
     *
     * @var object|null
     */
    static protected $sharedStore = null;

    /**
     * The state the attached store is used for (a string the container chose), or null.
     *
     * @var string|null
     */
    static protected $sharedState = null;

    /**
     * Contains whether INI cache is globally enabled.
     *
     * @var bool
     */
    static protected $cacheEnabled = true;

    /**
     * Contains whether internals debugging is enabled.
     *
     * @var bool
     */
    static protected $debugEnabled = false;

    /**
     * Contains whether textcodec conversion  is enabled.
     *
     * @var bool
     */
    static protected $textCodecEnabled = true;

    /**
     * Contains injected at runtime settings that overrides
     * any other value found in local .ini and override files.
     * Structure:
     * eZINI::$injectedSettings['site.ini'][Section][Variable]
     *
     * @see eZINI::injectSettings()
     * @see eZINI::variable()
     * @var array
     */
    static protected $injectedSettings = array();

    /**
     * Settings from EXP_INI__ environment variables, read once (environmentSettings())
     * @var array|null
     */
    static protected $environmentSettings = null;

    /**
     * Settings injected at runtime that are merged with
     * other *array* value found in local .ini and override files.
     * Structure:
     * eZINI::$injectedSettings['site.ini'][Section][Variable]
     *
     * Applies after and on top of self::$injectedSettings
     *
     * @see eZINI::injectMergeSettings()
     * @see eZINI::variable()
     * @var array
     */
    static protected $injectedMergeSettings = array();

    /**
     * Name of the environment the settings are read for, from the EXP_ENV
     * constant (config.env.php). Null until first asked, false when no valid
     * environment is set.
     *
     * @see eZINI::environment()
     * @var string|false|null
     */
    static protected $environment = null;

    /**
     * Initialization of eZINI object
     *
     * Enter description here ...
     * @param string $fileName
     * @param string $rootDir
     * @param null|bool $useTextCodec
     * @param null|bool $useCache
     * @param null|bool $useLocalOverrides
     * @param bool $directAccess
     * @param bool $addArrayDefinition
     * @param bool $load @since 4.5 Lets you disable automatic loading of ini values in
     *                   cases where changes on instance will be done first.
     */
    public function __construct( $fileName = 'site.ini', $rootDir = '', $useTextCodec = null, $useCache = null, $useLocalOverrides = null, $directAccess = false, $addArrayDefinition = false, $load = true )
    {
        $this->Charset = 'utf8';
        if ( $fileName == '' )
            $fileName = 'site.ini';
        if ( $rootDir !== false && $rootDir == '' )
            $rootDir = 'settings';
        if ( $useCache === null )
            $useCache = self::isCacheEnabled();
        if ( eZINI::isNoCacheAdviced() )
        {
            $useCache = false;
        }
        if ( $useTextCodec === null )
            $useTextCodec = self::isTextCodecEnabled();

        $this->UseTextCodec = $useTextCodec;
        $this->Codec = null;
        $this->FileName = $fileName;
        $this->RootDir = $rootDir;
        $this->UseCache = $useCache;
        $this->DirectAccess = $directAccess;
        $this->UseLocalOverrides = $useLocalOverrides;
        $this->AddArrayDefinition = $addArrayDefinition;

        if ( self::$checkFileMtime === null )
        {
            if ( defined('EZP_INI_FILEMTIME_CHECK') )
                self::$checkFileMtime = EZP_INI_FILEMTIME_CHECK;
            else
                self::$checkFileMtime = true;
        }

        if ( self::$GlobalOverrideDirArray === null )
        {
            self::$GlobalOverrideDirArray = self::defaultOverrideDirs();
        }

        if ( $this->UseLocalOverrides == true )
        {
            $this->LocalOverrideDirArray = self::$GlobalOverrideDirArray;
        }

        if ( self::$filePermission === null )
        {
            if ( defined( 'EZP_INI_FILE_PERMISSION' ) )
                self::$filePermission = EZP_INI_FILE_PERMISSION;
            else
                // a cache file is PHP that is included, and holds every merged setting (passwords too):
                // never writable by other users. Replaced by rename, so a second writer needs only the directory.
                self::$filePermission = 0644;
        }

        if ( $load )
            $this->load();
    }

    /*!
     \return the filename.
    */
    function filename()
    {
        return $this->FileName;
    }

    /**
     * Returns the name of the environment the settings are read for.
     *
     * The name comes from the EXP_ENV constant, which config.env.php defines
     * per machine (dev, test, prod, ...). It must match ^[a-z][a-z0-9_-]{0,31}$;
     * an undefined, empty or invalid value means no environment, so only the
     * standard INI files are read. An invalid value is reported once to the
     * PHP error log (eZDebug itself reads INI files and can not be used here).
     *
     * @see resetEnvironment()
     * @return string|false
     */
    static function environment()
    {
        if ( self::$environment === null )
            self::$environment = self::environmentName( defined( 'EXP_ENV' ) ? EXP_ENV : false );

        return self::$environment;
    }

    /**
     * Returns $value as an environment name, or false when it is not one:
     * false, null, an empty string and a name that does not match
     * ^[a-z][a-z0-9_-]{0,31}$ (after trimming). An invalid name is written to
     * the PHP error log.
     *
     * @param mixed $value
     * @return string|false
     */
    static function environmentName( $value )
    {
        if ( $value === false || $value === null || !is_scalar( $value ) )
            return false;

        $environment = trim( (string)$value );
        if ( $environment === '' )
            return false;

        if ( !preg_match( '/^[a-z][a-z0-9_-]{0,31}$/', $environment ) )
        {
            error_log( "eZINI: EXP_ENV '" . addcslashes( $environment, "\0..\37" ) . "' is not a valid environment name, only the standard settings are read" );
            return false;
        }

        return $environment;
    }

    /**
     * Forgets the environment name read by environment(), so the next call reads
     * EXP_ENV again. Meant for tests.
     */
    static function resetEnvironment()
    {
        self::$environment = null;
    }

    /**
     * Returns the environment variant of an INI file path, or false when the
     * file name has no ".ini" part.
     *
     * The environment name goes right after ".ini" in the file name:
     * site.ini -> site.ini.test, site.ini.append.php -> site.ini.test.append.php,
     * site.ini.append -> site.ini.test.append, site.ini.php -> site.ini.test.php
     *
     * @param string $filePath
     * @param string $environment
     * @return string|false
     */
    static function environmentFilePath( $filePath, $environment )
    {
        $baseName = basename( $filePath );
        $position = strpos( $baseName, '.ini' );
        if ( $position === false )
            return false;

        $position += 4;
        $rest = substr( $baseName, $position );
        if ( $rest !== '' && $rest[0] !== '.' )
            return false;

        $directory = substr( $filePath, 0, strlen( $filePath ) - strlen( $baseName ) );
        return $directory . substr( $baseName, 0, $position ) . '.' . $environment . $rest;
    }

    /**
     * Adds the environment variant of $filePath to $inputFiles when an environment
     * is set and the variant exists. Called right after each standard file is
     * looked at, so a variant only overrides the settings of its own layer; it is
     * also read when the standard file does not exist.
     *
     * @param array $inputFiles
     * @param string $filePath
     */
    protected static function addEnvironmentFile( &$inputFiles, $filePath )
    {
        $environment = self::environment();
        if ( $environment === false )
            return;

        $environmentFile = self::environmentFilePath( $filePath, $environment );
        if ( $environmentFile !== false && file_exists( $environmentFile ) && !in_array( $environmentFile, $inputFiles, true ) )
            $inputFiles[] = $environmentFile;
    }

    /**
     * Returns whether INI cache is enabled globally, by default it is true.
     *
     * @see setIsCacheEnabled().
     *
     * @return bool
     */
    static function isCacheEnabled()
    {
         return self::$cacheEnabled;
    }

    /*!
     \return true if cache is not adviced to be used.
     \note The no-cache-adviced flag might not be modified in time for site.ini and some other important files to be affected.
    */
    static function isNoCacheAdviced()
    {
        if ( !isset( $GLOBALS['eZSiteBasics'] ) )
            return false;
        $siteBasics = $GLOBALS['eZSiteBasics'];
        if ( !isset( $siteBasics['no-cache-adviced'] ) )
            return false;
        return $siteBasics['no-cache-adviced'];
    }

    /**
     * Sets whether caching is enabled for INI files or not. This setting is global
     * and can be overriden in the instance() function.
     *
     * @see isCacheEnabled().
     *
     * @param bool $enabled
     */
    static function setIsCacheEnabled( $enabled )
    {
        self::$cacheEnabled = (bool)$enabled;
    }

    /**
     * Returns whether debugging of internals is enabled.
     *
     * This will display which files are loaded an when cache files are created.
     *
     * @see setIsDebugEnabled()
     *
     * @return bool
     */
    static function isDebugEnabled()
    {
        return self::$debugEnabled;
    }

    /**
     * Sets whether internal debugging is enabled or not. This setting is global
     * and can be overriden in the instance() function.
     *
     * @see isDebugEnabled().
     *
     * @param bool $enabled
     */
    static function setIsDebugEnabled( $enabled )
    {
        self::$debugEnabled = (bool)$enabled;
    }

    /**
     * Returns whether textcodecs is to be used, this will use the eZTextCodec
     * class in the eZI18N library for text conversion.
     *
     * @see setIsTextCodecEnabled()
     *
     * @return bool
     */
    static function isTextCodecEnabled()
    {
        return self::$textCodecEnabled;
    }

    /**
     * Sets whether textcodec conversion is enabled or not.
     *
     * @see isTextCodecEnabled().
     *
     * @param bool $enabled
     */
    static function setIsTextCodecEnabled( $enabled )
    {
        self::$textCodecEnabled = (bool)$enabled;
    }

    /**
     * Check whether a specified parameter in a specified section is set in a specified file
     *
     * @deprecated Since 4.4
     * @param string fileName file name (optional/psudo required)
     * @param string rootDir directory (optional/psudo required)
     * @param string section section name
     * @param string parameter parameter name
     * @return bool True if the the parameter is set.
     */
    static function parameterSet( $fileName = null, $rootDir = null, &$section=false, &$parameter=false )
    {
        if( $fileName == null )
            $fileName = 'site.ini';

        if( $rootDir == null )
            $rootDir = 'settings';

        if ( !eZINI::exists( $fileName, $rootDir ) )
            return false;

        $iniInstance = eZINI::instance( $fileName, $rootDir, null, null, null, true );
        return $iniInstance->hasVariable( $section, $parameter );
    }

    /*!
     \static
     \return true if the INI file \a $fileName exists in the root dir \a $rootDir.
     $fileName defaults to site.ini and rootDir to settings.
    */
    static function exists( $fileName = "site.ini", $rootDir = "settings" )
    {
        if ( $fileName == "" )
            $fileName = "site.ini";
        if ( $rootDir == "" )
            $rootDir = "settings";
        if ( $rootDir[0] !== "/" )
        {
            // Three levels up from this file is the installation root only
            // while this file is on disk. Read out of an engine archive,
            // __DIR__ names a path inside the archive and settings resolve to
            // somewhere that does not exist, so every INI read returns false
            // and the failures surface far away -- an empty cache directory,
            // a debug setting read as an array.
            $rootDir = self::installationRoot() . $rootDir;
        }
        if ( file_exists( $rootDir . '/' . $fileName ) )
            return true;
        else if ( file_exists( $rootDir . '/' . $fileName . '.append.php' ) )
            return true;
        else if ( file_exists( $rootDir . '/' . $fileName . '.append' ) )
            return true;
        return false;
    }

    /**
     * Tries to load the ini file specified in the constructor or instance() function.
     * If cache files should be used and a cache file is found it loads that instead.
     *
     * @param bool $reset Reset ini values on instance
     */
    public function load( $reset = true )
    {
        if ( $this->UseCache )
        {
            $this->loadCache( $reset );
        }
        else
        {
            $this->parse( false, false, $reset );
        }
    }

    /**
     * Tries to load the ini file placement specified in the constructor or instance() function.
     * If cache files should be used and a cache file is found it loads that instead.
     *
     * @since 5.0 takes injected settings into account
     * @param bool $reset Reset ini values on instance
     */
    public function loadPlacement( $reset = true )
    {
        if ( $this->UseCache )
        {
            $this->loadCache( $reset, true );
        }
        else
        {
            $this->parse( false, false, $reset, true );
        }
        if ( isset( self::$injectedSettings[$this->FileName] ) )
        {
            foreach ( self::$injectedSettings[$this->FileName] as $blockName => $variables )
            {
                foreach ( $variables as $varName => $varValue )
                {
                    if ( is_array( $varValue ) )
                    {
                        $this->BlockValuesPlacement[$blockName][$varName] = array_fill_keys(
                            array_keys( $varValue ),
                            self::INJECTED_PATH
                        );
                    }
                    else
                    {
                        $this->BlockValuesPlacement[$blockName][$varName] = self::INJECTED_PATH;
                    }
                }
            }
        }

        if ( isset( self::$injectedMergeSettings[$this->FileName] ) )
        {
            foreach ( self::$injectedMergeSettings[$this->FileName] as $blockName => $variables )
            {
                foreach ( $variables as $varName => $varValue )
                {
                    if ( !is_array( $varValue ) || !is_array( $this->BlockValuesPlacement[$blockName][$varName] ) )
                    {
                        throw new RuntimeException( "injected-merge-settings can only reference and contain array values" );
                    }

                    $this->BlockValuesPlacement[$blockName][$varName] = array_merge(
                        $this->BlockValuesPlacement[$blockName][$varName],
                        array_fill_keys(
                            array_keys( $varValue ),
                            self::INJECTED_PATH
                        )
                    );
                }
            }
        }
    }

    /*!
     \private
     Looks trough all known settings and override folders to find relevant INI files.
     The result is a list with expanded paths to the files.
     \return the expanded file list.
    */
    /**
     * The installation root, as an absolute path with a trailing slash.
     *
     * Five places in this class used to compute it as three levels up from
     * this file. That is correct only while this file is on disk; read out of
     * an engine archive, __DIR__ names a path inside the archive, and settings
     * resolve to somewhere that does not exist. The failure is quiet -- the
     * base .ini is simply not among the input files, the override still is,
     * so configuration comes back half-loaded and the errors surface far away.
     *
     * EXP_ROOT_DIR is published by autoload.php, which is always on disk.
     *
     * @return string
     */
    protected static function installationRoot()
    {
        if ( defined( 'EXP_ROOT_DIR' ) )
            return EXP_ROOT_DIR . '/';

        return __DIR__ . "/../../../";
    }

    /**
     * Where this instance reads its override directories from, when that is not the installation's own
     * settings directory; false when it is, which is the usual case.
     *
     * findInputFiles() reads the base file from the installation root, but the override directories
     * (settings/override, the siteaccess and extension directories) relative to the working directory, and the
     * cache is kept below the installation root. A process working elsewhere (a test in a temporary root, a
     * script started from another directory) read other files under the cache file name every process of the
     * installation uses: it stored a site.ini without settings/override, and the site, the admin and every
     * script read that until the INI cache was cleared. A directory that resolves to the installation's own
     * (a symbolic link to it, a document root made of links) counts as the same.
     *
     * @return string|false the real path of the directory read, "missing:<working directory>" when it does not
     *                      exist, or false when it is the installation's own
     */
    protected function workingSettingsDirectory()
    {
        $relative = ( $this->RootDir === false || $this->RootDir === '' ) ? '.' : (string)$this->RootDir;
        // An absolute settings directory is the same from every working directory
        if ( $relative[0] === '/' || $relative[0] === '\\' || preg_match( '#^[A-Za-z]:[\\\\/]#', $relative ) )
            return false;

        $here = realpath( $relative );
        $own = realpath( self::installationRoot() . $relative );
        if ( $here === $own )
            return false;
        if ( $here === false )
            return 'missing:' . getcwd();
        return $here;
    }

    function findInputFiles( &$inputFiles, &$iniFile )
    {
        $iniFile = self::installationRoot();
        if ( $this->RootDir !== false )
            $iniFile .= eZDir::path( array( $this->RootDir, $this->FileName ) );
        else
            $iniFile .= eZDir::path( array( $this->FileName ) );

        $inputFiles = array();

        if ( $this->FileName === 'override.ini' )
        {
            eZExtension::prependExtensionSiteAccesses( false, $this, true, false, false );
        }

        if ( file_exists( $iniFile ) )
            $inputFiles[] = $iniFile;
        self::addEnvironmentFile( $inputFiles, $iniFile );

        // try the same file name with '.append.php' replace with '.append'
        if ( strpos($iniFile, '.append.php') !== false && preg_match('#^(.+.append).php$#i', $iniFile, $matches ) )
        {
            if ( file_exists( $matches[1] ) )
                $inputFiles[] = $matches[1];
            self::addEnvironmentFile( $inputFiles, $matches[1] );
        }

        if ( strpos($iniFile, '.php') === false )
        {
            if ( file_exists ( $iniFile . '.php' ) )
                $inputFiles[] = $iniFile . '.php';
            self::addEnvironmentFile( $inputFiles, $iniFile . '.php' );
        }

        if ( $this->DirectAccess )
        {
            if ( file_exists ( $iniFile . '.append' ) )
            {
                // recursion eZDebug::writeStrict( "INI files with *.ini.append suffix is DEPRECATED, use *.ini or *.ini.append.php instead: $iniFile.append", __METHOD__ );
                $inputFiles[] = $iniFile . '.append';
            }
            self::addEnvironmentFile( $inputFiles, $iniFile . '.append' );

            if ( file_exists ( $iniFile . '.append.php' ) )
                $inputFiles[] = $iniFile . '.append.php';
            self::addEnvironmentFile( $inputFiles, $iniFile . '.append.php' );
        }
        else
        {
            $overrideDirs = $this->overrideDirs();
            $fileName = $this->FileName;
            $rootDir = $this->RootDir;
            foreach ( $overrideDirs as $overrideDirItem )
            {
                $overrideDir = $overrideDirItem[0];
                $isGlobal = $overrideDirItem[1];
                if ( $isGlobal )
                    $overrideFile = eZDir::path( array( $overrideDir, $fileName ) );
                 else
                    $overrideFile = eZDir::path( array( $rootDir, $overrideDir, $fileName ) );

                if ( file_exists( $overrideFile . '.php' ) )
                {
                    // recursion eZDebug::writeStrict( "INI files with *.ini.php suffix is DEPRECATED, use *.ini or *.ini.append.php instead: $overrideFile.php", __METHOD__ );
                    $inputFiles[] = $overrideFile . '.php';
                }
                self::addEnvironmentFile( $inputFiles, $overrideFile . '.php' );

                if ( file_exists( $overrideFile ) )
                {
                    $inputFiles[] = $overrideFile;
                }
                self::addEnvironmentFile( $inputFiles, $overrideFile );

                if ( file_exists( $overrideFile . '.append.php' ) )
                {
                    $inputFiles[] = $overrideFile . '.append.php';
                }
                self::addEnvironmentFile( $inputFiles, $overrideFile . '.append.php' );

                if ( file_exists( $overrideFile . '.append' ) )
                {
                    // recursion eZDebug::writeStrict( "INI files with *.ini.append suffix is DEPRECATED, use *.ini or *.ini.append.php instead: $overrideFile.append", __METHOD__ );
                    $inputFiles[] = $overrideFile . '.append';
                }
                self::addEnvironmentFile( $inputFiles, $overrideFile . '.append' );
            }
        }
    }

    /*!
      \protected
      Generates cache name for loadCache
    */
    protected function cacheFileName( $placement = false )
    {
        $cacheFileName = $this->FileName . '-' . $this->RootDir . '-' . $this->DirectAccess;

        if ( !$this->DirectAccess )
        {
            $cacheFileName .= '-' . serialize( $this->overrideDirs() );
            // Override directories read from somewhere else than the installation's own are other files, so
            // they get their own cache file. In the usual case the name stays the same as before.
            $workingSettings = $this->workingSettingsDirectory();
            if ( $workingSettings !== false )
            {
                $cacheFileName .= '-settings:' . $workingSettings;
            }
        }
        if ( $this->UseTextCodec )
        {
            $cacheFileName .= '-' . eZTextCodec::internalCharset();
        }
        if ( $placement )
        {
            $cacheFileName .= '-placement:' . $placement;
        }
        // Each environment reads other files, so it gets its own cache file. Without
        // an environment the name stays the same as before environments existed.
        $environment = self::environment();
        if ( $environment !== false )
        {
            $cacheFileName .= '-environment:' . $environment;
        }
        $filePreFix = explode( '.', $this->FileName);
        return $filePreFix[0] . '-' . md5( $cacheFileName ) . '.php';
    }

    /**
     * The directory the compiled settings are read from and written to, with a trailing slash. Normally the shared
     * var/cache/ini/ of the installation; an installation or a site can set it in $GLOBALS['eZINI_CONFIG_CACHE_DIR'].
     *
     * @return string
     */
    public static function configCacheDirectory()
    {
        if ( !isset( $GLOBALS['eZINI_CONFIG_CACHE_DIR'] ) )
            $GLOBALS['eZINI_CONFIG_CACHE_DIR'] = self::installationRoot() . self::CONFIG_CACHE_DIR;
        return $GLOBALS['eZINI_CONFIG_CACHE_DIR'];
    }

    /**
     * Will load a cached version of the ini file if it exists,
     * if not it will parse the original file and create the cache file.
     *
     * @access protected
     * @internal Please use {@link eZINI::load()} or {@link eZINI::loadPlacement()}
     * @param bool $reset Reset ini values on instance
     * @param bool $placement Load cache for placment info, not the ini values themself.
     */
    function loadCache( $reset = true, $placement = false )
    {
        eZDebug::accumulatorStart( 'ini', 'Ini load', 'Load cache' );
        if ( $reset )
            $this->reset();
        // ### EXP-MULTI-SITE-OVERRIDE-SETTINGS ###
        // $cachedDir = __DIR__ . "/../../../" . self::CONFIG_CACHE_DIR;
        $cachedDir = self::configCacheDirectory();

        $fileName = $this->cacheFileName( $placement );
        $cachedFile = $cachedDir . $fileName;
        if ( $placement )
        {
            $this->PlacementCacheFile = $cachedFile;
        }
        else
        {
            $this->CacheFile = $cachedFile;
        }

        $data = false;// this will contain cache data if cache data is valid
        $fromRedis = false;

        // Try Redis/Valkey backed INI cache first (sevenx_valkey_cache)
        if ( class_exists( 'sevenxValkeyINICache' ) )
        {
            $iniCache = sevenxValkeyINICache::instance();
            if ( $iniCache->isEnabled() )
            {
                $data = $iniCache->load( $cachedFile );
                $fromRedis = ( $data !== false );
                if ( $fromRedis && self::isDebugEnabled() )
                    eZDebug::writeNotice( "Loading Redis cache '$cachedFile' for file '" . $this->FileName . "'", __METHOD__ );
            }
        }

        if ( !$fromRedis && file_exists( $cachedFile ) )
        {
            if ( self::isDebugEnabled() )
                eZDebug::writeNotice( "Loading cache '$cachedFile' for file '" . $this->FileName . "'", __METHOD__ );

            include( $cachedFile );
        }

        if ( $data !== false )
        {
            if ( !isset( $data['rev'] ) || $data['rev'] != eZINI::CONFIG_CACHE_REV )
            {
                if ( self::isDebugEnabled() )
                    eZDebug::writeNotice( "Old structure in cache used, recreating '$cachedFile' to new structure", __METHOD__ );
                $data = false;
                $this->reset();
            }
            else if ( self::$checkFileMtime === true || self::$checkFileMtime === $this->FileName )
            {
                eZDebug::accumulatorStart( 'ini_check_mtime', 'Ini load', 'Check MTime' );
                $currentTime = time();
                $cacheCreatedTime = strtotime( $data['created'] );
                $iniFile = $data['file'];// used by findInputFiles further down
                $inputFiles = $data['files'];
                foreach ( $inputFiles as $inputFile )
                {
                    $fileTime = file_exists( $inputFile ) ? filemtime( $inputFile ) : false;
                    if ( $fileTime === false )// Refresh cache & input files if file is gone
                    {
                        unset( $inputFiles );
                        $data = false;
                        $this->reset();
                        break;
                    }
                    else if ( $fileTime > $currentTime )
                    {
                        eZDebug::writeError( 'Input file "' . $inputFile . '" has a timestamp higher then current time, ignoring to avoid infinite recursion!', __METHOD__ );
                    }
                    else if ( $fileTime > $cacheCreatedTime )// Refresh cache if file has been changed
                    {
                        $data = false;
                        $this->reset();
                        break;
                    }
                }
                // The files of [Include ...] lines and the directories their patterns look in: one that is
                // gone or changed (a directory changes when a file is added or removed) rebuilds the cache
                if ( $data !== false && !empty( $data['includes'] ) )
                {
                    foreach ( $data['includes'] as $includedFile )
                    {
                        $fileTime = file_exists( $includedFile ) ? filemtime( $includedFile ) : false;
                        if ( $fileTime === false || ( $fileTime > $cacheCreatedTime && $fileTime <= $currentTime ) )
                        {
                            $data = false;
                            $this->reset();
                            break;
                        }
                    }
                }
                eZDebug::accumulatorStop( 'ini_check_mtime' );
            }
        }

        if ( $data )// if we have cache data on this point, use it
        {
            if ( !$placement )
            {
                $this->InputFiles = isset( $data['files'] ) ? $data['files'] : array();
                $this->LoadedAt = time();
            }
            $this->Charset = $data['charset'];
            $this->IncludedFiles = isset( $data['includes'] ) ? $data['includes'] : array();
            $this->ModifiedBlockValues = array();
            if ( $placement )
                $this->BlockValuesPlacement = $data['val'];
            else
                $this->BlockValues = $data['val'];
            unset( $data );
        }
        else
        {
            if ( !isset( $inputFiles ) )// use $inputFiles from cache if defined
            {
                eZDebug::accumulatorStart( 'ini_find_files', 'Ini load', 'Find INI Files' );
                $this->findInputFiles( $inputFiles, $iniFile );
                eZDebug::accumulatorStop( 'ini_find_files' );
                if ( count( $inputFiles ) === 0 )
                {
                    eZDebug::accumulatorStop( 'ini' );
                    return false;
                }
            }

            eZDebug::accumulatorStart( 'ini_files_parse', 'Ini load', 'Parse' );
            $this->parse( $inputFiles, $iniFile, false, $placement );
            eZDebug::accumulatorStop( 'ini_files_parse' );
            eZDebug::accumulatorStart( 'ini_files_save', 'Ini load', 'Save Cache' );
            $cacheSaved = $this->saveCache( $cachedDir, $cachedFile, $placement ? $this->BlockValuesPlacement : $this->BlockValues, $inputFiles, $iniFile );
            eZDebug::accumulatorStop( 'ini_files_save' );

            if ( $cacheSaved )
            {
                // Write log message to storage.log
                eZLog::writeStorageLog( $fileName, $cachedDir );
            }
        }

        eZDebug::accumulatorStop( 'ini' );
    }

    /**
     * Stores the content of the INI object to the cache file \a $cachedFile.
     *
     * @param string $cachedDir Cache dir, usually "var/cache/ini/"
     * @param string $cachedFile Name of cache file as returned by cacheFileName()
     * @param array $data Configuration data as an associative array structure
     * @param array $inputFiles List of input files used as basis for cache (for use in load cache to check mtime)
     * @param string $iniFile Ini file path string returned by findInputFiles() for main ini file
     * @return bool
     */
    protected function saveCache( $cachedDir, $cachedFile, array $data, array $inputFiles, $iniFile )
    {
        // Build the cache array exactly as the file-based cache does
        $cacheData = array(
            'rev' => eZINI::CONFIG_CACHE_REV,
            'created' => date( 'c' ),
            'files' => $inputFiles,
            'includes' => $this->IncludedFiles,
            'file' => $iniFile,
            'charset' => $this->Codec ? $this->Codec->RequestedOutputCharsetCode : $this->Charset,
            'val' => $data,
        );

        // Store the compiled INI cache in Redis/Valkey if the extension is enabled
        if ( class_exists( 'sevenxValkeyINICache' ) )
        {
            $iniCache = sevenxValkeyINICache::instance();
            if ( $iniCache->isEnabled() )
            {
                if ( $iniCache->save( $cachedFile, $cacheData ) )
                    return true;
            }
        }

        if ( !file_exists( $cachedDir ) )
        {
            if ( !eZDir::mkdir( $cachedDir, 0777, true ) )
            {
                eZDebug::writeError( "Couldn't create cache directory $cachedDir, perhaps wrong permissions", __METHOD__ );
                return false;
            }
        }

        // Save the data to a temp cached file
        $tmpCacheFile = $cachedFile . '_' . substr( md5( mt_rand() ), 0, 8 );
        $fp = @fopen( $tmpCacheFile, "w" );
        if ( $fp === false )
        {
            eZDebug::writeError( "Couldn't create cache file '$cachedFile', perhaps wrong permissions?", __METHOD__ );
            return false;
        }

        // Write cache data as a php structure with some meta information for use while reading cache
        fwrite( $fp, "<?php\n// This is a auto generated ini cache file, time created:" . date( DATE_RFC822 ) . "\n" );

        fwrite( $fp, "\$data = array(\n" );
        fwrite( $fp, "'rev' => " . eZINI::CONFIG_CACHE_REV . ",\n" );
        fwrite( $fp, "'created' => '" . date('c') . "',\n" );

        if ( $this->Codec )
            fwrite( $fp, "'charset' => \"".$this->Codec->RequestedOutputCharsetCode."\",\n" );
        else
            fwrite( $fp, "'charset' => \"$this->Charset\",\n" );

        fwrite( $fp, "'files' => " . preg_replace( "@\n[\s]+@", '', var_export( $inputFiles, true ) ) . ",\n" );
        // What [Include ...] lines read (files and the directories they look in), checked like 'files'
        if ( $this->IncludedFiles )
            fwrite( $fp, "'includes' => " . preg_replace( "@\n[\s]+@", '', var_export( $this->IncludedFiles, true ) ) . ",\n" );
        fwrite( $fp, "'file' => '$iniFile',\n" );

        fwrite( $fp, "'val' => " . preg_replace( "@\n[\s]+@", '', var_export( $data, true ) ) . ");" );
        fwrite( $fp, "\n?>" );
        fclose( $fp );

        // Rename cache temp file to final desitination and set permissions
        if( eZFile::rename( $tmpCacheFile, $cachedFile ) )
        {
            chmod( $cachedFile, eZFile::fileMode( self::$filePermission ) );
        }

        // EZP-22579: php5.5 opcache caches php files very aggressively & needs direct call on invalidation in this case
        clearstatcache( true, $cachedFile );
        if ( function_exists( 'opcache_invalidate' ) )
            opcache_invalidate( $cachedFile, true );

        if ( self::isDebugEnabled() )
            eZDebug::writeNotice( "Wrote cache file '$cachedFile'", __METHOD__ );

        return true;
    }

    /*!
      \private
      Parses either the override ini file or the standard file and then the append
      override file if it exists.
     */
    function parse( $inputFiles = false, $iniFile = false, $reset = true, $placement = false )
    {
        if ( $inputFiles === false or
             $iniFile === false )
        {
            eZDebug::accumulatorStart( 'ini_parse_find_files', 'Ini load', 'Find INI Files2' );
            $this->findInputFiles( $inputFiles, $iniFile );
            eZDebug::accumulatorStop( 'ini_parse_find_files' );
        }
        if ( !$placement )
        {
            $this->InputFiles = (array)$inputFiles;
            $this->LoadedAt = time();
        }

        if ( $reset )
            $this->reset();

        if ( !$placement )
        {
            $this->LastParsedInputFiles = $inputFiles;
        }
        $this->IncludedFiles = array();
        $this->IncludeStack = array();

        foreach ( $inputFiles as $inputFile )
        {
            if ( file_exists( $inputFile ) )
            {
                $this->parseFile( $inputFile, $placement );
            }
        }
    }

    /*!
      \private
      Will parse the INI file and store the variables in the variable $this->BlockValues
     */
    function parseFile( $file, $placement = false )
    {
        if ( self::isDebugEnabled() )
            eZDebug::writeNotice( "Parsing file '$file'", __METHOD__ );

        $contents = file_get_contents( $file );
        if ( $contents === false )
        {
            eZDebug::writeError( "Failed opening file '$file' for reading", __METHOD__ );
            return false;
        }

        $contents = str_replace( "\r", '', $contents );
        $endOfLine = strpos( $contents, "\n" );
        $line = substr( $contents, 0, $endOfLine );

        $currentBlock = "";
        if ( $line )
        {
            // check for charset
            if ( preg_match( "/#\?ini(.+)\?/", $line, $ini_arr ) )
            {
                $args = explode( " ", trim( $ini_arr[1] ) );
                foreach ( $args as $arg )
                {
                    $vars = explode( '=', trim( $arg ) );
                    if ( $vars[0] == "charset" )
                    {
                        $val = $vars[1];
                        if ( $val[0] == '"' and
                             strlen( $val ) > 0 and
                             $val[strlen($val)-1] == '"' )
                            $val = substr( $val, 1, strlen($val) - 2 );
                        $this->Charset = $val;
                    }
                }
            }
        }

        unset( $this->Codec );
        if ( $this->UseTextCodec )
        {
            $this->Codec = eZTextCodec::instance( $this->Charset, false, false );

            if ( $this->Codec )
            {
                eZDebug::accumulatorStart( 'ini_conversion', false, 'INI string conversion' );
                $contents = $this->Codec->convertString( $contents );
                eZDebug::accumulatorStop( 'ini_conversion' );
            }
        }
        else
            $this->Codec = null;

        if ( !$placement )
        {
            $this->RoundTripData[$this->normalizePathForRoundTrip( $file )] = $this->buildRoundTripData( $contents );
        }

        foreach ( explode( "\n", $contents ) as $line )
        {
            if ( $line == '' or $line[0] == '#' )
                continue;
            if ( preg_match( "/^(.+)##.*/", $line, $regs ) )
                $line = $regs[1];
            if ( trim( $line ) == '' )
                continue;
            // [Include <relative pattern>]: the settings of other files, read here (see parseIncludes()). The
            // line ends the current group: the included files start their own groups, and settings after the
            // line need a group header of their own. A direct-access instance (the INI editor) does not read
            // them, so a save keeps the line as written and never copies included settings into this file.
            if ( $line[0] === '[' && preg_match( "#^\[Include\s+(\S.*?)\s*\]\s*$#", $line, $includeMatch ) )
            {
                if ( !$this->DirectAccess )
                    $this->parseIncludes( $file, $includeMatch[1], $placement );
                $currentBlock = '';
                continue;
            }
            // check for new block
            if ( preg_match("#^\[(.+)\]\s*$#", $line, $newBlockNameArray ) )
            {
                $newBlockName = trim( $newBlockNameArray[1] );
                $currentBlock = $newBlockName;

                if ( $placement )
                {
                    if ( !isset( $this->BlockValuesPlacement[$currentBlock] ) )
                        $this->BlockValuesPlacement[$currentBlock] = array();
                }
                else
                {
                    if ( !isset( $this->BlockValues[$currentBlock] ) )
                        $this->BlockValues[$currentBlock] = array();
                }

                continue;
            }

            // check for variable
            if ( preg_match("#^([\w_*@-]+)\\[\\]$#", $line, $valueArray ) )
            {
                $varName = trim( $valueArray[1] );

                if ( $placement )
                {
                    if ( isset( $this->BlockValuesPlacement[$currentBlock][$varName] ) &&
                         !is_array( $this->BlockValuesPlacement[$currentBlock][$varName] ) )
                    {
                        eZDebug::writeError( "Wrong operation on the ini setting array '$varName'", __METHOD__ );
                        continue;
                    }

                    $this->BlockValuesPlacement[$currentBlock][$varName][] = $file;
                }
                else
                {
                    $this->BlockValues[$currentBlock][$varName] = array();

                    // In direct access mode we create empty elements at the beginning of an array
                    // in case it is redefined in this ini file. So when we will save it, definition
                    // will be created as well.
                    if ( $this->AddArrayDefinition )
                    {
                        $this->BlockValues[$currentBlock][$varName][] = "";
                    }
                }
            }
            else if ( preg_match("#^([\w_*@-]+)(\\[([^\\]]*)\\])?=(.*)$#", $line, $valueArray ) )
            {
                $varName = trim( $valueArray[1] );
                $varValue = $valueArray[4];

                if ( $valueArray[2] )
                {
                    if ( $valueArray[3] )
                    {
                        $keyName = $valueArray[3];
                        if ( $placement )
                        {
                            $this->BlockValuesPlacement[$currentBlock][$varName][$keyName] = $file;
                        }
                        else
                        {
                            $this->BlockValues[$currentBlock][$varName][$keyName] = $varValue;
                        }
                    }
                    else
                    {
                        if ( $placement )
                        {
                            $this->BlockValuesPlacement[$currentBlock][$varName][] = $file;
                        }
                        else
                        {
                            $this->BlockValues[$currentBlock][$varName][] = $varValue;
                        }
                    }
                }
                else
                {
                    if ( $placement )
                    {
                        $this->BlockValuesPlacement[$currentBlock][$varName] = $file;
                    }
                    else
                    {
                        $this->BlockValues[$currentBlock][$varName] = $varValue;
                    }
                }
            }
        }
    }

    /*!
     \removes the cache file if it exists.
    */
    function resetCache()
    {
        if ( class_exists( 'sevenxValkeyINICache' ) )
        {
            $iniCache = sevenxValkeyINICache::instance();
            if ( $iniCache->isEnabled() )
            {
                if ( $this->CacheFile )
                    $iniCache->delete( $this->CacheFile );
                if ( $this->PlacementCacheFile )
                    $iniCache->delete( $this->PlacementCacheFile );
                return;
            }
        }

        if ( $this->CacheFile && file_exists( $this->CacheFile ) )
            unlink( $this->CacheFile );
        if ( $this->PlacementCacheFile && file_exists( $this->PlacementCacheFile ) )
            unlink( $this->PlacementCacheFile );
    }


    /**
     * The mode save() gives a settings file it creates: EZP_INI_SAVE_FILE_PERMISSION
     * when defined, else SAVE_FILE_PERMISSION (0640). Never writable by other users
     * and never with setuid, setgid or sticky bits, whatever is configured.
     *
     * @return int
     */
    public static function newSaveFileMode()
    {
        $mode = defined( 'EZP_INI_SAVE_FILE_PERMISSION' ) ? (int)EZP_INI_SAVE_FILE_PERMISSION : self::SAVE_FILE_PERMISSION;
        return $mode & 0775;
    }

    /**
     * The mode save() gives a settings file: an existing file keeps its own mode
     * (less the bit that lets other users write it), a new one gets newSaveFileMode().
     *
     * @param string|false $existingPath The file about to be replaced, false for a new one
     * @return int
     */
    public static function saveFileMode( $existingPath = false )
    {
        if ( $existingPath !== false )
        {
            clearstatcache( true, $existingPath );
            $mode = file_exists( $existingPath ) ? @fileperms( $existingPath ) : false;
            if ( $mode !== false )
                return $mode & 0775;
        }
        return self::newSaveFileMode();
    }

    /**
     * Owner and group for a settings file or directory created in $dir: those of $dir.
     * When $dir belongs to root (made by a process running as root, Velocity's workers
     * for one), those of the nearest directory above it inside the installation that does
     * not, so the site's own user can still read what a root process wrote.
     *
     * @param string $dir An existing directory
     * @return array array( uid|false, gid|false )
     */
    public static function saveFileOwnership( $dir )
    {
        clearstatcache();
        $uid = @fileowner( $dir );
        $gid = @filegroup( $dir );
        if ( $uid !== 0 )
            return array( $uid, $gid );

        $root = realpath( getcwd() );
        $d = realpath( $dir );
        if ( $root === false || $d === false )
            return array( $uid, $gid );
        $root = rtrim( $root, '/' );
        while ( $d !== $root && strpos( $d, $root . '/' ) === 0 )
        {
            $d = dirname( $d );
            $owner = @fileowner( $d );
            if ( $owner !== false && $owner !== 0 )
                return array( $owner, @filegroup( $d ) );
        }
        return array( $uid, $gid );
    }

    /**
     * Gives the file save() is about to move to $targetPath its mode, owner and group:
     * those of $targetPath when it exists, else newSaveFileMode() and saveFileOwnership()
     * of its directory. The owner is set only when running as root; the group whenever
     * this user may (root, or a group it belongs to).
     *
     * @param string $path The new file (not yet in place)
     * @param string $targetPath The path it will be moved to
     */
    protected static function applySaveFilePermissions( $path, $targetPath )
    {
        clearstatcache();
        if ( file_exists( $targetPath ) )
        {
            $uid = @fileowner( $targetPath );
            $gid = @filegroup( $targetPath );
        }
        else
        {
            list( $uid, $gid ) = self::saveFileOwnership( dirname( $targetPath ) );
        }
        @chmod( $path, eZFile::fileMode( self::saveFileMode( $targetPath ) ) );
        self::applySaveOwnership( $path, $uid, $gid );
    }

    /**
     * Sets owner (as root only) and group (if allowed) of a file save() wrote, quietly.
     */
    protected static function applySaveOwnership( $path, $uid, $gid )
    {
        clearstatcache( true, $path );
        if ( $uid !== false && function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 && @fileowner( $path ) !== $uid )
            @chown( $path, $uid );
        if ( $gid !== false && @filegroup( $path ) !== $gid )
            @chgrp( $path, $gid );
    }

    /**
     * Creates a settings directory and the missing ones above it: SAVE_DIRECTORY_PERMISSION
     * (it was 0777) and, as root, the owner and group saveFileOwnership() names.
     *
     * @param string $dirPath
     * @return bool
     */
    protected static function makeSaveDirectory( $dirPath )
    {
        $missing = array();
        for ( $d = rtrim( $dirPath, '/' ); $d !== '' && $d !== '.' && !file_exists( $d ); $d = dirname( $d ) )
        {
            $missing[] = $d;
            if ( dirname( $d ) === $d )
                break;
        }
        foreach ( array_reverse( $missing ) as $d )
        {
            if ( !eZDir::mkdir( $d, self::SAVE_DIRECTORY_PERMISSION ) && !is_dir( $d ) )
                return false;
            list( $uid, $gid ) = self::saveFileOwnership( dirname( $d ) );
            self::applySaveOwnership( $d, $uid, $gid );
        }
        return is_dir( $dirPath );
    }

    /*!
      Saves the file to disk.
      If filename is given the file is saved with that name if not the current name is used.
      If \a $useOverride is true then the file will be placed in the override directory,
      if \a $useOverride is "append" it will append ".append" to the filename.
    */
    function save( $fileName = false, $suffix = false, $useOverride = false,
                   $onlyModified = false, $useRootDir = true, $resetArrays = false,
                   $encapsulateInPHP = true )
    {
        // with site.ini [ConfigurationSettings] ManagedByDeployment=enabled the settings come from the
        // deployment only; a web request does not write an INI file (command line scripts still do). Measured
        // before: settings/edit and visual/toolbar saved *.ini.append.php into settings/ of the release.
        if ( class_exists( 'expManagedConfiguration' ) && expManagedConfiguration::refusesWrite() )
        {
            eZDebug::writeError( "Refusing to save '" . ( $fileName === false ? $this->FileName : $fileName ) .
                                 "': site.ini [ConfigurationSettings] ManagedByDeployment is enabled", __METHOD__ );
            return false;
        }

        // a settings file is written: no copy the kernel service container keeps for its worker scope is current
        self::flushSharedStore();

        $lineSeparator = eZSys::lineSeparator();
        $pathArray = array();
        $dirArray = array();
        if ( $fileName === false )
            $fileName = $this->FileName;
        if ( $useRootDir === true )
        {
            $pathArray[] = $this->RootDir;
            $dirArray[] = $this->RootDir;
        }
        else if ( is_string( $useRootDir ) )
        {
            $pathArray[] = $useRootDir;
            $dirArray[] = $useRootDir;
        }
        if ( $useOverride )
        {
            $pathArray[] = 'override';
            $dirArray[] = 'override';
        }
        if ( $useOverride === 'append' )
            $fileName .= '.append';
        if ( $suffix !== false )
            $fileName .= $suffix;

        /* Try to guess which filename would fit better: 'xxx.apend' or 'xxx.append.php'.
         * We choose 'xxx.append.php' in all cases except when
         * 'xxx.append' exists already and 'xxx.append.php' does not exist.
         */
        if( strstr( $fileName, '.append' ) )
        {
            $fnAppend    = preg_replace( '#\.php$#', '', $fileName );
            $fnAppendPhp = $fnAppend.'.php';
            $fpAppend    = eZDir::path( array_merge( $pathArray, array( $fnAppend ) ) );
            $fpAppendPhp = eZDir::path( array_merge( $pathArray, array( $fnAppendPhp ) ) );
            $fileName = ( file_exists( $fpAppend ) && !file_exists( $fpAppendPhp ) )
                       ? $fnAppend : $fnAppendPhp;
        }

        $originalFileName = $fileName;

        // Every section name, setting name, array key and value is written to
        // the file as it is. A line break in any of them starts a new line that
        // eZINI then reads as a setting or a section of its own, a NUL byte cuts
        // the file short for some readers, and in a *.ini.append.php file, which
        // is one PHP comment (the open tag and comment start, the settings, then
        // the comment end and close tag), a comment end in a value closes the
        // comment early and whatever follows it runs as PHP when the file is
        // requested or included. Such a value is refused before anything is
        // written, so the file on disk is left exactly as it was; stripping the
        // characters instead would store a different setting than the caller
        // asked for without telling it.
        $phpWrapped = $encapsulateInPHP || preg_match( '#\.php$#', $originalFileName );
        $unsafe = $this->findUnsafeSaveContent( $onlyModified, $phpWrapped );
        if ( $unsafe !== false )
        {
            eZDebug::writeError( "Refusing to save '$originalFileName': $unsafe", __METHOD__ );
            return false;
        }

        $backupFileName = $originalFileName . eZSys::backupFilename();
        $fileName .= '.tmp';

        $dirPath = eZDir::path( $dirArray );
        if ( !file_exists( $dirPath ) )
            self::makeSaveDirectory( $dirPath );

        $filePath = eZDir::path( array_merge( $pathArray, array( $fileName ) ) );
        $originalFilePath = eZDir::path( array_merge( $pathArray, array( $originalFileName ) ) );
        $backupFilePath = eZDir::path( array_merge( $pathArray, array( $backupFileName ) ) );

        $roundTripContent = $this->buildRoundTripSaveContent( $originalFilePath, $onlyModified, $resetArrays );
        // the file as it was, for the audit record of what this save changes (system.setting.write)
        $auditOld = class_exists( 'expAudit' ) && file_exists( $originalFilePath ) ? @file_get_contents( $originalFilePath ) : '';

        // The temporary file holds the settings (passwords included) until it is moved into place:
        // readable by this user only until it gets its final mode below.
        if ( @file_put_contents( $filePath, '' ) !== false )
            @chmod( $filePath, eZFile::fileMode( 0600 ) );

        if ( $roundTripContent !== false )
        {
            if ( file_put_contents( $filePath, $roundTripContent ) === false )
            {
                eZDebug::writeError( "Failed opening file '$filePath' for writing", __METHOD__ );
                return false;
            }
        }
        else
        {
            $fp = @fopen( $filePath, "w+");
            if ( !$fp )
            {
                eZDebug::writeError( "Failed opening file '$filePath' for writing", __METHOD__ );
                return false;
            }
            $writeOK = true;
            $written = 0;

            $charset = $this->Codec ? $this->Codec->RequestedOutputCharsetCode : $this->Charset;
            if ( $encapsulateInPHP )
            {
                $written = fwrite( $fp, "<?php /* #?ini charset=\"$charset\"?$lineSeparator$lineSeparator" );
            }
            else
            {
                $written = fwrite( $fp, "#?ini charset=\"$charset\"?$lineSeparator$lineSeparator" );
            }

            if ( $written === false )
                $writeOK = false;
            $i = 0;
            if ( $writeOK )
            {
                foreach( array_keys( $this->BlockValues ) as $blockName )
                {
                    if ( $onlyModified )
                    {
                        $groupHasModified = false;
                        if ( isset( $this->ModifiedBlockValues[$blockName] ) )
                        {
                            foreach ( $this->ModifiedBlockValues[$blockName] as $modifiedValue )
                            {
                                if ( $modifiedValue )
                                    $groupHasModified = true;
                            }
                        }
                        if ( !$groupHasModified )
                            continue;
                    }
                    $written = 0;
                    if ( $i > 0 )
                        $written = fwrite( $fp, "$lineSeparator" );
                    if ( $written === false )
                    {
                        $writeOK = false;
                        break;
                    }
                    $written = fwrite( $fp, "[$blockName]$lineSeparator" );
                    if ( $written === false )
                    {
                        $writeOK = false;
                        break;
                    }
                    foreach( array_keys( $this->BlockValues[$blockName] ) as $blockVariable )
                    {
                        if ( $onlyModified )
                        {
                            if ( !isset( $this->ModifiedBlockValues[$blockName][$blockVariable] ) or
                                 !$this->ModifiedBlockValues[$blockName][$blockVariable] )
                                continue;
                        }
                        $varKey = $blockVariable;
                        $varValue = $this->BlockValues[$blockName][$blockVariable];
                        if ( is_array( $varValue ) )
                        {
                            if ( count( $varValue ) > 0 )
                            {
                                $customResetArray = ( isset( $this->BlockValues[$blockName]['ResetArrays'] ) and
                                                      $this->BlockValues[$blockName]['ResetArrays'] == 'false' )
                                                    ? true
                                                    : false;
                                if ( $resetArrays and !$customResetArray )
                                    $written = fwrite( $fp, "$varKey" . "[]$lineSeparator" );
                                foreach ( $varValue as $varArrayKey => $varArrayValue )
                                {
                                    if ( is_string( $varArrayKey ) )
                                        $written = fwrite( $fp, "$varKey" . "[$varArrayKey]=$varArrayValue$lineSeparator" );
                                    else
                                    {
                                        if ( $varArrayValue == NULL )
                                            $written = fwrite( $fp, "$varKey" . "[]$lineSeparator" );
                                        else
                                            $written = fwrite( $fp, "$varKey" . "[]=$varArrayValue$lineSeparator" );
                                    }
                                    if ( $written === false )
                                        break;
                                }
                            }
                            else
                                $written = fwrite( $fp, "$varKey" . "[]$lineSeparator" );
                        }
                        else
                        {
                            $written = fwrite( $fp, "$varKey=$varValue$lineSeparator" );
                        }
                        if ( $written === false )
                        {
                            $writeOK = false;
                            break;
                        }
                    }
                    if ( !$writeOK )
                        break;
                    ++$i;
                }
            }
            if ( $writeOK )
            {
                if ( $encapsulateInPHP )
                {
                    $written = fwrite( $fp, "*/ ?>" );

                    if ( $written === false )
                        $writeOK = false;
                }
            }
            @fclose( $fp );
            if ( !$writeOK )
            {
                unlink( $filePath );
                return false;
            }
        }

        // mode, owner and group of the file it replaces; for a new file SAVE_FILE_PERMISSION
        // and the directory's owner and group (doc/eng-us/bc/6.0/ini-save-file-permissions.md)
        self::applySaveFilePermissions( $filePath, $originalFilePath );

        if ( file_exists( $backupFilePath ) )
            unlink( $backupFilePath );
        if ( file_exists( $originalFilePath ) )
        {
            if ( !rename( $originalFilePath, $backupFilePath ) )
                return false;
        }
        if ( !rename( $filePath, $originalFilePath ) )
        {
            rename( $backupFilePath, $originalFilePath );
            return false;
        }

        // Audit (doc/eng-us/bc/6.0/audit.md, system.setting.write): one record per changed variable, secrets as [secret]
        if ( class_exists( 'expAudit' ) )
            self::auditSave( $originalFilePath, $originalFileName, $auditOld );

        return true;
    }

    /**
     * Records a file written by save() (system.setting.write through expAudit::settingWrite(), which compares
     * the old and the new content variable by variable). Never throws.
     *
     * @param string $path
     * @param string $fileName site.ini.append.php
     * @param string|false $old
     */
    protected static function auditSave( $path, $fileName, $old )
    {
        try
        {
            $new = @file_get_contents( $path );
            if ( $new === false || $new === $old )
                return;
            $relative = ltrim( str_replace( '\\', '/', $path ), '/' );
            $root = rtrim( str_replace( '\\', '/', getcwd() ), '/' ) . '/';
            if ( strpos( $relative, ltrim( $root, '/' ) ) === 0 )
                $relative = substr( $relative, strlen( ltrim( $root, '/' ) ) );
            $scope = 'global';
            if ( preg_match( '#settings/siteaccess/([^/]+)/#', $relative, $m ) )
                $scope = 'siteaccess:' . $m[1];
            elseif ( strpos( $relative, 'settings/override/' ) !== false )
                $scope = 'override';
            elseif ( preg_match( '#extension/([^/]+)/settings/#', $relative, $m ) )
                $scope = 'extension:' . $m[1];
            $file = preg_replace( '/\.append(\.php)?$|\.php$/', '', (string)$fileName );
            expAudit::settingWrite( $file, $scope, $relative, $old === false ? '' : (string)$old, (string)$new );
        }
        catch ( Throwable $e )
        {
        }
    }

    /**
     * Looks for a section name, setting name, array key or value that cannot be
     * written to an INI file safely (see save()).
     *
     * It walks the same settings the plain writer of save() writes, which is a
     * superset of what the comment-preserving writer touches, so both are
     * covered by one check.
     *
     * @param bool $onlyModified Only the settings save() would write in this mode
     * @param bool $phpWrapped   The file is wrapped in a PHP comment
     * @return string|false A description of the first unsafe item, or false
     */
    protected function findUnsafeSaveContent( $onlyModified, $phpWrapped )
    {
        foreach ( $this->BlockValues as $blockName => $blockVariables )
        {
            if ( $onlyModified && !$this->groupHasModifiedValues( $blockName ) )
                continue;
            if ( $reason = self::unsafeSaveText( $blockName, $phpWrapped ) )
                return "section name $reason";
            if ( !is_array( $blockVariables ) )
                continue;
            foreach ( $blockVariables as $varKey => $varValue )
            {
                if ( $onlyModified && !$this->isVariableModified( $blockName, $varKey ) )
                    continue;
                if ( $reason = self::unsafeSaveText( $varKey, $phpWrapped ) )
                    return "setting name in [$blockName] $reason";
                $items = is_array( $varValue ) ? $varValue : array( $varValue );
                foreach ( $items as $itemKey => $itemValue )
                {
                    if ( is_string( $itemKey ) && ( $reason = self::unsafeSaveText( $itemKey, $phpWrapped ) ) )
                        return "array key of [$blockName] $varKey $reason";
                    if ( $reason = self::unsafeSaveText( $itemValue, $phpWrapped ) )
                        return "value of [$blockName] $varKey $reason";
                }
            }
        }
        return false;
    }

    /**
     * @param mixed $text
     * @param bool $phpWrapped
     * @return string|false Why $text cannot be written to an INI file, or false
     */
    protected static function unsafeSaveText( $text, $phpWrapped )
    {
        if ( is_array( $text ) || is_object( $text ) )
            return 'is not a scalar';
        $text = (string)$text;
        if ( strpbrk( $text, "\r\n\0" ) !== false )
            return 'contains a line break or NUL byte';
        if ( $phpWrapped && strpos( $text, '*/' ) !== false )
            return 'contains the end of a PHP comment';
        return false;
    }

    /**
     * Creates an in-memory round-trip representation used to preserve comments and whitespace.
     *
     * @param string $contents
     * @return array
     */
    protected function buildRoundTripData( $contents )
    {
        $lines = explode( "\n", $contents );
        return array(
            'lines' => $lines,
            'parsed' => $this->parseRoundTripLines( $lines )
        );
    }

    /**
     * Attempts to generate a comment-preserving save output.
     * Returns false if round-trip mode cannot be safely used.
     *
     * @param string $originalFilePath
     * @param bool $onlyModified
     * @param bool $resetArrays
     * @return string|false
     */
    protected function buildRoundTripSaveContent( $originalFilePath, $onlyModified, $resetArrays )
    {
        if ( !$this->DirectAccess )
            return false;

        $normalizedPath = $this->normalizePathForRoundTrip( $originalFilePath );
        if ( !isset( $this->RoundTripData[$normalizedPath] ) )
        {
            if ( !$this->loadRoundTripSourceFromFile( $normalizedPath ) )
                return false;
        }

        $data = $this->RoundTripData[$normalizedPath];
        $lines = $data['lines'];

        // The line that closes the PHP wrapper of a *.ini.append.php file (the
        // comment end followed by the PHP close tag) is set aside while the
        // settings are edited and put back last. Left in place it counted as
        // part of the last section, so a new setting was inserted after it and
        // a new section appended after it -- outside the INI block, ignored by
        // eZINI and emitted as page output by PHP. Trailing blank lines after
        // the marker go with it.
        $trailer = array();
        for ( $i = count( $lines ) - 1; $i >= 0; --$i )
        {
            if ( preg_match( '#^\s*\*/\s*\?>\s*$#', $lines[$i] ) )
            {
                $trailer = array_splice( $lines, $i );
                break;
            }
            if ( trim( $lines[$i] ) !== '' )
                break;
        }

        // Remove deleted sections and settings when full save is requested.
        if ( !$onlyModified )
        {
            $parsed = $this->parseRoundTripLines( $lines );
            foreach ( array_keys( $parsed['sections'] ) as $sectionName )
            {
                if ( !isset( $this->BlockValues[$sectionName] ) )
                {
                    $sectionDef = $parsed['sections'][$sectionName];
                    $length = $sectionDef['end'] - $sectionDef['start'] + 1;
                    array_splice( $lines, $sectionDef['start'], $length );
                    $parsed = $this->parseRoundTripLines( $lines );
                }
            }
        }

        foreach ( $this->BlockValues as $blockName => $blockVariables )
        {
            if ( $onlyModified && !$this->groupHasModifiedValues( $blockName ) )
                continue;

            $parsed = $this->parseRoundTripLines( $lines );
            if ( !isset( $parsed['sections'][$blockName] ) )
            {
                $newSectionLines = array();
                if ( !empty( $lines ) && end( $lines ) !== '' )
                    $newSectionLines[] = '';
                $newSectionLines[] = '[' . $blockName . ']';

                foreach ( $blockVariables as $varKey => $varValue )
                {
                    if ( $onlyModified && !$this->isVariableModified( $blockName, $varKey ) )
                        continue;
                    foreach ( $this->variableToLines( $blockName, $varKey, $varValue, $resetArrays ) as $newLine )
                    {
                        $newSectionLines[] = $newLine;
                    }
                }

                $lines = array_merge( $lines, $newSectionLines );
                continue;
            }

            $sectionSettings = isset( $parsed['settings'][$blockName] ) ? $parsed['settings'][$blockName] : array();

            if ( !$onlyModified )
            {
                foreach ( array_keys( $sectionSettings ) as $existingVarName )
                {
                    if ( !isset( $blockVariables[$existingVarName] ) )
                    {
                        $lineIndexes = $sectionSettings[$existingVarName];
                        rsort( $lineIndexes );
                        foreach ( $lineIndexes as $lineIndex )
                        {
                            array_splice( $lines, $lineIndex, 1 );
                        }
                        $parsed = $this->parseRoundTripLines( $lines );
                        $sectionSettings = isset( $parsed['settings'][$blockName] ) ? $parsed['settings'][$blockName] : array();
                    }
                }
            }

            foreach ( $blockVariables as $varKey => $varValue )
            {
                if ( $onlyModified && !$this->isVariableModified( $blockName, $varKey ) )
                    continue;

                $parsed = $this->parseRoundTripLines( $lines );
                $sectionSettings = isset( $parsed['settings'][$blockName] ) ? $parsed['settings'][$blockName] : array();

                // Round-trip mode patches only targeted keys (see
                // doc/eng-us/bc/6.0/eZINI_PRESERVES_COMMENTS.md). A variable that already
                // exists on disk and was never touched via setVariable() must be
                // left byte-for-byte as-is, even on a full ($onlyModified = false)
                // save - otherwise every array setting in the file gets reformatted
                // from BlockValues and loses pre-existing "Key[]" reset markers.
                if ( isset( $sectionSettings[$varKey] ) && !$this->isVariableModified( $blockName, $varKey ) )
                    continue;

                $newLines = $this->variableToLines( $blockName, $varKey, $varValue, $resetArrays );

                if ( isset( $sectionSettings[$varKey] ) )
                {
                    $lineIndexes = $sectionSettings[$varKey];
                    sort( $lineIndexes );
                    $first = $lineIndexes[0];

                    rsort( $lineIndexes );
                    foreach ( $lineIndexes as $lineIndex )
                    {
                        array_splice( $lines, $lineIndex, 1 );
                    }

                    array_splice( $lines, $first, 0, $newLines );
                }
                else
                {
                    // After the section's last real line, not after the blank
                    // lines that separate it from the next one.
                    $insertAt = $parsed['sections'][$blockName]['end'] + 1;
                    $sectionStart = $parsed['sections'][$blockName]['start'];
                    while ( $insertAt - 1 > $sectionStart && trim( $lines[$insertAt - 1] ) === '' )
                        --$insertAt;
                    array_splice( $lines, $insertAt, 0, $newLines );
                }
            }
        }

        if ( $trailer )
        {
            if ( !empty( $lines ) && end( $lines ) !== '' )
                $lines[] = '';
            $lines = array_merge( $lines, $trailer );
        }

        return implode( "\n", $lines );
    }

    /**
     * Loads round-trip source data directly from disk for direct-access saves.
     * This is needed when ini values were restored from cache and parseFile() did not run.
     *
     * @param string $normalizedPath
     * @return bool
     */
    protected function loadRoundTripSourceFromFile( $normalizedPath )
    {
        if ( !$normalizedPath || !file_exists( $normalizedPath ) )
            return false;

        $contents = file_get_contents( $normalizedPath );
        if ( $contents === false )
            return false;

        $contents = str_replace( "\r", '', $contents );
        if ( $this->Codec )
            $contents = $this->Codec->convertString( $contents );

        $this->RoundTripData[$normalizedPath] = $this->buildRoundTripData( $contents );
        return true;
    }

    /**
     * Parses ini content lines into section and setting line indexes.
     *
     * @param array $lines
     * @return array
     */
    protected function parseRoundTripLines( array $lines )
    {
        $sections = array();
        $settings = array();
        $currentBlock = '';
        $lastSection = null;

        foreach ( $lines as $index => $line )
        {
            if ( $line === '' || $line[0] === '#' )
                continue;

            $lineWithoutComment = $line;
            if ( preg_match( "/^(.+)##.*/", $lineWithoutComment, $regs ) )
                $lineWithoutComment = $regs[1];

            if ( trim( $lineWithoutComment ) === '' )
                continue;

            // An [Include ...] line is kept as written: it is no group, it ends the group before it (as in
            // parseFile()), and a save never removes it
            if ( preg_match( "#^\[Include\s+(\S.*?)\s*\]\s*$#", $lineWithoutComment ) )
            {
                if ( $lastSection !== null )
                    $sections[$lastSection]['end'] = $index - 1;
                $lastSection = null;
                $currentBlock = '';
                continue;
            }

            if ( preg_match( "#^\[(.+)\]\s*$#", $lineWithoutComment, $newBlockNameArray ) )
            {
                if ( $lastSection !== null )
                    $sections[$lastSection]['end'] = $index - 1;

                $currentBlock = trim( $newBlockNameArray[1] );
                $sections[$currentBlock] = array( 'start' => $index, 'end' => count( $lines ) - 1 );
                $lastSection = $currentBlock;
                continue;
            }

            if ( $currentBlock === '' )
                continue;

            if ( preg_match( "#^([\\w_*@-]+)\\[\\]$#", $lineWithoutComment, $valueArray ) )
            {
                $varName = trim( $valueArray[1] );
                $settings[$currentBlock][$varName][] = $index;
            }
            else if ( preg_match( "#^([\\w_*@-]+)(\\[([^\\]]*)\\])?=(.*)$#", $lineWithoutComment, $valueArray ) )
            {
                $varName = trim( $valueArray[1] );
                $settings[$currentBlock][$varName][] = $index;
            }
        }

        return array(
            'sections' => $sections,
            'settings' => $settings
        );
    }

    /**
     * Normalizes paths for round-trip cache lookups.
     *
     * @param string $path
     * @return string
     */
    protected function normalizePathForRoundTrip( $path )
    {
        if ( $path === false || $path === null )
            return '';

        if ( ( $path !== '' && !eZDir::isAbsolutePath( $path ) ) )
        {
            $path = self::installationRoot() . $path;
        }

        $realPath = realpath( $path );
        return $realPath !== false ? $realPath : $path;
    }

    /**
     * Returns true if at least one variable in group is marked as modified.
     *
     * @param string $blockName
     * @return bool
     */
    protected function groupHasModifiedValues( $blockName )
    {
        if ( !isset( $this->ModifiedBlockValues[$blockName] ) )
            return false;

        foreach ( $this->ModifiedBlockValues[$blockName] as $modifiedValue )
        {
            if ( $modifiedValue )
                return true;
        }

        return false;
    }

    /**
     * Serializes a variable to ini lines while reusing legacy save formatting.
     *
     * @param string $blockName
     * @param string $varKey
     * @param mixed $varValue
     * @param bool $resetArrays
     * @return array
     */
    protected function variableToLines( $blockName, $varKey, $varValue, $resetArrays )
    {
        $lines = array();
        if ( is_array( $varValue ) )
        {
            if ( count( $varValue ) > 0 )
            {
                $customResetArray = ( isset( $this->BlockValues[$blockName]['ResetArrays'] ) and
                                      $this->BlockValues[$blockName]['ResetArrays'] == 'false' )
                                    ? true
                                    : false;
                if ( $resetArrays and !$customResetArray )
                    $lines[] = $varKey . '[]';

                foreach ( $varValue as $varArrayKey => $varArrayValue )
                {
                    if ( is_string( $varArrayKey ) )
                        $lines[] = $varKey . '[' . $varArrayKey . ']=' . $varArrayValue;
                    else if ( $varArrayValue == null )
                        $lines[] = $varKey . '[]';
                    else
                        $lines[] = $varKey . '[]=' . $varArrayValue;
                }
            }
            else
            {
                $lines[] = $varKey . '[]';
            }
        }
        else
        {
            $lines[] = $varKey . '=' . $varValue;
        }

        return $lines;
    }

    /*!
     Removes all read data from .ini files.
    */
    function reset()
    {
        $this->BlockValues = array();
        $this->ModifiedBlockValues = array();
        $this->RoundTripData = array();
        $this->LastParsedInputFiles = array();
        $this->IncludedFiles = array();
    }

    /**
     * The files read through [Include <pattern>] lines in the last parse, and the directories their patterns
     * look in (a file added there or removed changes the directory's time). They are recorded in the INI cache
     * next to the input files, and with the file time check on a change to any of them rebuilds the cache, as
     * a change to an input file does. Empty when no file uses an include, and for a direct-access instance
     * (the INI editor), which keeps the lines as written and does not read the included files.
     *
     * @return array
     */
    public function includedFiles()
    {
        return $this->IncludedFiles;
    }

    /**
     * Reads the files of an [Include <pattern>] line of $file: the pattern is relative to the directory of $file
     * and may hold wildcards (glob: *, ?, [...]); the files are read in name order, each as if its settings stood
     * at that place, and may include files of their own. A pattern that matches no file is a notice; a file that
     * is already being read further up (a loop) is skipped with a warning, as is nesting deeper than
     * INCLUDE_MAX_DEPTH.
     *
     * With thanks to Mugo Web: portions derived from LoveStack (mugoweb/ezpublish-legacy, commit f7c382bc2b),
     * Copyright (C) Mugo Web, GPL v2
     *
     * @param string $file the including file
     * @param string $pattern the pattern as written
     * @param bool|string $placement as parseFile()
     */
    protected function parseIncludes( $file, $pattern, $placement )
    {
        $dir = dirname( $file );
        $fullPattern = ( $dir === '.' ? '' : $dir . '/' ) . ltrim( $pattern, '/' );
        $patternDir = dirname( $fullPattern );
        if ( !in_array( $patternDir, $this->IncludedFiles, true ) && is_dir( $patternDir ) )
            $this->IncludedFiles[] = $patternDir;

        $matches = glob( $fullPattern );
        $matches = is_array( $matches ) ? array_values( array_filter( $matches, 'is_file' ) ) : array();
        if ( !$matches )
        {
            eZDebug::writeNotice( "[Include $pattern] in '$file' matches no file", __METHOD__ );
            return;
        }
        sort( $matches, SORT_STRING );

        $self = realpath( $file );
        $pushed = false;
        if ( $self !== false && !in_array( $self, $this->IncludeStack, true ) )
        {
            $this->IncludeStack[] = $self;
            $pushed = true;
        }
        if ( count( $this->IncludeStack ) > self::INCLUDE_MAX_DEPTH )
        {
            eZDebug::writeWarning( "[Include $pattern] in '$file' nests deeper than " . self::INCLUDE_MAX_DEPTH . " files and is not read", __METHOD__ );
        }
        else
        {
            // Each file names its own charset, which parseFile() takes over; the includer's comes back after
            $charset = $this->Charset;
            $codec = isset( $this->Codec ) ? $this->Codec : null;
            foreach ( $matches as $includeFile )
            {
                $real = realpath( $includeFile );
                if ( $real !== false && in_array( $real, $this->IncludeStack, true ) )
                {
                    eZDebug::writeWarning( "[Include $pattern] in '$file' would read '$includeFile' again, which includes it: skipped", __METHOD__ );
                    continue;
                }
                if ( !in_array( $includeFile, $this->IncludedFiles, true ) )
                    $this->IncludedFiles[] = $includeFile;
                $this->parseFile( $includeFile, $placement );
            }
            $this->Charset = $charset;
            $this->Codec = $codec;
        }
        if ( $pushed )
            array_pop( $this->IncludeStack );
    }

    /*!
     \return the root directory from where all .ini and override files are read.

     This is set by the instance() or eZINI() functions.
    */
    function rootDir()
    {
        return $this->RootDir;
    }

    /**
     * Return the override directories witch raw override dir data, or within a scope if $scope is set,
     * see {@link eZINI::defaultOverrideDirs()} for how the raw data looks like.
     *
     * @param string|null|false $scope See {@link eZINI::defaultOverrideDirs()} for possible scope values
     *              If false then you'll get raw override dir structure, null (default) is a simplified
     *              variant withouth scopes that is easy to iterate over.
     * @return array
     */
    function overrideDirs( $scope = null )
    {
        if ( $this->UseLocalOverrides == true )
            $dirs =& $this->LocalOverrideDirArray;
        else
            $dirs =& self::$GlobalOverrideDirArray;

        return self::overrideDirsByScope( $dirs, $scope );
    }

    /**
     * Return the global override directories witch raw override dir data, or within a scope if $scope is set,
     * see {@link eZINI::defaultOverrideDirs()} for how the raw data looks like.
     *
     * @param string|false|null $scope See {@link eZINI::defaultOverrideDirs()} for possible scope values
     *              If false then you'll get raw override dir structure, null (default) is a simplified
     *              variant withouth scopes that is easy to iterate over.
     * @return array
     */
    public static function globalOverrideDirs( $scope = null )
    {
        return self::overrideDirsByScope( self::$GlobalOverrideDirArray, $scope );
    }

    /**
     * Return the override directories witch raw override dir data, or within a scope if $scope is set,
     * see {@link eZINI::defaultOverrideDirs()} for how the raw data looks like.
     *
     * @param array $dirs Directories directly from internal raw structure (see above).
     * @param string|null|false $scope See {@link eZINI::defaultOverrideDirs()} for possible scope values
     *              If false then you'll get raw override dir structure, null (default) is a simplified
     *              variant withouth scopes that is easy to iterate over.
     * @return array
     */
    protected static function overrideDirsByScope( array $dirs, $scope = null )
    {
        if ( $scope !== null )
        {
            if ( $scope === false )
                return $dirs;
            if ( isset( $dirs[$scope] ) )
                return $dirs[$scope];
            eZDebug::writeWarning( "Undefined override dir scope: '$scope'", __METHOD__ );
        }

        return array_merge( $dirs['sa-extension'], $dirs['siteaccess'], $dirs['extension'], $dirs['override'] );
    }

    /**
     * Default override directories as raw array data
     *
     * @return array An associated array of associated arrays of arrays..
     *               First level keys are the scope and values are arrays
     *               Second level keys are identifier (numberic if not defined by caller) and value is arrays
     *               Third level contains (string) override dir, (bool) global flag if false then
     *               relative to {@link $RootDir} and (string|false) optional identifier as used by
     *               {@link eZINI::prependOverrideDir()} to match and replace values on.
     */
    static public function defaultOverrideDirs()
    {
        static $def =  array(
                'sa-extension' => array(),
                'siteaccess' => array(),
                'extension' => array(),
                'override' => array( array( 'override', false ) )
        );
        return $def;
    }

    /**
     * Set the override directories witch raw override dir data, or within a scope if $scope is set,
     * see {@link eZINI::defaultOverrideDirs()} for how the raw data looks like.
     *
     * @param array $newDirs
     * @param string|false $scope See {@link eZINI::defaultOverrideDirs()} for possible scope values
     */
    function setOverrideDirs( array $newDirs, $scope = false )
    {
        if ( $this->UseLocalOverrides == true )
            $dirs =& $this->LocalOverrideDirArray;
        else
        {
            $dirs =& self::$GlobalOverrideDirArray;
            // the global directories change: no stored instance of the kernel service container matches them
            self::detachSharedStore();
        }

        if ( $scope === false )
            $dirs = $newDirs;
        else if ( isset( $dirs[$scope] ) )
            $dirs[$scope] = $newDirs;
        else
            eZDebug::writeWarning( "Undefined override dir scope: '$scope'", __METHOD__ );

        $this->CacheFile = false;
    }

    /**
     * Reset the global override directories with data from {@link eZINI::defaultOverrideDirs()}
     */
    static public function resetGlobalOverrideDirs()
    {
        self::$GlobalOverrideDirArray = self::defaultOverrideDirs();
        self::detachSharedStore();
    }

    /**
     * Reset the override directories with data from {@link eZINI::defaultOverrideDirs()}
     */
    public function resetOverrideDirs()
    {
        $this->setOverrideDirs( self::defaultOverrideDirs() );
    }

    /**
     * Removes an override dir by identifier
     * See {@link eZINI::defaultOverrideDirs()} for how these parameters are used.
     *
     * @param string $identifier Will remove existing directory with identifier it it exists
     * @param string $scope By default 'extension'
     * @return bool True if new dir was appended, false if there was a $identifier match and a overwrite
     */
    function removeOverrideDir( $identifier, $scope = 'extension' )
    {
        if ( $this->UseLocalOverrides == true )
            $dirs =& $this->LocalOverrideDirArray;
        else
        {
            $dirs =& self::$GlobalOverrideDirArray;
            // the global directories change: no stored instance of the kernel service container matches them
            self::detachSharedStore();
        }

        if ( !$identifier || !is_string( $identifier ) )
        {
            eZDebug::writeError( "\$identifier must be a string", __METHOD__ );
            return false;
        }

        if ( !isset( $dirs[$scope] ) )
        {
            eZDebug::writeWarning( "Undefined override dir scope: '$scope'", __METHOD__ );
            $scope = 'extension';
        }

        $overrideRemoved = false;
        if ( isset( $dirs[$scope][$identifier] ) )
        {
            unset( $dirs[$scope][$identifier] );
            $overrideRemoved = true;
            $this->CacheFile = false;
        }

        return $overrideRemoved;
    }

    /**
     * Prepends the override directory $dir to the override directory list.
     * Prepends override dir to 'extension' scope by default, bellow siteaccess and override settings.
     * See {@link eZINI::defaultOverrideDirs()} for how these parameters are used.
     *
     * @param string $dir
     * @param bool $globalDir
     * @param string|false $identifier Will overwrite existing directory with same identifier if set
     * @param string|null $scope
     * @return bool True if new dir was prepended, false if there was a $identifier match and a overwrite
     */
    function prependOverrideDir( $dir, $globalDir = false, $identifier = false, $scope = null )
    {
        if ( self::isDebugEnabled() )
            eZDebug::writeNotice( "Prepending override dir '$dir'", "eZINI" );

        if ( $this->UseLocalOverrides == true )
            $dirs =& $this->LocalOverrideDirArray;
        else
        {
            $dirs =& self::$GlobalOverrideDirArray;
            // the global directories change: no stored instance of the kernel service container matches them
            self::detachSharedStore();
        }

        $scope = self::selectOverrideScope( $scope, $identifier, $dir, 'extension' );

        // Check if the override with the current identifier already exists
        $overrideOverwritten = false;
        if ( $identifier && isset( $dirs[$scope][$identifier] ) )
        {
            $dirs[$scope][$identifier] = array( $dir, $globalDir );
            $overrideOverwritten = true;
        }
        else
        {
            // array_merge() is to be used below instead of the "+" operator because the
            // position of elements in this mixed hash/list is important!
            if ( $identifier )
                $dirs[$scope] = array_merge( array( $identifier => array( $dir, $globalDir ) ), $dirs[$scope] );
            else
                $dirs[$scope] = array_merge( array( array( $dir, $globalDir ) ), $dirs[$scope] );
        }

        $this->CacheFile = false;
        return $overrideOverwritten === false;
     }

    /**
     * Appends the override directory $dir to the override directory list.
     * Appends override dir to 'override' scope if scope is not defined, meaning above anything else.
     * See {@link eZINI::defaultOverrideDirs()} for how these parameters are used.
     *
     * @param string $dir
     * @param bool $globalDir
     * @param string|false $identifier Will overwrite existing directory with same identifier if set
     * @param string|null $scope
     * @return bool True if new dir was appended, false if there was a $identifier match and a overwrite
     */
    function appendOverrideDir( $dir, $globalDir = false, $identifier = false, $scope = null )
    {
        if ( self::isDebugEnabled() )
            eZDebug::writeNotice( "Appending override dir '$dir'", __METHOD__ );

        if ( $this->UseLocalOverrides == true )
            $dirs =& $this->LocalOverrideDirArray;
        else
        {
            $dirs =& self::$GlobalOverrideDirArray;
            // the global directories change: no stored instance of the kernel service container matches them
            self::detachSharedStore();
        }

        $scope = self::selectOverrideScope( $scope, $identifier, $dir, 'override' );

        // Check if the override with the current identifier already exists
        $overrideOverwritten = false;
        if ( $identifier && isset( $dirs[$scope][$identifier] ) )
        {
            $dirs[$scope][$identifier] = array( $dir, $globalDir );
            $overrideOverwritten = true;
        }
        else
        {
            if ( $identifier )
                $dirs[$scope][$identifier] = array( $dir, $globalDir );
            else
                $dirs[$scope][] = array( $dir, $globalDir );
        }

        $this->CacheFile = false;
        return $overrideOverwritten === false;
    }

    /**
     * Function to handle bc with code from pre 4.4 that does not know about scopes
     *
     * @since 4.4
     * @param string|null $scope
     * @param string $identifier
     * @param string $dir
     * @param string $default
     * @return string
     */
    protected static function selectOverrideScope( $scope, $identifier, $dir, $default )
    {
        if ( $scope !== null )
        {
            $def = self::defaultOverrideDirs();
            if ( isset( $def[$scope] ) )
                return $scope;
            eZDebug::writeWarning( "Undefined override dir scope: '$scope' with dir: '$dir'", __METHOD__ );
        }
        if ( $identifier === 'siteaccess' )
            return 'siteaccess';
        else if ( $identifier && strpos($identifier, 'extension:') === 0 )
            return 'extension';
        else if ( strpos($dir, 'siteaccess') !== false )
            return 'siteaccess';
        else if ( strpos($dir, 'extension') !== false )
            return 'extension';

        eZDebug::writeStrict( "Could not figgure out INI scope for \$identifier: '$identifier' with \$dir: '$dir', falling back to '$default'", __METHOD__ );
        return $default;
    }

    /*!
      Reads a variable from the ini file and puts it in the parameter \a $variable.
      \note \a $variable is not modified if the variable does not exist
    */
    function assign( $blockName, $varName, &$variable )
    {
        if ( isset( $this->BlockValues[$blockName][$varName] ) )
            $variable = $this->BlockValues[$blockName][$varName];
        else
            return false;
        return true;
    }

    /**
     * Reads a variable from the ini file. Returns false, if the variable was
     * not found.
     *
     * @since 5.0 takes injected settings into account
     * @param string $blockName
     * @param string $varName
     * @return mixed
     */
    function variable( $blockName, $varName )
    {
        if ( isset( $this->BlockValues[$blockName][$varName] ) )
        {
            $value = $this->BlockValues[$blockName][$varName];
        }

        if ( isset( self::$injectedSettings[$this->FileName][$blockName][$varName] ) )
        {
            $value = self::$injectedSettings[$this->FileName][$blockName][$varName];
        }

        if ( isset( $value ) && isset( self::$injectedMergeSettings[$this->FileName][$blockName][$varName] ) )
        {
            if ( !is_array( $value ) || !is_array( self::$injectedMergeSettings[$this->FileName][$blockName][$varName] ) )
            {
                throw new RuntimeException( "injected-merge-settings can only reference and contain array values" );
            }
            $value = array_merge( $value, self::$injectedMergeSettings[$this->FileName][$blockName][$varName] );
        }

        if ( isset( $value ) )
            return $value;

        if ( !isset( $this->BlockValues[$blockName] ) )
            eZDebug::writeError( "Undefined group: '$blockName' in " . $this->FileName, __METHOD__ );
        else
            eZDebug::writeError( "Undefined variable: '$varName' in group '$blockName' in " . $this->FileName, __METHOD__ );
        return false;
    }

    /**
     * Reads multiple variables from the ini file. Returns false, if the block
     * does not exist.
     *
     * @since 5.0 takes injected settings into account
     * @param string $blockName
     * @param string $varNames
     * @param array $signatures
     * @return false|array
     */
    function variableMulti( $blockName, $varNames, $signatures = array() )
    {
        $ret = array();

        if ( !isset( $this->BlockValues[$blockName] )
            && !isset( self::$injectedSettings[$this->FileName][$blockName] )
        )
        {
            eZDebug::writeError( "Undefined group: '$blockName' in " . $this->FileName, "eZINI" );
            return false;
        }
        foreach ( $varNames as $key => $varName )
        {
            $ret[$key] = null;

            if ( isset( $this->BlockValues[$blockName][$varName] ) )
            {
                $ret[$key] = $this->BlockValues[$blockName][$varName];
            }
            if ( isset( self::$injectedSettings[$this->FileName][$blockName][$varName] ) )
            {
                $ret[$key] = self::$injectedSettings[$this->FileName][$blockName][$varName];
            }
            if ( isset( $ret[$key] ) && isset( self::$injectedMergeSettings[$this->FileName][$blockName][$varName] ) )
            {
                if ( !is_array( $ret[$key] ) || !is_array( self::$injectedMergeSettings[$this->FileName][$blockName][$varName] ) )
                {
                    throw new RuntimeException( "injected-merge-settings can only reference and contain array values" );
                }
                // merged into the value found above, injected or from the files, as variable() does
                $ret[$key] = array_merge(
                    $ret[$key],
                    self::$injectedMergeSettings[$this->FileName][$blockName][$varName]
                );
            }

            if ( isset( $ret[$key] ) && isset( $signatures[$key] ) )
            {
                switch ( $signatures[$key] )
                {
                    case 'enabled':
                        $ret[$key] = $ret[$key] == 'enabled';
                        break;
                }
            }
        }

        return $ret;
    }

    /**
     * Checks if a variable is set.
     *
     * @since 5.0 also checks in the injected settings
     * @param string $blockName
     * @param string $varName
     * @return bool
     */
    function hasVariable( $blockName, $varName )
    {
        // 1. Check if the variable is set in either injected or regular settings.
        if (
            !isset( self::$injectedSettings[$this->FileName][$blockName][$varName] )
            && !isset( $this->BlockValues[$blockName][$varName] )
        )
        {
            return false;
        }

        // 2. Check if injected setting isn't strictly false (false being the default value when a variable doesn't exist).
        if (
            isset( self::$injectedSettings[$this->FileName][$blockName][$varName] )
            && self::$injectedSettings[$this->FileName][$blockName][$varName] === false
        )
        {
            return false;
        }

        return true;
    }

    /**
     * Checks if the group $blockName exists
     *
     * @since 5.0 also checks in the injected settings
     * @param string $blockName
     * @return boolean
     */
    function hasSection( $sectionName )
    {
        return ( isset( $this->BlockValues[$sectionName] )
            || isset( self::$injectedSettings[$this->FileName][$sectionName] ) );
    }

    /*!
      \return true if the variable \a $varName in group \a $blockName has been modified.
    */
    function isVariableModified( $blockName, $varName )
    {
        return ( isset( $this->ModifiedBlockValues[$blockName][$varName] ) and
                 $this->ModifiedBlockValues[$blockName][$varName] );
    }

    /**
     * Reads a variable from the ini file or injected settings.
     * The variable will be returned as an array. ; is used as delimiter.
     *
     * @param string $blockName
     * @param string $varName
     * @return array
     */
    function variableArray( $blockName, $varName )
    {
        $ret = $this->variable( $blockName, $varName );

        if ( is_array( $ret ) )
        {
            $arr = array();
            foreach ( $ret as $key => $retItem )
            {
                $arr[$key] = explode( ';', $retItem );
            }
            $ret = $arr;
        }
        else if ( $ret !== false )
        {
            $ret = trim( $ret ) === '' ? array() : explode( ';', $ret );
        }

        return $ret;
    }

    /**
     * Checks if the group $blockName exists
     *
     * @param string $blockName
     * @return boolean
     */
    function hasGroup( $blockName )
    {
        return $this->hasSection( $blockName );
    }

    /**
     * Fetches a variable group and returns it as an associative array.
     *
     * @since 5.0 takes injected settings into account
     * @since 5.0 does not return the array by reference anymore
     * @param string $blockName
     * @return array
     */
    function group( $blockName )
    {
        if ( !isset( $this->BlockValues[$blockName] ) && isset( self::$injectedSettings[$this->FileName][$blockName] ) )
        {
            // a group that only exists as injected settings
            return self::$injectedSettings[$this->FileName][$blockName];
        }
        if ( !isset( $this->BlockValues[$blockName] ) )
        {
            eZDebug::writeError( "Unknown group: '$blockName'", __METHOD__ );
            $ret = null;
            return $ret;
        }
        if ( isset( self::$injectedSettings[$this->FileName][$blockName] ) )
        {
            $ret = array_merge(
                $this->BlockValues[$blockName],
                self::$injectedSettings[$this->FileName][$blockName]
            );
        }
        else
        {
            $ret = $this->BlockValues[$blockName];
        }

        return $ret;
    }

    function isSettingReadOnly( $fileName = false, $blockName = false, $settingName = false )
    {
        if ( !$this->readOnlySettingsCheck() )
            return true;

        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'eZINISettings', 'ReadonlySettingList' ) )
            return true;

        $fileName = $fileName === false ? $ini->FileName : $fileName;
        $fileNameExploded = explode( '.', $fileName );
        $realFileName = $fileNameExploded[0] . '.' . $fileNameExploded[1];
        $blockName = $blockName === false ? '*' : $blockName;
        $settingName = $settingName === false ? '*' : $settingName;
        $currentSetting = $realFileName . '/' . $blockName . '/' . $settingName;

        $settingList = $ini->variable( 'eZINISettings', 'ReadonlySettingList' );
        $settingList[] = 'site.ini/eZINISettings/*';

        $result = !( in_array( $realFileName . '/*' , $settingList ) or
                     in_array( $realFileName . '/' . $blockName . '/*'  , $settingList ) or
                     in_array( $realFileName . '/' . $blockName . '/' . $settingName  , $settingList ) );

        return $result;
    }
    /*!
      Removes the group and all it's settings from the .ini file
    */
    function removeGroup( $blockName )
    {
        unset( $this->BlockValues[$blockName] );
        unset( $this->BlockValuesPlacement[$blockName] );
    }

    function removeSetting( $blockName, $settingName )
    {
        unset( $this->BlockValues[$blockName][$settingName] );
        unset( $this->BlockValuesPlacement[$blockName][$settingName] );
        if ( $this->BlockValues[$blockName] == null )
            $this->removeGroup( $blockName );
    }

    /**
     * Fetches all defined groups and returns them as an associative array
     *
     * @since 5.0 does not return the array by reference anymore
     * @since 5.0 takes injected settings into account
     * @return array
     */
    function groups()
    {
        if ( isset( self::$injectedSettings[$this->FileName] ) || isset( self::$injectedMergeSettings[$this->FileName] ) )
        {
            $result = $this->BlockValues;
            foreach ( $result as $blockName => $vars )
            {
                foreach ( $vars as $varName => $varValue )
                {
                    if ( isset( self::$injectedSettings[$this->FileName][$blockName][$varName] ) )
                    {
                        $result[$blockName][$varName] = self::$injectedSettings[$this->FileName][$blockName][$varName];
                    }
                    if ( isset( self::$injectedMergeSettings[$this->FileName][$blockName][$varName] ) )
                    {
                        if ( !is_array( $result[$blockName][$varName] ) || !is_array( self::$injectedMergeSettings[$this->FileName][$blockName][$varName] ) )
                        {
                            throw new RuntimeException( "injected-merge-settings can only reference and contain array values" );
                        }

                        $result[$blockName][$varName] = array_merge(
                            $varValue,
                            self::$injectedMergeSettings[$this->FileName][$blockName][$varName]
                        );
                    }
                }
            }
            foreach ( self::$injectedSettings[$this->FileName] as $blockName => $vars )
            {
                if ( !isset( $result[$blockName] ) )
                {
                    $result[$blockName] = $vars;
                }
            }
            return $result;
        }
        return $this->BlockValues;
    }

    /*!
     Fetches all defined placements for every setting and returns them as an associative array
    */
    function &groupPlacements()
    {
        if ( !$this->BlockValuesPlacement )
        {
            $this->loadPlacement();
        }
        return $this->BlockValuesPlacement;
    }

    /**
     * Gives you the location of a ini file based on it's path, format is same as used internally
     * for $identifer for override dirs-
     * Eg: default / ext-siteaccess:<ext> / siteaccess / extension:<ext> / override / injected
     *
     * @since 5.0 returns 'injected' for injected settings
     * @param string $path
     * @return string
     */
    function findSettingPlacement( $path )
    {
        if ( is_array( $path ) )
        {
            if( isset( $path[0] ) )
            {
                $path = $path[0];
            }
            else
            {
                return 'undefined';
            }
        }

        // changing $path so that it's relative the root eZ Publish (legacy)
        $path = str_replace( self::installationRoot(), "", $path );
        $exploded = explode( '/', $path );
        $directoryCount = count( $exploded );
        switch ( $directoryCount )
        {
            case 2:
                $placement = 'default';
            break;
            case 3:
                $placement = 'override';
            break;
            case 4:
            {
                if ( $exploded[0] === 'extension' )
                    $placement = 'extension:' . $exploded[1];
                else
                    $placement = 'siteaccess';
            }
            break;
            //### EXP-MULTI-SITE-OVERRIDE-SETTINGS ###
            case 5:
            {
                // ext-siteaccess-override
                // ext-siteaccess-override__group
                $placement = 'ext-siteaccess-'. $exploded[3] .':' . $exploded[1];
            }
            break;
            case 6:
            {
                $placement = 'ext-siteaccess:' . $exploded[1];
            }
            break;
            default:
                if ( $path === self::INJECTED_PATH )
                {
                    $placement = 'injected';
                }
                else
                {
                    $placement = 'undefined';
                }
            break;
        }
        return $placement;
    }

    function settingType( $settingValue )
    {
        if ( is_array( $settingValue ) )
            return 'array';

        if ( is_numeric( $settingValue ) )
            return 'numeric';

        if ( $settingValue == 'true' or $settingValue == 'false' )
        {
            return 'true/false';
        }
        if ( $settingValue == 'enabled' or $settingValue == 'disabled' )
        {
            return 'enable/disable';
        }

        return 'string';
    }

    /*!
     Sets all groups overwriting the current values
    */
    function setGroups( $groupArray )
    {
        $resultArray = array();
        // Check for readOnly
        foreach ( $groupArray as $blockName => $blockVariables )
        {
            foreach ( $blockVariables as $variableName => $variableValue )
            {
                if ( !$this->isSettingReadOnly( $this->FileName, $blockName, $variableName ) )
                    continue;
                $resultArray[$blockName][$variableName] = $variableValue;
            }
        }
        $this->BlockValues = $resultArray;
    }

    /*!
     Sets multiple variables from the array \a $variables.
     \param $variables Contains an associative array with groups as first key,
                       variable names as second key and variable values as values.
     \code
     $ini->setVariables( array( 'SiteSettings' => array( 'SiteName' => 'mysite',
                                                         'SiteURL'  => 'mysite.com' ) ) );
     \endcode
     \sa setVariable
    */
    function setVariables( $variables )
    {
        foreach ( $variables as $blockName => $blockVariables )
        {
            foreach ( $blockVariables as $variableName => $variableValue )
            {
                $this->setVariable( $blockName, $variableName, $variableValue );
            }
        }
    }

    /*!
     Sets an INI file variable.
     \code
     $ini->setVariable( 'SiteSettings', 'SiteName', 'mysite' );
     \endcode
     \sa setVariables
    */
    function setVariable( $blockName, $variableName, $variableValue )
    {
        if ( !$this->isSettingReadOnly( $this->filename(), $blockName, $variableName ) )
            return false;

        $this->BlockValues[$blockName][$variableName] = $variableValue;
        $this->ModifiedBlockValues[$blockName][$variableName] = true;
    }

    /**
     * Returns BlockValues, which is a nicely named Array
     *
     * @return array
     */
    function getNamedArray()
    {
        if ( isset( self::$injectedSettings[$this->FileName] ) )
        {
            return array_merge(
                $this->BlockValues,
                self::$injectedSettings[$this->FileName]
            );
        }
        return $this->BlockValues;
    }

    /**
     * Returns whether the mentioned ini file has been loaded.
     *
     * @param string $fileName
     * @param string $rootDir
     * @param null|bool $useLocalOverrides default system setting if null
     *
     * @return bool
     */
    static function isLoaded( $fileName = 'site.ini', $rootDir = 'settings', $useLocalOverrides = null )
    {
        return isset( self::$instances["$rootDir-$fileName-$useLocalOverrides"] );
    }

    /**
     * Returns a shared instance of the eZINI class pr $fileName, $rootDir and $useLocalOverrides
     * param combinations.
     * If $useLocalOverrides is set to true you will get a copy of the current overrides,
     * but changes to the override settings will not be global.
     * Direct access is for accessing the filename directly in the specified path. .append and .append.php is automaticly added to filename
     * note: Use create() if you need to get a unique copy which you can alter.
     *
     * @param string $fileName
     * @param string $rootDir
     * @param null|bool $useTextCodec Default system setting if null (instance not used if not null!)
     * @param null|bool $useCache Default system setting if null (instance not used if not null!)
     * @param null|bool $useLocalOverrides Default system setting if null
     * @param bool $directAccess Direct access to specific file instead of values from several (instance not used if true!)
     * @param bool $addArrayDefinition @deprecated since version 4.5, use "new eZINI()" (instance not used if true!)
     * @return eZINI
     */
    static function instance( $fileName = 'site.ini', $rootDir = 'settings', $useTextCodec = null, $useCache = null, $useLocalOverrides = null, $directAccess = false, $addArrayDefinition = false )
    {
        if ( self::$environmentSettings === null )
        {
            // #16915: EXP_INI__ environment variables override the settings files
            $fromEnvironment = self::environmentSettings();
            if ( $fromEnvironment )
            {
                self::$injectedSettings = array_replace_recursive( $fromEnvironment, self::$injectedSettings );
            }
        }
        // One file read directly ({ezini( ..., <file>, <path> )}, another siteaccess's site.ini.append.php): built from
        // that file alone, the same for every request of this generation, so a worker with a settings store keeps it
        // there too instead of reading the file again at every call (a page asked for the same files a dozen times).
        // Every caller gets a copy; the WorkerScope rules (generation, the file check of "checked") cover it as well.
        if ( $directAccess === true && $addArrayDefinition === false && $useTextCodec === null && $useCache === null
             && self::$sharedState !== null && self::$sharedStore !== null )
        {
            $state = 'direct|' . ( isset( self::$sharedStore->generation ) ? self::$sharedStore->generation : '' );
            $key = "$rootDir-$fileName-" . var_export( $useLocalOverrides, true );
            if ( isset( self::$sharedStore->ini[$state][$key] ) )
                return clone self::$sharedStore->ini[$state][$key];
            $instance = new eZINI( $fileName, $rootDir, $useTextCodec, $useCache, $useLocalOverrides, $directAccess, $addArrayDefinition );
            self::$sharedStore->ini[$state][$key] = clone $instance;
            return $instance;
        }
        if ( $addArrayDefinition !== false  || $directAccess !== false || $useTextCodec !== null || $useCache !== null )
        {
            // Could have trown strict error here but will cause issues if ini system has not been setup yet..
            return new eZINI( $fileName, $rootDir, $useTextCodec, $useCache, $useLocalOverrides, $directAccess, $addArrayDefinition );
        }

        $key = "$rootDir-$fileName-$useLocalOverrides";
        if ( !isset( self::$instances[$key] ) )
        {
            if ( isset( self::$building[$key] ) )
            {
                // Asked again for the file it is still building: eZDebug's first write of a log file asks site.ini for
                // the file permissions, and a text codec reading its settings can ask too. The shared instance does not
                // exist yet, so this call would build it again, and again (sites kept a patched copy of this file
                // for it). A copy of its own ends the cycle: not shared, without the text codec, and without the INI
                // cache, whose directory check asks for site.ini as well (eZDir::directoryPermission()).
                return new eZINI( $fileName, $rootDir, false, false, $useLocalOverrides );
            }
            self::$building[$key] = true;
            try
            {
                if ( self::$sharedState !== null )
                {
                    // the kernel service container's worker scope: the same file under the same override directories
                    // was built before (by this request or an earlier one of this worker)
                    $state = self::$sharedState;
                    if ( isset( self::$sharedStore->ini[$state][$key] ) )
                    {
                        self::$instances[$key] = clone self::$sharedStore->ini[$state][$key];
                        return self::$instances[$key];
                    }
                    $instance = new eZINI( $fileName, $rootDir, $useTextCodec, $useCache, $useLocalOverrides, $directAccess, $addArrayDefinition );
                    self::$instances[$key] = $instance;
                    // building it can have changed the override directories (override.ini prepends the extension
                    // siteaccesses): stored only when the store is still attached to the same state
                    if ( self::$sharedState === $state )
                        self::$sharedStore->ini[$state][$key] = clone $instance;
                    return $instance;
                }
                self::$instances[$key] = new eZINI( $fileName, $rootDir, $useTextCodec, $useCache, $useLocalOverrides, $directAccess, $addArrayDefinition );
            }
            finally
            {
                unset( self::$building[$key] );
            }
        }
        return self::$instances[$key];
    }

    /**
     * Attaches the worker-scoped store of the kernel service container for one state of the override directories.
     *
     * Called by expKernelServices only, right after it has set the global override directories to a recorded
     * state, and only when the INI cache does not check file times either (EZP_INI_FILEMTIME_CHECK false): a
     * stored instance is then exactly what loading the file again would give. The instances built so far stay;
     * those built from now on come from, and go into, $store->ini[$state].
     *
     * @since 6.0.15
     * @param object $store An object with a public array property "ini"
     * @param string $state
     */
    static function attachSharedStore( $store, $state )
    {
        if ( !is_object( $store ) || !is_string( $state ) || $state === '' )
        {
            self::detachSharedStore();
            return;
        }
        if ( !isset( $store->ini ) || !is_array( $store->ini ) )
            $store->ini = array();
        self::$sharedStore = $store;
        self::$sharedState = $state;
    }

    /**
     * Detaches the worker-scoped store: instance() builds from the files again, as without a container. The store
     * stays known, so that a save() or resetInstance() later in the request still empties it.
     *
     * @since 6.0.15
     */
    static function detachSharedStore()
    {
        self::$sharedState = null;
    }

    /**
     * Forgets the worker-scoped store altogether (expKernelServices::reset(), tests).
     *
     * @since 6.0.15
     */
    static function releaseSharedStore()
    {
        self::$sharedStore = null;
        self::$sharedState = null;
    }

    /**
     * The state the worker-scoped store is attached for, or null when none is attached.
     *
     * @since 6.0.15
     * @return string|null
     */
    static function sharedStoreState()
    {
        return self::$sharedState;
    }

    /**
     * Whether a settings file of an INI object kept in the worker-scoped store changed since that object was loaded
     * (expKernelServices, WorkerScope=checked): one of its files, or a file or directory its [Include ...] lines
     * depend on, is gone or has a modification time at or after the load.
     *
     * @since 6.0.15
     * @param object $store the store (an object with a public array property "ini")
     * @return bool
     */
    static function storedFilesChanged( $store )
    {
        if ( !is_object( $store ) || empty( $store->ini ) )
            return false;
        $times = array();
        foreach ( $store->ini as $instances )
        {
            foreach ( (array)$instances as $ini )
            {
                if ( !$ini instanceof eZINI )
                    continue;
                $loadedAt = (int)$ini->LoadedAt;
                foreach ( array_merge( (array)$ini->InputFiles, (array)$ini->IncludedFiles ) as $file )
                {
                    if ( !is_string( $file ) || $file === '' )
                        continue;
                    if ( !array_key_exists( $file, $times ) )
                    {
                        clearstatcache( true, $file );
                        $times[$file] = file_exists( $file ) ? filemtime( $file ) : false;
                    }
                    if ( $times[$file] === false || $times[$file] >= $loadedAt )
                        return true;
                }
            }
        }
        return false;
    }

    /**
     * Empties the worker-scoped store (every state) and detaches it: after a settings file was written or the INI
     * cache cleared, no stored instance may be handed out again.
     *
     * @since 6.0.15
     */
    static function flushSharedStore()
    {
        if ( self::$sharedStore !== null )
        {
            self::$sharedStore->ini = array();
            // what was worked out from the settings goes with them (expKernelServiceScope::memo())
            if ( isset( self::$sharedStore->memo ) )
                self::$sharedStore->memo = array();
        }
        self::detachSharedStore();
    }

    /*!
     Fetches the ini file \a $fileName and returns the INI object for it.
     \note This will not use the override system or read cache files, this is a direct fetch from one file.
    */
    static function fetchFromFile( $fileName, $useTextCodec = null )
    {
        return new eZINI( $fileName, false, $useTextCodec, false, false, true );
    }

    /**
     * Get ini file for a specific siteaccess (not incl extesnions or overrides)
     * use {@link eZSiteAccess::getIni()} instead if you want to have full ini env.
     *
     * @param string $siteAccess
     * @param string $iniFile
     * @return eZINI
     */
    static function getSiteAccessIni( $siteAccess, $iniFile )
    {
        $saPath = eZSiteAccess::findPathToSiteAccess( $siteAccess );
        $fileName = "$saPath/$iniFile";

        // A siteaccess file is read without the INI cache, so every request that asks for one parsed it again: the
        // multisite ezurl reads site.ini and content.ini of every siteaccess on the first link of a page (some 3 ms
        // on PHP-FPM). The parsed object is kept, in APCu when it is there (else for the process), and handed out
        // as a copy for as long as the files it was read from and the siteaccess directory are unchanged (a file
        // added there, an environment file for one, changes the directory's time).
        $key = 'eZINI:sa:' . md5( self::installationRoot() . '|' . $fileName . '|' . self::environment() . '|' . ( self::isTextCodecEnabled() ? 1 : 0 ) );
        $entry = isset( self::$siteAccessIniMemo[$key] ) ? self::$siteAccessIniMemo[$key] : null;
        if ( $entry === null && self::apcuUsable() )
        {
            $fetched = apcu_fetch( $key, $found );
            $entry = $found && is_array( $fetched ) ? $fetched : null;
        }
        if ( $entry !== null && self::siteAccessIniStamps( $entry['files'] ) === $entry['stamps'] )
        {
            self::$siteAccessIniMemo[$key] = $entry;
            $ini = unserialize( $entry['ini'], array( 'allowed_classes' => array( 'eZINI', 'eZTextCodec' ) ) );
            if ( $ini instanceof eZINI )
                return $ini;
        }

        $ini = self::fetchFromFile( $fileName );
        $files = $ini->LastParsedInputFiles;
        $files[] = dirname( self::installationRoot() . $fileName );
        $entry = array( 'files' => $files, 'stamps' => self::siteAccessIniStamps( $files ), 'ini' => serialize( $ini ) );
        self::$siteAccessIniMemo[$key] = $entry;
        if ( self::apcuUsable() )
            @apcu_store( $key, $entry, 3600 );
        return $ini;
    }

    /** @var array key => array( files, stamps, ini ): the siteaccess files getSiteAccessIni() read in this process */
    private static $siteAccessIniMemo = array();

    /**
     * Modification time, size and inode of each path (false for one that is not there).
     *
     * @param string[] $files
     * @return array
     */
    private static function siteAccessIniStamps( array $files )
    {
        $stamps = array();
        foreach ( $files as $file )
        {
            $stat = @stat( $file );
            $stamps[] = $stat === false ? false : $stat['mtime'] . ':' . $stat['size'] . ':' . $stat['ino'];
        }
        return $stamps;
    }

    /**
     * Whether APCu can keep values for this process (enabled, and for the command line apc.enable_cli).
     *
     * @return bool
     */
    private static function apcuUsable()
    {
        return function_exists( 'apcu_enabled' ) && apcu_enabled();
    }

    /*!
      \static
      Similar to instance() but will always create a new copy.
    */
    static function create( $fileName = 'site.ini', $rootDir = 'settings', $useTextCodec = null, $useCache = null, $useLocalOverrides = null )
    {
        $impl = new eZINI( $fileName, $rootDir, $useTextCodec, $useCache, $useLocalOverrides );
        return $impl;
    }

    /*!
       Sets ReadonlySettingsCheck variable.
    */
    function setReadOnlySettingsCheck( $readOnly = true )
    {
        $this->ReadOnlySettingsCheck = $readOnly;
    }

    /*!
       \return ReadonlySettingsCheck variable.
    */
    function readOnlySettingsCheck()
    {
        return $this->ReadOnlySettingsCheck;
    }

    /**
     * Resets a specific instance of eZINI.
     *
     * @deprecated since 4.5, use resetInstance() instead
     *
     * @param string $fileName
     * @param string $rootDir
     * @param null|bool $useLocalOverrides default system setting if null
     *
     * @see resetInstance()
     */
    static function resetGlobals( $fileName = 'site.ini', $rootDir = 'settings', $useLocalOverrides = null )
    {
        self::resetInstance( $fileName, $rootDir, $useLocalOverrides );
    }

    /**
     * Resets a specific instance of eZINI.
     *
     * @since 4.5
     *
     * @param string $fileName
     * @param string $rootDir
     * @param null|bool $useLocalOverrides default system setting if null
     */
    static function resetInstance( $fileName = 'site.ini', $rootDir = 'settings', $useLocalOverrides = null )
    {
        $key = "$rootDir-$fileName-$useLocalOverrides";
        unset( self::$instances[$key] );
        // the next instance() reads the file again, not a stored copy
        if ( self::$sharedStore !== null )
        {
            foreach ( array_keys( self::$sharedStore->ini ) as $state )
                unset( self::$sharedStore->ini[$state][$key] );
        }
    }

    /**
     * Reset all eZINI instances as well override dirs ( optional )
     *
     * @deprecated since 4.5, use resetAllInstances() instead
     *
     * @param bool $resetOverrideDirs Specify if you don't want to clear override dirs
     *
     * @see resetAllInstances()
     */
    static function resetAllGlobals( $resetGlobalOverrideDirs = true )
    {
        self::resetAllInstances( $resetGlobalOverrideDirs );
    }

    /**
     * Reset all eZINI instances as well override dirs ( optional )
     *
     * @since 4.5
     *
     * @param bool $resetOverrideDirs Specify if you don't want to clear override dirs
     */
    static function resetAllInstances( $resetGlobalOverrideDirs = true )
    {
        self::$instances = array();
        // every instance is built again from the files; the kernel service container attaches its store again
        // once the override directories are those of a recorded state
        self::detachSharedStore();

        if ( $resetGlobalOverrideDirs )
            self::resetGlobalOverrideDirs();
    }

    /**
     * Injects settings at runtime so that they override the content of local
     * .ini files and the corresponding overrides.
     *
     * @since 5.0
     * @param array $settings hash of settings organized under filename, block
     *        and variable, for instance:
     *        $settings['site.ini']['DatabaseSettings']['Server'] = '127.0.0.1';
     */
    static function injectSettings( array $settings )
    {
        // #16915: settings from the environment (EXP_INI__...) stay injected; the caller's settings win
        self::$injectedSettings = array_replace_recursive( self::environmentSettings(), $settings );
    }

    /**
     * Settings from environment variables, for containers and function platforms whose endpoints and secrets are
     * known only at deploy time (Redmine #16915). A variable
     *
     *   EXP_INI__<file without .ini>__<section>__<setting>=<value>
     *
     * sets that setting above every settings file, e.g. EXP_INI__site__DatabaseSettings__Server=db.example.com. A
     * value that starts with "[" or "{" is read as JSON (an array setting). The variables are read once per process.
     *
     * @param array|null $environment name => value; getenv() by default
     * @return array file => section => setting => value
     */
    static function environmentSettings( ?array $environment = null )
    {
        if ( $environment === null )
        {
            if ( self::$environmentSettings !== null )
            {
                return self::$environmentSettings;
            }
            $environment = getenv();
            if ( !is_array( $environment ) )
            {
                $environment = array();
            }
        }
        $settings = array();
        foreach ( $environment as $name => $value )
        {
            if ( strpos( $name, 'EXP_INI__' ) !== 0 )
            {
                continue;
            }
            $parts = explode( '__', substr( $name, 9 ) );
            if ( count( $parts ) !== 3 || in_array( '', $parts, true ) || !preg_match( '/^[A-Za-z0-9_.-]+$/', $parts[0] ) )
            {
                continue;
            }
            $value = (string)$value;
            if ( $value !== '' && ( $value[0] === '[' || $value[0] === '{' ) )
            {
                $decoded = json_decode( $value, true );
                if ( is_array( $decoded ) )
                {
                    $value = $decoded;
                }
            }
            $settings[$parts[0] . '.ini'][$parts[1]][$parts[2]] = $value;
        }
        if ( func_num_args() === 0 || $environment === null )
        {
            self::$environmentSettings = $settings;
        }
        return $settings;
    }

    /**
     * Injects merge settings at runtime.
     * Work like $injectedSettings, but will *merge* the values instead of overwriting them.
     *
     * @since 5.3
     * @param array $settings hash of settings organized under filename, block
     *        and variable, for instance:
     *        $settings['site.ini']['ActiveExtensions'] = 'myownextension';
     */
    static function injectMergeSettings( array $settings )
    {
        self::$injectedMergeSettings = $settings;
    }

    /// \privatesection
    /// The charset of the ini file
    public $Charset;

    /// Variable to store the textcodec.
    public $Codec;

    /// Variable to store the ini file values.
    public $BlockValues;

    /// Variable to store the setting placement (which file is the setting in).
    public $BlockValuesPlacement;

    /// Variable to store whether variables are modified or not
    public $ModifiedBlockValues;

    /// Stores the filename
    public $FileName;

    /// The root of all ini files
    public $RootDir;

    /// Whether to use the text codec when reading the ini file or not
    public $UseTextCodec;

    /// Stores the path and filename of the value cache file
    public $CacheFile;

    /// Stores the path and filename of the placement cache file
    public $PlacementCacheFile;

    /// true if cache should be used
    public $UseCache;

    /// true if the overrides should only be changed locally
    public $UseLocalOverrides;

    /// Contains the override dirs, if in local mode
    public $LocalOverrideDirArray;

    /// Contains global override dirs
    static protected $GlobalOverrideDirArray = null;

    /// If \c true then all file loads are done directly on the filename.
    public $DirectAccess;

    /// If \c true empty element will be created in the beginning of array if it is defined in this ini file.
    public $AddArrayDefinition;

    /// If \c true eZINI will check each setting (before saving) for correspondence of settings in site.ini[eZINISetting].ReadonlySettingList
    public $ReadOnlySettingsCheck = true;

    /// Parsed round-trip data keyed by normalized absolute file path.
    public $RoundTripData = array();

    /// Last set of parsed input files for non-placement parse.
    public $LastParsedInputFiles = array();

    /// Files and directories the [Include ...] lines of the last parse depend on (see includedFiles()).
    protected $IncludedFiles = array();

    /// The settings files the values were read from, by the last load (from the INI cache or parsed); see storedFilesChanged().
    public $InputFiles = array();

    /// When the values were last loaded (time()), 0 before; see storedFilesChanged().
    public $LoadedAt = 0;

    /// The keys of the shared instances instance() is building now (a call re-entered for one gets a copy of its own).
    private static $building = array();

    /// The chain of files whose [Include ...] lines are being read, real paths (recursion guard).
    protected $IncludeStack = array();

    /// How deep includes may nest.
    const INCLUDE_MAX_DEPTH = 16;

}

?>
