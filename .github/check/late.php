<?php
// Does output still arrive after the exit status is known (a program that flushes while it ends), how late, and how does
// a pipe look whose other end is closed?
require 'autoload.php';
$spec = array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) );
function look( $pipe )
{
    $s = @fstat( $pipe );
    return $s ? 'size ' . ( $s['size'] ? 'n' : 0 ) . ' nlink ' . $s['nlink'] . ' mode ' . decoct( $s['mode'] ) . ' dev ' . $s['dev'] . ' ino ' . ( $s['ino'] ? 'n' : 0 ) . ' mtime ' . ( $s['mtime'] ? 'n' : 0 ) : 'false';
}
// a quiet pipe with a writer; the same after the writer is gone; one that a background process still holds
$p = proc_open( array( PHP_BINARY, '-n', '-r', 'usleep( 600000 );' ), $spec, $pipes );
usleep( 200000 );
echo '[probe] G writer there: ' . look( $pipes[1] ) . "\n";
usleep( 1000000 );
echo '[probe] G writer gone, empty: ' . look( $pipes[1] ) . "\n";
stream_set_read_buffer( $pipes[1], 0 );
$t = microtime( true );
echo '[probe] G read then: ' . json_encode( fread( $pipes[1], 10 ) ) . ' eof ' . json_encode( feof( $pipes[1] ) ) . ' after ' . round( microtime( true ) - $t, 3 ) . " s\n";
proc_close( $p );
$p = proc_open( array( PHP_BINARY, '-n', '-r', 'echo "abc";' ), $spec, $pipes );
usleep( 800000 );
echo '[probe] G writer gone, with data: ' . look( $pipes[1] ) . "\n";
proc_close( $p );

$base = getcwd() . '/var/tmp/late';
$gpg = expEncryptionProcess::onPath( 'gpg', true );
$late = array(); $looks = array(); $empty = 0; $runs = 0; $ended = array();
$end = microtime( true ) + 1500;
for ( $i = 0; $i < 150 && microtime( true ) < $end; $i++ )
{
    $driver = new expEncryptionOpenPGPDriver( "$base/$i" );
    $key = $driver->generateKey( array( 'label' => 'Test key', 'uid' => 'Exponential test <test@example.com>' ) );
    for ( $k = 0; $k < 6; $k++ )
    {
        $p = proc_open( array( $gpg, '--batch', '--no-tty', '--homedir', $driver->home(), '--with-colons', '--list-keys', $key->fingerprint ), $spec, $pipes );
        fclose( $pipes[0] );
        stream_set_read_buffer( $pipes[1], 0 );
        while ( proc_get_status( $p )['running'] )
            usleep( 200 );
        $t = microtime( true );
        $first = look( $pipes[1] );
        $runs++;
        $size = 0;
        while ( microtime( true ) - $t < 0.5 && !( $size = (int)( @fstat( $pipes[1] )['size'] ?? 0 ) ) )
            usleep( 100 );
        $ms = 1000 * ( microtime( true ) - $t );
        if ( !$size )
            $empty++;
        else if ( strpos( $first, 'size n' ) === false )
        {
            $late[] = round( $ms, 2 );
            $looks[$first] = ( $looks[$first] ?? 0 ) + 1;
        }
        $got = $size ? strlen( (string)fread( $pipes[1], 65536 ) ) : 0;
        usleep( 20000 );
        $after = look( $pipes[1] );
        $ended[$after] = ( $ended[$after] ?? 0 ) + 1;
        proc_close( $p );
    }
    $driver->stopAgent();
}
sort( $late );
echo "[probe] H $runs listings, nothing within 0.5 s: $empty, output after the exit status: " . count( $late ) . ', ms: ' . json_encode( array( 'median' => $late ? $late[intdiv( count( $late ), 2 )] : null, 'most' => $late ? end( $late ) : null ) ) . "\n";
echo '[probe] H the pipe at the exit status, when it came later: ' . json_encode( $looks ) . "\n";
echo '[probe] H the pipe after everything was read: ' . json_encode( $ended ) . "\n";
