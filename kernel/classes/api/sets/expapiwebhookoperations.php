<?php
/**
 * The set webhooks (doc/eng-us/headless/webhooks-api.md): the webhooks of the installation (graphql.ini
 * [GraphQLWebhooks] end points and the rows of exp_webhook_endpoint, expGraphQLWebhooks) managed through the contract
 * instead of the console only. webhooks.create makes a row (graphql.ini only while the table does not exist yet); an
 * end point of graphql.ini is read-only here (webhooks.update and webhooks.delete answer 409 ini_endpoint), test and
 * rotate work on both, as the signing secret is in the secret store either way.
 *
 *   GET  /api/content/v1/webhooks/endpoints                 webhooksList         the end points with their state
 *   GET  /api/content/v1/webhooks/endpoints/{name}          webhooksGet          one end point
 *   GET  /api/content/v1/webhooks/deliveries                webhooksDeliveries   the delivery log, newest first
 *   POST /api/content/v1/webhooks/endpoints/{name}/test     webhooksTest         send a signed ping now
 *   GET  /api/content/v1/webhooks/event-kinds               webhooksEventKinds   every event kind an end point can ask for
 *   POST   /api/content/v1/webhooks/endpoints                    webhooksCreate        a new end point; its signing secret shown this once
 *   PATCH  /api/content/v1/webhooks/endpoints/{name}             webhooksUpdate        change an end point (address, events, filters, delivery, on/off)
 *   DELETE /api/content/v1/webhooks/endpoints/{name}             webhooksDelete        remove an end point and its own signing secret
 *   POST   /api/content/v1/webhooks/endpoints/{name}/secret      webhooksSecretRotate  a new signing secret, shown this once; with
 *                                                                                       graceSeconds the old one signs too until then
 *   POST   /api/content/v1/webhooks/deliveries/replay            webhooksReplay        send a delivery again, or those of a time range
 *
 * The reads for webhook/read, the test and the changes for webhook/manage (graphql/administrate keeps both: the upgrade
 * path of expGraphQLWebhooks::mayRead(), mayManage()), never for a public request; the changes with a key of the scope
 * webhooks. They run the
 * code of Setup > GraphQL (expGraphQLWebhooks::save(), removeEndpoint(); a rotation through rotate(), which stores the
 * new secret as rotateSecret() does and keeps the old one for a grace period). An answer never holds a
 * stored secret: the end point's address is given without its query and user part (a token there stays on the
 * server), the signing secret only as whether it is set; a new secret is answered once, by the call that made it.
 * Events meant for one recipient (kinds declared with recipient) are refused as an end point's events: they never go
 * to a webhook, and a replay never sends one either.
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
                                                              'secretSet', 'problem', 'warnings', 'waiting', 'failed', 'lastResult', 'lastTime', 'source', 'readOnly' ),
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
                                             'source' => array( 'type' => 'string', 'enum' => array( 'ini', 'table' ),
                                                                'description' => 'ini: set in graphql.ini; table: kept in the database (exp_webhook_endpoint).' ),
                                             'readOnly' => array( 'type' => 'boolean',
                                                                  'description' => 'An end point of graphql.ini: webhooks.update and webhooks.delete refuse it (ini_endpoint); exp:graphql:webhooks --import moves it into the table.' ),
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
            'WebhooksSaved' => array( 'type' => 'object', 'required' => array( 'endpoint', 'secret' ),
                                      'properties' => array( 'endpoint' => array( '$ref' => '#/components/schemas/WebhooksEndpoint' ),
                                                             'secret' => $nullableString + array( 'description' => 'A new signing secret, shown this once and never again; null when the stored secret stays.' ) ) ),
            'WebhooksDeleted' => array( 'type' => 'object', 'required' => array( 'name', 'deleted' ),
                                        'properties' => array( 'name' => $string, 'deleted' => array( 'type' => 'boolean' ) ) ),
            'WebhooksSecret' => array( 'type' => 'object', 'required' => array( 'name', 'secret', 'graceUntil' ),
                                       'properties' => array( 'name' => $string, 'secret' => array( 'type' => 'string', 'description' => 'The new signing secret, shown this once and never again.' ),
                                                              'graceUntil' => $nullableString + array( 'description' => 'ISO 8601: until then every delivery is signed with the old secret too (two sha256= values); null: the old secret is gone now.' ) ) ),
            'WebhooksReplayed' => array( 'type' => 'object', 'required' => array( 'delivery', 'endpoint', 'queued', 'reason' ),
                                         'properties' => array( 'delivery' => $string, 'endpoint' => $nullableString, 'queued' => array( 'type' => 'boolean' ),
                                                                'reason' => $nullableString + array( 'description' => 'Why it was not queued, null when it was: pending (still waiting in the outbox), not_found, endpoint_gone, event_gone (no longer in the event journal, or a test ping), recipient_only, not_wanted (the end point no longer asks for it), not_written.' ) ) ),
            'WebhooksReplay' => array( 'type' => 'object', 'required' => array( 'items', 'more' ),
                                       'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/WebhooksReplayed' ) ),
                                                              'more' => array( 'type' => 'boolean', 'description' => 'The time range held more than 100 deliveries: replay the rest with a later from.' ) ) ),
            'WebhooksEventKinds' => array( 'type' => 'object', 'required' => array( 'items' ),
                                           'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/WebhooksEventKind' ) ) ) ),
        );
    }

    public function operations()
    {
        // webhook/read for the reads, webhook/manage for the rest; graphql/administrate keeps both (the upgrade path):
        // expGraphQLWebhooks::mayRead(), mayManage(), also used by Setup > GraphQL
        $policy = 'user';
        $mayRead = array( 'expGraphQLWebhooks', 'mayRead' );
        $mayManage = array( 'expGraphQLWebhooks', 'mayManage' );
        $name = array( 'name' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_]{0,39}$' ) );
        $strings = function ( $pattern, $description ) {
            return array( 'type' => 'array', 'maxItems' => 50, 'uniqueItems' => true, 'items' => array( 'type' => 'string', 'pattern' => $pattern ), 'description' => $description );
        };
        $fields = array(
            'url' => array( 'type' => 'string', 'minLength' => 8, 'maxLength' => 2000, 'description' => 'http:// or https:// with a host, no user or password.' ),
            'events' => $strings( '^[a-z][a-z0-9_.*-]{0,99}$', 'The events it wants (webhooks.eventKinds); none: every content event.' ),
            'siteAccesses' => $strings( '^[a-zA-Z0-9_-]{1,64}$', 'Only events of these siteaccesses; none: all.' ),
            'classes' => $strings( '^[a-z0-9_]{1,100}$', 'Only events of these class identifiers; none: all but the excluded ones.' ),
            'subtrees' => array( 'type' => 'array', 'maxItems' => 50, 'uniqueItems' => true, 'items' => array( 'type' => 'integer', 'minimum' => 1 ),
                                 'description' => 'Only events below these node ids.' ),
            'delivery' => array( 'type' => 'string', 'enum' => array( 'outbox', 'queue' ) ),
            'enabled' => array( 'type' => 'boolean' ),
        );
        $problems = array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'exists', 'ini_endpoint' ),
                           422 => array( 'invalid', 'recipient_only' ), 500 => array( 'not_written', 'secret_not_stored' ) );
        $only = function ( array $codes ) use ( $problems ) {
            return array_intersect_key( $problems, array_flip( $codes ) );
        };
        return array(
            array( 'id' => 'webhooks.list', 'http' => array( 'GET', '/endpoints' ), 'summary' => 'The webhook end points with their state, waiting and failed deliveries.',
                   'input' => array( 'type' => 'object', 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksEndpoints' ), 'policy' => $policy, 'access' => $mayRead, 'internal' => true, 'handler' => array( __CLASS__, 'listEndpoints' ) ),
            array( 'id' => 'webhooks.get', 'http' => array( 'GET', '/endpoints/{name}' ), 'summary' => 'One webhook end point.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ), 'properties' => $name ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksEndpoint' ), 'policy' => $policy, 'access' => $mayRead, 'internal' => true, 'handler' => array( __CLASS__, 'get' ) ),
            array( 'id' => 'webhooks.deliveries', 'http' => array( 'GET', '/deliveries' ), 'summary' => 'The delivery log, newest first, by end point and result.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'endpoint' => $name['name'],
                       'result' => array( 'type' => 'string', 'enum' => array( 'sent', 'retry', 'gave-up' ) ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 500, 'default' => 50 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksDeliveries' ), 'policy' => $policy, 'access' => $mayRead, 'internal' => true, 'handler' => array( __CLASS__, 'deliveries' ) ),
            array( 'id' => 'webhooks.test', 'kind' => 'mutation', 'http' => array( 'POST', '/endpoints/{name}/test' ),
                   'summary' => 'Send a signed ping to an end point now and answer what the receiver said.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ), 'properties' => $name ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksTestResult' ), 'policy' => $policy, 'access' => $mayManage, 'internal' => true, 'handler' => array( __CLASS__, 'test' ) ),
            array( 'id' => 'webhooks.eventKinds', 'http' => array( 'GET', '/event-kinds' ), 'summary' => 'Every event kind an end point can ask for: content, explicit, test and package kinds.',
                   'input' => array( 'type' => 'object', 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksEventKinds' ), 'policy' => $policy, 'access' => $mayRead, 'internal' => true, 'handler' => array( __CLASS__, 'eventKinds' ) ),
            array( 'id' => 'webhooks.create', 'kind' => 'mutation', 'http' => array( 'POST', '/endpoints' ),
                   'summary' => 'Adds an end point, kept in the database, as Setup > GraphQL does; its signing secret is made, kept in the secret store and answered this once, never again.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name', 'url' ), 'properties' => $name + $fields ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksSaved' ), 'policy' => $policy, 'access' => $mayManage, 'internal' => true, 'scope' => 'webhooks',
                   'problems' => $only( array( 403, 409, 422, 500 ) ), 'handler' => array( __CLASS__, 'create' ) ),
            array( 'id' => 'webhooks.update', 'kind' => 'mutation', 'http' => array( 'PATCH', '/endpoints/{name}' ),
                   'summary' => 'Changes an end point: what is named is replaced, the rest stays; the signing secret stays (webhooks.secret.rotate replaces it).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ), 'properties' => $name + $fields ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksSaved' ), 'policy' => $policy, 'access' => $mayManage, 'internal' => true, 'scope' => 'webhooks',
                   'problems' => $only( array( 403, 404, 409, 422, 500 ) ), 'handler' => array( __CLASS__, 'update' ) ),
            array( 'id' => 'webhooks.delete', 'kind' => 'mutation', 'http' => array( 'DELETE', '/endpoints/{name}' ),
                   'summary' => 'Removes an end point and its own signing secret; deliveries still waiting for it are given up at the next run.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ), 'properties' => $name ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksDeleted' ), 'policy' => $policy, 'access' => $mayManage, 'internal' => true, 'scope' => 'webhooks',
                   'problems' => $only( array( 403, 404, 409, 500 ) ), 'handler' => array( __CLASS__, 'delete' ) ),
            array( 'id' => 'webhooks.secret.rotate', 'kind' => 'mutation', 'http' => array( 'POST', '/endpoints/{name}/secret' ),
                   'summary' => 'Replaces the signing secret of an end point with a new one, answered this once; every delivery from now on is signed with it.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ), 'properties' => $name + array(
                       'graceSeconds' => array( 'type' => 'integer', 'minimum' => 0, 'maximum' => expGraphQLWebhooks::GRACE_MAX, 'default' => 0,
                                                'description' => 'Seconds the old secret keeps signing beside the new one (at most 7 days); 0: it is gone at once.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksSecret' ), 'policy' => $policy, 'access' => $mayManage, 'internal' => true, 'scope' => 'webhooks',
                   'problems' => $only( array( 403, 404, 422, 500 ) ), 'handler' => array( __CLASS__, 'rotate' ) ),
            array( 'id' => 'webhooks.replay', 'kind' => 'mutation', 'http' => array( 'POST', '/deliveries/replay' ),
                   'summary' => 'Sends a delivery again with its own delivery id (receivers de-duplicate by it), or the deliveries of an end point in a time range; never an event for one recipient.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'delivery' => array( 'type' => 'string', 'pattern' => '^\\d{10,20}-[0-9a-f]{8}$', 'description' => 'One delivery (X-Exponential-Delivery).' ),
                       'endpoint' => $name['name'] + array( 'description' => 'With from and to: the deliveries of this end point.' ),
                       'from' => array( 'type' => 'string', 'format' => 'date-time', 'description' => 'ISO 8601, inclusive.' ),
                       'to' => array( 'type' => 'string', 'format' => 'date-time', 'description' => 'ISO 8601, inclusive; at most 7 days after from.' ),
                       'result' => array( 'type' => 'string', 'enum' => array( 'gave-up', 'sent', 'any' ), 'default' => 'gave-up',
                                          'description' => 'Which deliveries of the range, by their last attempt.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/WebhooksReplay' ), 'policy' => $policy, 'access' => $mayManage, 'internal' => true, 'scope' => 'webhooks',
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 422 => array( 'invalid' ) ),
                   'handler' => array( __CLASS__, 'replay' ) ),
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

    // ------------------------------------------------------------------ changes (the code of Setup > GraphQL)

    /**
     * The settings of an end point (expGraphQLWebhooks::addChanges()) from the input over the current ones (pure). The
     * signing secret's name, the payload and a persisted query stay as they are: the API never sets them.
     *
     * @param array $input url, events, siteAccesses, classes, subtrees, delivery, enabled
     * @param array|null $current expGraphQLWebhooks::endpoint(), null for a new one
     * @return array
     */
    public static function settingsOf( array $input, $current = null )
    {
        $settings = $current === null
            ? array( 'Payload' => 'event' )
            : array( 'URL' => $current['url'], 'Events' => $current['events'], 'SiteAccessList' => $current['siteAccesses'], 'ClassList' => $current['classes'],
                     'SubtreeList' => $current['subtrees'], 'Secret' => $current['secret'], 'Payload' => $current['payload'], 'Query' => $current['query'],
                     'QueryUser' => $current['user'], 'Delivery' => $current['delivery'] );
        foreach ( array( 'url' => 'URL', 'events' => 'Events', 'siteAccesses' => 'SiteAccessList', 'classes' => 'ClassList', 'subtrees' => 'SubtreeList',
                         'delivery' => 'Delivery' ) as $key => $setting )
        {
            if ( array_key_exists( $key, $input ) )
                $settings[$setting] = $input[$key];
        }
        if ( array_key_exists( 'enabled', $input ) )
            $settings['Enabled'] = $input['enabled'] ? 'enabled' : 'disabled';
        else if ( $current !== null && !$current['enabled'] )
            $settings['Enabled'] = 'disabled';
        return $settings;
    }

    /**
     * The events of a list that are for one recipient only (package kinds declared with recipient): never a webhook's.
     * A namespace (notification.*) is not refused: its recipient kinds are left out when the events are sent.
     *
     * @param string[] $events
     * @return string[]
     */
    protected static function recipientOnly( array $events )
    {
        $kinds = expGraphQLEventKinds::forSiteAccess();
        $named = array();
        foreach ( $events as $event )
        {
            $definition = expGraphQLEvents::isPackageKind( (string)$event ) ? $kinds->definition( (string)$event ) : null;
            if ( is_array( $definition ) && !empty( $definition['recipient'] ) )
                $named[] = (string)$event;
        }
        return $named;
    }

    /**
     * Checks what the console checks of an end point's filters, then saves it through expGraphQLWebhooks::save().
     *
     * @return array WebhooksSaved
     */
    protected static function saveEndpoint( $name, array $settings )
    {
        $recipient = self::recipientOnly( (array)( isset( $settings['Events'] ) ? $settings['Events'] : array() ) );
        if ( $recipient )
            throw new expApiProblem( 422, 'These events are for one recipient and never go to a webhook: ' . implode( ', ', $recipient ) . '.', 'recipient_only' );
        if ( isset( $settings['SiteAccessList'] ) && $settings['SiteAccessList'] )
        {
            $unknown = array_diff( (array)$settings['SiteAccessList'], expIniEditor::knownSiteAccesses() );
            if ( $unknown )
                throw new expApiProblem( 422, 'There is no siteaccess ' . implode( ', ', $unknown ) . '.' );
        }
        try
        {
            $saved = expGraphQLWebhooks::save( $name, $settings );
        }
        catch ( expGraphQLError $e )
        {
            throw new expApiProblem( 422, 'The end point would not work: ' . $e->getMessage() . '.' );
        }
        if ( $saved['state'] === 'not_written' )
            throw new expApiProblem( 500, 'The settings could not be written: ' . $saved['error'], 'not_written' );
        if ( $saved['state'] === 'secret_not_stored' )
            throw new expApiProblem( 500, 'The end point is saved, but its signing secret could not be stored (Setup > Secrets); webhooks.secret.rotate makes one.',
                                     'secret_not_stored' );
        // the end point as saved (the graphql.ini read in this request is the one before the change)
        $endpoint = $saved['endpoint'];
        $stats = self::webhooks()->stats();
        return array( 'endpoint' => self::endpointAnswer( $endpoint, isset( $stats[$name] ) ? $stats[$name] : array(), self::secretSet( $endpoint ) ),
                      'secret' => $saved['state'] === 'new' ? (string)$saved['secret'] : null );
    }

    public static function create( array $input, expApiOperationCall $call )
    {
        $name = (string)$input['name'];
        if ( isset( self::webhooks()->all()[$name] ) )
            throw new expApiProblem( 409, 'There is a webhook ' . $name . ' already: change it with webhooks.update.', 'exists' );
        return self::saveEndpoint( $name, self::settingsOf( $input ) );
    }

    /**
     * Refuses a change of an end point of graphql.ini: it is read-only for the API.
     *
     * @param array $endpoint
     * @throws expApiProblem 409 ini_endpoint
     */
    protected static function refuseIni( array $endpoint )
    {
        if ( ( isset( $endpoint['source'] ) ? $endpoint['source'] : 'ini' ) !== 'table' )
            throw new expApiProblem( 409, 'The webhook ' . $endpoint['name'] . ' is set in graphql.ini and read-only here: change it in the settings, or move it into the '
                                          . 'database with ./console exp:graphql:webhooks --import=' . $endpoint['name'] . ' --apply.', 'ini_endpoint' );
    }

    public static function update( array $input, expApiOperationCall $call )
    {
        $name = (string)$input['name'];
        $all = self::webhooks()->all();
        if ( !isset( $all[$name] ) )
            throw new expApiProblem( 404, 'There is no webhook ' . $name . '.' );
        self::refuseIni( $all[$name] );
        return self::saveEndpoint( $name, self::settingsOf( $input, $all[$name] ) );
    }

    public static function delete( array $input, expApiOperationCall $call )
    {
        $name = (string)$input['name'];
        $all = self::webhooks()->all();
        if ( !isset( $all[$name] ) )
            throw new expApiProblem( 404, 'There is no webhook ' . $name . '.' );
        self::refuseIni( $all[$name] );
        $webhooks = self::webhooks();
        $all = $webhooks->all();
        $error = expGraphQLWebhooks::removeEndpoint( $all[$name] );
        if ( $error !== null )
            throw new expApiProblem( 500, 'The settings could not be written: ' . $error, 'not_written' );
        // the previous secret of a rotation still in its grace period goes with it
        $webhooks->forgetRotation( $name );
        return array( 'name' => $name, 'deleted' => true );
    }

    public static function rotate( array $input, expApiOperationCall $call )
    {
        $name = (string)$input['name'];
        $refusal = self::webhooks()->rotateRefusal( $name );
        if ( $refusal !== null )
            throw new expApiProblem( $refusal[0], $refusal[1] );
        $rotated = self::webhooks()->rotate( $name, isset( $input['graceSeconds'] ) ? (int)$input['graceSeconds'] : 0 );
        if ( $rotated === null )
            throw new expApiProblem( 500, 'The new signing secret could not be stored (Setup > Secrets).', 'secret_not_stored' );
        return array( 'name' => $name, 'secret' => $rotated['secret'],
                      'graceUntil' => $rotated['graceUntil'] !== null ? gmdate( 'Y-m-d\TH:i:s\Z', (int)$rotated['graceUntil'] ) : null );
    }

    public static function replay( array $input, expApiOperationCall $call )
    {
        $webhooks = self::webhooks();
        if ( isset( $input['delivery'] ) )
        {
            if ( isset( $input['endpoint'] ) || isset( $input['from'] ) || isset( $input['to'] ) )
                throw new expApiProblem( 422, 'Name one delivery, or an end point with from and to; not both.', 'invalid' );
            $one = $webhooks->replay( (string)$input['delivery'] );
            if ( $one['reason'] === 'not_found' )
                throw new expApiProblem( 404, 'There is no delivery ' . $input['delivery'] . ' in the outbox, the failed deliveries or the log.' );
            return array( 'items' => array( $one ), 'more' => false );
        }
        if ( !isset( $input['endpoint'], $input['from'], $input['to'] ) )
            throw new expApiProblem( 422, 'Name one delivery, or an end point with from and to.', 'invalid' );
        $from = strtotime( (string)$input['from'] );
        $to = strtotime( (string)$input['to'] );
        $rangeProblem = expGraphQLWebhooks::replayRangeProblem( $from, $to );
        if ( $rangeProblem !== null )
            throw new expApiProblem( 422, $rangeProblem, 'invalid' );
        if ( !isset( $webhooks->all()[(string)$input['endpoint']] ) )
            throw new expApiProblem( 404, 'There is no webhook ' . $input['endpoint'] . '.' );
        return $webhooks->replayRange( (string)$input['endpoint'], $from, $to, isset( $input['result'] ) ? (string)$input['result'] : 'gave-up' );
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
            'source' => ( isset( $endpoint['source'] ) ? $endpoint['source'] : 'ini' ) === 'table' ? 'table' : 'ini',
            'readOnly' => ( isset( $endpoint['source'] ) ? $endpoint['source'] : 'ini' ) !== 'table',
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
