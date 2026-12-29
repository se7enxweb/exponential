<?php
/**
 * File containing the expVelocity class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/**
 * Drives the bundled application server as a service.
 *
 * The server is an ordinary PHP process that serves this installation from
 * persistent workers instead of one process per request. Running it means
 * assembling a long command line, backgrounding it so it survives the shell
 * that started it, and then knowing which processes belong to it when the
 * time comes to stop them. Getting any of that subtly wrong is easy, and the
 * failure modes are unpleasant: a pkill that takes the calling shell with it,
 * an orphaned pool still holding the port, a second server started because
 * the first was not noticed.
 *
 * So the knowledge lives here rather than in a shell history, and the command
 * line is built from settings rather than typed. Everything a caller needs is
 * a verb -- start, stop, graceful, restart, kill, status -- and the class
 * answers with a result array rather than printing, so a module view can use
 * it as readily as the console can.
 *
 * Settings come from velocity.ini, which ships with defaults and can be
 * overridden per installation in the usual way.
 *
 *   $velocity = new expVelocity();
 *   $result = $velocity->start();
 *   if ( !$result['ok'] ) echo $result['message'];
 *
 * @package kernel
 */
class expVelocity
{

    /**
     * Seconds to wait between polls when watching for a state change.
     */
    const POLL_INTERVAL = 0.25;

    /**
     * Globals this kernel needs kept between requests, whatever the site.
     *
     * Each is a registry filled by a file the kernel reaches with include_once,
     * which cannot be refilled once cleared because include_once will not run
     * that file again: clearing one leaves a worker unable to resolve a
     * datatype, a workflow event, a notification event or a payment gateway
     * for the rest of its life. The last one is the worker scope of the
     * kernel service container (expKernelServices), which is what makes a
     * worker build its settings once instead of on every request; without it
     * the container works as on PHP-FPM, one request long. They are facts about the kernel, not choices
     * of an installation, so they live here rather than in a file under /etc
     * or a setting someone has to remember. Settings and --keep-global append
     * to this list; [ApplicationSettings] KeepGlobalsDefaults=disabled drops it.
     */
    const DEFAULT_KEEP_GLOBALS = array(
        'eZDataTypes', 'eZDataTypeObjects', 'eZDataTypeAllowedTypes',
        'eZWorkflowTypes', 'eZWorkflowTypeObjects', 'eZWorkflowAllowedTypes',
        'eZNotificationEventTypes', 'eZNotificationEventTypeObjects', 'eZNotificationEventTypeAllowedTypes',
        'eZPaymentGateways',
        // The worker scope of the kernel service container (expKernelServiceScope::WORKER_GLOBAL): the settings
        // objects and worker-scoped services of each siteaccess, built once per worker. Holds nothing of a request.
        'expKernelServicesWorker',
    );

    /**
     * Paths served as files, rule for rule the "- [L]" rules of
     * .htaccess_root, for every engine: the pooled server
     * (Q.web.static.paths), frankenphp and php. The design and extension
     * assets, stored image aliases, generated public caches, icons, the
     * image files among the originals (SVG images are served from there;
     * other originals, such as protected uploads, stay behind the download
     * view), the preview images of imported packages, and the service worker
     * (index.js, the Exponential Service Workers Index, and sw.js, its old name). Nothing else is ever handed out as a file -- nothing else below
     * var/ (var/tmp, var/log, the caches, the SQLite database, the rest of the
     * package store), settings/*.ini, the kernel sources.
     *
     * Change it together with .htaccess_root and .htaccess_root_static, so
     * that both web servers hand out the same files.
     */
    const STATIC_PATHS = '^/(design/[^/]+/(stylesheets|images|javascript|fonts)/|share/icons/|extension/[^/]+/icons/[A-Za-z0-9_/-]+\.(svg|png|gif)$|extension/[^/]+/design/[^/]+/(stylesheets|flash|images|lib|javascripts?|fonts|vendor|media)/|var/([^/]+/)?storage/images(-versioned)?/|var/([^/]+/)?storage/pdf/[A-Za-z0-9][A-Za-z0-9._-]*\.pdf$|var/([^/]+/)?storage/original/image/.+\.(png|jpe?g|gif|webp|svg)$|var/([^/]+/)?cache/(texttoimage|public)/|packages/styles/.+/(stylesheets|images|javascript)/[^/]+/|packages/styles/.+/thumbnail/|var/storage/packages/.+\.(png|jpe?g|gif|webp)$|favicon\.ico$|design/standard/images/favicon\.ico$|robots\.txt$|(index|sw)\.js$|w3c/p3p\.xml$)';

    /**
     * STATIC_PATHS, and the generated public caches below site.ini [FileSettings] CacheVarDir when the caches of the
     * sites are kept in a tree of their own (var_cache/<site>/cache/public, as eZSys::cacheDirectory() puts them).
     * Every engine serves this list. A CacheVarDir that is an absolute path or holds anything but letters, digits,
     * '_', '-', '.' and '/' is not served.
     *
     * The list is written when the server starts, without a siteaccess: CacheVarDir is read from the global settings
     * and from the full settings of every siteaccess in [SiteAccessSettings] AvailableSiteAccessList
     * (as eZSiteAccess::getIni() reads them, without changing the state of the process: see cacheVarDirs()), so a
     * CacheVarDir set for some sites only is served too. A change of it takes a restart of the server, as every
     * setting it starts with.
     *
     * @return string
     */
    public static function staticPaths()
    {
        $cachePaths = array();
        foreach ( self::cacheVarDirs() as $cacheVarDir )
        {
            // As eZSys::cacheDirectory() writes it: "./var_cache/" is the directory var_cache
            $cacheVarDir = eZDir::path( array( trim( (string)$cacheVarDir ) ) );
            // Only a directory inside the installation is served, and one regular expression must never be able to
            // widen another: the name may hold letters, digits and _ - . / but no "..".
            if ( $cacheVarDir === '' || $cacheVarDir === 'var' || !preg_match( '#^[A-Za-z0-9_][A-Za-z0-9_./-]*$#', $cacheVarDir ) ||
                 strpos( $cacheVarDir, '..' ) !== false )
            {
                continue;
            }
            $cachePaths[$cacheVarDir] = str_replace( '.', '\\.', $cacheVarDir ) . '/([^/]+/)?cache/(texttoimage|public)/';
        }
        if ( !$cachePaths )
        {
            return self::STATIC_PATHS;
        }
        ksort( $cachePaths );
        return '^/(' . implode( '|', $cachePaths ) . '|' . substr( self::STATIC_PATHS, strlen( '^/(' ) );
    }

    /**
     * The cluster file handler that keeps the stored files and the public caches: file.ini [ClusteringSettings]
     * FileHandler, or with expDispatchClusterFileHandler its [DispatchClusteringSettings] StorageHandler (the public
     * caches stay with the storage side there, so they are on the DFS mount as before).
     *
     * @param eZINI $fileIni
     * @return string
     */
    public static function storageHandler( eZINI $fileIni )
    {
        $handler = trim( (string)$fileIni->variable( 'ClusteringSettings', 'FileHandler' ) );
        if ( $handler === 'expDispatchClusterFileHandler' )
        {
            $handler = $fileIni->hasVariable( 'DispatchClusteringSettings', 'StorageHandler' )
                ? trim( (string)$fileIni->variable( 'DispatchClusteringSettings', 'StorageHandler' ) )
                : 'eZFSFileHandler';
        }
        return $handler;
    }

    /**
     * Q.web.static.roots: directories laid out like the document root where a static path is looked for when the
     * document root does not have it (an engine from v0.0.4.65; older ones ignore the key).
     *
     * A cluster on eZDFSFileHandler keeps the public cache (packed scripts and stylesheets, text images) on the shared
     * mount, file.ini [eZDFSClusteringSettings] MountPointPath: what another node made is sent from there, as Apache
     * hands it to index_cluster.php. [ServerSettings] StaticRoots[] adds directories, each "dir" or "dir;regex"
     * (the regex limits it to the paths it matches).
     *
     * @return array
     */
    public function staticRoots()
    {
        $roots = array();
        $fileIni = eZINI::instance( 'file.ini' );
        if ( self::storageHandler( $fileIni ) === 'eZDFSFileHandler'
             && $fileIni->hasVariable( 'eZDFSClusteringSettings', 'MountPointPath' ) )
        {
            $mount = rtrim( trim( (string)$fileIni->variable( 'eZDFSClusteringSettings', 'MountPointPath' ) ), '/' );
            if ( $mount !== '' && is_dir( $mount ) )
                $roots[$mount] = array( 'dir' => $mount, 'match' => '^/var/([^/]+/)?cache/(texttoimage|public)/' );
        }
        foreach ( (array)$this->setting( 'ServerSettings', 'StaticRoots', array() ) as $entry )
        {
            $parts = explode( ';', trim( (string)$entry ), 2 );
            $dir = rtrim( trim( $parts[0] ), '/' );
            if ( $dir === '' || !eZDir::isAbsolutePath( $dir ) || !is_dir( $dir ) )
                continue;
            $roots[$dir] = array( 'dir' => $dir );
            if ( isset( $parts[1] ) && trim( $parts[1] ) !== '' && @preg_match( '#' . str_replace( '#', '\#', trim( $parts[1] ) ) . '#', '' ) !== false )
                $roots[$dir]['match'] = trim( $parts[1] );
        }
        return array_values( $roots );
    }

