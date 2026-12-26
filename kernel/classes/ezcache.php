<?php
/**
 * File containing the {@link eZCache} class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/**
 * eZCache ezcache.php
 *
 * Main class for dealing with caches in eZ Publish.
 *
 * Has methods for clearing the various caches according
 * to tag, id or all caches. It also has information for all the caches.
 *
 * @package kernel
 */
class eZCache
{
    /**
     * Per-request cache for fetchList(): its names are translated in the current
     * locale and its flags come from the current siteaccess
     *
     * @var array|null
     */
    protected static $cacheList = null;

    /**
     * Caches cleared only when asked for by their id (or by a clear of every cache), never by a tag, each with the
     * caches that are cleared right after it in the same run.
     *
     * ezjscore-packer: the packed scripts and style sheets. On a cluster they are on the storage every node shares,
     * while the pages that link to them by name are cached per node; a clear by the tag template or content on one
     * node removed them for every node, and the pages the other nodes had cached then linked to files that no
     * longer existed (a site without any style sheet). When it is cleared by its id, the caches that hold pages
     * naming packed files (content, exphttpcache, template-block) are cleared right after it, so no page made
     * before the clear is kept.
     *
     * @var array id => list of ids cleared right after it
     */
    protected static $explicitOnly = array(
        'ezjscore-packer' => array( 'content', 'exphttpcache', 'template-block' ),
    );

    /**
     * Whether a cache is cleared only by its id or by a clear of every cache, never by a tag.
     *
     * @param array|string $cacheItem a cache item of fetchList() or its id
     * @return bool
     */
    static function isExplicitOnly( $cacheItem )
    {
        $id = is_array( $cacheItem ) ? ( isset( $cacheItem['id'] ) ? $cacheItem['id'] : '' ) : $cacheItem;
        return isset( self::$explicitOnly[(string)$id] );
    }

    /**
     * The ids to clear for a clear by id: the ids asked for, and after each cache that is cleared only by its id
     * the caches that have to be cleared right after it (self::$explicitOnly). Such a follower asked for itself
     * is moved behind the cache it follows, so it is not cleared before it; every id is named once.
     *
     * @param array|string $idList ids, or one id or a comma separated list
     * @return array
     */
    static function withFollowingIDs( $idList )
    {
        $ids = array();
        foreach ( (array)$idList as $part )
        {
            foreach ( explode( ',', (string)$part ) as $id )
            {
                $id = trim( $id );
                if ( $id !== '' && !in_array( $id, $ids, true ) )
                    $ids[] = $id;
            }
        }
        $followers = array();
        foreach ( $ids as $id )
        {
            if ( isset( self::$explicitOnly[$id] ) )
                $followers = array_merge( $followers, self::$explicitOnly[$id] );
        }
        if ( !$followers )
            return $ids;
        $out = array();
        foreach ( $ids as $id )
        {
            if ( in_array( $id, $followers, true ) && !isset( self::$explicitOnly[$id] ) )
                continue;
            $out[] = $id;
            if ( !isset( self::$explicitOnly[$id] ) )
                continue;
            foreach ( self::$explicitOnly[$id] as $follower )
            {
                $at = array_search( $follower, $out, true );
                if ( $at !== false )
                    array_splice( $out, $at, 1 );
                $out[] = $follower;
            }
        }
        return $out;
    }

    /**
     * Paths the last clearItem() call could not remove.
     *
     * @var string[]
     */
    private static $failedPaths = array();

    /**
     * Paths the last clearAll(), clearByTag() or clearByID() call could not remove.
     *
     * @var string[]
     */
    private static $lastRunFailedPaths = array();

    /**
     * Return a list of all cache items in the system.
     *
     * @return array The list of cache items
     */
    static function fetchList()
    {
        // A static property, not a function static, so a persistent worker resets it per request
        $cacheList =& self::$cacheList;
        if ( $cacheList === null )
        {
            $ini = eZINI::instance();
            $textToImageIni = eZINI::instance( 'texttoimage.ini' );
            $cacheList = array( array( 'name' => ezpI18n::tr( 'kernel/cache', 'Content view cache' ),
                                       'id' => 'content',
                                       'is-clustered' => true,
                                       'tag' => array( 'content' ),
                                       'expiry-key' => 'content-view-cache',
                                       'enabled' => $ini->variable( 'ContentSettings', 'ViewCaching' ) == 'enabled',
                                       'path' => $ini->variable( 'ContentSettings', 'CacheDir' ),
                                       'function' => array( 'eZCache', 'clearContentCache' ) ),
                                // Whole pages per permission context (settings/httpcache.ini).
                                // Cleared by making every entry stale, never by deleting the
                                // directory, which holds the key and configuration as well.
                                // Tagged template too: a template edit changes the pages.
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'HTTP cache (role-aware pages)' ),
                                       'id' => 'exphttpcache',
                                       'tag' => array( 'content', 'template' ),
                                       'enabled' => eZINI::instance( 'httpcache.ini' )->variable( 'HttpCacheSettings', 'Enabled' ) === 'enabled',
                                       'path' => false,
                                       'function' => array( 'eZCache', 'clearHttpCache' ),
                                       'purge-function' => array( 'eZCache', 'clearHttpCache' ) ),
                                // SQL results (settings/querycache.ini). Cleared by making every
                                // result stale (a new generation), never by deleting files.
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Query cache (SQL results)' ),
                                       'id' => 'querycache',
                                       'tag' => array( 'content', 'ini' ),
                                       'enabled' => class_exists( 'eZDBQueryCache' ) && eZDBQueryCache::enabled(),
                                       'path' => false,
                                       'function' => array( 'eZCache', 'clearQueryCache' ),
                                       'purge-function' => array( 'eZCache', 'clearQueryCache' ) ),
                                // The GraphQL API (settings/graphql.ini): the answers of persisted queries
                                // (var/cache/graphql/responses) and the class catalogues of the schema. Tagged
                                // ini too: a changed setting (switched off, other classes) must not be answered
                                // from before it.
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'GraphQL cache (answers and schema classes)' ),
                                       'id' => 'graphql',
                                       'tag' => array( 'content', 'ini' ),
                                       'enabled' => true,
                                       'path' => false,
                                       'function' => array( 'expGraphQLResponseCache', 'clearCacheItem' ),
                                       'purge-function' => array( 'expGraphQLResponseCache', 'clearCacheItem' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Global INI cache' ),
                                       'id' => 'global_ini',
                                       'tag' => array( 'ini' ),
                                       'enabled' => true,
                                       'path' => 'var/cache/ini',
                                       'function' => array( 'eZCache', 'clearGlobalINICache' ),
                                       'purge-function' => array( 'eZCache', 'clearGlobalINICache' ) ),
                                // The compiled custom tag cache (var/cache/customtags, expCustomTagRegistry): rebuilt
                                // by itself when content.ini changes; tagged ini so it goes with the settings
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Custom tag cache' ),
                                       'id' => 'customtags',
                                       'tag' => array( 'ini' ),
                                       'enabled' => true,
                                       'path' => 'var/cache/customtags',
                                       'function' => array( 'expCustomTagRegistry', 'clearCache' ),
                                       'purge-function' => array( 'expCustomTagRegistry', 'clearCache' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'INI cache' ),
                                       'id' => 'ini',
                                       'tag' => array( 'ini' ),
                                       'enabled' => true,
                                       'path' => 'ini',
                                       'function' => array( 'eZCache', 'clearSiteINICache' ),
                                       'purge-function' => array( 'eZCache', 'clearSiteINICache' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Codepage cache' ),
                                       'id' => 'codepage',
                                       'tag' => array( 'codepage' ),
                                       'enabled' => true,
                                       'path' => 'codepages' ),
