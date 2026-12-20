<?php
/**
 * File containing the eZHTTPHeader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZHTTPHeader ezhttpheader.php
  \brief The class eZHTTPHeader does

*/

class eZHTTPHeader
{
    /*!
     * \static
     * Returns true if the custom HTTP headers are enabled, false otherwise.
     * The result is cached in memory to save time on multiple invocations.
     */
    static function enabled()
    {
        if ( isset( $GLOBALS['eZHTTPHeaderCustom'] ) )
        {
            return $GLOBALS['eZHTTPHeaderCustom'];
        }

        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'HTTPHeaderSettings', 'CustomHeader' ) )
        {
            $GLOBALS['eZHTTPHeaderCustom'] = false;
        }
        else
        {
            if ( $ini->variable( 'HTTPHeaderSettings', 'CustomHeader' ) === 'enabled'
                 && $ini->hasVariable( 'HTTPHeaderSettings', 'OnlyForAnonymous' )
                 && $ini->variable( 'HTTPHeaderSettings', 'OnlyForAnonymous' ) === 'enabled' )
            {
                $GLOBALS['eZHTTPHeaderCustom'] = !eZUser::isCurrentUserRegistered();
            }
            else
            {
                $GLOBALS['eZHTTPHeaderCustom'] = $ini->variable( 'HTTPHeaderSettings', 'CustomHeader' ) == 'enabled';
            }
        }

        return $GLOBALS['eZHTTPHeaderCustom'];
    }

    /*!
     \static
     Get Header override array by requested URI
    */
    static function headerOverrideArray( $uri )
    {
        $headerArray = array();

        if ( !eZHTTPHeader::enabled() )
        {
            return $headerArray;
        }

        $contentView = false;

        $uriString = eZURLAliasML::cleanURL( $uri->uriString() );

        // If content/view used, get url alias for node
        if ( strpos( $uriString, 'content/view/' ) === 0 )
        {
            $nodeID = self::contentViewNodeID( $uriString );
            if ( !$nodeID )
            {
                return $headerArray;
            }

            $node = eZContentObjectTreeNode::fetch( $nodeID );
            if ( !$node )
            {
                return $headerArray;
            }

            $uriString = $node->pathWithNames();
            $contentView = true;
        }
        else
        {
            $uriCopy = clone $uri;
            eZURLAliasML::translate( $uriCopy );
            if ( strpos( $uriCopy->uriString(), 'content/view' ) === 0 )
            {
                $contentView = true;
            }
        }

        $uriString = '/' . eZURLAliasML::cleanURL( $uriString );
        $ini = eZINI::instance();

        foreach( $ini->variable( 'HTTPHeaderSettings', 'HeaderList' ) as $header )
        {
            foreach( $ini->variable( 'HTTPHeaderSettings', $header ) as $path => $value )
            {
                $path = '/' . eZURLAliasML::cleanURL( $path );
                if ( strlen( $path ) == 1 &&
                     ( !$contentView && ( $ini->variable( 'HTTPHeaderSettings', 'OnlyForContent' ) === 'enabled' ) ) &&
                     $uriString != '/' )
                {
                    continue;
                }

                if ( strpos( $uriString, $path ) === 0 )
                {
                    $config = eZStringUtils::explodeStr( $value, ';' );
                    $headerValue = $config[0];
                    $depth = isset( $config[1] ) ? $config[1] : null;
                    $level = isset( $config[2] ) ? $config[2] : null;

                    if ( $header == 'Expires' )
                    {
                        $headerValue = gmdate( 'D, d M Y H:i:s', time() + $headerValue ) . ' GMT';
                    }

                    if ( $depth === null )
                    {
                        $headerArray[$header] = $headerValue;
                    }
                    else if ( self::appliesAtDepth( $path, $uriString, $depth, $level ) )
                    {
                        $headerArray[$header] = $headerValue;
                    }
                }
            }
        }

        return $headerArray;
    }

    /**
     * The node ID of a content/view/<view>/<node ID> path, 0 when the path has no node ID.
     *
     * @param string $uriString a cleaned URI without its leading slash, e.g. content/view/full/2
     * @return int
     */
    static function contentViewNodeID( $uriString )
    {
        $urlParts = explode( '/', (string)$uriString );
        return isset( $urlParts[3] ) ? (int)$urlParts[3] : 0;
    }

    /**
     * How many levels below the root a path is: 0 for "/", 1 for "/news", 2 for "/news/latest".
     *
     * @param string $path
     * @return int
     */
    static function pathLevel( $path )
    {
        return count( array_filter( explode( '/', (string)$path ), 'strlen' ) );
    }

    /**
     * Whether a header set for $path with a depth (and optionally a level) applies to $uriString, which starts
     * with $path: the URI is at most $depth levels below the path and, with a level, at least $level levels below it.
     * The root path "/" counts as level 0, so "/" with a depth of 2 reaches exactly as far below the root as "/news"
     * with a depth of 2 reaches below /news.
     *
     * @param string $path the path of the setting, e.g. "/" or "/news"
     * @param string $uriString the requested path, e.g. "/news/latest"
     * @param int $depth
     * @param int|null $level
     * @return bool
     */
    static function appliesAtDepth( $path, $uriString, $depth, $level = null )
    {
        $pathLevel = self::pathLevel( $path );
        $uriLevel = self::pathLevel( $uriString );
        if ( $uriLevel > $pathLevel + (int)$depth )
        {
            return false;
        }
        return $level === null || $uriLevel >= $pathLevel + (int)$level;
    }
}

?>
