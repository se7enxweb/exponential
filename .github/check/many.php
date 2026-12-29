<?php
// D: many small writes while the output is read (the reader's own buffer must not swallow any)
require 'autoload.php';
$bad = array();
$runs = 30;
for ( $i = 0; $i < $runs; $i++ )
{
    $r = expEncryptionProcess::run( array( PHP_BINARY, '-n', '-r', 'for ( $i = 0; $i < 20000; $i++ ) fwrite( STDOUT, "0123456" );' ), 'x', array(), null, 100 );
    if ( strlen( $r['stdout'] ) !== 140000 || $r['code'] !== 0 )
        $bad[] = $r['code'] . '/' . strlen( $r['stdout'] );
}
echo '[probe] D ' . $runs . ' runs, 140000 bytes in small writes; not complete: ' . json_encode( $bad ) . "\n";
