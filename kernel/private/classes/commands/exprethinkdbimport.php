<?php
/**
 * @description Import the tables of a RethinkDB database into the site's database or a data table connection
 * @alias exp:rethinkdb:import
 *
 * File containing the exp:rethinkdb:import command (bin/php/exprethinkdbimport.php); guide:
 * doc/eng-us/features/6.0/key-value-imports.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Exprethinkdbimport extends Expcouchbaseimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-rethinkdb-import/1';

    protected function sourceOptions()
    {
        return array(
            'source' => 'The connection to read (datatable.ini [Connection_<id>] or Setup > Data tables, engine rethinkdb)',
            'server' => 'Without --source: the server (host, host:port, tls://host:port)',
            'port' => 'Without --source: the driver port (28015)',
            'database' => 'Without --source: the database (test)',
            'user' => 'Without --source: the user (admin)',
            'secret' => 'Without --source: the password, as the name of a secret (Setup > Secrets) or env:VARIABLE',
            'tls' => 'Connect with TLS',
            'ca' => 'The CA file of the server\'s certificate',
            'sample' => 'Documents a table\'s columns are inferred from (500)',
        );
    }

    protected function description()
    {
        return "Import the tables of a RethinkDB database into a database of this installation\n" .
               "Speaks RethinkDB's driver protocol in plain PHP (SCRAM-SHA-256, no extension): every table becomes a table with\n" .
               "its primary key, the fields of a sample of its documents are the columns, the rows are read as a cursor. Times\n" .
               "become 'Y-m-d H:i:s' (UTC), binary data base64, nested values JSON. Without --apply it shows the plan.\n" .
               "\n" .
               "./console exp:rethinkdb:import --server=rethink1 --database=shop --list\n" .
               "./console exp:rethinkdb:import --server=rethink1 --database=shop --user=reader --secret=env:RETHINK_PASSWORD --apply\n" .
               "./console exp:rethinkdb:import --source=realtime --connection=archive --mode=replace --apply --format=json\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $c = \expKeyValueReader::connection( $options, array( 'rethinkdb' ) );
        $client = new \expRethinkDBClient( $c['server'], (int)$c['port'], $c['user'], $c['password'], \expKeyValueReader::tlsSettings( $c, $options ) );
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expKeyValueReader::SAMPLE_SIZE;
        return new \expRethinkDBReader( $client, $c['database'] !== '' ? $c['database'] : 'test', $sample );
    }
}

}
?>
