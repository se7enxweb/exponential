<?php
// The reason of a failed decrypt() as the message of the assertions, and what a run of a tool did, in the log.
$dir = 'tests/tests/kernel/classes/encryption/';
$f = $dir . 'expEncryptionOpenPGPDriverTest.php';
$s = str_replace( "'openpgp', 'h' ) );\n        foreach", "'openpgp', 'h' ), 'REASON ' . self::\$driver->lastError() );\n        foreach", file_get_contents( $f ), $n );
file_put_contents( $f, $s );
echo "[probe] patched $n\n";
if ( in_array( 'trace', $argv, true ) )
{
    $f = 'kernel/classes/encryption/expencryptionprocess.php';
    $s = file_get_contents( $f );
    $s = str_replace( "public static function run( array \$command, \$stdin = '', array \$inputs = array(), ?array \$env = null, \$timeout = 60 )\n    {",
        "public static function run( array \$command, \$stdin = '', array \$inputs = array(), ?array \$env = null, \$timeout = 60 )\n    {\n"
      . "        \$t = microtime( true );\n        \$r = self::runInner( \$command, \$stdin, \$inputs, \$env, \$timeout );\n"
      . "        file_put_contents( getenv( 'RUNNER_TEMP' ) . '/trace.txt', json_encode( array( basename( \$command[0] ), end( \$command ) === '--decrypt' ? 'decrypt' : '', strlen( (string)\$stdin ), \$r['code'], strlen( \$r['stdout'] ), \$r['code'] || \$r['stdout'] === '' ? substr( \$r['stderr'], 0, 300 ) : strlen( \$r['stderr'] ), round( microtime( true ) - \$t, 3 ) ) ) . \"\\n\", FILE_APPEND );\n"
      . "        return \$r;\n    }\n\n    public static function runInner( array \$command, \$stdin = '', array \$inputs = array(), ?array \$env = null, \$timeout = 60 )\n    {", $s, $n );
    file_put_contents( $f, $s );
    echo "[probe] traced $n\n";
}
