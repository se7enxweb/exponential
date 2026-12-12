<?php
/**
 * File containing the eZTranslationCache class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/*!
  \class eZTranslationCache eztranslationcache.php
  \brief Cache handling for translations.

*/

class eZTranslationCache
{
    // raised in 6.0.15 when the cache was split by locale: files written before could hold another locale's
    // texts, and restoreCache() refuses a file of another code date, so they are rebuilt on first use
    const CODE_DATE = 1794319185;

    /** At most this many cache files are kept in the worker store; more empties it. */
    const WORKER_STORE_MAX = 4000;

    /*
     * The translations read from cache files are kept for the rest of the process in the worker store of the kernel
     * service container (expKernelServiceScope::$translations: path => array( stamp, root )), the one place that
     * outlives a request on Exponential Velocity: the server puts every class static back to its warm-up value
     * between two requests, so a static would forget them each time. A persistent worker serves thousands of
     * requests and read every context file again on each. An entry is answered only while the file has the same
     * modification time, change time, size and inode it had when it was read, so a rebuilt or removed cache
     * (ezcache.php --clear-tag=translation, a deploy, another process) is read again at once. The path names the
     * site's cache directory, the translation sources and the locale, so sites and siteaccesses with other
     * translations never share an entry. site.ini [RegionalSettings] TranslationWorkerCache.
     */

    /** @var array counters of the worker store for this process: hits, reads */
    public static $workerStats = array( 'hits' => 0, 'reads' => 0 );

    /*!
     \static
     \return the locale the cache is kept for: \a $locale, or the RegionalSettings/Locale setting when it is not given.
     A translator passes its own locale, so a translator for another locale than the setting (a second language in
     the same request, a test) neither reads nor writes the cache of the setting's locale.
     The locale names a directory of PHP files that are included later, so a given one must be a locale code
     (letters, digits, "-", "_", "@" and ".", starting with a letter or digit, no ".."); any other is refused with a
     warning and the setting is used.
    */
    static function cacheLocale( $locale = null )
    {
        if ( $locale !== null && $locale !== false && $locale !== '' )
        {
            if ( eZTranslationCache::isLocaleCode( $locale ) )
            {
                return $locale;
            }
            eZDebug::writeWarning( 'Not a locale code, the translation cache of the Locale setting is used instead: ' . var_export( $locale, true ), __METHOD__ );
        }
        return eZINI::instance()->variable( 'RegionalSettings', 'Locale' );
    }

    /*!
     \static
     
eturn true if \a $locale can name a cache directory: a string of letters, digits, "-", "_", "@" and ".",
     starting with a letter or digit, at most 64 characters and without "..".
    */
    static function isLocaleCode( $locale )
    {
        return is_string( $locale ) && strlen( $locale ) <= 64 && strpos( $locale, '..' ) === false &&
               preg_match( '/^[A-Za-z0-9][A-Za-z0-9_@.\-]*$/D', $locale ) === 1;
    }

    /*!
     \static
     \return the cache table of locale \a $locale which has cache keys and cache data.
    */
    static function cacheTable( $locale = null )
    {
        $locale = eZTranslationCache::cacheLocale( $locale );
        if ( !isset( $GLOBALS['eZTranslationCacheTable'][$locale] ) )
        {
            $GLOBALS['eZTranslationCacheTable'][$locale] = array();
        }
        return $GLOBALS['eZTranslationCacheTable'][$locale];
    }

    /*!
     \static
     \return the cache translation context which is stored with the cache key \a $contextName.
             Returns \c null if no cache data was found.
    */
    static function contextCache( $contextName, $locale = null )
    {
        $translationCache = eZTranslationCache::cacheTable( $locale );
        if ( isset( $translationCache[$contextName] ) )
        {
            return $translationCache[$contextName]['root'];
        }
        return null;
    }

    /*!
     \static
     Sets the translation context \a $context to be cached with the cache key $contextName.
     \note Trying to overwrite and existing cache key will give a warning and fail.
    */
    static function setContextCache( $contextName, $context, $locale = null )
    {
        if ( $context === null )
        {
            return;
        }
        $locale = eZTranslationCache::cacheLocale( $locale );
        if ( isset( $GLOBALS['eZTranslationCacheTable'][$locale][$contextName] ) )
        {
            eZDebug::writeWarning( "Translation cache for context '$contextName' already exists", __METHOD__ );
        }
        else
        {
            $GLOBALS['eZTranslationCacheTable'][$locale][$contextName] = array();
        }
        $GLOBALS['eZTranslationCacheTable'][$locale][$contextName]['root'] = $context;
        $GLOBALS['eZTranslationCacheTable'][$locale][$contextName]['info'] = array( 'context' => $contextName );
    }

