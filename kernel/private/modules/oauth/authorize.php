<?php
/**
 * File containing the oauth/authorize view definition
 *
 * @param string $_GET[client_id] the client application identifier, as in ezpRestClient
 * @param string $_GET[redirect_uri] the URI the view should redirect to in case of success
 * @param string $_GET[response_type] the requested response type. Can be code_and_token, code, or token
 * @param string $_GET[scope] the permissions scope the client requests (optional)
 * @param string $_GET[state] an opaque value of the client, sent back unchanged with the code, the token or the error
 *                            (optional, RFC 6749 section 4.1.2)
 * @param string $_GET[code_challenge] PKCE challenge (RFC 7636), stored with the authorization code (optional unless
 *                                     rest.ini [OAuthSettings] requires PKCE for the client)
 * @param string $_GET[code_challenge_method] S256, or plain when AllowPlainPkce is enabled
 * @param string $_GET[nonce] OpenID Connect: a value the ID token repeats (with the scope openid)
 * @param string $_GET[prompt] OpenID Connect: none (no page: login_required or consent_required instead), login or
 *                             select_account (sign in again), consent (ask again)
 * @param string $_GET[max_age] OpenID Connect: the oldest sign-in accepted, in seconds
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package oauth
 */

if ( !function_exists( 'expModuleViewOauthAuthorizeError' ) ) {
/**
 * oAuth error handler function. Terminates execution after redirecting.
 *
 * @param string $redirectUri The URI the error should be sent to
 * @param string $errorCode The error code, as defined in section 3.2.1
 * @param string $message A human readable error message explaining the error
 * @param string|false $state The state parameter of the request, sent back unchanged; false when it had none
 *
 * @return void
 */
function expModuleViewOauthAuthorizeError( $redirectUri, $errorCode, $message = null, $state = false )
{
    $parameters = array( 'error' => $errorCode );
    if( $message !== null )
        $parameters['error_description'] = $message;
    expModuleViewOauthAuthorizeResponse( '302 Found', expModuleViewOauthAuthorizeLocation( $redirectUri, $parameters, $state ) );
}
}

if ( !function_exists( 'expModuleViewOauthAuthorizeConsentKey' ) ) {
/**
 * The key of an authorization request's consent form: a hash of its parameters, so the one-time value of one request
 * does not authorize another (another redirect URI, challenge or state).
 *
 * @param array $parameters
 * @return string
 */
function expModuleViewOauthAuthorizeConsentKey( array $parameters )
{
    return substr( hash( 'sha256', json_encode( $parameters ) ), 0, 32 );
}

/**
 * A new one-time value for the consent form of $key, kept in the session (at most ten forms at a time).
 *
 * @param eZHTTPTool $http
 * @param string $key
 * @return string
 */
function expModuleViewOauthAuthorizeConsentNonce( $http, $key )
{
    $nonces = $http->hasSessionVariable( 'ExpOAuthConsentNonces' ) ? (array)$http->sessionVariable( 'ExpOAuthConsentNonces' ) : array();
    $nonce = bin2hex( random_bytes( 16 ) );
    unset( $nonces[$key] );
    $nonces[$key] = $nonce;
    $http->setSessionVariable( 'ExpOAuthConsentNonces', array_slice( $nonces, -10, null, true ) );
    return $nonce;
}

/**
 * Whether the one-time value posted with Authorize is the one of the form shown for $key; it is used up either way.
 *
 * @param eZHTTPTool $http
 * @param string $key
 * @param mixed $posted
 * @return bool
 */
function expModuleViewOauthAuthorizeConsentNonceValid( $http, $key, $posted )
{
    $nonces = $http->hasSessionVariable( 'ExpOAuthConsentNonces' ) ? (array)$http->sessionVariable( 'ExpOAuthConsentNonces' ) : array();
    $expected = isset( $nonces[$key] ) && is_string( $nonces[$key] ) ? $nonces[$key] : '';
    unset( $nonces[$key] );
    $http->setSessionVariable( 'ExpOAuthConsentNonces', $nonces );
    return $expected !== '' && is_string( $posted ) && hash_equals( $expected, $posted );
}

/**
 * Where the user is sent after authorizing, as the consent page names it: the host of an https or http address, or
 * an empty string for an app on this device (a loopback address or a private-use scheme).
 *
 * @param string $redirectUri
 * @return string
 */
function expModuleViewOauthAuthorizeRedirectTarget( $redirectUri )
{
    $parts = expOAuthRedirectUri::parse( (string)$redirectUri );
    if ( $parts === null || !in_array( $parts['scheme'], array( 'http', 'https' ), true ) || $parts['host'] === null
         || expOAuthRedirectUri::isLoopbackHost( $parts['host'] ) )
        return '';
    return $parts['host'];
}
}

