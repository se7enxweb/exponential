<?php
/**
 * Autoloader definition for eZ Publish
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */
// The installation root, as an absolute path on disk.
//
// Kernel code that needs to find settings, extensions or var has always
// derived them from its own file's location. That works while every file is
// on disk and stops working the moment any of them is read out of an archive,
// because __DIR__ then names a path inside the archive. Publishing the root
// once, from the one file that is always on disk, gives that code something
// true to ask instead.
if ( !defined( 'EXP_ROOT_DIR' ) && strncmp( __FILE__, 'phar://', 7 ) !== 0 )
{
    define( 'EXP_ROOT_DIR', __DIR__ );
}

// #16915: a read-only code directory (EXP_WRITABLE_DIR): var/ leads into the writable directory, which must exist and
// hold the build's seed (the extension autoload arrays among it) before anything below reads var/ (expWritableDir).
// exp:build itself prepares var/ and makes the link, so it is left out.
if ( getenv( 'EXP_WRITABLE_DIR' ) !== false && getenv( 'EXP_WRITABLE_DIR' ) !== ''
     && !( PHP_SAPI === 'cli' && isset( $_SERVER['argv'][0] ) && basename( $_SERVER['argv'][0] ) === 'expbuild.php' ) )
{
    require_once __DIR__ . '/kernel/classes/expwritabledir.php';
    if ( expWritableDir::$root === null && defined( 'EXP_ROOT_DIR' ) )
        expWritableDir::$root = EXP_ROOT_DIR;
    expWritableDir::ensure();
}

// PHP functions younger than the oldest usable PHP (7.4, usable without support; 8.0 is the oldest supported), defined only where
// PHP lacks them; symfony/polyfill-php80 and -php81 add the rest. On 8.1 and
// later the file is not even read.
if ( PHP_VERSION_ID < 80100 )
{
    require_once __DIR__ . '/lib/phpcompat.php';
}

// The views of the class module were in the namespace Exponential\View\Kernel\Class
// until 6.0.15. "Class" is a reserved word before PHP 8.0, so the namespace is
// Exponential\View\Kernel\ContentClass now; code that still names a class by the old
// name loads the new one, which registers the old name as an alias.
if ( !function_exists( 'expAutoloadRenamedClassViews' ) )
{
    function expAutoloadRenamedClassViews( $className )
    {
        $old = 'Exponential\\View\\Kernel\\Class\\';
        if ( strncmp( $className, $old, strlen( $old ) ) !== 0 )
            return;
        $new = 'Exponential\\View\\Kernel\\ContentClass\\' . substr( $className, strlen( $old ) );
        if ( class_exists( $new ) && !class_exists( $className, false ) )
            class_alias( $new, $className );
    }
    spl_autoload_register( 'expAutoloadRenamedClassViews' );
}

// An engine archive, if this installation is running from one.
//
// Resolved before anything else because the phar wrapper check below needs the
// answer: a runtime read through the wrapper must not unregister it. The
// environment variable is the switch -- set it and the kernel and library
// classes come from the archive, leave it unset and they come from disk, and
// nothing else about the installation differs either way. That is deliberate:
// the change has to be revertible by one variable, not by a reinstall.
if ( !defined( 'EXP_ENGINE_PHAR' ) )
{
    $ezpEnginePhar = getenv( 'EXP_ENGINE_PHAR' );
    if ( is_string( $ezpEnginePhar ) && $ezpEnginePhar !== '' && file_exists( $ezpEnginePhar ) )
    {
        define( 'EXP_ENGINE_PHAR', $ezpEnginePhar );
    }
    unset( $ezpEnginePhar );
}