    /*!
     \static
     \return the cache directory for the translation cache files of locale \a $locale.
     It is kept per site cache directory as well, so a process that serves several sites (Exponential Velocity)
     does not write one site's cache into another's.
    */
    static function cacheDirectory( $locale = null )
    {
        $locale = eZTranslationCache::cacheLocale( $locale );
        $cacheDirectory =& $GLOBALS['eZTranslationCacheDirectory'][eZSys::cacheDirectory()][$locale];
        if ( !isset( $cacheDirectory ) )
        {
            $rootCacheDirectory = eZTranslationCache::rootCacheDirectory();
            $cacheDirectory = eZDir::path( array( $rootCacheDirectory, $locale ) );

        }
        return $cacheDirectory;
    }

    /*!
     \static
    */
    static function rootCacheDirectory()
    {
        $internalCharset = eZTextCodec::internalCharset();

        $ini = eZINI::instance();
        $translationRepository = $ini->variable( 'RegionalSettings', 'TranslationRepository' );
        $translationExtensions = $ini->variable( 'RegionalSettings', 'TranslationExtensions' );

        $uniqueParts = array( $internalCharset, $translationRepository, implode( ';', $translationExtensions ) );
        // the fallbacks decide which files a locale's cache is built from: other fallbacks, another cache
        if ( class_exists( 'expI18nFallbackResolver' ) )
            $uniqueParts[] = expI18nFallbackResolver::instance()->signature();

        $sharedTsCacheDir = $ini->hasVariable( 'RegionalSettings', 'SharedTranslationCacheDir' ) ?
                            trim( $ini->variable( 'RegionalSettings', 'SharedTranslationCacheDir' ) ) :
                            '';
        if ( $sharedTsCacheDir !== '')
        {
            $rootCacheDirectory = eZDir::path( array( $sharedTsCacheDir, md5( implode( '-', $uniqueParts ) ) ) );
        }
        else
        {
            $rootCacheDirectory = eZDir::path( array( eZSys::cacheDirectory(), 'translation', md5( implode( '-', $uniqueParts ) ) ) );
        }
        return $rootCacheDirectory;
    }

    /*!
     \static
     \return true if the cache with the key \a $key can be restored.
             A cache file is found restorable when it exists and has a timestamp
             higher or equal to \a $timestamp.
    */
    static function canRestoreCache( $key, $timestamp, $locale = null )
    {
        $translationCache = eZTranslationCache::cacheTable( $locale );
        if ( isset( $translationCache[$key] ) )
        {
            return false;
        }
//         $internalCharset = eZTextCodec::internalCharset();
//         $cacheFileKey = "$key-$internalCharset";
        $cacheFileKey = $key;
        $cacheFileName = md5( $cacheFileKey ) . '.php';

        $php = new eZPHPCreator( eZTranslationCache::cacheDirectory( $locale ), $cacheFileName );
        return $php->canRestore( $timestamp );
    }

    /*!
     \static
     Loads the cache with the key \a $key from a file and sets the result in the cache table.
     \return true if the cache was successfully restored.
    */
    static function restoreCache( $key, $locale = null )
    {
        $translationCache = eZTranslationCache::cacheTable( $locale );
        if ( isset( $translationCache[$key] ) )
        {
            eZDebug::writeWarning( "Translation cache for key '$key' already exist, cannot restore cache", __METHOD__ );
            return false;
        }
//         $internalCharset = eZTextCodec::internalCharset();
//         $cacheFileKey = "$key-$internalCharset";
        $cacheFileKey = $key;
        $cacheFileName = md5( $cacheFileKey ) . '.php';

        $php = new eZPHPCreator( eZTranslationCache::cacheDirectory( $locale ), $cacheFileName );
        $path = $php->PHPDir . '/' . $php->PHPFile;
        $stamp = self::workerStamp( $php, $path );
        $store = $stamp !== null ? expKernelServiceScope::worker() : null;
        if ( $store !== null && isset( $store->translations[$path] ) && $store->translations[$path][0] === $stamp )
        {
            self::$workerStats['hits']++;
            eZTranslationCache::setContextCache( $key, $store->translations[$path][1], $locale );
            return true;
        }
        $variables = $php->restore( array( 'info' => 'TranslationInfo',
                                           'root' => 'TranslationRoot',
                                           'cache-date' => 'eZTranslationCacheCodeDate' ) );
        if ( !isset($variables['cache-date']) || $variables['cache-date'] != self::CODE_DATE )
            return false;
        eZTranslationCache::setContextCache( $key, $variables['root'], $locale );
        if ( $store !== null )
        {
            self::$workerStats['reads']++;
            if ( count( $store->translations ) >= self::WORKER_STORE_MAX )
                $store->translations = array();
            $store->translations[$path] = array( $stamp, $variables['root'] );
        }
        return true;
    }