if ( !function_exists( 'expModuleViewOauthAuthorizeLocation' ) ) {
/**
 * The address of a redirect to the client's end point: its parameters, and the state of the request when it had one.
 *
 * @param string $redirectUri The client's end point
 * @param array $parameters name => value
 * @param string|false $state The state parameter of the request; false when it had none
 *
 * @return string
 */
function expModuleViewOauthAuthorizeLocation( $redirectUri, array $parameters, $state = false )
{
    if ( is_string( $state ) )
        $parameters['state'] = $state;
    $query = array();
    foreach ( $parameters as $name => $value )
        $query[] = $name . '=' . urlencode( (string)$value );
    // an end point that has a query string of its own keeps it
    return $redirectUri . ( strpos( $redirectUri, '?' ) === false ? '?' : '&' ) . implode( '&', $query );
}
}

if ( !function_exists( 'expModuleViewOauthAuthorizeResponse' ) ) {
/**
 * oAuth2 response handler function. Terminates execution after sending the headers.
 *
 * @param string $httpHeader The HTTP header to be sent as a response
 * @param string $location The location to redirect to. No redirection is done if not provided.
 *
 * @return void
 */
function expModuleViewOauthAuthorizeResponse( $httpHeader, $location = null )
{
    header( "HTTP/1.1 $httpHeader" );
    if ( $location !== null )
        // debug stuff: echo "header( \"Location: $location\" );\n";
        header( "Location: $location" );
    eZExecution::cleanExit();
}
}

if ( !function_exists( 'expModuleViewOauthAuthorizeGetHTTPVariable' ) ) {
/**
 * Helper function that reads an HTTP variable over GET or POST, depending on the stage.
 * The POST variables AuthorizeButton and DenyButton will make the function read from POST
 *
 * @param string $variable
 * @return mixed The parameter, or false if not set
 */
function expModuleViewOauthAuthorizeGetHTTPVariable( $variable )
{
    // Computed on every call, not kept in function statics: this function is
    // declared once per persistent worker, so a static $hasPost would be fixed
    // by the first request and later Authorize/Deny POSTs would be read as GET.
    $http = eZHTTPTool::instance();
    $hasPost = $http->hasPostVariable( 'AuthorizeButton' ) || $http->hasPostVariable( 'DenyButton' );

    if ( $hasPost )
        return $http->hasPostVariable( $variable ) ? $http->postVariable( $variable ) : false;
    else
        return $http->hasGetVariable( $variable ) ? $http->getVariable( $variable ) : false;
}
}

$module = $Params['Module'];

// First check for mandatory parameters
$http = eZHTTPTool::instance();
$restINI = eZINI::instance( 'rest.ini' );

// Redirect URI, client ID and the client's end point are checked first, without redirecting: until the redirect_uri
// is known to be the end point of a registered client it is the requester's address, and an error sent there would
// make this view an open redirector. RFC 6749, section 4.1.2.1: inform the resource owner, do not redirect.
if ( !is_string( $pRedirectUri = expModuleViewOauthAuthorizeGetHTTPVariable( 'redirect_uri' ) ) )
{
    expModuleViewOauthAuthorizeResponse( '400 Bad Request' );
}

