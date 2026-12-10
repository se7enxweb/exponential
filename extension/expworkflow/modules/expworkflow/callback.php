<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * expworkflow/callback/<uuid>: the endpoint of an external system's signed callback (expWorkflowCallbackPage). No
 * policy; the hook secret signs the request and a site-keyed token is checked in the service. The view releases the
 * session first and answers with plain JSON: no cookie, no debug report, no layout. D:add-workflow-inbound-callbacks/6
 */

eZDebug::updateSettings( array( 'debug-enabled' => false ) );
expWorkflowMailLinkPage::releaseSession();

$answer = ( new expWorkflowCallbackPage( new expWorkflowKernelCallbackPorts() ) )->serve( $_SERVER, (string) $Params['InstanceUuid'], time() );

eZExecution::discardOutputBuffers();
if ( !headers_sent() )
{
    header_remove( 'Set-Cookie' );
    http_response_code( $answer['status'] );
    foreach ( $answer['headers'] as $name => $value )
        header( $name . ': ' . $value );
}
echo $answer['body'];
eZExecution::cleanExit();