// Disable the PHAR stream wrapper as it is insecure.
//
// The vector this was written for in 2018 -- phar metadata being unserialized
// by an ordinary file operation, turning any influenced path into object
// instantiation -- is closed. PHP 8 no longer deserializes metadata that way;
// measured on 8.5.10, a file_exists() on a phar:// path instantiates nothing.
//
// The line is not obsolete, because the wrapper also does something PHP 8 did
// not change: it lets any path-taking function reach *inside* an archive. A
// file that is a valid image and a valid phar at the same time is trivial to
// produce, and this application accepts image uploads by design. Measured both
// ways on this installation: with the wrapper registered, include() on
// phar://<uploaded>.jpg/payload.php executes the PHP inside the image; with it
// unregistered, the same call reaches nothing at all.
//
// What was wrong was the condition. PHP_SAPI !== 'cli' stood in for "is this a
// web request", and a persistent-worker server answers that wrongly: it serves
// public traffic under the CLI SAPI. So this protection was absent on exactly
// the requests it exists for, and present only on the CLI, where an attacker
// has no path in. The SAPI is not consulted any more.
//
// One case must keep the wrapper: a runtime that is itself read through it.
// An engine packaged as a phar, or a tool such as phpunit.phar as the entry
// point, unloads itself mid-run if the wrapper goes. Detected by looking for a
// phar:// path among the files already included, which covers this file being
// in one, the entry point being one, and an engine phar that included a copy
// of this file from disk. EXP_ENGINE_PHAR is the explicit hook for the last
// case, set by a packaged engine's bootstrap before it reaches here.
//
// The answer cannot change within one process, so it is decided once. That
// matters under a persistent worker, where this file is re-entered on every
// request and the included-file list grows with the worker's life.
if ( !defined( 'EXP_RUNTIME_IS_PHAR' ) )
{
    $ezpRuntimeIsPhar = strncmp( __FILE__, 'phar://', 7 ) === 0
                     || defined( 'EXP_ENGINE_PHAR' );

    if ( !$ezpRuntimeIsPhar )
    {
        foreach ( get_included_files() as $ezpIncludedFile )
        {
            if ( strncmp( $ezpIncludedFile, 'phar://', 7 ) === 0 )
            {
                $ezpRuntimeIsPhar = true;
                break;
            }
        }
    }

    define( 'EXP_RUNTIME_IS_PHAR', $ezpRuntimeIsPhar );
    unset( $ezpRuntimeIsPhar, $ezpIncludedFile );
}

if ( !EXP_RUNTIME_IS_PHAR && in_array( 'phar', stream_get_wrappers() ) )
{
    stream_wrapper_unregister( 'phar' );
}

// config.php can set the components path like:
// ini_set( 'include_path', ini_get( 'include_path' ). ':../ezcomponents/trunk' );
// It is also possible to push a custom autoload method to the autoload
// function stack. Remember to check for class prefixes in such a method, if it
// will not serve classes from eZ Publish and eZ Components

// config.env.php holds what differs per machine, like the EXP_ENV environment
// name (see config.env.php.example). It is read first, so config.php can use it.
if ( file_exists( __DIR__ . '/config.env.php' ) )
{
    require_once __DIR__ . '/config.env.php';
}

// A config.php that does not compile stops every request and every script here with a parse error. The scripts that
// show and replace it (bin/php/console, bin/php/setupfiles.php, bin/php/configphp.php) define
// EXP_CONFIG_PHP_TOLERATE first: for them the file is checked, and when it does not compile it is not read and
// EXP_CONFIG_PHP_SKIP holds the error, so ./console exp:config:list and exp:setup:config --force can still say so
// and repair it. Every other entry point reads config.php as before.
if ( file_exists( __DIR__ . '/config.php' ) && defined( 'EXP_CONFIG_PHP_TOLERATE' ) && !defined( 'EXP_CONFIG_PHP_SKIP' ) )
{
    try
    {
        token_get_all( (string)file_get_contents( __DIR__ . '/config.php' ), TOKEN_PARSE );
    }
    catch ( ParseError $ezpConfigError )
    {
        define( 'EXP_CONFIG_PHP_SKIP', 'config.php does not compile: ' . $ezpConfigError->getMessage() . ' on line ' . $ezpConfigError->getLine() );
        unset( $ezpConfigError );
    }
}

if ( file_exists( __DIR__ . '/config.php' ) && !defined( 'EXP_CONFIG_PHP_SKIP' ) )
{
    require_once __DIR__ . '/config.php';
}

// Check for EZCBASE_ENABLED, if set we can skip autoloading Zeta Components
if ( !defined( 'EZCBASE_ENABLED' ) )
{
    // Start by setting EZCBASE_ENABLED to avoid recursion
    define( 'EZCBASE_ENABLED', false );

    // If composer autoloader is already present we can skip trying to load it
    if ( class_exists( 'Composer\Autoload\ClassLoader', false ) )
    {
        // do nothing
    }
    // The installation's own Composer libraries come first. An installation kept in a folder of another
    // installation (public_html/share.example.com inside public_html, which has its own vendor/) otherwise
    // loaded the other installation's autoloader: its classes, its Composer "files" (that tree's autoload.php
    // and config.php) and none of this release's libraries.
    else if ( file_exists( __DIR__ . "/vendor/autoload.php" ) )
    {
        require_once __DIR__ . "/vendor/autoload.php";
    }
    // Composer of the Platform (Symfony) project when this installation is its legacy folder, without a vendor/
    // of its own
    else if ( file_exists( __DIR__ . "/../vendor/autoload.php" ) )
    {
        require_once __DIR__ . "/../vendor/autoload.php";
    }
}

