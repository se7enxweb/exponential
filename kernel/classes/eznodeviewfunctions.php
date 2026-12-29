<?php
/**
 * File containing the eZNodeviewfunctions class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZNodeviewfunctions eznodeviewfunctions.php
  \brief The class eZNodeviewfunctions does

*/

class eZNodeviewfunctions
{
    // Deprecated function for generating the view cache
    static function generateNodeView( $tpl, $node, $object, $languageCode, $viewMode, $offset,
                                      $cacheDir, $cachePath, $viewCacheEnabled,
                                      $viewParameters = array( 'offset' => 0, 'year' => false, 'month' => false, 'day' => false ),
                                      $collectionAttributes = false, $validation = false )
    {
        $cacheFile = eZClusterFileHandler::instance( $cachePath );
        $args = compact( "tpl", "node", "object", "languageCode", "viewMode", "offset",
                         "viewCacheEnabled",
                         "viewParameters",
                         "collectionAttributes", "validation" );
        $Result = $cacheFile->processCache( null, // no retrieve, only generate is called
                                            array( 'eZNodeviewfunctions', 'generateCallback' ),
                                            null,
                                            null,
                                            $args );
        return $Result;
    }

    // Note: This callback is needed to generate the array which is returned
    //       back to eZClusterFileHandler for processing.
    static function generateCallback( $file, $args )
    {
        extract( $args );
        $before = eZExpiryHandler::currentValues( array( 'content-view-cache', 'content-view-cache-sequence' ) );

        $res = eZNodeViewFunctions::generateNodeViewData( $tpl, $node, $object, $languageCode, $viewMode, $offset,
                                                          $viewParameters, $collectionAttributes, $validation );


        // Check if cache time = 0 (viewcache disabled)
        $store = $res['cache_ttl'] != 0;
        // or if explicitly turned off
        if ( !$viewCacheEnabled )
            $store = false;
        // A render that overlapped a clear of the view cache may hold data read before it: it is only returned
        if ( $store && eZExpiryHandler::changedSince( $before ) )
            $store = false;
        $retval = array( 'content' => $res,
                         'scope'   => 'viewcache',
                         'store'   => $store );
        if ( $store )
            $retval['binarydata'] = serialize( $res );

        return $retval;
    }

    /**
     * The design keys of a node view (the Match[] keys of override.ini): what generateNodeViewData() gives the
     * templates of content/view, and what the operation view.resolve matches the overrides with.
     *
     * @param eZContentObjectTreeNode $node
     * @param eZContentObject $object
     * @param string $viewMode
     * @param int $offset
     * @param eZSection|null|false $section the object's section; false: fetched here
     * @return array a list of array( key, value ), for eZTemplateDesignResource::setKeys()
     */
    static function nodeViewKeys( eZContentObjectTreeNode $node, eZContentObject $object, $viewMode, $offset, $section = false )
    {
        if ( $section === false )
            $section = eZSection::fetch( $object->attribute( 'section_id' ) );
        $navigationPartIdentifier = $section ? $section->attribute( 'navigation_part_identifier' ) : null;
        $sectionIdentifier = $section ? $section->attribute( 'identifier' ) : null;

        $keyArray = array( array( 'object', $object->attribute( 'id' ) ),
                           array( 'node', $node->attribute( 'node_id' ) ),
                           array( 'parent_node', $node->attribute( 'parent_node_id' ) ),
                           array( 'class', $object->attribute( 'contentclass_id' ) ),
                           array( 'class_identifier', $node->attribute( 'class_identifier' ) ),
                           array( 'view_offset', $offset ),
                           array( 'viewmode', $viewMode ),
                           array( 'remote_id', $object->attribute( 'remote_id' ) ),
                           array( 'node_remote_id', $node->attribute( 'remote_id' ) ),
                           array( 'navigation_part_identifier', $navigationPartIdentifier ),
                           array( 'depth', $node->attribute( 'depth' ) ),
                           array( 'url_alias', $node->attribute( 'url_alias' ) ),
                           array( 'class_group', $object->attribute( 'match_ingroup_id_list' ) ),
                           array( 'state', $object->attribute( 'state_id_array' ) ),
                           array( 'state_identifier', $object->attribute( 'state_identifier_array' ) ),
                           array( 'section', $object->attribute( 'section_id' ) ),
                           array( 'section_identifier', $sectionIdentifier ) );

        $parentNode = $node->attribute( 'parent' );
        if ( is_object( $parentNode ) )
        {
            $parentNodeRemoteID = $parentNode->attribute( 'remote_id' );
            $keyArray[] = array( 'parent_node_remote_id', $parentNodeRemoteID );

            $parentObject = $parentNode->attribute( 'object' );
            if ( is_object( $parentObject ) )
            {
                $parentObjectRemoteID = $parentObject->attribute( 'remote_id' );
                $keyArray[] = array( 'parent_object_remote_id', $parentObjectRemoteID );

                $parentClass = $parentObject->contentClass();
                if ( is_object( $parentClass ) )
                {
                    $parentClassID = $parentClass->attribute( 'id' );
                    $parentClassIdentifier = $parentClass->attribute( 'identifier' );

                    $keyArray[] = array( 'parent_class', $parentClassID );
                    $keyArray[] = array( 'parent_class_identifier', $parentClassIdentifier );
                }
            }
        }

        return $keyArray;
    }

