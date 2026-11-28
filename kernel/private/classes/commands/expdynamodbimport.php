<?php
/**
 * @description Import the tables of an Amazon DynamoDB region into the site's database or a data table connection
 * @alias exp:dynamodb:import
 *
 * File containing the exp:dynamodb:import command (bin/php/expdynamodbimport.php); guide:
 * doc/eng-us/features/6.0/cloud-nosql-import.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expdynamodbimport extends Expcouchbaseimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-dynamodb-import/1';

    protected function sourceOptions()
    {
        return array(
            'source' => 'The data table connection to read (engine dynamodb)',
            'server' => 'Without --source: the endpoint (dynamodb.<region>.amazonaws.com; http://host:port for DynamoDB Local)',
            'port' => 'Without --source: the port (443)',
            'database' => 'Without --source: the region (eu-central-1)',
            'user' => 'Without --source: the access key id',
            'secret' => 'Without --source: the secret access key, as the name of a secret (Setup > Secrets) or env:VARIABLE',
            'tls' => 'Without --source: enabled (the default) or disabled (http)',
            'ssl-ca' => 'Without --source: the CA file of the server\'s certificate',
            'verify-tls' => 'Without --source: disabled for an emulator\'s self-signed certificate',
            'sample' => 'Documents a table\'s columns are inferred from (500)',
        );
    }

    protected function description()
    {
        return "Import the tables of an Amazon DynamoDB region into a database of this installation\n" .
               "Reads the tables through DynamoDB's HTTP API (requests signed with AWS Signature Version 4, PHP's curl extension; no\n" .
               "SDK), makes the tables in the site's database or in a data table connection (--connection), and copies the items\n" .
               "page by page (Scan). Every table of the region becomes a table; its partition and sort key are the primary key, the\n" .
               "other columns the attributes of a sample of its items. Maps, lists and sets become JSON text. DynamoDB Local works\n" .
               "the same (--server=http://localhost:8000, any keys). Without --apply it shows the plan.\n" .
               "\n" .
               "./console exp:dynamodb:import --source=shop_dynamo --list\n" .
               "./console exp:dynamodb:import --database=eu-central-1 --user=AKIA... --secret=env:AWS_SECRET_ACCESS_KEY --prefix=ddb_\n" .
               "./console exp:dynamodb:import --server=http://localhost:8000 --database=us-east-1 --user=local --secret=env:DDB_LOCAL_KEY --apply\n" .
               "./console exp:dynamodb:import --source=shop_dynamo --tables=orders --connection=archive --mode=replace --apply --format=json\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expCloudNoSQLReader::SAMPLE_SIZE;
        $c = \expCloudNoSQLSources::descriptor( 'dynamodb', $options );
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
