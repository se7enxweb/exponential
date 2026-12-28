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
 * On Windows PHP can neither wait for an anonymous pipe nor read one without blocking: a program that reads its input
 * to the end and this class waited for each other, and no timeout ended it. There an input that fits into the pipe
 * (PIPE_SIZE) is written and closed first, and the output is read as it arrives (collect()). For a longer input the
 * descriptors are local socket pairs, which stream_select() knows; some programs (node) refuse those, and programs of
 * the POSIX layer of Git for Windows (isEmulated()) cannot read a socket as stdin and get a pipe for that one.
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

    /**
     * @param string[] $command the program and its arguments
     * @param string $stdin
     * @param array $inputs descriptor => data, more input pipes (not on Windows)
     * @param array|null $env the environment (null: the process's)
     * @param int $timeout seconds
     * @return array code, stdout, stderr
     * @throws RuntimeException when the program cannot be started
     */
    public static function run( array $command, $stdin = '', array $inputs = array(), ?array $env = null, $timeout = 60 )
    {
        if ( !function_exists( 'proc_open' ) )
            throw new RuntimeException( 'expEncryptionProcess: proc_open() is disabled' );
        if ( $inputs && self::isWindows() )
            throw new RuntimeException( 'expEncryptionProcess: more input pipes than stdin are not available on Windows' );
        $spec = array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) );
        // Windows: descriptor 0 is a pipe that cannot be waited for, written in small blocks
        $blockingInput = false;
        $small = self::isWindows() && strlen( (string)$stdin ) <= self::PIPE_SIZE;
        if ( self::isWindows() && !$small )
        {
            $blockingInput = self::isEmulated( (string)$command[0] );
            $spec = array( 0 => $blockingInput ? $spec[0] : array( 'socket' ), 1 => array( 'socket' ), 2 => array( 'socket' ) );
        }
        foreach ( array_keys( $inputs ) as $fd )
            $spec[(int)$fd] = array( 'pipe', 'r' );
        $pipes = array();
        $process = @proc_open( array_map( 'strval', $command ), $spec, $pipes, null, $env );
        if ( !is_resource( $process ) )
            throw new RuntimeException( 'expEncryptionProcess: ' . basename( (string)$command[0] ) . ' could not be started' );
        if ( $small )
        {
            if ( (string)$stdin !== '' )
                @fwrite( $pipes[0], (string)$stdin );
            fclose( $pipes[0] );
            unset( $pipes[0] );
            return self::collect( $process, $pipes, basename( (string)$command[0] ), $timeout );
        }
        $writes = array( 0 => (string)$stdin );
        foreach ( $inputs as $fd => $data )
            $writes[(int)$fd] = (string)$data;
        $out = array( 1 => '', 2 => '' );
        foreach ( $pipes as $pipe )
            stream_set_blocking( $pipe, false );
        $deadline = microtime( true ) + $timeout;
        $interrupted = 0;
        $exitCode = null;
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
            if ( $blockingInput && $write )
            {
                $write = array();
                $written = @fwrite( $pipes[0], substr( $writes[0], 0, self::PIPE_SIZE ) );
                $writes[0] = $written === false || $written === 0 ? '' : (string)substr( $writes[0], $written );
                if ( !$read )
                    continue;
            }
            $except = null;
            $ready = @stream_select( $read, $write, $except, 0, $blockingInput && isset( $pipes[0] ) ? 0 : 200000 );
            if ( $ready === 0 && self::isWindows() )
            {
                // The program has ended and nothing is left to read: a process it started in the background
                // (gpg-agent) may hold its output open for as long as it runs
                $status = proc_get_status( $process );
                if ( !$status['running'] )
                {
                    $exitCode = $status['exitcode'];
                    break;
                }
                continue;
            }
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
                break;
            }
            $interrupted = 0;
            foreach ( $write as $stream )
            {
                $fd = array_search( $stream, $pipes, true );
                $written = @fwrite( $stream, $writes[$fd] );
                if ( $written === false )
                {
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
        // before PHP 8.3 proc_close() gives -1 once proc_get_status() has seen the end
        if ( $exitCode !== null )
            $code = $exitCode;
        return array( 'code' => (int)$code, 'stdout' => $out[1], 'stderr' => $out[2] );
    }

    /**
     * The output of a program whose input is written: Windows, where a pipe cannot be waited for. Only what has arrived
     * is read (the size of the pipe), until the program ends; a process it leaves in the background does not count.
     *
     * @param resource $process
     * @param array $pipes 1 => stdout, 2 => stderr
     * @param string $name the program, for the message
     * @param int $timeout seconds
     * @return array code, stdout, stderr
     * @throws RuntimeException when the time is over
     */
    private static function collect( $process, array $pipes, $name, $timeout )
    {
        $out = array( 1 => '', 2 => '' );
        $deadline = microtime( true ) + $timeout;
        $pause = 1000;
        $exitCode = null;
        while ( true )
        {
            // asked before the pipes are read: what the program wrote before its end is not lost
            if ( $exitCode === null )
            {
                $status = proc_get_status( $process );
                if ( !$status['running'] )
                    $exitCode = $status['exitcode'];
            }
            $arrived = false;
            foreach ( $pipes as $fd => $pipe )
            {
                $stat = @fstat( $pipe );
                if ( !$stat || $stat['size'] < 1 )
                    continue;
                $chunk = fread( $pipe, min( 65536, $stat['size'] ) );
                if ( $chunk !== false && $chunk !== '' )
                {
                    $out[$fd] .= $chunk;
                    $arrived = true;
                }
            }
            if ( $exitCode !== null && !$arrived )
                break;
            if ( microtime( true ) > $deadline )
            {
                proc_terminate( $process );
                break;
            }
            $pause = $arrived ? 1000 : min( 20000, $pause * 2 );
            if ( !$arrived )
                usleep( $pause );
        }
        foreach ( $pipes as $pipe )
            @fclose( $pipe );
        proc_close( $process );
        if ( $exitCode === null )
            throw new RuntimeException( "expEncryptionProcess: $name took longer than $timeout s" );
        return array( 'code' => (int)$exitCode, 'stdout' => $out[1], 'stderr' => $out[2] );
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
