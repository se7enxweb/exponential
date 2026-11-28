<?php
/**
 * Stand-ins of the key-value and document stores for the DB-less tests of the import readers, and the server settings
 * of the live tests (EXP_TEST_REDIS_HOST, _PORT, _PASSWORD; EXP_TEST_VALKEY_HOST, _PORT; EXP_TEST_RIAK_HOST, _PORT;
 * EXP_TEST_RETHINKDB_HOST, _PORT, _USER, _PASSWORD; EXP_TEST_RAVENDB_URL).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expKeyValueTestKit
{
    /** Loads the readers from this checkout */
    public static function load()
    {
        $root = dirname( __DIR__, 5 );
        foreach ( array( 'kernel/classes/msaccess/expaccessreader.php', 'kernel/classes/couch/expcouchbasereader.php',
                         'kernel/classes/keyvalue/expkeyvaluereader.php', 'kernel/classes/keyvalue/expkeyvaluehttp.php',
                         'kernel/classes/keyvalue/expredisclient.php', 'kernel/classes/keyvalue/expredisreader.php',
                         'kernel/classes/keyvalue/expriakreader.php', 'kernel/classes/keyvalue/exprethinkdbclient.php',
                         'kernel/classes/keyvalue/exprethinkdbreader.php', 'kernel/classes/keyvalue/expravendbreader.php' ) as $file )
            require_once $root . '/' . $file;
    }

    /**
     * A live server's settings from the environment, or null.
     *
     * @param string $name REDIS, VALKEY, RIAK, RETHINKDB, RAVENDB
     * @return array|null host, port, user, password, url
     */
    public static function live( $name )
    {
        $host = getenv( "EXP_TEST_{$name}_HOST" );
        $url = getenv( "EXP_TEST_{$name}_URL" );
        if ( ( $host === false || $host === '' ) && ( $url === false || $url === '' ) )
            return null;
        $get = function ( $key ) use ( $name ) { $v = getenv( "EXP_TEST_{$name}_$key" ); return $v === false ? '' : (string)$v; };
        return array( 'host' => (string)$host, 'port' => (int)$get( 'PORT' ), 'user' => $get( 'USER' ), 'password' => $get( 'PASSWORD' ), 'url' => (string)$url );
    }
}

/**
 * An in-memory Redis for expRedisClient's transport: the commands the reader sends.
 */
class expRedisFake
{
    /** @var array key => array( type, value ) */
    public $keys = array();

    /** @var array[] the commands received */
    public $log = array();

    public function __invoke( array $command )
    {
        $this->log[] = $command;
        $name = strtoupper( $command[0] );
        $key = isset( $command[1] ) ? $command[1] : '';
        $entry = isset( $this->keys[$key] ) ? $this->keys[$key] : null;
        switch ( $name )
        {
            case 'PING':
                return 'PONG';
            case 'INFO':
                return "# Server\r\nredis_version:7.2.4\r\nserver_name:valkey\r\nvalkey_version:8.0.1\r\n";
            case 'SCAN':
                $cursor = (int)$command[1];
                $pattern = $command[3];
                $count = (int)$command[5];
                $all = array_keys( $this->keys );
                $page = array_slice( $all, $cursor, 3 );
                $next = $cursor + 3 >= count( $all ) ? 0 : $cursor + 3;
                return array( (string)$next, array_values( array_filter( $page, function ( $k ) use ( $pattern ) { return fnmatch( $pattern, $k ); } ) ) );
            case 'TYPE':
                return $entry ? $entry[0] : 'none';
        }
        if ( $entry === null )
            return null;
        list( $type, $value ) = $entry;
        switch ( $name )
        {
            case 'GET':
                return $type === 'string' ? $value : new expRedisError( 'WRONGTYPE' );
            case 'HGETALL':
                $flat = array();
                foreach ( $value as $f => $v )
                {
                    $flat[] = (string)$f;
                    $flat[] = (string)$v;
                }
                return $flat;
            case 'LRANGE':
            case 'SMEMBERS':
                return array_map( 'strval', $value );
            case 'ZRANGE':
                $flat = array();
                foreach ( $value as $m => $s )
                {
                    $flat[] = (string)$m;
                    $flat[] = (string)$s;
                }
                return $flat;
            case 'JSON.GET':
                return json_encode( array( $value ) );
            case 'XRANGE':
                return $value;
        }
        return new expRedisError( "ERR unknown command '$name'" );
    }
}
?>
