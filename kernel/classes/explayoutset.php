<?php
/**
 * File containing the expLayoutSet class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The layout of a request (/layout/set/<name>/<path>, settings/layout.ini), read from the address the visitor asked
 * for, so that it is right in a persistent worker too (nothing is kept between requests).
 *
 * A layout with UseAccessPass=false (print, opml) writes links without /layout/set/<name>, so a redirect the kernel
 * gives inside it (a moved URL alias, a history alias, a wildcard) would leave the layout: /layout/set/print/old-name
 * would answer with the normal page /new-name. keepInRedirect() puts the layout back in front of such a redirect.
 *
 * Guide: doc/eng-us/guides/layout-sets.md
 *
 * @package kernel
 */
class expLayoutSet
{
    /**
     * The layout named in an address ('' for none).
     *
     * @param string $requestUri the path of the request (REQUEST_URI), with or without its query
     * @return string
     */
    public static function fromUri( $requestUri )
    {
        $path = (string)parse_url( (string)$requestUri, PHP_URL_PATH );
        if ( preg_match( '#(?:^|/)layout/set/([A-Za-z0-9_.-]+)(?:/|$)#', $path, $m ) )
            return $m[1];
        return '';
    }

    /**
     * The layout of the current request ('' for none).
     *
     * @return string
     */
    public static function current()
    {
        return self::fromUri( (string)eZSys::serverVariable( 'REQUEST_URI', true ) );
    }

    /**
     * A redirect target inside the layout of the request: 'new-name' asked for under /layout/set/print/ becomes
     * 'layout/set/print/new-name'. A full address (https://...), a target that already names a layout, and a request
     * without a layout are returned as they are.
     *
     * @param string $location   the target of the redirect, as $module->redirectTo() takes it
     * @param string $requestUri the path of the request (default: this request's)
     * @return string
     */
    public static function keepInRedirect( $location, $requestUri = null )
    {
        $location = (string)$location;
        $layout = $requestUri === null ? self::current() : self::fromUri( $requestUri );
        if ( $layout === '' || preg_match( '#^[a-z][a-z0-9+.-]*://#i', $location ) || strpos( $location, '//' ) === 0 )
            return $location;
        if ( self::fromUri( $location ) !== '' )
            return $location;
        return 'layout/set/' . $layout . '/' . ltrim( $location, '/' );
    }

    /**
     * Whether the debug report may be added to the page: not in a layout with layout.ini [<layout>]
     * DebugOutput=disabled, whose output is not HTML (an OPML or JSON document would no longer parse). Read from the
     * address of the request, so nothing changes for the next request of a persistent worker.
     *
     * @param string|null $requestUri the path of the request (default: this request's)
     * @return bool
     */
    public static function allowsDebugOutput( $requestUri = null )
    {
        $layout = $requestUri === null ? self::current() : self::fromUri( $requestUri );
        if ( $layout === '' )
            return true;
        $ini = eZINI::instance( 'layout.ini' );
        return !( $ini->hasVariable( $layout, 'DebugOutput' ) && $ini->variable( $layout, 'DebugOutput' ) === 'disabled' );
    }
}

?>
