<?php
/**
 * @description Import the kinds of Google Cloud Datastore (or Firestore in Datastore mode) into the site's database or a data table connection
 * @alias exp:datastore:import
 *
 * File containing the exp:datastore:import command (bin/php/expdatastoreimport.php); guide:
 * doc/eng-us/features/6.0/cloud-nosql-import.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expdatastoreimport extends Expcouchbaseimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-datastore-import/1';

    protected function sourceOptions()
    {
        return array(
            'source' => 'The data table connection to read (engine datastore)',
            'server' => 'Without --source: the endpoint (datastore.googleapis.com; http://host:port for the emulator)',
            'port' => 'Without --source: the port (443)',
            'database' => 'Without --source: the project, or project/namespace',
            'secret' => 'Without --source: a service account\'s JSON key or an access token, as the name of a secret (Setup > Secrets) or env:VARIABLE; none for the emulator',
            'tls' => 'Without --source: enabled (the default) or disabled (http)',
            'ssl-ca' => 'Without --source: the CA file of the server\'s certificate',
            'verify-tls' => 'Without --source: disabled for an emulator\'s self-signed certificate',
            'sample' => 'Documents a table\'s columns are inferred from (500)',
        );
    }

    protected function description()
    {
        return "Import the kinds of Google Cloud Datastore (or Firestore in Datastore mode) into a database of this installation\n" .
               "Reads the kinds of a namespace through Datastore's REST API (runQuery, PHP's curl extension; a service account's JSON\n" .
               "key signs the token request with openssl), makes the tables in the site's database or in a data table connection\n" .
               "(--connection), and copies the entities page by page. Every kind becomes a table: doc_id (the key's name or id) and\n" .
               "the properties of a sample of its entities; embedded entities and arrays become JSON text, keys their path. The\n" .
               "Datastore emulator works the same (--server=http://localhost:8081, no secret). Without --apply it shows the plan.\n" .
               "\n" .
               "./console exp:datastore:import --source=legacy_datastore --list\n" .
               "./console exp:datastore:import --database=my-project/shop --secret=datastore_reader --prefix=ds_\n" .
               "./console exp:datastore:import --server=http://localhost:8081 --database=demo-project --apply\n" .
               "./console exp:datastore:import --source=legacy_datastore --tables=order --connection=archive --mode=replace --apply --format=json\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expCloudNoSQLReader::SAMPLE_SIZE;
        $c = \expCloudNoSQLSources::descriptor( 'datastore', $options );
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