    /*!
     \static
     Stores the data of the cache with the key \a $key to a file.
     \return false if the cache does not exist.
    */
    static function storeCache( $key, $locale = null )
    {
        $translationCache = eZTranslationCache::cacheTable( $locale );
        if ( !isset( $translationCache[$key] ) )
        {
            eZDebug::writeWarning( "Translation cache for key '$key' does not exist, cannot store cache", __METHOD__ );
            return;
        }
        $internalCharset = eZTextCodec::internalCharset();
//         $cacheFileKey = "$key-$internalCharset";
        $cacheFileKey = $key;
        $cacheFileName = md5( $cacheFileKey ) . '.php';

        $cache =& $translationCache[$key];

        if ( !file_exists( eZTranslationCache::cacheDirectory( $locale ) ) )
        {
            eZDir::mkdir( eZTranslationCache::cacheDirectory( $locale ), false, true );
        }
        $php = new eZPHPCreator( eZTranslationCache::cacheDirectory( $locale ), $cacheFileName );
        $php->addRawVariable( 'eZTranslationCacheCodeDate', self::CODE_DATE );
        $php->addSpace();
        $php->addRawVariable( 'CacheInfo', array( 'charset' => $internalCharset ) );
        $php->addRawVariable( 'TranslationInfo', $cache['info'] );
        $php->addSpace();
        $php->addRawVariable( 'TranslationRoot', $cache['root'] );
        $php->store( true );
    }

    /*!
     \static
     Reset values strored in $GLOABLS variable
    */
    /**
     * What identifies the cache file at $path as read now: its modification time, change time, size and inode; null
     * when the worker store is not used (TranslationWorkerCache=disabled, the cluster file handler, no such file).
     *
     * @param eZPHPCreator $php
     * @param string $path
     * @return string|null
     */
    protected static function workerStamp( $php, $path )
    {
        if ( $php->ClusteringEnabled || !self::workerStoreEnabled() || !class_exists( 'expKernelServiceScope' ) )
            return null;
        // the file may have been rebuilt by another process since this one last looked
        clearstatcache( true, $path );
        $stat = @stat( $path );
        if ( !is_array( $stat ) )
            return null;
        return $stat['mtime'] . ':' . $stat['ctime'] . ':' . $stat['size'] . ':' . $stat['ino'];
    }

    /**
     * Whether translations read from cache files are kept for the process: site.ini [RegionalSettings]
     * TranslationWorkerCache (enabled by default).
     *
     * @return bool
     */
    static function workerStoreEnabled()
    {
        $ini = eZINI::instance();
        return !$ini->hasVariable( 'RegionalSettings', 'TranslationWorkerCache' )
               || $ini->variable( 'RegionalSettings', 'TranslationWorkerCache' ) !== 'disabled';
    }

    /**
     * Forgets the translations kept for the process (eZTSTranslator::expireCache(), tests).
     */
    static function clearWorkerStore()
    {
        if ( class_exists( 'expKernelServiceScope' ) && expKernelServiceScope::hasWorker() )
            expKernelServiceScope::worker()->translations = array();
        self::$workerStats = array( 'hits' => 0, 'reads' => 0 );
    }

    /**
     * The number of cache files kept for the process.
     *
     * @return int
     */
    static function workerStoreCount()
    {
        return class_exists( 'expKernelServiceScope' ) && expKernelServiceScope::hasWorker()
            ? count( expKernelServiceScope::worker()->translations ) : 0;
    }

    static function resetGlobals()
    {
        unset( $GLOBALS['eZTranslationCacheDirectory'] );
        unset( $GLOBALS['eZTranslationCacheTable'] );
    }
}

?>
