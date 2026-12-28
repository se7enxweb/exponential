<?php
try { require __DIR__ . '/languages_measure.php'; }
catch ( Throwable $e ) { echo get_class( $e ), ': ', substr( $e->getMessage(), 0, 1500 ), "\n", $e->getTraceAsString(), "\n"; exit( 1 ); }
