<?php
// realpath() of a file behind a link whose target has a short name: once and again
$base = sys_get_temp_dir() . '/link-probe-' . getmypid();
mkdir( "$base/target", 0700, true );
file_put_contents( "$base/target/a.txt", 'a' );
symlink( "$base/target", "$base/link" );
$once = realpath( "$base/link/a.txt" );
echo "[probe] temp   ", sys_get_temp_dir(), "\n[probe] once   ", var_export( $once, true ), "\n[probe] twice  ", var_export( realpath( (string)$once ), true ),
     "\n[probe] direct ", var_export( realpath( "$base/target/a.txt" ), true ), "\n";
