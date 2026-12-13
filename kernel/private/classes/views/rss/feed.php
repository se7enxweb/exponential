<?php
/**
 * The code of kernel/rss/feed.php, moved into a class (#207 stage 1). The file kernel/rss/feed.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/rss/feed.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Rss
{

class Feed extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];

        if ( !isset ( $Params['RSSFeed'] ) )
        {
            \eZDebug::writeNotice( 'No RSS feed specified' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }

        $feedName = $Params['RSSFeed'];
        $RSSExport = \eZRSSExport::fetchByName( $feedName );

        // Get and check if RSS Feed exists. A feed that is gone is a 404 for the visitor; crawlers keep asking for
        // removed feeds, so it is a notice, not an error.log line on every request
        if ( !$RSSExport )
        {
            \eZDebug::writeNotice( 'Could not find RSSExport : ' . $Params['RSSFeed'] );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }

        if ( !$RSSExport->hasSourceNode() )
        {
            // every node the export read from was removed (a member's feed after the member went): no feed to give
            \eZDebug::writeNotice( 'No source node of RSSExport ' . $feedName . ' exists any more' );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }

        $config = \eZINI::instance( 'site.ini' );
        $cacheTime = intval( $config->variable( 'RSSSettings', 'CacheTime' ) );

        $lastModified = gmdate( 'D, d M Y H:i:s', time() ) . ' GMT';
        // how old the document sent is: 0 when rendered now, the age of the RSS cache file otherwise
        $feedAge = 0;

        \eZURI::setTransformURIMode( 'full' );

        if ( $cacheTime <= 0 )
        {
            $xmlDoc = $RSSExport->attribute( 'rss-xml-content' );
            $rssContent = $xmlDoc;
        }
        else
        {
            $cacheDir = \eZSys::cacheDirectory();
            $currentSiteAccessName = $GLOBALS['eZCurrentAccess']['name'];
            $cacheFilePath = $cacheDir . '/rss/' . md5( $currentSiteAccessName . $feedName ) . '.xml';

            if ( !is_dir( dirname( $cacheFilePath ) ) )
            {
                \eZDir::mkdir( dirname( $cacheFilePath ), false, true );
            }

            $cacheFile = \eZClusterFileHandler::instance( $cacheFilePath );

            if ( !$cacheFile->exists() or ( time() - $cacheFile->mtime() > $cacheTime ) )
            {
                $xmlDoc = $RSSExport->attribute( 'rss-xml-content' );
                // Get current charset
                $charset = \eZTextCodec::internalCharset();
                $rssContent = trim( $xmlDoc );
                $cacheFile->storeContents( $rssContent, 'rsscache', 'xml' );
            }
            else
            {
                $lastModified = gmdate( 'D, d M Y H:i:s', $cacheFile->mtime() ) . ' GMT';
                $feedAge = max( 0, time() - $cacheFile->mtime() );

                if( isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) )
                {
                    $ifModifiedSince = $_SERVER['HTTP_IF_MODIFIED_SINCE'];

                    // Internet Explorer specific
                    $pos = strpos($ifModifiedSince,';');
                    if ( $pos !== false )
                        $ifModifiedSince = substr( $ifModifiedSince, 0, $pos );

                    if( strcmp( $lastModified, $ifModifiedSince ) == 0 )
                    {
                        header( 'HTTP/1.1 304 Not Modified' );
                        header( 'Last-Modified: ' . $lastModified );
                        header( 'X-Powered-By: ' . \ExponentialSDK::EDITION );
                        \eZExecution::cleanExit();
                   }
                }
                $rssContent = $cacheFile->fetchContents();
            }
        }

        // A version nobody writes, or a document that could not be produced, leaves
        // nothing to send. Answering with a successful but empty body tells a reader
        // the feed is fine and empty, which is worse than telling it plainly.
        if ( !is_string( $rssContent ) || trim( $rssContent ) === '' )
        {
            \eZDebug::writeError( 'Nothing to serve for RSS feed ' . $feedName
                                 . ' (version ' . $RSSExport->attribute( 'rss_version' ) . ')', $this->scriptFile() );
            return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->handleError( \eZError::KERNEL_NOT_AVAILABLE, 'kernel' ) );
        }

        // Set header settings
        $httpCharset = \eZTextCodec::httpCharset();
        header( 'Last-Modified: ' . $lastModified );

        switch ( $RSSExport->attribute( 'rss_version' ) )
        {
            // An OPML document is a list of feeds, not a feed, and readers look for
            // this type when deciding whether they can subscribe to the lot.
            case 'OPML':
                header( 'Content-Type: text/x-opml; charset=' . $httpCharset );
                break;

            // RFC 4287 section 7 registers application/atom+xml; feed readers and validators look for it
            case 'ATOM':
                header( 'Content-Type: application/atom+xml; charset=' . $httpCharset );
                break;

            default:
                header( 'Content-Type: application/rss+xml; charset=' . $httpCharset );
        }

        // A feed is the same for every visitor: a shared cache in front of the site (Exponential Velocity's
        // response cache, a proxy, a CDN) may keep it for [RSSSettings] HTTPCacheMaxAge seconds, CacheTime when
        // that is not set, less the age of the copy sent, so no copy outlives that lifetime. 0 keeps the
        // no-cache headers. Crawlers ask for the same feeds many times an hour; a kept copy costs no worker.
        $httpMaxAge = $config->hasVariable( 'RSSSettings', 'HTTPCacheMaxAge' ) ? trim( (string)$config->variable( 'RSSSettings', 'HTTPCacheMaxAge' ) ) : '';
        $httpMaxAge = ( $httpMaxAge === '' ? $cacheTime : (int)$httpMaxAge ) - $feedAge;
        if ( $httpMaxAge > 0 )
        {
            header( 'Cache-Control: public, max-age=' . $httpMaxAge );
            header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() + $httpMaxAge ) . ' GMT' );
            header_remove( 'Pragma' );
        }

        header( 'Content-Length: ' . strlen( $rssContent ) );
        header( 'X-Powered-By: ' . \ExponentialSDK::EDITION );

        for ( $i = 0, $obLevel = ob_get_level(); $i < $obLevel; ++$i )
        {
            ob_end_clean();
        }

        echo $rssContent;

        \eZExecution::cleanExit();

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
