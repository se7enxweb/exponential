<?php
/**
 * File containing the ezpClusterGatewayConditionalRequestTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

/**
 * Conditional requests (If-None-Match, If-Modified-Since) of the cluster gateway.
 * Each request runs in a child process: a 304 ends the script with exit().
 * The file in the fixture has mtime 1700000000 (Tue, 14 Nov 2023 22:13:20 GMT) and size 5.
 */
class ezpClusterGatewayConditionalRequestTest extends \PHPUnit\Framework\TestCase
{
    const CURRENT = 'Tue, 14 Nov 2023 22:13:20 GMT';

    public static function requests()
    {
        return array(
            'no conditional header' => array( array(), 'BODY|END' ),
            'matching quoted tag' => array( array( 'HTTP_IF_NONE_MATCH' => '"1700000000-5"' ), '' ),
            'matching unquoted tag' => array( array( 'HTTP_IF_NONE_MATCH' => '1700000000-5' ), '' ),
            'outdated tag' => array( array( 'HTTP_IF_NONE_MATCH' => '"1600000000-4"' ), 'BODY|END' ),
            'weak tag' => array( array( 'HTTP_IF_NONE_MATCH' => 'W/"1700000000-5"' ), '' ),
            'listed tags, one matches' => array( array( 'HTTP_IF_NONE_MATCH' => '"a", "1700000000-5" ,"b"' ), '' ),
            'listed tags, none matches' => array( array( 'HTTP_IF_NONE_MATCH' => '"a", W/"b"' ), 'BODY|END' ),
            'star' => array( array( 'HTTP_IF_NONE_MATCH' => '*' ), '' ),
            'date equal to the file' => array( array( 'HTTP_IF_MODIFIED_SINCE' => self::CURRENT ), '' ),
            'date after the file' => array( array( 'HTTP_IF_MODIFIED_SINCE' => 'Wed, 15 Nov 2023 22:13:20 GMT' ), '' ),
            'date with trailing parameter' => array( array( 'HTTP_IF_MODIFIED_SINCE' => self::CURRENT . '; length=5' ), '' ),
            'file changed after the client date' => array( array( 'HTTP_IF_MODIFIED_SINCE' => 'Mon, 13 Nov 2023 22:13:20 GMT' ), 'BODY|END' ),
            'invalid date' => array( array( 'HTTP_IF_MODIFIED_SINCE' => 'not a date' ), 'BODY|END' ),
            'tag decides over a current date' => array( array( 'HTTP_IF_NONE_MATCH' => '"1600000000-4"', 'HTTP_IF_MODIFIED_SINCE' => self::CURRENT ), 'BODY|END' ),
            'tag decides over an old date' => array( array( 'HTTP_IF_NONE_MATCH' => '"1700000000-5"', 'HTTP_IF_MODIFIED_SINCE' => 'Mon, 13 Nov 2023 22:13:20 GMT' ), '' ),
        );
    }

    /**
     * @dataProvider requests
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('requests')]
    public function testConditionalRequest( array $server, $expected )
    {
        $root = dirname( __DIR__, 5 );
        $command = array(
            PHP_BINARY, '-n', '-d', 'error_reporting=-1', '-d', 'display_errors=1',
            __DIR__ . '/fixtures/gateway-conditional-request.php',
            $root . '/kernel/clustering/gateway.php',
            json_encode( $server ),
        );
        $process = proc_open( $command, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
        $this->assertIsResource( $process );
        $output = stream_get_contents( $pipes[1] ) . stream_get_contents( $pipes[2] );
        fclose( $pipes[1] );
        fclose( $pipes[2] );
        proc_close( $process );

        $this->assertSame( $expected, $output );
    }
}