    /**
     * Generate result data for a node view
     *
     * @param eZTemplate $tpl
     * @param eZContentObjectTreeNode $node
     * @param eZContentObject $object
     * @param bool|string $languageCode
     * @param string $viewMode
     * @param int $offset
     * @param array $viewParameters
     * @param bool|array $collectionAttributes
     * @param bool $validation
     * @return array Result array for view
     */
    static function generateNodeViewData( eZTemplate $tpl, eZContentObjectTreeNode $node, eZContentObject $object, $languageCode, $viewMode, $offset,
                                          array $viewParameters = array( 'offset' => 0, 'year' => false, 'month' => false, 'day' => false ),
                                          $collectionAttributes = false, $validation = false )
    {
        // The layout key is always there for the node's templates: the layout of layout/set when one is
        // used, '' otherwise, so an override can tell a layout view from the normal one (Match[layout]).
        // Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 856a95e240), Copyright (C) Mugo Web, GPL v2
        $res = eZTemplateDesignResource::instance();
        $res->setKeyValue( 'layout', '', false );

        $section = eZSection::fetch( $object->attribute( 'section_id' ) );
        if ( $section )
        {
            $navigationPartIdentifier = $section->attribute( 'navigation_part_identifier' );
            $sectionIdentifier = $section->attribute( 'identifier' );
        }
        else
        {
            $navigationPartIdentifier = null;
            $sectionIdentifier = null;
        }

        $keyArray = self::nodeViewKeys( $node, $object, $viewMode, $offset, $section ? $section : null );
        $res->setKeys( $keyArray );
        $parentKeys = array( 'parent_class' => false, 'parent_class_identifier' => false,
                             'parent_node_remote_id' => false, 'parent_object_remote_id' => false );
        foreach ( $keyArray as $key )
        {
            if ( array_key_exists( $key[0], $parentKeys ) )
                $parentKeys[$key[0]] = $key[1];
        }
        $parentClassID = $parentKeys['parent_class'];
        $parentClassIdentifier = $parentKeys['parent_class_identifier'];
        $parentNodeRemoteID = $parentKeys['parent_node_remote_id'];
        $parentObjectRemoteID = $parentKeys['parent_object_remote_id'];

        if ( $languageCode )
        {
            $oldLanguageCode = $node->currentLanguage();
            $node->setCurrentLanguage( $languageCode );
        }

        if ( isset( $viewParameters['_custom'] ) )
        {
            foreach ( $viewParameters['_custom'] as $customVarName => $customValue )
            {
                $tpl->setVariable( $customVarName, $customValue );
            }

            unset( $viewParameters['_custom'] );
        }

        $tpl->setVariable( 'node', $node );
        $tpl->setVariable( 'viewmode', $viewMode );
        $tpl->setVariable( 'language_code', $languageCode );
        $tpl->setVariable( 'view_parameters', $viewParameters );
        $tpl->setVariable( 'collection_attributes', $collectionAttributes );
        $tpl->setVariable( 'validation', $validation );
        $tpl->setVariable( 'persistent_variable', false );

        $parents = $node->attribute( 'path' );

        $path = array();
        $titlePath = array();
        foreach ( $parents as $parent )
        {
            $path[] = array( 'text' => $parent->attribute( 'name' ),
                             'url' => '/content/view/full/' . $parent->attribute( 'node_id' ),
                             'url_alias' => $parent->attribute( 'url_alias' ),
                             'node_id' => $parent->attribute( 'node_id' ) );
        }

        $titlePath = $path;
        $path[] = array( 'text' => $object->attribute( 'name' ),
                         'url' => false,
                         'url_alias' => false,
                         'node_id' => $node->attribute( 'node_id' ) );

        $titlePath[] = array( 'text' => $object->attribute( 'name' ),
                              'url' => false,
                              'url_alias' => false );

        $tpl->setVariable( 'node_path', $path );

        $event = ezpEvent::getInstance();
        $event->notify( 'content/pre_rendering', array( $node, $tpl, $viewMode ) );

        $Result = array();
        // What {cache_until()} calls of the view's templates ask for is kept with the view (expCacheUntil)
        $cacheUntilScope = class_exists( 'expCacheUntil' ) ? expCacheUntil::beginScope() : null;
        try
        {
            $Result['content']     = $tpl->fetch( 'design:node/view/' . $viewMode . '.tpl' );
        }
        finally
        {
            $cacheUntil = $cacheUntilScope !== null ? expCacheUntil::endScope( $cacheUntilScope ) : null;
        }
        $Result['view_parameters'] = $viewParameters;
        $Result['path']            = $path;
        $Result['title_path']      = $titlePath;
        $Result['section_id']      = $object->attribute( 'section_id' );
        $Result['node_id']         = $node->attribute( 'node_id' );
        $Result['navigation_part'] = $navigationPartIdentifier;

        $contentInfoArray = array();
        $contentInfoArray['object_id']        = $object->attribute( 'id' );
        $contentInfoArray['node_id']          = $node->attribute( 'node_id' );
        $contentInfoArray['parent_node_id']   = $node->attribute( 'parent_node_id' );
        $contentInfoArray['class_id']         = $object->attribute( 'contentclass_id' );
        $contentInfoArray['class_identifier'] = $node->attribute( 'class_identifier' );
        $contentInfoArray['remote_id']        = $object->attribute( 'remote_id' );
        $contentInfoArray['node_remote_id']   = $node->attribute( 'remote_id' );
        $contentInfoArray['offset']           = $offset;
        $contentInfoArray['viewmode']         = $viewMode;
        $contentInfoArray['navigation_part_identifier'] = $navigationPartIdentifier;
        $contentInfoArray['node_depth']       = $node->attribute( 'depth' );
        $contentInfoArray['url_alias']        = $node->attribute( 'url_alias' );
        $contentInfoArray['current_language'] = $object->attribute( 'current_language' );
        $contentInfoArray['language_mask']    = $object->attribute( 'language_mask' );

        $contentInfoArray['main_node_id']   = $node->attribute( 'main_node_id' );
        $contentInfoArray['main_node_url_alias'] = false;
        // Add url alias for main node if it is not current node and user has access to it
        if ( !$node->isMain() )
        {
            $mainNode = $object->mainNode();
            // an object whose main location is gone (a removed or not yet published main node) has no main node
            if ( $mainNode instanceof eZContentObjectTreeNode && $mainNode->canRead() )
            {
                $contentInfoArray['main_node_url_alias'] = $mainNode->attribute( 'url_alias' );
            }
        }

        $contentInfoArray['persistent_variable'] = false;
        if ( $tpl->variable( 'persistent_variable' ) !== false )
        {
            $contentInfoArray['persistent_variable'] = $tpl->variable( 'persistent_variable' );
            $keyArray[] = array( 'persistent_variable', $contentInfoArray['persistent_variable'] );
            $res->setKeys( $keyArray );
        }
        $contentInfoArray['class_group']             = $object->attribute( 'match_ingroup_id_list' );
        $contentInfoArray['state']                   = $object->attribute( 'state_id_array' );
        $contentInfoArray['state_identifier']        = $object->attribute( 'state_identifier_array' );
        $contentInfoArray['section_identifier']      = $sectionIdentifier;
        $contentInfoArray['parent_class_id']         = $parentClassID;
        $contentInfoArray['parent_class_identifier'] = $parentClassIdentifier;
        $contentInfoArray['parent_node_remote_id']   = $parentNodeRemoteID;
        $contentInfoArray['parent_object_remote_id'] = $parentObjectRemoteID;

        $Result['content_info'] = $contentInfoArray;

        // Store which templates were used to make this cache.
        $Result['template_list'] = $tpl->templateFetchList();

        // Check if time to live is set in template
        if ( $tpl->hasVariable( 'cache_ttl' ) )
        {
            $cacheTTL = $tpl->variable( 'cache_ttl' );
        }

        if ( !isset( $cacheTTL ) )
        {
            $cacheTTL = -1;
        }

        $Result['cache_ttl'] = $cacheTTL;

        // The expiry of the view, absolute: the earliest {cache_until()} of its templates and cache_ttl as
        // time() + cache_ttl. Kept in the cache file, so a replay hands the caches after it the time that is left
        // (contentViewRetrieve()), not the lifetime the view had when it was generated
        if ( $cacheUntilScope !== null )
        {
            $cacheExpires = self::viewExpiry( $cacheUntil, $cacheTTL, expCacheUntil::now() );
            if ( $cacheExpires !== null )
            {
                $Result['cache_expires'] = $cacheExpires['expires'];
                if ( $cacheExpires['source'] !== '' )
                    $Result['cache_expires_source'] = $cacheExpires['source'];
                // and the page: cache_ttl reaches the request here, a cache_until() call reached it when it ran
                expCacheUntil::limit( $cacheExpires['expires'], $cacheExpires['source'] );
                if ( $cacheExpires['expires'] <= expCacheUntil::now() )
                    $cacheTTL = $Result['cache_ttl'] = 0;
            }
        }

        // if cache_ttl is set to 0 from the template, we need to add a no-cache advice
        // to the node's data. That way, the retrieve callback on the next calls
        // will be able to determine earlier that no cache generation should be started
        // for this node
        if ( $cacheTTL == 0 )
        {
            $Result['no_cache'] = true;
        }

        if ( $languageCode )
        {
            $node->setCurrentLanguage( $oldLanguageCode );
        }

        return $Result;
    }