// The override loader: the classes the override scan (bin/php/ezpgenerateautoloads.php -o) found in the active
// extensions -- copies of kernel classes and of Composer classes -- loaded before Composer and the kernel can answer
// for them. Registered in front of every loader (prepended) once Composer is in place, and only when
// EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE is true and var/autoload/ezp_override.php names a class: an installation without
// overrides keeps exactly the loaders it had. See doc/eng-us/features/6.0/autoload-overrides.md.
if ( !class_exists( 'expOverrideAutoloader', false ) )
{
    /**
     * Loads the classes of the override array, ahead of Composer.
     *
     * @package kernel
     */
    class expOverrideAutoloader
    {
        /** class name => file relative to the installation root */
        protected static $map = array();

        /** the installation root the paths are relative to */
        protected static $root = '';

        /** whether load() is registered */
        protected static $registered = false;

        /**
         * Registers the loader in front of the others when overrides are switched on (EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE)
         * and the override array of $root names at least one class. Does nothing otherwise.
         *
         * @param string $root the installation root
         * @return bool whether it is registered
         */
        public static function registerFor( $root )
        {
            if ( !defined( 'EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE' ) || !EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE )
                return false;
            $file = $root . '/var/autoload/ezp_override.php';
            if ( !file_exists( $file ) )
                return false;
            $map = include $file;
            if ( !is_array( $map ) || !$map )
                return false;
            return self::register( $map, $root );
        }

        /**
         * Registers the loader for $map (class => path relative to $root), in front of every loader registered so far.
         *
         * @param array $map
         * @param string $root
         * @return bool
         */
        public static function register( array $map, $root )
        {
            self::$map = $map;
            self::$root = rtrim( (string)$root, '/\\' );
            if ( self::$registered )
                spl_autoload_unregister( array( __CLASS__, 'load' ) );
            self::$registered = spl_autoload_register( array( __CLASS__, 'load' ), true, true );
            return self::$registered;
        }

        /**
         * Takes the loader out of the queue and forgets its map.
         *
         * @return void
         */
        public static function unregister()
        {
            if ( self::$registered )
                spl_autoload_unregister( array( __CLASS__, 'load' ) );
            self::$registered = false;
            self::$map = array();
        }

        /**
         * Loads $className from the override array; returns at once for any other class. Always from disk, never from
         * an engine archive: an override lives in an extension, outside the archive.
         *
         * @param string $className
         * @return void
         */
        public static function load( $className )
        {
            if ( isset( self::$map[$className] ) )
            {
                require self::$root . '/' . self::$map[$className];
            }
        }

        /**
         * The map in use: class => file.
         *
         * @return array
         */
        public static function map()
        {
            return self::$map;
        }

        /**
         * Whether the loader is registered.
         *
         * @return bool
         */
        public static function isRegistered()
        {
            return self::$registered;
        }

        /**
         * The hash of the map in use, as the generator writes it into var/autoload/ezp_override_state.php
         * (eZAutoloadGenerator::overrideMapHash()): a long-lived process whose hash differs runs an old map.
         *
         * @return string
         */
        public static function hash()
        {
            $map = self::$map;
            ksort( $map, SORT_STRING );
            return sha1( serialize( $map ) );
        }
    }

    expOverrideAutoloader::registerFor( __DIR__ );
}

