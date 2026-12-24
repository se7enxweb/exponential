<?php
/**
 * The code of extension/ezjscore/modules/ezjscore/call.php, moved into a class (#207 stage 1). The file extension/ezjscore/modules/ezjscore/call.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * Further original header of extension/ezjscore/modules/ezjscore/call.php:
 *
 * Created on: <16-Jun-2008 00:00:00 ar>
 * ## BEGIN COPYRIGHT, LICENSE AND WARRANTY NOTICE ##
 * SOFTWARE NAME: eZ JSCore extension for eZ Publish
 * SOFTWARE RELEASE: 1.x
 * COPYRIGHT NOTICE: Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * COPYRIGHT NOTICE: Copyright (C) 1999-2014 eZ Systems AS
 * SOFTWARE LICENSE: GNU General Public License v2.0
 * NOTICE: >
 *   This program is free software; you can redistribute it and/or
 *   modify it under the terms of version 2.0  of the GNU General
 *   Public License as published by the Free Software Foundation.
 *
 *   This program is distributed in the hope that it will be useful,
 *   but WITHOUT ANY WARRANTY; without even the implied warranty of
 *   MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *   GNU General Public License for more details.
 *
 *   You should have received a copy of version 2.0 of the GNU General
 *   Public License along with this program; if not, write to the Free
 *   Software Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
 *   MA 02110-1301, USA.
 *
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit aa307a7ff3), Copyright (C) Mugo Web, GPL v2
 *
 *
 * ## END COPYRIGHT, LICENSE AND WARRANTY NOTICE ##
 *
 * /*
 *  * Brief: ezjsc rpc server call
 *  * Lets you call custom php code(s) from javascript to return json / xhtml / xml / text
 *  * /
 */

namespace
{
if ( !function_exists( 'expModuleViewEzjscoreCallMultipleServerCalls' ) ) {
function expModuleViewEzjscoreCallMultipleServerCalls( $calls, $contentType = 'json' )
{
    $r = array();
    foreach( $calls as $call )
    {
        $response = array( 'error_text' => '', 'content' => '' );
        if( $call instanceOf ezjscServerRouter )
        {
            try
            {
                $response['content'] =  $call->call();
            }
            // Catch Throwable, not Exception: a PHP Error escaping here turns
            // the JSON body into an HTML fatal page, which the client only sees
            // as an "Unexpected token" SyntaxError.
            catch ( Throwable $e )
            {
                if ( $e instanceof Exception )
                {
                    $response['error_text'] = $e->getMessage();
                }
                else
                {
                    // A PHP Error is a bug, not a message for the client: its
                    // text can carry server file paths. Log it, send a generic text.
                    eZDebug::writeError( get_class( $e ) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), 'ezjscore/call' );
                    $response['error_text'] = 'Internal error in the server function';
                }
            }
        }
        else
        {
            $response['error_text'] = 'Not a valid ezjscServerRouter argument: "' . htmlentities( $call, ENT_QUOTES ) . '"';
        }
        $r[] = ezjscAjaxContent::autoEncode( $response, $contentType );
    }
    return $r;
}
}
}

namespace Exponential\View\Extension\Ezjscore\Ezjscore
{

class Call extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $http           = \eZHTTPTool::instance();
        $callType       = isset($Params['type']) ? $Params['type'] : 'call';
        $callFnList     = array();
        $debugOutput    = isset($Params['debug']) ? (bool)$Params['debug'] : false;
        // one separator for the request and the response, shared with the jQuery plugin
        // (defined() / method_exists(): a Velocity worker started before they were added keeps the old spelling)
        $callSeparator = defined( '\ezjscServerRouter::CALL_SEPARATOR' ) ? \ezjscServerRouter::CALL_SEPARATOR : '@SEPARATOR$';
        $streamSeparator = '@END$';

        // prefer post parameters, as they are more encoding safe
        if ( $http->hasPostVariable( 'ezjscServer_function_arguments' ) )
            $callArguments = strip_tags( $http->postVariable( 'ezjscServer_function_arguments' ) );
        else if ( isset( $Params['function_arguments'] ) )
            $callArguments = strip_tags( $Params['function_arguments'] );
        else
            $callArguments = '';

        if ( method_exists( '\ezjscServerRouter', 'splitCallList' ) )
            $callList = \ezjscServerRouter::splitCallList( $callArguments );
        else
            $callList = $callArguments === '' ? array() : explode( $callSeparator, $callArguments );

        // Allow get parameter to be set to test in browser
        if ( isset( $_GET['ContentType'] ) )
        {
            $contentType = $_GET['ContentType'];
        }
        else
        {
            $contentType = \ezjscAjaxContent::getHttpAccept();
            header('Vary: Accept');
        }

