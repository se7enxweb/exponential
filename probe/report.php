<?php
$cdef = 'const char *duckdb_library_version(void);';
$a = FFI::cdef($cdef, '/tmp/a/libduckdb.so'); // 1.5.6
echo $a->duckdb_library_version(), "\n";
$b = FFI::cdef($cdef, '/tmp/b/libduckdb.so'); // 2.0.1: segmentation fault here
echo $b->duckdb_library_version(), "\n";
