<?php
/**
 * File containing the base of the graph database imports: exp:neo4j:import, exp:neptune:import,
 * exp:arangodb:import and exp:surrealdb:import; guide: doc/eng-us/features/6.0/graph-databases.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

/**
 * Imports the node labels and relationship types (collections, tables) of a graph database into the site's database or
 * a data table connection; the options, plan, report and exit codes are those of exp:couchbase:import.
 */
abstract class Expgraphimportbase extends Expcouchbaseimport
{
    /** The engine (neo4j, neptune, arangodb, surrealdb) */
    const ENGINE = '';

    /** The product's name */
    const PRODUCT = '';

    /** The driver class */
    const DRIVER = '';

    /** What a table of the source is, for the help */
    const UNITS = 'node labels and relationship types';

    /** The source's options of this command, with their help */
    protected function sourceOptions()
    {
        $class = static::DRIVER;
        return array(
            'source' => 'The data table connection to read (engine ' . static::ENGINE . ')',
            'server' => 'Without --source: the server (host, host:port; https://... for TLS)',
            'port' => 'Without --source: the port (' . $class::DEFAULT_PORT . ')',
            'database' => 'Without --source: the database',
            'user' => 'Without --source: the user',
            'secret' => 'Without --source: the password, as the name of a secret (Setup > Secrets) or env:VARIABLE',
            'sample' => 'Rows a table\'s columns are inferred from (500)',
        ) + $this->moreSourceOptions();
    }

    /** Options of one engine (the namespace of SurrealDB) */
    protected function moreSourceOptions()
    {
        return array();
    }

    protected function description()
    {
        $c = 'exp:' . static::ENGINE . ':import';
        return "Import the " . static::UNITS . " of a " . static::PRODUCT . " database into a database of this installation\n" .
               "Reads the graph over HTTP (PHP's curl extension), makes the tables in the site's database or in a data table\n" .
               "connection (--connection) and copies the rows page by page. Each node table has doc_id (the node's own id) and\n" .
               "the properties of a sample of its rows; each edge table also from_id and to_id. A table the " . static::PRODUCT . "\n" .
               "driver made keeps its columns, types and key. Without --apply it shows the plan and does nothing.\n" .
               "\n" .
               "./console $c --source=graph --list\n" .
               "./console $c --server=graph1 --database=" . ( static::ENGINE === 'neo4j' ? 'neo4j' : 'shop' ) . " --user=reader --secret=env:GRAPH_PASSWORD\n" .
               "./console $c --source=graph --tables=person,knows --prefix=g_ --apply\n" .
               "./console $c --source=graph --connection=archive --mode=replace --apply --format=json\n" .
               "\n" .
               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.";
    }

    protected function openReader( array $options )
    {
        $sample = isset( $options['sample'] ) && (int)$options['sample'] > 0 ? (int)$options['sample'] : \expGraphReader::SAMPLE_SIZE;
        $class = static::DRIVER;
        if ( !empty( $options['source'] ) )
        {
            $db = \expDataConnections::db( (string)$options['source'] );
            if ( !$db instanceof $class )
                throw new \RuntimeException( 'The source is no ' . static::PRODUCT . ' connection (engine ' . \expKernelTableSchema::type( $db ) . ')' );
            return new \expGraphReader( $db->store(), $db->DB, static::ENGINE, $sample );
        }
        if ( empty( $options['server'] ) || empty( $options['database'] ) )
            throw new \RuntimeException( 'Name the source: --source=<connection>, or --server and --database' );
        // the name of a secret of the kernel's store, or env:VARIABLE
        $password = !empty( $options['secret'] ) ? (string)\expSecrets::get( (string)$options['secret'] ) : '';
        $settings = $class::graphSettings( $this->engineSettings( $options ) );
        $port = isset( $options['port'] ) ? (int)$options['port'] : 0;
        $http = new \expGraphHttp( (string)$options['server'], $port, $class::DEFAULT_PORT, $class::DEFAULT_TLS_PORT,
                                   isset( $options['user'] ) ? (string)$options['user'] : '', $password, $settings );
        $store = $this->createStore( $http, $settings );
        return new \expGraphReader( $store, (string)$options['database'], static::ENGINE, $sample );
    }

    /** The settings the options give (the namespace of SurrealDB) */
    protected function engineSettings( array $options )
    {
        return array();
    }

    /**
     * @param \expGraphHttp $http
     * @param array $settings
     * @return \expGraphDocumentStore
     */
    abstract protected function createStore( \expGraphHttp $http, array $settings );
}

}
?>
