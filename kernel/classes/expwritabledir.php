<?php
/**
 * File containing the expWritableDir class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The writable directory of an installation whose code directory is read-only (AWS Lambda, hardened containers,
 * immutable images): site.ini [FileSettings] WritableDir, or the environment variable EXP_WRITABLE_DIR (wins), an
 * absolute path such as /tmp/exp. Empty: off, everything as before. Redmine #16915 (add-readonly-runtime, D1).
 *
 * How the installation writes only below it, with VarDir keeping its meaning:
 *
 * - Every runtime write of the kernel goes below the installation's var/ directory: caches, compiled templates and
 *   INI files, local copies of stored files, expiry, logs, locks. VarDir stays relative to the installation, because
 *   it is part of public URLs and of the keys of stored files.
 * - The build (exp:build --writable-dir=<dir>) replaces var/ in the image by a link to <dir>/var and keeps the
 *   caches it prepared (compiled templates, compiled INI files, translations) as the seed in var-seed/.
 * - At the start of each request and script, ensure() makes <dir>/var when it is missing and fills it once from the
 *   seed (copyOnce), so a cold instance compiles no template and no INI file. A missing directory that cannot be
 *   made stops the request with its path.
 * - Read-only mode (isReadOnlyMode()): Setup functions that write code or settings files say they are unavailable.
 *
 * exp:readonly:check reports every path setting that would write outside the directory (paths()).
 *
 * @since 6.0.15
 * @package kernel
 */
class expWritableDir
{
    /** The name of the seed directory in the installation */
    const SEED = 'var-seed';

    /** The marker file in <dir>/var after the seed was copied */
    const SEEDED = '.exp-seeded';

    /** @var bool|null whether ensure() ran successfully in this process */
    private static $ensured = null;

    /** @var bool set by exp:build: the build prepares var/ itself and runs before the link exists */
    public static $building = false;

    /** @var string|null test seam: the installation root */
    public static $root = null;

    /** Forgets that ensure() ran (tests) */
    public static function reset()
    {
        self::$ensured = null;
    }

    /**
     * The writable directory without a trailing slash, or '' when the installation is not in read-only mode.
     *
     * @return string
     */
    public static function path()
    {
        $dir = getenv( 'EXP_WRITABLE_DIR' );
        if ( ( $dir === false || $dir === '' ) && class_exists( 'eZINI', false ) && eZINI::isLoaded( 'site.ini' ) )
        {
            $ini = eZINI::instance();
            $dir = $ini->hasVariable( 'FileSettings', 'WritableDir' ) ? (string)$ini->variable( 'FileSettings', 'WritableDir' ) : '';
        }
        $dir = rtrim( trim( (string)$dir ), '/' );
        return $dir;
    }

    /** @return bool whether a writable directory is set: the code directory is read-only */
    public static function isReadOnlyMode()
    {
        return self::path() !== '';
    }

    /** @return string the installation root */
    public static function root()
    {
        if ( self::$root !== null )
            return self::$root;
        return class_exists( 'eZSys', false ) ? eZSys::rootDir() : getcwd();
    }

    /**
     * Makes <dir>/var when it is missing, fills it once from the seed, and checks that the installation's var/
     * resolves into it. Cheap after the first call of a process.
     *
     * @throws RuntimeException naming the path, when the directory cannot be made or var/ does not lead into it
     */
    public static function ensure()
    {
        if ( self::$ensured || self::$building )
            return;
        $dir = self::path();
        if ( $dir === '' )
            return;
        if ( $dir[0] !== '/' && !preg_match( '#^[A-Za-z]:[\\\\/]#', $dir ) )
            throw new RuntimeException( "The writable directory '$dir' (EXP_WRITABLE_DIR / site.ini [FileSettings] WritableDir) must be an absolute path" );
        $var = $dir . '/var';
        if ( !is_dir( $var ) && !@mkdir( $var, self::dirMode( 0770 ), true ) && !is_dir( $var ) )
            throw new RuntimeException( "The writable directory '$var' does not exist and cannot be created" );
        $root = self::root();
        self::copyOnce( $root . '/' . self::SEED, $var );
        $resolved = realpath( $root . '/var' );
        $target = realpath( $var );
        if ( $resolved !== $target )
            throw new RuntimeException( "The installation's var directory ($root/var) does not lead to the writable directory '$var': "
                                        . "build the image with exp:build --writable-dir=$dir" );
        self::$ensured = true;
    }

    /**
     * A directory mode within the installation's limit (eZDir::dirMode()), loading eZDir and eZFile by path when the
     * kernel autoloader is not there yet (autoload.php calls ensure() first).
     *
     * @param int $mode
     * @return int
     */
    private static function dirMode( $mode )
    {
        if ( !class_exists( 'eZDir', false ) )
        {
            $lib = dirname( __DIR__, 2 ) . '/lib/ezfile/classes/';
            if ( !class_exists( 'eZFile', false ) )
                require_once $lib . 'ezfile.php';
            require_once $lib . 'ezdir.php';
        }
        return eZDir::dirMode( $mode );
    }

