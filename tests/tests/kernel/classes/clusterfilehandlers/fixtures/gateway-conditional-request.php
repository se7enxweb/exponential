<?php
/**
 * Child process for ezpClusterGatewayConditionalRequestTest: one gateway request.
 * Arguments: gateway file, JSON of $_SERVER values.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

define( 'CLUSTER_ENABLE_HTTP_CACHE', true );
define( 'CLUSTER_ENABLE_HTTP_RANGE', false );
define( 'CLUSTER_EXPIRY_TIMEOUT', false );
define( 'CLUSTER_HEADER_X_POWERED_BY', false );
define( 'CLUSTER_ENABLE_DEBUG', true );
define( 'CLUSTER_PERSISTENT_CONNECTION', true );

require $argv[1];

class ezpClusterGatewayConditionalRequestDouble extends ezpClusterGateway
{
    public function connect()
    {
    }

    public function fetchFileMetadata( $filepath )
    {
        return array( 'mtime' => 1700000000, 'size' => 5, 'datatype' => 'text/plain' );
    }

    public function passthrough( $filepath, $filesize, $offset = false, $length = false )
    {
        echo 'BODY';
    }

    public function close()
    {
    }
}

$_SERVER = array_merge( array( 'SERVER_NAME' => 'localhost', 'SERVER_PROTOCOL' => 'HTTP/1.1' ), json_decode( $argv[2], true ) );

$gateway = new ezpClusterGatewayConditionalRequestDouble();
$gateway->retrieve( 'var/storage/original/text/file.txt' );
echo '|END';