// Check if ezpAutoloader exists because it can be already declared if running in the Symfony context (e.g. CLI scripts)
if ( !class_exists( 'ezpAutoloader', false ) )
{
    /**
     * Provides the native autoload functionality for eZ Publish
     *
     * @package kernel
     */
    class ezpAutoloader
    {
        protected static $ezpClasses = null;

        /** the kernel array, for a class the extension array names in a tests directory (autoload()) */
        protected static $ezpKernelClasses = array();

        /** null = not looked at yet, false = no archive, array = what it holds */
        protected static $ezpPharFiles = null;

        /** true once the tests autoload is on (enableTests(), or EZP_AUTOLOAD_TESTS in config.php) */
        protected static $ezpTestsEnabled = false;

        /** the tests directories read by enableTests(): real path => number of classes */
        protected static $ezpTestsDirectories = array();

        /** the classes of those directories: class name => real path of the file */
        protected static $ezpTestsDirectoryClasses = array();

        public static function autoload( $className )
        {
            if ( self::$ezpClasses === null )
            {
                $ezpKernelClasses = require __DIR__ . '/autoload/ezp_kernel.php';
                self::$ezpKernelClasses = is_array( $ezpKernelClasses ) ? $ezpKernelClasses : array();
                $ezpExtensionClasses = false;
                $ezpTestClasses = false;

                if ( file_exists( __DIR__ . '/var/autoload/ezp_extension.php' ) )
                {
                    $ezpExtensionClasses = require __DIR__ . '/var/autoload/ezp_extension.php';
                }

                // The test array (ezpgenerateautoloads.php -s) only where tests run: a site never needs a test case,
                // a fixture or a stand-in of a test bootstrap, so its requests do not get them
                if ( ( self::$ezpTestsEnabled || ( defined( 'EZP_AUTOLOAD_TESTS' ) && EZP_AUTOLOAD_TESTS ) )
                     && file_exists( __DIR__ . '/var/autoload/ezp_tests.php' ) )
                {
                    $ezpTestClasses = require __DIR__ . '/var/autoload/ezp_tests.php';
                }

                if ( $ezpExtensionClasses and $ezpTestClasses )
                {
                    self::$ezpClasses = $ezpTestClasses + $ezpExtensionClasses + $ezpKernelClasses;
                }
                else if ( $ezpExtensionClasses )
                {
                    self::$ezpClasses = $ezpExtensionClasses + $ezpKernelClasses;
                }
                else if ( $ezpTestClasses )
                {
                    self::$ezpClasses = $ezpTestClasses + $ezpKernelClasses;
                }
                else
                {
                    self::$ezpClasses = $ezpKernelClasses;
                }

                if ( defined( 'EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE' ) and EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE )
                {
                    // won't work, as eZDebug isn't initialized yet at that time
                    // eZDebug::writeError( "Kernel override is enabled, but var/autoload/ezp_override.php has not been generated\nUse bin/php/ezpgenerateautoloads.php -o", 'autoload.php' );
                    $ezpKernelOverridePath = __DIR__ . '/var/autoload/ezp_override.php';
                    if ( file_exists( $ezpKernelOverridePath ) && $ezpKernelOverrideClasses = include $ezpKernelOverridePath )
                    {
                        self::$ezpClasses = array_merge( self::$ezpClasses, $ezpKernelOverrideClasses );
                    }
                }
            }

            $ezpRelativePath = isset( self::$ezpClasses[$className] ) ? self::$ezpClasses[$className] : null;
            // An extension or override array generated before the generator left the tests directories out on
            // Windows (GitHub issue #377) still names their files: a test's stand-in for a kernel class (expDemoMode
            // in ezmbpaex's tests) then won over the kernel, and loading it ran the test, which stopped the upgrade
            // that was to regenerate the array. Outside the tests autoload such an entry is passed over: the kernel's
            // class, else none.
            if ( $ezpRelativePath !== null && !self::$ezpTestsEnabled && !( defined( 'EZP_AUTOLOAD_TESTS' ) && EZP_AUTOLOAD_TESTS )
                 && self::isExtensionTestsPath( $ezpRelativePath ) )
            {
                $ezpRelativePath = isset( self::$ezpKernelClasses[$className] ) && !self::isExtensionTestsPath( self::$ezpKernelClasses[$className] )
                    ? self::$ezpKernelClasses[$className] : null;
            }

            if ( $ezpRelativePath !== null )
            {

                // Read the archive's own list of what it holds, once. Asking
                // the archive per class would be a stat per class, which is
                // the cost this is meant to remove rather than add.
                if ( self::$ezpPharFiles === null )
                {
                    self::$ezpPharFiles = false;
                    if ( defined( 'EXP_ENGINE_PHAR' ) )
                    {
                        $ezpManifest = 'phar://' . EXP_ENGINE_PHAR . '/MANIFEST.php';
                        if ( file_exists( $ezpManifest ) )
                        {
                            self::$ezpPharFiles = require $ezpManifest;
                        }
                    }
                }

                // Only what the archive actually carries comes from it. A file
                // added to the kernel after the archive was built is still on
                // disk and is still found, so a stale archive degrades to the
                // old behaviour for that class instead of failing.
                if ( self::$ezpPharFiles !== false && isset( self::$ezpPharFiles[$ezpRelativePath] ) )
                {
                    require( 'phar://' . EXP_ENGINE_PHAR . '/' . $ezpRelativePath );
                }
                else
                {
                    require( __DIR__ . "/" . $ezpRelativePath );
                }
            }
            else if ( isset( self::$ezpTestsDirectoryClasses[$className] ) )
            {
                require( self::$ezpTestsDirectoryClasses[$className] );
            }
        }

        /**
         * Whether a file of the autoload arrays lies in a tests directory of an extension: its tests/, or tests/ or
         * Tests/ of a package vendored in it (vendor/<vendor>/<package>/tests), with either separator. The generator
         * leaves these out of the extension and override arrays; autoload() passes over them where an older array
         * still names one.
         *
         * @param string $path relative to the installation root, as the arrays hold it
         * @return bool
         */
        public static function isExtensionTestsPath( $path )
        {
            $path = strtr( (string)$path, '\\', '/' );
            if ( stripos( $path, 'tests/' ) === false )
            {
                return false;
            }
            return (bool)preg_match( '@(^|/)extension/[^/]+/(tests|vendor/[^/]+/[^/]+/(tests|Tests))/@', $path );
        }

        /**
         * Turns on the tests autoload of this process: the test array var/autoload/ezp_tests.php
         * (ezpgenerateautoloads.php -s) and, with $directory, the classes declared under that tests directory, read
         * there and then (eZAutoloadGenerator::testsClassMap()), so a class added to it a moment ago is found without
         * generating anything. The runtime arrays leave every tests/ out (ezp_extension.php, ezp_override.php); this
         * is how test cases, fixtures and mock servers of an extension load. The kernel's PHPUnit bootstrap calls it,
         * ezexec.php calls it for a script inside a tests/ directory (enableTestsFor()), and the bootstrap of an
         * extension's own suite calls it with its tests directory. A class of the arrays wins over one of a
         * directory; of two directories the first registered wins. Run from the installation root.
         *
         * @param string|null $directory a tests directory, e.g. extension/foo/tests
         * @return int the number of classes found in $directory (0 without one, or when it was read before)
         */
        public static function enableTests( $directory = null )
        {
            if ( !self::$ezpTestsEnabled )
            {
                self::$ezpTestsEnabled = true;
                // rebuilt with the test array at the next class
                self::$ezpClasses = null;
            }
            if ( $directory === null )
            {
                return 0;
            }
            $realDirectory = realpath( $directory );
            if ( $realDirectory === false || !is_dir( $realDirectory ) || isset( self::$ezpTestsDirectories[$realDirectory] ) )
            {
                return 0;
            }
            $classes = eZAutoloadGenerator::testsClassMap( $realDirectory );
            self::$ezpTestsDirectories[$realDirectory] = count( $classes );
            self::$ezpTestsDirectoryClasses += $classes;
            return count( $classes );
        }

        /**
         * Turns on the tests autoload for a script that lies in a tests/ directory (or below one), as ezexec.php runs
         * the script tests of an extension: with that directory, or for the kernel's own tests/ with the test array
         * alone. Anything else is left as it is.
         *
         * @param string $scriptFile
         * @return string|null the tests directory, or null when the script is not inside one
         */
        public static function enableTestsFor( $scriptFile )
        {
            $path = realpath( $scriptFile );
            if ( $path === false )
            {
                return null;
            }
            $root = realpath( __DIR__ );
            for ( $dir = dirname( $path ); $dir !== $root && dirname( $dir ) !== $dir; $dir = dirname( $dir ) )
            {
                if ( basename( $dir ) === 'tests' )
                {
                    self::enableTests( $dir === $root . DIRECTORY_SEPARATOR . 'tests' ? null : $dir );
                    return $dir;
                }
            }
            return null;
        }

        /**
         * The tests directories enableTests() has read: real path => number of classes.
         *
         * @return array
         */
        public static function testsDirectories()
        {
            return self::$ezpTestsDirectories;
        }

        /**
         * Resets the local, in-memory autoload cache.
         *
         * If the autoload arrays are extended during a requests lifetime, this
         * method must be called, to make them available.
         *
         * @return void
         */
        public static function reset()
        {
            self::$ezpClasses = null;
            self::$ezpPharFiles = null;
        }

        public static function updateExtensionAutoloadArray()
        {
            $autoloadGenerator = new eZAutoloadGenerator();
            try
            {
                $autoloadGenerator->buildAutoloadArrays();

                self::reset();
            }
            catch ( Exception $e )
            {
                echo $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine();
            }
        }
    }

    spl_autoload_register( array( 'ezpAutoloader', 'autoload' ) );
}

if ( EZCBASE_ENABLED )
{
    spl_autoload_register( array( 'ezcBase', 'autoload' ) );
}

// With EZP_FILE_MODE_MAX / EZP_DIR_MODE_MAX in config.php, files and directories created without a mode of their own
// stay inside the limits too (doc/eng-us/bc/6.0/file-modes.md); without them the umask is left alone
if ( defined( 'EZP_FILE_MODE_MAX' ) || defined( 'EZP_DIR_MODE_MAX' ) )
{
    eZFile::applyCreationUmask();
}

?>
