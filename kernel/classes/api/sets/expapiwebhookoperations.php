<?php
/**
 * The set webhooks (doc/eng-us/headless/webhooks-api.md): the webhooks of the installation (graphql.ini
 * [GraphQLWebhooks] end points, expGraphQLWebhooks) managed through the contract instead of the console only.
 *
 *   GET  /api/content/v1/webhooks/endpoints                 webhooksList         the end points with their state
 *   GET  /api/content/v1/webhooks/endpoints/{name}          webhooksGet          one end point
 *   GET  /api/content/v1/webhooks/deliveries                webhooksDeliveries   the delivery log, newest first
 *   POST /api/content/v1/webhooks/endpoints/{name}/test     webhooksTest         send a signed ping now
 *   GET  /api/content/v1/webhooks/event-kinds               webhooksEventKinds   every event kind an end point can ask for
 *
 * All for graphql/administrate, never for a public request. An answer never holds a secret: the end point's address
 * is given without its query and user part (a token there stays on the server), the signing secret only as whether it
 * is set.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiWebhookOperations implements expApiOperationProvider
{
    /** @var callable|null tests: function(): expGraphQLWebhooks instead of expGraphQLWebhooks::fromSettings() */
    public static $factory = null;

    public function set()
    {
        return 'webhooks';
    }

    public function description()
    {
        return 'The webhooks of the installation: end points and their state, the delivery log, test pings, the event kinds.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expGraphQLWebhooks' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $strings = array( 'type' => 'array', 'items' => $string );
        $int = array( 'type' => 'integer' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        return array(
            'WebhooksEndpoint' => array( 'type' => 'object',
                                         'required' => array( 'name', 'url', 'events', 'siteAccesses', 'classes', 'subtrees', 'payload', 'delivery', 'enabled',
                                                              'secretSet', 'problem', 'warnings', 'waiting', 'failed', 'lastResult', 'lastTime' ),
                                         'properties' => array(
                                             'name' => $string,
                                             'url' => array( 'type' => 'string', 'description' => 'Scheme, host and path; the query and user part are not shown.' ),
                                             'events' => $strings, 'siteAccesses' => $strings, 'classes' => $strings,
                                             'subtrees' => array( 'type' => 'array', 'items' => $int ),
                                             'payload' => array( 'type' => 'string', 'enum' => array( 'event', 'query' ) ),
                                             'delivery' => array( 'type' => 'string', 'enum' => array( 'outbox', 'queue' ) ),
                                             'enabled' => array( 'type' => 'boolean' ),
                                             'secretSet' => array( 'type' => 'boolean', 'description' => 'The signing secret is stored (Setup > Secrets); never the secret.' ),
                                             'problem' => $nullableString + array( 'description' => 'Why the end point gets nothing; null when it works.' ),
                                             'warnings' => $strings,
                                             'waiting' => $int, 'failed' => $int,
                                             'lastResult' => $nullableString, 'lastTime' => $nullableString,
                                         ) ),
            'WebhooksEndpoints' => array( 'type' => 'object', 'required' => array( 'items' ),
                                          'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/WebhooksEndpoint' ) ) ) ),
            'WebhooksDelivery' => array( 'type' => 'object',
                                         'required' => array( 'time', 'delivery', 'endpoint', 'event', 'eventId', 'objectId', 'attempt', 'status', 'ms', 'result', 'error' ),
                                         'properties' => array(
                                             'time' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                             'delivery' => array( 'type' => 'string', 'description' => 'The delivery id (X-Exponential-Delivery), the same on every attempt.' ),
                                             'endpoint' => $string, 'event' => $string, 'eventId' => $string, 'objectId' => $nullableInt,
                                             'attempt' => $int, 'status' => array( 'type' => 'integer', 'description' => 'The HTTP status of the receiver; 0 when none answered.' ),
                                             'ms' => $int,
                                             'result' => array( 'type' => 'string', 'enum' => array( 'sent', 'retry', 'gave-up' ) ),
                                             'error' => $nullableString,
                                         ) ),
            'WebhooksDeliveries' => array( 'type' => 'object', 'required' => array( 'items' ),
                                           'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/WebhooksDelivery' ) ) ) ),
            'WebhooksTestResult' => array( 'type' => 'object', 'required' => array( 'endpoint', 'sent', 'status', 'ms', 'error' ),
                                           'properties' => array( 'endpoint' => $string, 'sent' => array( 'type' => 'boolean' ), 'status' => $int, 'ms' => $int,
                                                                  'error' => $nullableString ) ),
            'WebhooksEventKind' => array( 'type' => 'object', 'required' => array( 'kind', 'origin', 'description' ),
                                          'properties' => array( 'kind' => $string,
                                                                 'origin' => array( 'type' => 'string', 'enum' => array( 'content', 'explicit', 'test', 'package' ) ),
                                                                 'description' => $string ) ),
            'WebhooksEventKinds' => array( 'type' => 'object', 'required' => array( 'items' ),
                                           'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/WebhooksEventKind' ) ) ) ),
        );
    }

    public function operations()
    {
        $policy = array( 'graphql', 'administrate' );
        $name = array( 'name' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_]{0,39}$' ) );
        return array(
            array( 'id' => 'webhooks.list', 'http' => array( 'GET', '/endpoints' ), 'summary' => 'The webhook end points with their state, waiting and failed deliveries.',
                   'input' => array( 'type' => 'object', 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksEndpoints' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'listEndpoints' ) ),
            array( 'id' => 'webhooks.get', 'http' => array( 'GET', '/endpoints/{name}' ), 'summary' => 'One webhook end point.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ), 'properties' => $name ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksEndpoint' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'get' ) ),
            array( 'id' => 'webhooks.deliveries', 'http' => array( 'GET', '/deliveries' ), 'summary' => 'The delivery log, newest first, by end point and result.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'endpoint' => $name['name'],
                       'result' => array( 'type' => 'string', 'enum' => array( 'sent', 'retry', 'gave-up' ) ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 500, 'default' => 50 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksDeliveries' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'deliveries' ) ),
            array( 'id' => 'webhooks.test', 'kind' => 'mutation', 'http' => array( 'POST', '/endpoints/{name}/test' ),
                   'summary' => 'Send a signed ping to an end point now and answer what the receiver said.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ), 'properties' => $name ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksTestResult' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'test' ) ),
            array( 'id' => 'webhooks.eventKinds', 'http' => array( 'GET', '/event-kinds' ), 'summary' => 'Every event kind an end point can ask for: content, explicit, test and package kinds.',
                   'input' => array( 'type' => 'object', 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksEventKinds' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'eventKinds' ) ),
        );
    }

    /**
     * @return expGraphQLWebhooks
     */
    protected static function webhooks()
    {
        return self::$factory !== null ? call_user_func( self::$factory ) : expGraphQLWebhooks::fromSettings();
    }

    public static function listEndpoints( array $input, expApiOperationCall $call )
    {
        $webhooks = self::webhooks();
        $stats = $webhooks->stats();
        $items = array();
        foreach ( $webhooks->all() as $name => $endpoint )
            $items[] = self::endpointAnswer( $endpoint, isset( $stats[$name] ) ? $stats[$name] : array(), self::secretSet( $endpoint ) );
        return array( 'items' => $items );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        $webhooks = self::webhooks();
        $all = $webhooks->all();
        if ( !isset( $all[$input['name']] ) )
            throw new expApiProblem( 404, 'There is no webhook ' . $input['name'] . '.' );
        $stats = $webhooks->stats();
        return self::endpointAnswer( $all[$input['name']], isset( $stats[$input['name']] ) ? $stats[$input['name']] : array(), self::secretSet( $all[$input['name']] ) );
    }

    public static function deliveries( array $input, expApiOperationCall $call )
    {
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 50;
        $lines = self::webhooks()->recent( 5000 );
        return array( 'items' => self::filterDeliveries( $lines, isset( $input['endpoint'] ) ? $input['endpoint'] : null,
                                                         isset( $input['result'] ) ? $input['result'] : null, $limit ) );
    }

    public static function test( array $input, expApiOperationCall $call )
    {
        $webhooks = self::webhooks();
        $all = $webhooks->all();
        if ( !isset( $all[$input['name']] ) )
            throw new expApiProblem( 404, 'There is no webhook ' . $input['name'] . '.' );
        $result = $webhooks->sendTest( $input['name'] );
        $error = isset( $result['error'] ) && $result['error'] !== '' ? (string)$result['error'] : null;
        return array( 'endpoint' => (string)$input['name'], 'sent' => $error === null, 'status' => (int)$result['status'], 'ms' => (int)$result['ms'], 'error' => $error );
    }

    public static function eventKinds( array $input, expApiOperationCall $call )
    {
        $packages = array();
        foreach ( expGraphQLEventKinds::forSiteAccess()->known() as $kind => $definition )
            $packages[(string)$kind] = is_array( $definition ) && isset( $definition['description'] ) ? (string)$definition['description'] : '';
        return array( 'items' => self::kindList( $packages ) );
    }

    // ------------------------------------------------------------------ pure

    /**
     * @param array $packages package kind => description
     * @return array[] WebhooksEventKind: content kinds, explicit kinds, the test ping, then the package kinds by name
     */
    public static function kindList( array $packages )
    {
        $items = array();
        foreach ( expGraphQLEvents::ALL as $kind )
            $items[] = array( 'kind' => $kind, 'origin' => 'content', 'description' => '' );
        foreach ( expGraphQLEvents::EXPLICIT as $kind )
            $items[] = array( 'kind' => $kind, 'origin' => 'explicit', 'description' => '' );
        $items[] = array( 'kind' => expGraphQLEvents::PING, 'origin' => 'test', 'description' => 'Sent by a test (webhooks.test, exp:graphql:webhooks --test).' );
        ksort( $packages, SORT_STRING );
        foreach ( $packages as $kind => $description )
            $items[] = array( 'kind' => (string)$kind, 'origin' => 'package', 'description' => (string)$description );
        return $items;
    }

    /**
     * @param string $url
     * @return string the address without a user part, query or fragment (they may carry a token)
     */
    public static function publicUrl( $url )
    {
        $parts = parse_url( (string)$url );
        if ( !is_array( $parts ) || !isset( $parts['scheme'], $parts['host'] ) )
            return '';
        return strtolower( $parts['scheme'] ) . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . (int)$parts['port'] : '' )
             . ( isset( $parts['path'] ) ? $parts['path'] : '' );
    }

    /**
     * @param array $endpoint expGraphQLWebhooks::endpoint()
     * @param array $stats waiting, failed, last (a log line or null)
     * @param bool $secretSet
     * @return array WebhooksEndpoint: never the secret, its name, the query user or the query
     */
    public static function endpointAnswer( array $endpoint, array $stats, $secretSet )
    {
        $last = isset( $stats['last'] ) && is_array( $stats['last'] ) ? $stats['last'] : null;
        return array(
            'name' => (string)$endpoint['name'], 'url' => self::publicUrl( $endpoint['url'] ),
            'events' => array_values( (array)$endpoint['events'] ), 'siteAccesses' => array_values( (array)$endpoint['siteAccesses'] ),
            'classes' => array_values( (array)$endpoint['classes'] ), 'subtrees' => array_values( array_map( 'intval', (array)$endpoint['subtrees'] ) ),
            'payload' => $endpoint['payload'] === 'query' ? 'query' : 'event', 'delivery' => $endpoint['delivery'] === 'queue' ? 'queue' : 'outbox',
            'enabled' => (bool)$endpoint['enabled'], 'secretSet' => (bool)$secretSet,
            'problem' => (string)$endpoint['problem'] !== '' ? (string)$endpoint['problem'] : null,
            'warnings' => array_values( array_map( 'strval', (array)$endpoint['warnings'] ) ),
            'waiting' => isset( $stats['waiting'] ) ? (int)$stats['waiting'] : 0, 'failed' => isset( $stats['failed'] ) ? (int)$stats['failed'] : 0,
            'lastResult' => $last !== null && isset( $last['result'] ) ? (string)$last['result'] : null,
            'lastTime' => $last !== null && isset( $last['time'] ) ? gmdate( 'c', (int)$last['time'] ) : null,
        );
    }

    /**
     * @param array[] $lines log lines, oldest first
     * @param string|null $endpoint
     * @param string|null $result
     * @param int $limit
     * @return array[] WebhooksDelivery, newest first
     */
    public static function filterDeliveries( array $lines, $endpoint, $result, $limit )
    {
        $items = array();
        foreach ( array_reverse( $lines ) as $line )
        {
            if ( !is_array( $line ) || ( $endpoint !== null && ( $line['endpoint'] ?? '' ) !== $endpoint ) || ( $result !== null && ( $line['result'] ?? '' ) !== $result ) )
                continue;
            $items[] = array( 'time' => gmdate( 'c', (int)( $line['time'] ?? 0 ) ), 'delivery' => (string)( $line['delivery'] ?? '' ),
                              'endpoint' => (string)( $line['endpoint'] ?? '' ), 'event' => (string)( $line['event'] ?? '' ),
                              'eventId' => (string)( $line['eventId'] ?? '' ), 'objectId' => isset( $line['objectId'] ) ? (int)$line['objectId'] : null,
                              'attempt' => (int)( $line['attempt'] ?? 0 ), 'status' => (int)( $line['status'] ?? 0 ), 'ms' => (int)( $line['ms'] ?? 0 ),
                              'result' => in_array( $line['result'] ?? '', array( 'sent', 'retry', 'gave-up' ), true ) ? $line['result'] : 'retry',
                              'error' => isset( $line['error'] ) && $line['error'] !== '' ? (string)$line['error'] : null );
            if ( count( $items ) >= $limit )
                break;
        }
        return $items;
    }

    /**
     * @param array $endpoint
     * @return bool the signing secret is stored
     */
    protected static function secretSet( array $endpoint )
    {
        if ( !class_exists( 'expSecrets' ) || !expSecrets::validName( (string)$endpoint['secret'] ) )
            return false;
        $secret = expSecrets::get( (string)$endpoint['secret'] );
        return $secret !== null && $secret !== '';
    }
}

?>
