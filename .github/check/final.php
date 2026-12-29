<?php
// The final code: 600 new keys and their listings, the other tools 600 times, and texts through the driver; how often
// the end of a program could not be seen (it takes QUIET seconds then); for comparison the listing read with
// blocking_pipes to the end of the pipes after the exit status.
require 'autoload.php';
function summary( $what, array $lengths, array $times )
{
    sort( $times );
    ksort( $lengths );
    $n = count( $times );
    echo "[probe] $what: $n rounds, results => times: " . json_encode( $lengths ) . ', ms: median ' . round( 1000 * $times[intdiv( $n, 2 )] ) . ', most ' . round( 1000 * end( $times ) )
       . ', 2 s and more: ' . count( array_filter( $times, function ( $t ) { return $t >= 2; } ) ) . "\n";
}
function rounds( $what, array $command, $stdin, $rounds )
{
    $lengths = $times = array();
    for ( $i = 0; $i < $rounds; $i++ )
    {
        $t = microtime( true );
        try { $r = expEncryptionProcess::run( $command, $stdin ); $n = ( $r['code'] === 0 ? '' : 'exit ' . $r['code'] . ', ' ) . strlen( $r['stdout'] ); }
        catch ( Throwable $e ) { $n = $e->getMessage(); }
        $times[] = microtime( true ) - $t;
        $lengths[$n] = ( $lengths[$n] ?? 0 ) + 1;
    }
    summary( $what, $lengths, $times );
}
$base = getcwd() . '/var/tmp/final';
$gpg = expEncryptionProcess::onPath( 'gpg', true );
$spec = array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) );
$result = $times = $keys = array();
foreach ( array( 'run', 'blocking' ) as $way )
    $result[$way] = $times[$way] = array();
$made = array();
for ( $i = 0; $i < 600; $i++ )
{
    // twenty keys to a home directory: a new agent for each directory
    if ( $i % 20 === 0 )
    {
        if ( $i )
            $driver->stopAgent();
        $driver = new expEncryptionOpenPGPDriver( "$base/" . intdiv( $i, 20 ) );
    }
    $t = microtime( true );
    try { $key = $driver->generateKey( array( 'label' => 'Test key', 'uid' => "Exponential test $i <test$i@example.com>" ) ); $n = 'made, agent files ' . count( json_decode( $key->secret(), true )['agent_keys'] ?? array() ); }
    catch ( Throwable $e ) { $n = $e->getMessage(); }
    $times['key'][] = microtime( true ) - $t;
    $made[$n] = ( $made[$n] ?? 0 ) + 1;
    $command = array( $gpg, '--batch', '--no-tty', '--homedir', $driver->home(), '--with-colons', '--list-keys', $key->fingerprint );
    foreach ( array( 'run', 'blocking' ) as $way )
    {
        $t = microtime( true );
        if ( $way === 'run' )
            $out = expEncryptionProcess::run( $command )['stdout'];
        else
        {
            $p = proc_open( $command, $spec, $pipes, null, null, array( 'blocking_pipes' => true ) );
            fclose( $pipes[0] );
            while ( proc_get_status( $p )['running'] )
                usleep( 500 );
            $out = stream_get_contents( $pipes[1] );
            stream_get_contents( $pipes[2] );
            proc_close( $p );
        }
        $times[$way][] = microtime( true ) - $t;
        $n = $out === '' ? 'EMPTY' : ( preg_match( '/^sub:.*\n(.*\n)*?fpr:.*\n$/m', str_replace( "\r", '', $out ) ) ? 'whole' : 'CUT ' . strlen( $out ) );
        $result[$way][$n] = ( $result[$way][$n] ?? 0 ) + 1;
    }
}
summary( 'L new keys', $made, $times['key'] );
summary( 'L listing through run()', $result['run'], $times['run'] );
summary( 'L listing, blocking read', $result['blocking'], $times['blocking'] );
$texts = $took = array();
for ( $i = 0; $i < 600; $i++ )
{
    $plain = str_repeat( 'x', array( 0, 50, 3000, 60000 )[$i % 4] );
    $t = microtime( true );
    try
    {
        $back = $driver->decrypt( $driver->encrypt( $plain, $key, expEncryptionOpenPGPDriver::ALGORITHM, '' ), $key, expEncryptionOpenPGPDriver::ALGORITHM, '' );
        $n = $back === $plain ? 'same' : 'NOT the same: ' . $driver->lastError();
    }
    catch ( Throwable $e ) { $n = $e->getMessage(); }
    $took[] = microtime( true ) - $t;
    $texts[$n] = ( $texts[$n] ?? 0 ) + 1;
}
summary( 'M encrypted and decrypted by the driver, 0 to 60000 bytes', $texts, $took );
foreach ( array( 100, 84003 ) as $n )
    rounds( "N php, $n bytes while it shuts down", array( PHP_BINARY, '-n', '-r', "register_shutdown_function( function () { ob_start(); echo str_repeat( 'x', $n ); } );" ), '', 600 );
rounds( 'N gpg --export', array( $gpg, '--batch', '--no-tty', '--homedir', $driver->home(), '--export', $key->fingerprint ), '', 600 );
rounds( 'N gpg --encrypt 60000', array( $gpg, '--batch', '--no-tty', '--homedir', $driver->home(), '--trust-model', 'always', '--compress-algo', 'none', '--encrypt', '--recipient', $key->fingerprint ), str_repeat( 'x', 60000 ), 600 );
rounds( 'N openssl base64 60000', array( expEncryptionProcess::onPath( 'openssl', true ), 'base64', '-e' ), str_repeat( 'x', 60000 ), 600 );
if ( preg_match( '/age1[0-9a-z]+/', implode( ' ', expEncryptionProcess::run( array( expEncryptionProcess::onPath( 'age-keygen', true ) ) ) ), $m ) )
    rounds( 'N age 60000', array( expEncryptionProcess::onPath( 'age', true ), '-r', $m[0] ), str_repeat( 'x', 60000 ), 600 );
$driver->stopAgent();
echo "[probe] end\n";
