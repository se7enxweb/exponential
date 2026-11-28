<?php
/**
 * @description Import the collections of a RavenDB database into the site's database or a data table connection
 * @alias exp:ravendb:import
 *
 * File containing the exp:ravendb:import command (bin/php/expravendbimport.php); guide:
 * doc/eng-us/features/6.0/key-value-imports.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expravendbimport extends Expcouchbaseimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-ravendb-import/1';

    protected function sourceOptions()
    {
        return array(
            'source' => 'The connection to read (datatable.ini [Connection_<id>] or Setup > Data tables, engine ravendb)',
            'server' => 'Without --source: the node (host, host:port; https://... for a secured server)',
            'port' => 'Without --source: the port (8080)',
            'database' => 'Without --source: the database',
            'cert' => 'A secured server: the client certificate (PEM file)',
            'cert-key' => 'A secured server: the key of the client certificate (PEM file; not needed when --cert holds it)',
            'ca' => 'The CA file of the server\'s certificate',
            'sample' => 'Documents a collection\'s columns are inferred from (500)',
        );
    }

    protected function description()
    {
        return "Import the collections of a RavenDB database into a database of this installation\n" .
               "Reads RavenDB's HTTP API (PHP's curl extension): every collection becomes a table, its documents are read page\n" .
               "by page; the fields of a sample are the columns, the document id is doc_id, nested values are JSON. A secured\n" .
               "server takes a client certificate (--cert, --cert-key). Without --apply it shows the plan.\n" .
               "\n" .
               "./console exp:ravendb:import --server=raven1:8080 --database=Northwind --list\n" .
               "./console exp:ravendb:import --server=https://a.raven.example.com --database=Shop --cert=/etc/exp/raven.pem --apply\n" .
               "./console exp:ravendb:import --source=northwind --tables=orders,companies --prefix=raven_ --apply\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $c = \expKeyValueReader::connection( $options, array( 'ravendb' ) );
        $http = new \expKeyValueHttp( $c['server'], (int)$c['port'], \expRavenDBReader::PORT, '', '', \expKeyValueReader::tlsSettings( $c, $options ) );
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expKeyValueReader::SAMPLE_SIZE;
        return new \expRavenDBReader( $http, $c['database'], $sample );
    }
}

}
?>
