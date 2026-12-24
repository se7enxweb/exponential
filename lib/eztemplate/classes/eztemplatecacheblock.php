<?php
/**
 * File containing the eZTemplateCacheBlock class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/*!
  \class eZTemplateCacheBlock eztemplatecacheblock.php
  \brief Cache block

*/

class eZTemplateCacheBlock
{
    /**
     * What a cache-block key adds to the siteaccess name for the request being answered: '@' and the access path
     * when the siteaccess was reached through one (/site under URI matching: '@/site'), then '-' and the UI switch
     * variant when a switch is applied. Empty for everybody else, so their keys stay as they were.
     *
     * One siteaccess can answer at the root of its host (host matching) and below /site (URI matching) at the same
     * time. Its links differ ('/about' against '/site/about', ezurl adds the access path), so the two must never
     * share a cache-block: the one rendered first would give its links to the other, and a page at the root would
     * link below /site until the block expires (a static build of the root then found no page of the site behind
     * those links). The content view cache already keys on the access path (eZSys::indexFile()).
     *
     * The same holds for the directory the index file was reached through and for a host other than SiteURL's
     * (eZSys::linkScopeKey()): '#dir=/clone.example.com' and '#host=other.example.com' follow the access path.
     *
     * @return string
     */
    public static function accessSuffix()
    {
        $suffix = '';
        if ( class_exists( 'eZSys' ) )
        {
            $withPath = (string)eZSys::indexFile( true );
            $withoutPath = (string)eZSys::indexFile( false );
            $path = strpos( $withPath, $withoutPath ) === 0 ? substr( $withPath, strlen( $withoutPath ) ) : $withPath;
            if ( $path !== '' && $path !== '/' )
                $suffix .= '@' . $path;
            // The directory the index file was reached through and a host other than SiteURL's: ezurl writes both
            // into the links as well (eZSys::linkScopeKey(); empty at the root of the siteaccess's own host)
            $scope = method_exists( 'eZSys', 'linkScopeKey' ) ? eZSys::linkScopeKey() : '';
            if ( $scope !== '' )
                $suffix .= '#' . $scope;
        }
        if ( !empty( $GLOBALS['expUISwitchVariantKey'] ) )
            $suffix .= '-' . $GLOBALS['expUISwitchVariantKey'];
        return $suffix;
    }

    /**
     * The siteaccess part of a cache-block key: the name of the current siteaccess (false without one) with
     * accessSuffix(), which is only added when it is not empty.
     *
     * @return string|false
     */
    public static function accessKey()
    {
        $accessName = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : false;
        $suffix = self::accessSuffix();
        return $suffix === '' ? $accessName : $accessName . $suffix;
    }

    /*!
     Helper function for retrieving a cache-block entry which can be used by any custom code.

     \param $keys Array or string which is used for key. To ensure uniqueness prefix or add an entry which is unique to your code.
     \param $subtreeExpiry The subtree expiry value, use null to disable or a string. See subtreeCacheSubDir for more details.
     \param $ttl Amount of seconds the cache should live, use null, 0 or -1 to disable TTL.
     \param $useGlobalExpiry Boolean which controls if the global content expiry value should be used or not.

     Returns an array with the file handler objects as the first entry and the content data as the second.
     If the content could not be retrieved the content contains the object eZClusterFileFailure.


     Example of usage:
     \code
     list($handler, $data) = eZTemplateCacheBlock::retrieve( array( 'my_cool_key', $id, ), $nodeID, 60 ); // lives 60 seconds
     if ( !$data instanceof eZClusterFileFailure )
     {
         echo $data;
     }
     else
     {
         // ... generate the data
         $data = '...';
         $handler->storeCache( array( 'scope'      => 'template-block',
                                      'binarydata' => $data ) );
     }
     \endcode

     Note: Because of the cluster code the storeCache() call must occur to ensure stability.

     */
    static function retrieve( $keys, $subtreeExpiry, $ttl, $useGlobalExpiry = true )
    {
        $keys = (array)$keys;
        self::filterKeys( $keys );
        $nodeID = $subtreeExpiry ? eZTemplateCacheBlock::decodeNodeID( $subtreeExpiry ) : false;
        $cachePath = eZTemplateCacheBlock::cachePath( eZTemplateCacheBlock::keyString( $keys ), $nodeID );
        // A compiled {cache-block keys=...} passes array( keys, placement, siteaccess ): the debug bar names the
        // template and shows the keys. A Smarty or Twig {expcacheblock} passes the same, or array( placement,
        // siteaccess ) without keys, with the placement stpl:<file>:<id> or twig:<file>:<id>. Custom code (content/treemenu) passes keys of its own.
        $placement = false;
        $blockKeys = $keys;
        if ( !empty( $GLOBALS['eZDebugEnabled'] ) || !empty( $GLOBALS['eZDebugCollect'] ) )
        {
            if ( count( $keys ) === 3 && isset( $keys[1] ) && is_string( $keys[1] ) &&
                 ( preg_match( '/^\d+_\d+_\d+_\d+_./', $keys[1] ) || self::isSmartyPlacement( $keys[1] ) ) )
            {
                $placement = $keys[1];
                $blockKeys = $keys[0];
            }
            else if ( count( $keys ) === 2 && isset( $keys[0] ) && is_string( $keys[0] ) && self::isSmartyPlacement( $keys[0] ) )
            {
                $placement = $keys[0];
                $blockKeys = null;
            }
        }
        return eZTemplateCacheBlock::handle( $cachePath, $nodeID, $ttl, $useGlobalExpiry, $placement, $blockKeys );
    }

