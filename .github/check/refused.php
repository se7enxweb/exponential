<?php
// how long a refused connection takes
for ( $i = 0; $i < 5; $i++ )
{
    $c = curl_init( 'http://127.0.0.1:1/' );
    curl_setopt_array( $c, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT_MS => 8000 ) );
    $t = microtime( true );
    curl_exec( $c );
    printf( "[probe] refused: error %d after %.2f s\n", curl_errno( $c ), microtime( true ) - $t );
}
