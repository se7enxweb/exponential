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
        if ( DIRECTORY_SEPARATOR === '\\' || !function_exists( 'pcntl_signal' ) || !function_exists( 'pcntl_async_signals' ) || !is_executable( '/bin/sh' ) )
            $this->markTestSkipped( 'needs pcntl and /bin/sh' );
        $async = pcntl_async_signals( true );
        $fired = 0;
        pcntl_signal( SIGUSR1, function () use ( &$fired ) {
            $fired++;
        } );
        try
        {
            // The program itself signals this process (its parent: proc_open() with an array starts no shell in
            // between) a second after it started, while run() waits, then writes a second later.
            $result = expEncryptionProcess::run( array( '/bin/sh', '-c', 'sleep 1; kill -USR1 ' . getmypid() . '; sleep 1; echo done' ) );
        }
        finally
        {
            pcntl_signal( SIGUSR1, SIG_DFL );
            pcntl_async_signals( $async );
        }
        if ( $fired === 0 )
            $this->markTestSkipped( 'SIGUSR1 does not reach this process here (blocked by the environment)' );
        $this->assertSame( 0, $result['code'] );
        $this->assertSame( "done\n", $result['stdout'] );
    }
}