    /**
     * Whether $placement is the placement of an {expcacheblock} of another engine: stpl:<template file>:<block id>
     * (expSmartyCacheBlock) or twig:<template file>:<block id> (expTwigRenderer::cacheBlockStart()).
     *
     * @param string $placement
     * @return bool
     */
    static function isSmartyPlacement( $placement )
    {
        return ( strncmp( $placement, 'stpl:', 5 ) === 0 || strncmp( $placement, 'twig:', 5 ) === 0 ) && strrpos( $placement, ':' ) > 5;
    }

    /**
     * Filters cache keys when needed.
     * Useful to avoid having current URI as a cache key if an error has occurred and has been caught by error module.
     *
     * @param array $keys
     */
    static private function filterKeys( array &$keys )
    {
        if ( isset( $GLOBALS['eZRequestError'] ) && $GLOBALS['eZRequestError'] === true )
        {
            $requestUri = eZSys::requestURI();
            foreach ( $keys as $i => &$key )
            {
                if ( is_array( $key ) )
                {
                    self::filterKeys( $key );
                }
                else if ( $key === $requestUri )
                {
                    unset( $keys[$i] );
                }
            }
        }
    }

    /*!
     \static
     Helper function for the compiled code, similar to retrieve() but requires the $cachePath to be calculated up front.
     $placement (the block's placementString()) and $keys are noted for the debug bar's Rendering tab only.
     */
    static function handle( $cachePath, $nodeID, $ttl, $useGlobalExpiry = true, $placement = false, $keys = null )
    {
        $noted = ( !empty( $GLOBALS['eZDebugEnabled'] ) || !empty( $GLOBALS['eZDebugCollect'] ) ) && class_exists( 'expRenderStats' );
        if ( $noted )
            $start = microtime( true );

        $globalExpiryTime = -1;
        if ( $useGlobalExpiry )
        {
            $globalExpiryTime = eZExpiryHandler::getTimestamp( 'template-block-cache', -1 );
        }

        $cacheHandler = eZClusterFileHandler::instance( $cachePath );

        $subtreeExpiry = -1;
        // Perform an extra check if the DB handler is in use,
        // get the modified_subnode value from the specified node ($nodeID)
        // and use it as an extra expiry value.
        if ( self::expiresBySubtreeModification( $cacheHandler ) )
        {
            $subtreeExpiry = eZTemplateCacheBlock::getSubtreeModification( $nodeID );
        }
        $globalExpiryTime = max( eZExpiryHandler::getTimestamp( 'global-template-block-cache', -1 ), // This expiry value is the true global expiry for cache-blocks
                                 $globalExpiryTime,
                                 $subtreeExpiry );

        if ( $ttl == 0 )
            $ttl = -1;
        $content = $cacheHandler->processCache( array( 'eZTemplateCacheBlock', 'retrieveContent' ), null,
                                                $ttl, $globalExpiryTime );
        // Not in the cache: the caller generates the block and hands it to store(). What {cache_until()} asks for
        // meanwhile is the block's expiry as well (lib/ does not need the kernel)
        if ( $content instanceof eZClusterFileFailure && class_exists( 'expCacheUntil' ) )
            self::$cacheUntilScopes[spl_object_id( $cacheHandler )] = expCacheUntil::beginScope();
        // what store() needs to find the previous copy when the block is rendered while the database fails
        if ( $content instanceof eZClusterFileFailure )
            self::$missExpiries[spl_object_id( $cacheHandler )] = array( $ttl, $globalExpiryTime );
        if ( $noted )
        {
            $hit = !( $content instanceof eZClusterFileFailure );
            expRenderStats::noteCacheBlock( spl_object_id( $cacheHandler ), $cachePath, $placement, $keys, $nodeID, $ttl,
                                            $hit, ( microtime( true ) - $start ) * 1000, null, $hit ? strlen( (string)$content ) : null );
        }
        return array( &$cacheHandler, $content );
    }

