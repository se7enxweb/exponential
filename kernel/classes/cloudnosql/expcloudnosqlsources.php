<?php
/**
 * File containing the expCloudNoSQLSources class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The cloud document databases as import sources (doc/eng-us/features/6.0/cloud-nosql-import.md): a data table
 * connection of the engine dynamodb, firestore, datastore or cosmosdb, or the options of an import command, made into
 * the reader of that service.
 *
 *   engine     Server (default)                    Database                       User             Secret
 *   dynamodb   dynamodb.<region>.amazonaws.com     the region (eu-central-1)      access key id    secret access key
 *   firestore  firestore.googleapis.com            project or project/database    -                service account JSON key or token
 *   datastore  datastore.googleapis.com            project or project/namespace   -                service account JSON key or token
 *   cosmosdb   <account>.documents.azure.com       the database id                -                account key
 *
 * The secret is the NAME of a secret of the kernel's store (or env:VARIABLE), never the value; the value is read
 * when the reader is made and never written anywhere. TLS (https) unless the option tls (or ssl) is disabled; the
 * options ssl_ca and verify_tls (disabled for an emulator's self-signed certificate) as for the other connections.
 * These connections are import sources only: they open no database (expDataConnections::plan() says so).
 *
 * @since 6.0.15
 * @package kernel
 */
class expCloudNoSQLSources
{
    /**
     * The engines.
     *
     * @return array engine => label, command, database (what Database holds), user (whether User is used)
     */
    public static function engines()
    {
        return array(
            'dynamodb' => array( 'label' => 'Amazon DynamoDB', 'command' => 'exp:dynamodb:import', 'database' => 'the region', 'user' => true ),
            'firestore' => array( 'label' => 'Google Cloud Firestore', 'command' => 'exp:firestore:import', 'database' => 'project or project/database', 'user' => false ),
            'datastore' => array( 'label' => 'Google Cloud Datastore', 'command' => 'exp:datastore:import', 'database' => 'project or project/namespace', 'user' => false ),
            'cosmosdb' => array( 'label' => 'Azure Cosmos DB for NoSQL', 'command' => 'exp:cosmosdb:import', 'database' => 'the database id', 'user' => false ),
        );
    }

    /** Whether an engine is one of these */
    public static function isSource( $engine )
    {
        return isset( self::engines()[(string)$engine] );
    }

    /**
     * The default server of an engine (pure): '' when there is none (Cosmos DB names the account).
     *
     * @param string $engine
     * @param string $database
     * @return string
     */
    public static function defaultServer( $engine, $database )
    {
        switch ( $engine )
        {
            case 'dynamodb':
                return $database !== '' ? 'dynamodb.' . $database . '.amazonaws.com' : '';
            case 'firestore':
                return 'firestore.googleapis.com';
            case 'datastore':
                return 'datastore.googleapis.com';
        }
        return '';
    }

    /**
     * A connection descriptor from the options of an import command: --source names a data table connection, else
     * --server, --port, --database, --user and --secret.
     *
     * @param string $engine
     * @param array $options
     * @return array a descriptor (expDataConnections::normalize())
     * @throws RuntimeException
     */
    public static function descriptor( $engine, array $options )
    {
        if ( !empty( $options['source'] ) )
        {
            $c = expDataConnections::get( (string)$options['source'] );
            if ( $c === null )
                throw new RuntimeException( "There is no data table connection '{$options['source']}'" );
            if ( $c['engine'] !== $engine )
                throw new RuntimeException( "The source is no $engine connection (engine {$c['engine']})" );
            return $c;
        }
        $database = isset( $options['database'] ) ? trim( (string)$options['database'] ) : '';
        if ( $database === '' )
            throw new RuntimeException( 'Name the source: --source=<connection>, or --database (' . self::engines()[$engine]['database'] . ')' );
        $connection = array( 'identifier' => 'import_source', 'engine' => $engine, 'database' => $database, 'origin' => 'settings',
                             'server' => isset( $options['server'] ) ? (string)$options['server'] : '',
                             'port' => isset( $options['port'] ) ? (int)$options['port'] : 0,
                             'user' => isset( $options['user'] ) ? (string)$options['user'] : '',
                             'secret' => isset( $options['secret'] ) ? (string)$options['secret'] : '', 'options' => array() );
        // http://host:port names an emulator without TLS
        if ( preg_match( '#^(https?)://([^/]+)/?$#i', $connection['server'], $m ) )
        {
            $connection['server'] = $m[2];
            $connection['options']['tls'] = strtolower( $m[1] ) === 'https' ? 'enabled' : 'disabled';
        }
        if ( preg_match( '/^(.+):(\d+)$/', $connection['server'], $m ) && strpos( $m[1], ':' ) === false )
        {
            $connection['server'] = $m[1];
            $connection['port'] = (int)$m[2];
        }
        foreach ( array( 'tls' => 'tls', 'ssl-ca' => 'ssl_ca', 'verify-tls' => 'verify_tls' ) as $option => $key )
            if ( isset( $options[$option] ) && $options[$option] !== '' && $options[$option] !== false )
                $connection['options'][$key] = (string)$options[$option];
        return expDataConnections::normalize( $connection );
    }

