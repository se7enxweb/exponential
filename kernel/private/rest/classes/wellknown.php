<?php
/**
 * File containing the expRestWellKnown class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Well-known URIs (RFC 8615) answered by the REST kernel: /.well-known/<name> is routed to a REST route below the API
 * prefix when rest.ini [WellKnownSettings] Map[<name>] names one. The kernel maps oauth-authorization-server (RFC 8414)
 * to /auth/v1/oauth/metadata; an extension adds its own names in its settings/rest.ini.append.php, for example
 * Map[assetlinks.json]=/appconnect/v1/assetlinks.json, with the route of its REST provider. Every other name stays
 * unrouted (404). A file that exists below /.well-known on disk is served by the web server before this.
 *
 * No database: tested in tests/tests/kernel/private/oauth/expOAuthPublicClientRulesTest.php.
 *
 * @since 6.0.15
 */
class expRestWellKnown
{
    const PREFIX = '/.well-known/';

    /** A well-known name: a single path segment without a leading dot */
    const NAME_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._\-]{0,127}\z/';

    /**
     * The route (below the API prefix) a request address is mapped to, or null.
     *
     * @param mixed $uri the request address as the REST request parser leaves it
     * @param array $map rest.ini [WellKnownSettings] Map[]: name => route below the API prefix
     * @return string|null
     */
    public static function route( $uri, array $map )
    {
        if ( !is_string( $uri ) )
            return null;
        $path = (string)parse_url( $uri, PHP_URL_PATH );
        if ( strncmp( $path, self::PREFIX, strlen( self::PREFIX ) ) !== 0 )
            return null;
        $name = substr( $path, strlen( self::PREFIX ) );
        if ( !preg_match( self::NAME_PATTERN, $name ) || !isset( $map[$name] ) )
            return null;
        $route = $map[$name];
        // a route is an absolute path below the API prefix, nothing else (no scheme, no host, no dot segments)
        if ( !is_string( $route ) || !preg_match( '#^/[A-Za-z0-9][A-Za-z0-9._\-/]*\z#', $route ) || strpos( $route, '..' ) !== false || strpos( $route, '//' ) !== false )
            return null;
        return $route;
    }

    /**
     * Whether a request address is a well-known URI the REST kernel decides on: /.well-known/<name>, one path segment
     * of the name form. index.php hands such an address to the REST kernel, as .htaccess_root does, without reading
     * the map: an extension's Map[] lines (settings/rest.ini.append.php of the extension) are only read once the
     * kernel has activated the extensions, so a check of the map there saw the kernel's own names only.
     *
     * @param mixed $uri the request address (path with an optional query)
     * @return bool
     */
    public static function isWellKnownAddress( $uri )
    {
        if ( !is_string( $uri ) )
            return false;
        $path = (string)parse_url( $uri, PHP_URL_PATH );
        if ( strncmp( $path, self::PREFIX, strlen( self::PREFIX ) ) !== 0 )
            return false;
        return (bool)preg_match( self::NAME_PATTERN, substr( $path, strlen( self::PREFIX ) ) );
    }
    /**
     * rest.ini [WellKnownSettings] Map[].
     *
     * @param eZINI|object|null $restINI
     * @return array
     */
    public static function map( $restINI )
    {
        if ( !is_object( $restINI ) || !$restINI->hasVariable( 'WellKnownSettings', 'Map' ) )
            return array();
        $map = $restINI->variable( 'WellKnownSettings', 'Map' );
        return is_array( $map ) ? $map : array();
    }
}