    /*!
     \static
     Stores the content a cache-block generated; called by the compiled code after the block was not found in the
     cache. Notes the time since handle() and the size for the debug bar's Rendering tab.

     Returns the text the page shows: $cachedText, or, when the block was rendered while the database failed the
     request, the previous copy of the block if it expired not long ago (expCacheStoreGuard::staleCopy(),
     [DegradedRenderSettings] StaleIfError). What was rendered then is not stored (the handler's storeCache()).
     */
    static function store( $cacheHandler, $cachedText )
    {
        $id = spl_object_id( $cacheHandler );
        $cacheHandler->storeCache( self::storeData( self::endCacheUntilScope( $cacheHandler ), $cachedText ) );
        // by the handler handle() returned: a nested block has its own, while the compiled code's $cachePath is shared
        if ( ( !empty( $GLOBALS['eZDebugEnabled'] ) || !empty( $GLOBALS['eZDebugCollect'] ) ) && class_exists( 'expRenderStats' ) )
            expRenderStats::noteCacheBlockStored( $id, strlen( (string)$cachedText ) );

        $expiries = isset( self::$missExpiries[$id] ) ? self::$missExpiries[$id] : null;
        unset( self::$missExpiries[$id] );
        if ( $expiries !== null && class_exists( 'expCacheStoreGuard' ) )
        {
            $stale = expCacheStoreGuard::staleCopy( $cacheHandler, array( 'eZTemplateCacheBlock', 'retrieveContent' ), $expiries[0], $expiries[1] );
            if ( is_string( $stale ) )
                return $stale;
        }
        return $cachedText;
    }

    /**
     * Whether a cache-block with subtree_expiry expires by the modified_subnode of its node (looked up in the
     * database) rather than by the deletion of its file. eZSubtreeCache deletes subtree caches on publish only when
     * the cluster file handler is an eZFSFileHandler; with the DFS handler, and with expDispatchClusterFileHandler
     * whatever its cache side is, nothing is deleted, so modified_subnode is the only expiry such a block has.
     *
     * @param eZClusterFileHandlerInterface $cacheHandler the handler of the block's cache path
     * @return bool
     */
    static function expiresBySubtreeModification( $cacheHandler )
    {
        return $cacheHandler instanceof eZDFSFileHandler || $cacheHandler instanceof expDispatchClusterFileHandler;
    }

    /*!
     Figures out the modification time for the subtree by looking up the database using $nodeID.
     If $nodeID is set to false no lookup is done and it will return -1.
     */
    static function getSubtreeModification( $nodeID )
    {
        if ( $nodeID === false )
            return -1;
        $nodeID = (int)$nodeID;
        $sql = "SELECT modified_subnode FROM ezcontentobject_tree WHERE node_id=$nodeID";
        $db = eZDB::instance();
        $rows = $db->arrayQuery( $sql );
        if ( count( $rows ) > 0 )
            return $rows[0]['modified_subnode'];
        return -1;
    }

