<?php
/**
 * The response cache of the GraphQL API (graphql.ini ResponseCache, ResponseCacheTtl; doc/eng-us/features/6.0/
 * graphql.md, "Speed"): the answers of persisted queries, kept per siteaccess, schema, user rights (the role hash, as
 * the view cache keys them) and variables, and expired whenever content is published or the view caches are cleared
 * (eZContentCacheManager), when a class changes, when persisted queries are stored or removed, and by
 * ezcache --clear-id=graphql (tags content and ini).
 *
 * An anonymous GET of a persisted query (?id=..., or Apollo's extensions) is answered at the very start of
 * index_rest.php by serveEarly(), before autoload, settings, siteaccess, session or database: its key is made from
 * the raw request (host, scheme, address, query string, X-Siteaccess), which is all that decides its answer. That
 * part is plain PHP and needs no kernel class. Everything else (a signed-in request, a POST) is looked up by the
 * controller once the user is known.
 *
 * An entry is one file, var/cache/graphql/responses/<2>/<key>: a line of JSON (when it was made, until when it holds,
 * its ETag, schema hash and the anonymous rate limit) and the answer. var/cache/graphql/expired holds the time of the
 * last expiry; an entry made before it is stale. Nothing is kept in memory between requests.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLResponseCache
{
    /** The format of an entry; an entry of another format is a miss. */
    const FORMAT = 1;

    /** The longest POST body the early answer reads, in bytes; a longer one goes on to the kernel. */
    const MAX_EARLY_BODY = 65536;

    /**
     * The file in the cache directory that names the directory the nodes of a cluster share for the expiry
     * (graphql.ini ResponseCacheSharedDirectory): written by forInstallation(), read by every other path, which reads
     * no settings (the early answer of index_rest.php, the expiry of eZContentCacheManager).
     */
    const SHARED_POINTER = 'shared-expiry';

    /** @var string var/cache/graphql of the installation */
    protected $dir;

    /** @var string|false|null the shared directory of the expiry (false: none, null: not read yet) */
    protected $shared = null;

    /**
     * @param string $dir
     */
    public function __construct( $dir )
    {
        $this->dir = rtrim( (string)$dir, '/' );
    }

    /**
     * @param string $root the installation root
     * @return string
     */
    public static function directoryOf( $root )
    {
        return rtrim( (string)$root, '/' ) . '/var/cache/graphql';
    }

    /**
     * @return self the cache of this installation
     */
    public static function forInstallation()
    {
        $cache = new self( self::directoryOf( expGraphQL::rootDir() ) );
        $cache->useSharedDirectory( (string)expGraphQL::setting( 'ResponseCacheSharedDirectory', '' ), expGraphQL::rootDir() );
        return $cache;
    }

    /**
     * Uses a directory every node of a cluster shares (graphql.ini ResponseCacheSharedDirectory) for the time of the
     * last expiry, next to the node's own: a publish on one node then expires the answers every node keeps. Recorded
     * in the cache directory (SHARED_POINTER) when it changes, so the paths that read no settings use it too; a change
     * expires every answer.
     *
     * @param string $shared an absolute directory, one relative to the installation root, or '' for none
     * @param string $root the installation root
     */
    public function useSharedDirectory( $shared, $root )
    {
        $shared = rtrim( trim( (string)$shared ), '/' );
        if ( $shared !== '' && !self::isAbsolutePath( $shared ) )
            $shared = rtrim( (string)$root, '/' ) . '/' . $shared;
        $pointer = $this->dir . '/' . self::SHARED_POINTER;
        $recorded = @file_get_contents( $pointer );
        $recorded = is_string( $recorded ) ? rtrim( trim( $recorded ), '/' ) : '';
        $this->shared = $shared === '' ? false : $shared;
        if ( $recorded === $shared )
            return;
        if ( $shared === '' )
            @unlink( $pointer );
        else
            self::writeFile( $pointer, $shared . "\n" );
        $this->expire();
    }

    /**
     * Whether $path is absolute: it starts with '/', or on Windows also with '\' or a drive letter ('D:\', 'D:/').
     * eZDir::isAbsolutePath() written out: the early answer runs this class before the autoloader.
     */
    private static function isAbsolutePath( $path )
    {
        if ( $path === '' )
            return false;
        if ( $path[0] === '/' )
            return true;
        return DIRECTORY_SEPARATOR === '\\' && ( $path[0] === '\\' || preg_match( '#^[A-Za-z]:[\\\\/]#', $path ) === 1 );
    }

    /**
     * @return string|false the shared directory of the expiry, as SHARED_POINTER records it; false: none
     */
    public function sharedDirectory()
    {
        if ( $this->shared === null )
        {
            $recorded = @file_get_contents( $this->dir . '/' . self::SHARED_POINTER );
            $recorded = is_string( $recorded ) ? rtrim( trim( $recorded ), '/' ) : '';
            $this->shared = $recorded === '' ? false : $recorded;
        }
        return $this->shared;
    }

    /** @return string */
    public function directory()
    {
        return $this->dir;
    }

    /**
     * The key of an anonymous request of a persisted query, from the raw request alone: a GET, or a POST with its
     * persisted query in a JSON body.
     *
     * @param array $server $_SERVER
     * @param array|null $fields the persisted query of a POST: id, persistedHash, variables, operationName, as
     *                           persistedFields() or expGraphQLServer::parseHttpRequest() read them from the body
     * @return string|null null: not a request the early cache answers (not a GET or a POST of a persisted query,
     *                     credentials, not /api/graphql)
     */
    public static function anonymousKey( array $server, $fields = null )
    {
        $shape = self::requestShape( $server, $fields );
        if ( $shape === null || self::credential( $server ) !== null )
            return null;
        return sha1( json_encode( array( self::FORMAT, 'anonymous', $shape ) ) );
    }

    /**
     * The key of a signed-in request of a persisted query: the raw request and the rights of its user.
     *
     * @param array $server $_SERVER
     * @param string $roleHash
     * @param array|null $fields see anonymousKey()
     * @return string|null null: not a request the early cache answers
     */
    public static function signedInKey( array $server, $roleHash, $fields = null )
    {
        $shape = self::requestShape( $server, $fields );
        if ( $shape === null || self::credential( $server ) === null )
            return null;
        return sha1( json_encode( array( self::FORMAT, 'signed-in', (string)$roleHash, $shape ) ) );
    }

    /**
     * What decides the answer of a persisted query, from the raw request: scheme, host, path, query string,
     * X-Siteaccess and the Origin of a CORS request (its Access-Control headers are kept with the answer); for a POST
     * also the persisted query its body names, with its variables and operation.
     *
     * @param array $server
     * @param array|null $fields see anonymousKey()
     * @return array|null null: not a GET or POST of a persisted query at /api/graphql, or HTTP basic authentication
     */
    protected static function requestShape( array $server, $fields = null )
    {
        $method = isset( $server['REQUEST_METHOD'] ) ? (string)$server['REQUEST_METHOD'] : '';
        if ( ( $method !== 'GET' && $method !== 'POST' ) || !empty( $server['PHP_AUTH_USER'] ) )
            return null;
        $persisted = null;
        if ( $method === 'POST' )
        {
            $persisted = is_array( $fields ) ? self::persistedPart( $fields ) : null;
            if ( $persisted === null )
                return null;
        }
        $uri = isset( $server['REQUEST_URI'] ) ? (string)$server['REQUEST_URI'] : '';
        $path = (string)parse_url( $uri, PHP_URL_PATH );
        if ( !preg_match( '#/api/graphql/?$#', $path ) )
            return null;
        $query = isset( $server['QUERY_STRING'] ) ? (string)$server['QUERY_STRING'] : (string)parse_url( $uri, PHP_URL_QUERY );
        if ( $method === 'GET' && !preg_match( '/(^|&)(id|extensions)=/', $query ) )
            return null;
        $https = !empty( $server['HTTPS'] ) && strtolower( (string)$server['HTTPS'] ) !== 'off';
        $shape = array( $https, isset( $server['HTTP_HOST'] ) ? strtolower( (string)$server['HTTP_HOST'] ) : '', $path, $query,
                        isset( $server['HTTP_X_SITEACCESS'] ) ? (string)$server['HTTP_X_SITEACCESS'] : '',
                        isset( $server['HTTP_ORIGIN'] ) ? strtolower( (string)$server['HTTP_ORIGIN'] ) : '' );
        if ( $persisted !== null )
            $shape[] = array( 'POST', $persisted );
        return $shape;
    }

    /**
     * @param array $fields id, persistedHash, variables, operationName
     * @return array|null what of a request's fields decides the answer of a persisted query; null: not a persisted
     *                    query
     */
    protected static function persistedPart( array $fields )
    {
        $id = isset( $fields['id'] ) && is_string( $fields['id'] ) && $fields['id'] !== '' ? $fields['id'] : null;
        $hash = isset( $fields['persistedHash'] ) && is_string( $fields['persistedHash'] ) ? strtolower( $fields['persistedHash'] ) : null;
        if ( $id === null && $hash === null )
            return null;
        return array( $id, $hash, isset( $fields['variables'] ) && is_array( $fields['variables'] ) ? $fields['variables'] : null,
                      isset( $fields['operationName'] ) && is_string( $fields['operationName'] ) && $fields['operationName'] !== '' ? $fields['operationName'] : null );
    }

    /**
     * The persisted query a POST names in a JSON body, read as expGraphQLServer::parseHttpRequest() reads it, before
     * anything of the kernel is loaded (the early answer).
     *
     * @param string $contentType the Content-Type header
     * @param string $body
     * @return array|null id, persistedHash, variables, operationName; null: not a JSON body naming a persisted query
     *                    (a form, application/graphql, an ad-hoc query, a body that cannot be read), or a query text
     *                    whose SHA-256 is not the hash it names (the kernel refuses it)
     */
    public static function persistedFields( $contentType, $body )
    {
        $contentType = strtolower( trim( explode( ';', (string)$contentType )[0] ) );
        $body = (string)$body;
        if ( $contentType !== 'application/json' && !( $contentType === '' && $body !== '' && $body[0] === '{' ) )
            return null;
        $input = json_decode( $body, true );
        if ( !is_array( $input ) )
            return null;
        $variables = isset( $input['variables'] ) ? $input['variables'] : null;
        if ( is_string( $variables ) && $variables !== '' )
        {
            $variables = json_decode( $variables, true );
            if ( !is_array( $variables ) )
                return null;
        }
        $extensions = isset( $input['extensions'] ) ? $input['extensions'] : null;
        if ( is_string( $extensions ) && $extensions !== '' )
        {
            $extensions = json_decode( $extensions, true );
            if ( !is_array( $extensions ) )
                return null;
        }
        $hash = is_array( $extensions ) && isset( $extensions['persistedQuery']['sha256Hash'] ) && is_string( $extensions['persistedQuery']['sha256Hash'] )
            ? strtolower( $extensions['persistedQuery']['sha256Hash'] ) : null;
        $id = isset( $input['id'] ) && is_string( $input['id'] ) && $input['id'] !== '' ? $input['id'] : null;
        $query = isset( $input['query'] ) && is_string( $input['query'] ) ? $input['query'] : '';
        if ( $id === null && ( $hash === null || ( trim( $query ) !== '' && hash( 'sha256', $query ) !== $hash ) ) )
            return null;
        return array( 'id' => $id, 'persistedHash' => $hash, 'variables' => is_array( $variables ) ? $variables : null,
                      'operationName' => isset( $input['operationName'] ) && is_string( $input['operationName'] ) && $input['operationName'] !== '' ? $input['operationName'] : null );
    }

    /**
     * @param array $server
     * @return string|null the SHA-256 of the credentials a request carries (an OAuth token or a personal API key, in
     *                     Authorization or X-Api-Key), null without
     */
    public static function credential( array $server )
    {
        foreach ( array( 'HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'HTTP_X_API_KEY' ) as $name )
        {
            if ( !empty( $server[$name] ) )
                return hash( 'sha256', $name === 'HTTP_X_API_KEY' ? 'key ' . trim( (string)$server[$name] ) : trim( (string)$server[$name] ) );
        }
        return null;
    }

    /**
     * What the kernel learnt about credentials when it checked them: the rights of their user and the rate limit, so
     * that the early answer can serve that user's cached answers without the kernel. Kept CredentialCacheTtl seconds,
     * and forgotten whenever an API key, a role or a user's cached rights change (forgetCredentials()).
     *
     * @param string $credential credential()
     * @param array $data roleHash, identity, rateLimit, rateWindow, ttl
     * @return bool
     */
    public function writeCredential( $credential, array $data )
    {
        $ttl = isset( $data['ttl'] ) ? (int)$data['ttl'] : 0;
        if ( $ttl <= 0 )
            return false;
        unset( $data['ttl'] );
        $now = microtime( true );
        return self::writeFile( $this->dir . '/credentials/' . substr( $credential, 0, 2 ) . '/' . $credential,
                                json_encode( array( 'format' => self::FORMAT, 'created' => $now, 'expires' => $now + $ttl ) + $data ) );
    }

    /**
     * @param string $credential
     * @param float|null $now
     * @return array|null roleHash, identity, rateLimit, rateWindow; null: unknown or no longer valid
     */
    public function readCredential( $credential, $now = null )
    {
        $data = json_decode( (string)@file_get_contents( $this->dir . '/credentials/' . substr( $credential, 0, 2 ) . '/' . $credential ), true );
        if ( !is_array( $data ) || !isset( $data['format'], $data['created'], $data['expires'], $data['roleHash'] ) || $data['format'] !== self::FORMAT )
            return null;
        $now = $now === null ? microtime( true ) : (float)$now;
        $forgotten = @file_get_contents( $this->dir . '/credentials-forgotten' );
        if ( $now >= (float)$data['expires'] || ( is_string( $forgotten ) && (float)$data['created'] <= (float)$forgotten ) )
            return null;
        return $data;
    }

    /**
     * Forgets every credential the early answer knows: the next request with credentials is checked by the kernel.
     *
     * @return bool
     */
    public function forgetCredentials()
    {
        if ( !is_dir( $this->dir ) )
            return true;
        return self::writeFile( $this->dir . '/credentials-forgotten', sprintf( '%.6F', microtime( true ) ) );
    }

    /**
     * forgetCredentials() for this installation when it has a cache (an API key, a role or a user's rights changed).
     */
    public static function forgetCredentialsIfAvailable()
    {
        ( new self( self::directoryOf( dirname( __DIR__, 3 ) ) ) )->forgetCredentials();
    }

    /**
     * $mode within EZP_FILE_MODE_MAX (config.php; doc/eng-us/bc/6.0/file-modes.md), as eZFile::fileMode(): eZFile
     * answers when it is loaded; before the autoloader (the early answer of index_rest.php) the same rule is applied
     * here, as ezpHttpCacheContract does.
     *
     * @param int $mode
     * @return int
     */
    public static function fileMode( $mode )
    {
        if ( class_exists( 'eZFile', false ) )
            return eZFile::fileMode( $mode );
        $limit = self::modeLimit( 'EZP_FILE_MODE_MAX', 0600 );
        if ( $limit === null )
        {
            $dirLimit = self::modeLimit( 'EZP_DIR_MODE_MAX', 0700 );
            $limit = $dirLimit === null ? null : ( $dirLimit & 0666 );
        }
        return $limit === null ? (int)$mode : ( (int)$mode & $limit );
    }

    /**
     * $mode within EZP_DIR_MODE_MAX, as eZDir::dirMode(); see fileMode().
     *
     * @param int $mode
     * @return int
     */
    public static function dirMode( $mode )
    {
        if ( class_exists( 'eZDir', false ) && class_exists( 'eZFile', false ) )
            return eZDir::dirMode( $mode );
        $limit = self::modeLimit( 'EZP_DIR_MODE_MAX', 0700 );
        if ( $limit === null )
        {
            $fileLimit = self::modeLimit( 'EZP_FILE_MODE_MAX', 0600 );
            $limit = $fileLimit === null ? null : ( $fileLimit | ( ( $fileLimit & 0444 ) >> 2 ) );
        }
        return $limit === null ? (int)$mode : ( (int)$mode & $limit );
    }

    /**
     * The limit the constant $name sets, as eZFile reads it: an integer mode or a string of octal digits that leaves
     * the owner $ownerBits, else null (no limit).
     *
     * @param string $name
     * @param int $ownerBits
     * @return int|null
     */
    private static function modeLimit( $name, $ownerBits )
    {
        if ( !defined( $name ) )
            return null;
        $value = constant( $name );
        $mode = null;
        if ( is_int( $value ) )
            $mode = $value >= 0 && $value <= 0777 ? $value : ( preg_match( '/^[0-7]{3}$/', (string)$value ) ? octdec( (string)$value ) : null );
        else if ( is_string( $value ) && preg_match( '/^0*([0-7]{1,3})$/', trim( $value ), $match ) )
            $mode = octdec( $match[1] );
        return $mode !== null && ( $mode & $ownerBits ) === $ownerBits ? $mode : null;
    }

    /**
     * Makes a directory (and its parents) that every process of the site can write in: PHP-FPM runs as the site's
     * user and Velocity as another, and both write answers, counters and stamps here (as var/ is shared, 0777 like
     * site.ini [FileSettings] DirectoryPermissions).
     *
     * @param string $dir
     * @return bool
     */
    public static function makeDirectory( $dir )
    {
        if ( is_dir( $dir ) )
            return true;
        $parent = dirname( $dir );
        if ( $parent !== $dir && !is_dir( $parent ) && !self::makeDirectory( $parent ) )
            return false;
        if ( !@mkdir( $dir, self::dirMode( 0777 ) ) && !is_dir( $dir ) )
            return false;
        @chmod( $dir, self::dirMode( 0777 ) );
        return true;
    }

    /**
     * Writes a file under a temporary name and renames it.
     *
     * @param string $file
     * @param string $content
     * @return bool
     */
    protected static function writeFile( $file, $content )
    {
        $dir = dirname( $file );
        if ( !self::makeDirectory( $dir ) )
            return false;
        $tmp = $dir . '/.' . basename( $file ) . '.' . getmypid() . '.' . mt_rand() . '.tmp';
        if ( @file_put_contents( $tmp, $content ) === false || !@chmod( $tmp, self::fileMode( 0666 ) ) || !@rename( $tmp, $file ) )
        {
            @unlink( $tmp );
            return false;
        }
        return true;
    }

    /**
     * The key of a persisted query run by a user (and of an anonymous one the early cache does not answer).
     *
     * @param array $parts siteaccess, schema hash, role hash, persisted hash, variables, operation name, base URL
     * @return string
     */
    public static function userKey( array $parts )
    {
        return sha1( json_encode( array( self::FORMAT, 'user', $parts ) ) );
    }

    /**
     * @param eZUser $user
     * @return string the rights of a user, as the view cache keys them: its roles and the values of its limited
     *                role assignments
     */
    public static function roleHash( eZUser $user )
    {
        return sha1( implode( '.', (array)$user->roleIDList() ) . '|' . implode( '.', (array)$user->limitValueList() ) );
    }

    /**
     * @param string $key
     * @return string
     */
    protected function file( $key )
    {
        return $this->dir . '/responses/' . substr( $key, 0, 2 ) . '/' . $key;
    }

    /**
     * @param string $key
     * @param int|null $now
     * @return array|null body, etag, schemaHash, created, expires, rateLimit, rateWindow; null: no current entry
     */
    public function read( $key, $now = null )
    {
        $content = @file_get_contents( $this->file( $key ) );
        if ( !is_string( $content ) || ( $newline = strpos( $content, "\n" ) ) === false )
            return null;
        $meta = json_decode( substr( $content, 0, $newline ), true );
        if ( !is_array( $meta ) || !isset( $meta['format'], $meta['created'], $meta['expires'] ) || $meta['format'] !== self::FORMAT )
            return null;
        $now = $now === null ? microtime( true ) : (float)$now;
        if ( (float)$meta['created'] <= $this->expiredAt() || ( $meta['expires'] > 0 && $now >= (float)$meta['expires'] ) )
            return null;
        $meta['body'] = substr( $content, $newline + 1 );
        return $meta;
    }

    /**
     * @param string $key
     * @param string $body the JSON answer
     * @param array $meta etag, schemaHash, ttl (seconds; 0: until expired), rateLimit, rateWindow
     * @param float|null $now
     * @return bool
     */
    public function write( $key, $body, array $meta, $now = null )
    {
        $now = $now === null ? microtime( true ) : (float)$now;
        $ttl = isset( $meta['ttl'] ) ? (int)$meta['ttl'] : 0;
        unset( $meta['ttl'] );
        $meta = array( 'format' => self::FORMAT, 'created' => $now, 'expires' => $ttl > 0 ? $now + $ttl : 0 ) + $meta;
        $file = $this->file( $key );
        $dir = dirname( $file );
        if ( !self::makeDirectory( $dir ) )
            return false;
        $tmp = $dir . '/.' . $key . '.' . getmypid() . '.' . mt_rand() . '.tmp';
        if ( @file_put_contents( $tmp, json_encode( $meta, JSON_UNESCAPED_SLASHES ) . "\n" . $body ) === false || !@chmod( $tmp, self::fileMode( 0666 ) ) || !@rename( $tmp, $file ) )
        {
            @unlink( $tmp );
            return false;
        }
        return true;
    }

    /**
     * @return float when the cache was last expired (0: never)
     */
    public function expiredAt()
    {
        $local = self::readStamp( $this->dir );
        $shared = $this->sharedDirectory();
        if ( $shared === false )
            return $local;
        // the shared directory cannot be reached: no answer kept here is known to be current
        if ( !is_dir( $shared ) )
            return microtime( true );
        return max( $local, self::readStamp( $shared ) );
    }

    /**
     * @param string $dir
     * @return float the time stamp of the last expiry in a directory (0: never)
     */
    protected static function readStamp( $dir )
    {
        $stamp = @file_get_contents( $dir . '/expired' );
        return is_string( $stamp ) ? (float)$stamp : 0.0;
    }

    /**
     * Expires every entry made until now, on this node and, with a shared directory, on every node of the cluster.
     *
     * @return bool
     */
    public function expire()
    {
        $now = microtime( true );
        $done = self::writeStamp( $this->dir, $now );
        $shared = $this->sharedDirectory();
        if ( $shared !== false )
            $done = self::writeStamp( $shared, $now ) && $done;
        return $done;
    }

    /**
     * @param string $dir
     * @param float $time
     * @return bool the time stamp of the last expiry was written in a directory
     */
    protected static function writeStamp( $dir, $time )
    {
        if ( !self::makeDirectory( $dir ) )
            return false;
        $tmp = $dir . '/.expired.' . getmypid() . '.' . mt_rand() . '.tmp';
        if ( @file_put_contents( $tmp, sprintf( '%.6F', $time ) ) === false || !@chmod( $tmp, self::fileMode( 0666 ) ) || !@rename( $tmp, $dir . '/expired' ) )
        {
            @unlink( $tmp );
            return false;
        }
        return true;
    }

    /**
     * Expires the cache of this installation when it has one (an installation that never used the GraphQL API gets
     * no file). Called by eZContentCacheManager whenever view caches are cleared, and on class and persisted query
     * changes.
     */
    public static function expireIfAvailable()
    {
        $dir = self::directoryOf( dirname( __DIR__, 3 ) );
        if ( is_dir( $dir ) )
            ( new self( $dir ) )->expire();
    }

    /**
     * What the cache holds now (Setup > GraphQL): the entries, their bytes, and when it was last expired.
     *
     * @return array entries, bytes, expiredAt (a Unix time, 0: never)
     */
    public function stats()
    {
        $entries = 0;
        $bytes = 0;
        foreach ( is_dir( $this->dir . '/responses' ) ? (array)glob( $this->dir . '/responses/*', GLOB_ONLYDIR ) : array() as $sub )
        {
            foreach ( (array)glob( $sub . '/*' ) as $file )
            {
                $entries++;
                $bytes += (int)@filesize( $file );
            }
        }
        return array( 'entries' => $entries, 'bytes' => $bytes, 'expiredAt' => (int)$this->expiredAt() );
    }

    /**
     * Removes every entry (ezcache --clear-id=graphql) and expires what a worker may still be writing.
     *
     * @return int how many entries were removed
     */
    public function clear()
    {
        $removed = 0;
        foreach ( is_dir( $this->dir . '/responses' ) ? (array)glob( $this->dir . '/responses/*', GLOB_ONLYDIR ) : array() as $sub )
        {
            foreach ( (array)glob( $sub . '/*' ) as $file )
            {
                if ( @unlink( $file ) )
                    $removed++;
            }
            @rmdir( $sub );
        }
        $this->expire();
        return $removed;
    }

    /**
     * The cache item of ezcache (kernel/classes/ezcache.php): the answers and the class catalogues of the schema.
     *
     * @param array $cacheItem
     */
    public static function clearCacheItem( $cacheItem = array() )
    {
        $cache = new self( self::directoryOf( dirname( __DIR__, 3 ) ) );
        $cache->clear();
        $catalogues = class_exists( 'eZSys', false ) ? eZSys::cacheDirectory() . '/graphql' : null;
        // the class catalogues, and what is made from them: the OpenAPI documents and the SDLs of the content API
        foreach ( array( 'catalogue-*.php', 'openapi-*.php', 'sdl-*.graphql' ) as $pattern )
        {
            foreach ( $catalogues !== null && is_dir( $catalogues ) ? (array)glob( $catalogues . '/' . $pattern ) : array() as $file )
                @unlink( $file );
        }
        // front ends that cache the API hear that its answers were dropped
        if ( class_exists( 'expGraphQLEventListener' ) )
            expGraphQLEventListener::cacheCleared( 'graphql' );
    }

    /**
     * Answers an anonymous GET of a persisted query from the cache, before anything of the kernel is loaded. Counts
     * the request against the anonymous rate limit stored with the entry; over it, or without an entry, the request
     * goes on to the kernel, which answers it (429, or the query).
     *
     * A POST is answered the same way when its JSON body names a persisted query (id, or Apollo's extensions): its key
     * is the raw request and the persisted query, variables and operation of its body.
     *
     * @param string $root the installation root
     * @param array $server $_SERVER
     * @param string|null $body the body of a POST; null: read php://input (at most MAX_EARLY_BODY bytes)
     * @return bool the request was answered
     */
    public static function serveEarly( $root, array $server, $body = null )
    {
        $fields = null;
        if ( isset( $server['REQUEST_METHOD'] ) && $server['REQUEST_METHOD'] === 'POST' )
        {
            if ( $body === null )
                $body = self::readBody( $server );
            $fields = $body === null ? null : self::persistedFields( isset( $server['CONTENT_TYPE'] ) ? (string)$server['CONTENT_TYPE'] : '', $body );
            if ( $fields === null )
                return false;
        }
        $cache = new self( self::directoryOf( $root ) );
        $credential = self::credential( $server );
        if ( $credential === null )
        {
            $key = self::anonymousKey( $server, $fields );
            $identity = 'ip:' . ( isset( $server['REMOTE_ADDR'] ) ? (string)$server['REMOTE_ADDR'] : '' );
            $rate = null;
        }
        else
        {
            // credentials the kernel checked a moment ago: their user's rights and rate limit
            $known = $cache->readCredential( $credential );
            if ( $known === null )
                return false;
            $key = self::signedInKey( $server, $known['roleHash'], $fields );
            $identity = isset( $known['identity'] ) ? (string)$known['identity'] : '';
            $rate = array( isset( $known['rateLimit'] ) ? (int)$known['rateLimit'] : 0, isset( $known['rateWindow'] ) ? (int)$known['rateWindow'] : 60 );
        }
        if ( $key === null )
            return false;
        $entry = $cache->read( $key );
        if ( $entry === null )
            return false;
        // a key limited to siteaccesses is never answered from an entry another siteaccess made (the kernel refuses it)
        if ( isset( $known ) && is_array( $known ) && !empty( $known['siteaccesses'] ) && is_array( $known['siteaccesses'] )
             && !in_array( isset( $entry['siteaccess'] ) ? (string)$entry['siteaccess'] : '', $known['siteaccesses'], true ) )
            return false;
        if ( $rate === null )
            $rate = array( !empty( $entry['rateLimit'] ) ? (int)$entry['rateLimit'] : 0, isset( $entry['rateWindow'] ) ? (int)$entry['rateWindow'] : 60 );
        $rateHeaders = array();
        if ( $rate[0] > 0 )
        {
            if ( !class_exists( 'expGraphQLRateLimiter', false ) )
                require_once __DIR__ . '/expgraphqlratelimiter.php';
            $limiter = new expGraphQLRateLimiter( expGraphQLRateLimiter::directoryOf( $root ) );
            $hit = $limiter->hit( $identity, $rate[0], $rate[1] );
            if ( !$hit['allowed'] )
                return false;
            $rateHeaders = expGraphQLRateLimiter::headers( $hit );
        }
        $notModified = isset( $server['HTTP_IF_NONE_MATCH'] ) && self::etagMatches( (string)$server['HTTP_IF_NONE_MATCH'], (string)$entry['etag'] );
        http_response_code( $notModified ? 304 : 200 );
        foreach ( self::headers( $entry, 'HIT', $credential === null ) + $rateHeaders as $name => $value )
            header( "$name: $value" );
        // the Access-Control headers rest.ini [CorsSettings] gave this Origin when the answer was made
        foreach ( isset( $entry['cors'] ) && is_array( $entry['cors'] ) ? $entry['cors'] : array() as $line )
            header( (string)$line, false );
        if ( !$notModified )
            echo $entry['body'];
        return true;
    }

    /**
     * The body of a POST for the early answer: php://input, which the kernel can read again (PHP-FPM keeps it, and
     * Velocity serves it per request), when the request says it is no longer than MAX_EARLY_BODY bytes.
     *
     * @param array $server
     * @return string|null null: no body, or a longer one (the kernel answers it)
     */
    protected static function readBody( array $server )
    {
        $length = isset( $server['CONTENT_LENGTH'] ) ? (string)$server['CONTENT_LENGTH'] : '';
        if ( !ctype_digit( $length ) || (int)$length < 2 || (int)$length > self::MAX_EARLY_BODY )
            return null;
        $body = @file_get_contents( 'php://input', false, null, 0, (int)$length );
        return is_string( $body ) && strlen( $body ) === (int)$length ? $body : null;
    }

    /**
     * @param array $entry etag, schemaHash
     * @param string $state HIT, MISS or BYPASS
     * @param bool $anonymous
     * @return array the headers of a cached answer
     */
    public static function headers( array $entry, $state, $anonymous )
    {
        $headers = array( 'Content-Type' => 'application/json; charset=UTF-8',
                          'ETag' => (string)$entry['etag'],
                          'Cache-Control' => $anonymous ? 'public, max-age=0, must-revalidate' : 'private, no-cache',
                          'X-GraphQL-Schema' => (string)$entry['schemaHash'],
                          'X-GraphQL-Cache' => (string)$state,
                          'Vary' => 'Origin, Authorization' );
        // the purge tags of the answer (cacheTagHeaders()), kept with it so the early answer sends them too
        foreach ( isset( $entry['tagHeaders'] ) && is_array( $entry['tagHeaders'] ) ? $entry['tagHeaders'] : array() as $name => $value )
        {
            if ( is_string( $name ) && preg_match( '/^[A-Za-z0-9-]+$/', $name ) && is_string( $value ) && preg_match( '/^[a-z0-9 -]*$/', $value )
                 && !isset( $headers[$name] ) )
                $headers[$name] = $value;
        }
        return $headers;
    }

    /** The header that names the purge tags of an answer for clients (the SDK, a front end that tags its own cache). */
    const TAG_HEADER = 'X-Exponential-Cache-Tags';

    /**
     * The purge-tag headers of an answer: X-Exponential-Cache-Tags while graphql.ini [GraphQLSettings] CacheTags is
     * enabled (the default), and the header httpcache.ini [HttpCacheSettings] TagHeader names for a purging proxy in
     * front (xkey, Surrogate-Key, Cache-Tag; none by default). The tags are those of the kernel's HTTP cache (ez-all,
     * c<object>, ct<class>, s<section>, l<location>, pl<parent>, p<node of the path>, dq), separated by spaces
     * (by commas in Cache-Tag, as Cloudflare reads it).
     *
     * @param string[] $tags
     * @param string|null $proxyHeader the TagHeader name ('' for none; null: read from httpcache.ini)
     * @param string|null $enabled CacheTags (null: read from graphql.ini)
     * @return array name => value
     */
    public static function cacheTagHeaders( array $tags, $proxyHeader = null, $enabled = null )
    {
        $enabled = $enabled === null ? (string)expGraphQL::setting( 'CacheTags', 'enabled' ) : (string)$enabled;
        if ( $enabled !== 'enabled' || !$tags )
            return array();
        $value = implode( ' ', $tags );
        $headers = array( self::TAG_HEADER => $value );
        if ( $proxyHeader === null )
        {
            $proxyHeader = '';
            if ( class_exists( 'ezpHttpCacheContract' ) )
            {
                $ini = eZINI::instance( 'httpcache.ini' );
                $proxyHeader = ezpHttpCacheContract::tagHeaderName(
                    $ini->hasVariable( 'HttpCacheSettings', 'TagHeader' ) ? $ini->variable( 'HttpCacheSettings', 'TagHeader' ) : '',
                    $ini->hasVariable( 'HttpCacheSettings', 'ProxyHeaders' ) ? $ini->variable( 'HttpCacheSettings', 'ProxyHeaders' ) : '' );
            }
        }
        if ( $proxyHeader !== '' && strcasecmp( $proxyHeader, self::TAG_HEADER ) !== 0 )
            $headers[$proxyHeader] = strcasecmp( $proxyHeader, 'Cache-Tag' ) === 0 ? implode( ',', $tags ) : $value;
        return $headers;
    }

    /**
     * @param string $body
     * @return string the ETag of an answer
     */
    public static function etag( $body )
    {
        return '"' . substr( sha1( (string)$body ), 0, 32 ) . '"';
    }

    /**
     * @param string $ifNoneMatch the If-None-Match header
     * @param string $etag
     * @return bool
     */
    public static function etagMatches( $ifNoneMatch, $etag )
    {
        if ( trim( $ifNoneMatch ) === '*' )
            return true;
        // If-None-Match compares weakly (RFC 9110): W/"x" matches "x"
        if ( strncmp( $etag, 'W/', 2 ) === 0 )
            $etag = substr( $etag, 2 );
        foreach ( explode( ',', $ifNoneMatch ) as $candidate )
        {
            $candidate = trim( $candidate );
            if ( strncmp( $candidate, 'W/', 2 ) === 0 )
                $candidate = substr( $candidate, 2 );
            if ( $candidate !== '' && $candidate === $etag )
                return true;
        }
        return false;
    }

    /**
     * Whether the answer of a query may be kept: no errors, a query operation (a mutation or a subscription runs every
     * time: an answer served from the cache would skip what it does), and no answer that names the user it ran as
     * when it is kept for every user of the same rights.
     *
     * @param array $answer
     * @param string $query
     * @param bool $signedIn
     * @param string|null $operationName the operation of the request, in a document of several
     * @return bool
     */
    public static function storable( array $answer, $query, $signedIn, $operationName = null )
    {
        if ( !empty( $answer['errors'] ) || !isset( $answer['data'] ) )
            return false;
        if ( !self::isQueryOperation( $query, $operationName ) )
            return false;
        return !$signedIn || !preg_match( '/\bcurrentUser\b/', (string)$query );
    }

    /**
     * @param string $query
     * @param string|null $operationName
     * @return bool the operation a request runs is a query (not a mutation or a subscription); false when the
     *              document cannot be read or the library is not loaded
     */
    public static function isQueryOperation( $query, $operationName = null )
    {
        if ( !class_exists( 'GraphQL\Language\Parser' ) )
            return false;
        try
        {
            $operation = \GraphQL\Utils\AST::getOperationAST( \GraphQL\Language\Parser::parse( (string)$query ), $operationName );
        }
        catch ( Exception $e )
        {
            return false;
        }
        return $operation !== null && $operation->operation === 'query';
    }
}

?>
