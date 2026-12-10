<?php
/**
 * Whether a POST to the GraphQL end point /api/graphql may read from a read replica ([DatabaseSettings]
 * UseSlaveServer, eZDBInterface::requestMayReadReplica()): only a request without a session or credentials whose
 * document holds queries alone. A GET or HEAD of a visitor who is not signed in already reads the replica; a
 * GraphQL client sends most of its queries as POST, so without this every one of them crossed to the primary.
 *
 * A POST may read the replica when all of these hold; anything else, and anything this class cannot read with
 * certainty, reads the primary:
 *
 *  - the path is /api/graphql (not /api/graphql/subscribe, not the session end point graphql/query);
 *  - no session cookie (is_logged_in, the session cookie of site.ini [Session], PHPSESSID) and no credentials
 *    (Authorization, X-Api-Key, HTTP basic authentication): a client that writes reads its own writes;
 *  - the body is JSON (application/json, or no type and a body that starts with "{") or application/graphql, at most
 *    MAX_BODY_BYTES long; not a form and not a multipart upload (an upload is always a mutation);
 *  - the document parses (webonyx/graphql-php), holds at least one operation, every operation in it is a query and
 *    it defines nothing but operations and fragments: a document with a mutation or a subscription anywhere reads
 *    the primary, whichever operation operationName picks;
 *  - a persisted query (id, or extensions.persistedQuery.sha256Hash without the text) is looked up in the store of
 *    persisted queries and read as above; an id the store does not know reads the primary.
 *
 * The rest of the replica rule stays as it is: the first statement that is not a plain SELECT pins the request to
 * the primary, and a replica that is not current is not read (doc/eng-us/bc/6.0/postgresql-read-replica.md).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 * @since 6.0.15
 */

class expGraphQLReplicaRequest
{
    /** The longest body read to decide, in bytes (expGraphQLServer::MAX_QUERY_BYTES); a longer one reads the primary. */
    const MAX_BODY_BYTES = 100000;

    /**
     * Whether a POST may read from the replica.
     *
     * @param array $server $_SERVER
     * @param array $cookies $_COOKIE
     * @param string|null $body the body; null: read php://input (PHP-FPM keeps it, Velocity serves it per request)
     * @param callable|null $findPersisted function( string $id ): ?string, the text of a persisted query; null: the
     *                                     store of the installation (expGraphQLPersistedQueries::fromSettings())
     * @return bool
     */
    public static function mayReadReplica( array $server, array $cookies, $body = null, $findPersisted = null )
    {
        $method = isset( $server['REQUEST_METHOD'] ) ? strtoupper( (string)$server['REQUEST_METHOD'] ) : '';
        if ( $method !== 'POST' || !self::isEndpoint( $server ) )
            return false;
        if ( self::hasCredentials( $server ) || self::hasSessionCookie( $cookies ) )
            return false;
        $contentType = isset( $server['CONTENT_TYPE'] ) ? (string)$server['CONTENT_TYPE'] : ( isset( $server['HTTP_CONTENT_TYPE'] ) ? (string)$server['HTTP_CONTENT_TYPE'] : '' );
        $contentType = strtolower( trim( explode( ';', $contentType )[0] ) );
        if ( $contentType !== '' && $contentType !== 'application/json' && $contentType !== 'application/graphql' )
            return false;
        if ( $body === null )
            $body = self::readBody( $server );
        if ( !is_string( $body ) || $body === '' || strlen( $body ) > self::MAX_BODY_BYTES )
            return false;
        $query = self::queryOfBody( $contentType, $body, $findPersisted );
        return $query !== null && self::isReadOnlyDocument( $query );
    }

    /**
     * @param array $server
     * @return bool the request is for /api/graphql itself (with or without a trailing slash, under any prefix)
     */
    public static function isEndpoint( array $server )
    {
        $uri = isset( $server['REQUEST_URI'] ) ? (string)$server['REQUEST_URI'] : '';
        $path = parse_url( $uri, PHP_URL_PATH );
        return is_string( $path ) && (bool)preg_match( '#/api/graphql/?$#', $path );
    }