    /*!
     \static
     Calculates the key entry for the function placement array $functionPlacement and returns it.

     \note This function is placed in this class to reduce the need to load the class eZTemplateCacheFunction
           when the templates are compiled. This reduces memory usage.
     */
    static function placementString( $functionPlacement )
    {
        $placementString =  $functionPlacement[0][0] . "_";
        $placementString .= $functionPlacement[0][1] . "_";
        $placementString .= $functionPlacement[1][0] . "_";
        $placementString .= $functionPlacement[1][1] . "_";
        $placementString .= $functionPlacement[2];
        return $placementString;
    }

    /*!
     \static
     Calculates the key string from the key values $keys.

     Note: Arrays are traversed recursively.
     */
    static function keyString( $keys )
    {
        return serialize( $keys );
    }

    /*!
     \static
     Calculates the cache path based on the key string $keyString and $nodeID.

     See subtreeCacheSubDir() for more details on the $nodeID parameter.
     */
    static function cachePath( $keyString, $nodeID = false )
    {
        $filename = md5( $keyString ) . ".cache";

        $phpDir = eZTemplateCacheBlock::templateBlockCacheDir();
        if ( is_numeric( $nodeID ) )
        {
            $phpDir .= eZTemplateCacheBlock::calculateSubtreeCacheDir( $nodeID, $filename );
        }
        else
        {
            $phpDir .= $filename[0] . '/' . $filename[1] . '/' . $filename[2];
        }

        $phpPath = $phpDir . '/' . $filename;
        return $phpPath;
    }

    /*!
     \static
     Returns base directory where template block caches are stored.
    */
    static function templateBlockCacheDir()
    {
        $cacheDir = eZSys::cacheDirectory() . '/template-block/' ;
        return $cacheDir;
    }

    /*!
     \static
     Figures out the node ID for the $subtreeExpiryParameter.

     The parameter $subtreeExpiryParameter is expiry value is usually taken from the template operator and can be one of:
     - A numerical value which represents the node ID (the fastest approach)
     - A string containing 'content/view/full/xxx' where xx is the node ID number, the number will be extracted.
     - A string containing a nice url which will be decoded into a node ID using the database (slowest approach).
    */
    static function decodeNodeID( $subtreeExpiryParameter )
    {
        $nodeID = false;
        if ( !is_numeric( $subtreeExpiryParameter ) )
        {
            $nodePathString = '';

            // clean up $subtreeExpiryParameter
            $subtreeExpiryParameter = trim( $subtreeExpiryParameter, '/' );

            $nodeID = false;
            $subtree = $subtreeExpiryParameter;

            if ( $subtree == '' )
            {
                // 'subtree_expiry' is empty => use root node.
                $nodeID = 2;
            }
            else
            {
                $nonAliasPath = 'content/view/full/';

                if ( strpos( $subtree, $nonAliasPath ) === 0 )
                {
                    // 'subtree_expiry' is like 'content/view/full/2'
                    $nodeID = (int)substr( $subtree, strlen( $nonAliasPath ) );
                }
                else
                {
                    // 'subtree_expiry' is url_alias
                    $nodeID = eZURLAliasML::fetchNodeIDByPath( $subtree );
                    if ( !$nodeID )
                    {
                        eZDebug::writeError( "Could not find path_string '$subtree' for 'subtree_expiry' node.", __METHOD__ );
                    }
                    else
                    {
                        $nodeID = (int)$nodeID;
                    }
                }
            }
        }
        else
        {
            $nodeID = (int)$subtreeExpiryParameter;
        }
        return $nodeID;
    }

    /*!
     \static
     Returns path of the directory where 'subtree_expiry' caches are stored.

     See decodeNodeID() for details on the $subtreeExpiryParameter parameter.
    */
    static function calculateSubtreeCacheDir( $nodeID, $cacheFilename )
    {
        $cacheDir = eZTemplateCacheBlock::subtreeCacheSubDirForNode( $nodeID );
        $cacheDir .= '/' . $cacheFilename[0] . '/' . $cacheFilename[1] . '/' . $cacheFilename[2];

        return $cacheDir;
    }

