<?php
/**
 * File containing the oauth/logout view: the end-session end point of OpenID Connect (RP-Initiated Logout 1.0).
 *
 * @param string $_GET[id_token_hint] an ID token this server issued to the client (expired is fine): names the client and
 *                                    the user; when it is the signed in user's, the user is signed out at once
 * @param string $_GET[client_id] the client, when there is no id_token_hint
 * @param string $_GET[post_logout_redirect_uri] where to send the browser afterwards: one of the client's registered
 *                                               redirect URIs, matched as oauth/authorize matches them; never another
 * @param string $_GET[state] sent back unchanged with post_logout_redirect_uri
 *
 * Without an id_token_hint of the signed in user the user is asked to confirm (a form bound to the session by a one-time
 * value), so another site cannot sign users out with a link. A request whose hint, client or address does not check
 * out gets an error page and is never redirected.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 * @since 6.0.15
 */

if ( !function_exists( 'expModuleViewOauthLogoutVariable' ) ) {
/**
 * A parameter of the request: from the POST of the confirmation form, else from GET.
 *
 * @param string $name
 * @return string|false false when it is not set or not text
 */
function expModuleViewOauthLogoutVariable( $name )
{
    $http = eZHTTPTool::instance();
    $posted = $http->hasPostVariable( 'LogoutButton' ) || $http->hasPostVariable( 'CancelButton' );
    if ( $posted )
        $value = $http->hasPostVariable( $name ) ? $http->postVariable( $name ) : false;
    else
        $value = $http->hasGetVariable( $name ) ? $http->getVariable( $name ) : false;
    return is_string( $value ) && $value !== '' ? $value : false;
}

/**
 * The page of the view: the confirmation form, the signed out notice, or an error (400).
 *
 * @param string $mode confirm, done or error
 * @param array $variables
 * @return array the module result
 */
function expModuleViewOauthLogoutPage( $mode, array $variables = array() )
{
    if ( $mode === 'error' )
        header( 'HTTP/1.1 400 Bad Request' );
    $tpl = eZTemplate::factory();
    $tpl->setVariable( 'mode', $mode );
    foreach ( $variables as $name => $value )
        $tpl->setVariable( $name, $value );
    return array( 'content' => $tpl->fetch( 'design:oauth/logout.tpl' ),
                  'pagelayout' => 'oauthloginpagelayout.tpl',
                  'path' => array( array( 'text' => ezpI18n::tr( 'kernel/user', 'oAuth' ), 'url' => false ),
                                   array( 'text' => ezpI18n::tr( 'extension/oauth/logout', 'Sign out' ), 'url' => false ) ) );
}
}

/** @var array $Params */

$module = $Params['Module'];
$http = eZHTTPTool::instance();
$restINI = eZINI::instance( 'rest.ini' );

if ( !expOpenIDConnect::enabled( $restINI ) )
    return $module->handleError( eZError::KERNEL_MODULE_VIEW_NOT_FOUND, 'kernel' );

$pHint = expModuleViewOauthLogoutVariable( 'id_token_hint' );
$pClientId = expModuleViewOauthLogoutVariable( 'client_id' );
$pRedirectUri = expModuleViewOauthLogoutVariable( 'post_logout_redirect_uri' );
$pState = expModuleViewOauthLogoutVariable( 'state' );

// The hint is checked against the published keys (an expired token is fine) and the issuer
$hintClaims = null;
if ( $pHint !== false )
{
    $issuer = expOAuthServerMetadata::issuer( $restINI, eZINI::instance( 'site.ini' ) );
    $hintClaims = $issuer === null ? null
                  : expOpenIDConnect::idTokenHintClaims( $pHint, expOAuthSigningKeys::instance( $restINI )->jwks(), $issuer );
    if ( $hintClaims === null )
        return expModuleViewOauthLogoutPage( 'error', array( 'error' => ezpI18n::tr( 'extension/oauth/logout', 'The sign-out request names an ID token that this site did not issue.' ) ) );
}

// The client: client_id, or the audience of the hint; both must agree
$clientId = $pClientId;
if ( $hintClaims !== null )
{
    $audience = expOpenIDConnect::audience( $hintClaims );
    if ( $clientId !== false && $audience !== $clientId )
        return expModuleViewOauthLogoutPage( 'error', array( 'error' => ezpI18n::tr( 'extension/oauth/logout', 'The sign-out request names two different applications.' ) ) );
    $clientId = $audience === null ? false : $audience;
}
$client = $clientId !== false ? ezpRestClient::fetchByClientId( $clientId ) : null;
if ( $clientId !== false && !$client instanceof ezpRestClient )
    return expModuleViewOauthLogoutPage( 'error', array( 'error' => ezpI18n::tr( 'extension/oauth/logout', 'The application of the sign-out request is not known.' ) ) );

// The address to return to is one of the client's redirect URIs, never another: no open redirector
if ( $pRedirectUri !== false && ( !$client instanceof ezpRestClient || !$client->isEndPointValid( $pRedirectUri ) ) )
    return expModuleViewOauthLogoutPage( 'error', array( 'error' => ezpI18n::tr( 'extension/oauth/logout', 'The address to return to is not one of the application\'s registered addresses.' ) ) );

$user = eZUser::currentUser();
if ( $user->isRegistered() )
{
    $sameUser = $hintClaims !== null && hash_equals( expOpenIDConnect::userSubject( $user ), (string)$hintClaims['sub'] );
    $confirmed = $http->hasPostVariable( 'LogoutButton' )
                 && expOpenIDConnect::logoutNonceValid( $http, $http->hasPostVariable( 'LogoutNonce' ) ? $http->postVariable( 'LogoutNonce' ) : null );
    if ( $sameUser || $confirmed )
    {
        eZUser::logoutCurrent();
    }
    elseif ( !$http->hasPostVariable( 'CancelButton' ) )
    {
        $parameters = array();
        foreach ( array( 'id_token_hint' => $pHint, 'client_id' => $pClientId, 'post_logout_redirect_uri' => $pRedirectUri, 'state' => $pState ) as $name => $value )
        {
            if ( $value !== false )
                $parameters[$name] = $value;
        }
        $parameters['LogoutNonce'] = expOpenIDConnect::logoutNonce( $http );
        return expModuleViewOauthLogoutPage( 'confirm', array( 'module' => $module, 'httpParameters' => $parameters,
                                                               'application' => $client instanceof ezpRestClient ? $client : false ) );
    }
}

if ( $pRedirectUri !== false )
{
    $location = $pRedirectUri;
    if ( $pState !== false )
        $location .= ( strpos( $location, '?' ) === false ? '?' : '&' ) . 'state=' . urlencode( $pState );
    header( 'HTTP/1.1 302 Found' );
    header( 'Location: ' . $location );
    eZExecution::cleanExit();
}

return expModuleViewOauthLogoutPage( 'done', array( 'signed_in' => eZUser::currentUser()->isRegistered() ) );
