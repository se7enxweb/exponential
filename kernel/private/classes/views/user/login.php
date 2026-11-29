<?php
/**
 * The code of kernel/user/login.php, moved into a class (#207 stage 1). The file kernel/user/login.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/user/login.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\User
{

class Login extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module = $Params['Module'];

        $ini = \eZINI::instance();
        $http = \eZHTTPTool::instance();

        $userLogin = '';
        $userPassword = '';
        $userRedirectURI = '';

        $loginWarning = false;

        $siteAccessAllowed = true;
        $siteAccessName = false;

        if ( isset( $Params['SiteAccessAllowed'] ) )
            $siteAccessAllowed = $Params['SiteAccessAllowed'];
        if ( isset( $Params['SiteAccessName'] ) )
            $siteAccessName = $Params['SiteAccessName'];

        $postData = ''; // Will contain post data from previous page.
        if ( $http->hasSessionVariable( '$_POST_BeforeLogin', false ) )
        {
            $postData = $http->sessionVariable( '$_POST_BeforeLogin' );
            $http->removeSessionVariable( '$_POST_BeforeLogin' );
        }

        // Sign-in with a passkey (doc/eng-us/guides/passkeys.md): the answer of the browser's passkey dialog, posted by
        // exp_passkey.js. No login handler is asked: the passkey with its user verification is the whole sign-in.
        $passkeyWarning = false;
        $passkeyService = class_exists( 'expPasskeyService' ) ? new \expPasskeyService() : null;
        $passkeyOffered = $passkeyService && $passkeyService->settings()->signInForm() && $passkeyService->available();
        if ( $passkeyOffered && $http->hasPostVariable( 'PasskeyLoginButton' ) )
        {
            $passkeyResult = $passkeyService->verifyLogin( $_POST );
            if ( $passkeyResult['ok'] && !$passkeyResult['user']->canLoginToSiteAccess( $GLOBALS['eZCurrentAccess'] ) )
            {
                $siteAccessName = $GLOBALS['eZCurrentAccess']['name'];
                $siteAccessAllowed = false;
                $passkeyResult = array( 'ok' => false, 'error' => 'siteaccess' );
            }
            if ( $passkeyResult['ok'] )
            {
                $rememberMeTimeout = $ini->hasVariable( 'Session', 'RememberMeTimeout' ) ? (int)$ini->variable( 'Session', 'RememberMeTimeout' ) : 0;
                \eZSession::rememberCookieLifetime( $http->hasPostVariable( 'Cookie' ) ? $rememberMeTimeout : 0 );
                $passkeyUser = $passkeyResult['user'];
                \expPasskeyLogin::signIn( $passkeyUser );
                if ( class_exists( 'expReauth' ) )
                    \expReauth::markFreshAfterSignIn( $passkeyUser, array( \expReauth::METHOD_PASSKEY ) );
                $passkeyUserID = (int)$passkeyUser->attribute( 'contentobject_id' );
                $http->setSessionVariable( 'eZUserLoggedInID', $passkeyUserID );
                \eZContentObject::cleanupAllInternalDrafts( $passkeyUserID );

                $redirectionURI = $http->postVariable( 'RedirectURI', '' );
                $redirectionURI = is_string( $redirectionURI ) ? trim( $redirectionURI ) : '';
                if ( $http->hasSessionVariable( 'RedirectAfterLogin', false ) )
                {
                    $redirectionURI = (string)$http->sessionVariable( 'RedirectAfterLogin' );
                    $http->removeSessionVariable( 'RedirectAfterLogin' );
                }
                if ( $redirectionURI === '' || $redirectionURI === '/' )
                    $redirectionURI = $ini->variable( 'SiteSettings', 'DefaultPage' );
                return $this->viewResult( null, $Module->redirectTo( $redirectionURI ) );
            }
            if ( $passkeyResult['error'] !== 'siteaccess' )
                $passkeyWarning = \expPasskeyService::errorText( $passkeyResult['error'] );
        }

        if ( $Module->isCurrentAction( 'Login' ) and
             $Module->hasActionParameter( 'UserLogin' ) and
             $Module->hasActionParameter( 'UserPassword' ) and
             !$http->hasPostVariable( "RegisterButton" )
             )
        {
            $userLogin = $Module->actionParameter( 'UserLogin' );
            $userPassword = $Module->actionParameter( 'UserPassword' );
            // RedirectURI is optional: asked for only when posted, so a login without it is not logged as an error
            $userRedirectURI = $Module->hasActionParameter( 'UserRedirectURI' ) ? $Module->actionParameter( 'UserRedirectURI' ) : '';
            // A form can post any of these as an array; treat that as not given
            if ( !is_string( $userLogin ) ) $userLogin = '';
            if ( !is_string( $userPassword ) ) $userPassword = '';
            if ( !is_string( $userRedirectURI ) ) $userRedirectURI = '';

            if ( trim( $userRedirectURI ) == "" )
            {
                // Only use redirection if RequireUserLogin is disabled
                $requireUserLogin = ( $ini->variable( "SiteAccessSettings", "RequireUserLogin" ) == "true" );
                if ( !$requireUserLogin )
                {
                    $userRedirectURI = $http->postVariable( 'RedirectURI', '' );
                    $userRedirectURI = is_string( $userRedirectURI ) ? trim( $userRedirectURI ) : '';
                    if ( empty( $userRedirectURI ) )
                    {
                        $userRedirectURI = $http->sessionVariable( 'LastAccessesURI', '/' );
                    }
                }

                if ( $http->hasSessionVariable( "RedirectAfterLogin", false ) )
                {
                    $userRedirectURI = $http->sessionVariable( "RedirectAfterLogin" );
                }
            }
            // Save array of previous post variables in session variable
            $post = $http->attribute( 'post' );
            $lastPostVars = array();
            foreach ( array_keys( $post ) as $postKey )
            {
                if ( substr( $postKey, 0, 5 ) == 'Last_' )
                    $lastPostVars[ substr( $postKey, 5, strlen( $postKey ) )] = $post[ $postKey ];
            }
            if ( count( $lastPostVars ) > 0 )
            {
                $postData = $lastPostVars;
                $http->setSessionVariable( 'LastPostVars', $lastPostVars );
            }

            $user = false;
            if ( $userLogin != '' )
            {
                if ( $http->hasSessionVariable( "RedirectAfterLogin", false ) )
                {
                    $http->removeSessionVariable( 'RedirectAfterLogin' );
                }

                if ( $ini->hasVariable( 'UserSettings', 'LoginHandler' ) )
                {
                    $loginHandlers = $ini->variable( 'UserSettings', 'LoginHandler' );
                }
                else
                {
                    $loginHandlers = array( 'standard' );
                }
                $hasAccessToSite = true;

                // Remember me: the session cookie lasts RememberMeTimeout seconds instead of ending with the browser
                // session. Kept in the session, so a later new session id of this sign-in (the second step of 2FA)
                // keeps it too; without the box a lifetime remembered before is forgotten.
                $rememberMeTimeout = $ini->hasVariable( 'Session', 'RememberMeTimeout' ) ? (int)$ini->variable( 'Session', 'RememberMeTimeout' ) : 0;
                \eZSession::rememberCookieLifetime( $http->hasPostVariable( 'Cookie' ) ? $rememberMeTimeout : 0 );

                // The passkey policy: an account that signs in with passkeys only ([PasskeySettings] PasswordSignIn)
                // is refused here, before any login handler, exactly like a wrong password
                if ( class_exists( 'expPasskeyPolicy' ) && \expPasskeyPolicy::refusesPasswordFor( $userLogin ) )
                    $loginHandlers = array();

                foreach ( array_keys ( $loginHandlers ) as $key )
                {
                    $loginHandler = $loginHandlers[$key];
                    $userClass = \eZUserLoginHandler::instance( $loginHandler );
                    if ( !is_object( $userClass ) )
                    {
                        continue;
                    }
                    $user = $userClass->loginUser( $userLogin, $userPassword );
                    if ( $user instanceof \eZUser )
                    {
                        $hasAccessToSite = $user->canLoginToSiteAccess( $GLOBALS['eZCurrentAccess'] );
                        if ( !$hasAccessToSite )
                        {
                            $user->logoutCurrent();
                            $user = null;
                            $siteAccessName = $GLOBALS['eZCurrentAccess']['name'];
                            $siteAccessAllowed = false;
                        }
                        break;
                    }
                }
                if ( !( $user instanceof \eZUser ) and $hasAccessToSite )
                    $loginWarning = true;
                // a password sign-in that went through here asked for the password only (a two-step sign-in ends
                // in its own view); it counts as "Verify it's you" only for an account that has nothing more
                if ( $user instanceof \eZUser && class_exists( 'expReauth' ) )
                    \expReauth::markFreshAfterSignIn( $user, array( \expReauth::METHOD_PASSWORD ) );
            }
            else
            {
                $loginWarning = true;
            }

            $redirectionURI = $userRedirectURI;

            // Determine if we already know redirection URI.
            $haveRedirectionURI = ( $redirectionURI != '' && $redirectionURI != '/' );

            if ( !$haveRedirectionURI )
                $redirectionURI = $ini->variable( 'SiteSettings', 'DefaultPage' );

            /* If the user has successfully passed authorization
             * and we don't know redirection URI yet.
             */
            if ( is_object( $user ) && !$haveRedirectionURI )
            {
                /*
                 * Choose where to redirect the user to after successful login.
                 * The checks are done in the following order:
                 * 1. Per-user.
                 * 2. Per-group.
                 *    If the user object is published under several groups, main node is chosen
                 *    (it its URI non-empty; otherwise first non-empty URI is chosen from the group list -- if any).
                 *
                 * See doc/eng-us/features/3.8/advanced_redirection_after_user_login.txt for more information.
                 */

                // First, let's determine which attributes we should search redirection URI in.
                $userUriAttrName  = '';
                $groupUriAttrName = '';
                if ( $ini->hasVariable( 'UserSettings', 'LoginRedirectionUriAttribute' ) )
                {
                    $uriAttrNames = $ini->variable( 'UserSettings', 'LoginRedirectionUriAttribute' );
                    if ( is_array( $uriAttrNames ) )
                    {
                        if ( isset( $uriAttrNames['user'] ) )
                            $userUriAttrName = $uriAttrNames['user'];

                        if ( isset( $uriAttrNames['group'] ) )
                            $groupUriAttrName = $uriAttrNames['group'];
                    }
                }

                $userObject = $user->attribute( 'contentobject' );

                // 1. Check if redirection URI is specified for the user
                $userUriSpecified = false;
                if ( $userUriAttrName )
                {
                    $userDataMap = $userObject->attribute( 'data_map' );
                    if ( !isset( $userDataMap[$userUriAttrName] ) )
                    {
                        \eZDebug::writeWarning( "Cannot find redirection URI: there is no attribute '$userUriAttrName' in object '" .
                                               $userObject->attribute( 'name' ) .
                                               "' of class '" .
                                               $userObject->attribute( 'class_name' ) . "'." );
                    }
                    elseif ( ( $uriAttribute = $userDataMap[$userUriAttrName] ) &&
                             ( $uri = $uriAttribute->attribute( 'content' ) ) )
                    {
                        $redirectionURI = $uri;
                        $userUriSpecified = true;
                    }
                }

                // 2.Check if redirection URI is specified for at least one of the user's groups (preferring main parent group).
                if ( !$userUriSpecified && $groupUriAttrName && $user->hasAttribute( 'groups' ) )
                {
                    $groups = $user->attribute( 'groups' );

                    if ( isset( $groups ) && is_array( $groups ) )
                    {
                        $chosenGroupURI = '';
                        foreach ( $groups as $groupID )
                        {
                            $group = \eZContentObject::fetch( $groupID );
                            $groupDataMap = $group->attribute( 'data_map' );
                            $isMainParent = ( $group->attribute( 'main_node_id' ) == $userObject->attribute( 'main_parent_node_id' ) );

                            if ( !isset( $groupDataMap[$groupUriAttrName] ) )
                            {
                                \eZDebug::writeWarning( "Cannot find redirection URI: there is no attribute '$groupUriAttrName' in object '" .
                                                       $group->attribute( 'name' ) .
                                                       "' of class '" .
                                                       $group->attribute( 'class_name' ) . "'." );
                                continue;
                            }
                            $uri = $groupDataMap[$groupUriAttrName]->attribute( 'content' );
                            if ( $uri )
                            {
                                if ( $isMainParent )
                                {
                                    $chosenGroupURI = $uri;
                                    break;
                                }
                                elseif ( !$chosenGroupURI )
                                    $chosenGroupURI = $uri;
                            }
                        }

                        if ( $chosenGroupURI ) // if we've chose an URI from one of the user's groups.
                            $redirectionURI = $chosenGroupURI;
                    }
                }
            }

            $userID = 0;
            if ( $user instanceof \eZUser )
                $userID = $user->id();
            if ( $userID > 0 )
            {
                $http->removeSessionVariable( 'eZUserLoggedInID' );
                $http->setSessionVariable( 'eZUserLoggedInID', $userID );

                // Remove all temporary drafts
                \eZContentObject::cleanupAllInternalDrafts( $userID );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Module->redirectTo( $redirectionURI ) );
            }
        }
        else
        {
            // called from outside of a template (?)
            $requestedURI = $GLOBALS['eZRequestedURI'];
            if ( $requestedURI instanceof \eZURI )
            {
                $requestedModule = $requestedURI->element( 0, false );
                $requestedView = $requestedURI->element( 1, false );
                if ( $requestedModule != 'user' or
                     $requestedView != 'login' )
                    $userRedirectURI = $requestedURI->originalURIString( false );
            }
        }

        if ( $http->hasPostVariable( "RegisterButton" ) )
        {
            $Module->redirectToView( 'register' );
        }

        $userIsNotAllowedToLogin = false;
        $failedLoginAttempts = false;
        $maxNumOfFailedLogin = !\eZUser::isTrusted() ? \eZUser::maxNumberOfFailedLogin() : false;

        // Should we show message about failed login attempt and max number of failed login
        if ( $loginWarning and isset( $GLOBALS['eZFailedLoginAttemptUserID'] ) )
        {
            $showMessageIfExceeded = $ini->hasVariable( 'UserSettings', 'ShowMessageIfExceeded' ) ? $ini->variable( 'UserSettings', 'ShowMessageIfExceeded' ) == 'true' : false;

            $failedUserID = $GLOBALS['eZFailedLoginAttemptUserID'];
            $failedLoginAttempts = \eZUser::failedLoginAttemptsByUserID( $failedUserID );

            $canLogin = \eZUser::isEnabledAfterFailedLogin( $failedUserID );
            if ( $showMessageIfExceeded and !$canLogin )
                $userIsNotAllowedToLogin = true;
        }

        $tpl = \eZTemplate::factory();

        $tpl->setVariable( 'login', $userLogin, 'User' );
        $tpl->setVariable( 'post_data', $postData, 'User' );
        $tpl->setVariable( 'password', $userPassword, 'User' );
        $tpl->setVariable( 'redirect_uri', $userRedirectURI . \eZSys::queryString(), 'User' );
        $tpl->setVariable( 'warning', array( 'bad_login' => $loginWarning ), 'User' );

        $tpl->setVariable( 'site_access', array( 'allowed' => $siteAccessAllowed,
                                                 'name' => $siteAccessName ) );
        $tpl->setVariable( 'user_is_not_allowed_to_login', $userIsNotAllowedToLogin, 'User' );
        $tpl->setVariable( 'failed_login_attempts', $failedLoginAttempts, 'User' );
        $tpl->setVariable( 'max_num_of_failed_login', $maxNumOfFailedLogin, 'User' );
        // the passkey sign-in: the options of the browser's dialog (a new challenge each time the form is shown)
        // on a browser a listed account of [PasskeySettings] PromptExclude* signed in with, the browser's passkey
        // autofill is not started (expAutofill, read by exp_passkey.js); the button stays
        $passkeyLoginOptions = $passkeyOffered ? $passkeyService->loginOptions() : null;
        if ( $passkeyLoginOptions && class_exists( 'expPasskeyPrompts' ) && \expPasskeyPrompts::browserQuiet() )
            $passkeyLoginOptions['expAutofill'] = false;
        $tpl->setVariable( 'passkey_options', $passkeyLoginOptions ? json_encode( $passkeyLoginOptions, JSON_UNESCAPED_SLASHES ) : '' );
        $tpl->setVariable( 'passkey_warning', $passkeyWarning );
        // after any refused password sign-in alike, where some accounts sign in with passkeys only: the hint to use them
        $tpl->setVariable( 'passkey_only_hint', $passkeyOffered && !empty( $loginWarning ) && class_exists( 'expPasskeyPolicy' )
                                                && \expPasskeyPolicy::passwordOffAnywhere( \expPasskeyPolicy::settings() ) );


        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:user/login.tpl' );
        $Result['path'] = array( array( 'text' => \ezpI18n::tr( 'kernel/user', 'User' ),
                                        'url' => false ),
                                 array( 'text' => \ezpI18n::tr( 'kernel/user', 'Login' ),
                                        'url' => false ) );
        if ( $ini->variable( 'SiteSettings', 'LoginPage' ) == 'custom' )
            $Result['pagelayout'] = 'loginpagelayout.tpl';

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
