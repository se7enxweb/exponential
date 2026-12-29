<?php
/**
 * directupload/presign (POST name, size, type; the form token): a presigned PUT address and a ticket for one file, as
 * JSON. 400 with a reason when the file is refused, 404 when direct uploads are off, 405 for anything but POST.
 * Redmine #16915.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$http = eZHTTPTool::instance();
$status = 200;
if ( strtoupper( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) !== 'POST' )
{
    $status = 405;
    $result = array( 'error' => 'POST only' );
}
elseif ( !expDirectUpload::enabled() )
{
    $status = 404;
    $result = array( 'error' => 'Direct uploads are not enabled.' );
}
else
{
    $result = expDirectUpload::presign(
        (string)$http->postVariable( 'name', '' ),
        (int)$http->postVariable( 'size', 0 ),
        (string)$http->postVariable( 'type', '' ),
        expDirectUpload::sessionId()
    );
    if ( isset( $result['error'] ) )
    {
        $status = 400;
        // Tells the kernel's refusal of this file from the answer of a guard in front of the site: exp_direct_upload.js
        // shows the first and sends the form the usual way after the second
        $result['refused'] = true;
    }
}

$codes = array( 200 => 'OK', 400 => 'Bad Request', 404 => 'Not Found', 405 => 'Method Not Allowed' );
header( "HTTP/1.1 $status " . $codes[$status] );
header( 'Content-Type: application/json; charset=utf-8' );
header( 'Cache-Control: no-store' );
echo json_encode( $result, JSON_UNESCAPED_SLASHES );
eZExecution::cleanExit();
