<?php
/**
 * @description Import the buckets of a Riak KV bucket type into the site's database or a data table connection
 * @alias exp:riak:import
 *
 * File containing the exp:riak:import command (bin/php/expriakimport.php); guide:
 * doc/eng-us/features/6.0/key-value-imports.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expriakimport extends Expcouchbaseimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-riak-import/1';

    protected function sourceOptions()
    {
        return array(
            'source' => 'The connection to read (datatable.ini [Connection_<id>] or Setup > Data tables, engine riak)',
            'server' => 'Without --source: the node (host, host:port; https://... for TLS)',
            'port' => 'Without --source: the HTTP port (8098)',
            'database' => 'Without --source: the bucket type (default)',
            'user' => 'Without --source: the user (Riak security, over https only)',
            'secret' => 'Without --source: the password, as the name of a secret (Setup > Secrets) or env:VARIABLE',
            'ca' => 'The CA file of the server\'s certificate',
            'buckets' => 'Only these buckets (a comma list); spares Riak the listing of every bucket',
            'sample' => 'Objects a bucket\'s columns are inferred from (500)',
        );
    }

    protected function description()
    {
        return "Import the buckets of a Riak KV bucket type into a database of this installation\n" .
               "Reads Riak's HTTP API (PHP's curl extension): every bucket becomes a table, every object a row; a JSON object's\n" .
               "fields are the columns, any other value is the column value; doc_id is the key. Listing buckets and keys walks\n" .
               "every key of the cluster: run it against a quiet node or name the buckets. Without --apply it shows the plan.\n" .
               "\n" .
               "./console exp:riak:import --server=riak1 --list\n" .
               "./console exp:riak:import --server=riak1 --database=default --buckets=users,orders --prefix=riak_\n" .
               "./console exp:riak:import --source=legacy_riak --apply\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $c = \expKeyValueReader::connection( $options, array( 'riak' ) );
        $http = new \expKeyValueHttp( $c['server'], (int)$c['port'], \expRiakReader::PORT, $c['user'], $c['password'], \expKeyValueReader::tlsSettings( $c, $options ) );
        $buckets = isset( $options['buckets'] ) && $options['buckets'] ? array_values( array_filter( array_map( 'trim', explode( ',', (string)$options['buckets'] ) ), 'strlen' ) ) : null;
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expKeyValueReader::SAMPLE_SIZE;
        return new \expRiakReader( $http, $c['database'] !== '' ? $c['database'] : 'default', $buckets, $sample );
    }
}

}
?>