// Client ID
if ( !is_string( $pClientId = expModuleViewOauthAuthorizeGetHTTPVariable( 'client_id' ) ) )
{
    expModuleViewOauthAuthorizeResponse( '400 Bad Request' );
}

// Try loading the REST client based on the ID
$application = ezpRestClient::fetchByClientId( $pClientId );
if ( !$application instanceof ezpRestClient )
{
    expModuleViewOauthAuthorizeResponse( '400 Bad Request' );
}

// The client is found, validate the redirect_uri; an empty one is no end point, even for a client stored without one
// (the code or token would go to the relative address "?access_token=...")
if ( $pRedirectUri === '' || !$application->isEndPointValid( $pRedirectUri ) )
{
    expModuleViewOauthAuthorizeResponse( '400 Bad Request' );
}

// From here on errors are sent to the client's end point, with the state of the request (RFC 6749, section 4.1.2.1)
$pState = expModuleViewOauthAuthorizeGetHTTPVariable( 'state' );
if ( !is_string( $pState ) )
    $pState = false;

// Requested response type
if ( ( $pResponseType = expModuleViewOauthAuthorizeGetHTTPVariable( 'response_type' ) ) === false )
{
    expModuleViewOauthAuthorizeError( $pRedirectUri, 'invalid_request', "Missing response_type parameter", $pState );
    // redirect to the redirect_uri with GET parameter error=invalid_request
    // @todo mismatch between chapters 3.2's example (error=access-denied) and error codes list at 3.2.1 (error=access_denied)
}

// PKCE (RFC 7636): checked before the user is asked to sign in, so a request that cannot succeed fails at once
$pCodeChallenge = expModuleViewOauthAuthorizeGetHTTPVariable( 'code_challenge' );
$pCodeChallengeMethod = expModuleViewOauthAuthorizeGetHTTPVariable( 'code_challenge_method' );
// a public client uses S256 only, whatever AllowPlainPkce says (expOAuthClientPolicy)
$pkceError = expOAuthPkce::checkChallenge( $pCodeChallenge, $pCodeChallengeMethod, expOAuthClientPolicy::plainPkceAllowed( $application, $restINI ) );
if ( $pkceError !== null )
{
    expModuleViewOauthAuthorizeError( $pRedirectUri, 'invalid_request', $pkceError, $pState );
}
if ( $pResponseType === 'code' && $pCodeChallenge === false && expOAuthPkce::isRequiredFor( $application, $restINI ) )
{
    expModuleViewOauthAuthorizeError( $pRedirectUri, 'invalid_request', 'code_challenge required', $pState );
}

// The implicit grant (response_type=token) hands the token to the redirect URI without PKCE: refused for a public
// client while PKCE is required for it, and for every client with rest.ini [OAuthSettings] ImplicitGrant=disabled
if ( $pResponseType === 'token' && !expOAuthClientPolicy::responseTypeAllowed( $application, $pResponseType, $restINI ) )
{
    expModuleViewOauthAuthorizeError( $pRedirectUri, 'unsupported_response_type', 'Use response_type=code with PKCE', $pState );
}

// Scope
$pScope = expModuleViewOauthAuthorizeGetHTTPVariable( 'scope' );

