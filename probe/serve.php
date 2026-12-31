<?php
// php -S: one process for all requests. ?l=LIBRARY opens it and says what stays loaded
require 'lib/ezdb/classes/expduckdbffi.php';
$maps = static function () { preg_match_all( '~/\S*libduckdb[^/\n]*$~m', file_get_contents( '/proc/self/maps' ), $m ); return implode( ',', array_unique( $m[0] ) ) ?: '-'; };
echo getmypid(), ' before=', $maps();
try { $t = hrtime( true ); $a = new expDuckDBFFI( $_GET['l'] ); $t = hrtime( true ) - $t; $a->open( ':memory:' ); $a->query( 'SELECT 1' ); echo ' ', $a->libraryVersion(), sprintf( ' %.1f ms', $t / 1e6 ); $a->close(); }
catch ( Throwable $e ) { echo ' ', get_class( $e ), ': ', $e->getMessage(); }
echo ' after=', $maps(), "\n";