    /**
     * @param array $server
     * @return bool the request carries credentials: Authorization, X-Api-Key or HTTP basic authentication
     */
    public static function hasCredentials( array $server )
    {
        foreach ( array( 'HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'HTTP_X_API_KEY', 'PHP_AUTH_USER', 'PHP_AUTH_DIGEST' ) as $name )
        {
            if ( isset( $server[$name] ) && trim( (string)$server[$name] ) !== '' )
                return true;
        }
        return false;
    }

    /**
     * @param array $cookies
     * @return bool a cookie of a session: is_logged_in, a name that starts with the session name prefix of site.ini
     *              [Session] (eZSESSID by default, per siteaccess eZSESSID<md5>), PHPSESSID or session_name()
     */
    public static function hasSessionCookie( array $cookies )
    {
        if ( !empty( $cookies['is_logged_in'] ) )
            return true;
        $prefixes = array( 'ezsessid', 'phpsessid' );
        $name = session_name();
        if ( is_string( $name ) && $name !== '' )
            $prefixes[] = strtolower( $name );
        if ( class_exists( 'eZINI', false ) && eZINI::isLoaded( 'site.ini' ) )
        {
            $prefix = (string)eZINI::instance()->variable( 'Session', 'SessionNamePrefix' );
            if ( $prefix !== '' )
                $prefixes[] = strtolower( $prefix );
        }
        foreach ( array_keys( $cookies ) as $cookie )
        {
            foreach ( $prefixes as $prefix )
            {
                if ( strncmp( strtolower( (string)$cookie ), $prefix, strlen( $prefix ) ) === 0 )
                    return true;
            }
        }
        return false;
    }

    /**
     * The document a body runs, as expGraphQLServer::parseHttpRequest() reads it.
     *
     * @param string $contentType lower case, without parameters
     * @param string $body
     * @param callable|null $findPersisted see mayReadReplica()
     * @return string|null the document; null: a body that cannot be read, a batch (a JSON list), a text that does not
     *                     match the hash it names, or a persisted query the store does not know
     */
    public static function queryOfBody( $contentType, $body, $findPersisted = null )
    {
        $body = (string)$body;
        if ( $contentType === 'application/graphql' )
            return trim( $body ) === '' ? null : $body;
        if ( $contentType === '' && substr( $body, 0, 1 ) !== '{' )
            return null;
        $input = json_decode( $body, true );
        if ( !is_array( $input ) || ( $input !== array() && array_keys( $input ) === range( 0, count( $input ) - 1 ) ) )
            return null;
        $extensions = isset( $input['extensions'] ) ? $input['extensions'] : null;
        if ( is_string( $extensions ) && $extensions !== '' )
            $extensions = json_decode( $extensions, true );
        $hash = is_array( $extensions ) && isset( $extensions['persistedQuery']['sha256Hash'] ) && is_string( $extensions['persistedQuery']['sha256Hash'] )
            ? strtolower( $extensions['persistedQuery']['sha256Hash'] ) : null;
        $id = isset( $input['id'] ) && is_string( $input['id'] ) && $input['id'] !== '' ? $input['id'] : null;
        if ( isset( $input['query'] ) && !is_string( $input['query'] ) )
            return null;
        $query = isset( $input['query'] ) ? $input['query'] : '';
        // as expGraphQLServer::resolvePersisted(): an id runs the stored query whatever text comes with it; a hash
        // without text runs the stored query; a text with a hash must be the text of that hash (else refused)
        if ( $id !== null )
            $persistedId = $id;
        else if ( $hash !== null && trim( $query ) === '' )
            $persistedId = $hash;
        else if ( $hash !== null && hash( 'sha256', $query ) !== $hash )
            return null;
        else
            return trim( $query ) === '' ? null : $query;
        try
        {
            if ( $findPersisted === null )
            {
                if ( !class_exists( 'expGraphQLPersistedQueries' ) )
                    return null;
                $found = expGraphQLPersistedQueries::fromSettings()->find( $persistedId );
            }
            else
                $found = call_user_func( $findPersisted, $persistedId );
        }
        catch ( Throwable $e )
        {
            return null;
        }
        return is_string( $found ) && trim( $found ) !== '' ? $found : null;
    }

    /**
     * @param string $query
     * @return bool the document parses, holds at least one operation, every operation is a query and it defines
     *              nothing but operations and fragments; false without webonyx/graphql-php
     */
    public static function isReadOnlyDocument( $query )
    {
        if ( !class_exists( 'GraphQL\Language\Parser' ) )
            return false;
        try
        {
            $document = \GraphQL\Language\Parser::parse( (string)$query, array( 'noLocation' => true ) );
        }
        catch ( Throwable $e )
        {
            return false;
        }
        $operations = 0;
        foreach ( $document->definitions as $definition )
        {
            if ( $definition instanceof \GraphQL\Language\AST\OperationDefinitionNode )
            {
                if ( $definition->operation !== 'query' )
                    return false;
                $operations++;
            }
            else if ( !$definition instanceof \GraphQL\Language\AST\FragmentDefinitionNode )
                return false;
        }
        return $operations > 0;
    }

    /**
     * @param array $server
     * @return string|null the body of the request from php://input, when it says it is at most MAX_BODY_BYTES long
     */
    protected static function readBody( array $server )
    {
        $length = isset( $server['CONTENT_LENGTH'] ) ? (string)$server['CONTENT_LENGTH'] : '';
        if ( !ctype_digit( $length ) || (int)$length < 2 || (int)$length > self::MAX_BODY_BYTES )
            return null;
        $body = @file_get_contents( 'php://input', false, null, 0, (int)$length );
        return is_string( $body ) && strlen( $body ) === (int)$length ? $body : null;
    }
}

?>
