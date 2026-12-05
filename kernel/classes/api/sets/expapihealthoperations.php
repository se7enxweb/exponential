<?php
/**
 * The set health (doc/eng-us/headless/health-and-status.md): the state of the installation for monitors and front
 * ends, on the contract.
 *
 *   GET /api/content/v1/health/live     healthLive     everybody: the PHP side answers (no database, no cache)
 *   GET /api/content/v1/health/ready    healthReady    everybody: database, var, cache and storage; the checks by
 *                                                      name only for users with setup/system_info
 *   GET /api/content/v1/health/status   healthStatus   setup/system_info: versions, hashes, extensions, the job
 *                                                      queue, webhooks, search engine, caches
 *
 * A monitor polls ready (200 with status ok, or 503 with the problem document unavailable); status is for an
 * operations dashboard. Never a path, a secret or a setting value.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiHealthOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'health';
    }

    public function description()
    {
        return 'Health and status of the installation, for monitors and dashboards.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $int = array( 'type' => 'integer' );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        $bool = array( 'type' => 'boolean' );
        return array(
            'HealthLive' => array( 'type' => 'object', 'required' => array( 'status', 'time' ),
                                   'properties' => array( 'status' => array( 'type' => 'string', 'enum' => array( 'ok' ) ),
                                                          'time' => array( 'type' => 'string', 'description' => 'The server time, ISO 8601.' ) ) ),
            'HealthCheck' => array( 'type' => 'object', 'required' => array( 'name', 'ok' ),
                                    'properties' => array( 'name' => $string, 'ok' => $bool,
                                                           'ms' => array( 'type' => array( 'number', 'null' ), 'description' => 'How long the check took.' ) ) ),
            'HealthReady' => array( 'type' => 'object', 'required' => array( 'status', 'checks' ),
                                    'properties' => array( 'status' => array( 'type' => 'string', 'enum' => array( 'ok', 'down' ) ),
                                                           'checks' => array( 'type' => 'array', 'description' => 'The checks by name; empty for a request without setup/system_info.',
                                                                              'items' => array( '$ref' => '#/components/schemas/HealthCheck' ) ) ) ),
            'HealthExtension' => array( 'type' => 'object', 'required' => array( 'name', 'version' ),
                                        'properties' => array( 'name' => $string, 'version' => $nullableString ) ),
            'HealthWebhook' => array( 'type' => 'object', 'required' => array( 'endpoint', 'waiting', 'failed' ),
                                      'properties' => array( 'endpoint' => $string, 'waiting' => $int, 'failed' => $int,
                                                             'lastResult' => $nullableString, 'lastTime' => $nullableInt ) ),
            'HealthStatus' => array( 'type' => 'object',
                                     'required' => array( 'status', 'kernel', 'php', 'siteaccess', 'api', 'hashes', 'extensions', 'queue', 'webhooks', 'search', 'checks' ),
                                     'properties' => array(
                                         'status' => array( 'type' => 'string', 'enum' => array( 'ok', 'down' ) ),
                                         'kernel' => $string, 'php' => $string, 'siteaccess' => $string,
                                         'api' => array( 'type' => 'object', 'required' => array( 'version', 'contentApi', 'graphql', 'sets' ),
                                                         'properties' => array( 'version' => $int, 'contentApi' => $bool, 'graphql' => $bool,
                                                                                'sets' => array( 'type' => 'array', 'items' => $string ) ) ),
                                         'hashes' => array( 'type' => 'object', 'required' => array( 'openapi', 'graphql', 'operations' ),
                                                            'properties' => array( 'openapi' => $nullableString, 'graphql' => $nullableString, 'operations' => $string ) ),
                                         'extensions' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/HealthExtension' ) ),
                                         'queue' => array( 'type' => 'object', 'required' => array( 'available' ),
                                                           'properties' => array( 'available' => $bool, 'installed' => array( 'type' => array( 'boolean', 'null' ) ),
                                                                                  'workers' => $nullableInt ) ),
                                         'webhooks' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/HealthWebhook' ) ),
                                         'search' => array( 'type' => 'object', 'required' => array( 'engine' ), 'properties' => array( 'engine' => $string ) ),
                                         'checks' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/HealthCheck' ) ),
                                     ) ),
        );
    }

    public function operations()
    {
        $none = array( 'type' => 'object', 'properties' => array() );
        return array(
            array( 'id' => 'health.live', 'http' => array( 'GET', '/live' ), 'summary' => 'Whether the site answers at all (no database).',
                   'input' => $none, 'output' => array( '$ref' => '#/components/schemas/HealthLive' ), 'policy' => 'public',
                   'handler' => array( __CLASS__, 'live' ) ),
            array( 'id' => 'health.ready', 'http' => array( 'GET', '/ready' ), 'summary' => 'Whether the site can serve: database, var, cache and storage.',
                   'description' => 'Answers 503 (unavailable) when a check fails. The checks are listed by name for users with setup/system_info only.',
                   'input' => $none, 'output' => array( '$ref' => '#/components/schemas/HealthReady' ), 'policy' => 'public',
                   'handler' => array( __CLASS__, 'ready' ) ),
            array( 'id' => 'health.status', 'http' => array( 'GET', '/status' ), 'summary' => 'Versions, contract hashes, extensions, job queue, webhooks and search engine.',
                   'input' => $none, 'output' => array( '$ref' => '#/components/schemas/HealthStatus' ), 'policy' => array( 'setup', 'system_info' ),
                   'internal' => true, 'handler' => array( __CLASS__, 'status' ) ),
        );
    }

    public static function live( array $input, expApiOperationCall $call )
    {
        return array( 'status' => 'ok', 'time' => gmdate( 'c' ) );
    }

    /**
     * @return array[] the checks: database, var, cache, storage
     */
    public static function checks()
    {
        $checks = array();
        $timed = function ( $name, callable $check ) use ( &$checks ) {
            $start = microtime( true );
            try
            {
                $ok = (bool)$check();
            }
            catch ( Throwable $e )
            {
                $ok = false;
            }
            $checks[] = array( 'name' => $name, 'ok' => $ok, 'ms' => round( ( microtime( true ) - $start ) * 1000, 1 ) );
        };
        $timed( 'database', function () {
            $db = eZDB::instance();
            return $db->isConnected() && is_array( $db->arrayQuery( 'SELECT 1 AS one' ) );
        } );
        $timed( 'var', function () { return is_writable( eZSys::varDirectory() ); } );
        $timed( 'cache', function () { return is_writable( eZSys::cacheDirectory() ); } );
        $timed( 'storage', function () { return is_writable( eZSys::storageDirectory() ); } );
        return $checks;
    }

    /**
     * @param eZUser $user
     * @return bool the user may see the details (setup/system_info)
     */
    protected static function detailed( eZUser $user )
    {
        $access = $user->hasAccessTo( 'setup', 'system_info' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    public static function ready( array $input, expApiOperationCall $call )
    {
        $checks = self::checks();
        $ok = true;
        foreach ( $checks as $check )
            $ok = $ok && $check['ok'];
        if ( !$ok )
            throw new expApiProblem( 503, 'The site cannot serve: a check failed.', 'unavailable',
                                     self::detailed( $call->user ) && !$call->public ? array( 'checks' => $checks ) : array() );
        return array( 'status' => 'ok', 'checks' => self::detailed( $call->user ) && !$call->public ? $checks : array() );
    }

    public static function status( array $input, expApiOperationCall $call )
    {
        $checks = self::checks();
        $ok = true;
        foreach ( $checks as $check )
            $ok = $ok && $check['ok'];
        $extensions = array();
        foreach ( eZExtension::activeExtensions() as $name )
        {
            $version = null;
            if ( method_exists( 'eZExtension', 'extensionInfo' ) )
            {
                $info = eZExtension::extensionInfo( $name );
                if ( is_array( $info ) && isset( $info['version'] ) && is_string( $info['version'] ) && $info['version'] !== '' )
                    $version = (string)$info['version'];
            }
            $extensions[] = array( 'name' => (string)$name, 'version' => $version );
        }
        $queue = array( 'available' => class_exists( 'expQueue' ), 'installed' => null, 'workers' => null );
        if ( class_exists( 'expQueueService' ) && method_exists( 'expQueueService', 'statusSummary' ) )
        {
            try
            {
                $summary = expQueueService::statusSummary();
                $queue['installed'] = !empty( $summary['installed'] );
                $queue['workers'] = isset( $summary['workers'] ) ? (int)$summary['workers'] : null;
            }
            catch ( Throwable $e )
            {
            }
        }
        $webhooks = array();
        if ( class_exists( 'expGraphQLWebhooks' ) && method_exists( 'expGraphQLWebhooks', 'fromSettings' ) )
        {
            try
            {
                foreach ( expGraphQLWebhooks::fromSettings()->stats() as $endpoint => $stats )
                {
                    if ( $endpoint === '' )
                        continue;
                    $last = isset( $stats['last'] ) && is_array( $stats['last'] ) ? $stats['last'] : array();
                    $webhooks[] = array( 'endpoint' => (string)$endpoint, 'waiting' => (int)$stats['waiting'], 'failed' => (int)$stats['failed'],
                                         'lastResult' => isset( $last['result'] ) ? (string)$last['result'] : null,
                                         'lastTime' => isset( $last['time'] ) ? (int)$last['time'] : null );
                }
            }
            catch ( Throwable $e )
            {
            }
        }
        $graphqlHash = null;
        if ( class_exists( 'expGraphQL' ) && expGraphQL::loadLibrary() )
        {
            try
            {
                $graphqlHash = expGraphQLSchemaBuilder::fromSettings()->schemaHash();
            }
            catch ( Throwable $e )
            {
            }
        }
        $operations = expApiOperationCatalogue::fromSettings();
        $engine = (string)eZINI::instance( 'site.ini' )->variable( 'SearchSettings', 'SearchEngine' );
        return array(
            'status' => $ok ? 'ok' : 'down',
            'kernel' => class_exists( 'eZPublishSDK' ) ? (string)eZPublishSDK::version() : '',
            'php' => PHP_VERSION,
            'siteaccess' => class_exists( 'expGraphQL' ) ? (string)expGraphQL::currentSiteAccess() : '',
            'api' => array( 'version' => expContentApi::VERSION, 'contentApi' => expContentApi::isEnabled(),
                            'graphql' => class_exists( 'expGraphQL' ) && expGraphQL::isEnabled(), 'sets' => array_keys( $operations->sets() ) ),
            'hashes' => array( 'openapi' => expContentApiOpenApi::fromSettings()->hash(), 'graphql' => $graphqlHash, 'operations' => $operations->hash() ),
            'extensions' => $extensions,
            'queue' => $queue,
            'webhooks' => $webhooks,
            'search' => array( 'engine' => $engine !== '' ? $engine : 'ezsearch' ),
            'checks' => $checks,
        );
    }
}

?>
