<?php
/**
 * The base of every expservices domain class: one public static method per service, called as
 * ezjscore/call/exp<domain>::<method>[::arg...]. See doc/eng-us/bc/6.0/backend_ezjscore_services.md.
 *
 * Every service is declared in static::$services: method => array(
 *   'summary' => '...', 'access' => array( 'module', 'function' ) | 'public' | 'user',
 *   'write' => bool (POST + form token, audited), 'args' => array( name => 'int|string|bool|json|list' ),
 *   'ai' => true | array( 'summary' => '...' ) (optional: a read service the assistant of expai may call),
 *   'returns' => '...' ).
 * Every service returns ok()/page(); expServiceException (400 args, 401 login, 403 denied, 404 not found,
 * 409 conflict, 422 invalid) becomes { ok: false, error: { code, message } } through invoke(), which the
 * ezjscore router uses for every class extending this one.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package expservices
 */

class expServiceException extends Exception
{
    /** @var string|null a machine-readable reason, error.reason of the envelope (e.g. second_factor_required) */
    public $reason = null;

    /**
     * @param string $message
     * @param int $code 400, 401, 403, 404, 409, 422 (500 for faults)
     * @param Throwable|null $previous
     * @param string|null $reason
     */
    public function __construct( $message = '', $code = 400, ?Throwable $previous = null, $reason = null )
    {
        parent::__construct( $message, (int)$code, $previous );
        $this->reason = $reason === null ? null : (string)$reason;
    }
}

abstract class expServiceBase extends ezjscServerFunctions
{
    /** @var array method => declaration, see the file comment. Overridden by every domain class. */
    public static $services = array();

    /** @var bool|null Overrides the POST and token checks (tests): true passes them */
    public static $trustRequest = null;

    /** @var array|null POST fields for tests: when set, post() reads it instead of $_POST */
    public static $postData = null;

    /** Services are never cached by the packer. */
    public static function getCacheTime( $functionName )
    {
        return -1;
    }

    // ------------------------------------------------------------------ calling

    /**
     * Calls a service and returns its envelope; exceptions become the error envelope. Used by the router.
     *
     * @param string $class domain class
     * @param string $method service
     * @param array $args positional URL arguments
     * @return array
     */
    public static function invoke( $class, $method, array $args = array() )
    {
        $saved = null;
        try
        {
            $ini = eZINI::instance( 'expservices.ini' );
            if ( $ini->hasVariable( 'Services', 'Enabled' ) && $ini->variable( 'Services', 'Enabled' ) !== 'enabled' )
                throw new expServiceException( 'The services are disabled (expservices.ini [Services] Enabled)', 403 );
            if ( !is_subclass_of( $class, 'expServiceBase' ) || !isset( $class::$services[$method] ) )
                throw new expServiceException( "No such service $class::$method", 404 );
            // A personal API token signs the request in before any guard looks at the user
            $saved = self::tokenLogin();
            $result = call_user_func( array( $class, $method ), $args );
            $decl = $class::$services[$method];
            if ( !empty( $decl['write'] ) )
                $class::auditWrite( $class, $method );
            return is_array( $result ) && array_key_exists( 'ok', $result ) ? $result : self::ok( $result );
        }
        catch ( expServiceException $e )
        {
            return self::error( $e->getCode() ?: 400, $e->getMessage(), $e->reason );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( get_class( $e ) . ': ' . $e->getMessage(), $class . '::' . $method );
            return self::error( 500, 'The service failed: ' . $e->getMessage() );
        }
        finally
        {
            self::tokenLogout( $saved );
        }
    }

    // ------------------------------------------------------------------ API tokens

    /** @var bool True while the request is signed in by a personal API token (no cookie, so no form token) */
    public static $viaToken = false;

    /** The token of the request: Authorization: Bearer <token> or X-Exp-Token, null when none was sent. */
    public static function presentedToken()
    {
        $auth = '';
        foreach ( array( 'HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION' ) as $key )
            if ( !empty( $_SERVER[$key] ) )
            {
                $auth = (string)$_SERVER[$key];
                break;
            }
        if ( $auth === '' && function_exists( 'getallheaders' ) )
            foreach ( (array)getallheaders() as $name => $value )
                if ( strcasecmp( $name, 'Authorization' ) === 0 )
                    $auth = (string)$value;
        if ( $auth !== '' && preg_match( '/^Bearer\s+(\S+)\s*$/i', $auth, $m ) )
            return $m[1];
        if ( !empty( $_SERVER['HTTP_X_EXP_TOKEN'] ) )
            return trim( (string)$_SERVER['HTTP_X_EXP_TOKEN'] );
        return null;
    }

