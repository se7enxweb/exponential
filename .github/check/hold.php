<?php
// Runs alone, with a limit from outside: a read to the end of the pipes after the exit status, when the program was the
// first to start gpg-agent, or leaves a process in the background on purpose.
require 'autoload.php';
$t = microtime( true );
$option = array( 'blocking_pipes' => true );
$spec = array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) );
if ( $argv[1] === 'agent' )
{
    $home = getcwd() . '/var/tmp/hold-' . getmypid();
    mkdir( $home, 0700, true );
    $command = array( expEncryptionProcess::onPath( 'gpg', true ), '--batch', '--no-tty', '--homedir', $home, '--pinentry-mode', 'loopback', '--passphrase', 'x',
                      '--quick-generate-key', 'Exponential test <test@example.com>', 'default', 'default', 'never' );
}
else
    $command = array( PHP_BINARY, '-n', '-r', 'proc_open( array( PHP_BINARY, "-n", "-r", "sleep( 40 );" ), array(), $p ); echo "done";'
        . ' proc_open( "taskkill /F /PID " . getmypid(), array( 1 => array( "file", "NUL", "w" ), 2 => array( "file", "NUL", "w" ) ), $q ); sleep( 20 );' );
if ( $argv[2] === 'run' )
{
    $r = expEncryptionProcess::run( $command );
    $exit = null;
    $n = strlen( $r['stdout'] ) + strlen( $r['stderr'] );
}
else
{
    $p = proc_open( $command, $spec, $pipes, null, null, $option );
    fclose( $pipes[0] );
    while ( proc_get_status( $p )['running'] )
        usleep( 500 );
    $exit = round( microtime( true ) - $t, 2 );
    $n = strlen( stream_get_contents( $pipes[1] ) ) + strlen( stream_get_contents( $pipes[2] ) );
}
echo "[probe] K $argv[1], $argv[2]: exit status after " . json_encode( $exit ) . ' s, whole output after ' . round( microtime( true ) - $t, 2 ) . " s, $n bytes\n";