/* Entry is disabled since it does not make sense to remove it, it is not a cache file.
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Expiry cache' ),
                                       'id' => 'expiry',
                                       'tag' => array( 'content', 'template' ),
                                       'enabled' => true,
                                       'path' => 'expiry.php',
                                       'function' => array( 'eZCache', 'clearExpiry' ) ),*/
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Class identifier cache' ),
                                       'id' => 'classid',
                                       'tag' => array( 'content' ),
                                       'expiry-key' => 'class-identifier-cache',
                                       'enabled' => true,
                                       'path' => false,
                                       'is-clustered' => true,
                                       'function' => array( 'eZCache', 'clearClassID' ),
                                       'purge-function' => array( 'eZCache', 'clearClassID' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Sort key cache' ),
                                       'id' => 'sortkey',
                                       'tag' => array( 'content' ),
                                       'expiry-key' => 'sort-key-cache',
                                       'enabled' => true,
                                       'path' => false,
                                       'function' => array( 'eZCache', 'clearSortKey' ),
                                       'purge-function' => array( 'eZCache', 'clearSortKey' ),
                                       'is-clustered' => true ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'URL alias cache' ),
                                       'id' => 'urlalias',
                                       'is-clustered' => true,
                                       'tag' => array( 'content' ),
                                       'enabled' => true,
                                       'path' => 'wildcard' ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Character transformation cache' ),
                                       'id' => 'chartrans',
                                       'tag' => array( 'i18n' ),
                                       'enabled' => true,
                                       'path' => 'trans' ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Image alias' ),
                                       'id' => 'imagealias',
                                       'tag' => array( 'image' ),
                                       'path' => false,
                                       'enabled' => true,
                                       'function' => array( 'eZCache', 'clearImageAlias' ),
                                       'purge-function' => array( 'eZCache', 'purgeImageAlias' ),
                                       'is-clustered' => true ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Template cache' ),
                                       'id' => 'template',
                                       'tag' => array( 'template' ),
                                       'enabled' => $ini->variable( 'TemplateSettings', 'TemplateCompile' ) == 'enabled',
                                       'path' => 'template',
                                       'function' => array( 'eZCache', 'clearTemplateCompileCache' ),
                                       'purge-function' => array( 'eZCache', 'clearTemplateCompileCache' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Template block cache' ),
                                       'id' => 'template-block',
                                       'is-clustered' => true,
                                       'tag' => array( 'template', 'content' ),
                                       'expiry-key' => 'global-template-block-cache',
                                       'enabled' => $ini->variable( 'TemplateSettings', 'TemplateCache' ) == 'enabled',
                                       'path' => 'template-block',
                                       'function' => array( 'eZCache', 'clearTemplateBlockCache' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Template override cache' ),
                                       'id' => 'template-override',
                                       'tag' => array( 'template' ),
                                       'enabled' => true,
                                       'path' => 'override',
                                       'function' => array( 'eZCache', 'clearTemplateOverrideCache' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Text to image cache' ),
                                       'id' => 'texttoimage',
                                       'tag' => array( 'template' ),
                                       'enabled' => $textToImageIni->variable( 'ImageSettings', 'UseCache' ) == 'enabled',
                                       'path' => $textToImageIni->variable( 'PathSettings', 'CacheDir' ),
                                       'function' => array( 'eZCache', 'clearTextToImageCache' ),
                                       'purge-function' => array( 'eZCache', 'purgeTextToImageCache' ),
                                       'is-clustered' => true ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'RSS cache' ),
                                       'id' => 'rss_cache',
                                       'is-clustered' => true,
                                       'tag' => array( 'content' ),
                                       'enabled' => true,
                                       'path' => 'rss' ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'User info cache' ),
                                       'id' => 'user_info_cache',
                                       'is-clustered' => true,
                                       'tag' => array( 'user' ),
                                       'expiry-key' => 'user-info-cache',
                                       'enabled' => true,
                                       'path' => 'user-info',
                                       'function' => array( 'eZCache', 'clearUserInfoCache' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Content tree menu (browser cache)' ),
                                       'id' => 'content_tree_menu',
                                       'tag' => array( 'content' ),
                                       'path' => false,
                                       'enabled' => true,
                                       'function' => array( 'eZCache', 'clearContentTreeMenu' ),
                                       'purge-function' => array( 'eZCache', 'clearContentTreeMenu' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'State limitations cache' ),
                                       'is-clustered' => true,
                                       'id' => 'state_limitations',
                                       'tag' => array( 'content' ),
                                       'expiry-key' => 'state-limitations',
                                       'enabled' => true,
                                       'path' => false,
                                       'function' => array( 'eZCache', 'clearStateLimitations' ),
                                       'purge-function' => array( 'eZCache', 'clearStateLimitations' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Content Language cache' ),
                                       'is-clustered' => true,
                                       'id' => 'content_language',
                                       'tag' => array( 'content' ),
                                       'enabled' => true,
                                       'path' => false,
                                       'function' => array( 'eZContentLanguage', 'expireCache' ),
                                       'purge-function' => array( 'eZContentLanguage', 'expireCache' ) ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Design base cache' ),
                                       'id' => 'design_base',
                                       'tag' => array( 'template' ),
                                       'enabled' => $ini->variable( 'DesignSettings', 'DesignLocationCache' ) == 'enabled',
                                       'path' => false,
                                       'function' => array( 'eZCache', 'clearDesignBaseCache' ),
                                       'purge-function' => array( 'eZCache', 'clearDesignBaseCache' ) ),
                                /**
                                 * caches the list of active extensions (per siteaccess and global)
                                 * @see eZExtension::activeExtensions()
                                 */
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Active extensions cache' ),
                                       'id' => 'active_extensions',
                                       'tag' => array( 'ini' ),
                                       'expiry-key' => 'active-extensions-cache',
                                       'enabled' => true,
                                       'path' => false,
                                       'function' => array( 'eZCache', 'clearActiveExtensions' ),
                                       'purge-function' => array( 'eZCache', 'clearActiveExtensions' ) ),

                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'TS Translation cache' ),
                                       'id' => 'translation',
                                       'tag' => array( 'i18n' ),
                                       'enabled' => true,
                                       'expiry-key' => 'ts-translation-cache',
                                       'path' => 'translation',
                                       'function' => array( 'eZCache', 'clearTSTranslationCache' )
                                ),
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'SSL Zones cache' ),
                                       'id' => 'sslzones',
                                       'tag' => array( 'ini' ),
                                       'enabled' => eZSSLZone::enabled(),
                                       'path' => false,
                                       'function' => array( 'eZSSLZone', 'clearCache' ),
                                       'purge-function' => array( 'eZSSLZone', 'clearCache' )
                                ),
                                // The compiled kernel service container (settings/kernelservices.ini): a recording
                                // of the extension activation per siteaccess. Last of the INI caches, so a compile
                                // on the command line reads the settings files afresh; a web request only removes
                                // it (each siteaccess records itself again on its next request).
                                array( 'name' => ezpI18n::tr( 'kernel/cache', 'Kernel services (compiled container)' ),
                                       'id' => 'kernelservices',
                                       'tag' => array( 'ini' ),
                                       'enabled' => class_exists( 'expKernelServiceCompiler' ) && expKernelServiceCompiler::cacheItemEnabled(),
                                       'path' => false,
                                       'function' => array( 'expKernelServiceCompiler', 'clearCacheItem' ),
                                       'purge-function' => array( 'expKernelServiceCompiler', 'clearCacheItem' )
                                ),
            );

            // Append cache items defined (in ini) by extensions, see site.ini[Cache] for details
            foreach ( $ini->variable( 'Cache', 'CacheItems' ) as $cacheItemKey )
            {
                $name = 'Cache_' . $cacheItemKey;
                if ( !$ini->hasSection( $name ) )
                {
                    eZDebug::writeWarning( "Missing site.ini section: '$name', skipping!", __METHOD__ );
                    continue;
                }

                $cacheItem = array();
                // the name an extension gives its cache is English, like the kernel's, and translated in the same context
                if ( $ini->hasVariable( $name, 'name' ) )
                    $cacheItem['name'] = ezpI18n::tr( 'kernel/cache', $ini->variable( $name, 'name' ) );
                else
                    $cacheItem['name'] = ucwords( $cacheItemKey );

                if ( $ini->hasVariable( $name, 'id' ) )
                    $cacheItem['id'] = $ini->variable( $name, 'id' );
                else
                    $cacheItem['id'] = $cacheItemKey;

                if ( $ini->hasVariable( $name, 'isClustered' ) )
                    $cacheItem['is-clustered'] = $ini->variable( $name, 'isClustered' );
                else
                    $cacheItem['is-clustered'] = false;

                if ( $ini->hasVariable( $name, 'tags' ) )
                    $cacheItem['tag'] = $ini->variable( $name, 'tags' );
                else
                    $cacheItem['tag'] = array();
                // never reached by a tag, even when an older settings override still gives it tags
                if ( self::isExplicitOnly( $cacheItem ) )
                    $cacheItem['tag'] = array();

                if ( $ini->hasVariable( $name, 'expiryKey' ) )
                    $cacheItem['expiry-key'] = $ini->variable( $name, 'expiryKey' );

                if ( $ini->hasVariable( $name, 'enabled' ) )
                    $cacheItem['enabled'] = $ini->variable( $name, 'enabled' );
                else
                    $cacheItem['enabled'] = true;

                if ( $ini->hasVariable( $name, 'path' ) )
                    $cacheItem['path'] = $ini->variable( $name, 'path' );
                else
                    $cacheItem['path'] = false;

                if ( $ini->hasVariable( $name, 'class' ) )
                    $cacheItem['function'] = array( $ini->variable( $name, 'class' ), 'clearCache' );

                if ( $ini->hasVariable( $name, 'purgeClass' ) )
                    $cacheItem['purge-function'] = array( $ini->variable( $name, 'purgeClass' ), 'purgeCache' );

                $cacheList[] = $cacheItem;
            }
        }
        return $cacheList;
    }

    /**
     * Goes through the cache info list $cacheInfoList and finds all the unique tags.
     *
     * @param bool|array $cacheInfoList If false the list will automatically be fetched, if multiple
     * eZCache functions are called it is a good idea to call fetchList() yourself and pass it as a parameter.
     *
     * @return array An array with tag strings.
     */
    static function fetchTagList( $cacheInfoList = false )
    {
        if ( !$cacheInfoList )
            $cacheInfoList = eZCache::fetchList();

        $tagEntries = array();
        foreach ( $cacheInfoList as $cacheInfo )
        {
            $tagList = $cacheInfo['tag'];
            if ( $tagList !== false && !self::isExplicitOnly( $cacheInfo ) )
                $tagEntries = array_merge( $tagEntries, $tagList );
        }
        return array_unique( $tagEntries );
    }

    /**
     * Goes through the cache info list $cacheInfoList and finds all the unique ids.
     *
     * @param bool|array $cacheInfoList If false the list will automatically be fetched, if multiple
     * eZCache functions are called it is a good idea to call fetchList() yourself and pass it as a parameter.
     *
     * @return array An array with id strings.
     */
    static function fetchIDList( $cacheInfoList = false )
    {
        if ( !$cacheInfoList )
            $cacheInfoList = eZCache::fetchList();

        $idList = array();
        foreach ( $cacheInfoList as $cacheInfo )
        {
            $idList[] = $cacheInfo['id'];
        }
        return $idList;
    }

    /**
     * Finds all cache entries using tag $tagName.
     *
     * @param string $tagName The tag name, or comma-separated list of names
     * @param bool|array $cacheInfoList The list of cache info per entry
     * @return array An array with cache items.
     */
    static function fetchByTag( $tagName, $cacheInfoList = false )
    {
        if ( !$cacheInfoList )
            $cacheInfoList = eZCache::fetchList();

        $cacheEntries = array();
        $tagList = explode( ',', $tagName );
        foreach ( $cacheInfoList as $cacheInfo )
        {
            // a cache cleared only by its id is never reached by a tag (self::$explicitOnly)
            if ( !is_array( $cacheInfo['tag'] ) || self::isExplicitOnly( $cacheInfo ) )
                continue;

            $matchingTags = array_intersect( $tagList, $cacheInfo['tag'] );
            if ( !empty( $matchingTags ) )
                $cacheEntries[] = $cacheInfo;
        }

        return $cacheEntries;
    }

    /**
     * Finds the first entry with the ID $id.
     *
     * @param string $id The entry id.
     * @param array|bool The list of cache info per entry
     * @return array The cache info structure.
     */
    static function fetchByID( $id, $cacheInfoList = false )
    {
        if ( !$cacheInfoList )
            $cacheInfoList = eZCache::fetchList();

        foreach ( $cacheInfoList as $cacheInfo )
        {
            if ( $cacheInfo['id'] == $id )
                return $cacheInfo;
        }
        return false;
    }

    /**
     * Finds the entries matching and ID in the list \a $idList.
     *
     * @param array $idList The list of cache ID
     * @param array|bool The list of cache info per entry
     * @return array An array with cache info structures.
     */
    static function fetchByIDList( $idList, $cacheInfoList = false )
    {
        if ( !$cacheInfoList )
            $cacheInfoList = eZCache::fetchList();

        $cacheList = array();
        foreach ( $cacheInfoList as $cacheInfo )
        {
            if ( in_array( $cacheInfo['id'], $idList ) )
                $cacheList[] = $cacheInfo;
        }
        return $cacheList;
    }

    /**
     * Clears all cache items.
     *
     * @param bool $cacheList
     * @return bool False when a cache could not be cleared; the others are cleared nonetheless,
     *              the paths of the failed ones are in lastRunFailedPaths()
     */
    static function clearAll( $cacheList = false )
    {
        $auditStart = microtime( true );
        if ( !$cacheList )
            $cacheList = eZCache::fetchList();

        $success = true;
        self::$lastRunFailedPaths = array();
        // Every cache moved aside before any of them is deleted
        eZCacheTrash::begin();
        try
        {
            foreach ( $cacheList as $cacheItem )
            {
                if ( !eZCache::clearItem( $cacheItem ) )
                    $success = false;
                self::$lastRunFailedPaths = array_merge( self::$lastRunFailedPaths, self::$failedPaths );
            }
        }
        finally
        {
            // Always, or the deferred deletes of this process never happen.
            eZCacheTrash::end();
        }
        self::auditCleared( 'all', array(), $cacheList, $auditStart );
        return $success;
    }

    /**
     * Records caches cleared on request (doc/eng-us/bc/6.0/audit.md, system.cache.clear). Never throws.
     *
     * @param string $how all, tag, id or purge
     * @param array $asked the tags or ids asked for
     * @param array $items the cache items cleared
     * @param float $start microtime of the start
     */
    static function auditCleared( $how, array $asked, array $items, $start )
    {
        if ( !class_exists( 'expAuditHook' ) )
            return;
        expAuditHook::emit( 'system.cache.clear', function () use ( $how, $asked, $items, $start ) {
            $ids = array();
            foreach ( $items as $item )
            {
                if ( isset( $item['id'] ) )
                    $ids[] = (string)$item['id'];
            }
            return array( 'object' => array( 'type' => 'cache', 'id' => $how === 'all' ? 'all' : implode( ',', array_map( 'strval', $asked ) ),
                                             'how' => $how ),
                          'after' => array( 'ids' => $ids, 'ms' => (int)round( ( microtime( true ) - $start ) * 1000 ) ) );
        } );
    }

    /**
     * Finds all cache item which has the tag \a $tagName and clears them.
     *
     * @param string $tagName The tag name
     * @param bool|array $cacheList The list of caches, default false
     * @return bool False when a cache could not be cleared, see clearAll()
     */
    static function clearByTag( $tagName, $cacheList = false )
    {
        $auditStart = microtime( true );
        if ( !$cacheList )
            $cacheList = eZCache::fetchList();

        $cacheItems = array();
        foreach ( $cacheList as $cacheItem )
        {
            if ( in_array( $tagName, $cacheItem['tag'] ) && !self::isExplicitOnly( $cacheItem ) )
                $cacheItems[] = $cacheItem;
        }
        $success = true;
        self::$lastRunFailedPaths = array();
        eZCacheTrash::begin();
        try
        {
            foreach ( $cacheItems as $cacheItem )
            {
                if ( !eZCache::clearItem( $cacheItem ) )
                    $success = false;
                self::$lastRunFailedPaths = array_merge( self::$lastRunFailedPaths, self::$failedPaths );
            }
        }
        finally
        {
            // Always, or the deferred deletes of this process never happen.
            eZCacheTrash::end();
        }
        self::auditCleared( 'tag', array( $tagName ), $cacheItems, $auditStart );
        return $success;
    }

    /**
     * Finds all cache item which has ID equal to one of the IDs in $idList.
     * You can also submit a single id to $idList.
     * A cache cleared only by its id (ezjscore-packer) brings the caches that name its files with it, cleared
     * right after it (withFollowingIDs()).
     *
     * @param array $idList The cache ID list
     * @param bool|array $cacheList The list of caches, default false
     * @return bool False when a cache could not be cleared, see clearAll()
     */
    static function clearByID( $idList, $cacheList = false )
    {
        $auditStart = microtime( true );
        if ( !$cacheList )
            $cacheList = eZCache::fetchList();

        $cacheItems = array();
        if ( !is_array( $idList ) )
            $idList = array( $idList );
        // in the order asked for, with the caches that follow a cache cleared only by its id right after it
        foreach ( self::withFollowingIDs( $idList ) as $id )
        {
            $cacheItem = self::fetchByID( $id, $cacheList );
            if ( $cacheItem )
                $cacheItems[] = $cacheItem;
        }
        $success = true;
        self::$lastRunFailedPaths = array();
        eZCacheTrash::begin();
        try
        {
            foreach ( $cacheItems as $cacheItem )
            {
                if ( !eZCache::clearItem( $cacheItem ) )
                    $success = false;
                self::$lastRunFailedPaths = array_merge( self::$lastRunFailedPaths, self::$failedPaths );
            }
        }
        finally
        {
            // Always, or the deferred deletes of this process never happen.
            eZCacheTrash::end();
        }
        self::auditCleared( 'id', $idList, $cacheItems, $auditStart );
        return $success;
    }

    /**
     *
     * Clears or purges the cache item $cacheItem.
     *
     * If $purge is true then the system will ensure the entries are removed from
     * local storage or database backend, otherwise it will use possible optimizations
     * which might only invalidate the cache entry directly or use global expiry values.
     *
     * @param $cacheItem Cache item array taken from fetchList()
     * @param $purge     Controls whether clearing/invalidation or purge is used.
     * @param $reporter  Callback which is called when the system has purged files from the system, called with filename and purge count as parameters.
     * @param $iterationSleep The amount of microseconds to sleep between each purge iteration, false means no sleep.
     * @param $iterationMax   The maximum number of items to purge in one iteration, false means use default limit.
     * @param $expiry         A timestamp which is matched against all cache items, if the modification of the cache is older than the expiry the cache is purged, false means no expiry checking.
     * @return bool False when the cache is still in place afterwards: a directory that could not be removed, a file
     *              that could not be deleted, a purge that failed or a clear function that returned false.
     *              The paths are in lastFailedPaths(). A clear function that returns nothing counts as success.
     */
    static function clearItem( $cacheItem, $purge = false, $reporter = false, $iterationSleep = false, $iterationMax = false, $expiry = false )
    {
        self::$failedPaths = array();
        // Get the global expiry value if one is set and compare it with supplied $expiry value.
        // Use the largest value of the two.
        if ( isset( $cacheItem['expiry-key'] ) )
        {
            $key = $cacheItem['expiry-key'];
            $expiryHandler = eZExpiryHandler::instance();
            $keyValue = $expiryHandler->getTimestamp( $key );
            if ( $keyValue !== false )
            {
                if ( $expiry !== false )
                    $expiry = max( $expiry, $keyValue );
                else
                    $expiry = $keyValue;
            }
        }

        $cacheItem['purge']          = $purge;
        $cacheItem['reporter']       = $reporter;
        $cacheItem['iterationSleep'] = $iterationSleep;
        $cacheItem['iterationMax']   = $iterationMax;
        $cacheItem['expiry']         = $expiry;
        // The compiled INI arrays may also live in Valkey (sevenx_valkey_cache, used by eZINI when the class exists):
        // clearing the INI caches on disk alone left them there, and every web host kept reading the old settings.
        // Not a listener: eZINI reads that cache by the class's name, and a listener is found in the settings that
        // cache holds, so a listener added to them would never be seen until the cache was cleared.
        if ( isset( $cacheItem['id'] ) && ( $cacheItem['id'] === 'ini' || $cacheItem['id'] === 'global_ini' ) )
            self::clearValkeyINICache();
        $success = self::clearItemStorage( $cacheItem );
        // Caches an extension keeps elsewhere (Valkey ...) are cleared with the kernel's own, whoever asked
        self::notifyCacheItemCleared( $cacheItem );
        return $success;
    }

    /**
     * Clears the storage of one cache item: its clear or purge function, or its files (clearItem()).
     *
     * @param array $cacheItem the item with 'purge', 'reporter', 'iterationSleep', 'iterationMax' and 'expiry' set
     * @return bool true when the cache is gone, false when a path stayed (lastFailedPaths()) or the function failed
     */
    private static function clearItemStorage( array $cacheItem )
    {
        $success = true;
        $purge          = $cacheItem['purge'];
        $reporter       = $cacheItem['reporter'];
        $iterationSleep = $cacheItem['iterationSleep'];
        $iterationMax   = $cacheItem['iterationMax'];
        $expiry         = $cacheItem['expiry'];
        $functionName = false;
        if ( $purge && isset( $cacheItem['purge-function'] ) )
            $functionName = 'purge-function';
        else if ( !$purge && isset( $cacheItem['function'] ) )
            $functionName = 'function';
        if ( $functionName )
        {
            $function = $cacheItem[$functionName];
            if ( is_callable( $function ) )
            {
                if ( call_user_func_array( $function, array( $cacheItem ) ) === false )
                    $success = false;
            }
            else
                eZDebug::writeError("Could not call cache item $functionName for id '$cacheItem[id]', is it a static public function?", __METHOD__ );
        }
        else
        {
            if ( !isset( $cacheItem['path'] ) || strlen( $cacheItem['path'] ) < 1 )
            {
                eZDebug::writeError( "No path specified for cache item '$cacheItem[name]', can not clear cache.", __METHOD__ );
                return false;
            }

            $cachePath = eZSys::cacheDirectory() . "/" . $cacheItem['path'];

            if ( isset( $cacheItem['is-clustered'] ) )
                $isClustered = $cacheItem['is-clustered'];
            else
                $isClustered = false;

            if ( $isClustered )
            {
                $fileHandler = eZClusterFileHandler::instance( $cachePath );
                if ( $purge )
                {
                    if ( $fileHandler->purge( $reporter, $iterationSleep, $iterationMax, $expiry ) === false )
                    {
                        self::$failedPaths[] = $cachePath;
                        $success = false;
                    }
                }
                // Only a cache on the local file system can be renamed aside
                else if ( $fileHandler instanceof eZFSFileHandler && is_dir( $cachePath ) )
                    eZCache::removeDirectory( $cachePath );
                else
                    $fileHandler->delete();
                return $success && !self::$failedPaths;
            }

            if ( !file_exists( $cachePath ) )
            {
                return true;
            }

            if ( is_file( $cachePath ) )
            {
                $handler = eZFileHandler::instance( false );
                $handler->unlink( $cachePath );
                if ( file_exists( $cachePath ) )
                    self::$failedPaths[] = $cachePath;
            }
            else
            {
                eZCache::removeDirectory( $cachePath );
            }
        }
        return $success && !self::$failedPaths;
    }

    /**
     * The paths of the caches the last clearItem() call could not remove.
     *
     * @return string[]
     */
    static function lastFailedPaths()
    {
        return self::$failedPaths;
    }

    /**
     * The paths of the caches the last clearAll(), clearByTag() or clearByID() call could not remove, collected over
     * all of its items.
     *
     * @return string[]
     */
    static function lastRunFailedPaths()
    {
        return self::$lastRunFailedPaths;
    }

    /**
     * Removes a cache directory on the local file system: renamed into the
     * cache directory's .cleanup-trash at once, so that nothing generated
     * meanwhile is caught by the delete, and deleted after the last cache of the
     * clear (see eZCacheTrash). Whatever
     * could not be moved, and everything with site.ini [FileSettings]
     * RenameBeforeDelete=disabled, is deleted file by file as before.
     *
     * @param string $path
     * @return bool True when the directory is gone afterwards or was never there. Otherwise the error is logged and
     *              the path is added to lastFailedPaths().
     */
    static function removeDirectory( $path )
    {
        if ( is_dir( $path ) && eZCacheTrash::isEnabled() && eZCacheTrash::discard( $path ) )
            return true;
        if ( eZDir::recursiveDelete( $path ) && !file_exists( $path ) && !is_link( $path ) )
            return true;
        eZDebug::writeError( "Cache directory not cleared: $path", __METHOD__ );
        self::$failedPaths[] = $path;
        return false;
    }

    /**
     * Removes the directory of a cache that is cleared by a timestamp. Called
     * after the timestamp is set, which stays what decides: whatever cannot be
     * moved aside is left for the cache_cleanup cronjob, never deleted file by
     * file here. Nothing happens with RenameExpiredCaches or RenameBeforeDelete
     * disabled, or with a cluster handler other than eZFSFileHandler, whose
     * files are not in this directory.
     *
     * $cleanupArea names the area in cachecleanup-state.json, so that the
     * cronjob does not move the same clear aside a second time.
     *
     * @param string $path
     * @param string|false $cleanupArea
     * @param int|false $expiry The timestamp just set
     */
    static function removeExpiredDirectory( $path, $cleanupArea = false, $expiry = false )
    {
        if ( !eZCacheTrash::removesExpiredCaches()
             || !( eZClusterFileHandler::instance() instanceof eZFSFileHandler )
             || !is_dir( $path ) )
        {
            return;
        }
        if ( eZCacheTrash::discard( $path ) && $cleanupArea !== false && $expiry !== false )
            eZCache::markCleanupHandled( $cleanupArea, $expiry );
    }

    /**
     * Records in cachecleanup-state.json that the clear at $expiry of
     * $cleanupArea ('view cache', 'cache-block') is handled, as the
     * cache_cleanup cronjob does after it moved one aside.
     *
     * @param string $cleanupArea
     * @param int $expiry
     */
    private static function markCleanupHandled( $cleanupArea, $expiry )
    {
        $stateFile = eZSys::cacheDirectory() . '/cachecleanup-state.json';
        $state = is_file( $stateFile ) ? json_decode( (string)file_get_contents( $stateFile ), true ) : null;
        if ( !is_array( $state ) )
            $state = array();
        $state[$cleanupArea] = (int)$expiry;
        eZFile::create( basename( $stateFile ), dirname( $stateFile ), json_encode( $state ), true );
    }

    /**
     * Sets the image alias timestamp to the current timestamp,
     * this causes all image aliases to be recreated on viewing.
     */
    static function clearImageAlias( $cacheItem )
    {
        $expiryHandler = eZExpiryHandler::instance();
        $expiryHandler->setTimestamp( 'image-manager-alias', time() );
        $expiryHandler->store();
        ezpEvent::getInstance()->notify( 'image/invalidateAliases' );
    }

    /**
     * Purges the image aliases of all ezimage attribute. The original image is
     * kept.
     *
     * @param array $cacheItem
     * @access public
     */
    static function purgeImageAlias( $cacheItem )
    {
        // 1. fetch ezcontentclass having an ezimage attribute
        // 2. fetch objects of these classes
        // 3. purge image alias for all version

        $imageContentClassAttributes = eZContentClassAttribute::fetchList(
            true,
            array(
                'data_type' => 'ezimage',
                'version' => eZContentClass::VERSION_STATUS_DEFINED
            )
        );
        $classIds = array();
        $attributeIdentifiersByClass = array();
        foreach ( $imageContentClassAttributes as $ccAttr )
        {
            $identifier = $ccAttr->attribute( 'identifier' );
            $ccId = $ccAttr->attribute( 'contentclass_id' );
            if ( !isset( $attributeIdentifiersByClass[$ccId] ) )
            {
                $attributeIdentifiersByClass[$ccId] = array();
            }
            $attributeIdentifiersByClass[$ccId][] = $identifier;
            $classIds[] = $ccId;

        }

        $subTreeParams = array(
            'ClassFilterType' => 'include',
            'ClassFilterArray' => $classIds,
            'MainNodeOnly' => true,
            'IgnoreVisibility' => true,
            'LoadDataMap' => false,
            'Limit' => 100,
            'Offset' => 0
        );
        $count = 0;
        while ( true )
        {
            $nodes = eZContentObjectTreeNode::subTreeByNodeID( $subTreeParams, 1 );
            if ( empty( $nodes ) )
            {
                break;
            }
            foreach ( $nodes as $node )
            {
                call_user_func( $cacheItem['reporter'], '', $count );
                $object = $node->attribute( 'object' );
                self::purgeImageAliasForObject(
                    $cacheItem, $object, $attributeIdentifiersByClass[$object->attribute( 'contentclass_id' )]
                );
                $count++;
            }
            eZContentObject::clearCache();
            $subTreeParams['Offset'] += $subTreeParams['Limit'];
        }
        self::clearImageAlias( $cacheItem );
    }

    /**
     * The purge the image aliases in all versions of the content object.
     *
     * @param array $cacheItem
     * @param eZContentObject $object
     * @param array $imageIdentifiers array of ezimage attribute identifiers
     */
    private static function purgeImageAliasForObject( array $cacheItem, eZContentObject $object, array $imageIdentifiers )
    {
        $versions = $object->attribute( 'versions' );
        foreach ( $versions as $version )
        {
            $dataMap = $version->attribute( 'data_map' );
            foreach ( $imageIdentifiers as $identifier )
            {
                $attr = $dataMap[$identifier];
                if ( !$attr instanceof eZContentObjectAttribute )
                {
                    eZDebug::writeError( "Missing attribute $identifier in object " . $object->attribute( 'id' ) . ", version " . $version->attribute( 'version' ) . ". This indicates data corruption.", __METHOD__ );
                }
                elseif ( $attr->attribute( 'has_content' ) )
                {
                    $attr->attribute( 'content' )->purgeAllAliases();
                }
            }
        }
    }

    /**
     * Sets the content tree menu timestamp to the current date and time,
     * this is used as a GET parameter in the content/treemenu requests and thus
     * forces a browser to load the content tree menu from a server rather than
     * to use a cached copy.
     */
    static function clearContentTreeMenu( $cacheItem )
    {
        $expiryHandler = eZExpiryHandler::instance();
        $expiryHandler->setTimestamp( 'content-tree-menu', time() );
        $expiryHandler->store();
    }

    /**
     * Removes all template block cache files and subtree entries.
     */
    static function clearTemplateBlockCache( $cacheItem )
    {
        $now = time();
        $expiryHandler = eZExpiryHandler::instance();
        $expiryHandler->setTimestamp( 'global-template-block-cache', $now );
        $expiryHandler->store();
        eZCache::removeExpiredDirectory( eZSys::cacheDirectory() . '/' . $cacheItem['path'], 'cache-block', $now );
    }

    /**
     * Removes all template override cache files, subtree entries
     * and clears in memory override cache.
     *
     * @since 4.2
    */
    static function clearTemplateOverrideCache( $cacheItem )
    {
        $cachePath = eZSys::cacheDirectory() . '/' . $cacheItem['path'];
        eZCache::removeDirectory( $cachePath );
        eZTemplateDesignResource::clearInMemoryOverrideArray();
    }

    /**
     * Clears all content class identifier cache files from var/cache.
     */
    static function clearClassID( $cacheItem )
    {
        $cachePath = eZSys::cacheDirectory();

        $fileHandler = eZClusterFileHandler::instance();
        $fileHandler->fileDelete( $cachePath, 'classidentifiers_' );
        $fileHandler->fileDelete( $cachePath, 'classattributeidentifiers_' );
        eZContentClass::expireCache();
        ezpEvent::getInstance()->notify( 'content/class/cache/all' );
    }

    /**
     * Clears all datatype sortkey cache files from var/cache.
     */
    static function clearSortKey( $cacheItem )
    {
        $cachePath = eZSys::cacheDirectory();

        $fileHandler = eZClusterFileHandler::instance();
        $fileHandler->fileDelete( $cachePath, 'sortkey_' );
    }

    /**
     * Clears all user-info caches by setting a new expiry value for the key *user-info-cache*.
     */
    static function clearUserInfoCache( $cacheItem )
    {
        eZExpiryHandler::increment( 'user-info-cache-sequence' );
        $handler = eZExpiryHandler::instance();
        $handler->setTimestamp( 'user-info-cache', time() );
        $handler->store();
        eZCache::removeExpiredDirectory( eZSys::cacheDirectory() . '/' . $cacheItem['path'] );
        ezpEvent::getInstance()->notify( 'user/cache/all' );
    }

    /**
     * Clears all content caches by setting a new expiry value for the key *content-view-cache*.
     */
    static function clearContentCache( $cacheItem )
    {
        eZExpiryHandler::increment( 'content-view-cache-sequence' );
        $now = time();
        $handler = eZExpiryHandler::instance();
        $handler->setTimestamp( 'content-view-cache', $now );
        $handler->store();
        eZCache::removeExpiredDirectory( eZSys::cacheDirectory() . '/' . $cacheItem['path'], 'view cache', $now );
        ezpEvent::getInstance()->notify( 'content/cache/all' );
    }

    /**
     * Makes every result in the SQL query cache stale (a new generation), in
     * every process that shares its state file.
     */
    static function clearQueryCache( $cacheItem )
    {
        if ( class_exists( 'eZDBQueryCache' ) )
            eZDBQueryCache::clearAll();
    }

    /**
     * Makes every page in the role-aware HTTP cache stale (a new generation);
     * the key, configuration and user records stay.
     */
    static function clearHttpCache( $cacheItem )
    {
        if ( class_exists( 'ezpHttpCacheListener' ) )
            ezpHttpCacheListener::purgeAll();
    }

    /**
     * Clears this installation's compiled INI arrays in Valkey, when the sevenx_valkey_cache extension keeps them there
     * (its class sevenxValkeyINICache exists and is enabled). Only this installation's own keys go: the extension's
     * clear() removes them by name and never touches the shared key prefix of other installations.
     *
     * @return bool true when a Valkey INI cache was cleared
     */
    static function clearValkeyINICache()
    {
        if ( !class_exists( 'sevenxValkeyINICache' ) )
            return false;
        $cache = sevenxValkeyINICache::instance();
        if ( !$cache->isEnabled() )
            return false;
        return (bool)$cache->clear();
    }

    /**
     * The cache clear listeners of site.ini [Cache] ClearListeners[] (expCacheClearListener): one object per class,
     * in the order listed. A class that does not exist (its extension is not active) is left out without a word; one
     * that is not an expCacheClearListener is left out with a warning.
     *
     * @return expCacheClearListener[]
     */
    static function clearListeners()
    {
        $ini = eZINI::instance();
        $classes = $ini->hasVariable( 'Cache', 'ClearListeners' ) ? $ini->variable( 'Cache', 'ClearListeners' ) : array();
        $listeners = array();
        foreach ( array_unique( is_array( $classes ) ? $classes : array() ) as $class )
        {
            if ( !is_string( $class ) || trim( $class ) === '' || !class_exists( trim( $class ) ) )
                continue;
            $class = trim( $class );
            if ( !is_subclass_of( $class, 'expCacheClearListener' ) )
            {
                eZDebug::writeWarning( "site.ini [Cache] ClearListeners[]=$class does not implement expCacheClearListener; skipped", __METHOD__ );
                continue;
            }
            $listeners[] = new $class();
        }
        return $listeners;
    }

    /**
     * Tells every cache clear listener that a cache item was cleared or purged (clearItem() does it for every item).
     *
     * @param array|string $cacheItem the item, or its id (an id that is not in the cache list is ignored)
     */
    static function notifyCacheItemCleared( $cacheItem )
    {
        if ( !is_array( $cacheItem ) )
            $cacheItem = eZCache::fetchByID( $cacheItem );
        if ( !is_array( $cacheItem ) )
            return;
        if ( !isset( $cacheItem['purge'] ) )
            $cacheItem['purge'] = false;
        self::notifyClearListeners( 'cacheItemCleared', $cacheItem );
    }

    /**
     * Tells every cache clear listener that the view caches of these nodes were cleared for a content change
     * (eZContentCacheManager).
     *
     * @param array $nodeIDList
     */
    static function notifyNodeCachesCleared( array $nodeIDList )
    {
        if ( !empty( $nodeIDList ) )
            self::notifyClearListeners( 'nodeCachesCleared', array_values( $nodeIDList ) );
    }

    /**
     * Calls $method of every listener. A listener that throws is reported (a warning in the debug output, and on the
     * command line) and the others are still called: a cache server that does not answer never stops a clear.
     *
     * @param string $method
     * @param array $argument
     */
    private static function notifyClearListeners( $method, array $argument )
    {
        foreach ( self::clearListeners() as $listener )
        {
            try
            {
                $listener->$method( $argument );
            }
            catch ( Throwable $e )
            {
                $message = get_class( $listener ) . "::$method() failed, its caches may not be cleared: " . $e->getMessage();
                eZDebug::writeWarning( $message, __METHOD__ );
                if ( PHP_SAPI === 'cli' && empty( $_SERVER['REQUEST_URI'] ) && class_exists( 'eZCLI' ) )
                    eZCLI::instance()->warning( $message );
            }
        }
    }

    /**
     * Clear global ini cache
     */
    static function clearGlobalINICache( $cacheItem )
    {
        eZCache::removeDirectory( $cacheItem['path'] );
    }

    /**
     * Clear the INI cache the current site reads: the directory eZINI uses (shared, or the site's own with
     * INICacheDir=site) and the INI directory of the site's cache directory when that is another one.
     *
     * @return bool
     */
    static function clearSiteINICache( $cacheItem )
    {
        $iniDirectory = rtrim( eZINI::configCacheDirectory(), '/' );
        $iniRealPath = realpath( $iniDirectory );
        $result = eZCache::removeDirectory( $iniDirectory );
        $siteDirectory = eZSys::cacheDirectory() . '/ini';
        if ( $siteDirectory[0] !== '/' )
            $siteDirectory = eZSys::rootDir() . '/' . $siteDirectory;
        $siteRealPath = realpath( $siteDirectory );
        if ( $siteRealPath !== false && is_dir( $siteDirectory ) && $siteRealPath !== $iniRealPath )
            $result = eZCache::removeDirectory( $siteDirectory ) && $result;
        return $result;
    }

    /**
     * Clear Template Compile cache
     */
    static function clearTemplateCompileCache()
    {
        eZCache::removeDirectory( eZTemplateCompiler::compilationDirectory() );
    }

    /**
     * Clear texttoimage cache
     */
    static function clearTextToImageCache( $cacheItem )
    {
        $fileHandler = eZClusterFileHandler::instance( $cacheItem['path'] );
        // Only a cache on the local file system can be renamed aside
        if ( $fileHandler instanceof eZFSFileHandler && is_dir( $cacheItem['path'] ) )
            eZCache::removeDirectory( $cacheItem['path'] );
        else
            $fileHandler->delete();
    }

    /**
     * Purge texttoimage cache
     */
    static function purgeTextToImageCache( $cacheItem )
    {
        $fileHandler = eZClusterFileHandler::instance( $cacheItem['path'] );
        $fileHandler->purge();
    }

    /**
     * Clears all state limitation cache files.
     */
    static function clearStateLimitations( $cacheItem )
    {
        $cachePath = eZSys::cacheDirectory();

        $fileHandler = eZClusterFileHandler::instance();
        $fileHandler->fileDelete( $cachePath, 'statelimitations_' );
        ezpEvent::getInstance()->notify( 'content/state/cache/all' );
    }

    /**
     * Clears active extensions list cache
     */
    static function clearActiveExtensions( $cacheItem )
    {
        $handler = eZExpiryHandler::instance();
        $handler->setTimestamp( $cacheItem['expiry-key'], time() );
        $handler->store();

        eZExtension::clearActiveExtensionsCache();
        eZExtension::clearActiveExtensionsMemoryCache();
    }

    /**
     * Clears the design base cache
     *
     * @param $cacheItem array the cache item that describes the cache tag/id
     */
    public static function clearDesignBaseCache( $cacheItem )
    {
        eZClusterFileHandler::instance()->fileDelete(
            eZSys::cacheDirectory(),
            eZTemplateDesignResource::DESIGN_BASE_CACHE_NAME
        );
    }

    /**
     * Clears the .ts translation cache
     * @param array $cacheItem
     * @return void
     */
    public static function clearTSTranslationCache( $cacheItem )
    {
        eZTSTranslator::expireCache();
        // A SharedTranslationCacheDir is shared with other installations, and
        // stays theirs to clear
        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'RegionalSettings', 'SharedTranslationCacheDir' )
             || trim( $ini->variable( 'RegionalSettings', 'SharedTranslationCacheDir' ) ) === '' )
        {
            eZCache::removeExpiredDirectory( eZSys::cacheDirectory() . '/' . $cacheItem['path'] );
        }
    }
}
