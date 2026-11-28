<?php
/**
 * @description Import the containers of an Azure Cosmos DB for NoSQL database into the site's database or a data table connection
 * @alias exp:cosmosdb:import
 *
 * File containing the exp:cosmosdb:import command (bin/php/expcosmosdbimport.php); guide:
 * doc/eng-us/features/6.0/cloud-nosql-import.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expcosmosdbimport extends Expcouchbaseimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-cosmosdb-import/1';

    protected function sourceOptions()
    {
        return array(
            'source' => 'The data table connection to read (engine cosmosdb)',
            'server' => 'Without --source: the account (<account>.documents.azure.com[:port])',
            'port' => 'Without --source: the port (443)',
            'database' => 'Without --source: the database id',
            'secret' => 'Without --source: the account key, as the name of a secret (Setup > Secrets) or env:VARIABLE',
            'tls' => 'Without --source: enabled (the default) or disabled (http)',
            'ssl-ca' => 'Without --source: the CA file of the server\'s certificate',
            'verify-tls' => 'Without --source: disabled for an emulator\'s self-signed certificate',
            'sample' => 'Documents a table\'s columns are inferred from (500)',
        );
    }

    protected function description()
    {
        return "Import the containers of an Azure Cosmos DB for NoSQL database into a database of this installation\n" .
               "Reads the containers through Cosmos DB's REST API (the account key signs every request, PHP's curl extension),\n" .
               "makes the tables in the site's database or in a data table connection (--connection), and copies the documents\n" .
               "page by page (the read feed). Every container becomes a table: doc_id (the document's id), its partition key when it\n" .
               "is a top-level field, and the fields of a sample of its documents; objects and arrays become JSON text. The Cosmos DB\n" .
               "emulator works the same (--server=localhost:8081 --verify-tls=disabled, its well-known key). Without --apply it\n" .
               "shows the plan.\n" .
               "\n" .
               "./console exp:cosmosdb:import --source=orders_cosmos --list\n" .
               "./console exp:cosmosdb:import --server=myaccount.documents.azure.com --database=shop --secret=cosmos_shop_key --prefix=cos_\n" .
               "./console exp:cosmosdb:import --server=localhost:8081 --verify-tls=disabled --database=shop --secret=env:COSMOS_EMULATOR_KEY --apply\n" .
               "./console exp:cosmosdb:import --source=orders_cosmos --tables=orders --connection=archive --mode=replace --apply --format=json\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expCloudNoSQLReader::SAMPLE_SIZE;
        $c = \expCloudNoSQLSources::descriptor( 'cosmosdb', $options );
        try
        {
            $reader = \expCloudNoSQLSources::reader( $c, $sample );
            // the first request now: an unreachable service or a refused key fails here, with exit code 2
            $reader->tables();
            return $reader;
        }
        catch ( \Throwable $e )
        {
            throw new \RuntimeException( \expSecrets::mask( $e->getMessage(), $c['secret'] !== '' ? array( $c['secret'] ) : array() ) );
        }
    }
}

}
?>