        // set http headers
        if ( $contentType === 'xml' )
        {
            header('Content-Type: text/xml; charset=utf-8');
        }
        else if ( $contentType === 'javascript' )
        {
            $contentType = 'json';
            header('Content-Type: text/javascript; charset=utf-8');
        }
        else if ( $contentType === 'json' )
        {
            header('Content-Type: application/json; charset=utf-8');
        }
        else if ( $contentType === 'html' )
        {
            header('Content-Type: text/html; charset=utf-8');
        }
        else if ( $contentType === 'xhtml' )
        {
            header('Content-Type: application/xhtml+xml; charset=utf-8');
        }
        else
        {
            $contentType = 'text';
            header('Content-Type: text/plain; charset=utf-8');
        }

        // abort if no calls where found
        if ( !$callList )
        {
            header( $_SERVER['SERVER_PROTOCOL'] . ' 500 Internal Server Error' );
            $response = array( 'error_text' => 'No server call defined', 'content' => '' );
            echo \ezjscAjaxContent::autoEncode( $response, $contentType );
            \eZExecution::cleanExit();
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }


        // prepare calls
        $refusals = array();
        foreach( $callList as $call )
        {
            $refusal = null;
            $temp = \ezjscServerRouter::getInstance( explode( '::', $call ), true, true, $refusal );
            $callFnList[] = $temp === null ? $call : $temp;
            $refusals[] = $refusal;
        }

        // every call refused by a server function with RequirePolicy=enabled: 403, as the policy
        // system answers elsewhere (other refusals keep the error text in a 200 answer)
        // (method_exists: a Velocity worker started before refusedStatus() was added keeps 200)
        if ( method_exists( '\ezjscServerRouter', 'refusedStatus' ) && \ezjscServerRouter::refusedStatus( $refusals ) === 403 )
        {
            header( $_SERVER['SERVER_PROTOCOL'] . ' 403 Forbidden' );
            $response = array( 'error_text' => 'Access denied', 'content' => '' );
            echo \ezjscAjaxContent::autoEncode( $response, $contentType );
            \eZExecution::cleanExit();
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        $callFnListCount = count( $callFnList ) -1;

        // A stream repeats every call of the request on one connection: only for a signed-in user, at most once a
        // second and for at most 29 seconds (ezjscServerRouter::STREAM_*)
        $streamGuard = method_exists( '\ezjscServerRouter', 'canStream' );
        if ( $callType === 'stream' && $streamGuard && !\ezjscServerRouter::canStream() )
        {
            header( $_SERVER['SERVER_PROTOCOL'] . ' 403 Forbidden' );
            $response = array( 'error_text' => 'Access denied', 'content' => '' );
            echo \ezjscAjaxContent::autoEncode( $response, $contentType );
            \eZExecution::cleanExit();
            return $this->viewResult( isset( $Result ) ? $Result : null, null );
        }

        // do calls
        if ( $callType === 'stream' )
        {
            $intervalMs = $streamGuard ? \ezjscServerRouter::streamInterval( isset( $Params['interval'] ) ? $Params['interval'] : null ) : 1000;
            $callInterval = $intervalMs * 1000;
            $rounds = $streamGuard ? \ezjscServerRouter::streamRounds( $intervalMs ) : 29;

            $endTime = time() + ( $streamGuard ? \ezjscServerRouter::STREAM_MAX_DURATION : 29 );
            while ( @ob_end_clean() );
            // flush 256 bytes first to force IE to not buffer the stream
            if ( strpos( \eZSys::serverVariable( 'HTTP_USER_AGENT' ), 'MSIE' ) !== false )
            {
                echo '                                                  ';
                echo '                                                  ';
                echo '                                                  ';
                echo '                                                  ';
                echo "                                                  \n";
            }
            // set_time_limit(65);
            while( $rounds-- > 0 && time() < $endTime )
            {
                echo $streamSeparator . implode( $callSeparator, expModuleViewEzjscoreCallMultipleServerCalls( $callFnList, $contentType ) );
                flush();
                if ( $rounds > 0 )
                    usleep( $callInterval );
            }
        }
        else
        {
            echo implode( $callSeparator, expModuleViewEzjscoreCallMultipleServerCalls( $callFnList, $contentType ) );
        }





        if ( $debugOutput && ( $contentType === 'xml' || $contentType === 'xhtml' || $contentType === 'html' ) )
        {
            echo "<!--\r\n";
            \eZDebug::printReport( false, false );
            echo "\r\n-->";
        }
        else if ( $debugOutput && $contentType === 'json' )
        {
            echo "/*\r\n";
            \eZDebug::printReport( false, false );
            echo "\r\n*/";
        }

        \eZDB::checkTransactionCounter();
        \eZExecution::cleanExit();

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