    /**
     * The absolute expiry of a generated view: the earlier of what its templates asked for with {cache_until()}
     * and cache_ttl ({set-block scope=root variable=cache_ttl}) taken as $now + cache_ttl; 0 for cache_ttl=0.
     *
     * @param array|null $cacheUntil what expCacheUntil::endScope() returned for the view
     * @param int $cacheTTL -1 when not set
     * @param int $now
     * @return array|null array( 'expires' => int, 'source' => string ), null when the view has no expiry
     */
    static function viewExpiry( $cacheUntil, $cacheTTL, $now )
    {
        $expires = null;
        $source = '';
        if ( is_array( $cacheUntil ) && $cacheUntil['expires'] !== null )
        {
            $expires = (int)$cacheUntil['expires'];
            $source = (string)$cacheUntil['source'];
        }
        if ( is_numeric( $cacheTTL ) && (int)$cacheTTL >= 0 )
        {
            $ttlExpires = (int)$cacheTTL === 0 ? 0 : (int)$now + (int)$cacheTTL;
            if ( $expires === null || $ttlExpires < $expires )
            {
                $expires = $ttlExpires;
                $source = 'cache_ttl=' . (int)$cacheTTL;
            }
        }
        return $expires === null ? null : array( 'expires' => $expires, 'source' => $source );
    }

