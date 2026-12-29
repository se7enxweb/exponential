<?php
// The first listing of a new key, which was empty with exit status 0 now and then: does gpg write nothing, or is it
// lost on the way? Every second home directory lets gpg write into files of its own, without a pipe or this class.
require 'autoload.php';
$base = getcwd() . '/var/tmp/listing';
$gpg = expEncryptionProcess::onPath( 'gpg', true );
$count = array();
$end = microtime( true ) + 2400;
for ( $i = 0; $i < 600 && microtime( true ) < $end; $i++ )
{
    $driver = new expEncryptionOpenPGPDriver( "$base/$i" );
    $key = $driver->generateKey( array( 'label' => 'Test key', 'uid' => 'Exponential test <test@example.com>' ) );
    $command = array( $gpg, '--batch', '--no-tty', '--homedir', $driver->home(), '--with-colons', '--list-keys', $key->fingerprint );
    $way = $i % 2 ? 'file' : 'run';
    foreach ( array( 'first', 'second' ) as $turn )
    {
        if ( $way === 'run' )
            $r = expEncryptionProcess::run( $command );
        else
        {
            $pipes = array();
            $p = proc_open( $command, array( 0 => array( 'file', 'NUL', 'r' ), 1 => array( 'file', "$base/$i.out", 'w' ), 2 => array( 'file', "$base/$i.err", 'w' ) ), $pipes );
            $code = proc_close( $p );
            $r = array( 'code' => $code, 'stdout' => file_get_contents( "$base/$i.out" ), 'stderr' => file_get_contents( "$base/$i.err" ) );
        }
        $what = "$way, $turn listing: exit $r[code], " . ( $r['stdout'] === '' ? 'EMPTY' : 'output' ) . ', stderr ' . ( $r['stderr'] === '' ? 'empty' : json_encode( substr( preg_replace( '/[0-9A-F]{16,}/', '<id>', $r['stderr'] ), 0, 200 ) ) );
        $count[$what] = ( $count[$what] ?? 0 ) + 1;
    }
    $driver->stopAgent();
}
ksort( $count );
echo "[probe] F $i new keys\n";
foreach ( $count as $what => $n )
    echo "[probe] F $n x $what\n";