// OpenID Connect (expOpenIDConnect): the scope openid asks for an ID token. The granted scope (openid, profile, email;
// unknown scopes are left out) is stored with the code and the tokens. nonce is repeated in the ID token; prompt and
// max_age decide whether the user signs in (again) or sees the consent page. prompt and max_age come from the request
// and are not carried through the consent form: its POST is the answer to a page they already allowed.
$oidcEnabled = expOpenIDConnect::enabled( $restINI );
$pGrantedScope = expOpenIDConnect::grantedScope( $pScope, $oidcEnabled );
$pOpenID = expOpenIDConnect::hasScope( $pGrantedScope, expOpenIDConnect::SCOPE_OPENID );
$pNonce = null;
$pPrompt = array();
$pMaxAge = null;
if ( $pOpenID )
{
    try
    {
        $pNonce = expOpenIDConnect::nonce( expModuleViewOauthAuthorizeGetHTTPVariable( 'nonce' ) );
        $pPrompt = expOpenIDConnect::prompt( expModuleViewOauthAuthorizeGetHTTPVariable( 'prompt' ) );
        $pMaxAge = expOpenIDConnect::maxAge( expModuleViewOauthAuthorizeGetHTTPVariable( 'max_age' ) );
    }
    catch ( InvalidArgumentException $e )
    {
        expModuleViewOauthAuthorizeError( $pRedirectUri, 'invalid_request', $e->getMessage(), $pState );
    }
    // the ID token comes from the token end point: OpenID Connect here is the authorization code flow only
    if ( $pResponseType !== 'code' )
        expModuleViewOauthAuthorizeError( $pRedirectUri, 'unsupported_response_type', 'OpenID Connect uses response_type=code', $pState );
}

// @todo The spec mentions (FIXME:chapter) throwing an error if the request has extra parameters. Check this.

// authentication
$user = eZUser::currentUser();

// prompt=none: no page is shown; a user who is not signed in is sent back with login_required
if ( in_array( 'none', $pPrompt, true ) && !$user->isRegistered() )
{
    expModuleViewOauthAuthorizeError( $pRedirectUri, 'login_required', null, $pState );
}

// prompt=login or select_account, and max_age: the user signs in again when the sign-in is older than the request
// (or than max_age seconds). The time of the request is kept in the session, so the sign-in that follows satisfies it.
if ( $pOpenID && $user->isRegistered() && ( $pMaxAge !== null || in_array( 'login', $pPrompt, true ) || in_array( 'select_account', $pPrompt, true ) ) )
{
    $loginKey = expOAuthConsent::key( $pClientId, $pRedirectUri, $pResponseType, $pScope, $pState,
                                      $pCodeChallenge, $pCodeChallengeMethod, $pNonce === null ? false : $pNonce );
    $now = time();
    $requestedAt = in_array( 'login', $pPrompt, true ) || in_array( 'select_account', $pPrompt, true )
                   ? expOpenIDConnect::loginRequestedAt( $http, $loginKey, $now ) : null;
    if ( expOpenIDConnect::freshLoginNeeded( $pPrompt, $pMaxAge, expOpenIDConnect::sessionAuthTime( $http ), $now, $requestedAt ) )
    {
        if ( in_array( 'none', $pPrompt, true ) )
            expModuleViewOauthAuthorizeError( $pRedirectUri, 'login_required', null, $pState );
        // signed out, so the sign-in form below is shown; it comes back to this request
        eZUser::logoutCurrent();
        $user = eZUser::currentUser();
    }
    else
    {
        expOpenIDConnect::forgetLoginRequest( $http, $loginKey );
    }
}

// login is like REALLY required here. But we can't use the standard policy check, as it won't redirect w/ GET parameters
if ( !$user->isRegistered() )
{
    $redirectUri = str_replace( eZSys::indexDir(), '', $_SERVER['REQUEST_URI'] );

    $tpl = eZTemplate::factory();

    $tpl->setVariable( 'redirect_uri', $redirectUri, 'User' );
    $tpl->setVariable( 'site_access', array( 'allowed' => true ) );

    $result = array();
    $result['content'] = $tpl->fetch( 'design:user/login.tpl' );
    $result['pagelayout'] = false;
    $result['path'] = array( array( 'text' => ezpI18n::tr( 'kernel/user', 'User' ),
                                    'url' => false ),
                             array( 'text' => ezpI18n::tr( 'kernel/user', 'Login' ),
                                    'url' => false ) );
    $result['pagelayout'] = 'oauthloginpagelayout.tpl';

    return $result;
}
// Signed in, but without the policy oauth/authorize (for this siteaccess): the user may not authorize clients. The
// redirect_uri is a validated end point of the client here, so the client is told with access_denied (RFC 6749,
// section 4.1.2.1). Before 6.0.15 a negation bound before the comparison made this check always pass.
if ( !expOAuthAuthorizePolicy::userMayAuthorize( $user, expOAuthAuthorizePolicy::currentSiteAccessName(), $restINI ) )
{
    expModuleViewOauthAuthorizeError( $pRedirectUri, 'access_denied', 'The user may not authorize clients', $pState );
}

