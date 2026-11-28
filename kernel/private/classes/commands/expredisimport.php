<?php
/**
 * @description Import the keys of a Redis database (hashes, JSON strings and documents) into the site's database or a data table connection
 * @alias exp:redis:import
 *
 * File containing the exp:redis:import command (bin/php/expredisimport.php); guide:
 * doc/eng-us/features/6.0/key-value-imports.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expredisimport extends Expcouchbaseimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-redis-import/1';

    /** The product read: redis or valkey */
    const PRODUCT = 'redis';

    protected function sourceOptions()
    {
        return array(
            'source' => 'The connection to read (datatable.ini [Connection_<id>] or Setup > Data tables, engine ' . static::PRODUCT . ')',
            'server' => 'Without --source: the server (host, host:port, ' . static::PRODUCT . '://host:port, rediss://host:port for TLS, unix:///path.sock)',
            'port' => 'Without --source: the port (6379)',
            'database' => 'Without --source: the logical database number (0)',
            'user' => 'Without --source: the ACL user (none: the default user)',
            'secret' => 'Without --source: the password, as the name of a secret (Setup > Secrets) or env:VARIABLE',
            'tls' => 'Connect with TLS',
            'ca' => 'The CA file of the server\'s certificate',
            'pattern' => 'Only the keys matching this SCAN pattern (*)',
            'separator' => 'What separates the segments of a key (:); empty: every key in one table, keys',
            'depth' => 'The segments of a key that name its table (1: user:1001 goes to user)',
            'sample' => 'Keys a table\'s columns are inferred from (500)',
        );
    }

    protected function description()
    {
        $p = static::PRODUCT;
        return "Import the keys of a " . ( $p === 'valkey' ? 'Valkey' : 'Redis' ) . " database into a database of this installation\n" .
               "Walks the keys with SCAN (never KEYS) over the Redis protocol (plain PHP, no extension), makes the tables in the\n" .
               "site's database or in a data table connection (--connection) and copies the records. A key's table is its first\n" .
               "segment (user:1001 -> user; --depth=2 for shop:order:17 -> shop_order). A hash's fields, a JSON string's or JSON\n" .
               "document's fields are the columns; a list, set, sorted set or stream is the column value as JSON. doc_id is the\n" .
               "key. Without --apply it shows the plan and writes nothing; it never writes to the source.\n" .
               "\n" .
               "./console exp:$p:import --server=10.0.0.7 --database=2 --list\n" .
               "./console exp:$p:import --server=10.0.0.7 --pattern='user:*' --secret=env:REDIS_PASSWORD\n" .
               "./console exp:$p:import --source=sessions_store --prefix=kv_ --apply\n" .
               "./console exp:$p:import --source=sessions_store --tables=user --connection=archive --mode=replace --apply --format=json\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $c = \expKeyValueReader::connection( $options, array( static::PRODUCT, static::PRODUCT === 'redis' ? 'valkey' : 'redis' ) );
        $settings = \expKeyValueReader::tlsSettings( $c, $options );
        $database = $c['database'] !== '' && ctype_digit( (string)$c['database'] ) ? (int)$c['database'] : 0;
        if ( $c['database'] !== '' && !ctype_digit( (string)$c['database'] ) )
            throw new \RuntimeException( "The database of a Redis connection is a number (0, 1 ...), not {$c['database']}" );
        $client = new \expRedisClient( $c['server'], (int)$c['port'], $c['user'], $c['password'], $database, $settings );
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expKeyValueReader::SAMPLE_SIZE;
        return new \expRedisReader( $client, isset( $options['pattern'] ) && $options['pattern'] !== '' ? (string)$options['pattern'] : '*',
                                    array_key_exists( 'separator', $options ) && $options['separator'] !== null && $options['separator'] !== false ? (string)$options['separator'] : ':',
                                    isset( $options['depth'] ) ? max( 1, (int)$options['depth'] ) : 1, $sample, static::PRODUCT );
    }
}

}
?>