    /**
     * The reader of a connection.
     *
     * @param array $c a descriptor (expDataConnections::normalize())
     * @param int $sampleSize
     * @param string|null $password the secret's value itself (a test before saving), instead of the secret
     * @param array $settings expCloudNoSQLHttp settings over the connection's (tests: transport)
     * @return expCloudNoSQLReader
     * @throws RuntimeException
     */
    public static function reader( array $c, $sampleSize = expCloudNoSQLReader::SAMPLE_SIZE, $password = null, array $settings = array() )
    {
        $c = expDataConnections::normalize( $c );
        $engine = $c['engine'];
        if ( !self::isSource( $engine ) )
            throw new RuntimeException( "The engine '$engine' is no cloud document database" );
        if ( !isset( $settings['transport'] ) && !expCloudNoSQLHttp::available() )
            throw new RuntimeException( self::engines()[$engine]['label'] . ' needs PHP\'s curl extension' );
        if ( $c['database'] === '' )
            throw new RuntimeException( 'Give the database: ' . self::engines()[$engine]['database'] );
        $server = $c['server'] !== '' ? $c['server'] : self::defaultServer( $engine, $c['database'] );
        if ( $server === '' )
            throw new RuntimeException( 'Give the server (the account: <account>.documents.azure.com)' );
        if ( !preg_match( '/^[A-Za-z0-9.:_\[\]-]{1,253}$/', $server ) )
            throw new RuntimeException( 'The server must be a host name or an address' );
        if ( !expDataConnections::hostAllowed( trim( $server, '[]' ) ) )
            throw new RuntimeException( 'The server is not in datatable.ini [ConnectionSettings] AllowedHosts[]' );
        $o = $c['options'];
        $off = array( '0', 'false', 'disabled', 'no', 'off', 'none' );
        $tlsSetting = isset( $o['tls'] ) ? $o['tls'] : ( isset( $o['ssl'] ) ? $o['ssl'] : 'enabled' );
        $tls = !in_array( strtolower( (string)$tlsSetting ), $off, true );
        $endpoint = expCloudNoSQLHttp::base( $server, $c['port'] && $c['port'] !== ( $tls ? 443 : 80 ) ? $c['port'] : 0, $tls );
        $settings += array( 'ConnectTimeout' => expDataConnections::connectTimeout(), 'RequestTimeout' => 60 );
        if ( !empty( $o['ssl_ca'] ) )
            $settings += array( 'TLSCAFile' => $o['ssl_ca'] );
        if ( isset( $o['verify_tls'] ) && in_array( strtolower( $o['verify_tls'] ), $off, true ) )
            $settings += array( 'TLSVerifyPeer' => 'disabled' );
        $http = new expCloudNoSQLHttp( $settings );
        $value = $password !== null ? (string)$password : ( $c['secret'] !== '' ? (string)expSecrets::get( $c['secret'] ) : '' );
        if ( $c['secret'] !== '' && $password === null && $value === '' )
            throw new RuntimeException( "The secret {$c['secret']} has no value (Setup > Secrets, or the environment variable)" );
        switch ( $engine )
        {
            case 'dynamodb':
                if ( $c['user'] === '' || $value === '' )
                    throw new RuntimeException( 'DynamoDB needs the access key id (User) and the secret access key (Secret); DynamoDB Local takes any' );
                return new expDynamoDBReader( $http, $endpoint, $c['database'], $c['user'], $value, '', $sampleSize );
            case 'firestore':
                list( $project, $database ) = expFirestoreReader::split( $c['database'] );
                return new expFirestoreReader( $http, $endpoint, $project, $database, new expGoogleAuth( $http, $value ), $sampleSize );
            case 'datastore':
                list( $project, $namespace ) = expDatastoreReader::split( $c['database'] );
                return new expDatastoreReader( $http, $endpoint, $project, $namespace, new expGoogleAuth( $http, $value ), $sampleSize );
            case 'cosmosdb':
                return new expCosmosDBReader( $http, $endpoint, $c['database'], $value, $sampleSize );
        }
        throw new RuntimeException( "The engine '$engine' is no cloud document database" );
    }

    /**
     * Tries a connection: lists its collections (expDataConnections::test()).
     *
     * @param array $c a descriptor
     * @param string|null $password
     * @return array ok, version, tables, error (secrets masked)
     */
    public static function test( array $c, $password = null )
    {
        $c = expDataConnections::normalize( $c );
        $result = array( 'ok' => false, 'version' => '', 'tables' => null, 'error' => '' );
        try
        {
            $reader = self::reader( $c, 1, $password );
            $result['version'] = $reader->format();
            $result['tables'] = count( $reader->tables() );
            $result['ok'] = true;
        }
        catch ( Throwable $e )
        {
            $result['error'] = expSecrets::mask( $e->getMessage(), $c['secret'] !== '' ? array( $c['secret'] ) : array(), $password !== null ? array( $password ) : array() );
        }
        return $result;
    }
}
?>
