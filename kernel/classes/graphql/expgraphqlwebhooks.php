<?php
/**
 * The outgoing webhooks of the GraphQL API (doc/eng-us/features/6.0/graphql.md, "Webhooks"): every event of the
 * journal (expGraphQLEvents) an end point asks for is POSTed to it, signed, from the cronjob part graphqlwebhooks
 * (and ./console exp:graphql:webhooks --deliver), never from the request that changed the content.
 *
 * The end points are settings (graphql.ini, written to settings/override by exp:graphql:webhooks --add and by Setup >
 * GraphQL):
 *
 *   [GraphQLWebhooks]
 *   EndpointList[]=shop
 *
 *   [GraphQLWebhook_shop]
 *   URL=https://shop.example.com/hooks/exponential
 *   Events[]=publish                 (empty: every core event; package kinds and namespaces such as newsletter.* only
 *                                     when named)
 *   SiteAccessList[]=eng             (content below the root node of these siteaccesses, in their languages; empty: all)
 *   ClassList[]=article              (empty: every class)
 *   SubtreeList[]=2                  (empty: the whole tree)
 *   Secret=graphql.webhook.shop      (the NAME of the signing secret in the secret store, or env:VARIABLE)
 *   Payload=event                    (event: the event and its ids; query: the answer of a persisted query)
 *
 * The signing secret is never in a settings file: it is kept in the kernel's secret store (expSecrets, Setup > Secrets),
 * encrypted, under the name Secret names; exp:graphql:webhooks --add makes one and shows it once.
 *
 * End points can also be rows of the table exp_webhook_endpoint (expGraphQLWebhookEndpoint), with the same fields: the
 * set webhooks of the API and Setup > GraphQL create new end points there (save()), the settings ones stay read-only
 * for the API, and exp:graphql:webhooks --import moves the ones of settings/override into the table. When both have an
 * end point of a name, the settings one is used and the row is listed as shadowed (shadowed()). Without the table (an
 * installation before the upgrade step 6.0.15-webhook-endpoint-table) save() writes settings/override as before.
 *
 * A request: POST, Content-Type application/json, the body
 *
 *   {"data":{"contentEvent":{"id":"…","event":"publish","time":"2026-10-30T09:15:02.120Z","objectId":57,…}},
 *    "extensions":{"webhook":"shop","delivery":"…","attempt":1}}
 *
 * and the headers X-Exponential-Webhook, X-Exponential-Event, X-Exponential-Event-Id, X-Exponential-Delivery,
 * X-Exponential-Timestamp (epoch seconds) and X-Exponential-Signature: sha256=<hex HMAC-SHA-256(secret,
 * timestamp + "." + body)>. A receiver checks the signature and refuses a timestamp more than 300 seconds away (verify()).
 * After a rotation with a grace period (rotate()) and until it ends, the header carries two signatures, the new secret's
 * first: "sha256=<new>, sha256=<previous>"; a receiver accepts the request when one of them matches its secret, so it
 * can switch to the new secret at any time within the period. A delivery can be sent again (replay()): a failed one
 * from failed/, a delivered one rebuilt from the journal while the journal keeps its event, always with its own
 * delivery id, so a receiver that de-duplicates by it sees the same delivery.
 * A 2xx answer delivers it; anything else is tried again after RetryBackoff seconds, doubled each time up to MaxBackoff,
 * at most MaxAttempts times; then the delivery is kept in failed/. Every attempt is a line of the delivery log. A
 * delivery keeps its id over its retries: receivers de-duplicate by it (delivery is at least once).
 *
 * Files under var/<site>/graphql/webhooks/: cursor.json (where in the journal the next run reads), outbox/ (the
 * deliveries waiting), failed/ (given up), deliveries.jsonl (the log).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLWebhooks
{
    /** The name of an end point. */
    const NAME_PATTERN = '/^[a-z][a-z0-9_]{0,39}$/';

    /** The scope of the signing secrets in the secret store. */
    const SECRET_SCOPE = 'graphql';

    /** The schema of the body's extensions, and of exp:graphql:webhooks --format=json. */
    const SCHEMA = 'exp-graphql-webhook/1';

    /** The classes an end point without ClassList[] hears nothing of, when the settings do not say: the user accounts. */
    const DEFAULT_EXCLUDED_CLASSES = array( 'user', 'user_group' );

    /** The seconds a receiver accepts a timestamp (verify()). */
    const TOLERANCE = 300;

    /** @var string var/<site>/graphql/webhooks */
    protected $dir;

    /** @var expGraphQLEvents */
    protected $journal;

    /** @var array[] name => endpoint (endpoints()) */
    protected $endpoints;

    /** @var array delivery settings: Timeout, MaxAttempts, RetryBackoff, MaxBackoff, BatchSize, LogMaxBytes */
    protected $settings;

    /** @var callable|null function( string $url, string $body, string[] $headers, int $timeout ): array( status, error ) */
    public $transport = null;

    /** @var callable|null function( string $secretName ): ?string (null: the secret store) */
    public $secretReader = null;

    /** @var callable|null function( string $secretName, ?string $value ): bool, stands in for expSecrets::set() and remove() (tests) */
    public $secretWriter = null;

    /** The longest grace period of a rotation: 7 days */
    const GRACE_MAX = 604800;

    /** The most deliveries one replay of a time range queues */
    const REPLAY_MAX = 100;

    /** @var int the longest time range a replay takes (seconds: 7 days) */
    const REPLAY_RANGE_MAX = 604800;

    /** @var callable|null function( string $siteAccess ): array( rootNodeIds, languages ) (null: the siteaccess's settings) */
    public $siteAccessScope = null;

    /** @var callable|null function( array $endpoint, array $event ): array the answer of the persisted query (Payload=query) */
    public $queryRunner = null;

    /** @var int|null a fixed time (tests) */
    public $now = null;

    /** @var callable|null function( string $type, array $payload, array $options ): object, stands in for expQueue::enqueue() (tests) */
    public $enqueue = null;

    /** The job type of a delivery by the job queue (settings/expqueue.ini [JobType_graphql.webhook]). */
    const JOB_TYPE = 'graphql.webhook';

    /** @var array siteaccess => scope, asked once per run */
    protected $scopes = array();

    /**
     * @param string $dir
     * @param expGraphQLEvents $journal
     * @param array[] $endpoints of endpoints()
     * @param array $settings
     */
    public function __construct( $dir, expGraphQLEvents $journal, array $endpoints, array $settings = array() )
    {
        $this->dir = rtrim( (string)$dir, '/' );
        $this->journal = $journal;
        $this->endpoints = $endpoints;
        // ExcludedClasses: the classes an end point without ClassList[] hears nothing of (graphql.ini [GraphQLSettings]
        // ExcludedClassList[]: the user accounts and groups, whose names are persons' names, and the settings classes)
        $this->settings = $settings + array( 'Timeout' => 10, 'MaxAttempts' => 8, 'RetryBackoff' => 30, 'MaxBackoff' => 3600, 'BatchSize' => 200,
                                             'LogMaxBytes' => 1048576, 'ExcludedClasses' => self::DEFAULT_EXCLUDED_CLASSES );
    }

    /**
     * The webhooks of the installation (graphql.ini of the current siteaccess, settings/override included).
     *
     * @return self
     */
    public static function fromSettings()
    {
        $ini = eZINI::instance( 'graphql.ini' );
        $settings = array();
        foreach ( array( 'Timeout', 'MaxAttempts', 'RetryBackoff', 'MaxBackoff', 'BatchSize' ) as $name )
        {
            if ( $ini->hasVariable( 'GraphQLWebhooks', $name ) && (int)$ini->variable( 'GraphQLWebhooks', $name ) > 0 )
                $settings[$name] = (int)$ini->variable( 'GraphQLWebhooks', $name );
        }
        if ( $ini->hasVariable( 'GraphQLWebhooks', 'LogMaxBytes' ) && expGraphQLEvents::bytes( $ini->variable( 'GraphQLWebhooks', 'LogMaxBytes' ) ) > 0 )
            $settings['LogMaxBytes'] = expGraphQLEvents::bytes( $ini->variable( 'GraphQLWebhooks', 'LogMaxBytes' ) );
        if ( $ini->hasVariable( 'GraphQLSettings', 'ExcludedClassList' ) )
            $settings['ExcludedClasses'] = array_values( array_filter( array_map( 'trim', (array)$ini->variable( 'GraphQLSettings', 'ExcludedClassList' ) ), 'strlen' ) );
        return new self( eZSys::varDirectory() . '/graphql/webhooks', expGraphQLEvents::fromSettings(), self::endpoints( $ini ) + self::tableEndpoints( $ini ), $settings );
    }

    /**
     * The end points of the table exp_webhook_endpoint that no end point of graphql.ini of the same name shadows.
     *
     * @param eZINI|null $ini null: graphql.ini of the current siteaccess
     * @return array[] name => endpoint() with source 'table'
     */
    public static function tableEndpoints( $ini = null )
    {
        $names = self::configuredNames( $ini );
        $list = array();
        foreach ( expGraphQLWebhookEndpoint::fetchList() as $row )
        {
            $name = (string)$row->attribute( 'name' );
            if ( preg_match( self::NAME_PATTERN, $name ) && !in_array( $name, $names, true ) )
                $list[$name] = self::endpoint( $name, $row->toSettings() );
        }
        return $list;
    }

    /**
     * The rows of the table whose name graphql.ini has too: they are not used while the settings one is there.
     *
     * @param eZINI|null $ini
     * @return string[] names
     */
    public static function shadowed( $ini = null )
    {
        $names = self::configuredNames( $ini );
        $shadowed = array();
        foreach ( expGraphQLWebhookEndpoint::fetchList() as $row )
            if ( in_array( (string)$row->attribute( 'name' ), $names, true ) )
                $shadowed[] = (string)$row->attribute( 'name' );
        return $shadowed;
    }

    /**
     * Whether the installation has any end point, in graphql.ini or in the table (the cronjob part and the event
     * listener do nothing without one).
     *
     * @return bool
     */
    public static function hasEndpoints()
    {
        if ( self::configuredNames() )
            return true;
        if ( !expGraphQLWebhookEndpoint::tableExists() )
            return false;
        try
        {
            return (int)expGraphQLWebhookEndpoint::count( expGraphQLWebhookEndpoint::definition() ) > 0;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * @param eZINI|null $ini null: graphql.ini of the current siteaccess
     * @return string[] the names of EndpointList[]
     */
    public static function configuredNames( $ini = null )
    {
        if ( $ini === null )
            $ini = eZINI::instance( 'graphql.ini' );
        if ( !$ini->hasVariable( 'GraphQLWebhooks', 'EndpointList' ) )
            return array();
        $names = array();
        foreach ( (array)$ini->variable( 'GraphQLWebhooks', 'EndpointList' ) as $name )
        {
            $name = trim( (string)$name );
            if ( preg_match( self::NAME_PATTERN, $name ) )
                $names[] = $name;
        }
        return array_values( array_unique( $names ) );
    }

    /**
     * The end points of a graphql.ini.
     *
     * @param eZINI $ini
     * @return array[] name => name, url, events, siteAccesses, classes, subtrees, secret, payload, query, user, enabled,
     *                 problem ('' when it can be used), warnings (package kinds not registered here)
     */
    public static function endpoints( $ini )
    {
        $list = array();
        foreach ( self::configuredNames( $ini ) as $name )
        {
            $block = 'GraphQLWebhook_' . $name;
            $get = function ( $variable, $default ) use ( $ini, $block ) {
                return $ini->hasVariable( $block, $variable ) ? $ini->variable( $block, $variable ) : $default;
            };
            $list[$name] = self::endpoint( $name, array(
                'URL' => $get( 'URL', '' ), 'Events' => $get( 'Events', array() ), 'SiteAccessList' => $get( 'SiteAccessList', array() ),
                'ClassList' => $get( 'ClassList', array() ), 'SubtreeList' => $get( 'SubtreeList', array() ), 'Secret' => $get( 'Secret', '' ),
                'Payload' => $get( 'Payload', 'event' ), 'Query' => $get( 'Query', '' ), 'QueryUser' => $get( 'QueryUser', '' ),
                'Enabled' => $get( 'Enabled', 'enabled' ) ) );
        }
        return $list;
    }

    /**
     * An end point from its settings, checked.
     *
     * @param string $name
     * @param array $settings URL, Events, SiteAccessList, ClassList, SubtreeList, Secret, Payload, Query, QueryUser, Enabled
     * @return array
     */
    public static function endpoint( $name, array $settings )
    {
        $list = function ( $value ) {
            return array_values( array_unique( array_filter( array_map( 'trim', array_map( 'strval', (array)$value ) ), 'strlen' ) ) );
        };
        $endpoint = array(
            'name' => (string)$name,
            'url' => trim( (string)( isset( $settings['URL'] ) ? $settings['URL'] : '' ) ),
            'events' => $list( isset( $settings['Events'] ) ? $settings['Events'] : array() ),
            'siteAccesses' => $list( isset( $settings['SiteAccessList'] ) ? $settings['SiteAccessList'] : array() ),
            'classes' => $list( isset( $settings['ClassList'] ) ? $settings['ClassList'] : array() ),
            'subtrees' => array_map( 'intval', $list( isset( $settings['SubtreeList'] ) ? $settings['SubtreeList'] : array() ) ),
            'secret' => trim( (string)( isset( $settings['Secret'] ) ? $settings['Secret'] : '' ) ),
            'payload' => trim( (string)( isset( $settings['Payload'] ) ? $settings['Payload'] : 'event' ) ) ?: 'event',
            'query' => trim( (string)( isset( $settings['Query'] ) ? $settings['Query'] : '' ) ),
            'user' => trim( (string)( isset( $settings['QueryUser'] ) ? $settings['QueryUser'] : '' ) ),
            'enabled' => ( isset( $settings['Enabled'] ) ? (string)$settings['Enabled'] : 'enabled' ) !== 'disabled',
            // queue: each delivery is a job of the job queue (expqueue) while it is active, else the outbox
            'delivery' => ( isset( $settings['Delivery'] ) ? trim( (string)$settings['Delivery'] ) : '' ) === 'queue' ? 'queue' : 'outbox',
            // ini: a block of graphql.ini (read-only for the API); table: a row of exp_webhook_endpoint
            'source' => ( isset( $settings['Source'] ) ? (string)$settings['Source'] : '' ) === 'table' ? 'table' : 'ini',
        );
        if ( $endpoint['secret'] === '' )
            $endpoint['secret'] = self::defaultSecretName( $name );
        $endpoint['problem'] = self::problem( $endpoint );
        $endpoint['warnings'] = $endpoint['problem'] === '' ? self::warnings( $endpoint ) : array();
        return $endpoint;
    }

    /**
     * Whether a text may stand in an end point's events: a core kind, a package kind, or a namespace of package
     * kinds (newsletter.*).
     *
     * @param string $event
     * @return bool
     */
    public static function isEventName( $event )
    {
        return expGraphQLEvents::isEvent( $event ) || expGraphQLEvents::isPackageKind( $event ) || expGraphQLEvents::isNamespacePattern( $event );
    }

    /**
     * The package kinds and namespaces an end point names that no schema extension of this siteaccess registers. The
     * journal is written by every siteaccess, so the end point stays in use and gets such events when they come.
     *
     * @param array $endpoint
     * @return string[]
     */
    public static function warnings( array $endpoint )
    {
        $named = array_values( array_filter( $endpoint['events'], function ( $event ) { return !expGraphQLEvents::isEvent( $event ); } ) );
        if ( !$named )
            return array();
        $kinds = expGraphQLEventKinds::forSiteAccess();
        $warnings = array();
        foreach ( $named as $event )
        {
            if ( expGraphQLEvents::isPackageKind( $event ) )
                $known = $kinds->definition( $event ) !== null;
            else
            {
                $known = false;
                foreach ( array_keys( $kinds->known() ) as $kind )
                    $known = $known || expGraphQLEvents::inNamespace( $kind, $event );
            }
            if ( !$known )
                $warnings[] = "event $event: no schema extension of this siteaccess registers it; its events are sent when another siteaccess writes them";
        }
        return $warnings;
    }

    /**
     * Whether an end point's events ask for an event's kind: none named means the core kinds (never a package kind:
     * those are asked for by name or namespace).
     *
     * @param string[] $events
     * @param string $kind
     * @return bool
     */
    public static function asksFor( array $events, $kind )
    {
        $kind = (string)$kind;
        if ( !$events )
            return in_array( $kind, expGraphQLEvents::ALL, true );
        foreach ( $events as $event )
        {
            if ( $event === $kind || expGraphQLEvents::inNamespace( $kind, $event ) )
                return true;
        }
        return false;
    }

    /**
     * @param array $endpoint
     * @return string why the end point cannot be used ('' when it can)
     */
    public static function problem( array $endpoint )
    {
        if ( !preg_match( self::NAME_PATTERN, $endpoint['name'] ) )
            return 'the name must be lower case letters, digits and _, starting with a letter';
        $urlProblem = self::urlProblem( $endpoint['url'] );
        if ( $urlProblem !== '' )
            return $urlProblem;
        foreach ( $endpoint['events'] as $event )
        {
            if ( !self::isEventName( $event ) )
                return "unknown event $event (" . implode( ', ', array_merge( expGraphQLEvents::ALL, expGraphQLEvents::EXPLICIT ) ) . ', or a package kind such as newsletter.subscription.confirmed or newsletter.*)';
        }
        if ( $endpoint['payload'] !== 'event' && $endpoint['payload'] !== 'query' )
            return 'Payload must be event or query';
        if ( $endpoint['payload'] === 'query' && $endpoint['query'] === '' )
            return 'Payload=query needs Query, the name or SHA-256 of a persisted query';
        if ( !class_exists( 'expSecrets' ) || !expSecrets::validName( $endpoint['secret'] ) )
            return 'Secret must name a secret of the secret store, or env:VARIABLE';
        return '';
    }

    /**
     * @param string $url
     * @return string why it cannot be an end point ('' when it can): http or https, a host, no user or password in it
     */
    public static function urlProblem( $url )
    {
        $url = (string)$url;
        if ( $url === '' )
            return 'no URL';
        $parts = parse_url( $url );
        if ( !is_array( $parts ) || empty( $parts['host'] ) || !isset( $parts['scheme'] ) || !in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) )
            return 'the URL must be http:// or https:// with a host';
        if ( isset( $parts['user'] ) || isset( $parts['pass'] ) )
            return 'the URL must not carry a user or a password (the signature proves who sends)';
        return '';
    }

    /**
     * @param string $name
     * @return string graphql.webhook.<name>
     */
    public static function defaultSecretName( $name )
    {
        return 'graphql.webhook.' . $name;
    }

    /**
     * @return string a new signing secret: 32 random bytes as 64 hexadecimal digits
     */
    public static function newSecret()
    {
        return bin2hex( random_bytes( 32 ) );
    }

    /**
     * @param string $secret
     * @param int $timestamp
     * @param string $body
     * @return string sha256=<hex HMAC-SHA-256( secret, timestamp + "." + body )>
     */
    public static function signature( $secret, $timestamp, $body )
    {
        return 'sha256=' . hash_hmac( 'sha256', (int)$timestamp . '.' . $body, (string)$secret );
    }

    /**
     * The receiver's check: the signature matches and the timestamp is within $tolerance seconds.
     *
     * @param string $secret
     * @param string $timestamp X-Exponential-Timestamp
     * @param string $body
     * @param string $signature X-Exponential-Signature (one signature, or two separated by a comma)
     * @param int $tolerance
     * @param int|null $now
     * @return string '' when valid, else why not (stale_timestamp, bad_signature)
     */
    public static function verify( $secret, $timestamp, $body, $signature, $tolerance = self::TOLERANCE, $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        if ( !ctype_digit( (string)$timestamp ) || abs( $now - (int)$timestamp ) > $tolerance )
            return 'stale_timestamp';
        // during the grace period of a rotation the header carries two signatures (comma separated): one must match
        $expected = self::signature( $secret, (int)$timestamp, $body );
        foreach ( explode( ',', (string)$signature ) as $one )
        {
            if ( hash_equals( $expected, trim( $one ) ) )
                return '';
        }
        return 'bad_signature';
    }

    /**
     * @return array[] name => endpoint
     */
    public function all()
    {
        return $this->endpoints;
    }

    /** @return string */
    public function directory()
    {
        return $this->dir;
    }

    /** @return int */
    protected function now()
    {
        return $this->now !== null ? (int)$this->now : time();
    }

    /**
     * Whether an end point wants an event: its events, classes, subtrees and siteaccesses.
     *
     * @param array $endpoint
     * @param array $event
     * @return bool
     */
    public function wants( array $endpoint, array $event )
    {
        if ( !$endpoint['enabled'] || $endpoint['problem'] !== '' )
            return false;
        if ( !self::asksFor( $endpoint['events'], isset( $event['event'] ) ? $event['event'] : '' )
             || !expGraphQLEvents::matches( $event, array( 'classes' => $endpoint['classes'], 'subtrees' => $endpoint['subtrees'] ) ) )
            return false;
        // the user accounts (and the other classes the schema never shows) only to an end point that names them in
        // ClassList[]: an event carries the object's name, a person's name for an account
        if ( !$endpoint['classes'] && isset( $event['classIdentifier'] )
             && in_array( (string)$event['classIdentifier'], (array)$this->settings['ExcludedClasses'], true ) )
            return false;
        if ( !$endpoint['siteAccesses'] )
            return true;
        foreach ( $endpoint['siteAccesses'] as $siteAccess )
        {
            $scope = $this->scope( $siteAccess );
            if ( expGraphQLEvents::matches( $event, array( 'rootNodeIds' => $scope['rootNodeIds'], 'languages' => $scope['languages'] ) ) )
                return true;
        }
        return false;
    }

    /**
     * @param string $siteAccess
     * @return array rootNodeIds, languages: the content tree and the languages of a siteaccess
     */
    protected function scope( $siteAccess )
    {
        if ( isset( $this->scopes[$siteAccess] ) )
            return $this->scopes[$siteAccess];
        if ( $this->siteAccessScope !== null )
            $scope = call_user_func( $this->siteAccessScope, $siteAccess );
        else
        {
            $scope = array( 'rootNodeIds' => array(), 'languages' => array() );
            try
            {
                $content = eZSiteAccess::getIni( $siteAccess, 'content.ini' );
                $site = eZSiteAccess::getIni( $siteAccess, 'site.ini' );
                if ( $content instanceof eZINI && (int)$content->variable( 'NodeSettings', 'RootNode' ) > 0 )
                    $scope['rootNodeIds'] = array( (int)$content->variable( 'NodeSettings', 'RootNode' ) );
                if ( $site instanceof eZINI && $site->hasVariable( 'RegionalSettings', 'SiteLanguageList' ) )
                    $scope['languages'] = array_values( array_filter( (array)$site->variable( 'RegionalSettings', 'SiteLanguageList' ), 'strlen' ) );
            }
            catch ( Exception $e )
            {
                eZDebug::writeWarning( "The settings of the siteaccess $siteAccess could not be read: " . $e->getMessage(), __METHOD__ );
            }
        }
        return $this->scopes[$siteAccess] = $scope + array( 'rootNodeIds' => array(), 'languages' => array() );
    }

    /**
     * Reads the journal from the cursor and puts a delivery in the outbox for every end point that wants an event.
     * A first run (no cursor yet) starts at the end of the journal: an end point gets what happens after it was set up.
     *
     * @param int $limit at most this many events
     * @return array events (read), queued (deliveries put in the outbox), lost (events removed from the journal before
     *               they were read), position
     */
    /**
     * Whether an event is for one recipient only (a kind declared with recipient): such an event never goes to an end
     * point.
     *
     * @param array $event a journal record
     * @return bool
     */
    public static function forOneRecipient( array $event )
    {
        if ( !empty( $event['recipientId'] ) )
            return true;
        $kind = isset( $event['event'] ) ? (string)$event['event'] : '';
        if ( !expGraphQLEvents::isPackageKind( $kind ) )
            return false;
        try
        {
            $definition = expGraphQLEventKinds::forSiteAccess()->definition( $kind );
        }
        catch ( Throwable $e )
        {
            // the kinds cannot be read: a package event is not sent rather than sent to the wrong reader
            return true;
        }
        return is_array( $definition ) && !empty( $definition['recipient'] );
    }

        public function dispatch( $limit = 1000 )
    {
        $cursor = $this->cursor();
        if ( $cursor === null )
        {
            $this->writeCursor( $this->journal->end() );
            return array( 'events' => 0, 'queued' => 0, 'lost' => false, 'position' => $this->journal->end() );
        }
        $read = $this->journal->read( $cursor, $limit );
        $queued = 0;
        foreach ( $read['events'] as $event )
        {
            unset( $event['_position'] );
            // an event for one recipient (a notification) is that user's alone: never sent to an end point, also when its
            // record lacks the recipient (written by an older kernel) but its kind is declared for one
            if ( self::forOneRecipient( $event ) )
                continue;
            foreach ( $this->endpoints as $endpoint )
            {
                if ( $this->wants( $endpoint, $event ) && $this->queue( $endpoint['name'], $event ) )
                    $queued++;
            }
        }
        $this->writeCursor( $read['position'] );
        return array( 'events' => count( $read['events'] ), 'queued' => $queued, 'lost' => $read['lost'], 'position' => $read['position'] );
    }

    /**
     * Puts a delivery in the outbox.
     *
     * @param string $endpoint
     * @param array $event a record of the journal
     * @param string|null $id the delivery id (a replay keeps the delivery's own); null: a new one
     * @param bool $outbox true: the outbox also for Delivery=queue (a replay: the job queue would answer the job it
     *        ran already for the same delivery id)
     * @return string|null the delivery id
     */
    public function queue( $endpoint, array $event, $id = null, $outbox = false )
    {
        $id = $id !== null && self::isDeliveryId( $id ) ? (string)$id : expGraphQLEvents::newId();
        $entry = array( 'id' => $id, 'endpoint' => (string)$endpoint, 'event' => $event, 'attempts' => 0, 'next' => $this->now(),
                        'created' => $this->now(), 'lastStatus' => null, 'lastError' => null );
        // Delivery=queue: a job of the job queue, run by its workers with their leases, retries and dead letter; the
        // outbox when the queue is not there or refuses the job
        if ( !$outbox && isset( $this->endpoints[$endpoint]['delivery'] ) && $this->endpoints[$endpoint]['delivery'] === 'queue' && $this->queueAvailable() )
        {
            try
            {
                $this->enqueueDelivery( $entry );
                return $id;
            }
            catch ( Throwable $e )
            {
                if ( class_exists( 'eZDebug' ) )
                    eZDebug::writeWarning( "GraphQL webhook $endpoint: the job queue refused delivery $id, it goes to the outbox: " . $e->getMessage(), __METHOD__ );
            }
        }
        $dir = $this->dir . '/outbox';
        if ( !expGraphQLEvents::ensureDirectory( $dir ) )
            return null;
        $path = $dir . '/' . $id . '-' . $endpoint . '.json';
        if ( !self::writeJson( $path, $entry ) )
            return null;
        return $id;
    }

    /**
     * Whether deliveries can go to the job queue: expqueue is active with its tables, and expqueue.ini names the job
     * type graphql.webhook (the kernel's settings/expqueue.ini does).
     *
     * @return bool
     */
    public function queueAvailable()
    {
        if ( $this->enqueue !== null )
            return true;
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueConfig' ) || !class_exists( 'expGraphQLWebhookQueueHandler' ) )
            return false;
        try
        {
            return expQueue::installed() && expQueueConfig::instance()->jobType( self::JOB_TYPE ) !== null;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * Puts a delivery in the job queue: one job per delivery and end point, keyed by the delivery id (queueing it
     * again returns the same job), at most MaxAttempts tries, one resource per end point. The payload carries the
     * event, never the secret: the worker reads the secret store by the end point's name.
     *
     * @param array $entry id, endpoint, event
     * @return object the job
     */
    protected function enqueueDelivery( array $entry )
    {
        $payload = array( 'id' => (string)$entry['id'], 'endpoint' => (string)$entry['endpoint'], 'event' => $entry['event'],
                          'created' => (int)$entry['created'] );
        $options = array( 'idempotency_key' => 'graphql-webhook:' . $entry['id'],
                          'resource' => 'graphql-webhook:' . $entry['endpoint'],
                          'max_attempts' => max( 1, (int)$this->settings['MaxAttempts'] ),
                          'timeout' => max( 30, (int)$this->settings['Timeout'] * 3 ) );
        if ( $this->enqueue !== null )
            return call_user_func( $this->enqueue, self::JOB_TYPE, $payload, $options );
        return expQueue::enqueue( self::JOB_TYPE, $payload, $options );
    }

    /**
     * One try of a delivery the job queue runs: the request, the signature, the log line as for the outbox.
     *
     * @param array $payload of enqueueDelivery()
     * @param int $attempt the attempt the queue is making (1 for the first)
     * @return array result (sent, retry, gaveUp), retryAfter (seconds, for retry), error
     */
    public function deliverQueued( array $payload, $attempt )
    {
        $entry = array( 'id' => (string)$payload['id'], 'endpoint' => (string)$payload['endpoint'], 'event' => (array)$payload['event'],
                        'attempts' => max( 0, (int)$attempt - 1 ), 'next' => $this->now(),
                        'created' => isset( $payload['created'] ) ? (int)$payload['created'] : $this->now(), 'lastStatus' => null, 'lastError' => null );
        $result = $this->attempt( $entry );
        if ( $result === 'sent' )
            return array( 'result' => 'sent', 'retryAfter' => 0, 'error' => null );
        if ( $result === 'gaveUp' )
            return array( 'result' => 'gaveUp', 'retryAfter' => 0, 'error' => 'the delivery was given up' );
        return array( 'result' => 'retry', 'retryAfter' => max( 0, (int)$result['next'] - $this->now() ), 'error' => (string)$result['lastError'] );
    }

    /**
     * A test delivery (event ping) for an end point, put in the outbox.
     *
     * @param string $endpoint
     * @return string|null the delivery id
     */
    public function queueTest( $endpoint )
    {
        return $this->queue( $endpoint, self::pingEvent() );
    }

    /**
     * @return array the event of a test delivery
     */
    public static function pingEvent()
    {
        return expGraphQLEvents::record( array( 'event' => expGraphQLEvents::PING ) );
    }

    /**
     * Sends the deliveries of the outbox that are due, oldest first. One run at a time (a lock): a second run at the
     * same time does nothing.
     *
     * @param int|null $limit at most this many (null: BatchSize)
     * @return array sent, failed (will be tried again), gaveUp, waiting (still in the outbox), busy (another run holds the lock)
     */
    public function deliver( $limit = null )
    {
        $report = array( 'sent' => 0, 'failed' => 0, 'gaveUp' => 0, 'waiting' => 0, 'busy' => false );
        if ( !expGraphQLEvents::ensureDirectory( $this->dir ) )
            return $report;
        $lock = @fopen( $this->dir . '/deliver.lock', 'cb' );
        if ( !$lock || !flock( $lock, LOCK_EX | LOCK_NB ) )
        {
            $report['busy'] = true;
            if ( $lock )
                fclose( $lock );
            return $report;
        }
        $limit = $limit === null ? (int)$this->settings['BatchSize'] : (int)$limit;
        $now = $this->now();
        foreach ( $this->outbox() as $path )
        {
            $entry = self::readJson( $path );
            if ( !is_array( $entry ) || !isset( $entry['endpoint'], $entry['event'] ) )
            {
                @unlink( $path );
                continue;
            }
            if ( (int)$entry['next'] > $now || $limit <= 0 )
            {
                $report['waiting']++;
                continue;
            }
            $limit--;
            $result = $this->attempt( $entry );
            if ( $result === 'sent' )
            {
                @unlink( $path );
                $report['sent']++;
            }
            else if ( $result === 'gaveUp' )
            {
                $failed = $this->dir . '/failed';
                if ( expGraphQLEvents::ensureDirectory( $failed ) )
                    @rename( $path, $failed . '/' . basename( $path ) );
                else
                    @unlink( $path );
                $report['gaveUp']++;
            }
            else
            {
                self::writeJson( $path, $result );
                $report['failed']++;
                $report['waiting']++;
            }
        }
        flock( $lock, LOCK_UN );
        fclose( $lock );
        return $report;
    }

    /**
     * Sends one delivery now.
     *
     * @param array $entry
     * @return string|array sent, gaveUp, or the entry with its next try
     */
    protected function attempt( array $entry )
    {
        $entry['attempts'] = (int)$entry['attempts'] + 1;
        $endpoint = isset( $this->endpoints[$entry['endpoint']] ) ? $this->endpoints[$entry['endpoint']] : null;
        $started = microtime( true );
        $status = 0;
        if ( $endpoint === null )
            $error = 'the end point is no longer configured';
        else if ( $endpoint['problem'] !== '' )
            $error = $endpoint['problem'];
        else
        {
            $secret = $this->secret( $endpoint );
            if ( $secret === null || $secret === '' )
                $error = 'the signing secret ' . $endpoint['secret'] . ' is not set (Setup > Secrets)';
            else
            {
                list( $body, $headers ) = $this->request( $endpoint, $entry['event'], $entry['id'], $entry['attempts'], $secret, null, $this->previousSecret( $endpoint ) );
                list( $status, $error ) = $this->send( $endpoint['url'], $body, $headers );
            }
        }
        $ms = (int)round( ( microtime( true ) - $started ) * 1000 );
        $sent = $error === null || $error === '';
        $gaveUp = !$sent && ( $entry['attempts'] >= (int)$this->settings['MaxAttempts'] || $endpoint === null );
        $this->log( array( 'time' => $this->now(), 'delivery' => $entry['id'], 'endpoint' => $entry['endpoint'],
                           'event' => isset( $entry['event']['event'] ) ? (string)$entry['event']['event'] : '',
                           'eventId' => isset( $entry['event']['id'] ) ? (string)$entry['event']['id'] : '',
                           'objectId' => isset( $entry['event']['objectId'] ) ? (int)$entry['event']['objectId'] : null,
                           'attempt' => $entry['attempts'], 'status' => (int)$status, 'ms' => $ms,
                           'result' => $sent ? 'sent' : ( $gaveUp ? 'gave-up' : 'retry' ), 'error' => $sent ? null : (string)$error ) );
        if ( $sent )
            return 'sent';
        if ( $gaveUp )
            return 'gaveUp';
        $entry['lastStatus'] = (int)$status;
        $entry['lastError'] = (string)$error;
        $entry['next'] = $this->now() + $this->backoff( $entry['attempts'] );
        return $entry;
    }

    /**
     * @param int $attempts the attempts made so far
     * @return int seconds before the next one: RetryBackoff, doubled after each failed attempt, at most MaxBackoff
     */
    public function backoff( $attempts )
    {
        $base = max( 1, (int)$this->settings['RetryBackoff'] );
        $seconds = $base * pow( 2, max( 0, (int)$attempts - 1 ) );
        return (int)min( (int)$this->settings['MaxBackoff'], $seconds );
    }

    /**
     * The body and the headers of a delivery.
     *
     * @param array $endpoint
     * @param array $event a record of the journal
     * @param string $deliveryId
     * @param int $attempt
     * @param string $secret
     * @param int|null $timestamp
     * @param string|null $previousSecret the secret a rotation replaced, while its grace period lasts: signed with too
     * @return array( body, headers[] )
     */
    public function request( array $endpoint, array $event, $deliveryId, $attempt, $secret, $timestamp = null, $previousSecret = null )
    {
        $public = expGraphQLEvents::publicFields( $event );
        $extensions = array( 'schema' => self::SCHEMA, 'webhook' => $endpoint['name'], 'delivery' => (string)$deliveryId, 'attempt' => (int)$attempt );
        if ( $endpoint['payload'] === 'query' && $event['event'] !== expGraphQLEvents::PING )
        {
            $answer = $this->runQuery( $endpoint, $event );
            $payload = array();
            if ( array_key_exists( 'data', $answer ) )
                $payload['data'] = $answer['data'];
            if ( !empty( $answer['errors'] ) )
                $payload['errors'] = $answer['errors'];
            $payload['extensions'] = $extensions + array( 'event' => $public );
        }
        else
            $payload = array( 'data' => array( 'contentEvent' => $public ), 'extensions' => $extensions );
        $body = json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        $timestamp = $timestamp === null ? $this->now() : (int)$timestamp;
        $headers = array( 'Content-Type: application/json; charset=UTF-8',
                          'User-Agent: Exponential-GraphQL-Webhooks/1',
                          'X-Exponential-Webhook: ' . $endpoint['name'],
                          'X-Exponential-Event: ' . $public['event'],
                          'X-Exponential-Event-Id: ' . $public['id'],
                          'X-Exponential-Delivery: ' . $deliveryId,
                          'X-Exponential-Timestamp: ' . $timestamp,
                          'X-Exponential-Signature: ' . self::signature( $secret, $timestamp, (string)$body )
                          . ( $previousSecret !== null && $previousSecret !== '' ? ', ' . self::signature( $previousSecret, $timestamp, (string)$body ) : '' ) );
        return array( (string)$body, $headers );
    }

    /**
     * The answer of an end point's persisted query for an event (Payload=query), with the variables objectId, nodeId
     * (the main node), version, language and event, run as QueryUser (default: the anonymous user) with that user's
     * policies.
     *
     * @param array $endpoint
     * @param array $event
     * @return array the GraphQL answer
     */
    protected function runQuery( array $endpoint, array $event )
    {
        if ( $this->queryRunner !== null )
            return (array)call_user_func( $this->queryRunner, $endpoint, $event );
        $variables = array( 'objectId' => isset( $event['objectId'] ) ? (int)$event['objectId'] : null,
                            'nodeId' => isset( $event['mainNodeId'] ) ? (int)$event['mainNodeId'] : ( isset( $event['nodeIds'][0] ) ? (int)$event['nodeIds'][0] : null ),
                            'version' => isset( $event['version'] ) ? (int)$event['version'] : null,
                            'language' => isset( $event['language'] ) ? (string)$event['language'] : null,
                            'event' => (string)$event['event'] );
        if ( !expGraphQL::loadLibrary() )
            return array( 'errors' => array( array( 'message' => 'The GraphQL library is not installed.', 'extensions' => array( 'code' => expGraphQLError::INTERNAL ) ) ) );
        $previous = eZUser::currentUser();
        $user = $endpoint['user'] !== '' ? eZUser::fetchByName( $endpoint['user'] ) : null;
        if ( !$user instanceof eZUser )
            $user = eZUser::fetch( (int)eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ) );
        try
        {
            if ( $user instanceof eZUser )
                eZUser::setCurrentlyLoggedInUser( $user, (int)$user->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
            $builder = expGraphQLSchemaBuilder::fromSettings();
            $context = new expGraphQLContext( $user, expGraphQLContext::AUTH_CONSOLE, new expGraphQLRepository( $builder->catalogue() ),
                                              expGraphQLContext::requestBaseUrl() );
            $result = ( new expGraphQLServer( $builder ) )->run( array( 'id' => $endpoint['query'], 'variables' => $variables ), $context );
            return $result['answer'];
        }
        catch ( Exception $e )
        {
            eZDebug::writeError( 'The persisted query of the webhook ' . $endpoint['name'] . ': ' . $e->getMessage(), __METHOD__ );
            return array( 'errors' => array( array( 'message' => 'Internal server error', 'extensions' => array( 'code' => expGraphQLError::INTERNAL ) ) ) );
        }
        finally
        {
            if ( $previous instanceof eZUser )
                eZUser::setCurrentlyLoggedInUser( $previous, (int)$previous->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
    }

    /**
     * Sends a request now and tells how it went, without the outbox (exp:graphql:webhooks --test --apply).
     *
     * @param string $name
     * @return array status, error (null: delivered), ms, body, headers (the signature masked)
     */
    public function sendTest( $name )
    {
        if ( !isset( $this->endpoints[$name] ) )
            return array( 'status' => 0, 'error' => "no webhook $name", 'ms' => 0, 'body' => '', 'headers' => array() );
        $endpoint = $this->endpoints[$name];
        if ( $endpoint['problem'] !== '' )
            return array( 'status' => 0, 'error' => $endpoint['problem'], 'ms' => 0, 'body' => '', 'headers' => array() );
        $secret = $this->secret( $endpoint );
        if ( $secret === null || $secret === '' )
            return array( 'status' => 0, 'error' => 'the signing secret ' . $endpoint['secret'] . ' is not set (Setup > Secrets)', 'ms' => 0, 'body' => '', 'headers' => array() );
        $id = expGraphQLEvents::newId();
        list( $body, $headers ) = $this->request( $endpoint, self::pingEvent(), $id, 1, $secret, null, $this->previousSecret( $endpoint ) );
        $started = microtime( true );
        list( $status, $error ) = $this->send( $endpoint['url'], $body, $headers );
        $ms = (int)round( ( microtime( true ) - $started ) * 1000 );
        $this->log( array( 'time' => $this->now(), 'delivery' => $id, 'endpoint' => $name, 'event' => expGraphQLEvents::PING, 'eventId' => '',
                           'objectId' => null, 'attempt' => 1, 'status' => (int)$status, 'ms' => $ms,
                           'result' => $error === null ? 'sent' : 'failed', 'error' => $error ) );
        return array( 'status' => (int)$status, 'error' => $error, 'ms' => $ms, 'body' => $body, 'headers' => self::maskSignature( $headers ) );
    }

    /**
     * @param string[] $headers
     * @return string[] the headers with the signature shown as sha256=…
     */
    public static function maskSignature( array $headers )
    {
        return array_map( function ( $header ) {
            if ( stripos( $header, 'X-Exponential-Signature:' ) !== 0 )
                return $header;
            return 'X-Exponential-Signature: ' . implode( ', ', array_fill( 0, substr_count( $header, 'sha256=' ) ?: 1, 'sha256=…' ) );
        }, $headers );
    }

    /**
     * @param array $endpoint
     * @return string|null the signing secret (never logged, never shown after it was made)
     */
    protected function secret( array $endpoint )
    {
        if ( $this->secretReader !== null )
            return call_user_func( $this->secretReader, $endpoint['secret'] );
        return class_exists( 'expSecrets' ) ? expSecrets::get( $endpoint['secret'] ) : null;
    }

    /**
     * POSTs a body: no redirects, http and https only, the timeout of the settings.
     *
     * @param string $url
     * @param string $body
     * @param string[] $headers
     * @return array( status, error ) error null on a 2xx answer
     */
    protected function send( $url, $body, array $headers )
    {
        $timeout = max( 1, (int)$this->settings['Timeout'] );
        if ( $this->transport !== null )
            $result = call_user_func( $this->transport, $url, $body, $headers, $timeout );
        else
        {
            if ( !function_exists( 'curl_init' ) )
                return array( 0, 'the PHP extension curl is missing' );
            $ch = curl_init( $url );
            curl_setopt_array( $ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => min( $timeout, 5 ),
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            ) );
            curl_exec( $ch );
            $status = (int)curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
            $error = curl_errno( $ch ) ? curl_error( $ch ) : null;
            unset( $ch ); // freed with the handle (curl_close() has had no effect since PHP 8.0)
            $result = array( $status, $error );
        }
        list( $status, $error ) = array( (int)$result[0], isset( $result[1] ) ? $result[1] : null );
        if ( $error === null && ( $status < 200 || $status > 299 ) )
            $error = 'HTTP ' . $status;
        return array( $status, $error );
    }

    /**
     * @return string[] the files of the outbox, oldest first
     */
    public function outbox()
    {
        $files = glob( $this->dir . '/outbox/*.json' );
        if ( !is_array( $files ) )
            return array();
        sort( $files );
        return $files;
    }

    /**
     * @return array name => array( waiting, failed, last (the last log line) ); and '' => the totals
     */
    public function stats()
    {
        $stats = array();
        foreach ( array_keys( $this->endpoints ) as $name )
            $stats[$name] = array( 'waiting' => 0, 'failed' => 0, 'last' => null );
        $count = function ( $files, $key ) use ( &$stats ) {
            foreach ( is_array( $files ) ? $files : array() as $file )
            {
                if ( preg_match( '/^\d+-[0-9a-f]+-([a-z][a-z0-9_]*)\.json$/', basename( $file ), $m ) )
                {
                    if ( !isset( $stats[$m[1]] ) )
                        $stats[$m[1]] = array( 'waiting' => 0, 'failed' => 0, 'last' => null );
                    $stats[$m[1]][$key]++;
                }
            }
        };
        $count( glob( $this->dir . '/outbox/*.json' ), 'waiting' );
        $count( glob( $this->dir . '/failed/*.json' ), 'failed' );
        foreach ( array_reverse( $this->recent( 500 ) ) as $line )
        {
            if ( isset( $line['endpoint'], $stats[$line['endpoint']] ) && $stats[$line['endpoint']]['last'] === null )
                $stats[$line['endpoint']]['last'] = $line;
        }
        return $stats;
    }

    /**
     * Appends a line to the delivery log (never a secret, never a body); a log past LogMaxBytes is kept as
     * deliveries.1.jsonl and a new one started.
     *
     * @param array $line
     */
    protected function log( array $line )
    {
        if ( !expGraphQLEvents::ensureDirectory( $this->dir ) )
            return;
        $path = $this->dir . '/deliveries.jsonl';
        clearstatcache( true, $path );
        if ( is_file( $path ) && filesize( $path ) > (int)$this->settings['LogMaxBytes'] )
            @rename( $path, $this->dir . '/deliveries.1.jsonl' );
        $created = !is_file( $path );
        $json = json_encode( $line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        if ( $json !== false && @file_put_contents( $path, $json . "\n", FILE_APPEND | LOCK_EX ) !== false && $created )
            expGraphQLEvents::ownLikeParent( $path, 0640 );
    }

    /**
     * @param int $limit
     * @return array[] the last lines of the delivery log, oldest first
     */
    public function recent( $limit = 20 )
    {
        $lines = array();
        foreach ( array( $this->dir . '/deliveries.1.jsonl', $this->dir . '/deliveries.jsonl' ) as $path )
        {
            if ( !is_file( $path ) )
                continue;
            foreach ( (array)@file( $path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $text )
            {
                $line = json_decode( (string)$text, true );
                if ( is_array( $line ) )
                    $lines[] = $line;
            }
        }
        return array_slice( $lines, -max( 1, (int)$limit ) );
    }

    /**
     * @return string|null the position in the journal the next dispatch() reads from (null: never ran)
     */
    public function cursor()
    {
        $data = self::readJson( $this->dir . '/cursor.json' );
        return is_array( $data ) && isset( $data['position'] ) && expGraphQLEvents::isPosition( $data['position'] ) ? $data['position'] : null;
    }

    /**
     * Starts the cursor at the end of the journal when there is none yet (an end point was added).
     */
    public function startCursor()
    {
        if ( $this->cursor() === null )
            $this->writeCursor( $this->journal->end() );
    }

    /**
     * @param string $position
     */
    protected function writeCursor( $position )
    {
        if ( expGraphQLEvents::ensureDirectory( $this->dir ) )
            self::writeJson( $this->dir . '/cursor.json', array( 'position' => (string)$position, 'time' => $this->now() ) );
    }

    /**
     * The settings changes that add an end point (exp:graphql:webhooks --add, Setup > GraphQL), in settings/override.
     *
     * @param string $name
     * @param array $settings URL, Events, SiteAccessList, ClassList, SubtreeList, Secret, Payload, Query, QueryUser
     * @return array[] changes for expGraphQLSetup::apply()
     * @throws expGraphQLError BAD_USER_INPUT when the end point would not work
     */
    public static function addChanges( $name, array $settings )
    {
        $endpoint = self::endpoint( $name, $settings );
        if ( $endpoint['problem'] !== '' )
            throw new expGraphQLError( $endpoint['problem'], expGraphQLError::BAD_USER_INPUT );
        $block = 'GraphQLWebhook_' . $name;
        $change = function ( $op, $block, $variable, $value = '' ) {
            return array( 'scope' => 'global', 'file' => 'graphql', 'op' => $op, 'block' => $block, 'variable' => $variable, 'value' => (string)$value );
        };
        $changes = array();
        if ( !in_array( $name, self::configuredNames(), true ) )
            $changes[] = $change( 'add', 'GraphQLWebhooks', 'EndpointList', $name );
        $changes[] = $change( 'set', $block, 'URL', $endpoint['url'] );
        foreach ( array( 'Events' => 'events', 'SiteAccessList' => 'siteAccesses', 'ClassList' => 'classes', 'SubtreeList' => 'subtrees' ) as $variable => $key )
        {
            $changes[] = $change( 'clear', $block, $variable );
            foreach ( $endpoint[$key] as $value )
                $changes[] = $change( 'add', $block, $variable, $value );
        }
        $changes[] = $change( 'set', $block, 'Secret', $endpoint['secret'] );
        // switched off and on again: written only when the settings name it (webhooks.update)
        if ( isset( $settings['Enabled'] ) )
            $changes[] = $change( 'set', $block, 'Enabled', $endpoint['enabled'] ? 'enabled' : 'disabled' );
        $changes[] = $change( 'set', $block, 'Payload', $endpoint['payload'] );
        // the delivery mode: written for queue, and for outbox when the settings name it (a change back from queue)
        if ( $endpoint['delivery'] === 'queue' || isset( $settings['Delivery'] ) )
            $changes[] = $change( 'set', $block, 'Delivery', $endpoint['delivery'] );
        if ( $endpoint['payload'] === 'query' )
        {
            $changes[] = $change( 'set', $block, 'Query', $endpoint['query'] );
            if ( $endpoint['user'] !== '' )
                $changes[] = $change( 'set', $block, 'QueryUser', $endpoint['user'] );
        }
        return $changes;
    }

    /**
     * The settings changes that remove an end point from settings/override.
     *
     * @param string $name
     * @return array[]
     */
    public static function removeChanges( $name )
    {
        return array( array( 'scope' => 'global', 'file' => 'graphql', 'op' => 'remove', 'block' => 'GraphQLWebhooks', 'variable' => 'EndpointList', 'value' => (string)$name ),
                      array( 'scope' => 'global', 'file' => 'graphql', 'op' => 'removeBlock', 'block' => 'GraphQLWebhook_' . $name, 'variable' => '', 'value' => '' ) );
    }

    /**
     * Adds or changes an end point and, when its signing secret is not stored yet, makes one, as Setup > GraphQL does
     * (graphql/playground) and the set webhooks of the API (webhooks.create, webhooks.update). An end point of
     * graphql.ini is changed in settings/override; any other is a row of the table exp_webhook_endpoint, or, while the
     * table does not exist yet, a block in settings/override as before.
     *
     * @param string $name
     * @param array $settings as addChanges()
     * @return array( 'state' => 'new' (a new secret, in 'secret', to be shown this once) | 'kept' (the stored secret
     *                stays) | 'not_written' (the settings or the row, 'error' says why) | 'secret_not_stored',
     *                'secret' => string|null, 'error' => string|null, 'endpoint' => array|null )
     * @throws expGraphQLError BAD_USER_INPUT when the name or the end point would not work
     */
    public static function save( $name, array $settings )
    {
        if ( !preg_match( self::NAME_PATTERN, (string)$name ) )
            throw new expGraphQLError( 'the name must be lower case letters, digits and _, starting with a letter', expGraphQLError::BAD_USER_INPUT );
        if ( !in_array( $name, self::configuredNames(), true ) && expGraphQLWebhookEndpoint::tableExists() )
        {
            $settings['Source'] = 'table';
            $error = self::storeRow( $name, $settings );
            if ( $error !== null )
                return array( 'state' => 'not_written', 'secret' => null, 'endpoint' => null, 'error' => $error );
        }
        else
        {
            unset( $settings['Source'] );
            $changes = self::addChanges( $name, $settings );
            $result = expGraphQLSetup::apply( $changes, false );
            if ( !$result['ok'] )
                return array( 'state' => 'not_written', 'secret' => null, 'endpoint' => null,
                              'error' => implode( '; ', array_filter( array_column( $result['files'], 'error' ) ) ) );
        }
        self::fromSettings()->startCursor();
        $endpoint = self::endpoint( $name, $settings );
        if ( expSecrets::has( $endpoint['secret'] ) )
            return array( 'state' => 'kept', 'secret' => null, 'endpoint' => $endpoint, 'error' => null );
        $secret = self::newSecret();
        if ( !self::storeSecret( $endpoint, $secret ) )
            return array( 'state' => 'secret_not_stored', 'secret' => null, 'endpoint' => $endpoint, 'error' => null );
        return array( 'state' => 'new', 'secret' => $secret, 'endpoint' => $endpoint, 'error' => null );
    }

    /**
     * Writes an end point as a row of exp_webhook_endpoint (a new one, or the row of that name changed).
     *
     * @param string $name
     * @param array $settings as addChanges()
     * @return string|null why it was not written; null when it is
     * @throws expGraphQLError BAD_USER_INPUT when the end point would not work
     */
    protected static function storeRow( $name, array $settings )
    {
        $endpoint = self::endpoint( $name, $settings );
        if ( $endpoint['problem'] !== '' )
            throw new expGraphQLError( $endpoint['problem'], expGraphQLError::BAD_USER_INPUT );
        $now = time();
        $userId = class_exists( 'eZUser' ) ? (int)eZUser::currentUserID() : 0;
        $row = expGraphQLWebhookEndpoint::fetchByName( $name );
        if ( !$row instanceof expGraphQLWebhookEndpoint )
            $row = new expGraphQLWebhookEndpoint( array( 'created' => $now, 'creator_id' => $userId ) );
        $row->fromEndpoint( $settings, $endpoint );
        $row->setAttribute( 'modified', $now );
        $row->setAttribute( 'modifier_id', $userId );
        try
        {
            $row->store();
        }
        catch ( Throwable $e )
        {
            return 'the row of exp_webhook_endpoint could not be written: ' . $e->getMessage();
        }
        return null;
    }

    /**
     * Moves end points of graphql.ini into the table (exp:graphql:webhooks --import): each becomes a row with the same
     * settings and the same signing secret name (the secret stays in the secret store as it is, as do the cursor, the
     * outbox and a rotation in its grace period), then its block is taken out of settings/override. An end point that
     * is set in another settings file (a siteaccess, an extension) keeps that block: graphql.ini still wins over the
     * row until the block is taken out there.
     *
     * @param string[]|null $names only these; null: every end point of graphql.ini
     * @param bool $dryRun only tell what would be done
     * @return array[] name => array( 'state' => 'imported' | 'would_import' | 'exists' (a row of the name is there:
     *                 nothing changed) | 'not_found' | 'broken' (the end point has a problem; 'error') | 'not_written'
     *                 ('error') | 'kept_in_settings' (imported, but graphql.ini outside settings/override still has it),
     *                 'error' => string|null )
     */
    public static function importIni( $names = null, $dryRun = true )
    {
        $ini = eZINI::instance( 'graphql.ini' );
        $endpoints = self::endpoints( $ini );
        $report = array();
        if ( !expGraphQLWebhookEndpoint::tableExists() )
        {
            foreach ( $names === null ? array_keys( $endpoints ) : $names as $name )
                $report[$name] = array( 'state' => 'not_written', 'error' => 'the table exp_webhook_endpoint does not exist yet: run ./console exp:upgrade first' );
            return $report;
        }
        foreach ( $names === null ? array_keys( $endpoints ) : $names as $name )
        {
            if ( !isset( $endpoints[$name] ) )
            {
                $report[$name] = array( 'state' => 'not_found', 'error' => null );
                continue;
            }
            $endpoint = $endpoints[$name];
            if ( $endpoint['problem'] !== '' )
            {
                $report[$name] = array( 'state' => 'broken', 'error' => $endpoint['problem'] );
                continue;
            }
            if ( expGraphQLWebhookEndpoint::fetchByName( $name ) instanceof expGraphQLWebhookEndpoint )
            {
                $report[$name] = array( 'state' => 'exists', 'error' => null );
                continue;
            }
            if ( $dryRun )
            {
                $report[$name] = array( 'state' => 'would_import', 'error' => null );
                continue;
            }
            $settings = array( 'URL' => $endpoint['url'], 'Events' => $endpoint['events'], 'SiteAccessList' => $endpoint['siteAccesses'],
                               'ClassList' => $endpoint['classes'], 'SubtreeList' => $endpoint['subtrees'], 'Secret' => $endpoint['secret'],
                               'Payload' => $endpoint['payload'], 'Query' => $endpoint['query'], 'QueryUser' => $endpoint['user'],
                               'Delivery' => $endpoint['delivery'], 'Enabled' => $endpoint['enabled'] ? 'enabled' : 'disabled', 'Source' => 'table' );
            $error = self::storeRow( $name, $settings );
            if ( $error === null )
            {
                $result = expGraphQLSetup::apply( self::removeChanges( $name ), false );
                if ( !$result['ok'] )
                    $error = 'the row is written, but settings/override could not be changed: ' . implode( '; ', array_filter( array_column( $result['files'], 'error' ) ) );
            }
            $report[$name] = array( 'state' => $error === null ? 'imported' : 'not_written', 'error' => $error );
        }
        if ( !$dryRun )
        {
            eZINI::resetInstance( 'graphql.ini' );
            $left = self::configuredNames( eZINI::instance( 'graphql.ini' ) );
            foreach ( $report as $name => $item )
                if ( $item['state'] === 'imported' && in_array( $name, $left, true ) )
                    $report[$name] = array( 'state' => 'kept_in_settings',
                                            'error' => 'graphql.ini outside settings/override still has the end point; it wins over the row until its block is taken out there' );
        }
        return $report;
    }

    /**
     * Removes an end point (its block in settings/override, or its row of exp_webhook_endpoint), and its signing secret
     * when it is the end point's own (the default name), as Setup > GraphQL does and webhooks.delete.
     *
     * @param array $endpoint endpoint()
     * @return string|null why the settings could not be written; null when it is removed
     */
    public static function removeEndpoint( array $endpoint )
    {
        if ( isset( $endpoint['source'] ) && $endpoint['source'] === 'table' )
        {
            $row = expGraphQLWebhookEndpoint::fetchByName( $endpoint['name'] );
            if ( $row instanceof expGraphQLWebhookEndpoint )
            {
                try
                {
                    $row->remove();
                }
                catch ( Throwable $e )
                {
                    return 'the row of exp_webhook_endpoint could not be removed: ' . $e->getMessage();
                }
            }
        }
        else
        {
            $result = expGraphQLSetup::apply( self::removeChanges( $endpoint['name'] ), false );
            if ( !$result['ok'] )
                return implode( '; ', array_filter( array_column( $result['files'], 'error' ) ) );
        }
        if ( $endpoint['secret'] === self::defaultSecretName( $endpoint['name'] ) )
            expSecrets::remove( $endpoint['secret'] );
        return null;
    }

    /**
     * @param string $id
     * @return bool it has the form of a delivery id (expGraphQLEvents::newId())
     */
    public static function isDeliveryId( $id )
    {
        return is_string( $id ) && preg_match( '/^\d{10,20}-[0-9a-f]{8}$/', $id ) === 1;
    }

    /**
     * Whether a user may see the webhooks (Setup > GraphQL, the reads of the feature set webhooks): webhook/read,
     * webhook/manage, or, as before these functions, graphql/administrate (the upgrade path: nobody loses access).
     *
     * @param eZUser|null $user null: the current user
     * @return bool
     */
    public static function mayRead( $user = null )
    {
        return self::mayManage( $user ) || self::has( $user, 'webhook', 'read' );
    }

    /**
     * Whether a user may change the webhooks (add, change, remove, rotate, test, replay): webhook/manage, or
     * graphql/administrate (the upgrade path).
     *
     * @param eZUser|null $user null: the current user
     * @return bool
     */
    public static function mayManage( $user = null )
    {
        return self::has( $user, 'webhook', 'manage' ) || self::has( $user, 'graphql', 'administrate' );
    }

    /**
     * @return bool the user has the function without limitation (these functions take none)
     */
    protected static function has( $user, $module, $function )
    {
        $user = $user instanceof eZUser ? $user : eZUser::currentUser();
        $access = $user->hasAccessTo( $module, $function );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    /**
     * @param string $secretName the name of an end point's signing secret
     * @return string the name its previous secret is kept under during a grace period
     */
    public static function previousSecretName( $secretName )
    {
        return (string)$secretName . '.previous';
    }

    /**
     * Replaces the signing secret of an end point with a new one, keeping the old one for $graceSeconds: until then
     * every delivery carries the signatures of both (request()). Without a grace period the old secret is gone at
     * once, as rotateSecret() does.
     *
     * @param string $name an end point
     * @param int $graceSeconds 0 to GRACE_MAX
     * @return array|null secret (the new one, to be shown this once), graceUntil (epoch seconds, null without a period);
     *                    null when the end point is unknown, its secret is read from the environment, or a secret
     *                    could not be stored
     */
    public function rotate( $name, $graceSeconds = 0 )
    {
        if ( !isset( $this->endpoints[$name] ) || strpos( $this->endpoints[$name]['secret'], 'env:' ) === 0 )
            return null;
        $endpoint = $this->endpoints[$name];
        $grace = max( 0, min( self::GRACE_MAX, (int)$graceSeconds ) );
        $old = $this->secret( $endpoint );
        $previousName = self::previousSecretName( $endpoint['secret'] );
        $rotations = $this->rotations();
        $until = null;
        if ( $grace > 0 && $old !== null && $old !== '' )
        {
            $until = $this->now() + $grace;
            if ( !$this->writeSecret( $previousName, $old, 'Previous signing secret of the GraphQL webhook ' . $name . ', accepted until ' . gmdate( 'c', $until ) ) )
                return null;
            $rotations[$name] = array( 'previous' => $previousName, 'until' => $until );
        }
        else
        {
            if ( isset( $rotations[$name] ) )
                $this->writeSecret( $previousName, null );
            unset( $rotations[$name] );
        }
        $secret = self::newSecret();
        $stored = $this->secretWriter !== null ? $this->writeSecret( $endpoint['secret'], $secret ) : self::storeSecret( $endpoint, $secret );
        if ( !$stored )
            return null;
        $this->writeRotations( $rotations );
        return array( 'secret' => $secret, 'graceUntil' => $until );
    }

    /**
     * @param string $name an end point
     * @return int|null the end of the grace period of its last rotation (epoch seconds), null when none lasts
     */
    public function graceUntil( $name )
    {
        $rotations = $this->rotations();
        return isset( $rotations[$name] ) && (int)$rotations[$name]['until'] > $this->now() ? (int)$rotations[$name]['until'] : null;
    }

    /**
     * Forgets the grace period of an end point and its previous secret (the end point is removed).
     *
     * @param string $name
     */
    public function forgetRotation( $name )
    {
        $rotations = $this->rotations();
        if ( !isset( $rotations[$name] ) )
            return;
        $this->writeSecret( (string)$rotations[$name]['previous'], null );
        unset( $rotations[$name] );
        $this->writeRotations( $rotations );
    }

    /**
     * The previous secret of an end point while the grace period of its rotation lasts; once it is over the previous
     * secret is removed from the store and null answered.
     *
     * @param array $endpoint
     * @return string|null
     */
    protected function previousSecret( array $endpoint )
    {
        $rotations = $this->rotations();
        if ( !isset( $rotations[$endpoint['name']] ) )
            return null;
        if ( (int)$rotations[$endpoint['name']]['until'] <= $this->now() )
        {
            $this->forgetRotation( $endpoint['name'] );
            return null;
        }
        $value = $this->secretReader !== null ? call_user_func( $this->secretReader, (string)$rotations[$endpoint['name']]['previous'] )
                                              : ( class_exists( 'expSecrets' ) ? expSecrets::get( (string)$rotations[$endpoint['name']]['previous'] ) : null );
        return $value === null || $value === '' ? null : (string)$value;
    }

    /** @param array $rotations name => array( previous, until ) */
    protected function writeRotations( array $rotations )
    {
        if ( expGraphQLEvents::ensureDirectory( $this->dir ) )
            self::writeJson( $this->dir . '/rotations.json', $rotations );
    }

    /** @return array name => array( previous, until ) */
    protected function rotations()
    {
        $data = self::readJson( $this->dir . '/rotations.json' );
        return is_array( $data ) ? $data : array();
    }

    /**
     * @param string $name a secret's name
     * @param string|null $value null: remove it
     * @param string $description
     * @return bool
     */
    protected function writeSecret( $name, $value, $description = '' )
    {
        if ( $this->secretWriter !== null )
            return (bool)call_user_func( $this->secretWriter, $name, $value );
        if ( !class_exists( 'expSecrets' ) )
            return false;
        if ( $value === null )
            return (bool)expSecrets::remove( $name ) || !expSecrets::has( $name );
        return (bool)expSecrets::set( $name, (string)$value, self::SECRET_SCOPE, $description );
    }

    /**
     * Sends a delivery again, with its own delivery id (receivers de-duplicate by it) through the outbox:
     * - a failed one (failed/) goes back to the outbox with its attempts counted from 0;
     * - a delivered one (the log) is rebuilt from the journal, while the journal still keeps its event.
     * The end point must still be configured and want the event; an event for one recipient never goes.
     *
     * @param string $deliveryId
     * @param bool $dryRun true: every check, nothing written (queued stays false, reason null when it would go)
     * @return array delivery, endpoint, queued (bool), reason: null when queued, else pending (still waiting in the
     *               outbox), not_found (no such delivery), endpoint_gone, event_gone (no longer in the journal, or a
     *               test ping), recipient_only, not_wanted (the end point no longer asks for it), not_written
     */
    public function replay( $deliveryId, $dryRun = false )
    {
        $answer = array( 'delivery' => (string)$deliveryId, 'endpoint' => null, 'queued' => false, 'reason' => null );
        if ( !self::isDeliveryId( $deliveryId ) )
            return array_replace( $answer, array( 'reason' => 'not_found' ) );
        $waiting = glob( $this->dir . '/outbox/' . $deliveryId . '-*.json' );
        if ( $waiting )
            return array_replace( $answer, array( 'endpoint' => substr( basename( $waiting[0], '.json' ), strlen( $deliveryId ) + 1 ), 'reason' => 'pending' ) );
        $failed = glob( $this->dir . '/failed/' . $deliveryId . '-*.json' );
        if ( $failed )
        {
            $entry = self::readJson( $failed[0] );
            if ( !is_array( $entry ) || !isset( $entry['endpoint'], $entry['event'] ) )
                return array_replace( $answer, array( 'reason' => 'not_found' ) );
            $answer['endpoint'] = (string)$entry['endpoint'];
            $refusal = $this->replayRefusal( $entry['endpoint'], (array)$entry['event'] );
            if ( $refusal !== null )
                return array_replace( $answer, array( 'reason' => $refusal ) );
            if ( $dryRun )
                return $answer;
            if ( $this->queue( $entry['endpoint'], (array)$entry['event'], $deliveryId, true ) === null )
                return array_replace( $answer, array( 'reason' => 'not_written' ) );
            @unlink( $failed[0] );
            return array_replace( $answer, array( 'queued' => true ) );
        }
        $line = null;
        foreach ( array_reverse( $this->recent( 100000 ) ) as $candidate )
        {
            if ( isset( $candidate['delivery'] ) && $candidate['delivery'] === $deliveryId )
            {
                $line = $candidate;
                break;
            }
        }
        if ( $line === null )
            return array_replace( $answer, array( 'reason' => 'not_found' ) );
        $answer['endpoint'] = (string)$line['endpoint'];
        $events = isset( $line['eventId'] ) && $line['eventId'] !== '' ? $this->journalEvents( array( (string)$line['eventId'] ) ) : array();
        if ( !isset( $events[$line['eventId']] ) )
            return array_replace( $answer, array( 'reason' => 'event_gone' ) );
        $refusal = $this->replayRefusal( $line['endpoint'], $events[$line['eventId']] );
        if ( $refusal !== null )
            return array_replace( $answer, array( 'reason' => $refusal ) );
        if ( $dryRun )
            return $answer;
        if ( $this->queue( $line['endpoint'], $events[$line['eventId']], $deliveryId, true ) === null )
            return array_replace( $answer, array( 'reason' => 'not_written' ) );
        return array_replace( $answer, array( 'queued' => true ) );
    }

    /**
     * Sends again the deliveries of an end point logged between two times (replay() each, newest attempt of each
     * delivery counted), at most REPLAY_MAX.
     *
     * @param string $endpoint
     * @param int $from epoch seconds
     * @param int $to epoch seconds
     * @param string $result gave-up (default: the deliveries given up), sent, or any
     * @param bool $dryRun true: every check, nothing written (replay())
     * @return array[] the answers of replay(), oldest first; more (bool) when there were more than REPLAY_MAX
     */
    public function replayRange( $endpoint, $from, $to, $result = 'gave-up', $dryRun = false )
    {
        $last = array();
        foreach ( $this->recent( 100000 ) as $line )
        {
            if ( !isset( $line['delivery'], $line['endpoint'], $line['time'] ) || $line['endpoint'] !== $endpoint
                 || (int)$line['time'] < (int)$from || (int)$line['time'] > (int)$to || !self::isDeliveryId( (string)$line['delivery'] ) )
                continue;
            unset( $last[$line['delivery']] );
            $last[$line['delivery']] = isset( $line['result'] ) ? (string)$line['result'] : '';
        }
        $ids = array();
        foreach ( $last as $id => $lastResult )
            if ( $result === 'any' || $lastResult === $result )
                $ids[] = (string)$id;
        $items = array();
        foreach ( array_slice( $ids, 0, self::REPLAY_MAX ) as $id )
            $items[] = $this->replay( $id, $dryRun );
        return array( 'items' => $items, 'more' => count( $ids ) > self::REPLAY_MAX );
    }

    /**
     * What is wrong with the time range of a replay (webhooks.replay, exp:graphql:webhooks --replay), shared by both.
     *
     * @param int|false $from epoch seconds (false: not a date)
     * @param int|false $to epoch seconds (false: not a date)
     * @return string|null null when the range can be replayed
     */
    public static function replayRangeProblem( $from, $to )
    {
        if ( $from === false || $to === false || $from === null || $to === null )
            return 'from and to must be dates (ISO 8601).';
        if ( (int)$to < (int)$from )
            return 'to must not be before from.';
        if ( (int)$to - (int)$from > self::REPLAY_RANGE_MAX )
            return 'from and to must be at most 7 days apart.';
        return null;
    }

    /**
     * Why an end point's signing secret cannot be rotated (webhooks.secret.rotate, exp:graphql:webhooks --rotate).
     *
     * @param string $name
     * @return array|null null when it can; else array( status, message ): 404 no such end point, 422 read from the
     *                    environment
     */
    public function rotateRefusal( $name )
    {
        if ( !isset( $this->endpoints[$name] ) )
            return array( 404, 'There is no webhook ' . $name . '.' );
        if ( strpos( (string)$this->endpoints[$name]['secret'], 'env:' ) === 0 )
            return array( 422, 'The signing secret of ' . $name . ' is read from the environment variable '
                               . substr( $this->endpoints[$name]['secret'], 4 ) . ': change it there.' );
        return null;
    }

    /**
     * @return string|null why an event cannot go to an end point again (endpoint_gone, recipient_only, not_wanted)
     */
    protected function replayRefusal( $endpoint, array $event )
    {
        if ( !isset( $this->endpoints[$endpoint] ) )
            return 'endpoint_gone';
        if ( self::forOneRecipient( $event ) )
            return 'recipient_only';
        if ( isset( $event['event'] ) && $event['event'] === expGraphQLEvents::PING )
            return null;
        return $this->wants( $this->endpoints[$endpoint], $event ) ? null : 'not_wanted';
    }

    /**
     * The events of the journal with the given ids, read from the oldest file kept.
     *
     * @param string[] $ids
     * @return array id => record
     */
    protected function journalEvents( array $ids )
    {
        $want = array_flip( $ids );
        $found = array();
        $generations = $this->journal->generations();
        if ( !$generations )
            return $found;
        $position = $generations[0] . '.0';
        $end = $this->journal->end();
        for ( $guard = 0; $guard < 10000 && count( $found ) < count( $want ); $guard++ )
        {
            $read = $this->journal->read( $position, 500 );
            foreach ( $read['events'] as $event )
            {
                if ( isset( $event['id'], $want[$event['id']] ) )
                {
                    unset( $event['_position'] );
                    $found[(string)$event['id']] = $event;
                }
            }
            if ( !$read['events'] || $read['position'] === $position || $read['position'] === $end )
                break;
            $position = $read['position'];
        }
        return $found;
    }

    /**
     * Replaces the signing secret of an end point with a new one (webhooks.secret.rotate). Deliveries are signed when
     * they are sent, so every delivery from now on, waiting ones included, carries the new signature.
     *
     * @param array $endpoint endpoint()
     * @return string|null the new secret, to be shown this once; null when the secret is read from the environment
     *                     (env:VARIABLE) or could not be stored
     */
    public static function rotateSecret( array $endpoint )
    {
        $secret = self::newSecret();
        return self::storeSecret( $endpoint, $secret ) ? $secret : null;
    }

    /**
     * Stores a new signing secret for an end point in the secret store.
     *
     * @param array $endpoint
     * @param string $secret
     * @return bool
     */
    public static function storeSecret( array $endpoint, $secret )
    {
        if ( strpos( $endpoint['secret'], 'env:' ) === 0 || !class_exists( 'expSecrets' ) )
            return false;
        return expSecrets::set( $endpoint['secret'], (string)$secret, self::SECRET_SCOPE, 'Signing secret of the GraphQL webhook ' . $endpoint['name'] );
    }

    /**
     * @param string $path
     * @return mixed
     */
    protected static function readJson( $path )
    {
        if ( !is_file( $path ) )
            return null;
        $text = @file_get_contents( $path );
        return $text === false ? null : json_decode( $text, true );
    }

    /**
     * Writes a file whole (a temporary file renamed), so a reader never sees half of it.
     *
     * @param string $path
     * @param array $data
     * @return bool
     */
    protected static function writeJson( $path, array $data )
    {
        $json = json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        if ( $json === false )
            return false;
        $temp = $path . '.' . getmypid() . '.tmp';
        if ( @file_put_contents( $temp, $json ) === false )
            return false;
        expGraphQLEvents::ownLikeParent( $temp, 0640 );
        if ( !@rename( $temp, $path ) )
        {
            @unlink( $temp );
            return false;
        }
        return true;
    }
}

?>