    /**
     * Every value of site.ini [FileSettings] CacheVarDir: the global one and that of each siteaccess.
     *
     * The settings of a siteaccess are read as eZSiteAccess::getIni() reads them -- the global extension and override
     * directories, the siteaccess's own, those its extensions keep for it, its ActiveAccessExtensions -- but on an
     * eZINI of its own that is never cached, on disk or in eZINI::instance(), and without eZSiteAccess::load(): no
     * extension is activated, $GLOBALS['eZCurrentAccess'] and the global INI instances are not touched, no INI or
     * extension cache file is written, and what eZExtension and ezpExtension remember about extensions is put back as
     * it was. The server starts with the same process state whatever its siteaccesses hold.
     *
     * Not cached, the settings are parsed: once for what every siteaccess shares, and again only for a siteaccess
     * with a settings file of its own that names CacheVarDir or ActiveAccessExtensions (any other file of its own
     * cannot change the value): of 17 siteaccesses of which one names ActiveAccessExtensions, only that one is parsed.
     *
     * @return string[]
     */
    protected static function cacheVarDirs()
    {
        $values = array();
        if ( !class_exists( 'eZINI' ) )
        {
            return $values;
        }
        $ini = eZINI::instance();
        if ( $ini->hasVariable( 'FileSettings', 'CacheVarDir' ) )
        {
            $values[] = (string)$ini->variable( 'FileSettings', 'CacheVarDir' );
        }
        if ( !class_exists( 'eZExtension' ) || !$ini->hasVariable( 'SiteAccessSettings', 'AvailableSiteAccessList' ) )
        {
            return array_unique( $values );
        }
        $remembered = self::staticProperties( array( 'eZExtension', 'ezpExtension' ) );
        try
        {
            // What every siteaccess shares: the extension and override directories of the global settings
            $shared = self::privateSiteIni( $ini->overrideDirs( false ) );
            $shared->findInputFiles( $sharedFiles, $iniFile );
            $shared->load();
            if ( $shared->hasVariable( 'FileSettings', 'CacheVarDir' ) )
            {
                $values[] = (string)$shared->variable( 'FileSettings', 'CacheVarDir' );
            }
            // Access extensions for every siteaccess place directories of their own for each: parse each one then
            $sharedAccessExtensions = (bool)self::extensionNames( $shared, 'ActiveAccessExtensions' );
            // The extensions that keep settings for a siteaccess, as eZExtension::activeExtensions( 'default' ) lists
            // them; asked here, without its cache file and the expiry and cluster handlers it starts
            $defaultExtensions = self::extensionNames( $ini, 'ActiveExtensions',
                isset( $GLOBALS['eZActiveExtensions'] ) ? (array)$GLOBALS['eZActiveExtensions'] : array() );

            foreach ( array_unique( (array)$ini->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' ) ) as $siteAccess )
            {
                if ( !is_string( $siteAccess ) || !preg_match( '/^[A-Za-z0-9_-]+$/', $siteAccess ) )
                {
                    continue;
                }
                try
                {
                    $siteINI = self::siteAccessIni( $siteAccess, $shared, $defaultExtensions );
                    if ( !$sharedAccessExtensions && !self::ownFilesName( $siteINI, $sharedFiles, array( 'CacheVarDir', 'ActiveAccessExtensions' ) ) )
                    {
                        // Nothing of its own names it: its value is the shared one
                        continue;
                    }
                    self::loadSiteAccessIni( $siteINI, $siteAccess );
                    if ( $siteINI->hasVariable( 'FileSettings', 'CacheVarDir' ) )
                    {
                        $values[] = (string)$siteINI->variable( 'FileSettings', 'CacheVarDir' );
                    }
                }
                catch ( Throwable $e )
                {
                    // A siteaccess whose settings cannot be read serves nothing extra
                }
            }
        }
        catch ( Throwable $e )
        {
            // Settings that cannot be read serve nothing extra
        }
        finally
        {
            self::restoreStaticProperties( $remembered );
        }
        return array_unique( $values );
    }

    /**
     * A site.ini nobody else holds, with the extension and override directories of $globalDirs, not read yet.
     *
     * useTextCodec false: the files are read as they are, without a codec of the process (CacheVarDir is ASCII);
     * useCache false: neither read nor written below var/cache/ini; useLocalOverrides true: directories of its own;
     * load false: read once the directories are placed.
     *
     * @param array $globalDirs eZINI::overrideDirs( false ) of the global site.ini
     * @return eZINI
     */
    protected static function privateSiteIni( array $globalDirs )
    {
        $dirs = eZINI::defaultOverrideDirs();
        foreach ( array( 'extension', 'override' ) as $scope )
        {
            if ( isset( $globalDirs[$scope] ) )
            {
                $dirs[$scope] = $globalDirs[$scope];
            }
        }
        $siteINI = new eZINI( 'site.ini', 'settings', false, false, true, false, false, false );
        $siteINI->setOverrideDirs( $dirs );
        return $siteINI;
    }

    /**
     * The site.ini of a siteaccess, on an eZINI nobody else holds and that is never cached, not read yet.
     *
     * The override directories are those eZSiteAccess::getIni() gives it before it reads the access extensions: the
     * extension and override directories of the global settings, the siteaccess's own directory and those its default
     * extensions keep for it (as eZExtension::prependExtensionSiteAccesses() places them). loadSiteAccessIni() reads
     * it.
     *
     * @param string $siteAccess
     * @param eZINI $shared from privateSiteIni()
     * @param string[] $defaultExtensions the default extensions, in their order
     * @return eZINI
     */
    protected static function siteAccessIni( $siteAccess, eZINI $shared, array $defaultExtensions )
    {
        $siteINI = self::privateSiteIni( $shared->overrideDirs( false ) );
        $siteINI->prependOverrideDir( "siteaccess/$siteAccess", false, 'siteaccess', 'siteaccess' );
        foreach ( $defaultExtensions as $extension )
        {
            eZExtension::prependSiteAccess( $extension, $siteAccess, $siteINI );
        }
        return $siteINI;
    }

    /**
     * Reads a siteAccessIni(), then places its ActiveAccessExtensions with the directories they keep for the
     * siteaccess and reads it again, as eZSiteAccess::load() does. Only directories are placed; no extension is
     * activated.
     *
     * @param eZINI $siteINI
     * @param string $siteAccess
     */
    protected static function loadSiteAccessIni( eZINI $siteINI, $siteAccess )
    {
        $siteINI->load();
        $placed = false;
        foreach ( self::extensionNames( $siteINI, 'ActiveAccessExtensions' ) as $extension )
        {
            $path = eZExtension::extensionPath( $extension, $siteINI );
            if ( $path === false )
            {
                continue;
            }
            $siteINI->prependOverrideDir( $path . '/settings', true, 'extension:' . $extension, 'sa-extension' );
            eZExtension::prependSiteAccess( $extension, $siteAccess, $siteINI );
            $placed = true;
        }
        if ( $placed )
        {
            $siteINI->load();
        }
    }

    /**
     * The extensions site.ini [ExtensionSettings] $variable of $siteINI names, and $more, by their names on disk and
     * in the order of their dependencies when ExtensionOrdering is enabled, as eZExtension::activeExtensions() lists
     * them.
     *
     * @param eZINI $siteINI
     * @param string $variable ActiveExtensions or ActiveAccessExtensions
     * @param string[] $more
     * @return string[]
     */
    protected static function extensionNames( eZINI $siteINI, $variable, array $more = array() )
    {
        $names = $siteINI->hasVariable( 'ExtensionSettings', $variable )
            ? (array)$siteINI->variable( 'ExtensionSettings', $variable ) : array();
        $names = array_filter( array_merge( $names, $more ), function ( $name ) { return is_string( $name ) && $name !== ''; } );
        $names = array_values( array_unique( array_map( array( 'eZExtension', 'extensionName' ), $names ) ) );
        if ( $names && $siteINI->hasVariable( 'ExtensionSettings', 'ExtensionOrdering' ) &&
             $siteINI->variable( 'ExtensionSettings', 'ExtensionOrdering' ) === 'enabled' )
        {
            $names = eZExtension::extensionOrdering( $names );
        }
        return $names;
    }

    /**
     * Whether a settings file of $siteINI that the shared settings do not read names one of $names.
     *
     * @param eZINI $siteINI
     * @param string[] $sharedFiles
     * @param string[] $names
     * @return bool
     */
    protected static function ownFilesName( eZINI $siteINI, array $sharedFiles, array $names )
    {
        $siteINI->findInputFiles( $files, $iniFile );
        foreach ( array_diff( (array)$files, $sharedFiles ) as $file )
        {
            $text = @file_get_contents( $file );
            if ( $text === false )
            {
                return true;
            }
            foreach ( $names as $name )
            {
                if ( strpos( $text, $name ) !== false )
                {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * The static properties of classes, by class and name, for restoreStaticProperties().
     *
     * @param string[] $classes
     * @return array
     */
    protected static function staticProperties( array $classes )
    {
        $state = array();
        foreach ( $classes as $class )
        {
            if ( !class_exists( $class ) )
            {
                continue;
            }
            $reflection = new ReflectionClass( $class );
            foreach ( $reflection->getProperties( ReflectionProperty::IS_STATIC ) as $property )
            {
                if ( $property->getDeclaringClass()->getName() !== $reflection->getName() )
                {
                    continue;
                }
                if ( PHP_VERSION_ID < 80100 )
                {
                    $property->setAccessible( true );
                }
                $state[$class][$property->getName()] = $property->getValue();
            }
        }
        return $state;
    }

    /**
     * Puts back static properties as staticProperties() found them.
     *
     * @param array $state
     */
    protected static function restoreStaticProperties( array $state )
    {
        foreach ( $state as $class => $properties )
        {
            foreach ( $properties as $name => $value )
            {
                $property = new ReflectionProperty( $class, $name );
                if ( PHP_VERSION_ID < 80100 )
                {
                    $property->setAccessible( true );
                }
                $property->setValue( null, $value );
            }
        }
    }

    /**
     * What is never served as a file even below a STATIC_PATHS directory:
     * scripts (their source would be sent) and dot paths (.htaccess, .git,
     * a package's .cache). Case-insensitive, for Caddy's RE2 and preg alike.
     */
    const NEVER_STATIC = '(?i)(\\.(php\\d?|phtml|phar)$|/\\.)';

    /**
     * The scripts a request may name, as .htaccess_root lets through:
     * index_rest.php has its own rule, everything else goes to index.php.
     * No other .php file runs because its path was asked for -- not a
     * library, an installer, a command-line tool or a package's settings.
     */
    /**
     * Where Composer installs the bundled engine: the package is
     * se7enxweb/exponential-velocity, formerly se7enxweb/qbix-webserver.
     */
    const ENGINE_PACKAGE_DIR = 'vendor/se7enxweb/exponential-velocity';
    const ENGINE_PACKAGE_DIR_OLD = 'vendor/se7enxweb/qbix-webserver';

    const ENTRY_SCRIPTS = array( '/index.php', '/index_rest.php', '/index_treemenu.php', '/index_image.php' );

    /**
     * URLs that go to a script other than index.php, in order: the REST API
     * and the admin tree menu, as .htaccess_root routes them; and the image
     * aliases made on demand (settings/image.ini [AliasSettings]): a storage
     * image the server found no file for, and content/image, go to
     * index_image.php, which the persistent worker runs without the page
     * kernel (expImageAliasServer::runEntryScript()). A storage image that
     * exists is a static file (STATIC_PATHS) and never reaches a script.
     */
    const FRONT_CONTROLLERS = array(
        '^/(api/|index_rest\\.php)' => 'index_rest.php',
        '^/([^/]+/)?content/treemenu' => 'index_treemenu.php',
        '^/var/([^/]+/)?storage/images(-versioned)?/' => 'index_image.php',
        '^/([^/]+/)?content/image/' => 'index_image.php',
    );

    /** @var array names added for this run, from --keep-global */
    protected $extraKeepGlobals = array();

    /** Used when the caller's PATH is empty, and searched after it for executables. */
    const DEFAULT_PATH = '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin';

    /**
     * @var eZINI
     */
    protected $ini;

    /**
     * @var string Absolute path to the installation root.
     */
    protected $rootDir;

    /**
     * @var string What the configuration tree said on the last start, for its message.
     */
    protected $layoutNote = '';

    /**
     * Make eZINI read an INI file as it is on disk now, if its cached copy is
     * older than any file it was built from.
     *
     * config.php sets EZP_INI_FILEMTIME_CHECK to false, so eZINI never looks
     * at the files again once a cached copy exists, and a cache clear does not
     * restart a running worker, whose instance keeps what it loaded. A change to
     * velocity.ini or its override, or one written by `exp:velocity config`,
     * could therefore go unapplied through any number of restarts while every
     * start reported success: StatTtl was added, the server restarted, and the
     * generated configuration never carried it.
     *
     * Each cached copy records the files it was parsed from and when; one that
     * any of them is newer than -- or that names a file now gone -- is
     * removed, and the process's instance is dropped so the next
     * eZINI::instance() parses the files again (and caches that). A copy that
     * is current costs a stat per source file. Only this controller calls it,
     * on the command line; web requests keep the cache as configured.
     *
     * @param string $iniName
     * @return int how many stale cached copies were removed
     */
    public static function refreshIni( $iniName = 'velocity.ini' )
    {
        $root = rtrim( eZSys::rootDir(), '/' );
        if ( $root === '' )
            $root = rtrim( getcwd(), '/' );
        $dir = isset( $GLOBALS['eZINI_CONFIG_CACHE_DIR'] ) ? $GLOBALS['eZINI_CONFIG_CACHE_DIR'] : $root . '/var/cache/ini/';
        $prefix = strtok( $iniName, '.' );
        // Read a cache file's $data without letting it touch anything else.
        $read = function ( $file )
        {
            $data = false;
            include $file;
            return $data;
        };
        $removed = 0;
        foreach ( glob( rtrim( $dir, '/' ) . '/' . $prefix . '-*.php' ) ?: array() as $cacheFile )
        {
            $data = $read( $cacheFile );
            $stale = !is_array( $data ) || empty( $data['files'] ) || empty( $data['created'] );
            if ( !$stale )
            {
                $created = strtotime( $data['created'] );
                // with the files and directories of [Include ...] lines (eZINI::includedFiles())
                $sources = array_merge( (array)$data['files'], isset( $data['includes'] ) ? (array)$data['includes'] : array() );
                foreach ( $sources as $source )
                {
                    $path = ( eZDir::isAbsolutePath( $source ) ) ? $source : $root . '/' . $source;
                    clearstatcache( true, $path );
                    $mtime = @filemtime( $path );
                    if ( $mtime === false || $mtime > $created )
                    {
                        $stale = true;
                        break;
                    }
                }
            }
            if ( $stale && @unlink( $cacheFile ) )
                ++$removed;
        }
        if ( $removed > 0 )
            eZINI::resetInstance( $iniName );
        return $removed;
    }

    public function __construct( $iniName = 'velocity.ini' )
    {
        self::refreshIni( $iniName );
        $this->ini = eZINI::instance( $iniName );
        $this->rootDir = rtrim( eZSys::rootDir(), '/' );
        if ( $this->rootDir === '' )
            $this->rootDir = rtrim( getcwd(), '/' );
    }

    // ── Engines ──────────────────────────────────────────────────────────

    /**
     * The launcher for the engine this installation is set to run.
     *
     * Velocity drives one of three servers: the bundled Qbix server (this
     * class, the default), FrankenPHP (expVelocityFrankenPHP) or PHP's own
     * built-in web server (expVelocityPHPServer), chosen with [ServerSettings]
     * Engine. All answer the same verbs, so a deploy script or a module view
     * does not need to know which one is in use.
     *
     * @param string $iniName
     * @param string|null $engine overrides [ServerSettings] Engine (--engine)
     * @return expVelocity
     * @throws InvalidArgumentException for an engine that does not exist
     */
    public static function create( $iniName = 'velocity.ini', $engine = null )
    {
        if ( $engine === null || trim( (string)$engine ) === '' )
        {
            self::refreshIni( $iniName );
            $ini = eZINI::instance( $iniName );
            $engine = $ini->hasVariable( 'ServerSettings', 'Engine' )
                    ? (string)$ini->variable( 'ServerSettings', 'Engine' ) : '';
        }
        $engine = strtolower( trim( (string)$engine ) );

        if ( $engine === '' || $engine === 'qbix' )
            return new expVelocity( $iniName );
        if ( $engine === 'frankenphp' )
            return new expVelocityFrankenPHP( $iniName );
        if ( $engine === 'php' )
            return new expVelocityPHPServer( $iniName );

        throw new InvalidArgumentException(
            "unknown engine '$engine' in [ServerSettings] Engine: use qbix, frankenphp or php" );
    }

    /**
     * Which server this launcher drives.
     *
     * @return string
     */
    public function engineName()
    {
        return 'qbix';
    }

    /**
     * The lowest PHP version each engine runs on. Exponential itself runs on PHP 7.4;
     * the Velocity engine (qbix) needs PHP 8.0, so Composer does not install it on 7.4.
     */
    const ENGINE_MINIMUM_PHP = array( 'qbix' => 80000 );

    /**
     * Why $engine cannot run on this PHP, or '' when it can.
     *
     * @param string $engine qbix, frankenphp or php
     * @param int|null $phpVersionId PHP_VERSION_ID when null
     * @return string
     */
    public static function phpRefusal( $engine, $phpVersionId = null )
    {
        $phpVersionId = $phpVersionId === null ? PHP_VERSION_ID : (int)$phpVersionId;
        $minimum = isset( self::ENGINE_MINIMUM_PHP[$engine] ) ? self::ENGINE_MINIMUM_PHP[$engine] : 0;
        if ( $phpVersionId >= $minimum )
            return '';
        $version = intdiv( $phpVersionId, 10000 ) . '.' . intdiv( $phpVersionId % 10000, 100 );
        return 'the Velocity engine (' . $engine . ') needs PHP ' . intdiv( $minimum, 10000 ) . '.' . intdiv( $minimum % 10000, 100 )
            . ' or later, this is PHP ' . $version . '. Exponential is usable without support on PHP ' . $version
            . ' with Apache or nginx and PHP-FPM, or with the php engine (exp:velocity start --engine=php). Supported: PHP 8.0 to 8.6.';
    }

    /**
     * Whether this engine has a feature the verbs depend on: 'layout' (the
     * /etc/vc configuration tree) and 'ssl' (the engine's certificate
     * commands). The Qbix server has every one.
     *
     * @param string $feature
     * @return bool
     */
    public function supports( $feature )
    {
        return true;
    }

    /**
     * Put the engine's binary in place. The Qbix server is a Composer
     * package, so it arrives with the installation and there is nothing to do.
     *
     * @param array $options unused here
     * @return array result
     */
    public function install( array $options = array() )
    {
        return $this->result( true, 'the qbix engine ships with the installation '
            . '(' . self::ENGINE_PACKAGE_DIR . '); nothing to install' );
    }

    /**
     * Every engine Velocity knows, in the order `--all` takes them.
     *
     * @return array
     */
    public static function engines()
    {
        return array( 'php', 'frankenphp', 'qbix' );
    }

    /**
     * The engine start, stop and status use without --engine: [ServerSettings]
     * Engine. Shipped as php, because the built-in server needs nothing an
     * installation might lack; an installation sets frankenphp for production.
     *
     * @param string $iniName
     * @return string
     */
    public static function defaultEngine( $iniName = 'velocity.ini' )
    {
        self::refreshIni( $iniName );
        $ini = eZINI::instance( $iniName );
        $engine = $ini->hasVariable( 'ServerSettings', 'Engine' )
                ? strtolower( trim( (string)$ini->variable( 'ServerSettings', 'Engine' ) ) ) : '';
        return in_array( $engine, self::engines(), true ) ? $engine : 'qbix';
    }

    /**
     * What this engine is for: recommended (every stage), production or
     * development. Not
     * the same as being the default -- which one that is, is a setting.
     *
     * @return string
     */
    public function role()
    {
        // Velocity's own server: for every stage, development to production,
        // and the fastest of the engines (measured in perf.md).
        return 'recommended';
    }

    /**
     * Whether this is the engine start and stop use without --engine.
     *
     * @return bool
     */
    public function isDefault()
    {
        return self::defaultEngine() === $this->engineName();
    }

    /**
     * The views the server answers itself, for Setup > System information:
     * path, what it is, and who may open it. For the Qbix server the rules
     * are its own (Q_WebServer::adminAllowed(), v0.0.4.27): its admin views
     * answer this machine only, or everyone with the dashboard token once one
     * is set, or everyone when Remote is enabled; phpinfo, which shows the
     * process environment, never opens remotely without a token.
     *
     * The running server's own configuration, when the caller has it, wins
     * over velocity.ini: a Qbix server started some other way than by
     * exp:velocity has its own token and remote setting, and a panel
     * password only the server knows about (APP_DIR/local/panel.json).
     *
     * @param bool|null $token whether a dashboard token is set; null = velocity.ini
     * @param bool|null $remote whether Remote is enabled; null = velocity.ini
     * @param bool $panelPassword whether the server's control panel has a password
     * @return array of array( path, type, access, description )
     */
    public function views( $token = null, $remote = null, $panelPassword = false )
    {
        if ( $token === null )
            $token = trim( (string)$this->setting( 'DashboardSettings', 'Token', '' ) ) !== '';
        if ( $remote === null )
            $remote = in_array( strtolower( trim( (string)$this->setting( 'DashboardSettings', 'Remote', 'disabled' ) ) ),
                                array( 'enabled', 'true', '1', 'yes' ), true );

        // Q_WebServer::adminAllowed(): this machine may always open an admin
        // view, except a secret one once a token or panel password exists;
        // elsewhere needs that credential, or Remote without one, and never a
        // secret. The dashboard also sends to the panel login when there is a
        // panel password.
        $configured = $token || $panelPassword;
        $credential = $token && $panelPassword ? 'the token or the panel login'
                    : ( $token ? 'the token (?token=, Authorization: Bearer)' : 'the panel login' );
        $elsewhere = $configured ? 'from elsewhere with ' . $credential
                   : ( $remote ? 'from elsewhere too ([DashboardSettings] Remote=enabled, no token)'
                               : 'not from elsewhere (set [DashboardSettings] Token to allow that)' );
        $admin = 'this machine; ' . $elsewhere;
        // With a panel password the dashboard takes only a panel login (its
        // session token), not [DashboardSettings] Token -- Dashboard::handle(),
        // unlike the other admin views.
        $dashboard = $panelPassword ? 'the panel login, from this machine too ([DashboardSettings] Token does not open it)'
                   : $admin;
        $secret = $configured ? $credential . ' required, from this machine too'
                              : 'this machine only, never from elsewhere without a token';
        $panel = 'this machine only, then '
               . ( $panelPassword ? 'the panel password' : 'a panel password the first visit sets' );

        return array(
            array( '/Q/dashboard', 'HTML', $dashboard, 'live dashboard: requests, workers, cache' ),
            array( '/Q/stats', 'JSON', $admin, 'the dashboard\'s figures (HTTP/1.1)' ),
            array( '/Q/metrics', 'Prometheus', $admin, 'metrics for a monitoring system' ),
            array( '/Q/health', 'JSON', 'public: status only; the full report ' . $admin, 'health check' ),
            array( '/Q/phpinfo', 'HTML', $secret, 'phpinfo() of the server process, including its environment' ),
            array( '/Q/panel', 'HTML', $panel, 'control panel' ),
            array( '/Q/docs', 'HTML', 'public', 'the server\'s documentation' ),
            array( '/Q/cluster/status', 'JSON', 'public', 'cluster state' ),
        );
    }

    /**
     * The HTTP port this engine is configured for.
     *
     * @return int
     */
    public function httpPort()
    {
        return (int)$this->setting( 'ServerSettings', 'Port', 8088 );
    }

    /**
     * The HTTPS port, when TLS is configured.
     *
     * @return int|null
     */
    public function httpsPort()
    {
        return $this->httpsEnabled() ? (int)$this->setting( 'ServerSettings', 'HTTPSPort', 8080 ) : null;
    }

    /**
     * The addresses this server answers itself, as [label, url]: the site,
     * and for the Qbix server its dashboard. The application's own pages are
     * the same on every engine; adminPaths() has those.
     *
     * A server bound to every address or to the loopback is shown as
     * localhost, the name a browser on this machine reaches it by.
     *
     * @return array
     */
    public function urls()
    {
        $host = $this->bindHost();
        if ( in_array( $host, array( '', '0.0.0.0', '127.0.0.1', '::', '[::]', '::1', '[::1]' ), true ) )
            $host = 'localhost';
        elseif ( strpos( $host, ':' ) !== false && $host[0] !== '[' )
            $host = '[' . $host . ']';
        $base = 'http://' . $host . ( $this->httpPort() === 80 ? '' : ':' . $this->httpPort() );
        $urls = array( array( 'Site', $base . '/' ) );
        // Beside plain HTTP, not instead of it: both listen.
        $https = $this->httpsPort();
        if ( $https )
            $urls[] = array( 'HTTPS', 'https://' . $host . ( $https === 443 ? '' : ':' . $https ) . '/' );
        if ( $this->engineName() === 'qbix' )
            $urls[] = array( 'Dashboard', $base . '/Q/dashboard' );
        return $urls;
    }

    /**
     * The application's backend pages, as [label, path], whichever engine
     * serves them: the admin login, Setup > System information (which says
     * which engine answered) and Setup > Caches. Empty when no admin
     * siteaccess is reached by a path prefix.
     *
     * @return array
     */
    public function adminPaths()
    {
        $admin = $this->adminSiteAccess();
        if ( $admin === null )
            return array();
        return array(
            array( 'Admin', '/' . $admin ),
            array( 'Info', '/' . $admin . '/setup/info' ),
            array( 'Caches', '/' . $admin . '/setup/cache' ),
        );
    }

    /**
     * The application's sites reachable by a path prefix, as [path, note]:
     * the default siteaccess at /, then every other one of
     * AvailableSiteAccessList that is not an admin siteaccess. Empty when
     * siteaccesses are matched by host only, where a path leads nowhere.
     *
     * @return array
     */
    public function sitePaths()
    {
        if ( !class_exists( 'eZINI' ) )
            return array();
        $site = eZINI::instance( 'site.ini' );
        if ( strpos( strtolower( (string)$site->variable( 'SiteAccessSettings', 'MatchOrder' ) ), 'uri' ) === false )
            return array();
        $default = trim( (string)$site->variable( 'SiteSettings', 'DefaultAccess' ) );
        $admin = $this->adminSiteAccess();
        $paths = array( array( '/', $default !== '' ? 'default (' . $default . ')' : 'default' ) );
        foreach ( (array)$site->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' ) as $access )
            if ( $access !== $default && $access !== $admin && stripos( $access, 'admin' ) === false )
                $paths[] = array( '/' . $access, '' );
        return $paths;
    }

    /**
     * The admin siteaccess, when one is reached by a path prefix: the one
     * named admin, else the first whose name says so. Null when siteaccesses
     * are matched by host only, where a path would lead nowhere.
     *
     * @return string|null
     */
    protected function adminSiteAccess()
    {
        if ( !class_exists( 'eZINI' ) )
            return null;
        $site = eZINI::instance( 'site.ini' );
        $order = strtolower( (string)$site->variable( 'SiteAccessSettings', 'MatchOrder' ) );
        if ( strpos( $order, 'uri' ) === false )
            return null;
        $list = (array)$site->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' );
        if ( in_array( 'admin', $list, true ) )
            return 'admin';
        foreach ( $list as $access )
            if ( stripos( $access, 'admin' ) !== false )
                return $access;
        return null;
    }

    /**
     * A path inside the installation, relative to it; any other as it is.
     *
     * @param string $path
     * @return string
     */
    public function relativePath( $path )
    {
        $root = rtrim( $this->rootDir, '/' ) . '/';
        return strpos( (string)$path, $root ) === 0 ? substr( $path, strlen( $root ) ) : (string)$path;
    }

    /**
     * The HTTPS port this engine is set up for, whether or not TLS is
     * switched on -- for saying where it would listen.
     *
     * @return int
     */
    public function configuredHttpsPort()
    {
        return (int)$this->setting( 'ServerSettings', 'HTTPSPort', 8080 );
    }

    /**
     * The Qbix server's access and error log file names: [LogSettings]
     * AccessName and ErrorName, else named after the default siteaccess so
     * installations sharing a log directory stay apart.
     *
     * @return array access, error
     */
    protected function requestLogNames()
    {
        $site = $this->defaultSiteAccess();
        $names = array();
        foreach ( array( 'AccessName' => 'access', 'ErrorName' => 'error' ) as $variable => $kind )
        {
            $name = trim( (string)$this->setting( 'LogSettings', $variable, '' ) );
            $names[$kind] = $name !== '' ? $name : ( $site !== '' ? $site . '-' : '' ) . $kind . '.log';
        }
        return $names;
    }

    /**
     * The request logs a person reads, apart from the console output in
     * logFile(): the access and error log, null when the engine keeps none.
     *
     * @return array access, error
     */
    public function requestLogs()
    {
        if ( $this->setting( 'LogSettings', 'Enabled', 'enabled' ) !== 'enabled' )
            return array( 'access' => null, 'error' => null );
        $dir = $this->absolute( $this->setting( 'LogSettings', 'Dir', 'var/vc/qbix/log' ) );
        $names = $this->requestLogNames();
        return array( 'access' => $dir . '/' . $names['access'], 'error' => $dir . '/' . $names['error'] );
    }

    /**
     * The address this engine binds to.
     *
     * @return string
     */
    public function bindHost()
    {
        return trim( (string)$this->setting( 'ServerSettings', 'Host', '127.0.0.1' ) );
    }

    /**
     * A ServerSettings value an engine may set for itself in its own block, so
     * that engines can run side by side: the own block wins when it names a
     * value, [ServerSettings] is the fallback. Used by the engines that have
     * a block of their own; the Qbix server reads [ServerSettings] directly.
     *
     * @param string $ownBlock
     * @param string $block
     * @param string $variable
     * @param mixed $default
     * @return mixed
     */
    protected function engineSetting( $ownBlock, $block, $variable, $default )
    {
        if ( $block === 'ServerSettings' && in_array( $variable, self::ENGINE_SERVER_SETTINGS, true )
             && $this->ini->hasVariable( $ownBlock, $variable ) )
        {
            $own = $this->ini->variable( $ownBlock, $variable );
            if ( !is_array( $own ) && trim( (string)$own ) !== '' )
                return $own;
        }
        return self::setting( $block, $variable, $default );
    }

    /**
     * The [ServerSettings] keys an engine's own block can override.
     */
    const ENGINE_SERVER_SETTINGS = array( 'Port', 'HTTPSPort', 'Host', 'Workers', 'SpareWorkers', 'DocumentRoot' );

    // ── Settings ─────────────────────────────────────────────────────────

    /**
     * A setting, with a fallback when the block or variable is absent.
     *
     * eZINI throws when asked for something that is not there, and a control
     * script that dies because an optional setting was never written is not
     * much use.
     *
     * @param string $block
     * @param string $variable
     * @param mixed $default
     * @return mixed
     */
    protected function setting( $block, $variable, $default = null )
    {
        if ( !$this->ini->hasVariable( $block, $variable ) )
            return $default;

        return $this->ini->variable( $block, $variable );
    }

    /**
     * Whether a switch setting says on (enabled, true, 1, yes).
     *
     * @param mixed $value
     * @return bool
     */
    protected function isEnabled( $value )
    {
        return !is_array( $value )
            && in_array( strtolower( trim( (string)$value ) ), array( 'enabled', 'true', '1', 'yes' ), true );
    }

    /**
     * [ServerSettings] ResponseHeaders[] as name => value.
     *
     * Each entry is "Name: value". One without a colon, with an empty name or
     * value, or with a name that is not an HTTP token is left out, as is a
     * later repeat of a name already given.
     *
     * @return array
     */
    public function responseHeaders()
    {
        $list = $this->setting( 'ServerSettings', 'ResponseHeaders', array() );
        $headers = array();
        $seen = array();
        foreach ( is_array( $list ) ? $list : array() as $entry )
        {
            $colon = strpos( (string)$entry, ':' );
            if ( $colon === false )
                continue;
            $name = trim( substr( $entry, 0, $colon ) );
            $value = trim( substr( $entry, $colon + 1 ) );
            if ( $value === '' || !preg_match( '/^[!#$%&\'*+.^_`|~0-9A-Za-z-]+$/D', $name )
                 || preg_match( '/[\r\n\0]/', $value ) || isset( $seen[strtolower( $name )] ) )
                continue;
            $seen[strtolower( $name )] = true;
            $headers[$name] = $value;
        }
        return $headers;
    }

    /**
     * [HTTPSSettings] HSTSMaxAge, HSTSIncludeSubDomains and HSTSPreload as the
     * server's Q.webserver.hsts object, or null when HSTSMaxAge is 0 or unset.
     *
     * @return array|null
     */
    public function hstsSetting()
    {
        $maxAge = (int)$this->setting( 'HTTPSSettings', 'HSTSMaxAge', 0 );
        if ( $maxAge <= 0 )
            return null;
        $hsts = array( 'maxAge' => $maxAge );
        if ( $this->isEnabled( $this->setting( 'HTTPSSettings', 'HSTSIncludeSubDomains', 'disabled' ) ) )
            $hsts['includeSubDomains'] = true;
        if ( $this->isEnabled( $this->setting( 'HTTPSSettings', 'HSTSPreload', 'disabled' ) ) )
            $hsts['preload'] = true;
        return $hsts;
    }

    /**
     * Absolute path, resolving a relative setting against the root.
     *
     * @param string $path
     * @return string
     */
    protected function absolute( $path )
    {
        $path = (string)$path;
        if ( $path === '' )
            return $this->rootDir;

        return eZDir::isAbsolutePath( $path ) ? $path : $this->rootDir . '/' . $path;
    }

    /**
     * Where the pid file lives.
     *
     * @return string
     */
    public function pidFile( $instance = 0 )
    {
        return self::instancePath( $this->absolute( $this->setting( 'ServerSettings', 'PidFile', 'var/vc/qbix/run/server.pid' ) ), $instance );
    }

    /**
     * How many servers to run on the same port: [ServerSettings] Instances.
     *
     * The server answers cached pages in its own process, about 0.3 ms of CPU
     * a page, so one server is bounded by one core (~3,500 cached pages a
     * second measured). With more than one, every instance listens on the
     * same ports with SO_REUSEPORT (Q.webserver.reusePort) and the kernel
     * spreads connections across them: two measured 6,600-6,900, four
     * 12,200-13,100. Each instance has its own worker pool, so Workers and
     * SpareWorkers are per instance.
     *
     * @return int 1 to 64
     */
    public function instances()
    {
        $n = (int)$this->setting( 'ServerSettings', 'Instances', 1 );
        return max( 1, min( 64, $n ) );
    }

    /**
     * Whether the instances share one opcode cache and one APCu: [ServerSettings]
     * SharedInstances (enabled unless set to disabled), with more than one
     * instance and an engine that forks them (Exponential Velocity 0.0.4.56,
     * Q.webserver.instances).
     *
     * Started one by one, every instance set PHP up on its own, so each had a
     * cache of compiled scripts and an APCu segment of its own: a script was
     * compiled once per instance, and a query result the kernel keeps in APCu
     * (ezdbQueryCache) was missed and paid for once per instance -- the
     * administration dashboard, whose queries take about two seconds, took
     * two seconds on each of the four instances after every change it
     * depends on. The engine now starts the first instance and forks the
     * others from it before any of them binds a port, so all of them share
     * what PHP set up. Each still writes its own pid file (server.pid,
     * server.1.pid ...); the output of all of them goes to the first one's
     * log.
     *
     * @return bool
     */
    public function sharedInstances()
    {
        if ( $this->instances() < 2 )
            return false;
        if ( strtolower( trim( (string)$this->setting( 'ServerSettings', 'SharedInstances', 'enabled' ) ) ) === 'disabled' )
            return false;
        return is_file( $this->engineDir() . '/src/Q/WebServer/Instances.php' );
    }

    /**
     * An instance's own file beside the first one's: server.pid, server.1.pid,
     * server.2.pid ... (instance 0 keeps the configured name, so a single
     * server is unchanged).
     *
     * @param string $path
     * @param int $instance
     * @return string
     */
    public static function instancePath( $path, $instance )
    {
        $instance = (int)$instance;
        if ( $instance <= 0 )
            return $path;
        $dot = strrpos( basename( $path ), '.' );
        if ( $dot === false || $dot === 0 )
            return $path . '.' . $instance;
        $dir = dirname( $path );
        $base = basename( $path );
        return ( $dir === '.' ? '' : $dir . '/' ) . substr( $base, 0, $dot ) . '.' . $instance . substr( $base, $dot );
    }

    /**
     * Where the server's own output goes.
     *
     * @return string
     */
    public function logFile( $instance = 0 )
    {
        // shared instances are forked from the first one and write to its output
        if ( $instance > 0 && $this->sharedInstances() )
            $instance = 0;
        return self::instancePath( $this->absolute( $this->setting( 'ServerSettings', 'LogFile', 'var/vc/qbix/run/console.log' ) ), $instance );
    }

    /**
     * The server script this installation drives.
     *
     * [ServerSettings] ScriptPath, by default the engine's qbixserver.php.
     * From Exponential Velocity 0.0.4.41 the engine keeps its server in
     * sbin/qbixserver.php and the file at the former path is a forwarder that
     * runs it in the same process, so the default works with the engine
     * before and after that release, and so does a ScriptPath naming either
     * file: the one named is used when it is there, the other one when not.
     *
     * @return string
     */
    public function scriptPath()
    {
        $path = $this->absolute( $this->setting( 'ServerSettings', 'ScriptPath',
            self::ENGINE_PACKAGE_DIR . '/qbixserver.php' ) );
        if ( is_file( $path ) )
            return $path;
        // The engine's package was renamed from se7enxweb/qbix-webserver to
        // se7enxweb/exponential-velocity, and Composer installs a package
        // under its name: whichever of the two directories is there is used.
        // In each, the server's script at either of its two paths.
        foreach ( array( self::ENGINE_PACKAGE_DIR, self::ENGINE_PACKAGE_DIR_OLD ) as $dir )
        {
            $other = str_replace( array( self::ENGINE_PACKAGE_DIR_OLD, self::ENGINE_PACKAGE_DIR ), $dir, $path );
            foreach ( array( $other, self::otherServerScript( $other ) ) as $candidate )
            {
                if ( $candidate !== null && $candidate !== $path && is_file( $candidate ) )
                    return $candidate;
            }
        }
        return $path;
    }

    /**
     * The server script's other path in the engine's tree: sbin/qbixserver.php
     * for qbixserver.php and the other way round; null for any other file.
     *
     * @param string $path
     * @return string|null
     */
    protected static function otherServerScript( $path )
    {
        if ( basename( $path ) !== 'qbixserver.php' )
            return null;
        $dir = dirname( $path );
        if ( basename( $dir ) === 'sbin' )
            return dirname( $dir ) . '/qbixserver.php';
        return $dir . '/sbin/qbixserver.php';
    }

    /**
     * The engine's directory: the one its server script is in, or the one
     * above it when that is the engine's sbin/ (Exponential Velocity 0.0.4.41
     * and later; docs/layout.md "Programs" in the engine).
     *
     * @return string
     */
    public function engineDir()
    {
        $dir = dirname( $this->scriptPath() );
        if ( basename( $dir ) === 'sbin' && is_file( dirname( $dir ) . '/src/Q.php' ) )
            return dirname( $dir );
        return $dir;
    }

    /**
     * One of the engine's programs: where this layout has it, else where the
     * engine had it before (e.g. sbin/qbixctl.php, else qbixctl.php). Decided
     * by which file is there, so an installation still on an engine from
     * before sbin/ and bin/ keeps working unchanged.
     *
     * @param string $file its path in the engine's tree now
     * @param string $former its path before
     * @return string
     */
    public function engineFile( $file, $former )
    {
        $dir = $this->engineDir();
        return is_file( $dir . '/' . $file ) ? $dir . '/' . $file : $dir . '/' . $former;
    }

    /**
     * Every script a server of this engine can be running from: the one
     * ScriptPath names, and the server's other path in the engine's tree
     * (sbin/qbixserver.php, or the forwarder at the former qbixserver.php).
     * A server started by the engine's own qbixctl runs sbin/qbixserver.php;
     * one started here runs ScriptPath. Both are this installation's.
     *
     * @return array
     */
    public function scriptPaths()
    {
        $script = $this->scriptPath();
        $paths = array( $script );
        $dir = $this->engineDir();
        foreach ( array( $dir . '/qbixserver.php', $dir . '/sbin/qbixserver.php' ) as $candidate )
        {
            if ( $candidate !== $script && is_file( $candidate ) )
                $paths[] = $candidate;
        }
        return $paths;
    }

    /**
     * Whether a process's command line runs one of the given scripts.
     *
     * @param string $args
     * @param array $scripts scriptPaths()
     * @return bool
     */
    protected static function runsServerScript( $args, array $scripts )
    {
        foreach ( $scripts as $script )
        {
            if ( strpos( $args, $script ) !== false )
                return true;
        }
        return false;
    }

    /**
     * A [CacheSettings] value, falling back to its older [ServerSettings] name.
     *
     * The cache settings started out in [ServerSettings] as CacheSkipCookies,
     * CacheStaleWhileRevalidate and so on, and an installation may still set
     * them there. The new block wins when it names a value.
     *
     * @param string $variable name in [CacheSettings]
     * @param string|null $legacy name in [ServerSettings], null when there is none
     * @param mixed $default
     * @return mixed
     */
    protected function cacheSetting( $variable, $legacy, $default )
    {
        $value = $this->setting( 'CacheSettings', $variable, null );
        if ( $value !== null && $value !== '' )
            return $value;
        if ( $legacy !== null )
        {
            $old = $this->setting( 'ServerSettings', $legacy, null );
            if ( $old !== null && $old !== '' )
                return $old;
        }
        return $value !== null ? $value : $default;
    }

    /**
     * Whether any cache the server runs wants APCu: the response cache
     * (CacheSettings Enabled and APCu), the HTTP cache (httpcache.ini Enabled
     * and APCu) or the SQL query cache (querycache.ini Mode=shared).
     *
     * @return bool
     */
    public function apcuWanted()
    {
        return count( $this->apcuReasons() ) > 0;
    }

    /**
     * The caches that want APCu, by name: 'response cache', 'HTTP cache',
     * 'query cache'. Empty when none does.
     *
     * @return array
     */
    public function apcuReasons()
    {
        $reasons = array();
        if ( $this->isEnabled( $this->cacheSetting( 'Enabled', null, 'enabled' ) )
             && $this->isEnabled( $this->cacheSetting( 'APCu', null, 'enabled' ) ) )
            $reasons[] = 'response cache';
        // Exactly "enabled", as the HTTP cache itself reads these.
        $http = eZINI::instance( 'httpcache.ini' );
        if ( $http->variable( 'HttpCacheSettings', 'Enabled' ) === 'enabled'
             && $http->variable( 'HttpCacheSettings', 'APCu' ) === 'enabled' )
            $reasons[] = 'HTTP cache';
        if ( strtolower( (string)eZINI::instance( 'querycache.ini' )->variable( 'QueryCacheSettings', 'Mode' ) ) === 'shared' )
            $reasons[] = 'query cache';
        return $reasons;
    }

    /**
     * What the server process gets for APCu, in words, for the status output:
     * set by [PHPSettings] IniOptions, switched on for the caches that want
     * it, or off because none does.
     *
     * @return string
     */
    public function apcuSummary()
    {
        $own = preg_grep( '/^\s*apc\.enable_cli\s*=/', (array)$this->setting( 'PHPSettings', 'IniOptions', array() ) );
        if ( $own )
            return 'as [PHPSettings] IniOptions sets it (' . trim( (string)reset( $own ) ) . ')';
        $reasons = $this->apcuReasons();
        return $reasons ? 'on, for the ' . implode( ', ', $reasons ) : 'off, no cache uses it';
    }

    /**
     * The cookies that mean a visitor is signed in, as site.ini names them.
     *
     * @return array
     */
    public function sessionCookies()
    {
        $siteIni = eZINI::instance( 'site.ini' );
        $handler = $siteIni->hasVariable( 'Session', 'SessionNameHandler' )
                 ? (string)$siteIni->variable( 'Session', 'SessionNameHandler' ) : 'default';

        if ( $handler === 'custom' )
        {
            $name = $siteIni->hasVariable( 'Session', 'SessionNamePrefix' )
                  ? (string)$siteIni->variable( 'Session', 'SessionNamePrefix' ) : 'eZSESSID';
        }
        else
        {
            // What PHP will call it. The server process reads the same php.ini
            // as this one, and the kernel does not rename it with this handler.
            $name = (string)ini_get( 'session.name' );
            if ( $name === '' )
                $name = 'PHPSESSID';
        }

        $cookies = array();
        if ( $name !== '' )
            $cookies[] = $name;
        $cookies[] = 'is_logged_in';
        return $cookies;
    }

    /**
     * The skip cookies of $skip that only say a session exists, not a sign-in (Q.web.cache.skip.sessionCookies):
     * the session cookie (sessionCookies() without is_logged_in), when it is on the skip list. [CacheSettings]
     * SessionCookiesServed=disabled gives none, so the session cookie bypasses the cache as before.
     *
     * @param array $skip the skip cookies
     * @return array
     */
    public function cacheSessionCookies( array $skip )
    {
        $served = $this->setting( 'CacheSettings', 'SessionCookiesServed', 'enabled' );
        if ( $served === 'disabled' || $served === 'false' )
            return array();
        $names = array();
        foreach ( $this->sessionCookies() as $name )
        {
            if ( $name !== 'is_logged_in' && in_array( $name, $skip, true ) )
                $names[] = $name;
        }
        return $names;
    }

    /**
     * The path parts on which a request with only the session cookie still bypasses the cache
     * (Q.web.cache.skip.sessionPaths): [CacheSettings] SessionPaths[], else the views that show a visitor's own
     * session (the basket, the sign-in and the user's pages, content editing, notifications).
     *
     * @return array
     */
    public function cacheSessionPaths()
    {
        $paths = $this->setting( 'CacheSettings', 'SessionPaths', null );
        if ( !is_array( $paths ) )
            $paths = ( $paths === null || $paths === '' ) ? array() : array( $paths );
        $paths = array_values( array_filter( array_map( 'trim', $paths ), 'strlen' ) );
        if ( $paths )
            return $paths;
        return array( '/user/', '/shop/', '/basket', '/content/edit', '/content/action', '/content/collectedinfo',
                      '/notification/', '/collaboration/', '/layout/set', '/ezjscore/', '/xmlexport' );
    }

    /**
     * The default siteaccess, reduced to what is safe in a file name.
     *
     * @return string empty when there is none
     */
    protected function defaultSiteAccess()
    {
        $siteIni = eZINI::instance( 'site.ini' );
        $name = $siteIni->hasVariable( 'SiteSettings', 'DefaultAccess' )
              ? (string)$siteIni->variable( 'SiteSettings', 'DefaultAccess' ) : '';
        return preg_replace( '/[^A-Za-z0-9_-]+/', '', $name );
    }

    /**
     * Whether TLS is configured and the certificate actually exists.
     *
     * Reporting TLS as enabled when the files are missing produces a server
     * that starts and then serves plain HTTP on the port a browser will
     * address as https, which is a confusing way to spend an afternoon.
     *
     * @return bool
     */
    public function httpsEnabled()
    {
        $enabled = $this->setting( 'HTTPSSettings', 'Enabled', 'false' );
        if ( $enabled !== 'true' && $enabled !== 'enabled' && $enabled !== true )
            return false;

        $cert = $this->absolute( $this->setting( 'HTTPSSettings', 'Certificate', '' ) );
        $key  = $this->absolute( $this->setting( 'HTTPSSettings', 'Key', '' ) );

        return $cert !== $this->rootDir && $key !== $this->rootDir
            && is_file( $cert ) && is_file( $key );
    }

    // ── Command line ─────────────────────────────────────────────────────

    /**
     * The command line the server is started with.
     *
     * Built rather than typed, so the parts that must not be forgotten --
     * an explicit worker count, the globals the application keeps -- cannot
     * be left off by accident.
     *
     * @return array
     */
    /**
     * The engine archive the server should run from, or '' for the files on disk.
     *
     * The bootstrap only loads the engine out of an archive when the
     * EXP_ENGINE_PHAR environment variable names one that exists. Nothing set
     * it, so the archive could be built and inspected but never actually run,
     * and the Setup > System information page could only ever report
     * "Individual files on disk". Testing the archive meant exporting the
     * variable by hand into whatever started the server.
     *
     * [ServerSettings]EnginePhar takes:
     *
     *   disabled   run from the files on disk. The default.
     *   enabled    run from dist/engine.phar, wherever expPhar puts it.
     *   <path>     run from that archive, relative to the installation root
     *              or absolute.
     *
     * A path that does not exist is refused rather than ignored: starting from
     * the files on disk after being asked for an archive looks identical to
     * success, and the difference only shows up much later.
     *
     * @return string absolute path, or ''
     */
    public function enginePhar()
    {
        $setting = trim( (string)$this->setting( 'ServerSettings', 'EnginePhar', 'disabled' ) );

        if ( $setting === '' || $setting === 'disabled' || $setting === 'false' )
            return '';

        if ( $setting === 'enabled' || $setting === 'true' )
        {
            if ( !class_exists( 'expPhar' ) )
                @include_once( $this->absolute( 'kernel/classes/expphar.php' ) );
            return class_exists( 'expPhar' ) ? expPhar::enginePath() : '';
        }

        return $this->absolute( $setting );
    }

    /** How many run copies of the engine archive are kept (engineRunArchive()): the current start and a few before. */
    const ENGINE_RUN_COPIES = 4;

    /**
     * The archive a starting server runs from: a hard link (a copy where links are not possible) of $archive under
     * its own name, ".<name>-run-<time>-<pid>.phar" beside it, which no build ever writes.
     *
     * A server started on dist/engine.phar itself read its classes from that path for its whole life. A deploy builds
     * the new archive and renames it over that path before it restarts the server, so for the seconds in between
     * (and for any worker of the old server that lived on after the restart) a worker that loaded a class it had not
     * loaded yet read it out of the new archive, while everything loaded before came from the old one. On
     * 2026-10-29 that mix left the content class attributes of :8080 without their datatypes for two and a half
     * minutes ("Could not get instance of datatype: ezstring") and /site answered 500. With its own name, a server
     * keeps the archive it started with until it stops, and only a new server sees a new build.
     *
     * The oldest run copies beyond ENGINE_RUN_COPIES are removed (a server still running from one keeps reading it:
     * an open file stays readable after its name is gone). When neither a link nor a copy can be made, $archive is
     * returned and the server runs from it as before.
     *
     * @param string $archive absolute path of the built archive
     * @return string absolute path the server is started on
     */
    public function engineRunArchive( $archive )
    {
        $dir = dirname( $archive );
        $base = basename( $archive, '.phar' );
        $run = $dir . '/.' . $base . '-run-' . date( 'YmdHis' ) . '-' . getmypid() . '.phar';
        clearstatcache( true, $archive );
        // The instances of one start share the copy (same second, same process): a copy is never written over
        if ( !is_file( $run ) && !@link( $archive, $run ) )
        {
            $tmp = $run . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
            if ( !@copy( $archive, $tmp ) || !@rename( $tmp, $run ) )
            {
                @unlink( $tmp );
                return $archive;
            }
        }
        $copies = glob( $dir . '/.' . $base . '-run-*.phar' ) ?: array();
        sort( $copies );
        foreach ( array_slice( $copies, 0, max( 0, count( $copies ) - self::ENGINE_RUN_COPIES ) ) as $old )
        {
            if ( $old !== $run )
                @unlink( $old );
        }
        return $run;
    }

    public function command( $instance = 0 )
    {
        $documentRoot = $this->absolute( $this->setting( 'ServerSettings', 'DocumentRoot', '' ) );
        $host    = $this->setting( 'ServerSettings', 'Host', '127.0.0.1' );
        $port    = (int)$this->setting( 'ServerSettings', 'Port', 8088 );
        $workers = (int)$this->setting( 'ServerSettings', 'Workers', 4 );

        $arguments = array( PHP_BINARY );

        // Interpreter settings, applied to this process only.
        //
        // The opcode cache is the single largest win available to this
        // installation: measured on a content page, four workers, requests
        // round-robined between servers so drift hits them equally, it is
        // about 26% off the time to render. Nothing else came close -- an
        // engine archive was within noise, and tracing JIT was *slower* than
        // the plain cache.
        //
        // It has to be asked for here because /etc/php.d/99-no-opcache-cli.ini
        // turns it off for every command-line PHP on this machine. That is a
        // system-wide decision affecting every site on the box, so it is left
        // alone and the setting is made per process instead.
        foreach ( (array)$this->setting( 'PHPSettings', 'IniOptions', array() ) as $iniOption )
        {
            $iniOption = trim( (string)$iniOption );
            if ( $iniOption !== '' )
            {
                $arguments[] = '-d';
                $arguments[] = self::iniArgument( $iniOption );
            }
        }

        // APCu, when a cache is to use it.
        //
        // The extension is off for command-line PHP unless apc.enable_cli
        // says otherwise, and the server is command-line PHP. Without this
        // CacheSettings/APCu=enabled did nothing: every entry went to disk,
        // however small. Asked for per process, like the opcode cache above,
        // and only when IniOptions does not already decide it.
        //
        // Three caches use it, and each is reason enough on its own: the
        // server's response cache, the HTTP cache the server asks before a
        // worker (httpcache.ini APCu=enabled), and the SQL query cache in the
        // workers (querycache.ini Mode=shared). Asked for the response cache
        // alone, switching that off took APCu from the other two without a
        // word: the HTTP cache read every page from its files and Mode=shared
        // quietly worked as Mode=request.
        if ( $this->apcuWanted()
             && !preg_grep( '/^\s*apc\.enable_cli\s*=/',
                            (array)$this->setting( 'PHPSettings', 'IniOptions', array() ) ) )
        {
            $arguments[] = '-d';
            $arguments[] = 'apc.enable_cli=1';
        }

        $arguments[] = $this->scriptPath();
        $arguments = array_merge( $arguments, array(
            '--root=' . $documentRoot,
            '--host=' . $host,
            '--port=' . $port,
            '--workers=' . ( $workers > 0 ? $workers : 4 ),
            '--pid=' . $this->pidFile( $instance ),
        ) );

        if ( $this->httpsEnabled() )
            $arguments[] = '--https-port=' . (int)$this->setting( 'ServerSettings', 'HTTPSPort', 8080 );

        // Who the workers run as, when the server is started as root: the
        // server keeps root for the ports and the certificate, the workers
        // drop to this user and group before running the application. Empty
        // leaves it to the server: VC_RUN_USER/VC_RUN_GROUP, else the owner
        // and group of the document root.
        foreach ( array( 'User' => '--user=', 'Group' => '--group=' ) as $variable => $option )
        {
            $value = trim( (string)$this->setting( 'ServerSettings', $variable, '' ) );
            if ( $value !== '' )
                $arguments[] = $option . $value;
        }
        if ( $this->setting( 'ServerSettings', 'AllowRootWorkers', 'disabled' ) === 'enabled' )
            $arguments[] = '--allow-root-workers';
        // [ServerSettings] DropMaster: root only for the start. The server binds its ports and reads the
        // certificate as root, then becomes User/Group for good before the warm-up and the workers (an
        // engine from v0.0.4.65; a start that cannot drop stops with an error, it never goes on as root).
        if ( $this->isEnabled( $this->setting( 'ServerSettings', 'DropMaster', 'disabled' ) )
             && trim( (string)$this->setting( 'ServerSettings', 'User', '' ) ) !== '' )
            $arguments[] = '--drop-master';

        $keepGlobals = $this->keepGlobals();
        if ( $keepGlobals )
            $arguments[] = '--keep-globals=' . implode( ',', $keepGlobals );

        $extra = $this->setting( 'ControlSettings', 'ExtraOptions', array() );
        if ( is_array( $extra ) )
            foreach ( $extra as $option )
                if ( trim( (string)$option ) !== '' )
                    $arguments[] = (string)$option;

        return $arguments;
    }

    /**
     * A JSON config file for the server, written from velocity.ini.
     *
     * The server takes its TLS paths through a config file rather than the
     * command line, so one is generated instead of being maintained by hand
     * in two places.
     *
     * @return string|false path, or false when nothing needs configuring
     */
    protected function writeServerConfig()
    {
        $web = array();

        if ( $this->httpsEnabled() )
        {
            $web['https'] = array(
                'mode' => 'manual',
                'cert' => $this->absolute( $this->setting( 'HTTPSSettings', 'Certificate', '' ) ),
                'key'  => $this->absolute( $this->setting( 'HTTPSSettings', 'Key', '' ) ),
            );
        }

        // How long a browser may keep a stylesheet, script or image without
        // asking again.
        //
        // The server's own default permits caching and then requires the
        // client to revalidate anyway, so a page carrying dozens of assets
        // costs dozens of conditional requests on every view. Measured here:
        // 41 assets on the front page, every one revalidated every time, while
        // the same site behind the other web server fetched none of them
        // again.
        //
        // Zero leaves the server's default alone. The trade is staleness: a
        // file replaced in place is not noticed until the lifetime expires,
        // which costs nothing for an asset whose URL changes with its content
        // and is why this is a setting rather than an assumption.
        $staticMaxAge = (int)$this->setting( 'ServerSettings', 'StaticMaxAge', 0 );
        if ( $staticMaxAge > 0 )
            $web['static'] = array( 'maxAge' => $staticMaxAge );

        // HTTP/2, which the server negotiates during the TLS handshake.
        //
        // A page here references 41 assets, and over HTTP/1.1 a browser
        // fetches them about six at a time in waves; over HTTP/2 they share
        // one connection. Measured on this installation, asset delivery was
        // 393-418ms against 85-104ms through a front end that spoke it.
        //
        // Off unless asked for, in the server and here both. The protocol is
        // agreed during the handshake and a client does not fall back
        // afterwards, so a fault is a page that never arrives rather than one
        // that arrives slowly -- which is also why the server now answers any
        // stream still open with a page rather than silence.
        if ( $this->setting( 'ServerSettings', 'HTTP2', 'disabled' ) === 'enabled' )
        {
            $web['http2'] = array( 'enabled' => true );

            $errorImage = (string)$this->setting( 'ServerSettings', 'HTTP2ErrorImage', '' );
            if ( $errorImage !== '' )
                $web['http2']['errorPage'] = array( 'image' => $this->absolute( $errorImage ) );
        }

        // Keep a compressed copy of each static file, instead of building one
        // per request.
        //
        // Every asset was read and gzipped again on every request. The packed
        // bundles this installation serves cost, measured with gzencode at the
        // level the server uses:
        //
        //     641 kB of JavaScript    25.1 ms
        //     389 kB of CSS            9.9 ms
        //     229 kB of JavaScript     9.1 ms
        //
        // That is 44ms of compression on one cold page load, spent producing
        // bytes identical to the last time, in the single event loop every
        // other connection is waiting on.
        //
        // The server has had the cache all along, defaulting to off, and
        // nothing here switched it on.
        $webserver = array();
        $precompress = $this->setting( 'ServerSettings', 'PrecompressStatic', 'enabled' );
        if ( $precompress !== 'disabled' && $precompress !== 'false' )
        {
            $web2 = array( 'enabled' => true );

            $maxFiles = (int)$this->setting( 'ServerSettings', 'PrecompressMaxFiles', 0 );
            if ( $maxFiles > 0 )
                $web2['maxFiles'] = $maxFiles;

            $minSize = (int)$this->setting( 'ServerSettings', 'PrecompressMinSize', 0 );
            if ( $minSize > 0 )
                $web2['minSize'] = $minSize;

            // Under var/, so it is cleared with everything else and is not in
            // a shared temporary directory another site could read.
            $web2['dir'] = $this->absolute( 'var/tmp/precompress' );

            $webserver['precompress'] = $web2;
        }

        // Which cookies mean "this response is personal, do not cache it".
        //
        // The server's own default is PHPSESSID and Q_sid, which are PHP's and
        // Qbix's names and are not what signs anybody in here. The effect was
        // that anyone carrying a stale cookie of either name -- a browser that
        // had ever touched a Qbix application on this host, for instance --
        // bypassed the response cache on every request, while a real signed-in
        // session sailed straight through it.
        //
        // Both halves of that were wrong, and the first was expensive: the same
        // front page is 74ms served from cache and about 1300ms rendered,
        // because the session path runs 529 queries instead of 122. The pages
        // were byte for byte identical apart from two packed asset filenames.
        //
        // Left empty, the list is the session cookie plus is_logged_in.
        //
        // Which name the session cookie has depends on SessionNameHandler.
        // With "custom" it is SessionNamePrefix, followed by md5 of the
        // siteaccess name where SessionNamePerSiteAccess is enabled -- the
        // server matches a skip cookie as a prefix, so the bare prefix covers
        // every siteaccess. With "default", the site.ini default, PHP names it
        // and SessionNamePrefix is not used at all: the cookie is PHPSESSID.
        // Reading only the prefix got that case wrong -- on an installation
        // with the default handler the skip list said eZSESSID, the session
        // cookie was PHPSESSID, and a signed-in request was answered from the
        // cache, or stored in it for everybody else.
        //
        // is_logged_in is the cookie the kernel sets for exactly this purpose
        // (ezpKernelWeb, "for use by http cache solutions"), so it is on the
        // list whichever handler is in use.
        $skip = $this->cacheSetting( 'SkipCookies', 'CacheSkipCookies', '' );
        if ( !is_array( $skip ) )
            $skip = $skip === '' ? array() : array( $skip );
        $skip = array_values( array_filter( array_map( 'trim', $skip ), 'strlen' ) );
        if ( !$skip )
            $skip = $this->sessionCookies();
        $cache = array();
        if ( $skip )
        {
            $cache['skip'] = array( 'cookies' => array_values( $skip ) );
            // A session cookie alone does not mean a sign-in: a browser keeps the anonymous one after a sign-out, or
            // after a look at the sign-in form, and every page it asked for was rendered (3 to 10 s on se7enx.com,
            // against 0.09 s from the cache). is_logged_in, which the kernel sets for a signed-in visitor, still
            // bypasses the cache; a request with the session cookie alone is served from it, except on the session's
            // own paths (SessionPaths), and nothing rendered for it is stored. A server that does not know
            // sessionCookies ignores it and keeps skipping the session cookie.
            $session = $this->cacheSessionCookies( $skip );
            if ( $session )
            {
                $cache['skip']['sessionCookies'] = $session;
                $cache['skip']['sessionPaths'] = $this->cacheSessionPaths();
            }
        }

        // How long an expired page may still be served while one request
        // renders the replacement.
        //
        // An entry expires at a moment, so every request in flight for that
        // page misses at once, and before this each of them rendered it. The
        // same front page is 0.6ms from cache and 1382ms rendered, so with a
        // five minute lifetime the page stopped for one and a half seconds
        // every five minutes -- for everyone who happened to be there, all of
        // them doing identical work to produce identical bytes. In the load
        // test it read as p99 111ms at eight concurrent and 182ms at sixteen:
        // a tail that grows with the number of people present, which is a
        // stampede and not load.
        //
        // With this set, one request renders and everyone else is handed the
        // copy that already exists. The trade is that a visitor may see a page
        // up to this many seconds past its lifetime, which for a five minute
        // lifetime is a page at most six minutes old instead of five.
        $grace = $this->cacheSetting( 'StaleWhileRevalidate', 'CacheStaleWhileRevalidate', '60' );
        if ( $grace !== '' && (int)$grace > 0 )
            $cache['staleWhileRevalidate'] = (int)$grace;

        // How long a 404 is remembered.
        //
        // A not-found runs the whole routing and rendering path before
        // concluding there is nothing there. Measured across 278 public URLs
        // on this installation, they cost 220-340ms each and none were cached,
        // so anything walking a list of dead links -- a crawler, an old
        // sitemap, a page of stale links -- paid full price on every request
        // and so did the server, with nothing bounding it.
        //
        // Short, because the cost of being wrong is a page that exists
        // appearing not to. A minute blunts a crawl without visibly delaying
        // a publish.
        $negative = $this->cacheSetting( 'NotFoundSeconds', 'CacheNotFoundSeconds', '0' );
        if ( $negative !== '' && (int)$negative > 0 )
            $cache['negativeTtl'] = (int)$negative;

        // A request that says Cache-Control: no-cache (or Pragma: no-cache)
        // reaches PHP, as it does under Apache, and its answer is stored again.
        // Without it a repeated identical request -- a probe sent five times --
        // was answered by the server's cache from the second time on and never
        // reached the request classifier or security.log. A browser's ordinary
        // reload (max-age=0) is still answered from the cache.
        $noCache = $this->cacheSetting( 'HonorRequestNoCache', null, 'enabled' );
        if ( $noCache === 'enabled' || $noCache === 'true' )
            $cache['honorRequestNoCache'] = true;

        // Collapse the indentation eZ's templates ship with.
        //
        // The front page is 94,090 bytes of which 28,934 are whitespace, and
        // collapsing the runs leaves 68,842 -- 27% smaller before compression.
        // gzip already handles repeated whitespace, so the wire saving is
        // small; the decompressed document is the point, because that is what
        // the browser parses and what the navigation cache in the browser
        // stores.
        $minify = $this->cacheSetting( 'MinifyHtml', 'MinifyCachedHtml', 'enabled' );
        if ( $minify !== 'disabled' && $minify !== 'false' )
            $cache['minifyHtml'] = true;

        // Compress stored entries against a shared dictionary.
        //
        // Every page here carries the same head, navigation, footer and asset
        // URLs, and gzip cannot see any of it: its window is 32KB and starts
        // empty for each document, so the hundredth page pays full price for a
        // header the ninety-nine before it also contained. A dictionary is a
        // block of bytes the compressor may reference before it has seen them.
        //
        // Measured on this installation's own 273 cached pages: 1,626,195
        // bytes as plain gzip against 1,290,140 with the dictionary, 20.7%
        // smaller, every one round-tripping exactly.
        //
        // Build the dictionary from a warm cache before switching this on
        // (the engine's middle-out tooling). Without one,
        // entries are simply stored the ordinary way; nothing breaks.
        //
        // MEASURED HERE AND LEFT OFF. Switched on against this cache, 271 of
        // 272 entries were stored uncompressed anyway, because the cache holds
        // bodies in wire form -- already gzipped, so a hit needs no compression
        // work -- and a dictionary cannot shrink gzip output. The 20.7% above
        // is what it saves on the *plain* HTML, and capturing it would mean
        // re-compressing on every hit: 20% of cache memory bought with CPU on
        // every request, on a machine with 24GB free. The wrong trade.
        //
        // It is worth switching on where the cache holds uncompressed bodies,
        // or where memory is the scarce resource rather than CPU.
        $middleOut = $this->cacheSetting( 'MiddleOutCompression', 'MiddleOutCompression', 'disabled' );
        if ( $middleOut === 'enabled' || $middleOut === 'true' )
            $cache['middleOut'] = true;

        // Switch it on, and give Exponential's pages a lifetime.
        //
        // Everything above only tunes a cache the server keeps off unless
        // told otherwise, and nothing here told it: an anonymous front page
        // was rendered on every request, 27 req/s against about 3,500 from
        // the cache on the same machine. Switching it on is not enough by
        // itself either. Exponential sends Cache-Control: no-cache,
        // must-revalidate, which the server does not treat as a refusal, so a
        // page is stored only when it has a lifetime -- its own max-age, or
        // DefaultTtl. With neither, nothing is ever cached.
        //
        // The trade DefaultTtl makes: an anonymous visitor may see a page up
        // to that many seconds old, and a page whose content differs between
        // anonymous visitors without any cookie telling them apart would be
        // shared between them. Signed-in visitors carry the session cookie and
        // are never served from here.
        //
        // Needs qbix-webserver v0.0.4.26 or later: older versions matched
        // SkipCookies by exact name and never recognised <prefix><digest>, so
        // a signed-in visitor's page was stored and handed to everybody else.
        $enabled = $this->cacheSetting( 'Enabled', null, 'enabled' );
        if ( $enabled === 'enabled' || $enabled === 'true' )
        {
            $cache['enabled'] = true;

            $ttl = (int)$this->cacheSetting( 'DefaultTtl', null, '30' );
            if ( $ttl > 0 )
                $cache['defaultTtl'] = $ttl;

            // Under var/, so it is cleared with everything else. Left to
            // itself the server puts it beside the installation, in
            // files/cache/reverse of the directory above the document root.
            $cache['dir'] = $this->cacheDirectory();

            // With the role-aware HTTP cache on, the server answers anonymous
            // pages from this cache first, which knows nothing of its purges.
            // Its state file is rewritten by every purge, so as this cache's
            // generation marker every purge makes this cache's pages stale too.
            // In a cluster every purge is written to the shared state as well, so that file is the marker: it also
            // changes when another server purged (ezpHttpCacheListener::sharedStateDir()).
            if ( eZINI::instance( 'httpcache.ini' )->variable( 'HttpCacheSettings', 'Enabled' ) === 'enabled' )
            {
                $sharedDir = class_exists( 'ezpHttpCacheListener' ) ? ezpHttpCacheListener::sharedStateDir() : '';
                $cache['generationFile'] = $sharedDir !== ''
                    ? $sharedDir . '/state.ser'
                    : $this->rootDir . '/' . eZSys::cacheDirectory() . '/exphttpcache/state.ser';
            }

            foreach ( array( 'FileMode' => 'fileMode', 'DirMode' => 'dirMode' ) as $variable => $key )
            {
                $value = trim( (string)$this->cacheSetting( $variable, null, '' ) );
                if ( $value !== '' )
                    $cache[$key] = $value;
            }

            // Small responses in shared memory, the rest on disk. The
            // server uses APCu whenever the extension is loaded; this makes
            // it a decision.
            $apcu = $this->cacheSetting( 'APCu', null, 'enabled' );
            $cache['apcu'] = array( 'enabled' => ( $apcu === 'enabled' || $apcu === 'true' ) );
            $apcuMax = (int)$this->cacheSetting( 'APCuMaxSize', null, '0' );
            if ( $apcuMax > 0 )
                $cache['apcu']['maxSize'] = $apcuMax;

            // Clearing expired files. Without MaxAge an entry whose own
            // max-age is a year stays on disk for a year.
            $cache['sweep'] = array(
                'every'  => (int)$this->cacheSetting( 'SweepEvery', null, '300' ),
                'maxAge' => (int)$this->cacheSetting( 'SweepMaxAge', null, '86400' ),
            );
        }
        else
        {
            // The server's own default switches the cache on, so leaving the
            // key out kept it running: say so explicitly.
            $cache['enabled'] = false;
        }

        // In maintenance (var/maintenance.json) neither the server's cache
        // nor the HTTP cache answers, and neither stores: every request
        // reaches index.php and gets the maintenance page, not a page stored
        // before it began. Set with the response cache off too: the server
        // asks the HTTP cache (Q.web.appCache below) through the same lookup,
        // and without a pause file it went on answering during an installation.
        $cache['pauseFile'] = $this->rootDir . '/' . ( class_exists( 'expMaintenance' ) ? expMaintenance::MARKER : 'var/maintenance.json' );

        if ( $cache )
            $web['cache'] = $cache;

        // The role-aware HTTP cache (settings/httpcache.ini), asked by the
        // server before a worker: a hit costs a session file and two reads,
        // for signed-in visitors too, whom the response cache above skips.
        // The server loads the kernel's contract class, so both produce the
        // same keys and bytes. Needs an engine with Q.web.appCache; an older
        // one ignores the key.
        if ( eZINI::instance( 'httpcache.ini' )->variable( 'HttpCacheSettings', 'Enabled' ) === 'enabled' )
        {
            $web['appCache'] = array(
                'file'  => $this->rootDir . '/kernel/private/classes/httpcache/ezphttpcachecontract.php',
                'class' => 'ezpHttpCacheContract',
                'dir'   => $this->rootDir . '/' . eZSys::cacheDirectory() . '/exphttpcache',
                // The contract loads eZTrustedProxy on purpose (its forwarded-host
                // parsing must match the kernel's). That class only reads strings
                // and arrays -- no header(), setcookie() or exit -- so compiling it
                // before the source transform is harmless; listed so the engine's
                // early-load check does not warn about it.
                'allow' => array( 'eZTrustedProxy' ),
            );
        }

        // How long a connection may sit idle before it is closed, and how many
        // requests one may carry.
        //
        // Every new connection pays a TLS handshake, and on this machine that
        // is 21ms against 0.3ms of TCP and 1.5ms of work -- by far the most
        // expensive thing a visitor can be made to do. Session resumption
        // would make the second handshake cheap, but PHP builds an SSL_CTX per
        // accepted socket, so there is no shared session cache to resume
        // against and every connection is a full handshake. Verified with a
        // single worker, so it is not divergent ticket keys between them:
        // openssl s_client -reconnect reports New six times and Reused never.
        //
        // What is left, then, is to make visitors open fewer connections. An
        // idle socket costs a few kilobytes; a handshake costs 21ms of CPU.
        // Someone who reads a page for three minutes and then clicks a link
        // was paying a fresh handshake at the default of 120 seconds, and now
        // does not.
        $idle = (int)$this->setting( 'ServerSettings', 'ConnectionIdleSeconds', '600' );
        if ( $idle > 0 )
            $web['http2']['limits']['idleSeconds'] = $idle;

        $perConnection = (int)$this->setting( 'ServerSettings', 'KeepAliveMaxRequests', '1000' );
        if ( $perConnection > 0 )
            $webserver['keepAlive'] = array( 'max' => $perConnection );

        // Product name shown across the served /Q/ views -- dashboard,
        // docs, panel, manifest. A parameter with a default so the server
        // stays upstream ("Qbix Server") unless this installation names
        // itself. This branch sets it to Exponential Velocity in velocity.ini.
        $brand = trim( (string)$this->setting( 'ServerSettings', 'Brand', '' ) );
        if ( $brand !== '' )
            $webserver['brand'] = $brand;

        // Where the brand name and the maintainer line link. All optional; a
        // fork fills them, the server links nothing it was not given.
        $brandUrl = trim( (string)$this->setting( 'ServerSettings', 'BrandUrl', '' ) );
        if ( $brandUrl !== '' )
            $webserver['brandUrl'] = $brandUrl;
        $maintainer = trim( (string)$this->setting( 'ServerSettings', 'Maintainer', '' ) );
        if ( $maintainer !== '' )
            $webserver['maintainer'] = $maintainer;
        $maintainerUrl = trim( (string)$this->setting( 'ServerSettings', 'MaintainerUrl', '' ) );
        if ( $maintainerUrl !== '' )
            $webserver['maintainerUrl'] = $maintainerUrl;

        // The icon, colours and link-preview text of the /Q/ views: the
        // favicon, home-screen icons, web app manifest and the image a shared
        // link shows. Empty keeps the server's own (the Qbix logo under its
        // default name, otherwise a mark drawn from the brand's first letter).
        // Paths resolve against the installation root.
        foreach ( array( 'BrandMark' => 'brandMark', 'BrandColor' => 'brandColor',
                         'BrandAccent' => 'brandAccent', 'BrandBackground' => 'brandBackground',
                         'BrandDescription' => 'brandDescription' ) as $iniName => $key )
        {
            $value = trim( (string)$this->setting( 'ServerSettings', $iniName, '' ) );
            if ( $value !== '' )
                $webserver[$key] = $value;
        }
        foreach ( array( 'BrandIcon' => 'brandIcon', 'BrandOgImage' => 'brandOgImage' ) as $iniName => $key )
        {
            $value = trim( (string)$this->setting( 'ServerSettings', $iniName, '' ) );
            if ( $value !== '' )
                $webserver[$key] = $this->absolute( $value );
        }

        // Parent warm-up: load the kernel and render a page in the parent
        // before it forks, so workers inherit it shared instead of each
        // building it privately. Off by default; the script closes the DB
        // before returning so no worker shares the parent's connection.
        //
        // It goes to Q.webserver.warmup, never Q.webserver.preload. The server
        // requires a preload file before its source transform exists, so a
        // kernel loaded there keeps the real exit and header() in every
        // worker: eZExecution::cleanExit() then ends the worker rather than
        // the request, and every ezjscore call (the load-more buttons) answers
        // 502 "Worker died". The warm-up key is read after the transform.
        $warmup = trim( (string)$this->setting( 'ServerSettings', 'PreloadWarmup', 'disabled' ) );
        if ( in_array( strtolower( $warmup ), array( 'enabled', 'true', '1', 'yes' ), true ) )
        {
            $warmScript = $this->absolute( 'bin/php/velocity-warmup.php' );
            if ( is_file( $warmScript ) )
                $webserver['warmup'] = $warmScript;
        }
        // One request per worker, then a fresh fork.
        //
        // Persistent workers clear a request's state before the next one, and
        // on this installation that clearing cost more than a new fork: the
        // rendered front page went from 17.5-19.8 to 23.6-23.9 req/s with the
        // mode switched and nothing else. It also leaves nothing for the
        // clearing to miss.
        //
        // Needs qbix-webserver v0.0.4.25 or later: older versions lose the
        // session cookie in this mode, so nobody can sign in.
        $fork = $this->setting( 'ServerSettings', 'ForkPerRequest', 'enabled' );
        if ( $fork === 'enabled' || $fork === 'true' )
            $webserver['forkPerRequest'] = true;

        // Files reached through a link that leads out of the document root:
        // the server refuses them (403) unless told the links are meant.
        if ( $this->followsSymlinks() )
            $webserver['followSymlinks'] = true;

        // Assets as files, everything else through a front controller, as
        // .htaccess_root has it and the other engines route. The server does
        // not read .htaccess on the pooled path, so without these it ran any
        // .php file requested by name, sent /api/ to index.php, and handed
        // out every file with a served extension -- the originals in
        // var/*/storage/original included, which content/download gives
        // only to those allowed to read them. Needs a qbix-webserver with
        // Q.webserver.scripts; an older one ignores all three keys.
        $webserver['scripts'] = self::ENTRY_SCRIPTS;
        $webserver['frontControllers'] = self::FRONT_CONTROLLERS;
        $web['static']['paths'] = array( self::staticPaths() );
        // Always revalidated, whatever the static lifetime: the service worker decides how every later
        // navigation is answered, so a fixed copy has to reach browsers at once. The server's own list
        // knows sw.js and service-worker.js; the Exponential Service Workers Index is index.js in the
        // document root, named by its full path so no other index.js below it matches.
        // robots.txt, llms.txt and the sitemaps keep their address when they change, and search engines and
        // the caches in front of the server have to see the new one.
        $web['static']['revalidate'] = array( eZSys::rootDir() . '/index.js', 'sw.js', 'service-worker.js',
                                              '*.webmanifest', 'manifest.json',
                                              'robots.txt', 'llms.txt', 'sitemap*.xml' );
        $roots = $this->staticRoots();
        if ( $roots )
            $web['static']['roots'] = $roots;

        // [ServerSettings] MimeTypes, DefaultCharset -> Q.web.mimeTypes, Q.web.defaultCharset: the content types
        // Apache gives (its TypesConfig, /etc/mime.types) before the server's own list, and Apache's
        // AddDefaultCharset. Empty leaves the server's own.
        $mimeTypes = trim( (string)$this->setting( 'ServerSettings', 'MimeTypes', '' ) );
        if ( $mimeTypes !== '' && is_readable( $mimeTypes ) )
            $web['mimeTypes'] = $mimeTypes;
        $charset = trim( (string)$this->setting( 'ServerSettings', 'DefaultCharset', '' ) );
        if ( $charset !== '' )
            $web['defaultCharset'] = $charset;

        // [ServerSettings] TrustedProxies[] -> Q.webserver.proxy.trusted: the addresses (or CIDR ranges) whose
        // X-Forwarded-For and X-Forwarded-Proto are believed, such as the web server in front. Empty leaves the
        // server's own (loopback only).
        $trusted = array_values( array_filter( array_map( 'trim', (array)$this->setting( 'ServerSettings', 'TrustedProxies', array() ) ),
                                               function ( $range ) { return $range !== ''; } ) );
        if ( $trusted )
            $webserver['proxy'] = array( 'trusted' => $trusted );

        // [ErrorDocumentSettings] Hosts[], Documents[<status>] -> Q.webserver.hosts.<host>.errorDocuments: the
        // body the server sends for an answer of its own (403 for a path it refuses, 404 ...), as Apache's
        // ErrorDocument (Plesk's error_docs). Pages the application renders are not touched.
        $documents = array();
        foreach ( (array)$this->setting( 'ErrorDocumentSettings', 'Documents', array() ) as $status => $file )
        {
            $file = trim( (string)$file );
            if ( ctype_digit( (string)$status ) && $file !== '' && is_readable( $file ) )
                $documents[(string)$status] = $file;
        }
        if ( $documents )
        {
            foreach ( (array)$this->setting( 'ErrorDocumentSettings', 'Hosts', array() ) as $host )
            {
                $host = strtolower( trim( (string)$host ) );
                if ( $host !== '' )
                    $webserver['hosts'][$host]['errorDocuments'] = $documents;
            }
        }

        // [HostFallbackSettings] -> Q.webserver.hostFallback: a host whose answers turn into a storm of 5xx (or
        // that a tool flagged in StateDir) goes back to the server that served it before, Upstream (a plain
        // HTTP address or unix:/path), or, with no Upstream, answers a 503 that says why
        // (X-Vc-Fallback: unavailable) for the web server in front to hand to the previous server.
        if ( $this->isEnabled( $this->setting( 'HostFallbackSettings', 'Enabled', 'disabled' ) ) )
        {
            $fallback = array( 'upstream' => trim( (string)$this->setting( 'HostFallbackSettings', 'Upstream', '' ) ) );
            foreach ( array( 'Errors' => 'errors', 'Window' => 'window', 'Hold' => 'hold' ) as $variable => $key )
            {
                $value = trim( (string)$this->setting( 'HostFallbackSettings', $variable, '' ) );
                if ( $value !== '' && ctype_digit( $value ) )
                    $fallback[$key] = (int)$value;
            }
            foreach ( array( 'StateDir' => 'stateDir', 'Report' => 'report' ) as $variable => $key )
            {
                $value = trim( (string)$this->setting( 'HostFallbackSettings', $variable, '' ) );
                if ( $value !== '' )
                    $fallback[$key] = $value;
            }
            $webserver['hostFallback'] = $fallback;
        }

        // The server's access and error log.
        //
        // The server writes neither unless its configuration has a log
        // section, and nothing here wrote one -- so a Velocity install had no
        // record of a single request, only the console output in LogFile.
        //
        // The files are named after the default siteaccess unless named here,
        // so installations sharing a log directory stay apart.
        if ( $this->setting( 'LogSettings', 'Enabled', 'enabled' ) === 'enabled' )
        {
            $log = array(
                'dir' => $this->absolute( $this->setting( 'LogSettings', 'Dir', 'var/vc/qbix/log' ) ),
            );
            foreach ( array( 'Format' => 'format', 'FileMode' => 'fileMode',
                             'DirMode' => 'dirMode' ) as $variable => $key )
            {
                $value = trim( (string)$this->setting( 'LogSettings', $variable, '' ) );
                if ( $value !== '' )
                    $log[$key] = $value;
            }

            $names = $this->requestLogNames();
            $log['accessName'] = $names['access'];
            $log['errorName'] = $names['error'];
            $webserver['log'] = $log;
        }

        // A dynamic worker pool.
        //
        // Every worker costs its own memory from the moment it is forked:
        // measured here as ~10 MB of real RAM each (AnonPages), idle or not,
        // because that much of the warmed parent is copied at fork. A fixed
        // pool of 590 therefore held ~6 GB while serving a few dozen requests
        // at a time. With SpareWorkers set, the server starts that many, forks
        // more when all of them are busy -- up to Workers -- and retires the
        // extras after IdleWorkerTimeout seconds without a request. Zero keeps
        // the fixed pool.
        $spare = (int)$this->setting( 'ServerSettings', 'SpareWorkers', 0 );
        if ( $spare > 0 )
        {
            $webserver['spareWorkers'] = $spare;
            $idleTimeout = (int)$this->setting( 'ServerSettings', 'IdleWorkerTimeout', 60 );
            if ( $idleTimeout > 0 )
                $webserver['idleWorkerTimeout'] = $idleTimeout;
        }

        // [ServerSettings] StreamTimeout, StreamShare, MaxStreams, RetryWithin
        // -> Q.webserver.*: how long a streaming response (Server-Sent Events)
        // may run, how many workers streams may hold, and within how long a
        // GET whose worker died is run again. Empty leaves the engine's own
        // default; an engine without streaming ignores them.
        foreach ( array( 'StreamTimeout' => 'streamTimeout', 'MaxStreams' => 'maxStreams',
                         'RetryWithin' => 'retryWithin' ) as $iniName => $engineName )
        {
            $value = trim( (string)$this->setting( 'ServerSettings', $iniName, '' ) );
            if ( $value !== '' && ctype_digit( $value ) )
                $webserver[$engineName] = (int)$value;
        }
        $streamShare = trim( (string)$this->setting( 'ServerSettings', 'StreamShare', '' ) );
        if ( $streamShare !== '' && is_numeric( $streamShare ) )
            $webserver['streamShare'] = max( 0.0, min( 1.0, (float)$streamShare ) );

        // [ServerSettings] GraphQLWebSocketPaths[] and GraphQLWebSocket* ->
        // Q.webserver.graphqlWs: the paths where a WebSocket of the protocol
        // graphql-transport-ws is accepted and bridged to the kernel's event
        // stream of the same path (the GraphQL subscriptions). An engine
        // without the bridge ignores them.
        $graphqlWs = array( 'paths' => array_values( array_filter( array_map( 'trim', (array)$this->setting( 'ServerSettings', 'GraphQLWebSocketPaths', array() ) ),
                                                                   function ( $path ) { return eZDir::isAbsolutePath( $path ); } ) ) );
        foreach ( array( 'GraphQLWebSocketInitTimeout' => 'initTimeout', 'GraphQLWebSocketIdleTimeout' => 'idleTimeout',
                         'GraphQLWebSocketPingInterval' => 'pingInterval', 'GraphQLWebSocketMaxSubscriptions' => 'maxSubscriptions' ) as $iniName => $engineName )
        {
            $value = trim( (string)$this->setting( 'ServerSettings', $iniName, '' ) );
            if ( $value !== '' && ctype_digit( $value ) )
                $graphqlWs[$engineName] = (int)$value;
        }
        $webserver['graphqlWs'] = $graphqlWs;

        // [ServerSettings] Zygote -> Q.webserver.zygote: fork later workers
        // from a process that never held a client connection, so a worker
        // forked under load does not keep visitors' TLS connections open.
        // Written either way when set: the engine turns it on by default, so
        // "disabled" has to be said out loud or it would do nothing. Empty
        // leaves the engine's own default.
        $zygote = strtolower( trim( (string)$this->setting( 'ServerSettings', 'Zygote', '' ) ) );
        if ( in_array( $zygote, array( 'enabled', 'true', '1', 'yes' ), true ) )
            $webserver['zygote'] = true;
        elseif ( in_array( $zygote, array( 'disabled', 'false', '0', 'no' ), true ) )
            $webserver['zygote'] = false;

        // [ServerSettings] ResponseHeaders[] -> Q.webserver.headers, on every
        // answer the server builds itself (a static file carried none of the
        // headers the kernel puts on its pages), and ResponseHeadersOnScripts
        // -> Q.webserver.headersOnScripts, on the scripts' answers too where
        // they did not send the header themselves.
        $headers = $this->responseHeaders();
        if ( $headers )
        {
            $webserver['headers'] = $headers;
            if ( $this->isEnabled( $this->setting( 'ServerSettings', 'ResponseHeadersOnScripts', 'enabled' ) ) )
                $webserver['headersOnScripts'] = true;
        }

        // [HTTPSSettings] HSTSMaxAge -> Q.webserver.hsts: Strict-Transport-Security
        // on every HTTPS answer, without a domain record in the panel store
        // (adding one would switch the store's domain gate on for the site).
        $hsts = $this->hstsSetting();
        if ( $hsts !== null )
            $webserver['hsts'] = $hsts;

        // Where the server pre-transforms PHP before forking.
        //
        // Its default is the directory above the document root, on the
        // assumption that the root is a public/ inside the project. Here the
        // document root is the installation itself, so the directory above it
        // holds every sibling installation on the host, and the server walked
        // and cached all of them in memory every worker inherits.
        $compat = array( 'prewarmDir' => $this->absolute( $this->setting( 'ServerSettings', 'DocumentRoot', '' ) ) );

        // [ServerSettings] StatTtl -> Q.compat.statTtl: how long a worker may
        // keep what it knows about files across requests (0 = not at all).
        $statTtl = (float)$this->setting( 'ServerSettings', 'StatTtl', 0 );
        if ( $statTtl > 0 )
            $compat['statTtl'] = min( 10.0, $statTtl );

        // Who may use the server's own admin views (/Q/dashboard, /Q/stats,
        // /Q/metrics, the full /Q/health, /Q/phpinfo). The server answers
        // them only from this machine unless a token is given (then the
        // token is required) or DashboardRemote allows remote access without
        // one. /Q/phpinfo, which shows the process environment, is never
        // remote without the token.
        $dashboard = array();
        $dashToken = trim( (string)$this->setting( 'DashboardSettings', 'Token', '' ) );
        if ( $dashToken !== '' )
            $dashboard['token'] = $dashToken;
        $dashRemote = strtolower( trim( (string)$this->setting( 'DashboardSettings', 'Remote', 'disabled' ) ) );
        if ( in_array( $dashRemote, array( 'enabled', 'true', '1', 'yes' ), true ) )
            $dashboard['remote'] = true;

        // [ControlSettings] ShutdownTimeout -> Q.webserver.shutdownTimeout: the
        // server's own bound on a graceful stop, after which it and every
        // process it started are killed (an engine from before the setting
        // ignores it). Below StopTimeout, so the server ends itself
        // before exp:velocity stop sends SIGKILL.
        $shutdown = (int)$this->setting( 'ControlSettings', 'ShutdownTimeout', 12 );
        if ( $shutdown > 0 )
            $webserver['shutdownTimeout'] = $shutdown;

        $config = array( 'Q' => array( 'web' => $web, 'compat' => $compat ) );
        // [ServerSettings] Instances > 1: every instance shares the ports, and,
        // forked by the engine from the first, its compiled scripts and APCu.
        if ( $this->instances() > 1 )
            $webserver['reusePort'] = true;
        if ( $this->sharedInstances() )
            $webserver['instances'] = $this->instances();

        if ( $webserver )
            $config['Q']['webserver'] = $webserver;
        if ( $dashboard )
            $config['Q']['dashboard'] = $dashboard;

        $path = $this->absolute( 'var/tmp/velocity-server.json' );
        $directory = dirname( $path );
        if ( !is_dir( $directory ) )
            eZDir::mkdir( $directory, false, true );

        if ( file_put_contents( $path, json_encode( $config, JSON_PRETTY_PRINT ) ) === false )
            return false;

        @chmod( $path, eZFile::fileMode( 0600 ) );
        return $path;
    }

    // ── Process state ────────────────────────────────────────────────────

    /**
     * Process ids belonging to this server.
     *
     * The pid file names the parent only. The parent forks a pool, and a stop
     * that leaves the children running leaves the port held, so the whole
     * family is found by matching the script path -- which is specific enough
     * not to catch an unrelated server driven from another checkout.
     *
     * @return array
     */
    public function processIDs()
    {
        $table = $this->processTable();
        // This command and the shells and wrappers above it are never the
        // server, whatever their command lines say: `timeout 280 php
        // .../qbixserver.php`, or a shell whose -c names the script, would
        // otherwise be signalled along with it.
        $caller = $this->callerChain( $table );

        // The script ScriptPath names and the server's other path in the
        // engine's tree: a server qbixctl started runs sbin/qbixserver.php.
        // Compared as real paths, so a server started through another path to
        // the same tree (a symbolic link to the installation) is found too,
        // and one started from another installation's tree is not.
        $scripts = array();
        foreach ( $this->scriptPaths() as $script )
            $scripts[] = ( $real = realpath( $script ) ) !== false ? $real : $script;

        // The same script can serve other sites (an engine checkout running
        // its own tests, another installation pointed at this engine): a
        // server that names its pid file or document root must name ours.
        $pidFiles = array();
        for ( $i = 0; $i < max( $this->instances(), 1 ); $i++ )
            $pidFiles[] = self::realFile( $this->pidFile( $i ) );
        $docRoot = self::realFile( $this->absolute( $this->setting( 'ServerSettings', 'DocumentRoot', '' ) ) );

        $pids = array();
        foreach ( $table as $proc )
            if ( !isset( $caller[$proc['pid']] ) && self::runsServerScriptArgv( $proc['argv'], $scripts )
                 && self::isOwnServer( $proc['argv'], $pidFiles, $docRoot ) )
                $pids[$proc['pid']] = true;

        // What the servers started: their zygote and workers (a zygote is
        // titled "qbixserver: zygote" and names no script), and whatever a
        // worker ran in turn.
        $children = array();
        foreach ( $table as $proc )
            $children[$proc['ppid']][] = $proc['pid'];
        $queue = array_keys( $pids );
        while ( $queue )
            foreach ( $children[array_shift( $queue )] ?? array() as $child )
                if ( !isset( $pids[$child] ) && !isset( $caller[$child] ) )
                {
                    $pids[$child] = true;
                    $queue[] = $child;
                }

        // And what a server left behind when it ended: a zygote or a worker
        // whose server is gone has nothing in its command line to say whose
        // it is, but its output still goes to this installation's server log.
        foreach ( $this->logHolders( $table ) as $pid )
            if ( !isset( $caller[$pid] ) )
                $pids[$pid] = true;

        $pids = array_keys( $pids );
        sort( $pids );
        return $pids;
    }

    /**
     * Whether a server's arguments make it this installation's: its --pid is
     * one of our pid files, or, without one, its --root is our document
     * root. A server that names neither is taken as ours, as before.
     *
     * @param array $argv
     * @param array $pidFiles realFile() of each instance's pid file
     * @param string $docRoot realFile() of the document root
     * @return bool
     */
    protected static function isOwnServer( array $argv, array $pidFiles, $docRoot )
    {
        $pid = $root = null;
        foreach ( $argv as $arg )
        {
            if ( strpos( $arg, '--pid=' ) === 0 )
                $pid = substr( $arg, 6 );
            elseif ( strpos( $arg, '--root=' ) === 0 )
                $root = substr( $arg, 7 );
        }
        if ( $pid !== null && $pid !== '' )
            return in_array( self::realFile( $pid ), $pidFiles, true );
        if ( $root !== null && $root !== '' )
            return self::realFile( $root ) === $docRoot;
        return true;
    }

    /**
     * A path with its directory resolved (symbolic links, ..), whether or not
     * the file itself exists: a pid file is gone once its server has ended.
     *
     * @param string $path
     * @return string
     */
    protected static function realFile( $path )
    {
        $path = rtrim( (string)$path, '/' );
        if ( ( $real = realpath( $path ) ) !== false )
            return $real;
        $dir = realpath( dirname( $path ) );
        return $dir !== false ? $dir . '/' . basename( $path ) : $path;
    }

    /**
     * This process and every process above it, pid => true.
     *
     * @param array $table processTable()
     * @return array
     */
    protected function callerChain( array $table )
    {
        $parents = array();
        foreach ( $table as $proc )
            $parents[$proc['pid']] = $proc['ppid'];
        $chain = array();
        $pid = getmypid();
        while ( $pid > 1 && !isset( $chain[$pid] ) )
        {
            $chain[$pid] = true;
            $pid = $parents[$pid] ?? ( function_exists( 'posix_getppid' ) && $pid === getmypid() ? posix_getppid() : 0 );
        }
        return $chain;
    }

    /**
     * PHP processes whose standard output or error is a file in this
     * installation's server log directory (the directory of LogFile, which
     * holds every instance's log and the rotated ones). Linux only; empty
     * where /proc has no fd links to read.
     *
     * @param array $table processTable()
     * @return array of int
     */
    protected function logHolders( array $table )
    {
        $dir = realpath( dirname( $this->logFile() ) );
        if ( $dir === false || !is_dir( '/proc/self/fd' ) )
            return array();
        $dir .= '/';
        $pids = array();
        foreach ( $table as $proc )
        {
            $exe = basename( (string)@readlink( '/proc/' . $proc['pid'] . '/exe' ) );
            if ( strpos( $exe, 'php' ) !== 0 )
                continue;
            foreach ( array( 1, 2 ) as $fd )
            {
                $target = (string)@readlink( '/proc/' . $proc['pid'] . '/fd/' . $fd );
                if ( substr( $target, -10 ) === ' (deleted)' )
                    $target = substr( $target, 0, -10 );
                // A detached restart (expVelocityRestartUnit) writes its own
                // output to restart-<token>.log here; it is not a server, and
                // counted as one it made a restart that hung look running.
                if ( $target !== '' && strpos( $target, $dir ) === 0
                     && strpos( basename( $target ), 'restart-' ) !== 0 )
                {
                    $pids[] = $proc['pid'];
                    break;
                }
            }
        }
        return $pids;
    }

    /**
     * Whether a process's argument vector runs one of the given scripts: a
     * PHP binary with the script as an argument of its own -- not a shell or
     * a wrapper that merely mentions it, and not the server's own --stop and
     * --reload commands, which only send a signal and end.
     *
     * @param array $argv
     * @param array $scripts real paths
     * @return bool
     */
    protected static function runsServerScriptArgv( array $argv, array $scripts )
    {
        if ( !$argv || strpos( basename( (string)$argv[0] ), 'php' ) !== 0 )
            return false;
        $runs = false;
        foreach ( array_slice( $argv, 1 ) as $arg )
        {
            if ( $arg === '--stop' || $arg === '--reload' )
                return false;
            if ( !$runs && substr( $arg, -4 ) === '.php' )
            {
                $real = realpath( $arg );
                $runs = in_array( $real !== false ? $real : $arg, $scripts, true );
            }
        }
        return $runs;
    }

    /**
     * Every process as array( pid, ppid, args ).
     *
     * From /proc where there is one -- Linux, and so every container -- and
     * from ps elsewhere. This used ps alone, and a container image without
     * procps has none: start then reported "did not start" although the
     * server was running, and stop believed it was not running and did
     * nothing.
     *
     * @return array
     */
    protected function processTable()
    {
        // Read once while reuseProcessTable() is on (Setup > System information asks about the serving engine and
        // every other one: about a thousand processes, two files each, every time). Off, as for everything that
        // waits for processes to start and stop, it is read anew.
        if ( self::$processTableReuse && is_array( self::$processTableMemo ) )
            return self::$processTableMemo;
        $table = $this->readProcessTable();
        self::$processTableMemo = self::$processTableReuse ? $table : null;
        return $table;
    }

    /** @var bool whether processTable() is read once and reused (reuseProcessTable()) */
    protected static $processTableReuse = false;
    /** @var array|null the table read while reuse is on */
    protected static $processTableMemo = null;

    /**
     * Reads the process table once and reuses it until switched off again: for a page that asks several engines
     * whether they run, and never for code that waits for a process to start or stop.
     *
     * @param bool $reuse
     */
    public static function reuseProcessTable( $reuse )
    {
        self::$processTableReuse = (bool)$reuse;
        self::$processTableMemo = null;
    }

    /**
     * processTable() as read now.
     *
     * @return array
     */
    protected function readProcessTable()
    {
        $table = array();
        if ( is_dir( '/proc/self' ) )
        {
            foreach ( glob( '/proc/[0-9]*', GLOB_ONLYDIR ) ?: array() as $dir )
            {
                $stat = @file_get_contents( $dir . '/stat' );
                $cmd  = @file_get_contents( $dir . '/cmdline' );
                if ( $stat === false || $cmd === false || $cmd === '' )
                    continue;
                // "pid (comm) state ppid ..."; comm may contain spaces and parentheses.
                $rest = explode( ' ', substr( $stat, strrpos( $stat, ')' ) + 2 ) );
                // A zombie has exited: it is not running anything.
                if ( ( $rest[0] ?? '' ) === 'Z' )
                    continue;
                // argv as the process has it: NUL-separated, unless it set a
                // title, which is one string.
                $argv = strpos( rtrim( $cmd, "\0" ), "\0" ) !== false
                      ? explode( "\0", rtrim( $cmd, "\0" ) )
                      : preg_split( '/\s+/', trim( $cmd ) );
                $table[] = array( 'pid' => (int)basename( $dir ), 'ppid' => (int)( $rest[1] ?? 0 ),
                                  'pgrp' => (int)( $rest[2] ?? 0 ), 'state' => (string)( $rest[0] ?? '' ),
                                  'args' => trim( str_replace( "\0", ' ', $cmd ) ), 'argv' => $argv );
            }
            return $table;
        }

        $output = array();
        @exec( 'ps -eo pid=,ppid=,pgid=,args= 2>/dev/null', $output );
        foreach ( $output as $line )
        {
            $parts = preg_split( '/\s+/', trim( $line ), 4 );
            if ( count( $parts ) === 4 && ctype_digit( $parts[0] ) && ctype_digit( $parts[1] ) )
                $table[] = array( 'pid' => (int)$parts[0], 'ppid' => (int)$parts[1], 'pgrp' => (int)$parts[2],
                                  'state' => '', 'args' => $parts[3], 'argv' => preg_split( '/\s+/', $parts[3] ) );
        }
        return $table;
    }

    /**
     * The worker processes belonging to a given parent.
     *
     * Used to tell a reload that happened from one that did not: the parent
     * keeps its pid across a re-exec, so only the set of children it has
     * forked shows whether it started over.
     *
     * @param int $parent
     * @return array of int, empty when there are none or ps is unavailable
     */
    public function childIDs( $parent )
    {
        $parent = (int)$parent;
        if ( $parent <= 0 )
            return array();

        $scripts = $this->scriptPaths();
        $pids = array();
        foreach ( $this->processTable() as $proc )
            if ( $proc['ppid'] === $parent && self::runsServerScript( $proc['args'], $scripts ) )
                $pids[] = $proc['pid'];

        sort( $pids );
        return $pids;
    }

    /**
     * The parent process id, from the pid file, when it is still alive.
     *
     * @return int|false
     */
    public function parentID( $instance = 0 )
    {
        $file = $this->pidFile( $instance );
        if ( !is_file( $file ) )
            return false;

        $pid = (int)trim( (string)file_get_contents( $file ) );
        if ( $pid <= 0 )
            return false;

        return $this->isAlive( $pid ) ? $pid : false;
    }

    /**
     * The running parents, one per instance that is up: instance => pid.
     *
     * @return array
     */
    public function parentIDs()
    {
        $parents = array();
        for ( $i = 0; $i < $this->instances(); $i++ )
        {
            $pid = $this->parentID( $i );
            if ( $pid )
                $parents[$i] = $pid;
        }
        return $parents;
    }

    /** Remove every instance's pid file (after a stop or kill). */
    protected function removePidFiles()
    {
        for ( $i = 0; $i < max( $this->instances(), 1 ); $i++ )
            @unlink( $this->pidFile( $i ) );
    }

    /**
     * @param int $pid
     * @return bool
     */
    protected function isAlive( $pid )
    {
        if ( class_exists( 'expOsRuntime' ) && expOsRuntime::isWindows() )
            return expOsRuntime::driver()->isProcessAlive( $pid );
        if ( function_exists( 'posix_kill' ) )
            return @posix_kill( $pid, 0 );

        return is_dir( '/proc/' . (int)$pid );
    }

    /**
     * @return bool
     */
    public function isRunning()
    {
        return $this->processIDs() ? true : false;
    }

    /**
     * Ports the server is listening on.
     *
     * @return array
     */
    public function listeningPorts()
    {
        $wanted = array( (int)$this->setting( 'ServerSettings', 'Port', 8088 ) );
        if ( $this->httpsEnabled() )
            $wanted[] = (int)$this->setting( 'ServerSettings', 'HTTPSPort', 8080 );

        // Listening sockets from /proc/net where there is one (Linux, every
        // container), else from ss, else by connecting to the port. This used
        // ss alone, which a minimal image does not have.
        $open = array();
        $procFiles = array_filter( array( '/proc/net/tcp', '/proc/net/tcp6' ), 'is_readable' );
        if ( $procFiles )
        {
            foreach ( $procFiles as $file )
                foreach ( array_slice( file( $file, FILE_IGNORE_NEW_LINES ) ?: array(), 1 ) as $row )
                {
                    $cols = preg_split( '/\s+/', trim( $row ) );
                    // local_address is HEXIP:HEXPORT; state 0A is LISTEN.
                    if ( isset( $cols[3] ) && $cols[3] === '0A' && strpos( $cols[1], ':' ) !== false )
                        $open[hexdec( substr( $cols[1], strrpos( $cols[1], ':' ) + 1 ) )] = true;
                }
        }
        else
        {
            $output = array();
            @exec( 'ss -ltn 2>/dev/null', $output );
            foreach ( $output as $line )
                if ( preg_match_all( '/:(\d+)\s/', $line, $m ) )
                    foreach ( $m[1] as $p )
                        $open[(int)$p] = true;
        }

        $listening = array();
        foreach ( $wanted as $port )
        {
            if ( isset( $open[$port] ) )
            {
                $listening[] = $port;
                continue;
            }
            // Nothing to read the socket table from: ask the port itself.
            if ( !$procFiles && !$open )
            {
                $host = (string)$this->setting( 'ServerSettings', 'Host', '127.0.0.1' );
                if ( $host === '0.0.0.0' || $host === '' )
                    $host = '127.0.0.1';
                $s = @fsockopen( $host, $port, $errno, $errstr, 1 );
                if ( $s )
                {
                    fclose( $s );
                    $listening[] = $port;
                }
            }
        }

        return $listening;
    }

    // ── Verbs ────────────────────────────────────────────────────────────

    /**
     * Start the server, unless it is already running.
     *
     * @return array
     */
    public function start()
    {
        $leftover = '';
        if ( $this->isRunning() )
        {
            // Every instance has its parent: a server, slow or stuck as it may
            // be. start never ends one; restart does, when asked to.
            $parents = $this->parentIDs();
            if ( count( $parents ) >= $this->instances() )
                return $this->result( false, $this->answers()
                    ? 'already running'
                    : 'already running, but it does not answer; exp:velocity restart replaces it', $this->status() );
            // A server still coming up (its warm-up takes a while) is not
            // taken for a broken one.
            foreach ( array_keys( $parents ) as $i )
                if ( time() - (int)@filemtime( $this->pidFile( $i ) ) < 60 )
                    return $this->result( false, 'already starting (parent ' . $parents[$i] . ' started less than a minute ago)', $this->status() );

            // Processes of this installation, but an instance without its
            // parent: what an interrupted stop or restart leaves (2026-10-07,
            // three instances serving old code with the first one gone).
            // Ended, then started anew.
            $found = count( $this->processIDs() );
            $stopped = $this->stop();
            if ( !$stopped['ok'] )
                return $this->result( false, 'found ' . $found . ' process(es) of this installation that do not make a working'
                    . ' server, and could not stop them: ' . $stopped['message'], $this->status() );
            $leftover = '; first ended ' . $found . ' leftover process(es) of an interrupted stop or restart, or of a server'
                . ' that did not answer';
        }
        elseif ( $held = $this->listeningPorts() )
        {
            $who = array();
            foreach ( $this->portHolders( $held ) as $port => $pids )
                $who[] = 'port ' . $port . ( $pids ? ' (' . implode( ', ', array_map( array( $this, 'describeProcess' ), $pids ) ) . ')' : '' );
            return $this->result( false, implode( '; ', $who ) . ' is already in use by a process that is not this'
                . ' installation\'s server', $this->status() );
        }

        $result = $this->startUnchecked();
        if ( $leftover !== '' )
            $result['message'] .= $leftover;
        return $result;
    }

    /**
     * start(), once nothing of this installation runs.
     *
     * @return array
     */
    protected function startUnchecked()
    {
        if ( $refusal = self::phpRefusal( $this->engineName() ) )
            return $this->result( false, $refusal );

        $script = $this->scriptPath();
        if ( !is_file( $script ) )
            return $this->result( false, "no server script at $script" );

        $log = $this->logFile();
        $directory = dirname( $log );
        if ( !is_dir( $directory ) )
            eZDir::mkdir( $directory, false, true );

        $arguments = $this->command();
        $config = $this->writeServerConfig();
        $this->layoutNote = '';
        $layoutEnv = array();
        if ( $config !== false )
        {
            // The Debian Apache-style tree (/etc/vc: vc.conf, ports.conf,
            // mods-enabled, conf-enabled, sites-enabled/<site>.conf), brought
            // up to date from the same settings and used only if, merged the
            // way the engine merges, it is exactly the file just written.
            // Otherwise that single file is used, as before.
            $serverArgs = array( '--config=' . $config );
            $layout = $this->layout();
            $applied = $layout->apply(
                (array)json_decode( (string)file_get_contents( $config ), true ),
                array( 'http' => (int)$this->setting( 'ServerSettings', 'Port', 8088 ),
                       'https' => $this->httpsEnabled() ? (int)$this->setting( 'ServerSettings', 'HTTPSPort', 8080 ) : null ) );
            $this->logLayout( $applied );
            if ( !empty( $applied['ok'] ) )
            {
                $serverArgs = array( '--conf-dir=' . $applied['confDir'], '--config=' . $applied['siteFile'] );
                $layoutEnv = $layout->exportable( $applied['confDir'] );
            }
            // This installation's own envvars (sites-available/<site>.envvars): for its server only, after the
            // shared file, so it wins. The only file that may set EXP_DEMO_MODE (expDemoMode): the shared envvars
            // is read by the server of every installation on the host.
            $layoutEnv = array_merge( $layoutEnv, $layout->siteExportable() );
            $this->layoutNote = $applied['message'];

            // Insert immediately after the server script, wherever that is.
            // This used to splice at a fixed index on the assumption that the
            // script was always the second element. Interpreter settings now
            // come before it, so the fixed index landed between -d and its
            // value and PHP read the value as the file to run: "Could not
            // open input file: opcache.enable_cli=1".
            $scriptIndex = array_search( $this->scriptPath(), $arguments, true );
            if ( $scriptIndex === false )
                $scriptIndex = count( $arguments ) - 1;

            array_splice( $arguments, $scriptIndex + 1, 0, $serverArgs );
        }

        // The engine archive, if one was asked for.
        //
        // It has to be in the environment rather than on the command line
        // because autoload.php reads it before it has parsed anything, which
        // is necessarily before any argument could be looked at.
        $environment = '';
        $enginePhar = $this->enginePhar();
        if ( $enginePhar !== '' )
        {
            if ( !file_exists( $enginePhar ) )
                return $this->result( false,
                    'EnginePhar names an archive that does not exist: ' . $enginePhar
                    . ' -- build it first, or set EnginePhar=disabled',
                    $this->status() );

            // An archive older than the kernel on disk runs the old kernel:
            // every class it carries is taken from it, not from the file you
            // just changed. That kept a day of kernel fixes off the site while
            // their CLI tests (which read the disk) passed. A stale archive is
            // rebuilt before the server can load from it.
            $ready = $this->ensureEngineArchive();
            if ( $ready !== true )
                return $this->result( false, $ready, $this->status() );

            $environment = 'EXP_ENGINE_PHAR=' . escapeshellarg( $this->engineRunArchive( $enginePhar ) ) . ' ';
        }

        // Started from cron, a systemd unit or a stripped container, PATH can
        // be empty or minimal. setsid was then not found, nothing started, and
        // a restart had already stopped the running server. The server gets a
        // usable PATH too, for whatever it runs in turn (image converters).
        if ( trim( (string)getenv( 'PATH' ) ) === '' )
            $environment .= 'PATH=' . escapeshellarg( self::DEFAULT_PATH ) . ' ';

        // envvars from the configuration directory, as Apache's apache2ctl
        // reads /etc/apache2/envvars: values only, nothing executed, and never
        // PATH, LD_* or the other names the engine refuses (exportable()).
        // The engine reads the same file itself when it starts (it exports
        // what it sets to every worker), so this only serves older engines.
        foreach ( $layoutEnv as $name => $value )
            $environment .= $name . '=' . escapeshellarg( $value ) . ' ';

        // setsid detaches the server from this process group, so it is not
        // taken down with the shell or the script that started it. Without
        // one the server still starts, backgrounded and with no terminal.
        $setsid = $this->findExecutable( 'setsid' );
        // The priority the server runs at is [ServerSettings] Nice, not the
        // caller's: a deploy run under nice -n 19 left every worker at 19 and
        // the site slow (2026-10-17). nice -n is relative, so the step is
        // from this process's own value to the setting.
        $nice = $this->startNicePrefix();
        $instances = $this->instances();
        // Shared instances: one start, the engine forks the others. Never as an
        // instance itself: a start made from inside a worker (the panel's
        // restart) inherits the variable that names one.
        $launches = $instances;
        if ( $this->sharedInstances() )
        {
            $launches = 1;
            $environment .= 'QBIX_FORKED_INSTANCE= ';
        }
        for ( $i = 0; $i < $launches; $i++ )
        {
            // The same command for every instance but its own pid file and log.
            $own = $arguments;
            foreach ( $own as $k => $argument )
                if ( strpos( $argument, '--pid=' ) === 0 )
                    $own[$k] = '--pid=' . $this->pidFile( $i );
            $command = $environment . $nice . ( $setsid !== false ? escapeshellarg( $setsid ) . ' ' : '' )
                     . implode( ' ', array_map( 'escapeshellarg', $own ) )
                     . ' > ' . escapeshellarg( $this->logFile( $i ) ) . ' 2>&1 < /dev/null &';
            @exec( $command );
        }

        // Up when the ports answer and, with several instances, every one of
        // them has written its pid file.
        $deadline = microtime( true ) + 20 + 10 * ( $instances - 1 );
        while ( microtime( true ) < $deadline )
        {
            if ( $this->listeningPorts() && count( $this->parentIDs() ) >= $instances )
                return $this->result( true, ( $instances > 1 ? $instances . ' instances ' : '' ) . ( $this->engineNote !== ''
                    ? 'started (' . $this->engineNote . ')'
                    : 'started' ) . ( $this->layoutNote !== '' ? '; ' . $this->layoutNote : '' ), $this->status() );

            usleep( (int)( self::POLL_INTERVAL * 1000000 ) );
        }

        if ( $this->isRunning() )
            return $this->result( true, $instances > 1
                ? 'started, but only ' . count( $this->parentIDs() ) . ' of ' . $instances . ' instances are up; see ' . $log
                : 'started, but no port is listening yet', $this->status() );

        return $this->result( false, 'did not start; see ' . $log, $this->status() );
    }

    /**
     * Stop the server and wait for it to go.
     *
     * Graceful in the sense that matters: the parent is asked to end, the
     * pool follows, and anything still alive after the timeout is reported
     * rather than silently left behind.
     *
     * @param int $signal
     * @return array
     */
    public function stop( $signal = null )
    {
        if ( $signal === null )
            $signal = defined( 'SIGTERM' ) ? SIGTERM : 15;

        $pids = $this->processIDs();
        if ( !$pids )
        {
            $this->removePidFiles();
            return $this->portsFreeResult( 'not running' );
        }

        // Every server of this installation is asked: each instance's parent,
        // whether or not its pid file is still there, and any process whose
        // parent has gone. A stop that went by the pid files alone left the
        // other instances running on the shared port when the first one's
        // file was missing, serving the old code.
        //
        // The parents first, through the server's own --stop where there is a
        // pid file, so each takes its own pool down in order.
        for ( $i = 0; $i < $this->instances(); $i++ )
            if ( $this->parentID( $i ) )
                $this->control( '--stop', $i );
        foreach ( $this->topLevelIDs( $pids ) as $pid )
            $this->signal( $pid, $signal );

        $timeout = (float)$this->setting( 'ControlSettings', 'StopTimeout', 15 );
        if ( $timeout <= 0 )
            $timeout = 15;
        $deadline = microtime( true ) + $timeout;
        $settle = microtime( true ) + min( 3, $timeout / 2 );
        $everyone = false;
        while ( microtime( true ) < $deadline )
        {
            usleep( (int)( self::POLL_INTERVAL * 1000000 ) );
            $left = $this->processIDs();
            if ( !$left )
            {
                $this->removePidFiles();
                return $this->portsFreeResult( 'stopped' );
            }
            // A server that has not taken its pool down by now is not going
            // to do it in order: every process is asked directly.
            if ( !$everyone && microtime( true ) >= $settle )
            {
                foreach ( $left as $pid )
                    $this->signal( $pid, $signal );
                $everyone = true;
            }
        }

        // Asked and still there after StopTimeout -- a parent blocked in the
        // kernel acts on no signal it can catch (2026-10-07: futex_do_wait,
        // port held, connections queued and never accepted). SIGKILL.
        $left = $this->processIDs();
        $killed = $this->killProcesses( $left );
        $this->removePidFiles();
        if ( $killed['left'] )
            return $this->result( false, count( $left ) . ' process(es) did not stop within ' . $timeout . 's, and '
                . count( $killed['left'] ) . ' survived SIGKILL: ' . implode( ', ', $killed['left'] ), $this->status() );

        return $this->portsFreeResult( 'stopped; ' . count( $left ) . ' process(es) did not end within '
            . $timeout . 's and were killed (' . implode( ', ', $left ) . ')' );
    }

    /**
     * The processes among $pids whose parent is not among them: the servers,
     * and whatever a server left behind when it ended.
     *
     * @param array $pids
     * @return array
     */
    protected function topLevelIDs( array $pids )
    {
        $set = array_flip( $pids );
        $top = array();
        foreach ( $this->processTable() as $proc )
            if ( isset( $set[$proc['pid']] ) && !isset( $set[$proc['ppid']] ) )
                $top[] = $proc['pid'];
        return $top;
    }

    /**
     * SIGKILL to each of $pids, and to any process of this installation that
     * appears meanwhile (a worker forked in the last instant), until none is
     * left or five seconds have passed.
     *
     * @param array $pids
     * @return array( 'left' => pids still there )
     */
    protected function killProcesses( array $pids )
    {
        $signal = defined( 'SIGKILL' ) ? SIGKILL : 9;
        $deadline = microtime( true ) + 5;
        $left = $pids;
        while ( $left )
        {
            foreach ( $left as $pid )
                $this->signal( $pid, $signal );
            usleep( (int)( self::POLL_INTERVAL * 1000000 ) );
            $left = $this->processIDs();
            if ( microtime( true ) >= $deadline )
                break;
        }
        return array( 'left' => $left );
    }

    /**
     * A stop's result once this installation's processes are gone: true,
     * unless something else still listens on one of its ports (which a
     * start would then fail on), named in the message.
     *
     * @param string $message
     * @return array
     */
    protected function portsFreeResult( $message )
    {
        // The kernel closes a killed process's listeners as it goes; give the
        // socket table a moment to agree.
        $deadline = microtime( true ) + 3;
        while ( ( $held = $this->listeningPorts() ) && microtime( true ) < $deadline )
            usleep( (int)( self::POLL_INTERVAL * 1000000 ) );
        if ( !$held )
            return $this->result( true, $message );

        $who = array();
        foreach ( $this->portHolders( $held ) as $port => $pids )
            $who[] = 'port ' . $port . ( $pids ? ' by ' . implode( ', ', array_map( array( $this, 'describeProcess' ), $pids ) ) : '' );
        return $this->result( false, $message . ', but ' . ( $who ? implode( '; ', $who ) : 'port ' . implode( ', ', $held ) )
            . ' is still held by a process that is not this installation\'s server', $this->status() );
    }

    /**
     * "pid (command)", the command shortened, for a message.
     *
     * @param int $pid
     * @return string
     */
    public function describeProcess( $pid )
    {
        $cmd = trim( str_replace( "\0", ' ', (string)@file_get_contents( '/proc/' . (int)$pid . '/cmdline' ) ) );
        if ( strlen( $cmd ) > 60 )
            $cmd = substr( $cmd, 0, 57 ) . '...';
        return (int)$pid . ( $cmd !== '' ? ' (' . $cmd . ')' : '' );
    }

    /**
     * The listening TCP sockets on this machine, port => list of
     * array( inode, queued ), queued being the connections waiting in the
     * accept queue (ss's Recv-Q). From /proc/net; empty elsewhere.
     *
     * @return array
     */
    public function listenSockets()
    {
        $sockets = array();
        foreach ( array( '/proc/net/tcp', '/proc/net/tcp6' ) as $file )
        {
            if ( !is_readable( $file ) )
                continue;
            foreach ( array_slice( file( $file, FILE_IGNORE_NEW_LINES ) ?: array(), 1 ) as $row )
            {
                $cols = preg_split( '/\s+/', trim( $row ) );
                if ( ( $cols[3] ?? '' ) !== '0A' || strpos( $cols[1], ':' ) === false )
                    continue;
                $port = hexdec( substr( $cols[1], strrpos( $cols[1], ':' ) + 1 ) );
                $queued = strpos( (string)( $cols[4] ?? '' ), ':' ) !== false ? hexdec( substr( $cols[4], strpos( $cols[4], ':' ) + 1 ) ) : 0;
                $sockets[$port][] = array( 'inode' => (int)( $cols[9] ?? 0 ), 'queued' => (int)$queued );
            }
        }
        return $sockets;
    }

    /**
     * Which processes hold a listening socket on each of $ports: port => pids.
     * Reads every process's descriptors, so as root it sees them all.
     *
     * @param array $ports
     * @return array
     */
    public function portHolders( array $ports )
    {
        $sockets = $this->listenSockets();
        $inodes = array();
        foreach ( $ports as $port )
            foreach ( $sockets[(int)$port] ?? array() as $socket )
                if ( $socket['inode'] > 0 )
                    $inodes['socket:[' . $socket['inode'] . ']'] = (int)$port;
        $holders = array();
        foreach ( $ports as $port )
            $holders[(int)$port] = array();
        if ( !$inodes )
            return $holders;
        foreach ( glob( '/proc/[0-9]*/fd/*' ) ?: array() as $fd )
        {
            $target = @readlink( $fd );
            if ( $target !== false && isset( $inodes[$target] ) )
            {
                $pid = (int)substr( $fd, 6 );
                $port = $inodes[$target];
                if ( !in_array( $pid, $holders[$port], true ) )
                    $holders[$port][] = $pid;
            }
        }
        return $holders;
    }

    /**
     * The ports this server is configured to listen on.
     *
     * @return array
     */
    public function configuredPorts()
    {
        $ports = array( (int)$this->setting( 'ServerSettings', 'Port', 8088 ) );
        if ( $this->httpsEnabled() )
            $ports[] = (int)$this->setting( 'ServerSettings', 'HTTPSPort', 8080 );
        return $ports;
    }

    /**
     * How long a restart waits for the new server to answer an HTTP request,
     * in seconds: [ControlSettings] StartTimeout, 120 when it is not set or not
     * a whole number, at least 5 (one answers() attempt) and at most 3600.
     *
     * @return int
     */
    public function startTimeout()
    {
        $value = trim( (string)$this->setting( 'ControlSettings', 'StartTimeout', '' ) );
        if ( !preg_match( '/^\+?\d+$/', $value ) )
            return 120;
        return max( 5, min( 3600, (int)$value ) );
    }

    /**
     * Whether the server takes a connection and answers an HTTP request on
     * its port -- a status line, whatever the status. Listening is not
     * enough: a server blocked in the kernel keeps its port bound, and the
     * kernel goes on queueing connections that nobody accepts.
     *
     * Plain HTTP on Port; TLS on HTTPSPort when HTTPS is on and the plain
     * port is not served.
     *
     * @param float $timeout seconds for the connection and the answer
     * @return bool
     */
    public function answers( $timeout = 5.0 )
    {
        $host = $this->bindHost();
        if ( $host === '' || $host === '0.0.0.0' || $host === '*' )
            $host = '127.0.0.1';
        elseif ( $host === '::' || $host === '[::]' )
            $host = '[::1]';
        elseif ( strpos( $host, ':' ) !== false && $host[0] !== '[' )
            $host = '[' . $host . ']';

        $port = (int)$this->setting( 'ServerSettings', 'Port', 8088 );
        $scheme = 'tcp';
        $context = stream_context_create();
        if ( $port <= 0 && $this->httpsEnabled() )
        {
            $port = (int)$this->setting( 'ServerSettings', 'HTTPSPort', 8080 );
            $scheme = 'tls';
            $context = stream_context_create( array( 'ssl' => array( 'verify_peer' => false, 'verify_peer_name' => false ) ) );
        }
        $socket = @stream_socket_client( $scheme . '://' . $host . ':' . $port, $errno, $errstr, $timeout,
                                         STREAM_CLIENT_CONNECT, $context );
        if ( !$socket )
            return false;
        stream_set_timeout( $socket, (int)ceil( $timeout ) );
        @fwrite( $socket, "GET /Q/health HTTP/1.1\r\nHost: " . trim( $host, '[]' ) . "\r\nConnection: close\r\n\r\n" );
        $line = @fgets( $socket );
        fclose( $socket );
        return (bool)preg_match( '#^HTTP/\d(?:\.\d)?\s+\d{3}#', (string)$line );
    }

    /**
     * Ask a running server to re-exec, keeping the listening socket.
     *
     * Falls back to a restart when the server is not running, so the verb
     * does something sensible either way.
     *
     * @return array
     */
    public function graceful()
    {
        // A re-exec opens the archive again, so it is brought up to date first,
        // as for a restart: a reload after a kernel change otherwise reloaded
        // into the same old archive. Checked while nothing has been touched.
        if ( $this->isRunning() )
        {
            $ready = $this->ensureEngineArchive();
            if ( $ready !== true )
                return $this->result( false, $ready . ' -- the running server was left as it is', $this->status() );
        }

        $instances = $this->instances();
        if ( $instances > 1 )
        {
            // One at a time: the others keep answering on the shared port, so
            // a rolling reload never leaves the port unanswered.
            if ( count( $this->parentIDs() ) < $instances )
                return $this->restart();
            for ( $i = 0; $i < $instances; $i++ )
            {
                $one = $this->gracefulInstance( $i );
                if ( !$one['ok'] )
                    return $one;
            }
            return $this->result( true, 'reloaded ' . $instances . ' instances, one at a time', $this->status() );
        }
        return $this->gracefulInstance( 0 );
    }

    /**
     * Reload one instance (see graceful()).
     *
     * @param int $instance
     * @return array
     */
    protected function gracefulInstance( $instance )
    {
        $parent = $this->parentID( $instance );
        if ( !$parent )
            return $this->restart();

        // What the workers are before the reload, so we can tell afterwards
        // whether one actually happened.
        //
        // Waiting for the ports to come back cannot tell us that. A re-exec
        // keeps the listening socket open across it -- that is the whole point
        // of the verb -- so from out here the ports never go away, the very
        // first poll succeeds, and the reload is reported as done whether or
        // not anything happened. It reported success for a complete no-op:
        // parent and every worker carried on with the code they were already
        // running, while the operator believed the new code was live.
        //
        // The parent keeps its pid across a re-exec, because that is what exec
        // does, so the parent is no use as a witness either. The workers are:
        // the re-executed parent forks a fresh set, so a changed set of
        // children is the one observable fact that means it really happened.
        $before = $this->childIDs( $parent );

        $this->control( '--reload', $instance );

        $deadline = microtime( true ) + 20;
        while ( microtime( true ) < $deadline )
        {
            usleep( (int)( self::POLL_INTERVAL * 1000000 ) );

            $after = $this->childIDs( $parent );

            // A reload is finished when the old workers are gone, new ones are
            // up, and the ports are answering again. Requiring all three stops
            // us reporting success while it is still half-way through.
            if ( $after && !array_intersect( $before, $after )
                 && $this->listeningPorts() )
            {
                return $this->result( true, 'reloaded' . ( $this->engineNote !== '' ? ' (' . $this->engineNote . ')' : '' ), $this->status() );
            }
        }

        // It did not come back. Leaving a half-reloaded server behind is
        // worse than the reload having failed, so put it back on its feet.
        $this->kill();
        $started = $this->start();
        return $this->result( $started['ok'],
            'reload did not come back; restarted instead', $started['data'] );
    }

    /**
     * Stop, then start.
     *
     * @return array
     */
    /**
     * Rebuild the engine archive unless it carries exactly the engine files on
     * disk (expPhar::check()), or always after forceEngineRebuild().
     *
     * Safe to call with the server running: the running processes loaded
     * their classes long ago, and the new archive is only read at the next
     * start.
     *
     * @return true|string true when the archive is current (or not used),
     *         otherwise why it could not be made so
     */
    protected function ensureEngineArchive()
    {
        $enginePhar = $this->enginePhar();
        if ( $enginePhar === '' || !file_exists( $enginePhar ) || !class_exists( 'expPhar' ) )
            return true;   // start() reports a missing archive itself

        // Decided by what the archive carries -- the set of files, and each
        // one's size, time and (when the time moved) contents, recorded beside
        // it when it was built -- not by whether anything on disk is newer than
        // the archive. That missed a file removed, and a file put in place with
        // an older time (rsync -a, cp -p, an unpacked release), and rebuilt for
        // a checkout that only rewrote the same bytes.
        $check = expPhar::check( $enginePhar );
        if ( $check['current'] && !$this->forceEngineRebuild )
        {
            if ( $this->engineNote === '' )
                $this->engineNote = 'engine.phar is current, not rebuilt';
            return true;
        }
        $why = $this->forceEngineRebuild ? 'asked to rebuild' : $check['reason'];

        $out = array(); $code = 0;
        @exec( escapeshellarg( PHP_BINARY ) . ' -d phar.readonly=0 '
            . escapeshellarg( $this->absolute( 'bin/php/phar.php' ) )
            . ' build --force --json --allow-root-user --output=' . escapeshellarg( $enginePhar ) . ' 2>&1', $out, $code );
        $built = null;
        foreach ( array_reverse( $out ) as $line )
            if ( ( $line = trim( $line ) ) !== '' && $line[0] === '{' && is_array( $built = json_decode( $line, true ) ) )
                break;
        clearstatcache();
        if ( $code !== 0 || !is_array( $built ) || empty( $built['ok'] ) || !expPhar::check( $enginePhar )['current'] )
        {
            if ( !empty( $built['data']['unparsable'] ) )
                $detail = count( $built['data']['unparsable'] ) . ' file(s) do not parse: '
                        . implode( ', ', $built['data']['unparsable'] ) . ' (php -l names the line)';
            else
                $detail = is_array( $built ) && isset( $built['message'] ) ? $built['message']
                        : trim( implode( ' ', array_slice( $out, -3 ) ) );
            return 'the engine archive needs rebuilding (' . $why . ') and could not be rebuilt: ' . $detail
                . '. Nothing was written and the archive already there was kept;'
                . ' fix that and restart again, or set EnginePhar=disabled';
        }

        $this->forceEngineRebuild = false;
        $this->engineRebuilt = max( 1, count( $check['changed'] ) + count( $check['added'] ) + count( $check['removed'] ) );
        $this->engineNote = 'engine.phar rebuilt: ' . $why;
        return true;
    }

    /**
     * Rebuild the engine archive at the next start, restart or graceful
     * reload even when it is current (exp:velocity restart --rebuild-phar).
     *
     * @return void
     */
    public function forceEngineRebuild()
    {
        $this->forceEngineRebuild = true;
    }

    /** Whether the next start rebuilds the engine archive whatever it carries. */
    protected $forceEngineRebuild = false;

    /** What the last start did about the engine archive, for its result line. */
    protected $engineNote = '';

    public function restart()
    {
        $start = microtime( true );
        $result = $this->restartUnaudited();
        // Audit (doc/eng-us/bc/6.0/audit.md, system.velocity.deploy, verb restart)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'system.velocity.deploy', function () use ( $result, $start ) {
                $ok = is_array( $result ) && !empty( $result['ok'] );
                return array( 'object' => array( 'type' => 'velocity', 'id' => 'restart' ), 'verb' => 'restart',
                              'result' => $ok ? 'success' : 'failed', 'reason' => $ok ? null : 'error',
                              'after' => array( 'message' => is_array( $result ) && isset( $result['message'] ) ? (string)$result['message'] : null,
                                                'ms' => (int)round( ( microtime( true ) - $start ) * 1000 ) ) );
            } );
        return $result;
    }

    /**
     * restart() without its audit record.
     *
     * @return array
     */
    protected function restartUnaudited()
    {
        // Everything that can refuse a start is checked while the running
        // server is still up. This stopped first and rebuilt the engine
        // archive afterwards, so a rebuild that failed left no server at all
        // (2026-09-24: about a minute of "can't connect" on the demonstration server).
        $ready = $this->ensureEngineArchive();
        if ( $ready !== true )
            return $this->result( false, $ready . ' -- the running server was left as it is', $this->status() );

        // Every process of this installation, found by what it runs and where
        // its output goes rather than by the pid files alone. A restart that
        // was interrupted half-way (a caller's timeout, 2026-10-07) can leave
        // instances running with no pid file; this run finds and ends them.
        $before = $this->processIDs();
        $stopped = $this->stop();
        if ( !$stopped['ok'] )
            return $this->result( false, 'could not stop: ' . $stopped['message'] . ' -- nothing was started', $this->status() );

        $started = $this->start();
        if ( !$started['ok'] )
            return $started;

        // A restart is done when a new server answers, not when a command
        // has been run: it reported the old process's status as running
        // while that process accepted nothing.
        $parents = $this->parentIDs();
        $old = array_values( array_intersect( $parents, $before ) );
        if ( $old )
            return $this->result( false, 'restarted, but parent ' . implode( ', ', $old ) . ' is from before the restart', $this->status() );
        if ( count( $parents ) < $this->instances() )
            return $this->result( false, 'restarted, but only ' . count( $parents ) . ' of ' . $this->instances()
                . ' instances are up; see ' . $this->logFile(), $this->status() );
        // A new parent binds its ports before its warm-up and takes the first
        // request after it, so the wait covers the warm-up: StartTimeout. It was
        // 30 seconds, fixed, and a warm-up that needs longer (four instances of
        // 148 workers each, warming up at once against a database across the
        // network: about 100 seconds, 2026-12-25) failed every restart and every
        // deploy, although the server came up a minute later. The wait ends
        // early when no new parent is left to wait for.
        $timeout = $this->startTimeout();
        $deadline = microtime( true ) + $timeout;
        while ( !( $answers = $this->answers() ) && microtime( true ) < $deadline && $this->parentIDs() )
            usleep( (int)( self::POLL_INTERVAL * 2 * 1000000 ) );
        if ( !$answers )
            return $this->result( false, 'restarted (parent ' . implode( ', ', $parents ) . '), but port '
                . (int)$this->setting( 'ServerSettings', 'Port', 8088 ) . ' does not answer an HTTP request'
                . ( $this->parentIDs() ? ' within ' . $timeout . ' seconds ([ControlSettings] StartTimeout)' : ' (no parent is left)' )
                . '; see ' . $this->logFile(), $this->status() );

        return $this->result( true, ( $before ? '' : 'was not running; ' ) . $started['message']
            . ( strpos( $stopped['message'], 'killed' ) !== false ? ' (' . $stopped['message'] . ')' : '' )
            . '; new parent ' . implode( ', ', $parents ) . ' answers', $started['data'] );
    }

    /**
     * Stop without asking.
     *
     * For when a worker is wedged and will not answer a polite signal.
     *
     * @return array
     */
    public function kill()
    {
        $pids = $this->processIDs();
        if ( !$pids )
        {
            $this->removePidFiles();
            return $this->portsFreeResult( 'not running' );
        }

        $killed = $this->killProcesses( $pids );
        $this->removePidFiles();

        if ( $killed['left'] )
            return $this->result( false, count( $killed['left'] ) . ' process(es) survived SIGKILL: '
                                  . implode( ', ', $killed['left'] ), $this->status() );

        return $this->portsFreeResult( 'killed ' . count( $pids ) . ' process(es)' );
    }

    /**
     * Add globals to keep for this run (--keep-global), after the defaults and
     * the settings.
     *
     * @param array|string $names names, or a comma-separated list
     */
    public function appendKeepGlobals( $names )
    {
        foreach ( (array)$names as $list )
            foreach ( explode( ',', (string)$list ) as $name )
                if ( ( $name = trim( $name ) ) !== '' )
                    $this->extraKeepGlobals[] = $name;
    }

    /**
     * Whether files reached through a link that leads out of the document
     * root are served ([ServerSettings] FollowSymlinks). The qbix and php
     * engines refuse them otherwise; Caddy always follows.
     *
     * @return bool
     */
    public function followsSymlinks()
    {
        return in_array( $this->setting( 'ServerSettings', 'FollowSymlinks', 'disabled' ), array( 'enabled', 'true' ), true );
    }

    /**
     * The globals the server keeps between requests: the kernel's defaults,
     * then [ApplicationSettings] KeepGlobals[], then --keep-global -- each
     * appended, never replacing, and each name once, in that order.
     *
     * @return array
     */
    public function keepGlobals()
    {
        $defaults = strtolower( trim( (string)$this->setting( 'ApplicationSettings', 'KeepGlobalsDefaults', 'enabled' ) ) );
        $list = in_array( $defaults, array( 'disabled', 'false', 'no', '0' ), true ) ? array() : self::DEFAULT_KEEP_GLOBALS;
        $configured = $this->setting( 'ApplicationSettings', 'KeepGlobals', array() );
        $list = array_merge( $list, is_array( $configured ) ? $configured : array(), $this->extraKeepGlobals );

        $seen = array();
        $out = array();
        foreach ( $list as $name )
        {
            $name = trim( (string)$name );
            // Global names only: the list goes onto a command line and into
            // the server's snapshot rules.
            if ( $name === '' || isset( $seen[$name] ) || !preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $name ) )
                continue;
            $seen[$name] = true;
            $out[] = $name;
        }
        return $out;
    }

    /**
     * A [LayoutSettings] value, for expVelocityConfigLayout.
     *
     * @param string $variable
     * @param mixed $default
     * @return mixed
     */
    public function layoutSetting( $variable, $default = null )
    {
        return $this->setting( 'LayoutSettings', $variable, $default );
    }

    /**
     * An absolute path, a relative one resolved against the installation root.
     *
     * @param string $path
     * @return string
     */
    public function absolutePath( $path )
    {
        return $this->absolute( $path );
    }

    /**
     * The configuration tree for this installation (Debian Apache style).
     *
     * @return expVelocityConfigLayout
     */
    public function layout()
    {
        if ( !class_exists( 'expVelocityConfigLayout', false ) )
            require_once __DIR__ . '/expvelocityconfiglayout.php';
        return new expVelocityConfigLayout( $this );
    }

    /**
     * Every file and directory the server uses, in one place: what
     * `exp:velocity layout` lists and what the site's metadata records.
     *
     * @return array name => path (null where not in use)
     */
    public function assets()
    {
        $layout = $this->layout();
        $confDir = $layout->confDir();
        return array(
            'confDir'        => $confDir,
            'siteFile'       => $layout->siteFile( true ),
            'metadata'       => $confDir !== null ? $layout->metadataFile() : null,
            'legacyConfig'   => $this->absolute( 'var/tmp/velocity-server.json' ),
            'pidFile'        => $this->pidFile(),
            'serverLog'      => $this->logFile(),
            'accessErrorLogs'=> $this->absolute( $this->setting( 'LogSettings', 'Dir', 'var/vc/qbix/log' ) ),
            'responseCache'  => $this->cacheDirectory(),
            'cacheMarker'    => $this->cacheDirectory() . '/.generation',
            'precompress'    => $this->absolute( 'var/tmp/precompress' ),
            'compatPrewarm'  => sys_get_temp_dir() . '/qbixserver-compat',
            'certificate'    => $this->httpsEnabled() ? $this->absolute( $this->setting( 'HTTPSSettings', 'Certificate', '' ) ) : null,
            'certificateKey' => $this->httpsEnabled() ? $this->absolute( $this->setting( 'HTTPSSettings', 'Key', '' ) ) : null,
            'warmup'         => $this->absolute( 'bin/php/velocity-warmup.php' ),
            'engineScript'   => $this->scriptPath(),
            'engineArchive'  => $this->enginePhar() !== '' ? $this->enginePhar() : null,
        );
    }

    /**
     * Bring the configuration tree up to date now, without starting anything:
     * what start() does first, for `exp:velocity layout migrate`.
     *
     * @return array result
     */
    public function migrateLayout()
    {
        $config = $this->writeServerConfig();
        if ( $config === false )
            return $this->result( false, 'could not write the server configuration' );
        $applied = $this->layout()->apply(
            (array)json_decode( (string)file_get_contents( $config ), true ),
            array( 'http' => (int)$this->setting( 'ServerSettings', 'Port', 8088 ),
                   'https' => $this->httpsEnabled() ? (int)$this->setting( 'ServerSettings', 'HTTPSPort', 8080 ) : null ) );
        $this->logLayout( $applied );
        return $this->result( !empty( $applied['ok'] ), $applied['message'], $applied );
    }

    /**
     * Append what the configuration tree did to its log. The server's own log
     * is truncated on every start, so this one is kept apart and appended to:
     * a migration is exactly what should still be readable later.
     *
     * @param array $applied expVelocityConfigLayout::apply()'s result
     */
    protected function logLayout( array $applied )
    {
        $file = $this->absolute( $this->setting( 'LogSettings', 'Dir', 'var/vc/qbix/log' ) ) . '/velocity-layout.log';
        if ( !is_dir( dirname( $file ) ) )
            eZDir::mkdir( dirname( $file ), false, true );
        $lines = array();
        foreach ( (array)( $applied['actions'] ?? array() ) as $action )
            $lines[] = date( 'c' ) . '  ' . $action;
        $lines[] = date( 'c' ) . '  ' . ( !empty( $applied['ok'] ) ? 'using ' : 'not using the tree: ' ) . $applied['message'];
        @file_put_contents( $file, implode( "\n", $lines ) . "\n", FILE_APPEND );
    }

    /**
     * Where the response cache lives. Under var/, so it is cleared with
     * everything else; left to itself the server puts it beside the
     * installation, in files/cache/reverse of the directory above the root.
     *
     * @return string
     */
    public function cacheDirectory()
    {
        $dir = trim( (string)$this->cacheSetting( 'Dir', null, '' ) );
        return $this->absolute( $dir !== '' ? $dir : 'var/cache/qbix-reverse' );
    }

    /**
     * Invalidate every page the server has cached, now.
     *
     * The response cache revalidates against what the kernel says about a
     * page, and the kernel judges by content: a template or stylesheet changed
     * on disk moves nothing it looks at, so pages rendered from the old one
     * were served until they aged out. This touches the cache's generation
     * marker, which the server reads at most once a second; every entry
     * stored before it -- on disk and in the server's APCu -- is a miss from
     * then on. Nothing is deleted here and the server need not be running;
     * stale files are removed as they are next looked up.
     *
     * @return array result
     */
    public function clearCache()
    {
        $dir = $this->cacheDirectory();
        $marker = $dir . '/.generation';

        // With the HTTP cache on, the server's generation marker is the HTTP
        // cache's state file (see Q.web.cache.generationFile above): a new
        // generation there clears both.
        if ( class_exists( 'ezpHttpCacheListener' )
             && eZINI::instance( 'httpcache.ini' )->variable( 'HttpCacheSettings', 'Enabled' ) === 'enabled' )
        {
            ezpHttpCacheListener::purgeAll();
        }

        // The engine does this itself now (Q_WebServer_Ctl::clearCache(), also
        // `qbixctl`'s cache:clear); asked first, so both stay one behaviour.
        if ( $this->engineCtl() )
        {
            list( $ok, $message ) = Q_WebServer_Ctl::clearCache( $dir );
            return $this->result( $ok, $ok ? 'response cache cleared (every page stored before now is re-rendered on its next request)' : $message,
                                  array( 'marker' => $marker ) );
        }

        if ( !is_dir( $dir ) && !@mkdir( $dir, eZDir::dirMode( 0750 ), true ) )
            return $this->result( false, 'cache directory does not exist and could not be created: ' . $dir );
        if ( !@touch( $marker ) )
            return $this->result( false, 'could not touch ' . $marker );

        return $this->result( true, 'response cache cleared (every page stored before now is re-rendered on its next request)',
                              array( 'marker' => $marker ) );
    }

    /**
     * Load the engine's control class (qbixctl's built-ins) when the engine
     * in use ships it. False with an older engine: callers keep their own
     * implementation then.
     *
     * @return bool
     */
    public function engineCtl()
    {
        if ( class_exists( 'Q_WebServer_Ctl', false ) )
            return true;
        $src = $this->engineDir() . '/src';
        foreach ( array( 'Q/Console.php', 'Q/WebServer/Layout.php', 'Q/WebServer/Ctl.php' ) as $file )
        {
            if ( !is_file( "$src/$file" ) )
                return false;
        }
        if ( !class_exists( 'Q_Config', false ) && is_file( "$src/Q.php" ) && !class_exists( 'Q', false ) )
        {
            // The engine's Q.php defines Q_Config, which Ctl reads; loaded
            // only when nothing of the engine is loaded yet.
            require_once "$src/Q.php";
        }
        require_once "$src/Q/Console.php";
        require_once "$src/Q/WebServer/Layout.php";
        require_once "$src/Q/WebServer/Ctl.php";
        Q_WebServer_Ctl::$sourceDir = $this->engineDir();
        return class_exists( 'Q_WebServer_Ctl', false );
    }

    /**
     * Run the engine's qbixctl with this installation's configuration:
     * `exp:velocity ctl -S`, `ctl status`, `ctl ensite NAME` ...
     *
     * @param array $args qbixctl arguments
     * @return int exit code
     */
    public function ctl( array $args )
    {
        // sbin/qbixctl.php from Exponential Velocity 0.0.4.41, qbixctl.php before.
        $ctl = $this->engineFile( 'sbin/qbixctl.php', 'qbixctl.php' );
        if ( !is_file( $ctl ) )
        {
            fwrite( STDERR, "this engine has no qbixctl.php ($ctl)\n" );
            return 1;
        }
        $layout = $this->layout();
        $confDir = $layout->confDir();
        $fixed = array( '--pid=' . $this->pidFile() );
        if ( $confDir !== null && is_file( (string)$layout->siteFile( true ) ) )
        {
            $fixed[] = '--conf-dir=' . $confDir;
            $fixed[] = '--config=' . $layout->siteFile( true );
        }
        $command = implode( ' ', array_map( 'escapeshellarg', array_merge( array( PHP_BINARY, $ctl ), $args, $fixed ) ) );
        passthru( $command, $code );
        return (int)$code;
    }

    /**
     * What the server is doing.
     *
     * @param bool $probe false: without the health check, which sends the server a request (and waits for it, up
     *        to twice five seconds when it is busy) and reads the kernel state of every process: 'answering' is
     *        then null, 'problems' empty and 'state' "running" for processes that exist. For a page that only shows
     *        the processes (Setup > System information, answered by that same server).
     * @return array
     */
    public function status( $probe = true )
    {
        $pids = $this->processIDs();
        $ports = $this->listeningPorts();
        if ( !$probe )
            $health = array( 'answering' => $pids ? null : false, 'problems' => array() );
        else
            $health = $pids ? $this->health( $pids ) : array( 'answering' => false, 'problems' => array() );

        return array(
            // Processes of this installation exist. Whether they make a
            // server is 'state': running only when it answers a request.
            'running'   => $pids ? true : false,
            'state'     => !$pids ? 'stopped' : ( $health['answering'] || $health['answering'] === null ? 'running' : 'not answering' ),
            'answering' => $health['answering'],
            'problems'  => $health['problems'],
            'parent'    => $this->parentID(),
            'instances' => $this->instances(),
            'parents'   => array_values( $this->parentIDs() ),
            'processes' => count( $pids ),
            'pids'      => $pids,
            'listening' => $ports,
            'https'     => $this->httpsEnabled(),
            // Which engine the running server was started with. Worth stating
            // here because it cannot be told apart from the outside: an
            // archive that failed to load and a run from the files on disk
            // look exactly the same until something behaves oddly.
            'engine'    => ( $this->enginePhar() === '' ) ? 'files on disk' : $this->enginePhar(),
            'script'    => $this->scriptPath(),
            'log'       => $this->logFile(),
            'pidFile'   => $this->pidFile(),
        );
    }

    /**
     * The priority the server runs at: [ServerSettings] Nice, -20 to 19, or
     * null for "inherit" (whatever the caller runs at, the old behavior).
     *
     * @return int|null
     */
    public function niceSetting()
    {
        $value = strtolower( trim( (string)$this->setting( 'ServerSettings', 'Nice', '5' ) ) );
        if ( $value === '' || $value === 'inherit' || !preg_match( '/^[+-]?\d+$/', $value ) )
            return null;
        return max( -20, min( 19, (int)$value ) );
    }

    /**
     * The "nice -n <step> " a start puts before the server's command, every
     * engine alike, so it runs at niceSetting() and not at the caller's value.
     *
     * @return string
     */
    protected function startNicePrefix()
    {
        $target = $this->niceSetting();
        return self::nicePrefix( $target, self::niceOf( getmypid() ),
                                 $target === null ? false : $this->findExecutable( 'nice' ) );
    }

    /**
     * A process's nice value, from /proc; null when it cannot be read.
     *
     * @param int $pid
     * @return int|null
     */
    public static function niceOf( $pid )
    {
        $stat = (string)@file_get_contents( '/proc/' . (int)$pid . '/stat' );
        $end = strrpos( $stat, ')' );
        if ( $end === false )
            return null;
        // After "pid (comm) ": state is field 3, nice field 19.
        $fields = preg_split( '/\s+/', trim( substr( $stat, $end + 1 ) ) );
        return isset( $fields[16] ) && is_numeric( $fields[16] ) ? (int)$fields[16] : null;
    }

    /**
     * The "nice -n <step> " that takes a command from $current to $target;
     * empty when nothing is to change or it cannot be done. Pure.
     *
     * @param int|null $target
     * @param int|null $current
     * @param string|false $niceBinary
     * @return string
     */
    public static function nicePrefix( $target, $current, $niceBinary )
    {
        if ( $target === null || $niceBinary === false || $niceBinary === '' )
            return '';
        $step = (int)$target - (int)( $current === null ? 0 : $current );
        if ( $step === 0 )
            return '';
        return escapeshellarg( $niceBinary ) . ' -n ' . $step . ' ';
    }

    /**
     * Parents running at another priority than [ServerSettings] Nice, as
     * problems for status. Pure apart from reading /proc through $niceOf.
     *
     * @param array $parents pids
     * @param int|null $target
     * @param callable $niceOf pid => int|null
     * @return array
     */
    public static function niceProblems( array $parents, $target, $niceOf )
    {
        $problems = array();
        if ( $target === null )
            return $problems;
        foreach ( $parents as $parent )
        {
            $nice = call_user_func( $niceOf, $parent );
            if ( $nice !== null && $nice !== (int)$target )
                $problems[] = 'parent ' . $parent . ' runs at nice ' . $nice . ', not [ServerSettings] Nice=' . (int)$target
                    . ' (started from a caller at another priority?) -- exp:velocity restart applies the setting';
        }
        return $problems;
    }

    /**
     * Whether the running processes make a working server, and what is wrong
     * when they do not: an instance without its parent, processes whose
     * server has gone (and which ports they hold), connections queued that
     * nobody accepts, a parent blocked in the kernel.
     *
     * @param array $pids processIDs()
     * @return array( 'answering' => bool, 'problems' => list of strings )
     */
    public function health( array $pids )
    {
        // Asked twice before it counts as not answering: one probe can meet a
        // moment of heavy load, and with several instances each lands on one.
        $answering = $this->answers() || $this->answers();
        $problems = array();

        $parents = $this->parentIDs();
        for ( $i = 0; $i < $this->instances(); $i++ )
            if ( !isset( $parents[$i] ) )
                $problems[] = ( $this->instances() > 1 ? 'instance ' . $i . ' has' : 'has' ) . ' no running parent'
                    . ' (' . $this->relativePath( $this->pidFile( $i ) ) . ' is missing or names a process that is gone)';

        $problems = array_merge( $problems, self::niceProblems( array_values( $parents ), $this->niceSetting(),
                                                                array( __CLASS__, 'niceOf' ) ) );

        $ports = $this->configuredPorts();
        $holders = $this->portHolders( $ports );
        $orphans = array_values( array_diff( $this->topLevelIDs( $pids ), $parents ) );
        if ( $orphans )
        {
            $holding = array();
            foreach ( $holders as $port => $who )
                if ( array_intersect( $who, $orphans ) )
                    $holding[] = $port;
            $problems[] = count( $orphans ) . ' process(es) of this installation without a running server: '
                . implode( ', ', $orphans ) . ( $holding ? ', holding port ' . implode( ', ', $holding ) : '' )
                . ' -- exp:velocity restart ends them';
        }

        if ( !$answering )
        {
            $sockets = $this->listenSockets();
            foreach ( $ports as $port )
            {
                $queued = 0;
                foreach ( $sockets[$port] ?? array() as $socket )
                    $queued += $socket['queued'];
                if ( !isset( $sockets[$port] ) )
                    $problems[] = 'nothing listens on port ' . $port;
                elseif ( $queued > 0 )
                    $problems[] = $queued . ' connection(s) queued on port ' . $port . ' and not accepted';
            }
            foreach ( $parents as $parent )
            {
                $wchan = trim( (string)@file_get_contents( '/proc/' . $parent . '/wchan' ) );
                if ( strpos( $wchan, 'futex' ) !== false )
                    $problems[] = 'parent ' . $parent . ' is blocked in the kernel (' . $wchan . '); it acts on no signal'
                        . ' but SIGKILL -- exp:velocity restart ends it';
            }
            $problems[] = 'does not answer an HTTP request on port ' . (int)$this->setting( 'ServerSettings', 'Port', 8088 );
        }

        return array( 'answering' => $answering, 'problems' => $problems );
    }

    // ── Internals ────────────────────────────────────────────────────────

    /**
     * An executable's absolute path, from PATH and then the usual system
     * directories, so an empty PATH does not hide it.
     *
     * @param string $name
     * @return string|false
     */
    protected function findExecutable( $name )
    {
        $dirs = array_merge( explode( PATH_SEPARATOR, (string)getenv( 'PATH' ) ),
                             explode( PATH_SEPARATOR, self::DEFAULT_PATH ) );
        foreach ( array_unique( array_filter( $dirs ) ) as $dir )
        {
            $candidate = rtrim( $dir, '/' ) . '/' . $name;
            if ( is_file( $candidate ) && is_executable( $candidate ) )
                return $candidate;
        }
        return false;
    }

    /**
     * Run the server script with one of its own control options.
     *
     * The server implements --stop and --reload itself, against the pid file
     * it wrote. Those are the supported ways to ask it to do something, and
     * they do it in the order it expects. Signalling the parent directly is a
     * guess about its internals: SIGHUP, the obvious guess for a reload, took
     * the worker pool down and left the parent alive holding no ports.
     *
     * @param string $option --stop or --reload
     * @return bool whether the command could be run at all
     */
    protected function control( $option, $instance = 0 )
    {
        $script = $this->scriptPath();
        if ( !is_file( $script ) )
            return false;

        $command = implode( ' ', array_map( 'escapeshellarg', array(
            PHP_BINARY, $script, $option, '--pid=' . $this->pidFile( $instance )
        ) ) ) . ' > /dev/null 2>&1';

        @exec( $command, $output, $status );
        return $status === 0;
    }

    /**
     * @param int $pid
     * @param int $signal
     * @return bool
     */
    protected function signal( $pid, $signal )
    {
        // Windows has no signals: SIGTERM and SIGINT ask the process to end, SIGKILL ends it (taskkill /F), the
        // others are not delivered
        if ( class_exists( 'expOsRuntime' ) && expOsRuntime::isWindows() )
            return in_array( (int)$signal, array( 2, 9, 15 ), true )
                && expOsRuntime::driver()->terminateProcess( (int)$pid, (int)$signal === 9 );
        if ( function_exists( 'posix_kill' ) )
            return @posix_kill( (int)$pid, (int)$signal );

        @exec( 'kill -' . (int)$signal . ' ' . (int)$pid . ' 2>/dev/null' );
        return true;
    }

    /**
     * @param bool $ok
     * @param string $message
     * @param mixed $data
     * @return array
     */
    /** How many changed kernel files made start() rebuild the archive; 0 if none. */
    protected $engineRebuilt = 0;

    /**
     * Files the engine archive packages that have changed on disk since it
     * was built, as paths relative to the root. Empty when it is current.
     *
     * @param string $archive
     * @return array
     */
    public function staleEngineFiles( $archive )
    {
        if ( !is_file( $archive ) || !class_exists( 'expPhar' ) )
            return array();
        $check = expPhar::check( $archive, false );
        if ( $check['current'] )
            return array();
        $files = array_merge( $check['changed'], $check['added'], $check['removed'] );
        return $files ? $files : array( '(' . $check['reason'] . ')' );
    }

    /**
     * An IniOptions line as the value of php -d. -d goes through PHP's INI
     * parser, where ";" starts a comment: session.save_path=0;0660;/path
     * arrived as "0" and the sessions went to the temporary directory. A value
     * holding ";" (or "=" after the first) is quoted, unless it is already.
     *
     * @param string $option name=value
     * @return string
     */
    public static function iniArgument( $option )
    {
        $eq = strpos( $option, '=' );
        if ( $eq === false )
            return $option;
        $name = rtrim( substr( $option, 0, $eq ) );
        $value = ltrim( substr( $option, $eq + 1 ) );
        if ( $value === '' || $value[0] === '"' || strpbrk( $value, ';=' ) === false )
            return $option;
        return $name . '="' . str_replace( '"', '\"', $value ) . '"';
    }

    /**
     * Rewrite a command line into the one form eZCLI::getOptions() reads, so
     * exp:velocity takes GNU and BSD spellings alike, as the engine's own
     * qbixconsole, qbixctl and qbixserver.php do:
     *
     *   --name=V  --name V  -name=V  -name V   an option that takes a value
     *   --name    -name                        a flag
     *   --no-name                              a flag turned off (last one wins)
     *   --                                     ends the options
     *
     * Only a word that is a known long name is read as a single-dash long
     * option, so eZ's one-letter options (-s admin, -v, -d) keep their meaning.
     * A value option takes the next word only when it does not start with a
     * dash. A real option named no-something (--no-colors) is left alone.
     * Everything after "--" is handed back apart, never parsed, so it reaches
     * the engine's own console untouched (exp:velocity ctl status -- --json).
     *
     * @param array $args the command line, without the program name
     * @param array $valued long names that take a value
     * @param array $flags long names that do not
     * @return array array( $argumentsForEzcli, $afterDoubleDash )
     */
    public static function normalizeCliArguments( array $args, array $valued, array $flags )
    {
        $out = array();
        $tail = array();
        $flagAt = array();
        $args = array_values( $args );
        for ( $i = 0, $n = count( $args ); $i < $n; $i++ )
        {
            $arg = (string)$args[$i];
            if ( $arg === '--' )
            {
                $tail = array_slice( $args, $i + 1 );
                break;
            }
            if ( !preg_match( '/^(--?)([A-Za-z][\w-]+)(=.*)?$/s', $arg, $m ) )
            {
                $out[] = $arg;
                continue;
            }
            $name = $m[2];
            $eq = isset( $m[3] ) ? $m[3] : '';
            $isValued = in_array( $name, $valued, true );
            $isFlag = in_array( $name, $flags, true );
            if ( !$isValued && !$isFlag && strncmp( $name, 'no-', 3 ) === 0
                 && in_array( substr( $name, 3 ), $flags, true ) && $eq === '' )
            {
                // --no-json: drop every earlier --json, and add none.
                $off = substr( $name, 3 );
                if ( isset( $flagAt[$off] ) )
                {
                    foreach ( $flagAt[$off] as $at )
                        $out[$at] = null;
                    unset( $flagAt[$off] );
                }
                continue;
            }
            if ( !$isValued && !$isFlag )
            {
                $out[] = $arg;
                continue;
            }
            if ( $isValued && $eq === '' && $i + 1 < $n
                 && ( (string)$args[$i + 1] === '' || ( (string)$args[$i + 1] )[0] !== '-' ) )
            {
                $out[] = '--' . $name . '=' . $args[++$i];
                continue;
            }
            if ( $isFlag && $eq === '' )
                $flagAt[$name][] = count( $out );
            $out[] = '--' . $name . $eq;
        }
        return array( array_values( array_filter( $out, function ( $a ) { return $a !== null; } ) ), $tail );
    }

    protected function result( $ok, $message, $data = null )
    {
        return array( 'ok' => (bool)$ok, 'message' => $message, 'data' => $data );
    }
}