    /**
     * Signs the request in as the owner of the presented token, for this request only: the user is set as the
     * current one without touching the session, so no cookie is created or changed.
     *
     * @return array|null what tokenLogout() puts back, null when no token was presented
     * @throws expServiceException 401 when the token is unknown, revoked or expired, or its user cannot sign in
     */
    protected static function tokenLogin()
    {
        self::$viaToken = false;
        $token = self::presentedToken();
        if ( $token === null || $token === '' )
            return null;
        if ( !class_exists( 'expServiceToken' ) )
            throw new expServiceException( 'API tokens are not available', 401 );
        $row = expServiceToken::byToken( $token );
        $why = $row === null ? 'The token is not valid' : $row->problem();
        $user = null;
        if ( $why === null )
        {
            $user = eZUser::fetch( (int)$row->attribute( 'user_id' ) );
            if ( !$user instanceof eZUser || !$user->isRegistered() || !$user->isEnabled() )
                $why = 'The user of the token cannot sign in';
        }
        if ( $why !== null )
        {
            self::audit( 'access.expservices.token.failed', array( 'verb' => 'refuse',
                'object' => array( 'type' => 'token', 'id' => $row ? (int)$row->attribute( 'id' ) : 0 ),
                'after' => array( 'reason' => $why ) ) );
            throw new expServiceException( $why, 401 );
        }
        $id = (int)$user->attribute( 'contentobject_id' );
        $saved = array();
        foreach ( array( 'eZUserGlobalInstance_', "eZUserGlobalInstance_$id" ) as $key )
            $saved[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
        $GLOBALS['eZUserGlobalInstance_'] = $user;
        $GLOBALS["eZUserGlobalInstance_$id"] = $user;
        self::$viaToken = true;
        if ( time() - (int)$row->attribute( 'last_used' ) > 60 )
        {
            $row->setAttribute( 'last_used', time() );
            $row->store();
        }
        return $saved;
    }

    /** Puts back the user globals that tokenLogin() replaced. */
    protected static function tokenLogout( $saved )
    {
        self::$viaToken = false;
        if ( !is_array( $saved ) )
            return;
        foreach ( $saved as $key => $was )
        {
            if ( $was === null )
                unset( $GLOBALS[$key] );
            else
                $GLOBALS[$key] = $was[0];
        }
    }

    /** The error envelope; error.reason only when a reason is given. */
    public static function error( $code, $message, $reason = null )
    {
        $error = array( 'code' => (int)$code, 'message' => (string)$message );
        if ( $reason !== null && $reason !== '' )
            $error['reason'] = (string)$reason;
        return array( 'ok' => false, 'error' => $error );
    }

    // ------------------------------------------------------------------ envelopes

    /** array( 'ok' => true, 'data' => ..., 'meta' => ... ) */
    protected static function ok( $data, array $meta = array() )
    {
        return array( 'ok' => true, 'data' => $data, 'meta' => $meta );
    }

    /** The paged list envelope: data is the items, meta total, offset, limit, count, has_more. */
    protected static function page( array $items, $total, $offset, $limit )
    {
        $total = (int)$total;
        $offset = (int)$offset;
        $limit = (int)$limit;
        return self::ok( array_values( $items ), array( 'total' => $total, 'offset' => $offset, 'limit' => $limit,
                                                        'count' => count( $items ), 'has_more' => $offset + count( $items ) < $total ) );
    }

    /**
     * Normalised paging from the positional arguments: array( limit, offset ), limit within
     * expservices.ini [Paging] DefaultLimit/MaxLimit.
     */
    protected static function paging( array $args, $limitIndex, $offsetIndex )
    {
        $ini = eZINI::instance( 'expservices.ini' );
        $default = $ini->hasVariable( 'Paging', 'DefaultLimit' ) ? (int)$ini->variable( 'Paging', 'DefaultLimit' ) : 25;
        $max = $ini->hasVariable( 'Paging', 'MaxLimit' ) ? (int)$ini->variable( 'Paging', 'MaxLimit' ) : 200;
        $limit = self::arg( $args, $limitIndex, 'int', $default );
        $offset = self::arg( $args, $offsetIndex, 'int', 0 );
        if ( $limit < 1 || $offset < 0 )
            throw new expServiceException( 'limit must be 1 or more and offset 0 or more', 400 );
        return array( min( $limit, $max ), $offset );
    }

    /** Slices an in-memory list the way a paged service answers: page() of the window. */
    protected static function pageOf( array $all, array $args, $limitIndex, $offsetIndex )
    {
        list( $limit, $offset ) = self::paging( $args, $limitIndex, $offsetIndex );
        $all = array_values( $all );
        return self::page( array_slice( $all, $offset, $limit ), count( $all ), $offset, $limit );
    }

    // ------------------------------------------------------------------ arguments

    /**
     * A typed positional URL argument. Without a default the argument is required (400 when missing).
     *
     * @param array $args
     * @param int $i
     * @param string $type int|string|bool|json|list
     * @param mixed $default
     */
    protected static function arg( array $args, $i, $type, $default = null )
    {
        $given = isset( $args[$i] ) && $args[$i] !== '' && $args[$i] !== null;
        if ( !$given )
        {
            if ( func_num_args() < 4 )
                throw new expServiceException( 'Argument ' . ( (int)$i + 1 ) . ' is required', 400 );
            return $default;
        }
        return self::cast( $args[$i], $type, 'Argument ' . ( (int)$i + 1 ) );
    }

    /** A typed POST field (writes), same typing as arg(). Without a default the field is required. */
    protected static function post( $name, $type, $default = null )
    {
        $source = self::$postData !== null ? self::$postData : $_POST;
        $given = isset( $source[$name] ) && $source[$name] !== '' && $source[$name] !== null;
        if ( !$given )
        {
            if ( func_num_args() < 3 )
                throw new expServiceException( "POST field '$name' is required", 400 );
            return $default;
        }
        return self::cast( $source[$name], $type, "POST field '$name'" );
    }

    /** @throws expServiceException 400 when $value is not a $type */
    protected static function cast( $value, $type, $what = 'Value' )
    {
        switch ( $type )
        {
            case 'int':
                if ( is_int( $value ) || ( is_string( $value ) && preg_match( '/^-?\d{1,18}$/', $value ) ) )
                    return (int)$value;
                throw new expServiceException( "$what must be an integer", 400 );
            case 'string':
                if ( is_array( $value ) || is_object( $value ) )
                    throw new expServiceException( "$what must be a string", 400 );
                return (string)$value;
            case 'bool':
                $v = strtolower( (string)( is_bool( $value ) ? ( $value ? '1' : '0' ) : $value ) );
                if ( in_array( $v, array( '1', 'true', 'yes', 'on' ), true ) )
                    return true;
                if ( in_array( $v, array( '0', 'false', 'no', 'off' ), true ) )
                    return false;
                throw new expServiceException( "$what must be a boolean (1/0, true/false)", 400 );
            case 'json':
                if ( is_array( $value ) )
                    return $value;
                $decoded = json_decode( (string)$value, true );
                if ( json_last_error() !== JSON_ERROR_NONE )
                    throw new expServiceException( "$what must be valid JSON: " . json_last_error_msg(), 400 );
                return $decoded;
            case 'list':
                if ( is_array( $value ) )
                    return array_values( $value );
                return array_values( array_filter( array_map( 'trim', explode( ',', (string)$value ) ), 'strlen' ) );
        }
        throw new expServiceException( "Unknown argument type '$type'", 500 );
    }

    // ------------------------------------------------------------------ access

    /**
     * Checks the declaration of a service: login and policy (with limitations) as declared in access, POST and
     * the form token for writes.
     *
     * @throws expServiceException 401 login, 403 denied or wrong method/token, 404 undeclared
     */
    protected static function guard( $method )
    {
        $services = static::$services;
        if ( !isset( $services[$method] ) )
            throw new expServiceException( 'Service ' . get_called_class() . "::$method is not declared", 404 );
        $decl = $services[$method];
        $access = isset( $decl['access'] ) ? $decl['access'] : 'user';
        $user = eZUser::currentUser();
        $registered = $user instanceof eZUser && $user->isRegistered();

        if ( $access === 'public' )
        {
            // anybody
        }
        else if ( $access === 'user' )
        {
            if ( !$registered )
                throw new expServiceException( 'You need to log in', 401 );
        }
        else if ( is_array( $access ) && count( $access ) >= 2 )
        {
            $result = $user instanceof eZUser ? $user->hasAccessTo( $access[0], $access[1] ) : array( 'accessWord' => 'no' );
            $word = isset( $result['accessWord'] ) ? $result['accessWord'] : 'no';
            if ( $word === 'no' )
            {
                if ( !$registered )
                    throw new expServiceException( 'You need to log in', 401 );
                throw new expServiceException( 'No access to ' . $access[0] . '/' . $access[1], 403 );
            }
        }
        else
            throw new expServiceException( "Service $method has no valid access declaration", 500 );

        if ( !empty( $decl['write'] ) )
            self::requireWrite();
    }

    /** @throws expServiceException unless this is a POST with the right form token */
    protected static function requireWrite()
    {
        if ( self::$trustRequest === true )
            return;
        if ( !isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' )
            throw new expServiceException( 'Changes are sent with POST', 403 );
        // A request signed in by an API token has no cookie the browser could send on its own, so there is no
        // cross-site request to forge: the token in the header is the proof, and no form token is needed.
        if ( self::$viaToken === true )
            return;
        $ini = eZINI::instance( 'expservices.ini' );
        if ( $ini->hasVariable( 'Writes', 'RequireToken' ) && $ini->variable( 'Writes', 'RequireToken' ) !== 'enabled' )
            return;
        $expected = self::formToken();
        if ( $expected === null )
            return;
        $given = isset( $_POST['ezxform_token'] ) ? (string)$_POST['ezxform_token']
               : ( isset( $_SERVER['HTTP_X_CSRF_TOKEN'] ) ? (string)$_SERVER['HTTP_X_CSRF_TOKEN'] : '' );
        if ( $given === '' || !hash_equals( $expected, $given ) )
            throw new expServiceException( 'The form token is missing or wrong (field ezxform_token or header X-CSRF-Token; see expsession::token)', 403 );
    }

    /** The form token of this session, null when the form token protection is not active. */
    public static function formToken()
    {
        if ( !class_exists( 'ezxFormToken' ) || !ezxFormToken::isEnabled() )
            return null;
        return ezxFormToken::getToken();
    }

    /** The form token the request carries (field ezxform_token or header X-CSRF-Token), '' when none. */
    protected static function presentedFormToken()
    {
        $source = self::$postData !== null ? self::$postData : $_POST;
        if ( isset( $source['ezxform_token'] ) && is_string( $source['ezxform_token'] ) && $source['ezxform_token'] !== '' )
            return $source['ezxform_token'];
        return isset( $_SERVER['HTTP_X_CSRF_TOKEN'] ) && is_string( $_SERVER['HTTP_X_CSRF_TOKEN'] ) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    }

    /**
     * Refuses a sign-in that a browser sends from another site (login CSRF: a page elsewhere signing the visitor in
     * to an account of the attacker). A request with the right form token of its session always passes. Otherwise
     * the Fetch Metadata header Sec-Fetch-Site must not be cross-site, and an Origin header must name the host that
     * was asked or one of expservices.ini [Login] TrustedOrigins[]. Clients that are not browsers send neither
     * header and pass.
     *
     * @throws expServiceException 403
     */
    protected static function refuseCrossSiteLogin()
    {
        if ( self::$trustRequest === true )
            return;
        $given = self::presentedFormToken();
        if ( $given !== '' )
        {
            $expected = self::formToken();
            if ( $expected !== null && hash_equals( (string)$expected, $given ) )
                return;
        }
        $fetchSite = isset( $_SERVER['HTTP_SEC_FETCH_SITE'] ) ? strtolower( trim( (string)$_SERVER['HTTP_SEC_FETCH_SITE'] ) ) : '';
        $origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? trim( (string)$_SERVER['HTTP_ORIGIN'] ) : '';
        if ( $origin !== '' && self::isTrustedOrigin( $origin ) )
            return;
        if ( $fetchSite === 'cross-site' || $origin !== '' )
            throw new expServiceException( 'Signing in from another site is refused: send the request from this site, or with the form token of the session (expsession::token)', 403, null, 'cross_site_login' );
    }

    /**
     * Whether an Origin header names the host the request was sent to, or one of [Login] TrustedOrigins[].
     *
     * @param string $origin scheme://host[:port], or 'null'
     * @return bool
     */
    public static function isTrustedOrigin( $origin )
    {
        $origin = strtolower( rtrim( trim( (string)$origin ), '/' ) );
        $parts = parse_url( $origin );
        if ( $origin === 'null' || !is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) )
            return false;
        $host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( trim( (string)$_SERVER['HTTP_HOST'] ) ) : '';
        $originHost = $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
        if ( $host !== '' && ( $originHost === $host || preg_replace( '/:(80|443)$/', '', $host ) === $originHost ) )
            return true;
        $ini = eZINI::instance( 'expservices.ini' );
        if ( $ini->hasVariable( 'Login', 'TrustedOrigins' ) )
            foreach ( (array)$ini->variable( 'Login', 'TrustedOrigins' ) as $trusted )
                if ( is_string( $trusted ) && $trusted !== '' && strtolower( rtrim( trim( $trusted ), '/' ) ) === $origin )
                    return true;
        return false;
    }

    /** @var string|null Directory of the throttle counters (tests); null: var/cache/expservices/rate of the site */
    public static $throttleDirectory = null;

    /**
     * Counts a request of the client address against expservices.ini [Throttle] <name>Limit per <name>Window
     * seconds.
     *
     * @param string $name LoginCheck
     * @throws expServiceException 429 when the client is over the limit
     */
    protected static function throttle( $name )
    {
        $ini = eZINI::instance( 'expservices.ini' );
        $limit = $ini->hasVariable( 'Throttle', $name . 'Limit' ) ? (int)$ini->variable( 'Throttle', $name . 'Limit' ) : 30;
        $window = $ini->hasVariable( 'Throttle', $name . 'Window' ) ? (int)$ini->variable( 'Throttle', $name . 'Window' ) : 600;
        if ( $limit <= 0 || !class_exists( 'expGraphQLRateLimiter' ) )
            return;
        $dir = self::$throttleDirectory !== null ? self::$throttleDirectory : eZSys::cacheDirectory() . '/expservices/rate';
        $ip = eZSys::clientIP();
        $hit = ( new expGraphQLRateLimiter( $dir ) )->hit( strtolower( $name ) . ':' . ( $ip ? $ip : 'unknown' ), $limit, $window );
        if ( empty( $hit['allowed'] ) )
            throw new expServiceException( 'Too many requests; try again in ' . (int)$hit['reset'] . ' seconds', 429, null, 'rate_limited' );
    }

    /** Records the audit event of a write: service.<domain>.<method>. */
    protected static function audit( $name, array $event )
    {
        if ( !class_exists( 'expAudit' ) )
            return null;
        try
        {
            return expAudit::event( $name, $event );
        }
        catch ( Throwable $e )
        {
            return null;
        }
    }

    /** The automatic audit event of a successful write, written by invoke(). */
    public static function auditWrite( $class, $method )
    {
        $ini = eZINI::instance( 'expservices.ini' );
        if ( $ini->hasVariable( 'Writes', 'Audit' ) && $ini->variable( 'Writes', 'Audit' ) !== 'enabled' )
            return null;
        $domain = strtolower( preg_replace( '/^exp|Services?$/i', '', $class ) );
        return self::audit( 'service.' . ( $domain !== '' ? $domain : 'core' ) . '.' . strtolower( $method ),
                            array( 'verb' => 'service', 'x' => array( 'class' => $class, 'method' => $method ) ) );
    }

    /**
     * Fetches a node and checks the current user's right on it.
     *
     * @param int $nodeId
     * @param string $function read, edit, remove, create, move, hide ... (eZContentObjectTreeNode::can<Function>)
     * @return eZContentObjectTreeNode
     * @throws expServiceException 404 no such node, 403 denied
     */
    protected static function node( $nodeId, $function = 'read' )
    {
        if ( !is_numeric( $nodeId ) || (int)$nodeId < 1 )
            throw new expServiceException( 'The node id must be a positive integer', 400 );
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        if ( !$node instanceof eZContentObjectTreeNode )
            throw new expServiceException( "Node $nodeId does not exist", 404 );
        $check = 'can' . ucfirst( $function );
        if ( !method_exists( $node, $check ) )
            throw new expServiceException( "Unknown node right '$function'", 500 );
        if ( !$node->$check() )
            throw new expServiceException( "No $function access to node $nodeId", 403 );
        return $node;
    }

    // ------------------------------------------------------------------ helpers shared by the domains

    /** Whether the current user has module/function (accessWord other than no). */
    protected static function can( $module, $function )
    {
        $user = eZUser::currentUser();
        if ( !$user instanceof eZUser )
            return false;
        $access = $user->hasAccessTo( $module, $function );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    /** The named attributes of a persistent object as an array (missing ones are null). */
    protected static function attrs( $object, array $names )
    {
        $out = array();
        foreach ( $names as $name )
            $out[$name] = $object->hasAttribute( $name ) ? $object->attribute( $name ) : null;
        return $out;
    }

    /** A timestamp as ISO 8601, null for 0/empty. */
    protected static function iso( $timestamp )
    {
        return $timestamp ? gmdate( 'c', (int)$timestamp ) : null;
    }
}
