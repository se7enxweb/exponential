<?php
// php try-pipes.php <mode> <tool>
list( , $mode, $tool ) = $argv;
$git = 'C:\\Program Files\\Git\\';
$home = getcwd() . '\\var\\tmp\\try-gpg'; @mkdir( $home, 0777, true );
$data = str_repeat( "0123456789abcde\n", 65536 );
$g4w = array( 'C:\\Program Files\\GnuPG\\bin\\gpg.exe', 'C:\\Program Files (x86)\\GnuPG\\bin\\gpg.exe' );
$tools = array(
    'php' => array( PHP_BINARY, '-r', 'while(!feof(STDIN)) echo fread(STDIN,8192);' ),
    'cat' => array( $git . 'usr\\bin\\cat.exe' ),
    'gpg-git' => array( $git . 'usr\\bin\\gpg.exe', '--batch', '--no-tty', '--homedir', $home, '--compress-algo', 'none', '--store' ),
    'gpg-win' => array( is_file( $g4w[0] ) ? $g4w[0] : $g4w[1], '--batch', '--no-tty', '--homedir', $home, '--compress-algo', 'none', '--store' ),
    'openssl' => array( 'C:\\Program Files\\OpenSSL\\bin\\openssl.exe', 'enc', '-base64' ),
    'openssl-git' => array( $git . 'usr\\bin\\openssl.exe', 'enc', '-base64' ),
    'ssh-keygen' => array( 'C:\\Windows\\System32\\OpenSSH\\ssh-keygen.exe', '-l', '-f', '-' ),
);
if ( $tool === 'ssh-keygen' ) $data = "ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIIsKTNpvDbHHbhDvWBxjxkLTeLXPQGHYLIJZ+8oVu2Rn try\n";
$s = $mode === 'socket' ? array( array( 'socket' ), array( 'socket' ), array( 'socket' ) ) : array( array( 'pipe', 'r' ), array( 'pipe', 'w' ), array( 'pipe', 'w' ) );
$t = microtime( true );
$p = proc_open( $tools[$tool], $s, $pipes, null, null, array( 'bypass_shell' => true ) );
if ( !is_resource( $p ) ) { echo "$mode $tool: not started\n"; exit; }
$in = $data; $out = array( 1 => '', 2 => '' ); $end = $t + 15; $state = 'done';
foreach ( $pipes as $x ) $set[] = stream_set_blocking( $x, false );
while ( $pipes )
{
    if ( microtime( true ) > $end ) { $state = 'TIMEOUT'; proc_terminate( $p ); break; }
    if ( isset( $pipes[0] ) && $in === '' ) { fclose( $pipes[0] ); unset( $pipes[0] ); }
    if ( $mode === 'socket' )
    {
        $r = array_intersect_key( $pipes, array( 1 => 1, 2 => 1 ) ); $w = isset( $pipes[0] ) ? array( $pipes[0] ) : array(); $e = null;
        if ( !$r && !$w ) break;
        if ( !stream_select( $r, $w, $e, 0, 200000 ) ) continue;
        if ( $w ) { $n = @fwrite( $pipes[0], substr( $in, 0, 65536 ) ); if ( $n === false ) $in = ''; else $in = (string)substr( $in, $n ); }
        foreach ( $r as $k => $x ) { $c = fread( $x, 65536 ); if ( $c === '' || $c === false ) { if ( feof( $x ) ) { fclose( $x ); unset( $pipes[$k] ); } } else $out[$k] .= $c; }
    }
    else
    {
        $did = false;
        $alive = proc_get_status( $p )['running'];
        foreach ( array( 1, 2 ) as $k )
        {
            if ( !isset( $pipes[$k] ) ) continue;
            $size = fstat( $pipes[$k] )['size'];
            if ( $size > 0 ) { $out[$k] .= fread( $pipes[$k], $size ); $did = true; }
            else if ( !$alive ) { fclose( $pipes[$k] ); unset( $pipes[$k] ); }
        }
        if ( isset( $pipes[0] ) && $in !== '' ) { $n = @fwrite( $pipes[0], substr( $in, 0, 1024 ) ); if ( $n === false ) $in = ''; else $in = (string)substr( $in, $n ); $did = true; }
        if ( !$did ) usleep( 2000 );
    }
}
foreach ( $pipes as $x ) @fclose( $x );
echo "$mode $tool: $state in ", round( microtime( true ) - $t, 2 ), " s, blocking ", json_encode( $set ), ", written ", strlen( $data ) - strlen( $in ), ", out ", strlen( $out[1] ), " same ", json_encode( str_contains( str_replace( "\r", '', $out[1] ), $data ) ), ", err ", substr( trim( $out[2] ), 0, 200 ), ", code ", proc_close( $p ), "\n";