// Everything is valid. Process to app authorization.
// A public client is confirmed by the user on every sign-in (rest.ini [OAuthSettings] PublicClientConsent=always, the
// default): its client_id is no secret and another application on the device can claim its redirect URI, so a code
// is never handed out without the user seeing the request (RFC 8252, section 8.6).
$consentEveryTime = expOAuthClientPolicy::consentEveryTime( $application, $restINI ) || in_array( 'consent', $pPrompt, true );
$alreadyAuthorized = $application->isAuthorizedByUser( $pScope, eZUser::currentUser() );
if ( $consentEveryTime || !$alreadyAuthorized )
{
    // prompt=none: the consent page would have to be shown, so the client gets consent_required instead
    if ( in_array( 'none', $pPrompt, true ) )
        expModuleViewOauthAuthorizeError( $pRedirectUri, 'consent_required', null, $pState );

    $http = eZHTTPTool::instance();
    $granted = false;
    // the consent form is bound to this request by a one-time value kept in the session: an Authorize POST that did not
    // come from the form shown to this user for these parameters (a page of another site posting it) grants nothing
    // the same key for the shown form (this GET) and its Authorize POST, whatever the app left out (expOAuthConsent)
    $consentKey = expOAuthConsent::key( $pClientId, $pRedirectUri, $pResponseType, $pScope, $pState,
                                        $pCodeChallenge, $pCodeChallengeMethod, $pNonce === null ? false : $pNonce );

    // authorization denied: redirect
    if ( $http->hasPostVariable( 'DenyButton' ) )
    {
        expModuleViewOauthAuthorizeError( $pRedirectUri, 'access_denied', null, $pState );
    }

    elseif ( $http->hasPostVariable( 'AuthorizeButton' )
             && expModuleViewOauthAuthorizeConsentNonceValid( $http, $consentKey, $http->hasPostVariable( 'ConsentNonce' ) ? $http->postVariable( 'ConsentNonce' ) : null ) )
    {
        if ( !$alreadyAuthorized )
            $application->authorizeFor( $user );
        $granted = true;
    }

    // show authorization form
    if ( !$granted )
    {
        $tpl = eZTemplate::factory();

        $tpl->setVariable( 'application', $application );
        $tpl->setVariable( 'module', $module );
        // where the user is sent after authorizing: the host of a web address, or an app on this device
        $tpl->setVariable( 'redirect_target', expModuleViewOauthAuthorizeRedirectTarget( $pRedirectUri ) );

        $parameters = array( 'client_id' => $pClientId,
                             'response_type' => $pResponseType,
                             'scope' => $pScope,
                             'redirect_uri' => $pRedirectUri );
        // carried through the form, so the POST of Authorize or Deny is the same request
        if ( $pState !== false )
            $parameters['state'] = $pState;
        if ( $pCodeChallenge !== false )
        {
            $parameters['code_challenge'] = $pCodeChallenge;
            $parameters['code_challenge_method'] = expOAuthPkce::normalizeMethod( $pCodeChallengeMethod );
        }
        if ( $pNonce !== null )
            $parameters['nonce'] = $pNonce;
        $parameters['ConsentNonce'] = expModuleViewOauthAuthorizeConsentNonce( $http, $consentKey );
        $tpl->setVariable( 'httpParameters', $parameters );

        $result = array();
        $result['content'] = $tpl->fetch( 'design:oauth/authorize.tpl' );
        $result['pagelayout'] = 'oauthloginpagelayout.tpl';
        $result['path'] = array( array( 'text' => ezpI18n::tr( 'kernel/user', 'oAuth' ),
                                        'url' => false ),
                                 array( 'text' => ezpI18n::tr( 'kernel/user', 'authorization' ),
                                        'url' => false ) );

        return $result;
    }
}


