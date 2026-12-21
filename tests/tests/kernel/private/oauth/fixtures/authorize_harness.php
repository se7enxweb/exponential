<?php
/**
 * Runs the oauth/authorize view with stand-ins for the kernel classes it calls before the login, in a process of its
 * own (ezpOauthAuthorizeRedirectTest). The request is the JSON object of the first argument ("get" and "post"); the
 * known client is "known-client" with the end point https://client.example/callback.
 *
 * Prints one JSON object and exits: the status line and the Location the view answered with (expModuleViewOauthAuthorizeResponse(), whose
 * header() calls a CLI process cannot see), or the step the view reached ("login" when it asked for the user,
 * "authorization" when it went on to the client's authorization of the user).
 *
 * Optional keys of the request: "user", the signed in user as the result of hasAccessTo( 'oauth', 'authorize' )
 * ({"accessWord": ...}; without it the view stops at "login"), "siteaccess" (the current siteaccess name) and
 * "requirePolicy" (rest.ini [OAuthSettings] AuthorizeRequiresPolicy; not set when missing), "ini" (other settings of
 * [OAuthSettings], name => value) and "authorized" (true: the user has authorized the client, so the view issues the
 * code or token; the stored object is returned as "saved"). "anonymous": the request has no signed in user, and the view
 * goes on (prompt=none answers it; otherwise the sign-in form is reported as "login"). "session": the session variables
 * (expAuthTime, the time the user signed in, for prompt=login and max_age). "public-client" is a known client without a secret; the
 * authorization form is reported as "consent" (a public client sees it on every sign-in).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

$request = json_decode( $argv[1], true );
$_GET = isset( $request['get'] ) ? $request['get'] : array();
$_POST = isset( $request['post'] ) ? $request['post'] : array();
$GLOBALS['harnessRequest'] = $request;
$_SERVER['REQUEST_URI'] = '/oauth/authorize?' . http_build_query( $_GET );
$GLOBALS['harnessSession'] = isset( $request['session'] ) ? $request['session'] : array();
if ( isset( $request['siteaccess'] ) )
    $GLOBALS['eZCurrentAccess'] = array( 'name' => $request['siteaccess'] );

function harnessResult( array $result )
{
    echo json_encode( $result );
    exit( 0 );
}

function expModuleViewOauthAuthorizeResponse( $httpHeader, $location = null )
{
    $result = array( 'status' => $httpHeader, 'location' => $location );
    // the authorization code or token the view stored, when it got that far
    if ( isset( $GLOBALS['harnessSaved'] ) )
        $result['saved'] = $GLOBALS['harnessSaved'];
    harnessResult( $result );
}

// The stand-ins are declared through eval(): written as class declarations here, the autoload generator (which
// walks tests/ with -s) would map the kernel's class names to this script, and loading a class would run it.
eval( <<<'STANDINS'
class eZHTTPTool
{
    public static function instance() { return new self(); }
    public function hasPostVariable( $name ) { return isset( $_POST[$name] ); }
    public function postVariable( $name ) { return $_POST[$name]; }
    public function hasGetVariable( $name ) { return isset( $_GET[$name] ); }
    public function getVariable( $name ) { return $_GET[$name]; }
    public function hasSessionVariable( $name ) { return isset( $GLOBALS['harnessSession'][$name] ); }
    public function sessionVariable( $name ) { return $GLOBALS['harnessSession'][$name]; }
    public function setSessionVariable( $name, $value ) { $GLOBALS['harnessSession'][$name] = $value; }
}

class eZINI
{
    public static function instance( $fileName ) { return new self(); }
    public function hasVariable( $block, $name )
    {
        if ( isset( $GLOBALS['harnessRequest']['ini'][$name] ) )
            return true;
        if ( $name === 'TokenTTL' )
            return true;
        return $name === 'AuthorizeRequiresPolicy' && isset( $GLOBALS['harnessRequest']['requirePolicy'] );
    }
    public function variable( $block, $name )
    {
        if ( isset( $GLOBALS['harnessRequest']['ini'][$name] ) )
            return $GLOBALS['harnessRequest']['ini'][$name];
        return $name === 'AuthorizeRequiresPolicy' ? $GLOBALS['harnessRequest']['requirePolicy'] : '3600';
    }
}

class ezpRestClient
{
    public $endpoint_uri = 'https://client.example/callback';
    public $client_secret = 'harness-secret';

    public static function fetchByClientId( $clientId )
    {
        if ( $clientId === 'no-endpoint-client' )
        {
            $client = new self();
            $client->endpoint_uri = '';
            return $client;
        }
        if ( $clientId === 'public-client' )
        {
            $client = new self();
            $client->client_secret = '';
            return $client;
        }
        return $clientId === 'known-client' ? new self() : false;
    }

    public function isEndPointValid( $endPointUri )
    {
        return $endPointUri === $this->endpoint_uri;
    }

    public function isAuthorizedByUser( $scope, $user )
    {
        if ( empty( $GLOBALS['harnessRequest']['authorized'] ) )
            harnessResult( array( 'reached' => 'authorization' ) );
        return true;
    }
}

class ezpRestToken
{
    public $id, $refresh_token, $client_id, $user_id, $expirytime, $scope, $oidc_auth_time = 0, $nonce;
    public static function generateToken( $vary ) { return 'harness-code'; }
}

class ezpRestAuthcode
{
    public $id, $client_id, $user_id, $expirytime, $scope, $code_challenge, $code_challenge_method, $redirect_uri, $oidc_nonce, $oidc_auth_time = 0;
}

class ezcPersistentSessionInstance
{
    public static function get() { return new self(); }
    public function save( $object )
    {
        $GLOBALS['harnessSaved'] = array( 'class' => get_class( $object ) ) + get_object_vars( $object );
        unset( $GLOBALS['harnessSaved']['expirytime'] );
    }
}

class eZTemplate
{
    public static function factory() { return new self(); }
    public function setVariable( $name, $value, $namespace = false ) { $GLOBALS['harnessTemplate'][$name] = $value; }
    public function fetch( $uri )
    {
        // the sign-in form: an anonymous request ("anonymous"), or a user signed out by prompt=login or max_age
        if ( $uri === 'design:user/login.tpl' )
            harnessResult( array( 'reached' => 'login', 'loggedOut' => !empty( $GLOBALS['harnessLoggedOut'] ), 'session' => $GLOBALS['harnessSession'] ) );
        harnessResult( array( 'reached' => 'consent', 'nonce' => $GLOBALS['harnessTemplate']['httpParameters']['ConsentNonce'],
                              'target' => $GLOBALS['harnessTemplate']['redirect_target'], 'session' => $GLOBALS['harnessSession'],
                              'parameters' => $GLOBALS['harnessTemplate']['httpParameters'] ) );
    }
}

class eZSys
{
    public static function indexDir() { return ''; }
}

class ezpI18n
{
    public static function tr( $context, $text ) { return $text; }
}

class eZSiteAccess
{
    public static function current() { return isset( $GLOBALS['eZCurrentAccess'] ) ? $GLOBALS['eZCurrentAccess'] : null; }
}

class eZUser
{
    public static function currentUser()
    {
        if ( !isset( $GLOBALS['harnessRequest']['user'] ) && empty( $GLOBALS['harnessRequest']['anonymous'] ) )
            harnessResult( array( 'reached' => 'login' ) );
        return new self();
    }
    public function isRegistered() { return empty( $GLOBALS['harnessLoggedOut'] ) && empty( $GLOBALS['harnessRequest']['anonymous'] ); }
    // prompt=login: the view signs the user out and shows the sign-in form
    public static function logoutCurrent() { $GLOBALS['harnessLoggedOut'] = true; unset( $GLOBALS['harnessSession']['expAuthTime'] ); }
    public function attribute( $name ) { return 14; }
    public function hasAccessTo( $module, $function )
    {
        return $module === 'oauth' && $function === 'authorize' ? $GLOBALS['harnessRequest']['user'] : array( 'accessWord' => 'no' );
    }
}
STANDINS
);

require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/authorize_policy.php';
require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/pkce.php';
require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/consent.php';
require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/server_metadata.php';
require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/refresh_rotation.php';
require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/client_policy.php';
require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/redirect_uri.php';
require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/jwt.php';
require_once dirname( __DIR__, 6 ) . '/kernel/private/rest/classes/oauth/openid_connect.php';

$Params = array( 'Module' => null );
require dirname( __DIR__, 6 ) . '/kernel/private/modules/oauth/authorize.php';
harnessResult( array( 'reached' => 'end' ) );
