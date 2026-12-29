<?php
// How PHP on Windows reads the output of a program: facts, printed one per line.
error_reporting( E_ALL );
function start( $code, $type, &$pipes )
{
    $d = $type === 'socket' ? array( 'socket' ) : array( 'pipe', 'w' );
    $p = proc_open( array( PHP_BINARY, '-n', '-r', $code ), array( 0 => array( 'pipe', 'r' ), 1 => $d, 2 => array( 'file', 'NUL', 'w' ) ), $pipes );
    fclose( $pipes[0] );
    return $p;
}
function say( $line )
{
    echo '[probe] ' . $line . "\n";
}
say( PHP_VERSION . ' ' . PHP_OS );
// A: the program writes 60000 bytes and ends, the reader comes a second later
foreach ( array( 'socket', 'pipe' ) as $type )
{
    $seen = array();
    $error = array();
    $size = $type === 'socket' ? 60000 : 3000;
    for ( $i = 0; $i < 20; $i++ )
    {
        $p = start( 'fwrite( STDOUT, str_repeat( "x", ' . $size . ' ) );', $type, $pipes );
        while ( proc_get_status( $p )['running'] )
            usleep( 10000 );
        usleep( 200000 );
        $got = 0;
        if ( $type === 'socket' )
        {
            stream_set_blocking( $pipes[1], false );
            $s = socket_import_stream( $pipes[1] );
            while ( ( $n = @socket_recv( $s, $buffer, 8192, 0 ) ) > 0 )
                $got += $n;
            $error[] = $n === false ? socket_last_error( $s ) : 'end';
        }
        else
            $got = strlen( (string)stream_get_contents( $pipes[1] ) );
        $seen[] = $got;
        fclose( $pipes[1] );
        proc_close( $p );
    }
    say( "A $type, $size bytes written, read after the end: " . json_encode( array_count_values( $seen ) ) . ' how it ended ' . json_encode( array_count_values( array_map( 'strval', $error ) ) ) );
}
// A2: the same with more than the buffers take, read in blocks of 8192 with a pause
$seen = array();
for ( $i = 0; $i < 20; $i++ )
{
    $p = start( 'fwrite( STDOUT, str_repeat( "x", 84003 ) );', 'socket', $pipes );
    stream_set_blocking( $pipes[1], false );
    $got = 0;
    $until = microtime( true ) + 20;
    while ( !feof( $pipes[1] ) && microtime( true ) < $until )
    {
        $got += strlen( (string)fread( $pipes[1], 65536 ) );
        usleep( 20000 );
    }
    $seen[] = $got;
    fclose( $pipes[1] );
    proc_close( $p );
}
say( 'A2 socket, 84003 bytes written, a slow reader: ' . json_encode( array_count_values( $seen ) ) );
// B: a quiet program: how long does a "non-blocking" read take, does select wait
$p = start( 'sleep( 20 ); echo "late"; sleep( 1 );', 'pipe', $pipes );
$set = stream_set_blocking( $pipes[1], false );
$t = microtime( true );
$read = array( $pipes[1] );
$w = $e = null;
$n = stream_select( $read, $w, $e, 0, 200000 );
say( 'B stream_set_blocking ' . var_export( $set, true ) . ', select of a quiet pipe: ' . var_export( $n, true ) . ' after ' . round( microtime( true ) - $t, 3 ) . ' s' );
$t = microtime( true );
$got = fread( $pipes[1], 8192 );
say( 'B read of a quiet pipe: ' . var_export( $got, true ) . ' after ' . round( microtime( true ) - $t, 3 ) . ' s, end ' . var_export( feof( $pipes[1] ), true ) );
fclose( $pipes[1] );
proc_close( $p );
// C: does fstat() of a pipe use up file descriptors
$p = start( 'sleep( 60 );', 'pipe', $pipes );
$failed = null;
for ( $i = 0; $i < 20000; $i++ )
{
    $stat = @fstat( $pipes[1] );
    if ( !$stat )
    {
        $failed = $i;
        break;
    }
}
$q = @start( 'echo 1;', 'pipe', $more );
say( 'C fstat of a pipe fails first at call ' . var_export( $failed, true ) . ', then a new program: ' . ( is_resource( $q ) && isset( $more[1] ) && is_resource( $more[1] ) ? 'starts' : 'does not start: ' . json_encode( error_get_last() ) ) );
proc_terminate( $p );