$tokenTTL = (int)$restINI->variable( 'OAuthSettings', 'TokenTTL' );
if ( $pResponseType == 'token')
{
    // At this point, the we know the user HAS granted access, and can hand over a token
    $rAccessToken = ezpRestToken::generateToken( $pScope );
    $rRefreshToken = ezpRestToken::generateToken( $pScope );

    $token = new ezpRestToken();
    $token->id = $rAccessToken;
    $token->refresh_token = $rRefreshToken;
    $token->client_id = $pClientId;
    $token->user_id = $user->attribute( 'contentobject_id' );
    $token->expirytime = time() + $tokenTTL;
    $token->scope = $pGrantedScope !== '' ? $pGrantedScope : null;

    $session = ezcPersistentSessionInstance::get();
    $session->save( $token );

    // The user has agreed to authorize this app. Redirect to the redirect_uri with the access token, the refresh
    // token, the token lifetime in seconds and the state of the request.
    $location = expModuleViewOauthAuthorizeLocation( $pRedirectUri,
                                                     array( 'access_token' => $rAccessToken,
                                                            'refresh_token' => $rRefreshToken,
                                                            'expires_in' => $tokenTTL ),
                                                     $pState );

    expModuleViewOauthAuthorizeResponse( '302 Found', $location );
}
elseif ( $pResponseType ==  'code')
{
    // At this point, the we know the user HAS granted access, and can hand over a code
    $rCode = ezpRestToken::generateToken( $pScope );

    $code = new ezpRestAuthcode();
    $code->id = $rCode;
    $code->client_id = $pClientId;
    $code->user_id = $user->attribute( 'contentobject_id' );
    // a code lives AuthCodeTTL seconds (600 by default, RFC 6749 section 4.1.2 recommends at most ten minutes)
    $codeTTL = $restINI->hasVariable( 'OAuthSettings', 'AuthCodeTTL' ) ? (int)$restINI->variable( 'OAuthSettings', 'AuthCodeTTL' ) : 600;
    $code->expirytime = time() + ( $codeTTL > 0 ? $codeTTL : 600 );
    // PKCE: the token end point redeems the code only with the matching code_verifier
    if ( $pCodeChallenge !== false )
    {
        $code->code_challenge = $pCodeChallenge;
        $code->code_challenge_method = expOAuthPkce::normalizeMethod( $pCodeChallengeMethod );
    }
    // the token end point redeems the code only with this redirect_uri (RFC 6749, section 4.1.3): with several
    // redirect URIs, and loopback addresses on any port, "one of the client's" is not enough
    $code->redirect_uri = $pRedirectUri;
    // the granted scope, and for OpenID Connect the nonce and the time the user signed in, for the ID token
    $code->scope = $pGrantedScope !== '' ? $pGrantedScope : null;
    $code->oidc_nonce = $pNonce;
    $code->oidc_auth_time = (int)expOpenIDConnect::sessionAuthTime( $http );

    $session = ezcPersistentSessionInstance::get();
    $session->save( $code );

    // The user has agreed to authorize this app. Redirect to the redirect_uri with the code, its lifetime in seconds
    // and the state of the request.
    $location = expModuleViewOauthAuthorizeLocation( $pRedirectUri,
                                                     array( 'code' => $rCode, 'expires_in' => $codeTTL > 0 ? $codeTTL : 600 ),
                                                     $pState );

    expModuleViewOauthAuthorizeResponse( '302 Found', $location );
}
else
{
    expModuleViewOauthAuthorizeError( $pRedirectUri, 'unsupported_response_type', null, $pState );
}

?>
