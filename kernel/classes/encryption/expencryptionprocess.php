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
 *   $result = expEncryptionProcess::run( array( 'gpg', '--batch', '--decrypt' ), $payload, array( 3 => $passphrase ) );
 *   // array( 'code' => 0, 'stdout' => ..., 'stderr' => ... )
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionProcess
{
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
            if ( @stream_select( $read, $write, $except, 0, 200000 ) === false )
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
        return array( 'code' => (int)$code, 'stdout' => $out[1], 'stderr' => $out[2] );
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
     * @param string $name
     * @return string
     */
    public static function onPath( $name )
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
                if ( @is_file( $path ) && @is_executable( $path ) )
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
