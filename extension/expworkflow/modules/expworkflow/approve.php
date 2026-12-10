<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * expworkflow/approve/<token>: the page of a mail approval link (expWorkflowMailLinkPage). No policy; the signed token
 * is the permission. The page releases the session before anything else and answers with its own page layout, without
 * the kernel's, so no cookie and no debug report leave with it. D:add-workflow-mail-approval-links/6, /7
 */

eZDebug::updateSettings( array( 'debug-enabled' => false ) );
$answer = ( new expWorkflowMailLinkPage() )->respond( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ), (string) $Params['Token'],
                                                    expWorkflowMailLinkPage::requestAddress(), $_POST );

eZExecution::discardOutputBuffers();
if ( !headers_sent() )
{
    header_remove( 'Set-Cookie' );
    http_response_code( $answer['status'] );
    foreach ( $answer['headers'] as $name => $value )
        header( $name . ': ' . $value );
}
echo $answer['body'];
expWorkflowMailLinkPage::maskRequestUri();
eZExecution::cleanExit();
