<?php
/**
 * The second administrator of expContentLanguagePlacesConcurrencyTest, a process with connections of its own: adds
 * nor-NO on the place given in a transaction, says "added", waits until the server reports a connection that waits for
 * a lock on ezcontent_language, and commits.
 *
 * Reads one line of JSON from standard input: engine (mysql or postgresql), socket, host, port, user, password, database,
 * id. Without a socket and a host it stops: the default of this PHP may be another server.
 * Prints "added", then "waited" (another connection waited for the lock) or "nobody waited".
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
$o = json_decode( (string)fgets( STDIN ), true );
$mysql = $o['engine'] === 'mysql';
if ( $o['socket'] === '' && ( $o['host'] === '' || ( $mysql && $o['host'] === 'localhost' ) ) )
{
    fwrite( STDERR, "no host and no socket of the database given\n" );
    exit( 1 );
}
$connect = function () use ( $o, $mysql ) {
    if ( $mysql )
        return $o['socket'] !== '' ? new mysqli( 'localhost', $o['user'], $o['password'], $o['database'], 0, $o['socket'] )
                                   : new mysqli( $o['host'], $o['user'], $o['password'], $o['database'], (int)$o['port'] ?: 3306 );
    return pg_connect( 'host=' . ( $o['host'] !== '' ? $o['host'] : $o['socket'] ) . ' port=' . ( (int)$o['port'] ?: 5432 ) . " user={$o['user']} dbname={$o['database']}"
                       . ( $o['password'] !== '' ? " password={$o['password']}" : '' ), PGSQL_CONNECT_FORCE_NEW );
};
$run = function ( $connection, $sql ) use ( $mysql ) {
    $result = $mysql ? $connection->query( $sql ) : pg_query( $connection, $sql );
    if ( $result === false )
        exit( 1 );
    return $result;
};
$administrator = $connect();
$watcher = $connect();
$run( $administrator, 'BEGIN' );
$run( $administrator, "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( " . (int)$o['id'] . ", 'nor-NO', 'Norsk', 0 )" );
echo "added\n";
$waiting = $mysql
    ? "SELECT COUNT(*) FROM information_schema.processlist WHERE db = DATABASE() AND state LIKE 'Waiting for table%' AND info LIKE 'LOCK TABLES ezcontent_language%'"
    : "SELECT COUNT(*) FROM pg_locks WHERE NOT granted AND relation = 'ezcontent_language'::regclass";
$waited = false;
for ( $i = 0; $i < 400 && !$waited; $i++ )
{
    usleep( 50000 );
    $result = $run( $watcher, $waiting );
    $waited = (int)( $mysql ? $result->fetch_row()[0] : pg_fetch_result( $result, 0, 0 ) ) > 0;
}
$run( $administrator, 'COMMIT' );
echo $waited ? "waited\n" : "nobody waited\n";
