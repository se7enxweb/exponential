<?php
/**
 * expEncryptionProcess::run(), the runner of gpg, openssl and ssh-keygen for the encryption drivers. No database.
 *
 *  EP-01 - A signal that reaches the PHP process while the program runs (a handler installed, async signals) does not
 *          end the wait: the program's whole output and its exit code come back
 *  EP-02 - A program that reads all of a large input before it answers, and one that answers while it reads, both give
 *          the whole output, stderr and the exit code
 *  EP-03 - The time limit ends a program that says nothing
 *  EP-05 - A small input with a large output: nothing is lost, nothing hangs
 *  EP-11 - A program that reads only the beginning of a long input: exit status 0 is an exception, another one is kept
 *  EP-12 - Windows: the same for a program that gets its input through a second process
 *  EP-13 - A program that takes a long input slowly gets all of it
 *  EP-14 - A KMS unwrap command that ignores its input works each time, a wrap command that leaves some of it is refused
 *  EP-15 - Without an input there is nothing a program can leave
 *  EP-04 - Windows: a process the program leaves in the background does not hold run() up
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionProcessTest extends PHPUnit\Framework\TestCase
{
    /** EP-02 */
    public function testALargeInputAndOutput()
    {
        $data = str_repeat( "0123456789abcde\n", 40000 );
        $programs = array(
            'at the end' => 'echo strrev( stream_get_contents( STDIN ) ); fwrite( STDERR, "said" ); exit( 3 );',
            'meanwhile' => 'while ( !feof( STDIN ) ) echo strrev( (string)fread( STDIN, 16 ) ); fwrite( STDERR, "said" ); exit( 3 );',
        );
        foreach ( $programs as $name => $code )
        {
            $result = expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', $code ), $data, array(), null, 50 );
            $this->assertSame( 3, $result['code'], $name );
            $this->assertSame( 'said', $result['stderr'], $name );
            $this->assertSame( strlen( $data ), strlen( $result['stdout'] ), $name );
        }
        $this->assertSame( strrev( $data ), expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', $programs['at the end'] ), $data )['stdout'] );
    }

    /** EP-05 */
    public function testASmallInputAndALargeOutput()
    {
        $code = 'echo str_repeat( stream_get_contents( STDIN ), 50000 ); fwrite( STDERR, str_repeat( "e", 100000 ) ); exit( 4 );';
        foreach ( array( '', 'short text', str_repeat( 'x', 4096 ), str_repeat( 'x', 4097 ) ) as $data )
        {
            $repeat = strlen( $data ) > 100 ? 100 : 50000;
            $result = expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', str_replace( '50000', $repeat, $code ) ), $data, array(), null, 50 );
            $this->assertSame( 4, $result['code'], (string)strlen( $data ) );
            $this->assertSame( strlen( $data ) * $repeat, strlen( $result['stdout'] ), (string)strlen( $data ) );
            $this->assertSame( 100000, strlen( $result['stderr'] ), (string)strlen( $data ) );
        }
    }

    /** EP-06: a program that ends right after its last write, while its output is still being read */
    public function testAProgramThatEndsAtOnce()
    {
        $code = 'stream_get_contents( STDIN ); fwrite( STDOUT, str_repeat( "x", 84003 ) );';
        foreach ( array( 10, 5000 ) as $length )
            for ( $i = 0; $i < 10; $i++ )
            {
                $result = expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', $code ), str_repeat( 'i', $length ), array(), null, 50 );
                $this->assertSame( array( 0, 84003 ), array( $result['code'], strlen( $result['stdout'] ) ), "input of $length bytes, run $i" );
            }
    }

    /** EP-07: many small writes while the output is read */
    public function testManySmallWrites()
    {
        $code = 'for ( $i = 0; $i < 20000; $i++ ) fwrite( STDOUT, sprintf( "%07d", $i ) );';
        $expected = '';
        for ( $i = 0; $i < 20000; $i++ )
            $expected .= sprintf( '%07d', $i );
        for ( $i = 0; $i < 3; $i++ )
            $this->assertTrue( $expected === expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', $code ), '', array(), null, 50 )['stdout'], "run $i" );
    }

    /** EP-08: a program that ends without reading a long input */
    public function testAnInputThatIsNotRead()
    {
        $result = expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', 'echo "no"; exit( 5 );' ), str_repeat( 'i', 1000000 ), array(), null, 50 );
        $this->assertSame( array( 5, 'no' ), array( $result['code'], $result['stdout'] ) );
    }

    /** EP-11: a program that reads the beginning of a long input and reports success has not done its work */
    public function testAnInputThatIsReadInPart()
    {
        $data = str_repeat( 'i', 8000000 );
        $code = 'echo strlen( (string)fread( STDIN, 1000 ) ); fwrite( STDERR, "said" ); exit( %d );';
        $result = expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', sprintf( $code, 6 ) ), $data, array(), null, 50 );
        $this->assertSame( array( 6, '1000', 'said' ), array( $result['code'], $result['stdout'], $result['stderr'] ), 'the message of a program that failed is kept' );
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'did not take its whole input' );
        expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', sprintf( $code, 0 ) ), $data, array(), null, 50 );
    }

    /** EP-12: the same through the second process */
    public function testAnInputThatIsReadInPartWithoutASocket()
    {
        $head = (string)getenv( 'ProgramFiles' ) . '\\Git\\usr\\bin\\head.exe';
        if ( DIRECTORY_SEPARATOR !== '\\' || !is_file( $head ) )
            $this->markTestSkipped( 'needs Git for Windows' );
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'did not take its whole input' );
        expEncryptionProcess::run( array( $head, '-c', '1000' ), str_repeat( 'i', 8000000 ), array(), null, 50 );
    }

    /** EP-13: a program that takes a long input slowly gets all of it */
    public function testAProgramThatReadsSlowly()
    {
        $code = 'usleep( 1500000 ); $n = 0; while ( !feof( STDIN ) ) $n += strlen( (string)fread( STDIN, 65536 ) ); echo $n;';
        $this->assertSame( '8000000', expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', $code ), str_repeat( 'i', 8000000 ), array(), null, 50 )['stdout'] );
    }

    /** EP-14 */
    public function testKmsCommandsThatDoNotReadTheirInput()
    {
        $secret = base64_encode( 'the secret part' );
        $program = array( PHP_BINARY, '-n', '-r', "echo '$secret';" );
        if ( DIRECTORY_SEPARATOR !== '\\' && is_executable( '/bin/echo' ) )
            $program = array( '/bin/echo', $secret ); // ends before or after the input is written
        expEncryptionKmsCommandProvider::$commandsForTest = array( 'wrap' => $program, 'unwrap' => $program );
        try
        {
            $kms = new expEncryptionKmsCommandProvider();
            $good = 0;
            for ( $i = 0; $i < 200; $i++ )
                $good += $kms->unwrap( 'wrapped', 'key' ) === 'the secret part' ? 1 : 0;
            $this->assertSame( 200, $good );
            // more than a pipe or a socket takes: some of it is left each time
            $this->assertSame( 'the secret part', $kms->unwrap( str_repeat( 'w', 8000000 ), 'key' ) );
            $this->expectException( RuntimeException::class );
            $this->expectExceptionMessage( 'did not take its whole input' );
            $kms->wrap( str_repeat( 's', 8000000 ), 'key' );
        }
        finally
        {
            expEncryptionKmsCommandProvider::$commandsForTest = null;
        }
    }

    /** EP-15 */
    public function testNoInput()
    {
        $program = array( PHP_BINARY, '-n', '-r', 'echo "done";' );
        if ( DIRECTORY_SEPARATOR !== '\\' && is_executable( '/bin/echo' ) )
            $program = array( '/bin/echo', '-n', 'done' );
        for ( $i = 0; $i < 50; $i++ )
            $this->assertSame( array( 0, 'done' ), array_values( array_slice( expEncryptionProcess::run( $program ), 0, 2 ) ), "run $i" );
    }

    /** EP-09: a program of the POSIX layer of Git for Windows gets a long input through a second process */
    public function testALongInputWithoutASocket()
    {
        $cat = (string)getenv( 'ProgramFiles' ) . '\\Git\\usr\\bin\\cat.exe';
        if ( DIRECTORY_SEPARATOR !== '\\' || !is_file( $cat ) )
            $this->markTestSkipped( 'needs Git for Windows' );
        $this->assertTrue( expEncryptionProcess::isEmulated( $cat ) );
        $data = str_repeat( "0123456789abcd\r\n", 40000 );
        $result = expEncryptionProcess::run( array( $cat ), $data, array(), null, 50 );
        $this->assertSame( 0, $result['code'], $result['stderr'] );
        $this->assertTrue( $data === $result['stdout'], strlen( $result['stdout'] ) . ' bytes' );
    }

    /** EP-10: an output that cannot be read to its end is an exception, not a short result */
    public function testAnOutputThatEndsEarly()
    {
        if ( DIRECTORY_SEPARATOR === '\\' )
            $this->markTestSkipped( 'stream_select() is not used on Windows' );
        // stream_select() takes no descriptor above 1023
        $open = array();
        while ( count( $open ) < 1100 && ( $file = @fopen( __FILE__, 'r' ) ) )
            $open[] = $file;
        if ( count( $open ) < 1100 )
        {
            $open = array();
            $this->markTestSkipped( 'needs more than 1100 open files' );
        }
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'ended early' );
        expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', 'echo "text";' ), '', array(), null, 50 );
    }

    /** EP-03 */
    public function testTheTimeLimit()
    {
        $start = microtime( true );
        try
        {
            expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', 'sleep( 30 );' ), 'text', array(), null, 2 );
            $this->fail( 'a program that ran too long was waited for' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'took longer than 2 s', $e->getMessage() );
        }
        $this->assertLessThan( 15, microtime( true ) - $start );
    }

    /** EP-04 */
    public function testAProcessLeftInTheBackground()
    {
        if ( DIRECTORY_SEPARATOR !== '\\' )
            $this->markTestSkipped( 'Elsewhere background processes close the output they were started with' );
        $start = microtime( true );
        // the second process inherits the output of the first and outlives it; the first is ended from outside, because
        // PHP waits for the programs it started when it ends by itself
        $code = 'proc_open( array( PHP_BINARY, "-n", "-r", "sleep( 25 );" ), array(), $p ); echo "done";'
              . ' proc_open( "taskkill /F /PID " . getmypid(), array( 1 => array( "file", "NUL", "w" ), 2 => array( "file", "NUL", "w" ) ), $q ); sleep( 20 );';
        $result = expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', $code ), '', array(), null, 60 );
        $this->assertSame( 'done', $result['stdout'] );
        $this->assertLessThan( 18, microtime( true ) - $start );
    }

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
