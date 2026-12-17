<?php
/**
 * File containing the expOAuthRedirectUri class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * The redirect URIs of an OAuth client: how they are registered and how the redirect_uri of a request is matched
 * against them (RFC 6749 section 3.1.2, RFC 8252 sections 7 and 8, OAuth 2.0 Security BCP RFC 9700 section 4.1).
 *
 * A client registers one or more redirect URIs (ezprest_clients.redirect_uris, one per line; endpoint_uri keeps the
 * first one for code written before 6.0.15). A request names one of them, compared as a whole string, with a single
 * exception: an http address on a loopback IP literal (127.0.0.1 or [::1]) matches with any port, because a native
 * desktop application listens on a port the operating system gives it at the time of the request (RFC 8252,
 * section 7.3). Scheme, host, path and query must still be identical. "localhost" is not treated as loopback: a name
 * can be resolved elsewhere (RFC 8252, section 8.3), so it is compared as a whole like every other address.
 *
 * What a client may register:
 *
 * - https addresses with a host (web applications and claimed https links of native apps, RFC 8252 section 7.2);
 * - http only on a loopback IP literal (127.0.0.1, [::1]) for a public client; a confidential client may still keep
 *   another http address, as it could before 6.0.15;
 * - private-use URI schemes of native apps (RFC 8252 section 7.1), such as earth.exponential.app:/oauth/callback;
 *   a public client must use a reverse domain name (a scheme with a dot), so two applications are unlikely to claim
 *   the same scheme;
 * - never a fragment, user information, white space or control characters, and never a scheme that runs code or reads
 *   local data in a browser (javascript, data, vbscript, file, about, blob, filesystem).
 *
 * No database and no kernel: tested in tests/tests/kernel/private/oauth/expOAuthRedirectUriTest.php.
 *
 * @since 6.0.15
 */
class expOAuthRedirectUri
{
    /** The longest redirect URI accepted, in bytes */
    const MAX_LENGTH = 2000;

    /** The most redirect URIs one client may register */
    const MAX_COUNT = 20;

    /** @var string[] schemes that are never a redirect target */
    private static $refusedSchemes = array( 'javascript', 'data', 'vbscript', 'file', 'about', 'blob', 'filesystem', 'view-source', 'ws', 'wss' );

    /**
     * The redirect URIs of a stored list: one per line, trimmed, without empty lines and duplicates, in their order.
     *
     * @param mixed $text the stored or posted list (a string, or an array of strings)
     * @return string[]
     */
    public static function parseList( $text )
    {
        if ( is_array( $text ) )
            $lines = $text;
        else
            $lines = preg_split( '/\r\n|\r|\n/', (string)$text );
        $result = array();
        foreach ( $lines as $line )
        {
            if ( !is_string( $line ) )
                continue;
            $line = trim( $line );
            if ( $line !== '' && !in_array( $line, $result, true ) )
                $result[] = $line;
        }
        return $result;
    }

    /**
     * The list as it is stored: one per line.
     *
     * @param string[] $uris
     * @return string
     */
    public static function formatList( array $uris )
    {
        return implode( "\n", self::parseList( $uris ) );
    }

    /**
     * The redirect URIs a client has: its list, or the single end point of a client stored before the list existed.
     *
     * @param mixed $redirectUris ezprest_clients.redirect_uris
     * @param mixed $endpointUri ezprest_clients.endpoint_uri
     * @return string[]
     */
    public static function registered( $redirectUris, $endpointUri )
    {
        $list = self::parseList( is_string( $redirectUris ) ? $redirectUris : '' );
        if ( !$list && is_string( $endpointUri ) && $endpointUri !== '' )
            $list = array( $endpointUri );
        return $list;
    }

    /**
     * Checks a list of redirect URIs before it is stored.
     *
     * @param string[] $uris
     * @param bool $publicClient a client without a secret
     * @return string[] the problems, empty when the list may be stored
     */
    public static function validateList( array $uris, $publicClient )
    {
        $errors = array();
        if ( count( $uris ) > self::MAX_COUNT )
            $errors[] = 'At most ' . self::MAX_COUNT . ' redirect URIs can be registered.';
        if ( $publicClient && !$uris )
            $errors[] = 'A public client needs at least one redirect URI.';
        foreach ( $uris as $uri )
        {
            $error = self::validate( $uri, $publicClient );
            if ( $error !== null )
                $errors[] = $uri . ': ' . $error;
        }
        return $errors;
    }

    /**
     * Checks one redirect URI before it is stored.
     *
     * @param mixed $uri
     * @param bool $publicClient a client without a secret
     * @return string|null null when the address may be registered, otherwise the reason
     */
    public static function validate( $uri, $publicClient )
    {
        if ( !is_string( $uri ) || $uri === '' )
            return 'The address is empty.';
        if ( strlen( $uri ) > self::MAX_LENGTH )
            return 'The address is longer than ' . self::MAX_LENGTH . ' characters.';
        if ( preg_match( '/[\x00-\x20\x7f]/', $uri ) || !preg_match( '//u', $uri ) )
            return 'The address contains white space or control characters.';
        if ( strpos( $uri, '#' ) !== false )
            return 'A redirect URI must not contain a fragment (#).';

        $parts = self::parse( $uri );
        if ( $parts === null )
            return 'The address must be absolute, such as https://app.example.com/callback or com.example.app:/callback.';
        $scheme = $parts['scheme'];

        if ( in_array( $scheme, self::$refusedSchemes, true ) )
            return "The scheme $scheme: is not allowed for a redirect URI.";
        if ( $parts['user'] !== null )
            return 'A redirect URI must not contain user information (user@).';

        if ( $scheme === 'https' || $scheme === 'http' )
        {
            if ( $parts['host'] === null || $parts['host'] === '' )
                return "An $scheme redirect URI needs a host.";
            // a host is a DNS name or an IP literal: no backslash (browsers read it as /), no percent encoding
            if ( !self::isValidHost( $parts['host'] ) )
                return 'The host of the address is not a valid host name or IP address.';
        }

        if ( $scheme === 'https' )
            return null;

        if ( $scheme === 'http' )
        {
            if ( $publicClient && !self::isLoopbackHost( $parts['host'] ) )
                return 'A public client may use http only on a loopback address (http://127.0.0.1 or http://[::1], any port); use https otherwise.';
            return null;
        }

        // a private-use scheme of a native application (RFC 8252, section 7.1)
        if ( $publicClient && strpos( $scheme, '.' ) === false )
            return 'A public client must use a private-use scheme in reverse domain name order, such as com.example.app:/callback.';
        return null;
    }