    /**
     * Copies the seed into the writable var directory once (a marker file says it is done). The copy is made under a
     * temporary name per entry and renamed, so two processes of one instance never see half a file.
     *
     * @param string $seed
     * @param string $var
     * @return int the number of files copied
     */
    public static function copyOnce( $seed, $var )
    {
        if ( !is_dir( $seed ) || file_exists( $var . '/' . self::SEEDED ) )
            return 0;
        $count = 0;
        $iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $seed, FilesystemIterator::SKIP_DOTS ),
                                                   RecursiveIteratorIterator::SELF_FIRST );
        foreach ( $iterator as $item )
        {
            $relative = substr( $item->getPathname(), strlen( $seed ) + 1 );
            $target = $var . '/' . $relative;
            if ( $item->isDir() )
            {
                if ( !is_dir( $target ) )
                    @mkdir( $target, self::dirMode( 0770 ), true );
                continue;
            }
            if ( file_exists( $target ) )
                continue;
            $tmp = $target . '.seed' . getmypid();
            if ( @copy( $item->getPathname(), $tmp ) )
            {
                @touch( $tmp, $item->getMTime() );
                if ( @rename( $tmp, $target ) )
                    $count++;
                else
                    @unlink( $tmp );
            }
        }
        @file_put_contents( $var . '/' . self::SEEDED, date( 'c' ) . " $count\n" );
        return $count;
    }

    /**
     * The path settings the kernel writes to, resolved for the current siteaccess: setting => path. The read-only
     * check reports each one that is not below var/ (which leads into the writable directory).
     *
     * @return array
     */
    public static function paths()
    {
        $paths = array(
            'site.ini [FileSettings] VarDir' => eZSys::varDirectory(),
            'site.ini [FileSettings] CacheDir (cache directory)' => eZSys::cacheDirectory(),
            'site.ini [FileSettings] LogDir (log directory)' => eZSys::logDirectory(),
            'site.ini [FileSettings] StorageDir (storage directory)' => eZSys::storageDirectory(),
            'eZDebug log directory' => eZDebug::instance()->logDirectory(),
            'INI cache directory' => eZINI::CONFIG_CACHE_DIR,
        );
        $ini = eZINI::instance();
        if ( $ini->hasVariable( 'FileSettings', 'ExpiryDir' ) && trim( (string)$ini->variable( 'FileSettings', 'ExpiryDir' ) ) !== '' )
            $paths['site.ini [FileSettings] ExpiryDir'] = (string)$ini->variable( 'FileSettings', 'ExpiryDir' );
        return $paths;
    }

    /**
     * Whether a path is inside the writable area: below the installation's var/ (relative or absolute) or below the
     * writable directory itself.
     *
     * @param string $path
     * @param string $root
     * @param string $writable
     * @return bool
     */
    public static function isInside( $path, $root, $writable )
    {
        $path = str_replace( '\\', '/', (string)$path );
        while ( strpos( $path, './' ) === 0 )
            $path = substr( $path, 2 );
        if ( $path === 'var' || strpos( $path, 'var/' ) === 0 )
            return strpos( $path, '..' ) === false;
        foreach ( array( rtrim( $root, '/' ) . '/var', rtrim( $writable, '/' ) ) as $base )
        {
            if ( $base !== '' && $base !== '/var' && ( $path === $base || strpos( $path, $base . '/' ) === 0 ) )
                return strpos( $path, '..' ) === false;
        }
        return false;
    }

    /**
     * Read-only mode: a message for a Setup function that would write code or settings files, or null.
     *
     * @return string|null
     */
    public static function readOnlyMessage()
    {
        if ( !self::isReadOnlyMode() )
            return null;
        return class_exists( 'ezpI18n' )
            ? ezpI18n::tr( 'kernel/setup', 'This installation runs from a read-only code directory: settings and code cannot be changed here. Change them in the code repository and deploy a new build.' )
            : 'This installation runs from a read-only code directory: settings and code cannot be changed here.';
    }

    /**
     * For a module view that writes code or settings files: in read-only mode the page that says so (a view
     * result), else null and the view runs as before.
     *
     *   if ( $readOnly = expWritableDir::guardView( 'setup/extensions' ) ) return $readOnly;
     *
     * @param string $view module/view, for the page path
     * @return array|null
     */
    public static function guardView( $view )
    {
        $message = self::readOnlyMessage();
        if ( $message === null )
            return null;
        $tpl = eZTemplate::factory();
        $tpl->setVariable( 'message', $message );
        $tpl->setVariable( 'view', $view );
        return array(
            'content' => $tpl->fetch( 'design:setup/readonly.tpl' ),
            'path' => array( array( 'url' => false, 'text' => ezpI18n::tr( 'kernel/setup', 'Read-only installation' ) ) ),
        );
    }
}
