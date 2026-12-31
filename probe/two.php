<?php
// two.php FIRST SECOND CASE: two versions of DuckDB in one process
require 'lib/ezdb/classes/expduckdbffi.php';
list( , $first, $second, $case ) = $argv;
$a = new expDuckDBFFI( $first ); $a->open( ':memory:' ); $a->query( 'CREATE TABLE t AS SELECT 1 AS x' );
$b = new expDuckDBFFI( $second ); echo $a->libraryVersion(), ' ', $b->libraryVersion(), "\n";
if ( $case !== 'load' ) { $b->open( ':memory:' ); $b->query( 'CREATE TABLE t AS SELECT 2 AS x' ); $b->query( 'SELECT sum(x) FROM t' ); $b->close(); }
$a->query( 'SELECT count(*) FROM t' ); $a->close();
echo "end\n";
