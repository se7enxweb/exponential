<?php
/**
 * The code of kernel/error/view.php, moved into a class (#207 stage 1). The file kernel/error/view.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/error/view.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Error
{

class View extends \Exponential\Runnable\ModuleView
{
    /**
     * The text of the function a denied request required and the policies that did not match, for the debug output.
     * A policy that lacks its limitation list, a limitation or a required value, or whose required value is a
     * single value, is printed as far as it goes instead of failing.
     *
     * @param mixed $accessList The access list of the denied check
     * @return string|null null when $accessList is not a list
     */
    public static function accessDeniedDebugText( $accessList )
    {
        if ( !is_array( $accessList ) )
        {
            return null;
        }

        $text = "Function required:\n";
        if ( is_array( $accessList['FunctionRequired'] ?? null ) )
        {
            foreach ( $accessList['FunctionRequired'] as $key => $value )
            {
                $text .= " $key : " . ( is_scalar( $value ) ? $value : '' ) . "\n";
            }
        }
        $text .= "Policies that didn't match:\n";
        if ( is_array( $accessList['PolicyList'] ?? null ) )
        {
            foreach ( $accessList['PolicyList'] as $policy )
            {
                $policy = (array) $policy;
                $limitations = (array) ( $policy['LimitationList'] ?? array() );
                $required = array_map( 'strval', array_filter( (array) ( $limitations['Required'] ?? array() ), 'is_scalar' ) );
                $text .= " PolicyID : " . ( is_scalar( $policy['PolicyID'] ?? null ) ? $policy['PolicyID'] : '' ) . "\n";
                $text .= "  Limitation : " . ( is_scalar( $limitations['Limitation'] ?? null ) ? $limitations['Limitation'] : '' ) . "\n";
                $text .= "  Required : " . implode( ', ', $required ) . "\n";
            }
        }

        return $text;
    }

    /**
     * The template variables that name the missing module and function.
     *
     * @param mixed $accessList The access list of the denied check
     * @param bool $showReason Whether the installation shows the reason
     * @return array Empty unless the reason is shown and the list names the required function
     */
    public static function accessDeniedReason( $accessList, $showReason )
    {
        if ( !$showReason || !is_array( $accessList['FunctionRequired'] ?? null ) )
        {
            return array();
        }

        return array(
            'module_required' => $accessList['FunctionRequired']['Module'] ?? '',
            'function_required' => $accessList['FunctionRequired']['Function'] ?? '',
        );
    }

    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $tpl = \eZTemplate::factory();

        $module = $Params['Module'];
        $errorType = $Params['Type'];
        $errorNumber = $Params['Number'];
        $extraErrorParameters = $Params['ExtraParameters'];
        $httpErrorCode = null;
        $httpErrorName = null;

        $tpl->setVariable( 'parameters', $extraErrorParameters );


        $siteBasics = $GLOBALS['eZSiteBasics'];
        $userObjectRequired = $siteBasics['user-object-required'];

        $ini = \eZINI::instance();

        if ( $userObjectRequired )
        {
            // include user class
            $currentUser = \eZUser::currentUser();
            $tpl->setVariable( "current_user", $currentUser );
            $tpl->setVariable( "anonymous_user_id", $ini->variable( 'UserSettings', 'AnonymousUserID' ) );
        }
        else
        {
            $tpl->setVariable( "current_user", false );
            $tpl->setVariable( "anonymous_user_id", false );
        }

        $embedContent = false;

        $GLOBALS["eZRequestError"] = true;

        // if ( $errorType == 'kernel' )
        {
            $errorINI = \eZINI::instance( 'error.ini' );

            // Redirect if error.ini tells us to
            $errorHandlerList = $errorINI->variable( 'ErrorSettings-' . $errorType, 'ErrorHandler' );
            $redirectURLList = $errorINI->variable( 'ErrorSettings-' . $errorType, 'RedirectURL' );
            $rerunURLList = $errorINI->variable( 'ErrorSettings-' . $errorType, 'RerunURL' );
            $embedURLList = $errorINI->variable( 'ErrorSettings-' . $errorType, 'EmbedURL' );

            $errorHandlerType = $errorINI->variable( 'ErrorSettings', 'DefaultErrorHandler' );
            if ( isset( $errorHandlerList[$errorNumber] ) )
                $errorHandlerType = $errorHandlerList[$errorNumber];

            // A refused form token is always answered on the spot: a redirect or a
            // rerun would drop the refusal and could repeat the POST
            $isFormTokenRefusal = ( $errorType == 'kernel' && $errorNumber == \eZError::KERNEL_FORM_TOKEN_REFUSED );
            if ( $isFormTokenRefusal )
                $errorHandlerType = 'displayerror';

            if ( $errorHandlerType != 'redirect' )
            {
                // Set apache error headers if error.ini tells us to
                if ( $errorINI->hasVariable( 'ErrorSettings-' . $errorType, 'HTTPError' ) )
                {
                    $errorMap = $errorINI->variable( 'ErrorSettings-' . $errorType, 'HTTPError' );
                    if ( isset( $errorMap[$errorNumber] ) )
                    {
                        $httpErrorCode = $errorMap[$errorNumber];
                        // A moved page answers with the status its redirect asks for (302, 303, 307, 308 of a
                        // temporary wildcard or a redirect of exp_url_redirect) when error.ini defines that status
                        if ( $errorNumber == \eZError::KERNEL_MOVED && isset( $extraErrorParameters['redirect_status'] )
                             && in_array( (int)$extraErrorParameters['redirect_status'], array( 302, 303, 307, 308 ), true )
                             && $errorINI->hasVariable( 'HTTPError-' . (int)$extraErrorParameters['redirect_status'], 'HTTPName' ) )
                            $httpErrorCode = (int)$extraErrorParameters['redirect_status'];
                        // The status lines (HTTPName) and the headers of [HTTPError-<code>] HeaderList[]
                        // Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 97690e9c93), Copyright (C) Mugo Web, GPL v2
                        $errorHeaders = \expErrorHeaderList::build( $errorINI, $httpErrorCode, \eZSys::serverVariable( 'SERVER_PROTOCOL', true ) );
                        if ( $errorHeaders['name'] !== null && $errorNumber == \eZError::KERNEL_MOVED )
                        {
                            $httpErrorName = $errorHeaders['name'];
                            foreach ( $errorHeaders['headers'] as $header )
                                header( $header );
                            // inside a layout (/layout/set/print/<old address>) the redirect stays in it (expLayoutSet)
                            $module->redirectTo( \expLayoutSet::keepInRedirect( $extraErrorParameters['new_location'] ) );
                            $module->setRedirectStatus( "$httpErrorCode $httpErrorName" );
                            return $this->viewResult( isset( $Result ) ? $Result : null,  array() ); // $Result of this view
                        }
                        if ( $errorHeaders['name'] !== null )
                            $httpErrorName = $errorHeaders['name'];
                        // we need to store the headers so that they are listed in view cache data
                        $responseHeaders = array_merge( $errorHeaders['status'], $errorHeaders['headers'] );
                        foreach ( $responseHeaders as $header )
                            header( $header );
                        if ( !$responseHeaders )
                            unset( $responseHeaders );
                    }
                }
            }

            // A refusal is not a fault; ezpFormTokenRefusal::log() has written its one line
            // The line names the error and its HTTP status, so a request for a page that does not exist (404) can be
            // told from a fault. An anonymous visitor asked to log in (401), a request the policies refuse (403) and a
            // moved page (301) are the designed answers to a request, not faults: they are notices. Refused access
            // that matters for security is in auth.log and the audit trail, not here.
            // A request the request classifier names a probe is written to security.log only, and a page that does
            // not exist (404, 410) to 404.log (site.ini [RequestLogSettings]): expRequestLog::handleError() writes
            // that one line and says so; everything else is written here as before.
            $requestLogged = !$isFormTokenRefusal && class_exists( 'expRequestLog' )
                             && \expRequestLog::handleError( $httpErrorCode, $errorType, $errorNumber );
            if ( !$isFormTokenRefusal && !$requestLogged )
            {
                $errorLine = "Error ocurred using URI: " . $_SERVER['REQUEST_URI'] . " ($errorType error $errorNumber"
                           . ( $httpErrorCode !== null ? ", HTTP $httpErrorCode" : '' ) . ')';
                if ( $httpErrorCode == 401 || $httpErrorCode == 403 || $httpErrorCode == 301 )
                    \eZDebug::writeNotice( $errorLine, "error/view.php" );
                else
                    \eZDebug::writeError( $errorLine, "error/view.php" );
            }

            if ( $errorHandlerType == 'redirect' )
            {
                $errorRedirectURL = $errorINI->variable( 'ErrorSettings', 'DefaultRedirectURL' );
                if ( isset( $redirectURLList[$errorNumber] ) )
                    $errorRedirectURL = $redirectURLList[$errorNumber];
                return $this->viewResult( isset( $Result ) ? $Result : null,  $module->redirectTo( $errorRedirectURL ) );
            }
            else if ( $errorHandlerType == 'rerun' )
            {
                $errorRerunURL = $errorINI->variable( 'ErrorSettings', 'DefaultRerunURL' );
                if ( isset( $rerunURLList[$errorNumber] ) )
                    $errorRerunURL = $rerunURLList[$errorNumber];
                $Result = array();
                $Result['content'] = false;
                $Result['rerun_uri'] = $errorRerunURL;
                $module->setExitStatus( \eZModule::STATUS_RERUN );
                return $this->viewResult( isset( $Result ) ? $Result : null,  $Result );
            }
            else if ( $errorHandlerType == 'embed' )
            {
                $errorEmbedURL = $errorINI->variable( 'ErrorSettings', 'DefaultEmbedURL' );
                if ( isset( $embedURLList[$errorNumber] ) )
                    $errorEmbedURL = $embedURLList[$errorNumber];
                $uri = new \eZURI( $errorEmbedURL );
                $moduleName = $uri->element();
                $embedModule = \eZModule::exists( $moduleName );
                if ( $module instanceof \eZModule )
                {
                    $uri->increase();
                    $viewName = false;
                    if ( !$embedModule->singleFunction() )
                    {
                        $viewName = $uri->element();
                        $uri->increase();
                    }
                    $embedParameters = $uri->elements( false );
                    $embedResult = $embedModule->run( $viewName, $embedParameters );
                    $embedContent = $embedResult['content'];
                }

                // write reason to debug
        //        $accessMessage = print_r($Params['ExtraParameters']['AccessList']['FunctionRequired'], true);
                // Function required
                $accessMessage = self::accessDeniedDebugText( $scope['Params']['ExtraParameters']['AccessList'] ?? null );
                if ( $accessMessage !== null )
                {
                    // Which policy was missing, for whoever debugs the role: the refusal itself is the designed answer
                    // (a 403/401 notice above), so the detail is debug output, not a warning
                    \eZDebug::writeDebug( $accessMessage, "Insufficient permissions" );
                }

            }
        }


        $userRedirectURI = '';
        $requestedURI = $GLOBALS['eZRequestedURI'];
        if ( $requestedURI instanceof \eZURI )
        {
            $userRedirectURI = $requestedURI->uriString( true );
        }
        $tpl->setVariable( 'redirect_uri', $userRedirectURI );
        $tpl->setVariable( 'embed_content', $embedContent );

        $reason = self::accessDeniedReason(
            $scope['Params']['ExtraParameters']['AccessList'] ?? null,
            $ini->variable( 'RoleSettings', 'ShowAccessDeniedReason' ) === "enabled"
        );
        foreach ( $reason as $name => $value )
        {
            $tpl->setVariable( $name, $value );
        }

        $res = \eZTemplateDesignResource::instance();
        $res->setKeys( array( array( 'error_type', $errorType ), array( 'error_number', $errorNumber ) ) );

        $Result = array();
        $triedFiles = array();
        if ( !empty( $isFormTokenRefusal )
            && !\eZTemplateDesignResource::fileMatch( \eZTemplateDesignResource::allDesignBases(), 'templates', "error/$errorType/$errorNumber.tpl", $triedFiles ) )
        {
            // No design has the refusal page (yet): the built-in explanation
            $Result['content'] = \ezpFormTokenRefusal::fallbackContent( $extraErrorParameters );
        }
        else
        {
            $Result['content'] = $tpl->fetch( "design:error/$errorType/$errorNumber.tpl" );
            // A template added since the template caches were built renders nothing until they are cleared
            if ( !empty( $isFormTokenRefusal ) && trim( (string)$Result['content'] ) === '' )
                $Result['content'] = \ezpFormTokenRefusal::fallbackContent( $extraErrorParameters );
        }
        $Result['path'] = array( array( 'text' => \ezpI18n::tr( 'kernel/error', 'Error' ),
                                        'url' => false ),
                                 array( 'text' => !empty( $isFormTokenRefusal ) ? \ezpFormTokenRefusal::pathName() : "$errorType ($errorNumber)",
                                        'url' => false ) );
        if ( !empty( $isFormTokenRefusal ) )
            $Result['title'] = \ezpFormTokenRefusal::pathName();
        $Result['errorCode'] = $httpErrorCode;
        $Result['errorMessage'] = $httpErrorName;
        $Result['errorType'] = $errorType;
        $Result['errorNumber'] = $errorNumber;

        if ( isset( $responseHeaders ) )
            $Result['responseHeaders'] = $responseHeaders;

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