    /*!
     \static
     Returns path of the directory where 'subtree_expiry' caches are stored.

     See decodeNodeID() for details on the $subtreeExpiryParameter parameter.

     \note If you know the node ID you can use calculateSubtreeCacheDir() instead.
    */
    static function subtreeCacheSubDir( $subtreeExpiryParameter, $cacheFilename )
    {
        $nodeID = eZTemplateCacheBlock::decodeNodeID( $subtreeExpiryParameter );
        return eZTemplateCacheBlock::calculateSubtreeCacheDir( $nodeID, $cacheFilename );
    }

    /*!
     \static
     Builds and returns path from $nodeID, e.g. if $nodeID = 23 then path = subtree/2/3
    */
    static function subtreeCacheSubDirForNode( $nodeID )
    {
        $cacheDir = eZTemplateCacheBlock::subtreeCacheBaseSubDir();

        if ( is_numeric( $nodeID ) )
        {
            $nodeID = (string)$nodeID;
            $length = strlen( $nodeID );
            $pos = 0;
            while ( $pos < $length )
            {
                $cacheDir .= '/' . $nodeID[$pos];
                ++$pos;
            }
        }
        else
        {
            eZDebug::writeWarning( "Unable to determine cacheDir for nodeID = $nodeID", __METHOD__ );
        }

        $cacheDir .= '/cache';
        return $cacheDir;
    }

    /*!
     \static
     Returns base directory where 'subtree_expiry' caches are stored.
    */
    static function subtreeCacheBaseSubDir()
    {
        return 'subtree';
    }

    /*!
     \static
     Callback function to get the contents of the specified filename.

     \param $fname Name of file
     \param $mtime Modified time of file.
     */
    static function retrieveContent( $fname, $mtime )
    {
        return self::cachedText( file_get_contents( $fname ) );
    }

    /**
     * The text of a cache-block file. A block whose body called {cache_until()} was kept with its expiry
     * (expCacheUntil::wrapBlock()): once that has come the block is expired (an eZClusterFileFailure, so it is
     * generated again); before, the page gets the block's expiry, as if the call had run again.
     *
     * @param string|false $data what the file holds
     * @return string|false|eZClusterFileFailure
     */
    static function cachedText( $data )
    {
        if ( !is_string( $data ) || !class_exists( 'expCacheUntil' ) || strncmp( $data, expCacheUntil::BLOCK_MARK, strlen( expCacheUntil::BLOCK_MARK ) ) !== 0 )
            return $data;
        list( $text, $expires ) = expCacheUntil::unwrapBlock( $data );
        if ( $expires !== null )
        {
            if ( expCacheUntil::now() >= $expires )
                return new eZClusterFileFailure( 1, 'The cache-block is expired by cache_until (' . date( 'c', $expires ) . ')' );
            expCacheUntil::limit( $expires, 'cache-block' );
        }
        return $text;
    }

    /**
     * The expiry {cache_until()} gave the block that handle() did not find in the cache, now that it was generated.
     *
     * @param object $cacheHandler
     * @return int|null
     */
    static function endCacheUntilScope( $cacheHandler )
    {
        $id = spl_object_id( $cacheHandler );
        if ( !isset( self::$cacheUntilScopes[$id] ) )
            return null;
        $scope = expCacheUntil::endScope( self::$cacheUntilScopes[$id] );
        unset( self::$cacheUntilScopes[$id] );
        return is_array( $scope ) ? $scope['expires'] : null;
    }

    /**
     * What storeCache() gets for a generated block: the text as before when no {cache_until()} ran in it, the text
     * with its expiry when one did, and nothing to store (the cache lock is let go) when the block must not be kept.
     *
     * @param int|null $expires
     * @param string $text
     * @return array
     */
    static function storeData( $expires, $text )
    {
        $data = array( 'scope' => 'template-block', 'binarydata' => $text );
        if ( $expires === null || !class_exists( 'expCacheUntil' ) )
            return $data;
        $data['binarydata'] = expCacheUntil::wrapBlock( $text, $expires );
        if ( $expires <= expCacheUntil::now() )
            $data['store'] = false;
        return $data;
    }

    /** @var array spl_object_id of a handler handle() returned on a miss => the expCacheUntil scope of its block */
    protected static $cacheUntilScopes = array();

    /** @var array spl_object_id of a handler handle() returned on a miss => array( ttl, global expiry ) of its block */
    protected static $missExpiries = array();
}

?>
