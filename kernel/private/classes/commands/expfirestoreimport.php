<?php
/**
 * @description Import the collections of a Google Cloud Firestore database into the site's database or a data table connection
 * @alias exp:firestore:import
 *
 * File containing the exp:firestore:import command (bin/php/expfirestoreimport.php); guide:
 * doc/eng-us/features/6.0/cloud-nosql-import.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expfirestoreimport extends Expcouchbaseimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-firestore-import/1';

    protected function sourceOptions()
    {
        return array(
            'source' => 'The data table connection to read (engine firestore)',
            'server' => 'Without --source: the endpoint (firestore.googleapis.com; http://host:port for the emulator)',
            'port' => 'Without --source: the port (443)',
            'database' => 'Without --source: the project, or project/database ((default) when none)',
            'secret' => 'Without --source: a service account\'s JSON key or an access token, as the name of a secret (Setup > Secrets) or env:VARIABLE; none for the emulator',
            'tls' => 'Without --source: enabled (the default) or disabled (http)',
            'ssl-ca' => 'Without --source: the CA file of the server\'s certificate',
            'verify-tls' => 'Without --source: disabled for an emulator\'s self-signed certificate',
            'sample' => 'Documents a table\'s columns are inferred from (500)',
        );
    }

    protected function description()
    {
        return "Import the collections of a Google Cloud Firestore database into a database of this installation\n" .
               "Reads the top-level collections through Firestore's REST API (PHP's curl extension; a service account's JSON key\n" .
               "signs the token request with openssl), makes the tables in the site's database or in a data table connection\n" .
               "(--connection), and copies the documents page by page. Every collection becomes a table: doc_id (the document's id)\n" .
               "and the fields of a sample of its documents; maps and arrays become JSON text, timestamps dates. Sub-collections are\n" .
               "not read. The Firestore emulator works the same (--server=http://localhost:8080, no secret). Without --apply it\n" .
               "shows the plan.\n" .
               "\n" .
               "./console exp:firestore:import --source=app_firestore --list\n" .
               "./console exp:firestore:import --database=my-project --secret=firestore_reader --prefix=fs_\n" .
               "./console exp:firestore:import --server=http://localhost:8080 --database=demo-project --apply\n" .
               "./console exp:firestore:import --source=app_firestore --tables=users --connection=archive --mode=replace --apply --format=json\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expCloudNoSQLReader::SAMPLE_SIZE;
        $c = \expCloudNoSQLSources::descriptor( 'firestore', $options );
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