    /**
     * When a view cache entry expires: its cache_expires, or for an entry written before 6.0.15 its file time plus
     * cache_ttl; null when it has no expiry of its own.
     *
     * @param array $result the cached $Result
     * @param int $mtime the time the cache file was written
     * @return int|null
     */
    static function cachedViewExpiry( array $result, $mtime )
    {
        if ( isset( $result['cache_expires'] ) && is_numeric( $result['cache_expires'] ) )
            return (int)$result['cache_expires'];
        $cacheTTL = isset( $result['cache_ttl'] ) ? $result['cache_ttl'] : -1;
        if ( is_numeric( $cacheTTL ) && (int)$cacheTTL > 0 )
            return (int)$mtime + (int)$cacheTTL;
        return null;
    }

    /**
     * Gives the page the expiry of the view it was replayed from (cachedViewExpiry()), so the caches after the view
     * cache keep the page for the time that is left and not for their own full lifetime. Every reader of the view
     * cache calls it on a hit: contentViewRetrieve() for the files and content/view for the cache shared in Valkey.
     *
     * @param array $result the cached $Result
     * @param int $mtime the time the view was stored; now, when it is not known
     * @return int|null the expiry, null when the view has none of its own
     */
    static function limitToCachedView( array $result, $mtime )
    {
        $expires = self::cachedViewExpiry( $result, $mtime );
        if ( $expires !== null && class_exists( 'expCacheUntil' ) )
            expCacheUntil::limit( $expires, isset( $result['cache_expires_source'] )
                                            ? 'view cache: ' . $result['cache_expires_source'] : 'view cache' );
        return $expires;
    }

    /**
     * How long a generated view is kept in the view cache shared in Valkey (sevenx_valkey_cache), in seconds;
     * false when it is not stored at all.
     *
     * Not stored: a render that may not be kept ('store' false: the cache said no_cache, or the view cache was
     * cleared during the render), a view rendered while the database failed the request (expCacheStoreGuard), a
     * view whose template set cache_ttl=0 (no_cache), and a view whose expiry
     * ({cache_until()}, cache_expires) has already come. A positive cache_ttl is the lifetime, otherwise
     * $default; an earlier cache_expires shortens it.
     *
     * @param array $data what contentViewGenerate() returned ('content' => the view's $Result, 'store')
     * @param int $now
     * @param int $default the lifetime of a view without cache_ttl
     * @return int|false
     */
    static function sharedViewCacheLifetime( $data, $now, $default = 3600 )
    {
        if ( !is_array( $data ) || empty( $data['store'] ) || !isset( $data['content'] ) || !is_array( $data['content'] ) )
            return false;
        // a view rendered while the database failed the request may lack parts: never kept (expCacheStoreGuard)
        if ( class_exists( 'expCacheStoreGuard' ) && !expCacheStoreGuard::allowStore( 'viewcache', 'viewcache', $data['content'] ) )
            return false;
        $result = $data['content'];
        if ( !empty( $result['no_cache'] ) )
            return false;
        $cacheTTL = isset( $result['cache_ttl'] ) && is_numeric( $result['cache_ttl'] ) ? (int)$result['cache_ttl'] : -1;
        if ( isset( $result['cache_ttl'] ) && $cacheTTL === 0 )
            return false;
        $lifetime = $cacheTTL > 0 ? $cacheTTL : (int)$default;
        if ( isset( $result['cache_expires'] ) && is_numeric( $result['cache_expires'] ) )
        {
            $left = (int)$result['cache_expires'] - (int)$now;
            if ( $left <= 0 )
                return false;
            $lifetime = min( $lifetime, $left );
        }
        return $lifetime;
    }

