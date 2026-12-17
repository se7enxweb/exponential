<?php
/**
 * expEncryptionProcess::run(), the runner of gpg, openssl and ssh-keygen for the encryption drivers. No database.
 *
 *  EP-01 - A signal that reaches the PHP process while the program runs (a handler installed, async signals) does not
 *          end the wait: the program's whole output and its exit code come back
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionProcessTest extends PHPUnit\Framework\TestCase
{
    /** EP-01 */
    public function testASignalDoesNotCutTheOutputOff()
    {
        if ( DIRECTORY_SEPARATOR === '\\' || !function_exists( 'pcntl_alarm' ) || !function_exists( 'pcntl_async_signals' ) || !is_executable( '/bin/sh' ) )
            $this->markTestSkipped( 'needs pcntl and /bin/sh' );
        $async = pcntl_async_signals( true );
        $fired = 0;
        pcntl_signal( SIGALRM, function () use ( &$fired ) {
            $fired++;
        } );
        pcntl_alarm( 1 );
        try
        {
            $result = expEncryptionProcess::run( array( '/bin/sh', '-c', 'sleep 2; echo done' ) );
        }
        finally
        {
            pcntl_alarm( 0 );
            pcntl_signal( SIGALRM, SIG_DFL );
            pcntl_async_signals( $async );
        }
        $this->assertSame( 1, $fired, 'the signal came while the program ran' );
        $this->assertSame( 0, $result['code'] );
        $this->assertSame( "done\n", $result['stdout'] );
    }
}
