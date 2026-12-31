<?php
/**
 * File containing the expEncryptionProcess class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Runs an encryption tool (gpg, ssh-keygen, openssl) for a driver of expEncryption without a shell and without
 * temporary files: the command is an argument list (proc_open() with an array), plain text and passphrases go in
 * through pipes (stdin, and on systems other than Windows further descriptors such as 3), the result comes back on
 * stdout. Reading and writing are interleaved (stream_select()), so a large text never blocks the tool.
 *
 * On Windows PHP can neither wait for an anonymous pipe nor read one without blocking, so there only what has arrived is
 * read, until the program has ended (collect()). Windows reports the exit status before a program has ended completely: gpg
 * writes the last of its output after that, up to 16 ms later. The program therefore gets the reading end of a further pipe
 * (END_MARK) that it never uses. Windows closes it when nothing of the program is left: from then on nothing can be written
 * to the pipe, and only then is the output complete.
 * An input that fits into the pipe (PIPE_SIZE) is written and closed first. For a longer one a second PHP process takes
 * the whole input into its memory and hands it on (feeder()).
 *
 * proc_open() is not given array( 'socket' ) on Windows: it closes the program's end with CloseHandle() and not with
 * closesocket(). Windows keeps such a socket in its list and closes its number once more when PHP ends. By then the
 * number may belong to something else, and PHP crashes at its end (0xC0000409). The one exception is a long input where
 * there is no php.exe for the second process: rather that than no encryption at all.
 *
 * An output that could not be read to its end is an exception, never a short result. So is a program that reports success
 * without having taken its whole input: what it encrypted then is only the beginning. (What a pipe or a socket has taken
 * counts as handed over; whether the program read it from there cannot be seen.) INPUT_MAY_BE_LEFT is for a command that
 * need not read its input.
 *
 *   $result = expEncryptionProcess::run( array( 'gpg', '--batch', '--decrypt' ), $payload, array( 3 => $passphrase ) );
 *   // array( 'code' => 0, 'stdout' => ..., 'stderr' => ... )
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionProcess
{
    /** Bytes an anonymous pipe of Windows takes without a reader */
    const PIPE_SIZE = 4096;

    /** For run(): success counts although the program did not take its whole input */
    const INPUT_MAY_BE_LEFT = true;

    /** Windows: the descriptor of the pipe that shows when a program has ended completely */
    const END_MARK = 3;

    /** Windows: how often that pipe is asked, a byte each time. It must never be full: writing would wait then. */
    const END_MARK_LIMIT = 4000;

    /**
     * Windows: seconds without output after the exit status when the end cannot be seen, because a process the program
     * left in the background holds the pipe too
     */
    const QUIET = 2;

    /**
     * @param string[] $command the program and its arguments
     * @param string $stdin
     * @param array $inputs descriptor => data, more input pipes (not on Windows)
     * @param array|null $env the environment (null: the process's)
     * @param int $timeout seconds
     * @param bool $inputMayBeLeft INPUT_MAY_BE_LEFT for a command that need not read its input; never for one that
     *                             encrypts, decrypts or signs it
     * @return array code, stdout, stderr
     * @throws RuntimeException when the program cannot be started, takes too long, its output ended early, or it reports
     *                          success without having taken its whole input
     */
    public static function run( array $command, $stdin = '', array $inputs = array(), ?array $env = null, $timeout = 60, $inputMayBeLeft = false )
    {
        if ( !function_exists( 'proc_open' ) )
            throw new RuntimeException( 'expEncryptionProcess: proc_open() is disabled' );
        if ( $inputs && self::isWindows() )
            throw new RuntimeException( 'expEncryptionProcess: more input pipes than stdin are not available on Windows' );
        $spec = array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) );
        if ( self::isWindows() )
            return self::runOnWindows( $command, (string)$stdin, $env, $timeout, $inputMayBeLeft );
        foreach ( array_keys( $inputs ) as $fd )
            $spec[(int)$fd] = array( 'pipe', 'r' );
        $pipes = array();
        $process = @proc_open( array_map( 'strval', $command ), $spec, $pipes, null, $env );
        if ( !is_resource( $process ) )
            throw new RuntimeException( 'expEncryptionProcess: ' . basename( (string)$command[0] ) . ' could not be started' );
        $writes = array( 0 => (string)$stdin );
        foreach ( $inputs as $fd => $data )
            $writes[(int)$fd] = (string)$data;
        $out = array( 1 => '', 2 => '' );
        foreach ( $pipes as $pipe )
            stream_set_blocking( $pipe, false );
        $deadline = microtime( true ) + $timeout;
        $interrupted = 0;
        $cut = false;
        $missing = 0;
        while ( true )
        {
            $read = array();
            foreach ( array( 1, 2 ) as $fd )
                if ( isset( $pipes[$fd] ) && !feof( $pipes[$fd] ) )
                    $read[] = $pipes[$fd];
            $write = array();
            foreach ( $writes as $fd => $data )
            {
                if ( !isset( $pipes[$fd] ) )
                    continue;
                if ( $data === '' )
                {
                    fclose( $pipes[$fd] );
                    unset( $pipes[$fd], $writes[$fd] );
                    continue;
                }
                $write[] = $pipes[$fd];
            }
            if ( !$read && !$write )
                break;
            if ( microtime( true ) > $deadline )
            {
                proc_terminate( $process );
                foreach ( $pipes as $pipe )
                    @fclose( $pipe );
                proc_close( $process );
                throw new RuntimeException( 'expEncryptionProcess: ' . basename( (string)$command[0] ) . " took longer than $timeout s" );
            }
            $except = null;
            $ready = @stream_select( $read, $write, $except, 0, 200000 );
            if ( $ready === false )
            {
                // A signal that reaches this process while it waits (any signal with a handler, for example with
                // pcntl_async_signals() on) interrupts the select: wait again. Leaving the loop here closed the
                // program's pipes early: its output was lost, and a passphrase not yet written on its descriptor
                // reached gpg empty ("Bad passphrase"). The reason cannot be told apart reliably (an error handler
                // may keep the warning from error_get_last()), so a failed select is retried a bounded number of
                // times in a row.
                if ( ++$interrupted <= 100 )
                {
                    usleep( 10000 );
                    continue;
                }
                $cut = true;
                break;
            }
            $interrupted = 0;
            foreach ( $write as $stream )
            {
                $fd = array_search( $stream, $pipes, true );
                $written = @fwrite( $stream, $writes[$fd] );
                if ( $written === false )
                {
                    // the program has closed it, or has ended
                    $missing += strlen( $writes[$fd] );
                    fclose( $pipes[$fd] );
                    unset( $pipes[$fd], $writes[$fd] );
                    continue;
                }
                $writes[$fd] = (string)substr( $writes[$fd], $written );
            }
            foreach ( $read as $stream )
            {
                $fd = array_search( $stream, $pipes, true );
                $chunk = fread( $stream, 65536 );
                if ( $chunk !== false )
                    $out[$fd] .= $chunk;
            }
        }
        foreach ( $pipes as $pipe )
            @fclose( $pipe );
        $code = proc_close( $process );
        if ( $cut )
            throw self::endedEarly( basename( (string)$command[0] ), $out );
        if ( $missing && $code === 0 && !$inputMayBeLeft )
            throw self::notAllTaken( basename( (string)$command[0] ), $missing );
        return array( 'code' => (int)$code, 'stdout' => $out[1], 'stderr' => $out[2] );
    }

    /**
     * run() on Windows.
     *
     * @param string[] $command
     * @param string $stdin
     * @param array|null $env
     * @param int $timeout seconds
     * @param bool $inputMayBeLeft
     * @return array code, stdout, stderr
     * @throws RuntimeException
     */
    private static function runOnWindows( array $command, $stdin, $env, $timeout, $inputMayBeLeft )
    {
        $name = basename( (string)$command[0] );
        // Why a pipe and not a read to the end of the output after the exit status (proc_open() with blocking_pipes): such a
        // read returns only when the last process that holds the output has ended. One that stays in the background holds it
        // for as long as it runs, and PHP can neither limit nor interrupt that read. Writing a byte never waits.
        $spec = array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ), self::END_MARK => array( 'pipe', 'r' ) );
        $feeder = null;
        if ( strlen( $stdin ) > self::PIPE_SIZE )
        {
            if ( self::phpProgram() === '' && PHP_VERSION_ID >= 80000 && !self::isEmulated( (string)$command[0] ) )
                $spec[0] = array( 'socket' );
            else
            {
                $feeder = self::feeder( $name );
                $spec[0] = $feeder['output'];
            }
        }
        $pipes = array();
        $process = @proc_open( array_map( 'strval', $command ), $spec, $pipes, null, $env );
        if ( $feeder )
        {
            // the program alone holds the feeder's output now
            fclose( $feeder['output'] );
            $pipes[0] = $feeder['input'];
        }
        if ( !is_resource( $process ) )
        {
            if ( $feeder )
            {
                fclose( $feeder['input'] );
                proc_terminate( $feeder['process'] );
                proc_close( $feeder['process'] );
            }
            throw new RuntimeException( "expEncryptionProcess: $name could not be started" );
        }
        $input = $pipes[0];
        $end = $pipes[self::END_MARK];
        unset( $pipes[0], $pipes[self::END_MARK] );
        $missing = 0;
        if ( $spec[0] === array( 'socket' ) )
            stream_set_blocking( $input, false );
        else
        {
            // a pipe that takes the whole input, or the feeder, which reads to the end before it writes
            for ( $done = 0, $length = strlen( $stdin ); $done < $length; $done += $written )
            {
                $written = @fwrite( $input, substr( $stdin, $done, 65536 ) );
                if ( !$written )
                    break;
            }
            $missing = $length - $done;
            fclose( $input );
            $input = null;
        }
        try
        {
            $result = self::collect( $process, $pipes, $name, $timeout, $end, $input, $stdin, $missing );
            if ( $feeder && !$missing && $result['code'] === 0 && !$inputMayBeLeft )
                $missing = self::feederRest( $feeder['process'], strlen( $stdin ) );
        }
        finally
        {
            if ( $feeder )
            {
                // still there only when the program ended without reading its input
                proc_terminate( $feeder['process'] );
                proc_close( $feeder['process'] );
            }
        }
        if ( $missing && $result['code'] === 0 && !$inputMayBeLeft )
            throw self::notAllTaken( $name, $missing );
        return $result;
    }

    /**
     * What a feeder could not hand on to a program that has ended: it says so with its exit status, and one that still
     * waits has not handed on everything either.
     *
     * @param resource $process
     * @param int $length of the input
     * @return int 0, or the length, as the feeder does not say how much was taken
     */
    private static function feederRest( $process, $length )
    {
        for ( $i = 0; $i < 200; $i++ )
        {
            $status = proc_get_status( $process );
            if ( !$status['running'] )
                return $status['exitcode'] === 0 ? 0 : $length;
            usleep( 10000 );
        }
        return $length;
    }

    /**
     * Windows: the PHP command line for feeder().
     *
     * @return string its path, '' when there is none
     */
    private static function phpProgram()
    {
        $places = PHP_SAPI === 'cli' ? array( PHP_BINARY ) : array( dirname( PHP_BINARY ) . '\\php.exe', dirname( (string)php_ini_loaded_file() ) . '\\php.exe',
                                                                     PHP_BINDIR . '\\php.exe', self::onPath( 'php' ) );
        foreach ( $places as $place )
        {
            if ( $place !== '' && @is_file( $place ) )
                return $place;
        }
        return '';
    }

    /**
     * Windows: a PHP process that reads its input to the end and then writes it to its output, the input of a program.
     * The text stays in memory and in pipes.
     *
     * @param string $name the program it is for, for the message
     * @return array process, input, output
     * @throws RuntimeException without a PHP command line
     */
    private static function feeder( $name )
    {
        $php = self::phpProgram();
        $pipes = array();
        $process = $php === '' ? false
            : @proc_open( array( $php, '-n', '-r', '$i = stream_get_contents( STDIN ); exit( @fwrite( STDOUT, $i ) === strlen( $i ) ? 0 : 1 );' ),
                          array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'file', 'NUL', 'w' ) ), $pipes );
        if ( !is_resource( $process ) )
            throw new RuntimeException( "expEncryptionProcess: an input of more than " . self::PIPE_SIZE . " bytes for $name needs the PHP command line (php.exe) here, and it was not found" );
        return array( 'process' => $process, 'input' => $pipes[0], 'output' => $pipes[1] );
    }

    /**
     * The output of a program on Windows, where a pipe cannot be waited for. Only what has arrived is read (the size of
     * the pipe), until the program has ended completely, which $end shows. The exit status alone does not: output can
     * still follow it. A process that the program leaves in the background holds $end too and never counts: then the
     * output is over when nothing has come for QUIET seconds after the exit status.
     *
     * @param resource $process
     * @param array $pipes 1 => stdout, 2 => stderr
     * @param string $name the program, for the message
     * @param int $timeout seconds
     * @param resource $end the pipe that takes nothing more when the program has ended
     * @param resource|null $input a socket the rest of the input is written to meanwhile
     * @param string $stdin that input
     * @param int $missing set to the bytes of the input that the program did not take
     * @return array code, stdout, stderr
     * @throws RuntimeException when the time is over or an output cannot be read to its end
     */
    private static function collect( $process, array $pipes, $name, $timeout, $end, $input = null, $stdin = '', &$missing = 0 )
    {
        $out = array( 1 => '', 2 => '' );
        // without PHP's own buffer: it may take more than was asked for, and the size of the pipe does not show that
        foreach ( $pipes as $pipe )
            stream_set_read_buffer( $pipe, 0 );
        $deadline = microtime( true ) + $timeout;
        $pause = 1000;
        $exitCode = null;
        $ended = false;
        $asked = 0;
        $last = 0;
        $cut = false;
        $sent = 0;
        while ( true )
        {
            // both asked before the pipes are read: what the program wrote before its end is not lost
            if ( $exitCode === null )
            {
                $status = proc_get_status( $process );
                if ( !$status['running'] )
                {
                    $exitCode = $status['exitcode'];
                    $last = microtime( true );
                }
            }
            if ( $exitCode !== null && !$ended && $asked < self::END_MARK_LIMIT )
            {
                // nobody ever reads it: the byte stays in the pipe, or there is no reading end any more
                $asked++;
                $ended = !@fwrite( $end, '.' );
            }
            $arrived = false;
            if ( $input !== null )
            {
                $written = $sent < strlen( $stdin ) && $exitCode === null ? @fwrite( $input, substr( $stdin, $sent, 65536 ) ) : false;
                if ( $written )
                {
                    $sent += $written;
                    $arrived = true;
                }
                // all written, or the program takes no more; a socket that is full now gives 0 and not false
                if ( $written === false || $exitCode !== null )
                {
                    $missing = strlen( $stdin ) - $sent;
                    fclose( $input );
                    $input = null;
                }
            }
            foreach ( $pipes as $fd => $pipe )
            {
                $stat = @fstat( $pipe );
                if ( !$stat || $stat['size'] < 1 )
                    continue;
                $chunk = fread( $pipe, min( 65536, $stat['size'] ) );
                if ( $chunk === false || $chunk === '' )
                {
                    $cut = true;
                    unset( $pipes[$fd] );
                    @fclose( $pipe );
                    continue;
                }
                $out[$fd] .= $chunk;
                $arrived = true;
            }
            $now = microtime( true );
            if ( $arrived )
                $last = $now;
            else if ( $exitCode !== null && ( $ended || $now - $last > self::QUIET ) )
                break;
            if ( $now > $deadline )
            {
                // with an exit status: a process in the background goes on writing, the end was not seen
                if ( $exitCode === null )
                    proc_terminate( $process );
                else
                    $cut = true;
                break;
            }
            $pause = $arrived || ( $exitCode !== null && $now - $last < 0.1 ) ? 1000 : min( 20000, $pause * 2 );
            if ( !$arrived )
                usleep( $pause );
        }
        foreach ( array( $input, $end ) as $socket )
            if ( $socket !== null )
                @fclose( $socket );
        foreach ( $pipes as $pipe )
            @fclose( $pipe );
        proc_close( $process );
        if ( $exitCode === null )
            throw new RuntimeException( "expEncryptionProcess: $name took longer than $timeout s" );
        if ( $cut )
            throw self::endedEarly( $name, $out );
        return array( 'code' => (int)$exitCode, 'stdout' => $out[1], 'stderr' => $out[2] );
    }

    /**
     * @param string $name
     * @param array $out 1 => stdout, 2 => stderr, as far as they were read
     * @return RuntimeException
     */
    private static function endedEarly( $name, array $out )
    {
        return new RuntimeException( "expEncryptionProcess: the output of $name ended early (" . strlen( $out[1] ) . ' bytes, ' . strlen( $out[2] ) . ' of messages)' );
    }

    /**
     * @param string $name
     * @param int $missing
     * @return RuntimeException
     */
    private static function notAllTaken( $name, $missing )
    {
        return new RuntimeException( "expEncryptionProcess: $name reported success but did not take its whole input ($missing bytes were left or lost)" );
    }

    /**
     * The path of a program: the setting's value for this platform, else found on the PATH, else ''.
     *
     * @param string $group encryption.ini group
     * @param string $setting e.g. Binary; Binary[unix] and Binary[win32]
     * @param string[] $names the names to look for on the PATH
     * @return string
     */
    public static function binary( $group, $setting, array $names )
    {
        $configured = expEncryption::setting( $group, $setting, array() );
        $platform = self::isWindows() ? 'win32' : 'unix';
        if ( is_array( $configured ) && isset( $configured[$platform] ) && trim( (string)$configured[$platform] ) !== '' )
        {
            $path = trim( (string)$configured[$platform] );
            if ( is_file( $path ) && is_executable( $path ) )
                return $path;
            if ( strpbrk( $path, '/\\' ) === false && ( $found = self::onPath( $path ) ) !== '' )
                return $found;
        }
        else if ( is_string( $configured ) && trim( $configured ) !== '' && is_file( trim( $configured ) ) )
            return trim( $configured );
        foreach ( $names as $name )
        {
            $found = self::onPath( $name );
            if ( $found !== '' )
                return $found;
        }
        return '';
    }

    /**
     * Whether a program belongs to the POSIX layer (MSYS2, Cygwin) of Git for Windows and the like.
     *
     * @param string $program its path
     * @return bool
     */
    public static function isEmulated( $program )
    {
        return self::isWindows() && ( is_file( dirname( $program ) . '/msys-2.0.dll' ) || is_file( dirname( $program ) . '/cygwin1.dll' ) );
    }

    /**
     * @param string $name
     * @param bool $native on Windows, pass over programs of a POSIX layer (isEmulated())
     * @return string
     */
    public static function onPath( $name, $native = false )
    {
        $dirs = explode( PATH_SEPARATOR, (string)getenv( 'PATH' ) );
        if ( !self::isWindows() )
            $dirs = array_merge( $dirs, array( '/usr/local/bin', '/usr/bin', '/bin' ) );
        $suffixes = self::isWindows() ? array( '.exe', '' ) : array( '' );
        foreach ( array_unique( $dirs ) as $dir )
        {
            if ( $dir === '' )
                continue;
            foreach ( $suffixes as $suffix )
            {
                $path = rtrim( $dir, '/\\' ) . DIRECTORY_SEPARATOR . $name . $suffix;
                if ( @is_file( $path ) && @is_executable( $path ) && !( $native && self::isEmulated( $path ) ) )
                    return $path;
            }
        }
        return '';
    }

    /** @return bool */
    public static function isWindows()
    {
        return DIRECTORY_SEPARATOR === '\\';
    }
}

?>