    /**
     * Whether the redirect_uri of a request is one of the registered redirect URIs.
     *
     * @param mixed $requested the redirect_uri of the request
     * @param string[] $registered
     * @param bool $loopbackAnyPort a loopback address matches with any port (public clients; a confidential client's
     *                              addresses are compared exactly, as before 6.0.15)
     * @return bool
     */
    public static function matches( $requested, array $registered, $loopbackAnyPort = true )
    {
        if ( !is_string( $requested ) || $requested === '' )
            return false;
        foreach ( $registered as $uri )
        {
            if ( is_string( $uri ) && $uri !== '' && hash_equals( $uri, $requested ) )
                return true;
        }

        // RFC 8252, section 7.3: a loopback redirect URI matches with any port
        if ( !$loopbackAnyPort || strpos( $requested, '#' ) !== false || preg_match( '/[\x00-\x20\x7f]/', $requested ) )
            return false;
        $request = self::parse( $requested );
        if ( $request === null || $request['scheme'] !== 'http' || $request['user'] !== null
             || $request['host'] === null || !self::isLoopbackHost( $request['host'] ) )
            return false;
        foreach ( $registered as $uri )
        {
            if ( !is_string( $uri ) )
                continue;
            $parts = self::parse( $uri );
            if ( $parts === null || $parts['scheme'] !== 'http' || $parts['user'] !== null
                 || $parts['host'] === null || !self::isLoopbackHost( $parts['host'] ) )
                continue;
            if ( $parts['host'] === $request['host'] && $parts['path'] === $request['path'] && $parts['query'] === $request['query'] )
                return true;
        }
        return false;
    }

    /**
     * A DNS name (letters, digits, hyphens, dots; no leading, trailing or double dot) or an IPv4 or bracketed IPv6
     * literal.
     *
     * @param string $host as parse() gives it (lower case)
     * @return bool
     */
    public static function isValidHost( $host )
    {
        if ( preg_match( '/^\[([0-9a-f:.]+)\]\z/', $host, $m ) )
            return filter_var( $m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) !== false;
        if ( preg_match( '/^[0-9.]+\z/', $host ) )
            return filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) !== false;
        return strlen( $host ) <= 253
               && (bool)preg_match( '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/', $host );
    }

    /**
     * A loopback IP literal: 127.0.0.1 or [::1] (RFC 8252, section 7.3). Not "localhost" (section 8.3).
     *
     * @param string $host the host as parse() gives it
     * @return bool
     */
    public static function isLoopbackHost( $host )
    {
        return $host === '127.0.0.1' || $host === '[::1]';
    }

    /**
     * The parts of an absolute URI, or null when it is not one. Strict: the scheme is lower-cased for the comparison
     * only, the host is compared as written (lower-cased), the rest byte by byte.
     *
     * @param string $uri
     * @return array|null scheme, user, host (with brackets for IPv6), port, path, query
     */
    public static function parse( $uri )
    {
        if ( !preg_match( '/^([A-Za-z][A-Za-z0-9+.\-]*):(.*)\z/s', $uri, $m ) )
            return null;
        $scheme = strtolower( $m[1] );
        $rest = $m[2];
        $result = array( 'scheme' => $scheme, 'user' => null, 'host' => null, 'port' => null, 'path' => '', 'query' => null );

        $queryAt = strpos( $rest, '?' );
        if ( $queryAt !== false )
        {
            $result['query'] = substr( $rest, $queryAt + 1 );
            $rest = substr( $rest, 0, $queryAt );
        }

        if ( strncmp( $rest, '//', 2 ) === 0 )
        {
            $rest = substr( $rest, 2 );
            $slash = strpos( $rest, '/' );
            $authority = $slash === false ? $rest : substr( $rest, 0, $slash );
            $result['path'] = $slash === false ? '' : substr( $rest, $slash );
            $at = strrpos( $authority, '@' );
            if ( $at !== false )
            {
                $result['user'] = substr( $authority, 0, $at );
                $authority = substr( $authority, $at + 1 );
            }
            if ( preg_match( '/^(\[[0-9A-Fa-f:.]+\])(?::([0-9]*))?\z/', $authority, $a )
                 || preg_match( '/^([^:\[\]]*)(?::([0-9]*))?\z/', $authority, $a ) )
            {
                $result['host'] = strtolower( $a[1] );
                $result['port'] = isset( $a[2] ) && $a[2] !== '' ? (int)$a[2] : null;
                if ( $result['port'] !== null && ( $result['port'] < 1 || $result['port'] > 65535 ) )
                    return null;
            }
            else
                return null;
        }
        else
        {
            // scheme:/path or scheme:path (a private-use scheme, RFC 8252 section 7.1)
            if ( $rest === '' )
                return null;
            $result['path'] = $rest;
        }
        return $result;
    }
}
