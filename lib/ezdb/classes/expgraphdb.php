<?php
/**
 * File containing the expGraphDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The drivers of the graph and multi-model databases (DatabaseImplementation neo4j, neptune, arangodb, surrealdb; a
 * data table connection's engine of the same name): tables as rows kept in the database's own form, the SQL
 * answered as the CouchDB driver answers it (expCouchDBDB), on an in-memory SQLite copy of the rows a statement
 * needs, the writes sent back with the revision they were read at.
 *
 * The CouchDB driver speaks CouchDB's HTTP API; here a store answers that API in the database's own language
 * (expGraphDocumentStore: Cypher for Neo4j and Neptune, AQL for ArangoDB, SurrealQL for SurrealDB). Everything
 * else is the CouchDB driver's: the definitions of the tables (rows of exp_couchdb_schema), the counters of new ids
 * (rows of exp_couchdb_sequence), the = conditions sent to the database, ScanLimit, the rollback by compensation.
 *
 * Settings: [<Engine>Settings] of site.ini (Neo4jSettings, NeptuneSettings, ArangoDBSettings, SurrealDBSettings), with
 * the names of [CouchDBSettings] and TLS; 'graph_transport' in the parameters replaces HTTP (tests).
 *
 * Not a site database: like the CouchDB driver, for data tables and as an import source.
 *
 * @since 6.0.15
 * @package lib
 */
abstract class expGraphDB extends expCouchDBDB
{
    /** The engine (the data table connection's, the alias of site.ini) */
    const ENGINE = '';

    /** The settings group of site.ini */
    const SETTINGS_GROUP = '';

    /** The port without and with TLS */
    const DEFAULT_PORT = 0;
    const DEFAULT_TLS_PORT = 0;

    /** @var expGraphDocumentStore */
    protected $Store;

    /**
     * @param array $parameters the eZDB parameters; <engine> => array( <setting> => value ) over site.ini;
     *                          'graph_transport' => a callable( $method, $path, $body, $headers ) (tests)
     * @throws eZDBNoConnectionException
     */
    public function __construct( $parameters )
    {
        $parameters = (array)$parameters;
        $settings = static::graphSettings( isset( $parameters[static::ENGINE] ) && is_array( $parameters[static::ENGINE] ) ? $parameters[static::ENGINE] : array() );
        if ( empty( $parameters['port'] ) )
            $parameters['port'] = $settings['TLS'] === 'enabled' ? static::DEFAULT_TLS_PORT : static::DEFAULT_PORT;
        $transport = isset( $parameters['graph_transport'] ) && is_callable( $parameters['graph_transport'] ) ? $parameters['graph_transport'] : null;
        if ( $transport === null && !expGraphHttp::available() )
        {
            $this->ErrorMessage = 'PHP has no curl extension: the ' . static::ENGINE . ' driver reaches its server through it';
            throw new eZDBNoConnectionException( isset( $parameters['server'] ) ? (string)$parameters['server'] : '', $this->ErrorMessage, eZDBInterface::ERROR_MISSING_EXTENSION );
        }
        $http = new expGraphHttp( isset( $parameters['server'] ) ? $parameters['server'] : '', $parameters['port'], static::DEFAULT_PORT, static::DEFAULT_TLS_PORT,
                                  isset( $parameters['user'] ) ? $parameters['user'] : '', isset( $parameters['password'] ) ? $parameters['password'] : '',
                                  $settings + ( $transport ? array( 'transport' => $transport ) : array() ) );
        $this->Store = static::createStore( $http, $settings );
        // the CouchDB driver, its API answered by the store
        $couch = array();
        foreach ( array_keys( expCouchDBDB::DEFAULT_SETTINGS ) as $name )
            $couch[$name] = $settings[$name];
        $parameters['couchdb'] = $couch;
        $parameters['couchdb_transport'] = $this->Store;
        parent::__construct( $parameters );
    }

    /**
     * The store of the database.
     *
     * @param expGraphHttp $http
     * @param array $settings
     * @return expGraphDocumentStore
     */
    abstract protected static function createStore( expGraphHttp $http, array $settings );

    /** The defaults of the settings group: those of [CouchDBSettings] and the engine's own */
    protected static function defaultSettings()
    {
        return expCouchDBDB::DEFAULT_SETTINGS;
    }

    /**
     * The effective settings: the defaults, the engine's group of site.ini, then $overrides.
     *
     * @param array $overrides
     * @return array
     */
    public static function graphSettings( array $overrides = array() )
    {
        $settings = static::defaultSettings();
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance();
            if ( $ini->hasGroup( static::SETTINGS_GROUP ) )
                foreach ( $ini->group( static::SETTINGS_GROUP ) as $name => $value )
                    if ( array_key_exists( $name, $settings ) && $value !== '' && $value !== null )
                        $settings[$name] = $value;
        }
        foreach ( $overrides as $name => $value )
            $settings[$name] = $value;
        return $settings;
    }

    /** @return expGraphDocumentStore */
    public function store()
    {
        return $this->Store;
    }

    function databaseName()
    {
        return static::ENGINE;
    }

    function databaseServerVersion()
    {
        $version = $this->Store->serverVersion();
        $version = $version === false ? '' : (string)$version;
        return array( 'string' => $version, 'values' => array_map( 'intval', explode( '.', preg_replace( '/[^0-9.].*$/', '', $version ) ) ), 'name' => $this->Store->product() );
    }

    function databaseClientVersion()
    {
        $curl = function_exists( 'curl_version' ) ? curl_version() : array( 'version' => '' );
        return array( 'string' => 'HTTP (curl ' . $curl['version'] . ')', 'values' => array() );
    }
}
?>