    /**
     * The ViewCacheTweaks of a node (site.ini [ContentSettings] ViewCacheTweaks[<node id>], else ViewCacheTweaks[global]),
     * '' when none is set.
     *
     * @param int|null $nodeID null: the global tweaks only
     * @return string
     */
    static function viewCacheTweak( $nodeID = null )
    {
        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'ContentSettings', 'ViewCacheTweaks' ) )
        {
            return '';
        }
        $viewCacheTweaks = $ini->variable( 'ContentSettings', 'ViewCacheTweaks' );
        if ( $nodeID !== null && isset( $viewCacheTweaks[$nodeID] ) )
        {
            return (string)$viewCacheTweaks[$nodeID];
        }
        return isset( $viewCacheTweaks['global'] ) ? (string)$viewCacheTweaks['global'] : '';
    }

    /**
     * The parts of a content view cache key that depend on the user, as generateViewCacheFile() puts them in the key:
     * userroles (role ids), userlimitedlist (values of limited assignments), discountlist and, when the user chose
     * another interface (expUISwitch), uiswitch. A ViewCacheTweak ignore_userroles, ignore_userlimitedlist or
     * ignore_discountlist leaves its part out. userlimitedlist also holds the user, and the locations of the user's
     * groups, when a policy for reading is limited to Owner or Group (eZUser::limitValueList()); with
     * ignore_userlimitedlist these stay as userpersonal. Two users with the same parts share the cache files of every view, as
     * far as the parts of the view itself (preferences of CachedViewPreferences, keys of content/view/cachekeys
     * listeners) do not differ.
     *
     * @param eZUser $user
     * @param string $viewCacheTweak
     * @return array name => string
     */
    static function userCacheKeys( $user, $viewCacheTweak = '' )
    {
        $keys = array();
        if ( strpos( $viewCacheTweak, 'ignore_userroles' ) === false )
        {
            $keys['userroles'] = implode( '.', $user->roleIDList() ?? [] );
        }

        if ( strpos( $viewCacheTweak, 'ignore_userlimitedlist' ) === false )
        {
            $keys['userlimitedlist'] = implode( '.', $user->limitValueList() ?? [] );
        }
        else
        {
            // The tweak leaves out the assignments; a user whose rights depend on who the user is keeps pages apart
            $personal = preg_grep( '/^(user|groups):/', $user->limitValueList() ?? [] );
            if ( $personal )
                $keys['userpersonal'] = implode( '.', $personal );
        }

        if ( strpos( $viewCacheTweak, 'ignore_discountlist' ) === false )
        {
            $keys['discountlist'] = implode( '.', eZUserDiscountRule::fetchIDListByUserID( $user->attribute( 'contentobject_id' ) ) ?? [] );
        }

        // the signed-in user's interface choices (expUISwitch: another interface language, ...); only when one is
        // applied, so every other cache file keeps its name
        if ( !empty( $GLOBALS['expUISwitchVariantKey'] ) )
        {
            $keys['uiswitch'] = (string)$GLOBALS['expUISwitchVariantKey'];
        }
        return $keys;
    }

    /**
     * The part userpreferences of a view cache key: for each preference of a CachedViewPreferences list
     * ("name=default;name2"), "p:name=value;" with the user's value, else with the default; a preference with neither
     * adds nothing.
     *
     * @param string $preferenceList a value of site.ini [ContentSettings] CachedViewPreferences[]
     * @param array $values the user's preferences (eZPreferences::values()), name => value
     * @return string
     */
    static function userPreferencesKey( $preferenceList, array $values )
    {
        $pString = '';
        foreach ( explode( ';', (string)$preferenceList ) as $pref )
        {
            $pref = explode( '=', $pref );
            if ( isset( $pref[0] ) )
            {
                if ( isset( $values[$pref[0]] ) )
                    $pString .= 'p:' . $pref[0] . '='. $values[$pref[0]]. ';';
                else if ( isset( $pref[1] ) )
                    $pString .= 'p:' . $pref[0] . '='. $pref[1]. ';';
            }
        }
        return $pString;
    }

    static function generateViewCacheFile( $user, $nodeID, $offset, $layout, $language, $viewMode, $viewParameters = false, $cachedViewPreferences = false, $viewCacheTweak = '' )
    {
        $cacheNameExtra = '';
        $ini = eZINI::instance();

        if ( !$language )
        {
            $language = false;
        }

        if ( !$viewCacheTweak )
        {
            $viewCacheTweak = self::viewCacheTweak( $nodeID );
        }

        // should we use current siteaccess or let several siteaccesse share cache?
        if ( strpos( $viewCacheTweak, 'ignore_siteaccess_name' ) === false )
        {
            $currentSiteAccess = $GLOBALS['eZCurrentAccess']['name'];
        }
        else
        {
            $currentSiteAccess = $ini->variable( 'SiteSettings', 'DefaultAccess' );
        }

        // Named keys, so a listener of content/view/cachekeys can find them; the hash reads the values only
        $cacheHashArray = array( 'node_id' => $nodeID,
                                 'viewmode' => $viewMode,
                                 'language' => $language,
                                 'offset' => $offset,
                                 'layout' => $layout );

        // several user related cache tweaks (userCacheKeys(): the same parts the debug bar shows as the user's cache
        // profile); kept in their places, so the file names stay as they were
        $userKeys = self::userCacheKeys( $user, $viewCacheTweak );
        foreach ( array( 'userroles', 'userlimitedlist', 'userpersonal', 'discountlist' ) as $key )
        {
            if ( array_key_exists( $key, $userKeys ) )
            {
                $cacheHashArray[$key] = $userKeys[$key];
            }
        }

        $cacheHashArray['access_path'] = eZSys::indexFile();

        // The directory the index file was reached through and a host other than SiteURL's: ezurl writes both into
        // the links of the page, so a page rendered at https://example.com/clone.example.com/about or on another
        // host of a wildcard never reaches https://example.com/about. Only added when not empty, so the file names
        // at the root of the siteaccess's own host stay as they were
        $linkScope = eZSys::linkScopeKey();
        if ( $linkScope !== '' )
            $cacheHashArray['link_scope'] = $linkScope;

        if ( array_key_exists( 'uiswitch', $userKeys ) )
            $cacheHashArray['uiswitch'] = $userKeys['uiswitch'];

        // Add access type to cache hash if current access is uri type (so uri and host doesn't share cache)
        if ( strpos( $viewCacheTweak, 'ignore_siteaccess_type' ) === false && $GLOBALS['eZCurrentAccess']['type'] === eZSiteAccess::TYPE_URI )
        {
            $cacheHashArray['siteaccess_type'] = eZSiteAccess::TYPE_URI;
        }

        // Make the cache unique for every logged in user
        if ( strpos( $viewCacheTweak, 'pr_user' ) !== false and !$user->isAnonymous() )
        {
            $cacheNameExtra = $user->attribute( 'contentobject_id' ) . '-';
        }

        // Add the request protocol to the cache key generation
        if ( strpos( $viewCacheTweak, 'protocol' ) !== false )
        {
            $cacheHashArray['protocol'] = eZSys::isSSLNow();
        }

        // Make the cache unique for every case of view parameters
        if ( strpos( $viewCacheTweak, 'ignore_viewparameters' ) === false && $viewParameters )
        {
            $vpString = '';
            ksort( $viewParameters );
            foreach ( $viewParameters as $key => $value )
            {
                if ( !$key || $key === '_custom' )
                    continue;
                $vpString .= 'vp:' . $key . '=' . $value;
            }
            $cacheHashArray['viewparameters'] = $vpString;
        }

        // Make the cache unique for every case of the preferences
        if ( $cachedViewPreferences === false )
        {
            $depPreferences = $ini->variable( 'ContentSettings', 'CachedViewPreferences' );
        }
        else
        {
            $depPreferences = $cachedViewPreferences;
        }

        if ( strpos( $viewCacheTweak, 'ignore_userpreferences' ) === false && isset ( $depPreferences[$viewMode] ) )
        {
            // Fetch preferences for the specified user
            $cacheHashArray['userpreferences'] = self::userPreferencesKey( $depPreferences[$viewMode], eZPreferences::values( $user ) );
        }

        // An extension adds keys (a permission the roles do not show) or leaves some out (a class whose pages are the
        // same for everyone); a listener that returns no array changes nothing
        $kernelKeys = $cacheHashArray;
        $filtered = ezpEvent::getInstance()->filter( 'content/view/cachekeys', $cacheHashArray,
                                                     array( 'user' => $user,
                                                            'node_id' => $nodeID,
                                                            'view_mode' => $viewMode,
                                                            'language' => $language,
                                                            'offset' => $offset,
                                                            'layout' => $layout,
                                                            'view_parameters' => $viewParameters,
                                                            'view_cache_tweak' => $viewCacheTweak ) );
        if ( is_array( $filtered ) )
        {
            // The hash reads the values as strings: a value that is not a string, number, bool or null (an array, an
            // object) would hash as "Array" or fail, so it is left out with a warning
            foreach ( $filtered as $key => $value )
            {
                if ( $value !== null && !is_scalar( $value ) )
                {
                    eZDebug::writeWarning( "A listener of content/view/cachekeys returned the key '$key' as " . gettype( $value ) .
                                           '; only strings and numbers are used, it was left out', __METHOD__ );
                    unset( $filtered[$key] );
                }
            }
            // The node, view mode, language, offset and layout always stay: without them two views of a node (full and
            // line, two languages) would share one file. Kept first, in their order, so a listener that leaves them
            // in place gets the same file names
            $structural = array_intersect_key( $cacheHashArray, array_flip( array( 'node_id', 'viewmode', 'language', 'offset', 'layout' ) ) );
            $missing = array_diff_key( $structural, $filtered );
            if ( $missing )
            {
                eZDebug::writeWarning( 'A listener of content/view/cachekeys left out ' . implode( ', ', array_keys( $missing ) ) .
                                       '; they always stay', __METHOD__ );
            }
            $cacheHashArray = array_replace( $structural, $filtered );
        }

        $cacheHash = md5( implode( '-', $cacheHashArray ) );
        $cacheFile = $nodeID . '-' . $cacheNameExtra . $cacheHash . '.cache';
        $extraPath = eZDir::filenamePath( $nodeID );
        $cacheDir = eZDir::path( array( eZSys::cacheDirectory(), $ini->variable( 'ContentSettings', 'CacheDir' ), $currentSiteAccess, $extraPath ) );
        $cachePath = eZDir::path( array( $cacheDir, $cacheFile ) );
        // The keys as hashed, and those a listener added or changed, for the debug bar's Rendering tab
        $fromListeners = array();
        foreach ( empty( $GLOBALS['eZDebugEnabled'] ) && empty( $GLOBALS['eZDebugCollect'] ) ? array() : $cacheHashArray as $key => $value )
        {
            if ( !array_key_exists( $key, $kernelKeys ) || (string)$kernelKeys[$key] !== (string)$value )
                $fromListeners[] = $key;
        }

        return array( 'cache_path' => $cachePath,
                      'cache_dir' => $cacheDir,
                      'cache_file' => $cacheFile,
                      'cache_hash' => $cacheHash,
                      'cache_keys' => $cacheHashArray,
                      'cache_keys_from_listeners' => $fromListeners );
    }

    /**
     * Retrieve content view data
     *
     * @see contentViewGenerate()
     *
     * @param string $file
     * @param int $mtime File modification time
     * @param array $args Hash containing arguments, the used ones are:
     *  - ini
     *
     * @return \eZClusterFileFailure
     */
    static public function contentViewRetrieve( $file, $mtime, $args )
    {
        extract( $args );

        $cacheExpired = false;

        // Read Cache file
        if ( !eZContentObject::isCacheExpired( $mtime ) )
        {
//        $contents = $cacheFile->fetchContents();
            $contents = file_get_contents( $file );
            $Result = unserialize( $contents );

            if( !is_array( $Result ) )
            {
                $expiryReason = 'Unexpected cache file content';
                $cacheExpired = true;
            }

            // Check if a no_cache key has been set in the viewcache, and
            // return an eZClusterFileFailure if it has
            if ( isset( $Result['no_cache'] ) )
            {
                class_exists( 'expRenderStats' ) && expRenderStats::noteViewCacheExpired( 'Cache has been disabled for this node (no_cache)' );
                return new eZClusterFileFailure( 3, "Cache has been disabled for this node" );
            }

            // Check if cache has expired when cache_ttl is set
            $cacheTTL = isset( $Result['cache_ttl'] ) ? $Result['cache_ttl'] : -1;
            if ( $cacheTTL > 0 )
            {
                $expiryTime = $mtime + $cacheTTL;
                if ( time() > $expiryTime )
                {
                    $cacheExpired = true;
                    $expiryReason = 'Content cache is expired by cache_ttl=' . $cacheTTL;
                }
            }
            // ... and when the expiry its templates asked for ({cache_until()}) has come
            $cachedExpiry = is_array( $Result ) ? self::cachedViewExpiry( $Result, $mtime ) : null;
            if ( !$cacheExpired && $cachedExpiry !== null && time() >= $cachedExpiry )
            {
                $cacheExpired = true;
                $expiryReason = 'Content cache is expired by cache_until (' . date( 'c', $cachedExpiry ) . ')';
            }

            // Check if template source files are newer, but only if the cache is not expired
            if ( !$cacheExpired )
            {
                $developmentModeEnabled = $ini->variable( 'TemplateSettings', 'DevelopmentMode' ) == 'enabled';
                // Only do filemtime checking when development mode is enabled.
                if ( $developmentModeEnabled &&
                     isset( $Result['template_list'] ) ) // And only if there is a list stored in the cache
                {
                    foreach ( $Result['template_list'] as $templateFile )
                    {
                        if ( !file_exists( $templateFile ) )
                        {
                            $cacheExpired = true;
                            $expiryReason = "Content cache is expired by template file '" . $templateFile . "', it does not exist anymore";
                            break;
                        }
                        else if ( filemtime( $templateFile ) > $mtime )
                        {
                            $cacheExpired = true;
                            $expiryReason = "Content cache is expired by template file '" . $templateFile . "'";
                            break;
                        }
                    }
                }
            }

            if ( !$cacheExpired )
            {
                // The page keeps the view's expiry: the caches after this one get the time that is left
                self::limitToCachedView( $Result, $mtime );
                if ( !isset( $Result['content_info'] ) )
                {
                    // set error type & number for kernel errors (see https://jira.ez.no/browse/EZP-23046)
                    if ( isset( $Result['errorType'] ) && isset( $Result['errorNumber'] ) )
                    {
                        $res = eZTemplateDesignResource::instance();
                        $res->setKeys(
                            array(
                                array( 'error_type', $Result['errorType'] ),
                                array( 'error_number', $Result['errorNumber'] )
                            )
                        );
                    }
                    class_exists( 'expRenderStats' ) && expRenderStats::noteViewCacheHit( $file, $mtime );
                    return $Result;
                }
                $keyArray = array( array( 'object', $Result['content_info']['object_id'] ),
                                   array( 'node', $Result['content_info']['node_id'] ),
                                   array( 'parent_node', $Result['content_info']['parent_node_id'] ),
                                   array( 'parent_node_remote_id', $Result['content_info']['parent_node_remote_id'] ),
                                   array( 'parent_object_remote_id', $Result['content_info']['parent_object_remote_id'] ),
                                   array( 'class', $Result['content_info']['class_id'] ),
                                   array( 'view_offset', $Result['content_info']['offset'] ),
                                   array( 'navigation_part_identifier', $Result['content_info']['navigation_part_identifier'] ),
                                   array( 'viewmode', $Result['content_info']['viewmode'] ),
                                   array( 'depth', $Result['content_info']['node_depth'] ),
                                   array( 'remote_id', $Result['content_info']['remote_id'] ),
                                   array( 'node_remote_id', $Result['content_info']['node_remote_id'] ),
                                   array( 'url_alias', $Result['content_info']['url_alias'] ),
                                   array( 'persistent_variable', $Result['content_info']['persistent_variable'] ),
                                   array( 'class_group', $Result['content_info']['class_group'] ),
                                   array( 'parent_class_id', $Result['content_info']['parent_class_id'] ),
                                   array( 'parent_class_identifier', $Result['content_info']['parent_class_identifier'] ),
                                   array( 'state', $Result['content_info']['state'] ),
                                   array( 'state_identifier', $Result['content_info']['state_identifier'] ),
                                   array( 'section', $Result['section_id'] ) );

                if ( isset( $Result['content_info']['class_identifier'] ) )
                    $keyArray[] = array( 'class_identifier', $Result['content_info']['class_identifier'] );

                // Added in 5.3.5 / 5.4.2, so test that cache contains this before using
                if ( isset( $Result['content_info']['section_identifier'] ) )
                    $keyArray[] = array( 'section_identifier', $Result['content_info']['section_identifier'] );

                $res = eZTemplateDesignResource::instance();
                $res->setKeys( $keyArray );

                class_exists( 'expRenderStats' ) && expRenderStats::noteViewCacheHit( $file, $mtime );
                return $Result;
            }
        }
        else
        {
            $expiryReason = 'Content cache is expired by eZContentObject::isCacheExpired(' . $mtime . ")";
        }

        // Cache is expired so return specialized cluster object
        if ( !isset( $expiryReason ) )
            $expiryReason = 'Content cache is expired';
        class_exists( 'expRenderStats' ) && expRenderStats::noteViewCacheExpired( $expiryReason );
        return new eZClusterFileFailure( 1, $expiryReason );
    }

    /**
     * Generate convent view data
     *
     * @see contentViewRetrieve()
     *
     * @param string|false $file File in which the result will be cached
     * @param array $args Hash containing arguments, the used ones are:
     *  - NodeID
     *  - Module
     *  - tpl
     *  - LanguageCode
     *  - ViewMode
     *  - Offset
     *  - viewParameters
     *  - collectionAttributes
     *  - validation
     *  - noCache (optional)
     *
     * @return array
     */
    static public function contentViewGenerate( $file, $args )
    {
        $start = microtime( true );
        $retval = self::contentViewGenerateResult( $file, $args );
        // Stored only with a file and 'store' (not when the cache file said no_cache), for the debug bar's Rendering tab
        class_exists( 'expRenderStats' ) && expRenderStats::noteViewGenerated( $file !== false && !empty( $retval['store'] ) ? $file : false, ( microtime( true ) - $start ) * 1000,
                                           isset( $retval['binarydata'] ) && is_string( $retval['binarydata'] ) ? strlen( $retval['binarydata'] ) : null );
        return $retval;
    }

    /**
     * What contentViewGenerate() returns.
     *
     * @param string|false $file
     * @param array $args
     * @return array
     */
    static protected function contentViewGenerateResult( $file, $args )
    {
        // Read before anything of the node is fetched, so that a clear during the render shows up as a change
        $before = eZExpiryHandler::currentValues( array( 'content-view-cache', 'content-view-cache-sequence' ) );
        extract( $args );
        $node = eZContentObjectTreeNode::fetch( $NodeID );
        if ( !$node instanceof eZContentObjectTreeNode )
        {
            if ( !eZDB::instance()->isConnected())
            {
                return self::contentViewGenerateError( $Module, eZError::KERNEL_NO_DB_CONNECTION, false );
            }
            return self::contentViewGenerateError( $Module, eZError::KERNEL_NOT_AVAILABLE );
        }

        $object = $node->attribute( 'object' );
        if ( !$object instanceof eZContentObject )
        {
            return self::contentViewGenerateError( $Module, eZError::KERNEL_NOT_AVAILABLE );
        }

        if ( $node->attribute( 'is_invisible' ) && !eZContentObjectTreeNode::showInvisibleNodes() )
        {
            return self::contentViewGenerateError( $Module, eZError::KERNEL_ACCESS_DENIED );
        }

        $currentUser = eZUser::currentUser();
        $canReadResult = $node->canRead();
        if ( !$canReadResult )
        {
            $accessList = $node->checkAccess( 'read', false, false, true );
            return self::contentViewGenerateError(
                $Module,
                eZError::KERNEL_ACCESS_DENIED,
                true,
                array( 'AccessList' => $accessList )
            );
        }

        $result = self::generateNodeViewData(
            $tpl,
            $node,
            $object,
            $LanguageCode,
            $ViewMode,
            $Offset,
            $viewParameters,
            $collectionAttributes,
            $validation
        );

        // 'store' depends on noCache: if $noCache is set, this means that retrieve
        // returned it, and the noCache fake cache file is already stored
        // and should not be stored again
        $retval = array( 'content' => $result,
                         'scope'   => 'viewcache',
                         'store'   => !( isset( $noCache ) and $noCache ) );
        // A render that overlapped a clear of the view cache may hold data read before it: it is only returned
        if ( $retval['store'] && eZExpiryHandler::changedSince( $before ) )
            $retval['store'] = false;
        if ( $file !== false && $retval['store'] )
            $retval['binarydata'] = serialize( self::viewCacheFileData( $result ) );
        return $retval;
    }

    /**
     * Returns what the view cache file of a node view result holds.
     *
     * A result with cache_ttl=0 (no_cache) is never read back from the cache, so its file
     * keeps only the no-cache advice: the next requests learn from it that they generate
     * without the cache lock and store nothing, and the file stays a few bytes instead of
     * the whole page.
     *
     * @param array $result Result of generateNodeViewData()
     * @return array
     */
    static public function viewCacheFileData( array $result )
    {
        if ( isset( $result['no_cache'] ) && $result['no_cache'] )
        {
            return array( 'no_cache' => true, 'cache_ttl' => 0 );
        }
        return $result;
    }

    /**
     * @param eZModule $Module
     * @param int $error
     * @param bool $store
     * @param array $errorParameters
     *
     * @return array
     */
    static protected function contentViewGenerateError( eZModule $Module, $error, $store = true, array $errorParameters = array() )
    {
        $content = $Module->handleError(
            $error,
            'kernel',
            $errorParameters
        );

        return array(
            'content' => $content,
            'scope' => 'viewcache',
            'store' => $store,
            'binarydata' => serialize( $content ),
        );
    }
}

?>
