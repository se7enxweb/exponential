<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** Real curl transport against a loopback `php -S` stub. D:add-workflow-webhooks-and-importers/2 */
class expWorkflowHttpSenderSocketTest extends TestCase
{
    private $proc;
    private $dir;

    protected function tearDown(): void
    {
        if ( is_resource( $this->proc ) )
        {
            proc_terminate( $this->proc );
            proc_close( $this->proc );
        }
        $this->proc = null;
        if ( $this->dir )
        {
            foreach ( (array) glob( $this->dir . '/*' ) as $f )
                @unlink( $f );
            @rmdir( $this->dir );
        }
    }

    public function testStubReceivesBodyAndSignatureOverRealSocket(): void
    {
        $this->dir = sys_get_temp_dir() . '/expwf-sock-' . bin2hex( random_bytes( 4 ) );
        mkdir( $this->dir );
        $record = $this->dir . '/record.json';
        file_put_contents( $this->dir . '/router.php', '<?php file_put_contents( ' . var_export( $record, true ) . ', json_encode( array('
            . '"method" => $_SERVER["REQUEST_METHOD"], "headers" => getallheaders(), "body" => file_get_contents( "php://input" ) ) ) );'
            . ' http_response_code( 200 ); echo "stub-ok";' );

        $port = 0;
        for ( $i = 0; $i < 5 && !$port; $i++ )
        {
            $probe = @stream_socket_server( 'tcp://127.0.0.1:0', $en, $es );
            if ( !$probe )
                break;
            $port = (int) substr( strrchr( stream_socket_get_name( $probe, false ), ':' ), 1 );
            fclose( $probe );
            $this->proc = proc_open( array( PHP_BINARY, '-S', '127.0.0.1:' . $port, $this->dir . '/router.php' ),
                array( 0 => array( 'file', '/dev/null', 'r' ), 1 => array( 'file', $this->dir . '/out.log', 'w' ), 2 => array( 'file', $this->dir . '/err.log', 'w' ) ), $pipes );
            $up = false;
            for ( $w = 0; $w < 50 && is_resource( $this->proc ); $w++ )
            {
                $c = @fsockopen( '127.0.0.1', $port, $e1, $e2, 0.2 );
                if ( $c ) { fclose( $c ); $up = true; break; }
                usleep( 100000 );
            }
            if ( $up )
                break;
            if ( is_resource( $this->proc ) ) { proc_terminate( $this->proc ); proc_close( $this->proc ); }
            $this->proc = null;
            $port = 0;
        }
        if ( !$port || !is_resource( $this->proc ) )
            self::markTestSkipped( 'php -S cannot bind a loopback port here' );

        $body = '{"event":"x","n":1}';
        $sig = 'sha256=' . hash_hmac( 'sha256', $body, 'secret' );
        $sender = new expWorkflowHttpSender( true, array(), 5 );
        $r = $sender->send( 'http://127.0.0.1:' . $port . '/hook', $body,
            array( 'Content-Type: application/json', 'X-Expworkflow-Signature: ' . $sig ) );

        self::assertSame( '', $r['error'] );
        self::assertSame( 200, $r['status_code'] );
        self::assertSame( 'stub-ok', $r['excerpt'] );
        $rec = json_decode( (string) file_get_contents( $record ), true );
        self::assertSame( 'POST', $rec['method'] );
        self::assertSame( $body, $rec['body'] );
        $h = array_change_key_case( $rec['headers'], CASE_LOWER );
        self::assertSame( $sig, $h['x-expworkflow-signature'] );
    }
}
